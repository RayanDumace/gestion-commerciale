<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LigneOrdreProductionMarchandise extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'ligne_ordre_production_marchandises';

    protected $fillable = [
        'ordre_production_marchandise_id',
        'composant_id',
        'composant_type', // 'mp' ou 'marchandise'
        'quantite_requise',
        'quantite_consommee',
        'unite',
        'cout_prevue',
        'cout_reel',
        'notes'
    ];

    protected $casts = [
        'quantite_requise' => 'decimal:2',
        'quantite_consommee' => 'decimal:2',
        'cout_prevue' => 'decimal:2',
        'cout_reel' => 'decimal:2'
    ];

    // Relations
    public function ordreProduction()
    {
        return $this->belongsTo(OrdreProductionMarchandise::class, 'ordre_production_marchandise_id');
    }

    public function matierePremiere()
    {
        return $this->belongsTo(MatierePremiere::class, 'composant_id')->where('composant_type', 'mp');
    }

    public function marchandise()
    {
        return $this->belongsTo(Marchandise::class, 'composant_id')->where('composant_type', 'marchandise');
    }

    public function composant()
    {
        if ($this->composant_type === 'mp') {
            return $this->belongsTo(MatierePremiere::class, 'composant_id');
        } else {
            return $this->belongsTo(Marchandise::class, 'composant_id');
        }
    }

    // Accesseurs
    public function getComposantNomAttribute()
    {
        if ($this->composant_type === 'mp') {
            return $this->matierePremiere?->nom;
        } else {
            return $this->marchandise?->nom;
        }
    }

    public function getComposantCodeAttribute()
    {
        if ($this->composant_type === 'mp') {
            return $this->matierePremiere?->code;
        } else {
            return $this->marchandise?->code;
        }
    }

    public function getComposantUniteAttribute()
    {
        if ($this->composant_type === 'mp') {
            return $this->matierePremiere?->unite;
        } else {
            return $this->marchandise?->unite;
        }
    }

    public function getEcartQuantiteAttribute()
    {
        return $this->quantite_consommee - $this->quantite_requise;
    }

    public function getEcartCoutAttribute()
    {
        return $this->cout_reel - $this->cout_prevue;
    }

    public function getCoutTotalAttribute()
    {
        return $this->quantite_consommee * $this->cout_reel;
    }
}
