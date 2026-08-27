<template>
    <div class="max-w-7xl mx-auto p-6 bg-gray-50 min-h-screen">
        <h1 class="text-3xl font-bold text-blue-700 mb-6">🚨 Alertes Critiques</h1>

        <!-- Statistiques des alertes -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-4 border-l-4 border-red-500">
                <div class="flex items-center">
                    <div class="p-2 bg-red-100 rounded-lg">
                        <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z">
                            </path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Critiques</p>
                        <p class="text-2xl font-bold text-gray-900">{{ stats.critiques }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-4 border-l-4 border-orange-500">
                <div class="flex items-center">
                    <div class="p-2 bg-orange-100 rounded-lg">
                        <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z">
                            </path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Importantes</p>
                        <p class="text-2xl font-bold text-gray-900">{{ stats.importantes }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-4 border-l-4 border-yellow-500">
                <div class="flex items-center">
                    <div class="p-2 bg-yellow-100 rounded-lg">
                        <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z">
                            </path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Avertissements</p>
                        <p class="text-2xl font-bold text-gray-900">{{ stats.avertissements }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-4 border-l-4 border-green-500">
                <div class="flex items-center">
                    <div class="p-2 bg-green-100 rounded-lg">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Résolues</p>
                        <p class="text-2xl font-bold text-gray-900">{{ stats.resolues }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="flex flex-wrap gap-4 items-center">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Priorité</label>
                    <select v-model="filtrePriorite" @change="filtrerAlertes"
                        class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Toutes</option>
                        <option value="critique">Critique</option>
                        <option value="importante">Importante</option>
                        <option value="avertissement">Avertissement</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Catégorie</label>
                    <select v-model="filtreCategorie" @change="filtrerAlertes"
                        class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Toutes</option>
                        <option value="stock">Stock</option>
                        <option value="financier">Financier</option>
                        <option value="commercial">Commercial</option>
                        <option value="systeme">Système</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Statut</label>
                    <select v-model="filtreStatut" @change="filtrerAlertes"
                        class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Tous</option>
                        <option value="active">Active</option>
                        <option value="en_cours">En cours</option>
                        <option value="resolue">Résolue</option>
                    </select>
                </div>

                <button @click="reinitialiserFiltres"
                    class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700 transition-colors">
                    Réinitialiser
                </button>
            </div>
        </div>

        <!-- Liste des alertes -->
        <div class="bg-white rounded-lg shadow">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-800">📋 Alertes Actives</h2>
            </div>

            <div class="overflow-hidden">
                <div v-for="alerte in alertesFiltrees" :key="alerte.id"
                    class="border-b border-gray-200 last:border-b-0">
                    <div class="p-6 hover:bg-gray-50 transition-colors">
                        <div class="flex items-start justify-between">
                            <div class="flex items-start space-x-4">
                                <div class="flex-shrink-0">
                                    <div :class="getPrioriteClass(alerte.priorite)" class="w-3 h-3 rounded-full"></div>
                                </div>

                                <div class="flex-1">
                                    <div class="flex items-center space-x-2 mb-2">
                                        <h3 class="text-lg font-medium text-gray-900">{{ alerte.titre }}</h3>
                                        <span :class="getCategorieClass(alerte.categorie)"
                                            class="px-2 py-1 text-xs font-medium rounded-full">
                                            {{ getCategorieLabel(alerte.categorie) }}
                                        </span>
                                        <span :class="getStatutClass(alerte.statut)"
                                            class="px-2 py-1 text-xs font-medium rounded-full">
                                            {{ getStatutLabel(alerte.statut) }}
                                        </span>
                                    </div>

                                    <p class="text-gray-600 mb-3">{{ alerte.description }}</p>

                                    <div class="flex items-center space-x-6 text-sm text-gray-500">
                                        <div class="flex items-center">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            </svg>
                                            {{ alerte.date_creation }}
                                        </div>

                                        <div class="flex items-center">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z">
                                                </path>
                                            </svg>
                                            {{ alerte.responsable }}
                                        </div>

                                        <div v-if="alerte.date_echeance" class="flex items-center">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                                                </path>
                                            </svg>
                                            Échéance: {{ alerte.date_echeance }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center space-x-2">
                                <button @click="voirDetails(alerte)"
                                    class="px-3 py-1 text-blue-600 hover:text-blue-800 text-sm font-medium">
                                    👁️ Voir
                                </button>

                                <button v-if="alerte.statut === 'active'" @click="marquerEnCours(alerte)"
                                    class="px-3 py-1 text-orange-600 hover:text-orange-800 text-sm font-medium">
                                    🔄 En cours
                                </button>

                                <button v-if="alerte.statut === 'en_cours'" @click="resoudreAlerte(alerte)"
                                    class="px-3 py-1 text-green-600 hover:text-green-800 text-sm font-medium">
                                    ✅ Résoudre
                                </button>

                                <button @click="supprimerAlerte(alerte)"
                                    class="px-3 py-1 text-red-600 hover:text-red-800 text-sm font-medium">
                                    🗑️ Supprimer
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Détails -->
        <div v-if="modalDetails" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">📋 Détails de l'Alerte</h3>
                        <button @click="modalDetails = false" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <div v-if="alerteSelectionnee" class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Titre</label>
                                <p class="mt-1 text-sm text-gray-900">{{ alerteSelectionnee.titre }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Priorité</label>
                                <span :class="getPrioriteClass(alerteSelectionnee.priorite)"
                                    class="px-2 py-1 text-xs font-medium rounded-full">
                                    {{ getPrioriteLabel(alerteSelectionnee.priorite) }}
                                </span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Description</label>
                            <p class="mt-1 text-sm text-gray-900">{{ alerteSelectionnee.description }}</p>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Catégorie</label>
                                <span :class="getCategorieClass(alerteSelectionnee.categorie)"
                                    class="px-2 py-1 text-xs font-medium rounded-full">
                                    {{ getCategorieLabel(alerteSelectionnee.categorie) }}
                                </span>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Statut</label>
                                <span :class="getStatutClass(alerteSelectionnee.statut)"
                                    class="px-2 py-1 text-xs font-medium rounded-full">
                                    {{ getStatutLabel(alerteSelectionnee.statut) }}
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Responsable</label>
                                <p class="mt-1 text-sm text-gray-900">{{ alerteSelectionnee.responsable }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Date de création</label>
                                <p class="mt-1 text-sm text-gray-900">{{ alerteSelectionnee.date_creation }}</p>
                            </div>
                        </div>

                        <div v-if="alerteSelectionnee.date_echeance">
                            <label class="block text-sm font-medium text-gray-700">Date d'échéance</label>
                            <p class="mt-1 text-sm text-gray-900">{{ alerteSelectionnee.date_echeance }}</p>
                        </div>

                        <div v-if="alerteSelectionnee.actions_requises">
                            <label class="block text-sm font-medium text-gray-700">Actions requises</label>
                            <p class="mt-1 text-sm text-gray-900">{{ alerteSelectionnee.actions_requises }}</p>
                        </div>
                    </div>

                    <div class="flex justify-end mt-6 space-x-3">
                        <button @click="modalDetails = false"
                            class="px-4 py-2 text-gray-600 bg-gray-100 rounded-md hover:bg-gray-200 transition-colors">
                            Fermer
                        </button>
                        <button v-if="alerteSelectionnee && alerteSelectionnee.statut === 'active'"
                            @click="marquerEnCours(alerteSelectionnee)"
                            class="px-4 py-2 bg-orange-600 text-white rounded-md hover:bg-orange-700 transition-colors">
                            🔄 Marquer en cours
                        </button>
                        <button v-if="alerteSelectionnee && alerteSelectionnee.statut === 'en_cours'"
                            @click="resoudreAlerte(alerteSelectionnee)"
                            class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors">
                            ✅ Résoudre
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue'
import axiosInstance from '@/lib/axios'

// États réactifs
const stats = reactive({
    critiques: 0,
    importantes: 0,
    avertissements: 0,
    resolues: 0
})

const alertes = ref([])
const alertesFiltrees = ref([])
const modalDetails = ref(false)
const alerteSelectionnee = ref(null)

const filtrePriorite = ref('')
const filtreCategorie = ref('')
const filtreStatut = ref('')

// Computed
const alertesFiltreesComputed = computed(() => {
    return alertes.value.filter(alerte => {
        const matchPriorite = !filtrePriorite.value || alerte.priorite === filtrePriorite.value
        const matchCategorie = !filtreCategorie.value || alerte.categorie === filtreCategorie.value
        const matchStatut = !filtreStatut.value || alerte.statut === filtreStatut.value

        return matchPriorite && matchCategorie && matchStatut
    })
})

// Méthodes
const chargerAlertes = async () => {
    try {
        const response = await axiosInstance.get('/api/dashboard/alertes-critiques');
        const data = response.data;
        
        alertes.value = data.alertes || [];
        
        // Mettre à jour les stats
        if (data.stats) {
            stats.critiques = data.stats.critiques;
            stats.importantes = data.stats.importantes;
            stats.avertissements = data.stats.avertissements;
            stats.resolues = data.stats.resolues;
        }
        
        filtrerAlertes();
    } catch (error) {
        console.error('Erreur lors du chargement des alertes:', error)
    }
}

const calculerStats = () => {
    stats.critiques = alertes.value.filter(a => a.priorite === 'critique').length
    stats.importantes = alertes.value.filter(a => a.priorite === 'importante').length
    stats.avertissements = alertes.value.filter(a => a.priorite === 'avertissement').length
    stats.resolues = alertes.value.filter(a => a.statut === 'resolue').length
}

const filtrerAlertes = () => {
    alertesFiltrees.value = alertesFiltreesComputed.value
}

const reinitialiserFiltres = () => {
    filtrePriorite.value = ''
    filtreCategorie.value = ''
    filtreStatut.value = ''
    filtrerAlertes()
}

const voirDetails = (alerte: any) => {
    alerteSelectionnee.value = alerte
    modalDetails.value = true
}

const marquerEnCours = async (alerte: any) => {
    try {
        // Appel API pour marquer en cours
        alerte.statut = 'en_cours'
        calculerStats()
        filtrerAlertes()
        modalDetails.value = false
    } catch (error) {
        console.error('Erreur lors du changement de statut:', error)
    }
}

const resoudreAlerte = async (alerte: any) => {
    try {
        // Appel API pour résoudre
        alerte.statut = 'resolue'
        calculerStats()
        filtrerAlertes()
        modalDetails.value = false
    } catch (error) {
        console.error('Erreur lors de la résolution:', error)
    }
}

const supprimerAlerte = async (alerte: any) => {
    try {
        // Appel API pour supprimer
        const index = alertes.value.findIndex(a => a.id === alerte.id)
        if (index > -1) {
            alertes.value.splice(index, 1)
            calculerStats()
            filtrerAlertes()
        }
    } catch (error) {
        console.error('Erreur lors de la suppression:', error)
    }
}

const getPrioriteClass = (priorite: string) => {
    const classes = {
        'critique': 'bg-red-500',
        'importante': 'bg-orange-500',
        'avertissement': 'bg-yellow-500'
    }
    return classes[priorite] || 'bg-gray-500'
}

const getPrioriteLabel = (priorite: string) => {
    const labels = {
        'critique': 'Critique',
        'importante': 'Importante',
        'avertissement': 'Avertissement'
    }
    return labels[priorite] || priorite
}

const getCategorieClass = (categorie: string) => {
    const classes = {
        'stock': 'bg-blue-100 text-blue-800',
        'financier': 'bg-green-100 text-green-800',
        'commercial': 'bg-purple-100 text-purple-800',
        'systeme': 'bg-red-100 text-red-800'
    }
    return classes[categorie] || 'bg-gray-100 text-gray-800'
}

const getCategorieLabel = (categorie: string) => {
    const labels = {
        'stock': 'Stock',
        'financier': 'Financier',
        'commercial': 'Commercial',
        'systeme': 'Système'
    }
    return labels[categorie] || categorie
}

const getStatutClass = (statut: string) => {
    const classes = {
        'active': 'bg-red-100 text-red-800',
        'en_cours': 'bg-orange-100 text-orange-800',
        'resolue': 'bg-green-100 text-green-800'
    }
    return classes[statut] || 'bg-gray-100 text-gray-800'
}

const getStatutLabel = (statut: string) => {
    const labels = {
        'active': 'Active',
        'en_cours': 'En cours',
        'resolue': 'Résolue'
    }
    return labels[statut] || statut
}

// Initialisation
onMounted(() => {
    chargerAlertes()
})
</script>

<style module>
/* Styles personnalisés si nécessaire */
</style>