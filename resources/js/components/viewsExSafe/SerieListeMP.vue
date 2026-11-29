<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-bold text-purple-700">Gestion des Séries/Lots</h2>
            <div class="flex items-center gap-2">
                <button @click="openAdd" class="rounded-lg bg-purple-500 px-4 py-2 text-white shadow-lg transition-all hover:bg-purple-600">
                    ➕ Nouvelle série
                </button>
                <div class="group relative">
                    <button class="flex items-center gap-1 rounded-lg bg-gray-200 px-4 py-2 text-purple-700 shadow transition-all hover:bg-gray-300">
                        📊 Exporter ▼
                    </button>
                    <div
                        class="absolute right-0 z-10 mt-2 w-32 rounded-lg border bg-white opacity-0 shadow-lg transition-opacity group-hover:pointer-events-auto group-hover:opacity-100"
                    >
                        <button @click="exporter('pdf')" class="block w-full px-4 py-2 text-left hover:bg-gray-100">PDF</button>
                        <button @click="exporter('csv')" class="block w-full px-4 py-2 text-left hover:bg-gray-100">CSV</button>
                        <button @click="exporter('txt')" class="block w-full px-4 py-2 text-left hover:bg-gray-100">TXT</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-lg">
            <h3 class="mb-4 text-lg font-semibold text-gray-800">🔍 Filtres de recherche</h3>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <input
                    v-model="filtre.recherche"
                    placeholder="Recherche numéro lot..."
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                />
                <select
                    v-model="filtre.matiere_premiere"
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                >
                    <option value="">Toutes les MP</option>
                    <option v-for="mp in matieresPremieres" :key="mp.id" :value="mp.id">{{ mp.nom }}</option>
                </select>
                <select
                    v-model="filtre.fournisseur"
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                >
                    <option value="">Tous fournisseurs</option>
                    <option v-for="f in fournisseurs" :key="f.id" :value="f.id">{{ f.nom }}</option>
                </select>
                <select
                    v-model="filtre.statut"
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                >
                    <option value="">Tous statuts</option>
                    <option value="actif">Actif</option>
                    <option value="epuise">Épuisé</option>
                    <option value="perime">Périmé</option>
                </select>
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg">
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
                    <tr
                        v-for="serie in seriesFiltrees"
                        :key="serie.id"
                        class="cursor-pointer border-b border-gray-200 transition-all duration-200 hover:bg-gradient-to-r hover:from-purple-50 hover:to-indigo-50"
                        @dblclick="voirDetails(serie)"
                    >
                        <td class="p-4">
                            <span class="rounded bg-purple-100 px-2 py-1 font-mono text-sm text-purple-800">{{ serie.numero_lot }}</span>
                        </td>
                        <td class="p-4 font-medium">{{ serie.matiere_premiere?.nom }}</td>
                        <td class="p-4">
                            <span class="font-semibold">{{ displayNumber(serie.quantite) }}</span>
                            <span class="ml-1 text-sm text-gray-500">{{ serie.matiere_premiere?.unite }}</span>
                        </td>
                        <td class="p-4 text-sm text-gray-600">{{ formatDate(serie.date_reception) }}</td>
                        <td class="p-4">
                            <span class="text-sm text-gray-700">{{ serie.fournisseur?.nom }}</span>
                        </td>
                        <td class="p-4 font-mono text-green-600">{{ formatPrix(serie.prix_unitaire) }} FCFA</td>
                        <td class="p-4">
                            <span
                                :class="getStatutClass(serie.statut)"
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                            >
                                {{ getStatutLabel(serie.statut) }}
                            </span>
                        </td>
                        <td class="p-4">
                            <div class="flex space-x-2">
                                <button
                                    @click="editSerie(serie)"
                                    class="inline-flex items-center rounded-md border border-blue-300 px-3 py-1 text-sm text-blue-700 transition-colors hover:bg-blue-50"
                                >
                                    ✏️ Modifier
                                </button>
                                <button
                                    @click="voirDetails(serie)"
                                    class="inline-flex items-center rounded-md border border-green-300 px-3 py-1 text-sm text-green-700 transition-colors hover:bg-green-50"
                                >
                                    👁️ Détails
                                </button>
                                <button
                                    @click="confirmDelete(serie.id)"
                                    class="inline-flex items-center rounded-md border border-red-300 px-3 py-1 text-sm text-red-700 transition-colors hover:bg-red-50"
                                >
                                    🗑️ Supprimer
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal Ajout/Modification -->
        <div v-if="showForm" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div class="max-h-[90vh] w-[800px] overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-2xl">
                <!-- Header du formulaire -->
                <div class="rounded-t-xl bg-gradient-to-r from-purple-500 to-purple-600 p-6 text-white">
                    <h3 class="text-2xl font-bold">{{ editedSerie ? '✏️ Modifier' : '➕ Ajouter' }} une série</h3>
                    <p class="mt-1 text-purple-100">Remplissez les informations de la série/lot</p>
                </div>

                <form @submit.prevent="saveSerie" class="space-y-6 p-6">
                    <!-- Informations de base -->
                    <div class="rounded-lg border-l-4 border-purple-400 bg-purple-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-purple-800">📋 Informations de base</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Numéro de lot *</label>
                                <input
                                    v-model="form.numero_lot"
                                    placeholder="Ex: LOT2024001"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                    required
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Matière première *</label>
                                <select
                                    v-model="form.matiere_premiere_id"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                    required
                                >
                                    <option value="" disabled>-- Sélectionner une MP --</option>
                                    <option v-for="mp in matieresPremieres" :key="mp.id" :value="mp.id">{{ mp.nom }}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Quantité et prix -->
                    <div class="rounded-lg border-l-4 border-green-400 bg-green-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-green-800">📦 Quantité et prix</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Quantité *</label>
                                <input
                                    v-model.number="form.quantite"
                                    type="number"
                                    step="0.01"
                                    placeholder="0"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    required
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Prix unitaire (FCFA) *</label>
                                <input
                                    v-model.number="form.prix_unitaire"
                                    type="number"
                                    step="0.01"
                                    placeholder="0"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    required
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Fournisseur et dates -->
                    <div class="rounded-lg border-l-4 border-blue-400 bg-blue-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-blue-800">🏭 Fournisseur et dates</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Fournisseur *</label>
                                <select
                                    v-model="form.fournisseur_id"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    required
                                >
                                    <option value="" disabled>-- Sélectionner un fournisseur --</option>
                                    <option v-for="f in fournisseurs" :key="f.id" :value="f.id">{{ f.nom }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Date de réception *</label>
                                <input
                                    v-model="form.date_reception"
                                    type="date"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    required
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Dates de péremption -->
                    <div class="rounded-lg border-l-4 border-orange-400 bg-orange-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-orange-800">⏰ Dates de péremption</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Date de fabrication</label>
                                <input
                                    v-model="form.date_fabrication"
                                    type="date"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-orange-500 focus:ring-2 focus:ring-orange-500"
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Date de péremption</label>
                                <input
                                    v-model="form.date_peremption"
                                    type="date"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-orange-500 focus:ring-2 focus:ring-orange-500"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Informations supplémentaires -->
                    <div class="rounded-lg border-l-4 border-gray-400 bg-gray-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-gray-800">📝 Informations supplémentaires</h4>
                        <div class="space-y-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Numéro de facture</label>
                                <input
                                    v-model="form.numero_facture"
                                    placeholder="Numéro de facture fournisseur"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-gray-500 focus:ring-2 focus:ring-gray-500"
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Observations</label>
                                <textarea
                                    v-model="form.observations"
                                    placeholder="Observations sur cette série"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-gray-500 focus:ring-2 focus:ring-gray-500"
                                    rows="3"
                                ></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex justify-end space-x-3 border-t border-gray-200 pt-4">
                        <button
                            @click="closeForm"
                            class="rounded-lg border border-gray-300 px-6 py-3 font-medium text-gray-700 transition-all duration-200 hover:bg-gray-50"
                        >
                            ❌ Annuler
                        </button>
                        <button
                            type="submit"
                            class="rounded-lg bg-gradient-to-r from-purple-500 to-purple-600 px-6 py-3 font-medium text-white shadow-lg transition-all duration-200 hover:from-purple-600 hover:to-purple-700"
                        >
                            💾 {{ editedSerie ? 'Modifier' : 'Enregistrer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Détails -->
        <div v-if="showDetailModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div class="max-h-[90vh] w-[900px] overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-2xl">
                <!-- Header du modal -->
                <div class="rounded-t-xl bg-gradient-to-r from-green-500 to-green-600 p-6 text-white">
                    <h3 class="text-2xl font-bold">📋 Détails de la série</h3>
                    <p class="mt-1 text-green-100">{{ selectedSerie?.numero_lot }}</p>
                </div>

                <div class="p-6">
                    <!-- Onglets -->
                    <div class="mb-6 border-b border-gray-200">
                        <nav class="flex space-x-8">
                            <button
                                @click="activeTab = 'general'"
                                :class="
                                    activeTab === 'general'
                                        ? 'border-green-500 text-green-600'
                                        : 'border-transparent text-gray-500 hover:text-gray-700'
                                "
                                class="border-b-2 px-1 py-2 text-sm font-medium"
                            >
                                📊 Informations générales
                            </button>
                            <button
                                @click="activeTab = 'mouvements'"
                                :class="
                                    activeTab === 'mouvements'
                                        ? 'border-green-500 text-green-600'
                                        : 'border-transparent text-gray-500 hover:text-gray-700'
                                "
                                class="border-b-2 px-1 py-2 text-sm font-medium"
                            >
                                🔄 Mouvements de stock
                            </button>
                            <button
                                @click="activeTab = 'traçabilite'"
                                :class="
                                    activeTab === 'traçabilite'
                                        ? 'border-green-500 text-green-600'
                                        : 'border-transparent text-gray-500 hover:text-gray-700'
                                "
                                class="border-b-2 px-1 py-2 text-sm font-medium"
                            >
                                🔍 Traçabilité
                            </button>
                        </nav>
                    </div>

                    <!-- Contenu des onglets -->
                    <div v-if="activeTab === 'general'" class="space-y-6">
                        <div class="grid grid-cols-2 gap-6">
                            <div class="rounded-lg bg-purple-50 p-4">
                                <h4 class="mb-3 font-semibold text-purple-800">📋 Informations de base</h4>
                                <div class="space-y-2">
                                    <div><span class="font-medium">Numéro de lot:</span> {{ selectedSerie?.numero_lot }}</div>
                                    <div><span class="font-medium">Matière première:</span> {{ selectedSerie?.matiere_premiere?.nom }}</div>
                                    <div>
                                        <span class="font-medium">Quantité:</span> {{ displayNumber(selectedSerie?.quantite) }}
                                        {{ selectedSerie?.matiere_premiere?.unite }}
                                    </div>
                                    <div><span class="font-medium">Prix unitaire:</span> {{ formatPrix(selectedSerie?.prix_unitaire) }} FCFA</div>
                                </div>
                            </div>
                            <div class="rounded-lg bg-blue-50 p-4">
                                <h4 class="mb-3 font-semibold text-blue-800">🏭 Fournisseur et dates</h4>
                                <div class="space-y-2">
                                    <div><span class="font-medium">Fournisseur:</span> {{ selectedSerie?.fournisseur?.nom }}</div>
                                    <div><span class="font-medium">Date réception:</span> {{ formatDate(selectedSerie?.date_reception) }}</div>
                                    <div><span class="font-medium">Date fabrication:</span> {{ formatDate(selectedSerie?.date_fabrication) }}</div>
                                    <div><span class="font-medium">Date péremption:</span> {{ formatDate(selectedSerie?.date_peremption) }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="rounded-lg bg-gray-50 p-4">
                            <h4 class="mb-3 font-semibold text-gray-800">📝 Observations</h4>
                            <p>{{ selectedSerie?.observations || 'Aucune observation' }}</p>
                        </div>
                    </div>

                    <div v-if="activeTab === 'mouvements'" class="space-y-4">
                        <h4 class="text-lg font-semibold">🔄 Historique des mouvements</h4>
                        <div class="overflow-hidden rounded-lg border bg-white">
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
                                    <tr v-for="mouvement in mouvements" :key="mouvement.id" class="border-b hover:bg-gray-50">
                                        <td class="p-3">{{ formatDate(mouvement.date) }}</td>
                                        <td class="p-3">
                                            <span
                                                :class="mouvement.type === 'entree' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                                class="rounded px-2 py-1 text-sm"
                                            >
                                                {{ mouvement.type === 'entree' ? 'Entrée' : 'Sortie' }}
                                            </span>
                                        </td>
                                        <td class="p-3">{{ displayNumber(mouvement.quantite) }}</td>
                                        <td class="p-3">{{ mouvement.raison }}</td>
                                        <td class="p-3">{{ mouvement.reference }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div v-if="activeTab === 'traçabilite'" class="space-y-4">
                        <h4 class="text-lg font-semibold">🔍 Traçabilité complète</h4>
                        <div class="rounded-lg border bg-white p-4">
                            <div class="space-y-4">
                                <div class="flex items-center justify-between rounded-lg bg-blue-50 p-3">
                                    <span class="font-medium">📦 Stock initial</span>
                                    <span class="font-semibold"
                                        >{{ displayNumber(selectedSerie?.quantite) }} {{ selectedSerie?.matiere_premiere?.unite }}</span
                                    >
                                </div>
                                <div class="flex items-center justify-between rounded-lg bg-green-50 p-3">
                                    <span class="font-medium">✅ Stock disponible</span>
                                    <span class="font-semibold"
                                        >{{ displayNumber(selectedSerie?.stock_disponible) }} {{ selectedSerie?.matiere_premiere?.unite }}</span
                                    >
                                </div>
                                <div class="flex items-center justify-between rounded-lg bg-orange-50 p-3">
                                    <span class="font-medium">⚠️ Utilisé en production</span>
                                    <span class="font-semibold"
                                        >{{ displayNumber(selectedSerie?.quantite_utilisee) }} {{ selectedSerie?.matiere_premiere?.unite }}</span
                                    >
                                </div>
                                <div class="flex items-center justify-between rounded-lg bg-red-50 p-3">
                                    <span class="font-medium">❌ Perdu/Détérioré</span>
                                    <span class="font-semibold"
                                        >{{ displayNumber(selectedSerie?.quantite_perdue) }} {{ selectedSerie?.matiere_premiere?.unite }}</span
                                    >
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bouton fermer -->
                <div class="border-t border-gray-200 p-6">
                    <button
                        @click="closeDetailModal"
                        class="rounded-lg bg-gray-500 px-6 py-3 font-medium text-white transition-all duration-200 hover:bg-gray-600"
                    >
                        ❌ Fermer
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { getDownloadUrl } from '@/utils/url';
import { computed, onMounted, reactive, ref } from 'vue';

const series = ref([]);
const matieresPremieres = ref([]);
const fournisseurs = ref([]);
const mouvements = ref([]);

const form = reactive({
    numero_lot: '',
    matiere_premiere_id: '',
    quantite: null,
    prix_unitaire: null,
    fournisseur_id: '',
    fournisseur_uuid: null,
    date_reception: '',
    date_fabrication: '',
    date_peremption: '',
    numero_facture: '',
    observations: '',
});

const showForm = ref(false);
const showDetailModal = ref(false);
const editedSerie = ref(null);
const selectedSerie = ref(null);
const activeTab = ref('general');

const filtre = reactive({
    recherche: '',
    matiere_premiere: '',
    fournisseur: '',
    statut: '',
});

const seriesFiltrees = computed(() => {
    return series.value.filter((serie) => {
        // Recherche numéro lot
        const rech = filtre.recherche?.toLowerCase() || '';
        if (rech && !serie.numero_lot?.toLowerCase().includes(rech)) return false;

        // Matière première
        if (filtre.matiere_premiere && String(serie.matiere_premiere_id) !== String(filtre.matiere_premiere)) return false;

        // Fournisseur
        if (filtre.fournisseur && String(serie.fournisseur_id) !== String(filtre.fournisseur)) return false;

        // Statut
        if (filtre.statut && serie.statut !== filtre.statut) return false;

        return true;
    });
});

onMounted(async () => {
    try {
        const [seriesRes, mps, fourn] = await Promise.all([
            axiosInstance.get('/series'),
            axiosInstance.get('/matieres-premieres'),
            axiosInstance.get('/clients'),
        ]);
        series.value = seriesRes.data;
        matieresPremieres.value = mps.data;
        fournisseurs.value = fourn.data;
    } catch (error) {
        alert('Erreur lors du chargement des données : ' + (error.response?.data?.message || error.message));
    }
});

function openAdd() {
    editedSerie.value = null;
    resetForm();
    showForm.value = true;
}

function editSerie(serie) {
    editedSerie.value = serie;
    Object.assign(form, serie);
    showForm.value = true;
}

function voirDetails(serie) {
    selectedSerie.value = serie;
    activeTab.value = 'general';
    // Charger les mouvements
    chargerMouvements(serie.id);
    showDetailModal.value = true;
}

async function chargerMouvements(serieId) {
    try {
        const response = await axiosInstance.get(`/series/${serieId}/mouvements`);
        mouvements.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des mouvements:', error);
        mouvements.value = [];
    }
}

function saveSerie() {
    const request = editedSerie.value ? axiosInstance.put(`/series/${editedSerie.value.id}`, form) : axiosInstance.post('/series', form);

    request
        .then(() => {
            axiosInstance.get('/series').then((res) => (series.value = res.data));
            closeForm();
        })
        .catch((err) => {
            console.error("Erreur d'enregistrement :", err.response?.data);
            alert('Erreur : ' + JSON.stringify(err.response?.data?.errors || err.message));
        });
}

function confirmDelete(id) {
    if (confirm('Supprimer cette série ?')) {
        axiosInstance
            .delete(`/series/${id}`)
            .then(() => {
                series.value = series.value.filter((serie) => serie.id !== id);
            })
            .catch((err) => {
                alert('Erreur lors de la suppression : ' + (err.response?.data?.message || err.message));
            });
    }
}

function closeForm() {
    showForm.value = false;
    resetForm();
}

function closeDetailModal() {
    showDetailModal.value = false;
    selectedSerie.value = null;
    activeTab.value = 'general';
}

function resetForm() {
    Object.assign(form, {
        numero_lot: '',
        matiere_premiere_id: '',
        quantite: null,
        prix_unitaire: null,
        fournisseur_id: '',
        fournisseur_uuid: null,
        date_reception: '',
        date_fabrication: '',
        date_peremption: '',
        numero_facture: '',
        observations: '',
    });
}

function exporter(format) {
    window.open(getDownloadUrl(`/series/export/${format}`), '_blank');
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
        case 'actif':
            return 'bg-green-100 text-green-800';
        case 'epuise':
            return 'bg-red-100 text-red-800';
        case 'perime':
            return 'bg-orange-100 text-orange-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
}

function getStatutLabel(statut) {
    switch (statut) {
        case 'actif':
            return 'Actif';
        case 'epuise':
            return 'Épuisé';
        case 'perime':
            return 'Périmé';
        default:
            return 'Inconnu';
    }
}
</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
}
</style>
