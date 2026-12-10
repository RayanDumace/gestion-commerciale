<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CategorieArticle extends Model
{
    //
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'categorie_articles';

    protected $fillable = [
        'code',
        'libelle',
        'description',
        'categorie_parente_id', // Changé de categorie_parent_id
        'type_element',
        'conditionnement',
        'compte_comptable',
        'taux_tva',
        'actif',
        // Nouveaux champs ERP
        'responsable_id',
        'responsable_nom',
        'responsable_contact',
        'niveau_hierarchique',
        'seuil_alerte',
        'stock_maximum',
        'conditions_stockage',
        'duree_conservation',
        'perissable',
        'methode_valorisation',
        'gestion_lot',
        'prefixe_lot',
        'section_analytique',
        'code_analytique',
        'remises_autorisees',
        'tags',
        'notes_internes',
        'synchronisation_erp',
        // Champs de synchronisation
        'categorie_mp_id',
        'categorie_marchandise_id',
        'source_sync',
        'last_sync_at',
        // Champs marchandises
        'type_produit',
        'niveau_criticite',
        'delai_production_jours',
        'cout_production_standard',
        'marge_beneficiaire',
        // Champs de traçabilité
        'created_by',
        'updated_by',

        'responsable_uuid',
        'categorie_marchandise_uuid',
        'categorie_mp_uuid',
        'categorie_parente_uuid', ];

    protected $casts = [
        'actif' => 'boolean',
        'synchronisation_erp' => 'boolean',
        'taux_tva' => 'decimal:2',
        'seuil_alerte' => 'decimal:3',
        'stock_maximum' => 'decimal:3',
        'niveau_hierarchique' => 'integer',
        'duree_conservation' => 'integer',
        'perissable' => 'boolean',
        'gestion_lot' => 'boolean',
        'remises_autorisees' => 'array',
        'cout_production_standard' => 'decimal:2',
        'marge_beneficiaire' => 'decimal:2',
        'delai_production_jours' => 'integer',
        'last_sync_at' => 'datetime',
    ];

    public function categorieParente()
    {
        return $this->syncBelongsTo(CategorieArticle::class, 'categorie_parente_uuid', 'categorie_parente_id');
    }

    public function sousCategories()
    {
        return $this->syncHasMany(CategorieArticle::class, 'categorie_parente_uuid', 'categorie_parente_id');
    }

    public function articles()
    {
        return $this->syncHasMany(Article::class, 'categorie_uuid', 'categorie_id');
    }

    // Relations de synchronisation
    public function categorieMP()
    {
        return $this->syncBelongsTo(CategorieMP::class, 'categorie_mp_uuid', 'categorie_mp_id');
    }

    public function categorieMarchandise()
    {
        return $this->syncBelongsTo(CategorieMarchandise::class, 'categorie_marchandise_uuid', 'categorie_marchandise_id');
    }

    public function responsable()
    {
        return $this->syncBelongsTo(User::class, 'responsable_uuid', 'responsable_id');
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

    // Méthodes de synchronisation
    public function syncFromCategorieMP(CategorieMP $categorieMP)
    {
        $this->fill([
            'categorie_mp_id' => $categorieMP->id,

            'categorie_mp_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('categories_mp', $categorieMP->id),
            'source_sync' => 'mp',
            'last_sync_at' => now(),
            'code' => $categorieMP->code,
            'libelle' => $categorieMP->libelle,
            'description' => $categorieMP->description,
            'type_element' => 'matiere_premiere',
            'conditionnement' => $this->mapUniteMesureToConditionnement($categorieMP->unite_mesure),
            'compte_comptable' => $categorieMP->compte_comptable,
            'taux_tva' => $categorieMP->taux_tva,
            'actif' => $categorieMP->actif,
            'responsable_id' => $categorieMP->responsable_id,

            'responsable_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $categorieMP->responsable_id),
            'seuil_alerte' => $categorieMP->seuil_alerte,
            'conditions_stockage' => $categorieMP->conditions_stockage,
            'tags' => $categorieMP->tags,
            'notes_internes' => $categorieMP->notes_internes,
        ]);

        $this->save();
    }

    public function syncFromCategorieMarchandise(CategorieMarchandise $categorieMarchandise)
    {
        $this->fill([
            'categorie_marchandise_id' => $categorieMarchandise->id,

            'categorie_marchandise_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('categorie_marchandises', $categorieMarchandise->id),

            'source_sync' => 'marchandise',
            'last_sync_at' => now(),
            'code' => $categorieMarchandise->code,
            'libelle' => $categorieMarchandise->libelle,
            'description' => $categorieMarchandise->description,
            'type_element' => 'marchandise',
            'conditionnement' => $this->mapUniteMesureToConditionnement($categorieMarchandise->unite_mesure),
            'compte_comptable' => $categorieMarchandise->compte_comptable,
            'taux_tva' => $categorieMarchandise->taux_tva,
            'actif' => $categorieMarchandise->actif,
            'type_produit' => $categorieMarchandise->type_produit,
            'niveau_criticite' => $categorieMarchandise->niveau_criticite,
            'delai_production_jours' => $categorieMarchandise->delai_production_jours,
            'cout_production_standard' => $categorieMarchandise->cout_production_standard,
            'marge_beneficiaire' => $categorieMarchandise->marge_beneficiaire,
        ]);

        $this->save();
    }

    private function mapUniteMesureToConditionnement($uniteMesure)
    {
        $mapping = [
            'kg' => 'kg',
            'g' => 'kg',
            'l' => 'litre',
            'ml' => 'litre',
            'm' => 'mètre',
            'cm' => 'mètre',
            'pcs' => 'pièce',
            'PIECE' => 'pièce',
            'KG' => 'kg',
            'LITRE' => 'litre',
            'METRE' => 'mètre',
            'M2' => 'mètre',
            'M3' => 'mètre',
            'BOUTEILLE' => 'pièce',
            'CARTON' => 'pièce',
            'PALETTE' => 'pièce',
        ];

        return $mapping[$uniteMesure] ?? 'pièce';
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'responsable_id' => ['uuid' => 'responsable_uuid', 'table' => 'users'],
            'categorie_marchandise_id' => ['uuid' => 'categorie_marchandise_uuid', 'table' => 'categorie_marchandises'],
            'categorie_mp_id' => ['uuid' => 'categorie_mp_uuid', 'table' => 'categories_mp'],
            'categorie_parente_id' => ['uuid' => 'categorie_parente_uuid', 'table' => 'categorie_articles'],
        ];
    }
}
