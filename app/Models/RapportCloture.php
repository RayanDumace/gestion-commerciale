<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RapportCloture extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'rapports_cloture';

    protected $fillable = [
        'tache_id',
        'tache_uuid',
        'code',
        'date_cloture',
        'travaux_realises',
        'observations',
        'quantites_finales',
        'piece_jointe',
        'cloture_par',
        'cloture_par_uuid',
    ];

    protected $casts = [
        'date_cloture' => 'date',
        'quantites_finales' => 'array',
    ];

    public function tache(): BelongsTo
    {
        return $this->syncBelongsTo(TacheProjet::class, 'tache_uuid', 'tache_id');
    }

    public function clotureur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'cloture_par_uuid', 'cloture_par');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'tache_id' => ['uuid' => 'tache_uuid', 'table' => 'taches_projet'],
            'cloture_par' => ['uuid' => 'cloture_par_uuid', 'table' => 'users'],
        ];
    }
}
