<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <h1 class="mb-6 text-3xl font-bold text-blue-700">
            📋 {{ filtres.converti === 'oui' ? 'Factures Converties' : 'Consultation des Proformas' }}
        </h1>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-1 gap-3 md:grid-cols-5">
            <div class="rounded-lg border-l-4 border-blue-500 bg-white p-3 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-blue-100 p-1.5">
                        <svg class="h-4 w-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                            ></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-xs font-medium text-gray-600">Total Proformas</p>
                        <p class="text-lg font-bold text-gray-900">{{ stats.totalProformas }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border-l-4 border-green-500 bg-white p-3 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-green-100 p-1.5">
                        <svg class="h-4 w-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                            ></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-xs font-medium text-gray-600">Montant Total</p>
                        <p class="text-lg font-bold text-gray-900">{{ formatMontant(stats.montantTotal) }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border-l-4 border-yellow-500 bg-white p-3 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-yellow-100 p-1.5">
                        <svg class="h-4 w-4 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                            ></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-xs font-medium text-gray-600">En Attente</p>
                        <p class="text-lg font-bold text-gray-900">{{ stats.enAttente }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border-l-4 border-purple-500 bg-white p-3 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-purple-100 p-1.5">
                        <svg class="h-4 w-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-xs font-medium text-gray-600">Convertis</p>
                        <p class="text-lg font-bold text-gray-900">{{ stats.convertis }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border-l-4 border-indigo-500 bg-white p-3 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-indigo-100 p-1.5">
                        <svg class="h-4 w-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"
                            ></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-xs font-medium text-gray-600">CA Convertis</p>
                        <p class="text-lg font-bold text-gray-900">{{ formatMontant(stats.montantConvertis || 0) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Barre de recherche avancée -->
        <div class="mb-6 rounded-xl border border-gray-200 bg-gray-50 p-6">
            <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold text-gray-800">🔍 Recherche avancée des Proformas</h3>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <!-- Informations de base -->
                <div class="relative">
                    <label class="mb-1 block text-sm font-medium text-gray-700">Code facture</label>
                    <input
                        v-model="filtres.code_facture"
                        placeholder="FACVTD..."
                        @input="searchCodeFacture"
                        @focus="showCodeFactureSuggestions = true"
                        @blur="hideCodeFactureSuggestions"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    />

                    <!-- Suggestions Code Facture -->
                    <div
                        v-if="showCodeFactureSuggestions && codeFactureSuggestions.length > 0"
                        class="absolute z-10 mt-1 max-h-48 w-full overflow-y-auto rounded-lg border border-gray-300 bg-white shadow-lg"
                    >
                        <div
                            v-for="suggestion in codeFactureSuggestions"
                            :key="suggestion"
                            @click="selectCodeFacture(suggestion)"
                            class="cursor-pointer px-3 py-2 text-sm hover:bg-blue-50"
                        >
                            {{ suggestion }}
                        </div>
                    </div>
                </div>

                <div class="relative">
                    <label class="mb-1 block text-sm font-medium text-gray-700">Client</label>
                    <input
                        v-model="filtres.client"
                        placeholder="Nom du client"
                        @input="searchClients"
                        @focus="showClientSuggestions = true"
                        @blur="hideClientSuggestions"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    />

                    <!-- Suggestions Clients -->
                    <div
                        v-if="showClientSuggestions && clientSuggestions.length > 0"
                        class="absolute z-10 mt-1 max-h-48 w-full overflow-y-auto rounded-lg border border-gray-300 bg-white shadow-lg"
                    >
                        <div
                            v-for="suggestion in clientSuggestions"
                            :key="suggestion"
                            @click="selectClient(suggestion)"
                            class="cursor-pointer px-3 py-2 text-sm hover:bg-blue-50"
                        >
                            {{ suggestion }}
                        </div>
                    </div>
                </div>

                <div class="relative">
                    <label class="mb-1 block text-sm font-medium text-gray-700">Commercial</label>
                    <input
                        v-model="filtres.commercial"
                        placeholder="Nom du commercial"
                        @input="searchCommerciaux"
                        @focus="showCommercialSuggestions = true"
                        @blur="hideCommercialSuggestions"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    />

                    <!-- Suggestions Commerciaux -->
                    <div
                        v-if="showCommercialSuggestions && commercialSuggestions.length > 0"
                        class="absolute z-10 mt-1 max-h-48 w-full overflow-y-auto rounded-lg border border-gray-300 bg-white shadow-lg"
                    >
                        <div
                            v-for="suggestion in commercialSuggestions"
                            :key="suggestion"
                            @click="selectCommercial(suggestion)"
                            class="cursor-pointer px-3 py-2 text-sm hover:bg-blue-50"
                        >
                            {{ suggestion }}
                        </div>
                    </div>
                </div>

                <div class="relative">
                    <label class="mb-1 block text-sm font-medium text-gray-700">Vendeur</label>
                    <input
                        v-model="filtres.vendeur"
                        placeholder="Nom du vendeur"
                        @input="searchVendeurs"
                        @focus="showVendeurSuggestions = true"
                        @blur="hideVendeurSuggestions"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    />

                    <!-- Suggestions Vendeurs -->
                    <div
                        v-if="showVendeurSuggestions && vendeurSuggestions.length > 0"
                        class="absolute z-10 mt-1 max-h-48 w-full overflow-y-auto rounded-lg border border-gray-300 bg-white shadow-lg"
                    >
                        <div
                            v-for="suggestion in vendeurSuggestions"
                            :key="suggestion"
                            @click="selectVendeur(suggestion)"
                            class="cursor-pointer px-3 py-2 text-sm hover:bg-blue-50"
                        >
                            {{ suggestion }}
                        </div>
                    </div>
                </div>

                <!-- Critères financiers -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">TVA (%)</label>
                    <select
                        v-model="filtres.tva"
                        @change="rechercherProformas"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    >
                        <option value="">Tous les taux</option>
                        <option v-for="taux in allTauxTVA" :key="taux" :value="taux">{{ formatTaux(taux) }}%</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Remise (%)</label>
                    <select
                        v-model="filtres.remise"
                        @change="rechercherProformas"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    >
                        <option value="">Toutes les remises</option>
                        <option v-for="taux in allTauxRemise" :key="taux" :value="taux">{{ formatTaux(taux) }}%</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Total TTC min</label>
                    <input
                        v-model="filtres.total_ttc_min"
                        type="number"
                        placeholder="Montant minimum"
                        @input="rechercherProformas"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    />
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Total TTC max</label>
                    <input
                        v-model="filtres.total_ttc_max"
                        type="number"
                        placeholder="Montant maximum"
                        @input="rechercherProformas"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    />
                </div>

                <!-- Mode de paiement -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Mode de paiement</label>
                    <select
                        v-model="filtres.mode_paiement"
                        @change="rechercherProformas"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    >
                        <option value="">Tous les modes</option>
                        <option v-for="mode in allModesPaiement" :key="mode" :value="mode">
                            {{ mode }}
                        </option>
                    </select>
                </div>

                <!-- Conversion -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Conversion</label>
                    <select
                        v-model="filtres.converti"
                        @change="rechercherProformas"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    >
                        <option value="">Tous les proformas</option>
                        <option value="oui">Factures converties</option>
                        <option value="non">Proformas non convertis</option>
                    </select>
                </div>

                <!-- Agence -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Agence</label>
                    <select
                        v-model="filtres.agence_id"
                        @change="rechercherProformas"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    >
                        <option value="">Toutes les agences</option>
                        <option v-for="agence in agences" :key="agence?.id || 'null'" :value="agence?.id || ''">
                            {{ agence?.libelle || 'Agence inconnue' }}
                        </option>
                    </select>
                </div>

                <!-- Article -->
                <div class="relative">
                    <label class="mb-1 block text-sm font-medium text-gray-700">Article</label>
                    <input
                        v-model="filtres.article"
                        placeholder="Nom de l'article"
                        @input="searchArticles"
                        @focus="showArticleSuggestions = true"
                        @blur="hideArticleSuggestions"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    />

                    <!-- Suggestions Articles -->
                    <div
                        v-if="showArticleSuggestions && articleSuggestions.length > 0"
                        class="absolute z-10 mt-1 max-h-48 w-full overflow-y-auto rounded-lg border border-gray-300 bg-white shadow-lg"
                    >
                        <div
                            v-for="suggestion in articleSuggestions"
                            :key="suggestion"
                            @click="selectArticle(suggestion)"
                            class="cursor-pointer px-3 py-2 text-sm hover:bg-blue-50"
                        >
                            {{ suggestion }}
                        </div>
                    </div>
                </div>

                <!-- Dates -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Date début</label>
                    <input
                        v-model="filtres.dateDebut"
                        type="date"
                        @change="rechercherProformas"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    />
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Date fin</label>
                    <input
                        v-model="filtres.dateFin"
                        type="date"
                        @change="rechercherProformas"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    />
                </div>
            </div>

            <!-- Boutons d'action -->
            <div class="mt-6 flex items-center justify-between border-t border-gray-200 pt-4">
                <button
                    @click="reinitialiserFiltres"
                    class="flex items-center gap-2 rounded-lg bg-gray-500 px-4 py-2 text-white shadow hover:bg-gray-600"
                >
                    🔄 Réinitialiser
                </button>

                <button
                    @click="rechercherProformas"
                    class="flex items-center gap-2 rounded-lg bg-blue-600 px-6 py-2 text-white shadow hover:bg-blue-700"
                >
                    🔍 Rechercher
                </button>
            </div>
        </div>

        <!-- Tableau des proformas -->
        <div class="rounded-lg bg-white shadow">
            <div class="border-b border-gray-200 p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-800">
                        📋 {{ filtres.converti === 'oui' ? 'Liste des Factures Converties' : 'Liste des Proformas' }}
                    </h2>
                    <div class="flex space-x-2">
                        <button @click="exporterExcel" class="rounded-md bg-green-100 px-4 py-2 text-green-600 transition-colors hover:bg-green-200">
                            📊 Excel
                        </button>
                        <button @click="exporterPDF" class="rounded-md bg-red-100 px-4 py-2 text-red-600 transition-colors hover:bg-red-200">
                            📄 PDF
                        </button>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Numéro</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Client</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Total TTC</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Conversion</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        <tr v-for="proforma in proformas" :key="proforma.id" class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm font-medium whitespace-nowrap text-gray-900">
                                {{ proforma.code_facture }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span
                                    :class="[
                                        'inline-flex rounded-full px-2 py-1 text-xs font-semibold',
                                        proforma.type_facture === 'proforma' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800',
                                    ]"
                                >
                                    {{ proforma.type_facture === 'proforma' ? 'Proforma' : 'Vente Direct' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                <div>{{ proforma.acheteur }}</div>
                                <div class="text-xs text-gray-500">{{ proforma.client?.nom || 'Client comptoir' }}</div>
                            </td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                {{ formatDate(proforma.created_at) }}
                            </td>
                            <td class="px-6 py-4 text-sm font-semibold whitespace-nowrap text-gray-900">
                                {{ formatMontant(proforma.total_ttc || 0) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span
                                    v-if="proforma.converti"
                                    :class="[
                                        'inline-flex rounded-full px-2 py-1 text-xs font-semibold',
                                        proforma.converti === 'oui' ? 'bg-purple-100 text-purple-800' : 'bg-gray-100 text-gray-800',
                                    ]"
                                >
                                    {{ proforma.converti === 'oui' ? 'Converti' : 'Non converti' }}
                                </span>
                                <span v-else class="inline-flex rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-800">
                                    Non converti
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                <div class="flex space-x-2">
                                    <button @click="voirDetails(proforma)" class="text-blue-600 hover:text-blue-900" title="Voir les détails">
                                        👁️
                                    </button>
                                    <button
                                        v-if="proforma.statut === 'brouillon'"
                                        @click="modifierProforma(proforma)"
                                        class="text-yellow-600 hover:text-yellow-900"
                                        title="Modifier le proforma"
                                    >
                                        ✏️
                                    </button>
                                    <!-- Ne pas afficher le bouton valider si le proforma a déjà un bon de commande -->
                                    <!-- La validation du stock se fera lors de la validation du bon de commande et de la livraison -->
                                    <button
                                        v-if="proforma.statut === 'brouillon' && !proforma.bon_commande_id"
                                        @click="validerProforma(proforma)"
                                        class="text-green-600 hover:text-green-900"
                                        title="Valider le proforma"
                                    >
                                        ✅
                                    </button>
                                    <button
                                        v-if="proforma.statut === 'brouillon'"
                                        @click="annulerProforma(proforma)"
                                        class="text-red-600 hover:text-red-900"
                                        title="Annuler le proforma"
                                    >
                                        ❌
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="border-t border-gray-200 bg-white px-4 py-3 sm:px-6">
                <div class="flex items-center justify-between">
                    <div class="flex flex-1 justify-between sm:hidden">
                        <button
                            @click="pagePrecedente"
                            :disabled="pagination.current_page === 1"
                            class="relative inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                        >
                            Précédent
                        </button>
                        <button
                            @click="pageSuivante"
                            :disabled="pagination.current_page === pagination.last_page"
                            class="relative ml-3 inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50"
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
                                    class="relative inline-flex items-center rounded-l-md border border-gray-300 bg-white px-2 py-2 text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50"
                                >
                                    Précédent
                                </button>
                                <button
                                    @click="pageSuivante"
                                    :disabled="pagination.current_page === pagination.last_page"
                                    class="relative inline-flex items-center rounded-r-md border border-gray-300 bg-white px-2 py-2 text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50"
                                >
                                    Suivant
                                </button>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Détails Proforma -->
        <div v-if="modalDetails" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
            <div
                class="relative top-10 mx-auto max-h-[90vh] w-11/12 overflow-y-auto rounded-md border bg-white p-5 shadow-lg md:w-11/12 lg:w-11/12 xl:w-10/12"
            >
                <div class="mt-3">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900">📋 Détails du Proforma</h3>
                        <button @click="modalDetails = false" class="text-gray-400 hover:text-gray-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <div v-if="proformaSelectionne" class="space-y-4">
                        <!-- Informations générales -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Code Facture</label>
                                <p class="mt-1 font-mono text-sm text-gray-900">{{ proformaSelectionne.code_facture }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Date de création</label>
                                <p class="mt-1 text-sm text-gray-900">{{ formatDate(proformaSelectionne.created_at) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Acheteur</label>
                                <p class="mt-1 text-sm text-gray-900">{{ proformaSelectionne.acheteur }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Vendeur</label>
                                <p class="mt-1 text-sm text-gray-900">{{ proformaSelectionne.vendeur }}</p>
                            </div>
                            <div v-if="proformaSelectionne.client">
                                <label class="block text-sm font-medium text-gray-700">Client</label>
                                <p class="mt-1 text-sm text-gray-900">{{ proformaSelectionne.client.nom }}</p>
                            </div>
                            <div v-if="proformaSelectionne.client_detail">
                                <label class="block text-sm font-medium text-gray-700">Détails client</label>
                                <p class="mt-1 text-sm text-gray-900">{{ proformaSelectionne.client_detail }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Mode de paiement</label>
                                <p class="mt-1 text-sm text-gray-900">{{ proformaSelectionne.mode_paiement }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Acompte</label>
                                <p class="mt-1 text-sm text-gray-900">{{ formatMontant(proformaSelectionne.acompte || 0) }}</p>
                            </div>
                        </div>

                        <!-- Remises et taxes -->
                        <div class="grid grid-cols-3 gap-4 rounded-lg bg-gray-50 p-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-600">Remise globale</label>
                                <p class="mt-1 text-sm font-semibold text-gray-900">{{ displayNumber(proformaSelectionne.remise || 0) }}%</p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600">Escompte</label>
                                <p class="mt-1 text-sm font-semibold text-gray-900">{{ proformaSelectionne.escompte || 0 }}%</p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600">TVA globale</label>
                                <p class="mt-1 text-sm font-semibold text-gray-900">{{ proformaSelectionne.tva || 0 }}%</p>
                            </div>
                        </div>

                        <!-- Articles -->
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Articles</label>
                            <div class="overflow-x-auto rounded-lg border">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-2 py-2 text-left text-xs font-medium whitespace-nowrap text-gray-500">Article</th>
                                            <th class="px-2 py-2 text-center text-xs font-medium whitespace-nowrap text-gray-500">Qté</th>
                                            <th class="px-2 py-2 text-right text-xs font-medium whitespace-nowrap text-gray-500">Prix HT</th>
                                            <th class="px-2 py-2 text-center text-xs font-medium whitespace-nowrap text-gray-500">Remise</th>
                                            <th class="px-2 py-2 text-center text-xs font-medium whitespace-nowrap text-gray-500">TVA</th>
                                            <th class="px-2 py-2 text-right text-xs font-medium whitespace-nowrap text-gray-500">Total HT</th>
                                            <th class="px-2 py-2 text-right text-xs font-medium whitespace-nowrap text-gray-500">Total TTC</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white">
                                        <tr v-for="ligne in proformaSelectionne.lignes" :key="ligne.id">
                                            <td
                                                class="max-w-xs truncate px-2 py-2 text-xs text-gray-900"
                                                :title="ligne.article?.nom || 'Article inconnu'"
                                            >
                                                {{ ligne.article?.nom || 'Article inconnu' }}
                                            </td>
                                            <td class="px-2 py-2 text-center text-xs text-gray-900">{{ displayNumber(ligne.quantite) }}</td>
                                            <td class="px-2 py-2 text-right text-xs text-gray-900">{{ formatMontant(ligne.prix_vente_ht) }}</td>
                                            <td class="px-2 py-2 text-center text-xs text-gray-900">{{ displayNumber(ligne.remise || 0) }}%</td>
                                            <td class="px-2 py-2 text-center text-xs text-gray-900">{{ displayNumber(ligne.taux_tva || 0) }}%</td>
                                            <td class="px-2 py-2 text-right text-xs font-medium text-gray-900">
                                                {{ formatMontant(ligne.total_ligne_ht) }}
                                            </td>
                                            <td class="px-2 py-2 text-right text-xs font-semibold text-gray-900">
                                                {{ formatMontant(ligne.total_ligne_ttc) }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Totaux -->
                        <div class="grid grid-cols-2 gap-4 border-t pt-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Total HT</label>
                                <p class="mt-1 text-lg font-semibold text-gray-900">{{ formatMontant(proformaSelectionne.total_ht || 0) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Total TTC</label>
                                <p class="mt-1 text-lg font-semibold text-blue-600">{{ formatMontant(proformaSelectionne.total_ttc || 0) }}</p>
                            </div>
                        </div>

                        <!-- Statut et conversion -->
                        <div class="grid grid-cols-2 gap-4 border-t pt-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Statut</label>
                                <span :class="getStatutClass(proformaSelectionne.statut)" class="rounded-full px-2 py-1 text-xs font-medium">
                                    {{ getStatutLabel(proformaSelectionne.statut) }}
                                </span>
                            </div>
                            <div v-if="proformaSelectionne.converti">
                                <label class="block text-sm font-medium text-gray-700">Conversion</label>
                                <span class="rounded-full bg-purple-100 px-2 py-1 text-xs font-medium text-purple-800">
                                    {{ proformaSelectionne.converti === 'oui' ? 'Converti' : 'Non converti' }}
                                </span>
                            </div>
                        </div>

                        <!-- Commentaire -->
                        <div v-if="proformaSelectionne.commentaire">
                            <label class="block text-sm font-medium text-gray-700">Commentaire</label>
                            <p class="mt-1 rounded-lg bg-gray-50 p-3 text-sm text-gray-900">{{ proformaSelectionne.commentaire }}</p>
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
                            @click="imprimerProforma(proformaSelectionne)"
                            class="rounded-md bg-blue-600 px-4 py-2 text-white transition-colors hover:bg-blue-700"
                        >
                            🖨️ Imprimer
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Modification du Proforma -->
        <div v-if="modalModification" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
            <div class="relative top-10 mx-auto max-h-[90vh] w-11/12 overflow-y-auto rounded-md border bg-white p-5 shadow-lg md:w-10/12 lg:w-9/12">
                <div class="mt-3">
                    <div class="mb-4 flex items-center justify-between border-b pb-3">
                        <h3 class="text-2xl font-semibold text-gray-900">✏️ Modifier le Proforma</h3>
                        <button @click="modalModification = false" class="text-gray-400 hover:text-gray-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Formulaire de modification -->
                    <div class="space-y-4">
                        <!-- Informations client (non modifiables) -->
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                            <h4 class="mb-3 text-sm font-semibold text-gray-700">ℹ️ Informations Client (non modifiables)</h4>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-600">Type de client</label>
                                    <div class="w-full rounded border bg-gray-100 px-3 py-2 text-gray-700">
                                        {{ formModification.client_type === 'client' ? 'Client enregistré' : 'Client Comptoir' }}
                                    </div>
                                </div>
                                <div v-if="formModification.client_type === 'client'">
                                    <label class="mb-1 block text-sm font-medium text-gray-600">Client</label>
                                    <div class="w-full rounded border bg-gray-100 px-3 py-2 font-medium text-gray-700">
                                        {{ getNomClient(formModification.client_id) }}
                                    </div>
                                </div>
                                <div v-else>
                                    <label class="mb-1 block text-sm font-medium text-gray-600">Détails Client Comptoir</label>
                                    <div class="w-full rounded border bg-gray-100 px-3 py-2 text-gray-700">
                                        {{ formModification.client_detail }}
                                    </div>
                                </div>
                            </div>

                            <div class="mt-3 grid grid-cols-2 gap-4">
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-600">Acheteur</label>
                                    <div class="w-full rounded border bg-gray-100 px-3 py-2 text-gray-700">
                                        {{ formModification.acheteur }}
                                    </div>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-600">TVA Client (%)</label>
                                    <div class="w-full rounded border bg-gray-100 px-3 py-2 text-gray-700">
                                        {{ formModification.tva_global }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Taxes modifiables -->
                        <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                            <h4 class="mb-3 text-sm font-semibold text-blue-700">💰 Taxes et Réductions (modifiables)</h4>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">Remise (%)</label>
                                    <input
                                        v-model.number="formModification.remise_global"
                                        type="number"
                                        min="0"
                                        max="100"
                                        class="w-full rounded border bg-white px-3 py-2"
                                    />
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">Escompte (%)</label>
                                    <input
                                        v-model.number="formModification.escompte_global"
                                        type="number"
                                        min="0"
                                        max="100"
                                        class="w-full rounded border bg-white px-3 py-2"
                                    />
                                </div>
                            </div>
                            <div class="mt-3 grid grid-cols-2 gap-4">
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-600">TVA (%) - Du client</label>
                                    <div class="w-full rounded border bg-gray-100 px-3 py-2 text-gray-700">{{ formModification.tva_global }}%</div>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-600">Précompte (%) - Du client</label>
                                    <div class="w-full rounded border bg-gray-100 px-3 py-2 text-gray-700">
                                        {{ displayNumber(formModification.precompte_global) }}%
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Articles -->
                        <div>
                            <div class="mb-2 flex items-center justify-between">
                                <h4 class="text-lg font-semibold text-gray-800">📦 Articles</h4>
                                <button
                                    @click="ajouterArticleModification"
                                    class="rounded bg-blue-600 px-3 py-1 text-sm text-white hover:bg-blue-700"
                                >
                                    ➕ Ajouter un article
                                </button>
                            </div>
                            <div class="mb-4 space-y-2">
                                <div
                                    v-for="(article, index) in formModification.articles"
                                    :key="index"
                                    class="grid grid-cols-7 items-center gap-2 border-b pb-2"
                                >
                                    <div class="relative col-span-2">
                                        <input
                                            v-model="article.nom"
                                            type="text"
                                            class="w-full rounded border px-2 py-1 text-sm"
                                            placeholder="Nom article"
                                            @input="searchArticlesModification(index)"
                                            @focus="article.showSuggestions = true"
                                            @blur="hideArticleSuggestionsModification(index)"
                                        />
                                        <!-- Suggestions Articles -->
                                        <div
                                            v-if="article.showSuggestions && article.suggestions && article.suggestions.length > 0"
                                            class="absolute z-10 mt-1 max-h-48 w-full overflow-y-auto rounded-lg border border-gray-300 bg-white shadow-lg"
                                        >
                                            <div
                                                v-for="suggestion in article.suggestions"
                                                :key="suggestion.nom"
                                                @mousedown="selectArticleModification(index, suggestion)"
                                                class="cursor-pointer px-3 py-2 text-sm hover:bg-blue-50"
                                            >
                                                <div class="font-medium">{{ suggestion.nom }}</div>
                                                <div class="text-xs text-gray-500">
                                                    {{ formatMontant(suggestion.prix_vente_ht) }} - Stock:
                                                    {{ displayNumber(suggestion.stock_actuel) }} {{ suggestion.unite }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <input
                                            v-model.number="article.quantite"
                                            type="number"
                                            min="1"
                                            class="w-full rounded border px-2 py-1 text-sm"
                                            placeholder="Qté"
                                        />
                                    </div>
                                    <div>
                                        <input
                                            v-model="article.unite"
                                            type="text"
                                            class="w-full rounded border px-2 py-1 text-sm"
                                            placeholder="Unité"
                                        />
                                    </div>
                                    <div>
                                        <input
                                            v-model.number="article.prix_vente_ht"
                                            type="number"
                                            min="0"
                                            class="w-full rounded border px-2 py-1 text-sm"
                                            placeholder="Prix HT"
                                        />
                                    </div>
                                    <div class="text-right text-sm font-semibold">
                                        {{ formatMontant(article.quantite * article.prix_vente_ht) }}
                                    </div>
                                    <div class="text-center">
                                        <button @click="retirerArticleModification(index)" class="text-red-600 hover:text-red-800" title="Supprimer">
                                            🗑️
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Résumé financier -->
                            <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                                <h4 class="mb-3 text-center text-lg font-semibold text-gray-800">💰 Résumé</h4>
                                <div class="space-y-2 text-sm">
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-700">Total HT Brut :</span>
                                        <span class="font-semibold text-blue-600">{{ formatMontant(totalHTBrutModification) }}</span>
                                    </div>
                                    <div v-if="formModification.remise_global > 0" class="flex justify-between">
                                        <span class="font-medium text-gray-700"
                                            >Remise (-{{ displayNumber(formModification.remise_global) }}%) :</span
                                        >
                                        <span class="font-semibold text-red-600">-{{ formatMontant(montantRemiseModification) }}</span>
                                    </div>
                                    <div v-if="formModification.escompte_global > 0" class="flex justify-between">
                                        <span class="font-medium text-gray-700">Escompte (+{{ formModification.escompte_global }}%) :</span>
                                        <span class="font-semibold text-orange-600">+{{ formatMontant(montantEscompteModification) }}</span>
                                    </div>
                                    <div class="flex justify-between border-t pt-2">
                                        <span class="font-medium text-gray-700">Total HT Net :</span>
                                        <span class="font-semibold text-blue-700">{{ formatMontant(totalHTNetModification) }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-700">TVA (+{{ formModification.tva_global }}%) :</span>
                                        <span class="font-semibold text-yellow-600">+{{ formatMontant(montantTVAModification) }}</span>
                                    </div>
                                    <div v-if="formModification.precompte_global > 0" class="flex justify-between">
                                        <span class="font-medium text-gray-700"
                                            >Précompte (+{{ displayNumber(formModification.precompte_global) }}%) :</span
                                        >
                                        <span class="font-semibold text-purple-600">+{{ formatMontant(montantPrecompteModification) }}</span>
                                    </div>
                                    <div class="flex justify-between border-t pt-2">
                                        <span class="font-medium text-gray-700">Total TTC :</span>
                                        <span class="text-lg font-bold text-green-700">{{ formatMontant(totalTTCModification) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="flex justify-end gap-3 border-t pt-4">
                            <button @click="modalModification = false" class="rounded bg-gray-200 px-4 py-2 text-gray-800 hover:bg-gray-300">
                                Annuler
                            </button>
                            <button @click="sauvegarderModification" class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">
                                ✅ Enregistrer les modifications
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { displayNumber } from '@/lib/numberDisplay';
import { getDownloadUrl } from '@/utils/url';
import { computed, onMounted, reactive, ref } from 'vue';
import axiosInstance from '../../lib/axios';

// Types
interface Proforma {
    id: number;
    code_facture: string;
    acheteur: string;
    vendeur: string;
    client?: { nom: string };
    client_detail?: string;
    created_at: string;
    total_ht?: number;
    total_ttc?: number;
    type_facture: string;
    statut: string;
    mode_paiement: string;
    acompte: number;
    remise: number;
    escompte: number;
    tva: number;
    converti?: string;
    commentaire?: string;
    lignes?: any[];
}

// États réactifs
const proformas = ref<Proforma[]>([]);
const stats = reactive({
    totalProformas: 0,
    montantTotal: 0,
    enAttente: 0,
    convertis: 0,
    montantConvertis: 0,
});

const filtres = reactive({
    code_facture: '',
    client: '',
    commercial: '',
    vendeur: '',
    agence_id: '',
    agence_uuid: null,
    article: '',
    tva: '',
    remise: '',
    mode_paiement: '',
    total_ttc_min: '',
    total_ttc_max: '',
    dateDebut: '',
    dateFin: '',
    converti: '',
});

// Variables pour l'autocomplétion
const showCodeFactureSuggestions = ref(false);
const showClientSuggestions = ref(false);
const showCommercialSuggestions = ref(false);
const showVendeurSuggestions = ref(false);
const showArticleSuggestions = ref(false);

const codeFactureSuggestions = ref<string[]>([]);
const clientSuggestions = ref<string[]>([]);
const commercialSuggestions = ref<string[]>([]);
const vendeurSuggestions = ref<string[]>([]);
const articleSuggestions = ref<string[]>([]);

// Données pour l'autocomplétion
const allCodeFactures = ref<string[]>([]);
const allClients = ref<string[]>([]);
const allCommerciaux = ref<string[]>([]);
const allVendeurs = ref<string[]>([]);
const agences = ref<any[]>([]);
const allTauxTVA = ref<number[]>([]);
const allTauxRemise = ref<number[]>([]);
const allModesPaiement = ref<string[]>([]);
const allArticles = ref<string[]>([]);
const allArticlesDetails = ref<any[]>([]); // Articles avec tous leurs détails pour l'autocomplétion

const pagination = reactive({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0,
    from: 0,
    to: 0,
});

const modalDetails = ref(false);
const proformaSelectionne = ref<Proforma | null>(null);

// Modal de modification
const modalModification = ref(false);
const proformaEnModification = ref<Proforma | null>(null);

// Formulaire de modification
const formModification = reactive({
    client_type: 'client',
    client_id: '',
    client_uuid: null,
    client_detail: '',
    agence_id: '',
    agence_uuid: null,
    commercial_id: '',
    commercial_uuid: null,
    acheteur: '',
    vendeur_id: '',
    vendeur_uuid: null,
    remise_global: 0,
    escompte_global: 0,
    tva_global: 0,
    precompte_global: 0,
    articles: [] as any[],
});

// Computed properties pour le formulaire de modification
const totalHTBrutModification = computed(() => {
    return formModification.articles.reduce((total: number, art: any) => {
        return total + (art.quantite || 0) * (art.prix_vente_ht || 0);
    }, 0);
});

const montantRemiseModification = computed(() => {
    return (totalHTBrutModification.value * (formModification.remise_global || 0)) / 100;
});

const montantEscompteModification = computed(() => {
    const baseApresRemise = totalHTBrutModification.value - montantRemiseModification.value;
    return (baseApresRemise * (formModification.escompte_global || 0)) / 100;
});

const totalHTNetModification = computed(() => {
    return totalHTBrutModification.value - montantRemiseModification.value + montantEscompteModification.value;
});

const montantTVAModification = computed(() => {
    return (totalHTNetModification.value * (formModification.tva_global || 0)) / 100;
});

const montantPrecompteModification = computed(() => {
    return (totalHTNetModification.value * (formModification.precompte_global || 0)) / 100;
});

const totalTTCModification = computed(() => {
    return totalHTNetModification.value + montantTVAModification.value + montantPrecompteModification.value;
});

// Méthodes
let derniereRequeteProformas = 0;

const chargerProformas = async () => {
    const identifiantRequete = ++derniereRequeteProformas;

    try {
        const params = {
            page: pagination.current_page,
            type_facture: 'proforma', // Filtrer uniquement les proformas (factures en brouillon)
            ...filtres,
        };

        const response = await axiosInstance.get('/api/proformas/consultation', { params });

        if (identifiantRequete !== derniereRequeteProformas) {
            return;
        }

        proformas.value = response.data.data || [];

        // Mettre à jour la pagination
        if (response.data.pagination) {
            Object.assign(pagination, response.data.pagination);
        }

        // Charger les statistiques
        const statsResponse = await axiosInstance.get('/api/proformas/stats');

        if (identifiantRequete !== derniereRequeteProformas) {
            return;
        }

        Object.assign(stats, statsResponse.data);
    } catch (error) {
        if (identifiantRequete !== derniereRequeteProformas) {
            return;
        }
        console.error('Erreur lors du chargement des proformas:', error);
        proformas.value = [];
    }
};

const rechercherProformas = () => {
    pagination.current_page = 1;
    chargerProformas();
};

const reinitialiserFiltres = () => {
    Object.assign(filtres, {
        code_facture: '',
        client: '',
        commercial: '',
        vendeur: '',
        agence_id: '',
        agence_uuid: null,
        article: '',
        tva: '',
        remise: '',
        mode_paiement: '',
        total_ttc_min: '',
        total_ttc_max: '',
        dateDebut: '',
        dateFin: '',
        converti: '',
    });
    rechercherProformas();
};

const pagePrecedente = () => {
    if (pagination.current_page > 1) {
        pagination.current_page--;
        chargerProformas();
    }
};

const pageSuivante = () => {
    if (pagination.current_page < pagination.last_page) {
        pagination.current_page++;
        chargerProformas();
    }
};

const voirDetails = async (proforma: any) => {
    // Afficher immédiatement la ligne, puis compléter avec le détail complet (lignes incluses)
    proformaSelectionne.value = proforma;
    modalDetails.value = true;

    if (!proforma?.id) {
        return;
    }

    try {
        const response = await axiosInstance.get(`/api/proformas/${proforma.id}/details`);
        proformaSelectionne.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des détails du proforma:', error);
    }
};

const imprimerProforma = (proforma: any) => {
    if (!proforma || !proforma.id) {
        console.error('Proforma invalide');
        return;
    }

    // Ouvrir le PDF dans un nouvel onglet
    const url = getDownloadUrl(`/proforma/${proforma.id}/imprimer`);
    window.open(url, '_blank');
};

const validerProforma = async (proforma: any) => {
    if (
        !confirm(
            `Êtes-vous sûr de vouloir valider le proforma ${proforma.code_facture} ?\n\nCette action va :\n- Déduire les articles du stock\n- Générer les écritures comptables\n- Marquer le proforma comme validé`,
        )
    ) {
        return;
    }

    try {
        await axiosInstance.put(`/proforma/${proforma.id}/valider`);

        // Afficher un message de succès
        alert('Proforma validé avec succès !');

        // Recharger les données
        chargerProformas();
    } catch (error: any) {
        console.error('Erreur lors de la validation:', error);
        alert('Erreur lors de la validation du proforma : ' + (error.response?.data?.error || error.message));
    }
};

const modifierProforma = async (proforma: any) => {
    // Ouvrir le modal de modification
    try {
        const response = await axiosInstance.get(`/proforma/${proforma.id}`);
        const data = response.data;

        // Remplir le formulaire de modification
        formModification.client_type = data.client_type;
        formModification.client_id = data.client_id || '';
        formModification.client_detail = data.client_detail || '';
        formModification.agence_id = data.agence_id;
        formModification.commercial_id = data.commercial_id;
        formModification.acheteur = data.acheteur;
        formModification.vendeur_id = data.vendeur_id;
        formModification.remise_global = data.remise_global || 0;
        formModification.escompte_global = data.escompte_global || 0;
        formModification.tva_global = data.tva_global || 0;
        formModification.precompte_global = data.precompte_global || 0;
        // Initialiser les articles avec les propriétés nécessaires pour l'autocomplétion
        formModification.articles = (data.articles || []).map((article: any) => ({
            ...article,
            showSuggestions: false,
            suggestions: [],
        }));

        proformaEnModification.value = proforma;
        modalModification.value = true;
    } catch (error: any) {
        console.error('❌ Erreur lors du chargement du proforma:', error);
        alert('Erreur lors du chargement du proforma : ' + (error.response?.data?.error || error.message));
    }
};

const ajouterArticleModification = () => {
    formModification.articles.push({
        nom: '',
        quantite: 1,
        unite: '',
        prix_vente_ht: 0,
        showSuggestions: false,
        suggestions: [],
    });
};

const retirerArticleModification = (index: number) => {
    if (confirm('Êtes-vous sûr de vouloir retirer cet article ?')) {
        formModification.articles.splice(index, 1);
    }
};

// Fonctions pour l'autocomplétion des articles dans le modal de modification
const searchArticlesModification = (index: number) => {
    const article = formModification.articles[index];
    const searchTerm = article.nom.toLowerCase();

    if (searchTerm.length < 2) {
        article.suggestions = [];
        return;
    }

    article.suggestions = allArticlesDetails.value.filter((art: any) => art.nom.toLowerCase().includes(searchTerm));
    article.showSuggestions = true;
};

const selectArticleModification = (index: number, articleData: any) => {
    const article = formModification.articles[index];
    article.nom = articleData.nom;
    article.unite = articleData.unite || 'Unité';
    article.prix_vente_ht = articleData.prix_vente_ht || 0;
    article.showSuggestions = false;
    article.suggestions = [];
};

const hideArticleSuggestionsModification = (index: number) => {
    setTimeout(() => {
        if (formModification.articles[index]) {
            formModification.articles[index].showSuggestions = false;
        }
    }, 200);
};

const getNomClient = (clientId: any) => {
    if (!clientId) return 'Non défini';
    // Chercher le client dans proformaEnModification
    if (proformaEnModification.value && proformaEnModification.value.client) {
        return proformaEnModification.value.client.nom;
    }
    return `Client #${clientId}`;
};

const sauvegarderModification = async () => {
    if (!proformaEnModification.value) return;

    // Validation des champs obligatoires
    if (formModification.client_type === 'client' && !formModification.client_id) {
        alert('Veuillez sélectionner un client');
        return;
    }
    if (formModification.client_type === 'comptoir' && !formModification.client_detail.trim()) {
        alert('Veuillez saisir les détails du client comptoir');
        return;
    }
    if (!formModification.acheteur.trim()) {
        alert("Veuillez saisir le nom de l'acheteur");
        return;
    }

    try {
        const payload = {
            client_type: formModification.client_type,
            client_id: formModification.client_id,
            client_uuid: formModification.client_uuid ?? null,
            client_detail: formModification.client_detail,
            agence_id: formModification.agence_id,
            agence_uuid: formModification.agence_uuid ?? null,
            commercial_id: formModification.commercial_id,
            commercial_uuid: formModification.commercial_uuid ?? null,
            acheteur: formModification.acheteur,
            vendeur_id: formModification.vendeur_id,
            vendeur_uuid: formModification.vendeur_uuid ?? null,
            vendeur: '', // Sera calculé par le backend
            remise_global: formModification.remise_global,
            escompte_global: formModification.escompte_global,
            tva_global: formModification.tva_global,
            precompte_global: formModification.precompte_global,
            mode_paiement: 'APRES_VALIDATION',
            acompte: 0,
            articles: formModification.articles.map((article: any) => ({
                article_id: article.article_id ?? article.id ?? null,
                article_uuid: article.article_uuid ?? article.uuid ?? null,
                nom: article.nom,
                quantite: article.quantite,
                unite: article.unite,
                prix_vente_ht: article.prix_vente_ht,
            })),
        };

        window.$uuid?.resolveUuids(payload, {
            client: clients.value,
            agence: agences.value,
        });

        const response = await axiosInstance.put(`/proforma/${proformaEnModification.value.id}`, payload);

        // Afficher un message de succès
        alert(`✅ Proforma ${response.data.code_facture} mis à jour avec succès !`);

        // Fermer le modal et recharger les données
        modalModification.value = false;
        chargerProformas();
    } catch (error: any) {
        console.error('❌ Erreur lors de la sauvegarde:', error);
        alert('Erreur lors de la mise à jour du proforma : ' + (error.response?.data?.error || error.message));
    }
};

const annulerProforma = async (proforma: any) => {
    // Vérifier que le proforma peut être annulé
    if (['validee', 'validée', 'annule', 'annulee', 'annulée'].includes(proforma.statut)) {
        const statutLibelle = proforma.statut === 'validee' || proforma.statut === 'validée' ? 'validé' : 'déjà annulé';
        alert(`❌ Ce proforma ne peut pas être annulé car il est ${statutLibelle}.`);
        return;
    }

    if (
        !confirm(
            `⚠️ Êtes-vous sûr de vouloir annuler le proforma ${proforma.code_facture} ?\n\nCette action va :\n- Marquer le proforma comme annulé\n- Le proforma ne pourra plus être modifié\n\nCette action est irréversible.`,
        )
    ) {
        return;
    }

    try {
        await axiosInstance.put(`/proforma/${proforma.id}/annuler`);

        // Afficher un message de succès
        alert('✅ Proforma annulé avec succès !');

        // Recharger les données
        chargerProformas();
    } catch (error: any) {
        console.error("Erreur lors de l'annulation:", error);
        const errorMessage = error.response?.data?.error || error.message || 'Une erreur est survenue';
        alert("❌ Erreur lors de l'annulation du proforma : " + errorMessage);
    }
};

const exporterExcel = () => {
    // Logique d'export Excel
};

const exporterPDF = () => {
    // Logique d'export PDF
};

const formatMontant = (montant: number) => {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XAF',
    }).format(montant || 0);
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('fr-FR');
};

const getStatutClass = (statut: string) => {
    const classes: Record<string, string> = {
        en_attente: 'bg-yellow-100 text-yellow-800',
        valide: 'bg-green-100 text-green-800',
        converti: 'bg-purple-100 text-purple-800',
        expire: 'bg-red-100 text-red-800',
        annule: 'bg-gray-100 text-gray-800',
        brouillon: 'bg-yellow-100 text-yellow-800',
    };
    return classes[statut] || 'bg-gray-100 text-gray-800';
};

const getStatutLabel = (statut: string) => {
    const labels: Record<string, string> = {
        en_attente: 'En attente',
        valide: 'Validé',
        converti: 'Converti en facture',
        expire: 'Expiré',
        annule: 'Annulé',
        brouillon: 'En attente de validation',
    };
    return labels[statut] || statut;
};

// Fonction pour formater les taux (TVA, remise)
const formatTaux = (taux: number) => {
    if (taux === null || taux === undefined || isNaN(taux)) {
        return '0';
    }

    const valeur = parseFloat(taux.toString());

    // Si c'est un nombre entier, l'afficher sans décimales
    if (Number.isInteger(valeur)) {
        return valeur.toString();
    }

    // Pour les nombres décimaux, afficher avec le bon nombre de décimales
    const valeurStr = valeur.toString();

    // Si c'est un nombre entier dans la string (ex: "19.0"), afficher sans décimales
    if (valeurStr.endsWith('.0')) {
        return Math.floor(valeur).toString();
    }

    // Sinon, afficher avec les décimales présentes
    return valeurStr;
};

// Méthodes d'autocomplétion
const searchCodeFacture = () => {
    const searchTerm = filtres.code_facture.toLowerCase();
    codeFactureSuggestions.value = allCodeFactures.value.filter((code) => code.toLowerCase().includes(searchTerm));
};

const selectCodeFacture = (code: string) => {
    filtres.code_facture = code;
    showCodeFactureSuggestions.value = false;
    rechercherProformas();
};

const searchClients = () => {
    const searchTerm = filtres.client.toLowerCase();
    clientSuggestions.value = allClients.value.filter((client) => client.toLowerCase().includes(searchTerm));
};

const selectClient = (client: string) => {
    filtres.client = client;
    showClientSuggestions.value = false;
    rechercherProformas();
};

const searchCommerciaux = () => {
    const searchTerm = filtres.commercial.toLowerCase();
    commercialSuggestions.value = allCommerciaux.value.filter((commercial) => commercial.toLowerCase().includes(searchTerm));
};

const selectCommercial = (commercial: string) => {
    filtres.commercial = commercial;
    showCommercialSuggestions.value = false;
    rechercherProformas();
};

const searchVendeurs = () => {
    const searchTerm = filtres.vendeur.toLowerCase();
    vendeurSuggestions.value = allVendeurs.value.filter((vendeur) => vendeur.toLowerCase().includes(searchTerm));
};

const selectVendeur = (vendeur: string) => {
    filtres.vendeur = vendeur;
    showVendeurSuggestions.value = false;
    rechercherProformas();
};

const searchArticles = () => {
    const searchTerm = filtres.article.toLowerCase();
    articleSuggestions.value = allArticles.value.filter((article) => article.toLowerCase().includes(searchTerm));
};

const selectArticle = (article: string) => {
    filtres.article = article;
    showArticleSuggestions.value = false;
    rechercherProformas();
};

// Méthodes pour masquer les suggestions
const hideCodeFactureSuggestions = () => {
    setTimeout(() => (showCodeFactureSuggestions.value = false), 200);
};

const hideClientSuggestions = () => {
    setTimeout(() => (showClientSuggestions.value = false), 200);
};

const hideCommercialSuggestions = () => {
    setTimeout(() => (showCommercialSuggestions.value = false), 200);
};

const hideVendeurSuggestions = () => {
    setTimeout(() => (showVendeurSuggestions.value = false), 200);
};

const hideArticleSuggestions = () => {
    setTimeout(() => (showArticleSuggestions.value = false), 200);
};

// Charger les données pour l'autocomplétion
const chargerDonneesAutocompletion = async () => {
    try {
        // Charger les agences
        const agencesResponse = await axiosInstance.get('/api/proformas/agences');
        agences.value = agencesResponse.data || [];

        // Charger les taux de TVA
        const tvaResponse = await axiosInstance.get('/api/proformas/taux-tva');
        allTauxTVA.value = (tvaResponse.data || []).map((tva: any) => tva.taux).filter(Boolean);

        // Charger les taux de remise
        const remiseResponse = await axiosInstance.get('/api/proformas/taux-remise');
        allTauxRemise.value = (remiseResponse.data || []).map((remise: any) => remise.taux).filter(Boolean);

        // Charger les modes de paiement
        const modesResponse = await axiosInstance.get('/api/proformas/modes-paiement');
        allModesPaiement.value = (modesResponse.data || []).map((mode: any) => mode.libelle).filter(Boolean);

        // Charger les articles
        const articlesResponse = await axiosInstance.get('/api/proformas/articles');
        allArticlesDetails.value = articlesResponse.data || []; // Stocker tous les détails des articles
        allArticles.value = (articlesResponse.data || []).map((article: any) => article.nom).filter(Boolean);

        // Charger les clients
        const clientsResponse = await axiosInstance.get('/api/proformas/clients');
        allClients.value = (clientsResponse.data || []).map((client: any) => client.nom).filter(Boolean);

        // Charger les commerciaux
        const commerciauxResponse = await axiosInstance.get('/api/proformas/commerciaux');
        allCommerciaux.value = (commerciauxResponse.data || []).map((commercial: any) => commercial.nom).filter(Boolean);

        // Charger les vendeurs
        const vendeursResponse = await axiosInstance.get('/api/proformas/vendeurs');
        allVendeurs.value = (vendeursResponse.data || []).map((vendeur: any) => vendeur.nom).filter(Boolean);

        // Charger les codes factures (uniquement les proformas)
        const facturesResponse = await axiosInstance.get('/api/proformas/codes-factures', {
            params: { type_facture: 'proforma' },
        });
        allCodeFactures.value = (facturesResponse.data || []).map((facture: any) => facture.code_facture).filter(Boolean);
    } catch (error) {
        console.error("Erreur lors du chargement des données d'autocomplétion:", error);
        // Initialiser avec des tableaux vides en cas d'erreur
        agences.value = [];
        allTauxTVA.value = [];
        allTauxRemise.value = [];
        allModesPaiement.value = [];
        allArticles.value = [];
        allClients.value = [];
        allCommerciaux.value = [];
        allVendeurs.value = [];
        allCodeFactures.value = [];
    }
};

// Initialisation
onMounted(() => {
    chargerProformas();
    chargerDonneesAutocompletion();
});
</script>

<style scoped>
/* Styles personnalisés si nécessaire */
</style>
