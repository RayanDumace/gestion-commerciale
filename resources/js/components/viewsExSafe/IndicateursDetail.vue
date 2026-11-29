<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <h1 class="mb-6 text-3xl font-bold text-blue-700">📈 Indicateurs Détaillés</h1>

        <!-- Filtres de période -->
        <div class="mb-6 rounded-lg bg-white p-6 shadow">
            <div class="flex flex-wrap items-center gap-4">
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Période</label>
                    <select
                        v-model="periode"
                        @change="chargerIndicateurs"
                        class="rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                    >
                        <option value="jour">Aujourd'hui</option>
                        <option value="semaine">Cette semaine</option>
                        <option value="mois">Ce mois</option>
                        <option value="trimestre">Ce trimestre</option>
                        <option value="annee">Cette année</option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Comparaison</label>
                    <select
                        v-model="comparaison"
                        @change="chargerIndicateurs"
                        class="rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                    >
                        <option value="periode_precedente">Période précédente</option>
                        <option value="meme_periode_annee_precedente">Même période année précédente</option>
                        <option value="objectif">Objectif</option>
                    </select>
                </div>

                <button
                    @click="exporterRapport"
                    class="flex items-center rounded-md bg-green-600 px-4 py-2 text-white transition-colors hover:bg-green-700"
                >
                    <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                        ></path>
                    </svg>
                    Exporter
                </button>
            </div>
        </div>

        <!-- KPIs Commerciaux -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-lg bg-white p-4 shadow">
                <h3 class="mb-2 text-sm font-medium text-gray-600">Chiffre d'Affaires</h3>
                <p class="text-2xl font-bold text-gray-900">{{ formatMontant(kpis.commercial.ca) }}</p>
                <div class="mt-2 flex items-center">
                    <span :class="getEvolutionClass(kpis.commercial.evolutionCA)" class="text-sm font-medium">
                        {{ kpis.commercial.evolutionCA > 0 ? '+' : '' }}{{ kpis.commercial.evolutionCA }}%
                    </span>
                    <span class="ml-2 text-xs text-gray-500">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="rounded-lg bg-white p-4 shadow">
                <h3 class="mb-2 text-sm font-medium text-gray-600">Nombre de Factures</h3>
                <p class="text-2xl font-bold text-gray-900">{{ kpis.commercial.nombreFactures }}</p>
                <div class="mt-2 flex items-center">
                    <span :class="getEvolutionClass(kpis.commercial.evolutionFactures)" class="text-sm font-medium">
                        {{ kpis.commercial.evolutionFactures > 0 ? '+' : '' }}{{ kpis.commercial.evolutionFactures }}%
                    </span>
                    <span class="ml-2 text-xs text-gray-500">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="rounded-lg bg-white p-4 shadow">
                <h3 class="mb-2 text-sm font-medium text-gray-600">Panier Moyen</h3>
                <p class="text-2xl font-bold text-gray-900">{{ formatMontant(kpis.commercial.panierMoyen) }}</p>
                <div class="mt-2 flex items-center">
                    <span :class="getEvolutionClass(kpis.commercial.evolutionPanier)" class="text-sm font-medium">
                        {{ kpis.commercial.evolutionPanier > 0 ? '+' : '' }}{{ kpis.commercial.evolutionPanier }}%
                    </span>
                    <span class="ml-2 text-xs text-gray-500">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="rounded-lg bg-white p-4 shadow">
                <h3 class="mb-2 text-sm font-medium text-gray-600">Marge Brute</h3>
                <p class="text-2xl font-bold text-gray-900">{{ formatMontant(kpis.commercial.margeBrute) }}</p>
                <div class="mt-2 flex items-center">
                    <span :class="getEvolutionClass(kpis.commercial.evolutionMarge)" class="text-sm font-medium">
                        {{ kpis.commercial.evolutionMarge > 0 ? '+' : '' }}{{ kpis.commercial.evolutionMarge }}%
                    </span>
                    <span class="ml-2 text-xs text-gray-500">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>
        </div>

        <!-- KPIs Financiers -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-lg bg-white p-4 shadow">
                <h3 class="mb-2 text-sm font-medium text-gray-600">Trésorerie</h3>
                <p class="text-2xl font-bold text-gray-900">{{ formatMontant(kpis.financier.tresorerie) }}</p>
                <div class="mt-2 flex items-center">
                    <span :class="getEvolutionClass(kpis.financier.evolutionTresorerie)" class="text-sm font-medium">
                        {{ kpis.financier.evolutionTresorerie > 0 ? '+' : '' }}{{ kpis.financier.evolutionTresorerie }}%
                    </span>
                    <span class="ml-2 text-xs text-gray-500">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="rounded-lg bg-white p-4 shadow">
                <h3 class="mb-2 text-sm font-medium text-gray-600">Créances Clients</h3>
                <p class="text-2xl font-bold text-gray-900">{{ formatMontant(kpis.financier.creances) }}</p>
                <div class="mt-2 flex items-center">
                    <span :class="getEvolutionClass(kpis.financier.evolutionCreances)" class="text-sm font-medium">
                        {{ kpis.financier.evolutionCreances > 0 ? '+' : '' }}{{ kpis.financier.evolutionCreances }}%
                    </span>
                    <span class="ml-2 text-xs text-gray-500">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="rounded-lg bg-white p-4 shadow">
                <h3 class="mb-2 text-sm font-medium text-gray-600">Délai de Paiement</h3>
                <p class="text-2xl font-bold text-gray-900">{{ kpis.financier.delaiPaiement }} jours</p>
                <div class="mt-2 flex items-center">
                    <span :class="getEvolutionClass(kpis.financier.evolutionDelai)" class="text-sm font-medium">
                        {{ kpis.financier.evolutionDelai > 0 ? '+' : '' }}{{ kpis.financier.evolutionDelai }}%
                    </span>
                    <span class="ml-2 text-xs text-gray-500">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="rounded-lg bg-white p-4 shadow">
                <h3 class="mb-2 text-sm font-medium text-gray-600">Rentabilité</h3>
                <p class="text-2xl font-bold text-gray-900">{{ kpis.financier.rentabilite }}%</p>
                <div class="mt-2 flex items-center">
                    <span :class="getEvolutionClass(kpis.financier.evolutionRentabilite)" class="text-sm font-medium">
                        {{ kpis.financier.evolutionRentabilite > 0 ? '+' : '' }}{{ kpis.financier.evolutionRentabilite }}%
                    </span>
                    <span class="ml-2 text-xs text-gray-500">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>
        </div>

        <!-- KPIs Opérationnels -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-lg bg-white p-4 shadow">
                <h3 class="mb-2 text-sm font-medium text-gray-600">Rotation Stock</h3>
                <p class="text-2xl font-bold text-gray-900">{{ kpis.operationnel.rotationStock }}</p>
                <div class="mt-2 flex items-center">
                    <span :class="getEvolutionClass(kpis.operationnel.evolutionRotation)" class="text-sm font-medium">
                        {{ kpis.operationnel.evolutionRotation > 0 ? '+' : '' }}{{ kpis.operationnel.evolutionRotation }}%
                    </span>
                    <span class="ml-2 text-xs text-gray-500">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="rounded-lg bg-white p-4 shadow">
                <h3 class="mb-2 text-sm font-medium text-gray-600">Productivité</h3>
                <p class="text-2xl font-bold text-gray-900">{{ kpis.operationnel.productivite }}%</p>
                <div class="mt-2 flex items-center">
                    <span :class="getEvolutionClass(kpis.operationnel.evolutionProductivite)" class="text-sm font-medium">
                        {{ kpis.operationnel.evolutionProductivite > 0 ? '+' : '' }}{{ kpis.operationnel.evolutionProductivite }}%
                    </span>
                    <span class="ml-2 text-xs text-gray-500">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="rounded-lg bg-white p-4 shadow">
                <h3 class="mb-2 text-sm font-medium text-gray-600">Taux de Service</h3>
                <p class="text-2xl font-bold text-gray-900">{{ kpis.operationnel.tauxService }}%</p>
                <div class="mt-2 flex items-center">
                    <span :class="getEvolutionClass(kpis.operationnel.evolutionTauxService)" class="text-sm font-medium">
                        {{ kpis.operationnel.evolutionTauxService > 0 ? '+' : '' }}{{ kpis.operationnel.evolutionTauxService }}%
                    </span>
                    <span class="ml-2 text-xs text-gray-500">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="rounded-lg bg-white p-4 shadow">
                <h3 class="mb-2 text-sm font-medium text-gray-600">Délai Livraison</h3>
                <p class="text-2xl font-bold text-gray-900">{{ kpis.operationnel.delaiLivraison }} jours</p>
                <div class="mt-2 flex items-center">
                    <span :class="getEvolutionClass(kpis.operationnel.evolutionDelaiLivraison)" class="text-sm font-medium">
                        {{ kpis.operationnel.evolutionDelaiLivraison > 0 ? '+' : '' }}{{ kpis.operationnel.evolutionDelaiLivraison }}%
                    </span>
                    <span class="ml-2 text-xs text-gray-500">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>
        </div>

        <!-- Analyses détaillées -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Évolution par catégorie -->
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-gray-800">📊 Évolution par Catégorie</h3>
                <div class="space-y-4">
                    <div
                        v-for="categorie in evolutionCategories"
                        :key="categorie.id"
                        class="flex items-center justify-between rounded-lg bg-gray-50 p-3"
                    >
                        <div class="flex items-center">
                            <div class="mr-3 h-4 w-4 rounded-full" :style="{ backgroundColor: categorie.couleur }"></div>
                            <div>
                                <p class="font-medium text-gray-900">{{ categorie.nom }}</p>
                                <p class="text-sm text-gray-500">{{ categorie.ventes }} ventes</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold text-gray-900">{{ formatMontant(categorie.montant) }}</p>
                            <span :class="getEvolutionClass(categorie.evolution)" class="text-sm font-medium">
                                {{ categorie.evolution > 0 ? '+' : '' }}{{ categorie.evolution }}%
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Performance par commercial -->
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-gray-800">👥 Performance par Commercial</h3>
                <div class="space-y-4">
                    <div
                        v-for="commercial in performanceCommerciaux"
                        :key="commercial.id"
                        class="flex items-center justify-between rounded-lg bg-gray-50 p-3"
                    >
                        <div class="flex items-center">
                            <div class="mr-3 flex h-8 w-8 items-center justify-center rounded-full bg-blue-100">
                                <span class="text-sm font-medium text-blue-600">{{ commercial.initiale }}</span>
                            </div>
                            <div>
                                <p class="font-medium text-gray-900">{{ commercial.nom }}</p>
                                <p class="text-sm text-gray-500">{{ commercial.clients }} clients</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold text-gray-900">{{ formatMontant(commercial.ca) }}</p>
                            <span :class="getEvolutionClass(commercial.evolution)" class="text-sm font-medium">
                                {{ commercial.evolution > 0 ? '+' : '' }}{{ commercial.evolution }}%
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { useDataRefresh } from '@/composables/useDataRefresh';
import axiosInstance from '@/lib/axios';
import { onMounted, reactive, ref } from 'vue';

// États réactifs
const periode = ref('mois');
const comparaison = ref('periode_precedente');

const kpis = reactive({
    commercial: {
        ca: 0,
        evolutionCA: 0,
        nombreFactures: 0,
        evolutionFactures: 0,
        panierMoyen: 0,
        evolutionPanier: 0,
        margeBrute: 0,
        evolutionMarge: 0,
    },
    financier: {
        tresorerie: 0,
        evolutionTresorerie: 0,
        creances: 0,
        evolutionCreances: 0,
        delaiPaiement: 0,
        evolutionDelai: 0,
        rentabilite: 0,
        evolutionRentabilite: 0,
    },
    operationnel: {
        rotationStock: 0,
        evolutionRotation: 0,
        productivite: 0,
        evolutionProductivite: 0,
        tauxService: 0,
        evolutionTauxService: 0,
        delaiLivraison: 0,
        evolutionDelaiLivraison: 0,
    },
});

const evolutionCategories = ref([]);
const performanceCommerciaux = ref([]);

// Méthodes
const chargerIndicateurs = async () => {
    try {
        const response = await axiosInstance.get('/api/dashboard/indicateurs-detailles', {
            params: {
                periode: periode.value,
                comparaison: comparaison.value,
            },
        });

        const data = response.data;

        // Mise à jour des KPIs
        if (data.kpis) {
            Object.assign(kpis.commercial, data.kpis.commercial);
            Object.assign(kpis.financier, data.kpis.financier);
            Object.assign(kpis.operationnel, data.kpis.operationnel);
        }

        // Mise à jour des évolutions par catégorie
        evolutionCategories.value = data.evolutionCategories || [];

        // Mise à jour des performances commerciales
        performanceCommerciaux.value = data.performanceCommerciaux || [];
    } catch (error) {
        console.error('Erreur lors du chargement des indicateurs:', error);
    }
};

const getComparaisonLabel = () => {
    const labels = {
        periode_precedente: 'période précédente',
        meme_periode_annee_precedente: 'même période 2023',
        objectif: 'objectif',
    };
    return labels[comparaison.value] || 'période précédente';
};

const getEvolutionClass = (evolution: number) => {
    if (evolution > 0) return 'text-green-600';
    if (evolution < 0) return 'text-red-600';
    return 'text-gray-600';
};

const formatMontant = (montant: number) => {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XAF',
        minimumFractionDigits: 0,
    }).format(montant);
};

const exporterRapport = () => {
    // Logique d'export PDF/Excel
};

// Initialisation
useDataRefresh(
    [
        'factures',
        'proformas',
        'avoirs',
        'bons-commandes',
        'bordereaux',
        'livraisons',
        'stock',
        'articles',
        'clients',
        'creances',
        'reglements',
        'encaissements',
        'decaissements',
        'caisses',
        'mouvements-caisse',
        'tresorerie',
        'production',
        'inventaires',
        'agences',
        'commerciaux',
        'vendeurs',
    ],
    async () => {
        await chargerIndicateurs();
    },
);

onMounted(() => {
    chargerIndicateurs();
});
</script>

<style module>
/* Styles personnalisés si nécessaire */
</style>
