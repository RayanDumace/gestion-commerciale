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
        // Mettre à jour les métadonnées des permissions parametre_reseau
        $permissions = DB::table('permissions')
            ->where('resource', 'parametre_reseau')
            ->get();

        foreach ($permissions as $permission) {
            $metadata = [
                'category' => 'Paramétrage',
                'subcategory' => 'Paramètre réseau',
                'menu_path' => 'Paramétrage > Paramètre réseau > ' . $permission->display_name,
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
        // Remettre les métadonnées à null (permission directe)
        $permissions = DB::table('permissions')
            ->where('resource', 'parametre_reseau')
            ->get();

        foreach ($permissions as $permission) {
            $metadata = [
                'category' => 'Paramétrage',
                'subcategory' => null,
                'menu_path' => 'Paramétrage > ' . $permission->display_name,
            ];

            DB::table('permissions')
                ->where('id', $permission->id)
                ->update([
                    'metadata' => json_encode($metadata),
                    'updated_at' => now(),
                ]);
        }
    }
};
