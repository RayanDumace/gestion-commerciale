<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LigneBudget extends Model
{
    protected $table = 'lignes_budget';

    protected $fillable = ['uuid', 'budget_uuid', 'compte', 'compte_general', 'intitule', 'nature', 'mode_prevision', 'repartition_mensuelle', 'section_analytique_uuid', 'periode', 'montant_prevu', 'montant_realise'];

    protected $casts = [
        'montant_prevu' => 'float',
        'montant_realise' => 'float',
        'repartition_mensuelle' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid());
    }
}
