<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompteStandard extends Model
{
    protected $table = 'comptes_standards';

    protected $fillable = [
        'plan_standard_id',
        'numero',
        'libelle',
        'type',
        'niveau',
        'parent_numero',
        'collectif',
        'obligatoire'
    ];

    protected $casts = [
        'collectif' => 'boolean',
        'obligatoire' => 'boolean',
    ];

    public function planComptable(): BelongsTo
    {
        return $this->belongsTo(PlanComptable::class, 'plan_standard_id');
    }

    public function parent()
    {
        return $this->belongsTo(CompteStandard::class, 'parent_numero', 'numero')
            ->where('plan_standard_id', $this->plan_standard_id);
    }

    public function enfants()
    {
        return $this->hasMany(CompteStandard::class, 'parent_numero', 'numero')
            ->where('plan_standard_id', $this->plan_standard_id);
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
        return $this->numero . ' - ' . $this->libelle;
    }
}