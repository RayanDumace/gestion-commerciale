<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold text-purple-700">Gestion des Séries/Lots</h2>
            <div class="flex items-center gap-2">
                <button @click="openAdd"
                    class="bg-purple-500 text-white px-4 py-2 rounded-lg shadow-lg hover:bg-purple-600 transition-all">
                    ➕ Nouvelle série
                </button>
                <div class="relative group">
                    <button
                        class="bg-gray-200 text-purple-700 px-4 py-2 rounded-lg shadow flex items-center gap-1 hover:bg-gray-300 transition-all">
                        📊 Exporter ▼
                    </button>
                    <div
                        class="absolute right-0 mt-2 w-32 bg-white border rounded-lg shadow-lg opacity-0 group-hover:opacity-100 group-hover:pointer-events-auto transition-opacity z-10">
                        <button @click="exporter('pdf')"
                            class="block w-full text-left px-4 py-2 hover:bg-gray-100">PDF</button>
                        <button @click="exporter('csv')"
                            class="block w-full text-left px-4 py-2 hover:bg-gray-100">CSV</button>
                        <button @click="exporter('txt')"
                            class="block w-full text-left px-4 py-2 hover:bg-gray-100">TXT</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="bg-white p-4 rounded-lg shadow-lg border border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">🔍 Filtres de recherche</h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <input v-model="filtre.recherche" placeholder="Recherche numéro lot..."
                    class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all" />
                <select v-model="filtre.matiere_premiere"
                    class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all">
                    <option value="">Toutes les MP</option>
                    <option v-for="mp in matieresPremieres" :key="mp.id" :value="mp.id">{{ mp.nom }}</option>
                </select>
                <select v-model="filtre.fournisseur"
                    class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all">
                    <option value="">Tous fournisseurs</option>
                    <option v-for="f in fournisseurs" :key="f.id" :value="f.id">{{ f.nom }}</option>
                </select>
                <select v-model="filtre.statut"
                    class="border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all">
                    <option value="">Tous statuts</option>
                    <option value="actif">Actif</option>
                    <option value="epuise">Épuisé</option>
                    <option value="perime">Périmé</option>
                </select>
            </div>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-lg shadow-lg overflow-hidden border border-gray-200">
            <table class="w-full">
                <thead>
                    <tr class="bg-gradient-to-r from-purple-500 to-purple-600 text-white">
                        <th class="p-4 text-left font-semibold">📦 Numéro de lot</th>
                        <th class="p-4 text-left font-semibold">🏷️ Matière première</th>
                        <th class="p-4 text-left font-semibold">📊 Quantité</th>
                        <th class="p-4 text-left font-semibold">📅 Date réception</th>
                        <th class="p-4 text-left font-semibold">🏭 Fournisseur</th>
                        <th class="p-4 text-left font-semibold">💰 Prix unitaire</th>
                        <th class="p-4 text-left font-semibold">📈 Statut</th>
                        <th class="p-4 text-left font-semibold">⚙️ Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="serie in seriesFiltrees" :key="serie.id"
                        class="border-b border-gray-200 hover:bg-gradient-to-r hover:from-purple-50 hover:to-indigo-50 transition-all duration-200 cursor-pointer"
                        @dblclick="voirDetails(serie)">
                        <td class="p-4">
                            <span class="font-mono text-sm bg-purple-100 text-purple-800 px-2 py-1 rounded">{{
                                serie.numero_lot }}</span>
                        </td>
                        <td class="p-4 font-medium">{{ serie.matiere_premiere?.nom }}</td>
                        <td class="p-4">
                            <span class="font-semibold">{{ serie.quantite }}</span>
                            <span class="text-sm text-gray-500 ml-1">{{ serie.matiere_premiere?.unite }}</span>
                        </td>
                        <td class="p-4 text-sm text-gray-600">{{ formatDate(serie.date_reception) }}</td>
                        <td class="p-4">
                            <span class="text-sm text-gray-700">{{ serie.fournisseur?.nom }}</span>
                        </td>
                        <td class="p-4 font-mono text-green-600">{{ formatPrix(serie.prix_unitaire) }} FCFA</td>
                        <td class="p-4">
                            <span :class="getStatutClass(serie.statut)"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                                {{ getStatutLabel(serie.statut) }}
                            </span>
                        </td>
                        <td class="p-4">
                            <div class="flex space-x-2">
                                <button @click="editSerie(serie)"
                                    class="inline-flex items-center px-3 py-1 border border-blue-300 text-blue-700 rounded-md hover:bg-blue-50 transition-colors text-sm">
                                    ✏️ Modifier
                                </button>
                                <button @click="voirDetails(serie)"
                                    class="inline-flex items-center px-3 py-1 border border-green-300 text-green-700 rounded-md hover:bg-green-50 transition-colors text-sm">
                                    👁️ Détails
                                </button>
                                <button @click="confirmDelete(serie.id)"
                                    class="inline-flex items-center px-3 py-1 border border-red-300 text-red-700 rounded-md hover:bg-red-50 transition-colors text-sm">
                                    🗑️ Supprimer
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal Ajout/Modification -->
        <div v-if="showForm" class="fixed inset-0 flex justify-center items-center bg-black/50 z-50 backdrop-blur-sm">
            <div class="bg-white rounded-xl shadow-2xl w-[800px] max-h-[90vh] overflow-y-auto border border-gray-200">
                <!-- Header du formulaire -->
                <div class="bg-gradient-to-r from-purple-500 to-purple-600 text-white p-6 rounded-t-xl">
                    <h3 class="text-2xl font-bold">{{ editedSerie ? '✏️ Modifier' : '➕ Ajouter' }} une série</h3>
                    <p class="text-purple-100 mt-1">Remplissez les informations de la série/lot</p>
                </div>

                <form @submit.prevent="saveSerie" class="p-6 space-y-6">
                    <!-- Informations de base -->
                    <div class="bg-purple-50 p-4 rounded-lg border-l-4 border-purple-400">
                        <h4 class="text-lg font-semibold text-purple-800 mb-4">📋 Informations de base</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Numéro de lot *</label>
                                <input v-model="form.numero_lot" placeholder="Ex: LOT2024001"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all"
                                    required />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Matière première *</label>
                                <select v-model="form.matiere_premiere_id"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all"
                                    required>
                                    <option value="" disabled>-- Sélectionner une MP --</option>
                                    <option v-for="mp in matieresPremieres" :key="mp.id" :value="mp.id">{{ mp.nom }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Quantité et prix -->
                    <div class="bg-green-50 p-4 rounded-lg border-l-4 border-green-400">
                        <h4 class="text-lg font-semibold text-green-800 mb-4">📦 Quantité et prix</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Quantité *</label>
                                <input v-model.number="form.quantite" type="number" step="0.01" placeholder="0.00"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                    required />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Prix unitaire (FCFA)
                                    *</label>
                                <input v-model.number="form.prix_unitaire" type="number" step="0.01" placeholder="0.00"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                    required />
                            </div>
                        </div>
                    </div>

                    <!-- Fournisseur et dates -->
                    <div class="bg-blue-50 p-4 rounded-lg border-l-4 border-blue-400">
                        <h4 class="text-lg font-semibold text-blue-800 mb-4">🏭 Fournisseur et dates</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Fournisseur *</label>
                                <select v-model="form.fournisseur_id"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all"
                                    required>
                                    <option value="" disabled>-- Sélectionner un fournisseur --</option>
                                    <option v-for="f in fournisseurs" :key="f.id" :value="f.id">{{ f.nom }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Date de réception *</label>
                                <input v-model="form.date_reception" type="date"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all"
                                    required />
                            </div>
                        </div>
                    </div>

                    <!-- Dates de péremption -->
                    <div class="bg-orange-50 p-4 rounded-lg border-l-4 border-orange-400">
                        <h4 class="text-lg font-semibold text-orange-800 mb-4">⏰ Dates de péremption</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Date de fabrication</label>
                                <input v-model="form.date_fabrication" type="date"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Date de péremption</label>
                                <input v-model="form.date_peremption" type="date"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all" />
                            </div>
                        </div>
                    </div>

                    <!-- Informations supplémentaires -->
                    <div class="bg-gray-50 p-4 rounded-lg border-l-4 border-gray-400">
                        <h4 class="text-lg font-semibold text-gray-800 mb-4">📝 Informations supplémentaires</h4>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Numéro de facture</label>
                                <input v-model="form.numero_facture" placeholder="Numéro de facture fournisseur"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-gray-500 focus:border-gray-500 transition-all" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Observations</label>
                                <textarea v-model="form.observations" placeholder="Observations sur cette série"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-gray-500 focus:border-gray-500 transition-all"
                                    rows="3"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                        <button @click="closeForm"
                            class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-all duration-200 font-medium">
                            ❌ Annuler
                        </button>
                        <button type="submit"
                            class="px-6 py-3 bg-gradient-to-r from-purple-500 to-purple-600 text-white rounded-lg hover:from-purple-600 hover:to-purple-700 transition-all duration-200 font-medium shadow-lg">
                            💾 {{ editedSerie ? 'Modifier' : 'Enregistrer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Détails -->
        <div v-if="showDetailModal"
            class="fixed inset-0 flex justify-center items-center bg-black/50 z-50 backdrop-blur-sm">
            <div class="bg-white rounded-xl shadow-2xl w-[900px] max-h-[90vh] overflow-y-auto border border-gray-200">
                <!-- Header du modal -->
                <div class="bg-gradient-to-r from-green-500 to-green-600 text-white p-6 rounded-t-xl">
                    <h3 class="text-2xl font-bold">📋 Détails de la série</h3>
                    <p class="text-green-100 mt-1">{{ selectedSerie?.numero_lot }}</p>
                </div>

                <div class="p-6">
                    <!-- Onglets -->
                    <div class="border-b border-gray-200 mb-6">
                        <nav class="flex space-x-8">
                            <button @click="activeTab = 'general'"
                                :class="activeTab === 'general' ? 'border-green-500 text-green-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                                class="py-2 px-1 border-b-2 font-medium text-sm">
                                📊 Informations générales
                            </button>
                            <button @click="activeTab = 'mouvements'"
                                :class="activeTab === 'mouvements' ? 'border-green-500 text-green-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                                class="py-2 px-1 border-b-2 font-medium text-sm">
                                🔄 Mouvements de stock
                            </button>
                            <button @click="activeTab = 'traçabilite'"
                                :class="activeTab === 'traçabilite' ? 'border-green-500 text-green-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                                class="py-2 px-1 border-b-2 font-medium text-sm">
                                🔍 Traçabilité
                            </button>
                        </nav>
                    </div>

                    <!-- Contenu des onglets -->
                    <div v-if="activeTab === 'general'" class="space-y-6">
                        <div class="grid grid-cols-2 gap-6">
                            <div class="bg-purple-50 p-4 rounded-lg">
                                <h4 class="font-semibold text-purple-800 mb-3">📋 Informations de base</h4>
                                <div class="space-y-2">
                                    <div><span class="font-medium">Numéro de lot:</span> {{ selectedSerie?.numero_lot }}
                                    </div>
                                    <div><span class="font-medium">Matière première:</span> {{
                                        selectedSerie?.matiere_premiere?.nom }}</div>
                                    <div><span class="font-medium">Quantité:</span> {{ selectedSerie?.quantite }} {{
                                        selectedSerie?.matiere_premiere?.unite }}</div>
                                    <div><span class="font-medium">Prix unitaire:</span> {{
                                        formatPrix(selectedSerie?.prix_unitaire) }} FCFA</div>
                                </div>
                            </div>
                            <div class="bg-blue-50 p-4 rounded-lg">
                                <h4 class="font-semibold text-blue-800 mb-3">🏭 Fournisseur et dates</h4>
                                <div class="space-y-2">
                                    <div><span class="font-medium">Fournisseur:</span> {{
                                        selectedSerie?.fournisseur?.nom }}</div>
                                    <div><span class="font-medium">Date réception:</span> {{
                                        formatDate(selectedSerie?.date_reception) }}</div>
                                    <div><span class="font-medium">Date fabrication:</span> {{
                                        formatDate(selectedSerie?.date_fabrication) }}</div>
                                    <div><span class="font-medium">Date péremption:</span> {{
                                        formatDate(selectedSerie?.date_peremption) }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h4 class="font-semibold text-gray-800 mb-3">📝 Observations</h4>
                            <p>{{ selectedSerie?.observations || 'Aucune observation' }}</p>
                        </div>
                    </div>

                    <div v-if="activeTab === 'mouvements'" class="space-y-4">
                        <h4 class="text-lg font-semibold">🔄 Historique des mouvements</h4>
                        <div class="bg-white border rounded-lg overflow-hidden">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="p-3 text-left">Date</th>
                                        <th class="p-3 text-left">Type</th>
                                        <th class="p-3 text-left">Quantité</th>
                                        <th class="p-3 text-left">Raison</th>
                                        <th class="p-3 text-left">Référence</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="mouvement in mouvements" :key="mouvement.id"
                                        class="border-b hover:bg-gray-50">
                                        <td class="p-3">{{ formatDate(mouvement.date) }}</td>
                                        <td class="p-3">
                                            <span
                                                :class="mouvement.type === 'entree' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                                class="px-2 py-1 rounded text-sm">
                                                {{ mouvement.type === 'entree' ? 'Entrée' : 'Sortie' }}
                                            </span>
                                        </td>
                                        <td class="p-3">{{ mouvement.quantite }}</td>
                                        <td class="p-3">{{ mouvement.raison }}</td>
                                        <td class="p-3">{{ mouvement.reference }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div v-if="activeTab === 'traçabilite'" class="space-y-4">
                        <h4 class="text-lg font-semibold">🔍 Traçabilité complète</h4>
                        <div class="bg-white border rounded-lg p-4">
                            <div class="space-y-4">
                                <div class="flex items-center justify-between p-3 bg-blue-50 rounded-lg">
                                    <span class="font-medium">📦 Stock initial</span>
                                    <span class="font-semibold">{{ selectedSerie?.quantite }} {{
                                        selectedSerie?.matiere_premiere?.unite }}</span>
                                </div>
                                <div class="flex items-center justify-between p-3 bg-green-50 rounded-lg">
                                    <span class="font-medium">✅ Stock disponible</span>
                                    <span class="font-semibold">{{ selectedSerie?.stock_disponible }} {{
                                        selectedSerie?.matiere_premiere?.unite }}</span>
                                </div>
                                <div class="flex items-center justify-between p-3 bg-orange-50 rounded-lg">
                                    <span class="font-medium">⚠️ Utilisé en production</span>
                                    <span class="font-semibold">{{ selectedSerie?.quantite_utilisee }} {{
                                        selectedSerie?.matiere_premiere?.unite }}</span>
                                </div>
                                <div class="flex items-center justify-between p-3 bg-red-50 rounded-lg">
                                    <span class="font-medium">❌ Perdu/Détérioré</span>
                                    <span class="font-semibold">{{ selectedSerie?.quantite_perdue }} {{
                                        selectedSerie?.matiere_premiere?.unite }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bouton fermer -->
                <div class="p-6 border-t border-gray-200">
                    <button @click="closeDetailModal"
                        class="px-6 py-3 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-all duration-200 font-medium">
                        ❌ Fermer
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import axiosInstance from '@/lib/axios'
import { getDownloadUrl } from '@/utils/url';

const series = ref([])
const matieresPremieres = ref([])
const fournisseurs = ref([])
const mouvements = ref([])

const form = reactive({
    numero_lot: '',
    matiere_premiere_id: '',
    quantite: null,
    prix_unitaire: null,
    fournisseur_id: '',
    date_reception: '',
    date_fabrication: '',
    date_peremption: '',
    numero_facture: '',
    observations: ''
})

const showForm = ref(false)
const showDetailModal = ref(false)
const editedSerie = ref(null)
const selectedSerie = ref(null)
const activeTab = ref('general')

const filtre = reactive({
    recherche: '',
    matiere_premiere: '',
    fournisseur: '',
    statut: ''
})

const seriesFiltrees = computed(() => {
    return series.value.filter(serie => {
        // Recherche numéro lot
        const rech = filtre.recherche?.toLowerCase() || ''
        if (rech && !serie.numero_lot?.toLowerCase().includes(rech)) return false

        // Matière première
        if (filtre.matiere_premiere && String(serie.matiere_premiere_id) !== String(filtre.matiere_premiere)) return false

        // Fournisseur
        if (filtre.fournisseur && String(serie.fournisseur_id) !== String(filtre.fournisseur)) return false

        // Statut
        if (filtre.statut && serie.statut !== filtre.statut) return false

        return true
    })
})

onMounted(async () => {
    try {
        const [seriesRes, mps, fourn] = await Promise.all([
            axiosInstance.get('/series'),
            axiosInstance.get('/matieres-premieres'),
            axiosInstance.get('/clients')
        ])
        series.value = seriesRes.data
        matieresPremieres.value = mps.data
        fournisseurs.value = fourn.data
    } catch (error) {
        alert('Erreur lors du chargement des données : ' + (error.response?.data?.message || error.message))
    }
})

function openAdd() {
    editedSerie.value = null
    resetForm()
    showForm.value = true
}

function editSerie(serie) {
    editedSerie.value = serie
    Object.assign(form, serie)
    showForm.value = true
}

function voirDetails(serie) {
    selectedSerie.value = serie
    activeTab.value = 'general'
    // Charger les mouvements
    chargerMouvements(serie.id)
    showDetailModal.value = true
}

async function chargerMouvements(serieId) {
    try {
        const response = await axiosInstance.get(`/series/${serieId}/mouvements`)
        mouvements.value = response.data
    } catch (error) {
        console.error('Erreur lors du chargement des mouvements:', error)
        mouvements.value = []
    }
}

function saveSerie() {
    const request = editedSerie.value
        ? axiosInstance.put(`/series/${editedSerie.value.id}`, form)
        : axiosInstance.post('/series', form)

    request.then(() => {
        axiosInstance.get('/series').then(res => series.value = res.data)
        closeForm()
    }).catch(err => {
        console.error("Erreur d'enregistrement :", err.response?.data)
        alert("Erreur : " + JSON.stringify(err.response?.data?.errors || err.message))
    })
}

function confirmDelete(id) {
    if (confirm('Supprimer cette série ?')) {
        axiosInstance.delete(`/series/${id}`).then(() => {
            series.value = series.value.filter(serie => serie.id !== id)
        }).catch(err => {
            alert('Erreur lors de la suppression : ' + (err.response?.data?.message || err.message))
        })
    }
}

function closeForm() {
    showForm.value = false
    resetForm()
}

function closeDetailModal() {
    showDetailModal.value = false
    selectedSerie.value = null
    activeTab.value = 'general'
}

function resetForm() {
    Object.assign(form, {
        numero_lot: '',
        matiere_premiere_id: '',
        quantite: null,
        prix_unitaire: null,
        fournisseur_id: '',
        date_reception: '',
        date_fabrication: '',
        date_peremption: '',
        numero_facture: '',
        observations: ''
    })
}

function exporter(format) {
    window.open(getDownloadUrl(`/series/export/${format}`), '_blank')
}

function formatDate(date) {
    if (!date) return '-';
    const d = new Date(date);
    return d.toLocaleDateString('fr-FR', { year: 'numeric', month: '2-digit', day: '2-digit' });
}

function formatPrix(prix) {
    if (!prix) return '0';
    return new Intl.NumberFormat('fr-FR').format(prix);
}

function getStatutClass(statut) {
    switch (statut) {
        case 'actif': return 'bg-green-100 text-green-800';
        case 'epuise': return 'bg-red-100 text-red-800';
        case 'perime': return 'bg-orange-100 text-orange-800';
        default: return 'bg-gray-100 text-gray-800';
    }
}

function getStatutLabel(statut) {
    switch (statut) {
        case 'actif': return 'Actif';
        case 'epuise': return 'Épuisé';
        case 'perime': return 'Périmé';
        default: return 'Inconnu';
    }
}
</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
}
</style>