<template>
    <div class="space-y-6">
        <!-- Toast de notification -->
        <Transition name="toast">
            <div
                v-if="toast.show"
                :class="[
                    'fixed top-4 right-4 z-50 max-w-md transform rounded-lg p-4 shadow-xl transition-all duration-300',
                    toast.type === 'success'
                        ? 'border-l-4 border-green-400 bg-gradient-to-r from-green-500 to-green-600 text-white'
                        : toast.type === 'error'
                          ? 'border-l-4 border-red-400 bg-gradient-to-r from-red-500 to-red-600 text-white'
                          : 'border-l-4 border-blue-400 bg-gradient-to-r from-blue-500 to-blue-600 text-white',
                ]"
                @click="hideToast"
            >
                <div class="flex items-center justify-between">
                    <div class="flex flex-1 items-center">
                        <span class="mr-3 text-xl">
                            {{ toast.type === 'success' ? '✅' : toast.type === 'error' ? '❌' : 'ℹ️' }}
                        </span>
                        <span class="text-sm font-medium whitespace-pre-line">{{ toast.message }}</span>
                    </div>
                    <button @click.stop="hideToast" class="ml-4 text-white transition-colors duration-200 hover:text-gray-200">
                        <span class="text-lg font-bold">×</span>
                    </button>
                </div>
                <!-- Barre de progression -->
                <div class="bg-opacity-30 mt-2 h-1 overflow-hidden rounded-full bg-white">
                    <div class="h-full bg-white transition-all duration-3000 ease-linear" :style="{ width: toast.progress + '%' }"></div>
                </div>
            </div>
        </Transition>

        <!-- En-tête avec statistiques -->
        <div class="rounded-lg bg-white p-6 shadow">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Gestion des Agences ERP</h1>
                    <p class="mt-2 text-gray-600">Gestion complète des agences, succursales et entrepôts</p>
                </div>
                <div class="flex space-x-3">
                    <button
                        @click="
                            initForm();
                            showAdd = true;
                        "
                        class="flex items-center rounded-lg bg-green-600 px-6 py-3 text-white shadow-lg transition hover:bg-green-700"
                    >
                        <span class="mr-2">➕</span> Nouvelle Agence
                    </button>
                    <div class="relative">
                        <button
                            @click="showExportMenu = !showExportMenu"
                            class="flex items-center rounded-lg bg-orange-500 px-6 py-3 text-white shadow-lg transition hover:bg-orange-600"
                        >
                            <span class="mr-2">📄</span> Exporter
                        </button>
                        <div v-if="showExportMenu" class="absolute right-0 z-50 mt-2 min-w-48 rounded-lg border bg-white shadow-lg">
                            <div class="border-b p-2">
                                <h4 class="font-semibold text-gray-700">Format d'export</h4>
                            </div>
                            <ul>
                                <li @click="exportData('pdf')" class="flex cursor-pointer items-center px-4 py-3 hover:bg-orange-50">
                                    <span class="mr-2">📋</span> PDF Complet
                                </li>
                                <li @click="exportData('csv')" class="flex cursor-pointer items-center px-4 py-3 hover:bg-orange-50">
                                    <span class="mr-2">📊</span> CSV Données
                                </li>
                                <li @click="exportData('txt')" class="flex cursor-pointer items-center px-4 py-3 hover:bg-orange-50">
                                    <span class="mr-2">📝</span> TXT Simple
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistiques globales -->
            <div class="mb-6 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                    <div class="flex items-center">
                        <div class="rounded-lg bg-blue-500 p-2">
                            <span class="text-xl text-white">🏢</span>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-blue-600">Total Agences</p>
                            <p class="text-2xl font-bold text-blue-900">{{ statistiques.total_agences || 0 }}</p>
                        </div>
                    </div>
                </div>
                <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                    <div class="flex items-center">
                        <div class="rounded-lg bg-green-500 p-2">
                            <span class="text-xl text-white">💰</span>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-green-600">CA Total</p>
                            <p class="text-2xl font-bold text-green-900">{{ formatCurrency(statistiques.chiffre_affaires_total || 0) }}</p>
                        </div>
                    </div>
                </div>
                <div class="rounded-lg border border-purple-200 bg-purple-50 p-4">
                    <div class="flex items-center">
                        <div class="rounded-lg bg-purple-500 p-2">
                            <span class="text-xl text-white">👥</span>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-purple-600">Vendeurs</p>
                            <p class="text-2xl font-bold text-purple-900">{{ statistiques.total_vendeurs || 0 }}</p>
                        </div>
                    </div>
                </div>
                <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                    <div class="flex items-center">
                        <div class="rounded-lg bg-red-500 p-2">
                            <span class="text-xl text-white">⚠️</span>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-red-600">Alertes</p>
                            <p class="text-2xl font-bold text-red-900">{{ statistiques.alertes_total || 0 }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filtres avancés -->
            <div class="rounded-lg bg-gray-50 p-4">
                <h3 class="mb-4 text-lg font-semibold text-gray-800">🔍 Filtres de recherche dynamiques</h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Recherche globale</label>
                        <div class="relative">
                            <input
                                v-model="filtres.search"
                                placeholder="Identifiant, libellé, ville, responsable..."
                                class="w-full rounded-md border border-gray-300 p-2 pr-8 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                            />
                            <div class="absolute inset-y-0 right-0 flex items-center pr-3">
                                <span v-if="filtres.search" class="text-sm text-green-500">⚡</span>
                                <span v-else class="text-sm text-gray-400">🔍</span>
                            </div>
                            <!-- Suggestions de recherche globale -->
                            <div
                                v-if="suggestionsSearch.length > 0 && filtres.search"
                                class="absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-md border border-gray-300 bg-white shadow-lg"
                            >
                                <div
                                    v-for="suggestion in suggestionsSearch"
                                    :key="suggestion.value"
                                    @click="selectSearchSuggestion(suggestion)"
                                    class="cursor-pointer px-3 py-2 text-sm hover:bg-blue-50"
                                >
                                    <div class="flex items-center">
                                        <span class="mr-2 text-gray-500">{{ suggestion.type }}</span>
                                        <span v-html="highlightMatch(suggestion.label, filtres.search)"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Type d'agence</label>
                        <select
                            v-model="filtres.type"
                            class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                        >
                            <option value="">Tous les types</option>
                            <option value="entrepot">Entrepôt</option>
                            <option value="depot_principale">Dépôt Principal</option>
                            <option value="agence">Agence</option>
                            <option value="bureau">Bureau</option>
                            <option value="direction">Direction</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Statut</label>
                        <select
                            v-model="filtres.statut"
                            class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                        >
                            <option value="">Tous les statuts</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option v-if="isSuperAdmin" value="en_construction">En Construction</option>
                            <option value="fermee">Fermée</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Région/Ville</label>
                        <div class="relative">
                            <input
                                v-model="filtres.region"
                                placeholder="Rechercher région ou ville..."
                                class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                            />
                            <div
                                v-if="suggestionsRegions.length > 0 && filtres.region"
                                class="absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-md border border-gray-300 bg-white shadow-lg"
                            >
                                <div
                                    v-for="suggestion in suggestionsRegions"
                                    :key="suggestion.value"
                                    @click="selectRegion(suggestion)"
                                    class="cursor-pointer px-3 py-2 text-sm hover:bg-blue-50"
                                >
                                    <div class="flex items-center">
                                        <span class="mr-2 text-gray-500">{{ suggestion.type }}</span>
                                        <span v-html="highlightMatch(suggestion.label, filtres.region)"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-4 flex justify-end space-x-3">
                    <button @click="resetFiltres" class="rounded-md border border-gray-300 px-4 py-2 text-gray-600 hover:bg-gray-50">
                        🔄 Réinitialiser
                    </button>
                    <div class="flex items-center text-sm text-gray-500"><span class="mr-2">⚡</span> Recherche automatique activée</div>
                </div>
            </div>
        </div>

        <!-- Tableau des agences -->
        <div class="overflow-hidden rounded-lg bg-white shadow">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">
                                <button @click="tri('identifiant')" class="flex items-center hover:text-gray-700">
                                    Identifiant
                                    <span v-if="triActif === 'identifiant'" class="ml-1">{{ triOrdre === 'asc' ? '↑' : '↓' }}</span>
                                </button>
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">
                                <button @click="tri('libelle')" class="flex items-center hover:text-gray-700">
                                    Libellé
                                    <span v-if="triActif === 'libelle'" class="ml-1">{{ triOrdre === 'asc' ? '↑' : '↓' }}</span>
                                </button>
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Type</th>
                            <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                            <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Ville/Région</th>
                            <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Contact</th>
                            <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statistiques</th>
                            <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        <tr v-for="agence in agences" :key="agence.id" class="hover:bg-gray-50">
                            <td class="px-4 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ agence.identifiant }}</div>
                                <div class="text-sm text-gray-500">{{ agence.depot }}</div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="text-sm font-medium text-gray-900">{{ agence.libelle }}</div>
                                <div class="text-sm text-gray-500">{{ agence.responsable }}</div>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <span :class="getTypeBadgeClass(agence.type_agence)" class="rounded-full px-2 py-1 text-xs font-medium">
                                    {{ getTypeLabel(agence.type_agence) }}
                                </span>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <span :class="getStatutBadgeClass(agence.statut)" class="rounded-full px-2 py-1 text-xs font-medium">
                                    {{ getStatutLabel(agence.statut) }}
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                <div class="text-sm text-gray-900">{{ agence.ville?.nom || agence.ville }}</div>
                                <div class="text-sm text-gray-500">{{ agence.region }}</div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="text-sm text-gray-900">{{ agence.tel_1 }}</div>
                                <div class="text-sm text-gray-500">{{ agence.email }}</div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="text-sm">
                                    <div class="flex items-center space-x-2">
                                        <span class="text-green-600">👥 {{ agence.nombre_vendeurs || 0 }}</span>
                                        <span class="text-blue-600">📦 {{ formatNumber(agence.stock_total || 0) }}</span>
                                    </div>
                                    <div class="mt-1 text-xs text-gray-500">💰 {{ formatCurrency(agence.chiffre_affaires_mensuel || 0) }}</div>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-sm font-medium whitespace-nowrap">
                                <div class="flex space-x-2">
                                    <button @click="voirDetails(agence)" class="text-blue-600 hover:text-blue-900">👁️ Voir</button>
                                    <button @click="editAgence(agence)" class="text-green-600 hover:text-green-900">✏️ Modifier</button>
                                    <button @click="confirmDelete(agence)" class="text-red-600 hover:text-red-900">🗑️ Supprimer</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="pagination" class="border-t border-gray-200 bg-white px-4 py-3 sm:px-6">
                <div class="flex items-center justify-between">
                    <div class="flex flex-1 justify-between sm:hidden">
                        <button
                            @click="pagePrecedente"
                            :disabled="pagination.current_page === 1"
                            class="relative inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Précédent
                        </button>
                        <button
                            @click="pageSuivante"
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
                                    @click="pagePrecedente"
                                    :disabled="pagination.current_page === 1"
                                    class="relative inline-flex items-center rounded-l-md border border-gray-300 bg-white px-2 py-2 text-sm font-medium text-gray-500 hover:bg-gray-50"
                                >
                                    ←
                                </button>
                                <button
                                    v-for="page in pagesVisibles"
                                    :key="page"
                                    @click="allerPage(page)"
                                    :class="
                                        page === pagination.current_page
                                            ? 'border-blue-500 bg-blue-50 text-blue-600'
                                            : 'border-gray-300 bg-white text-gray-500 hover:bg-gray-50'
                                    "
                                    class="relative inline-flex items-center border px-4 py-2 text-sm font-medium"
                                >
                                    {{ page }}
                                </button>
                                <button
                                    @click="pageSuivante"
                                    :disabled="pagination.current_page === pagination.last_page"
                                    class="relative inline-flex items-center rounded-r-md border border-gray-300 bg-white px-2 py-2 text-sm font-medium text-gray-500 hover:bg-gray-50"
                                >
                                    →
                                </button>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de détails -->
        <div v-if="showDetails" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="max-h-[90vh] w-[90vw] max-w-6xl overflow-y-auto rounded-lg bg-white p-6 shadow-xl">
                <div class="mb-6 flex items-center justify-between">
                    <h3 class="text-2xl font-bold text-gray-900">📊 Détails de l'Agence</h3>
                    <button @click="showDetails = false" class="text-2xl text-gray-400 hover:text-gray-600">×</button>
                </div>

                <div v-if="agenceSelectionnee" class="space-y-6">
                    <!-- Informations générales -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div class="rounded-lg bg-blue-50 p-4">
                            <h4 class="mb-3 font-semibold text-blue-900">🏢 Informations Générales</h4>
                            <div class="space-y-2 text-sm">
                                <div><strong>Identifiant:</strong> {{ agenceSelectionnee.identifiant }}</div>
                                <div><strong>Libellé:</strong> {{ agenceSelectionnee.libelle }}</div>
                                <div><strong>Type:</strong> {{ getTypeLabel(agenceSelectionnee.type_agence) }}</div>
                                <div><strong>Statut:</strong> {{ getStatutLabel(agenceSelectionnee.statut) }}</div>
                                <div><strong>Responsable:</strong> {{ agenceSelectionnee.responsable }}</div>
                            </div>
                        </div>

                        <div class="rounded-lg bg-green-50 p-4">
                            <h4 class="mb-3 font-semibold text-green-900">📍 Localisation</h4>
                            <div class="space-y-2 text-sm">
                                <div><strong>Ville:</strong> {{ agenceSelectionnee.ville?.nom || agenceSelectionnee.ville }}</div>
                                <div><strong>Région:</strong> {{ agenceSelectionnee.region }}</div>
                                <div><strong>Adresse:</strong> {{ agenceSelectionnee.localisation }}</div>
                                <div><strong>Dépôt:</strong> {{ agenceSelectionnee.depot }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Statistiques -->
                    <div class="rounded-lg bg-purple-50 p-4">
                        <h4 class="mb-3 font-semibold text-purple-900">📈 Statistiques</h4>
                        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                            <div class="text-center">
                                <div class="text-2xl font-bold text-purple-600">{{ agenceSelectionnee.nombre_vendeurs || 0 }}</div>
                                <div class="text-sm text-purple-800">Vendeurs</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-purple-600">{{ formatNumber(agenceSelectionnee.stock_total || 0) }}</div>
                                <div class="text-sm text-purple-800">Stock Total</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-purple-600">
                                    {{ formatCurrency(agenceSelectionnee.chiffre_affaires_mensuel || 0) }}
                                </div>
                                <div class="text-sm text-purple-800">CA Mensuel</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-purple-600">{{ agenceSelectionnee.nombre_articles || 0 }}</div>
                                <div class="text-sm text-purple-800">Articles</div>
                            </div>
                        </div>
                    </div>

                    <!-- Alertes -->
                    <div v-if="agenceSelectionnee.alertes_stock && agenceSelectionnee.alertes_stock.length > 0" class="rounded-lg bg-red-50 p-4">
                        <h4 class="mb-3 font-semibold text-red-900">⚠️ Alertes Stock</h4>
                        <div class="space-y-2">
                            <div v-for="alerte in agenceSelectionnee.alertes_stock" :key="alerte.article" class="text-sm text-red-800">
                                {{ alerte.message }} (Stock: {{ displayNumber(alerte.stock_actuel) }}, Seuil:
                                {{ displayNumber(alerte.seuil_alerte) }})
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Formulaire ajout/modification -->
        <div v-if="showAdd || editedAgence" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="max-h-[95vh] w-[95vw] max-w-7xl overflow-y-auto rounded-lg bg-white p-6 shadow-xl">
                <div class="mb-6 flex items-center justify-between">
                    <h3 class="text-2xl font-bold text-gray-900">{{ editedAgence ? '✏️ Modifier' : '➕ Ajouter' }} une Agence</h3>
                    <button @click="closeForm" class="text-2xl text-gray-400 hover:text-gray-600">×</button>
                </div>

                <!-- Légende des champs obligatoires -->
                <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-3">
                    <p class="text-sm text-red-700"><span class="font-bold text-red-500">*</span> Champs obligatoires</p>
                </div>

                <form @submit.prevent="saveAgence" class="space-y-6">
                    <!-- Onglets -->
                    <div class="border-b border-gray-200">
                        <nav class="-mb-px flex space-x-8">
                            <button
                                type="button"
                                @click="ongletActif = 'general'"
                                :class="
                                    ongletActif === 'general'
                                        ? 'border-blue-500 text-blue-600'
                                        : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
                                "
                                class="border-b-2 px-1 py-2 text-sm font-medium whitespace-nowrap"
                            >
                                🏢 Informations Générales
                            </button>
                            <button
                                type="button"
                                @click="ongletActif = 'contact'"
                                :class="
                                    ongletActif === 'contact'
                                        ? 'border-blue-500 text-blue-600'
                                        : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
                                "
                                class="border-b-2 px-1 py-2 text-sm font-medium whitespace-nowrap"
                            >
                                📞 Contact & Communication
                            </button>
                            <button
                                type="button"
                                @click="ongletActif = 'financier'"
                                :class="
                                    ongletActif === 'financier'
                                        ? 'border-blue-500 text-blue-600'
                                        : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
                                "
                                class="border-b-2 px-1 py-2 text-sm font-medium whitespace-nowrap"
                            >
                                💰 Informations Financières
                            </button>
                            <button
                                type="button"
                                @click="ongletActif = 'operationnel'"
                                :class="
                                    ongletActif === 'operationnel'
                                        ? 'border-blue-500 text-blue-600'
                                        : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
                                "
                                class="border-b-2 px-1 py-2 text-sm font-medium whitespace-nowrap"
                            >
                                ⚙️ Opérationnel
                            </button>
                            <button
                                type="button"
                                @click="ongletActif = 'securite'"
                                :class="
                                    ongletActif === 'securite'
                                        ? 'border-blue-500 text-blue-600'
                                        : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
                                "
                                class="border-b-2 px-1 py-2 text-sm font-medium whitespace-nowrap"
                            >
                                🔒 Sécurité & Maintenance
                            </button>
                        </nav>
                    </div>

                    <!-- Onglet Informations Générales -->
                    <div v-if="ongletActif === 'general'" class="space-y-6">
                        <!-- Section Identité de l'agence -->
                        <div class="rounded-lg border border-blue-200 bg-blue-50 p-6">
                            <h4 class="mb-4 flex items-center text-lg font-semibold text-blue-900">
                                <span class="mr-2">🏢</span>
                                Identité de l'Agence
                            </h4>
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">
                                        Identifiant <span class="font-bold text-red-500">*</span>
                                        <span class="text-xs text-blue-600">(généré automatiquement selon le type)</span>
                                    </label>
                                    <input
                                        v-model="form.identifiant"
                                        readonly
                                        class="w-full rounded-md border border-gray-300 bg-gray-50 p-2 text-gray-600"
                                    />
                                    <div class="mt-1 text-xs text-gray-500">Format: {{ getTypePrefix(form.type_agence) }}-YYYYMMDD-XXX</div>
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">
                                        Libellé <span class="font-bold text-red-500">*</span>
                                    </label>
                                    <input
                                        v-model="form.libelle"
                                        @blur="validateField('libelle')"
                                        placeholder="Nom de l'agence"
                                        :class="['w-full rounded-md border p-2 focus:ring-2', getFieldClass('libelle')]"
                                        required
                                    />
                                    <div v-if="fieldErrors.libelle" class="mt-1 text-xs text-red-500">
                                        {{ fieldErrors.libelle }}
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">
                                        Type d'agence <span class="font-bold text-red-500">*</span>
                                    </label>
                                    <select
                                        v-model="form.type_agence"
                                        required
                                        class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    >
                                        <option value="entrepot">Entrepôt</option>
                                        <option value="depot_principale">Dépôt Principal</option>
                                        <option value="agence">Agence</option>
                                        <option value="bureau">Bureau</option>
                                        <option value="direction">Direction</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">
                                        Statut <span class="font-bold text-red-500">*</span>
                                    </label>
                                    <select
                                        v-model="form.statut"
                                        required
                                        class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    >
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                        <option v-if="isSuperAdmin" value="en_construction">En Construction</option>
                                        <option value="fermee">Fermée</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">
                                        Ville <span class="font-bold text-red-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <input
                                            v-model="villeRecherche"
                                            @input="rechercherVilles"
                                            @focus="afficherSuggestionsVilles = true"
                                            @blur="fermerSuggestionsVilles"
                                            placeholder="Rechercher une ville..."
                                            class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                        />

                                        <!-- Suggestions de villes -->
                                        <div
                                            v-if="afficherSuggestionsVilles && suggestionsVilles.length > 0"
                                            class="absolute z-10 mt-1 max-h-60 w-full overflow-y-auto rounded-md border border-gray-300 bg-white shadow-lg"
                                        >
                                            <div
                                                v-for="ville in suggestionsVilles"
                                                :key="ville.id"
                                                @click="selectionnerVille(ville)"
                                                class="cursor-pointer border-b border-gray-100 px-4 py-3 last:border-b-0 hover:bg-blue-50"
                                            >
                                                <div class="font-medium text-gray-900">{{ ville.nom }}</div>
                                                <div class="text-sm text-gray-600">{{ ville.pays }}</div>
                                            </div>
                                        </div>

                                        <!-- Message si aucune ville trouvée -->
                                        <div
                                            v-if="afficherSuggestionsVilles && suggestionsVilles.length === 0 && villeRecherche.length > 2"
                                            class="absolute z-10 mt-1 w-full rounded-md border border-gray-300 bg-white p-4 text-center text-gray-500 shadow-lg"
                                        >
                                            Aucune ville trouvée
                                        </div>
                                    </div>

                                    <!-- Ville sélectionnée -->
                                    <div v-if="villeSelectionnee" class="mt-2 rounded-md border border-blue-200 bg-blue-50 p-2">
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <span class="font-medium text-blue-900">{{ villeSelectionnee.nom }}</span>
                                                <span class="ml-2 text-sm text-blue-600">({{ villeSelectionnee.pays }})</span>
                                            </div>
                                            <button
                                                type="button"
                                                @click="supprimerVilleSelectionnee"
                                                class="text-sm text-blue-600 hover:text-blue-800"
                                            >
                                                ✕
                                            </button>
                                        </div>
                                    </div>

                                    <div v-if="fieldErrors.ville" class="mt-1 text-xs text-red-500">
                                        {{ fieldErrors.ville }}
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700"> Région </label>
                                    <input
                                        v-model="form.region"
                                        placeholder="Région"
                                        class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    />
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700"> Quartier </label>
                                    <input
                                        v-model="form.quartier"
                                        placeholder="Quartier"
                                        class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    />
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700"> Code Postal </label>
                                    <input
                                        v-model="form.code_postal"
                                        placeholder="Code postal"
                                        class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    />
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">
                                        Localisation <span class="font-bold text-red-500">*</span>
                                    </label>
                                    <input
                                        v-model="form.localisation"
                                        @blur="validateField('localisation')"
                                        placeholder="Adresse complète"
                                        :class="['w-full rounded-md border p-2 focus:ring-2', getFieldClass('localisation')]"
                                        required
                                    />
                                    <div v-if="fieldErrors.localisation" class="mt-1 text-xs text-red-500">
                                        {{ fieldErrors.localisation }}
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">
                                        Dépôt <span class="font-bold text-red-500">*</span>
                                    </label>
                                    <input
                                        v-model="form.depot"
                                        @blur="validateField('depot')"
                                        placeholder="Nom du dépôt"
                                        :class="['w-full rounded-md border p-2 focus:ring-2', getFieldClass('depot')]"
                                        required
                                    />
                                    <div v-if="fieldErrors.depot" class="mt-1 text-xs text-red-500">
                                        {{ fieldErrors.depot }}
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">
                                        Responsable <span class="font-bold text-red-500">*</span>
                                    </label>
                                    <input
                                        v-model="form.responsable"
                                        @blur="validateField('responsable')"
                                        placeholder="Nom du responsable"
                                        :class="['w-full rounded-md border p-2 focus:ring-2', getFieldClass('responsable')]"
                                        required
                                    />
                                    <div v-if="fieldErrors.responsable" class="mt-1 text-xs text-red-500">
                                        {{ fieldErrors.responsable }}
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700"> Date d'ouverture </label>
                                    <input
                                        v-model="form.date_ouverture"
                                        type="date"
                                        class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    />
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700"> Date de fermeture </label>
                                    <input
                                        v-model="form.date_fermeture"
                                        type="date"
                                        class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Section Localisation -->
                        <div class="rounded-lg border border-green-200 bg-green-50 p-6">
                            <h4 class="mb-4 flex items-center text-lg font-semibold text-green-900">
                                <span class="mr-2">📍</span>
                                Localisation
                            </h4>
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700"> Région </label>
                                    <input
                                        v-model="form.region"
                                        placeholder="Région"
                                        class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    />
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700"> Quartier </label>
                                    <input
                                        v-model="form.quartier"
                                        placeholder="Quartier"
                                        class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    />
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700"> Code Postal </label>
                                    <input
                                        v-model="form.code_postal"
                                        placeholder="Code postal"
                                        class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    />
                                </div>

                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700"> Pays </label>
                                    <input
                                        v-model="form.pays"
                                        placeholder="Pays"
                                        class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Onglet Contact & Communication -->
                    <div v-if="ongletActif === 'contact'" class="space-y-6">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">
                                    Téléphone 1 <span class="font-bold text-red-500">*</span>
                                </label>
                                <input
                                    v-model="form.tel_1"
                                    @blur="validateField('tel_1')"
                                    placeholder="Numéro principal"
                                    :class="['w-full rounded-md border p-2 focus:ring-2', getFieldClass('tel_1')]"
                                    required
                                />
                                <div v-if="fieldErrors.tel_1" class="mt-1 text-xs text-red-500">
                                    {{ fieldErrors.tel_1 }}
                                </div>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Téléphone 2 </label>
                                <input
                                    v-model="form.tel_2"
                                    placeholder="Numéro secondaire"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Fax </label>
                                <input
                                    v-model="form.fax"
                                    placeholder="Numéro de fax"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Email </label>
                                <input
                                    v-model="form.email"
                                    type="email"
                                    placeholder="email@exemple.com"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Site Web </label>
                                <input
                                    v-model="form.site_web"
                                    type="url"
                                    placeholder="https://www.exemple.com"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Contact d'urgence </label>
                                <input
                                    v-model="form.contact_urgence"
                                    placeholder="Nom du contact d'urgence"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Téléphone d'urgence </label>
                                <input
                                    v-model="form.tel_urgence"
                                    placeholder="Numéro d'urgence"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Horaires d'ouverture </label>
                                <input
                                    v-model="form.horaires_ouverture"
                                    placeholder="Ex: 8h-18h du lundi au vendredi"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Jours de fermeture </label>
                                <input
                                    v-model="form.jours_fermeture"
                                    placeholder="Ex: Samedi, Dimanche"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Onglet Informations Financières -->
                    <div v-if="ongletActif === 'financier'" class="space-y-6">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Code comptable </label>
                                <input
                                    v-model="form.code_comptable"
                                    placeholder="Code comptable"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Compte bancaire </label>
                                <input
                                    v-model="form.compte_bancaire"
                                    placeholder="Numéro de compte"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Banque </label>
                                <input
                                    v-model="form.banque"
                                    placeholder="Nom de la banque"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> SWIFT Code </label>
                                <input
                                    v-model="form.swift_code"
                                    placeholder="Code SWIFT"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> IBAN </label>
                                <input
                                    v-model="form.iban"
                                    placeholder="Code IBAN"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Numéro contribuable </label>
                                <input
                                    v-model="form.numero_contribuable"
                                    placeholder="Numéro de contribuable"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Registre de commerce </label>
                                <input
                                    v-model="form.registre_commerce"
                                    placeholder="Numéro RC"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Numéro CNSS </label>
                                <input
                                    v-model="form.numero_cnss"
                                    placeholder="Numéro CNSS"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Blocage des prix </label>
                                <select
                                    v-model="form.blocage_prix"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                >
                                    <option value="0">Aucun blocage</option>
                                    <option value="1">Blocage partiel</option>
                                    <option value="2">Blocage total</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Onglet Opérationnel -->
                    <div v-if="ongletActif === 'operationnel'" class="space-y-6">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Capacité de stockage (m²) </label>
                                <input
                                    v-model="form.capacite_stockage"
                                    type="number"
                                    placeholder="Surface en m²"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Capacité de vente (clients/jour) </label>
                                <input
                                    v-model="form.capacite_vente"
                                    type="number"
                                    placeholder="Nombre de clients"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Nombre d'employés </label>
                                <input
                                    v-model="form.nombre_employes"
                                    type="number"
                                    placeholder="Nombre d'employés"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Zone de couverture </label>
                                <input
                                    v-model="form.zone_couverture"
                                    placeholder="Zones couvertes"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Rayon de livraison (km) </label>
                                <input
                                    v-model="form.rayon_livraison"
                                    type="number"
                                    step="0.01"
                                    placeholder="Distance en km"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                />
                            </div>

                            <div class="flex items-center">
                                <input
                                    v-model="form.zone_livraison"
                                    type="checkbox"
                                    id="zone_livraison"
                                    class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                />
                                <label for="zone_livraison" class="ml-2 block text-sm text-gray-900"> Zone de livraison </label>
                            </div>
                        </div>
                    </div>

                    <!-- Onglet Sécurité & Maintenance -->
                    <div v-if="ongletActif === 'securite'" class="space-y-6">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div class="flex items-center">
                                <input
                                    v-model="form.systeme_securite"
                                    type="checkbox"
                                    id="systeme_securite"
                                    class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                />
                                <label for="systeme_securite" class="ml-2 block text-sm text-gray-900"> Système de sécurité </label>
                            </div>

                            <div class="flex items-center">
                                <input
                                    v-model="form.camera_surveillance"
                                    type="checkbox"
                                    id="camera_surveillance"
                                    class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                />
                                <label for="camera_surveillance" class="ml-2 block text-sm text-gray-900"> Caméra de surveillance </label>
                            </div>

                            <div class="flex items-center">
                                <input
                                    v-model="form.garde_securite"
                                    type="checkbox"
                                    id="garde_securite"
                                    class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                />
                                <label for="garde_securite" class="ml-2 block text-sm text-gray-900"> Garde de sécurité </label>
                            </div>

                            <div class="col-span-2">
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Équipements </label>
                                <textarea
                                    v-model="form.equipements"
                                    rows="3"
                                    placeholder="Liste des équipements"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                ></textarea>
                            </div>

                            <div class="col-span-2">
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Notes de maintenance </label>
                                <textarea
                                    v-model="form.notes_maintenance"
                                    rows="3"
                                    placeholder="Notes de maintenance"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                ></textarea>
                            </div>

                            <div class="col-span-2">
                                <label class="mb-1 block text-sm font-medium text-gray-700"> Commentaires </label>
                                <textarea
                                    v-model="form.commentaires"
                                    rows="3"
                                    placeholder="Commentaires généraux"
                                    class="w-full rounded-md border border-gray-300 p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                ></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end space-x-3">
                        <button @click="closeForm" type="button" class="rounded-md bg-gray-400 px-4 py-2 text-white transition hover:bg-gray-500">
                            Annuler
                        </button>
                        <button type="submit" class="rounded-md bg-green-600 px-4 py-2 text-white transition hover:bg-green-700">
                            {{ editedAgence ? 'Mettre à jour' : 'Enregistrer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { useDataRefresh } from '@/composables/useDataRefresh';
import { usePermissions } from '@/composables/usePermissions';
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { getDownloadUrl } from '@/utils/url';
import { usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';

// Permissions
const page = usePage();
const currentUser = computed(() => page.props.auth?.user);
const { isSuperAdmin, initializeFromProps } = usePermissions();

// Initialiser les permissions depuis les props
if (currentUser.value) {
    initializeFromProps(currentUser.value);
}

// Variables réactives
const agences = ref([]);
const statistiques = ref({});
const regions = ref([]);
const villes = ref([]);
const showAdd = ref(false);
const showDetails = ref(false);
const showExportMenu = ref(false);
const editedAgence = ref(null);
const agenceSelectionnee = ref(null);
const ongletActif = ref('general');
const triActif = ref('created_at');
const triOrdre = ref('desc');
const pagination = ref(null);
const pageAgences = ref(1);
const suggestionsRegions = ref([]);
const suggestionsSearch = ref([]);
const searchTimeout = ref(null);
const fieldErrors = ref({}); // Pour stocker les erreurs de validation des champs

const routeIdentifier = (item) => item?.uuid || item?.id;

// Variables pour la recherche de villes
const villeRecherche = ref('');
const suggestionsVilles = ref([]);
const afficherSuggestionsVilles = ref(false);
const villeSelectionnee = ref(null);

// Toast
const toast = ref({
    show: false,
    message: '',
    type: 'info', // 'success', 'error', 'info'
    progress: 0, // Added for progress bar
});

// Filtres
const filtres = ref({
    search: '',
    type: '',
    statut: '',
    region: '',
    ville: '',
});

// Formulaire
const form = ref({
    id: null,
    uuid: null,
    identifiant: '',
    libelle: '',
    ville: '',
    ville_id: null,
    ville_uuid: null,
    pays: "Côte d'Ivoire",
    code_postal: '',
    region: '',
    quartier: '',
    localisation: '',
    depot: '',
    tel_1: '',
    tel_2: '',
    fax: '',
    email: '',
    site_web: '',
    contact_urgence: '',
    tel_urgence: '',
    responsable: '',
    blocage_prix: 0,
    code_comptable: '',
    compte_bancaire: '',
    banque: '',
    swift_code: '',
    iban: '',
    numero_contribuable: '',
    registre_commerce: '',
    numero_cnss: '',
    type_agence: 'agence',
    statut: 'active',
    date_ouverture: '',
    date_fermeture: '',
    capacite_stockage: null,
    capacite_vente: null,
    nombre_employes: null,
    horaires_ouverture: '',
    jours_fermeture: '',
    systeme_securite: false,
    camera_surveillance: false,
    garde_securite: false,
    zone_livraison: true,
    zone_couverture: '',
    rayon_livraison: null,
    notes_maintenance: '',
    equipements: '',
    commentaires: '',
});

// Computed properties
const pagesVisibles = computed(() => {
    if (!pagination.value) return [];
    const pages = [];
    const current = pagination.value.current_page;
    const last = pagination.value.last_page;

    for (let i = Math.max(1, current - 2); i <= Math.min(last, current + 2); i++) {
        pages.push(i);
    }
    return pages;
});

// Méthodes
function genererIdentifiantAgence(typeAgence = 'agence') {
    const aujourdhui = new Date();
    const annee = aujourdhui.getFullYear();
    const mois = String(aujourdhui.getMonth() + 1).padStart(2, '0');
    const jour = String(aujourdhui.getDate()).padStart(2, '0');

    // Préfixes selon le type d'agence
    const prefixes = {
        entrepot: 'ENT',
        depot_principale: 'DP',
        agence: 'AG',
        bureau: 'BR',
        direction: 'DIR',
    };

    const prefix = prefixes[typeAgence] || 'AG';
    const pattern = new RegExp(`${prefix}-(\\d{8})-(\\d+)`);

    const agencesAujourdhui = agences.value.filter((a) => {
        const match = a.identifiant?.match(pattern);
        if (!match) return false;
        const dateIdentifiant = match[1];
        return dateIdentifiant === `${annee}${mois}${jour}`;
    });

    let numeroSuivant = 1;
    if (agencesAujourdhui.length > 0) {
        const derniersNumeros = agencesAujourdhui.map((a) => {
            const match = a.identifiant.match(pattern);
            return match ? parseInt(match[2]) : 0;
        });
        numeroSuivant = Math.max(...derniersNumeros) + 1;
    }

    return `${prefix}-${annee}${mois}${jour}-${String(numeroSuivant).padStart(3, '0')}`;
}

function initForm() {
    form.value = {
        id: null,
        uuid: null,
        identifiant: genererIdentifiantAgence('agence'),
        libelle: '',
        ville: '',
        ville_id: null,
        ville_uuid: null,
        pays: "Côte d'Ivoire",
        code_postal: '',
        region: '',
        quartier: '',
        localisation: '',
        depot: '',
        tel_1: '',
        tel_2: '',
        fax: '',
        email: '',
        site_web: '',
        contact_urgence: '',
        tel_urgence: '',
        responsable: '',
        blocage_prix: 0,
        code_comptable: '',
        compte_bancaire: '',
        banque: '',
        swift_code: '',
        iban: '',
        numero_contribuable: '',
        registre_commerce: '',
        numero_cnss: '',
        type_agence: 'agence',
        statut: 'active',
        date_ouverture: '',
        date_fermeture: '',
        capacite_stockage: null,
        capacite_vente: null,
        nombre_employes: null,
        horaires_ouverture: '',
        jours_fermeture: '',
        systeme_securite: false,
        camera_surveillance: false,
        garde_securite: false,
        zone_livraison: true,
        zone_couverture: '',
        rayon_livraison: null,
        notes_maintenance: '',
        equipements: '',
        commentaires: '',
    };
    fieldErrors.value = {}; // Réinitialiser les erreurs
    ongletActif.value = 'general';

    // Réinitialiser la recherche de villes
    villeRecherche.value = '';
    villeSelectionnee.value = null;
    suggestionsVilles.value = [];
    afficherSuggestionsVilles.value = false;
}

let derniereRequeteAgences = 0;

async function fetchAgences() {
    const identifiantRequete = ++derniereRequeteAgences;

    try {
        const params = new URLSearchParams();
        if (filtres.value.search) params.append('search', filtres.value.search);
        if (filtres.value.type) params.append('type', filtres.value.type);
        if (filtres.value.statut) params.append('statut', filtres.value.statut);
        if (filtres.value.region) params.append('region', filtres.value.region);
        if (filtres.value.ville) params.append('ville', filtres.value.ville);
        params.append('sort_by', triActif.value);
        params.append('sort_order', triOrdre.value);
        params.append('page', String(pageAgences.value));
        params.append('tous_types', '1'); // Charger tous les types d'agences

        const response = await axiosInstance.get(`/agences?${params.toString()}`);

        if (identifiantRequete !== derniereRequeteAgences) {
            return;
        }

        agences.value = response.data.data || response.data;
        pagination.value = response.data.meta || (response.data.current_page !== undefined ? response.data : null);
    } catch (error) {
        if (identifiantRequete !== derniereRequeteAgences) {
            return;
        }
        console.error('Erreur lors du chargement des agences:', error);
    }
}

async function fetchStatistiques() {
    try {
        const response = await axiosInstance.get('/agences/statistiques');
        statistiques.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques:', error);
    }
}

async function fetchRegions() {
    try {
        const response = await axiosInstance.get('/agences/regions');
        regions.value = response.data.filter((region) => region && region.trim() !== '');
    } catch (error) {
        console.error('Erreur lors du chargement des régions:', error);
        regions.value = [];
    }
}

async function fetchVilles() {
    try {
        const response = await axiosInstance.get('/agences/villes');
        villes.value = response.data.filter((ville) => ville && ville.trim() !== '');
    } catch (error) {
        console.error('Erreur lors du chargement des villes:', error);
        villes.value = [];
    }
}

// Validation des champs requis
function validateRequiredFields() {
    const requiredFields = [
        { field: 'libelle', label: 'Libellé' },
        { field: 'ville', label: 'Ville' },
        { field: 'localisation', label: 'Localisation' },
        { field: 'depot', label: 'Dépôt' },
        { field: 'tel_1', label: 'Téléphone principal' },
        { field: 'responsable', label: 'Responsable' },
    ];

    const missingFields = [];
    fieldErrors.value = {}; // Réinitialiser les erreurs

    requiredFields.forEach(({ field, label }) => {
        if (!form.value[field] || form.value[field].trim() === '') {
            missingFields.push(label);
            fieldErrors.value[field] = `${label} est obligatoire`;
        } else {
            fieldErrors.value[field] = null; // Pas d'erreur
        }
    });

    return missingFields;
}

// Validation d'un champ individuel
function validateField(field) {
    const requiredFields = {
        libelle: 'Libellé',
        ville: 'Ville',
        localisation: 'Localisation',
        depot: 'Dépôt',
        tel_1: 'Téléphone principal',
        responsable: 'Responsable',
    };

    if (requiredFields[field]) {
        if (!form.value[field] || form.value[field].trim() === '') {
            fieldErrors.value[field] = `${requiredFields[field]} est obligatoire`;
        } else {
            fieldErrors.value[field] = null;
        }
    }
}

// Fonction pour obtenir la classe CSS d'un champ
function getFieldClass(field) {
    if (fieldErrors.value[field]) {
        return 'border-red-500 focus:ring-red-500 focus:border-red-500';
    }
    return 'border-gray-300 focus:ring-blue-500 focus:border-blue-500';
}

// Fonction pour obtenir le préfixe d'un type d'agence
function getTypePrefix(type) {
    const prefixes = {
        entrepot: 'ENT',
        depot_principale: 'DP',
        agence: 'AG',
        bureau: 'BR',
        direction: 'DIR',
    };
    return prefixes[type] || 'AG';
}

// Méthodes pour la recherche de villes
async function rechercherVilles() {
    if (villeRecherche.value.length < 2) {
        suggestionsVilles.value = [];
        return;
    }

    try {
        const response = await axiosInstance.get(`/api/villes/autocomplete`, {
            params: {
                recherche: villeRecherche.value,
            },
        });
        suggestionsVilles.value = response.data;
    } catch (error) {
        console.error('Erreur lors de la recherche de villes:', error);
        suggestionsVilles.value = [];
    }
}

// Fermer les suggestions quand on clique ailleurs
function fermerSuggestionsVilles() {
    setTimeout(() => {
        afficherSuggestionsVilles.value = false;
    }, 200);
}

function selectionnerVille(ville) {
    villeSelectionnee.value = ville;
    form.value.ville = ville.nom;
    form.value.ville_id = ville?.id ?? null;
    form.value.ville_uuid = ville?.uuid ?? null;
    villeRecherche.value = '';
    afficherSuggestionsVilles.value = false;
    suggestionsVilles.value = [];
}

function supprimerVilleSelectionnee() {
    villeSelectionnee.value = null;
    form.value.ville = '';
    form.value.ville_id = null;
    form.value.ville_uuid = null;
    villeRecherche.value = '';
}

async function saveAgence() {
    // Validation côté frontend avant envoi
    const missingFields = validateRequiredFields();
    if (missingFields.length > 0) {
        // Message d'erreur plus détaillé avec emojis
        let errorMessage = `❌ Champs obligatoires manquants :\n\n`;
        missingFields.forEach((field, index) => {
            errorMessage += `${index + 1}. ${field}\n`;
        });
        errorMessage += `\nVeuillez remplir ces champs avant de continuer.`;

        showToast(errorMessage, 'error', 6000); // Durée plus longue pour lire la liste

        // Basculer vers l'onglet général pour montrer les champs manquants
        ongletActif.value = 'general';
        return;
    }

    try {
        if (editedAgence.value) {
            await axiosInstance.put(`/agences/${routeIdentifier(editedAgence.value)}`, form.value);
        } else {
            await axiosInstance.post('/agences', form.value);
        }
        await fetchAgences();
        await fetchStatistiques();
        closeForm();

        // Afficher un message de succès
        showToast('Agence sauvegardée avec succès !', 'success');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);

        // Gestion des erreurs de validation
        if (error.response && error.response.status === 422) {
            const errors = error.response.data.errors || error.response.data;
            let errorMessage = 'Erreurs de validation :\n\n';

            if (typeof errors === 'object') {
                const errorList = [];
                Object.keys(errors).forEach((field) => {
                    if (Array.isArray(errors[field])) {
                        errors[field].forEach((message) => {
                            errorList.push(`${field}: ${message}`);
                        });
                    } else {
                        errorList.push(`${field}: ${errors[field]}`);
                    }
                });

                // Limiter à 3 erreurs pour le toast
                const displayErrors = errorList.slice(0, 3);
                errorMessage = displayErrors.join('\n');
                if (errorList.length > 3) {
                    errorMessage += `\n... et ${errorList.length - 3} autres erreurs`;
                }
            } else {
                errorMessage = errors;
            }

            showToast(errorMessage, 'error', 5000); // Durée plus longue pour les erreurs
        } else if (error.response && error.response.data && error.response.data.message) {
            showToast(`Erreur: ${error.response.data.message}`, 'error');
        } else {
            showToast('Erreur lors de la sauvegarde', 'error');
        }
    }
}

function editAgence(agence) {
    const villeSelectionneeObject = agence.ville && typeof agence.ville === 'object' ? agence.ville : null;

    editedAgence.value = agence;
    form.value = {
        ...agence,
        id: agence.id ?? null,
        uuid: agence.uuid ?? null,
        ville_id: agence.ville_id ?? villeSelectionneeObject?.id ?? null,
        ville_uuid: agence.ville_uuid ?? villeSelectionneeObject?.uuid ?? null,
    };
    fieldErrors.value = {}; // Réinitialiser les erreurs
    showAdd.value = true;
    ongletActif.value = 'general';

    // Gérer la ville sélectionnée si elle existe
    if (villeSelectionneeObject) {
        villeSelectionnee.value = villeSelectionneeObject;
        villeRecherche.value = '';
    } else {
        villeSelectionnee.value = null;
        villeRecherche.value = agence.ville || '';
    }

    // Afficher un toast d'information
    showToast(`Modification de l'agence "${agence.libelle}"`, 'info');
}

async function voirDetails(agence) {
    try {
        const response = await axiosInstance.get(`/agences/${routeIdentifier(agence)}`);
        agenceSelectionnee.value = response.data.agence;
        showDetails.value = true;

        // Afficher un toast de succès
        showToast(`Détails de l'agence "${agence.libelle}" chargés`, 'info');
    } catch (error) {
        console.error('Erreur lors du chargement des détails:', error);
        showToast('Erreur lors du chargement des détails', 'error');
    }
}

async function confirmDelete(agence) {
    const id = routeIdentifier(agence);

    if (!id) {
        return;
    }

    if (confirm('Êtes-vous sûr de vouloir supprimer cette agence ?')) {
        try {
            await axiosInstance.delete(`/agences/${id}`);
            await fetchAgences();
            await fetchStatistiques();
            showToast('Agence supprimée avec succès !', 'success');
        } catch (error) {
            console.error('Erreur lors de la suppression:', error);

            // Gestion des erreurs spécifiques
            if (error.response && error.response.status === 422) {
                const data = error.response.data;
                if (data.dependances) {
                    showToast(`Impossible de supprimer : ${data.dependances.join(', ')}`, 'error');
                } else {
                    showToast(data.message || 'Erreur lors de la suppression', 'error');
                }
            } else {
                showToast('Une erreur est survenue lors de la suppression.', 'error');
            }
        }
    }
}

function closeForm() {
    showAdd.value = false;
    editedAgence.value = null;
    initForm();
}

function exportData(type) {
    const params = new URLSearchParams();
    // Utiliser 'format' pour le type d'export, pas 'type' qui est réservé aux filtres
    params.append('format', type);
    if (filtres.value.search) params.append('search', filtres.value.search);
    if (filtres.value.type) params.append('type_agence', filtres.value.type);
    if (filtres.value.statut) params.append('statut', filtres.value.statut);
    if (filtres.value.region) params.append('region', filtres.value.region);
    if (filtres.value.ville) params.append('ville', filtres.value.ville);

    window.open(getDownloadUrl(`/agences/export?${params.toString()}`), '_blank');
    showExportMenu.value = false;

    // Afficher un toast de confirmation
    const typeLabels = {
        pdf: 'PDF Complet',
        csv: 'CSV Données',
        txt: 'TXT Simple',
    };
    showToast(`Export ${typeLabels[type] || type} lancé !`, 'info');
}

function tri(champ) {
    if (triActif.value === champ) {
        triOrdre.value = triOrdre.value === 'asc' ? 'desc' : 'asc';
    } else {
        triActif.value = champ;
        triOrdre.value = 'asc';
    }
    fetchAgences();
}

function resetFiltres() {
    filtres.value = {
        search: '',
        type: '',
        statut: '',
        region: '',
        ville: '',
    };
    suggestionsRegions.value = [];
    suggestionsSearch.value = [];

    // Afficher un toast de confirmation
    showToast('Filtres réinitialisés !', 'info');
}

function updateSuggestionsRegions(searchTerm) {
    const suggestions = [];

    // Ajouter les régions depuis les agences chargées
    agences.value.forEach((agence) => {
        if (agence.region && agence.region.toLowerCase().includes(searchTerm.toLowerCase())) {
            suggestions.push({
                type: '🏛️ Région',
                label: agence.region,
                value: agence.region,
            });
        }
    });

    // Ajouter les villes depuis les agences chargées
    agences.value.forEach((agence) => {
        if (agence.ville && agence.ville.toLowerCase().includes(searchTerm.toLowerCase())) {
            suggestions.push({
                type: '🏙️ Ville',
                label: agence.ville,
                value: agence.ville,
            });
        }
    });

    // Supprimer les doublons
    const uniqueSuggestions = suggestions.filter((suggestion, index, self) => index === self.findIndex((s) => s.value === suggestion.value));

    // Trier par priorité (commence par la recherche en premier)
    uniqueSuggestions.sort((a, b) => {
        const aStartsWith = a.label.toLowerCase().startsWith(searchTerm.toLowerCase());
        const bStartsWith = b.label.toLowerCase().startsWith(searchTerm.toLowerCase());

        if (aStartsWith && !bStartsWith) return -1;
        if (!aStartsWith && bStartsWith) return 1;
        return a.label.localeCompare(b.label);
    });

    suggestionsRegions.value = uniqueSuggestions.slice(0, 10);
}

function updateSuggestionsSearch(searchTerm) {
    const suggestions = [];

    // Ajouter les identifiants d'agences
    agences.value.forEach((agence) => {
        if (agence.identifiant && agence.identifiant.toLowerCase().includes(searchTerm.toLowerCase())) {
            suggestions.push({
                type: '🏢 ID',
                label: agence.identifiant,
                value: agence.identifiant,
            });
        }
    });

    // Ajouter les libellés d'agences
    agences.value.forEach((agence) => {
        if (agence.libelle && agence.libelle.toLowerCase().includes(searchTerm.toLowerCase())) {
            suggestions.push({
                type: '📋 Libellé',
                label: agence.libelle,
                value: agence.libelle,
            });
        }
    });

    // Ajouter les villes
    agences.value.forEach((agence) => {
        if (agence.ville && agence.ville.toLowerCase().includes(searchTerm.toLowerCase())) {
            suggestions.push({
                type: '🏙️ Ville',
                label: agence.ville,
                value: agence.ville,
            });
        }
    });

    // Ajouter les responsables
    agences.value.forEach((agence) => {
        if (agence.responsable && agence.responsable.toLowerCase().includes(searchTerm.toLowerCase())) {
            suggestions.push({
                type: '👤 Responsable',
                label: agence.responsable,
                value: agence.responsable,
            });
        }
    });

    // Supprimer les doublons et trier par priorité
    const uniqueSuggestions = suggestions.filter((suggestion, index, self) => index === self.findIndex((s) => s.value === suggestion.value));

    uniqueSuggestions.sort((a, b) => {
        const aStartsWith = a.label.toLowerCase().startsWith(searchTerm.toLowerCase());
        const bStartsWith = b.label.toLowerCase().startsWith(searchTerm.toLowerCase());

        if (aStartsWith && !bStartsWith) return -1;
        if (!aStartsWith && bStartsWith) return 1;
        return a.label.localeCompare(b.label);
    });

    suggestionsSearch.value = uniqueSuggestions.slice(0, 8);
}

function selectRegion(suggestion) {
    filtres.value.region = suggestion.value;
    suggestionsRegions.value = [];
    // Forcer la mise à jour du tableau
    fetchAgences();
}

function selectSearchSuggestion(suggestion) {
    filtres.value.search = suggestion.value;
    suggestionsSearch.value = [];
    // Forcer la mise à jour du tableau
    fetchAgences();
}

function highlightMatch(text, searchTerm) {
    if (!searchTerm) return text;

    const regex = new RegExp(`(${searchTerm.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
    return text.replace(regex, '<mark class="bg-yellow-200 font-semibold">$1</mark>');
}

function allerPage(page: number) {
    if (pagination.value) {
        pageAgences.value = page;
        fetchAgences();
    }
}

function pagePrecedente() {
    if (pagination.value && pageAgences.value > 1) {
        pageAgences.value--;
        fetchAgences();
    }
}

function pageSuivante() {
    if (pagination.value && pageAgences.value < pagination.value.last_page) {
        pageAgences.value++;
        fetchAgences();
    }
}

// Méthodes utilitaires
function formatCurrency(amount) {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XAF',
    }).format(amount || 0);
}

function formatNumber(number) {
    return new Intl.NumberFormat('fr-FR').format(number || 0);
}

function getTypeLabel(type) {
    const types = {
        entrepot: 'Entrepôt',
        depot_principale: 'Dépôt Principal',
        agence: 'Agence',
        bureau: 'Bureau',
        direction: 'Direction',
    };
    return types[type] || type;
}

function getStatutLabel(statut) {
    const statuts = {
        active: 'Active',
        inactive: 'Inactive',
        en_construction: 'En Construction',
        fermee: 'Fermée',
    };
    return statuts[statut] || statut;
}

function getTypeBadgeClass(type) {
    const classes = {
        entrepot: 'bg-orange-100 text-orange-800',
        depot_principale: 'bg-purple-100 text-purple-800',
        agence: 'bg-blue-100 text-blue-800',
        bureau: 'bg-green-100 text-green-800',
        direction: 'bg-indigo-100 text-indigo-800',
    };
    return classes[type] || 'bg-gray-100 text-gray-800';
}

function getStatutBadgeClass(statut) {
    const classes = {
        active: 'bg-green-100 text-green-800',
        inactive: 'bg-red-100 text-red-800',
        en_construction: 'bg-yellow-100 text-yellow-800',
        fermee: 'bg-gray-100 text-gray-800',
    };
    return classes[statut] || 'bg-gray-100 text-gray-800';
}

function showToast(message, type = 'info', duration = 3000) {
    // Nettoyer les intervalles existants
    if (toast.value.interval) {
        clearInterval(toast.value.interval);
    }

    toast.value = {
        show: true,
        message: message,
        type: type,
        progress: 0,
        interval: null,
    };

    // Démarrer la barre de progression
    let currentProgress = 0;
    const interval = setInterval(() => {
        currentProgress += 100 / (duration / 100); // Calculer l'incrément basé sur la durée
        if (currentProgress >= 100) {
            clearInterval(interval);
            toast.value.progress = 100;
        } else {
            toast.value.progress = currentProgress;
        }
    }, 100); // Mettre à jour toutes les 100ms

    toast.value.interval = interval;

    setTimeout(() => {
        toast.value.show = false;
        if (toast.value.interval) {
            clearInterval(toast.value.interval);
        }
    }, duration);
}

function hideToast() {
    toast.value.show = false;
    toast.value.progress = 0;
    if (toast.value.interval) {
        clearInterval(toast.value.interval);
    }
}

// Watchers
watch(
    filtres,
    () => {
        pageAgences.value = 1;
        if (pagination.value) {
            pagination.value.current_page = 1;
        }
        // Recherche dynamique avec debounce
        if (searchTimeout.value) {
            clearTimeout(searchTimeout.value);
        }
        searchTimeout.value = setTimeout(() => {
            fetchAgences();
        }, 300); // Délai de 300ms
    },
    { deep: true },
);

// Watcher pour les suggestions de région
watch(
    () => filtres.value.region,
    (newValue) => {
        if (newValue && newValue.length > 0) {
            updateSuggestionsRegions(newValue);
        } else {
            suggestionsRegions.value = [];
        }
    },
);

// Watcher pour les suggestions de recherche globale
watch(
    () => filtres.value.search,
    (newValue) => {
        if (newValue && newValue.length > 0) {
            updateSuggestionsSearch(newValue);
        } else {
            suggestionsSearch.value = [];
        }
    },
);

// Watcher pour mettre à jour l'identifiant quand le type d'agence change
watch(
    () => form.value.type_agence,
    (newType) => {
        if (newType && !editedAgence.value) {
            // Seulement pour les nouvelles agences
            form.value.identifiant = genererIdentifiantAgence(newType);
        }
    },
);

// Initialisation
useDataRefresh(['agences', 'villes'], async () => {
    await Promise.all([fetchAgences(), fetchStatistiques(), fetchRegions(), fetchVilles()]);
});

onMounted(() => {
    fetchAgences();
    fetchStatistiques();
    fetchRegions();
    fetchVilles();

    // Fermer les suggestions quand on clique ailleurs
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.relative')) {
            suggestionsRegions.value = [];
            suggestionsSearch.value = [];
        }
    });
});
</script>

<style module>
th,
td {
    font-size: 0.875rem;
}

/* Styles pour les badges */
.badge {
    @apply rounded-full px-2 py-1 text-xs font-medium;
}

/* Animation pour les modals */
.modal-enter-active,
.modal-leave-active {
    transition: opacity 0.3s ease;
}

.modal-enter-from,
.modal-leave-to {
    opacity: 0;
}

/* Styles pour les onglets */
.tab-active {
    @apply border-blue-500 text-blue-600;
}

.tab-inactive {
    @apply border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700;
}

/* Animation pour le toast */
.toast-enter-active,
.toast-leave-active {
    transition: all 0.3s ease-out;
}

.toast-enter-from,
.toast-leave-to {
    opacity: 0;
    transform: translateY(-20px);
}
</style>
