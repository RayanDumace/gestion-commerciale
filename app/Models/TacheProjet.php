<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class TacheProjet extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SoftDeletes, SyncsUuidForeignKeys;

    public const STATUT_A_FAIRE = 'a_faire';

    public const STATUT_EN_COURS = 'en_cours';

    public const STATUT_EN_ATTENTE_CLOTURE = 'en_attente_cloture';

    public const STATUT_TERMINEE = 'terminee';

    public const STATUT_ANNULEE = 'annulee';

    protected $table = 'taches_projet';

    protected $fillable = [
        'etape_id',
        'etape_uuid',
        'projet_id',
        'projet_uuid',
        'code',
        'libelle',
        'description',
        'ordre',
        'priorite',
        'date_debut_prevue',
        'date_fin_prevue',
        'date_debut_reelle',
        'date_fin_reelle',
        'duree_estimee_minutes',
        'duree_reelle_minutes',
        'demarrage_auto',
        'statut',
        'version',
    ];

    protected $casts = [
        'date_debut_prevue' => 'datetime',
        'date_fin_prevue' => 'datetime',
        'date_debut_reelle' => 'date',
        'date_fin_reelle' => 'date',
        'ordre' => 'integer',
        'duree_estimee_minutes' => 'integer',
        'duree_reelle_minutes' => 'integer',
        'demarrage_auto' => 'boolean',
        'version' => 'integer',
    ];

    public function etape(): BelongsTo
    {
        return $this->syncBelongsTo(EtapeProjet::class, 'etape_uuid', 'etape_id');
    }

    public function projet(): BelongsTo
    {
        return $this->syncBelongsTo(Projet::class, 'projet_uuid', 'projet_id');
    }

    public function utilisateurs(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'tache_utilisateur',
            'tache_uuid',
            'user_uuid',
            'uuid',
            'uuid'
        )->withPivot(['id', 'uuid', 'role'])->withTimestamps();
    }

    public function articles(): HasMany
    {
        return $this->syncHasMany(TacheArticle::class, 'tache_uuid', 'tache_id');
    }

    public function rapport(): HasOne
    {
        return $this->hasOne(RapportCloture::class, 'tache_uuid', 'uuid');
    }

    public function evenements(): HasMany
    {
        return $this->syncHasMany(EvenementProjet::class, 'tache_uuid', 'tache_id')->latest();
    }

    public function estTerminee(): bool
    {
        return $this->statut === self::STATUT_TERMINEE;
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'etape_id' => ['uuid' => 'etape_uuid', 'table' => 'etapes_projet'],
            'projet_id' => ['uuid' => 'projet_uuid', 'table' => 'projets'],
        ];
    }
}
