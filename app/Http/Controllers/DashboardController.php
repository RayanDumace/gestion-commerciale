<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\Client;
use App\Models\Commercial;
use App\Models\CompteBancaire;
use App\Models\EntreeStock;
use App\Models\Facture;
use App\Models\MouvementCaisse;
use App\Models\Paiement;
use App\Services\UuidForeignKeyResolver;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    /**
     * Récupère toutes les données du dashboard
     */
    public function index(Request $request): JsonResponse
    {
        $periode = $request->get('periode', 'mois'); // jour, semaine, mois, annee

        return response()->json([
            'vue_ensemble' => $this->getVueEnsemble($periode),
            'evolution_ventes' => $this->getEvolutionVentes($periode),
            'top_clients' => $this->getTopClients($periode),
            'alertes_urgentes' => $this->getAlertesUrgentes(),
            'activites_recentes' => $this->getActivitesRecentes(),
        ]);
    }

    /**
     * Vue d'ensemble - Statistiques principales
     */
    private function getVueEnsemble(string $periode): array
    {
        $dates = $this->getDatesForPeriode($periode);
        $datesComparaison = $this->getDatesComparaison($periode);

        // Chiffre d'affaires - Exclure les agences en construction
        $caQuery = Facture::query()
            ->whereBetween('date_facture', [$dates['debut'], $dates['fin']])
            ->where('statut', 'validee');
        $this->applyAgencyFilter($caQuery, 'factures');
        $ca = (float) $caQuery->sum('total_ttc');

        $caComparaisonQuery = Facture::query()
            ->whereBetween('date_facture', [$datesComparaison['debut'], $datesComparaison['fin']])
            ->where('statut', 'validee');
        $this->applyAgencyFilter($caComparaisonQuery, 'factures');
        $caComparaison = (float) $caComparaisonQuery->sum('total_ttc');

        $evolutionCA = $caComparaison > 0 ? (($ca - $caComparaison) / $caComparaison) * 100 : 0;

        // Factures du jour - Exclure les agences en construction
        $facturesDuJourQuery = Facture::query()
            ->whereDate('date_facture', Carbon::today())
            ->where('statut', 'validee');
        $this->applyAgencyFilter($facturesDuJourQuery, 'factures');
        $facturesDuJour = $facturesDuJourQuery->count();

        $montantFacturesDuJourQuery = Facture::query()
            ->whereDate('date_facture', Carbon::today())
            ->where('statut', 'validee');
        $this->applyAgencyFilter($montantFacturesDuJourQuery, 'factures');
        $montantFacturesDuJour = (float) $montantFacturesDuJourQuery->sum('total_ttc');

        // Stock critique
        $articlesEnRupture = Article::query()
            ->where(function (EloquentBuilder $query): void {
                $query->where('stock_actuel', '<=', 0)
                    ->orWhereColumn('stock_actuel', '<=', 'stock_min');
            })
            ->count();

        $articlesRupture = Article::query()->where('stock_actuel', '<=', 0)->count();

        // Trésorerie - Exclure les mouvements des agences en construction
        $tresorerieCaisseQuery = MouvementCaisse::query()->where('mouvements_caisse.statut', 'valide');
        $this->joinReference($tresorerieCaisseQuery, 'mouvements_caisse', 'caisse', 'caisses');
        $this->applyAgencyFilter($tresorerieCaisseQuery, 'caisses');
        $tresorerieCaisse = (float) ($tresorerieCaisseQuery
            ->selectRaw('SUM(CASE WHEN mouvements_caisse.type_mouvement = "entree" THEN mouvements_caisse.montant ELSE -mouvements_caisse.montant END) as solde')
            ->value('solde') ?? 0);

        $tresorerieBanque = (float) (CompteBancaire::query()
            ->where('statut', 'actif')
            ->sum($this->bankBalanceColumn()) ?? 0);

        $tresorerieTotal = $tresorerieCaisse + $tresorerieBanque;

        // Évolution trésorerie
        $tresorerieHier = $this->getTresorerieADate(Carbon::yesterday());
        $evolutionTresorerie = $tresorerieHier > 0
            ? (($tresorerieTotal - $tresorerieHier) / $tresorerieHier) * 100
            : 0;

        return [
            'chiffre_affaires' => [
                'montant' => $ca,
                'evolution' => round($evolutionCA, 1),
                'periode' => $periode,
            ],
            'factures_du_jour' => [
                'nombre' => $facturesDuJour,
                'montant' => $montantFacturesDuJour,
            ],
            'stock_critique' => [
                'nombre' => $articlesEnRupture,
                'articles_en_rupture' => $articlesRupture,
            ],
            'tresorerie' => [
                'montant' => $tresorerieTotal,
                'evolution' => round($evolutionTresorerie, 1),
                'detail' => [
                    'caisse' => $tresorerieCaisse,
                    'banque' => $tresorerieBanque,
                ],
            ],
        ];
    }

    /**
     * Évolution des ventes sur la période
     */
    private function getEvolutionVentes(string $periode): array
    {
        $dates = $this->getDatesForPeriode($periode);
        $dateFormat = $this->getDateFormatForPeriode($periode);

        $ventesQuery = Facture::query()
            ->whereBetween('date_facture', [$dates['debut'], $dates['fin']])
            ->where('statut', 'validee');
        $this->applyAgencyFilter($ventesQuery, 'factures');

        $ventes = $ventesQuery
            ->selectRaw('DATE(date_facture) as date, SUM(total_ttc) as montant, COUNT(*) as nombre')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Remplir les jours manquants avec des zéros
        $data = [];
        $current = Carbon::parse($dates['debut']);
        $end = Carbon::parse($dates['fin']);

        while ($current <= $end) {
            $dateKey = $current->format('Y-m-d');
            $vente = $ventes->firstWhere('date', $dateKey);

            $data[] = [
                'date' => $current->format($dateFormat),
                'date_complete' => $dateKey,
                'montant' => $vente ? (float) $vente->montant : 0,
                'nombre' => $vente ? $vente->nombre : 0,
            ];

            $current->addDay();
        }

        return $data;
    }

    /**
     * Top 5 clients du mois
     */
    private function getTopClients(string $periode): Collection
    {
        $dates = $this->getDatesForPeriode($periode);
        $datesComparaison = $this->getDatesComparaison($periode);

        $clientForeignKey = $this->referenceColumn('factures', 'client', 'clients');

        if ($clientForeignKey === null) {
            return collect();
        }
        $clientsKey = $this->referenceKeyColumn('factures', $clientForeignKey, 'clients');

        $topClientsQuery = Client::query()
            ->select('clients.*')
            ->selectRaw('COUNT(factures.id) as nombre_factures')
            ->selectRaw('SUM(factures.total_ttc) as total_ca')
            ->leftJoin('factures', 'clients.'.$clientsKey, '=', 'factures.'.$clientForeignKey)
            ->whereBetween('factures.date_facture', [$dates['debut'], $dates['fin']])
            ->where('factures.statut', 'validee');
        $this->applyAgencyFilter($topClientsQuery, 'factures');

        $topClients = $topClientsQuery
            ->groupBy('clients.'.$clientsKey)
            ->orderByDesc('total_ca')
            ->limit(5)
            ->get();

        // Calculer l'évolution pour chaque client
        foreach ($topClients as $client) {
            $caComparaisonQuery = Facture::query()
                ->where($clientForeignKey, UuidForeignKeyResolver::routeIdentifier($client))
                ->whereBetween('date_facture', [$datesComparaison['debut'], $datesComparaison['fin']])
                ->where('statut', 'validee');
            $this->applyAgencyFilter($caComparaisonQuery, 'factures');
            $caComparaison = (float) $caComparaisonQuery->sum('total_ttc');

            $client->evolution = $caComparaison > 0
                ? round(((float) $client->total_ca - $caComparaison) / $caComparaison * 100, 1)
                : ($client->total_ca > 0 ? 100 : 0);
        }

        return $topClients;
    }

    /**
     * Alertes urgentes
     */
    private function getAlertesUrgentes(): array
    {
        $alertes = [];

        // Articles en rupture de stock
        $articlesRupture = Article::query()
            ->where('stock_actuel', '<=', 0)
            ->orderBy('updated_at', 'desc')
            ->limit(3)
            ->get();

        foreach ($articlesRupture as $article) {
            $alertes[] = [
                'type' => 'stock_rupture',
                'priorite' => 'haute',
                'titre' => 'Stock en rupture',
                'message' => "Article \"{$article->nom}\" en rupture de stock",
                'date' => $article->updated_at ?? $article->created_at ?? now(),
                'data' => array_merge($this->identifierPayload('article', $article), [
                    'article_nom' => $article->nom,
                ]),
            ];
        }

        // Factures à échéance proche (2 jours) - Exclure les agences en construction
        $facturesEcheanceQuery = Facture::query()
            ->where('statut', 'validee')
            ->whereNotNull('date_echeance')
            ->whereBetween('date_echeance', [Carbon::now(), Carbon::now()->addDays(2)]);
        $this->applyAgencyFilter($facturesEcheanceQuery, 'factures');

        $facturesEcheance = $facturesEcheanceQuery
            ->with(['paiements', 'avoirsValides'])
            ->orderBy('date_echeance')
            ->limit(5)
            ->get();

        foreach ($facturesEcheance as $facture) {
            $joursRestants = Carbon::now()->diffInDays($facture->date_echeance, false);
            $alertes[] = [
                'type' => 'echeance_paiement',
                'priorite' => $joursRestants <= 0 ? 'haute' : 'moyenne',
                'titre' => 'Échéance de paiement',
                'message' => "Facture {$facture->code_facture} à échéance dans {$joursRestants} jour(s)",
                'date' => $facture->date_echeance,
                'data' => array_merge($this->identifierPayload('facture', $facture), [
                    'facture_code' => $facture->code_facture,
                    'montant' => $facture->reste_a_payer,
                    'jours_restants' => $joursRestants,
                ]),
            ];
        }

        // Créances dépassant un seuil (ex: 5 000 000 FCFA)
        $seuilCreance = 5000000;
        $clientForeignKey = $this->referenceColumn('factures', 'client', 'clients');

        if ($clientForeignKey !== null) {
            $clientsKey = $this->referenceKeyColumn('factures', $clientForeignKey, 'clients');
            $clientsCreancesQuery = Client::query()
                ->select('clients.*')
                ->selectRaw('SUM(factures.total_ttc - factures.acompte) as total_creances')
                ->join('factures', 'clients.'.$clientsKey, '=', 'factures.'.$clientForeignKey)
                ->where('factures.statut', 'validee')
                ->whereRaw('factures.total_ttc > factures.acompte')
                ->groupBy('clients.'.$clientsKey)
                ->havingRaw('total_creances > ?', [$seuilCreance])
                ->orderByDesc('total_creances')
                ->limit(3);
            $this->applyAgencyFilter($clientsCreancesQuery, 'factures');

            foreach ($clientsCreancesQuery->get() as $client) {
                $alertes[] = [
                    'type' => 'seuil_depasse',
                    'priorite' => 'haute',
                    'titre' => 'Seuil de créance dépassé',
                    'message' => "Montant des créances de {$client->nom} dépasse le seuil autorisé",
                    'date' => Carbon::now(),
                    'data' => array_merge($this->identifierPayload('client', $client), [
                        'client_nom' => $client->nom,
                        'montant_creances' => $client->total_creances,
                    ]),
                ];
            }
        }

        // Trier par priorité et date
        usort($alertes, function (array $a, array $b): int {
            $priorite = ['haute' => 0, 'moyenne' => 1, 'basse' => 2];
            if ($priorite[$a['priorite']] !== $priorite[$b['priorite']]) {
                return $priorite[$a['priorite']] - $priorite[$b['priorite']];
            }

            return $this->timestampForSort($b['date'] ?? null) - $this->timestampForSort($a['date'] ?? null);
        });

        return array_slice($alertes, 0, 10);
    }

    /**
     * Activités récentes
     */
    private function getActivitesRecentes(): array
    {
        $activites = [];

        // Factures créées récemment
        $facturesRecentes = Facture::query()->orderBy('created_at', 'desc')->limit(5)->get();

        foreach ($facturesRecentes as $facture) {
            $clientNom = $facture->client ? $facture->client->nom : ($facture->client_detail['nom'] ?? 'Client inconnu');
            $activites[] = [
                'type' => 'facture_creee',
                'icon' => '📄',
                'titre' => 'Nouvelle facture créée',
                'description' => "Facture {$facture->code_facture} pour {$clientNom}",
                'date' => $facture->created_at,
                'data' => array_merge($this->identifierPayload('facture', $facture), [
                    'facture_code' => $facture->code_facture,
                ]),
            ];
        }

        // Paiements reçus récemment
        $factureForeignKey = $this->referenceColumn('paiements', 'facture', 'factures');

        if ($factureForeignKey !== null) {
            $facturesKey = $this->referenceKeyColumn('paiements', $factureForeignKey, 'factures');
            $paiementsRecents = Paiement::query()
                ->join('factures', 'paiements.'.$factureForeignKey, '=', 'factures.'.$facturesKey)
                ->select(
                    'paiements.*',
                    'factures.code_facture as facture_code',
                    'factures.'.$facturesKey.' as facture_identifier',
                )
                ->orderBy('paiements.created_at', 'desc')
                ->limit(5)
                ->get();

            foreach ($paiementsRecents as $paiement) {
                $activites[] = [
                    'type' => 'paiement_recu',
                    'icon' => '💰',
                    'titre' => 'Paiement reçu',
                    'description' => 'Paiement de '.number_format((float) $paiement->montant, 0, ',', ' ')." FCFA pour facture {$paiement->facture_code}",
                    'date' => $paiement->created_at,
                    'data' => [
                        'paiement_id' => $paiement->getKey(),
                        'facture_id' => $facturesKey === 'id' ? $paiement->facture_identifier : null,
                        'facture_uuid' => $facturesKey === 'uuid' ? $paiement->facture_identifier : null,
                        'montant' => $paiement->montant,
                    ],
                ];
            }
        }

        // Entrées de stock récentes
        $entreesStock = EntreeStock::query()->orderBy('date_entree', 'desc')->limit(5)->get();

        foreach ($entreesStock as $entree) {
            $lignesCount = $entree->lignes()->count();
            $quantiteTotal = $entree->lignes()->sum('quantite');

            $activites[] = [
                'type' => 'stock_mis_a_jour',
                'icon' => '📦',
                'titre' => 'Stock mis à jour',
                'description' => "Entrée de {$quantiteTotal} unités ({$lignesCount} article(s))",
                'date' => $entree->date_entree,
                'data' => [
                    'entree_id' => $entree->getKey(),
                ],
            ];
        }

        // Trier par date
        usort($activites, function (array $a, array $b): int {
            return $this->timestampForSort($b['date'] ?? null) - $this->timestampForSort($a['date'] ?? null);
        });

        return array_slice($activites, 0, 10);
    }

    /**
     * Indicateurs détaillés
     */
    public function indicateursDetailles(Request $request): JsonResponse
    {
        $periode = $request->get('periode', 'mois');

        $dates = $this->getDatesForPeriode($periode);
        $datesComparaison = $this->getDatesComparaison($periode);

        $caQuery = Facture::query()
            ->whereBetween('date_facture', [$dates['debut'], $dates['fin']])
            ->where('statut', 'validee');
        $this->applyAgencyFilter($caQuery, 'factures');
        $ca = (float) $caQuery->sum('total_ttc');

        $caComparaisonQuery = Facture::query()
            ->whereBetween('date_facture', [$datesComparaison['debut'], $datesComparaison['fin']])
            ->where('statut', 'validee');
        $this->applyAgencyFilter($caComparaisonQuery, 'factures');
        $caComparaison = (float) $caComparaisonQuery->sum('total_ttc');

        $nombreFacturesQuery = Facture::query()
            ->whereBetween('date_facture', [$dates['debut'], $dates['fin']])
            ->where('statut', 'validee');
        $this->applyAgencyFilter($nombreFacturesQuery, 'factures');
        $nombreFactures = $nombreFacturesQuery->count();

        $nombreFacturesComparaisonQuery = Facture::query()
            ->whereBetween('date_facture', [$datesComparaison['debut'], $datesComparaison['fin']])
            ->where('statut', 'validee');
        $this->applyAgencyFilter($nombreFacturesComparaisonQuery, 'factures');
        $nombreFacturesComparaison = $nombreFacturesComparaisonQuery->count();

        $panierMoyen = $nombreFactures > 0 ? $ca / $nombreFactures : 0;
        $panierMoyenComparaison = $nombreFacturesComparaison > 0 ? $caComparaison / $nombreFacturesComparaison : 0;

        // Marge brute (estimation à 30% du CA)
        $margeBrute = $ca * 0.30;
        $margeBruteComparaison = $caComparaison * 0.30;

        // KPIs Financiers
        $tresorerie = $this->getTresorerieADate(Carbon::now());
        $tresorerieComparaison = $this->getTresorerieADate($datesComparaison['fin']);

        // Créances clients
        $creancesQuery = Facture::query()
            ->where('statut', 'validee')
            ->whereRaw('total_ttc > acompte');
        $this->applyAgencyFilter($creancesQuery, 'factures');
        $creances = (float) ($creancesQuery->sum(DB::raw('total_ttc - acompte')) ?? 0);

        // Délai moyen de paiement (expression adaptée au pilote SQL)
        $paiementsAvecDelai = $this->getDelaiMoyenPaiement($dates);

        // Rentabilité (marge / CA)
        $rentabilite = $ca > 0 ? ($margeBrute / $ca) * 100 : 0;
        $rentabiliteComparaison = $caComparaison > 0 ? ($margeBruteComparaison / $caComparaison) * 100 : 0;

        // KPIs Opérationnels
        $valeurStock = (float) (Article::query()
            ->selectRaw('SUM(stock_actuel * prix_achat) as valeur')
            ->value('valeur') ?? 0);
        $rotationStock = $valeurStock > 0 ? ($ca / $valeurStock) : 0;

        // Performance par catégorie
        $categories = $this->getPerformanceCategories($dates);

        // Performance par commercial
        $commerciaux = $this->getPerformanceCommerciaux($dates);

        return response()->json([
            'kpis' => [
                'commercial' => [
                    'ca' => $ca,
                    'evolutionCA' => $caComparaison > 0 ? round((($ca - $caComparaison) / $caComparaison) * 100, 1) : 0,
                    'nombreFactures' => $nombreFactures,
                    'evolutionFactures' => $nombreFacturesComparaison > 0 ? round((($nombreFactures - $nombreFacturesComparaison) / $nombreFacturesComparaison) * 100, 1) : 0,
                    'panierMoyen' => $panierMoyen,
                    'evolutionPanier' => $panierMoyenComparaison > 0 ? round((($panierMoyen - $panierMoyenComparaison) / $panierMoyenComparaison) * 100, 1) : 0,
                    'margeBrute' => $margeBrute,
                    'evolutionMarge' => $margeBruteComparaison > 0 ? round((($margeBrute - $margeBruteComparaison) / $margeBruteComparaison) * 100, 1) : 0,
                ],
                'financier' => [
                    'tresorerie' => $tresorerie,
                    'evolutionTresorerie' => $tresorerieComparaison > 0 ? round((($tresorerie - $tresorerieComparaison) / $tresorerieComparaison) * 100, 1) : 0,
                    'creances' => $creances,
                    'evolutionCreances' => 0, // À calculer si nécessaire
                    'delaiPaiement' => round($paiementsAvecDelai, 0),
                    'evolutionDelai' => 0, // À calculer si nécessaire
                    'rentabilite' => round($rentabilite, 1),
                    'evolutionRentabilite' => round($rentabilite - $rentabiliteComparaison, 1),
                ],
                'operationnel' => [
                    'rotationStock' => round($rotationStock, 1),
                    'evolutionRotation' => 0,
                    'productivite' => 85, // Donnée à calculer selon vos métriques
                    'evolutionProductivite' => 0,
                    'tauxService' => 92, // Donnée à calculer selon vos métriques
                    'evolutionTauxService' => 0,
                    'delaiLivraison' => 2.5, // Donnée à calculer selon vos métriques
                    'evolutionDelaiLivraison' => 0,
                ],
            ],
            'evolutionCategories' => $categories,
            'performanceCommerciaux' => $commerciaux,
        ]);
    }

    private function getPerformanceCategories(array $dates): array
    {
        $categorieForeignKey = $this->referenceColumn('articles', 'categorie', 'categorie_articles');
        $articleForeignKey = $this->referenceColumn('ligne_factures', 'article', 'articles');
        $factureForeignKey = $this->referenceColumn('ligne_factures', 'facture', 'factures');

        if ($categorieForeignKey === null || $articleForeignKey === null || $factureForeignKey === null) {
            return [];
        }

        $facturesKey = $this->referenceKeyColumn('ligne_factures', $factureForeignKey, 'factures');
        $articlesKey = $this->referenceKeyColumn('ligne_factures', $articleForeignKey, 'articles');

        $query = Article::query()
            ->join('ligne_factures', 'articles.'.$articlesKey, '=', 'ligne_factures.'.$articleForeignKey)
            ->join('factures', 'ligne_factures.'.$factureForeignKey, '=', 'factures.'.$facturesKey)
            ->whereBetween('factures.date_facture', [$dates['debut'], $dates['fin']])
            ->where('factures.statut', 'validee')
            ->select($categorieForeignKey)
            ->selectRaw('COUNT(DISTINCT factures.id) as ventes, SUM(ligne_factures.total_ligne_ttc) as montant')
            ->groupBy($categorieForeignKey);

        $categories = $query->get()->map(function ($item) use ($categorieForeignKey): array {
            $categorieKey = $item->getAttribute($categorieForeignKey);
            $categorie = $categorieKey !== null
                ? UuidForeignKeyResolver::findModel(CategorieArticle::class, $categorieKey)
                : null;

            return [
                'id' => $this->referenceKeyValue('categorie_articles', $categorieForeignKey, $categorieKey),
                'nom' => $categorie->libelle ?? $categorie->nom ?? 'Sans catégorie',
                'ventes' => $item->ventes,
                'montant' => $item->montant,
                'evolution' => 0, // À calculer avec période précédente
                'couleur' => $this->getRandomColor(),
            ];
        });

        return $categories->all();
    }

    private function getPerformanceCommerciaux(array $dates): array
    {
        $commercialForeignKey = $this->referenceColumn('factures', 'commercial', 'commerciaux');
        $clientForeignKey = $this->referenceColumn('factures', 'client', 'clients');

        if ($commercialForeignKey === null) {
            return [];
        }

        $countClientColumn = $clientForeignKey ?? 'id';

        $query = Facture::query()
            ->whereBetween('date_facture', [$dates['debut'], $dates['fin']])
            ->where('statut', 'validee')
            ->whereNotNull($commercialForeignKey)
            ->selectRaw(
                $commercialForeignKey.' as commercial_key, '
                .'COUNT(DISTINCT '.$countClientColumn.') as clients, '
                .'SUM(total_ttc) as ca',
            )
            ->groupBy($commercialForeignKey);
        $this->applyAgencyFilter($query, 'factures');

        return $query->get()->map(function ($item) use ($commercialForeignKey): array {
            $commercial = UuidForeignKeyResolver::findModel(Commercial::class, $item->commercial_key);
            $nom = $commercial ? ($commercial->nom_complet ?: $commercial->nom ?: 'Commercial') : 'Commercial #'.$item->commercial_key;

            return [
                'id' => $this->referenceKeyValue('commerciaux', $commercialForeignKey, $item->commercial_key),
                'nom' => $nom,
                'initiale' => $this->getInitiales($nom),
                'clients' => $item->clients,
                'ca' => $item->ca,
                'evolution' => 0, // À calculer avec période précédente
            ];
        })->all();
    }

    private function getDelaiMoyenPaiement(array $dates): float
    {
        $factureForeignKey = $this->referenceColumn('paiements', 'facture', 'factures');

        if ($factureForeignKey === null) {
            return 0.0;
        }
        $facturesKey = $this->referenceKeyColumn('paiements', $factureForeignKey, 'factures');

        $delai = Paiement::query()
            ->join('factures', 'paiements.'.$factureForeignKey, '=', 'factures.'.$facturesKey)
            ->whereBetween('paiements.created_at', [$dates['debut'], $dates['fin']])
            ->selectRaw('AVG('.$this->paymentDelayExpression().') as delai_moyen')
            ->value('delai_moyen');

        return (float) ($delai ?? 0);
    }

    private function paymentDelayExpression(): string
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            return 'TIMESTAMPDIFF(DAY, factures.date_facture, paiements.created_at)';
        }

        return '(julianday(paiements.created_at) - julianday(factures.date_facture))';
    }

    private function getRandomColor(): string
    {
        $colors = ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#EC4899'];

        return $colors[array_rand($colors)];
    }

    private function getInitiales(string $nom): string
    {
        $parts = explode(' ', $nom);
        if (count($parts) >= 2) {
            return strtoupper(substr($parts[0], 0, 1).substr($parts[1], 0, 1));
        }

        return strtoupper(substr($nom, 0, 2));
    }

    /**
     * Statistiques détaillées pour les graphiques
     */
    public function statistiques(Request $request): JsonResponse
    {
        $type = $request->get('type', 'ventes'); // ventes, clients, stock, tresorerie
        $periode = $request->get('periode', 'mois');

        switch ($type) {
            case 'ventes':
                return response()->json($this->getStatistiquesVentes($periode));
            case 'clients':
                return response()->json($this->getStatistiquesClients($periode));
            case 'stock':
                return response()->json($this->getStatistiquesStock());
            case 'tresorerie':
                return response()->json($this->getStatistiquesTresorerie($periode));
            default:
                return response()->json(['error' => 'Type invalide'], 400);
        }
    }

    /**
     * Alertes critiques complètes
     */
    public function alertesCritiques(): JsonResponse
    {
        $alertes = [];
        $user = auth()->user();
        $userName = $user ? $user->name : 'Système';

        // 1. Articles en rupture de stock (CRITIQUES)
        $articlesRupture = Article::query()
            ->where('stock_actuel', '<=', 0)
            ->orderBy('updated_at', 'desc')
            ->get();

        foreach ($articlesRupture as $article) {
            $alertes[] = [
                'id' => 'stock_rupture_'.UuidForeignKeyResolver::routeIdentifier($article),
                'titre' => 'Stock en rupture critique',
                'description' => "Article \"{$article->nom}\" en rupture de stock. Seuil minimum dépassé.",
                'priorite' => 'critique',
                'categorie' => 'stock',
                'statut' => 'active',
                'responsable' => $userName,
                'date_creation' => $article->updated_at ? $article->updated_at->format('Y-m-d H:i') : now()->format('Y-m-d H:i'),
                'date_echeance' => now()->addDay()->format('Y-m-d H:i'),
                'actions_requises' => "Commander {$article->stock_min} unités auprès du fournisseur",
                'data' => array_merge($this->identifierPayload('article', $article), [
                    'stock_actuel' => $article->stock_actuel,
                    'stock_min' => $article->stock_min,
                ]),
            ];
        }

        // 2. Articles en alerte de stock (IMPORTANTES)
        $articlesAlerte = Article::query()
            ->whereRaw('stock_actuel <= stock_min AND stock_actuel > 0')
            ->orderBy('stock_actuel')
            ->get();

        foreach ($articlesAlerte as $article) {
            $alertes[] = [
                'id' => 'stock_alerte_'.UuidForeignKeyResolver::routeIdentifier($article),
                'titre' => 'Stock faible',
                'description' => "Article \"{$article->nom}\" sous le seuil minimum. Stock actuel: {$article->stock_actuel}.",
                'priorite' => 'importante',
                'categorie' => 'stock',
                'statut' => 'active',
                'responsable' => $userName,
                'date_creation' => $article->updated_at ? $article->updated_at->format('Y-m-d H:i') : now()->format('Y-m-d H:i'),
                'date_echeance' => now()->addDays(3)->format('Y-m-d H:i'),
                'actions_requises' => 'Prévoir un réapprovisionnement',
                'data' => array_merge($this->identifierPayload('article', $article), [
                    'stock_actuel' => $article->stock_actuel,
                    'stock_min' => $article->stock_min,
                ]),
            ];
        }

        // 3. Factures en retard de paiement (CRITIQUES). Reste à payer = total TTC − acompte − paiements − avoirs validés.
        $facturesRetardQuery = Facture::query()
            ->where('statut', 'validee')
            ->whereNotNull('date_echeance')
            ->where('date_echeance', '<', Carbon::now())
            ->whereRaw('total_ttc > acompte')
            ->with(['client', 'paiements', 'avoirsValides'])
            ->orderBy('date_echeance');
        $this->applyAgencyFilter($facturesRetardQuery, 'factures');

        foreach ($facturesRetardQuery->get() as $facture) {
            $joursRetard = Carbon::now()->diffInDays($facture->date_echeance, false);
            $resteAPayer = $facture->reste_a_payer;
            $clientNom = $facture->client ? $facture->client->nom : 'Client inconnu';

            $alertes[] = [
                'id' => 'facture_retard_'.UuidForeignKeyResolver::routeIdentifier($facture),
                'titre' => 'Échéance de paiement dépassée',
                'description' => "Facture {$facture->code_facture} à échéance depuis ".abs($joursRetard).' jour(s). Montant: '.number_format($resteAPayer, 0, ',', ' ').' FCFA',
                'priorite' => abs($joursRetard) > 7 ? 'critique' : 'importante',
                'categorie' => 'financier',
                'statut' => 'en_cours',
                'responsable' => $userName,
                'date_creation' => $facture->date_echeance->format('Y-m-d H:i'),
                'date_echeance' => $facture->date_echeance->format('Y-m-d H:i'),
                'actions_requises' => "Relancer le client {$clientNom} et proposer un échéancier",
                'data' => array_merge($this->identifierPayload('facture', $facture), [
                    'reste_a_payer' => $resteAPayer,
                    'jours_retard' => abs($joursRetard),
                ]),
            ];
        }

        // 4. Créances élevées (AVERTISSEMENT)
        $seuilCreance = 5000000;
        $clientForeignKey = $this->referenceColumn('factures', 'client', 'clients');

        if ($clientForeignKey !== null) {
            $clientsKey = $this->referenceKeyColumn('factures', $clientForeignKey, 'clients');
            $clientsCreancesQuery = Client::query()
                ->select('clients.*')
                ->selectRaw('SUM(factures.total_ttc - factures.acompte) as total_creances')
                ->join('factures', 'clients.'.$clientsKey, '=', 'factures.'.$clientForeignKey)
                ->where('factures.statut', 'validee')
                ->whereRaw('factures.total_ttc > factures.acompte')
                ->groupBy('clients.'.$clientsKey)
                ->havingRaw('total_creances > ?', [$seuilCreance])
                ->orderByDesc('total_creances');
            $this->applyAgencyFilter($clientsCreancesQuery, 'factures');

            foreach ($clientsCreancesQuery->get() as $client) {
                $alertes[] = [
                    'id' => 'creance_elevee_'.UuidForeignKeyResolver::routeIdentifier($client),
                    'titre' => 'Seuil de créances dépassé',
                    'description' => "Le montant total des créances de {$client->nom} dépasse le seuil autorisé de ".number_format($seuilCreance, 0, ',', ' ').' FCFA. Total: '.number_format((float) $client->total_creances, 0, ',', ' ').' FCFA',
                    'priorite' => 'avertissement',
                    'categorie' => 'financier',
                    'statut' => 'active',
                    'responsable' => $userName,
                    'date_creation' => now()->format('Y-m-d H:i'),
                    'date_echeance' => null,
                    'actions_requises' => 'Analyser les créances et mettre en place un plan de recouvrement',
                    'data' => array_merge($this->identifierPayload('client', $client), [
                        'montant_creances' => $client->total_creances,
                    ]),
                ];
            }
        }

        // Calculer les statistiques
        $stats = [
            'critiques' => count(array_filter($alertes, fn (array $a): bool => $a['priorite'] === 'critique')),
            'importantes' => count(array_filter($alertes, fn (array $a): bool => $a['priorite'] === 'importante')),
            'avertissements' => count(array_filter($alertes, fn (array $a): bool => $a['priorite'] === 'avertissement')),
            'resolues' => 0,
        ];

        return response()->json([
            'alertes' => $alertes,
            'stats' => $stats,
        ]);
    }

    /**
     * Détails d'une alerte
     */
    public function detailAlerte(string $type, string $id): JsonResponse
    {
        $normalizedType = match ($type) {
            'stock_alerte' => 'stock_rupture',
            'facture_retard' => 'echeance_paiement',
            'creance_elevee' => 'seuil_depasse',
            default => $type,
        };

        switch ($normalizedType) {
            case 'stock_rupture':
                $article = UuidForeignKeyResolver::findModel(Article::class, $id);
                abort_unless($article !== null, 404);

                return response()->json([
                    'article' => $article,
                    'stocks_par_entrepot' => $article->stocksParEntrepot,
                ]);

            case 'echeance_paiement':
                $facture = UuidForeignKeyResolver::findModel(Facture::class, $id, ['client', 'paiements', 'avoirsValides']);
                abort_unless($facture !== null, 404);

                return response()->json([
                    'facture' => $facture,
                    'reste_a_payer' => $facture->reste_a_payer,
                ]);

            case 'seuil_depasse':
                $client = UuidForeignKeyResolver::findModel(Client::class, $id, ['facturesTable' => function ($query): void {
                    $query->where('statut', 'validee')
                        ->whereRaw('total_ttc > acompte');
                }]);
                abort_unless($client !== null, 404);

                return response()->json(['client' => $client]);

            default:
                return response()->json(['error' => 'Type d\'alerte invalide'], 400);
        }
    }

    // Méthodes utilitaires privées

    /**
     * Applique le filtre sur les agences valides en respectant le type de clé
     * réellement présent dans le schéma courant.
     */
    private function applyAgencyFilter(EloquentBuilder|QueryBuilder $query, string $table, string $column = 'agence_id', ?string $alias = null): void
    {
        $resolvedColumn = UuidForeignKeyResolver::columnFor($table, $column);

        if (! Schema::hasColumn($table, $resolvedColumn)) {
            return;
        }

        $agencyIds = Agence::getValidAgencyIds();

        if ($agencyIds === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $values = str_ends_with($resolvedColumn, '_uuid')
            ? UuidForeignKeyResolver::keyValues('agences', $agencyIds)
            : UuidForeignKeyResolver::ids('agences', $agencyIds);
        $prefix = $alias ?? $table;
        $query->whereIn($prefix.'.'.$resolvedColumn, $values);
    }

    /**
     * Retourne la colonne étrangère dont le type correspond à la clé de la table référencée.
     */
    private function referenceColumn(string $table, string $name, string $referenceTable): ?string
    {
        if (! Schema::hasTable($table) || ! Schema::hasTable($referenceTable)) {
            return null;
        }

        $key = UuidForeignKeyResolver::keyColumn($referenceTable);
        $candidates = $key === 'uuid'
            ? [$name.'_uuid', $name.'_id']
            : [$name.'_id', $name.'_uuid'];

        foreach ($candidates as $column) {
            if (Schema::hasColumn($table, $column)) {
                return $column;
            }
        }

        return null;
    }

    /**
     * Retourne la colonne de clé de la table référencée qui correspond au type
     * de la colonne étrangère réellement utilisée par le schéma courant.
     */
    private function referenceKeyColumn(string $table, ?string $foreignKey, string $referenceTable): string
    {
        if ($foreignKey !== null && str_ends_with($foreignKey, '_uuid')) {
            return 'uuid';
        }

        if ($foreignKey !== null && str_ends_with($foreignKey, '_id')) {
            return 'id';
        }

        return UuidForeignKeyResolver::keyColumn($referenceTable);
    }

    /**
     * Convertit une valeur étrangère selon la colonne réellement utilisée.
     */
    private function referenceKeyValue(?string $table, string $column, mixed $value): mixed
    {
        if (! str_ends_with($column, '_uuid')) {
            return $value;
        }

        return UuidForeignKeyResolver::keyValue($table, $value);
    }

    /**
     * Joint une table de référence avec les colonnes présentes dans le schéma courant.
     */
    private function joinReference(
        EloquentBuilder|QueryBuilder $query,
        string $table,
        string $name,
        string $referenceTable,
        ?string $alias = null
    ): ?string {
        $foreignKey = $this->referenceColumn($table, $name, $referenceTable);

        if ($foreignKey === null) {
            return null;
        }

        $key = $this->referenceKeyColumn($table, $foreignKey, $referenceTable);
        $reference = $alias === null ? $referenceTable : $referenceTable.' as '.$alias;
        $prefix = $alias ?? $referenceTable;
        $query->join($reference, $table.'.'.$foreignKey, '=', $prefix.'.'.$key);

        return $prefix;
    }

    /**
     * @return array<string, mixed>
     */
    private function identifierPayload(string $prefix, Model $model): array
    {
        return [
            $prefix.'_id' => $model->getKey(),
            $prefix.'_uuid' => $model->getAttribute('uuid'),
        ];
    }

    private function bankBalanceColumn(): string
    {
        return Schema::hasColumn('comptes_bancaires', 'solde_actuel') ? 'solde_actuel' : 'solde';
    }

    private function timestampForSort(mixed $date): int
    {
        if ($date === null) {
            return 0;
        }

        return Carbon::parse($date)->timestamp;
    }

    private function getDatesForPeriode(string $periode): array
    {
        switch ($periode) {
            case 'jour':
                return [
                    'debut' => Carbon::today()->startOfDay(),
                    'fin' => Carbon::today()->endOfDay(),
                ];
            case 'semaine':
                return [
                    'debut' => Carbon::now()->startOfWeek(),
                    'fin' => Carbon::now()->endOfWeek(),
                ];
            case 'mois':
                return [
                    'debut' => Carbon::now()->startOfMonth(),
                    'fin' => Carbon::now()->endOfMonth(),
                ];
            case 'annee':
                return [
                    'debut' => Carbon::now()->startOfYear(),
                    'fin' => Carbon::now()->endOfYear(),
                ];
            default:
                return [
                    'debut' => Carbon::now()->startOfMonth(),
                    'fin' => Carbon::now()->endOfMonth(),
                ];
        }
    }

    private function getDateFormatForPeriode(string $periode): string
    {
        return match ($periode) {
            'jour' => 'd/m H:i',
            'annee' => 'M Y',
            default => 'd/m',
        };
    }

    private function getDatesComparaison(string $periode): array
    {
        switch ($periode) {
            case 'jour':
                return [
                    'debut' => Carbon::yesterday()->startOfDay(),
                    'fin' => Carbon::yesterday()->endOfDay(),
                ];
            case 'semaine':
                return [
                    'debut' => Carbon::now()->subWeek()->startOfWeek(),
                    'fin' => Carbon::now()->subWeek()->endOfWeek(),
                ];
            case 'mois':
                return [
                    'debut' => Carbon::now()->subMonth()->startOfMonth(),
                    'fin' => Carbon::now()->subMonth()->endOfMonth(),
                ];
            case 'annee':
                return [
                    'debut' => Carbon::now()->subYear()->startOfYear(),
                    'fin' => Carbon::now()->subYear()->endOfYear(),
                ];
            default:
                return [
                    'debut' => Carbon::now()->subMonth()->startOfMonth(),
                    'fin' => Carbon::now()->subMonth()->endOfMonth(),
                ];
        }
    }

    private function getStatistiquesVentes(string $periode): array
    {
        return $this->getEvolutionVentes($periode);
    }

    private function getStatistiquesClients(string $periode): array
    {
        $dates = $this->getDatesForPeriode($periode);

        return [
            'nouveaux_clients' => Client::query()->whereBetween('created_at', [$dates['debut'], $dates['fin']])->count(),
            'clients_actifs' => Client::query()->whereHas('facturesTable', function ($query) use ($dates): void {
                $query->whereBetween('date_facture', [$dates['debut'], $dates['fin']]);
            })->count(),
            'repartition_par_type' => Client::query()->selectRaw('type, COUNT(*) as count')->groupBy('type')->get(),
        ];
    }

    private function getStatistiquesStock(): array
    {
        return [
            'total_articles' => Article::query()->count(),
            'articles_en_stock' => Article::query()->where('stock_actuel', '>', 0)->count(),
            'articles_rupture' => Article::query()->where('stock_actuel', '<=', 0)->count(),
            'articles_alerte' => Article::query()->whereRaw('stock_actuel <= stock_min AND stock_actuel > 0')->count(),
            'valeur_stock' => (float) (Article::query()
                ->selectRaw('SUM(stock_actuel * prix_achat) as valeur')
                ->value('valeur') ?? 0),
        ];
    }

    private function getStatistiquesTresorerie(string $periode): array
    {
        $dates = $this->getDatesForPeriode($periode);

        $mouvementsQuery = MouvementCaisse::query()
            ->whereBetween('mouvements_caisse.date_operation', [$dates['debut'], $dates['fin']])
            ->where('mouvements_caisse.statut', 'valide')
            ->selectRaw('DATE(mouvements_caisse.date_operation) as date, mouvements_caisse.type_mouvement, SUM(mouvements_caisse.montant) as total')
            ->groupBy('date', 'mouvements_caisse.type_mouvement');
        $this->joinReference($mouvementsQuery, 'mouvements_caisse', 'caisse', 'caisses');
        $this->applyAgencyFilter($mouvementsQuery, 'caisses');

        return [
            'mouvements' => $mouvementsQuery->get(),
            'solde_actuel' => $this->getTresorerieADate(Carbon::now()),
        ];
    }

    private function getTresorerieADate(Carbon $date): float
    {
        $tresorerieCaisseQuery = MouvementCaisse::query()
            ->where('mouvements_caisse.statut', 'valide')
            ->where('mouvements_caisse.date_operation', '<=', $date);
        $this->joinReference($tresorerieCaisseQuery, 'mouvements_caisse', 'caisse', 'caisses');
        $this->applyAgencyFilter($tresorerieCaisseQuery, 'caisses');

        $tresorerieCaisse = (float) ($tresorerieCaisseQuery
            ->selectRaw('SUM(CASE WHEN mouvements_caisse.type_mouvement = "entree" THEN mouvements_caisse.montant ELSE -mouvements_caisse.montant END) as solde')
            ->value('solde') ?? 0);

        $tresorerieBanque = (float) (CompteBancaire::query()
            ->where('statut', 'actif')
            ->sum($this->bankBalanceColumn()) ?? 0);

        return $tresorerieCaisse + $tresorerieBanque;
    }
}
