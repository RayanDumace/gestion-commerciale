import axiosInstance from '@/lib/axios';
import { computed, reactive, ref } from 'vue';

type Notification = { visible: boolean; message: string; type: 'success' | 'error' };

type Selection = {
    agence_id: string | number | null;
    caisse_id: string | number | null;
    caissier_id: string | number | null;
};

type Contexte = {
    agences: any[];
    caisses: any[];
    caissiers: any[];
    selection: Selection;
    cloture: {
        ouverte: boolean;
        fermee: boolean;
        cloturee: boolean;
        statut: 'ouverte' | 'fermee' | 'validee' | string;
        date: string | null;
        date_iso: string | null;
        date_formatee: string | null;
        ouverte_le: string | null;
        fermee_le: string | null;
        derniere_cloture: string | null;
        detail: any;
    };
    stats_jour: Record<string, any>;
    capacites: { superviser: boolean; voir_stats_globales: boolean; est_caissier: boolean };
    nombre_en_attente: number;
    aucune_caisse_attribuee: boolean;
    message_acces: string | null;
    genere_le: string | null;
};

type Pagination = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

type ReponseMouvements = Pagination & { data: any[] };

type SectionCloture = {
    cle: string;
    titre: string;
    groupe: string;
    description: string;
};

type ReponseSectionCloture = Partial<Pagination> & {
    section: string;
    titre: string;
    groupe: string;
    description: string;
    data: any[] | Record<string, any>;
    pagination?: Pagination | null;
    totaux?: any[];
};

type ResumeCloture = {
    date: string;
    date_formatee: string;
    date_serveur: string;
    date_automatique: boolean;
    caisse_id: string | number | null;
    caisse_nom: string;
    fenetre: Record<string, any>;
    indicateurs: Record<string, number>;
    sections: SectionCloture[];
    actions: Record<string, string>;
};

const STOCKAGE_SELECTION = 'caisse.workspace.selection';
const PAR_PAGE = 10;

const contexte = reactive<Contexte>({
    agences: [],
    caisses: [],
    caissiers: [],
    selection: { agence_id: null, caisse_id: null, caissier_id: null },
    cloture: {
        ouverte: true,
        fermee: false,
        cloturee: false,
        statut: 'ouverte',
        date: null,
        date_iso: null,
        date_formatee: null,
        ouverte_le: null,
        fermee_le: null,
        derniere_cloture: null,
        detail: null,
    },
    stats_jour: {},
    capacites: { superviser: false, voir_stats_globales: false, est_caissier: false },
    nombre_en_attente: 0,
    aucune_caisse_attribuee: false,
    message_acces: null,
    genere_le: null,
});

const mouvements = ref<any[]>([]);
const fileValidation = ref<any[]>([]);
const statistiques = reactive<Record<string, any>>({});
const historique = ref<any[]>([]);
const filtresMouvements = ref<Record<string, any>>({});
const paginationMouvements = reactive<Pagination>({ current_page: 1, last_page: 1, per_page: PAR_PAGE, total: 0, from: null, to: null });
const paginationValidation = reactive<Pagination>({ current_page: 1, last_page: 1, per_page: PAR_PAGE, total: 0, from: null, to: null });
const chargement = reactive({ contexte: false, mouvements: false, validation: false, historique: false, cloture: false });
const notification = ref<Notification>({ visible: false, message: '', type: 'success' });

const clotureDate = ref<string>(new Date().toISOString().slice(0, 10));
const clotureResume = reactive<ResumeCloture>({
    date: clotureDate.value,
    date_formatee: '',
    date_serveur: clotureDate.value,
    date_automatique: true,
    caisse_id: null,
    caisse_nom: '',
    fenetre: {},
    indicateurs: {},
    sections: [],
    actions: {},
});
const clotureSections = reactive<Record<string, any[] | Record<string, any>>>({});
const cloturePagination = reactive<Record<string, Pagination>>({});
const clotureTotaux = reactive<Record<string, any[]>>({});
const chargementClotureSections = reactive<Record<string, boolean>>({});
const ongletActif = ref('synthese');

let timerNotification: ReturnType<typeof setTimeout> | null = null;
let initialise = false;

const requetesEnCours = new Map<string, Promise<unknown>>();

function nettoyerParametres(parametres: Record<string, any>): Record<string, any> {
    const propres: Record<string, any> = {};
    Object.entries(parametres).forEach(([cle, valeur]) => {
        if (valeur !== '' && valeur !== null && valeur !== undefined) {
            propres[cle] = valeur;
        }
    });
    return propres;
}

async function getJson<T>(url: string, parametres: Record<string, any> = {}): Promise<T> {
    const propres = nettoyerParametres(parametres);
    const recherche = new URLSearchParams();
    Object.keys(propres)
        .sort()
        .forEach((cle) => recherche.append(cle, String(propres[cle])));
    const cle = `${url}?${recherche.toString()}`;

    const enCours = requetesEnCours.get(cle) as Promise<T> | undefined;
    if (enCours) {
        return enCours;
    }

    const promesse = axiosInstance
        .get(url, { params: propres })
        .then((reponse) => reponse.data as T)
        .finally(() => {
            requetesEnCours.delete(cle);
        });
    requetesEnCours.set(cle, promesse);

    return promesse;
}

function mettreAJourPagination(cible: Pagination, donnees: ReponseMouvements): void {
    cible.current_page = Number(donnees.current_page) || 1;
    cible.last_page = Math.max(Number(donnees.last_page) || 1, 1);
    cible.per_page = Number(donnees.per_page) || PAR_PAGE;
    cible.total = Number(donnees.total) || 0;
    cible.from = donnees.from ?? null;
    cible.to = donnees.to ?? null;
}

function reinitialiserPagination(cible: Pagination): void {
    cible.current_page = 1;
    cible.last_page = 1;
    cible.per_page = PAR_PAGE;
    cible.total = 0;
    cible.from = null;
    cible.to = null;
}

function lireSelectionStockee(): Partial<Selection> {
    if (typeof localStorage === 'undefined') {
        return {};
    }
    try {
        const brut = localStorage.getItem(STOCKAGE_SELECTION);
        return brut ? JSON.parse(brut) : {};
    } catch {
        return {};
    }
}

function sauvegarderSelection(): void {
    if (typeof localStorage === 'undefined') {
        return;
    }
    try {
        localStorage.setItem(STOCKAGE_SELECTION, JSON.stringify(contexte.selection));
    } catch {
        // Le stockage local peut être indisponible (navigation privée).
    }
}

function notifier(message: string, type: 'success' | 'error' = 'success'): void {
    notification.value = { visible: true, message, type };
    if (timerNotification) {
        clearTimeout(timerNotification);
    }
    timerNotification = setTimeout(() => {
        notification.value.visible = false;
    }, 5000);
}

function fermerNotification(): void {
    notification.value.visible = false;
    if (timerNotification) {
        clearTimeout(timerNotification);
    }
}

async function chargerContexte(): Promise<void> {
    chargement.contexte = true;
    try {
        const donnees = await getJson<Record<string, any>>('/api/caisse/contexte');
        const stockee = initialise ? {} : lireSelectionStockee();

        contexte.agences = Array.isArray(donnees.agences) ? donnees.agences : [];
        contexte.caisses = Array.isArray(donnees.caisses) ? donnees.caisses : [];
        contexte.caissiers = Array.isArray(donnees.caissiers) ? donnees.caissiers : [];
        contexte.cloture = donnees.cloture || contexte.cloture;
        contexte.stats_jour = donnees.stats_jour || {};
        contexte.capacites = donnees.capacites || contexte.capacites;
        contexte.nombre_en_attente = Number(donnees.nombre_en_attente) || 0;
        contexte.aucune_caisse_attribuee = Boolean(donnees.aucune_caisse_attribuee);
        contexte.message_acces = donnees.message_acces ?? null;
        contexte.genere_le = donnees.genere_le || null;

        const agenceId = stockee.agence_id ?? donnees.selection?.agence_id ?? contexte.selection.agence_id;
        const caisseId = stockee.caisse_id ?? donnees.selection?.caisse_id ?? contexte.selection.caisse_id;
        const caissierId = stockee.caissier_id ?? donnees.selection?.caissier_id ?? contexte.selection.caissier_id;

        contexte.selection.agence_id = contexte.agences.some((a: any) => String(a.id) === String(agenceId)) ? agenceId : (contexte.agences[0]?.id ?? null);
        contexte.selection.caissier_id = contexte.caissiers.some((c: any) => String(c.id) === String(caissierId)) ? caissierId : (contexte.caissiers[0]?.id ?? null);

        const caissesAgence = contexte.caisses.filter((c: any) => String(c.agence_id) === String(contexte.selection.agence_id));
        const caissesCandidates = caissesAgence.length > 0 ? caissesAgence : contexte.caisses;
        contexte.selection.caisse_id = caissesCandidates.some((c: any) => String(c.id) === String(caisseId))
            ? caisseId
            : (caissesCandidates[0]?.id ?? null);

        initialise = true;
        sauvegarderSelection();
    } catch (error) {
        console.error('Erreur lors du chargement du contexte caisse:', error);
        notifier('Impossible de charger le contexte de la caisse.', 'error');
    } finally {
        chargement.contexte = false;
    }
}

function definirAgence(agenceId: string | number | null): void {
    contexte.selection.agence_id = agenceId;
    const caissesAgence = contexte.caisses.filter((c: any) => String(c.agence_id) === String(agenceId));
    if (!caissesAgence.some((c: any) => String(c.id) === String(contexte.selection.caisse_id))) {
        contexte.selection.caisse_id = caissesAgence[0]?.id ?? null;
    }
    const caissiersAgence = contexte.caissiers.filter((c: any) => String(c.agence_id) === String(agenceId));
    if (!caissiersAgence.some((c: any) => String(c.id) === String(contexte.selection.caissier_id))) {
        contexte.selection.caissier_id = caissiersAgence[0]?.id ?? null;
    }
    sauvegarderSelection();
}

function definirCaisse(caisseId: string | number | null): void {
    contexte.selection.caisse_id = caisseId;
    const caisse = contexte.caisses.find((c: any) => String(c.id) === String(caisseId));
    if (caisse) {
        contexte.selection.agence_id = caisse.agence_id;
        const caissiersAgence = contexte.caissiers.filter((c: any) => String(c.agence_id) === String(caisse.agence_id));
        if (!caissiersAgence.some((c: any) => String(c.id) === String(contexte.selection.caissier_id))) {
            contexte.selection.caissier_id = caissiersAgence[0]?.id ?? null;
        }
    }
    sauvegarderSelection();
}

function definirCaissier(caissierId: string | number | null): void {
    contexte.selection.caissier_id = caissierId;
    sauvegarderSelection();
}

async function chargerMouvements(filtres: Record<string, any> = {}, page = 1): Promise<void> {
    chargement.mouvements = true;
    try {
        const propres = { ...filtres };
        if (!propres.caisse_id && contexte.selection.caisse_id) {
            propres.caisse_id = contexte.selection.caisse_id;
        }
        const donnees = await getJson<ReponseMouvements>('/api/caisse/mouvements', {
            ...propres,
            per_page: PAR_PAGE,
            page: Math.max(1, Number(page) || 1),
        });
        const pageCible = Math.max(1, Number(page) || 1);
        const dernierePage = Math.max(Number(donnees.last_page) || 1, 1);
        if (pageCible > dernierePage) {
            await chargerMouvements(filtres, dernierePage);
            return;
        }
        mouvements.value = Array.isArray(donnees.data) ? donnees.data : [];
        mettreAJourPagination(paginationMouvements, donnees);
        filtresMouvements.value = { ...filtres };
    } catch (error) {
        console.error('Erreur lors du chargement des mouvements:', error);
        mouvements.value = [];
        reinitialiserPagination(paginationMouvements);
    } finally {
        chargement.mouvements = false;
    }
}

async function chargerStatistiques(filtres: Record<string, any> = {}): Promise<void> {
    try {
        const params: Record<string, any> = { ...filtres };
        if (!params.caisse_id && contexte.selection.caisse_id) {
            params.caisse_id = contexte.selection.caisse_id;
        }
        const donnees = await getJson<Record<string, any>>('/mouvements-caisse/statistiques', params);
        Object.assign(statistiques, donnees || {});
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques:', error);
    }
}

async function chargerFileValidation(page = 1): Promise<void> {
    chargement.validation = true;
    try {
        const params: Record<string, any> = { statut: 'en_attente' };
        if (contexte.selection.caisse_id) {
            params.caisse_id = contexte.selection.caisse_id;
        }
        const donnees = await getJson<ReponseMouvements>('/api/caisse/mouvements', {
            ...params,
            per_page: PAR_PAGE,
            page: Math.max(1, Number(page) || 1),
        });
        const pageCible = Math.max(1, Number(page) || 1);
        const dernierePage = Math.max(Number(donnees.last_page) || 1, 1);
        if (pageCible > dernierePage) {
            await chargerFileValidation(dernierePage);
            return;
        }
        fileValidation.value = Array.isArray(donnees.data) ? donnees.data : [];
        mettreAJourPagination(paginationValidation, donnees);
        contexte.nombre_en_attente = paginationValidation.total;
    } catch (error) {
        console.error('Erreur lors du chargement de la file de validation:', error);
        fileValidation.value = [];
        reinitialiserPagination(paginationValidation);
    } finally {
        chargement.validation = false;
    }
}

async function chargerHistorique(caisseId?: string | number | null): Promise<void> {
    const id = caisseId ?? contexte.selection.caisse_id;
    if (!id) {
        historique.value = [];
        return;
    }
    chargement.historique = true;
    try {
        const donnees = await getJson<Record<string, any>>(`/caisses/${id}/historique`);
        historique.value = Array.isArray(donnees.historique) ? donnees.historique : [];
    } catch (error) {
        console.error('Erreur lors du chargement de l’historique de caisse:', error);
        historique.value = [];
    } finally {
        chargement.historique = false;
    }
}

function parametresCloture(): Record<string, any> {
    const parametres: Record<string, any> = { date: clotureDate.value };
    if (contexte.selection.caisse_id) {
        parametres.caisse_id = contexte.selection.caisse_id;
    }
    return parametres;
}

function reinitialiserSectionsCloture(): void {
    Object.keys(clotureSections).forEach((cle) => delete clotureSections[cle]);
    Object.keys(cloturePagination).forEach((cle) => delete cloturePagination[cle]);
    Object.keys(clotureTotaux).forEach((cle) => delete clotureTotaux[cle]);
}

function extrairePaginationCloture(donnees: Partial<Pagination>, secours: Pagination): Pagination {
    return {
        current_page: Number(donnees.current_page) || secours.current_page,
        last_page: Math.max(Number(donnees.last_page) || secours.last_page, 1),
        per_page: Number(donnees.per_page) || PAR_PAGE,
        total: Number(donnees.total) || 0,
        from: donnees.from ?? null,
        to: donnees.to ?? null,
    };
}

async function chargerClotureResume(date?: string): Promise<void> {
    if (date) {
        clotureDate.value = date;
    }
    chargement.cloture = true;
    try {
        const donnees = await getJson<ResumeCloture>('/api/caisse/cloture', parametresCloture());
        Object.assign(clotureResume, donnees);
        clotureDate.value = donnees.date || clotureDate.value;

        const fenetre = donnees.fenetre || {};
        Object.assign(contexte.cloture, {
            ouverte: Boolean(fenetre.ouverte ?? true),
            fermee: Boolean(fenetre.fermee ?? false),
            cloturee: Boolean(fenetre.cloturee ?? false),
            statut: fenetre.statut ?? 'ouverte',
            date: fenetre.date ?? null,
            date_iso: fenetre.date_iso ?? donnees.date,
            date_formatee: fenetre.date_formatee ?? donnees.date_formatee,
            ouverte_le: fenetre.ouverte_le ?? null,
            fermee_le: fenetre.fermee_le ?? null,
            detail: fenetre.cloture ?? null,
        });
    } catch (error) {
        console.error('Erreur lors du chargement de la clôture:', error);
        notifier('Impossible de charger le bilan de clôture.', 'error');
    } finally {
        chargement.cloture = false;
    }
}

async function chargerSectionCloture(section: string, page = 1): Promise<void> {
    chargementClotureSections[section] = true;
    try {
        const donnees = await getJson<ReponseSectionCloture>(`/api/caisse/cloture/sections/${section}`, {
            ...parametresCloture(),
            page: Math.max(1, Number(page) || 1),
        });
        clotureSections[section] = Array.isArray(donnees.data) ? donnees.data : (donnees.data ?? []);
        if (Array.isArray(donnees.totaux)) {
            clotureTotaux[section] = donnees.totaux;
        } else {
            delete clotureTotaux[section];
        }
        cloturePagination[section] = extrairePaginationCloture(
            donnees.pagination ?? donnees,
            cloturePagination[section] ?? {
                current_page: 1,
                last_page: 1,
                per_page: PAR_PAGE,
                total: 0,
                from: null,
                to: null,
            },
        );
    } catch (error) {
        console.error(`Erreur lors du chargement de la section ${section}:`, error);
        clotureSections[section] = [];
        delete clotureTotaux[section];
        notifier('Impossible de charger cette section de clôture.', 'error');
    } finally {
        chargementClotureSections[section] = false;
    }
}

async function definirDateCloture(date: string): Promise<void> {
    if (!date || date === clotureDate.value) {
        return;
    }
    clotureDate.value = date;
    reinitialiserSectionsCloture();
    await chargerClotureResume();
}

async function actionFenetreCloture(action: 'ouvrir' | 'fermer'): Promise<boolean> {
    chargement.cloture = true;
    try {
        const reponse = await axiosInstance.post(`/cloture-journaliere/${action}`, parametresCloture());
        notifier(reponse.data?.message || (action === 'ouvrir' ? 'Fenêtre ouverte.' : 'Fenêtre fermée.'));
        reinitialiserSectionsCloture();
        await Promise.all([chargerClotureResume(), chargerContexte()]);
        return true;
    } catch (error: any) {
        console.error(`Erreur lors de l'action ${action} de la clôture:`, error);
        notifier(error.response?.data?.message || error.response?.data?.error || 'Action impossible.', 'error');
        return false;
    } finally {
        chargement.cloture = false;
    }
}

async function ouvrirCloture(): Promise<boolean> {
    return actionFenetreCloture('ouvrir');
}

async function fermerCloture(): Promise<boolean> {
    return actionFenetreCloture('fermer');
}

async function validerCloture(donnees: Record<string, any> = {}): Promise<boolean> {
    chargement.cloture = true;
    try {
        const reponse = await axiosInstance.post('/cloture-journaliere/valider', {
            ...parametresCloture(),
            ...donnees,
        });
        notifier(reponse.data?.message || 'Clôture validée avec succès.');
        reinitialiserSectionsCloture();
        await Promise.all([chargerClotureResume(), chargerContexte()]);
        return true;
    } catch (error: any) {
        console.error('Erreur lors de la validation de la clôture:', error);
        notifier(error.response?.data?.message || error.response?.data?.error || 'Impossible de valider la clôture.', 'error');
        return false;
    } finally {
        chargement.cloture = false;
    }
}

async function rafraichirTout(): Promise<void> {
    const taches: Promise<void>[] = [chargerContexte()];

    if (contexte.aucune_caisse_attribuee) {
        await Promise.all(taches);
        return;
    }

    if (ongletActif.value === 'cloture') {
        taches.push(chargerClotureResume());
    }

    if (ongletActif.value === 'validation') {
        taches.push(chargerFileValidation(paginationValidation.current_page));
    } else if (ongletActif.value === 'mouvements' || ongletActif.value === 'synthese') {
        taches.push(chargerMouvements(filtresMouvements.value, paginationMouvements.current_page));
    }

    if (ongletActif.value === 'synthese') {
        taches.push(chargerHistorique());
    }

    await Promise.all(taches);
}

async function rafraichirApresModification(): Promise<void> {
    const taches: Promise<void>[] = [
        chargerContexte(),
        chargerFileValidation(paginationValidation.current_page),
        chargerMouvements(filtresMouvements.value, paginationMouvements.current_page),
    ];
    if (clotureResume.date) {
        taches.push(chargerClotureResume());
    }
    await Promise.all(taches);
}

async function deciderMouvement(
    mouvementId: string | number,
    statut: 'valide' | 'rejete',
    motif?: string,
    recharger = true,
): Promise<boolean> {
    try {
        const Corps: Record<string, any> = { statut };
        if (statut === 'rejete' && motif) {
            Corps.motif = motif;
        }
        const reponse = await axiosInstance.post(`/mouvements-caisse/${mouvementId}/valider`, Corps);
        notifier(reponse.data?.message || (statut === 'valide' ? 'Mouvement validé.' : 'Mouvement rejeté.'));
        if (recharger) {
            await rafraichirApresModification();
        }
        return true;
    } catch (error: any) {
        console.error('Erreur lors de la décision:', error);
        notifier(error.response?.data?.message || 'Impossible de traiter ce mouvement.', 'error');
        return false;
    }
}

async function deciderGroupe(ids: Array<string | number>, statut: 'valide' | 'rejete', motif?: string): Promise<number> {
    const resultats = await Promise.allSettled(ids.map((id) => deciderMouvement(id, statut, motif, false)));
    const reussis = resultats.filter((resultat) => resultat.status === 'fulfilled' && resultat.value).length;
    if (reussis > 0) {
        notifier(`${reussis} mouvement(s) traité(s) avec succès.`);
        await rafraichirApresModification();
    }
    return reussis;
}

async function modifierMouvement(mouvementId: string | number, donnees: Record<string, any>): Promise<boolean> {
    try {
        const reponse = await axiosInstance.put(`/mouvements-caisse/${mouvementId}`, donnees);
        notifier(reponse.data?.message || 'Mouvement modifié.');
        await rafraichirApresModification();
        return true;
    } catch (error: any) {
        console.error('Erreur lors de la modification:', error);
        notifier(error.response?.data?.message || 'Impossible de modifier ce mouvement.', 'error');
        return false;
    }
}

const caisseSelectionnee = computed(() => contexte.caisses.find((c: any) => String(c.id) === String(contexte.selection.caisse_id)) || null);
const soldeActuel = computed(() => Number(caisseSelectionnee.value?.solde_final ?? caisseSelectionnee.value?.solde_actuel ?? 0) || 0);
const caissesAgence = computed(() => contexte.caisses.filter((c: any) => String(c.agence_id) === String(contexte.selection.agence_id)));
const peutSuperviser = computed(() => Boolean(contexte.capacites.superviser || contexte.capacites.voir_stats_globales));

export function useCaisseWorkspace() {
    return {
        contexte,
        mouvements,
        fileValidation,
        statistiques,
        historique,
        filtresMouvements,
        paginationMouvements,
        paginationValidation,
        chargement,
        notification,
        ongletActif,
        clotureDate,
        clotureResume,
        clotureSections,
        cloturePagination,
        clotureTotaux,
        chargementClotureSections,
        reinitialiserSectionsCloture,
        caisseSelectionnee,
        soldeActuel,
        caissesAgence,
        peutSuperviser,
        notifier,
        fermerNotification,
        chargerContexte,
        definirAgence,
        definirCaisse,
        definirCaissier,
        chargerMouvements,
        chargerStatistiques,
        chargerFileValidation,
        chargerHistorique,
        chargerClotureResume,
        chargerSectionCloture,
        definirDateCloture,
        ouvrirCloture,
        fermerCloture,
        validerCloture,
        rafraichirTout,
        deciderMouvement,
        deciderGroupe,
        modifierMouvement,
    };
}
