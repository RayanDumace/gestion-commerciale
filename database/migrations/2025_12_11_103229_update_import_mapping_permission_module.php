<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Vérifier si la permission existe et mettre à jour son module
        $permission = DB::table('permissions')->where('name', 'view.import_mapping')->first();
        
        if ($permission) {
            // Mettre à jour le module vers 'utilitaires'
            DB::table('permissions')
                ->where('name', 'view.import_mapping')
                ->update([
                    'module' => 'utilitaires',
                    'updated_at' => now(),
                ]);
        } else {
            // Créer la permission si elle n'existe pas
            DB::table('permissions')->insert([
                'name' => 'view.import_mapping',
                'display_name' => 'Voir Correction des mappings d\'import',
                'description' => 'Permet d\'accéder à l\'interface de correction des mappings de dépendances circulaires après l\'import',
                'module' => 'utilitaires',
                'action' => 'view',
                'resource' => 'import_mapping',
                'is_system' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // S'assurer que la permission est assignée au super admin
        $superAdminRole = DB::table('roles')->where('name', 'super_admin')->first();
        if ($superAdminRole) {
            $permission = DB::table('permissions')->where('name', 'view.import_mapping')->first();
            if ($permission) {
                $rolePermissionExists = DB::table('role_permissions')
                    ->where('role_id', $superAdminRole->id)
                    ->where('permission_id', $permission->id)
                    ->exists();

                if (!$rolePermissionExists) {
                    DB::table('role_permissions')->insert([
                        'role_id' => $superAdminRole->id,
                        'permission_id' => $permission->id,
                        'granted' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Optionnel : remettre le module à 'parametrage' si besoin
        DB::table('permissions')
            ->where('name', 'view.import_mapping')
            ->update([
                'module' => 'parametrage',
                'updated_at' => now(),
            ]);
    }
};
