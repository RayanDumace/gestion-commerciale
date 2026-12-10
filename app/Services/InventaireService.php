<?php

namespace App\Services;

use App\Models\Article;
use App\Models\EntreeStock;
use App\Models\Inventaire;
use App\Models\LigneEntreeStock;
use App\Models\LigneInventaire;
use App\Models\LigneSortieStock;
use App\Models\SortieStock;
use App\Models\StockParEntrepot;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventaireService
{
    /**
     * Crée un inventaire en brouillon. Aucun mouvement de stock n'est généré
     * tant que l'inventaire n'est pas explicitement validé.
     *
     * @param  array<string, mixed>  $data
     */
    public function creerBrouillon(array $data, ?int $userId = null): Inventaire
    {
        return DB::transaction(function () use ($data, $userId): Inventaire {
            $entrepotId = $data['entrepot_id'] ?? null;

            $inventaire = Inventaire::create(array_merge([
                'numero' => $this->prochainNumeroInventaire(),
                'date_inventaire' => $data['date_inventaire'] ?? now()->toDateString(),
                'entrepot_id' => $entrepotId,
                'statut' => 'brouillon',
                'commentaire' => $data['commentaire'] ?? null,
                'created_by' => $userId ?? Auth::id(),
            ], $this->foreignKeyAttributes('inventaires', [
                'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences', 'value' => $entrepotId],
                'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users', 'value' => $userId ?? Auth::id()],
            ])));

            $this->remplacerLignes($inventaire, $data['articles'] ?? []);
            $this->recalculerTotaux($inventaire);

            return $inventaire->fresh(['lignes.article.categorie', 'entrepot', 'createur']);
        });
    }

    /**
     * Crée un inventaire en brouillon à partir d'un fichier importé. Les stocks
     * théoriques du fichier sont conservés : ils servent de base à l'entrée
     * « stock théorique » générée lors de la validation.
     *
     * @param  array<string, mixed>  $data
     */
    public function creerBrouillonImporte(array $data, ?int $userId = null): Inventaire
    {
        return DB::transaction(function () use ($data, $userId): Inventaire {
            $entrepotId = $data['entrepot_id'] ?? null;

            $inventaire = Inventaire::create(array_merge([
                'numero' => $this->prochainNumeroInventaire(),
                'date_inventaire' => $data['date_inventaire'] ?? now()->toDateString(),
                'entrepot_id' => $entrepotId,
                'statut' => 'brouillon',
                'origine' => 'import',
                'fichier_importe' => $data['fichier_importe'] ?? null,
                'importe_le' => now(),
                'commentaire' => $data['commentaire'] ?? null,
                'created_by' => $userId ?? Auth::id(),
            ], $this->foreignKeyAttributes('inventaires', [
                'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences', 'value' => $entrepotId],
                'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users', 'value' => $userId ?? Auth::id()],
            ])));

            $this->remplacerLignes($inventaire, $data['articles'] ?? [], true);
            $this->recalculerTotaux($inventaire);

            return $inventaire->fresh(['lignes.article.categorie', 'entrepot', 'createur']);
        });
    }

    /**
     * Met à jour un brouillon existant (agence, date, commentaire et comptage).
     *
     * @param  array<string, mixed>  $data
     */
    public function mettreAJourBrouillon(Inventaire $inventaire, array $data): Inventaire
    {
        if (! $inventaire->estBrouillon()) {
            throw ValidationException::withMessages([
                'inventaire' => 'Seul un inventaire en brouillon peut être modifié.',
            ]);
        }

        return DB::transaction(function () use ($inventaire, $data): Inventaire {
            $entrepotId = $data['entrepot_id'] ?? $inventaire->entrepot_id;

            $inventaire->update(array_merge([
                'date_inventaire' => $data['date_inventaire'] ?? $inventaire->date_inventaire,
                'entrepot_id' => $entrepotId,
                'commentaire' => array_key_exists('commentaire', $data) ? $data['commentaire'] : $inventaire->commentaire,
            ], $this->foreignKeyAttributes('inventaires', [
                'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences', 'value' => $entrepotId],
            ])));

            if (array_key_exists('articles', $data)) {
                $theoriquesExistants = $inventaire->estImporte()
                    ? $inventaire->lignes()->pluck('stock_theorique', 'article_id')->all()
                    : [];

                $this->remplacerLignes(
                    $inventaire,
                    $data['articles'] ?? [],
                    $inventaire->estImporte(),
                    $theoriquesExistants
                );
            }

            $this->recalculerTotaux($inventaire);

            return $inventaire->fresh(['lignes.article.categorie', 'entrepot', 'createur']);
        });
    }

    /**
     * Valide un brouillon : aligne le stock sur le comptage physique, génère
     * une entrée pour chaque écart positif et une sortie pour chaque écart
     * négatif, puis fige l'inventaire.
     */
    public function validerBrouillon(Inventaire $inventaire, ?int $userId = null): Inventaire
    {
        if (! $inventaire->estBrouillon()) {
            throw ValidationException::withMessages([
                'inventaire' => 'Cet inventaire a déjà été traité.',
            ]);
        }

        return DB::transaction(function () use ($inventaire, $userId): Inventaire {
            $inventaire->loadMissing('lignes.article');
            $userId ??= Auth::id();

            $entreesCreees = 0;
            $sortiesCreees = 0;
            $articlesComptes = 0;

            foreach ($inventaire->lignes as $ligne) {
                if ($ligne->stock_reel === null) {
                    continue;
                }

                $article = $ligne->article ?: Article::query()->find($ligne->article_id);
                if (! $article) {
                    continue;
                }

                $entrepotId = $ligne->entrepot_id ?? $inventaire->entrepot_id;
                if (! $entrepotId) {
                    continue;
                }

                $stock = StockParEntrepot::query()->firstOrCreate(
                    StockParEntrepot::identityAttributes($article->id, $entrepotId),
                    [
                        'stock_actuel' => 0,
                        'stock_min' => $article->stock_min ?? 0,
                        'stock_max' => $article->stock_max ?? 0,
                        'seuil_alerte' => $article->seuil_alerte ?? 0,
                    ]
                );

                $estImporte = $inventaire->estImporte();

                if ($estImporte) {
                    $stockTheorique = $this->normaliserStockReel($ligne->stock_theorique) ?? 0.0;
                    $stockReel = $this->normaliserStockReel($ligne->stock_reel) ?? 0.0;
                } else {
                    $stockTheorique = (float) $stock->stock_actuel;
                    $stockReel = (float) $ligne->stock_reel;
                }

                $ecart = $stockReel - $stockTheorique;
                $prixUnitaire = (float) ($ligne->prix_unitaire ?: ($article->prix_achat ?? $article->prix_vente_ht ?? 0));

                $ligne->update([
                    'stock_theorique' => $stockTheorique,
                    'stock_reel' => $stockReel,
                    'ecart' => $ecart,
                    'prix_unitaire' => $prixUnitaire,
                    'valeur_ecart' => $ecart * $prixUnitaire,
                    'conforme' => abs($ecart) < 0.0001,
                ]);

                $articlesComptes++;

                if ($estImporte && $stockTheorique > 0) {
                    $entreeTheorique = $this->creerEntreeCorrection(
                        $article,
                        (int) $entrepotId,
                        $stockTheorique,
                        (float) $stock->stock_actuel,
                        $prixUnitaire,
                        $inventaire,
                        $userId,
                        "Import d'inventaire - Stock théorique",
                        'inventaire_import'
                    );

                    $ligne->update(['entree_theorique_id' => $entreeTheorique->id]);
                    $stock->update(['stock_actuel' => max(0, (float) $stock->stock_actuel + $stockTheorique)]);
                    $article->update([
                        'stock_actuel' => max(0, (float) $article->stock_actuel + $stockTheorique),
                    ]);
                    $entreesCreees++;
                }

                if (abs($ecart) < 0.0001) {
                    continue;
                }

                if ($ecart > 0) {
                    $entree = $this->creerEntreeCorrection(
                        $article,
                        (int) $entrepotId,
                        $ecart,
                        $stockTheorique,
                        $prixUnitaire,
                        $inventaire,
                        $userId
                    );
                    $ligne->update(['entree_stock_id' => $entree->id]);
                    $entreesCreees++;
                } else {
                    $sortie = $this->creerSortieCorrection(
                        $article,
                        (int) $entrepotId,
                        abs($ecart),
                        $stockTheorique,
                        $inventaire,
                        $userId
                    );
                    $ligne->update(['sortie_stock_id' => $sortie->id]);
                    $sortiesCreees++;
                }

                if ($estImporte) {
                    $stock->update(['stock_actuel' => max(0, (float) $stock->stock_actuel + $ecart)]);
                    $article->update([
                        'stock_actuel' => max(0, (float) $article->stock_actuel + $ecart),
                    ]);
                } else {
                    $stock->update(['stock_actuel' => $stockReel]);
                    $article->update([
                        'stock_actuel' => max(0, (float) $article->stock_actuel + $ecart),
                    ]);
                }
            }

            if ($articlesComptes === 0) {
                throw ValidationException::withMessages([
                    'articles' => 'Aucun article compté : renseignez au moins un stock réel avant de valider.',
                ]);
            }

            $this->recalculerTotaux($inventaire);

            $inventaire->update(array_merge([
                'statut' => 'valide',
                'entrees_creees' => $entreesCreees,
                'sorties_creees' => $sortiesCreees,
                'valide_par' => $userId,
                'date_validation' => now(),
            ], $this->foreignKeyAttributes('inventaires', [
                'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users', 'value' => $userId],
            ])));

            return $inventaire->fresh([
                'lignes.article.categorie',
                'lignes.justifiePar',
                'entrepot',
                'valideur',
                'createur',
            ]);
        });
    }

    /**
     * Valide un inventaire par lots pour afficher la progression et permettre la reprise.
     *
     * @return array{done: bool, total: int, traites: int, restants: int, pourcentage: int, entrees_creees: int, sorties_creees: int, inventaire: Inventaire}
     */
    public function traiterValidationChunk(Inventaire $inventaire, ?int $userId = null, int $limit = 50): array
    {
        if ($inventaire->statut === 'valide') {
            $inventaire->loadMissing('lignes');
            $total = $inventaire->lignes->whereNotNull('stock_reel')->count();

            return [
                'done' => true,
                'total' => $total,
                'traites' => $total,
                'restants' => 0,
                'pourcentage' => 100,
                'entrees_creees' => (int) ($inventaire->entrees_creees ?? 0),
                'sorties_creees' => (int) ($inventaire->sorties_creees ?? 0),
                'inventaire' => $inventaire->fresh(),
            ];
        }

        if (! $inventaire->estBrouillon()) {
            throw ValidationException::withMessages([
                'inventaire' => 'Cet inventaire a déjà été traité.',
            ]);
        }

        $limit = max(1, min($limit, 200));
        $userId ??= Auth::id();

        $result = DB::transaction(function () use ($inventaire, $userId, $limit): array {
            $inventaire->refresh();
            $inventaire->loadMissing('lignes.article');

            $lignesComptees = $inventaire->lignes->whereNotNull('stock_reel')->values();
            $total = $lignesComptees->count();

            if ($total === 0) {
                throw ValidationException::withMessages([
                    'articles' => 'Aucun article compté : renseignez au moins un stock réel avant de valider.',
                ]);
            }

            $pending = $lignesComptees->whereNull('validation_traitee_at')->take($limit);
            $entreesCreees = (int) ($inventaire->entrees_creees ?? 0);
            $sortiesCreees = (int) ($inventaire->sorties_creees ?? 0);
            $estImporte = $inventaire->estImporte();

            foreach ($pending as $ligne) {
                $article = $ligne->article ?: Article::query()->find($ligne->article_id);
                if (! $article) {
                    $ligne->update(['validation_traitee_at' => now()]);

                    continue;
                }

                $entrepotId = $ligne->entrepot_id ?? $inventaire->entrepot_id;
                if (! $entrepotId) {
                    $ligne->update(['validation_traitee_at' => now()]);

                    continue;
                }

                $stock = StockParEntrepot::query()->firstOrCreate(
                    StockParEntrepot::identityAttributes($article->id, $entrepotId),
                    [
                        'stock_actuel' => 0,
                        'stock_min' => $article->stock_min ?? 0,
                        'stock_max' => $article->stock_max ?? 0,
                        'seuil_alerte' => $article->seuil_alerte ?? 0,
                    ]
                );

                if ($estImporte) {
                    $stockTheorique = $this->normaliserStockReel($ligne->stock_theorique) ?? 0.0;
                    $stockReel = $this->normaliserStockReel($ligne->stock_reel) ?? 0.0;
                } else {
                    $stockTheorique = (float) $stock->stock_actuel;
                    $stockReel = (float) $ligne->stock_reel;
                }

                $ecart = $stockReel - $stockTheorique;
                $prixUnitaire = (float) ($ligne->prix_unitaire ?: ($article->prix_achat ?? $article->prix_vente_ht ?? 0));

                $updates = [
                    'stock_theorique' => $stockTheorique,
                    'stock_reel' => $stockReel,
                    'ecart' => $ecart,
                    'prix_unitaire' => $prixUnitaire,
                    'valeur_ecart' => $ecart * $prixUnitaire,
                    'conforme' => abs($ecart) < 0.0001,
                ];

                if ($estImporte && $stockTheorique > 0 && ! $ligne->entree_theorique_id) {
                    $entreeTheorique = $this->creerEntreeCorrection(
                        $article,
                        (int) $entrepotId,
                        $stockTheorique,
                        (float) $stock->stock_actuel,
                        $prixUnitaire,
                        $inventaire,
                        $userId,
                        "Import d'inventaire - Stock théorique",
                        'inventaire_import'
                    );

                    $updates['entree_theorique_id'] = $entreeTheorique->id;
                    $stock->update(['stock_actuel' => max(0, (float) $stock->stock_actuel + $stockTheorique)]);
                    $article->update(['stock_actuel' => max(0, (float) $article->stock_actuel + $stockTheorique)]);
                    $entreesCreees++;
                    $stock->refresh();
                    $article->refresh();
                }

                if (abs($ecart) >= 0.0001) {
                    if ($ecart > 0 && ! $ligne->entree_stock_id) {
                        $entree = $this->creerEntreeCorrection(
                            $article,
                            (int) $entrepotId,
                            $ecart,
                            $stockTheorique,
                            $prixUnitaire,
                            $inventaire,
                            $userId
                        );
                        $updates['entree_stock_id'] = $entree->id;
                        $entreesCreees++;
                    } elseif ($ecart < 0 && ! $ligne->sortie_stock_id) {
                        $sortie = $this->creerSortieCorrection(
                            $article,
                            (int) $entrepotId,
                            abs($ecart),
                            $stockTheorique,
                            $inventaire,
                            $userId
                        );
                        $updates['sortie_stock_id'] = $sortie->id;
                        $sortiesCreees++;
                    }

                    if ($estImporte) {
                        $stock->update(['stock_actuel' => max(0, (float) $stock->stock_actuel + $ecart)]);
                        $article->update(['stock_actuel' => max(0, (float) $article->stock_actuel + $ecart)]);
                    } else {
                        $stock->update(['stock_actuel' => $stockReel]);
                        $article->update(['stock_actuel' => max(0, (float) $article->stock_actuel + $ecart)]);
                    }
                }

                $updates['validation_traitee_at'] = now();
                $ligne->update($updates);
            }

            $traites = $inventaire->lignes()->whereNotNull('stock_reel')->whereNotNull('validation_traitee_at')->count();
            $restants = max(0, $total - $traites);
            $done = $restants === 0;

            $inventaire->update([
                'entrees_creees' => $entreesCreees,
                'sorties_creees' => $sortiesCreees,
            ]);

            if ($done) {
                $this->recalculerTotaux($inventaire);
                $inventaire->update(array_merge([
                    'statut' => 'valide',
                    'valide_par' => $userId,
                    'date_validation' => now(),
                ], $this->foreignKeyAttributes('inventaires', [
                    'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users', 'value' => $userId],
                ])));
            }

            return [
                'done' => $done,
                'total' => $total,
                'traites' => $traites,
                'restants' => $restants,
                'pourcentage' => $total > 0 ? (int) floor(($traites / $total) * 100) : 100,
                'entrees_creees' => $entreesCreees,
                'sorties_creees' => $sortiesCreees,
                'inventaire' => $inventaire->fresh(),
            ];
        });

        return $result;
    }

    /**
     * Validation directe (compatibilité) : le payload contient les entrées et
     * sorties déjà calculées, et l'inventaire est créé puis validé en une fois.
     *
     * @param  array<string, mixed>  $data
     * @return array{inventaire: Inventaire, entrees_creees: int, sorties_creees: int, total_articles: int}
     */
    public function validerDirect(array $data, ?int $userId = null): array
    {
        return DB::transaction(function () use ($data, $userId): array {
            $userId ??= Auth::id();
            $entrepotId = $data['entrepot_id'] ?? null;
            $articlesInventaire = $data['articles'] ?? [];

            $entreesCreees = 0;
            $sortiesCreees = 0;

            foreach ($data['entrees'] ?? [] as $entree) {
                $article = Article::query()->find($entree['article_id'] ?? null);
                if (! $article) {
                    continue;
                }

                $entrepotLigneId = $entree['entrepot_id'] ?? $entrepotId;
                $stock = StockParEntrepot::query()->firstOrCreate(
                    StockParEntrepot::identityAttributes($article->id, $entrepotLigneId),
                    [
                        'stock_actuel' => 0,
                        'stock_min' => $article->stock_min ?? 0,
                        'stock_max' => $article->stock_max ?? 0,
                        'seuil_alerte' => $article->seuil_alerte ?? 0,
                    ]
                );

                $quantite = (float) $entree['quantite'];
                $stockTheorique = (float) $stock->stock_actuel;

                $entreeStock = EntreeStock::create(array_merge([
                    'numero' => $this->prochainNumeroMouvement('INV-ENT'),
                    'date_entree' => now()->toDateString(),
                    'motif' => "Correction d'Inventaire - Écart positif",
                    'commentaire' => "Correction automatique suite à inventaire - Stock théorique: {$stockTheorique}, Écart: +{$quantite}",
                    'statut' => 'validee',
                    'date_validation' => now(),
                    'type_correction' => 'ecart_positif',
                    'stock_theorique' => $stockTheorique,
                    'stock_physique' => $stockTheorique + $quantite,
                    'responsable_inventaire' => Auth::user()?->name ?? 'Système',
                    'date_inventaire' => now()->toDateString(),
                ], $this->foreignKeyAttributes('entrees_stock', [
                    'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences', 'value' => $entrepotLigneId],
                    'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users', 'value' => $userId],
                    'cree_par' => ['uuid' => 'cree_par_uuid', 'table' => 'users', 'value' => $userId],
                ])));

                LigneEntreeStock::create(array_merge([
                    'quantite' => $quantite,
                    'unite' => $article->unite ?: 'Unité',
                    'prix_achat' => $entree['prix_achat'] ?? $article->prix_achat ?? 0,
                    'montant_total_ht' => $quantite * ($entree['prix_achat'] ?? $article->prix_achat ?? 0),
                ], $this->foreignKeyAttributes('lignes_entree_stock', [
                    'entree_stock_id' => ['uuid' => 'entree_stock_uuid', 'table' => 'entrees_stock', 'value' => $entreeStock->id],
                    'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $article->id],
                    'categorie_id' => ['uuid' => 'categorie_uuid', 'table' => 'categorie_articles', 'value' => $article->categorie_id],
                ])));

                $stock->ajouterStock($quantite);
                $article->update(['stock_actuel' => (float) $article->stock_actuel + $quantite]);

                $entreesCreees++;
            }

            foreach ($data['sorties'] ?? [] as $sortie) {
                $article = Article::query()->find($sortie['article_id'] ?? null);
                if (! $article) {
                    continue;
                }

                $entrepotLigneId = $sortie['entrepot_id'] ?? $entrepotId;
                $stock = StockParEntrepot::query()->firstOrCreate(
                    StockParEntrepot::identityAttributes($article->id, $entrepotLigneId),
                    [
                        'stock_actuel' => 0,
                        'stock_min' => $article->stock_min ?? 0,
                        'stock_max' => $article->stock_max ?? 0,
                        'seuil_alerte' => $article->seuil_alerte ?? 0,
                    ]
                );

                $quantite = (float) $sortie['quantite'];
                $stockTheorique = (float) $stock->stock_actuel;

                $sortieStock = SortieStock::create(array_merge([
                    'numero' => $this->prochainNumeroMouvement('INV-SORT'),
                    'date_sortie' => now()->toDateString(),
                    'motif' => "Correction d'Inventaire - Écart négatif",
                    'commentaire' => "Correction automatique suite à inventaire - Stock théorique: {$stockTheorique}, Écart: -{$quantite}",
                    'statut' => 'validee',
                    'date_validation' => now(),
                    'type_correction' => 'ecart_negatif',
                    'stock_theorique' => $stockTheorique,
                    'stock_physique' => max(0, $stockTheorique - $quantite),
                    'responsable_correction' => Auth::user()?->name ?? 'Système',
                    'date_constat' => now()->toDateString(),
                    'commentaire_correction' => "Correction automatique suite à inventaire - Écart: -{$quantite}",
                ], $this->foreignKeyAttributes('sorties_stock', [
                    'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences', 'value' => $entrepotLigneId],
                    'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users', 'value' => $userId],
                    'cree_par' => ['uuid' => 'cree_par_uuid', 'table' => 'users', 'value' => $userId],
                ])));

                LigneSortieStock::create(array_merge([
                    'quantite' => $quantite,
                ], $this->foreignKeyAttributes('lignes_sorties_stock', [
                    'sortie_stock_id' => ['uuid' => 'sortie_stock_uuid', 'table' => 'sorties_stock', 'value' => $sortieStock->id],
                    'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $article->id],
                ])));

                $stock->retirerStock($quantite);
                $article->update(['stock_actuel' => max(0, (float) $article->stock_actuel - $quantite)]);

                $sortiesCreees++;
            }

            $inventaire = Inventaire::create(array_merge([
                'numero' => $this->prochainNumeroInventaire(),
                'date_inventaire' => now()->toDateString(),
                'entrepot_id' => $entrepotId,
                'total_articles' => count($articlesInventaire),
                'articles_comptes' => collect($articlesInventaire)->filter(fn (array $a) => ($a['stock_reel'] ?? null) !== null)->count(),
                'articles_avec_ecarts' => collect($articlesInventaire)->filter(fn (array $a) => (float) ($a['ecart'] ?? 0) !== 0.0)->count(),
                'total_ecarts' => collect($articlesInventaire)->sum(fn (array $a) => abs((float) ($a['ecart'] ?? 0))),
                'valeur_ecarts' => collect($articlesInventaire)->sum(fn (array $a) => abs((float) ($a['valeur_ecart'] ?? 0))),
                'entrees_creees' => $entreesCreees,
                'sorties_creees' => $sortiesCreees,
                'statut' => 'valide',
                'valide_par' => $userId,
                'date_validation' => now(),
                'commentaire' => $data['commentaire'] ?? null,
                'created_by' => $userId,
            ], $this->foreignKeyAttributes('inventaires', [
                'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences', 'value' => $entrepotId],
                'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users', 'value' => $userId],
                'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users', 'value' => $userId],
            ])));

            foreach ($articlesInventaire as $articleData) {
                $article = Article::query()->find($articleData['id'] ?? null);
                if (! $article) {
                    continue;
                }

                $entrepotLigneId = $articleData['entrepot_id'] ?? $entrepotId;

                LigneInventaire::create(array_merge([
                    'stock_theorique' => $articleData['stock_theorique'] ?? 0,
                    'stock_reel' => $articleData['stock_reel'] ?? null,
                    'ecart' => $articleData['ecart'] ?? 0,
                    'prix_unitaire' => $articleData['prix_unitaire'] ?? $article->prix_achat ?? $article->prix_vente_ht ?? 0,
                    'valeur_ecart' => $articleData['valeur_ecart'] ?? 0,
                    'unite' => $article->unite ?: 'Unité',
                    'conforme' => (float) ($articleData['ecart'] ?? 0) === 0.0,
                ], $this->foreignKeyAttributes('ligne_inventaires', [
                    'inventaire_id' => ['uuid' => 'inventaire_uuid', 'table' => 'inventaires', 'value' => $inventaire->id],
                    'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $article->id],
                    'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences', 'value' => $entrepotLigneId],
                ])));
            }

            return [
                'inventaire' => $inventaire->fresh(['lignes.article', 'entrepot']),
                'entrees_creees' => $entreesCreees,
                'sorties_creees' => $sortiesCreees,
                'total_articles' => count($articlesInventaire),
            ];
        });
    }

    /**
     * Enregistre la justification d'une ou plusieurs lignes en écart.
     *
     * @param  array<int, array{id: int|string, justification: string}>  $justifications
     */
    public function justifierEcarts(Inventaire $inventaire, array $justifications, ?int $userId = null): Inventaire
    {
        if ($inventaire->statut !== 'valide') {
            throw ValidationException::withMessages([
                'inventaire' => 'Un inventaire doit être validé avant de pouvoir justifier ses écarts.',
            ]);
        }

        return DB::transaction(function () use ($inventaire, $justifications, $userId): Inventaire {
            $userId ??= Auth::id();

            foreach ($justifications as $item) {
                $texte = trim((string) ($item['justification'] ?? ''));
                if ($texte === '') {
                    continue;
                }

                $ligne = $inventaire->lignes()->whereKey($item['id'] ?? null)->first();
                if (! $ligne || (float) $ligne->ecart === 0.0) {
                    continue;
                }

                $ligne->update(array_merge([
                    'justifie' => true,
                    'justification' => $texte,
                    'justifie_par' => $userId,
                    'date_justification' => now(),
                ], $this->foreignKeyAttributes('ligne_inventaires', [
                    'justifie_par' => ['uuid' => 'justifie_par_uuid', 'table' => 'users', 'value' => $userId],
                ])));
            }

            return $inventaire->fresh(['lignes.article.categorie', 'lignes.justifiePar', 'entrepot', 'valideur']);
        });
    }

    public function annuler(Inventaire $inventaire, ?int $userId = null, ?string $motif = null): Inventaire
    {
        if (! $inventaire->estBrouillon()) {
            throw ValidationException::withMessages([
                'inventaire' => 'Seul un inventaire en brouillon peut être annulé.',
            ]);
        }

        $userId ??= Auth::id();
        $motif = trim((string) $motif);
        $commentaire = $inventaire->commentaire;

        if ($motif !== '') {
            $commentaire = trim(($commentaire ? $commentaire."\n" : '').'[Annulation] '.$motif);
        }

        $inventaire->update(array_merge([
            'statut' => 'annule',
            'annule_par' => $userId,
            'date_annulation' => now(),
            'commentaire' => $commentaire,
        ], $this->foreignKeyAttributes('inventaires', [
            'annule_par' => ['uuid' => 'annule_par_uuid', 'table' => 'users', 'value' => $userId],
        ])));

        return $inventaire->fresh();
    }

    public function supprimerBrouillon(Inventaire $inventaire): void
    {
        if (! $inventaire->estBrouillon()) {
            throw ValidationException::withMessages([
                'inventaire' => 'Seul un inventaire en brouillon peut être supprimé.',
            ]);
        }

        DB::transaction(function () use ($inventaire): void {
            $inventaire->lignes()->delete();
            $inventaire->delete();
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $lignes
     * @param  array<int|string, mixed>  $theoriquesExistants
     */
    private function remplacerLignes(
        Inventaire $inventaire,
        array $lignes,
        bool $conserverTheorique = false,
        array $theoriquesExistants = []
    ): void {
        $inventaire->lignes()->delete();

        foreach ($lignes as $ligne) {
            $article = Article::query()->find($ligne['article_id'] ?? null);
            if (! $article) {
                continue;
            }

            $entrepotId = $ligne['entrepot_id'] ?? $inventaire->entrepot_id;
            $stock = $entrepotId
                ? StockParEntrepot::query()->where(StockParEntrepot::identityAttributes($article->id, $entrepotId))->first()
                : null;

            if ($conserverTheorique) {
                $stockTheorique = $this->normaliserStockReel(
                    $ligne['stock_theorique'] ?? $theoriquesExistants[$article->id] ?? 0
                ) ?? 0.0;
            } else {
                $stockTheorique = (float) ($stock?->stock_actuel ?? 0);
            }

            $stockReel = $this->normaliserStockReel($ligne['stock_reel'] ?? null);
            $ecart = $stockReel === null ? 0.0 : $stockReel - $stockTheorique;
            $prixUnitaire = (float) ($ligne['prix_unitaire'] ?? $article->prix_achat ?? $article->prix_vente_ht ?? 0);

            LigneInventaire::create(array_merge([
                'stock_theorique' => $stockTheorique,
                'stock_reel' => $stockReel,
                'ecart' => $ecart,
                'prix_unitaire' => $prixUnitaire,
                'valeur_ecart' => $ecart * $prixUnitaire,
                'unite' => ($ligne['unite'] ?? $article->unite) ?: 'Unité',
                'conforme' => abs($ecart) < 0.0001,
            ], $this->foreignKeyAttributes('ligne_inventaires', [
                'inventaire_id' => ['uuid' => 'inventaire_uuid', 'table' => 'inventaires', 'value' => $inventaire->id],
                'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $article->id],
                'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences', 'value' => $entrepotId],
            ])));
        }
    }

    private function recalculerTotaux(Inventaire $inventaire): void
    {
        $lignes = $inventaire->lignes()->get();

        $inventaire->update([
            'total_articles' => $lignes->count(),
            'articles_comptes' => $lignes->filter(fn (LigneInventaire $ligne) => $ligne->stock_reel !== null)->count(),
            'articles_avec_ecarts' => $lignes->filter(fn (LigneInventaire $ligne) => abs((float) $ligne->ecart) > 0.0001)->count(),
            'total_ecarts' => $lignes->sum(fn (LigneInventaire $ligne) => abs((float) $ligne->ecart)),
            'valeur_ecarts' => $lignes->sum(fn (LigneInventaire $ligne) => abs((float) $ligne->valeur_ecart)),
        ]);
    }

    private function creerEntreeCorrection(
        Article $article,
        int $entrepotId,
        float $quantite,
        float $stockTheorique,
        float $prixUnitaire,
        Inventaire $inventaire,
        ?int $userId,
        string $motif = "Correction d'Inventaire - Écart positif",
        string $typeCorrection = 'ecart_positif'
    ): EntreeStock {
        $entree = EntreeStock::create(array_merge([
            'numero' => $this->prochainNumeroMouvement('INV-ENT'),
            'date_entree' => now()->toDateString(),
            'motif' => $motif,
            'commentaire' => "{$motif} — inventaire {$inventaire->numero}",
            'statut' => 'validee',
            'date_validation' => now(),
            'type_correction' => $typeCorrection,
            'stock_theorique' => $stockTheorique,
            'stock_physique' => $stockTheorique + $quantite,
            'responsable_inventaire' => Auth::user()?->name ?? 'Système',
            'date_inventaire' => now()->toDateString(),
        ], $this->foreignKeyAttributes('entrees_stock', [
            'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences', 'value' => $entrepotId],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users', 'value' => $userId],
            'cree_par' => ['uuid' => 'cree_par_uuid', 'table' => 'users', 'value' => $userId],
        ])));

        LigneEntreeStock::create(array_merge([
            'quantite' => $quantite,
            'unite' => $article->unite ?: 'Unité',
            'prix_achat' => $prixUnitaire,
            'montant_total_ht' => $quantite * $prixUnitaire,
        ], $this->foreignKeyAttributes('lignes_entree_stock', [
            'entree_stock_id' => ['uuid' => 'entree_stock_uuid', 'table' => 'entrees_stock', 'value' => $entree->id],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $article->id],
            'categorie_id' => ['uuid' => 'categorie_uuid', 'table' => 'categorie_articles', 'value' => $article->categorie_id],
        ])));

        return $entree;
    }

    private function creerSortieCorrection(
        Article $article,
        int $entrepotId,
        float $quantite,
        float $stockTheorique,
        Inventaire $inventaire,
        ?int $userId,
        string $motif = "Correction d'Inventaire - Écart négatif",
        string $typeCorrection = 'ecart_negatif'
    ): SortieStock {
        $sortie = SortieStock::create(array_merge([
            'numero' => $this->prochainNumeroMouvement('INV-SORT'),
            'date_sortie' => now()->toDateString(),
            'motif' => $motif,
            'commentaire' => "{$motif} — inventaire {$inventaire->numero}",
            'statut' => 'validee',
            'date_validation' => now(),
            'type_correction' => $typeCorrection,
            'stock_theorique' => $stockTheorique,
            'stock_physique' => max(0, $stockTheorique - $quantite),
            'responsable_correction' => Auth::user()?->name ?? 'Système',
            'date_constat' => now()->toDateString(),
            'commentaire_correction' => "{$motif} — inventaire {$inventaire->numero}",
        ], $this->foreignKeyAttributes('sorties_stock', [
            'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences', 'value' => $entrepotId],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users', 'value' => $userId],
            'cree_par' => ['uuid' => 'cree_par_uuid', 'table' => 'users', 'value' => $userId],
        ])));

        LigneSortieStock::create(array_merge([
            'quantite' => $quantite,
        ], $this->foreignKeyAttributes('lignes_sorties_stock', [
            'sortie_stock_id' => ['uuid' => 'sortie_stock_uuid', 'table' => 'sorties_stock', 'value' => $sortie->id],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $article->id],
        ])));

        return $sortie;
    }

    private function normaliserStockReel(mixed $valeur): ?float
    {
        if ($valeur === null || $valeur === '') {
            return null;
        }

        return max(0, (float) $valeur);
    }

    private function prochainNumeroInventaire(): string
    {
        $prefixe = 'INV-'.now()->format('Ymd').'-';
        $sequence = Inventaire::query()->where('numero', 'like', $prefixe.'%')->count() + 1;

        do {
            $numero = $prefixe.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Inventaire::query()->where('numero', $numero)->exists());

        return $numero;
    }

    private function prochainNumeroMouvement(string $prefixe): string
    {
        do {
            $numero = $prefixe.'-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (
            EntreeStock::query()->where('numero', $numero)->exists()
            || SortieStock::query()->where('numero', $numero)->exists()
        );

        return $numero;
    }

    /**
     * @param  array<string, array{uuid: string, table: string, value: mixed}>  $map
     * @return array<string, mixed>
     */
    private function foreignKeyAttributes(string $table, array $map): array
    {
        $attributes = [];

        foreach ($map as $idColumn => $config) {
            $value = $config['value'];

            if ($value === null || $value === '') {
                continue;
            }

            $attributes = array_merge($attributes, UuidForeignKeyResolver::pivotAttributes($table, [
                $idColumn => $value,
                $config['uuid'] => UuidForeignKeyResolver::uuidForId($config['table'], $value),
            ]));
        }

        return $attributes;
    }
}
