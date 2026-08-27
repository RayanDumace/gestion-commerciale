<template>
    <div class="max-w-7xl mx-auto p-6 bg-gray-50 min-h-screen">
        <!-- En-tête -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
            <div>
                <h1 class="text-3xl font-bold text-purple-800 mb-2">
                    📊 Écritures Comptables GesPro
                </h1>
                <p class="text-gray-600">Gestion des écritures comptables pour la production</p>
            </div>
            <div class="flex flex-wrap gap-2 mt-4 sm:mt-0">
                <button @click="ouvrirModalAjout"
                    class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg shadow transition">
                    ➕ Nouvelle Écriture
                </button>
                <button @click="exporterEcritures"
                    class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg shadow transition">
                    📄 Exporter
                </button>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-2xl font-bold text-purple-600">{{ totalEcritures }}</div>
                <div class="text-sm text-gray-600">Total Écritures</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-2xl font-bold text-green-600">{{ ecrituresValidees }}</div>
                <div class="text-sm text-gray-600">Validées</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-2xl font-bold text-orange-600">{{ ecrituresEnAttente }}</div>
                <div class="text-sm text-gray-600">En Attente</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-2xl font-bold text-blue-600">{{ montantTotal }} FCFA</div>
                <div class="text-sm text-gray-600">Montant Total</div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="bg-white p-4 rounded-lg shadow mb-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">🔍 Filtres de recherche</h3>
                <button @click="reinitialiserFiltres"
                    class="bg-gray-500 hover:bg-gray-600 text-white px-3 py-1 rounded text-sm transition-colors">
                    🔄 Réinitialiser
                </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Recherche</label>
                    <input v-model="filtres.recherche" placeholder="Numéro, description..."
                        class="w-full border p-2 rounded focus:ring-2 focus:ring-purple-500 focus:border-purple-500" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Type d'écriture</label>
                    <select v-model="filtres.type_ecriture"
                        class="w-full border p-2 rounded focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                        <option value="">Tous les types</option>
                        <option value="production_mp">Production MP</option>
                        <option value="production_marchandise">Production Marchandise</option>
                        <option value="consommation_mp">Consommation MP</option>
                        <option value="cout_production">Coût de Production</option>
                        <option value="amortissement">Amortissement</option>
                        <option value="autre">Autre</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Statut</label>
                    <select v-model="filtres.statut"
                        class="w-full border p-2 rounded focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                        <option value="">Tous les statuts</option>
                        <option value="brouillon">Brouillon</option>
                        <option value="en_attente">En Attente</option>
                        <option value="validee">Validée</option>
                        <option value="annulee">Annulée</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Période</label>
                    <select v-model="filtres.periode"
                        class="w-full border p-2 rounded focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                        <option value="">Toutes les périodes</option>
                        <option value="aujourd_hui">Aujourd'hui</option>
                        <option value="cette_semaine">Cette semaine</option>
                        <option value="ce_mois">Ce mois</option>
                        <option value="ce_trimestre">Ce trimestre</option>
                        <option value="cette_annee">Cette année</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Liste des écritures -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-purple-100 text-purple-800 uppercase tracking-wider">
                        <tr>
                            <th class="p-3 text-left">Numéro</th>
                            <th class="p-3 text-left">Date</th>
                            <th class="p-3 text-left">Type</th>
                            <th class="p-3 text-left">Description</th>
                            <th class="p-3 text-right">Débit</th>
                            <th class="p-3 text-right">Crédit</th>
                            <th class="p-3 text-center">Statut</th>
                            <th class="p-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="ecriture in ecrituresFiltrees" :key="ecriture.id"
                            class="border-b hover:bg-gray-50 transition-colors">
                            <td class="p-3 font-mono text-sm bg-gray-100 px-2 py-1 rounded">
                                {{ ecriture.numero }}
                            </td>
                            <td class="p-3">
                                {{ formatDate(ecriture.date_ecriture) }}
                            </td>
                            <td class="p-3">
                                <span class="px-2 py-1 text-xs rounded-full"
                                    :class="getTypeBadgeClass(ecriture.type_ecriture)">
                                    {{ getTypeLabel(ecriture.type_ecriture) }}
                                </span>
                            </td>
                            <td class="p-3">
                                <div class="font-medium">{{ ecriture.description }}</div>
                                <div class="text-xs text-gray-500">{{ ecriture.reference }}</div>
                            </td>
                            <td class="p-3 text-right font-mono">
                                {{ formatMontant(ecriture.montant_debit) }}
                            </td>
                            <td class="p-3 text-right font-mono">
                                {{ formatMontant(ecriture.montant_credit) }}
                            </td>
                            <td class="p-3 text-center">
                                <span class="px-2 py-1 text-xs rounded-full"
                                    :class="getStatutBadgeClass(ecriture.statut)">
                                    {{ getStatutLabel(ecriture.statut) }}
                                </span>
                            </td>
                            <td class="p-3 text-center space-x-2">
                                <button @click="voirDetails(ecriture)"
                                    class="text-blue-600 hover:text-blue-800 transition" title="Voir détails">
                                    👁️
                                </button>
                                <button @click="editerEcriture(ecriture)" v-if="ecriture.statut === 'brouillon'"
                                    class="text-green-600 hover:text-green-800 transition" title="Modifier">
                                    ✏️
                                </button>
                                <button @click="validerEcriture(ecriture)" v-if="ecriture.statut === 'en_attente'"
                                    class="text-purple-600 hover:text-purple-800 transition" title="Valider">
                                    ✅
                                </button>
                                <button @click="annulerEcriture(ecriture)" v-if="ecriture.statut !== 'annulee'"
                                    class="text-red-600 hover:text-red-800 transition" title="Annuler">
                                    ❌
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Message si aucun résultat -->
            <div v-if="ecrituresFiltrees.length === 0" class="p-8 text-center text-gray-500">
                <div class="text-4xl mb-4">📊</div>
                <div class="text-lg font-semibold mb-2">Aucune écriture trouvée</div>
                <div class="text-sm">Essayez de modifier vos critères de recherche ou créez une nouvelle écriture</div>
            </div>
        </div>

        <!-- Modal d'ajout/modification -->
        <div v-if="showModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full mx-4 max-h-[90vh] overflow-hidden">
                <!-- Header -->
                <div class="flex justify-between items-center p-4 border-b">
                    <div>
                        <h3 class="text-lg font-semibold">{{ isEditing ? 'Modifier' : 'Nouvelle' }} Écriture Comptable
                        </h3>
                        <p class="text-sm text-gray-600">{{ isEditing ? 'Modifiez les informations de l\'écriture' :
                            'Créez une nouvelle écriture comptable pour la production' }}</p>
                    </div>
                    <button @click="fermerModal" class="text-gray-400 hover:text-gray-600">
                        <span class="text-2xl">×</span>
                    </button>
                </div>

                <!-- Content -->
                <div class="p-4 space-y-4 overflow-y-auto max-h-[70vh]">
                    <form @submit.prevent="sauvegarderEcriture">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Numéro *</label>
                                <div class="flex items-center space-x-2">
                                    <input v-model="form.numero" type="text" required
                                        class="flex-1 border p-2 rounded focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                                        placeholder="Ex: EC-2024-001" />
                                    <button type="button" @click="genererNumero"
                                        class="px-3 py-2 bg-purple-500 text-white rounded hover:bg-purple-600 transition-colors text-sm">
                                        🔄 Générer
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Date d'écriture *</label>
                                <input v-model="form.date_ecriture" type="date" required
                                    class="w-full border p-2 rounded focus:ring-2 focus:ring-purple-500 focus:border-purple-500" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Type d'écriture *</label>
                                <select v-model="form.type_ecriture" required
                                    class="w-full border p-2 rounded focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                                    <option value="">Sélectionner un type</option>
                                    <option value="production_mp">Production MP</option>
                                    <option value="production_marchandise">Production Marchandise</option>
                                    <option value="consommation_mp">Consommation MP</option>
                                    <option value="cout_production">Coût de Production</option>
                                    <option value="amortissement">Amortissement</option>
                                    <option value="autre">Autre</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Référence</label>
                                <input v-model="form.reference" type="text"
                                    class="w-full border p-2 rounded focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                                    placeholder="Référence document" />
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Description *</label>
                            <textarea v-model="form.description" rows="3" required
                                class="w-full border p-2 rounded focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                                placeholder="Description détaillée de l'écriture..."></textarea>
                        </div>

                        <!-- Lignes d'écriture -->
                        <div class="border-t pt-4">
                            <h4 class="text-lg font-semibold mb-4">📝 Lignes d'écriture</h4>
                            <div class="space-y-3">
                                <div v-for="(ligne, index) in form.lignes" :key="index"
                                    class="grid grid-cols-12 gap-2 items-center">
                                    <div class="col-span-3">
                                        <input v-model="ligne.compte" type="text" placeholder="Compte"
                                            class="w-full border p-2 rounded text-sm" />
                                    </div>
                                    <div class="col-span-4">
                                        <input v-model="ligne.libelle" type="text" placeholder="Libellé"
                                            class="w-full border p-2 rounded text-sm" />
                                    </div>
                                    <div class="col-span-2">
                                        <input v-model="ligne.debit" type="number" step="0.01" placeholder="Débit"
                                            class="w-full border p-2 rounded text-sm" />
                                    </div>
                                    <div class="col-span-2">
                                        <input v-model="ligne.credit" type="number" step="0.01" placeholder="Crédit"
                                            class="w-full border p-2 rounded text-sm" />
                                    </div>
                                    <div class="col-span-1">
                                        <button type="button" @click="supprimerLigne(index)"
                                            class="text-red-600 hover:text-red-800">🗑️</button>
                                    </div>
                                </div>
                                <button type="button" @click="ajouterLigne"
                                    class="text-purple-600 hover:text-purple-800 text-sm">
                                    ➕ Ajouter une ligne
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Statut</label>
                                <select v-model="form.statut"
                                    class="w-full border p-2 rounded focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                                    <option value="brouillon">Brouillon</option>
                                    <option value="en_attente">En Attente</option>
                                    <option value="validee">Validée</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                                <textarea v-model="form.notes" rows="2"
                                    class="w-full border p-2 rounded focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                                    placeholder="Notes additionnelles"></textarea>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Footer -->
                <div class="flex justify-end gap-2 p-4 border-t">
                    <button @click="fermerModal" class="px-4 py-2 border rounded hover:bg-gray-50">
                        Annuler
                    </button>
                    <button @click="sauvegarderEcriture" :disabled="sauvegardeEnCours"
                        class="px-4 py-2 bg-purple-600 text-white rounded hover:bg-purple-700 disabled:bg-gray-400">
                        {{ sauvegardeEnCours ? 'Sauvegarde...' : (isEditing ? 'Modifier' : 'Créer') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from '../../lib/axios'

// État réactif
const ecritures = ref([])
const showModal = ref(false)
const isEditing = ref(false)
const sauvegardeEnCours = ref(false)

const filtres = ref({
    recherche: '',
    type_ecriture: '',
    statut: '',
    periode: ''
})

const form = ref({
    id: null,
    numero: '',
    date_ecriture: '',
    type_ecriture: '',
    reference: '',
    description: '',
    lignes: [
        { compte: '', libelle: '', debit: '', credit: '' }
    ],
    statut: 'brouillon',
    notes: ''
})

// Computed properties
const totalEcritures = computed(() => ecritures.value.length)

const ecrituresValidees = computed(() => {
    return ecritures.value.filter(e => e.statut === 'validee').length
})

const ecrituresEnAttente = computed(() => {
    return ecritures.value.filter(e => e.statut === 'en_attente').length
})

const montantTotal = computed(() => {
    return ecritures.value
        .filter(e => e.statut === 'validee')
        .reduce((total, e) => total + (parseFloat(e.montant_debit) || 0), 0)
        .toLocaleString('fr-FR')
})

const ecrituresFiltrees = computed(() => {
    let filtered = ecritures.value

    // Filtre par recherche
    if (filtres.value.recherche) {
        const terme = filtres.value.recherche.toLowerCase()
        filtered = filtered.filter(e =>
            e.numero.toLowerCase().includes(terme) ||
            e.description.toLowerCase().includes(terme) ||
            e.reference.toLowerCase().includes(terme)
        )
    }

    // Filtre par type d'écriture
    if (filtres.value.type_ecriture) {
        filtered = filtered.filter(e => e.type_ecriture === filtres.value.type_ecriture)
    }

    // Filtre par statut
    if (filtres.value.statut) {
        filtered = filtered.filter(e => e.statut === filtres.value.statut)
    }

    // Filtre par période
    if (filtres.value.periode) {
        const aujourdhui = new Date()
        const dateEcriture = new Date()

        switch (filtres.value.periode) {
            case 'aujourd_hui':
                filtered = filtered.filter(e => {
                    const date = new Date(e.date_ecriture)
                    return date.toDateString() === aujourdhui.toDateString()
                })
                break
            case 'cette_semaine':
                const debutSemaine = new Date(aujourdhui.setDate(aujourdhui.getDate() - aujourdhui.getDay()))
                filtered = filtered.filter(e => {
                    const date = new Date(e.date_ecriture)
                    return date >= debutSemaine
                })
                break
            // Ajouter d'autres cas selon les besoins
        }
    }

    return filtered
})

// Méthodes
const chargerEcritures = async () => {
    try {
        const response = await axiosInstance.get('/api/ecritures-comptables-gespro')
        ecritures.value = response.data
    } catch (error) {
        console.error('Erreur lors du chargement des écritures:', error)
    }
}

const ouvrirModalAjout = () => {
    isEditing.value = false
    reinitialiserForm()
    showModal.value = true
}

const editerEcriture = (ecriture) => {
    isEditing.value = true
    form.value = {
        id: ecriture.id,
        numero: ecriture.numero,
        date_ecriture: ecriture.date_ecriture,
        type_ecriture: ecriture.type_ecriture,
        reference: ecriture.reference,
        description: ecriture.description,
        lignes: ecriture.lignes || [{ compte: '', libelle: '', debit: '', credit: '' }],
        statut: ecriture.statut,
        notes: ecriture.notes
    }
    showModal.value = true
}

const fermerModal = () => {
    showModal.value = false
    reinitialiserForm()
}

const reinitialiserForm = () => {
    form.value = {
        id: null,
        numero: '',
        date_ecriture: new Date().toISOString().split('T')[0],
        type_ecriture: '',
        reference: '',
        description: '',
        lignes: [
            { compte: '', libelle: '', debit: '', credit: '' }
        ],
        statut: 'brouillon',
        notes: ''
    }
}

const ajouterLigne = () => {
    form.value.lignes.push({ compte: '', libelle: '', debit: '', credit: '' })
}

const supprimerLigne = (index) => {
    if (form.value.lignes.length > 1) {
        form.value.lignes.splice(index, 1)
    }
}

const genererNumero = async () => {
    try {
        const response = await axiosInstance.get('/api/ecritures-comptables-gespro/generer-numero')
        form.value.numero = response.data.numero
    } catch (error) {
        console.error('Erreur lors de la génération du numéro:', error)
    }
}

const sauvegarderEcriture = async () => {
    try {
        sauvegardeEnCours.value = true

        if (isEditing.value) {
            await axiosInstance.put(`/api/ecritures-comptables-gespro/${form.value.id}`, form.value)
        } else {
            await axiosInstance.post('/api/ecritures-comptables-gespro', form.value)
        }

        await chargerEcritures()
        fermerModal()
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error)
        alert('Erreur lors de la sauvegarde de l\'écriture')
    } finally {
        sauvegardeEnCours.value = false
    }
}

const validerEcriture = async (ecriture) => {
    if (confirm('Valider cette écriture ?')) {
        try {
            await axiosInstance.put(`/api/ecritures-comptables-gespro/${ecriture.id}/valider`)
            await chargerEcritures()
        } catch (error) {
            console.error('Erreur lors de la validation:', error)
            alert('Erreur lors de la validation')
        }
    }
}

const annulerEcriture = async (ecriture) => {
    if (confirm('Annuler cette écriture ?')) {
        try {
            await axiosInstance.put(`/api/ecritures-comptables-gespro/${ecriture.id}/annuler`)
            await chargerEcritures()
        } catch (error) {
            console.error('Erreur lors de l\'annulation:', error)
            alert('Erreur lors de l\'annulation')
        }
    }
}

const voirDetails = (ecriture) => {
    // TODO: Implémenter la vue détaillée
    console.log('Voir détails de l\'écriture:', ecriture)
}

const exporterEcritures = () => {
    // TODO: Implémenter l'export
    console.log('Export des écritures')
}

const reinitialiserFiltres = () => {
    filtres.value = {
        recherche: '',
        type_ecriture: '',
        statut: '',
        periode: ''
    }
}

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('fr-FR')
}

const formatMontant = (montant) => {
    return parseFloat(montant || 0).toLocaleString('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }) + ' FCFA'
}

const getTypeLabel = (type) => {
    const typeLabels = {
        'production_mp': '🏭 Production MP',
        'production_marchandise': '🏭 Production Marchandise',
        'consommation_mp': '📦 Consommation MP',
        'cout_production': '💰 Coût Production',
        'amortissement': '📉 Amortissement',
        'autre': '📋 Autre'
    }
    return typeLabels[type] || type
}

const getTypeBadgeClass = (type) => {
    const badgeClasses = {
        'production_mp': 'bg-blue-100 text-blue-800',
        'production_marchandise': 'bg-green-100 text-green-800',
        'consommation_mp': 'bg-orange-100 text-orange-800',
        'cout_production': 'bg-purple-100 text-purple-800',
        'amortissement': 'bg-gray-100 text-gray-800',
        'autre': 'bg-yellow-100 text-yellow-800'
    }
    return badgeClasses[type] || 'bg-gray-100 text-gray-800'
}

const getStatutLabel = (statut) => {
    const statutLabels = {
        'brouillon': 'Brouillon',
        'en_attente': 'En Attente',
        'validee': 'Validée',
        'annulee': 'Annulée'
    }
    return statutLabels[statut] || statut
}

const getStatutBadgeClass = (statut) => {
    const badgeClasses = {
        'brouillon': 'bg-gray-100 text-gray-800',
        'en_attente': 'bg-yellow-100 text-yellow-800',
        'validee': 'bg-green-100 text-green-800',
        'annulee': 'bg-red-100 text-red-800'
    }
    return badgeClasses[statut] || 'bg-gray-100 text-gray-800'
}

// Chargement initial
onMounted(() => {
    chargerEcritures()
})
</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
    text-align: left;
}
</style>
