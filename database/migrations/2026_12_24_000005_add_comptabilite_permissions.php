<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * @var array<int, array{name: string, display_name: string, action: string, description: string}>
     */
    private array $permissions = [
        [
            'name' => 'consulter.comptabilite',
            'display_name' => 'Consulter la comptabilité',
            'action' => 'consulter',
            'description' => 'Consulter le journal, le grand-livre, la balance et les états comptables.',
        ],
        [
            'name' => 'saisir.ecritures_comptables',
            'display_name' => 'Saisir des écritures comptables',
            'action' => 'saisir',
            'description' => 'Créer et modifier des écritures comptables en brouillon.',
        ],
        [
            'name' => 'valider.ecritures_comptables',
            'display_name' => 'Valider les écritures comptables',
            'action' => 'valider',
            'description' => 'Valider définitivement une écriture comptable (opération irréversible).',
        ],
        [
            'name' => 'cloturer.periodes_comptables',
            'display_name' => 'Clôturer les périodes comptables',
            'action' => 'cloturer',
            'description' => 'Clôturer et verrouiller les périodes et exercices comptables.',
        ],
        [
            'name' => 'administrer.comptabilite',
            'display_name' => 'Administrer la comptabilité',
            'action' => 'administrer',
            'description' => 'Gérer les paramètres comptables et les réouvertures exceptionnelles.',
        ],
    ];

    public function up(): void
    {
        foreach ($this->permissions as $permission) {
            $exists = DB::table('permissions')->where('name', $permission['name'])->exists();
            $metadata = [
                'category' => 'Gestion Financière',
                'subcategory' => 'Comptabilité',
                'menu_path' => 'Gestion Financière > Comptabilité > '.$permission['display_name'],
                'module' => 'gestion_financiere',
                'type' => $permission['action'],
            ];

            if ($exists) {
                DB::table('permissions')->where('name', $permission['name'])->update([
                    'metadata' => json_encode($metadata),
                    'updated_at' => now(),
                ]);

                continue;
            }

            $attributes = [
                'name' => $permission['name'],
                'display_name' => $permission['display_name'],
                'module' => 'gestion_financiere',
                'action' => $permission['action'],
                'resource' => 'comptabilite',
                'description' => $permission['description'],
                'is_system' => false,
                'is_active' => true,
                'metadata' => json_encode($metadata),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('permissions', 'uuid')) {
                $attributes['uuid'] = (string) Str::uuid();
            }

            DB::table('permissions')->insert($attributes);
        }

        $this->attribuerPermissions();
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')
            ->whereIn('name', array_column($this->permissions, 'name'))
            ->pluck('id')
            ->all();

        if ($permissionIds !== []) {
            DB::table('role_permissions')->whereIn('permission_id', $permissionIds)->delete();
            DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        }
    }

    private function attribuerPermissions(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('role_permissions')) {
            return;
        }

        $superAdminId = DB::table('roles')->where('name', 'super_admin')->value('id');
        $roleIdsParPermission = [];

        foreach ($this->permissions as $permission) {
            if ($superAdminId) {
                $roleIdsParPermission[$permission['name']][] = (int) $superAdminId;
            }
        }

        $permissionsSources = [
            'consulter.comptabilite' => ['view.ecritures_comptables'],
            'saisir.ecritures_comptables' => ['create.ecritures_comptables'],
        ];

        foreach ($permissionsSources as $cible => $sources) {
            $sourceIds = DB::table('permissions')->whereIn('name', $sources)->pluck('id')->all();

            if ($sourceIds === []) {
                continue;
            }

            $roles = DB::table('role_permissions')
                ->whereIn('permission_id', $sourceIds)
                ->where('granted', true)
                ->pluck('role_id')
                ->all();

            $roleIdsParPermission[$cible] = array_values(array_unique(array_merge(
                $roleIdsParPermission[$cible] ?? [],
                array_map('intval', $roles)
            )));
        }

        foreach ($roleIdsParPermission as $permissionName => $roleIds) {
            $permission = DB::table('permissions')->where('name', $permissionName)->first();

            if (! $permission) {
                continue;
            }

            foreach ($roleIds as $roleId) {
                $exists = DB::table('role_permissions')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permission->id)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $role = DB::table('roles')->where('id', $roleId)->first();
                $attributes = [
                    'role_id' => $roleId,
                    'permission_id' => $permission->id,
                    'granted' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (Schema::hasColumn('role_permissions', 'uuid')) {
                    $attributes['uuid'] = (string) Str::uuid();
                }
                if (Schema::hasColumn('role_permissions', 'role_uuid')) {
                    $attributes['role_uuid'] = $role->uuid ?? null;
                }
                if (Schema::hasColumn('role_permissions', 'permission_uuid')) {
                    $attributes['permission_uuid'] = $permission->uuid ?? null;
                }

                DB::table('role_permissions')->insert($attributes);
            }
        }
    }
};
