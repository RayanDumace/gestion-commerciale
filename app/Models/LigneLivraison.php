<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LigneLivraison extends Model
{
    use HasFactory;

    protected $table = 'lignes_livraison';

    protected $fillable = [
        'livraison_id',
        'article_id',
        'quantite',
        'type_unite',
        'conditionnement',
        'statut',
        'remarques'
    ];

    protected $casts = [
        'quantite' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Relation avec la livraison
     */
    public function livraison()
    {
        return $this->belongsTo(Livraison::class);
    }

    /**
     * Relation avec l'article
     */
    public function article()
    {
        return $this->belongsTo(Article::class);
    }
}
