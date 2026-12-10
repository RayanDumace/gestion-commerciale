<?php

namespace App\Http\Controllers;

use App\Http\Requests\Inventaire\ImporterInventaireRequest;
use App\Http\Requests\Inventaire\JustifierEcartRequest;
use App\Http\Requests\Inventaire\StoreInventaireRequest;
use App\Http\Requests\Inventaire\UpdateInventaireRequest;
use App\Http\Requests\Inventaire\ValiderInventaireRequest;
use App\Models\Agence;
use App\Models\Article;
use App\Models\Inventaire;
use App\Models\ParametreSociete;
use App\Models\StockParEntrepot;
use App\Services\InventaireImportService;
use App\Services\InventaireService;
use App\Services\UuidForeignKeyResolver;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class InventaireController extends Controller
{
    public function __construct(
        private readonly InventaireService $inventaireService,
        private readonly InventaireImportService $inventaireImportService
    ) {}

    /**
     * Obtenir les articles à inventorier pour une agence.
     *
     * Par défaut, seuls les articles ayant une ligne de stock dans l'agence
     * sont retournés. `inclure_tous_articles=1` ajoute les articles sans stock.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $entrepotId = $request->query('entrepot_id');
            $inclureTous = $request->boolean('inclure_tous_articles');
            $recherche = trim((string) $request->query('recherche', ''));

            if ($inclureTous) {
                $articles = Article::query()
                    ->with('categorie')
                    ->when($recherche !== '', function ($query) use ($recherche): void {
                        $query->where(function ($subQuery) use ($recherche): void {
                            $subQuery
                                ->where('nom', 'like', "%{$recherche}%")
                                ->orWhere('code', 'like', "%{$recherche}%")
                                ->orWhereHas('categorie', fn ($categorie) => $categorie->where('libelle', 'like', "%{$recherche}%"));
                        });
                    })
                    ->orderBy('nom')
                    ->get();

                $stocks = $entrepotId
                    ? StockParEntrepot::query()
                        ->where(
                            UuidForeignKeyResolver::columnFor('stocks_par_agence', 'entrepot_uuid'),
                            UuidForeignKeyResolver::keyValue('agences', $entrepotId)
                        )
                        ->get()
                        ->keyBy('article_id')
                    : collect();

                $entrepot = $entrepotId ? Agence::query()->find($entrepotId) : null;

                return response()->json($articles->map(function (Article $article) use ($stocks, $entrepot): array {
                    $stock = $stocks->get($article->id);

                    return [
                        'id' => $article->id,
                        'code' => $article->code,
                        'nom' => $article->nom,
                        'categorie' => $article->categorie,
                        'entrepot' => $entrepot,
                        'stock_theorique' => $stock?->stock_actuel ?? 0,
                        'stock_reel' => null,
                        'ecart' => 0,
                        'valeur_ecart' => 0,
                        'prix_achat' => $article->prix_achat,
                        'prix_vente_ht' => $article->prix_vente_ht,
                        'unite' => $article->unite,
                    ];
                })->values());
            }

            $stocks = StockParEntrepot::query()
                ->with(['article.categorie', 'entrepot'])
                ->when($entrepotId, function ($query) use ($entrepotId): void {
                    $query->where(
                        UuidForeignKeyResolver::columnFor('stocks_par_agence', 'entrepot_uuid'),
                        UuidForeignKeyResolver::keyValue('agences', $entrepotId)
                    );
                })
                ->when($recherche !== '', function ($query) use ($recherche): void {
                    $query->whereHas('article', function ($articleQuery) use ($recherche): void {
                        $articleQuery
                            ->where('nom', 'like', "%{$recherche}%")
                            ->orWhere('code', 'like', "%{$recherche}%")
                            ->orWhereHas('categorie', fn ($categorie) => $categorie->where('libelle', 'like', "%{$recherche}%"));
                    });
                })
                ->get()
                ->sortBy(fn (StockParEntrepot $stock) => mb_strtolower((string) $stock->article?->nom))
                ->values();

            return response()->json($stocks->map(function (StockParEntrepot $stock): array {
                return [
                    'id' => $stock->article?->id,
                    'code' => $stock->article?->code,
                    'nom' => $stock->article?->nom,
                    'categorie' => $stock->article?->categorie,
                    'entrepot' => $stock->entrepot,
                    'stock_theorique' => $stock->stock_actuel,
                    'stock_reel' => null,
                    'ecart' => 0,
                    'valeur_ecart' => 0,
                    'prix_achat' => $stock->article?->prix_achat,
                    'prix_vente_ht' => $stock->article?->prix_vente_ht,
                    'unite' => $stock->article?->unite,
                ];
            }));
        } catch (\Exception $e) {
            Log::error("Erreur lors de la récupération des données d'inventaire", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => "Erreur lors de la récupération des données d'inventaire",
            ], 500);
        }
    }

    /**
     * Créer un inventaire en brouillon.
     */
    public function store(StoreInventaireRequest $request): JsonResponse
    {
        $inventaire = $this->inventaireService->creerBrouillon($request->validated(), $request->user()?->id);

        return response()->json([
            'success' => true,
            'message' => "Inventaire {$inventaire->numero} enregistré en brouillon.",
            'data' => $inventaire,
        ], 201);
    }

    /**
     * Importer un inventaire depuis un fichier mappé. Les lignes valides sont
     * regroupées par agence et par date, puis créées en brouillon.
     */
    public function importer(ImporterInventaireRequest $request): JsonResponse
    {
        set_time_limit(300);

        try {
            $resultat = $this->inventaireImportService->importer(
                $request->validated(),
                $request->user()?->id
            );

            $inventaires = collect($resultat['inventaires'])->map(fn (Inventaire $inventaire): array => [
                'id' => $inventaire->id,
                'numero' => $inventaire->numero,
                'date_inventaire' => $inventaire->date_inventaire?->toDateString(),
                'entrepot_id' => $inventaire->entrepot_id,
                'entrepot' => $inventaire->entrepot,
                'statut' => $inventaire->statut,
                'origine' => $inventaire->origine,
                'total_articles' => $inventaire->total_articles,
                'articles_comptes' => $inventaire->articles_comptes,
                'articles_avec_ecarts' => $inventaire->articles_avec_ecarts,
                'valeur_ecarts' => $inventaire->valeur_ecarts,
            ])->values();

            $requiresConfirmation = (bool) ($resultat['requires_confirmation'] ?? false);
            $missingArticles = $resultat['missing_articles'] ?? [];

            if ($requiresConfirmation) {
                $count = count($missingArticles);

                return response()->json([
                    'success' => true,
                    'requires_confirmation' => true,
                    'message' => "{$count} article(s) introuvable(s). Confirmez leur création pour poursuivre l'import.",
                    'data' => [
                        'inventaires' => [],
                        'lignes_importees' => 0,
                        'lignes_ignorees' => $resultat['lignes_ignorees'],
                        'erreurs' => $resultat['erreurs'],
                        'missing_articles' => $missingArticles,
                    ],
                ]);
            }

            $message = "Import terminé : {$inventaires->count()} inventaire(s) en brouillon, "
                ."{$resultat['lignes_importees']} ligne(s) importée(s)";

            if ($resultat['lignes_ignorees'] > 0) {
                $message .= ", {$resultat['lignes_ignorees']} ligne(s) ignorée(s).";
            } else {
                $message .= '.';
            }

            return response()->json([
                'success' => true,
                'requires_confirmation' => false,
                'message' => $message,
                'data' => [
                    'inventaires' => $inventaires,
                    'lignes_importees' => $resultat['lignes_importees'],
                    'lignes_ignorees' => $resultat['lignes_ignorees'],
                    'erreurs' => $resultat['erreurs'],
                    'missing_articles' => $missingArticles,
                ],
            ], 201);
        } catch (\Throwable $e) {
            if ($e instanceof \Illuminate\Validation\ValidationException) {
                throw $e;
            }

            Log::error("Erreur lors de l'import d'inventaire", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => "Erreur lors de l'import d'inventaire : ".$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mettre à jour un brouillon.
     */
    public function update(UpdateInventaireRequest $request, mixed $id): JsonResponse
    {
        $inventaire = UuidForeignKeyResolver::findModel(Inventaire::class, $id);

        if (! $inventaire) {
            return response()->json(['success' => false, 'message' => 'Inventaire non trouvé'], 404);
        }

        $inventaire = $this->inventaireService->mettreAJourBrouillon($inventaire, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Brouillon mis à jour.',
            'data' => $inventaire,
        ]);
    }

    /**
     * Valider un inventaire en brouillon et générer les corrections de stock.
     */
    public function validerBrouillon(mixed $id): JsonResponse
    {
        set_time_limit(300);

        $inventaire = UuidForeignKeyResolver::findModel(Inventaire::class, $id);

        if (! $inventaire) {
            return response()->json(['success' => false, 'message' => 'Inventaire non trouvé'], 404);
        }

        $inventaire = $this->inventaireService->validerBrouillon($inventaire, request()->user()?->id);

        return response()->json([
            'success' => true,
            'message' => "Inventaire validé : {$inventaire->entrees_creees} entrée(s) et {$inventaire->sorties_creees} sortie(s) générée(s).",
            'data' => [
                'inventaire' => $inventaire,
                'entrees_creees' => $inventaire->entrees_creees,
                'sorties_creees' => $inventaire->sorties_creees,
            ],
        ]);
    }

    /**
     * Valider un inventaire par lots (progression).
     */
    public function validerBrouillonChunk(mixed $id): JsonResponse
    {
        set_time_limit(120);

        $inventaire = UuidForeignKeyResolver::findModel(Inventaire::class, $id);

        if (! $inventaire) {
            return response()->json(['success' => false, 'message' => 'Inventaire non trouvé'], 404);
        }

        $limit = (int) request()->input('limit', 50);
        $resultat = $this->inventaireService->traiterValidationChunk($inventaire, request()->user()?->id, $limit);

        return response()->json([
            'success' => true,
            'done' => $resultat['done'],
            'message' => $resultat['done']
                ? "Inventaire validé : {$resultat['entrees_creees']} entrée(s) et {$resultat['sorties_creees']} sortie(s) générée(s)."
                : "Traitement en cours... {$resultat['traites']}/{$resultat['total']}",
            'data' => $resultat,
        ]);
    }

    /**
     * Justifier les écarts d'un inventaire validé.
     */
    public function justifierEcarts(JustifierEcartRequest $request, mixed $id): JsonResponse
    {
        $inventaire = UuidForeignKeyResolver::findModel(Inventaire::class, $id);

        if (! $inventaire) {
            return response()->json(['success' => false, 'message' => 'Inventaire non trouvé'], 404);
        }

        $inventaire = $this->inventaireService->justifierEcarts(
            $inventaire,
            $request->validated('justifications'),
            $request->user()?->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Justification des écarts enregistrée.',
            'data' => $inventaire,
        ]);
    }

    /**
     * Annuler un brouillon.
     */
    public function annuler(mixed $id): JsonResponse
    {
        $inventaire = UuidForeignKeyResolver::findModel(Inventaire::class, $id);

        if (! $inventaire) {
            return response()->json(['success' => false, 'message' => 'Inventaire non trouvé'], 404);
        }

        $motif = request()->string('motif')->toString();
        $inventaire = $this->inventaireService->annuler($inventaire, request()->user()?->id, $motif);

        return response()->json([
            'success' => true,
            'message' => 'Inventaire annulé.',
            'data' => $inventaire,
        ]);
    }

    /**
     * Supprimer un brouillon.
     */
    public function destroy(mixed $id): JsonResponse
    {
        $inventaire = UuidForeignKeyResolver::findModel(Inventaire::class, $id);

        if (! $inventaire) {
            return response()->json(['success' => false, 'message' => 'Inventaire non trouvé'], 404);
        }

        $this->inventaireService->supprimerBrouillon($inventaire);

        return response()->json([
            'success' => true,
            'message' => 'Brouillon supprimé.',
        ]);
    }

    /**
     * Validation directe (compatibilité) : le payload contient les corrections.
     */
    public function valider(ValiderInventaireRequest $request): JsonResponse
    {
        try {
            $resultat = $this->inventaireService->validerDirect($request->validated(), $request->user()?->id);
            $inventaire = $resultat['inventaire'];

            return response()->json([
                'success' => true,
                'message' => "Inventaire validé avec succès ! {$resultat['entrees_creees']} entrées et {$resultat['sorties_creees']} sorties générées.",
                'data' => [
                    'inventaire_id' => $inventaire->id,
                    'inventaire_uuid' => UuidForeignKeyResolver::uuidForId('inventaires', $inventaire->id),
                    'numero' => $inventaire->numero,
                    'total_articles' => $resultat['total_articles'],
                    'entrees_creees' => $resultat['entrees_creees'],
                    'sorties_creees' => $resultat['sorties_creees'],
                    'total_corrections' => $resultat['entrees_creees'] + $resultat['sorties_creees'],
                ],
            ]);
        } catch (\Exception $e) {
            Log::error("Erreur lors de la validation de l'inventaire", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => "Erreur lors de la validation de l'inventaire : ".$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir les statistiques d'inventaire.
     */
    public function statistiques(Request $request): JsonResponse
    {
        try {
            $entrepotId = $request->query('entrepot_id');

            $query = StockParEntrepot::query()->with(['article.categorie', 'entrepot']);

            if ($entrepotId) {
                $query->where(
                    UuidForeignKeyResolver::columnFor('stocks_par_agence', 'entrepot_uuid'),
                    UuidForeignKeyResolver::keyValue('agences', $entrepotId)
                );
            }

            $stocks = $query->get();

            return response()->json([
                'total_articles' => $stocks->count(),
                'articles_avec_stock' => $stocks->filter(fn ($stock) => $stock->stock_actuel > 0)->count(),
                'articles_sans_stock' => $stocks->filter(fn ($stock) => $stock->stock_actuel == 0)->count(),
                'articles_en_alerte' => $stocks->filter(fn ($stock) => $stock->est_en_alerte)->count(),
                'articles_en_rupture' => $stocks->filter(fn ($stock) => $stock->est_en_rupture)->count(),
                'valeur_stock_total' => $stocks->sum(fn ($stock) => $stock->stock_actuel * ($stock->article->prix_achat ?? 0)),
                'entrepots' => Agence::query()->count(),
                'categories' => \App\Models\CategorieArticle::query()->count(),
            ]);
        } catch (\Exception $e) {
            Log::error("Erreur lors de la récupération des statistiques d'inventaire", [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des statistiques',
            ], 500);
        }
    }

    /**
     * Lister tous les inventaires.
     */
    public function liste(Request $request): JsonResponse
    {
        try {
            $query = Inventaire::query()
                ->with(['entrepot', 'valideur', 'createur', 'annuleur'])
                ->withCount([
                    'lignes as lignes_ecart' => fn ($lignes) => $lignes->where('ecart', '<>', 0),
                    'lignes as lignes_ecart_justifiees' => fn ($lignes) => $lignes->where('ecart', '<>', 0)->where('justifie', true),
                ])
                ->orderByDesc('date_inventaire')
                ->orderByDesc('created_at');

            if ($request->filled('entrepot_id')) {
                $query->where(
                    UuidForeignKeyResolver::columnFor('inventaires', 'entrepot_uuid'),
                    UuidForeignKeyResolver::keyValue('agences', $request->input('entrepot_id'))
                );
            }

            if ($request->filled('date_debut')) {
                $query->whereDate('date_inventaire', '>=', $request->input('date_debut'));
            }

            if ($request->filled('date_fin')) {
                $query->whereDate('date_inventaire', '<=', $request->input('date_fin'));
            }

            if ($request->filled('statut')) {
                $query->where('statut', $request->input('statut'));
            }

            if ($request->filled('recherche')) {
                $recherche = $request->input('recherche');
                $query->where(function ($subQuery) use ($recherche): void {
                    $subQuery->where('numero', 'like', "%{$recherche}%")
                        ->orWhereHas('entrepot', fn ($agence) => $agence->where('libelle', 'like', "%{$recherche}%"));
                });
            }

            return response()->json([
                'success' => true,
                'data' => $query->get(),
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération de la liste des inventaires', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération de la liste des inventaires',
            ], 500);
        }
    }

    /**
     * Afficher un inventaire spécifique avec ses lignes.
     */
    public function show(mixed $id): JsonResponse
    {
        try {
            $inventaire = UuidForeignKeyResolver::findModel(Inventaire::class, $id);

            if (! $inventaire) {
                throw new \Illuminate\Database\Eloquent\ModelNotFoundException;
            }

            $inventaire->load([
                'lignes.article.categorie',
                'lignes.entrepot',
                'lignes.justifiePar',
                'lignes.entreeStock',
                'lignes.sortieStock',
                'lignes.entreeStockTheorique',
                'entrepot',
                'valideur',
                'createur',
                'annuleur',
            ]);

            $inventaire->setAttribute(
                'lignes_ecart_justifiees',
                $inventaire->lignes->filter(fn ($ligne) => (float) $ligne->ecart !== 0.0 && $ligne->justifie)->count()
            );
            $inventaire->setAttribute(
                'lignes_ecart_non_justifiees',
                $inventaire->lignes->filter(fn ($ligne) => (float) $ligne->ecart !== 0.0 && ! $ligne->justifie)->count()
            );

            return response()->json([
                'success' => true,
                'data' => $inventaire,
            ]);
        } catch (\Exception $e) {
            Log::error("Erreur lors de la récupération de l'inventaire", [
                'error' => $e->getMessage(),
                'inventaire_id' => $id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Inventaire non trouvé',
            ], 404);
        }
    }

    /**
     * Exporter l'inventaire en PDF.
     */
    public function exporterPDF(mixed $id)
    {
        try {
            $inventaire = UuidForeignKeyResolver::findModel(Inventaire::class, $id);

            if (! $inventaire) {
                throw new \Illuminate\Database\Eloquent\ModelNotFoundException;
            }

            $inventaire->load([
                'lignes.article.categorie',
                'lignes.entrepot',
                'lignes.justifiePar',
                'lignes.entreeStockTheorique',
                'entrepot',
                'valideur',
                'createur',
            ]);

            $entreprise = ParametreSociete::query()->first();

            $html = view('pdf.inventaire', compact('inventaire', 'entreprise'))->render();

            $filename = 'inventaire_'.$inventaire->numero.'_'.date('Y-m-d').'.pdf';

            $pdf = Pdf::loadHTML($html);
            $pdf->setPaper('a4', 'landscape');

            return $pdf->download($filename);
        } catch (\Exception $e) {
            Log::error("Erreur lors de l'export PDF de l'inventaire", [
                'error' => $e->getMessage(),
                'inventaire_id' => $id,
            ]);

            return response()->json([
                'success' => false,
                'message' => "Erreur lors de l'export PDF",
            ], 500);
        }
    }

    /**
     * Exporter l'inventaire (ancienne méthode pour compatibilité).
     */
    public function exporter(Request $request)
    {
        if ($request->filled('inventaire_uuid') && ! $request->filled('inventaire_id')) {
            $request->merge(['inventaire_id' => UuidForeignKeyResolver::value($request, 'inventaire', 'inventaires')]);
        }

        $id = $request->input('inventaire_id');

        if ($id) {
            return $this->exporterPDF($id);
        }

        return response()->json([
            'success' => false,
            'message' => "ID d'inventaire requis",
        ], 400);
    }
}
