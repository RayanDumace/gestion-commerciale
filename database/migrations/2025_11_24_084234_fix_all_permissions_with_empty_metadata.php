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
        // Mapping complet de toutes les ressources vers leurs sous-catégories
        // Structure: resource => [module, category, subcategory]
        $resourceMapping = [
            // ==================== PARAMETRAGE ====================
            'villes' => ['parametrage', 'Paramétrage', null],
            'agence' => ['parametrage', 'Paramétrage', null],
            'parametre_societe' => ['parametrage', 'Paramétrage', null],
            
            // Paramètres utilisateurs
            'utilisateurs' => ['parametrage', 'Paramétrage', 'Paramètres utilisateurs'],
            'gestion_acces' => ['parametrage', 'Paramétrage', 'Paramètres utilisateurs'],
            'gestion_roles_permissions' => ['parametrage', 'Paramétrage', 'Paramètres utilisateurs'],
            'commerciaux' => ['parametrage', 'Paramétrage', 'Paramètres utilisateurs'],
            'vendeur' => ['parametrage', 'Paramétrage', 'Paramètres utilisateurs'],
            'gestion_caissiers' => ['parametrage', 'Paramétrage', 'Paramètres utilisateurs'],
            'autres_utilisateurs' => ['parametrage', 'Paramétrage', 'Paramètres utilisateurs'],
            
            // Configuration système
            'personnaliser_interface' => ['parametrage', 'Paramétrage', 'Configuration système'],
            'pont_comptable' => ['parametrage', 'Paramétrage', 'Configuration système'],
            'annuler_pont' => ['parametrage', 'Paramétrage', 'Configuration système'],
            'mapping_champs' => ['parametrage', 'Paramétrage', 'Configuration système'],
            
            // Configurations commerciales
            'taux_tva' => ['parametrage', 'Paramétrage', 'Configurations commerciales'],
            'taux_remise' => ['parametrage', 'Paramétrage', 'Configurations commerciales'],
            'types_reglement' => ['parametrage', 'Paramétrage', 'Configurations commerciales'],
            'type_avoir' => ['parametrage', 'Paramétrage', 'Configurations commerciales'],
            'taux_precompte' => ['parametrage', 'Paramétrage', 'Configurations commerciales'],
            'mode_paiement' => ['parametrage', 'Paramétrage', 'Configurations commerciales'],
            'remise' => ['parametrage', 'Paramétrage', 'Configurations commerciales'],
            'motif_remise' => ['parametrage', 'Paramétrage', 'Configurations commerciales'],
            
            // Configurations de stocks
            'conditionnement' => ['parametrage', 'Paramétrage', 'Configurations de stocks'],
            
            // ==================== GESTION DE STOCK ====================
            // Articles
            'familles_articles' => ['gestion_stock', 'Gestion de Stock', 'Articles'],
            'liste_article' => ['gestion_stock', 'Gestion de Stock', 'Articles'],
            'categories_articles' => ['gestion_stock', 'Gestion de Stock', 'Articles'],
            'marchandises' => ['gestion_stock', 'Gestion de Stock', 'Articles'],
            'matieres_premieres' => ['gestion_stock', 'Gestion de Stock', 'Articles'],
            'categories_marchandises' => ['gestion_stock', 'Gestion de Stock', 'Articles'],
            'categories_mp' => ['gestion_stock', 'Gestion de Stock', 'Articles'],
            'series_lots' => ['gestion_stock', 'Gestion de Stock', 'Articles'],
            'alertes_stock' => ['gestion_stock', 'Gestion de Stock', 'Articles'],
            
            // Mouvements
            'entree_stock' => ['gestion_stock', 'Gestion de Stock', 'Mouvements'],
            'sortie_stock' => ['gestion_stock', 'Gestion de Stock', 'Mouvements'],
            'liste_mouvements_entree_sortie' => ['gestion_stock', 'Gestion de Stock', 'Mouvements'],
            'liste_mouvement_entree_sortie' => ['gestion_stock', 'Gestion de Stock', 'Mouvements'],
            'sortie_stock_mp' => ['gestion_stock', 'Gestion de Stock', 'Mouvements'],
            
            // Inventaire
            'saisie_inventaire' => ['gestion_stock', 'Gestion de Stock', 'Inventaire'],
            'liste_inventaires' => ['gestion_stock', 'Gestion de Stock', 'Inventaire'],
            
            // Stocks par Entrepôt
            'stocks_par_entrepot' => ['gestion_stock', 'Gestion de Stock', 'Stocks par Entrepôt'],
            
            // ==================== GESTION COMMERCIALE ====================
            // Clients
            'liste_client' => ['gestion_commerciale', 'Gestion Commerciale', 'Clients'],
            
            // Ventes
            'facture_vente_direct' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
            'facture_avoir' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
            'proforma' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
            'bon_commande' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
            'facture' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
            'facture_manuelle' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
            'avoirs' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
            'reglements' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
            'commissions' => ['gestion_commerciale', 'Gestion Commerciale', 'Ventes'],
            
            // Livraisons
            'gestion_livraisons' => ['gestion_commerciale', 'Gestion Commerciale', 'Livraisons'],
            'bordereau_livraison_partielle' => ['gestion_commerciale', 'Gestion Commerciale', 'Livraisons'],
            'suivi_livraisons' => ['gestion_commerciale', 'Gestion Commerciale', 'Livraisons'],
            'conversion_bl_facture' => ['gestion_commerciale', 'Gestion Commerciale', 'Livraisons'],
            'transporteurs' => ['gestion_commerciale', 'Gestion Commerciale', 'Livraisons'],
            'bordereau_livraison' => ['gestion_commerciale', 'Gestion Commerciale', 'Livraisons'],
            
            // Consultation
            'consult_facture' => ['gestion_commerciale', 'Gestion Commerciale', 'Consultation'],
            'consult_proforma' => ['gestion_commerciale', 'Gestion Commerciale', 'Consultation'],
            'consult_avoir' => ['gestion_commerciale', 'Gestion Commerciale', 'Consultation'],
            'consult_bon_commande' => ['gestion_commerciale', 'Gestion Commerciale', 'Consultation'],
            'consultation_proforma' => ['gestion_commerciale', 'Gestion Commerciale', 'Consultation'],
            'consultation_reglements' => ['gestion_commerciale', 'Gestion Commerciale', 'Consultation'],
            
            // Comptabilité GesCom
            'ecritures_comptables_gescom' => ['gestion_commerciale', 'Gestion Commerciale', 'Comptabilité GesCom'],
            'parametres_comptables_gescom' => ['gestion_commerciale', 'Gestion Commerciale', 'Comptabilité GesCom'],
            'parametres_comptables' => ['gestion_commerciale', 'Gestion Commerciale', 'Comptabilité GesCom'],
            'gestion_comptes_standards' => ['gestion_commerciale', 'Gestion Commerciale', 'Comptabilité GesCom'],
            'comptes_standards' => ['gestion_commerciale', 'Gestion Commerciale', 'Comptabilité GesCom'],
            'plan_comptable' => ['gestion_commerciale', 'Gestion Commerciale', 'Comptabilité GesCom'],
            'parametres_comptables_mp' => ['gestion_commerciale', 'Gestion Commerciale', 'Comptabilité GesCom'],
            
            // ==================== GESTION FINANCIERE ====================
            // Créances
            'gestion_creances' => ['gestion_financiere', 'Gestion Financière', 'Créances'],
            'saisie_creance_manuelle' => ['gestion_financiere', 'Gestion Financière', 'Créances'],
            
            // Trésorerie
            'banque' => ['gestion_financiere', 'Gestion Financière', 'Trésorerie'],
            'cloture_journaliere' => ['gestion_financiere', 'Gestion Financière', 'Trésorerie'],
            'saisie_encaissement' => ['gestion_financiere', 'Gestion Financière', 'Trésorerie'],
            'saisie_decaissement' => ['gestion_financiere', 'Gestion Financière', 'Trésorerie'],
            'gestion_mouvements_caisse' => ['gestion_financiere', 'Gestion Financière', 'Trésorerie'],
            'saisie_avance_achat' => ['gestion_financiere', 'Gestion Financière', 'Trésorerie'],
            'tresorerie' => ['gestion_financiere', 'Gestion Financière', 'Trésorerie'],
            
            // Paramètres trésorerie
            'configuration_caisses' => ['gestion_financiere', 'Gestion Financière', 'Paramètres trésorerie'],
            
            // Écritures Comptables (direct)
            'ecritures_comptables' => ['gestion_financiere', 'Gestion Financière', null],
            
            // ==================== GESTION PRODUCTION ====================
            // Production
            'ordre_production' => ['gestion_production', 'Gestion Production', 'Production'],
            'production' => ['gestion_production', 'Gestion Production', 'Production'],
            'ecritures_comptables_production' => ['gestion_production', 'Gestion Production', 'Production'],
            'ordres_production_marchandise' => ['gestion_production', 'Gestion Production', 'Production'],
            'ordres_production_mp' => ['gestion_production', 'Gestion Production', 'Production'],
            'productions_marchandise' => ['gestion_production', 'Gestion Production', 'Production'],
            'productions_mp' => ['gestion_production', 'Gestion Production', 'Production'],
            
            // Paramètres
            'parametres_comptables_gespro' => ['gestion_production', 'Gestion Production', 'Paramètres'],
            
            // ==================== RAPPORTS & ANALYSES ====================
            // Commercial
            'chiffre_affaire' => ['rapports_analyses', 'Rapports & Analyses', 'Commercial'],
            'chiffre_mensuel_comptable' => ['rapports_analyses', 'Rapports & Analyses', 'Commercial'],
            
            // Financier
            'rapport_tresorerie' => ['rapports_analyses', 'Rapports & Analyses', 'Financier'],
            'analyse_creances' => ['rapports_analyses', 'Rapports & Analyses', 'Financier'],
            'rapport_caisse' => ['rapports_analyses', 'Rapports & Analyses', 'Financier'],
            
            // Stock
            'etat_stocks' => ['rapports_analyses', 'Rapports & Analyses', 'Stock'],
            'mouvements_stock' => ['rapports_analyses', 'Rapports & Analyses', 'Stock'],
            'valeur_stock' => ['rapports_analyses', 'Rapports & Analyses', 'Stock'],
            
            // Production
            'rapport_production' => ['rapports_analyses', 'Rapports & Analyses', 'Production'],
            'analyse_couts' => ['rapports_analyses', 'Rapports & Analyses', 'Production'],
            'rendement_production' => ['rapports_analyses', 'Rapports & Analyses', 'Production'],
            
            // ==================== UTILITAIRES ====================
            'import' => ['utilitaires', 'Utilitaires', null],
            'export' => ['utilitaires', 'Utilitaires', null],
            'sauvegarde' => ['utilitaires', 'Utilitaires', null],
            'restauration' => ['utilitaires', 'Utilitaires', null],
            'logs_systeme' => ['utilitaires', 'Utilitaires', null],
            
            // ==================== TABLEAU DE BORD ====================
            'vue_ensemble' => ['tableau_bord', 'Tableau de Bord', null],
            'indicateurs_detail' => ['tableau_bord', 'Tableau de Bord', null],
            'alertes_critiques' => ['tableau_bord', 'Tableau de Bord', null],
            'tableau_de_bord' => ['tableau_bord', 'Tableau de Bord', null],
        ];

        // Récupérer toutes les permissions avec des métadonnées vides ou null
        $permissions = DB::table('permissions')
            ->where(function ($query) {
                $query->whereNull('metadata')
                    ->orWhere('metadata', '')
                    ->orWhereRaw('JSON_EXTRACT(metadata, "$.subcategory") IS NULL');
            })
            ->get();

        foreach ($permissions as $permission) {
            $resource = $permission->resource;
            
            // Si la ressource est dans le mapping, mettre à jour
            if (isset($resourceMapping[$resource])) {
                [$expectedModule, $category, $subCategory] = $resourceMapping[$resource];
                
                // Vérifier que le module correspond
                if ($permission->module !== $expectedModule) {
                    continue; // Skip si le module ne correspond pas
                }
                
                $metadata = [
                    'category' => $category,
                    'subcategory' => $subCategory,
                    'menu_path' => $subCategory
                        ? "{$category} > {$subCategory} > {$permission->display_name}"
                        : "{$category} > {$permission->display_name}",
                ];
                
                DB::table('permissions')
                    ->where('id', $permission->id)
                    ->update([
                        'metadata' => json_encode($metadata),
                        'updated_at' => now(),
                    ]);
            } else {
                // Si la ressource n'est pas dans le mapping, on essaie de deviner depuis le module
                $module = $permission->module;
                $categoryMap = [
                    'parametrage' => 'Paramétrage',
                    'gestion_stock' => 'Gestion de Stock',
                    'gestion_commerciale' => 'Gestion Commerciale',
                    'gestion_financiere' => 'Gestion Financière',
                    'gestion_production' => 'Gestion Production',
                    'rapports_analyses' => 'Rapports & Analyses',
                    'utilitaires' => 'Utilitaires',
                    'tableau_bord' => 'Tableau de Bord',
                ];
                
                $category = $categoryMap[$module] ?? 'Général';
                
                // Par défaut, on met null pour subcategory (permission directe)
                $metadata = [
                    'category' => $category,
                    'subcategory' => null,
                    'menu_path' => "{$category} > {$permission->display_name}",
                ];
                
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
        // Ne peut pas être inversé facilement
    }
};
