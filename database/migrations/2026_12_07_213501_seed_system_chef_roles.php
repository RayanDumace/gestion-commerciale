<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions')) {
            return;
        }

        $now = now();

        $roles = [
            [
                'name' => 'logisticien_en_chef',
                'display_name' => 'Logisticien en chef',
                'description' => 'Chef logistique - livraisons/tournées/transporteurs (périmètre agence).',
            ],
            [
                'name' => 'chef_stock',
                'display_name' => 'Chef Stock',
                'description' => 'Chef du module Gestion de Stock (périmètre agence).',
            ],
            [
                'name' => 'chef_finance',
                'display_name' => 'Chef Finance',
                'description' => 'Chef du module Gestion Financière (périmètre agence).',
            ],
            [
                'name' => 'chef_production',
                'display_name' => 'Chef Production',
                'description' => 'Chef du module Gestion de Production (périmètre agence).',
            ],
        ];

        foreach ($roles as $role) {
            $existing = DB::table('roles')->where('name', $role['name'])->first();

            if ($existing) {
                DB::table('roles')->where('id', $existing->id)->update([
                    'display_name' => $role['display_name'],
                    'description' => $role['description'],
                    'is_system' => true,
                    'is_active' => true,
                    'updated_at' => $now,
                ]);
            } else {
                $payload = [
                    'name' => $role['name'],
                    'display_name' => $role['display_name'],
                    'description' => $role['description'],
                    'is_system' => true,
                    'is_active' => true,
                    'level' => 5,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (Schema::hasColumn('roles', 'uuid')) {
                    $payload['uuid'] = (string) Str::uuid();
                }

                DB::table('roles')->insert($payload);
            }
        }

        $this->syncRolePermissionsByNames('logisticien_en_chef', [
            'view.gestion_livraisons',
            'view.transporteurs',
            'view.suivi_livraisons',
        ], $now);

        $this->syncRolePermissionsByModule('chef_stock', 'gestion_stock', $now);
        $this->syncRolePermissionsByModule('chef_finance', 'gestion_financiere', $now);
        $this->syncRolePermissionsByModule('chef_production', 'gestion_production', $now);
        $this->syncRolePermissionsByModule('chef_commercial', 'gestion_commerciale', $now);
    }

    public function down(): void
    {
        // Données de référence : pas de suppression automatique.
    }

    /**
     * @param  list<string>  $permissionNames
     */
    private function syncRolePermissionsByNames(string $roleName, array $permissionNames, mixed $now): void
    {
        $role = DB::table('roles')->where('name', $roleName)->first();
        if (! $role) {
            return;
        }

        $permissions = DB::table('permissions')->whereIn('name', $permissionNames)->get();
        $this->attachPermissions($role, $permissions, $now);
    }

    private function syncRolePermissionsByModule(string $roleName, string $module, mixed $now): void
    {
        $role = DB::table('roles')->where('name', $roleName)->first();
        if (! $role) {
            return;
        }

        $permissions = DB::table('permissions')->where('module', $module)->get();
        $this->attachPermissions($role, $permissions, $now);
    }

    private function attachPermissions(object $role, iterable $permissions, mixed $now): void
    {
        if (! Schema::hasTable('role_permissions')) {
            return;
        }

        foreach ($permissions as $permission) {
            $exists = DB::table('role_permissions')
                ->where('role_id', $role->id)
                ->where('permission_id', $permission->id)
                ->exists();

            if ($exists) {
                continue;
            }

            $payload = [
                'role_id' => $role->id,
                'permission_id' => $permission->id,
                'granted' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (Schema::hasColumn('role_permissions', 'uuid')) {
                $payload['uuid'] = (string) Str::uuid();
            }
            if (Schema::hasColumn('role_permissions', 'role_uuid')) {
                $payload['role_uuid'] = $role->uuid ?? null;
            }
            if (Schema::hasColumn('role_permissions', 'permission_uuid')) {
                $payload['permission_uuid'] = $permission->uuid ?? null;
            }

            DB::table('role_permissions')->insert($payload);
        }
    }
};
