<template>
    <div class="p-6">
        <!-- En-tête -->
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900 mb-2">🚨 Alertes de Stock</h1>
            <p class="text-gray-600">Surveillance en temps réel des stocks critiques</p>
        </div>

        <!-- Statistiques globales -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-xl shadow p-4">
                <div class="flex items-center">
                    <div class="p-2 bg-red-100 rounded-lg">
                        <span class="text-red-600 text-xl">❌</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-gray-600">Ruptures</p>
                        <p class="text-lg font-semibold text-gray-900">{{ stats.ruptures }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow p-4">
                <div class="flex items-center">
                    <div class="p-2 bg-yellow-100 rounded-lg">
                        <span class="text-yellow-600 text-xl">⚠️</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-gray-600">En Alerte</p>
                        <p class="text-lg font-semibold text-gray-900">{{ stats.alertes }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow p-4">
                <div class="flex items-center">
                    <div class="p-2 bg-blue-100 rounded-lg">
                        <span class="text-blue-600 text-xl">🏢</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-gray-600">Entrepôts Touchés</p>
                        <p class="text-lg font-semibold text-gray-900">{{ stats.entrepots }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow p-4">
                <div class="flex items-center">
                    <div class="p-2 bg-green-100 rounded-lg">
                        <span class="text-green-600 text-xl">💰</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-gray-600">Valeur Impactée</p>
                        <p class="text-lg font-semibold text-gray-900">{{ formatMontant(stats.valeurImpactee) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="bg-white rounded-xl shadow p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Entrepôt</label>
                    <select v-model="filtres.entrepot_id" class="w-full border rounded-lg px-3 py-2">
                        <option value="">Tous les entrepôts</option>
                        <option v-for="entrepot in entrepots" :key="entrepot.id" :value="entrepot.id">
                            {{ entrepot.libelle }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Type d'Alerte</label>
                    <select v-model="filtres.type_alerte" class="w-full border rounded-lg px-3 py-2">
                        <option value="">Toutes les alertes</option>
                        <option value="rupture">Ruptures</option>
                        <option value="alerte">En alerte</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Catégorie</label>
                    <select v-model="filtres.categorie_id" class="w-full border rounded-lg px-3 py-2">
                        <option value="">Toutes les catégories</option>
                        <option v-for="categorie in categories" :key="categorie.id" :value="categorie.id">
                            {{ categorie.libelle }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Actions</label>
                    <div class="flex space-x-2">
                        <button @click="actualiserAlertes"
                            class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">
                            🔄 Actualiser
                        </button>
                        <button @click="envoyerAlertesEmail"
                            class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg text-sm">
                            📧 Envoyer Email
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alertes par entrepôt -->
        <div class="space-y-6">
            <div v-for="entrepot in alertesParEntrepot" :key="entrepot.id"
                class="bg-white rounded-xl shadow overflow-hidden">
                <div class="bg-gray-50 px-6 py-4 border-b">
                    <div class="flex justify-between items-center">
                        <h3 class="text-lg font-semibold text-gray-900">
                            🏢 {{ entrepot.libelle }}
                        </h3>
                        <div class="flex space-x-4 text-sm">
                            <span class="text-red-600 font-semibold">
                                ❌ {{ entrepot.ruptures.length }} rupture(s)
                            </span>
                            <span class="text-yellow-600 font-semibold">
                                ⚠️ {{ entrepot.alertes.length }} alerte(s)
                            </span>
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <!-- Ruptures -->
                    <div v-if="entrepot.ruptures.length > 0" class="mb-6">
                        <h4 class="text-md font-semibold text-red-700 mb-3 flex items-center">
                            ❌ Articles en Rupture ({{ entrepot.ruptures.length }})
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div v-for="stock in entrepot.ruptures" :key="stock.id"
                                class="border border-red-200 rounded-lg p-4 bg-red-50">
                                <div class="flex justify-between items-start mb-2">
                                    <h5 class="font-semibold text-red-800">{{ stock.article.nom }}</h5>
                                    <span class="text-xs bg-red-200 text-red-800 px-2 py-1 rounded">Rupture</span>
                                </div>
                                <div class="text-sm text-gray-600 space-y-1">
                                    <p><strong>Code:</strong> {{ stock.article.code }}</p>
                                    <p><strong>Catégorie:</strong> {{ stock.article.categorie?.libelle || 'Non définie'
                                    }}</p>
                                    <p><strong>Stock actuel:</strong>
                                        <span class="text-red-600 font-semibold">{{ stock.stock_actuel }} {{
                                            stock.article.unite }}</span>
                                    </p>
                                    <p><strong>Seuil d'alerte:</strong> {{ stock.seuil_alerte || 'Non défini' }} {{
                                        stock.article.unite }}</p>
                                </div>
                                <div class="mt-3 flex space-x-2">
                                    <button @click="voirMouvements(stock)"
                                        class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-xs">
                                        📋 Mouvements
                                    </button>
                                    <button @click="modifierSeuils(stock)"
                                        class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded text-xs">
                                        ⚙️ Seuils
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Alertes -->
                    <div v-if="entrepot.alertes.length > 0">
                        <h4 class="text-md font-semibold text-yellow-700 mb-3 flex items-center">
                            ⚠️ Articles en Alerte ({{ entrepot.alertes.length }})
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div v-for="stock in entrepot.alertes" :key="stock.id"
                                class="border border-yellow-200 rounded-lg p-4 bg-yellow-50">
                                <div class="flex justify-between items-start mb-2">
                                    <h5 class="font-semibold text-yellow-800">{{ stock.article.nom }}</h5>
                                    <span class="text-xs bg-yellow-200 text-yellow-800 px-2 py-1 rounded">Alerte</span>
                                </div>
                                <div class="text-sm text-gray-600 space-y-1">
                                    <p><strong>Code:</strong> {{ stock.article.code }}</p>
                                    <p><strong>Catégorie:</strong> {{ stock.article.categorie?.libelle || 'Non définie'
                                    }}</p>
                                    <p><strong>Stock actuel:</strong>
                                        <span class="text-yellow-600 font-semibold">{{ stock.stock_actuel }} {{
                                            stock.article.unite }}</span>
                                    </p>
                                    <p><strong>Seuil d'alerte:</strong> {{ stock.seuil_alerte }} {{ stock.article.unite
                                    }}</p>
                                </div>
                                <div class="mt-3 flex space-x-2">
                                    <button @click="voirMouvements(stock)"
                                        class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-xs">
                                        📋 Mouvements
                                    </button>
                                    <button @click="modifierSeuils(stock)"
                                        class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded text-xs">
                                        ⚙️ Seuils
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Message si aucune alerte -->
                    <div v-if="entrepot.ruptures.length === 0 && entrepot.alertes.length === 0"
                        class="text-center py-8 text-gray-500">
                        <div class="text-4xl mb-4">✅</div>
                        <p>Aucune alerte pour cet entrepôt</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Message si aucune alerte globale -->
        <div v-if="alertesParEntrepot.length === 0" class="text-center py-12 text-gray-500">
            <div class="text-6xl mb-4">🎉</div>
            <h3 class="text-xl font-semibold mb-2">Aucune alerte de stock</h3>
            <p>Tous vos stocks sont dans des niveaux acceptables</p>
        </div>

        <!-- Modal pour modifier les seuils -->
        <div v-if="showModalSeuils" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-xl p-6 w-full max-w-md">
                <h3 class="text-lg font-semibold mb-4">Modifier les seuils - {{ stockSelectionne?.article?.nom }}</h3>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Stock Minimum</label>
                        <input v-model.number="formSeuils.stock_min" type="number" min="0" step="0.01"
                            class="w-full border rounded-lg px-3 py-2">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Stock Maximum</label>
                        <input v-model.number="formSeuils.stock_max" type="number" min="0" step="0.01"
                            class="w-full border rounded-lg px-3 py-2">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Seuil d'Alerte</label>
                        <input v-model.number="formSeuils.seuil_alerte" type="number" min="0" step="0.01"
                            class="w-full border rounded-lg px-3 py-2">
                    </div>
                </div>

                <div class="flex space-x-3 mt-6">
                    <button @click="sauvegarderSeuils"
                        class="flex-1 bg-blue-500 hover:bg-blue-600 text-white py-2 rounded-lg">
                        Sauvegarder
                    </button>
                    <button @click="showModalSeuils = false"
                        class="flex-1 bg-gray-300 hover:bg-gray-400 text-gray-700 py-2 rounded-lg">
                        Annuler
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import axiosInstance from '@/lib/axios'

const alertes = ref([])
const entrepots = ref([])
const categories = ref([])
const stats = ref({
    ruptures: 0,
    alertes: 0,
    entrepots: 0,
    valeurImpactee: 0
})

const filtres = ref({
    entrepot_id: '',
    type_alerte: '',
    categorie_id: ''
})

const showModalSeuils = ref(false)
const stockSelectionne = ref(null)
const formSeuils = ref({
    stock_min: 0,
    stock_max: 0,
    seuil_alerte: 0
})

let intervalId = null

// Computed properties
const alertesFiltres = computed(() => {
    return alertes.value.filter(alerte => {
        if (filtres.value.entrepot_id && alerte.entrepot_id != filtres.value.entrepot_id) return false
        if (filtres.value.categorie_id && alerte.article.categorie_id != filtres.value.categorie_id) return false
        if (filtres.value.type_alerte) {
            const type = alerte.stock_actuel <= 0 ? 'rupture' : 'alerte'
            if (type !== filtres.value.type_alerte) return false
        }
        return true
    })
})

const alertesParEntrepot = computed(() => {
    const groupes = {}

    alertesFiltres.value.forEach(alerte => {
        if (!groupes[alerte.entrepot_id]) {
            groupes[alerte.entrepot_id] = {
                id: alerte.entrepot_id,
                libelle: alerte.entrepot.libelle,
                ruptures: [],
                alertes: []
            }
        }

        if (alerte.stock_actuel <= 0) {
            groupes[alerte.entrepot_id].ruptures.push(alerte)
        } else {
            groupes[alerte.entrepot_id].alertes.push(alerte)
        }
    })

    return Object.values(groupes)
})

// Methods
async function chargerAlertes() {
    try {
        const response = await axiosInstance.get('/api/stocks-par-entrepot/alertes')
        alertes.value = response.data
        calculerStats()
    } catch (error) {
        console.error('Erreur lors du chargement des alertes:', error)
    }
}

async function chargerDonnees() {
    try {
        const [entrepotsResponse, categoriesResponse] = await Promise.all([
            axiosInstance.get('/api/agences'),
            axiosInstance.get('/api/categories')
        ])

        entrepots.value = entrepotsResponse.data
        categories.value = categoriesResponse.data
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error)
    }
}

function calculerStats() {
    const ruptures = alertes.value.filter(a => a.stock_actuel <= 0)
    const alertes = alertes.value.filter(a => a.stock_actuel > 0)
    const entrepotsUniques = new Set(alertes.value.map(a => a.entrepot_id))

    stats.value = {
        ruptures: ruptures.length,
        alertes: alertes.length,
        entrepots: entrepotsUniques.size,
        valeurImpactee: alertes.value.reduce((total, alerte) => {
            const prix = alerte.article.prix_achat || alerte.article.prix_vente_ht || 0
            return total + (alerte.stock_actuel * prix)
        }, 0)
    }
}

function actualiserAlertes() {
    chargerAlertes()
}

async function envoyerAlertesEmail() {
    try {
        await axiosInstance.post('/api/stocks-par-entrepot/envoyer-alertes')
        alert('Alertes envoyées par email avec succès')
    } catch (error) {
        console.error('Erreur lors de l\'envoi des alertes:', error)
        alert('Erreur lors de l\'envoi des alertes')
    }
}

function modifierSeuils(stock) {
    stockSelectionne.value = stock
    formSeuils.value = {
        stock_min: stock.stock_min || 0,
        stock_max: stock.stock_max || 0,
        seuil_alerte: stock.seuil_alerte || 0
    }
    showModalSeuils.value = true
}

async function sauvegarderSeuils() {
    try {
        await axiosInstance.put(`/api/stocks-par-entrepot/${stockSelectionne.value.id}`, formSeuils.value)

        // Mettre à jour l'alerte locale
        const index = alertes.value.findIndex(a => a.id === stockSelectionne.value.id)
        if (index !== -1) {
            alertes.value[index] = { ...alertes.value[index], ...formSeuils.value }
        }

        showModalSeuils.value = false
        actualiserAlertes()
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error)
        alert('Erreur lors de la sauvegarde des seuils')
    }
}

function voirMouvements(stock) {
    // Rediriger vers la page des mouvements ou ouvrir un modal
    console.log('Voir mouvements pour:', stock)
}

function formatMontant(montant) {
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XAF' }).format(montant || 0)
}

// Lifecycle
onMounted(() => {
    chargerDonnees()
    chargerAlertes()

    // Actualiser toutes les 5 minutes
    intervalId = setInterval(chargerAlertes, 5 * 60 * 1000)
})

onUnmounted(() => {
    if (intervalId) {
        clearInterval(intervalId)
    }
})
</script>
