<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Liste des permissions obsolètes à supprimer
     */
    private const OBSOLETE_PERMISSIONS = [
        // Alertes stock
        'view.alertes_stock',
        
        // Catégories articles
        'create.categories_articles',
        'edit.categories_articles',
        'delete.categories_articles',
        'view.categories_articles',
        
        // Catégories marchandises
        'create.categories_marchandises',
        'edit.categories_marchandises',
        'delete.categories_marchandises',
        'view.categories_marchandises',
        
        // Catégories MP
        'create.categories_mp',
        'edit.categories_mp',
        'delete.categories_mp',
        'view.categories_mp',
        
        // Marchandises
        'create.marchandises',
        'edit.marchandises',
        'delete.marchandises',
        'view.marchandises',
        
        // Matières premières
        'create.matieres_premieres',
        'edit.matieres_premieres',
        'delete.matieres_premieres',
        'view.matieres_premieres',
        
        // Séries/Lots
        'create.series_lots',
        'edit.series_lots',
        'delete.series_lots',
        'view.series_lots',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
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
        // Les permissions devraient être recréées manuellement si nécessaire
    }
};
