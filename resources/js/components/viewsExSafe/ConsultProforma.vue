<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <div class="mb-6 flex items-center justify-between">
            <h1 class="text-3xl font-bold" :class="isConsultationMode ? 'text-blue-700' : isActionMode ? 'text-orange-700' : 'text-blue-700'">
                {{
                    isConsultationMode
                        ? '📋 Afficher les Proformas'
                        : isActionMode
                          ? '⚙️ Actions sur les Proformas'
                          : filtres.converti === 'oui'
                            ? 'Factures Converties'
                            : 'Consultation des Proformas'
                }}
            </h1>
        </div>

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

                <div class="flex gap-3">
                    <button
                        @click="rechercherProformas"
                        class="flex items-center gap-2 rounded-lg bg-blue-600 px-6 py-2 text-white shadow hover:bg-blue-700"
                    >
                        🔍 Rechercher
                    </button>

                    <button
                        @click="ouvrirModalNoteListe"
                        class="flex items-center gap-2 rounded-lg bg-purple-600 px-6 py-2 text-white shadow hover:bg-purple-700"
                    >
                        📄 Imprimer la liste
                    </button>
                </div>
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

            <div class="overflow-x-auto" :class="{ 'min-h-96': proformas.length > 0 && proformas.length <= 3 }">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Code proforma</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Client</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Total TTC</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Créé par</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        <tr
                            v-for="proforma in proformas"
                            :key="proforma.id"
                            :class="[
                                'border-b',
                                proforma.statut === 'annule' ||
                                proforma.statut === 'annulé' ||
                                proforma.statut === 'annulee' ||
                                proforma.statut === 'annulée'
                                    ? 'border-red-200 bg-red-50 hover:bg-red-100'
                                    : 'border-gray-200 hover:bg-gray-50',
                            ]"
                        >
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    :class="[
                                        'text-sm',
                                        proforma.statut === 'annule' ||
                                        proforma.statut === 'annulé' ||
                                        proforma.statut === 'annulee' ||
                                        proforma.statut === 'annulée'
                                            ? 'text-red-600'
                                            : 'text-gray-900',
                                    ]"
                                >
                                    {{ formatDate(proforma.created_at) }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    :class="[
                                        'text-sm font-medium',
                                        proforma.statut === 'annule' ||
                                        proforma.statut === 'annulé' ||
                                        proforma.statut === 'annulee' ||
                                        proforma.statut === 'annulée'
                                            ? 'text-red-600'
                                            : 'text-blue-600',
                                    ]"
                                >
                                    {{ proforma.code_facture || proforma.code_proforma || 'N/A' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    :class="[
                                        'text-sm',
                                        proforma.statut === 'annule' ||
                                        proforma.statut === 'annulé' ||
                                        proforma.statut === 'annulee' ||
                                        proforma.statut === 'annulée'
                                            ? 'text-red-600'
                                            : 'text-gray-900',
                                    ]"
                                >
                                    {{ proforma.acheteur }}
                                </div>
                                <div
                                    :class="[
                                        'text-xs',
                                        proforma.statut === 'annule' ||
                                        proforma.statut === 'annulé' ||
                                        proforma.statut === 'annulee' ||
                                        proforma.statut === 'annulée'
                                            ? 'text-red-400'
                                            : 'text-gray-500',
                                    ]"
                                >
                                    {{ proforma.client?.nom || 'Client comptoir' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    :class="[
                                        'text-sm font-semibold',
                                        proforma.statut === 'annule' ||
                                        proforma.statut === 'annulé' ||
                                        proforma.statut === 'annulee' ||
                                        proforma.statut === 'annulée'
                                            ? 'text-red-600'
                                            : 'text-gray-900',
                                    ]"
                                >
                                    {{ formatMontant(proforma.total_ttc || 0) }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex flex-col items-start gap-1">
                                    <span
                                        v-if="proforma.statut === 'en_attente'"
                                        class="inline-flex rounded-full bg-yellow-100 px-2 py-1 text-xs font-semibold text-yellow-800"
                                    >
                                        En attente
                                    </span>
                                    <span
                                        v-else-if="proforma.statut === 'confirme' || proforma.statut === 'confirmé'"
                                        class="inline-flex rounded-full bg-purple-100 px-2 py-1 text-xs font-semibold text-purple-800"
                                    >
                                        Confirmé
                                    </span>
                                    <span
                                        v-else-if="
                                            proforma.statut === 'validee' ||
                                            proforma.statut === 'validée' ||
                                            proforma.statut === 'valide' ||
                                            proforma.statut === 'validé'
                                        "
                                        class="inline-flex rounded-full bg-green-100 px-2 py-1 text-xs font-semibold text-green-800"
                                    >
                                        Validé
                                    </span>
                                    <span
                                        v-else-if="
                                            proforma.statut === 'annulee' ||
                                            proforma.statut === 'annulée' ||
                                            proforma.statut === 'annule' ||
                                            proforma.statut === 'annulé'
                                        "
                                        class="inline-flex rounded-full bg-red-100 px-2 py-1 text-xs font-semibold text-red-800"
                                    >
                                        Annulé
                                    </span>
                                    <span
                                        v-else-if="proforma.converti && proforma.converti === 'oui'"
                                        class="inline-flex rounded-full bg-green-100 px-2 py-1 text-xs font-semibold text-green-800"
                                    >
                                        Converti
                                    </span>
                                    <span v-else class="inline-flex rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-800">
                                        {{ proforma.statut || 'Inconnu' }}
                                    </span>
                                    <span
                                        v-if="
                                            (proforma.statut === 'confirme' || proforma.statut === 'confirmé') &&
                                            proforma.confirme_par_nom &&
                                            proforma.confirme_par_nom !== '-'
                                        "
                                        class="mt-1 text-xs text-gray-600"
                                        title="Confirmé par"
                                    >
                                        {{ proforma.confirme_par_nom }}
                                    </span>
                                    <span
                                        v-if="
                                            (proforma.statut === 'validee' ||
                                                proforma.statut === 'validée' ||
                                                proforma.statut === 'valide' ||
                                                proforma.statut === 'validé') &&
                                            proforma.valide_par_nom &&
                                            proforma.valide_par_nom !== '-'
                                        "
                                        class="mt-1 text-xs text-gray-600"
                                        title="Validé par"
                                    >
                                        {{ proforma.valide_par_nom }}
                                    </span>
                                    <span
                                        v-if="
                                            (proforma.statut === 'annulee' ||
                                                proforma.statut === 'annulée' ||
                                                proforma.statut === 'annule' ||
                                                proforma.statut === 'annulé') &&
                                            proforma.annule_par_nom &&
                                            proforma.annule_par_nom !== '-'
                                        "
                                        class="mt-1 text-xs font-semibold text-red-600"
                                        title="Annulé par"
                                    >
                                        {{ proforma.annule_par_nom }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    :class="[
                                        'text-sm',
                                        proforma.statut === 'annule' ||
                                        proforma.statut === 'annulé' ||
                                        proforma.statut === 'annulee' ||
                                        proforma.statut === 'annulée'
                                            ? 'text-red-600'
                                            : 'text-gray-900',
                                    ]"
                                >
                                    {{ proforma.reference_externe || proforma.cree_par_nom || '-' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                <DocumentActionsMenu
                                    document-type="proforma"
                                    :document-id="proforma.id"
                                    :label="proforma.code_facture || 'proforma'"
                                    @duplicated="chargerProformas"
                                >
                                    <template #default="{ itemClass, close }">
                                        <!-- Bouton Voir détail - toujours visible -->
                                        <button
                                            @click="
                                                voirDetails(proforma);
                                                close();
                                            "
                                            :class="itemClass"
                                            title="Voir les détails"
                                        >
                                            <span aria-hidden="true">👁️</span><span>Voir le détail</span>
                                        </button>
                                        <!-- Autres actions -->
                                        <!-- Bouton Confirmer pour les proformas en attente ou brouillon -->
                                        <button
                                            :disabled="!['en_attente', 'brouillon'].includes(proforma.statut)"
                                            @click="confirmerProforma(proforma)"
                                            :class="itemClass"
                                            title="Confirmer le proforma"
                                        >
                                            <span aria-hidden="true">✔️</span><span>Confirmer</span>
                                        </button>
                                        <button
                                            :disabled="!['en_attente', 'brouillon'].includes(proforma.statut)"
                                            @click="modifierProforma(proforma)"
                                            :class="itemClass"
                                            title="Modifier le proforma"
                                        >
                                            <span aria-hidden="true">✏️</span><span>Modifier</span>
                                        </button>
                                        <!-- Ne pas afficher le bouton valider si le proforma a déjà un bon de commande -->
                                        <!-- La validation du stock se fera lors de la validation du bon de commande et de la livraison -->
                                        <button
                                            :disabled="
                                                proforma.statut !== 'confirme' ||
                                                !!proforma.bon_commande_id ||
                                                !(hasRole('caissier') || hasRole('super_root') || isSuperAdmin)
                                            "
                                            @click="validerProforma(proforma)"
                                            :class="itemClass"
                                            title="Valider le proforma"
                                        >
                                            <span aria-hidden="true">✅</span><span>Valider</span>
                                        </button>
                                        <button
                                            :disabled="!['en_attente', 'brouillon'].includes(proforma.statut)"
                                            @click="annulerProforma(proforma)"
                                            :class="itemClass"
                                            title="Annuler le proforma"
                                        >
                                            <span aria-hidden="true">❌</span><span>Annuler</span>
                                        </button>
                                    </template>
                                </DocumentActionsMenu>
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
        <Teleport to="body">
            <div
                v-if="modalDetails"
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 p-2 backdrop-blur-md sm:p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="proforma-details-title"
                tabindex="-1"
                @click.self="modalDetails = false"
                @keydown.esc="modalDetails = false"
            >
                <div class="flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-white/30">
                    <!-- En-tête -->
                    <header
                        class="relative shrink-0 overflow-hidden bg-gradient-to-r from-indigo-600 via-indigo-500 to-sky-500 px-4 py-4 text-white sm:px-6"
                    >
                        <div class="pointer-events-none absolute -top-16 -right-10 h-40 w-40 rounded-full bg-white/10 blur-2xl"></div>
                        <div class="pointer-events-none absolute -bottom-20 left-1/3 h-40 w-40 rounded-full bg-sky-300/20 blur-2xl"></div>

                        <div class="relative flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/25 backdrop-blur"
                                >
                                    <FileText class="h-5 w-5" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-[10px] font-bold tracking-[0.18em] text-white/70 uppercase">Détails du proforma</p>
                                    <h2 id="proforma-details-title" class="mt-0.5 truncate font-mono text-lg font-bold sm:text-xl">
                                        {{ proformaSelectionne?.code_facture || 'Proforma' }}
                                    </h2>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[11px]">
                                        <span
                                            v-if="proformaSelectionne?.created_at"
                                            class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2 py-0.5 font-medium text-white/90 ring-1 ring-white/20"
                                        >
                                            <Calendar class="h-3 w-3" />
                                            {{ formatDate(proformaSelectionne.created_at) }}
                                        </span>
                                        <span
                                            v-if="proformaSelectionne?.statut"
                                            class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2 py-0.5 font-semibold text-white ring-1 ring-white/20"
                                        >
                                            <BadgeCheck class="h-3 w-3" />
                                            {{ getStatutLabel(proformaSelectionne.statut) }}
                                        </span>
                                        <span
                                            v-if="proformaSelectionne?.converti === 'oui'"
                                            class="inline-flex items-center gap-1 rounded-full bg-emerald-400/20 px-2 py-0.5 font-semibold text-emerald-50 ring-1 ring-emerald-200/40"
                                        >
                                            Converti en facture
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="modalDetails = false"
                                aria-label="Fermer"
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/10 text-white/80 ring-1 ring-white/20 transition hover:bg-white/20 hover:text-white"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>
                    </header>

                    <!-- Contenu -->
                    <div class="flex-1 space-y-4 overflow-y-auto bg-slate-50/70 px-4 py-5 sm:px-6">
                        <template v-if="proformaSelectionne">
                            <SalesDocumentFilledFields :document="proformaSelectionne" />

                            <!-- Informations générales -->
                            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                                <h3 class="mb-3 flex items-center gap-2 text-[11px] font-bold tracking-[0.14em] text-slate-500 uppercase">
                                    <User class="h-3.5 w-3.5 text-indigo-500" />
                                    Informations générales
                                </h3>
                                <dl class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                                    <div class="rounded-lg bg-slate-50 px-3 py-2 ring-1 ring-slate-100">
                                        <dt class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Code facture</dt>
                                        <dd class="mt-0.5 font-mono text-sm font-semibold text-slate-900">{{ proformaSelectionne.code_facture }}</dd>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 px-3 py-2 ring-1 ring-slate-100">
                                        <dt class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Date de création</dt>
                                        <dd class="mt-0.5 text-sm font-semibold text-slate-900">{{ formatDate(proformaSelectionne.created_at) }}</dd>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 px-3 py-2 ring-1 ring-slate-100">
                                        <dt class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Acheteur</dt>
                                        <dd class="mt-0.5 truncate text-sm font-semibold text-slate-900">
                                            {{ proformaSelectionne.acheteur || 'Non spécifié' }}
                                        </dd>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 px-3 py-2 ring-1 ring-slate-100">
                                        <dt class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Vendeur</dt>
                                        <dd class="mt-0.5 truncate text-sm font-semibold text-slate-900">{{ proformaSelectionne.vendeur || '—' }}</dd>
                                    </div>
                                    <div v-if="proformaSelectionne.client" class="rounded-lg bg-slate-50 px-3 py-2 ring-1 ring-slate-100">
                                        <dt class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Client</dt>
                                        <dd class="mt-0.5 truncate text-sm font-semibold text-slate-900">{{ proformaSelectionne.client.nom }}</dd>
                                    </div>
                                    <div
                                        v-if="proformaSelectionne.client_detail"
                                        class="rounded-lg bg-slate-50 px-3 py-2 ring-1 ring-slate-100 sm:col-span-2"
                                    >
                                        <dt class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Détails client</dt>
                                        <dd class="mt-0.5 text-sm font-semibold text-slate-900">{{ proformaSelectionne.client_detail }}</dd>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 px-3 py-2 ring-1 ring-slate-100">
                                        <dt class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Mode de paiement</dt>
                                        <dd class="mt-0.5 truncate text-sm font-semibold text-slate-900">
                                            {{ proformaSelectionne.mode_paiement || '—' }}
                                        </dd>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 px-3 py-2 ring-1 ring-slate-100">
                                        <dt class="flex items-center gap-1 text-[10px] font-semibold tracking-wide text-slate-500 uppercase">
                                            <Wallet class="h-3 w-3 text-indigo-500" /> Acompte
                                        </dt>
                                        <dd class="mt-0.5 text-sm font-semibold text-slate-900">
                                            {{ formatMontant(proformaSelectionne.acompte || 0) }}
                                        </dd>
                                    </div>
                                </dl>
                            </section>

                            <!-- Remises et taxes -->
                            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                                <h3 class="mb-3 text-[11px] font-bold tracking-[0.14em] text-slate-500 uppercase">Remises &amp; taxes</h3>
                                <div class="grid grid-cols-2 gap-2.5 lg:grid-cols-4">
                                    <div class="rounded-lg border-l-4 border-indigo-400 bg-indigo-50/60 px-3 py-2">
                                        <p class="text-[10px] font-semibold tracking-wide text-indigo-600 uppercase">Remise globale</p>
                                        <p class="mt-0.5 text-lg font-extrabold text-indigo-800">
                                            {{ displayNumber(proformaSelectionne.remise || 0) }}%
                                        </p>
                                    </div>
                                    <div class="rounded-lg border-l-4 border-amber-400 bg-amber-50/60 px-3 py-2">
                                        <p class="text-[10px] font-semibold tracking-wide text-amber-600 uppercase">Escompte</p>
                                        <p class="mt-0.5 text-lg font-extrabold text-amber-800">{{ proformaSelectionne.escompte || 0 }}%</p>
                                    </div>
                                    <div class="rounded-lg border-l-4 border-sky-400 bg-sky-50/60 px-3 py-2">
                                        <p class="text-[10px] font-semibold tracking-wide text-sky-600 uppercase">TVA globale</p>
                                        <p class="mt-0.5 text-lg font-extrabold text-sky-800">{{ proformaSelectionne.tva || 0 }}%</p>
                                    </div>
                                    <div class="rounded-lg border-l-4 border-violet-400 bg-violet-50/60 px-3 py-2">
                                        <p class="text-[10px] font-semibold tracking-wide text-violet-600 uppercase">Précompte</p>
                                        <p class="mt-0.5 text-lg font-extrabold text-violet-800">
                                            {{ displayNumber(proformaSelectionne.precompte || 0) }}%
                                        </p>
                                    </div>
                                </div>
                            </section>

                            <div
                                v-if="Number(proformaSelectionne.remise || 0) > 0"
                                class="rounded-xl border border-rose-200 bg-rose-50/80 p-4 text-sm text-rose-900"
                            >
                                <p class="flex items-center gap-2 text-[11px] font-bold tracking-[0.14em] text-rose-600 uppercase">
                                    Remise appliquée
                                </p>
                                <p class="mt-1.5">
                                    <span class="font-semibold">Type :</span>
                                    {{ proformaSelectionne.remise_selectionnee?.libelle || 'Remise appliquée' }}
                                </p>
                                <p v-if="proformaSelectionne.motif_remise" class="mt-0.5">
                                    <span class="font-semibold">Motif :</span> {{ proformaSelectionne.motif_remise.icone || '' }}
                                    {{ proformaSelectionne.motif_remise.libelle }}
                                </p>
                                <p v-if="proformaSelectionne.justification_remise" class="mt-0.5">
                                    <span class="font-semibold">Justification :</span> {{ proformaSelectionne.justification_remise }}
                                </p>
                            </div>

                            <!-- Articles -->
                            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                                <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
                                    <h3 class="flex items-center gap-2 text-[11px] font-bold tracking-[0.14em] text-slate-500 uppercase">
                                        <Package class="h-3.5 w-3.5 text-indigo-500" />
                                        Articles
                                    </h3>
                                    <span
                                        class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700 ring-1 ring-indigo-100"
                                    >
                                        {{ proformaSelectionne.lignes?.length || 0 }} ligne(s)
                                    </span>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full text-sm">
                                        <thead>
                                            <tr class="bg-slate-50/80 text-[10px] tracking-[0.08em] text-slate-500 uppercase">
                                                <th class="px-4 py-2.5 text-left font-semibold">Article</th>
                                                <th class="px-3 py-2.5 text-center font-semibold">Qté</th>
                                                <th class="px-4 py-2.5 text-right font-semibold">Prix unitaire</th>
                                                <th class="px-4 py-2.5 text-right font-semibold">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            <tr
                                                v-for="ligne in proformaSelectionne.lignes"
                                                :key="ligne.id"
                                                class="transition-colors hover:bg-indigo-50/40"
                                            >
                                                <td class="max-w-xs px-4 py-3">
                                                    <p
                                                        class="truncate text-sm font-semibold text-slate-900"
                                                        :title="ligne.article?.nom || 'Article inconnu'"
                                                    >
                                                        {{ ligne.article?.nom || 'Article inconnu' }}
                                                    </p>
                                                </td>
                                                <td class="px-3 py-3 text-center">
                                                    <p class="text-sm font-semibold whitespace-nowrap text-slate-900">
                                                        {{ displayNumber(ligne.quantite) }}
                                                        <span class="text-xs font-medium text-slate-500">
                                                            {{
                                                                ligne.unite ||
                                                                ((ligne.type_unite || 'pack') === 'pack'
                                                                    ? conditionnementArticle(ligne.article || ligne).conditionnement
                                                                    : conditionnementArticle(ligne.article || ligne).sousConditionnement?.libelle ||
                                                                      conditionnementArticle(ligne.article || ligne).libelle ||
                                                                      (ligne.quantite > 1 ? 'pièces' : 'pièce'))
                                                            }}
                                                        </span>
                                                    </p>
                                                    <p v-if="ligne.type_unite === 'pack'" class="mt-0.5 text-[10px] whitespace-nowrap text-slate-400">
                                                        {{
                                                            conversionConditionnement(
                                                                ligne.article || ligne,
                                                                ligne.quantite,
                                                                multiplicateurLigneDetail(ligne),
                                                            )
                                                        }}
                                                    </p>
                                                </td>
                                                <td class="px-4 py-3 text-right text-sm whitespace-nowrap text-slate-700">
                                                    {{ formatMontant(prixUnitaireFactureLigneDetail(ligne)) }}
                                                </td>
                                                <td class="px-4 py-3 text-right text-sm font-bold whitespace-nowrap text-slate-900">
                                                    {{ formatMontant(totalFactureLigneDetail(ligne)) }}
                                                </td>
                                            </tr>
                                            <tr v-if="!proformaSelectionne.lignes?.length">
                                                <td colspan="4" class="px-4 py-8 text-center text-sm text-slate-400">Aucun article</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </section>

                            <!-- Totaux -->
                            <section class="sm:ml-auto sm:max-w-md">
                                <div class="rounded-xl border border-indigo-100 bg-gradient-to-br from-indigo-50 via-white to-sky-50 p-4 shadow-sm">
                                    <h3 class="mb-3 text-[11px] font-bold tracking-[0.14em] text-indigo-700 uppercase">Récapitulatif</h3>
                                    <dl class="space-y-1.5 text-sm">
                                        <div class="flex items-center justify-between gap-4">
                                            <dt class="text-slate-500">Total HT brut</dt>
                                            <dd class="font-semibold text-slate-900">{{ formatMontant(totalHTBrutDetail) }}</dd>
                                        </div>
                                        <div v-if="montantRemiseDetail > 0" class="flex items-center justify-between gap-4 text-rose-700">
                                            <dt>Remise (-{{ displayNumber(proformaSelectionne.remise || 0) }}%)</dt>
                                            <dd class="font-semibold">-{{ formatMontant(montantRemiseDetail) }}</dd>
                                        </div>
                                        <div v-if="montantEscompteDetail > 0" class="flex items-center justify-between gap-4 text-amber-700">
                                            <dt>Escompte (+{{ proformaSelectionne.escompte || 0 }}%)</dt>
                                            <dd class="font-semibold">+{{ formatMontant(montantEscompteDetail) }}</dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-4 border-t border-indigo-100 pt-1.5">
                                            <dt class="text-slate-600">Total HT net</dt>
                                            <dd class="font-semibold text-slate-900">{{ formatMontant(proformaSelectionne.total_ht || 0) }}</dd>
                                        </div>
                                        <div
                                            v-if="(proformaSelectionne.montant_tva || proformaSelectionne.tva) > 0"
                                            class="flex items-center justify-between gap-4 text-sky-700"
                                        >
                                            <dt>TVA</dt>
                                            <dd class="font-semibold">+{{ formatMontant(proformaSelectionne.montant_tva || 0) }}</dd>
                                        </div>
                                        <div
                                            v-if="(proformaSelectionne.montant_precompte || proformaSelectionne.precompte) > 0"
                                            class="flex items-center justify-between gap-4 text-violet-700"
                                        >
                                            <dt>Précompte</dt>
                                            <dd class="font-semibold">+{{ formatMontant(proformaSelectionne.montant_precompte || 0) }}</dd>
                                        </div>
                                    </dl>
                                    <div class="mt-3 flex items-end justify-between gap-3 border-t border-indigo-200 pt-3">
                                        <span class="text-[11px] font-bold tracking-[0.14em] text-indigo-700 uppercase">Total TTC</span>
                                        <span class="text-xl font-extrabold text-indigo-700 sm:text-2xl">{{
                                            formatMontant(proformaSelectionne.total_ttc || 0)
                                        }}</span>
                                    </div>
                                </div>
                            </section>

                            <!-- Commentaire -->
                            <section v-if="proformaSelectionne.commentaire" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                                <h3 class="mb-2 flex items-center gap-2 text-[11px] font-bold tracking-[0.14em] text-slate-500 uppercase">
                                    <StickyNote class="h-3.5 w-3.5 text-indigo-500" />
                                    Commentaire
                                </h3>
                                <p class="rounded-lg bg-slate-50 p-3 text-sm whitespace-pre-line text-slate-700">
                                    {{ proformaSelectionne.commentaire }}
                                </p>
                            </section>
                        </template>
                    </div>

                    <!-- Pied de page -->
                    <footer class="flex shrink-0 items-center justify-end gap-2 border-t border-slate-200 bg-white px-4 py-3 sm:px-6">
                        <button
                            type="button"
                            @click="modalDetails = false"
                            class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                        >
                            Fermer
                        </button>
                        <button
                            type="button"
                            @click="proformaSelectionne && imprimerProforma(proformaSelectionne)"
                            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
                        >
                            <Printer class="h-4 w-4" />
                            Imprimer
                        </button>
                    </footer>
                </div>
            </div>
        </Teleport>

        <!-- Ancien formulaire partiel désactivé -->
        <div v-if="false" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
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
                        <!-- Informations client modifiables -->
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                            <h4 class="mb-3 text-sm font-semibold text-gray-700">ℹ️ Informations client et agence</h4>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-600">Type de client</label>
                                    <select v-model="formModification.client_type" class="w-full rounded border bg-white px-3 py-2 text-gray-700">
                                        <option value="client">Client enregistré</option>
                                        <option value="comptoir">Client comptoir</option>
                                    </select>
                                </div>
                                <div v-if="formModification.client_type === 'client'">
                                    <label class="mb-1 block text-sm font-medium text-gray-600">Client</label>
                                    <select
                                        v-model="formModification.client_id"
                                        class="w-full rounded border bg-white px-3 py-2 font-medium text-gray-700"
                                    >
                                        <option value="">Sélectionner un client</option>
                                        <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.nom }}</option>
                                    </select>
                                </div>
                                <div v-else>
                                    <label class="mb-1 block text-sm font-medium text-gray-600">Détails Client Comptoir</label>
                                    <input
                                        v-model="formModification.client_detail"
                                        class="w-full rounded border bg-white px-3 py-2 text-gray-700"
                                        placeholder="Nom et informations du client"
                                    />
                                </div>
                            </div>

                            <div class="mt-3 grid grid-cols-3 gap-4">
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-600">Agence</label>
                                    <select
                                        v-model="formModification.agence_id"
                                        class="w-full rounded border bg-white px-3 py-2 font-medium text-gray-700"
                                    >
                                        <option value="">Sélectionner une agence</option>
                                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                            {{ agence.libelle || agence.nom }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-600">Acheteur</label>
                                    <input v-model="formModification.acheteur" class="w-full rounded border bg-white px-3 py-2 text-gray-700" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-600">TVA Client (%)</label>
                                    <input
                                        v-model.number="formModification.tva_global"
                                        type="number"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                        class="w-full rounded border bg-white px-3 py-2 text-gray-700"
                                    />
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
                                    <input
                                        v-model.number="formModification.tva_global"
                                        type="number"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                        class="w-full rounded border bg-white px-3 py-2 text-gray-700"
                                    />
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-600">Précompte (%) - Du client</label>
                                    <input
                                        v-model.number="formModification.precompte_global"
                                        type="number"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                        class="w-full rounded border bg-white px-3 py-2 text-gray-700"
                                    />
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
                                            @input="rechercherArticleModification(article)"
                                            @focus="rechercherArticleModification(article)"
                                            @blur="masquerSuggestionsArticle(article)"
                                            class="w-full rounded border px-2 py-1 text-sm"
                                            placeholder="Nom article"
                                        />

                                        <!-- Suggestions d'articles -->
                                        <div
                                            v-if="article.suggestions && article.suggestions.length > 0"
                                            class="absolute z-[100] mt-1 max-h-48 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-2xl"
                                            style="top: 100%; left: 0"
                                        >
                                            <div
                                                v-for="suggestion in article.suggestions"
                                                :key="suggestion.id"
                                                @mousedown="selectionnerArticleModification(article, suggestion)"
                                                class="cursor-pointer border-b border-gray-100 px-3 py-2 last:border-b-0 hover:bg-blue-50"
                                            >
                                                <div class="font-medium text-gray-900">{{ suggestion.designation || suggestion.nom }}</div>
                                                <div class="text-xs text-gray-600">
                                                    {{ suggestion.code_article || suggestion.code }} - Stock:
                                                    {{ suggestion.stock || suggestion.stock_actuel || 0 }}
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

        <ConfirmDialog
            :open="confirmation.show"
            :type="confirmation.type"
            :title="confirmation.title"
            :message="confirmation.message"
            :details="confirmation.details"
            :hint="confirmation.hint"
            :confirm-label="confirmation.confirmLabel"
            :cancel-label="confirmation.cancelLabel"
            :hide-cancel="confirmation.hideCancel"
            @confirm="resoudreConfirmation(true)"
            @cancel="resoudreConfirmation(false)"
        />

        <PrintCommentEditor
            :open="showCommentaireModal"
            v-model="commentaireImpression"
            document-label="du proforma"
            @close="fermerModalCommentaire"
            @print-without-comment="imprimerSansCommentaire"
            @save-and-print="confirmerEtImprimer"
        />

        <!-- Ancien modal conservé temporairement hors rendu -->
        <div v-if="false" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
            <div class="w-full max-w-3xl rounded-2xl bg-white shadow-2xl">
                <!-- En-tête du modal -->
                <div class="rounded-t-2xl border-b border-gray-200 bg-gradient-to-r from-blue-500 to-indigo-500 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="flex items-center gap-2 text-xl font-bold">📝 Commentaire d'impression</h3>
                            <p class="mt-1 text-sm text-blue-100">Ajoutez un commentaire formaté qui sera affiché sur le PDF du proforma</p>
                        </div>
                        <button @click="fermerModalCommentaire" class="text-white transition-colors hover:text-blue-200">
                            <span class="text-3xl">&times;</span>
                        </button>
                    </div>
                </div>

                <!-- Corps du modal -->
                <div class="p-6">
                    <!-- Barre d'outils de formatage -->
                    <div class="mb-3 flex gap-2 rounded-lg border border-gray-300 bg-gray-50 p-2">
                        <button @click="appliquerFormatage('bold')" class="rounded px-3 py-1 text-sm font-bold hover:bg-gray-200" title="Gras">
                            <strong>G</strong>
                        </button>
                        <button @click="appliquerFormatage('italic')" class="rounded px-3 py-1 text-sm italic hover:bg-gray-200" title="Italique">
                            <em>I</em>
                        </button>
                        <button
                            @click="appliquerFormatage('underline')"
                            class="rounded px-3 py-1 text-sm underline hover:bg-gray-200"
                            title="Souligné"
                        >
                            <u>S</u>
                        </button>
                        <button @click="insererSautDeLigne" class="rounded px-3 py-1 text-sm hover:bg-gray-200" title="Saut de ligne">↵</button>
                    </div>

                    <!-- Zone de texte -->
                    <div class="mb-4">
                        <label class="mb-2 block text-sm font-medium text-gray-700"> Commentaire (HTML supporté) </label>
                        <textarea
                            id="commentaireTextarea"
                            v-model="commentaireImpression"
                            rows="8"
                            class="w-full rounded-lg border border-gray-300 px-4 py-3 font-mono text-sm shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200"
                            placeholder="Saisissez votre commentaire ici...&#10;&#10;Vous pouvez utiliser les boutons ci-dessus pour formater le texte ou saisir directement du HTML :&#10;- <strong>Texte en gras</strong>&#10;- <em>Texte en italique</em>&#10;- <u>Texte souligné</u>&#10;- <br> pour un saut de ligne"
                        ></textarea>
                    </div>

                    <!-- Aperçu du rendu -->
                    <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                        <h4 class="mb-2 text-sm font-semibold text-blue-900">📋 Aperçu du rendu :</h4>
                        <div
                            class="rounded bg-white p-3 text-sm"
                            v-html="commentaireImpression || '<span class=\'text-gray-400\'>Aucun commentaire</span>'"
                        ></div>
                    </div>

                    <!-- Message d'information -->
                    <div class="mt-4 rounded-lg bg-yellow-50 p-3 text-xs text-yellow-800">
                        <strong>💡 Conseil :</strong> Sélectionnez du texte et cliquez sur les boutons de formatage (G, I, S) pour le formater
                        rapidement. Ce commentaire sera enregistré et affiché sur le PDF au-dessus des informations du client.
                    </div>
                </div>

                <!-- Pied du modal -->
                <div class="flex gap-3 rounded-b-2xl border-t border-gray-200 bg-gray-50 p-4">
                    <button
                        @click="fermerModalCommentaire"
                        class="rounded-lg bg-gray-200 px-4 py-2 text-gray-800 transition-colors hover:bg-gray-300"
                    >
                        Annuler
                    </button>
                    <button
                        @click="imprimerSansCommentaire"
                        class="rounded-lg bg-yellow-500 px-4 py-2 text-white transition-colors hover:bg-yellow-600"
                    >
                        Imprimer sans commentaire
                    </button>
                    <button
                        @click="confirmerEtImprimer"
                        class="flex-1 rounded-lg bg-blue-600 px-4 py-2 text-white transition-colors hover:bg-blue-700"
                    >
                        💾 Enregistrer et imprimer
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de note pour impression de la liste -->
        <div v-if="showNoteListeModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
            <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
                <!-- En-tête du modal -->
                <div class="rounded-t-2xl border-b border-gray-200 bg-gradient-to-r from-purple-500 to-pink-500 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="flex items-center gap-2 text-xl font-bold">📋 Note pour la liste des proformas</h3>
                            <p class="mt-1 text-sm text-purple-100">
                                Ajoutez une note qui sera affichée sur le document imprimé ({{ proformas.length }} proforma(s))
                            </p>
                        </div>
                        <button @click="fermerModalNoteListe" class="text-white transition-colors hover:text-purple-200">
                            <span class="text-3xl">&times;</span>
                        </button>
                    </div>
                </div>

                <!-- Corps du modal -->
                <div class="p-6">
                    <!-- Zone de texte -->
                    <div class="mb-4">
                        <label class="mb-2 block text-sm font-medium text-gray-700"> Note / Titre du document (optionnel) </label>
                        <textarea
                            v-model="noteListeImpression"
                            rows="4"
                            class="w-full rounded-lg border border-gray-300 px-4 py-3 shadow-sm focus:border-purple-500 focus:ring focus:ring-purple-200"
                            placeholder="Ex: Liste des proformas du mois d'octobre 2025&#10;Rapport hebdomadaire des offres commerciales..."
                        ></textarea>
                    </div>

                    <!-- Résumé du filtre appliqué -->
                    <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-4">
                        <h4 class="mb-2 text-sm font-semibold text-gray-700">📊 Filtres appliqués :</h4>
                        <div class="space-y-1 text-xs text-gray-600">
                            <div v-if="filtres.code_facture"><strong>Code :</strong> {{ filtres.code_facture }}</div>
                            <div v-if="filtres.client"><strong>Client :</strong> {{ filtres.client }}</div>
                            <div v-if="filtres.mode_paiement"><strong>Mode de paiement :</strong> {{ filtres.mode_paiement }}</div>
                            <div v-if="filtres.converti">
                                <strong>Conversion :</strong> {{ filtres.converti === 'oui' ? 'Convertis' : 'Non convertis' }}
                            </div>
                            <div v-if="filtres.dateDebut || filtres.dateFin">
                                <strong>Période :</strong>
                                {{ filtres.dateDebut || '...' }} → {{ filtres.dateFin || '...' }}
                            </div>
                            <div
                                v-if="
                                    !filtres.code_facture &&
                                    !filtres.client &&
                                    !filtres.mode_paiement &&
                                    !filtres.converti &&
                                    !filtres.dateDebut &&
                                    !filtres.dateFin
                                "
                            >
                                <em>Aucun filtre appliqué - Tous les proformas</em>
                            </div>
                        </div>
                    </div>

                    <!-- Statistiques à imprimer -->
                    <div class="rounded-lg border border-purple-200 bg-purple-50 p-4">
                        <h4 class="mb-2 text-sm font-semibold text-purple-700">📈 Statistiques :</h4>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div><strong>Total proformas :</strong> {{ stats.totalProformas }}</div>
                            <div><strong>Convertis :</strong> {{ stats.convertis }}</div>
                            <div><strong>En attente :</strong> {{ stats.enAttente }}</div>
                            <div><strong>Montant Total :</strong> {{ formatMontant(stats.montantTotal) }}</div>
                        </div>
                    </div>

                    <!-- Message d'information -->
                    <div class="mt-4 rounded-lg bg-blue-50 p-3 text-xs text-blue-800">
                        <strong>💡 Information :</strong> Cette note sera affichée en haut du document PDF mais ne sera pas enregistrée en base de
                        données.
                    </div>
                </div>

                <!-- Pied du modal -->
                <div class="flex gap-3 rounded-b-2xl border-t border-gray-200 bg-gray-50 p-4">
                    <button @click="fermerModalNoteListe" class="rounded-lg bg-gray-200 px-4 py-2 text-gray-800 transition-colors hover:bg-gray-300">
                        Annuler
                    </button>
                    <button
                        @click="imprimerListeSansNote"
                        class="rounded-lg bg-yellow-500 px-4 py-2 text-white transition-colors hover:bg-yellow-600"
                    >
                        Imprimer sans note
                    </button>
                    <button
                        @click="imprimerListeAvecNote"
                        class="flex-1 rounded-lg bg-purple-600 px-4 py-2 text-white transition-colors hover:bg-purple-700"
                    >
                        🖨️ Générer le PDF
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import DocumentActionsMenu from '@/components/ui/DocumentActionsMenu.vue';
import PrintCommentEditor from '@/components/ui/PrintCommentEditor.vue';
import SalesDocumentFilledFields from '@/components/ui/SalesDocumentFilledFields.vue';
import { useDataRefresh } from '@/composables/useDataRefresh';
import { useModeDetection } from '@/composables/useModeDetection';
import { useOpenWindow } from '@/composables/useOpenWindow';
import { displayNumber } from '@/lib/numberDisplay';
import { getDownloadUrl } from '@/utils/url';
import { BadgeCheck, Calendar, FileText, Package, Printer, StickyNote, User, Wallet, X } from 'lucide-vue-next';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { usePermissions } from '../../composables/usePermissions';
import axiosInstance from '../../lib/axios';
import { conditionnementArticle, conversionConditionnement } from '../../lib/conditionnement';

// Props
const props = defineProps<{
    title?: string;
}>();

// Événements émis vers la fenêtre flottante qui héberge la vue
const emit = defineEmits(['fermer', 'updated', 'open-window']);
const openWindowFromParent = useOpenWindow();

function requestOpenWindow(payload: { title: string; viewName: string; props?: Record<string, any> }) {
    emit('open-window', payload);
    openWindowFromParent?.(payload);
}
// Détection du mode avec vérification directe en fallback
const titleRef = computed(() => props.title || '');
const { isActionMode: isActionModeDetected, isConsultationMode: isConsultationModeDetected } = useModeDetection(titleRef);

// Computed supplémentaires pour une détection plus robuste
const isActionMode = computed(() => {
    const title = titleRef.value;
    const detected = isActionModeDetected.value || (typeof title === 'string' && title.includes('Action'));
    // Debug log
    if (title) {
    }
    return detected;
});

const isConsultationMode = computed(() => {
    const title = titleRef.value;
    return isConsultationModeDetected.value || (typeof title === 'string' && title.includes('Afficher'));
});

// Watch pour déboguer
watch(
    () => props.title,
    (newTitle) => {},
    { immediate: true },
);

// Permissions
const { hasPermission, hasRole, isSuperAdmin } = usePermissions();

// Types
interface Proforma {
    id: number;
    code_facture: string;
    reference_externe?: string;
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
const allAgences = ref<any[]>([]);
const agences = ref<any[]>([]);
const clients = ref<any[]>([]);
const allTauxTVA = ref<number[]>([]);
const allTauxRemise = ref<number[]>([]);
const allModesPaiement = ref<string[]>([]);
const allArticles = ref<string[]>([]);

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
const totalHTBrutDetail = computed(() =>
    (proformaSelectionne.value?.lignes || []).reduce(
        (total: number, ligne: any) => total + (Number(ligne.quantite) || 0) * (Number(ligne.prix_vente_ht) || 0),
        0,
    ),
);
const montantRemiseDetail = computed(() => totalHTBrutDetail.value * (Number(proformaSelectionne.value?.remise || 0) / 100));
const montantEscompteDetail = computed(
    () => Math.max(0, totalHTBrutDetail.value - montantRemiseDetail.value) * (Number(proformaSelectionne.value?.escompte || 0) / 100),
);

const tauxRemiseLigneDetail = (ligne: any) => {
    const remiseLigne = Number(ligne?.remise || 0);
    return remiseLigne > 0 ? remiseLigne : Number(proformaSelectionne.value?.remise || 0);
};

const tauxTvaLigneDetail = (ligne: any) => {
    const tvaLigne = Number(ligne?.taux_tva || 0);
    return tvaLigne > 0 ? tvaLigne : Number(proformaSelectionne.value?.tva || 0);
};

const totalHtNetLigneDetail = (ligne: any) => {
    const totalBrut = (Number(ligne?.quantite) || 0) * (Number(ligne?.prix_vente_ht) || 0);
    const apresRemise = totalBrut * (1 - tauxRemiseLigneDetail(ligne) / 100);
    return apresRemise * (1 + Number(proformaSelectionne.value?.escompte || 0) / 100);
};

const totalTtcNetLigneDetail = (ligne: any) => {
    const totalHtNet = totalHtNetLigneDetail(ligne);
    const tauxTaxes = tauxTvaLigneDetail(ligne) + Number((proformaSelectionne.value as any)?.precompte || 0);
    return totalHtNet * (1 + tauxTaxes / 100);
};

const totalFactureLigneDetail = (ligne: any) => {
    const totalStocke = Number(ligne?.total_ligne_ttc);
    return Number.isFinite(totalStocke) && totalStocke > 0 ? totalStocke : totalTtcNetLigneDetail(ligne);
};

const prixUnitaireFactureLigneDetail = (ligne: any) => {
    const quantite = Number(ligne?.quantite) || 0;
    return quantite > 0 ? totalFactureLigneDetail(ligne) / quantite : 0;
};

const multiplicateurLigneDetail = (ligne: any) => {
    const multiplicateur = Number(ligne?.multiplicateur || 0);
    if (multiplicateur > 1) return multiplicateur;

    const conditionnementDansNom = String(ligne?.article?.nom || '').match(/(?:^|\s)(\d+)\s*[*xX×]/);
    return Number(conditionnementDansNom?.[1] || multiplicateur || 1);
};

// Modal de modification
const modalModification = ref(false);
const proformaEnModification = ref<Proforma | null>(null);

// Variables pour l'impression de la liste
const showNoteListeModal = ref(false);
const noteListeImpression = ref('');

// Variables pour le modal de commentaire d'impression
const showCommentaireModal = ref(false);
const commentaireImpression = ref('');
const proformaAImprimer = ref<Proforma | null>(null);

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
    // Afficher immédiatement les informations de la ligne, puis compléter avec le détail complet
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

const imprimerProforma = async (proforma: any) => {
    if (!proforma || !proforma.id) {
        console.error('Proforma invalide');
        return;
    }

    // Charger le commentaire d'impression existant
    try {
        const response = await axiosInstance.get(`/api/proformas/${proforma.id}/commentaire-impression`);
        commentaireImpression.value = response.data.commentaire_impression || '';
    } catch (error) {
        console.error('Erreur lors du chargement du commentaire:', error);
        commentaireImpression.value = '';
    }

    // Stocker le proforma et ouvrir le modal
    proformaAImprimer.value = proforma;
    showCommentaireModal.value = true;
};

// Fonctions pour le modal de commentaire d'impression
const appliquerFormatage = (type: string) => {
    const textarea = document.getElementById('commentaireTextarea') as HTMLTextAreaElement;
    if (!textarea) return;

    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const selectedText = commentaireImpression.value.substring(start, end);

    if (!selectedText) return;

    let formattedText = '';
    switch (type) {
        case 'bold':
            formattedText = `<strong>${selectedText}</strong>`;
            break;
        case 'italic':
            formattedText = `<em>${selectedText}</em>`;
            break;
        case 'underline':
            formattedText = `<u>${selectedText}</u>`;
            break;
    }

    commentaireImpression.value = commentaireImpression.value.substring(0, start) + formattedText + commentaireImpression.value.substring(end);
};

const insererSautDeLigne = () => {
    const textarea = document.getElementById('commentaireTextarea') as HTMLTextAreaElement;
    if (!textarea) return;

    const start = textarea.selectionStart;
    commentaireImpression.value = commentaireImpression.value.substring(0, start) + '<br>' + commentaireImpression.value.substring(start);
};

const confirmerEtImprimer = async () => {
    if (!proformaAImprimer.value) return;

    try {
        // Sauvegarder le commentaire
        await axiosInstance.put(`/api/proformas/${proformaAImprimer.value.id}/commentaire-impression`, {
            commentaire_impression: commentaireImpression.value,
        });

        // Ouvrir le PDF
        showCommentaireModal.value = false;
        const url = getDownloadUrl(`/proforma/${proformaAImprimer.value.id}/imprimer`);
        window.open(url, '_blank');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde du commentaire:', error);
        window.$toast?.error('Erreur lors de la sauvegarde du commentaire');
    }
};

const imprimerSansCommentaire = () => {
    if (!proformaAImprimer.value) return;

    showCommentaireModal.value = false;
    const url = getDownloadUrl(`/proforma/${proformaAImprimer.value.id}/imprimer`);
    window.open(url, '_blank');
};

const fermerModalCommentaire = () => {
    showCommentaireModal.value = false;
    commentaireImpression.value = '';
    proformaAImprimer.value = null;
};

type ConfirmationOptions = {
    type?: 'danger' | 'warning' | 'info' | 'success';
    title: string;
    message?: string;
    details?: string[];
    hint?: string;
    confirmLabel?: string;
    cancelLabel?: string;
    hideCancel?: boolean;
};

const confirmation = reactive({
    show: false,
    type: 'warning' as NonNullable<ConfirmationOptions['type']>,
    title: '',
    message: '',
    details: [] as string[],
    hint: '',
    confirmLabel: 'Confirmer',
    cancelLabel: 'Annuler',
    hideCancel: false,
});

let resolveConfirmation: ((resultat: boolean) => void) | null = null;

const demanderConfirmation = (options: ConfirmationOptions): Promise<boolean> => {
    resolveConfirmation?.(false);

    Object.assign(confirmation, {
        show: true,
        type: options.type || 'warning',
        title: options.title,
        message: options.message || '',
        details: options.details || [],
        hint: options.hint || '',
        confirmLabel: options.confirmLabel || 'Confirmer',
        cancelLabel: options.cancelLabel || 'Annuler',
        hideCancel: options.hideCancel ?? false,
    });

    return new Promise((resolve) => {
        resolveConfirmation = resolve;
    });
};

const resoudreConfirmation = (resultat: boolean) => {
    confirmation.show = false;

    if (resolveConfirmation) {
        resolveConfirmation(resultat);
        resolveConfirmation = null;
    }
};

const afficherInformation = (options: ConfirmationOptions): void => {
    void demanderConfirmation({
        ...options,
        hideCancel: true,
        confirmLabel: options.confirmLabel || 'Compris',
    });
};

const validerProforma = async (proforma: any) => {
    const confirme = await demanderConfirmation({
        type: 'info',
        title: 'Valider ce proforma ?',
        message: `Le proforma ${proforma.code_facture} sera validé.`,
        details: ['Déduire les articles du stock', 'Générer les écritures comptables', 'Marquer le proforma comme validé'],
        confirmLabel: 'Valider le proforma',
    });

    if (!confirme) {
        return;
    }

    try {
        const response = await axiosInstance.put(`/proforma/${proforma.id}/valider`);

        // Mettre à jour le proforma dans la liste avec les données complètes retournées par le serveur
        const index = proformas.value.findIndex((p) => p.id === proforma.id);
        if (index !== -1 && response.data?.proforma) {
            // Utiliser Object.assign pour garantir la réactivité de Vue
            Object.assign(proformas.value[index], response.data.proforma);
        } else if (index !== -1) {
            // Fallback : si le proforma n'est pas dans la réponse, mettre à jour au moins le statut
            proformas.value[index].statut = 'validee';
            // Recharger la liste pour obtenir les données complètes
            chargerProformas();
        } else {
            // Si le proforma n'est pas trouvé dans la liste, recharger
            chargerProformas();
        }

        // Afficher un message de succès
        window.$toast?.success('Proforma validé avec succès !');
    } catch (error: any) {
        console.error('Erreur lors de la validation:', error);
        window.$toast?.error('Erreur lors de la validation du proforma : ' + (error.response?.data?.error || error.message));
    }
};

const confirmerProforma = async (proforma: any) => {
    const confirme = await demanderConfirmation({
        type: 'info',
        title: 'Confirmer ce proforma ?',
        message: `Le proforma ${proforma.code_facture} sera confirmé et un bon de commande sera créé automatiquement.`,
        details: ['Créer automatiquement le bon de commande associé'],
        confirmLabel: 'Confirmer le proforma',
    });

    if (!confirme) {
        return;
    }

    try {
        const response = await axiosInstance.post(`/proforma/${proforma.id}/confirmer`);

        // Mettre à jour le proforma dans la liste avec les données complètes retournées par le serveur
        const index = proformas.value.findIndex((p) => p.id === proforma.id);
        if (index !== -1 && response.data?.proforma) {
            // Utiliser Object.assign pour garantir la réactivité de Vue
            Object.assign(proformas.value[index], response.data.proforma);
        } else if (index !== -1) {
            // Fallback : si le proforma n'est pas dans la réponse, mettre à jour au moins le statut
            proformas.value[index].statut = 'confirme';
            // Recharger la liste pour obtenir les données complètes
            chargerProformas();
        } else {
            // Si le proforma n'est pas trouvé dans la liste, recharger
            chargerProformas();
        }

        window.$toast?.success(`Proforma confirmé avec succès ! Bon de commande créé : ${response.data.code_bon_commande}`);
    } catch (error: any) {
        console.error('Erreur lors de la confirmation du proforma:', error);
        const errorMessage = error.response?.data?.message || error.response?.data?.error || 'Erreur lors de la confirmation du proforma';
        const fullError = error.response?.data?.error ? `${error.response.data.error}: ${errorMessage}` : errorMessage;

        console.error("Détails de l'erreur:", {
            status: error.response?.status,
            data: error.response?.data,
            message: errorMessage,
        });

        window.$toast?.error(fullError);
    }
};

const modifierProforma = (proforma: any) => {
    const code = proforma.code_proforma || proforma.code_facture || '';
    requestOpenWindow({
        title: code ? `Modifier le Proforma · ${code}` : 'Modifier le Proforma',
        viewName: 'Proforma',
        props: { proformaId: proforma.id },
    });
};

const ajouterArticleModification = () => {
    formModification.articles.push({
        nom: '',
        quantite: 1,
        unite: '',
        prix_vente_ht: 0,
        suggestions: [],
    });
};

// Fonction pour rechercher des articles dans le modal de modification
const rechercherArticleModification = async (ligne: any) => {
    if (!ligne.nom || ligne.nom.length < 2) {
        ligne.suggestions = [];
        return;
    }

    try {
        // Utiliser l'agence du proforma pour filtrer les articles
        const agenceId = formModification.agence_id || proformaEnModification.value?.agence_id;
        const url = agenceId ? `/articles/recherche?recherche=${ligne.nom}&agence_id=${agenceId}` : `/articles/recherche?recherche=${ligne.nom}`;

        const response = await axiosInstance.get(url);
        ligne.suggestions = response.data || [];
    } catch (error) {
        console.error("Erreur lors de la recherche d'articles:", error);
        ligne.suggestions = [];
    }
};

// Fonction pour sélectionner un article dans les suggestions
const selectionnerArticleModification = (ligne: any, articleSelectionne: any) => {
    ligne.nom = articleSelectionne.designation || articleSelectionne.nom;
    ligne.unite = articleSelectionne.unite || 'Unité';
    ligne.prix_vente_ht = articleSelectionne.prix_vente || articleSelectionne.prix_vente_ht || 0;
    ligne.stock_actuel = articleSelectionne.stock || articleSelectionne.stock_actuel || 0;
    ligne.article_id = articleSelectionne.id;
    ligne.suggestions = [];
};

// Fonction pour masquer les suggestions après un délai
const masquerSuggestionsArticle = (ligne: any) => {
    setTimeout(() => {
        ligne.suggestions = [];
    }, 200);
};

const retirerArticleModification = async (index: number) => {
    const confirme = await demanderConfirmation({
        type: 'danger',
        title: 'Retirer cet article ?',
        message: 'Cet article sera retiré de la liste du proforma.',
        confirmLabel: 'Retirer',
    });

    if (confirme) {
        formModification.articles.splice(index, 1);
    }
};

const getNomAgence = (agenceId: any) => {
    const agence = allAgences.value.find((a: any) => a.id === Number(agenceId));
    return agence ? agence.libelle || agence.nom : 'Agence non définie';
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
        window.$toast?.warning('Veuillez sélectionner un client');
        return;
    }
    if (formModification.client_type === 'comptoir' && !formModification.client_detail.trim()) {
        window.$toast?.warning('Veuillez saisir les détails du client comptoir');
        return;
    }
    if (!formModification.acheteur.trim()) {
        window.$toast?.warning("Veuillez saisir le nom de l'acheteur");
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
        window.$toast?.success(`✅ Proforma ${response.data.code_facture} mis à jour avec succès !`);

        // Fermer le modal et recharger les données
        modalModification.value = false;
        chargerProformas();
    } catch (error: any) {
        console.error('❌ Erreur lors de la sauvegarde:', error);
        window.$toast?.error('Erreur lors de la mise à jour du proforma : ' + (error.response?.data?.error || error.message));
    }
};

const annulerProforma = async (proforma: any) => {
    // Vérifier que le proforma peut être annulé
    if (['validee', 'validée', 'annule', 'annulee', 'annulée'].includes(proforma.statut)) {
        const statutLibelle = proforma.statut === 'validee' || proforma.statut === 'validée' ? 'validé' : 'déjà annulé';
        afficherInformation({
            type: 'warning',
            title: 'Annulation impossible',
            message: `Ce proforma ne peut pas être annulé car il est ${statutLibelle}.`,
        });
        return;
    }

    const confirme = await demanderConfirmation({
        type: 'danger',
        title: 'Annuler ce proforma ?',
        message: `Le proforma ${proforma.code_facture} sera marqué comme annulé.`,
        details: ['Le proforma ne pourra plus être modifié', 'Cette action est irréversible'],
        confirmLabel: 'Annuler le proforma',
        cancelLabel: 'Retour',
    });

    if (!confirme) {
        return;
    }

    try {
        const response = await axiosInstance.put(`/proforma/${proforma.id}/annuler`);

        // Mettre à jour le proforma dans la liste avec les données complètes retournées par le serveur
        const index = proformas.value.findIndex((p) => p.id === proforma.id);
        if (index !== -1 && response.data?.proforma) {
            // Utiliser Object.assign pour garantir la réactivité de Vue
            Object.assign(proformas.value[index], response.data.proforma);
        } else if (index !== -1) {
            // Fallback : si le proforma n'est pas dans la réponse, mettre à jour au moins le statut
            proformas.value[index].statut = 'annulee';
            // Recharger la liste pour obtenir les données complètes
            chargerProformas();
        }

        // Afficher un message de succès
        window.$toast?.success('✅ Proforma annulé avec succès !');
    } catch (error: any) {
        console.error("Erreur lors de l'annulation:", error);
        const errorMessage = error.response?.data?.error || error.message || 'Une erreur est survenue';
        window.$toast?.error("❌ Erreur lors de l'annulation du proforma : " + errorMessage);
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

// Fonctions pour l'impression de la liste
const ouvrirModalNoteListe = () => {
    noteListeImpression.value = '';
    showNoteListeModal.value = true;
};

const fermerModalNoteListe = () => {
    showNoteListeModal.value = false;
    noteListeImpression.value = '';
};

const imprimerListeSansNote = () => {
    showNoteListeModal.value = false;
    genererPDFListe();
};

const imprimerListeAvecNote = () => {
    showNoteListeModal.value = false;
    genererPDFListe(noteListeImpression.value);
};

const genererPDFListe = (note: string | null = null) => {
    // Construire l'URL avec les filtres et la note
    const params = new URLSearchParams();

    // Ajouter tous les filtres actifs
    Object.keys(filtres).forEach((key) => {
        const value = filtres[key as keyof typeof filtres];
        if (value) {
            params.append(key, String(value));
        }
    });

    // Ajouter la note si présente
    if (note) {
        params.append('note', note);
    }

    // Ouvrir le PDF dans un nouvel onglet
    const url = getDownloadUrl(`/proformas/liste/pdf?${params.toString()}`);
    window.open(url, '_blank');
};

const getStatutLabel = (statut: string) => {
    const labels: Record<string, string> = {
        en_attente: 'En attente',
        confirme: 'Confirmé',
        confirmé: 'Confirmé',
        valide: 'Validé',
        validee: 'Validé',
        validé: 'Validé',
        validée: 'Validé',
        converti: 'Converti en facture',
        expire: 'Expiré',
        annule: 'Annulé',
        annulé: 'Annulé',
        annulee: 'Annulé',
        annulée: 'Annulé',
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
        allArticles.value = (articlesResponse.data || []).map((article: any) => article.nom).filter(Boolean);

        // Charger les clients
        const clientsResponse = await axiosInstance.get('/api/proformas/clients');
        clients.value = clientsResponse.data || [];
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
        clients.value = [];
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
useDataRefresh(
    ['proformas', 'clients', 'commerciaux', 'vendeurs', 'agences', 'modes-paiement', 'articles', 'tva', 'remises', 'conditionnements'],
    async () => {
        await Promise.all([chargerProformas(), chargerDonneesAutocompletion()]);
    },
);

onMounted(() => {
    chargerProformas();
    chargerDonneesAutocompletion();
});

// Watcher pour rendre les filtres automatiques
watch(
    filtres,
    () => {
        pagination.current_page = 1;
        chargerProformas();
    },
    { deep: true },
);
</script>

<style scoped>
/* Styles personnalisés si nécessaire */
</style>
