<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LivraisonPosition extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'livraison_positions';

    protected $fillable = [
        'livraison_id',
        'livraison_point_id',
        'user_id',
        'action',
        'latitude',
        'longitude',
        'precision_metres',
        'derogation',
        'motif_derogation',

        'livraison_uuid',
        'livraison_point_uuid',
        'user_uuid', ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'precision_metres' => 'integer',
        'derogation' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function livraison(): BelongsTo
    {
        return $this->syncBelongsTo(Livraison::class, 'livraison_uuid', 'livraison_id');
    }

    public function point(): BelongsTo
    {
        return $this->syncBelongsTo(LivraisonPoint::class, 'livraison_point_uuid', 'livraison_point_id');
    }

    public function user(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'user_uuid', 'user_id');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'livraison_id' => ['uuid' => 'livraison_uuid', 'table' => 'livraisons'],
            'livraison_point_id' => ['uuid' => 'livraison_point_uuid', 'table' => 'livraison_points'],
            'user_id' => ['uuid' => 'user_uuid', 'table' => 'users'],
        ];
    }
}
