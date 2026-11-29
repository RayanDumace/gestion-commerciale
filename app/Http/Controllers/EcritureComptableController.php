<?php

namespace App\Http\Controllers;

use App\Models\EcritureComptable;
use App\Models\FactureVenteDirect;
use App\Models\LigneEcriture;
use App\Services\ComptabilisationService;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        return response()->json($ecritureComptable);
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
                    $serieLot = \App\Models\SerieLot::find($data['source_id']);
                    if ($serieLot) {
                        $comptabilisationService = new \App\Services\ComptabilisationService;
                        $ecritures = $comptabilisationService->genererEcrituresReceptionMP($serieLot);
                        $comptabilisationService->enregistrerEcritures($ecritures, null, 'serie_lot', $serieLot->id);
                    }
                    break;

                case 'ligne_ordre_production':
                    $ligne = \App\Models\LigneOrdreProduction::find($data['source_id']);
                    if ($ligne && $ligne->quantite_consommee > 0) {
                        $comptabilisationService = new \App\Services\ComptabilisationService;
                        $ecritures = $comptabilisationService->genererEcrituresConsommationProduction($ligne);
                        $comptabilisationService->enregistrerEcritures($ecritures, null, 'ligne_ordre_production', $ligne->id);
                    }
                    break;

                case 'sortie_stock_mp':
                    $sortie = \App\Models\SortieStockMP::find($data['source_id']);
                    if ($sortie) {
                        $comptabilisationService = new \App\Services\ComptabilisationService;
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
