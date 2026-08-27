<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Les permissions autorisées dans la sous-catégorie "Inventaire"
     * 2 éléments : Saisie inventaire et Liste inventaires
     */
    private const ALLOWED_INVENTAIRE_PERMISSIONS = [
        'create.saisie_inventaire', // Pour "Saisie inventaire"
        'view.liste_inventaires',   // Pour "Liste inventaires"
    ];

    /**
     * Liste des permissions obsolètes à supprimer
     */
    private const OBSOLETE_PERMISSIONS = [
        'view.saisie_inventaire', // Retiré car "Saisie inventaire" utilise seulement create
        'edit.saisie_inventaire',
        'delete.saisie_inventaire',
        'validate.saisie_inventaire',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Supprimer les permissions obsolètes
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

        // 2. Nettoyer la sous-catégorie "Inventaire"
        $allPermissions = DB::table('permissions')->get();

        foreach ($allPermissions as $permission) {
            $metadata = json_decode($permission->metadata ?? '{}', true);
            
            // Vérifier si la permission a subcategory => 'Inventaire'
            if (isset($metadata['subcategory']) && $metadata['subcategory'] === 'Inventaire') {
                // Vérifier si cette permission est dans la liste des permissions autorisées
                if (!in_array($permission->name, self::ALLOWED_INVENTAIRE_PERMISSIONS)) {
                    // Cette permission ne devrait pas être dans la sous-catégorie "Inventaire"
                    // Retirer la sous-catégorie "Inventaire" de ses métadonnées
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

        // 3. S'assurer que les permissions autorisées ont bien subcategory => 'Inventaire'
        foreach (self::ALLOWED_INVENTAIRE_PERMISSIONS as $permissionName) {
            $permission = DB::table('permissions')
                ->where('name', $permissionName)
                ->first();

            if ($permission) {
                $metadata = json_decode($permission->metadata ?? '{}', true);
                
                // S'assurer que la sous-catégorie est bien "Inventaire"
                if (!isset($metadata['subcategory']) || $metadata['subcategory'] !== 'Inventaire') {
                    $metadata['subcategory'] = 'Inventaire';
                    $metadata['module'] = 'gestion_stock';
                    $metadata['category'] = 'Gestion de Stock';
                    
                    // Définir le type selon le nom de la permission
                    if (str_contains($permissionName, '.create')) {
                        $metadata['type'] = 'create';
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
