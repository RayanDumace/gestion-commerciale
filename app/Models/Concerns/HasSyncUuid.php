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

        $data = [
            'table_name' => $table,
            'record_uuid' => $uuid,
            'operation' => $operation,
            'payload' => $operation === 'deleted' ? null : $this->syncPayload(),
            'occurred_at' => now(),
        ];

        if ($this->syncOutboxHasAgenceUuidColumn()) {
            $data['agence_uuid'] = $this->resolveSyncAgenceUuidForOutbox($data['payload'] ?? $this->attributesToArray());
        }

        SyncOutbox::query()->create($data);
    }

    public function syncPayload(): array
    {
        return $this->attributesToArray();
    }

    protected function syncOutboxHasAgenceUuidColumn(): bool
    {
        static $has = null;
        if ($has === null) {
            $has = \Illuminate\Support\Facades\Schema::hasTable('sync_outbox')
                && \Illuminate\Support\Facades\Schema::hasColumn('sync_outbox', 'agence_uuid');
        }

        return $has;
    }

    /**
     * @param  array<string,mixed>|null  $payload
     */
    protected function resolveSyncAgenceUuidForOutbox(?array $payload): ?string
    {
        $payload = is_array($payload) ? $payload : $this->attributesToArray();
        foreach (['agence_uuid', 'entrepot_uuid'] as $key) {
            $v = $payload[$key] ?? null;
            if (is_string($v) && trim($v) !== '') {
                return strtolower(trim($v));
            }
        }
        // IDs fallback (local only)
        foreach (['agence_id', 'entrepot_id'] as $key) {
            $id = $payload[$key] ?? null;
            if (is_numeric($id) && \Illuminate\Support\Facades\Schema::hasTable('agences')) {
                $row = \Illuminate\Support\Facades\DB::table('agences')->where('id', (int) $id)->first(['uuid']);
                if ($row && is_string($row->uuid ?? null) && trim((string) $row->uuid) !== '') {
                    return strtolower(trim((string) $row->uuid));
                }
            }
        }

        return null;
    }
}
