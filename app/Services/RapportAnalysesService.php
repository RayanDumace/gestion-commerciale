<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RapportAnalysesService
{
    /** @var list<string> */
    public const TYPES = [
        'tresorerie',
        'analyse_creances',
        'rapport_caisse',
        'etat_stocks',
        'mouvements_stock',
        'valeur_stock',
        'rapport_production',
        'analyse_couts',
        'rendement_production',
    ];

    /**
     * @return list<array{type: string, titre: string, categorie: string}>
     */
    public function types(): array
    {
        return array_map(
            fn (string $type): array => [
                'type' => $type,
                'titre' => $this->titre($type),
                'categorie' => $this->categorie($type),
            ],
            self::TYPES
        );
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return array<string, mixed>
     */
    public function generer(string $type, array $filtres = []): array
    {
        if (! in_array($type, self::TYPES, true)) {
            return $this->rapportVide($type, $filtres, 'Type de rapport inconnu.');
        }

        return match ($type) {
            'tresorerie' => $this->rapportTresorerie($filtres),
            'analyse_creances' => $this->analyseCreances($filtres),
            'rapport_caisse' => $this->rapportCaisse($filtres),
            'etat_stocks' => $this->etatStocks($filtres),
            'mouvements_stock' => $this->mouvementsStock($filtres),
            'valeur_stock' => $this->valeurStock($filtres),
            'rapport_production' => $this->rapportProduction($filtres),
            'analyse_couts' => $this->analyseCouts($filtres),
            'rendement_production' => $this->rendementProduction($filtres),
        };
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return array<string, mixed>
     */
    private function rapportTresorerie(array $filtres): array
    {
        $caisses = collect();
        if (Schema::hasTable('caisses')) {
            $query = DB::table('caisses as c');
            $this->applyEntityFilter($query, 'caisses', 'c', $filtres, ['agence_uuid' => 'agence_uuid', 'caisse_uuid' => 'uuid']);
            $this->applyStatutFilter($query, 'c', 'caisses', $filtres, 'statut');

            $caisses = $query->get()->map(function ($caisse): array {
                return [
                    'uuid' => $this->identity($caisse, 'caisses'),
                    'caisse' => $caisse->nom_caisse ?? 'Caisse sans nom',
                    'agence' => $this->libelle('agences', $caisse->agence_uuid ?? null),
                    'solde_initial' => $this->montant($caisse->solde_initial ?? null),
                    'solde_actuel' => $this->montant($caisse->solde_actuel ?? null),
                    'statut' => $caisse->statut ?? null,
                ];
            });
        }

        $mouvements = $this->mouvementsCaisse($filtres);
        $entrees = (float) $mouvements->where('sens', 'entree')->sum('montant');
        $sorties = (float) $mouvements->where('sens', 'sortie')->sum('montant');
        $soldeBanques = $this->soldeComptesBancaires();

        return $this->resultat(
            'tresorerie',
            $filtres,
            [
                'nombre_caisses' => $caisses->count(),
                'nombre_mouvements' => $mouvements->count(),
                'solde_caisses' => $this->montant($caisses->sum('solde_actuel')),
                'entrees' => $this->montant($entrees),
                'sorties' => $this->montant($sorties),
                'flux_net' => $this->montant($entrees - $sorties),
                'solde_banques' => $this->montant($soldeBanques),
                'solde_total' => $this->montant($caisses->sum('solde_actuel') + $soldeBanques),
            ],
            $caisses->all(),
            $this->graphiquePar($mouvements, 'sens', 'montant'),
            $mouvements->isEmpty() && $caisses->isEmpty() ? 'Aucune caisse ni mouvement disponible.' : null
        );
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return Collection<int, array<string, mixed>>
     */
    private function mouvementsCaisse(array $filtres): Collection
    {
        if (! Schema::hasTable('mouvements_caisse')) {
            return collect();
        }

        $query = DB::table('mouvements_caisse as mc');
        $this->applyDateFilter($query, 'mouvements_caisse', 'mc', $filtres, 'date_operation');
        $this->applyEntityFilter($query, 'mouvements_caisse', 'mc', $filtres, ['caisse_uuid' => 'caisse_uuid', 'caissier_uuid' => 'caissier_uuid']);
        $this->applyTypeFilter($query, 'mc', 'mouvements_caisse', $filtres, ['type_mouvement', 'type']);

        return $query->get()->map(function ($mouvement): array {
            $type = strtolower((string) ($mouvement->type_mouvement ?? ''));

            return [
                'uuid' => $this->identity($mouvement, 'mouvements_caisse'),
                'date' => $mouvement->date_operation ?? null,
                'caisse_uuid' => $mouvement->caisse_uuid ?? null,
                'reference' => $mouvement->reference ?? null,
                'type' => $mouvement->type_mouvement ?? null,
                'sens' => $this->sensMouvement($type),
                'montant' => $this->montant($mouvement->montant ?? null),
                'description' => $mouvement->description ?? null,
                'statut' => $mouvement->statut ?? null,
            ];
        });
    }

    private function sensMouvement(string $type): string
    {
        if (str_contains($type, 'sortie') || str_contains($type, 'decaissement') || str_contains($type, 'retrait') || $type === 'out') {
            return 'sortie';
        }

        return 'entree';
    }

    private function soldeComptesBancaires(): float
    {
        if (! Schema::hasTable('comptes_bancaires') || ! Schema::hasColumn('comptes_bancaires', 'solde')) {
            return 0.0;
        }

        return (float) DB::table('comptes_bancaires')->sum('solde');
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return array<string, mixed>
     */
    private function analyseCreances(array $filtres): array
    {
        $lignes = collect();
        if (Schema::hasTable('suivi_creances')) {
            $query = DB::table('suivi_creances as sc');
            $this->applyDateFilter($query, 'suivi_creances', 'sc', $filtres, 'created_at');
            $this->applyEntityFilter($query, 'suivi_creances', 'sc', $filtres, ['client_uuid' => 'client_uuid']);
            $this->applyStatutFilter($query, 'sc', 'suivi_creances', $filtres, 'statut_suivi');

            $lignes = $query->get()->map(function ($creance): array {
                $initial = $this->montant($creance->montant_initial ?? null);
                $restant = $this->montant($creance->montant_restant ?? null);

                return [
                    'uuid' => $this->identity($creance, 'suivi_creances'),
                    'reference' => $creance->reference ?? null,
                    'client' => $this->libelle('clients', $creance->client_uuid ?? null) ?? 'Client non renseigné',
                    'montant_initial' => $initial,
                    'acompte_initial' => $this->montant($creance->acompte_initial ?? null),
                    'montant_restant' => $restant,
                    'pourcentage_paye' => $this->montant($creance->pourcentage_paye ?? null),
                    'statut' => $creance->statut_suivi ?? null,
                    'date_dernier_paiement' => $creance->date_dernier_paiement ?? null,
                    'nombre_relances' => (int) ($creance->nombre_relances ?? 0),
                ];
            });
        }

        $initial = (float) $lignes->sum('montant_initial');
        $restant = (float) $lignes->sum('montant_restant');

        return $this->resultat(
            'analyse_creances',
            $filtres,
            [
                'nombre_creances' => $lignes->count(),
                'montant_initial' => $this->montant($initial),
                'acompte_initial' => $this->montant($lignes->sum('acompte_initial')),
                'montant_restant' => $this->montant($restant),
                'taux_recouvrement' => $initial > 0 ? $this->montant((($initial - $restant) / $initial) * 100) : 0.0,
                'nombre_relances' => (int) $lignes->sum('nombre_relances'),
                'nombre_en_retard' => $lignes->filter(fn (array $ligne): bool => str_contains(strtolower((string) $ligne['statut']), 'retard'))->count(),
            ],
            $lignes->all(),
            $this->graphiquePar($lignes, 'statut', 'montant_restant'),
            $lignes->isEmpty() ? 'Aucune créance disponible sur la période.' : null
        );
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return array<string, mixed>
     */
    private function rapportCaisse(array $filtres): array
    {
        $mouvements = $this->mouvementsCaisse($filtres);
        $groupes = $mouvements->groupBy('caisse_uuid');
        $caisses = collect();

        if (Schema::hasTable('caisses')) {
            $query = DB::table('caisses as c');
            $this->applyEntityFilter($query, 'caisses', 'c', $filtres, ['agence_uuid' => 'agence_uuid', 'caisse_uuid' => 'uuid']);
            $this->applyStatutFilter($query, 'c', 'caisses', $filtres, 'statut');

            $caisses = $query->get();
        }

        $lignes = $caisses->isEmpty()
            ? $groupes->map(fn (Collection $items, mixed $caisseUuid): array => $this->ligneCaisse($caisseUuid, $items))->values()->all()
            : $caisses->map(fn ($caisse) => $this->ligneCaisse(
                $caisse->uuid ?? $caisse->id ?? null,
                $groupes->get($caisse->uuid ?? $caisse->id ?? null, collect()),
                $caisse
            ))->all();

        $collection = collect($lignes);

        return $this->resultat(
            'rapport_caisse',
            $filtres,
            [
                'nombre_caisses' => $collection->count(),
                'nombre_operations' => (int) $mouvements->count(),
                'entrees' => $this->montant($mouvements->where('sens', 'entree')->sum('montant')),
                'sorties' => $this->montant($mouvements->where('sens', 'sortie')->sum('montant')),
                'solde_initial' => $this->montant($collection->sum('solde_initial')),
                'solde_final' => $this->montant($collection->sum('solde_final')),
            ],
            $lignes,
            $this->graphiquePar($mouvements, 'sens', 'montant'),
            $mouvements->isEmpty() && $caisses->isEmpty() ? 'Aucune caisse ni opération disponible.' : null
        );
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $mouvements
     * @return array<string, mixed>
     */
    private function ligneCaisse(mixed $caisseUuid, Collection $mouvements, ?object $caisse = null): array
    {
        $entrees = (float) $mouvements->where('sens', 'entree')->sum('montant');
        $sorties = (float) $mouvements->where('sens', 'sortie')->sum('montant');
        $soldeInitial = $this->montant($caisse->solde_initial ?? null);
        $soldeActuel = $this->montant($caisse->solde_actuel ?? null);

        return [
            'uuid' => $caisseUuid,
            'caisse' => $caisse->nom_caisse ?? $this->libelle('caisses', $caisseUuid) ?? 'Caisse non renseignée',
            'agence' => $this->libelle('agences', $caisse->agence_uuid ?? null),
            'nombre_operations' => $mouvements->count(),
            'entrees' => $this->montant($entrees),
            'sorties' => $this->montant($sorties),
            'solde_initial' => $soldeInitial,
            'solde_final' => $soldeActuel ?: $this->montant($soldeInitial + $entrees - $sorties),
            'statut' => $caisse->statut ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return array<string, mixed>
     */
    private function etatStocks(array $filtres): array
    {
        $lignes = collect();
        if (Schema::hasTable('stocks_par_agence')) {
            $query = DB::table('stocks_par_agence as s');
            $this->applyEntityFilter($query, 'stocks_par_agence', 's', $filtres, [
                'article_uuid' => 'article_uuid',
                'entrepot_uuid' => 'entrepot_uuid',
                'agence_uuid' => 'entrepot_uuid',
            ]);

            $lignes = $query->get()->map(function ($stock): array {
                $quantite = $this->montant($stock->stock_actuel ?? null);
                $alerte = $this->montant($stock->seuil_alerte ?? $stock->stock_min ?? null);
                $prix = Schema::hasTable('articles') && Schema::hasColumn('articles', 'prix_achat')
                    ? $this->montant(DB::table('articles')
                        ->where(UuidForeignKeyResolver::keyColumn('articles'), UuidForeignKeyResolver::keyValue('articles', $stock->article_uuid ?? null))
                        ->value('prix_achat'))
                    : 0.0;

                return [
                    'uuid' => $this->identity($stock, 'stocks_par_agence'),
                    'article_uuid' => $stock->article_uuid ?? null,
                    'article' => $this->libelle('articles', $stock->article_uuid ?? null) ?? 'Article non renseigné',
                    'entrepot' => $this->libelle('agences', $stock->entrepot_uuid ?? null),
                    'quantite' => $quantite,
                    'seuil_alerte' => $alerte,
                    'etat' => $quantite <= 0 ? 'Rupture' : ($quantite <= $alerte ? 'Alerte' : 'Normal'),
                    'valeur_estimee' => $this->montant($quantite * $prix),
                ];
            });
        }

        return $this->resultat(
            'etat_stocks',
            $filtres,
            [
                'nombre_articles' => $lignes->count(),
                'quantite_totale' => $this->montant($lignes->sum('quantite')),
                'valeur_estimee' => $this->montant($lignes->sum('valeur_estimee')),
                'nombre_alertes' => $lignes->filter(fn (array $ligne): bool => $ligne['etat'] === 'Alerte')->count(),
                'nombre_ruptures' => $lignes->filter(fn (array $ligne): bool => $ligne['etat'] === 'Rupture')->count(),
            ],
            $lignes->all(),
            $this->graphiquePar($lignes, 'etat', 'quantite'),
            $lignes->isEmpty() ? 'Aucun stock disponible.' : null
        );
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return array<string, mixed>
     */
    private function mouvementsStock(array $filtres): array
    {
        $lignes = collect();
        if (Schema::hasTable('mouvements_stock')) {
            $query = DB::table('mouvements_stock as ms');
            $this->applyDateFilter($query, 'mouvements_stock', 'ms', $filtres, 'date');
            $this->applyEntityFilter($query, 'mouvements_stock', 'ms', $filtres, [
                'article_uuid' => 'article_uuid',
                'agence_uuid' => 'agence_uuid',
                'entrepot_uuid' => 'agence_uuid',
            ]);
            $this->applyTypeFilter($query, 'ms', 'mouvements_stock', $filtres, ['type']);

            $lignes = $query->get()->map(function ($mouvement): array {
                $type = strtolower((string) ($mouvement->type ?? ''));
                $sens = str_contains($type, 'sortie') ? 'sortie' : 'entree';

                return [
                    'uuid' => $this->identity($mouvement, 'mouvements_stock'),
                    'date' => $mouvement->date ?? null,
                    'numero' => $mouvement->numero ?? null,
                    'type' => $mouvement->type ?? null,
                    'sens' => $sens,
                    'article' => $this->libelle('articles', $mouvement->article_uuid ?? null) ?? 'Article non renseigné',
                    'agence' => $this->libelle('agences', $mouvement->agence_uuid ?? null),
                    'quantite' => $this->montant($mouvement->quantite ?? null),
                    'prix_unitaire' => $this->montant($mouvement->prix_unitaire ?? null),
                    'montant' => $this->montant($mouvement->montant_total_ht ?? null),
                ];
            });
        }

        $entrees = $lignes->where('sens', 'entree');
        $sorties = $lignes->where('sens', 'sortie');

        return $this->resultat(
            'mouvements_stock',
            $filtres,
            [
                'nombre_mouvements' => $lignes->count(),
                'quantite_entrees' => $this->montant($entrees->sum('quantite')),
                'quantite_sorties' => $this->montant($sorties->sum('quantite')),
                'valeur_entrees' => $this->montant($entrees->sum('montant')),
                'valeur_sorties' => $this->montant($sorties->sum('montant')),
                'valeur_nette' => $this->montant($entrees->sum('montant') - $sorties->sum('montant')),
            ],
            $lignes->all(),
            $this->graphiquePar($lignes, 'type', 'montant'),
            $lignes->isEmpty() ? 'Aucun mouvement de stock disponible sur la période.' : null
        );
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return array<string, mixed>
     */
    private function valeurStock(array $filtres): array
    {
        $lignes = collect();
        if (Schema::hasTable('stock_production')) {
            $query = DB::table('stock_production as s');
            $this->applyEntityFilter($query, 'stock_production', 's', $filtres, [
                'article_uuid' => 'article_uuid',
                'entrepot_uuid' => 'entrepot_uuid',
                'agence_uuid' => 'entrepot_uuid',
            ]);

            $lignes = $query->get()->map(function ($stock): array {
                $quantite = $this->montant($stock->quantite_totale ?? $stock->quantite_disponible ?? null);
                $coutUnitaire = $this->montant($stock->cout_moyen_unitaire ?? null);
                $valeur = $this->montant($stock->valeur_stock ?? ($quantite * $coutUnitaire));

                return [
                    'uuid' => $this->identity($stock, 'stock_production'),
                    'article' => $this->libelle('articles', $stock->article_uuid ?? null) ?? 'Article non renseigné',
                    'entrepot' => $this->libelle('agences', $stock->entrepot_uuid ?? null),
                    'quantite' => $quantite,
                    'cout_unitaire' => $coutUnitaire,
                    'valeur' => $valeur,
                ];
            });
        }

        $valeurTotale = (float) $lignes->sum('valeur');
        $quantiteTotale = (float) $lignes->sum('quantite');

        return $this->resultat(
            'valeur_stock',
            $filtres,
            [
                'nombre_articles' => $lignes->count(),
                'quantite_totale' => $this->montant($quantiteTotale),
                'valeur_totale' => $this->montant($valeurTotale),
                'cout_moyen_pondere' => $quantiteTotale > 0 ? $this->montant($valeurTotale / $quantiteTotale) : 0.0,
            ],
            $lignes->all(),
            $this->graphiquePar($lignes, 'article', 'valeur'),
            $lignes->isEmpty() ? 'Aucune valorisation de stock disponible.' : null
        );
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return array<string, mixed>
     */
    private function rapportProduction(array $filtres): array
    {
        $lignes = $this->productions($filtres);
        $quantite = (float) $lignes->sum('quantite_produite');
        $conforme = (float) $lignes->sum('quantite_conforme');

        return $this->resultat(
            'rapport_production',
            $filtres,
            [
                'nombre_productions' => $lignes->count(),
                'quantite_produite' => $this->montant($quantite),
                'quantite_conforme' => $this->montant($conforme),
                'quantite_defectueuse' => $this->montant($lignes->sum('quantite_defectueuse')),
                'taux_conformite' => $quantite > 0 ? $this->montant(($conforme / $quantite) * 100) : 0.0,
                'cout_total' => $this->montant($lignes->sum('cout_total')),
                'cout_unitaire_moyen' => $quantite > 0 ? $this->montant($lignes->sum('cout_total') / $quantite) : 0.0,
            ],
            $lignes->all(),
            $this->graphiquePar($lignes, 'statut', 'quantite_produite'),
            $lignes->isEmpty() ? 'Aucune production disponible sur la période.' : null
        );
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return array<string, mixed>
     */
    private function analyseCouts(array $filtres): array
    {
        $lignes = $this->productions($filtres);

        return $this->resultat(
            'analyse_couts',
            $filtres,
            [
                'nombre_productions' => $lignes->count(),
                'cout_materiaux' => $this->montant($lignes->sum('cout_materiaux')),
                'cout_main_oeuvre' => $this->montant($lignes->sum('cout_main_oeuvre')),
                'cout_indirect' => $this->montant($lignes->sum('cout_indirect')),
                'cout_total' => $this->montant($lignes->sum('cout_total')),
                'cout_unitaire_moyen' => $this->montant($lignes->avg('cout_unitaire') ?? 0),
            ],
            $lignes->map(fn (array $ligne): array => [
                'uuid' => $ligne['uuid'],
                'production' => $ligne['numero'],
                'article' => $ligne['article'],
                'cout_materiaux' => $ligne['cout_materiaux'],
                'cout_main_oeuvre' => $ligne['cout_main_oeuvre'],
                'cout_indirect' => $ligne['cout_indirect'],
                'cout_total' => $ligne['cout_total'],
                'cout_unitaire' => $ligne['cout_unitaire'],
            ])->all(),
            [
                ['label' => 'Matières', 'valeur' => $this->montant($lignes->sum('cout_materiaux'))],
                ['label' => 'Main d’œuvre', 'valeur' => $this->montant($lignes->sum('cout_main_oeuvre'))],
                ['label' => 'Indirect', 'valeur' => $this->montant($lignes->sum('cout_indirect'))],
            ],
            $lignes->isEmpty() ? 'Aucun coût de production disponible sur la période.' : null
        );
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return Collection<int, array<string, mixed>>
     */
    private function productions(array $filtres): Collection
    {
        if (! Schema::hasTable('productions')) {
            return collect();
        }

        $query = DB::table('productions as p');
        $this->applyDateFilter($query, 'productions', 'p', $filtres, 'date_production');
        $this->applyEntityFilter($query, 'productions', 'p', $filtres, [
            'article_uuid' => 'article_uuid',
            'produit_uuid' => 'article_uuid',
            'ordre_production_uuid' => 'ordre_production_uuid',
        ]);
        $this->applyStatutFilter($query, 'p', 'productions', $filtres, 'statut');

        return $query->get()->map(function ($production): array {
            $coutTotal = $this->montant($production->cout_total ?? null);
            $quantite = $this->montant($production->quantite_produite ?? null);

            return [
                'uuid' => $this->identity($production, 'productions'),
                'numero' => $production->numero ?? null,
                'date' => $production->date_production ?? null,
                'article' => $this->libelle('articles', $production->article_uuid ?? null) ?? 'Article non renseigné',
                'ordre' => $this->libelle('ordres_production', $production->ordre_production_uuid ?? null, 'numero_ordre'),
                'quantite_produite' => $quantite,
                'quantite_conforme' => $this->montant($production->quantite_conforme ?? null),
                'quantite_defectueuse' => $this->montant($production->quantite_defectueuse ?? null),
                'cout_materiaux' => $this->montant($production->cout_materiaux ?? null),
                'cout_main_oeuvre' => $this->montant($production->cout_main_oeuvre ?? null),
                'cout_indirect' => $this->montant($production->cout_indirect ?? null),
                'cout_total' => $coutTotal,
                'cout_unitaire' => $this->montant($production->cout_unitaire ?? ($quantite > 0 ? $coutTotal / $quantite : 0)),
                'statut' => $production->statut ?? null,
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return array<string, mixed>
     */
    private function rendementProduction(array $filtres): array
    {
        $lignes = collect();
        if (Schema::hasTable('ordres_production')) {
            $query = DB::table('ordres_production as o');
            $this->applyDateFilter($query, 'ordres_production', 'o', $filtres, 'date_debut');
            $this->applyEntityFilter($query, 'ordres_production', 'o', $filtres, ['article_uuid' => 'article_produit_uuid', 'produit_uuid' => 'article_produit_uuid']);
            $this->applyStatutFilter($query, 'o', 'ordres_production', $filtres, 'statut');

            $lignes = $query->get()->map(function ($ordre): array {
                $prevu = $this->montant($ordre->quantite_a_produire ?? null);
                $produit = $this->montant($ordre->quantite_produite ?? null);
                $conforme = 0.0;
                $defectueux = 0.0;

                if (Schema::hasTable('productions')) {
                    $colonnes = UuidForeignKeyResolver::existingColumns('productions', ['ordre_production_uuid', 'ordre_production_id', 'quantite_conforme', 'quantite_defectueuse']);
                    $cle = in_array('ordre_production_uuid', $colonnes, true) ? 'ordre_production_uuid' : 'ordre_production_id';
                    $identifiant = $cle === 'ordre_production_uuid'
                        ? ($ordre->uuid ?? $ordre->id ?? null)
                        : ($ordre->id ?? $ordre->uuid ?? null);
                    $expressionConforme = in_array('quantite_conforme', $colonnes, true)
                        ? 'COALESCE(SUM(CAST(quantite_conforme AS REAL)), 0)'
                        : '0';
                    $expressionDefectueuse = in_array('quantite_defectueuse', $colonnes, true)
                        ? 'COALESCE(SUM(CAST(quantite_defectueuse AS REAL)), 0)'
                        : '0';
                    $aggregate = DB::table('productions')
                        ->where($cle, $identifiant)
                        ->selectRaw($expressionConforme.' as conforme, '.$expressionDefectueuse.' as defectueux')
                        ->first();
                    $conforme = $this->montant($aggregate->conforme ?? null);
                    $defectueux = $this->montant($aggregate->defectueux ?? null);
                }

                return [
                    'uuid' => $this->identity($ordre, 'ordres_production'),
                    'ordre' => $ordre->numero_ordre ?? null,
                    'article' => $this->libelle('articles', $ordre->article_produit_uuid ?? null) ?? 'Article non renseigné',
                    'quantite_prevue' => $prevu,
                    'quantite_produite' => $produit,
                    'quantite_conforme' => $conforme,
                    'quantite_defectueuse' => $defectueux,
                    'taux_realisation' => $prevu > 0 ? $this->montant(($produit / $prevu) * 100) : 0.0,
                    'taux_conformite' => $produit > 0 ? $this->montant(($conforme / $produit) * 100) : 0.0,
                    'statut' => $ordre->statut ?? null,
                ];
            });
        }

        $prevu = (float) $lignes->sum('quantite_prevue');
        $produit = (float) $lignes->sum('quantite_produite');

        return $this->resultat(
            'rendement_production',
            $filtres,
            [
                'nombre_ordres' => $lignes->count(),
                'quantite_prevue' => $this->montant($prevu),
                'quantite_produite' => $this->montant($produit),
                'quantite_conforme' => $this->montant($lignes->sum('quantite_conforme')),
                'quantite_defectueuse' => $this->montant($lignes->sum('quantite_defectueuse')),
                'taux_realisation' => $prevu > 0 ? $this->montant(($produit / $prevu) * 100) : 0.0,
                'taux_conformite' => $produit > 0 ? $this->montant($lignes->sum('quantite_conforme') / $produit * 100) : 0.0,
            ],
            $lignes->all(),
            $this->graphiquePar($lignes, 'statut', 'quantite_produite'),
            $lignes->isEmpty() ? 'Aucun ordre de production disponible sur la période.' : null
        );
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return array{debut: string, fin: string}
     */
    private function periode(array $filtres): array
    {
        $debut = ! empty($filtres['date_debut'])
            ? Carbon::parse((string) $filtres['date_debut'])->startOfDay()
            : now()->startOfYear();
        $fin = ! empty($filtres['date_fin'])
            ? Carbon::parse((string) $filtres['date_fin'])->endOfDay()
            : now()->endOfDay();

        if ($fin->lt($debut)) {
            $fin = $debut->copy()->endOfDay();
        }

        return [
            'debut' => $debut->toDateString(),
            'fin' => $fin->toDateString(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @param  array<string, float|int|string|null>  $resume
     * @param  list<array<string, mixed>>  $lignes
     * @param  list<array{label: string, valeur: float|int}>  $graphique
     * @return array<string, mixed>
     */
    private function resultat(string $type, array $filtres, array $resume, array $lignes, array $graphique, ?string $message): array
    {
        return [
            'success' => true,
            'type' => $type,
            'titre' => $this->titre($type),
            'categorie' => $this->categorie($type),
            'periode' => $this->periode($filtres),
            'filtres' => $filtres,
            'resume' => $resume,
            'lignes' => $lignes,
            'graphique' => $graphique,
            'message' => $message,
            'genere_le' => now()->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return array<string, mixed>
     */
    private function rapportVide(string $type, array $filtres, string $message): array
    {
        return [
            'success' => false,
            'type' => $type,
            'titre' => $this->titre($type),
            'categorie' => $this->categorie($type),
            'periode' => $this->periode($filtres),
            'filtres' => $filtres,
            'resume' => [],
            'lignes' => [],
            'graphique' => [],
            'message' => $message,
            'genere_le' => now()->toIso8601String(),
        ];
    }

    private function titre(string $type): string
    {
        return match ($type) {
            'tresorerie' => 'Rapport de trésorerie',
            'analyse_creances' => 'Analyse des créances',
            'rapport_caisse' => 'Rapport de caisse',
            'etat_stocks' => 'État des stocks',
            'mouvements_stock' => 'Mouvements de stock',
            'valeur_stock' => 'Valeur du stock',
            'rapport_production' => 'Rapport de production',
            'analyse_couts' => 'Analyse des coûts',
            'rendement_production' => 'Rendement production',
            default => 'Rapport',
        };
    }

    private function categorie(string $type): string
    {
        return match ($type) {
            'tresorerie', 'analyse_creances', 'rapport_caisse' => 'Financier',
            'etat_stocks', 'mouvements_stock', 'valeur_stock' => 'Stock',
            'rapport_production', 'analyse_couts', 'rendement_production' => 'Production',
            default => 'Rapports & Analyses',
        };
    }

    /**
     * @param  array<string, string>  $colonnes  clé de filtre => colonne réelle
     */
    private function applyEntityFilter(Builder $query, string $table, string $alias, array $filtres, array $colonnes): void
    {
        foreach ($colonnes as $filtre => $colonne) {
            $valeur = $filtres[$filtre] ?? $filtres[str_replace('_uuid', '_id', $filtre)] ?? null;
            if ($valeur === null || $valeur === '' || ! Schema::hasColumn($table, $colonne)) {
                continue;
            }

            $reference = $this->tableReference($filtre);
            $query->where($alias.'.'.$colonne, UuidForeignKeyResolver::keyValue($reference, $valeur));
        }
    }

    private function applyDateFilter(Builder $query, string $table, string $alias, array $filtres, string $colonne): void
    {
        if (! Schema::hasColumn($table, $colonne)) {
            return;
        }

        if (! empty($filtres['date_debut'])) {
            $query->whereDate($alias.'.'.$colonne, '>=', $filtres['date_debut']);
        }
        if (! empty($filtres['date_fin'])) {
            $query->whereDate($alias.'.'.$colonne, '<=', $filtres['date_fin']);
        }
    }

    /**
     * @param  list<string>  $colonnes
     */
    private function applyTypeFilter(Builder $query, string $alias, string $table, array $filtres, array $colonnes): void
    {
        $valeur = $filtres['type_mouvement'] ?? $filtres['type'] ?? null;
        if ($valeur === null || $valeur === '') {
            return;
        }

        $colonne = collect($colonnes)->first(fn (string $candidate): bool => Schema::hasColumn($table, $candidate));
        if ($colonne !== null) {
            $query->where($alias.'.'.$colonne, $valeur);
        }
    }

    private function applyStatutFilter(Builder $query, string $alias, string $table, array $filtres, string $colonne): void
    {
        $valeur = $filtres['statut'] ?? null;
        if ($valeur === null || $valeur === '' || ! Schema::hasColumn($table, $colonne)) {
            return;
        }

        $query->where($alias.'.'.$colonne, $valeur);
    }

    private function tableReference(string $filtre): ?string
    {
        return match ($filtre) {
            'agence_uuid', 'entrepot_uuid' => 'agences',
            'article_uuid', 'produit_uuid' => 'articles',
            'caisse_uuid' => 'caisses',
            'caissier_uuid' => 'caissiers',
            'vendeur_uuid' => 'vendeurs',
            'client_uuid' => 'clients',
            'commercial_uuid' => 'commerciaux',
            'categorie_uuid' => 'categorie_articles',
            'ordre_production_uuid' => 'ordres_production',
            default => null,
        };
    }

    private function identity(object $ligne, string $table): mixed
    {
        return UuidForeignKeyResolver::hasColumn($table, 'uuid')
            ? ($ligne->uuid ?? null)
            : ($ligne->id ?? null);
    }

    private function libelle(string $table, mixed $identifiant, ?string $colonne = null): ?string
    {
        if ($identifiant === null || $identifiant === '' || ! Schema::hasTable($table)) {
            return null;
        }

        $colonne ??= match ($table) {
            'agences' => 'libelle',
            'articles', 'clients', 'vendeurs', 'commerciaux' => 'nom',
            'ordres_production' => 'numero_ordre',
            default => 'nom',
        };

        if (! Schema::hasColumn($table, $colonne)) {
            return null;
        }

        $valeur = DB::table($table)
            ->where(UuidForeignKeyResolver::keyColumn($table), UuidForeignKeyResolver::keyValue($table, $identifiant))
            ->value($colonne);

        return $valeur === null ? null : (string) $valeur;
    }

    private function montant(mixed $valeur): float
    {
        return round((float) $valeur, 2);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $lignes
     * @return list<array{label: string, valeur: float|int}>
     */
    private function graphiquePar(Collection $lignes, string $cle, string $valeur): array
    {
        return $lignes->groupBy(fn (array $ligne): string => (string) ($ligne[$cle] ?? 'Non renseigné'))
            ->map(fn (Collection $groupe, string $libelle): array => [
                'label' => $libelle !== '' ? $libelle : 'Non renseigné',
                'valeur' => $this->montant($groupe->sum($valeur)),
            ])
            ->values()
            ->all();
    }
}
