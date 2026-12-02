<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TacheUtilisateur extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    public const ROLE_RESPONSABLE = 'responsable';

    public const ROLE_EXECUTANT = 'executant';

    protected $table = 'tache_utilisateur';

    protected $fillable = [
        'tache_id',
        'tache_uuid',
        'user_id',
        'user_uuid',
        'role',
    ];

    public function tache(): BelongsTo
    {
        return $this->syncBelongsTo(TacheProjet::class, 'tache_uuid', 'tache_id');
    }

    public function user(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'user_uuid', 'user_id');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'tache_id' => ['uuid' => 'tache_uuid', 'table' => 'taches_projet'],
            'user_id' => ['uuid' => 'user_uuid', 'table' => 'users'],
        ];
    }
}
