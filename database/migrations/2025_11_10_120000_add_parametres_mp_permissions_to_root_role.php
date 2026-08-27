<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $roleId = DB::table('roles')
            ->where('name', 'super_admin')
            ->value('id');

        if (! $roleId) {
            return;
        }

        $permissionNames = [
            'view.parametres_comptables_mp',
            'create.parametres_comptables_mp',
            'edit.parametres_comptables_mp',
            'delete.parametres_comptables_mp',
        ];

        $permissionIds = DB::table('permissions')
            ->whereIn('name', $permissionNames)
            ->pluck('id');

        foreach ($permissionIds as $permissionId) {
            $exists = DB::table('role_permissions')
                ->where('role_id', $roleId)
                ->where('permission_id', $permissionId)
                ->exists();

            if (! $exists) {
                DB::table('role_permissions')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                    'granted' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        $roleId = DB::table('roles')
            ->where('name', 'super_admin')
            ->value('id');

        if (! $roleId) {
            return;
        }

        $permissionIds = DB::table('permissions')
            ->whereIn('name', [
                'view.parametres_comptables_mp',
                'create.parametres_comptables_mp',
                'edit.parametres_comptables_mp',
                'delete.parametres_comptables_mp',
            ])
            ->pluck('id');

        DB::table('role_permissions')
            ->where('role_id', $roleId)
            ->whereIn('permission_id', $permissionIds)
            ->delete();
    }
};
