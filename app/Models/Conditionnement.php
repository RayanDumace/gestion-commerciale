<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Conditionnement extends Model
{
    use HasFactory, HasSyncUuid, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'conditionnements';

    protected $fillable = [
        'conditionnement',
        'libelle',
        'multiplicateur',
        'sous_conditionnement_id',
        'sous_conditionnement_uuid',
        'description',
        'actif',
    ];

    protected $casts = [
        'actif' => 'boolean',
        'multiplicateur' => 'decimal:4',
        'sous_conditionnement_id' => 'integer',
    ];

    protected function uuidForeignKeyMap(): array
    {
        return [
            'sous_conditionnement_id' => [
                'uuid' => 'sous_conditionnement_uuid',
                'table' => 'conditionnements',
            ],
        ];
    }

    protected $attributes = [
        'actif' => true,
        'multiplicateur' => 1,
    ];

    /**
     * Scope pour les conditionnements actifs
     */
    public function scopeActif(Builder $query): Builder
    {
        return $query->where('actif', true);
    }

    public function sousConditionnement()
    {
        return $this->syncBelongsTo(self::class, 'sous_conditionnement_uuid', 'sous_conditionnement_id');
    }

    public function conditionnementsParents()
    {
        return $this->syncHasMany(self::class, 'sous_conditionnement_uuid', 'sous_conditionnement_id');
    }

    /**
     * Accesseur pour le libellé formaté
     */
    public function getLibelleFormateAttribute(): string
    {
        return ucfirst(strtolower($this->libelle));
    }
}
