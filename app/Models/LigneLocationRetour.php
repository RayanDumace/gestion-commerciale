<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneLocationRetour extends Model
{
    use HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $fillable = [
        'location_retour_id',
        'ligne_location_id',
        'article_id',
        'nom',
        'qte_attendue',
        'qte_retournee',
        'qte_endommagee',
        'qte_perdue',
        'etat',
        'decision',
        'stock_reintegre',
        'commentaire',

        'location_retour_uuid',
        'ligne_location_uuid',
        'article_uuid', ];

    protected $casts = [
        'qte_attendue' => 'decimal:3',
        'qte_retournee' => 'decimal:3',
        'qte_endommagee' => 'decimal:3',
        'qte_perdue' => 'decimal:3',
        'stock_reintegre' => 'boolean',
    ];

    public function retour(): BelongsTo
    {
        return $this->syncBelongsTo(LocationRetour::class, 'location_retour_uuid', 'location_retour_id');
    }

    public function ligneLocation(): BelongsTo
    {
        return $this->syncBelongsTo(LigneLocation::class, 'ligne_location_uuid', 'ligne_location_id');
    }

    public function article(): BelongsTo
    {
        return $this->syncBelongsTo(Article::class, 'article_uuid', 'article_id');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'location_retour_id' => ['uuid' => 'location_retour_uuid', 'table' => 'location_retours'],
            'ligne_location_id' => ['uuid' => 'ligne_location_uuid', 'table' => 'ligne_locations'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
        ];
    }
}
