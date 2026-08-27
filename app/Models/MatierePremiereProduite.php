<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MatierePremiereProduite extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'matieres_premieres_produites';

    protected $fillable = [
        'numero_production',
        'ordre_production_m_p_id',
        'matiere_premiere_id',
        'quantite_produite',
        'quantite_prevue',
        'ecart_quantite',
        'rendement',
        'cout_unitaire',
        'cout_total',
        'temps_production_heures',
        'temps_prevue_heures',
        'ecart_temps',
        'qualite',
        'observations',
        'problemes_rencontres',
        'operateur',
        'atelier',
        'machine',
        'statut_qualite',
        'notes_qualite',
        'date_production'
    ];

    protected $casts = [
        'quantite_produite' => 'decimal:2',
        'quantite_prevue' => 'decimal:2',
        'ecart_quantite' => 'decimal:2',
        'rendement' => 'decimal:2',
        'cout_unitaire' => 'decimal:2',
        'cout_total' => 'decimal:2',
        'temps_production_heures' => 'decimal:2',
        'temps_prevue_heures' => 'decimal:2',
        'ecart_temps' => 'decimal:2',
        'qualite' => 'decimal:2',
        'date_production' => 'datetime'
    ];

    // Relations
    public function ordreProduction()
    {
        return $this->belongsTo(OrdreProductionMP::class, 'ordre_production_m_p_id');
    }

    public function matierePremiere()
    {
        return $this->belongsTo(MatierePremiere::class, 'matiere_premiere_id');
    }

    public function ecrituresComptables(): HasMany
    {
        return $this->hasMany(EcritureComptableProduction::class, 'matiere_premiere_produite_id');
    }

    // Scopes
    public function scopeConforme($query)
    {
        return $query->where('statut_qualite', 'conforme');
    }

    public function scopeNonConforme($query)
    {
        return $query->where('statut_qualite', 'non_conforme');
    }

    public function scopeAControler($query)
    {
        return $query->where('statut_qualite', 'a_controler');
    }

    public function scopeParDate($query, $date)
    {
        return $query->whereDate('date_production', $date);
    }

    public function scopeParMatierePremiere($query, $matierePremiereId)
    {
        return $query->where('matiere_premiere_id', $matierePremiereId);
    }

    // Accesseurs
    public function getRendementPourcentageAttribute()
    {
        return $this->rendement ? number_format($this->rendement, 1) . '%' : '-';
    }

    public function getQualitePourcentageAttribute()
    {
        return $this->qualite ? number_format($this->qualite, 1) . '%' : '-';
    }

    public function getStatutQualiteLabelAttribute()
    {
        $labels = [
            'conforme' => 'Conforme',
            'non_conforme' => 'Non conforme',
            'a_controler' => 'À contrôler'
        ];
        return $labels[$this->statut_qualite] ?? $this->statut_qualite;
    }

    public function getStatutQualiteClassAttribute()
    {
        $classes = [
            'conforme' => 'bg-green-100 text-green-800',
            'non_conforme' => 'bg-red-100 text-red-800',
            'a_controler' => 'bg-yellow-100 text-yellow-800'
        ];
        return $classes[$this->statut_qualite] ?? 'bg-gray-100 text-gray-800';
    }

    // Méthodes
    public function calculerEcartQuantite()
    {
        $this->ecart_quantite = $this->quantite_produite - $this->quantite_prevue;
        return $this->ecart_quantite;
    }

    public function calculerEcartTemps()
    {
        $this->ecart_temps = $this->temps_production_heures - $this->temps_prevue_heures;
        return $this->ecart_temps;
    }

    public function calculerRendement()
    {
        if ($this->quantite_prevue > 0) {
            $this->rendement = ($this->quantite_produite / $this->quantite_prevue) * 100;
        }
        return $this->rendement;
    }

    public function calculerCoutTotal()
    {
        if ($this->cout_unitaire && $this->quantite_produite) {
            $this->cout_total = $this->cout_unitaire * $this->quantite_produite;
        }
        return $this->cout_total;
    }

    public function genererNumero()
    {
        $derniereProduction = self::where('numero_production', 'like', 'PROD' . date('Y') . '%')
            ->orderBy('numero_production', 'desc')
            ->first();

        $annee = date('Y');
        $sequence = 1;

        if ($derniereProduction) {
            $derniereSequence = (int) substr($derniereProduction->numero_production, -4);
            $sequence = $derniereSequence + 1;
        }

        return 'PROD' . $annee . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }
}
