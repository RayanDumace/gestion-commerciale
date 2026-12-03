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
    public function createBackup(array $requestedTables = [], string $format = 'json'): array
    {
        return $format === 'csv'
            ? $this->createCsvBackup($requestedTables)
            : $this->createJsonBackup($requestedTables);
    }

    /**
     * @param  array<int, string>  $requestedTables
     * @return array{filename: string, content: string, mime: string, metadata: array<string, mixed>}
     */
    private function createJsonBackup(array $requestedTables): array
    {
        [$tables, $payload, $counts] = $this->collectRows($requestedTables);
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
     * Archive ZIP contenant un fichier CSV par table et un fichier de métadonnées.
     *
     * @param  array<int, string>  $requestedTables
     * @return array{filename: string, content: string, mime: string, metadata: array<string, mixed>}
     */
    private function createCsvBackup(array $requestedTables): array
    {
        [$tables, $payload, $counts] = $this->collectRows($requestedTables);
        $metadata = $this->buildMetadata($tables, $counts);

        $archivePath = tempnam(sys_get_temp_dir(), 'k2n_backup_');

        if ($archivePath === false) {
            throw new \RuntimeException('Impossible de préparer l’archive de sauvegarde.');
        }

        $zip = new \ZipArchive;

        if ($zip->open($archivePath, \ZipArchive::OVERWRITE) !== true) {
            @unlink($archivePath);

            throw new \RuntimeException('Impossible de préparer l’archive de sauvegarde.');
        }

        $backupPayload = json_encode(
            [
                'metadata' => $metadata,
                'tables' => $payload,
            ],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR,
        );

        // JSON complet pour une restauration fidèle, + CSV pour consultation tableur.
        $zip->addFromString('backup.json', $backupPayload);
        $zip->addFromString('metadata.json', json_encode(['metadata' => $metadata], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));

        foreach ($payload as $table => $rows) {
            $zip->addFromString(
                $table.'_'.now()->format('Y-m-d_His').'.csv',
                $this->buildCsvContent($table, $rows),
            );
        }

        $zip->close();

        $content = file_get_contents($archivePath);
        @unlink($archivePath);

        if ($content === false) {
            throw new \RuntimeException('Impossible de générer l’archive de sauvegarde.');
        }

        return [
            'filename' => 'sauvegarde_'.now()->format('Y-m-d_His').'.zip',
            'content' => $content,
            'mime' => 'application/zip',
            'metadata' => $metadata,
        ];
    }

    /**
     * @param  array<int, string>  $requestedTables
     * @return array{0: list<string>, 1: array<string, list<array<string, mixed>>>, 2: array<string, int>}
     */
    private function collectRows(array $requestedTables): array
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

        return [$tables, $payload, $counts];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function buildCsvContent(string $table, array $rows): string
    {
        $columns = Schema::getColumnListing($table);
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            throw new \RuntimeException('Impossible de générer le fichier CSV.');
        }

        // BOM UTF-8 pour un affichage correct des accents dans Excel.
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $columns, ';');

        foreach ($rows as $row) {
            $line = [];

            foreach ($columns as $column) {
                $value = $row[$column] ?? null;
                $line[] = $value === null ? '' : (string) $value;
            }

            fputcsv($handle, $line, ';');
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        if ($content === false) {
            throw new \RuntimeException('Impossible de générer le fichier CSV.');
        }

        return $content;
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
    public function restore(string $content, array $onlyTables = [], bool $skipExisting = true): array
    {
        $json = $this->extractBackupJson($content);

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

        Schema::disableForeignKeyConstraints();

        try {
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

                        $existingKey = $this->existingRowKey($table, $adaptedRow, $columns);

                        if ($existingKey !== null) {
                            if ($skipExisting) {
                                $skipped++;

                                continue;
                            }

                            try {
                                DB::table($table)->where($existingKey['column'], $existingKey['value'])->update($adaptedRow);
                                $imported++;
                                $tableImported++;
                            } catch (\Illuminate\Database\QueryException $exception) {
                                if ($this->isDuplicateKeyException($exception)) {
                                    $skipped++;

                                    continue;
                                }

                                throw $exception;
                            }

                            continue;
                        }

                        try {
                            DB::table($table)->insert($adaptedRow);
                            $imported++;
                            $tableImported++;
                        } catch (\Illuminate\Database\QueryException $exception) {
                            if ($this->isDuplicateKeyException($exception)) {
                                if (! $skipExisting) {
                                    $duplicateKey = $this->existingRowKey($table, $adaptedRow, $columns);
                                    if ($duplicateKey !== null) {
                                        try {
                                            DB::table($table)->where($duplicateKey['column'], $duplicateKey['value'])->update($adaptedRow);
                                            $imported++;
                                            $tableImported++;

                                            continue;
                                        } catch (\Illuminate\Database\QueryException $updateException) {
                                            if ($this->isDuplicateKeyException($updateException)) {
                                                $skipped++;

                                                continue;
                                            }

                                            throw $updateException;
                                        }
                                    }
                                }

                                $skipped++;

                                continue;
                            }

                            throw $exception;
                        }
                    }

                    $importedPerTable[$table] = $tableImported;
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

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
     * @param  array<string, mixed>  $row
     * @param  array<int, string>  $columns
     * @return array{column: string, value: mixed}|null
     */
    private function existingRowKey(string $table, array $row, array $columns): ?array
    {
        if (in_array('uuid', $columns, true) && isset($row['uuid'])) {
            if (DB::table($table)->where('uuid', $row['uuid'])->exists()) {
                return ['column' => 'uuid', 'value' => $row['uuid']];
            }
        }

        if (in_array('id', $columns, true) && isset($row['id'])) {
            if (DB::table($table)->where('id', $row['id'])->exists()) {
                return ['column' => 'id', 'value' => $row['id']];
            }
        }

        return null;
    }

    private function isDuplicateKeyException(\Illuminate\Database\QueryException $exception): bool
    {
        if ($exception instanceof \Illuminate\Database\UniqueConstraintViolationException) {
            return true;
        }

        $sqlState = (string) $exception->getCode();
        $driverCode = $exception->errorInfo[1] ?? null;

        return in_array($sqlState, ['23000', '23505'], true)
            || in_array($driverCode, [1062, 19, 2067], false);
    }

    private function extractBackupJson(string $content): string
    {
        if (! str_starts_with($content, 'PK')) {
            return $content;
        }

        $archivePath = tempnam(sys_get_temp_dir(), 'k2n_restore_');

        if ($archivePath === false) {
            throw new InvalidArgumentException('Impossible de lire l’archive de sauvegarde.');
        }

        file_put_contents($archivePath, $content);

        $zip = new \ZipArchive;
        $opened = $zip->open($archivePath);

        if ($opened !== true) {
            @unlink($archivePath);

            throw new InvalidArgumentException('L’archive de sauvegarde est invalide.');
        }

        try {
            $json = $this->extractJsonFromZip($zip);

            if ($json !== null) {
                return $json;
            }

            return $this->buildJsonFromCsvZip($zip);
        } finally {
            $zip->close();
            @unlink($archivePath);
        }
    }

    private function extractJsonFromZip(\ZipArchive $zip): ?string
    {
        $preferred = ['backup.json', 'sauvegarde.json', 'data.json'];

        foreach ($preferred as $name) {
            $index = $zip->locateName($name, \ZipArchive::FL_NOCASE | \ZipArchive::FL_NODIR);
            if ($index !== false) {
                $content = $zip->getFromIndex($index);
                if (is_string($content) && $this->looksLikeBackupJson($content)) {
                    return $content;
                }
            }
        }

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);
            if (! is_string($name) || ! str_ends_with(strtolower($name), '.json')) {
                continue;
            }

            $content = $zip->getFromIndex($index);
            if (is_string($content) && $this->looksLikeBackupJson($content)) {
                return $content;
            }
        }

        return null;
    }

    private function looksLikeBackupJson(string $content): bool
    {
        $decoded = json_decode($content, true);

        return is_array($decoded)
            && (($decoded['metadata']['format'] ?? null) === self::FORMAT || isset($decoded['tables']));
    }

    private function buildJsonFromCsvZip(\ZipArchive $zip): string
    {
        $metadata = [];
        $tables = [];

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);
            if (! is_string($name) || str_ends_with($name, '/')) {
                continue;
            }

            $basename = basename($name);
            $lower = strtolower($basename);

            if ($lower === 'metadata.json') {
                $content = $zip->getFromIndex($index);
                $decoded = is_string($content) ? json_decode($content, true) : null;
                if (is_array($decoded)) {
                    $metadata = is_array($decoded['metadata'] ?? null) ? $decoded['metadata'] : $decoded;
                }

                continue;
            }

            if (! str_ends_with($lower, '.csv')) {
                continue;
            }

            $table = $this->resolveTableNameFromCsvFilename($basename);
            $content = $zip->getFromIndex($index);
            if (! is_string($content)) {
                continue;
            }

            $tables[$table] = $this->parseCsvRows($content);
        }

        if ($tables === []) {
            throw new InvalidArgumentException('L’archive ne contient aucune donnée de sauvegarde exploitable.');
        }

        if (($metadata['format'] ?? null) !== self::FORMAT) {
            $counts = array_map(static fn (array $rows): int => count($rows), $tables);
            $metadata = array_merge($this->buildMetadata(array_keys($tables), $counts), $metadata, [
                'format' => self::FORMAT,
            ]);
        }

        return json_encode(
            ['metadata' => $metadata, 'tables' => $tables],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR,
        );
    }

    private function resolveTableNameFromCsvFilename(string $filename): string
    {
        $name = preg_replace('/\.csv$/i', '', $filename) ?? $filename;

        return preg_replace('/_\d{4}-\d{2}-\d{2}_\d{6}$/', '', $name) ?? $name;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function parseCsvRows(string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            throw new InvalidArgumentException('Impossible de lire un fichier CSV de la sauvegarde.');
        }

        fwrite($stream, $content);
        rewind($stream);

        $header = fgetcsv($stream, 0, ';');
        if (! is_array($header) || $header === []) {
            fclose($stream);

            return [];
        }

        $header = array_map(static fn (mixed $value): string => is_string($value) ? trim($value) : '', $header);
        $rows = [];

        while (($data = fgetcsv($stream, 0, ';')) !== false) {
            if ($data === [null] || $data === []) {
                continue;
            }

            $row = [];
            foreach ($header as $index => $column) {
                if ($column === '') {
                    continue;
                }

                $value = $data[$index] ?? null;
                $row[$column] = $value === '' ? null : $value;
            }

            if ($row !== []) {
                $rows[] = $row;
            }
        }

        fclose($stream);

        return $rows;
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
