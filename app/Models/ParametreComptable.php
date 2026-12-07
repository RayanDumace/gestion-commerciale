<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Model;

class ParametreComptable extends Model
{
    use HasSyncUuid;

    protected $table = 'parametre_comptables';

    protected $fillable = [
        'longueur_compte_general',
        'longueur_compte_analytique',
        'longueur_compte_auxiliaire',
        'monnaie_nom',
        'monnaie_sigle',
        'monnaie_code_iso',
        'monnaie_decimales',
        'monnaie_decimales_active',
    ];

    protected $casts = [
        'longueur_compte_general' => 'integer',
        'longueur_compte_analytique' => 'integer',
        'longueur_compte_auxiliaire' => 'integer',
        'monnaie_decimales' => 'integer',
        'monnaie_decimales_active' => 'boolean',
    ];

    public static function current(): self
    {
        return static::query()->first() ?? static::query()->create([
            'longueur_compte_general' => 8,
            'longueur_compte_analytique' => 10,
            'longueur_compte_auxiliaire' => 8,
            'monnaie_nom' => 'Franc CFA',
            'monnaie_sigle' => 'FCFA',
            'monnaie_code_iso' => 'XAF',
            'monnaie_decimales' => 0,
            'monnaie_decimales_active' => false,
        ]);
    }
}
