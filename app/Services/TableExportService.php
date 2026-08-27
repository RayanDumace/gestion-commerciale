<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TableExportService
{
    /**
     * Formats disponibles pour l'export.
     *
     * @return array<int, array<string, string>>
     */
    public function listFormats(): array
    {
        return [
            [
                'value' => 'csv',
                'label' => 'CSV',
                'description' => 'Export simple compatible avec Excel et Google Sheets.',
            ],
            [
                'value' => 'json',
                'label' => 'JSON',
                'description' => 'Format structuré pour les intégrations et APIs.',
            ],
            [
                'value' => 'xml',
                'label' => 'XML',
                'description' => 'Format hiérarchique pour les systèmes ERP / legacy.',
            ],
            [
                'value' => 'sql',
                'label' => 'SQL',
                'description' => 'Inclut la structure et les insertions pour recréer la table.',
            ],
        ];
    }

    /**
     * Liste les tables disponibles en ignorant les tables système.
     *
     * @return array<int, string>
     */
    public function listTables(): array
    {
        try {
            $connection = DB::connection();
            
            // Tester la connexion avant d'essayer de lister les tables
            try {
                $connection->getPdo();
            } catch (\PDOException $pdoException) {
                throw new \RuntimeException(
                    'Impossible de se connecter à la base de données: ' . $pdoException->getMessage(),
                    0,
                    $pdoException
                );
            }
            
            $driver = $connection->getDriverName();

            $tables = match ($driver) {
                'sqlite' => collect(
                    $connection->select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"),
                )->pluck('name'),
                'pgsql' => collect(
                    $connection->select("SELECT tablename FROM pg_tables WHERE schemaname NOT IN ('pg_catalog', 'information_schema')"),
                )->pluck('tablename'),
                'sqlsrv', 'mssql' => collect(
                    $connection->select("SELECT name FROM sys.tables WHERE is_ms_shipped = 0"),
                )->pluck('name'),
                default => collect($connection->select('SHOW TABLES')),
            };

            $tableNames = $tables instanceof Collection ? $tables : collect($tables);

            // Gestion des différents formats de résultats selon le SGBD
            if (! in_array($driver, ['sqlite', 'pgsql', 'sqlsrv', 'mssql'], true)) {
                $tableNames = $tableNames->map(function (object $table) {
                    $properties = get_object_vars($table);
                    return reset($properties);
                })->filter();
            }

            return $tableNames
                ->reject(static fn (string $name): bool => Str::startsWith($name, [
                    'sqlite_',
                    'pg_',
                    'sys',
                    'sqlite',
                    'pg_toast',
                    'information_schema',
                ]))
                ->reject(static fn (string $name): bool => in_array($name, ['sqlite_sequence', 'sqlite_stat1'], true))
                ->values()
                ->sort()
                ->all();
        } catch (\PDOException $e) {
            // Erreur de connexion PDO spécifique
            throw new \RuntimeException(
                'Erreur de connexion à la base de données: ' . $e->getMessage(),
                0,
                $e
            );
        } catch (\Exception $e) {
            // Autres erreurs
            throw $e;
        }
    }

    /**
     * Déclenche l'export d'une table dans le format choisi.
     *
     * @return array{filename: string, content: string, mime: string}
     */
    public function export(string $table, string $format): array
    {
        return match ($format) {
            'csv' => $this->exportCsv($table),
            'json' => $this->exportJson($table),
            'xml' => $this->exportXml($table),
            'sql' => $this->exportSql($table),
            default => throw new \InvalidArgumentException("Format d'export non supporté : {$format}"),
        };
    }

    /**
     * @return array{filename: string, content: string, mime: string}
     */
    protected function exportCsv(string $table): array
    {
        $columns = Schema::getColumnListing($table);
        $rows = DB::table($table)->get();

        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, $columns);

        foreach ($rows as $row) {
            $line = [];

            foreach ($columns as $column) {
                $value = $row->{$column} ?? null;
                $line[] = $value === null ? '' : (string) $value;
            }

            fputcsv($handle, $line);
        }

        rewind($handle);
        $content = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $this->formatResponse($table, 'csv', $content, 'text/csv; charset=UTF-8');
    }

    /**
     * @return array{filename: string, content: string, mime: string}
     */
    protected function exportJson(string $table): array
    {
        $rows = DB::table($table)->get();
        $content = $rows->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return $this->formatResponse($table, 'json', $content, 'application/json; charset=UTF-8');
    }

    /**
     * @return array{filename: string, content: string, mime: string}
     */
    protected function exportXml(string $table): array
    {
        $columns = Schema::getColumnListing($table);
        $rows = DB::table($table)->get();

        $xml = new \SimpleXMLElement('<table></table>');
        $xml->addAttribute('name', $table);

        foreach ($rows as $row) {
            $rowElement = $xml->addChild('row');

            foreach ($columns as $column) {
                $nodeName = $this->sanitizeXmlNodeName($column);
                $value = $row->{$column};

                $rowElement->addChild(
                    $nodeName,
                    $value === null ? '' : htmlspecialchars((string) $value, ENT_XML1 | ENT_COMPAT, 'UTF-8'),
                );
            }
        }

        $content = $xml->asXML() ?: '';

        return $this->formatResponse($table, 'xml', $content, 'application/xml; charset=UTF-8');
    }

    /**
     * @return array{filename: string, content: string, mime: string}
     */
    protected function exportSql(string $table): array
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();

        $createStatement = $this->resolveCreateTableStatement($driver, $table);
        $columns = Schema::getColumnListing($table);
        $rows = DB::table($table)->get();

        $sql = collect()
            ->when($createStatement !== null, static function (Collection $statements) use ($createStatement) {
                $statements->push('-- Structure');
                $statements->push($createStatement . ';');
                $statements->push('');
            })
            ->push('-- Données')
            ->merge($rows->map(function (object $row) use ($table, $columns): string {
                $values = array_map(
                    fn (string $column): string => $this->quoteValue($row->{$column} ?? null),
                    $columns,
                );

                $identifier = $this->quoteIdentifier($table);
                $columnList = implode(', ', array_map(fn (string $column): string => $this->quoteIdentifier($column), $columns));

                return sprintf(
                    'INSERT INTO %s (%s) VALUES (%s);',
                    $identifier,
                    $columnList,
                    implode(', ', $values),
                );
            }))
            ->prepend('BEGIN TRANSACTION;')
            ->push('COMMIT;')
            ->implode(PHP_EOL);

        return $this->formatResponse($table, 'sql', $sql, 'application/sql; charset=UTF-8');
    }

    protected function quoteValue(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_numeric($value)) {
            return (string) $value;
        }

        $escaped = str_replace("'", "''", (string) $value);

        return "'" . $escaped . "'";
    }

    protected function sanitizeXmlNodeName(string $name): string
    {
        $sanitized = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $name) ?? $name;

        if (preg_match('/^[^A-Za-z_]/', $sanitized) === 1) {
            $sanitized = 'col_' . $sanitized;
        }

        return $sanitized;
    }

    /**
     * @return array{filename: string, content: string, mime: string}
     */
    protected function formatResponse(string $table, string $extension, string $content, string $mime): array
    {
        $timestamp = now()->format('Ymd_His');
        $safeTable = Str::slug($table, '_');

        return [
            'filename' => "{$safeTable}_{$timestamp}.{$extension}",
            'content' => $content,
            'mime' => $mime,
        ];
    }

    protected function resolveCreateTableStatement(string $driver, string $table): ?string
    {
        $connection = DB::connection();

        return match ($driver) {
            'sqlite' => $connection->selectOne(
                "SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?",
                [$table],
            )->sql ?? null,
            'mysql' => $this->extractMySqlCreateStatement($connection->selectOne(
                sprintf('SHOW CREATE TABLE %s', $this->quoteIdentifier($table, '`')),
            )),
            default => null,
        };
    }

    protected function extractMySqlCreateStatement(?object $result): ?string
    {
        if ($result === null) {
            return null;
        }

        $properties = get_object_vars($result);

        foreach ($properties as $key => $value) {
            if (str_contains(strtolower($key), 'create table')) {
                return is_string($value) ? $value : null;
            }
        }

        return null;
    }

    protected function quoteIdentifier(string $value, string $wrapper = '"'): string
    {
        $escape = $wrapper === '`' ? '``' : '""';

        return $wrapper . str_replace($wrapper, $escape, $value) . $wrapper;
    }
}

