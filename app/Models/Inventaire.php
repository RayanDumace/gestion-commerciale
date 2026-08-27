<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inventaire extends Model
{
    protected $fillable = [
        'numero',
        'date_inventaire',
        'entrepot_id',
        'total_articles',
        'articles_comptes',
        'articles_avec_ecarts',
        'total_ecarts',
        'valeur_ecarts',
        'entrees_creees',
        'sorties_creees',
        'statut',
        'valide_par',
        'date_validation',
        'commentaire',
        'created_by',
    ];

    protected $casts = [
        'date_inventaire' => 'date',
        'date_validation' => 'datetime',
        'total_ecarts' => 'decimal:2',
        'valeur_ecarts' => 'decimal:2',
    ];

    public function entrepot(): BelongsTo
    {
        return $this->belongsTo(Agence::class, 'entrepot_id');
    }

    public function valideur(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'valide_par');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LigneInventaire::class);
    }
}
