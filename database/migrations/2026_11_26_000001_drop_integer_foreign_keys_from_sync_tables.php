<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Final step: drop integer FK columns replaced by *_uuid.
        // Runs only when explicitly enabled to avoid breaking environments mid-rollout.
        if (! filter_var(env('SYNC_DROP_INTEGER_FKS', false), FILTER_VALIDATE_BOOL)) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'sqlite') {
            // SQLite requires table rebuilds for dropping columns/FKs; handle separately.
            return;
        }

        $map = $this->map();
        foreach ($map as $tableName => $columns) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            foreach ($columns as $col) {
                $from = $col['from'];
                $uuid = $col['uuid'];
                if (! Schema::hasColumn($tableName, $from) || ! Schema::hasColumn($tableName, $uuid)) {
                    continue;
                }

                try {
                    $fks = DB::select('SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL', [$tableName, $from]);
                    foreach ($fks as $fk) {
                        try {
                            DB::statement("ALTER TABLE `{$tableName}` DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
                        } catch (\Throwable $e) {
                        }
                    }
                } catch (\Throwable $e) {
                }

                try {
                    $indexes = DB::select("SHOW INDEX FROM `{$tableName}` WHERE Column_name = ?", [$from]);
                    $seen = [];
                    foreach ($indexes as $idx) {
                        $name = $idx->Key_name;
                        if ($name === 'PRIMARY' || isset($seen[$name])) {
                            continue;
                        }
                        $seen[$name] = true;
                        try {
                            DB::statement("ALTER TABLE `{$tableName}` DROP INDEX `{$name}`");
                        } catch (\Throwable $e) {
                        }
                    }
                } catch (\Throwable $e) {
                }

                try {
                    DB::statement("ALTER TABLE `{$tableName}` DROP COLUMN `{$from}`");
                } catch (\Throwable $e) {
                }
            }
        }
    }

    public function down(): void
    {
        // Irreversible safely: integer columns would need re-creation and backfill.
    }

    private function map(): array
    {
        // parsed from 2026_11_24_000003_add_uuid_foreign_keys_to_sync_tables.php
        return [
            'activity_logs' => [
                ['from' => 'user_id', 'uuid' => 'user_uuid', 'ref_table' => 'users'],
            ],
            'agences' => [
                ['from' => 'ville_id', 'uuid' => 'ville_uuid', 'ref_table' => 'villes'],
            ],
            'alertes_creances' => [
                ['from' => 'creance_id', 'uuid' => 'creance_uuid', 'ref_table' => 'facture_vente_directs'],
            ],
            'articles' => [
                ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users'],
                ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users'],
                ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users'],
                ['from' => 'categorie_mp_id', 'uuid' => 'categorie_mp_uuid', 'ref_table' => 'categories_mp'],
                ['from' => 'categorie_id', 'uuid' => 'categorie_uuid', 'ref_table' => 'categorie_articles'],
                ['from' => 'localisation', 'uuid' => 'localisation_uuid', 'ref_table' => 'agences'],
                ['from' => 'matiere_premiere_id', 'uuid' => 'matiere_premiere_uuid', 'ref_table' => 'matieres_premieres'],
                ['from' => 'marchandise_id', 'uuid' => 'marchandise_uuid', 'ref_table' => 'marchandises'],
            ],
            'avoirs' => [
                ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients'],
                ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users'],
                ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users'],
                ['from' => 'annule_par', 'uuid' => 'annule_par_uuid', 'ref_table' => 'users'],
            ],
            'bons_commande' => [
                ['from' => 'annule_par', 'uuid' => 'annule_par_uuid', 'ref_table' => 'users'],
                ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users'],
                ['from' => 'confirme_par', 'uuid' => 'confirme_par_uuid', 'ref_table' => 'users'],
                ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users'],
                ['from' => 'facture_id', 'uuid' => 'facture_uuid', 'ref_table' => 'factures'],
                ['from' => 'mode_paiement_id', 'uuid' => 'mode_paiement_uuid', 'ref_table' => 'mode_paiements'],
                ['from' => 'vendeur_id', 'uuid' => 'vendeur_uuid', 'ref_table' => 'vendeurs'],
                ['from' => 'commercial_id', 'uuid' => 'commercial_uuid', 'ref_table' => 'commerciaux'],
                ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences'],
                ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients'],
                ['from' => 'proforma_id', 'uuid' => 'proforma_uuid', 'ref_table' => 'proformas'],
            ],
            'bordereaux_livraison' => [
                ['from' => 'cree_par', 'uuid' => 'cree_par_uuid', 'ref_table' => 'users'],
                ['from' => 'facture_vente_direct_id', 'uuid' => 'facture_vente_direct_uuid', 'ref_table' => 'facture_vente_directs'],
                ['from' => 'facture_normale_id', 'uuid' => 'facture_normale_uuid', 'ref_table' => 'factures'],
                ['from' => 'bon_commande_id', 'uuid' => 'bon_commande_uuid', 'ref_table' => 'bons_commande'],
                ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences'],
                ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users'],
                ['from' => 'transporteur_id', 'uuid' => 'transporteur_uuid', 'ref_table' => 'transporteurs'],
                ['from' => 'facture_id', 'uuid' => 'facture_uuid', 'ref_table' => 'facture_vente_directs'],
                ['from' => 'annule_par', 'uuid' => 'annule_par_uuid', 'ref_table' => 'users'],
                ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients'],
            ],
            'caisses' => [
                ['from' => 'caissier_id', 'uuid' => 'caissier_uuid', 'ref_table' => 'caissiers'],
                ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences'],
            ],
            'caissiers' => [
                ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences'],
            ],
            'categorie_articles' => [
                ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users'],
                ['from' => 'categorie_marchandise_id', 'uuid' => 'categorie_marchandise_uuid', 'ref_table' => 'categorie_marchandises'],
                ['from' => 'categorie_mp_id', 'uuid' => 'categorie_mp_uuid', 'ref_table' => 'categories_mp'],
                ['from' => 'categorie_parente_id', 'uuid' => 'categorie_parente_uuid', 'ref_table' => 'categorie_articles'],
            ],
            'categorie_marchandises' => [
                ['from' => 'categorie_parente_id', 'uuid' => 'categorie_parente_uuid', 'ref_table' => 'categorie_marchandises'],
            ],
            'categories_mp' => [
                ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users'],
                ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users'],
                ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users'],
                ['from' => 'categorie_parente_id', 'uuid' => 'categorie_parente_uuid', 'ref_table' => 'categories_mp'],
            ],
            'chiffres_affaires' => [
                ['from' => 'categorie_id', 'uuid' => 'categorie_uuid', 'ref_table' => 'categories'],
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
                ['from' => 'facturier_id', 'uuid' => 'facturier_uuid', 'ref_table' => 'facturiers'],
                ['from' => 'vendeur_id', 'uuid' => 'vendeur_uuid', 'ref_table' => 'vendeurs'],
                ['from' => 'commercial_id', 'uuid' => 'commercial_uuid', 'ref_table' => 'commercials'],
                ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients'],
            ],
            'clients' => [
                ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users'],
                ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users'],
                ['from' => 'taux_tva_id', 'uuid' => 'taux_tva_uuid', 'ref_table' => 'taux_tvas'],
                ['from' => 'taux_precompte_id', 'uuid' => 'taux_precompte_uuid', 'ref_table' => 'taux_precomptes'],
                ['from' => 'ville_id', 'uuid' => 'ville_uuid', 'ref_table' => 'villes'],
            ],
            'clotures_journalieres' => [
                ['from' => 'ferme_par', 'uuid' => 'ferme_par_uuid', 'ref_table' => 'users'],
                ['from' => 'ouvert_par', 'uuid' => 'ouvert_par_uuid', 'ref_table' => 'users'],
                ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences'],
                ['from' => 'caisse_id', 'uuid' => 'caisse_uuid', 'ref_table' => 'caisses'],
                ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users'],
            ],
            'composants_ordre_production' => [
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
                ['from' => 'ordre_production_id', 'uuid' => 'ordre_production_uuid', 'ref_table' => 'ordres_production'],
            ],
            'composants_production' => [
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
                ['from' => 'production_id', 'uuid' => 'production_uuid', 'ref_table' => 'productions'],
            ],
            'comptes_bancaires' => [
                ['from' => 'banque_id', 'uuid' => 'banque_uuid', 'ref_table' => 'banques'],
            ],
            'comptes_standards' => [
                ['from' => 'plan_standard_id', 'uuid' => 'plan_standard_uuid', 'ref_table' => 'plans_comptables_standards'],
            ],
            'conversions_bordereau_factures' => [
                ['from' => 'facture_id', 'uuid' => 'facture_uuid', 'ref_table' => 'factures'],
                ['from' => 'bordereau_id', 'uuid' => 'bordereau_uuid', 'ref_table' => 'bordereaux_livraison'],
                ['from' => 'vendeur_id', 'uuid' => 'vendeur_uuid', 'ref_table' => 'vendeurs'],
                ['from' => 'mode_paiement_id', 'uuid' => 'mode_paiement_uuid', 'ref_table' => 'mode_paiements'],
                ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences'],
            ],
            'ecriture_comptable_productions' => [
                ['from' => 'ordre_production_id', 'uuid' => 'ordre_production_uuid', 'ref_table' => 'ordres_production'],
                ['from' => 'marchandise_produite_id', 'uuid' => 'marchandise_produite_uuid', 'ref_table' => 'marchandises_produites'],
                ['from' => 'matiere_premiere_produite_id', 'uuid' => 'matiere_premiere_produite_uuid', 'ref_table' => 'matieres_premieres_produites'],
                ['from' => 'ordre_production_m_p_id', 'uuid' => 'ordre_production_m_p_uuid', 'ref_table' => 'ordre_production_m_p_s'],
                ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users'],
            ],
            'ecritures_comptables' => [
                ['from' => 'facture_id', 'uuid' => 'facture_uuid', 'ref_table' => 'facture_vente_directs'],
            ],
            'ecritures_comptables_production' => [
                ['from' => 'utilisateur_id', 'uuid' => 'utilisateur_uuid', 'ref_table' => 'users'],
                ['from' => 'piece_comptable_id', 'uuid' => 'piece_comptable_uuid', 'ref_table' => 'pieces_comptables'],
                ['from' => 'journal_id', 'uuid' => 'journal_uuid', 'ref_table' => 'journaux'],
                ['from' => 'compte_credit_id', 'uuid' => 'compte_credit_uuid', 'ref_table' => 'comptes'],
                ['from' => 'compte_debit_id', 'uuid' => 'compte_debit_uuid', 'ref_table' => 'comptes'],
            ],
            'entrees_stock' => [
                ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users'],
                ['from' => 'agence_origine', 'uuid' => 'agence_origine_uuid', 'ref_table' => 'agences'],
                ['from' => 'entrepot_source', 'uuid' => 'entrepot_source_uuid', 'ref_table' => 'agences'],
                ['from' => 'entrepot_id', 'uuid' => 'entrepot_uuid', 'ref_table' => 'agences'],
                ['from' => 'agence_destination', 'uuid' => 'agence_destination_uuid', 'ref_table' => 'agences'],
                ['from' => 'agence_source', 'uuid' => 'agence_source_uuid', 'ref_table' => 'agences'],
                ['from' => 'cree_par', 'uuid' => 'cree_par_uuid', 'ref_table' => 'users'],
                ['from' => 'modifie_par', 'uuid' => 'modifie_par_uuid', 'ref_table' => 'users'],
                ['from' => 'supprime_par', 'uuid' => 'supprime_par_uuid', 'ref_table' => 'users'],
            ],
            'facture_vente_directs' => [
                ['from' => 'motif_remise_id', 'uuid' => 'motif_remise_uuid', 'ref_table' => 'motifs_remise'],
                ['from' => 'remise_id', 'uuid' => 'remise_uuid', 'ref_table' => 'remises'],
                ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users'],
                ['from' => 'confirme_par', 'uuid' => 'confirme_par_uuid', 'ref_table' => 'users'],
                ['from' => 'annule_par', 'uuid' => 'annule_par_uuid', 'ref_table' => 'users'],
                ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences'],
                ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients'],
                ['from' => 'commercial_id', 'uuid' => 'commercial_uuid', 'ref_table' => 'commerciaux'],
                ['from' => 'vendeur_id', 'uuid' => 'vendeur_uuid', 'ref_table' => 'vendeurs'],
                ['from' => 'mode_paiement_id', 'uuid' => 'mode_paiement_uuid', 'ref_table' => 'mode_paiements'],
                ['from' => 'source_bordereau_id', 'uuid' => 'source_bordereau_uuid', 'ref_table' => 'bordereaux_livraison'],
                ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users'],
            ],
            'factures' => [
                ['from' => 'source_bordereau_id', 'uuid' => 'source_bordereau_uuid', 'ref_table' => 'bordereaux_livraison'],
                ['from' => 'mode_paiement_id', 'uuid' => 'mode_paiement_uuid', 'ref_table' => 'mode_paiements'],
                ['from' => 'vendeur_id', 'uuid' => 'vendeur_uuid', 'ref_table' => 'vendeurs'],
                ['from' => 'commercial_id', 'uuid' => 'commercial_uuid', 'ref_table' => 'commerciaux'],
                ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences'],
                ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients'],
            ],
            'inventaires' => [
                ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users'],
                ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users'],
                ['from' => 'entrepot_id', 'uuid' => 'entrepot_uuid', 'ref_table' => 'agences'],
            ],
            'ligne_bons_commande' => [
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
                ['from' => 'bon_commande_id', 'uuid' => 'bon_commande_uuid', 'ref_table' => 'bons_commande'],
            ],
            'ligne_facture_vente_directs' => [
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
                ['from' => 'facture_vente_direct_id', 'uuid' => 'facture_vente_direct_uuid', 'ref_table' => 'facture_vente_directs'],
            ],
            'ligne_factures' => [
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
                ['from' => 'facture_id', 'uuid' => 'facture_uuid', 'ref_table' => 'factures'],
            ],
            'ligne_inventaires' => [
                ['from' => 'entrepot_id', 'uuid' => 'entrepot_uuid', 'ref_table' => 'agences'],
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
                ['from' => 'inventaire_id', 'uuid' => 'inventaire_uuid', 'ref_table' => 'inventaires'],
            ],
            'ligne_ordre_production_m_p_s' => [
                ['from' => 'ordre_production_m_p_id', 'uuid' => 'ordre_production_m_p_uuid', 'ref_table' => 'ordre_production_m_p_s'],
            ],
            'ligne_ordre_production_marchandises' => [
                ['from' => 'ordre_production_marchandise_id', 'uuid' => 'ordre_production_marchandise_uuid', 'ref_table' => 'ordre_production_marchandises'],
            ],
            'ligne_proformas' => [
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
                ['from' => 'proforma_id', 'uuid' => 'proforma_uuid', 'ref_table' => 'proformas'],
            ],
            'lignes_avoirs' => [
                ['from' => 'avoir_id', 'uuid' => 'avoir_uuid', 'ref_table' => 'avoirs'],
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
            ],
            'lignes_bordereau_livraison' => [
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
                ['from' => 'bordereau_livraison_id', 'uuid' => 'bordereau_livraison_uuid', 'ref_table' => 'bordereaux_livraison'],
            ],
            'lignes_ecritures' => [
                ['from' => 'ecriture_id', 'uuid' => 'ecriture_uuid', 'ref_table' => 'ecritures_comptables'],
            ],
            'lignes_entree_stock' => [
                ['from' => 'production_id', 'uuid' => 'production_uuid', 'ref_table' => 'productions'],
                ['from' => 'entrepot_id', 'uuid' => 'entrepot_uuid', 'ref_table' => 'agences'],
                ['from' => 'entree_stock_id', 'uuid' => 'entree_stock_uuid', 'ref_table' => 'entrees_stock'],
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
                ['from' => 'categorie_id', 'uuid' => 'categorie_uuid', 'ref_table' => 'categorie_articles'],
            ],
            'lignes_livraison' => [
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
                ['from' => 'livraison_id', 'uuid' => 'livraison_uuid', 'ref_table' => 'livraisons'],
            ],
            'lignes_ordre_production' => [
                ['from' => 'matiere_premiere_id', 'uuid' => 'matiere_premiere_uuid', 'ref_table' => 'matieres_premieres'],
                ['from' => 'ordre_production_id', 'uuid' => 'ordre_production_uuid', 'ref_table' => 'ordres_production'],
            ],
            'lignes_sorties_stock' => [
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
                ['from' => 'sortie_stock_id', 'uuid' => 'sortie_stock_uuid', 'ref_table' => 'sorties_stock'],
            ],
            'livraisons' => [
                ['from' => 'termine_par', 'uuid' => 'termine_par_uuid', 'ref_table' => 'users'],
                ['from' => 'commence_par', 'uuid' => 'commence_par_uuid', 'ref_table' => 'users'],
                ['from' => 'annule_par', 'uuid' => 'annule_par_uuid', 'ref_table' => 'users'],
                ['from' => 'bordereau_id', 'uuid' => 'bordereau_uuid', 'ref_table' => 'bordereaux_livraison'],
                ['from' => 'transporteur_id', 'uuid' => 'transporteur_uuid', 'ref_table' => 'transporteurs'],
                ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients'],
            ],
            'magasiniers' => [
                ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences'],
            ],
            'marchandises' => [
                ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users'],
                ['from' => 'categorie_id', 'uuid' => 'categorie_uuid', 'ref_table' => 'categorie_marchandises'],
            ],
            'marchandises_produites' => [
                ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users'],
                ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users'],
                ['from' => 'operateur_id', 'uuid' => 'operateur_uuid', 'ref_table' => 'users'],
                ['from' => 'marchandise_id', 'uuid' => 'marchandise_uuid', 'ref_table' => 'marchandises'],
                ['from' => 'ordre_production_id', 'uuid' => 'ordre_production_uuid', 'ref_table' => 'ordre_production_marchandises'],
            ],
            'matieres_premieres' => [
                ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users'],
                ['from' => 'categorie_id', 'uuid' => 'categorie_uuid', 'ref_table' => 'categories_mp'],
            ],
            'matieres_premieres_produites' => [
                ['from' => 'matiere_premiere_id', 'uuid' => 'matiere_premiere_uuid', 'ref_table' => 'matieres_premieres'],
                ['from' => 'ordre_production_m_p_id', 'uuid' => 'ordre_production_m_p_uuid', 'ref_table' => 'ordre_production_m_p_s'],
            ],
            'mode_paiements' => [
                ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users'],
                ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users'],
            ],
            'motifs_remise' => [
                ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users'],
                ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users'],
            ],
            'mouvements_caisse' => [
                ['from' => 'modified_by', 'uuid' => 'modified_by_uuid', 'ref_table' => 'users'],
                ['from' => 'caisse_id', 'uuid' => 'caisse_uuid', 'ref_table' => 'caisses'],
                ['from' => 'caissier_id', 'uuid' => 'caissier_uuid', 'ref_table' => 'caissiers'],
                ['from' => 'caisse_destination_id', 'uuid' => 'caisse_destination_uuid', 'ref_table' => 'caisses'],
            ],
            'mouvements_stock' => [
                ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences'],
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
            ],
            'mouvements_stock_production' => [
                ['from' => 'utilisateur_id', 'uuid' => 'utilisateur_uuid', 'ref_table' => 'users'],
                ['from' => 'entrepot_id', 'uuid' => 'entrepot_uuid', 'ref_table' => 'agences'],
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
            ],
            'operations_bancaires' => [
                ['from' => 'compte_bancaire_id', 'uuid' => 'compte_bancaire_uuid', 'ref_table' => 'comptes_bancaires'],
            ],
            'ordre_production_m_p_s' => [
                ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users'],
                ['from' => 'matiere_premiere_id', 'uuid' => 'matiere_premiere_uuid', 'ref_table' => 'matieres_premieres'],
            ],
            'ordre_production_marchandises' => [
                ['from' => 'marchandise_id', 'uuid' => 'marchandise_uuid', 'ref_table' => 'marchandises'],
                ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users'],
                ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users'],
                ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users'],
            ],
            'ordres_production' => [
                ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users'],
                ['from' => 'article_produit_id', 'uuid' => 'article_produit_uuid', 'ref_table' => 'articles'],
            ],
            'paiements' => [
                ['from' => 'facture_id', 'uuid' => 'facture_uuid', 'ref_table' => 'factures'],
                ['from' => 'facture_vente_direct_id', 'uuid' => 'facture_vente_direct_uuid', 'ref_table' => 'facture_vente_directs'],
                ['from' => 'mode_paiement_id', 'uuid' => 'mode_paiement_uuid', 'ref_table' => 'mode_paiements'],
                ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users'],
                ['from' => 'utilisateur_id', 'uuid' => 'utilisateur_uuid', 'ref_table' => 'users'],
                ['from' => 'suivi_creance_id', 'uuid' => 'suivi_creance_uuid', 'ref_table' => 'suivi_creances'],
            ],
            'productions' => [
                ['from' => 'ordre_production_id', 'uuid' => 'ordre_production_uuid', 'ref_table' => 'ordres_production'],
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
                ['from' => 'responsable_id', 'uuid' => 'responsable_uuid', 'ref_table' => 'users'],
                ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users'],
            ],
            'proformas' => [
                ['from' => 'motif_remise_id', 'uuid' => 'motif_remise_uuid', 'ref_table' => 'motifs_remise'],
                ['from' => 'remise_id', 'uuid' => 'remise_uuid', 'ref_table' => 'remises'],
                ['from' => 'bon_commande_id', 'uuid' => 'bon_commande_uuid', 'ref_table' => 'bons_commande'],
                ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients'],
                ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences'],
                ['from' => 'commercial_id', 'uuid' => 'commercial_uuid', 'ref_table' => 'commerciaux'],
                ['from' => 'vendeur_id', 'uuid' => 'vendeur_uuid', 'ref_table' => 'vendeurs'],
                ['from' => 'mode_paiement_id', 'uuid' => 'mode_paiement_uuid', 'ref_table' => 'mode_paiements'],
                ['from' => 'facture_id', 'uuid' => 'facture_uuid', 'ref_table' => 'factures'],
                ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users'],
            ],
            'remise_motif' => [
                ['from' => 'motif_remise_id', 'uuid' => 'motif_remise_uuid', 'ref_table' => 'motifs_remise'],
                ['from' => 'remise_id', 'uuid' => 'remise_uuid', 'ref_table' => 'remises'],
            ],
            'remises' => [
                ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users'],
                ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users'],
            ],
            'role_permissions' => [
                ['from' => 'permission_id', 'uuid' => 'permission_uuid', 'ref_table' => 'permissions'],
                ['from' => 'role_id', 'uuid' => 'role_uuid', 'ref_table' => 'roles'],
            ],
            'roles' => [
                ['from' => 'parent_id', 'uuid' => 'parent_uuid', 'ref_table' => 'roles'],
            ],
            'series_lots' => [
                ['from' => 'fournisseur_id', 'uuid' => 'fournisseur_uuid', 'ref_table' => 'clients'],
                ['from' => 'matiere_premiere_id', 'uuid' => 'matiere_premiere_uuid', 'ref_table' => 'matieres_premieres'],
            ],
            'sorties_stock' => [
                ['from' => 'supprime_par', 'uuid' => 'supprime_par_uuid', 'ref_table' => 'users'],
                ['from' => 'modifie_par', 'uuid' => 'modifie_par_uuid', 'ref_table' => 'users'],
                ['from' => 'cree_par', 'uuid' => 'cree_par_uuid', 'ref_table' => 'users'],
                ['from' => 'entrepot_destination', 'uuid' => 'entrepot_destination_uuid', 'ref_table' => 'agences'],
                ['from' => 'entrepot_id', 'uuid' => 'entrepot_uuid', 'ref_table' => 'agences'],
                ['from' => 'valide_par', 'uuid' => 'valide_par_uuid', 'ref_table' => 'users'],
            ],
            'sorties_stock_mp' => [
                ['from' => 'matiere_premiere_id', 'uuid' => 'matiere_premiere_uuid', 'ref_table' => 'matieres_premieres'],
            ],
            'stock_production' => [
                ['from' => 'entrepot_id', 'uuid' => 'entrepot_uuid', 'ref_table' => 'agences'],
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
            ],
            'stocks_par_agence' => [
                ['from' => 'entrepot_id', 'uuid' => 'entrepot_uuid', 'ref_table' => 'agences'],
                ['from' => 'article_id', 'uuid' => 'article_uuid', 'ref_table' => 'articles'],
            ],
            'suivi_creance_actions' => [
                ['from' => 'suivi_creance_id', 'uuid' => 'suivi_creance_uuid', 'ref_table' => 'suivi_creances'],
            ],
            'suivi_creances' => [
                ['from' => 'client_id', 'uuid' => 'client_uuid', 'ref_table' => 'clients'],
                ['from' => 'facture_id', 'uuid' => 'facture_uuid', 'ref_table' => 'facture_vente_directs'],
            ],
            'taux_precomptes' => [
                ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users'],
                ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users'],
            ],
            'taux_tvas' => [
                ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users'],
                ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users'],
            ],
            'types_avoir' => [
                ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users'],
                ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users'],
            ],
            'user_permissions' => [
                ['from' => 'assigned_by', 'uuid' => 'assigned_by_uuid', 'ref_table' => 'users'],
                ['from' => 'permission_id', 'uuid' => 'permission_uuid', 'ref_table' => 'permissions'],
                ['from' => 'user_id', 'uuid' => 'user_uuid', 'ref_table' => 'users'],
            ],
            'user_roles' => [
                ['from' => 'assigned_by', 'uuid' => 'assigned_by_uuid', 'ref_table' => 'users'],
                ['from' => 'role_id', 'uuid' => 'role_uuid', 'ref_table' => 'roles'],
                ['from' => 'user_id', 'uuid' => 'user_uuid', 'ref_table' => 'users'],
            ],
            'vendeurs' => [
                ['from' => 'agence_id', 'uuid' => 'agence_uuid', 'ref_table' => 'agences'],
            ],
            'villes' => [
                ['from' => 'updated_by', 'uuid' => 'updated_by_uuid', 'ref_table' => 'users'],
                ['from' => 'created_by', 'uuid' => 'created_by_uuid', 'ref_table' => 'users'],
            ],
        ];
    }
};
