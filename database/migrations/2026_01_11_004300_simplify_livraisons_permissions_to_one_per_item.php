<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Les 3 permissions autorisées dans la sous-catégorie "Livraisons"
     * Une seule permission par élément du menu :
     * - Gestion des Livraisons: view.gestion_livraisons
     * - Conversion bordereau → facture: view.conversion_bl_facture
     * - Transporteurs: view.transporteurs
     */
    private const ALLOWED_LIVRAISONS_PERMISSIONS = [
        'view.gestion_livraisons',
        'view.conversion_bl_facture',
        'view.transporteurs',
    ];

    /**
     * Liste des permissions supplémentaires à supprimer
     */
    private const OBSOLETE_PERMISSIONS = [
        'create.gestion_livraisons',
        'execute.conversion_bl_facture',
        'create.transporteurs',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Supprimer les permissions supplémentaires
        foreach (self::OBSOLETE_PERMISSIONS as $permissionName) {
            $permission = DB::table('permissions')
                ->where('name', $permissionName)
                ->first();

            if ($permission) {
                $permissionId = $permission->id;

                // Supprimer les associations dans role_permissions
                DB::table('role_permissions')
                    ->where('permission_id', $permissionId)
                    ->delete();

                // Supprimer les associations dans user_permissions
                DB::table('user_permissions')
                    ->where('permission_id', $permissionId)
                    ->delete();

                // Supprimer la permission elle-même
                DB::table('permissions')
                    ->where('id', $permissionId)
                    ->delete();
            }
        }

        // 2. Nettoyer la sous-catégorie "Livraisons"
        $allPermissions = DB::table('permissions')->get();

        foreach ($allPermissions as $permission) {
            $metadata = json_decode($permission->metadata ?? '{}', true);
            
            // Vérifier si la permission a subcategory => 'Livraisons'
            if (isset($metadata['subcategory']) && $metadata['subcategory'] === 'Livraisons') {
                // Vérifier si cette permission est dans la liste des permissions autorisées
                if (!in_array($permission->name, self::ALLOWED_LIVRAISONS_PERMISSIONS)) {
                    // Cette permission ne devrait pas être dans la sous-catégorie "Livraisons"
                    // Retirer la sous-catégorie "Livraisons" de ses métadonnées
                    unset($metadata['subcategory']);
                    
                    DB::table('permissions')
                        ->where('id', $permission->id)
                        ->update([
                            'metadata' => json_encode($metadata),
                            'updated_at' => now(),
                        ]);
                }
            }
        }

        // 3. S'assurer que les 3 permissions autorisées ont bien subcategory => 'Livraisons'
        foreach (self::ALLOWED_LIVRAISONS_PERMISSIONS as $permissionName) {
            $permission = DB::table('permissions')
                ->where('name', $permissionName)
                ->first();

            if ($permission) {
                $metadata = json_decode($permission->metadata ?? '{}', true);
                
                // S'assurer que la sous-catégorie est bien "Livraisons"
                if (!isset($metadata['subcategory']) || $metadata['subcategory'] !== 'Livraisons') {
                    $metadata['subcategory'] = 'Livraisons';
                    $metadata['module'] = 'gestion_commerciale';
                    $metadata['category'] = 'Gestion Commerciale';
                    $metadata['type'] = 'view';
                    
                    DB::table('permissions')
                        ->where('id', $permission->id)
                        ->update([
                            'module' => 'gestion_commerciale',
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
        // car elle supprime définitivement des permissions
    }
};
