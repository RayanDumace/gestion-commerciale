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
            // Permissions pour Articles
            [
                'name' => 'articles.create',
                'display_name' => 'Créer Articles',
                'module' => 'stock',
                'action' => 'create',
                'resource' => 'articles',
                'description' => 'Permet de créer des articles',
                'metadata' => json_encode(['module' => 'gestion_stock', 'category' => 'Gestion de Stock', 'subcategory' => 'Articles', 'type' => 'create']),
            ],
            [
                'name' => 'articles.action',
                'display_name' => 'Actions sur Articles',
                'module' => 'stock',
                'action' => 'action',
                'resource' => 'articles',
                'description' => 'Permet de modifier, supprimer, valider et voir les détails des articles',
                'metadata' => json_encode(['module' => 'gestion_stock', 'category' => 'Gestion de Stock', 'subcategory' => 'Articles', 'type' => 'action']),
            ],
            [
                'name' => 'articles.view',
                'display_name' => 'Afficher Articles',
                'module' => 'stock',
                'action' => 'view',
                'resource' => 'articles',
                'description' => 'Permet d\'afficher les articles, leurs statuts et autres informations',
                'metadata' => json_encode(['module' => 'gestion_stock', 'category' => 'Gestion de Stock', 'subcategory' => 'Articles', 'type' => 'view']),
            ],
            // Permissions pour Familles articles
            [
                'name' => 'familles_articles.create',
                'display_name' => 'Créer Familles articles',
                'module' => 'stock',
                'action' => 'create',
                'resource' => 'familles_articles',
                'description' => 'Permet de créer des familles d\'articles',
                'metadata' => json_encode(['module' => 'gestion_stock', 'category' => 'Gestion de Stock', 'subcategory' => 'Articles', 'type' => 'create']),
            ],
            [
                'name' => 'familles_articles.action',
                'display_name' => 'Actions sur Familles articles',
                'module' => 'stock',
                'action' => 'action',
                'resource' => 'familles_articles',
                'description' => 'Permet de modifier, supprimer, valider et voir les détails des familles d\'articles',
                'metadata' => json_encode(['module' => 'gestion_stock', 'category' => 'Gestion de Stock', 'subcategory' => 'Articles', 'type' => 'action']),
            ],
            [
                'name' => 'familles_articles.view',
                'display_name' => 'Afficher Familles articles',
                'module' => 'stock',
                'action' => 'view',
                'resource' => 'familles_articles',
                'description' => 'Permet d\'afficher les familles d\'articles, leurs statuts et autres informations',
                'metadata' => json_encode(['module' => 'gestion_stock', 'category' => 'Gestion de Stock', 'subcategory' => 'Articles', 'type' => 'view']),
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
            // Articles
            'view.liste_article' => ['articles.view'],
            'create.liste_article' => ['articles.create'],
            'edit.liste_article' => ['articles.action'],
            'delete.liste_article' => ['articles.action'],
            // Familles articles
            'view.familles_articles' => ['familles_articles.view'],
            'create.familles_articles' => ['familles_articles.create'],
            'edit.familles_articles' => ['familles_articles.action'],
            'delete.familles_articles' => ['familles_articles.action'],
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
            // Articles
            'view.liste_article' => ['articles.view'],
            'create.liste_article' => ['articles.create'],
            'edit.liste_article' => ['articles.action'],
            'delete.liste_article' => ['articles.action'],
            // Familles articles
            'view.familles_articles' => ['familles_articles.view'],
            'create.familles_articles' => ['familles_articles.create'],
            'edit.familles_articles' => ['familles_articles.action'],
            'delete.familles_articles' => ['familles_articles.action'],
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
            'view.liste_article',
            'create.liste_article',
            'edit.liste_article',
            'delete.liste_article',
            'view.familles_articles',
            'create.familles_articles',
            'edit.familles_articles',
            'delete.familles_articles',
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
            'articles.create',
            'articles.action',
            'articles.view',
            'familles_articles.create',
            'familles_articles.action',
            'familles_articles.view',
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
