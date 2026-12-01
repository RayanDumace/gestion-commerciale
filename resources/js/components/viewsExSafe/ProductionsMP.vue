<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-bold text-green-700">Productions de Matières Premières</h2>
            <div class="flex items-center gap-2">
                <button @click="exportProductions" class="rounded-lg bg-green-500 px-4 py-2 text-white shadow-lg transition-all hover:bg-green-600">
                    📊 Exporter
                </button>
                <button @click="voirStatistiques" class="rounded-lg bg-blue-500 px-4 py-2 text-white shadow-lg transition-all hover:bg-blue-600">
                    📈 Statistiques
                </button>
            </div>
        </div>

        <!-- Filtres -->
        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-lg">
            <h3 class="mb-4 text-lg font-semibold text-gray-800">🔍 Filtres de recherche</h3>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <input
                    v-model="filtre.numero_production"
                    placeholder="Numéro production..."
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                />
                <select
                    v-model="filtre.matiere_premiere_id"
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                >
                    <option value="">Toutes les MP</option>
                    <option v-for="mp in matieresPremieres" :key="mp.id" :value="mp.id">{{ mp.nom }}</option>
                </select>
                <select
                    v-model="filtre.statut_qualite"
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                >
                    <option value="">Tous statuts qualité</option>
                    <option value="conforme">Conforme</option>
                    <option value="non_conforme">Non conforme</option>
                    <option value="a_controler">À contrôler</option>
                </select>
                <input
                    v-model="filtre.operateur"
                    placeholder="Opérateur..."
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                />
            </div>
            <div class="mt-4 grid grid-cols-2 gap-4">
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Date début</label>
                    <input
                        v-model="filtre.date_debut"
                        type="date"
                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                    />
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Date fin</label>
                    <input
                        v-model="filtre.date_fin"
                        type="date"
                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                    />
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg">
            <table class="w-full">
                <thead>
                    <tr class="bg-gradient-to-r from-green-500 to-green-600 text-white">
                        <th class="p-4 text-left font-semibold">📋 Numéro</th>
                        <th class="p-4 text-left font-semibold">🏷️ Matière Première</th>
                        <th class="p-4 text-left font-semibold">📊 Quantités</th>
                        <th class="p-4 text-left font-semibold">⏱️ Temps</th>
                        <th class="p-4 text-left font-semibold">💰 Coûts</th>
                        <th class="p-4 text-left font-semibold">📈 Qualité</th>
                        <th class="p-4 text-left font-semibold">👤 Opérateur</th>
                        <th class="p-4 text-left font-semibold">📅 Date</th>
                        <th class="p-4 text-left font-semibold">⚙️ Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="production in productions"
                        :key="production.id"
                        class="cursor-pointer border-b border-gray-200 transition-all duration-200 hover:bg-gradient-to-r hover:from-green-50 hover:to-emerald-50"
                        @dblclick="voirDetails(production)"
                    >
                        <td class="p-4">
                            <span class="rounded bg-green-100 px-2 py-1 font-mono text-sm text-green-800">
                                {{ production.numero_production }}
                            </span>
                        </td>
                        <td class="p-4 font-medium">{{ production.matiere_premiere?.nom }}</td>
                        <td class="p-4">
                            <div class="text-sm">
                                <div class="font-semibold">
                                    {{ displayNumber(production.quantite_produite) }} {{ production.matiere_premiere?.unite }}
                                </div>
                                <div class="text-gray-500">Prévu: {{ displayNumber(production.quantite_prevue) }}</div>
                                <div :class="production.ecart_quantite >= 0 ? 'text-green-600' : 'text-red-600'" class="text-xs">
                                    Écart: {{ displayNumber(production.ecart_quantite) }}
                                </div>
                            </div>
                        </td>
                        <td class="p-4">
                            <div class="text-sm">
                                <div class="font-semibold">{{ production.temps_production_heures }}h</div>
                                <div class="text-gray-500">Prévu: {{ production.temps_prevue_heures }}h</div>
                                <div :class="production.ecart_temps >= 0 ? 'text-red-600' : 'text-green-600'" class="text-xs">
                                    Écart: {{ production.ecart_temps }}h
                                </div>
                            </div>
                        </td>
                        <td class="p-4">
                            <div class="text-sm">
                                <div class="font-semibold">{{ formatPrix(production.cout_total) }}</div>
                                <div class="text-gray-500">Unitaire: {{ formatPrix(production.cout_unitaire) }}</div>
                            </div>
                        </td>
                        <td class="p-4">
                            <div class="space-y-1">
                                <span
                                    :class="getStatutQualiteClass(production.statut_qualite)"
                                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                >
                                    {{ getStatutQualiteLabel(production.statut_qualite) }}
                                </span>
                                <div class="text-xs text-gray-600">{{ production.qualite }}%</div>
                                <div class="text-xs text-gray-500">{{ production.rendement }}% rendement</div>
                            </div>
                        </td>
                        <td class="p-4 text-sm">
                            <div>{{ production.operateur || '-' }}</div>
                            <div class="text-xs text-gray-500">{{ production.atelier || '-' }}</div>
                        </td>
                        <td class="p-4 text-sm text-gray-600">{{ formatDate(production.date_production) }}</td>
                        <td class="p-4">
                            <button
                                @click="voirDetails(production)"
                                class="inline-flex items-center rounded-md border border-gray-300 px-3 py-1 text-sm text-gray-700 transition-colors hover:bg-gray-50"
                            >
                                👁️ Détails
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div v-if="pagination" class="flex items-center justify-between rounded-lg border border-gray-200 bg-white p-4 shadow-lg">
            <div class="text-sm text-gray-600">Affichage {{ pagination.from }} à {{ pagination.to }} sur {{ pagination.total }} productions</div>
            <div class="flex space-x-2">
                <button
                    @click="changerPage(pagination.current_page - 1)"
                    :disabled="pagination.current_page === 1"
                    :class="[
                        'rounded-lg px-3 py-2 transition-all',
                        pagination.current_page === 1 ? 'cursor-not-allowed bg-gray-200 text-gray-400' : 'bg-green-500 text-white hover:bg-green-600',
                    ]"
                >
                    ← Précédent
                </button>
                <span class="rounded-lg bg-gray-100 px-3 py-2"> Page {{ pagination.current_page }} sur {{ pagination.last_page }} </span>
                <button
                    @click="changerPage(pagination.current_page + 1)"
                    :disabled="pagination.current_page === pagination.last_page"
                    :class="[
                        'rounded-lg px-3 py-2 transition-all',
                        pagination.current_page === pagination.last_page
                            ? 'cursor-not-allowed bg-gray-200 text-gray-400'
                            : 'bg-green-500 text-white hover:bg-green-600',
                    ]"
                >
                    Suivant →
                </button>
            </div>
        </div>

        <!-- Modal Détails -->
        <div v-if="showDetails" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-lg bg-white shadow-xl">
                <div class="border-b border-gray-200 p-6">
                    <h3 class="text-xl font-semibold text-gray-800">Détails de la production</h3>
                    <p class="mt-2 text-sm text-gray-600">{{ selectedProduction?.numero_production }}</p>
                </div>

                <div class="space-y-6 p-6" v-if="selectedProduction">
                    <!-- Informations générales -->
                    <div class="rounded-lg border-l-4 border-green-400 bg-green-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-green-800">📊 Informations générales</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Numéro production</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedProduction.numero_production }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Ordre de production</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedProduction.ordre_production?.numero }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Matière première</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedProduction.matiere_premiere?.nom }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Date de production</label>
                                <p class="text-gray-800">{{ formatDate(selectedProduction.date_production) }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Quantités et rendement -->
                    <div class="rounded-lg border-l-4 border-blue-400 bg-blue-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-blue-800">📦 Quantités et rendement</h4>
                        <div class="grid grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Quantité produite</label>
                                <p class="text-lg font-semibold text-gray-800">
                                    {{ displayNumber(selectedProduction.quantite_produite) }} {{ selectedProduction.matiere_premiere?.unite }}
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Quantité prévue</label>
                                <p class="text-gray-800">
                                    {{ displayNumber(selectedProduction.quantite_prevue) }} {{ selectedProduction.matiere_premiere?.unite }}
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Écart quantité</label>
                                <p :class="selectedProduction.ecart_quantite >= 0 ? 'text-green-600' : 'text-red-600'" class="font-semibold">
                                    {{ displayNumber(selectedProduction.ecart_quantite) }} {{ selectedProduction.matiere_premiere?.unite }}
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Rendement</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedProduction.rendement }}%</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Qualité</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedProduction.qualite }}%</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Statut qualité</label>
                                <span
                                    :class="getStatutQualiteClass(selectedProduction.statut_qualite)"
                                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                >
                                    {{ getStatutQualiteLabel(selectedProduction.statut_qualite) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Temps et coûts -->
                    <div class="rounded-lg border-l-4 border-purple-400 bg-purple-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-purple-800">⏱️ Temps et coûts</h4>
                        <div class="grid grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Temps production</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedProduction.temps_production_heures }}h</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Temps prévu</label>
                                <p class="text-gray-800">{{ selectedProduction.temps_prevue_heures }}h</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Écart temps</label>
                                <p :class="selectedProduction.ecart_temps >= 0 ? 'text-red-600' : 'text-green-600'" class="font-semibold">
                                    {{ selectedProduction.ecart_temps }}h
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Coût unitaire</label>
                                <p class="text-lg font-semibold text-gray-800">{{ formatPrix(selectedProduction.cout_unitaire) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Coût total</label>
                                <p class="text-lg font-semibold text-gray-800">{{ formatPrix(selectedProduction.cout_total) }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Informations de production -->
                    <div class="rounded-lg border-l-4 border-yellow-400 bg-yellow-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-yellow-800">🏭 Informations de production</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Opérateur</label>
                                <p class="text-gray-800">{{ selectedProduction.operateur || '-' }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Atelier</label>
                                <p class="text-gray-800">{{ selectedProduction.atelier || '-' }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Machine</label>
                                <p class="text-gray-800">{{ selectedProduction.machine || '-' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Observations -->
                    <div class="rounded-lg border-l-4 border-gray-400 bg-gray-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-gray-800">📝 Observations et notes</h4>
                        <div class="space-y-4">
                            <div v-if="selectedProduction.observations">
                                <label class="block text-sm font-medium text-gray-600">Observations</label>
                                <p class="whitespace-pre-wrap text-gray-800">{{ selectedProduction.observations }}</p>
                            </div>
                            <div v-if="selectedProduction.notes_qualite">
                                <label class="block text-sm font-medium text-gray-600">Notes qualité</label>
                                <p class="whitespace-pre-wrap text-gray-800">{{ selectedProduction.notes_qualite }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-end space-x-3 border-t border-gray-200 pt-4">
                        <button
                            @click="showDetails = false"
                            class="rounded-lg border border-gray-300 px-6 py-3 font-medium text-gray-700 transition-all duration-200 hover:bg-gray-50"
                        >
                            ✕ Fermer
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Statistiques -->
        <div v-if="showStats" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="max-h-[90vh] w-full max-w-6xl overflow-y-auto rounded-lg bg-white shadow-xl">
                <div class="border-b border-gray-200 p-6">
                    <h3 class="text-xl font-semibold text-gray-800">Statistiques des productions</h3>
                </div>

                <div class="space-y-6 p-6" v-if="statistiques">
                    <!-- Statistiques générales -->
                    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                        <div class="rounded-lg border-l-4 border-blue-400 bg-blue-50 p-4">
                            <h4 class="text-lg font-semibold text-blue-800">Total Productions</h4>
                            <p class="text-2xl font-bold text-blue-600">{{ statistiques.total_productions }}</p>
                        </div>
                        <div class="rounded-lg border-l-4 border-green-400 bg-green-50 p-4">
                            <h4 class="text-lg font-semibold text-green-800">Quantité Totale</h4>
                            <p class="text-2xl font-bold text-green-600">{{ displayNumber(statistiques.quantite_totale_produite) }}</p>
                        </div>
                        <div class="rounded-lg border-l-4 border-purple-400 bg-purple-50 p-4">
                            <h4 class="text-lg font-semibold text-purple-800">Rendement Moyen</h4>
                            <p class="text-2xl font-bold text-purple-600">{{ statistiques.rendement_moyen }}%</p>
                        </div>
                        <div class="rounded-lg border-l-4 border-yellow-400 bg-yellow-50 p-4">
                            <h4 class="text-lg font-semibold text-yellow-800">Qualité Moyenne</h4>
                            <p class="text-2xl font-bold text-yellow-600">{{ statistiques.qualite_moyenne }}%</p>
                        </div>
                    </div>

                    <!-- Répartition par statut qualité -->
                    <div class="rounded-lg border border-gray-200 bg-white p-4">
                        <h4 class="mb-4 text-lg font-semibold text-gray-800">Répartition par statut qualité</h4>
                        <div class="grid grid-cols-3 gap-4">
                            <div class="text-center">
                                <div class="text-2xl font-bold text-green-600">{{ statistiques.productions_conformes }}</div>
                                <div class="text-sm text-gray-600">Conformes</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-red-600">{{ statistiques.productions_non_conformes }}</div>
                                <div class="text-sm text-gray-600">Non conformes</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-yellow-600">{{ statistiques.productions_a_controler }}</div>
                                <div class="text-sm text-gray-600">À contrôler</div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-end space-x-3 border-t border-gray-200 pt-4">
                        <button
                            @click="showStats = false"
                            class="rounded-lg border border-gray-300 px-6 py-3 font-medium text-gray-700 transition-all duration-200 hover:bg-gray-50"
                        >
                            ✕ Fermer
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { onMounted, reactive, ref, watch } from 'vue';

const productions = ref([]);
const matieresPremieres = ref([]);
const pagination = ref(null);
const statistiques = ref(null);

const showDetails = ref(false);
const selectedProduction = ref(null);
const showStats = ref(false);

const filtre = reactive({
    numero_production: '',
    matiere_premiere_id: '',
    statut_qualite: '',
    operateur: '',
    date_debut: '',
    date_fin: '',
});

// Watcher pour appliquer automatiquement les filtres
let timeoutId = null;
let isInitialized = false;

watch(
    filtre,
    () => {
        // Ne pas appliquer les filtres au chargement initial
        if (!isInitialized) {
            isInitialized = true;
            return;
        }

        // Annuler le timeout précédent pour éviter trop de requêtes
        if (timeoutId) {
            clearTimeout(timeoutId);
        }

        // Appliquer les filtres après 300ms de délai
        timeoutId = setTimeout(() => {
            appliquerFiltres();
        }, 300);
    },
    { deep: true },
);

onMounted(async () => {
    try {
        const [productionsRes, mps] = await Promise.all([
            axiosInstance.get('/api/productions-mp'),
            axiosInstance.get('/api/ordres-production-mp/matieres-premieres'),
        ]);
        productions.value = productionsRes.data.data || productionsRes.data;
        pagination.value = productionsRes.data.meta || (productionsRes.data.current_page !== undefined ? productionsRes.data : null);
        matieresPremieres.value = mps.data;
    } catch (error) {
        console.error('Erreur lors du chargement des données :', error);
        alert('Erreur lors du chargement des données : ' + (error.response?.data?.message || error.message));
    }
});

// Charger les données initiales sans appliquer les filtres
async function chargerDonneesInitiales() {
    try {
        const response = await axiosInstance.get('/api/productions-mp');
        productions.value = response.data.data || response.data;
        pagination.value = response.data.meta || (response.data.current_page !== undefined ? response.data : null);
    } catch (error) {
        console.error('Erreur lors du chargement des données :', error);
        alert('Erreur lors du chargement des données : ' + (error.response?.data?.message || error.message));
    }
}

async function appliquerFiltres() {
    try {
        const params = new URLSearchParams();
        Object.keys(filtre).forEach((key) => {
            if (filtre[key]) {
                params.append(key, filtre[key]);
            }
        });

        const response = await axiosInstance.get(`/api/productions-mp?${params.toString()}`);
        productions.value = response.data.data || response.data;
        pagination.value = response.data.meta || (response.data.current_page !== undefined ? response.data : null);
    } catch (error) {
        console.error('Erreur lors du filtrage :', error);
        alert('Erreur lors du filtrage : ' + (error.response?.data?.message || error.message));
    }
}

async function changerPage(page) {
    try {
        const params = new URLSearchParams();
        Object.keys(filtre).forEach((key) => {
            if (filtre[key]) {
                params.append(key, filtre[key]);
            }
        });
        params.append('page', page);

        const response = await axiosInstance.get(`/api/productions-mp?${params.toString()}`);
        productions.value = response.data.data || response.data;
        pagination.value = response.data.meta || (response.data.current_page !== undefined ? response.data : null);
    } catch (error) {
        console.error('Erreur lors du changement de page :', error);
        alert('Erreur lors du changement de page : ' + (error.response?.data?.message || error.message));
    }
}

async function voirStatistiques() {
    try {
        const params = new URLSearchParams();
        Object.keys(filtre).forEach((key) => {
            if (filtre[key]) {
                params.append(key, filtre[key]);
            }
        });

        const response = await axiosInstance.get(`/api/productions-mp/statistiques?${params.toString()}`);
        statistiques.value = response.data.statistiques_generales;
        showStats.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques :', error);
        alert('Erreur lors du chargement des statistiques : ' + (error.response?.data?.message || error.message));
    }
}

async function exportProductions() {
    try {
        const params = new URLSearchParams();
        Object.keys(filtre).forEach((key) => {
            if (filtre[key]) {
                params.append(key, filtre[key]);
            }
        });

        const response = await axiosInstance.get(`/api/productions-mp/export?${params.toString()}`, {
            responseType: 'blob',
        });

        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `productions_mp_${new Date().toISOString().split('T')[0]}.csv`);
        document.body.appendChild(link);
        link.click();
        link.remove();
    } catch (error) {
        console.error("Erreur lors de l'export :", error);
        alert("Erreur lors de l'export : " + (error.response?.data?.message || error.message));
    }
}

function voirDetails(production) {
    selectedProduction.value = production;
    showDetails.value = true;
}

function formatDate(date) {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('fr-FR');
}

function formatPrix(prix) {
    if (!prix) return '-';
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR', minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(prix);
}

function getStatutQualiteClass(statut) {
    const classes = {
        conforme: 'bg-green-100 text-green-800',
        non_conforme: 'bg-red-100 text-red-800',
        a_controler: 'bg-yellow-100 text-yellow-800',
    };
    return classes[statut] || 'bg-gray-100 text-gray-800';
}

function getStatutQualiteLabel(statut) {
    const labels = {
        conforme: 'Conforme',
        non_conforme: 'Non conforme',
        a_controler: 'À contrôler',
    };
    return labels[statut] || statut;
}
</script>
