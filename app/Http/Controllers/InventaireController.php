<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\Article;
use App\Models\EntreeStock;
use App\Models\Inventaire;
use App\Models\LigneEntreeStock;
use App\Models\LigneInventaire;
use App\Models\LigneSortieStock;
use App\Models\ParametreSociete;
use App\Models\SortieStock;
use App\Models\StockParEntrepot;
use App\Services\UuidForeignKeyResolver;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class InventaireController extends Controller
{
    /**
     * Obtenir les données d'inventaire par entrepôt
     */
    public function index(Request $request)
    {
        try {
            $entrepotId = $request->query('entrepot_id');

            if ($entrepotId) {
                // Inventaire pour un entrepôt spécifique
                $stocks = StockParEntrepot::with(['article.categorie', 'entrepot'])
                    ->where(
                        UuidForeignKeyResolver::columnFor('stocks_par_agence', 'entrepot_uuid'),
                        UuidForeignKeyResolver::keyValue('agences', $entrepotId)
                    )
                    ->get()
                    ->map(function ($stock) {
                        return [
                            'id' => $stock->article->id,
                            'code' => $stock->article->code,
                            'nom' => $stock->article->nom,
                            'categorie' => $stock->article->categorie,
                            'entrepot' => $stock->entrepot,
                            'stock_theorique' => $stock->stock_actuel, // Le stock théorique est le stock actuel
                            'stock_reel' => null, // À saisir
                            'ecart' => 0,
                            'valeur_ecart' => 0,
                            'prix_achat' => $stock->article->prix_achat,
                            'prix_vente_ht' => $stock->article->prix_vente_ht,
                            'unite' => $stock->article->unite,
                        ];
                    });
            } else {
                // Inventaire global : tous les articles dans tous les entrepôts
                $stocks = StockParEntrepot::with(['article.categorie', 'entrepot'])
                    ->get()
                    ->map(function ($stock) {
                        return [
                            'id' => $stock->article->id,
                            'code' => $stock->article->code,
                            'nom' => $stock->article->nom,
                            'categorie' => $stock->article->categorie,
                            'entrepot' => $stock->entrepot,
                            'stock_theorique' => $stock->stock_actuel, // Le stock théorique est le stock actuel
                            'stock_reel' => null, // À saisir
                            'ecart' => 0,
                            'valeur_ecart' => 0,
                            'prix_achat' => $stock->article->prix_achat,
                            'prix_vente_ht' => $stock->article->prix_vente_ht,
                            'unite' => $stock->article->unite,
                        ];
                    });
            }

            return response()->json($stocks);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des données d\'inventaire', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des données d\'inventaire',
            ], 500);
        }
    }

    /**
     * Valider l'inventaire et générer les corrections
     */
    public function valider(Request $request)
    {
        if ($request->filled('entrepot_uuid') && ! $request->filled('entrepot_id')) {
            $request->merge(['entrepot_id' => \App\Services\UuidForeignKeyResolver::value($request, 'entrepot', 'agences')]);
        }
        try {
            DB::beginTransaction();

            $reglesValidation = [
                'entrees' => 'array',
                'entrees.*.article_id' => 'required|exists:articles,id',
                'entrees.*.entrepot_id' => 'required|exists:agences,id',
                'entrees.*.quantite' => 'required|numeric|min:0.01',
                'entrees.*.prix_achat' => 'nullable|numeric|min:0',
                'sorties' => 'array',
                'sorties.*.article_id' => 'required|exists:articles,id',
                'sorties.*.entrepot_id' => 'required|exists:agences,id',
                'sorties.*.quantite' => 'required|numeric|min:0.01',
                'sorties.*.prix_achat' => 'nullable|numeric|min:0',
                'articles' => 'array', // Tous les articles de l'inventaire avec leurs stocks réels
                'articles.*.id' => 'required|exists:articles,id',
                'articles.*.entrepot_id' => 'nullable|exists:agences,id',
                'articles.*.stock_theorique' => 'required|numeric',
                'articles.*.stock_reel' => 'nullable|numeric',
                'articles.*.ecart' => 'nullable|numeric',
                'articles.*.prix_unitaire' => 'nullable|numeric',
                'articles.*.valeur_ecart' => 'nullable|numeric',
                'entrepot_id' => 'nullable|exists:agences,id',
                'commentaire' => 'nullable|string',
            ];

            if (UuidForeignKeyResolver::hasColumn('agences', 'uuid')) {
                $reglesValidation['entrepot_uuid'] = 'nullable|exists:agences,uuid';
            }

            $corrections = $request->validate($reglesValidation);

            $corrections = \App\Services\UuidForeignKeyResolver::resolve($corrections, [
                'entrepot' => 'agences',
            ]);

            // Récupérer les données pour l'inventaire
            $articlesInventaire = $request->input('articles', []);
            $entrepotId = $request->input('entrepot_id');
            $commentaire = $request->input('commentaire');

            // Calculer les statistiques
            $totalArticles = count($articlesInventaire);
            $articlesComptes = collect($articlesInventaire)->filter(fn ($a) => $a['stock_reel'] !== null)->count();
            $articlesAvecEcart = collect($articlesInventaire)->filter(fn ($a) => ($a['ecart'] ?? 0) != 0)->count();
            $totalEcart = collect($articlesInventaire)->sum(fn ($a) => abs($a['ecart'] ?? 0));
            $valeurEcart = collect($articlesInventaire)->sum(fn ($a) => abs($a['valeur_ecart'] ?? 0));

            $entreesCreees = 0;
            $sortiesCreees = 0;

            // Générer les entrées de stock pour les écarts positifs (stock réel > stock théorique)
            if (! empty($corrections['entrees'])) {
                foreach ($corrections['entrees'] as $entree) {
                    $article = Article::find($entree['article_id']);
                    $entrepot = Agence::find($entree['entrepot_id']);

                    // Récupérer le stock actuel dans l'entrepôt
                    $stockParEntrepot = StockParEntrepot::firstOrCreate(
                        StockParEntrepot::identityAttributes($entree['article_id'], $entree['entrepot_id']),
                        [
                            'stock_actuel' => 0,
                            'stock_min' => $article->stock_min ?? 0,
                            'stock_max' => $article->stock_max ?? 0,
                            'seuil_alerte' => $article->seuil_alerte ?? 0,
                        ]
                    );

                    $stockTheorique = $stockParEntrepot->stock_actuel;
                    $ecart = $entree['quantite']; // L'écart positif à corriger

                    // Créer l'entrée de stock
                    $entreeStock = EntreeStock::create([
                        'numero' => 'INV-ENT-'.date('Ymd').'-'.Str::random(6),
                        'date_entree' => now()->toDateString(),
                        'motif' => 'Correction d\'Inventaire - Écart positif',
                        'entrepot_id' => $entree['entrepot_id'],
                        'entrepot_uuid' => $entree['entrepot_uuid'] ?? null,
                        'commentaire' => "Correction automatique suite à inventaire - Stock théorique: {$stockTheorique}, Écart: +{$ecart}",
                        'statut' => 'validee',
                        'valide_par' => Auth::id() ?? 1,
                        'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id() ?? 1),
                        'date_validation' => now(),
                        'type_correction' => 'ecart_positif',
                        'stock_theorique' => $stockTheorique,
                        'stock_physique' => $stockTheorique + $ecart,
                        'responsable_inventaire' => Auth::user()->name ?? 'Système',
                        'date_inventaire' => now()->toDateString(),
                    ]);

                    // Créer la ligne d'entrée
                    LigneEntreeStock::create([
                        'entree_stock_id' => $entreeStock->id,
                        'entree_stock_uuid' => UuidForeignKeyResolver::uuidForId('entrees_stock', $entreeStock->id),
                        'article_id' => $entree['article_id'],
                        'article_uuid' => $entree['article_uuid'] ?? null,
                        'categorie_id' => $article->categorie_id,
                        'categorie_uuid' => UuidForeignKeyResolver::uuidForId('categorie_articles', $article->categorie_id),
                        'quantite' => $ecart,
                        'unite' => $article->unite,
                        'prix_achat' => $entree['prix_achat'] ?? $article->prix_achat ?? 0,
                        'montant_total_ht' => $ecart * ($entree['prix_achat'] ?? $article->prix_achat ?? 0),
                    ]);

                    // Mettre à jour le stock dans la table stocks_par_agence
                    $stockParEntrepot->ajouterStock($ecart);

                    // Mettre à jour le stock global dans la table articles
                    $nouveauStockGlobal = $article->stock_actuel + $ecart;
                    $article->update(['stock_actuel' => $nouveauStockGlobal]);

                    Log::info("Entrée de stock créée pour l'article {$article->code}", [
                        'article_id' => $article->id,
                        'article_uuid' => UuidForeignKeyResolver::uuidForId('articles', $article->id),
                        'entrepot_id' => $entrepot->id,
                        'entrepot_uuid' => UuidForeignKeyResolver::uuidForId('agences', $entrepot->id),
                        'stock_theorique' => $stockTheorique,
                        'ecart' => $ecart,
                        'nouveau_stock' => $stockParEntrepot->stock_actuel,
                    ]);

                    $entreesCreees++;
                }
            }

            // Générer les sorties de stock pour les écarts négatifs (stock réel < stock théorique)
            if (! empty($corrections['sorties'])) {
                foreach ($corrections['sorties'] as $sortie) {
                    $article = Article::find($sortie['article_id']);
                    $entrepot = Agence::find($sortie['entrepot_id']);

                    // Récupérer le stock actuel dans l'entrepôt
                    $stockParEntrepot = StockParEntrepot::firstOrCreate(
                        StockParEntrepot::identityAttributes($sortie['article_id'], $sortie['entrepot_id']),
                        [
                            'stock_actuel' => 0,
                            'stock_min' => $article->stock_min ?? 0,
                            'stock_max' => $article->stock_max ?? 0,
                            'seuil_alerte' => $article->seuil_alerte ?? 0,
                        ]
                    );

                    $stockTheorique = $stockParEntrepot->stock_actuel;
                    $ecart = $sortie['quantite']; // L'écart négatif à corriger

                    // Créer la sortie de stock
                    $sortieStock = SortieStock::create([
                        'numero' => 'INV-SORT-'.date('Ymd').'-'.Str::random(6),
                        'date_sortie' => now()->toDateString(),
                        'motif' => 'Correction d\'Inventaire - Écart négatif',
                        'entrepot_id' => $sortie['entrepot_id'],
                        'entrepot_uuid' => $sortie['entrepot_uuid'] ?? null,
                        'commentaire' => "Correction automatique suite à inventaire - Stock théorique: {$stockTheorique}, Écart: -{$ecart}",
                        'statut' => 'validee',
                        'valide_par' => Auth::id() ?? 1,
                        'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id() ?? 1),
                        'date_validation' => now(),
                        'type_correction' => 'ecart_negatif',
                        'stock_theorique' => $stockTheorique,
                        'stock_physique' => $stockTheorique - $ecart,
                        'responsable_correction' => Auth::user()->name ?? 'Système',
                        'date_constat' => now()->toDateString(),
                        'commentaire_correction' => "Correction automatique suite à inventaire - Écart: -{$ecart}",
                    ]);

                    // Créer la ligne de sortie
                    LigneSortieStock::create([
                        'sortie_stock_id' => $sortieStock->id,
                        'sortie_stock_uuid' => UuidForeignKeyResolver::uuidForId('sorties_stock', $sortieStock->id),
                        'article_id' => $sortie['article_id'],
                        'article_uuid' => $sortie['article_uuid'] ?? null,
                        'quantite' => $ecart,
                    ]);

                    // Mettre à jour le stock dans la table stocks_par_agence
                    $stockParEntrepot->retirerStock($ecart);

                    // Mettre à jour le stock global dans la table articles
                    $nouveauStockGlobal = max(0, $article->stock_actuel - $ecart);
                    $article->update(['stock_actuel' => $nouveauStockGlobal]);

                    Log::info("Sortie de stock créée pour l'article {$article->code}", [
                        'article_id' => $article->id,
                        'article_uuid' => UuidForeignKeyResolver::uuidForId('articles', $article->id),
                        'entrepot_id' => $entrepot->id,
                        'entrepot_uuid' => UuidForeignKeyResolver::uuidForId('agences', $entrepot->id),
                        'stock_theorique' => $stockTheorique,
                        'ecart' => $ecart,
                        'nouveau_stock' => $stockParEntrepot->stock_actuel,
                    ]);

                    $sortiesCreees++;
                }
            }

            // Créer l'enregistrement de l'inventaire
            $numeroInventaire = 'INV-'.date('Ymd').'-'.str_pad(Inventaire::count() + 1, 4, '0', STR_PAD_LEFT);

            $inventaire = Inventaire::create([
                'numero' => $numeroInventaire,
                'date_inventaire' => now()->toDateString(),
                'entrepot_id' => $entrepotId,
                'entrepot_uuid' => UuidForeignKeyResolver::uuidForId('agences', $entrepotId),
                'total_articles' => $totalArticles,
                'articles_comptes' => $articlesComptes,
                'articles_avec_ecarts' => $articlesAvecEcart,
                'total_ecarts' => $totalEcart,
                'valeur_ecarts' => $valeurEcart,
                'entrees_creees' => $entreesCreees,
                'sorties_creees' => $sortiesCreees,
                'statut' => 'valide',
                'valide_par' => Auth::id(),
                'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id()),
                'date_validation' => now(),
                'commentaire' => $commentaire,
                'created_by' => Auth::id(),
                'created_by_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id()),
            ]);

            // Créer les lignes d'inventaire
            foreach ($articlesInventaire as $articleData) {
                $article = Article::find($articleData['id']);
                $stockTheorique = $articleData['stock_theorique'] ?? 0;
                $stockReel = $articleData['stock_reel'] ?? null;
                $ecart = $articleData['ecart'] ?? 0;
                $prixUnitaire = $articleData['prix_unitaire'] ?? $article->prix_achat ?? $article->prix_vente_ht ?? 0;
                $valeurEcartLigne = $articleData['valeur_ecart'] ?? ($ecart * $prixUnitaire);
                $entrepotIdLigne = $articleData['entrepot_id'] ?? $entrepotId;

                LigneInventaire::create([
                    'inventaire_id' => $inventaire->id,
                    'inventaire_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('inventaires', $inventaire->id),
                    'article_id' => $articleData['id'],
                    'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleData['id']),
                    'entrepot_id' => $entrepotIdLigne,
                    'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $entrepotIdLigne),
                    'stock_theorique' => $stockTheorique,
                    'stock_reel' => $stockReel,
                    'ecart' => $ecart,
                    'prix_unitaire' => $prixUnitaire,
                    'valeur_ecart' => $valeurEcartLigne,
                    'unite' => $article->unite ?? null,
                    'conforme' => $ecart == 0,
                ]);
            }

            DB::commit();

            Log::info('Inventaire validé avec succès', [
                'inventaire_id' => $inventaire->id,
                'inventaire_uuid' => UuidForeignKeyResolver::uuidForId('inventaires', $inventaire->id),
                'numero' => $inventaire->numero,
                'entrees_creees' => $entreesCreees,
                'sorties_creees' => $sortiesCreees,
                'total_corrections' => $entreesCreees + $sortiesCreees,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Inventaire validé avec succès ! {$entreesCreees} entrées et {$sortiesCreees} sorties générées.",
                'data' => [
                    'inventaire_id' => $inventaire->id,
                    'inventaire_uuid' => UuidForeignKeyResolver::uuidForId('inventaires', $inventaire->id),
                    'numero' => $inventaire->numero,
                    'total_articles' => $totalArticles,
                    'entrees_creees' => $entreesCreees,
                    'sorties_creees' => $sortiesCreees,
                    'total_corrections' => $entreesCreees + $sortiesCreees,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Erreur lors de la validation de l\'inventaire', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation de l\'inventaire : '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir les statistiques d'inventaire
     */
    public function statistiques(Request $request)
    {
        try {
            $entrepotId = $request->query('entrepot_id');

            $query = StockParEntrepot::with(['article.categorie', 'entrepot']);

            if ($entrepotId) {
                $query->where(
                    UuidForeignKeyResolver::columnFor('stocks_par_agence', 'entrepot_uuid'),
                    UuidForeignKeyResolver::keyValue('agences', $entrepotId)
                );
            }

            $stocks = $query->get();

            $statistiques = [
                'total_articles' => $stocks->count(),
                'articles_avec_stock' => $stocks->filter(fn ($s) => $s->stock_actuel > 0)->count(),
                'articles_sans_stock' => $stocks->filter(fn ($s) => $s->stock_actuel == 0)->count(),
                'articles_en_alerte' => $stocks->filter(fn ($s) => $s->est_en_alerte)->count(),
                'articles_en_rupture' => $stocks->filter(fn ($s) => $s->est_en_rupture)->count(),
                'valeur_stock_total' => $stocks->sum(fn ($s) => $s->stock_actuel * ($s->article->prix_achat ?? 0)),
                'entrepots' => Agence::count(),
                'categories' => \App\Models\CategorieArticle::count(),
            ];

            return response()->json($statistiques);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des statistiques d\'inventaire', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des statistiques',
            ], 500);
        }
    }

    /**
     * Lister tous les inventaires
     */
    public function liste(Request $request)
    {
        if ($request->filled('entrepot_uuid') && ! $request->filled('entrepot_id')) {
            $request->merge(['entrepot_id' => \App\Services\UuidForeignKeyResolver::value($request, 'entrepot', 'agences')]);
        }
        try {
            $query = Inventaire::with(['entrepot', 'valideur', 'createur'])
                ->orderBy('date_inventaire', 'desc')
                ->orderBy('created_at', 'desc');

            // Filtres
            if ($request->has('entrepot_id') && $request->entrepot_id) {
                $query->where(
                    UuidForeignKeyResolver::columnFor('inventaires', 'entrepot_uuid'),
                    UuidForeignKeyResolver::keyValue('agences', $request->entrepot_id)
                );
            }

            if ($request->has('date_debut') && $request->date_debut) {
                $query->whereDate('date_inventaire', '>=', $request->date_debut);
            }

            if ($request->has('date_fin') && $request->date_fin) {
                $query->whereDate('date_inventaire', '<=', $request->date_fin);
            }

            if ($request->has('statut') && $request->statut) {
                $query->where('statut', $request->statut);
            }

            // Recherche par numéro
            if ($request->has('recherche') && $request->recherche) {
                $recherche = $request->recherche;
                $query->where('numero', 'like', "%{$recherche}%");
            }

            $inventaires = $query->get();

            return response()->json([
                'success' => true,
                'data' => $inventaires,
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
     * Afficher un inventaire spécifique avec ses lignes
     */
    public function show($id)
    {
        try {
            $inventaire = UuidForeignKeyResolver::findModel(Inventaire::class, $id);

            if (! $inventaire) {
                throw new \Illuminate\Database\Eloquent\ModelNotFoundException;
            }

            $inventaire->load([
                'lignes.article.categorie',
                'lignes.entrepot',
                'entrepot',
                'valideur',
                'createur',
            ]);

            return response()->json([
                'success' => true,
                'data' => $inventaire,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération de l\'inventaire', [
                'error' => $e->getMessage(),
                'inventaire_id' => $id,
                'inventaire_uuid' => UuidForeignKeyResolver::uuidForId('inventaires', $id),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Inventaire non trouvé',
            ], 404);
        }
    }

    /**
     * Exporter l'inventaire en PDF
     */
    public function exporterPDF($id)
    {
        try {
            $inventaire = UuidForeignKeyResolver::findModel(Inventaire::class, $id);

            if (! $inventaire) {
                throw new \Illuminate\Database\Eloquent\ModelNotFoundException;
            }

            $inventaire->load([
                'lignes.article.categorie',
                'lignes.entrepot',
                'entrepot',
                'valideur',
                'createur',
            ]);

            // Récupérer les informations de l'entreprise
            $entreprise = ParametreSociete::first();

            $html = view('pdf.inventaire', compact('inventaire', 'entreprise'))->render();

            $filename = 'inventaire_'.$inventaire->numero.'_'.date('Y-m-d').'.pdf';

            $pdf = Pdf::loadHTML($html);
            $pdf->setPaper('a4', 'landscape');

            return $pdf->download($filename);
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'export PDF de l\'inventaire', [
                'error' => $e->getMessage(),
                'inventaire_id' => $id,
                'inventaire_uuid' => UuidForeignKeyResolver::uuidForId('inventaires', $id),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'export PDF',
            ], 500);
        }
    }

    /**
     * Exporter l'inventaire (ancienne méthode pour compatibilité)
     */
    public function exporter(Request $request)
    {
        if ($request->filled('inventaire_uuid') && ! $request->filled('inventaire_id')) {
            $request->merge(['inventaire_id' => \App\Services\UuidForeignKeyResolver::value($request, 'inventaire', 'inventaires')]);
        }
        $id = $request->input('inventaire_id');

        if ($id) {
            return $this->exporterPDF($id);
        }

        return response()->json([
            'success' => false,
            'message' => 'ID d\'inventaire requis',
        ], 400);
    }
}
