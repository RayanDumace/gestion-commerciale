<?php

namespace App\Http\Controllers;

use App\Models\LigneAvoir;
use App\Models\LigneEntreeStock;
use App\Models\LigneFactureVenteDirect;
use App\Models\LigneSortieStock;
use App\Models\ParametreSociete;
use App\Models\StockParEntrepot;
use App\Support\AvoirUnit;
use App\Support\DocumentUnitFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class StockParEntrepotController extends Controller
{
    /**
     * Obtenir tous les stocks par entrepôt avec filtres
     */
    public function index(Request $request)
    {
        if ($request->filled('categorie_uuid') && ! $request->filled('categorie_id')) {
            $request->merge(['categorie_id' => \App\Services\UuidForeignKeyResolver::value($request, 'categorie', 'categorie_articles')]);
        }
        if ($request->filled('entrepot_uuid') && ! $request->filled('entrepot_id')) {
            $request->merge(['entrepot_id' => \App\Services\UuidForeignKeyResolver::value($request, 'entrepot', 'agences')]);
        }
        try {
            $query = StockParEntrepot::with([
                'article.categorie',
                'entrepot',
            ])
                ->filterByAgency('entrepot_id'); // Filtre automatique par agence selon le rôle

            // Exclure les entrepôts en construction
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            if (! empty($validAgencyIds)) {
                $query->whereIn('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds));
            } else {
                // Si aucune agence valide, ne rien retourner
                $query->whereRaw('1 = 0');
            }

            // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par entrepot
            $user = auth()->user();
            if ($user && $user->canViewAllAgencies() && $request->filled('entrepot_id')) {
                // Vérifier que l'entrepot n'est pas en construction (si l'option n'est pas activée)
                if (in_array($request->entrepot_id, $validAgencyIds)) {
                    $query->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->entrepot_id));
                }
            }

            // Filtre par catégorie
            if ($request->filled('categorie_id')) {
                $query->whereHas('article', function ($q) use ($request) {
                    $q->where('categorie_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('categorie_articles', $request->categorie_id));
                });
            }

            // Note: Le filtrage par statut se fait après le calcul du statut

            // Recherche par code ou nom d'article
            if ($request->filled('search')) {
                $search = $request->search;
                $query->whereHas('article', function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('nom', 'like', "%{$search}%");
                });
            }

            // Tri
            $sortBy = $request->get('sort_by', 'article.nom');
            $sortDirection = $request->get('sort_direction', 'asc');

            if ($sortBy === 'article.nom') {
                $articleFk = \App\Services\UuidForeignKeyResolver::columnFor('stocks_par_agence', 'article_uuid');
                $articleKey = \App\Services\UuidForeignKeyResolver::keyColumn('articles');

                $query->join('articles', "stocks_par_agence.{$articleFk}", '=', "articles.{$articleKey}")
                    ->orderBy('articles.nom', $sortDirection)
                    ->select('stocks_par_agence.*');
            } elseif ($sortBy === 'entrepot.libelle') {
                $entrepotFk = \App\Services\UuidForeignKeyResolver::columnFor('stocks_par_agence', 'entrepot_uuid');
                $entrepotKey = \App\Services\UuidForeignKeyResolver::keyColumn('agences');

                $query->join('agences', "stocks_par_agence.{$entrepotFk}", '=', "agences.{$entrepotKey}")
                    ->orderBy('agences.libelle', $sortDirection)
                    ->select('stocks_par_agence.*');
            } else {
                $colonnesTriables = ['id', 'uuid', 'stock_actuel', 'stock_min', 'stock_max', 'seuil_alerte', 'created_at', 'updated_at'];
                $query->orderBy(
                    in_array($sortBy, $colonnesTriables, true) ? $sortBy : 'stock_actuel',
                    $sortDirection,
                );
            }

            $stocks = $query->get();

            // Si une date de référence est fournie, calculer le stock historique
            if ($request->filled('date_reference')) {
                $stocks = $this->appliquerStockHistorique(
                    $stocks,
                    \Carbon\Carbon::parse($request->date_reference)->endOfDay(),
                );
            } else {
                // Ajouter le statut calculé pour chaque stock (stock actuel)
                $stocks = $stocks->map(function ($stock) {
                    $stock->statut = $this->calculerStatutStock($stock);

                    return $stock;
                });
            }

            // Filtrer par statut APRÈS le calcul du statut
            if ($request->filled('statut_stock')) {
                $stocks = $stocks->filter(function ($stock) use ($request) {
                    return $stock->statut === $request->statut_stock;
                })->values();
            }

            $stocks->each(function ($stock): void {
                $stock->setAttribute(
                    'decomposition_stock',
                    DocumentUnitFormatter::decompositionStock($stock->article, (float) $stock->stock_actuel),
                );
            });

            return response()->json($stocks);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des stocks',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Calculer le statut d'un stock
     */
    private function calculerStatutStock($stock)
    {
        // 1. Rupture : stock actuel <= 0
        if ($stock->stock_actuel <= 0) {
            return 'rupture';
        }

        // 2. Alerte : stock actuel <= stock minimum OU stock actuel <= seuil d'alerte
        if ($stock->stock_actuel <= $stock->stock_min ||
            ($stock->seuil_alerte > 0 && $stock->stock_actuel <= $stock->seuil_alerte)) {
            return 'alerte';
        }

        // 3. Normal : stock suffisant
        return 'normal';
    }

    private function lignesRetourStock(StockParEntrepot $stock): Builder
    {
        return LigneAvoir::query()
            ->where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $stock->article_id))
            ->with('article')
            ->whereHas('avoir', function (Builder $query) use ($stock): void {
                $query->where('statut', 'valide')
                    ->where('motif', 'retour_article')
                    ->where(function (Builder $factures) use ($stock): void {
                        $factures->where(function (Builder $directes) use ($stock): void {
                            $directes->where(function (Builder $types): void {
                                $types->where('facture_type', 'facture_vente_direct')->orWhereNull('facture_type');
                            })->whereHas('facture', fn (Builder $facture) => $facture->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $stock->entrepot_id)));
                        })->orWhere(function (Builder $converties) use ($stock): void {
                            $converties->where('facture_type', 'facture')
                                ->whereHas('factureConvertie', fn (Builder $facture) => $facture->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $stock->entrepot_id)));
                        });
                    });
            });
    }

    /**
     * Appliquer le stock historique à une date donnée à une collection de stocks.
     *
     * Les agrégats sont calculés en une seule passe par table (4 requêtes au total)
     * au lieu d'interroger la base pour chaque couple article/entrepôt.
     *
     * @param  Collection<int, StockParEntrepot>  $stocks
     * @return Collection<int, StockParEntrepot>
     */
    private function appliquerStockHistorique(Collection $stocks, \Carbon\Carbon $dateReference): Collection
    {
        if ($stocks->isEmpty()) {
            return $stocks;
        }

        $articleKeys = \App\Services\UuidForeignKeyResolver::keyValues('articles', $stocks->pluck('article_id'));
        $entrepotKeys = \App\Services\UuidForeignKeyResolver::keyValues('agences', $stocks->pluck('entrepot_id'));

        $entrees = $this->agregerEntreesHistoriques($articleKeys, $entrepotKeys, $dateReference);
        $sorties = $this->agregerSortiesHistoriques($articleKeys, $entrepotKeys, $dateReference);
        $sortiesFactures = $this->agregerSortiesFacturesHistoriques($articleKeys, $entrepotKeys, $dateReference);
        $entreesAvoirs = $this->agregerEntreesAvoirsHistoriques($articleKeys, $entrepotKeys, $dateReference);

        return $stocks->map(function (StockParEntrepot $stock) use ($entrees, $sorties, $sortiesFactures, $entreesAvoirs): StockParEntrepot {
            $cle = \App\Services\UuidForeignKeyResolver::idForUuid('articles', $stock->article_id).'_'
                .\App\Services\UuidForeignKeyResolver::idForUuid('agences', $stock->entrepot_id);

            $stockHistorique = ($entrees[$cle] ?? 0)
                + ($entreesAvoirs[$cle] ?? 0)
                - ($sorties[$cle] ?? 0)
                - ($sortiesFactures[$cle] ?? 0);

            $stock->stock_actuel = max(0, $stockHistorique);
            $stock->statut = $this->calculerStatutStock($stock);

            return $stock;
        });
    }

    /**
     * @param  list<mixed>  $articleKeys
     * @param  list<mixed>  $entrepotKeys
     * @return array<string, float>
     */
    private function agregerEntreesHistoriques(array $articleKeys, array $entrepotKeys, \Carbon\Carbon $dateReference): array
    {
        if ($articleKeys === [] || $entrepotKeys === []) {
            return [];
        }

        $articleCol = \App\Services\UuidForeignKeyResolver::columnFor('lignes_entree_stock', 'article_uuid');
        $entrepotCol = \App\Services\UuidForeignKeyResolver::columnFor('entrees_stock', 'entrepot_uuid');
        $ligneEntreeCol = \App\Services\UuidForeignKeyResolver::columnFor('lignes_entree_stock', 'entree_stock_uuid');
        $entreeKey = \App\Services\UuidForeignKeyResolver::keyColumn('entrees_stock');

        return LigneEntreeStock::query()
            ->join('entrees_stock', "lignes_entree_stock.{$ligneEntreeCol}", '=', "entrees_stock.{$entreeKey}")
            ->whereIn("lignes_entree_stock.{$articleCol}", $articleKeys)
            ->whereIn("entrees_stock.{$entrepotCol}", $entrepotKeys)
            ->whereNull('entrees_stock.deleted_at')
            ->whereIn('entrees_stock.statut', ['validee', 'validée', 'en_attente'])
            ->whereDate('entrees_stock.date_entree', '<=', $dateReference)
            ->groupBy("lignes_entree_stock.{$articleCol}", "entrees_stock.{$entrepotCol}")
            ->selectRaw("lignes_entree_stock.{$articleCol} as article_key, entrees_stock.{$entrepotCol} as entrepot_key, SUM(lignes_entree_stock.quantite) as total")
            ->get()
            ->mapWithKeys(fn ($ligne): array => [
                \App\Services\UuidForeignKeyResolver::idForUuid('articles', $ligne->article_key).'_'
                    .\App\Services\UuidForeignKeyResolver::idForUuid('agences', $ligne->entrepot_key) => (float) $ligne->total,
            ])
            ->all();
    }

    /**
     * @param  list<mixed>  $articleKeys
     * @param  list<mixed>  $entrepotKeys
     * @return array<string, float>
     */
    private function agregerSortiesHistoriques(array $articleKeys, array $entrepotKeys, \Carbon\Carbon $dateReference): array
    {
        if ($articleKeys === [] || $entrepotKeys === []) {
            return [];
        }

        $articleCol = \App\Services\UuidForeignKeyResolver::columnFor('lignes_sorties_stock', 'article_uuid');
        $entrepotCol = \App\Services\UuidForeignKeyResolver::columnFor('sorties_stock', 'entrepot_uuid');
        $ligneSortieCol = \App\Services\UuidForeignKeyResolver::columnFor('lignes_sorties_stock', 'sortie_stock_uuid');
        $sortieKey = \App\Services\UuidForeignKeyResolver::keyColumn('sorties_stock');

        return LigneSortieStock::query()
            ->join('sorties_stock', "lignes_sorties_stock.{$ligneSortieCol}", '=', "sorties_stock.{$sortieKey}")
            ->whereIn("lignes_sorties_stock.{$articleCol}", $articleKeys)
            ->whereIn("sorties_stock.{$entrepotCol}", $entrepotKeys)
            ->whereIn('sorties_stock.statut', ['validee', 'validée', 'en_attente'])
            ->whereDate('sorties_stock.date_sortie', '<=', $dateReference)
            ->groupBy("lignes_sorties_stock.{$articleCol}", "sorties_stock.{$entrepotCol}")
            ->selectRaw("lignes_sorties_stock.{$articleCol} as article_key, sorties_stock.{$entrepotCol} as entrepot_key, SUM(lignes_sorties_stock.quantite) as total")
            ->get()
            ->mapWithKeys(fn ($ligne): array => [
                \App\Services\UuidForeignKeyResolver::idForUuid('articles', $ligne->article_key).'_'
                    .\App\Services\UuidForeignKeyResolver::idForUuid('agences', $ligne->entrepot_key) => (float) $ligne->total,
            ])
            ->all();
    }

    /**
     * @param  list<mixed>  $articleKeys
     * @param  list<mixed>  $entrepotKeys
     * @return array<string, float>
     */
    private function agregerSortiesFacturesHistoriques(array $articleKeys, array $entrepotKeys, \Carbon\Carbon $dateReference): array
    {
        if ($articleKeys === [] || $entrepotKeys === []) {
            return [];
        }

        $articleCol = \App\Services\UuidForeignKeyResolver::columnFor('ligne_facture_vente_directs', 'article_uuid');
        $factureCol = \App\Services\UuidForeignKeyResolver::columnFor('ligne_facture_vente_directs', 'facture_vente_direct_uuid');
        $factureKey = \App\Services\UuidForeignKeyResolver::keyColumn('facture_vente_directs');
        $agenceCol = \App\Services\UuidForeignKeyResolver::columnFor('facture_vente_directs', 'agence_uuid');

        return LigneFactureVenteDirect::query()
            ->join('facture_vente_directs', "ligne_facture_vente_directs.{$factureCol}", '=', "facture_vente_directs.{$factureKey}")
            ->whereIn("ligne_facture_vente_directs.{$articleCol}", $articleKeys)
            ->whereIn("facture_vente_directs.{$agenceCol}", $entrepotKeys)
            ->where('facture_vente_directs.statut', 'validée')
            ->whereDate('facture_vente_directs.date_facture', '<=', $dateReference)
            ->groupBy("ligne_facture_vente_directs.{$articleCol}", "facture_vente_directs.{$agenceCol}")
            ->selectRaw("ligne_facture_vente_directs.{$articleCol} as article_key, facture_vente_directs.{$agenceCol} as entrepot_key, SUM(ligne_facture_vente_directs.quantite) as total")
            ->get()
            ->mapWithKeys(fn ($ligne): array => [
                \App\Services\UuidForeignKeyResolver::idForUuid('articles', $ligne->article_key).'_'
                    .\App\Services\UuidForeignKeyResolver::idForUuid('agences', $ligne->entrepot_key) => (float) $ligne->total,
            ])
            ->all();
    }

    /**
     * @param  list<mixed>  $articleKeys
     * @param  list<mixed>  $entrepotKeys
     * @return array<string, float>
     */
    private function agregerEntreesAvoirsHistoriques(array $articleKeys, array $entrepotKeys, \Carbon\Carbon $dateReference): array
    {
        if ($articleKeys === [] || $entrepotKeys === []) {
            return [];
        }

        $articleCol = \App\Services\UuidForeignKeyResolver::columnFor('lignes_avoirs', 'article_uuid');
        $entrepotIdsLocaux = \App\Services\UuidForeignKeyResolver::ids('agences', $entrepotKeys);

        $lignes = LigneAvoir::query()
            ->whereIn($articleCol, $articleKeys)
            ->whereHas('avoir', function (Builder $query) use ($dateReference): void {
                $query->where('statut', 'valide')
                    ->where('motif', 'retour_article')
                    ->whereDate('date_avoir', '<=', $dateReference);
            })
            ->with(['article.categorie', 'avoir.facture', 'avoir.factureConvertie'])
            ->get();

        $totaux = [];

        foreach ($lignes as $ligne) {
            $avoir = $ligne->avoir;

            if (! $avoir) {
                continue;
            }

            $typeFacture = $avoir->facture_type;

            if ($typeFacture !== null && ! in_array($typeFacture, ['facture_vente_direct', 'facture'], true)) {
                continue;
            }

            $facture = $typeFacture === 'facture' ? $avoir->factureConvertie : $avoir->facture;
            $entrepotId = $facture?->agence_id;

            if (! $entrepotId || ! in_array($entrepotId, $entrepotIdsLocaux)) {
                continue;
            }

            $cle = $ligne->article_id.'_'.$entrepotId;
            $totaux[$cle] = ($totaux[$cle] ?? 0) + AvoirUnit::quantiteStock($ligne);
        }

        return $totaux;
    }

    /**
     * Obtenir un stock spécifique
     */
    public function show($id)
    {
        try {
            $stock = StockParEntrepot::with([
                'article.categorie',
                'entrepot',
            ])->findOrFail($id);

            return response()->json($stock);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Stock non trouvé',
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Mettre à jour les seuils d'un stock
     */
    public function update(Request $request, $id)
    {
        try {
            $request->validate([
                'stock_min' => 'nullable|numeric|min:0',
                'stock_max' => 'nullable|numeric|min:0',
                'seuil_alerte' => 'nullable|numeric|min:0',
            ]);

            $stock = StockParEntrepot::findOrFail($id);

            $stock->update([
                'stock_min' => $request->stock_min,
                'stock_max' => $request->stock_max,
                'seuil_alerte' => $request->seuil_alerte,
            ]);

            return response()->json([
                'message' => 'Seuils mis à jour avec succès',
                'stock' => $stock->load(['article.categorie', 'entrepot']),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la mise à jour',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Exporter les mouvements d'un stock spécifique en PDF
     */
    public function exporterMouvementsStockPDF($id)
    {
        try {
            $stock = StockParEntrepot::with(['article.categorie', 'entrepot'])->findOrFail($id);
            $entreprise = ParametreSociete::first();

            // Récupérer les mouvements (même logique que la méthode mouvements)
            $mouvements = $this->getMouvementsForStock($stock);

            // Calculer les totaux
            $totaux = [
                'total_entrees' => $mouvements->where('type', 'entree')->sum('quantite'),
                'total_sorties' => $mouvements->where('type', 'sortie')->sum('quantite'),
                'total_montant' => $mouvements->sum('montant_ht'),
            ];

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.mouvements-stock-article', [
                'stock' => $stock,
                'mouvements' => $mouvements,
                'totaux' => $totaux,
                'entreprise' => $entreprise,
            ]);

            $pdf->setPaper('a4', 'landscape');
            $filename = 'mouvements_'.$stock->article->code.'_'.$stock->entrepot->libelle.'_'.now()->format('Y-m-d_His').'.pdf';

            return $pdf->download($filename);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la génération du PDF',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Méthode privée pour récupérer les mouvements d'un stock
     */
    private function getMouvementsForStock($stock)
    {
        $mouvements = collect();

        // 1. Entrées de stock (validées ET en attente)
        $entrees = LigneEntreeStock::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $stock->article_id))
            ->whereHas('entree', function ($query) use ($stock) {
                $query->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $stock->entrepot_id))
                    ->whereIn('statut', ['validee', 'validée', 'en_attente']); // Gérer les deux formats
            })
            ->with(['entree'])
            ->get()
            ->map(function ($ligne) {
                return [
                    'id' => 'entree_'.$ligne->id,
                    'type' => 'entree',
                    'numero' => $ligne->entree->numero,
                    'date' => $ligne->entree->date_entree,
                    'motif' => $ligne->entree->motif,
                    'quantite' => $ligne->quantite,
                    'montant_ht' => $ligne->montant_total_ht,
                    'prix_unitaire' => $ligne->prix_achat,
                    'statut' => $ligne->entree->statut,
                ];
            });

        // 2. Sorties de stock (bons de sortie - validées ET en attente)
        $sorties = LigneSortieStock::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $stock->article_id))
            ->whereHas('sortie', function ($query) use ($stock) {
                $query->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $stock->entrepot_id))
                    ->whereIn('statut', ['validee', 'validée', 'en_attente']); // Gérer les deux formats
            })
            ->with(['sortie'])
            ->get()
            ->map(function ($ligne) {
                return [
                    'id' => 'sortie_'.$ligne->id,
                    'type' => 'sortie',
                    'numero' => $ligne->sortie->numero,
                    'date' => $ligne->sortie->date_sortie,
                    'motif' => $ligne->sortie->motif,
                    'quantite' => $ligne->quantite,
                    'montant_ht' => $ligne->montant_total_ht,
                    'prix_unitaire' => $ligne->prix_vente,
                    'statut' => $ligne->sortie->statut,
                ];
            });

        // 3. Sorties via factures vente direct
        $sortiesFactures = LigneFactureVenteDirect::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $stock->article_id))
            ->whereHas('facture', function ($query) use ($stock) {
                $query->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $stock->entrepot_id))
                    ->where('statut', 'validée');
            })
            ->with(['facture'])
            ->get()
            ->map(function ($ligne) {
                return [
                    'id' => 'facture_'.$ligne->id,
                    'type' => 'sortie',
                    'numero' => $ligne->facture->code_facture,
                    'date' => $ligne->facture->date_facture,
                    'motif' => 'Vente directe',
                    'quantite' => $ligne->quantite,
                    'montant_ht' => $ligne->montant_ht,
                    'prix_unitaire' => $ligne->prix_unitaire,
                ];
            });

        // 4. Entrées via avoirs (retours)
        $entreesAvoirs = $this->lignesRetourStock($stock)
            ->with('avoir')
            ->get()
            ->map(function ($ligne) {
                return [
                    'id' => 'avoir_'.$ligne->id,
                    'type' => 'entree',
                    'numero' => $ligne->avoir->code_avoir,
                    'date' => $ligne->avoir->date_avoir,
                    'motif' => 'Retour client',
                    'quantite' => AvoirUnit::quantiteStock($ligne),
                    'montant_ht' => $ligne->montant_ht,
                    'prix_unitaire' => AvoirUnit::quantiteStock($ligne) > 0
                        ? (float) $ligne->montant_ht / AvoirUnit::quantiteStock($ligne)
                        : 0,
                ];
            });

        // Combiner tous les mouvements et trier par date
        return $entrees
            ->concat($sorties)
            ->concat($sortiesFactures)
            ->concat($entreesAvoirs)
            ->sortByDesc('date')
            ->values();
    }

    /**
     * Obtenir les mouvements d'un stock spécifique
     */
    public function mouvements($id, Request $request)
    {
        try {
            $stock = StockParEntrepot::with(['article', 'entrepot'])->findOrFail($id);
            $mouvements = $this->getMouvementsForStock($stock);

            // Filtre par type (entree ou sortie)
            if ($request->filled('type')) {
                $mouvements = $mouvements->filter(function ($mouvement) use ($request) {
                    return $mouvement['type'] === $request->type;
                })->values();
            }

            // Filtre par période (nombre de jours)
            if ($request->filled('days')) {
                $days = (int) $request->days;
                $dateLimit = now()->subDays($days);

                $mouvements = $mouvements->filter(function ($mouvement) use ($dateLimit) {
                    return \Carbon\Carbon::parse($mouvement['date'])->greaterThanOrEqualTo($dateLimit);
                })->values();
            }

            return response()->json($mouvements);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des mouvements',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir les statistiques des stocks avec filtres
     */
    public function statistiques(Request $request)
    {
        if ($request->filled('categorie_uuid') && ! $request->filled('categorie_id')) {
            $request->merge(['categorie_id' => \App\Services\UuidForeignKeyResolver::value($request, 'categorie', 'categorie_articles')]);
        }
        if ($request->filled('entrepot_uuid') && ! $request->filled('entrepot_id')) {
            $request->merge(['entrepot_id' => \App\Services\UuidForeignKeyResolver::value($request, 'entrepot', 'agences')]);
        }
        try {
            $query = StockParEntrepot::query()
                ->filterByAgency('entrepot_id'); // Filtre automatique par agence selon le rôle

            // Exclure les entrepôts en construction
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            if (! empty($validAgencyIds)) {
                $query->whereIn('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds));
            } else {
                $query->whereRaw('1 = 0');
            }

            // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par entrepot
            $user = auth()->user();
            if ($user && $user->canViewAllAgencies() && $request->filled('entrepot_id')) {
                if (in_array($request->entrepot_id, $validAgencyIds)) {
                    $query->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $request->entrepot_id));
                }
            }

            if ($request->filled('categorie_id')) {
                $query->whereHas('article', function ($q) use ($request) {
                    $q->where('categorie_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('categorie_articles', $request->categorie_id));
                });
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->whereHas('article', function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('nom', 'like', "%{$search}%");
                });
            }

            // Calculer les statistiques après avoir appliqué tous les filtres
            $allStocks = $query->with(['article'])->get();

            // Si une date de référence est fournie, calculer le stock historique
            if ($request->filled('date_reference')) {
                $allStocks = $this->appliquerStockHistorique(
                    $allStocks,
                    \Carbon\Carbon::parse($request->date_reference)->endOfDay(),
                );
            } else {
                $allStocks = $allStocks->map(function ($stock) {
                    $stock->statut = $this->calculerStatutStock($stock);

                    return $stock;
                });
            }

            // Appliquer le filtre par statut si nécessaire
            if ($request->filled('statut_stock')) {
                $allStocks = $allStocks->filter(function ($stock) use ($request) {
                    return $stock->statut === $request->statut_stock;
                });
            }

            $stats = [
                'total_articles' => $allStocks->count(),
                'stock_normal' => $allStocks->where('statut', 'normal')->count(),
                'stock_alerte' => $allStocks->where('statut', 'alerte')->count(),
                'stock_rupture' => $allStocks->where('statut', 'rupture')->count(),
                'valeur_totale' => $allStocks->sum(function ($stock) {
                    return $stock->stock_actuel * ($stock->article->prix_achat ?? 0);
                }),
            ];

            return response()->json($stats);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors du calcul des statistiques',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir les alertes de stock
     */
    public function alertes()
    {
        try {
            $alertes = StockParEntrepot::with(['article.categorie', 'entrepot'])
                ->where(function ($query) {
                    $query->where('stock_actuel', '<=', 0) // Rupture
                        ->orWhere(function ($q) {
                            $q->where('stock_actuel', '>', 0)
                                ->whereRaw('stock_actuel <= seuil_alerte')
                                ->where('seuil_alerte', '>', 0); // Alerte
                        });
                })
                ->get()
                ->map(function ($stock) {
                    $stock->statut_alerte = $stock->stock_actuel <= 0 ? 'rupture' : 'alerte';

                    return $stock;
                });

            return response()->json($alertes);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des alertes',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Synchroniser les stocks par entrepôt
     */
    public function synchroniser()
    {
        try {
            DB::beginTransaction();

            // Logique de synchronisation similaire au script de migration
            // ... (code de synchronisation)

            DB::commit();

            return response()->json([
                'message' => 'Synchronisation terminée avec succès',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'error' => 'Erreur lors de la synchronisation',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Envoyer les alertes de stock par email
     */
    public function envoyerAlertesEmail()
    {
        try {
            // Utiliser la commande Artisan pour envoyer les alertes
            Artisan::call('stock:verifier-alertes', ['--email' => true]);

            return response()->json([
                'message' => 'Alertes envoyées par email avec succès',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de l\'envoi des alertes',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir les articles disponibles dans une agence spécifique
     * Inclut les articles avec stock ET les services (qui n'ont pas de stock)
     */
    public function getArticlesParAgence($agenceId)
    {
        try {
            // 1. Récupérer les articles avec stock dans cette agence
            $stocks = StockParEntrepot::with(['article.categorie', 'entrepot'])
                ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId))
                ->where('stock_actuel', '>', 0) // Seulement les articles en stock
                ->get();

            // Récupérer en une seule requête les stocks de tous ces articles dans toutes les agences
            $articleCol = \App\Services\UuidForeignKeyResolver::columnFor('stocks_par_agence', 'article_uuid');
            $entrepotCle = \App\Services\UuidForeignKeyResolver::keyColumn('agences');

            $stocksParAgenceParArticle = StockParEntrepot::with("entrepot:{$entrepotCle},libelle")
                ->whereIn('article_uuid', \App\Services\UuidForeignKeyResolver::keyValues('articles', $stocks->pluck('article_id')->filter()->unique()->values()))
                ->where('stock_actuel', '>', 0)
                ->get()
                ->groupBy($articleCol)
                ->map(fn ($stocksArticle) => $stocksArticle->map(fn ($stockAgence) => [
                    'agence_id' => $stockAgence->entrepot_id,
                    'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $stockAgence->entrepot_id),
                    'agence_nom' => $stockAgence->entrepot ? $stockAgence->entrepot->libelle : 'N/A',
                    'stock' => $stockAgence->stock_actuel,
                ])->values());

            $stocks = $stocks->map(function ($stock) use ($stocksParAgenceParArticle, $articleCol) {
                // Récupérer les stocks de cet article dans toutes les agences
                $stocksParAgence = $stocksParAgenceParArticle->get($stock->getAttribute($articleCol), collect());

                return [
                    'id' => $stock->article->id,
                    'code' => $stock->article->code,
                    'nom' => $stock->article->nom,
                    'description' => $stock->article->description,
                    'unite' => $stock->article->unite,
                    'conditionnement' => $stock->article->conditionnement,
                    'conditionnement_nom' => $stock->article->conditionnement_nom,
                    'conditionnement_libelle' => $stock->article->conditionnement_libelle,
                    'conditionnement_multiplicateur' => $stock->article->conditionnement_multiplicateur,
                    'sous_conditionnement_nom' => $stock->article->sous_conditionnement_nom,
                    'sous_conditionnement_libelle' => $stock->article->sous_conditionnement_libelle,
                    'sous_conditionnement_multiplicateur' => $stock->article->sous_conditionnement_multiplicateur,
                    'type' => $stock->article->type ?? 'marchandise',
                    'prix_vente_ht' => $stock->article->prix_vente_ht ?? $stock->article->prix_detailant ?? $stock->article->prix_grossiste ?? 0,
                    'prix_achat' => $stock->article->prix_achat ?? 0,
                    'prix_detailant' => $stock->article->prix_detailant ?? 0,
                    'prix_grossiste' => $stock->article->prix_grossiste ?? 0,
                    'prix_relationnel' => $stock->article->prix_relationnel ?? 0,
                    'prix_passager' => $stock->article->prix_passager ?? 0,
                    'prix_supermarche' => $stock->article->prix_supermarche ?? 0,
                    'prix_caviste' => $stock->article->prix_caviste ?? 0,
                    'prix_special' => $stock->article->prix_special ?? 0,
                    'stock_actuel' => $stock->stock_actuel,
                    'stock_min' => $stock->stock_min,
                    'stock_max' => $stock->stock_max,
                    'seuil_alerte' => $stock->seuil_alerte,
                    'agence_id' => $stock->entrepot_id,
                    'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $stock->entrepot_id),
                    'agence_nom' => $stock->entrepot ? $stock->entrepot->libelle : null,
                    'stocks_par_agence' => $stocksParAgence,
                    'categorie' => $stock->article->categorie ? [
                        'id' => $stock->article->categorie->id,
                        'nom' => $stock->article->categorie->nom,
                        'libelle' => $stock->article->categorie->libelle ?? $stock->article->categorie->nom,
                    ] : null,
                    'actif' => $stock->article->actif,
                ];
            });

            // 2. Récupérer les services (qui n'ont pas de stock mais doivent être disponibles)
            $services = \App\Models\Article::with('categorie')
                ->where('type', 'service')
                ->where('actif', true)
                ->get()
                ->map(function ($article) use ($agenceId) {
                    return [
                        'id' => $article->id,
                        'code' => $article->code,
                        'nom' => $article->nom,
                        'description' => $article->description,
                        'unite' => $article->unite,
                        'conditionnement' => $article->conditionnement,
                        'conditionnement_nom' => $article->conditionnement_nom,
                        'conditionnement_libelle' => $article->conditionnement_libelle,
                        'conditionnement_multiplicateur' => $article->conditionnement_multiplicateur,
                        'sous_conditionnement_nom' => $article->sous_conditionnement_nom,
                        'sous_conditionnement_libelle' => $article->sous_conditionnement_libelle,
                        'sous_conditionnement_multiplicateur' => $article->sous_conditionnement_multiplicateur,
                        'type' => $article->type,
                        'prix_vente_ht' => $article->prix_vente_ht ?? $article->prix_detailant ?? $article->prix_grossiste ?? 0,
                        'prix_achat' => $article->prix_achat ?? 0,
                        'prix_detailant' => $article->prix_detailant ?? 0,
                        'prix_grossiste' => $article->prix_grossiste ?? 0,
                        'prix_relationnel' => $article->prix_relationnel ?? 0,
                        'prix_passager' => $article->prix_passager ?? 0,
                        'prix_supermarche' => $article->prix_supermarche ?? 0,
                        'prix_caviste' => $article->prix_caviste ?? 0,
                        'prix_special' => $article->prix_special ?? 0,
                        'stock_actuel' => null, // Les services n'ont pas de stock
                        'stock_min' => null,
                        'stock_max' => null,
                        'seuil_alerte' => null,
                        'agence_id' => $agenceId, 'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId),
                        'agence_nom' => null, // Sera rempli si nécessaire
                        'stocks_par_agence' => [], // Les services n'ont pas de stocks par agence
                        'categorie' => $article->categorie ? [
                            'id' => $article->categorie->id,
                            'nom' => $article->categorie->nom,
                            'libelle' => $article->categorie->libelle ?? $article->categorie->nom,
                        ] : null,
                        'actif' => $article->actif,
                    ];
                });

            // 3. Combiner les deux collections et éliminer les doublons (au cas où un service aurait un stock)
            $allArticles = $stocks->concat($services)
                ->unique('id')
                ->filter(function ($article) {
                    return $article['actif']; // Seulement les articles actifs
                })
                ->values();

            return response()->json($allArticles);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des articles',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir le stock d'un article spécifique dans une agence spécifique
     */
    public function getStockParArticleEtAgence($articleId, $agenceId)
    {
        try {
            $stock = StockParEntrepot::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $articleId))
                ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId))
                ->first();

            if (! $stock) {
                return response()->json([
                    'stock_actuel' => 0,
                    'message' => 'Aucun stock trouvé pour cet article dans cette agence',
                ]);
            }

            return response()->json([
                'stock_actuel' => $stock->stock_actuel,
                'stock_min' => $stock->stock_min,
                'stock_max' => $stock->stock_max,
                'seuil_alerte' => $stock->seuil_alerte,
                'article_id' => $stock->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $stock->article_id),
                'agence_id' => $stock->entrepot_id, 'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $stock->entrepot_id),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération du stock',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir les options pour les filtres
     */
    public function getFilterOptions()
    {
        try {
            // Même logique que index() / export : IDs valides (inclut « en construction » si option société activée)
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            $entrepots = empty($validAgencyIds)
                ? collect()
                : \App\Models\Agence::select('id', 'uuid', 'libelle', 'ville')
                    ->whereIn('id', $validAgencyIds)
                    ->orderBy('libelle')
                    ->get();

            $options = [
                'entrepots' => $entrepots,
                'categories' => \App\Models\CategorieArticle::select('id', 'uuid', 'libelle as nom')
                    ->where('actif', 1)
                    ->orderBy('libelle')
                    ->get(),
                'statuts' => [
                    ['value' => 'normal', 'label' => 'Stock Normal'],
                    ['value' => 'alerte', 'label' => 'En Alerte'],
                    ['value' => 'rupture', 'label' => 'En Rupture'],
                ],
            ];

            return response()->json($options);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des options',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Exporter les stocks par entrepôt
     */
    public function export($format, Request $request)
    {
        if ($request->filled('categorie_uuid') && ! $request->filled('categorie_id')) {
            $request->merge(['categorie_id' => \App\Services\UuidForeignKeyResolver::value($request, 'categorie', 'categorie_articles')]);
        }
        if ($request->filled('entrepot_uuid') && ! $request->filled('entrepot_id')) {
            $request->merge(['entrepot_id' => \App\Services\UuidForeignKeyResolver::value($request, 'entrepot', 'agences')]);
        }
        try {
            // Vérifier l'authentification
            if (! auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Appliquer les mêmes filtres que dans index()
            $query = StockParEntrepot::with(['article.categorie', 'entrepot'])
                ->filterByAgency('entrepot_id'); // Filtre automatique par agence selon le rôle

            // Exclure les entrepôts en construction
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            if (! empty($validAgencyIds)) {
                $query->whereIn('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds));
            } else {
                $query->whereRaw('1 = 0');
            }

            // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par entrepot
            $user = auth()->user();
            if ($user && $user->canViewAllAgencies() && $request->filled('entrepot_id')) {
                if (in_array($request->entrepot_id, $validAgencyIds)) {
                    $query->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::keyValue('agences', $request->entrepot_id));
                }
            }

            // Filtre par catégorie
            if ($request->filled('categorie_id')) {
                $query->whereHas('article', function ($q) use ($request) {
                    $q->where('categorie_uuid', \App\Services\UuidForeignKeyResolver::keyValue('categorie_articles', $request->categorie_id));
                });
            }

            // Recherche par code ou nom d'article
            if ($request->filled('search')) {
                $search = $request->search;
                $query->whereHas('article', function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('nom', 'like', "%{$search}%");
                });
            }

            // Tri par entrepôt puis par nom d'article
            $entrepotFk = \App\Services\UuidForeignKeyResolver::columnFor('stocks_par_agence', 'entrepot_uuid');
            $articleFk = \App\Services\UuidForeignKeyResolver::columnFor('stocks_par_agence', 'article_uuid');
            $query->join('agences', 'stocks_par_agence.'.$entrepotFk, '=', 'agences.'.\App\Services\UuidForeignKeyResolver::keyColumn('agences'))
                ->join('articles', 'stocks_par_agence.'.$articleFk, '=', 'articles.'.\App\Services\UuidForeignKeyResolver::keyColumn('articles'))
                ->orderBy('agences.libelle')
                ->orderBy('articles.nom')
                ->select('stocks_par_agence.*');

            $stocks = $query->get();

            // Si une date de référence est fournie, calculer le stock historique
            if ($request->filled('date_reference')) {
                $stocks = $this->appliquerStockHistorique(
                    $stocks,
                    \Carbon\Carbon::parse($request->date_reference)->endOfDay(),
                );
            } else {
                $stocks = $stocks->map(function ($stock) {
                    $stock->statut = $this->calculerStatutStock($stock);

                    return $stock;
                });
            }

            // Filtrer par statut APRÈS le calcul du statut
            if ($request->filled('statut_stock')) {
                $stocks = $stocks->filter(function ($stock) use ($request) {
                    return $stock->statut === $request->statut_stock;
                })->values();
            }

            // Calculer les statistiques
            $stats = [
                'total' => $stocks->count(),
                'stock_normal' => $stocks->where('statut', 'normal')->count(),
                'stock_alerte' => $stocks->where('statut', 'alerte')->count(),
                'stock_rupture' => $stocks->where('statut', 'rupture')->count(),
                'valeur_totale' => $stocks->sum(function ($stock) {
                    return $stock->stock_actuel * ($stock->article->prix_achat ?? 0);
                }),
            ];

            // Préparer les informations des filtres pour le PDF
            $filters = [];
            if ($request->filled('date_reference')) {
                $filters['date_reference'] = $request->date_reference;
            }
            if ($request->filled('entrepot_id')) {
                $filters['entrepot_id'] = $request->entrepot_id;
                $entrepot = \App\Models\Agence::find($request->entrepot_id);
                $filters['entrepot_nom'] = $entrepot ? $entrepot->libelle : 'N/A';
            }
            if ($request->filled('categorie_id')) {
                $filters['categorie_id'] = $request->categorie_id;
                $categorie = \App\Models\CategorieArticle::find($request->categorie_id);
                $filters['categorie_nom'] = $categorie ? ($categorie->libelle ?? $categorie->nom) : 'N/A';
            }
            if ($request->filled('statut_stock')) {
                $filters['statut_stock'] = $request->statut_stock;
            }
            if ($request->filled('search')) {
                $filters['search'] = $request->search;
            }

            if ($format === 'pdf') {
                // Créer d'abord le log pour avoir l'ID correct
                $log = \App\Models\ActivityLog::log(
                    action: 'exported',
                    user: auth()->user(),
                    description: "Export des stocks par entrepôt ($format)",
                    properties: [
                        'format' => $format,
                        'total_stocks' => $stocks->count(),
                        'exported_at' => now()->toISOString(),
                    ]
                );

                // Générer le code avec l'ID du log créé
                $codeDocument = $log->code;

                // Mettre à jour le log avec le code_document dans les properties
                $properties = $log->properties ?? [];
                $properties['code_document'] = $codeDocument;
                $log->update(['properties' => $properties]);

                $entreprise = ParametreSociete::first();

                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.stocks-par-entrepot', [
                    'stocks' => $stocks,
                    'stats' => $stats,
                    'entreprise' => $entreprise,
                    'code_document' => $codeDocument,
                    'filters' => $filters,
                ]);

                $pdf->setPaper('a4', 'portrait');
                $filename = 'stocks_par_entrepot_'.$codeDocument.'.pdf';

                return $pdf->download($filename);
            }

            if ($format === 'csv') {
                // Créer d'abord le log pour avoir l'ID correct
                $log = \App\Models\ActivityLog::log(
                    action: 'exported',
                    user: auth()->user(),
                    description: "Export des stocks par entrepôt ($format)",
                    properties: [
                        'format' => $format,
                        'total_stocks' => $stocks->count(),
                        'exported_at' => now()->toISOString(),
                    ]
                );

                // Générer le code avec l'ID du log créé
                $codeDocument = $log->code;

                // Mettre à jour le log avec le code_document dans les properties
                $properties = $log->properties ?? [];
                $properties['code_document'] = $codeDocument;
                $log->update(['properties' => $properties]);

                $filename = 'stocks_par_entrepot_'.$codeDocument.'.csv';

                $callback = function () use ($stocks, $codeDocument) {
                    $file = fopen('php://output', 'w');

                    // Mentions légales
                    $mentionsLegales = [
                        '============================================',
                        'BOZA INVESTMENT',
                        'STOCKS PAR ENTREPÔT',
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
                        'LISTE DES STOCKS',
                        '',
                    ];

                    foreach ($mentionsLegales as $ligne) {
                        fputcsv($file, [$ligne], ';');
                    }

                    fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

                    fputcsv($file, [
                        'Entrepôt', 'Article', 'Stock Actuel', 'Statut',
                    ], ';');

                    foreach ($stocks as $stock) {
                        fputcsv($file, [
                            $stock->entrepot->libelle ?? '-',
                            $stock->article->nom ?? '-',
                            $stock->stock_actuel,
                            $stock->statut === 'normal' ? 'Normal' : ($stock->statut === 'alerte' ? 'En Alerte' : 'En Rupture'),
                        ], ';');
                    }

                    fclose($file);
                };

                return response()->stream($callback, 200, [
                    'Content-Type' => 'text/csv; charset=UTF-8',
                    'Content-Disposition' => "attachment; filename=$filename",
                    'Cache-Control' => 'no-cache, no-store, must-revalidate',
                    'Pragma' => 'no-cache',
                    'Expires' => '0',
                ]);
            }

            if ($format === 'txt') {
                // Créer d'abord le log pour avoir l'ID correct
                $log = \App\Models\ActivityLog::log(
                    action: 'exported',
                    user: auth()->user(),
                    description: "Export des stocks par entrepôt ($format)",
                    properties: [
                        'format' => $format,
                        'total_stocks' => $stocks->count(),
                        'exported_at' => now()->toISOString(),
                    ]
                );

                // Générer le code avec l'ID du log créé
                $codeDocument = $log->code;

                // Mettre à jour le log avec le code_document dans les properties
                $properties = $log->properties ?? [];
                $properties['code_document'] = $codeDocument;
                $log->update(['properties' => $properties]);

                $filename = 'stocks_par_entrepot_'.$codeDocument.'.txt';

                $content = str_repeat('=', 80)."\n";
                $content .= "BOZA INVESTMENT\n";
                $content .= "STOCKS PAR ENTREPÔT\n";
                $content .= str_repeat('=', 80)."\n\n";
                $content .= 'CODE DU DOCUMENT : '.$codeDocument."\n\n";
                $content .= "Logiciel : Exceltax Safe X I - Système de Gestion d'Entreprise Intégré\n";
                $content .= 'Version 1.0 - (c) '.date('Y')." Exceltax Safe X I\n\n";
                $content .= "Ce document est généré automatiquement par BOZA INVESTMENT\n";
                $content .= "Toute reproduction ou modification non autorisée est interdite\n";
                $content .= str_repeat('=', 80)."\n\n";
                $content .= "STATISTIQUES :\n";
                $content .= 'Total stocks : '.$stats['total']."\n";
                $content .= 'Stock normal : '.$stats['stock_normal']."\n";
                $content .= 'En alerte    : '.$stats['stock_alerte']."\n";
                $content .= 'En rupture   : '.$stats['stock_rupture']."\n";
                $content .= 'Valeur totale: '.number_format($stats['valeur_totale'], 0, ',', ' ')." FCFA\n\n";
                $content .= str_repeat('=', 80)."\n\n";

                // Grouper par entrepôt
                $stocksParEntrepot = $stocks->groupBy('entrepot_uuid');

                foreach ($stocksParEntrepot as $entrepotId => $stocksEntrepot) {
                    $entrepot = $stocksEntrepot->first()->entrepot;
                    $content .= 'ENTREPÔT: '.($entrepot->libelle ?? 'Inconnu')."\n";
                    $content .= str_repeat('-', 80)."\n";

                    foreach ($stocksEntrepot as $stock) {
                        $content .= '  - '.$stock->article->nom."\n";
                        $content .= '    Stock: '.$stock->stock_actuel;
                        $content .= ' | Statut: '.strtoupper($stock->statut)."\n\n";
                    }
                    $content .= "\n";
                }

                $content .= str_repeat('=', 80)."\n";
                $content .= "                     Fin du rapport - BOZA INVESTMENT\n";
                $content .= "                     Logiciel : Exceltax Safe X I\n";
                $content .= str_repeat('=', 80)."\n";

                return response($content, 200, [
                    'Content-Type' => 'text/plain; charset=UTF-8',
                    'Content-Disposition' => "attachment; filename=$filename",
                    'Cache-Control' => 'no-cache, no-store, must-revalidate',
                    'Pragma' => 'no-cache',
                    'Expires' => '0',
                ]);
            }

            return response()->json(['error' => 'Format invalide'], 400);
        } catch (\Exception $e) {
            \Log::error('Erreur export stocks par entrepôt: '.$e->getMessage(), [
                'format' => $format ?? 'unknown',
                'user_id' => auth()->id(),
                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de l\'export: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Récupérer les stocks de plusieurs articles pour une agence donnée
     */
    public function getStocksMultiplesParAgence(Request $request)
    {
        try {
            $agenceId = $request->get('agence_id');
            $articleIds = $request->get('article_ids');

            \Log::info('📦 Récupération stocks multiples', [
                'agence_id' => $agenceId,
                'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId),
                'article_ids' => $articleIds,
            ]);

            if (! $agenceId || ! $articleIds) {
                return response()->json([
                    'error' => 'agence_id et article_ids sont requis',
                ], 400);
            }

            // Convertir les IDs d'articles en tableau
            if (is_string($articleIds)) {
                $articleIds = explode(',', $articleIds);
            }
            $articleIds = array_map('intval', $articleIds);

            // Récupérer les stocks
            $stocks = StockParEntrepot::with(['article'])
                ->where('entrepot_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId))
                ->whereIn('article_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('articles', $articleIds))
                ->get()
                ->map(function ($stock) {
                    return [
                        'id' => $stock->id,
                        'article_id' => $stock->article_id,
                        'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $stock->article_id),
                        'entrepot_id' => $stock->entrepot_id,
                        'entrepot_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $stock->entrepot_id),
                        'stock_actuel' => $stock->stock_actuel,
                        'stock_min' => $stock->stock_min,
                        'stock_max' => $stock->stock_max,
                        'seuil_alerte' => $stock->seuil_alerte,
                        'article' => $stock->article ? [
                            'id' => $stock->article->id,
                            'code' => $stock->article->code,
                            'nom' => $stock->article->nom,
                            'designation' => $stock->article->designation ?? $stock->article->nom,
                        ] : null,
                    ];
                });

            \Log::info('✅ Stocks récupérés', [
                'count' => $stocks->count(),
                'stocks' => $stocks,
            ]);

            return response()->json($stocks);
        } catch (\Exception $e) {
            \Log::error('❌ Erreur getStocksMultiplesParAgence', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de la récupération des stocks: '.$e->getMessage(),
            ], 500);
        }
    }
}
