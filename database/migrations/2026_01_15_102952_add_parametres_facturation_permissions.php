<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Ajoute les permissions pour la section "Paramètres facturation" 
     * dans le module "Gestion Commerciale"
     */
    public function up(): void
    {
        $permissions = [
            [
                'name' => 'view.parametres_facturation',
                'display_name' => 'Paramètres facturation',
                'module' => 'gestion_commerciale',
                'action' => 'view',
                'resource' => 'parametres_facturation',
                'description' => 'Permet de voir les paramètres de facturation (HT/TTC)',
                'metadata' => json_encode([
                    'module' => 'gestion_commerciale',
                    'category' => 'Gestion Commerciale',
                    'subcategory' => 'Paramètres facturation',
                    'type' => 'view',
                    'menu_path' => 'Gestion Commerciale > Paramètres facturation > Paramètres facturation'
                ]),
                'is_system' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($permissions as $permission) {
            $exists = DB::table('permissions')->where('name', $permission['name'])->exists();
            
            if (!$exists) {
                DB::table('permissions')->insert($permission);
            } else {
                // Mettre à jour les métadonnées si la permission existe déjà
                DB::table('permissions')
                    ->where('name', $permission['name'])
                    ->update([
                        'module' => $permission['module'],
                        'metadata' => $permission['metadata'],
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissionNames = [
            'view.parametres_facturation',
        ];

        foreach ($permissionNames as $permissionName) {
            $permissionId = DB::table('permissions')->where('name', $permissionName)->value('id');
            
            if ($permissionId) {
                // Supprimer les associations dans role_permissions
                DB::table('role_permissions')->where('permission_id', $permissionId)->delete();
                
                // Supprimer les associations dans user_permissions
                DB::table('user_permissions')->where('permission_id', $permissionId)->delete();
                
                // Supprimer la permission elle-même
                DB::table('permissions')->where('id', $permissionId)->delete();
            }
        }
    }
};
