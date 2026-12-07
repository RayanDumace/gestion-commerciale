<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LigneOrdreAchat extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'lignes_ordre_achat';

    protected $fillable = [
        'ordre_achat_id',
        'ordre_achat_uuid',
        'article_id',
        'article_uuid',
        'designation',
        'quantite',
        'unite',
        'type_saisie',
        'multiplicateur',
        'conditionnement',
        'prix_unitaire_ht',
        'taux_tva',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'quantite_recue',
        'quantite_endommagee',
        'quantite_annulee',
    ];

    protected $casts = [
        'quantite' => 'decimal:3',
        'multiplicateur' => 'decimal:4',
        'prix_unitaire_ht' => 'decimal:2',
        'taux_tva' => 'decimal:2',
        'montant_ht' => 'decimal:2',
        'montant_tva' => 'decimal:2',
        'montant_ttc' => 'decimal:2',
        'quantite_recue' => 'decimal:3',
        'quantite_endommagee' => 'decimal:3',
        'quantite_annulee' => 'decimal:3',
    ];

    protected $appends = [
        'quantite_restante',
    ];

    public function ordre(): BelongsTo
    {
        return $this->syncBelongsTo(OrdreAchat::class, 'ordre_achat_uuid', 'ordre_achat_id');
    }

    public function article(): BelongsTo
    {
        return $this->syncBelongsTo(Article::class, 'article_uuid', 'article_id');
    }

    public function receptions(): HasMany
    {
        return $this->syncHasMany(LigneReceptionAchat::class, 'ligne_ordre_achat_uuid', 'ligne_ordre_achat_id');
    }

    public function getQuantiteRestanteAttribute(): float
    {
        return max(
            0,
            (float) $this->quantite
                - (float) $this->quantite_recue
                - (float) $this->quantite_endommagee
                - (float) $this->quantite_annulee
        );
    }

    public function estTotalementTraitee(): bool
    {
        return $this->quantite_restante <= 0;
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'ordre_achat_id' => ['uuid' => 'ordre_achat_uuid', 'table' => 'ordres_achat'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
        ];
    }
}
