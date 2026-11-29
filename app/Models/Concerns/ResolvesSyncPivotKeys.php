<?php

namespace App\Models\Concerns;

use App\Models\SyncBelongsToMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Schema;

trait ResolvesSyncPivotKeys
{
    /**
     * Build a many-to-many relation that works with both the UUID authority
     * schema and legacy schemas where the integer pivot keys are still present.
     *
     * UUID pivots must treat related keys as strings, otherwise Laravel casts
     * UUIDs that resemble scientific notation to integers.
     *
     * @param  list<string>  $pivotColumns
     */
    protected function syncBelongsToMany(
        string $related,
        string $pivot,
        string $foreignUuid,
        string $relatedUuid,
        array $pivotColumns = []
    ): BelongsToMany {
        /** @var Model $relatedInstance */
        $relatedInstance = new $related;

        $useUuid = Schema::hasColumn($pivot, $foreignUuid)
            && Schema::hasColumn($pivot, $relatedUuid)
            && Schema::hasColumn($this->getTable(), 'uuid')
            && Schema::hasColumn($relatedInstance->getTable(), 'uuid');

        if ($useUuid) {
            $relation = new SyncBelongsToMany(
                $this->newRelatedInstance($related)->newQuery(),
                $this,
                $pivot,
                $foreignUuid,
                $relatedUuid,
                'uuid',
                'uuid'
            );
            $relation->getRelated()->setKeyType('string');
            $columns = $pivotColumns;
        } else {
            $relation = $this->belongsToMany(
                $related,
                $pivot,
                $this->legacyPivotKey($foreignUuid),
                $this->legacyPivotKey($relatedUuid),
                'id',
                'id'
            );
            $columns = array_map(
                fn (string $column): string => $this->legacyPivotColumn($column),
                $pivotColumns
            );
        }

        if ($columns !== []) {
            $relation->withPivot($columns);
        }

        return $relation;
    }

    /**
     * Return the pivot column that is actually usable for the given UUID key.
     */
    protected function pivotKeyFor(string $pivot, string $uuidKey): string
    {
        return Schema::hasColumn($pivot, $uuidKey) ? $uuidKey : $this->legacyPivotKey($uuidKey);
    }

    private function legacyPivotKey(string $uuidKey): string
    {
        return str_ends_with($uuidKey, '_uuid') ? substr($uuidKey, 0, -5).'_id' : $uuidKey.'_id';
    }

    private function legacyPivotColumn(string $column): string
    {
        return str_ends_with($column, '_uuid') ? substr($column, 0, -5) : $column;
    }
}
