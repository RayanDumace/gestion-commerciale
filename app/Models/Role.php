<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\ResolvesSyncPivotKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory, HasSyncUuid, ResolvesSyncPivotKeys, SyncsUuidForeignKeys;

    protected $fillable = [
        'name',
        'display_name',
        'description',
        'parent_id',
        'level',
        'is_system',
        'is_active',
        'metadata',

        'parent_uuid', ];

    protected $casts = [
        'metadata' => 'array',
        'is_system' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Relation vers le rôle parent (hiérarchie)
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'parent_uuid', 'uuid');
    }

    /**
     * Relation vers les rôles enfants
     */
    public function children(): HasMany
    {
        return $this->hasMany(Role::class, 'parent_uuid', 'uuid');
    }

    /**
     * Relation many-to-many avec les permissions
     */
    public function permissions(): BelongsToMany
    {
        return $this->syncBelongsToMany(
            Permission::class,
            'role_permissions',
            'role_uuid',
            'permission_uuid',
            ['granted']
        )->withTimestamps();
    }

    /**
     * Relation many-to-many avec les utilisateurs
     */
    public function users(): BelongsToMany
    {
        return $this->syncBelongsToMany(
            User::class,
            'user_roles',
            'role_uuid',
            'user_uuid',
            ['assigned_by_uuid', 'assigned_at', 'expires_at', 'is_active', 'metadata']
        )->withTimestamps();
    }

    /**
     * Obtenir toutes les permissions accordées au rôle
     */
    public function grantedPermissions(): BelongsToMany
    {
        return $this->syncBelongsToMany(
            Permission::class,
            'role_permissions',
            'role_uuid',
            'permission_uuid'
        )->wherePivot('granted', true)->withTimestamps();
    }

    /**
     * Obtenir toutes les permissions refusées au rôle
     */
    public function deniedPermissions(): BelongsToMany
    {
        return $this->syncBelongsToMany(
            Permission::class,
            'role_permissions',
            'role_uuid',
            'permission_uuid'
        )->wherePivot('granted', false)->withTimestamps();
    }

    /**
     * Vérifier si le rôle a une permission spécifique
     */
    public function hasPermission(string $permissionName): bool
    {
        return $this->grantedPermissions()
            ->where('name', $permissionName)
            ->exists();
    }

    /**
     * Obtenir tous les rôles enfants (récursif)
     */
    public function getAllChildren(): \Illuminate\Support\Collection
    {
        $children = collect();

        foreach ($this->children as $child) {
            $children->push($child);
            $children = $children->merge($child->getAllChildren());
        }

        return $children;
    }

    /**
     * Obtenir tous les rôles parents (récursif)
     */
    public function getAllParents(): \Illuminate\Support\Collection
    {
        $parents = collect();

        if ($this->parent) {
            $parents->push($this->parent);
            $parents = $parents->merge($this->parent->getAllParents());
        }

        return $parents;
    }

    /**
     * Scope pour les rôles actifs
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope pour les rôles système
     */
    public function scopeSystem($query)
    {
        return $query->where('is_system', true);
    }

    /**
     * Scope pour les rôles racines (sans parent)
     */
    public function scopeRoots($query)
    {
        return $query->whereNull('parent_uuid');
    }

    /**
     * Obtenir le nom complet avec hiérarchie
     */
    public function getFullNameAttribute(): string
    {
        $parents = $this->getAllParents();
        $names = $parents->pluck('display_name')->toArray();
        $names[] = $this->display_name;

        return implode(' > ', $names);
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'parent_id' => ['uuid' => 'parent_uuid', 'table' => 'roles'],
        ];
    }
}
