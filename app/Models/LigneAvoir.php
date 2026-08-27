<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneAvoir extends Model
{
    use HasFactory;

    protected $table = 'lignes_avoirs';

    protected $fillable = [
        'avoir_id',
        'article_id',
        'quantite_avoir',
        'type_saisie_retour',
        'multiplicateur_retour',
        'prix_unitaire',
        'prix_unitaire_corrige',
        'montant_ht',
        'taux_tva',
        'taux_tva_corrige',
        'montant_tva',
        'taux_precompte',
        'montant_precompte',
        'pourcentage_remise',
        'selectionne'
    ];

    protected $casts = [
        'quantite_avoir' => 'integer',
        'type_saisie_retour' => 'string',
        'multiplicateur_retour' => 'decimal:2',
        'prix_unitaire' => 'decimal:2',
        'prix_unitaire_corrige' => 'decimal:2',
        'montant_ht' => 'decimal:2',
        'taux_tva' => 'decimal:2',
        'taux_tva_corrige' => 'decimal:2',
        'montant_tva' => 'decimal:2',
        'taux_precompte' => 'decimal:2',
        'montant_precompte' => 'decimal:2',
        'pourcentage_remise' => 'decimal:2',
        'selectionne' => 'boolean'
    ];

    /**
     * Relation avec l'avoir
     */
    public function avoir(): BelongsTo
    {
        return $this->belongsTo(Avoir::class);
    }

    /**
     * Relation avec l'article
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    /**
     * Calculer le montant total de la ligne
     */
    public function getMontantTotalAttribute(): float
    {
        return $this->montant_ht + $this->montant_tva;
    }
}
