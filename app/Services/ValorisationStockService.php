<?php

namespace App\Services;

use App\Models\Article;
use App\Models\LigneEntreeStock;
use App\Models\LigneSortieStock;
use App\Models\StockParEntrepot;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ValorisationStockService
{
    public function __construct(private readonly ?DepreciationCumulService $depreciationCumul = null) {}

    /**
     * @param  array{date?: string|null, entrepot_id?: mixed, categorie_id?: mixed, article_id?: mixed, article_ids?: array<int, mixed>|null, inclure_stock_zero?: bool}  $filtres
     * @return array{lignes: array<int, array<string, mixed>>, totaux: array<string, float|int>, meta: array<string, string|null>}
     */
    public function donnees(array $filtres = []): array
    {
        $date = $this->dateArret($filtres['date'] ?? null);
        $inclureZero = (bool) ($filtres['inclure_stock_zero'] ?? false);
        $estDateCourante = $date->toDateString() >= now()->toDateString();

        $quantites = $estDateCourante
            ? $this->quantitesCourantes($filtres)
            : $this->quantitesAu($date, $filtres);

        $articles = Article::query()
            ->with('categorie')
            ->when($filtres['categorie_id'] ?? null, fn ($query, $categorie) => $query->where('categorie_id', $categorie))
            ->when($filtres['article_id'] ?? null, fn ($query, $article) => $query->where('id', $article))
            ->when($filtres['article_ids'] ?? null, fn ($query, $articleIds) => $query->whereIn('id', (array) $articleIds))
            ->get()
            ->keyBy('id');

        $filtresCmup = $filtres;
        unset($filtresCmup['entrepot_id']);

        $entreesParArticle = $this->entreesValorisees($date, $filtresCmup);
        $sortiesParArticle = $this->sortiesValorisees($date, $filtresCmup);
        $resolver = app(ConditionnementResolver::class);

        $lignes = [];

        foreach ($articles as $article) {
            $quantite = (float) ($quantites[$article->id] ?? 0);

            if (! $inclureZero && $quantite <= 0) {
                continue;
            }

            $conditionnement = $resolver->forArticle($article);
            $sousConditionnement = $conditionnement['sous_conditionnement'] ?? null;
            $unite = is_array($sousConditionnement)
                && (int) round((float) ($sousConditionnement['multiplicateur'] ?? 1)) === 1
                && filled($sousConditionnement['libelle'] ?? null)
                    ? (string) $sousConditionnement['libelle']
                    : ($article->unite ?: 'unité');

            $entreesBrutes = $entreesParArticle->get($article->id, collect())->all();

            $entrees = $this->normaliserEntrees(
                $entreesBrutes,
                $conditionnement,
                $unite,
                $this->prixReferenceBase($article, $entreesBrutes, $conditionnement),
            );

            $calcul = $this->calculerLigne(
                $entrees,
                $quantite,
                $article->prix_standard,
                $article->prix_achat,
                $sortiesParArticle->get($article->id, collect())->all(),
            );

            $lignes[] = [
                'article_id' => $article->id,
                'code' => $article->code,
                'nom' => $article->nom,
                'categorie' => $article->categorie?->libelle,
                'unite' => $unite,
                'quantite' => round($quantite, 3),
                'nombre_entrees' => count($entrees),
                ...$calcul,
            ];
        }

        $cumul = ($this->depreciationCumul ?? app(DepreciationCumulService::class))->parArticle(
            filled($filtres['entrepot_id'] ?? null) ? (int) $filtres['entrepot_id'] : null,
            $date->toDateString(),
        );

        $lignes = collect($lignes)
            ->map(function (array $ligne) use ($cumul): array {
                $depreciation = (float) ($cumul[(int) $ligne['article_id']] ?? 0);
                $ligne['depreciation_cumulee'] = round($depreciation, 2);
                $ligne['valeur_nette'] = $ligne['valeur_cmp'] !== null
                    ? round(max((float) $ligne['valeur_cmp'] - $depreciation, 0), 2)
                    : null;

                return $ligne;
            })
            ->sortByDesc(fn (array $ligne): float => (float) ($ligne['valeur_cmp'] ?? 0))
            ->values();

        $totalCmp = (float) $lignes->sum(fn (array $ligne): float => (float) ($ligne['valeur_cmp'] ?? 0));

        $lignes = $lignes
            ->map(function (array $ligne) use ($totalCmp): array {
                $ligne['part'] = $totalCmp > 0 && $ligne['valeur_cmp'] !== null
                    ? round(((float) $ligne['valeur_cmp'] / $totalCmp) * 100, 2)
                    : null;

                return $ligne;
            })
            ->all();

        return [
            'lignes' => $lignes,
            'totaux' => [
                'quantite' => round((float) collect($lignes)->sum('quantite'), 3),
                'valeur_cmp' => round($totalCmp, 2),
                'depreciation_cumulee' => round((float) collect($lignes)->sum('depreciation_cumulee'), 2),
                'valeur_nette' => round((float) collect($lignes)->sum('valeur_nette'), 2),
                'valeur_standard' => round((float) collect($lignes)->sum(fn (array $ligne): float => (float) ($ligne['valeur_standard'] ?? 0)), 2),
                'ecart_valeur' => round((float) collect($lignes)->sum(fn (array $ligne): float => (float) ($ligne['ecart_valeur'] ?? 0)), 2),
                'articles' => count($lignes),
                'articles_valorises' => collect($lignes)->whereNotNull('valeur_cmp')->count(),
                'articles_sans_standard' => collect($lignes)->whereNull('standard_unitaire')->count(),
                'articles_cout_estime' => collect($lignes)->where('cout_estime', true)->count(),
                'articles_sans_cout' => collect($lignes)->where('sans_cout', true)->count(),
            ],
            'meta' => [
                'date_arret' => $date->toDateString(),
                'date_courante' => $estDateCourante ? '1' : '0',
                'genere_le' => now()->toDateTimeString(),
            ],
        ];
    }

    /**
     * @param  array<int, array{id?: mixed, quantite?: mixed, prix_achat?: mixed, date?: mixed}>  $entrees
     * @param  array<int, array{id?: mixed, quantite?: mixed, date?: mixed}>  $sorties
     * @return array{cmp_unitaire: float|null, valeur_cmp: float|null, standard_unitaire: float|null, valeur_standard: float|null, ecart_unitaire: float|null, ecart_valeur: float|null, cout_estime: bool, sans_cout: bool, entrees_estimees: int, entrees_sans_prix: int, dernier_prix: float|null}
     */
    public function calculerLigne(array $entrees, float $quantite, mixed $prixStandard = null, mixed $prixArticle = null, array $sorties = []): array
    {
        $resolution = $this->resoudreCouts($entrees, $prixArticle, $sorties);

        $cmp = $resolution['cmp'];
        $valeurCmp = $cmp !== null ? round($quantite * $cmp, 2) : null;

        $standard = is_numeric($prixStandard) && (float) $prixStandard > 0 ? (float) $prixStandard : null;
        $valeurStandard = $standard !== null ? round($quantite * $standard, 2) : null;

        return [
            'cmp_unitaire' => $cmp,
            'valeur_cmp' => $valeurCmp,
            'standard_unitaire' => $standard,
            'valeur_standard' => $valeurStandard,
            'ecart_unitaire' => $standard !== null && $cmp !== null ? round($standard - $cmp, 2) : null,
            'ecart_valeur' => $valeurStandard !== null && $valeurCmp !== null ? round($valeurStandard - $valeurCmp, 2) : null,
            'cout_estime' => $resolution['estimees'] > 0,
            'sans_cout' => $resolution['sans_prix'] > 0,
            'entrees_estimees' => $resolution['estimees'],
            'entrees_sans_prix' => $resolution['sans_prix'],
            'dernier_prix' => $resolution['dernier_prix'],
        ];
    }

    /**
     * @param  array<int, array{id?: mixed, quantite?: mixed, prix_achat?: mixed, date?: mixed}>  $entrees
     * @param  array<int, array{id?: mixed, quantite?: mixed, date?: mixed}>  $sorties
     * @return array{cmp: float|null, estimees: int, sans_prix: int, dernier_prix: float|null, quantite_valorisee: float, quantite_restante: float, valeur_restante: float, quantite_entrees: float, valeur_entrees: float, quantite_sorties: float, valeur_sorties: float, mouvements: array<int, array<string, mixed>>}
     */
    public function resoudreCouts(array $entrees, mixed $prixArticle = null, array $sorties = []): array
    {
        $mouvements = [];

        foreach ($entrees as $entree) {
            $mouvements[] = [
                'type' => 'entree',
                'id' => $entree['id'] ?? 0,
                'date' => $entree['date'] ?? null,
                'quantite' => (float) ($entree['quantite'] ?? 0),
                'prix' => (float) ($entree['prix_achat'] ?? 0),
                'source' => $entree,
            ];
        }

        foreach ($sorties as $sortie) {
            $mouvements[] = [
                'type' => 'sortie',
                'id' => $sortie['id'] ?? 0,
                'date' => $sortie['date'] ?? null,
                'quantite' => (float) ($sortie['quantite'] ?? 0),
                'prix' => 0.0,
                'source' => $sortie,
            ];
        }

        usort($mouvements, function (array $a, array $b): int {
            return [$this->valeurDate($a['date']), $a['type'] === 'entree' ? 0 : 1, $a['id']]
                <=> [$this->valeurDate($b['date']), $b['type'] === 'entree' ? 0 : 1, $b['id']];
        });

        $dernierPrix = is_numeric($prixArticle) && (float) $prixArticle > 0 ? (float) $prixArticle : null;
        $estimees = 0;
        $sansPrix = 0;
        $quantiteRestante = 0.0;
        $valeurRestante = 0.0;
        $quantiteEntrees = 0.0;
        $valeurEntrees = 0.0;
        $quantiteSorties = 0.0;
        $valeurSorties = 0.0;

        foreach ($mouvements as &$mouvement) {
            $quantite = (float) $mouvement['quantite'];

            if ($quantite <= 0) {
                $mouvement['ignore'] = true;
                $mouvement['stock_apres'] = round($quantiteRestante, 3);
                $mouvement['cmp_apres'] = $quantiteRestante > 0 ? round($valeurRestante / $quantiteRestante, 4) : null;
                $mouvement['prix_retenu'] = null;
                $mouvement['total'] = null;

                continue;
            }

            if ($mouvement['type'] === 'entree') {
                $prix = (float) $mouvement['prix'];
                $estime = false;

                if ($prix > 0) {
                    $dernierPrix = $prix;
                } elseif ($dernierPrix !== null) {
                    $prix = $dernierPrix;
                    $estime = true;
                    $estimees++;
                } else {
                    $sansPrix++;
                    $mouvement['ignore'] = true;
                    $mouvement['prix_retenu'] = null;
                    $mouvement['total'] = null;
                    $mouvement['estime'] = false;
                    $mouvement['stock_apres'] = round($quantiteRestante, 3);
                    $mouvement['cmp_apres'] = $quantiteRestante > 0 ? round($valeurRestante / $quantiteRestante, 4) : null;

                    continue;
                }

                $total = round($quantite * $prix, 2);
                $quantiteRestante += $quantite;
                $valeurRestante += $quantite * $prix;
                $quantiteEntrees += $quantite;
                $valeurEntrees += $quantite * $prix;

                $mouvement['prix_retenu'] = round($prix, 4);
                $mouvement['estime'] = $estime;
                $mouvement['total'] = $total;
            } else {
                if ($quantiteRestante <= 0) {
                    $mouvement['ignore'] = true;
                    $mouvement['prix_retenu'] = null;
                    $mouvement['total'] = null;
                    $mouvement['stock_apres'] = 0.0;
                    $mouvement['cmp_apres'] = null;

                    continue;
                }

                $cmpCourant = $valeurRestante / $quantiteRestante;
                $quantiteSortie = min($quantite, $quantiteRestante);
                $total = round($quantiteSortie * $cmpCourant, 2);

                $quantiteRestante -= $quantiteSortie;
                $valeurRestante -= $quantiteSortie * $cmpCourant;
                $quantiteSorties += $quantiteSortie;
                $valeurSorties += $quantiteSortie * $cmpCourant;

                if ($quantiteRestante <= 0.000001) {
                    $quantiteRestante = 0.0;
                    $valeurRestante = 0.0;
                }

                $mouvement['prix_retenu'] = round($cmpCourant, 4);
                $mouvement['total'] = $total;
                $mouvement['estime'] = false;
            }

            $mouvement['stock_apres'] = round($quantiteRestante, 3);
            $mouvement['cmp_apres'] = $quantiteRestante > 0 ? round($valeurRestante / $quantiteRestante, 4) : null;
        }
        unset($mouvement);

        $cmp = $quantiteRestante > 0 ? round($valeurRestante / $quantiteRestante, 4) : null;

        if ($cmp === null && $dernierPrix !== null) {
            $cmp = round($dernierPrix, 4);
        }

        return [
            'cmp' => $cmp,
            'estimees' => $estimees,
            'sans_prix' => $sansPrix,
            'dernier_prix' => $dernierPrix,
            'quantite_valorisee' => round($quantiteRestante, 3),
            'quantite_restante' => round($quantiteRestante, 3),
            'valeur_restante' => round($valeurRestante, 2),
            'quantite_entrees' => round($quantiteEntrees, 3),
            'valeur_entrees' => round($valeurEntrees, 2),
            'quantite_sorties' => round($quantiteSorties, 3),
            'valeur_sorties' => round($valeurSorties, 2),
            'mouvements' => $mouvements,
        ];
    }

    /**
     * Détail du calcul du CMUP d'un article : mouvements d'entrée et de sortie, prix retenu et CMP après chaque mouvement.
     *
     * @param  array{date?: string|null, entrepot_id?: mixed}  $filtres
     * @return array<string, mixed>
     */
    public function detail(int $articleId, array $filtres = []): array
    {
        $date = $this->dateArret($filtres['date'] ?? null);
        $estDateCourante = $date->toDateString() >= now()->toDateString();

        $article = Article::query()->with('categorie')->find($articleId);

        abort_if(! $article, 404, 'Article introuvable.');

        $conditionnement = app(ConditionnementResolver::class)->forArticle($article);
        $sousConditionnement = $conditionnement['sous_conditionnement'] ?? null;
        $uniteBase = is_array($sousConditionnement)
            && (int) round((float) ($sousConditionnement['multiplicateur'] ?? 1)) === 1
            && filled($sousConditionnement['libelle'] ?? null)
                ? (string) $sousConditionnement['libelle']
                : ($article->unite ?: 'unité');

        $quantiteStock = (float) (($estDateCourante
            ? $this->quantitesCourantes($filtres)
            : $this->quantitesAu($date, $filtres))->get($article->id) ?? 0);

        $entreesBrutes = LigneEntreeStock::query()
            ->join('entrees_stock', 'entrees_stock.id', '=', 'lignes_entree_stock.entree_stock_id')
            ->leftJoin('agences', 'agences.id', '=', 'entrees_stock.entrepot_id')
            ->where('lignes_entree_stock.article_id', $article->id)
            ->where('entrees_stock.statut', 'validee')
            ->whereDate('entrees_stock.date_entree', '<=', $date->toDateString())
            ->orderBy('entrees_stock.date_entree')
            ->orderBy('lignes_entree_stock.id')
            ->get([
                'lignes_entree_stock.id',
                'lignes_entree_stock.quantite',
                'lignes_entree_stock.prix_achat',
                'lignes_entree_stock.unite',
                'lignes_entree_stock.conditionnement',
                'lignes_entree_stock.multiplicateur',
                'entrees_stock.numero',
                'entrees_stock.motif',
                'entrees_stock.date_entree',
                'agences.libelle as agence',
            ])
            ->map(fn (LigneEntreeStock $ligne): array => [
                'id' => $ligne->id,
                'quantite' => (float) $ligne->quantite,
                'prix_achat' => (float) $ligne->prix_achat,
                'unite' => $ligne->unite,
                'conditionnement' => $ligne->conditionnement,
                'multiplicateur' => $ligne->multiplicateur,
                'date' => $ligne->date_entree,
                'numero' => $ligne->numero,
                'motif' => $ligne->motif,
                'agence' => $ligne->agence,
            ])
            ->all();

        $prixReferenceBase = $this->prixReferenceBase($article, $entreesBrutes, $conditionnement);
        $entrees = $this->normaliserEntrees($entreesBrutes, $conditionnement, $uniteBase, $prixReferenceBase);

        $sorties = LigneSortieStock::query()
            ->join('sorties_stock', 'sorties_stock.id', '=', 'lignes_sorties_stock.sortie_stock_id')
            ->leftJoin('agences', 'agences.id', '=', 'sorties_stock.entrepot_id')
            ->where('lignes_sorties_stock.article_id', $article->id)
            ->where('sorties_stock.statut', 'validee')
            ->whereDate('sorties_stock.date_sortie', '<=', $date->toDateString())
            ->orderBy('sorties_stock.date_sortie')
            ->orderBy('lignes_sorties_stock.id')
            ->get([
                'lignes_sorties_stock.id',
                'lignes_sorties_stock.quantite',
                'sorties_stock.numero',
                'sorties_stock.motif',
                'sorties_stock.date_sortie',
                'agences.libelle as agence',
            ])
            ->map(fn (LigneSortieStock $ligne): array => [
                'id' => $ligne->id,
                'quantite' => (float) $ligne->quantite,
                'date' => $ligne->date_sortie,
                'numero' => $ligne->numero,
                'motif' => $ligne->motif,
                'agence' => $ligne->agence,
            ])
            ->all();

        $resolution = $this->resoudreCouts($entrees, $article->prix_achat, $sorties);
        $cmp = $resolution['cmp'];

        $mouvements = [];

        foreach ($resolution['mouvements'] as $mouvement) {
            $source = $mouvement['source'];
            $estEntree = $mouvement['type'] === 'entree';

            $mouvements[] = [
                'id' => $mouvement['id'],
                'type' => $mouvement['type'],
                'date' => $source['date'] ?? null,
                'numero' => $source['numero'] ?? null,
                'motif' => $source['motif'] ?? null,
                'agence' => $source['agence'] ?? null,
                'quantite' => $mouvement['quantite'],
                'unite_saisie' => $estEntree ? ($source['unite'] ?? null) : null,
                'conditionnement' => $estEntree ? ($source['conditionnement'] ?? null) : null,
                'multiplicateur' => $estEntree && ($source['multiplicateur'] ?? null) !== null
                    ? (float) $source['multiplicateur']
                    : null,
                'prix_saisi' => $estEntree && (float) ($source['prix_saisi'] ?? 0) > 0
                    ? round((float) $source['prix_saisi'], 2)
                    : null,
                'diviseur' => $estEntree ? (float) ($source['diviseur'] ?? 1) : 1,
                'prix_retenu' => $mouvement['prix_retenu'] ?? null,
                'estime' => (bool) ($mouvement['estime'] ?? false),
                'valorise' => ! ($mouvement['ignore'] ?? false),
                'total' => $mouvement['total'] ?? null,
                'stock_apres' => $mouvement['stock_apres'] ?? null,
                'cmp_apres' => $mouvement['cmp_apres'] ?? null,
            ];
        }

        return [
            'article' => [
                'id' => $article->id,
                'code' => $article->code,
                'nom' => $article->nom,
                'categorie' => $article->categorie?->libelle,
                'unite' => $uniteBase,
                'conditionnement' => $conditionnement['conditionnement'] ?? null,
                'multiplicateur' => (float) ($conditionnement['multiplicateur'] ?? 1),
                'sous_conditionnement' => $sousConditionnement['libelle'] ?? null,
            ],
            'quantite_stock' => round($quantiteStock, 3),
            'cmp_unitaire' => $cmp,
            'valeur_cmp' => $cmp !== null ? round($quantiteStock * $cmp, 2) : null,
            'mouvements' => $mouvements,
            'totaux' => [
                'quantite_entrees' => $resolution['quantite_entrees'],
                'valeur_entrees' => $resolution['valeur_entrees'],
                'quantite_sorties' => $resolution['quantite_sorties'],
                'valeur_sorties' => $resolution['valeur_sorties'],
                'quantite_restante' => $resolution['quantite_restante'],
                'valeur_restante' => $resolution['valeur_restante'],
                'entrees' => count($entrees),
                'sorties' => count($sorties),
                'estimees' => $resolution['estimees'],
                'sans_prix' => $resolution['sans_prix'],
                'prix_moyen_entrees' => $resolution['quantite_entrees'] > 0
                    ? round($resolution['valeur_entrees'] / $resolution['quantite_entrees'], 2)
                    : null,
                'prix_moyen_sorties' => $resolution['quantite_sorties'] > 0
                    ? round($resolution['valeur_sorties'] / $resolution['quantite_sorties'], 2)
                    : null,
            ],
            'meta' => [
                'date_arret' => $date->toDateString(),
                'entrepot_id' => $filtres['entrepot_id'] ?? null,
                'prix_reference_base' => $prixReferenceBase !== null ? round($prixReferenceBase, 2) : null,
            ],
        ];
    }

    /**
     * Convertit le prix d'une ligne d'entrée en prix par unité de base.
     *
     * @param  array{prix_achat: float, unite: mixed, multiplicateur: mixed}  $entree
     * @param  array{conditionnement?: string, libelle?: string, multiplicateur?: float, sous_conditionnement?: array<string, mixed>|null}  $conditionnement
     */
    public function prixBaseUnitaire(array $entree, array $conditionnement, string $uniteBase, ?float $prixReferenceBase = null): float
    {
        $prix = (float) ($entree['prix_achat'] ?? 0);

        if ($prix <= 0) {
            return 0.0;
        }

        if ((float) ($entree['multiplicateur'] ?? 0) > 0) {
            return $prix;
        }

        $facteur = (float) ($conditionnement['multiplicateur'] ?? 1);
        $unite = $this->normaliserLibelle((string) ($entree['unite'] ?? ''));
        $base = $this->normaliserLibelle($uniteBase);

        if ($facteur <= 1 || $unite === '' || $unite === $base) {
            return $prix;
        }

        $libellesPack = array_filter(array_unique([
            $this->normaliserLibelle((string) ($conditionnement['conditionnement'] ?? '')),
            $this->normaliserLibelle((string) ($conditionnement['libelle'] ?? '')),
            'carton',
            'cartons',
            'palette',
            'palettes',
            'pack',
            'packs',
            'caisse',
            'caisses',
        ]));

        if (! in_array($unite, $libellesPack, true)) {
            return $prix;
        }

        if ($prixReferenceBase === null || $prixReferenceBase <= 0) {
            return $prix;
        }

        $seuil = $prixReferenceBase * sqrt($facteur);

        if ($prix <= $seuil) {
            return $prix;
        }

        return round($prix / $facteur, 4);
    }

    /**
     * Coût unitaire de référence pour décider si un ancien prix est un prix pack ou un prix base.
     * Priorité au coût standard, puis à la dernière ligne d'entrée déjà exprimée en unité de base,
     * puis au prix de vente détaillant ramené à l'unité de base.
     *
     * @param  array<int, array<string, mixed>>  $entrees
     * @param  array{multiplicateur?: float}  $conditionnement
     */
    private function prixReferenceBase(Article $article, array $entrees, array $conditionnement = []): ?float
    {
        if (is_numeric($article->prix_standard) && (float) $article->prix_standard > 0) {
            return (float) $article->prix_standard;
        }

        $reference = null;

        foreach ($entrees as $entree) {
            if ((float) ($entree['multiplicateur'] ?? 0) > 0 && (float) ($entree['prix_achat'] ?? 0) > 0) {
                $reference = (float) $entree['prix_achat'];
            }
        }

        if ($reference !== null) {
            return $reference;
        }

        $facteur = (float) ($conditionnement['multiplicateur'] ?? 1);

        foreach ([$article->prix_detailant, $article->prix_grossiste, $article->prix_passager] as $prixVente) {
            if (is_numeric($prixVente) && (float) $prixVente > 0) {
                return $facteur > 1 ? round((float) $prixVente / $facteur, 4) : (float) $prixVente;
            }
        }

        return null;
    }

    private function normaliserLibelle(string $libelle): string
    {
        return mb_strtolower(trim($libelle));
    }

    /**
     * @param  array<int, array<string, mixed>>  $entrees
     * @param  array{conditionnement?: string, libelle?: string, multiplicateur?: float, sous_conditionnement?: array<string, mixed>|null}  $conditionnement
     * @return array<int, array<string, mixed>>
     */
    private function normaliserEntrees(array $entrees, array $conditionnement, string $uniteBase, ?float $prixReferenceBase = null): array
    {
        return array_values(array_map(function (array $entree) use ($conditionnement, $uniteBase, $prixReferenceBase): array {
            $prixSaisi = (float) ($entree['prix_achat'] ?? 0);
            $prixBase = $this->prixBaseUnitaire($entree, $conditionnement, $uniteBase, $prixReferenceBase);

            $entree['prix_saisi'] = $prixSaisi;
            $entree['prix_achat'] = $prixBase;
            $entree['diviseur'] = $prixSaisi > 0 && $prixBase > 0 && abs($prixSaisi - $prixBase) > 0.009
                ? round($prixSaisi / $prixBase, 2)
                : 1;

            return $entree;
        }, $entrees));
    }

    /**
     * @param  array{entrepot_id?: mixed}  $filtres
     * @return Collection<int|string, float>
     */
    private function quantitesCourantes(array $filtres): Collection
    {
        return StockParEntrepot::query()
            ->when($filtres['entrepot_id'] ?? null, fn ($query, $entrepot) => $query->where('entrepot_id', $entrepot))
            ->selectRaw('article_id, SUM(stock_actuel) as quantite')
            ->groupBy('article_id')
            ->pluck('quantite', 'article_id')
            ->map(fn (mixed $quantite): float => (float) $quantite);
    }

    /**
     * @param  array{entrepot_id?: mixed}  $filtres
     * @return Collection<int|string, float>
     */
    private function quantitesAu(Carbon $date, array $filtres): Collection
    {
        $sorties = LigneSortieStock::query()
            ->join('sorties_stock', 'sorties_stock.id', '=', 'lignes_sorties_stock.sortie_stock_id')
            ->where('sorties_stock.statut', 'validee')
            ->whereDate('sorties_stock.date_sortie', '<=', $date->toDateString())
            ->whereNotNull('lignes_sorties_stock.article_id')
            ->when($filtres['entrepot_id'] ?? null, fn ($query, $entrepot) => $query->where('sorties_stock.entrepot_id', $entrepot))
            ->selectRaw('lignes_sorties_stock.article_id, SUM(lignes_sorties_stock.quantite) as quantite')
            ->groupBy('lignes_sorties_stock.article_id')
            ->pluck('quantite', 'article_id')
            ->map(fn (mixed $quantite): float => (float) $quantite);

        return $this->quantitesEntrees($date, $filtres)
            ->map(function (float $quantite, int|string $articleId) use ($sorties): float {
                return max(0, round($quantite - (float) ($sorties[$articleId] ?? 0), 3));
            });
    }

    /**
     * @param  array{entrepot_id?: mixed}  $filtres
     * @return Collection<int|string, float>
     */
    private function quantitesEntrees(Carbon $date, array $filtres): Collection
    {
        return LigneEntreeStock::query()
            ->join('entrees_stock', 'entrees_stock.id', '=', 'lignes_entree_stock.entree_stock_id')
            ->where('entrees_stock.statut', 'validee')
            ->whereDate('entrees_stock.date_entree', '<=', $date->toDateString())
            ->when($filtres['entrepot_id'] ?? null, fn ($query, $entrepot) => $query->where('entrees_stock.entrepot_id', $entrepot))
            ->selectRaw('lignes_entree_stock.article_id, SUM(lignes_entree_stock.quantite) as quantite')
            ->groupBy('lignes_entree_stock.article_id')
            ->pluck('quantite', 'article_id')
            ->map(fn (mixed $quantite): float => (float) $quantite);
    }

    /**
     * @param  array{entrepot_id?: mixed, article_id?: mixed}  $filtres
     * @return Collection<int|string, Collection<int, array{id: mixed, quantite: float, prix_achat: float, unite: string|null, multiplicateur: float|null, date: mixed}>>
     */
    private function entreesValorisees(Carbon $date, array $filtres): Collection
    {
        return LigneEntreeStock::query()
            ->join('entrees_stock', 'entrees_stock.id', '=', 'lignes_entree_stock.entree_stock_id')
            ->where('entrees_stock.statut', 'validee')
            ->whereDate('entrees_stock.date_entree', '<=', $date->toDateString())
            ->when($filtres['entrepot_id'] ?? null, fn ($query, $entrepot) => $query->where('entrees_stock.entrepot_id', $entrepot))
            ->when($filtres['article_id'] ?? null, fn ($query, $article) => $query->where('lignes_entree_stock.article_id', $article))
            ->orderBy('entrees_stock.date_entree')
            ->orderBy('lignes_entree_stock.id')
            ->get([
                'lignes_entree_stock.id',
                'lignes_entree_stock.article_id',
                'lignes_entree_stock.quantite',
                'lignes_entree_stock.prix_achat',
                'lignes_entree_stock.unite',
                'lignes_entree_stock.multiplicateur',
                'entrees_stock.date_entree',
            ])
            ->groupBy('article_id')
            ->map(fn (Collection $entrees): Collection => $entrees->map(fn (LigneEntreeStock $ligne): array => [
                'id' => $ligne->id,
                'quantite' => (float) $ligne->quantite,
                'prix_achat' => (float) $ligne->prix_achat,
                'unite' => $ligne->unite,
                'multiplicateur' => $ligne->multiplicateur,
                'date' => $ligne->date_entree,
            ])->values());
    }

    /**
     * @param  array{article_id?: mixed}  $filtres
     * @return Collection<int|string, Collection<int, array{id: mixed, quantite: float, date: mixed, numero: string|null, motif: string|null, agence: string|null}>>
     */
    private function sortiesValorisees(Carbon $date, array $filtres): Collection
    {
        return LigneSortieStock::query()
            ->join('sorties_stock', 'sorties_stock.id', '=', 'lignes_sorties_stock.sortie_stock_id')
            ->leftJoin('agences', 'agences.id', '=', 'sorties_stock.entrepot_id')
            ->where('sorties_stock.statut', 'validee')
            ->whereDate('sorties_stock.date_sortie', '<=', $date->toDateString())
            ->whereNotNull('lignes_sorties_stock.article_id')
            ->when($filtres['article_id'] ?? null, fn ($query, $article) => $query->where('lignes_sorties_stock.article_id', $article))
            ->orderBy('sorties_stock.date_sortie')
            ->orderBy('lignes_sorties_stock.id')
            ->get([
                'lignes_sorties_stock.id',
                'lignes_sorties_stock.article_id',
                'lignes_sorties_stock.quantite',
                'sorties_stock.numero',
                'sorties_stock.motif',
                'sorties_stock.date_sortie',
                'agences.libelle as agence',
            ])
            ->groupBy('article_id')
            ->map(fn (Collection $sorties): Collection => $sorties->map(fn (LigneSortieStock $ligne): array => [
                'id' => $ligne->id,
                'quantite' => (float) $ligne->quantite,
                'date' => $ligne->date_sortie,
                'numero' => $ligne->numero,
                'motif' => $ligne->motif,
                'agence' => $ligne->agence,
            ])->values());
    }

    private function dateArret(mixed $date): Carbon
    {
        if (is_string($date) && $date !== '') {
            try {
                return Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
            } catch (\Throwable) {
                // Repli sur la date du jour en cas de valeur invalide.
            }
        }

        return now()->startOfDay();
    }

    private function valeurDate(mixed $date): string
    {
        if ($date instanceof \DateTimeInterface) {
            return $date->format('Y-m-d H:i:s');
        }

        return (string) $date;
    }
}
