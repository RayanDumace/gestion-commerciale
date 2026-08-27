<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConversionBordereauFacture extends Model
{
    protected $table = 'conversions_bordereau_factures';

    protected $fillable = [
        'bordereau_id',
        'facture_id',
        'vendeur_id',
        'mode_paiement_id',
        'agence_id',
        'date_conversion',
        'date_facture',
        'date_echeance',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'remise',
        'conditions_paiement',
        'observations',
        'statut'
    ];

    protected $casts = [
        'date_conversion' => 'date',
        'date_facture' => 'date',
        'date_echeance' => 'date',
        'montant_ht' => 'decimal:2',
        'montant_tva' => 'decimal:2',
        'montant_ttc' => 'decimal:2',
        'remise' => 'decimal:2',
    ];

    /**
     * Relation avec le bordereau
     */
    public function bordereau(): BelongsTo
    {
        return $this->belongsTo(BordereauLivraison::class);
    }

    /**
     * Relation avec la facture (table factures)
     */
    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class);
    }

    /**
     * Relation avec le vendeur
     */
    public function vendeur(): BelongsTo
    {
        return $this->belongsTo(Vendeur::class);
    }

    /**
     * Relation avec le mode de paiement
     */
    public function modePaiement(): BelongsTo
    {
        return $this->belongsTo(ModePaiement::class);
    }

    /**
     * Relation avec l'agence
     */
    public function agence(): BelongsTo
    {
        return $this->belongsTo(Agence::class);
    }
}
