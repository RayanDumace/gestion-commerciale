<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Model;

class LigneEntreeStock extends Model
{
    use HasFactory;

    protected $table = 'lignes_entree_stock';

    protected $fillable = [
        'entree_stock_id',
        'article_id',
        'categorie_id',
        'entrepot_id',
        'production_id',
        'quantite',
        'unite',
        'prix_achat',
        'montant_total_ht',
        'date_peremption'
    ];

    public function article()
    {
        return $this->belongsTo(Article::class);
    }

    public function categorie()
    {
        return $this->belongsTo(CategorieArticle::class);
    }

    public function entrepot()
    {
        return $this->belongsTo(Agence::class, 'entrepot_id');
    }

    public function entree()
    {
        return $this->belongsTo(EntreeStock::class, 'entree_stock_id');
    }

    public function production()
    {
        return $this->belongsTo(Production::class);
    }
}
