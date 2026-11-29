<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MatierePremiere extends Model
{
    use HasFactory, HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'matieres_premieres';

    protected $fillable = [
        'code',
        'nom',
        'description',
        'categorie_id',
        'unite',
        'seuil_alerte',
        'stock_actuel',
        'valeur_stock',
        'prix_achat_moyen',
        'prix_vente',
        'taux_tva',
        'fournisseur_principal',
        'code_fournisseur',
        'delai_livraison',
        'emplacement',
        'conditions_stockage',
        'compte_comptable',
        'responsable_id',
        'rotation_stocks',
        'consommation_mensuelle',
        'cout_possession',
        'niveau_criticite',
        'actif',

        'responsable_uuid',
        'categorie_uuid', ];

    protected $casts = [
        'seuil_alerte' => 'decimal:2',
        'stock_actuel' => 'decimal:2',
        'valeur_stock' => 'decimal:2',
        'prix_achat_moyen' => 'decimal:2',
        'prix_vente' => 'decimal:2',
        'taux_tva' => 'decimal:2',
        'delai_livraison' => 'integer',
        'rotation_stocks' => 'integer',
        'consommation_mensuelle' => 'decimal:2',
        'cout_possession' => 'decimal:2',
        'actif' => 'boolean',
    ];

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(CategorieMP::class, 'categorie_uuid', 'uuid');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_uuid', 'uuid');
    }

    public function series(): HasMany
    {
        return $this->hasMany(SerieLot::class, 'matiere_premiere_uuid', 'uuid');
    }

    public function lignesOrdresProduction(): HasMany
    {
        return $this->hasMany(LigneOrdreProduction::class, 'matiere_premiere_uuid', 'uuid');
    }

    public function sortiesStockMP(): HasMany
    {
        return $this->hasMany(SortieStockMP::class, 'matiere_premiere_uuid', 'uuid');
    }

    public function getStockActuel()
    {
        // Stock initial (valeur en base de données)
        $stock_initial = $this->stock_actuel ?? 0;

        // Calculer les mouvements basés sur les séries actives et sorties
        $entrees = $this->series()->where('statut', 'actif')->sum('quantite');
        $sorties = $this->sortiesStockMP()->sum('quantite_sortie');

        // Stock total = stock initial + entrées - sorties
        return $stock_initial + $entrees - $sorties;
    }

    public function getStockDisponible()
    {
        return $this->getStockActuel();
    }

    public function isEnRupture()
    {
        return $this->getStockActuel() <= 0;
    }

    public function isSousStockMin()
    {
        return $this->getStockActuel() < $this->seuil_alerte;
    }

    // Accesseur pour le stock actuel (utilisé par le frontend)
    public function getStockActuelAttribute()
    {
        // Retourner directement le champ stock_actuel de la base de données
        return $this->attributes['stock_actuel'] ?? 0;
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'responsable_id' => ['uuid' => 'responsable_uuid', 'table' => 'users'],
            'categorie_id' => ['uuid' => 'categorie_uuid', 'table' => 'categories_mp'],
        ];
    }
}
