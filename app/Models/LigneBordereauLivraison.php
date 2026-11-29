<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LigneBordereauLivraison extends Model
{
    use HasFactory, HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'lignes_bordereau_livraison';

    protected $fillable = [
        'bordereau_livraison_id',
        'article_id',
        'quantite_commande',
        'quantite_livree',
        'quantite_partielle',
        'type_unite', // piece ou pack
        'conditionnement',
        'multiplicateur',
        'prix_unitaire',
        'taux_tva',
        'montant_ht',
        'montant_tva',
        'montant_precompte',
        'montant_ttc',

        'article_uuid',
        'bordereau_livraison_uuid', ];

    protected $casts = [
        'quantite_commande' => 'integer',
        'quantite_livree' => 'integer',
        'quantite_partielle' => 'integer',
        'prix_unitaire' => 'decimal:2',
        'multiplicateur' => 'decimal:4',
        'taux_tva' => 'decimal:2',
        'montant_ht' => 'decimal:2',
        'montant_tva' => 'decimal:2',
        'montant_precompte' => 'decimal:2',
        'montant_ttc' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relation avec le bordereau de livraison
     */
    public function bordereauLivraison()
    {
        return $this->belongsTo(BordereauLivraison::class, 'bordereau_livraison_uuid', 'uuid');
    }

    /**
     * Relation avec l'article
     */
    public function article()
    {
        return $this->belongsTo(Article::class, 'article_uuid', 'uuid');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
            'bordereau_livraison_id' => ['uuid' => 'bordereau_livraison_uuid', 'table' => 'bordereaux_livraison'],
        ];
    }
}
