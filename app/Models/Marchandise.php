<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Marchandise extends Model
{
    use HasFactory, HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'marchandises';

    protected $fillable = [
        'code',
        'libelle',
        'description',
        'categorie_id',
        'unite_mesure',
        'stock_actuel',
        'seuil_alerte',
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
        'delai_production_jours',
        'cout_production_standard',
        'marge_beneficiaire',
        'actif',

        'responsable_uuid',
        'categorie_uuid', ];

    protected $casts = [
        'stock_actuel' => 'decimal:2',
        'seuil_alerte' => 'decimal:2',
        'valeur_stock' => 'decimal:2',
        'prix_achat_moyen' => 'decimal:2',
        'prix_vente' => 'decimal:2',
        'taux_tva' => 'decimal:2',
        'delai_livraison' => 'integer',
        'rotation_stocks' => 'decimal:2',
        'consommation_mensuelle' => 'decimal:2',
        'cout_possession' => 'decimal:2',
        'delai_production_jours' => 'integer',
        'cout_production_standard' => 'decimal:2',
        'marge_beneficiaire' => 'decimal:2',
        'actif' => 'boolean',
    ];

    // Relations
    public function categorie()
    {
        return $this->belongsTo(CategorieMarchandise::class, 'categorie_uuid', 'uuid');
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_uuid', 'uuid');
    }

    // Scopes
    public function scopeActives($query)
    {
        return $query->where('actif', true);
    }

    public function scopeParCategorie($query, $categorieId)
    {
        return $query->where('categorie_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('categories_mp', $categorieId));
    }

    public function scopeEnRupture($query)
    {
        return $query->where('stock_actuel', '<=', 'seuil_alerte');
    }

    // Accesseurs
    public function getCheminCompletAttribute()
    {
        $chemin = $this->libelle;
        $categorie = $this->categorie;

        while ($categorie) {
            $chemin = $categorie->libelle.' > '.$chemin;
            $categorie = $categorie->categorieParente;
        }

        return $chemin;
    }

    public function getStatutStockAttribute()
    {
        if ($this->stock_actuel <= 0) {
            return 'RUPTURE';
        } elseif ($this->stock_actuel <= $this->seuil_alerte) {
            return 'ALERTE';
        } else {
            return 'NORMAL';
        }
    }

    public function getCouleurStatutAttribute()
    {
        switch ($this->statut_stock) {
            case 'RUPTURE':
                return 'red';
            case 'ALERTE':
                return 'orange';
            default:
                return 'green';
        }
    }

    // Méthodes
    public function isEnRupture()
    {
        return $this->stock_actuel <= 0;
    }

    public function isSousSeuilAlerte()
    {
        return $this->stock_actuel <= $this->seuil_alerte;
    }

    public function calculerValeurStock()
    {
        return $this->stock_actuel * $this->prix_achat_moyen;
    }

    public function calculerMargeBrute()
    {
        if ($this->prix_achat_moyen > 0) {
            return (($this->prix_vente - $this->prix_achat_moyen) / $this->prix_achat_moyen) * 100;
        }

        return 0;
    }

    public function calculerPrixVenteSuggere()
    {
        if ($this->prix_achat_moyen > 0) {
            return $this->prix_achat_moyen * (1 + ($this->marge_beneficiaire / 100));
        }

        return 0;
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'responsable_id' => ['uuid' => 'responsable_uuid', 'table' => 'users'],
            'categorie_id' => ['uuid' => 'categorie_uuid', 'table' => 'categorie_marchandises'],
        ];
    }
}
