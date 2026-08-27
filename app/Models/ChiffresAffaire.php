<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChiffresAffaire extends Model
{
    // 
    protected $fillable = [
        'date', 'client_id', 'commercial_id', 'vendeur_id', 'facturier_id', 'article_id', 'mode_paiement', 'montant',
    ];

    protected $casts = [
        'date' => 'date',
    ];
}