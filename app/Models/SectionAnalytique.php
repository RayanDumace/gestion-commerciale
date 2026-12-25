<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SectionAnalytique extends Model
{
    protected $table = 'sections_analytiques';

    protected $fillable = ['uuid', 'axe_uuid', 'parent_uuid', 'societe_uuid', 'code', 'libelle', 'niveau', 'type_section', 'sens', 'report_a_nouveau', 'solde_ouverture', 'accepte_saisie', 'actif'];

    protected $casts = ['actif' => 'boolean', 'report_a_nouveau' => 'boolean', 'accepte_saisie' => 'boolean', 'solde_ouverture' => 'float', 'niveau' => 'integer'];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid());
    }

    public function axe(): BelongsTo
    {
        return $this->belongsTo(AxeAnalytique::class, 'axe_uuid', 'uuid');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_uuid', 'uuid');
    }

    public function enfants(): HasMany
    {
        return $this->hasMany(self::class, 'parent_uuid', 'uuid')->orderBy('code');
    }
}
