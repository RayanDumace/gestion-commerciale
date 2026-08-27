<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->fixDuplicatesAndMissingPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Ne peut pas être inversé facilement
    }

    /**
     * Corriger les duplications et les permissions manquantes
     * 
     * Règles importantes :
     * - "Créer Proforma" (Ventes) → permissions "proforma" (create, edit, etc.) dans Ventes
     * - "Proforma" (Consultation) → permissions "consult_proforma" (view uniquement) dans Consultation
     * - Même logique pour Facture, Avoir, Bon de commande
     */
    private function fixDuplicatesAndMissingPermissions(): void
    {
        // Récupérer toutes les permissions pour identifier les problèmes
        $allPermissions = DB::table('permissions')->get();
        
        // Mapping précis basé sur le menu dans Accueil.vue
        // Structure: resource => [module, category, subcategory]
        $correctMapping = [
            // ==================== GESTION COMMERCIALE ====================
            // Ventes - Créer Proforma (création/édition uniquement)
            'proforma' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
            
            // Consultation - Proforma (consultation uniquement)
            'consult_proforma' => ['gestion_commerciale', 'Gestion Commerciale', 'Consultation'],
            'consultation_proforma' => ['gestion_commerciale', 'Gestion Commerciale', 'Consultation'],
            
            // Consultation - Facture (consultation uniquement)
            'consult_facture' => ['gestion_commerciale', 'Gestion Commerciale', 'Consultation'],
            
            // Consultation - Avoir (consultation uniquement)
            'consult_avoir' => ['gestion_commerciale', 'Gestion Commerciale', 'Consultation'],
            
            // Consultation - Bon de commande (consultation uniquement)
            'consult_bon_commande' => ['gestion_commerciale', 'Gestion Commerciale', 'Consultation'],
            'consultation_reglements' => ['gestion_commerciale', 'Gestion Commerciale', 'Consultation'],
            
            // Ventes - Facture (création/édition)
            'facture' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
            'facture_vente_direct' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
            'facture_avoir' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
            'facture_manuelle' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
            
            // Ventes - Avoir (création/édition)
            'avoirs' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
            
            // Ventes - Bon de commande (création/édition)
            'bon_commande' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
            
            // Ventes - autres
            'reglements' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
            'commissions' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
        ];

        // Corriger toutes les permissions selon le mapping
        foreach ($allPermissions as $permission) {
            $resource = $permission->resource;
            
            if (isset($correctMapping[$resource])) {
                [$expectedModule, $category, $subCategory] = $correctMapping[$resource];
                
                $metadata = [];
                if (is_string($permission->metadata)) {
                    $metadata = json_decode($permission->metadata, true) ?? [];
                } elseif (is_array($permission->metadata)) {
                    $metadata = $permission->metadata;
                }
                
                $metadata['category'] = $category;
                $metadata['subcategory'] = $subCategory;
                $metadata['menu_path'] = $subCategory
                    ? "{$category} > {$subCategory} > {$permission->display_name}"
                    : "{$category} > {$permission->display_name}";
                
                DB::table('permissions')
                    ->where('id', $permission->id)
                    ->update([
                        'module' => $expectedModule,
                        'metadata' => json_encode($metadata),
                        'updated_at' => now(),
                    ]);
            }
        }
    }
};
