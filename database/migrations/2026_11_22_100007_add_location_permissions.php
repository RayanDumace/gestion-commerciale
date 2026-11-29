<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            ['name' => 'location.create', 'display_name' => 'Créer Location', 'action' => 'create', 'type' => 'create', 'description' => 'Permet de créer des locations'],
            ['name' => 'location.action', 'display_name' => 'Actions sur Location', 'action' => 'action', 'type' => 'action', 'description' => 'Permet de modifier, valider, annuler et gérer les locations'],
            ['name' => 'location.view', 'display_name' => 'Afficher Location', 'action' => 'view', 'type' => 'view', 'description' => 'Permet d\'afficher les locations'],
            ['name' => 'location.validate', 'display_name' => 'Valider Location', 'action' => 'validate', 'type' => 'action', 'description' => 'Permet de valider une location'],
            ['name' => 'location.cancel', 'display_name' => 'Annuler Location', 'action' => 'cancel', 'type' => 'action', 'description' => 'Permet d\'annuler une location'],
            ['name' => 'location.return.create', 'display_name' => 'Créer retour Location', 'action' => 'create', 'type' => 'action', 'description' => 'Permet de créer un bordereau de retour location'],
            ['name' => 'location.return.action', 'display_name' => 'Actions retour Location', 'action' => 'action', 'type' => 'action', 'description' => 'Permet de gérer les retours de location'],
            ['name' => 'location.extension.create', 'display_name' => 'Créer prolongation Location', 'action' => 'create', 'type' => 'action', 'description' => 'Permet de créer une prorogation ou un avenant de location'],
            ['name' => 'location.anomaly.invoice', 'display_name' => 'Facturer anomalie Location', 'action' => 'action', 'type' => 'action', 'description' => 'Permet de générer une facture d\'anomalie pour une location'],
            ['name' => 'location.caution.manage', 'display_name' => 'Gérer caution Location', 'action' => 'action', 'type' => 'action', 'description' => 'Permet de gérer les cautions de location'],
        ];

        foreach ($permissions as $permission) {
            $exists = DB::table('permissions')->where('name', $permission['name'])->exists();
            if ($exists) {
                continue;
            }

            DB::table('permissions')->insert([
                'name' => $permission['name'],
                'display_name' => $permission['display_name'],
                'module' => 'gestion_commerciale',
                'action' => $permission['action'],
                'resource' => 'location',
                'description' => $permission['description'],
                'metadata' => json_encode([
                    'module' => 'gestion_commerciale',
                    'category' => 'Gestion Commerciale',
                    'subcategory' => 'Location',
                    'type' => $permission['type'],
                ]),
                'is_system' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $names = [
            'location.create', 'location.action', 'location.view',
            'location.validate', 'location.cancel',
            'location.return.create', 'location.return.action',
            'location.extension.create', 'location.anomaly.invoice', 'location.caution.manage',
        ];

        $ids = DB::table('permissions')->whereIn('name', $names)->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('user_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }
};
