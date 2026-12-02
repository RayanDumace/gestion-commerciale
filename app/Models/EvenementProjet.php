<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvenementProjet extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'evenements_projet';

    protected $fillable = [
        'projet_id',
        'projet_uuid',
        'tache_id',
        'tache_uuid',
        'code_evenement',
        'type',
        'libelle',
        'donnees',
        'user_id',
        'user_uuid',
    ];

    protected $casts = [
        'donnees' => 'array',
    ];

    public function projet(): BelongsTo
    {
        return $this->syncBelongsTo(Projet::class, 'projet_uuid', 'projet_id');
    }

    public function tache(): BelongsTo
    {
        return $this->syncBelongsTo(TacheProjet::class, 'tache_uuid', 'tache_id');
    }

    public function utilisateur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'user_uuid', 'user_id');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'projet_id' => ['uuid' => 'projet_uuid', 'table' => 'projets'],
            'tache_id' => ['uuid' => 'tache_uuid', 'table' => 'taches_projet'],
            'user_id' => ['uuid' => 'user_uuid', 'table' => 'users'],
        ];
    }
}
