<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MarchandiseProduite extends Model
{
    use HasFactory, HasSyncUuid, SoftDeletes, SyncsUuidForeignKeys;

    protected $table = 'marchandises_produites';

    protected $fillable = [
        'numero',
        'ordre_production_id',
        'marchandise_id',
        'quantite_prevue',
        'quantite_produite',
        'cout_prevue',
        'cout_reel',
        'cout_total',
        'temps_prevue_heures',
        'temps_reel_heures',
        'qualite_prevue',
        'qualite_reelle',
        'date_production',
        'operateur_id',
        'notes',
        'created_by',
        'updated_by',

        'updated_by_uuid',
        'created_by_uuid',
        'operateur_uuid',
        'marchandise_uuid',
        'ordre_production_uuid', ];

    protected $casts = [
        'date_production' => 'datetime',
        'quantite_prevue' => 'decimal:2',
        'quantite_produite' => 'decimal:2',
        'cout_prevue' => 'decimal:2',
        'cout_reel' => 'decimal:2',
        'cout_total' => 'decimal:2',
        'temps_prevue_heures' => 'decimal:2',
        'temps_reel_heures' => 'decimal:2',
        'qualite_prevue' => 'decimal:2',
        'qualite_reelle' => 'decimal:2',
    ];

    // Relations
    public function ordreProduction()
    {
        return $this->belongsTo(OrdreProductionMarchandise::class, 'ordre_production_uuid', 'uuid');
    }

    public function marchandise()
    {
        return $this->belongsTo(Marchandise::class, 'marchandise_uuid', 'uuid');
    }

    public function operateur()
    {
        return $this->belongsTo(User::class, 'operateur_uuid', 'uuid');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_uuid', 'uuid');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by_uuid', 'uuid');
    }

    public function ecrituresComptables()
    {
        return $this->hasMany(EcritureComptableProduction::class, 'marchandise_produite_uuid', 'uuid')
            ->where('type_production', 'marchandise');
    }

    // Scopes
    public function scopeParDate($query, $dateDebut, $dateFin = null)
    {
        if ($dateFin) {
            return $query->whereBetween('date_production', [$dateDebut, $dateFin]);
        }

        return $query->whereDate('date_production', $dateDebut);
    }

    public function scopeParMarchandise($query, $marchandiseId)
    {
        return $query->where('marchandise_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('marchandises', $marchandiseId));
    }

    public function scopeParOperateur($query, $operateurId)
    {
        return $query->where('operateur_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('users', $operateurId));
    }

    public function scopeParQualite($query, $qualiteMin, $qualiteMax = null)
    {
        if ($qualiteMax) {
            return $query->whereBetween('qualite_reelle', [$qualiteMin, $qualiteMax]);
        }

        return $query->where('qualite_reelle', '>=', $qualiteMin);
    }

    // Accesseurs
    public function getEcartQuantiteAttribute()
    {
        return $this->quantite_produite - $this->quantite_prevue;
    }

    public function getEcartCoutAttribute()
    {
        return $this->cout_reel - $this->cout_prevue;
    }

    public function getEcartTempsAttribute()
    {
        return $this->temps_reel_heures - $this->temps_prevue_heures;
    }

    public function getRendementAttribute()
    {
        if ($this->quantite_prevue <= 0) {
            return 0;
        }

        return ($this->quantite_produite / $this->quantite_prevue) * 100;
    }

    public function getEfficaciteAttribute()
    {
        if ($this->temps_prevue_heures <= 0) {
            return 0;
        }

        return ($this->temps_prevue_heures / $this->temps_reel_heures) * 100;
    }

    public function getCoutUnitaireAttribute()
    {
        if ($this->quantite_produite <= 0) {
            return 0;
        }

        return $this->cout_total / $this->quantite_produite;
    }

    public function getQualiteLabelAttribute()
    {
        if ($this->qualite_reelle >= 95) {
            return 'Excellente';
        }
        if ($this->qualite_reelle >= 85) {
            return 'Bonne';
        }
        if ($this->qualite_reelle >= 75) {
            return 'Moyenne';
        }
        if ($this->qualite_reelle >= 60) {
            return 'Faible';
        }

        return 'Très faible';
    }

    public function getQualiteClassAttribute()
    {
        if ($this->qualite_reelle >= 95) {
            return 'bg-green-100 text-green-800';
        }
        if ($this->qualite_reelle >= 85) {
            return 'bg-blue-100 text-blue-800';
        }
        if ($this->qualite_reelle >= 75) {
            return 'bg-yellow-100 text-yellow-800';
        }
        if ($this->qualite_reelle >= 60) {
            return 'bg-orange-100 text-orange-800';
        }

        return 'bg-red-100 text-red-800';
    }

    // Méthodes
    public static function genererNumero()
    {
        $prefix = 'MPR';
        $annee = date('Y');
        $mois = date('m');

        $dernierNumero = self::where('numero', 'like', $prefix.$annee.$mois.'%')
            ->orderBy('numero', 'desc')
            ->value('numero');

        if ($dernierNumero) {
            $sequence = intval(substr($dernierNumero, -4)) + 1;
        } else {
            $sequence = 1;
        }

        return $prefix.$annee.$mois.str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    public function calculerEcartQuantite()
    {
        return $this->quantite_produite - $this->quantite_prevue;
    }

    public function calculerRendement()
    {
        if ($this->quantite_prevue <= 0) {
            return 0;
        }

        return ($this->quantite_produite / $this->quantite_prevue) * 100;
    }

    public function calculerEfficacite()
    {
        if ($this->temps_prevue_heures <= 0) {
            return 0;
        }

        return ($this->temps_prevue_heures / $this->temps_reel_heures) * 100;
    }

    public function calculerCoutUnitaire()
    {
        if ($this->quantite_produite <= 0) {
            return 0;
        }

        return $this->cout_total / $this->quantite_produite;
    }

    public function calculerMargeBrute()
    {
        $prixVente = $this->marchandise->prix_vente ?? 0;
        $coutUnitaire = $this->calculerCoutUnitaire();

        return ($prixVente - $coutUnitaire) * $this->quantite_produite;
    }

    public function calculerMargeBrutePourcentage()
    {
        $prixVente = $this->marchandise->prix_vente ?? 0;
        $coutUnitaire = $this->calculerCoutUnitaire();

        if ($prixVente <= 0) {
            return 0;
        }

        return (($prixVente - $coutUnitaire) / $prixVente) * 100;
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'updated_by' => ['uuid' => 'updated_by_uuid', 'table' => 'users'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
            'operateur_id' => ['uuid' => 'operateur_uuid', 'table' => 'users'],
            'marchandise_id' => ['uuid' => 'marchandise_uuid', 'table' => 'marchandises'],
            'ordre_production_id' => ['uuid' => 'ordre_production_uuid', 'table' => 'ordre_production_marchandises'],
        ];
    }
}
