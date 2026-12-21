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

class Depreciation extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    public const STATUT_BROUILLON = 'brouillon';

    public const STATUT_VALIDEE = 'validee';

    public const STATUT_ANNULEE = 'annulee';

    public const NATURE_DEPRECIATION = 'depreciation';

    public const NATURE_REPRISE = 'reprise';

    protected $table = 'depreciations';

    protected $fillable = [
        'numero',
        'date_constat',
        'nature',
        'statut',
        'entrepot_id',
        'entrepot_uuid',
        'type_depreciation_id',
        'type_depreciation_uuid',
        'depreciation_origine_id',
        'depreciation_origine_uuid',
        'observation',
        'total_valeur_brute',
        'total_depreciation',
        'total_valeur_nette',
        'quantite_totale',
        'nombre_articles',
        'created_by',
        'created_by_uuid',
        'valide_par',
        'valide_par_uuid',
        'date_validation',
        'annule_par',
        'annule_par_uuid',
        'date_annulation',
        'motif_annulation',
    ];

    protected $casts = [
        'date_constat' => 'date',
        'date_validation' => 'datetime',
        'date_annulation' => 'datetime',
        'total_valeur_brute' => 'decimal:2',
        'total_depreciation' => 'decimal:2',
        'total_valeur_nette' => 'decimal:2',
        'quantite_totale' => 'decimal:3',
        'nombre_articles' => 'integer',
    ];

    public function entrepot(): BelongsTo
    {
        return $this->syncBelongsTo(Agence::class, 'entrepot_uuid', 'entrepot_id');
    }

    public function typeDepreciation(): BelongsTo
    {
        return $this->syncBelongsTo(TypeDepreciation::class, 'type_depreciation_uuid', 'type_depreciation_id');
    }

    public function origine(): BelongsTo
    {
        return $this->syncBelongsTo(self::class, 'depreciation_origine_uuid', 'depreciation_origine_id');
    }

    public function reprises(): HasMany
    {
        return $this->syncHasMany(self::class, 'depreciation_origine_uuid', 'depreciation_origine_id');
    }

    public function lignes(): HasMany
    {
        return $this->syncHasMany(LigneDepreciation::class, 'depreciation_uuid', 'depreciation_id');
    }

    public function createur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'created_by_uuid', 'created_by');
    }

    public function valideur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'valide_par_uuid', 'valide_par');
    }

    public function annuleur(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'annule_par_uuid', 'annule_par');
    }

    public function estBrouillon(): bool
    {
        return $this->statut === self::STATUT_BROUILLON;
    }

    public function estValidee(): bool
    {
        return $this->statut === self::STATUT_VALIDEE;
    }

    public function estAnnulee(): bool
    {
        return $this->statut === self::STATUT_ANNULEE;
    }

    public function estReprise(): bool
    {
        return $this->nature === self::NATURE_REPRISE;
    }

    /**
     * @return array<string, array{uuid: string, table: string}>
     */
    protected function uuidForeignKeyMap(): array
    {
        return [
            'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences'],
            'type_depreciation_id' => ['uuid' => 'type_depreciation_uuid', 'table' => 'types_depreciations'],
            'depreciation_origine_id' => ['uuid' => 'depreciation_origine_uuid', 'table' => 'depreciations'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users'],
            'annule_par' => ['uuid' => 'annule_par_uuid', 'table' => 'users'],
        ];
    }
}
