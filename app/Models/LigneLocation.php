<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneLocation extends Model
{
    use HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $fillable = [
        'location_id',
        'article_id',
        'nom',
        'description',
        'quantite',
        'unite',
        'type_unite',
        'multiplicateur',
        'type_article_location',
        'base_facturation',
        'duree_facturee',
        'prix_unitaire_ht',
        'remise',
        'taux_tva',
        'total_ligne_ht',
        'total_ligne_ttc',
        'qte_sortie',
        'qte_retournee_ok',
        'qte_endommagee',
        'qte_perdue',
        'qte_consommee',
        'statut_retour',

        'location_uuid',
        'article_uuid', ];

    protected $casts = [
        'quantite' => 'decimal:3',
        'multiplicateur' => 'decimal:4',
        'duree_facturee' => 'decimal:2',
        'prix_unitaire_ht' => 'decimal:2',
        'remise' => 'decimal:2',
        'taux_tva' => 'decimal:2',
        'total_ligne_ht' => 'decimal:2',
        'total_ligne_ttc' => 'decimal:2',
        'qte_sortie' => 'decimal:3',
        'qte_retournee_ok' => 'decimal:3',
        'qte_endommagee' => 'decimal:3',
        'qte_perdue' => 'decimal:3',
        'qte_consommee' => 'decimal:3',
    ];

    public function location(): BelongsTo
    {
        return $this->syncBelongsTo(Location::class, 'location_uuid', 'location_id');
    }

    public function article(): BelongsTo
    {
        return $this->syncBelongsTo(Article::class, 'article_uuid', 'article_id');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'location_id' => ['uuid' => 'location_uuid', 'table' => 'locations'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
        ];
    }
}
