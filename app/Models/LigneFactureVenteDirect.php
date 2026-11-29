<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneFactureVenteDirect extends Model
{
    use HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $fillable = [
        'facture_vente_direct_id',
        'facture_vente_direct_uuid',
        'article_id',
        'article_uuid',
        'designation',
        'quantite',
        'unite',
        'prix_pour', // 'piece' ou 'pack' - précise pour quoi est le prix unitaire
        'multiplicateur', // Multiplicateur libre pour convertir/adapter le prix
        'prix_vente_ht',
        'remise',
        'tva',
        'total_ligne_ht',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'total_ligne_ttc',
    ];

    protected $casts = [
        'quantite' => 'decimal:2',
        'prix_pour' => 'string',
        'multiplicateur' => 'decimal:2',
        'prix_vente_ht' => 'decimal:2',
        'remise' => 'decimal:2',
        'tva' => 'decimal:2',
        'total_ligne_ht' => 'decimal:2',
        'montant_ht' => 'decimal:2',
        'montant_tva' => 'decimal:2',
        'montant_ttc' => 'decimal:2',
        'total_ligne_ttc' => 'decimal:2',
    ];

    /**
     * Relation avec la facture
     */
    public function facture(): BelongsTo
    {
        return $this->syncBelongsTo(FactureVenteDirect::class, 'facture_vente_direct_uuid', 'facture_vente_direct_id');
    }

    /**
     * Relation avec l'article
     */
    public function article(): BelongsTo
    {
        return $this->syncBelongsTo(Article::class, 'article_uuid', 'article_id');
    }

    /**
     * Calcule le total HT de la ligne
     */
    public function getTotalLigneHTAttribute($value)
    {
        if ($value) {
            return $value;
        }

        $sousTotal = $this->quantite * $this->prix_vente_ht;
        $remise = $sousTotal * ($this->remise / 100);

        return $sousTotal - $remise;
    }

    /**
     * Calcule le total TTC de la ligne
     */
    public function getTotalLigneTTCAttribute($value)
    {
        if ($value) {
            return $value;
        }

        $totalHT = $this->getTotalLigneHTAttribute($value);
        $tva = $totalHT * ($this->tva / 100);

        return $totalHT + $tva;
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'facture_vente_direct_id' => ['uuid' => 'facture_vente_direct_uuid', 'table' => 'facture_vente_directs'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
        ];
    }
}
