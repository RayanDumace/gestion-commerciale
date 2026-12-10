<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneInventaire extends Model
{
    use HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $fillable = [
        'inventaire_id',
        'article_id',
        'entrepot_id',
        'stock_theorique',
        'stock_reel',
        'ecart',
        'prix_unitaire',
        'valeur_ecart',
        'unite',
        'conforme',
        'justifie',
        'justification',
        'justifie_par',
        'date_justification',
        'entree_stock_id',
        'sortie_stock_id',
        'entree_theorique_id',
        'validation_traitee_at',

        'entrepot_uuid',
        'article_uuid',
        'inventaire_uuid',
        'justifie_par_uuid', ];

    protected $casts = [
        'stock_theorique' => 'decimal:2',
        'stock_reel' => 'decimal:2',
        'ecart' => 'decimal:2',
        'prix_unitaire' => 'decimal:2',
        'valeur_ecart' => 'decimal:2',
        'conforme' => 'boolean',
        'justifie' => 'boolean',
        'date_justification' => 'datetime',
        'validation_traitee_at' => 'datetime',
    ];

    public function inventaire(): BelongsTo
    {
        return $this->syncBelongsTo(Inventaire::class, 'inventaire_uuid', 'inventaire_id');
    }

    public function article(): BelongsTo
    {
        return $this->syncBelongsTo(Article::class, 'article_uuid', 'article_id');
    }

    public function entrepot(): BelongsTo
    {
        return $this->syncBelongsTo(Agence::class, 'entrepot_uuid', 'entrepot_id');
    }

    public function justifiePar(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'justifie_par_uuid', 'justifie_par');
    }

    public function entreeStock(): BelongsTo
    {
        return $this->belongsTo(EntreeStock::class, 'entree_stock_id');
    }

    public function sortieStock(): BelongsTo
    {
        return $this->belongsTo(SortieStock::class, 'sortie_stock_id');
    }

    public function entreeStockTheorique(): BelongsTo
    {
        return $this->belongsTo(EntreeStock::class, 'entree_theorique_id');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
            'inventaire_id' => ['uuid' => 'inventaire_uuid', 'table' => 'inventaires'],
            'justifie_par' => ['uuid' => 'justifie_par_uuid', 'table' => 'users'],
        ];
    }
}
