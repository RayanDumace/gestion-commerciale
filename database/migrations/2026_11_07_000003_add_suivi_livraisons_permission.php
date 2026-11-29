<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Ajoute la permission dédiée au module de suivi de livraison (livreur)
     * et crée le rôle système "livreur".
     */
    public function up(): void
    {
        $now = now();

        DB::table('permissions')->updateOrInsert(
            ['name' => 'view.suivi_livraisons'],
            [
                'display_name' => 'Voir le suivi de livraison',
                'module' => 'gestion_commerciale',
                'action' => 'view',
                'resource' => 'suivi_livraisons',
                'description' => 'Accès au module de suivi utilisé par les livreurs',
                'metadata' => json_encode([
                    'module' => 'gestion_commerciale',
                    'category' => 'Gestion Commerciale',
                    'subcategory' => 'Livraisons',
                    'type' => 'view',
                    'menu_path' => 'Gestion Commerciale > Livraisons > Voir le suivi de livraison',
                ]),
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table('roles')->updateOrInsert(
            ['name' => 'livreur'],
            [
                'display_name' => 'Livreur',
                'description' => 'Transporteur disposant d\'un compte de connexion et de ses livraisons',
                'level' => 10,
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $permissionId = DB::table('permissions')->where('name', 'view.suivi_livraisons')->value('id');
        $roleId = DB::table('roles')->where('name', 'livreur')->value('id');

        if ($permissionId && $roleId) {
            DB::table('role_permissions')->updateOrInsert(
                ['role_id' => $roleId, 'permission_id' => $permissionId],
                ['granted' => true, 'created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('name', 'view.suivi_livraisons')->value('id');
        $roleId = DB::table('roles')->where('name', 'livreur')->value('id');

        if ($permissionId) {
            DB::table('role_permissions')->where('permission_id', $permissionId)->delete();
            DB::table('user_permissions')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }

        if ($roleId) {
            DB::table('user_roles')->where('role_id', $roleId)->delete();
            DB::table('roles')->where('id', $roleId)->delete();
        }
    }
};
