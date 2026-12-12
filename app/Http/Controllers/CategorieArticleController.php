<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\ParametreSociete;
use App\Models\TypeElementCompte;
use App\Services\CategorieArticleSyncService;
use App\Services\UuidForeignKeyResolver;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CategorieArticleController extends Controller
{
    // Liste des catégories avec nombre d'articles
    public function index(Request $request): JsonResponse
    {
        $colonneParente = UuidForeignKeyResolver::columnFor('categorie_articles', 'categorie_parente_uuid');
        $colonneResponsable = UuidForeignKeyResolver::columnFor('categorie_articles', 'responsable_uuid');
        $colonneCategorieArticle = UuidForeignKeyResolver::columnFor('articles', 'categorie_uuid');

        $query = CategorieArticle::query()
            ->withCount('articles')
            ->with([
                'categorieParente:id,code,libelle',
                'responsable:id,name,email',
                'createdBy:id,name,email',
                'updatedBy:id,name,email',
            ]);

        if ($request->filled('recherche')) {
            $recherche = $request->string('recherche')->toString();
            $query->where(function ($builder) use ($recherche) {
                $builder->where('code', 'like', "%{$recherche}%")
                    ->orWhere('libelle', 'like', "%{$recherche}%")
                    ->orWhere('description', 'like', "%{$recherche}%");
            });
        }

        if ($request->filled('type_element')) {
            $query->where('type_element', $request->string('type_element')->toString());
        }

        if ($request->filled('statut')) {
            $query->where('actif', $request->string('statut')->toString() === 'actif');
        }

        if ($request->filled('conditionnement')) {
            $query->where('conditionnement', 'like', '%'.$request->string('conditionnement')->toString().'%');
        }

        if ($request->filled('date_debut')) {
            $query->whereDate('created_at', '>=', $request->date('date_debut'));
        }

        if ($request->filled('date_fin')) {
            $query->whereDate('created_at', '<=', $request->date('date_fin'));
        }

        if ($request->boolean('crees_aujourdhui')) {
            $query->whereDate('created_at', today());
        }

        $query->latest()->latest('id');

        if ($request->boolean('paginated')) {
            $paginator = $query->paginate(10)->withQueryString();
            $payload = $paginator->toArray();
            $categorieStats = CategorieArticle::query()
                ->selectRaw('COUNT(*) as total')
                ->selectRaw('COALESCE(SUM(CASE WHEN actif = 1 THEN 1 ELSE 0 END), 0) as actives')
                ->selectRaw('COALESCE(SUM(CASE WHEN '.$colonneParente.' IS NOT NULL THEN 1 ELSE 0 END), 0) as hierarchiques')
                ->selectRaw('COALESCE(SUM(CASE WHEN '.$colonneResponsable.' IS NOT NULL THEN 1 ELSE 0 END), 0) as avec_responsable')
                ->selectRaw('COALESCE(SUM(CASE WHEN synchronisation_erp = 1 THEN 1 ELSE 0 END), 0) as synchronisees')
                ->selectRaw('COALESCE(SUM(CASE WHEN seuil_alerte > 0 THEN 1 ELSE 0 END), 0) as avec_alerte')
                ->selectRaw('COALESCE(SUM(CASE WHEN DATE(created_at) = ? THEN 1 ELSE 0 END), 0) as creees_aujourdhui', [today()->toDateString()])
                ->first();
            $articleStats = Article::query()
                ->selectRaw('COUNT(*) as total')
                ->selectRaw('COUNT(DISTINCT '.$colonneCategorieArticle.') as categories_avec_articles')
                ->first();
            $payload['stats'] = [
                'total' => (int) $categorieStats->total,
                'actives' => (int) $categorieStats->actives,
                'total_articles' => (int) $articleStats->total,
                'avec_articles' => (int) $articleStats->categories_avec_articles,
                'hierarchiques' => (int) $categorieStats->hierarchiques,
                'avec_responsable' => (int) $categorieStats->avec_responsable,
                'synchronisees' => (int) $categorieStats->synchronisees,
                'avec_alerte' => (int) $categorieStats->avec_alerte,
                'creees_aujourdhui' => (int) $categorieStats->creees_aujourdhui,
            ];

            return response()->json($payload);
        }

        $categories = $query->get();

        return response()->json($categories);
    }

    // Liste de toutes les catégories pour les formulaires
    public function getAll(Request $request): JsonResponse
    {
        $query = CategorieArticle::query()
            ->select(
                'id',
                'uuid',
                'code',
                'libelle',
                'type_element',
                'conditionnement',
                'compte_comptable',
                'perissable',
                'duree_conservation',
            );

        if (! $request->boolean('include_inactive')) {
            $query->where('actif', true);
        }

        $categories = $query
            ->orderBy('libelle')
            ->get();

        return response()->json($categories);
    }

    // Liste des types d'éléments pour le formulaire
    public function getTypesElements()
    {
        $typesElements = TypeElementCompte::getTypesActifs();

        return response()->json($typesElements);
    }

    // Liste des utilisateurs pour les responsables
    public function getUtilisateurs()
    {
        try {
            // Vérifier si la colonne 'actif' existe avant de l'utiliser
            $hasActifColumn = \Schema::hasColumn('users', 'actif');

            $query = \App\Models\User::select('id', 'name', 'email');

            if ($hasActifColumn) {
                $query->where('actif', true);
            }

            $utilisateurs = $query->orderBy('name')->get();

            return response()->json($utilisateurs);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des utilisateurs', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Retourner une liste vide en cas d'erreur
            return response()->json([]);
        }
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|unique:categorie_articles,code',
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type_element' => 'required|in:matiere_premiere,marchandise,produit_fini,emballage,service,autre,fourniture,immobilisation',
            'conditionnement' => 'nullable|string|max:255',
            'compte_comptable' => 'nullable|string|max:50',
            'actif' => 'boolean',
            // Nouveaux champs ERP
            'categorie_parente_id' => 'nullable|exists:categorie_articles,id',

            'categorie_parente_uuid' => 'nullable|exists:categorie_articles,uuid',
            'responsable_id' => 'nullable|exists:users,id',

            'responsable_uuid' => 'nullable|exists:users,uuid',
            'responsable_nom' => 'nullable|string|max:150',
            'responsable_contact' => 'nullable|string|max:150',
            'niveau_hierarchique' => 'nullable|integer|min:1|max:10',
            'seuil_alerte' => 'nullable|numeric|min:0',
            'stock_maximum' => 'nullable|numeric|min:0',
            'conditions_stockage' => 'nullable|string|max:50',
            'duree_conservation' => 'nullable|integer|min:0',
            'perissable' => 'boolean',
            'methode_valorisation' => 'nullable|string|in:CMUP,FIFO,LIFO,FEFO,PEPS,DEPS,CUMP,PRMP',
            'gestion_lot' => 'boolean',
            'prefixe_lot' => 'nullable|string|max:50',
            'section_analytique' => 'nullable|string|max:100',
            'code_analytique' => 'nullable|string|max:50',
            'remises_autorisees' => 'nullable|array',
            'remises_autorisees.*.motif_remise_id' => 'nullable',
            'remises_autorisees.*.taux_remise_id' => 'nullable',
            'remises_autorisees.*.libelle' => 'nullable|string|max:100',
            'remises_autorisees.*.type' => 'nullable|string|in:pourcentage,montant',
            'remises_autorisees.*.valeur' => 'nullable|numeric|min:0',
            'tags' => 'nullable|string|max:500',
            'notes_internes' => 'nullable|string',
            'synchronisation_erp' => 'boolean',
        ]);

        $data = \App\Services\UuidForeignKeyResolver::resolve($data, [
            'categorie_parente' => 'categorie_articles',
            'responsable' => 'users',
        ]);

        // Ne garder que les colonnes existantes (compatibilité si migration non exécutée).
        $colonnes = \Illuminate\Support\Facades\Schema::getColumnListing('categorie_articles');
        $data = array_intersect_key($data, array_flip($colonnes));

        // Valeurs par défaut pour les nouveaux champs
        $data['niveau_hierarchique'] = $data['niveau_hierarchique'] ?? 1;
        $data['seuil_alerte'] = $data['seuil_alerte'] ?? 0;
        $data['stock_maximum'] = $data['stock_maximum'] ?? 0;
        $data['duree_conservation'] = $data['duree_conservation'] ?? 0;
        $data['perissable'] = $data['perissable'] ?? false;
        $data['gestion_lot'] = $data['gestion_lot'] ?? false;
        $data['synchronisation_erp'] = $data['synchronisation_erp'] ?? false;

        // Enregistrer qui a créé l'élément
        if (auth()->check()) {
            $data['created_by'] = auth()->id();
        }

        $categorie = CategorieArticle::create($data);

        return response()->json($categorie->load(['createdBy', 'updatedBy']));
    }

    public function update(Request $request, CategorieArticle $categorie)
    {
        $data = $request->validate([
            'code' => 'required|unique:categorie_articles,code,'.$categorie->id,
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type_element' => 'required|in:matiere_premiere,marchandise,produit_fini,emballage,service,autre,fourniture,immobilisation',
            'conditionnement' => 'nullable|string|max:255',
            'compte_comptable' => 'nullable|string|max:50',
            'actif' => 'boolean',
            // Nouveaux champs ERP
            'categorie_parente_id' => 'nullable|exists:categorie_articles,id',

            'categorie_parente_uuid' => 'nullable|exists:categorie_articles,uuid',
            'responsable_id' => 'nullable|exists:users,id',

            'responsable_uuid' => 'nullable|exists:users,uuid',
            'responsable_nom' => 'nullable|string|max:150',
            'responsable_contact' => 'nullable|string|max:150',
            'niveau_hierarchique' => 'nullable|integer|min:1|max:10',
            'seuil_alerte' => 'nullable|numeric|min:0',
            'stock_maximum' => 'nullable|numeric|min:0',
            'conditions_stockage' => 'nullable|string|max:50',
            'duree_conservation' => 'nullable|integer|min:0',
            'perissable' => 'boolean',
            'methode_valorisation' => 'nullable|string|in:CMUP,FIFO,LIFO,FEFO,PEPS,DEPS,CUMP,PRMP',
            'gestion_lot' => 'boolean',
            'prefixe_lot' => 'nullable|string|max:50',
            'section_analytique' => 'nullable|string|max:100',
            'code_analytique' => 'nullable|string|max:50',
            'remises_autorisees' => 'nullable|array',
            'remises_autorisees.*.motif_remise_id' => 'nullable',
            'remises_autorisees.*.taux_remise_id' => 'nullable',
            'remises_autorisees.*.libelle' => 'nullable|string|max:100',
            'remises_autorisees.*.type' => 'nullable|string|in:pourcentage,montant',
            'remises_autorisees.*.valeur' => 'nullable|numeric|min:0',
            'tags' => 'nullable|string|max:500',
            'notes_internes' => 'nullable|string',
            'synchronisation_erp' => 'boolean',
        ]);

        $data = \App\Services\UuidForeignKeyResolver::resolve($data, [
            'categorie_parente' => 'categorie_articles',
            'responsable' => 'users',
        ]);

        // Ne garder que les colonnes existantes (compatibilité si migration non exécutée).
        $colonnes = \Illuminate\Support\Facades\Schema::getColumnListing('categorie_articles');
        $data = array_intersect_key($data, array_flip($colonnes));

        // Valeurs par défaut pour les nouveaux champs
        $data['niveau_hierarchique'] = $data['niveau_hierarchique'] ?? 1;
        $data['seuil_alerte'] = $data['seuil_alerte'] ?? 0;
        $data['stock_maximum'] = $data['stock_maximum'] ?? 0;
        $data['duree_conservation'] = $data['duree_conservation'] ?? 0;
        $data['perissable'] = $data['perissable'] ?? false;
        $data['gestion_lot'] = $data['gestion_lot'] ?? false;
        $data['synchronisation_erp'] = $data['synchronisation_erp'] ?? false;

        // Enregistrer qui a modifié l'élément
        if (auth()->check()) {
            $data['updated_by'] = auth()->id();
        }

        $categorie->update($data);

        return response()->json($categorie->load(['createdBy', 'updatedBy']));

        // Synchronisation inverse si la catégorie provient de la gestion de production
        $syncService = new CategorieArticleSyncService;
        if ($syncService->canSync($categorie)) {
            try {
                $syncService->syncToSource($categorie);
                $categorie->refresh(); // Recharger les données mises à jour
            } catch (\Exception $e) {
                // Log l'erreur mais ne pas faire échouer la mise à jour
                Log::warning("Échec de la synchronisation inverse pour la catégorie {$categorie->id}: ".$e->getMessage());
            }
        }

        return response()->json($categorie);
    }

    public function destroy(CategorieArticle $categorie)
    {
        if ($categorie->articles()->count() > 0) {
            return response()->json(['error' => 'Impossible de supprimer une catégorie qui contient des articles'], 400);
        }
        $categorie->delete();

        return response()->noContent();
    }

    public function export(Request $request, $format)
    {
        // Charger les catégories avec les relations
        $query = CategorieArticle::with(['categorieParente', 'responsable'])
            ->withCount('articles');

        if ($request->filled('recherche')) {
            $recherche = $request->recherche;
            $query->where(function ($q) use ($recherche) {
                $q->where('code', 'like', "%{$recherche}%")
                    ->orWhere('libelle', 'like', "%{$recherche}%")
                    ->orWhere('description', 'like', "%{$recherche}%");
            });
        }

        if ($request->filled('type_element')) {
            $query->where('type_element', $request->type_element);
        }

        if ($request->filled('statut')) {
            $query->where('actif', $request->statut === 'actif');
        }

        if ($request->filled('conditionnement')) {
            $query->where('conditionnement', 'like', '%'.$request->conditionnement.'%');
        }

        if ($request->filled('date_debut')) {
            $query->whereDate('created_at', '>=', $request->date_debut);
        }

        if ($request->filled('date_fin')) {
            $query->whereDate('created_at', '<=', $request->date_fin);
        }

        if ($request->boolean('crees_aujourdhui')) {
            $query->whereDate('created_at', today());
        }

        $categories = $query->orderBy('code')->get();

        // Ajouter les labels pour le type d'élément
        $categories->transform(function ($categorie) {
            $labels = [
                'marchandise' => 'Marchandise',
                'matiere_premiere' => 'Matière Première',
                'produit_fini' => 'Produit Fini',
                'emballage' => 'Emballage',
                'service' => 'Service',
                'autre' => 'Autre',
            ];
            $categorie->type_element_label = $labels[$categorie->type_element] ?? $categorie->type_element;

            return $categorie;
        });

        // Calculer les statistiques
        $stats = [
            'total' => $categories->count(),
            'actives' => $categories->where('actif', true)->count(),
            'total_articles' => $categories->sum('articles_count'),
            'avec_articles' => $categories->where('articles_count', '>', 0)->count(),
        ];

        if ($format === 'pdf') {
            // Créer d'abord le log pour avoir l'ID correct
            $log = \App\Models\ActivityLog::log(
                action: 'exported',
                user: auth()->user(),
                description: "Export des catégories d'articles ($format)",
                properties: [
                    'format' => $format,
                    'total_categories' => $categories->count(),
                    'exported_at' => now()->toISOString(),
                ]
            );

            // Générer le code avec l'ID du log créé
            $codeDocument = $log->code;

            // Mettre à jour le log avec le code_document dans les properties
            $properties = $log->properties ?? [];
            $properties['code_document'] = $codeDocument;
            $log->update(['properties' => $properties]);

            // Récupérer les informations de la société depuis la base de données
            $entreprise = ParametreSociete::first();

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.categories-articles', [
                'categories' => $categories,
                'stats' => $stats,
                'entreprise' => $entreprise,
                'code_document' => $codeDocument,
            ]);

            // Configuration du PDF - Orientation portrait pour plus de hauteur
            $pdf->setPaper('a4', 'portrait');

            $filename = 'categories_articles_'.$codeDocument.'.pdf';

            return $pdf->download($filename);
        }

        if ($format === 'csv') {
            // Créer d'abord le log pour avoir l'ID correct
            $log = \App\Models\ActivityLog::log(
                action: 'exported',
                user: auth()->user(),
                description: "Export des catégories d'articles ($format)",
                properties: [
                    'format' => $format,
                    'total_categories' => $categories->count(),
                    'exported_at' => now()->toISOString(),
                ]
            );

            // Générer le code avec l'ID du log créé
            $codeDocument = $log->code;

            // Mettre à jour le log avec le code_document dans les properties
            $properties = $log->properties ?? [];
            $properties['code_document'] = $codeDocument;
            $log->update(['properties' => $properties]);

            $filename = 'categories_articles_'.$codeDocument.'.csv';

            $callback = function () use ($categories, $codeDocument) {
                $file = fopen('php://output', 'w');

                // Mentions légales
                $mentionsLegales = [
                    '============================================',
                    'BOZA INVESTMENT',
                    "RAPPORT DES CATÉGORIES D'ARTICLES",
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
                    "LISTE DES CATÉGORIES D'ARTICLES",
                    '',
                ];

                foreach ($mentionsLegales as $ligne) {
                    fputcsv($file, [$ligne], ';');
                }

                // BOM UTF-8 pour Excel
                fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

                // En-têtes
                fputcsv($file, [
                    'Code',
                    'Libellé',
                    'Description',
                    'Type',
                    'Conditionnement',
                    'Articles',
                    'Statut',
                    'Catégorie Parente',
                    'Responsable',
                    'Niveau Hiérarchique',
                    'Seuil Alerte',
                    'Stock Maximum',
                    'Conditions Stockage',
                    'Durée Conservation (jours)',
                    'Tags',
                    'Synchronisation ERP',
                    'Date Création',
                    'Dernière Modification',
                ], ';');

                // Données
                foreach ($categories as $categorie) {
                    fputcsv($file, [
                        $categorie->code,
                        $categorie->libelle,
                        $categorie->description,
                        $categorie->type_element_label,
                        $categorie->conditionnement ?? '',
                        $categorie->articles_count,
                        $categorie->actif ? 'Actif' : 'Inactif',
                        $categorie->categorieParente->libelle ?? '',
                        $categorie->responsable->name ?? '',
                        $categorie->niveau_hierarchique ?? 1,
                        $categorie->seuil_alerte ?? 0,
                        $categorie->stock_maximum ?? 0,
                        $categorie->conditions_stockage ?? '',
                        $categorie->duree_conservation ?? 0,
                        $categorie->tags ?? '',
                        $categorie->synchronisation_erp ? 'Oui' : 'Non',
                        $categorie->created_at?->format('d/m/Y H:i'),
                        $categorie->updated_at?->format('d/m/Y H:i'),
                    ], ';');
                }

                fclose($file);
            };

            return response()->stream($callback, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"$filename\"",
            ]);
        }

        if ($format === 'txt') {
            // Créer d'abord le log pour avoir l'ID correct
            $log = \App\Models\ActivityLog::log(
                action: 'exported',
                user: auth()->user(),
                description: "Export des catégories d'articles ($format)",
                properties: [
                    'format' => $format,
                    'total_categories' => $categories->count(),
                    'exported_at' => now()->toISOString(),
                ]
            );

            // Générer le code avec l'ID du log créé
            $codeDocument = $log->code;

            // Mettre à jour le log avec le code_document dans les properties
            $properties = $log->properties ?? [];
            $properties['code_document'] = $codeDocument;
            $log->update(['properties' => $properties]);

            $filename = 'categories_articles_'.$codeDocument.'.txt';

            $content = str_repeat('=', 80)."\n";
            $content .= "BOZA INVESTMENT\n";
            $content .= "RAPPORT DES CATÉGORIES D'ARTICLES\n";
            $content .= str_repeat('=', 80)."\n\n";
            $content .= 'CODE DU DOCUMENT : '.$codeDocument."\n\n";
            $content .= "Logiciel : Exceltax Safe X I - Système de Gestion d'Entreprise Intégré\n";
            $content .= 'Version 1.0 - (c) '.date('Y')." Exceltax Safe X I \n\n";
            $content .= "Ce document est généré automatiquement par BOZA INVESTMENT\n";
            $content .= "Toute reproduction ou modification non autorisée est interdite\n";
            $content .= str_repeat('=', 80)."\n\n";
            $content .= "STATISTIQUES :\n";
            $content .= 'Nombre de catégories : '.$stats['total']."\n";
            $content .= 'Catégories actives : '.$stats['actives']."\n";
            $content .= 'Total articles : '.$stats['total_articles']."\n\n";
            $content .= str_repeat('=', 80)."\n\n";

            foreach ($categories as $index => $categorie) {
                $content .= ($index + 1).'. '.$categorie->code.' - '.$categorie->libelle."\n";
                $content .= str_repeat('-', 80)."\n";
                $content .= '   Description      : '.($categorie->description ?? 'Aucune description')."\n";
                $content .= '   Type             : '.$categorie->type_element_label."\n";
                $content .= '   Conditionnement  : '.($categorie->conditionnement ?? '-')."\n";
                $content .= '   Statut           : '.($categorie->actif ? 'Actif' : 'Inactif')."\n";
                $content .= '   Articles         : '.$categorie->articles_count."\n";

                if ($categorie->categorieParente) {
                    $content .= '   Parent           : '.$categorie->categorieParente->libelle."\n";
                }

                if ($categorie->responsable) {
                    $content .= '   Responsable      : '.$categorie->responsable->name."\n";
                }

                $content .= '   Niveau           : '.($categorie->niveau_hierarchique ?? 1)."\n";

                if ($categorie->seuil_alerte > 0) {
                    $content .= '   Seuil Alerte     : '.$categorie->seuil_alerte."\n";
                }

                if ($categorie->stock_maximum > 0) {
                    $content .= '   Stock Maximum    : '.$categorie->stock_maximum."\n";
                }

                if ($categorie->conditions_stockage) {
                    $content .= '   Conditions       : '.$categorie->conditions_stockage."\n";
                }

                if ($categorie->duree_conservation > 0) {
                    $content .= '   Conservation     : '.$categorie->duree_conservation." jours\n";
                }

                if ($categorie->tags) {
                    $content .= '   Tags             : '.$categorie->tags."\n";
                }

                $content .= '   Synchro ERP      : '.($categorie->synchronisation_erp ? 'Oui' : 'Non')."\n";
                $content .= '   Création         : '.$categorie->created_at?->format('d/m/Y H:i')."\n";
                $content .= '   Modification     : '.$categorie->updated_at?->format('d/m/Y H:i')."\n";
                $content .= "\n";
            }

            $content .= str_repeat('=', 80)."\n";
            $content .= "                     Fin du rapport - BOZA INVESTMENT\n";
            $content .= "                     Logiciel : Exceltax Safe X I\n";
            $content .= str_repeat('=', 80)."\n";

            return response($content, 200, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"$filename\"",
            ]);
        }

        return response()->json(['error' => 'Format invalide'], 400);
    }

    /**
     * Génère automatiquement le code de catégorie
     */
    public function genererCodeCategorie(Request $request)
    {
        $typeElement = $request->input('type_element');
        $prefixe = $request->input('prefixe'); // Préfixe personnalisé

        if (! $typeElement) {
            return response()->json(['error' => 'Type d\'élément requis'], 400);
        }

        // Si aucun préfixe n'est fourni, utiliser les préfixes par défaut selon le type
        if (! $prefixe) {
            $prefixes = [
                'marchandise' => 'MARC',
                'matiere_premiere' => 'MATP',
                'produit_fini' => 'PROD',
                'emballage' => 'EMBL',
                'service' => 'SERV',
                'autre' => 'AUTR',
            ];
            $prefixe = $prefixes[$typeElement] ?? 'AUTR';
        }

        // S'assurer que le préfixe fait au moins 4 caractères
        $prefixe = strtoupper($prefixe);
        if (strlen($prefixe) < 4) {
            $prefixe = str_pad($prefixe, 4, 'X', STR_PAD_RIGHT);
        }

        // Trouver le dernier numéro pour ce préfixe spécifique
        $derniereCategorie = CategorieArticle::where('code', 'LIKE', $prefixe.'%')
            ->orderBy('code', 'desc')
            ->first();

        $prochainNumero = 1;
        if ($derniereCategorie) {
            // Extraire le numéro du code existant (après le préfixe)
            if (preg_match('/^'.preg_quote($prefixe, '/').'(\d+)$/', $derniereCategorie->code, $matches)) {
                $prochainNumero = (int) $matches[1] + 1;
            }
        }

        // Formater le numéro sur 4 chiffres
        $nouveauCode = $prefixe.str_pad($prochainNumero, 4, '0', STR_PAD_LEFT);

        return response()->json([
            'code' => $nouveauCode,
        ]);
    }

    /**
     * Obtient les informations de synchronisation d'une catégorie
     */
    public function getSyncInfo(CategorieArticle $categorie)
    {
        $syncService = new CategorieArticleSyncService;
        $syncInfo = $syncService->getSyncInfo($categorie);

        return response()->json($syncInfo);
    }

    /**
     * Générer le PDF des détails d'une catégorie
     */
    public function pdf($id)
    {
        try {
            $categorie = CategorieArticle::with([
                'categorieParente',
                'responsable',
                'createdBy',
                'updatedBy',
                'articles',
            ])->findOrFail($id);

            // Récupérer les informations de l'entreprise
            $entreprise = ParametreSociete::first();

            // Générer un code document unique
            $codeDocument = 'CAT-DET-'.now()->format('Ymd-His').'-'.strtoupper(substr(md5($categorie->code), 0, 6));

            // Générer le PDF
            $pdf = Pdf::loadView('pdf.categorie-detail', [
                'categorie' => $categorie,
                'entreprise' => $entreprise,
                'code_document' => $codeDocument,
            ]);

            // Configuration du PDF
            $pdf->setPaper('a4', 'portrait');
            $pdf->setOption('margin-top', '10mm');
            $pdf->setOption('margin-bottom', '10mm');
            $pdf->setOption('margin-left', '8mm');
            $pdf->setOption('margin-right', '8mm');

            $filename = 'categorie_'.$categorie->code.'_'.now()->format('Y-m-d').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF catégorie', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de la génération du PDF',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
