<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\BonCommande;
use App\Models\FactureVenteDirect;
use App\Models\Proforma;
use App\Models\Vendeur;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class VendeurDashboardController extends Controller
{
    /**
     * Récupérer les statistiques du tableau de bord pour le vendeur connecté
     */
    public function index()
    {
        try {
            $user = Auth::user();

            // Vérifier que l'utilisateur est un vendeur
            if (!$user || $user->authenticatable_type !== 'App\Models\Vendeur') {
                return response()->json([
                    'error' => 'Accès réservé aux vendeurs'
                ], 403);
            }

            $vendeurId = $user->authenticatable_id;
            $vendeur = Vendeur::with('agence')->find($vendeurId);

            if (!$vendeur) {
                return response()->json([
                    'error' => 'Vendeur non trouvé'
                ], 404);
            }

            // Statistiques du jour
            $debutJour = Carbon::today();
            $facturesJour = FactureVenteDirect::where('vendeur_id', $vendeurId)
                ->whereDate('created_at', $debutJour)
                ->get();

            $factures_jour = $facturesJour->count();
            $montant_jour = $facturesJour->where('statut', 'validée')->sum('total_ttc');

            // Statistiques du mois
            $debutMois = Carbon::now()->startOfMonth();
            $facturesMois = FactureVenteDirect::where('vendeur_id', $vendeurId)
                ->where('created_at', '>=', $debutMois)
                ->get();

            $factures_mois = $facturesMois->count();
            $montant_mois = $facturesMois->where('statut', 'validée')->sum('total_ttc');

            // Répartition par statut
            $toutesFactures = FactureVenteDirect::where('vendeur_id', $vendeurId)->get();

            $repartition_statuts = [
                'brouillon' => $toutesFactures->where('statut', 'brouillon')->count(),
                'en_attente' => $toutesFactures->where('statut', 'en_attente')->count(),
                'validée' => $toutesFactures->where('statut', 'validée')->count(),
                'annulée' => $toutesFactures->where('statut', 'annulée')->count()
            ];

            // Documents confirmés (en attente) - factures + proformas + bons de commande
            $proformas_en_attente_count = Proforma::where('vendeur_id', $vendeurId)
                ->where('statut', 'en_attente')
                ->count();
            $bons_commande_en_attente_count = BonCommande::where('vendeur_id', $vendeurId)
                ->whereIn('statut', ['en_attente', 'brouillon'])
                ->count();
            $factures_confirmees = $toutesFactures->where('statut', 'en_attente')->count() 
                + $proformas_en_attente_count 
                + $bons_commande_en_attente_count;

            // Factures validées (total)
            $factures_validees = $toutesFactures->where('statut', 'validée')->count();
            $montant_total = $toutesFactures->where('statut', 'validée')->sum('total_ttc');

            // Listes des documents en brouillon (factures, proformas, bons de commande)
            $factures_brouillons = FactureVenteDirect::where('vendeur_id', $vendeurId)
                ->where('statut', 'brouillon')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(function ($facture) {
                    return [
                        'id' => $facture->id,
                        'code_facture' => $facture->code_facture,
                        'acheteur' => $facture->acheteur,
                        'total_ttc' => $facture->total_ttc,
                        'created_at' => $facture->created_at,
                        'statut' => $facture->statut,
                        'type' => 'facture'
                    ];
                });

            $proformas_brouillons = Proforma::where('vendeur_id', $vendeurId)
                ->where('statut', 'brouillon')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(function ($proforma) {
                    return [
                        'id' => $proforma->id,
                        'code_facture' => $proforma->code_proforma,
                        'acheteur' => $proforma->acheteur,
                        'total_ttc' => $proforma->total_ttc,
                        'created_at' => $proforma->created_at,
                        'date_validite' => $proforma->date_validite,
                        'mode_paiement' => $proforma->mode_paiement,
                        'statut' => $proforma->statut,
                        'type' => 'proforma'
                    ];
                });

            $bons_commande_brouillons = BonCommande::where('vendeur_id', $vendeurId)
                ->where('statut', 'brouillon')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(function ($bonCommande) {
                    return [
                        'id' => $bonCommande->id,
                        'code_facture' => $bonCommande->code_bon_commande,
                        'acheteur' => $bonCommande->acheteur,
                        'total_ttc' => $bonCommande->total_ttc,
                        'created_at' => $bonCommande->created_at,
                        'date_livraison_souhaitee' => $bonCommande->date_livraison_souhaitee,
                        'statut' => $bonCommande->statut,
                        'type' => 'bon_commande'
                    ];
                });

            // Combiner tous les brouillons
            $brouillons = $factures_brouillons->concat($proformas_brouillons)
                ->concat($bons_commande_brouillons)
                ->sortByDesc('created_at')
                ->take(5)
                ->values();

            // TOUTES les factures vente directe (peu importe le statut)
            $toutes_factures = FactureVenteDirect::where('vendeur_id', $vendeurId)
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($facture) {
                    return [
                        'id' => $facture->id,
                        'code_facture' => $facture->code_facture,
                        'acheteur' => $facture->acheteur,
                        'total_ttc' => $facture->total_ttc,
                        'created_at' => $facture->created_at,
                        'statut' => $facture->statut,
                        'type' => 'facture'
                    ];
                });

            // TOUS les proformas (peu importe le statut)
            $tous_proformas = Proforma::where('vendeur_id', $vendeurId)
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($proforma) {
                    return [
                        'id' => $proforma->id,
                        'code_facture' => $proforma->code_proforma,
                        'acheteur' => $proforma->acheteur,
                        'total_ttc' => $proforma->total_ttc,
                        'created_at' => $proforma->created_at,
                        'date_proforma' => $proforma->date_proforma,
                        'date_validite' => $proforma->date_validite,
                        'mode_paiement' => $proforma->mode_paiement,
                        'statut' => $proforma->statut,
                        'type' => 'proforma'
                    ];
                });

            // TOUS les bons de commande (peu importe le statut)
            $tous_bons_commande = BonCommande::where('vendeur_id', $vendeurId)
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($bonCommande) {
                    return [
                        'id' => $bonCommande->id,
                        'code_facture' => $bonCommande->code_bon_commande,
                        'acheteur' => $bonCommande->acheteur,
                        'total_ttc' => $bonCommande->total_ttc,
                        'created_at' => $bonCommande->created_at,
                        'date_bon_commande' => $bonCommande->date_bon_commande,
                        'date_livraison_souhaitee' => $bonCommande->date_livraison_souhaitee,
                        'statut' => $bonCommande->statut,
                        'type' => 'bon_commande'
                    ];
                });

            // Combiner TOUS les documents, trier par date décroissante
            $en_attente = $toutes_factures->concat($tous_proformas)
                ->concat($tous_bons_commande)
                ->sortByDesc('created_at')
                ->take(10)
                ->values();

            // Récupérer toutes les factures validées des 30 derniers jours
            $date30JoursAvant = Carbon::now()->subDays(30);
            $dernieres_validees = FactureVenteDirect::where('vendeur_id', $vendeurId)
                ->where('statut', 'validée')
                ->where('created_at', '>=', $date30JoursAvant)
                ->orderBy('created_at', 'desc')
                ->get();

            // Top 10 articles vendus ce mois
            $topArticles = DB::table('ligne_facture_vente_directs')
                ->join('facture_vente_directs', 'ligne_facture_vente_directs.facture_vente_direct_id', '=', 'facture_vente_directs.id')
                ->join('articles', 'ligne_facture_vente_directs.article_id', '=', 'articles.id')
                ->where('facture_vente_directs.vendeur_id', $vendeurId)
                ->where('facture_vente_directs.statut', 'validée')
                ->where('facture_vente_directs.created_at', '>=', $debutMois)
                ->select(
                    'articles.nom',
                    DB::raw('SUM(ligne_facture_vente_directs.quantite) as quantite_totale'),
                    DB::raw('SUM(ligne_facture_vente_directs.quantite * ligne_facture_vente_directs.prix_vente_ht) as montant_total')
                )
                ->groupBy('articles.id', 'articles.nom')
                ->orderBy('montant_total', 'desc')
                ->limit(10)
                ->get();

            // Ventes des 7 derniers jours
            $ventes_par_jour = [];
            for ($i = 6; $i >= 0; $i--) {
                $date = Carbon::today()->subDays($i);
                $facturesJour = FactureVenteDirect::where('vendeur_id', $vendeurId)
                    ->where('statut', 'validée')
                    ->whereDate('created_at', $date)
                    ->get();

                $ventes_par_jour[] = [
                    'date' => $date->format('d/m'),
                    'date_complete' => $date->format('Y-m-d'),
                    'nombre_factures' => $facturesJour->count(),
                    'montant' => $facturesJour->sum('total_ttc')
                ];
            }


            return response()->json([
                'vendeur' => [
                    'id' => $vendeur->id,
                    'nom_complet' => ($vendeur->prenom ?? '') . ' ' . ($vendeur->nom ?? ''),
                    'agence' => $vendeur->agence ? [
                        'id' => $vendeur->agence->id,
                        'libelle' => $vendeur->agence->libelle ?? null
                    ] : null
                ],
                'statistiques' => [
                    'factures_jour' => $factures_jour,
                    'montant_jour' => $montant_jour,
                    'factures_mois' => $factures_mois,
                    'montant_mois' => $montant_mois,
                    'factures_confirmees' => $factures_confirmees,
                    'factures_validees' => $factures_validees,
                    'montant_total' => $montant_total,
                    'brouillons' => $brouillons,
                    'en_attente' => $en_attente,
                    'dernieres_validees' => $dernieres_validees,
                    'top_articles' => $topArticles,
                    'ventes_par_jour' => $ventes_par_jour,
                    'repartition_statuts' => $repartition_statuts
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement du tableau de bord vendeur', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'Erreur lors du chargement des données',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}

