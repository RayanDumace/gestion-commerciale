<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LigneOrdreProductionMarchandise extends Model
{
    use HasFactory, HasSyncUuid, ResolvesSyncRelationKeys, SoftDeletes, SyncsUuidForeignKeys;

    protected $table = 'ligne_ordre_production_marchandises';

    protected $fillable = [
        'ordre_production_marchandise_id',
        'composant_id',
        'composant_uuid',
        'composant_type', // 'mp' ou 'marchandise'
        'quantite_requise',
        'quantite_consommee',
        'unite',
        'cout_prevue',
        'cout_reel',
        'notes',

        'ordre_production_marchandise_uuid', ];

    protected $casts = [
        'quantite_requise' => 'decimal:2',
        'quantite_consommee' => 'decimal:2',
        'cout_prevue' => 'decimal:2',
        'cout_reel' => 'decimal:2',
    ];

    // Relations
    public function ordreProduction()
    {
        return $this->belongsTo(OrdreProductionMarchandise::class, 'ordre_production_marchandise_uuid', 'uuid');
    }

    public function matierePremiere()
    {
        return $this->syncBelongsTo(MatierePremiere::class, 'composant_uuid', 'composant_id');
    }

    public function marchandise()
    {
        return $this->syncBelongsTo(Marchandise::class, 'composant_uuid', 'composant_id');
    }

    public function composant()
    {
        if ($this->composant_type === 'mp' || $this->composant_type === 'matiere_premiere') {
            return $this->matierePremiere();
        }

        return $this->marchandise();
    }

    // Accesseurs
    public function getComposantNomAttribute()
    {
        if ($this->composant_type === 'mp') {
            return $this->matierePremiere?->nom;
        } else {
            return $this->marchandise?->libelle;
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

    protected function uuidForeignKeyMap(): array
    {
        return [
            'ordre_production_marchandise_id' => ['uuid' => 'ordre_production_marchandise_uuid', 'table' => 'ordre_production_marchandises'],
            'composant_id' => [
                'uuid' => 'composant_uuid',
                'table' => in_array($this->composant_type, ['mp', 'matiere_premiere'], true)
                    ? 'matieres_premieres'
                    : 'marchandises',
            ],
        ];
    }
}
