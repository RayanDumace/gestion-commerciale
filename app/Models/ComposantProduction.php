<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ComposantProduction extends Model
{
    use HasFactory;

    protected $table = 'composants_production';

    protected $fillable = [
        'production_id',
        'article_id',
        'quantite_necessaire',
        'quantite_consommee',
        'cout_unitaire',
        'cout_total'
    ];

    protected $casts = [
        'quantite_necessaire' => 'decimal:2',
        'quantite_consommee' => 'decimal:2',
        'cout_unitaire' => 'decimal:2',
        'cout_total' => 'decimal:2',
    ];

    // Relations
    public function production()
    {
        return $this->belongsTo(Production::class);
    }

    public function article()
    {
        return $this->belongsTo(Article::class);
    }

    // Accesseurs
    public function getStockDisponibleAttribute()
    {
        // TODO: Implémenter la logique de stock
        return 0;
    }

    public function getProgressionConsommationAttribute()
    {
        if ($this->quantite_necessaire <= 0) return 0;
        return min(($this->quantite_consommee / $this->quantite_necessaire) * 100, 100);
    }

    public function getDisponibiliteAttribute()
    {
        return $this->stock_disponible >= $this->quantite_necessaire;
    }
}
