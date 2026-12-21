<script setup lang="ts">
import { usePermissions } from '@/composables/usePermissions';
import axiosInstance from '@/lib/axios';
import { computed, onMounted, reactive, ref } from 'vue';
import AchatsConfirmModal from './AchatsConfirmModal.vue';
import AchatsToast from './AchatsToast.vue';
import { STATUTS_ACHAT, useAchats } from './useAchats';

const { toast, showToast, apiMessage, formatMoney, formatDate } = useAchats();
const { hasPermission } = usePermissions();

const MODES_PAIEMENT: Record<string, string> = {
    espece: 'Espèces',
    cheque: 'Chèque',
    virement: 'Virement',
    mobile: 'Mobile money',
    carte: 'Carte',
};

const TYPES_PAIEMENT: Record<string, string> = {
    avance: 'Avance',
    comptant: 'Comptant',
    acompte: 'Acompte',
    solde: 'Solde',
};

const STATUTS_PAIEMENT: Record<string, { label: string; classe: string }> = {
    en_attente: { label: 'En attente', classe: 'bg-amber-100 text-amber-700' },
    valide: { label: 'Validé', classe: 'bg-emerald-100 text-emerald-700' },
    rejete: { label: 'Rejeté', classe: 'bg-rose-100 text-rose-700' },
};

const loading = ref(true);
const creances = ref<any[]>([]);
const stats = ref<Record<string, any>>({});
const recherche = ref('');
const ouverts = ref<Record<number, boolean>>({});
const formData = ref<Record<string, any>>({ caisses: [] });

const menuOuvert = ref<{ id: number; top: number; left: number } | null>(null);

const detailModal = ref(false);
const detailFournisseur = ref<any>(null);

const paiementModal = ref(false);
const confirmationPaiement = ref(false);
const paiementFournisseur = ref<any>(null);
const paiementEnCours = ref(false);
const paiement = reactive<Record<string, any>>({
    ordre_id: '',
    montant: 0,
    caisse_id: '',
    type: 'solde',
    mode_paiement: 'espece',
    reference: '',
    date_paiement: new Date().toISOString().slice(0, 10),
    notes: '',
});

const historiqueModal = ref(false);
const historiqueFournisseur = ref<any>(null);
const historique = ref<any[]>([]);
const historiqueTotaux = ref<Record<string, any>>({});
const chargementHistorique = ref(false);

const paiementAValider = ref<any>(null);
const paiementARejeter = ref<any>(null);
const traitementPaiement = ref(false);

const caisses = computed<any[]>(() => formData.value?.caisses ?? []);
const peutValiderPaiement = computed<boolean>(() => hasPermission('achats.valider') || hasPermission('achats.action'));
const detailsValidationPaiement = computed<string[]>(() => {
    if (!paiementAValider.value) {
        return [];
    }
    return [
        `Fournisseur : ${historiqueFournisseur.value?.nom ?? '—'}`,
        `Ordre d’achat : ${paiementAValider.value.ordre?.numero ?? '—'}`,
        `Montant à débiter : ${formatMoney(paiementAValider.value.montant)}`,
        `Caisse : ${paiementAValider.value.caisse?.nom_caisse ?? '—'}`,
        `Mode : ${nomMode(paiementAValider.value.mode_paiement)} · Type : ${nomType(paiementAValider.value.type)}`,
    ];
});
const detailsRejetPaiement = computed<string[]>(() => {
    if (!paiementARejeter.value) {
        return [];
    }
    return [
        `Fournisseur : ${historiqueFournisseur.value?.nom ?? '—'}`,
        `Ordre d’achat : ${paiementARejeter.value.ordre?.numero ?? '—'}`,
        `Montant : ${formatMoney(paiementARejeter.value.montant)}`,
    ];
});
const ordresPayables = computed<any[]>(() => (paiementFournisseur.value?.ordres ?? []).filter((ordre: any) => Number(ordre.montant_restant) > 0));
const ordreSelectionnePaiement = computed<any | null>(
    () => ordresPayables.value.find((ordre: any) => String(ordre.id) === String(paiement.ordre_id)) ?? null,
);
const caisseSelectionneePaiement = computed<any | null>(
    () => caisses.value.find((caisse: any) => String(caisse.id) === String(paiement.caisse_id)) ?? null,
);
const detailsConfirmationPaiement = computed<string[]>(() => {
    const lignes: string[] = [
        `Fournisseur : ${paiementFournisseur.value?.nom ?? '—'}`,
        `Ordre d’achat : ${ordreSelectionnePaiement.value?.numero ?? '—'}`,
        `Montant : ${formatMoney(paiement.montant)}`,
        `Caisse : ${caisseSelectionneePaiement.value?.nom_caisse ?? '—'}`,
        `Mode : ${nomMode(paiement.mode_paiement)} · Type : ${nomType(paiement.type)}`,
        `Date : ${formatDate(paiement.date_paiement)}`,
    ];
    if (paiement.reference) {
        lignes.push(`Référence : ${paiement.reference}`);
    }
    return lignes;
});

function nomMode(mode: unknown): string {
    return MODES_PAIEMENT[String(mode)] ?? String(mode ?? '—');
}

function nomType(type: unknown): string {
    return TYPES_PAIEMENT[String(type)] ?? String(type ?? '—');
}

function statutPaiementLabel(statut: unknown): string {
    return STATUTS_PAIEMENT[String(statut)]?.label ?? String(statut ?? '—');
}

function statutPaiementClasse(statut: unknown): string {
    return STATUTS_PAIEMENT[String(statut)]?.classe ?? 'bg-slate-100 text-slate-600';
}

function basculer(id: number): void {
    ouverts.value[id] = !ouverts.value[id];
}

function statutLabel(statut: unknown): string {
    return STATUTS_ACHAT[String(statut)]?.label ?? String(statut ?? '—');
}

async function charger(): Promise<void> {
    loading.value = true;
    try {
        const [liste, statistiques] = await Promise.all([
            axiosInstance.get('/api/achats/creances', { params: { search: recherche.value || undefined, per_page: 50 } }),
            axiosInstance.get('/api/achats/creances/stats'),
        ]);
        creances.value = liste.data.data ?? [];
        stats.value = statistiques.data ?? {};
    } catch (error) {
        showToast(apiMessage(error, 'Impossible de charger les créances fournisseurs.'), 'error');
    } finally {
        loading.value = false;
    }
}

async function chargerReferences(): Promise<void> {
    try {
        const response = await axiosInstance.get('/api/achats/form-data');
        formData.value = response.data ?? { caisses: [] };
    } catch {
        formData.value = { caisses: [] };
    }
}

function ouvrirMenu(event: MouseEvent, fournisseur: any): void {
    event.stopPropagation();
    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();
    menuOuvert.value = {
        id: fournisseur.id,
        top: Math.max(8, Math.min(rect.bottom + 6, window.innerHeight - 190)),
        left: Math.max(8, Math.min(rect.right - 224, window.innerWidth - 236)),
    };
}

function ouvrirDetail(fournisseur: any): void {
    menuOuvert.value = null;
    detailFournisseur.value = fournisseur;
    detailModal.value = true;
}

function ouvrirPaiement(fournisseur: any): void {
    menuOuvert.value = null;
    paiementFournisseur.value = fournisseur;
    const premier = ordresPayables.value[0];
    paiement.ordre_id = premier?.id ?? '';
    paiement.montant = Number(premier?.montant_restant ?? 0);
    paiement.caisse_id = caisses.value[0]?.id ?? '';
    paiement.type = 'solde';
    paiement.mode_paiement = 'espece';
    paiement.reference = '';
    paiement.date_paiement = new Date().toISOString().slice(0, 10);
    paiement.notes = '';
    paiementModal.value = true;
}

function changerOrdrePaiement(): void {
    const ordre = ordreSelectionnePaiement.value;
    paiement.montant = Number(ordre?.montant_restant ?? 0);
}

function demanderConfirmationPaiement(): void {
    if (!paiement.ordre_id) {
        showToast('Sélectionnez l’ordre d’achat à régler.', 'warning');
        return;
    }
    const montant = Number(paiement.montant || 0);
    if (montant <= 0) {
        showToast('Saisissez un montant supérieur à zéro.', 'warning');
        return;
    }
    if (ordreSelectionnePaiement.value && montant > Number(ordreSelectionnePaiement.value.montant_restant) + 0.01) {
        showToast('Le montant dépasse le reste à payer de l’ordre.', 'warning');
        return;
    }
    if (!paiement.caisse_id) {
        showToast('Sélectionnez la caisse à débiter.', 'warning');
        return;
    }
    confirmationPaiement.value = true;
}

async function enregistrerPaiement(): Promise<void> {
    if (!paiement.ordre_id) {
        showToast('Sélectionnez l’ordre d’achat à régler.', 'warning');
        return;
    }
    const montant = Number(paiement.montant || 0);
    if (montant <= 0) {
        showToast('Saisissez un montant supérieur à zéro.', 'warning');
        return;
    }
    if (ordreSelectionnePaiement.value && montant > Number(ordreSelectionnePaiement.value.montant_restant) + 0.01) {
        showToast('Le montant dépasse le reste à payer de l’ordre.', 'warning');
        return;
    }
    if (!paiement.caisse_id) {
        showToast('Sélectionnez la caisse à débiter.', 'warning');
        return;
    }

    paiementEnCours.value = true;
    try {
        await axiosInstance.post(`/api/achats/ordres/${paiement.ordre_id}/paiements`, {
            montant,
            caisse_id: Number(paiement.caisse_id),
            type: paiement.type,
            mode_paiement: paiement.mode_paiement,
            reference: paiement.reference || null,
            date_paiement: paiement.date_paiement,
            notes: paiement.notes || null,
        });
        showToast('Paiement enregistré. Il est en attente de validation.', 'success');
        confirmationPaiement.value = false;
        paiementModal.value = false;
        await charger();
        await chargerReferences();
    } catch (error) {
        showToast(apiMessage(error, 'Le paiement a échoué.'), 'error');
    } finally {
        paiementEnCours.value = false;
    }
}

async function ouvrirHistorique(fournisseur: any): Promise<void> {
    menuOuvert.value = null;
    historiqueFournisseur.value = fournisseur;
    historique.value = [];
    historiqueTotaux.value = {};
    historiqueModal.value = true;
    await rechargerHistorique(fournisseur);
}

async function rafraichirHistorique(): Promise<void> {
    await charger();
    if (historiqueFournisseur.value) {
        await rechargerHistorique(historiqueFournisseur.value);
    }
}

async function rechargerHistorique(fournisseur: any): Promise<void> {
    chargementHistorique.value = true;
    try {
        const response = await axiosInstance.get(`/api/achats/fournisseurs/${fournisseur.id}/paiements`);
        historique.value = response.data?.paiements ?? [];
        historiqueTotaux.value = response.data?.totaux ?? {};
    } catch (error) {
        showToast(apiMessage(error, 'Impossible de charger l’historique des paiements.'), 'error');
    } finally {
        chargementHistorique.value = false;
    }
}

function ouvrirValidationPaiement(paiement: any): void {
    paiementAValider.value = paiement;
}

async function validerPaiement(): Promise<void> {
    if (!paiementAValider.value) {
        return;
    }

    traitementPaiement.value = true;
    try {
        await axiosInstance.post(`/api/achats/paiements/${paiementAValider.value.id}/valider`);
        showToast('Paiement validé et débité de la caisse.', 'success');
        paiementAValider.value = null;
        await rafraichirHistorique();
    } catch (error) {
        showToast(apiMessage(error, 'La validation du paiement a échoué.'), 'error');
    } finally {
        traitementPaiement.value = false;
    }
}

function ouvrirRejetPaiement(paiement: any): void {
    paiementARejeter.value = paiement;
}

async function rejeterPaiement(motif: string): Promise<void> {
    if (!paiementARejeter.value) {
        return;
    }

    traitementPaiement.value = true;
    try {
        await axiosInstance.post(`/api/achats/paiements/${paiementARejeter.value.id}/rejeter`, {
            motif: motif || null,
        });
        showToast('Paiement rejeté.', 'success');
        paiementARejeter.value = null;
        await rafraichirHistorique();
    } catch (error) {
        showToast(apiMessage(error, 'Le rejet du paiement a échoué.'), 'error');
    } finally {
        traitementPaiement.value = false;
    }
}

onMounted(() => {
    void charger();
    void chargerReferences();
});
</script>

<template>
    <div class="min-h-screen bg-gradient-to-b from-slate-50 via-slate-50 to-indigo-50/40 text-slate-800">
        <AchatsToast :toast="toast" />

        <div class="mx-auto w-full max-w-[1400px] space-y-5 px-4 py-5 lg:px-6">
            <header class="relative overflow-hidden rounded-3xl border border-indigo-100 bg-white shadow-sm">
                <div class="pointer-events-none absolute inset-y-0 right-0 w-2/3 bg-gradient-to-l from-rose-50 via-indigo-50/40 to-transparent"></div>
                <div class="relative flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between lg:p-6">
                    <div class="flex items-start gap-4">
                        <div
                            class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-rose-500 to-orange-500 text-white shadow-lg shadow-rose-500/25 sm:flex"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 2.25 15h-.375"
                                />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-rose-500 uppercase">Gestion commerciale · Achats</p>
                            <h1 class="mt-1 text-xl font-bold text-slate-900 lg:text-2xl">Créances fournisseurs</h1>
                            <p class="mt-1 max-w-3xl text-xs text-slate-500 lg:text-sm">
                                Suivez les dettes, avances et échéances par fournisseur. La dette est calculée sur le TTC moins les avoirs et
                                paiements.
                            </p>
                        </div>
                    </div>
                    <span
                        class="inline-flex w-fit items-center gap-1.5 rounded-full border border-rose-100 bg-rose-50 px-3 py-1 text-[11px] font-semibold text-rose-700"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                        {{ stats.fournisseurs_endettes ?? 0 }} fournisseur(s) endetté(s)
                    </span>
                </div>
            </header>

            <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <article class="relative overflow-hidden rounded-2xl border border-rose-200/70 bg-white p-4 shadow-sm">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-rose-400 to-pink-500"></div>
                    <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Dette totale</p>
                    <p class="mt-1 text-xl font-bold text-rose-600">{{ formatMoney(stats.dette_totale) }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">reste à régler</p>
                </article>
                <article class="relative overflow-hidden rounded-2xl border border-emerald-200/70 bg-white p-4 shadow-sm">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-400 to-teal-500"></div>
                    <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Avances fournisseurs</p>
                    <p class="mt-1 text-xl font-bold text-emerald-600">{{ formatMoney(stats.avances_totales) }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">déjà versées</p>
                </article>
                <article class="relative overflow-hidden rounded-2xl border border-amber-200/70 bg-white p-4 shadow-sm">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-400 to-orange-500"></div>
                    <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Ordres en retard</p>
                    <p class="mt-1 text-xl font-bold text-amber-600">{{ stats.ordres_en_retard ?? 0 }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">{{ formatMoney(stats.montant_en_retard) }} en retard</p>
                </article>
                <article class="relative overflow-hidden rounded-2xl border border-indigo-200/70 bg-white p-4 shadow-sm">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-400 to-violet-500"></div>
                    <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Fournisseurs endettés</p>
                    <p class="mt-1 text-xl font-bold text-indigo-700">{{ stats.fournisseurs_endettes ?? 0 }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">{{ stats.ordres_endettes ?? 0 }} ordre(s) ouvert(s)</p>
                </article>
            </section>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Situation par fournisseur</h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            <span class="font-semibold text-slate-600">{{ creances.length }}</span> fournisseur(s) avec des ordres ouverts
                        </p>
                    </div>
                    <form class="flex w-full gap-2 sm:w-auto" @submit.prevent="charger">
                        <div class="relative flex-1 sm:w-72">
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"
                                />
                            </svg>
                            <input
                                v-model="recherche"
                                type="search"
                                placeholder="Rechercher un fournisseur..."
                                class="w-full rounded-xl border-slate-200 py-2 pr-3 pl-9 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            />
                        </div>
                        <button
                            type="submit"
                            class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-slate-800"
                        >
                            Rechercher
                        </button>
                    </form>
                </div>

                <div v-if="loading" class="animate-pulse space-y-2 p-4">
                    <div v-for="n in 5" :key="n" class="h-16 rounded-2xl bg-slate-100"></div>
                </div>

                <div v-else-if="!creances.length" class="flex flex-col items-center gap-3 p-10 text-center">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-slate-700">Aucune créance fournisseur</p>
                        <p class="mt-1 text-xs text-slate-500">Tous les ordres sont réglés ou aucun achat n’est ouvert.</p>
                    </div>
                </div>

                <div v-else class="space-y-3 p-4">
                    <article
                        v-for="fournisseur in creances"
                        :key="fournisseur.id"
                        class="overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:border-indigo-200 hover:shadow-sm"
                    >
                        <div
                            class="flex w-full cursor-pointer flex-wrap items-center justify-between gap-4 p-4 text-left"
                            @click="basculer(fournisseur.id)"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-500 text-sm font-bold text-white shadow-sm"
                                >
                                    {{
                                        String(fournisseur.nom || '?')
                                            .charAt(0)
                                            .toUpperCase()
                                    }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-800">{{ fournisseur.nom }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ fournisseur.code }} · {{ fournisseur.telephone || '—' }}</p>
                                </div>
                            </div>
                            <div class="grid flex-1 grid-cols-2 gap-4 text-right sm:grid-cols-4">
                                <div>
                                    <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Dette</p>
                                    <p class="mt-0.5 text-sm font-semibold text-rose-600">{{ formatMoney(fournisseur.dette) }}</p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Avance</p>
                                    <p class="mt-0.5 text-sm font-semibold text-emerald-600">{{ formatMoney(fournisseur.avance) }}</p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Prochaine échéance</p>
                                    <p class="mt-0.5 text-sm font-medium text-slate-700">
                                        {{ formatDate(fournisseur.prochaine_echeance) }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">En retard</p>
                                    <p class="mt-0.5 text-sm font-semibold" :class="fournisseur.en_retard > 0 ? 'text-rose-600' : 'text-slate-500'">
                                        {{ fournisseur.en_retard }} ordre(s)
                                    </p>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <button
                                    type="button"
                                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600"
                                    title="Actions"
                                    @click="ouvrirMenu($event, fournisseur)"
                                >
                                    <svg viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4">
                                        <circle cx="5" cy="12" r="1.8" />
                                        <circle cx="12" cy="12" r="1.8" />
                                        <circle cx="19" cy="12" r="1.8" />
                                    </svg>
                                </button>
                                <span
                                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-400 transition"
                                    :class="ouverts[fournisseur.id] ? 'rotate-180 border-indigo-200 text-indigo-500' : ''"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </span>
                            </div>
                        </div>

                        <div v-if="ouverts[fournisseur.id]" class="border-t border-slate-100 bg-slate-50/40 p-4">
                            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                                <table class="min-w-full text-sm">
                                    <thead class="bg-slate-50/95">
                                        <tr class="text-left text-[10px] font-semibold tracking-[0.12em] text-slate-400 uppercase">
                                            <th class="px-4 py-3">Ordre</th>
                                            <th class="px-4 py-3">Commande</th>
                                            <th class="px-4 py-3">Échéance</th>
                                            <th class="px-4 py-3">Statut</th>
                                            <th class="px-4 py-3 text-right">TTC</th>
                                            <th class="px-4 py-3 text-right">Avoir</th>
                                            <th class="px-4 py-3 text-right">Payé</th>
                                            <th class="px-4 py-3 text-right">Reste</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <tr v-for="ordre in fournisseur.ordres" :key="ordre.id" class="transition-colors hover:bg-indigo-50/40">
                                            <td class="px-4 py-3 font-semibold text-slate-800">{{ ordre.numero }}</td>
                                            <td class="px-4 py-3 text-slate-500">{{ formatDate(ordre.date_commande) }}</td>
                                            <td
                                                class="px-4 py-3 whitespace-nowrap"
                                                :class="ordre.en_retard ? 'font-semibold text-rose-600' : 'text-slate-500'"
                                            >
                                                {{ formatDate(ordre.date_echeance) }}
                                            </td>
                                            <td class="px-4 py-3">
                                                <span
                                                    class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-semibold whitespace-nowrap text-slate-600"
                                                >
                                                    {{ statutLabel(ordre.statut) }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">{{ formatMoney(ordre.total_ttc) }}</td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap text-amber-600">
                                                {{ formatMoney(ordre.montant_avoir) }}
                                            </td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap text-emerald-600">
                                                {{ formatMoney(ordre.montant_paye) }}
                                            </td>
                                            <td class="px-4 py-3 text-right font-semibold whitespace-nowrap text-rose-600">
                                                {{ formatMoney(ordre.montant_restant) }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </div>

        <div v-if="menuOuvert" class="fixed inset-0 z-[1990]" @click="menuOuvert = null"></div>
        <div
            v-if="menuOuvert"
            class="fixed z-[2000] w-56 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 shadow-xl shadow-slate-900/10"
            :style="{ top: menuOuvert.top + 'px', left: menuOuvert.left + 'px' }"
        >
            <button
                type="button"
                class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-xs font-medium text-slate-700 transition hover:bg-slate-50"
                @click="ouvrirDetail(creances.find((f) => f.id === menuOuvert?.id))"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 text-indigo-500">
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M2.25 12s3.75-7.5 9.75-7.5S21.75 12 21.75 12s-3.75 7.5-9.75 7.5S2.25 12 2.25 12Z"
                    />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
                Détail de la créance
            </button>
            <button
                type="button"
                class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-xs font-medium text-slate-700 transition hover:bg-slate-50"
                @click="ouvrirPaiement(creances.find((f) => f.id === menuOuvert?.id))"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 text-emerald-500">
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"
                    />
                </svg>
                Enregistrer un paiement
            </button>
            <button
                type="button"
                class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-xs font-medium text-slate-700 transition hover:bg-slate-50"
                @click="ouvrirHistorique(creances.find((f) => f.id === menuOuvert?.id))"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                Historique des paiements
            </button>
        </div>

        <div
            v-if="detailModal"
            class="fixed inset-0 z-[80] flex items-start justify-center overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm sm:p-6"
        >
            <div class="my-6 w-full max-w-5xl overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-200/60">
                <div
                    class="flex items-start justify-between gap-4 border-b border-slate-100 bg-gradient-to-r from-slate-900 to-indigo-900 px-6 py-5 text-white"
                >
                    <div>
                        <p class="text-[11px] font-semibold tracking-[0.18em] text-indigo-200 uppercase">Détail de la créance</p>
                        <h3 class="mt-1 text-xl font-semibold">{{ detailFournisseur?.nom }}</h3>
                        <p class="mt-1 text-xs text-indigo-100/80">{{ detailFournisseur?.code }} · {{ detailFournisseur?.telephone || '—' }}</p>
                    </div>
                    <button
                        type="button"
                        class="rounded-xl bg-white/10 px-3 py-1.5 text-xs font-medium text-white ring-1 ring-white/20 transition hover:bg-white/20"
                        @click="detailModal = false"
                    >
                        Fermer
                    </button>
                </div>
                <div class="space-y-5 p-6">
                    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <article class="rounded-2xl border border-rose-200/70 bg-rose-50/50 p-4">
                            <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Dette</p>
                            <p class="mt-1 text-lg font-bold text-rose-600">{{ formatMoney(detailFournisseur?.dette) }}</p>
                        </article>
                        <article class="rounded-2xl border border-emerald-200/70 bg-emerald-50/50 p-4">
                            <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Avance</p>
                            <p class="mt-1 text-lg font-bold text-emerald-600">{{ formatMoney(detailFournisseur?.avance) }}</p>
                        </article>
                        <article class="rounded-2xl border border-slate-200 bg-slate-50/60 p-4">
                            <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Prochaine échéance</p>
                            <p class="mt-1 text-lg font-semibold text-slate-800">{{ formatDate(detailFournisseur?.prochaine_echeance) }}</p>
                        </article>
                        <article class="rounded-2xl border border-amber-200/70 bg-amber-50/50 p-4">
                            <p class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Ordres en retard</p>
                            <p class="mt-1 text-lg font-bold text-amber-600">{{ detailFournisseur?.en_retard ?? 0 }}</p>
                        </article>
                    </section>

                    <section class="overflow-hidden rounded-2xl border border-slate-200">
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-slate-50">
                                    <tr class="text-left text-[10px] font-semibold tracking-[0.12em] text-slate-400 uppercase">
                                        <th class="px-4 py-3">Ordre</th>
                                        <th class="px-4 py-3">Commande</th>
                                        <th class="px-4 py-3">Échéance</th>
                                        <th class="px-4 py-3">Statut</th>
                                        <th class="px-4 py-3 text-right">TTC</th>
                                        <th class="px-4 py-3 text-right">Payé</th>
                                        <th class="px-4 py-3 text-right">Reste</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="ordre in detailFournisseur?.ordres ?? []" :key="ordre.id">
                                        <td class="px-4 py-3 font-semibold text-slate-800">{{ ordre.numero }}</td>
                                        <td class="px-4 py-3 text-slate-500">{{ formatDate(ordre.date_commande) }}</td>
                                        <td class="px-4 py-3" :class="ordre.en_retard ? 'font-semibold text-rose-600' : 'text-slate-500'">
                                            {{ formatDate(ordre.date_echeance) }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-semibold text-slate-600">
                                                {{ statutLabel(ordre.statut) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right">{{ formatMoney(ordre.total_ttc) }}</td>
                                        <td class="px-4 py-3 text-right text-emerald-600">{{ formatMoney(ordre.montant_paye) }}</td>
                                        <td class="px-4 py-3 text-right font-semibold text-rose-600">{{ formatMoney(ordre.montant_restant) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <div class="flex justify-end">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-indigo-700"
                            @click="
                                detailModal = false;
                                ouvrirPaiement(detailFournisseur);
                            "
                        >
                            Enregistrer un paiement
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="paiementModal"
            class="fixed inset-0 z-[80] flex items-start justify-center overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm sm:p-6"
        >
            <div class="my-6 w-full max-w-2xl overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-200/60">
                <div class="border-b border-slate-100 bg-gradient-to-r from-emerald-600 to-teal-600 px-6 py-5 text-white">
                    <p class="text-[11px] font-semibold tracking-[0.18em] text-emerald-100 uppercase">Paiement fournisseur</p>
                    <h3 class="mt-1 text-xl font-semibold">{{ paiementFournisseur?.nom }}</h3>
                    <p class="mt-1 text-xs text-emerald-100/90">Dette actuelle : {{ formatMoney(paiementFournisseur?.dette) }}</p>
                </div>
                <div class="space-y-4 p-6">
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-600"
                            >Ordre d’achat à régler <span class="text-rose-500">*</span></label
                        >
                        <select
                            v-model="paiement.ordre_id"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10"
                            @change="changerOrdrePaiement"
                        >
                            <option value="" disabled>Sélectionner un ordre</option>
                            <option v-for="ordre in ordresPayables" :key="ordre.id" :value="ordre.id">
                                {{ ordre.numero }} — reste {{ formatMoney(ordre.montant_restant) }}
                            </option>
                        </select>
                        <p v-if="!ordresPayables.length" class="mt-1 text-xs text-amber-600">
                            Aucun ordre avec un reste à payer pour ce fournisseur.
                        </p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-medium text-slate-600">Montant <span class="text-rose-500">*</span></label>
                            <input
                                v-model.number="paiement.montant"
                                type="number"
                                min="0.01"
                                step="0.01"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10"
                            />
                            <p v-if="ordreSelectionnePaiement" class="mt-1 text-[11px] text-slate-500">
                                Reste à payer : {{ formatMoney(ordreSelectionnePaiement.montant_restant) }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-medium text-slate-600">Caisse <span class="text-rose-500">*</span></label>
                            <select
                                v-model="paiement.caisse_id"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10"
                            >
                                <option value="" disabled>Sélectionner une caisse</option>
                                <option v-for="caisse in caisses" :key="caisse.id" :value="caisse.id">
                                    {{ caisse.nom_caisse }} — {{ formatMoney(caisse.solde) }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-medium text-slate-600">Mode de paiement</label>
                            <select v-model="paiement.mode_paiement" class="w-full rounded-xl border-slate-200 text-sm shadow-sm">
                                <option v-for="(label, value) in MODES_PAIEMENT" :key="value" :value="value">{{ label }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-medium text-slate-600">Type</label>
                            <select v-model="paiement.type" class="w-full rounded-xl border-slate-200 text-sm shadow-sm">
                                <option v-for="(label, value) in TYPES_PAIEMENT" :key="value" :value="value">{{ label }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-medium text-slate-600">Date de paiement</label>
                            <input v-model="paiement.date_paiement" type="date" class="w-full rounded-xl border-slate-200 text-sm shadow-sm" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-medium text-slate-600">Référence</label>
                            <input
                                v-model="paiement.reference"
                                type="text"
                                placeholder="N° chèque, transaction..."
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400"
                            />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-600">Notes</label>
                        <textarea
                            v-model="paiement.notes"
                            rows="2"
                            class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400"
                            placeholder="Observation éventuelle..."
                        ></textarea>
                    </div>
                    <div class="flex justify-end gap-3 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            :disabled="paiementEnCours"
                            @click="paiementModal = false"
                        >
                            Annuler
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60"
                            :disabled="paiementEnCours || !ordresPayables.length"
                            @click="demanderConfirmationPaiement"
                        >
                            <svg v-if="paiementEnCours" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            {{ paiementEnCours ? 'Enregistrement...' : 'Enregistrer le paiement' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="historiqueModal"
            class="fixed inset-0 z-[80] flex items-start justify-center overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm sm:p-6"
        >
            <div class="my-6 w-full max-w-4xl overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-200/60">
                <div
                    class="flex items-start justify-between gap-4 border-b border-slate-100 bg-gradient-to-r from-slate-900 to-slate-800 px-6 py-5 text-white"
                >
                    <div>
                        <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-300 uppercase">Historique des paiements</p>
                        <h3 class="mt-1 text-xl font-semibold">{{ historiqueFournisseur?.nom }}</h3>
                        <p class="mt-1 text-xs text-slate-300">
                            Payé (validé) : <span class="font-semibold text-emerald-300">{{ formatMoney(historiqueTotaux.montant) }}</span>
                            <span v-if="Number(historiqueTotaux.en_attente ?? 0) > 0" class="ml-2 font-semibold text-amber-300">
                                · En attente : {{ formatMoney(historiqueTotaux.en_attente) }}
                            </span>
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-xl bg-white/10 px-3 py-1.5 text-xs font-medium text-white ring-1 ring-white/20 transition hover:bg-white/20"
                        @click="historiqueModal = false"
                    >
                        Fermer
                    </button>
                </div>
                <div class="p-6">
                    <div v-if="chargementHistorique" class="animate-pulse space-y-2">
                        <div v-for="n in 4" :key="n" class="h-14 rounded-2xl bg-slate-100"></div>
                    </div>
                    <div v-else-if="!historique.length" class="flex flex-col items-center gap-3 py-10 text-center">
                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </div>
                        <p class="text-sm font-semibold text-slate-700">Aucun paiement enregistré</p>
                        <p class="text-xs text-slate-500">Les paiements effectués sur les ordres de ce fournisseur apparaîtront ici.</p>
                    </div>
                    <div v-else class="overflow-hidden rounded-2xl border border-slate-200">
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-slate-50">
                                    <tr class="text-left text-[10px] font-semibold tracking-[0.12em] text-slate-400 uppercase">
                                        <th class="px-4 py-3">Date</th>
                                        <th class="px-4 py-3">Ordre</th>
                                        <th class="px-4 py-3">Mode</th>
                                        <th class="px-4 py-3">Type</th>
                                        <th class="px-4 py-3">Référence</th>
                                        <th class="px-4 py-3">Statut</th>
                                        <th class="px-4 py-3 text-right">Montant</th>
                                        <th class="px-4 py-3 text-right">Reçu</th>
                                        <th class="px-4 py-3 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="item in historique" :key="item.id" class="transition hover:bg-slate-50/70">
                                        <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ formatDate(item.date_paiement) }}</td>
                                        <td class="px-4 py-3 font-medium text-slate-800">{{ item.ordre?.numero ?? '—' }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ nomMode(item.mode_paiement) }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ nomType(item.type) }}</td>
                                        <td class="px-4 py-3 text-slate-500">{{ item.reference || '—' }}</td>
                                        <td class="px-4 py-3">
                                            <span
                                                class="rounded-full px-2.5 py-0.5 text-[10px] font-semibold whitespace-nowrap"
                                                :class="statutPaiementClasse(item.statut)"
                                            >
                                                {{ statutPaiementLabel(item.statut) }}
                                            </span>
                                            <p v-if="item.statut === 'rejete' && item.motif_rejet" class="mt-1 text-[10px] text-rose-500">
                                                {{ item.motif_rejet }}
                                            </p>
                                        </td>
                                        <td class="px-4 py-3 text-right font-semibold text-emerald-600">{{ formatMoney(item.montant) }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <a
                                                :href="`/api/achats/paiements/${item.id}/recu`"
                                                target="_blank"
                                                rel="noopener"
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-[11px] font-semibold text-indigo-700 transition hover:bg-indigo-100"
                                            >
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"
                                                    />
                                                </svg>
                                                PDF
                                            </a>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <div v-if="item.statut === 'en_attente' && peutValiderPaiement" class="flex justify-end gap-1.5">
                                                <button
                                                    type="button"
                                                    class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-100"
                                                    @click="ouvrirValidationPaiement(item)"
                                                >
                                                    Valider
                                                </button>
                                                <button
                                                    type="button"
                                                    class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700 transition hover:bg-rose-100"
                                                    @click="ouvrirRejetPaiement(item)"
                                                >
                                                    Rejeter
                                                </button>
                                            </div>
                                            <span v-else class="text-[11px] text-slate-400">—</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <AchatsConfirmModal
            :show="confirmationPaiement"
            title="Enregistrer le paiement fournisseur"
            message="Le paiement sera enregistré en attente de validation. La caisse ne sera débitée qu’après validation par un responsable."
            :details="detailsConfirmationPaiement"
            confirm-label="Enregistrer le paiement"
            confirm-class="bg-emerald-600 hover:bg-emerald-700"
            :processing="paiementEnCours"
            @cancel="confirmationPaiement = false"
            @confirm="enregistrerPaiement"
        />

        <AchatsConfirmModal
            :show="!!paiementAValider"
            title="Valider le paiement fournisseur"
            message="La validation débite définitivement la caisse et met à jour le solde du fournisseur."
            :details="detailsValidationPaiement"
            confirm-label="Valider le paiement"
            confirm-class="bg-emerald-600 hover:bg-emerald-700"
            :processing="traitementPaiement"
            @cancel="paiementAValider = null"
            @confirm="validerPaiement"
        />

        <AchatsConfirmModal
            :show="!!paiementARejeter"
            title="Rejeter le paiement fournisseur"
            message="Le paiement sera rejeté et aucun débit de caisse ne sera effectué."
            :details="detailsRejetPaiement"
            :require-motif="true"
            motif-label="Motif du rejet"
            confirm-label="Rejeter le paiement"
            confirm-class="bg-rose-600 hover:bg-rose-700"
            :processing="traitementPaiement"
            @cancel="paiementARejeter = null"
            @confirm="rejeterPaiement"
        />
    </div>
</template>
