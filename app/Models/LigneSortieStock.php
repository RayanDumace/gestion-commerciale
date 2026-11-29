<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LigneSortieStock extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'lignes_sorties_stock';

    protected $fillable = [
        'sortie_stock_id',
        'article_id',
        'quantite',

        'article_uuid',
        'sortie_stock_uuid', ];

    public function article()
    {
        return $this->syncBelongsTo(Article::class, 'article_uuid', 'article_id');
    }

    public function sortie()
    {
        return $this->syncBelongsTo(SortieStock::class, 'sortie_stock_uuid', 'sortie_stock_id');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
            'sortie_stock_id' => ['uuid' => 'sortie_stock_uuid', 'table' => 'sorties_stock'],
        ];
    }
}
