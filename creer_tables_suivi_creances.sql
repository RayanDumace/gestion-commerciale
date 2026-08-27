-- Script de création des tables de suivi avancé des créances
-- ExSafe - Système de gestion des créances

-- 1. Table de suivi des créances
CREATE TABLE IF NOT EXISTS suivi_creances (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    facture_id INTEGER NOT NULL,
    client_id INTEGER NOT NULL,
    montant_initial DECIMAL(15,2) NOT NULL,
    acompte_initial DECIMAL(15,2) DEFAULT 0,
    montant_restant DECIMAL(15,2) NOT NULL,
    pourcentage_paye DECIMAL(5,2) DEFAULT 0,
    statut_suivi TEXT DEFAULT 'actif' CHECK (statut_suivi IN ('actif', 'en_retard', 'recouvrement', 'solde')),
    date_dernier_paiement DATE NULL,
    date_derniere_relance DATE NULL,
    nombre_relances INTEGER DEFAULT 0,
    nombre_rappel INTEGER DEFAULT 0,
    commentaires_suivi TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Table d'alertes et relances
CREATE TABLE IF NOT EXISTS alertes_creances (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    creance_id INTEGER NOT NULL,
    type_alerte TEXT NOT NULL CHECK (type_alerte IN ('rappel', 'relance', 'mise_en_demeure', 'recouvrement')),
    date_alerte DATE NOT NULL,
    date_echeance DATE NOT NULL,
    montant_du DECIMAL(15,2) NOT NULL,
    jours_retard INTEGER DEFAULT 0,
    statut_alerte TEXT DEFAULT 'envoyee' CHECK (statut_alerte IN ('envoyee', 'lue', 'traitee')),
    mode_envoi TEXT NOT NULL CHECK (mode_envoi IN ('email', 'sms', 'courrier', 'telephone')),
    contenu_message TEXT NULL,
    reponse_client TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Amélioration de la table paiements existante
-- Ajouter les nouvelles colonnes à la table paiements

-- Vérifier si les colonnes existent déjà avant de les ajouter
PRAGMA table_info(paiements);

-- Ajouter les nouvelles colonnes si elles n'existent pas
ALTER TABLE paiements ADD COLUMN type_paiement TEXT DEFAULT 'paiement_partiel' CHECK (type_paiement IN ('acompte', 'paiement_partiel', 'paiement_final'));
ALTER TABLE paiements ADD COLUMN montant_avant_paiement DECIMAL(15,2) NULL;
ALTER TABLE paiements ADD COLUMN montant_apres_paiement DECIMAL(15,2) NULL;
ALTER TABLE paiements ADD COLUMN reste_a_payer_avant DECIMAL(15,2) NULL;
ALTER TABLE paiements ADD COLUMN reste_a_payer_apres DECIMAL(15,2) NULL;
ALTER TABLE paiements ADD COLUMN numero_cheque VARCHAR(50) NULL;
ALTER TABLE paiements ADD COLUMN banque_emetteur VARCHAR(100) NULL;
ALTER TABLE paiements ADD COLUMN valide_par INTEGER NULL;
ALTER TABLE paiements ADD COLUMN date_validation TIMESTAMP NULL;

-- 4. Créer les index pour optimiser les performances
CREATE INDEX IF NOT EXISTS idx_suivi_creances_facture_id ON suivi_creances(facture_id);
CREATE INDEX IF NOT EXISTS idx_suivi_creances_client_id ON suivi_creances(client_id);
CREATE INDEX IF NOT EXISTS idx_suivi_creances_statut ON suivi_creances(statut_suivi);
CREATE INDEX IF NOT EXISTS idx_suivi_creances_date_dernier_paiement ON suivi_creances(date_dernier_paiement);

CREATE INDEX IF NOT EXISTS idx_alertes_creances_creance_id ON alertes_creances(creance_id);
CREATE INDEX IF NOT EXISTS idx_alertes_creances_type_alerte ON alertes_creances(type_alerte);
CREATE INDEX IF NOT EXISTS idx_alertes_creances_date_alerte ON alertes_creances(date_alerte);
CREATE INDEX IF NOT EXISTS idx_alertes_creances_statut ON alertes_creances(statut_alerte);

-- 5. Insérer les données initiales pour les proformas existants
INSERT OR IGNORE INTO suivi_creances (
    facture_id, 
    client_id, 
    montant_initial, 
    acompte_initial, 
    montant_restant, 
    pourcentage_paye, 
    statut_suivi, 
    date_dernier_paiement,
    nombre_relances,
    nombre_rappel,
    created_at,
    updated_at
)
SELECT 
    f.id as facture_id,
    COALESCE(f.client_id, 1) as client_id,
    f.total_ttc as montant_initial,
    f.acompte as acompte_initial,
    (f.total_ttc - f.acompte - COALESCE(p.total_paiements, 0)) as montant_restant,
    CASE 
        WHEN f.total_ttc > 0 THEN 
            ((f.acompte + COALESCE(p.total_paiements, 0)) / f.total_ttc) * 100 
        ELSE 0 
    END as pourcentage_paye,
    CASE 
        WHEN (f.total_ttc - f.acompte - COALESCE(p.total_paiements, 0)) <= 0 THEN 'solde'
        WHEN f.date_echeance < date('now') THEN 
            CASE 
                WHEN julianday('now') - julianday(f.date_echeance) > 30 THEN 'recouvrement'
                ELSE 'en_retard'
            END
        ELSE 'actif'
    END as statut_suivi,
    p.dernier_paiement as date_dernier_paiement,
    0 as nombre_relances,
    0 as nombre_rappel,
    datetime('now') as created_at,
    datetime('now') as updated_at
FROM facture_vente_directs f
LEFT JOIN (
    SELECT 
        facture_vente_direct_id,
        SUM(montant) as total_paiements,
        MAX(date_paiement) as dernier_paiement
    FROM paiements 
    GROUP BY facture_vente_direct_id
) p ON f.id = p.facture_vente_direct_id
WHERE f.type_facture = 'proforma' 
AND f.statut = 'validée';

-- 6. Créer des alertes pour les créances en retard
INSERT OR IGNORE INTO alertes_creances (
    creance_id,
    type_alerte,
    date_alerte,
    date_echeance,
    montant_du,
    jours_retard,
    statut_alerte,
    mode_envoi,
    contenu_message,
    created_at
)
SELECT 
    f.id as creance_id,
    CASE 
        WHEN julianday('now') - julianday(f.date_echeance) > 30 THEN 'recouvrement'
        ELSE 'relance'
    END as type_alerte,
    date('now') as date_alerte,
    f.date_echeance as date_echeance,
    (f.total_ttc - f.acompte - COALESCE(p.total_paiements, 0)) as montant_du,
    CAST(julianday('now') - julianday(f.date_echeance) AS INTEGER) as jours_retard,
    'envoyee' as statut_alerte,
    'email' as mode_envoi,
    'Relance automatique pour créance en retard' as contenu_message,
    datetime('now') as created_at
FROM facture_vente_directs f
LEFT JOIN (
    SELECT 
        facture_vente_direct_id,
        SUM(montant) as total_paiements
    FROM paiements 
    GROUP BY facture_vente_direct_id
) p ON f.id = p.facture_vente_direct_id
WHERE f.type_facture = 'proforma' 
AND f.statut = 'validée'
AND f.date_echeance < date('now')
AND (f.total_ttc - f.acompte - COALESCE(p.total_paiements, 0)) > 0;

-- 7. Afficher les statistiques finales
SELECT 
    '=== STATISTIQUES DU SUIVI DES CRÉANCES ===' as info;

SELECT 
    COUNT(*) as total_creances,
    SUM(CASE WHEN statut_suivi = 'actif' THEN 1 ELSE 0 END) as actives,
    SUM(CASE WHEN statut_suivi = 'en_retard' THEN 1 ELSE 0 END) as en_retard,
    SUM(CASE WHEN statut_suivi = 'recouvrement' THEN 1 ELSE 0 END) as recouvrement,
    SUM(CASE WHEN statut_suivi = 'solde' THEN 1 ELSE 0 END) as soldees,
    SUM(montant_restant) as total_restant,
    AVG(pourcentage_paye) as pourcentage_moyen_paye
FROM suivi_creances;

SELECT 
    '=== STATISTIQUES DES ALERTES ===' as info;

SELECT 
    COUNT(*) as total_alertes,
    SUM(CASE WHEN type_alerte = 'rappel' THEN 1 ELSE 0 END) as rappels,
    SUM(CASE WHEN type_alerte = 'relance' THEN 1 ELSE 0 END) as relances,
    SUM(CASE WHEN type_alerte = 'recouvrement' THEN 1 ELSE 0 END) as recouvrements,
    SUM(CASE WHEN statut_alerte = 'envoyee' THEN 1 ELSE 0 END) as envoyees,
    SUM(CASE WHEN statut_alerte = 'lue' THEN 1 ELSE 0 END) as lues,
    SUM(CASE WHEN statut_alerte = 'traitee' THEN 1 ELSE 0 END) as traitees
FROM alertes_creances;
