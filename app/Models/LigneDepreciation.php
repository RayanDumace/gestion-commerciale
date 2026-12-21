<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneDepreciation extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'ligne_depreciations';

    protected $fillable = [
        'depreciation_id',
        'depreciation_uuid',
        'article_id',
        'article_uuid',
        'quantite',
        'unite',
        'conditionnement',
        'multiplicateur',
        'cmup_unitaire',
        'valeur_brute',
        'taux',
        'montant_depreciation',
        'valeur_nette',
        'observation',
    ];

    protected $casts = [
        'quantite' => 'decimal:3',
        'multiplicateur' => 'decimal:3',
        'cmup_unitaire' => 'decimal:4',
        'valeur_brute' => 'decimal:2',
        'taux' => 'decimal:2',
        'montant_depreciation' => 'decimal:2',
        'valeur_nette' => 'decimal:2',
    ];

    public function depreciation(): BelongsTo
    {
        return $this->syncBelongsTo(Depreciation::class, 'depreciation_uuid', 'depreciation_id');
    }

    public function article(): BelongsTo
    {
        return $this->syncBelongsTo(Article::class, 'article_uuid', 'article_id');
    }

    /**
     * @return array<string, array{uuid: string, table: string}>
     */
    protected function uuidForeignKeyMap(): array
    {
        return [
            'depreciation_id' => ['uuid' => 'depreciation_uuid', 'table' => 'depreciations'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
        ];
    }
}
