<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneInventaire extends Model
{
    use HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $fillable = [
        'inventaire_id',
        'article_id',
        'entrepot_id',
        'stock_theorique',
        'stock_reel',
        'ecart',
        'prix_unitaire',
        'valeur_ecart',
        'unite',
        'conforme',

        'entrepot_uuid',
        'article_uuid',
        'inventaire_uuid', ];

    protected $casts = [
        'stock_theorique' => 'decimal:2',
        'stock_reel' => 'decimal:2',
        'ecart' => 'decimal:2',
        'prix_unitaire' => 'decimal:2',
        'valeur_ecart' => 'decimal:2',
        'conforme' => 'boolean',
    ];

    public function inventaire(): BelongsTo
    {
        return $this->syncBelongsTo(Inventaire::class, 'inventaire_uuid', 'inventaire_id');
    }

    public function article(): BelongsTo
    {
        return $this->syncBelongsTo(Article::class, 'article_uuid', 'article_id');
    }

    public function entrepot(): BelongsTo
    {
        return $this->syncBelongsTo(Agence::class, 'entrepot_uuid', 'entrepot_id');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
            'inventaire_id' => ['uuid' => 'inventaire_uuid', 'table' => 'inventaires'],
        ];
    }
}
