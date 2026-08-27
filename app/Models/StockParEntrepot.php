<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\FiltersByAgency;

class StockParEntrepot extends Model
{
    use HasFactory, FiltersByAgency;

    protected $table = 'stocks_par_agence';

    protected $fillable = [
        'article_id',
        'entrepot_id',
        'stock_actuel',
        'stock_min',
        'stock_max',
        'seuil_alerte'
    ];

    protected $casts = [
        'stock_actuel' => 'decimal:3',
        'stock_min' => 'decimal:3',
        'stock_max' => 'decimal:3',
        'seuil_alerte' => 'decimal:3'
    ];

    public function article()
    {
        return $this->belongsTo(Article::class);
    }

    public function entrepot()
    {
        return $this->belongsTo(Agence::class, 'entrepot_id');
    }

    public function agence()
    {
        return $this->belongsTo(Agence::class, 'entrepot_id');
    }

    /**
     * Ajouter du stock à l'entrepôt
     */
    public function ajouterStock($quantite)
    {
        $nouveauStock = $this->stock_actuel + $quantite;
        $this->update([
            'stock_actuel' => $nouveauStock
        ]);
        // Recharger le modèle pour avoir les valeurs à jour
        $this->refresh();
    }

    /**
     * Retirer du stock de l'entrepôt
     */
    public function retirerStock($quantite)
    {
        $nouveauStock = max(0, $this->stock_actuel - $quantite);
        $this->update([
            'stock_actuel' => $nouveauStock
        ]);
    }
}
