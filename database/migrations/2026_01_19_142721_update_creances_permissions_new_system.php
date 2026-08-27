<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Met à jour les permissions des créances selon le nouveau système :
     * - Supprime les permissions obsolètes (create, edit, delete pour gestion_creances)
     * - Supprime view.saisie_regles (obsolète)
     * - Crée view.saisie_creance_manuelle pour "Saisie créance manuelle"
     * - Met à jour view.gestion_creances pour le module gestion_financiere
     */
    public function up(): void
    {
        // 1. Supprimer les permissions obsolètes pour gestion_creances
        $obsoletePermissions = [
            'create.gestion_creances',
            'edit.gestion_creances',
            'delete.gestion_creances',
            'view.saisie_regles', // Obsolète
        ];

        foreach ($obsoletePermissions as $permissionName) {
            // Supprimer les associations dans role_permissions
            $permissionIds = DB::table('permissions')
                ->where('name', $permissionName)
                ->pluck('id');

            if ($permissionIds->isNotEmpty()) {
                DB::table('role_permissions')
                    ->whereIn('permission_id', $permissionIds)
                    ->delete();

                // Supprimer les associations dans user_permissions
                DB::table('user_permissions')
                    ->whereIn('permission_id', $permissionIds)
                    ->delete();

                // Supprimer la permission elle-même
                DB::table('permissions')
                    ->where('name', $permissionName)
                    ->delete();
            }
        }

        // 2. Mettre à jour view.gestion_creances pour le module gestion_financiere
        DB::table('permissions')
            ->where('name', 'view.gestion_creances')
            ->update([
                'module' => 'gestion_financiere',
                'display_name' => 'Gestion des Créances',
                'description' => 'Permet de voir et gérer les créances',
                'metadata' => json_encode([
                    'module' => 'gestion_financiere',
                    'category' => 'Gestion Financière',
                    'subcategory' => 'Créances',
                    'type' => 'view',
                    'menu_path' => 'Gestion Financière > Créances > Gestion des Créances'
                ]),
                'updated_at' => now(),
            ]);

        // 3. Créer la nouvelle permission pour "Saisie créance manuelle"
        $exists = DB::table('permissions')
            ->where('name', 'view.saisie_creance_manuelle')
            ->exists();

        if (!$exists) {
            DB::table('permissions')->insert([
                'name' => 'view.saisie_creance_manuelle',
                'display_name' => 'Saisie créance manuelle',
                'module' => 'gestion_financiere',
                'action' => 'view',
                'resource' => 'saisie_creance_manuelle',
                'description' => 'Permet de saisir manuellement des créances',
                'metadata' => json_encode([
                    'module' => 'gestion_financiere',
                    'category' => 'Gestion Financière',
                    'subcategory' => 'Créances',
                    'type' => 'view',
                    'menu_path' => 'Gestion Financière > Créances > Saisie créance manuelle'
                ]),
                'is_system' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            // Mettre à jour si elle existe déjà
            DB::table('permissions')
                ->where('name', 'view.saisie_creance_manuelle')
                ->update([
                    'module' => 'gestion_financiere',
                    'display_name' => 'Saisie créance manuelle',
                    'description' => 'Permet de saisir manuellement des créances',
                    'metadata' => json_encode([
                        'module' => 'gestion_financiere',
                        'category' => 'Gestion Financière',
                        'subcategory' => 'Créances',
                        'type' => 'view',
                        'menu_path' => 'Gestion Financière > Créances > Saisie créance manuelle'
                    ]),
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Recréer les permissions supprimées (pour rollback)
        $permissions = [
            [
                'name' => 'create.gestion_creances',
                'display_name' => 'Créer Créance',
                'module' => 'commercial',
                'action' => 'create',
                'resource' => 'gestion_creances',
                'description' => 'Permet de créer des créances',
            ],
            [
                'name' => 'edit.gestion_creances',
                'display_name' => 'Modifier Créance',
                'module' => 'commercial',
                'action' => 'edit',
                'resource' => 'gestion_creances',
                'description' => 'Permet de modifier des créances',
            ],
            [
                'name' => 'delete.gestion_creances',
                'display_name' => 'Supprimer Créance',
                'module' => 'commercial',
                'action' => 'delete',
                'resource' => 'gestion_creances',
                'description' => 'Permet de supprimer des créances',
            ],
            [
                'name' => 'view.saisie_regles',
                'display_name' => 'Saisie des règles',
                'module' => 'gestion_financiere',
                'action' => 'view',
                'resource' => 'saisie_regles',
                'description' => 'Permet de voir les règles de saisie',
            ],
        ];

        foreach ($permissions as $permission) {
            $exists = DB::table('permissions')
                ->where('name', $permission['name'])
                ->exists();

            if (!$exists) {
                DB::table('permissions')->insert(array_merge($permission, [
                    'is_system' => true,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }

        // Remettre view.gestion_creances dans le module commercial
        DB::table('permissions')
            ->where('name', 'view.gestion_creances')
            ->update([
                'module' => 'commercial',
                'updated_at' => now(),
            ]);

        // Supprimer view.saisie_creance_manuelle
        $permissionIds = DB::table('permissions')
            ->where('name', 'view.saisie_creance_manuelle')
            ->pluck('id');

        if ($permissionIds->isNotEmpty()) {
            DB::table('role_permissions')
                ->whereIn('permission_id', $permissionIds)
                ->delete();

            DB::table('user_permissions')
                ->whereIn('permission_id', $permissionIds)
                ->delete();

            DB::table('permissions')
                ->where('name', 'view.saisie_creance_manuelle')
                ->delete();
        }
    }
};
