<template>
    <div class="space-y-6">
        <!-- En-tête -->
        <div class="mb-6 rounded-lg border border-gray-200 bg-white p-6 shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-3xl font-bold text-blue-700">📊 Écritures Comptables GesCom</h2>
                    <p class="mt-1 text-gray-600">Gestion et suivi des écritures comptables du module GesCom</p>
                </div>
                <div class="flex items-center gap-3">
                    <button
                        @click="exportData"
                        class="flex items-center gap-2 rounded-lg bg-blue-500 px-4 py-2 font-medium text-white shadow-lg transition-all duration-200 hover:bg-blue-600"
                    >
                        📊 Exporter
                    </button>
                    <button
                        @click="showAdd = true"
                        class="flex items-center gap-2 rounded-lg bg-green-500 px-6 py-3 font-medium text-white shadow-lg transition-all duration-200 hover:bg-green-600"
                    >
                        ➕ Nouvelle Écriture
                    </button>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-4">
            <div class="rounded-lg border-l-4 border-blue-400 bg-blue-50 p-4">
                <div class="flex items-center">
                    <div class="rounded-lg bg-blue-100 p-2">
                        <span class="text-xl text-blue-600">📊</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-blue-600">Total Écritures</p>
                        <p class="text-2xl font-bold text-blue-900">{{ stats.total || 0 }}</p>
                    </div>
                </div>
            </div>
            <div class="rounded-lg border-l-4 border-green-400 bg-green-50 p-4">
                <div class="flex items-center">
                    <div class="rounded-lg bg-green-100 p-2">
                        <span class="text-xl text-green-600">✅</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-green-600">Validées</p>
                        <p class="text-2xl font-bold text-green-900">{{ stats.validees || 0 }}</p>
                    </div>
                </div>
            </div>
            <div class="rounded-lg border-l-4 border-yellow-400 bg-yellow-50 p-4">
                <div class="flex items-center">
                    <div class="rounded-lg bg-yellow-100 p-2">
                        <span class="text-xl text-yellow-600">⏳</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-yellow-600">En attente</p>
                        <p class="text-2xl font-bold text-yellow-900">{{ stats.en_attente || 0 }}</p>
                    </div>
                </div>
            </div>
            <div class="rounded-lg border-l-4 border-purple-400 bg-purple-50 p-4">
                <div class="flex items-center">
                    <div class="rounded-lg bg-purple-100 p-2">
                        <span class="text-xl text-purple-600">💰</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-purple-600">Montant Total</p>
                        <p class="text-2xl font-bold text-purple-900">{{ formatMontant(stats.montant_total || 0) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mb-6 rounded-lg border bg-white p-6 shadow">
            <h3 class="mb-4 text-lg font-semibold text-gray-800">🔍 Filtres de Recherche</h3>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Recherche</label>
                    <input
                        v-model="filtres.recherche"
                        placeholder="Numéro, libellé, compte..."
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                    />
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Type</label>
                    <select
                        v-model="filtres.type_ecriture"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Tous les types</option>
                        <option value="vente">📈 Vente</option>
                        <option value="achat">📉 Achat</option>
                        <option value="reglement">💳 Règlement</option>
                        <option value="remise">💰 Remise</option>
                        <option value="tva">🏛️ TVA</option>
                    </select>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Statut</label>
                    <select
                        v-model="filtres.statut"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Tous les statuts</option>
                        <option value="validee">✅ Validée</option>
                        <option value="en_attente">⏳ En attente</option>
                        <option value="annulee">❌ Annulée</option>
                    </select>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Période</label>
                    <input
                        v-model="filtres.periode"
                        type="month"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                    />
                </div>
            </div>
            <div class="mt-4 flex justify-end">
                <button
                    @click="reinitialiserFiltres"
                    class="rounded-lg bg-gray-500 px-4 py-2 text-white transition-all duration-200 hover:bg-gray-600"
                >
                    🔄 Réinitialiser
                </button>
            </div>
        </div>

        <!-- Tableau -->
        <div class="overflow-hidden rounded-lg border bg-white shadow">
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
                            <span :class="['inline-flex rounded-full px-2 py-1 text-xs font-semibold', ecriture.type_class]">
                                {{ ecriture.type_label }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium text-red-600">{{ formatMontant(ecriture.debit) }}</td>
                        <td class="px-4 py-3 text-sm font-medium text-green-600">{{ formatMontant(ecriture.credit) }}</td>
                        <td class="px-4 py-3">
                            <span :class="['inline-flex rounded-full px-2 py-1 text-xs font-semibold', ecriture.statut_class]">
                                {{ ecriture.statut_label }}
                            </span>
                        </td>
                        <td class="space-x-2 px-4 py-3 text-sm font-medium">
                            <button @click="voirDetails(ecriture)" class="text-blue-600 hover:text-blue-900">👁️ Voir</button>
                            <button @click="editerEcriture(ecriture)" class="text-green-600 hover:text-green-900">✏️ Modifier</button>
                            <button @click="annulerEcriture(ecriture.id)" class="text-red-600 hover:text-red-900">❌ Annuler</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal de détails -->
        <div v-if="showDetails" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-lg bg-white shadow-xl">
                <div class="border-b p-6">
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
                                <span :class="['inline-flex rounded-full px-2 py-1 text-xs font-semibold', ecritureSelectionnee.type_class]">
                                    {{ ecritureSelectionnee.type_label }}
                                </span>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Débit</label>
                                <p class="text-lg font-semibold text-red-600">{{ formatMontant(ecritureSelectionnee.debit) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Crédit</label>
                                <p class="text-lg font-semibold text-green-600">{{ formatMontant(ecritureSelectionnee.credit) }}</p>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Statut</label>
                            <span :class="['inline-flex rounded-full px-2 py-1 text-xs font-semibold', ecritureSelectionnee.statut_class]">
                                {{ ecritureSelectionnee.statut_label }}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="border-t p-6">
                    <button @click="showDetails = false" class="rounded-md bg-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-400">Fermer</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';

// Références réactives
const ecritures = ref([]);
const stats = ref({});
const showDetails = ref(false);
const ecritureSelectionnee = ref(null);
const filtres = ref({
    recherche: '',
    type_ecriture: '',
    statut: '',
    periode: '',
});

// Computed properties
const ecrituresFiltrees = computed(() => {
    return ecritures.value.filter((ecriture) => {
        const matchRecherche =
            !filtres.value.recherche ||
            ecriture.numero?.toLowerCase().includes(filtres.value.recherche.toLowerCase()) ||
            ecriture.libelle?.toLowerCase().includes(filtres.value.recherche.toLowerCase()) ||
            ecriture.reference?.toLowerCase().includes(filtres.value.recherche.toLowerCase());

        const matchType = !filtres.value.type_ecriture || ecriture.type === filtres.value.type_ecriture;
        const matchStatut = !filtres.value.statut || ecriture.statut === filtres.value.statut;
        const matchPeriode = !filtres.value.periode || ecriture.date?.startsWith(filtres.value.periode);

        return matchRecherche && matchType && matchStatut && matchPeriode;
    });
});

// Méthodes
onMounted(() => {
    chargerEcritures();
    chargerStatistiques();
});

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
                statut_class: 'bg-green-100 text-green-800',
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
                statut_class: 'bg-green-100 text-green-800',
            },
        ];
    } catch (error) {
        console.error('Erreur lors du chargement des écritures:', error);
    }
}

async function chargerStatistiques() {
    try {
        // Simulation de statistiques
        stats.value = {
            total: 2,
            validees: 2,
            en_attente: 0,
            montant_total: 175000,
        };
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques:', error);
    }
}

function voirDetails(ecriture) {
    ecritureSelectionnee.value = ecriture;
    showDetails.value = true;
}

function editerEcriture(ecriture) {
    // Logique pour éditer une écriture
}

async function annulerEcriture(id) {
    if (confirm('Êtes-vous sûr de vouloir annuler cette écriture ?')) {
        try {
            // Logique pour annuler une écriture
        } catch (error) {
            console.error("Erreur lors de l'annulation:", error);
        }
    }
}

function reinitialiserFiltres() {
    Object.assign(filtres.value, {
        recherche: '',
        type_ecriture: '',
        statut: '',
        periode: '',
    });
}

function exportData() {}

function formatDate(date) {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('fr-FR');
}

function formatMontant(montant) {
    if (!montant) return '0 FCFA';
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XAF',
    }).format(montant);
}
</script>
