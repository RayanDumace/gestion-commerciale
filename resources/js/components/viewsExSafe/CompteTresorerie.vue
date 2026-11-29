<template>
    <div class="min-h-screen bg-gray-50">
        <!-- Header -->
        <div class="border-b bg-white shadow-sm">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between py-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Configuration des Comptes Comptables de Trésorerie</h1>
                        <p class="mt-1 text-sm text-gray-500">Gestion des numéros de comptes comptables par défaut pour la trésorerie</p>
                    </div>
                    <div class="flex items-center space-x-3">
                        <button
                            @click="openAddForm"
                            class="inline-flex items-center rounded-md border border-transparent bg-green-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:outline-none"
                        >
                            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                            </svg>
                            Nouveau Compte Comptable
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Message d'information (authentification désactivée temporairement) -->
        <div v-if="!isAuthenticated && !loading" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="border-l-4 border-blue-400 bg-blue-50 p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-blue-400" viewBox="0 0 20 20" fill="currentColor">
                            <path
                                fill-rule="evenodd"
                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                clip-rule="evenodd"
                            />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-blue-700">
                            <strong>Mode développement :</strong> L'authentification est temporairement désactivée. Vous pouvez tester le module de
                            gestion des comptes de trésorerie sans connexion.
                            <br />
                            <small class="text-blue-600"> 💡 Pour réactiver l'authentification, consultez le guide de réactivation. </small>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div v-else class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <!-- Filtres et Recherche -->
            <div class="rounded-lg bg-white p-6 shadow">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Recherche</label>
                        <input
                            v-model="filtres.search"
                            type="text"
                            placeholder="Code, libellé, type..."
                            class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Type de Compte</label>
                        <select
                            v-model="filtres.type"
                            class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                        >
                            <option value="">Tous les types</option>
                            <option v-for="type in typesTresorerie" :key="type.value" :value="type.value">{{ type.label }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Devise</label>
                        <select
                            v-model="filtres.devise"
                            class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                        >
                            <option value="">Toutes les devises</option>
                            <option v-for="devise in devisesList" :key="devise" :value="devise">{{ devise }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Statut</label>
                        <select
                            v-model="filtres.statut"
                            class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                        >
                            <option value="">Tous les statuts</option>
                            <option value="actif">Actif</option>
                            <option value="inactif">Inactif</option>
                        </select>
                    </div>
                </div>
                <div class="mt-4 flex items-center justify-between">
                    <button @click="appliquerFiltres" class="rounded-md bg-green-600 px-4 py-2 text-white hover:bg-green-700">
                        Appliquer les filtres
                    </button>
                    <button @click="reinitialiserFiltres" class="rounded-md bg-gray-500 px-4 py-2 text-white hover:bg-gray-600">Réinitialiser</button>
                </div>
            </div>

            <!-- Tableau des Comptes de Trésorerie -->
            <div class="overflow-hidden bg-white shadow sm:rounded-md">
                <div class="border-b border-gray-200 px-4 py-5 sm:px-6">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">Liste des Comptes Comptables de Trésorerie</h3>
                        <div class="flex items-center space-x-3">
                            <select v-model="exportType" class="rounded-md border border-gray-300 px-3 py-2 text-sm">
                                <option value="pdf">PDF</option>
                                <option value="csv">CSV</option>
                                <option value="txt">TXT</option>
                            </select>
                            <button @click="exportData" class="rounded-md bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
                                <svg class="mr-2 inline h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                    />
                                </svg>
                                Exporter
                            </button>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Code Comptable</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Libellé Comptable</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Type Trésorerie</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Classe Comptable</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Devise</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <tr v-for="compte in comptes" :key="compte.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium whitespace-nowrap text-gray-900">{{ compte.code_comptable }}</td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">{{ compte.libelle_comptable }}</td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-500">
                                    <span
                                        class="inline-flex rounded-full px-2 text-xs leading-5 font-semibold"
                                        :class="getTypeBadgeClass(compte.type_tresorerie)"
                                    >
                                        {{ getTypeLabel(compte.type_tresorerie) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-500">{{ compte.classe_comptable }}</td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-500">{{ compte.devise }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        :class="compte.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                        class="inline-flex rounded-full px-2 text-xs leading-5 font-semibold"
                                    >
                                        {{ compte.actif ? 'Actif' : 'Inactif' }}
                                    </span>
                                </td>
                                <td class="space-x-2 px-6 py-4 text-sm font-medium whitespace-nowrap">
                                    <button @click="viewCompte(compte)" class="text-blue-600 hover:text-blue-900">Voir</button>
                                    <button @click="editCompte(compte)" class="text-indigo-600 hover:text-indigo-900">Modifier</button>
                                    <button
                                        @click="toggleCompteStatus(compte)"
                                        :class="compte.actif ? 'text-orange-600 hover:text-orange-900' : 'text-green-600 hover:text-green-900'"
                                    >
                                        {{ compte.actif ? 'Désactiver' : 'Activer' }}
                                    </button>
                                    <button @click="confirmDelete(compte.id)" class="text-red-600 hover:text-red-900">Supprimer</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="pagination" class="flex items-center justify-between border-t border-gray-200 bg-white px-4 py-3 sm:px-6">
                    <div class="flex flex-1 justify-between sm:hidden">
                        <button
                            @click="previousPage"
                            :disabled="pagination.current_page === 1"
                            class="relative inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Précédent
                        </button>
                        <button
                            @click="nextPage"
                            :disabled="pagination.current_page === pagination.last_page"
                            class="relative ml-3 inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Suivant
                        </button>
                    </div>
                    <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm text-gray-700">
                                Affichage de <span class="font-medium">{{ pagination.from }}</span> à
                                <span class="font-medium">{{ pagination.to }}</span> sur
                                <span class="font-medium">{{ pagination.total }}</span> résultats
                            </p>
                        </div>
                        <div>
                            <nav class="relative z-0 inline-flex -space-x-px rounded-md shadow-sm">
                                <button
                                    @click="previousPage"
                                    :disabled="pagination.current_page === 1"
                                    class="relative inline-flex items-center rounded-l-md border border-gray-300 bg-white px-2 py-2 text-sm font-medium text-gray-500 hover:bg-gray-50"
                                >
                                    <span class="sr-only">Précédent</span>
                                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path
                                            fill-rule="evenodd"
                                            d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </button>
                                <button
                                    @click="nextPage"
                                    :disabled="pagination.current_page === pagination.last_page"
                                    class="relative inline-flex items-center rounded-r-md border border-gray-300 bg-white px-2 py-2 text-sm font-medium text-gray-500 hover:bg-gray-50"
                                >
                                    <span class="sr-only">Suivant</span>
                                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path
                                            fill-rule="evenodd"
                                            d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </button>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Formulaire Compte de Trésorerie -->
        <div v-if="showForm" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
            <div class="relative top-20 mx-auto w-11/12 rounded-md border bg-white p-5 shadow-lg md:w-3/4 lg:w-1/2">
                <div class="mt-3">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-medium text-gray-900">
                            {{ formMode === 'edit' ? 'Modifier' : 'Ajouter' }} un Compte Comptable de Trésorerie
                        </h3>
                        <button @click="closeForm" class="text-gray-400 hover:text-gray-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form @submit.prevent="submitForm" class="space-y-4">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Code Comptable *</label>
                                <input
                                    v-model="form.code_comptable"
                                    type="text"
                                    required
                                    maxlength="10"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                    placeholder="Ex: 512000"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Libellé Comptable *</label>
                                <input
                                    v-model="form.libelle_comptable"
                                    type="text"
                                    required
                                    maxlength="100"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                    placeholder="Ex: Banques"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Type Trésorerie *</label>
                                <select
                                    v-model="form.type_tresorerie"
                                    required
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                >
                                    <option value="">Sélectionner un type</option>
                                    <option v-for="type in typesTresorerie" :key="type.value" :value="type.value">{{ type.label }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Classe Comptable *</label>
                                <select
                                    v-model="form.classe_comptable"
                                    required
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                >
                                    <option value="">Sélectionner une classe</option>
                                    <option v-for="classe in classesComptables" :key="classe.value" :value="classe.value">{{ classe.label }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Devise *</label>
                                <select
                                    v-model="form.devise"
                                    required
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                >
                                    <option v-for="devise in devisesList" :key="devise" :value="devise">{{ devise }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Description</label>
                                <input
                                    v-model="form.description"
                                    type="text"
                                    maxlength="200"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                    placeholder="Description du compte comptable"
                                />
                            </div>
                        </div>

                        <div class="flex items-center">
                            <input
                                v-model="form.actif"
                                type="checkbox"
                                id="actif"
                                class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500"
                            />
                            <label for="actif" class="ml-2 block text-sm text-gray-900"> Compte actif </label>
                        </div>

                        <div class="flex justify-end space-x-3 pt-4">
                            <button
                                type="button"
                                @click="closeForm"
                                class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:outline-none"
                            >
                                Annuler
                            </button>
                            <button
                                type="submit"
                                class="rounded-md border border-transparent bg-green-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:outline-none"
                            >
                                {{ formMode === 'edit' ? 'Mettre à jour' : 'Enregistrer' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Confirmation Suppression -->
        <div v-if="compteToDelete" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
            <div class="relative top-20 mx-auto w-96 rounded-md border bg-white p-5 shadow-lg">
                <div class="mt-3 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-100">
                        <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.34 16.5c-.77.833.192 2.5 1.732 2.5z"
                            />
                        </svg>
                    </div>
                    <h3 class="mt-4 text-lg font-medium text-gray-900">Confirmer la suppression</h3>
                    <p class="mt-2 text-sm text-gray-500">
                        Êtes-vous sûr de vouloir supprimer ce compte comptable de trésorerie ? Cette action est irréversible.
                    </p>
                    <div class="mt-6 flex justify-center space-x-3">
                        <button
                            @click="compteToDelete = null"
                            class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Annuler
                        </button>
                        <button
                            @click="deleteCompte"
                            class="rounded-md border border-transparent bg-red-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-red-700"
                        >
                            Supprimer
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Détails Compte -->
        <div v-if="showDetails" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
            <div class="relative top-20 mx-auto w-11/12 rounded-md border bg-white p-5 shadow-lg md:w-3/4 lg:w-1/2">
                <div class="mt-3">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-medium text-gray-900">Détails du Compte Comptable de Trésorerie</h3>
                        <button @click="showDetails = false" class="text-gray-400 hover:text-gray-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div v-if="selectedCompte" class="space-y-4">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Code Comptable</label>
                                <p class="mt-1 text-sm text-gray-900">{{ selectedCompte.code_comptable }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Libellé Comptable</label>
                                <p class="mt-1 text-sm text-gray-900">{{ selectedCompte.libelle_comptable }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Type Trésorerie</label>
                                <span
                                    class="inline-flex rounded-full px-2 text-xs leading-5 font-semibold"
                                    :class="getTypeBadgeClass(selectedCompte.type_tresorerie)"
                                >
                                    {{ getTypeLabel(selectedCompte.type_tresorerie) }}
                                </span>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Classe Comptable</label>
                                <p class="mt-1 text-sm text-gray-900">{{ selectedCompte.classe_comptable }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Devise</label>
                                <p class="mt-1 text-sm text-gray-900">{{ selectedCompte.devise }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Statut</label>
                                <span
                                    :class="selectedCompte.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                    class="inline-flex rounded-full px-2 text-xs leading-5 font-semibold"
                                >
                                    {{ selectedCompte.actif ? 'Actif' : 'Inactif' }}
                                </span>
                            </div>
                        </div>

                        <div v-if="selectedCompte.description">
                            <label class="block text-sm font-medium text-gray-700">Description</label>
                            <p class="mt-1 text-sm text-gray-900">{{ selectedCompte.description }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { getDownloadUrl, redirectTo } from '@/utils/url';
import { onMounted, ref } from 'vue';

// État réactif
const comptes = ref<any[]>([]);
const showForm = ref(false);
const showDetails = ref(false);
const formMode = ref<'add' | 'edit'>('add');
const form = ref({
    id: null,
    code_comptable: '',
    libelle_comptable: '',
    type_tresorerie: '',
    classe_comptable: '',
    devise: 'FCFA',
    description: '',
    actif: true,
});
const compteToDelete = ref<number | null>(null);
const selectedCompte = ref<any>(null);
const exportType = ref('pdf');
const pagination = ref<any>(null);
const loading = ref(false);
const isAuthenticated = ref(false);
const authError = ref('');

// Filtres
const filtres = ref({
    search: '',
    type: '',
    devise: '',
    statut: '',
});

// Listes de référence
const typesTresorerie = ref<Array<{ value: string; label: string }>>([]);
const classesComptables = ref<Array<{ value: string; label: string }>>([]);

// Charger les données de référence depuis l'API
const loadReferenceData = async () => {
    try {
        // Charger les types de trésorerie
        const typesResponse = await axiosInstance.get('/comptes-comptables-tresorerie/types');

        // Vérifier la structure de la réponse et l'adapter si nécessaire
        let typesData = typesResponse.data;

        // Si la réponse a une structure {compte: {...}}, extraire les données
        if (typesData && typeof typesData === 'object' && typesData.compte) {
            typesData = typesData.compte;
        }

        // Vérifier si les données contiennent les informations attendues
        if (typesData && typeof typesData === 'object') {
            // Essayer de trouver les types dans différentes propriétés possibles
            if (typesData.types && Array.isArray(typesData.types)) {
                typesTresorerie.value = typesData.types;
            } else if (typesData.type_tresorerie && Array.isArray(typesData.type_tresorerie)) {
                typesTresorerie.value = typesData.type_tresorerie;
            } else {
                // Fallback vers les données statiques car l'API ne retourne pas les types
                console.warn("L'API ne retourne pas les types de trésorerie, utilisation des données statiques");
                typesTresorerie.value = [
                    { value: 'banque', label: 'Banque' },
                    { value: 'caisse', label: 'Caisse' },
                    { value: 'electronique', label: 'Électronique' },
                    { value: 'cheque', label: 'Chèque' },
                    { value: 'virement', label: 'Virement' },
                    { value: 'autre', label: 'Autre' },
                ];
            }
        } else {
            // Fallback vers les données statiques
            typesTresorerie.value = [
                { value: 'banque', label: 'Banque' },
                { value: 'caisse', label: 'Caisse' },
                { value: 'electronique', label: 'Électronique' },
                { value: 'cheque', label: 'Chèque' },
                { value: 'virement', label: 'Virement' },
                { value: 'autre', label: 'Autre' },
            ];
        }

        // Charger les classes comptables
        const classesResponse = await axiosInstance.get('/comptes-comptables-tresorerie/classes');

        // Vérifier la structure de la réponse et l'adapter si nécessaire
        let classesData = classesResponse.data;

        // Si la réponse a une structure {compte: {...}}, extraire les données
        if (classesData && typeof classesData === 'object' && classesData.compte) {
            classesData = classesData.compte;
        }

        // Vérifier si les données contiennent les informations attendues
        if (classesData && typeof classesData === 'object') {
            // Essayer de trouver les classes dans différentes propriétés possibles
            if (classesData.classes && Array.isArray(classesData.classes)) {
                classesComptables.value = classesData.classes;
            } else if (classesData.classe_comptable && Array.isArray(classesData.classe_comptable)) {
                classesComptables.value = classesData.classe_comptable;
            } else {
                // Fallback vers les données statiques car l'API ne retourne pas les classes
                console.warn("L'API ne retourne pas les classes comptables, utilisation des données statiques");
                classesComptables.value = [
                    { value: '5', label: 'Classe 5 - Comptes de trésorerie' },
                    { value: '512', label: '512 - Banques' },
                    { value: '53', label: '53 - Caisse' },
                    { value: '54', label: '54 - Chèques et valeurs à encaisser' },
                    { value: '58', label: '58 - Virements internes' },
                ];
            }
        } else {
            // Fallback vers les données statiques
            classesComptables.value = [
                { value: '5', label: 'Classe 5 - Comptes de trésorerie' },
                { value: '512', label: '512 - Banques' },
                { value: '53', label: '53 - Caisse' },
                { value: '54', label: '54 - Chèques et valeurs à encaisser' },
                { value: '58', label: '58 - Virements internes' },
            ];
        }
    } catch (error) {
        console.error('Erreur lors du chargement des données de référence:', error);

        // Fallback vers les données statiques en cas d'erreur
        typesTresorerie.value = [
            { value: 'banque', label: 'Banque' },
            { value: 'caisse', label: 'Caisse' },
            { value: 'electronique', label: 'Électronique' },
            { value: 'cheque', label: 'Chèque' },
            { value: 'virement', label: 'Virement' },
            { value: 'autre', label: 'Autre' },
        ];

        classesComptables.value = [
            { value: '5', label: 'Classe 5 - Comptes de trésorerie' },
            { value: '512', label: '512 - Banques' },
            { value: '53', label: '53 - Caisse' },
            { value: '54', label: '54 - Chèques et valeurs à encaisser' },
            { value: '58', label: '58 - Virements internes' },
        ];
    }
};

const devisesList = ['FCFA', 'EUR', 'USD', 'GBP'];

// Configuration Axios et authentification
const setupAxios = () => {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    if (token) {
        axiosInstance.defaults.headers.common['X-CSRF-TOKEN'] = token;
        axiosInstance.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
        axiosInstance.defaults.withCredentials = true;
    }

    axiosInstance.interceptors.response.use(
        (response) => response,
        (error) => {
            if (error.response?.status === 401) {
                isAuthenticated.value = false;
                authError.value = 'Session expirée. Redirection vers la connexion...';
                setTimeout(() => {
                    redirectTo('/login');
                }, 2000);
            }
            return Promise.reject(error);
        },
    );
};

// Vérifier l'authentification (désactivée temporairement en mode développement)
const checkAuthentication = async () => {
    // MODE DÉVELOPPEMENT : Authentification désactivée
    isAuthenticated.value = true;
    authError.value = '';
    return true;
};

// Méthodes
let derniereRequeteComptes = 0;

const loadComptes = async (page = 1) => {
    const identifiantRequete = ++derniereRequeteComptes;

    try {
        loading.value = true;
        const params = {
            page,
            ...filtres.value,
        };

        // Appel à l'API Laravel
        const response = await axiosInstance.get('/comptes-comptables-tresorerie', { params });

        if (identifiantRequete !== derniereRequeteComptes) {
            return;
        }

        if (response.data.data) {
            comptes.value = response.data.data;
            pagination.value = {
                current_page: response.data.current_page,
                last_page: response.data.last_page,
                from: response.data.from,
                to: response.data.to,
                total: response.data.total,
            };
        } else {
            comptes.value = response.data;
            pagination.value = null;
        }
    } catch (error: any) {
        if (identifiantRequete !== derniereRequeteComptes) {
            return;
        }
        console.error('Erreur lors du chargement des comptes:', error);

        // En cas d'erreur, utiliser des données fictives pour le développement
        if (error.response?.status === 401) {
            console.warn('Erreur 401 - Authentification requise en production');
        }

        // Fallback vers les données fictives
        const mockData = generateMockData();
        comptes.value = mockData;
        pagination.value = {
            current_page: 1,
            last_page: 1,
            from: 1,
            to: mockData.length,
            total: mockData.length,
        };
    } finally {
        if (identifiantRequete === derniereRequeteComptes) {
            loading.value = false;
        }
    }
};

// Générer des données fictives pour le développement
const generateMockData = () => {
    return [
        {
            id: 1,
            code_comptable: '512000',
            libelle_comptable: 'Banques',
            type_tresorerie: 'banque',
            classe_comptable: '512',
            devise: 'FCFA',
            description: 'Compte comptable par défaut pour les banques',
            actif: true,
        },
        {
            id: 2,
            code_comptable: '530000',
            libelle_comptable: 'Caisse',
            type_tresorerie: 'caisse',
            classe_comptable: '53',
            devise: 'FCFA',
            description: 'Compte comptable par défaut pour la caisse',
            actif: true,
        },
        {
            id: 3,
            code_comptable: '540000',
            libelle_comptable: 'Chèques et valeurs à encaisser',
            type_tresorerie: 'cheque',
            classe_comptable: '54',
            devise: 'FCFA',
            description: 'Compte comptable par défaut pour les chèques',
            actif: true,
        },
    ];
};

const openAddForm = () => {
    formMode.value = 'add';
    form.value = {
        id: null,
        code_comptable: '',
        libelle_comptable: '',
        type_tresorerie: '',
        classe_comptable: '',
        devise: 'FCFA',
        description: '',
        actif: true,
    };
    showForm.value = true;
};

const editCompte = (compte: any) => {
    formMode.value = 'edit';

    // Extraire les valeurs correctement pour éviter [object Object]
    form.value = {
        id: compte.id,
        code_comptable: compte.code_comptable || '',
        libelle_comptable: compte.libelle_comptable || '',
        type_tresorerie: compte.type_tresorerie || '',
        classe_comptable: compte.classe_comptable || '',
        devise: compte.devise || 'FCFA',
        description: compte.description || '',
        actif: compte.actif !== undefined ? compte.actif : true,
    };

    showForm.value = true;
};

const viewCompte = (compte: any) => {
    selectedCompte.value = compte;
    showDetails.value = true;
};

const closeForm = () => {
    showForm.value = false;
    form.value = {
        id: null,
        code_comptable: '',
        libelle_comptable: '',
        type_tresorerie: '',
        classe_comptable: '',
        devise: 'FCFA',
        description: '',
        actif: true,
    };
};

const submitForm = async () => {
    try {
        loading.value = true;

        if (formMode.value === 'add') {
            // Appel à l'API Laravel pour créer
            const { id, ...formData } = form.value;
            const response = await axiosInstance.post('/comptes-comptables-tresorerie', formData);

            if (response.data.success) {
                showForm.value = false;
                await loadComptes();
            }
        } else {
            // Appel à l'API Laravel pour modifier
            // IMPORTANT: Exclure l'ID du corps de la requête pour la validation
            const { id, ...formData } = form.value;
            await axiosInstance.put(`/comptes-comptables-tresorerie/${id}`, formData);

            showForm.value = false;
            await loadComptes();
        }
    } catch (error: any) {
        console.error('Erreur lors de la soumission:', error);

        if (error.response?.data?.errors) {
            // Gérer les erreurs de validation
            console.error('Erreurs de validation:', error.response.data.errors);

            // Afficher les erreurs de manière plus lisible
            if (typeof error.response.data.errors === 'object') {
                Object.entries(error.response.data.errors).forEach(([field, messages]) => {
                    if (Array.isArray(messages)) {
                        messages.forEach((message) => {
                            console.error(`Erreur ${field}:`, message);
                        });
                    } else {
                        console.error(`Erreur ${field}:`, messages);
                    }
                });
            }
        } else if (error.response?.data?.message) {
            console.error("Message d'erreur:", error.response.data.message);
        } else {
            console.error('Erreur inattendue:', error);
        }

        // Afficher une notification d'erreur à l'utilisateur avec plus de détails
        let errorMessage = 'Erreur lors de la soumission.\n\n';

        if (error.response?.data?.errors) {
            Object.entries(error.response.data.errors).forEach(([field, messages]) => {
                if (Array.isArray(messages)) {
                    messages.forEach((message) => {
                        errorMessage += `• ${field}: ${message}\n`;
                    });
                } else {
                    errorMessage += `• ${field}: ${messages}\n`;
                }
            });
        } else if (error.response?.data?.message) {
            errorMessage += error.response.data.message;
        } else {
            errorMessage += 'Erreur inattendue. Vérifiez les champs et réessayez.';
        }

        alert(errorMessage);
    } finally {
        loading.value = false;
    }
};

const confirmDelete = (id: number) => {
    compteToDelete.value = id;
};

const deleteCompte = async () => {
    if (compteToDelete.value !== null) {
        try {
            // Appel à l'API Laravel pour supprimer
            await axiosInstance.delete(`/comptes-comptables-tresorerie/${compteToDelete.value}`);

            compteToDelete.value = null;
            await loadComptes(); // Recharger la liste
        } catch (error) {
            console.error('Erreur lors de la suppression:', error);
        }
    }
};

const toggleCompteStatus = async (compte: any) => {
    try {
        // Appel à l'API Laravel pour basculer le statut
        const response = await axiosInstance.patch(`/comptes-comptables-tresorerie/${compte.id}/toggle-status`);

        if (response.data.success) {
            compte.actif = response.data.actif;
        }
    } catch (error) {
        console.error('Erreur lors du changement de statut:', error);
    }
};

const exportData = () => {
    // Appel à l'API Laravel pour l'export
    const params = new URLSearchParams();
    if (filtres.value.search) params.append('search', filtres.value.search);
    if (filtres.value.type) params.append('type', filtres.value.type);
    if (filtres.value.devise) params.append('devise', filtres.value.devise);
    if (filtres.value.statut) params.append('statut', filtres.value.statut);

    const url = getDownloadUrl(`/comptes-comptables-tresorerie/export?type=${exportType.value}&${params.toString()}`);
    window.open(url, '_blank');
};

const appliquerFiltres = () => {
    loadComptes(1);
};

const reinitialiserFiltres = () => {
    filtres.value = {
        search: '',
        type: '',
        devise: '',
        statut: '',
    };
    loadComptes(1);
};

const previousPage = () => {
    if (pagination.value && pagination.value.current_page > 1) {
        loadComptes(pagination.value.current_page - 1);
    }
};

const nextPage = () => {
    if (pagination.value && pagination.value.current_page < pagination.value.last_page) {
        loadComptes(pagination.value.current_page + 1);
    }
};

// Fonctions utilitaires
const getTypeLabel = (type: string) => {
    // Vérifier que typesTresorerie.value est un tableau
    if (!Array.isArray(typesTresorerie.value)) {
        console.warn("typesTresorerie.value n'est pas un tableau:", typesTresorerie.value);
        return type; // Retourner le type tel quel
    }

    const typeObj = typesTresorerie.value.find((t: any) => t.value === type);
    return typeObj ? typeObj.label : type;
};

const getTypeBadgeClass = (type: string) => {
    const classes = {
        caisse: 'bg-blue-100 text-blue-800',
        banque: 'bg-green-100 text-green-800',
        electronique: 'bg-purple-100 text-purple-800',
        cheque: 'bg-yellow-100 text-yellow-800',
        virement: 'bg-indigo-100 text-indigo-800',
        autre: 'bg-gray-100 text-gray-800',
    };
    return classes[type as keyof typeof classes] || 'bg-gray-100 text-gray-800';
};

const formatMontant = (montant: number) => {
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(montant);
};

// Cycle de vie
onMounted(async () => {
    setupAxios();
    isAuthenticated.value = true;
    await loadReferenceData(); // Charger les données de référence en premier
    await loadComptes(); // Puis charger les comptes
});
</script>

<style scoped>
/* Styles personnalisés si nécessaire */
</style>
