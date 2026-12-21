<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            [
                'name' => 'view.depreciations',
                'display_name' => 'Suivi des dépréciations',
                'action' => 'view',
                'description' => 'Consulter les constats de dépréciation et leur historique.',
                'menu' => 'Suivi des dépréciations',
            ],
            [
                'name' => 'create.depreciations',
                'display_name' => 'Constater une dépréciation',
                'action' => 'create',
                'description' => 'Créer et modifier des constats de dépréciation.',
                'menu' => 'Constater une dépréciation',
            ],
            [
                'name' => 'validate.depreciations',
                'display_name' => 'Valider une dépréciation',
                'action' => 'validate',
                'description' => 'Valider un constat de dépréciation et générer les écritures comptables.',
                'menu' => 'Suivi des dépréciations',
            ],
            [
                'name' => 'cancel.depreciations',
                'display_name' => 'Annuler une dépréciation',
                'action' => 'cancel',
                'description' => 'Annuler un constat de dépréciation validé ou en brouillon.',
                'menu' => 'Suivi des dépréciations',
            ],
            [
                'name' => 'manage.depreciations',
                'display_name' => 'Paramètres dépréciation',
                'action' => 'manage',
                'description' => 'Gérer les types de dépréciation et les comptes comptables associés.',
                'menu' => 'Paramètres dépréciation',
            ],
        ];

        foreach ($permissions as $permission) {
            $exists = DB::table('permissions')->where('name', $permission['name'])->exists();

            $metadata = [
                'category' => 'Gestion de Stock',
                'subcategory' => 'Dépréciation',
                'menu_path' => 'Gestion de Stock > Dépréciation du stock > '.$permission['menu'],
                'module' => 'gestion_stock',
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
                'module' => 'gestion_stock',
                'action' => $permission['action'],
                'resource' => 'depreciations',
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
    }

    public function down(): void
    {
        DB::table('permissions')->where('resource', 'depreciations')->delete();
    }
};
