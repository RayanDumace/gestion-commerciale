<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'nom',
        'abrege',
        'type',
        'categorie',
        'remise',
        'commercial',
        'transporteur',
        'adresse',
        'ville_id',
        'lieu_de_livraison',
        'telephone',
        'email',
        'nui',
        'rcc',
        'bp',
        'info_libre_facture',
        'mode_livraison',
        'categorie_comptable',
        'solde',
        'delai_echeance',
        'credit',
        'plafond_credit',
        'taux_tva_id',
        'taux_precompte_id',
        'is_export',
        'created_by',
        'updated_by',
        'nom_contact',
        'tel_contact',
        'adresse_contact',
        'mail_contact'
    ];

    protected $casts = [
        'remise' => 'decimal:2',
        'solde' => 'decimal:2',
        'credit' => 'decimal:2',
        'plafond_credit' => 'decimal:2',
        'delai_echeance' => 'integer',
        'is_export' => 'boolean',
    ];

    protected $attributes = [
        'remise' => 0,
        'solde' => 0,
        'credit' => 0,
        'plafond_credit' => 0,
        'delai_echeance' => 30,
        'is_export' => false,
    ];

    /**
     * Relation avec les factures vente direct (ancien système)
     */
    public function factures()
    {
        return $this->hasMany(FactureVenteDirect::class, 'client_id');
    }

    /**
     * Relation avec les factures (nouveau système)
     */
    public function facturesTable()
    {
        return $this->hasMany(Facture::class, 'client_id');
    }

    /**
     * Relation avec le taux de TVA
     */
    public function tauxTva()
    {
        return $this->belongsTo(TauxTva::class, 'taux_tva_id');
    }

    /**
     * Relation avec le taux de précompte
     */
    public function tauxPrecompte()
    {
        return $this->belongsTo(TauxPrecompte::class, 'taux_precompte_id');
    }

    /**
     * Relation avec la ville
     */
    public function ville()
    {
        return $this->belongsTo(Ville::class, 'ville_id');
    }

    /**
     * Relation avec l'utilisateur qui a créé le client
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relation avec l'utilisateur qui a modifié le client
     */
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Accesseur pour le type de client
     */
    public function getTypeLabelAttribute()
    {
        $labels = [
            'societe' => 'Société',
            'commercial' => 'Commercial',
            'comptoire' => 'Comptoire'
        ];

        return $labels[$this->type] ?? $this->type;
    }

    /**
     * Accesseur pour le nom de l'utilisateur créateur
     */
    public function getCreatedByNameAttribute()
    {
        return $this->createdBy ? $this->createdBy->name : null;
    }

    /**
     * Accesseur pour le nom de l'utilisateur modificateur
     */
    public function getUpdatedByNameAttribute()
    {
        return $this->updatedBy ? $this->updatedBy->name : null;
    }

    /**
     * Scope pour filtrer par type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope pour les clients actifs (avec code)
     */
    public function scopeActifs($query)
    {
        return $query->whereNotNull('code');
    }
}
