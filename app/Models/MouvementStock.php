<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Traits\FiltersByAgency;
use Illuminate\Database\Eloquent\Model;

class MouvementStock extends Model
{
    use FiltersByAgency, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'mouvements_stock';

    protected $fillable = [
        'type',
        'date',
        'numero',
        'article_id',
        'entrepot_id',
        'quantite',
        'prix_unitaire',
        'montant_total_ht',

        'agence_id',
        'agence_uuid',
        'article_uuid', ];

    public function article()
    {
        return $this->syncBelongsTo(Article::class, 'article_uuid', 'article_id');
    }

    public function agence()
    {
        return $this->syncBelongsTo(Agence::class, 'agence_uuid', 'agence_id');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
        ];
    }
}
