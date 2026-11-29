<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\UuidForeignKeyResolver;
use App\Traits\FormatsDatesSafely;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SecurityController extends Controller
{
    use FormatsDatesSafely;

    /**
     * Afficher le tableau de bord de sécurité
     */
    public function dashboard()
    {
        $stats = [
            'total_roles' => Role::count(),
            'total_permissions' => Permission::count(),
            'total_users' => User::count(),
            'users_active_today' => User::whereHas('activityLogs', function ($query) {
                $query->whereDate('performed_at', today());
            })->count(),
            'activities_today' => ActivityLog::whereDate('performed_at', today())->count(),
            'recent_activities' => ActivityLog::with('user')
                ->orderBy('performed_at', 'desc')
                ->limit(10)
                ->get(),
        ];

        return response()->json($stats);
    }

    /**
     * Récupérer tous les rôles
     */
    public function getRoles()
    {
        try {
            $roles = Role::with(['parent', 'children', 'permissions'])
                ->orderBy('level')
                ->orderBy('name')
                ->get();

            // Construire manuellement le tableau pour éviter les problèmes de récursion et de dates mal formatées
            $controller = $this;
            $rolesData = $roles->map(function ($role) use ($controller) {
                // Récupérer les valeurs brutes des attributs pour éviter le parsing automatique
                $attributes = $role->getAttributes();

                $roleData = [
                    'id' => $role->id,
                    'uuid' => UuidForeignKeyResolver::routeIdentifier($role),
                    'name' => $role->name,
                    'display_name' => $role->display_name,
                    'description' => $role->description,
                    'parent_id' => $role->parent_id,
                    'parent_uuid' => $role->parent_uuid ?? UuidForeignKeyResolver::uuidForId('roles', $role->parent_id),
                    'level' => $role->level,
                    'is_system' => $role->is_system,
                    'is_active' => $role->is_active,
                    'metadata' => $role->metadata,
                    'created_at' => isset($attributes['created_at']) ? $controller->formatDateSafely($attributes['created_at']) : null,
                    'updated_at' => isset($attributes['updated_at']) ? $controller->formatDateSafely($attributes['updated_at']) : null,
                ];

                // Ajouter les relations si elles sont chargées
                if ($role->relationLoaded('parent') && $role->parent) {
                    $parentAttrs = $role->parent->getAttributes();
                    $roleData['parent'] = [
                        'id' => $role->parent->id,
                        'name' => $role->parent->name,
                        'display_name' => $role->parent->display_name,
                    ];
                } else {
                    $roleData['parent'] = null;
                }

                if ($role->relationLoaded('children')) {
                    $roleData['children'] = $role->children->map(function ($child) {
                        return [
                            'id' => $child->id,
                            'name' => $child->name,
                            'display_name' => $child->display_name,
                        ];
                    })->toArray();
                } else {
                    $roleData['children'] = [];
                }

                if ($role->relationLoaded('permissions')) {
                    $roleData['permissions'] = $role->permissions->map(function ($permission) {
                        return [
                            'id' => $permission->id,
                            'name' => $permission->name,
                            'display_name' => $permission->display_name,
                        ];
                    })->toArray();
                } else {
                    $roleData['permissions'] = [];
                }

                return $roleData;
            });

            return response()->json($rolesData);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la récupération des rôles', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors du chargement des rôles',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Créer un nouveau rôle
     */
    public function storeRole(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'display_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'parent_id' => 'nullable|exists:roles,id',
            'parent_uuid' => 'nullable|exists:roles,uuid',
            'level' => 'required|integer|min:0',
        ]);

        $validated = \App\Services\UuidForeignKeyResolver::resolve($validated, [
            'parent' => 'roles',
        ]);

        $role = Role::create($validated);

        // Logger l'activité
        ActivityLog::log(
            action: 'created',
            user: Auth::user(),
            model: $role,
            description: "Rôle '{$role->display_name}' créé"
        );

        return response()->json([
            'success' => true,
            'message' => 'Rôle créé avec succès',
            'role' => $role->load(['parent', 'children', 'permissions']),
        ], 201);
    }

    /**
     * Mettre à jour un rôle
     */
    public function updateRole(Request $request, Role $role)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')->ignore($role->id),
            ],
            'display_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'parent_id' => 'nullable|exists:roles,id',

            'parent_uuid' => 'nullable|exists:roles,uuid',
            'level' => 'required|integer|min:0',
        ]);

        $validated = \App\Services\UuidForeignKeyResolver::resolve($validated, [
            'parent' => 'roles',
        ]);

        $role->update($validated);

        // Logger l'activité avec avertissement spécial pour les rôles système
        $description = "Rôle '{$role->display_name}' modifié";
        if ($role->is_system) {
            $description .= ' ⚠️ (Rôle système)';
        }

        ActivityLog::log(
            action: 'updated',
            user: Auth::user(),
            model: $role,
            description: $description
        );

        return response()->json([
            'success' => true,
            'message' => 'Rôle mis à jour avec succès',
            'role' => $role->load(['parent', 'children', 'permissions']),
        ]);
    }

    /**
     * Supprimer un rôle
     */
    public function destroyRole(Request $request, Role $role)
    {
        $users = $role->users()
            ->select('users.id', 'users.uuid', 'users.name', 'users.email')
            ->get();

        $forceDelete = $request->boolean('force', false);

        if ($users->isNotEmpty() && ! $forceDelete) {
            return response()->json([
                'success' => false,
                'message' => "Impossible de supprimer le rôle. {$users->count()} utilisateur(s) ont encore ce rôle.",
                'users' => $users,
                'can_force_delete' => true,
            ], 403);
        }

        $roleName = $role->display_name;
        $isSystemRole = $role->is_system;

        DB::transaction(function () use ($role, $users) {
            if ($users->isNotEmpty()) {
                $role->users()->detach();
            }

            $role->delete();
        });

        // Logger l'activité avec avertissement spécial pour les rôles système
        $description = "Rôle '{$roleName}' supprimé";
        if ($isSystemRole) {
            $description .= ' ⚠️ (Rôle système)';
        }

        if ($users->isNotEmpty()) {
            $detachedUsers = $users
                ->map(fn ($user) => "{$user->name} <{$user->email}>")
                ->implode(', ');
            $description .= " | Utilisateurs détachés: {$detachedUsers}";
        }

        ActivityLog::log(
            action: 'deleted',
            user: Auth::user(),
            description: $description
        );

        return response()->json([
            'success' => true,
            'message' => $users->isNotEmpty()
                ? 'Rôle supprimé et utilisateurs détachés avec succès'
                : 'Rôle supprimé avec succès',
        ]);
    }

    /**
     * Récupérer toutes les permissions
     */
    public function getPermissions()
    {
        try {
            $permissions = Permission::orderBy('module')
                ->orderBy('resource')
                ->orderBy('action')
                ->get();

            // Ordre des modules selon la hiérarchie du menu
            $moduleOrder = [
                'parametrage' => 1,
                'gestion_stock' => 2,
                'gestion_commerciale' => 3,
                'gestion_financiere' => 4,
                'gestion_production' => 5,
                'rapports_analyses' => 6,
                'utilitaires' => 7,
                'tableau_bord' => 8,
            ];

            // Organiser selon la hiérarchie du menu
            // Structure: module => [permissions directes] ou module => {sous_categorie => [permissions]}
            // Si le module a les deux, on met les permissions directes dans un tableau en premier, puis les sous-catégories
            $organized = [];

            foreach ($permissions as $permission) {
                $module = $permission->module ?? 'general';
                $metadata = $permission->metadata ?? [];

                // Si metadata est une string, la décoder
                if (is_string($metadata)) {
                    $metadata = json_decode($metadata, true) ?? [];
                }

                $subCategory = $metadata['subcategory'] ?? null;

                // Construire manuellement le tableau pour éviter les problèmes de récursion
                // Gérer les dates de manière sécurisée pour éviter les erreurs de parsing
                $createdAt = null;
                $updatedAt = null;

                // Récupérer les valeurs brutes des attributs pour éviter le parsing automatique
                $attributes = $permission->getAttributes();

                // Formater created_at si présent
                if (isset($attributes['created_at'])) {
                    $createdAt = $this->formatDateSafely($attributes['created_at']);
                }

                // Formater updated_at si présent
                if (isset($attributes['updated_at'])) {
                    $updatedAt = $this->formatDateSafely($attributes['updated_at']);
                }

                $permissionArray = [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'display_name' => $permission->display_name,
                    'module' => $permission->module,
                    'action' => $permission->action,
                    'resource' => $permission->resource,
                    'description' => $permission->description,
                    'is_system' => $permission->is_system,
                    'is_active' => $permission->is_active,
                    'metadata' => $metadata,
                    'created_at' => $createdAt,
                    'updated_at' => $updatedAt,
                ];

                // Initialiser la structure si nécessaire
                if (! isset($organized[$module])) {
                    $organized[$module] = [
                        '__direct__' => [],
                        '__subcategories__' => [],
                    ];
                }

                // Ajouter la permission dans la bonne catégorie
                if ($subCategory) {
                    // Permission dans une sous-catégorie
                    if (! isset($organized[$module]['__subcategories__'][$subCategory])) {
                        $organized[$module]['__subcategories__'][$subCategory] = [];
                    }
                    $organized[$module]['__subcategories__'][$subCategory][] = $permissionArray;
                } else {
                    // Permission directe
                    $organized[$module]['__direct__'][] = $permissionArray;
                }
            }

            // Trier les modules selon l'ordre défini
            uksort($organized, function ($a, $b) use ($moduleOrder) {
                $orderA = $moduleOrder[$a] ?? 999;
                $orderB = $moduleOrder[$b] ?? 999;

                return $orderA <=> $orderB;
            });

            // Réorganiser la structure finale
            // Si seulement des permissions directes : retourner un tableau
            // Si seulement des sous-catégories : retourner un objet avec les sous-catégories
            // Si les deux : retourner un objet avec '__direct__' et les sous-catégories
            foreach ($organized as $module => &$data) {
                $directPermissions = $data['__direct__'] ?? [];
                $subcategories = $data['__subcategories__'] ?? [];

                if (! empty($directPermissions) && ! empty($subcategories)) {
                    // Les deux : objet avec '__direct__' et les sous-catégories
                    $data = array_merge(['__direct__' => $directPermissions], $subcategories);
                } elseif (! empty($directPermissions)) {
                    // Seulement des permissions directes : tableau
                    $data = $directPermissions;
                } else {
                    // Seulement des sous-catégories : objet
                    ksort($subcategories);
                    $data = $subcategories;
                }
            }

            return response()->json($organized);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la récupération des permissions', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors du chargement des permissions',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mettre à jour les permissions d'un rôle
     */
    public function updateRolePermissions(Request $request, Role $role)
    {
        try {
            // Valider que permissions est présent et est un tableau (peut être vide)
            $request->validate([
                'permissions' => 'present|array',
            ]);

            // Accepter des identifiants numériques (SQLite) ou des UUID (MySQL).
            $permissionIds = UuidForeignKeyResolver::ids('permissions', $request->input('permissions', []));

            // Vérifier que tous les IDs existent dans la base de données
            if (! empty($permissionIds)) {
                $existingIds = DB::table('permissions')
                    ->whereIn('id', $permissionIds)
                    ->pluck('id')
                    ->toArray();

                $invalidIds = array_diff($permissionIds, $existingIds);
                if (! empty($invalidIds)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Certaines permissions sont invalides',
                        'errors' => ['permissions' => ['Les permissions suivantes n\'existent pas: '.implode(', ', $invalidIds)]],
                    ], 422);
                }
            }

            // Synchroniser les permissions avec le rôle (peut être un tableau vide)
            $role->permissions()->sync(
                collect($permissionIds)
                    ->mapWithKeys(fn ($permissionId) => [
                        UuidForeignKeyResolver::pivotValue('role_permissions', 'permission_uuid', 'permissions', $permissionId) => UuidForeignKeyResolver::pivotAttributes('role_permissions', [
                            'granted' => true,
                            'role_id' => $role->id,
                            'role_uuid' => $role->uuid,
                            'permission_id' => $permissionId,
                            'permission_uuid' => UuidForeignKeyResolver::uuidForId('permissions', $permissionId),
                        ]),
                    ])
                    ->toArray()
            );

            // Recharger le rôle avec les permissions
            $role->load('permissions');

            // Logger l'activité
            try {
                ActivityLog::log(
                    action: 'updated',
                    user: Auth::user(),
                    model: $role,
                    description: "Permissions du rôle '{$role->display_name}' mises à jour"
                );
            } catch (\Exception $logError) {
                \Log::warning('Erreur lors de l\'enregistrement du log d\'activité', [
                    'error' => $logError->getMessage(),
                ]);
            }

            // Formater les données du rôle pour la réponse
            $roleData = [
                'id' => $role->id,
                'uuid' => UuidForeignKeyResolver::routeIdentifier($role),
                'name' => $role->name,
                'display_name' => $role->display_name,
                'description' => $role->description,
                'permissions' => $role->permissions->map(function ($permission) {
                    return [
                        'id' => $permission->id,
                        'uuid' => $permission->uuid,
                        'name' => $permission->name,
                        'display_name' => $permission->display_name,
                        'module' => $permission->module,
                        'action' => $permission->action,
                        'resource' => $permission->resource,
                    ];
                }),
            ];

            return response()->json([
                'success' => true,
                'message' => 'Permissions mises à jour avec succès',
                'role' => $roleData,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la mise à jour des permissions du rôle', [
                'role_id' => $role->id, 'role_uuid' => UuidForeignKeyResolver::routeIdentifier($role),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour des permissions',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Récupérer tous les utilisateurs avec leurs rôles
     */
    public function getUsers()
    {
        try {
            // Récupérer TOUS les utilisateurs, même ceux dont l'authenticatable n'existe plus
            // Utiliser un chargement eager sécurisé pour éviter les erreurs si une relation échoue
            $users = User::with([
                'roles' => function ($query) {
                    $query->select('roles.id', 'roles.uuid', 'roles.name', 'roles.display_name', 'roles.description');
                },
                'permissions' => function ($query) {
                    $query->select('permissions.id', 'permissions.uuid', 'permissions.name', 'permissions.display_name', 'permissions.module', 'permissions.resource', 'permissions.action');
                },
            ])
                ->orderBy('name')
                ->get();

            // Charger les authenticatables séparément pour éviter les erreurs
            foreach ($users as $user) {
                if ($user->authenticatable_type && $user->authenticatableIdentifier()) {
                    try {
                        $user->load('authenticatable');
                    } catch (\Exception $e) {
                        \Log::warning('Erreur lors du chargement de l\'authenticatable', [
                            'user_id' => $user->id, 'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $user->id),
                            'authenticatable_type' => $user->authenticatable_type,
                            'authenticatable_uuid' => $user->authenticatableIdentifier(),
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }

            // Créer un tableau personnalisé avec les permissions calculées
            $usersData = $users->map(function ($user) {
                try {
                    // Vérifier si l'utilisateur est "orphelin" (authenticatable_type défini mais entité supprimée)
                    $isOrphan = false;
                    if ($user->authenticatable_type !== null && $user->authenticatableIdentifier() !== null) {
                        try {
                            // Vérifier d'abord via la relation (peut être affectée par des scopes)
                            if ($user->authenticatable === null) {
                                $isOrphan = true;
                            } else {
                                // Vérification supplémentaire : vérifier directement en base de données
                                // pour s'assurer que l'entité existe vraiment (indépendamment des scopes/filtres)
                                $modelClass = $user->authenticatable_type;
                                if (class_exists($modelClass)) {
                                    try {
                                        $exists = \App\Services\UuidForeignKeyResolver::findModel(
                                            $modelClass,
                                            $user->authenticatableIdentifier()
                                        ) !== null;
                                        $isOrphan = ! $exists;
                                    } catch (\Exception $e) {
                                        \Log::warning('Erreur lors de la vérification de l\'existence de l\'authenticatable', [
                                            'user_id' => $user->id, 'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $user->id),
                                            'model_class' => $modelClass,
                                            'authenticatable_uuid' => $user->authenticatableIdentifier(),
                                            'error' => $e->getMessage(),
                                        ]);
                                        // En cas d'erreur, considérer comme orphelin par sécurité
                                        $isOrphan = true;
                                    }
                                } else {
                                    // Si la classe n'existe plus, c'est définitivement un orphelin
                                    $isOrphan = true;
                                }
                            }
                        } catch (\Exception $e) {
                            \Log::warning('Erreur lors de la vérification de l\'utilisateur orphelin', [
                                'user_id' => $user->id, 'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $user->id),
                                'error' => $e->getMessage(),
                            ]);
                            // En cas d'erreur, considérer comme orphelin par sécurité
                            $isOrphan = true;
                        }
                    }

                    // Construire manuellement les données de l'utilisateur
                    $userData = [
                        'id' => $user->id,
                        'uuid' => UuidForeignKeyResolver::routeIdentifier($user),
                        'name' => $user->name,
                        'email' => $user->email,
                        'authenticatable_type' => $user->authenticatable_type,
                        'authenticatable_id' => $user->authenticatableIdentifier(),
                        'authenticatable_uuid' => $user->authenticatableIdentifier(),
                        'is_orphan' => $isOrphan, // Indicateur pour les utilisateurs orphelins
                        'created_at' => $this->formatDateSafely($user->created_at),
                        'updated_at' => $this->formatDateSafely($user->updated_at),
                    ];

                    // Obtenir les permissions de manière sécurisée
                    $permissions = [];
                    try {
                        $allPermissions = $user->getAllPermissions();
                        if ($allPermissions && $allPermissions->isNotEmpty()) {
                            $permissions = $allPermissions->map(function ($permission) {
                                return [
                                    'id' => $permission->id ?? null,
                                    'name' => $permission->name ?? null,
                                    'display_name' => $permission->display_name ?? null,
                                    'module' => $permission->module ?? null,
                                    'resource' => $permission->resource ?? null,
                                    'action' => $permission->action ?? null,
                                ];
                            })->filter(function ($permission) {
                                return $permission['id'] !== null && $permission['name'] !== null;
                            })->values()->toArray();
                        }
                    } catch (\Exception $e) {
                        \Log::warning('Erreur lors de la récupération des permissions pour l\'utilisateur', [
                            'user_id' => $user->id, 'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $user->id),
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString(),
                        ]);
                        // En cas d'erreur, retourner un tableau vide plutôt que de faire échouer la requête
                        $permissions = [];
                    }

                    $userData['permissions'] = $permissions;

                    // Formater les rôles - s'assurer que la relation est bien chargée
                    $roles = [];
                    try {
                        // Utiliser la collection de rôles déjà chargée
                        // Si elle n'est pas chargée, la charger
                        if (! $user->relationLoaded('roles')) {
                            $user->load('roles');
                        }

                        // Utiliser directement la collection chargée (tous les rôles)
                        if ($user->roles && $user->roles->isNotEmpty()) {
                            $roles = $user->roles->map(function ($role) {
                                return [
                                    'id' => $role->id ?? null,
                                    'uuid' => UuidForeignKeyResolver::routeIdentifier($role),
                                    'name' => $role->name ?? null,
                                    'display_name' => $role->display_name ?? null,
                                    'description' => $role->description ?? null,
                                ];
                            })->filter(function ($role) {
                                return $role['id'] !== null && $role['name'] !== null;
                            })->values()->toArray();
                        }
                    } catch (\Exception $e) {
                        \Log::warning('Erreur lors de la récupération des rôles pour l\'utilisateur', [
                            'user_id' => $user->id, 'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $user->id),
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString(),
                        ]);
                        // En cas d'erreur, retourner un tableau vide plutôt que de faire échouer la requête
                        $roles = [];
                    }

                    $userData['roles'] = $roles;

                    return $userData;
                } catch (\Exception $e) {
                    \Log::error('Erreur lors du formatage de l\'utilisateur', [
                        'user_id' => $user->id ?? null, 'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $user->id ?? null),
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);

                    // Retourner les données de base même en cas d'erreur
                    return [
                        'id' => $user->id,
                        'uuid' => UuidForeignKeyResolver::routeIdentifier($user),
                        'name' => $user->name,
                        'email' => $user->email,
                        'permissions' => [],
                        'roles' => [],
                        'authenticatable_type' => $user->authenticatable_type,
                        'authenticatable_id' => $user->authenticatableIdentifier(),
                        'authenticatable_uuid' => $user->authenticatableIdentifier(),
                    ];
                }
            });

            return response()->json($usersData);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la récupération des utilisateurs', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors du chargement des utilisateurs',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Assigner des rôles à un utilisateur
     */
    public function assignUserRoles(Request $request, User $user)
    {
        try {
            $validated = $request->validate([
                'roles' => 'required|array',
            ]);

            $roleIds = UuidForeignKeyResolver::ids('roles', $validated['roles']);
            $existingRoleIds = DB::table('roles')->whereIn('id', $roleIds)->pluck('id')->all();
            if (count($roleIds) !== count($existingRoleIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Certains rôles sont invalides',
                ], 422);
            }

            // Synchroniser les rôles avec l'utilisateur
            $user->roles()->sync(
                collect($roleIds)
                    ->mapWithKeys(fn ($roleId) => [
                        UuidForeignKeyResolver::pivotValue('user_roles', 'role_uuid', 'roles', $roleId) => UuidForeignKeyResolver::pivotAttributes('user_roles', [
                            'user_id' => $user->id,
                            'user_uuid' => $user->uuid,
                            'role_id' => $roleId,
                            'role_uuid' => UuidForeignKeyResolver::uuidForId('roles', $roleId),
                            'assigned_by' => Auth::id(),
                            'assigned_by_uuid' => UuidForeignKeyResolver::uuidForId('users', Auth::id()),
                            'assigned_at' => now(),
                            'is_active' => true,
                        ]),
                    ])
                    ->toArray()
            );

            // Recharger l'utilisateur avec les rôles
            $user->load('roles');

            // Logger l'activité
            try {
                ActivityLog::log(
                    action: 'updated',
                    user: Auth::user(),
                    model: $user,
                    description: "Rôles de l'utilisateur '{$user->name}' mis à jour"
                );
            } catch (\Exception $logError) {
                \Log::warning('Erreur lors de l\'enregistrement du log d\'activité', [
                    'error' => $logError->getMessage(),
                ]);
            }

            // Formater les données de l'utilisateur pour la réponse
            $userData = [
                'id' => $user->id,
                'uuid' => UuidForeignKeyResolver::routeIdentifier($user),
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->map(function ($role) {
                    return [
                        'id' => $role->id,
                        'uuid' => $role->uuid,
                        'name' => $role->name,
                        'display_name' => $role->display_name,
                    ];
                }),
            ];

            return response()->json([
                'success' => true,
                'message' => 'Rôles assignés avec succès',
                'user' => $userData,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de l\'assignation des rôles à l\'utilisateur', [
                'user_id' => $user->id, 'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $user->id),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'assignation des rôles',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Récupérer les logs d'activité (redirige vers le nouveau contrôleur)
     */
    public function getActivityLogs(Request $request)
    {
        $activityLogController = new \App\Http\Controllers\ActivityLogController;

        return $activityLogController->index($request);
    }

    /**
     * Récupérer les statistiques de sécurité
     */
    public function getSecurityStats()
    {
        $stats = [
            'roles' => [
                'total' => Role::count(),
                'system' => Role::where('is_system', true)->count(),
                'custom' => Role::where('is_system', false)->count(),
                'active' => Role::where('is_active', true)->count(),
            ],
            'permissions' => [
                'total' => Permission::count(),
                'by_module' => Permission::select('module', DB::raw('count(*) as count'))
                    ->groupBy('module')
                    ->get()
                    ->pluck('count', 'module'),
            ],
            'users' => [
                'total' => User::count(),
                'with_roles' => User::whereHas('roles')->count(),
                'super_admins' => User::whereNull('authenticatable_type')->count(),
            ],
            'activities' => [
                'today' => ActivityLog::whereDate('performed_at', today())->count(),
                'this_week' => ActivityLog::whereBetween('performed_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
                'this_month' => ActivityLog::whereMonth('performed_at', now()->month)->count(),
            ],
        ];

        return response()->json($stats);
    }

    /**
     * Récupérer les rôles d'un utilisateur spécifique
     */
    public function getUserRoles(User $user)
    {
        try {
            $roles = $user->roles()
                ->with(['permissions'])
                ->get()
                ->map(function ($role) {
                    $pivotData = [];
                    if (isset($role->pivot)) {
                        $pivotData = [
                            'assigned_by' => $role->pivot->assigned_by ?? null, 'assigned_by_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $role->pivot->assigned_by ?? null),
                            'assigned_at' => $this->formatDateSafely($role->pivot->assigned_at ?? null),
                            'expires_at' => $this->formatDateSafely($role->pivot->expires_at ?? null),
                            'is_active' => $role->pivot->is_active ?? true,
                            'metadata' => $role->pivot->metadata ?? null,
                        ];
                    }

                    return [
                        'id' => $role->id,
                        'uuid' => UuidForeignKeyResolver::routeIdentifier($role),
                        'name' => $role->name ?? null,
                        'display_name' => $role->display_name ?? null,
                        'description' => $role->description ?? null,
                        'is_system' => $role->is_system ?? false,
                        'is_active' => $role->is_active ?? true,
                        'pivot' => $pivotData,
                        'permissions' => $role->permissions->map(function ($permission) {
                            $permissionPivot = [];
                            if (isset($permission->pivot)) {
                                $permissionPivot = [
                                    'granted' => $permission->pivot->granted ?? false,
                                ];
                            }

                            return [
                                'id' => $permission->id,
                                'uuid' => UuidForeignKeyResolver::routeIdentifier($permission),
                                'name' => $permission->name ?? null,
                                'display_name' => $permission->display_name ?? null,
                                'module' => $permission->module ?? null,
                                'action' => $permission->action ?? null,
                                'resource' => $permission->resource ?? null,
                                'pivot' => $permissionPivot,
                            ];
                        }),
                    ];
                });

            return response()->json($roles);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la récupération des rôles de l\'utilisateur', [
                'user_id' => $user->id, 'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $user->id),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors du chargement des données',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Récupérer les permissions d'un utilisateur spécifique
     */
    public function getUserPermissions(User $user)
    {
        $permissions = $user->getAllPermissions();

        return response()->json($permissions);
    }

    /**
     * Supprimer définitivement les utilisateurs orphelins
     * (utilisateurs dont l'entité authenticatable a été supprimée)
     */
    public function cleanupOrphanedUsers()
    {
        try {
            // Récupérer tous les utilisateurs avec un authenticatable_type défini
            $users = User::whereNotNull('authenticatable_type')
                ->whereNotNull(User::authenticatableColumns()['key'])
                ->with('authenticatable')
                ->get();

            // Filtrer pour ne garder que ceux dont l'authenticatable n'existe plus
            $orphanedUsers = $users->filter(function ($user) {
                return $user->authenticatable === null;
            });

            $count = $orphanedUsers->count();
            $deletedIds = [];

            // Supprimer chaque utilisateur orphelin
            foreach ($orphanedUsers as $user) {
                $deletedIds[] = $user->id;
                // Détacher les rôles avant de supprimer
                $user->roles()->detach();
                // Détacher les permissions avant de supprimer
                $user->permissions()->detach();
                // Supprimer l'utilisateur
                $user->delete();
            }

            \Log::info('Nettoyage des utilisateurs orphelins', [
                'deleted_count' => $count,
                'deleted_ids' => $deletedIds,
            ]);

            return response()->json([
                'success' => true,
                'message' => "{$count} utilisateur(s) orphelin(s) supprimé(s) définitivement",
                'deleted_count' => $count,
                'deleted_ids' => $deletedIds,
            ]);
        } catch (\Exception $e) {
            \Log::error('Erreur lors du nettoyage des utilisateurs orphelins', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression des utilisateurs orphelins',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Supprimer un utilisateur spécifique (même s'il n'est pas orphelin)
     */
    public function forceDeleteUser(User $user)
    {
        try {
            // Vérifier que ce n'est pas un super admin (protection)
            if ($user->authenticatable_type === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de supprimer un super administrateur',
                ], 403);
            }

            $userName = $user->name;
            $userId = $user->id;

            // Détacher les rôles
            $user->roles()->detach();
            // Détacher les permissions
            $user->permissions()->detach();
            // Supprimer l'utilisateur
            $user->delete();

            \Log::info('Utilisateur supprimé manuellement', [
                'user_id' => $userId, 'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $userId),
                'user_name' => $userName,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Utilisateur \"{$userName}\" supprimé avec succès",
            ]);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la suppression de l\'utilisateur', [
                'user_id' => $user->id ?? null, 'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $user->id ?? null),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression de l\'utilisateur',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Supprimer les utilisateurs liés à des commerciaux qui ne sont pas visibles
     * (commerciaux filtrés par agence ou supprimés)
     * ET créer les comptes manquants pour les commerciaux visibles sans compte
     */
    public function cleanupInvalidCommercialUsers()
    {
        try {
            // Récupérer la liste des commerciaux visibles (avec filtre par agence)
            // C'est la même requête que dans CommerciauxController::index()
            $commerciauxVisibles = \App\Models\Commercial::filterByAgency()
                ->get();

            // Créer deux listes : IDs et emails pour double vérification
            $commerciauxVisiblesIds = UuidForeignKeyResolver::keyValues('commerciaux', $commerciauxVisibles->pluck('id'));
            $commerciauxVisiblesEmails = $commerciauxVisibles->pluck('email')
                ->filter()
                ->map(fn ($email) => strtolower(trim($email)))
                ->toArray();

            // Récupérer tous les utilisateurs liés à des commerciaux
            $usersCommerciaux = User::where('authenticatable_type', \App\Models\Commercial::class)
                ->whereNotNull(User::authenticatableColumns()['key'])
                ->get();

            $deletedIds = [];
            $deletedCount = 0;
            $createdCount = 0;

            // Étape 1 : Supprimer les utilisateurs dont le commercial n'est pas visible
            foreach ($usersCommerciaux as $user) {
                $shouldDelete = false;
                $reason = '';

                // Vérifier d'abord par identifiant UUID
                if (! in_array($user->authenticatableIdentifier(), $commerciauxVisiblesIds)) {
                    $shouldDelete = true;
                    $reason = 'Commercial '.$user->authenticatableIdentifier().' non trouvé dans la liste visible';
                } else {
                    // Double vérification par email : si l'email de l'utilisateur ne correspond à aucun commercial visible
                    $userEmail = strtolower(trim($user->email ?? ''));
                    if ($userEmail && ! in_array($userEmail, $commerciauxVisiblesEmails)) {
                        // L'email ne correspond à aucun commercial visible, supprimer
                        $shouldDelete = true;
                        $reason = 'Email '.$user->email.' non trouvé dans la liste visible';
                    }
                }

                if ($shouldDelete) {
                    \Log::info('Suppression utilisateur commercial invalide', [
                        'user_id' => $user->id, 'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $user->id),
                        'user_name' => $user->name,
                        'user_email' => $user->email,
                        'commercial_uuid' => $user->authenticatableIdentifier(),
                        'reason' => $reason,
                    ]);

                    // Le commercial n'est pas visible, supprimer l'utilisateur
                    $deletedIds[] = $user->id;

                    // Détacher les rôles et permissions
                    $user->roles()->detach();
                    $user->permissions()->detach();

                    // Supprimer l'utilisateur
                    $user->delete();
                    $deletedCount++;
                }
            }

            // Étape 2 : Créer les comptes manquants pour les commerciaux visibles sans compte
            foreach ($commerciauxVisibles as $commercial) {
                // Vérifier si le commercial a déjà un compte utilisateur
                $hasUserQuery = User::query();
                User::applyAuthenticatableFilter($hasUserQuery, \App\Models\Commercial::class, $commercial->id);
                $hasUser = $hasUserQuery->exists();

                if (! $hasUser && $commercial->email) {
                    // Vérifier que l'email n'existe pas déjà
                    if (! User::where('email', $commercial->email)->exists()) {
                        try {
                            // Générer un mot de passe initial
                            $passwordInitial = $commercial->matricule ?: \Illuminate\Support\Str::random(10);

                            User::create(array_merge([
                                'name' => $commercial->nom_complet,
                                'email' => $commercial->email,
                                'password' => \Illuminate\Support\Facades\Hash::make($passwordInitial),
                            ], User::authenticatableAttributes(\App\Models\Commercial::class, $commercial->id)));

                            $createdCount++;
                        } catch (\Exception $e) {
                            \Log::warning("Erreur lors de la création du compte pour le commercial {$commercial->id}: ".$e->getMessage());
                        }
                    }
                }
            }

            \Log::info('Nettoyage et création des utilisateurs commerciaux', [
                'deleted_count' => $deletedCount,
                'created_count' => $createdCount,
                'deleted_ids' => $deletedIds,
                'commerciaux_visibles' => count($commerciauxVisiblesIds),
            ]);

            $message = 'Nettoyage terminé : ';
            $parts = [];
            if ($deletedCount > 0) {
                $parts[] = "{$deletedCount} utilisateur(s) supprimé(s)";
            }
            if ($createdCount > 0) {
                $parts[] = "{$createdCount} compte(s) créé(s)";
            }
            if (empty($parts)) {
                $message = 'Aucune action nécessaire';
            } else {
                $message .= implode(', ', $parts);
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'deleted_count' => $deletedCount,
                'created_count' => $createdCount,
                'deleted_ids' => $deletedIds,
                'commerciaux_visibles_count' => count($commerciauxVisiblesIds),
            ]);
        } catch (\Exception $e) {
            \Log::error('Erreur lors du nettoyage des utilisateurs commerciaux invalides', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression des utilisateurs commerciaux invalides',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Supprimer les utilisateurs liés à des vendeurs qui ne sont pas visibles
     * ET créer les comptes manquants pour les vendeurs visibles sans compte
     */
    public function cleanupInvalidVendeurUsers()
    {
        try {
            // Récupérer la liste des vendeurs visibles (avec filtre par agence)
            $vendeursVisibles = \App\Models\Vendeur::filterByAgency()
                ->get();

            // Créer deux listes : IDs et emails pour double vérification
            $vendeursVisiblesIds = UuidForeignKeyResolver::keyValues('vendeurs', $vendeursVisibles->pluck('id'));
            $vendeursVisiblesEmails = $vendeursVisibles->pluck('email')
                ->filter()
                ->map(fn ($email) => strtolower(trim($email)))
                ->toArray();

            // Récupérer tous les utilisateurs liés à des vendeurs
            $usersVendeurs = User::where('authenticatable_type', \App\Models\Vendeur::class)
                ->whereNotNull(User::authenticatableColumns()['key'])
                ->get();

            $deletedIds = [];
            $deletedCount = 0;
            $createdCount = 0;

            // Étape 1 : Supprimer les utilisateurs dont le vendeur n'est pas visible
            foreach ($usersVendeurs as $user) {
                $shouldDelete = false;
                $reason = '';

                // Vérifier d'abord par identifiant UUID
                if (! in_array($user->authenticatableIdentifier(), $vendeursVisiblesIds)) {
                    $shouldDelete = true;
                    $reason = 'Vendeur '.$user->authenticatableIdentifier().' non trouvé dans la liste visible';
                } else {
                    // Double vérification par email
                    $userEmail = strtolower(trim($user->email ?? ''));
                    if ($userEmail && ! in_array($userEmail, $vendeursVisiblesEmails)) {
                        $shouldDelete = true;
                        $reason = 'Email '.$user->email.' non trouvé dans la liste visible';
                    }
                }

                if ($shouldDelete) {
                    \Log::info('Suppression utilisateur vendeur invalide', [
                        'user_id' => $user->id, 'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $user->id),
                        'user_name' => $user->name,
                        'user_email' => $user->email,
                        'vendeur_uuid' => $user->authenticatableIdentifier(),
                        'reason' => $reason,
                    ]);

                    $deletedIds[] = $user->id;
                    $user->roles()->detach();
                    $user->permissions()->detach();
                    $user->delete();
                    $deletedCount++;
                }
            }

            // Étape 2 : Créer les comptes manquants pour les vendeurs visibles sans compte
            foreach ($vendeursVisibles as $vendeur) {
                $hasUserQuery = User::query();
                User::applyAuthenticatableFilter($hasUserQuery, \App\Models\Vendeur::class, $vendeur->id);
                $hasUser = $hasUserQuery->exists();

                if (! $hasUser) {
                    // Générer un email si le vendeur n'en a pas
                    $email = $vendeur->email;
                    if (! $email) {
                        $identifiant = $vendeur->code ?: $vendeur->matricule ?: 'vendeur-'.$vendeur->id;
                        $email = strtolower(str_replace([' ', '_'], ['-', '-'], $identifiant)).'@exsafe.cm';

                        $counter = 1;
                        while (User::where('email', $email)->exists()) {
                            $email = strtolower(str_replace([' ', '_'], ['-', '-'], $identifiant)).'-'.$counter.'@exsafe.cm';
                            $counter++;
                        }

                        $vendeur->update(['email' => $email]);
                    } else {
                        // Vérifier que l'email n'existe pas déjà
                        if (User::where('email', $email)->exists()) {
                            continue;
                        }
                    }

                    try {
                        $passwordInitial = $vendeur->matricule ?: $vendeur->code ?: \Illuminate\Support\Str::random(10);

                        User::create(array_merge([
                            'name' => $vendeur->nom_complet,
                            'email' => $email,
                            'password' => \Illuminate\Support\Facades\Hash::make($passwordInitial),
                        ], User::authenticatableAttributes(\App\Models\Vendeur::class, $vendeur->id)));

                        $createdCount++;
                    } catch (\Exception $e) {
                        \Log::warning("Erreur lors de la création du compte pour le vendeur {$vendeur->id}: ".$e->getMessage());
                    }
                }
            }

            \Log::info('Nettoyage et création des utilisateurs vendeurs', [
                'deleted_count' => $deletedCount,
                'created_count' => $createdCount,
                'deleted_ids' => $deletedIds,
                'vendeurs_visibles' => count($vendeursVisiblesIds),
            ]);

            $message = 'Nettoyage terminé : ';
            $parts = [];
            if ($deletedCount > 0) {
                $parts[] = "{$deletedCount} utilisateur(s) supprimé(s)";
            }
            if ($createdCount > 0) {
                $parts[] = "{$createdCount} compte(s) créé(s)";
            }
            if (empty($parts)) {
                $message = 'Aucune action nécessaire';
            } else {
                $message .= implode(', ', $parts);
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'deleted_count' => $deletedCount,
                'created_count' => $createdCount,
                'deleted_ids' => $deletedIds,
                'vendeurs_visibles_count' => count($vendeursVisiblesIds),
            ]);
        } catch (\Exception $e) {
            \Log::error('Erreur lors du nettoyage des utilisateurs vendeurs invalides', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression des utilisateurs vendeurs invalides',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Supprimer les utilisateurs liés à des caissiers qui ne sont pas visibles
     * ET créer les comptes manquants pour les caissiers visibles sans compte
     */
    public function cleanupInvalidCaissierUsers()
    {
        try {
            // Récupérer la liste des caissiers visibles (avec filtre par agence)
            $caissiersVisibles = \App\Models\Caissier::filterByAgency()
                ->get();

            // Créer deux listes : IDs et emails pour double vérification
            $caissiersVisiblesIds = UuidForeignKeyResolver::keyValues('caissiers', $caissiersVisibles->pluck('id'));
            $caissiersVisiblesEmails = $caissiersVisibles->pluck('email')
                ->filter()
                ->map(fn ($email) => strtolower(trim($email)))
                ->toArray();

            // Récupérer tous les utilisateurs liés à des caissiers
            $usersCaissiers = User::where('authenticatable_type', \App\Models\Caissier::class)
                ->whereNotNull(User::authenticatableColumns()['key'])
                ->get();

            $deletedIds = [];
            $deletedCount = 0;
            $createdCount = 0;

            // Étape 1 : Supprimer les utilisateurs dont le caissier n'est pas visible
            foreach ($usersCaissiers as $user) {
                $shouldDelete = false;
                $reason = '';

                // Vérifier d'abord par identifiant UUID
                if (! in_array($user->authenticatableIdentifier(), $caissiersVisiblesIds)) {
                    $shouldDelete = true;
                    $reason = 'Caissier '.$user->authenticatableIdentifier().' non trouvé dans la liste visible';
                } else {
                    // Double vérification par email
                    $userEmail = strtolower(trim($user->email ?? ''));
                    if ($userEmail && ! in_array($userEmail, $caissiersVisiblesEmails)) {
                        $shouldDelete = true;
                        $reason = 'Email '.$user->email.' non trouvé dans la liste visible';
                    }
                }

                if ($shouldDelete) {
                    \Log::info('Suppression utilisateur caissier invalide', [
                        'user_id' => $user->id, 'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $user->id),
                        'user_name' => $user->name,
                        'user_email' => $user->email,
                        'caissier_uuid' => $user->authenticatableIdentifier(),
                        'reason' => $reason,
                    ]);

                    $deletedIds[] = $user->id;
                    $user->roles()->detach();
                    $user->permissions()->detach();
                    $user->delete();
                    $deletedCount++;
                }
            }

            // Étape 2 : Créer les comptes manquants pour les caissiers visibles sans compte
            foreach ($caissiersVisibles as $caissier) {
                $hasUserQuery = User::query();
                User::applyAuthenticatableFilter($hasUserQuery, \App\Models\Caissier::class, $caissier->id);
                $hasUser = $hasUserQuery->exists();

                if (! $hasUser) {
                    // Générer un email si le caissier n'en a pas
                    $email = $caissier->email;
                    if (! $email) {
                        $identifiant = $caissier->matricule ?: 'caissier-'.$caissier->id;
                        $email = strtolower(str_replace([' ', '_'], ['-', '-'], $identifiant)).'@exsafe.cm';

                        $counter = 1;
                        while (User::where('email', $email)->exists()) {
                            $email = strtolower(str_replace([' ', '_'], ['-', '-'], $identifiant)).'-'.$counter.'@exsafe.cm';
                            $counter++;
                        }

                        $caissier->update(['email' => $email]);
                    } else {
                        // Vérifier que l'email n'existe pas déjà
                        if (User::where('email', $email)->exists()) {
                            continue;
                        }
                    }

                    try {
                        $passwordInitial = $caissier->matricule ?: 'caissier'.$caissier->id;

                        User::create(array_merge([
                            'name' => $caissier->nom_complet,
                            'email' => $email,
                            'password' => \Illuminate\Support\Facades\Hash::make($passwordInitial),
                        ], User::authenticatableAttributes(\App\Models\Caissier::class, $caissier->id)));

                        $createdCount++;
                    } catch (\Exception $e) {
                        \Log::warning("Erreur lors de la création du compte pour le caissier {$caissier->id}: ".$e->getMessage());
                    }
                }
            }

            \Log::info('Nettoyage et création des utilisateurs caissiers', [
                'deleted_count' => $deletedCount,
                'created_count' => $createdCount,
                'deleted_ids' => $deletedIds,
                'caissiers_visibles' => count($caissiersVisiblesIds),
            ]);

            $message = 'Nettoyage terminé : ';
            $parts = [];
            if ($deletedCount > 0) {
                $parts[] = "{$deletedCount} utilisateur(s) supprimé(s)";
            }
            if ($createdCount > 0) {
                $parts[] = "{$createdCount} compte(s) créé(s)";
            }
            if (empty($parts)) {
                $message = 'Aucune action nécessaire';
            } else {
                $message .= implode(', ', $parts);
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'deleted_count' => $deletedCount,
                'created_count' => $createdCount,
                'deleted_ids' => $deletedIds,
                'caissiers_visibles_count' => count($caissiersVisiblesIds),
            ]);
        } catch (\Exception $e) {
            \Log::error('Erreur lors du nettoyage des utilisateurs caissiers invalides', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression des utilisateurs caissiers invalides',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
