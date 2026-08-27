<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LigneBordereauLivraison extends Model
{
    use HasFactory;

    protected $table = 'lignes_bordereau_livraison';

    protected $fillable = [
        'bordereau_livraison_id',
        'article_id',
        'quantite_commande',
        'quantite_livree',
        'quantite_partielle',
        'type_unite', // piece ou pack
        'prix_unitaire',
        'taux_tva',
        'montant_ht',
        'montant_tva',
        'montant_precompte',
        'montant_ttc'
    ];

    protected $casts = [
        'quantite_commande' => 'integer',
        'quantite_livree' => 'integer',
        'quantite_partielle' => 'integer',
        'prix_unitaire' => 'decimal:2',
        'taux_tva' => 'decimal:2',
        'montant_ht' => 'decimal:2',
        'montant_tva' => 'decimal:2',
        'montant_precompte' => 'decimal:2',
        'montant_ttc' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Relation avec le bordereau de livraison
     */
    public function bordereauLivraison()
    {
        return $this->belongsTo(BordereauLivraison::class);
    }

    /**
     * Relation avec l'article
     */
    public function article()
    {
        return $this->belongsTo(Article::class);
    }
}
