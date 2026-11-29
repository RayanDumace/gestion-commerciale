<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Model;

class chiffres_affaire extends Model
{
    use HasSyncUuid, SyncsUuidForeignKeys;

    //

    protected function uuidForeignKeyMap(): array
    {
        return [
            'categorie_id' => ['uuid' => 'categorie_uuid', 'table' => 'categories'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
            'facturier_id' => ['uuid' => 'facturier_uuid', 'table' => 'facturiers'],
            'vendeur_id' => ['uuid' => 'vendeur_uuid', 'table' => 'vendeurs'],
            'commercial_id' => ['uuid' => 'commercial_uuid', 'table' => 'commercials'],
            'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients'],
        ];
    }
}
