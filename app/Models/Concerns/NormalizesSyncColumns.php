<?php

namespace App\Models\Concerns;

use App\Services\UuidForeignKeyResolver;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Schema;

/**
 * Lets one codebase query both the UUID-authoritative schema and legacy SQLite
 * databases where only the integer foreign keys exist.
 */
trait NormalizesSyncColumns
{
    protected static function bootNormalizesSyncColumns(): void
    {
        static::addGlobalScope('sync_columns', static function (EloquentBuilder $builder): void {
            self::normalizeSyncQuery($builder->getQuery(), $builder->getModel()->getTable());
        });
    }

    private static function normalizeSyncQuery(QueryBuilder $query, string $fallbackTable): void
    {
        $table = is_string($query->from) && Schema::hasTable($query->from) ? $query->from : $fallbackTable;

        foreach ($query->wheres as &$where) {
            if (isset($where['column']) && is_string($where['column'])) {
                $where['column'] = self::normalizeSyncColumn($where['column'], $table);
            }

            if (($where['type'] ?? null) === 'Column' && isset($where['second']) && is_string($where['second'])) {
                $where['second'] = self::normalizeSyncColumn($where['second'], $table);
            }

            $nested = $where['query'] ?? null;
            if ($nested instanceof EloquentBuilder) {
                self::normalizeSyncQuery($nested->getQuery(), $nested->getModel()->getTable());
            } elseif ($nested instanceof QueryBuilder) {
                self::normalizeSyncQuery($nested, $table);
            }
        }
        unset($where);

        foreach ($query->columns ?? [] as &$column) {
            if (is_string($column)) {
                $column = self::normalizeSyncSelect($column, $table);
            }
        }
        unset($column);

        foreach ($query->orders ?? [] as &$order) {
            if (is_array($order) && isset($order['column']) && is_string($order['column'])) {
                $order['column'] = self::normalizeSyncColumn($order['column'], $table);
            }
        }
        unset($order);

        foreach ($query->groups ?? [] as &$group) {
            $group = self::normalizeSyncColumn((string) $group, $table);
        }
        unset($group);

        foreach ($query->joins ?? [] as $join) {
            $joinTable = is_string($join->table) ? ($join->table === $table ? $table : $join->table) : $table;

            foreach ($join->wheres ?? [] as &$where) {
                if (isset($where['column']) && is_string($where['column'])) {
                    $where['column'] = self::normalizeSyncColumn($where['column'], $joinTable);
                }
                if (($where['type'] ?? null) === 'Column' && isset($where['second']) && is_string($where['second'])) {
                    $where['second'] = self::normalizeSyncColumn($where['second'], $joinTable);
                }
            }
            unset($where);
        }
    }

    private static function normalizeSyncSelect(string $column, string $table): string
    {
        if (preg_match('/^(.+?)\s+as\s+(.+)$/i', $column, $matches) === 1) {
            return self::normalizeSyncColumn($matches[1], $table).' as '.$matches[2];
        }

        return self::normalizeSyncColumn($column, $table);
    }

    private static function normalizeSyncColumn(string $column, string $table): string
    {
        if ($column === '' || $column === '*') {
            return $column;
        }

        if (str_contains($column, '.')) {
            [$prefix, $name] = explode('.', $column, 2);
            $target = Schema::hasTable($prefix) ? $prefix : $table;

            return $prefix.'.'.UuidForeignKeyResolver::columnFor($target, $name);
        }

        return UuidForeignKeyResolver::columnFor($table, $column);
    }
}
