<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class VentilationAnalytique extends Model
{
    protected $table = 'ventilations_analytiques';

    protected $fillable = ['uuid', 'societe_uuid', 'code', 'libelle', 'compte_general', 'axe_uuid', 'type_repartition', 'actif'];

    protected $casts = ['actif' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid());
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(VentilationAnalytiqueLigne::class, 'ventilation_uuid', 'uuid');
    }
}
