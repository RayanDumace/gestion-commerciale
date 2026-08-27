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
        $exists = DB::table('permissions')->where('name', 'manage.billing_formats')->exists();
        if (! $exists) {
            DB::table('permissions')->insert([
                'name' => 'manage.billing_formats',
                'display_name' => 'Format de facturation',
                'module' => 'gestion_commerciale',
                'action' => 'manage',
                'resource' => 'billing_formats',
                'description' => 'Permet de gérer les formats d\'impression des factures et tickets (A4, ticket 80mm, 58mm, reçu bancaire, etc.)',
                'metadata' => json_encode([
                    'module' => 'gestion_commerciale',
                    'category' => 'Gestion Commerciale',
                    'subcategory' => 'Paramètres facturation',
                    'type' => 'manage',
                    'menu_path' => 'Gestion Commerciale > Paramètres facturation > Format de facturation',
                ]),
                'is_system' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $permissionId = DB::table('permissions')->where('name', 'manage.billing_formats')->value('id');
        $superAdminRoleId = DB::table('roles')->where('name', 'super_admin')->value('id');
        if ($permissionId && $superAdminRoleId && DB::table('role_permissions')->where('role_id', $superAdminRoleId)->where('permission_id', $permissionId)->doesntExist()) {
            DB::table('role_permissions')->insert([
                'role_id' => $superAdminRoleId,
                'permission_id' => $permissionId,
                'granted' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('name', 'manage.billing_formats')->value('id');
        if ($permissionId) {
            DB::table('role_permissions')->where('permission_id', $permissionId)->delete();
            DB::table('user_permissions')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
    }
};
