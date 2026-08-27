<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneOrdreProduction extends Model
{
    use HasFactory;

    protected $table = 'lignes_ordre_production';

    protected $fillable = [
        'ordre_production_id',
        'matiere_premiere_id',
        'quantite_requise',
        'quantite_consommee',
        'unite'
    ];

    protected $casts = [
        'quantite_requise' => 'decimal:2',
        'quantite_consommee' => 'decimal:2',
    ];

    public function ordreProduction(): BelongsTo
    {
        return $this->belongsTo(OrdreProduction::class, 'ordre_production_id');
    }

    public function matierePremiere(): BelongsTo
    {
        return $this->belongsTo(MatierePremiere::class, 'matiere_premiere_id');
    }

    public function getQuantiteRestante()
    {
        return $this->quantite_requise - $this->quantite_consommee;
    }

    public function isComplete()
    {
        return $this->quantite_consommee >= $this->quantite_requise;
    }
}
