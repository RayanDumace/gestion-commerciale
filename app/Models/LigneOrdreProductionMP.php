<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LigneOrdreProductionMP extends Model
{
    use HasFactory, HasSyncUuid, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'ligne_ordre_production_m_p_s';

    protected $fillable = [
        'ordre_production_m_p_id',
        'composant_id',
        'composant_uuid',
        'composant_type', // 'matiere_premiere' ou 'marchandise'
        'quantite_requise',
        'quantite_consommee',
        'unite',
        'prix_unitaire',
        'cout_total',
        'notes',

        'ordre_production_m_p_uuid', ];

    protected $casts = [
        'quantite_requise' => 'decimal:2',
        'quantite_consommee' => 'decimal:2',
        'prix_unitaire' => 'decimal:2',
        'cout_total' => 'decimal:2',
    ];

    // Relations
    public function ordreProduction()
    {
        return $this->belongsTo(OrdreProductionMP::class, 'ordre_production_m_p_uuid', 'uuid');
    }

    public function composant()
    {
        if ($this->composant_type === 'marchandise') {
            return $this->syncBelongsTo(Marchandise::class, 'composant_uuid', 'composant_id');
        }

        return $this->syncBelongsTo(MatierePremiere::class, 'composant_uuid', 'composant_id');
    }

    // Accesseurs
    public function getQuantiteRestanteAttribute()
    {
        return max(0, $this->quantite_requise - $this->quantite_consommee);
    }

    public function getProgressionConsommationAttribute()
    {
        if ($this->quantite_requise <= 0) {
            return 0;
        }

        return min(100, ($this->quantite_consommee / $this->quantite_requise) * 100);
    }

    public function getEstCompletementConsommeAttribute()
    {
        return $this->quantite_consommee >= $this->quantite_requise;
    }

    // Méthodes
    public function consommer($quantite)
    {
        $nouvelleQuantite = $this->quantite_consommee + $quantite;

        if ($nouvelleQuantite > $this->quantite_requise) {
            throw new \Exception('Quantité de consommation supérieure à la quantité requise');
        }

        $this->update([
            'quantite_consommee' => $nouvelleQuantite,
            'cout_total' => $nouvelleQuantite * $this->prix_unitaire,
        ]);
    }

    public function calculerCoutTotal()
    {
        $this->update([
            'cout_total' => $this->quantite_consommee * $this->prix_unitaire,
        ]);

        return $this->cout_total;
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'ordre_production_m_p_id' => ['uuid' => 'ordre_production_m_p_uuid', 'table' => 'ordre_production_m_p_s'],
            'composant_id' => [
                'uuid' => 'composant_uuid',
                'table' => $this->composant_type === 'marchandise' ? 'marchandises' : 'matieres_premieres',
            ],
        ];
    }
}
