<?php

namespace App\Services;

use App\Models\Vendeur;
use App\Models\Commercial;
use App\Models\FactureVenteDirect;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CommissionService
{
    /**
     * Calculer les commissions d'un vendeur pour une période donnée
     */
    public function calculerCommissionsVendeur(Vendeur $vendeur, $dateDebut = null, $dateFin = null)
    {
        if (!$dateDebut) {
            $dateDebut = now()->startOfMonth();
        }
        if (!$dateFin) {
            $dateFin = now()->endOfMonth();
        }

        $ventes = $vendeur->factures()
            ->whereBetween('date_facture', [$dateDebut, $dateFin])
            ->where('statut', '!=', 'annulée')
            ->get();

        $totalCA = $ventes->sum('total_ttc');

        return $this->calculerCommissions($totalCA, $vendeur->commission_base, $vendeur->commission_supplementaire);
    }

    /**
     * Calculer les commissions d'un commercial pour une période donnée
     */
    public function calculerCommissionsCommercial(Commercial $commercial, $dateDebut = null, $dateFin = null)
    {
        if (!$dateDebut) {
            $dateDebut = now()->startOfMonth();
        }
        if (!$dateFin) {
            $dateFin = now()->endOfMonth();
        }

        $ventes = $commercial->factures()
            ->whereBetween('date_facture', [$dateDebut, $dateFin])
            ->where('statut', '!=', 'annulée')
            ->get();

        $totalCA = $ventes->sum('total_ttc');

        return $this->calculerCommissions($totalCA, $commercial->commission_base, $commercial->commission_supplementaire);
    }

    /**
     * Calculer les commissions avec les taux fournis
     */
    private function calculerCommissions($totalCA, $tauxBase, $tauxSupplementaire)
    {
        $commissionBase = ($totalCA * $tauxBase) / 100;
        $commissionSupplementaire = ($totalCA * $tauxSupplementaire) / 100;
        $commissionTotale = $commissionBase + $commissionSupplementaire;

        return [
            'ca_total' => $totalCA,
            'taux_base' => $tauxBase,
            'taux_supplementaire' => $tauxSupplementaire,
            'commission_base' => round($commissionBase, 2),
            'commission_supplementaire' => round($commissionSupplementaire, 2),
            'commission_totale' => round($commissionTotale, 2)
        ];
    }

    /**
     * Calculer les commissions de tous les vendeurs pour une période
     */
    public function calculerCommissionsTousVendeurs($dateDebut = null, $dateFin = null)
    {
        if (!$dateDebut) {
            $dateDebut = now()->startOfMonth();
        }
        if (!$dateFin) {
            $dateFin = now()->endOfMonth();
        }

        $resultats = [];

        $vendeurs = Vendeur::actifs()->get();

        foreach ($vendeurs as $vendeur) {
            $commissions = $this->calculerCommissionsVendeur($vendeur, $dateDebut, $dateFin);

            $resultats[] = [
                'vendeur_id' => $vendeur->id,
                'vendeur_nom' => $vendeur->nom_complet,
                'agence' => $vendeur->agence ? $vendeur->agence->libelle : 'Non assignée',
                'periode' => [
                    'debut' => $dateDebut->format('Y-m-d'),
                    'fin' => $dateFin->format('Y-m-d')
                ],
                'commissions' => $commissions
            ];
        }

        return $resultats;
    }

    /**
     * Calculer les commissions de tous les commerciaux pour une période
     */
    public function calculerCommissionsTousCommerciaux($dateDebut = null, $dateFin = null)
    {
        if (!$dateDebut) {
            $dateDebut = now()->startOfMonth();
        }
        if (!$dateFin) {
            $dateFin = now()->endOfMonth();
        }

        $resultats = [];

        $commerciaux = Commercial::actifs()->get();

        foreach ($commerciaux as $commercial) {
            $commissions = $this->calculerCommissionsCommercial($commercial, $dateDebut, $dateFin);

            $resultats[] = [
                'commercial_id' => $commercial->id,
                'commercial_nom' => $commercial->nom_complet,
                'periode' => [
                    'debut' => $dateDebut->format('Y-m-d'),
                    'fin' => $dateFin->format('Y-m-d')
                ],
                'commissions' => $commissions
            ];
        }

        return $resultats;
    }

    /**
     * Calculer les commissions avec bonus de performance
     */
    public function calculerCommissionsAvecBonus($vendeur, $dateDebut = null, $dateFin = null, $seuilBonus = 120)
    {
        $commissions = $this->calculerCommissionsVendeur($vendeur, $dateDebut, $dateFin);

        // Calculer la réalisation des objectifs
        $realisation = $vendeur->objectif_mensuel > 0 ?
            ($commissions['ca_total'] / $vendeur->objectif_mensuel) * 100 : 0;

        $bonus = 0;
        if ($realisation >= $seuilBonus) {
            $bonus = ($realisation - 100) * 0.01; // 1% par point au-dessus de 100%
            $bonus = $commissions['ca_total'] * ($bonus / 100);
        }

        $commissions['realisation_objectif'] = round($realisation, 1);
        $commissions['bonus_performance'] = round($bonus, 2);
        $commissions['commission_totale_avec_bonus'] = $commissions['commission_totale'] + $bonus;

        return $commissions;
    }

    /**
     * Générer un rapport de commissions détaillé
     */
    public function genererRapportCommissions($dateDebut = null, $dateFin = null)
    {
        if (!$dateDebut) {
            $dateDebut = now()->startOfMonth();
        }
        if (!$dateFin) {
            $dateFin = now()->endOfMonth();
        }

        $commissionsVendeurs = $this->calculerCommissionsTousVendeurs($dateDebut, $dateFin);
        $commissionsCommerciaux = $this->calculerCommissionsTousCommerciaux($dateDebut, $dateFin);

        $totalCommissionsVendeurs = collect($commissionsVendeurs)->sum('commissions.commission_totale');
        $totalCommissionsCommerciaux = collect($commissionsCommerciaux)->sum('commissions.commission_totale');

        return [
            'periode' => [
                'debut' => $dateDebut->format('Y-m-d'),
                'fin' => $dateFin->format('Y-m-d')
            ],
            'resume' => [
                'total_commissions_vendeurs' => round($totalCommissionsVendeurs, 2),
                'total_commissions_commerciaux' => round($totalCommissionsCommerciaux, 2),
                'total_commissions' => round($totalCommissionsVendeurs + $totalCommissionsCommerciaux, 2),
                'nombre_vendeurs' => count($commissionsVendeurs),
                'nombre_commerciaux' => count($commissionsCommerciaux)
            ],
            'vendeurs' => $commissionsVendeurs,
            'commerciaux' => $commissionsCommerciaux
        ];
    }

    /**
     * Calculer les commissions par agence
     */
    public function calculerCommissionsParAgence($dateDebut = null, $dateFin = null)
    {
        if (!$dateDebut) {
            $dateDebut = now()->startOfMonth();
        }
        if (!$dateFin) {
            $dateFin = now()->endOfMonth();
        }

        // Exclure les agences en construction
        $validAgencyIds = \App\Models\Agence::getValidAgencyIds();
        
        $query = Vendeur::with('agence')
            ->selectRaw('
                agence_id,
                COUNT(*) as nombre_vendeurs,
                SUM(chiffre_affaires_actuel) as total_ca,
                AVG(commission_base) as commission_moyenne_base,
                AVG(commission_supplementaire) as commission_moyenne_supplementaire
            ')
            ->whereBetween('date_embauche', [$dateDebut, $dateFin]);
        
        if (!empty($validAgencyIds)) {
            $query->whereIn('agence_id', $validAgencyIds);
        } else {
            $query->whereRaw('1 = 0');
        }
        
        return $query
            ->groupBy('agence_id')
            ->get()
            ->map(function ($stat) {
                $commissionTotale = ($stat->total_ca * $stat->commission_moyenne_base / 100) +
                    ($stat->total_ca * $stat->commission_moyenne_supplementaire / 100);

                return [
                    'agence' => $stat->agence ? $stat->agence->libelle : 'Non assignée',
                    'nombre_vendeurs' => $stat->nombre_vendeurs,
                    'total_ca' => $stat->total_ca,
                    'commission_moyenne_base' => round($stat->commission_moyenne_base, 2),
                    'commission_moyenne_supplementaire' => round($stat->commission_moyenne_supplementaire, 2),
                    'commission_totale' => round($commissionTotale, 2)
                ];
            });
    }

    /**
     * Calculer les commissions par zone géographique
     */
    public function calculerCommissionsParZone($dateDebut = null, $dateFin = null)
    {
        if (!$dateDebut) {
            $dateDebut = now()->startOfMonth();
        }
        if (!$dateFin) {
            $dateFin = now()->endOfMonth();
        }

        return Vendeur::selectRaw('
                zone_geographique,
                COUNT(*) as nombre_vendeurs,
                SUM(chiffre_affaires_actuel) as total_ca,
                AVG(commission_base) as commission_moyenne_base,
                AVG(commission_supplementaire) as commission_moyenne_supplementaire
            ')
            ->whereNotNull('zone_geographique')
            ->groupBy('zone_geographique')
            ->get()
            ->map(function ($stat) {
                $commissionTotale = ($stat->total_ca * $stat->commission_moyenne_base / 100) +
                    ($stat->total_ca * $stat->commission_moyenne_supplementaire / 100);

                return [
                    'zone' => $stat->zone_geographique,
                    'nombre_vendeurs' => $stat->nombre_vendeurs,
                    'total_ca' => $stat->total_ca,
                    'commission_moyenne_base' => round($stat->commission_moyenne_base, 2),
                    'commission_moyenne_supplementaire' => round($stat->commission_moyenne_supplementaire, 2),
                    'commission_totale' => round($commissionTotale, 2)
                ];
            });
    }
}
