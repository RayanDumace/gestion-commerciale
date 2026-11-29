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

/**
 * Tournée de livraison : un ordre de mission qui regroupe plusieurs livraisons,
 * une par bordereau (et donc un rapport de livraison par arrêt).
 */
class Tournee extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    public const STATUT_BROUILLON = 'brouillon';

    public const STATUT_PLANIFIEE = 'planifiee';

    public const STATUT_EN_COURS = 'en_cours';

    public const STATUT_TERMINEE = 'terminee';

    public const STATUT_ANNULEE = 'annulee';

    /**
     * Statuts d'arrêt considérés comme clôturés.
     *
     * @var array<int, string>
     */
    public const STATUTS_ARRET_TERMINAUX = ['terminee', 'partielle', 'echec', 'annulee'];

    /**
     * Statuts d'arrêt encore en cours de traitement.
     *
     * @var array<int, string>
     */
    public const STATUTS_ARRET_ACTIFS = ['en_preparation', 'assignee', 'en_cours'];

    protected $table = 'tournees';

    protected $fillable = [
        'code_tournee',
        'date_tournee',
        'agence_id',
        'transporteur_id',
        'statut',
        'geolocalisation',
        'observations',
        'date_debut',
        'date_effective',
        'commence_par',
        'termine_par',
        'annule_par',
        'date_annulation',
        'motif_annulation',

        'agence_uuid',
        'transporteur_uuid',
        'commence_par_uuid',
        'termine_par_uuid',
        'annule_par_uuid',
    ];

    protected $casts = [
        'date_tournee' => 'date',
        'geolocalisation' => 'boolean',
        'date_debut' => 'datetime',
        'date_effective' => 'datetime',
        'date_annulation' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Arrêts de la tournée, une livraison par bordereau.
     */
    public function livraisons(): HasMany
    {
        return $this->syncHasMany(Livraison::class, 'tournee_uuid', 'tournee_id')->orderBy('ordre_tournee');
    }

    public function transporteur(): BelongsTo
    {
        return $this->syncBelongsTo(Transporteur::class, 'transporteur_uuid', 'transporteur_id');
    }

    public function agence(): BelongsTo
    {
        return $this->syncBelongsTo(Agence::class, 'agence_uuid', 'agence_id');
    }

    public function commenceur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'commence_par_uuid', 'commence_par');
    }

    public function termineur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'termine_par_uuid', 'termine_par');
    }

    public function annuleur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'annule_par_uuid', 'annule_par');
    }

    public function getNombreArretsAttribute(): int
    {
        return $this->livraisons->count();
    }

    public function getNombreArretsTerminesAttribute(): int
    {
        return $this->livraisons
            ->filter(fn (Livraison $livraison): bool => in_array($livraison->statut, self::STATUTS_ARRET_TERMINAUX, true))
            ->count();
    }

    /**
     * Progression de la tournée (arrêts clôturés / arrêts total).
     */
    public function getProgressionAttribute(): int
    {
        $total = $this->livraisons->count();

        if ($total === 0) {
            return $this->statut === self::STATUT_TERMINEE ? 100 : 0;
        }

        return (int) round(($this->nombre_arrets_termines / $total) * 100);
    }

    public function estTerminee(): bool
    {
        return $this->statut === self::STATUT_TERMINEE;
    }

    public function estActive(): bool
    {
        return in_array($this->statut, [self::STATUT_BROUILLON, self::STATUT_PLANIFIEE, self::STATUT_EN_COURS], true);
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences'],
            'transporteur_id' => ['uuid' => 'transporteur_uuid', 'table' => 'transporteurs'],
            'commence_par' => ['uuid' => 'commence_par_uuid', 'table' => 'users'],
            'termine_par' => ['uuid' => 'termine_par_uuid', 'table' => 'users'],
            'annule_par' => ['uuid' => 'annule_par_uuid', 'table' => 'users'],
        ];
    }
}
