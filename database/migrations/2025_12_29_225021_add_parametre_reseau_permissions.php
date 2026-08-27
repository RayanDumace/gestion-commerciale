<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Vérifier si les permissions existent déjà
        $existingPermissions = DB::table('permissions')
            ->where('resource', 'parametre_reseau')
            ->pluck('name')
            ->toArray();

        $permissions = [
            [
                'name' => 'view.parametre_reseau',
                'display_name' => 'Paramètre réseau',
                'module' => 'parametrage',
                'action' => 'view',
                'resource' => 'parametre_reseau',
                'description' => 'Permet d\'accéder à la configuration de la base de données (SQLite/MySQL)',
                'metadata' => json_encode([
                    'category' => 'Paramétrage',
                    'subcategory' => 'Paramètre réseau',
                    'menu_path' => 'Paramétrage > Paramètre réseau > Paramètre réseau',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'edit.parametre_reseau',
                'display_name' => 'Modifier Paramètre réseau',
                'module' => 'parametrage',
                'action' => 'edit',
                'resource' => 'parametre_reseau',
                'description' => 'Permet de modifier la configuration de la base de données',
                'metadata' => json_encode([
                    'category' => 'Paramétrage',
                    'subcategory' => 'Paramètre réseau',
                    'menu_path' => 'Paramétrage > Paramètre réseau > Modifier Paramètre réseau',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($permissions as $permission) {
            // Insérer seulement si la permission n'existe pas déjà
            if (!in_array($permission['name'], $existingPermissions)) {
                DB::table('permissions')->insert($permission);
            } else {
                // Mettre à jour les métadonnées si la permission existe déjà
                $existingPermission = DB::table('permissions')
                    ->where('name', $permission['name'])
                    ->first();
                
                if ($existingPermission) {
                    DB::table('permissions')
                        ->where('id', $existingPermission->id)
                        ->update([
                            'metadata' => $permission['metadata'],
                            'updated_at' => now(),
                        ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Supprimer les permissions créées
        DB::table('permissions')
            ->where('resource', 'parametre_reseau')
            ->delete();
    }
};
