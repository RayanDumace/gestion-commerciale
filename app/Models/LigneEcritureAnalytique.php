<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LigneEcritureAnalytique extends Model
{
    protected $table = 'lignes_ecritures_analytiques';

    protected $fillable = ['uuid', 'ligne_ecriture_uuid', 'ecriture_uuid', 'axe_uuid', 'section_analytique_uuid', 'montant', 'pourcentage', 'sens', 'libelle', 'date_ecriture'];

    protected $casts = ['montant' => 'float', 'pourcentage' => 'float', 'date_ecriture' => 'date'];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid());
    }
}
