<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Conditionnement extends Model
{
    use HasFactory;

    protected $table = 'conditionnements';

    protected $fillable = [
        'libelle',
        'description',
        'actif'
    ];

    protected $casts = [
        'actif' => 'boolean',
    ];

    protected $attributes = [
        'actif' => true,
    ];

    /**
     * Scope pour les conditionnements actifs
     */
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    /**
     * Accesseur pour le libellé formaté
     */
    public function getLibelleFormateAttribute()
    {
        return ucfirst(strtolower($this->libelle));
    }
}
