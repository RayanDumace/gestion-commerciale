<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LigneModeleEcriture extends Model
{
    protected $table = 'lignes_modeles_ecritures';

    protected $fillable = ['uuid', 'modele_uuid', 'compte', 'libelle', 'sens', 'montant', 'pourcentage', 'ordre'];

    protected $casts = ['montant' => 'float', 'pourcentage' => 'float', 'ordre' => 'integer'];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->uuid ??= (string) Str::uuid());
    }
}
