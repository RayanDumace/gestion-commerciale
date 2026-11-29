/**
 * Types TypeScript pour les composants modaux
 */

export interface Article {
    id?: number;
    code: string;
    nom: string;
    type?: string;
    description?: string;
    unite?: string;
    prix_achat?: number;
    prix_grossiste?: number;
    prix_detailant?: number;
    remise?: number;
    actif?: boolean;
    stock_actuel?: number;
    stock_min?: number;
    stock_max?: number;
    seuil_alerte?: number;
    conditions_stockage?: string;
    compte?: string;
    compte_comptable?: string;
    tags?: string;
    notes_internes?: string;
    categorie_id?: number;
    categorie_mp_id?: number;
    responsable_id?: number;
    agence_id?: number;
    created_at?: string;
    updated_at?: string;
    created_by?: number;
    updated_by?: number;
    created_by_name?: string;
    updated_by_name?: string;
    categorie?: {
        id: number;
        libelle: string;
    };
    categorieMP?: {
        id: number;
        libelle: string;
    };
    responsable?: {
        id: number;
        name: string;
    };
    agence?: {
        id: number;
        libelle: string;
    };
    createdBy?: {
        id: number;
        name: string;
    };
    updatedBy?: {
        id: number;
        name: string;
    };
}

export interface EntreeStock {
    id?: number;
    numero?: string;
    date_entree?: string;
    date?: string;
    motif?: string;
    entrepot_id?: number;
    statut?: 'en_attente' | 'validee' | 'rejetee';
    created_at?: string;
    updated_at?: string;
    date_validation?: string;
    entrepot?: {
        id: number;
        libelle: string;
    };
    valideur?: {
        id: number;
        name: string;
    };
    createur_utilisateur?: {
        id: number;
        name: string;
    };
    createurUtilisateur?: {
        id: number;
        name: string;
    };
    modificateur_utilisateur?: {
        id: number;
        name: string;
    };
    modificateurUtilisateur?: {
        id: number;
        name: string;
    };
    lignes?: EntreeStockLigne[];
}

export interface EntreeStockLigne {
    id?: number;
    article_id?: number;
    quantite?: number;
    prix_achat?: number;
    unite?: string;
    type_saisie?: 'piece' | 'pack';
    type_saisie_effectif?: 'piece' | 'pack';
    multiplicateur?: number;
    multiplicateur_effectif?: number;
    conditionnement?: string;
    quantite_saisie?: number;
    quantite_affichee?: string;
    article?: {
        id: number;
        nom: string;
        conditionnement?: string;
        categorie?: {
            id: number;
            libelle: string;
        };
    };
}

export interface SortieStock {
    id?: number;
    numero?: string;
    date_sortie?: string;
    motif?: string;
    entrepot_id?: number;
    entrepot_destination?: number;
    statut?: 'en_attente' | 'validee' | 'rejetee';
    client?: string;
    numero_commande?: string;
    service_demandeur?: string;
    type_correction?: string;
    facture_montant_ht?: number;
    facture_montant_tva?: number;
    facture_montant_ttc?: number;
    facture_escompte?: number;
    facture_precompte?: number;
    facture_tva?: number;
    escompte?: number;
    precompte?: number;
    // Champs d'audit
    cree_par?: number;
    modifie_par?: number;
    supprime_par?: number;
    supprime_le?: string;
    createur_utilisateur?: {
        id: number;
        name: string;
    };
    modificateur_utilisateur?: {
        id: number;
        name: string;
    };
    suppresseur_utilisateur?: {
        id: number;
        name: string;
    };
    valide_par?: number;
    date_validation?: string;
    valideur?: {
        id: number;
        name: string;
    };
    entrepot?: {
        id: number;
        libelle: string;
    };
    lignes?: SortieStockLigne[];
}

export interface SortieStockLigne {
    id?: number;
    article_id?: number;
    quantite?: number;
    prix_vente_ht?: number;
    remise?: number;
    tva?: number;
    article?: {
        id: number;
        nom: string;
        prix_vente_ht?: number;
        tva?: number;
        categorie?: {
            id: number;
            libelle: string;
        };
    };
}

export interface Agence {
    id: number;
    libelle: string;
}

export interface Entrepot {
    id: number;
    libelle: string;
}
