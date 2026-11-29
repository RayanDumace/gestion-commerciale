<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Model;

class ChiffresAffaire extends Model
{
    use HasSyncUuid, SyncsUuidForeignKeys;

    //
    protected $fillable = [
        'date', 'client_id', 'commercial_id', 'vendeur_id', 'facturier_id', 'article_id', 'mode_paiement', 'montant',
        'client_uuid', 'commercial_uuid', 'vendeur_uuid', 'facturier_uuid', 'article_uuid',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    protected function uuidForeignKeyMap(): array
    {
        return [
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
            'facturier_id' => ['uuid' => 'facturier_uuid', 'table' => 'facturiers'],
            'vendeur_id' => ['uuid' => 'vendeur_uuid', 'table' => 'vendeurs'],
            'commercial_id' => ['uuid' => 'commercial_uuid', 'table' => 'commerciaux'],
            'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients'],
        ];
    }
}
