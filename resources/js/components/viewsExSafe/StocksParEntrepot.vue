<template>
    <div class="stocks-par-entrepot">
        <!-- En-tête avec titre et actions -->
        <div class="border-b border-gray-200 bg-white px-6 py-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">📦 Gestion des Stocks par Entrepôt</h1>
                    <p class="mt-1 text-sm text-gray-600">Visualisez et gérez les stocks de tous les articles dans chaque entrepôt</p>
                </div>
                <div class="flex space-x-3">
                    <button
                        @click="refreshData"
                        :disabled="loading"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:outline-none disabled:opacity-50"
                    >
                        <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                            />
                        </svg>
                        Actualiser
                    </button>
                    <!-- Menu d'export avec click -->
                    <div class="relative">
                        <button
                            @click="toggleExportMenu"
                            class="inline-flex items-center rounded-md border border-transparent bg-green-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:outline-none"
                        >
                            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                />
                            </svg>
                            Exporter ▼
                        </button>
                        <div v-if="showExportMenu" class="absolute right-0 z-50 mt-2 w-48 rounded-lg border bg-white shadow-xl">
                            <button
                                @click="exportData('pdf')"
                                class="block w-full border-b px-4 py-3 text-left text-sm hover:bg-red-50 hover:text-red-700"
                            >
                                📕 Export PDF
                            </button>
                            <button
                                @click="exportData('csv')"
                                class="block w-full border-b px-4 py-3 text-left text-sm hover:bg-green-50 hover:text-green-700"
                            >
                                📊 Export CSV
                            </button>
                            <button @click="exportData('txt')" class="block w-full px-4 py-3 text-left text-sm hover:bg-blue-50 hover:text-blue-700">
                                📝 Export TXT
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="border-b border-gray-200 bg-gray-50 px-6 py-4">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-5">
                <!-- Filtre Entrepôt -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Entrepôt</label>
                    <select
                        v-model="filters.entrepot_id"
                        @change="applyFilters"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:ring-green-500 focus:outline-none"
                    >
                        <option value="">Tous les entrepôts</option>
                        <option v-for="entrepot in filterOptions.entrepots" :key="entrepot.id" :value="entrepot.id">
                            {{ entrepot.libelle }} - {{ entrepot.ville }}
                        </option>
                    </select>
                </div>

                <!-- Filtre Catégorie -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Catégorie</label>
                    <select
                        v-model="filters.categorie_id"
                        @change="applyFilters"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:ring-green-500 focus:outline-none"
                    >
                        <option value="">Toutes les catégories</option>
                        <option v-for="categorie in filterOptions.categories" :key="categorie.id" :value="categorie.id">
                            {{ categorie.nom }}
                        </option>
                    </select>
                </div>

                <!-- Filtre Statut Stock -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Statut Stock</label>
                    <select
                        v-model="filters.statut_stock"
                        @change="applyFilters"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:ring-green-500 focus:outline-none"
                    >
                        <option value="">Tous</option>
                        <option v-for="statut in filterOptions.statuts" :key="statut.value" :value="statut.value">
                            {{ statut.label }}
                        </option>
                    </select>
                </div>

                <!-- Filtre Date de Référence -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        📅 Date de Référence
                        <span v-if="filters.date_reference" class="ml-1 text-xs text-gray-500">(Stock historique)</span>
                    </label>
                    <input
                        v-model="filters.date_reference"
                        @change="applyFilters"
                        type="date"
                        :max="new Date().toISOString().split('T')[0]"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:ring-green-500 focus:outline-none"
                    />
                    <button v-if="filters.date_reference" @click="clearDateFilter" class="mt-1 text-xs text-red-600 hover:text-red-800">
                        Effacer (Afficher stock actuel)
                    </button>
                </div>

                <!-- Recherche -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Recherche</label>
                    <div class="relative">
                        <input
                            v-model="filters.search"
                            @input="debouncedSearch"
                            type="text"
                            placeholder="Code ou nom article..."
                            class="w-full rounded-md border border-gray-300 px-3 py-2 pl-10 shadow-sm focus:border-green-500 focus:ring-green-500 focus:outline-none"
                        />
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                            <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                                />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="border-b border-gray-200 bg-white px-6 py-4">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                <div class="rounded-lg bg-blue-50 p-4">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-500">
                                <span class="text-sm font-bold text-white">📦</span>
                            </div>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-blue-900">Total Articles</p>
                            <p class="text-2xl font-bold text-blue-600">{{ statistics.total_articles || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg bg-green-50 p-4">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-green-500">
                                <span class="text-sm font-bold text-white">✅</span>
                            </div>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-green-900">Stock Normal</p>
                            <p class="text-2xl font-bold text-green-600">{{ statistics.stock_normal || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg bg-yellow-50 p-4">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-yellow-500">
                                <span class="text-sm font-bold text-white">⚠️</span>
                            </div>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-yellow-900">En Alerte</p>
                            <p class="text-2xl font-bold text-yellow-600">{{ statistics.stock_alerte || 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg bg-red-50 p-4">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-red-500">
                                <span class="text-sm font-bold text-white">❌</span>
                            </div>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-red-900">En Rupture</p>
                            <p class="text-2xl font-bold text-red-600">{{ statistics.stock_rupture || 0 }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tableau des stocks -->
        <div class="bg-white">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Article</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Entrepôt</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">
                                {{ filters.date_reference ? 'Stock à la date' : 'Stock Actuel' }}
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Stock Min</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Stock Max</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Seuil Alerte</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        <tr v-if="loading" class="animate-pulse">
                            <td colspan="8" class="px-6 py-4 text-center">
                                <div class="flex items-center justify-center">
                                    <svg
                                        class="mr-3 -ml-1 h-5 w-5 animate-spin text-green-500"
                                        xmlns="http://www.w3.org/2000/svg"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                    >
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path
                                            class="opacity-75"
                                            fill="currentColor"
                                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                        ></path>
                                    </svg>
                                    Chargement des stocks...
                                </div>
                            </td>
                        </tr>
                        <tr v-else-if="stocks.length === 0">
                            <td colspan="8" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <svg class="mb-4 h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 0013.586 13H11"
                                        />
                                    </svg>
                                    <h3 class="mb-2 text-lg font-medium text-gray-900">Aucun stock trouvé</h3>
                                    <p class="text-gray-500">Aucun stock ne correspond aux filtres actuels</p>
                                </div>
                            </td>
                        </tr>
                        <tr v-else v-for="stock in stocks" :key="stock.id" class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="h-10 w-10 flex-shrink-0">
                                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-green-100">
                                            <span class="text-sm font-bold text-green-600">📦</span>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">{{ stock.article?.nom || 'N/A' }}</div>
                                        <div class="text-sm text-gray-500">{{ stock.article?.code || 'N/A' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ stock.entrepot?.libelle || 'N/A' }}</div>
                                <div v-if="stock.entrepot?.ville" class="text-sm text-gray-500">{{ stock.entrepot.ville }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="space-y-1">
                                    <template v-if="stock.decomposition_stock?.niveaux?.length">
                                        <div
                                            v-for="(niveau, idx) in stock.decomposition_stock.niveaux"
                                            :key="idx"
                                            v-show="Number(niveau.quantite) > 0"
                                            class="text-sm font-semibold text-gray-900"
                                        >
                                            {{ formatNumber(niveau.quantite) }}
                                            {{ niveau.conditionnement }}
                                        </div>
                                    </template>
                                    <div
                                        v-else-if="Number(stock.decomposition_stock?.conditionnements ?? 0) > 0"
                                        class="text-sm font-semibold text-gray-900"
                                    >
                                        {{ formatNumber(stock.decomposition_stock.conditionnements) }}
                                        {{ stock.decomposition_stock.conditionnement }}
                                    </div>
                                    <div class="text-xs text-amber-700">
                                        {{ formatNumber(stock.decomposition_stock?.pieces_restantes ?? stock.stock_actuel) }}
                                        {{ libelleUnite(stock, stock.decomposition_stock?.pieces_restantes ?? stock.stock_actuel) }}
                                        restante{{ Number(stock.decomposition_stock?.pieces_restantes ?? stock.stock_actuel) !== 1 ? 's' : '' }}
                                    </div>
                                    <div class="text-xs font-medium text-gray-500">
                                        Total : {{ formatNumber(stock.decomposition_stock?.total_pieces ?? stock.stock_actuel) }}
                                        {{ libelleUnite(stock, stock.decomposition_stock?.total_pieces ?? stock.stock_actuel) }}
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                <span v-if="stock.stock_min != null && stock.stock_min !== 0">{{ formatNumber(stock.stock_min) }}</span>
                                <span v-else class="text-gray-400">-</span>
                            </td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                <span v-if="stock.stock_max != null && stock.stock_max !== 0">{{ formatNumber(stock.stock_max) }}</span>
                                <span v-else class="text-gray-400">-</span>
                            </td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                <span v-if="stock.seuil_alerte != null && stock.seuil_alerte !== 0">{{ formatNumber(stock.seuil_alerte) }}</span>
                                <span v-else class="text-gray-400">-</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span
                                    :class="getStatusBadgeClass(stock.statut)"
                                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                >
                                    {{ getStatusLabel(stock.statut) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right text-sm font-medium whitespace-nowrap">
                                <div class="flex space-x-2">
                                    <button @click="viewStockDetails(stock)" class="text-green-600 hover:text-green-900" title="Voir les détails">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                            />
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                            />
                                        </svg>
                                    </button>
                                    <button @click="editStock(stock)" class="text-blue-600 hover:text-blue-900" title="Modifier">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                            />
                                        </svg>
                                    </button>
                                    <button @click="viewMovements(stock)" class="text-purple-600 hover:text-purple-900" title="Voir les mouvements">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"
                                            />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modales -->
        <StockEditModal :show="showEditModal" :stock="selectedStock" @close="showEditModal = false" @saved="onStockSaved" />

        <StockMovementsModal :show="showMovementsModal" :stock="selectedStock" @close="showMovementsModal = false" />
    </div>
</template>

<script setup lang="ts">
import { useDataRefresh } from '@/composables/useDataRefresh';
import axiosInstance from '@/lib/axios';
import { getDownloadUrl } from '@/utils/url';
import { onMounted, reactive, ref } from 'vue';
import StockEditModal from '../ui/StockEditModal.vue';
import StockMovementsModal from '../ui/StockMovementsModal.vue';

// État réactif
const loading = ref(false);
const stocks = ref([]);
const statistics = ref({});
const filterOptions = ref({
    entrepots: [],
    categories: [],
    statuts: [],
});

const filters = reactive({
    entrepot_id: '',
    categorie_id: '',
    statut_stock: '',
    search: '',
    date_reference: '',
});

const showEditModal = ref(false);
const showMovementsModal = ref(false);
const showExportMenu = ref(false);
const selectedStock = ref(null);

// Debounced search
let searchTimeout = null;
const debouncedSearch = () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 500);
};

// Méthodes
const loadData = async () => {
    loading.value = true;
    try {
        // Debug: afficher les filtres envoyés

        const [stocksResponse, statsResponse, optionsResponse] = await Promise.all([
            axiosInstance.get('/api/stocks-par-entrepot', { params: filters }),
            axiosInstance.get('/api/stocks-par-entrepot/statistiques', { params: filters }),
            axiosInstance.get('/api/stocks-par-entrepot/filter-options'),
        ]);

        stocks.value = stocksResponse.data;
        statistics.value = statsResponse.data;
        filterOptions.value = optionsResponse.data;
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
    } finally {
        loading.value = false;
    }
};

const applyFilters = () => {
    loadData();
};

const refreshData = () => {
    loadData();
};

const clearDateFilter = () => {
    filters.date_reference = '';
    applyFilters();
};

const toggleExportMenu = () => {
    showExportMenu.value = !showExportMenu.value;
};

const exportData = (format: string) => {
    // Fermer le menu
    showExportMenu.value = false;

    // Construire les paramètres de requête avec les filtres actuels
    const params = new URLSearchParams();
    if (filters.entrepot_id) {
        params.append('entrepot_id', filters.entrepot_id);
    }
    if (filters.categorie_id) {
        params.append('categorie_id', filters.categorie_id);
    }
    if (filters.statut_stock) {
        params.append('statut_stock', filters.statut_stock);
    }
    if (filters.search) {
        params.append('search', filters.search);
    }
    if (filters.date_reference) {
        params.append('date_reference', filters.date_reference);
    }

    // Construire l'URL avec les paramètres
    const url = `/api/stocks-par-entrepot/export/${format}`;
    const urlWithParams = params.toString() ? `${url}?${params.toString()}` : url;

    // Télécharger le fichier depuis le serveur
    const link = document.createElement('a');
    link.href = getDownloadUrl(urlWithParams);
    link.download = `stocks_par_entrepot_${new Date().toISOString().split('T')[0]}.${format}`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
};

const formatNumber = (value) => {
    if (value === null || value === undefined) return '0';
    const number = Number(value);
    return Number.isInteger(number) ? number.toFixed(0) : number.toFixed(2).replace(/0+$/, '').replace(/\.$/, '');
};

const libelleUnite = (stock, quantite) => {
    const brut = String(stock?.decomposition_stock?.libelle_piece ?? '').trim();
    const conditionnement = String(stock?.decomposition_stock?.conditionnement ?? '').trim();
    const valeur = Number(quantite ?? 0);
    const pluriel = Math.abs(valeur - 1) > 0.0001;

    if (!brut) {
        return pluriel ? 'pièces' : 'pièce';
    }

    const normalise = brut
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase();
    const condNormalise = conditionnement
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase();

    // Si l'unité de base est identique au conditionnement, on évite un affichage confus.
    if (normalise && condNormalise && normalise === condNormalise) {
        return pluriel ? 'unités' : 'unité';
    }

    if (['piece', 'pieces', 'unite', 'unites'].includes(normalise)) {
        return pluriel ? 'pièces' : 'pièce';
    }

    return brut;
};

const getStatusBadgeClass = (status) => {
    switch (status) {
        case 'normal':
            return 'bg-green-100 text-green-800';
        case 'alerte':
            return 'bg-yellow-100 text-yellow-800';
        case 'rupture':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const getStatusLabel = (status) => {
    switch (status) {
        case 'normal':
            return 'Normal';
        case 'alerte':
            return 'En Alerte';
        case 'rupture':
            return 'En Rupture';
        default:
            return 'Inconnu';
    }
};

const viewStockDetails = (stock) => {
    selectedStock.value = stock;
    showEditModal.value = true;
};

const editStock = (stock) => {
    selectedStock.value = stock;
    showEditModal.value = true;
};

const viewMovements = (stock) => {
    selectedStock.value = stock;
    showMovementsModal.value = true;
};

const onStockSaved = (updatedStock) => {
    // Mettre à jour le stock dans la liste
    const index = stocks.value.findIndex((s) => s.id === updatedStock.id);
    if (index !== -1) {
        stocks.value[index] = updatedStock;
    }
    // Recharger les statistiques
    loadData();
};

// Lifecycle
useDataRefresh(['stock', 'entrees-stock', 'sorties-stock', 'inventaires', 'articles', 'categories-articles', 'agences'], async () => {
    await loadData();
});

onMounted(() => {
    loadData();
});
</script>

<style scoped>
.stocks-par-entrepot {
    min-height: 100vh;
    background-color: #f9fafb;
}

.animate-pulse {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

@keyframes pulse {
    0%,
    100% {
        opacity: 1;
    }
    50% {
        opacity: 0.5;
    }
}
</style>
