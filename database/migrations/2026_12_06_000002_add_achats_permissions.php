<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** @var list<array{name: string, display_name: string, action: string, type: string, description: string}> */
    private array $permissions = [
        [
            'name' => 'achats.create',
            'display_name' => 'Créer un achat',
            'action' => 'create',
            'type' => 'create',
            'description' => 'Permet de créer des ordres d’achat, des fournisseurs et des réceptions',
        ],
        [
            'name' => 'achats.action',
            'display_name' => 'Actions sur les achats',
            'action' => 'action',
            'type' => 'action',
            'description' => 'Permet de recevoir, payer, annuler et clôturer un ordre d’achat',
        ],
        [
            'name' => 'achats.view',
            'display_name' => 'Afficher les achats',
            'action' => 'view',
            'type' => 'view',
            'description' => 'Permet de consulter les ordres d’achat, fournisseurs, réceptions et créances',
        ],
        [
            'name' => 'achats.valider',
            'display_name' => 'Valider les ordres d’achat',
            'action' => 'valider',
            'type' => 'action',
            'description' => 'Permet de valider ou rejeter un ordre d’achat en attente',
        ],
    ];

    public function up(): void
    {
        $now = now();

        foreach ($this->permissions as $permission) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $permission['name']],
                [
                    'display_name' => $permission['display_name'],
                    'module' => 'gestion_commerciale',
                    'action' => $permission['action'],
                    'resource' => 'achats',
                    'description' => $permission['description'],
                    'metadata' => json_encode([
                        'module' => 'gestion_commerciale',
                        'category' => 'Gestion Commerciale',
                        'subcategory' => 'Achats',
                        'type' => $permission['type'],
                    ]),
                    'is_system' => true,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        $roleId = DB::table('roles')->where('name', 'super_admin')->value('id');

        if (! $roleId) {
            return;
        }

        foreach ($this->permissions as $permission) {
            $permissionId = DB::table('permissions')->where('name', $permission['name'])->value('id');

            if (! $permissionId) {
                continue;
            }

            DB::table('role_permissions')->updateOrInsert(
                ['role_id' => $roleId, 'permission_id' => $permissionId],
                ['granted' => true, 'created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    public function down(): void
    {
        $names = array_column($this->permissions, 'name');
        $ids = DB::table('permissions')->whereIn('name', $names)->pluck('id');

        if ($ids->isNotEmpty()) {
            DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('user_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }
};
