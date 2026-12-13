<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Services\ConditionnementResolver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    //
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $appends = [
        'conditionnement_libelle',
        'conditionnement_nom',
        'conditionnement_multiplicateur',
        'sous_conditionnement_nom',
        'sous_conditionnement_libelle',
        'sous_conditionnement_multiplicateur',
    ];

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
        'prix_standard',
        'charges_achat',
        'prix_grossiste',
        'prix_detailant',
        'prix_relationnel',
        'prix_passager',
        'prix_supermarche',
        'prix_caviste',
        'prix_special',
        'prix_libelles',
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
        'updated_by',

        'categorie_uuid',
        'categorie_mp_uuid',
        'responsable_uuid',
        'localisation_uuid',
        'matiere_premiere_uuid',
        'marchandise_uuid',
        'created_by_uuid',
        'updated_by_uuid', ];

    public function categorie()
    {
        return $this->syncBelongsTo(CategorieArticle::class, 'categorie_uuid', 'categorie_id');
    }

    public function categorieMP()
    {
        return $this->syncBelongsTo(CategorieMP::class, 'categorie_mp_uuid', 'categorie_mp_id');
    }

    public function matierePremiere()
    {
        return $this->syncBelongsTo(MatierePremiere::class, 'matiere_premiere_uuid', 'matiere_premiere_id');
    }

    public function marchandise()
    {
        return $this->syncBelongsTo(Marchandise::class, 'marchandise_uuid', 'marchandise_id');
    }

    public function responsable()
    {
        return $this->syncBelongsTo(User::class, 'responsable_uuid', 'responsable_id');
    }

    public function createdBy()
    {
        return $this->syncBelongsTo(User::class, 'created_by_uuid', 'created_by');
    }

    public function updatedBy()
    {
        return $this->syncBelongsTo(User::class, 'updated_by_uuid', 'updated_by');
    }

    protected $casts = [
        'stock_actuel' => 'decimal:2',
        'stock_min' => 'decimal:2',
        'stock_max' => 'decimal:2',
        'prix_achat' => 'decimal:2',
        'charges_achat' => 'decimal:2',
        'prix_grossiste' => 'decimal:2',
        'prix_detailant' => 'decimal:2',
        'prix_relationnel' => 'decimal:2',
        'prix_passager' => 'decimal:2',
        'prix_supermarche' => 'decimal:2',
        'prix_caviste' => 'decimal:2',
        'prix_libelles' => 'array',
        'actif' => 'boolean',
        'remise' => 'decimal:2',
        // Nouveaux champs
        'seuil_alerte' => 'decimal:3',
        'stock_maximum' => 'decimal:3',
    ];

    public function agence()
    {
        return $this->syncBelongsTo(Agence::class, 'localisation_uuid', 'localisation');
    }

    public function stocksParEntrepot()
    {
        return $this->syncHasMany(StockParEntrepot::class, 'article_uuid', 'article_id');
    }

    public function stocks()
    {
        return $this->syncHasMany(StockParEntrepot::class, 'article_uuid', 'article_id');
    }

    public function getStockCalcule()
    {
        $entrees = \App\Models\LigneEntreeStock::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $this->id))->sum('quantite');
        $sorties = \App\Models\LigneSortieStock::where('article_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('articles', $this->id))->sum('quantite');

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

    public function getConditionnementLibelleAttribute(): string
    {
        return app(ConditionnementResolver::class)->forArticle($this)['libelle'];
    }

    public function getConditionnementNomAttribute(): string
    {
        return app(ConditionnementResolver::class)->forArticle($this)['conditionnement'];
    }

    public function getConditionnementMultiplicateurAttribute(): float
    {
        return app(ConditionnementResolver::class)->forArticle($this)['multiplicateur'];
    }

    public function getSousConditionnementNomAttribute(): ?string
    {
        return app(ConditionnementResolver::class)->forArticle($this)['sous_conditionnement']['conditionnement'] ?? null;
    }

    public function getSousConditionnementLibelleAttribute(): ?string
    {
        return app(ConditionnementResolver::class)->forArticle($this)['sous_conditionnement']['libelle'] ?? null;
    }

    public function getSousConditionnementMultiplicateurAttribute(): ?float
    {
        $sous = app(ConditionnementResolver::class)->forArticle($this)['sous_conditionnement'] ?? null;

        return $sous ? (float) $sous['multiplicateur'] : null;
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'categorie_id' => ['uuid' => 'categorie_uuid', 'table' => 'categorie_articles'],
            'categorie_mp_id' => ['uuid' => 'categorie_mp_uuid', 'table' => 'categories_mp'],
            'responsable_id' => ['uuid' => 'responsable_uuid', 'table' => 'users'],
            'localisation' => ['uuid' => 'localisation_uuid', 'table' => 'agences'],
            'matiere_premiere_id' => ['uuid' => 'matiere_premiere_uuid', 'table' => 'matieres_premieres'],
            'marchandise_id' => ['uuid' => 'marchandise_uuid', 'table' => 'marchandises'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
            'updated_by' => ['uuid' => 'updated_by_uuid', 'table' => 'users'],
        ];
    }
}
