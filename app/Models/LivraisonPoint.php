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

class LivraisonPoint extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    public const STATUT_EN_ATTENTE = 'en_attente';

    public const STATUT_EN_COURS = 'en_cours';

    public const STATUT_LIVRE = 'livre';

    public const STATUT_PARTIEL = 'partiel';

    protected $table = 'livraison_points';

    protected $fillable = [
        'livraison_id',
        'ordre',
        'libelle',
        'adresse',
        'contact',
        'date_prevue',
        'notes',
        'statut',
        'latitude',
        'longitude',
        'precision_metres',
        'rapport',
        'receptionnaire',
        'signature_client',
        'date_validation',
        'valide_par',

        'livraison_uuid',
        'valide_par_uuid', ];

    protected $casts = [
        'ordre' => 'integer',
        'date_prevue' => 'datetime',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'precision_metres' => 'integer',
        'date_validation' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function livraison(): BelongsTo
    {
        return $this->syncBelongsTo(Livraison::class, 'livraison_uuid', 'livraison_id');
    }

    public function articles(): HasMany
    {
        return $this->syncHasMany(LivraisonPointArticle::class, 'livraison_point_uuid', 'livraison_point_id');
    }

    public function positions(): HasMany
    {
        return $this->syncHasMany(LivraisonPosition::class, 'livraison_point_uuid', 'livraison_point_id');
    }

    public function valideur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'valide_par_uuid', 'valide_par');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'livraison_id' => ['uuid' => 'livraison_uuid', 'table' => 'livraisons'],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users'],
        ];
    }

    public function estValide(): bool
    {
        return in_array($this->statut, [self::STATUT_LIVRE, self::STATUT_PARTIEL], true);
    }

    public function getProgressionAttribute(): int
    {
        return $this->estValide() ? 100 : 0;
    }
}
