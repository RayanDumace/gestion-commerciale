<template>
    <div class="min-h-screen bg-gray-50 py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <!-- En-tête -->
            <div class="mb-8">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Gestion des Taux de Précompte</h1>
                        <p class="mt-2 text-gray-600">Configurez et gérez les taux de précompte applicables à vos transactions</p>
                    </div>
                    <button
                        @click="openModal()"
                        class="flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-white transition-colors hover:bg-blue-700"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        Nouveau Taux
                    </button>
                </div>
            </div>

            <!-- Statistiques -->
            <div class="mb-8 grid grid-cols-1 gap-6 md:grid-cols-4">
                <div class="rounded-lg bg-white p-6 shadow">
                    <div class="flex items-center">
                        <div class="rounded-lg bg-blue-100 p-2">
                            <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"
                                ></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Total</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ statistiques.total }}</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg bg-white p-6 shadow">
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
                            <p class="text-2xl font-semibold text-gray-900">{{ statistiques.actifs }}</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg bg-white p-6 shadow">
                    <div class="flex items-center">
                        <div class="rounded-lg bg-red-100 p-2">
                            <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"
                                ></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Inactifs</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ statistiques.inactifs }}</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg bg-white p-6 shadow">
                    <div class="flex items-center">
                        <div class="rounded-lg bg-purple-100 p-2">
                            <svg class="h-6 w-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Types</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ statistiques.par_type.length }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filtres -->
            <div class="mb-6 rounded-lg bg-white shadow">
                <div class="border-b border-gray-200 p-6">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Type de Précompte</label>
                            <select
                                v-model="filtres.type"
                                @change="filtrer"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                            >
                                <option value="">Tous les types</option>
                                <option value="standard">Standard</option>
                                <option value="reduit">Réduit</option>
                                <option value="exonere">Exonéré</option>
                                <option value="special">Spécial</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Catégorie Client</label>
                            <select
                                v-model="filtres.categorie"
                                @change="filtrer"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                            >
                                <option value="">Toutes les catégories</option>
                                <option value="particulier">Particulier</option>
                                <option value="professionnel">Professionnel</option>
                                <option value="gros_client">Gros Client</option>
                                <option value="distributeur">Distributeur</option>
                                <option value="tous">Tous</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Statut</label>
                            <select
                                v-model="filtres.statut"
                                @change="filtrer"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                            >
                                <option value="">Tous les statuts</option>
                                <option value="actif">Actif</option>
                                <option value="inactif">Inactif</option>
                                <option value="expire">Expiré</option>
                                <option value="attente">En attente</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Recherche</label>
                            <input
                                v-model="filtres.recherche"
                                @input="filtrer"
                                type="text"
                                placeholder="Code, libellé..."
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tableau -->
            <div class="overflow-hidden rounded-lg bg-white shadow">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Code</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Libellé</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Taux (%)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Catégorie</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <tr v-for="taux in tauxFiltres" :key="taux.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-sm font-medium text-gray-900">{{ taux.code }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <div>
                                        <div class="text-sm font-medium text-gray-900">{{ taux.libelle }}</div>
                                        <div v-if="taux.description" class="text-sm text-gray-500">{{ taux.description }}</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-sm font-medium text-gray-900">{{ displayNumber(taux.taux_precompte) }}%</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="['inline-flex rounded-full px-2 py-1 text-xs font-semibold', taux.type_precompte_class]">
                                        {{ taux.type_precompte_label }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-sm text-gray-900">{{ taux.categorie_client_label }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="['inline-flex rounded-full px-2 py-1 text-xs font-semibold', taux.statut_class]">
                                        {{ taux.statut }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                    <div class="flex items-center space-x-2">
                                        <button @click="editTaux(taux)" class="text-blue-600 transition-colors hover:text-blue-900">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                                ></path>
                                            </svg>
                                        </button>
                                        <button
                                            @click="toggleStatut(taux)"
                                            :class="taux.actif ? 'text-red-600 hover:text-red-900' : 'text-green-600 hover:text-green-900'"
                                            class="transition-colors"
                                        >
                                            <svg v-if="taux.actif" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636m12.728 12.728L18.364 5.636M5.636 18.364l12.728-12.728"
                                                ></path>
                                            </svg>
                                            <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                                ></path>
                                            </svg>
                                        </button>
                                        <button @click="deleteTaux(taux)" class="text-red-600 transition-colors hover:text-red-900">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                                ></path>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="tauxFiltres.length === 0" class="py-12 text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                        ></path>
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">Aucun taux de précompte trouvé</h3>
                    <p class="mt-1 text-sm text-gray-500">Commencez par créer un nouveau taux de précompte.</p>
                </div>
            </div>
        </div>

        <!-- Modal -->
        <div v-if="showModal" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
            <div class="relative top-20 mx-auto w-11/12 rounded-md border bg-white p-5 shadow-lg md:w-3/4 lg:w-1/2">
                <div class="mt-3">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-medium text-gray-900">{{ editingTaux ? 'Modifier' : 'Nouveau' }} Taux de Précompte</h3>
                        <button @click="closeModal" class="text-gray-400 hover:text-gray-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <form @submit.prevent="saveTaux" class="space-y-6">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Code *</label>
                                <div class="flex">
                                    <input
                                        v-model="form.code"
                                        type="text"
                                        required
                                        class="flex-1 rounded-l-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                        :disabled="editingTaux"
                                    />
                                    <button
                                        v-if="!editingTaux"
                                        @click="genererCode"
                                        type="button"
                                        class="rounded-r-lg border border-l-0 border-gray-300 bg-gray-100 px-3 py-2 transition-colors hover:bg-gray-200"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                            ></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Taux (%) *</label>
                                <input
                                    v-model="form.taux_precompte"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    max="100"
                                    required
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Libellé *</label>
                            <input
                                v-model="form.libelle"
                                type="text"
                                required
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Description</label>
                            <textarea
                                v-model="form.description"
                                rows="3"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                            ></textarea>
                        </div>

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Type de Précompte *</label>
                                <select
                                    v-model="form.type_precompte"
                                    required
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                >
                                    <option value="standard">Standard</option>
                                    <option value="reduit">Réduit</option>
                                    <option value="exonere">Exonéré</option>
                                    <option value="special">Spécial</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Catégorie Client *</label>
                                <select
                                    v-model="form.categorie_client"
                                    required
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                >
                                    <option value="particulier">Particulier</option>
                                    <option value="professionnel">Professionnel</option>
                                    <option value="gros_client">Gros Client</option>
                                    <option value="distributeur">Distributeur</option>
                                    <option value="tous">Tous</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Montant Minimum (FCFA)</label>
                                <input
                                    v-model="form.montant_minimum"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Montant Maximum (FCFA)</label>
                                <input
                                    v-model="form.montant_maximum"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Date de Début</label>
                                <input
                                    v-model="form.date_debut"
                                    type="date"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Date de Fin</label>
                                <input
                                    v-model="form.date_fin"
                                    type="date"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Compte Comptable</label>
                            <input
                                v-model="form.compte_comptable"
                                type="text"
                                maxlength="20"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Notes</label>
                            <textarea
                                v-model="form.notes"
                                rows="3"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                            ></textarea>
                        </div>

                        <div class="flex items-center">
                            <input v-model="form.actif" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500" />
                            <label class="ml-2 block text-sm text-gray-900">Actif</label>
                        </div>

                        <div class="flex justify-end space-x-3 pt-4">
                            <button
                                type="button"
                                @click="closeModal"
                                class="rounded-lg border border-gray-300 px-4 py-2 text-gray-700 transition-colors hover:bg-gray-50"
                            >
                                Annuler
                            </button>
                            <button
                                type="submit"
                                :disabled="loading"
                                class="rounded-lg bg-blue-600 px-4 py-2 text-white transition-colors hover:bg-blue-700 disabled:opacity-50"
                            >
                                <span v-if="loading">Enregistrement...</span>
                                <span v-else>{{ editingTaux ? 'Mettre à jour' : 'Créer' }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal de confirmation de suppression -->
        <div v-if="showDeleteModal" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
            <div class="relative top-20 mx-auto w-96 rounded-md border bg-white p-5 shadow-lg">
                <div class="mt-3 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-100">
                        <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"
                            ></path>
                        </svg>
                    </div>
                    <h3 class="mt-4 text-lg font-medium text-gray-900">Confirmer la suppression</h3>
                    <div class="mt-2 px-7 py-3">
                        <p class="text-sm text-gray-500">
                            Êtes-vous sûr de vouloir supprimer le taux de précompte "{{ tauxToDelete?.libelle }}" ? Cette action est irréversible.
                        </p>
                    </div>
                    <div class="mt-4 flex justify-center space-x-3">
                        <button
                            @click="showDeleteModal = false"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-gray-700 transition-colors hover:bg-gray-50"
                        >
                            Annuler
                        </button>
                        <button
                            @click="confirmDelete"
                            :disabled="loading"
                            class="rounded-lg bg-red-600 px-4 py-2 text-white transition-colors hover:bg-red-700 disabled:opacity-50"
                        >
                            <span v-if="loading">Suppression...</span>
                            <span v-else>Supprimer</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { routeIdentifier } from '@/utils/uuidForeignKeys';
import { computed, onMounted, ref } from 'vue';

export default {
    name: 'TauxPrecompte',
    setup() {
        const tauxPrecomptes = ref([]);
        const statistiques = ref({
            total: 0,
            actifs: 0,
            inactifs: 0,
            par_type: [],
        });
        const showModal = ref(false);
        const showDeleteModal = ref(false);
        const editingTaux = ref(null);
        const tauxToDelete = ref(null);
        const loading = ref(false);

        const filtres = ref({
            type: '',
            categorie: '',
            statut: '',
            recherche: '',
        });

        const form = ref({
            code: '',
            libelle: '',
            description: '',
            taux_precompte: '',
            type_precompte: 'standard',
            categorie_client: 'tous',
            montant_minimum: '',
            montant_maximum: '',
            date_debut: '',
            date_fin: '',
            compte_comptable: '',
            notes: '',
            actif: true,
        });

        const tauxFiltres = computed(() => {
            let filtered = tauxPrecomptes.value;

            if (filtres.value.type) {
                filtered = filtered.filter((t) => t.type_precompte === filtres.value.type);
            }

            if (filtres.value.categorie) {
                filtered = filtered.filter((t) => t.categorie_client === filtres.value.categorie);
            }

            if (filtres.value.statut) {
                filtered = filtered.filter((t) => {
                    if (filtres.value.statut === 'actif') return t.actif && t.statut === '🟢 Actif';
                    if (filtres.value.statut === 'inactif') return !t.actif;
                    if (filtres.value.statut === 'expire') return t.statut === '⏰ Expiré';
                    if (filtres.value.statut === 'attente') return t.statut === '⏳ En attente';
                    return true;
                });
            }

            if (filtres.value.recherche) {
                const search = filtres.value.recherche.toLowerCase();
                filtered = filtered.filter(
                    (t) =>
                        t.code.toLowerCase().includes(search) ||
                        t.libelle.toLowerCase().includes(search) ||
                        t.description?.toLowerCase().includes(search),
                );
            }

            return filtered;
        });

        const loadTauxPrecomptes = async () => {
            try {
                const response = await axiosInstance.get('/taux-precomptes');
                tauxPrecomptes.value = response.data.data;
            } catch (error) {
                console.error('Erreur lors du chargement des taux de précompte:', error);
            }
        };

        const loadStatistiques = async () => {
            try {
                const response = await axiosInstance.get('/taux-precomptes/statistiques');
                statistiques.value = response.data;
            } catch (error) {
                console.error('Erreur lors du chargement des statistiques:', error);
            }
        };

        const openModal = (taux = null) => {
            editingTaux.value = taux;
            if (taux) {
                form.value = { ...taux };
            } else {
                resetForm();
            }
            showModal.value = true;
        };

        const closeModal = () => {
            showModal.value = false;
            editingTaux.value = null;
            resetForm();
        };

        const resetForm = () => {
            form.value = {
                code: '',
                libelle: '',
                description: '',
                taux_precompte: '',
                type_precompte: 'standard',
                categorie_client: 'tous',
                montant_minimum: '',
                montant_maximum: '',
                date_debut: '',
                date_fin: '',
                compte_comptable: '',
                notes: '',
                actif: true,
            };
        };

        const genererCode = async () => {
            try {
                const response = await axiosInstance.post('/taux-precomptes/generer-code');
                form.value.code = response.data.code;
            } catch (error) {
                console.error('Erreur lors de la génération du code:', error);
            }
        };

        const saveTaux = async () => {
            loading.value = true;
            try {
                if (editingTaux.value) {
                    await axiosInstance.put(`/taux-precomptes/${routeIdentifier(editingTaux.value)}`, form.value);
                } else {
                    await axiosInstance.post('/taux-precomptes', form.value);
                }

                await loadTauxPrecomptes();
                await loadStatistiques();
                closeModal();
            } catch (error) {
                console.error('Erreur lors de la sauvegarde:', error);
            } finally {
                loading.value = false;
            }
        };

        const editTaux = (taux) => {
            openModal(taux);
        };

        const deleteTaux = (taux) => {
            tauxToDelete.value = taux;
            showDeleteModal.value = true;
        };

        const confirmDelete = async () => {
            loading.value = true;
            try {
                await axiosInstance.delete(`/taux-precomptes/${routeIdentifier(tauxToDelete.value)}`);
                await loadTauxPrecomptes();
                await loadStatistiques();
                showDeleteModal.value = false;
                tauxToDelete.value = null;
            } catch (error) {
                console.error('Erreur lors de la suppression:', error);
            } finally {
                loading.value = false;
            }
        };

        const toggleStatut = async (taux) => {
            try {
                await axiosInstance.patch(`/taux-precomptes/${routeIdentifier(taux)}/toggle-statut`);
                await loadTauxPrecomptes();
                await loadStatistiques();
            } catch (error) {
                console.error('Erreur lors du changement de statut:', error);
            }
        };

        const filtrer = () => {
            // Les filtres sont appliqués automatiquement via computed
        };

        onMounted(() => {
            loadTauxPrecomptes();
            loadStatistiques();
        });

        return {
            displayNumber,
            tauxPrecomptes,
            statistiques,
            showModal,
            showDeleteModal,
            editingTaux,
            tauxToDelete,
            loading,
            filtres,
            form,
            tauxFiltres,
            openModal,
            closeModal,
            genererCode,
            saveTaux,
            editTaux,
            deleteTaux,
            confirmDelete,
            toggleStatut,
            filtrer,
        };
    },
};
</script>
