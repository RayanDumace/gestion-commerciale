<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompteStandard extends Model
{
    use HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'comptes_standards';

    protected $fillable = [
        'plan_standard_id',
        'numero',
        'libelle',
        'type',
        'niveau',
        'parent_numero',
        'collectif',
        'obligatoire',
        'created_by',
        'plan_standard_uuid',
        'reporter_solde',
        'saisie_analytique',
        'categorie_comptable_uuid',
    ];

    protected $casts = [
        'collectif' => 'boolean',
        'obligatoire' => 'boolean',
        'reporter_solde' => 'boolean',
        'saisie_analytique' => 'boolean',
        'created_by' => 'integer',
    ];

    public function planComptable(): BelongsTo
    {
        return $this->belongsTo(PlanComptable::class, 'plan_standard_uuid', 'uuid');
    }

    public function categorieComptable(): BelongsTo
    {
        return $this->belongsTo(CategorieComptable::class, 'categorie_comptable_uuid', 'uuid');
    }

    public function parent()
    {
        return $this->belongsTo(CompteStandard::class, 'parent_numero', 'numero')
            ->where('plan_standard_uuid', UuidForeignKeyResolver::uuidForId('plans_comptables_standards', $this->plan_standard_id));
    }

    public function enfants()
    {
        return $this->hasMany(CompteStandard::class, 'parent_numero', 'numero')
            ->where('plan_standard_uuid', UuidForeignKeyResolver::uuidForId('plans_comptables_standards', $this->plan_standard_id));
    }

    public function scopeParType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeActifs($query)
    {
        return $query->where('actif', true);
    }

    public function scopeCollectifs($query)
    {
        return $query->where('collectif', true);
    }

    public function getCompteCompletAttribute()
    {
        return $this->numero.' - '.$this->libelle;
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'plan_standard_id' => ['uuid' => 'plan_standard_uuid', 'table' => 'plans_comptables_standards'],
        ];
    }
}
