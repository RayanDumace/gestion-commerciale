<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Model;

class JournalComptable extends Model
{
    use HasSyncUuid;

    protected $table = 'journal_comptables';

    protected $fillable = [
        'code',
        'libelle',
        'type',
        'compte_contrepartie',
        'mode_contrepartie',
        'compte_tresorerie',
        'prefixe_piece',
        'prochain_numero',
        'numerotation',
        'saisie_analytique',
        'rapprochement',
        'compte_rapprochement',
        'rapprochement_sur',
        'description',
        'is_system',
        'is_active',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'is_active' => 'boolean',
        'saisie_analytique' => 'boolean',
        'rapprochement' => 'boolean',
        'prochain_numero' => 'integer',
        'mode_contrepartie' => 'string',
        'numerotation' => 'string',
    ];
}
