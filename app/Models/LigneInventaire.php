<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneInventaire extends Model
{
    protected $fillable = [
        'inventaire_id',
        'article_id',
        'entrepot_id',
        'stock_theorique',
        'stock_reel',
        'ecart',
        'prix_unitaire',
        'valeur_ecart',
        'unite',
        'conforme',
    ];

    protected $casts = [
        'stock_theorique' => 'decimal:2',
        'stock_reel' => 'decimal:2',
        'ecart' => 'decimal:2',
        'prix_unitaire' => 'decimal:2',
        'valeur_ecart' => 'decimal:2',
        'conforme' => 'boolean',
    ];

    public function inventaire(): BelongsTo
    {
        return $this->belongsTo(Inventaire::class);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function entrepot(): BelongsTo
    {
        return $this->belongsTo(Agence::class, 'entrepot_id');
    }
}
