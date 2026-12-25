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
        'exercice_debut',
        'exercice_fin',
        'ran_journal_uuid', 'ran_journal_code', 'ran_journal_analytique_code', 'ran_compte_ouverture', 'ran_compte_benefice', 'ran_compte_perte', 'ran_compte_report_crediteur', 'ran_compte_report_debiteur', 'ran_compte_attente', 'ran_prefixe_piece', 'ran_libelle', 'ran_actif', 'ran_reprendre_auxiliaires', 'ran_reprendre_analytique',
    ];

    protected $casts = [
        'longueur_compte_general' => 'integer',
        'longueur_compte_analytique' => 'integer',
        'longueur_compte_auxiliaire' => 'integer',
        'monnaie_decimales' => 'integer',
        'monnaie_decimales_active' => 'boolean',
        'exercice_debut' => 'date',
        'exercice_fin' => 'date',
        'ran_actif' => 'boolean',
        'ran_reprendre_auxiliaires' => 'boolean',
        'ran_reprendre_analytique' => 'boolean',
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
            'exercice_debut' => null,
            'exercice_fin' => null,
        ]);
    }
}
