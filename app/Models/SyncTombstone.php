<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyncTombstone extends Model
{
    protected $table = 'sync_tombstones';

    protected $fillable = [
        'table_name',
        'record_uuid',
        'deleted_at',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'deleted_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }
}
