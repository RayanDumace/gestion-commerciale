<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Services\UuidForeignKeyResolver;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AgenceController extends Controller
{
    public function index(Request $request)
    {
        $query = Agence::with(['ville']);

        // Filtrer les agences "En Construction" selon les paramètres
        $user = auth()->user();
        $isSuperAdmin = $user && $user->isSuperAdmin();

        // Vérifier si l'option est activée dans les paramètres société
        $parametreSociete = \App\Models\ParametreSociete::first();
        $afficherAgencesConstruction = $parametreSociete && $parametreSociete->afficher_agences_construction;

        // Masquer les agences en construction si :
        // - L'utilisateur n'est pas super admin OU
        // - L'option n'est pas activée dans les paramètres
        if (! $isSuperAdmin || ! $afficherAgencesConstruction) {
            $query->where('statut', '!=', 'en_construction');
        }

        // Filtres
        if ($request->filled('type')) {
            $query->byType($request->type);
        }

        if ($request->filled('statut')) {
            // Vérifier si l'option est activée dans les paramètres société
            $parametreSociete = \App\Models\ParametreSociete::first();
            $afficherAgencesConstruction = $parametreSociete && $parametreSociete->afficher_agences_construction;

            // Si l'utilisateur n'est pas super admin OU l'option n'est pas activée, et qu'il essaie de filtrer par "en_construction", ignorer ce filtre
            if (($isSuperAdmin && $afficherAgencesConstruction) || $request->statut !== 'en_construction') {
                $query->where('statut', $request->statut);
            }
        }

        if ($request->filled('region')) {
            $query->where(function ($q) use ($request) {
                $q->where('region', 'like', "%{$request->region}%")
                    ->orWhere('ville', 'like', "%{$request->region}%");
            });
        }

        if ($request->filled('ville')) {
            $query->where('ville', 'like', "%{$request->ville}%");
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('identifiant', 'like', "%{$search}%")
                    ->orWhere('libelle', 'like', "%{$search}%")
                    ->orWhere('ville', 'like', "%{$search}%")
                    ->orWhere('responsable', 'like', "%{$search}%");
            });
        }

        // Tri
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Si on demande toutes les agences (pour les formulaires)
        if ($request->has('all') || $request->get('per_page') === 'all') {
            // Si on veut tous les types (agences, entrepôts, dépôts), ne pas filtrer
            if ($request->get('tous_types') == '1') {
                // Charger TOUS les types d'agences sans filtre
                // Note: Le filtre "en_construction" est déjà appliqué plus haut si nécessaire
                $agences = $query->get();
            } else {
                // Filtrer seulement les agences (pas les entrepôts ni dépôts principaux)
                $agences = $query->agences()->get();
            }

            // Enrichir chaque agence avec l'identifiant de la ville adapté au schéma actif
            $nomsVilles = $agences->pluck('ville')->filter()->unique()->values();
            $villesParNom = $nomsVilles->isEmpty()
                ? collect()
                : \App\Models\Ville::query()->whereIn('nom', $nomsVilles)->get()->keyBy('nom');
            $colonnesAgence = UuidForeignKeyResolver::existingColumns('agences', ['ville_id', 'ville_uuid']);

            $agences = $agences->map(function ($agence) use ($villesParNom, $colonnesAgence) {
                $ville = $agence->ville ? $villesParNom->get($agence->ville) : null;

                if (in_array('ville_id', $colonnesAgence, true)) {
                    $agence->ville_id = $ville?->id;
                }

                if (in_array('ville_uuid', $colonnesAgence, true)) {
                    $agence->ville_uuid = $ville?->uuid;
                }

                return $agence;
            });

            return response()->json($agences);
        }

        // Mode paginé : Filtrage par type SAUF si tous_types=1 ou filtre type explicite
        if ($request->get('tous_types') != '1' && ! $request->filled('type')) {
            // Par défaut : ne montrer que les agences (pas les entrepôts ni dépôts)
            $query->where('type_agence', 'agence');
        }

        // Pagination
        $perPage = $request->get('per_page', 15);
        $agences = $query->paginate($perPage);

        // Ajouter les statistiques pour chaque agence
        $agences->getCollection()->transform(function ($agence) {
            try {
                $agence->nombre_vendeurs = $agence->nombre_vendeurs;
                $agence->stock_total = $agence->stock_total;
                $agence->chiffre_affaires_mensuel = $agence->getChiffreAffairesMensuel();
                $agence->alertes_stock = $agence->getAlertesStock();
            } catch (\Exception $e) {
                // En cas d'erreur, on met des valeurs par défaut
                $agence->nombre_vendeurs = 0;
                $agence->stock_total = 0;
                $agence->chiffre_affaires_mensuel = 0;
                $agence->alertes_stock = [];
            }

            return $agence;
        });

        return response()->json($agences);
    }

    public function store(Request $request)
    {
        try {
            $validated = $this->validateAgence($request);
            $validated['created_by'] = 'Système';

            $agence = Agence::create($validated);

            // Mettre à jour l'activité
            $agence->updateLastActivity();

            return response()->json([
                'message' => 'Agence créée avec succès',
                'agence' => $agence->load(['vendeurs', 'factures']),
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la création de l\'agence',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function show(string $agence)
    {
        $agenceModel = UuidForeignKeyResolver::findModel(Agence::class, $agence);

        if (! $agenceModel) {
            return response()->json(['message' => 'Agence introuvable'], 404);
        }

        $agenceModel->load([
            'ville',
            'vendeurs' => function ($query) {
                $query->where('actif', true);
            },
            'factures' => function ($query) {
                $query->where('statut', 'validée')->latest();
            },
            'stocksParEntrepot.article',
            'bordereauxLivraison' => function ($query) {
                $query->latest();
            },
        ]);

        // Statistiques détaillées
        try {
            $statistiques = [
                'nombre_vendeurs' => $agenceModel->nombre_vendeurs,
                'stock_total' => $agenceModel->stock_total,
                'nombre_articles' => $agenceModel->nombre_articles,
                'chiffre_affaires_mensuel' => $agenceModel->getChiffreAffairesMensuel(),
                'chiffre_affaires_annuel' => $agenceModel->getChiffreAffairesMensuel(null, date('Y')),
                'factures_mois' => $agenceModel->factures()->whereMonth('date_facture', date('m'))->count(),
                'alertes_stock' => $agenceModel->getAlertesStock(),
                'age_agence' => $agenceModel->age,
                'derniere_activite' => $agenceModel->derniere_activite,
            ];
        } catch (\Exception $e) {
            $statistiques = [
                'nombre_vendeurs' => 0,
                'stock_total' => 0,
                'nombre_articles' => 0,
                'chiffre_affaires_mensuel' => 0,
                'chiffre_affaires_annuel' => 0,
                'factures_mois' => 0,
                'alertes_stock' => [],
                'age_agence' => 0,
                'derniere_activite' => 'Jamais',
            ];
        }

        return response()->json([
            'agence' => $agenceModel,
            'statistiques' => $statistiques,
        ]);
    }

    public function update(Request $request, string $agence)
    {
        try {
            $agenceModel = UuidForeignKeyResolver::findModel(Agence::class, $agence);

            if (! $agenceModel) {
                return response()->json(['message' => 'Agence introuvable'], 404);
            }

            $validated = $this->validateAgence($request, $agenceModel->getKey());
            $validated['updated_by'] = 'Système';

            $agenceModel->update($validated);
            $agenceModel->updateLastActivity();

            return response()->json([
                'message' => 'Agence mise à jour avec succès',
                'agence' => $agenceModel->fresh(),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la mise à jour de l\'agence',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(string $agence)
    {
        $agenceModel = UuidForeignKeyResolver::findModel(Agence::class, $agence);

        if (! $agenceModel) {
            return response()->json(['message' => 'Agence introuvable'], 404);
        }

        // Vérifier les dépendances
        $dependances = $this->verifierDependances($agenceModel);

        if (! empty($dependances)) {
            return response()->json([
                'message' => 'Impossible de supprimer cette agence car elle a des dépendances',
                'dependances' => $dependances,
            ], 422);
        }

        $agenceModel->delete();

        return response()->json([
            'message' => 'Agence supprimée avec succès',
        ]);
    }

    public function statistiques(Request $request)
    {
        $agences = Agence::active()->excludeConstruction()->get();

        try {
            $stats = [
                'total_agences' => $agences->count(),
                'par_type' => $agences->groupBy('type_agence')->map->count(),
                'par_statut' => $agences->groupBy('statut')->map->count(),
                'par_region' => $agences->groupBy('region')->map->count(),
                'chiffre_affaires_total' => $agences->sum(function ($agence) {
                    try {
                        return $agence->getChiffreAffairesMensuel();
                    } catch (\Exception $e) {
                        return 0;
                    }
                }),
                'total_vendeurs' => $agences->sum('nombre_vendeurs'),
                'total_stock' => $agences->sum('stock_total'),
                'alertes_total' => $agences->sum(function ($agence) {
                    try {
                        return count($agence->getAlertesStock());
                    } catch (\Exception $e) {
                        return 0;
                    }
                }),
            ];
        } catch (\Exception $e) {
            $stats = [
                'total_agences' => 0,
                'par_type' => [],
                'par_statut' => [],
                'par_region' => [],
                'chiffre_affaires_total' => 0,
                'total_vendeurs' => 0,
                'total_stock' => 0,
                'alertes_total' => 0,
            ];
        }

        return response()->json($stats);
    }

    public function alertes(Request $request)
    {
        $agences = Agence::active()->excludeConstruction()->get();
        $alertes = [];

        foreach ($agences as $agence) {
            try {
                $alertesAgence = $agence->getAlertesStock();
                if (! empty($alertesAgence)) {
                    $alertes[] = [
                        'agence' => $agence->libelle,
                        'alertes' => $alertesAgence,
                    ];
                }
            } catch (\Exception $e) {
                // Ignorer les erreurs pour cette agence
                continue;
            }
        }

        return response()->json($alertes);
    }

    public function export(Request $request)
    {
        // Utiliser 'format' pour le type d'export, pas 'type' qui est utilisé pour filtrer
        $format = $request->query('format', 'pdf');
        $filtres = $request->only(['search', 'type_agence', 'type', 'statut', 'region', 'ville']);

        $query = Agence::query();

        // Appliquer les filtres
        foreach ($filtres as $filtre => $valeur) {
            if ($valeur) {
                switch ($filtre) {
                    case 'type_agence':
                    case 'type':
                        $query->byType($valeur);
                        break;
                    case 'search':
                        $query->where(function ($q) use ($valeur) {
                            $q->where('identifiant', 'like', "%{$valeur}%")
                                ->orWhere('libelle', 'like', "%{$valeur}%")
                                ->orWhere('ville', 'like', "%{$valeur}%")
                                ->orWhere('responsable', 'like', "%{$valeur}%");
                        });
                        break;
                    case 'statut':
                        $query->where('statut', $valeur);
                        break;
                    case 'region':
                        $query->byRegion($valeur);
                        break;
                    case 'ville':
                        $query->byVille($valeur);
                        break;
                }
            }
        }

        $agences = $query->get();

        // Créer d'abord le log pour avoir l'ID correct
        $log = \App\Models\ActivityLog::log(
            action: 'exported',
            user: auth()->user(),
            description: "Export des agences ($format)",
            properties: [
                'format' => $format,
                'filters' => $filtres,
                'total_agences' => $agences->count(),
                'exported_at' => now()->toISOString(),
            ]
        );

        // Générer le code avec l'ID du log créé
        $codeDocument = $log->code;

        // Mettre à jour le log avec le code_document dans les properties
        $properties = $log->properties ?? [];
        $properties['code_document'] = $codeDocument;
        $log->update(['properties' => $properties]);

        if (in_array($format, ['csv', 'txt'])) {
            $delimiter = ';';
            $mime = $format === 'csv' ? 'text/csv' : 'text/plain';

            $headers = [
                'Content-Type' => $mime,
                'Content-Disposition' => 'attachment; filename="agences_erp.'.$format.'"',
                'Cache-Control' => 'no-store, no-cache',
                'Pragma' => 'no-cache',
            ];

            $callback = function () use ($agences, $delimiter, $codeDocument) {
                $output = fopen('php://output', 'w');

                // Mentions légales
                $mentionsLegales = [
                    '============================================',
                    'BOZA INVESTMENT',
                    'RAPPORT DES AGENCES ERP',
                    '============================================',
                    '',
                    'CODE DU DOCUMENT : '.$codeDocument,
                    '',
                    "Logiciel : Exceltax Safe X I - Système de Gestion d'Entreprise Intégré",
                    'Version 1.0 - (c) '.date('Y').' Exceltax Safe X I',
                    '',
                    'Ce document est généré automatiquement par BOZA INVESTMENT',
                    'Toute reproduction ou modification non autorisée est interdite',
                    '============================================',
                    '',
                    'LISTE DES AGENCES',
                    '',
                ];

                foreach ($mentionsLegales as $ligne) {
                    fputcsv($output, [$ligne], $delimiter);
                }

                // En-têtes
                $headers = [
                    'Identifiant',
                    'Libellé',
                    'Type',
                    'Statut',
                    'Ville',
                    'Région',
                    'Adresse complète',
                    'Téléphone principal',
                    'Email',
                    'Responsable',
                    'Date d\'ouverture',
                    'Nombre d\'employés',
                    'Capacité de stockage (m²)',
                    'Zone de livraison',
                    'Rayon de livraison (km)',
                    'Chiffre d\'affaires mensuel',
                    'Nombre de vendeurs',
                    'Stock total',
                    'Dernière activité',
                ];
                fputcsv($output, $headers, $delimiter);

                // Données
                foreach ($agences as $agence) {
                    try {
                        $data = $agence->toExportArray();
                        fputcsv($output, array_values($data), $delimiter);
                    } catch (\Exception $e) {
                        // En cas d'erreur, on exporte les données de base
                        $data = [
                            $agence->identifiant ?? '',
                            $agence->libelle ?? '',
                            $agence->type_agence ?? '',
                            $agence->statut ?? '',
                            $agence->ville ?? '',
                            $agence->region ?? '',
                            $agence->localisation ?? '',
                            $agence->tel_1 ?? '',
                            $agence->email ?? '',
                            $agence->responsable ?? '',
                            $agence->date_ouverture ?? '',
                            $agence->nombre_employes ?? '',
                            $agence->capacite_stockage ?? '',
                            $agence->zone_livraison ? 'Oui' : 'Non',
                            $agence->rayon_livraison ?? '',
                            '0',
                            '0',
                            '0',
                            'Jamais',
                        ];
                        fputcsv($output, $data, $delimiter);
                    }
                }
                fclose($output);
            };

            return response()->stream($callback, 200, $headers);
        }

        // Export PDF
        $entreprise = \App\Models\ParametreSociete::first();

        $pdf = Pdf::loadView('pdf.agences_erp', [
            'agences' => $agences,
            'date_export' => now()->format('d/m/Y H:i'),
            'filtres' => $filtres,
            'entreprise' => $entreprise,
            'code_document' => $codeDocument,
        ]);

        return $pdf->download('agences_erp_'.$codeDocument.'.pdf');
    }

    public function regions()
    {
        try {
            $regions = Agence::distinct()->pluck('region')->filter()->sort()->values();

            return response()->json($regions);
        } catch (\Exception $e) {
            return response()->json([]);
        }
    }

    public function villes()
    {
        try {
            $villes = Agence::distinct()->pluck('ville')->filter()->sort()->values();

            return response()->json($villes);
        } catch (\Exception $e) {
            return response()->json([]);
        }
    }

    public function types()
    {
        $types = [
            'entrepot' => 'Entrepôt',
            'depot_principale' => 'Dépôt Principal',
            'agence' => 'Agence',
            'bureau' => 'Bureau',
            'direction' => 'Direction',
        ];

        return response()->json($types);
    }

    public function statuts()
    {
        $statuts = [
            'active' => 'Active',
            'inactive' => 'Inactive',
            'en_construction' => 'En Construction',
            'fermee' => 'Fermée',
        ];

        return response()->json($statuts);
    }

    public function validateAgence(Request $request, $agenceId = null): array
    {
        $ignoreIdentifiant = $agenceId ? ','.$agenceId : '';
        $rules = [
            'identifiant' => 'required|string|max:50|unique:agences,identifiant'.$ignoreIdentifiant,
            'libelle' => 'required|string|max:255',
            'ville' => 'required|string|max:100',
            'pays' => 'nullable|string|max:100',
            'code_postal' => 'nullable|string|max:20',
            'region' => 'nullable|string|max:100',
            'quartier' => 'nullable|string|max:100',
            'localisation' => 'required|string|max:500',
            'depot' => 'required|string|max:255',
            'tel_1' => 'required|string|max:20',
            'tel_2' => 'nullable|string|max:20',
            'fax' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'site_web' => 'nullable|url|max:255',
            'contact_urgence' => 'nullable|string|max:255',
            'tel_urgence' => 'nullable|string|max:20',
            'responsable' => 'required|string|max:255',
            'blocage_prix' => 'nullable|in:0,1,2',
            'code_comptable' => 'nullable|string|max:50',
            'compte_bancaire' => 'nullable|string|max:50',
            'banque' => 'nullable|string|max:255',
            'swift_code' => 'nullable|string|max:20',
            'iban' => 'nullable|string|max:50',
            'numero_contribuable' => 'nullable|string|max:50',
            'registre_commerce' => 'nullable|string|max:50',
            'numero_cnss' => 'nullable|string|max:50',
            'type_agence' => 'required|in:entrepot,depot_principale,agence,bureau,direction',
            'statut' => 'required|in:active,inactive,en_construction,fermee',
            'date_ouverture' => 'nullable|date',
            'date_fermeture' => 'nullable|date|after_or_equal:date_ouverture',
            'capacite_stockage' => 'nullable|integer|min:0',
            'capacite_vente' => 'nullable|integer|min:0',
            'nombre_employes' => 'nullable|integer|min:0',
            'horaires_ouverture' => 'nullable|string|max:255',
            'jours_fermeture' => 'nullable|string|max:255',
            'systeme_securite' => 'boolean',
            'camera_surveillance' => 'boolean',
            'garde_securite' => 'boolean',
            'zone_livraison' => 'boolean',
            'zone_couverture' => 'nullable|string|max:255',
            'rayon_livraison' => 'nullable|numeric|min:0',
            'notes_maintenance' => 'nullable|string',
            'equipements' => 'nullable|string',
            'commentaires' => 'nullable|string',
        ];

        if (UuidForeignKeyResolver::hasColumn('agences', 'ville_id') && UuidForeignKeyResolver::hasColumn('villes', 'id')) {
            $rules['ville_id'] = 'nullable|exists:villes,id';
        }

        if (UuidForeignKeyResolver::hasColumn('agences', 'ville_uuid') && UuidForeignKeyResolver::hasColumn('villes', 'uuid')) {
            $rules['ville_uuid'] = 'nullable|exists:villes,uuid';
        }

        $messages = [
            'identifiant.required' => 'L\'identifiant est obligatoire',
            'identifiant.unique' => 'Cet identifiant existe déjà',
            'identifiant.max' => 'L\'identifiant ne peut pas dépasser 50 caractères',
            'libelle.required' => 'Le libellé est obligatoire',
            'libelle.max' => 'Le libellé ne peut pas dépasser 255 caractères',
            'ville.required' => 'La ville est obligatoire',
            'ville.max' => 'La ville ne peut pas dépasser 100 caractères',
            'localisation.required' => 'La localisation est obligatoire',
            'localisation.max' => 'La localisation ne peut pas dépasser 500 caractères',
            'depot.required' => 'Le dépôt est obligatoire',
            'depot.max' => 'Le dépôt ne peut pas dépasser 255 caractères',
            'tel_1.required' => 'Le téléphone principal est obligatoire',
            'tel_1.max' => 'Le téléphone ne peut pas dépasser 20 caractères',
            'responsable.required' => 'Le responsable est obligatoire',
            'responsable.max' => 'Le nom du responsable ne peut pas dépasser 255 caractères',
            'type_agence.required' => 'Le type d\'agence est obligatoire',
            'type_agence.in' => 'Le type d\'agence doit être entrepot, depot_principale, agence, bureau ou direction',
            'statut.required' => 'Le statut est obligatoire',
            'statut.in' => 'Le statut doit être active, inactive, en_construction ou fermee',
            'email.email' => 'L\'email doit être valide',
            'email.max' => 'L\'email ne peut pas dépasser 255 caractères',
            'site_web.url' => 'Le site web doit être une URL valide',
            'date_fermeture.after_or_equal' => 'La date de fermeture doit être postérieure ou égale à la date d\'ouverture',
            'capacite_stockage.integer' => 'La capacité de stockage doit être un nombre entier',
            'capacite_stockage.min' => 'La capacité de stockage doit être positive',
            'capacite_vente.integer' => 'La capacité de vente doit être un nombre entier',
            'capacite_vente.min' => 'La capacité de vente doit être positive',
            'nombre_employes.integer' => 'Le nombre d\'employés doit être un nombre entier',
            'nombre_employes.min' => 'Le nombre d\'employés doit être positif',
            'rayon_livraison.numeric' => 'Le rayon de livraison doit être un nombre',
            'rayon_livraison.min' => 'Le rayon de livraison doit être positif',
        ];

        return $request->validate($rules, $messages);
    }

    private function verifierDependances(Agence $agence): array
    {
        $dependances = [];

        try {
            if ($agence->vendeurs()->count() > 0) {
                $dependances[] = 'Vendeurs associés';
            }
        } catch (\Exception $e) {
            // Ignorer l'erreur
        }

        try {
            if ($agence->factures()->count() > 0) {
                $dependances[] = 'Factures associées';
            }
        } catch (\Exception $e) {
            // Ignorer l'erreur
        }

        try {
            if ($agence->stocksParEntrepot()->count() > 0) {
                $dependances[] = 'Stocks associés';
            }
        } catch (\Exception $e) {
            // Ignorer l'erreur
        }

        try {
            if ($agence->articles()->count() > 0) {
                $dependances[] = 'Articles associés';
            }
        } catch (\Exception $e) {
            // Ignorer l'erreur
        }

        return $dependances;
    }

    /**
     * Récupérer les agences qui ont des articles en stock
     */
    public function agencesAvecArticles()
    {
        try {
            // Exclure les agences en construction selon les paramètres société
            $useUuid = UuidForeignKeyResolver::hasColumn('agences', 'uuid')
                && UuidForeignKeyResolver::hasColumn('stocks_par_agence', 'entrepot_uuid');

            $query = Agence::whereExists(function ($query) use ($useUuid) {
                $query->select(DB::raw(1))
                    ->from('stocks_par_agence')
                    ->whereColumn(
                        $useUuid ? 'stocks_par_agence.entrepot_uuid' : 'stocks_par_agence.entrepot_id',
                        $useUuid ? 'agences.uuid' : 'agences.id',
                    );
            })
                ->select(UuidForeignKeyResolver::selectColumns('agences', [
                    'id', 'uuid', 'identifiant', 'libelle', 'ville', 'type_agence', 'statut',
                ]))
                ->where('statut', 'active')
                ->excludeConstruction();

            $agences = $query->orderBy('libelle')->get();

            return response()->json($agences);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la récupération des agences avec articles',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
