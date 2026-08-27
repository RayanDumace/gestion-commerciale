<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClotureJournaliere extends Model
{
    protected $table = 'clotures_journalieres';

    protected $fillable = [
        'date_cloture',
        'agence_id',
        'caisse_id',
        'encaissements',
        'decaissements',
        'solde_initial',
        'solde_final',
        'nombre_mouvements',
        'statut',
        'valide_par',
        'date_validation',
        'donnees_factures',
        'donnees_encaissements',
        'donnees_decaissements',
        'mouvements_ids',
        'commentaire',
        'ecarts',
    ];

    protected $casts = [
        'date_cloture' => 'date',
        'encaissements' => 'decimal:2',
        'decaissements' => 'decimal:2',
        'solde_initial' => 'decimal:2',
        'solde_final' => 'decimal:2',
        'donnees_factures' => 'array',
        'donnees_encaissements' => 'array',
        'donnees_decaissements' => 'array',
        'mouvements_ids' => 'array',
        'ecarts' => 'array',
        'date_validation' => 'datetime',
    ];

    /**
     * Relation avec l'agence
     */
    public function agence(): BelongsTo
    {
        return $this->belongsTo(Agence::class);
    }

    /**
     * Relation avec la caisse
     */
    public function caisse(): BelongsTo
    {
        return $this->belongsTo(Caisse::class);
    }

    /**
     * Relation avec l'utilisateur qui a validé
     */
    public function validePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    /**
     * Scope pour les clôtures validées
     */
    public function scopeValidees($query)
    {
        return $query->where('statut', 'validee');
    }

    /**
     * Scope pour les clôtures en attente
     */
    public function scopeEnAttente($query)
    {
        return $query->where('statut', 'en_attente');
    }

    /**
     * Scope pour filtrer par date
     */
    public function scopeParDate($query, $date)
    {
        return $query->whereDate('date_cloture', $date);
    }

    /**
     * Scope pour filtrer par caisse
     */
    public function scopeParCaisse($query, $caisseId)
    {
        return $query->where('caisse_id', $caisseId);
    }

    /**
     * Scope pour filtrer par agence
     */
    public function scopeParAgence($query, $agenceId)
    {
        return $query->where('agence_id', $agenceId);
    }
}
