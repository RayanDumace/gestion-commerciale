<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Les 12 permissions autorisées dans la sous-catégorie "Ventes"
     * Selon la structure du menu :
     * - Créer: facture_vente_direct, facture_avoir, proforma, bon_commande
     * - Action: facture_vente_direct, facture_avoir, proforma, bon_commande
     * - Afficher: facture_vente_direct, facture_avoir, proforma, bon_commande
     */
    private const ALLOWED_VENTES_PERMISSIONS = [
        'facture_vente_direct.create',
        'facture_vente_direct.action',
        'facture_vente_direct.view',
        'facture_avoir.create',
        'facture_avoir.action',
        'facture_avoir.view',
        'proforma.create',
        'proforma.action',
        'proforma.view',
        'bon_commande.create',
        'bon_commande.action',
        'bon_commande.view',
    ];

    /**
     * Liste des permissions obsolètes à supprimer
     */
    private const OBSOLETE_PERMISSIONS = [
        // Anciennes permissions avoirs
        'create.avoirs',
        'delete.avoirs',
        'edit.avoirs',
        'validate.avoirs',
        'view.avoirs',
        
        // Anciennes permissions facture générique
        'create.facture',
        'delete.facture',
        'edit.facture',
        'print.facture',
        'validate.facture',
        'view.facture',
        
        // Facture manuelle
        'create.facture_manuelle',
        'view.facture_manuelle',
        
        // Règlements
        'create.reglements',
        'delete.reglements',
        'edit.reglements',
        'view.reglements',
        
        // Commissions
        'view.commissions',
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

        // 2. Nettoyer la sous-catégorie "Ventes"
        $allPermissions = DB::table('permissions')->get();

        foreach ($allPermissions as $permission) {
            $metadata = json_decode($permission->metadata ?? '{}', true);
            
            // Vérifier si la permission a subcategory => 'Ventes'
            if (isset($metadata['subcategory']) && $metadata['subcategory'] === 'Ventes') {
                // Vérifier si cette permission est dans la liste des permissions autorisées
                if (!in_array($permission->name, self::ALLOWED_VENTES_PERMISSIONS)) {
                    // Cette permission ne devrait pas être dans la sous-catégorie "Ventes"
                    // Retirer la sous-catégorie "Ventes" de ses métadonnées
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

        // 3. S'assurer que les permissions autorisées ont bien subcategory => 'Ventes'
        foreach (self::ALLOWED_VENTES_PERMISSIONS as $permissionName) {
            $permission = DB::table('permissions')
                ->where('name', $permissionName)
                ->first();

            if ($permission) {
                $metadata = json_decode($permission->metadata ?? '{}', true);
                
                // S'assurer que la sous-catégorie est bien "Ventes"
                if (!isset($metadata['subcategory']) || $metadata['subcategory'] !== 'Ventes') {
                    $metadata['subcategory'] = 'Ventes';
                    $metadata['module'] = 'gestion_commerciale';
                    $metadata['category'] = 'Gestion Commerciale';
                    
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
