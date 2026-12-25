<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AxeAnalytique extends Model
{
    protected $table = 'axes_analytiques';

    protected $fillable = ['uuid', 'societe_uuid', 'code', 'libelle', 'type_axe', 'description', 'plan_code', 'structure_niveaux', 'longueur_code', 'obligatoire', 'report_a_nouveau', 'cloture_automatique', 'actif'];

    protected $casts = ['actif' => 'boolean', 'obligatoire' => 'boolean', 'report_a_nouveau' => 'boolean', 'cloture_automatique' => 'boolean', 'longueur_code' => 'integer'];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid());
    }

    public function sections(): HasMany
    {
        return $this->hasMany(SectionAnalytique::class, 'axe_uuid', 'uuid')->orderBy('code');
    }
}
