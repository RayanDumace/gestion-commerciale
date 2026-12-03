import { Archive, BellRing, Factory, FolderKanban, Landmark, Package, Settings, ShoppingCart, UserCog, Users } from 'lucide-vue-next';
import type { Component } from 'vue';

export interface BackupGroupDefinition {
    key: string;
    label: string;
    description: string;
    icon: Component;
    tables: string[];
}

export interface BackupItem {
    name: string;
    label: string;
    count: number;
}

export interface BackupGroup {
    key: string;
    label: string;
    description: string;
    icon: Component;
    items: BackupItem[];
}

/**
 * Regroupement métier des données sauvegardables. L'utilisateur ne voit que
 * ces libellés : les noms techniques des tables restent internes au payload.
 */
export const BACKUP_GROUPS: BackupGroupDefinition[] = [
    {
        key: 'ventes',
        label: 'Ventes & facturation',
        description: 'Factures, proformas, avoirs, bons de commande et livraisons.',
        icon: ShoppingCart,
        tables: [
            'factures',
            'ligne_factures',
            'facture_vente_directs',
            'ligne_facture_vente_directs',
            'proformas',
            'ligne_proformas',
            'avoirs',
            'lignes_avoirs',
            'bons_commande',
            'ligne_bons_commande',
            'bordereaux_livraison',
            'lignes_bordereau_livraison',
            'livraisons',
            'lignes_livraison',
            'conversions_bordereau_factures',
            'paiements',
            'remises',
            'remise_motif',
            'motifs_remise',
            'types_avoir',
            'billing_formats',
            'sequences_documents',
            'livraison_points',
            'livraison_positions',
            'livraison_point_articles',
            'tournees',
        ],
    },
    {
        key: 'partenaires',
        label: 'Clients & partenaires',
        description: 'Clients, commerciaux, vendeurs, transporteurs et agences.',
        icon: Users,
        tables: ['clients', 'commerciaux', 'vendeurs', 'transporteurs', 'agences', 'villes', 'caissiers', 'caissier_caisse', 'magasiniers'],
    },
    {
        key: 'stock',
        label: 'Articles & stock',
        description: 'Catalogue, catégories, stocks, entrées, sorties et inventaires.',
        icon: Package,
        tables: [
            'articles',
            'categorie_articles',
            'conditionnements',
            'marchandises',
            'marchandises_produites',
            'matieres_premieres',
            'matieres_premieres_produites',
            'categorie_marchandises',
            'categories_mp',
            'entrees_stock',
            'lignes_entree_stock',
            'sorties_stock',
            'lignes_sorties_stock',
            'sorties_stock_mp',
            'inventaires',
            'ligne_inventaires',
            'mouvements_stock',
            'stock_movements',
            'stocks_par_agence',
            'series_lots',
            'tache_articles',
        ],
    },
    {
        key: 'production',
        label: 'Production',
        description: 'Ordres de production, matières premières et composants.',
        icon: Factory,
        tables: [
            'ordres_production',
            'ordre_production_marchandises',
            'ordre_production_m_p_s',
            'ligne_ordre_production_marchandises',
            'ligne_ordre_production_m_p_s',
            'lignes_ordre_production',
            'composants_ordre_production',
            'composants_production',
            'productions',
            'stock_production',
            'mouvements_stock_production',
            'ecritures_comptables_production',
            'ecriture_comptable_productions',
        ],
    },
    {
        key: 'comptabilite',
        label: 'Comptabilité & trésorerie',
        description: 'Écritures, comptes, caisses, banques et opérations.',
        icon: Landmark,
        tables: [
            'ecritures_comptables',
            'lignes_ecritures',
            'comptes_standards',
            'plans_comptables_standards',
            'type_elements_comptes',
            'comptes_comptables_tresorerie',
            'parametres_comptables_gescom',
            'parametres_comptables_gespro',
            'parametres_comptables_mp',
            'parametre_comptable_stocks',
            'taux_tvas',
            'taux_precomptes',
            'chiffres_affaires',
            'rapports_cloture',
            'caisses',
            'clotures_journalieres',
            'mouvements_caisse',
            'banques',
            'comptes_bancaires',
            'operations_bancaires',
        ],
    },
    {
        key: 'recouvrement',
        label: 'Recouvrement',
        description: 'Créances, alertes et actions de suivi.',
        icon: BellRing,
        tables: ['suivi_creances', 'suivi_creance_actions', 'alertes_creances'],
    },
    {
        key: 'projets',
        label: 'Projets & exploitation',
        description: 'Projets, tâches, étapes, locations et exploitations.',
        icon: FolderKanban,
        tables: [
            'projets',
            'taches_projet',
            'etapes_projet',
            'evenements_projet',
            'tache_utilisateur',
            'exploitations',
            'exploitation_sites',
            'exploitation_lignes',
            'exploitation_bs_lignes',
            'locations',
            'ligne_locations',
            'location_prolongations',
            'ligne_location_prolongations',
            'location_retours',
            'ligne_location_retours',
        ],
    },
    {
        key: 'acces',
        label: 'Utilisateurs & accès',
        description: 'Comptes, rôles, permissions et journal d’activité.',
        icon: UserCog,
        tables: [
            'users',
            'utilisateurs',
            'roles',
            'permissions',
            'role_permissions',
            'user_roles',
            'user_permissions',
            'user_presences',
            'activity_logs',
            'password_reset_tokens',
        ],
    },
    {
        key: 'parametres',
        label: 'Paramètres & synchronisation',
        description: 'Réglages de l’application, de la société et synchronisation.',
        icon: Settings,
        tables: [
            'parametre_societes',
            'parametres_facturation',
            'mode_paiements',
            'database_migrations_history',
            'sync_logs',
            'sync_outbox',
            'sync_state',
            'sync_tombstones',
        ],
    },
];

/**
 * Libellés lisibles pour chaque table. Les tables absentes de ce dictionnaire
 * sont humanisées automatiquement.
 */
const TABLE_LABELS: Record<string, string> = {
    activity_logs: 'Journal d’activité',
    agences: 'Agences',
    alertes_creances: 'Alertes de créances',
    articles: 'Articles',
    avoirs: 'Avoirs',
    banques: 'Banques',
    billing_formats: 'Modèles de facturation',
    bons_commande: 'Bons de commande',
    bordereaux_livraison: 'Bordereaux de livraison',
    caisses: 'Caisses',
    caissier_caisse: 'Affectations des caissiers',
    caissiers: 'Caissiers',
    categorie_articles: 'Catégories d’articles',
    categorie_marchandises: 'Catégories de marchandises',
    categories_mp: 'Catégories de matières premières',
    chiffres_affaires: 'Chiffres d’affaires',
    clients: 'Clients',
    clotures_journalieres: 'Clôtures journalières',
    commerciaux: 'Commerciaux',
    composants_ordre_production: 'Composants des ordres de production',
    composants_production: 'Composants de production',
    comptes_bancaires: 'Comptes bancaires',
    comptes_comptables_tresorerie: 'Comptes de trésorerie',
    comptes_standards: 'Comptes comptables',
    conditionnements: 'Conditionnements',
    conversions_bordereau_factures: 'Conversions de bordereaux en factures',
    database_migrations_history: 'Historique des mises à jour',
    ecriture_comptable_productions: 'Écritures de production',
    ecritures_comptables: 'Écritures comptables',
    ecritures_comptables_production: 'Écritures comptables de production',
    entrees_stock: 'Entrées de stock',
    etapes_projet: 'Étapes de projet',
    evenements_projet: 'Événements de projet',
    exploitation_bs_lignes: 'Lignes de bons de sortie d’exploitation',
    exploitation_lignes: 'Lignes d’exploitation',
    exploitation_sites: 'Sites d’exploitation',
    exploitations: 'Exploitations',
    facture_vente_directs: 'Factures de vente directe',
    factures: 'Factures',
    inventaires: 'Inventaires',
    ligne_bons_commande: 'Lignes de bons de commande',
    ligne_facture_vente_directs: 'Lignes de factures directes',
    ligne_factures: 'Lignes de factures',
    ligne_inventaires: 'Lignes d’inventaire',
    ligne_location_prolongations: 'Lignes de prolongation de location',
    ligne_location_retours: 'Lignes de retour de location',
    ligne_locations: 'Lignes de location',
    ligne_ordre_production_m_p_s: 'Lignes de production (matières premières)',
    ligne_ordre_production_marchandises: 'Lignes de production (marchandises)',
    ligne_proformas: 'Lignes de proformas',
    lignes_avoirs: 'Lignes d’avoirs',
    lignes_bordereau_livraison: 'Lignes de bordereaux de livraison',
    lignes_ecritures: 'Lignes d’écritures',
    lignes_entree_stock: 'Lignes d’entrée de stock',
    lignes_livraison: 'Lignes de livraison',
    lignes_ordre_production: 'Lignes d’ordres de production',
    lignes_sorties_stock: 'Lignes de sorties de stock',
    livraison_point_articles: 'Articles des points de livraison',
    livraison_points: 'Points de livraison',
    livraison_positions: 'Positions de livraison',
    livraisons: 'Livraisons',
    location_prolongations: 'Prolongations de location',
    location_retours: 'Retours de location',
    locations: 'Locations',
    magasiniers: 'Magasiniers',
    marchandises: 'Marchandises',
    marchandises_produites: 'Marchandises produites',
    matieres_premieres: 'Matières premières',
    matieres_premieres_produites: 'Matières premières produites',
    mode_paiements: 'Modes de paiement',
    motifs_remise: 'Motifs de remise',
    mouvements_caisse: 'Mouvements de caisse',
    mouvements_stock: 'Mouvements de stock',
    mouvements_stock_production: 'Mouvements de stock de production',
    operations_bancaires: 'Opérations bancaires',
    ordre_production_m_p_s: 'Ordres de production (matières premières)',
    ordre_production_marchandises: 'Ordres de production (marchandises)',
    ordres_production: 'Ordres de production',
    paiements: 'Paiements',
    parametre_comptable_stocks: 'Paramètres comptables des stocks',
    parametre_societes: 'Informations de la société',
    parametres_comptables_gescom: 'Paramètres comptables (gestion commerciale)',
    parametres_comptables_gespro: 'Paramètres comptables (gestion production)',
    parametres_comptables_mp: 'Paramètres comptables (matières premières)',
    parametres_facturation: 'Paramètres de facturation',
    password_reset_tokens: 'Réinitialisations de mot de passe',
    permissions: 'Permissions',
    plans_comptables_standards: 'Plan comptable',
    productions: 'Productions',
    proformas: 'Proformas',
    projets: 'Projets',
    rapports_cloture: 'Rapports de clôture',
    remise_motif: 'Motifs de remise',
    remises: 'Remises',
    role_permissions: 'Permissions des rôles',
    roles: 'Rôles',
    sequences_documents: 'Séquences de documents',
    series_lots: 'Séries et lots',
    sorties_stock: 'Sorties de stock',
    sorties_stock_mp: 'Sorties de matières premières',
    stock_movements: 'Mouvements de stock',
    stock_production: 'Stock de production',
    stocks_par_agence: 'Stocks par agence',
    suivi_creance_actions: 'Actions de recouvrement',
    suivi_creances: 'Suivi des créances',
    sync_logs: 'Journaux de synchronisation',
    sync_outbox: 'File de synchronisation',
    sync_state: 'État de la synchronisation',
    sync_tombstones: 'Éléments supprimés (synchronisation)',
    tache_articles: 'Articles des tâches',
    tache_utilisateur: 'Tâches des utilisateurs',
    taches_projet: 'Tâches de projet',
    taux_precomptes: 'Taux de précompte',
    taux_tvas: 'Taux de TVA',
    tournees: 'Tournées',
    transporteurs: 'Transporteurs',
    type_elements_comptes: 'Types de comptes',
    types_avoir: 'Types d’avoirs',
    user_permissions: 'Permissions des utilisateurs',
    user_presences: 'Présences des utilisateurs',
    user_roles: 'Rôles des utilisateurs',
    users: 'Utilisateurs',
    utilisateurs: 'Utilisateurs (ancien)',
    vendeurs: 'Vendeurs',
    villes: 'Villes',
};

export function formatBackupTableLabel(table: string): string {
    if (TABLE_LABELS[table]) {
        return TABLE_LABELS[table];
    }

    return table
        .split('_')
        .filter(Boolean)
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
}

/**
 * Construit les groupes affichés à partir des tables réellement disponibles et
 * de leurs volumes. Toute table non répertoriée est placée dans « Autres données ».
 */
export function buildBackupGroups(availableTables: string[], counts: Record<string, number> = {}): BackupGroup[] {
    const remaining = new Set(availableTables);
    const groups: BackupGroup[] = [];

    for (const definition of BACKUP_GROUPS) {
        const items = definition.tables
            .filter((table) => remaining.has(table))
            .map((table) => {
                remaining.delete(table);

                return {
                    name: table,
                    label: formatBackupTableLabel(table),
                    count: counts[table] ?? 0,
                };
            });

        if (items.length > 0) {
            groups.push({ ...definition, items });
        }
    }

    if (remaining.size > 0) {
        groups.push({
            key: 'autres',
            label: 'Autres données',
            description: 'Données complémentaires de l’application.',
            icon: Archive,
            items: [...remaining]
                .sort((a, b) => a.localeCompare(b, 'fr'))
                .map((table) => ({
                    name: table,
                    label: formatBackupTableLabel(table),
                    count: counts[table] ?? 0,
                })),
        });
    }

    return groups;
}
