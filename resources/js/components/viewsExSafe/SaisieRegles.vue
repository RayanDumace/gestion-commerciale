<template>
    <div class="max-w-7xl mx-auto p-6 bg-gray-50 min-h-screen">
        <!-- En-tête -->
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-blue-700">⚖️ Règles de Créance</h1>
            <div class="flex gap-2">
                <button @click="exporterRegles"
                    class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
                    📊 Exporter
                </button>
                <button @click="showAdd = true" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                    + Nouvelle règle
                </button>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-2xl font-bold text-blue-600">{{ totalRegles }}</div>
                <div class="text-sm text-gray-600">Total règles</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-2xl font-bold text-green-600">{{ reglesActives }}</div>
                <div class="text-sm text-gray-600">Règles actives</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-2xl font-bold text-orange-600">{{ creancesAffectees }}</div>
                <div class="text-sm text-gray-600">Créances affectées</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-2xl font-bold text-red-600">{{ montantProvisionne }}</div>
                <div class="text-sm text-gray-600">Montant provisionné</div>
            </div>
        </div>

        <!-- Onglets -->
        <div class="bg-white rounded-lg shadow mb-6">
            <div class="border-b border-gray-200">
                <nav class="flex space-x-8 px-6">
                    <button v-for="tab in tabs" :key="tab.id" @click="activeTab = tab.id"
                        :class="activeTab === tab.id ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500'"
                        class="py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                        {{ tab.label }}
                    </button>
                </nav>
            </div>

            <!-- Contenu des onglets -->
            <div class="p-6">
                <!-- Règles de paiement -->
                <div v-if="activeTab === 'paiement'">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold">💳 Règles de Paiement</h3>
                        <button @click="ajouterReglePaiement"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm">
                            + Ajouter
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-blue-50 text-blue-800 uppercase tracking-wider">
                                <tr>
                                    <th class="p-3 text-left">Catégorie Client</th>
                                    <th class="p-3 text-left">Délai (jours)</th>
                                    <th class="p-3 text-right">Escompte (%)</th>
                                    <th class="p-3 text-right">Pénalité (%)</th>
                                    <th class="p-3 text-center">Statut</th>
                                    <th class="p-3 text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="regle in reglesPaiement" :key="regle.id"
                                    class="border-b hover:bg-blue-50 transition">
                                    <td class="p-3 font-medium">{{ regle.categorie_client }}</td>
                                    <td class="p-3">{{ regle.delai_jours }}</td>
                                    <td class="p-3 text-right">{{ regle.escompte }}%</td>
                                    <td class="p-3 text-right">{{ regle.penalite }}%</td>
                                    <td class="p-3 text-center">
                                        <span
                                            :class="regle.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                            class="px-2 py-1 rounded-full text-xs font-medium">
                                            {{ regle.actif ? 'Actif' : 'Inactif' }}
                                        </span>
                                    </td>
                                    <td class="p-3 text-center space-x-2">
                                        <button @click="editerRegle(regle)"
                                            class="text-blue-600 hover:text-blue-800">✏️</button>
                                        <button @click="supprimerRegle(regle.id)"
                                            class="text-red-600 hover:text-red-800">🗑️</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Règles de relance -->
                <div v-if="activeTab === 'relance'">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold">📧 Règles de Relance</h3>
                        <button @click="ajouterRegleRelance"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm">
                            + Ajouter
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-blue-50 text-blue-800 uppercase tracking-wider">
                                <tr>
                                    <th class="p-3 text-left">Jours de retard</th>
                                    <th class="p-3 text-left">Message</th>
                                    <th class="p-3 text-left">Action</th>
                                    <th class="p-3 text-left">Fréquence</th>
                                    <th class="p-3 text-center">Statut</th>
                                    <th class="p-3 text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="regle in reglesRelance" :key="regle.id"
                                    class="border-b hover:bg-blue-50 transition">
                                    <td class="p-3 font-medium">{{ regle.jours_retard }}</td>
                                    <td class="p-3">{{ regle.message }}</td>
                                    <td class="p-3">{{ regle.action }}</td>
                                    <td class="p-3">{{ regle.frequence }}</td>
                                    <td class="p-3 text-center">
                                        <span
                                            :class="regle.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                            class="px-2 py-1 rounded-full text-xs font-medium">
                                            {{ regle.actif ? 'Actif' : 'Inactif' }}
                                        </span>
                                    </td>
                                    <td class="p-3 text-center space-x-2">
                                        <button @click="editerRegle(regle)"
                                            class="text-blue-600 hover:text-blue-800">✏️</button>
                                        <button @click="supprimerRegle(regle.id)"
                                            class="text-red-600 hover:text-red-800">🗑️</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Règles de provisionnement -->
                <div v-if="activeTab === 'provision'">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold">💰 Règles de Provisionnement</h3>
                        <button @click="ajouterRegleProvision"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm">
                            + Ajouter
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-blue-50 text-blue-800 uppercase tracking-wider">
                                <tr>
                                    <th class="p-3 text-left">Ancienneté (jours)</th>
                                    <th class="p-3 text-right">Pourcentage (%)</th>
                                    <th class="p-3 text-left">Catégorie de risque</th>
                                    <th class="p-3 text-center">Statut</th>
                                    <th class="p-3 text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="regle in reglesProvision" :key="regle.id"
                                    class="border-b hover:bg-blue-50 transition">
                                    <td class="p-3 font-medium">{{ regle.anciennete_jours }}</td>
                                    <td class="p-3 text-right">{{ regle.pourcentage }}%</td>
                                    <td class="p-3">{{ regle.categorie_risque }}</td>
                                    <td class="p-3 text-center">
                                        <span
                                            :class="regle.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                            class="px-2 py-1 rounded-full text-xs font-medium">
                                            {{ regle.actif ? 'Actif' : 'Inactif' }}
                                        </span>
                                    </td>
                                    <td class="p-3 text-center space-x-2">
                                        <button @click="editerRegle(regle)"
                                            class="text-blue-600 hover:text-blue-800">✏️</button>
                                        <button @click="supprimerRegle(regle.id)"
                                            class="text-red-600 hover:text-red-800">🗑️</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Règles de cession -->
                <div v-if="activeTab === 'cession'">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold">🏦 Règles de Cession</h3>
                        <button @click="ajouterRegleCession"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm">
                            + Ajouter
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-blue-50 text-blue-800 uppercase tracking-wider">
                                <tr>
                                    <th class="p-3 text-left">Partenaire</th>
                                    <th class="p-3 text-right">Taux de cession (%)</th>
                                    <th class="p-3 text-left">Conditions</th>
                                    <th class="p-3 text-center">Statut</th>
                                    <th class="p-3 text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="regle in reglesCession" :key="regle.id"
                                    class="border-b hover:bg-blue-50 transition">
                                    <td class="p-3 font-medium">{{ regle.partenaire }}</td>
                                    <td class="p-3 text-right">{{ regle.taux_cession }}%</td>
                                    <td class="p-3">{{ regle.conditions }}</td>
                                    <td class="p-3 text-center">
                                        <span
                                            :class="regle.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                            class="px-2 py-1 rounded-full text-xs font-medium">
                                            {{ regle.actif ? 'Actif' : 'Inactif' }}
                                        </span>
                                    </td>
                                    <td class="p-3 text-center space-x-2">
                                        <button @click="editerRegle(regle)"
                                            class="text-blue-600 hover:text-blue-800">✏️</button>
                                        <button @click="supprimerRegle(regle.id)"
                                            class="text-red-600 hover:text-red-800">🗑️</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Formulaire -->
        <div v-if="showAdd || editedRegle"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto p-6">
                <h2 class="text-2xl font-bold text-blue-800 mb-6">
                    {{ editedRegle ? '✏️ Modifier' : '➕ Ajouter' }} une règle
                </h2>

                <form @submit.prevent="sauvegarderRegle" class="space-y-4">
                    <!-- Type de règle -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Type de règle</label>
                        <select v-model="form.type" class="w-full border border-gray-300 rounded-md p-2" required>
                            <option value="">Sélectionner un type</option>
                            <option value="paiement">Règle de paiement</option>
                            <option value="relance">Règle de relance</option>
                            <option value="provision">Règle de provisionnement</option>
                            <option value="cession">Règle de cession</option>
                        </select>
                    </div>

                    <!-- Champs spécifiques selon le type -->
                    <div v-if="form.type === 'paiement'" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Catégorie client</label>
                            <input v-model="form.categorie_client" class="w-full border border-gray-300 rounded-md p-2"
                                required />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Délai (jours)</label>
                            <input v-model="form.delai_jours" type="number" min="0"
                                class="w-full border border-gray-300 rounded-md p-2" required />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Escompte (%)</label>
                            <input v-model="form.escompte" type="number" min="0" max="100" step="0.1"
                                class="w-full border border-gray-300 rounded-md p-2" required />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Pénalité (%)</label>
                            <input v-model="form.penalite" type="number" min="0" max="100" step="0.1"
                                class="w-full border border-gray-300 rounded-md p-2" required />
                        </div>
                    </div>

                    <div v-if="form.type === 'relance'" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Jours de retard</label>
                            <input v-model="form.jours_retard" type="number" min="0"
                                class="w-full border border-gray-300 rounded-md p-2" required />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Action</label>
                            <select v-model="form.action" class="w-full border border-gray-300 rounded-md p-2" required>
                                <option value="">Sélectionner une action</option>
                                <option value="Email">Email</option>
                                <option value="SMS">SMS</option>
                                <option value="Courrier">Courrier</option>
                                <option value="Appel">Appel</option>
                                <option value="Blocage commande">Blocage commande</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Fréquence</label>
                            <select v-model="form.frequence" class="w-full border border-gray-300 rounded-md p-2"
                                required>
                                <option value="">Sélectionner une fréquence</option>
                                <option value="Quotidien">Quotidien</option>
                                <option value="Hebdomadaire">Hebdomadaire</option>
                                <option value="Bi-hebdomadaire">Bi-hebdomadaire</option>
                                <option value="Mensuel">Mensuel</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Message</label>
                            <textarea v-model="form.message" rows="3"
                                class="w-full border border-gray-300 rounded-md p-2" required></textarea>
                        </div>
                    </div>

                    <div v-if="form.type === 'provision'" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Ancienneté (jours)</label>
                            <input v-model="form.anciennete_jours" type="number" min="0"
                                class="w-full border border-gray-300 rounded-md p-2" required />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Pourcentage (%)</label>
                            <input v-model="form.pourcentage" type="number" min="0" max="100" step="0.1"
                                class="w-full border border-gray-300 rounded-md p-2" required />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Catégorie de risque</label>
                            <select v-model="form.categorie_risque" class="w-full border border-gray-300 rounded-md p-2"
                                required>
                                <option value="">Sélectionner une catégorie</option>
                                <option value="Faible">Faible</option>
                                <option value="Moyen">Moyen</option>
                                <option value="Élevé">Élevé</option>
                                <option value="Très élevé">Très élevé</option>
                            </select>
                        </div>
                    </div>

                    <div v-if="form.type === 'cession'" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Partenaire</label>
                            <input v-model="form.partenaire" class="w-full border border-gray-300 rounded-md p-2"
                                required />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Taux de cession (%)</label>
                            <input v-model="form.taux_cession" type="number" min="0" max="100" step="0.1"
                                class="w-full border border-gray-300 rounded-md p-2" required />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Conditions</label>
                            <textarea v-model="form.conditions" rows="3"
                                class="w-full border border-gray-300 rounded-md p-2" required></textarea>
                        </div>
                    </div>

                    <!-- Statut -->
                    <div>
                        <label class="flex items-center">
                            <input v-model="form.actif" type="checkbox"
                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500" />
                            <span class="ml-2 text-sm text-gray-700">Règle active</span>
                        </label>
                    </div>

                    <!-- Boutons -->
                    <div class="flex justify-end gap-3 pt-4">
                        <button type="button" @click="fermerForm"
                            class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded-md transition">
                            Annuler
                        </button>
                        <button type="submit"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition">
                            Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import axiosInstance from '@/lib/axios'

// Variables réactives
const activeTab = ref('paiement')
const showAdd = ref(false)
const editedRegle = ref(null)

// Données
const reglesPaiement = ref([])
const reglesRelance = ref([])
const reglesProvision = ref([])
const reglesCession = ref([])

// Formulaire
const form = ref({
    type: '',
    categorie_client: '',
    delai_jours: 0,
    escompte: 0,
    penalite: 0,
    jours_retard: 0,
    message: '',
    action: '',
    frequence: '',
    anciennete_jours: 0,
    pourcentage: 0,
    categorie_risque: '',
    partenaire: '',
    taux_cession: 0,
    conditions: '',
    actif: true
})

// Onglets
const tabs = [
    { id: 'paiement', label: '💳 Paiement' },
    { id: 'relance', label: '📧 Relance' },
    { id: 'provision', label: '💰 Provisionnement' },
    { id: 'cession', label: '🏦 Cession' }
]

// Computed properties pour les statistiques
const totalRegles = computed(() => {
    return reglesPaiement.value.length + reglesRelance.value.length +
        reglesProvision.value.length + reglesCession.value.length
})

const reglesActives = computed(() => {
    return [...reglesPaiement.value, ...reglesRelance.value,
    ...reglesProvision.value, ...reglesCession.value]
        .filter(regle => regle.actif).length
})

const creancesAffectees = computed(() => {
    // Simulation - à connecter avec les vraies données
    return Math.floor(Math.random() * 100) + 50
})

const montantProvisionne = computed(() => {
    // Simulation - à connecter avec les vraies données
    return (Math.random() * 1000000).toFixed(0) + ' FCFA'
})

// Fonctions
onMounted(() => {
    chargerRegles()
})

function chargerRegles() {
    // Simulation des données - à remplacer par de vrais appels API
    reglesPaiement.value = [
        { id: 1, categorie_client: 'Premium', delai_jours: 30, escompte: 2, penalite: 1, actif: true },
        { id: 2, categorie_client: 'Standard', delai_jours: 60, escompte: 1, penalite: 2, actif: true },
        { id: 3, categorie_client: 'Risque', delai_jours: 30, escompte: 0, penalite: 3, actif: false }
    ]

    reglesRelance.value = [
        { id: 1, jours_retard: 30, message: 'Relance amicale', action: 'Email', frequence: 'Hebdomadaire', actif: true },
        { id: 2, jours_retard: 60, message: 'Relance ferme', action: 'Email + SMS', frequence: 'Bi-hebdomadaire', actif: true },
        { id: 3, jours_retard: 90, message: 'Mise en demeure', action: 'Courrier', frequence: 'Mensuel', actif: true }
    ]

    reglesProvision.value = [
        { id: 1, anciennete_jours: 30, pourcentage: 10, categorie_risque: 'Faible', actif: true },
        { id: 2, anciennete_jours: 60, pourcentage: 50, categorie_risque: 'Moyen', actif: true },
        { id: 3, anciennete_jours: 90, pourcentage: 100, categorie_risque: 'Élevé', actif: true }
    ]

    reglesCession.value = [
        { id: 1, partenaire: 'Banque ABC', taux_cession: 80, conditions: 'Créances > 30 jours', actif: true },
        { id: 2, partenaire: 'Organisme XYZ', taux_cession: 70, conditions: 'Créances > 60 jours', actif: false }
    ]
}

function ajouterReglePaiement() {
    form.value = {
        type: 'paiement',
        categorie_client: '',
        delai_jours: 30,
        escompte: 0,
        penalite: 0,
        actif: true
    }
    showAdd.value = true
}

function ajouterRegleRelance() {
    form.value = {
        type: 'relance',
        jours_retard: 30,
        message: '',
        action: '',
        frequence: '',
        actif: true
    }
    showAdd.value = true
}

function ajouterRegleProvision() {
    form.value = {
        type: 'provision',
        anciennete_jours: 30,
        pourcentage: 10,
        categorie_risque: '',
        actif: true
    }
    showAdd.value = true
}

function ajouterRegleCession() {
    form.value = {
        type: 'cession',
        partenaire: '',
        taux_cession: 0,
        conditions: '',
        actif: true
    }
    showAdd.value = true
}

function editerRegle(regle) {
    editedRegle.value = regle
    form.value = { ...regle }
    showAdd.value = true
}

function supprimerRegle(id) {
    if (confirm('Êtes-vous sûr de vouloir supprimer cette règle ?')) {
        // Simulation de suppression
        console.log('Suppression de la règle:', id)
        chargerRegles() // Recharger les données
    }
}

function sauvegarderRegle() {
    // Simulation de sauvegarde
    console.log('Sauvegarde de la règle:', form.value)

    // Ici, on ajouterait l'appel API
    // const request = editedRegle.value
    //   ? axiosInstance.put(`/regles-creance/${editedRegle.value.id}`, form.value)
    //   : axiosInstance.post('/regles-creance', form.value)

    fermerForm()
    chargerRegles() // Recharger les données
}

function fermerForm() {
    editedRegle.value = null
    showAdd.value = false
    form.value = {
        type: '',
        categorie_client: '',
        delai_jours: 0,
        escompte: 0,
        penalite: 0,
        jours_retard: 0,
        message: '',
        action: '',
        frequence: '',
        anciennete_jours: 0,
        pourcentage: 0,
        categorie_risque: '',
        partenaire: '',
        taux_cession: 0,
        conditions: '',
        actif: true
    }
}

function exporterRegles() {
    // Simulation d'export
    console.log('Export des règles de créance')
    alert('Export en cours...')
}
</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
}
</style>
