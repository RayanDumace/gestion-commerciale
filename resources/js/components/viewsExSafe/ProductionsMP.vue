<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold text-green-700">Productions de Matières Premières</h2>
            <div class="flex items-center gap-2">
                <button @click="exportProductions"
                    class="bg-green-500 text-white px-4 py-2 rounded-lg shadow-lg hover:bg-green-600 transition-all">
                    📊 Exporter
                </button>
                <button @click="voirStatistiques"
                    class="bg-blue-500 text-white px-4 py-2 rounded-lg shadow-lg hover:bg-blue-600 transition-all">
                    📈 Statistiques
                </button>
            </div>
        </div>

        <!-- Filtres -->
        <div class="bg-white p-4 rounded-lg shadow-lg border border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">🔍 Filtres de recherche</h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <input v-model="filtre.numero_production" placeholder="Numéro production..."
                    class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all" />
                <select v-model="filtre.matiere_premiere_id"
                    class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all">
                    <option value="">Toutes les MP</option>
                                         <option v-for="mp in matieresPremieres" :key="mp.id" :value="mp.id">{{ mp.nom }}</option>
                </select>
                <select v-model="filtre.statut_qualite"
                    class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all">
                    <option value="">Tous statuts qualité</option>
                    <option value="conforme">Conforme</option>
                    <option value="non_conforme">Non conforme</option>
                    <option value="a_controler">À contrôler</option>
                </select>
                <input v-model="filtre.operateur" placeholder="Opérateur..."
                    class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all" />
            </div>
            <div class="grid grid-cols-2 gap-4 mt-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Date début</label>
                    <input v-model="filtre.date_debut" type="date"
                        class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Date fin</label>
                    <input v-model="filtre.date_fin" type="date"
                        class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all" />
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-lg shadow-lg overflow-hidden border border-gray-200">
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
                    <tr v-for="production in productions" :key="production.id"
                        class="border-b border-gray-200 hover:bg-gradient-to-r hover:from-green-50 hover:to-emerald-50 transition-all duration-200 cursor-pointer"
                        @dblclick="voirDetails(production)">
                        <td class="p-4">
                            <span class="font-mono text-sm bg-green-100 text-green-800 px-2 py-1 rounded">
                                {{ production.numero_production }}
                            </span>
                        </td>
                                                 <td class="p-4 font-medium">{{ production.matiere_premiere?.nom }}</td>
                        <td class="p-4">
                            <div class="text-sm">
                                <div class="font-semibold">{{ production.quantite_produite }} {{
                                    production.matiere_premiere?.unite }}</div>
                                <div class="text-gray-500">Prévu: {{ production.quantite_prevue }}</div>
                                <div :class="production.ecart_quantite >= 0 ? 'text-green-600' : 'text-red-600'"
                                    class="text-xs">
                                    Écart: {{ production.ecart_quantite }}
                                </div>
                            </div>
                        </td>
                        <td class="p-4">
                            <div class="text-sm">
                                <div class="font-semibold">{{ production.temps_production_heures }}h</div>
                                <div class="text-gray-500">Prévu: {{ production.temps_prevue_heures }}h</div>
                                <div :class="production.ecart_temps >= 0 ? 'text-red-600' : 'text-green-600'"
                                    class="text-xs">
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
                                <span :class="getStatutQualiteClass(production.statut_qualite)"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                                    {{ getStatutQualiteLabel(production.statut_qualite) }}
                                </span>
                                <div class="text-xs text-gray-600">{{ production.qualite }}%</div>
                                <div class="text-xs text-gray-500">{{ production.rendement }}% rendement</div>
                            </div>
                        </td>
                        <td class="p-4 text-sm">
                            <div>{{ production.operateur || '-' }}</div>
                            <div class="text-gray-500 text-xs">{{ production.atelier || '-' }}</div>
                        </td>
                        <td class="p-4 text-sm text-gray-600">{{ formatDate(production.date_production) }}</td>
                        <td class="p-4">
                            <button @click="voirDetails(production)"
                                class="inline-flex items-center px-3 py-1 border border-gray-300 text-gray-700 rounded-md hover:bg-gray-50 transition-colors text-sm">
                                👁️ Détails
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div v-if="pagination"
            class="flex justify-between items-center bg-white p-4 rounded-lg shadow-lg border border-gray-200">
            <div class="text-sm text-gray-600">
                Affichage {{ pagination.from }} à {{ pagination.to }} sur {{ pagination.total }} productions
            </div>
            <div class="flex space-x-2">
                <button @click="changerPage(pagination.current_page - 1)" :disabled="pagination.current_page === 1"
                    :class="[
                        'px-3 py-2 rounded-lg transition-all',
                        pagination.current_page === 1
                            ? 'bg-gray-200 text-gray-400 cursor-not-allowed'
                            : 'bg-green-500 text-white hover:bg-green-600'
                    ]">
                    ← Précédent
                </button>
                <span class="px-3 py-2 bg-gray-100 rounded-lg">
                    Page {{ pagination.current_page }} sur {{ pagination.last_page }}
                </span>
                <button @click="changerPage(pagination.current_page + 1)"
                    :disabled="pagination.current_page === pagination.last_page" :class="[
                        'px-3 py-2 rounded-lg transition-all',
                        pagination.current_page === pagination.last_page
                            ? 'bg-gray-200 text-gray-400 cursor-not-allowed'
                            : 'bg-green-500 text-white hover:bg-green-600'
                    ]">
                    Suivant →
                </button>
            </div>
        </div>

        <!-- Modal Détails -->
        <div v-if="showDetails" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-4xl max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-xl font-semibold text-gray-800">Détails de la production</h3>
                    <p class="text-sm text-gray-600 mt-2">{{ selectedProduction?.numero_production }}</p>
                </div>

                <div class="p-6 space-y-6" v-if="selectedProduction">
                    <!-- Informations générales -->
                    <div class="bg-green-50 p-4 rounded-lg border-l-4 border-green-400">
                        <h4 class="text-lg font-semibold text-green-800 mb-4">📊 Informations générales</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Numéro production</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedProduction.numero_production
                                }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Ordre de production</label>
                                <p class="text-lg font-semibold text-gray-800">{{
                                    selectedProduction.ordre_production?.numero }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Matière première</label>
                                                                 <p class="text-lg font-semibold text-gray-800">{{
                                     selectedProduction.matiere_premiere?.nom }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Date de production</label>
                                <p class="text-gray-800">{{ formatDate(selectedProduction.date_production) }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Quantités et rendement -->
                    <div class="bg-blue-50 p-4 rounded-lg border-l-4 border-blue-400">
                        <h4 class="text-lg font-semibold text-blue-800 mb-4">📦 Quantités et rendement</h4>
                        <div class="grid grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Quantité produite</label>
                                <p class="text-lg font-semibold text-gray-800">
                                    {{ selectedProduction.quantite_produite }} {{
                                        selectedProduction.matiere_premiere?.unite }}
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Quantité prévue</label>
                                <p class="text-gray-800">{{ selectedProduction.quantite_prevue }} {{
                                    selectedProduction.matiere_premiere?.unite }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Écart quantité</label>
                                <p :class="selectedProduction.ecart_quantite >= 0 ? 'text-green-600' : 'text-red-600'"
                                    class="font-semibold">
                                    {{ selectedProduction.ecart_quantite }} {{
                                        selectedProduction.matiere_premiere?.unite }}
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
                                <span :class="getStatutQualiteClass(selectedProduction.statut_qualite)"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                                    {{ getStatutQualiteLabel(selectedProduction.statut_qualite) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Temps et coûts -->
                    <div class="bg-purple-50 p-4 rounded-lg border-l-4 border-purple-400">
                        <h4 class="text-lg font-semibold text-purple-800 mb-4">⏱️ Temps et coûts</h4>
                        <div class="grid grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Temps production</label>
                                <p class="text-lg font-semibold text-gray-800">{{
                                    selectedProduction.temps_production_heures }}h</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Temps prévu</label>
                                <p class="text-gray-800">{{ selectedProduction.temps_prevue_heures }}h</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Écart temps</label>
                                <p :class="selectedProduction.ecart_temps >= 0 ? 'text-red-600' : 'text-green-600'"
                                    class="font-semibold">
                                    {{ selectedProduction.ecart_temps }}h
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Coût unitaire</label>
                                <p class="text-lg font-semibold text-gray-800">{{
                                    formatPrix(selectedProduction.cout_unitaire) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Coût total</label>
                                <p class="text-lg font-semibold text-gray-800">{{
                                    formatPrix(selectedProduction.cout_total) }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Informations de production -->
                    <div class="bg-yellow-50 p-4 rounded-lg border-l-4 border-yellow-400">
                        <h4 class="text-lg font-semibold text-yellow-800 mb-4">🏭 Informations de production</h4>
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
                    <div class="bg-gray-50 p-4 rounded-lg border-l-4 border-gray-400">
                        <h4 class="text-lg font-semibold text-gray-800 mb-4">📝 Observations et notes</h4>
                        <div class="space-y-4">
                            <div v-if="selectedProduction.observations">
                                <label class="block text-sm font-medium text-gray-600">Observations</label>
                                <p class="text-gray-800 whitespace-pre-wrap">{{ selectedProduction.observations }}</p>
                            </div>
                            <div v-if="selectedProduction.notes_qualite">
                                <label class="block text-sm font-medium text-gray-600">Notes qualité</label>
                                <p class="text-gray-800 whitespace-pre-wrap">{{ selectedProduction.notes_qualite }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                        <button @click="showDetails = false"
                            class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-all duration-200 font-medium">
                            ✕ Fermer
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Statistiques -->
        <div v-if="showStats" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-6xl max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-xl font-semibold text-gray-800">Statistiques des productions</h3>
                </div>

                <div class="p-6 space-y-6" v-if="statistiques">
                    <!-- Statistiques générales -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="bg-blue-50 p-4 rounded-lg border-l-4 border-blue-400">
                            <h4 class="text-lg font-semibold text-blue-800">Total Productions</h4>
                            <p class="text-2xl font-bold text-blue-600">{{ statistiques.total_productions }}</p>
                        </div>
                        <div class="bg-green-50 p-4 rounded-lg border-l-4 border-green-400">
                            <h4 class="text-lg font-semibold text-green-800">Quantité Totale</h4>
                            <p class="text-2xl font-bold text-green-600">{{ statistiques.quantite_totale_produite }}</p>
                        </div>
                        <div class="bg-purple-50 p-4 rounded-lg border-l-4 border-purple-400">
                            <h4 class="text-lg font-semibold text-purple-800">Rendement Moyen</h4>
                            <p class="text-2xl font-bold text-purple-600">{{ statistiques.rendement_moyen }}%</p>
                        </div>
                        <div class="bg-yellow-50 p-4 rounded-lg border-l-4 border-yellow-400">
                            <h4 class="text-lg font-semibold text-yellow-800">Qualité Moyenne</h4>
                            <p class="text-2xl font-bold text-yellow-600">{{ statistiques.qualite_moyenne }}%</p>
                        </div>
                    </div>

                    <!-- Répartition par statut qualité -->
                    <div class="bg-white p-4 rounded-lg border border-gray-200">
                        <h4 class="text-lg font-semibold text-gray-800 mb-4">Répartition par statut qualité</h4>
                        <div class="grid grid-cols-3 gap-4">
                            <div class="text-center">
                                <div class="text-2xl font-bold text-green-600">{{ statistiques.productions_conformes }}
                                </div>
                                <div class="text-sm text-gray-600">Conformes</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-red-600">{{ statistiques.productions_non_conformes
                                }}</div>
                                <div class="text-sm text-gray-600">Non conformes</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-yellow-600">{{ statistiques.productions_a_controler
                                }}</div>
                                <div class="text-sm text-gray-600">À contrôler</div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                        <button @click="showStats = false"
                            class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-all duration-200 font-medium">
                            ✕ Fermer
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted, computed, watch } from 'vue'
import axiosInstance from '@/lib/axios'
import { getDownloadUrl } from '@/utils/url';

const productions = ref([])
const matieresPremieres = ref([])
const pagination = ref(null)
const statistiques = ref(null)

const showDetails = ref(false)
const selectedProduction = ref(null)
const showStats = ref(false)

const filtre = reactive({
    numero_production: '',
    matiere_premiere_id: '',
    statut_qualite: '',
    operateur: '',
    date_debut: '',
    date_fin: ''
})

// Watcher pour appliquer automatiquement les filtres
let timeoutId = null
let isInitialized = false

watch(filtre, () => {
    // Ne pas appliquer les filtres au chargement initial
    if (!isInitialized) {
        isInitialized = true
        return
    }

    // Annuler le timeout précédent pour éviter trop de requêtes
    if (timeoutId) {
        clearTimeout(timeoutId)
    }

    // Appliquer les filtres après 300ms de délai
    timeoutId = setTimeout(() => {
        appliquerFiltres()
    }, 300)
}, { deep: true })

onMounted(async () => {
    try {
        const [productionsRes, mps] = await Promise.all([
            axiosInstance.get('/api/productions-mp'),
            axiosInstance.get('/api/ordres-production-mp/matieres-premieres')
        ])
        productions.value = productionsRes.data.data || productionsRes.data
        pagination.value = productionsRes.data.meta || null
        matieresPremieres.value = mps.data
    } catch (error) {
        console.error('Erreur lors du chargement des données :', error)
        alert('Erreur lors du chargement des données : ' + (error.response?.data?.message || error.message))
    }
})

// Charger les données initiales sans appliquer les filtres
async function chargerDonneesInitiales() {
    try {
        const response = await axiosInstance.get('/api/productions-mp')
        productions.value = response.data.data || response.data
        pagination.value = response.data.meta || null
    } catch (error) {
        console.error('Erreur lors du chargement des données :', error)
        alert('Erreur lors du chargement des données : ' + (error.response?.data?.message || error.message))
    }
}

async function appliquerFiltres() {
    try {
        const params = new URLSearchParams()
        Object.keys(filtre).forEach(key => {
            if (filtre[key]) {
                params.append(key, filtre[key])
            }
        })

        const response = await axiosInstance.get(`/api/productions-mp?${params.toString()}`)
        productions.value = response.data.data || response.data
        pagination.value = response.data.meta || null
    } catch (error) {
        console.error('Erreur lors du filtrage :', error)
        alert('Erreur lors du filtrage : ' + (error.response?.data?.message || error.message))
    }
}

async function changerPage(page) {
    try {
        const params = new URLSearchParams()
        Object.keys(filtre).forEach(key => {
            if (filtre[key]) {
                params.append(key, filtre[key])
            }
        })
        params.append('page', page)

        const response = await axiosInstance.get(`/api/productions-mp?${params.toString()}`)
        productions.value = response.data.data || response.data
        pagination.value = response.data.meta || null
    } catch (error) {
        console.error('Erreur lors du changement de page :', error)
        alert('Erreur lors du changement de page : ' + (error.response?.data?.message || error.message))
    }
}

async function voirStatistiques() {
    try {
        const params = new URLSearchParams()
        Object.keys(filtre).forEach(key => {
            if (filtre[key]) {
                params.append(key, filtre[key])
            }
        })

        const response = await axiosInstance.get(`/api/productions-mp/statistiques?${params.toString()}`)
        statistiques.value = response.data.statistiques_generales
        showStats.value = true
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques :', error)
        alert('Erreur lors du chargement des statistiques : ' + (error.response?.data?.message || error.message))
    }
}

async function exportProductions() {
    try {
        const params = new URLSearchParams()
        Object.keys(filtre).forEach(key => {
            if (filtre[key]) {
                params.append(key, filtre[key])
            }
        })

        const response = await axiosInstance.get(`/api/productions-mp/export?${params.toString()}`, {
            responseType: 'blob'
        })

        const url = window.URL.createObjectURL(new Blob([response.data]))
        const link = document.createElement('a')
        link.href = url
        link.setAttribute('download', `productions_mp_${new Date().toISOString().split('T')[0]}.csv`)
        document.body.appendChild(link)
        link.click()
        link.remove()
    } catch (error) {
        console.error('Erreur lors de l\'export :', error)
        alert('Erreur lors de l\'export : ' + (error.response?.data?.message || error.message))
    }
}

function voirDetails(production) {
    selectedProduction.value = production
    showDetails.value = true
}

function formatDate(date) {
    if (!date) return '-'
    return new Date(date).toLocaleDateString('fr-FR')
}

function formatPrix(prix) {
    if (!prix) return '-'
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(prix)
}

function getStatutQualiteClass(statut) {
    const classes = {
        'conforme': 'bg-green-100 text-green-800',
        'non_conforme': 'bg-red-100 text-red-800',
        'a_controler': 'bg-yellow-100 text-yellow-800'
    }
    return classes[statut] || 'bg-gray-100 text-gray-800'
}

function getStatutQualiteLabel(statut) {
    const labels = {
        'conforme': 'Conforme',
        'non_conforme': 'Non conforme',
        'a_controler': 'À contrôler'
    }
    return labels[statut] || statut
}
</script>
