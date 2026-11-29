<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LigneLivraison extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'lignes_livraison';

    protected $fillable = [
        'livraison_id',
        'article_id',
        'quantite',
        'quantite_livree',
        'type_unite',
        'conditionnement',
        'multiplicateur',
        'statut',
        'remarques',

        'article_uuid',
        'livraison_uuid', ];

    protected $casts = [
        'quantite' => 'integer',
        'quantite_livree' => 'integer',
        'multiplicateur' => 'decimal:4',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relation avec la livraison
     */
    public function livraison()
    {
        return $this->syncBelongsTo(Livraison::class, 'livraison_uuid', 'livraison_id');
    }

    /**
     * Relation avec l'article
     */
    public function article()
    {
        return $this->syncBelongsTo(Article::class, 'article_uuid', 'article_id');
    }

    /**
     * Répartition de la ligne entre les points d'étape
     */
    public function points()
    {
        return $this->syncHasMany(LivraisonPointArticle::class, 'ligne_livraison_uuid', 'ligne_livraison_id');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
            'livraison_id' => ['uuid' => 'livraison_uuid', 'table' => 'livraisons'],
        ];
    }
}
