<?php

namespace App\Models\Concerns;

use App\Models\SyncOutbox;
use App\Models\SyncTombstone;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HasSyncUuid
{
    protected static function bootHasSyncUuid(): void
    {
        static::creating(function ($model): void {
            if (Schema::hasColumn($model->getTable(), 'uuid') && empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });

        static::created(function ($model): void {
            $model->recordSyncChange('created');
        });

        static::updated(function ($model): void {
            if ($model->wasChanged('uuid')) {
                return;
            }
            $model->recordSyncChange('updated');
        });

        static::deleted(function ($model): void {
            $model->recordSyncChange('deleted');
        });
    }

    public static function withoutSyncRecording(callable $callback): mixed
    {
        return \App\Services\Sync\SyncContext::withoutRecording($callback);
    }

    protected function recordSyncChange(string $operation): void
    {
        if (! \App\Services\Sync\SyncContext::$recording) {
            return;
        }

        $table = $this->getTable();
        $normalizedTable = str_contains($table, '.') ? (string) substr(strrchr($table, '.'), 1) : $table;
        $excluded = array_map(
            fn ($t) => str_contains((string) $t, '.') ? (string) substr(strrchr((string) $t, '.'), 1) : (string) $t,
            config('sync.excluded_tables', [])
        );
        if (in_array($normalizedTable, $excluded, true)) {
            return;
        }

        $uuid = (string) $this->uuid;
        if ($uuid === '') {
            return;
        }

        if ($operation === 'deleted') {
            SyncTombstone::query()->updateOrCreate(
                ['table_name' => $table, 'record_uuid' => $uuid],
                ['deleted_at' => now(), 'synced_at' => null]
            );
        }

        SyncOutbox::query()->create([
            'table_name' => $table,
            'record_uuid' => $uuid,
            'operation' => $operation,
            'payload' => $operation === 'deleted' ? null : $this->syncPayload(),
            'occurred_at' => now(),
        ]);
    }

    public function syncPayload(): array
    {
        return $this->attributesToArray();
    }
}
