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
        // Corriger les métadonnées des permissions liste_mouvement_entree_sortie
        $permissions = DB::table('permissions')
            ->whereIn('name', ['view.liste_mouvement_entree_sortie', 'export.liste_mouvement_entree_sortie'])
            ->get();

        foreach ($permissions as $permission) {
            $metadata = [
                'category' => 'Gestion de Stock',
                'subcategory' => 'Mouvements',
                'menu_path' => 'Gestion de Stock > Mouvements > ' . $permission->display_name,
            ];

            DB::table('permissions')
                ->where('id', $permission->id)
                ->update([
                    'module' => 'gestion_stock',
                    'resource' => 'liste_mouvement_entree_sortie',
                    'metadata' => json_encode($metadata),
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Ne peut pas être inversé facilement
    }
};
