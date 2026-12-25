<?php

namespace App\Http\Controllers;

use App\Models\EcritureComptable;
use App\Models\FactureVenteDirect;
use App\Models\LigneEcriture;
use App\Models\LigneOrdreProduction;
use App\Models\SerieLot;
use App\Models\SortieStockMP;
use App\Services\ComptabilisationService;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class EcritureComptableController extends Controller
{
    private $comptabilisationService;

    public function __construct()
    {
        $this->comptabilisationService = new ComptabilisationService;
    }

    /**
     * Afficher les écritures comptables d'une facture
     */
    public function showEcrituresFacture($factureId)
    {
        $facture = FactureVenteDirect::with(['client', 'commercial', 'lignes.article'])->findOrFail($factureId);

        $ecritures = DB::table('ecritures_comptables')
            ->where(...$this->filtreFacture($factureId))
            ->get();

        $ligneColumn = UuidForeignKeyResolver::columnFor('lignes_ecritures', 'ecriture_uuid');
        $ecrituresAvecLignes = [];
        foreach ($ecritures as $ecriture) {
            $identifiantEcriture = $ecriture->{UuidForeignKeyResolver::keyColumn('ecritures_comptables')} ?? $ecriture->id;
            $valeurEcriture = str_ends_with($ligneColumn, '_uuid')
                ? UuidForeignKeyResolver::pivotValue('lignes_ecritures', $ligneColumn, 'ecritures_comptables', $identifiantEcriture)
                : $identifiantEcriture;

            $lignes = DB::table('lignes_ecritures')
                ->where($ligneColumn, $valeurEcriture)
                ->get();

            $ecrituresAvecLignes[] = [
                'ecriture' => $ecriture,
                'lignes' => $lignes,
            ];
        }

        return response()->json([
            'facture' => $facture,
            'ecritures' => $ecrituresAvecLignes,
        ]);
    }

    /**
     * Régénérer les écritures comptables d'une facture
     */
    public function regenererEcrituresFacture($factureId)
    {
        try {
            $facture = FactureVenteDirect::with(['client', 'commercial', 'lignes.article'])->findOrFail($factureId);

            // Supprimer les anciennes écritures
            DB::table('ecritures_comptables')
                ->where(...$this->filtreFacture($factureId))
                ->delete();

            // Générer les nouvelles écritures
            $ecritures = $this->comptabilisationService->genererEcrituresFacture($facture);
            $this->comptabilisationService->enregistrerEcritures($ecritures, $factureId);

            return response()->json([
                'message' => 'Écritures comptables régénérées avec succès',
                'nombre_ecritures' => count($ecritures),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la régénération des écritures: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Afficher le grand livre comptable
     */
    public function grandLivre(Request $request)
    {
        $query = DB::table('lignes_ecritures as le')
            ->join('ecritures_comptables as ec', ...$this->jointureLignesEcritures())
            ->select([
                'le.compte',
                'le.libelle as libelle_ligne',
                'ec.libelle as libelle_ecriture',
                'ec.date_ecriture',
                'ec.numero as numero_ecriture',
                'le.debit',
                'le.credit',
            ])
            ->where('ec.statut', 'validée');

        // Filtres
        if ($request->filled('compte')) {
            $query->where('le.compte', 'like', $request->compte.'%');
        }

        if ($request->filled('date_debut')) {
            $query->where('ec.date_ecriture', '>=', $request->date_debut);
        }

        if ($request->filled('date_fin')) {
            $query->where('ec.date_ecriture', '<=', $request->date_fin);
        }

        $lignes = $query->orderBy('ec.date_ecriture')
            ->orderBy('ec.numero')
            ->get();

        // Calculer les soldes
        $soldes = [];
        foreach ($lignes as $ligne) {
            if (! isset($soldes[$ligne->compte])) {
                $soldes[$ligne->compte] = 0;
            }
            $soldes[$ligne->compte] += $ligne->debit - $ligne->credit;
        }

        return response()->json([
            'lignes' => $lignes,
            'soldes' => $soldes,
        ]);
    }

    /**
     * Afficher la balance comptable
     */
    public function balance(Request $request)
    {
        $query = DB::table('lignes_ecritures as le')
            ->join('ecritures_comptables as ec', ...$this->jointureLignesEcritures())
            ->select([
                'le.compte',
                DB::raw('SUM(le.debit) as total_debit'),
                DB::raw('SUM(le.credit) as total_credit'),
                DB::raw('SUM(le.debit - le.credit) as solde'),
            ])
            ->where('ec.statut', 'validée')
            ->groupBy('le.compte');

        // Filtres
        if ($request->filled('date_debut')) {
            $query->where('ec.date_ecriture', '>=', $request->date_debut);
        }

        if ($request->filled('date_fin')) {
            $query->where('ec.date_ecriture', '<=', $request->date_fin);
        }

        $balance = $query->orderBy('le.compte')->get();

        // Récupérer les informations des clients pour les comptes 411
        $comptesClients = $balance->filter(function ($compte) {
            return str_starts_with($compte->compte, '411');
        })->pluck('compte')->toArray();

        $clients = [];
        if (! empty($comptesClients)) {
            $clients = DB::table('clients')
                ->whereIn('code', $comptesClients)
                ->pluck('nom', 'code')
                ->toArray();
        }

        // S'assurer que les valeurs ne sont pas nulles et ajouter les libellés des clients
        $balance = $balance->map(function ($compte) use ($clients) {
            $libelle = null;

            // Si c'est un compte client (411), récupérer le nom du client
            if (str_starts_with($compte->compte, '411') && isset($clients[$compte->compte])) {
                $libelle = 'Client '.$clients[$compte->compte];
            }

            return [
                'compte' => $compte->compte,
                'total_debit' => $compte->total_debit ?? 0,
                'total_credit' => $compte->total_credit ?? 0,
                'solde' => ($compte->total_debit ?? 0) - ($compte->total_credit ?? 0),
                'libelle_client' => $libelle,
            ];
        });

        return response()->json([
            'balance' => $balance,
            'total_debit' => $balance->sum('total_debit'),
            'total_credit' => $balance->sum('total_credit'),
            'solde_general' => $balance->sum('solde'),
        ]);
    }

    /**
     * Exporter les écritures au format FEC (Fichier des Écritures Comptables)
     */
    public function exportFEC(Request $request)
    {
        $ecritures = DB::table('ecritures_comptables as ec')
            ->join('lignes_ecritures as le', ...$this->jointureLignesEcritures())
            ->select([
                'ec.numero as EcritureNum',
                'ec.date_ecriture as EcritureDate',
                'le.compte as CompteNum',
                'le.libelle as CompteLib',
                'le.debit as Debit',
                'le.credit as Credit',
            ])
            ->where('ec.statut', 'validée')
            ->orderBy('ec.date_ecriture')
            ->orderBy('ec.numero')
            ->get();

        $fecData = [];
        foreach ($ecritures as $ecriture) {
            $fecData[] = [
                'JournalCode' => 'VT',
                'JournalLib' => 'Ventes',
                'EcritureNum' => $ecriture->EcritureNum,
                'EcritureDate' => $ecriture->EcritureDate,
                'CompteNum' => $ecriture->CompteNum,
                'CompteLib' => $ecriture->CompteLib,
                'Debit' => $ecriture->Debit,
                'Credit' => $ecriture->Credit,
            ];
        }

        return response()->json([
            'fec_data' => $fecData,
            'nombre_lignes' => count($fecData),
        ]);
    }

    /**
     * Afficher la liste des écritures comptables
     */
    public function index(Request $request): JsonResponse
    {
        $query = EcritureComptable::with(['lignes']);

        // Filtrer par type de source si spécifié
        if ($request->has('type_source')) {
            $query->where('type_source', $request->type_source);
        }

        // Filtrer par source_id si spécifié
        if ($request->has('source_id')) {
            $query->where('source_id', $request->source_id);
        }

        // Filtrer par date si spécifié
        if ($request->has('date_debut')) {
            $query->where('date_ecriture', '>=', $request->date_debut);
        }

        if ($request->has('date_fin')) {
            $query->where('date_ecriture', '<=', $request->date_fin);
        }

        $ecritures = $query->orderBy('date_ecriture', 'desc')->get();

        return response()->json($ecritures);
    }

    /**
     * Afficher une écriture spécifique
     */
    public function show(EcritureComptable $ecritureComptable): JsonResponse
    {
        $ecritureComptable->load(['lignes']);

        $lignes = $ecritureComptable->lignes->map(function ($l) {
            $numero = (string) ($l->compte_numero ?? $l->compte ?? '');
            $libelleCompte = null;
            if ($numero !== '') {
                if (Schema::hasTable('comptes_standards')) {
                    $libelleCompte = DB::table('comptes_standards')->where('numero', $numero)->value('libelle');
                }
                if (! $libelleCompte && Schema::hasTable('comptes_comptables_tresorerie')) {
                    $libelleCompte = DB::table('comptes_comptables_tresorerie')->where('code_comptable', $numero)->value('libelle_comptable');
                }
                if (! $libelleCompte && Schema::hasTable('clients')) {
                    $row = DB::table('clients')->where('compte_auxiliaire', $numero)->first(['nom', 'raison_sociale']);
                    if (! $row && Schema::hasColumn('clients', 'code')) {
                        $row = DB::table('clients')->where('code', $numero)->first(['nom', 'raison_sociale']);
                    }
                    $libelleCompte = $row ? trim((string) ($row->raison_sociale ?: $row->nom ?: '')) : null;
                }
                if (! $libelleCompte && Schema::hasTable('fournisseurs')) {
                    $row = DB::table('fournisseurs')->where('compte_auxiliaire', $numero)->first(['nom', 'raison_sociale']);
                    if (! $row && Schema::hasColumn('fournisseurs', 'code')) {
                        $row = DB::table('fournisseurs')->where('code', $numero)->first(['nom', 'raison_sociale']);
                    }
                    $libelleCompte = $row ? trim((string) ($row->raison_sociale ?: $row->nom ?: '')) : null;
                }
                if (! $libelleCompte && Schema::hasTable('autre_tiers')) {
                    $row = DB::table('autre_tiers')->where('compte_auxiliaire', $numero)->first(['nom']);
                    if (! $row && Schema::hasColumn('autre_tiers', 'code')) {
                        $row = DB::table('autre_tiers')->where('code', $numero)->first(['nom']);
                    }
                    $libelleCompte = $row ? trim((string) ($row->nom ?: '')) : null;
                }
            }
            $l->setAttribute('compte_libelle', $libelleCompte);
            $l->setAttribute('compte', $numero !== '' ? $numero : ($l->compte ?? null));

            return $l;
        });

        $ecritureComptable->setRelation('lignes', $lignes);

        return response()->json($ecritureComptable);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'date_ecriture' => ['required', 'date'],
            'journal_uuid' => ['nullable', 'string'],
            'journal_code' => ['nullable', 'string', 'max:20'],
            'numero_piece' => ['nullable', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:150'],
            'libelle' => ['nullable', 'string', 'max:255'],
            'type_saisie' => ['nullable', 'string', 'max:50'],
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.compte_numero' => ['nullable', 'string', 'max:20'],
            'lignes.*.libelle' => ['nullable', 'string', 'max:255'],
            'lignes.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lignes.*.credit' => ['nullable', 'numeric', 'min:0'],
        ]);
        $data['libelle'] = trim((string) ($data['libelle'] ?? '')) !== '' ? $data['libelle'] : 'Brouillon';

        $totalDebit = round(collect($data['lignes'])->sum(fn ($l) => (float) ($l['debit'] ?? 0)), 2);
        $totalCredit = round(collect($data['lignes'])->sum(fn ($l) => (float) ($l['credit'] ?? 0)), 2);
        // Brouillon: enregistrement autorisé même si déséquilibré (validation bloquera).

        $journalUuid = $data['journal_uuid'] ?? null;
        $journalCode = $data['journal_code'] ?? null;
        $journalId = null;
        if (Schema::hasTable('journal_comptables')) {
            $j = null;
            if ($journalUuid) {
                $j = DB::table('journal_comptables')->where('uuid', $journalUuid)->first();
            } elseif ($journalCode) {
                $j = DB::table('journal_comptables')->where('code', $journalCode)->first();
            }
            if ($j) {
                $journalUuid = $j->uuid ?? $journalUuid;
                $journalCode = $j->code ?? $journalCode;
                $journalId = $j->id ?? null;
            }
        }

        $societeUuid = null;
        $societeId = null;
        if (Schema::hasTable('societes')) {
            $soc = DB::table('societes')->where('statut', true)->first() ?? DB::table('societes')->first();
            $societeUuid = $soc->uuid ?? null;
            $societeId = $soc->id ?? null;
        }

        $exerciceUuid = null;
        $exerciceId = null;
        if (Schema::hasTable('exercices_comptables')) {
            $ex = DB::table('exercices_comptables')->whereDate('date_debut', '<=', $data['date_ecriture'])->whereDate('date_fin', '>=', $data['date_ecriture'])->orderByDesc('date_debut')->first();
            $exerciceUuid = $ex->uuid ?? null;
            $exerciceId = $ex->id ?? null;
        }

        $uuid = (string) Str::uuid();
        $now = now();
        $numero = 'BROU-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4));
        $montant = max($totalDebit, $totalCredit);

        DB::transaction(function () use ($data, $journalUuid, $journalId, $societeUuid, $societeId, $exerciceUuid, $exerciceId, $uuid, $now, $numero, $montant) {
            $colsE = Schema::getColumnListing('ecritures_comptables');
            $payloadE = array_filter([
                'uuid' => $uuid,
                'numero' => $numero,
                'societe_uuid' => $societeUuid,
                'societe_id' => $societeId,
                'exercice_uuid' => $exerciceUuid,
                'exercice_id' => $exerciceId,
                'journal_uuid' => $journalUuid,
                'journal_id' => $journalId,
                'numero_piece' => $data['numero_piece'] ?? null,
                'reference' => $data['reference'] ?? null,
                'piece' => $data['numero_piece'] ?? $numero,
                'date_ecriture' => $data['date_ecriture'],
                'libelle' => $data['libelle'],
                'montant' => $montant,
                'type_operation' => $data['type_saisie'] ?? 'saisie_manuelle',
                'reference_type' => 'saisie_manuelle',
                'type_source' => $data['type_saisie'] ?? 'saisie_manuelle',
                'statut' => 'brouillon',
                'created_at' => $now,
                'updated_at' => $now,
            ], fn ($v) => $v !== null);
            $ecritureId = DB::table('ecritures_comptables')->insertGetId(array_intersect_key($payloadE, array_flip($colsE)));

            $colsL = Schema::getColumnListing('lignes_ecritures');
            foreach ($data['lignes'] as $ligne) {
                $debit = round((float) ($ligne['debit'] ?? 0), 2);
                $credit = round((float) ($ligne['credit'] ?? 0), 2);
                $compte = trim((string) ($ligne['compte_numero'] ?? $ligne['compte'] ?? ''));
                $libelleLigne = trim((string) ($ligne['libelle'] ?? ''));
                if ($debit <= 0 && $credit <= 0 && $compte === '' && $libelleLigne === '') {
                    continue;
                }
                $payloadL = array_filter([
                    'uuid' => (string) Str::uuid(),
                    'ecriture_uuid' => $uuid,
                    'ecriture_id' => $ecritureId,
                    'journal_uuid' => $journalUuid,
                    'journal_id' => $journalId,
                    'compte' => $compte,
                    'compte_numero' => $compte,
                    'libelle' => $ligne['libelle'] ?? $data['libelle'],
                    'debit' => $debit,
                    'credit' => $credit,
                    'date_ecriture' => $data['date_ecriture'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ], fn ($v) => $v !== null);
                DB::table('lignes_ecritures')->insert(array_intersect_key($payloadL, array_flip($colsL)));
            }
        });

        $ecriture = DB::table('ecritures_comptables')->where('uuid', $uuid)->first();

        return response()->json(['success' => true, 'data' => $ecriture], 201);
    }

    /**
     * Afficher les écritures comptables de production avec filtres
     */
    public function getEcrituresProduction(Request $request): JsonResponse
    {
        $query = EcritureComptable::with(['lignes'])
            ->whereIn('type_source', ['serie_lot', 'ligne_ordre_production', 'sortie_stock_mp']);

        // Filtre par type_source
        if ($request->filled('type_source')) {
            $query->where('type_source', $request->type_source);
        }

        // Filtre par date de début
        if ($request->filled('date_debut')) {
            $query->where('date_ecriture', '>=', $request->date_debut);
        }

        // Filtre par date de fin
        if ($request->filled('date_fin')) {
            $query->where('date_ecriture', '<=', $request->date_fin);
        }

        $ecritures = $query->orderBy('date_ecriture', 'desc')->get();

        return response()->json($ecritures);
    }

    /**
     * Afficher les écritures d'achat de matières premières
     */
    public function getEcrituresAchatMP(Request $request): JsonResponse
    {
        $query = EcritureComptable::with(['lignes'])
            ->where('type_source', 'serie_lot');

        // Filtre par date de début
        if ($request->filled('date_debut')) {
            $query->where('date_ecriture', '>=', $request->date_debut);
        }

        // Filtre par date de fin
        if ($request->filled('date_fin')) {
            $query->where('date_ecriture', '<=', $request->date_fin);
        }

        $ecritures = $query->orderBy('date_ecriture', 'desc')->get();

        return response()->json($ecritures);
    }

    /**
     * Afficher les écritures de consommation de production
     */
    public function getEcrituresConsommationProduction(Request $request): JsonResponse
    {
        $query = EcritureComptable::with(['lignes'])
            ->where('type_source', 'ligne_ordre_production');

        // Filtre par date de début
        if ($request->filled('date_debut')) {
            $query->where('date_ecriture', '>=', $request->date_debut);
        }

        // Filtre par date de fin
        if ($request->filled('date_fin')) {
            $query->where('date_ecriture', '<=', $request->date_fin);
        }

        $ecritures = $query->orderBy('date_ecriture', 'desc')->get();

        return response()->json($ecritures);
    }

    /**
     * Afficher les écritures de sorties ponctuelles
     */
    public function getEcrituresSortiesPonctuelles(Request $request): JsonResponse
    {
        $query = EcritureComptable::with(['lignes'])
            ->where('type_source', 'sortie_stock_mp');

        // Filtre par date de début
        if ($request->filled('date_debut')) {
            $query->where('date_ecriture', '>=', $request->date_debut);
        }

        // Filtre par date de fin
        if ($request->filled('date_fin')) {
            $query->where('date_ecriture', '<=', $request->date_fin);
        }

        $ecritures = $query->orderBy('date_ecriture', 'desc')->get();

        return response()->json($ecritures);
    }

    /**
     * Régénérer les écritures comptables pour une source spécifique
     */
    public function regenererEcritures(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type_source' => 'required|string',
            'source_id' => 'required|integer',
        ]);

        try {
            // Supprimer les anciennes écritures
            EcritureComptable::where('type_source', $data['type_source'])
                ->where('source_id', $data['source_id'])
                ->delete();

            // Régénérer les écritures selon le type
            switch ($data['type_source']) {
                case 'serie_lot':
                    $serieLot = SerieLot::find($data['source_id']);
                    if ($serieLot) {
                        $comptabilisationService = new ComptabilisationService;
                        $ecritures = $comptabilisationService->genererEcrituresReceptionMP($serieLot);
                        $comptabilisationService->enregistrerEcritures($ecritures, null, 'serie_lot', $serieLot->id);
                    }
                    break;

                case 'ligne_ordre_production':
                    $ligne = LigneOrdreProduction::find($data['source_id']);
                    if ($ligne && $ligne->quantite_consommee > 0) {
                        $comptabilisationService = new ComptabilisationService;
                        $ecritures = $comptabilisationService->genererEcrituresConsommationProduction($ligne);
                        $comptabilisationService->enregistrerEcritures($ecritures, null, 'ligne_ordre_production', $ligne->id);
                    }
                    break;

                case 'sortie_stock_mp':
                    $sortie = SortieStockMP::find($data['source_id']);
                    if ($sortie) {
                        $comptabilisationService = new ComptabilisationService;
                        $ecritures = $comptabilisationService->genererEcrituresSortiePonctuelle($sortie);
                        $comptabilisationService->enregistrerEcritures($ecritures, null, 'sortie_stock_mp', $sortie->id);
                    }
                    break;
            }

            return response()->json(['message' => 'Écritures régénérées avec succès']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Obtenir le solde d'un compte
     */
    public function getSoldeCompte(Request $request): JsonResponse
    {
        $data = $request->validate([
            'compte' => 'required|string',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date',
        ]);

        $query = LigneEcriture::where('compte', $data['compte']);

        if ($request->has('date_debut')) {
            $query->whereHas('ecriture', function ($q) use ($data) {
                $q->where('date_ecriture', '>=', $data['date_debut']);
            });
        }

        if ($request->has('date_fin')) {
            $query->whereHas('ecriture', function ($q) use ($data) {
                $q->where('date_ecriture', '<=', $data['date_fin']);
            });
        }

        $totalDebit = $query->sum('debit');
        $totalCredit = $query->sum('credit');
        $solde = $totalDebit - $totalCredit;

        return response()->json([
            'compte' => $data['compte'],
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'solde' => $solde,
        ]);
    }

    /**
     * Obtenir le grand livre
     */
    public function getGrandLivre(Request $request): JsonResponse
    {
        $data = $request->validate([
            'compte' => 'nullable|string',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date',
        ]);

        $query = LigneEcriture::with(['ecriture']);

        if (! empty($data['compte'])) {
            $query->where('compte', $data['compte']);
        }

        if (! empty($data['date_debut'])) {
            $query->whereHas('ecriture', function ($q) use ($data) {
                $q->where('date_ecriture', '>=', $data['date_debut']);
            });
        }

        if (! empty($data['date_fin'])) {
            $query->whereHas('ecriture', function ($q) use ($data) {
                $q->where('date_ecriture', '<=', $data['date_fin']);
            });
        }

        $lignes = $query->orderBy('created_at')->get();

        $soldes = [];
        $soldeCumule = 0;

        foreach ($lignes as $ligne) {
            $soldeCumule += $ligne->debit - $ligne->credit;
            $ligne->solde_cumule = $soldeCumule;

            $compte = (string) $ligne->compte;
            $soldes[$compte] = ($soldes[$compte] ?? 0) + (float) $ligne->debit - (float) $ligne->credit;
        }

        return response()->json([
            'lignes' => $lignes,
            'soldes' => $soldes,
        ]);
    }

    public function etatGeneral(Request $request, EcritureService $service)
    {
        $validated = $request->validate([
            'date_debut' => ['required', 'date'],
            'date_fin' => ['required', 'date', 'after_or_equal:date_debut'],
        ]);

        return response()->json(['success' => true, 'data' => $service->genererEtatGeneral($validated['date_debut'], $validated['date_fin'])]);
    }

    public function cloturerTrimestre(Request $request, EcritureService $service)
    {
        $validated = $request->validate([
            'annee' => ['required', 'date_format:Y'],
            'motif' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json(['success' => true, 'data' => $service->cloturerTrimestre($validated['annee'], $validated['motif'] ?? null)]);
    }

    public function exportFecService(Request $request, EcritureService $service)
    {
        $validated = $request->validate([
            'type' => ['nullable', 'string', 'max:50'],
            'date_debut' => ['nullable', 'date'],
            'date_fin' => ['nullable', 'date', 'after_or_equal:date_debut'],
        ]);

        return response()->json(['success' => true, 'data' => $service->exporterFec($validated['type'] ?? 'general', $validated['date_debut'] ?? null, $validated['date_fin'] ?? null)]);
    }

    public function update(Request $request, EcritureComptable $ecritureComptable): JsonResponse
    {
        $data = $request->validate([
            'date_ecriture' => ['required', 'date'],
            'journal_uuid' => ['nullable', 'string'],
            'numero_piece' => ['nullable', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:150'],
            'libelle' => ['nullable', 'string', 'max:255'],
            'type_saisie' => ['nullable', 'string', 'max:50'],
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.compte_numero' => ['nullable', 'string', 'max:20'],
            'lignes.*.libelle' => ['nullable', 'string', 'max:255'],
            'lignes.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lignes.*.credit' => ['nullable', 'numeric', 'min:0'],
        ]);
        $data['libelle'] = trim((string) ($data['libelle'] ?? '')) !== '' ? $data['libelle'] : 'Brouillon';
        $totalDebit = round(collect($data['lignes'])->sum(fn ($l) => (float) ($l['debit'] ?? 0)), 2);
        $totalCredit = round(collect($data['lignes'])->sum(fn ($l) => (float) ($l['credit'] ?? 0)), 2);
        // Brouillon: enregistrement autorisé même si déséquilibré (validation bloquera).
        DB::transaction(function () use ($ecritureComptable, $data) {
            $update = array_filter([
                'date_ecriture' => $data['date_ecriture'],
                'journal_uuid' => $data['journal_uuid'] ?? $ecritureComptable->journal_uuid,
                'numero_piece' => $data['numero_piece'] ?? null,
                'reference' => $data['reference'] ?? null,
                'piece' => $data['numero_piece'] ?? null,
                'libelle' => $data['libelle'],
                'updated_at' => now(),
            ], fn ($v) => $v !== null);
            $colsE = Schema::getColumnListing('ecritures_comptables');
            DB::table('ecritures_comptables')->where('uuid', $ecritureComptable->uuid)->update(array_intersect_key($update, array_flip($colsE)));
            DB::table('lignes_ecritures')->where('ecriture_uuid', $ecritureComptable->uuid)->delete();
            $now = now();
            $colsL = Schema::getColumnListing('lignes_ecritures');
            foreach ($data['lignes'] as $ligne) {
                $debit = round((float) ($ligne['debit'] ?? 0), 2);
                $credit = round((float) ($ligne['credit'] ?? 0), 2);
                $compte = trim((string) ($ligne['compte_numero'] ?? $ligne['compte'] ?? ''));
                $libelleLigne = trim((string) ($ligne['libelle'] ?? ''));
                if ($debit <= 0 && $credit <= 0 && $compte === '' && $libelleLigne === '') {
                    continue;
                }
                $payloadL = array_filter([
                    'uuid' => (string) Str::uuid(),
                    'ecriture_uuid' => $ecritureComptable->uuid,
                    'ecriture_id' => $ecritureComptable->id ?? $ecritureComptable->getKey(),
                    'journal_uuid' => $ecritureComptable->journal_uuid ?? null,
                    'journal_id' => $ecritureComptable->journal_id ?? null,
                    'compte' => $compte,
                    'compte_numero' => $compte,
                    'libelle' => $ligne['libelle'] ?? $data['libelle'],
                    'debit' => $debit,
                    'credit' => $credit,
                    'date_ecriture' => $data['date_ecriture'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ], fn ($v) => $v !== null);
                DB::table('lignes_ecritures')->insert(array_intersect_key($payloadL, array_flip($colsL)));
            }
        });

        return response()->json(['success' => true, 'data' => $ecritureComptable->fresh('lignes')]);
    }

    public function destroy(EcritureComptable $ecritureComptable): JsonResponse
    {
        DB::transaction(function () use ($ecritureComptable) {
            DB::table('lignes_ecritures')->where('ecriture_uuid', $ecritureComptable->uuid)->delete();
            DB::table('ecritures_comptables')->where('uuid', $ecritureComptable->uuid)->delete();
        });

        return response()->json(['success' => true]);
    }

    public function valider(EcritureComptable $ecritureComptable): JsonResponse
    {
        $statut = strtolower((string) ($ecritureComptable->statut ?? ''));
        if (in_array($statut, ['validée', 'validee', 'definitive'], true)) {
            return response()->json(['success' => true, 'data' => $ecritureComptable, 'message' => 'Écriture déjà validée.']);
        }
        $lignes = DB::table('lignes_ecritures')->where('ecriture_uuid', $ecritureComptable->uuid)->get();
        $debit = round((float) $lignes->sum('debit'), 2);
        $credit = round((float) $lignes->sum('credit'), 2);
        if ($lignes->isEmpty() || abs($debit - $credit) > 0.01) {
            return response()->json(['success' => false, 'message' => 'Validation impossible : écriture vide ou déséquilibrée.'], 422);
        }
        $ecritureComptable->update(['statut' => 'validée']);

        return response()->json(['success' => true, 'data' => $ecritureComptable->fresh(), 'message' => 'Écriture validée.']);
    }

    /**
     * @return array{0: string, 1: mixed}
     */
    private function filtreFacture(mixed $factureId): array
    {
        $column = UuidForeignKeyResolver::columnFor('ecritures_comptables', 'facture_uuid');

        return [
            $column,
            str_ends_with($column, '_uuid')
                ? UuidForeignKeyResolver::pivotValue('ecritures_comptables', 'facture_uuid', 'facture_vente_directs', $factureId)
                : $factureId,
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function jointureLignesEcritures(): array
    {
        $ligneColumn = UuidForeignKeyResolver::columnFor('lignes_ecritures', 'ecriture_uuid');
        $ecritureColumn = str_ends_with($ligneColumn, '_uuid')
            ? UuidForeignKeyResolver::columnFor('ecritures_comptables', 'uuid')
            : 'id';

        return ['le.'.$ligneColumn, '=', 'ec.'.$ecritureColumn];
    }
}
