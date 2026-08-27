<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LigneSortieStock extends Model
{
    use HasFactory;

    protected $table = 'lignes_sorties_stock';

    protected $fillable = [
        'sortie_stock_id',
        'article_id',
        'quantite'
    ];

    public function article()
    {
        return $this->belongsTo(Article::class);
    }

    public function sortie()
    {
        return $this->belongsTo(SortieStock::class, 'sortie_stock_id');
    }
}