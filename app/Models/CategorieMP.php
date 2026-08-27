<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CategorieMP extends Model
{
    use HasFactory;

    protected $table = 'categories_mp';

    protected $fillable = [
        'code',
        'libelle',
        'description',
        'categorie_parente_id',
        'responsable_id',
        'compte_comptable',
        'unite_mesure',
        'taux_tva',
        'seuil_alerte',
        'conditions_stockage',
        'tags',
        'notes_internes',
        'actif',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'actif' => 'boolean',
        'taux_tva' => 'decimal:2',
        'seuil_alerte' => 'decimal:3'
    ];

    // Relations
    public function matieresPremieres()
    {
        return $this->hasMany(MatierePremiere::class, 'categorie_id');
    }

    public function categorieParente()
    {
        return $this->belongsTo(CategorieMP::class, 'categorie_parente_id');
    }

    public function sousCategories()
    {
        return $this->hasMany(CategorieMP::class, 'categorie_parente_id');
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // Méthodes utilitaires
    public function getMatieresPremieresCountAttribute()
    {
        return $this->matieresPremieres()->count();
    }

    public function getMatieresPremieresActivesCountAttribute()
    {
        return $this->matieresPremieres()->where('actif', true)->count();
    }

    public function getTagsArrayAttribute()
    {
        return $this->tags ? explode(',', $this->tags) : [];
    }

    public function setTagsAttribute($value)
    {
        if (is_array($value)) {
            $this->attributes['tags'] = implode(',', $value);
        } else {
            $this->attributes['tags'] = $value;
        }
    }

    // Scopes pour les requêtes
    public function scopeActives($query)
    {
        return $query->where('actif', true);
    }

    public function scopeParResponsable($query, $responsableId)
    {
        return $query->where('responsable_id', $responsableId);
    }

    public function scopeParCompteComptable($query, $compte)
    {
        return $query->where('compte_comptable', $compte);
    }

    public function scopeCategoriesRacines($query)
    {
        return $query->whereNull('categorie_parente_id');
    }

    // Méthodes de validation
    public static function getReglesValidation($ignoreId = null)
    {
        $regles = [
            'code' => 'required|string|max:10|unique:categories_mp,code' . ($ignoreId ? ",$ignoreId" : ''),
            'libelle' => 'required|string|max:100',
            'description' => 'nullable|string',
            'categorie_parente_id' => 'nullable|exists:categories_mp,id',
            'responsable_id' => 'nullable|exists:users,id',
            'compte_comptable' => 'required|string|max:20',
            'unite_mesure' => 'required|string|max:10',
            'taux_tva' => 'nullable|numeric|min:0|max:100',
            'seuil_alerte' => 'nullable|numeric|min:0',
            'conditions_stockage' => 'nullable|in:standard,refrigere,congele,sec,humide,ventile,obscurite',
            'tags' => 'nullable|string',
            'notes_internes' => 'nullable|string',
            'actif' => 'required|boolean'
        ];

        return $regles;
    }

    // Méthodes métier
    public function peutEtreSupprimee()
    {
        return $this->matieresPremieres()->count() === 0 && $this->sousCategories()->count() === 0;
    }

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
}
