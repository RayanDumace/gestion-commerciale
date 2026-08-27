<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Les 6 permissions autorisées dans la sous-catégorie "Articles"
     */
    private const ALLOWED_ARTICLES_PERMISSIONS = [
        'articles.create',
        'articles.action',
        'articles.view',
        'familles_articles.create',
        'familles_articles.action',
        'familles_articles.view',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Récupérer toutes les permissions
        $allPermissions = DB::table('permissions')->get();

        foreach ($allPermissions as $permission) {
            $metadata = json_decode($permission->metadata ?? '{}', true);
            
            // Vérifier si la permission a subcategory => 'Articles'
            if (isset($metadata['subcategory']) && $metadata['subcategory'] === 'Articles') {
                // Vérifier si cette permission est dans la liste des permissions autorisées
                if (!in_array($permission->name, self::ALLOWED_ARTICLES_PERMISSIONS)) {
                    // Cette permission ne devrait pas être dans la sous-catégorie "Articles"
                    // Retirer la sous-catégorie "Articles" de ses métadonnées
                    unset($metadata['subcategory']);
                    
                    // Si la permission a un type, on peut le garder mais sans la sous-catégorie
                    // La permission sera alors une permission directe du module
                    
                    DB::table('permissions')
                        ->where('id', $permission->id)
                        ->update([
                            'metadata' => json_encode($metadata),
                            'updated_at' => now(),
                        ]);
                }
            }
        }

        // S'assurer que les 6 permissions autorisées ont bien subcategory => 'Articles'
        foreach (self::ALLOWED_ARTICLES_PERMISSIONS as $permissionName) {
            $permission = DB::table('permissions')
                ->where('name', $permissionName)
                ->first();

            if ($permission) {
                $metadata = json_decode($permission->metadata ?? '{}', true);
                
                // S'assurer que la sous-catégorie est bien "Articles"
                if (!isset($metadata['subcategory']) || $metadata['subcategory'] !== 'Articles') {
                    $metadata['subcategory'] = 'Articles';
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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Cette migration ne peut pas être facilement inversée
        // car elle modifie les métadonnées des permissions
    }
};
