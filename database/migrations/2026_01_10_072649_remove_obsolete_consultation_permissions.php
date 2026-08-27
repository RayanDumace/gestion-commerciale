<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Liste des permissions de consultation obsolètes à supprimer
     * Ces permissions ne sont plus utilisées car elles ont été remplacées
     * par les nouvelles permissions dans la sous-catégorie "Ventes"
     */
    private const OBSOLETE_CONSULTATION_PERMISSIONS = [
        'view.consult_facture',
        'view.consult_proforma',
        'view.consultation_proforma',
        'view.consult_avoir',
        'view.consult_bon_commande',
        'view.consultation_reglements',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Supprimer les permissions obsolètes
        foreach (self::OBSOLETE_CONSULTATION_PERMISSIONS as $permissionName) {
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

        // 2. Nettoyer la sous-catégorie "Consultation" si elle existe
        $allPermissions = DB::table('permissions')->get();

        foreach ($allPermissions as $permission) {
            $metadata = json_decode($permission->metadata ?? '{}', true);
            
            // Vérifier si la permission a subcategory => 'Consultation'
            if (isset($metadata['subcategory']) && $metadata['subcategory'] === 'Consultation') {
                // Retirer la sous-catégorie "Consultation" de ses métadonnées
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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Cette migration ne peut pas être facilement inversée
        // car elle supprime définitivement des permissions obsolètes
    }
};
