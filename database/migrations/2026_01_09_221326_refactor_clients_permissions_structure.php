<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Créer les nouvelles permissions
        $this->createNewPermissions();

        // 2. Migrer les permissions des rôles existants
        $this->migrateRolePermissions();

        // 3. Migrer les permissions directes des utilisateurs
        $this->migrateUserPermissions();

        // 4. Supprimer les anciennes permissions
        $this->deleteOldPermissions();
    }

    /**
     * Créer les nouvelles permissions
     */
    private function createNewPermissions(): void
    {
        $newPermissions = [
            // Permissions pour Clients
            [
                'name' => 'clients.create',
                'display_name' => 'Créer Clients',
                'module' => 'gestion_commerciale',
                'action' => 'create',
                'resource' => 'clients',
                'description' => 'Permet de créer des clients',
                'metadata' => json_encode(['module' => 'gestion_commerciale', 'category' => 'Gestion Commerciale', 'subcategory' => 'Clients', 'type' => 'create']),
            ],
            [
                'name' => 'clients.action',
                'display_name' => 'Actions sur Clients',
                'module' => 'gestion_commerciale',
                'action' => 'action',
                'resource' => 'clients',
                'description' => 'Permet de modifier, supprimer et voir les détails des clients',
                'metadata' => json_encode(['module' => 'gestion_commerciale', 'category' => 'Gestion Commerciale', 'subcategory' => 'Clients', 'type' => 'action']),
            ],
            [
                'name' => 'clients.view',
                'display_name' => 'Afficher Clients',
                'module' => 'gestion_commerciale',
                'action' => 'view',
                'resource' => 'clients',
                'description' => 'Permet d\'afficher les clients, leurs statuts et autres informations',
                'metadata' => json_encode(['module' => 'gestion_commerciale', 'category' => 'Gestion Commerciale', 'subcategory' => 'Clients', 'type' => 'view']),
            ],
        ];

        foreach ($newPermissions as $permission) {
            $exists = DB::table('permissions')->where('name', $permission['name'])->exists();
            
            if (!$exists) {
                DB::table('permissions')->insert(array_merge($permission, [
                    'is_system' => true,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }
    }

    /**
     * Migrer les permissions des rôles existants
     */
    private function migrateRolePermissions(): void
    {
        // Mapping des anciennes permissions vers les nouvelles
        $permissionMapping = [
            // Clients
            'view.liste_client' => ['clients.view'],
            'create.liste_client' => ['clients.create'],
            'edit.liste_client' => ['clients.action'],
            'delete.liste_client' => ['clients.action'],
        ];

        // Pour chaque mapping
        foreach ($permissionMapping as $oldPermission => $newPermissions) {
            // Récupérer l'ID de l'ancienne permission
            $oldPermissionId = DB::table('permissions')->where('name', $oldPermission)->value('id');
            
            if (!$oldPermissionId) {
                continue;
            }

            // Récupérer tous les rôles qui ont cette permission
            $roleIds = DB::table('role_permissions')
                ->where('permission_id', $oldPermissionId)
                ->where('granted', true)
                ->pluck('role_id')
                ->unique();

            // Pour chaque rôle, ajouter les nouvelles permissions
            foreach ($roleIds as $roleId) {
                foreach ($newPermissions as $newPermissionName) {
                    $newPermissionId = DB::table('permissions')->where('name', $newPermissionName)->value('id');
                    
                    if ($newPermissionId) {
                        // Vérifier si la permission n'existe pas déjà pour ce rôle
                        $exists = DB::table('role_permissions')
                            ->where('role_id', $roleId)
                            ->where('permission_id', $newPermissionId)
                            ->exists();

                        if (!$exists) {
                            DB::table('role_permissions')->insert([
                                'role_id' => $roleId,
                                'permission_id' => $newPermissionId,
                                'granted' => true,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }
        }
    }

    /**
     * Migrer les permissions directes des utilisateurs
     */
    private function migrateUserPermissions(): void
    {
        // Mapping des anciennes permissions vers les nouvelles
        $permissionMapping = [
            // Clients
            'view.liste_client' => ['clients.view'],
            'create.liste_client' => ['clients.create'],
            'edit.liste_client' => ['clients.action'],
            'delete.liste_client' => ['clients.action'],
        ];

        // Pour chaque mapping
        foreach ($permissionMapping as $oldPermission => $newPermissions) {
            // Récupérer l'ID de l'ancienne permission
            $oldPermissionId = DB::table('permissions')->where('name', $oldPermission)->value('id');
            
            if (!$oldPermissionId) {
                continue;
            }

            // Récupérer tous les utilisateurs qui ont cette permission
            $userIds = DB::table('user_permissions')
                ->where('permission_id', $oldPermissionId)
                ->where('granted', true)
                ->pluck('user_id')
                ->unique();

            // Pour chaque utilisateur, ajouter les nouvelles permissions
            foreach ($userIds as $userId) {
                foreach ($newPermissions as $newPermissionName) {
                    $newPermissionId = DB::table('permissions')->where('name', $newPermissionName)->value('id');
                    
                    if ($newPermissionId) {
                        // Vérifier si la permission n'existe pas déjà pour cet utilisateur
                        $exists = DB::table('user_permissions')
                            ->where('user_id', $userId)
                            ->where('permission_id', $newPermissionId)
                            ->exists();

                        if (!$exists) {
                            DB::table('user_permissions')->insert([
                                'user_id' => $userId,
                                'permission_id' => $newPermissionId,
                                'granted' => true,
                                'assigned_at' => now(),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }
        }
    }

    /**
     * Supprimer les anciennes permissions
     */
    private function deleteOldPermissions(): void
    {
        $oldPermissions = [
            'view.liste_client',
            'create.liste_client',
            'edit.liste_client',
            'delete.liste_client',
        ];

        foreach ($oldPermissions as $permissionName) {
            $permissionId = DB::table('permissions')->where('name', $permissionName)->value('id');
            
            if ($permissionId) {
                // Supprimer les associations dans role_permissions
                DB::table('role_permissions')->where('permission_id', $permissionId)->delete();
                
                // Supprimer les associations dans user_permissions
                DB::table('user_permissions')->where('permission_id', $permissionId)->delete();
                
                // Supprimer la permission elle-même
                DB::table('permissions')->where('id', $permissionId)->delete();
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Supprimer les nouvelles permissions
        $newPermissions = [
            'clients.create',
            'clients.action',
            'clients.view',
        ];

        foreach ($newPermissions as $permissionName) {
            $permissionId = DB::table('permissions')->where('name', $permissionName)->value('id');
            
            if ($permissionId) {
                // Supprimer les associations
                DB::table('role_permissions')->where('permission_id', $permissionId)->delete();
                DB::table('user_permissions')->where('permission_id', $permissionId)->delete();
                
                // Supprimer la permission
                DB::table('permissions')->where('id', $permissionId)->delete();
            }
        }

        // Note: Les anciennes permissions ne seront pas recréées automatiquement
        // Il faudrait les recréer manuellement si nécessaire
    }
};
