<template>
    <div class="p-6 space-y-8 bg-white shadow-xl rounded-2xl border border-gray-200">
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-bold flex items-center gap-2" :class="isConsultationMode ? 'text-blue-700' : isActionMode ? 'text-orange-700' : 'text-blue-700'">
                <FileText class="w-6 h-6" :class="isConsultationMode ? 'text-blue-500' : isActionMode ? 'text-orange-500' : 'text-blue-500'" />
                {{ isConsultationMode ? '📋 Afficher les Factures' : isActionMode ? '⚙️ Actions sur les Factures' : 'Consultation des Factures' }}
            </h2>
            <!-- Debug badge (à retirer en production) -->
            <div v-if="props.title" class="text-xs px-2 py-1 rounded" :class="isActionMode ? 'bg-orange-100 text-orange-700' : isConsultationMode ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700'">
                Mode: {{ isActionMode ? 'Action' : isConsultationMode ? 'Afficher' : 'Standard' }} | Titre: {{ props.title }}
            </div>
        </div>



        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-6">
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-blue-600">Total Factures</p>
                        <p class="text-2xl font-bold text-blue-900">{{ statistiques.total }}</p>
                    </div>
                    <FileText class="w-8 h-8 text-blue-500" />
                </div>
            </div>

            <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-green-600">Validées</p>
                        <p class="text-2xl font-bold text-green-900">{{ statistiques.validees }}</p>
                    </div>
                    <CheckCircle class="w-8 h-8 text-green-500" />
                </div>
            </div>

            <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-orange-600">Brouillons</p>
                        <p class="text-2xl font-bold text-orange-900">{{ statistiques.brouillons }}</p>
                    </div>
                    <Clock class="w-8 h-8 text-orange-500" />
                </div>
            </div>

            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-yellow-600">En attente</p>
                        <p class="text-2xl font-bold text-yellow-900">{{ statistiques.en_attente }}</p>
                    </div>
                    <UserCheck class="w-8 h-8 text-yellow-500" />
                </div>
            </div>

            <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-red-600">Annulées</p>
                        <p class="text-2xl font-bold text-red-900">{{ statistiques.annulees }}</p>
                    </div>
                    <XCircle class="w-8 h-8 text-red-500" />
                </div>
            </div>
        </div>

        <!-- Chiffre d'affaires en ligne séparée -->
        <div class="mb-6">
            <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-purple-600">Chiffre d'Affaires Total</p>
                        <p class="text-3xl font-bold text-purple-900">{{ formaterPrix(statistiques.montant_total) }} FCFA</p>
                    </div>
                    <DollarSign class="w-10 h-10 text-purple-500" />
                </div>
            </div>
        </div>

        <!-- Détails financiers -->
        <div class="bg-gray-50 border border-gray-200 rounded-xl p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                <DollarSign class="w-5 h-5 text-green-500" />
                Répartition du Chiffre d'Affaires
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Total HT</p>
                            <p class="text-xl font-bold text-gray-900">{{ formaterPrix(statistiques.total_ht) }} FCFA
                            </p>
                        </div>
                        <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                            <span class="text-blue-600 font-semibold text-xs">HT</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Total TVA</p>
                            <p class="text-xl font-bold text-green-700">{{ formaterPrix(statistiques.total_tva) }} FCFA
                            </p>
                        </div>
                        <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                            <span class="text-green-600 font-semibold text-xs">TVA</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Total Précompte</p>
                            <p class="text-xl font-bold text-purple-600">{{ formaterPrix(statistiques.total_precompte) }}
                                FCFA</p>
                        </div>
                        <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center">
                            <span class="text-purple-600 font-semibold text-xs">P</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Barre de recherche avancée -->
        <div class="bg-gray-50 border border-gray-200 rounded-xl p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                <Search class="w-5 h-5 text-blue-500" />
                Recherche avancée
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                <!-- Informations de base -->
                <div class="relative">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Code facture</label>
                    <input v-model="filters.code_facture" placeholder="FACVTD..." @input="searchCodeFacture"
                        @focus="showCodeFactureSuggestions = true"
                        @blur="setTimeout(() => showCodeFactureSuggestions = false, 200)"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500" />

                    <!-- Suggestions Code Facture -->
                    <div v-if="showCodeFactureSuggestions && codeFactureSuggestions.length > 0"
                        class="absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-48 overflow-y-auto">
                        <div v-for="suggestion in codeFactureSuggestions" :key="suggestion"
                            @click="selectCodeFacture(suggestion)"
                            class="px-3 py-2 hover:bg-blue-50 cursor-pointer text-sm">
                            {{ suggestion }}
                        </div>
                    </div>
                </div>

                <div class="relative">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Client</label>
                    <input v-model="filters.client" placeholder="Nom du client" @input="searchClients"
                        @focus="showClientSuggestions = true"
                        @blur="setTimeout(() => showClientSuggestions = false, 200)"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500" />

                    <!-- Suggestions Clients -->
                    <div v-if="showClientSuggestions && clientSuggestions.length > 0"
                        class="absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-48 overflow-y-auto">
                        <div v-for="suggestion in clientSuggestions" :key="suggestion" @click="selectClient(suggestion)"
                            class="px-3 py-2 hover:bg-blue-50 cursor-pointer text-sm">
                            {{ suggestion }}
                        </div>
                    </div>
                </div>

                <div class="relative">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Commercial</label>
                    <input v-model="filters.commercial" placeholder="Nom du commercial" @input="searchCommerciaux"
                        @focus="showCommercialSuggestions = true"
                        @blur="setTimeout(() => showCommercialSuggestions = false, 200)"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500" />

                    <!-- Suggestions Commerciaux -->
                    <div v-if="showCommercialSuggestions && commercialSuggestions.length > 0"
                        class="absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-48 overflow-y-auto">
                        <div v-for="suggestion in commercialSuggestions" :key="suggestion"
                            @click="selectCommercial(suggestion)"
                            class="px-3 py-2 hover:bg-blue-50 cursor-pointer text-sm">
                            {{ suggestion }}
                        </div>
                    </div>
                </div>

                <div class="relative">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Vendeur</label>
                    <input v-model="filters.vendeur" placeholder="Nom du vendeur" @input="searchVendeurs"
                        @focus="showVendeurSuggestions = true"
                        @blur="setTimeout(() => showVendeurSuggestions = false, 200)"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500" />

                    <!-- Suggestions Vendeurs -->
                    <div v-if="showVendeurSuggestions && vendeurSuggestions.length > 0"
                        class="absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-48 overflow-y-auto">
                        <div v-for="suggestion in vendeurSuggestions" :key="suggestion"
                            @click="selectVendeur(suggestion)"
                            class="px-3 py-2 hover:bg-blue-50 cursor-pointer text-sm">
                            {{ suggestion }}
                        </div>
                    </div>
                </div>

                <!-- Critères financiers -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">TVA (%)</label>
                    <select v-model="filters.tva" @change="fetchFactures"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500">
                        <option value="">Tous les taux</option>
                        <option v-for="taux in allTauxTVA" :key="taux" :value="taux">
                            {{ formatTaux(taux) }}%
                        </option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Remise (%)</label>
                    <select v-model="filters.remise" @change="fetchFactures"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500">
                        <option value="">Toutes les remises</option>
                        <option v-for="taux in allTauxRemise" :key="taux" :value="taux">
                            {{ formatTaux(taux) }}%
                        </option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Total TTC min</label>
                    <input v-model="filters.total_ttc_min" type="number" placeholder="Montant minimum"
                        @input="fetchFactures"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Total TTC max</label>
                    <input v-model="filters.total_ttc_max" type="number" placeholder="Montant maximum"
                        @input="fetchFactures"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500" />
                </div>

                <!-- Mode de paiement -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Mode de paiement</label>
                    <select v-model="filters.mode_paiement" @change="fetchFactures"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500">
                        <option value="">Tous les modes</option>
                        <option v-for="mode in allModesPaiement" :key="mode" :value="mode">
                            {{ mode }}
                        </option>
                    </select>
                </div>

                <!-- Agence -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Agence</label>
                    <select v-model="filters.agence_id" @change="fetchFactures"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500">
                        <option value="">Toutes les agences</option>
                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                            {{ agence.libelle }}
                        </option>
                    </select>
                </div>

                <!-- Article -->
                <div class="relative">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Article</label>
                    <input v-model="filters.article" placeholder="Nom de l'article" @input="searchArticles"
                        @focus="showArticleSuggestions = true"
                        @blur="setTimeout(() => showArticleSuggestions = false, 200)"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500" />

                    <!-- Suggestions Articles -->
                    <div v-if="showArticleSuggestions && articleSuggestions.length > 0"
                        class="absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-48 overflow-y-auto">
                        <div v-for="suggestion in articleSuggestions" :key="suggestion"
                            @click="selectArticle(suggestion)"
                            class="px-3 py-2 hover:bg-blue-50 cursor-pointer text-sm">
                            {{ suggestion }}
                        </div>
                    </div>
                </div>

                <!-- Filtre par statut -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Statut de la facture</label>
                    <select v-model="filters.statut" @change="fetchFactures"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500">
                        <option value="">Tous les statuts</option>
                        <option value="brouillon">Brouillons</option>
                        <option value="en_attente">En Attente</option>
                        <option value="validée">Validées</option>
                        <option value="annulée">Annulées</option>
                    </select>
                </div>

                <!-- Dates -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date début</label>
                    <input v-model="filters.date_debut" type="date" @change="fetchFactures"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date fin</label>
                    <input v-model="filters.date_fin" type="date" @change="fetchFactures"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500" />
                </div>
            </div>

            <!-- Boutons d'action -->
            <div class="flex justify-between items-center mt-6 pt-4 border-t border-gray-200">
                <button @click="resetFilters"
                    class="px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white rounded-lg shadow flex items-center gap-2">
                    <RotateCcw class="w-4 h-4" />
                    Réinitialiser
                </button>

                <button @click="fetchFactures"
                    class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg shadow flex items-center gap-2">
                    <Search class="w-4 h-4" />
                    Rechercher
                </button>
                
                <button @click="ouvrirModalNoteListe"
                    class="px-6 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg shadow flex items-center gap-2">
                    <FileText class="w-4 h-4" />
                    📄 Imprimer la liste
                </button>
            </div>
        </div>


        <!-- Tableau des factures -->
        <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Date
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Code facture
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Client
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Total TTC
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Statut
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Créé par
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr v-for="facture in factures" :key="facture.id" :class="[
                            'border-b cursor-pointer transition-colors duration-200',
                            (facture.statut === 'annule' || facture.statut === 'annulé' || facture.statut === 'annulee' || facture.statut === 'annulée')
                                ? 'bg-red-50 border-red-200 hover:bg-red-100'
                                : 'border-gray-200 hover:bg-gray-50'
                        ]" @click="voirFacture(facture)">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div :class="[
                                    'text-sm',
                                    (facture.statut === 'annule' || facture.statut === 'annulé' || facture.statut === 'annulee' || facture.statut === 'annulée')
                                        ? 'text-red-600'
                                        : 'text-gray-900'
                                ]">{{ formatDate(facture.created_at) }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div :class="[
                                    'text-sm font-medium',
                                    (facture.statut === 'annule' || facture.statut === 'annulé' || facture.statut === 'annulee' || facture.statut === 'annulée')
                                        ? 'text-red-600'
                                        : 'text-blue-600'
                                ]">{{ facture.code_facture || 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div :class="[
                                    'text-sm',
                                    (facture.statut === 'annule' || facture.statut === 'annulé' || facture.statut === 'annulee' || facture.statut === 'annulée')
                                        ? 'text-red-600'
                                        : 'text-gray-900'
                                ]">{{ facture.acheteur }}</div>
                                <div :class="[
                                    'text-xs',
                                    (facture.statut === 'annule' || facture.statut === 'annulé' || facture.statut === 'annulee' || facture.statut === 'annulée')
                                        ? 'text-red-400'
                                        : 'text-gray-500'
                                ]">{{ facture.client?.nom || 'Client comptoir' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div :class="[
                                    'text-sm font-semibold',
                                    (facture.statut === 'annule' || facture.statut === 'annulé' || facture.statut === 'annulee' || facture.statut === 'annulée')
                                        ? 'text-red-600'
                                        : 'text-gray-900'
                                ]">{{ formaterPrix(facture.total_ttc || 0)
                                    }} FCFA</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex flex-col items-start gap-1">
                                    <span :class="[
                                        'inline-flex px-2 py-1 text-xs font-semibold rounded-full',
                                        getStatutClass(facture.statut)
                                    ]">
                                        {{ getStatutLabel(facture.statut) }}
                                    </span>
                                    <span 
                                        v-if="(facture.statut === 'validee' || facture.statut === 'validée' || facture.statut === 'valide' || facture.statut === 'validé') && facture.valide_par_nom && facture.valide_par_nom !== '-'"
                                        class="text-xs text-gray-600 mt-1"
                                        title="Validé par"
                                    >
                                        {{ facture.valide_par_nom }}
                                    </span>
                                    <span 
                                        v-if="(facture.statut === 'annule' || facture.statut === 'annulé' || facture.statut === 'annulee' || facture.statut === 'annulée') && facture.annule_par_nom && facture.annule_par_nom !== '-'"
                                        class="text-xs text-red-600 font-semibold mt-1"
                                        title="Annulé par"
                                    >
                                        {{ facture.annule_par_nom }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div :class="[
                                    'text-sm',
                                    (facture.statut === 'annule' || facture.statut === 'annulé' || facture.statut === 'annulee' || facture.statut === 'annulée')
                                        ? 'text-red-600'
                                        : 'text-gray-900'
                                ]">
                                    {{ facture.cree_par_nom || '-' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <DocumentActionsMenu document-type="facture" :document-id="facture.id" :label="facture.code_facture || 'facture'" @duplicated="fetchFactures">
                                    <template #default="{ itemClass, close }">
                                    <!-- Bouton Voir détail - toujours visible -->
                                    <button @click.stop="voirFacture(facture); close()"
                                        :class="itemClass"
                                        title="Voir la facture">
                                        <Eye class="w-4 h-4 text-blue-600" /><span>Voir le détail</span>
                                    </button>
                                    <button
                                        :disabled="!canEditFacture(facture)"
                                        @click.stop="ouvrirModification(facture); close()"
                                        :class="itemClass"
                                        title="Modifier la facture avant validation"
                                    >
                                        <Pencil class="w-4 h-4 text-blue-600" /><span>Modifier</span>
                                    </button>
                                    <!-- Autres actions -->
                                        <!-- Bouton Confirmer (vendeur seulement, pour les factures en brouillon) -->
                                        <button :disabled="facture.statut !== 'brouillon' || !isCurrentUserVendeur" @click.stop="confirmerFacture(facture)"
                                            :class="itemClass"
                                            title="Confirmer la facture (vendeur)">
                                            <UserCheck class="w-4 h-4 text-orange-600" /><span>Confirmer</span>
                                        </button>
                                        <!-- Bouton Valider (pour brouillon et en_attente) -->
                                        <button :disabled="!['brouillon', 'en_attente'].includes(facture.statut) || !hasPermission('facture_vente_direct.action')" @click.stop="validerFacture(facture)"
                                            :class="itemClass"
                                            title="Valider la facture">
                                            <CheckCircle class="w-4 h-4 text-green-600" /><span>Valider</span>
                                        </button>
                                        <!-- Bouton Annuler (pour toutes les factures sauf validées et annulées) -->
                                        <button :disabled="['annulée', 'annulee', 'validée', 'validee'].includes(facture.statut)" @click.stop="initAnnulation(facture)"
                                            :class="itemClass"
                                            title="Annuler la facture">
                                            <XCircle class="w-4 h-4 text-red-600" /><span>Annuler</span>
                                        </button>
                                        <!-- Bouton Imprimer PDF (toujours disponible) -->
                                        <button @click.stop="imprimerPDF(facture)"
                                            :class="itemClass"
                                            title="Imprimer en PDF">
                                            <Printer class="w-4 h-4 text-purple-600" /><span>Imprimer en PDF</span>
                                        </button>
                                    </template>
                                </DocumentActionsMenu>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Message si aucune facture -->
            <div v-if="factures.length === 0" class="text-center py-12">
                <FileText class="w-12 h-12 text-gray-400 mx-auto mb-4" />
                <p class="text-gray-500 text-lg">Aucune facture trouvée</p>
                <p class="text-gray-400 text-sm">Essayez de modifier vos critères de recherche</p>
            </div>
        </div>
    </div>

    <!-- Modal Vue facture -->
    <div v-if="selectedFacture" class="fixed inset-0 bg-black/50 flex justify-center items-center z-50 p-4">
        <div class="bg-white rounded-xl w-full max-w-6xl max-h-[90vh] overflow-auto shadow-2xl">
            <div class="sticky top-0 bg-white border-b border-gray-200 p-6 flex items-center justify-between">
                <h3 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
                    <FileText class="w-6 h-6 text-blue-500" />
                    Facture {{ selectedFacture.code_facture }}
                </h3>
                <div class="flex items-center gap-2">
                    <button
                        v-if="canEditFacture(selectedFacture)"
                        @click="ouvrirModification(selectedFacture)"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg shadow flex items-center gap-2"
                    >
                        <Pencil class="w-4 h-4" />
                        Modifier
                    </button>
                    <button v-if="selectedFacture.statut === 'brouillon' && isCurrentUserVendeur" @click="confirmerFacture(selectedFacture)"
                        class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-lg shadow flex items-center gap-2">
                        <UserCheck class="w-4 h-4" />
                        Confirmer (Vendeur)
                    </button>
                    <button v-if="(selectedFacture.statut === 'en_attente' || selectedFacture.statut === 'brouillon') && hasPermission('facture_vente_direct.action')" @click="validerFacture(selectedFacture)"
                        class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg shadow flex items-center gap-2">
                        <CheckCircle class="w-4 h-4" />
                        Valider la Facture
                    </button>
                    <button @click="imprimerPDF(selectedFacture)"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg shadow flex items-center gap-2">
                        <Printer class="w-4 h-4" />
                        Imprimer PDF
                    </button>
                    <button @click="selectedFacture = null"
                        class="p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg">
                        <X class="w-5 h-5" />
                    </button>
                </div>
            </div>

            <div class="p-6 space-y-6">
                <SalesDocumentFilledFields :document="selectedFacture" />
                <!-- En-tête de la facture -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-3">
                        <div class="flex items-center gap-2">
                            <User class="w-4 h-4 text-gray-500" />
                            <span class="font-semibold">Client :</span>
                            <span>{{ selectedFacture.client?.nom || selectedFacture.client_detail || '-' }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <UserCheck class="w-4 h-4 text-gray-500" />
                            <span class="font-semibold">Commercial :</span>
                            <span>{{ selectedFacture.commercial?.nom_complet || [selectedFacture.commercial?.prenom, selectedFacture.commercial?.nom].filter(Boolean).join(' ') || '-' }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <Building class="w-4 h-4 text-gray-500" />
                            <span class="font-semibold">Agence :</span>
                            <span>{{ selectedFacture.agence?.libelle || '-' }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <Calendar class="w-4 h-4 text-gray-500" />
                            <span class="font-semibold">Date :</span>
                            <span>{{ formatDate(selectedFacture.created_at) }}</span>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div class="flex items-center gap-2">
                            <CreditCard class="w-4 h-4 text-gray-500" />
                            <span class="font-semibold">Mode Paiement :</span>
                            <span class="capitalize">{{ selectedFacture.mode_paiement || '-' }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <DollarSign class="w-4 h-4 text-gray-500" />
                            <span class="font-semibold">Acompte :</span>
                            <span>{{ formaterPrix(selectedFacture.acompte || 0) }} FCFA</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="font-semibold">Statut :</span>
                            <span :class="[
                                'px-2 py-1 text-xs font-semibold rounded-full',
                                getStatutClass(selectedFacture.statut)
                            ]">
                                {{ getStatutLabel(selectedFacture.statut) }}
                            </span>
                        </div>
                        <div v-if="selectedFacture.statut === 'annulée'" class="flex items-start gap-2 mt-2">
                            <AlertTriangle class="w-4 h-4 text-red-500 mt-0.5" />
                            <div class="flex-1">
                                <span class="font-semibold text-red-700">Motif d'annulation :</span>
                                <p class="text-sm text-red-600 mt-1">{{ selectedFacture.motif_annulation }}</p>
                                <p class="text-xs text-gray-500 mt-1">
                                    Annulée le {{ formatDate(selectedFacture.date_annulation) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Articles -->
                <div class="border border-gray-200 rounded-lg overflow-hidden">
                    <div class="bg-gray-50 px-6 py-3 border-b border-gray-200">
                        <h4 class="font-semibold text-gray-800 flex items-center gap-2">
                            <Boxes class="w-4 h-4" />
                            Articles facturés
                        </h4>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-100 border-b border-gray-200">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Article
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Quantité
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Unité
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Prix HT
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">TVA %
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total HT
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <tr v-for="ligne in selectedFacture.lignes" :key="ligne.id" class="hover:bg-gray-50">
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ ligne.article?.nom || ligne.nom }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        <div>
                                            <span class="font-medium">{{ ligne.quantite }}</span>
                                            <span class="text-xs text-gray-600 ml-1">
                                                {{ (ligne.prix_pour || 'pack') === 'pack' ? 'pack' : 'pièce' }}{{ ligne.quantite > 1 ? 's' : '' }}
                                            </span>
                                        </div>
                                        <span v-if="(ligne.prix_pour || 'pack') === 'pack' && ligne.multiplicateur && ligne.multiplicateur > 1" class="block text-xs text-gray-500 mt-1">
                                            ({{ (ligne.quantite * ligne.multiplicateur).toFixed(0) }} pièces)
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ ligne.unite }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ formaterPrix(ligne.prix_vente_ht) }}
                                        FCFA</td>
                                    <td class="px-6 py-4 text-sm text-gray-900">{{ ligne.tva }}%</td>
                                    <td class="px-6 py-4 text-sm font-semibold text-gray-900">{{
                                        formaterPrix(ligne.quantite * ligne.prix_vente_ht) }} FCFA</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Totaux -->
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-6">
                    <div class="flex justify-end">
                        <div class="space-y-2 text-right">
                            <div class="flex items-center gap-4">
                                <span class="text-gray-600">Total HT :</span>
                                <span class="font-semibold">{{ formaterPrix(selectedFacture.total_ht || 0) }}
                                    FCFA</span>
                            </div>
                            <div class="flex items-center gap-4">
                                <span class="text-gray-600">Total TVA :</span>
                                <span class="font-semibold">{{ formaterPrix(selectedFacture.montant_tva || selectedFacture.total_tva || 0) }}
                                    FCFA</span>
                            </div>
                            <div class="flex items-center gap-4">
                                <span class="text-gray-600">Total Précompte :</span>
                                <span class="font-semibold text-purple-600">{{ formaterPrix(selectedFacture.montant_precompte || 0) }}
                                    FCFA</span>
                            </div>
                            <div class="flex items-center gap-4 text-lg">
                                <span class="text-gray-800 font-semibold">Total TTC :</span>
                                <span class="font-bold text-green-700">{{ formaterPrix(selectedFacture.total_ttc || 0)
                                    }} FCFA</span>
                            </div>
                            <div v-if="selectedFacture.acompte > 0" class="flex items-center gap-4">
                                <span class="text-gray-600">Acompte :</span>
                                <span class="font-semibold text-blue-600">{{ formaterPrix(selectedFacture.acompte) }}
                                    FCFA</span>
                            </div>
                            <div v-if="selectedFacture.acompte > 0"
                                class="flex items-center gap-4 text-lg border-t pt-2">
                                <span class="text-gray-800 font-semibold">Solde à payer :</span>
                                <span class="font-bold text-red-700">{{ formaterPrix((selectedFacture.total_ttc || 0) -
                                    (selectedFacture.acompte || 0)) }} FCFA</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div v-if="factureAModifier" class="fixed inset-0 z-[60] overflow-y-auto bg-slate-100">
        <div class="sticky top-0 z-[70] flex items-center justify-between border-b border-slate-200 bg-white/95 px-4 py-3 shadow-sm backdrop-blur sm:px-6">
            <div>
                <p class="font-semibold text-slate-900">Modification complète</p>
                <p class="text-xs text-slate-500">{{ factureAModifier.code_facture }}</p>
            </div>
            <button type="button" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" @click="fermerModification">
                <X class="h-4 w-4" /> Fermer
            </button>
        </div>
        <FactureVenteDirect :initial-document="factureAModifier" edit-mode @saved="traiterFactureModifiee" @cancel="fermerModification" />
    </div>

    <!-- Modal Annulation -->
    <div v-if="factureAAnnuler" class="fixed inset-0 bg-black/50 flex justify-center items-center z-50 p-4">
        <div class="bg-white rounded-xl w-full max-w-md shadow-2xl">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                    <XCircle class="w-6 h-6 text-red-500" />
                    Annuler la facture
                </h3>
                <p class="text-gray-600 mt-2">
                    Êtes-vous sûr de vouloir annuler la facture <strong>{{ factureAAnnuler.code_facture }}</strong> ?
                </p>
            </div>

            <div class="p-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Motif d'annulation * <span class="text-xs text-gray-500">(minimum 5 caractères)</span>
                </label>
                <textarea v-model="motifAnnulation" rows="4"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-red-200 focus:border-red-500"
                    placeholder="Veuillez indiquer le motif de l'annulation (minimum 5 caractères)..."></textarea>
                <div v-if="motifAnnulation.trim()" class="mt-1 text-xs" :class="motifAnnulation.trim().length >= 5 ? 'text-green-600' : 'text-red-600'">
                    {{ motifAnnulation.trim().length }} / 5 caractères minimum
                </div>
            </div>

            <div class="flex justify-end gap-3 p-6 border-t border-gray-200">
                <button @click="factureAAnnuler = null"
                    class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg">
                    Annuler
                </button>
                <button @click="annulerFacture" :disabled="!motifAnnulation.trim() || motifAnnulation.trim().length < 5" :class="[
                    'px-4 py-2 rounded-lg flex items-center gap-2',
                    motifAnnulation.trim() && motifAnnulation.trim().length >= 5
                        ? 'bg-red-600 hover:bg-red-700 text-white'
                        : 'bg-gray-300 text-gray-500 cursor-not-allowed'
                ]">
                    <XCircle class="w-4 h-4" />
                    Confirmer l'annulation
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de note pour impression de la liste -->
    <div v-if="showNoteListeModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
        <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
            <!-- En-tête du modal -->
            <div class="border-b border-gray-200 bg-gradient-to-r from-purple-500 to-pink-500 p-6 text-white rounded-t-2xl">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-xl font-bold flex items-center gap-2">
                            📋 Note pour la liste des factures
                        </h3>
                        <p class="mt-1 text-sm text-purple-100">
                            Ajoutez une note qui sera affichée sur le document imprimé ({{ factures.length }} facture(s))
                        </p>
                    </div>
                    <button 
                        @click="fermerModalNoteListe" 
                        class="text-white hover:text-purple-200 transition-colors"
                    >
                        <span class="text-3xl">&times;</span>
                    </button>
                </div>
            </div>

            <!-- Corps du modal -->
            <div class="p-6">
                <!-- Zone de texte -->
                <div class="mb-4">
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Note / Titre du document (optionnel)
                    </label>
                    <textarea
                        v-model="noteListeImpression"
                        rows="4"
                        class="w-full rounded-lg border border-gray-300 px-4 py-3 shadow-sm focus:border-purple-500 focus:ring focus:ring-purple-200"
                        placeholder="Ex: Liste des factures du mois d'octobre 2025&#10;Rapport hebdomadaire des ventes..."
                    ></textarea>
                </div>

                <!-- Résumé du filtre appliqué -->
                <div class="rounded-lg bg-gray-50 border border-gray-200 p-4 mb-4">
                    <h4 class="text-sm font-semibold text-gray-700 mb-2">📊 Filtres appliqués :</h4>
                    <div class="text-xs text-gray-600 space-y-1">
                        <div v-if="filters.code_facture">
                            <strong>Code facture :</strong> {{ filters.code_facture }}
                        </div>
                        <div v-if="filters.client">
                            <strong>Client :</strong> {{ filters.client }}
                        </div>
                        <div v-if="filters.mode_paiement">
                            <strong>Mode de paiement :</strong> {{ filters.mode_paiement }}
                        </div>
                        <div v-if="filters.statut">
                            <strong>Statut :</strong> {{ filters.statut }}
                        </div>
                        <div v-if="filters.date_debut || filters.date_fin">
                            <strong>Période :</strong> 
                            {{ filters.date_debut || '...' }} → {{ filters.date_fin || '...' }}
                        </div>
                        <div v-if="!filters.code_facture && !filters.client && !filters.mode_paiement && !filters.statut && !filters.date_debut && !filters.date_fin">
                            <em>Aucun filtre appliqué - Toutes les factures</em>
                        </div>
                    </div>
                </div>

                <!-- Statistiques à imprimer -->
                <div class="rounded-lg bg-purple-50 border border-purple-200 p-4">
                    <h4 class="text-sm font-semibold text-purple-700 mb-2">📈 Statistiques :</h4>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div><strong>Total factures :</strong> {{ factures.length }}</div>
                        <div><strong>Validées :</strong> {{ statistiques.validees }}</div>
                        <div><strong>Brouillons :</strong> {{ statistiques.brouillons }}</div>
                        <div><strong>CA Total :</strong> {{ formaterPrix(statistiques.montant_total) }} FCFA</div>
                    </div>
                </div>

                <!-- Message d'information -->
                <div class="mt-4 rounded-lg bg-blue-50 p-3 text-xs text-blue-800">
                    <strong>💡 Information :</strong> Cette note sera affichée en haut du document PDF mais ne sera pas enregistrée en base de données.
                </div>
            </div>

            <!-- Pied du modal -->
            <div class="border-t border-gray-200 bg-gray-50 p-4 rounded-b-2xl flex gap-3">
                <button
                    @click="fermerModalNoteListe"
                    class="px-4 py-2 bg-gray-200 text-gray-800 hover:bg-gray-300 rounded-lg transition-colors"
                >
                    Annuler
                </button>
                <button
                    @click="imprimerListeSansNote"
                    class="px-4 py-2 bg-yellow-500 text-white hover:bg-yellow-600 rounded-lg transition-colors"
                >
                    Imprimer sans note
                </button>
                <button
                    @click="imprimerListeAvecNote"
                    class="flex-1 px-4 py-2 bg-purple-600 text-white hover:bg-purple-700 rounded-lg transition-colors"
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

    <!-- Ancien modal conservé temporairement hors rendu -->
    <div v-if="false" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
        <div class="w-full max-w-3xl rounded-2xl bg-white shadow-2xl">
            <!-- En-tête du modal -->
            <div class="border-b border-gray-200 bg-gradient-to-r from-blue-500 to-indigo-500 p-6 text-white rounded-t-2xl">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-xl font-bold flex items-center gap-2">
                            📝 Notes d'impression
                        </h3>
                        <p class="mt-1 text-sm text-blue-100">
                            Ajoutez des notes qui seront affichées sur la facture imprimée
                        </p>
                    </div>
                    <button 
                        @click="fermerModalCommentaire" 
                        class="text-white hover:text-blue-200 transition-colors"
                    >
                        <span class="text-3xl">&times;</span>
                    </button>
                </div>
            </div>

            <!-- Corps du modal -->
            <div class="p-6">
                <!-- Format d'export PDF -->
                <div v-if="billingFormats.length > 0" class="mb-4">
                    <label class="mb-2 block text-sm font-medium text-gray-700">Format d'export</label>
                    <select
                        v-model="selectedFormatId"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"
                    >
                        <option v-for="f in billingFormats" :key="f.id" :value="f.id">
                            {{ f.name }} ({{ f.code }}){{ f.is_default ? ' — défaut' : '' }}
                        </option>
                    </select>
                </div>
                <!-- Barre d'outils de formatage -->
                <div class="mb-4 flex gap-2 flex-wrap border-b pb-3">
                    <button
                        @click="appliquerFormatage('gras')"
                        class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 rounded border border-gray-300 font-bold text-sm"
                        title="Gras"
                    >
                        <strong>G</strong>
                    </button>
                    <button
                        @click="appliquerFormatage('italique')"
                        class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 rounded border border-gray-300 italic text-sm"
                        title="Italique"
                    >
                        <em>I</em>
                    </button>
                    <button
                        @click="appliquerFormatage('souligne')"
                        class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 rounded border border-gray-300 underline text-sm"
                        title="Souligné"
                    >
                        <u>S</u>
                    </button>
                    <button
                        @click="insererSautDeLigne"
                        class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 rounded border border-gray-300 text-sm"
                        title="Saut de ligne"
                    >
                        ↵ Retour
                    </button>
                </div>

                <!-- Zone de texte -->
                <div class="mb-4">
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Commentaire / Notes
                    </label>
                    <textarea
                        id="commentaire-textarea"
                        v-model="commentaireImpression"
                        rows="8"
                        class="w-full rounded-lg border border-gray-300 px-4 py-3 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 font-mono text-sm"
                        placeholder="Saisissez votre commentaire ici...&#10;&#10;Astuce : Sélectionnez du texte puis cliquez sur les boutons de formatage ci-dessus."
                    ></textarea>
                </div>

                <!-- Prévisualisation -->
                <div v-if="commentaireImpression" class="mb-4">
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        👁️ Prévisualisation
                    </label>
                    <div 
                        class="rounded-lg border border-gray-200 bg-gray-50 p-4 min-h-[100px]"
                        v-html="commentaireImpression"
                    ></div>
                </div>

                <!-- Message d'information -->
                <div class="rounded-lg bg-blue-50 p-3 text-xs text-blue-800">
                    <strong>💡 Comment utiliser :</strong>
                    <ul class="mt-2 ml-4 list-disc space-y-1">
                        <li>Sélectionnez du texte puis cliquez sur <strong>G</strong> pour le mettre en gras</li>
                        <li>Utilisez <em>I</em> pour l'italique et <u>S</u> pour souligner</li>
                        <li>Cliquez sur "↵ Retour" pour insérer un saut de ligne</li>
                        <li>Le commentaire sera affiché au-dessus des informations client dans le PDF</li>
                    </ul>
                </div>
            </div>

            <!-- Pied du modal -->
            <div class="border-t border-gray-200 bg-gray-50 p-4 rounded-b-2xl flex gap-3">
                <button
                    @click="fermerModalCommentaire"
                    class="px-4 py-2 bg-gray-200 text-gray-800 hover:bg-gray-300 rounded-lg transition-colors"
                >
                    Annuler
                </button>
                <button
                    @click="imprimerSansCommentaire"
                    class="px-4 py-2 bg-yellow-500 text-white hover:bg-yellow-600 rounded-lg transition-colors"
                >
                    Imprimer sans notes
                </button>
                <button
                    @click="confirmerEtImprimer"
                    class="flex-1 px-4 py-2 bg-blue-600 text-white hover:bg-blue-700 rounded-lg transition-colors"
                >
                    💾 Sauvegarder et Imprimer
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de sélection de caisse -->
    <div v-if="showCaisseModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
        <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl">
            <!-- En-tête du modal -->
            <div class="border-b border-gray-200 bg-gradient-to-r from-green-500 to-teal-500 p-6 text-white rounded-t-2xl">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-xl font-bold flex items-center gap-2">
                            💰 Sélectionner une Caisse
                        </h3>
                        <p class="mt-1 text-sm text-green-100">
                            ℹ️ Choisissez la caisse pour enregistrer cette vente
                        </p>
                    </div>
                    <button 
                        @click="fermerModalCaisse" 
                        class="text-white hover:text-green-200 transition-colors"
                    >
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
                                <div class="font-semibold text-gray-800 flex items-center gap-2">
                                    <span :class="caisse.statut === 'active' ? 'h-2 w-2 rounded-full bg-green-500' : 'h-2 w-2 rounded-full bg-red-500'"></span>
                                    {{ caisse.nom || caisse.nom_caisse }}
                                </div>
                                <div class="mt-1 flex items-center gap-3 text-xs text-gray-500">
                                    <span v-if="caisse.agence" class="flex items-center gap-1">
                                        🏢 {{ caisse.agence }}
                                    </span>
                                    <span v-if="caisse.caissier" class="flex items-center gap-1">
                                        👤 {{ caisse.caissier }}
                                    </span>
                                    <span class="font-semibold text-green-600">
                                        💰 {{ caisse.solde }}
                                    </span>
                                </div>
                            </div>
                            <div class="ml-3">
                                <span class="text-green-500">
                                    →
                                </span>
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
                    <strong>💡 Astuce :</strong> Seules les caisses actives sont affichées. Un mouvement de caisse sera automatiquement créé lors de la validation.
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
            <div class="border-t border-gray-200 bg-gray-50 p-4 rounded-b-2xl flex gap-3">
                <button
                    @click="fermerModalCaisse"
                    class="flex-1 rounded-lg bg-gray-200 px-4 py-2 text-gray-800 hover:bg-gray-300 transition-colors"
                >
                    Annuler
                </button>
                <button
                    v-if="caisseSelectionnee"
                    @click="procederValidation"
                    class="flex-1 rounded-lg bg-green-600 px-4 py-2 text-white hover:bg-green-700 transition-colors"
                >
                    ✅ Valider la Facture
                </button>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import SalesDocumentFilledFields from '@/components/ui/SalesDocumentFilledFields.vue'
import { ref, onMounted, computed, watch } from 'vue'
import axiosInstance from '@/lib/axios'
import { usePage } from '@inertiajs/vue3'
import { usePermissions } from '../../composables/usePermissions'
import { useModeDetection } from '@/composables/useModeDetection'
import { getDownloadUrl } from '@/utils/url';
import DocumentActionsMenu from '@/components/ui/DocumentActionsMenu.vue';
import PrintCommentEditor from '@/components/ui/PrintCommentEditor.vue';
import FactureVenteDirect from './FactureVenteDirect.vue';
import {
    FileText, Search, Eye, X, XCircle, CheckCircle, Clock, DollarSign, User, UserCheck,
    Calendar, CreditCard, Boxes, Printer, RotateCcw, AlertTriangle, Building, Pencil
} from 'lucide-vue-next'

// Props
const props = defineProps<{
    title?: string
}>()

// Déclarer les événements émis
const emit = defineEmits(['fermer', 'updated'])

// Détection du mode avec vérification directe en fallback
const titleRef = computed(() => props.title || '')
const { isActionMode: isActionModeDetected, isConsultationMode: isConsultationModeDetected } = useModeDetection(titleRef)

// Computed supplémentaires pour une détection plus robuste
const isActionMode = computed(() => {
    const title = titleRef.value
    return isActionModeDetected.value || (typeof title === 'string' && title.includes('Action'))
})

const isConsultationMode = computed(() => {
    const title = titleRef.value
    return isConsultationModeDetected.value || (typeof title === 'string' && title.includes('Afficher'))
})

// Permissions
const { hasPermission } = usePermissions()

// Récupérer les informations de l'utilisateur connecté
const page = usePage()
const currentUser = computed(() => page.props.auth?.user)

// Vérifier si l'utilisateur connecté est un vendeur
const isCurrentUserVendeur = computed(() => {
    return currentUser.value?.authenticatable_type === 'App\\Models\\Vendeur'
})

const factures = ref([])
const selectedFacture = ref(null)
const factureAModifier = ref(null)

const canEditFacture = (facture) => ['brouillon', 'en_attente'].includes(facture?.statut)

function ouvrirModification(facture) {
    factureAModifier.value = facture
}

function fermerModification() {
    factureAModifier.value = null
}

function traiterFactureModifiee(factureMiseAJour) {
    if (factureMiseAJour) {
        const index = factures.value.findIndex((facture) => facture.id === factureMiseAJour.id)
        if (index !== -1) factures.value[index] = factureMiseAJour
        if (selectedFacture.value?.id === factureMiseAJour.id) selectedFacture.value = factureMiseAJour
    }
    fermerModification()
}
const factureAAnnuler = ref(null)
const motifAnnulation = ref('')
const loading = ref(false)

const filters = ref({
    code_facture: '',
    client: '',
    commercial: '',
    vendeur: '',
    agence_id: '',
    article: '',
    tva: '',
    remise: '',
    mode_paiement: '',
    total_ttc_min: '',
    total_ttc_max: '',
    date_debut: '',
    date_fin: '',
    statut: '' // Nouveau filtre par statut
})

// Variables pour l'autocomplétion
const showCodeFactureSuggestions = ref(false)
const showClientSuggestions = ref(false)
const showCommercialSuggestions = ref(false)
const showVendeurSuggestions = ref(false)
const showArticleSuggestions = ref(false)

const codeFactureSuggestions = ref([])
const clientSuggestions = ref([])
const commercialSuggestions = ref([])
const vendeurSuggestions = ref([])
const articleSuggestions = ref([])

// Données pour l'autocomplétion
const allCodeFactures = ref([])
const allClients = ref([])
const allCommerciaux = ref([])
const allVendeurs = ref([])
const allAgences = ref([])
const agences = ref([])
const allTauxTVA = ref([])
const allTauxRemise = ref([])
const allModesPaiement = ref([])
const allArticles = ref([])

// Variables pour la sélection de caisse lors de la validation
const showCaisseModal = ref(false)
const rechercheCaisse = ref('')
const caisseSuggestions = ref([])
const showCaisseSuggestions = ref(false)
const caisseSelectionnee = ref(null)
const caisses = ref([])
const factureAValider = ref(null) // Stocker la facture en attente de validation

// Variables pour le modal de commentaire d'impression
const showCommentaireModal = ref(false)
const commentaireImpression = ref('')
const factureAPimprimer = ref(null)
const billingFormats = ref([])
const selectedFormatId = ref(null)

// Variables pour l'impression de la liste filtrée
const showNoteListeModal = ref(false)
const noteListeImpression = ref('')

function parseMontant(valeur: unknown): number {
    if (valeur === null || valeur === undefined || valeur === '') {
        return 0
    }

    if (typeof valeur === 'number') {
        return Number.isFinite(valeur) ? valeur : 0
    }

    const montant = String(valeur)
        .trim()
        .replace(/\s/g, '')
        .replace(/[^\d,.-]/g, '')

    if (!montant) {
        return 0
    }

    const hasComma = montant.includes(',')
    const hasDot = montant.includes('.')

    let normalized = montant
    if (hasComma && hasDot) {
        normalized = montant.replace(/\./g, '').replace(',', '.')
    } else if (hasComma) {
        normalized = montant.replace(',', '.')
    } else if (/^-?\d{1,3}(\.\d{3})+$/.test(montant)) {
        normalized = montant.replace(/\./g, '')
    } else if ((montant.match(/\./g) || []).length > 1) {
        normalized = montant.replace(/\./g, '')
    }

    const parsed = Number(normalized)
    return Number.isFinite(parsed) ? parsed : 0
}

// Watch pour debug (après toutes les déclarations de variables)
watch([titleRef, isActionMode, isConsultationMode], ([newTitle, actionMode, consultationMode]: [string, boolean, boolean]) => {
    console.log('🔍 ConsultFacture Debug:', {
        titre: newTitle,
        isActionMode: actionMode,
        isConsultationMode: consultationMode,
        facturesCount: factures.value?.length || 0
    })
}, { immediate: true })

// Statistiques calculées
const statistiques = computed(() => {
    const total = factures.value.length
    // Support des deux formats (avec et sans accent) pour transition
    const validees = factures.value.filter(f => f.statut === 'validée' || f.statut === 'validee').length
    const annulees = factures.value.filter(f => f.statut === 'annulée' || f.statut === 'annulee').length
    const brouillons = factures.value.filter(f => f.statut === 'brouillon').length
    const en_attente = factures.value.filter(f => f.statut === 'en_attente').length

    // Calculer les totaux financiers (seulement pour les factures validées)
    const facturesValidees = factures.value.filter(f => f.statut === 'validée' || f.statut === 'validee')

    // Debug pour voir les factures validées
    console.log('Factures validées pour statistiques:', facturesValidees.map(f => ({
        code: f.code_facture,
        statut: f.statut,
        total_ttc: f.total_ttc,
        total_ht: f.total_ht,
        montant_tva: f.montant_tva,
        montant_precompte: f.montant_precompte
    })))

    // Calculer les totaux à partir des données de facture (convertir en nombres pour éviter la concaténation)
    const total_ht = facturesValidees.reduce((sum, f) => sum + parseMontant(f.montant_ht ?? f.total_ht), 0)
    const total_tva = facturesValidees.reduce((sum, f) => sum + parseMontant(f.montant_tva), 0)
    const total_precompte = facturesValidees.reduce((sum, f) => sum + parseMontant(f.montant_precompte), 0)
    const total_remise = facturesValidees.reduce((sum, f) => sum + parseMontant(f.remise), 0)
    const total_escompte = facturesValidees.reduce((sum, f) => sum + parseMontant(f.escompte), 0)
    const montant_total = facturesValidees.reduce((sum, f) => sum + parseMontant(f.total_ttc ?? f.montant_ttc), 0)

    console.log('Calculs statistiques:', {
        total_ht,
        total_tva,
        total_precompte,
        montant_total
    })

    return {
        total,
        validees,
        annulees,
        brouillons,
        en_attente,
        total_ht,
        total_tva,
        total_precompte,
        total_remise,
        total_escompte,
        montant_total
    }
})

// Fonction pour formater les prix
function formaterPrix(prix) {
    const montant = parseMontant(prix)
    if (!Number.isFinite(montant)) {
        return '0'
    }
    return Math.round(montant).toLocaleString('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).replace(/\s/g, '.')
}


// Fonction pour formater les taux (TVA, remise)
function formatTaux(taux) {
    if (taux === null || taux === undefined || isNaN(taux)) {
        return '0'
    }

    const valeur = parseFloat(taux)

    // Debug pour voir la valeur exacte
    console.log('formatTaux - valeur reçue:', taux, 'valeur parsée:', valeur, 'type:', typeof valeur)

    // Si c'est un nombre entier, l'afficher sans décimales
    if (Number.isInteger(valeur)) {
        return valeur.toString()
    }

    // Pour les nombres décimaux, afficher avec le bon nombre de décimales
    // Convertir en string pour préserver les décimales exactes
    const valeurStr = valeur.toString()

    // Si c'est un nombre entier dans la string (ex: "19.0"), afficher sans décimales
    if (valeurStr.endsWith('.0')) {
        return Math.floor(valeur).toString()
    }

    // Sinon, afficher avec les décimales présentes
    return valeurStr
}

function formatDate(date) {
    if (!date) return '-'
    return new Date(date).toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    })
}

async function fetchFactures() {
    loading.value = true
    try {
        // Ajouter un timestamp pour éviter le cache
        const timestamp = new Date().getTime()
        const response = await axiosInstance.get('/factures', {
            params: {
                ...filters.value,
                _t: timestamp
            }
        })
        factures.value = response.data
        console.log('Factures chargées:', response.data)
        // Debug: vérifier les statuts des factures
        factures.value.forEach(f => {
            console.log(`Facture ${f.code_facture} - statut: "${f.statut}" (type: ${typeof f.statut})`)
        })
    } catch (error) {
        console.error('Erreur lors du chargement des factures:', error)
        // En cas d'erreur, on peut afficher des données de test
        factures.value = []
    } finally {
        loading.value = false
    }
}

function resetFilters() {
    filters.value = {
        code_facture: '',
        client: '',
        commercial: '',
        vendeur: '',
        agence_id: '',
        article: '',
        tva: '',
        remise: '',
        mode_paiement: '',
        total_ttc_min: '',
        total_ttc_max: '',
        date_debut: '',
        date_fin: '',
    }
    fetchFactures()
}

function voirFacture(facture) {
    selectedFacture.value = facture
}

function initAnnulation(facture) {
    // Vérifier que la facture n'est pas déjà validée
    if (facture.statut === 'validée' || facture.statut === 'validee') {
        alert('⚠️ Une facture validée ne peut pas être annulée. Le stock a déjà été déduit et les opérations comptables ont été créées.')
        return
    }
    
    factureAAnnuler.value = facture
    motifAnnulation.value = ''
}

async function annulerFacture() {
    const motif = motifAnnulation.value.trim();
    
    if (!motif) {
        alert('⚠️ Veuillez indiquer un motif d\'annulation')
        return
    }
    
    if (motif.length < 5) {
        alert('⚠️ Le motif d\'annulation doit contenir au moins 5 caractères')
        return
    }

    try {
        const response = await axiosInstance.post(`/factures/${factureAAnnuler.value.id}/annuler`, {
            motif: motif
        })

        console.log('Réponse serveur après annulation:', response.data)

        // Mettre à jour la facture dans la liste avec les données complètes retournées par le serveur
        const index = factures.value.findIndex(f => f.id === factureAAnnuler.value.id)
        if (index !== -1 && response.data?.facture) {
            // Utiliser Object.assign pour garantir la réactivité de Vue
            Object.assign(factures.value[index], response.data.facture)
            console.log('Facture mise à jour après annulation:', {
                id: factures.value[index].id,
                code_facture: factures.value[index].code_facture,
                statut: factures.value[index].statut,
                annule_par: factures.value[index].annule_par,
                annule_par_nom: factures.value[index].annule_par_nom,
                date_annulation: factures.value[index].date_annulation,
                motif_annulation: factures.value[index].motif_annulation
            })
        } else if (index !== -1) {
            // Fallback : si la facture n'est pas dans la réponse, recharger la liste complète
            console.log('Facture non trouvée dans la réponse, rechargement de la liste...')
            await fetchFactures()
        } else {
            // Si la facture n'est pas trouvée dans la liste, recharger
            console.log('Facture non trouvée dans la liste, rechargement...')
            await fetchFactures()
        }

        factureAAnnuler.value = null
        motifAnnulation.value = ''

        // Afficher un message de succès
        alert('✅ Facture annulée avec succès !')
    } catch (error) {
        console.error('Erreur lors de l\'annulation:', error)
        
        // Afficher le message d'erreur du serveur si disponible
        const errorMsg = error.response?.data?.errors?.motif?.[0] || 
                        error.response?.data?.message || 
                        error.response?.data?.error || 
                        'Erreur lors de l\'annulation de la facture'
        
        alert('❌ Erreur !\n\n' + errorMsg)
    }
}

async function imprimerPDF(facture) {
    factureAPimprimer.value = facture
    commentaireImpression.value = facture.commentaire_impression || ''
    try {
        const res = await axiosInstance.get('/api/billing-formats')
        billingFormats.value = res.data.formats || []
        const defaultF = billingFormats.value.find(f => f.is_default)
        selectedFormatId.value = defaultF ? defaultF.id : (billingFormats.value[0]?.id ?? null)
    } catch (_) {
        billingFormats.value = []
        selectedFormatId.value = null
    }
    showCommentaireModal.value = true
}

// Fonction pour appliquer le formatage au texte sélectionné
function appliquerFormatage(type) {
    const textarea = document.getElementById('commentaire-textarea')
    if (!textarea) return
    
    const start = textarea.selectionStart
    const end = textarea.selectionEnd
    const texteSelectionne = commentaireImpression.value.substring(start, end)
    
    if (!texteSelectionne) {
        alert('Veuillez sélectionner du texte à formater')
        return
    }
    
    let texteFormate = ''
    switch(type) {
        case 'gras':
            texteFormate = `<strong>${texteSelectionne}</strong>`
            break
        case 'italique':
            texteFormate = `<em>${texteSelectionne}</em>`
            break
        case 'souligne':
            texteFormate = `<u>${texteSelectionne}</u>`
            break
    }
    
    commentaireImpression.value = 
        commentaireImpression.value.substring(0, start) + 
        texteFormate + 
        commentaireImpression.value.substring(end)
}

// Fonction pour insérer un saut de ligne
function insererSautDeLigne() {
    const textarea = document.getElementById('commentaire-textarea')
    if (!textarea) return
    
    const position = textarea.selectionStart
    commentaireImpression.value = 
        commentaireImpression.value.substring(0, position) + 
        '<br>' + 
        commentaireImpression.value.substring(position)
}

// Fonction pour confirmer et imprimer avec le commentaire
async function confirmerEtImprimer() {
    if (!factureAPimprimer.value) return
    
    try {
        // Sauvegarder le commentaire dans la base de données
        await axiosInstance.put(`/factures/${factureAPimprimer.value.id}/commentaire-impression`, {
            commentaire_impression: commentaireImpression.value
        })
        
        // Fermer le modal
        showCommentaireModal.value = false
        
        // Attendre un court délai pour s'assurer que la sauvegarde est complète
        await new Promise(resolve => setTimeout(resolve, 300))
        
        const base = getDownloadUrl(`/factures/${factureAPimprimer.value.id}/pdf`)
        const url = selectedFormatId.value ? `${base}${base.includes('?') ? '&' : '?'}format_id=${selectedFormatId.value}` : base
        window.open(url, '_blank')
        fetchFactures()
    } catch (error) {
        console.error('Erreur lors de la sauvegarde du commentaire:', error)
        alert('Erreur lors de la sauvegarde du commentaire')
    }
}

// Fonction pour imprimer sans commentaire
function imprimerSansCommentaire() {
    if (!factureAPimprimer.value) return
    showCommentaireModal.value = false
    const base = getDownloadUrl(`/factures/${factureAPimprimer.value.id}/pdf`)
    const url = selectedFormatId.value ? `${base}${base.includes('?') ? '&' : '?'}format_id=${selectedFormatId.value}` : base
    window.open(url, '_blank')
}

// Fonction pour fermer le modal de commentaire
function fermerModalCommentaire() {
    showCommentaireModal.value = false
    commentaireImpression.value = ''
    factureAPimprimer.value = null
}

// Fonctions pour l'impression de la liste
function ouvrirModalNoteListe() {
    noteListeImpression.value = ''
    showNoteListeModal.value = true
}

function fermerModalNoteListe() {
    showNoteListeModal.value = false
    noteListeImpression.value = ''
}

function imprimerListeSansNote() {
    showNoteListeModal.value = false
    genererPDFListe()
}

function imprimerListeAvecNote() {
    showNoteListeModal.value = false
    genererPDFListe(noteListeImpression.value)
}

function genererPDFListe(note = null) {
    // Construire l'URL avec les filtres et la note
    const params = new URLSearchParams()
    
    // Ajouter tous les filtres actifs
    Object.keys(filters.value).forEach(key => {
        if (filters.value[key]) {
            params.append(key, filters.value[key])
        }
    })
    
    // Ajouter la note si présente
    if (note) {
        params.append('note', note)
    }
    
    // Ouvrir le PDF dans un nouvel onglet
    const url = `/factures/liste/pdf?${params.toString()}`
    window.open(url, '_blank')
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
            axiosInstance.get('/articles')
        ])

        // Extraire les codes de factures
        allCodeFactures.value = facturesRes.data.map(f => f.code_facture).filter(Boolean)

        // Extraire les noms de clients
        allClients.value = clientsRes.data.map(c => c.nom).filter(Boolean)

        // Extraire les noms de commerciaux
        allCommerciaux.value = commerciauxRes.data.map(c => c.nom).filter(Boolean)

        // Extraire les noms de vendeurs (uniquement depuis la table vendeurs)
        allVendeurs.value = vendeursRes.data.map(v => v.nom_complet || `${v.prenom} ${v.nom}`).filter(Boolean)

        // Extraire les noms d'agences
        if (Array.isArray(agencesRes.data)) {
            allAgences.value = agencesRes.data.map(a => a.libelle).filter(Boolean)
            // Stocker les objets agences complets
            agences.value = agencesRes.data
        } else {
            console.warn('Les données d\'agences ne sont pas un tableau:', agencesRes.data)
            allAgences.value = []
            agences.value = []
        }

        // Extraire les taux de TVA depuis les factures et lignes
        const tauxTVA = new Set()
        facturesRes.data.forEach(facture => {
            // TVA globale de la facture
            if (facture.tva !== null && facture.tva !== undefined) {
                tauxTVA.add(parseFloat(facture.tva))
            }
            // TVA des lignes
            facture.lignes?.forEach(ligne => {
                if (ligne.tva !== null && ligne.tva !== undefined) {
                    tauxTVA.add(parseFloat(ligne.tva))
                }
            })
        })
        allTauxTVA.value = Array.from(tauxTVA).sort((a, b) => a - b)

        // Extraire les taux de remise depuis les factures existantes
        const tauxRemise = new Set()
        facturesRes.data.forEach(facture => {
            if (facture.remise !== null && facture.remise !== undefined) {
                tauxRemise.add(parseFloat(facture.remise))
            }
        })
        allTauxRemise.value = Array.from(tauxRemise).sort((a, b) => a - b)

        // Extraire les modes de paiement depuis la table mode_paiements
        allModesPaiement.value = modesPaiementRes.data.map(mode => mode.libelle).filter(Boolean)

        // Extraire les noms d'articles
        allArticles.value = articlesRes.data.map(article => article.nom).filter(Boolean)
    } catch (error) {
        console.error('Erreur lors du chargement des données d\'autocomplétion:', error)
        // Initialiser les tableaux vides pour éviter les erreurs
        allCodeFactures.value = []
        allClients.value = []
        allCommerciaux.value = []
        allVendeurs.value = []
        allAgences.value = []
        agences.value = []
        allTauxTVA.value = []
        allTauxRemise.value = []
        allModesPaiement.value = []
        allArticles.value = []
    }
}

// Fonctions de recherche pour l'autocomplétion
function searchCodeFacture() {
    const query = filters.value.code_facture.toLowerCase()
    if (query.length === 0) {
        codeFactureSuggestions.value = []
        return
    }
    codeFactureSuggestions.value = allCodeFactures.value
        .filter(code => code.toLowerCase().includes(query))
        .slice(0, 10)
}

function searchClients() {
    const query = filters.value.client.toLowerCase()
    if (query.length === 0) {
        clientSuggestions.value = []
        return
    }
    clientSuggestions.value = allClients.value
        .filter(client => client.toLowerCase().includes(query))
        .slice(0, 10)
}

function searchCommerciaux() {
    const query = filters.value.commercial.toLowerCase()
    if (query.length === 0) {
        commercialSuggestions.value = []
        return
    }
    commercialSuggestions.value = allCommerciaux.value
        .filter(commercial => commercial.toLowerCase().includes(query))
        .slice(0, 10)
}

function searchVendeurs() {
    const query = filters.value.vendeur.toLowerCase()
    if (query.length === 0) {
        vendeurSuggestions.value = []
        return
    }
    vendeurSuggestions.value = allVendeurs.value
        .filter(vendeur => vendeur.toLowerCase().includes(query))
        .slice(0, 10)
}

function searchArticles() {
    const query = filters.value.article.toLowerCase()
    if (query.length === 0) {
        articleSuggestions.value = []
        return
    }
    articleSuggestions.value = allArticles.value
        .filter(article => article.toLowerCase().includes(query))
        .slice(0, 10)
}

// Fonctions de sélection pour l'autocomplétion
function selectCodeFacture(suggestion) {
    filters.value.code_facture = suggestion
    showCodeFactureSuggestions.value = false
    fetchFactures()
}

function selectClient(suggestion) {
    filters.value.client = suggestion
    showClientSuggestions.value = false
    fetchFactures()
}

function selectCommercial(suggestion) {
    filters.value.commercial = suggestion
    showCommercialSuggestions.value = false
    fetchFactures()
}

function selectVendeur(suggestion) {
    filters.value.vendeur = suggestion
    showVendeurSuggestions.value = false
    fetchFactures()
}

function selectArticle(suggestion) {
    filters.value.article = suggestion
    showArticleSuggestions.value = false
    fetchFactures()
}

// Fonction pour obtenir la classe CSS de la ligne selon le type et statut
function getRowClass(facture) {
    if (facture.statut === 'annulée') {
        return 'bg-red-50'
    }
    if (facture.type_facture === 'vente_direct' && facture.statut === 'validée') {
        return 'bg-blue-50'
    }
    return ''
}

// Fonction pour obtenir la classe CSS du statut
function getStatutClass(statut) {
    switch (statut) {
        case 'validee':
        case 'validée':
        case 'valide':
            return 'bg-green-100 text-green-800'
        case 'annulee':
        case 'annulée':
        case 'annule':
        case 'annulé':
            return 'bg-red-100 text-red-800'
        case 'brouillon':
            return 'bg-orange-100 text-orange-800'
        case 'en_attente':
            return 'bg-yellow-100 text-yellow-800'
        default:
            return 'bg-gray-100 text-gray-800'
    }
}

// Fonction pour obtenir le label du statut
function getStatutLabel(statut) {
    switch (statut) {
        case 'validee':
        case 'validée':
        case 'valide':
            return 'Validée'
        case 'annulee':
        case 'annulée':
        case 'annule':
        case 'annulé':
            return 'Annulée'
        case 'brouillon':
            return 'Brouillon'
        case 'en_attente':
            return 'En Attente'
        default:
            return statut
    }
}

// Fonction pour confirmer une facture (vendeur seulement)
async function confirmerFacture(facture) {
    if (!confirm(`Confirmer la facture ${facture.code_facture} ?\n\nCette action va :\n- Passer le statut de "brouillon" à "en attente"\n- Enregistrer votre nom comme vendeur\n- SANS déduire le stock ni créer d'opérations comptables`)) {
        return
    }

    try {
        const response = await axiosInstance.post(`/factures/${facture.id}/confirmer`)

        // Mettre à jour la facture dans la liste
        const index = factures.value.findIndex(f => f.id === facture.id)
        if (index !== -1) {
            factures.value[index].statut = 'en_attente'
            factures.value[index].vendeur = response.data.vendeur
        }

        // Afficher un message de succès
        alert('Facture confirmée avec succès !')

        // Recharger les données pour mettre à jour les statistiques
        fetchFactures()
    } catch (error) {
        console.error('Erreur lors de la confirmation:', error)
        alert('Erreur lors de la confirmation de la facture : ' + (error.response?.data?.error || error.message))
    }
}

// Fonction pour valider une facture manuelle
async function validerFacture(facture) {
    if (!confirm(`Êtes-vous sûr de vouloir valider la facture ${facture.code_facture} ?\n\nCette action va :\n- Déduire les articles du stock\n- Créer un encaissement automatique dans la caisse\n- Marquer la facture comme validée`)) {
        return
    }

    // Stocker la facture à valider
    factureAValider.value = facture

    // Ouvrir le modal de sélection de caisse
    showCaisseModal.value = true
    rechercherCaisses()
}

// Fonction pour procéder à la validation après sélection de la caisse
async function procederValidation() {
    if (!caisseSelectionnee.value || !factureAValider.value) {
        alert('Veuillez sélectionner une caisse')
        return
    }

    try {
        // Envoyer la requête de validation avec l'ID de la caisse
        await axiosInstance.post(`/factures/${factureAValider.value.id}/valider`, {
            caisse_id: caisseSelectionnee.value.id
        })

        // Mettre à jour la facture dans la liste
        const index = factures.value.findIndex(f => f.id === factureAValider.value.id)
        if (index !== -1) {
            factures.value[index].statut = 'validée'
        }

        // Afficher un message de succès
        alert(`Facture validée avec succès !\nMouvement de caisse créé dans : ${caisseSelectionnee.value.nom || caisseSelectionnee.value.nom_caisse}`)

        // Fermer le modal
        showCaisseModal.value = false
        caisseSelectionnee.value = null
        factureAValider.value = null

        // Recharger les données pour mettre à jour les statistiques
        fetchFactures()
    } catch (error) {
        console.error('Erreur lors de la validation:', error)
        alert('Erreur lors de la validation de la facture : ' + (error.response?.data?.error || error.message))
    }
}

// Fonction pour rechercher les caisses
function rechercherCaisses() {
    const terme = rechercheCaisse.value
    
    if (!terme || terme.length === 0) {
        caisseSuggestions.value = caisses.value.filter(c => c.statut === 'active').slice(0, 20)
        showCaisseSuggestions.value = true
        return
    }
    
    caisseSuggestions.value = caisses.value.filter(caisse => {
        const nom = caisse.nom || caisse.nom_caisse || ''
        const agence = caisse.agence || ''
        const caissier = caisse.caissier || ''
        
        return (nom.toLowerCase().includes(terme.toLowerCase()) ||
                agence.toLowerCase().includes(terme.toLowerCase()) ||
                caissier.toLowerCase().includes(terme.toLowerCase())) &&
                caisse.statut === 'active'
    }).slice(0, 20)
    
    showCaisseSuggestions.value = true
}

// Fonction pour sélectionner une caisse
function selectionnerCaisse(caisse) {
    caisseSelectionnee.value = caisse
    rechercheCaisse.value = caisse.nom || caisse.nom_caisse
    showCaisseSuggestions.value = false
    
    console.log('✅ Caisse sélectionnée:', caisse.nom || caisse.nom_caisse, '- ID:', caisse.id)
}

// Fonction pour fermer le modal de caisse
function fermerModalCaisse() {
    showCaisseModal.value = false
    rechercheCaisse.value = ''
    caisseSuggestions.value = []
    showCaisseSuggestions.value = false
    caisseSelectionnee.value = null
    factureAValider.value = null
}

onMounted(async () => {
    await Promise.all([
        fetchFactures(),
        loadAutocompleteData(),
        chargerCaisses()
    ])
})

// Watcher pour rendre les filtres automatiques
watch(filters, () => {
    fetchFactures()
}, { deep: true })

// Fonction pour charger les caisses actives
async function chargerCaisses() {
    try {
        const response = await axiosInstance.get('/caisses', { params: { statut: 'active' } })
        caisses.value = Array.isArray(response.data) ? response.data : []
        console.log('✅ Caisses chargées:', caisses.value.length)
    } catch (error) {
        console.error('❌ Erreur lors du chargement des caisses:', error)
        caisses.value = []
    }
}
</script>

<style scoped>
/* Styles personnalisés si nécessaire */
</style>
