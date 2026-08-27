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
        // Ajouter les permissions pour la liste des mouvements entrée/sortie
        $permissions = [
            [
                'name' => 'view.liste_mouvement_entree_sortie',
                'display_name' => 'Voir Liste mouvement entrée/sortie',
                'description' => 'Voir la liste des mouvements d\'entrée et de sortie de stock',
                'module' => 'Gestion de Stock',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'export.liste_mouvement_entree_sortie',
                'display_name' => 'Exporter Liste mouvement entrée/sortie',
                'description' => 'Exporter la liste des mouvements d\'entrée et de sortie',
                'module' => 'Gestion de Stock',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($permissions as $permission) {
            // Vérifier si la permission n'existe pas déjà
            $exists = DB::table('permissions')->where('name', $permission['name'])->exists();
            if (!$exists) {
                DB::table('permissions')->insert($permission);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Supprimer les permissions
        DB::table('permissions')->whereIn('name', [
            'view.liste_mouvement_entree_sortie',
            'export.liste_mouvement_entree_sortie',
        ])->delete();
    }
};
