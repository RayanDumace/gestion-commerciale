<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClientRequest;
use App\Models\Client;
use App\Models\ParametreSociete;
use App\Models\TauxPrecompte;
use App\Models\Ville;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        if ($request->boolean('compact')) {
            return Client::query()
                ->with(['tauxTva:id,taux_tva', 'tauxPrecompte:id,taux_precompte'])
                ->orderBy('nom')
                ->get(UuidForeignKeyResolver::selectColumns('clients', [
                    'id',
                    'uuid',
                    'code',
                    'nom',
                    'taux_tva_id',
                    'taux_tva_uuid',
                    'taux_precompte_id',
                    'taux_precompte_uuid',
                ]));
        }

        $query = Client::with(['tauxTva', 'tauxPrecompte', 'ville', 'createdBy', 'updatedBy']);

        // Recherche
        if ($request->has('recherche') && $request->recherche) {
            $recherche = $request->recherche;
            $query->where(function ($q) use ($recherche) {
                $q->where('nom', 'like', "%{$recherche}%")
                    ->orWhere('raison_sociale', 'like', "%{$recherche}%")
                    ->orWhere('sigle', 'like', "%{$recherche}%")
                    ->orWhere('code', 'like', "%{$recherche}%")
                    ->orWhere('nui', 'like', "%{$recherche}%")
                    ->orWhere('email', 'like', "%{$recherche}%")
                    ->orWhere('telephone', 'like', "%{$recherche}%");
            });
        }

        // Filtre par type
        if ($request->has('type') && $request->type) {
            $query->where('type', $request->type);
        }

        if ($request->filled('categorie')) {
            $categories = $this->categoriesEquivalentes((string) $request->categorie);
            $query->whereRaw(
                'LOWER(TRIM(categorie)) IN ('.implode(', ', array_fill(0, count($categories), '?')).')',
                $categories
            );
        }

        if ($request->filled('code')) {
            $query->where('code', 'like', "%{$request->code}%");
        }

        if ($request->filled('tva')) {
            $query->where('taux_tva_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('taux_tvas', $request->tva));
        }

        if ($request->filled('precompte')) {
            $query->where('taux_precompte_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('taux_precomptes', $request->precompte));
        }

        if ($request->filled('date_creation')) {
            $query->whereDate('created_at', $request->date_creation);
        }

        $mapper = function (Client $client): array {
            return [
                ...$client->toArray(),
                'created_by_name' => $client->createdBy ? $client->createdBy->name : null,
                'updated_by_name' => $client->updatedBy ? $client->updatedBy->name : null,
            ];
        };

        // Comportement historique : tous les clients sous forme de tableau nu.
        if (! $request->boolean('paginate')) {
            return $query->orderBy('nom')->get()->map($mapper);
        }

        $tri = $request->input('tri', 'nom');
        if (! in_array($tri, ['nom', 'code', 'type', 'categorie', 'delai_echeance'], true)) {
            $tri = 'nom';
        }
        $direction = $request->input('direction') === 'desc' ? 'desc' : 'asc';

        $parPageBrut = $request->input('per_page', 10);
        $parPage = is_numeric($parPageBrut) ? (int) $parPageBrut : 10;
        $parPage = max(1, min(50, $parPage));

        $pageBrute = $request->input('page', 1);
        $page = is_numeric($pageBrute) ? max(1, (int) $pageBrute) : 1;

        $resultats = $query->orderBy($tri, $direction)->paginate($parPage, ['*'], 'page', $page);

        $comptages = Client::query()
            ->selectRaw("COUNT(*) as total,
                COALESCE(SUM(CASE WHEN LOWER(TRIM(categorie)) = 'taxable' THEN 1 ELSE 0 END), 0) as taxable,
                COALESCE(SUM(CASE WHEN LOWER(TRIM(categorie)) IN ('exonere', 'exonéré') THEN 1 ELSE 0 END), 0) as exonere,
                COALESCE(SUM(CASE WHEN LOWER(TRIM(categorie)) IN ('export', 'exports') THEN 1 ELSE 0 END), 0) as export")
            ->first();

        $total = (int) $comptages->total;
        $taxable = (int) $comptages->taxable;
        $exonere = (int) $comptages->exonere;
        $export = (int) $comptages->export;

        return response()->json([
            'data' => collect($resultats->items())->map($mapper)->values(),
            'meta' => [
                'total' => $resultats->total(),
                'per_page' => $resultats->perPage(),
                'current_page' => $resultats->currentPage(),
                'last_page' => $resultats->lastPage(),
                'from' => $resultats->firstItem(),
                'to' => $resultats->lastItem(),
                'counts' => [
                    'total' => $total,
                    'taxable' => $taxable,
                    'exonere' => $exonere,
                    'export' => $export,
                    'autre' => max(0, $total - $taxable - $exonere - $export),
                ],
            ],
        ]);
    }

    public function store(ClientRequest $request)
    {
        try {
            $validated = $request->validated();

            $validated = \App\Services\UuidForeignKeyResolver::resolve($validated, [
                'ville' => 'villes',
                'taux_tva' => 'taux_tvas',
                'taux_precompte' => 'taux_precomptes',
            ]);
            if (empty($validated['ville_id'] ?? null)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['ville_id' => 'La ville est requise.']);
            }
            $request->merge($validated);

            // Préparation des données avec valeurs par défaut (on ne prend que les colonnes de la table)
            $data = $request->only([
                'code',
                'code_client',
                'nom',
                'raison_sociale',
                'abrege',
                'sigle',
                'type',
                'forme_juridique',
                'secteur_activite',
                'date_creation_entreprise',
                'capital_social',
                'categorie',
                'remise',
                'commercial',
                'transporteur',
                'adresse',
                'ville_id',
                'ville_uuid',
                'pays',
                'region',
                'departement',
                'quartier',
                'rue',
                'code_postal',
                'lieu_de_livraison',
                'telephone',
                'telephone_2',
                'whatsapp',
                'fax',
                'email',
                'site_web',
                'nui',
                'siret',
                'numero_contribuable',
                'rcc',
                'num_cnps',
                'statut_client',
                'langue',
                'devise',
                'reference_externe',
                'compte_auxiliaire',
                'compte_collectif',
                'compte_collectif_libelle',
                'notes_internes',
                'bp',
                'info_libre_facture',
                'mode_livraison',
                'categorie_comptable',
                'solde',
                'solde_actuel',
                'encours',
                'delai_echeance',
                'credit',
                'credit_utilise',
                'plafond_credit',
                'statut_credit',
                'blocage_automatique',
                'taux_tva_id',
                'taux_tva_uuid',
                'taux_precompte_id',
                'taux_precompte_uuid',
                'is_export',
                'tarif_categorie',
                'type_remise',
                'remise_max',
                'majoration',
                'mode_paiement',
                'devise_tarif',
                'incoterm',
                'minimum_commande',
                'franco_de_port',
                'grille_tarifaire',
                'mode_reglement',
                'conditions_paiement',
                'escompte_paiement',
                'penalite_retard',
                'banque',
                'rib',
                'iban',
                'numero_compte_bancaire',
                'assurance_credit',
                'organisme_assurance',
                'garantie',
                'depot_garantie',
                'chiffre_affaires_annuel',
                'date_derniere_transaction',
                'date_derniere_relance',
                'nom_contact',
                'tel_contact',
                'contact_fonction',
                'adresse_contact',
                'mail_contact',
                'contact_2_nom',
                'contact_2_tel',
                'contact_2_email',
                'adresse_facturation',
                'coordonnees_gps',
            ]);

            // Valeurs par défaut pour les champs numériques
            $data['remise'] = $data['remise'] ?? 0;
            $data['delai_echeance'] = $data['delai_echeance'] ?? 30;
            $data['credit'] = $data['credit'] ?? 0;
            $data['plafond_credit'] = $data['plafond_credit'] ?? 0;
            $data['solde'] = $data['solde'] ?? 0;

            // Enregistrer l'utilisateur qui crée
            if (auth()->check()) {
                $data['created_by'] = auth()->id();
                $data['updated_by'] = auth()->id();
            }

            $client = Client::create($data);

            // Charger les relations pour le retour
            return $client->load(['tauxTva', 'tauxPrecompte', 'ville', 'createdBy', 'updatedBy']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la création du client: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'data' => $request->all(),
            ]);

            return response()->json([
                'message' => 'Erreur lors de la sauvegarde du client: '.$e->getMessage(),
            ], 500);
        }
    }

    public function verifierCode(Request $request)
    {
        $code = trim((string) $request->query('code', ''));

        if ($code === '') {
            return response()->json(['existe' => false, 'client' => null]);
        }

        $excludeId = $request->query('exclude_id');

        $client = Client::query()
            ->where('code', $code)
            ->when($excludeId, fn ($query) => $query->where('id', '!=', $excludeId))
            ->first(['id', 'code', 'nom']);

        return response()->json([
            'existe' => $client !== null,
            'client' => $client ? ['id' => $client->id, 'code' => $client->code, 'nom' => $client->nom] : null,
        ]);
    }

    public function show($id)
    {
        $client = $this->findClient($id)->load(['tauxTva', 'tauxPrecompte', 'ville', 'createdBy', 'updatedBy']);

        return [
            ...$client->toArray(),
            'created_by_name' => $client->createdBy ? $client->createdBy->name : null,
            'updated_by_name' => $client->updatedBy ? $client->updatedBy->name : null,
        ];
    }

    public function update(ClientRequest $request, $id)
    {
        try {
            $validated = $request->validated();

            $validated = \App\Services\UuidForeignKeyResolver::resolve($validated, [
                'ville' => 'villes',
                'taux_tva' => 'taux_tvas',
                'taux_precompte' => 'taux_precomptes',
            ]);
            if (empty($validated['ville_id'] ?? null)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['ville_id' => 'La ville est requise.']);
            }
            $request->merge($validated);

            $client = $this->findClient($id);

            // Préparation des données avec valeurs par défaut (on ne prend que les colonnes de la table)
            $data = $request->only([
                'code',
                'code_client',
                'nom',
                'raison_sociale',
                'abrege',
                'sigle',
                'type',
                'forme_juridique',
                'secteur_activite',
                'date_creation_entreprise',
                'capital_social',
                'categorie',
                'remise',
                'commercial',
                'transporteur',
                'adresse',
                'ville_id',
                'ville_uuid',
                'pays',
                'region',
                'departement',
                'quartier',
                'rue',
                'code_postal',
                'lieu_de_livraison',
                'telephone',
                'telephone_2',
                'whatsapp',
                'fax',
                'email',
                'site_web',
                'nui',
                'siret',
                'numero_contribuable',
                'rcc',
                'num_cnps',
                'statut_client',
                'langue',
                'devise',
                'reference_externe',
                'compte_auxiliaire',
                'compte_collectif',
                'compte_collectif_libelle',
                'notes_internes',
                'bp',
                'info_libre_facture',
                'mode_livraison',
                'categorie_comptable',
                'solde',
                'solde_actuel',
                'encours',
                'delai_echeance',
                'credit',
                'credit_utilise',
                'plafond_credit',
                'statut_credit',
                'blocage_automatique',
                'taux_tva_id',
                'taux_tva_uuid',
                'taux_precompte_id',
                'taux_precompte_uuid',
                'is_export',
                'tarif_categorie',
                'type_remise',
                'remise_max',
                'majoration',
                'mode_paiement',
                'devise_tarif',
                'incoterm',
                'minimum_commande',
                'franco_de_port',
                'grille_tarifaire',
                'mode_reglement',
                'conditions_paiement',
                'escompte_paiement',
                'penalite_retard',
                'banque',
                'rib',
                'iban',
                'numero_compte_bancaire',
                'assurance_credit',
                'organisme_assurance',
                'garantie',
                'depot_garantie',
                'chiffre_affaires_annuel',
                'date_derniere_transaction',
                'date_derniere_relance',
                'nom_contact',
                'tel_contact',
                'contact_fonction',
                'adresse_contact',
                'mail_contact',
                'contact_2_nom',
                'contact_2_tel',
                'contact_2_email',
                'adresse_facturation',
                'coordonnees_gps',
            ]);

            // Valeurs par défaut pour les champs numériques
            $data['remise'] = $data['remise'] ?? 0;
            $data['delai_echeance'] = $data['delai_echeance'] ?? 30;
            $data['credit'] = $data['credit'] ?? 0;
            $data['plafond_credit'] = $data['plafond_credit'] ?? 0;
            $data['solde'] = $data['solde'] ?? 0;

            // Enregistrer l'utilisateur qui modifie
            if (auth()->check()) {
                $data['updated_by'] = auth()->id();
            }

            $client->update($data);

            \App\Models\ActivityLog::log(
                action: 'updated',
                user: auth()->user(),
                model: $client,
                description: "Client modifié ({$client->nom})",
                properties: ['nom' => $client->nom, 'code' => $client->code ?? null]
            );

            // Charger les relations pour le retour
            return $client->load(['tauxTva', 'tauxPrecompte', 'ville', 'createdBy', 'updatedBy']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la mise à jour du client: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'client_id' => $id,
                'client_uuid' => UuidForeignKeyResolver::uuidForId('clients', $id),
                'data' => $request->all(),
            ]);

            return response()->json([
                'message' => 'Erreur lors de la mise à jour du client: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Générer le PDF d'un client individuel
     */
    public function pdf($id)
    {
        try {
            $client = $this->findClient($id)->load([
                'tauxTva',
                'tauxPrecompte',
                'ville',
                'createdBy',
                'updatedBy',
            ]);

            // Récupérer les informations de l'entreprise
            $entreprise = ParametreSociete::first();

            // Générer un code document unique
            $codeDocument = 'CLI-DET-'.now()->format('Ymd-His').'-'.strtoupper(substr(md5($client->code), 0, 6));

            // Générer le PDF
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.client-detail', [
                'client' => $client,
                'entreprise' => $entreprise,
                'code_document' => $codeDocument,
            ]);

            // Configuration du PDF
            $pdf->setPaper('a4', 'portrait');
            $pdf->setOption('margin-top', '10mm');
            $pdf->setOption('margin-bottom', '10mm');
            $pdf->setOption('margin-left', '8mm');
            $pdf->setOption('margin-right', '8mm');

            $filename = 'client_'.$client->code.'_'.now()->format('Y-m-d').'.pdf';

            return $pdf->download($filename);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::warning('Client introuvable pour génération PDF', [
                'id' => $id,
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            return response()->json([
                'error' => 'Client introuvable',
                'message' => 'Le client demandé n\'existe pas ou a été supprimé.',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF client', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
            ]);

            $message = 'Une erreur est survenue lors de la génération du PDF.';
            if (config('app.debug')) {
                $message .= ' Détails: '.$e->getMessage();
            }

            return response()->json([
                'error' => 'Erreur lors de la génération du PDF',
                'message' => $message,
            ], 500);
        }
    }

    public function destroy($id)
    {
        $client = $this->findClient($id);
        $client->delete();

        return response()->json(['message' => 'Client supprimé.']);
    }

    /**
     * Obtenir les données pour le formulaire de création client
     */
    public function getFormData()
    {
        $tauxRemises = collect();
        $tauxTva = collect();
        $commerciaux = collect();
        $transporteurs = collect();
        $tauxPrecomptes = collect();
        $villes = collect();

        try {
            // Récupérer les taux de remise actifs
            try {
                if (Schema::hasTable('remises') && class_exists(\App\Models\TauxRemise::class)) {
                    $tauxRemises = \App\Models\TauxRemise::where('actif', true)
                        ->orderBy('libelle')
                        ->get(['id', 'libelle', 'taux_remise', 'type_remise', 'categorie_client']);
                }
            } catch (\Throwable $e) {
                Log::warning('Erreur lors de la récupération des taux de remise', [
                    'error' => $e->getMessage(),
                ]);
            }

            // Récupérer les taux de TVA actifs
            try {
                if (Schema::hasTable('taux_tvas') && class_exists(\App\Models\TauxTva::class)) {
                    $tauxTva = \App\Models\TauxTva::where('actif', true)
                        ->orderBy('taux_tva')
                        ->get(['id', 'code', 'libelle', 'taux_tva', 'type_tva']);
                }
            } catch (\Throwable $e) {
                Log::warning('Erreur lors de la récupération des taux de TVA', [
                    'error' => $e->getMessage(),
                ]);
            }

            // Récupérer les commerciaux actifs
            try {
                if (Schema::hasTable('commerciaux') && class_exists(\App\Models\Commercial::class)) {
                    $commerciaux = \App\Models\Commercial::where('statut', 'actif')
                        ->orderBy('nom')
                        ->get(['id', 'nom', 'prenom', 'telephone', 'zone_geographique'])
                        ->map(function ($commercial) {
                            // Ajouter l'accesseur nom_complet
                            $commercial->nom_complet = trim($commercial->nom.' '.($commercial->prenom ?? ''));

                            return $commercial;
                        });
                }
            } catch (\Throwable $e) {
                Log::warning('Erreur lors de la récupération des commerciaux', [
                    'error' => $e->getMessage(),
                ]);
            }

            // Récupérer les transporteurs actifs
            try {
                if (Schema::hasTable('transporteurs') && class_exists(\App\Models\Transporteur::class)) {
                    $transporteurs = \App\Models\Transporteur::where('actif', true)
                        ->orderBy('nom')
                        ->get(['id', 'nom', 'telephone', 'zone_geographique', 'type_vehicule']);
                }
            } catch (\Throwable $e) {
                Log::warning('Erreur lors de la récupération des transporteurs', [
                    'error' => $e->getMessage(),
                ]);
            }

            // Récupérer les taux de précompte actifs
            try {
                if (Schema::hasTable('taux_precomptes') && class_exists(\App\Models\TauxPrecompte::class)) {
                    $tauxPrecomptes = TauxPrecompte::where('actif', true)
                        ->orderBy('libelle')
                        ->get(['id', 'code', 'libelle', 'taux_precompte', 'type_precompte', 'categorie_client']);
                }
            } catch (\Throwable $e) {
                Log::warning('Erreur lors de la récupération des taux de précompte', [
                    'error' => $e->getMessage(),
                ]);
            }

            // Récupérer les villes actives
            try {
                if (Schema::hasTable('villes') && class_exists(\App\Models\Ville::class)) {
                    $villes = Ville::where('actif', true)
                        ->orderBy('nom')
                        ->get(['id', 'nom', 'code', 'pays']);
                }
            } catch (\Throwable $e) {
                Log::warning('Erreur lors de la récupération des villes', [
                    'error' => $e->getMessage(),
                ]);
            }

            return response()->json([
                'taux_remises' => $tauxRemises,
                'taux_tva' => $tauxTva,
                'commerciaux' => $commerciaux,
                'transporteurs' => $transporteurs,
                'taux_precomptes' => $tauxPrecomptes,
                'villes' => $villes,
            ]);
        } catch (\Throwable $e) {
            Log::error('Erreur lors du chargement des données du formulaire client', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Retourner des tableaux vides au lieu d'une erreur 500
            return response()->json([
                'taux_remises' => [],
                'taux_tva' => [],
                'commerciaux' => [],
                'transporteurs' => [],
                'taux_precomptes' => [],
                'villes' => [],
            ], 200);
        }
    }

    /**
     * Exporter les clients en différents formats
     */
    public function export(Request $request, $format)
    {
        try {
            // Vérifier l'authentification
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            $query = Client::with(['tauxTva', 'tauxPrecompte']);

            if ($request->filled('recherche')) {
                $recherche = $request->recherche;
                $query->where(function ($q) use ($recherche) {
                    $q->where('nom', 'like', "%{$recherche}%")
                        ->orWhere('code', 'like', "%{$recherche}%")
                        ->orWhere('telephone', 'like', "%{$recherche}%");
                });
            }

            if ($request->filled('nom')) {
                $nom = $request->nom;
                $query->where(function ($q) use ($nom) {
                    $q->where('nom', 'like', "%{$nom}%")
                        ->orWhere('abrege', 'like', "%{$nom}%");
                });
            }

            if ($request->filled('code')) {
                $query->where('code', 'like', '%'.$request->code.'%');
            }

            if ($request->filled('type')) {
                $query->where('type', $request->type);
            }

            if ($request->filled('categorie')) {
                $categories = $this->categoriesEquivalentes((string) $request->categorie);
                $query->whereRaw(
                    'LOWER(TRIM(categorie)) IN ('.implode(', ', array_fill(0, count($categories), '?')).')',
                    $categories
                );
            }

            if ($request->filled('tva')) {
                $query->where('taux_tva_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('taux_tvas', $request->tva));
            }

            if ($request->filled('precompte')) {
                $query->where('taux_precompte_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('taux_precomptes', $request->precompte));
            }

            if ($request->filled('date_creation')) {
                $query->whereDate('created_at', $request->date_creation);
            }

            $clients = $query->orderBy('nom')->get();

            // Calculer les statistiques
            $stats = [
                'total' => $clients->count(),
                'societe' => $clients->where('type', 'societe')->count(),
                'commercial' => $clients->where('type', 'commercial')->count(),
                'comptoire' => $clients->where('type', 'comptoire')->count(),
                'export' => $clients->where('is_export', true)->count(),
                'solde_total' => $clients->sum('solde'),
                'credit_total' => $clients->sum('credit'),
            ];

            $entreprise = ParametreSociete::first();

            if ($format === 'pdf') {
                // Créer le log d'export
                $log = \App\Models\ActivityLog::log(
                    action: 'exported',
                    user: auth()->user(),
                    description: 'Export PDF de la liste des clients',
                    properties: [
                        'format' => 'pdf',
                        'total_clients' => $clients->count(),
                        'exported_at' => now()->toISOString(),
                    ]
                );

                $codeDocument = $log->code;

                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.liste-clients', [
                    'clients' => $clients,
                    'stats' => $stats,
                    'entreprise' => $entreprise,
                    'code_document' => $codeDocument,
                    'date_generation' => now(),
                ]);

                $pdf->setPaper('a4', 'landscape');

                // Configurer les options DomPDF pour marges différentes
                $pdf->setOption('margin-top', '10mm');
                $pdf->setOption('margin-bottom', '10mm');
                $pdf->setOption('margin-left', '8mm');
                $pdf->setOption('margin-right', '8mm');

                $filename = 'liste_clients_'.date('Y-m-d_His').'.pdf';

                return $pdf->download($filename);
            } elseif ($format === 'csv') {
                $filename = 'clients_'.date('Y-m-d_His').'.csv';
                $headers = [
                    'Content-Type' => 'text/csv',
                    'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                ];

                $callback = function () use ($clients) {
                    $file = fopen('php://output', 'w');
                    fputcsv($file, ['Code', 'Nom', 'Type', 'Catégorie', 'Adresse', 'Téléphone', 'NUI', 'Solde', 'Crédit']);

                    foreach ($clients as $client) {
                        fputcsv($file, [
                            $client->code,
                            $client->nom,
                            $client->type,
                            $client->categorie,
                            $client->adresse,
                            $client->telephone,
                            $client->nui,
                            $client->solde,
                            $client->credit,
                        ]);
                    }

                    fclose($file);
                };

                return response()->stream($callback, 200, $headers);
            } elseif ($format === 'txt') {
                $filename = 'clients_'.date('Y-m-d_His').'.txt';
                $headers = [
                    'Content-Type' => 'text/plain',
                    'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                ];

                $callback = function () use ($clients) {
                    echo "LISTE DES CLIENTS\n";
                    echo "================\n\n";

                    foreach ($clients as $client) {
                        echo "Code: {$client->code}\n";
                        echo "Nom: {$client->nom}\n";
                        echo "Type: {$client->type}\n";
                        echo "Adresse: {$client->adresse}\n";
                        echo "Téléphone: {$client->telephone}\n";
                        echo "------------------------\n";
                    }
                };

                return response()->stream($callback, 200, $headers);
            }

            return response()->json(['error' => 'Format non supporté'], 400);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de l\'export des clients', [
                'format' => $format,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Erreur lors de l\'export'], 500);
        }
    }

    private function findClient(mixed $identifier): Client
    {
        $client = UuidForeignKeyResolver::findModel(Client::class, $identifier);

        if (! $client) {
            abort(404, 'Client introuvable');
        }

        return $client;
    }

    /**
     * Retourne les variantes connues d'une catégorie client (casse et pluriel historique).
     *
     * @return list<string>
     */
    private function categoriesEquivalentes(string $categorie): array
    {
        $normalisee = mb_strtolower(trim($categorie));

        return $normalisee === 'export' ? ['export', 'exports'] : [$normalisee];
    }
}
