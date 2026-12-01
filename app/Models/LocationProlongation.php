<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LocationProlongation extends Model
{
    use HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $fillable = [
        'code_prolongation',
        'location_id',
        'type',
        'reference_location',
        'date_fin_avant',
        'date_fin_apres',
        'date_echeance',
        'jours_prolongation',
        'motif',
        'empechement',
        'impact_financier',
        'ajoute_articles',
        'mode_facturation',
        'details_calcul',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'facture_id',
        'statut',
        'created_by',
        'valide_par',
        'date_validation',
        'commentaire',

        'location_uuid',
        'facture_uuid',
        'created_by_uuid',
        'valide_par_uuid', ];

    protected $casts = [
        'date_fin_avant' => 'datetime',
        'date_fin_apres' => 'datetime',
        'date_echeance' => 'date',
        'date_validation' => 'datetime',
        'jours_prolongation' => 'decimal:2',
        'impact_financier' => 'boolean',
        'ajoute_articles' => 'boolean',
        'details_calcul' => 'array',
        'montant_ht' => \App\Casts\FcfaAmount::class,
        'montant_tva' => \App\Casts\FcfaAmount::class,
        'montant_ttc' => \App\Casts\FcfaAmount::class,
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $prolongation) {
            if (empty($prolongation->code_prolongation)) {
                $prolongation->code_prolongation = self::genererCode($prolongation->location_id);
            }
            if (empty($prolongation->statut)) {
                $prolongation->statut = 'brouillon';
            }
        });
    }

    public static function genererCode(?int $locationId = null): string
    {
        $location = $locationId ? Location::query()->find($locationId) : null;
        $codeLocation = (string) ($location->code_location ?? '');

        if ($codeLocation !== '') {
            $core = (string) preg_replace('/^LOC-?/i', '', $codeLocation);
            $base = 'PRL-'.$core;
        } else {
            $now = Carbon::now();
            $base = 'PRL-'.$now->format('ymdHis').'-'.str_pad((string) ($locationId ?? 0), 4, '0', STR_PAD_LEFT);
        }

        $code = $base;
        $i = 1;
        while (self::where('code_prolongation', $code)->exists()) {
            $code = $base.'-'.$i;
            $i++;
        }

        return $code;
    }

    public function location(): BelongsTo
    {
        return $this->syncBelongsTo(Location::class, 'location_uuid', 'location_id');
    }

    public function facture(): BelongsTo
    {
        return $this->syncBelongsTo(Facture::class, 'facture_uuid', 'facture_id');
    }

    public function lignes(): HasMany
    {
        return $this->syncHasMany(LigneLocationProlongation::class, 'location_prolongation_uuid', 'location_prolongation_id');
    }

    public function creePar(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'created_by_uuid', 'created_by');
    }

    public function validePar(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'valide_par_uuid', 'valide_par');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'location_id' => ['uuid' => 'location_uuid', 'table' => 'locations'],
            'facture_id' => ['uuid' => 'facture_uuid', 'table' => 'factures'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users'],
        ];
    }
}
