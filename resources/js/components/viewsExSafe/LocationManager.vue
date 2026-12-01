<script setup lang="ts">
import { usePermissions } from '@/composables/usePermissions';
import axiosInstance from '@/lib/axios';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';

const { hasPermission, loadUserPermissions } = usePermissions();
const can = (...perms: string[]) => perms.some((p) => hasPermission(p));

type Ligne = {
    article_id: number | null;
    nom: string;
    description: string;
    quantite: number;
    unite: string;
    type_unite: 'piece' | 'pack';
    multiplicateur: number;
    type_article_location: 'retournable' | 'consommable';
    base_facturation: string;
    duree_facturee: number;
    prix_unitaire_ht: number;
    remise: number;
    taux_tva: number;
    total_ligne_ht: number;
    total_ligne_ttc: number;
};

const loading = ref(false);
const saving = ref(false);
const locations = ref<any[]>([]);
const pagination = ref<any>({ current_page: 1, last_page: 1, per_page: 10, total: 0 });
const stats = ref<any>({});
const formData = ref<any>({ clients: [], agences: [], commerciaux: [], vendeurs: [], modes_paiement: [], articles: [] });
const showForm = ref(false);
const showDetail = ref(false);
const editingId = ref<number | null>(null);
const selected = ref<any | null>(null);
const filters = reactive({
    search: '',
    statut: '',
    periode_champ: 'location',
    date_debut: '',
    date_fin: '',
    agence_id: '',
    mode_paiement_id: '',
    mode_facturation: '',
    caution: '',
    statut_caution: '',
    prorata: '',
    commercial_id: '',
    vendeur_id: '',
});

const CLE_LOCATIONS_MASQUEES = 'locations:masquees-liste';
function lireLocationsMasquees(): Set<number> {
    try {
        const donnees = JSON.parse(window.sessionStorage.getItem(CLE_LOCATIONS_MASQUEES) || '[]');
        return new Set(Array.isArray(donnees) ? donnees.map(Number).filter(Number.isFinite) : []);
    } catch {
        return new Set();
    }
}
const locationsMasquees = ref(lireLocationsMasquees());
const estMasquee = (loc: any) => locationsMasquees.value.has(Number(loc?.id));

const STATUTS_LOCATION_EN_COURS = ['validee', 'en_cours', 'partiellement_retournee', 'terminee', 'cloturee'];
const estLocationEnCours = (loc: any) =>
    Boolean(loc?.date_validation) || STATUTS_LOCATION_EN_COURS.includes(String(loc?.statut || ''));
const estSupprimable = (loc: any) => Boolean(loc?.id) && !estLocationEnCours(loc);

function persisterLocationsMasquees() {
    try {
        window.sessionStorage.setItem(CLE_LOCATIONS_MASQUEES, JSON.stringify([...locationsMasquees.value]));
    } catch {
        // Le masquage reste valable pour la session même si le stockage est indisponible.
    }
}

const openActionMenu = ref<number | null>(null);
const locationMenu = computed(() => locations.value.find((l: any) => l.id === openActionMenu.value) || null);
const actionMenuPos = reactive({ top: 0, left: 0 });
let searchTimer: any = null;
const clientSearch = ref('');
const showClientSuggestions = ref(false);
const showRetourModal = ref(false);
const showProlongationModal = ref(false);
const editingProlongationId = ref<number | null>(null);
const showAnomalieModal = ref(false);
const selectedRetour = ref<any | null>(null);
const showValidationModal = ref(false);
const validationErrors = ref<string[]>([]);
const showSaveConfirmModal = ref(false);
const toast = reactive<{ show: boolean; message: string; type: 'success' | 'error' | 'warning' }>({ show: false, message: '', type: 'success' });
let toastTimer: any = null;

function showToast(message: string, type: 'success' | 'error' | 'warning' = 'success') {
    toast.message = message;
    toast.type = type;
    toast.show = true;
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.show = false;
    }, 3500);
}

const confirmAction = reactive<any>({
    show: false,
    title: '',
    message: '',
    details: [] as string[],
    confirmLabel: 'Confirmer',
    confirmClass: 'bg-indigo-600 hover:bg-indigo-700',
    processing: false,
    onConfirm: null as null | (() => Promise<void> | void),
});

function openConfirmAction(opts: any) {
    confirmAction.show = true;
    confirmAction.title = opts.title || 'Confirmation';
    confirmAction.message = opts.message || '';
    confirmAction.details = opts.details || [];
    confirmAction.confirmLabel = opts.confirmLabel || 'Confirmer';
    confirmAction.confirmClass = opts.confirmClass || 'bg-indigo-600 hover:bg-indigo-700';
    confirmAction.processing = false;
    confirmAction.onConfirm = opts.onConfirm || null;
}

async function runConfirmAction() {
    if (!confirmAction.onConfirm) return;
    confirmAction.processing = true;
    try {
        await confirmAction.onConfirm();
        confirmAction.show = false;
    } finally {
        confirmAction.processing = false;
    }
}

const annulationModal = reactive({ show: false, motif: '', location: null as any, processing: false });
const restitutionModal = reactive({ show: false, montant_retenu: 0, motif: '', location: null as any, processing: false });
const docModal = reactive({ show: false, type: '', title: '', code: '', id: null as number | null, url: '' });

function openDocModal(type: string, title: string, code: string, id: number | null, url: string) {
    docModal.type = type;
    docModal.title = title;
    docModal.code = code;
    docModal.id = id;
    docModal.url = url;
    docModal.show = true;
}

const terminerModal = reactive<any>({
    show: false,
    location: null,
    motif_fin: '',
    date_fin_effective: new Date().toISOString().slice(0, 16),
    rapport_global: '',
    lignes: [] as any[],
    processing: false,
});

function openTerminerModal(loc: any) {
    terminerModal.location = loc;
    terminerModal.motif_fin = '';
    terminerModal.date_fin_effective = new Date().toISOString().slice(0, 16);
    terminerModal.rapport_global = '';
    terminerModal.processing = false;
    terminerModal.lignes = (loc.lignes || [])
        .filter((l: any) => l.type_article_location === 'retournable')
        .map((l: any) => {
            const deja = Number(l.qte_retournee_ok || 0) + Number(l.qte_endommagee || 0) + Number(l.qte_perdue || 0);
            const restant = Math.max(0, Number(l.quantite || 0) - deja);
            return {
                ligne_location_id: l.id,
                nom: l.nom,
                quantite: Number(l.quantite || 0),
                deja_retourne: deja,
                restant,
                qte_retournee: restant,
                qte_endommagee: 0,
                qte_perdue: 0,
                etat: 'ok',
                decision: 'reintegrer_stock',
                commentaire: '',
            };
        });
    terminerModal.show = true;
}

const terminerTotaux = computed(() => {
    const totaux = { attendu: 0, deja: 0, retourne: 0, endommage: 0, perdu: 0, restant: 0, nonTraite: 0 };
    for (const l of terminerModal.lignes || []) {
        const retourne = Number(l.qte_retournee || 0);
        const endommage = Number(l.qte_endommagee || 0);
        const perdu = Number(l.qte_perdue || 0);
        const restant = Number(l.restant || 0);
        totaux.attendu += Number(l.quantite || 0);
        totaux.deja += Number(l.deja_retourne || 0);
        totaux.retourne += retourne;
        totaux.endommage += endommage;
        totaux.perdu += perdu;
        totaux.restant += restant;
        totaux.nonTraite += Math.max(0, restant - retourne - endommage - perdu);
    }
    return totaux;
});

const terminerPeutCloturer = computed(
    () => Boolean(String(terminerModal.motif_fin || '').trim()) && !terminerModal.processing && terminerModal.lignes.length > 0,
);

function toutRetournerTerminer() {
    for (const l of terminerModal.lignes || []) {
        l.qte_retournee = Number(l.restant || 0);
        l.qte_endommagee = 0;
        l.qte_perdue = 0;
        l.etat = 'ok';
    }
    showToast('Toutes les quantités restantes ont été marquées comme retournées.', 'success');
}

function terminerRapportDetails(): string[] {
    return terminerModal.lignes.map((l: any) => {
        const ret = Number(l.qte_retournee || 0);
        const end = Number(l.qte_endommagee || 0);
        const per = Number(l.qte_perdue || 0);
        const nonRet = Math.max(0, Number(l.restant || 0) - ret - end - per);
        const parts = [`${l.nom} : ${ret} retourné(s)`];
        if (end > 0) parts.push(`${end} endommagé(s)`);
        if (per > 0) parts.push(`${per} perdu(s)`);
        if (nonRet > 0) parts.push(`${nonRet} non retourné(s)`);
        return parts.join(', ') + (l.commentaire ? ` — ${l.commentaire}` : '');
    });
}

function submitTerminer() {
    if (!terminerModal.location) return;
    if (!terminerModal.motif_fin.trim()) {
        showToast('Le motif de fin est obligatoire.', 'error');
        return;
    }
    const loc = terminerModal.location;
    openConfirmAction({
        title: 'Clôturer la location',
        message: `Confirmer la fin manuelle de ${loc.code_location} ?`,
        details: [
            `Motif : ${terminerModal.motif_fin}`,
            ...terminerRapportDetails(),
            'Le stock des articles retournés sera réintégré.',
            'La location passera au statut « Clôturée ».',
        ],
        confirmLabel: 'Clôturer la location',
        confirmClass: 'bg-emerald-600 hover:bg-emerald-700',
        onConfirm: async () => {
            terminerModal.processing = true;
            try {
                await axiosInstance.post(`/api/locations/${loc.id}/terminer`, {
                    motif_fin: terminerModal.motif_fin,
                    date_fin_effective: terminerModal.date_fin_effective || null,
                    rapport_global: terminerModal.rapport_global,
                    lignes: terminerModal.lignes.map((l: any) => ({
                        ligne_location_id: l.ligne_location_id,
                        qte_retournee: Number(l.qte_retournee || 0),
                        qte_endommagee: Number(l.qte_endommagee || 0),
                        qte_perdue: Number(l.qte_perdue || 0),
                        etat: l.etat,
                        decision: l.decision,
                        commentaire: l.commentaire,
                    })),
                });
                terminerModal.show = false;
                await Promise.all([loadLocations(), loadStats()]);
                await openDetail(loc);
                showToast('Location clôturée avec succès.', 'success');
                const fresh = selected.value;
                if (fresh?.caution_active && fresh?.statut_caution === 'encaissee') {
                    restitutionModal.location = fresh;
                    restitutionModal.montant_retenu = 0;
                    restitutionModal.motif = '';
                    restitutionModal.processing = false;
                    restitutionModal.show = true;
                    showToast('Caution encaissée : proposez sa restitution.', 'warning');
                }
            } catch (e: any) {
                showToast(e?.response?.data?.message || 'Erreur lors de la clôture.', 'error');
            } finally {
                terminerModal.processing = false;
            }
        },
    });
}

const emptyLigne = (): Ligne & { _articleSearch: string; _showArticleList: boolean } => ({
    article_id: null,
    nom: '',
    description: '',
    quantite: 1,
    unite: '',
    type_unite: 'piece',
    multiplicateur: 1,
    article_uuid: null,
    type_article_location: 'retournable',
    base_facturation: 'article',
    duree_facturee: 1,
    prix_unitaire_ht: 0,
    remise: 0,
    taux_tva: 0,
    total_ligne_ht: 0,
    total_ligne_ttc: 0,
    _articleSearch: '',
    _showArticleList: false,
});

const form = reactive<any>({
    client_type: 'client',
    client_id: null,
    client_detail: '',
    agence_id: '',
    commercial_id: '',
    vendeur_id: '',
    mode_paiement_id: '',
    date_location: new Date().toISOString().slice(0, 10),
    date_debut: '',
    date_fin_prevue: '',
    date_echeance: '',
    duree_valeur: 1,
    duree_unite: 'jour',
    lieu_nom: '',
    adresse_location: '',
    ville_libre: '',
    contact_sur_place: '',
    telephone_sur_place: '',
    instructions_lieu: '',
    mode_facturation: 'par_article',
    prorata_actif: false,
    prorata_base: 'jour',
    tarif_global_ht: 0,
    tarif_journalier_ht: 0,
    distance_km: 0,
    tarif_distance_ht: 0,
    remise: 0,
    escompte: 0,
    tva: 0,
    precompte: 0,
    acompte: 0,
    caution_active: false,
    montant_caution: 0,
    type_caution: '',
    statut_caution: 'a_encaisser',
    commentaire: '',
    conditions_paiement: '',
    statut: 'en_attente',
    lignes: [emptyLigne()],
});

const retourForm = reactive<any>({
    date_retour: new Date().toISOString().slice(0, 16),
    type_retour: 'partiel',
    rapport_reception: '',
    empechement_type: '',
    empechement_details: '',
    jours_prolongation_empechement: 0,
    has_anomalie: false,
    anomalie_details: '',
    commentaire: '',
    lignes: [],
});

const prolongationForm = reactive<any>({
    type: 'prorogation',
    date_fin_apres: '',
    date_echeance: '',
    jours_prolongation: 1,
    motif: '',
    empechement: '',
    impact_financier: false,
    mode_facturation: 'journee',
    montant_ht: 0,
    montant_tva: 0,
    montant_ttc: 0,
    commentaire: '',
    lignes: [] as any[],
    _autoMontant: true,
});

function emptyProlongationLigne() {
    return {
        article_id: null,
        nom: '',
        description: '',
        quantite: 1,
        unite: '',
        type_unite: 'piece',
        multiplicateur: 1,
        article_uuid: null,
        type_article_location: 'retournable',
        base_facturation: 'article',
        duree_facturee: 1,
        prix_unitaire_ht: 0,
        remise: 0,
        taux_tva: 0,
        total_ligne_ht: 0,
        total_ligne_ttc: 0,
        _articleSearch: '',
        _showArticleList: false,
    };
}
function addProlongationLigne() {
    prolongationForm.lignes.push(emptyProlongationLigne());
}
function removeProlongationLigne(i: number) {
    const removed = prolongationForm.lignes[i];
    prolongationForm.lignes.splice(i, 1);
    if (removed && articleDropdown.line === removed) articleDropdown.line = null;
}

const prolongationLignesTotals = computed(() => {
    let ht = 0;
    let tva = 0;
    for (const l of prolongationForm.lignes) {
        const lineHt = Number(l.quantite || 0) * Number(l.prix_unitaire_ht || 0) * Math.max(1, Number(l.duree_facturee || 1));
        const net = lineHt - lineHt * (Number(l.remise || 0) / 100);
        ht += net;
        tva += net * (Number(l.taux_tva || 0) / 100);
    }
    return { ht, tva, ttc: ht + tva };
});

function toDatetimeLocalInput(d: any) {
    if (!d) return '';
    const dt = new Date(d);
    if (Number.isNaN(dt.getTime())) return '';
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${dt.getFullYear()}-${pad(dt.getMonth() + 1)}-${pad(dt.getDate())}T${pad(dt.getHours())}:${pad(dt.getMinutes())}`;
}

function formatDateHeure(value: any) {
    if (!value) return '—';
    const dt = new Date(value);
    return Number.isNaN(dt.getTime()) ? '—' : dt.toLocaleString('fr-FR');
}

function appliedFinancialProlongations() {
    return (selected.value?.prolongations || [])
        .filter((x: any) => x?.statut === 'validee' && x?.impact_financier)
        .slice()
        .sort((a: any, b: any) => {
            const da = new Date(a?.created_at || 0).getTime();
            const db = new Date(b?.created_at || 0).getTime();
            return da - db || Number(a?.id || 0) - Number(b?.id || 0);
        });
}

function prolongationAncien(p: any) {
    const total = Number(selected.value?.montant_ttc || 0);
    const applied = appliedFinancialProlongations();
    const totalImpacts = applied.reduce((s, x) => s + Number(x?.montant_ttc || 0), 0);
    const montantBaseLocation = total - totalImpacts; // montant de base de la location, sans prolongations

    if (p?.statut === 'validee' && p?.impact_financier) {
        const idx = applied.findIndex((x: any) => x?.id === p?.id);
        const avant = idx >= 0 ? applied.slice(0, idx).reduce((s, x) => s + Number(x?.montant_ttc || 0), 0) : 0;
        return montantBaseLocation + avant;
    }
    // Prolongation en attente : la base actuelle est le total actuel
    return total;
}

function prolongationNouveau(p: any) {
    return prolongationAncien(p) + Number(p?.montant_ttc || 0);
}
let syncingProlongationDates = false;
function baseProlongationDate() {
    return selected.value?.date_fin_prevue || selected.value?.date_validation || selected.value?.date_debut || selected.value?.date_location || null;
}
function syncDateFromDays() {
    if (syncingProlongationDates) return;
    const base = baseProlongationDate();
    if (!base) return;
    const jours = Math.max(0, Number(prolongationForm.jours_prolongation || 0));
    const dt = new Date(base);
    if (Number.isNaN(dt.getTime())) return;
    dt.setTime(dt.getTime() + Math.round(jours * 24 * 60 * 60 * 1000));
    syncingProlongationDates = true;
    prolongationForm.date_fin_apres = toDatetimeLocalInput(dt);
    syncingProlongationDates = false;
}
function syncDaysFromDate() {
    if (syncingProlongationDates) return;
    const base = baseProlongationDate();
    const fin = prolongationForm.date_fin_apres;
    if (!base || !fin) {
        return;
    }
    const d1 = new Date(base);
    const d2 = new Date(fin);
    if (Number.isNaN(d1.getTime()) || Number.isNaN(d2.getTime())) return;
    const diff = (d2.getTime() - d1.getTime()) / (1000 * 60 * 60 * 24);
    syncingProlongationDates = true;
    prolongationForm.jours_prolongation = Math.max(0, Math.round(diff * 100) / 100);
    syncingProlongationDates = false;
}

const dureeJoursCalculee = computed(() => {
    if (!form.date_debut || !form.date_fin_prevue) return 1;
    const debut = new Date(form.date_debut);
    const fin = new Date(form.date_fin_prevue);
    if (Number.isNaN(debut.getTime()) || Number.isNaN(fin.getTime()) || fin <= debut) return 1;
    return Math.max(1, Math.ceil((fin.getTime() - debut.getTime()) / 86_400_000));
});

const montantJournalierEstime = computed(() => Number(form.tarif_journalier_ht || 0) * dureeJoursCalculee.value);

let syncingDureeDates = false;
watch(
    dureeJoursCalculee,
    (jours) => {
        if (syncingDureeDates) return;
        syncingDureeDates = true;
        form.duree_valeur = jours;
        form.duree_unite = 'jour';
        for (const l of form.lignes) {
            l.duree_facturee = jours;
        }
        syncingDureeDates = false;
    },
    { immediate: true },
);

const prorogationSuggestion = computed(() => {
    const loc = selected.value;
    if (!loc) return 0;
    const jours = Math.max(0, Number(prolongationForm.jours_prolongation || 0));
    if (loc.mode_facturation === 'journee') return Number(loc.tarif_journalier_ht || 0) * jours;
    if (loc.mode_facturation === 'globale') return Number(loc.tarif_global_ht || 0) * (jours / Math.max(1, Number(loc.duree_valeur || 1)));
    let sum = 0;
    for (const l of loc.lignes || []) {
        sum += Number(l.quantite || 0) * Number(l.prix_unitaire_ht || 0);
    }
    return sum * jours;
});

const prolongationMontantActuel = computed(() => Number(selected.value?.montant_ttc || 0));
const prolongationMontantAjoute = computed(() => Math.max(0, Number(prolongationForm.montant_ttc || 0)));
const prolongationMontantFinal = computed(() => prolongationMontantActuel.value + prolongationMontantAjoute.value);

function applyProrogationSuggestion() {
    const montant = Math.round(prorogationSuggestion.value);
    prolongationForm.montant_ht = montant;
    prolongationForm.montant_tva = 0;
    prolongationForm.montant_ttc = montant;
}

watch(
    () => prolongationForm.jours_prolongation,
    () => {
        syncDateFromDays();
        if (prolongationForm.impact_financier && prolongationForm._autoMontant) {
            applyProrogationSuggestion();
        }
    },
);
watch(
    () => prolongationForm.date_fin_apres,
    () => {
        syncDaysFromDate();
        if (prolongationForm.impact_financier && prolongationForm._autoMontant) {
            applyProrogationSuggestion();
        }
    },
);
watch(
    () => [prolongationForm.type, prolongationForm.impact_financier],
    () => {
        if (prolongationForm.impact_financier && prolongationForm._autoMontant) {
            applyProrogationSuggestion();
        }
    },
);
watch(
    () => prolongationForm.lignes,
    () => {
        for (const l of prolongationForm.lignes) {
            const lineHt = Number(l.quantite || 0) * Number(l.prix_unitaire_ht || 0) * Math.max(1, Number(l.duree_facturee || 1));
            const net = lineHt - lineHt * (Number(l.remise || 0) / 100);
            l.total_ligne_ht = net;
            l.total_ligne_ttc = net + net * (Number(l.taux_tva || 0) / 100);
        }
        if (prolongationForm.type === 'avenant' && prolongationForm.impact_financier) {
            const t = prolongationLignesTotals.value;
            prolongationForm.montant_ht = Math.round(t.ttc);
            prolongationForm.montant_tva = 0;
            prolongationForm.montant_ttc = Math.round(t.ttc);
        }
    },
    { deep: true },
);

const anomalieForm = reactive<any>({ montant_ht: 0, montant_tva: 0, montant_ttc: 0, description: '' });

const filteredClients = computed(() => {
    const q = clientSearch.value.toLowerCase().trim();
    if (!q) return formData.value.clients.slice(0, 20);
    return formData.value.clients
        .filter((c: any) => (c.nom || '').toLowerCase().includes(q) || (c.telephone || '').toLowerCase().includes(q))
        .slice(0, 20);
});

const totals = computed(() => {
    let ht = 0;
    let tva = 0;
    for (const l of form.lignes) {
        const lineHt = Number(l.quantite || 0) * Number(l.prix_unitaire_ht || 0) * Math.max(1, Number(l.duree_facturee || 1));
        const remise = lineHt * (Number(l.remise || 0) / 100);
        const net = lineHt - remise;
        ht += net;
        tva += net * (Number(l.taux_tva || 0) / 100);
    }
    if (form.mode_facturation === 'globale') {
        ht = Number(form.tarif_global_ht || 0);
        tva = ht * (Number(form.tva || 0) / 100);
    }
    if (form.mode_facturation === 'journee') {
        ht = montantJournalierEstime.value;
        tva = ht * (Number(form.tva || 0) / 100);
    }
    if (form.mode_facturation === 'distance') {
        ht = Number(form.tarif_distance_ht || 0) * Number(form.distance_km || 0);
        tva = ht * (Number(form.tva || 0) / 100);
    }
    const remiseGlobale = ht * (Number(form.remise || 0) / 100);
    const htApres = ht - remiseGlobale;
    const escompte = htApres * (Number(form.escompte || 0) / 100);
    const htFinal = htApres - escompte;
    const tvaFinal = form.mode_facturation === 'par_article' ? tva * (ht ? htFinal / ht : 1) : htFinal * (Number(form.tva || 0) / 100);
    const precompte = htFinal * (Number(form.precompte || 0) / 100);
    const ttc = htFinal + tvaFinal - precompte;
    return { ht: htFinal, tva: tvaFinal, precompte, ttc };
});

function fmt(n: any) {
    return new Intl.NumberFormat('fr-FR').format(Number(n || 0));
}

function statusLabel(statut: string) {
    const map: Record<string, string> = {
        brouillon: 'Brouillon',
        en_attente: 'En attente',
        validee: 'Validée',
        en_cours: 'En cours',
        partiellement_retournee: 'Partiellement retournée',
        terminee: 'Terminée',
        cloturee: 'Clôturée',
        annulee: 'Annulée',
    };
    return map[statut] || statut;
}

const paginationPages = computed(() => {
    const current = pagination.value.current_page || 1;
    const last = pagination.value.last_page || 1;
    const pages: number[] = [];
    const start = Math.max(1, current - 2);
    const end = Math.min(last, current + 2);
    for (let i = start; i <= end; i++) pages.push(i);
    return pages;
});
function badge(statut: string) {
    const map: any = {
        brouillon: 'bg-slate-100 text-slate-700',
        en_attente: 'bg-amber-100 text-amber-700',
        validee: 'bg-blue-100 text-blue-700',
        en_cours: 'bg-indigo-100 text-indigo-700',
        partiellement_retournee: 'bg-orange-100 text-orange-700',
        terminee: 'bg-emerald-100 text-emerald-700',
        cloturee: 'bg-green-100 text-green-700',
        annulee: 'bg-rose-100 text-rose-700',
    };
    return map[statut] || 'bg-slate-100 text-slate-700';
}

async function loadFormData(agenceId?: any) {
    const params: any = {};
    const id = agenceId ?? form.agence_id;
    if (id) params.agence_id = id;
    const { data } = await axiosInstance.get('/api/locations/form-data', { params });
    if (agenceId !== undefined || id) {
        formData.value = { ...formData.value, ...data, articles: data.articles };
    } else {
        formData.value = data;
    }
}

watch(
    () => form.agence_id,
    async (newId, oldId) => {
        if (newId === oldId) return;
        await loadFormData(newId);
    },
);
async function loadStats() {
    const { data } = await axiosInstance.get('/api/locations/stats');
    stats.value = data;
}
let derniereRequeteLocations = 0;

async function loadLocations(page = 1) {
    const identifiantRequete = ++derniereRequeteLocations;
    loading.value = true;
    try {
        const { data } = await axiosInstance.get('/api/locations', {
            params: {
                search: filters.search || undefined,
                statut: filters.statut || undefined,
                periode_champ: filters.periode_champ,
                date_debut: filters.date_debut || undefined,
                date_fin: filters.date_fin || undefined,
                agence_id: filters.agence_id || undefined,
                mode_paiement_id: filters.mode_paiement_id || undefined,
                mode_facturation: filters.mode_facturation || undefined,
                caution: filters.caution || undefined,
                statut_caution: filters.statut_caution || undefined,
                prorata: filters.prorata || undefined,
                commercial_id: filters.commercial_id || undefined,
                vendeur_id: filters.vendeur_id || undefined,
                page,
                per_page: 10,
            },
        });

        if (identifiantRequete !== derniereRequeteLocations) {
            return;
        }

        const resultats = data.data || data;
        locations.value = aDesFiltresActifs.value ? resultats : resultats.filter((loc: any) => !estMasquee(loc));
        pagination.value = {
            current_page: data.current_page || 1,
            last_page: data.last_page || 1,
            per_page: data.per_page || 10,
            total: data.total || (data.data?.length ?? 0),
        };
    } finally {
        if (identifiantRequete === derniereRequeteLocations) {
            loading.value = false;
        }
    }
}

function debouncedLoadLocations() {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => loadLocations(1), 350);
}

const aDesFiltresActifs = computed(() =>
    Object.entries(filters).some(([cle, valeur]) => cle !== 'periode_champ' && String(valeur ?? '').trim() !== ''),
);

function reinitialiserFiltres() {
    Object.assign(filters, {
        search: '',
        statut: '',
        periode_champ: 'location',
        date_debut: '',
        date_fin: '',
        agence_id: '',
        mode_paiement_id: '',
        mode_facturation: '',
        caution: '',
        statut_caution: '',
        prorata: '',
        commercial_id: '',
        vendeur_id: '',
    });
    if (searchTimer) clearTimeout(searchTimer);
    loadLocations(1);
}

function toggleActionMenu(id: number, event: MouseEvent) {
    if (openActionMenu.value === id) {
        openActionMenu.value = null;
        return;
    }
    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();
    actionMenuPos.top = rect.bottom + 6;
    actionMenuPos.left = Math.max(8, rect.right - 224);
    openActionMenu.value = id;
}

function closeActionMenu() {
    openActionMenu.value = null;
}

function clonerLocation(loc: any) {
    openEdit(loc);
    editingId.value = null;
    for (const cle of [
        'id',
        'uuid',
        'code_location',
        'date_validation',
        'date_annulation',
        'date_cloture',
        'date_location',
        'facture_id',
        'proforma_id',
        'bon_commande_id',
        'bordereau_livraison_id',
        'created_at',
        'updated_at',
    ]) {
        delete form[cle];
    }
    form.date_location = new Date().toISOString().slice(0, 10);
    form.statut = 'en_attente';
    form.lignes = (form.lignes || []).map((ligne: any) => {
        const copie = { ...ligne };
        delete copie.id;
        delete copie.uuid;
        delete copie.location_id;
        return copie;
    });
    form.commentaire = `Clone de ${loc.code_location}${form.commentaire ? ` — ${form.commentaire}` : ''}`;
    showToast(`Location ${loc.code_location} clonée : enregistrez-la pour créer une nouvelle location.`, 'success');
}

async function supprimerLocation(loc: any) {
    if (!loc?.id) return;
    if (!estSupprimable(loc)) {
        showToast('Une location déjà validée ou en cours ne peut pas être supprimée.', 'error');
        return;
    }
    try {
        await axiosInstance.delete(`/api/locations/${loc.id}`);
        locations.value = locations.value.filter((item: any) => Number(item.id) !== Number(loc.id));
        if (selected.value && Number(selected.value.id) === Number(loc.id)) {
            showDetail.value = false;
            selected.value = null;
        }
        await loadStats();
        showToast(`Location ${loc.code_location} supprimée.`, 'success');
    } catch (e: any) {
        const message =
            e?.response?.data?.errors?.statut?.[0] ||
            e?.response?.data?.message ||
            'Impossible de supprimer cette location.';
        showToast(message, 'error');
    }
}

function demanderSuppression(loc: any) {
    if (!estSupprimable(loc)) {
        showToast('Une location déjà validée ou en cours ne peut pas être supprimée.', 'error');
        return;
    }
    openConfirmAction({
        title: 'Supprimer la location',
        message: `Supprimer définitivement la location ${loc.code_location} ?`,
        details: [
            'Cette action est irréversible.',
            'Les lignes, retours et prolongations liés seront également supprimés.',
            'Les locations validées ou en cours ne peuvent pas être supprimées.',
        ],
        confirmLabel: 'Supprimer définitivement',
        confirmClass: 'bg-rose-600 hover:bg-rose-700',
        onConfirm: () => supprimerLocation(loc),
    });
}

function reafficherLocation(loc: any) {
    if (!loc?.id) return;
    const ids = new Set(locationsMasquees.value);
    ids.delete(Number(loc.id));
    locationsMasquees.value = ids;
    persisterLocationsMasquees();
    showToast(`${loc.code_location} réaffichée dans la liste.`, 'success');
}

function handleMenuAction(action: 'voir' | 'modifier' | 'valider' | 'annuler' | 'cloner' | 'supprimer' | 'reafficher') {
    const loc = locations.value.find((l: any) => l.id === openActionMenu.value);
    closeActionMenu();
    if (!loc) return;
    if (action === 'voir') openDetail(loc);
    if (action === 'modifier') openEdit(loc);
    if (action === 'valider') validerLocation(loc);
    if (action === 'annuler') annulerLocation(loc);
    if (action === 'cloner') clonerLocation(loc);
    if (action === 'supprimer') demanderSuppression(loc);
    if (action === 'reafficher') reafficherLocation(loc);
}

function onDocumentClick() {
    openActionMenu.value = null;
}

function resetForm() {
    Object.assign(form, {
        client_type: 'client',
        client_id: null,
        client_detail: '',
        agence_id: '',
        commercial_id: '',
        vendeur_id: '',
        mode_paiement_id: '',
        date_location: new Date().toISOString().slice(0, 10),
        date_debut: '',
        date_fin_prevue: '',
        date_echeance: '',
        duree_valeur: 1,
        duree_unite: 'jour',
        lieu_nom: '',
        adresse_location: '',
        ville_libre: '',
        contact_sur_place: '',
        telephone_sur_place: '',
        instructions_lieu: '',
        mode_facturation: 'par_article',
        prorata_actif: false,
        prorata_base: 'jour',
        tarif_global_ht: 0,
        tarif_journalier_ht: 0,
        distance_km: 0,
        tarif_distance_ht: 0,
        remise: 0,
        escompte: 0,
        tva: 0,
        precompte: 0,
        acompte: 0,
        caution_active: false,
        montant_caution: 0,
        type_caution: '',
        statut_caution: 'a_encaisser',
        commentaire: '',
        conditions_paiement: '',
        statut: 'en_attente',
        lignes: [emptyLigne()],
    });
    clientSearch.value = '';
    editingId.value = null;
}

function openCreate() {
    resetForm();
    showForm.value = true;
    showDetail.value = false;
}
function openEdit(loc: any) {
    editingId.value = loc.id;
    const lignes = (loc.lignes?.length ? loc.lignes : [emptyLigne()]).map((l: any) => ({
        ...l,
        _articleSearch: l.article?.nom || l.nom || '',
        _showArticleList: false,
    }));
    Object.assign(form, JSON.parse(JSON.stringify({ ...loc, lignes })));
    const villeRelation = loc.ville;
    form.ville_libre = loc.ville_libre || (typeof villeRelation === 'string' ? villeRelation : villeRelation?.nom) || '';
    delete form.ville;
    form.client_type = loc.client_id ? 'client' : 'comptoir';
    clientSearch.value = loc.client?.nom || '';
    showForm.value = true;
    showDetail.value = false;
}

async function openDetail(loc: any) {
    const { data } = await axiosInstance.get(`/api/locations/${loc.id}`);
    selected.value = data;
    showDetail.value = true;
    showForm.value = false;
}

function selectClient(c: any) {
    form.client_id = c.id;
    clientSearch.value = c.nom;
    showClientSuggestions.value = false;
}
function clearClient() {
    form.client_id = null;
    clientSearch.value = '';
}
function addLigne() {
    const ligne = emptyLigne();
    ligne.duree_facturee = dureeJoursCalculee.value;
    form.lignes.push(ligne);
}
function removeLigne(i: number) {
    if (form.lignes.length > 1) form.lignes.splice(i, 1);
}
const articleDropdown = reactive<{ line: any; top: number; left: number; width: number }>({ line: null, top: 0, left: 0, width: 0 });

function filteredArticlesForLine(l: any) {
    const q = (l._articleSearch || '').toLowerCase().trim();
    const list = formData.value.articles || [];
    if (!q) return list.slice(0, 30);
    return list.filter((a: any) => (a.nom || '').toLowerCase().includes(q) || (a.code || '').toLowerCase().includes(q)).slice(0, 30);
}

function updateArticleDropdownPosition(event: Event) {
    const el = event.target as HTMLElement;
    const rect = el.getBoundingClientRect();
    const largeur = Math.max(200, Math.min(Math.max(rect.width, 340), window.innerWidth - 16));
    articleDropdown.top = rect.bottom + 4;
    articleDropdown.left = Math.max(8, Math.min(rect.left, window.innerWidth - largeur - 8));
    articleDropdown.width = largeur;
}

function openArticleList(l: any, event: Event, agenceId?: any) {
    const agence = agenceId ?? form.agence_id;
    if (!agence) return;
    articleDropdown.line = l;
    l._showArticleList = true;
    updateArticleDropdownPosition(event);
}

function selectArticle(l: any, a: any) {
    l.article_id = a.id;
    l.nom = a.nom;
    l.unite = a.unite_mesure || a.unite || '';
    l.prix_unitaire_ht = Number(a.prix_vente_ht || a.prix_vente || 0);
    l.taux_tva = Number(a.taux_tva || 0);
    l._articleSearch = a.nom || '';
    l._showArticleList = false;
    if (articleDropdown.line === l) articleDropdown.line = null;
}

function onArticleSearchInput(l: any, event: Event, agenceId?: any) {
    l.article_id = null;
    openArticleList(l, event, agenceId);
}

function hideArticleList(l: any) {
    setTimeout(() => {
        l._showArticleList = false;
        if (articleDropdown.line === l) articleDropdown.line = null;
    }, 150);
}

function validateLocationForm(): string[] {
    const errors: string[] = [];
    if (!form.agence_id) errors.push('Agence : ce champ est obligatoire.');
    if (!form.date_location) errors.push('Date location : ce champ est obligatoire.');
    if (!form.date_debut) errors.push('Date début : ce champ est obligatoire.');
    if (!form.date_fin_prevue) errors.push('Date fin prévue : ce champ est obligatoire.');
    if (form.date_debut && form.date_fin_prevue && new Date(form.date_fin_prevue) <= new Date(form.date_debut)) {
        errors.push('Date fin prévue : elle doit être postérieure à la date de début.');
    }
    if (!form.mode_facturation) errors.push('Mode de facturation : ce champ est obligatoire.');
    if (form.mode_facturation === 'journee' && Number(form.tarif_journalier_ht) <= 0) {
        errors.push('Tarif journalier : saisissez un montant supérieur à 0.');
    }
    if (form.client_type === 'client' && !form.client_id) errors.push('Client : sélectionnez un client ou passez en mode comptoir.');
    if (form.client_type === 'comptoir' && !String(form.client_detail || '').trim())
        errors.push('Détail client comptoir : ce champ est obligatoire en mode comptoir.');
    if (!Array.isArray(form.lignes) || form.lignes.length === 0) errors.push('Articles : ajoutez au moins une ligne.');
    form.lignes.forEach((l: any, i: number) => {
        const n = i + 1;
        if (!String(l.nom || '').trim()) errors.push(`Ligne ${n} : le nom de l’article est obligatoire.`);
        if (!Number(l.quantite) || Number(l.quantite) <= 0) errors.push(`Ligne ${n} : la quantité doit être supérieure à 0.`);
        if (l.prix_unitaire_ht === null || l.prix_unitaire_ht === undefined || Number(l.prix_unitaire_ht) < 0)
            errors.push(`Ligne ${n} : le prix unitaire HT est invalide.`);
        if (!['retournable', 'consommable'].includes(l.type_article_location)) errors.push(`Ligne ${n} : le type d’article est obligatoire.`);
    });
    return errors;
}

function requestSaveLocation() {
    const errors = validateLocationForm();
    if (errors.length) {
        validationErrors.value = errors;
        showValidationModal.value = true;
        return;
    }
    showSaveConfirmModal.value = true;
}

async function confirmSaveLocation() {
    showSaveConfirmModal.value = false;
    saving.value = true;
    try {
        const payload = {
            ...form,
            lignes: form.lignes.map((l: any) => {
                const rest = { ...l };
                delete rest._articleSearch;
                delete rest._showArticleList;
                return rest;
            }),
        };
        if (editingId.value) await axiosInstance.put(`/api/locations/${editingId.value}`, payload);
        else await axiosInstance.post('/api/locations', payload);
        await Promise.all([loadLocations(), loadStats()]);
        showForm.value = false;
        showToast(editingId.value ? 'Location modifiée avec succès.' : 'Location enregistrée avec succès.', 'success');
    } catch (e: any) {
        const data = e?.response?.data;
        if (e?.response?.status === 422 && data?.errors) {
            validationErrors.value = Object.values(data.errors).flat().map(String);
            showValidationModal.value = true;
        } else {
            validationErrors.value = [data?.message || 'Erreur lors de l’enregistrement.'];
            showValidationModal.value = true;
        }
    } finally {
        saving.value = false;
    }
}

function validerLocation(loc: any) {
    openConfirmAction({
        title: 'Valider la location',
        message: `Confirmer la validation de ${loc.code_location || 'cette location'} ?`,
        details: [
            'Une facture sera générée automatiquement.',
            'Le stock sera sorti au moment de la validation.',
            'Cette action ne pourra pas être annulée simplement.',
        ],
        confirmLabel: 'Valider la location',
        confirmClass: 'bg-indigo-600 hover:bg-indigo-700',
        onConfirm: async () => {
            try {
                const { data } = await axiosInstance.put(`/api/locations/${loc.id}/valider`);
                await Promise.all([loadLocations(), loadStats()]);
                if (selected.value?.id === loc.id || !selected.value) await openDetail(loc);
                showToast('Location validée avec succès.', 'success');
                const facture = data?.location?.facture;
                if (facture?.id) {
                    openDocModal('facture', 'Facture', facture.code_facture || '—', facture.id, `/api/new-factures/${facture.id}/pdf`);
                }
            } catch (e: any) {
                showToast(e?.response?.data?.message || 'Erreur lors de la validation.', 'error');
            }
        },
    });
}

function annulerLocation(loc: any) {
    annulationModal.location = loc;
    annulationModal.motif = '';
    annulationModal.processing = false;
    annulationModal.show = true;
}

async function confirmAnnulation() {
    if (!annulationModal.location) return;
    annulationModal.processing = true;
    try {
        await axiosInstance.post(`/api/locations/${annulationModal.location.id}/annuler`, { motif_annulation: annulationModal.motif || '' });
        annulationModal.show = false;
        await Promise.all([loadLocations(), loadStats()]);
        if (selected.value?.id === annulationModal.location.id) await openDetail(annulationModal.location);
        showToast('Location annulée.', 'warning');
    } catch (e: any) {
        showToast(e?.response?.data?.message || 'Erreur lors de l’annulation.', 'error');
    } finally {
        annulationModal.processing = false;
    }
}

function openRetourModal(loc: any) {
    selected.value = loc;
    retourForm.lignes = (loc.lignes || [])
        .filter((l: any) => l.type_article_location === 'retournable')
        .map((l: any) => ({
            ligne_location_id: l.id,
            nom: l.nom,
            qte_attendue: Math.max(
                0,
                Number(l.quantite) - Number(l.qte_retournee_ok || 0) - Number(l.qte_endommagee || 0) - Number(l.qte_perdue || 0),
            ),
            qte_retournee: 0,
            qte_endommagee: 0,
            qte_perdue: 0,
            etat: 'ok',
            decision: 'reintegrer_stock',
            commentaire: '',
        }));
    showRetourModal.value = true;
}

async function submitRetour() {
    if (!selected.value) return;
    try {
        await axiosInstance.post(`/api/locations/${selected.value.id}/retours`, retourForm);
        showRetourModal.value = false;
        await Promise.all([loadLocations(), loadStats(), openDetail(selected.value)]);
        showToast('Retour enregistré avec succès.', 'success');
    } catch (e: any) {
        showToast(e?.response?.data?.message || 'Erreur lors de l’enregistrement du retour.', 'error');
    }
}

function openProlongationModal(loc: any) {
    selected.value = loc;
    editingProlongationId.value = null;
    Object.assign(prolongationForm, {
        type: 'prorogation',
        date_fin_apres: '',
        date_echeance: '',
        jours_prolongation: 1,
        motif: '',
        empechement: '',
        impact_financier: false,
        mode_facturation: loc.mode_facturation === 'journee' ? 'journee' : 'par_article',
        montant_ht: 0,
        montant_tva: 0,
        montant_ttc: 0,
        commentaire: '',
        lignes: [],
        _autoMontant: true,
    });
    showProlongationModal.value = true;
    setTimeout(() => syncDateFromDays(), 0);
    loadFormData(loc.agence_id);
}

function openEditProlongation(p: any) {
    const loc = selected.value;
    if (!loc) return;
    editingProlongationId.value = p.id;
    Object.assign(prolongationForm, {
        type: p.type === 'avenant' ? 'avenant' : 'prorogation',
        date_fin_apres: toDatetimeLocalInput(p.date_fin_apres),
        date_echeance: p.date_echeance ? String(p.date_echeance).slice(0,10) : '',
        jours_prolongation: Number(p.jours_prolongation || 0),
        motif: p.motif || '',
        empechement: p.empechement || '',
        impact_financier: !!p.impact_financier,
        mode_facturation: p.mode_facturation || loc.mode_facturation || 'journee',
        montant_ht: Number(p.montant_ht || 0),
        montant_tva: Number(p.montant_tva || 0),
        montant_ttc: Number(p.montant_ttc || 0),
        commentaire: p.commentaire || '',
        lignes: (p.lignes || []).map((l: any) => ({
            ...l,
            article_id: l.article_id ?? null,
            quantite: Number(l.quantite || 1),
            prix_unitaire_ht: Number(l.prix_unitaire_ht || 0),
            taux_tva: Number(l.taux_tva || 0),
            remise: Number(l.remise || 0),
            multiplicateur: Number(l.multiplicateur || 1),
            duree_facturee: Number(l.duree_facturee || 1),
            total_ligne_ht: Number(l.total_ligne_ht || 0),
            total_ligne_ttc: Number(l.total_ligne_ttc || 0),
            _articleSearch: l.nom || '',
            _showArticleList: false,
        })),
        _autoMontant: false,
    });
    showProlongationModal.value = true;
    loadFormData(loc.agence_id);
}

function prolongationPayload() {
    return {
        type: prolongationForm.type,
        date_fin_apres: prolongationForm.date_fin_apres || null,
        date_echeance: prolongationForm.date_echeance || null,
        jours_prolongation: Number(prolongationForm.jours_prolongation || 0),
        motif: prolongationForm.motif,
        empechement: prolongationForm.empechement,
        impact_financier: !!prolongationForm.impact_financier,
        mode_facturation: prolongationForm.mode_facturation,
        montant_ht: Number(prolongationForm.montant_ttc || 0),
        montant_tva: 0,
        montant_ttc: Number(prolongationForm.montant_ttc || 0),
        commentaire: prolongationForm.commentaire,
        lignes:
            prolongationForm.type === 'avenant'
                ? prolongationForm.lignes
                      .filter((l: any) => l.article_uuid || l.article_id)
                      .map((l: any) => ({
                          article_id: l.article_id,
                          article_uuid: l.article_uuid ?? null,
                          nom: l.nom,
                          description: l.description,
                          quantite: Number(l.quantite || 1),
                          unite: l.unite,
                          type_unite: l.type_unite,
                          multiplicateur: Number(l.multiplicateur || 1),
                          type_article_location: l.type_article_location,
                          base_facturation: l.base_facturation,
                          duree_facturee: Number(l.duree_facturee || 1),
                          prix_unitaire_ht: Number(l.prix_unitaire_ht || 0),
                          remise: Number(l.remise || 0),
                          taux_tva: Number(l.taux_tva || 0),
                          total_ligne_ht: Number(l.total_ligne_ht || 0),
                          total_ligne_ttc: Number(l.total_ligne_ttc || 0),
                      }))
                : [],
    };
}

function submitProlongation() {
    if (!selected.value) return;
    const loc = selected.value;
    const isAvenant = prolongationForm.type === 'avenant';
    const hasArticles = prolongationForm.lignes.some((l: any) => l.article_id);
    const hasExtension = Number(prolongationForm.jours_prolongation || 0) > 0 || !!prolongationForm.date_fin_apres;
    if (isAvenant && !hasArticles && !hasExtension) {
        showToast('Ajoutez au moins un article ou une extension de durée pour un avenant.', 'error');
        return;
    }
    if (!isAvenant && !hasExtension) {
        showToast('Indiquez un nombre de jours ou une nouvelle date de fin.', 'error');
        return;
    }
    const editing = editingProlongationId.value != null;
    const details = [
        `Type : ${isAvenant ? 'Avenant (modification du contrat)' : 'Prorogation (extension de durée)'}`,
        hasExtension
            ? `Extension : ${prolongationForm.jours_prolongation} jour(s)${prolongationForm.date_fin_apres ? ' → nouvelle fin ' + new Date(prolongationForm.date_fin_apres).toLocaleString('fr-FR') : ''}`
            : '',
        isAvenant && hasArticles
            ? `${prolongationForm.lignes.filter((l: any) => l.article_id).length} article(s) ajouté(s) — sortie de stock à l’application.`
            : '',
        prolongationForm.impact_financier
            ? `Montant de base : ${fmt(prolongationMontantActuel.value)} FCFA — Impact financier : +${fmt(prolongationMontantAjoute.value)} FCFA — Nouveau montant : ${fmt(prolongationMontantFinal.value)} FCFA`
            : 'Impact financier : Non',
        prolongationForm.motif ? `Motif : ${prolongationForm.motif}` : '',
        editing ? 'La demande en attente sera mise à jour.' : 'La demande sera enregistrée en attente. Vous pourrez l’appliquer depuis la fiche de la location.',
    ].filter(Boolean);
    openConfirmAction({
        title: editing ? 'Modifier la prolongation' : isAvenant ? 'Enregistrer l’avenant' : 'Enregistrer la prorogation',
        message: `Confirmer pour ${loc.code_location} ?`,
        details,
        confirmLabel: editing ? 'Enregistrer les modifications' : 'Enregistrer en attente',
        confirmClass: 'bg-indigo-600 hover:bg-indigo-700',
        onConfirm: async () => {
            try {
                if (editing) {
                    await axiosInstance.put(`/api/locations/prolongations/${editingProlongationId.value}`, prolongationPayload());
                } else {
                    await axiosInstance.post(`/api/locations/${loc.id}/prolongations`, prolongationPayload());
                }
                showProlongationModal.value = false;
                editingProlongationId.value = null;
                await Promise.all([loadLocations(), loadStats(), openDetail(loc)]);
                showToast(
                    editing
                        ? 'Prolongation mise à jour.'
                        : isAvenant
                          ? 'Avenant enregistré — en attente d’application.'
                          : 'Prorogation enregistrée — en attente d’application.',
                    'success',
                );
            } catch (e: any) {
                const data = e?.response?.data;
                showToast(
                    data?.message || (data?.errors ? Object.values(data.errors).flat().join(' ') : 'Erreur lors de l’enregistrement.'),
                    'error',
                );
            }
        },
    });
}

function appliquerProlongation(p: any) {
    const loc = selected.value;
    if (!loc) return;
    const details = [
        `Type : ${p.type === 'avenant' ? 'Avenant' : 'Prorogation'}`,
        `Date de fin avant : ${formatDateHeure(p.date_fin_avant)}`,
        `Date de fin après : ${formatDateHeure(p.date_fin_apres)}`,
        p.lignes?.length ? `${p.lignes.length} article(s) ajouté(s) — sortie de stock à l’application.` : '',
        p.impact_financier
            ? `Montant de base : ${fmt(prolongationAncien(p))} FCFA — Impact financier : +${fmt(p.montant_ttc)} FCFA — Nouveau montant : ${fmt(prolongationNouveau(p))} FCFA`
            : 'Impact financier : Non',
        p.motif ? `Motif : ${p.motif}` : '',
    ].filter(Boolean);
    openConfirmAction({
        title: 'Appliquer la prolongation',
        message: `Appliquer ${p.code_prolongation} à ${loc.code_location || 'cette location'} ?`,
        details,
        confirmLabel: 'Appliquer maintenant',
        confirmClass: 'bg-emerald-600 hover:bg-emerald-700',
        onConfirm: async () => {
            try {
                await axiosInstance.post(`/api/locations/prolongations/${p.id}/appliquer`);
                await Promise.all([loadLocations(), loadStats(), openDetail(loc)]);
                showToast('Prolongation appliquée avec succès.', 'success');
            } catch (e: any) {
                const data = e?.response?.data;
                showToast(
                    data?.errors?.statut?.[0] ||
                        data?.errors?.stock?.[0] ||
                        data?.message ||
                        'Erreur lors de l’application de la prolongation.',
                    'error',
                );
            }
        },
    });
}

async function facturerProlongation(p: any) {
    try {
        const { data } = await axiosInstance.post(`/api/locations/prolongations/${p.id}/facturer`);
        if (selected.value) await openDetail(selected.value);
        showToast('Facture de prolongation générée.', 'success');
        const facture = data?.facture;
        if (facture?.id)
            openDocModal('facture', 'Facture de prolongation', facture.code_facture || '—', facture.id, `/api/new-factures/${facture.id}/pdf`);
    } catch (e: any) {
        showToast(e?.response?.data?.message || 'Erreur lors de la facturation.', 'error');
    }
}

async function genererDocument(type: 'proforma' | 'bon-commande') {
    if (!selected.value) return;
    const endpoint = type === 'proforma' ? 'generer-proforma' : 'generer-bon-commande';
    const label = type === 'proforma' ? 'Proforma' : 'Bon de commande';
    try {
        const { data } = await axiosInstance.post(`/api/locations/${selected.value.id}/${endpoint}`);
        await Promise.all([loadLocations(), openDetail(selected.value)]);
        const doc = type === 'proforma' ? data.proforma || selected.value.proforma : data.bon_commande || selected.value.bon_commande;
        const code = type === 'proforma' ? doc?.code_proforma : doc?.code_bon_commande;
        const id = doc?.id ?? null;
        const url = type === 'proforma' ? (id ? `/proforma/${id}/imprimer` : '') : id ? `/api/bons-commande/${id}/pdf` : '';
        openDocModal(type, label, code || '—', id, url);
        showToast(`${label} généré(e) avec succès.`, 'success');
    } catch (e: any) {
        showToast(e?.response?.data?.message || 'Erreur lors de la génération du document.', 'error');
    }
}

async function genererBL() {
    if (!selected.value) return;
    try {
        const { data } = await axiosInstance.post(`/api/locations/${selected.value.id}/generer-bordereau-livraison`);
        await Promise.all([loadLocations(), openDetail(selected.value)]);
        const doc = data.bordereau || selected.value.bordereau_livraison;
        const id = doc?.id ?? null;
        openDocModal('bl', 'Bordereau de livraison', doc?.numero_bordereau || '—', id, id ? `/bordereaux-livraison/${id}/pdf` : '');
        showToast('Bordereau de livraison généré avec succès.', 'success');
    } catch (e: any) {
        showToast(e?.response?.data?.message || 'Erreur lors de la génération du BL.', 'error');
    }
}

function pdfRetour(retour: any) {
    window.open(`/api/locations/retours/${retour.id}/pdf`, '_blank');
}

function encaisserCaution() {
    if (!selected.value) return;
    const loc = selected.value;
    openConfirmAction({
        title: 'Encaisser la caution',
        message: `Confirmer l’encaissement de la caution pour ${loc.code_location || 'cette location'} ?`,
        details: [`Montant caution : ${fmt(loc.montant_caution)} FCFA`, 'Le statut de caution passera à "encaissée".'],
        confirmLabel: 'Encaisser',
        confirmClass: 'bg-amber-600 hover:bg-amber-700',
        onConfirm: async () => {
            try {
                await axiosInstance.post(`/api/locations/${loc.id}/caution/encaisser`);
                await Promise.all([loadLocations(), openDetail(loc)]);
                showToast('Caution encaissée avec succès.', 'success');
            } catch (e: any) {
                showToast(e?.response?.data?.message || 'Erreur lors de l’encaissement de la caution.', 'error');
            }
        },
    });
}

function restituerCaution() {
    if (!selected.value) return;
    restitutionModal.location = selected.value;
    restitutionModal.montant_retenu = 0;
    restitutionModal.motif = '';
    restitutionModal.processing = false;
    restitutionModal.show = true;
}

async function confirmRestitutionCaution() {
    if (!restitutionModal.location) return;
    restitutionModal.processing = true;
    try {
        await axiosInstance.post(`/api/locations/${restitutionModal.location.id}/caution/restituer`, {
            montant_caution_retenu: Number(restitutionModal.montant_retenu || 0),
            motif_retenue_caution: restitutionModal.motif || '',
        });
        restitutionModal.show = false;
        await Promise.all([loadLocations(), openDetail(restitutionModal.location)]);
        showToast(Number(restitutionModal.montant_retenu) > 0 ? 'Caution restituée partiellement.' : 'Caution restituée avec succès.', 'success');
    } catch (e: any) {
        showToast(e?.response?.data?.message || 'Erreur lors de la restitution de la caution.', 'error');
    } finally {
        restitutionModal.processing = false;
    }
}

function openAnomalieModal(retour: any) {
    selectedRetour.value = retour;
    anomalieForm.montant_ht = 0;
    anomalieForm.montant_tva = 0;
    anomalieForm.montant_ttc = 0;
    anomalieForm.description = retour.anomalie_details || '';
    showAnomalieModal.value = true;
}
async function submitAnomalie() {
    if (!selectedRetour.value) return;
    try {
        await axiosInstance.post(`/api/locations/retours/${selectedRetour.value.id}/facturer-anomalie`, anomalieForm);
        showAnomalieModal.value = false;
        if (selected.value) await openDetail(selected.value);
        showToast('Facture d’anomalie générée avec succès.', 'success');
    } catch (e: any) {
        showToast(e?.response?.data?.message || 'Erreur lors de la facturation de l’anomalie.', 'error');
    }
}

onMounted(async () => {
    document.addEventListener('click', onDocumentClick);
    await Promise.all([loadUserPermissions(), loadFormData(), loadStats(), loadLocations()]);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
});
</script>

<template>
    <div class="min-h-full bg-linear-to-br from-slate-50 via-white to-indigo-50/40 p-4 md:p-6">
        <section
            class="relative mb-6 overflow-hidden rounded-3xl bg-linear-to-r from-indigo-600 via-indigo-600 to-violet-600 p-6 text-white shadow-lg shadow-indigo-500/20 md:p-7"
        >
            <div class="pointer-events-none absolute -top-20 -right-10 h-56 w-56 rounded-full bg-white/10 blur-3xl"></div>
            <div class="pointer-events-none absolute right-32 -bottom-24 h-44 w-44 rounded-full bg-violet-200/20 blur-3xl"></div>
            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-start gap-4">
                    <div
                        class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/25 backdrop-blur sm:flex"
                    >
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"
                            />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold tracking-[0.2em] text-indigo-100 uppercase">Locations & prestations</p>
                        <h1 class="mt-1 text-2xl font-bold tracking-tight md:text-3xl">Gestion des locations</h1>
                        <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-indigo-100/90">
                            Contrats, sorties stock, retours, prolongations et facturation — suivi complet en un seul écran.
                        </p>
                    </div>
                </div>
                <button
                    v-if="can('location.create', 'location.action')"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-indigo-700 shadow-lg shadow-indigo-950/10 transition hover:-translate-y-0.5 hover:bg-indigo-50 focus:ring-2 focus:ring-white/70 focus:ring-offset-2 focus:ring-offset-indigo-600"
                    @click="openCreate"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                    </svg>
                    Nouvelle location
                </button>
            </div>
        </section>

        <div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
            <div
                class="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md"
            >
                <span class="absolute inset-x-0 top-0 h-1 bg-slate-400/70"></span>
                <div class="flex items-start justify-between gap-2">
                    <div class="text-xs font-medium text-slate-500">Total</div>
                    <span class="rounded-lg bg-slate-100 p-1.5 text-slate-500">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10" />
                        </svg>
                    </span>
                </div>
                <div class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ stats.total || 0 }}</div>
            </div>
            <div
                class="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md"
            >
                <span class="absolute inset-x-0 top-0 h-1 bg-indigo-500"></span>
                <div class="flex items-start justify-between gap-2">
                    <div class="text-xs font-medium text-slate-500">En cours</div>
                    <span class="rounded-lg bg-indigo-50 p-1.5 text-indigo-600">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <div class="mt-2 text-2xl font-bold tracking-tight text-indigo-600">{{ stats.en_cours || 0 }}</div>
            </div>
            <div
                class="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md"
            >
                <span class="absolute inset-x-0 top-0 h-1 bg-emerald-500"></span>
                <div class="flex items-start justify-between gap-2">
                    <div class="text-xs font-medium text-slate-500">Terminées</div>
                    <span class="rounded-lg bg-emerald-50 p-1.5 text-emerald-600">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                </div>
                <div class="mt-2 text-2xl font-bold tracking-tight text-emerald-600">{{ stats.terminees || 0 }}</div>
            </div>
            <div
                class="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:border-rose-200 hover:shadow-md"
            >
                <span class="absolute inset-x-0 top-0 h-1 bg-rose-500"></span>
                <div class="flex items-start justify-between gap-2">
                    <div class="text-xs font-medium text-slate-500">Annulées</div>
                    <span class="rounded-lg bg-rose-50 p-1.5 text-rose-600">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </span>
                </div>
                <div class="mt-2 text-2xl font-bold tracking-tight text-rose-600">{{ stats.annulees || 0 }}</div>
            </div>
            <div
                class="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:border-amber-200 hover:shadow-md md:col-span-3 xl:col-span-1"
            >
                <span class="absolute inset-x-0 top-0 h-1 bg-amber-500"></span>
                <div class="flex items-start justify-between gap-2">
                    <div class="text-xs font-medium text-slate-500">Montant TTC</div>
                    <span class="rounded-lg bg-amber-50 p-1.5 text-amber-600">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 3v18m4-14.5c-.7-.9-2-1.5-3.5-1.5-2 0-3.5 1-3.5 2.5 0 3.5 7 1.5 7 5 0 1.5-1.5 2.5-3.5 2.5-1.6 0-3-.6-3.7-1.5"
                            />
                        </svg>
                    </span>
                </div>
                <div class="mt-2 text-lg font-bold tracking-tight text-slate-900">
                    {{ fmt(stats.montant_ttc) }} <span class="text-xs font-medium text-slate-400">FCFA</span>
                </div>
            </div>
        </div>

        <div
            v-if="!showForm && !showDetail"
            class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white/90 shadow-sm ring-1 ring-slate-100 backdrop-blur"
        >
            <div class="border-b border-slate-100 bg-linear-to-r from-slate-50/90 via-white to-indigo-50/50 p-4 md:p-5">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="rounded-lg bg-indigo-100 p-1.5 text-indigo-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2l-7 7v6l-4 2v-8L3 6V4z" />
                            </svg>
                        </span>
                        <h2 class="text-sm font-semibold text-slate-800">Recherche & filtres</h2>
                    </div>
                    <div class="flex items-center gap-2">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-100"
                        >
                            <span class="h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
                            {{ pagination.total }} résultat{{ pagination.total > 1 ? 's' : '' }}
                        </span>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:border-indigo-200 hover:text-indigo-600 disabled:cursor-not-allowed disabled:opacity-40"
                            :disabled="!aDesFiltresActifs"
                            @click="reinitialiserFiltres"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M4 4v6h6M20 20v-6h-6M5.6 15a8 8 0 0012.8 2.2M18.4 9A8 8 0 005.6 6.8"
                                />
                            </svg>
                            Réinitialiser
                        </button>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="xl:col-span-2">
                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Recherche</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.6-5.4a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </span>
                            <input
                                v-model="filters.search"
                                placeholder="Code location, client..."
                                class="w-full rounded-xl border-slate-200 bg-white py-2.5 pr-3 pl-9 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                @input="debouncedLoadLocations"
                            />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Statut</label>
                        <select
                            v-model="filters.statut"
                            class="w-full rounded-xl border-slate-200 bg-white py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            @change="loadLocations(1)"
                        >
                            <option value="">Tous les statuts</option>
                            <option value="brouillon">Brouillon</option>
                            <option value="en_attente">En attente</option>
                            <option value="validee">Validée</option>
                            <option value="en_cours">En cours</option>
                            <option value="partiellement_retournee">Partiellement retournée</option>
                            <option value="terminee">Terminée</option>
                            <option value="annulee">Annulée</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Agence</label>
                        <select
                            v-model="filters.agence_id"
                            class="w-full rounded-xl border-slate-200 bg-white py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            @change="loadLocations(1)"
                        >
                            <option value="">Toutes les agences</option>
                            <option v-for="a in formData.agences || []" :key="a.id" :value="a.id">{{ a.nom || a.libelle }}</option>
                        </select>
                    </div>
                    <div class="xl:col-span-2">
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label class="block text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Période</label>
                            <select
                                v-model="filters.periode_champ"
                                class="rounded-lg border-slate-200 bg-white py-1 pr-2 text-[11px] text-slate-600 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/10"
                                @change="loadLocations(1)"
                            >
                                <option value="location">Date de location</option>
                                <option value="creation">Date de création</option>
                            </select>
                        </div>
                        <div class="flex items-center gap-2">
                            <input
                                type="date"
                                v-model="filters.date_debut"
                                aria-label="Date de début"
                                class="w-full min-w-0 rounded-xl border-slate-200 bg-white py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                @change="loadLocations(1)"
                            />
                            <span class="text-xs text-slate-400">au</span>
                            <input
                                type="date"
                                v-model="filters.date_fin"
                                aria-label="Date de fin"
                                class="w-full min-w-0 rounded-xl border-slate-200 bg-white py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                @change="loadLocations(1)"
                            />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Mode de paiement</label>
                        <select
                            v-model="filters.mode_paiement_id"
                            class="w-full rounded-xl border-slate-200 bg-white py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            @change="loadLocations(1)"
                        >
                            <option value="">Tous les modes</option>
                            <option v-for="m in formData.modes_paiement || []" :key="m.id" :value="m.id">{{ m.nom || m.libelle }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wider text-slate-500 uppercase"> Mode de facturation </label>
                        <select
                            v-model="filters.mode_facturation"
                            class="w-full rounded-xl border-slate-200 bg-white py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            @change="loadLocations(1)"
                        >
                            <option value="">Tous les modes</option>
                            <option value="par_article">Par article</option>
                            <option value="globale">Globale</option>
                            <option value="journee">Journée</option>
                            <option value="distance">Distance</option>
                            <option value="autre">Autre</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Caution</label>
                        <select
                            v-model="filters.caution"
                            class="w-full rounded-xl border-slate-200 bg-white py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            @change="loadLocations(1)"
                        >
                            <option value="">Toutes</option>
                            <option value="avec">Avec caution</option>
                            <option value="sans">Sans caution</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wider text-slate-500 uppercase"> Statut caution </label>
                        <select
                            v-model="filters.statut_caution"
                            class="w-full rounded-xl border-slate-200 bg-white py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            @change="loadLocations(1)"
                        >
                            <option value="">Tous les statuts</option>
                            <option value="a_encaisser">À encaisser</option>
                            <option value="encaissee">Encaissée</option>
                            <option value="partiellement_restituee">Partiellement restituée</option>
                            <option value="restituee">Restituée</option>
                            <option value="non_requise">Non requise</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Prorata</label>
                        <select
                            v-model="filters.prorata"
                            class="w-full rounded-xl border-slate-200 bg-white py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            @change="loadLocations(1)"
                        >
                            <option value="">Tous</option>
                            <option value="true">Oui</option>
                            <option value="false">Non</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Commercial</label>
                        <select
                            v-model="filters.commercial_id"
                            class="w-full rounded-xl border-slate-200 bg-white py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            @change="loadLocations(1)"
                        >
                            <option value="">Tous les commerciaux</option>
                            <option v-for="c in formData.commerciaux || []" :key="c.id" :value="c.id">{{ c.nom }} {{ c.prenom || '' }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Vendeur</label>
                        <select
                            v-model="filters.vendeur_id"
                            class="w-full rounded-xl border-slate-200 bg-white py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            @change="loadLocations(1)"
                        >
                            <option value="">Tous les vendeurs</option>
                            <option v-for="v in formData.vendeurs || []" :key="v.id" :value="v.id">{{ v.nom }} {{ v.prenom || '' }}</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50/90">
                        <tr class="border-b border-slate-200 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                            <th class="px-5 py-3.5">Location</th>
                            <th class="px-5 py-3.5">Client</th>
                            <th class="px-5 py-3.5">Période</th>
                            <th class="px-5 py-3.5 text-right">Montant</th>
                            <th class="px-5 py-3.5">Statut</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-if="loading">
                            <td colspan="6" class="px-5 py-14 text-center">
                                <div class="inline-flex items-center gap-2 text-sm text-slate-500">
                                    <svg class="h-4 w-4 animate-spin text-indigo-500" viewBox="0 0 24 24" fill="none">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                                    </svg>
                                    Chargement des locations...
                                </div>
                            </td>
                        </tr>
                        <tr v-for="loc in locations" :key="loc.id" class="group transition-colors hover:bg-indigo-50/40">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100 transition group-hover:bg-indigo-100"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"
                                            />
                                        </svg>
                                    </span>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-semibold text-slate-900">{{ loc.code_location }}</span>
                                            <span
                                                v-if="estMasquee(loc)"
                                                class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700"
                                            >
                                                Masqué de la liste
                                            </span>
                                            <button
                                                v-if="Number(loc.prolongations_en_attente_count || 0) > 0"
                                                type="button"
                                                class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700 transition hover:bg-amber-200"
                                                title="Voir et appliquer les prolongations en attente"
                                                @click.stop="openDetail(loc)"
                                            >
                                                {{ loc.prolongations_en_attente_count }} prolongation{{ Number(loc.prolongations_en_attente_count) > 1 ? 's' : '' }}
                                                en attente
                                            </button>
                                        </div>
                                        <div class="mt-0.5 text-xs text-slate-400">
                                            {{ loc.date_location ? new Date(loc.date_location).toLocaleDateString('fr-FR') : '—' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2.5">
                                    <span
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-linear-to-br from-slate-200 to-slate-100 text-xs font-bold text-slate-600"
                                    >
                                        {{ (loc.client?.nom || loc.client_detail || '?').charAt(0).toUpperCase() }}
                                    </span>
                                    <span class="font-medium text-slate-700">{{ loc.client?.nom || loc.client_detail || '—' }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-slate-600">
                                <div class="text-sm">{{ loc.date_debut ? new Date(loc.date_debut).toLocaleDateString('fr-FR') : '—' }}</div>
                                <div class="mt-0.5 text-xs text-slate-400">
                                    au {{ loc.date_fin_prevue ? new Date(loc.date_fin_prevue).toLocaleDateString('fr-FR') : '—' }}
                                </div>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="font-semibold text-slate-900">
                                    {{ fmt(loc.montant_ttc) }} <span class="text-xs font-normal text-slate-400">FCFA</span>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span :class="['inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium', badge(loc.statut)]">
                                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                    {{ statusLabel(loc.statut) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <button
                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600"
                                    @click.stop="toggleActionMenu(loc.id, $event)"
                                    title="Actions"
                                >
                                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            d="M10 3a1.5 1.5 0 110 3 1.5 1.5 0 010-3zm0 5.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zm0 5.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3z"
                                        />
                                    </svg>
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!loading && !locations.length">
                            <td colspan="6" class="px-5 py-16 text-center">
                                <div
                                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 ring-1 ring-slate-200"
                                >
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.6">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M20 13V7l-8-4-8 4v6m16 0l-8 4m8-4v4l-8 4m0-8l-8-4m8 4v8M4 13v4l8 4"
                                        />
                                    </svg>
                                </div>
                                <div class="mt-4 text-sm font-semibold text-slate-700">Aucune location trouvée</div>
                                <div class="mt-1 text-xs text-slate-400">Ajustez vos filtres ou créez une nouvelle location.</div>
                                <button
                                    v-if="aDesFiltresActifs"
                                    type="button"
                                    class="mt-4 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 hover:bg-indigo-100"
                                    @click="reinitialiserFiltres"
                                >
                                    Effacer les filtres
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="text-xs text-slate-500">
                    Affichage {{ locations.length ? (pagination.current_page - 1) * pagination.per_page + 1 : 0 }}–{{
                        (pagination.current_page - 1) * pagination.per_page + locations.length
                    }}
                    sur {{ pagination.total }}
                </div>
                <div v-if="pagination.total > 0" class="flex items-center gap-1.5">
                    <button
                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-600 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                        :disabled="pagination.current_page <= 1"
                        @click="loadLocations(pagination.current_page - 1)"
                    >
                        Précédent
                    </button>
                    <button
                        v-for="p in paginationPages"
                        :key="p"
                        class="h-8 min-w-8 rounded-lg px-2 text-xs font-medium transition"
                        :class="
                            p === pagination.current_page
                                ? 'bg-indigo-600 text-white shadow-sm'
                                : 'border border-slate-200 text-slate-600 hover:bg-slate-50'
                        "
                        @click="loadLocations(p)"
                    >
                        {{ p }}
                    </button>
                    <button
                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-600 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                        :disabled="pagination.current_page >= pagination.last_page"
                        @click="loadLocations(pagination.current_page + 1)"
                    >
                        Suivant
                    </button>
                </div>
            </div>
        </div>

        <div v-if="showForm" class="grid items-start gap-6 2xl:grid-cols-[minmax(0,1fr)_360px]">
            <div class="space-y-6">
                <section class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
                    <div
                        class="flex flex-col gap-3 border-b border-slate-100 bg-linear-to-r from-slate-50 to-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-sm font-bold text-white shadow-sm shadow-indigo-200"
                                >01</span
                            >
                            <div>
                                <h2 class="text-base font-semibold text-slate-900">
                                    {{ editingId ? 'Modifier la location' : 'Nouvelle location' }}
                                </h2>
                                <p class="text-xs text-slate-500">Informations essentielles du contrat de location.</p>
                            </div>
                        </div>
                        <button
                            class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-500 transition hover:bg-slate-100 hover:text-slate-800"
                            @click="showForm = false"
                        >
                            ✕ Fermer
                        </button>
                    </div>
                    <div class="p-5">
                        <div
                            class="mb-5 flex items-start gap-2.5 rounded-xl border border-indigo-100 bg-indigo-50/60 px-3.5 py-3 text-xs leading-relaxed text-indigo-800"
                        >
                            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" d="M12 11v5m0-8h.01" />
                            </svg>
                            <span>
                                Les champs marqués <strong class="font-bold text-rose-600">*</strong> sont obligatoires. La date de location est
                                renseignée automatiquement à la création.
                            </span>
                        </div>
                        <div class="space-y-5">
                            <div>
                                <p class="mb-3 text-[11px] font-semibold tracking-wider text-indigo-500 uppercase">Parties prenantes</p>
                                <div class="grid gap-4 md:grid-cols-2">
                                    <div class="md:col-span-2">
                                        <label class="mb-1.5 block text-xs font-medium text-slate-600"
                                            >Client <span class="text-rose-500">*</span></label
                                        >
                                        <div class="mb-2 inline-flex rounded-xl bg-slate-100 p-1">
                                            <label
                                                class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-medium transition"
                                                :class="
                                                    form.client_type === 'client'
                                                        ? 'bg-white text-indigo-700 shadow-sm'
                                                        : 'text-slate-500 hover:text-slate-700'
                                                "
                                            >
                                                <input type="radio" value="client" v-model="form.client_type" class="sr-only" /> Client enregistré
                                            </label>
                                            <label
                                                class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-medium transition"
                                                :class="
                                                    form.client_type === 'comptoir'
                                                        ? 'bg-white text-indigo-700 shadow-sm'
                                                        : 'text-slate-500 hover:text-slate-700'
                                                "
                                            >
                                                <input type="radio" value="comptoir" v-model="form.client_type" class="sr-only" /> Comptoir
                                            </label>
                                        </div>
                                        <div v-if="form.client_type === 'client'" class="relative">
                                            <input
                                                v-model="clientSearch"
                                                @focus="showClientSuggestions = true"
                                                @input="showClientSuggestions = true"
                                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                                :class="form.client_id ? '' : 'border-rose-200 bg-rose-50/30'"
                                                placeholder="Rechercher un client..."
                                            />
                                            <div
                                                v-if="showClientSuggestions"
                                                class="absolute z-20 mt-1 max-h-56 w-full overflow-auto rounded-xl border bg-white shadow-lg"
                                            >
                                                <button
                                                    v-for="c in filteredClients"
                                                    :key="c.id"
                                                    class="block w-full px-3 py-2 text-left text-sm hover:bg-slate-50"
                                                    @mousedown.prevent="selectClient(c)"
                                                >
                                                    {{ c.nom }} <span class="text-slate-400">{{ c.telephone || '' }}</span>
                                                </button>
                                            </div>
                                            <div v-if="form.client_id" class="mt-1 text-xs text-emerald-600">
                                                Client sélectionné. <button class="underline" @click="clearClient">Retirer</button>
                                            </div>
                                        </div>
                                        <input
                                            v-else
                                            v-model="form.client_detail"
                                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                            placeholder="Nom du client comptoir"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-slate-600"
                                            >Agence <span class="text-rose-500">*</span></label
                                        >
                                        <select
                                            v-model="form.agence_id"
                                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                            :class="form.agence_id ? '' : 'border-rose-200 bg-rose-50/30'"
                                        >
                                            <option value="">Sélectionner une agence</option>
                                            <option v-for="a in formData.agences" :key="a.id" :value="a.id">{{ a.nom }}</option>
                                        </select>
                                        <p class="mt-1 text-[11px] text-slate-400">Détermine le stock disponible pour les articles.</p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-slate-600">
                                            Mode de paiement <span class="font-normal text-slate-400">(facultatif)</span>
                                        </label>
                                        <select
                                            v-model="form.mode_paiement_id"
                                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                        >
                                            <option value="">Sélectionner</option>
                                            <option v-for="m in formData.modes_paiement" :key="m.id" :value="m.id">{{ m.nom }}</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="border-t border-dashed border-slate-200 pt-5">
                                <p class="mb-3 text-[11px] font-semibold tracking-wider text-indigo-500 uppercase">Période & localisation</p>
                                <div class="grid gap-4 md:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-slate-600"
                                            >Date début <span class="text-rose-500">*</span></label
                                        >
                                        <input
                                            type="datetime-local"
                                            v-model="form.date_debut"
                                            required
                                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                            :class="form.date_debut ? '' : 'border-rose-200 bg-rose-50/30'"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-slate-600">
                                            Date fin prévue <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            type="datetime-local"
                                            v-model="form.date_fin_prevue"
                                            required
                                            :min="form.date_debut"
                                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                            :class="form.date_fin_prevue ? '' : 'border-rose-200 bg-rose-50/30'"
                                        />
                                        <p class="mt-1 flex items-center gap-1 text-[11px] text-indigo-600">
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                <circle cx="12" cy="12" r="9" />
                                                <path stroke-linecap="round" d="M12 8v4l3 2" />
                                            </svg>
                                            Durée calculée automatiquement : {{ dureeJoursCalculee }} jour(s)
                                        </p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-slate-600">
                                            Échéance pour solder <span class="font-normal text-slate-400">(facultatif)</span>
                                        </label>
                                        <input
                                            type="date"
                                            v-model="form.date_echeance"
                                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                        />
                                        <p class="mt-1 text-[11px] text-slate-400">
                                            Date limite pour payer et solder la créance (indépendante de la période de location).
                                        </p>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-slate-600">
                                            Lieu <span class="font-normal text-slate-400">(facultatif)</span>
                                        </label>
                                        <input
                                            v-model="form.lieu_nom"
                                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                            placeholder="Nom du lieu / chantier / événement"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-slate-600">
                                            Ville <span class="font-normal text-slate-400">(facultatif)</span>
                                        </label>
                                        <input
                                            v-model="form.ville_libre"
                                            type="text"
                                            maxlength="100"
                                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                            placeholder="Ex. Douala, Yaoundé, Kribi..."
                                        />
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="mb-1.5 block text-xs font-medium text-slate-600">
                                            Adresse / instructions <span class="font-normal text-slate-400">(facultatif)</span>
                                        </label>
                                        <textarea
                                            v-model="form.adresse_location"
                                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                            rows="2"
                                        ></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
                    <div
                        class="flex flex-col gap-3 border-b border-slate-100 bg-linear-to-r from-slate-50 to-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-sm font-bold text-white shadow-sm shadow-indigo-200"
                                >02</span
                            >
                            <div>
                                <h3 class="text-base font-semibold text-slate-900">Articles & facturation</h3>
                                <p class="text-xs text-slate-500">
                                    Ajoutez au moins une ligne : article, type, quantité et prix sont requis. La durée est calculée à partir des
                                    dates.
                                </p>
                            </div>
                        </div>
                        <button
                            class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100"
                            @click="addLigne"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                            </svg>
                            Ajouter une ligne
                        </button>
                    </div>
                    <div class="p-5">
                        <div class="mb-4 grid gap-3 md:grid-cols-4">
                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-slate-600"
                                    >Mode facturation <span class="text-rose-500">*</span></label
                                >
                                <select
                                    v-model="form.mode_facturation"
                                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                >
                                    <option value="par_article">Par article</option>
                                    <option value="globale">Globale</option>
                                    <option value="journee">Journée</option>
                                    <option value="distance">Distance</option>
                                    <option value="autre">Autre</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-slate-600">
                                    Prorata <span class="font-normal text-slate-400">(facultatif)</span>
                                </label>
                                <select
                                    v-model="form.prorata_actif"
                                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                >
                                    <option :value="false">Non</option>
                                    <option :value="true">Oui</option>
                                </select>
                            </div>
                            <div v-if="form.mode_facturation === 'globale'">
                                <label class="mb-1.5 block text-xs font-medium text-slate-600">Tarif global</label>
                                <input
                                    type="number"
                                    v-model.number="form.tarif_global_ht"
                                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                />
                            </div>
                            <div v-if="form.mode_facturation === 'journee'" class="rounded-xl border border-indigo-100 bg-indigo-50/60 px-3 py-2.5">
                                <div class="text-[11px] font-medium text-indigo-500 uppercase">Durée calculée</div>
                                <div class="mt-0.5 text-sm font-bold text-indigo-700">{{ dureeJoursCalculee }} jour(s)</div>
                                <div class="mt-1 text-[10px] leading-snug text-slate-500">
                                    Différence entre la date de début et la date de fin prévue.
                                </div>
                            </div>
                            <div v-if="form.mode_facturation === 'journee'">
                                <label class="mb-1.5 block text-xs font-medium text-slate-600">
                                    Tarif journalier <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="number"
                                    min="0.01"
                                    v-model.number="form.tarif_journalier_ht"
                                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                    :class="Number(form.tarif_journalier_ht) > 0 ? '' : 'border-rose-200 bg-rose-50/30'"
                                />
                                <p class="mt-1 text-[11px] text-indigo-600">Estimé : {{ fmt(montantJournalierEstime) }} FCFA</p>
                            </div>
                            <div v-if="form.mode_facturation === 'distance'">
                                <label class="mb-1.5 block text-xs font-medium text-slate-600">Distance (km)</label>
                                <input
                                    type="number"
                                    v-model.number="form.distance_km"
                                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                />
                            </div>
                            <div v-if="form.mode_facturation === 'distance'">
                                <label class="mb-1.5 block text-xs font-medium text-slate-600">Tarif / km</label>
                                <input
                                    type="number"
                                    v-model.number="form.tarif_distance_ht"
                                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                />
                            </div>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div
                                class="hidden gap-2 border-b border-slate-200 bg-slate-50/90 px-2 py-2.5 text-[10px] font-semibold tracking-wider text-slate-500 uppercase md:grid md:grid-cols-[2rem_minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,0.55fr)_minmax(0,0.55fr)_minmax(0,0.85fr)_minmax(0,0.9fr)_2.25rem]"
                            >
                                <span></span>
                                <span>Article <span class="text-rose-500">*</span></span>
                                <span>Type <span class="text-rose-500">*</span></span>
                                <span>Qté <span class="text-rose-500">*</span></span>
                                <span>Durée</span>
                                <span>PU <span class="text-rose-500">*</span></span>
                                <span class="text-right">Total</span>
                                <span></span>
                            </div>
                            <div class="divide-y divide-slate-100">
                                <div
                                    v-for="(l, i) in form.lignes"
                                    :key="i"
                                    class="grid grid-cols-1 gap-3 bg-white p-3 transition hover:bg-indigo-50/30 md:grid-cols-[2rem_minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,0.55fr)_minmax(0,0.55fr)_minmax(0,0.85fr)_minmax(0,0.9fr)_2.25rem] md:items-center md:gap-2 md:px-2 md:py-2.5"
                                >
                                    <div class="flex items-center justify-between gap-2 md:justify-center">
                                        <span
                                            class="rounded-md bg-indigo-50 px-2 py-1 text-[10px] font-semibold text-indigo-700 md:bg-slate-100 md:px-1 md:text-slate-500"
                                        >
                                            <span class="md:hidden">Ligne </span>{{ i + 1 }}
                                        </span>
                                        <span v-if="!l.article_id" class="text-[10px] font-medium text-rose-500 md:hidden">À renseigner</span>
                                        <button
                                            type="button"
                                            class="rounded-lg p-1.5 text-rose-500 transition hover:bg-rose-50 md:hidden"
                                            title="Supprimer la ligne"
                                            @click="removeLigne(i)"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    d="M19 7l-.9 12a2 2 0 01-2 2H7.9a2 2 0 01-2-2L5 7m5 4v6m4-6v6M9 7h6m3 0V5a1 1 0 00-1-1H7a1 1 0 00-1 1v2"
                                                />
                                            </svg>
                                        </button>
                                    </div>
                                    <div class="min-w-0">
                                        <label class="mb-1 block text-[11px] font-medium text-slate-600 md:hidden"
                                            >Article <span class="text-rose-500">*</span></label
                                        >
                                        <input
                                            v-model="l._articleSearch"
                                            type="text"
                                            :placeholder="form.agence_id ? 'Rechercher un article...' : 'Sélectionnez d’abord une agence'"
                                            class="h-9 w-full min-w-0 rounded-lg border-slate-200 px-2.5 text-xs shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/10"
                                            :class="l.article_id ? '' : 'border-rose-200 bg-rose-50/30'"
                                            :disabled="!form.agence_id"
                                            @focus="openArticleList(l, $event)"
                                            @input="onArticleSearchInput(l, $event)"
                                            @blur="hideArticleList(l)"
                                        />
                                        <p v-if="!form.agence_id" class="mt-1 text-[11px] text-amber-600">
                                            Choisissez une agence pour voir les articles disponibles.
                                        </p>
                                    </div>
                                    <div class="min-w-0">
                                        <label class="mb-1 block text-[11px] font-medium text-slate-600 md:hidden"
                                            >Type <span class="text-rose-500">*</span></label
                                        >
                                        <select
                                            v-model="l.type_article_location"
                                            class="h-9 w-full min-w-0 rounded-lg border-slate-200 bg-white px-2 text-xs shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/10"
                                        >
                                            <option value="retournable">Retournable</option>
                                            <option value="consommable">Consommable</option>
                                        </select>
                                    </div>
                                    <div class="min-w-0">
                                        <label class="mb-1 block text-[11px] font-medium text-slate-600 md:hidden"
                                            >Qté <span class="text-rose-500">*</span></label
                                        >
                                        <input
                                            type="number"
                                            min="0.001"
                                            step="0.001"
                                            v-model.number="l.quantite"
                                            class="h-9 w-full min-w-0 rounded-lg border-slate-200 px-2 text-center text-xs shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/10"
                                            :class="Number(l.quantite) > 0 ? '' : 'border-rose-200 bg-rose-50/30'"
                                        />
                                    </div>
                                    <div class="min-w-0">
                                        <label class="mb-1 block text-[11px] font-medium text-slate-600 md:hidden">Durée</label>
                                        <input
                                            type="number"
                                            min="1"
                                            step="1"
                                            :value="dureeJoursCalculee"
                                            readonly
                                            title="Calculée à partir des dates de location"
                                            class="h-9 w-full min-w-0 cursor-not-allowed rounded-lg border-slate-200 bg-slate-50 px-2 text-center text-xs font-semibold text-indigo-600"
                                        />
                                    </div>
                                    <div class="min-w-0">
                                        <label class="mb-1 block text-[11px] font-medium text-slate-600 md:hidden"
                                            >PU <span class="text-rose-500">*</span></label
                                        >
                                        <input
                                            type="number"
                                            min="0"
                                            v-model.number="l.prix_unitaire_ht"
                                            class="h-9 w-full min-w-0 rounded-lg border-slate-200 px-2 text-xs shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/10"
                                            :class="Number(l.prix_unitaire_ht) > 0 ? '' : 'border-rose-200 bg-rose-50/30'"
                                        />
                                    </div>
                                    <div class="min-w-0">
                                        <label class="mb-1 block text-[11px] font-medium text-slate-600 md:hidden">Total</label>
                                        <div class="flex h-9 items-center justify-end rounded-lg bg-indigo-50 px-2 text-xs font-bold text-indigo-700">
                                            {{
                                                fmt(
                                                    Number(l.quantite || 0) *
                                                        Number(l.prix_unitaire_ht || 0) *
                                                        Math.max(1, Number(l.duree_facturee || 1)) *
                                                        (1 - Number(l.remise || 0) / 100),
                                                )
                                            }}
                                        </div>
                                    </div>
                                    <div class="hidden justify-center md:flex">
                                        <button
                                            type="button"
                                            class="rounded-lg p-1.5 text-rose-500 transition hover:bg-rose-50"
                                            title="Supprimer la ligne"
                                            @click="removeLigne(i)"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    d="M19 7l-.9 12a2 2 0 01-2 2H7.9a2 2 0 01-2-2L5 7m5 4v6m4-6v6M9 7h6m3 0V5a1 1 0 00-1-1H7a1 1 0 00-1 1v2"
                                                />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p class="mt-3 flex items-center gap-1.5 text-[11px] text-slate-500">
                            <span class="h-2 w-2 rounded-full bg-rose-300"></span>
                            Les champs signalés en rose restent à renseigner. La durée se recalcule dès que les dates changent.
                        </p>
                    </div>
                </section>

                <section class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-linear-to-r from-slate-50 to-white px-5 py-4">
                        <span
                            class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-sm font-bold text-white shadow-sm shadow-indigo-200"
                            >03</span
                        >
                        <div>
                            <h3 class="text-base font-semibold text-slate-900">Caution & conditions</h3>
                            <p class="text-xs text-slate-500">Acompte, garantie et commentaires internes.</p>
                        </div>
                    </div>
                    <div class="p-5">
                        <div class="space-y-5">
                            <div>
                                <p class="mb-3 text-[11px] font-semibold tracking-wider text-indigo-500 uppercase">Acompte & caution</p>
                                <div class="grid gap-4 md:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-slate-600">
                                            Acompte <span class="font-normal text-slate-400">(facultatif)</span>
                                        </label>
                                        <input
                                            type="number"
                                            v-model.number="form.acompte"
                                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-slate-600">
                                            Caution active <span class="font-normal text-slate-400">(facultatif)</span>
                                        </label>
                                        <select
                                            v-model="form.caution_active"
                                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                        >
                                            <option :value="false">Non</option>
                                            <option :value="true">Oui</option>
                                        </select>
                                    </div>
                                    <div v-if="form.caution_active">
                                        <label class="mb-1.5 block text-xs font-medium text-slate-600">Montant caution</label>
                                        <input
                                            type="number"
                                            v-model.number="form.montant_caution"
                                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                        />
                                    </div>
                                    <div v-if="form.caution_active">
                                        <label class="mb-1.5 block text-xs font-medium text-slate-600">Type caution</label>
                                        <select
                                            v-model="form.type_caution"
                                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                        >
                                            <option value="">Sélectionner</option>
                                            <option value="espece">Espèce</option>
                                            <option value="cheque">Chèque</option>
                                            <option value="virement">Virement</option>
                                            <option value="mobile_money">Mobile money</option>
                                            <option value="autre">Autre</option>
                                        </select>
                                    </div>
                                </div>
                                <p v-if="form.caution_active" class="mt-3 text-[11px] text-indigo-600">
                                    Une caution est enregistrée : renseignez son montant et son type pour le suivi de restitution.
                                </p>
                            </div>
                            <div class="border-t border-dashed border-slate-200 pt-5">
                                <p class="mb-3 text-[11px] font-semibold tracking-wider text-indigo-500 uppercase">Notes internes</p>
                                <label class="mb-1.5 block text-xs font-medium text-slate-600">
                                    Commentaire <span class="font-normal text-slate-400">(facultatif)</span>
                                </label>
                                <textarea
                                    v-model="form.commentaire"
                                    rows="3"
                                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                    placeholder="Précisions utiles pour l’équipe..."
                                ></textarea>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="space-y-4">
                <div
                    class="sticky top-4 overflow-hidden rounded-3xl border border-indigo-100 bg-linear-to-b from-white to-indigo-50/50 shadow-lg shadow-indigo-100/50"
                >
                    <div class="border-b border-indigo-100/80 bg-white/60 px-5 py-4">
                        <div class="flex items-center gap-2.5">
                            <span class="rounded-lg bg-indigo-100 p-1.5 text-indigo-600">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-6m6 6V7m3 10V4M6 20h12" />
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-sm font-semibold text-slate-900">Récapitulatif</h3>
                                <p class="text-[11px] text-slate-500">Montants calculés automatiquement</p>
                            </div>
                        </div>
                    </div>
                    <div class="space-y-2.5 px-5 py-4 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Total HT</span><span class="font-medium">{{ fmt(totals.ht) }} FCFA</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">TVA</span><span class="font-medium">{{ fmt(totals.tva) }} FCFA</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Précompte</span><span class="font-medium">{{ fmt(totals.precompte) }} FCFA</span>
                        </div>
                        <div class="flex items-center justify-between rounded-xl bg-indigo-600 px-3.5 py-3 text-white shadow-sm shadow-indigo-200">
                            <span class="text-xs font-semibold tracking-wide uppercase">Total TTC</span>
                            <span class="text-base font-bold">{{ fmt(totals.ttc) }} FCFA</span>
                        </div>
                        <div class="flex justify-between text-slate-500">
                            <span>Acompte</span><span>{{ fmt(form.acompte) }} FCFA</span>
                        </div>
                        <div v-if="form.caution_active" class="flex justify-between text-slate-500">
                            <span>Caution</span><span>{{ fmt(form.montant_caution) }} FCFA</span>
                        </div>
                    </div>
                    <div class="flex gap-2 border-t border-indigo-100/80 bg-white/60 px-5 py-4">
                        <button
                            class="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
                            @click="showForm = false"
                        >
                            Annuler
                        </button>
                        <button
                            :disabled="saving"
                            class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-700 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-60"
                            @click="requestSaveLocation"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            {{ saving ? 'Enregistrement...' : 'Enregistrer' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="showDetail && selected" class="space-y-6">
            <section
                class="relative overflow-hidden rounded-3xl border border-slate-200/80 bg-linear-to-r from-slate-50 via-white to-indigo-50/60 p-5 shadow-sm md:p-6"
            >
                <div class="pointer-events-none absolute -top-16 right-10 h-40 w-40 rounded-full bg-indigo-100/50 blur-3xl"></div>
                <div class="relative flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <button
                            class="mb-3 inline-flex items-center gap-1.5 text-xs font-medium text-indigo-600 transition hover:text-indigo-800"
                            @click="showDetail = false"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                            </svg>
                            Retour à la liste
                        </button>
                        <div class="flex flex-wrap items-center gap-3">
                            <h2 class="text-2xl font-bold tracking-tight text-slate-900">{{ selected.code_location }}</h2>
                            <span :class="['inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium', badge(selected.statut)]">
                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                {{ statusLabel(selected.statut) }}
                            </span>
                        </div>
                        <p class="mt-1.5 flex items-center gap-2 text-sm text-slate-500">
                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M16 20v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m7-9a4 4 0 100-8 4 4 0 000 8zm13 9v-2a4 4 0 00-3-3.9m-3-5.1a4 4 0 000 8"
                                />
                            </svg>
                            {{ selected.client?.nom || selected.client_detail || 'Client comptoir' }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-if="!selected.date_validation && selected.statut !== 'annulee' && can('location.validate', 'location.action')"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-700"
                            @click="validerLocation(selected)"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            Valider
                        </button>
                        <button
                            v-if="!selected.date_validation && selected.statut !== 'annulee' && can('location.cancel', 'location.action')"
                            class="rounded-xl border border-rose-200 bg-white px-4 py-2 text-sm font-medium text-rose-700 transition hover:bg-rose-50"
                            @click="annulerLocation(selected)"
                        >
                            Annuler
                        </button>
                        <button
                            v-if="!selected.proforma_id && can('location.create', 'location.action')"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            @click="genererDocument('proforma')"
                        >
                            Générer proforma
                        </button>
                        <button
                            v-if="!selected.bon_commande_id && can('location.create', 'location.action')"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            @click="genererDocument('bon-commande')"
                        >
                            Générer BC
                        </button>
                        <button
                            v-if="!selected.bordereau_livraison_id && can('location.create', 'location.action')"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            @click="genererBL"
                        >
                            Générer BL
                        </button>
                        <button
                            v-if="selected.date_validation && can('location.extension.create', 'location.action')"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            @click="openProlongationModal(selected)"
                        >
                            Prolongation / Avenant
                        </button>
                        <button
                            v-if="selected.date_validation && can('location.return.create', 'location.return.action', 'location.action')"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            @click="openRetourModal(selected)"
                        >
                            Bordereau retour
                        </button>
                        <button
                            v-if="
                                selected.date_validation &&
                                !['terminee', 'cloturee', 'annulee'].includes(selected.statut) &&
                                can('location.return.create', 'location.return.action', 'location.action')
                            "
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-emerald-200 transition hover:-translate-y-0.5 hover:bg-emerald-700"
                            @click="openTerminerModal(selected)"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            Terminer la location
                        </button>
                    </div>
                </div>
            </section>

            <div
                v-if="selected.statut === 'cloturee' || selected.statut === 'terminee'"
                class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm"
            >
                <div class="font-semibold text-emerald-800">
                    Location {{ selected.statut === 'cloturee' ? 'clôturée' : 'terminée'
                    }}<span v-if="selected.date_fin_effective"> le {{ new Date(selected.date_fin_effective).toLocaleString('fr-FR') }}</span>
                </div>
                <div v-if="selected.motif_fin" class="mt-1 text-emerald-700">Motif : {{ selected.motif_fin }}</div>
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-6">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-indigo-200 hover:shadow-md">
                    <div class="text-xs text-slate-500">Statut</div>
                    <div class="mt-2">
                        <span :class="['rounded-full px-2.5 py-1 text-xs font-medium', badge(selected.statut)]">{{
                            statusLabel(selected.statut)
                        }}</span>
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-indigo-200 hover:shadow-md">
                    <div class="text-xs text-slate-500">Montant TTC</div>
                    <div class="mt-2 text-lg font-semibold">{{ fmt(selected.montant_ttc) }} FCFA</div>
                </div>
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-indigo-200 hover:shadow-md">
                    <div class="text-xs text-slate-500">Facture / BS</div>
                    <div class="mt-2 text-sm font-medium">{{ selected.facture?.code_facture || '—' }}</div>
                    <div class="mt-1 text-xs text-slate-500">BS: {{ selected.sorties_stock?.[0]?.numero || '—' }}</div>
                    <div class="mt-1 text-xs text-slate-500">BL: {{ selected.bordereau_livraison?.numero_bordereau || '—' }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-indigo-200 hover:shadow-md">
                    <div class="text-xs text-slate-500">Proforma / BC</div>
                    <div class="mt-2 text-sm font-medium">
                        {{ selected.proforma?.code_proforma || '—' }} / {{ selected.bon_commande?.code_bon_commande || '—' }}
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-indigo-200 hover:shadow-md">
                    <div class="text-xs text-slate-500">Caution</div>
                    <div class="mt-2 text-sm font-medium">
                        {{ selected.caution_active ? fmt(selected.montant_caution) + ' FCFA' : 'Non requise' }}
                    </div>
                    <div v-if="selected.caution_active" class="mt-1 text-xs text-slate-500">Statut: {{ selected.statut_caution || '—' }}</div>
                    <div v-if="selected.caution_active && Number(selected.montant_caution_retenu || 0) > 0" class="mt-1 text-xs text-amber-700">
                        Retenue: {{ fmt(selected.montant_caution_retenu) }} FCFA{{
                            selected.motif_retenue_caution ? ' — ' + selected.motif_retenue_caution : ''
                        }}
                    </div>
                    <div v-if="selected.caution_active && can('location.caution.manage', 'location.action')" class="mt-2 flex flex-wrap gap-2">
                        <button
                            v-if="['a_encaisser', 'non_requise'].includes(selected.statut_caution) || !selected.date_encaissement_caution"
                            class="rounded-lg border px-2 py-1 text-xs hover:bg-slate-50"
                            @click="encaisserCaution"
                        >
                            Encaisser
                        </button>
                        <button
                            v-if="selected.statut_caution === 'encaissee'"
                            class="rounded-lg border px-2 py-1 text-xs hover:bg-slate-50"
                            @click="restituerCaution"
                        >
                            Restituer
                        </button>
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-indigo-200 hover:shadow-md">
                    <div class="text-xs text-slate-500">Dates</div>
                    <div class="mt-2 space-y-1 text-sm">
                        <div>
                            <span class="text-slate-400">Créée :</span>
                            <span class="font-medium">{{ selected.created_at ? new Date(selected.created_at).toLocaleString('fr-FR') : '—' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400">Validée :</span>
                            <span class="font-medium">{{
                                selected.date_validation ? new Date(selected.date_validation).toLocaleString('fr-FR') : '—'
                            }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400">Fin prévue :</span>
                            <span class="font-medium">{{
                                selected.date_fin_prevue ? new Date(selected.date_fin_prevue).toLocaleString('fr-FR') : '—'
                            }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:border-indigo-200 hover:shadow-md">
                <h3 class="mb-3 font-semibold">Documents générés</h3>
                <div class="grid gap-3 text-sm md:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-xl bg-slate-50 p-3">
                        <div class="text-xs text-slate-500">Proforma</div>
                        <div class="font-medium break-all">{{ selected.proforma?.code_proforma || '—' }}</div>
                        <div class="text-xs" :class="selected.proforma?.statut === 'validee' ? 'text-emerald-600' : 'text-amber-600'">
                            {{ selected.proforma?.statut || 'Non générée' }}
                        </div>
                        <div v-if="selected.proforma?.id" class="mt-2 flex gap-2">
                            <a
                                :href="`/proforma/${selected.proforma.id}/imprimer`"
                                target="_blank"
                                class="rounded-lg border px-2 py-1 text-xs hover:bg-white"
                                >Visualiser / PDF</a
                            >
                        </div>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <div class="text-xs text-slate-500">Facture</div>
                        <div class="font-medium break-all">{{ selected.facture?.code_facture || '—' }}</div>
                        <div class="text-xs" :class="selected.facture?.statut === 'validee' ? 'text-emerald-600' : 'text-amber-600'">
                            {{ selected.facture?.statut || 'Non générée' }}
                        </div>
                        <div v-if="selected.facture?.id" class="mt-2 flex gap-2">
                            <a
                                :href="`/api/new-factures/${selected.facture.id}/pdf`"
                                target="_blank"
                                class="rounded-lg border px-2 py-1 text-xs hover:bg-white"
                                >Visualiser / PDF</a
                            >
                        </div>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <div class="text-xs text-slate-500">Bon de sortie (BS)</div>
                        <div class="font-medium break-all">{{ selected.sorties_stock?.[0]?.numero || '—' }}</div>
                        <div class="text-xs text-slate-500">{{ selected.sorties_stock?.[0]?.statut || 'Généré à la validation' }}</div>
                        <div v-if="selected.sorties_stock?.[0]?.id" class="mt-2 flex gap-2">
                            <a
                                :href="`/sorties-stock/${selected.sorties_stock[0].id}/pdf`"
                                target="_blank"
                                class="rounded-lg border px-2 py-1 text-xs hover:bg-white"
                                >Visualiser / PDF</a
                            >
                        </div>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <div class="text-xs text-slate-500">BL / BC</div>
                        <div class="font-medium break-all">
                            {{ selected.bordereau_livraison?.numero_bordereau || '—' }} / {{ selected.bon_commande?.code_bon_commande || '—' }}
                        </div>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <a
                                v-if="selected.bordereau_livraison?.id"
                                :href="`/bordereaux-livraison/${selected.bordereau_livraison.id}/pdf`"
                                target="_blank"
                                class="rounded-lg border px-2 py-1 text-xs hover:bg-white"
                                >BL PDF</a
                            >
                            <a
                                v-if="selected.bon_commande?.id"
                                :href="`/api/bons-commande/${selected.bon_commande.id}/pdf`"
                                target="_blank"
                                class="rounded-lg border px-2 py-1 text-xs hover:bg-white"
                                >BC PDF</a
                            >
                            <span v-if="!selected.bordereau_livraison?.id && !selected.bon_commande?.id" class="text-xs text-slate-500"
                                >Générables à la demande</span
                            >
                        </div>
                    </div>
                </div>

                <div v-if="selected.facture" class="mt-4 rounded-xl border border-amber-100 bg-amber-50/40 p-4">
                    <h4 class="font-medium text-slate-800">Évolution de la créance</h4>
                    <div class="mt-3 grid gap-3 text-sm md:grid-cols-4">
                        <div>
                            <div class="text-xs text-slate-500">Montant TTC</div>
                            <div class="font-semibold">{{ fmt(selected.facture.montant_ttc || selected.facture.total_ttc) }} FCFA</div>
                        </div>
                        <div>
                            <div class="text-xs text-slate-500">Payé</div>
                            <div class="font-semibold text-emerald-700">
                                {{ fmt((selected.facture.paiements || []).reduce((s: any, p: any) => s + Number(p.montant || 0), 0)) }} FCFA
                            </div>
                        </div>
                        <div>
                            <div class="text-xs text-slate-500">Reste à payer</div>
                            <div class="font-semibold text-rose-700">
                                {{
                                    fmt(
                                        Math.max(
                                            0,
                                            Number(selected.facture.montant_ttc || selected.facture.total_ttc || 0) -
                                                (selected.facture.paiements || []).reduce((s: any, p: any) => s + Number(p.montant || 0), 0),
                                        ),
                                    )
                                }}
                                FCFA
                            </div>
                        </div>
                        <div>
                            <div class="text-xs text-slate-500">Échéance</div>
                            <div class="font-semibold">
                                {{ selected.facture.date_echeance ? new Date(selected.facture.date_echeance).toLocaleDateString('fr-FR') : '—' }}
                            </div>
                        </div>
                    </div>
                    <div v-if="selected.facture.paiements?.length" class="mt-3 overflow-x-auto">
                        <table class="min-w-full text-xs">
                            <thead>
                                <tr class="text-left text-slate-500">
                                    <th class="py-1 pr-3">Date</th>
                                    <th class="py-1 pr-3">Montant</th>
                                    <th class="py-1 pr-3">Mode</th>
                                    <th class="py-1">Utilisateur</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="p in selected.facture.paiements" :key="p.id" class="border-t border-amber-100">
                                    <td class="py-1 pr-3">{{ p.date_paiement ? new Date(p.date_paiement).toLocaleDateString('fr-FR') : '—' }}</td>
                                    <td class="py-1 pr-3 font-medium">{{ fmt(p.montant) }} FCFA</td>
                                    <td class="py-1 pr-3">{{ p.mode_paiement?.libelle || p.mode_paiement || '—' }}</td>
                                    <td class="py-1">{{ p.utilisateur?.name || p.utilisateur?.nom || '—' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="mt-3 text-xs text-slate-500">Aucun paiement enregistré pour cette facture.</div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:border-indigo-200 hover:shadow-md">
                <h3 class="mb-3 font-semibold">Lignes</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-3 py-2 text-left">Article</th>
                                <th class="px-3 py-2">Type</th>
                                <th class="px-3 py-2">Qté</th>
                                <th class="px-3 py-2">Retour OK</th>
                                <th class="px-3 py-2">Endommagé</th>
                                <th class="px-3 py-2">Perdu</th>
                                <th class="px-3 py-2">Statut retour</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="l in selected.lignes" :key="l.id" class="border-t">
                                <td class="px-3 py-2">{{ l.nom }}</td>
                                <td class="px-3 py-2 text-center">{{ l.type_article_location }}</td>
                                <td class="px-3 py-2 text-center">{{ l.quantite }}</td>
                                <td class="px-3 py-2 text-center">{{ l.qte_retournee_ok }}</td>
                                <td class="px-3 py-2 text-center">{{ l.qte_endommagee }}</td>
                                <td class="px-3 py-2 text-center">{{ l.qte_perdue }}</td>
                                <td class="px-3 py-2 text-center">{{ l.statut_retour }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:border-indigo-200 hover:shadow-md">
                    <h3 class="mb-3 font-semibold">Prolongations / Avenants</h3>
                    <div v-if="!selected.prolongations?.length" class="text-sm text-slate-500">Aucune prolongation.</div>
                    <div v-for="p in selected.prolongations" :key="p.id" class="mb-3 overflow-hidden rounded-xl border border-slate-200 text-sm">
                        <div class="flex items-start justify-between gap-2 bg-slate-50/80 px-3 py-2.5">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-semibold break-all text-slate-800">{{ p.code_prolongation }}</span>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                        :class="p.type === 'avenant' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'"
                                        >{{ p.type === 'avenant' ? 'Avenant' : 'Prorogation' }}</span
                                    >
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                        :class="
                                            p.statut === 'validee'
                                                ? 'bg-emerald-100 text-emerald-700'
                                                : 'bg-amber-100 text-amber-700'
                                        "
                                    >
                                        {{ p.statut === 'validee' ? 'Appliquée' : 'En attente' }}
                                    </span>
                                    <span v-if="p.statut === 'validee' && p.date_validation" class="text-[10px] text-slate-400">
                                        le {{ formatDateHeure(p.date_validation) }}
                                    </span>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">{{ p.motif || '—' }}</p>
                            </div>
                            <span v-if="p.type === 'prorogation'" class="shrink-0 rounded-full bg-indigo-50 px-2 py-1 text-xs font-semibold text-indigo-700">
                                +{{ p.jours_prolongation }} j
                            </span>
                        </div>
                        <div class="px-3 py-3">
                            <div class="grid grid-cols-2 gap-2">
                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2">
                                    <div class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Fin avant</div>
                                    <div class="mt-0.5 text-xs font-semibold text-slate-700">{{ formatDateHeure(p.date_fin_avant) }}</div>
                                </div>
                                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-2">
                                    <div class="text-[10px] font-semibold tracking-wider text-emerald-500 uppercase">Fin après</div>
                                    <div class="mt-0.5 text-xs font-semibold text-emerald-700">{{ formatDateHeure(p.date_fin_apres) }}</div>
                                </div>
                            </div>
                            <div v-if="p.lignes?.length" class="mt-2 text-xs text-slate-600">
                                Articles ajoutés :
                                <span v-for="(l, i) in p.lignes" :key="l.id"
                                    >{{ l.nom }} ({{ l.quantite }})<span v-if="i < p.lignes.length - 1">, </span></span
                                >
                            </div>
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2.5">
                                <div v-if="p.impact_financier" class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-slate-500">
                                        Montant de base : <strong class="text-slate-700">{{ fmt(prolongationAncien(p)) }} FCFA</strong>
                                    </span>
                                    <svg class="h-4 w-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                    </svg>
                                    <span class="rounded-lg border border-amber-200 bg-amber-50 px-2 py-1 text-amber-600">
                                        Impact financier : <strong class="text-amber-700">+{{ fmt(p.montant_ttc) }} FCFA</strong>
                                    </span>
                                    <svg class="h-4 w-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-5-5l5 5-5 5" />
                                    </svg>
                                    <span class="rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-1 text-emerald-600">
                                        Nouveau montant <span class="text-[10px] text-emerald-500">(devient la base)</span> :
                                        <strong class="text-emerald-700">{{ fmt(prolongationNouveau(p)) }} FCFA</strong>
                                    </span>
                                </div>
                                <div v-else class="text-xs text-slate-500">Impact financier : Non</div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button
                                        v-if="p.statut !== 'validee' && can('location.extension.create', 'location.action')"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50"
                                        @click="openEditProlongation(p)"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                            />
                                        </svg>
                                        Modifier
                                    </button>
                                    <button
                                        v-if="p.statut !== 'validee' && can('location.extension.create', 'location.action')"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm shadow-emerald-200 transition hover:bg-emerald-700"
                                        @click="appliquerProlongation(p)"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        Appliquer
                                    </button>
                                    <a
                                        v-if="p.facture_id"
                                        :href="`/api/new-factures/${p.facture_id}/pdf`"
                                        target="_blank"
                                        class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50"
                                        >Facture PDF</a
                                    >
                                    <button
                                        v-else-if="
                                            p.statut === 'validee' &&
                                            p.impact_financier &&
                                            can('location.extension.create', 'location.anomaly.invoice', 'location.action')
                                        "
                                        class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-700"
                                        @click="facturerProlongation(p)"
                                    >
                                        Générer facture
                                    </button>
                                    <span v-if="p.statut !== 'validee'" class="text-[11px] font-medium text-amber-600">En attente d’application</span>
                                    <span v-else-if="p.facture_id" class="text-xs text-emerald-600">Facturé</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:border-indigo-200 hover:shadow-md">
                    <h3 class="mb-3 font-semibold">Retours / Réception</h3>
                    <div v-if="!selected.retours?.length" class="text-sm text-slate-500">Aucun retour.</div>
                    <div v-for="r in selected.retours" :key="r.id" class="mb-3 rounded-xl border p-3 text-sm">
                        <div class="flex items-center justify-between">
                            <div class="font-medium">{{ r.code_retour }}</div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs text-slate-500">{{ r.type_retour }}</span
                                ><button class="rounded border px-2 py-1 text-xs hover:bg-slate-50" @click="pdfRetour(r)">PDF</button>
                            </div>
                        </div>
                        <div class="text-slate-500">{{ r.rapport_reception || '—' }}</div>
                        <div v-if="r.empechement_type" class="mt-1 text-amber-700">
                            Empêchement: {{ r.empechement_type }} ({{ r.jours_prolongation_empechement }} j)<span v-if="r.prolongation_id">
                                — prolongation créée</span
                            >
                        </div>
                        <div class="mt-2 flex items-center justify-between">
                            <span :class="r.has_anomalie ? 'text-rose-600' : 'text-emerald-600'">{{
                                r.has_anomalie ? 'Anomalie signalée' : 'RAS'
                            }}</span
                            ><button
                                v-if="r.has_anomalie && !r.facture_anomalie_id && can('location.anomaly.invoice', 'location.action')"
                                class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs text-rose-700"
                                @click="openAnomalieModal(r)"
                            >
                                Facturer anomalie</button
                            ><span v-else-if="r.facture_anomalie_id" class="text-xs text-emerald-600">Anomalie facturée</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="showRetourModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm">
            <div
                class="entree-modale max-h-[90vh] w-full max-w-5xl overflow-auto rounded-3xl bg-white p-6 shadow-2xl ring-1 shadow-slate-900/10 ring-slate-200/60"
            >
                <div class="mb-4 flex items-start justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Bordereau de retour / réception</h3>
                        <p class="mt-1 text-xs text-slate-500">
                            Les champs marqués <strong class="font-bold text-rose-600">*</strong> sont obligatoires.
                        </p>
                    </div>
                    <button
                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                        @click="showRetourModal = false"
                    >
                        ✕
                    </button>
                </div>
                <div class="mb-4 grid gap-3 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">
                            Date retour <span class="font-normal text-slate-400">(facultatif)</span>
                        </label>
                        <input
                            type="datetime-local"
                            v-model="retourForm.date_retour"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Type de retour <span class="text-rose-500">*</span></label>
                        <select
                            v-model="retourForm.type_retour"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        >
                            <option value="partiel">Partiel</option>
                            <option value="final">Final</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">
                            Empêchement <span class="font-normal text-slate-400">(facultatif)</span>
                        </label>
                        <select
                            v-model="retourForm.empechement_type"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        >
                            <option value="">Aucun</option>
                            <option value="pluie">Pluie</option>
                            <option value="acces">Accès impossible</option>
                            <option value="panne">Panne</option>
                            <option value="autre">Autre</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">
                            Détails empêchement <span class="font-normal text-slate-400">(facultatif)</span>
                        </label>
                        <input
                            v-model="retourForm.empechement_details"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">
                            Jours prolongation <span class="font-normal text-slate-400">(facultatif)</span>
                        </label>
                        <input
                            type="number"
                            min="0"
                            v-model.number="retourForm.jours_prolongation_empechement"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        />
                    </div>
                    <div class="md:col-span-3">
                        <label class="mb-1 block text-xs font-medium text-slate-600">
                            Rapport de réception <span class="font-normal text-slate-400">(facultatif)</span>
                        </label>
                        <textarea
                            v-model="retourForm.rapport_reception"
                            rows="2"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        ></textarea>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs">
                        <thead class="bg-slate-50 text-[10px] font-semibold tracking-wider text-slate-500 uppercase">
                            <tr>
                                <th class="px-2 py-2.5 text-left">Article</th>
                                <th class="px-2 py-2.5 text-center">Attendu</th>
                                <th class="px-2 py-2.5 text-center">Retourné</th>
                                <th class="px-2 py-2.5 text-center">Endommagé</th>
                                <th class="px-2 py-2.5 text-center">Perdu</th>
                                <th class="px-2 py-2.5 text-left">Décision</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="l in retourForm.lignes" :key="l.ligne_location_id" class="border-t">
                                <td class="px-2 py-2">{{ l.nom }}</td>
                                <td class="px-2 py-2">{{ l.qte_attendue }}</td>
                                <td class="px-2 py-2">
                                    <input type="number" min="0" v-model.number="l.qte_retournee" class="w-20 rounded border-slate-200" />
                                </td>
                                <td class="px-2 py-2">
                                    <input type="number" min="0" v-model.number="l.qte_endommagee" class="w-20 rounded border-slate-200" />
                                </td>
                                <td class="px-2 py-2">
                                    <input type="number" min="0" v-model.number="l.qte_perdue" class="w-20 rounded border-slate-200" />
                                </td>
                                <td class="px-2 py-2">
                                    <select v-model="l.decision" class="rounded border-slate-200">
                                        <option value="reintegrer_stock">Réintégrer stock</option>
                                        <option value="reparer">À réparer</option>
                                        <option value="facturer">À facturer</option>
                                        <option value="ne_pas_facturer">Ne pas facturer</option>
                                    </select>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="mt-5 flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4">
                    <button
                        class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
                        @click="showRetourModal = false"
                    >
                        Annuler
                    </button>
                    <button
                        class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-700"
                        @click="submitRetour"
                    >
                        Enregistrer le retour
                    </button>
                </div>
            </div>
        </div>

        <div v-if="showProlongationModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm">
            <div
                class="entree-modale flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 shadow-slate-900/10 ring-slate-200/60"
            >
                <div class="relative overflow-hidden border-b border-indigo-700/30 bg-linear-to-r from-indigo-600 via-indigo-600 to-violet-600 px-6 py-5 text-white">
                    <div class="pointer-events-none absolute -top-16 -right-10 h-40 w-40 rounded-full bg-white/10 blur-2xl"></div>
                    <div class="relative flex items-start justify-between gap-4">
                        <div class="flex min-w-0 items-start gap-3.5">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/30">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"
                                    />
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <h3 class="text-lg font-semibold tracking-tight">Prolongation / Avenant</h3>
                                <p class="mt-1 text-xs text-indigo-100">
                                    Les champs marqués <strong class="font-bold text-white">*</strong> sont obligatoires.
                                </p>
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-2.5 py-1 text-xs font-semibold ring-1 ring-white/20"
                                    >
                                        <svg class="h-3.5 w-3.5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5l7 7-5 5-7-7V3z" />
                                        </svg>
                                        {{ selected?.code_location || '—' }}
                                    </span>
                                    <span
                                        v-if="selected?.date_validation"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-xs text-indigo-50 ring-1 ring-white/15"
                                    >
                                        <svg class="h-3.5 w-3.5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        Validée le {{ formatDateHeure(selected.date_validation) }}
                                    </span>
                                    <span
                                        v-if="selected?.date_fin_prevue"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-xs text-indigo-50 ring-1 ring-white/15"
                                    >
                                        <svg class="h-3.5 w-3.5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                            />
                                        </svg>
                                        Fin prévue : {{ formatDateHeure(selected.date_fin_prevue) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <button
                            class="shrink-0 rounded-xl p-2 text-white/80 transition hover:bg-white/15 hover:text-white"
                            aria-label="Fermer"
                            @click="showProlongationModal = false"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="space-y-5 overflow-y-auto px-6 py-5">
                    <section>
                        <div class="mb-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">
                            Type d'opération <span class="text-rose-500">*</span>
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <button
                                type="button"
                                class="rounded-xl border-2 px-4 py-3 text-left transition"
                                :class="
                                    prolongationForm.type === 'prorogation'
                                        ? 'border-indigo-500 bg-indigo-50'
                                        : 'border-slate-200 hover:border-slate-300 hover:bg-slate-50'
                                "
                                @click="prolongationForm.type = 'prorogation'"
                            >
                                <div class="font-semibold" :class="prolongationForm.type === 'prorogation' ? 'text-indigo-700' : 'text-slate-700'">
                                    Prorogation
                                </div>
                                <div class="mt-0.5 text-xs text-slate-500">Étendre la durée du contrat de location.</div>
                            </button>
                            <button
                                type="button"
                                class="rounded-xl border-2 px-4 py-3 text-left transition"
                                :class="
                                    prolongationForm.type === 'avenant'
                                        ? 'border-indigo-500 bg-indigo-50'
                                        : 'border-slate-200 hover:border-slate-300 hover:bg-slate-50'
                                "
                                @click="prolongationForm.type = 'avenant'"
                            >
                                <div class="font-semibold" :class="prolongationForm.type === 'avenant' ? 'text-indigo-700' : 'text-slate-700'">
                                    Avenant
                                </div>
                                <div class="mt-0.5 text-xs text-slate-500">Modifier le contrat, ajouter des articles et/ou prolonger la durée.</div>
                            </button>
                        </div>
                    </section>

                    <section class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div class="text-sm font-semibold text-slate-700">Extension de durée</div>
                            <div class="text-xs text-slate-500">
                                Base de calcul : {{ baseProlongationDate() ? new Date(baseProlongationDate()).toLocaleString('fr-FR') : '—' }} (date
                                de validation / fin prévue)
                            </div>
                        </div>
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600"
                                    >Nombre de jours ajoutés <span class="text-rose-500">*</span></label
                                >
                                <input
                                    type="number"
                                    min="0"
                                    step="0.5"
                                    v-model.number="prolongationForm.jours_prolongation"
                                    class="w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                                <p class="mt-1 text-xs text-slate-400">Modifiez les jours pour recalculer la date de fin.</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">
                                    Nouvelle date de fin prévue <span class="font-normal text-slate-400">(facultatif)</span>
                                </label>
                                <input
                                    type="datetime-local"
                                    v-model="prolongationForm.date_fin_apres"
                                    class="w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                                <p class="mt-1 text-xs text-slate-400">Modifiez la date pour recalculer le nombre de jours.</p>
                            </div>
                        </div>
                        <div class="mt-4 grid gap-2 sm:grid-cols-[1fr_auto_1fr] sm:items-center">
                            <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
                                <div class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Date de fin avant</div>
                                <div class="mt-0.5 text-sm font-semibold text-slate-700">{{ formatDateHeure(baseProlongationDate()) }}</div>
                            </div>
                            <div class="flex items-center justify-center text-slate-300">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-5-5l5 5-5 5" />
                                </svg>
                            </div>
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5">
                                <div class="text-[10px] font-semibold tracking-wider text-emerald-500 uppercase">Date de fin après</div>
                                <div class="mt-0.5 text-sm font-semibold text-emerald-700">
                                    {{ formatDateHeure(prolongationForm.date_fin_apres) }}
                                </div>
                            </div>
                        </div>
                    </section>

                    <section v-if="prolongationForm.type === 'avenant'" class="rounded-xl border border-slate-200 p-4">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="text-sm font-semibold text-slate-700">Articles ajoutés par l'avenant</div>
                                <div class="text-xs text-slate-500">La sortie de stock sera effectuée à l’application de l’avenant.</div>
                            </div>
                            <button
                                type="button"
                                class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-medium text-white hover:bg-indigo-700"
                                @click="addProlongationLigne"
                            >
                                + Ajouter un article
                            </button>
                        </div>
                        <div
                            v-if="!prolongationForm.lignes.length"
                            class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-sm text-slate-500"
                        >
                            Aucun article ajouté. Un avenant peut aussi uniquement prolonger la durée.
                        </div>
                        <div
                            v-for="(l, i) in prolongationForm.lignes"
                            :key="i"
                            class="mb-3 rounded-xl border border-slate-200 bg-white p-3 shadow-sm last:mb-0"
                        >
                            <div class="grid gap-3 md:grid-cols-12">
                                <div class="md:col-span-5">
                                    <label class="mb-1 block text-xs font-medium text-slate-600">Article <span class="text-rose-500">*</span></label>
                                    <input
                                        v-model="l._articleSearch"
                                        type="text"
                                        placeholder="Rechercher un article..."
                                        class="w-full rounded-lg border-slate-200 px-2.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/10"
                                        :class="l.article_id ? '' : 'border-rose-200 bg-rose-50/30'"
                                        @focus="openArticleList(l, $event, selected?.agence_id)"
                                        @input="onArticleSearchInput(l, $event, selected?.agence_id)"
                                        @blur="hideArticleList(l)"
                                    />
                                    <p v-if="l.article_id" class="mt-1 truncate text-[11px] font-medium text-emerald-600">
                                        ✓ {{ l.nom }}
                                    </p>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-slate-600">Quantité <span class="text-rose-500">*</span></label>
                                    <input
                                        type="number"
                                        min="0.001"
                                        step="0.001"
                                        v-model.number="l.quantite"
                                        class="w-full rounded-lg border-slate-200 text-sm"
                                    />
                                </div>
                                <div class="md:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-slate-500">PU HT</label
                                    ><input
                                        type="number"
                                        min="0"
                                        v-model.number="l.prix_unitaire_ht"
                                        class="w-full rounded-lg border-slate-200 text-sm"
                                    />
                                </div>
                                <div class="md:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-slate-500">Type</label
                                    ><select v-model="l.type_article_location" class="w-full rounded-lg border-slate-200 text-sm">
                                        <option value="retournable">Retournable</option>
                                        <option value="consommable">Consommable</option>
                                    </select>
                                </div>
                                <div class="flex items-end md:col-span-1">
                                    <button
                                        type="button"
                                        class="w-full rounded-lg border border-rose-200 px-2 py-2 text-xs font-medium text-rose-600 hover:bg-rose-50"
                                        @click="removeProlongationLigne(i)"
                                    >
                                        Retirer
                                    </button>
                                </div>
                            </div>
                            <div class="mt-2 flex justify-between text-xs text-slate-500">
                                <span>{{ l.type_article_location === 'consommable' ? 'Consommable (non retourné)' : 'Retournable' }}</span
                                ><span
                                    >Total ligne : <strong class="text-slate-700">{{ fmt(l.total_ligne_ttc) }} FCFA TTC</strong></span
                                >
                            </div>
                        </div>
                    </section>

                    <section class="rounded-xl border border-slate-200 p-4">
                        <div class="mb-3 text-sm font-semibold text-slate-700">Impact financier</div>
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Cette opération a-t-elle un impact financier ?</label>
                                <select
                                    v-model="prolongationForm.impact_financier"
                                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                >
                                    <option :value="false">Non — pas de facturation</option>
                                    <option :value="true">Oui — facturation possible</option>
                                </select>
                            </div>
                            <div v-if="prolongationForm.impact_financier" class="rounded-xl bg-indigo-50 p-3 text-sm text-indigo-800">
                                <div class="font-medium">Suggestion automatique</div>
                                <div class="text-lg font-semibold">{{ fmt(prorogationSuggestion) }} FCFA</div>
                                <div v-if="prolongationForm.type === 'prorogation'" class="mt-1 text-xs text-indigo-600">
                                    <button
                                        type="button"
                                        class="underline"
                                        @click="
                                            applyProrogationSuggestion();
                                            prolongationForm._autoMontant = false;
                                        "
                                    >
                                        Appliquer cette suggestion
                                    </button>
                                </div>
                                <div v-else class="mt-1 text-xs text-indigo-600">Calculé depuis les articles ajoutés (modifiable).</div>
                            </div>
                        </div>
                        <div v-if="prolongationForm.impact_financier" class="mt-4 grid gap-3 md:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Montant à ajouter</label>
                                <div class="relative">
                                    <input
                                        type="number"
                                        min="0"
                                        v-model.number="prolongationForm.montant_ttc"
                                        @input="prolongationForm._autoMontant = false"
                                        class="w-full rounded-xl border-slate-200 pr-14 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                    />
                                    <span class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-xs font-medium text-slate-400">FCFA</span>
                                </div>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                                <div class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Montant de base</div>
                                <div class="mt-0.5 text-sm font-semibold text-slate-700">
                                    {{ fmt(prolongationMontantActuel) }} <span class="text-xs font-normal text-slate-400">FCFA</span>
                                </div>
                            </div>
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2">
                                <div class="text-[10px] font-semibold tracking-wider text-emerald-500 uppercase">Nouveau montant (devient la base)</div>
                                <div class="mt-0.5 text-sm font-semibold text-emerald-700">
                                    {{ fmt(prolongationMontantFinal) }} <span class="text-xs font-normal text-emerald-500">FCFA</span>
                                </div>
                            </div>
                        </div>
                        <div v-if="prolongationForm.impact_financier" class="mt-3">
                            <label class="mb-1 block text-xs font-medium text-slate-600">
                                Échéance pour solder la créance <span class="font-normal text-slate-400">(facultatif)</span>
                            </label>
                            <input
                                type="date"
                                v-model="prolongationForm.date_echeance"
                                class="w-full max-w-xs rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            />
                            <p class="mt-1 text-[11px] text-slate-400">
                                Date limite pour payer et solder la créance de cette prolongation/avenant. C’est une créance à part, indépendante de l’échéance
                                de la location. Par défaut : échéance de la location, sinon +30 jours.
                            </p>
                        </div>
                    </section>

                    <section class="rounded-xl border border-slate-200 p-4">
                        <div class="mb-3 text-sm font-semibold text-slate-700">Motif et commentaires</div>
                        <div class="grid gap-4">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600"
                                    >Motif <span class="text-slate-400">(recommandé)</span></label
                                >
                                <textarea
                                    v-model="prolongationForm.motif"
                                    rows="2"
                                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                    placeholder="Ex: Prolongation demandée par le client, ajout de matériel supplémentaire..."
                                ></textarea>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Commentaire interne</label>
                                <input
                                    v-model="prolongationForm.commentaire"
                                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                    placeholder="Note interne optionnelle"
                                />
                            </div>
                        </div>
                    </section>
                </div>

                <div class="flex items-center justify-between gap-3 border-t bg-slate-50 px-6 py-4">
                    <p class="max-w-xs text-xs text-slate-500">
                        La demande sera enregistrée en attente. Vous pourrez l’appliquer plus tard depuis la fiche de la location.
                    </p>
                    <div class="flex gap-2">
                        <button
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                            @click="showProlongationModal = false; editingProlongationId = null"
                        >
                            Annuler
                        </button>
                        <button
                            class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                            @click="submitProlongation"
                        >
                            {{ editingProlongationId ? 'Enregistrer les modifications' : 'Enregistrer la demande' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="terminerModal.show"
            class="fixed inset-0 z-[90] flex items-end justify-center bg-slate-950/60 backdrop-blur-sm sm:items-center sm:p-4"
            @click.self="terminerModal.show = false"
        >
            <div
                class="entree-modale flex max-h-[95vh] w-full max-w-5xl flex-col overflow-hidden rounded-t-3xl bg-slate-50 shadow-2xl ring-1 ring-slate-200/70 sm:rounded-3xl"
            >
                <div class="relative overflow-hidden bg-linear-to-r from-emerald-600 via-emerald-600 to-teal-600 px-5 py-5 text-white">
                    <div class="pointer-events-none absolute -top-16 -right-10 h-40 w-40 rounded-full bg-white/10 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-20 left-1/3 h-36 w-36 rounded-full bg-teal-200/20 blur-3xl"></div>
                    <div class="relative flex items-start justify-between gap-4">
                        <div class="flex items-start gap-3">
                            <span
                                class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/25 backdrop-blur sm:flex"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 100-18 9 9 0 000 18z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-[10px] font-semibold tracking-[0.22em] text-emerald-100 uppercase">Clôture de location</p>
                                <h3 class="mt-0.5 text-xl font-bold tracking-tight sm:text-2xl">Terminer la location</h3>
                                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-emerald-50">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-2.5 py-1 font-semibold ring-1 ring-white/20">
                                        {{ terminerModal.location?.code_location }}
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-200"></span>
                                        {{ terminerModal.location?.client?.nom || terminerModal.location?.client_detail || 'Client comptoir' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <button
                            class="rounded-xl bg-white/10 p-2 text-white/80 transition hover:bg-white/20 hover:text-white"
                            aria-label="Fermer"
                            @click="terminerModal.show = false"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto p-4 sm:p-5">
                    <div
                        class="mb-4 flex items-start gap-2.5 rounded-2xl border border-emerald-100 bg-emerald-50/70 px-4 py-3 text-xs leading-relaxed text-emerald-900"
                    >
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <circle cx="12" cy="12" r="9" />
                            <path stroke-linecap="round" d="M12 11v5m0-8h.01" />
                        </svg>
                        <p>
                            Vérifiez l’état de chaque article puis validez la clôture. Les quantités retournées seront réintégrées au stock.
                            Les champs marqués <strong class="font-bold text-rose-600">*</strong> sont obligatoires.
                        </p>
                    </div>

                    <div class="grid gap-4 lg:grid-cols-3">
                        <div class="lg:col-span-2">
                            <div class="h-full rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <label class="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-slate-700">
                                    Motif de fin <span class="text-rose-500">*</span>
                                </label>
                                <textarea
                                    v-model="terminerModal.motif_fin"
                                    rows="3"
                                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10"
                                    placeholder="Ex. : fin de chantier, retour anticipé, remplacement du matériel…"
                                ></textarea>
                                <p class="mt-1.5 text-[11px] text-slate-400">Ce motif sera visible dans l’historique de la location.</p>
                            </div>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">Date de fin effective</label>
                            <input
                                type="datetime-local"
                                v-model="terminerModal.date_fin_effective"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10"
                            />
                            <p class="mt-1.5 text-[11px] text-slate-400">Par défaut : date et heure actuelles.</p>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                        <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                            <p class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Articles à traiter</p>
                            <p class="mt-1 text-xl font-bold text-slate-900">{{ terminerModal.lignes.length }}</p>
                        </div>
                        <div class="rounded-2xl border border-indigo-100 bg-indigo-50/60 px-4 py-3 shadow-sm">
                            <p class="text-[10px] font-semibold tracking-wider text-indigo-500 uppercase">Quantité restante</p>
                            <p class="mt-1 text-xl font-bold text-indigo-700">{{ fmt(terminerTotaux.restant) }}</p>
                        </div>
                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/60 px-4 py-3 shadow-sm">
                            <p class="text-[10px] font-semibold tracking-wider text-emerald-600 uppercase">Retourné saisi</p>
                            <p class="mt-1 text-xl font-bold text-emerald-700">{{ fmt(terminerTotaux.retourne) }}</p>
                        </div>
                        <div
                            class="rounded-2xl border px-4 py-3 shadow-sm"
                            :class="terminerTotaux.nonTraite > 0 ? 'border-amber-200 bg-amber-50/70' : 'border-slate-200 bg-white'"
                        >
                            <p
                                class="text-[10px] font-semibold tracking-wider uppercase"
                                :class="terminerTotaux.nonTraite > 0 ? 'text-amber-600' : 'text-slate-400'"
                            >
                                Non traité
                            </p>
                            <p class="mt-1 text-xl font-bold" :class="terminerTotaux.nonTraite > 0 ? 'text-amber-700' : 'text-slate-900'">
                                {{ fmt(terminerTotaux.nonTraite) }}
                            </p>
                        </div>
                    </div>

                    <section class="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3.5">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                    </svg>
                                </span>
                                <div>
                                    <h4 class="text-sm font-semibold text-slate-800">État de retour des articles</h4>
                                    <p class="text-[11px] text-slate-400">Renseignez les quantités retournées, endommagées ou perdues.</p>
                                </div>
                            </div>
                            <button
                                v-if="terminerModal.lignes.length"
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100"
                                @click="toutRetournerTerminer"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                Tout marquer retourné
                            </button>
                        </div>

                        <div v-if="!terminerModal.lignes.length" class="px-4 py-10 text-center">
                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V7l-8-4-8 4v6m16 0l-8 4m8-4v4l-8 4m0-8l-8-4m8 4v8" />
                                </svg>
                            </div>
                            <p class="mt-2 text-sm font-semibold text-slate-600">Aucun article retournable</p>
                            <p class="mt-1 text-xs text-slate-400">Cette location ne contient aucun article à restituer.</p>
                        </div>

                        <template v-else>
                            <div
                                class="hidden border-b border-slate-100 bg-slate-50/80 px-4 py-2 text-[10px] font-semibold tracking-wider text-slate-400 uppercase lg:grid lg:grid-cols-[minmax(0,1.7fr)_repeat(3,minmax(0,0.7fr))_140px_minmax(0,1.2fr)] lg:gap-3"
                            >
                                <span>Article</span>
                                <span>Retourné</span>
                                <span>Endommagé</span>
                                <span>Perdu</span>
                                <span>État</span>
                                <span>Remarque</span>
                            </div>
                            <div class="divide-y divide-slate-100">
                                <div
                                    v-for="l in terminerModal.lignes"
                                    :key="l.ligne_location_id"
                                    class="grid gap-3 px-4 py-3.5 transition hover:bg-slate-50/60 lg:grid-cols-[minmax(0,1.7fr)_repeat(3,minmax(0,0.7fr))_140px_minmax(0,1.2fr)] lg:items-start"
                                >
                                    <div class="min-w-0 lg:pt-1">
                                        <p class="truncate text-sm font-semibold text-slate-800">{{ l.nom }}</p>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[10px]">
                                            <span class="rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-600">Loué {{ fmt(l.quantite) }}</span>
                                            <span class="rounded-full bg-sky-50 px-2 py-0.5 font-medium text-sky-700">Déjà {{ fmt(l.deja_retourne) }}</span>
                                            <span class="rounded-full bg-indigo-50 px-2 py-0.5 font-medium text-indigo-700">Restant {{ fmt(l.restant) }}</span>
                                        </div>
                                        <p
                                            v-if="
                                                Number(l.qte_retournee || 0) + Number(l.qte_endommagee || 0) + Number(l.qte_perdue || 0) >
                                                Number(l.restant || 0)
                                            "
                                            class="mt-1 text-[10px] font-semibold text-amber-600"
                                        >
                                            Les quantités saisies dépassent le restant.
                                        </p>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-[10px] font-semibold tracking-wide text-slate-400 uppercase lg:hidden">Retourné</label>
                                        <input
                                            type="number"
                                            min="0"
                                            v-model.number="l.qte_retournee"
                                            class="w-full rounded-lg border-slate-200 bg-white px-2.5 py-2 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-[10px] font-semibold tracking-wide text-slate-400 uppercase lg:hidden">Endommagé</label>
                                        <input
                                            type="number"
                                            min="0"
                                            v-model.number="l.qte_endommagee"
                                            class="w-full rounded-lg border-slate-200 bg-white px-2.5 py-2 text-sm shadow-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-[10px] font-semibold tracking-wide text-slate-400 uppercase lg:hidden">Perdu</label>
                                        <input
                                            type="number"
                                            min="0"
                                            v-model.number="l.qte_perdue"
                                            class="w-full rounded-lg border-slate-200 bg-white px-2.5 py-2 text-sm shadow-sm focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-[10px] font-semibold tracking-wide text-slate-400 uppercase lg:hidden">État</label>
                                        <select
                                            v-model="l.etat"
                                            class="w-full rounded-lg border-slate-200 bg-white px-2.5 py-2 text-xs shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                        >
                                            <option value="ok">OK</option>
                                            <option value="endommage">Endommagé</option>
                                            <option value="perdu">Perdu</option>
                                            <option value="non_retourne">Non retourné</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-[10px] font-semibold tracking-wide text-slate-400 uppercase lg:hidden">Remarque</label>
                                        <input
                                            v-model="l.commentaire"
                                            class="w-full rounded-lg border-slate-200 bg-white px-2.5 py-2 text-xs shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                            placeholder="Remarque..."
                                        />
                                    </div>
                                </div>
                            </div>
                        </template>
                    </section>

                    <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <label class="mb-1.5 flex items-center gap-2 text-xs font-semibold text-slate-700">
                            <svg class="h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Remarque globale / rapport de réception
                        </label>
                        <textarea
                            v-model="terminerModal.rapport_global"
                            rows="3"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10"
                            placeholder="État général du matériel, observations, réserves éventuelles…"
                        ></textarea>
                    </div>
                </div>

                <div
                    class="flex flex-col gap-3 border-t border-slate-200 bg-white px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5"
                >
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                        <span>
                            Non traité :
                            <strong :class="terminerTotaux.nonTraite > 0 ? 'text-amber-600' : 'text-emerald-600'">
                                {{ fmt(terminerTotaux.nonTraite) }}
                            </strong>
                        </span>
                        <span>
                            Retourné : <strong class="text-emerald-600">{{ fmt(terminerTotaux.retourne) }}</strong>
                        </span>
                        <span v-if="!String(terminerModal.motif_fin || '').trim()" class="font-medium text-amber-600">Motif obligatoire</span>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
                            :disabled="terminerModal.processing"
                            @click="terminerModal.show = false"
                        >
                            Annuler
                        </button>
                        <button
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-emerald-200 transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="!terminerPeutCloturer"
                            @click="submitTerminer"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            {{ terminerModal.processing ? 'Traitement...' : 'Clôturer la location' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="showAnomalieModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm">
            <div class="entree-modale w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl ring-1 shadow-slate-900/10 ring-slate-200/60">
                <div class="mb-4 flex items-start justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <h3 class="text-lg font-semibold text-rose-700">Facturer anomalie</h3>
                        <p class="mt-1 text-xs text-slate-500">
                            Les champs marqués <strong class="font-bold text-rose-600">*</strong> sont obligatoires.
                        </p>
                    </div>
                    <button
                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                        @click="showAnomalieModal = false"
                    >
                        ✕
                    </button>
                </div>
                <div class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Montant HT <span class="text-rose-500">*</span></label>
                        <input
                            type="number"
                            min="0"
                            v-model.number="anomalieForm.montant_ht"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">
                            Montant TVA <span class="font-normal text-slate-400">(facultatif)</span>
                        </label>
                        <input
                            type="number"
                            min="0"
                            v-model.number="anomalieForm.montant_tva"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Montant TTC <span class="text-rose-500">*</span></label>
                        <input
                            type="number"
                            min="0"
                            v-model.number="anomalieForm.montant_ttc"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">
                            Description <span class="font-normal text-slate-400">(facultatif)</span>
                        </label>
                        <textarea
                            v-model="anomalieForm.description"
                            rows="3"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        ></textarea>
                    </div>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button class="rounded-xl border px-4 py-2 text-sm" @click="showAnomalieModal = false">Annuler</button
                    ><button class="rounded-xl bg-rose-600 px-4 py-2 text-sm text-white" @click="submitAnomalie">Générer facture anomalie</button>
                </div>
            </div>
        </div>

        <div v-if="showValidationModal" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm">
            <div class="entree-modale w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl ring-1 shadow-slate-900/10 ring-slate-200/60">
                <div class="mb-4 flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-rose-700">Champs manquants ou invalides</h3>
                        <p class="text-sm text-slate-500">Veuillez corriger les éléments suivants avant d’enregistrer.</p>
                    </div>
                    <button class="text-slate-400 hover:text-slate-600" @click="showValidationModal = false">✕</button>
                </div>
                <ul class="space-y-2 rounded-xl border border-rose-100 bg-rose-50 p-4 text-sm text-rose-700">
                    <li v-for="(err, i) in validationErrors" :key="i" class="flex gap-2">
                        <span class="mt-0.5">•</span><span>{{ err }}</span>
                    </li>
                </ul>
                <div class="mt-5 flex justify-end">
                    <button
                        class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-medium text-white hover:bg-rose-700"
                        @click="showValidationModal = false"
                    >
                        Compris
                    </button>
                </div>
            </div>
        </div>

        <div v-if="showSaveConfirmModal" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm">
            <div class="entree-modale w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl ring-1 shadow-slate-900/10 ring-slate-200/60">
                <h3 class="text-lg font-semibold text-slate-800">Confirmer l’enregistrement</h3>
                <p class="mt-2 text-sm text-slate-600">
                    {{ editingId ? 'Voulez-vous enregistrer les modifications de cette location ?' : 'Voulez-vous enregistrer cette location ?' }}
                </p>
                <div class="mt-6 flex justify-end gap-2">
                    <button class="rounded-xl border px-4 py-2 text-sm hover:bg-slate-50" @click="showSaveConfirmModal = false">Annuler</button>
                    <button
                        class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                        @click="confirmSaveLocation"
                    >
                        Confirmer
                    </button>
                </div>
            </div>
        </div>

        <div v-if="confirmAction.show" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm">
            <div class="entree-modale w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl ring-1 shadow-slate-900/10 ring-slate-200/60">
                <h3 class="text-lg font-semibold text-slate-800">{{ confirmAction.title }}</h3>
                <p class="mt-2 text-sm text-slate-600">{{ confirmAction.message }}</p>
                <ul v-if="confirmAction.details?.length" class="mt-4 space-y-2 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">
                    <li v-for="(d, i) in confirmAction.details" :key="i" class="flex gap-2">
                        <span class="text-slate-400">•</span><span>{{ d }}</span>
                    </li>
                </ul>
                <div class="mt-6 flex justify-end gap-2">
                    <button
                        class="rounded-xl border px-4 py-2 text-sm hover:bg-slate-50"
                        :disabled="confirmAction.processing"
                        @click="confirmAction.show = false"
                    >
                        Annuler
                    </button>
                    <button
                        class="rounded-xl px-4 py-2 text-sm font-medium text-white disabled:opacity-60"
                        :class="confirmAction.confirmClass"
                        :disabled="confirmAction.processing"
                        @click="runConfirmAction"
                    >
                        {{ confirmAction.processing ? 'Traitement...' : confirmAction.confirmLabel }}
                    </button>
                </div>
            </div>
        </div>

        <div v-if="annulationModal.show" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm">
            <div class="entree-modale w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl ring-1 shadow-slate-900/10 ring-slate-200/60">
                <h3 class="text-lg font-semibold text-rose-700">Annuler la location</h3>
                <p class="mt-2 text-sm text-slate-600">
                    Vous êtes sur le point d’annuler <span class="font-medium">{{ annulationModal.location?.code_location }}</span
                    >.
                </p>
                <div class="mt-4">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Motif d’annulation</label>
                    <textarea
                        v-model="annulationModal.motif"
                        rows="3"
                        class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        placeholder="Indiquez le motif..."
                    ></textarea>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button
                        class="rounded-xl border px-4 py-2 text-sm hover:bg-slate-50"
                        :disabled="annulationModal.processing"
                        @click="annulationModal.show = false"
                    >
                        Fermer
                    </button>
                    <button
                        class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-medium text-white hover:bg-rose-700 disabled:opacity-60"
                        :disabled="annulationModal.processing"
                        @click="confirmAnnulation"
                    >
                        {{ annulationModal.processing ? 'Annulation...' : 'Confirmer l’annulation' }}
                    </button>
                </div>
            </div>
        </div>

        <div v-if="restitutionModal.show" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm">
            <div class="entree-modale w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl ring-1 shadow-slate-900/10 ring-slate-200/60">
                <h3 class="text-lg font-semibold text-slate-800">Restituer la caution</h3>
                <p class="mt-2 text-sm text-slate-600">
                    Location <span class="font-medium">{{ restitutionModal.location?.code_location }}</span> — caution:
                    {{ fmt(restitutionModal.location?.montant_caution) }} FCFA.
                </p>
                <div class="mt-4 grid gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Montant retenu (0 si restitution totale)</label>
                        <input
                            type="number"
                            min="0"
                            v-model.number="restitutionModal.montant_retenu"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        />
                    </div>
                    <div v-if="Number(restitutionModal.montant_retenu) > 0">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Motif de la retenue</label>
                        <textarea
                            v-model="restitutionModal.motif"
                            rows="2"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            placeholder="Motif..."
                        ></textarea>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button
                        class="rounded-xl border px-4 py-2 text-sm hover:bg-slate-50"
                        :disabled="restitutionModal.processing"
                        @click="restitutionModal.show = false"
                    >
                        Annuler
                    </button>
                    <button
                        class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-60"
                        :disabled="restitutionModal.processing"
                        @click="confirmRestitutionCaution"
                    >
                        {{ restitutionModal.processing ? 'Traitement...' : 'Confirmer la restitution' }}
                    </button>
                </div>
            </div>
        </div>

        <div v-if="docModal.show" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm">
            <div class="entree-modale w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl ring-1 shadow-slate-900/10 ring-slate-200/60">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-800">{{ docModal.title }} généré(e)</h3>
                        <p class="mt-1 text-sm text-slate-500">Le document a été créé avec succès.</p>
                    </div>
                    <button class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" @click="docModal.show = false">✕</button>
                </div>
                <div class="mt-4 rounded-xl border bg-slate-50 p-4">
                    <div class="text-xs tracking-wide text-slate-500 uppercase">Numéro du document</div>
                    <div class="mt-1 text-base font-semibold break-all text-slate-800">{{ docModal.code }}</div>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button class="rounded-xl border px-4 py-2 text-sm hover:bg-slate-50" @click="docModal.show = false">Fermer</button>
                    <a
                        v-if="docModal.url"
                        :href="docModal.url"
                        target="_blank"
                        class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                        >Visualiser / Télécharger</a
                    >
                </div>
            </div>
        </div>

        <div
            v-if="toast.show"
            class="fixed top-4 right-4 z-[1200] max-w-sm rounded-xl px-4 py-3 text-sm font-medium shadow-lg"
            :class="
                toast.type === 'success'
                    ? 'bg-emerald-600 text-white'
                    : toast.type === 'warning'
                      ? 'bg-amber-500 text-white'
                      : 'bg-rose-600 text-white'
            "
        >
            {{ toast.message }}
        </div>

        <Teleport to="body">
            <div
                v-if="articleDropdown.line && articleDropdown.line._showArticleList"
                class="fixed z-[1100] max-h-64 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-2xl shadow-slate-900/10"
                :style="{ top: `${articleDropdown.top}px`, left: `${articleDropdown.left}px`, width: `${articleDropdown.width}px` }"
            >
                <button
                    v-for="a in filteredArticlesForLine(articleDropdown.line)"
                    :key="a.id"
                    type="button"
                    class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left transition hover:bg-indigo-50"
                    @mousedown.prevent="selectArticle(articleDropdown.line, a)"
                >
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-xs font-semibold text-slate-800">{{ a.nom }}</span>
                        <span v-if="a.code" class="mt-0.5 block truncate text-[10px] font-medium tracking-wide text-slate-400 uppercase">
                            {{ a.code }}
                        </span>
                    </span>
                    <span class="shrink-0 rounded-md bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">
                        {{ fmt(a.stock_actuel) }}
                    </span>
                </button>
                <div v-if="filteredArticlesForLine(articleDropdown.line).length === 0" class="px-3 py-2 text-xs text-slate-400">
                    Aucun article trouvé
                </div>
            </div>
        </Teleport>

        <Teleport to="body">
            <div
                v-if="openActionMenu !== null"
                class="fixed z-[1100] w-56 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl"
                :style="{ top: `${actionMenuPos.top}px`, left: `${actionMenuPos.left}px` }"
                @click.stop
            >
                <template v-if="locationMenu">
                    <div class="px-3 py-2">
                        <p class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Actions</p>
                        <p class="truncate text-xs font-semibold text-slate-700">{{ locationMenu.code_location }}</p>
                    </div>
                    <div class="my-1 h-px bg-slate-100"></div>
                    <button
                        v-if="can('location.view', 'location.action', 'location.create')"
                        class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm text-slate-700 transition hover:bg-slate-50"
                        @click="handleMenuAction('voir')"
                    >
                        <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        Voir le détail
                    </button>
                    <button
                        v-if="!locationMenu.date_validation && can('location.create', 'location.action')"
                        class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm text-slate-700 transition hover:bg-slate-50"
                        @click="handleMenuAction('modifier')"
                    >
                        <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z" />
                        </svg>
                        Modifier
                    </button>
                    <button
                        v-if="!locationMenu.date_validation && locationMenu.statut !== 'annulee' && can('location.validate', 'location.action')"
                        class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm text-indigo-600 transition hover:bg-indigo-50"
                        @click="handleMenuAction('valider')"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        Valider
                    </button>
                    <button
                        v-if="can('location.create', 'location.action')"
                        class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm text-slate-700 transition hover:bg-slate-50"
                        @click="handleMenuAction('cloner')"
                    >
                        <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <rect x="9" y="9" width="11" height="11" rx="2" />
                            <path stroke-linecap="round" d="M5 15V6a2 2 0 012-2h9" />
                        </svg>
                        Dupliquer
                    </button>
                    <button
                        v-if="!locationMenu.date_validation && locationMenu.statut !== 'annulee' && can('location.cancel', 'location.action')"
                        class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm text-amber-600 transition hover:bg-amber-50"
                        @click="handleMenuAction('annuler')"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <circle cx="12" cy="12" r="9" />
                            <path stroke-linecap="round" d="M9 9l6 6m0-6l-6 6" />
                        </svg>
                        Annuler la location
                    </button>
                    <template v-if="estMasquee(locationMenu)">
                        <div class="my-1 h-px bg-slate-100"></div>
                        <button
                            class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm text-emerald-600 transition hover:bg-emerald-50"
                            @click="handleMenuAction('reafficher')"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v6h6M20 20v-6h-6M5.6 15a8 8 0 0012.8 2.2M18.4 9A8 8 0 005.6 6.8" />
                            </svg>
                            Réafficher
                        </button>
                    </template>
                    <div class="my-1 h-px bg-slate-100"></div>
                    <template v-if="can('location.create', 'location.action')">
                        <button
                            v-if="estSupprimable(locationMenu)"
                            class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm font-medium text-rose-600 transition hover:bg-rose-50"
                            @click="handleMenuAction('supprimer')"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M9 7V5a1 1 0 011-1h4a1 1 0 011 1v2m-8 0l1 13h8l1-13M10 11v6M14 11v6" />
                            </svg>
                            Supprimer
                        </button>
                        <div v-else class="px-3 py-2">
                            <div class="flex items-center gap-2 text-xs font-medium text-slate-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9L2.4 18a2 2 0 001.7 3h15.8a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z" />
                                </svg>
                                Location en cours : suppression impossible
                            </div>
                        </div>
                    </template>
                </template>
            </div>
        </Teleport>
    </div>
</template>

<style scoped>
@keyframes entree-modale {
    from {
        opacity: 0;
        transform: translateY(10px) scale(0.985);
    }

    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.entree-modale {
    animation: entree-modale 180ms ease-out;
}

@media (prefers-reduced-motion: reduce) {
    .entree-modale {
        animation: none;
    }
}
</style>
