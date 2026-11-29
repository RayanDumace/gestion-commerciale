<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CategorieMarchandise extends Model
{
    use HasFactory, HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'categorie_marchandises';

    protected $fillable = [
        'code',
        'libelle',
        'description',
        'categorie_parente_id',
        'unite_mesure',
        'taux_tva',
        'compte_comptable',
        'type_produit',
        'niveau_criticite',
        'delai_production_jours',
        'cout_production_standard',
        'marge_beneficiaire',
        'actif',

        'categorie_parente_uuid', ];

    protected $casts = [
        'taux_tva' => 'decimal:2',
        'cout_production_standard' => 'decimal:2',
        'marge_beneficiaire' => 'decimal:2',
        'delai_production_jours' => 'integer',
        'actif' => 'boolean',
    ];

    // Relation avec la catégorie parente
    public function categorieParente()
    {
        return $this->belongsTo(CategorieMarchandise::class, 'categorie_parente_uuid', 'uuid');
    }

    // Relation avec les catégories enfants
    public function categoriesEnfants()
    {
        return $this->hasMany(CategorieMarchandise::class, 'categorie_parente_uuid', 'uuid');
    }

    // Relation avec les marchandises
    public function marchandises()
    {
        return $this->hasMany(Marchandise::class, 'categorie_uuid', 'uuid');
    }

    // Scope pour les catégories actives
    public function scopeActives($query)
    {
        return $query->where('actif', true);
    }

    // Méthode pour obtenir le chemin complet de la catégorie
    public function getCheminCompletAttribute()
    {
        $chemin = [$this->libelle];
        $categorie = $this->categorieParente;

        while ($categorie) {
            array_unshift($chemin, $categorie->libelle);
            $categorie = $categorie->categorieParente;
        }

        return implode(' > ', $chemin);
    }

    // Méthode pour vérifier si la catégorie a des enfants
    public function aDesEnfants()
    {
        return $this->categoriesEnfants()->count() > 0;
    }

    // Méthode pour vérifier si la catégorie a des marchandises
    public function aDesMarchandises()
    {
        return $this->marchandises()->count() > 0;
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'categorie_parente_id' => ['uuid' => 'categorie_parente_uuid', 'table' => 'categorie_marchandises'],
        ];
    }
}
