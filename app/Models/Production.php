<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Production extends Model
{
    use HasFactory, HasSyncUuid, SoftDeletes, SyncsUuidForeignKeys;

    protected $table = 'productions';

    protected $fillable = [
        'numero',
        'ordre_production_id',
        'article_id',
        'quantite_produite',
        'date_production',
        'heure_debut',
        'heure_fin',
        'cout_materiaux',
        'cout_main_oeuvre',
        'cout_indirect',
        'cout_total',
        'cout_unitaire',
        'quantite_conforme',
        'quantite_defectueuse',
        'stock_actuel',
        'observations_qualite',
        'entrepot_id',
        'emplacement',
        'statut',
        'responsable_id',
        'notes',
        'valide',
        'date_validation',
        'valide_par',

        'ordre_production_uuid',
        'article_uuid',
        'responsable_uuid',
        'valide_par_uuid', ];

    protected $casts = [
        'date_production' => 'date',
        'heure_debut' => 'datetime:H:i',
        'heure_fin' => 'datetime:H:i',
        'cout_materiaux' => 'decimal:2',
        'cout_main_oeuvre' => 'decimal:2',
        'cout_indirect' => 'decimal:2',
        'cout_total' => 'decimal:2',
        'cout_unitaire' => 'decimal:2',
        'quantite_produite' => 'decimal:3',
        'quantite_conforme' => 'decimal:3',
        'quantite_defectueuse' => 'decimal:3',
        'stock_actuel' => 'decimal:3',
        'valide' => 'boolean',
        'date_validation' => 'datetime',
    ];

    // Relations
    public function ordreProduction()
    {
        return $this->belongsTo(OrdreProduction::class, 'ordre_production_uuid', 'uuid');
    }

    public function article()
    {
        return $this->belongsTo(Article::class, 'article_uuid', 'uuid');
    }

    // public function entrepot()
    // {
    //     return $this->belongsTo(Entrepot::class, 'entrepot_uuid', 'uuid');
    // }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_uuid', 'uuid');
    }

    public function composants()
    {
        return $this->hasMany(ComposantProduction::class, 'production_uuid', 'uuid');
    }

    // Scopes
    public function scopeEnCours($query)
    {
        return $query->where('statut', 'en_cours');
    }

    public function scopeTermine($query)
    {
        return $query->where('statut', 'termine');
    }

    public function scopeAnnule($query)
    {
        return $query->where('statut', 'annule');
    }

    // Accesseurs
    public function getStatutLabelAttribute()
    {
        $labels = [
            'en_cours' => 'En cours',
            'termine' => 'Terminé',
            'annule' => 'Annulé',
        ];

        return $labels[$this->statut] ?? $this->statut;
    }

    public function getStatutClassAttribute()
    {
        $classes = [
            'en_cours' => 'bg-blue-100 text-blue-800',
            'termine' => 'bg-green-100 text-green-800',
            'annule' => 'bg-red-100 text-red-800',
        ];

        return $classes[$this->statut] ?? 'bg-gray-100 text-gray-800';
    }

    public function getProgressionAttribute()
    {
        if ($this->quantite_produite <= 0) {
            return 0;
        }

        return min(($this->quantite_conforme / $this->quantite_produite) * 100, 100);
    }

    // Mutateurs pour calculer automatiquement les coûts
    public function setCoutMateriauxAttribute($value)
    {
        $this->attributes['cout_materiaux'] = $value;
        $this->calculerCouts();
    }

    public function setCoutMainOeuvreAttribute($value)
    {
        $this->attributes['cout_main_oeuvre'] = $value;
        $this->calculerCouts();
    }

    public function setCoutIndirectAttribute($value)
    {
        $this->attributes['cout_indirect'] = $value;
        $this->calculerCouts();
    }

    public function setQuantiteProduiteAttribute($value)
    {
        $this->attributes['quantite_produite'] = $value;
        $this->calculerCouts();
    }

    private function calculerCouts()
    {
        $coutTotal = ($this->cout_materiaux ?? 0) + ($this->cout_main_oeuvre ?? 0) + ($this->cout_indirect ?? 0);
        $this->attributes['cout_total'] = $coutTotal;

        if ($this->quantite_produite > 0) {
            $this->attributes['cout_unitaire'] = $coutTotal / $this->quantite_produite;
        } else {
            $this->attributes['cout_unitaire'] = 0;
        }
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'ordre_production_id' => ['uuid' => 'ordre_production_uuid', 'table' => 'ordres_production'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
            'responsable_id' => ['uuid' => 'responsable_uuid', 'table' => 'users'],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users'],
        ];
    }
}
