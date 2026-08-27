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
        // Mettre à jour les permissions "remise" et "motif_remise" pour les placer dans "Configurations commerciales"
        $permissions = DB::table('permissions')
            ->whereIn('resource', ['remise', 'motif_remise'])
            ->get();

        foreach ($permissions as $permission) {
            $metadata = [
                'category' => 'Paramétrage',
                'subcategory' => 'Configurations commerciales',
                'menu_path' => 'Paramétrage > Configurations commerciales > ' . $permission->display_name,
            ];

            DB::table('permissions')
                ->where('id', $permission->id)
                ->update([
                    'metadata' => json_encode($metadata),
                    'updated_at' => now(),
                ]);
        }

        // Vérifier et corriger toutes les autres permissions du module parametrage qui ont des métadonnées vides
        $allParametragePermissions = DB::table('permissions')
            ->where('module', 'parametrage')
            ->where(function ($query) {
                $query->whereNull('metadata')
                    ->orWhere('metadata', '')
                    ->orWhereRaw('JSON_EXTRACT(metadata, "$.subcategory") IS NULL');
            })
            ->get();

        // Mapping des ressources vers leurs sous-catégories
        $resourceToSubcategory = [
            'villes' => null, // Permission directe
            'agence' => null, // Permission directe
            'parametre_societe' => null, // Permission directe
            'remise' => 'Configurations commerciales',
            'motif_remise' => 'Configurations commerciales',
        ];

        foreach ($allParametragePermissions as $permission) {
            $subCategory = $resourceToSubcategory[$permission->resource] ?? null;
            
            $metadata = [
                'category' => 'Paramétrage',
                'subcategory' => $subCategory,
                'menu_path' => $subCategory
                    ? "Paramétrage > {$subCategory} > {$permission->display_name}"
                    : "Paramétrage > {$permission->display_name}",
            ];

            DB::table('permissions')
                ->where('id', $permission->id)
                ->update([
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
