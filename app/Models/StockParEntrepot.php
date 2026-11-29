<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use App\Services\UuidForeignKeyResolver;
use App\Traits\FiltersByAgency;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockParEntrepot extends Model
{
    use FiltersByAgency, HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'stocks_par_agence';

    protected $fillable = [
        'article_id',
        'entrepot_id',
        'stock_actuel',
        'stock_min',
        'stock_max',
        'seuil_alerte',

        'entrepot_uuid',
        'article_uuid', ];

    protected $casts = [
        'stock_actuel' => 'decimal:3',
        'stock_min' => 'decimal:3',
        'stock_max' => 'decimal:3',
        'seuil_alerte' => 'decimal:3',
    ];

    /**
     * Identity columns for an article/warehouse stock row, adapted to the active
     * schema. MySQL keeps only UUID columns while legacy SQLite keeps only IDs.
     *
     * @return array<string, mixed>
     */
    public static function identityAttributes(mixed $articleId, mixed $entrepotId): array
    {
        return UuidForeignKeyResolver::pivotAttributes('stocks_par_agence', [
            'article_id' => $articleId,
            'article_uuid' => UuidForeignKeyResolver::uuidForId('articles', $articleId),
            'entrepot_id' => $entrepotId,
            'entrepot_uuid' => UuidForeignKeyResolver::uuidForId('agences', $entrepotId),
        ]);
    }

    public function article()
    {
        return $this->syncBelongsTo(Article::class, 'article_uuid', 'article_id');
    }

    public function entrepot()
    {
        return $this->syncBelongsTo(Agence::class, 'entrepot_uuid', 'entrepot_id');
    }

    public function agence()
    {
        return $this->syncBelongsTo(Agence::class, 'entrepot_uuid', 'entrepot_id');
    }

    /**
     * Ajouter du stock à l'entrepôt
     */
    public function ajouterStock($quantite)
    {
        $nouveauStock = $this->stock_actuel + $quantite;
        $this->update([
            'stock_actuel' => $nouveauStock,
        ]);
        // Recharger le modèle pour avoir les valeurs à jour
        $this->refresh();
    }

    /**
     * Retirer du stock de l'entrepôt
     */
    public function retirerStock($quantite)
    {
        $nouveauStock = max(0, $this->stock_actuel - $quantite);
        $this->update([
            'stock_actuel' => $nouveauStock,
        ]);
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
        ];
    }
}
