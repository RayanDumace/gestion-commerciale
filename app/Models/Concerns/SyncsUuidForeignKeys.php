<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait SyncsUuidForeignKeys
{
    protected static array $uuidForeignKeyColumnCache = [];

    protected static function bootSyncsUuidForeignKeys(): void
    {
        static::saving(function ($model): void {
            $model->syncUuidForeignKeys();
            $model->dropMissingUuidForeignKeyAttributes();
        });
    }

    protected function syncUuidForeignKeys(): void
    {
        $table = $this->getTable();

        foreach ($this->uuidForeignKeyMap() as $idColumn => $config) {
            $uuidColumn = $config['uuid'];
            $refTable = $config['table'];

            $hasId = $this->hasCachedColumn($table, $idColumn);
            $hasUuid = $this->hasCachedColumn($table, $uuidColumn);
            if (! $hasId && ! $hasUuid) {
                continue;
            }

            // Lire la valeur brute : la colonne *_id a pu être supprimée mais
            // un contrôleur peut encore fournir l'identifiant dans le payload.
            $idValue = $this->attributes[$idColumn] ?? ($hasId ? $this->getAttribute($idColumn) : null);
            $uuidValue = $hasUuid ? ($this->attributes[$uuidColumn] ?? null) : null;

            if ($hasUuid && $uuidValue && Schema::hasTable($refTable)) {
                if ($hasId) {
                    $refId = DB::table($refTable)->where('uuid', $uuidValue)->value('id');
                    if ($refId) {
                        $this->setAttribute($idColumn, $refId);
                    }
                }
            } elseif ($hasUuid && ! $uuidValue && $idValue && Schema::hasTable($refTable) && Schema::hasColumn($refTable, 'uuid')) {
                $refUuid = DB::table($refTable)->where('id', $idValue)->value('uuid');
                if ($refUuid) {
                    $this->setAttribute($uuidColumn, $refUuid);
                }
            }
        }
    }

    protected function dropMissingUuidForeignKeyAttributes(): void
    {
        $table = $this->getTable();

        if (! $this->hasCachedColumn($table, 'uuid')) {
            unset($this->attributes['uuid']);
        }

        foreach ($this->uuidForeignKeyMap() as $idColumn => $config) {
            $uuidColumn = $config['uuid'];
            foreach ([$idColumn, $uuidColumn] as $col) {
                if (array_key_exists($col, $this->getAttributes()) && ! $this->hasCachedColumn($table, $col)) {
                    unset($this->attributes[$col]);
                }
            }
        }
    }

    public function getAttribute($key)
    {
        $value = parent::getAttribute($key);
        if ($value !== null || ! is_string($key)) {
            return $value;
        }

        $map = $this->uuidForeignKeyMap();
        if (isset($map[$key])) {
            $uuidColumn = $map[$key]['uuid'];
            $refTable = $map[$key]['table'];
            $uuidValue = $this->attributes[$uuidColumn] ?? parent::getAttribute($uuidColumn);
            if ($uuidValue && Schema::hasTable($refTable)) {
                return DB::table($refTable)->where('uuid', $uuidValue)->value('id');
            }
        }

        // reverse: if requesting *_uuid and it's missing, resolve from *_id if present
        foreach ($map as $idColumn => $config) {
            if ($config['uuid'] === $key) {
                $idValue = $this->attributes[$idColumn] ?? null;
                if ($idValue && Schema::hasTable($config['table']) && Schema::hasColumn($config['table'], 'uuid')) {
                    return DB::table($config['table'])->where('id', $idValue)->value('uuid');
                }
            }
        }

        return $value;
    }

    public static function flushUuidForeignKeyColumnCache(): void
    {
        static::$uuidForeignKeyColumnCache = [];
    }

    protected function hasCachedColumn(string $table, string $column): bool
    {
        $connection = DB::connection();
        $key = $connection->getName().':'.spl_object_id($connection).':'.$table.':'.$column;
        if (array_key_exists($key, static::$uuidForeignKeyColumnCache)) {
            return static::$uuidForeignKeyColumnCache[$key];
        }

        return static::$uuidForeignKeyColumnCache[$key] = Schema::hasColumn($table, $column);
    }

    /**
     * @return array<string, array{uuid: string, table: string}>
     */
    abstract protected function uuidForeignKeyMap(): array;
}
