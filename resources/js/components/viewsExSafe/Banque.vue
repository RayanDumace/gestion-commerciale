<template>
    <div class="min-h-screen bg-gray-50">
        <!-- Header -->
        <div class="border-b bg-white shadow-sm">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between py-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Module Bancaire</h1>
                        <p class="mt-1 text-sm text-gray-500">Gestion complète des banques, comptes et opérations</p>
                    </div>
                    <div class="flex items-center space-x-3">
                        <button
                            @click="openAddForm"
                            class="inline-flex items-center rounded-md border border-transparent bg-green-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:outline-none"
                        >
                            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                            </svg>
                            Nouvelle Banque
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Message d'erreur d'authentification -->
        <div v-if="authError" class="border-l-4 border-red-400 bg-red-50 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                        <path
                            fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                            clip-rule="evenodd"
                        />
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-red-700">{{ authError }}</p>
                </div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="border-b bg-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <nav class="flex space-x-8">
                    <button
                        @click="activeTab = 'banques'"
                        :class="
                            activeTab === 'banques'
                                ? 'border-green-500 text-green-600'
                                : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
                        "
                        class="border-b-2 px-1 py-4 text-sm font-medium"
                    >
                        Banques
                    </button>
                    <button
                        @click="activeTab = 'comptes'"
                        :class="
                            activeTab === 'comptes'
                                ? 'border-green-500 text-green-600'
                                : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
                        "
                        class="border-b-2 px-1 py-4 text-sm font-medium"
                    >
                        Comptes Bancaires
                    </button>
                    <button
                        @click="activeTab = 'operations'"
                        :class="
                            activeTab === 'operations'
                                ? 'border-green-500 text-green-600'
                                : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
                        "
                        class="border-b-2 px-1 py-4 text-sm font-medium"
                    >
                        Opérations
                    </button>
                </nav>
            </div>
        </div>

        <!-- Indicateur de chargement -->
        <div v-if="loading && !isAuthenticated" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="flex items-center justify-center">
                <div class="h-8 w-8 animate-spin rounded-full border-b-2 border-green-600"></div>
                <span class="ml-2 text-gray-600">Vérification de l'authentification...</span>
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
                            <strong>Mode développement :</strong> L'authentification est temporairement désactivée. Vous pouvez tester le module
                            bancaire sans connexion.
                            <br />
                            <small class="text-blue-600"> 💡 Pour réactiver l'authentification, consultez le guide de réactivation. </small>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div v-else class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <!-- Banques Tab -->
            <div v-if="activeTab === 'banques'" class="space-y-6">
                <!-- Filtres et Recherche -->
                <div class="rounded-lg bg-white p-6 shadow">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Recherche</label>
                            <input
                                v-model="filtres.search"
                                type="text"
                                placeholder="Code, libellé, pays..."
                                class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                            />
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Pays</label>
                            <select
                                v-model="filtres.pays"
                                class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                            >
                                <option value="">Tous les pays</option>
                                <option v-for="pays in paysList" :key="pays" :value="pays">{{ pays }}</option>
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
                        <button @click="reinitialiserFiltres" class="rounded-md bg-gray-500 px-4 py-2 text-white hover:bg-gray-600">
                            Réinitialiser
                        </button>
                    </div>
                </div>

                <!-- Tableau des Banques -->
                <div class="overflow-hidden bg-white shadow sm:rounded-md">
                    <div class="border-b border-gray-200 px-4 py-5 sm:px-6">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg leading-6 font-medium text-gray-900">Liste des Banques</h3>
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
                                    <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Code</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Libellé</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Pays</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Devise</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Comptes</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                <tr v-for="banque in banques" :key="banque.id" class="hover:bg-gray-50">
                                    <td class="px-6 py-4 text-sm font-medium whitespace-nowrap text-gray-900">{{ banque.code }}</td>
                                    <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">{{ banque.libelle }}</td>
                                    <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-500">{{ banque.pays }}</td>
                                    <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-500">{{ banque.devise }}</td>
                                    <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-500">{{ banque.nombre_comptes || 0 }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span
                                            :class="banque.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                            class="inline-flex rounded-full px-2 text-xs leading-5 font-semibold"
                                        >
                                            {{ banque.actif ? 'Actif' : 'Inactif' }}
                                        </span>
                                    </td>
                                    <td class="space-x-2 px-6 py-4 text-sm font-medium whitespace-nowrap">
                                        <button @click="viewBanque(banque)" class="text-blue-600 hover:text-blue-900">Voir</button>
                                        <button @click="editBanque(banque)" class="text-indigo-600 hover:text-indigo-900">Modifier</button>
                                        <button
                                            @click="toggleBanqueStatus(banque)"
                                            :class="banque.actif ? 'text-orange-600 hover:text-orange-900' : 'text-green-600 hover:text-green-900'"
                                        >
                                            {{ banque.actif ? 'Désactiver' : 'Activer' }}
                                        </button>
                                        <button @click="confirmDelete(banque.id)" class="text-red-600 hover:text-red-900">Supprimer</button>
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

            <!-- Comptes Tab -->
            <div v-if="activeTab === 'comptes'" class="space-y-6">
                <div class="rounded-lg bg-white p-6 shadow">
                    <h3 class="mb-4 text-lg font-medium text-gray-900">Gestion des Comptes Bancaires</h3>
                    <p class="text-gray-600">Cette section sera développée pour la gestion des comptes bancaires.</p>
                </div>
            </div>

            <!-- Opérations Tab -->
            <div v-if="activeTab === 'operations'" class="space-y-6">
                <div class="rounded-lg bg-white p-6 shadow">
                    <h3 class="mb-4 text-lg font-medium text-gray-900">Gestion des Opérations Bancaires</h3>
                    <p class="text-gray-600">Cette section sera développée pour la gestion des opérations bancaires.</p>
                </div>
            </div>
        </div>

        <!-- Modal Formulaire Banque -->
        <div v-if="showForm" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
            <div class="relative top-20 mx-auto w-11/12 rounded-md border bg-white p-5 shadow-lg md:w-3/4 lg:w-1/2">
                <div class="mt-3">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-medium text-gray-900">{{ formMode === 'edit' ? 'Modifier' : 'Ajouter' }} une Banque</h3>
                        <button @click="closeForm" class="text-gray-400 hover:text-gray-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form @submit.prevent="submitForm" class="space-y-4">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Code *</label>
                                <input
                                    v-model="form.code"
                                    type="text"
                                    required
                                    maxlength="10"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                    placeholder="Ex: BFA001"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Libellé *</label>
                                <input
                                    v-model="form.libelle"
                                    type="text"
                                    required
                                    maxlength="100"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                    placeholder="Nom de la banque"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Code Journal *</label>
                                <input
                                    v-model="form.code_journal"
                                    type="text"
                                    required
                                    maxlength="20"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                    placeholder="Code du journal comptable"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Compte *</label>
                                <input
                                    v-model="form.compte"
                                    type="text"
                                    required
                                    maxlength="20"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                    placeholder="Numéro de compte"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Classe *</label>
                                <input
                                    v-model="form.classe"
                                    type="text"
                                    required
                                    maxlength="10"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                    placeholder="Classe comptable"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Pays *</label>
                                <select
                                    v-model="form.pays"
                                    required
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                >
                                    <option value="">Sélectionner un pays</option>
                                    <option v-for="pays in paysList" :key="pays" :value="pays">{{ pays }}</option>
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
                                <label class="mb-1 block text-sm font-medium text-gray-700">Téléphone</label>
                                <input
                                    v-model="form.telephone"
                                    type="tel"
                                    maxlength="20"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                    placeholder="Numéro de téléphone"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Email</label>
                                <input
                                    v-model="form.email"
                                    type="email"
                                    maxlength="100"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                    placeholder="Adresse email"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Adresse</label>
                            <textarea
                                v-model="form.adresse"
                                rows="2"
                                maxlength="255"
                                class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                placeholder="Adresse complète de la banque"
                            ></textarea>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Code SWIFT</label>
                                <input
                                    v-model="form.swift_code"
                                    type="text"
                                    maxlength="11"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                    placeholder="Code SWIFT/BIC"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Préfixe IBAN</label>
                                <input
                                    v-model="form.iban_prefix"
                                    type="text"
                                    maxlength="10"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                    placeholder="Préfixe IBAN"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Notes</label>
                            <textarea
                                v-model="form.notes"
                                rows="3"
                                maxlength="500"
                                class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                placeholder="Informations complémentaires"
                            ></textarea>
                        </div>

                        <div class="flex items-center">
                            <input
                                v-model="form.actif"
                                type="checkbox"
                                id="actif"
                                class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500"
                            />
                            <label for="actif" class="ml-2 block text-sm text-gray-900"> Banque active </label>
                        </div>

                        <div class="flex items-center">
                            <input
                                v-model="creerCompteDefaut"
                                type="checkbox"
                                id="creer_compte_defaut"
                                class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500"
                            />
                            <label for="creer_compte_defaut" class="ml-2 block text-sm text-gray-900"> Créer un compte bancaire par défaut </label>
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
        <div v-if="banqueToDelete" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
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
                    <p class="mt-2 text-sm text-gray-500">Êtes-vous sûr de vouloir supprimer cette banque ? Cette action est irréversible.</p>
                    <div class="mt-6 flex justify-center space-x-3">
                        <button
                            @click="banqueToDelete = null"
                            class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Annuler
                        </button>
                        <button
                            @click="deleteBanque"
                            class="rounded-md border border-transparent bg-red-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-red-700"
                        >
                            Supprimer
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Détails Banque -->
        <div v-if="showDetails" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
            <div class="relative top-20 mx-auto w-11/12 rounded-md border bg-white p-5 shadow-lg md:w-3/4 lg:w-1/2">
                <div class="mt-3">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-medium text-gray-900">Détails de la Banque</h3>
                        <button @click="showDetails = false" class="text-gray-400 hover:text-gray-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div v-if="selectedBanque" class="space-y-4">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Code</label>
                                <p class="mt-1 text-sm text-gray-900">{{ selectedBanque.code }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Libellé</label>
                                <p class="mt-1 text-sm text-gray-900">{{ selectedBanque.libelle }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Pays</label>
                                <p class="mt-1 text-sm text-gray-900">{{ selectedBanque.pays }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Devise</label>
                                <p class="mt-1 text-sm text-gray-900">{{ selectedBanque.devise }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Statut</label>
                                <span
                                    :class="selectedBanque.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                    class="inline-flex rounded-full px-2 text-xs leading-5 font-semibold"
                                >
                                    {{ selectedBanque.actif ? 'Actif' : 'Inactif' }}
                                </span>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Nombre de Comptes</label>
                                <p class="mt-1 text-sm text-gray-900">{{ selectedBanque.nombre_comptes || 0 }}</p>
                            </div>
                        </div>

                        <div v-if="selectedBanque.adresse">
                            <label class="block text-sm font-medium text-gray-700">Adresse</label>
                            <p class="mt-1 text-sm text-gray-900">{{ selectedBanque.adresse }}</p>
                        </div>

                        <div v-if="selectedBanque.notes">
                            <label class="block text-sm font-medium text-gray-700">Notes</label>
                            <p class="mt-1 text-sm text-gray-900">{{ selectedBanque.notes }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { useDataRefresh } from '@/composables/useDataRefresh';
import axiosInstance from '@/lib/axios';
import { getDownloadUrl, redirectTo } from '@/utils/url';
import { onMounted, ref } from 'vue';

// État réactif
const activeTab = ref('banques');
const banques = ref<any[]>([]);
const showForm = ref(false);
const showDetails = ref(false);
const formMode = ref<'add' | 'edit'>('add');
const form = ref({
    id: null,
    code: '',
    libelle: '',
    code_journal: '',
    compte: '',
    classe: '',
    adresse: '',
    telephone: '',
    email: '',
    swift_code: '',
    iban_prefix: '',
    pays: '',
    devise: 'FCFA',
    actif: true,
    notes: '',
});
const banqueToDelete = ref<number | null>(null);
const selectedBanque = ref<any>(null);
const exportType = ref('pdf');
const creerCompteDefaut = ref(false);
const pagination = ref<any>(null);
const loading = ref(false);
const isAuthenticated = ref(false);
const authError = ref('');

// Filtres
const filtres = ref({
    search: '',
    pays: '',
    devise: '',
    statut: '',
});

// Listes de référence
const paysList = ['Burkina Faso', "Côte d'Ivoire", 'Mali', 'Niger', 'Sénégal', 'Togo', 'Bénin', 'Guinée-Bissau'];

const devisesList = ['FCFA', 'EUR', 'USD', 'GBP'];

// Configuration Axios et authentification
const setupAxios = () => {
    // Récupérer le token CSRF
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    if (token) {
        axiosInstance.defaults.headers.common['X-CSRF-TOKEN'] = token;
        axiosInstance.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
        axiosInstance.defaults.withCredentials = true;
    }

    // Intercepteur pour gérer les erreurs d'authentification
    axiosInstance.interceptors.response.use(
        (response) => response,
        (error) => {
            if (error.response?.status === 401) {
                isAuthenticated.value = false;
                authError.value = 'Session expirée. Redirection vers la connexion...';
                // Redirection vers la page de connexion après un délai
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
    // TODO: Réactiver l'authentification en production
    isAuthenticated.value = true;
    authError.value = '';
    return true;

    /* CODE D'AUTHENTIFICATION ORIGINAL (à réactiver plus tard)
    try {
        // Vérifier si on a un token CSRF (indicateur d'authentification)
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        
        if (!token) {
            throw new Error('Token CSRF manquant');
        }
        
        // Test simple pour vérifier l'authentification
        await axiosInstance.get('/banques', {
            params: { page: 1 },
            timeout: 5000,
        });
        
        isAuthenticated.value = true;
        authError.value = '';
        return true;
    } catch (error: any) {
        isAuthenticated.value = false;
        if (error.response?.status === 401) {
            authError.value = 'Vous devez être connecté pour accéder à cette page.';
        } else if (error.code === 'ECONNABORTED') {
            authError.value = "Délai d'attente dépassé. Vérifiez votre connexion.";
        } else {
            authError.value = 'Erreur de connexion au serveur.';
        }
        return false;
    }
    */
};

// Méthodes
let derniereRequeteBanques = 0;

const loadBanques = async (page = 1) => {
    const identifiantRequete = ++derniereRequeteBanques;

    try {
        // MODE DÉVELOPPEMENT : Authentification désactivée
        // TODO: Réactiver la vérification d'authentification en production
        /*
        if (!isAuthenticated.value) {
            const authOk = await checkAuthentication();
            if (!authOk) {
                return;
            }
        }
        */

        loading.value = true;
        const params = {
            page,
            ...filtres.value,
        };

        const response = await axiosInstance.get('/banques', { params });

        if (identifiantRequete !== derniereRequeteBanques) {
            return;
        }

        if (response.data.data) {
            banques.value = response.data.data;
            pagination.value = {
                current_page: response.data.current_page,
                last_page: response.data.last_page,
                from: response.data.from,
                to: response.data.to,
                total: response.data.total,
            };
        } else {
            banques.value = response.data;
        }
    } catch (error: any) {
        console.error('Erreur lors du chargement des banques:', error);

        // MODE DÉVELOPPEMENT : Gestion d'erreur simplifiée
        if (error.response?.status === 401) {
            console.warn('Erreur 401 - Authentification requise en production');
            // En mode développement, on peut continuer avec des données fictives
            // TODO: Réactiver la gestion d'erreur d'authentification en production
        }
    } finally {
        if (identifiantRequete === derniereRequeteBanques) {
            loading.value = false;
        }
    }
};

const openAddForm = () => {
    formMode.value = 'add';
    form.value = {
        id: null,
        code: '',
        libelle: '',
        code_journal: '',
        compte: '',
        classe: '',
        adresse: '',
        telephone: '',
        email: '',
        swift_code: '',
        iban_prefix: '',
        pays: '',
        devise: 'FCFA',
        actif: true,
        notes: '',
    };
    creerCompteDefaut.value = false;
    showForm.value = true;
};

const editBanque = (banque: any) => {
    formMode.value = 'edit';
    form.value = { ...banque };
    creerCompteDefaut.value = false;
    showForm.value = true;
};

const viewBanque = (banque: any) => {
    selectedBanque.value = banque;
    showDetails.value = true;
};

const closeForm = () => {
    showForm.value = false;
    form.value = {
        id: null,
        code: '',
        libelle: '',
        code_journal: '',
        compte: '',
        classe: '',
        adresse: '',
        telephone: '',
        email: '',
        swift_code: '',
        iban_prefix: '',
        pays: '',
        devise: 'FCFA',
        actif: true,
        notes: '',
    };
};

const submitForm = async () => {
    try {
        loading.value = true;

        if (formMode.value === 'add') {
            const response = await axiosInstance.post('/banques', {
                ...form.value,
                creer_compte_defaut: creerCompteDefaut.value,
            });
            showForm.value = false;
            await loadBanques();
        } else {
            await axiosInstance.put(`/banques/${form.value.id}`, form.value);
            showForm.value = false;
            await loadBanques();
        }
    } catch (error: any) {
        console.error('Erreur lors de la soumission:', error);
        if (error.response?.data?.errors) {
            // Gérer les erreurs de validation
            console.error('Erreurs de validation:', error.response.data.errors);
        }
    } finally {
        loading.value = false;
    }
};

const confirmDelete = (id: number) => {
    banqueToDelete.value = id;
};

const deleteBanque = async () => {
    if (banqueToDelete.value !== null) {
        try {
            await axiosInstance.delete(`/banques/${banqueToDelete.value}`);
            banqueToDelete.value = null;
            await loadBanques();
        } catch (error) {
            console.error('Erreur lors de la suppression:', error);
        }
    }
};

const toggleBanqueStatus = async (banque: any) => {
    try {
        const response = await axiosInstance.patch(`/banques/${banque.id}/toggle-status`);
        banque.actif = response.data.actif;
    } catch (error) {
        console.error('Erreur lors du changement de statut:', error);
    }
};

const exportData = () => {
    const params = new URLSearchParams();
    params.append('type', exportType.value);
    if (filtres.value.search) params.append('search', filtres.value.search);
    if (filtres.value.pays) params.append('pays', filtres.value.pays);
    if (filtres.value.devise) params.append('devise', filtres.value.devise);
    if (filtres.value.statut) params.append('statut', filtres.value.statut);

    window.open(getDownloadUrl(`/banques/export?${params.toString()}`), '_blank');
};

const appliquerFiltres = () => {
    loadBanques(1);
};

const reinitialiserFiltres = () => {
    filtres.value = {
        search: '',
        pays: '',
        devise: '',
        statut: '',
    };
    loadBanques(1);
};

const previousPage = () => {
    if (pagination.value && pagination.value.current_page > 1) {
        loadBanques(pagination.value.current_page - 1);
    }
};

const nextPage = () => {
    if (pagination.value && pagination.value.current_page < pagination.value.last_page) {
        loadBanques(pagination.value.current_page + 1);
    }
};

// Cycle de vie
useDataRefresh(['banques', 'operations-bancaires', 'comptabilite', 'tresorerie'], async () => {
    await loadBanques(pagination.value?.current_page || 1);
});

onMounted(async () => {
    // MODE DÉVELOPPEMENT : Authentification désactivée
    setupAxios();

    // TODO: Réactiver l'authentification en production
    // await checkAuthentication();
    // if (isAuthenticated.value) {
    //     loadBanques();
    // }

    // En mode développement, charger directement les données
    isAuthenticated.value = true;
    loadBanques();
});
</script>

<style scoped>
/* Styles personnalisés si nécessaire */
</style>
