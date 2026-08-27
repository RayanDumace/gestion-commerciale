<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            ['name' => 'view.stock_follow', 'display_name' => 'Voir Suivi des articles', 'module' => 'stock', 'action' => 'view', 'resource' => 'stock_follow', 'description' => 'Permet de voir le suivi des mouvements par article'],
            ['name' => 'export.stock_follow', 'display_name' => 'Exporter Suivi des articles (PDF)', 'module' => 'stock', 'action' => 'export', 'resource' => 'stock_follow', 'description' => 'Permet d\'exporter le rapport PDF du suivi des articles'],
        ];

        foreach ($permissions as $p) {
            if (DB::table('permissions')->where('name', $p['name'])->doesntExist()) {
                DB::table('permissions')->insert(array_merge($p, [
                    'is_system' => true,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }

        $roleIds = DB::table('roles')->pluck('id', 'name');
        $viewId = DB::table('permissions')->where('name', 'view.stock_follow')->value('id');
        $exportId = DB::table('permissions')->where('name', 'export.stock_follow')->value('id');
        if (! $viewId || ! $exportId) {
            return;
        }

        $rolesWithView = ['super_admin', 'magasinier', 'magasinier_standard', 'magasinier_senior', 'superviseur_magasinier'];
        foreach ($rolesWithView as $roleName) {
            $roleId = $roleIds[$roleName] ?? null;
            if ($roleId && DB::table('role_permissions')->where('role_id', $roleId)->where('permission_id', $viewId)->doesntExist()) {
                DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $viewId, 'granted' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        $rolesWithExport = ['super_admin', 'superviseur_magasinier'];
        foreach ($rolesWithExport as $roleName) {
            $roleId = $roleIds[$roleName] ?? null;
            if ($roleId && DB::table('role_permissions')->where('role_id', $roleId)->where('permission_id', $exportId)->doesntExist()) {
                DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $exportId, 'granted' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('name', ['view.stock_follow', 'export.stock_follow'])->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
        }
        DB::table('permissions')->whereIn('name', ['view.stock_follow', 'export.stock_follow'])->delete();
    }
};
