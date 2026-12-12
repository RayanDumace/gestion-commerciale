<template>
    <div class="space-y-8 rounded-2xl border border-gray-200 bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between">
            <h2
                class="flex items-center gap-2 text-2xl font-bold"
                :class="isConsultationMode ? 'text-blue-700' : isActionMode ? 'text-orange-700' : 'text-blue-700'"
            >
                <FileText class="h-6 w-6" :class="isConsultationMode ? 'text-blue-500' : isActionMode ? 'text-orange-500' : 'text-blue-500'" />
                {{ isConsultationMode ? '📋 Afficher les Factures' : isActionMode ? '⚙️ Actions sur les Factures' : 'Consultation des Factures' }}
            </h2>
        </div>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3 lg:grid-cols-5">
            <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-blue-600">Total Factures</p>
                        <p class="text-2xl font-bold text-blue-900">{{ statistiques.total }}</p>
                    </div>
                    <FileText class="h-8 w-8 text-blue-500" />
                </div>
            </div>

            <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-green-600">Validées</p>
                        <p class="text-2xl font-bold text-green-900">{{ statistiques.validees }}</p>
                    </div>
                    <CheckCircle class="h-8 w-8 text-green-500" />
                </div>
            </div>

            <div class="rounded-lg border border-orange-200 bg-orange-50 p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-orange-600">Brouillons</p>
                        <p class="text-2xl font-bold text-orange-900">{{ statistiques.brouillons }}</p>
                    </div>
                    <Clock class="h-8 w-8 text-orange-500" />
                </div>
            </div>

            <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-yellow-600">En attente</p>
                        <p class="text-2xl font-bold text-yellow-900">{{ statistiques.en_attente }}</p>
                    </div>
                    <UserCheck class="h-8 w-8 text-yellow-500" />
                </div>
            </div>

            <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-red-600">Annulées</p>
                        <p class="text-2xl font-bold text-red-900">{{ statistiques.annulees }}</p>
                    </div>
                    <XCircle class="h-8 w-8 text-red-500" />
                </div>
            </div>
        </div>

        <!-- Chiffre d'affaires en ligne séparée -->
        <div class="mb-6">
            <div class="rounded-lg border border-purple-200 bg-purple-50 p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-purple-600">Chiffre d'Affaires Total</p>
                        <p class="text-3xl font-bold text-purple-900">{{ formaterPrix(statistiques.montant_total) }} FCFA</p>
                    </div>
                    <DollarSign class="h-10 w-10 text-purple-500" />
                </div>
            </div>
        </div>

        <!-- Détails financiers -->
        <div class="rounded-xl border border-gray-200 bg-gray-50 p-6">
            <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold text-gray-800">
                <DollarSign class="h-5 w-5 text-green-500" />
                Répartition du Chiffre d'Affaires
            </h3>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Total HT</p>
                            <p class="text-xl font-bold text-gray-900">{{ formaterPrix(statistiques.total_ht) }} FCFA</p>
                        </div>
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-100">
                            <span class="text-xs font-semibold text-blue-600">HT</span>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Total TVA</p>
                            <p class="text-xl font-bold text-green-700">{{ formaterPrix(statistiques.total_tva) }} FCFA</p>
                        </div>
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-green-100">
                            <span class="text-xs font-semibold text-green-600">TVA</span>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Total Précompte</p>
                            <p class="text-xl font-bold text-purple-600">{{ formaterPrix(statistiques.total_precompte) }} FCFA</p>
                        </div>
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-purple-100">
                            <span class="text-xs font-semibold text-purple-600">P</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Barre de recherche avancée -->
        <div class="rounded-xl border border-gray-200 bg-gray-50 p-6">
            <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold text-gray-800">
                <Search class="h-5 w-5 text-blue-500" />
                Recherche avancée
            </h3>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <!-- Informations de base -->
                <div class="relative">
                    <label class="mb-1 block text-sm font-medium text-gray-700">Code facture</label>
                    <input
                        v-model="filters.code_facture"
                        placeholder="FACVTD..."
                        @input="searchCodeFacture"
                        @focus="showCodeFactureSuggestions = true"
                        @blur="setTimeout(() => (showCodeFactureSuggestions = false), 200)"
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
                        v-model="filters.client"
                        placeholder="Nom du client"
                        @input="searchClients"
                        @focus="showClientSuggestions = true"
                        @blur="setTimeout(() => (showClientSuggestions = false), 200)"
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
                        v-model="filters.commercial"
                        placeholder="Nom du commercial"
                        @input="searchCommerciaux"
                        @focus="showCommercialSuggestions = true"
                        @blur="setTimeout(() => (showCommercialSuggestions = false), 200)"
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
                        v-model="filters.vendeur"
                        placeholder="Nom du vendeur"
                        @input="searchVendeurs"
                        @focus="showVendeurSuggestions = true"
                        @blur="setTimeout(() => (showVendeurSuggestions = false), 200)"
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
                        v-model="filters.tva"
                        @change="appliquerFiltres"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    >
                        <option value="">Tous les taux</option>
                        <option v-for="taux in allTauxTVA" :key="taux" :value="taux">{{ formatTaux(taux) }}%</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Remise (%)</label>
                    <select
                        v-model="filters.remise"
                        @change="appliquerFiltres"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    >
                        <option value="">Toutes les remises</option>
                        <option v-for="taux in allTauxRemise" :key="taux" :value="taux">{{ formatTaux(taux) }}%</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Total TTC min</label>
                    <input
                        v-model="filters.total_ttc_min"
                        type="number"
                        placeholder="Montant minimum"
                        @input="appliquerFiltres"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    />
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Total TTC max</label>
                    <input
                        v-model="filters.total_ttc_max"
                        type="number"
                        placeholder="Montant maximum"
                        @input="appliquerFiltres"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    />
                </div>

                <!-- Mode de paiement -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Mode de paiement</label>
                    <select
                        v-model="filters.mode_paiement"
                        @change="appliquerFiltres"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    >
                        <option value="">Tous les modes</option>
                        <option v-for="mode in allModesPaiement" :key="mode" :value="mode">
                            {{ mode }}
                        </option>
                    </select>
                </div>

                <!-- Agence -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Agence</label>
                    <select
                        v-model="filters.agence_id"
                        @change="appliquerFiltres"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    >
                        <option value="">Toutes les agences</option>
                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                            {{ agence.libelle }}
                        </option>
                    </select>
                </div>

                <!-- Article -->
                <div class="relative">
                    <label class="mb-1 block text-sm font-medium text-gray-700">Article</label>
                    <input
                        v-model="filters.article"
                        placeholder="Nom de l'article"
                        @input="searchArticles"
                        @focus="showArticleSuggestions = true"
                        @blur="setTimeout(() => (showArticleSuggestions = false), 200)"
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

                <!-- Filtre par statut -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Statut de la facture</label>
                    <select
                        v-model="filters.statut"
                        @change="appliquerFiltres"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    >
                        <option value="">Tous les statuts</option>
                        <option value="brouillon">Brouillons</option>
                        <option value="en_attente">En Attente</option>
                        <option value="validée">Validées</option>
                        <option value="annulée">Annulées</option>
                    </select>
                </div>

                <!-- Dates -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Date début</label>
                    <input
                        v-model="filters.date_debut"
                        type="date"
                        @change="appliquerFiltres"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    />
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Date fin</label>
                    <input
                        v-model="filters.date_fin"
                        type="date"
                        @change="appliquerFiltres"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    />
                </div>
            </div>

            <!-- Boutons d'action -->
            <div class="mt-6 flex items-center justify-between border-t border-gray-200 pt-4">
                <button @click="resetFilters" class="flex items-center gap-2 rounded-lg bg-gray-500 px-4 py-2 text-white shadow hover:bg-gray-600">
                    <RotateCcw class="h-4 w-4" />
                    Réinitialiser
                </button>

                <button @click="rechercher" class="flex items-center gap-2 rounded-lg bg-blue-600 px-6 py-2 text-white shadow hover:bg-blue-700">
                    <Search class="h-4 w-4" />
                    Rechercher
                </button>

                <button
                    @click="ouvrirModalNoteListe"
                    class="flex items-center gap-2 rounded-lg bg-purple-600 px-6 py-2 text-white shadow hover:bg-purple-700"
                >
                    <FileText class="h-4 w-4" />
                    📄 Imprimer la liste
                </button>
            </div>
        </div>

        <!-- Tableau des factures -->
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
            <div class="overflow-x-auto" :class="{ 'min-h-96': factures.length > 0 && factures.length <= 3 }">
                <table class="w-full">
                    <thead class="border-b border-gray-200 bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Code facture</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Client</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Total TTC</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Créé par</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        <tr
                            v-for="facture in factures"
                            :key="facture.id"
                            :class="[
                                'border-b transition-colors duration-200',
                                facture.statut === 'annule' ||
                                facture.statut === 'annulé' ||
                                facture.statut === 'annulee' ||
                                facture.statut === 'annulée'
                                    ? 'border-red-200 bg-red-50'
                                    : 'border-gray-200',
                            ]"
                        >
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    :class="[
                                        'text-sm',
                                        facture.statut === 'annule' ||
                                        facture.statut === 'annulé' ||
                                        facture.statut === 'annulee' ||
                                        facture.statut === 'annulée'
                                            ? 'text-red-600'
                                            : 'text-gray-900',
                                    ]"
                                >
                                    {{ formatDate(facture.created_at) }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    :class="[
                                        'text-sm font-medium',
                                        facture.statut === 'annule' ||
                                        facture.statut === 'annulé' ||
                                        facture.statut === 'annulee' ||
                                        facture.statut === 'annulée'
                                            ? 'text-red-600'
                                            : 'text-blue-600',
                                    ]"
                                >
                                    {{ facture.code_facture || 'N/A' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    :class="[
                                        'text-sm',
                                        facture.statut === 'annule' ||
                                        facture.statut === 'annulé' ||
                                        facture.statut === 'annulee' ||
                                        facture.statut === 'annulée'
                                            ? 'text-red-600'
                                            : 'text-gray-900',
                                    ]"
                                >
                                    {{ facture.acheteur }}
                                </div>
                                <div
                                    :class="[
                                        'text-xs',
                                        facture.statut === 'annule' ||
                                        facture.statut === 'annulé' ||
                                        facture.statut === 'annulee' ||
                                        facture.statut === 'annulée'
                                            ? 'text-red-400'
                                            : 'text-gray-500',
                                    ]"
                                >
                                    {{ facture.client?.nom || 'Client comptoir' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    :class="[
                                        'text-sm font-semibold',
                                        facture.statut === 'annule' ||
                                        facture.statut === 'annulé' ||
                                        facture.statut === 'annulee' ||
                                        facture.statut === 'annulée'
                                            ? 'text-red-600'
                                            : 'text-gray-900',
                                    ]"
                                >
                                    {{ formaterPrix(facture.total_ttc || 0) }} FCFA
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex flex-col items-start gap-1">
                                    <span :class="['inline-flex rounded-full px-2 py-1 text-xs font-semibold', getStatutClass(facture.statut)]">
                                        {{ getStatutLabel(facture.statut) }}
                                    </span>
                                    <span
                                        v-if="
                                            (facture.statut === 'validee' ||
                                                facture.statut === 'validée' ||
                                                facture.statut === 'valide' ||
                                                facture.statut === 'validé') &&
                                            facture.valide_par_nom &&
                                            facture.valide_par_nom !== '-'
                                        "
                                        class="mt-1 text-xs text-gray-600"
                                        title="Validé par"
                                    >
                                        {{ facture.valide_par_nom }}
                                    </span>
                                    <span
                                        v-if="
                                            (facture.statut === 'annule' ||
                                                facture.statut === 'annulé' ||
                                                facture.statut === 'annulee' ||
                                                facture.statut === 'annulée') &&
                                            facture.annule_par_nom &&
                                            facture.annule_par_nom !== '-'
                                        "
                                        class="mt-1 text-xs font-semibold text-red-600"
                                        title="Annulé par"
                                    >
                                        {{ facture.annule_par_nom }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    :class="[
                                        'text-sm',
                                        facture.statut === 'annule' ||
                                        facture.statut === 'annulé' ||
                                        facture.statut === 'annulee' ||
                                        facture.statut === 'annulée'
                                            ? 'text-red-600'
                                            : 'text-gray-900',
                                    ]"
                                >
                                    {{ facture.cree_par_nom || '-' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                <DocumentActionsMenu
                                    document-type="facture"
                                    :document-id="facture.id"
                                    :label="facture.code_facture || 'facture'"
                                    @duplicated="fetchFactures"
                                >
                                    <template #default="{ itemClass, close }">
                                        <!-- Bouton Voir détail - toujours visible -->
                                        <button
                                            @click.stop="
                                                voirFacture(facture);
                                                close();
                                            "
                                            :class="itemClass"
                                            title="Voir la facture"
                                        >
                                            <Eye class="h-4 w-4 text-blue-600" /><span>Voir le détail</span>
                                        </button>
                                        <button
                                            :disabled="!canEditFacture(facture)"
                                            @click.stop="
                                                ouvrirModification(facture);
                                                close();
                                            "
                                            :class="itemClass"
                                            title="Modifier la facture avant validation"
                                        >
                                            <Pencil class="h-4 w-4 text-blue-600" /><span>Modifier</span>
                                        </button>
                                        <!-- Autres actions -->
                                        <!-- Bouton Confirmer (vendeur seulement, pour les factures en brouillon) -->
                                        <button
                                            :disabled="facture.statut !== 'brouillon' || !isCurrentUserVendeur"
                                            @click.stop="confirmerFacture(facture)"
                                            :class="itemClass"
                                            title="Confirmer la facture (vendeur)"
                                        >
                                            <UserCheck class="h-4 w-4 text-orange-600" /><span>Confirmer</span>
                                        </button>
                                        <!-- Bouton Valider (pour brouillon et en_attente) -->
                                        <button
                                            :disabled="
                                                !['brouillon', 'en_attente'].includes(facture.statut) || !hasPermission('facture_vente_direct.action')
                                            "
                                            @click.stop="validerFacture(facture)"
                                            :class="itemClass"
                                            title="Valider la facture"
                                        >
                                            <CheckCircle class="h-4 w-4 text-green-600" /><span>Valider</span>
                                        </button>
                                        <!-- Bouton Annuler (pour toutes les factures sauf validées et annulées) -->
                                        <button
                                            :disabled="['annulée', 'annulee', 'annule', 'annulé'].includes(facture.statut) || estValidee(facture)"
                                            @click.stop="initAnnulation(facture)"
                                            :class="itemClass"
                                            title="Annuler la facture"
                                        >
                                            <XCircle class="h-4 w-4 text-red-600" /><span>Annuler</span>
                                        </button>
                                        <!-- Supprimer de l'affichage uniquement (aucune suppression en base) -->
                                        <button
                                            :disabled="!peutMasquerFacture(facture)"
                                            @click.stop="ouvrirSuppressionFacture(facture)"
                                            :class="itemClass"
                                            title="Retirer de la liste"
                                        >
                                            <span aria-hidden="true">🗑️</span><span>Supprimer</span>
                                        </button>
                                        <!-- Bouton Imprimer PDF (toujours disponible) -->
                                        <button @click.stop="imprimerPDF(facture)" :class="itemClass" title="Imprimer en PDF">
                                            <Printer class="h-4 w-4 text-purple-600" /><span>Imprimer en PDF</span>
                                        </button>
                                    </template>
                                </DocumentActionsMenu>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Message si aucune facture -->
            <div v-if="factures.length === 0" class="py-12 text-center">
                <FileText class="mx-auto mb-4 h-12 w-12 text-gray-400" />
                <p class="text-lg text-gray-500">Aucune facture trouvée</p>
                <p class="text-sm text-gray-400">Essayez de modifier vos critères de recherche</p>
            </div>

            <!-- Pagination serveur -->
            <div class="flex flex-col items-center justify-between gap-3 border-t border-gray-200 px-6 py-4 sm:flex-row">
                <p class="text-sm text-gray-600">
                    Affichage de {{ pagination.from || 0 }} à {{ pagination.to || 0 }} sur {{ pagination.total }} facture(s)
                </p>
                <div v-if="pagination.total > 0" class="flex items-center gap-2">
                    <button
                        @click="pagePrecedente"
                        :disabled="pagination.current_page <= 1"
                        class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Précédent
                    </button>
                    <span class="text-sm text-gray-600">Page {{ pagination.current_page }} / {{ pagination.last_page }}</span>
                    <button
                        @click="pageSuivante"
                        :disabled="pagination.current_page >= pagination.last_page"
                        class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Suivant
                    </button>
                </div>
            </div>
        </div>
    </div>

    <Teleport to="body">
        <!-- Modal Vue facture -->
        <div
            v-if="selectedFacture"
            class="fixed inset-0 z-[1200] flex items-center justify-center bg-black/50 p-4"
            @click.self="selectedFacture = null"
        >
            <div class="max-h-[90vh] w-full max-w-6xl overflow-auto rounded-xl bg-white shadow-2xl">
                <div class="sticky top-0 flex items-center justify-between border-b border-gray-200 bg-white p-6">
                    <h3 class="flex items-center gap-2 text-2xl font-bold text-gray-800">
                        <FileText class="h-6 w-6 text-blue-500" />
                        Facture {{ selectedFacture.code_facture }}
                    </h3>
                    <div class="flex items-center gap-2">
                        <button
                            v-if="canEditFacture(selectedFacture)"
                            @click="ouvrirModification(selectedFacture)"
                            class="flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-white shadow hover:bg-blue-700"
                        >
                            <Pencil class="h-4 w-4" />
                            Modifier
                        </button>
                        <button
                            v-if="selectedFacture.statut === 'brouillon' && isCurrentUserVendeur"
                            @click="confirmerFacture(selectedFacture)"
                            class="flex items-center gap-2 rounded-lg bg-orange-600 px-4 py-2 text-white shadow hover:bg-orange-700"
                        >
                            <UserCheck class="h-4 w-4" />
                            Confirmer (Vendeur)
                        </button>
                        <button
                            v-if="
                                (selectedFacture.statut === 'en_attente' || selectedFacture.statut === 'brouillon') &&
                                hasPermission('facture_vente_direct.action')
                            "
                            @click="validerFacture(selectedFacture)"
                            class="flex items-center gap-2 rounded-lg bg-green-600 px-4 py-2 text-white shadow hover:bg-green-700"
                        >
                            <CheckCircle class="h-4 w-4" />
                            Valider la Facture
                        </button>
                        <button
                            @click="imprimerPDF(selectedFacture)"
                            class="flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-white shadow hover:bg-blue-700"
                        >
                            <Printer class="h-4 w-4" />
                            Imprimer PDF
                        </button>
                        <button @click="selectedFacture = null" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-700">
                            <X class="h-5 w-5" />
                        </button>
                    </div>
                </div>

                <div class="space-y-6 p-6">
                    <SalesDocumentFilledFields :document="selectedFacture" />
                    <!-- En-tête de la facture -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div class="space-y-3">
                            <div class="flex items-center gap-2">
                                <User class="h-4 w-4 text-gray-500" />
                                <span class="font-semibold">Client :</span>
                                <span>{{ selectedFacture.client?.nom || selectedFacture.client_detail || '-' }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <UserCheck class="h-4 w-4 text-gray-500" />
                                <span class="font-semibold">Commercial :</span>
                                <span>{{
                                    selectedFacture.commercial?.nom_complet ||
                                    [selectedFacture.commercial?.prenom, selectedFacture.commercial?.nom].filter(Boolean).join(' ') ||
                                    '-'
                                }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <Building class="h-4 w-4 text-gray-500" />
                                <span class="font-semibold">Agence :</span>
                                <span>{{ selectedFacture.agence?.libelle || '-' }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <Calendar class="h-4 w-4 text-gray-500" />
                                <span class="font-semibold">Date :</span>
                                <span>{{ formatDate(selectedFacture.created_at) }}</span>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <div class="flex items-center gap-2">
                                <CreditCard class="h-4 w-4 text-gray-500" />
                                <span class="font-semibold">Mode Paiement :</span>
                                <span class="capitalize">{{ selectedFacture.mode_paiement || '-' }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <DollarSign class="h-4 w-4 text-gray-500" />
                                <span class="font-semibold">Acompte :</span>
                                <span>{{ formaterPrix(selectedFacture.acompte || 0) }} FCFA</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="font-semibold">Statut :</span>
                                <span :class="['rounded-full px-2 py-1 text-xs font-semibold', getStatutClass(selectedFacture.statut)]">
                                    {{ getStatutLabel(selectedFacture.statut) }}
                                </span>
                            </div>
                            <div v-if="selectedFacture.statut === 'annulée'" class="mt-2 flex items-start gap-2">
                                <AlertTriangle class="mt-0.5 h-4 w-4 text-red-500" />
                                <div class="flex-1">
                                    <span class="font-semibold text-red-700">Motif d'annulation :</span>
                                    <p class="mt-1 text-sm text-red-600">{{ selectedFacture.motif_annulation }}</p>
                                    <p class="mt-1 text-xs text-gray-500">Annulée le {{ formatDate(selectedFacture.date_annulation) }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Articles -->
                    <div class="overflow-hidden rounded-lg border border-gray-200">
                        <div class="border-b border-gray-200 bg-gray-50 px-6 py-3">
                            <h4 class="flex items-center gap-2 font-semibold text-gray-800">
                                <Boxes class="h-4 w-4" />
                                Articles facturés
                            </h4>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="border-b border-gray-200 bg-gray-100">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Article</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Quantité</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Prix unitaire</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <tr v-for="ligne in selectedFacture.lignes" :key="ligne.id" class="hover:bg-gray-50">
                                        <td class="px-6 py-4 text-sm text-gray-900">{{ ligne.article?.nom || ligne.nom }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            <div>
                                                <span class="font-medium">{{ displayNumber(ligne.quantite) }}</span>
                                                <span class="ml-1 text-xs text-gray-600">
                                                    {{
                                                        ligne.unite ||
                                                        ((ligne.prix_pour || 'pack') === 'pack'
                                                            ? conditionnementArticle(ligne.article || ligne).conditionnement
                                                            : conditionnementArticle(ligne.article || ligne).sousConditionnement?.libelle ||
                                                              conditionnementArticle(ligne.article || ligne).libelle ||
                                                              (ligne.quantite > 1 ? 'pièces' : 'pièce'))
                                                    }}
                                                </span>
                                            </div>
                                            <span
                                                v-if="(ligne.prix_pour || 'pack') === 'pack' && ligne.multiplicateur && ligne.multiplicateur > 1"
                                                class="mt-1 block text-xs text-gray-500"
                                            >
                                                {{ conversionConditionnement(ligne.article || ligne, ligne.quantite, ligne.multiplicateur) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            {{
                                                formaterPrix(
                                                    Number(ligne.montant_ttc || 0) > 0
                                                        ? Number(ligne.montant_ttc) / Math.max(Number(ligne.quantite || 0), 1)
                                                        : Number(ligne.prix_vente_ht || 0),
                                                )
                                            }}
                                            FCFA
                                        </td>
                                        <td class="px-6 py-4 text-sm font-semibold text-gray-900">
                                            {{
                                                formaterPrix(
                                                    Number(ligne.montant_ttc || 0) > 0
                                                        ? Number(ligne.montant_ttc || 0)
                                                        : Number(ligne.quantite || 0) * Number(ligne.prix_vente_ht || 0),
                                                )
                                            }}
                                            FCFA
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Totaux -->
                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-6">
                        <div class="flex justify-end">
                            <div class="space-y-2 text-right">
                                <div class="flex items-center gap-4">
                                    <span class="text-gray-600">{{
                                        totauxAffiches.remisePct > 0 || totauxAffiches.escomptePct > 0 ? 'Total brut :' : 'Total HT :'
                                    }}</span>
                                    <span class="font-semibold">{{ formaterPrix(totauxAffiches.brut) }} FCFA</span>
                                </div>
                                <div v-if="totauxAffiches.remisePct > 0" class="flex items-center gap-4">
                                    <span class="text-gray-600">Remise ({{ displayNumber(totauxAffiches.remisePct) }}%) :</span>
                                    <span class="font-semibold text-rose-600">-{{ formaterPrix(totauxAffiches.remiseMontant) }} FCFA</span>
                                </div>
                                <div v-if="totauxAffiches.escomptePct > 0" class="flex items-center gap-4">
                                    <span class="text-gray-600">Escompte ({{ displayNumber(totauxAffiches.escomptePct) }}%) :</span>
                                    <span class="font-semibold text-amber-600">-{{ formaterPrix(totauxAffiches.escompteMontant) }} FCFA</span>
                                </div>
                                <div v-if="totauxAffiches.remisePct > 0 || totauxAffiches.escomptePct > 0" class="flex items-center gap-4">
                                    <span class="text-gray-600">Total net :</span>
                                    <span class="font-semibold">{{ formaterPrix(totauxAffiches.net) }} FCFA</span>
                                </div>
                                <div class="flex items-center gap-4">
                                    <span class="text-gray-600">Total TVA :</span>
                                    <span class="font-semibold"
                                        >{{ formaterPrix(selectedFacture.montant_tva || selectedFacture.total_tva || 0) }} FCFA</span
                                    >
                                </div>
                                <div class="flex items-center gap-4">
                                    <span class="text-gray-600">Total Précompte :</span>
                                    <span class="font-semibold text-purple-600">{{ formaterPrix(selectedFacture.montant_precompte || 0) }} FCFA</span>
                                </div>
                                <div class="flex items-center gap-4 text-lg">
                                    <span class="font-semibold text-gray-800">Total TTC :</span>
                                    <span class="font-bold text-green-700"
                                        >{{ formaterPrix(selectedFacture.total_ttc || selectedFacture.montant_ttc || 0) }} FCFA</span
                                    >
                                </div>
                                <div v-if="Number(selectedFacture.acompte || 0) > 0" class="flex items-center gap-4">
                                    <span class="text-gray-600">Acompte :</span>
                                    <span class="font-semibold text-blue-600">{{ formaterPrix(selectedFacture.acompte) }} FCFA</span>
                                </div>
                                <div v-if="Number(selectedFacture.acompte || 0) > 0" class="flex items-center gap-4 border-t pt-2 text-lg">
                                    <span class="font-semibold text-gray-800">Solde à payer :</span>
                                    <span class="font-bold text-red-700"
                                        >{{
                                            formaterPrix(
                                                Number(selectedFacture.total_ttc || selectedFacture.montant_ttc || 0) -
                                                    Number(selectedFacture.acompte || 0),
                                            )
                                        }}
                                        FCFA</span
                                    >
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Annulation -->
        <div v-if="factureAAnnuler" class="fixed inset-0 z-[1200] flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-xl bg-white shadow-2xl">
                <div class="border-b border-gray-200 p-6">
                    <h3 class="flex items-center gap-2 text-xl font-bold text-gray-800">
                        <XCircle class="h-6 w-6 text-red-500" />
                        Annuler la facture
                    </h3>
                    <p class="mt-2 text-gray-600">
                        Êtes-vous sûr de vouloir annuler la facture <strong>{{ factureAAnnuler.code_facture }}</strong> ?
                    </p>
                </div>

                <div class="p-6">
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Motif d'annulation * <span class="text-xs text-gray-500">(minimum 5 caractères)</span>
                    </label>
                    <textarea
                        v-model="motifAnnulation"
                        rows="4"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-red-500 focus:ring-2 focus:ring-red-200"
                        placeholder="Veuillez indiquer le motif de l'annulation (minimum 5 caractères)..."
                    ></textarea>
                    <div
                        v-if="motifAnnulation.trim()"
                        class="mt-1 text-xs"
                        :class="motifAnnulation.trim().length >= 5 ? 'text-green-600' : 'text-red-600'"
                    >
                        {{ motifAnnulation.trim().length }} / 5 caractères minimum
                    </div>
                </div>

                <div class="flex justify-end gap-3 border-t border-gray-200 p-6">
                    <button @click="factureAAnnuler = null" class="rounded-lg bg-gray-200 px-4 py-2 text-gray-800 hover:bg-gray-300">Annuler</button>
                    <button
                        @click="annulerFacture"
                        :disabled="!motifAnnulation.trim() || motifAnnulation.trim().length < 5"
                        :class="[
                            'flex items-center gap-2 rounded-lg px-4 py-2',
                            motifAnnulation.trim() && motifAnnulation.trim().length >= 5
                                ? 'bg-red-600 text-white hover:bg-red-700'
                                : 'cursor-not-allowed bg-gray-300 text-gray-500',
                        ]"
                    >
                        <XCircle class="h-4 w-4" />
                        Confirmer l'annulation
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de note pour impression de la liste -->
        <div v-if="showNoteListeModal" class="fixed inset-0 z-[1200] flex items-center justify-center bg-black/50 px-4">
            <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
                <!-- En-tête du modal -->
                <div class="rounded-t-2xl border-b border-gray-200 bg-gradient-to-r from-purple-500 to-pink-500 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="flex items-center gap-2 text-xl font-bold">📋 Note pour la liste des factures</h3>
                            <p class="mt-1 text-sm text-purple-100">
                                Ajoutez une note qui sera affichée sur le document imprimé ({{ factures.length }} facture(s))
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
                            placeholder="Ex: Liste des factures du mois d'octobre 2025&#10;Rapport hebdomadaire des ventes..."
                        ></textarea>
                    </div>

                    <!-- Résumé du filtre appliqué -->
                    <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-4">
                        <h4 class="mb-2 text-sm font-semibold text-gray-700">📊 Filtres appliqués :</h4>
                        <div class="space-y-1 text-xs text-gray-600">
                            <div v-if="filters.code_facture"><strong>Code facture :</strong> {{ filters.code_facture }}</div>
                            <div v-if="filters.client"><strong>Client :</strong> {{ filters.client }}</div>
                            <div v-if="filters.mode_paiement"><strong>Mode de paiement :</strong> {{ filters.mode_paiement }}</div>
                            <div v-if="filters.statut"><strong>Statut :</strong> {{ filters.statut }}</div>
                            <div v-if="filters.date_debut || filters.date_fin">
                                <strong>Période :</strong>
                                {{ filters.date_debut || '...' }} → {{ filters.date_fin || '...' }}
                            </div>
                            <div
                                v-if="
                                    !filters.code_facture &&
                                    !filters.client &&
                                    !filters.mode_paiement &&
                                    !filters.statut &&
                                    !filters.date_debut &&
                                    !filters.date_fin
                                "
                            >
                                <em>Aucun filtre appliqué - Toutes les factures</em>
                            </div>
                        </div>
                    </div>

                    <!-- Statistiques à imprimer -->
                    <div class="rounded-lg border border-purple-200 bg-purple-50 p-4">
                        <h4 class="mb-2 text-sm font-semibold text-purple-700">📈 Statistiques :</h4>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div><strong>Total factures :</strong> {{ factures.length }}</div>
                            <div><strong>Validées :</strong> {{ statistiques.validees }}</div>
                            <div><strong>Brouillons :</strong> {{ statistiques.brouillons }}</div>
                            <div><strong>CA Total :</strong> {{ formaterPrix(statistiques.montant_total) }} FCFA</div>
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

        <PrintCommentEditor
            :open="showCommentaireModal"
            v-model="commentaireImpression"
            document-label="de la facture"
            @close="fermerModalCommentaire"
            @print-without-comment="imprimerSansCommentaire"
            @save-and-print="confirmerEtImprimer"
        />

        <!-- Modal de sélection de caisse -->
        <div v-if="showCaisseModal" class="fixed inset-0 z-[1200] flex items-center justify-center bg-black/50 px-4">
            <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl">
                <!-- En-tête du modal -->
                <div class="rounded-t-2xl border-b border-gray-200 bg-gradient-to-r from-green-500 to-teal-500 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="flex items-center gap-2 text-xl font-bold">💰 Sélectionner une Caisse</h3>
                            <p class="mt-1 text-sm text-green-100">ℹ️ Choisissez la caisse pour enregistrer cette vente</p>
                        </div>
                        <button @click="fermerModalCaisse" class="text-white transition-colors hover:text-green-200">
                            <span class="text-3xl">&times;</span>
                        </button>
                    </div>
                </div>

                <!-- Corps du modal -->
                <div class="p-6">
                    <!-- Zone de recherche -->
                    <div class="mb-4">
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            <Search class="mr-1 inline h-4 w-4" />
                            Rechercher une caisse
                        </label>
                        <input
                            v-model="rechercheCaisse"
                            @input="rechercherCaisses"
                            @focus="rechercherCaisses"
                            type="text"
                            placeholder="Nom de la caisse, agence..."
                            class="w-full rounded-lg border border-gray-300 px-4 py-2 shadow-sm focus:border-green-500 focus:ring focus:ring-green-200"
                            autofocus
                        />
                    </div>

                    <!-- Liste des suggestions -->
                    <div
                        v-if="showCaisseSuggestions && caisseSuggestions.length > 0"
                        class="max-h-64 overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg"
                    >
                        <button
                            v-for="caisse in caisseSuggestions"
                            :key="caisse.id"
                            @click="selectionnerCaisse(caisse)"
                            class="w-full border-b border-gray-100 p-3 text-left transition-colors hover:bg-green-50 focus:bg-green-100"
                        >
                            <div class="flex items-center justify-between">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 font-semibold text-gray-800">
                                        <span
                                            :class="
                                                caisse.statut === 'active' ? 'h-2 w-2 rounded-full bg-green-500' : 'h-2 w-2 rounded-full bg-red-500'
                                            "
                                        ></span>
                                        {{ caisse.nom || caisse.nom_caisse }}
                                    </div>
                                    <div class="mt-1 flex items-center gap-3 text-xs text-gray-500">
                                        <span v-if="caisse.agence" class="flex items-center gap-1"> 🏢 {{ caisse.agence }} </span>
                                        <span v-if="caisse.caissier" class="flex items-center gap-1"> 👤 {{ caisse.caissier }} </span>
                                        <span class="font-semibold text-green-600"> 💰 {{ displayNumber(caisse.solde) }} </span>
                                    </div>
                                </div>
                                <div class="ml-3">
                                    <span class="text-green-500"> → </span>
                                </div>
                            </div>
                        </button>
                    </div>

                    <!-- Message si aucune caisse trouvée -->
                    <div
                        v-else-if="showCaisseSuggestions && caisseSuggestions.length === 0"
                        class="rounded-lg border border-gray-200 bg-gray-50 p-4 text-center text-sm text-gray-500"
                    >
                        Aucune caisse active trouvée
                    </div>

                    <!-- Message d'information -->
                    <div class="mt-4 rounded-lg bg-blue-50 p-3 text-xs text-blue-800">
                        <strong>💡 Astuce :</strong> Seules les caisses actives sont affichées. Un mouvement de caisse sera automatiquement créé lors
                        de la validation.
                    </div>

                    <!-- Caisse sélectionnée -->
                    <div v-if="caisseSelectionnee" class="mt-4 rounded-lg border border-green-200 bg-green-50 p-3">
                        <div class="text-sm">
                            <span class="font-semibold text-green-800">Caisse sélectionnée :</span>
                            <span class="ml-2 text-green-700">{{ caisseSelectionnee.nom || caisseSelectionnee.nom_caisse }}</span>
                        </div>
                    </div>
                </div>

                <!-- Pied du modal -->
                <div class="flex gap-3 rounded-b-2xl border-t border-gray-200 bg-gray-50 p-4">
                    <button
                        @click="fermerModalCaisse"
                        class="flex-1 rounded-lg bg-gray-200 px-4 py-2 text-gray-800 transition-colors hover:bg-gray-300"
                    >
                        Annuler
                    </button>
                    <button
                        v-if="caisseSelectionnee"
                        @click="procederValidation"
                        class="flex-1 rounded-lg bg-green-600 px-4 py-2 text-white transition-colors hover:bg-green-700"
                    >
                        ✅ Valider la Facture
                    </button>
                </div>
            </div>
        </div>
    </Teleport>

    <Teleport to="body">
        <div
            v-if="showConfirmationModal && factureAConfirmer"
            class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 p-4"
            @click.self="showConfirmationModal = false"
        >
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl">
                <div class="rounded-t-2xl border-b border-slate-200 bg-gradient-to-r from-orange-500 to-amber-500 px-6 py-4 text-white">
                    <h3 class="text-lg font-semibold">Confirmer la facture</h3>
                    <p class="mt-1 text-xs text-orange-50">Vérifiez le récapitulatif avant de confirmer.</p>
                </div>
                <div class="space-y-3 px-6 py-5 text-sm">
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Numéro</span>
                        <span class="font-semibold text-slate-900">{{ factureAConfirmer.code_facture }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Client</span>
                        <span class="text-right font-semibold text-slate-900">
                            {{ factureAConfirmer.client?.nom || factureAConfirmer.acheteur || factureAConfirmer.client_detail || '-' }}
                        </span>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-slate-200 pt-3">
                        <span class="text-slate-500">Montant TTC</span>
                        <span class="font-bold text-orange-700">{{ formaterPrix(factureAConfirmer.total_ttc || 0) }} FCFA</span>
                    </div>
                    <p class="rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-600">
                        Le statut passera à « en attente ». Le stock ne sera pas déduit et aucune écriture comptable ne sera créée.
                    </p>
                </div>
                <div class="flex justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">
                    <button
                        type="button"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        @click="showConfirmationModal = false"
                    >
                        Retour
                    </button>
                    <button
                        type="button"
                        class="rounded-xl bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700"
                        @click="confirmerFactureSelectionnee"
                    >
                        Confirmer
                    </button>
                </div>
            </div>
        </div>

        <div
            v-if="showValidationModal && factureAValider"
            class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 p-4"
            @click.self="showValidationModal = false"
        >
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl">
                <div class="rounded-t-2xl border-b border-slate-200 bg-gradient-to-r from-green-600 to-emerald-600 px-6 py-4 text-white">
                    <h3 class="text-lg font-semibold">Valider la facture</h3>
                    <p class="mt-1 text-xs text-green-50">Cette action est définitive.</p>
                </div>
                <div class="space-y-3 px-6 py-5 text-sm">
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Numéro</span>
                        <span class="font-semibold text-slate-900">{{ factureAValider.code_facture }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Montant TTC</span>
                        <span class="font-bold text-green-700">{{ formaterPrix(factureAValider.total_ttc || 0) }} FCFA</span>
                    </div>
                    <p class="rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-600">
                        Les articles seront déduits du stock, un encaissement sera créé dans la caisse choisie et la facture sera marquée comme
                        validée.
                    </p>
                </div>
                <div class="flex justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">
                    <button
                        type="button"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        @click="showValidationModal = false"
                    >
                        Retour
                    </button>
                    <button
                        type="button"
                        class="rounded-xl bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700"
                        @click="ouvrirModalCaisse"
                    >
                        Choisir la caisse
                    </button>
                </div>
            </div>
        </div>

        <div
            v-if="showSuppressionModal && factureASupprimer"
            class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 p-4"
            @click.self="showSuppressionModal = false"
        >
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl">
                <div class="rounded-t-2xl border-b border-slate-200 bg-gradient-to-r from-slate-700 to-slate-900 px-6 py-4 text-white">
                    <h3 class="text-lg font-semibold">Retirer cette facture de la liste ?</h3>
                    <p class="mt-1 text-xs text-slate-200">La facture restera enregistrée, elle sera seulement masquée de l’affichage.</p>
                </div>
                <div class="space-y-3 px-6 py-5 text-sm">
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Numéro</span>
                        <span class="font-semibold text-slate-900">{{ factureASupprimer.code_facture }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Client</span>
                        <span class="text-right font-semibold text-slate-900">
                            {{ factureASupprimer.client?.nom || factureASupprimer.acheteur || factureASupprimer.client_detail || '-' }}
                        </span>
                    </div>
                    <p class="rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-600">
                        Aucune donnée n’a été supprimée. La facture n’apparaîtra plus dans cette liste pendant la session en cours.
                    </p>
                </div>
                <div class="flex justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">
                    <button
                        type="button"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        @click="showSuppressionModal = false"
                    >
                        Retour
                    </button>
                    <button
                        type="button"
                        class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900"
                        @click="supprimerFactureDeLaListe"
                    >
                        Retirer de la liste
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup lang="ts">
import DocumentActionsMenu from '@/components/ui/DocumentActionsMenu.vue';
import PrintCommentEditor from '@/components/ui/PrintCommentEditor.vue';
import SalesDocumentFilledFields from '@/components/ui/SalesDocumentFilledFields.vue';
import { useDataRefresh } from '@/composables/useDataRefresh';
import { useModeDetection } from '@/composables/useModeDetection';
import { useOpenWindow, type OpenWindowPayload } from '@/composables/useOpenWindow';
import axiosInstance from '@/lib/axios';
import { conditionnementArticle, conversionConditionnement } from '@/lib/conditionnement';
import { displayNumber } from '@/lib/numberDisplay';
import { getDownloadUrl } from '@/utils/url';
import { usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Boxes,
    Building,
    Calendar,
    CheckCircle,
    Clock,
    CreditCard,
    DollarSign,
    Eye,
    FileText,
    Pencil,
    Printer,
    RotateCcw,
    Search,
    User,
    UserCheck,
    X,
    XCircle,
} from 'lucide-vue-next';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { usePermissions } from '../../composables/usePermissions';

// Props
const props = defineProps<{
    title?: string;
}>();

// Déclarer les événements émis
const emit = defineEmits(['fermer', 'updated', 'open-window']);
const openWindowFromParent = useOpenWindow();

function requestOpenWindow(payload: OpenWindowPayload): void {
    emit('open-window', payload);
    openWindowFromParent?.(payload);
}

// Détection du mode avec vérification directe en fallback
const titleRef = computed(() => props.title || '');
const { isActionMode: isActionModeDetected, isConsultationMode: isConsultationModeDetected } = useModeDetection(titleRef);

// Computed supplémentaires pour une détection plus robuste
const isActionMode = computed(() => {
    const title = titleRef.value;
    return isActionModeDetected.value || (typeof title === 'string' && title.includes('Action'));
});

const isConsultationMode = computed(() => {
    const title = titleRef.value;
    return isConsultationModeDetected.value || (typeof title === 'string' && title.includes('Afficher'));
});

// Permissions
const { hasPermission } = usePermissions();

// Récupérer les informations de l'utilisateur connecté
const page = usePage();
const currentUser = computed(() => page.props.auth?.user);

// Vérifier si l'utilisateur connecté est un vendeur
const isCurrentUserVendeur = computed(() => {
    return currentUser.value?.authenticatable_type === 'App\\Models\\Vendeur';
});

const factures = ref([]);
const selectedFacture = ref(null);

const totauxAffiches = computed(() => {
    const f = selectedFacture.value;
    if (!f) return { brut: 0, remisePct: 0, remiseMontant: 0, escomptePct: 0, escompteMontant: 0, net: 0, hasLigneTtc: false };
    const lignes = Array.isArray(f.lignes) ? f.lignes : [];
    const hasLigneTtc = lignes.some((l) => Number((l as any)?.montant_ttc || 0) > 0);
    const brut = hasLigneTtc
        ? lignes.reduce(
              (s, l) =>
                  s +
                  (Number((l as any)?.montant_ttc || 0) > 0
                      ? Number((l as any).montant_ttc)
                      : Number((l as any)?.quantite || 0) * Number((l as any)?.prix_vente_ht || 0)),
              0,
          )
        : Number((f as any).total_ht || 0);
    const remisePct = Number((f as any).remise || 0);
    const escomptePct = Number((f as any).escompte || 0);
    const remiseMontant = (brut * remisePct) / 100;
    const apresRemise = brut - remiseMontant;
    const escompteMontant = (apresRemise * escomptePct) / 100;
    const net = apresRemise - escompteMontant;
    return { brut, remisePct, remiseMontant, escomptePct, escompteMontant, net, hasLigneTtc };
});

const canEditFacture = (facture) => ['brouillon', 'en_attente'].includes(facture?.statut);

const STATUTS_VALIDEES = ['validee', 'validée', 'valide', 'validé'];
const estValidee = (facture) => STATUTS_VALIDEES.includes(facture?.statut);
const estEnCours = (facture) => facture?.statut === 'en_cours' || facture?.statut_livraison === 'en_cours';

async function ouvrirModification(facture) {
    if (!facture?.id) {
        return;
    }

    try {
        const { data } = await axiosInstance.get(`/factures/${facture.id}`);
        requestOpenWindow({
            title: `Modifier la facture de vente directe · ${data.code_facture || facture.code_facture || ''}`,
            viewName: 'FactureVenteDirect',
            props: { initialDocument: data, editMode: true },
        });
        selectedFacture.value = null;
    } catch (error) {
        console.error('Erreur lors du chargement de la facture à modifier:', error);
        window.$toast?.error('Impossible de charger la facture à modifier.');
    }
}

const factureAAnnuler = ref(null);
const motifAnnulation = ref('');
const loading = ref(false);

const showConfirmationModal = ref(false);
const factureAConfirmer = ref(null);
const showValidationModal = ref(false);
const showSuppressionModal = ref(false);
const factureASupprimer = ref(null);
const traitementAction = ref(false);

const CLE_FACTURES_MASQUEES = 'factures:masquees-liste';

const lireFacturesMasquees = () => {
    try {
        const donnees = JSON.parse(window.sessionStorage.getItem(CLE_FACTURES_MASQUEES) || '[]');
        return new Set(Array.isArray(donnees) ? donnees.map(Number).filter(Number.isFinite) : []);
    } catch {
        return new Set();
    }
};

const facturesMasquees = ref(lireFacturesMasquees());

const filtrerFacturesMasquees = (liste) => (liste || []).filter((facture) => !facturesMasquees.value.has(Number(facture.id)));

const persisterFacturesMasquees = () => {
    try {
        window.sessionStorage.setItem(CLE_FACTURES_MASQUEES, JSON.stringify([...facturesMasquees.value]));
    } catch {
        // Le masquage reste valable pour la session même si le stockage est indisponible.
    }
};

const peutMasquerFacture = (facture) => ['brouillon', 'en_attente'].includes(facture?.statut) && !estEnCours(facture);

const filters = ref({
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
    date_debut: '',
    date_fin: '',
    statut: '', // Nouveau filtre par statut
});

// Variables pour l'autocomplétion
const showCodeFactureSuggestions = ref(false);
const showClientSuggestions = ref(false);
const showCommercialSuggestions = ref(false);
const showVendeurSuggestions = ref(false);
const showArticleSuggestions = ref(false);

const codeFactureSuggestions = ref([]);
const clientSuggestions = ref([]);
const commercialSuggestions = ref([]);
const vendeurSuggestions = ref([]);
const articleSuggestions = ref([]);

// Données pour l'autocomplétion
const allCodeFactures = ref([]);
const allClients = ref([]);
const allCommerciaux = ref([]);
const allVendeurs = ref([]);
const allAgences = ref([]);
const agences = ref([]);
const allTauxTVA = ref([]);
const allTauxRemise = ref([]);
const allModesPaiement = ref([]);
const allArticles = ref([]);

// Variables pour la sélection de caisse lors de la validation
const showCaisseModal = ref(false);
const rechercheCaisse = ref('');
const caisseSuggestions = ref([]);
const showCaisseSuggestions = ref(false);
const caisseSelectionnee = ref(null);
const caisses = ref([]);
const factureAValider = ref(null); // Stocker la facture en attente de validation

// Variables pour le modal de commentaire d'impression
const showCommentaireModal = ref(false);
const commentaireImpression = ref('');
const factureAPimprimer = ref(null);
const billingFormats = ref([]);
const selectedFormatId = ref(null);

// Variables pour l'impression de la liste filtrée
const showNoteListeModal = ref(false);
const noteListeImpression = ref('');

function parseMontant(valeur: unknown): number {
    if (valeur === null || valeur === undefined || valeur === '') {
        return 0;
    }

    if (typeof valeur === 'number') {
        return Number.isFinite(valeur) ? valeur : 0;
    }

    const montant = String(valeur)
        .trim()
        .replace(/\s/g, '')
        .replace(/[^\d,.-]/g, '');

    if (!montant) {
        return 0;
    }

    const hasComma = montant.includes(',');
    const hasDot = montant.includes('.');

    let normalized = montant;
    if (hasComma && hasDot) {
        normalized = montant.replace(/\./g, '').replace(',', '.');
    } else if (hasComma) {
        normalized = montant.replace(',', '.');
    } else if (/^-?\d{1,3}(\.\d{3})+$/.test(montant)) {
        normalized = montant.replace(/\./g, '');
    } else if ((montant.match(/\./g) || []).length > 1) {
        normalized = montant.replace(/\./g, '');
    }

    const parsed = Number(normalized);
    return Number.isFinite(parsed) ? parsed : 0;
}

// Watch pour debug (après toutes les déclarations de variables)
watch([titleRef, isActionMode, isConsultationMode], ([newTitle, actionMode, consultationMode]: [string, boolean, boolean]) => {}, {
    immediate: true,
});

// Statistiques calculées côté serveur sur l'ensemble des factures filtrées
const statistiques = ref({
    total: 0,
    validees: 0,
    annulees: 0,
    brouillons: 0,
    en_attente: 0,
    total_ht: 0,
    total_tva: 0,
    total_precompte: 0,
    total_remise: 0,
    total_escompte: 0,
    montant_total: 0,
});

const pagination = reactive({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
    from: 0,
    to: 0,
});

// Fonction pour formater les prix
function formaterPrix(prix) {
    const montant = parseMontant(prix);
    if (!Number.isFinite(montant)) {
        return '0';
    }
    return Math.round(montant)
        .toLocaleString('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0,
        })
        .replace(/\s/g, '.');
}

// Fonction pour formater les taux (TVA, remise)
function formatTaux(taux) {
    if (taux === null || taux === undefined || isNaN(taux)) {
        return '0';
    }

    const valeur = parseFloat(taux);

    // Debug pour voir la valeur exacte

    // Si c'est un nombre entier, l'afficher sans décimales
    if (Number.isInteger(valeur)) {
        return valeur.toString();
    }

    // Pour les nombres décimaux, afficher avec le bon nombre de décimales
    // Convertir en string pour préserver les décimales exactes
    const valeurStr = valeur.toString();

    // Si c'est un nombre entier dans la string (ex: "19.0"), afficher sans décimales
    if (valeurStr.endsWith('.0')) {
        return Math.floor(valeur).toString();
    }

    // Sinon, afficher avec les décimales présentes
    return valeurStr;
}

function formatDate(date) {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

let requeteFacturesId = 0;
let filtreFacturesTimeout: ReturnType<typeof setTimeout> | null = null;

async function fetchFactures() {
    loading.value = true;
    const requeteId = ++requeteFacturesId;
    try {
        const response = await axiosInstance.get('/factures', {
            params: {
                ...filters.value,
                page: pagination.current_page,
            },
        });

        // Ignorer les réponses obsolètes (filtres tapés entre-temps)
        if (requeteId !== requeteFacturesId) {
            return;
        }

        const payload = response.data || {};
        factures.value = filtrerFacturesMasquees(Array.isArray(payload) ? payload : payload.data || []);

        if (payload.meta) {
            Object.assign(pagination, payload.meta);
        }

        if (payload.stats) {
            Object.assign(statistiques.value, payload.stats);
        }
    } catch (error) {
        console.error('Erreur lors du chargement des factures:', error);
        factures.value = [];
    } finally {
        if (requeteId === requeteFacturesId) {
            loading.value = false;
        }
    }
}

// Attend la fin de la saisie avant de relancer la recherche et revient en page 1
function appliquerFiltres() {
    if (filtreFacturesTimeout) {
        clearTimeout(filtreFacturesTimeout);
    }

    filtreFacturesTimeout = setTimeout(() => {
        pagination.current_page = 1;
        fetchFactures();
    }, 300);
}

function pagePrecedente() {
    if (pagination.current_page > 1) {
        pagination.current_page--;
        fetchFactures();
    }
}

function rechercher() {
    pagination.current_page = 1;
    fetchFactures();
}

function pageSuivante() {
    if (pagination.current_page < pagination.last_page) {
        pagination.current_page++;
        fetchFactures();
    }
}

function resetFilters() {
    filters.value = {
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
        date_debut: '',
        date_fin: '',
        statut: '',
    };
    pagination.current_page = 1;
    fetchFactures();
}

async function voirFacture(facture) {
    // Afficher immédiatement la ligne, puis compléter avec le détail complet (lignes)
    selectedFacture.value = facture;

    if (!facture?.id) {
        return;
    }

    try {
        const response = await axiosInstance.get(`/factures/${facture.id}`);
        selectedFacture.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement du détail de la facture:', error);
    }
}

function initAnnulation(facture) {
    // Vérifier que la facture n'est pas déjà validée
    if (estValidee(facture)) {
        window.$toast?.warning(
            'Une facture validée ne peut pas être annulée. Le stock a déjà été déduit et les opérations comptables ont été créées.',
        );
        return;
    }

    factureAAnnuler.value = facture;
    motifAnnulation.value = '';
}

async function annulerFacture() {
    const motif = motifAnnulation.value.trim();

    if (!motif) {
        window.$toast?.warning("Veuillez indiquer un motif d'annulation");
        return;
    }

    if (motif.length < 5) {
        window.$toast?.warning("Le motif d'annulation doit contenir au moins 5 caractères");
        return;
    }

    try {
        const response = await axiosInstance.post(`/factures/${factureAAnnuler.value.id}/annuler`, {
            motif: motif,
        });

        // Mettre à jour la facture dans la liste avec les données complètes retournées par le serveur
        const index = factures.value.findIndex((f) => f.id === factureAAnnuler.value.id);
        if (index !== -1 && response.data?.facture) {
            // Utiliser Object.assign pour garantir la réactivité de Vue
            Object.assign(factures.value[index], response.data.facture);
        } else if (index !== -1) {
            // Fallback : si la facture n'est pas dans la réponse, recharger la liste complète
            await fetchFactures();
        } else {
            // Si la facture n'est pas trouvée dans la liste, recharger
            await fetchFactures();
        }

        factureAAnnuler.value = null;
        motifAnnulation.value = '';

        // Afficher un message de succès
        window.$toast?.success('Facture annulée avec succès !');
    } catch (error) {
        console.error("Erreur lors de l'annulation:", error);

        // Afficher le message d'erreur du serveur si disponible
        const errorMsg =
            error.response?.data?.errors?.motif?.[0] ||
            error.response?.data?.message ||
            error.response?.data?.error ||
            "Erreur lors de l'annulation de la facture";

        window.$toast?.error(errorMsg);
    }
}

async function imprimerPDF(facture) {
    factureAPimprimer.value = facture;
    commentaireImpression.value = facture.commentaire_impression || '';
    try {
        const res = await axiosInstance.get('/api/billing-formats');
        billingFormats.value = res.data.formats || [];
        const defaultF = billingFormats.value.find((f) => f.is_default);
        selectedFormatId.value = defaultF ? defaultF.id : (billingFormats.value[0]?.id ?? null);
    } catch (_) {
        billingFormats.value = [];
        selectedFormatId.value = null;
    }
    showCommentaireModal.value = true;
}

// Fonction pour appliquer le formatage au texte sélectionné
function appliquerFormatage(type) {
    const textarea = document.getElementById('commentaire-textarea');
    if (!textarea) return;

    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const texteSelectionne = commentaireImpression.value.substring(start, end);

    if (!texteSelectionne) {
        window.$toast?.warning('Veuillez sélectionner du texte à formater');
        return;
    }

    let texteFormate = '';
    switch (type) {
        case 'gras':
            texteFormate = `<strong>${texteSelectionne}</strong>`;
            break;
        case 'italique':
            texteFormate = `<em>${texteSelectionne}</em>`;
            break;
        case 'souligne':
            texteFormate = `<u>${texteSelectionne}</u>`;
            break;
    }

    commentaireImpression.value = commentaireImpression.value.substring(0, start) + texteFormate + commentaireImpression.value.substring(end);
}

// Fonction pour insérer un saut de ligne
function insererSautDeLigne() {
    const textarea = document.getElementById('commentaire-textarea');
    if (!textarea) return;

    const position = textarea.selectionStart;
    commentaireImpression.value = commentaireImpression.value.substring(0, position) + '<br>' + commentaireImpression.value.substring(position);
}

// Fonction pour confirmer et imprimer avec le commentaire
async function confirmerEtImprimer() {
    if (!factureAPimprimer.value) return;

    try {
        // Sauvegarder le commentaire dans la base de données
        await axiosInstance.put(`/factures/${factureAPimprimer.value.id}/commentaire-impression`, {
            commentaire_impression: commentaireImpression.value,
        });

        // Fermer le modal
        showCommentaireModal.value = false;

        // Attendre un court délai pour s'assurer que la sauvegarde est complète
        await new Promise((resolve) => setTimeout(resolve, 300));

        const base = getDownloadUrl(`/factures/${factureAPimprimer.value.id}/pdf`);
        const url = selectedFormatId.value ? `${base}${base.includes('?') ? '&' : '?'}format_id=${selectedFormatId.value}` : base;
        window.open(url, '_blank');
        fetchFactures();
    } catch (error) {
        console.error('Erreur lors de la sauvegarde du commentaire:', error);
        window.$toast?.error('Erreur lors de la sauvegarde du commentaire');
    }
}

// Fonction pour imprimer sans commentaire
function imprimerSansCommentaire() {
    if (!factureAPimprimer.value) return;
    showCommentaireModal.value = false;
    const base = getDownloadUrl(`/factures/${factureAPimprimer.value.id}/pdf`);
    const url = selectedFormatId.value ? `${base}${base.includes('?') ? '&' : '?'}format_id=${selectedFormatId.value}` : base;
    window.open(url, '_blank');
}

// Fonction pour fermer le modal de commentaire
function fermerModalCommentaire() {
    showCommentaireModal.value = false;
    commentaireImpression.value = '';
    factureAPimprimer.value = null;
}

// Fonctions pour l'impression de la liste
function ouvrirModalNoteListe() {
    noteListeImpression.value = '';
    showNoteListeModal.value = true;
}

function fermerModalNoteListe() {
    showNoteListeModal.value = false;
    noteListeImpression.value = '';
}

function imprimerListeSansNote() {
    showNoteListeModal.value = false;
    genererPDFListe();
}

function imprimerListeAvecNote() {
    showNoteListeModal.value = false;
    genererPDFListe(noteListeImpression.value);
}

function genererPDFListe(note = null) {
    // Construire l'URL avec les filtres et la note
    const params = new URLSearchParams();

    // Ajouter tous les filtres actifs
    Object.keys(filters.value).forEach((key) => {
        if (filters.value[key]) {
            params.append(key, filters.value[key]);
        }
    });

    // Ajouter la note si présente
    if (note) {
        params.append('note', note);
    }

    // Ouvrir le PDF dans un nouvel onglet
    const url = `/factures/liste/pdf?${params.toString()}`;
    window.open(url, '_blank');
}

// Méthodes d'autocomplétion
async function loadAutocompleteData() {
    try {
        // Charger les données pour l'autocomplétion
        const [facturesRes, clientsRes, commerciauxRes, vendeursRes, agencesRes, modesPaiementRes, articlesRes] = await Promise.all([
            axiosInstance.get('/factures'),
            axiosInstance.get('/clients'),
            axiosInstance.get('/commerciaux'),
            axiosInstance.get('/vendeurs'),
            axiosInstance.get('/agences?all=true'),
            axiosInstance.get('/mode-paiements'),
            axiosInstance.get('/articles'),
        ]);

        // Les endpoints de liste peuvent renvoyer un tableau ou une réponse paginée ({ data: [] }).
        const asArray = (payload: any): any[] => (Array.isArray(payload) ? payload : Array.isArray(payload?.data) ? payload.data : []);
        const factures = asArray(facturesRes.data);
        const clients = asArray(clientsRes.data);
        const commerciaux = asArray(commerciauxRes.data);
        const vendeurs = asArray(vendeursRes.data);
        const agencesListe = asArray(agencesRes.data);
        const modesPaiement = asArray(modesPaiementRes.data);
        const articles = asArray(articlesRes.data);

        // Extraire les codes de factures
        allCodeFactures.value = factures.map((f) => f.code_facture).filter(Boolean);

        // Extraire les noms de clients
        allClients.value = clients.map((c) => c.nom).filter(Boolean);

        // Extraire les noms de commerciaux
        allCommerciaux.value = commerciaux.map((c) => c.nom).filter(Boolean);

        // Extraire les noms de vendeurs (uniquement depuis la table vendeurs)
        allVendeurs.value = vendeurs.map((v) => v.nom_complet || `${v.prenom} ${v.nom}`).filter(Boolean);

        // Extraire les noms d'agences
        allAgences.value = agencesListe.map((a) => a.libelle).filter(Boolean);
        // Stocker les objets agences complets
        agences.value = agencesListe;

        // Extraire les taux de TVA depuis les factures et lignes
        const tauxTVA = new Set();
        factures.forEach((facture) => {
            // TVA globale de la facture
            if (facture.tva !== null && facture.tva !== undefined) {
                tauxTVA.add(parseFloat(facture.tva));
            }
            // TVA des lignes
            facture.lignes?.forEach((ligne) => {
                if (ligne.tva !== null && ligne.tva !== undefined) {
                    tauxTVA.add(parseFloat(ligne.tva));
                }
            });
        });
        allTauxTVA.value = Array.from(tauxTVA).sort((a, b) => a - b);

        // Extraire les taux de remise depuis les factures existantes
        const tauxRemise = new Set();
        factures.forEach((facture) => {
            if (facture.remise !== null && facture.remise !== undefined) {
                tauxRemise.add(parseFloat(facture.remise));
            }
        });
        allTauxRemise.value = Array.from(tauxRemise).sort((a, b) => a - b);

        // Extraire les modes de paiement depuis la table mode_paiements
        allModesPaiement.value = modesPaiement.map((mode) => mode.libelle).filter(Boolean);

        // Extraire les noms d'articles
        allArticles.value = articles.map((article) => article.nom).filter(Boolean);
    } catch (error) {
        console.error("Erreur lors du chargement des données d'autocomplétion:", error);
        // Initialiser les tableaux vides pour éviter les erreurs
        allCodeFactures.value = [];
        allClients.value = [];
        allCommerciaux.value = [];
        allVendeurs.value = [];
        allAgences.value = [];
        agences.value = [];
        allTauxTVA.value = [];
        allTauxRemise.value = [];
        allModesPaiement.value = [];
        allArticles.value = [];
    }
}

// Fonctions de recherche pour l'autocomplétion
function searchCodeFacture() {
    const query = filters.value.code_facture.toLowerCase();
    if (query.length === 0) {
        codeFactureSuggestions.value = [];
        return;
    }
    codeFactureSuggestions.value = allCodeFactures.value.filter((code) => code.toLowerCase().includes(query)).slice(0, 10);
}

function searchClients() {
    const query = filters.value.client.toLowerCase();
    if (query.length === 0) {
        clientSuggestions.value = [];
        return;
    }
    clientSuggestions.value = allClients.value.filter((client) => client.toLowerCase().includes(query)).slice(0, 10);
}

function searchCommerciaux() {
    const query = filters.value.commercial.toLowerCase();
    if (query.length === 0) {
        commercialSuggestions.value = [];
        return;
    }
    commercialSuggestions.value = allCommerciaux.value.filter((commercial) => commercial.toLowerCase().includes(query)).slice(0, 10);
}

function searchVendeurs() {
    const query = filters.value.vendeur.toLowerCase();
    if (query.length === 0) {
        vendeurSuggestions.value = [];
        return;
    }
    vendeurSuggestions.value = allVendeurs.value.filter((vendeur) => vendeur.toLowerCase().includes(query)).slice(0, 10);
}

function searchArticles() {
    const query = filters.value.article.toLowerCase();
    if (query.length === 0) {
        articleSuggestions.value = [];
        return;
    }
    articleSuggestions.value = allArticles.value.filter((article) => article.toLowerCase().includes(query)).slice(0, 10);
}

// Fonctions de sélection pour l'autocomplétion
function selectCodeFacture(suggestion) {
    filters.value.code_facture = suggestion;
    showCodeFactureSuggestions.value = false;
    fetchFactures();
}

function selectClient(suggestion) {
    filters.value.client = suggestion;
    showClientSuggestions.value = false;
    fetchFactures();
}

function selectCommercial(suggestion) {
    filters.value.commercial = suggestion;
    showCommercialSuggestions.value = false;
    fetchFactures();
}

function selectVendeur(suggestion) {
    filters.value.vendeur = suggestion;
    showVendeurSuggestions.value = false;
    fetchFactures();
}

function selectArticle(suggestion) {
    filters.value.article = suggestion;
    showArticleSuggestions.value = false;
    fetchFactures();
}

// Fonction pour obtenir la classe CSS de la ligne selon le type et statut
function getRowClass(facture) {
    if (facture.statut === 'annulée') {
        return 'bg-red-50';
    }
    if (facture.type_facture === 'vente_direct' && facture.statut === 'validée') {
        return 'bg-blue-50';
    }
    return '';
}

// Fonction pour obtenir la classe CSS du statut
function getStatutClass(statut) {
    switch (statut) {
        case 'validee':
        case 'validée':
        case 'valide':
            return 'bg-green-100 text-green-800';
        case 'annulee':
        case 'annulée':
        case 'annule':
        case 'annulé':
            return 'bg-red-100 text-red-800';
        case 'brouillon':
            return 'bg-orange-100 text-orange-800';
        case 'en_attente':
            return 'bg-yellow-100 text-yellow-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
}

// Fonction pour obtenir le label du statut
function getStatutLabel(statut) {
    switch (statut) {
        case 'validee':
        case 'validée':
        case 'valide':
            return 'Validée';
        case 'annulee':
        case 'annulée':
        case 'annule':
        case 'annulé':
            return 'Annulée';
        case 'brouillon':
            return 'Brouillon';
        case 'en_attente':
            return 'En Attente';
        default:
            return statut;
    }
}

// Fonction pour confirmer une facture (vendeur seulement)
function confirmerFacture(facture) {
    factureAConfirmer.value = facture;
    showConfirmationModal.value = true;
}

async function confirmerFactureSelectionnee() {
    const facture = factureAConfirmer.value;
    if (!facture || traitementAction.value) {
        return;
    }

    traitementAction.value = true;
    try {
        const response = await axiosInstance.post(`/factures/${facture.id}/confirmer`);

        const index = factures.value.findIndex((f) => f.id === facture.id);
        if (index !== -1) {
            factures.value[index].statut = 'en_attente';
            factures.value[index].vendeur = response.data.vendeur;
        }

        showConfirmationModal.value = false;
        factureAConfirmer.value = null;
        window.$toast?.success('Facture confirmée avec succès !');

        fetchFactures();
    } catch (error) {
        console.error('Erreur lors de la confirmation:', error);
        window.$toast?.error('Erreur lors de la confirmation de la facture : ' + (error.response?.data?.error || error.message));
    } finally {
        traitementAction.value = false;
    }
}

function ouvrirSuppressionFacture(facture) {
    if (!peutMasquerFacture(facture)) {
        window.$toast?.warning('Cette facture ne peut pas être retirée de la liste.');
        return;
    }
    factureASupprimer.value = facture;
    showSuppressionModal.value = true;
}

function supprimerFactureDeLaListe() {
    const facture = factureASupprimer.value;
    if (!facture?.id) {
        return;
    }

    facturesMasquees.value.add(Number(facture.id));
    persisterFacturesMasquees();
    factures.value = filtrerFacturesMasquees(factures.value);
    if (selectedFacture.value?.id === facture.id) {
        selectedFacture.value = null;
    }

    showSuppressionModal.value = false;
    factureASupprimer.value = null;
    window.$toast?.success('Facture retirée de la liste.');
}

// Fonction pour valider une facture manuelle
function validerFacture(facture) {
    factureAValider.value = facture;
    showValidationModal.value = true;
}

function ouvrirModalCaisse() {
    showValidationModal.value = false;
    showCaisseModal.value = true;
    rechercherCaisses();
}

// Fonction pour procéder à la validation après sélection de la caisse
async function procederValidation() {
    if (!caisseSelectionnee.value || !factureAValider.value) {
        window.$toast?.warning('Veuillez sélectionner une caisse');
        return;
    }

    if (traitementAction.value) {
        return;
    }

    traitementAction.value = true;
    try {
        const caisseNom = caisseSelectionnee.value.nom || caisseSelectionnee.value.nom_caisse;

        // Envoyer la requête de validation avec l'ID de la caisse
        await axiosInstance.post(`/factures/${factureAValider.value.id}/valider`, {
            caisse_id: caisseSelectionnee.value.id,
            caisse_uuid: null,
        });

        // Mettre à jour la facture dans la liste
        const index = factures.value.findIndex((f) => f.id === factureAValider.value.id);
        if (index !== -1) {
            factures.value[index].statut = 'validée';
        }

        // Fermer le modal
        showCaisseModal.value = false;
        caisseSelectionnee.value = null;
        factureAValider.value = null;

        window.$toast?.success(`Facture validée avec succès ! Mouvement de caisse créé dans : ${caisseNom}`);

        // Recharger les données pour mettre à jour les statistiques
        fetchFactures();
    } catch (error) {
        console.error('Erreur lors de la validation:', error);
        window.$toast?.error('Erreur lors de la validation de la facture : ' + (error.response?.data?.error || error.message));
    } finally {
        traitementAction.value = false;
    }
}

// Fonction pour rechercher les caisses
function rechercherCaisses() {
    const terme = rechercheCaisse.value;

    if (!terme || terme.length === 0) {
        caisseSuggestions.value = caisses.value.filter((c) => c.statut === 'active').slice(0, 20);
        showCaisseSuggestions.value = true;
        return;
    }

    caisseSuggestions.value = caisses.value
        .filter((caisse) => {
            const nom = caisse.nom || caisse.nom_caisse || '';
            const agence = caisse.agence || '';
            const caissier = caisse.caissier || '';

            return (
                (nom.toLowerCase().includes(terme.toLowerCase()) ||
                    agence.toLowerCase().includes(terme.toLowerCase()) ||
                    caissier.toLowerCase().includes(terme.toLowerCase())) &&
                caisse.statut === 'active'
            );
        })
        .slice(0, 20);

    showCaisseSuggestions.value = true;
}

// Fonction pour sélectionner une caisse
function selectionnerCaisse(caisse) {
    caisseSelectionnee.value = caisse;
    rechercheCaisse.value = caisse.nom || caisse.nom_caisse;
    showCaisseSuggestions.value = false;
}

// Fonction pour fermer le modal de caisse
function fermerModalCaisse() {
    showCaisseModal.value = false;
    rechercheCaisse.value = '';
    caisseSuggestions.value = [];
    showCaisseSuggestions.value = false;
    caisseSelectionnee.value = null;
    factureAValider.value = null;
}

useDataRefresh(
    [
        'factures',
        'clients',
        'commerciaux',
        'vendeurs',
        'agences',
        'modes-paiement',
        'articles',
        'caisses',
        'reglements',
        'creances',
        'tva',
        'remises',
        'precomptes',
        'conditionnements',
    ],
    async () => {
        await Promise.all([fetchFactures(), loadAutocompleteData(), chargerCaisses()]);
    },
);

onMounted(async () => {
    await Promise.all([fetchFactures(), loadAutocompleteData(), chargerCaisses()]);
});

// Watcher pour rendre les filtres automatiques
watch(
    filters,
    () => {
        pagination.current_page = 1;
        fetchFactures();
    },
    { deep: true },
);

// Fonction pour charger les caisses actives
async function chargerCaisses() {
    try {
        const response = await axiosInstance.get('/caisses', { params: { statut: 'active' } });
        caisses.value = Array.isArray(response.data) ? response.data : [];
    } catch (error) {
        console.error('❌ Erreur lors du chargement des caisses:', error);
        caisses.value = [];
    }
}
</script>

<style scoped>
/* Styles personnalisés si nécessaire */
</style>
