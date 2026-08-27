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
        // Ajouter la permission pour la liste des inventaires
        $permission = [
            'name' => 'view.liste_inventaires',
            'display_name' => 'Voir Liste inventaires',
            'description' => 'Voir la liste des inventaires physiques réalisés',
            'module' => 'Gestion de Stock',
            'action' => 'view',
            'resource' => 'liste_inventaires',
            'is_system' => false,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // Vérifier si la permission n'existe pas déjà
        $exists = DB::table('permissions')->where('name', $permission['name'])->exists();
        if (!$exists) {
            DB::table('permissions')->insert($permission);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Supprimer la permission
        DB::table('permissions')->where('name', 'view.liste_inventaires')->delete();
    }
};
