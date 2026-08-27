-- ============================================================================
-- SCRIPT DE VIDAGE DES TABLES TRANSACTIONNELLES
-- ============================================================================
-- Ce script vide toutes les tables de données transactionnelles (factures, 
-- bons, livraisons, paiements, etc.) tout en préservant les données de 
-- configuration et de référence.
-- 
-- ⚠️ ATTENTION : Cette opération est IRRÉVERSIBLE !
-- ⚠️ Assurez-vous d'avoir une sauvegarde avant d'exécuter ce script.
-- ============================================================================

-- Désactiver les contraintes de clés étrangères temporairement
PRAGMA foreign_keys = OFF;

BEGIN TRANSACTION;

-- ============================================================================
-- ÉTAPE 1 : VIDAGE DES TABLES DE LOGS ET SYSTÈME
-- ============================================================================
PRINT '🗑️  Nettoyage des logs et cache système...';

DELETE FROM activity_logs;
DELETE FROM cache;
DELETE FROM cache_locks;
DELETE FROM sessions;
DELETE FROM jobs;
DELETE FROM job_batches;
DELETE FROM failed_jobs;

PRINT '✅ Logs et cache nettoyés';

-- ============================================================================
-- ÉTAPE 2 : VIDAGE DES TABLES DE COMPTABILITÉ
-- ============================================================================
PRINT '📊 Suppression des écritures comptables...';

DELETE FROM lignes_ecritures;
DELETE FROM ecritures_comptables;
DELETE FROM ecriture_comptable_productions;

PRINT '✅ Écritures comptables supprimées';

-- ============================================================================
-- ÉTAPE 3 : VIDAGE DES TABLES DE TRÉSORERIE
-- ============================================================================
PRINT '💵 Suppression des opérations de trésorerie...';

DELETE FROM mouvements_caisse;
DELETE FROM operations_bancaires;

PRINT '✅ Opérations de trésorerie supprimées';

-- ============================================================================
-- ÉTAPE 4 : VIDAGE DES PAIEMENTS ET CRÉANCES
-- ============================================================================
PRINT '💰 Suppression des paiements et créances...';

DELETE FROM alertes_creances;
DELETE FROM suivi_creances;
DELETE FROM paiements;

PRINT '✅ Paiements et créances supprimés';

-- ============================================================================
-- ÉTAPE 5 : VIDAGE DES AVOIRS
-- ============================================================================
PRINT '📝 Suppression des avoirs...';

DELETE FROM lignes_avoirs;
DELETE FROM avoirs;

PRINT '✅ Avoirs supprimés';

-- ============================================================================
-- ÉTAPE 6 : VIDAGE DES LIVRAISONS
-- ============================================================================
PRINT '🚚 Suppression des livraisons...';

DELETE FROM lignes_livraison;
DELETE FROM livraisons;
DELETE FROM conversions_bordereau_factures;
DELETE FROM lignes_bordereau_livraison;
DELETE FROM bordereaux_livraison;

PRINT '✅ Livraisons supprimées';

-- ============================================================================
-- ÉTAPE 7 : VIDAGE DES FACTURES
-- ============================================================================
PRINT '📄 Suppression des factures...';

DELETE FROM ligne_facture_vente_directs;
DELETE FROM facture_vente_directs;
DELETE FROM ligne_factures;
DELETE FROM factures;

PRINT '✅ Factures supprimées';

-- ============================================================================
-- ÉTAPE 8 : VIDAGE DES BONS DE COMMANDE ET PROFORMAS
-- ============================================================================
PRINT '📋 Suppression des bons de commande et proformas...';

DELETE FROM ligne_bons_commande;
DELETE FROM bons_commande;
DELETE FROM ligne_proformas;
DELETE FROM proformas;

PRINT '✅ Bons de commande et proformas supprimés';

-- ============================================================================
-- ÉTAPE 9 : VIDAGE DES MOUVEMENTS DE STOCK
-- ============================================================================
PRINT '📦 Suppression des mouvements de stock...';

DELETE FROM lignes_sorties_stock;
DELETE FROM sorties_stock;
DELETE FROM sorties_stock_mp;
DELETE FROM lignes_entree_stock;
DELETE FROM entrees_stock;
DELETE FROM mouvements_stock;
DELETE FROM series_lots;

-- Mouvements stock production (peut avoir des FK problématiques)
DELETE FROM mouvements_stock_production WHERE 1=1;

PRINT '✅ Mouvements de stock supprimés';

-- ============================================================================
-- ÉTAPE 10 : VIDAGE DES ORDRES DE PRODUCTION
-- ============================================================================
PRINT '🏭 Suppression des productions...';

DELETE FROM composants_production;
DELETE FROM composants_ordre_production;
DELETE FROM productions;
DELETE FROM lignes_ordre_production;
DELETE FROM ordres_production;

DELETE FROM ligne_ordre_production_m_p_s;
DELETE FROM matieres_premieres_produites;
DELETE FROM ordre_production_m_p_s;

DELETE FROM ligne_ordre_production_marchandises;
DELETE FROM marchandises_produites;
DELETE FROM ordre_production_marchandises;

PRINT '✅ Productions supprimées';

-- ============================================================================
-- ÉTAPE 11 : VIDAGE DES STATISTIQUES
-- ============================================================================
PRINT '📈 Suppression des statistiques...';

-- Chiffres d'affaires (peut avoir des FK problématiques)
DELETE FROM chiffres_affaires WHERE 1=1;

PRINT '✅ Statistiques supprimées';

-- ============================================================================
-- ÉTAPE 12 : RÉINITIALISATION DES SOLDES
-- ============================================================================
PRINT '💰 Réinitialisation des soldes...';

-- Réinitialisation des soldes clients
UPDATE clients 
SET solde = 0, 
    credit = 0;

-- Réinitialisation des stocks articles
UPDATE articles 
SET stock_actuel = 0;

-- Réinitialisation des stocks par agence
UPDATE stocks_par_agence 
SET stock_actuel = 0;

-- Réinitialisation des stocks de production
UPDATE stock_production 
SET quantite_disponible = 0,
    quantite_reservee = 0,
    quantite_en_transit = 0,
    quantite_totale = 0,
    valeur_stock = 0;

-- Réinitialisation des stocks matières premières
UPDATE matieres_premieres 
SET stock_actuel = 0,
    valeur_stock = 0;

-- Réinitialisation des stocks marchandises
UPDATE marchandises 
SET stock_actuel = 0,
    valeur_stock = 0;

-- Réinitialisation des productions
UPDATE productions 
SET stock_actuel = 0
WHERE stock_actuel IS NOT NULL;

-- Réinitialisation des soldes de caisse (optionnel - garder le solde initial)
-- UPDATE caisses 
-- SET solde_actuel = solde_initial;

-- Réinitialisation des soldes bancaires (à ajuster selon besoin)
-- UPDATE comptes_bancaires 
-- SET solde = 0;

-- Réinitialisation des chiffres d'affaires commerciaux
UPDATE commerciaux 
SET chiffre_affaires_actuel = 0
WHERE chiffre_affaires_actuel IS NOT NULL;

-- Réinitialisation des chiffres d'affaires vendeurs
UPDATE vendeurs 
SET chiffre_affaires_actuel = 0
WHERE chiffre_affaires_actuel IS NOT NULL;

PRINT '✅ Soldes réinitialisés';

-- ============================================================================
-- ÉTAPE 13 : RÉINITIALISATION DES COMPTEURS AUTO-INCREMENT
-- ============================================================================
PRINT '🔢 Réinitialisation des compteurs...';

-- Pour SQLite, supprimer les entrées de la table sqlite_sequence
DELETE FROM sqlite_sequence WHERE name IN (
    'facture_vente_directs',
    'ligne_facture_vente_directs',
    'factures',
    'ligne_factures',
    'bons_commande',
    'ligne_bons_commande',
    'proformas',
    'ligne_proformas',
    'bordereaux_livraison',
    'lignes_bordereau_livraison',
    'livraisons',
    'lignes_livraison',
    'avoirs',
    'lignes_avoirs',
    'paiements',
    'entrees_stock',
    'lignes_entree_stock',
    'sorties_stock',
    'lignes_sorties_stock',
    'sorties_stock_mp',
    'mouvements_stock',
    'mouvements_stock_production',
    'ordres_production',
    'lignes_ordre_production',
    'productions',
    'composants_production',
    'composants_ordre_production',
    'ordre_production_m_p_s',
    'ligne_ordre_production_m_p_s',
    'matieres_premieres_produites',
    'ordre_production_marchandises',
    'ligne_ordre_production_marchandises',
    'marchandises_produites',
    'ecritures_comptables',
    'ecriture_comptable_productions',
    'lignes_ecritures',
    'mouvements_caisse',
    'operations_bancaires',
    'activity_logs',
    'chiffres_affaires',
    'conversions_bordereau_factures',
    'series_lots',
    'suivi_creances',
    'alertes_creances'
);

PRINT '✅ Compteurs réinitialisés';

-- ============================================================================
-- VALIDATION ET COMMIT
-- ============================================================================

-- Réactiver les contraintes de clés étrangères
PRAGMA foreign_keys = ON;

-- Vérifier l'intégrité de la base de données
PRAGMA integrity_check;

COMMIT;

PRINT '';
PRINT '============================================================================';
PRINT '✅ VIDAGE TERMINÉ AVEC SUCCÈS !';
PRINT '============================================================================';
PRINT '';
PRINT '📊 Résumé :';
PRINT '   ✓ Toutes les transactions ont été supprimées';
PRINT '   ✓ Les données de configuration sont préservées';
PRINT '   ✓ Les soldes ont été réinitialisés à zéro';
PRINT '   ✓ Les compteurs auto-increment ont été réinitialisés';
PRINT '';
PRINT '⚠️  Important :';
PRINT '   - Les clients, articles, agences, etc. sont conservés';
PRINT '   - Vous pouvez maintenant saisir de nouvelles factures et bons';
PRINT '   - Les numéros de factures recommenceront à 1';
PRINT '';
PRINT '============================================================================';

