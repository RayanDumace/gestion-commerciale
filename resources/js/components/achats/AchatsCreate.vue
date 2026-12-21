<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import AchatsConfirmModal from './AchatsConfirmModal.vue';
import AchatsToast from './AchatsToast.vue';
import { MODES_REGLEMENT, useAchats } from './useAchats';

const { toast, showToast, apiMessage, formatMoney } = useAchats();

const formData = ref<Record<string, any>>({ fournisseurs: [], agences: [], caisses: [], modes_reglement: [], modes_paiement: [] });
const loading = ref(true);
const saving = ref(false);
const pendingPayload = ref<Record<string, any> | null>(null);
const pendingStatut = ref<'en_attente_validation' | 'brouillon'>('en_attente_validation');
const derniereCommande = ref<string | null>(null);
const tvaMode = ref<'global' | 'ligne'>('global');
const tvaGlobale = ref<number>(0);
const prixMode = ref<'ht' | 'ttc'>('ht');

function nouvelleLigne(): Record<string, any> {
    return {
        article_id: '',
        designation: '',
        recherche: '',
        suggestions: [] as any[],
        quantite: 1,
        unite: 'piece',
        unite_label: 'Pièce',
        unites: [{ value: 'piece', label: 'Pièce', multiplicateur: 1, type_saisie: 'piece', nom: 'Pièce' }],
        type_saisie: 'piece',
        multiplicateur: 1,
        conditionnement: null,
        prix_unitaire_ht: 0,
        taux_tva: Number(tvaGlobale.value || 0),
        stock_entrepot: null as number | null,
        stock_total: null as number | null,
        stock_unite: '',
    };
}

const form = reactive<Record<string, any>>({
    fournisseur_id: '',
    agence_id: '',
    entrepot_id: '',
    caisse_id: '',
    date_commande: new Date().toISOString().slice(0, 10),
    date_livraison_prevue: new Date(Date.now() + 7 * 86400000).toISOString().slice(0, 10),
    mode_reglement: 'credit',
    montant_avance: 0,
    commentaire: '',
    lignes: [nouvelleLigne()],
});

const fournisseurs = computed<any[]>(() => formData.value?.fournisseurs ?? []);
const agences = computed<any[]>(() => formData.value?.agences ?? []);
const caisses = computed<any[]>(() => formData.value?.caisses ?? []);
const fournisseurSelectionne = computed<any | null>(() => fournisseurs.value.find((item) => String(item.id) === String(form.fournisseur_id)) ?? null);
const caisseSelectionnee = computed<any | null>(() => caisses.value.find((item) => String(item.id) === String(form.caisse_id)) ?? null);
const entrepotSelectionne = computed<any | null>(() => agences.value.find((item) => String(item.id) === String(form.entrepot_id)) ?? null);
const besoinCaisse = computed<boolean>(() => ['comptant', 'avance'].includes(form.mode_reglement));

const totalHt = computed<number>(() =>
    form.lignes.reduce((total: number, ligne: Record<string, any>) => total + Number(ligne.quantite || 0) * Number(ligne.prix_unitaire_ht || 0), 0),
);
const totalTva = computed<number>(() =>
    form.lignes.reduce(
        (total: number, ligne: Record<string, any>) =>
            total + Number(ligne.quantite || 0) * Number(ligne.prix_unitaire_ht || 0) * (Number(ligne.taux_tva || 0) / 100),
        0,
    ),
);
const totalTtc = computed<number>(() => totalHt.value + totalTva.value);

watch(tvaGlobale, (value) => {
    if (tvaMode.value !== 'global') return;
    for (const ligne of form.lignes) ligne.taux_tva = Number(value || 0);
});
watch(tvaMode, (mode) => {
    if (mode === 'global') {
        for (const ligne of form.lignes) ligne.taux_tva = Number(tvaGlobale.value || 0);
    }
});

async function charger(): Promise<void> {
    loading.value = true;
    try {
        const response = await axiosInstance.get('/api/achats/form-data');
        formData.value = response.data;
        if (!form.entrepot_id && agences.value.length) {
            form.entrepot_id = agences.value[0].id;
            form.agence_id = agences.value[0].id;
        }
    } catch (error) {
        showToast(apiMessage(error, 'Impossible de charger les référentiels d’achat.'), 'error');
    } finally {
        loading.value = false;
    }
}

async function rechercherArticle(ligne: Record<string, any>): Promise<void> {
    const query = String(ligne.recherche ?? '').trim();
    if (query.length < 2) {
        ligne.suggestions = [];
        return;
    }
    try {
        const response = await axiosInstance.get('/api/achats/articles/recherche', {
            params: { q: query, entrepot_id: form.entrepot_id || undefined },
        });
        ligne.suggestions = response.data ?? [];
    } catch {
        ligne.suggestions = [];
    }
}

function choisirArticle(ligne: Record<string, any>, article: Record<string, any>): void {
    ligne.article_id = article.id;
    ligne.designation = article.nom;
    ligne.recherche = article.nom;
    ligne.unites =
        Array.isArray(article.unites) && article.unites.length
            ? article.unites
            : [{ value: 'piece', label: article.unite || 'Pièce', multiplicateur: 1, type_saisie: 'piece', nom: article.unite || 'Pièce' }];
    const uniteDefaut = ligne.unites[0];
    ligne.unite = uniteDefaut?.nom || uniteDefaut?.label || article.unite || 'piece';
    ligne.unite_label = uniteDefaut?.value || 'piece';
    ligne.type_saisie = uniteDefaut?.type_saisie || 'piece';
    ligne.multiplicateur = Number(uniteDefaut?.multiplicateur || 1);
    ligne.conditionnement = uniteDefaut?.nom || null;
    ligne.prix_unitaire_ht = Number(article.prix_achat ?? 0);
    ligne.stock_entrepot = article.stock_entrepot ?? null;
    ligne.stock_total = article.stock_total ?? null;
    ligne.stock_unite = article.stock_unite || article.unite || '';
    ligne.suggestions = [];
    if (tvaMode.value === 'global') ligne.taux_tva = Number(tvaGlobale.value || 0);
}

function changerUnite(ligne: Record<string, any>): void {
    const choix = (ligne.unites ?? []).find((u: any) => u.value === ligne.unite_label);
    if (!choix) return;
    ligne.unite = choix.nom || choix.label || 'piece';
    ligne.type_saisie = choix.type_saisie || 'piece';
    ligne.multiplicateur = Number(choix.multiplicateur || 1);
    ligne.conditionnement = choix.value === 'piece' ? null : choix.nom || choix.label;
}

function prixAffiche(ligne: Record<string, any>): number {
    const ht = Number(ligne.prix_unitaire_ht || 0);
    if (prixMode.value === 'ttc') return Number((ht * (1 + Number(ligne.taux_tva || 0) / 100)).toFixed(2));
    return Number(ht.toFixed(2));
}

function majPrix(ligne: Record<string, any>, valeur: string): void {
    const montant = Number(valeur || 0);
    if (prixMode.value === 'ttc') {
        const taux = 1 + Number(ligne.taux_tva || 0) / 100;
        ligne.prix_unitaire_ht = taux > 0 ? Number((montant / taux).toFixed(4)) : montant;
    } else {
        ligne.prix_unitaire_ht = montant;
    }
}

function viderArticle(ligne: Record<string, any>): void {
    ligne.article_id = '';
    ligne.designation = '';
    ligne.recherche = '';
    ligne.unite = 'piece';
    ligne.unite_label = 'piece';
    ligne.unites = [{ value: 'piece', label: 'Pièce', multiplicateur: 1, type_saisie: 'piece', nom: 'Pièce' }];
    ligne.type_saisie = 'piece';
    ligne.multiplicateur = 1;
    ligne.prix_unitaire_ht = 0;
    ligne.conditionnement = null;
    ligne.stock_entrepot = null;
    ligne.stock_total = null;
    ligne.stock_unite = '';
    ligne.suggestions = [];
}

function ajouterLigne(): void {
    form.lignes.push(nouvelleLigne());
}

function retirerLigne(index: number): void {
    if (form.lignes.length === 1) {
        viderArticle(form.lignes[0]);
        return;
    }
    form.lignes.splice(index, 1);
}

function construirePayload(): Record<string, any> | null {
    const lignes = form.lignes
        .filter((ligne: Record<string, any>) => ligne.article_id !== '' && Number(ligne.quantite) > 0)
        .map((ligne: Record<string, any>) => ({
            article_id: Number(ligne.article_id),
            designation: ligne.designation || null,
            quantite: Number(ligne.quantite),
            unite: ligne.unite || 'piece',
            type_saisie: ligne.type_saisie || 'piece',
            multiplicateur: Number(ligne.multiplicateur || 1),
            conditionnement: ligne.conditionnement,
            prix_unitaire_ht: Number(ligne.prix_unitaire_ht),
            taux_tva: Number(ligne.taux_tva || 0),
        }));

    if (!form.fournisseur_id) {
        showToast('Sélectionnez un fournisseur.', 'warning');
        return null;
    }
    if (!form.entrepot_id) {
        showToast('Sélectionnez l’entrepôt de destination.', 'warning');
        return null;
    }
    if (!lignes.length) {
        showToast('Ajoutez au moins un article à la commande.', 'warning');
        return null;
    }
    if (besoinCaisse.value && !form.caisse_id) {
        showToast('Sélectionnez la caisse à débiter.', 'warning');
        return null;
    }
    if (form.mode_reglement === 'avance' && Number(form.montant_avance) <= 0) {
        showToast('Saisissez le montant de l’avance.', 'warning');
        return null;
    }

    return {
        fournisseur_id: Number(form.fournisseur_id),
        agence_id: form.agence_id === '' ? Number(form.entrepot_id) : Number(form.agence_id),
        entrepot_id: Number(form.entrepot_id),
        caisse_id: besoinCaisse.value && form.caisse_id !== '' ? Number(form.caisse_id) : null,
        date_commande: form.date_commande,
        date_livraison_prevue: form.date_livraison_prevue || null,
        mode_reglement: form.mode_reglement,
        montant_avance: form.mode_reglement === 'avance' ? Number(form.montant_avance) : 0,
        commentaire: form.commentaire || null,
        statut: pendingStatut.value,
        lignes,
    };
}

function demanderEnregistrement(statut: 'en_attente_validation' | 'brouillon'): void {
    pendingStatut.value = statut;
    const payload = construirePayload();
    if (payload) {
        pendingPayload.value = payload;
    }
}

async function confirmerEnregistrement(): Promise<void> {
    if (!pendingPayload.value) {
        return;
    }
    saving.value = true;
    try {
        const response = await axiosInstance.post('/api/achats/ordres', pendingPayload.value);
        derniereCommande.value = response.data.numero;
        showToast(
            pendingStatut.value === 'brouillon'
                ? `Ordre d’achat ${response.data.numero} enregistré en brouillon.`
                : `Ordre d’achat ${response.data.numero} créé et envoyé en validation.`,
            'success',
        );
        pendingPayload.value = null;
        reinitialiser();
    } catch (error) {
        showToast(apiMessage(error, 'La création de l’ordre d’achat a échoué.'), 'error');
    } finally {
        saving.value = false;
    }
}

function reinitialiser(): void {
    form.fournisseur_id = '';
    form.caisse_id = '';
    form.mode_reglement = 'credit';
    form.montant_avance = 0;
    form.commentaire = '';
    form.date_commande = new Date().toISOString().slice(0, 10);
    form.date_livraison_prevue = new Date(Date.now() + 7 * 86400000).toISOString().slice(0, 10);
    form.lignes = [nouvelleLigne()];
}

const recapitulatif = computed<string[]>(() => {
    const payload = pendingPayload.value;
    if (!payload) {
        return [];
    }
    return [
        `Fournisseur : ${fournisseurSelectionne.value?.nom ?? '—'}`,
        `Entrepôt : ${agences.value.find((agence) => Number(agence.id) === Number(payload.entrepot_id))?.libelle ?? '—'}`,
        `Règlement : ${MODES_REGLEMENT[payload.mode_reglement] ?? payload.mode_reglement}`,
        besoinCaisse.value ? `Caisse : ${caisseSelectionnee.value?.nom_caisse ?? '—'}` : 'Aucun décaissement immédiat',
        `Total TTC : ${formatMoney(totalTtc.value)}`,
        `${payload.lignes.length} ligne(s) · ${pendingStatut.value === 'brouillon' ? 'Brouillon' : 'Envoi en validation après confirmation'}`,
    ];
});

onMounted(charger);
</script>

<template>
    <div class="min-h-screen bg-gradient-to-b from-slate-50 via-slate-50 to-indigo-50/40 text-slate-800">
        <AchatsToast :toast="toast" />

        <header class="mx-auto w-full max-w-[1200px] px-4 pt-5 lg:px-6">
            <div class="relative overflow-hidden rounded-3xl border border-indigo-100 bg-white shadow-sm">
                <div
                    class="pointer-events-none absolute inset-y-0 right-0 w-2/3 bg-gradient-to-l from-indigo-50 via-indigo-50/40 to-transparent"
                ></div>
                <div class="relative flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between lg:p-6">
                    <div class="flex items-start gap-4">
                        <div
                            class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-500 text-white shadow-lg shadow-indigo-500/25 sm:flex"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-indigo-500 uppercase">Gestion commerciale · Achats</p>
                            <h1 class="mt-1 text-xl font-bold text-slate-900 lg:text-2xl">Créer un ordre d’achat</h1>
                            <p class="mt-1 max-w-2xl text-xs text-slate-500 lg:text-sm">
                                Sélectionnez le fournisseur, l’entrepôt de destination et le mode de règlement. L’ordre devra être validé avant toute
                                réception.
                            </p>
                        </div>
                    </div>
                    <span
                        v-if="derniereCommande"
                        class="inline-flex w-fit items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        Dernier ordre : {{ derniereCommande }}
                    </span>
                </div>
            </div>
        </header>

        <main class="mx-auto mt-5 w-full max-w-[1200px] space-y-5 px-4 pb-28 lg:px-6">
            <div v-if="loading" class="animate-pulse space-y-4">
                <div class="h-40 rounded-2xl bg-slate-200"></div>
                <div class="h-64 rounded-2xl bg-slate-200"></div>
            </div>

            <form v-else class="space-y-6" @submit.prevent="demanderEnregistrement('en_attente_validation')">
                <section class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="absolute inset-y-0 left-0 w-1 bg-gradient-to-b from-indigo-500 to-violet-500"></div>
                    <div class="flex flex-wrap items-center gap-3">
                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-xs font-bold text-indigo-600 ring-1 ring-indigo-100"
                        >
                            1
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 class="text-sm font-semibold text-slate-800">Fournisseur & destination</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Le fournisseur est issu du référentiel achats.</p>
                        </div>
                        <span class="rounded-full bg-indigo-50 px-3 py-1 text-[11px] font-medium text-indigo-700"> Achats → Fournisseurs </span>
                    </div>
                    <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Fournisseur *</label>
                            <select
                                v-model="form.fournisseur_id"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            >
                                <option value="">Sélectionner un fournisseur</option>
                                <option v-for="fournisseur in fournisseurs" :key="fournisseur.id" :value="fournisseur.id">
                                    {{ fournisseur.nom }} — {{ fournisseur.code }}
                                </option>
                            </select>
                            <p v-if="fournisseurSelectionne" class="mt-1 text-xs text-slate-500">
                                Solde : {{ formatMoney(fournisseurSelectionne.solde) }} · Délai : {{ fournisseurSelectionne.delai_echeance }} j
                            </p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Entrepôt de réception *</label>
                            <select
                                v-model="form.entrepot_id"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            >
                                <option value="">Sélectionner un entrepôt</option>
                                <option v-for="agence in agences" :key="agence.id" :value="agence.id">{{ agence.libelle }}</option>
                            </select>
                            <p v-if="entrepotSelectionne" class="mt-1 text-xs text-slate-500">
                                Le stock affiché lors de la recherche correspondra à cet entrepôt.
                            </p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Date de commande</label>
                            <input
                                v-model="form.date_commande"
                                type="date"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Livraison prévue</label>
                            <input
                                v-model="form.date_livraison_prevue"
                                type="date"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            />
                        </div>
                    </div>
                </section>

                <section class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="absolute inset-y-0 left-0 w-1 bg-gradient-to-b from-indigo-500 to-violet-500"></div>
                    <div class="flex items-center gap-3">
                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-xs font-bold text-indigo-600 ring-1 ring-indigo-100"
                        >
                            2
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold text-slate-800">Mode de règlement</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Comptant et avance débitent la caisse dès la validation de l’ordre.</p>
                        </div>
                    </div>
                    <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
                        <label
                            v-for="mode in ['credit', 'comptant', 'avance']"
                            :key="mode"
                            class="cursor-pointer rounded-2xl border p-4 transition"
                            :class="
                                form.mode_reglement === mode
                                    ? 'border-indigo-500 bg-indigo-50/60 ring-2 ring-indigo-500/20'
                                    : 'border-slate-200 hover:border-slate-300'
                            "
                        >
                            <input v-model="form.mode_reglement" type="radio" :value="mode" class="sr-only" />
                            <p class="text-sm font-semibold text-slate-800">{{ MODES_REGLEMENT[mode] }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{
                                    mode === 'credit'
                                        ? 'Aucun décaissement à la commande, dette fournisseur.'
                                        : mode === 'comptant'
                                          ? 'Règlement total à la validation.'
                                          : 'Décaissement partiel, solde à la réception ou plus tard.'
                                }}
                            </p>
                        </label>
                    </div>
                    <div v-if="besoinCaisse" class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Caisse à débiter *</label>
                            <select
                                v-model="form.caisse_id"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            >
                                <option value="">Sélectionner une caisse</option>
                                <option v-for="caisse in caisses" :key="caisse.id" :value="caisse.id">
                                    {{ caisse.nom_caisse }} — {{ formatMoney(caisse.solde) }}
                                </option>
                            </select>
                            <p v-if="caisseSelectionnee" class="mt-1 text-xs text-slate-500">
                                Solde disponible : {{ formatMoney(caisseSelectionnee.solde) }}
                            </p>
                        </div>
                        <div v-if="form.mode_reglement === 'avance'">
                            <label class="mb-1 block text-xs font-medium text-slate-600">Montant de l’avance *</label>
                            <input
                                v-model.number="form.montant_avance"
                                type="number"
                                min="0"
                                step="1"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            />
                        </div>
                    </div>
                </section>

                <section class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="absolute inset-y-0 left-0 w-1 bg-gradient-to-b from-indigo-500 to-violet-500"></div>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-xs font-bold text-indigo-600 ring-1 ring-indigo-100"
                            >
                                3
                            </span>
                            <div>
                                <h2 class="text-sm font-semibold text-slate-800">Articles commandés</h2>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    Le prix d’achat est prérempli. Le stock affiché correspond à l’entrepôt sélectionné.
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-slate-800"
                            @click="ajouterLigne"
                        >
                            + Ajouter une ligne
                        </button>
                    </div>

                    <div class="mt-4 flex flex-wrap items-end gap-4 rounded-xl bg-slate-50 p-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">TVA</label>
                            <div class="flex items-center gap-2">
                                <select v-model="tvaMode" class="rounded-xl border-slate-200 text-sm shadow-sm">
                                    <option value="global">Globale</option>
                                    <option value="ligne">Par article</option>
                                </select>
                                <input
                                    v-if="tvaMode === 'global'"
                                    v-model.number="tvaGlobale"
                                    type="number"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    class="w-28 rounded-xl border-slate-200 text-sm shadow-sm"
                                    placeholder="%"
                                />
                                <span class="text-xs text-slate-500">{{
                                    tvaMode === 'global' ? '% appliqué à toutes les lignes' : 'Saisissez la TVA sur chaque ligne'
                                }}</span>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Prix saisi</label>
                            <div class="flex items-center gap-2">
                                <select v-model="prixMode" class="rounded-xl border-slate-200 text-sm shadow-sm">
                                    <option value="ht">HT (hors taxe)</option>
                                    <option value="ttc">TTC (toutes taxes)</option>
                                </select>
                                <span class="text-xs text-slate-500">{{
                                    prixMode === 'ttc' ? 'Le prix saisi sera converti en HT automatiquement.' : 'Le prix saisi est hors taxe.'
                                }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 space-y-4">
                        <article
                            v-for="(ligne, index) in form.lignes"
                            :key="index"
                            class="rounded-2xl border border-slate-200 bg-slate-50/40 p-4 transition hover:border-indigo-200"
                        >
                            <div class="flex items-center justify-between">
                                <span class="inline-flex items-center gap-2">
                                    <span
                                        class="flex h-6 w-6 items-center justify-center rounded-lg bg-white text-[10px] font-bold text-indigo-600 ring-1 ring-slate-200"
                                    >
                                        {{ index + 1 }}
                                    </span>
                                    <span class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Ligne</span>
                                </span>
                                <button
                                    type="button"
                                    class="rounded-lg px-2 py-1 text-xs font-medium text-rose-600 transition hover:bg-rose-50 hover:text-rose-700"
                                    @click="retirerLigne(index)"
                                >
                                    Supprimer
                                </button>
                            </div>
                            <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-12">
                                <div class="relative md:col-span-5">
                                    <label class="mb-1 block text-xs font-medium text-slate-600">Article *</label>
                                    <input
                                        v-model="ligne.recherche"
                                        type="text"
                                        placeholder="Rechercher un article..."
                                        class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                        @input="rechercherArticle(ligne)"
                                    />
                                    <div
                                        v-if="ligne.suggestions.length"
                                        class="absolute z-30 mt-1 max-h-64 w-full overflow-auto rounded-xl border border-slate-200 bg-white shadow-xl"
                                    >
                                        <button
                                            v-for="article in ligne.suggestions"
                                            :key="article.id"
                                            type="button"
                                            class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-indigo-50"
                                            @click="choisirArticle(ligne, article)"
                                        >
                                            <span class="min-w-0">
                                                <span class="block truncate font-medium text-slate-800">{{ article.nom }}</span>
                                                <span class="block text-xs text-slate-500">{{ article.code }}</span>
                                            </span>
                                            <span class="shrink-0 text-right text-xs">
                                                <span
                                                    class="block font-medium"
                                                    :class="Number(article.stock_entrepot) > 0 ? 'text-emerald-600' : 'text-amber-600'"
                                                    >Stock : {{ Number(article.stock_entrepot ?? 0).toLocaleString('fr-FR') }}</span
                                                >
                                                <span class="text-slate-400">{{ article.stock_unite || article.unite || 'pièce' }}</span>
                                            </span>
                                        </button>
                                    </div>
                                    <div v-if="ligne.article_id" class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs">
                                        <span class="text-emerald-600">Article sélectionné : {{ ligne.designation }}</span>
                                        <span :class="Number(ligne.stock_entrepot) > 0 ? 'text-slate-600' : 'text-amber-600'"
                                            >Stock {{ entrepotSelectionne?.libelle || 'entrepôt' }} :
                                            <strong>{{ Number(ligne.stock_entrepot ?? 0).toLocaleString('fr-FR') }}</strong></span
                                        >
                                    </div>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-slate-600">Quantité *</label>
                                    <input
                                        v-model.number="ligne.quantite"
                                        type="number"
                                        min="0.001"
                                        step="0.001"
                                        class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                    />
                                </div>
                                <div class="md:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-slate-600">Unité / conditionnement</label>
                                    <select
                                        v-model="ligne.unite_label"
                                        class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                        @change="changerUnite(ligne)"
                                    >
                                        <option v-for="unite in ligne.unites" :key="unite.value" :value="unite.value">{{ unite.label }}</option>
                                    </select>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-slate-600">{{
                                        prixMode === 'ttc' ? 'Prix TTC *' : 'Prix HT *'
                                    }}</label>
                                    <input
                                        :value="prixAffiche(ligne)"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                        @input="majPrix(ligne, ($event.target as HTMLInputElement).value)"
                                    />
                                    <p v-if="prixMode === 'ttc'" class="mt-1 text-[11px] text-slate-500">
                                        HT calculé : {{ formatMoney(ligne.prix_unitaire_ht) }}
                                    </p>
                                </div>
                                <div class="md:col-span-1">
                                    <label class="mb-1 block text-xs font-medium text-slate-600">TVA %</label>
                                    <input
                                        v-model.number="ligne.taux_tva"
                                        type="number"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                        :disabled="tvaMode === 'global'"
                                        class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 disabled:bg-slate-100"
                                    />
                                </div>
                            </div>
                            <p class="mt-2 text-right text-xs text-slate-500">
                                Total ligne TTC :
                                <span class="font-semibold text-slate-800">
                                    {{
                                        formatMoney(
                                            Number(ligne.quantite || 0) *
                                                Number(ligne.prix_unitaire_ht || 0) *
                                                (1 + Number(ligne.taux_tva || 0) / 100),
                                        )
                                    }}
                                </span>
                            </p>
                        </article>
                    </div>

                    <div
                        class="mt-5 overflow-hidden rounded-2xl bg-gradient-to-r from-slate-900 via-indigo-900 to-violet-800 p-4 text-white shadow-lg"
                    >
                        <div class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-3 sm:justify-items-end">
                            <p class="text-slate-300">
                                Total HT : <span class="font-semibold text-white">{{ formatMoney(totalHt) }}</span>
                            </p>
                            <p class="text-slate-300">
                                TVA : <span class="font-semibold text-white">{{ formatMoney(totalTva) }}</span>
                            </p>
                            <p class="text-slate-300">
                                Total TTC : <span class="text-lg font-bold text-emerald-300">{{ formatMoney(totalTtc) }}</span>
                            </p>
                        </div>
                    </div>
                </section>

                <section class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="absolute inset-y-0 left-0 w-1 bg-gradient-to-b from-indigo-500 to-violet-500"></div>
                    <div class="flex items-center gap-3">
                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-xs font-bold text-indigo-600 ring-1 ring-indigo-100"
                        >
                            4
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold text-slate-800">Commentaire</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Conditions particulières, référence de devis…</p>
                        </div>
                    </div>
                    <textarea
                        v-model="form.commentaire"
                        rows="3"
                        class="mt-4 w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        placeholder="Conditions particulières, référence de devis..."
                    ></textarea>
                </section>

                <div
                    class="sticky bottom-4 z-20 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white/90 p-3 shadow-lg backdrop-blur"
                >
                    <p class="text-xs text-slate-500">
                        <span class="font-semibold text-slate-700">{{ form.lignes.length }}</span> ligne(s) · Total TTC
                        <span class="font-semibold text-slate-800">{{ formatMoney(totalTtc) }}</span>
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:text-slate-800 disabled:opacity-60"
                            :disabled="saving"
                            @click="demanderEnregistrement('brouillon')"
                        >
                            Enregistrer en brouillon
                        </button>
                        <button
                            type="submit"
                            class="rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-5 py-2 text-sm font-semibold text-white shadow-md shadow-indigo-500/25 transition hover:from-indigo-700 hover:to-violet-700 disabled:opacity-60"
                            :disabled="saving"
                        >
                            Soumettre à validation
                        </button>
                    </div>
                </div>
            </form>
        </main>

        <AchatsConfirmModal
            :show="Boolean(pendingPayload)"
            :title="pendingStatut === 'brouillon' ? 'Enregistrer le brouillon' : 'Confirmer l’ordre d’achat'"
            message="Vérifiez le récapitulatif avant d’enregistrer."
            :details="recapitulatif"
            :confirm-label="pendingStatut === 'brouillon' ? 'Enregistrer' : 'Créer et soumettre'"
            :processing="saving"
            @cancel="pendingPayload = null"
            @confirm="confirmerEnregistrement"
        />
    </div>
</template>
