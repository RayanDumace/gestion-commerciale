<template>
    <div class="max-w-7xl mx-auto p-6 bg-gray-50 min-h-screen">
        <!-- En-tête -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
            <h1 class="text-3xl font-bold text-green-800 mb-4 sm:mb-0">
                📦 Réception de Matières Premières
            </h1>
            <div class="flex flex-wrap gap-2">
                <button @click="showAdd = true"
                    class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg shadow transition">
                    + Nouvelle réception
                </button>
                <div class="flex gap-1">
                    <button v-for="format in ['pdf', 'csv', 'txt']" :key="format" @click="exporter(format)"
                        class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-1.5 rounded-md text-xs font-medium transition">
                        🖨 {{ format.toUpperCase() }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="flex flex-wrap gap-2 items-end mb-2">
            <input v-model="filtre.recherche" placeholder="Recherche n° lot, matière première..."
                class="border p-2 rounded w-56" />
            <select v-model="filtre.matiere_premiere" class="border p-2 rounded">
                <option value="">Toutes MP</option>
                <option v-for="mp in matieresPremieres" :key="mp.id" :value="mp.id">{{ mp.nom }}</option>
            </select>
            <select v-model="filtre.fournisseur" class="border p-2 rounded">
                <option value="">Tous fournisseurs</option>
                <option v-for="f in fournisseurs" :key="f.id" :value="f.id">{{ f.nom }}</option>
            </select>
            <select v-model="filtre.statut" class="border p-2 rounded">
                <option value="">Tous statuts</option>
                <option value="actif">Actif</option>
                <option value="epuise">Épuisé</option>
                <option value="perime">Périmé</option>
            </select>
            <input v-model="filtre.dateDebut" type="date" class="border p-2 rounded w-36" placeholder="Date début" />
            <input v-model="filtre.dateFin" type="date" class="border p-2 rounded w-36" placeholder="Date fin" />
        </div>

        <!-- Tableau -->
        <div class="overflow-x-auto bg-white rounded-xl shadow">
            <table class="w-full text-sm">
                <thead class="bg-green-100 text-green-800 uppercase tracking-wider">
                    <tr>
                        <th class="p-3 text-left">N° Lot</th>
                        <th class="p-3 text-left">Matière Première</th>
                        <th class="p-3 text-left">Fournisseur</th>
                        <th class="p-3 text-left">Date Réception</th>
                        <th class="p-3 text-right">Quantité</th>
                        <th class="p-3 text-right">PU</th>
                        <th class="p-3 text-right">Total</th>
                        <th class="p-3 text-center">Statut</th>
                        <th class="p-3 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="serie in seriesFiltres" :key="serie.id" class="border-b hover:bg-green-50 transition">
                        <td class="p-3 font-medium">{{ serie.numero_lot }}</td>
                        <td class="p-3">{{ serie.matiere_premiere?.nom }}</td>
                        <td class="p-3">{{ serie.fournisseur?.nom || '-' }}</td>
                        <td class="p-3">{{ formatDate(serie.date_reception) }}</td>
                        <td class="p-3 text-right">{{ serie.quantite }} {{ serie.matiere_premiere?.unite }}</td>
                        <td class="p-3 text-right">{{ Number(serie.prix_unitaire || 0).toFixed(2) }} FCFA</td>
                        <td class="p-3 text-right font-semibold">
                            {{ (Number(serie.quantite || 0) * Number(serie.prix_unitaire || 0)).toFixed(2) }} FCFA
                        </td>
                        <td class="p-3 text-center">
                            <span :class="getStatutClass(serie.statut)" class="px-2 py-1 rounded text-xs">
                                {{ getStatutLabel(serie.statut) }}
                            </span>
                        </td>
                        <td class="p-3 text-center space-x-2">
                            <button @click="editSerie(serie)" class="text-blue-600 hover:text-blue-800 transition"
                                title="Modifier">
                                ✏️
                            </button>
                            <button @click="confirmDelete(serie.id)" class="text-red-600 hover:text-red-800 transition"
                                title="Supprimer">
                                🗑️
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal Formulaire -->
        <div v-if="showAdd || editedSerie"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-y-auto p-6">
                <h2 class="text-2xl font-bold text-green-800 mb-6">
                    {{ editedSerie ? '✏️ Modifier' : '➕ Nouvelle' }} réception de matière première
                </h2>

                <form @submit.prevent="saveSerie" class="space-y-6">
                    <!-- Informations de base -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- N° Lot -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">N° Lot *</label>
                            <input v-model="form.numero_lot" placeholder="Ex: LOT2024001"
                                class="w-full border border-gray-300 rounded-md p-2" required />
                        </div>

                        <!-- Matière première -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Matière première *</label>
                            <select v-model="form.matiere_premiere_id" @change="onMatierePremiereChange"
                                class="w-full border border-gray-300 rounded-md p-2" required>
                                <option value="">Sélectionner une MP</option>
                                <option v-for="mp in matieresPremieres" :key="mp.id" :value="mp.id">{{ mp.nom }}
                                </option>
                            </select>
                        </div>

                        <!-- Fournisseur -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Fournisseur</label>
                            <select v-model="form.fournisseur_id" class="w-full border border-gray-300 rounded-md p-2">
                                <option value="">Sélectionner un fournisseur</option>
                                <option v-for="f in fournisseurs" :key="f.id" :value="f.id">{{ f.nom }}</option>
                            </select>
                        </div>

                        <!-- Date de réception -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Date de réception *</label>
                            <input v-model="form.date_reception" type="date"
                                class="w-full border border-gray-300 rounded-md p-2" required />
                        </div>
                    </div>

                    <!-- Type de saisie (Pack ou Pièce) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Type de saisie <span class="text-red-600">*</span>
                            </label>
                            <select
                                v-model="typeSaisie"
                                @change="if (typeSaisie === 'piece') { form.multiplicateur = 1; } else if (!form.multiplicateur || form.multiplicateur === 1) { form.multiplicateur = 24; }"
                                class="w-full border border-gray-300 rounded-md p-2 focus:border-blue-500 focus:ring-blue-500"
                                required
                            >
                                <option value="piece">🔢 Pièce</option>
                                <option value="pack">📦 Pack</option>
                            </select>
                        </div>

                        <!-- Multiplicateur (affiché uniquement si typeSaisie est 'pack') -->
                        <div v-if="typeSaisie === 'pack'">
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Multiplicateur <span class="text-red-600">*</span>
                            </label>
                            <input
                                v-model.number="form.multiplicateur"
                                type="number"
                                step="0.01"
                                min="0.01"
                                placeholder="24"
                                class="w-full border border-gray-300 rounded-md p-2 focus:border-blue-500 focus:ring-blue-500"
                                required
                            />
                            <div class="mt-1 text-xs text-gray-500">
                                Ex: 3, 5, 10, 12, 24...
                            </div>
                        </div>
                    </div>

                    <!-- Quantité et prix -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <!-- Quantité -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Quantité *</label>
                            <input v-model.number="form.quantite" type="number" step="0.01" min="0"
                                class="w-full border border-gray-300 rounded-md p-2" required />

                            <!-- Affichage de la conversion en temps réel -->
                            <div v-if="form.quantite && typeSaisie === 'pack' && form.multiplicateur" class="mt-2 rounded-lg border border-blue-200 bg-blue-50 p-2">
                                <p class="text-xs font-semibold text-blue-800">
                                    📦 {{ form.quantite }} pack(s) = {{ quantiteEnPieces.toFixed(2) }} pièces
                                </p>
                            </div>
                            <div v-else-if="form.quantite && typeSaisie === 'piece'" class="mt-2 rounded-lg border border-green-200 bg-green-50 p-2">
                                <p class="text-xs font-semibold text-green-800">
                                    🔢 {{ form.quantite }} pièce(s)
                                </p>
                            </div>
                        </div>

                        <!-- Prix unitaire -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Prix unitaire (FCFA) *</label>
                            <input v-model.number="form.prix_unitaire" type="number" step="0.01" min="0"
                                class="w-full border border-gray-300 rounded-md p-2" required />
                        </div>

                        <!-- Total -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Total (FCFA)</label>
                            <input :value="(form.quantite * form.prix_unitaire).toFixed(2)" disabled
                                class="w-full bg-gray-100 border border-gray-300 rounded-md p-2 font-semibold" />
                        </div>
                    </div>

                    <!-- Dates de péremption -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Date de fabrication -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Date de fabrication</label>
                            <input v-model="form.date_fabrication" type="date"
                                class="w-full border border-gray-300 rounded-md p-2" />
                        </div>

                        <!-- Date de péremption -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Date de péremption</label>
                            <input v-model="form.date_peremption" type="date"
                                class="w-full border border-gray-300 rounded-md p-2" />
                        </div>
                    </div>

                    <!-- Informations supplémentaires -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Numéro de facture -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Numéro de facture</label>
                            <input v-model="form.numero_facture" placeholder="N° facture fournisseur"
                                class="w-full border border-gray-300 rounded-md p-2" />
                        </div>

                        <!-- Statut -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Statut</label>
                            <select v-model="form.statut" class="w-full border border-gray-300 rounded-md p-2">
                                <option value="actif">Actif</option>
                                <option value="epuise">Épuisé</option>
                                <option value="perime">Périmé</option>
                            </select>
                        </div>
                    </div>

                    <!-- Observations -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Observations</label>
                        <textarea v-model="form.observations" placeholder="Observations sur cette réception"
                            class="w-full border border-gray-300 rounded-md p-2" rows="3"></textarea>
                    </div>

                    <!-- Boutons -->
                    <div class="flex justify-end gap-3 pt-4">
                        <button type="button" @click="closeForm"
                            class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded-md transition">
                            Annuler
                        </button>
                        <button type="submit"
                            class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md transition">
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
import { getDownloadUrl } from '@/utils/url';

const series = ref([])
const matieresPremieres = ref([])
const fournisseurs = ref([])

// Variable pour le type de saisie (pack ou pièce)
const typeSaisie = ref('piece') // par défaut en pièce

const form = ref({
    numero_lot: '',
    matiere_premiere_id: '',
    quantite: 0,
    multiplicateur: 1, // Par défaut 1 pour pièce, sera mis à 24 si pack
    prix_unitaire: 0,
    fournisseur_id: '',
    date_reception: '',
    date_fabrication: '',
    date_peremption: '',
    numero_facture: '',
    observations: '',
    statut: 'actif'
})

const showAdd = ref(false)
const editedSerie = ref(null)

const filtre = ref({
    recherche: '',
    matiere_premiere: '',
    fournisseur: '',
    statut: '',
    dateDebut: '',
    dateFin: ''
})

// Computed property pour calculer la quantité en pièces
const quantiteEnPieces = computed(() => {
    if (!form.value.quantite) return 0
    if (typeSaisie.value === 'pack') {
        const multiplicateur = form.value.multiplicateur || 24
        return parseFloat(form.value.quantite) * multiplicateur
    }
    return parseFloat(form.value.quantite)
})

const seriesFiltres = computed(() => {
    return series.value.filter(serie => {
        const rech = filtre.value.recherche?.toLowerCase() || ''

        // Recherche sur numéro lot, matière première
        if (rech && !(
            serie.numero_lot?.toLowerCase().includes(rech) ||
            serie.matiere_premiere?.nom?.toLowerCase().includes(rech)
        )) return false

        // Matière première
        if (filtre.value.matiere_premiere && String(serie.matiere_premiere_id) !== String(filtre.value.matiere_premiere)) return false

        // Fournisseur
        if (filtre.value.fournisseur && String(serie.fournisseur_id) !== String(filtre.value.fournisseur)) return false

        // Statut
        if (filtre.value.statut && serie.statut !== filtre.value.statut) return false

        // Date de réception
        if (filtre.value.dateDebut && (!serie.date_reception || serie.date_reception < filtre.value.dateDebut)) return false
        if (filtre.value.dateFin && (!serie.date_reception || serie.date_reception > filtre.value.dateFin + 'T23:59:59')) return false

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

function onMatierePremiereChange() {
    const mp = matieresPremieres.value.find(m => m.id === form.value.matiere_premiere_id)
    if (mp) {
        // Auto-remplir le prix unitaire si disponible
        if (mp.prix_unitaire && !form.value.prix_unitaire) {
            form.value.prix_unitaire = mp.prix_unitaire
        }
    }
}

function saveSerie() {
    // Créer une copie du formulaire avec la quantité convertie si nécessaire
    const dataToSend = { ...form.value }
    
    // Convertir la quantité en pièces si le type de saisie est "pack"
    if (typeSaisie.value === 'pack') {
        dataToSend.quantite = quantiteEnPieces.value
        console.log('Conversion:', form.value.quantite, 'pack(s) =', quantiteEnPieces.value, 'pièces')
    }

    console.log('Données envoyées:', dataToSend)
    console.log('Type de saisie:', typeSaisie.value)

    const request = editedSerie.value
        ? axiosInstance.put(`/series/${editedSerie.value.id}`, dataToSend)
        : axiosInstance.post('/series', dataToSend)

    request.then(() => {
        axiosInstance.get('/series').then(res => series.value = res.data)
        closeForm()
    }).catch(err => {
        console.error("Erreur d'enregistrement :", err.response?.data)
        alert("Erreur : " + JSON.stringify(err.response?.data?.errors || err.message))
    })
}

function editSerie(serie) {
    editedSerie.value = serie
    Object.assign(form.value, serie)

    // Formater les dates pour les inputs de type date
    if (serie.date_reception) {
        form.value.date_reception = new Date(serie.date_reception).toISOString().split('T')[0]
    }
    if (serie.date_fabrication) {
        form.value.date_fabrication = new Date(serie.date_fabrication).toISOString().split('T')[0]
    }
    if (serie.date_peremption) {
        form.value.date_peremption = new Date(serie.date_peremption).toISOString().split('T')[0]
    }

    showAdd.value = true
}

function confirmDelete(id) {
    if (confirm('Supprimer cette série/lot ?')) {
        axiosInstance.delete(`/series/${id}`).then(() => {
            series.value = series.value.filter(serie => serie.id !== id)
        }).catch(err => {
            alert('Erreur lors de la suppression : ' + (err.response?.data?.message || err.message))
        })
    }
}

function closeForm() {
    editedSerie.value = null
    showAdd.value = false
    form.value = {
        numero_lot: '',
        matiere_premiere_id: '',
        quantite: 0,
        prix_unitaire: 0,
        fournisseur_id: '',
        date_reception: '',
        date_fabrication: '',
        date_peremption: '',
        numero_facture: '',
        observations: '',
        statut: 'actif'
    }
    // Réinitialiser le type de saisie à "pièce" par défaut
    typeSaisie.value = 'piece'
}

function exporter(format) {
    window.open(getDownloadUrl(`/series/export/${format}`), '_blank')
}

function formatDate(date) {
    if (!date) return '-';
    const d = new Date(date);
    return d.toLocaleDateString('fr-FR', { year: 'numeric', month: '2-digit', day: '2-digit' });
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
