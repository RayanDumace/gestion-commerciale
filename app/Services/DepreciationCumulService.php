<?php

namespace App\Services;

use App\Models\Depreciation;
use App\Models\LigneDepreciation;

class DepreciationCumulService
{
    /**
     * Montant de dépréciation cumulé (validé, net des reprises) par article.
     *
     * @return array<int, float>
     */
    public function parArticle(?int $entrepotId = null, ?string $dateLimite = null): array
    {
        $lignes = LigneDepreciation::query()
            ->with(['depreciation' => fn ($query) => $query->select('id', 'uuid', 'nature', 'statut', 'entrepot_id', 'date_constat')])
            ->whereHas('depreciation', function ($query) use ($entrepotId, $dateLimite): void {
                $query->where('statut', Depreciation::STATUT_VALIDEE);

                if ($entrepotId !== null) {
                    $query->where('entrepot_id', $entrepotId);
                }

                if ($dateLimite !== null) {
                    $query->whereDate('date_constat', '<=', $dateLimite);
                }
            })
            ->get();

        $cumul = [];

        foreach ($lignes as $ligne) {
            $depreciation = $ligne->depreciation;

            if (! $depreciation) {
                continue;
            }

            $articleId = (int) $ligne->article_id;
            $signe = $depreciation->nature === Depreciation::NATURE_REPRISE ? -1 : 1;
            $cumul[$articleId] = ($cumul[$articleId] ?? 0) + ($signe * (float) $ligne->montant_depreciation);
        }

        return array_map(fn (float $montant): float => round($montant, 2), $cumul);
    }
}
