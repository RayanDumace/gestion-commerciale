<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold text-green-700">Productions Marchandises</h2>
            <div class="flex items-center gap-2">
                <button @click="exportData"
                    class="bg-green-500 text-white px-4 py-2 rounded-lg shadow-lg hover:bg-green-600 transition-all">
                    📊 Export
                </button>
            </div>
        </div>

        <!-- Filtres -->
        <div class="bg-white p-4 rounded-lg shadow-lg border border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">🔍 Filtres de recherche</h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <input v-model="filtre.numero" placeholder="Numéro production..."
                    class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all" />
                <input v-model="filtre.date_debut" type="date"
                    class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all" />
                <input v-model="filtre.date_fin" type="date"
                    class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all" />
                <select v-model="filtre.marchandise_id"
                    class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all">
                    <option value="">Toutes les marchandises</option>
                    <option v-for="march in marchandises" :key="march.id" :value="march.id">{{ march.libelle }}</option>
                </select>
            </div>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-lg shadow-lg overflow-hidden border border-gray-200">
            <table class="w-full">
                <thead>
                    <tr class="bg-gradient-to-r from-green-500 to-green-600 text-white">
                        <th class="p-4 text-left font-semibold">📋 Numéro</th>
                        <th class="p-4 text-left font-semibold">🏷️ Marchandise</th>
                        <th class="p-4 text-left font-semibold">📊 Quantité</th>
                        <th class="p-4 text-left font-semibold">📈 Rendement</th>
                        <th class="p-4 text-left font-semibold">💰 Coût</th>
                        <th class="p-4 text-left font-semibold">⏱️ Temps</th>
                        <th class="p-4 text-left font-semibold">⭐ Qualité</th>
                        <th class="p-4 text-left font-semibold">📅 Date</th>
                        <th class="p-4 text-left font-semibold">👤 Opérateur</th>
                        <th class="p-4 text-left font-semibold">⚙️ Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="production in productionsFiltres" :key="production.id"
                        class="border-b border-gray-200 hover:bg-gradient-to-r hover:from-green-50 hover:to-emerald-50 transition-all duration-200 cursor-pointer"
                        @dblclick="voirDetails(production)">
                        <td class="p-4">
                            <span class="font-mono text-sm bg-green-100 text-green-800 px-2 py-1 rounded">{{
                                production.numero }}</span>
                        </td>
                        <td class="p-4 font-medium">{{ production.marchandise?.libelle }}</td>
                        <td class="p-4">
                            <div class="text-sm">
                                <div class="font-semibold">{{ production.quantite_produite }} {{
                                    production.marchandise?.unite_mesure }}</div>
                                <div class="text-gray-500">Prévu: {{ production.quantite_prevue }}</div>
                                <div :class="production.ecart_quantite >= 0 ? 'text-green-600' : 'text-red-600'"
                                    class="text-xs">
                                    {{ production.ecart_quantite >= 0 ? '+' : '' }}{{ production.ecart_quantite }}
                                </div>
                            </div>
                        </td>
                        <td class="p-4">
                            <div class="flex items-center">
                                <div class="w-16 bg-gray-200 rounded-full h-2 mr-2">
                                    <div class="bg-green-500 h-2 rounded-full"
                                        :style="{ width: Math.min(production.rendement, 100) + '%' }"></div>
                                </div>
                                <span class="text-sm font-medium">{{ isNaN(production.rendement) ? '0' :
                                    Math.round(production.rendement) }}%</span>
                            </div>
                        </td>
                        <td class="p-4">
                            <div class="text-sm">
                                <div class="font-semibold">{{ formatPrix(production.cout_reel) }}</div>
                                <div class="text-gray-500">Prévu: {{ formatPrix(production.cout_prevue) }}</div>
                                <div :class="production.ecart_cout >= 0 ? 'text-red-600' : 'text-green-600'"
                                    class="text-xs">
                                    {{ production.ecart_cout >= 0 ? '+' : '' }}{{ formatPrix(production.ecart_cout) }}
                                </div>
                            </div>
                        </td>
                        <td class="p-4">
                            <div class="text-sm">
                                <div class="font-semibold">{{ production.temps_reel_heures }}h</div>
                                <div class="text-gray-500">Prévu: {{ production.temps_prevue_heures }}h</div>
                                <div :class="production.ecart_temps >= 0 ? 'text-red-600' : 'text-green-600'"
                                    class="text-xs">
                                    {{ production.ecart_temps >= 0 ? '+' : '' }}{{ production.ecart_temps }}h
                                </div>
                            </div>
                        </td>
                        <td class="p-4">
                            <span :class="getQualiteClass(production.qualite_reelle)"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                                {{ production.qualite_reelle }}%
                            </span>
                        </td>
                        <td class="p-4 text-sm text-gray-600">{{ formatDate(production.date_production) }}</td>
                        <td class="p-4 text-sm">{{ production.operateur?.name || '-' }}</td>
                        <td class="p-4">
                            <div class="flex space-x-2">
                                <button @click="voirDetails(production)"
                                    class="inline-flex items-center px-3 py-1 border border-gray-300 text-gray-700 rounded-md hover:bg-gray-50 transition-colors text-sm">
                                    👁️ Détails
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal Détails -->
        <div v-if="showDetails" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-4xl max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-xl font-semibold text-gray-800">Détails de la production</h3>
                </div>

                <!-- Contenu des détails -->
                <div class="p-6 space-y-6" v-if="selectedProduction">
                    <!-- Informations générales -->
                    <div class="bg-green-50 p-4 rounded-lg border-l-4 border-green-400">
                        <h4 class="text-lg font-semibold text-green-800 mb-4">📊 Informations générales</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Numéro de production</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedProduction.numero }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Ordre de production</label>
                                <p class="text-lg font-semibold text-gray-800">{{
                                    selectedProduction.ordre_production?.numero }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Marchandise produite</label>
                                <p class="text-lg font-semibold text-gray-800">{{
                                    selectedProduction.marchandise?.libelle }}
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Opérateur</label>
                                <p class="text-gray-800">{{ selectedProduction.operateur?.name || '-' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Quantités et rendement -->
                    <div class="bg-blue-50 p-4 rounded-lg border-l-4 border-blue-400">
                        <h4 class="text-lg font-semibold text-blue-800 mb-4">📦 Quantités et rendement</h4>
                        <div class="grid grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Quantité prévue</label>
                                <p class="text-lg font-semibold text-gray-800">
                                    {{ selectedProduction.quantite_prevue }} {{
                                        selectedProduction.marchandise?.unite_mesure }}
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Quantité produite</label>
                                <p class="text-lg font-semibold text-gray-800">
                                    {{ selectedProduction.quantite_produite }} {{
                                        selectedProduction.marchandise?.unite_mesure }}
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Rendement</label>
                                <div class="flex items-center">
                                    <div class="w-20 bg-gray-200 rounded-full h-3 mr-2">
                                        <div class="bg-blue-500 h-3 rounded-full"
                                            :style="{ width: Math.min(selectedProduction.rendement, 100) + '%' }"></div>
                                    </div>
                                    <span class="text-lg font-semibold text-gray-800">{{
                                        isNaN(selectedProduction.rendement) ? '0' :
                                            Math.round(selectedProduction.rendement) }}%</span>
                                </div>
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-600">Écart quantité</label>
                            <p :class="selectedProduction.ecart_quantite >= 0 ? 'text-green-600' : 'text-red-600'"
                                class="text-lg font-semibold">
                                {{ selectedProduction.ecart_quantite >= 0 ? '+' : '' }}{{
                                    selectedProduction.ecart_quantite }} {{ selectedProduction.marchandise?.unite_mesure }}
                            </p>
                        </div>
                    </div>

                    <!-- Coûts -->
                    <div class="bg-purple-50 p-4 rounded-lg border-l-4 border-purple-400">
                        <h4 class="text-lg font-semibold text-purple-800 mb-4">💰 Coûts</h4>
                        <div class="grid grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Coût prévu</label>
                                <p class="text-lg font-semibold text-gray-800">{{
                                    formatPrix(selectedProduction.cout_prevue) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Coût réel</label>
                                <p class="text-lg font-semibold text-gray-800">{{
                                    formatPrix(selectedProduction.cout_reel) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Écart coût</label>
                                <p :class="selectedProduction.ecart_cout >= 0 ? 'text-red-600' : 'text-green-600'"
                                    class="text-lg font-semibold">
                                    {{ selectedProduction.ecart_cout >= 0 ? '+' : '' }}{{
                                        formatPrix(selectedProduction.ecart_cout) }}
                                </p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-600">Coût total</label>
                            <p class="text-lg font-semibold text-gray-800">{{ formatPrix(selectedProduction.cout_total)
                                }}</p>
                        </div>
                    </div>

                    <!-- Temps et qualité -->
                    <div class="bg-yellow-50 p-4 rounded-lg border-l-4 border-yellow-400">
                        <h4 class="text-lg font-semibold text-yellow-800 mb-4">⏱️ Temps et qualité</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Temps prévu</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedProduction.temps_prevue_heures
                                    }} heures</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Temps réel</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedProduction.temps_reel_heures
                                    }} heures</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Écart temps</label>
                                <p :class="selectedProduction.ecart_temps >= 0 ? 'text-red-600' : 'text-green-600'"
                                    class="text-lg font-semibold">
                                    {{ selectedProduction.ecart_temps >= 0 ? '+' : '' }}{{
                                        selectedProduction.ecart_temps }} heures
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Qualité réelle</label>
                                <span :class="getQualiteClass(selectedProduction.qualite_reelle)"
                                    class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium">
                                    {{ selectedProduction.qualite_reelle }}%
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div v-if="selectedProduction.notes" class="bg-gray-50 p-4 rounded-lg border-l-4 border-gray-400">
                        <h4 class="text-lg font-semibold text-gray-800 mb-4">📝 Notes</h4>
                        <p class="text-gray-800 whitespace-pre-wrap">{{ selectedProduction.notes }}</p>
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
    </div>
</template>

<script setup>
import { ref, reactive, onMounted, computed, watch } from 'vue'
import axiosInstance from '@/lib/axios'
import { getDownloadUrl } from '@/utils/url';

const productions = ref([])
const marchandises = ref([])

const showDetails = ref(false)
const selectedProduction = ref(null)

const filtre = reactive({
    numero: '',
    date_debut: '',
    date_fin: '',
    marchandise_id: ''
})

const productionsFiltres = computed(() => {
    return productions.value.filter(production => {
        // Filtre par numéro
        if (filtre.numero && !production.numero?.toLowerCase().includes(filtre.numero.toLowerCase())) {
            return false
        }

        // Filtre par date début
        if (filtre.date_debut && new Date(production.date_production) < new Date(filtre.date_debut)) {
            return false
        }

        // Filtre par date fin
        if (filtre.date_fin && new Date(production.date_production) > new Date(filtre.date_fin)) {
            return false
        }

        // Filtre par marchandise
        if (filtre.marchandise_id && String(production.marchandise_id) !== String(filtre.marchandise_id)) {
            return false
        }

        return true
    })
})

// Debounce pour les filtres
let debounceTimer
watch(filtre, () => {
    clearTimeout(debounceTimer)
    debounceTimer = setTimeout(() => {
        loadProductions()
    }, 300)
}, { deep: true })

onMounted(async () => {
    await Promise.all([
        loadProductions(),
        loadMarchandises()
    ])
})

async function loadProductions() {
    try {
        const params = new URLSearchParams()

        if (filtre.numero) params.append('numero', filtre.numero)
        if (filtre.date_debut) params.append('date_debut', filtre.date_debut)
        if (filtre.date_fin) params.append('date_fin', filtre.date_fin)
        if (filtre.marchandise_id) params.append('marchandise_id', filtre.marchandise_id)

        const response = await axiosInstance.get(`/api/productions-marchandise?${params.toString()}`)
        productions.value = response.data || []
    } catch (error) {
        console.error('Erreur lors du chargement des productions :', error)
        alert('Erreur lors du chargement des productions : ' + (error.response?.data?.message || error.message))
    }
}

async function loadMarchandises() {
    try {
        const response = await axiosInstance.get('/api/marchandises')
        marchandises.value = response.data
    } catch (error) {
        console.error('Erreur lors du chargement des marchandises :', error)
    }
}

function voirDetails(production) {
    selectedProduction.value = production
    showDetails.value = true
}

async function exportData() {
    try {
        const params = new URLSearchParams()

        if (filtre.numero) params.append('numero', filtre.numero)
        if (filtre.date_debut) params.append('date_debut', filtre.date_debut)
        if (filtre.date_fin) params.append('date_fin', filtre.date_fin)
        if (filtre.marchandise_id) params.append('marchandise_id', filtre.marchandise_id)

        const response = await axiosInstance.get(`/api/productions-marchandise/export?${params.toString()}`, {
            responseType: 'blob'
        })

        const url = window.URL.createObjectURL(new Blob([response.data]))
        const link = document.createElement('a')
        link.href = url
        link.setAttribute('download', `productions_marchandises_${new Date().toISOString().split('T')[0]}.csv`)
        document.body.appendChild(link)
        link.click()
        link.remove()
    } catch (error) {
        console.error('Erreur lors de l\'export :', error)
        alert('Erreur lors de l\'export : ' + (error.response?.data?.message || error.message))
    }
}

function formatDate(date) {
    if (!date) return '-'
    return new Date(date).toLocaleDateString('fr-FR')
}

function formatPrix(prix) {
    if (prix === null || prix === undefined) return '-'
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XAF' }).format(prix)
}

function getQualiteClass(qualite) {
    if (qualite >= 90) return 'bg-green-100 text-green-800'
    if (qualite >= 75) return 'bg-yellow-100 text-yellow-800'
    if (qualite >= 60) return 'bg-orange-100 text-orange-800'
    return 'bg-red-100 text-red-800'
}
</script>
