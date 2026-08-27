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
        // Ajouter les permissions CRUD complètes pour toutes les ressources
        $this->seedCRUDPermissions();
    }

    /**
     * Insérer toutes les permissions CRUD manquantes
     */
    private function seedCRUDPermissions(): void
    {
        $permissions = [
            // ==================== MODULE VENTE ====================
            // Proforma
            ['name' => 'create.proforma', 'display_name' => 'Créer Proforma', 'module' => 'vente', 'action' => 'create', 'resource' => 'proforma', 'description' => 'Permet de créer des proformas'],
            ['name' => 'edit.proforma', 'display_name' => 'Modifier Proforma', 'module' => 'vente', 'action' => 'edit', 'resource' => 'proforma', 'description' => 'Permet de modifier des proformas'],
            ['name' => 'delete.proforma', 'display_name' => 'Supprimer Proforma', 'module' => 'vente', 'action' => 'delete', 'resource' => 'proforma', 'description' => 'Permet de supprimer des proformas'],
            ['name' => 'validate.proforma', 'display_name' => 'Valider Proforma', 'module' => 'vente', 'action' => 'validate', 'resource' => 'proforma', 'description' => 'Permet de valider des proformas en factures'],

            // Facture
            ['name' => 'create.facture', 'display_name' => 'Créer Facture', 'module' => 'vente', 'action' => 'create', 'resource' => 'facture', 'description' => 'Permet de créer des factures'],
            ['name' => 'edit.facture', 'display_name' => 'Modifier Facture', 'module' => 'vente', 'action' => 'edit', 'resource' => 'facture', 'description' => 'Permet de modifier des factures'],
            ['name' => 'delete.facture', 'display_name' => 'Supprimer Facture', 'module' => 'vente', 'action' => 'delete', 'resource' => 'facture', 'description' => 'Permet de supprimer des factures'],
            ['name' => 'validate.facture', 'display_name' => 'Valider Facture', 'module' => 'vente', 'action' => 'validate', 'resource' => 'facture', 'description' => 'Permet de valider des factures'],
            ['name' => 'print.facture', 'display_name' => 'Imprimer Facture', 'module' => 'vente', 'action' => 'print', 'resource' => 'facture', 'description' => 'Permet d\'imprimer des factures'],

            // Facture Vente Direct
            ['name' => 'create.facture_vente_direct', 'display_name' => 'Créer Facture Vente Direct', 'module' => 'vente', 'action' => 'create', 'resource' => 'facture_vente_direct', 'description' => 'Permet de créer des factures de vente directe'],
            ['name' => 'edit.facture_vente_direct', 'display_name' => 'Modifier Facture Vente Direct', 'module' => 'vente', 'action' => 'edit', 'resource' => 'facture_vente_direct', 'description' => 'Permet de modifier des factures de vente directe'],
            ['name' => 'delete.facture_vente_direct', 'display_name' => 'Supprimer Facture Vente Direct', 'module' => 'vente', 'action' => 'delete', 'resource' => 'facture_vente_direct', 'description' => 'Permet de supprimer des factures de vente directe'],

            // Facture Avoir
            ['name' => 'create.facture_avoir', 'display_name' => 'Créer Facture Avoir', 'module' => 'vente', 'action' => 'create', 'resource' => 'facture_avoir', 'description' => 'Permet de créer des factures d\'avoir'],
            ['name' => 'edit.facture_avoir', 'display_name' => 'Modifier Facture Avoir', 'module' => 'vente', 'action' => 'edit', 'resource' => 'facture_avoir', 'description' => 'Permet de modifier des factures d\'avoir'],
            ['name' => 'delete.facture_avoir', 'display_name' => 'Supprimer Facture Avoir', 'module' => 'vente', 'action' => 'delete', 'resource' => 'facture_avoir', 'description' => 'Permet de supprimer des factures d\'avoir'],

            // Gestion des Livraisons
            ['name' => 'create.gestion_livraisons', 'display_name' => 'Créer Livraison', 'module' => 'vente', 'action' => 'create', 'resource' => 'gestion_livraisons', 'description' => 'Permet de créer des livraisons'],
            ['name' => 'edit.gestion_livraisons', 'display_name' => 'Modifier Livraison', 'module' => 'vente', 'action' => 'edit', 'resource' => 'gestion_livraisons', 'description' => 'Permet de modifier des livraisons'],
            ['name' => 'delete.gestion_livraisons', 'display_name' => 'Supprimer Livraison', 'module' => 'vente', 'action' => 'delete', 'resource' => 'gestion_livraisons', 'description' => 'Permet de supprimer des livraisons'],
            ['name' => 'validate.gestion_livraisons', 'display_name' => 'Valider Livraison', 'module' => 'vente', 'action' => 'validate', 'resource' => 'gestion_livraisons', 'description' => 'Permet de valider des livraisons'],

            // Transporteurs
            ['name' => 'create.transporteurs', 'display_name' => 'Créer Transporteur', 'module' => 'vente', 'action' => 'create', 'resource' => 'transporteurs', 'description' => 'Permet de créer des transporteurs'],
            ['name' => 'edit.transporteurs', 'display_name' => 'Modifier Transporteur', 'module' => 'vente', 'action' => 'edit', 'resource' => 'transporteurs', 'description' => 'Permet de modifier des transporteurs'],
            ['name' => 'delete.transporteurs', 'display_name' => 'Supprimer Transporteur', 'module' => 'vente', 'action' => 'delete', 'resource' => 'transporteurs', 'description' => 'Permet de supprimer des transporteurs'],

            // Vendeur
            ['name' => 'create.vendeur', 'display_name' => 'Créer Vendeur', 'module' => 'vente', 'action' => 'create', 'resource' => 'vendeur', 'description' => 'Permet de créer des vendeurs'],
            ['name' => 'edit.vendeur', 'display_name' => 'Modifier Vendeur', 'module' => 'vente', 'action' => 'edit', 'resource' => 'vendeur', 'description' => 'Permet de modifier des vendeurs'],
            ['name' => 'delete.vendeur', 'display_name' => 'Supprimer Vendeur', 'module' => 'vente', 'action' => 'delete', 'resource' => 'vendeur', 'description' => 'Permet de supprimer des vendeurs'],

            // ==================== MODULE COMMERCIAL ====================
            // Liste Client
            ['name' => 'create.liste_client', 'display_name' => 'Créer Client', 'module' => 'commercial', 'action' => 'create', 'resource' => 'liste_client', 'description' => 'Permet de créer des clients'],
            ['name' => 'edit.liste_client', 'display_name' => 'Modifier Client', 'module' => 'commercial', 'action' => 'edit', 'resource' => 'liste_client', 'description' => 'Permet de modifier des clients'],
            ['name' => 'delete.liste_client', 'display_name' => 'Supprimer Client', 'module' => 'commercial', 'action' => 'delete', 'resource' => 'liste_client', 'description' => 'Permet de supprimer des clients'],

            // Commerciaux
            ['name' => 'create.commerciaux', 'display_name' => 'Créer Commercial', 'module' => 'commercial', 'action' => 'create', 'resource' => 'commerciaux', 'description' => 'Permet de créer des commerciaux'],
            ['name' => 'edit.commerciaux', 'display_name' => 'Modifier Commercial', 'module' => 'commercial', 'action' => 'edit', 'resource' => 'commerciaux', 'description' => 'Permet de modifier des commerciaux'],
            ['name' => 'delete.commerciaux', 'display_name' => 'Supprimer Commercial', 'module' => 'commercial', 'action' => 'delete', 'resource' => 'commerciaux', 'description' => 'Permet de supprimer des commerciaux'],

            // Gestion des Créances
            ['name' => 'create.gestion_creances', 'display_name' => 'Créer Créance', 'module' => 'commercial', 'action' => 'create', 'resource' => 'gestion_creances', 'description' => 'Permet de créer des créances'],
            ['name' => 'edit.gestion_creances', 'display_name' => 'Modifier Créance', 'module' => 'commercial', 'action' => 'edit', 'resource' => 'gestion_creances', 'description' => 'Permet de modifier des créances'],
            ['name' => 'delete.gestion_creances', 'display_name' => 'Supprimer Créance', 'module' => 'commercial', 'action' => 'delete', 'resource' => 'gestion_creances', 'description' => 'Permet de supprimer des créances'],

            // ==================== MODULE STOCK ====================
            // Liste Article
            ['name' => 'create.liste_article', 'display_name' => 'Créer Article', 'module' => 'stock', 'action' => 'create', 'resource' => 'liste_article', 'description' => 'Permet de créer des articles'],
            ['name' => 'edit.liste_article', 'display_name' => 'Modifier Article', 'module' => 'stock', 'action' => 'edit', 'resource' => 'liste_article', 'description' => 'Permet de modifier des articles'],
            ['name' => 'delete.liste_article', 'display_name' => 'Supprimer Article', 'module' => 'stock', 'action' => 'delete', 'resource' => 'liste_article', 'description' => 'Permet de supprimer des articles'],

            // Familles Articles
            ['name' => 'create.familles_articles', 'display_name' => 'Créer Famille Article', 'module' => 'stock', 'action' => 'create', 'resource' => 'familles_articles', 'description' => 'Permet de créer des familles d\'articles'],
            ['name' => 'edit.familles_articles', 'display_name' => 'Modifier Famille Article', 'module' => 'stock', 'action' => 'edit', 'resource' => 'familles_articles', 'description' => 'Permet de modifier des familles d\'articles'],
            ['name' => 'delete.familles_articles', 'display_name' => 'Supprimer Famille Article', 'module' => 'stock', 'action' => 'delete', 'resource' => 'familles_articles', 'description' => 'Permet de supprimer des familles d\'articles'],

            // Entrée Stock
            ['name' => 'create.entree_stock', 'display_name' => 'Créer Entrée Stock', 'module' => 'stock', 'action' => 'create', 'resource' => 'entree_stock', 'description' => 'Permet de créer des entrées de stock'],
            ['name' => 'edit.entree_stock', 'display_name' => 'Modifier Entrée Stock', 'module' => 'stock', 'action' => 'edit', 'resource' => 'entree_stock', 'description' => 'Permet de modifier des entrées de stock'],
            ['name' => 'delete.entree_stock', 'display_name' => 'Supprimer Entrée Stock', 'module' => 'stock', 'action' => 'delete', 'resource' => 'entree_stock', 'description' => 'Permet de supprimer des entrées de stock'],
            ['name' => 'validate.entree_stock', 'display_name' => 'Valider Entrée Stock', 'module' => 'stock', 'action' => 'validate', 'resource' => 'entree_stock', 'description' => 'Permet de valider des entrées de stock'],

            // Sortie Stock
            ['name' => 'create.sortie_stock', 'display_name' => 'Créer Sortie Stock', 'module' => 'stock', 'action' => 'create', 'resource' => 'sortie_stock', 'description' => 'Permet de créer des sorties de stock'],
            ['name' => 'edit.sortie_stock', 'display_name' => 'Modifier Sortie Stock', 'module' => 'stock', 'action' => 'edit', 'resource' => 'sortie_stock', 'description' => 'Permet de modifier des sorties de stock'],
            ['name' => 'delete.sortie_stock', 'display_name' => 'Supprimer Sortie Stock', 'module' => 'stock', 'action' => 'delete', 'resource' => 'sortie_stock', 'description' => 'Permet de supprimer des sorties de stock'],
            ['name' => 'validate.sortie_stock', 'display_name' => 'Valider Sortie Stock', 'module' => 'stock', 'action' => 'validate', 'resource' => 'sortie_stock', 'description' => 'Permet de valider des sorties de stock'],

            // Saisie Inventaire
            ['name' => 'create.saisie_inventaire', 'display_name' => 'Créer Inventaire', 'module' => 'stock', 'action' => 'create', 'resource' => 'saisie_inventaire', 'description' => 'Permet de créer des inventaires'],
            ['name' => 'edit.saisie_inventaire', 'display_name' => 'Modifier Inventaire', 'module' => 'stock', 'action' => 'edit', 'resource' => 'saisie_inventaire', 'description' => 'Permet de modifier des inventaires'],
            ['name' => 'delete.saisie_inventaire', 'display_name' => 'Supprimer Inventaire', 'module' => 'stock', 'action' => 'delete', 'resource' => 'saisie_inventaire', 'description' => 'Permet de supprimer des inventaires'],
            ['name' => 'validate.saisie_inventaire', 'display_name' => 'Valider Inventaire', 'module' => 'stock', 'action' => 'validate', 'resource' => 'saisie_inventaire', 'description' => 'Permet de valider des inventaires'],

            // ==================== MODULE TRÉSORERIE ====================
            // Banque
            ['name' => 'create.banque', 'display_name' => 'Créer Banque', 'module' => 'tresorerie', 'action' => 'create', 'resource' => 'banque', 'description' => 'Permet de créer des banques'],
            ['name' => 'edit.banque', 'display_name' => 'Modifier Banque', 'module' => 'tresorerie', 'action' => 'edit', 'resource' => 'banque', 'description' => 'Permet de modifier des banques'],
            ['name' => 'delete.banque', 'display_name' => 'Supprimer Banque', 'module' => 'tresorerie', 'action' => 'delete', 'resource' => 'banque', 'description' => 'Permet de supprimer des banques'],

            // Saisie Encaissement
            ['name' => 'create.saisie_encaissement', 'display_name' => 'Créer Encaissement', 'module' => 'tresorerie', 'action' => 'create', 'resource' => 'saisie_encaissement', 'description' => 'Permet de créer des encaissements'],
            ['name' => 'edit.saisie_encaissement', 'display_name' => 'Modifier Encaissement', 'module' => 'tresorerie', 'action' => 'edit', 'resource' => 'saisie_encaissement', 'description' => 'Permet de modifier des encaissements'],
            ['name' => 'delete.saisie_encaissement', 'display_name' => 'Supprimer Encaissement', 'module' => 'tresorerie', 'action' => 'delete', 'resource' => 'saisie_encaissement', 'description' => 'Permet de supprimer des encaissements'],
            ['name' => 'validate.saisie_encaissement', 'display_name' => 'Valider Encaissement', 'module' => 'tresorerie', 'action' => 'validate', 'resource' => 'saisie_encaissement', 'description' => 'Permet de valider des encaissements'],

            // Saisie Décaissement
            ['name' => 'create.saisie_decaissement', 'display_name' => 'Créer Décaissement', 'module' => 'tresorerie', 'action' => 'create', 'resource' => 'saisie_decaissement', 'description' => 'Permet de créer des décaissements'],
            ['name' => 'edit.saisie_decaissement', 'display_name' => 'Modifier Décaissement', 'module' => 'tresorerie', 'action' => 'edit', 'resource' => 'saisie_decaissement', 'description' => 'Permet de modifier des décaissements'],
            ['name' => 'delete.saisie_decaissement', 'display_name' => 'Supprimer Décaissement', 'module' => 'tresorerie', 'action' => 'delete', 'resource' => 'saisie_decaissement', 'description' => 'Permet de supprimer des décaissements'],
            ['name' => 'validate.saisie_decaissement', 'display_name' => 'Valider Décaissement', 'module' => 'tresorerie', 'action' => 'validate', 'resource' => 'saisie_decaissement', 'description' => 'Permet de valider des décaissements'],

            // Saisie Avance sur Achat
            ['name' => 'create.saisie_avance_achat', 'display_name' => 'Créer Avance sur Achat', 'module' => 'tresorerie', 'action' => 'create', 'resource' => 'saisie_avance_achat', 'description' => 'Permet de créer des avances sur achat'],
            ['name' => 'edit.saisie_avance_achat', 'display_name' => 'Modifier Avance sur Achat', 'module' => 'tresorerie', 'action' => 'edit', 'resource' => 'saisie_avance_achat', 'description' => 'Permet de modifier des avances sur achat'],
            ['name' => 'delete.saisie_avance_achat', 'display_name' => 'Supprimer Avance sur Achat', 'module' => 'tresorerie', 'action' => 'delete', 'resource' => 'saisie_avance_achat', 'description' => 'Permet de supprimer des avances sur achat'],

            // Clôture Journalière
            ['name' => 'create.cloture_journaliere', 'display_name' => 'Créer Clôture', 'module' => 'tresorerie', 'action' => 'create', 'resource' => 'cloture_journaliere', 'description' => 'Permet de créer des clôtures journalières'],
            ['name' => 'edit.cloture_journaliere', 'display_name' => 'Modifier Clôture', 'module' => 'tresorerie', 'action' => 'edit', 'resource' => 'cloture_journaliere', 'description' => 'Permet de modifier des clôtures journalières'],
            ['name' => 'delete.cloture_journaliere', 'display_name' => 'Supprimer Clôture', 'module' => 'tresorerie', 'action' => 'delete', 'resource' => 'cloture_journaliere', 'description' => 'Permet de supprimer des clôtures journalières'],
            ['name' => 'validate.cloture_journaliere', 'display_name' => 'Valider Clôture', 'module' => 'tresorerie', 'action' => 'validate', 'resource' => 'cloture_journaliere', 'description' => 'Permet de valider des clôtures journalières'],

            // Configuration Caisses
            ['name' => 'create.configuration_caisses', 'display_name' => 'Créer Caisse', 'module' => 'tresorerie', 'action' => 'create', 'resource' => 'configuration_caisses', 'description' => 'Permet de créer des caisses'],
            ['name' => 'edit.configuration_caisses', 'display_name' => 'Modifier Caisse', 'module' => 'tresorerie', 'action' => 'edit', 'resource' => 'configuration_caisses', 'description' => 'Permet de modifier des caisses'],
            ['name' => 'delete.configuration_caisses', 'display_name' => 'Supprimer Caisse', 'module' => 'tresorerie', 'action' => 'delete', 'resource' => 'configuration_caisses', 'description' => 'Permet de supprimer des caisses'],

            // Gestion Caissiers
            ['name' => 'create.gestion_caissiers', 'display_name' => 'Créer Caissier', 'module' => 'tresorerie', 'action' => 'create', 'resource' => 'gestion_caissiers', 'description' => 'Permet de créer des caissiers'],
            ['name' => 'edit.gestion_caissiers', 'display_name' => 'Modifier Caissier', 'module' => 'tresorerie', 'action' => 'edit', 'resource' => 'gestion_caissiers', 'description' => 'Permet de modifier des caissiers'],
            ['name' => 'delete.gestion_caissiers', 'display_name' => 'Supprimer Caissier', 'module' => 'tresorerie', 'action' => 'delete', 'resource' => 'gestion_caissiers', 'description' => 'Permet de supprimer des caissiers'],

            // Gestion Mouvements Caisse
            ['name' => 'create.gestion_mouvements_caisse', 'display_name' => 'Créer Mouvement Caisse', 'module' => 'tresorerie', 'action' => 'create', 'resource' => 'gestion_mouvements_caisse', 'description' => 'Permet de créer des mouvements de caisse'],
            ['name' => 'edit.gestion_mouvements_caisse', 'display_name' => 'Modifier Mouvement Caisse', 'module' => 'tresorerie', 'action' => 'edit', 'resource' => 'gestion_mouvements_caisse', 'description' => 'Permet de modifier des mouvements de caisse'],
            ['name' => 'delete.gestion_mouvements_caisse', 'display_name' => 'Supprimer Mouvement Caisse', 'module' => 'tresorerie', 'action' => 'delete', 'resource' => 'gestion_mouvements_caisse', 'description' => 'Permet de supprimer des mouvements de caisse'],

            // ==================== MODULE PRODUCTION ====================
            // Ordre de Production
            ['name' => 'create.ordre_production', 'display_name' => 'Créer Ordre de Production', 'module' => 'production', 'action' => 'create', 'resource' => 'ordre_production', 'description' => 'Permet de créer des ordres de production'],
            ['name' => 'edit.ordre_production', 'display_name' => 'Modifier Ordre de Production', 'module' => 'production', 'action' => 'edit', 'resource' => 'ordre_production', 'description' => 'Permet de modifier des ordres de production'],
            ['name' => 'delete.ordre_production', 'display_name' => 'Supprimer Ordre de Production', 'module' => 'production', 'action' => 'delete', 'resource' => 'ordre_production', 'description' => 'Permet de supprimer des ordres de production'],
            ['name' => 'validate.ordre_production', 'display_name' => 'Valider Ordre de Production', 'module' => 'production', 'action' => 'validate', 'resource' => 'ordre_production', 'description' => 'Permet de valider des ordres de production'],

            // Production
            ['name' => 'create.production', 'display_name' => 'Créer Production', 'module' => 'production', 'action' => 'create', 'resource' => 'production', 'description' => 'Permet de créer des productions'],
            ['name' => 'edit.production', 'display_name' => 'Modifier Production', 'module' => 'production', 'action' => 'edit', 'resource' => 'production', 'description' => 'Permet de modifier des productions'],
            ['name' => 'delete.production', 'display_name' => 'Supprimer Production', 'module' => 'production', 'action' => 'delete', 'resource' => 'production', 'description' => 'Permet de supprimer des productions'],
            ['name' => 'validate.production', 'display_name' => 'Valider Production', 'module' => 'production', 'action' => 'validate', 'resource' => 'production', 'description' => 'Permet de valider des productions'],

            // ==================== MODULE PARAMÉTRAGE ====================
            // Villes
            ['name' => 'create.villes', 'display_name' => 'Créer Ville', 'module' => 'parametrage', 'action' => 'create', 'resource' => 'villes', 'description' => 'Permet de créer des villes'],
            ['name' => 'edit.villes', 'display_name' => 'Modifier Ville', 'module' => 'parametrage', 'action' => 'edit', 'resource' => 'villes', 'description' => 'Permet de modifier des villes'],
            ['name' => 'delete.villes', 'display_name' => 'Supprimer Ville', 'module' => 'parametrage', 'action' => 'delete', 'resource' => 'villes', 'description' => 'Permet de supprimer des villes'],

            // Agence
            ['name' => 'create.agence', 'display_name' => 'Créer Agence', 'module' => 'parametrage', 'action' => 'create', 'resource' => 'agence', 'description' => 'Permet de créer des agences'],
            ['name' => 'edit.agence', 'display_name' => 'Modifier Agence', 'module' => 'parametrage', 'action' => 'edit', 'resource' => 'agence', 'description' => 'Permet de modifier des agences'],
            ['name' => 'delete.agence', 'display_name' => 'Supprimer Agence', 'module' => 'parametrage', 'action' => 'delete', 'resource' => 'agence', 'description' => 'Permet de supprimer des agences'],

            // Paramètre Société
            ['name' => 'edit.parametre_societe', 'display_name' => 'Modifier Paramètres Société', 'module' => 'parametrage', 'action' => 'edit', 'resource' => 'parametre_societe', 'description' => 'Permet de modifier les paramètres de la société'],

            // Utilisateurs
            ['name' => 'create.utilisateurs', 'display_name' => 'Créer Utilisateur', 'module' => 'parametrage', 'action' => 'create', 'resource' => 'utilisateurs', 'description' => 'Permet de créer des utilisateurs'],
            ['name' => 'edit.utilisateurs', 'display_name' => 'Modifier Utilisateur', 'module' => 'parametrage', 'action' => 'edit', 'resource' => 'utilisateurs', 'description' => 'Permet de modifier des utilisateurs'],
            ['name' => 'delete.utilisateurs', 'display_name' => 'Supprimer Utilisateur', 'module' => 'parametrage', 'action' => 'delete', 'resource' => 'utilisateurs', 'description' => 'Permet de supprimer des utilisateurs'],

            // Gestion des accès
            ['name' => 'edit.gestion_acces', 'display_name' => 'Modifier Accès', 'module' => 'parametrage', 'action' => 'edit', 'resource' => 'gestion_acces', 'description' => 'Permet de modifier les accès utilisateurs'],

            // Import/Export
            ['name' => 'execute.import', 'display_name' => 'Exécuter Import', 'module' => 'parametrage', 'action' => 'execute', 'resource' => 'import', 'description' => 'Permet d\'exécuter des imports'],
            ['name' => 'execute.export', 'display_name' => 'Exécuter Export', 'module' => 'parametrage', 'action' => 'execute', 'resource' => 'export', 'description' => 'Permet d\'exécuter des exports'],

            // ==================== MODULE ADMINISTRATION ====================
            // Gestion des rôles et permissions
            ['name' => 'create.gestion_roles_permissions', 'display_name' => 'Créer Rôle/Permission', 'module' => 'administration', 'action' => 'create', 'resource' => 'gestion_roles_permissions', 'description' => 'Permet de créer des rôles et permissions'],
            ['name' => 'edit.gestion_roles_permissions', 'display_name' => 'Modifier Rôle/Permission', 'module' => 'administration', 'action' => 'edit', 'resource' => 'gestion_roles_permissions', 'description' => 'Permet de modifier des rôles et permissions'],
            ['name' => 'delete.gestion_roles_permissions', 'display_name' => 'Supprimer Rôle/Permission', 'module' => 'administration', 'action' => 'delete', 'resource' => 'gestion_roles_permissions', 'description' => 'Permet de supprimer des rôles et permissions'],
            ['name' => 'assign.gestion_roles_permissions', 'display_name' => 'Assigner Rôle/Permission', 'module' => 'administration', 'action' => 'assign', 'resource' => 'gestion_roles_permissions', 'description' => 'Permet d\'assigner des rôles et permissions aux utilisateurs'],

            // ==================== MODULE GÉNÉRAL ====================
            // Tableau de Bord - Permissions manquantes
            ['name' => 'view.tableau_de_bord', 'display_name' => 'Voir Tableau de Bord', 'module' => 'Général', 'action' => 'view', 'resource' => 'tableau_de_bord', 'description' => 'Permet de voir le tableau de bord'],

            // ==================== MODULE GESTION FINANCIÈRE ====================
            // Trésorerie
            ['name' => 'view.tresorerie', 'display_name' => 'Voir Trésorerie', 'module' => 'Gestion Financière', 'action' => 'view', 'resource' => 'tresorerie', 'description' => 'Permet de voir la trésorerie'],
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
        // Supprimer toutes les permissions CRUD ajoutées
        $actionsToDelete = ['create', 'edit', 'delete', 'validate', 'print', 'execute', 'assign'];

        foreach ($actionsToDelete as $action) {
            DB::table('permissions')
                ->where('action', $action)
                ->delete();
        }
    }
};

