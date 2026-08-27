<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\FiltersByAgency;

class Magasinier extends Model
{
    use HasFactory, FiltersByAgency;

    protected $table = 'magasiniers';

    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'telephone',
        'matricule',
        'agence_id',
        'statut',
        'role',
        'date_affectation',
        'notes',
    ];

    protected $casts = [
        'date_affectation' => 'date',
    ];

    protected $attributes = [
        'statut' => 'actif',
        'role' => 'magasinier',
    ];

    /**
     * Relation avec l'agence
     */
    public function agence()
    {
        return $this->belongsTo(Agence::class, 'agence_id');
    }

    /**
     * Relation morphOne vers User (authentification)
     */
    public function user()
    {
        return $this->morphOne(User::class, 'authenticatable');
    }

    /**
     * Accesseur pour le nom complet
     */
    public function getNomCompletAttribute()
    {
        return trim($this->nom . ' ' . $this->prenom);
    }

    /**
     * Accesseur pour les initiales
     */
    public function getInitialsAttribute()
    {
        $nom = strtoupper(substr($this->nom, 0, 1));
        $prenom = $this->prenom ? strtoupper(substr($this->prenom, 0, 1)) : '';
        return $nom . $prenom;
    }

    /**
     * Scope pour les magasiniers actifs
     */
    public function scopeActif($query)
    {
        return $query->where('statut', 'actif');
    }

    /**
     * Scope pour filtrer par agence
     */
    public function scopeParAgence($query, $agenceId)
    {
        return $query->where('agence_id', $agenceId);
    }

    /**
     * Scope pour filtrer par statut
     */
    public function scopeParStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }
}
