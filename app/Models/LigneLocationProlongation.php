<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneLocationProlongation extends Model
{
    use HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $fillable = [
        'location_prolongation_id',
        'article_id',
        'nom',
        'description',
        'quantite',
        'unite',
        'type_unite',
        'multiplicateur',
        'type_article_location',
        'prix_unitaire_ht',
        'remise',
        'taux_tva',
        'total_ligne_ht',
        'total_ligne_ttc',

        'location_prolongation_uuid',
        'article_uuid', ];

    protected $casts = [
        'quantite' => 'decimal:3',
        'multiplicateur' => 'decimal:4',
        'prix_unitaire_ht' => 'decimal:2',
        'remise' => 'decimal:2',
        'taux_tva' => 'decimal:2',
        'total_ligne_ht' => 'decimal:2',
        'total_ligne_ttc' => 'decimal:2',
    ];

    public function prolongation(): BelongsTo
    {
        return $this->syncBelongsTo(LocationProlongation::class, 'location_prolongation_uuid', 'location_prolongation_id');
    }

    public function article(): BelongsTo
    {
        return $this->syncBelongsTo(Article::class, 'article_uuid', 'article_id');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'location_prolongation_id' => ['uuid' => 'location_prolongation_uuid', 'table' => 'location_prolongations'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
        ];
    }
}
