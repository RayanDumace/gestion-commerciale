<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Services\ArticleReverseSyncService;
use Barryvdh\DomPDF\Facade\Pdf;

use App\Models\Article;
use App\Models\ParametreSociete;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $query = Article::with(['categorie', 'categorieMP', 'responsable', 'agence', 'createdBy', 'updatedBy']);

        // Filtrage par agence (via stocks_par_agence) selon le rôle
        $user = auth()->user();
        if ($user && !$user->canViewAllAgencies()) {
            $agenceId = $user->getAgenceId();
            if ($agenceId) {
                // Utiliser directement la table stocks_par_agence pour filtrer par agence
                $query->whereExists(function ($subQuery) use ($agenceId) {
                    $subQuery->select(DB::raw(1))
                        ->from('stocks_par_agence')
                        ->whereColumn('stocks_par_agence.article_id', 'articles.id')
                        ->where('stocks_par_agence.entrepot_id', $agenceId);
                });
            } else {
                // Si l'utilisateur n'a pas d'agence, ne rien retourner
                $query->whereRaw('1 = 0');
            }
        } elseif ($user && $user->canViewAllAgencies() && $request->has('agence_id') && $request->agence_id) {
            // Si superviseur/super admin, permettre un filtre manuel par agence
            $query->whereExists(function ($subQuery) use ($request) {
                $subQuery->select(DB::raw(1))
                    ->from('stocks_par_agence')
                    ->whereColumn('stocks_par_agence.article_id', 'articles.id')
                    ->where('stocks_par_agence.entrepot_id', $request->agence_id);
            });
        }

        // Filtrage par catégorie
        if ($request->has('categorie_id') && $request->categorie_id) {
            $query->where('categorie_id', $request->categorie_id);
        }

        // Filtrage par type
        if ($request->has('type') && $request->type) {
            $query->where('type', $request->type);
        }

        // Filtrage par statut
        if ($request->has('actif') && $request->actif !== '') {
            $query->where('actif', $request->actif);
        }

        // Filtrage par prix
        if ($request->has('prix_min') && $request->prix_min) {
            $query->where('prix_detailant', '>=', $request->prix_min);
        }
        if ($request->has('prix_max') && $request->prix_max) {
            $query->where('prix_detailant', '<=', $request->prix_max);
        }

        // Filtrage par date
        if ($request->has('date_debut') && $request->date_debut) {
            $query->whereDate('created_at', '>=', $request->date_debut);
        }
        if ($request->has('date_fin') && $request->date_fin) {
            $query->whereDate('created_at', '<=', $request->date_fin);
        }

        // Recherche par nom ou code
        if ($request->has('recherche') && $request->recherche) {
            $recherche = $request->recherche;
            $query->where(function ($q) use ($recherche) {
                $q->where('nom', 'like', "%{$recherche}%")
                    ->orWhere('code', 'like', "%{$recherche}%");
            });
        }

        // Tri
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Retourner tous les articles (pas de pagination pour le composant Vue)
        $articles = $query->get();

        // Si on demande les stocks par entrepôt
        if ($request->has('with_stocks') && $request->with_stocks) {
            $articleIds = $articles->pluck('id');
            
            // Récupérer tous les stocks par agence pour tous les articles
            $stocksParAgence = DB::table('stocks_par_agence')
                ->select('article_id', 'entrepot_id', 'stock_actuel')
                ->whereIn('article_id', $articleIds)
                ->get()
                ->groupBy('article_id');

            // Ajouter les stocks par agence à chaque article
            foreach ($articles as $article) {
                $article->stocksParEntrepot = $stocksParAgence->get($article->id, collect());
            }
        }

        // Si un entrepôt est spécifié, ajouter le stock par entrepôt
        if ($request->has('entrepot_id') && $request->entrepot_id) {
            $articleIds = $articles->pluck('id');
            $stocks = DB::table('stocks_par_agence')
                ->whereIn('article_id', $articleIds)
                ->where('entrepot_id', $request->entrepot_id)
                ->pluck('stock_actuel', 'article_id');

            foreach ($articles as $article) {
                $article->stock_entrepot = $stocks->get($article->id, 0);
            }
        }

        // S'assurer que les relations sont bien chargées et sérialisées
        return response()->json($articles->map(function ($article) {
            return [
                ...$article->toArray(),
                'created_by_name' => $article->createdBy ? $article->createdBy->name : null,
                'updated_by_name' => $article->updatedBy ? $article->updatedBy->name : null,
            ];
        }));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|unique:articles,code',
            'nom' => 'required|string',
            'categorie_id' => 'required|exists:categorie_articles,id',
            'description' => 'nullable|string',
            'unite' => 'required_unless:type,service|nullable|string',
            'conditionnement' => 'required_unless:type,service|nullable|string|max:255',
            'type' => 'required|in:marchandise,matiere_premiere,produit_fini,emballage,service,autre',
            'localisation' => 'nullable|integer|exists:agences,id',
            'stock_min' => 'nullable|numeric|min:0',
            'stock_max' => 'nullable|numeric|min:0',
            'prix_achat' => 'nullable|numeric|min:0',
            'prix_grossiste' => 'nullable|numeric|min:0',
            'prix_detailant' => 'nullable|numeric|min:0',
            'prix_relationnel' => 'nullable|numeric|min:0',
            'prix_passager' => 'nullable|numeric|min:0',
            'prix_supermarche' => 'nullable|numeric|min:0',
            'prix_caviste' => 'nullable|numeric|min:0',
            'actif' => 'required|boolean',
            // Nouveaux champs
            'categorie_mp_id' => 'nullable|exists:categories_mp,id',
            'responsable_id' => 'nullable|exists:users,id',
            'seuil_alerte' => 'nullable|numeric|min:0',
            'stock_maximum' => 'nullable|numeric|min:0',
            'conditions_stockage' => 'nullable|in:ambiant,refrigere,congele,sec,hors_sol',
            'tags' => 'nullable|string',
            'notes_internes' => 'nullable|string',
        ]);

        // Nettoyer les données
        $data = $this->nettoyerDonnees($data);

        // Filtrer les champs qui existent dans la base de données
        $fillableData = array_intersect_key($data, array_flip((new Article)->getFillable()));

        // Enregistrer qui a créé l'article
        $fillableData['created_by'] = auth()->id();

        $article = Article::create($fillableData);

        // Charger les relations pour le retour
        return $article->load(['categorie', 'categorieMP', 'responsable', 'agence', 'createdBy', 'updatedBy']);
    }

    public function show(Article $article)
    {
        return $article->load(['categorie', 'categorieMP', 'responsable', 'agence', 'createdBy', 'updatedBy']);
    }

    /**
     * Afficher les articles d'une catégorie spécifique
     */
    public function articlesByCategorie($categorieId, Request $request)
    {
        $query = Article::with(['categorie', 'categorieMP', 'responsable', 'agence'])
            ->where('categorie_id', $categorieId);

        // Appliquer les mêmes filtres que la méthode index
        if ($request->has('statut') && $request->statut) {
            if ($request->statut === 'actif') {
                $query->where('actif', true);
            } elseif ($request->statut === 'inactif') {
                $query->where('actif', false);
            }
        }

        if ($request->has('stock') && $request->stock) {
            switch ($request->stock) {
                case 'en_stock':
                    $query->where('stock_actuel', '>', 0);
                    break;
                case 'rupture':
                    $query->where('stock_actuel', '<=', 0);
                    break;
                case 'alerte':
                    $query->whereRaw('stock_actuel <= seuil_alerte');
                    break;
            }
        }

        if ($request->has('prix_min') && $request->prix_min) {
            $query->where('prix_detailant', '>=', $request->prix_min);
        }
        if ($request->has('prix_max') && $request->prix_max) {
            $query->where('prix_detailant', '<=', $request->prix_max);
        }

        if ($request->has('recherche') && $request->recherche) {
            $recherche = $request->recherche;
            $query->where(function ($q) use ($recherche) {
                $q->where('code', 'LIKE', "%{$recherche}%")
                    ->orWhere('nom', 'LIKE', "%{$recherche}%")
                    ->orWhere('description', 'LIKE', "%{$recherche}%");
            });
        }

        // Pagination
        $perPage = $request->get('per_page', 15);
        $articles = $query->paginate($perPage);

        return response()->json($articles);
    }

    public function update(Request $request, $id)
    {
        $article = Article::findOrFail($id);

        $data = $request->validate([
            'code' => 'required|string|unique:articles,code,' . $id . ',id',
            'nom' => 'required|string',
            'categorie_id' => 'required|exists:categorie_articles,id',
            'description' => 'nullable|string',
            'unite' => 'required_unless:type,service|nullable|string',
            'conditionnement' => 'required_unless:type,service|nullable|string|max:255',
            'type' => 'required|in:marchandise,matiere_premiere,produit_fini,emballage,service,autre',
            'localisation' => 'nullable|integer|exists:agences,id',
            'stock_min' => 'nullable|numeric|min:0',
            'stock_max' => 'nullable|numeric|min:0',
            'prix_achat' => 'nullable|numeric|min:0',
            'prix_grossiste' => 'nullable|numeric|min:0',
            'prix_detailant' => 'nullable|numeric|min:0',
            'prix_relationnel' => 'nullable|numeric|min:0',
            'prix_passager' => 'nullable|numeric|min:0',
            'prix_supermarche' => 'nullable|numeric|min:0',
            'prix_caviste' => 'nullable|numeric|min:0',
            'actif' => 'required|boolean',
            // Nouveaux champs
            'categorie_mp_id' => 'nullable|exists:categories_mp,id',
            'responsable_id' => 'nullable|exists:users,id',
            'seuil_alerte' => 'nullable|numeric|min:0',
            'stock_maximum' => 'nullable|numeric|min:0',
            'conditions_stockage' => 'nullable|in:ambiant,refrigere,congele,sec,hors_sol',
            'tags' => 'nullable|string',
            'notes_internes' => 'nullable|string',
        ]);

        // Nettoyer les données
        $data = $this->nettoyerDonnees($data);

        // Filtrer les champs qui existent dans la base de données
        $fillableData = array_intersect_key($data, array_flip($article->getFillable()));

        // Enregistrer qui a modifié l'article
        $fillableData['updated_by'] = auth()->id();

        $article->update($fillableData);

        // Synchronisation inverse si l'article provient de la gestion de production
        $syncService = new ArticleReverseSyncService();
        if ($syncService->canSync($article)) {
            try {
                $syncService->syncToSource($article);
                $article->refresh(); // Recharger les données mises à jour
            } catch (\Exception $e) {
                // Log l'erreur mais ne pas faire échouer la mise à jour
                Log::warning("Échec de la synchronisation inverse pour l'article {$article->id}: " . $e->getMessage());
            }
        }

        return $article;
    }

    public function destroy(Article $article)
    {
        $article->delete();
        return response()->noContent();
    }

    /**
     * Génère le prochain numéro de compte pour un article
     */
    public function genererCompte(Request $request)
    {
        $categorieId = $request->input('categorie_id');

        if (!$categorieId) {
            return response()->json(['error' => 'ID de catégorie requis'], 400);
        }

        $categorie = \App\Models\CategorieArticle::find($categorieId);

        if (!$categorie) {
            return response()->json(['error' => 'Catégorie non trouvée'], 404);
        }

        // Trouver le dernier numéro utilisé pour cette catégorie
        $dernierArticle = Article::where('categorie_id', $categorieId)
            ->where('compte', 'LIKE', $categorie->compte_comptable . '%')
            ->orderBy('compte', 'desc')
            ->first();

        if ($dernierArticle) {
            // Extraire le numéro de la dernière article
            $dernierNumero = (int) substr($dernierArticle->compte, strlen($categorie->compte_comptable));
            $prochainNumero = $dernierNumero + 1;
        } else {
            $prochainNumero = 1;
        }

        $compteArticle = $categorie->compte_comptable . str_pad($prochainNumero, 3, '0', STR_PAD_LEFT);

        return response()->json([
            'compte_article' => $compteArticle
        ]);
    }

    /**
     * Génère automatiquement le code d'article
     */
    public function genererCodeArticle(Request $request)
    {
        $categorieId = $request->input('categorie_id');
        $reference = $request->input('reference', '');

        if (!$categorieId) {
            return response()->json(['error' => 'ID de catégorie requis'], 400);
        }

        $categorie = \App\Models\CategorieArticle::find($categorieId);

        if (!$categorie) {
            return response()->json(['error' => 'Catégorie non trouvée'], 404);
        }

        // Obtenir le code de catégorie
        $codeCategorie = $categorie->code ?? 'CAT';

        // Nettoyer et formater la référence (max 5 caractères, seulement lettres et chiffres)
        $reference = $reference
            ? strtoupper(preg_replace('/[^A-Z0-9]/', '', $reference))
            : '';

        // Construire le pattern de recherche pour cette série
        // Format: CODE_CATEGORIE-REFERENCE-XXXX ou CODE_CATEGORIE--XXXX
        $patternPrefix = $codeCategorie . '-' . ($reference ? $reference . '-' : '-');

        // Trouver tous les articles de cette série
        $articlesSerie = Article::where('code', 'LIKE', $patternPrefix . '%')
            ->get();

        $prochainNumero = 1;

        if ($articlesSerie->isNotEmpty()) {
            // Extraire tous les numéros de cette série
            $numeros = [];
            $patternRegex = '/^' . preg_quote($codeCategorie, '/') . '-' . 
                           ($reference ? preg_quote($reference, '/') . '-' : '-') . 
                           '(\d+)$/';

            foreach ($articlesSerie as $article) {
                if (preg_match($patternRegex, $article->code, $matches)) {
                    $numeros[] = (int) $matches[1];
                }
            }

            if (!empty($numeros)) {
                $prochainNumero = max($numeros) + 1;
            }
        }

        // Construire le nouveau code
        $nouveauCode = $codeCategorie . '-' . ($reference ? $reference . '-' : '-') . 
                      str_pad($prochainNumero, 4, '0', STR_PAD_LEFT);

        return response()->json([
            'code' => $nouveauCode
        ]);
    }

    /**
     * Nettoie les données avant sauvegarde
     */
    private function nettoyerDonnees($data)
    {
        // Convertir les chaînes vides en null pour les champs nullable
        $nullableFields = [
            'categorie_mp_id',
            'responsable_id',
            'seuil_alerte',
            'stock_maximum',
            'conditions_stockage',
            'compte_comptable',
            'tags',
            'notes_internes'
        ];

        foreach ($nullableFields as $field) {
            if (isset($data[$field]) && $data[$field] === '') {
                $data[$field] = null;
            }
        }

        return $data;
    }

    /**
     * Obtient les informations de synchronisation d'un article
     */
    public function getSyncInfo(Article $article)
    {
        $syncService = new ArticleReverseSyncService();
        $syncInfo = $syncService->getSyncInfo($article);

        return response()->json($syncInfo);
    }

    /**
     * Rechercher des articles par agence
     */
    public function recherche(Request $request)
    {
        try {
            $recherche = $request->get('recherche', '');
            $agenceId = $request->get('agence_id');

            if (strlen($recherche) < 1) {
                return response()->json([]);
            }

            $query = Article::with(['categorie', 'stocksParEntrepot'])
                ->where(function ($q) use ($recherche) {
                    $q->where('nom', 'like', "%{$recherche}%")
                        ->orWhere('code', 'like', "%{$recherche}%")
                        ->orWhere('description', 'like', "%{$recherche}%");
                })
                ->where('actif', true);

            // Si une agence est spécifiée, inclure :
            // - Les articles qui ont du stock dans cette agence
            // - Les services (qui n'ont pas de stock mais doivent être disponibles)
            if ($agenceId) {
                $query->where(function ($q) use ($agenceId) {
                    $q->whereHas('stocksParEntrepot', function ($subQ) use ($agenceId) {
                        $subQ->where('entrepot_id', $agenceId);
                    })
                    ->orWhere('type', 'service'); // Inclure les services même sans stock
                });
            }

            $articles = $query->limit(10)
                ->get()
                ->map(function ($article) use ($agenceId) {
                    // Récupérer le stock pour cette agence spécifique
                    $stockAgence = 0;
                    if ($agenceId && $article->stocksParEntrepot) {
                        $stockEntrepot = $article->stocksParEntrepot
                            ->where('entrepot_id', $agenceId)
                            ->first();
                        $stockAgence = $stockEntrepot ? $stockEntrepot->stock_actuel : 0;
                    }

                    return [
                        'id' => $article->id,
                        'designation' => $article->nom,
                        'code_article' => $article->code,
                        'prix_vente' => $article->prix_detailant ?? 0,
                        'stock' => $stockAgence,
                        'type' => $article->type ?? 'marchandise',
                        'categorie' => $article->categorie ? $article->categorie->nom : 'N/A',
                        'conditionnement' => $article->conditionnement ?? null
                    ];
                });

            return response()->json($articles);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de la recherche'], 500);
        }
    }

    /**
     * Obtenir les composants d'un article
     */
    public function getComposants($id)
    {
        $article = Article::findOrFail($id);

        // Pour l'instant, retourner un tableau vide car la logique des composants
        // n'est pas encore implémentée dans ce système
        $composants = [];

        // TODO: Implémenter la logique pour récupérer les composants d'un article
        // depuis une table de recettes ou de nomenclatures

        return response()->json($composants);
    }

    /**
     * Exporter les articles en différents formats
     */
    public function export(Request $request, $format)
    {
        // Charger les articles avec les relations
        $query = Article::with(['categorie', 'categorieMP', 'responsable', 'agence']);

        $user = auth()->user();
        if ($user && !$user->canViewAllAgencies()) {
            $agenceId = $user->getAgenceId();
            if ($agenceId) {
                $query->whereExists(function ($subQuery) use ($agenceId) {
                    $subQuery->select(DB::raw(1))
                        ->from('stocks_par_agence')
                        ->whereColumn('stocks_par_agence.article_id', 'articles.id')
                        ->where('stocks_par_agence.entrepot_id', $agenceId);
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($user && $user->canViewAllAgencies() && $request->filled('agence_id')) {
            $query->whereExists(function ($subQuery) use ($request) {
                $subQuery->select(DB::raw(1))
                    ->from('stocks_par_agence')
                    ->whereColumn('stocks_par_agence.article_id', 'articles.id')
                    ->where('stocks_par_agence.entrepot_id', $request->agence_id);
            });
        }

        if ($request->filled('categorie_id')) {
            $query->where('categorie_id', $request->categorie_id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('actif') && $request->actif !== '') {
            $query->where('actif', filter_var($request->actif, FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('prix_min')) {
            $query->where('prix_detailant', '>=', $request->prix_min);
        }

        if ($request->filled('prix_max')) {
            $query->where('prix_detailant', '<=', $request->prix_max);
        }

        if ($request->filled('date_debut')) {
            $query->whereDate('created_at', '>=', $request->date_debut);
        }

        if ($request->filled('date_fin')) {
            $query->whereDate('created_at', '<=', $request->date_fin);
        }

        if ($request->filled('recherche')) {
            $recherche = $request->recherche;
            $query->where(function ($q) use ($recherche) {
                $q->where('nom', 'like', "%{$recherche}%")
                    ->orWhere('code', 'like', "%{$recherche}%");
            });
        }

        if ($request->filled('stock')) {
            match ($request->stock) {
                'en_stock' => $query->where('stock_actuel', '>', 0),
                'rupture' => $query->where('stock_actuel', '<=', 0),
                'sous_min' => $query->whereColumn('stock_actuel', '<', 'stock_min'),
                'sur_max' => $query->whereColumn('stock_actuel', '>', 'stock_max'),
                default => null,
            };
        }

        $articles = $query->orderBy('code')->get();

        // Ajouter les labels pour le type
        $articles->transform(function ($article) {
            $labels = [
                'marchandise' => 'Marchandise',
                'matiere_premiere' => 'Matière Première',
                'produit_fini' => 'Produit Fini',
                'emballage' => 'Emballage',
                'service' => 'Service',
                'autre' => 'Autre'
            ];
            $article->type_label = $labels[$article->type] ?? $article->type;
            return $article;
        });

        // Calculer les statistiques
        $stats = [
            'total' => $articles->count(),
            'actifs' => $articles->where('actif', true)->count(),
            'valeur_totale' => $articles->sum(function($article) {
                return ($article->prix_detailant ?? 0);
            }),
            'categories' => $articles->pluck('categorie_id')->unique()->count(),
        ];

        if ($format === 'pdf') {
            // Créer d'abord le log pour avoir l'ID correct
            $log = \App\Models\ActivityLog::log(
                action: 'exported',
                user: auth()->user(),
                description: "Export des articles ($format)",
                properties: [
                    'format' => $format,
                    'total_articles' => $articles->count(),
                    'exported_at' => now()->toISOString()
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

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.articles', [
                'articles' => $articles,
                'stats' => $stats,
                'entreprise' => $entreprise,
                'code_document' => $codeDocument
            ]);

            // Configuration du PDF - Orientation portrait pour plus de hauteur
            $pdf->setPaper('a4', 'portrait');

            $filename = 'articles_' . $codeDocument . '.pdf';
            return $pdf->download($filename);
        }

        if ($format === 'csv') {
            // Créer d'abord le log pour avoir l'ID correct
            $log = \App\Models\ActivityLog::log(
                action: 'exported',
                user: auth()->user(),
                description: "Export des articles ($format)",
                properties: [
                    'format' => $format,
                    'total_articles' => $articles->count(),
                    'exported_at' => now()->toISOString()
                ]
            );

            // Générer le code avec l'ID du log créé
            $codeDocument = $log->code;
            
            // Mettre à jour le log avec le code_document dans les properties
            $properties = $log->properties ?? [];
            $properties['code_document'] = $codeDocument;
            $log->update(['properties' => $properties]);

            $filename = 'articles_' . $codeDocument . '.csv';

            $callback = function () use ($articles, $codeDocument) {
                $file = fopen('php://output', 'w');

                // Mentions légales
                $mentionsLegales = [
                    "============================================",
                    "BOZA INVESTMENT",
                    "LISTE DES ARTICLES",
                    "============================================",
                    "",
                    "CODE DU DOCUMENT : " . $codeDocument,
                    "",
                    "Logiciel : Exceltax Safe X I - Système de Gestion d'Entreprise Intégré",
                    "Version 1.0 - (c) " . date('Y') . " Exceltax Safe X I",
                    "",
                    "Ce document est généré automatiquement par BOZA INVESTMENT",
                    "Toute reproduction ou modification non autorisée est interdite",
                    "============================================",
                    "",
                    "LISTE DES ARTICLES",
                    ""
                ];

                foreach ($mentionsLegales as $ligne) {
                    fputcsv($file, [$ligne], ';');
                }

                // BOM UTF-8 pour Excel
                fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

                // En-têtes
                fputcsv($file, [
                    'Code',
                    'Nom',
                    'Catégorie',
                    'Prix (FCFA)',
                    'Statut'
                ], ';');

                // Données
                foreach ($articles as $article) {
                    fputcsv($file, [
                        $article->code,
                        $article->nom,
                        $article->categorie->libelle ?? '',
                        number_format($article->prix_detailant ?? 0, 0, ',', ' '),
                        $article->actif ? 'Actif' : 'Inactif'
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
                description: "Export des articles ($format)",
                properties: [
                    'format' => $format,
                    'total_articles' => $articles->count(),
                    'exported_at' => now()->toISOString()
                ]
            );

            // Générer le code avec l'ID du log créé
            $codeDocument = $log->code;
            
            // Mettre à jour le log avec le code_document dans les properties
            $properties = $log->properties ?? [];
            $properties['code_document'] = $codeDocument;
            $log->update(['properties' => $properties]);

            $filename = 'articles_' . $codeDocument . '.txt';

            $content = str_repeat('=', 80) . "\n";
            $content .= "BOZA INVESTMENT\n";
            $content .= "LISTE DES ARTICLES\n";
            $content .= str_repeat('=', 80) . "\n\n";
            $content .= "CODE DU DOCUMENT : " . $codeDocument . "\n\n";
            $content .= "Logiciel : Exceltax Safe X I - Système de Gestion d'Entreprise Intégré\n";
            $content .= "Version 1.0 - (c) " . date('Y') . " Exceltax Safe X I\n\n";
            $content .= "Ce document est généré automatiquement par BOZA INVESTMENT\n";
            $content .= "Toute reproduction ou modification non autorisée est interdite\n";
            $content .= str_repeat('=', 80) . "\n\n";
            $content .= "STATISTIQUES :\n";
            $content .= "Nombre d'articles : " . $stats['total'] . "\n";
            $content .= "Articles actifs : " . $stats['actifs'] . "\n";
            $content .= "Valeur totale : " . number_format($stats['valeur_totale'], 0, ',', ' ') . " FCFA\n\n";
            $content .= str_repeat('=', 80) . "\n\n";

            foreach ($articles as $index => $article) {
                $content .= ($index + 1) . ". " . $article->code . " - " . $article->nom . "\n";
                $content .= str_repeat('-', 80) . "\n";
                $content .= "   Categorie        : " . ($article->categorie->libelle ?? '-') . "\n";
                $content .= "   Prix Detaillant  : " . number_format($article->prix_detailant ?? 0, 0, ',', ' ') . " FCFA\n";
                $content .= "   Statut           : " . ($article->actif ? 'Actif' : 'Inactif') . "\n";
                $content .= "\n";
            }

            $content .= str_repeat('=', 80) . "\n";
            $content .= "                     Fin du rapport - BOZA INVESTMENT\n";
            $content .= "                     Logiciel : Exceltax Safe X I\n";
            $content .= str_repeat('=', 80) . "\n";

            return response($content, 200, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"$filename\"",
            ]);
        }

        return response()->json(['error' => 'Format invalide'], 400);
    }

    /**
     * Récupérer les articles de toutes les agences d'une ville donnée
     */
    public function getArticlesParVille($ville)
    {
        try {
            // Récupérer les IDs des agences de la ville (seulement les agences, pas les dépôts)
            // Exclure aussi les agences en construction si l'option n'est pas activée
            $agenceIds = \App\Models\Agence::excludeConstruction()
                ->where('ville', $ville)
                ->where(function ($query) {
                    $query->where('type_agence', 'agence')
                          ->orWhere('libelle', 'like', '%AGENCE%')
                          ->orWhereNull('type_agence'); // Inclure aussi celles sans type défini
                })
                ->where('libelle', 'not like', '%DEPOT%') // Exclure les dépôts par nom
                ->pluck('id');

            if ($agenceIds->isEmpty()) {
                return response()->json([]);
            }

            // Récupérer les articles qui ont du stock dans au moins une des agences de cette ville
            $articles = Article::with(['categorie', 'stocks' => function ($query) use ($agenceIds) {
                $query->whereIn('entrepot_id', $agenceIds);
            }])
            ->whereHas('stocks', function ($q) use ($agenceIds) {
                $q->whereIn('entrepot_id', $agenceIds)
                    ->where('stock_actuel', '>', 0);
            })
            ->where('actif', true)
            ->orderBy('nom');

            // Pagination pour éviter de charger tous les articles
            $perPage = request()->get('per_page', 50);
            $articles = $query->paginate($perPage);

            // Calculer le stock total pour chaque article (somme des stocks uniquement des agences, pas des dépôts)
            $articles->getCollection()->transform(function ($article) use ($agenceIds) {
                // Calculer le stock total uniquement pour les agences (pas les dépôts)
                $stockTotal = $article->stocks()
                    ->whereIn('entrepot_id', $agenceIds)
                    ->sum('stock_actuel');

                $article->stock_actuel = $stockTotal;

                // Ajouter le champ prix_vente_ht (comme dans getArticlesParAgence)
                $article->prix_vente_ht = $article->prix_detailant ?? $article->prix_grossiste ?? 0;

                // Ajouter le détail par agence (uniquement les agences, pas les dépôts)
                $stocksAgences = $article->stocks()
                    ->whereIn('entrepot_id', $agenceIds)
                    ->with('agence:id,libelle,ville')
                    ->where('stock_actuel', '>', 0)
                    ->get();

                $article->stocks_par_agence = $stocksAgences->map(function ($stock) {
                    return [
                        'agence_id' => $stock->entrepot_id,
                        'agence_nom' => $stock->agence ? $stock->agence->libelle : 'N/A',
                        'stock' => $stock->stock_actuel
                    ];
                })->values();

                return $article;
            });

            return response()->json($articles);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des articles par ville', [
                'ville' => $ville,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'Erreur lors de la récupération des articles',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Générer le PDF des détails d'un article
     */
    public function pdf($id)
    {
        try {
            $article = Article::with([
                'categorie',
                'categorieMP',
                'responsable',
                'agence',
                'createdBy',
                'updatedBy'
            ])->findOrFail($id);

            // Récupérer les informations de l'entreprise
            $entreprise = ParametreSociete::first();

            // Générer un code document unique
            $codeDocument = 'ART-DET-' . now()->format('Ymd-His') . '-' . strtoupper(substr(md5($article->code), 0, 6));

            // Générer le PDF
            $pdf = Pdf::loadView('pdf.article-detail', [
                'article' => $article,
                'entreprise' => $entreprise,
                'code_document' => $codeDocument
            ]);

            // Configuration du PDF
            $pdf->setPaper('a4', 'portrait');
            $pdf->setOption('margin-top', '10mm');
            $pdf->setOption('margin-bottom', '10mm');
            $pdf->setOption('margin-left', '8mm');
            $pdf->setOption('margin-right', '8mm');

            $filename = 'article_' . $article->code . '_' . now()->format('Y-m-d') . '.pdf';

            return $pdf->download($filename);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::warning('Article introuvable pour génération PDF', [
                'id' => $id,
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'error' => 'Article introuvable',
                'message' => 'L\'article demandé n\'existe pas ou a été supprimé.'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF article', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id()
            ]);

            $message = 'Une erreur est survenue lors de la génération du PDF.';
            if (config('app.debug')) {
                $message .= ' Détails: ' . $e->getMessage();
            }

            return response()->json([
                'error' => 'Erreur lors de la génération du PDF',
                'message' => $message
            ], 500);
        }
    }
}
