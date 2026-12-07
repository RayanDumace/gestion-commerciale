<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Déplace les permissions de conditionnement du module Paramétrage
     * vers Gestion de Stock > Paramètre stock.
     */
    public function up(): void
    {
        $this->mettreAJourPermissions('gestion_stock', 'Gestion de Stock', 'Paramètre stock');
    }

    public function down(): void
    {
        $this->mettreAJourPermissions('parametrage', 'Paramétrage', 'Configurations de stocks');
    }

    private function mettreAJourPermissions(string $module, string $categorie, string $sousCategorie): void
    {
        $permissions = DB::table('permissions')
            ->where('resource', 'conditionnement')
            ->orWhere('name', 'like', '%.conditionnement')
            ->get();

        foreach ($permissions as $permission) {
            $metadata = [];

            if (is_string($permission->metadata)) {
                $metadata = json_decode($permission->metadata, true) ?? [];
            } elseif (is_array($permission->metadata)) {
                $metadata = $permission->metadata;
            }

            $metadata['module'] = $module;
            $metadata['category'] = $categorie;
            $metadata['subcategory'] = $sousCategorie;
            $metadata['type'] = $permission->action ?? explode('.', (string) $permission->name)[0];
            $metadata['menu_path'] = "{$categorie} > {$sousCategorie} > {$permission->display_name}";

            DB::table('permissions')
                ->where('id', $permission->id)
                ->update([
                    'module' => $module,
                    'metadata' => json_encode($metadata),
                    'updated_at' => now(),
                ]);
        }
    }
};
