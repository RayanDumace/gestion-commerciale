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
use Illuminate\Database\Eloquent\SoftDeletes;

class EtapeProjet extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SoftDeletes, SyncsUuidForeignKeys;

    public const STATUT_A_FAIRE = 'a_faire';

    public const STATUT_EN_COURS = 'en_cours';

    public const STATUT_TERMINE = 'termine';

    protected $table = 'etapes_projet';

    protected $fillable = [
        'projet_id',
        'projet_uuid',
        'code',
        'libelle',
        'description',
        'ordre',
        'date_debut_prevue',
        'date_fin_prevue',
        'statut',
        'version',
    ];

    protected $casts = [
        'date_debut_prevue' => 'datetime',
        'date_fin_prevue' => 'datetime',
        'ordre' => 'integer',
        'version' => 'integer',
    ];

    public function projet(): BelongsTo
    {
        return $this->syncBelongsTo(Projet::class, 'projet_uuid', 'projet_id');
    }

    public function taches(): HasMany
    {
        return $this->syncHasMany(TacheProjet::class, 'etape_uuid', 'etape_id')->orderBy('ordre');
    }

    public function scopeTriees($query)
    {
        return $query->orderBy('ordre');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'projet_id' => ['uuid' => 'projet_uuid', 'table' => 'projets'],
        ];
    }
}
