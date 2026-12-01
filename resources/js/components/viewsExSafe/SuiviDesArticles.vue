<template>
    <div class="suivi-des-articles min-h-screen bg-gradient-to-br from-green-50 to-orange-50">
        <div class="border-b border-gray-200 bg-white px-6 py-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Suivi des articles</h1>
                    <p class="mt-1 text-sm text-gray-600">Historique des mouvements (entrées, sorties, transferts) par article et agence</p>
                </div>
                <div class="flex gap-3">
                    <button
                        type="button"
                        @click="rechercher"
                        :disabled="loading || !filters.article_id"
                        class="inline-flex items-center rounded-md border border-transparent bg-green-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 disabled:opacity-50"
                    >
                        Rechercher
                    </button>
                    <a
                        v-if="canExport"
                        :href="exportPdfUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center rounded-md border border-transparent bg-orange-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-orange-700"
                    >
                        Export PDF
                    </a>
                </div>
            </div>
        </div>

        <div class="border-b border-gray-200 bg-gray-50 px-6 py-4">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-6">
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Article (obligatoire)</label>
                    <select
                        v-model="filters.article_id"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:ring-green-500"
                    >
                        <option value="">Sélectionner un article</option>
                        <option v-for="a in filterOptions.articles" :key="a.id" :value="a.id">{{ a.code }} – {{ a.nom }}</option>
                    </select>
                </div>
                <div v-if="canFilterAllAgencies">
                    <label class="mb-2 block text-sm font-medium text-gray-700">Agence</label>
                    <select
                        v-model="filters.agency_id"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:ring-green-500"
                    >
                        <option value="">Toutes</option>
                        <option v-for="ag in filterOptions.agences" :key="ag.id" :value="ag.id">{{ ag.libelle }} – {{ ag.ville }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Date début</label>
                    <input
                        v-model="filters.date_from"
                        type="date"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:ring-green-500"
                    />
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Date fin</label>
                    <input
                        v-model="filters.date_to"
                        type="date"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:ring-green-500"
                    />
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Type</label>
                    <select
                        v-model="filters.type"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:ring-green-500"
                    >
                        <option value="">Tous</option>
                        <option value="IN">Entrée</option>
                        <option value="OUT">Sortie</option>
                        <option value="TRANSFER">Transfert</option>
                    </select>
                </div>
            </div>
        </div>

        <div v-if="!filters.article_id" class="bg-white px-6 py-12 text-center text-gray-500">
            Sélectionnez un article et cliquez sur Rechercher pour afficher l'historique.
        </div>

        <template v-else>
            <div v-if="loading" class="flex items-center justify-center py-12">
                <svg class="h-8 w-8 animate-spin text-green-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path
                        class="opacity-75"
                        fill="currentColor"
                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                    ></path>
                </svg>
            </div>

            <template v-else>
                <div class="border-b border-gray-200 bg-white px-6 py-4">
                    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                        <div class="rounded-lg bg-gray-50 p-4">
                            <p class="text-sm font-medium text-gray-600">Stock initial</p>
                            <p class="text-xl font-bold text-gray-900">{{ formatNum(summary.stock_initial) }}</p>
                        </div>
                        <div class="rounded-lg bg-green-50 p-4">
                            <p class="text-sm font-medium text-green-700">Total entrées</p>
                            <p class="text-xl font-bold text-green-800">{{ formatNum(summary.total_in) }}</p>
                        </div>
                        <div class="rounded-lg bg-red-50 p-4">
                            <p class="text-sm font-medium text-red-700">Total sorties</p>
                            <p class="text-xl font-bold text-red-800">{{ formatNum(summary.total_out) }}</p>
                        </div>
                        <div class="rounded-lg bg-blue-50 p-4">
                            <p class="text-sm font-medium text-blue-700">Stock final</p>
                            <p class="text-xl font-bold text-blue-800">{{ formatNum(summary.stock_final) }}</p>
                        </div>
                    </div>
                </div>

                <div class="border-b border-gray-200 bg-white px-6 py-4">
                    <h3 class="mb-3 text-sm font-semibold text-gray-700">Parcours de l'article (arbre généalogique)</h3>
                    <p class="mb-3 text-xs text-gray-500">
                        Du plus ancien au plus récent : entrées → sorties / transferts → entrées dans d'autres agences → jusqu'à la vente.
                    </p>
                    <div
                        class="overflow-x-auto overflow-y-auto rounded-lg border border-gray-200 bg-gray-50 p-4"
                        style="min-height: 280px; max-height: 480px"
                    >
                        <div v-if="movementsTree.length === 0" class="py-8 text-center text-sm text-gray-500">Aucun mouvement sur la période.</div>
                        <ArbreParcours v-else :nodes="movementsTree" class="tree-root" />
                    </div>
                </div>
            </template>
        </template>
    </div>
</template>

<script setup lang="ts">
import { useDataRefresh } from '@/composables/useDataRefresh';
import axiosInstance from '@/lib/axios';
import { computed, onMounted, ref, watch } from 'vue';
import ArbreParcours from './SuiviDesArticles/ArbreParcours.vue';

const filterOptions = ref<{
    agences: Array<{ id: number; libelle: string; ville: string }>;
    articles: Array<{ id: number; code: string; nom: string }>;
}>({ agences: [], articles: [] });
const filters = ref({
    article_id: '',
    article_uuid: null,
    agency_id: '',
    date_from: '',
    date_to: '',
    type: '',
    page: 1,
    per_page: 15,
});
const loading = ref(false);
const summary = ref({ stock_initial: 0, total_in: 0, total_out: 0, stock_final: 0 });
const movements = ref<{ data: any[]; current_page: number; total: number; per_page: number }>({ data: [], current_page: 1, total: 0, per_page: 15 });
const movementsTree = ref<any[]>([]);
const canFilterAllAgencies = ref(true);
const canExport = ref(true);

const totalPages = computed(() => Math.max(1, Math.ceil(movements.value.total / movements.value.per_page)));

const exportPdfUrl = computed(() => {
    const params = new URLSearchParams();
    params.set('article_id', String(filters.value.article_id));
    if (filters.value.agency_id) params.set('agency_id', filters.value.agency_id);
    if (filters.value.date_from) params.set('date_from', filters.value.date_from);
    if (filters.value.date_to) params.set('date_to', filters.value.date_to);
    return `/api/stock-movements/export-pdf?${params.toString()}`;
});

function formatNum(v: unknown) {
    if (v == null) return '0';
    return Number(v).toLocaleString('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
}

function formatDate(d: string | { format: (s: string) => string }) {
    if (!d) return '-';
    if (typeof d === 'string') return d.slice(0, 16).replace('T', ' ');
    return (d as { format: (s: string) => string }).format('DD/MM/YYYY HH:mm');
}

async function loadFilterOptions() {
    try {
        const res = await axiosInstance.get('/api/stock-movements/filter-options');
        filterOptions.value = res.data;
    } catch (_) {
        filterOptions.value = { agences: [], articles: [] };
    }
}

async function rechercher() {
    if (!filters.value.article_id) return;
    loading.value = true;
    try {
        const params: Record<string, string | number> = {
            article_id: filters.value.article_id,
            article_uuid: filters.value.article_uuid ?? null,
            page: filters.value.page,
            per_page: filters.value.per_page,
        };
        if (filters.value.agency_id) params.agency_id = filters.value.agency_id;
        if (filters.value.date_from) params.date_from = filters.value.date_from;
        if (filters.value.date_to) params.date_to = filters.value.date_to;
        if (filters.value.type) params.type = filters.value.type;
        const res = await axiosInstance.get('/api/stock-movements', { params });
        summary.value = res.data.summary;
        movements.value = res.data.movements;
        movementsTree.value = res.data.movements_tree ?? [];
        canFilterAllAgencies.value = res.data.can_filter_all_agencies !== false;
        if (res.data.can_export !== undefined) canExport.value = res.data.can_export;
    } catch (_) {
        summary.value = { stock_initial: 0, total_in: 0, total_out: 0, stock_final: 0 };
        movements.value = { data: [], current_page: 1, total: 0, per_page: 15 };
        movementsTree.value = [];
    } finally {
        loading.value = false;
    }
}

function goPage(page: number) {
    filters.value.page = page;
    rechercher();
}

watch(
    () => [filters.value.article_id, filters.value.agency_id, filters.value.date_from, filters.value.date_to, filters.value.type],
    () => {
        filters.value.page = 1;
    },
);

useDataRefresh(['stock', 'entrees-stock', 'sorties-stock', 'inventaires', 'articles', 'agences'], async () => {
    await loadFilterOptions();
    if (filters.value.article_id) {
        await rechercher();
    }
});

onMounted(() => {
    loadFilterOptions();
});
</script>
