<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Livraison extends Model
{
    use HasFactory;

    protected $table = 'livraisons';

    protected $fillable = [
        'code_livraison',
        'bordereau_id',
        'date_livraison',
        'client_id',
        'facture_id',
        'type_livraison',
        'adresse_livraison',
        'contact_livraison',
        'transporteur_id',
        'date_prevue',
        'heure_prevue',
        'date_debut',
        'date_effective',
        'heure_effective',
        'observations',
        'commentaire_impression',
        'statut',
        'commence_par',
        'termine_par',
        'signature_livreur',
        'signature_client',
        'remarques_livraison',
        'annule_par',
        'date_annulation',
        'motif_annulation'
    ];

    protected $casts = [
        'date_livraison' => 'date',
        'date_prevue' => 'date',
        'date_debut' => 'datetime',
        'date_effective' => 'datetime',
        'date_annulation' => 'datetime',
        'heure_prevue' => 'datetime',
        'heure_effective' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Relation avec le client
     */
    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Relation avec le bordereau
     */
    public function bordereau()
    {
        return $this->belongsTo(BordereauLivraison::class);
    }

    /**
     * Relation avec la facture
     */
    public function facture()
    {
        return $this->belongsTo(FactureVenteDirect::class, 'facture_id');
    }

    /**
     * Relation avec le transporteur
     */
    public function transporteur()
    {
        return $this->belongsTo(Transporteur::class);
    }

    /**
     * Relation avec les articles de la livraison
     */
    public function articles()
    {
        return $this->hasMany(LigneLivraison::class);
    }

    /**
     * Scope pour les livraisons terminées
     */
    public function scopeTerminee($query)
    {
        return $query->where('statut', 'terminee');
    }

    /**
     * Scope pour les livraisons en cours
     */
    public function scopeEnCours($query)
    {
        return $query->where('statut', 'en_cours');
    }

    /**
     * Scope pour les livraisons en préparation
     */
    public function scopeEnPreparation($query)
    {
        return $query->where('statut', 'en_preparation');
    }

    /**
     * Relation avec l'utilisateur qui a commencé la livraison
     */
    public function commenceur()
    {
        return $this->belongsTo(User::class, 'commence_par');
    }

    /**
     * Relation avec l'utilisateur qui a terminé la livraison
     */
    public function termineur()
    {
        return $this->belongsTo(User::class, 'termine_par');
    }

    /**
     * Relation avec l'utilisateur qui a annulé la livraison
     */
    public function annuleur()
    {
        return $this->belongsTo(User::class, 'annule_par');
    }
}
