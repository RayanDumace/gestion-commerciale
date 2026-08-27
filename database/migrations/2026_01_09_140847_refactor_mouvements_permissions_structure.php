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
            // Permissions pour Entrée stock
            [
                'name' => 'entree_stock.create',
                'display_name' => 'Créer Entrée stock',
                'module' => 'stock',
                'action' => 'create',
                'resource' => 'entree_stock',
                'description' => 'Permet de créer des entrées de stock',
                'metadata' => json_encode(['module' => 'gestion_stock', 'category' => 'Gestion de Stock', 'subcategory' => 'Mouvements', 'type' => 'create']),
            ],
            [
                'name' => 'entree_stock.action',
                'display_name' => 'Actions sur Entrée stock',
                'module' => 'stock',
                'action' => 'action',
                'resource' => 'entree_stock',
                'description' => 'Permet de modifier, supprimer, valider et voir les détails des entrées de stock',
                'metadata' => json_encode(['module' => 'gestion_stock', 'category' => 'Gestion de Stock', 'subcategory' => 'Mouvements', 'type' => 'action']),
            ],
            [
                'name' => 'entree_stock.view',
                'display_name' => 'Afficher Entrée stock',
                'module' => 'stock',
                'action' => 'view',
                'resource' => 'entree_stock',
                'description' => 'Permet d\'afficher les entrées de stock, leurs statuts et autres informations',
                'metadata' => json_encode(['module' => 'gestion_stock', 'category' => 'Gestion de Stock', 'subcategory' => 'Mouvements', 'type' => 'view']),
            ],
            // Permissions pour Sortie stock
            [
                'name' => 'sortie_stock.create',
                'display_name' => 'Créer Sortie stock',
                'module' => 'stock',
                'action' => 'create',
                'resource' => 'sortie_stock',
                'description' => 'Permet de créer des sorties de stock',
                'metadata' => json_encode(['module' => 'gestion_stock', 'category' => 'Gestion de Stock', 'subcategory' => 'Mouvements', 'type' => 'create']),
            ],
            [
                'name' => 'sortie_stock.action',
                'display_name' => 'Actions sur Sortie stock',
                'module' => 'stock',
                'action' => 'action',
                'resource' => 'sortie_stock',
                'description' => 'Permet de modifier, supprimer, valider et voir les détails des sorties de stock',
                'metadata' => json_encode(['module' => 'gestion_stock', 'category' => 'Gestion de Stock', 'subcategory' => 'Mouvements', 'type' => 'action']),
            ],
            [
                'name' => 'sortie_stock.view',
                'display_name' => 'Afficher Sortie stock',
                'module' => 'stock',
                'action' => 'view',
                'resource' => 'sortie_stock',
                'description' => 'Permet d\'afficher les sorties de stock, leurs statuts et autres informations',
                'metadata' => json_encode(['module' => 'gestion_stock', 'category' => 'Gestion de Stock', 'subcategory' => 'Mouvements', 'type' => 'view']),
            ],
            // Permissions pour Liste mouvement entrée/sortie (uniquement consultation)
            [
                'name' => 'liste_mouvements.view',
                'display_name' => 'Afficher Liste mouvements',
                'module' => 'stock',
                'action' => 'view',
                'resource' => 'liste_mouvements',
                'description' => 'Permet d\'afficher les mouvements de stock, leurs statuts et autres informations',
                'metadata' => json_encode(['module' => 'gestion_stock', 'category' => 'Gestion de Stock', 'subcategory' => 'Mouvements', 'type' => 'view']),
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
        $mapping = [
            // Entrée stock
            'create.entree_stock' => ['entree_stock.create'],
            'edit.entree_stock' => ['entree_stock.action'],
            'delete.entree_stock' => ['entree_stock.action'],
            'validate.entree_stock' => ['entree_stock.action'],
            'view.entree_stock' => ['entree_stock.view', 'entree_stock.action'],
            // Sortie stock
            'create.sortie_stock' => ['sortie_stock.create'],
            'edit.sortie_stock' => ['sortie_stock.action'],
            'delete.sortie_stock' => ['sortie_stock.action'],
            'validate.sortie_stock' => ['sortie_stock.action'],
            'view.sortie_stock' => ['sortie_stock.view', 'sortie_stock.action'],
            // Liste mouvements
            'view.liste_mouvement_entree_sortie' => ['liste_mouvements.view'],
            'view.mouvements_stock' => ['liste_mouvements.view'],
        ];

        foreach ($mapping as $oldPermission => $newPermissions) {
            // Récupérer l'ID de l'ancienne permission
            $oldPermissionId = DB::table('permissions')->where('name', $oldPermission)->value('id');
            
            if (!$oldPermissionId) {
                continue;
            }

            // Pour chaque nouvelle permission
            foreach ($newPermissions as $newPermissionName) {
                $newPermissionId = DB::table('permissions')->where('name', $newPermissionName)->value('id');
                
                if (!$newPermissionId) {
                    continue;
                }

                // Migrer les permissions des rôles
                $rolePermissions = DB::table('role_permissions')
                    ->where('permission_id', $oldPermissionId)
                    ->get();

                foreach ($rolePermissions as $rolePermission) {
                    $exists = DB::table('role_permissions')
                        ->where('role_id', $rolePermission->role_id)
                        ->where('permission_id', $newPermissionId)
                        ->exists();

                    if (!$exists) {
                        DB::table('role_permissions')->insert([
                            'role_id' => $rolePermission->role_id,
                            'permission_id' => $newPermissionId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                // Migrer les permissions directes des utilisateurs
                $userPermissions = DB::table('user_permissions')
                    ->where('permission_id', $oldPermissionId)
                    ->get();

                foreach ($userPermissions as $userPermission) {
                    $exists = DB::table('user_permissions')
                        ->where('user_id', $userPermission->user_id)
                        ->where('permission_id', $newPermissionId)
                        ->exists();

                    if (!$exists) {
                        DB::table('user_permissions')->insert([
                            'user_id' => $userPermission->user_id,
                            'permission_id' => $newPermissionId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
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
        // Cette méthode est déjà gérée dans migrateRolePermissions
        // Mais on peut l'utiliser pour des migrations spécifiques si nécessaire
    }

    /**
     * Supprimer les anciennes permissions
     */
    private function deleteOldPermissions(): void
    {
        $oldPermissions = [
            'create.entree_stock',
            'edit.entree_stock',
            'delete.entree_stock',
            'validate.entree_stock',
            'view.entree_stock',
            'create.sortie_stock',
            'edit.sortie_stock',
            'delete.sortie_stock',
            'validate.sortie_stock',
            'view.sortie_stock',
            'view.liste_mouvement_entree_sortie',
            'view.mouvements_stock',
            // Supprimer les permissions create et action pour liste_mouvements si elles existent
            'liste_mouvements.create',
            'liste_mouvements.action',
        ];

        foreach ($oldPermissions as $permissionName) {
            $permission = DB::table('permissions')->where('name', $permissionName)->first();
            
            if ($permission) {
                // Supprimer les relations
                DB::table('role_permissions')->where('permission_id', $permission->id)->delete();
                DB::table('user_permissions')->where('permission_id', $permission->id)->delete();
                
                // Supprimer la permission
                DB::table('permissions')->where('id', $permission->id)->delete();
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Cette migration ne peut pas être facilement inversée
        // car elle supprime des permissions existantes
    }
};
