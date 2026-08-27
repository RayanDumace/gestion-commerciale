<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Corriger toutes les permissions qui ont module = 'stock' pour qu'elles aient module = 'gestion_stock'
        // et s'assurer que leurs métadonnées sont cohérentes
        $this->fixStockModulePermissions();

        // 2. Identifier et supprimer les permissions obsolètes qui ont des modules différents
        // mais le même nom de catégorie "Gestion de Stock" dans les métadonnées
        $this->removeObsoleteStockPermissions();

        // 3. S'assurer que toutes les permissions avec category = 'Gestion de Stock' ont module = 'gestion_stock'
        $this->ensureConsistentStockPermissions();
    }

    /**
     * Corriger les permissions avec module = 'stock' pour qu'elles aient module = 'gestion_stock'
     */
    private function fixStockModulePermissions(): void
    {
        // Récupérer toutes les permissions avec module = 'stock'
        $permissions = DB::table('permissions')
            ->where('module', 'stock')
            ->get();

        foreach ($permissions as $permission) {
            $metadata = json_decode($permission->metadata ?? '{}', true);
            
            // Toujours corriger le module de 'stock' vers 'gestion_stock'
            // et mettre à jour les métadonnées si nécessaire
            if (!isset($metadata['module']) || $metadata['module'] !== 'gestion_stock') {
                $metadata['module'] = 'gestion_stock';
            }
            
            // Si la catégorie n'est pas définie, l'ajouter
            if (!isset($metadata['category'])) {
                $metadata['category'] = 'Gestion de Stock';
            }
            
            DB::table('permissions')
                ->where('id', $permission->id)
                ->update([
                    'module' => 'gestion_stock',
                    'metadata' => json_encode($metadata),
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * Supprimer les permissions obsolètes qui ont des modules différents mais le même nom de catégorie
     */
    private function removeObsoleteStockPermissions(): void
    {
        // Récupérer toutes les permissions qui ont "Gestion de Stock" dans les métadonnées
        $allPermissions = DB::table('permissions')->get();
        $obsoletePermissionIds = [];

        foreach ($allPermissions as $permission) {
            $metadata = json_decode($permission->metadata ?? '{}', true);
            
            // Si la catégorie est "Gestion de Stock" mais le module n'est pas "gestion_stock"
            if (isset($metadata['category']) && $metadata['category'] === 'Gestion de Stock') {
                if ($permission->module !== 'gestion_stock') {
                    // C'est une permission obsolète
                    $obsoletePermissionIds[] = $permission->id;
                }
            }
        }

        // Supprimer les permissions obsolètes et leurs relations
        if (!empty($obsoletePermissionIds)) {
            // Supprimer les relations dans role_permissions
            DB::table('role_permissions')
                ->whereIn('permission_id', $obsoletePermissionIds)
                ->delete();

            // Supprimer les relations dans user_permissions
            DB::table('user_permissions')
                ->whereIn('permission_id', $obsoletePermissionIds)
                ->delete();

            // Supprimer les permissions obsolètes
            DB::table('permissions')
                ->whereIn('id', $obsoletePermissionIds)
                ->delete();
        }
    }

    /**
     * S'assurer que toutes les permissions avec category = 'Gestion de Stock' ont module = 'gestion_stock'
     */
    private function ensureConsistentStockPermissions(): void
    {
        // Récupérer toutes les permissions
        $allPermissions = DB::table('permissions')->get();

        foreach ($allPermissions as $permission) {
            $metadata = json_decode($permission->metadata ?? '{}', true);
            
            // Si la catégorie est "Gestion de Stock" mais le module n'est pas "gestion_stock"
            if (isset($metadata['category']) && $metadata['category'] === 'Gestion de Stock') {
                if ($permission->module !== 'gestion_stock') {
                    // Corriger le module et les métadonnées
                    $metadata['module'] = 'gestion_stock';
                    DB::table('permissions')
                        ->where('id', $permission->id)
                        ->update([
                            'module' => 'gestion_stock',
                            'metadata' => json_encode($metadata),
                            'updated_at' => now(),
                        ]);
                } elseif (!isset($metadata['module']) || $metadata['module'] !== 'gestion_stock') {
                    // Corriger uniquement les métadonnées
                    $metadata['module'] = 'gestion_stock';
                    DB::table('permissions')
                        ->where('id', $permission->id)
                        ->update([
                            'metadata' => json_encode($metadata),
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
        // Cette migration ne peut pas être facilement inversée
        // car elle supprime des permissions obsolètes et corrige des incohérences
    }
};
