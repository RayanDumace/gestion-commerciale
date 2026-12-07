<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneReceptionAchat extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'lignes_reception_achat';

    protected $fillable = [
        'reception_achat_id',
        'reception_achat_uuid',
        'ligne_ordre_achat_id',
        'ligne_ordre_achat_uuid',
        'article_id',
        'article_uuid',
        'quantite_commandee',
        'quantite_recue',
        'quantite_endommagee',
        'quantite_manquante',
        'prix_unitaire_ht',
        'taux_tva',
        'montant_ht',
        'montant_ttc',
    ];

    protected $casts = [
        'quantite_commandee' => 'decimal:3',
        'quantite_recue' => 'decimal:3',
        'quantite_endommagee' => 'decimal:3',
        'quantite_manquante' => 'decimal:3',
        'prix_unitaire_ht' => 'decimal:2',
        'taux_tva' => 'decimal:2',
        'montant_ht' => 'decimal:2',
        'montant_ttc' => 'decimal:2',
    ];

    public function reception(): BelongsTo
    {
        return $this->syncBelongsTo(ReceptionAchat::class, 'reception_achat_uuid', 'reception_achat_id');
    }

    public function ligneOrdre(): BelongsTo
    {
        return $this->syncBelongsTo(LigneOrdreAchat::class, 'ligne_ordre_achat_uuid', 'ligne_ordre_achat_id');
    }

    public function article(): BelongsTo
    {
        return $this->syncBelongsTo(Article::class, 'article_uuid', 'article_id');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'reception_achat_id' => ['uuid' => 'reception_achat_uuid', 'table' => 'receptions_achat'],
            'ligne_ordre_achat_id' => ['uuid' => 'ligne_ordre_achat_uuid', 'table' => 'lignes_ordre_achat'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
        ];
    }
}
