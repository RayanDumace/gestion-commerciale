export type StatutProjet = 'brouillon' | 'en_cours' | 'termine' | 'annule';
export type StatutTache = 'a_faire' | 'en_cours' | 'en_attente_cloture' | 'terminee' | 'annulee';

export interface ResumeTemps {
    effort_minutes: number;
    periode_debut: string | null;
    periode_fin: string | null;
    periode_minutes: number;
    total_taches?: number;
    taches_terminees?: number;
}

export interface UtilisateurProjet {
    uuid: string;
    name: string;
    role?: string;
}

export interface ArticleTache {
    uuid: string;
    id?: number;
    article_id?: number;
    quantite_prevue: string | number;
    quantite_consommee?: string | number;
    quantite_retournee?: string | number;
    retourner_en_fin: boolean;
    unite?: string | null;
    notes?: string | null;
    article?: { id: number; nom?: string; libelle?: string; unite?: string };
}

export interface TacheProjetData {
    uuid: string;
    code: string;
    libelle: string;
    description?: string | null;
    statut: StatutTache;
    priorite: string;
    etape?: string | null;
    ordre: number;
    date_debut_prevue?: string | null;
    date_fin_prevue?: string | null;
    date_debut_reelle?: string | null;
    date_fin_reelle?: string | null;
    duree_estimee_minutes: number;
    duree_reelle_minutes: number;
    demarrage_auto?: boolean;
    utilisateurs?: UtilisateurProjet[];
    articles?: ArticleTache[];
    rapport?: { code: string; date_cloture: string } | null;
}

export interface EtapeProjetData {
    uuid: string;
    code: string;
    libelle: string;
    description?: string | null;
    ordre: number;
    statut: string;
    date_debut_prevue?: string | null;
    date_fin_prevue?: string | null;
    taches: TacheProjetData[];
}

export interface ProjetData {
    uuid: string;
    code: string;
    libelle: string;
    description?: string | null;
    statut: StatutProjet;
    interruption_auto?: boolean;
    motif_annulation?: string | null;
    archived_at?: string | null;
    agence_id?: number | null;
    agence?: { id?: number; uuid?: string; libelle?: string; nom?: string } | null;
    client_id?: number | null;
    date_debut_prevue?: string | null;
    date_fin_prevue?: string | null;
    date_debut_reelle?: string | null;
    date_fin_reelle?: string | null;
    etapes?: EtapeProjetData[];
    etapes_count?: number;
    taches_count?: number;
    resume?: ResumeTemps;
}

export interface GanttData {
    projet: {
        uuid: string;
        code: string;
        libelle: string;
        statut: string;
        date_debut_prevue?: string | null;
        date_fin_prevue?: string | null;
        resume: ResumeTemps;
    };
    etapes: Array<{
        uuid: string;
        code: string;
        libelle: string;
        statut: string;
        date_debut_prevue?: string | null;
        date_fin_prevue?: string | null;
        resume: ResumeTemps;
        taches: TacheProjetData[];
    }>;
}

export interface BoardData {
    projet: { uuid: string; code: string; libelle: string; statut: string };
    colonnes: Record<string, TacheProjetData[]>;
}
