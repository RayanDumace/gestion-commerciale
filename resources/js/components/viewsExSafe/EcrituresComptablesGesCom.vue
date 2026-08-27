<template>
    <div class="space-y-6">
        <!-- En-tête -->
        <div class="bg-white rounded-lg shadow-lg p-6 border border-gray-200 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-3xl font-bold text-blue-700">📊 Écritures Comptables GesCom</h2>
                    <p class="text-gray-600 mt-1">Gestion et suivi des écritures comptables du module GesCom</p>
                </div>
                <div class="flex items-center gap-3">
                    <button @click="exportData"
                        class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg shadow-lg transition-all duration-200 font-medium flex items-center gap-2">
                        📊 Exporter
                    </button>
                    <button @click="showAdd = true"
                        class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg shadow-lg transition-all duration-200 font-medium flex items-center gap-2">
                        ➕ Nouvelle Écriture
                    </button>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-blue-50 p-4 rounded-lg border-l-4 border-blue-400">
                <div class="flex items-center">
                    <div class="p-2 bg-blue-100 rounded-lg">
                        <span class="text-blue-600 text-xl">📊</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-blue-600">Total Écritures</p>
                        <p class="text-2xl font-bold text-blue-900">{{ stats.total || 0 }}</p>
                    </div>
                </div>
            </div>
            <div class="bg-green-50 p-4 rounded-lg border-l-4 border-green-400">
                <div class="flex items-center">
                    <div class="p-2 bg-green-100 rounded-lg">
                        <span class="text-green-600 text-xl">✅</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-green-600">Validées</p>
                        <p class="text-2xl font-bold text-green-900">{{ stats.validees || 0 }}</p>
                    </div>
                </div>
            </div>
            <div class="bg-yellow-50 p-4 rounded-lg border-l-4 border-yellow-400">
                <div class="flex items-center">
                    <div class="p-2 bg-yellow-100 rounded-lg">
                        <span class="text-yellow-600 text-xl">⏳</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-yellow-600">En attente</p>
                        <p class="text-2xl font-bold text-yellow-900">{{ stats.en_attente || 0 }}</p>
                    </div>
                </div>
            </div>
            <div class="bg-purple-50 p-4 rounded-lg border-l-4 border-purple-400">
                <div class="flex items-center">
                    <div class="p-2 bg-purple-100 rounded-lg">
                        <span class="text-purple-600 text-xl">💰</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-purple-600">Montant Total</p>
                        <p class="text-2xl font-bold text-purple-900">{{ formatMontant(stats.montant_total || 0) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="bg-white p-6 rounded-lg shadow border mb-6">
            <h3 class="text-lg font-semibold mb-4 text-gray-800">🔍 Filtres de Recherche</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Recherche</label>
                    <input v-model="filtres.recherche" placeholder="Numéro, libellé, compte..."
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Type</label>
                    <select v-model="filtres.type_ecriture"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                        <option value="">Tous les types</option>
                        <option value="vente">📈 Vente</option>
                        <option value="achat">📉 Achat</option>
                        <option value="reglement">💳 Règlement</option>
                        <option value="remise">💰 Remise</option>
                        <option value="tva">🏛️ TVA</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Statut</label>
                    <select v-model="filtres.statut"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                        <option value="">Tous les statuts</option>
                        <option value="validee">✅ Validée</option>
                        <option value="en_attente">⏳ En attente</option>
                        <option value="annulee">❌ Annulée</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Période</label>
                    <input v-model="filtres.periode" type="month"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" />
                </div>
            </div>
            <div class="flex justify-end mt-4">
                <button @click="reinitialiserFiltres"
                    class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg transition-all duration-200">
                    🔄 Réinitialiser
                </button>
            </div>
        </div>

        <!-- Tableau -->
        <div class="bg-white rounded-lg shadow border overflow-hidden">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Numéro</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Libellé</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Débit</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Crédit</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Statut</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <tr v-for="ecriture in ecrituresFiltrees" :key="ecriture.id" class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ ecriture.numero }}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">{{ formatDate(ecriture.date) }}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <div class="font-medium">{{ ecriture.libelle }}</div>
                            <div v-if="ecriture.reference" class="text-xs text-gray-500">{{ ecriture.reference }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span
                                :class="['inline-flex px-2 py-1 text-xs font-semibold rounded-full', ecriture.type_class]">
                                {{ ecriture.type_label }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium text-red-600">{{ formatMontant(ecriture.debit) }}</td>
                        <td class="px-4 py-3 text-sm font-medium text-green-600">{{ formatMontant(ecriture.credit) }}
                        </td>
                        <td class="px-4 py-3">
                            <span
                                :class="['inline-flex px-2 py-1 text-xs font-semibold rounded-full', ecriture.statut_class]">
                                {{ ecriture.statut_label }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium space-x-2">
                            <button @click="voirDetails(ecriture)" class="text-blue-600 hover:text-blue-900">👁️
                                Voir</button>
                            <button @click="editerEcriture(ecriture)" class="text-green-600 hover:text-green-900">✏️
                                Modifier</button>
                            <button @click="annulerEcriture(ecriture.id)" class="text-red-600 hover:text-red-900">❌
                                Annuler</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal de détails -->
        <div v-if="showDetails" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-4xl max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b">
                    <h3 class="text-xl font-bold text-gray-900">Détails de l'Écriture Comptable</h3>
                </div>
                <div class="p-6">
                    <div v-if="ecritureSelectionnee" class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Numéro</label>
                                <p class="text-lg font-semibold">{{ ecritureSelectionnee.numero }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Date</label>
                                <p class="text-lg">{{ formatDate(ecritureSelectionnee.date) }}</p>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Libellé</label>
                            <p class="text-lg">{{ ecritureSelectionnee.libelle }}</p>
                        </div>
                        <div v-if="ecritureSelectionnee.reference">
                            <label class="block text-sm font-medium text-gray-700">Référence</label>
                            <p class="text-lg">{{ ecritureSelectionnee.reference }}</p>
                        </div>
                        <div class="grid grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Type</label>
                                <span
                                    :class="['inline-flex px-2 py-1 text-xs font-semibold rounded-full', ecritureSelectionnee.type_class]">
                                    {{ ecritureSelectionnee.type_label }}
                                </span>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Débit</label>
                                <p class="text-lg font-semibold text-red-600">{{
                                    formatMontant(ecritureSelectionnee.debit) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Crédit</label>
                                <p class="text-lg font-semibold text-green-600">{{
                                    formatMontant(ecritureSelectionnee.credit) }}</p>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Statut</label>
                            <span
                                :class="['inline-flex px-2 py-1 text-xs font-semibold rounded-full', ecritureSelectionnee.statut_class]">
                                {{ ecritureSelectionnee.statut_label }}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="p-6 border-t">
                    <button @click="showDetails = false"
                        class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-md">
                        Fermer
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import axiosInstance from '@/lib/axios'

// Références réactives
const ecritures = ref([])
const stats = ref({})
const showDetails = ref(false)
const ecritureSelectionnee = ref(null)
const filtres = ref({
    recherche: '',
    type_ecriture: '',
    statut: '',
    periode: ''
})

// Computed properties
const ecrituresFiltrees = computed(() => {
    return ecritures.value.filter(ecriture => {
        const matchRecherche = !filtres.value.recherche ||
            ecriture.numero?.toLowerCase().includes(filtres.value.recherche.toLowerCase()) ||
            ecriture.libelle?.toLowerCase().includes(filtres.value.recherche.toLowerCase()) ||
            ecriture.reference?.toLowerCase().includes(filtres.value.recherche.toLowerCase())

        const matchType = !filtres.value.type_ecriture || ecriture.type === filtres.value.type_ecriture
        const matchStatut = !filtres.value.statut || ecriture.statut === filtres.value.statut
        const matchPeriode = !filtres.value.periode || ecriture.date?.startsWith(filtres.value.periode)

        return matchRecherche && matchType && matchStatut && matchPeriode
    })
})

// Méthodes
onMounted(() => {
    chargerEcritures()
    chargerStatistiques()
})

async function chargerEcritures() {
    try {
        // Simulation de données pour l'exemple
        ecritures.value = [
            {
                id: 1,
                numero: 'EC-2024-001',
                date: '2024-01-15',
                libelle: 'Vente marchandises',
                reference: 'FACT-2024-001',
                type: 'vente',
                type_label: '📈 Vente',
                type_class: 'bg-green-100 text-green-800',
                debit: 150000,
                credit: 0,
                statut: 'validee',
                statut_label: '✅ Validée',
                statut_class: 'bg-green-100 text-green-800'
            },
            {
                id: 2,
                numero: 'EC-2024-002',
                date: '2024-01-15',
                libelle: 'TVA collectée',
                reference: 'FACT-2024-001',
                type: 'tva',
                type_label: '🏛️ TVA',
                type_class: 'bg-blue-100 text-blue-800',
                debit: 0,
                credit: 25000,
                statut: 'validee',
                statut_label: '✅ Validée',
                statut_class: 'bg-green-100 text-green-800'
            }
        ]
    } catch (error) {
        console.error('Erreur lors du chargement des écritures:', error)
    }
}

async function chargerStatistiques() {
    try {
        // Simulation de statistiques
        stats.value = {
            total: 2,
            validees: 2,
            en_attente: 0,
            montant_total: 175000
        }
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques:', error)
    }
}

function voirDetails(ecriture) {
    ecritureSelectionnee.value = ecriture
    showDetails.value = true
}

function editerEcriture(ecriture) {
    // Logique pour éditer une écriture
    console.log('Éditer écriture:', ecriture)
}

async function annulerEcriture(id) {
    if (confirm('Êtes-vous sûr de vouloir annuler cette écriture ?')) {
        try {
            // Logique pour annuler une écriture
            console.log('Annuler écriture:', id)
        } catch (error) {
            console.error('Erreur lors de l\'annulation:', error)
        }
    }
}

function reinitialiserFiltres() {
    Object.assign(filtres.value, {
        recherche: '',
        type_ecriture: '',
        statut: '',
        periode: ''
    })
}

function exportData() {
    console.log('Export des écritures comptables GesCom')
}

function formatDate(date) {
    if (!date) return '-'
    return new Date(date).toLocaleDateString('fr-FR')
}

function formatMontant(montant) {
    if (!montant) return '0 FCFA'
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XAF'
    }).format(montant)
}
</script>
