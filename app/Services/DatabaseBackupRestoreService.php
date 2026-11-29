<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class DatabaseBackupRestoreService
{
    private const FORMAT = 'k2n-database-backup';

    private const VERSION = 1;

    /**
     * @var list<string>
     */
    private const EXCLUDED_TABLES = [
        'cache',
        'cache_locks',
        'failed_jobs',
        'job_batches',
        'jobs',
        'migrations',
        'sessions',
    ];

    public function __construct(private readonly TableExportService $tableExportService) {}

    /**
     * @return list<string>
     */
    public function listTables(): array
    {
        return collect($this->tableExportService->listTables())
            ->reject(fn (string $table): bool => in_array($table, self::EXCLUDED_TABLES, true))
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $requestedTables
     * @return array{filename: string, content: string, mime: string, metadata: array<string, mixed>}
     */
    public function createBackup(array $requestedTables = []): array
    {
        $availableTables = $this->listTables();
        $tables = $requestedTables === []
            ? $availableTables
            : array_values(array_intersect($availableTables, $requestedTables));

        if ($tables === []) {
            throw new InvalidArgumentException('Aucune table exportable n\'a été sélectionnée.');
        }

        $payload = [];
        $counts = [];

        foreach ($tables as $table) {
            $columns = Schema::getColumnListing($table);
            $orderColumn = collect(['uuid', 'id'])->first(
                fn (string $column): bool => in_array($column, $columns, true),
            );

            $query = DB::table($table);
            if ($orderColumn !== null) {
                $query->orderBy($orderColumn);
            }

            $rows = $query->get()->map(static fn (object $row): array => (array) $row)->all();

            $payload[$table] = $rows;
            $counts[$table] = count($rows);
        }

        $metadata = $this->buildMetadata($tables, $counts);

        $content = json_encode(
            [
                'metadata' => $metadata,
                'tables' => $payload,
            ],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR,
        );

        return [
            'filename' => 'sauvegarde_'.now()->format('Y-m-d_His').'.json',
            'content' => $content,
            'mime' => 'application/json; charset=UTF-8',
            'metadata' => $metadata,
        ];
    }

    /**
     * @return array{filename: string, content: string, mime: string, metadata: array<string, mixed>}
     */
    public function preview(array $requestedTables = []): array
    {
        $availableTables = $this->listTables();
        $tables = $requestedTables === []
            ? $availableTables
            : array_values(array_intersect($availableTables, $requestedTables));

        if ($tables === []) {
            throw new InvalidArgumentException('Aucune table exportable n\'a été sélectionnée.');
        }

        $counts = [];
        foreach ($tables as $table) {
            $counts[$table] = DB::table($table)->count();
        }

        return [
            'tables' => $tables,
            'available_tables' => $availableTables,
            'metadata' => $this->buildMetadata($tables, $counts),
        ];
    }

    /**
     * @param  array<int, string>  $onlyTables
     * @return array<string, mixed>
     */
    public function restore(string $json, array $onlyTables = [], bool $skipExisting = true): array
    {
        try {
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new InvalidArgumentException('Le fichier de sauvegarde n\'est pas un JSON valide.', 0, $exception);
        }

        if (! is_array($decoded) || ! isset($decoded['tables']) || ! is_array($decoded['tables'])) {
            throw new InvalidArgumentException('Le fichier de sauvegarde ne contient pas de section "tables".');
        }

        $metadata = isset($decoded['metadata']) && is_array($decoded['metadata']) ? $decoded['metadata'] : [];
        if (($metadata['format'] ?? null) !== self::FORMAT) {
            throw new InvalidArgumentException('Format de sauvegarde non reconnu.');
        }

        $availableTables = $this->listTables();
        $selectedTables = $onlyTables === [] ? array_keys($decoded['tables']) : $onlyTables;
        $selectedTables = array_values(array_intersect($availableTables, $selectedTables));

        if ($selectedTables === []) {
            throw new InvalidArgumentException('Aucune table de la sauvegarde n\'existe dans cette base de données.');
        }

        $imported = 0;
        $skipped = 0;
        $importedPerTable = [];
        $skippedTables = array_values(array_diff(array_keys($decoded['tables']), $availableTables));

        DB::transaction(function () use ($decoded, $selectedTables, $skipExisting, &$imported, &$skipped, &$importedPerTable): void {
            foreach ($selectedTables as $table) {
                $rows = $decoded['tables'][$table] ?? [];
                if (! is_array($rows)) {
                    continue;
                }

                $columns = Schema::getColumnListing($table);
                $tableImported = 0;

                foreach ($rows as $row) {
                    if (! is_array($row)) {
                        $skipped++;

                        continue;
                    }

                    $adaptedRow = $this->adaptRow($table, $row, $columns);
                    if ($adaptedRow === []) {
                        $skipped++;

                        continue;
                    }

                    $keyColumn = in_array('uuid', $columns, true) && isset($adaptedRow['uuid'])
                        ? 'uuid'
                        : (in_array('id', $columns, true) && isset($adaptedRow['id']) ? 'id' : null);

                    if ($skipExisting && $keyColumn !== null) {
                        $exists = DB::table($table)
                            ->where($keyColumn, $adaptedRow[$keyColumn])
                            ->exists();

                        if ($exists) {
                            $skipped++;

                            continue;
                        }
                    }

                    DB::table($table)->insert($adaptedRow);
                    $imported++;
                    $tableImported++;
                }

                $importedPerTable[$table] = $tableImported;
            }
        });

        return [
            'success' => true,
            'imported' => $imported,
            'skipped' => $skipped,
            'tables' => $selectedTables,
            'imported_per_table' => $importedPerTable,
            'skipped_tables' => $skippedTables,
            'source_created_at' => $metadata['created_at'] ?? null,
        ];
    }

    /**
     * @param  array<int, string>  $tables
     * @param  array<string, int>  $counts
     * @return array<string, mixed>
     */
    private function buildMetadata(array $tables, array $counts): array
    {
        return [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'created_at' => now()->toIso8601String(),
            'driver' => DB::connection()->getDriverName(),
            'database' => DB::connection()->getDatabaseName(),
            'uuid_authoritative' => true,
            'tables' => $tables,
            'counts' => $counts,
            'total_tables' => count($tables),
            'total_records' => array_sum($counts),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<int, string>  $columns
     * @return array<string, mixed>
     */
    private function adaptRow(string $table, array $row, array $columns): array
    {
        $adapted = [];

        foreach ($row as $column => $value) {
            if (! is_string($column) || in_array($column, $columns, true)) {
                if (is_string($column) && in_array($column, $columns, true)) {
                    $adapted[$column] = $value;
                }

                continue;
            }

            if (str_ends_with($column, '_id')) {
                $uuidColumn = substr($column, 0, -3).'_uuid';
                if (in_array($uuidColumn, $columns, true) && array_key_exists($uuidColumn, $row)) {
                    $adapted[$uuidColumn] = $row[$uuidColumn];
                }
            }
        }

        return $adapted;
    }
}
