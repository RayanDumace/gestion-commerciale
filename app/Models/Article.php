<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\CategorieArticle;
use App\Models\Agence;

class Article extends Model
{
    //
    use HasFactory;

    protected $fillable = [
        'code',
        'nom',
        'categorie_id',
        'compte',
        'description',
        'unite',
        'conditionnement',
        'type',
        'localisation',
        'stock_min',
        'stock_max',
        'stock_actuel',
        'prix_achat',
        'prix_grossiste',
        'prix_detailant',
        'prix_relationnel',
        'prix_passager',
        'prix_supermarche',
        'prix_caviste',
        'prix_special',
        'actif',
        'remise',
        // Nouveaux champs pour MP et marchandises
        'categorie_mp_id',
        'responsable_id',
        'seuil_alerte',
        'stock_maximum',
        'conditions_stockage',
        'compte_comptable',
        'tags',
        'notes_internes',
        // Champs de synchronisation inverse
        'source_sync',
        'matiere_premiere_id',
        'marchandise_id',
        'last_sync_at',
        'created_by',
        'updated_by'
    ];

    public function categorie()
    {
        return $this->belongsTo(CategorieArticle::class);
    }

    public function categorieMP()
    {
        return $this->belongsTo(CategorieMP::class, 'categorie_mp_id');
    }

    public function matierePremiere()
    {
        return $this->belongsTo(MatierePremiere::class, 'matiere_premiere_id');
    }

    public function marchandise()
    {
        return $this->belongsTo(Marchandise::class, 'marchandise_id');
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

    protected $casts = [
        'stock_actuel' => 'decimal:2',
        'stock_min' => 'decimal:2',
        'stock_max' => 'decimal:2',
        'prix_achat' => 'decimal:2',
        'prix_grossiste' => 'decimal:2',
        'prix_detailant' => 'decimal:2',
        'prix_relationnel' => 'decimal:2',
        'prix_passager' => 'decimal:2',
        'prix_supermarche' => 'decimal:2',
        'prix_caviste' => 'decimal:2',
        'actif' => 'boolean',
        'remise' => 'decimal:2',
        // Nouveaux champs
        'seuil_alerte' => 'decimal:3',
        'stock_maximum' => 'decimal:3'
    ];

    public function agence()
    {
        return $this->belongsTo(Agence::class, 'localisation');
    }

    public function stocksParEntrepot()
    {
        return $this->hasMany(StockParEntrepot::class, 'article_id');
    }

    public function stocks()
    {
        return $this->hasMany(StockParEntrepot::class, 'article_id');
    }

    public function getStockCalcule()
    {
        $entrees = \App\Models\LigneEntreeStock::where('article_id', $this->id)->sum('quantite');
        $sorties = \App\Models\LigneSortieStock::where('article_id', $this->id)->sum('quantite');
        return $entrees - $sorties;
    }

    /**
     * Accesseur pour le stock actuel (utilise uniquement le champ en base)
     */
    public function getStockActuelAttribute($value)
    {
        return $this->attributes['stock_actuel'] ?? 0;
    }

    /**
     * Mutateur pour le stock actuel
     */
    public function setStockActuelAttribute($value)
    {
        $this->attributes['stock_actuel'] = $value;
    }

    // Accesseurs et mutateurs pour les nouveaux champs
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

    // Scopes pour filtrer par type
    public function scopeMarchandises($query)
    {
        return $query->where('type', 'marchandise');
    }

    public function scopeMatieresPremieres($query)
    {
        return $query->where('type', 'matiere_premiere');
    }

    public function scopeEnAlerte($query)
    {
        return $query->whereRaw('stock_actuel <= seuil_alerte AND stock_actuel > 0');
    }

    public function scopeEnRupture($query)
    {
        return $query->where('stock_actuel', '<=', 0);
    }

    // Méthodes métier
    public function estMatierePremiere()
    {
        return $this->type === 'matiere_premiere';
    }

    public function estMarchandise()
    {
        return $this->type === 'marchandise';
    }

    public function getStatutStockAttribute()
    {
        if ($this->stock_actuel <= 0) {
            return 'rupture';
        } elseif ($this->seuil_alerte && $this->stock_actuel <= $this->seuil_alerte) {
            return 'alerte';
        } else {
            return 'disponible';
        }
    }

    /**
     * Accesseur pour obtenir le nom de l'utilisateur qui a créé l'article
     */
    public function getCreatedByNameAttribute()
    {
        return $this->createdBy ? $this->createdBy->name : null;
    }

    /**
     * Accesseur pour obtenir le nom de l'utilisateur qui a modifié l'article
     */
    public function getUpdatedByNameAttribute()
    {
        return $this->updatedBy ? $this->updatedBy->name : null;
    }
}
