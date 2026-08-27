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
        // 1. Créer les nouvelles permissions si elles n'existent pas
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
            // Permissions pour Bon de commande
            [
                'name' => 'bon_commande.create',
                'display_name' => 'Créer Bon de commande',
                'module' => 'gestion_commerciale',
                'action' => 'create',
                'resource' => 'bon_commande',
                'description' => 'Permet de créer des bons de commande',
                'metadata' => json_encode(['module' => 'gestion_commerciale', 'category' => 'Gestion Commerciale', 'subcategory' => 'Ventes', 'type' => 'create']),
            ],
            [
                'name' => 'bon_commande.action',
                'display_name' => 'Actions sur Bon de commande',
                'module' => 'gestion_commerciale',
                'action' => 'action',
                'resource' => 'bon_commande',
                'description' => 'Permet de modifier, supprimer, valider, confirmer et convertir les bons de commande',
                'metadata' => json_encode(['module' => 'gestion_commerciale', 'category' => 'Gestion Commerciale', 'subcategory' => 'Ventes', 'type' => 'action']),
            ],
            [
                'name' => 'bon_commande.view',
                'display_name' => 'Afficher Bon de commande',
                'module' => 'gestion_commerciale',
                'action' => 'view',
                'resource' => 'bon_commande',
                'description' => 'Permet d\'afficher les bons de commande',
                'metadata' => json_encode(['module' => 'gestion_commerciale', 'category' => 'Gestion Commerciale', 'subcategory' => 'Ventes', 'type' => 'view']),
            ],
            // Permissions pour Facture avoir
            [
                'name' => 'facture_avoir.create',
                'display_name' => 'Créer Facture avoir',
                'module' => 'gestion_commerciale',
                'action' => 'create',
                'resource' => 'facture_avoir',
                'description' => 'Permet de créer des factures d\'avoir',
                'metadata' => json_encode(['module' => 'gestion_commerciale', 'category' => 'Gestion Commerciale', 'subcategory' => 'Ventes', 'type' => 'create']),
            ],
            [
                'name' => 'facture_avoir.action',
                'display_name' => 'Actions sur Facture avoir',
                'module' => 'gestion_commerciale',
                'action' => 'action',
                'resource' => 'facture_avoir',
                'description' => 'Permet de modifier et supprimer les factures d\'avoir',
                'metadata' => json_encode(['module' => 'gestion_commerciale', 'category' => 'Gestion Commerciale', 'subcategory' => 'Ventes', 'type' => 'action']),
            ],
            [
                'name' => 'facture_avoir.view',
                'display_name' => 'Afficher Facture avoir',
                'module' => 'gestion_commerciale',
                'action' => 'view',
                'resource' => 'facture_avoir',
                'description' => 'Permet d\'afficher les factures d\'avoir',
                'metadata' => json_encode(['module' => 'gestion_commerciale', 'category' => 'Gestion Commerciale', 'subcategory' => 'Ventes', 'type' => 'view']),
            ],
            // Permissions pour Facture vente direct
            [
                'name' => 'facture_vente_direct.create',
                'display_name' => 'Créer Facture vente direct',
                'module' => 'gestion_commerciale',
                'action' => 'create',
                'resource' => 'facture_vente_direct',
                'description' => 'Permet de créer des factures de vente directe',
                'metadata' => json_encode(['module' => 'gestion_commerciale', 'category' => 'Gestion Commerciale', 'subcategory' => 'Ventes', 'type' => 'create']),
            ],
            [
                'name' => 'facture_vente_direct.action',
                'display_name' => 'Actions sur Facture vente direct',
                'module' => 'gestion_commerciale',
                'action' => 'action',
                'resource' => 'facture_vente_direct',
                'description' => 'Permet de modifier et supprimer les factures de vente directe',
                'metadata' => json_encode(['module' => 'gestion_commerciale', 'category' => 'Gestion Commerciale', 'subcategory' => 'Ventes', 'type' => 'action']),
            ],
            [
                'name' => 'facture_vente_direct.view',
                'display_name' => 'Afficher Facture vente direct',
                'module' => 'gestion_commerciale',
                'action' => 'view',
                'resource' => 'facture_vente_direct',
                'description' => 'Permet d\'afficher les factures de vente directe',
                'metadata' => json_encode(['module' => 'gestion_commerciale', 'category' => 'Gestion Commerciale', 'subcategory' => 'Ventes', 'type' => 'view']),
            ],
            // Permissions pour Proforma
            [
                'name' => 'proforma.create',
                'display_name' => 'Créer Proforma',
                'module' => 'gestion_commerciale',
                'action' => 'create',
                'resource' => 'proforma',
                'description' => 'Permet de créer des proformas',
                'metadata' => json_encode(['module' => 'gestion_commerciale', 'category' => 'Gestion Commerciale', 'subcategory' => 'Ventes', 'type' => 'create']),
            ],
            [
                'name' => 'proforma.action',
                'display_name' => 'Actions sur Proforma',
                'module' => 'gestion_commerciale',
                'action' => 'action',
                'resource' => 'proforma',
                'description' => 'Permet de modifier, supprimer et valider les proformas',
                'metadata' => json_encode(['module' => 'gestion_commerciale', 'category' => 'Gestion Commerciale', 'subcategory' => 'Ventes', 'type' => 'action']),
            ],
            [
                'name' => 'proforma.view',
                'display_name' => 'Afficher Proforma',
                'module' => 'gestion_commerciale',
                'action' => 'view',
                'resource' => 'proforma',
                'description' => 'Permet d\'afficher les proformas',
                'metadata' => json_encode(['module' => 'gestion_commerciale', 'category' => 'Gestion Commerciale', 'subcategory' => 'Ventes', 'type' => 'view']),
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
            // Bon de commande
            'view.bon_commande' => ['bon_commande.view'],
            'create.bon_commande' => ['bon_commande.create'],
            'edit.bon_commande' => ['bon_commande.action'],
            'delete.bon_commande' => ['bon_commande.action'],
            'validate.bon_commande' => ['bon_commande.action'],
            'confirm.bon_commande' => ['bon_commande.action'],
            'convert.bon_commande' => ['bon_commande.action'],
            
            // Facture avoir
            'view.facture_avoir' => ['facture_avoir.view'],
            'create.facture_avoir' => ['facture_avoir.create'],
            'edit.facture_avoir' => ['facture_avoir.action'],
            'delete.facture_avoir' => ['facture_avoir.action'],
            
            // Facture vente direct
            'view.facture_vente_direct' => ['facture_vente_direct.view'],
            'create.facture_vente_direct' => ['facture_vente_direct.create'],
            'edit.facture_vente_direct' => ['facture_vente_direct.action'],
            'delete.facture_vente_direct' => ['facture_vente_direct.action'],
            
            // Proforma
            'view.proforma' => ['proforma.view'],
            'create.proforma' => ['proforma.create'],
            'edit.proforma' => ['proforma.action'],
            'delete.proforma' => ['proforma.action'],
            'validate.proforma' => ['proforma.action'],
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
            // Bon de commande
            'view.bon_commande' => ['bon_commande.view'],
            'create.bon_commande' => ['bon_commande.create'],
            'edit.bon_commande' => ['bon_commande.action'],
            'delete.bon_commande' => ['bon_commande.action'],
            'validate.bon_commande' => ['bon_commande.action'],
            'confirm.bon_commande' => ['bon_commande.action'],
            'convert.bon_commande' => ['bon_commande.action'],
            
            // Facture avoir
            'view.facture_avoir' => ['facture_avoir.view'],
            'create.facture_avoir' => ['facture_avoir.create'],
            'edit.facture_avoir' => ['facture_avoir.action'],
            'delete.facture_avoir' => ['facture_avoir.action'],
            
            // Facture vente direct
            'view.facture_vente_direct' => ['facture_vente_direct.view'],
            'create.facture_vente_direct' => ['facture_vente_direct.create'],
            'edit.facture_vente_direct' => ['facture_vente_direct.action'],
            'delete.facture_vente_direct' => ['facture_vente_direct.action'],
            
            // Proforma
            'view.proforma' => ['proforma.view'],
            'create.proforma' => ['proforma.create'],
            'edit.proforma' => ['proforma.action'],
            'delete.proforma' => ['proforma.action'],
            'validate.proforma' => ['proforma.action'],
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
            // Bon de commande
            'view.bon_commande',
            'create.bon_commande',
            'edit.bon_commande',
            'delete.bon_commande',
            'validate.bon_commande',
            'confirm.bon_commande',
            'convert.bon_commande',
            
            // Facture avoir
            'view.facture_avoir',
            'create.facture_avoir',
            'edit.facture_avoir',
            'delete.facture_avoir',
            
            // Facture vente direct
            'view.facture_vente_direct',
            'create.facture_vente_direct',
            'edit.facture_vente_direct',
            'delete.facture_vente_direct',
            
            // Proforma
            'view.proforma',
            'create.proforma',
            'edit.proforma',
            'delete.proforma',
            'validate.proforma',
        ];

        foreach ($oldPermissions as $permissionName) {
            $permission = DB::table('permissions')->where('name', $permissionName)->first();
            
            if ($permission) {
                $permissionId = $permission->id;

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
        // Cette migration ne peut pas être facilement inversée
        // car elle supprime définitivement des permissions
    }
};
