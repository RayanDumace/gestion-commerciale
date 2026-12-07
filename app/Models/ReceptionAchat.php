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

class ReceptionAchat extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'receptions_achat';

    protected $fillable = [
        'numero',
        'ordre_achat_id',
        'ordre_achat_uuid',
        'entrepot_id',
        'entrepot_uuid',
        'entree_stock_id',
        'entree_stock_uuid',
        'date_reception',
        'statut',
        'montant_avoir',
        'commentaire',
        'created_by',
        'created_by_uuid',
        'valide_par',
        'valide_par_uuid',
        'valide_le',
    ];

    protected $casts = [
        'date_reception' => 'date',
        'valide_le' => 'datetime',
        'montant_avoir' => 'decimal:2',
    ];

    protected $attributes = [
        'statut' => 'validee',
        'montant_avoir' => 0,
    ];

    public function ordre(): BelongsTo
    {
        return $this->syncBelongsTo(OrdreAchat::class, 'ordre_achat_uuid', 'ordre_achat_id');
    }

    public function entrepot(): BelongsTo
    {
        return $this->syncBelongsTo(Agence::class, 'entrepot_uuid', 'entrepot_id');
    }

    public function entreeStock(): BelongsTo
    {
        return $this->syncBelongsTo(EntreeStock::class, 'entree_stock_uuid', 'entree_stock_id');
    }

    public function lignes(): HasMany
    {
        return $this->syncHasMany(LigneReceptionAchat::class, 'reception_achat_uuid', 'reception_achat_id');
    }

    public function createur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'created_by_uuid', 'created_by');
    }

    public function valideur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'valide_par_uuid', 'valide_par');
    }

    public function getQuantiteRecueAttribute(): float
    {
        return (float) $this->lignes->sum('quantite_recue');
    }

    public function getQuantiteEndommageeAttribute(): float
    {
        return (float) $this->lignes->sum('quantite_endommagee');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'ordre_achat_id' => ['uuid' => 'ordre_achat_uuid', 'table' => 'ordres_achat'],
            'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences'],
            'entree_stock_id' => ['uuid' => 'entree_stock_uuid', 'table' => 'entrees_stock'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users'],
        ];
    }
}
