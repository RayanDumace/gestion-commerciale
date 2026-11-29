<?php

namespace App\Models;

use App\Services\UuidForeignKeyResolver;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Schema;

/**
 * BelongsToMany variant that keeps the legacy integer pivot columns in sync
 * while UUID columns are the authoritative keys.
 */
class SyncBelongsToMany extends BelongsToMany
{
    /**
     * @param  mixed  $id
     * @param  bool  $timed
     * @return array<string, mixed>
     */
    protected function baseAttachRecord($id, $timed)
    {
        $record = parent::baseAttachRecord($id, $timed);

        $pairs = [
            [$this->foreignPivotKey, $this->parent->getTable(), $this->parent->{$this->parentKey}],
            [$this->relatedPivotKey, $this->related->getTable(), $id],
        ];

        foreach ($pairs as [$uuidColumn, $table, $uuid]) {
            if (! is_string($uuidColumn) || ! str_ends_with($uuidColumn, '_uuid')) {
                continue;
            }

            $legacyColumn = substr($uuidColumn, 0, -5).'_id';

            if (! Schema::hasColumn($this->table, $legacyColumn) || array_key_exists($legacyColumn, $record)) {
                continue;
            }

            if (! Schema::hasColumn($table, 'id')) {
                continue;
            }

            $legacyValue = UuidForeignKeyResolver::idForUuid($table, $uuid);

            if ($legacyValue !== null) {
                $record[$legacyColumn] = $legacyValue;
            }
        }

        return $record;
    }
}
