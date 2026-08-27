<?php

namespace App\Http\Controllers;

use App\Models\Facture;
use App\Models\Client;
use App\Models\Article;
use App\Models\Paiement;
use App\Models\MouvementCaisse;
use App\Models\CompteBancaire;
use App\Models\AlerteCreance;
use App\Models\ActivityLog;
use App\Models\EntreeStock;
use App\Models\SortieStock;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Récupère toutes les données du dashboard
     */
    public function index(Request $request)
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
    private function getVueEnsemble($periode)
    {
        $dates = $this->getDatesForPeriode($periode);
        $datesComparaison = $this->getDatesComparaison($periode);

        // Chiffre d'affaires - Exclure les agences en construction
        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        
        $caQuery = Facture::whereBetween('date_facture', [$dates['debut'], $dates['fin']])
            ->where('statut', 'validee');
        if (!empty($validAgencyIds) && Schema::hasColumn('factures', 'agence_id')) {
            $caQuery->whereIn('agence_id', $validAgencyIds);
        }
        $ca = $caQuery->sum('total_ttc');

        $caComparaisonQuery = Facture::whereBetween('date_facture', [$datesComparaison['debut'], $datesComparaison['fin']])
            ->where('statut', 'validee');
        if (!empty($validAgencyIds) && Schema::hasColumn('factures', 'agence_id')) {
            $caComparaisonQuery->whereIn('agence_id', $validAgencyIds);
        }
        $caComparaison = $caComparaisonQuery->sum('total_ttc');

        $evolutionCA = $caComparaison > 0 ? (($ca - $caComparaison) / $caComparaison) * 100 : 0;

        // Factures du jour - Exclure les agences en construction
        $facturesDuJourQuery = Facture::whereDate('date_facture', Carbon::today())
            ->where('statut', 'validee');
        if (!empty($validAgencyIds) && Schema::hasColumn('factures', 'agence_id')) {
            $facturesDuJourQuery->whereIn('agence_id', $validAgencyIds);
        }
        $facturesDuJour = $facturesDuJourQuery->count();

        $montantFacturesDuJourQuery = Facture::whereDate('date_facture', Carbon::today())
            ->where('statut', 'validee');
        if (!empty($validAgencyIds) && Schema::hasColumn('factures', 'agence_id')) {
            $montantFacturesDuJourQuery->whereIn('agence_id', $validAgencyIds);
        }
        $montantFacturesDuJour = $montantFacturesDuJourQuery->sum('total_ttc');

        // Stock critique
        $articlesEnRupture = Article::where('stock_actuel', '<=', 0)
            ->orWhereRaw('stock_actuel <= stock_min')
            ->count();

        $articlesRupture = Article::where('stock_actuel', '<=', 0)->count();

        // Trésorerie - Exclure les mouvements des agences en construction
        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        $tresorerieCaisseQuery = MouvementCaisse::where('statut', 'valide');
        if (!empty($validAgencyIds)) {
            $tresorerieCaisseQuery->whereHas('caisse', function ($caisseQuery) use ($validAgencyIds) {
                $caisseQuery->whereIn('agence_id', $validAgencyIds);
            });
        } else {
            $tresorerieCaisseQuery->whereRaw('1 = 0');
        }
        $tresorerieCaisse = $tresorerieCaisseQuery
            ->selectRaw('SUM(CASE WHEN type_mouvement = "entree" THEN montant ELSE -montant END) as solde')
            ->value('solde') ?? 0;

        $tresorerieBanque = CompteBancaire::where('statut', 'actif')
            ->sum('solde_actuel') ?? 0;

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
    private function getEvolutionVentes($periode)
    {
        $dates = $this->getDatesForPeriode($periode);
        $groupBy = $this->getGroupByForPeriode($periode);
        $dateFormat = $this->getDateFormatForPeriode($periode);

        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        $ventesQuery = Facture::whereBetween('date_facture', [$dates['debut'], $dates['fin']])
            ->where('statut', 'validee');
        if (!empty($validAgencyIds) && Schema::hasColumn('factures', 'agence_id')) {
            $ventesQuery->whereIn('agence_id', $validAgencyIds);
        }
        $ventes = $ventesQuery
            ->selectRaw("DATE(date_facture) as date, SUM(total_ttc) as montant, COUNT(*) as nombre")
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
    private function getTopClients($periode)
    {
        $dates = $this->getDatesForPeriode($periode);

        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        $topClientsQuery = Client::select('clients.*')
            ->selectRaw('COUNT(factures.id) as nombre_factures')
            ->selectRaw('SUM(factures.total_ttc) as total_ca')
            ->leftJoin('factures', 'clients.id', '=', 'factures.client_id')
            ->whereBetween('factures.date_facture', [$dates['debut'], $dates['fin']])
            ->where('factures.statut', 'validee');
        
        if (!empty($validAgencyIds) && Schema::hasColumn('factures', 'agence_id')) {
            $topClientsQuery->whereIn('factures.agence_id', $validAgencyIds);
        }
        
        $topClients = $topClientsQuery
            ->groupBy('clients.id')
            ->orderByDesc('total_ca')
            ->limit(5)
            ->get();

        // Calculer l'évolution pour chaque client
        $datesComparaison = $this->getDatesComparaison($periode);
        
        foreach ($topClients as $client) {
            $caComparaisonQuery = Facture::where('client_id', $client->id)
                ->whereBetween('date_facture', [$datesComparaison['debut'], $datesComparaison['fin']])
                ->where('statut', 'validee');
            if (!empty($validAgencyIds) && Schema::hasColumn('factures', 'agence_id')) {
                $caComparaisonQuery->whereIn('agence_id', $validAgencyIds);
            }
            $caComparaison = $caComparaisonQuery->sum('total_ttc');

            $client->evolution = $caComparaison > 0 
                ? round((($client->total_ca - $caComparaison) / $caComparaison) * 100, 1)
                : ($client->total_ca > 0 ? 100 : 0);
        }

        return $topClients;
    }

    /**
     * Alertes urgentes
     */
    private function getAlertesUrgentes()
    {
        $alertes = [];

        // Articles en rupture de stock
        $articlesRupture = Article::where('stock_actuel', '<=', 0)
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
                'data' => [
                    'article_id' => $article->id,
                    'article_nom' => $article->nom,
                ],
            ];
        }

        // Factures à échéance proche (2 jours) - Exclure les agences en construction
        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        $facturesEcheanceQuery = Facture::where('statut', 'validee')
            ->whereNotNull('date_echeance')
            ->whereBetween('date_echeance', [Carbon::now(), Carbon::now()->addDays(2)]);
        if (!empty($validAgencyIds) && Schema::hasColumn('factures', 'agence_id')) {
            $facturesEcheanceQuery->whereIn('agence_id', $validAgencyIds);
        }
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
                'data' => [
                    'facture_id' => $facture->id,
                    'facture_code' => $facture->code_facture,
                    'montant' => $facture->reste_a_payer,
                    'jours_restants' => $joursRestants,
                ],
            ];
        }

        // Créances dépassant un seuil (ex: 5 000 000 FCFA)
        $seuilCreance = 5000000;
        $clientsCreancesElevees = Client::select('clients.*')
            ->selectRaw('SUM(factures.total_ttc - factures.acompte) as total_creances')
            ->leftJoin('factures', 'clients.id', '=', 'factures.client_id')
            ->where('factures.statut', 'validee')
            ->whereRaw('factures.total_ttc > factures.acompte')
            ->groupBy('clients.id')
            ->havingRaw('total_creances > ?', [$seuilCreance])
            ->orderByDesc('total_creances')
            ->limit(3)
            ->get();

        foreach ($clientsCreancesElevees as $client) {
            $alertes[] = [
                'type' => 'seuil_depasse',
                'priorite' => 'haute',
                'titre' => 'Seuil de créance dépassé',
                'message' => "Montant des créances de {$client->nom} dépasse le seuil autorisé",
                'date' => Carbon::now(),
                'data' => [
                    'client_id' => $client->id,
                    'client_nom' => $client->nom,
                    'montant_creances' => $client->total_creances,
                ],
            ];
        }

        // Trier par priorité et date
        usort($alertes, function ($a, $b) {
            $priorite = ['haute' => 0, 'moyenne' => 1, 'basse' => 2];
            if ($priorite[$a['priorite']] !== $priorite[$b['priorite']]) {
                return $priorite[$a['priorite']] - $priorite[$b['priorite']];
            }
            // Vérifier que les dates ne sont pas nulles avant d'accéder au timestamp
            $dateA = $a['date'] ?? now();
            $dateB = $b['date'] ?? now();
            return $dateB->timestamp - $dateA->timestamp;
        });

        return array_slice($alertes, 0, 10);
    }

    /**
     * Activités récentes
     */
    private function getActivitesRecentes()
    {
        $activites = [];

        // Factures créées récemment
        $facturesRecentes = Facture::orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($facturesRecentes as $facture) {
            $clientNom = $facture->client ? $facture->client->nom : ($facture->client_detail['nom'] ?? 'Client inconnu');
            $activites[] = [
                'type' => 'facture_creee',
                'icon' => '📄',
                'titre' => 'Nouvelle facture créée',
                'description' => "Facture {$facture->code_facture} pour {$clientNom}",
                'date' => $facture->created_at,
                'data' => [
                    'facture_id' => $facture->id,
                    'facture_code' => $facture->code_facture,
                ],
            ];
        }

        // Paiements reçus récemment
        $paiementsRecents = Paiement::with('facture')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($paiementsRecents as $paiement) {
            if ($paiement->facture) {
                $activites[] = [
                    'type' => 'paiement_recu',
                    'icon' => '💰',
                    'titre' => 'Paiement reçu',
                    'description' => "Paiement de " . number_format($paiement->montant, 0, ',', ' ') . " FCFA pour facture {$paiement->facture->code_facture}",
                    'date' => $paiement->created_at,
                    'data' => [
                        'paiement_id' => $paiement->id,
                        'facture_id' => $paiement->facture_id,
                        'montant' => $paiement->montant,
                    ],
                ];
            }
        }

        // Entrées de stock récentes
        $entreesStock = EntreeStock::with('entrepot')
            ->orderBy('date_entree', 'desc')
            ->limit(5)
            ->get();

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
                    'entree_id' => $entree->id,
                ],
            ];
        }

        // Trier par date
        usort($activites, function ($a, $b) {
            return $b['date']->timestamp - $a['date']->timestamp;
        });

        return array_slice($activites, 0, 10);
    }

    /**
     * Indicateurs détaillés
     */
    public function indicateursDetailles(Request $request)
    {
        $periode = $request->get('periode', 'mois');
        $comparaison = $request->get('comparaison', 'periode_precedente');
        
        $dates = $this->getDatesForPeriode($periode);
        $datesComparaison = $this->getDatesComparaison($periode);
        
        // KPIs Commerciaux
        $ca = Facture::whereBetween('date_facture', [$dates['debut'], $dates['fin']])
            ->where('statut', 'validee')
            ->sum('total_ttc');
            
        $caComparaison = Facture::whereBetween('date_facture', [$datesComparaison['debut'], $datesComparaison['fin']])
            ->where('statut', 'validee')
            ->sum('total_ttc');
            
        $nombreFactures = Facture::whereBetween('date_facture', [$dates['debut'], $dates['fin']])
            ->where('statut', 'validee')
            ->count();
            
        $nombreFacturesComparaison = Facture::whereBetween('date_facture', [$datesComparaison['debut'], $datesComparaison['fin']])
            ->where('statut', 'validee')
            ->count();
            
        $panierMoyen = $nombreFactures > 0 ? $ca / $nombreFactures : 0;
        $panierMoyenComparaison = $nombreFacturesComparaison > 0 ? $caComparaison / $nombreFacturesComparaison : 0;
        
        // Marge brute (estimation à 30% du CA)
        $margeBrute = $ca * 0.30;
        $margeBruteComparaison = $caComparaison * 0.30;
        
        // KPIs Financiers
        $tresorerie = MouvementCaisse::where('statut', 'valide')
            ->selectRaw('SUM(CASE WHEN type_mouvement = "entree" THEN montant ELSE -montant END) as solde')
            ->value('solde') ?? 0;
        $tresorerie += CompteBancaire::where('statut', 'actif')->sum('solde_actuel') ?? 0;
        
        $tresorerieComparaison = $this->getTresorerieADate($datesComparaison['fin']);
        
        // Créances clients
        $creances = Facture::where('statut', 'validee')
            ->whereRaw('total_ttc > acompte')
            ->sum(\DB::raw('total_ttc - acompte'));
            
        // Délai moyen de paiement (SQLite compatible)
        $paiementsAvecDelai = Paiement::join('factures', 'paiements.facture_id', '=', 'factures.id')
            ->whereBetween('paiements.created_at', [$dates['debut'], $dates['fin']])
            ->selectRaw('AVG(julianday(paiements.created_at) - julianday(factures.date_facture)) as delai_moyen')
            ->value('delai_moyen') ?? 0;
            
        // Rentabilité (marge / CA)
        $rentabilite = $ca > 0 ? ($margeBrute / $ca) * 100 : 0;
        $rentabiliteComparaison = $caComparaison > 0 ? ($margeBruteComparaison / $caComparaison) * 100 : 0;
        
        // KPIs Opérationnels
        $valeurStock = Article::selectRaw('SUM(stock_actuel * prix_achat) as valeur')->value('valeur') ?? 0;
        $rotationStock = $valeurStock > 0 ? ($ca / $valeurStock) : 0;
        
        // Performance par catégorie
        $categories = Article::select('categorie_id')
            ->join('ligne_factures', 'articles.id', '=', 'ligne_factures.article_id')
            ->join('factures', 'ligne_factures.facture_id', '=', 'factures.id')
            ->whereBetween('factures.date_facture', [$dates['debut'], $dates['fin']])
            ->where('factures.statut', 'validee')
            ->selectRaw('articles.categorie_id, COUNT(DISTINCT factures.id) as ventes, SUM(ligne_factures.total_ligne_ttc) as montant')
            ->groupBy('articles.categorie_id')
            ->get()
            ->map(function ($item) {
                $categorie = \App\Models\CategorieArticle::find($item->categorie_id);
                $item->categorie = $categorie;
                return $item;
            });
            
        // Performance par commercial
        $commerciaux = Facture::whereBetween('date_facture', [$dates['debut'], $dates['fin']])
            ->where('statut', 'validee')
            ->whereNotNull('commercial_id')
            ->selectRaw('commercial_id, COUNT(DISTINCT client_id) as clients, SUM(total_ttc) as ca')
            ->groupBy('commercial_id')
            ->get()
            ->map(function ($item) {
                $commercial = \App\Models\Commercial::find($item->commercial_id);
                $item->commercial = $commercial;
                return $item;
            });
        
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
            'evolutionCategories' => $categories->map(function ($cat) {
                return [
                    'id' => $cat->categorie_id,
                    'nom' => $cat->categorie->nom ?? 'Sans catégorie',
                    'ventes' => $cat->ventes,
                    'montant' => $cat->montant,
                    'evolution' => 0, // À calculer avec période précédente
                    'couleur' => $this->getRandomColor(),
                ];
            }),
            'performanceCommerciaux' => $commerciaux->map(function ($com) {
                $nom = $com->commercial->nom ?? 'Commercial #' . $com->commercial_id;
                $initiales = $this->getInitiales($nom);
                return [
                    'id' => $com->commercial_id,
                    'nom' => $nom,
                    'initiale' => $initiales,
                    'clients' => $com->clients,
                    'ca' => $com->ca,
                    'evolution' => 0, // À calculer avec période précédente
                ];
            }),
        ]);
    }
    
    private function getRandomColor()
    {
        $colors = ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#EC4899'];
        return $colors[array_rand($colors)];
    }
    
    private function getInitiales($nom)
    {
        $parts = explode(' ', $nom);
        if (count($parts) >= 2) {
            return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
        }
        return strtoupper(substr($nom, 0, 2));
    }

    /**
     * Statistiques détaillées pour les graphiques
     */
    public function statistiques(Request $request)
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
    public function alertesCritiques(Request $request)
    {
        $alertes = [];
        $user = auth()->user();
        $userName = $user ? $user->name : 'Système';
        
        // 1. Articles en rupture de stock (CRITIQUES)
        $articlesRupture = Article::where('stock_actuel', '<=', 0)
            ->orderBy('updated_at', 'desc')
            ->get();
            
        foreach ($articlesRupture as $article) {
            $alertes[] = [
                'id' => 'stock_rupture_' . $article->id,
                'titre' => 'Stock en rupture critique',
                'description' => "Article \"{$article->nom}\" en rupture de stock. Seuil minimum dépassé.",
                'priorite' => 'critique',
                'categorie' => 'stock',
                'statut' => 'active',
                'responsable' => $userName,
                'date_creation' => $article->updated_at ? $article->updated_at->format('Y-m-d H:i') : now()->format('Y-m-d H:i'),
                'date_echeance' => now()->addDay()->format('Y-m-d H:i'),
                'actions_requises' => "Commander {$article->stock_min} unités auprès du fournisseur",
                'data' => [
                    'article_id' => $article->id,
                    'stock_actuel' => $article->stock_actuel,
                    'stock_min' => $article->stock_min,
                ],
            ];
        }
        
        // 2. Articles en alerte de stock (IMPORTANTES)
        $articlesAlerte = Article::whereRaw('stock_actuel <= stock_min AND stock_actuel > 0')
            ->orderBy('stock_actuel')
            ->get();
            
        foreach ($articlesAlerte as $article) {
            $alertes[] = [
                'id' => 'stock_alerte_' . $article->id,
                'titre' => 'Stock faible',
                'description' => "Article \"{$article->nom}\" sous le seuil minimum. Stock actuel: {$article->stock_actuel}.",
                'priorite' => 'importante',
                'categorie' => 'stock',
                'statut' => 'active',
                'responsable' => $userName,
                'date_creation' => $article->updated_at ? $article->updated_at->format('Y-m-d H:i') : now()->format('Y-m-d H:i'),
                'date_echeance' => now()->addDays(3)->format('Y-m-d H:i'),
                'actions_requises' => "Prévoir un réapprovisionnement",
                'data' => [
                    'article_id' => $article->id,
                    'stock_actuel' => $article->stock_actuel,
                    'stock_min' => $article->stock_min,
                ],
            ];
        }
        
        // 3. Factures en retard de paiement (CRITIQUES). Reste à payer = total TTC − acompte − paiements − avoirs validés.
        $facturesRetard = Facture::where('statut', 'validee')
            ->whereNotNull('date_echeance')
            ->where('date_echeance', '<', Carbon::now())
            ->whereRaw('total_ttc > acompte')
            ->with(['client', 'paiements', 'avoirsValides'])
            ->orderBy('date_echeance')
            ->get();
            
        foreach ($facturesRetard as $facture) {
            $joursRetard = Carbon::now()->diffInDays($facture->date_echeance, false);
            $resteAPayer = $facture->reste_a_payer;
            $clientNom = $facture->client ? $facture->client->nom : 'Client inconnu';
            
            $alertes[] = [
                'id' => 'facture_retard_' . $facture->id,
                'titre' => 'Échéance de paiement dépassée',
                'description' => "Facture {$facture->code_facture} à échéance depuis " . abs($joursRetard) . " jour(s). Montant: " . number_format($resteAPayer, 0, ',', ' ') . " FCFA",
                'priorite' => abs($joursRetard) > 7 ? 'critique' : 'importante',
                'categorie' => 'financier',
                'statut' => 'en_cours',
                'responsable' => $userName,
                'date_creation' => $facture->date_echeance->format('Y-m-d H:i'),
                'date_echeance' => $facture->date_echeance->format('Y-m-d H:i'),
                'actions_requises' => "Relancer le client {$clientNom} et proposer un échéancier",
                'data' => [
                    'facture_id' => $facture->id,
                    'reste_a_payer' => $resteAPayer,
                    'jours_retard' => abs($joursRetard),
                ],
            ];
        }
        
        // 4. Créances élevées (AVERTISSEMENT)
        $seuilCreance = 5000000;
        $clientsCreancesElevees = Client::select('clients.*')
            ->selectRaw('SUM(factures.total_ttc - factures.acompte) as total_creances')
            ->leftJoin('factures', 'clients.id', '=', 'factures.client_id')
            ->where('factures.statut', 'validee')
            ->whereRaw('factures.total_ttc > factures.acompte')
            ->groupBy('clients.id')
            ->havingRaw('total_creances > ?', [$seuilCreance])
            ->orderByDesc('total_creances')
            ->get();
            
        foreach ($clientsCreancesElevees as $client) {
            $alertes[] = [
                'id' => 'creance_elevee_' . $client->id,
                'titre' => 'Seuil de créances dépassé',
                'description' => "Le montant total des créances de {$client->nom} dépasse le seuil autorisé de " . number_format($seuilCreance, 0, ',', ' ') . " FCFA. Total: " . number_format($client->total_creances, 0, ',', ' ') . " FCFA",
                'priorite' => 'avertissement',
                'categorie' => 'financier',
                'statut' => 'active',
                'responsable' => $userName,
                'date_creation' => now()->format('Y-m-d H:i'),
                'date_echeance' => null,
                'actions_requises' => 'Analyser les créances et mettre en place un plan de recouvrement',
                'data' => [
                    'client_id' => $client->id,
                    'montant_creances' => $client->total_creances,
                ],
            ];
        }
        
        // Calculer les statistiques
        $stats = [
            'critiques' => count(array_filter($alertes, fn($a) => $a['priorite'] === 'critique')),
            'importantes' => count(array_filter($alertes, fn($a) => $a['priorite'] === 'importante')),
            'avertissements' => count(array_filter($alertes, fn($a) => $a['priorite'] === 'avertissement')),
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
    public function detailAlerte($type, $id)
    {
        switch ($type) {
            case 'stock_rupture':
                $article = Article::findOrFail($id);
                return response()->json([
                    'article' => $article,
                    'stocks_par_entrepot' => $article->stocksParEntrepot,
                ]);
            
            case 'echeance_paiement':
                $facture = Facture::with(['client', 'paiements', 'avoirsValides'])->findOrFail($id);
                return response()->json([
                    'facture' => $facture,
                    'reste_a_payer' => $facture->reste_a_payer,
                ]);
            
            case 'seuil_depasse':
                $client = Client::with(['facturesTable' => function ($query) {
                    $query->where('statut', 'validee')
                          ->whereRaw('total_ttc > acompte');
                }])->findOrFail($id);
                return response()->json(['client' => $client]);
            
            default:
                return response()->json(['error' => 'Type d\'alerte invalide'], 400);
        }
    }

    // Méthodes utilitaires privées

    private function getDatesForPeriode($periode)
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

    private function getDatesComparaison($periode)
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

    private function getGroupByForPeriode($periode)
    {
        switch ($periode) {
            case 'jour':
                return 'HOUR(date_facture)';
            case 'semaine':
            case 'mois':
                return 'DATE(date_facture)';
            case 'annee':
                return 'MONTH(date_facture)';
            default:
                return 'DATE(date_facture)';
        }
    }

    private function getDateFormatForPeriode($periode)
    {
        switch ($periode) {
            case 'jour':
                return 'H:i';
            case 'semaine':
            case 'mois':
                return 'd/m';
            case 'annee':
                return 'M Y';
            default:
                return 'd/m';
        }
    }

    private function getTresorerieADate($date)
    {
        $tresorerieCaisse = MouvementCaisse::where('statut', 'valide')
            ->where('date_operation', '<=', $date)
            ->selectRaw('SUM(CASE WHEN type_mouvement = "entree" THEN montant ELSE -montant END) as solde')
            ->value('solde') ?? 0;

        $tresorerieBanque = CompteBancaire::where('statut', 'actif')
            ->sum('solde_actuel') ?? 0;

        return $tresorerieCaisse + $tresorerieBanque;
    }

    private function getStatistiquesVentes($periode)
    {
        // Implémentation similaire à getEvolutionVentes mais avec plus de détails
        return $this->getEvolutionVentes($periode);
    }

    private function getStatistiquesClients($periode)
    {
        $dates = $this->getDatesForPeriode($periode);
        
        return [
            'nouveaux_clients' => Client::whereBetween('created_at', [$dates['debut'], $dates['fin']])->count(),
            'clients_actifs' => Client::whereHas('facturesTable', function ($query) use ($dates) {
                $query->whereBetween('date_facture', [$dates['debut'], $dates['fin']]);
            })->count(),
            'repartition_par_type' => Client::selectRaw('type, COUNT(*) as count')
                ->groupBy('type')
                ->get(),
        ];
    }

    private function getStatistiquesStock()
    {
        return [
            'total_articles' => Article::count(),
            'articles_en_stock' => Article::where('stock_actuel', '>', 0)->count(),
            'articles_rupture' => Article::where('stock_actuel', '<=', 0)->count(),
            'articles_alerte' => Article::whereRaw('stock_actuel <= stock_min AND stock_actuel > 0')->count(),
            'valeur_stock' => Article::selectRaw('SUM(stock_actuel * prix_achat) as valeur')->value('valeur') ?? 0,
        ];
    }

    private function getStatistiquesTresorerie($periode)
    {
        $dates = $this->getDatesForPeriode($periode);
        
        $mouvements = MouvementCaisse::whereBetween('date_operation', [$dates['debut'], $dates['fin']])
            ->where('statut', 'valide')
            ->selectRaw('DATE(date_operation) as date, type_mouvement, SUM(montant) as total')
            ->groupBy('date', 'type_mouvement')
            ->get();

        return [
            'mouvements' => $mouvements,
            'solde_actuel' => $this->getTresorerieADate(Carbon::now()),
        ];
    }
}

