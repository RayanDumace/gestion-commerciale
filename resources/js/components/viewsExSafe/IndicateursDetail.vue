<template>
    <div class="max-w-7xl mx-auto p-6 bg-gray-50 min-h-screen">
        <h1 class="text-3xl font-bold text-blue-700 mb-6">📈 Indicateurs Détaillés</h1>

        <!-- Filtres de période -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="flex flex-wrap gap-4 items-center">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Période</label>
                    <select v-model="periode" @change="chargerIndicateurs"
                        class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="jour">Aujourd'hui</option>
                        <option value="semaine">Cette semaine</option>
                        <option value="mois">Ce mois</option>
                        <option value="trimestre">Ce trimestre</option>
                        <option value="annee">Cette année</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Comparaison</label>
                    <select v-model="comparaison" @change="chargerIndicateurs"
                        class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="periode_precedente">Période précédente</option>
                        <option value="meme_periode_annee_precedente">Même période année précédente</option>
                        <option value="objectif">Objectif</option>
                    </select>
                </div>

                <button @click="exporterRapport"
                    class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors flex items-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                        </path>
                    </svg>
                    Exporter
                </button>
            </div>
        </div>

        <!-- KPIs Commerciaux -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-sm font-medium text-gray-600 mb-2">Chiffre d'Affaires</h3>
                <p class="text-2xl font-bold text-gray-900">{{ formatMontant(kpis.commercial.ca) }}</p>
                <div class="flex items-center mt-2">
                    <span :class="getEvolutionClass(kpis.commercial.evolutionCA)" class="text-sm font-medium">
                        {{ kpis.commercial.evolutionCA > 0 ? '+' : '' }}{{ kpis.commercial.evolutionCA }}%
                    </span>
                    <span class="text-xs text-gray-500 ml-2">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-sm font-medium text-gray-600 mb-2">Nombre de Factures</h3>
                <p class="text-2xl font-bold text-gray-900">{{ kpis.commercial.nombreFactures }}</p>
                <div class="flex items-center mt-2">
                    <span :class="getEvolutionClass(kpis.commercial.evolutionFactures)" class="text-sm font-medium">
                        {{ kpis.commercial.evolutionFactures > 0 ? '+' : '' }}{{ kpis.commercial.evolutionFactures }}%
                    </span>
                    <span class="text-xs text-gray-500 ml-2">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-sm font-medium text-gray-600 mb-2">Panier Moyen</h3>
                <p class="text-2xl font-bold text-gray-900">{{ formatMontant(kpis.commercial.panierMoyen) }}</p>
                <div class="flex items-center mt-2">
                    <span :class="getEvolutionClass(kpis.commercial.evolutionPanier)" class="text-sm font-medium">
                        {{ kpis.commercial.evolutionPanier > 0 ? '+' : '' }}{{ kpis.commercial.evolutionPanier }}%
                    </span>
                    <span class="text-xs text-gray-500 ml-2">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-sm font-medium text-gray-600 mb-2">Marge Brute</h3>
                <p class="text-2xl font-bold text-gray-900">{{ formatMontant(kpis.commercial.margeBrute) }}</p>
                <div class="flex items-center mt-2">
                    <span :class="getEvolutionClass(kpis.commercial.evolutionMarge)" class="text-sm font-medium">
                        {{ kpis.commercial.evolutionMarge > 0 ? '+' : '' }}{{ kpis.commercial.evolutionMarge }}%
                    </span>
                    <span class="text-xs text-gray-500 ml-2">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>
        </div>

        <!-- KPIs Financiers -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-sm font-medium text-gray-600 mb-2">Trésorerie</h3>
                <p class="text-2xl font-bold text-gray-900">{{ formatMontant(kpis.financier.tresorerie) }}</p>
                <div class="flex items-center mt-2">
                    <span :class="getEvolutionClass(kpis.financier.evolutionTresorerie)" class="text-sm font-medium">
                        {{ kpis.financier.evolutionTresorerie > 0 ? '+' : '' }}{{ kpis.financier.evolutionTresorerie }}%
                    </span>
                    <span class="text-xs text-gray-500 ml-2">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-sm font-medium text-gray-600 mb-2">Créances Clients</h3>
                <p class="text-2xl font-bold text-gray-900">{{ formatMontant(kpis.financier.creances) }}</p>
                <div class="flex items-center mt-2">
                    <span :class="getEvolutionClass(kpis.financier.evolutionCreances)" class="text-sm font-medium">
                        {{ kpis.financier.evolutionCreances > 0 ? '+' : '' }}{{ kpis.financier.evolutionCreances }}%
                    </span>
                    <span class="text-xs text-gray-500 ml-2">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-sm font-medium text-gray-600 mb-2">Délai de Paiement</h3>
                <p class="text-2xl font-bold text-gray-900">{{ kpis.financier.delaiPaiement }} jours</p>
                <div class="flex items-center mt-2">
                    <span :class="getEvolutionClass(kpis.financier.evolutionDelai)" class="text-sm font-medium">
                        {{ kpis.financier.evolutionDelai > 0 ? '+' : '' }}{{ kpis.financier.evolutionDelai }}%
                    </span>
                    <span class="text-xs text-gray-500 ml-2">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-sm font-medium text-gray-600 mb-2">Rentabilité</h3>
                <p class="text-2xl font-bold text-gray-900">{{ kpis.financier.rentabilite }}%</p>
                <div class="flex items-center mt-2">
                    <span :class="getEvolutionClass(kpis.financier.evolutionRentabilite)" class="text-sm font-medium">
                        {{ kpis.financier.evolutionRentabilite > 0 ? '+' : '' }}{{ kpis.financier.evolutionRentabilite
                        }}%
                    </span>
                    <span class="text-xs text-gray-500 ml-2">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>
        </div>

        <!-- KPIs Opérationnels -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-sm font-medium text-gray-600 mb-2">Rotation Stock</h3>
                <p class="text-2xl font-bold text-gray-900">{{ kpis.operationnel.rotationStock }}</p>
                <div class="flex items-center mt-2">
                    <span :class="getEvolutionClass(kpis.operationnel.evolutionRotation)" class="text-sm font-medium">
                        {{ kpis.operationnel.evolutionRotation > 0 ? '+' : '' }}{{ kpis.operationnel.evolutionRotation
                        }}%
                    </span>
                    <span class="text-xs text-gray-500 ml-2">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-sm font-medium text-gray-600 mb-2">Productivité</h3>
                <p class="text-2xl font-bold text-gray-900">{{ kpis.operationnel.productivite }}%</p>
                <div class="flex items-center mt-2">
                    <span :class="getEvolutionClass(kpis.operationnel.evolutionProductivite)"
                        class="text-sm font-medium">
                        {{ kpis.operationnel.evolutionProductivite > 0 ? '+' : '' }}{{
                            kpis.operationnel.evolutionProductivite }}%
                    </span>
                    <span class="text-xs text-gray-500 ml-2">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-sm font-medium text-gray-600 mb-2">Taux de Service</h3>
                <p class="text-2xl font-bold text-gray-900">{{ kpis.operationnel.tauxService }}%</p>
                <div class="flex items-center mt-2">
                    <span :class="getEvolutionClass(kpis.operationnel.evolutionTauxService)"
                        class="text-sm font-medium">
                        {{ kpis.operationnel.evolutionTauxService > 0 ? '+' : '' }}{{
                            kpis.operationnel.evolutionTauxService }}%
                    </span>
                    <span class="text-xs text-gray-500 ml-2">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-sm font-medium text-gray-600 mb-2">Délai Livraison</h3>
                <p class="text-2xl font-bold text-gray-900">{{ kpis.operationnel.delaiLivraison }} jours</p>
                <div class="flex items-center mt-2">
                    <span :class="getEvolutionClass(kpis.operationnel.evolutionDelaiLivraison)"
                        class="text-sm font-medium">
                        {{ kpis.operationnel.evolutionDelaiLivraison > 0 ? '+' : '' }}{{
                            kpis.operationnel.evolutionDelaiLivraison }}%
                    </span>
                    <span class="text-xs text-gray-500 ml-2">vs {{ getComparaisonLabel() }}</span>
                </div>
            </div>
        </div>

        <!-- Analyses détaillées -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Évolution par catégorie -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">📊 Évolution par Catégorie</h3>
                <div class="space-y-4">
                    <div v-for="categorie in evolutionCategories" :key="categorie.id"
                        class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-4 h-4 rounded-full mr-3" :style="{ backgroundColor: categorie.couleur }">
                            </div>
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
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">👥 Performance par Commercial</h3>
                <div class="space-y-4">
                    <div v-for="commercial in performanceCommerciaux" :key="commercial.id"
                        class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                                <span class="text-blue-600 font-medium text-sm">{{ commercial.initiale }}</span>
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
import { ref, reactive, onMounted } from 'vue'
import axiosInstance from '@/lib/axios'

// États réactifs
const periode = ref('mois')
const comparaison = ref('periode_precedente')

const kpis = reactive({
    commercial: {
        ca: 0,
        evolutionCA: 0,
        nombreFactures: 0,
        evolutionFactures: 0,
        panierMoyen: 0,
        evolutionPanier: 0,
        margeBrute: 0,
        evolutionMarge: 0
    },
    financier: {
        tresorerie: 0,
        evolutionTresorerie: 0,
        creances: 0,
        evolutionCreances: 0,
        delaiPaiement: 0,
        evolutionDelai: 0,
        rentabilite: 0,
        evolutionRentabilite: 0
    },
    operationnel: {
        rotationStock: 0,
        evolutionRotation: 0,
        productivite: 0,
        evolutionProductivite: 0,
        tauxService: 0,
        evolutionTauxService: 0,
        delaiLivraison: 0,
        evolutionDelaiLivraison: 0
    }
})

const evolutionCategories = ref([])
const performanceCommerciaux = ref([])

// Méthodes
const chargerIndicateurs = async () => {
    try {
        const response = await axiosInstance.get('/api/dashboard/indicateurs-detailles', {
            params: {
                periode: periode.value,
                comparaison: comparaison.value
            }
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
        console.error('Erreur lors du chargement des indicateurs:', error)
    }
}

const getComparaisonLabel = () => {
    const labels = {
        'periode_precedente': 'période précédente',
        'meme_periode_annee_precedente': 'même période 2023',
        'objectif': 'objectif'
    }
    return labels[comparaison.value] || 'période précédente'
}

const getEvolutionClass = (evolution: number) => {
    if (evolution > 0) return 'text-green-600'
    if (evolution < 0) return 'text-red-600'
    return 'text-gray-600'
}

const formatMontant = (montant: number) => {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XAF',
        minimumFractionDigits: 0
    }).format(montant)
}

const exporterRapport = () => {
    // Logique d'export PDF/Excel
    console.log('Export du rapport...')
}

// Initialisation
onMounted(() => {
    chargerIndicateurs()
})
</script>

<style module>
/* Styles personnalisés si nécessaire */
</style>