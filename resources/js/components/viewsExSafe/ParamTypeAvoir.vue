<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <div class="mb-6 rounded-lg border border-gray-200 bg-white p-6 shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-blue-700">📋 Configuration des Types d'Avoir</h1>
                    <p class="mt-1 text-gray-600">Gestion des types d'avoir et de leurs paramètres</p>
                </div>
                <div class="flex items-center gap-3">
                    <button
                        @click="exportData"
                        class="flex items-center gap-2 rounded-lg bg-blue-500 px-4 py-2 font-medium text-white shadow-lg transition-all duration-200 hover:bg-blue-600"
                    >
                        📊 Exporter
                    </button>
                    <button
                        @click="refreshData"
                        class="flex items-center gap-2 rounded-lg bg-green-500 px-4 py-2 font-medium text-white shadow-lg transition-all duration-200 hover:bg-green-600"
                    >
                        🔄 Actualiser
                    </button>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="rounded-lg border-l-4 border-blue-500 bg-white p-4 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-blue-100 p-2">
                        <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                            ></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Types</p>
                        <p class="text-2xl font-bold text-gray-900">{{ stats.totalTypes }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border-l-4 border-green-500 bg-white p-4 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-green-100 p-2">
                        <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                            ></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Actifs</p>
                        <p class="text-2xl font-bold text-gray-900">{{ stats.actifs }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border-l-4 border-yellow-500 bg-white p-4 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-yellow-100 p-2">
                        <svg class="h-6 w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                            ></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Avec Validation</p>
                        <p class="text-2xl font-bold text-gray-900">{{ stats.avecValidation }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border-l-4 border-purple-500 bg-white p-4 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-purple-100 p-2">
                        <svg class="h-6 w-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Utilisés</p>
                        <p class="text-2xl font-bold text-gray-900">{{ stats.utilises }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions principales -->
        <div class="mb-6 rounded-lg bg-white p-6 shadow">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-gray-800">⚙️ Gestion des Types d'Avoir</h2>
                <button
                    @click="ouvrirModalAjout"
                    class="flex items-center rounded-lg bg-blue-600 px-4 py-2 text-white transition-colors hover:bg-blue-700"
                >
                    <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    ➕ Ajouter un Type
                </button>
            </div>
        </div>

        <!-- Tableau des types d'avoir -->
        <div class="rounded-lg bg-white shadow">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Code</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Libellé</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Motif</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Validation</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Impact Comptable</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        <tr v-for="type in typesAvoir" :key="type.id" class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm font-medium whitespace-nowrap text-gray-900">
                                {{ type.code }}
                            </td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                {{ type.libelle }}
                            </td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                {{ type.motif }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getValidationClass(type.validation_requise)" class="rounded-full px-2 py-1 text-xs font-medium">
                                    {{ getValidationLabel(type.validation_requise) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                {{ type.impact_comptable }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getStatutClass(type.actif)" class="rounded-full px-2 py-1 text-xs font-medium">
                                    {{ getStatutLabel(type.actif) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                <div class="flex space-x-2">
                                    <button @click="editerType(type)" class="text-blue-600 hover:text-blue-900">✏️ Modifier</button>
                                    <button @click="voirDetails(type)" class="text-green-600 hover:text-green-900">👁️ Voir</button>
                                    <button
                                        @click="toggleStatut(type)"
                                        :class="type.actif ? 'text-red-600 hover:text-red-900' : 'text-green-600 hover:text-green-900'"
                                    >
                                        {{ type.actif ? '❌ Désactiver' : '✅ Activer' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Ajout/Modification -->
        <div v-if="modalOuvert" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
            <div class="relative top-20 mx-auto w-11/12 rounded-md border bg-white p-5 shadow-lg md:w-3/4 lg:w-1/2">
                <div class="mt-3">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900">
                            {{ modeEdition ? "✏️ Modifier le Type d'Avoir" : "➕ Ajouter un Type d'Avoir" }}
                        </h3>
                        <button @click="fermerModal" class="text-gray-400 hover:text-gray-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <form @submit.prevent="sauvegarderType" class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Code *</label>
                                <input
                                    v-model="form.code"
                                    type="text"
                                    required
                                    placeholder="RET"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Libellé *</label>
                                <input
                                    v-model="form.libelle"
                                    type="text"
                                    required
                                    placeholder="Retour article"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Motif *</label>
                            <textarea
                                v-model="form.motif"
                                required
                                rows="3"
                                placeholder="Description du motif d'avoir..."
                                class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                            ></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Validation Requise</label>
                                <select
                                    v-model="form.validation_requise"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                >
                                    <option value="aucune">Aucune validation</option>
                                    <option value="manager">Validation manager</option>
                                    <option value="comptable">Validation comptable</option>
                                    <option value="directeur">Validation directeur</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Impact Comptable</label>
                                <select
                                    v-model="form.impact_comptable"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                >
                                    <option value="vente">Débit Ventes</option>
                                    <option value="client">Débit Client</option>
                                    <option value="tva">Débit TVA</option>
                                    <option value="remise">Débit Remises</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Compte Comptable</label>
                                <input
                                    v-model="form.compte_comptable"
                                    type="text"
                                    placeholder="6070"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Limite Montant</label>
                                <input
                                    v-model="form.limite_montant"
                                    type="number"
                                    placeholder="0"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Observations</label>
                            <textarea
                                v-model="form.observations"
                                rows="2"
                                placeholder="Observations supplémentaires..."
                                class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                            ></textarea>
                        </div>

                        <div class="flex items-center">
                            <input
                                v-model="form.actif"
                                type="checkbox"
                                id="actif"
                                class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                            />
                            <label for="actif" class="ml-2 block text-sm text-gray-900"> Type actif </label>
                        </div>

                        <div class="mt-6 flex justify-end space-x-3">
                            <button
                                type="button"
                                @click="fermerModal"
                                class="rounded-md bg-gray-100 px-4 py-2 text-gray-600 transition-colors hover:bg-gray-200"
                            >
                                Annuler
                            </button>
                            <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-white transition-colors hover:bg-blue-700">
                                {{ modeEdition ? 'Modifier' : 'Ajouter' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Détails -->
        <div v-if="modalDetails" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
            <div class="relative top-20 mx-auto w-11/12 rounded-md border bg-white p-5 shadow-lg md:w-3/4 lg:w-1/2">
                <div class="mt-3">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900">📋 Détails du Type d'Avoir</h3>
                        <button @click="modalDetails = false" class="text-gray-400 hover:text-gray-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <div v-if="typeSelectionne" class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Code</label>
                                <p class="mt-1 text-sm text-gray-900">{{ typeSelectionne.code }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Libellé</label>
                                <p class="mt-1 text-sm text-gray-900">{{ typeSelectionne.libelle }}</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Motif</label>
                            <p class="mt-1 text-sm text-gray-900">{{ typeSelectionne.motif }}</p>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Validation Requise</label>
                                <span
                                    :class="getValidationClass(typeSelectionne.validation_requise)"
                                    class="rounded-full px-2 py-1 text-xs font-medium"
                                >
                                    {{ getValidationLabel(typeSelectionne.validation_requise) }}
                                </span>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Impact Comptable</label>
                                <p class="mt-1 text-sm text-gray-900">{{ typeSelectionne.impact_comptable }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Compte Comptable</label>
                                <p class="mt-1 text-sm text-gray-900">{{ typeSelectionne.compte_comptable }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Limite Montant</label>
                                <p class="mt-1 text-sm text-gray-900">{{ formatMontant(typeSelectionne.limite_montant) }}</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Observations</label>
                            <p class="mt-1 text-sm text-gray-900">{{ typeSelectionne.observations || 'Aucune observation' }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Statut</label>
                            <span :class="getStatutClass(typeSelectionne.actif)" class="rounded-full px-2 py-1 text-xs font-medium">
                                {{ getStatutLabel(typeSelectionne.actif) }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end space-x-3">
                        <button
                            @click="modalDetails = false"
                            class="rounded-md bg-gray-100 px-4 py-2 text-gray-600 transition-colors hover:bg-gray-200"
                        >
                            Fermer
                        </button>
                        <button
                            @click="editerType(typeSelectionne)"
                            class="rounded-md bg-blue-600 px-4 py-2 text-white transition-colors hover:bg-blue-700"
                        >
                            ✏️ Modifier
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { routeIdentifier } from '@/utils/uuidForeignKeys';
import { onMounted, reactive, ref } from 'vue';

// Types
interface TypeAvoir {
    id: number;
    code: string;
    libelle: string;
    motif: string;
    validation_requise: string;
    impact_comptable: string;
    compte_comptable?: string;
    limite_montant: number;
    observations?: string;
    actif: boolean;
    nombre_utilisation?: number;
}

// États réactifs
const typesAvoir = ref<TypeAvoir[]>([]);
const stats = reactive({
    totalTypes: 0,
    actifs: 0,
    avecValidation: 0,
    utilises: 0,
});

const modalOuvert = ref(false);
const modalDetails = ref(false);
const modeEdition = ref(false);
const typeSelectionne = ref<TypeAvoir | null>(null);

const form = reactive({
    id: null,
    code: '',
    libelle: '',
    motif: '',
    validation_requise: 'aucune',
    impact_comptable: 'vente',
    compte_comptable: '',
    limite_montant: 0,
    observations: '',
    actif: true,
});

// Méthodes
const chargerTypesAvoir = async () => {
    try {
        const response = await axiosInstance.get('/api/types-avoir');
        typesAvoir.value = response.data.data;

        // Calculer les statistiques
        stats.totalTypes = typesAvoir.value.length;
        stats.actifs = typesAvoir.value.filter((t) => t.actif).length;
        stats.avecValidation = typesAvoir.value.filter((t) => t.validation_requise !== 'aucune').length;
        stats.utilises = typesAvoir.value.filter((t) => (t.nombre_utilisation || 0) > 0).length;
    } catch (error) {
        console.error("Erreur lors du chargement des types d'avoir:", error);
    }
};

const ouvrirModalAjout = () => {
    modeEdition.value = false;
    reinitialiserForm();
    modalOuvert.value = true;
};

const editerType = (type: any) => {
    modeEdition.value = true;
    typeSelectionne.value = type;
    Object.assign(form, type);
    modalOuvert.value = true;
};

const voirDetails = (type: any) => {
    typeSelectionne.value = type;
    modalDetails.value = true;
};

const fermerModal = () => {
    modalOuvert.value = false;
    modalDetails.value = false;
    reinitialiserForm();
};

const reinitialiserForm = () => {
    Object.assign(form, {
        id: null,
        code: '',
        libelle: '',
        motif: '',
        validation_requise: 'aucune',
        impact_comptable: 'vente',
        compte_comptable: '',
        limite_montant: 0,
        observations: '',
        actif: true,
    });
};

const sauvegarderType = async () => {
    try {
        if (modeEdition.value) {
            await axiosInstance.put(`/api/types-avoir/${routeIdentifier(form)}`, form);
        } else {
            await axiosInstance.post('/api/types-avoir', form);
        }

        await chargerTypesAvoir();
        fermerModal();
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
    }
};

const toggleStatut = async (type: any) => {
    try {
        await axiosInstance.patch(`/api/types-avoir/${routeIdentifier(type)}/toggle-statut`);
        await chargerTypesAvoir();
    } catch (error) {
        console.error('Erreur lors du changement de statut:', error);
    }
};

const formatMontant = (montant: number) => {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XAF',
    }).format(montant || 0);
};

const getValidationClass = (validation: string) => {
    const classes: Record<string, string> = {
        aucune: 'bg-gray-100 text-gray-800',
        manager: 'bg-blue-100 text-blue-800',
        comptable: 'bg-green-100 text-green-800',
        directeur: 'bg-purple-100 text-purple-800',
    };
    return classes[validation] || 'bg-gray-100 text-gray-800';
};

const getValidationLabel = (validation: string) => {
    const labels: Record<string, string> = {
        aucune: 'Aucune validation',
        manager: 'Validation manager',
        comptable: 'Validation comptable',
        directeur: 'Validation directeur',
    };
    return labels[validation] || validation;
};

const getStatutClass = (actif: boolean) => {
    return actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
};

const getStatutLabel = (actif: boolean) => {
    return actif ? 'Actif' : 'Inactif';
};

// Initialisation
onMounted(() => {
    chargerTypesAvoir();
});

const exportData = () => {
    // Logique d'export des données
};

const refreshData = () => {
    chargerTypesAvoir();
};
</script>

<style scoped>
/* Styles personnalisés si nécessaire */
</style>
