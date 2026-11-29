<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

trait ResolvesSyncRelationKeys
{
    /**
     * Build a belongsTo relation that uses UUIDs when both schemas expose them
     * and falls back to the legacy integer key otherwise.
     */
    protected function syncBelongsTo(
        string $related,
        string $uuidKey,
        string $legacyKey,
        string $ownerUuidKey = 'uuid',
        string $legacyOwnerKey = 'id'
    ): BelongsTo {
        /** @var Model $relatedInstance */
        $relatedInstance = new $related;

        if (Schema::hasTable($this->getTable())
            && Schema::hasColumn($this->getTable(), $uuidKey)
            && Schema::hasTable($relatedInstance->getTable())
            && Schema::hasColumn($relatedInstance->getTable(), $ownerUuidKey)) {
            return $this->belongsTo($related, $uuidKey, $ownerUuidKey);
        }

        return $this->belongsTo($related, $legacyKey, $legacyOwnerKey);
    }

    /**
     * Build a hasMany relation that uses UUIDs when both schemas expose them
     * and falls back to the legacy integer key otherwise.
     */
    protected function syncHasMany(
        string $related,
        string $uuidKey,
        string $legacyKey,
        string $ownerUuidKey = 'uuid',
        string $legacyOwnerKey = 'id'
    ): HasMany {
        /** @var Model $relatedInstance */
        $relatedInstance = new $related;

        if (Schema::hasTable($relatedInstance->getTable())
            && Schema::hasColumn($relatedInstance->getTable(), $uuidKey)
            && Schema::hasTable($this->getTable())
            && Schema::hasColumn($this->getTable(), $ownerUuidKey)) {
            return $this->hasMany($related, $uuidKey, $ownerUuidKey);
        }

        return $this->hasMany($related, $legacyKey, $legacyOwnerKey);
    }
}
