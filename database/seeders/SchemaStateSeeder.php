<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;

/**
 * Réinjecte les données de référence indispensables après le chargement
 * du dump de schéma SQLite (qui ne contient pas les données des migrations).
 */
class SchemaStateSeeder
{
    /** @var list<array{name: string, display_name: string, description: string, level: int}> */
    private array $roles = [
        [
            'name' => 'super_admin',
            'display_name' => 'Super Administrateur',
            'description' => 'Accès total à l’application, gestion des rôles et permissions',
            'level' => 0,
        ],
        [
            'name' => 'logisticien_en_chef',
            'display_name' => 'Logisticien en chef',
            'description' => 'Chef logistique - livraisons/tournées/transporteurs (périmètre agence)',
            'level' => 5,
        ],
        [
            'name' => 'chef_stock',
            'display_name' => 'Chef Stock',
            'description' => 'Chef du module Gestion de Stock (périmètre agence)',
            'level' => 5,
        ],
        [
            'name' => 'chef_finance',
            'display_name' => 'Chef Finance',
            'description' => 'Chef du module Gestion Financière (périmètre agence)',
            'level' => 5,
        ],
        [
            'name' => 'chef_production',
            'display_name' => 'Chef Production',
            'description' => 'Chef du module Gestion de Production (périmètre agence)',
            'level' => 5,
        ],
    ];

    /** @var list<array{name: string, display_name: string, resource: string, action: string, type: string, description: string}> */
    private array $permissions = [
        [
            'name' => 'exploitation.create',
            'display_name' => 'Créer Exploitation',
            'resource' => 'exploitation',
            'action' => 'create',
            'type' => 'create',
            'description' => 'Permet de créer des exploitations et leurs référentiels',
        ],
        [
            'name' => 'exploitation.action',
            'display_name' => 'Actions sur Exploitation',
            'resource' => 'exploitation',
            'action' => 'action',
            'type' => 'action',
            'description' => 'Permet de démarrer, clôturer, annuler et générer des BS d’exploitation',
        ],
        [
            'name' => 'exploitation.view',
            'display_name' => 'Afficher Exploitation',
            'resource' => 'exploitation',
            'action' => 'view',
            'type' => 'view',
            'description' => 'Permet de consulter les exploitations et leur historique',
        ],
        [
            'name' => 'achats.create',
            'display_name' => 'Créer un achat',
            'resource' => 'achats',
            'action' => 'create',
            'type' => 'create',
            'description' => 'Permet de créer des ordres d’achat, des fournisseurs et des réceptions',
        ],
        [
            'name' => 'achats.action',
            'display_name' => 'Actions sur les achats',
            'resource' => 'achats',
            'action' => 'action',
            'type' => 'action',
            'description' => 'Permet de recevoir, payer, annuler et clôturer un ordre d’achat',
        ],
        [
            'name' => 'achats.view',
            'display_name' => 'Afficher les achats',
            'resource' => 'achats',
            'action' => 'view',
            'type' => 'view',
            'description' => 'Permet de consulter les ordres d’achat, fournisseurs, réceptions et créances',
        ],
        [
            'name' => 'achats.valider',
            'display_name' => 'Valider les ordres d’achat',
            'resource' => 'achats',
            'action' => 'valider',
            'type' => 'action',
            'description' => 'Permet de valider ou rejeter un ordre d’achat en attente',
        ],
    ];

    public function run(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('roles') || ! DB::getSchemaBuilder()->hasTable('permissions')) {
            return;
        }

        $now = now();

        foreach ($this->roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['name' => $role['name']],
                [
                    'display_name' => $role['display_name'],
                    'description' => $role['description'],
                    'parent_id' => null,
                    'level' => $role['level'],
                    'is_system' => true,
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        foreach ($this->permissions as $permission) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $permission['name']],
                [
                    'display_name' => $permission['display_name'],
                    'module' => 'gestion_commerciale',
                    'action' => $permission['action'],
                    'resource' => $permission['resource'],
                    'description' => $permission['description'],
                    'metadata' => json_encode([
                        'module' => 'gestion_commerciale',
                        'category' => 'Gestion Commerciale',
                        'subcategory' => ucfirst($permission['resource']),
                        'type' => $permission['type'],
                    ]),
                    'is_system' => true,
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        $roleId = DB::table('roles')->where('name', 'super_admin')->value('id');

        if (! $roleId) {
            return;
        }

        $permissionIds = DB::table('permissions')
            ->whereIn('name', array_column($this->permissions, 'name'))
            ->pluck('id');

        foreach ($permissionIds as $permissionId) {
            DB::table('role_permissions')->updateOrInsert(
                ['role_id' => $roleId, 'permission_id' => $permissionId],
                ['granted' => true, 'updated_at' => $now, 'created_at' => $now]
            );
        }
    }
}
