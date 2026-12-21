<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UuidForeignKeyResolver
{
    /**
     * @param  array<string, string>  $map  key => table
     */
    public static function resolve(array $data, array $map): array
    {
        foreach ($map as $key => $table) {
            $idKey = $key.'_id';
            $uuidKey = $key.'_uuid';

            $id = $data[$idKey] ?? null;
            $uuid = $data[$uuidKey] ?? null;

            if ($uuid && ! $id) {
                $data[$idKey] = DB::table($table)->where('uuid', $uuid)->value('id');
            } elseif ($id && ! $uuid) {
                $data[$uuidKey] = DB::table($table)->where('id', $id)->value('uuid');
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function resolveRow(array $row, array $map): array
    {
        return self::resolve($row, $map);
    }

    public static function value(mixed $request, string $key, string $table): mixed
    {
        $id = $request->input($key.'_id');
        $uuid = $request->input($key.'_uuid');

        if ($id && ! $uuid) {
            return self::keyValue($table, $id);
        }

        if (! $id && $uuid) {
            return self::isUuid($uuid) ? self::idForUuid($table, $uuid) : $uuid;
        }

        return $id;
    }

    /**
     * Return the column that actually exists for a UUID foreign key.
     * Legacy SQLite schemas keep the integer key; migrated schemas keep the UUID key.
     */
    public static function columnFor(string $table, string $column): string
    {
        if (self::hasColumn($table, $column)) {
            return $column;
        }

        if ($column === 'uuid') {
            return 'id';
        }

        if (str_ends_with($column, '_id')) {
            $uuidColumn = substr($column, 0, -3).'_uuid';

            if (self::hasColumn($table, $uuidColumn)) {
                return $uuidColumn;
            }
        }

        if (str_ends_with($column, '_uuid')) {
            $idColumn = substr($column, 0, -5).'_id';

            if (self::hasColumn($table, $idColumn)) {
                return $idColumn;
            }
        }

        return $column;
    }

    /**
     * Return the identity column used by the current schema (uuid when present, id otherwise).
     */
    public static function keyColumn(string $table): string
    {
        return self::hasColumn($table, 'uuid') ? 'uuid' : 'id';
    }

    /**
     * Return the value expected by the current schema for a local identifier.
     */
    public static function keyValue(?string $table, mixed $id): mixed
    {
        if (! $table || $id === null || $id === '') {
            return $id;
        }

        if (! self::hasColumn($table, 'uuid')) {
            return $id;
        }

        return self::uuidForId($table, $id) ?? $id;
    }

    /**
     * @param  iterable<mixed>  $values
     * @return array<int, mixed>
     */
    public static function keyValues(?string $table, mixed $values): array
    {
        if ($table && self::hasColumn($table, 'uuid')) {
            return self::uuidsForIds($table, $values);
        }

        return self::ids($table, $values);
    }

    public static function tableForModelType(string $type): ?string
    {
        $aliases = [
            'avoir' => 'avoirs',
            'commande' => 'bons_commande',
            'facture' => 'factures',
            'facture_vente_direct' => 'facture_vente_directs',
            'livraison' => 'livraisons',
        ];

        $alias = strtolower(str_replace(['-', ' '], '_', $type));

        if (isset($aliases[$alias]) && self::hasTable($aliases[$alias])) {
            return $aliases[$alias];
        }

        if (! class_exists($type) || ! is_subclass_of($type, Model::class)) {
            return null;
        }

        $table = (new $type)->getTable();

        return self::hasTable($table) ? $table : null;
    }

    public static function hasTable(string $table): bool
    {
        return Schema::hasTable($table);
    }

    public static function hasColumn(string $table, string $column): bool
    {
        return Schema::hasColumn($table, $column);
    }

    /**
     * @param  list<string>  $columns
     * @return list<string>
     */
    public static function existingColumns(string $table, array $columns): array
    {
        return array_values(array_filter(
            $columns,
            fn (string $column): bool => self::hasColumn($table, $column),
        ));
    }

    /**
     * @param  list<string>  $columns
     * @return list<string>
     */
    public static function selectColumns(string $table, array $columns): array
    {
        $existing = self::existingColumns($table, $columns);

        return $existing === [] ? ['*'] : $existing;
    }

    /**
     * @param  list<string>  $with
     */
    public static function findModel(string $modelClass, mixed $identifier, array $with = []): ?Model
    {
        if ($identifier === null || $identifier === ''
            || ! class_exists($modelClass) || ! is_subclass_of($modelClass, Model::class)) {
            return null;
        }

        /** @var Model $model */
        $model = new $modelClass;
        $query = $model->withoutGlobalScopes();

        if ($with !== []) {
            $query->with($with);
        }

        if (self::isUuid($identifier)) {
            if (self::hasColumn($model->getTable(), 'uuid')) {
                return $query->where('uuid', $identifier)->first();
            }

            return $query->whereKey($identifier)->first();
        }

        return $query->whereKey($identifier)->first();
    }

    public static function routeIdentifier(?Model $model): mixed
    {
        if (! $model) {
            return null;
        }

        $uuid = $model->getAttribute('uuid');

        return $uuid ?: $model->getKey();
    }

    public static function isUuid(mixed $value): bool
    {
        return is_string($value)
            && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value) === 1;
    }

    /**
     * Normalize a mixed list of primary keys and UUIDs to primary keys.
     *
     * @param  iterable<mixed>  $values
     * @return array<int, mixed>
     */
    public static function ids(?string $table, mixed $values): array
    {
        if ($values === null) {
            return [];
        }

        if ($values instanceof \Illuminate\Support\Collection) {
            $values = $values->all();
        } elseif (! is_iterable($values)) {
            $values = [$values];
        }

        $ids = [];
        foreach ($values as $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $id = self::isUuid($value) ? self::idForUuid($table, $value) : $value;
            if ($id !== null && ! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * Keep only attributes whose column exists on the pivot table. SQLite keeps
     * both integer and UUID keys, while the migrated MySQL schema keeps only UUIDs.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public static function pivotAttributes(string $table, array $attributes): array
    {
        return array_filter(
            $attributes,
            fn (mixed $value, string $column): bool => Schema::hasColumn($table, $column) && $value !== null,
            ARRAY_FILTER_USE_BOTH
        );
    }

    /**
     * Return the pivot key value expected by the current schema (UUID when
     * available, legacy integer ID otherwise).
     */
    public static function pivotValue(string $pivotTable, string $uuidKey, string $refTable, mixed $id): mixed
    {
        if (! Schema::hasColumn($pivotTable, $uuidKey) || ! Schema::hasColumn($refTable, 'uuid')) {
            return $id;
        }

        return self::uuidForId($refTable, $id) ?? $id;
    }

    public static function uuidForId(?string $table, mixed $id): mixed
    {
        if (! $table || ! $id) {
            return null;
        }
        if (is_string($id) && preg_match('/^[0-9a-f-]{36}$/i', $id)) {
            return $id;
        }
        if (! self::hasColumn($table, 'uuid')) {
            return $id;
        }

        return DB::table($table)->where('id', $id)->value('uuid');
    }

    public static function idForUuid(?string $table, mixed $uuid): mixed
    {
        if (! $table || ! $uuid) {
            return null;
        }
        if (is_numeric($uuid)) {
            return $uuid;
        }
        if (! self::hasColumn($table, 'uuid')) {
            return $uuid;
        }

        return DB::table($table)->where('uuid', $uuid)->value('id');
    }

    /**
     * Convert a list of integer identifiers (or UUIDs) to UUIDs for querying
     * tables whose integer foreign key columns have been physically dropped.
     *
     * @param  iterable<mixed>  $values
     * @return array<int, mixed>
     */
    public static function uuidsForIds(?string $table, mixed $values): array
    {
        if (! $table || $values === null) {
            return [];
        }

        if (! self::hasColumn($table, 'uuid')) {
            return self::ids($table, $values);
        }

        if ($values instanceof EloquentBuilder || $values instanceof QueryBuilder) {
            $query = $values instanceof EloquentBuilder ? $values->getQuery() : $values;
            $columns = $query->columns;
            $column = is_array($columns) && count($columns) === 1 ? $columns[0] : 'id';
            $values = $values->pluck($column);
        }

        if ($values instanceof \Illuminate\Support\Collection) {
            $values = $values->all();
        }

        if (! is_iterable($values)) {
            $values = [$values];
        }

        $result = [];
        foreach ($values as $value) {
            $uuid = self::uuidForId($table, $value);
            if ($uuid !== null) {
                $result[] = $uuid;
            }
        }

        return $result;
    }
}
