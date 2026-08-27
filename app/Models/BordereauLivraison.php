<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use App\Traits\FiltersByAgency;

class BordereauLivraison extends Model
{
    use HasFactory, FiltersByAgency;

    /**
     * Boot method pour écouter les changements de statut
     */
    protected static function boot()
    {
        parent::boot();

        // Observer la mise à jour du statut
        static::updated(function ($bordereau) {
            // Si le statut vient d'être changé en "livre"
            if ($bordereau->isDirty('statut') && $bordereau->statut === 'livre') {
                // Mettre à jour le statut du bon de commande associé en "valide"
                if ($bordereau->bon_commande_id) {
                    $bonCommande = $bordereau->bonCommande;
                    if ($bonCommande && !in_array($bonCommande->statut, ['valide', 'validee', 'annule', 'annulee'])) {
                        $bonCommande->update(['statut' => 'valide']);
                        Log::info('Statut du bon de commande mis à jour automatiquement en "valide" après livraison du bordereau', [
                            'bon_commande_id' => $bonCommande->id,
                            'code_bon_commande' => $bonCommande->code_bon_commande,
                            'bordereau_id' => $bordereau->id,
                            'numero_bordereau' => $bordereau->numero_bordereau
                        ]);
                    }
                }
            }
        });
    }

    protected $table = 'bordereaux_livraison';

    protected $fillable = [
        'numero_bordereau',
        'date_bordereau',
        'client_id',
        'agence_id',
        'facture_id',
        'bon_commande_id',
        'facture_normale_id',
        'facture_vente_direct_id',
        'type_document',
        'adresse_livraison',
        'contact_livraison',
        'total_articles',
        'montant_ht',
        'montant_tva',
        'montant_precompte',
        'montant_ttc',
        'transporteur_id',
        'date_livraison_prevue',
        'heure_livraison',
        'observations',
        'commentaire_impression',
        'statut',
        'cree_par',
        'valide_par',
        'date_validation',
        'annule_par',
        'date_annulation',
        'motif_annulation'
    ];

    protected $casts = [
        'date_bordereau' => 'date',
        'date_livraison_prevue' => 'date',
        'heure_livraison' => 'datetime',
        'date_validation' => 'datetime',
        'date_annulation' => 'datetime',
        'total_articles' => 'integer',
        'montant_ht' => 'decimal:2',
        'montant_tva' => 'decimal:2',
        'montant_precompte' => 'decimal:2',
        'montant_ttc' => 'decimal:2',
        'facture_vente_direct_id' => 'integer',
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
     * Relation avec l'agence
     */
    public function agence()
    {
        return $this->belongsTo(Agence::class);
    }

    /**
     * Relation avec la facture vente directe
     */
    public function facture()
    {
        return $this->belongsTo(FactureVenteDirect::class, 'facture_id');
    }

    /**
     * Relation avec le bon de commande
     */
    public function bonCommande()
    {
        return $this->belongsTo(BonCommande::class, 'bon_commande_id');
    }

    /**
     * Relation avec la facture normale
     */
    public function factureNormale()
    {
        return $this->belongsTo(Facture::class, 'facture_normale_id');
    }

    /**
     * Relation avec la facture vente directe
     */
    public function factureVenteDirecte()
    {
        return $this->belongsTo(\App\Models\FactureVenteDirect::class, 'facture_vente_direct_id');
    }

    /**
     * Obtenir le document source (peu importe le type)
     */
    public function getDocumentSourceAttribute()
    {
        switch ($this->type_document) {
            case 'facture_vente_directe':
                return $this->factureVenteDirecte;
            case 'bon_commande':
                return $this->bonCommande;
            case 'facture_normale':
                return $this->factureNormale;
            default:
                return null;
        }
    }

    /**
     * Relation avec le transporteur
     */
    public function transporteur()
    {
        return $this->belongsTo(Transporteur::class);
    }

    /**
     * Relation avec les articles du bordereau
     */
    public function articles()
    {
        return $this->hasMany(LigneBordereauLivraison::class);
    }

    /**
     * Relation avec les livraisons
     */
    public function livraisons()
    {
        return $this->hasMany(Livraison::class, 'bordereau_id');
    }

    /**
     * Relation avec l'utilisateur qui a créé le bordereau
     */
    public function creeur()
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    /**
     * Relation avec l'utilisateur qui a validé
     */
    public function valideur()
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    /**
     * Relation avec l'utilisateur qui a annulé
     */
    public function annuleur()
    {
        return $this->belongsTo(User::class, 'annule_par');
    }

    /**
     * Scope pour les bordereaux validés
     */
    public function scopeValide($query)
    {
        return $query->where('statut', 'valide');
    }

    /**
     * Scope pour les bordereaux en attente
     */
    public function scopeEnAttente($query)
    {
        return $query->where('statut', 'en_attente');
    }
}
