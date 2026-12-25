<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class VentilationAnalytiqueLigne extends Model
{
    protected $table = 'ventilations_analytiques_lignes';

    protected $fillable = ['uuid', 'ventilation_uuid', 'section_analytique_uuid', 'pourcentage', 'montant_fixe'];

    protected $casts = ['pourcentage' => 'float', 'montant_fixe' => 'float'];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid());
    }
}
