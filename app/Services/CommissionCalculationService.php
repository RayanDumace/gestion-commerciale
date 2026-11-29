<?php

namespace App\Services;

/**
 * Centralise la formule de commission et le calcul de réalisation d'objectif.
 *
 * Les calculs restent à la volée : aucun montant n'est persisté.
 */
class CommissionCalculationService
{
    /**
     * @return array{
     *     ca_total: float,
     *     taux_base: float,
     *     taux_supplementaire: float,
     *     commission_base: float,
     *     commission_supplementaire: float,
     *     commission_totale: float
     * }
     */
    public function calculer(float $caTotal, float $tauxBase, float $tauxSupplementaire): array
    {
        $commissionBase = ($caTotal * $tauxBase) / 100;
        $commissionSupplementaire = ($caTotal * $tauxSupplementaire) / 100;

        return [
            'ca_total' => round($caTotal, 2),
            'taux_base' => $tauxBase,
            'taux_supplementaire' => $tauxSupplementaire,
            'commission_base' => round($commissionBase, 2),
            'commission_supplementaire' => round($commissionSupplementaire, 2),
            'commission_totale' => round($commissionBase + $commissionSupplementaire, 2),
        ];
    }

    /**
     * Pourcentage de réalisation d'un objectif, arrondi à une décimale.
     */
    public function realisation(float $ca, float $objectif): float
    {
        if ($objectif <= 0) {
            return 0.0;
        }

        return round(($ca / $objectif) * 100, 1);
    }

    /**
     * Palier de performance utilisé par les filtres de la liste des commerciaux.
     * Sans objectif, aucune performance ne peut être évaluée.
     *
     * @return array{code: string, label: string}
     */
    public function palier(float $realisation, ?float $objectif = null): array
    {
        if ($objectif !== null && $objectif <= 0) {
            return ['code' => 'sans_objectif', 'label' => 'Objectif non défini'];
        }

        return match (true) {
            $realisation >= 100 => ['code' => 'objectif_atteint', 'label' => 'Objectif atteint'],
            $realisation >= 80 => ['code' => 'proche_objectif', 'label' => '80 % et plus'],
            $realisation >= 50 => ['code' => 'intermediaire', 'label' => '50 à 79 %'],
            default => ['code' => 'faible', 'label' => 'Moins de 50 %'],
        };
    }
}
