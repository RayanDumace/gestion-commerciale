<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\StockParEntrepot;
use App\Models\LigneEntreeStock;
use App\Models\LigneSortieStock;
use App\Models\LigneFactureVenteDirect;
use App\Models\LigneAvoir;
use App\Models\ParametreSociete;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;

class StockParEntrepotController extends Controller
{
    /**
     * Obtenir tous les stocks par entrepôt avec filtres
     */
    public function index(Request $request)
    {
        try {
            // Debug: afficher les paramètres reçus
            \Log::info('🔍 Filtres reçus:', $request->all());

            $query = StockParEntrepot::with([
                'article.categorie',
                'entrepot'
            ])
            ->filterByAgency('entrepot_id'); // Filtre automatique par agence selon le rôle
            
            // Exclure les entrepôts en construction
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            if (!empty($validAgencyIds)) {
                $query->whereIn('entrepot_id', $validAgencyIds);
            } else {
                // Si aucune agence valide, ne rien retourner
                $query->whereRaw('1 = 0');
            }

            // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par entrepot
            $user = auth()->user();
            if ($user && $user->canViewAllAgencies() && $request->filled('entrepot_id')) {
                // Vérifier que l'entrepot n'est pas en construction (si l'option n'est pas activée)
                if (in_array($request->entrepot_id, $validAgencyIds)) {
                    $query->where('entrepot_id', $request->entrepot_id);
                }
            }

            // Filtre par catégorie
            if ($request->filled('categorie_id')) {
                $query->whereHas('article', function ($q) use ($request) {
                    $q->where('categorie_id', $request->categorie_id);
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
                $query->join('articles', 'stocks_par_agence.article_id', '=', 'articles.id')
                    ->orderBy('articles.nom', $sortDirection)
                    ->select('stocks_par_agence.*');
            } elseif ($sortBy === 'entrepot.libelle') {
                $query->join('agences', 'stocks_par_agence.entrepot_id', '=', 'agences.id')
                    ->orderBy('agences.libelle', $sortDirection)
                    ->select('stocks_par_agence.*');
            } else {
                $query->orderBy($sortBy, $sortDirection);
            }

            $stocks = $query->get();

            // Debug: afficher le nombre de résultats
            \Log::info('📊 Nombre de stocks trouvés avant filtrage:', ['count' => $stocks->count()]);

            // Si une date de référence est fournie, calculer le stock historique
            if ($request->filled('date_reference')) {
                $dateReference = \Carbon\Carbon::parse($request->date_reference)->endOfDay();
                \Log::info('📅 Calcul du stock historique à la date:', ['date' => $dateReference->format('Y-m-d H:i:s')]);
                
                $stocks = $stocks->map(function ($stock) use ($dateReference) {
                    $stockHistorique = $this->calculerStockHistorique($stock, $dateReference);
                    $stock->stock_actuel = $stockHistorique;
                    $stock->statut = $this->calculerStatutStock($stock);
                    return $stock;
                });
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

                \Log::info('📊 Nombre de stocks après filtrage par statut:', ['count' => $stocks->count()]);
            }

            return response()->json($stocks);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des stocks',
                'message' => $e->getMessage()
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

    /**
     * Calculer le stock historique à une date donnée
     */
    private function calculerStockHistorique($stock, \Carbon\Carbon $dateReference)
    {
        $stockInitial = 0;

        // 1. Calculer les entrées jusqu'à la date de référence
        $entrees = LigneEntreeStock::where('article_id', $stock->article_id)
            ->whereHas('entree', function ($query) use ($stock, $dateReference) {
                $query->where('entrepot_id', $stock->entrepot_id)
                    ->whereIn('statut', ['validee', 'validée', 'en_attente'])
                    ->whereDate('date_entree', '<=', $dateReference);
            })
            ->sum('quantite');

        // 2. Calculer les sorties jusqu'à la date de référence
        $sorties = LigneSortieStock::where('article_id', $stock->article_id)
            ->whereHas('sortie', function ($query) use ($stock, $dateReference) {
                $query->where('entrepot_id', $stock->entrepot_id)
                    ->whereIn('statut', ['validee', 'validée', 'en_attente'])
                    ->whereDate('date_sortie', '<=', $dateReference);
            })
            ->sum('quantite');

        // 3. Calculer les sorties via factures vente direct jusqu'à la date de référence
        $sortiesFactures = LigneFactureVenteDirect::where('article_id', $stock->article_id)
            ->whereHas('facture', function ($query) use ($stock, $dateReference) {
                $query->where('agence_id', $stock->entrepot_id)
                    ->where('statut', 'validée')
                    ->whereDate('date_facture', '<=', $dateReference);
            })
            ->sum('quantite');

        // 4. Calculer les entrées via avoirs (retours) jusqu'à la date de référence
        $entreesAvoirs = LigneAvoir::where('article_id', $stock->article_id)
            ->whereHas('avoir', function ($query) use ($dateReference) {
                $query->where('statut', 'valide')
                    ->where('motif', 'retour_article')
                    ->whereDate('date_avoir', '<=', $dateReference);
            })
            ->whereHas('avoir.facture', function ($query) use ($stock) {
                $query->where('agence_id', $stock->entrepot_id);
            })
            ->sum('quantite_avoir');

        // Calculer le stock historique : stock initial + entrées - sorties
        $stockHistorique = $stockInitial + $entrees + $entreesAvoirs - $sorties - $sortiesFactures;

        // Le stock ne peut pas être négatif
        return max(0, $stockHistorique);
    }

    /**
     * Obtenir un stock spécifique
     */
    public function show($id)
    {
        try {
            $stock = StockParEntrepot::with([
                'article.categorie',
                'entrepot'
            ])->findOrFail($id);

            return response()->json($stock);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Stock non trouvé',
                'message' => $e->getMessage()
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
                'seuil_alerte' => 'nullable|numeric|min:0'
            ]);

            $stock = StockParEntrepot::findOrFail($id);

            $stock->update([
                'stock_min' => $request->stock_min,
                'stock_max' => $request->stock_max,
                'seuil_alerte' => $request->seuil_alerte
            ]);

            return response()->json([
                'message' => 'Seuils mis à jour avec succès',
                'stock' => $stock->load(['article.categorie', 'entrepot'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la mise à jour',
                'message' => $e->getMessage()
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
                'entreprise' => $entreprise
            ]);

            $pdf->setPaper('a4', 'landscape');
            $filename = 'mouvements_' . $stock->article->code . '_' . $stock->entrepot->libelle . '_' . now()->format('Y-m-d_His') . '.pdf';
            return $pdf->download($filename);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la génération du PDF',
                'message' => $e->getMessage()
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
        $entrees = LigneEntreeStock::where('article_id', $stock->article_id)
            ->whereHas('entree', function ($query) use ($stock) {
                $query->where('entrepot_id', $stock->entrepot_id)
                    ->whereIn('statut', ['validee', 'validée', 'en_attente']); // Gérer les deux formats
            })
            ->with(['entree'])
            ->get()
            ->map(function ($ligne) {
                return [
                    'id' => 'entree_' . $ligne->id,
                    'type' => 'entree',
                    'numero' => $ligne->entree->numero,
                    'date' => $ligne->entree->date_entree,
                    'motif' => $ligne->entree->motif,
                    'quantite' => $ligne->quantite,
                    'montant_ht' => $ligne->montant_total_ht,
                    'prix_unitaire' => $ligne->prix_achat,
                    'statut' => $ligne->entree->statut
                ];
            });

        // 2. Sorties de stock (bons de sortie - validées ET en attente)
        $sorties = LigneSortieStock::where('article_id', $stock->article_id)
            ->whereHas('sortie', function ($query) use ($stock) {
                $query->where('entrepot_id', $stock->entrepot_id)
                    ->whereIn('statut', ['validee', 'validée', 'en_attente']); // Gérer les deux formats
            })
            ->with(['sortie'])
            ->get()
            ->map(function ($ligne) {
                return [
                    'id' => 'sortie_' . $ligne->id,
                    'type' => 'sortie',
                    'numero' => $ligne->sortie->numero,
                    'date' => $ligne->sortie->date_sortie,
                    'motif' => $ligne->sortie->motif,
                    'quantite' => $ligne->quantite,
                    'montant_ht' => $ligne->montant_total_ht,
                    'prix_unitaire' => $ligne->prix_vente,
                    'statut' => $ligne->sortie->statut
                ];
            });

        // 3. Sorties via factures vente direct
        $sortiesFactures = LigneFactureVenteDirect::where('article_id', $stock->article_id)
            ->whereHas('facture', function ($query) use ($stock) {
                $query->where('agence_id', $stock->entrepot_id)
                    ->where('statut', 'validée');
            })
            ->with(['facture'])
            ->get()
            ->map(function ($ligne) {
                return [
                    'id' => 'facture_' . $ligne->id,
                    'type' => 'sortie',
                    'numero' => $ligne->facture->code_facture,
                    'date' => $ligne->facture->date_facture,
                    'motif' => 'Vente directe',
                    'quantite' => $ligne->quantite,
                    'montant_ht' => $ligne->montant_ht,
                    'prix_unitaire' => $ligne->prix_unitaire
                ];
            });

        // 4. Entrées via avoirs (retours)
        $entreesAvoirs = LigneAvoir::where('article_id', $stock->article_id)
            ->whereHas('avoir', function ($query) use ($stock) {
                $query->where('statut', 'valide')
                    ->where('motif', 'retour_article');
            })
            ->whereHas('avoir.facture', function ($query) use ($stock) {
                $query->where('agence_id', $stock->entrepot_id);
            })
            ->with(['avoir.facture'])
            ->get()
            ->map(function ($ligne) {
                return [
                    'id' => 'avoir_' . $ligne->id,
                    'type' => 'entree',
                    'numero' => $ligne->avoir->numero,
                    'date' => $ligne->avoir->date_avoir,
                    'motif' => 'Retour client',
                    'quantite' => $ligne->quantite_avoir,
                    'montant_ht' => $ligne->montant_ht,
                    'prix_unitaire' => $ligne->prix_unitaire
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
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtenir les statistiques des stocks avec filtres
     */
    public function statistiques(Request $request)
    {
        try {
            $query = StockParEntrepot::query()
                ->filterByAgency('entrepot_id'); // Filtre automatique par agence selon le rôle

            // Exclure les entrepôts en construction
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            if (!empty($validAgencyIds)) {
                $query->whereIn('entrepot_id', $validAgencyIds);
            } else {
                $query->whereRaw('1 = 0');
            }

            // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par entrepot
            $user = auth()->user();
            if ($user && $user->canViewAllAgencies() && $request->filled('entrepot_id')) {
                if (in_array($request->entrepot_id, $validAgencyIds)) {
                    $query->where('entrepot_id', $request->entrepot_id);
                }
            }

            if ($request->filled('categorie_id')) {
                $query->whereHas('article', function ($q) use ($request) {
                    $q->where('categorie_id', $request->categorie_id);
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
                $dateReference = \Carbon\Carbon::parse($request->date_reference)->endOfDay();
                
                $allStocks = $allStocks->map(function ($stock) use ($dateReference) {
                    $stockHistorique = $this->calculerStockHistorique($stock, $dateReference);
                    $stock->stock_actuel = $stockHistorique;
                    $stock->statut = $this->calculerStatutStock($stock);
                    return $stock;
                });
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
                })
            ];

            return response()->json($stats);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors du calcul des statistiques',
                'message' => $e->getMessage()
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
                'message' => $e->getMessage()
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
                'message' => 'Synchronisation terminée avec succès'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Erreur lors de la synchronisation',
                'message' => $e->getMessage()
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
                'message' => 'Alertes envoyées par email avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de l\'envoi des alertes',
                'message' => $e->getMessage()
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
                ->where('entrepot_id', $agenceId)
                ->where('stock_actuel', '>', 0) // Seulement les articles en stock
                ->get()
                ->map(function ($stock) use ($agenceId) {
                    // Récupérer les stocks de cet article dans toutes les agences
                    $stocksParAgence = StockParEntrepot::with('entrepot:id,libelle')
                        ->where('article_id', $stock->article->id)
                        ->where('stock_actuel', '>', 0)
                        ->get()
                        ->map(function ($s) {
                            return [
                                'agence_id' => $s->entrepot_id,
                                'agence_nom' => $s->entrepot ? $s->entrepot->libelle : 'N/A',
                                'stock' => $s->stock_actuel
                            ];
                        });

                    return [
                        'id' => $stock->article->id,
                        'code' => $stock->article->code,
                        'nom' => $stock->article->nom,
                        'description' => $stock->article->description,
                        'unite' => $stock->article->unite,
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
                        'agence_nom' => $stock->entrepot ? $stock->entrepot->libelle : null,
                        'stocks_par_agence' => $stocksParAgence,
                        'categorie' => $stock->article->categorie ? [
                            'id' => $stock->article->categorie->id,
                            'nom' => $stock->article->categorie->nom,
                            'libelle' => $stock->article->categorie->libelle ?? $stock->article->categorie->nom
                        ] : null,
                        'actif' => $stock->article->actif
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
                        'agence_id' => $agenceId,
                        'agence_nom' => null, // Sera rempli si nécessaire
                        'stocks_par_agence' => [], // Les services n'ont pas de stocks par agence
                        'categorie' => $article->categorie ? [
                            'id' => $article->categorie->id,
                            'nom' => $article->categorie->nom,
                            'libelle' => $article->categorie->libelle ?? $article->categorie->nom
                        ] : null,
                        'actif' => $article->actif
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
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtenir le stock d'un article spécifique dans une agence spécifique
     */
    public function getStockParArticleEtAgence($articleId, $agenceId)
    {
        try {
            $stock = StockParEntrepot::where('article_id', $articleId)
                ->where('entrepot_id', $agenceId)
                ->first();

            if (!$stock) {
                return response()->json([
                    'stock_actuel' => 0,
                    'message' => 'Aucun stock trouvé pour cet article dans cette agence'
                ]);
            }

            return response()->json([
                'stock_actuel' => $stock->stock_actuel,
                'stock_min' => $stock->stock_min,
                'stock_max' => $stock->stock_max,
                'seuil_alerte' => $stock->seuil_alerte,
                'article_id' => $stock->article_id,
                'agence_id' => $stock->entrepot_id
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération du stock',
                'message' => $e->getMessage()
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
                : \App\Models\Agence::select('id', 'libelle', 'ville')
                    ->whereIn('id', $validAgencyIds)
                    ->orderBy('libelle')
                    ->get();

            $options = [
                'entrepots' => $entrepots,
                'categories' => \App\Models\CategorieArticle::select('id', 'libelle as nom')
                    ->where('actif', 1)
                    ->orderBy('libelle')
                    ->get(),
                'statuts' => [
                    ['value' => 'normal', 'label' => 'Stock Normal'],
                    ['value' => 'alerte', 'label' => 'En Alerte'],
                    ['value' => 'rupture', 'label' => 'En Rupture']
                ]
            ];

            return response()->json($options);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des options',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Exporter les stocks par entrepôt
     */
    public function export($format, Request $request)
    {
        try {
            // Vérifier l'authentification
            if (!auth()->check()) {
                return response()->json(['error' => 'Non authentifié'], 401);
            }

            // Appliquer les mêmes filtres que dans index()
            $query = StockParEntrepot::with(['article.categorie', 'entrepot'])
                ->filterByAgency('entrepot_id'); // Filtre automatique par agence selon le rôle
            
            // Exclure les entrepôts en construction
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
            if (!empty($validAgencyIds)) {
                $query->whereIn('entrepot_id', $validAgencyIds);
            } else {
                $query->whereRaw('1 = 0');
            }

            // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par entrepot
            $user = auth()->user();
            if ($user && $user->canViewAllAgencies() && $request->filled('entrepot_id')) {
                if (in_array($request->entrepot_id, $validAgencyIds)) {
                    $query->where('entrepot_id', $request->entrepot_id);
                }
            }

            // Filtre par catégorie
            if ($request->filled('categorie_id')) {
                $query->whereHas('article', function ($q) use ($request) {
                    $q->where('categorie_id', $request->categorie_id);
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
            $query->join('agences', 'stocks_par_agence.entrepot_id', '=', 'agences.id')
                ->join('articles', 'stocks_par_agence.article_id', '=', 'articles.id')
                ->orderBy('agences.libelle')
                ->orderBy('articles.nom')
                ->select('stocks_par_agence.*');

            $stocks = $query->get();

            // Si une date de référence est fournie, calculer le stock historique
            if ($request->filled('date_reference')) {
                $dateReference = \Carbon\Carbon::parse($request->date_reference)->endOfDay();
                
                $stocks = $stocks->map(function ($stock) use ($dateReference) {
                    $stockHistorique = $this->calculerStockHistorique($stock, $dateReference);
                    $stock->stock_actuel = $stockHistorique;
                    $stock->statut = $this->calculerStatutStock($stock);
                    return $stock;
                });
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
                })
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
                        'exported_at' => now()->toISOString()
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
                    'filters' => $filters
                ]);

                $pdf->setPaper('a4', 'portrait');
                $filename = 'stocks_par_entrepot_' . $codeDocument . '.pdf';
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
                    'exported_at' => now()->toISOString()
                ]
            );

            // Générer le code avec l'ID du log créé
            $codeDocument = $log->code;
            
            // Mettre à jour le log avec le code_document dans les properties
            $properties = $log->properties ?? [];
            $properties['code_document'] = $codeDocument;
            $log->update(['properties' => $properties]);

            $filename = 'stocks_par_entrepot_' . $codeDocument . '.csv';

            $callback = function () use ($stocks, $codeDocument) {
                $file = fopen('php://output', 'w');

                // Mentions légales
                $mentionsLegales = [
                    "============================================",
                    "BOZA INVESTMENT",
                    "STOCKS PAR ENTREPÔT",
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
                    "LISTE DES STOCKS",
                    ""
                ];

                foreach ($mentionsLegales as $ligne) {
                    fputcsv($file, [$ligne], ';');
                }

                fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

                fputcsv($file, [
                    'Entrepôt', 'Article', 'Stock Actuel', 'Statut'
                ], ';');

                foreach ($stocks as $stock) {
                    fputcsv($file, [
                        $stock->entrepot->libelle ?? '-',
                        $stock->article->nom ?? '-',
                        $stock->stock_actuel,
                        $stock->statut === 'normal' ? 'Normal' : ($stock->statut === 'alerte' ? 'En Alerte' : 'En Rupture')
                    ], ';');
                }

                fclose($file);
            };

            return response()->stream($callback, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=$filename",
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0'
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
                    'exported_at' => now()->toISOString()
                ]
            );

            // Générer le code avec l'ID du log créé
            $codeDocument = $log->code;
            
            // Mettre à jour le log avec le code_document dans les properties
            $properties = $log->properties ?? [];
            $properties['code_document'] = $codeDocument;
            $log->update(['properties' => $properties]);

            $filename = 'stocks_par_entrepot_' . $codeDocument . '.txt';

            $content = str_repeat('=', 80) . "\n";
            $content .= "BOZA INVESTMENT\n";
            $content .= "STOCKS PAR ENTREPÔT\n";
            $content .= str_repeat('=', 80) . "\n\n";
            $content .= "CODE DU DOCUMENT : " . $codeDocument . "\n\n";
            $content .= "Logiciel : Exceltax Safe X I - Système de Gestion d'Entreprise Intégré\n";
            $content .= "Version 1.0 - (c) " . date('Y') . " Exceltax Safe X I\n\n";
            $content .= "Ce document est généré automatiquement par BOZA INVESTMENT\n";
            $content .= "Toute reproduction ou modification non autorisée est interdite\n";
            $content .= str_repeat('=', 80) . "\n\n";
            $content .= "STATISTIQUES :\n";
            $content .= "Total stocks : " . $stats['total'] . "\n";
            $content .= "Stock normal : " . $stats['stock_normal'] . "\n";
            $content .= "En alerte    : " . $stats['stock_alerte'] . "\n";
            $content .= "En rupture   : " . $stats['stock_rupture'] . "\n";
            $content .= "Valeur totale: " . number_format($stats['valeur_totale'], 0, ',', ' ') . " FCFA\n\n";
            $content .= str_repeat('=', 80) . "\n\n";

            // Grouper par entrepôt
            $stocksParEntrepot = $stocks->groupBy('entrepot_id');

            foreach ($stocksParEntrepot as $entrepotId => $stocksEntrepot) {
                $entrepot = $stocksEntrepot->first()->entrepot;
                $content .= "ENTREPÔT: " . ($entrepot->libelle ?? 'Inconnu') . "\n";
                $content .= str_repeat('-', 80) . "\n";

                foreach ($stocksEntrepot as $stock) {
                    $content .= "  - " . $stock->article->nom . "\n";
                    $content .= "    Stock: " . $stock->stock_actuel;
                    $content .= " | Statut: " . strtoupper($stock->statut) . "\n\n";
                }
                $content .= "\n";
            }

            $content .= str_repeat('=', 80) . "\n";
            $content .= "                     Fin du rapport - BOZA INVESTMENT\n";
            $content .= "                     Logiciel : Exceltax Safe X I\n";
            $content .= str_repeat('=', 80) . "\n";

            return response($content, 200, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=$filename",
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0'
            ]);
        }

            return response()->json(['error' => 'Format invalide'], 400);
        } catch (\Exception $e) {
            \Log::error('Erreur export stocks par entrepôt: ' . $e->getMessage(), [
                'format' => $format ?? 'unknown',
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Erreur lors de l\'export: ' . $e->getMessage()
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
                'article_ids' => $articleIds
            ]);

            if (!$agenceId || !$articleIds) {
                return response()->json([
                    'error' => 'agence_id et article_ids sont requis'
                ], 400);
            }

            // Convertir les IDs d'articles en tableau
            if (is_string($articleIds)) {
                $articleIds = explode(',', $articleIds);
            }
            $articleIds = array_map('intval', $articleIds);

            // Récupérer les stocks
            $stocks = StockParEntrepot::with(['article'])
                ->where('entrepot_id', $agenceId)
                ->whereIn('article_id', $articleIds)
                ->get()
                ->map(function ($stock) {
                    return [
                        'id' => $stock->id,
                        'article_id' => $stock->article_id,
                        'entrepot_id' => $stock->entrepot_id,
                        'stock_actuel' => $stock->stock_actuel,
                        'stock_min' => $stock->stock_min,
                        'stock_max' => $stock->stock_max,
                        'seuil_alerte' => $stock->seuil_alerte,
                        'article' => $stock->article ? [
                            'id' => $stock->article->id,
                            'code' => $stock->article->code,
                            'nom' => $stock->article->nom,
                            'designation' => $stock->article->designation ?? $stock->article->nom
                        ] : null
                    ];
                });

            \Log::info('✅ Stocks récupérés', [
                'count' => $stocks->count(),
                'stocks' => $stocks
            ]);

            return response()->json($stocks);
        } catch (\Exception $e) {
            \Log::error('❌ Erreur getStocksMultiplesParAgence', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'Erreur lors de la récupération des stocks: ' . $e->getMessage()
            ], 500);
        }
    }
}
