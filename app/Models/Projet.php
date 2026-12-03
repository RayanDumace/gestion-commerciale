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

class Projet extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SoftDeletes, SyncsUuidForeignKeys;

    public const STATUT_BROUILLON = 'brouillon';

    public const STATUT_EN_COURS = 'en_cours';

    public const STATUT_TERMINE = 'termine';

    public const STATUT_ANNULE = 'annule';

    protected $table = 'projets';

    protected $fillable = [
        'code',
        'libelle',
        'description',
        'client_id',
        'client_uuid',
        'ordre_production_id',
        'ordre_production_uuid',
        'agence_id',
        'agence_uuid',
        'date_debut_prevue',
        'date_fin_prevue',
        'date_debut_reelle',
        'date_fin_reelle',
        'statut',
        'motif_annulation',
        'annule_par',
        'annule_par_uuid',
        'date_annulation',
        'archived_at',
        'cree_par',
        'cree_par_uuid',
        'interruption_auto',
        'version',
    ];

    protected $casts = [
        'date_debut_prevue' => 'datetime',
        'date_fin_prevue' => 'datetime',
        'date_debut_reelle' => 'date',
        'date_fin_reelle' => 'date',
        'date_annulation' => 'datetime',
        'archived_at' => 'datetime',
        'interruption_auto' => 'boolean',
        'version' => 'integer',
    ];

    public function etapes(): HasMany
    {
        return $this->syncHasMany(EtapeProjet::class, 'projet_uuid', 'projet_id')->orderBy('ordre');
    }

    public function taches(): HasMany
    {
        return $this->syncHasMany(TacheProjet::class, 'projet_uuid', 'projet_id')->orderBy('ordre');
    }

    public function evenements(): HasMany
    {
        return $this->syncHasMany(EvenementProjet::class, 'projet_uuid', 'projet_id')->latest();
    }

    public function agence(): BelongsTo
    {
        return $this->syncBelongsTo(Agence::class, 'agence_uuid', 'agence_id');
    }

    public function client(): BelongsTo
    {
        return $this->syncBelongsTo(Client::class, 'client_uuid', 'client_id');
    }

    public function createur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'cree_par_uuid', 'cree_par');
    }

    public function scopeBrouillons($query)
    {
        return $query->where('statut', self::STATUT_BROUILLON);
    }

    public function scopeActifs($query)
    {
        return $query->whereIn('statut', [self::STATUT_EN_COURS, self::STATUT_TERMINE]);
    }

    public function peutEtreAnnule(): bool
    {
        return in_array($this->statut, [self::STATUT_BROUILLON, self::STATUT_EN_COURS], true);
    }

    public function estArchive(): bool
    {
        return $this->archived_at !== null;
    }

    public function peutEtreModifie(): bool
    {
        return in_array($this->statut, [self::STATUT_BROUILLON, self::STATUT_EN_COURS], true);
    }

    public function peutEtreSupprime(): bool
    {
        return $this->statut === self::STATUT_BROUILLON;
    }

    public function peutEtreDemarre(): bool
    {
        return $this->statut === self::STATUT_BROUILLON
            && $this->etapes()->exists()
            && $this->taches()->exists();
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients'],
            'ordre_production_id' => ['uuid' => 'ordre_production_uuid', 'table' => 'ordres_production'],
            'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences'],
            'annule_par' => ['uuid' => 'annule_par_uuid', 'table' => 'users'],
            'cree_par' => ['uuid' => 'cree_par_uuid', 'table' => 'users'],
        ];
    }
}
