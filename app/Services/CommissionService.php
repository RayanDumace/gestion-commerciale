<?php

namespace App\Services;

use App\Models\Agence;
use App\Models\Commercial;
use App\Models\Vendeur;

/**
 * Service historique des commissions. Les calculs sont délégués aux services
 * dédiés afin d'éviter les divergences entre les tableaux de bord et les rapports.
 */
class CommissionService
{
    public function __construct(
        private readonly CommissionCalculationService $calculateur,
        private readonly PerformanceVentesService $performances,
    ) {}

    /**
     * Calculer les commissions d'un vendeur pour une période donnée.
     *
     * @return array<string, float>
     */
    public function calculerCommissionsVendeur(Vendeur $vendeur, $dateDebut = null, $dateFin = null): array
    {
        [$debut, $fin] = $this->performances->resoudreDates($dateDebut, $dateFin);
        $ventes = $this->performances->collecterVentes($debut, $fin, 'vendeur', $vendeur->id);
        $statistiques = $this->performances->statistiquesVentes($ventes);

        return $this->calculateur->calculer(
            $statistiques['total_ca'],
            (float) $vendeur->commission_base,
            (float) $vendeur->commission_supplementaire,
        );
    }

    /**
     * Calculer les commissions d'un commercial pour une période donnée.
     *
     * @return array<string, float>
     */
    public function calculerCommissionsCommercial(Commercial $commercial, $dateDebut = null, $dateFin = null): array
    {
        [$debut, $fin] = $this->performances->resoudreDates($dateDebut, $dateFin);
        $ventes = $this->performances->collecterVentes($debut, $fin, 'commercial', $commercial->id);
        $statistiques = $this->performances->statistiquesVentes($ventes);

        return $this->calculateur->calculer(
            $statistiques['total_ca'],
            (float) $commercial->commission_base,
            (float) $commercial->commission_supplementaire,
        );
    }

    /**
     * Calculer les commissions de tous les vendeurs pour une période.
     *
     * @return array<int, array<string, mixed>>
     */
    public function calculerCommissionsTousVendeurs($dateDebut = null, $dateFin = null): array
    {
        [$debut, $fin] = $this->performances->resoudreDates($dateDebut, $dateFin);

        $donnees = $this->performances->performances('vendeur', [
            'date_debut' => $debut,
            'date_fin' => $fin,
            'actifs' => true,
        ])['data'];

        return array_map(fn (array $ligne): array => [
            'vendeur_id' => $ligne['id'],
            'vendeur_nom' => $ligne['nom'],
            'agence' => $ligne['agence'],
            'periode' => ['debut' => $debut->format('Y-m-d'), 'fin' => $fin->format('Y-m-d')],
            'commissions' => [
                'ca_total' => $ligne['ca_total'],
                'taux_base' => $ligne['taux_base'],
                'taux_supplementaire' => $ligne['taux_supplementaire'],
                'commission_base' => $ligne['commission_base'],
                'commission_supplementaire' => $ligne['commission_supplementaire'],
                'commission_totale' => $ligne['commission_totale'],
            ],
        ], $donnees);
    }

    /**
     * Calculer les commissions de tous les commerciaux pour une période.
     *
     * @return array<int, array<string, mixed>>
     */
    public function calculerCommissionsTousCommerciaux($dateDebut = null, $dateFin = null): array
    {
        [$debut, $fin] = $this->performances->resoudreDates($dateDebut, $dateFin);

        $donnees = $this->performances->performances('commercial', [
            'date_debut' => $debut,
            'date_fin' => $fin,
            'actifs' => true,
        ])['data'];

        return array_map(fn (array $ligne): array => [
            'commercial_id' => $ligne['id'],
            'commercial_nom' => $ligne['nom'],
            'periode' => ['debut' => $debut->format('Y-m-d'), 'fin' => $fin->format('Y-m-d')],
            'commissions' => [
                'ca_total' => $ligne['ca_total'],
                'taux_base' => $ligne['taux_base'],
                'taux_supplementaire' => $ligne['taux_supplementaire'],
                'commission_base' => $ligne['commission_base'],
                'commission_supplementaire' => $ligne['commission_supplementaire'],
                'commission_totale' => $ligne['commission_totale'],
            ],
        ], $donnees);
    }

    /**
     * Calculer les commissions avec bonus de performance.
     *
     * @return array<string, float>
     */
    public function calculerCommissionsAvecBonus($vendeur, $dateDebut = null, $dateFin = null, $seuilBonus = 120): array
    {
        $commissions = $this->calculerCommissionsVendeur($vendeur, $dateDebut, $dateFin);

        $realisation = $this->calculateur->realisation($commissions['ca_total'], (float) $vendeur->objectif_mensuel);

        $bonus = 0.0;
        if ($realisation >= (float) $seuilBonus) {
            $bonus = ($realisation - 100) * 0.01;
            $bonus = $commissions['ca_total'] * ($bonus / 100);
        }

        $commissions['realisation_objectif'] = $realisation;
        $commissions['bonus_performance'] = round($bonus, 2);
        $commissions['commission_totale_avec_bonus'] = round($commissions['commission_totale'] + $bonus, 2);

        return $commissions;
    }

    /**
     * Générer un rapport de commissions détaillé.
     *
     * @return array<string, mixed>
     */
    public function genererRapportCommissions($dateDebut = null, $dateFin = null): array
    {
        [$debut, $fin] = $this->performances->resoudreDates($dateDebut, $dateFin);

        $commissionsVendeurs = $this->calculerCommissionsTousVendeurs($debut, $fin);
        $commissionsCommerciaux = $this->calculerCommissionsTousCommerciaux($debut, $fin);

        $totalCommissionsVendeurs = collect($commissionsVendeurs)->sum('commissions.commission_totale');
        $totalCommissionsCommerciaux = collect($commissionsCommerciaux)->sum('commissions.commission_totale');

        return [
            'periode' => ['debut' => $debut->format('Y-m-d'), 'fin' => $fin->format('Y-m-d')],
            'resume' => [
                'total_commissions_vendeurs' => round($totalCommissionsVendeurs, 2),
                'total_commissions_commerciaux' => round($totalCommissionsCommerciaux, 2),
                'total_commissions' => round($totalCommissionsVendeurs + $totalCommissionsCommerciaux, 2),
                'nombre_vendeurs' => count($commissionsVendeurs),
                'nombre_commerciaux' => count($commissionsCommerciaux),
            ],
            'vendeurs' => $commissionsVendeurs,
            'commerciaux' => $commissionsCommerciaux,
        ];
    }

    /**
     * Calculer les commissions par agence.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    public function calculerCommissionsParAgence($dateDebut = null, $dateFin = null)
    {
        [$debut, $fin] = $this->performances->resoudreDates($dateDebut, $dateFin);

        $validAgencyIds = Agence::getValidAgencyIds();

        $colonneAgence = UuidForeignKeyResolver::columnFor('vendeurs', 'agence_uuid');

        $query = Vendeur::with('agence')
            ->selectRaw($colonneAgence.',
                COUNT(*) as nombre_vendeurs,
                SUM(chiffre_affaires_actuel) as total_ca,
                AVG(commission_base) as commission_moyenne_base,
                AVG(commission_supplementaire) as commission_moyenne_supplementaire
            ')
            ->whereBetween('date_embauche', [$debut, $fin]);

        if (! empty($validAgencyIds)) {
            $valeursAgence = str_ends_with($colonneAgence, '_uuid')
                ? UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds)
                : UuidForeignKeyResolver::ids('agences', $validAgencyIds);
            $query->whereIn($colonneAgence, $valeursAgence);
        } else {
            $query->whereRaw('1 = 0');
        }

        return $query
            ->groupBy($colonneAgence)
            ->get()
            ->map(function ($stat): array {
                $commission = $this->calculateur->calculer(
                    (float) $stat->total_ca,
                    (float) $stat->commission_moyenne_base,
                    (float) $stat->commission_moyenne_supplementaire,
                );

                return [
                    'agence' => $stat->agence ? $stat->agence->libelle : 'Non assignée',
                    'nombre_vendeurs' => $stat->nombre_vendeurs,
                    'total_ca' => $stat->total_ca,
                    'commission_moyenne_base' => round((float) $stat->commission_moyenne_base, 2),
                    'commission_moyenne_supplementaire' => round((float) $stat->commission_moyenne_supplementaire, 2),
                    'commission_totale' => $commission['commission_totale'],
                ];
            });
    }

    /**
     * Calculer les commissions par zone géographique.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    public function calculerCommissionsParZone($dateDebut = null, $dateFin = null)
    {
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
            ->map(function ($stat): array {
                $commission = $this->calculateur->calculer(
                    (float) $stat->total_ca,
                    (float) $stat->commission_moyenne_base,
                    (float) $stat->commission_moyenne_supplementaire,
                );

                return [
                    'zone' => $stat->zone_geographique,
                    'nombre_vendeurs' => $stat->nombre_vendeurs,
                    'total_ca' => $stat->total_ca,
                    'commission_moyenne_base' => round((float) $stat->commission_moyenne_base, 2),
                    'commission_moyenne_supplementaire' => round((float) $stat->commission_moyenne_supplementaire, 2),
                    'commission_totale' => $commission['commission_totale'],
                ];
            });
    }
}
