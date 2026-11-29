<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneBonCommande extends Model
{
    use HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'ligne_bons_commande';

    protected $fillable = [
        'bon_commande_id',
        'article_id',
        'nom',
        'description',
        'quantite',
        'unite',
        'type_unite', // 'piece' ou 'pack' - précise l'unité de la quantité
        'prix_pour', // 'piece' ou 'pack' - précise pour quoi est le prix unitaire
        'multiplicateur', // Multiplicateur libre pour convertir/adapter le prix
        'prix_vente_ht',
        'remise',
        'taux_tva',
        'total_ligne_ht',
        'total_ligne_ttc',

        'article_uuid',
        'bon_commande_uuid', ];

    protected $casts = [
        'quantite' => 'decimal:2',
        'prix_pour' => 'string',
        'multiplicateur' => 'decimal:2',
        'prix_vente_ht' => 'decimal:2',
        'remise' => 'decimal:2',
        'taux_tva' => 'decimal:2',
        'total_ligne_ht' => 'decimal:2',
        'total_ligne_ttc' => 'decimal:2',
    ];

    /**
     * Relation avec le bon de commande
     */
    public function bonCommande(): BelongsTo
    {
        return $this->belongsTo(BonCommande::class, 'bon_commande_uuid', 'uuid');
    }

    /**
     * Relation avec l'article
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_uuid', 'uuid');
    }

    /**
     * Calculer le total HT de la ligne
     */
    public function calculerTotalHT()
    {
        $sousTotal = $this->quantite * $this->prix_vente_ht;
        $montantRemise = $sousTotal * ($this->remise / 100);

        return $sousTotal - $montantRemise;
    }

    /**
     * Calculer le total TTC de la ligne
     */
    public function calculerTotalTTC()
    {
        $totalHT = $this->calculerTotalHT();
        $montantTVA = $totalHT * ($this->taux_tva / 100);

        return $totalHT + $montantTVA;
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
            'bon_commande_id' => ['uuid' => 'bon_commande_uuid', 'table' => 'bons_commande'],
        ];
    }
}
