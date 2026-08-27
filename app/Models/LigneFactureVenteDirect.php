<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneFactureVenteDirect extends Model
{
    protected $fillable = [
        'facture_vente_direct_id',
        'article_id',
        'designation',
        'quantite',
        'unite',
        'prix_pour', // 'piece' ou 'pack' - précise pour quoi est le prix unitaire
        'multiplicateur', // Multiplicateur libre pour convertir/adapter le prix
        'prix_vente_ht',
        'remise',
        'tva',
        'total_ligne_ht',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'total_ligne_ttc'
    ];

    protected $casts = [
        'quantite' => 'decimal:2',
        'prix_pour' => 'string',
        'multiplicateur' => 'decimal:2',
        'prix_vente_ht' => 'decimal:2',
        'remise' => 'decimal:2',
        'tva' => 'decimal:2',
        'total_ligne_ht' => 'decimal:2',
        'montant_ht' => 'decimal:2',
        'montant_tva' => 'decimal:2',
        'montant_ttc' => 'decimal:2',
        'total_ligne_ttc' => 'decimal:2',
    ];

    /**
     * Relation avec la facture
     */
    public function facture(): BelongsTo
    {
        return $this->belongsTo(FactureVenteDirect::class, 'facture_vente_direct_id');
    }

    /**
     * Relation avec l'article
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    /**
     * Calcule le total HT de la ligne
     */
    public function getTotalLigneHTAttribute($value)
    {
        if ($value) {
            return $value;
        }

        $sousTotal = $this->quantite * $this->prix_vente_ht;
        $remise = $sousTotal * ($this->remise / 100);

        return $sousTotal - $remise;
    }

    /**
     * Calcule le total TTC de la ligne
     */
    public function getTotalLigneTTCAttribute($value)
    {
        if ($value) {
            return $value;
        }

        $totalHT = $this->getTotalLigneHTAttribute($value);
        $tva = $totalHT * ($this->tva / 100);

        return $totalHT + $tva;
    }
}