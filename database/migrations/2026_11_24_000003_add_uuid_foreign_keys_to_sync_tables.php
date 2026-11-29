<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->migrateTable('activity_logs', [
            ['from' => 'user_id', 'uuid' => 'user_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('agences', [
            ['from' => 'ville_id', 'uuid' => 'ville_uuid', 'ref_table' => 'villes', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('alertes_creances', [
            ['from' => 'creance_id', 'uuid' => 'creance_uuid', 'ref_table' => 'facture_vente_directs', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('articles', [
            ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'categorie_mp_id', 'uuid' => 'categorie_mp_uuid', 'ref_table' => 'categories_mp', 'ref_to' => 'id'],
            ['from' => 'categorie_id', 'uuid' => 'categorie_uuid', 'ref_table' => 'categorie_articles', 'ref_to' => 'id'],
            ['from' => 'localisation', 'uuid' => 'localisation_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'matiere_premiere_id', 'uuid' => 'matiere_premiere_uuid', 'ref_table' => 'matieres_premieres', 'ref_to' => 'id'],
            ['from' => 'marchandise_id', 'uuid' => 'marchandise_uuid', 'ref_table' => 'marchandises', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('avoirs', [
            ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients', 'ref_to' => 'id'],
            ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'annule_par', 'uuid' => 'annule_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('bons_commande', [
            ['from' => 'annule_par', 'uuid' => 'annule_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'confirme_par', 'uuid' => 'confirme_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'facture_id', 'uuid' => 'facture_uuid', 'ref_table' => 'factures', 'ref_to' => 'id'],
            ['from' => 'mode_paiement_id', 'uuid' => 'mode_paiement_uuid', 'ref_table' => 'mode_paiements', 'ref_to' => 'id'],
            ['from' => 'vendeur_id', 'uuid' => 'vendeur_uuid', 'ref_table' => 'vendeurs', 'ref_to' => 'id'],
            ['from' => 'commercial_id', 'uuid' => 'commercial_uuid', 'ref_table' => 'commerciaux', 'ref_to' => 'id'],
            ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients', 'ref_to' => 'id'],
            ['from' => 'proforma_id', 'uuid' => 'proforma_uuid', 'ref_table' => 'proformas', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('bordereaux_livraison', [
            ['from' => 'cree_par', 'uuid' => 'cree_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'facture_vente_direct_id', 'uuid' => 'facture_vente_direct_uuid', 'ref_table' => 'facture_vente_directs', 'ref_to' => 'id'],
            ['from' => 'facture_normale_id', 'uuid' => 'facture_normale_uuid', 'ref_table' => 'factures', 'ref_to' => 'id'],
            ['from' => 'bon_commande_id', 'uuid' => 'bon_commande_uuid', 'ref_table' => 'bons_commande', 'ref_to' => 'id'],
            ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'transporteur_id', 'uuid' => 'transporteur_uuid', 'ref_table' => 'transporteurs', 'ref_to' => 'id'],
            ['from' => 'facture_id', 'uuid' => 'facture_uuid', 'ref_table' => 'facture_vente_directs', 'ref_to' => 'id'],
            ['from' => 'annule_par', 'uuid' => 'annule_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('caisses', [
            ['from' => 'caissier_id', 'uuid' => 'caissier_uuid', 'ref_table' => 'caissiers', 'ref_to' => 'id'],
            ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('caissiers', [
            ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('categorie_articles', [
            ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'categorie_marchandise_id', 'uuid' => 'categorie_marchandise_uuid', 'ref_table' => 'categorie_marchandises', 'ref_to' => 'id'],
            ['from' => 'categorie_mp_id', 'uuid' => 'categorie_mp_uuid', 'ref_table' => 'categories_mp', 'ref_to' => 'id'],
            ['from' => 'categorie_parente_id', 'uuid' => 'categorie_parente_uuid', 'ref_table' => 'categorie_articles', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('categorie_marchandises', [
            ['from' => 'categorie_parente_id', 'uuid' => 'categorie_parente_uuid', 'ref_table' => 'categorie_marchandises', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('categories_mp', [
            ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'categorie_parente_id', 'uuid' => 'categorie_parente_uuid', 'ref_table' => 'categories_mp', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('chiffres_affaires', [
            ['from' => 'categorie_id', 'uuid' => 'categorie_uuid', 'ref_table' => 'categories', 'ref_to' => 'id'],
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
            ['from' => 'facturier_id', 'uuid' => 'facturier_uuid', 'ref_table' => 'facturiers', 'ref_to' => 'id'],
            ['from' => 'vendeur_id', 'uuid' => 'vendeur_uuid', 'ref_table' => 'vendeurs', 'ref_to' => 'id'],
            ['from' => 'commercial_id', 'uuid' => 'commercial_uuid', 'ref_table' => 'commercials', 'ref_to' => 'id'],
            ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('clients', [
            ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'taux_tva_id', 'uuid' => 'taux_tva_uuid', 'ref_table' => 'taux_tvas', 'ref_to' => 'id'],
            ['from' => 'taux_precompte_id', 'uuid' => 'taux_precompte_uuid', 'ref_table' => 'taux_precomptes', 'ref_to' => 'id'],
            ['from' => 'ville_id', 'uuid' => 'ville_uuid', 'ref_table' => 'villes', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('clotures_journalieres', [
            ['from' => 'ferme_par', 'uuid' => 'ferme_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'ouvert_par', 'uuid' => 'ouvert_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'caisse_id', 'uuid' => 'caisse_uuid', 'ref_table' => 'caisses', 'ref_to' => 'id'],
            ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('composants_ordre_production', [
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
            ['from' => 'ordre_production_id', 'uuid' => 'ordre_production_uuid', 'ref_table' => 'ordres_production', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('composants_production', [
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
            ['from' => 'production_id', 'uuid' => 'production_uuid', 'ref_table' => 'productions', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('comptes_bancaires', [
            ['from' => 'banque_id', 'uuid' => 'banque_uuid', 'ref_table' => 'banques', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('comptes_standards', [
            ['from' => 'plan_standard_id', 'uuid' => 'plan_standard_uuid', 'ref_table' => 'plans_comptables_standards', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('conversions_bordereau_factures', [
            ['from' => 'facture_id', 'uuid' => 'facture_uuid', 'ref_table' => 'factures', 'ref_to' => 'id'],
            ['from' => 'bordereau_id', 'uuid' => 'bordereau_uuid', 'ref_table' => 'bordereaux_livraison', 'ref_to' => 'id'],
            ['from' => 'vendeur_id', 'uuid' => 'vendeur_uuid', 'ref_table' => 'vendeurs', 'ref_to' => 'id'],
            ['from' => 'mode_paiement_id', 'uuid' => 'mode_paiement_uuid', 'ref_table' => 'mode_paiements', 'ref_to' => 'id'],
            ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('ecriture_comptable_productions', [
            ['from' => 'ordre_production_id', 'uuid' => 'ordre_production_uuid', 'ref_table' => 'ordres_production', 'ref_to' => 'id'],
            ['from' => 'marchandise_produite_id', 'uuid' => 'marchandise_produite_uuid', 'ref_table' => 'marchandises_produites', 'ref_to' => 'id'],
            ['from' => 'matiere_premiere_produite_id', 'uuid' => 'matiere_premiere_produite_uuid', 'ref_table' => 'matieres_premieres_produites', 'ref_to' => 'id'],
            ['from' => 'ordre_production_m_p_id', 'uuid' => 'ordre_production_m_p_uuid', 'ref_table' => 'ordre_production_m_p_s', 'ref_to' => 'id'],
            ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('ecritures_comptables', [
            ['from' => 'facture_id', 'uuid' => 'facture_uuid', 'ref_table' => 'facture_vente_directs', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('ecritures_comptables_production', [
            ['from' => 'utilisateur_id', 'uuid' => 'utilisateur_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'piece_comptable_id', 'uuid' => 'piece_comptable_uuid', 'ref_table' => 'pieces_comptables', 'ref_to' => 'id'],
            ['from' => 'journal_id', 'uuid' => 'journal_uuid', 'ref_table' => 'journaux', 'ref_to' => 'id'],
            ['from' => 'compte_credit_id', 'uuid' => 'compte_credit_uuid', 'ref_table' => 'comptes', 'ref_to' => 'id'],
            ['from' => 'compte_debit_id', 'uuid' => 'compte_debit_uuid', 'ref_table' => 'comptes', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('entrees_stock', [
            ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'agence_origine', 'uuid' => 'agence_origine_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'entrepot_source', 'uuid' => 'entrepot_source_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'entrepot_id', 'uuid' => 'entrepot_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'agence_destination', 'uuid' => 'agence_destination_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'agence_source', 'uuid' => 'agence_source_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'cree_par', 'uuid' => 'cree_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'modifie_par', 'uuid' => 'modifie_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'supprime_par', 'uuid' => 'supprime_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('facture_vente_directs', [
            ['from' => 'motif_remise_id', 'uuid' => 'motif_remise_uuid', 'ref_table' => 'motifs_remise', 'ref_to' => 'id'],
            ['from' => 'remise_id', 'uuid' => 'remise_uuid', 'ref_table' => 'remises', 'ref_to' => 'id'],
            ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'confirme_par', 'uuid' => 'confirme_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'annule_par', 'uuid' => 'annule_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients', 'ref_to' => 'id'],
            ['from' => 'commercial_id', 'uuid' => 'commercial_uuid', 'ref_table' => 'commerciaux', 'ref_to' => 'id'],
            ['from' => 'vendeur_id', 'uuid' => 'vendeur_uuid', 'ref_table' => 'vendeurs', 'ref_to' => 'id'],
            ['from' => 'mode_paiement_id', 'uuid' => 'mode_paiement_uuid', 'ref_table' => 'mode_paiements', 'ref_to' => 'id'],
            ['from' => 'source_bordereau_id', 'uuid' => 'source_bordereau_uuid', 'ref_table' => 'bordereaux_livraison', 'ref_to' => 'id'],
            ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('factures', [
            ['from' => 'source_bordereau_id', 'uuid' => 'source_bordereau_uuid', 'ref_table' => 'bordereaux_livraison', 'ref_to' => 'id'],
            ['from' => 'mode_paiement_id', 'uuid' => 'mode_paiement_uuid', 'ref_table' => 'mode_paiements', 'ref_to' => 'id'],
            ['from' => 'vendeur_id', 'uuid' => 'vendeur_uuid', 'ref_table' => 'vendeurs', 'ref_to' => 'id'],
            ['from' => 'commercial_id', 'uuid' => 'commercial_uuid', 'ref_table' => 'commerciaux', 'ref_to' => 'id'],
            ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('inventaires', [
            ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'entrepot_id', 'uuid' => 'entrepot_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('ligne_bons_commande', [
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
            ['from' => 'bon_commande_id', 'uuid' => 'bon_commande_uuid', 'ref_table' => 'bons_commande', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('ligne_facture_vente_directs', [
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
            ['from' => 'facture_vente_direct_id', 'uuid' => 'facture_vente_direct_uuid', 'ref_table' => 'facture_vente_directs', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('ligne_factures', [
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
            ['from' => 'facture_id', 'uuid' => 'facture_uuid', 'ref_table' => 'factures', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('ligne_inventaires', [
            ['from' => 'entrepot_id', 'uuid' => 'entrepot_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
            ['from' => 'inventaire_id', 'uuid' => 'inventaire_uuid', 'ref_table' => 'inventaires', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('ligne_ordre_production_m_p_s', [
            ['from' => 'ordre_production_m_p_id', 'uuid' => 'ordre_production_m_p_uuid', 'ref_table' => 'ordre_production_m_p_s', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('ligne_ordre_production_marchandises', [
            ['from' => 'ordre_production_marchandise_id', 'uuid' => 'ordre_production_marchandise_uuid', 'ref_table' => 'ordre_production_marchandises', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('ligne_proformas', [
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
            ['from' => 'proforma_id', 'uuid' => 'proforma_uuid', 'ref_table' => 'proformas', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('lignes_avoirs', [
            ['from' => 'avoir_id', 'uuid' => 'avoir_uuid', 'ref_table' => 'avoirs', 'ref_to' => 'id'],
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('lignes_bordereau_livraison', [
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
            ['from' => 'bordereau_livraison_id', 'uuid' => 'bordereau_livraison_uuid', 'ref_table' => 'bordereaux_livraison', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('lignes_ecritures', [
            ['from' => 'ecriture_id', 'uuid' => 'ecriture_uuid', 'ref_table' => 'ecritures_comptables', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('lignes_entree_stock', [
            ['from' => 'production_id', 'uuid' => 'production_uuid', 'ref_table' => 'productions', 'ref_to' => 'id'],
            ['from' => 'entrepot_id', 'uuid' => 'entrepot_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'entree_stock_id', 'uuid' => 'entree_stock_uuid', 'ref_table' => 'entrees_stock', 'ref_to' => 'id'],
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
            ['from' => 'categorie_id', 'uuid' => 'categorie_uuid', 'ref_table' => 'categorie_articles', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('lignes_livraison', [
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
            ['from' => 'livraison_id', 'uuid' => 'livraison_uuid', 'ref_table' => 'livraisons', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('lignes_ordre_production', [
            ['from' => 'matiere_premiere_id', 'uuid' => 'matiere_premiere_uuid', 'ref_table' => 'matieres_premieres', 'ref_to' => 'id'],
            ['from' => 'ordre_production_id', 'uuid' => 'ordre_production_uuid', 'ref_table' => 'ordres_production', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('lignes_sorties_stock', [
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
            ['from' => 'sortie_stock_id', 'uuid' => 'sortie_stock_uuid', 'ref_table' => 'sorties_stock', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('livraisons', [
            ['from' => 'termine_par', 'uuid' => 'termine_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'commence_par', 'uuid' => 'commence_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'annule_par', 'uuid' => 'annule_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'bordereau_id', 'uuid' => 'bordereau_uuid', 'ref_table' => 'bordereaux_livraison', 'ref_to' => 'id'],
            ['from' => 'transporteur_id', 'uuid' => 'transporteur_uuid', 'ref_table' => 'transporteurs', 'ref_to' => 'id'],
            ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('magasiniers', [
            ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('marchandises', [
            ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'categorie_id', 'uuid' => 'categorie_uuid', 'ref_table' => 'categorie_marchandises', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('marchandises_produites', [
            ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'operateur_id', 'uuid' => 'operateur_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'marchandise_id', 'uuid' => 'marchandise_uuid', 'ref_table' => 'marchandises', 'ref_to' => 'id'],
            ['from' => 'ordre_production_id', 'uuid' => 'ordre_production_uuid', 'ref_table' => 'ordre_production_marchandises', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('matieres_premieres', [
            ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'categorie_id', 'uuid' => 'categorie_uuid', 'ref_table' => 'categories_mp', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('matieres_premieres_produites', [
            ['from' => 'matiere_premiere_id', 'uuid' => 'matiere_premiere_uuid', 'ref_table' => 'matieres_premieres', 'ref_to' => 'id'],
            ['from' => 'ordre_production_m_p_id', 'uuid' => 'ordre_production_m_p_uuid', 'ref_table' => 'ordre_production_m_p_s', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('mode_paiements', [
            ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('motifs_remise', [
            ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('mouvements_caisse', [
            ['from' => 'modified_by', 'uuid' => 'modified_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'caisse_id', 'uuid' => 'caisse_uuid', 'ref_table' => 'caisses', 'ref_to' => 'id'],
            ['from' => 'caissier_id', 'uuid' => 'caissier_uuid', 'ref_table' => 'caissiers', 'ref_to' => 'id'],
            ['from' => 'caisse_destination_id', 'uuid' => 'caisse_destination_uuid', 'ref_table' => 'caisses', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('mouvements_stock', [
            ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('mouvements_stock_production', [
            ['from' => 'utilisateur_id', 'uuid' => 'utilisateur_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'entrepot_id', 'uuid' => 'entrepot_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('operations_bancaires', [
            ['from' => 'compte_bancaire_id', 'uuid' => 'compte_bancaire_uuid', 'ref_table' => 'comptes_bancaires', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('ordre_production_m_p_s', [
            ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'matiere_premiere_id', 'uuid' => 'matiere_premiere_uuid', 'ref_table' => 'matieres_premieres', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('ordre_production_marchandises', [
            ['from' => 'marchandise_id', 'uuid' => 'marchandise_uuid', 'ref_table' => 'marchandises', 'ref_to' => 'id'],
            ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('ordres_production', [
            ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'article_produit_id', 'uuid' => 'article_produit_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('paiements', [
            ['from' => 'facture_id', 'uuid' => 'facture_uuid', 'ref_table' => 'factures', 'ref_to' => 'id'],
            ['from' => 'facture_vente_direct_id', 'uuid' => 'facture_vente_direct_uuid', 'ref_table' => 'facture_vente_directs', 'ref_to' => 'id'],
            ['from' => 'mode_paiement_id', 'uuid' => 'mode_paiement_uuid', 'ref_table' => 'mode_paiements', 'ref_to' => 'id'],
            ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'utilisateur_id', 'uuid' => 'utilisateur_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'suivi_creance_id', 'uuid' => 'suivi_creance_uuid', 'ref_table' => 'suivi_creances', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('productions', [
            ['from' => 'ordre_production_id', 'uuid' => 'ordre_production_uuid', 'ref_table' => 'ordres_production', 'ref_to' => 'id'],
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
            ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('proformas', [
            ['from' => 'motif_remise_id', 'uuid' => 'motif_remise_uuid', 'ref_table' => 'motifs_remise', 'ref_to' => 'id'],
            ['from' => 'remise_id', 'uuid' => 'remise_uuid', 'ref_table' => 'remises', 'ref_to' => 'id'],
            ['from' => 'bon_commande_id', 'uuid' => 'bon_commande_uuid', 'ref_table' => 'bons_commande', 'ref_to' => 'id'],
            ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients', 'ref_to' => 'id'],
            ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'commercial_id', 'uuid' => 'commercial_uuid', 'ref_table' => 'commerciaux', 'ref_to' => 'id'],
            ['from' => 'vendeur_id', 'uuid' => 'vendeur_uuid', 'ref_table' => 'vendeurs', 'ref_to' => 'id'],
            ['from' => 'mode_paiement_id', 'uuid' => 'mode_paiement_uuid', 'ref_table' => 'mode_paiements', 'ref_to' => 'id'],
            ['from' => 'facture_id', 'uuid' => 'facture_uuid', 'ref_table' => 'factures', 'ref_to' => 'id'],
            ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('remise_motif', [
            ['from' => 'motif_remise_id', 'uuid' => 'motif_remise_uuid', 'ref_table' => 'motifs_remise', 'ref_to' => 'id'],
            ['from' => 'remise_id', 'uuid' => 'remise_uuid', 'ref_table' => 'remises', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('remises', [
            ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('role_permissions', [
            ['from' => 'permission_id', 'uuid' => 'permission_uuid', 'ref_table' => 'permissions', 'ref_to' => 'id'],
            ['from' => 'role_id', 'uuid' => 'role_uuid', 'ref_table' => 'roles', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('roles', [
            ['from' => 'parent_id', 'uuid' => 'parent_uuid', 'ref_table' => 'roles', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('series_lots', [
            ['from' => 'fournisseur_id', 'uuid' => 'fournisseur_uuid', 'ref_table' => 'clients', 'ref_to' => 'id'],
            ['from' => 'matiere_premiere_id', 'uuid' => 'matiere_premiere_uuid', 'ref_table' => 'matieres_premieres', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('sorties_stock', [
            ['from' => 'supprime_par', 'uuid' => 'supprime_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'modifie_par', 'uuid' => 'modifie_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'cree_par', 'uuid' => 'cree_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'entrepot_destination', 'uuid' => 'entrepot_destination_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'entrepot_id', 'uuid' => 'entrepot_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('sorties_stock_mp', [
            ['from' => 'matiere_premiere_id', 'uuid' => 'matiere_premiere_uuid', 'ref_table' => 'matieres_premieres', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('stock_production', [
            ['from' => 'entrepot_id', 'uuid' => 'entrepot_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('stocks_par_agence', [
            ['from' => 'entrepot_id', 'uuid' => 'entrepot_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
            ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('suivi_creance_actions', [
            ['from' => 'suivi_creance_id', 'uuid' => 'suivi_creance_uuid', 'ref_table' => 'suivi_creances', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('suivi_creances', [
            ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients', 'ref_to' => 'id'],
            ['from' => 'facture_id', 'uuid' => 'facture_uuid', 'ref_table' => 'facture_vente_directs', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('taux_precomptes', [
            ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('taux_tvas', [
            ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('types_avoir', [
            ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('user_permissions', [
            ['from' => 'assigned_by', 'uuid' => 'assigned_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'permission_id', 'uuid' => 'permission_uuid', 'ref_table' => 'permissions', 'ref_to' => 'id'],
            ['from' => 'user_id', 'uuid' => 'user_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('user_roles', [
            ['from' => 'assigned_by', 'uuid' => 'assigned_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'role_id', 'uuid' => 'role_uuid', 'ref_table' => 'roles', 'ref_to' => 'id'],
            ['from' => 'user_id', 'uuid' => 'user_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('vendeurs', [
            ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences', 'ref_to' => 'id'],
        ]);
        $this->migrateTable('villes', [
            ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
            ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users', 'ref_to' => 'id'],
        ]);
    }

    public function down(): void
    {
        // Non destructif: retrait manuel après validation.
    }

    /** @param list<array{from:string,uuid:string,ref_table:string,ref_to:string}> $fks */
    private function migrateTable(string $table, array $fks): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table, $fks): void {
            foreach ($fks as $fk) {
                if (Schema::hasColumn($table, $fk['from']) && ! Schema::hasColumn($table, $fk['uuid'])) {
                    $blueprint->uuid($fk['uuid'])->nullable()->after($fk['from']);
                }
            }
        });

        foreach ($fks as $fk) {
            if (! Schema::hasColumn($table, $fk['from']) || ! Schema::hasColumn($table, $fk['uuid'])) {
                continue;
            }
            if (! Schema::hasTable($fk['ref_table']) || ! Schema::hasColumn($fk['ref_table'], 'uuid')) {
                continue;
            }

            $driver = DB::connection()->getDriverName();
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement("UPDATE `{$table}` t JOIN `{$fk['ref_table']}` r ON t.`{$fk['from']}` = r.`{$fk['ref_to']}` SET t.`{$fk['uuid']}` = r.`uuid` WHERE t.`{$fk['from']}` IS NOT NULL");
            } else {
                $rows = DB::table($table)->whereNotNull($fk['from'])->get(['id', $fk['from']]);
                foreach ($rows as $row) {
                    $ref = DB::table($fk['ref_table'])->where($fk['ref_to'], $row->{$fk['from']})->value('uuid');
                    if ($ref) {
                        $q = DB::table($table)->where($fk['from'], $row->{$fk['from']});
                        if (Schema::hasColumn($table, 'id') && isset($row->id)) {
                            $q = DB::table($table)->where('id', $row->id);
                        }
                        $q->update([$fk['uuid'] => $ref]);
                    }
                }
            }
        }

        $existingIndexes = [];
        try {
            $existingIndexes = collect(Schema::getIndexes($table))->pluck('name')->all();
        } catch (\Throwable $e) {
            $existingIndexes = [];
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table, $fks, $existingIndexes): void {
            foreach ($fks as $fk) {
                $index = $table.'_'.$fk['uuid'].'_idx';
                if (strlen($index) > 64) {
                    $index = 'idx_'.substr(md5($table.'_'.$fk['uuid']), 0, 56);
                }
                if (Schema::hasColumn($table, $fk['uuid']) && ! in_array($index, $existingIndexes, true)) {
                    $blueprint->index($fk['uuid'], $index);
                }
            }
        });
    }
};
