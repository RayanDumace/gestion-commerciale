<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategorieComptable extends Model
{
    use HasSyncUuid;

    protected $table = 'categorie_comptables';

    protected $fillable = [
        'code',
        'libelle',
        'nature',
        'compte_base_numero',
        'reporter_solde',
        'saisie_analytique',
        'is_system',
        'is_active',
    ];

    protected $casts = [
        'reporter_solde' => 'boolean',
        'saisie_analytique' => 'boolean',
        'is_system' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function compteBase(): BelongsTo
    {
        return $this->belongsTo(CompteStandard::class, 'compte_base_numero', 'numero');
    }

    public function comptes(): HasMany
    {
        return $this->hasMany(CompteStandard::class, 'categorie_comptable_uuid', 'uuid');
    }
}
