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
        // Vérifier si la permission n'existe pas déjà
        $permissionExists = DB::table('permissions')
            ->where('name', 'view.import_mapping')
            ->exists();

        if (!$permissionExists) {
            DB::table('permissions')->insert([
                'name' => 'view.import_mapping',
                'display_name' => 'Voir Correction des mappings d\'import',
                'description' => 'Permet d\'accéder à l\'interface de correction des mappings de dépendances circulaires après l\'import',
                'module' => 'utilitaires',
                'action' => 'view',
                'resource' => 'import_mapping',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Donner cette permission au super admin (si le rôle existe)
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
        // Supprimer la permission des rôles
        $permission = DB::table('permissions')->where('name', 'view.import_mapping')->first();
        if ($permission) {
            DB::table('role_permissions')
                ->where('permission_id', $permission->id)
                ->delete();
        }

        // Supprimer la permission
        DB::table('permissions')
            ->where('name', 'view.import_mapping')
            ->delete();
    }
};
