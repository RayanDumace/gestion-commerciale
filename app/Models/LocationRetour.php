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

class LocationRetour extends Model
{
    use HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $fillable = [
        'code_retour',
        'location_id',
        'agence_id',
        'client_id',
        'date_retour',
        'type_retour',
        'statut',
        'rapport_reception',
        'empechement_type',
        'empechement_details',
        'jours_prolongation_empechement',
        'prolongation_id',
        'has_anomalie',
        'anomalie_details',
        'facture_anomalie_id',
        'receptionne_par',
        'created_by',
        'commentaire',

        'location_uuid',
        'agence_uuid',
        'client_uuid',
        'prolongation_uuid',
        'facture_anomalie_uuid',
        'receptionne_par_uuid',
        'created_by_uuid', ];

    protected $casts = [
        'date_retour' => 'datetime',
        'jours_prolongation_empechement' => 'decimal:2',
        'has_anomalie' => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $retour) {
            if (empty($retour->code_retour)) {
                $retour->code_retour = self::genererCode($retour->location_id);
            }
            if (empty($retour->statut)) {
                $retour->statut = 'brouillon';
            }
            if (empty($retour->date_retour)) {
                $retour->date_retour = now();
            }
        });
    }

    public static function genererCode(?int $locationId = null): string
    {
        $now = Carbon::now();
        $base = 'BRL-'.$now->format('ymdHis').'-'.str_pad((string) ($locationId ?? 0), 4, '0', STR_PAD_LEFT);
        $code = $base;
        $i = 1;
        while (self::where('code_retour', $code)->exists()) {
            $code = $base.'-'.$i;
            $i++;
        }

        return $code;
    }

    public function location(): BelongsTo
    {
        return $this->syncBelongsTo(Location::class, 'location_uuid', 'location_id');
    }

    public function agence(): BelongsTo
    {
        return $this->syncBelongsTo(Agence::class, 'agence_uuid', 'agence_id');
    }

    public function client(): BelongsTo
    {
        return $this->syncBelongsTo(Client::class, 'client_uuid', 'client_id');
    }

    public function prolongation(): BelongsTo
    {
        return $this->syncBelongsTo(LocationProlongation::class, 'prolongation_uuid', 'prolongation_id');
    }

    public function factureAnomalie(): BelongsTo
    {
        return $this->syncBelongsTo(Facture::class, 'facture_anomalie_uuid', 'facture_anomalie_id');
    }

    public function lignes(): HasMany
    {
        return $this->syncHasMany(LigneLocationRetour::class, 'location_retour_uuid', 'location_retour_id');
    }

    public function receptionnePar(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'receptionne_par_uuid', 'receptionne_par');
    }

    public function creePar(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'created_by_uuid', 'created_by');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'location_id' => ['uuid' => 'location_uuid', 'table' => 'locations'],
            'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences'],
            'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients'],
            'prolongation_id' => ['uuid' => 'prolongation_uuid', 'table' => 'location_prolongations'],
            'facture_anomalie_id' => ['uuid' => 'facture_anomalie_uuid', 'table' => 'factures'],
            'receptionne_par' => ['uuid' => 'receptionne_par_uuid', 'table' => 'users'],
            'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users'],
        ];
    }
}
