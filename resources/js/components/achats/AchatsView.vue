<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { onMounted, ref, watch } from 'vue';
import AchatsDetail from './AchatsDetail.vue';
import AchatsToast from './AchatsToast.vue';
import { STATUTS_ACHAT, useAchats } from './useAchats';

const { toast, showToast, apiMessage, formatMoney, formatDate, statutLabel, statutClasse } = useAchats();

const loading = ref(true);
const ordres = ref<any[]>([]);
const stats = ref<Record<string, any>>({});
const ordreSelectionne = ref<Record<string, any> | null>(null);
const recherche = ref('');
const statut = ref('');
const page = ref(1);
const dernierePage = ref(1);
const total = ref(0);

let rechercheTimer: ReturnType<typeof setTimeout> | null = null;

async function charger(): Promise<void> {
    loading.value = true;
    try {
        const [liste, statistiques] = await Promise.all([
            axiosInstance.get('/api/achats/ordres', {
                params: { search: recherche.value || undefined, statut: statut.value || undefined, page: page.value, per_page: 20 },
            }),
            axiosInstance.get('/api/achats/stats'),
        ]);
        ordres.value = liste.data.data ?? [];
        dernierePage.value = liste.data.last_page ?? 1;
        total.value = liste.data.total ?? 0;
        stats.value = statistiques.data ?? {};
    } catch (error) {
        showToast(apiMessage(error, 'Impossible de charger les ordres d’achat.'), 'error');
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

watch(recherche, () => {
    if (rechercheTimer) {
        clearTimeout(rechercheTimer);
    }
    rechercheTimer = setTimeout(() => {
        page.value = 1;
        charger();
    }, 350);
});

watch(statut, () => {
    page.value = 1;
    charger();
});

function changerPage(nouvellePage: number): void {
    if (nouvellePage < 1 || nouvellePage > dernierePage.value) {
        return;
    }
    page.value = nouvellePage;
    charger();
}

onMounted(charger);
</script>

<template>
    <div class="min-h-screen bg-slate-50 p-4 text-slate-800 md:p-6">
        <AchatsToast :toast="toast" />

        <header class="mx-auto max-w-7xl">
            <div class="rounded-3xl bg-gradient-to-r from-slate-800 via-slate-700 to-indigo-800 p-6 text-white shadow-lg">
                <p class="text-xs font-medium tracking-widest text-slate-300 uppercase">Gestion commerciale · Achats</p>
                <h1 class="mt-2 text-2xl font-semibold">Suivi des ordres d’achat</h1>
                <p class="mt-1 max-w-3xl text-sm text-slate-300">
                    Consultez l’historique complet, les réceptions, les bons d’entrée et les paiements fournisseurs.
                </p>
            </div>
        </header>

        <main class="mx-auto mt-6 max-w-7xl">
            <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-5">
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Total</p>
                    <p class="mt-1 text-xl font-semibold text-slate-800">{{ stats.total ?? 0 }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <p class="text-xs text-slate-500">En attente</p>
                    <p class="mt-1 text-xl font-semibold text-amber-600">{{ stats.en_attente ?? 0 }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Validés</p>
                    <p class="mt-1 text-xl font-semibold text-sky-700">{{ stats.valides ?? 0 }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Reçus / clôturés</p>
                    <p class="mt-1 text-xl font-semibold text-emerald-700">{{ stats.recus ?? 0 }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Dette fournisseurs</p>
                    <p class="mt-1 text-xl font-semibold text-rose-600">{{ formatMoney(stats.dette_fournisseurs) }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 xl:grid-cols-5">
                <section class="xl:col-span-3">
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex flex-wrap items-center gap-3">
                            <input
                                v-model="recherche"
                                type="text"
                                placeholder="Rechercher un numéro, un fournisseur..."
                                class="min-w-56 flex-1 rounded-xl border-slate-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            />
                            <select v-model="statut" class="rounded-xl border-slate-200 text-sm shadow-sm">
                                <option value="">Tous les statuts</option>
                                <option v-for="(meta, value) in STATUTS_ACHAT" :key="value" :value="value">{{ meta.label }}</option>
                            </select>
                        </div>

                        <p v-if="!loading && !ordres.length" class="mt-4 rounded-xl bg-slate-50 p-4 text-sm text-slate-500">
                            Aucun ordre d’achat ne correspond à votre recherche.
                        </p>

                        <div v-if="loading" class="mt-4 animate-pulse space-y-2">
                            <div v-for="n in 5" :key="n" class="h-16 rounded-xl bg-slate-100"></div>
                        </div>

                        <div v-else class="mt-4 overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead>
                                    <tr class="border-b border-slate-200 text-left text-[11px] tracking-wide text-slate-500 uppercase">
                                        <th class="py-2 pr-4">Numéro</th>
                                        <th class="py-2 pr-4">Fournisseur</th>
                                        <th class="py-2 pr-4">Date</th>
                                        <th class="py-2 pr-4">Statut</th>
                                        <th class="py-2 pr-4 text-right">Total TTC</th>
                                        <th class="py-2 text-right">Reste</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="ordre in ordres"
                                        :key="ordre.id"
                                        class="cursor-pointer border-b border-slate-100 last:border-0 hover:bg-slate-50"
                                        :class="ordreSelectionne?.id === ordre.id ? 'bg-indigo-50/60' : ''"
                                        @click="selectionner(ordre)"
                                    >
                                        <td class="py-2 pr-4 font-medium text-slate-800">{{ ordre.numero }}</td>
                                        <td class="py-2 pr-4">{{ ordre.fournisseur?.nom }}</td>
                                        <td class="py-2 pr-4 text-slate-500">{{ formatDate(ordre.date_commande) }}</td>
                                        <td class="py-2 pr-4">
                                            <span class="rounded-full px-2 py-0.5 text-[10px] font-medium" :class="statutClasse(ordre.statut)">
                                                {{ statutLabel(ordre.statut) }}
                                            </span>
                                        </td>
                                        <td class="py-2 pr-4 text-right font-medium">{{ formatMoney(ordre.total_ttc) }}</td>
                                        <td class="py-2 text-right text-rose-600">{{ formatMoney(ordre.montant_restant) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4 flex items-center justify-between text-xs text-slate-500">
                            <span>{{ total }} ordre(s)</span>
                            <div class="flex items-center gap-2">
                                <button
                                    class="rounded-lg border px-2 py-1 hover:bg-slate-50 disabled:opacity-40"
                                    :disabled="page <= 1"
                                    @click="changerPage(page - 1)"
                                >
                                    Précédent
                                </button>
                                <span>Page {{ page }} / {{ dernierePage }}</span>
                                <button
                                    class="rounded-lg border px-2 py-1 hover:bg-slate-50 disabled:opacity-40"
                                    :disabled="page >= dernierePage"
                                    @click="changerPage(page + 1)"
                                >
                                    Suivant
                                </button>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="xl:col-span-2">
                    <div
                        v-if="!ordreSelectionne"
                        class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500"
                    >
                        Sélectionnez un ordre pour afficher son détail.
                    </div>
                    <div v-else class="space-y-4">
                        <div class="rounded-2xl border border-slate-200 bg-white p-4">
                            <p class="text-xs text-slate-500">Ordre sélectionné</p>
                            <p class="text-lg font-semibold text-slate-800">{{ ordreSelectionne.numero }}</p>
                            <p class="text-sm text-slate-500">{{ ordreSelectionne.fournisseur?.nom }}</p>
                        </div>
                        <AchatsDetail :ordre="ordreSelectionne" />
                    </div>
                </section>
            </div>
        </main>
    </div>
</template>
