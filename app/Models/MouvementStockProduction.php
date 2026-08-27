<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MouvementStockProduction extends Model
{
    use HasFactory;

    protected $table = 'mouvements_stock_production';

    protected $fillable = [
        'article_id',
        'entrepot_id',
        'emplacement',
        'type_mouvement',
        'quantite',
        'quantite_avant',
        'quantite_apres',
        'cout_unitaire',
        'valeur_mouvement',
        'reference',
        'motif',
        'description',
        'utilisateur_id',
        'date_mouvement'
    ];

    protected $casts = [
        'quantite' => 'decimal:3',
        'quantite_avant' => 'decimal:3',
        'quantite_apres' => 'decimal:3',
        'cout_unitaire' => 'decimal:2',
        'valeur_mouvement' => 'decimal:2',
        'date_mouvement' => 'datetime',
    ];

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_id');
    }

    // public function entrepot(): BelongsTo
    // {
    //     return $this->belongsTo(Entrepot::class, 'entrepot_id');
    // }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'utilisateur_id');
    }

    public function getTypeMouvementLabel()
    {
        return match ($this->type_mouvement) {
            'entree' => 'Entrée',
            'sortie' => 'Sortie',
            'transfert' => 'Transfert',
            'ajustement' => 'Ajustement',
            default => 'Inconnu'
        };
    }

    public function isEntree()
    {
        return $this->type_mouvement === 'entree';
    }

    public function isSortie()
    {
        return $this->type_mouvement === 'sortie';
    }
}
