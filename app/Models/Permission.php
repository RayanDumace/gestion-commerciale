<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'display_name',
        'module',
        'action',
        'resource',
        'description',
        'is_system',
        'is_active',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_system' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Relation many-to-many avec les rôles
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_permissions')
            ->withPivot('granted')
            ->withTimestamps();
    }

    /**
     * Relation many-to-many avec les utilisateurs (permissions directes)
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_permissions')
            ->withPivot(['granted', 'assigned_by', 'assigned_at', 'expires_at'])
            ->withTimestamps();
    }

    /**
     * Scope pour les permissions actives
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope pour les permissions système
     */
    public function scopeSystem($query)
    {
        return $query->where('is_system', true);
    }

    /**
     * Scope pour filtrer par module
     */
    public function scopeByModule($query, string $module)
    {
        return $query->where('module', $module);
    }

    /**
     * Scope pour filtrer par action
     */
    public function scopeByAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope pour filtrer par ressource
     */
    public function scopeByResource($query, string $resource)
    {
        return $query->where('resource', $resource);
    }

    /**
     * Obtenir le nom formaté (Module > Ressource > Action)
     */
    public function getFormattedNameAttribute(): string
    {
        $parts = array_filter([
            ucfirst($this->module ?? ''),
            ucfirst($this->resource ?? ''),
            ucfirst($this->action ?? ''),
        ]);

        return implode(' > ', $parts);
    }

    /**
     * Obtenir tous les modules uniques
     */
    public static function getModules(): array
    {
        return static::distinct()
            ->pluck('module')
            ->filter()
            ->sort()
            ->values()
            ->toArray();
    }

    /**
     * Obtenir toutes les actions uniques
     */
    public static function getActions(): array
    {
        return static::distinct()
            ->pluck('action')
            ->filter()
            ->sort()
            ->values()
            ->toArray();
    }

    /**
     * Obtenir toutes les ressources uniques
     */
    public static function getResources(): array
    {
        return static::distinct()
            ->pluck('resource')
            ->filter()
            ->sort()
            ->values()
            ->toArray();
    }
}
