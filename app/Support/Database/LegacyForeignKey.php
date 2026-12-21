<?php

namespace App\Support\Database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Compatibilité des clés étrangères avec les tables héritées.
 *
 * Certaines bases MySQL de production conservent des tables créées avec des
 * identifiants `int(11)` (signés ou non) ou en moteur MyISAM, alors que les
 * migrations récentes utilisent `$table->id()` (bigint unsigned InnoDB).
 * Créer une clé étrangère vers ces tables échoue alors avec l'erreur MySQL 150
 * (« Foreign key constraint is incorrectly formed »).
 *
 * Cette classe aligne le type des colonnes sur celui de la table référencée et
 * ajoute les clés étrangères manquantes sans faire échouer la migration.
 */
class LegacyForeignKey
{
    /**
     * @var array<string, array{data_type: string, unsigned: bool, length: int|null}>
     */
    private static array $referencedIdSpecs = [];

    public static function flushCache(): void
    {
        self::$referencedIdSpecs = [];
    }

    /**
     * Normalise un type de colonne MySQL en type Blueprint utilisable.
     *
     * @return array{data_type: string, unsigned: bool, length: int|null}
     */
    public static function resolveType(string $dataType, string $columnType, ?int $length = null): array
    {
        $dataType = strtolower(trim($dataType));
        $columnType = strtolower(trim($columnType));

        $normalized = match ($dataType) {
            'integer', 'int' => 'int',
            'bigint', 'mediumint', 'smallint', 'tinyint', 'char', 'varchar' => $dataType,
            default => 'bigint',
        };

        $resolvedLength = null;

        if ($normalized === 'char' || $normalized === 'varchar') {
            $resolvedLength = $length;

            if ($resolvedLength === null && preg_match('/\((\d+)\)/', $columnType, $matches)) {
                $resolvedLength = (int) $matches[1];
            }

            $resolvedLength = $resolvedLength ?: ($normalized === 'char' ? 36 : 255);
        }

        return [
            'data_type' => $normalized,
            'unsigned' => str_contains($columnType, 'unsigned')
                && in_array($normalized, ['tinyint', 'smallint', 'mediumint', 'int', 'bigint'], true),
            'length' => $resolvedLength,
        ];
    }

    /**
     * Ajoute au Blueprint une colonne du même type que l'`id` référencé.
     */
    public static function idColumn(
        Blueprint $table,
        string $column,
        string $referencedTable,
        bool $nullable = false
    ): ColumnDefinition {
        $definition = self::defineColumn($table, $column, self::referencedIdSpec($referencedTable));

        if ($nullable) {
            $definition->nullable();
        }

        return $definition;
    }

    /**
     * Convertit une table héritée en InnoDB lorsque c'est nécessaire pour
     * pouvoir créer une clé étrangère vers elle.
     */
    public static function ensureInnoDb(string $table): void
    {
        if (DB::getDriverName() !== 'mysql' || ! Schema::hasTable($table)) {
            return;
        }

        try {
            $engine = DB::selectOne(
                'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                [$table]
            );

            if ($engine && $engine->ENGINE && strtoupper((string) $engine->ENGINE) !== 'INNODB') {
                DB::statement('ALTER TABLE `'.str_replace('`', '``', $table).'` ENGINE=InnoDB');
            }
        } catch (\Throwable) {
            // Si la conversion échoue, la réparation des clés étrangères
            // tentera son ajout sans bloquer la migration.
        }
    }

    /**
     * Ajoute une clé étrangère si elle n'existe pas encore.
     *
     * Sur une table créée par une tentative précédente interrompue, la colonne
     * est d'abord réalignée sur le type de la table référencée.
     */
    public static function addIfMissing(
        string $table,
        string $column,
        string $referencedTable,
        string $onDelete = 'restrict',
        string $references = 'id'
    ): void {
        if (
            ! Schema::hasTable($table)
            || ! Schema::hasTable($referencedTable)
            || ! Schema::hasColumn($table, $column)
            || ! Schema::hasColumn($referencedTable, $references)
            || self::hasForeignKey($table, $column)
        ) {
            return;
        }

        self::ensureInnoDb($referencedTable);

        try {
            self::addForeignKey($table, $column, $referencedTable, $references, $onDelete);
        } catch (\Throwable) {
            if (! self::alignColumnWithReference($table, $column, $referencedTable, $references)) {
                return;
            }

            try {
                self::addForeignKey($table, $column, $referencedTable, $references, $onDelete);
            } catch (\Throwable) {
                // Dernier recours : ne pas faire échouer la migration sur un
                // schéma hérité dont la clé étrangère reste incompatible.
            }
        }
    }

    private static function addForeignKey(
        string $table,
        string $column,
        string $referencedTable,
        string $references,
        string $onDelete
    ): void {
        Schema::table($table, function (Blueprint $blueprint) use ($column, $referencedTable, $references, $onDelete): void {
            $blueprint->foreign($column)
                ->references($references)
                ->on($referencedTable)
                ->onDelete($onDelete);
        });
    }

    private static function hasForeignKey(string $table, string $column): bool
    {
        try {
            foreach (Schema::getForeignKeys($table) as $foreignKey) {
                if (($foreignKey['columns'] ?? []) === [$column]) {
                    return true;
                }
            }
        } catch (\Throwable) {
            // On tentera simplement l'ajout.
        }

        return false;
    }

    private static function alignColumnWithReference(
        string $table,
        string $column,
        string $referencedTable,
        string $references
    ): bool {
        if (DB::getDriverName() !== 'mysql') {
            return false;
        }

        try {
            $reference = DB::selectOne(
                'SELECT COLUMN_TYPE, COLLATION_NAME FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                [$referencedTable, $references]
            );

            $target = DB::selectOne(
                'SELECT IS_NULLABLE, COLUMN_DEFAULT FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                [$table, $column]
            );

            if (! $reference || ! $target) {
                return false;
            }

            $tableSql = '`'.str_replace('`', '``', $table).'`';
            $columnSql = '`'.str_replace('`', '``', $column).'`';

            $sql = "ALTER TABLE {$tableSql} MODIFY COLUMN {$columnSql} {$reference->COLUMN_TYPE}";

            if (! empty($reference->COLLATION_NAME)) {
                $sql .= " COLLATE {$reference->COLLATION_NAME}";
            }

            $sql .= $target->IS_NULLABLE === 'YES' ? ' NULL' : ' NOT NULL';

            if ($target->COLUMN_DEFAULT !== null) {
                $sql .= ' DEFAULT '.DB::getPdo()->quote((string) $target->COLUMN_DEFAULT);
            }

            DB::statement($sql);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return array{data_type: string, unsigned: bool, length: int|null}
     */
    private static function referencedIdSpec(string $table): array
    {
        if (array_key_exists($table, self::$referencedIdSpecs)) {
            return self::$referencedIdSpecs[$table];
        }

        $fallback = self::resolveType('bigint', 'bigint unsigned');

        if (! Schema::hasTable($table)) {
            return self::$referencedIdSpecs[$table] = $fallback;
        }

        try {
            if (DB::getDriverName() === 'mysql') {
                $row = DB::selectOne(
                    'SELECT DATA_TYPE, COLUMN_TYPE, CHARACTER_MAXIMUM_LENGTH
                     FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                    [$table, 'id']
                );

                if (! $row) {
                    return self::$referencedIdSpecs[$table] = $fallback;
                }

                return self::$referencedIdSpecs[$table] = self::resolveType(
                    (string) $row->DATA_TYPE,
                    (string) $row->COLUMN_TYPE,
                    $row->CHARACTER_MAXIMUM_LENGTH !== null ? (int) $row->CHARACTER_MAXIMUM_LENGTH : null
                );
            }

            foreach (Schema::getColumns($table) as $column) {
                if (($column['name'] ?? null) === 'id') {
                    $type = strtolower((string) ($column['type_name'] ?? $column['type'] ?? 'bigint'));

                    return self::$referencedIdSpecs[$table] = self::resolveType(
                        $type,
                        (string) ($column['type'] ?? $type)
                    );
                }
            }
        } catch (\Throwable) {
            // Repli sur bigint unsigned.
        }

        return self::$referencedIdSpecs[$table] = $fallback;
    }

    /**
     * @param  array{data_type: string, unsigned: bool, length: int|null}  $spec
     */
    private static function defineColumn(Blueprint $table, string $column, array $spec): ColumnDefinition
    {
        return match ($spec['data_type']) {
            'tinyint' => $spec['unsigned'] ? $table->unsignedTinyInteger($column) : $table->tinyInteger($column),
            'smallint' => $spec['unsigned'] ? $table->unsignedSmallInteger($column) : $table->smallInteger($column),
            'mediumint' => $spec['unsigned'] ? $table->unsignedMediumInteger($column) : $table->mediumInteger($column),
            'int' => $spec['unsigned'] ? $table->unsignedInteger($column) : $table->integer($column),
            'char' => $table->char($column, $spec['length'] ?? 36),
            'varchar' => $table->string($column, $spec['length'] ?? 255),
            default => $spec['unsigned'] ? $table->unsignedBigInteger($column) : $table->bigInteger($column),
        };
    }
}
