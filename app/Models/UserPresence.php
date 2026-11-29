<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPresence extends Model
{
    use HasSyncUuid, ResolvesSyncRelationKeys;

    public $timestamps = false;

    protected $primaryKey = 'session_hash';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['session_hash', 'user_id', 'user_uuid', 'connected_at', 'last_seen_at'];

    protected function casts(): array
    {
        return [
            'connected_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->syncBelongsTo(User::class, 'user_uuid', 'user_id');
    }
}
