<template>
    <div v-if="show" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-10 mx-auto p-5 border w-11/12 md:w-4/5 lg:w-3/4 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900">Mouvements de Stock</h3>
                    <div class="flex items-center gap-3">
                        <!-- Bouton Export PDF -->
                        <button
                            @click="exporterMouvementsPDF"
                            class="inline-flex items-center px-3 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700"
                        >
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            Exporter PDF
                        </button>
                        <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div v-if="stock" class="mb-6">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-gray-700">Article</label>
                                <p class="text-sm font-medium text-gray-900">{{ stock.article?.nom }}</p>
                                <p class="text-xs text-gray-500">{{ stock.article?.code }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-700">Entrepôt</label>
                                <p class="text-sm font-medium text-gray-900">{{ stock.entrepot?.libelle }}</p>
                                <p class="text-xs text-gray-500">{{ stock.entrepot?.ville }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-700">Stock Actuel</label>
                                <p class="text-lg font-bold text-gray-900">{{ formatNumber(stock.stock_actuel) }} {{ stock.article?.unite }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filtres des mouvements -->
                <div class="mb-4 flex space-x-4">
                    <select
                        v-model="movementFilter"
                        @change="loadMovements"
                        class="px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500"
                    >
                        <option value="">Tous les mouvements</option>
                        <option value="entree">Entrées uniquement</option>
                        <option value="sortie">Sorties uniquement</option>
                    </select>

                    <select
                        v-model="dateFilter"
                        @change="loadMovements"
                        class="px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500"
                    >
                        <option value="">Toutes les dates</option>
                        <option value="7">7 derniers jours</option>
                        <option value="30">30 derniers jours</option>
                        <option value="90">90 derniers jours</option>
                    </select>
                </div>

                <!-- Tableau des mouvements -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Date
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Type
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Numéro
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Motif
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Quantité
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Prix Unitaire
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Montant HT
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Statut
                                </th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-if="loadingMovements" class="animate-pulse">
                                <td colspan="9" class="px-6 py-4 text-center">
                                    <div class="flex items-center justify-center">
                                        <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-green-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        Chargement des mouvements...
                                    </div>
                                </td>
                            </tr>
                            <tr v-else-if="movements.length === 0">
                                <td colspan="9" class="px-6 py-8 text-center">
                                    <div class="flex flex-col items-center">
                                        <svg class="w-12 h-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                        </svg>
                                        <h3 class="text-lg font-medium text-gray-900 mb-2">Aucun mouvement trouvé</h3>
                                        <p class="text-gray-500">Aucun mouvement ne correspond aux filtres sélectionnés</p>
                                    </div>
                                </td>
                            </tr>
                            <tr v-else v-for="movement in movements" :key="movement.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ formatDate(movement.date) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getMovementTypeClass(movement.type)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                                        {{ getMovementTypeLabel(movement.type) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ movement.numero }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ movement.motif }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span :class="getQuantityClass(movement.type)">
                                        {{ movement.type === 'entree' ? '+' : '-' }}{{ formatNumber(movement.quantite) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ formatCurrency(movement.prix_unitaire) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ formatCurrency(movement.montant_ht) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span 
                                        v-if="movement.statut"
                                        :class="{
                                            'bg-green-100 text-green-800': movement.statut === 'validée' || movement.statut === 'validee',
                                            'bg-yellow-100 text-yellow-800': movement.statut === 'en_attente',
                                            'bg-red-100 text-red-800': movement.statut === 'rejetee' || movement.statut === 'rejetée'
                                        }" 
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                    >
                                        {{ (movement.statut === 'validée' || movement.statut === 'validee') ? '✓ Validée' : movement.statut === 'en_attente' ? '⏳ En attente' : '❌ Rejetée' }}
                                    </span>
                                    <span v-else class="text-xs text-gray-400">-</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <button 
                                        @click="showMovementDetails(movement)"
                                        class="inline-flex items-center px-3 py-1 border border-transparent rounded-md shadow-sm text-xs font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none"
                                    >
                                        📋 Détails
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Modal Détails du mouvement -->
                <div v-if="showDetailsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
                    <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
                        <div class="border-b bg-gray-50 p-6">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xl font-bold text-gray-800">📋 Détails du Mouvement</h3>
                                <button @click="closeDetailsModal" class="text-gray-500 hover:text-gray-700 text-2xl">×</button>
                            </div>
                        </div>
                        
                        <div class="p-6" v-if="selectedMovement">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- Informations générales -->
                                <div class="bg-gray-50 rounded-lg p-4">
                                    <h4 class="font-semibold text-gray-800 mb-3">📊 Informations</h4>
                                    <div class="space-y-2 text-sm">
                                        <div class="flex justify-between">
                                            <span class="font-medium">Type:</span>
                                            <span :class="selectedMovement.type === 'entree' ? 'text-green-600' : 'text-red-600'">
                                                {{ selectedMovement.type === 'entree' ? '📥 Entrée' : '📤 Sortie' }}
                                            </span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="font-medium">N° Bon:</span>
                                            <span class="font-mono bg-gray-200 px-2 py-1 rounded text-xs">{{ selectedMovement.numero }}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="font-medium">Date:</span>
                                            <span>{{ formatDate(selectedMovement.date) }}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="font-medium">Motif:</span>
                                            <span>{{ selectedMovement.motif || '-' }}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="font-medium">Statut:</span>
                                            <span 
                                                :class="{
                                                    'bg-green-100 text-green-800': selectedMovement.statut === 'validée' || selectedMovement.statut === 'validee',
                                                    'bg-yellow-100 text-yellow-800': selectedMovement.statut === 'en_attente',
                                                    'bg-red-100 text-red-800': selectedMovement.statut === 'rejetee' || selectedMovement.statut === 'rejetée'
                                                }" 
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                            >
                                                {{ (selectedMovement.statut === 'validée' || selectedMovement.statut === 'validee') ? '✓ Validée' : selectedMovement.statut === 'en_attente' ? '⏳ En attente' : '❌ Rejetée' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Informations financières -->
                                <div class="bg-gray-50 rounded-lg p-4">
                                    <h4 class="font-semibold text-gray-800 mb-3">💰 Informations Financières</h4>
                                    <div class="space-y-2 text-sm">
                                        <div class="flex justify-between">
                                            <span class="font-medium">Quantité:</span>
                                            <span class="font-bold" :class="getQuantityClass(selectedMovement.type)">
                                                {{ selectedMovement.type === 'entree' ? '+' : '-' }}{{ formatNumber(selectedMovement.quantite) }}
                                                <span v-if="resumeConditionnement(selectedMovement.quantite)" class="text-xs text-gray-500">
                                                    ({{ resumeConditionnement(selectedMovement.quantite) }})
                                                </span>
                                            </span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="font-medium">Prix unitaire:</span>
                                            <span>{{ formatCurrency(selectedMovement.prix_unitaire) }}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="font-medium">Montant HT:</span>
                                            <span class="font-bold">{{ formatCurrency(selectedMovement.montant_ht) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="border-t bg-gray-50 p-6">
                            <div class="flex justify-end">
                                <button 
                                    @click="closeDetailsModal"
                                    class="px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50"
                                >
                                    Fermer
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex justify-end pt-4 border-t border-gray-200 mt-6">
                    <button
                        @click="$emit('close')"
                        class="px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500"
                    >
                        Fermer
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { trimDecimalZeros } from '@/lib/numberDisplay';
import { ref, watch } from 'vue'
import axiosInstance from '@/lib/axios'
import { conditionnementArticle } from '@/lib/conditionnement'
import { getDownloadUrl } from '@/utils/url';

interface Props {
    show: boolean
    stock: any
}

interface Emits {
    (e: 'close'): void
}

const props = defineProps<Props>()
const emit = defineEmits<Emits>()

const movements = ref<any[]>([])
const loadingMovements = ref(false)
const movementFilter = ref('')
const dateFilter = ref('')
const showDetailsModal = ref(false)
const selectedMovement = ref<any>(null)

// Fonctions pour gérer le modal de détails
const showMovementDetails = (movement: any) => {
    selectedMovement.value = movement
    showDetailsModal.value = true
}

const closeDetailsModal = () => {
    showDetailsModal.value = false
    selectedMovement.value = null
}

// Charger les mouvements quand le stock change
watch(() => props.stock, (newStock) => {
    if (newStock) {
        loadMovements()
    }
}, { immediate: true })

const loadMovements = async () => {
    if (!props.stock) return

    loadingMovements.value = true
    try {
        const params = new URLSearchParams()
        if (movementFilter.value) {
            params.append('type', movementFilter.value)
        }
        if (dateFilter.value) {
            params.append('days', dateFilter.value)
        }

        const response = await axiosInstance.get(`/api/stocks-par-entrepot/${props.stock.id}/mouvements?${params}`)
        movements.value = response.data
    } catch (error) {
        console.error('Erreur lors du chargement des mouvements:', error)
        movements.value = []
    } finally {
        loadingMovements.value = false
    }
}

const formatNumber = (value: any) => {
    if (value === null || value === undefined) return '0'
    return trimDecimalZeros(parseFloat(value).toFixed(2))
}

const resumeConditionnement = (quantite: number | string) => {
    const conditionnement = conditionnementArticle(props.stock?.article)

    if (conditionnement.multiplicateur <= 1) return null

    return `${Math.floor(Number(quantite || 0) / conditionnement.multiplicateur)} ${conditionnement.conditionnement}`
}

const formatCurrency = (value: any) => {
    if (value === null || value === undefined) return '0 FCFA'
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XOF'
    }).format(parseFloat(value))
}

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    })
}

const getMovementTypeClass = (type: string) => {
    return type === 'entree'
        ? 'bg-green-100 text-green-800'
        : 'bg-red-100 text-red-800'
}

const getMovementTypeLabel = (type: string) => {
    return type === 'entree' ? 'Entrée' : 'Sortie'
}

const getQuantityClass = (type: string) => {
    return type === 'entree'
        ? 'text-green-600 font-medium'
        : 'text-red-600 font-medium'
}

const exporterMouvementsPDF = () => {
    if (!props.stock) return

    // Construire l'URL avec les paramètres
    const url = `/api/stocks-par-entrepot/${props.stock.id}/mouvements/export-pdf`;
    const link = document.createElement('a')
    link.href = url
    link.download = `mouvements_stock_${props.stock.article?.code}_${new Date().toISOString().split('T')[0]}.pdf`
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
}
</script>

<style scoped>
.animate-pulse {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

.animate-spin {
    animation: spin 1s linear infinite;
}

@keyframes pulse {
    0%, 100% {
        opacity: 1;
    }
    50% {
        opacity: .5;
    }
}

@keyframes spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}
</style>
