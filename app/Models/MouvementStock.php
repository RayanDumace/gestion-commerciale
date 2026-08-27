<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\FiltersByAgency;

class MouvementStock extends Model
{
    use FiltersByAgency;

    protected $table = 'mouvements_stock';

    protected $fillable = [
        'type',
        'date',
        'numero',
        'article_id',
        'entrepot_id',
        'quantite',
        'prix_unitaire',
        'montant_total_ht'
    ];

    public function article()
    {
        return $this->belongsTo(Article::class);
    }

    public function agence()
    {
        return $this->belongsTo(Agence::class, 'agence_id');
    }
}
