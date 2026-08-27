<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\Loggable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, Loggable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'authenticatable_type',
        'authenticatable_id',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Relation polymorphique vers Commercial, Vendeur, Caissier ou Magasinier
     */
    public function authenticatable()
    {
        return $this->morphTo();
    }

    /**
     * Obtenir le nom complet de l'utilisateur depuis son modèle métier
     */
    public function getNomCompletAttribute()
    {
        if ($this->authenticatable) {
            return $this->authenticatable->nom_complet ?? $this->authenticatable->nom;
        }
        return $this->name;
    }

    /**
     * Obtenir le type d'utilisateur (commercial, vendeur, caissier, magasinier)
     */
    public function getUserTypeAttribute()
    {
        if (!$this->authenticatable_type) {
            return 'admin';
        }

        return match($this->authenticatable_type) {
            'App\\Models\\Commercial' => 'commercial',
            'App\\Models\\Vendeur' => 'vendeur',
            'App\\Models\\Caissier' => 'caissier',
            'App\\Models\\Magasinier' => 'magasinier',
            default => 'unknown',
        };
    }

    /**
     * Relation many-to-many avec les rôles
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot(['assigned_by', 'assigned_at', 'expires_at', 'is_active', 'metadata'])
            ->withTimestamps();
    }

    /**
     * Relation many-to-many avec les permissions directes
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permissions')
            ->withPivot(['granted', 'assigned_by', 'assigned_at', 'expires_at'])
            ->withTimestamps();
    }

    /**
     * Relation vers les logs d'activité
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Obtenir tous les rôles actifs de l'utilisateur
     */
    public function activeRoles(): BelongsToMany
    {
        return $this->roles()
            ->wherePivot('is_active', true)
            ->where(function ($query) {
                $query->whereNull('user_roles.expires_at')
                      ->orWhere('user_roles.expires_at', '>', now());
            });
    }

    /**
     * Vérifier si l'utilisateur a un rôle spécifique
     */
    public function hasRole(string $roleName): bool
    {
        return $this->activeRoles()
            ->where('name', $roleName)
            ->exists();
    }

    /**
     * Vérifier si l'utilisateur a une permission spécifique
     */
    public function hasPermission(string $permissionName): bool
    {
        // Les super admins ont toutes les permissions
        $isSuperAdmin = $this->isSuperAdmin();
        if ($isSuperAdmin) {
            \Log::info('hasPermission: Super admin détecté, permission accordée', [
                'user_id' => $this->id,
                'permission' => $permissionName,
                'has_role_super_admin' => $this->hasRole('super_admin'),
                'authenticatable_type' => $this->authenticatable_type,
            ]);
            return true;
        }

        // Vérifier les permissions directes
        $directPermission = $this->permissions()
            ->where('name', $permissionName)
            ->wherePivot('granted', true)
            ->exists();

        if ($directPermission) {
            return true;
        }

        // Vérifier les permissions via les rôles
        $rolePermission = $this->activeRoles()
            ->whereHas('grantedPermissions', function ($query) use ($permissionName) {
                $query->where('name', $permissionName);
            })
            ->exists();

        \Log::info('hasPermission: Vérification permission', [
            'user_id' => $this->id,
            'permission' => $permissionName,
            'is_super_admin' => $isSuperAdmin,
            'direct_permission' => $directPermission,
            'role_permission' => $rolePermission,
            'result' => $rolePermission,
        ]);

        return $rolePermission;
    }

    /**
     * Obtenir toutes les permissions de l'utilisateur (via rôles + directes)
     */
    public function getAllPermissions(): \Illuminate\Support\Collection
    {
        $permissions = collect();

        try {
            // Permissions via les rôles
            $activeRoles = $this->activeRoles()->get();
            foreach ($activeRoles as $role) {
                try {
                    $rolePermissions = $role->permissions()->get();
                    if ($rolePermissions && $rolePermissions->isNotEmpty()) {
                        $permissions = $permissions->merge($rolePermissions);
                    }
                } catch (\Exception $e) {
                    \Log::warning('Erreur lors de la récupération des permissions du rôle', [
                        'user_id' => $this->id,
                        'role_id' => $role->id ?? null,
                        'error' => $e->getMessage()
                    ]);
                    // Continuer avec les autres rôles même en cas d'erreur
                }
            }
        } catch (\Exception $e) {
            \Log::warning('Erreur lors de la récupération des rôles actifs', [
                'user_id' => $this->id,
                'error' => $e->getMessage()
            ]);
        }

        try {
            // Permissions directes
            $directPermissions = $this->permissions()
                ->wherePivot('granted', true)
                ->get();
            
            if ($directPermissions && $directPermissions->isNotEmpty()) {
                $permissions = $permissions->merge($directPermissions);
            }
        } catch (\Exception $e) {
            \Log::warning('Erreur lors de la récupération des permissions directes', [
                'user_id' => $this->id,
                'error' => $e->getMessage()
            ]);
        }

        // Supprimer les doublons
        return $permissions->unique('id');
    }

    /**
     * Assigner un rôle à l'utilisateur
     */
    public function assignRole(Role $role, User $assignedBy = null): void
    {
        $this->roles()->syncWithoutDetaching([
            $role->id => [
                'assigned_by' => $assignedBy?->id,
                'assigned_at' => now(),
                'is_active' => true,
            ]
        ]);
    }

    /**
     * Retirer un rôle à l'utilisateur
     */
    public function removeRole(Role $role): void
    {
        $this->roles()->detach($role->id);
    }

    /**
     * Vérifier si l'utilisateur est un super administrateur
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin') || !$this->authenticatable_type;
    }

    /**
     * Obtenir le rôle principal de l'utilisateur
     */
    public function getPrimaryRole(): ?Role
    {
        return $this->activeRoles()->orderBy('level', 'desc')->first();
    }

    /**
     * Obtenir l'agence_id de l'utilisateur via sa relation authenticatable
     */
    public function getAgenceId(): ?int
    {
        if (!$this->authenticatable) {
            return null;
        }

        // Vérifier si le modèle authenticatable a un champ agence_id
        if (isset($this->authenticatable->agence_id)) {
            return $this->authenticatable->agence_id;
        }

        return null;
    }

    /**
     * Vérifier si l'utilisateur est un superviseur (a un rôle qui commence par "superviseur_")
     */
    public function isSupervisor(): bool
    {
        // Les super admins sont considérés comme superviseurs
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Vérifier si l'utilisateur a un rôle superviseur
        return $this->activeRoles()
            ->where('name', 'like', 'superviseur_%')
            ->exists();
    }

    /**
     * Vérifier si l'utilisateur peut voir toutes les agences
     * (Super Admin ou Superviseur)
     */
    public function canViewAllAgencies(): bool
    {
        return $this->isSuperAdmin() || $this->isSupervisor();
    }

    /**
     * Obtenir les IDs des agences que l'utilisateur peut voir
     * Retourne null si l'utilisateur peut voir toutes les agences
     */
    public function getAllowedAgencyIds(): ?array
    {
        if ($this->canViewAllAgencies()) {
            return null; // null signifie toutes les agences
        }

        $agenceId = $this->getAgenceId();
        return $agenceId ? [$agenceId] : [];
    }
}
