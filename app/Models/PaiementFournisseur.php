<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaiementFournisseur extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'paiements_fournisseurs';

    protected $fillable = [
        'fournisseur_id',
        'fournisseur_uuid',
        'ordre_achat_id',
        'ordre_achat_uuid',
        'caisse_id',
        'caisse_uuid',
        'mouvement_caisse_id',
        'mouvement_caisse_uuid',
        'montant',
        'type',
        'mode_paiement',
        'reference',
        'date_paiement',
        'notes',
        'created_by',
        'created_by_uuid',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'date_paiement' => 'date',
    ];

    protected $attributes = [
        'type' => 'solde',
        'mode_paiement' => 'espece',
    ];

    public function fournisseur(): BelongsTo
    {
        return $this->syncBelongsTo(Fournisseur::class, 'fournisseur_uuid', 'fournisseur_id');
    }

    public function ordre(): BelongsTo
    {
        return $this->syncBelongsTo(OrdreAchat::class, 'ordre_achat_uuid', 'ordre_achat_id');
    }

    public function caisse(): BelongsTo
    {
        return $this->syncBelongsTo(Caisse::class, 'caisse_uuid', 'caisse_id');
    }

    public function mouvementCaisse(): BelongsTo
    {
        return $this->syncBelongsTo(MouvementCaisse::class, 'mouvement_caisse_uuid', 'mouvement_caisse_id');
    }

    public function createur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'created_by_uuid', 'created_by');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'fournisseur_id' => ['uuid' => 'fournisseur_uuid', 'table' => 'fournisseurs'],
            'ordre_achat_id' => ['uuid' => 'ordre_achat_uuid', 'table' => 'ordres_achat'],
            'caisse_id' => ['uuid' => 'caisse_uuid', 'table' => 'caisses'],
            'mouvement_caisse_id' => ['uuid' => 'mouvement_caisse_uuid', 'table' => 'mouvements_caisse'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
        ];
    }
}
