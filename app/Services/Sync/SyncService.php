<?php

namespace App\Services\Sync;

use App\Models\SyncLog;
use App\Models\SyncOutbox;
use App\Models\SyncState;
use App\Models\SyncTombstone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SyncService
{
    /** @var array<string, list<array{from: string, table: string, to: string}>> */
    private array $foreignKeyCache = [];

    /** @var array<string, array<string, string>> */
    private array $columnTypeCache = [];

    /** @var array<string, array<string, array<string, mixed>>> */
    private array $columnMetaCache = [];

    /** @var list<string>|null */
    private ?array $tableOrderCache = null;

    private const MAX_REPORT_DETAILS = 200;

    public function remoteUrl(): string
    {
        $config = app(\App\Services\DatabaseConfigService::class)->getConfig();
        $url = trim((string) ($config['sync_remote_url'] ?? ''));

        if ($url === '') {
            $url = trim((string) config('sync.remote_url', ''));
        }

        return rtrim($url, '/');
    }

    public function remoteToken(): string
    {
        $config = app(\App\Services\DatabaseConfigService::class)->getConfig();
        $token = (string) ($config['sync_remote_token'] ?? '');

        if ($token === '') {
            $token = (string) config('sync.remote_token', '');
        }

        return $token;
    }

    public function push(?int $parentLogId = null, array $scope = ['mode' => 'all', 'agence_uuids' => []]): array
    {
        $scope = $this->normalizeScope($scope);
        $remoteUrl = $this->remoteUrl();
        $token = $this->remoteToken();

        if ($remoteUrl === '' || $token === '') {
            throw new \RuntimeException('L’adresse du serveur de synchronisation et la clé d’authentification doivent être configurées.');
        }

        $log = SyncLog::query()->create([
            'direction' => 'push',
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            $batchSize = (int) config('sync.batch_size', 100);
            $candidates = SyncOutbox::query()
                ->whereNull('synced_at')
                ->orderBy('occurred_at')
                ->limit(max($batchSize * 5, $batchSize))
                ->get();
            $changes = $candidates
                ->filter(fn (SyncOutbox $row): bool => $this->rowInScope($row->table_name, is_array($row->payload) ? $row->payload : [], $scope))
                ->take($batchSize)
                ->values();

            $payload = [
                'device_id' => $this->deviceId(),
                'scope_mode' => $scope['mode'],
                'agence_uuids' => $scope['agence_uuids'],
                'changes' => $changes->map(fn (SyncOutbox $row): array => [
                    'table' => $row->table_name,
                    'uuid' => $row->record_uuid,
                    'operation' => $row->operation,
                    'payload' => $this->enrichPayload($row->table_name, is_array($row->payload) ? $row->payload : null),
                    'occurred_at' => optional($row->occurred_at)->toIso8601String(),
                ])->values()->all(),
            ];

            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(30)
                ->post($remoteUrl.'/api/sync/push', $payload);

            if (! $response->successful()) {
                throw new \RuntimeException('Push échoué: '.$response->status().' '.$response->body());
            }

            $accepted = collect($response->json('accepted', []));
            $now = now();
            $tables = [];
            $details = [];
            $appliedCount = 0;
            $pendingCount = 0;
            $conflictCount = 0;

            foreach ($changes as $change) {
                $table = (string) $change->table_name;
                $tables[$table] ??= ['sent' => 0, 'applied' => 0, 'pending' => 0, 'conflicts' => 0];
                $tables[$table]['sent']++;

                $match = $accepted->first(function ($item) use ($change): bool {
                    return ($item['table'] ?? null) === $change->table_name
                        && ($item['uuid'] ?? null) === $change->record_uuid
                        && ($item['operation'] ?? null) === $change->operation;
                });

                $result = is_array($match) ? ($match['result'] ?? 'applied') : ($accepted->isEmpty() ? 'applied' : 'pending');
                $remoteError = is_array($match) ? ($match['error'] ?? null) : null;

                if ($result === 'error') {
                    $change->increment('attempts');
                    $change->update(['last_error' => is_string($remoteError) ? Str::limit($remoteError, 500, '...') : 'remote apply error']);
                    $tables[$table]['pending']++;
                    $pendingCount++;
                } elseif ($result !== 'pending') {
                    $change->update(['synced_at' => $now, 'last_error' => $result === 'conflict' ? 'conflict: local newer' : null]);
                    $tables[$table]['applied']++;
                    $appliedCount++;
                    if ($result === 'conflict') {
                        $tables[$table]['conflicts']++;
                        $conflictCount++;
                    }
                } else {
                    $change->increment('attempts');
                    $change->update(['last_error' => 'pending: FK dependency not synced yet']);
                    $tables[$table]['pending']++;
                    $pendingCount++;
                }

                $this->appendReportDetail($details, [
                    'direction' => 'push',
                    'table' => $table,
                    'uuid' => (string) $change->record_uuid,
                    'operation' => (string) $change->operation,
                    'result' => $result,
                    'label' => $this->recordLabel($table, is_array($change->payload) ? $change->payload : []),
                    'error' => is_string($remoteError) ? Str::limit($remoteError, 200, '...') : null,
                ]);
            }

            $log->update([
                'status' => 'success',
                'finished_at' => now(),
                'pushed_count' => $appliedCount,
                'conflict_count' => $conflictCount,
                'meta' => [
                    'pending' => $pendingCount,
                    'tables' => $tables,
                    'details' => $details,
                    'parent_id' => $parentLogId,
                    'scope_mode' => $scope['mode'],
                    'scope_agence_uuids' => $scope['agence_uuids'],
                ],
            ]);

            return [
                'pushed' => $appliedCount,
                'pending' => $pendingCount,
                'conflicts' => $conflictCount,
                'tables' => $tables,
                'details' => $details,
            ];
        } catch (\Throwable $e) {
            $message = $this->friendlyRemoteExceptionMessage($e);
            $log->update([
                'status' => 'failed',
                'finished_at' => now(),
                'error' => $message,
            ]);
            throw new \RuntimeException($message, 0, $e);
        }
    }

    public function pull(?int $parentLogId = null, array $scope = ['mode' => 'all', 'agence_uuids' => []]): array
    {
        $scope = $this->normalizeScope($scope);
        $remoteUrl = $this->remoteUrl();
        $token = $this->remoteToken();

        if ($remoteUrl === '' || $token === '') {
            throw new \RuntimeException('L’adresse du serveur de synchronisation et la clé d’authentification doivent être configurées.');
        }

        $log = SyncLog::query()->create([
            'direction' => 'pull',
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            $stateKey = $this->scopedStateKey('last_pull_at', $scope);
            $pendingKey = $this->scopedStateKey('pending_pull_changes', $scope);
            $since = SyncState::query()->where('key', $stateKey)->value('value');
            if (! $since && $this->isAllScope($scope)) {
                $since = SyncState::query()->where('key', 'last_pull_at')->value('value');
            }
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(30)
                ->get($remoteUrl.'/api/sync/pull', [
                    'since' => $since,
                    'limit' => $this->batchSize(),
                    'scope_mode' => $scope['mode'],
                    'agence_uuids' => json_encode($scope['agence_uuids']),
                ]);

            if (! $response->successful()) {
                throw new \RuntimeException('Pull échoué: '.$response->status().' '.$response->body());
            }

            $fetchedChanges = collect($response->json('changes', []))->all();
            $pendingState = SyncState::query()->where('key', $pendingKey)->value('value');
            if (! $pendingState && $this->isAllScope($scope)) {
                $pendingState = SyncState::query()->where('key', 'pending_pull_changes')->value('value');
            }
            $pendingChanges = is_string($pendingState) ? json_decode($pendingState, true) : [];
            $pendingChanges = is_array($pendingChanges) ? array_values(array_filter($pendingChanges, 'is_array')) : [];

            $merged = [];
            foreach (array_merge($pendingChanges, $fetchedChanges) as $change) {
                $key = implode('|', [
                    (string) ($change['table'] ?? ''),
                    (string) ($change['uuid'] ?? ''),
                    (string) ($change['operation'] ?? ''),
                    (string) ($change['occurred_at'] ?? ''),
                ]);
                $merged[$key] = $change;
            }

            $changes = $this->sortChangesForApply(array_values($merged));
            $applied = 0;
            $conflicts = 0;
            $pending = 0;
            $tables = [];
            $details = [];
            $stillPendingChanges = [];

            foreach ($changes as $change) {
                $table = (string) ($change['table'] ?? 'inconnue');
                $tables[$table] ??= ['applied' => 0, 'conflicts' => 0, 'pending' => 0];

                $result = $this->applyRemoteChange($change, fromPull: true, scope: $scope);
                if ($result === 'applied') {
                    $applied++;
                    $tables[$table]['applied']++;
                } elseif ($result === 'conflict') {
                    $conflicts++;
                    $tables[$table]['conflicts']++;
                } elseif ($result === 'pending') {
                    $pending++;
                    $tables[$table]['pending']++;
                    $stillPendingChanges[] = $change;
                }

                $this->appendReportDetail($details, [
                    'direction' => 'pull',
                    'table' => $table,
                    'uuid' => (string) ($change['uuid'] ?? ''),
                    'operation' => (string) ($change['operation'] ?? ''),
                    'result' => $result,
                    'label' => $this->recordLabel($table, is_array($change['payload'] ?? null) ? $change['payload'] : []),
                ]);
            }

            $nextCursor = $response->json('cursor');
            if ($nextCursor) {
                SyncState::query()->updateOrCreate(['key' => $stateKey], ['value' => $nextCursor]);
            }

            SyncState::query()->updateOrCreate(
                ['key' => $pendingKey],
                ['value' => json_encode(array_values($stillPendingChanges), JSON_UNESCAPED_UNICODE)]
            );

            $log->update([
                'status' => 'success',
                'finished_at' => now(),
                'pulled_count' => $applied,
                'conflict_count' => $conflicts,
                'meta' => [
                    'pending' => $pending,
                    'tables' => $tables,
                    'details' => $details,
                    'parent_id' => $parentLogId,
                    'scope_mode' => $scope['mode'],
                    'scope_agence_uuids' => $scope['agence_uuids'],
                ],
            ]);

            return [
                'pulled' => $applied,
                'conflicts' => $conflicts,
                'pending' => $pending,
                'tables' => $tables,
                'details' => $details,
            ];
        } catch (\Throwable $e) {
            $message = $this->friendlyRemoteExceptionMessage($e);
            $log->update([
                'status' => 'failed',
                'finished_at' => now(),
                'error' => $message,
            ]);
            throw new \RuntimeException($message, 0, $e);
        }
    }

    public function applyRemoteChange(array $change, bool $fromPull = false): string
    {
        $table = (string) ($change['table'] ?? '');
        $uuid = (string) ($change['uuid'] ?? '');
        $operation = (string) ($change['operation'] ?? '');
        $payload = $change['payload'] ?? null;
        $occurredAt = isset($change['occurred_at']) ? Carbon::parse($change['occurred_at']) : now();

        if ($table === '' || $uuid === '' || ! in_array($operation, ['created', 'updated', 'deleted'], true)) {
            return 'ignored';
        }

        if ($this->isExcludedTable($table) || ! Schema::hasTable($table)) {
            return 'ignored';
        }

        if ($fromPull && $this->isPullExcludedTable($table)) {
            return 'ignored';
        }

        return SyncContext::withoutRecording(function () use ($table, $uuid, $operation, $payload, $occurredAt): string {
            $existing = DB::table($table)->where('uuid', $uuid)->first();

            if ($existing && isset($existing->updated_at)) {
                $localUpdatedAt = Carbon::parse($existing->updated_at);
                if ($localUpdatedAt->greaterThan($occurredAt)) {
                    $hasPendingOutbox = SyncOutbox::query()
                        ->where('table_name', $table)
                        ->where('record_uuid', $uuid)
                        ->whereNull('synced_at')
                        ->exists();

                    if (! $hasPendingOutbox) {
                        $localPayload = $this->filterPayload($table, (array) $existing);
                        SyncOutbox::query()->create([
                            'table_name' => $table,
                            'record_uuid' => $uuid,
                            'operation' => 'updated',
                            'payload' => $localPayload,
                            'occurred_at' => $localUpdatedAt,
                        ]);
                    }

                    return 'conflict'; // last-write-wins: local is newer, queued for push
                }
            }

            if ($operation === 'deleted') {
                if ($existing) {
                    if (Schema::hasColumn($table, 'deleted_at')) {
                        DB::table($table)->where('uuid', $uuid)->update([
                            'deleted_at' => $occurredAt,
                            'updated_at' => $occurredAt,
                        ]);
                    } else {
                        DB::table($table)->where('uuid', $uuid)->delete();
                    }
                }

                SyncTombstone::query()->updateOrCreate(
                    ['table_name' => $table, 'record_uuid' => $uuid],
                    ['deleted_at' => $occurredAt, 'synced_at' => now()]
                );

                return 'applied';
            }

            if (! is_array($payload)) {
                return 'ignored';
            }

            $data = $this->filterPayload($table, $payload);
            $data = $this->resolveForeignKeys($table, $data, $payload);

            if ($data === null) {
                return 'pending'; // FK dependency not synced yet
            }

            $data = $this->normalizeJsonValues($data);
            $data = $this->normalizeDateTimeValues($table, $data);
            $data = $this->guardNullColumns($table, $data, $existing === null);

            $data['uuid'] = $uuid;
            $data['updated_at'] = $occurredAt;

            if ($existing) {
                unset($data['id']);
                DB::table($table)->where('uuid', $uuid)->update($data);
            } else {
                unset($data['id']);
                if (Schema::hasColumn($table, 'created_at') && ! isset($data['created_at'])) {
                    $data['created_at'] = $occurredAt;
                }
                $data = $this->guardNullColumns($table, $data, true);
                DB::table($table)->insert($data);
            }

            return 'applied';
        });
    }

    public function acceptPush(array $changes): array
    {
        $accepted = [];
        $sorted = $this->sortChangesForApply($changes);

        foreach ($sorted as $change) {
            $error = null;

            try {
                $result = $this->applyRemoteChange($change);
            } catch (\Throwable $e) {
                $result = 'error';
                $error = $e->getMessage();
            }

            $accepted[] = [
                'table' => $change['table'] ?? null,
                'uuid' => $change['uuid'] ?? null,
                'operation' => $change['operation'] ?? null,
                'result' => $result,
                'error' => $error,
            ];
        }

        return $accepted;
    }

    public function pullChangesSince(?string $since, int $limit = 100): array
    {
        $query = SyncOutbox::query()->orderBy('occurred_at')->orderBy('id');
        if ($since) {
            $query->where('occurred_at', '>', Carbon::parse($since));
        }

        $rows = $query->limit($limit)->get()->filter(function ($row) use ($table, $scope) {
            return $this->rowInScope($table, (array) $row, $scope);
        })->values();
        $cursor = $rows->last()?->occurred_at?->toIso8601String() ?? $since;

        return [
            'changes' => $rows->map(fn (SyncOutbox $row): array => [
                'table' => $row->table_name,
                'uuid' => $row->record_uuid,
                'operation' => $row->operation,
                'payload' => $this->enrichPayload($row->table_name, is_array($row->payload) ? $row->payload : null),
                'occurred_at' => optional($row->occurred_at)->toIso8601String(),
            ])->values()->all(),
            'cursor' => $cursor,
        ];
    }

    public function testRemoteConnection(): array
    {
        $remoteUrl = $this->remoteUrl();
        $token = $this->remoteToken();

        if ($remoteUrl === '' || $token === '') {
            return [
                'success' => false,
                'message' => 'Le serveur distant n’est pas configuré. Renseignez l’adresse du serveur et la clé d’authentification.',
            ];
        }

        $startedAt = microtime(true);

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(15)
                ->get($remoteUrl.'/api/sync/pull', [
                    'limit' => 1,
                ]);

            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => 'Connexion établie avec le serveur distant. Le token est accepté.',
                    'remote_url' => $remoteUrl,
                    'duration_ms' => $durationMs,
                    'status_code' => $response->status(),
                ];
            }

            if ($response->status() === 401) {
                return [
                    'success' => false,
                    'message' => 'Connexion au serveur réussie, mais la clé d’authentification a été refusée. Vérifiez la clé saisie.',
                    'remote_url' => $remoteUrl,
                    'duration_ms' => $durationMs,
                    'status_code' => $response->status(),
                ];
            }

            return [
                'success' => false,
                'message' => 'Le serveur distant a répondu avec une erreur (code '.$response->status().'). Réessayez plus tard ou contactez l’administrateur.',
                'remote_url' => $remoteUrl,
                'duration_ms' => $durationMs,
                'status_code' => $response->status(),
            ];
        } catch (\Throwable $e) {
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

            return [
                'success' => false,
                'message' => $this->friendlyRemoteError($e),
                'remote_url' => $remoteUrl,
                'duration_ms' => $durationMs,
                'status_code' => null,
            ];
        }
    }

    private function friendlyRemoteError(\Throwable $e): string
    {
        $message = $e->getMessage();

        return match (true) {
            str_contains($message, 'Could not resolve host'),
            str_contains($message, 'Name or service not known'),
            str_contains($message, 'No address associated with hostname') => 'Serveur introuvable. Vérifiez l’adresse du serveur web et votre connexion internet.',
            str_contains($message, 'Connection timed out'),
            str_contains($message, 'Operation timed out'),
            str_contains($message, 'Resolving timed out'),
            str_contains($message, 'timed out') => 'Le serveur met trop de temps à répondre. Vérifiez votre connexion internet puis réessayez.',
            str_contains($message, 'Connection refused') => 'Connexion refusée par le serveur. Vérifiez l’adresse du serveur et que le service en ligne est disponible.',
            str_contains($message, 'SSL'),
            str_contains($message, 'certificate') => 'Problème de connexion sécurisée (HTTPS). Vérifiez l’adresse du serveur.',
            str_contains($message, 'Network is unreachable'),
            str_contains($message, 'No route to host'),
            str_contains($message, 'Could not connect to host') => 'Connexion internet indisponible. Vérifiez votre réseau puis réessayez.',
            default => 'Impossible de contacter le serveur distant. Vérifiez l’adresse du serveur, la clé et votre connexion internet.',
        };
    }

    public function friendlyRemoteExceptionMessage(\Throwable $e): string
    {
        $message = $e->getMessage();
        if (
            str_contains($message, 'cURL error')
            || str_contains($message, 'Could not resolve host')
            || str_contains($message, 'Connection timed out')
            || str_contains($message, 'Operation timed out')
            || str_contains($message, 'Network is unreachable')
            || str_contains($message, 'SSL certificate')
            || str_contains($message, 'No route to host')
            || str_contains($message, 'Connection refused')
        ) {
            return $this->friendlyRemoteError($e);
        }

        return $message;
    }

    public function getTableOrder(): array
    {
        return $this->tableOrder();
    }

    public function queueFullPush(?array $onlyTables = null, ?string $since = null, bool $forceFull = false, array $scope = ['mode' => 'all', 'agence_uuids' => []]): int
    {
        $scope = $this->normalizeScope($scope);
        $tables = $this->tableOrder();
        $allowed = $onlyTables ? array_intersect($tables, $onlyTables) : $tables;
        $fullPushExcluded = array_map(
            fn ($table) => $this->normalizeTableName((string) $table),
            config('sync.full_push_excluded_tables', config('sync.pull_excluded_tables', []))
        );
        $allowed = array_values(array_filter(
            $allowed,
            fn (string $table): bool => ! in_array($this->normalizeTableName($table), $fullPushExcluded, true)
        ));
        $queued = 0;

        $sinceDate = null;
        if (! $forceFull && $since) {
            try {
                $sinceDate = Carbon::parse($since)->subMinutes(5)->toDateTimeString();
            } catch (\Throwable) {
                $sinceDate = null;
            }
        }

        foreach ($allowed as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'uuid')) {
                continue;
            }

            $query = DB::table($table);
            if (! $forceFull && $sinceDate && Schema::hasColumn($table, 'updated_at')) {
                $query->where('updated_at', '>=', $sinceDate);
            }

            if (Schema::hasColumn($table, 'id')) {
                $query->orderBy('id')->chunkById(200, function ($rows) use ($table, &$queued, $scope): void {
                    foreach ($rows as $row) {
                        $rowArr = (array) $row;
                        if (! $this->rowInScope($table, $rowArr, $scope)) {
                            continue;
                        }
                        $this->queueRowForPush($table, $rowArr, $queued);
                    }
                });
            } else {
                $query->orderBy('uuid')->chunk(200, function ($rows) use ($table, &$queued, $scope): void {
                    foreach ($rows as $row) {
                        $rowArr = (array) $row;
                        if (! $this->rowInScope($table, $rowArr, $scope)) {
                            continue;
                        }
                        $this->queueRowForPush($table, $rowArr, $queued);
                    }
                });
            }
        }

        return $queued;
    }

    private function queueRowForPush(string $table, array $row, int &$queued): void
    {
        $uuid = (string) ($row['uuid'] ?? '');
        if ($uuid === '') {
            return;
        }

        SyncOutbox::query()->updateOrCreate(
            [
                'table_name' => $table,
                'record_uuid' => $uuid,
                'operation' => 'updated',
                'synced_at' => null,
            ],
            [
                'payload' => $row,
                'occurred_at' => now(),
                'last_error' => null,
            ]
        );
        $queued++;
    }

    public function snapshot(string $table, int $afterId = 0, int $limit = 200, ?string $since = null, array $scope = ['mode' => 'all', 'agence_uuids' => []]): array
    {
        $scope = $this->normalizeScope($scope);
        if (! in_array($table, $this->syncTables(), true) || ! Schema::hasTable($table)) {
            return ['rows' => [], 'next_after_id' => $afterId, 'done' => true];
        }

        $sinceDate = null;
        if ($since) {
            try {
                $sinceDate = Carbon::parse($since)->subMinutes(5)->toDateTimeString();
            } catch (\Throwable) {
                $sinceDate = null;
            }
        }

        if (! Schema::hasColumn($table, 'id')) {
            $query = DB::table($table);
            if ($sinceDate && Schema::hasColumn($table, 'updated_at')) {
                $query->where('updated_at', '>=', $sinceDate);
            }
            $rows = $query->get()->filter(fn ($row) => $this->rowInScope($table, (array) $row, $scope))->values();
            $payloadRows = $rows->map(function ($row) use ($table): array {
                $payload = $this->enrichPayload($table, (array) $row);

                return [
                    'table' => $table,
                    'uuid' => (string) ($row->uuid ?? ''),
                    'operation' => 'updated',
                    'payload' => $payload,
                    'occurred_at' => isset($row->updated_at) ? Carbon::parse($row->updated_at)->toIso8601String() : now()->toIso8601String(),
                ];
            })->values()->all();

            return [
                'rows' => $payloadRows,
                'next_after_id' => 0,
                'done' => true,
            ];
        }

        $query = DB::table($table)->orderBy('id')->where('id', '>', $afterId);
        if ($sinceDate && Schema::hasColumn($table, 'updated_at')) {
            $query->where('updated_at', '>=', $sinceDate);
        }
        $rows = $query->limit($limit)->get()->filter(function ($row) use ($table, $scope) {
            return $this->rowInScope($table, (array) $row, $scope);
        })->values();
        $payloadRows = $rows->map(function ($row) use ($table): array {
            $payload = $this->enrichPayload($table, (array) $row);

            return [
                'table' => $table,
                'uuid' => (string) ($row->uuid ?? ''),
                'operation' => 'updated',
                'payload' => $payload,
                'occurred_at' => isset($row->updated_at) ? Carbon::parse($row->updated_at)->toIso8601String() : now()->toIso8601String(),
            ];
        })->values()->all();

        $last = $rows->last();
        $nextAfterId = $last && isset($last->id) ? (int) $last->id : $afterId;

        return [
            'rows' => $payloadRows,
            'next_after_id' => $nextAfterId,
            'done' => $rows->count() < $limit,
        ];
    }

    public function pullSnapshot(?array $tables = null, ?string $since = null, array $scope = ['mode' => 'all', 'agence_uuids' => []]): array
    {
        $scope = $this->normalizeScope($scope);
        $remoteUrl = $this->remoteUrl();
        $token = $this->remoteToken();

        if ($remoteUrl === '' || $token === '') {
            throw new \RuntimeException('L’adresse du serveur de synchronisation et la clé d’authentification doivent être configurées.');
        }

        $tables = $tables ?: $this->tableOrder();
        $applied = 0;
        $pending = 0;
        $conflicts = 0;
        $tableSummary = [];
        $details = [];

        foreach ($tables as $table) {
            $afterId = 0;
            $tableSummary[$table] ??= ['applied' => 0, 'pending' => 0, 'conflicts' => 0];
            do {
                $response = Http::withToken($token)
                    ->acceptJson()
                    ->timeout(60)
                    ->get($remoteUrl.'/api/sync/snapshot', [
                        'table' => $table,
                        'after_id' => $afterId,
                        'limit' => 200,
                        'since' => $since,
                        'scope_mode' => $scope['mode'],
                        'agence_uuids' => json_encode($scope['agence_uuids']),
                    ]);

                if (! $response->successful()) {
                    throw new \RuntimeException('Snapshot échoué: '.$response->status().' '.$response->body());
                }

                $rows = $response->json('rows', []);
                foreach ($rows as $change) {
                    $result = $this->applyRemoteChange($change, fromPull: true, scope: $scope);
                    if ($result === 'applied') {
                        $applied++;
                        $tableSummary[$table]['applied']++;
                    } elseif ($result === 'pending') {
                        $pending++;
                        $tableSummary[$table]['pending']++;
                    } elseif ($result === 'conflict') {
                        $conflicts++;
                        $tableSummary[$table]['conflicts']++;
                    }

                    $this->appendReportDetail($details, [
                        'direction' => 'pull',
                        'table' => (string) ($change['table'] ?? $table),
                        'uuid' => (string) ($change['uuid'] ?? ''),
                        'operation' => (string) ($change['operation'] ?? 'snapshot'),
                        'result' => $result,
                        'label' => $this->recordLabel((string) ($change['table'] ?? $table), is_array($change['payload'] ?? null) ? $change['payload'] : []),
                    ]);
                }

                $afterId = (int) $response->json('next_after_id', $afterId);
                $done = (bool) $response->json('done', true);
            } while (! $done);
        }

        return [
            'applied' => $applied,
            'pending' => $pending,
            'conflicts' => $conflicts,
            'tables' => $tableSummary,
            'details' => $details,
        ];
    }

    /**
     * Synchronisation bidirectionnelle complète.
     * - Récupère le snapshot distant (met à jour/crée localement ce qui manque ou est ancien côté local selon last-write-wins)
     * - Met en file toutes les données locales et les pousse
     * - Rejoue pull/push pour résoudre les dépendances FK en attente
     */
    public function reconcile(int $maxPasses = 3, array $scope = ['mode' => 'all', 'agence_uuids' => []]): array
    {
        $scope = $this->normalizeScope($scope);
        $remoteUrl = $this->remoteUrl();
        $token = $this->remoteToken();

        if ($remoteUrl === '' || $token === '') {
            throw new \RuntimeException('L’adresse du serveur de synchronisation et la clé d’authentification doivent être configurées.');
        }

        $log = SyncLog::query()->create([
            'direction' => 'push',
            'status' => 'running',
            'started_at' => now(),
            'meta' => ['mode' => 'reconcile', 'scope_mode' => $scope['mode'], 'scope_agence_uuids' => $scope['agence_uuids']],
        ]);

        try {
            $summary = [
                'snapshot' => null,
                'queued' => 0,
                'pushes' => [],
                'pulls' => [],
            ];

            $summary['snapshot'] = $this->pullSnapshot(null, null, $scope);
            $summary['queued'] = $this->queueFullPush(null, null, false, $scope);

            for ($pass = 1; $pass <= $maxPasses; $pass++) {
                $push = $this->push($log->id, $scope);
                $summary['pushes'][] = $push + ['pass' => $pass];

                $pull = $this->pull($log->id, $scope);
                $summary['pulls'][] = $pull + ['pass' => $pass];

                $pendingOutbox = SyncOutbox::query()->whereNull('synced_at')->count();
                $pendingPull = (int) ($pull['pending'] ?? 0);
                $pushed = (int) ($push['pushed'] ?? 0);
                $pulled = (int) ($pull['pulled'] ?? 0);

                if ($pendingOutbox === 0 && $pendingPull === 0 && $pushed === 0 && $pulled === 0) {
                    break;
                }
            }

            // Dernier snapshot léger non nécessaire; le curseur pull est avancé par pull() quand pending==0.
            $aggregateTables = [];
            $details = [];
            $addTableCounts = function (string $table, array $counts) use (&$aggregateTables): void {
                $aggregateTables[$table] ??= ['sent' => 0, 'applied' => 0, 'conflicts' => 0, 'pending' => 0];
                foreach (['sent', 'applied', 'conflicts', 'pending'] as $key) {
                    $aggregateTables[$table][$key] += (int) ($counts[$key] ?? 0);
                }
            };
            $addDetails = function (array $items) use (&$details): void {
                foreach ($items as $item) {
                    if (count($details) >= self::MAX_REPORT_DETAILS) {
                        break;
                    }
                    if (is_array($item)) {
                        $details[] = $item;
                    }
                }
            };

            foreach (($summary['snapshot']['tables'] ?? []) as $table => $counts) {
                $addTableCounts((string) $table, $counts);
            }
            $addDetails(is_array($summary['snapshot']['details'] ?? null) ? $summary['snapshot']['details'] : []);
            foreach ($summary['pushes'] as $push) {
                foreach (($push['tables'] ?? []) as $table => $counts) {
                    $addTableCounts((string) $table, $counts);
                }
                $addDetails(is_array($push['details'] ?? null) ? $push['details'] : []);
            }
            foreach ($summary['pulls'] as $pull) {
                foreach (($pull['tables'] ?? []) as $table => $counts) {
                    $addTableCounts((string) $table, $counts);
                }
                $addDetails(is_array($pull['details'] ?? null) ? $pull['details'] : []);
            }

            $summary['tables'] = $aggregateTables;
            $summary['details'] = $details;
            $lastPull = collect($summary['pulls'])->last();
            $summary['pending'] = SyncOutbox::query()->whereNull('synced_at')->count()
                + (int) (is_array($lastPull) ? ($lastPull['pending'] ?? 0) : 0);
            $summary['mode'] = 'reconcile';

            $log->update([
                'status' => 'success',
                'finished_at' => now(),
                'pushed_count' => collect($summary['pushes'])->sum('pushed'),
                'pulled_count' => collect($summary['pulls'])->sum('pulled'),
                'conflict_count' => collect($summary['pulls'])->sum('conflicts') + (int) ($summary['snapshot']['conflicts'] ?? 0),
                'meta' => $summary,
            ]);

            return $summary;
        } catch (\Throwable $e) {
            $message = $this->friendlyRemoteExceptionMessage($e);
            $log->update([
                'status' => 'failed',
                'finished_at' => now(),
                'error' => $message,
            ]);
            throw new \RuntimeException($message, 0, $e);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $details
     * @param  array<string, mixed>  $detail
     */
    private function appendReportDetail(array &$details, array $detail): void
    {
        if (count($details) >= self::MAX_REPORT_DETAILS) {
            return;
        }

        $entry = [
            'direction' => (string) ($detail['direction'] ?? ''),
            'table' => (string) ($detail['table'] ?? ''),
            'uuid' => (string) ($detail['uuid'] ?? ''),
            'operation' => (string) ($detail['operation'] ?? ''),
            'result' => (string) ($detail['result'] ?? ''),
            'label' => $detail['label'] ?? null,
        ];

        if (isset($detail['error']) && is_string($detail['error']) && $detail['error'] !== '') {
            $entry['error'] = Str::limit($detail['error'], 200, '...');
        }

        $details[] = $entry;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function recordLabel(string $table, array $payload): ?string
    {
        foreach (['numero', 'reference', 'code', 'nom', 'name', 'libelle', 'titre', 'designation', 'email', 'login', 'username', 'raison_sociale'] as $key) {
            $value = $payload[$key] ?? null;
            if (is_string($value) && trim($value) !== '') {
                return Str::limit(trim($value), 80, '...');
            }
        }

        foreach ($payload as $key => $value) {
            if (is_string($value) && trim($value) !== '' && preg_match('/(numero|reference|code|nom|name|libelle|titre|email)/i', (string) $key)) {
                return Str::limit(trim($value), 80, '...');
            }
        }

        return null;
    }

    private function filterPayload(string $table, array $payload): array
    {
        $columns = Schema::getColumnListing($table);

        return collect($payload)
            ->only($columns)
            ->except(['id'])
            ->all();
    }

    /**
     * Encode les valeurs tableau/objet en JSON pour les colonnes JSON/texte.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeJsonValues(array $data): array
    {
        foreach ($data as $column => $value) {
            if (is_array($value) || is_object($value)) {
                $data[$column] = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }

        return $data;
    }

    /**
     * Normalise les dates ISO 8601 (ex. 2026-11-27T21:42:15.000000Z) vers le format attendu par la base distante.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeDateTimeValues(string $table, array $data): array
    {
        if ($data === []) {
            return $data;
        }

        $columnTypes = $this->columnTypes($table);
        $dateTypes = ['date', 'datetime', 'timestamp', 'datetime_immutable', 'timestamp_immutable'];

        foreach ($data as $column => $value) {
            if (! is_string($value) || $value === '') {
                continue;
            }

            $type = strtolower((string) ($columnTypes[$column] ?? ''));
            if (! in_array($type, $dateTypes, true)) {
                continue;
            }

            try {
                $parsed = Carbon::parse($value);
            } catch (\Throwable) {
                continue;
            }

            $data[$column] = $type === 'date'
                ? $parsed->format('Y-m-d')
                : $parsed->format('Y-m-d H:i:s');
        }

        return $data;
    }

    /**
     * @return array<string, string>
     */
    private function columnTypes(string $table): array
    {
        if (! array_key_exists($table, $this->columnTypeCache)) {
            $this->columnTypeCache[$table] = [];

            foreach (Schema::getColumnListing($table) as $column) {
                $this->columnTypeCache[$table][$column] = Schema::getColumnType($table, $column);
            }
        }

        return $this->columnTypeCache[$table];
    }

    /**
     * @return array<string, array{name: string, nullable: bool, default: mixed}>
     */
    private function columnMeta(string $table): array
    {
        if (! array_key_exists($table, $this->columnMetaCache)) {
            $meta = [];

            foreach (Schema::getColumns($table) as $column) {
                $name = (string) ($column['name'] ?? '');
                if ($name === '') {
                    continue;
                }

                $meta[$name] = [
                    'name' => $name,
                    'nullable' => (bool) ($column['nullable'] ?? false),
                    'default' => $column['default'] ?? null,
                ];
            }

            $this->columnMetaCache[$table] = $meta;
        }

        return $this->columnMetaCache[$table];
    }

    /**
     * Évite les erreurs 1048 quand la source envoie null sur une colonne NOT NULL.
     * En mise à jour, on omet la colonne pour conserver la valeur distante existante.
     * En insertion, on applique un repli sûr si possible.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function guardNullColumns(string $table, array $data, bool $isInsert): array
    {
        foreach ($this->columnMeta($table) as $name => $meta) {
            if (! array_key_exists($name, $data) || $data[$name] !== null) {
                continue;
            }

            if ($meta['nullable']) {
                continue;
            }

            if (! $isInsert) {
                unset($data[$name]);

                continue;
            }

            if ($meta['default'] !== null) {
                unset($data[$name]);

                continue;
            }

            $type = strtolower((string) ($this->columnTypes($table)[$name] ?? ''));
            $data[$name] = match (true) {
                str_contains($type, 'int') => 0,
                in_array($type, ['decimal', 'float', 'double', 'real'], true) => 0,
                $type === 'boolean' => false,
                $type === 'json' => '{}',
                in_array($type, ['date'], true) => now()->toDateString(),
                in_array($type, ['datetime', 'timestamp', 'datetime_immutable', 'timestamp_immutable'], true) => now()->format('Y-m-d H:i:s'),
                default => '',
            };
        }

        return $data;
    }

    /**
     * @param  array{mode?:string,agence_uuids?:array<int,string>}  $scope
     * @return array{mode:string,agence_uuids:array<int,string>}
     */
    public function normalizeScope(array $scope): array
    {
        $mode = in_array(($scope['mode'] ?? 'all'), ['all', 'selected'], true) ? (string) $scope['mode'] : 'all';
        $uuids = array_values(array_unique(array_filter(array_map(function ($v) {
            if (! is_string($v)) {
                return null;
            }
            $v = strtolower(trim($v));

            return preg_match('/^[0-9a-f-]{36}$/', $v) ? $v : null;
        }, is_array($scope['agence_uuids'] ?? null) ? $scope['agence_uuids'] : []))));

        if ($mode !== 'selected' || $uuids === []) {
            return ['mode' => 'all', 'agence_uuids' => []];
        }

        return ['mode' => 'selected', 'agence_uuids' => $uuids];
    }

    /**
     * @param  array{mode:string,agence_uuids:array<int,string>}  $scope
     */
    public function isAllScope(array $scope): bool
    {
        return ($scope['mode'] ?? 'all') !== 'selected' || empty($scope['agence_uuids']);
    }

    /**
     * @param  array{mode:string,agence_uuids:array<int,string>}  $scope
     */
    public function scopedStateKey(string $key, array $scope): string
    {
        if ($this->isAllScope($scope)) {
            return $key;
        }

        $ids = $scope['agence_uuids'];
        sort($ids);

        return $key.'::'.substr(sha1(implode(',', $ids)), 0, 16);
    }

    private function batchSize(): int
    {
        return (int) config('sync.batch_size', 100);
    }

    /**
     * @param  array<string,mixed>  $payload
     * @param  array{mode:string,agence_uuids:array<int,string>}  $scope
     */
    private function rowInScope(string $table, array $payload, array $scope): bool
    {
        $scope = $this->normalizeScope($scope);
        if ($this->isAllScope($scope)) {
            return true;
        }

        $table = $this->normalizeTableName($table);
        $globalTables = array_merge(
            array_map(fn ($t) => $this->normalizeTableName((string) $t), config('sync.excluded_tables', [])),
            [
                'agences', 'users', 'roles', 'permissions', 'role_user', 'permission_role', 'model_has_roles', 'model_has_permissions',
                'parametre_societes', 'parametre_facturations', 'parametre_comptables', 'parametre_comptable_gescoms', 'parametre_comptable_gespros',
                'parametre_comptable_m_p_s', 'parametre_comptable_stocks', 'parametre_deductions', 'parametre_documents',
                'categories', 'familles', 'sous_familles', 'conditionnements', 'unites_mesures', 'mode_paiements', 'modes_paiement',
                'remises', 'motif_remises', 'type_avoirs', 'taux_tvas', 'banques', 'villes', 'pays', 'regions', 'departements',
                'articles', 'plans_comptables', 'journaux_comptables', 'exercices_comptables', 'comptes_bancaires',
                'database_migrations_history', 'sync_outbox', 'sync_state', 'sync_logs', 'sync_tombstones',
            ]
        );
        if (in_array($table, $globalTables, true)) {
            return true;
        }

        // direct payload uuids (supports transfers with source+destination)
        $directUuids = [];
        foreach (['agence_uuid', 'entrepot_uuid', 'agence_destination_uuid'] as $key) {
            $v = $this->stringValue($payload[$key] ?? null);
            if ($v) {
                $directUuids[] = strtolower($v);
            }
        }
        foreach (['agence_id', 'entrepot_id', 'agence_destination'] as $key) {
            $v = $this->lookupUuidById('agences', $payload[$key] ?? null);
            if ($v) {
                $directUuids[] = strtolower($v);
            }
        }
        if ($directUuids !== []) {
            foreach ($directUuids as $du) {
                if (in_array($du, $scope['agence_uuids'], true)) {
                    return true;
                }
            }

            // has known agency refs but none selected
            // continue to parent resolution only if no direct agency refs were decisive? no: it's out of scope.
            return false;
        }

        $agenceUuid = $this->resolveAgenceUuidForRow($table, $payload);
        if ($agenceUuid === null) {
            // Known dependency table but unresolved agency: do not leak to other agencies.
            if ($this->isKnownScopedTable($table)) {
                return false;
            }

            // Unknown mapping: keep data to avoid breaking FK/dependencies.
            return true;
        }

        return in_array(strtolower($agenceUuid), $scope['agence_uuids'], true);
    }

    /**
     * @param  array<string,mixed>  $payload
     */
    private function resolveAgenceUuidForRow(string $table, array $payload): ?string
    {
        $direct = $this->extractAgenceUuidFromPayload($payload);
        if ($direct !== null) {
            return $direct;
        }

        // Known child/dependency tables (UUID-first).
        $map = [
            'ligne_facture_vente_directs' => ['facture_vente_directs', 'facture_vente_direct_uuid', 'facture_vente_direct_id'],
            'ligne_factures' => ['factures', 'facture_uuid', 'facture_id'],
            'lignes_bordereau_livraison' => ['bordereaux_livraison', 'bordereau_livraison_uuid', 'bordereau_livraison_id'],
            'ligne_bordereau_livraisons' => ['bordereaux_livraison', 'bordereau_livraison_uuid', 'bordereau_livraison_id'],
            'ligne_bons_commande' => ['bons_commande', 'bon_commande_uuid', 'bon_commande_id'],
            'lignes_bons_commande' => ['bons_commande', 'bon_commande_uuid', 'bon_commande_id'],
            'ligne_proformas' => ['proformas', 'proforma_uuid', 'proforma_id'],
            'lignes_proformas' => ['proformas', 'proforma_uuid', 'proforma_id'],
            'ligne_avoirs' => ['avoirs', 'avoir_uuid', 'avoir_id'],
            'lignes_avoirs' => ['avoirs', 'avoir_uuid', 'avoir_id'],
            'ligne_sorties_stock' => ['sorties_stock', 'sortie_stock_uuid', 'sortie_stock_id'],
            'ligne_entrees_stock' => ['entrees_stock', 'entree_stock_uuid', 'entree_stock_id'],
            'ligne_entrees_stocks' => ['entrees_stock', 'entree_stock_uuid', 'entree_stock_id'],
            'lignes_entree_stock' => ['entrees_stock', 'entree_stock_uuid', 'entree_stock_id'],
            'conversions_bordereau_factures' => ['bordereaux_livraison', 'bordereau_livraison_uuid', 'bordereau_livraison_id'],
            'factures' => ['agences', 'agence_uuid', 'agence_id'],
            'facture_vente_directs' => ['agences', 'agence_uuid', 'agence_id'],
            'avoirs' => ['factures', 'facture_uuid', 'facture_id'],
            'sorties_stock' => ['agences', 'entrepot_uuid', 'entrepot_id'],
            'entrees_stock' => ['agences', 'entrepot_uuid', 'entrepot_id'],
            'lignes_entree_stock' => ['agences', 'entrepot_uuid', 'entrepot_id'],
            'stocks_par_entrepot' => ['agences', 'entrepot_uuid', 'entrepot_id'],
            'inventaires' => ['agences', 'entrepot_uuid', 'entrepot_id'],
            'ligne_inventaires' => ['agences', 'entrepot_uuid', 'entrepot_id'],
            'productions' => ['agences', 'entrepot_uuid', 'entrepot_id'],
            'stock_production' => ['agences', 'entrepot_uuid', 'entrepot_id'],
            'mouvements_stock_production' => ['agences', 'entrepot_uuid', 'entrepot_id'],
            'receptions_achat' => ['agences', 'entrepot_uuid', 'entrepot_id'],
            'retours_achat' => ['agences', 'entrepot_uuid', 'entrepot_id'],
            'mouvement_caisses' => ['caisses', 'caisse_uuid', 'caisse_id'],
            'paiements' => ['factures', 'facture_uuid', 'facture_id'],
            'suivi_creances' => ['facture_vente_directs', 'facture_uuid', 'facture_id'],
            'acomptes_creance' => ['suivi_creances', 'suivi_creance_uuid', 'suivi_creance_id'],
            'alertes_creance' => ['suivi_creances', 'suivi_creance_uuid', 'suivi_creance_id'],
            'reglements_facture_vente_directs' => ['facture_vente_directs', 'facture_vente_direct_uuid', 'facture_vente_direct_id'],
            'lignes_ordre_achat' => ['ordres_achat', 'ordre_achat_uuid', 'ordre_achat_id'],
            'ligne_ordre_achats' => ['ordres_achat', 'ordre_achat_uuid', 'ordre_achat_id'],
            'tournee_stocks' => ['tournees', 'tournee_uuid', 'tournee_id'],
            'tournee_ventes' => ['tournees', 'tournee_uuid', 'tournee_id'],
            'location_lignes' => ['locations', 'location_uuid', 'location_id'],
            'location_retour_lignes' => ['location_retours', 'location_retour_uuid', 'location_retour_id'],
            'exploitation_affectations' => ['exploitations', 'exploitation_uuid', 'exploitation_id'],
        ];

        if (! isset($map[$table])) {
            return null;
        }

        // paiements can link to facture (factures) or suivi_creance or facture_vente_direct context
        if ($table === 'paiements') {
            foreach ([['suivi_creances', 'suivi_creance_uuid', 'suivi_creance_id'], ['factures', 'facture_uuid', 'facture_id']] as [$pt,$uk,$ik]) {
                $pu = $this->stringValue($payload[$uk] ?? null) ?? $this->lookupUuidById($pt, $payload[$ik] ?? null);
                if ($pu) {
                    $parentRow = $this->findRowByUuid($pt, $pu);
                    if (is_array($parentRow)) {
                        $a = $this->resolveAgenceUuidForRow($pt, $parentRow);
                        if ($a) {
                            return $a;
                        }
                    }
                }
            }

            return null;
        }

        [$parentTable, $uuidKey, $idKey] = $map[$table];
        $parentUuid = $this->stringValue($payload[$uuidKey] ?? null);
        $fk = is_array($payload['__fk_uuids'] ?? null) ? $payload['__fk_uuids'] : [];
        if ($parentUuid === null) {
            $parentUuid = $this->stringValue($fk[$idKey] ?? null);
        }
        if ($parentUuid === null) {
            $parentUuid = $this->lookupUuidById($parentTable, $payload[$idKey] ?? null);
        }
        if ($parentUuid === null) {
            // special case: sorties_stock may be linked by numero SD-{code} to facture_vente_directs
            if ($table === 'sorties_stock') {
                $numero = $this->stringValue($payload['numero'] ?? null);
                if ($numero && str_starts_with($numero, 'SD-')) {
                    $code = substr($numero, 3);
                    $facture = DB::table('facture_vente_directs')->where('code_facture', $code)->first(['agence_uuid', 'agence_id']);
                    if ($facture) {
                        return $this->stringValue($facture->agence_uuid ?? null) ?? $this->lookupUuidById('agences', $facture->agence_id ?? null);
                    }
                }
            }
            if ($table === 'mouvement_caisses') {
                // fallback via facture_vente_directs code in document
                $doc = $this->stringValue($payload['document'] ?? null);
                if ($doc && Schema::hasTable('facture_vente_directs')) {
                    $facture = DB::table('facture_vente_directs')->where('code_facture', $doc)->first(['agence_uuid', 'agence_id']);
                    if ($facture) {
                        return $this->stringValue($facture->agence_uuid ?? null) ?? $this->lookupUuidById('agences', $facture->agence_id ?? null);
                    }
                }
            }

            return null;
        }

        if ($parentTable === 'agences') {
            return $parentUuid;
        }

        $parentRow = $this->findRowByUuid($parentTable, $parentUuid);
        if (! is_array($parentRow)) {
            return null;
        }

        return $this->resolveAgenceUuidForRow($parentTable, $parentRow);
    }

    /**
     * @param  array<string,mixed>  $payload
     */
    private function extractAgenceUuidFromPayload(array $payload): ?string
    {
        foreach (['agence_uuid', 'entrepot_uuid', 'agence_destination_uuid'] as $key) {
            $value = $this->stringValue($payload[$key] ?? null);
            if ($value !== null) {
                return strtolower($value);
            }
        }

        $fk = is_array($payload['__fk_uuids'] ?? null) ? $payload['__fk_uuids'] : [];
        foreach (['agence_id', 'entrepot_id', 'agence_destination'] as $key) {
            $value = $this->stringValue($fk[$key] ?? null);
            if ($value !== null) {
                return strtolower($value);
            }
        }

        // local id fallback only
        $agenceId = $payload['agence_id'] ?? $payload['entrepot_id'] ?? $payload['agence_destination'] ?? null;
        $uuid = $this->lookupUuidById('agences', $agenceId);

        return $uuid ? strtolower($uuid) : null;
    }

    private function isKnownScopedTable(string $table): bool
    {
        $table = $this->normalizeTableName($table);
        $known = [
            'facture_vente_directs', 'factures', 'ligne_facture_vente_directs', 'ligne_factures',
            'sorties_stock', 'ligne_sorties_stock', 'entrees_stock', 'ligne_entrees_stock', 'lignes_entree_stock', 'ligne_entrees_stocks',
            'stocks_par_entrepot', 'mouvement_stocks', 'mouvement_caisses', 'caisses', 'caissiers',
            'suivi_creances', 'paiements', 'acomptes_creance', 'alertes_creance', 'reglements_facture_vente_directs',
            'bordereaux_livraison', 'lignes_bordereau_livraison', 'ligne_bordereau_livraisons', 'conversions_bordereau_factures',
            'bons_commande', 'ligne_bons_commande', 'lignes_bons_commande', 'proformas', 'ligne_proformas', 'lignes_proformas',
            'avoirs', 'ligne_avoirs', 'lignes_avoirs', 'inventaires', 'ligne_inventaires',
            'productions', 'stock_production', 'mouvements_stock_production', 'receptions_achat', 'retours_achat',
            'ordres_achat', 'lignes_ordre_achat', 'tournees', 'tournee_stocks', 'tournee_ventes',
            'locations', 'location_lignes', 'location_retours', 'location_retour_lignes',
            'clotures_journalieres', 'vendeurs', 'magasiniers', 'transporteurs', 'exploitation_affectations', 'exploitations', 'projets',
            'fournisseurs',
        ];

        return in_array($table, $known, true);
    }

    private function stringValue(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $v = trim($value);

        return $v === '' ? null : $v;
    }

    private function lookupUuidById(string $table, mixed $id): ?string
    {
        if (! is_numeric($id) || ! Schema::hasTable($table) || ! Schema::hasColumn($table, 'id') || ! Schema::hasColumn($table, 'uuid')) {
            return null;
        }
        $row = DB::table($table)->where('id', (int) $id)->first(['uuid']);

        return $row && is_string($row->uuid ?? null) && trim((string) $row->uuid) !== '' ? (string) $row->uuid : null;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function findRowByUuid(string $table, string $uuid): ?array
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'uuid')) {
            return null;
        }
        $row = DB::table($table)->where('uuid', $uuid)->first();

        return $row ? (array) $row : null;
    }

    private function enrichPayload(string $table, ?array $payload): ?array
    {
        if (! is_array($payload)) {
            return $payload;
        }

        $fkUuids = [];
        foreach ($this->getForeignKeys($table) as $fk) {
            $from = $fk['from'];
            $value = $payload[$from] ?? null;
            if ($value === null || $value === '') {
                continue;
            }

            $refRow = DB::table($fk['table'])->where($fk['to'], $value)->first(['uuid']);
            if ($refRow && ! empty($refRow->uuid)) {
                $fkUuids[$from] = (string) $refRow->uuid;
            }
        }

        if ($fkUuids !== []) {
            $payload['__fk_uuids'] = $fkUuids;
        }

        return $payload;
    }

    private function resolveForeignKeys(string $table, array $data, array $originalPayload): ?array
    {
        $fkUuids = $originalPayload['__fk_uuids'] ?? [];
        if (! is_array($fkUuids)) {
            $fkUuids = [];
        }

        foreach ($this->getForeignKeys($table) as $fk) {
            $from = $fk['from'];
            if (! array_key_exists($from, $data)) {
                continue;
            }

            $localValue = $data[$from];
            if ($localValue === null || $localValue === '') {
                continue;
            }

            $refUuid = $fkUuids[$from] ?? null;
            if (! is_string($refUuid) || $refUuid === '') {
                // Try resolving by existing local id if it already matches; otherwise pending.
                $exists = DB::table($fk['table'])->where($fk['to'], $localValue)->exists();
                if ($exists) {
                    continue;
                }

                return null;
            }

            $refRow = DB::table($fk['table'])->where('uuid', $refUuid)->first([$fk['to']]);
            if (! $refRow) {
                return null;
            }

            $data[$from] = $refRow->{$fk['to']};
        }

        return $data;
    }

    /**
     * @param  array<int, array<string, mixed>>  $changes
     * @return array<int, array<string, mixed>>
     */
    private function sortChangesForApply(array $changes): array
    {
        $order = $this->tableOrder();
        $rank = array_flip($order);

        usort($changes, function (array $a, array $b) use ($rank): int {
            $tableA = (string) ($a['table'] ?? '');
            $tableB = (string) ($b['table'] ?? '');
            $opA = (string) ($a['operation'] ?? '');
            $opB = (string) ($b['operation'] ?? '');

            $rankA = $rank[$tableA] ?? PHP_INT_MAX;
            $rankB = $rank[$tableB] ?? PHP_INT_MAX;

            // Deletes should be applied in reverse dependency order.
            if ($opA === 'deleted') {
                $rankA = -$rankA;
            }
            if ($opB === 'deleted') {
                $rankB = -$rankB;
            }

            return $rankA <=> $rankB;
        });

        return $changes;
    }

    /**
     * @return list<string>
     */
    private function tableOrder(): array
    {
        if ($this->tableOrderCache !== null) {
            return $this->tableOrderCache;
        }

        $tables = $this->syncTables();
        $deps = [];
        foreach ($tables as $table) {
            $deps[$table] = [];
            foreach ($this->getForeignKeys($table) as $fk) {
                $ref = $fk['table'];
                if ($ref !== $table && in_array($ref, $tables, true)) {
                    $deps[$table][] = $ref;
                }
            }
            $deps[$table] = array_values(array_unique($deps[$table]));
        }

        $visited = [];
        $visiting = [];
        $order = [];

        $visit = function (string $table) use (&$visit, &$visited, &$visiting, &$order, $deps): void {
            if (isset($visited[$table])) {
                return;
            }
            if (isset($visiting[$table])) {
                return; // cycle: break it
            }
            $visiting[$table] = true;
            foreach ($deps[$table] ?? [] as $dep) {
                $visit($dep);
            }
            unset($visiting[$table]);
            $visited[$table] = true;
            $order[] = $table;
        };

        foreach ($tables as $table) {
            $visit($table);
        }

        return $this->tableOrderCache = $order;
    }

    private function normalizeTableName(string $table): string
    {
        $parts = explode('.', $table);

        return end($parts) ?: $table;
    }

    private function isExcludedTable(string $table): bool
    {
        $excluded = array_map(fn ($t) => $this->normalizeTableName((string) $t), config('sync.excluded_tables', []));

        return in_array($this->normalizeTableName($table), $excluded, true);
    }

    private function isPullExcludedTable(string $table): bool
    {
        $pullExcluded = array_map(fn ($t) => $this->normalizeTableName((string) $t), config('sync.pull_excluded_tables', []));

        return in_array($this->normalizeTableName($table), $pullExcluded, true);
    }

    /**
     * @return list<string>
     */
    private function syncTables(): array
    {
        $all = Schema::getTableListing();
        $tables = array_values(array_filter($all, fn (string $table): bool => ! $this->isExcludedTable($table)));

        sort($tables);

        return $tables;
    }

    /**
     * @return list<array{from: string, table: string, to: string}>
     */
    private function getForeignKeys(string $table): array
    {
        if (isset($this->foreignKeyCache[$table])) {
            return $this->foreignKeyCache[$table];
        }

        $driver = DB::connection()->getDriverName();
        $fks = [];

        if ($driver === 'sqlite') {
            $rows = DB::select("PRAGMA foreign_key_list('{$table}')");
            foreach ($rows as $row) {
                $fks[] = ['from' => $row->from, 'table' => $row->table, 'to' => $row->to];
            }
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            $dbName = DB::connection()->getDatabaseName();
            $rows = DB::select(
                'SELECT COLUMN_NAME as `from`, REFERENCED_TABLE_NAME as `table`, REFERENCED_COLUMN_NAME as `to`
                 FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
                [$dbName, $table]
            );
            foreach ($rows as $row) {
                $fks[] = ['from' => $row->from, 'table' => $row->table, 'to' => $row->to];
            }
        }

        return $this->foreignKeyCache[$table] = $fks;
    }

    private function deviceId(): string
    {
        $id = (string) config('sync.device_id');
        if ($id !== '') {
            return $id;
        }

        $state = SyncState::query()->firstWhere('key', 'device_id');
        if ($state) {
            return (string) $state->value;
        }

        $generated = (string) Str::uuid();
        SyncState::query()->create(['key' => 'device_id', 'value' => $generated]);

        return $generated;
    }
}
