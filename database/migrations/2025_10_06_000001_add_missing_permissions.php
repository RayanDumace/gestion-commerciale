<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Ajouter toutes les permissions manquantes identifiées
        $this->seedMissingPermissions();
    }

    /**
     * Insérer toutes les permissions manquantes
     */
    private function seedMissingPermissions(): void
    {
        $permissions = [
            // ==================== MODULE PARAMETRAGE (ENRICHISSEMENT) ====================

            // Conditionnement
            ['name' => 'view.conditionnement', 'display_name' => 'Voir Conditionnement', 'module' => 'parametrage', 'action' => 'view', 'resource' => 'conditionnement', 'description' => 'Permet de voir les conditionnements'],
            ['name' => 'create.conditionnement', 'display_name' => 'Créer Conditionnement', 'module' => 'parametrage', 'action' => 'create', 'resource' => 'conditionnement', 'description' => 'Permet de créer des conditionnements'],
            ['name' => 'edit.conditionnement', 'display_name' => 'Modifier Conditionnement', 'module' => 'parametrage', 'action' => 'edit', 'resource' => 'conditionnement', 'description' => 'Permet de modifier des conditionnements'],
            ['name' => 'delete.conditionnement', 'display_name' => 'Supprimer Conditionnement', 'module' => 'parametrage', 'action' => 'delete', 'resource' => 'conditionnement', 'description' => 'Permet de supprimer des conditionnements'],

            // Mode Paiement
            ['name' => 'view.mode_paiement', 'display_name' => 'Voir Mode Paiement', 'module' => 'parametrage', 'action' => 'view', 'resource' => 'mode_paiement', 'description' => 'Permet de voir les modes de paiement'],
            ['name' => 'create.mode_paiement', 'display_name' => 'Créer Mode Paiement', 'module' => 'parametrage', 'action' => 'create', 'resource' => 'mode_paiement', 'description' => 'Permet de créer des modes de paiement'],
            ['name' => 'edit.mode_paiement', 'display_name' => 'Modifier Mode Paiement', 'module' => 'parametrage', 'action' => 'edit', 'resource' => 'mode_paiement', 'description' => 'Permet de modifier des modes de paiement'],
            ['name' => 'delete.mode_paiement', 'display_name' => 'Supprimer Mode Paiement', 'module' => 'parametrage', 'action' => 'delete', 'resource' => 'mode_paiement', 'description' => 'Permet de supprimer des modes de paiement'],

            // Taux TVA
            ['name' => 'view.taux_tva', 'display_name' => 'Voir Taux TVA', 'module' => 'parametrage', 'action' => 'view', 'resource' => 'taux_tva', 'description' => 'Permet de voir les taux de TVA'],
            ['name' => 'create.taux_tva', 'display_name' => 'Créer Taux TVA', 'module' => 'parametrage', 'action' => 'create', 'resource' => 'taux_tva', 'description' => 'Permet de créer des taux de TVA'],
            ['name' => 'edit.taux_tva', 'display_name' => 'Modifier Taux TVA', 'module' => 'parametrage', 'action' => 'edit', 'resource' => 'taux_tva', 'description' => 'Permet de modifier des taux de TVA'],
            ['name' => 'delete.taux_tva', 'display_name' => 'Supprimer Taux TVA', 'module' => 'parametrage', 'action' => 'delete', 'resource' => 'taux_tva', 'description' => 'Permet de supprimer des taux de TVA'],

            // Taux Remise
            ['name' => 'view.taux_remise', 'display_name' => 'Voir Taux Remise', 'module' => 'parametrage', 'action' => 'view', 'resource' => 'taux_remise', 'description' => 'Permet de voir les taux de remise'],
            ['name' => 'create.taux_remise', 'display_name' => 'Créer Taux Remise', 'module' => 'parametrage', 'action' => 'create', 'resource' => 'taux_remise', 'description' => 'Permet de créer des taux de remise'],
            ['name' => 'edit.taux_remise', 'display_name' => 'Modifier Taux Remise', 'module' => 'parametrage', 'action' => 'edit', 'resource' => 'taux_remise', 'description' => 'Permet de modifier des taux de remise'],
            ['name' => 'delete.taux_remise', 'display_name' => 'Supprimer Taux Remise', 'module' => 'parametrage', 'action' => 'delete', 'resource' => 'taux_remise', 'description' => 'Permet de supprimer des taux de remise'],

            // Type Avoir
            ['name' => 'view.type_avoir', 'display_name' => 'Voir Type Avoir', 'module' => 'parametrage', 'action' => 'view', 'resource' => 'type_avoir', 'description' => 'Permet de voir les types d\'avoir'],
            ['name' => 'create.type_avoir', 'display_name' => 'Créer Type Avoir', 'module' => 'parametrage', 'action' => 'create', 'resource' => 'type_avoir', 'description' => 'Permet de créer des types d\'avoir'],
            ['name' => 'edit.type_avoir', 'display_name' => 'Modifier Type Avoir', 'module' => 'parametrage', 'action' => 'edit', 'resource' => 'type_avoir', 'description' => 'Permet de modifier des types d\'avoir'],
            ['name' => 'delete.type_avoir', 'display_name' => 'Supprimer Type Avoir', 'module' => 'parametrage', 'action' => 'delete', 'resource' => 'type_avoir', 'description' => 'Permet de supprimer des types d\'avoir'],

            // Taux Précompte
            ['name' => 'view.taux_precompte', 'display_name' => 'Voir Taux Précompte', 'module' => 'parametrage', 'action' => 'view', 'resource' => 'taux_precompte', 'description' => 'Permet de voir les taux de précompte'],
            ['name' => 'create.taux_precompte', 'display_name' => 'Créer Taux Précompte', 'module' => 'parametrage', 'action' => 'create', 'resource' => 'taux_precompte', 'description' => 'Permet de créer des taux de précompte'],
            ['name' => 'edit.taux_precompte', 'display_name' => 'Modifier Taux Précompte', 'module' => 'parametrage', 'action' => 'edit', 'resource' => 'taux_precompte', 'description' => 'Permet de modifier des taux de précompte'],
            ['name' => 'delete.taux_precompte', 'display_name' => 'Supprimer Taux Précompte', 'module' => 'parametrage', 'action' => 'delete', 'resource' => 'taux_precompte', 'description' => 'Permet de supprimer des taux de précompte'],

            // Motif Remise
            ['name' => 'view.motif_remise', 'display_name' => 'Voir Motif Remise', 'module' => 'parametrage', 'action' => 'view', 'resource' => 'motif_remise', 'description' => 'Permet de voir les motifs de remise'],
            ['name' => 'create.motif_remise', 'display_name' => 'Créer Motif Remise', 'module' => 'parametrage', 'action' => 'create', 'resource' => 'motif_remise', 'description' => 'Permet de créer des motifs de remise'],
            ['name' => 'edit.motif_remise', 'display_name' => 'Modifier Motif Remise', 'module' => 'parametrage', 'action' => 'edit', 'resource' => 'motif_remise', 'description' => 'Permet de modifier des motifs de remise'],
            ['name' => 'delete.motif_remise', 'display_name' => 'Supprimer Motif Remise', 'module' => 'parametrage', 'action' => 'delete', 'resource' => 'motif_remise', 'description' => 'Permet de supprimer des motifs de remise'],

            // Remise
            ['name' => 'view.remise', 'display_name' => 'Voir Remise', 'module' => 'parametrage', 'action' => 'view', 'resource' => 'remise', 'description' => 'Permet de voir les remises'],
            ['name' => 'create.remise', 'display_name' => 'Créer Remise', 'module' => 'parametrage', 'action' => 'create', 'resource' => 'remise', 'description' => 'Permet de créer des remises'],
            ['name' => 'edit.remise', 'display_name' => 'Modifier Remise', 'module' => 'parametrage', 'action' => 'edit', 'resource' => 'remise', 'description' => 'Permet de modifier des remises'],
            ['name' => 'delete.remise', 'display_name' => 'Supprimer Remise', 'module' => 'parametrage', 'action' => 'delete', 'resource' => 'remise', 'description' => 'Permet de supprimer des remises'],

            // ==================== MODULE STOCK (ENRICHISSEMENT) ====================

            // Séries/Lots
            ['name' => 'view.series_lots', 'display_name' => 'Voir Séries/Lots', 'module' => 'stock', 'action' => 'view', 'resource' => 'series_lots', 'description' => 'Permet de voir les séries et lots'],
            ['name' => 'create.series_lots', 'display_name' => 'Créer Série/Lot', 'module' => 'stock', 'action' => 'create', 'resource' => 'series_lots', 'description' => 'Permet de créer des séries et lots'],
            ['name' => 'edit.series_lots', 'display_name' => 'Modifier Série/Lot', 'module' => 'stock', 'action' => 'edit', 'resource' => 'series_lots', 'description' => 'Permet de modifier des séries et lots'],
            ['name' => 'delete.series_lots', 'display_name' => 'Supprimer Série/Lot', 'module' => 'stock', 'action' => 'delete', 'resource' => 'series_lots', 'description' => 'Permet de supprimer des séries et lots'],

            // Matières Premières
            ['name' => 'view.matieres_premieres', 'display_name' => 'Voir Matières Premières', 'module' => 'stock', 'action' => 'view', 'resource' => 'matieres_premieres', 'description' => 'Permet de voir les matières premières'],
            ['name' => 'create.matieres_premieres', 'display_name' => 'Créer Matière Première', 'module' => 'stock', 'action' => 'create', 'resource' => 'matieres_premieres', 'description' => 'Permet de créer des matières premières'],
            ['name' => 'edit.matieres_premieres', 'display_name' => 'Modifier Matière Première', 'module' => 'stock', 'action' => 'edit', 'resource' => 'matieres_premieres', 'description' => 'Permet de modifier des matières premières'],
            ['name' => 'delete.matieres_premieres', 'display_name' => 'Supprimer Matière Première', 'module' => 'stock', 'action' => 'delete', 'resource' => 'matieres_premieres', 'description' => 'Permet de supprimer des matières premières'],

            // Catégories MP
            ['name' => 'view.categories_mp', 'display_name' => 'Voir Catégories MP', 'module' => 'stock', 'action' => 'view', 'resource' => 'categories_mp', 'description' => 'Permet de voir les catégories de matières premières'],
            ['name' => 'create.categories_mp', 'display_name' => 'Créer Catégorie MP', 'module' => 'stock', 'action' => 'create', 'resource' => 'categories_mp', 'description' => 'Permet de créer des catégories de matières premières'],
            ['name' => 'edit.categories_mp', 'display_name' => 'Modifier Catégorie MP', 'module' => 'stock', 'action' => 'edit', 'resource' => 'categories_mp', 'description' => 'Permet de modifier des catégories de matières premières'],
            ['name' => 'delete.categories_mp', 'display_name' => 'Supprimer Catégorie MP', 'module' => 'stock', 'action' => 'delete', 'resource' => 'categories_mp', 'description' => 'Permet de supprimer des catégories de matières premières'],

            // Catégories Marchandises
            ['name' => 'view.categories_marchandises', 'display_name' => 'Voir Catégories Marchandises', 'module' => 'stock', 'action' => 'view', 'resource' => 'categories_marchandises', 'description' => 'Permet de voir les catégories de marchandises'],
            ['name' => 'create.categories_marchandises', 'display_name' => 'Créer Catégorie Marchandise', 'module' => 'stock', 'action' => 'create', 'resource' => 'categories_marchandises', 'description' => 'Permet de créer des catégories de marchandises'],
            ['name' => 'edit.categories_marchandises', 'display_name' => 'Modifier Catégorie Marchandise', 'module' => 'stock', 'action' => 'edit', 'resource' => 'categories_marchandises', 'description' => 'Permet de modifier des catégories de marchandises'],
            ['name' => 'delete.categories_marchandises', 'display_name' => 'Supprimer Catégorie Marchandise', 'module' => 'stock', 'action' => 'delete', 'resource' => 'categories_marchandises', 'description' => 'Permet de supprimer des catégories de marchandises'],

            // Marchandises
            ['name' => 'view.marchandises', 'display_name' => 'Voir Marchandises', 'module' => 'stock', 'action' => 'view', 'resource' => 'marchandises', 'description' => 'Permet de voir les marchandises'],
            ['name' => 'create.marchandises', 'display_name' => 'Créer Marchandise', 'module' => 'stock', 'action' => 'create', 'resource' => 'marchandises', 'description' => 'Permet de créer des marchandises'],
            ['name' => 'edit.marchandises', 'display_name' => 'Modifier Marchandise', 'module' => 'stock', 'action' => 'edit', 'resource' => 'marchandises', 'description' => 'Permet de modifier des marchandises'],
            ['name' => 'delete.marchandises', 'display_name' => 'Supprimer Marchandise', 'module' => 'stock', 'action' => 'delete', 'resource' => 'marchandises', 'description' => 'Permet de supprimer des marchandises'],

            // Sorties Stock MP
            ['name' => 'view.sortie_stock_mp', 'display_name' => 'Voir Sortie Stock MP', 'module' => 'stock', 'action' => 'view', 'resource' => 'sortie_stock_mp', 'description' => 'Permet de voir les sorties de stock de matières premières'],
            ['name' => 'create.sortie_stock_mp', 'display_name' => 'Créer Sortie Stock MP', 'module' => 'stock', 'action' => 'create', 'resource' => 'sortie_stock_mp', 'description' => 'Permet de créer des sorties de stock de matières premières'],
            ['name' => 'edit.sortie_stock_mp', 'display_name' => 'Modifier Sortie Stock MP', 'module' => 'stock', 'action' => 'edit', 'resource' => 'sortie_stock_mp', 'description' => 'Permet de modifier des sorties de stock de matières premières'],
            ['name' => 'delete.sortie_stock_mp', 'display_name' => 'Supprimer Sortie Stock MP', 'module' => 'stock', 'action' => 'delete', 'resource' => 'sortie_stock_mp', 'description' => 'Permet de supprimer des sorties de stock de matières premières'],

            // Stocks par Entrepôt
            ['name' => 'view.stocks_par_entrepot', 'display_name' => 'Voir Stocks par Entrepôt', 'module' => 'stock', 'action' => 'view', 'resource' => 'stocks_par_entrepot', 'description' => 'Permet de voir les stocks par entrepôt'],
            ['name' => 'edit.stocks_par_entrepot', 'display_name' => 'Modifier Stocks par Entrepôt', 'module' => 'stock', 'action' => 'edit', 'resource' => 'stocks_par_entrepot', 'description' => 'Permet de modifier les stocks par entrepôt'],

            // Alertes Stock
            ['name' => 'view.alertes_stock', 'display_name' => 'Voir Alertes Stock', 'module' => 'stock', 'action' => 'view', 'resource' => 'alertes_stock', 'description' => 'Permet de voir les alertes de stock'],

            // Mouvements Stock
            ['name' => 'view.mouvements_stock', 'display_name' => 'Voir Mouvements Stock', 'module' => 'stock', 'action' => 'view', 'resource' => 'mouvements_stock', 'description' => 'Permet de voir les mouvements de stock'],

            // Catégories Articles
            ['name' => 'view.categories_articles', 'display_name' => 'Voir Catégories Articles', 'module' => 'stock', 'action' => 'view', 'resource' => 'categories_articles', 'description' => 'Permet de voir les catégories d\'articles'],
            ['name' => 'create.categories_articles', 'display_name' => 'Créer Catégorie Article', 'module' => 'stock', 'action' => 'create', 'resource' => 'categories_articles', 'description' => 'Permet de créer des catégories d\'articles'],
            ['name' => 'edit.categories_articles', 'display_name' => 'Modifier Catégorie Article', 'module' => 'stock', 'action' => 'edit', 'resource' => 'categories_articles', 'description' => 'Permet de modifier des catégories d\'articles'],
            ['name' => 'delete.categories_articles', 'display_name' => 'Supprimer Catégorie Article', 'module' => 'stock', 'action' => 'delete', 'resource' => 'categories_articles', 'description' => 'Permet de supprimer des catégories d\'articles'],

            // ==================== MODULE COMPTABILITE (NOUVEAU) ====================

            // Plan Comptable
            ['name' => 'view.plan_comptable', 'display_name' => 'Voir Plan Comptable', 'module' => 'comptabilite', 'action' => 'view', 'resource' => 'plan_comptable', 'description' => 'Permet de voir le plan comptable'],

            // Écritures Comptables
            ['name' => 'view.ecritures_comptables', 'display_name' => 'Voir Écritures Comptables', 'module' => 'comptabilite', 'action' => 'view', 'resource' => 'ecritures_comptables', 'description' => 'Permet de voir les écritures comptables'],
            ['name' => 'create.ecritures_comptables', 'display_name' => 'Créer Écriture Comptable', 'module' => 'comptabilite', 'action' => 'create', 'resource' => 'ecritures_comptables', 'description' => 'Permet de créer des écritures comptables'],
            ['name' => 'edit.ecritures_comptables', 'display_name' => 'Modifier Écriture Comptable', 'module' => 'comptabilite', 'action' => 'edit', 'resource' => 'ecritures_comptables', 'description' => 'Permet de modifier des écritures comptables'],
            ['name' => 'delete.ecritures_comptables', 'display_name' => 'Supprimer Écriture Comptable', 'module' => 'comptabilite', 'action' => 'delete', 'resource' => 'ecritures_comptables', 'description' => 'Permet de supprimer des écritures comptables'],

            // Paramètres Comptables
            ['name' => 'view.parametres_comptables', 'display_name' => 'Voir Paramètres Comptables', 'module' => 'comptabilite', 'action' => 'view', 'resource' => 'parametres_comptables', 'description' => 'Permet de voir les paramètres comptables'],
            ['name' => 'edit.parametres_comptables', 'display_name' => 'Modifier Paramètres Comptables', 'module' => 'comptabilite', 'action' => 'edit', 'resource' => 'parametres_comptables', 'description' => 'Permet de modifier les paramètres comptables'],

            // Paramètres Comptables GesCom
            ['name' => 'view.parametres_comptables_gescom', 'display_name' => 'Voir Paramètres Comptables GesCom', 'module' => 'comptabilite', 'action' => 'view', 'resource' => 'parametres_comptables_gescom', 'description' => 'Permet de voir les paramètres comptables GesCom'],
            ['name' => 'create.parametres_comptables_gescom', 'display_name' => 'Créer Paramètres Comptables GesCom', 'module' => 'comptabilite', 'action' => 'create', 'resource' => 'parametres_comptables_gescom', 'description' => 'Permet de créer des paramètres comptables GesCom'],
            ['name' => 'edit.parametres_comptables_gescom', 'display_name' => 'Modifier Paramètres Comptables GesCom', 'module' => 'comptabilite', 'action' => 'edit', 'resource' => 'parametres_comptables_gescom', 'description' => 'Permet de modifier des paramètres comptables GesCom'],
            ['name' => 'delete.parametres_comptables_gescom', 'display_name' => 'Supprimer Paramètres Comptables GesCom', 'module' => 'comptabilite', 'action' => 'delete', 'resource' => 'parametres_comptables_gescom', 'description' => 'Permet de supprimer des paramètres comptables GesCom'],

            // Paramètres Comptables MP
            ['name' => 'view.parametres_comptables_mp', 'display_name' => 'Voir Paramètres Comptables MP', 'module' => 'comptabilite', 'action' => 'view', 'resource' => 'parametres_comptables_mp', 'description' => 'Permet de voir les paramètres comptables MP'],
            ['name' => 'create.parametres_comptables_mp', 'display_name' => 'Créer Paramètres Comptables MP', 'module' => 'comptabilite', 'action' => 'create', 'resource' => 'parametres_comptables_mp', 'description' => 'Permet de créer des paramètres comptables MP'],
            ['name' => 'edit.parametres_comptables_mp', 'display_name' => 'Modifier Paramètres Comptables MP', 'module' => 'comptabilite', 'action' => 'edit', 'resource' => 'parametres_comptables_mp', 'description' => 'Permet de modifier des paramètres comptables MP'],
            ['name' => 'delete.parametres_comptables_mp', 'display_name' => 'Supprimer Paramètres Comptables MP', 'module' => 'comptabilite', 'action' => 'delete', 'resource' => 'parametres_comptables_mp', 'description' => 'Permet de supprimer des paramètres comptables MP'],

            // Paramètres Comptables Gespro
            ['name' => 'view.parametres_comptables_gespro', 'display_name' => 'Voir Paramètres Comptables Gespro', 'module' => 'comptabilite', 'action' => 'view', 'resource' => 'parametres_comptables_gespro', 'description' => 'Permet de voir les paramètres comptables Gespro'],
            ['name' => 'edit.parametres_comptables_gespro', 'display_name' => 'Modifier Paramètres Comptables Gespro', 'module' => 'comptabilite', 'action' => 'edit', 'resource' => 'parametres_comptables_gespro', 'description' => 'Permet de modifier les paramètres comptables Gespro'],

            // Comptes Standards
            ['name' => 'view.comptes_standards', 'display_name' => 'Voir Comptes Standards', 'module' => 'comptabilite', 'action' => 'view', 'resource' => 'comptes_standards', 'description' => 'Permet de voir les comptes standards'],
            ['name' => 'create.comptes_standards', 'display_name' => 'Créer Compte Standard', 'module' => 'comptabilite', 'action' => 'create', 'resource' => 'comptes_standards', 'description' => 'Permet de créer des comptes standards'],
            ['name' => 'edit.comptes_standards', 'display_name' => 'Modifier Compte Standard', 'module' => 'comptabilite', 'action' => 'edit', 'resource' => 'comptes_standards', 'description' => 'Permet de modifier des comptes standards'],
            ['name' => 'delete.comptes_standards', 'display_name' => 'Supprimer Compte Standard', 'module' => 'comptabilite', 'action' => 'delete', 'resource' => 'comptes_standards', 'description' => 'Permet de supprimer des comptes standards'],

            // Écritures Comptables GesCom
            ['name' => 'view.ecritures_comptables_gescom', 'display_name' => 'Voir Écritures Comptables GesCom', 'module' => 'comptabilite', 'action' => 'view', 'resource' => 'ecritures_comptables_gescom', 'description' => 'Permet de voir les écritures comptables GesCom'],

            // Chiffre Mensuel Comptable
            ['name' => 'view.chiffre_mensuel_comptable', 'display_name' => 'Voir Chiffre Mensuel Comptable', 'module' => 'comptabilite', 'action' => 'view', 'resource' => 'chiffre_mensuel_comptable', 'description' => 'Permet de voir le chiffre mensuel comptable'],

            // ==================== MODULE VENTE (ENRICHISSEMENT) ====================

            // Bordereau Livraison
            ['name' => 'view.bordereau_livraison', 'display_name' => 'Voir Bordereau Livraison', 'module' => 'vente', 'action' => 'view', 'resource' => 'bordereau_livraison', 'description' => 'Permet de voir les bordereaux de livraison'],
            ['name' => 'create.bordereau_livraison', 'display_name' => 'Créer Bordereau Livraison', 'module' => 'vente', 'action' => 'create', 'resource' => 'bordereau_livraison', 'description' => 'Permet de créer des bordereaux de livraison'],
            ['name' => 'edit.bordereau_livraison', 'display_name' => 'Modifier Bordereau Livraison', 'module' => 'vente', 'action' => 'edit', 'resource' => 'bordereau_livraison', 'description' => 'Permet de modifier des bordereaux de livraison'],
            ['name' => 'validate.bordereau_livraison', 'display_name' => 'Valider Bordereau Livraison', 'module' => 'vente', 'action' => 'validate', 'resource' => 'bordereau_livraison', 'description' => 'Permet de valider des bordereaux de livraison'],

            // Conversion BL→Facture
            ['name' => 'view.conversion_bl_facture', 'display_name' => 'Voir Conversion BL→Facture', 'module' => 'vente', 'action' => 'view', 'resource' => 'conversion_bl_facture', 'description' => 'Permet de voir les conversions BL→Facture'],
            ['name' => 'execute.conversion_bl_facture', 'display_name' => 'Exécuter Conversion BL→Facture', 'module' => 'vente', 'action' => 'execute', 'resource' => 'conversion_bl_facture', 'description' => 'Permet d\'exécuter des conversions BL→Facture'],

            // Règlements
            ['name' => 'view.reglements', 'display_name' => 'Voir Règlements', 'module' => 'vente', 'action' => 'view', 'resource' => 'reglements', 'description' => 'Permet de voir les règlements'],
            ['name' => 'create.reglements', 'display_name' => 'Créer Règlement', 'module' => 'vente', 'action' => 'create', 'resource' => 'reglements', 'description' => 'Permet de créer des règlements'],
            ['name' => 'edit.reglements', 'display_name' => 'Modifier Règlement', 'module' => 'vente', 'action' => 'edit', 'resource' => 'reglements', 'description' => 'Permet de modifier des règlements'],
            ['name' => 'delete.reglements', 'display_name' => 'Supprimer Règlement', 'module' => 'vente', 'action' => 'delete', 'resource' => 'reglements', 'description' => 'Permet de supprimer des règlements'],

            // Avoirs
            ['name' => 'view.avoirs', 'display_name' => 'Voir Avoirs', 'module' => 'vente', 'action' => 'view', 'resource' => 'avoirs', 'description' => 'Permet de voir les avoirs'],
            ['name' => 'create.avoirs', 'display_name' => 'Créer Avoir', 'module' => 'vente', 'action' => 'create', 'resource' => 'avoirs', 'description' => 'Permet de créer des avoirs'],
            ['name' => 'edit.avoirs', 'display_name' => 'Modifier Avoir', 'module' => 'vente', 'action' => 'edit', 'resource' => 'avoirs', 'description' => 'Permet de modifier des avoirs'],
            ['name' => 'delete.avoirs', 'display_name' => 'Supprimer Avoir', 'module' => 'vente', 'action' => 'delete', 'resource' => 'avoirs', 'description' => 'Permet de supprimer des avoirs'],
            ['name' => 'validate.avoirs', 'display_name' => 'Valider Avoir', 'module' => 'vente', 'action' => 'validate', 'resource' => 'avoirs', 'description' => 'Permet de valider des avoirs'],

            // Consultation Règlements
            ['name' => 'view.consultation_reglements', 'display_name' => 'Voir Consultation Règlements', 'module' => 'vente', 'action' => 'view', 'resource' => 'consultation_reglements', 'description' => 'Permet de consulter les règlements'],

            // Facture Manuelle
            ['name' => 'view.facture_manuelle', 'display_name' => 'Voir Facture Manuelle', 'module' => 'vente', 'action' => 'view', 'resource' => 'facture_manuelle', 'description' => 'Permet de voir les factures manuelles'],
            ['name' => 'create.facture_manuelle', 'display_name' => 'Créer Facture Manuelle', 'module' => 'vente', 'action' => 'create', 'resource' => 'facture_manuelle', 'description' => 'Permet de créer des factures manuelles'],

            // Consultation Proforma
            ['name' => 'view.consultation_proforma', 'display_name' => 'Voir Consultation Proforma', 'module' => 'vente', 'action' => 'view', 'resource' => 'consultation_proforma', 'description' => 'Permet de consulter les proformas'],

            // Commissions
            ['name' => 'view.commissions', 'display_name' => 'Voir Commissions', 'module' => 'vente', 'action' => 'view', 'resource' => 'commissions', 'description' => 'Permet de voir les commissions'],

            // ==================== MODULE PRODUCTION (ENRICHISSEMENT) ====================

            // Ordres Production MP
            ['name' => 'view.ordres_production_mp', 'display_name' => 'Voir Ordres Production MP', 'module' => 'production', 'action' => 'view', 'resource' => 'ordres_production_mp', 'description' => 'Permet de voir les ordres de production de matières premières'],
            ['name' => 'create.ordres_production_mp', 'display_name' => 'Créer Ordre Production MP', 'module' => 'production', 'action' => 'create', 'resource' => 'ordres_production_mp', 'description' => 'Permet de créer des ordres de production de matières premières'],
            ['name' => 'edit.ordres_production_mp', 'display_name' => 'Modifier Ordre Production MP', 'module' => 'production', 'action' => 'edit', 'resource' => 'ordres_production_mp', 'description' => 'Permet de modifier des ordres de production de matières premières'],
            ['name' => 'delete.ordres_production_mp', 'display_name' => 'Supprimer Ordre Production MP', 'module' => 'production', 'action' => 'delete', 'resource' => 'ordres_production_mp', 'description' => 'Permet de supprimer des ordres de production de matières premières'],
            ['name' => 'validate.ordres_production_mp', 'display_name' => 'Valider Ordre Production MP', 'module' => 'production', 'action' => 'validate', 'resource' => 'ordres_production_mp', 'description' => 'Permet de valider des ordres de production de matières premières'],

            // Ordres Production Marchandise
            ['name' => 'view.ordres_production_marchandise', 'display_name' => 'Voir Ordres Production Marchandise', 'module' => 'production', 'action' => 'view', 'resource' => 'ordres_production_marchandise', 'description' => 'Permet de voir les ordres de production de marchandises'],
            ['name' => 'create.ordres_production_marchandise', 'display_name' => 'Créer Ordre Production Marchandise', 'module' => 'production', 'action' => 'create', 'resource' => 'ordres_production_marchandise', 'description' => 'Permet de créer des ordres de production de marchandises'],
            ['name' => 'edit.ordres_production_marchandise', 'display_name' => 'Modifier Ordre Production Marchandise', 'module' => 'production', 'action' => 'edit', 'resource' => 'ordres_production_marchandise', 'description' => 'Permet de modifier des ordres de production de marchandises'],
            ['name' => 'delete.ordres_production_marchandise', 'display_name' => 'Supprimer Ordre Production Marchandise', 'module' => 'production', 'action' => 'delete', 'resource' => 'ordres_production_marchandise', 'description' => 'Permet de supprimer des ordres de production de marchandises'],
            ['name' => 'validate.ordres_production_marchandise', 'display_name' => 'Valider Ordre Production Marchandise', 'module' => 'production', 'action' => 'validate', 'resource' => 'ordres_production_marchandise', 'description' => 'Permet de valider des ordres de production de marchandises'],

            // Productions MP
            ['name' => 'view.productions_mp', 'display_name' => 'Voir Productions MP', 'module' => 'production', 'action' => 'view', 'resource' => 'productions_mp', 'description' => 'Permet de voir les productions de matières premières'],
            ['name' => 'create.productions_mp', 'display_name' => 'Créer Production MP', 'module' => 'production', 'action' => 'create', 'resource' => 'productions_mp', 'description' => 'Permet de créer des productions de matières premières'],
            ['name' => 'edit.productions_mp', 'display_name' => 'Modifier Production MP', 'module' => 'production', 'action' => 'edit', 'resource' => 'productions_mp', 'description' => 'Permet de modifier des productions de matières premières'],
            ['name' => 'delete.productions_mp', 'display_name' => 'Supprimer Production MP', 'module' => 'production', 'action' => 'delete', 'resource' => 'productions_mp', 'description' => 'Permet de supprimer des productions de matières premières'],
            ['name' => 'validate.productions_mp', 'display_name' => 'Valider Production MP', 'module' => 'production', 'action' => 'validate', 'resource' => 'productions_mp', 'description' => 'Permet de valider des productions de matières premières'],

            // Productions Marchandise
            ['name' => 'view.productions_marchandise', 'display_name' => 'Voir Productions Marchandise', 'module' => 'production', 'action' => 'view', 'resource' => 'productions_marchandise', 'description' => 'Permet de voir les productions de marchandises'],
            ['name' => 'create.productions_marchandise', 'display_name' => 'Créer Production Marchandise', 'module' => 'production', 'action' => 'create', 'resource' => 'productions_marchandise', 'description' => 'Permet de créer des productions de marchandises'],
            ['name' => 'edit.productions_marchandise', 'display_name' => 'Modifier Production Marchandise', 'module' => 'production', 'action' => 'edit', 'resource' => 'productions_marchandise', 'description' => 'Permet de modifier des productions de marchandises'],
            ['name' => 'delete.productions_marchandise', 'display_name' => 'Supprimer Production Marchandise', 'module' => 'production', 'action' => 'delete', 'resource' => 'productions_marchandise', 'description' => 'Permet de supprimer des productions de marchandises'],
            ['name' => 'validate.productions_marchandise', 'display_name' => 'Valider Production Marchandise', 'module' => 'production', 'action' => 'validate', 'resource' => 'productions_marchandise', 'description' => 'Permet de valider des productions de marchandises'],

            // Écritures Comptables Production
            ['name' => 'view.ecritures_comptables_production', 'display_name' => 'Voir Écritures Comptables Production', 'module' => 'production', 'action' => 'view', 'resource' => 'ecritures_comptables_production', 'description' => 'Permet de voir les écritures comptables de production'],
        ];

        foreach ($permissions as $permission) {
            // Vérifier si la permission existe déjà
            $exists = DB::table('permissions')
                ->where('name', $permission['name'])
                ->exists();

            if (!$exists) {
                DB::table('permissions')->insert(array_merge($permission, [
                    'is_system' => true,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Liste des permissions à supprimer
        $permissionsToDelete = [
            // Paramétrage
            'view.conditionnement', 'create.conditionnement', 'edit.conditionnement', 'delete.conditionnement',
            'view.mode_paiement', 'create.mode_paiement', 'edit.mode_paiement', 'delete.mode_paiement',
            'view.taux_tva', 'create.taux_tva', 'edit.taux_tva', 'delete.taux_tva',
            'view.taux_remise', 'create.taux_remise', 'edit.taux_remise', 'delete.taux_remise',
            'view.type_avoir', 'create.type_avoir', 'edit.type_avoir', 'delete.type_avoir',
            'view.taux_precompte', 'create.taux_precompte', 'edit.taux_precompte', 'delete.taux_precompte',
            'view.motif_remise', 'create.motif_remise', 'edit.motif_remise', 'delete.motif_remise',
            'view.remise', 'create.remise', 'edit.remise', 'delete.remise',

            // Stock
            'view.series_lots', 'create.series_lots', 'edit.series_lots', 'delete.series_lots',
            'view.matieres_premieres', 'create.matieres_premieres', 'edit.matieres_premieres', 'delete.matieres_premieres',
            'view.categories_mp', 'create.categories_mp', 'edit.categories_mp', 'delete.categories_mp',
            'view.categories_marchandises', 'create.categories_marchandises', 'edit.categories_marchandises', 'delete.categories_marchandises',
            'view.marchandises', 'create.marchandises', 'edit.marchandises', 'delete.marchandises',
            'view.sortie_stock_mp', 'create.sortie_stock_mp', 'edit.sortie_stock_mp', 'delete.sortie_stock_mp',
            'view.stocks_par_entrepot', 'edit.stocks_par_entrepot',
            'view.alertes_stock',
            'view.mouvements_stock',
            'view.categories_articles', 'create.categories_articles', 'edit.categories_articles', 'delete.categories_articles',

            // Comptabilité
            'view.plan_comptable',
            'view.ecritures_comptables', 'create.ecritures_comptables', 'edit.ecritures_comptables', 'delete.ecritures_comptables',
            'view.parametres_comptables', 'edit.parametres_comptables',
            'view.parametres_comptables_gescom', 'create.parametres_comptables_gescom', 'edit.parametres_comptables_gescom', 'delete.parametres_comptables_gescom',
            'view.parametres_comptables_mp', 'create.parametres_comptables_mp', 'edit.parametres_comptables_mp', 'delete.parametres_comptables_mp',
            'view.parametres_comptables_gespro', 'edit.parametres_comptables_gespro',
            'view.comptes_standards', 'create.comptes_standards', 'edit.comptes_standards', 'delete.comptes_standards',
            'view.ecritures_comptables_gescom',
            'view.chiffre_mensuel_comptable',

            // Vente
            'view.bordereau_livraison', 'create.bordereau_livraison', 'edit.bordereau_livraison', 'validate.bordereau_livraison',
            'view.conversion_bl_facture', 'execute.conversion_bl_facture',
            'view.reglements', 'create.reglements', 'edit.reglements', 'delete.reglements',
            'view.avoirs', 'create.avoirs', 'edit.avoirs', 'delete.avoirs', 'validate.avoirs',
            'view.consultation_reglements',
            'view.facture_manuelle', 'create.facture_manuelle',
            'view.consultation_proforma',
            'view.commissions',

            // Production
            'view.ordres_production_mp', 'create.ordres_production_mp', 'edit.ordres_production_mp', 'delete.ordres_production_mp', 'validate.ordres_production_mp',
            'view.ordres_production_marchandise', 'create.ordres_production_marchandise', 'edit.ordres_production_marchandise', 'delete.ordres_production_marchandise', 'validate.ordres_production_marchandise',
            'view.productions_mp', 'create.productions_mp', 'edit.productions_mp', 'delete.productions_mp', 'validate.productions_mp',
            'view.productions_marchandise', 'create.productions_marchandise', 'edit.productions_marchandise', 'delete.productions_marchandise', 'validate.productions_marchandise',
            'view.ecritures_comptables_production',
        ];

        DB::table('permissions')
            ->whereIn('name', $permissionsToDelete)
            ->delete();
    }
};

