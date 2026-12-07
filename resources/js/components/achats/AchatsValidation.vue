<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { computed, onMounted, ref } from 'vue';
import AchatsConfirmModal from './AchatsConfirmModal.vue';
import AchatsDetail from './AchatsDetail.vue';
import AchatsToast from './AchatsToast.vue';
import { useAchats } from './useAchats';

const { toast, showToast, apiMessage, formatMoney, formatDate, statutLabel, statutClasse } = useAchats();

const loading = ref(true);
const traitement = ref(false);
const ordres = ref<any[]>([]);
const stats = ref<Record<string, any>>({});
const ordreSelectionne = ref<Record<string, any> | null>(null);
const action = ref<'valider' | 'rejeter' | null>(null);

const totalAttente = computed<number>(() => Number(stats.value?.en_attente ?? ordres.value.length));

async function charger(): Promise<void> {
    loading.value = true;
    try {
        const [liste, statistiques] = await Promise.all([
            axiosInstance.get('/api/achats/ordres', { params: { statut: 'en_attente_validation', per_page: 50 } }),
            axiosInstance.get('/api/achats/stats'),
        ]);
        ordres.value = liste.data.data ?? [];
        stats.value = statistiques.data ?? {};
        if (ordreSelectionne.value) {
            const encore = ordres.value.find((ordre) => ordre.id === ordreSelectionne.value?.id);
            ordreSelectionne.value = encore ?? null;
        }
    } catch (error) {
        showToast(apiMessage(error, 'Impossible de charger les ordres à valider.'), 'error');
    } finally {
        loading.value = false;
    }
}

async function selectionner(ordre: Record<string, any>): Promise<void> {
    try {
        const response = await axiosInstance.get(`/api/achats/ordres/${ordre.id}`);
        ordreSelectionne.value = response.data;
    } catch (error) {
        showToast(apiMessage(error, 'Impossible de charger le détail de l’ordre.'), 'error');
    }
}

function demander(actionChoisie: 'valider' | 'rejeter'): void {
    if (!ordreSelectionne.value) {
        showToast('Sélectionnez un ordre d’achat.', 'warning');
        return;
    }
    action.value = actionChoisie;
}

async function confirmer(motif: string): Promise<void> {
    if (!ordreSelectionne.value || !action.value) {
        return;
    }
    traitement.value = true;
    try {
        if (action.value === 'valider') {
            await axiosInstance.post(`/api/achats/ordres/${ordreSelectionne.value.id}/valider`);
            showToast(`Ordre ${ordreSelectionne.value.numero} validé. La réception peut être enregistrée.`, 'success');
        } else {
            await axiosInstance.post(`/api/achats/ordres/${ordreSelectionne.value.id}/rejeter`, { motif });
            showToast(`Ordre ${ordreSelectionne.value.numero} rejeté.`, 'warning');
        }
        ordreSelectionne.value = null;
        action.value = null;
        await charger();
    } catch (error) {
        showToast(apiMessage(error, 'Le traitement de l’ordre a échoué.'), 'error');
    } finally {
        traitement.value = false;
    }
}

onMounted(charger);
</script>

<template>
    <div class="min-h-screen bg-slate-50 p-4 text-slate-800 md:p-6">
        <AchatsToast :toast="toast" />

        <header class="mx-auto max-w-7xl">
            <div class="rounded-3xl bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 p-6 text-white shadow-lg">
                <p class="text-xs font-medium tracking-widest text-amber-100 uppercase">Gestion commerciale · Achats</p>
                <h1 class="mt-2 text-2xl font-semibold">Validation des ordres d’achat</h1>
                <p class="mt-1 max-w-3xl text-sm text-amber-50">
                    Contrôlez le fournisseur, les montants et le mode de règlement avant de valider. Le rejet doit être motivé.
                </p>
            </div>
        </header>

        <main class="mx-auto mt-6 max-w-7xl">
            <div class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="rounded-2xl border border-amber-200 bg-white p-4">
                    <p class="text-xs text-slate-500">En attente</p>
                    <p class="mt-1 text-2xl font-semibold text-amber-600">{{ totalAttente }}</p>
                </div>
                <div class="rounded-2xl border border-sky-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Montant engagé</p>
                    <p class="mt-1 text-2xl font-semibold text-sky-700">{{ formatMoney(stats.montant_engage) }}</p>
                </div>
                <div class="rounded-2xl border border-rose-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Créances fournisseurs</p>
                    <p class="mt-1 text-2xl font-semibold text-rose-600">{{ formatMoney(stats.dette_fournisseurs) }}</p>
                </div>
            </div>

            <div v-if="loading" class="animate-pulse space-y-3">
                <div class="h-20 rounded-2xl bg-slate-200"></div>
                <div class="h-64 rounded-2xl bg-slate-200"></div>
            </div>

            <div v-else class="grid grid-cols-1 gap-5 xl:grid-cols-5">
                <section class="xl:col-span-2">
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-semibold text-slate-800">File d’attente</h2>
                            <button class="text-xs font-medium text-indigo-600 hover:text-indigo-700" @click="charger">Rafraîchir</button>
                        </div>
                        <p v-if="!ordres.length" class="mt-4 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-700">
                            Aucun ordre d’achat en attente de validation.
                        </p>
                        <div v-else class="mt-3 space-y-2">
                            <button
                                v-for="ordre in ordres"
                                :key="ordre.id"
                                type="button"
                                class="w-full rounded-xl border p-3 text-left transition"
                                :class="
                                    ordreSelectionne?.id === ordre.id
                                        ? 'border-indigo-400 bg-indigo-50 ring-2 ring-indigo-500/20'
                                        : 'border-slate-200 hover:border-slate-300 hover:bg-slate-50'
                                "
                                @click="selectionner(ordre)"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-800">{{ ordre.numero }}</p>
                                        <p class="text-xs text-slate-500">{{ ordre.fournisseur?.nom }}</p>
                                    </div>
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-medium" :class="statutClasse(ordre.statut)">
                                        {{ statutLabel(ordre.statut) }}
                                    </span>
                                </div>
                                <div class="mt-2 flex items-center justify-between text-xs text-slate-500">
                                    <span>{{ formatDate(ordre.date_commande) }}</span>
                                    <span class="font-semibold text-slate-700">{{ formatMoney(ordre.total_ttc) }}</span>
                                </div>
                            </button>
                        </div>
                    </div>
                </section>

                <section class="xl:col-span-3">
                    <div
                        v-if="!ordreSelectionne"
                        class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500"
                    >
                        Sélectionnez un ordre d’achat dans la file d’attente pour afficher son détail.
                    </div>
                    <div v-else class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4">
                            <div>
                                <p class="text-xs text-slate-500">Ordre sélectionné</p>
                                <p class="text-lg font-semibold text-slate-800">{{ ordreSelectionne.numero }}</p>
                            </div>
                            <div class="flex gap-2">
                                <button
                                    type="button"
                                    class="rounded-xl border border-rose-200 px-4 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50"
                                    :disabled="traitement"
                                    @click="demander('rejeter')"
                                >
                                    Rejeter
                                </button>
                                <button
                                    type="button"
                                    class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700"
                                    :disabled="traitement"
                                    @click="demander('valider')"
                                >
                                    Valider l’ordre
                                </button>
                            </div>
                        </div>
                        <AchatsDetail :ordre="ordreSelectionne" />
                    </div>
                </section>
            </div>
        </main>

        <AchatsConfirmModal
            :show="action !== null"
            :title="action === 'valider' ? 'Valider l’ordre d’achat' : 'Rejeter l’ordre d’achat'"
            :message="
                action === 'valider'
                    ? 'La validation engage l’entreprise et déclenche le décaissement prévu (comptant ou avance).'
                    : 'Indiquez le motif du rejet. L’ordre pourra être corrigé puis soumis à nouveau.'
            "
            :details="
                ordreSelectionne
                    ? [
                          `Ordre : ${ordreSelectionne.numero}`,
                          `Fournisseur : ${ordreSelectionne.fournisseur?.nom}`,
                          `Total TTC : ${formatMoney(ordreSelectionne.total_ttc)}`,
                      ]
                    : []
            "
            :confirm-label="action === 'valider' ? 'Valider' : 'Rejeter'"
            :confirm-class="action === 'valider' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'"
            :require-motif="action === 'rejeter'"
            motif-label="Motif du rejet"
            :processing="traitement"
            @cancel="action = null"
            @confirm="confirmer"
        />
    </div>
</template>
