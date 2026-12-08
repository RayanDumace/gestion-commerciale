<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyncOutbox extends Model
{
    protected $table = 'sync_outbox';

    protected $fillable = [
        'table_name',
        'record_uuid',
        'agence_uuid',
        'operation',
        'payload',
        'occurred_at',
        'synced_at',
        'attempts',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'occurred_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }
}
