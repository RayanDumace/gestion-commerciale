<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TacheArticle extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'tache_articles';

    protected $fillable = [
        'tache_id',
        'tache_uuid',
        'article_id',
        'article_uuid',
        'quantite_prevue',
        'quantite_consommee',
        'quantite_retournee',
        'retourner_en_fin',
        'unite',
        'sortie_stock_id',
        'sortie_stock_uuid',
        'entree_stock_retour_id',
        'entree_stock_retour_uuid',
        'notes',
    ];

    protected $casts = [
        'quantite_prevue' => 'decimal:2',
        'quantite_consommee' => 'decimal:2',
        'quantite_retournee' => 'decimal:2',
        'retourner_en_fin' => 'boolean',
    ];

    public function tache(): BelongsTo
    {
        return $this->syncBelongsTo(TacheProjet::class, 'tache_uuid', 'tache_id');
    }

    public function article(): BelongsTo
    {
        return $this->syncBelongsTo(Article::class, 'article_uuid', 'article_id');
    }

    public function sortieStock(): BelongsTo
    {
        return $this->syncBelongsTo(SortieStock::class, 'sortie_stock_uuid', 'sortie_stock_id');
    }

    public function entreeStockRetour(): BelongsTo
    {
        return $this->syncBelongsTo(EntreeStock::class, 'entree_stock_retour_uuid', 'entree_stock_retour_id');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'tache_id' => ['uuid' => 'tache_uuid', 'table' => 'taches_projet'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
            'sortie_stock_id' => ['uuid' => 'sortie_stock_uuid', 'table' => 'sorties_stock'],
            'entree_stock_retour_id' => ['uuid' => 'entree_stock_retour_uuid', 'table' => 'entrees_stock'],
        ];
    }
}
