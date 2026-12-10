<?php

namespace App\Services;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ImportCatalogService
{
    private ConnectionInterface $connection;

    public function __construct()
    {
        $this->connection = DB::connection();
    }

    /**
     * Retourne la liste des tables importables avec leurs métadonnées.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getImportableTables(): array
    {
        try {
            $tables = $this->listDatabaseTables()
                ->reject(fn (string $table) => $this->isSystemTable($table))
                ->map(function (string $table) {
                    try {
                        return $this->tableMetadata($table);
                    } catch (\Exception $e) {
                        // Logger l'erreur mais continuer avec les autres tables
                        Log::warning(
                            "Impossible de récupérer les métadonnées de la table {$table}: ".$e->getMessage()
                        );

                        return null;
                    }
                })
                ->filter()
                ->values();

            return $tables->all();
        } catch (\Exception $e) {
            Log::error(
                'Erreur lors de la récupération de la liste des tables: '.$e->getMessage(),
                ['trace' => $e->getTraceAsString()]
            );
            throw $e;
        }
    }

    /**
     * Vérifie si la table est autorisée à l'import.
     */
    public function isImportable(string $table): bool
    {
        return $this->listDatabaseTables()
            ->reject(fn (string $name) => $this->isSystemTable($name))
            ->contains($table);
    }

    /**
     * Retourne les métadonnées d'une table.
     *
     * @return array<string, mixed>
     */
    public function tableMetadata(string $table): array
    {
        try {
            $columns = $this->listTableColumns($table);
            $primaryKey = $columns->firstWhere('primary', true);

            return [
                'table' => $table,
                'label' => Str::headline(str_replace('_', ' ', Str::singular($table))),
                'columns' => $columns->map(fn (array $column) => $column)->all(),
                'primary_key' => $primaryKey['name'] ?? null,
            ];
        } catch (\Exception $e) {
            Log::error(
                "Erreur lors de la récupération des métadonnées de la table {$table}: ".$e->getMessage(),
                ['trace' => $e->getTraceAsString()]
            );
            throw $e;
        }
    }

    private function listDatabaseTables(): Collection
    {
        try {
            $driver = $this->connection->getDriverName();

            return match ($driver) {
                'mysql', 'mariadb' => collect(
                    $this->connection->select('SHOW TABLES')
                )->map(function ($row) {
                    if (is_object($row)) {
                        $row = (array) $row;
                    }
                    // La clé peut varier selon le nom de la base de données
                    // On prend la première valeur du tableau
                    $value = reset($row);

                    return is_string($value) ? $value : null;
                })->filter()->values(),
                'pgsql' => collect(
                    $this->connection
                        ->select("SELECT tablename FROM pg_tables WHERE schemaname = 'public'")
                )->pluck('tablename'),
                'sqlite' => collect(
                    $this->connection
                        ->select("SELECT name FROM sqlite_master WHERE type = 'table'")
                )->pluck('name')
                    ->reject(fn (string $name) => Str::startsWith($name, 'sqlite_')),
                'sqlsrv' => collect(
                    $this->connection
                        ->select('SELECT name FROM sys.tables')
                )->pluck('name'),
                default => collect(),
            };
        } catch (\Exception $e) {
            Log::error(
                'Erreur lors de la récupération de la liste des tables de la base de données: '.$e->getMessage(),
                ['driver' => $driver ?? 'unknown', 'trace' => $e->getTraceAsString()]
            );

            return collect();
        }
    }

    private function listTableColumns(string $table): Collection
    {
        $driver = $this->connection->getDriverName();

        return match ($driver) {
            'mysql', 'mariadb' => collect(
                $this->connection->select(sprintf('SHOW FULL COLUMNS FROM `%s`', $table))
            )->map(function ($column) {
                $column = (array) $column;

                return [
                    'name' => $column['Field'],
                    'type' => $column['Type'],
                    'nullable' => $column['Null'] === 'YES',
                    'default' => $column['Default'],
                    'comment' => $column['Comment'] ?? null,
                    'primary' => $column['Key'] === 'PRI',
                    'auto_increment' => Str::contains(Str::lower($column['Extra']), 'auto_increment'),
                ];
            }),
            'pgsql' => collect(
                $this->connection->select(
                    <<<'SQL'
                    SELECT
                        column_name,
                        data_type,
                        is_nullable,
                        column_default
                    FROM information_schema.columns
                    WHERE table_schema = current_schema()
                      AND table_name = ?
                    ORDER BY ordinal_position
                    SQL,
                    [$table]
                )
            )->map(function ($column) use ($table) {
                $column = (array) $column;

                return [
                    'name' => $column['column_name'],
                    'type' => $column['data_type'],
                    'nullable' => $column['is_nullable'] === 'YES',
                    'default' => $column['column_default'],
                    'comment' => null,
                    'primary' => $this->isPrimaryKey($table, $column['column_name']),
                    'auto_increment' => Str::contains(($column['column_default'] ?? ''), 'nextval'),
                ];
            }),
            'sqlite' => collect(
                $this->connection->select("PRAGMA table_info('{$table}')")
            )->map(function ($column) {
                $column = (array) $column;

                return [
                    'name' => $column['name'],
                    'type' => $column['type'],
                    'nullable' => $column['notnull'] === 0,
                    'default' => $column['dflt_value'] ?? null,
                    'comment' => null,
                    'primary' => (bool) $column['pk'],
                    'auto_increment' => false,
                ];
            }),
            'sqlsrv' => collect(
                $this->connection->select(
                    <<<'SQL'
                    SELECT
                        c.name as column_name,
                        t.Name as data_type,
                        c.is_nullable,
                        c.column_id,
                        dc.definition as column_default
                    FROM sys.columns c
                    INNER JOIN sys.types t ON c.user_type_id = t.user_type_id
                    LEFT JOIN sys.default_constraints dc
                        ON c.default_object_id = dc.object_id
                    WHERE c.object_id = OBJECT_ID(?)
                    SQL,
                    [$table]
                )
            )->map(function ($column) {
                $column = (array) $column;

                return [
                    'name' => $column['column_name'],
                    'type' => $column['data_type'],
                    'nullable' => (bool) $column['is_nullable'],
                    'default' => $column['column_default'] ?? null,
                    'comment' => null,
                    'primary' => false,
                    'auto_increment' => false,
                ];
            }),
            default => collect(),
        };
    }

    private function isPrimaryKey(string $table, string $column): bool
    {
        $result = $this->connection->select(
            <<<'SQL'
            SELECT
                kcu.column_name
            FROM information_schema.table_constraints tc
            JOIN information_schema.key_column_usage kcu
                ON tc.constraint_name = kcu.constraint_name
               AND tc.table_schema = kcu.table_schema
            WHERE tc.constraint_type = 'PRIMARY KEY'
              AND tc.table_schema = current_schema()
              AND tc.table_name = ?
              AND kcu.column_name = ?
            SQL,
            [$table, $column]
        );

        return ! empty($result);
    }

    private function isSystemTable(string $table): bool
    {
        $systemTables = Config::get('import.system_tables', []);

        return in_array($table, $systemTables, true);
    }
}
