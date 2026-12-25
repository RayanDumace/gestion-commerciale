/**
 * Configuration centralisée des permissions pour les éléments de menu
 * Utilise la génération automatique quand possible, avec des cas spéciaux pour les exceptions
 */

import { generatePermissionFromMenuLabel } from './permissionGenerator';

/**
 * Mapping spécial pour les éléments de menu qui nécessitent des permissions personnalisées
 * ou multiples. Pour les autres, la génération automatique est utilisée.
 */
const specialMappings = {
    // Général
    'Tableau de Bord': ['view.tableau_de_bord'],
    "Vue d'ensemble": ['view.vue_ensemble'],
    'Indicateurs détaillés': ['view.tableau_de_bord'],
    'Alertes critiques': ['view.tableau_de_bord'],

    // Paramétrage
    Villes: ['view.villes', 'create.villes'],
    Agence: ['view.agence', 'create.agence'],
    'Paramètre société': ['view.parametre_societe', 'edit.parametre_societe'],
    'Paramètre comptable': ['view.parametre_societe', 'edit.parametre_societe', 'view.parametre_comptable', 'edit.parametre_comptable'],
    'Tableau de bord comptable': ['view.ecritures_comptables', 'view.parametre_societe', 'view.parametre_comptable'],
    'Paramètres Généraux': ['view.parametre_societe', 'edit.parametre_societe', 'view.parametre_comptable', 'edit.parametre_comptable'],
    'Structure des comptes': ['view.parametre_societe', 'edit.parametre_societe', 'view.parametre_comptable', 'edit.parametre_comptable'],
    Monnaie: ['view.parametre_societe', 'edit.parametre_societe', 'view.parametre_comptable', 'edit.parametre_comptable'],
    'Catégories comptables': ['view.parametre_societe', 'edit.parametre_societe', 'view.parametre_comptable', 'edit.parametre_comptable'],
    'Plan comptable': ['view.plan_comptable', 'view.parametre_societe'],
    "Modèles d'écritures": ['view.parametre_comptable', 'view.ecritures_comptables'],
    'Règles automatiques': ['view.parametre_comptable', 'view.ecritures_comptables'],
    'Taux de change': ['view.parametre_comptable', 'view.parametre_societe'],
    'Comptes auxiliaires & tiers': ['view.parametre_comptable', 'view.ecritures_comptables'],
    'Analytique': ['view.parametre_comptable', 'view.ecritures_comptables'],
    'Budgets': ['view.parametre_comptable', 'view.ecritures_comptables'],
    'Budget prévisionnel': ['view.parametre_comptable', 'view.ecritures_comptables'],
    'Immobilisations': ['view.parametre_comptable', 'view.ecritures_comptables'],
    'Clôture & périodes': ['view.parametre_comptable', 'view.ecritures_comptables'],
    'Départements & services': ['view.parametre_comptable', 'view.parametre_societe'],
    'Gestion Comptes Standards': ['view.plan_comptable', 'view.parametre_societe'],
    'Paramètres utilisateurs': ['view.utilisateurs', 'create.utilisateurs'],
    'Configuration système': ['view.parametre_societe'],
    'Configurations commerciales': ['view.parametre_societe'],
    'Taux deTaxes': ['view.taux_tva', 'create.taux_tva', 'edit.taux_tva', 'delete.taux_tva'],

    // Commercial
    Clients: ['clients.view', 'clients.action', 'clients.create'],
    Commerciaux: ['view.commerciaux', 'create.commerciaux'],
    "Chiffre d'affaire": ['view.chiffre_affaire'],

    // Gestion Financière - Créances
    'Gestion des Créances': ['view.gestion_creances'],
    'Saisie créance manuelle': ['view.saisie_creance_manuelle'],

    // Stock - Autres
    'Gérer Articles': ['articles.create', 'articles.action', 'articles.view'],
    'Gérer Familles articles': ['familles_articles.create', 'familles_articles.action', 'familles_articles.view'],
    'Saisie inventaire': ['create.saisie_inventaire'],
    'Valorisation du stock': ['view.valorisation_stock'],
    'Dépréciation du stock': ['view.depreciations', 'create.depreciations'],
    'Constater une dépréciation': ['create.depreciations'],
    'Suivi des dépréciations': ['view.depreciations'],
    'Paramètres dépréciation': ['manage.depreciations'],
    'Stocks par Entrepôt': ['view.stocks_par_entrepot'],
    'Stocks par entrepôt': ['view.stocks_par_entrepot'],
    'Suivi des articles': ['view.stock_follow'],
    Inventaire: ['create.saisie_inventaire'], // Utilise la permission de création pour l'inventaire
    'Paramètre stock': ['view.conditionnement'],
    Conditionnement: ['view.conditionnement', 'create.conditionnement', 'edit.conditionnement', 'delete.conditionnement'],

    // Ventes - Créer
    'Facture vente direct': ['facture_vente_direct.create'],
    'Facture avoir': ['facture_avoir.create'],
    'Créer Proforma': ['proforma.create'],
    'B. commande': ['bon_commande.create'],

    // Ventes - Action
    'Action Facture': ['facture_vente_direct.action'],
    'Action Proforma': ['proforma.action'],
    'Action Avoir': ['facture_avoir.action'],
    'Action Bon de commande': ['bon_commande.action'],

    // Ventes - Afficher
    'Afficher Facture': ['facture_vente_direct.view', 'facture_vente_direct.action'],
    'Afficher Proforma': ['proforma.view', 'proforma.action'],
    'Afficher Avoir': ['facture_avoir.view', 'facture_avoir.action'],
    'Afficher Bon de commande': ['bon_commande.view', 'bon_commande.action'],

    // Location
    'Créer Location': ['location.create'],
    'Action Location': ['location.action'],
    'Afficher Location': ['location.view'],

    // Exploitation
    'Créer Exploitation': ['exploitation.create'],
    'Action Exploitation': ['exploitation.action'],
    'Afficher Exploitation': ['exploitation.view'],

    // Achats
    'Créer Achats': ['achats.create'],
    Achats: ['achats.view', 'achats.valider', 'achats.action', 'achats.create'],
    'Fournisseurs achats': ['achats.view', 'achats.create', 'achats.action'],
    'Créances fournisseurs': ['achats.view', 'achats.action', 'achats.create'],

    // Note: Les permissions de consultation ont été supprimées car obsolètes
    // Les consultations utilisent maintenant les permissions de la sous-catégorie "Ventes"
    // (facture_vente_direct.view, proforma.view, facture_avoir.view, bon_commande.view)

    // Livraisons (une seule permission par élément)
    'Gestion des Livraisons': ['view.gestion_livraisons'],
    'Suivi de livraison': ['view.suivi_livraisons'],
    'Conversion bordereau → facture': ['view.conversion_bl_facture'],
    Transporteurs: ['view.transporteurs'],

    // Paramètres facturation
    'Paramètres facturation': ['view.parametres_facturation'],
    'Format de facturation': ['manage.billing_formats'],

    // Comptabilité
    'Comptabilité': ['view.ecritures_comptables', 'create.ecritures_comptables'],
    'Saisie': ['view.ecritures_comptables', 'create.ecritures_comptables'],
    'Saisie par journal': ['view.ecritures_comptables', 'create.ecritures_comptables'],
    'Saisie OD (Opérations diverses)': ['view.ecritures_comptables', 'create.ecritures_comptables'],
    'Saisie achat': ['view.ecritures_comptables', 'create.ecritures_comptables'],
    'Saisie vente': ['view.ecritures_comptables', 'create.ecritures_comptables'],
    'Saisie banque': ['view.ecritures_comptables', 'create.ecritures_comptables'],
    'Saisie caisse': ['view.ecritures_comptables', 'create.ecritures_comptables'],
    "Saisie à-nouveaux": ['view.ecritures_comptables', 'create.ecritures_comptables'],
    'Saisie paie': ['view.ecritures_comptables', 'create.ecritures_comptables'],
    'Saisie régularisation / situation': ['view.ecritures_comptables', 'create.ecritures_comptables'],
    'Saisie immobilisation': ['view.ecritures_comptables', 'create.ecritures_comptables'],
    'Écritures comptables GesCom': ['view.ecritures_comptables_gescom'],
    'Paramètres comptables GesCom': ['view.parametres_comptables_gescom', 'create.parametres_comptables_gescom'],
    'Paramètres comptables': ['view.parametres_comptables', 'edit.parametres_comptables'],
    'Gestion Comptes Standards': ['view.comptes_standards', 'create.comptes_standards'],
    'Écritures Comptables': ['view.ecritures_comptables', 'create.ecritures_comptables'],

    // Gestion Financière
    Trésorerie: ['view.tresorerie'],

    // Trésorerie
    Banque: ['view.banque', 'create.banque'],
    'Clôture journalière': ['view.cloture_journaliere', 'create.cloture_journaliere'],
    'Saisie avance sur achat': ['view.saisie_avance_achat', 'create.saisie_avance_achat'],
    'Saisie encaissement': ['view.saisie_encaissement', 'create.saisie_encaissement'],
    'Saisie décaissement': ['view.saisie_decaissement', 'create.saisie_decaissement'],
    'Gestion mouvements caisse': ['view.gestion_mouvements_caisse', 'create.gestion_mouvements_caisse'],
    'Paramètres trésorerie': ['view.configuration_caisses'],
    'Configuration caisses': ['view.configuration_caisses', 'create.configuration_caisses'],

    // Gestion de projets
    'Gestion de Projets': ['view.projets'],
    Projets: ['view.projets'],

    // Production
    'Ordre de production': ['view.ordre_production', 'create.ordre_production'],
    Production: ['view.production', 'create.production'],
    'Écritures comptables de production': ['view.ecritures_comptables_production'],
    'Paramètres comptables GesPro': ['view.parametres_comptables_gespro', 'edit.parametres_comptables_gespro'],

    // Rapports
    'Chiffre mensuel comptable': ['view.chiffre_mensuel_comptable'],
    'Rapport de trésorerie': ['view.tresorerie'],
    'Analyse des créances': ['view.analyse_creances'],
    'Rapport de caisse': ['view.configuration_caisses'],
    'État des stocks': ['view.mouvements_stock'],
    'Mouvements de stock': ['view.mouvements_stock'],
    'Valeur du stock': ['view.valeur_stock'],
    'Rapport de production': ['view.production'],
    'Analyse des coûts': ['view.analyse_couts'],
    'Rendement production': ['view.rendement_production'],

    // Utilitaires
    Import: ['view.import', 'execute.import'],
    Export: ['view.export', 'execute.export'],
    'Correction mappings': ['view.import_mapping'],
    Sauvegarde: ['view.export'],
    Restauration: ['view.import'],
    'Logs système': ['view.gestion_acces'],
};

/**
 * Construit la permission de consultation par défaut d'un libellé de menu.
 * Convention: view.{ressource_normalisee}
 *
 * @param {string} menuLabel - Le libellé de l'élément de menu
 * @returns {string} - La permission de consultation correspondante
 */
function generateViewPermissionFromLabel(menuLabel) {
    const normalized = menuLabel
        .toLowerCase()
        .replace(/\s*'\s*/g, '_')
        .replace(/\s+/g, '_')
        .replace(/\//g, '_')
        .replace(/→/g, '_')
        .replace(/é/g, 'e')
        .replace(/è/g, 'e')
        .replace(/ê/g, 'e')
        .replace(/à/g, 'a')
        .replace(/â/g, 'a')
        .replace(/ç/g, 'c')
        .replace(/ù/g, 'u')
        .replace(/ô/g, 'o')
        .replace(/î/g, 'i')
        .replace(/ï/g, 'i')
        .replace(/ü/g, 'u')
        .replace(/ö/g, 'o');

    return `view.${normalized}`;
}

/**
 * Obtient les permissions pour un élément de menu
 * Utilise le mapping spécial si disponible, sinon génère automatiquement
 *
 * @param {string} menuLabel - Le label de l'élément de menu
 * @returns {string[]} - Tableau de permissions
 */
export function getPermissionsForMenuLabel(menuLabel) {
    if (!menuLabel || typeof menuLabel !== 'string') {
        return [];
    }

    // Vérifier d'abord les mappings spéciaux
    if (specialMappings[menuLabel]) {
        return specialMappings[menuLabel];
    }

    // Génération automatique pour les éléments standardisés (Créer/Action/Afficher)
    const autoPermissions = generatePermissionFromMenuLabel(menuLabel);
    if (autoPermissions.length > 0) {
        return autoPermissions;
    }

    // Les libellés simples utilisent la convention view.{ressource}
    return [generateViewPermissionFromLabel(menuLabel)];
}

/**
 * Génère le mapping complet des permissions depuis la structure du menu
 * @param {Array} menuStructure - Structure du menu depuis Accueil.vue
 * @returns {Object} - Mapping des labels vers les permissions
 */
export function generateMenuPermissions(menuStructure) {
    const mapping = {};

    function processMenuItems(items) {
        if (!Array.isArray(items)) {
            return;
        }

        items.forEach((item) => {
            if (typeof item === 'string') {
                // C'est un élément de menu simple
                mapping[item] = getPermissionsForMenuLabel(item);
            } else if (item.label && item.children) {
                // C'est un élément avec des enfants
                processMenuItems(item.children);
            }
        });
    }

    processMenuItems(menuStructure);

    return mapping;
}
