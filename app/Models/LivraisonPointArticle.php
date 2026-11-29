<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LivraisonPointArticle extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'livraison_point_articles';

    protected $fillable = [
        'livraison_point_id',
        'ligne_livraison_id',
        'article_id',
        'quantite',
        'quantite_livree',
        'type_unite',
        'conditionnement',
        'multiplicateur',
        'remarques',

        'livraison_point_uuid',
        'ligne_livraison_uuid',
        'article_uuid', ];

    protected $casts = [
        'quantite' => 'integer',
        'quantite_livree' => 'integer',
        'multiplicateur' => 'decimal:4',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function point(): BelongsTo
    {
        return $this->syncBelongsTo(LivraisonPoint::class, 'livraison_point_uuid', 'livraison_point_id');
    }

    public function ligne(): BelongsTo
    {
        return $this->syncBelongsTo(LigneLivraison::class, 'ligne_livraison_uuid', 'ligne_livraison_id');
    }

    public function article(): BelongsTo
    {
        return $this->syncBelongsTo(Article::class, 'article_uuid', 'article_id');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'livraison_point_id' => ['uuid' => 'livraison_point_uuid', 'table' => 'livraison_points'],
            'ligne_livraison_id' => ['uuid' => 'ligne_livraison_uuid', 'table' => 'lignes_livraison'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
        ];
    }
}
