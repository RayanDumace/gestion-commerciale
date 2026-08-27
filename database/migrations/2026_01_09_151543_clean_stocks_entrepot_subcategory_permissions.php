<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * La permission autorisée dans la sous-catégorie "Stocks par Entrepôt"
     */
    private const ALLOWED_STOCKS_ENTREPOT_PERMISSION = 'view.stocks_par_entrepot';

    /**
     * Liste des permissions obsolètes à supprimer
     */
    private const OBSOLETE_PERMISSIONS = [
        'edit.stocks_par_entrepot',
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

        // 2. Nettoyer la sous-catégorie "Stocks par Entrepôt"
        // Récupérer toutes les permissions qui pourraient être dans cette sous-catégorie
        $allPermissions = DB::table('permissions')
            ->where('resource', 'stocks_par_entrepot')
            ->orWhere('name', 'like', '%stocks_par_entrepot%')
            ->get();

        foreach ($allPermissions as $permission) {
            $metadata = json_decode($permission->metadata ?? '{}', true);
            
            // Vérifier si la permission a une sous-catégorie liée aux stocks par entrepôt
            $subcategory = $metadata['subcategory'] ?? null;
            if ($subcategory && (
                stripos($subcategory, 'stocks') !== false || 
                stripos($subcategory, 'entrepot') !== false ||
                stripos($subcategory, 'entrepôt') !== false
            )) {
                // Si ce n'est pas la permission autorisée, retirer la sous-catégorie
                if ($permission->name !== self::ALLOWED_STOCKS_ENTREPOT_PERMISSION) {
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

        // 3. S'assurer que la permission autorisée a bien la sous-catégorie "Stocks par Entrepôt"
        $permission = DB::table('permissions')
            ->where('name', self::ALLOWED_STOCKS_ENTREPOT_PERMISSION)
            ->first();

        if ($permission) {
            $metadata = json_decode($permission->metadata ?? '{}', true);
            
            // Définir la sous-catégorie
            $metadata['subcategory'] = 'Stocks par Entrepôt';
            $metadata['module'] = 'gestion_stock';
            $metadata['category'] = 'Gestion de Stock';
            $metadata['type'] = 'view';
            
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
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Cette migration ne peut pas être facilement inversée
        // car elle supprime définitivement des permissions
    }
};
