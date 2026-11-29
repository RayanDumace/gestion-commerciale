<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Replace la permission de suivi dans la sous-catégorie "Livraisons"
     * de "Gestion Commerciale" au lieu des permissions directes.
     */
    public function up(): void
    {
        $permission = DB::table('permissions')
            ->where('name', 'view.suivi_livraisons')
            ->first();

        if (! $permission) {
            return;
        }

        $metadata = json_decode($permission->metadata ?? '{}', true) ?? [];
        $metadata['module'] = 'gestion_commerciale';
        $metadata['category'] = 'Gestion Commerciale';
        $metadata['subcategory'] = 'Livraisons';
        $metadata['type'] = 'view';
        $metadata['menu_path'] = 'Gestion Commerciale > Livraisons > '.$permission->display_name;

        DB::table('permissions')
            ->where('id', $permission->id)
            ->update([
                'module' => 'gestion_commerciale',
                'metadata' => json_encode($metadata),
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        $permission = DB::table('permissions')
            ->where('name', 'view.suivi_livraisons')
            ->first();

        if (! $permission) {
            return;
        }

        $metadata = json_decode($permission->metadata ?? '{}', true) ?? [];
        unset($metadata['module'], $metadata['category'], $metadata['subcategory'], $metadata['type'], $metadata['menu_path']);

        DB::table('permissions')
            ->where('id', $permission->id)
            ->update([
                'module' => 'vente',
                'metadata' => $metadata === [] ? null : json_encode($metadata),
                'updated_at' => now(),
            ]);
    }
};
