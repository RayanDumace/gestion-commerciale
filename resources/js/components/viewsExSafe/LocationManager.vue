<script setup lang="ts">
import { usePermissions } from '@/composables/usePermissions';
import axiosInstance from '@/lib/axios';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';

const { hasPermission, loadUserPermissions } = usePermissions();
const can = (...perms: string[]) => perms.some((p) => hasPermission(p));

type Option = { id: number; nom?: string; prenom?: string; code?: string; [k: string]: any };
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
const formData = ref<any>({ clients: [], agences: [], commerciaux: [], vendeurs: [], modes_paiement: [], villes: [], articles: [] });
const showForm = ref(false);
const showDetail = ref(false);
const editingId = ref<number | null>(null);
const selected = ref<any | null>(null);
const filters = reactive({ search: '', statut: '', date_debut: '', date_fin: '' });
const openActionMenu = ref<number | null>(null);
const actionMenuPos = reactive({ top: 0, left: 0 });
let searchTimer: any = null;
const clientSearch = ref('');
const showClientSuggestions = ref(false);
const showRetourModal = ref(false);
const showProlongationModal = ref(false);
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
    duree_valeur: 1,
    duree_unite: 'jour',
    lieu_nom: '',
    adresse_location: '',
    ville_id: '',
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
        _search: '',
    };
}
function addProlongationLigne() {
    prolongationForm.lignes.push(emptyProlongationLigne());
}
function removeProlongationLigne(i: number) {
    prolongationForm.lignes.splice(i, 1);
}
function selectProlongationArticle(l: any, a: any) {
    if (!a) {
        l.nom = '';
        return;
    }
    l.article_id = a.id;
    l.nom = a.nom;
    l.unite = a.unite_mesure || a.unite || '';
    l.prix_unitaire_ht = Number(a.prix_vente_ht || a.prix_vente || 0);
    l.taux_tva = Number(a.taux_tva || 0);
    l._search = `${a.code ? a.code + ' - ' : ''}${a.nom}`;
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

function applyProrogationSuggestion() {
    const ht = Math.round(prorogationSuggestion.value);
    const taux = Number(selected.value?.tva || 0);
    prolongationForm.montant_ht = ht;
    prolongationForm.montant_tva = Math.round((ht * taux) / 100);
    prolongationForm.montant_ttc = prolongationForm.montant_ht + prolongationForm.montant_tva;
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
            prolongationForm.montant_ht = Math.round(t.ht);
            prolongationForm.montant_tva = Math.round(t.tva);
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
        ht = Number(form.tarif_journalier_ht || 0) * Math.max(1, Number(form.duree_valeur || 1));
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
                date_debut: filters.date_debut || undefined,
                date_fin: filters.date_fin || undefined,
                page,
                per_page: 10,
            },
        });

        if (identifiantRequete !== derniereRequeteLocations) {
            return;
        }

        locations.value = data.data || data;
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

function toggleActionMenu(id: number, event: MouseEvent) {
    if (openActionMenu.value === id) {
        openActionMenu.value = null;
        return;
    }
    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();
    actionMenuPos.top = rect.bottom + 6;
    actionMenuPos.left = Math.max(8, rect.right - 192);
    openActionMenu.value = id;
}

function closeActionMenu() {
    openActionMenu.value = null;
}

function handleMenuAction(action: 'voir' | 'modifier' | 'valider' | 'annuler') {
    const loc = locations.value.find((l: any) => l.id === openActionMenu.value);
    closeActionMenu();
    if (!loc) return;
    if (action === 'voir') openDetail(loc);
    if (action === 'modifier') openEdit(loc);
    if (action === 'valider') validerLocation(loc);
    if (action === 'annuler') annulerLocation(loc);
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
        duree_valeur: 1,
        duree_unite: 'jour',
        lieu_nom: '',
        adresse_location: '',
        ville_id: '',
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
        _articleSearch: l.article?.code ? `${l.article.code} - ${l.article.nom || l.nom || ''}` : l.nom || '',
        _showArticleList: false,
    }));
    Object.assign(form, JSON.parse(JSON.stringify({ ...loc, lignes })));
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
    form.lignes.push(emptyLigne());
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
    articleDropdown.top = rect.bottom + 4;
    articleDropdown.left = rect.left;
    articleDropdown.width = rect.width;
}

function openArticleList(l: any, event: Event) {
    if (!form.agence_id) return;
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
    l._articleSearch = `${a.code ? a.code + ' - ' : ''}${a.nom}`;
    l._showArticleList = false;
    if (articleDropdown.line === l) articleDropdown.line = null;
}

function onArticleSearchInput(l: any, event: Event) {
    l.article_id = null;
    openArticleList(l, event);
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
    if (!form.mode_facturation) errors.push('Mode de facturation : ce champ est obligatoire.');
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
                const { _articleSearch, _showArticleList, ...rest } = l;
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
    Object.assign(prolongationForm, {
        type: 'prorogation',
        date_fin_apres: '',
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
}

function prolongationPayload() {
    return {
        type: prolongationForm.type,
        date_fin_apres: prolongationForm.date_fin_apres || null,
        jours_prolongation: Number(prolongationForm.jours_prolongation || 0),
        motif: prolongationForm.motif,
        empechement: prolongationForm.empechement,
        impact_financier: !!prolongationForm.impact_financier,
        mode_facturation: prolongationForm.mode_facturation,
        montant_ht: Number(prolongationForm.montant_ht || 0),
        montant_tva: Number(prolongationForm.montant_tva || 0),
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
    const details = [
        `Type : ${isAvenant ? 'Avenant (modification du contrat)' : 'Prorogation (extension de durée)'}`,
        hasExtension
            ? `Extension : ${prolongationForm.jours_prolongation} jour(s)${prolongationForm.date_fin_apres ? ' → nouvelle fin ' + new Date(prolongationForm.date_fin_apres).toLocaleString('fr-FR') : ''}`
            : '',
        isAvenant && hasArticles
            ? `${prolongationForm.lignes.filter((l: any) => l.article_id).length} article(s) ajouté(s) — sortie de stock immédiate.`
            : '',
        `Impact financier : ${prolongationForm.impact_financier ? fmt(prolongationForm.montant_ttc) + ' FCFA' : 'Non'}`,
        prolongationForm.motif ? `Motif : ${prolongationForm.motif}` : '',
    ].filter(Boolean);
    openConfirmAction({
        title: isAvenant ? 'Enregistrer l’avenant' : 'Enregistrer la prorogation',
        message: `Confirmer pour ${loc.code_location} ?`,
        details,
        confirmLabel: 'Enregistrer',
        confirmClass: 'bg-indigo-600 hover:bg-indigo-700',
        onConfirm: async () => {
            try {
                await axiosInstance.post(`/api/locations/${loc.id}/prolongations`, prolongationPayload());
                showProlongationModal.value = false;
                await Promise.all([loadLocations(), loadStats(), openDetail(loc)]);
                showToast(isAvenant ? 'Avenant enregistré avec succès.' : 'Prorogation enregistrée avec succès.', 'success');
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
    <div class="min-h-full bg-slate-50 p-4 md:p-6">
        <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-slate-900">Gestion des locations</h1>
                <p class="text-sm text-slate-500">Contrats, sorties stock, retours, prolongations et facturation.</p>
            </div>
            <button
                v-if="can('location.create', 'location.action')"
                class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-indigo-700"
                @click="openCreate"
            >
                + Nouvelle location
            </button>
        </div>

        <div class="mb-6 grid grid-cols-2 gap-3 xl:grid-cols-5">
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="text-xs text-slate-500">Total</div>
                <div class="mt-1 text-2xl font-semibold">{{ stats.total || 0 }}</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="text-xs text-slate-500">En cours</div>
                <div class="mt-1 text-2xl font-semibold text-indigo-600">{{ stats.en_cours || 0 }}</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="text-xs text-slate-500">Terminées</div>
                <div class="mt-1 text-2xl font-semibold text-emerald-600">{{ stats.terminees || 0 }}</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="text-xs text-slate-500">Annulées</div>
                <div class="mt-1 text-2xl font-semibold text-rose-600">{{ stats.annulees || 0 }}</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="text-xs text-slate-500">Montant TTC</div>
                <div class="mt-1 text-xl font-semibold">{{ fmt(stats.montant_ttc) }} FCFA</div>
            </div>
        </div>

        <div v-if="!showForm && !showDetail" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white p-4 md:p-5">
                <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                    <div class="grid flex-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <div class="xl:col-span-2">
                            <label class="mb-1 block text-xs font-medium tracking-wide text-slate-500 uppercase">Recherche</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M21 21l-4.35-4.35m1.6-5.4a7 7 0 11-14 0 7 7 0 0114 0z"
                                        />
                                    </svg>
                                </span>
                                <input
                                    v-model="filters.search"
                                    placeholder="Code location, client..."
                                    class="w-full rounded-xl border-slate-200 bg-white py-2.5 pr-3 pl-9 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    @input="debouncedLoadLocations"
                                />
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium tracking-wide text-slate-500 uppercase">Statut</label>
                            <select
                                v-model="filters.statut"
                                class="w-full rounded-xl border-slate-200 bg-white py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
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
                            <label class="mb-1 block text-xs font-medium tracking-wide text-slate-500 uppercase">Période</label>
                            <div class="flex gap-2">
                                <input
                                    type="date"
                                    v-model="filters.date_debut"
                                    class="w-full rounded-xl border-slate-200 bg-white py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    @change="loadLocations(1)"
                                />
                                <input
                                    type="date"
                                    v-model="filters.date_fin"
                                    class="w-full rounded-xl border-slate-200 bg-white py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    @change="loadLocations(1)"
                                />
                            </div>
                        </div>
                    </div>
                    <div class="text-xs text-slate-500">{{ pagination.total }} résultat{{ pagination.total > 1 ? 's' : '' }}</div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/80 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">
                            <th class="px-5 py-3.5">Location</th>
                            <th class="px-5 py-3.5">Client</th>
                            <th class="px-5 py-3.5">Période</th>
                            <th class="px-5 py-3.5">Montant</th>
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
                        <tr v-for="loc in locations" :key="loc.id" class="transition-colors hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-900">{{ loc.code_location }}</div>
                                <div class="text-xs text-slate-400">
                                    {{ loc.date_location ? new Date(loc.date_location).toLocaleDateString('fr-FR') : '' }}
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-medium text-slate-700">{{ loc.client?.nom || loc.client_detail || '—' }}</div>
                            </td>
                            <td class="px-5 py-4 text-slate-600">
                                <div class="text-sm">{{ loc.date_debut ? new Date(loc.date_debut).toLocaleDateString('fr-FR') : '—' }}</div>
                                <div class="text-xs text-slate-400">
                                    au {{ loc.date_fin_prevue ? new Date(loc.date_fin_prevue).toLocaleDateString('fr-FR') : '—' }}
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-900">
                                    {{ fmt(loc.montant_ttc) }} <span class="text-xs font-normal text-slate-400">FCFA</span>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span :class="['inline-flex rounded-full px-2.5 py-1 text-xs font-medium', badge(loc.statut)]">{{
                                    statusLabel(loc.statut)
                                }}</span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <button
                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700"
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
                                <div class="text-sm font-medium text-slate-600">Aucune location trouvée</div>
                                <div class="mt-1 text-xs text-slate-400">Ajustez vos filtres ou créez une nouvelle location.</div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
            >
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

        <div v-if="showForm" class="grid gap-6 xl:grid-cols-[1fr_360px]">
            <div class="space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-lg font-semibold">{{ editingId ? 'Modifier la location' : 'Nouvelle location' }}</h2>
                        <button class="text-sm text-slate-500 hover:text-slate-800" @click="showForm = false">Fermer</button>
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-slate-600">Client</label>
                            <div class="mb-2 flex gap-2">
                                <label class="text-sm"><input type="radio" value="client" v-model="form.client_type" /> Client enregistré</label
                                ><label class="text-sm"><input type="radio" value="comptoir" v-model="form.client_type" /> Comptoir</label>
                            </div>
                            <div v-if="form.client_type === 'client'" class="relative">
                                <input
                                    v-model="clientSearch"
                                    @focus="showClientSuggestions = true"
                                    @input="showClientSuggestions = true"
                                    class="w-full rounded-xl border-slate-200 text-sm"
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
                                class="w-full rounded-xl border-slate-200 text-sm"
                                placeholder="Nom du client comptoir"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Agence</label
                            ><select v-model="form.agence_id" class="w-full rounded-xl border-slate-200 text-sm">
                                <option value="">Sélectionner</option>
                                <option v-for="a in formData.agences" :key="a.id" :value="a.id">{{ a.nom }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Mode paiement</label
                            ><select v-model="form.mode_paiement_id" class="w-full rounded-xl border-slate-200 text-sm">
                                <option value="">Sélectionner</option>
                                <option v-for="m in formData.modes_paiement" :key="m.id" :value="m.id">{{ m.nom }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Date début</label
                            ><input type="datetime-local" v-model="form.date_debut" class="w-full rounded-xl border-slate-200 text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Date fin prévue</label
                            ><input type="datetime-local" v-model="form.date_fin_prevue" class="w-full rounded-xl border-slate-200 text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Lieu</label
                            ><input
                                v-model="form.lieu_nom"
                                class="w-full rounded-xl border-slate-200 text-sm"
                                placeholder="Nom du lieu / chantier / événement"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Ville</label
                            ><select v-model="form.ville_id" class="w-full rounded-xl border-slate-200 text-sm">
                                <option value="">Sélectionner</option>
                                <option v-for="v in formData.villes" :key="v.id" :value="v.id">{{ v.nom }}</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-slate-600">Adresse / instructions</label
                            ><textarea v-model="form.adresse_location" class="w-full rounded-xl border-slate-200 text-sm" rows="2"></textarea>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="font-semibold">Articles & facturation</h3>
                        <button class="rounded-lg border px-3 py-1.5 text-sm" @click="addLigne">+ Ligne</button>
                    </div>
                    <div class="mb-4 grid gap-3 md:grid-cols-4">
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Mode facturation</label
                            ><select v-model="form.mode_facturation" class="w-full rounded-xl border-slate-200 text-sm">
                                <option value="par_article">Par article</option>
                                <option value="globale">Globale</option>
                                <option value="journee">Journée</option>
                                <option value="distance">Distance</option>
                                <option value="autre">Autre</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Prorata</label
                            ><select v-model="form.prorata_actif" class="w-full rounded-xl border-slate-200 text-sm">
                                <option :value="false">Non</option>
                                <option :value="true">Oui</option>
                            </select>
                        </div>
                        <div v-if="form.mode_facturation === 'globale'">
                            <label class="mb-1 block text-xs text-slate-500">Tarif global HT</label
                            ><input type="number" v-model.number="form.tarif_global_ht" class="w-full rounded-xl border-slate-200 text-sm" />
                        </div>
                        <div v-if="form.mode_facturation === 'journee'">
                            <label class="mb-1 block text-xs text-slate-500">Tarif journalier HT</label
                            ><input type="number" v-model.number="form.tarif_journalier_ht" class="w-full rounded-xl border-slate-200 text-sm" />
                        </div>
                        <div v-if="form.mode_facturation === 'distance'">
                            <label class="mb-1 block text-xs text-slate-500">Distance (km)</label
                            ><input type="number" v-model.number="form.distance_km" class="w-full rounded-xl border-slate-200 text-sm" />
                        </div>
                        <div v-if="form.mode_facturation === 'distance'">
                            <label class="mb-1 block text-xs text-slate-500">Tarif / km HT</label
                            ><input type="number" v-model.number="form.tarif_distance_ht" class="w-full rounded-xl border-slate-200 text-sm" />
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs">
                            <thead class="bg-slate-50 text-slate-600">
                                <tr>
                                    <th class="px-2 py-2">Article</th>
                                    <th class="px-2 py-2">Type</th>
                                    <th class="px-2 py-2">Qté</th>
                                    <th class="px-2 py-2">Durée</th>
                                    <th class="px-2 py-2">PU HT</th>
                                    <th class="px-2 py-2">TVA</th>
                                    <th class="px-2 py-2">Total HT</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(l, i) in form.lignes" :key="i" class="border-t">
                                    <td class="min-w-64 px-2 py-2">
                                        <div>
                                            <input
                                                v-model="l._articleSearch"
                                                type="text"
                                                :placeholder="form.agence_id ? 'Rechercher un article...' : 'Sélectionnez d’abord une agence'"
                                                class="w-full rounded-lg border-slate-200 text-xs"
                                                :disabled="!form.agence_id"
                                                @focus="openArticleList(l, $event)"
                                                @input="onArticleSearchInput(l, $event)"
                                                @blur="hideArticleList(l)"
                                            />
                                        </div>
                                        <input
                                            v-model="l.nom"
                                            placeholder="Nom article (manuel)"
                                            class="mt-1 w-full rounded-lg border-slate-200 text-xs"
                                        />
                                        <p v-if="!form.agence_id" class="mt-1 text-[11px] text-amber-600">
                                            Choisissez une agence pour voir les quantités disponibles.
                                        </p>
                                    </td>
                                    <td class="px-2 py-2">
                                        <select v-model="l.type_article_location" class="rounded-lg border-slate-200">
                                            <option value="retournable">Retournable</option>
                                            <option value="consommable">Consommable</option>
                                        </select>
                                    </td>
                                    <td class="px-2 py-2">
                                        <input
                                            type="number"
                                            min="0.001"
                                            step="0.001"
                                            v-model.number="l.quantite"
                                            class="w-20 rounded-lg border-slate-200"
                                        />
                                    </td>
                                    <td class="px-2 py-2">
                                        <input
                                            type="number"
                                            min="0"
                                            step="0.5"
                                            v-model.number="l.duree_facturee"
                                            class="w-20 rounded-lg border-slate-200"
                                        />
                                    </td>
                                    <td class="px-2 py-2">
                                        <input type="number" min="0" v-model.number="l.prix_unitaire_ht" class="w-24 rounded-lg border-slate-200" />
                                    </td>
                                    <td class="px-2 py-2">
                                        <input type="number" min="0" v-model.number="l.taux_tva" class="w-20 rounded-lg border-slate-200" />
                                    </td>
                                    <td class="px-2 py-2 font-medium">
                                        {{
                                            fmt(
                                                Number(l.quantite || 0) *
                                                    Number(l.prix_unitaire_ht || 0) *
                                                    Math.max(1, Number(l.duree_facturee || 1)) *
                                                    (1 - Number(l.remise || 0) / 100),
                                            )
                                        }}
                                    </td>
                                    <td class="px-2 py-2"><button class="text-rose-600" @click="removeLigne(i)">Suppr</button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-4 font-semibold">Caution & conditions</h3>
                    <div class="grid gap-4 md:grid-cols-4">
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Acompte</label
                            ><input type="number" v-model.number="form.acompte" class="w-full rounded-xl border-slate-200 text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Caution active</label
                            ><select v-model="form.caution_active" class="w-full rounded-xl border-slate-200 text-sm">
                                <option :value="false">Non</option>
                                <option :value="true">Oui</option>
                            </select>
                        </div>
                        <div v-if="form.caution_active">
                            <label class="mb-1 block text-xs text-slate-500">Montant caution</label
                            ><input type="number" v-model.number="form.montant_caution" class="w-full rounded-xl border-slate-200 text-sm" />
                        </div>
                        <div v-if="form.caution_active">
                            <label class="mb-1 block text-xs text-slate-500">Type caution</label
                            ><select v-model="form.type_caution" class="w-full rounded-xl border-slate-200 text-sm">
                                <option value="">Sélectionner</option>
                                <option value="espece">Espèce</option>
                                <option value="cheque">Chèque</option>
                                <option value="virement">Virement</option>
                                <option value="mobile_money">Mobile money</option>
                                <option value="autre">Autre</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-4">
                        <label class="mb-1 block text-xs text-slate-500">Commentaire</label
                        ><textarea v-model="form.commentaire" rows="2" class="w-full rounded-xl border-slate-200 text-sm"></textarea>
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <div class="sticky top-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-4 font-semibold">Résumé</h3>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Total HT</span><span>{{ fmt(totals.ht) }} FCFA</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">TVA</span><span>{{ fmt(totals.tva) }} FCFA</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Précompte</span><span>{{ fmt(totals.precompte) }} FCFA</span>
                        </div>
                        <div class="flex justify-between border-t pt-2 font-semibold">
                            <span>Total TTC</span><span>{{ fmt(totals.ttc) }} FCFA</span>
                        </div>
                        <div class="flex justify-between text-slate-500">
                            <span>Acompte</span><span>{{ fmt(form.acompte) }} FCFA</span>
                        </div>
                        <div v-if="form.caution_active" class="flex justify-between text-slate-500">
                            <span>Caution</span><span>{{ fmt(form.montant_caution) }} FCFA</span>
                        </div>
                    </div>
                    <div class="mt-5 flex gap-2">
                        <button class="flex-1 rounded-xl border px-4 py-2.5 text-sm" @click="showForm = false">Annuler</button>
                        <button
                            :disabled="saving"
                            class="flex-1 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-60"
                            @click="requestSaveLocation"
                        >
                            {{ saving ? 'Enregistrement...' : 'Enregistrer' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="showDetail && selected" class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <button class="mb-2 text-sm text-indigo-600 hover:underline" @click="showDetail = false">← Retour à la liste</button>
                    <h2 class="text-xl font-semibold">{{ selected.code_location }}</h2>
                    <p class="text-sm text-slate-500">{{ selected.client?.nom || selected.client_detail || 'Client comptoir' }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-if="!selected.date_validation && selected.statut !== 'annulee' && can('location.validate', 'location.action')"
                        class="rounded-xl bg-indigo-600 px-4 py-2 text-sm text-white"
                        @click="validerLocation(selected)"
                    >
                        Valider
                    </button>
                    <button
                        v-if="!selected.date_validation && selected.statut !== 'annulee' && can('location.cancel', 'location.action')"
                        class="rounded-xl border border-rose-200 px-4 py-2 text-sm text-rose-700 hover:bg-rose-50"
                        @click="annulerLocation(selected)"
                    >
                        Annuler
                    </button>
                    <button
                        v-if="!selected.proforma_id && can('location.create', 'location.action')"
                        class="rounded-xl border px-4 py-2 text-sm hover:bg-slate-50"
                        @click="genererDocument('proforma')"
                    >
                        Générer proforma
                    </button>
                    <button
                        v-if="!selected.bon_commande_id && can('location.create', 'location.action')"
                        class="rounded-xl border px-4 py-2 text-sm hover:bg-slate-50"
                        @click="genererDocument('bon-commande')"
                    >
                        Générer BC
                    </button>
                    <button
                        v-if="!selected.bordereau_livraison_id && can('location.create', 'location.action')"
                        class="rounded-xl border px-4 py-2 text-sm hover:bg-slate-50"
                        @click="genererBL"
                    >
                        Générer BL
                    </button>
                    <button
                        v-if="selected.date_validation && can('location.extension.create', 'location.action')"
                        class="rounded-xl border px-4 py-2 text-sm hover:bg-slate-50"
                        @click="openProlongationModal(selected)"
                    >
                        Prolongation / Avenant
                    </button>
                    <button
                        v-if="selected.date_validation && can('location.return.create', 'location.return.action', 'location.action')"
                        class="rounded-xl border px-4 py-2 text-sm hover:bg-slate-50"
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
                        class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700"
                        @click="openTerminerModal(selected)"
                    >
                        Terminer la location
                    </button>
                </div>
            </div>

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
                <div class="rounded-2xl border bg-white p-4">
                    <div class="text-xs text-slate-500">Statut</div>
                    <div class="mt-2">
                        <span :class="['rounded-full px-2.5 py-1 text-xs font-medium', badge(selected.statut)]">{{
                            statusLabel(selected.statut)
                        }}</span>
                    </div>
                </div>
                <div class="rounded-2xl border bg-white p-4">
                    <div class="text-xs text-slate-500">Montant TTC</div>
                    <div class="mt-2 text-lg font-semibold">{{ fmt(selected.montant_ttc) }} FCFA</div>
                </div>
                <div class="rounded-2xl border bg-white p-4">
                    <div class="text-xs text-slate-500">Facture / BS</div>
                    <div class="mt-2 text-sm font-medium">{{ selected.facture?.code_facture || '—' }}</div>
                    <div class="mt-1 text-xs text-slate-500">BS: {{ selected.sorties_stock?.[0]?.numero || '—' }}</div>
                    <div class="mt-1 text-xs text-slate-500">BL: {{ selected.bordereau_livraison?.numero_bordereau || '—' }}</div>
                </div>
                <div class="rounded-2xl border bg-white p-4">
                    <div class="text-xs text-slate-500">Proforma / BC</div>
                    <div class="mt-2 text-sm font-medium">
                        {{ selected.proforma?.code_proforma || '—' }} / {{ selected.bon_commande?.code_bon_commande || '—' }}
                    </div>
                </div>
                <div class="rounded-2xl border bg-white p-4">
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
                <div class="rounded-2xl border bg-white p-4">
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

            <div class="rounded-2xl border bg-white p-5">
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

            <div class="rounded-2xl border bg-white p-5">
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
                <div class="rounded-2xl border bg-white p-5">
                    <h3 class="mb-3 font-semibold">Prolongations / Avenants</h3>
                    <div v-if="!selected.prolongations?.length" class="text-sm text-slate-500">Aucune prolongation.</div>
                    <div v-for="p in selected.prolongations" :key="p.id" class="mb-3 rounded-xl border p-3 text-sm">
                        <div class="flex items-center justify-between">
                            <div class="font-medium">
                                {{ p.code_prolongation }}
                                <span
                                    class="ml-1 rounded-full px-2 py-0.5 text-xs"
                                    :class="p.type === 'avenant' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'"
                                    >{{ p.type === 'avenant' ? 'Avenant' : 'Prorogation' }}</span
                                >
                            </div>
                            <span v-if="p.type === 'prorogation'" class="text-xs text-slate-500">+{{ p.jours_prolongation }} j</span>
                        </div>
                        <div class="mt-1 text-xs text-slate-500">
                            <span v-if="p.date_fin_avant || p.date_fin_apres"
                                >Fin : {{ p.date_fin_avant ? new Date(p.date_fin_avant).toLocaleDateString('fr-FR') : '—' }} →
                                {{ p.date_fin_apres ? new Date(p.date_fin_apres).toLocaleDateString('fr-FR') : '—' }}</span
                            >
                        </div>
                        <div class="text-slate-500">{{ p.motif || '—' }}</div>
                        <div v-if="p.lignes?.length" class="mt-1 text-xs text-slate-600">
                            Articles ajoutés :
                            <span v-for="(l, i) in p.lignes" :key="l.id"
                                >{{ l.nom }} ({{ l.quantite }})<span v-if="i < p.lignes.length - 1">, </span></span
                            >
                        </div>
                        <div class="mt-2 flex items-center justify-between">
                            <div>Impact financier: {{ p.impact_financier ? 'Oui' : 'Non' }} — {{ fmt(p.montant_ttc) }} FCFA</div>
                            <div class="flex items-center gap-2">
                                <a
                                    v-if="p.facture_id"
                                    :href="`/api/new-factures/${p.facture_id}/pdf`"
                                    target="_blank"
                                    class="rounded-lg border px-2 py-1 text-xs hover:bg-slate-50"
                                    >Facture PDF</a
                                >
                                <button
                                    v-if="
                                        p.impact_financier &&
                                        !p.facture_id &&
                                        can('location.extension.create', 'location.anomaly.invoice', 'location.action')
                                    "
                                    class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs text-white"
                                    @click="facturerProlongation(p)"
                                >
                                    Générer facture
                                </button>
                                <span v-else-if="p.facture_id" class="text-xs text-emerald-600">Facturé</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="rounded-2xl border bg-white p-5">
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

        <div v-if="showRetourModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="max-h-[90vh] w-full max-w-5xl overflow-auto rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-semibold">Bordereau de retour / réception</h3>
                    <button @click="showRetourModal = false">✕</button>
                </div>
                <div class="mb-4 grid gap-3 md:grid-cols-3">
                    <div>
                        <label class="text-xs text-slate-500">Date retour</label
                        ><input type="datetime-local" v-model="retourForm.date_retour" class="w-full rounded-xl border-slate-200 text-sm" />
                    </div>
                    <div>
                        <label class="text-xs text-slate-500">Type</label
                        ><select v-model="retourForm.type_retour" class="w-full rounded-xl border-slate-200 text-sm">
                            <option value="partiel">Partiel</option>
                            <option value="final">Final</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs text-slate-500">Empêchement</label
                        ><select v-model="retourForm.empechement_type" class="w-full rounded-xl border-slate-200 text-sm">
                            <option value="">Aucun</option>
                            <option value="pluie">Pluie</option>
                            <option value="acces">Accès impossible</option>
                            <option value="panne">Panne</option>
                            <option value="autre">Autre</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-xs text-slate-500">Détails empêchement</label
                        ><input v-model="retourForm.empechement_details" class="w-full rounded-xl border-slate-200 text-sm" />
                    </div>
                    <div>
                        <label class="text-xs text-slate-500">Jours prolongation</label
                        ><input
                            type="number"
                            min="0"
                            v-model.number="retourForm.jours_prolongation_empechement"
                            class="w-full rounded-xl border-slate-200 text-sm"
                        />
                    </div>
                    <div class="md:col-span-3">
                        <label class="text-xs text-slate-500">Rapport de réception</label
                        ><textarea v-model="retourForm.rapport_reception" rows="2" class="w-full rounded-xl border-slate-200 text-sm"></textarea>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-2 py-2">Article</th>
                                <th class="px-2 py-2">Attendu</th>
                                <th class="px-2 py-2">Retourné</th>
                                <th class="px-2 py-2">Endommagé</th>
                                <th class="px-2 py-2">Perdu</th>
                                <th class="px-2 py-2">Décision</th>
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
                <div class="mt-4 flex justify-end gap-2">
                    <button class="rounded-xl border px-4 py-2 text-sm" @click="showRetourModal = false">Annuler</button
                    ><button class="rounded-xl bg-indigo-600 px-4 py-2 text-sm text-white" @click="submitRetour">Enregistrer le retour</button>
                </div>
            </div>
        </div>

        <div v-if="showProlongationModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex items-start justify-between border-b bg-gradient-to-r from-indigo-50 to-white px-6 py-4">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-800">Prolongation / Avenant</h3>
                        <p class="mt-0.5 text-sm text-slate-500">
                            {{ selected?.code_location }}
                            <span v-if="selected?.date_validation" class="text-slate-400"
                                >• Validée le {{ new Date(selected.date_validation).toLocaleString('fr-FR') }}</span
                            >
                            <span v-if="selected?.date_fin_prevue" class="text-slate-400"
                                >• Fin prévue : {{ new Date(selected.date_fin_prevue).toLocaleString('fr-FR') }}</span
                            >
                        </p>
                    </div>
                    <button class="rounded-lg p-2 text-slate-400 hover:bg-white hover:text-slate-600" @click="showProlongationModal = false">
                        ✕
                    </button>
                </div>

                <div class="space-y-5 overflow-y-auto px-6 py-5">
                    <section>
                        <div class="mb-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">Type d'opération</div>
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
                                <label class="mb-1 block text-xs font-medium text-slate-600">Nombre de jours ajoutés</label>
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
                                <label class="mb-1 block text-xs font-medium text-slate-600">Nouvelle date de fin prévue</label>
                                <input
                                    type="datetime-local"
                                    v-model="prolongationForm.date_fin_apres"
                                    class="w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                                <p class="mt-1 text-xs text-slate-400">Modifiez la date pour recalculer le nombre de jours.</p>
                            </div>
                        </div>
                    </section>

                    <section v-if="prolongationForm.type === 'avenant'" class="rounded-xl border border-slate-200 p-4">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="text-sm font-semibold text-slate-700">Articles ajoutés par l'avenant</div>
                                <div class="text-xs text-slate-500">La sortie de stock est effectuée immédiatement à l'enregistrement.</div>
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
                                    <label class="mb-1 block text-xs font-medium text-slate-500">Article</label>
                                    <select
                                        v-model="l.article_id"
                                        class="w-full rounded-lg border-slate-200 text-sm"
                                        @change="
                                            selectProlongationArticle(
                                                l,
                                                (formData.articles || []).find((a: any) => a.id === l.article_id),
                                            )
                                        "
                                    >
                                        <option :value="null">— Choisir un article —</option>
                                        <option v-for="a in formData.articles" :key="a.id" :value="a.id">
                                            {{ a.code ? a.code + ' - ' : '' }}{{ a.nom }}
                                        </option>
                                    </select>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-slate-500">Quantité</label
                                    ><input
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
                                <select v-model="prolongationForm.impact_financier" class="w-full rounded-xl border-slate-200 text-sm">
                                    <option :value="false">Non — pas de facturation</option>
                                    <option :value="true">Oui — facturation possible</option>
                                </select>
                            </div>
                            <div v-if="prolongationForm.impact_financier" class="rounded-xl bg-indigo-50 p-3 text-sm text-indigo-800">
                                <div class="font-medium">Montant estimé</div>
                                <div class="text-lg font-semibold">{{ fmt(prolongationForm.montant_ttc) }} FCFA TTC</div>
                                <div v-if="prolongationForm.type === 'prorogation'" class="mt-1 text-xs text-indigo-600">
                                    Suggestion auto : {{ fmt(prorogationSuggestion) }} FCFA HT.
                                    <button
                                        type="button"
                                        class="underline"
                                        @click="
                                            applyProrogationSuggestion();
                                            prolongationForm._autoMontant = false;
                                        "
                                    >
                                        Appliquer
                                    </button>
                                </div>
                                <div v-else class="mt-1 text-xs text-indigo-600">Calculé depuis les articles ajoutés (modifiable).</div>
                            </div>
                        </div>
                        <div v-if="prolongationForm.impact_financier" class="mt-4 grid gap-3 md:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Montant HT</label
                                ><input
                                    type="number"
                                    min="0"
                                    v-model.number="prolongationForm.montant_ht"
                                    @input="prolongationForm._autoMontant = false"
                                    class="w-full rounded-xl border-slate-200 text-sm"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Montant TVA</label
                                ><input
                                    type="number"
                                    min="0"
                                    v-model.number="prolongationForm.montant_tva"
                                    @input="prolongationForm._autoMontant = false"
                                    class="w-full rounded-xl border-slate-200 text-sm"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Montant TTC</label
                                ><input
                                    type="number"
                                    min="0"
                                    v-model.number="prolongationForm.montant_ttc"
                                    @input="prolongationForm._autoMontant = false"
                                    class="w-full rounded-xl border-slate-200 text-sm"
                                />
                            </div>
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
                                    class="w-full rounded-xl border-slate-200 text-sm"
                                    placeholder="Ex: Prolongation demandée par le client, ajout de matériel supplémentaire..."
                                ></textarea>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Commentaire interne</label>
                                <input
                                    v-model="prolongationForm.commentaire"
                                    class="w-full rounded-xl border-slate-200 text-sm"
                                    placeholder="Note interne optionnelle"
                                />
                            </div>
                        </div>
                    </section>
                </div>

                <div class="flex items-center justify-between gap-3 border-t bg-slate-50 px-6 py-4">
                    <p class="text-xs text-slate-500">Un récapitulatif de confirmation sera affiché avant l'enregistrement.</p>
                    <div class="flex gap-2">
                        <button
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                            @click="showProlongationModal = false"
                        >
                            Annuler
                        </button>
                        <button
                            class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                            @click="submitProlongation"
                        >
                            Enregistrer
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="terminerModal.show" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="flex max-h-[90vh] w-full max-w-3xl flex-col rounded-2xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b p-5">
                    <div>
                        <h3 class="text-lg font-semibold text-emerald-700">Terminer la location</h3>
                        <p class="text-xs text-slate-500">{{ terminerModal.location?.code_location }} — rapport de retour des articles loués</p>
                    </div>
                    <button class="rounded-lg p-1 text-slate-400 hover:bg-slate-100" @click="terminerModal.show = false">✕</button>
                </div>
                <div class="overflow-y-auto p-5">
                    <div class="grid gap-3 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label class="text-xs text-slate-500">Motif de fin <span class="text-rose-500">*</span></label
                            ><textarea
                                v-model="terminerModal.motif_fin"
                                rows="2"
                                class="w-full rounded-xl border-slate-200 text-sm"
                                placeholder="Pourquoi mettez-vous fin à cette location ?"
                            ></textarea>
                        </div>
                        <div>
                            <label class="text-xs text-slate-500">Date de fin effective</label
                            ><input
                                type="datetime-local"
                                v-model="terminerModal.date_fin_effective"
                                class="w-full rounded-xl border-slate-200 text-sm"
                            />
                        </div>
                    </div>

                    <h4 class="mt-4 mb-2 text-sm font-semibold">État de retour de chaque article</h4>
                    <div v-if="!terminerModal.lignes.length" class="rounded-xl border border-dashed p-4 text-center text-xs text-slate-500">
                        Aucun article retournable sur cette location.
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-slate-50 text-xs text-slate-500">
                                <tr>
                                    <th class="px-2 py-2 text-left">Article</th>
                                    <th class="px-2 py-2">Loué</th>
                                    <th class="px-2 py-2">Déjà traité</th>
                                    <th class="px-2 py-2">Retourné</th>
                                    <th class="px-2 py-2">Endommagé</th>
                                    <th class="px-2 py-2">Perdu</th>
                                    <th class="px-2 py-2">État</th>
                                    <th class="px-2 py-2 text-left">Remarque</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="l in terminerModal.lignes" :key="l.ligne_location_id" class="border-t">
                                    <td class="px-2 py-2 font-medium">{{ l.nom }}</td>
                                    <td class="px-2 py-2 text-center">{{ l.quantite }}</td>
                                    <td class="px-2 py-2 text-center text-slate-500">{{ l.deja_retourne }}</td>
                                    <td class="px-2 py-2">
                                        <input type="number" min="0" v-model.number="l.qte_retournee" class="w-16 rounded border-slate-200 text-sm" />
                                    </td>
                                    <td class="px-2 py-2">
                                        <input
                                            type="number"
                                            min="0"
                                            v-model.number="l.qte_endommagee"
                                            class="w-16 rounded border-slate-200 text-sm"
                                        />
                                    </td>
                                    <td class="px-2 py-2">
                                        <input type="number" min="0" v-model.number="l.qte_perdue" class="w-16 rounded border-slate-200 text-sm" />
                                    </td>
                                    <td class="px-2 py-2">
                                        <select v-model="l.etat" class="rounded border-slate-200 text-xs">
                                            <option value="ok">OK</option>
                                            <option value="endommage">Endommagé</option>
                                            <option value="perdu">Perdu</option>
                                            <option value="non_retourne">Non retourné</option>
                                        </select>
                                    </td>
                                    <td class="px-2 py-2">
                                        <input v-model="l.commentaire" class="w-full rounded border-slate-200 text-xs" placeholder="Remarque..." />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        <label class="text-xs text-slate-500">Remarque globale / rapport de réception</label
                        ><textarea
                            v-model="terminerModal.rapport_global"
                            rows="3"
                            class="w-full rounded-xl border-slate-200 text-sm"
                            placeholder="Rapport global sur l’état de retour des articles..."
                        ></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t p-4">
                    <button
                        class="rounded-xl border px-4 py-2 text-sm hover:bg-slate-50"
                        :disabled="terminerModal.processing"
                        @click="terminerModal.show = false"
                    >
                        Annuler
                    </button>
                    <button
                        class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-60"
                        :disabled="terminerModal.processing"
                        @click="submitTerminer"
                    >
                        {{ terminerModal.processing ? 'Traitement...' : 'Clôturer la location' }}
                    </button>
                </div>
            </div>
        </div>

        <div v-if="showAnomalieModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-semibold">Facturer anomalie</h3>
                    <button @click="showAnomalieModal = false">✕</button>
                </div>
                <div class="space-y-3">
                    <div>
                        <label class="text-xs text-slate-500">Montant HT</label
                        ><input type="number" min="0" v-model.number="anomalieForm.montant_ht" class="w-full rounded-xl border-slate-200 text-sm" />
                    </div>
                    <div>
                        <label class="text-xs text-slate-500">Montant TVA</label
                        ><input type="number" min="0" v-model.number="anomalieForm.montant_tva" class="w-full rounded-xl border-slate-200 text-sm" />
                    </div>
                    <div>
                        <label class="text-xs text-slate-500">Montant TTC</label
                        ><input type="number" min="0" v-model.number="anomalieForm.montant_ttc" class="w-full rounded-xl border-slate-200 text-sm" />
                    </div>
                    <div>
                        <label class="text-xs text-slate-500">Description</label
                        ><textarea v-model="anomalieForm.description" rows="3" class="w-full rounded-xl border-slate-200 text-sm"></textarea>
                    </div>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button class="rounded-xl border px-4 py-2 text-sm" @click="showAnomalieModal = false">Annuler</button
                    ><button class="rounded-xl bg-rose-600 px-4 py-2 text-sm text-white" @click="submitAnomalie">Générer facture anomalie</button>
                </div>
            </div>
        </div>

        <div v-if="showValidationModal" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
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

        <div v-if="showSaveConfirmModal" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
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

        <div v-if="confirmAction.show" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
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

        <div v-if="annulationModal.show" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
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
                        class="w-full rounded-xl border-slate-200 text-sm"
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

        <div v-if="restitutionModal.show" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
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
                            class="w-full rounded-xl border-slate-200 text-sm"
                        />
                    </div>
                    <div v-if="Number(restitutionModal.montant_retenu) > 0">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Motif de la retenue</label>
                        <textarea
                            v-model="restitutionModal.motif"
                            rows="2"
                            class="w-full rounded-xl border-slate-200 text-sm"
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

        <div v-if="docModal.show" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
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
                class="fixed z-[1100] max-h-56 overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-xl"
                :style="{ top: `${articleDropdown.top}px`, left: `${articleDropdown.left}px`, width: `${articleDropdown.width}px` }"
            >
                <button
                    v-for="a in filteredArticlesForLine(articleDropdown.line)"
                    :key="a.id"
                    type="button"
                    class="flex w-full items-center justify-between px-3 py-2 text-left text-xs hover:bg-indigo-50"
                    @mousedown.prevent="selectArticle(articleDropdown.line, a)"
                >
                    <span class="truncate pr-2"
                        ><span v-if="a.code" class="font-medium text-slate-700">{{ a.code }} - </span>{{ a.nom }}</span
                    >
                    <span class="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-600"
                        >Stock agence: {{ fmt(a.stock_actuel) }}</span
                    >
                </button>
                <div v-if="filteredArticlesForLine(articleDropdown.line).length === 0" class="px-3 py-2 text-xs text-slate-400">
                    Aucun article trouvé
                </div>
            </div>
        </Teleport>

        <Teleport to="body">
            <div
                v-if="openActionMenu !== null"
                class="fixed z-[1100] w-48 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl"
                :style="{ top: `${actionMenuPos.top}px`, left: `${actionMenuPos.left}px` }"
                @click.stop
            >
                <template v-if="locations.find((l) => l.id === openActionMenu)">
                    <button
                        v-if="can('location.view', 'location.action', 'location.create')"
                        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50"
                        @click="handleMenuAction('voir')"
                    >
                        Voir
                    </button>
                    <button
                        v-if="!locations.find((l) => l.id === openActionMenu)?.date_validation && can('location.create', 'location.action')"
                        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50"
                        @click="handleMenuAction('modifier')"
                    >
                        Modifier
                    </button>
                    <button
                        v-if="
                            !locations.find((l) => l.id === openActionMenu)?.date_validation &&
                            locations.find((l) => l.id === openActionMenu)?.statut !== 'annulee' &&
                            can('location.validate', 'location.action')
                        "
                        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-indigo-600 hover:bg-indigo-50"
                        @click="handleMenuAction('valider')"
                    >
                        Valider
                    </button>
                    <button
                        v-if="
                            !locations.find((l) => l.id === openActionMenu)?.date_validation &&
                            locations.find((l) => l.id === openActionMenu)?.statut !== 'annulee' &&
                            can('location.cancel', 'location.action')
                        "
                        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50"
                        @click="handleMenuAction('annuler')"
                    >
                        Annuler
                    </button>
                </template>
            </div>
        </Teleport>
    </div>
</template>
