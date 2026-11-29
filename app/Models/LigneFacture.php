<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneFacture extends Model
{
    use HasSyncUuid, SyncsUuidForeignKeys;

    protected $fillable = [
        'facture_id',
        'facture_uuid',
        'article_id',
        'article_uuid',
        'nom',
        'description',
        'quantite',
        'unite',
        'type_unite', // piece ou pack
        'multiplicateur',
        'prix_vente_ht',
        'remise',
        'taux_tva',
        'total_ligne_ht',
        'total_ligne_ttc',
    ];

    protected $casts = [
        'quantite' => 'decimal:2',
        'prix_vente_ht' => 'decimal:2',
        'multiplicateur' => 'decimal:4',
        'remise' => 'decimal:2',
        'taux_tva' => 'decimal:2',
        'total_ligne_ht' => 'decimal:2',
        'total_ligne_ttc' => 'decimal:2',
    ];

    /**
     * Relation avec la facture
     */
    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class, 'facture_uuid', 'uuid');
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
            'facture_id' => ['uuid' => 'facture_uuid', 'table' => 'factures'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
        ];
    }
}
