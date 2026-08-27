<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Les 7 permissions autorisées dans la sous-catégorie "Mouvements"
     */
    private const ALLOWED_MOUVEMENTS_PERMISSIONS = [
        'entree_stock.create',
        'entree_stock.action',
        'entree_stock.view',
        'sortie_stock.create',
        'sortie_stock.action',
        'sortie_stock.view',
        'liste_mouvements.view',
    ];

    /**
     * Liste des permissions obsolètes à supprimer
     */
    private const OBSOLETE_PERMISSIONS = [
        // Export liste mouvements
        'export.liste_mouvement_entree_sortie',
        'view.liste_mouvements_entree_sortie',
        
        // Sortie Stock MP
        'create.sortie_stock_mp',
        'edit.sortie_stock_mp',
        'delete.sortie_stock_mp',
        'view.sortie_stock_mp',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Nettoyer la sous-catégorie "Mouvements"
        $allPermissions = DB::table('permissions')->get();

        foreach ($allPermissions as $permission) {
            $metadata = json_decode($permission->metadata ?? '{}', true);
            
            // Vérifier si la permission a subcategory => 'Mouvements'
            if (isset($metadata['subcategory']) && $metadata['subcategory'] === 'Mouvements') {
                // Vérifier si cette permission est dans la liste des permissions autorisées
                if (!in_array($permission->name, self::ALLOWED_MOUVEMENTS_PERMISSIONS)) {
                    // Cette permission ne devrait pas être dans la sous-catégorie "Mouvements"
                    // Retirer la sous-catégorie "Mouvements" de ses métadonnées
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

        // 2. S'assurer que les 7 permissions autorisées ont bien subcategory => 'Mouvements'
        foreach (self::ALLOWED_MOUVEMENTS_PERMISSIONS as $permissionName) {
            $permission = DB::table('permissions')
                ->where('name', $permissionName)
                ->first();

            if ($permission) {
                $metadata = json_decode($permission->metadata ?? '{}', true);
                
                // S'assurer que la sous-catégorie est bien "Mouvements"
                if (!isset($metadata['subcategory']) || $metadata['subcategory'] !== 'Mouvements') {
                    $metadata['subcategory'] = 'Mouvements';
                    $metadata['module'] = 'gestion_stock';
                    $metadata['category'] = 'Gestion de Stock';
                    
                    // Définir le type selon le nom de la permission
                    if (str_contains($permissionName, '.create')) {
                        $metadata['type'] = 'create';
                    } elseif (str_contains($permissionName, '.action')) {
                        $metadata['type'] = 'action';
                    } elseif (str_contains($permissionName, '.view')) {
                        $metadata['type'] = 'view';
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
        }

        // 3. Supprimer les permissions obsolètes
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
