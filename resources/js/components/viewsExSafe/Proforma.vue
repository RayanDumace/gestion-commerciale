<template>
    <div class="min-h-screen bg-gray-50">
        <!-- En-tête principal -->
        <div class="border-b border-gray-200 bg-white shadow-sm">
            <div class="px-6 py-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-100">
                            <FileText class="h-6 w-6 text-blue-600" />
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900">{{ modeEdition ? 'Modifier le Proforma' : 'Proforma' }}</h1>
                            <p class="text-sm text-gray-600">Créer un nouveau proforma de vente</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="text-right">
                            <p class="text-sm font-medium text-gray-900">{{ numeroFacture }}</p>
                            <p class="text-xs text-gray-500">{{ dateActuelle }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Indicateur de chargement -->
        <div v-if="isLoading" class="flex items-center justify-center py-12">
            <div class="text-center">
                <div class="mx-auto h-8 w-8 animate-spin rounded-full border-b-2 border-blue-600"></div>
                <p class="mt-3 text-gray-600">Chargement des données...</p>
            </div>
        </div>

        <!-- Contenu principal -->
        <div v-if="!isLoading" class="mx-auto max-w-7xl space-y-6 p-6">
            <!-- Note informative -->
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                <div class="flex items-start gap-3">
                    <div class="flex h-6 w-6 items-center justify-center rounded-full bg-amber-100">
                        <span class="text-sm font-bold text-amber-600">ℹ️</span>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-amber-800">Proforma en attente de validation</p>
                        <p class="text-sm text-amber-700">
                            Ce Proforma sera créé en brouillon. Le stock ne sera déduit et la comptabilisation ne sera effectuée qu'après validation.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Section Informations Client -->
            <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h2 class="flex items-center gap-2 text-lg font-semibold text-gray-900">
                        <Users class="h-5 w-5 text-blue-600" />
                        Informations Client
                    </h2>
                </div>
                <div class="p-6">
                    <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        <!-- Type de client -->
                        <div>
                            <label class="mb-1 block font-medium text-gray-700">
                                <Users class="mr-1 inline h-4 w-4" />
                                Type de client <span class="text-red-500">*</span>
                            </label>
                            <select
                                v-model="form.client_type"
                                @change="onClientTypeChange"
                                class="w-full rounded-lg border px-3 py-2 shadow-sm focus:ring focus:ring-blue-200"
                            >
                                <option value="client">Client enregistré</option>
                                <option value="comptoir">Client Comptoir</option>
                            </select>
                        </div>

                        <!-- Sélection du client ou champ libre -->
                        <div v-if="form.client_type === 'client'" class="relative" style="z-index: 50">
                            <label class="mb-1 block font-medium text-gray-700">
                                <Search class="mr-1 inline h-4 w-4" />
                                Sélectionner un client <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                v-model="clientRecherche"
                                @input="onClientRechercheInput"
                                @keydown.enter.prevent
                                @focus="showClientSuggestions = true"
                                @blur="hideClientSuggestions"
                                class="w-full rounded-lg border px-3 py-2 shadow-sm focus:ring focus:ring-blue-200"
                                placeholder="Rechercher un client..."
                            />
                            <!-- Suggestions de clients -->
                            <div
                                v-if="showClientSuggestions && filteredClients.length > 0"
                                class="absolute z-[100] mt-1 max-h-60 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-2xl"
                                style="top: 100%; left: 0"
                            >
                                <div
                                    v-for="client in filteredClients"
                                    :key="client.id"
                                    @mousedown="selectClient(client)"
                                    class="cursor-pointer border-b px-3 py-2 last:border-b-0 hover:bg-blue-50"
                                >
                                    <div class="font-medium text-gray-900">{{ client.nom || 'Client sans nom' }}</div>
                                    <div class="flex items-center gap-2 text-xs text-gray-500">
                                        <span v-if="client.ville">📍 {{ client.ville }}</span>
                                        <span v-if="client.type_client" class="rounded bg-blue-100 px-2 py-0.5 text-blue-700">
                                            {{ client.type_client }}
                                        </span>
                                        <span v-if="client.telephone">📞 {{ client.telephone }}</span>
                                    </div>
                                </div>
                            </div>
                            <!-- Client sélectionné -->
                            <div v-if="clientSelectionne" class="mt-2 rounded-lg border border-green-200 bg-green-50 p-3">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <div class="mb-2 flex items-center gap-2">
                                            <span class="font-semibold text-green-800">✓ Client sélectionné :</span>
                                            <span class="font-medium text-green-700">{{ clientSelectionne.nom }}</span>
                                        </div>
                                        <div class="grid grid-cols-1 gap-2 text-xs text-gray-600 md:grid-cols-2">
                                            <div v-if="clientSelectionne.code" class="flex items-center gap-1">
                                                <span class="font-medium">Code :</span>
                                                <span>{{ clientSelectionne.code }}</span>
                                            </div>
                                            <div v-if="clientSelectionne.telephone" class="flex items-center gap-1">
                                                <span class="font-medium">Téléphone :</span>
                                                <span>{{ clientSelectionne.telephone }}</span>
                                            </div>
                                            <div v-if="clientSelectionne.ville" class="flex items-center gap-1">
                                                <span class="font-medium">Ville :</span>
                                                <span>{{ clientSelectionne.ville }}</span>
                                            </div>
                                            <div v-if="clientSelectionne.adresse" class="flex items-center gap-1">
                                                <span class="font-medium">Adresse :</span>
                                                <span>{{ clientSelectionne.adresse }}</span>
                                            </div>
                                            <div v-if="clientSelectionne.taux_tva" class="flex items-center gap-1">
                                                <span class="font-medium">TVA :</span>
                                                <span>
                                                    {{
                                                        typeof clientSelectionne.taux_tva === 'object' && clientSelectionne.taux_tva !== null
                                                            ? `${clientSelectionne.taux_tva.libelle} (${clientSelectionne.taux_tva.taux_tva}%)`
                                                            : `${clientSelectionne.taux_tva}%`
                                                    }}
                                                </span>
                                            </div>
                                            <div v-if="clientSelectionne.taux_precompte" class="flex items-center gap-1">
                                                <span class="font-medium">Précompte :</span>
                                                <span>
                                                    {{
                                                        typeof clientSelectionne.taux_precompte === 'object' &&
                                                        clientSelectionne.taux_precompte !== null
                                                            ? `${clientSelectionne.taux_precompte.libelle} (${clientSelectionne.taux_precompte.taux_precompte}%)`
                                                            : `${clientSelectionne.taux_precompte}%`
                                                    }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <button
                                        @click="clearClientSelection"
                                        class="ml-2 text-xs whitespace-nowrap text-red-600 hover:text-red-800 hover:underline"
                                    >
                                        Supprimer
                                    </button>
                                </div>
                            </div>
                            <input type="hidden" v-model="form.client_id" />
                        </div>

                        <div v-else>
                            <label class="mb-1 block font-medium text-gray-700">
                                <FileText class="mr-1 inline h-4 w-4" />
                                Détails Client Comptoir <span class="text-red-500">*</span>
                            </label>
                            <textarea
                                v-model="form.client_detail"
                                class="w-full rounded-lg border px-3 py-2 shadow-sm"
                                rows="3"
                                placeholder="Nom, téléphone, etc."
                            ></textarea>
                        </div>

                        <!-- Champ caché pour le formulaire -->
                        <input type="hidden" v-model="form.agence_id" />

                        <!-- Commercial -->
                        <div class="relative" style="z-index: 50">
                            <label class="mb-1 block font-medium text-gray-700">
                                <UserCheck class="mr-1 inline h-4 w-4" />
                                Commercial (optionnel)
                            </label>
                            <input
                                type="text"
                                v-model="commercialRecherche"
                                @input="onCommercialRechercheInput"
                                @focus="showCommercialSuggestions = true"
                                @blur="hideCommercialSuggestions"
                                class="w-full rounded-lg border px-3 py-2 shadow-sm focus:ring focus:ring-blue-200"
                                placeholder="Rechercher un commercial..."
                            />
                            <!-- Suggestions de commerciaux -->
                            <div
                                v-if="showCommercialSuggestions && filteredCommerciaux.length > 0"
                                class="absolute z-[100] mt-1 max-h-60 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-2xl"
                                style="top: 100%; left: 0"
                            >
                                <div
                                    v-for="commercial in filteredCommerciaux"
                                    :key="commercial.id"
                                    @mousedown="selectCommercial(commercial)"
                                    class="cursor-pointer border-b px-3 py-2 last:border-b-0 hover:bg-blue-50"
                                >
                                    <div class="font-medium text-gray-900">{{ commercial.nom_complet || commercial.nom }}</div>
                                    <div v-if="commercial.email" class="text-xs text-gray-500">📧 {{ commercial.email }}</div>
                                </div>
                            </div>
                            <!-- Commercial sélectionné -->
                            <div v-if="commercialSelectionne" class="mt-2 rounded-lg border border-green-200 bg-green-50 p-2">
                                <div class="flex items-center justify-between">
                                    <div class="text-sm">
                                        <span class="font-semibold text-green-800">✓ Commercial :</span>
                                        <span class="ml-1 text-green-700">{{ commercialSelectionne.nom_complet || commercialSelectionne.nom }}</span>
                                    </div>
                                    <button @click="clearCommercialSelection" class="text-xs text-red-600 hover:text-red-800 hover:underline">
                                        Supprimer
                                    </button>
                                </div>
                            </div>
                            <input type="hidden" v-model="form.commercial_id" />
                        </div>
                    </div>

                    <!-- Acheteur / Vendeur -->
                    <div class="grid gap-6 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block font-medium text-gray-700">
                                <User class="mr-1 inline h-4 w-4" />
                                Acheteur <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                v-model="form.acheteur"
                                class="w-full rounded-lg border px-3 py-2 shadow-sm"
                                placeholder="Nom de l'acheteur"
                            />
                        </div>
                        <!-- Vendeur (caché, valeur par défaut) -->
                        <input type="hidden" v-model="form.vendeur_id" />
                    </div>
                </div>
            </div>

            <!-- Section Agence / Dépôt / Entrepôt -->
            <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h2 class="flex items-center gap-2 text-lg font-semibold text-gray-900">
                        <Building class="h-5 w-5 text-blue-600" />
                        Agence / Dépôt / Entrepôt
                        <span class="text-red-500">*</span>
                    </h2>
                </div>
                <div class="p-6">
                    <div class="mb-4">
                        <div class="relative" style="z-index: 50">
                            <label class="mb-1 block font-medium text-gray-700">
                                <Building class="mr-1 inline h-4 w-4" />
                                Agence / Dépôt / Entrepôt <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                v-model="agenceRecherche"
                                @input="onAgenceRechercheInput"
                                @keydown.enter.prevent
                                @focus="showAgenceSuggestions = canSelectAgence"
                                @blur="hideAgenceSuggestions"
                                :disabled="!canSelectAgence"
                                :readonly="!canSelectAgence"
                                class="w-full rounded-lg border px-3 py-2 shadow-sm focus:ring focus:ring-blue-200"
                                :class="{ 'bg-gray-100 cursor-not-allowed': !canSelectAgence }"
                                placeholder="Rechercher une agence, dépôt ou entrepôt..."
                            />
                            <!-- Suggestions d'agences -->
                            <div
                                v-if="showAgenceSuggestions && canSelectAgence"
                                class="absolute z-[100] mt-1 max-h-60 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-2xl"
                                style="top: 100%; left: 0"
                            >
                                <!-- Debug info (à retirer en production) -->
                                <div v-if="false" class="bg-gray-100 p-2 text-xs">
                                    Debug: show={{ showAgenceSuggestions }}, total={{ agences.length }}, filtered={{ filteredAgences.length }},
                                    search="{{ agenceRecherche }}"
                                </div>

                                <!-- Message si aucune agence chargée -->
                                <div v-if="agences.length === 0" class="p-3 text-sm text-orange-600">
                                    ⚠️ Aucune agence disponible. Vérifiez la connexion.
                                    <div class="mt-1 text-xs text-gray-500">Total agences: {{ agences.length }}</div>
                                    <div class="mt-1 text-xs text-gray-400">Vérifiez la console pour plus de détails</div>
                                </div>
                                <!-- Message si aucune agence trouvée -->
                                <div
                                    v-else-if="agenceRecherche && agenceRecherche.trim() && filteredAgences.length === 0"
                                    class="p-3 text-sm text-gray-500"
                                >
                                    Aucune agence trouvée pour "{{ agenceRecherche }}"
                                    <div class="mt-1 text-xs text-gray-400">Total agences disponibles: {{ agences.length }}</div>
                                </div>
                                <!-- Liste des agences -->
                                <template v-else>
                                    <div
                                        v-for="agence in filteredAgences"
                                        :key="agence.id"
                                        @mousedown="selectAgence(agence)"
                                        class="cursor-pointer border-b px-3 py-2 last:border-b-0 hover:bg-blue-50"
                                    >
                                        <div class="flex items-center gap-2">
                                            <span class="text-lg">{{ getIconeTypeAgence(agence.type_agence) }}</span>
                                            <div class="flex-1">
                                                <div class="font-medium text-gray-900">
                                                    {{ agence.libelle || agence.nom }}
                                                    <span class="ml-2 rounded bg-blue-100 px-2 py-0.5 text-xs text-blue-700">
                                                        {{ getLibelleTypeAgence(agence.type_agence) }}
                                                    </span>
                                                </div>
                                                <div v-if="agence.ville" class="text-xs text-gray-500">📍 {{ agence.ville }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- Agence sélectionnée -->
                            <div v-if="agenceSelectionnee" class="mt-2 rounded-lg border border-green-200 bg-green-50 p-2">
                                <div class="flex items-center justify-between">
                                    <div class="text-sm">
                                        <span class="mr-1 text-lg">{{ getIconeTypeAgence(agenceSelectionnee.type_agence) }}</span>
                                        <span class="font-semibold text-green-800">{{ getLibelleTypeAgence(agenceSelectionnee.type_agence) }} :</span>
                                        <span class="ml-1 text-green-700">{{ agenceSelectionnee.libelle || agenceSelectionnee.nom }}</span>
                                    </div>
                                    <button v-if="canSelectAgence" @click="clearAgenceSelection" class="text-xs text-red-600 hover:text-red-800 hover:underline">
                                        Changer
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section Articles -->
            <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <h2 class="flex items-center gap-2 text-lg font-semibold text-gray-900">
                            <Boxes class="h-5 w-5 text-blue-600" />
                            Articles à facturer
                            <span class="text-red-500">*</span>
                        </h2>
                        <button
                            @click="addArticle"
                            :disabled="!agenceSelectionnee"
                            :class="[
                                'flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium text-white shadow-sm transition-all',
                                agenceSelectionnee ? 'cursor-pointer bg-blue-600 hover:bg-blue-700' : 'cursor-not-allowed bg-gray-400 opacity-60',
                            ]"
                            :title="!agenceSelectionnee ? 'Veuillez d\'abord sélectionner une agence' : 'Ajouter un article'"
                        >
                            <Plus class="h-4 w-4" />
                            Ajouter un article
                        </button>
                    </div>
                </div>
                <div class="p-6">
                    <!-- Note informative sur le stock -->
                    <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-5 w-5 items-center justify-center rounded-full bg-blue-100">
                                <span class="text-xs font-bold text-blue-600">ℹ️</span>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-blue-800">Vérification du stock</p>
                                <p class="text-xs text-blue-600">
                                    Le stock disponible est affiché à titre indicatif. La vérification et la déduction du stock seront effectuées lors
                                    de la validation du Proforma.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Liste des articles -->
                    <div class="space-y-4">
                        <div v-for="(ligne, index) in form.articles" :key="index" class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                            <!-- En-tête de l'article -->
                            <div class="mb-4 flex items-center justify-between">
                                <h4 class="text-sm font-semibold text-gray-800">Article {{ index + 1 }}</h4>
                                <button @click="removeArticle(index)" class="flex items-center gap-1 text-sm text-red-600 hover:text-red-800">
                                    <Trash class="h-4 w-4" />
                                    Supprimer
                                </button>
                            </div>

                            <!-- Recherche d'article -->
                            <div class="mb-4">
                                <label class="mb-2 block text-sm font-medium text-gray-700">Rechercher un article</label>
                                <div class="relative" style="z-index: 50">
                                    <input
                                        v-model="ligne.nom"
                                        @input="chercherArticles(ligne.nom, ligne)"
                                        @blur="masquerSuggestions(ligne)"
                                        @focus="chercherArticles(ligne.nom, ligne)"
                                        placeholder="Rechercher un article..."
                                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                        :disabled="!agenceSelectionnee"
                                    />
                                    <ul
                                        v-if="ligne.suggestions?.length"
                                        class="absolute z-[100] mt-1 max-h-64 w-full overflow-auto rounded-lg border border-gray-200 bg-white text-sm shadow-2xl"
                                        style="top: 100%; left: 0"
                                    >
                                        <li
                                            v-for="s in ligne.suggestions"
                                            :key="s?.id"
                                            @mousedown="choisirArticle(index, s)"
                                            :class="[
                                                'cursor-pointer border-b border-gray-100 px-3 py-2.5 transition-colors last:border-b-0',
                                                            s?.type === 'service' || (s?.stock_actuel || 0) > 0 ? 'hover:bg-blue-50' : 'bg-red-50 hover:bg-red-100',
                                            ]"
                                        >
                                            <div class="flex flex-col gap-1">
                                                <div class="flex items-center justify-between">
                                                    <span class="font-semibold text-gray-900">{{ s?.nom || 'Article sans nom' }}</span>
                                                    <span
                                                        :class="[
                                                            'rounded-full px-2 py-0.5 text-xs font-bold',
                                                            s?.type === 'service'
                                                                ? 'bg-blue-100 text-blue-700'
                                                                : (s?.stock_actuel || 0) > 0
                                                                ? 'bg-green-100 text-green-700'
                                                                : 'bg-red-100 text-red-700',
                                                        ]"
                                                    >
                                                        {{ s?.type === 'service' ? 'Service' : `Stock: ${s?.stock_actuel || 0}` }}
                                                    </span>
                                                </div>
                                                <div class="flex items-center justify-between text-xs">
                                                    <span class="text-gray-600"> <span class="font-medium">Code:</span> {{ s?.code || 'N/A' }} </span>
                                                    <span class="text-gray-600">
                                                        <span class="font-medium">Prix:</span> {{ formaterPrix(s?.prix_vente_ht || 0) }} FCFA
                                                    </span>
                                                </div>
                                                <div v-if="s?.type !== 'service' && (s?.stock_actuel || 0) === 0" class="mt-1 text-xs font-medium text-red-600">
                                                    ⚠️ Article non disponible dans cette agence
                                                </div>
                                            </div>
                                        </li>
                                    </ul>
                                </div>

                                <!-- Affichage de l'agence -->
                                <div v-if="ligne.nom && agenceSelectionnee" class="mt-2 rounded bg-gray-50 px-2 py-1 text-xs">
                                    <span class="font-medium text-gray-700">🏢 Agence : </span>
                                    <span class="font-semibold text-blue-600">
                                        {{ agenceSelectionnee.libelle || agenceSelectionnee.nom }}
                                    </span>
                                </div>
                            </div>

                            <!-- Quantité et Unité -->
                            <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div v-if="ligne.type !== 'service'">
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Quantité</label>
                                    <input
                                        v-model.number="ligne.quantite"
                                        type="number"
                                        min="1"
                                        :min="ligne.type === 'service' ? 0 : 1"
                                        :max="ligne.type === 'service' ? undefined : (ligne.stock_actuel || 1)"
                                        :class="[
                                            'w-full rounded-lg border px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500',
                                            ligne.type !== 'service' && ligne.stock_actuel !== null && ligne.stock_actuel !== undefined && ligne.quantite > ligne.stock_actuel ? 'border-red-500 bg-red-50' : '',
                                        ]"
                                        @input="verifierStock(ligne)"
                                    />
                                    <div v-if="ligne.type === 'service'" class="mt-1 text-xs text-gray-500">
                                        💼 Service - Pas de gestion de stock
                                    </div>
                                    <div v-else-if="ligne.stock_actuel !== null && ligne.stock_actuel !== undefined" class="mt-1 text-xs">
                                        <span :class="ligne.quantite > ligne.stock_actuel ? 'font-semibold text-red-600' : 'text-gray-600'">
                                            Stock disponible : {{ ligne.stock_actuel }}
                                        </span>
                                    </div>
                                </div>

                                <div v-if="ligne.type !== 'service'">
                                    <label class="mb-2 block text-sm font-medium text-gray-700">
                                        Prix pour
                                    </label>
                                    <select
                                        v-model="ligne.prix_pour"
                                        @change="onPrixPourChange(ligne)"
                                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    >
                                        <option value="piece">🔹 1 Pièce</option>
                                        <option value="pack">📦 1 Pack</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">
                                        Multiplicateur
                                        <span v-if="ligne.prix_pour === 'pack'" class="text-red-500">*</span>
                                    </label>
                                    <input
                                        v-model.number="ligne.multiplicateur"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        :disabled="ligne.prix_pour === 'piece'"
                                        @input="onMultiplicateurChange(ligne)"
                                        :class="[
                                            'w-full rounded-lg border px-3 py-2 text-center text-sm font-semibold shadow-sm focus:ring-blue-500',
                                            ligne.prix_pour === 'piece'
                                                ? 'cursor-not-allowed border-gray-300 bg-gray-100 text-gray-500'
                                                : ligne.prix_pour === 'pack' &&
                                                  (!ligne.multiplicateur || ligne.multiplicateur === 0 || ligne.multiplicateur === 1)
                                                ? 'border-red-400 bg-red-50 text-red-600 focus:border-red-500 focus:ring-red-100'
                                                : 'border-gray-300 bg-white text-gray-700 focus:border-blue-500',
                                        ]"
                                        :placeholder="ligne.prix_pour === 'pack' ? 'Ex: 24' : '1'"
                                    />
                                    <div v-if="ligne.prix_pour === 'pack'" class="mt-1 text-xs font-medium text-red-600">
                                        ⚠️ Obligatoire : Nombre de pièces par pack (Ex: 24, 12, 6...)
                                    </div>
                                    <div v-else class="mt-1 text-xs text-gray-500">
                                        Désactivé en mode "Pièce" (valeur = 1)
                                    </div>
                                    <div
                                        v-if="ligne.prix_pour === 'pack' && (!ligne.multiplicateur || ligne.multiplicateur === 0)"
                                        class="mt-1 text-xs font-bold text-red-700"
                                    >
                                        ❌ Vous devez saisir le nombre de pièces par pack avant de continuer
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Total {{ facturationTTC ? 'TTC' : 'HT' }}</label>
                                    <div
                                        class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-right text-sm font-semibold text-gray-700"
                                    >
                                        {{ formaterPrix(calculerTotalLigne(ligne)) }} FCFA
                                    </div>
                                </div>
                            </div>

                            <!-- Prix HT -->
                            <div class="rounded-lg border border-gray-200 bg-white p-4">
                                <label class="mb-3 block text-sm font-medium text-gray-700">
                                    💰 Prix Unitaire {{ facturationTTC ? 'TTC' : 'HT' }}
                                </label>

                                <!-- Menu déroulant des types de prix -->
                                <div class="mb-3">
                                    <select
                                        v-model="ligne.type_prix"
                                        @change="onTypePrixChange(ligne)"
                                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    >
                                        <option value="">-- Type de prix --</option>
                                        <option v-if="ligne.prix_grossiste" value="grossiste">
                                            💼 Grossiste - {{ formaterPrix(ligne.prix_grossiste) }} FCFA
                                        </option>
                                        <option v-if="ligne.prix_detaillant" value="detailant">
                                            🏪 Détaillant - {{ formaterPrix(ligne.prix_detaillant) }} FCFA
                                        </option>
                                        <option v-if="ligne.prix_relationnel" value="relationnel">
                                            🤝 Relationnel - {{ formaterPrix(ligne.prix_relationnel) }} FCFA
                                        </option>
                                        <option v-if="ligne.prix_passager" value="passager">
                                            👤 Passager - {{ formaterPrix(ligne.prix_passager) }} FCFA
                                        </option>
                                        <option v-if="ligne.prix_supermarche" value="supermarche">
                                            🛒 Supermarché - {{ formaterPrix(ligne.prix_supermarche) }} FCFA
                                        </option>
                                        <option v-if="ligne.prix_caviste" value="caviste">
                                            🍷 Caviste - {{ formaterPrix(ligne.prix_caviste) }} FCFA
                                        </option>
                                        <option v-if="ligne.prix_special" value="special">
                                            ⭐ Spécial - {{ formaterPrix(ligne.prix_special) }} FCFA
                                        </option>
                                        <option value="personnalise">💰 Prix personnalisé</option>
                                    </select>
                                </div>

                                <!-- Section de saisie personnalisée -->
                                <div v-if="ligne.type_prix === 'personnalise'" class="space-y-2 rounded-lg border border-blue-300 bg-blue-50 p-3">
                                    <label class="block text-xs font-semibold text-blue-800"> 📝 Saisir un prix personnalisé </label>

                                    <!-- Choix du type de prix : Pack ou Pièce -->
                                    <div class="flex items-center gap-2">
                                        <label class="text-xs font-medium text-gray-700">Ce prix est pour :</label>
                                        <select
                                            v-model="ligne.prix_personnalise_type"
                                            @change="onPrixPersonnaliseChange(ligne)"
                                            class="flex-1 rounded border border-blue-300 px-2 py-1 text-sm"
                                        >
                                            <option v-if="ligne.type !== 'service'" value="pack">Pack de 24</option>
                                            <option value="piece">{{ ligne.type === 'service' ? 'Service' : 'Pièce unitaire' }}</option>
                                        </select>
                                    </div>

                                    <!-- Champ de saisie du prix -->
                                    <div class="flex items-center gap-2">
                                        <input
                                            v-model.number="ligne.prix_personnalise_saisi"
                                            @input="onPrixPersonnaliseChange(ligne)"
                                            type="number"
                                            min="0"
                                            step="1"
                                            placeholder="Entrer le prix"
                                            class="flex-1 rounded border border-blue-300 px-3 py-2 text-right font-semibold shadow-sm"
                                        />
                                        <span class="text-sm font-medium text-gray-700">FCFA</span>
                                    </div>

                                    <!-- Affichage du prix final calculé -->
                                    <div class="rounded bg-white p-2 text-xs">
                                        <span class="font-medium text-gray-700"
                                            >Prix unitaire HT ({{ ligne.prix_pour === 'piece' ? 'pour 1 pièce' : 'pour 1 pack' }}) :</span
                                        >
                                        <span class="ml-2 font-bold text-blue-700">{{ formaterPrix(ligne.prix_vente_ht || 0) }} FCFA</span>
                                    </div>
                                </div>

                                <!-- Affichage du prix actuel si pas en mode personnalisé -->
                                <div v-else class="rounded border bg-gray-50 px-3 py-2 text-right">
                                    <span class="text-sm font-semibold text-gray-700">{{ formaterPrix(ligne.prix_vente_ht || 0) }} FCFA</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section Paiement et Résumé -->
            <div class="grid gap-6 lg:grid-cols-2">
                <!-- Section Paiement -->
                <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h2 class="flex items-center gap-2 text-lg font-semibold text-gray-900">
                            <CreditCard class="h-5 w-5 text-blue-600" />
                            Paiement
                        </h2>
                    </div>
                    <div class="space-y-4 p-6">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Mode de Paiement</label>
                            <div class="rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-center text-sm text-gray-600">
                                APRES VALIDATION
                            </div>
                            <p class="mt-1 text-xs text-gray-500">Le mode de paiement sera défini lors de la validation du Proforma</p>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Acompte versé</label>
                                <div class="rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-center text-sm text-gray-600">À DÉFINIR</div>
                                <p class="mt-1 text-xs text-gray-500">Sera défini lors de la validation</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Solde à payer</label>
                                <div class="rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-center text-sm text-gray-600">À DÉFINIR</div>
                                <p class="mt-1 text-xs text-gray-500">Sera calculé lors de la validation</p>
                            </div>
                        </div>

                        <div class="rounded-lg border border-blue-200 bg-blue-50 p-3">
                            <div class="flex items-start gap-2">
                                <div class="flex h-5 w-5 items-center justify-center rounded-full bg-blue-100">
                                    <span class="text-xs font-bold text-blue-600">💡</span>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-blue-800">Note</p>
                                    <p class="text-xs text-blue-600">
                                        Ce Proforma est en attente de validation. Le mode de paiement, l'acompte et le solde seront définis lors de la
                                        conversion en facture validée.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Résumé -->
                <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h2 class="flex items-center gap-2 text-lg font-semibold text-gray-900">
                            <Calculator class="h-5 w-5 text-green-600" />
                            Résumé du Proforma
                        </h2>
                    </div>
                    <div class="p-6">
                        <div class="space-y-3">
                            <!-- Indicateur mode TTC -->
                            <div v-if="facturationTTC" class="mb-3 rounded-lg border-2 border-blue-300 bg-blue-50 p-2 text-center">
                                <span class="text-xs font-semibold text-blue-700">ℹ️ Mode TTC activé - Les prix saisis sont TTC</span>
                            </div>
                            
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium text-gray-700">
                                    {{ facturationTTC ? 'Total HT Net (calculé)' : 'Total HT Net' }} :
                                </span>
                                <span class="text-sm font-semibold text-blue-600">{{ totalHTFormate }} FCFA</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium text-gray-700">
                                    TVA ({{ facturationTTC ? 'incluse' : '+' }}{{ tauxTvaFormate }}%) :
                                </span>
                                <span class="text-sm font-semibold text-yellow-600">
                                    {{ facturationTTC ? '' : '+' }}{{ totalTVAFormate }} FCFA
                                </span>
                            </div>
                            <div v-if="form.precompte_global > 0" class="flex items-center justify-between">
                                <span class="text-sm font-medium text-gray-700">
                                    Précompte ({{ facturationTTC ? 'inclus' : '+' }}{{ form.precompte_global }}%) :
                                </span>
                                <span class="text-sm font-semibold text-purple-600">
                                    {{ facturationTTC ? '' : '+' }}{{ totalPrecompteFormate }} FCFA
                                </span>
                            </div>
                            <div class="border-t border-gray-200 pt-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-base font-semibold text-gray-900">
                                        Total TTC {{ facturationTTC ? '(saisi)' : '' }} :
                                    </span>
                                    <span class="text-lg font-bold text-green-700">{{ totalTTCFormate }} FCFA</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium text-gray-700">Acompte versé :</span>
                                <span class="text-sm font-semibold text-gray-500">À DÉFINIR</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium text-gray-700">Solde à payer :</span>
                                <span class="text-sm font-semibold text-gray-500">À DÉFINIR</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section Options -->
            <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h2 class="flex items-center gap-2 text-lg font-semibold text-gray-900">
                        <Settings class="h-5 w-5 text-blue-600" />
                        Options
                    </h2>
                </div>
                <div class="p-6">
                    <div class="grid gap-6 md:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Remise</label>
                            <div class="space-y-2">
                                <!-- Checkbox pour activer la remise -->
                                <div class="flex items-center">
                                    <input
                                        type="checkbox"
                                        id="activerRemise"
                                        v-model="form.remise_active"
                                        @change="onRemiseActiveChange"
                                        class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                    />
                                    <label for="activerRemise" class="ml-2 text-sm text-gray-700"> Activer la remise </label>
                                </div>

                                <!-- Zone de remise (visible si activée) -->
                                <div v-if="form.remise_active" class="space-y-3">
                                    <!-- Sélection du type de remise -->
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-gray-600">Type de remise</label>
                                        <select
                                            v-model="form.remise_id"
                                            @change="onRemiseChange"
                                            class="w-full rounded border px-3 py-2 text-sm shadow-sm focus:ring focus:ring-blue-200"
                                        >
                                            <option value="">-- Choisir une remise --</option>
                                            <option v-for="remise in remises" :key="remise?.id" :value="remise?.id">
                                                {{ remise?.libelle || 'Remise sans nom' }} ({{ remise?.montant_remise_formate || '0%' }})
                                            </option>
                                        </select>
                                    </div>

                                    <!-- Sélection des motifs -->
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-gray-600">Motifs de remise</label>
                                        <select
                                            v-model="form.motif_remise_id"
                                            @change="onMotifRemiseChange"
                                            class="w-full rounded border px-3 py-2 text-sm shadow-sm focus:ring focus:ring-blue-200"
                                        >
                                            <option value="">-- Choisir un motif --</option>
                                            <option v-for="motif in motifsRemise" :key="motif?.id" :value="motif?.id">
                                                {{ motif?.icone || '' }} {{ motif?.libelle || 'Motif sans nom' }}
                                            </option>
                                        </select>
                                    </div>

                                    <!-- Justification de la remise -->
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-gray-600">Justification</label>
                                        <div class="flex min-h-[60px] w-full items-center rounded border bg-gray-50 px-3 py-2 text-sm shadow-sm">
                                            <span v-if="getMotifDescription(motifSelectionne)" class="text-gray-700">
                                                {{ getMotifDescription(motifSelectionne) }}
                                            </span>
                                            <span v-else-if="form.motif_remise_id" class="text-orange-600">
                                                ⚠️ Description non disponible pour ce motif
                                            </span>
                                            <span v-else class="text-gray-400 italic"> Sélectionnez un motif pour voir sa description... </span>
                                        </div>
                                    </div>

                                    <!-- Affichage de la remise sélectionnée -->
                                    <div v-if="remiseSelectionnee" class="rounded-lg border border-blue-200 bg-blue-50 p-3">
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <p class="text-sm font-medium text-blue-800">{{ remiseSelectionnee.libelle }}</p>
                                                <p class="text-xs text-blue-600">{{ remiseSelectionnee.montant_remise_formate }}</p>
                                            </div>
                                            <div v-if="motifSelectionne" class="text-right">
                                                <p class="text-xs text-blue-600">{{ motifSelectionne.icone }} {{ motifSelectionne.libelle }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Escompte</label>
                            <input
                                v-model.number="form.escompte_global"
                                type="number"
                                class="rounded border px-3 py-2 shadow-sm"
                                placeholder="Escompte"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">TVA Client</label>
                            <div class="flex items-center gap-2">
                                <input
                                    v-if="form.client_type === 'comptoir'"
                                    v-model.number="form.tva_global"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    max="100"
                                    class="flex-1 rounded border px-3 py-2 text-center shadow-sm focus:ring focus:ring-blue-200"
                                    placeholder="Saisir le taux de TVA"
                                />
                                <input
                                    v-else
                                    :value="tauxTvaFormate"
                                    type="number"
                                    readonly
                                    class="flex-1 rounded border bg-gray-100 px-3 py-2 text-center shadow-sm"
                                    :placeholder="form.client_id ? 'TVA du client' : 'Sélectionnez un client'"
                                />
                                <span class="text-sm text-gray-600">%</span>
                            </div>
                            <div v-if="form.client_id && clientSelectionne && form.client_type === 'client'" class="mt-1 text-xs text-gray-600">
                                <span class="font-medium">Client :</span> {{ clientSelectionne.nom }}
                                <div v-if="clientSelectionne.taux_tva && typeof clientSelectionne.taux_tva === 'object'">
                                    <span class="font-medium">TVA :</span> {{ clientSelectionne.taux_tva.libelle }} ({{
                                        clientSelectionne.taux_tva.taux_tva
                                    }}%)
                                </div>
                                <div v-if="clientSelectionne.taux_precompte && typeof clientSelectionne.taux_precompte === 'object'">
                                    <span class="font-medium">Précompte :</span> {{ clientSelectionne.taux_precompte.libelle }} ({{
                                        clientSelectionne.taux_precompte.taux_precompte
                                    }}%)
                                </div>
                            </div>
                            <div v-else-if="form.client_type === 'comptoir'" class="mt-1 text-xs text-gray-500">
                                Client comptoir - TVA saisie manuellement
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex justify-end gap-4">
                        <button
                            @click="ouvrirRecapitulatif"
                            :disabled="!formulaireValide"
                            :class="[
                                'flex items-center gap-2 rounded-lg px-4 py-2 text-white shadow',
                                formulaireValide ? 'cursor-pointer bg-green-600 hover:bg-green-700' : 'cursor-not-allowed bg-gray-400 opacity-60',
                            ]"
                        >
                            <Check class="h-5 w-5" />
                            Créer Proforma
                        </button>
                        <button
                            @click="imprimerProforma"
                            :disabled="!formulaireValide"
                            :class="[
                                'flex items-center gap-2 rounded-lg px-4 py-2 text-white shadow',
                                formulaireValide ? 'cursor-pointer bg-blue-600 hover:bg-blue-700' : 'cursor-not-allowed bg-gray-400 opacity-60',
                            ]"
                        >
                            <Printer class="h-5 w-5" />
                            Imprimer
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Récapitulatif -->
        <div v-if="showRecapModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4">
            <div class="max-h-[90vh] w-full max-w-5xl space-y-6 overflow-auto rounded-xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b pb-3">
                    <h2 class="text-2xl font-bold text-gray-800">🧾 Récapitulatif du Proforma</h2>
                    <button @click="showRecapModal = false" class="text-2xl font-bold text-gray-500 hover:text-red-600">&times;</button>
                </div>

                <!-- Numéro du proforma dans le récapitulatif -->
                <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-blue-800">Numéro du proforma :</p>
                            <p class="font-mono text-lg font-bold text-blue-900">{{ numeroFacture }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-blue-600">{{ dateActuelle }}</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-6 text-sm text-gray-700">
                    <div class="space-y-2">
                        <p><span class="font-semibold">Client :</span> {{ recapitulatif.client }}</p>
                        <p><span class="font-semibold">Agence :</span> {{ recapitulatif.agence }}</p>
                        <p><span class="font-semibold">Commercial :</span> {{ recapitulatif.commercial }}</p>
                        <p><span class="font-semibold">Acheteur :</span> {{ recapitulatif.acheteur }}</p>
                        <p><span class="font-semibold">Vendeur :</span> {{ recapitulatif.vendeur }}</p>
                    </div>
                    <div class="space-y-2">
                        <p><span class="font-semibold">Mode de Paiement :</span> {{ recapitulatif.paiement }}</p>
                        <p><span class="font-semibold">Acompte :</span> À DÉFINIR</p>
                        <p><span class="font-semibold">Solde à Payer :</span> À DÉFINIR</p>
                    </div>
                </div>

                <SalesDocumentFilledFields
                    :document="{
                        ...form,
                        ...recapitulatif,
                        remise_type: remiseSelectionnee?.libelle,
                        motif_remise: motifSelectionne?.libelle,
                        justification_remise: getMotifDescription(motifSelectionne),
                    }"
                />

                <div class="mt-4 rounded-lg border p-4">
                    <h3 class="mb-3 text-lg font-semibold">🧮 Détails Financiers</h3>

                    <!-- Section 1: Calculs de base -->
                    <div class="mb-4 rounded-lg bg-blue-50 p-3">
                        <h4 class="mb-2 font-semibold text-blue-800">📊 Calculs de Base</h4>
                        <div class="grid grid-cols-1 gap-2 text-sm">
                            <div class="flex justify-between">
                                <span class="font-medium text-gray-700">Total {{ facturationTTC ? 'TTC' : 'HT' }} Brut :</span>
                                <span class="font-semibold text-blue-900">{{ formaterPrix(calculTotalBrut) }} FCFA</span>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Remises et Escomptes -->
                    <div class="mb-4 rounded-lg bg-green-50 p-3">
                        <h4 class="mb-2 font-semibold text-green-800">💰 Remises et Escomptes</h4>
                        <div class="grid grid-cols-1 gap-2 text-sm">
                            <div v-if="form.remise_active" class="flex justify-between">
                                <span class="font-medium text-gray-700">Remise (-{{ form.remise_global }}%) :</span>
                                <span class="font-semibold text-red-600">-{{ formaterPrix(calculRemise) }} FCFA</span>
                            </div>
                            <div v-else class="flex justify-between">
                                <span class="font-medium text-gray-700">Remise :</span>
                                <span class="text-gray-500">Aucune remise appliquée</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="font-medium text-gray-700">Escompte (+{{ form.escompte_global }}%) :</span>
                                <span class="font-semibold text-orange-600">+{{ formaterPrix(calculEscompte) }} FCFA</span>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Total HT Net -->
                    <div class="mb-4 rounded-lg bg-purple-50 p-3">
                        <h4 class="mb-2 font-semibold text-purple-800">📋 Total HT Net</h4>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-700">Total HT Net :</span>
                            <span class="text-lg font-bold text-purple-900">{{ recapitulatif.totalHT }} FCFA</span>
                        </div>
                    </div>

                    <!-- Section 4: TVA -->
                    <div class="mb-4 rounded-lg bg-yellow-50 p-3">
                        <h4 class="mb-2 font-semibold text-yellow-800">🏛️ Taxe sur la Valeur Ajoutée</h4>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-700">TVA (+{{ tauxTvaFormate }}%) :</span>
                            <span class="font-semibold text-yellow-700">+{{ recapitulatif.tva }} FCFA</span>
                        </div>
                    </div>

                    <!-- Section 4.5: Précompte -->
                    <div v-if="form.precompte_global > 0" class="mb-4 rounded-lg bg-purple-50 p-3">
                        <h4 class="mb-2 font-semibold text-purple-800">💰 Précompte</h4>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-700">Précompte (+{{ form.precompte_global }}%) :</span>
                            <span class="font-semibold text-purple-700">+{{ totalPrecompteFormate }} FCFA</span>
                        </div>
                    </div>

                    <!-- Section 5: Total TTC -->
                    <div class="mb-4 rounded-lg bg-indigo-50 p-3">
                        <h4 class="mb-2 font-semibold text-indigo-800">💳 Total TTC</h4>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-700">Total TTC :</span>
                            <span class="text-xl font-bold text-indigo-900">{{ recapitulatif.ttc }} FCFA</span>
                        </div>
                    </div>

                    <!-- Section 6: Acompte et Solde -->
                    <div class="rounded-lg bg-gray-50 p-3">
                        <h4 class="mb-2 font-semibold text-gray-800">💵 Paiement</h4>
                        <div class="grid grid-cols-1 gap-2 text-sm">
                            <div class="flex justify-between">
                                <span class="font-medium text-gray-700">Acompte versé :</span>
                                <span class="font-semibold text-gray-500">À DÉFINIR</span>
                            </div>
                            <div class="flex justify-between border-t pt-2">
                                <span class="font-medium text-gray-700">Solde à payer :</span>
                                <span class="text-lg font-bold text-gray-500">À DÉFINIR</span>
                            </div>
                        </div>
                        <div class="mt-2 rounded-lg border border-blue-200 bg-blue-50 p-2">
                            <p class="text-xs text-blue-700">💡 Ces informations seront définies lors de la validation du Proforma</p>
                        </div>
                    </div>

                    <!-- Détails de la remise si activée -->
                    <div v-if="form.remise_active" class="mt-3 rounded-lg bg-blue-50 p-3">
                        <h4 class="mb-2 font-semibold text-blue-800">📝 Détails de la Remise</h4>
                        <div class="grid grid-cols-1 gap-1 text-xs text-gray-600">
                            <div><strong>Type :</strong> {{ remiseSelectionnee?.libelle || 'Non défini' }}</div>
                            <div><strong>Motif :</strong> {{ motifSelectionne?.icone || '' }} {{ motifSelectionne?.libelle || 'Non défini' }}</div>
                            <div><strong>Justification :</strong> {{ getMotifDescription(motifSelectionne) || 'Aucune description' }}</div>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border p-4">
                    <h3 class="mb-3 text-lg font-semibold">📦 Articles du Proforma</h3>
                    <table class="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b bg-gray-100">
                                <th class="border p-2">#</th>
                                <th class="border p-2">Article</th>
                                <th class="border p-2">Quantité</th>
                                <th class="border p-2">Unité</th>
                                <th class="border p-2">Prix Unitaire {{ facturationTTC ? 'TTC' : 'HT' }}</th>
                                <th class="border p-2">Montant HT</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(art, i) in recapitulatif.articles" :key="i" class="border-b hover:bg-gray-50">
                                <td class="border p-2">{{ i + 1 }}</td>
                                <td class="border p-2">{{ art.nom }}</td>
                                <td class="border p-2 text-center">
                                    {{ art.quantite }} {{ (art.prix_pour || 'pack') === 'pack' ? 'pack' : 'pièce' }}{{ art.quantite > 1 ? 's' : '' }}
                                </td>
                                <td class="border p-2 text-center">{{ art.unite || '-' }}</td>
                                <td class="border p-2 text-right">{{ formaterPrix(art.prix_vente_ht) }} FCFA</td>
                                <td class="border p-2 text-right">{{ formaterPrix(calculerMontantHTLigne(art)) }} FCFA</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex justify-end gap-4 border-t pt-4">
                    <button @click="showRecapModal = false" class="rounded bg-gray-200 px-4 py-2 text-gray-800 hover:bg-gray-300">Annuler</button>
                    <button @click="confirmerFacture" class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">
                        ✅ {{ modeEdition ? 'Mettre à jour' : 'Créer le Proforma' }}
                    </button>
                </div>
            </div>
        </div>
        <!-- Fermeture de la div v-else -->
    </div>
</template>
<script setup>
import SalesDocumentFilledFields from '@/components/ui/SalesDocumentFilledFields.vue';
import { usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import axiosInstance from '../../lib/axios';
import { usePermissions } from '../../composables/usePermissions';

import {
    Boxes,
    Building,
    Calculator,
    Check,
    CreditCard,
    FileText,
    Plus,
    Printer,
    Search,
    Settings,
    Trash,
    User,
    UserCheck,
    Users,
} from 'lucide-vue-next';

// Récupérer les informations de l'utilisateur connecté via Inertia
const page = usePage();
const currentUser = computed(() => page.props.auth?.user);

// Permissions
const { isSuperAdmin, hasRole, initializeFromProps } = usePermissions();

// Initialiser les permissions depuis les props
if (currentUser.value) {
    initializeFromProps(currentUser.value);
}

// Computed pour récupérer l'agence_id de l'utilisateur connecté
const currentUserAgenceId = computed(() => {
    if (!currentUser.value?.authenticatable) {
        return null;
    }
    // Vérifier si le modèle authenticatable a un champ agence_id
    if (currentUser.value.authenticatable.agence_id) {
        return currentUser.value.authenticatable.agence_id;
    }
    return null;
});

// Computed properties pour gérer le commercial connecté
const isCurrentUserCommercial = computed(() => {
    return currentUser.value?.authenticatable_type === 'App\\Models\\Commercial';
});

// Computed pour déterminer si l'utilisateur peut choisir une agence
// Les super admins, superviseurs commerciaux et commerciaux peuvent choisir une agence
const canSelectAgence = computed(() => {
    if (isSuperAdmin.value) {
        return true;
    }
    // Vérifier si l'utilisateur est un commercial
    if (isCurrentUserCommercial.value) {
        return true;
    }
    // Vérifier si l'utilisateur a le rôle superviseur_commercial
    if (hasRole('superviseur_commercial')) {
        return true;
    }
    return false;
});

const currentCommercialId = computed(() => {
    return currentUser.value?.authenticatable_id || null;
});

const currentCommercialName = computed(() => {
    console.log('🔍 Debug currentUser:', currentUser.value);
    console.log('🔍 Debug isCurrentUserCommercial:', isCurrentUserCommercial.value);

    if (!isCurrentUserCommercial.value) {
        console.log("❌ L'utilisateur n'est pas un commercial");
        return '';
    }

    if (!currentUser.value?.authenticatable) {
        console.log('❌ Pas de données authenticatable, utilisation du nom de base');
        return currentUser.value?.name || 'Commercial';
    }

    const commercial = currentUser.value.authenticatable;
    const name = commercial.nom_complet || commercial.nom || currentUser.value.name || 'Commercial';
    console.log('✅ Nom du commercial trouvé:', name);
    return name;
});

// Nom de l'utilisateur connecté (pour tous les types d'utilisateurs)
const currentUserName = computed(() => {
    if (!currentUser.value) {
        return 'Utilisateur';
    }

    // Si c'est un commercial, utiliser son nom complet
    if (isCurrentUserCommercial.value && currentUser.value.authenticatable) {
        const commercial = currentUser.value.authenticatable;
        return commercial.nom_complet || commercial.nom || currentUser.value.name || 'Commercial';
    }

    // Si c'est un vendeur, utiliser son nom complet
    if (currentUser.value.authenticatable_type === 'App\\Models\\Vendeur' && currentUser.value.authenticatable) {
        const vendeur = currentUser.value.authenticatable;
        const prenom = vendeur.prenom || '';
        const nom = vendeur.nom || '';
        return (prenom + ' ' + nom).trim() || currentUser.value.name || 'Vendeur';
    }

    // Pour les autres types d'utilisateurs, utiliser le nom de base
    return currentUser.value.name || 'Utilisateur';
});

// Computed properties pour l'autocomplétion
const filteredAgences = computed(() => {
    if (!agenceRecherche.value || agenceRecherche.value.trim() === '') {
        // Si pas de recherche, retourner toutes les agences (limitées à 20 pour performance)
        return agences.value.slice(0, 20);
    }
    const searchTerm = agenceRecherche.value.toLowerCase().trim();
    const filtered = agences.value.filter((agence) => {
        const libelle = (agence.libelle || '').toLowerCase();
        const nom = (agence.nom || '').toLowerCase();
        const ville = (agence.ville || '').toLowerCase();
        const typeAgence = (agence.type_agence || '').toLowerCase();
        return libelle.includes(searchTerm) || nom.includes(searchTerm) || ville.includes(searchTerm) || typeAgence.includes(searchTerm);
    });
    return filtered;
});

const filteredCommerciaux = computed(() => {
    if (!commercialRecherche.value) return commerciaux.value;
    const searchTerm = commercialRecherche.value.toLowerCase();
    return commerciaux.value.filter((commercial) => (commercial.nom_complet || commercial.nom || '').toLowerCase().includes(searchTerm));
});

// Computed pour vérifier si le formulaire est valide
const formulaireValide = computed(() => {
    // Vérifier le client
    const clientValide =
        form.value.client_type === 'comptoir' ? form.value.client_detail && form.value.client_detail.trim() !== '' : form.value.client_id !== '';

    // Vérifier l'acheteur
    const acheteurValide = form.value.acheteur && form.value.acheteur.trim() !== '';

    // Vérifier l'agence
    const agenceValide = form.value.agence_id && form.value.agence_id !== '';

    // Vérifier qu'il y a au moins un article valide
    const articlesValides =
        form.value.articles.length > 0 &&
        form.value.articles.every((article) => {
            return article.nom && article.nom.trim() !== '' && article.quantite > 0 && article.prix_vente_ht > 0;
        });

    // Pour un Proforma, le mode de paiement n'est pas requis car il sera défini lors de la validation
    // Vérifier la remise si activée
    const remiseValide = !form.value.remise_active || (form.value.remise_id && form.value.motif_remise_id);

    return clientValide && acheteurValide && agenceValide && articlesValides && remiseValide;
});

const filteredClients = computed(() => {
    if (!clientRecherche.value) return clients.value;
    const searchTerm = clientRecherche.value.toLowerCase();
    return clients.value.filter(
        (client) =>
            (client.nom || '').toLowerCase().includes(searchTerm) ||
            (client.ville || '').toLowerCase().includes(searchTerm) ||
            (client.type_client || '').toLowerCase().includes(searchTerm) ||
            (client.telephone || '').toLowerCase().includes(searchTerm),
    );
});

const props = defineProps({
    proformaId: { type: [String, Number], default: null },
});
const emit = defineEmits(['fermer', 'updated', 'saved', 'cancel']);

// Récupérer l'ID du proforma depuis l'URL (paramètre de requête)
const urlParams = new URLSearchParams(window.location.search);
const proformaId = ref(props.proformaId || urlParams.get('id') || null);
const modeEdition = ref(!!proformaId.value);

const clients = ref([]); // vide au départ
const commerciaux = ref([]); // liste des commerciaux
const vendeurs = ref([]); // liste des vendeurs
const modesPaiement = ref([]); // liste des modes de paiement
const agences = ref([]); // liste des agences
const remises = ref([]); // liste des remises
const motifsRemise = ref([]); // liste des motifs de remise

// S'assurer que les tableaux sont toujours des tableaux valides
const ensureArray = (value) => {
    return Array.isArray(value) ? value : [];
};

// Liste des articles récupérés à la montée du composant
const tousLesArticles = ref([]);

// Options de recherche d'articles
const agenceRecherche = ref('');
const agenceSelectionnee = ref(null); // Agence sélectionnée
const showAgenceSuggestions = ref(false);

// Options de recherche de commercial
const commercialRecherche = ref('');
const commercialSelectionne = ref(null); // Commercial sélectionné
const showCommercialSuggestions = ref(false);

// Options de recherche de client
const clientRecherche = ref('');
const clientSelectionne = ref(null); // Client sélectionné
const showClientSuggestions = ref(false);

// Fonction pour générer le Numéro du proforma
function genererNumeroBonCommande(agenceId = null, villeId = null) {
    const now = new Date();

    // Format: PR + id ville (2) + code agence (2) + année (2) + MM JJ HH MM SS
    const prefix = 'PR';

    // ID ville (2 caractères)
    const villeIdStr = villeId ? villeId.toString().padStart(2, '0') : '00';

    // Code agence (2 caractères)
    const codeAgence = agenceId ? agenceId.toString().padStart(2, '0') : '00';

    // Année (2 caractères)
    const annee = now.getFullYear().toString().slice(-2);

    // Date et heure: MM JJ HH MM SS
    const mois = (now.getMonth() + 1).toString().padStart(2, '0');
    const jour = now.getDate().toString().padStart(2, '0');
    const heure = now.getHours().toString().padStart(2, '0');
    const minute = now.getMinutes().toString().padStart(2, '0');
    const seconde = now.getSeconds().toString().padStart(2, '0');

    return prefix + villeIdStr + codeAgence + annee + mois + jour + heure + minute + seconde;
}

// Génération du Numéro du proforma
const numeroFacture = ref(genererNumeroBonCommande());
const dateActuelle = ref(
    new Date().toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    }),
);

const showRecapModal = ref(false);
const recapitulatif = ref(null);
const isLoading = ref(true);

// Computed pour filtrer les vendeurs par agence
const vendeursFiltres = computed(() => {
    if (!form.value.agence_id) {
        return [];
    }
    const vendeursArray = ensureArray(vendeurs.value);
    return vendeursArray.filter((vendeur) => vendeur && vendeur.agence_id === form.value.agence_id);
});

// Fonction pour recharger les données
async function rechargerDonnees() {
    isLoading.value = true;
    try {
        console.log('Début du chargement des données...');

        // Charger les données une par une pour identifier le problème
        try {
            const clientsRes = await axiosInstance.get('/api/proformas/clients');
            clients.value = Array.isArray(clientsRes.data) ? clientsRes.data : [];
            console.log('Clients chargés:', clients.value.length);
            console.log('Premier client:', clients.value[0]);
        } catch (error) {
            console.error('Erreur lors du chargement des clients:', error);
            clients.value = [];
        }

        try {
            const commerciauxRes = await axiosInstance.get('/api/proformas/commerciaux');
            commerciaux.value = Array.isArray(commerciauxRes.data) ? commerciauxRes.data : [];
            console.log('Commerciaux chargés:', commerciaux.value.length);
        } catch (error) {
            console.error('Erreur lors du chargement des commerciaux:', error);
            commerciaux.value = [];
        }

        try {
            const vendeursRes = await axiosInstance.get('/api/proformas/vendeurs');
            vendeurs.value = Array.isArray(vendeursRes.data) ? vendeursRes.data : [];
            console.log('Vendeurs chargés:', vendeurs.value.length);
        } catch (error) {
            console.error('Erreur lors du chargement des vendeurs:', error);
            vendeurs.value = [];
        }

        try {
            const modesPaiementRes = await axiosInstance.get('/api/proformas/modes-paiement');
            modesPaiement.value = Array.isArray(modesPaiementRes.data) ? modesPaiementRes.data : [];
            console.log('Modes de paiement chargés:', modesPaiement.value.length);
        } catch (error) {
            console.error('Erreur lors du chargement des modes de paiement:', error);
            modesPaiement.value = [];
        }

        try {
            const agencesRes = await axiosInstance.get('/api/proformas/agences');

            // Gérer différents formats de réponse
            let agencesData = [];
            if (Array.isArray(agencesRes.data)) {
                agencesData = agencesRes.data;
            } else if (agencesRes.data && Array.isArray(agencesRes.data.data)) {
                // Si c'est une réponse paginée
                agencesData = agencesRes.data.data;
            } else if (agencesRes.data && typeof agencesRes.data === 'object') {
                // Si c'est un objet, essayer de le convertir en tableau
                agencesData = Object.values(agencesRes.data);
            }

            agences.value = agencesData;
            console.log('✅ Agences/Dépôts/Entrepôts chargés:', agences.value.length);
        } catch (error) {
            console.error('❌ Erreur lors du chargement des agences:', error);
            console.error("❌ Détails de l'erreur:", error.response?.data || error.message);
            agences.value = [];
        }

        try {
            const remisesRes = await axiosInstance.get('/remises/actifs');
            remises.value = Array.isArray(remisesRes.data) ? remisesRes.data : [];
            console.log('Remises chargées:', remises.value.length);
        } catch (error) {
            console.error('Erreur lors du chargement des remises:', error);
            remises.value = [];
        }

        try {
            const motifsRes = await axiosInstance.get('/motifs-remise/actifs');
            motifsRemise.value = Array.isArray(motifsRes.data) ? motifsRes.data : [];
            console.log('Motifs de remise chargés:', motifsRemise.value.length);
            // Debug: afficher le premier motif pour vérifier la structure
            if (motifsRemise.value.length > 0) {
                console.log('Premier motif:', motifsRemise.value[0]);
            }
        } catch (error) {
            console.error('Erreur lors du chargement des motifs de remise:', error);
            motifsRemise.value = [];
        }

        // Les articles seront chargés quand une agence sera sélectionnée
        tousLesArticles.value = [];

        console.log('Chargement des données terminé');
    } catch (error) {
        console.error('Erreur générale lors du rechargement des données :', error);
        // En cas d'erreur, s'assurer que les tableaux restent des tableaux vides
        tousLesArticles.value = [];
        clients.value = [];
        commerciaux.value = [];
        vendeurs.value = [];
        modesPaiement.value = [];
        agences.value = [];
        remises.value = [];
        motifsRemise.value = [];
    } finally {
        isLoading.value = false;
    }
}

// Fonction pour charger les articles d'une agence spécifique
async function chargerArticlesParAgence(agenceId) {
    if (!agenceId) {
        console.log('⚠️ Aucune agence spécifiée');
        tousLesArticles.value = [];
        return;
    }

    try {
        console.log(`🏢 Chargement des articles pour l'agence ${agenceId}...`);
        const response = await axiosInstance.get(`/stock-par-agence/${agenceId}/articles`);
        tousLesArticles.value = Array.isArray(response.data) ? response.data : [];
        console.log(`✅ ${tousLesArticles.value.length} articles chargés pour l'agence ${agenceId}`);

        if (tousLesArticles.value.length > 0) {
            console.log("📋 Exemple d'article:", tousLesArticles.value[0]);
        }
    } catch (error) {
        console.error(`❌ Erreur lors du chargement des articles:`, error);
        tousLesArticles.value = [];

        if (window.$toast) {
            window.$toast.error("Erreur lors du chargement des articles de l'agence");
        }
    }
}

// Fonction pour récupérer le nom de l'agence
function getAgenceName(agenceId) {
    if (!agenceId) return null;
    const agence = agences.value.find((a) => a.id === agenceId);
    return agence ? agence.libelle : null;
}

// Fonctions helper pour les types d'agences
function getIconeTypeAgence(type) {
    const icones = {
        agence: '🏢',
        depot: '📦',
        entrepot: '🏭',
    };
    return icones[type?.toLowerCase()] || '🏢';
}

function getLibelleTypeAgence(type) {
    const labels = {
        agence: 'Agence',
        depot: 'Dépôt',
        entrepot: 'Entrepôt',
    };
    return labels[type?.toLowerCase()] || 'Agence';
}

// Fonctions pour masquer les suggestions avec délai
function hideAgenceSuggestions() {
    setTimeout(() => {
        showAgenceSuggestions.value = false;
    }, 200);
}

function hideCommercialSuggestions() {
    setTimeout(() => {
        showCommercialSuggestions.value = false;
    }, 200);
}

function hideClientSuggestions() {
    setTimeout(() => {
        showClientSuggestions.value = false;
    }, 200);
}

// Fonction pour sélectionner une agence depuis les suggestions
async function selectAgence(agence) {
    agenceRecherche.value = agence.libelle || agence.nom;
    agenceSelectionnee.value = agence; // Stocker l'agence complète
    form.value.agence_id = agence.id; // Mettre l'ID de l'agence sélectionnée
    showAgenceSuggestions.value = false;

    console.log('✅ Agence sélectionnée:', agence.libelle || agence.nom, 'ID:', agence.id);
    console.log('🏙️ ID de la ville:', agence.ville_id);

    // Générer le Numéro du proforma avec l'agence et sa ville
    // Le code inclut : PR + ville_id (2) + agence_id (2) + année (2) + MM JJ HH MM SS
    numeroFacture.value = genererNumeroBonCommande(agence.id, agence.ville_id);
    console.log('📄 Numéro du proforma généré:', numeroFacture.value, 'avec agence_id:', agence.id, 'et ville_id:', agence.ville_id);

    // Charger les articles de cette agence
    await chargerArticlesParAgence(agence.id);

    if (window.$toast) {
        window.$toast.success(`Agence "${agence.libelle || agence.nom}" sélectionnée`);
    }
}

// Fonction pour réinitialiser la sélection d'agence
function clearAgenceSelection() {
    // Si l'utilisateur ne peut pas sélectionner d'agence, ne pas permettre la réinitialisation
    if (!canSelectAgence.value) {
        return;
    }

    agenceRecherche.value = '';
    agenceSelectionnee.value = null;
    form.value.agence_id = 'INCONNU';
    form.value.articles = [];
    tousLesArticles.value = [];

    console.log("🔄 Sélection d'agence réinitialisée");
}

// Fonction pour gérer la saisie de l'agence
function onAgenceRechercheInput() {
    // Si l'utilisateur ne peut pas sélectionner d'agence, ne pas permettre la modification
    if (!canSelectAgence.value) {
        return;
    }

    // Afficher les suggestions quand l'utilisateur tape
    if (agenceRecherche.value && agenceRecherche.value.length > 0) {
        showAgenceSuggestions.value = true;
    }

    // Réinitialiser la sélection si l'utilisateur modifie le texte
    if (agenceSelectionnee.value) {
        const nomAgenceSelectionnee = agenceSelectionnee.value.libelle || agenceSelectionnee.value.nom;
        if (agenceRecherche.value !== nomAgenceSelectionnee) {
            agenceSelectionnee.value = null;
            form.value.agence_id = 'INCONNU';
            form.value.articles = [];
            tousLesArticles.value = [];
        }
    }

    // Debug
    console.log('🔍 Recherche agence:', agenceRecherche.value);
    console.log('📊 Agences filtrées:', filteredAgences.value.length);
    console.log('📊 Total agences:', agences.value.length);
}

// Fonction pour sélectionner un commercial depuis les suggestions
function selectCommercial(commercial) {
    commercialRecherche.value = commercial.nom_complet || commercial.nom;
    commercialSelectionne.value = commercial;
    form.value.commercial_id = commercial.id;
    showCommercialSuggestions.value = false;

    console.log('✅ Commercial sélectionné:', commercial.nom_complet || commercial.nom, 'ID:', commercial.id);
}

// Fonction pour réinitialiser la sélection de commercial
function clearCommercialSelection() {
    commercialRecherche.value = '';
    commercialSelectionne.value = null;
    form.value.commercial_id = '';

    console.log('🔄 Sélection de commercial réinitialisée');
}

// Fonction pour gérer la saisie du commercial
function onCommercialRechercheInput() {
    // Réinitialiser la sélection si l'utilisateur modifie le texte
    if (commercialSelectionne.value) {
        const nomCommercialSelectionne = commercialSelectionne.value.nom_complet || commercialSelectionne.value.nom;
        if (commercialRecherche.value !== nomCommercialSelectionne) {
            commercialSelectionne.value = null;
            form.value.commercial_id = '';
        }
    }
}

// Fonction pour sélectionner un client depuis les suggestions
function selectClient(client) {
    clientRecherche.value = client.nom;
    clientSelectionne.value = client;
    form.value.client_id = client.id;
    showClientSuggestions.value = false;

    console.log('✅ Client sélectionné:', client.nom, 'ID:', client.id);

    // Appeler la fonction onClientChange pour appliquer la TVA et le précompte
    onClientChange();
}

// Fonction pour réinitialiser la sélection de client
function clearClientSelection() {
    clientRecherche.value = '';
    clientSelectionne.value = null;
    form.value.client_id = '';
    form.value.tva_global = 0;
    form.value.precompte_global = 0;

    console.log('🔄 Sélection de client réinitialisée');
}

// Fonction pour gérer la saisie du client
function onClientRechercheInput() {
    // Réinitialiser la sélection si l'utilisateur modifie le texte
    if (clientSelectionne.value) {
        const nomClientSelectionne = clientSelectionne.value.nom;
        if (clientRecherche.value !== nomClientSelectionne) {
            clientSelectionne.value = null;
            form.value.client_id = '';
            form.value.tva_global = 0;
            form.value.precompte_global = 0;
        }
    }
}

// Paramètre de facturation TTC
const facturationTTC = ref(false);

// Charger le paramètre de facturation
const chargerParametreFacturation = async () => {
    try {
        const response = await axiosInstance.get('/api/parametres-facturation');
        if (response.data.success && response.data.data) {
            facturationTTC.value = response.data.data.facturation_ttc || false;
        }
    } catch (error) {
        console.error('Erreur lors du chargement du paramètre de facturation:', error);
        facturationTTC.value = false; // Par défaut, mode HT
    }
};

// Déclaration du formulaire (doit être avant onMounted)
const form = ref({
    client_type: 'client',
    client_id: '',
    client_detail: '',
    agence_id: 'INCONNU', // Valeur par défaut pour agence
    commercial_id: '',
    acheteur: '',
    vendeur_id: '', // ID du vendeur sélectionné
    vendeur: '', // Nom du vendeur pour affichage
    remise_active: false, // Nouveau champ pour activer la remise
    remise_id: '', // ID de la remise sélectionnée
    motif_remise_id: '', // ID du motif de remise sélectionné
    remise_global: 0, // Gardé pour compatibilité
    escompte_global: 0,
    tva_global: 0,
    precompte_global: 0, // Précompte du client
    mode_paiement: 'APRES_VALIDATION', // Valeur par défaut pour proforma
    acompte: 0, // Acompte à définir lors de la validation
    commentaire: '',
    articles: [],
});

onMounted(async () => {
    await chargerParametreFacturation();
    await rechargerDonnees();

    // Pré-remplir le commercial si l'utilisateur connecté est un commercial
    if (isCurrentUserCommercial.value && currentCommercialId.value) {
        // Trouver le commercial dans la liste
        const commercial = commerciaux.value.find((c) => c.id === currentCommercialId.value);
        if (commercial) {
            commercialRecherche.value = commercial.nom_complet || commercial.nom;
            commercialSelectionne.value = commercial;
            form.value.commercial_id = commercial.id;
            console.log('✅ Commercial pré-rempli automatiquement:', commercial.nom_complet || commercial.nom);
        }
    } else {
        console.log('ℹ️ Utilisateur non-commercial, le champ commercial est optionnel');
        form.value.commercial_id = ''; // Laisser vide pour sélection manuelle
    }

    // Pré-remplir l'agence si l'utilisateur a une agence assignée et ne peut pas choisir
    // Si l'utilisateur peut choisir (commercial, superviseur, super admin), on ne pré-remplit pas automatiquement
    if (!canSelectAgence.value && currentUserAgenceId.value) {
        // Trouver l'agence dans la liste
        const agence = agences.value.find((a) => a.id === currentUserAgenceId.value);
        if (agence) {
            // Utiliser la fonction selectAgence pour pré-remplir correctement
            await selectAgence(agence);
            console.log('✅ Agence pré-remplie automatiquement:', agence.libelle || agence.nom);
        } else {
            console.log('⚠️ Agence de l\'utilisateur non trouvée dans la liste des agences disponibles');
        }
    } else if (canSelectAgence.value) {
        console.log('ℹ️ Utilisateur peut choisir une agence, sélection manuelle');
    } else {
        console.log('⚠️ Utilisateur sans agence, sélection manuelle requise');
    }

    // Les articles seront chargés quand l'utilisateur sélectionnera une agence

    // Si on est en mode édition, charger les données du proforma
    if (modeEdition.value && proformaId.value) {
        await chargerProforma(proformaId.value);
    }
});

function addArticle() {
    form.value.articles.push({
        nom: '',
        quantite: 1,
        unite: '',
        type_prix: '',
        prix_pour: 'piece', // 'piece' ou 'pack' - précise pour quoi est le prix
        multiplicateur: 1,
        prix_vente_ht: 0,
        // Prix disponibles
        prix_grossiste: 0,
        prix_detaillant: 0,
        prix_relationnel: 0,
        prix_passager: 0,
        prix_supermarche: 0,
        prix_caviste: 0,
        prix_special: 0,
        // Prix personnalisé
        prix_personnalise_type: 'pack', // Par défaut : pack
        prix_personnalise_saisi: 0,
        stock_actuel: undefined,
        type: undefined, // Type d'article (service, marchandise, etc.)
        suggestions: [],
    });
}

function removeArticle(index) {
    form.value.articles.splice(index, 1);
}

function chercherArticles(query, ligne) {
    if (!query) {
        ligne.suggestions = [];
        return;
    }

    console.log('🔍 Recherche articles avec query:', query);
    console.log('📦 tousLesArticles.value:', tousLesArticles.value);
    console.log("📊 Nombre d'articles disponibles:", tousLesArticles.value?.length);

    // Filtrer les articles déjà sélectionnés dans d'autres lignes
    const articlesDejaSelectionnes = form.value.articles
        .filter((art, idx) => idx !== form.value.articles.indexOf(ligne) && art.nom)
        .map((art) => art.nom);

    const articlesArray = ensureArray(tousLesArticles.value);
    ligne.suggestions = articlesArray.filter(
        (article) =>
            article && article.nom && article.nom.toLowerCase().includes(query.toLowerCase()) && !articlesDejaSelectionnes.includes(article.nom),
    );

    console.log('✅ Suggestions trouvées:', ligne.suggestions.length);
}

function masquerSuggestions(ligne) {
    setTimeout(() => {
        ligne.suggestions = [];
    }, 200);
}

// Fonction pour formater les prix
function formaterPrix(prix) {
    if (prix === null || prix === undefined || isNaN(prix)) {
        return '0';
    }
    return Math.round(prix)
        .toLocaleString('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0,
        })
        .replace(/\s/g, '.');
}

// Fonction pour vérifier le stock
// Fonction pour vérifier le stock (ignorer pour les services)
function verifierStock(ligne) {
    // Les services n'ont pas de stock, donc pas de vérification nécessaire
    if (ligne.type === 'service') {
        return;
    }
    if (ligne.stock_actuel !== undefined && ligne.quantite > ligne.stock_actuel) {
        ligne.quantite = ligne.stock_actuel;
    }
}

function choisirArticle(index, article) {
    if (!article) return;

    const ligne = form.value.articles[index];
    
    // Stocker le type d'article (important pour les services)
    ligne.type = article.type || 'marchandise';

    // Pour les services, pas de vérification de stock
    // Pour les autres articles, vérifier le stock
    if (ligne.type !== 'service') {
        // Bloquer l'ajout si le stock est insuffisant
        if (!article.stock_actuel || article.stock_actuel <= 0) {
            if (window.$toast) {
                window.$toast.error(`❌ Article "${article.nom}" non disponible dans cette agence (Stock: 0)`);
            } else {
                alert(`❌ Article "${article.nom}" non disponible dans cette agence (Stock: 0)`);
            }
            return;
        }
    }

    ligne.nom = article.nom || '';
    ligne.unite = article.unite || '';
    ligne.type_prix = '';
    ligne.prix_pour = ligne.type === 'service' ? 'piece' : 'pack';
    ligne.multiplicateur = ligne.type === 'service' ? 1 : 0;
    ligne.prix_vente_ht = article.prix_vente_ht || 0;

    // Pour les services, stock_actuel est null/undefined
    // Pour les autres articles, utiliser le stock réel
    ligne.stock_actuel = article.stock_actuel !== null && article.stock_actuel !== undefined ? article.stock_actuel : (ligne.type === 'service' ? null : 0);
    ligne.stocks_par_agence = article.stocks_par_agence || []; // Copier les détails des stocks par agence

    // Copier tous les types de prix de l'article
    ligne.prix_achat = article.prix_achat || 0;
    ligne.prix_grossiste = article.prix_grossiste || 0;
    ligne.prix_detaillant = article.prix_detailant || 0;
    ligne.prix_relationnel = article.prix_relationnel || 0;
    ligne.prix_passager = article.prix_passager || 0;
    ligne.prix_supermarche = article.prix_supermarche || 0;
    ligne.prix_caviste = article.prix_caviste || 0;
    ligne.prix_special = article.prix_special || 0;

    // Initialiser les champs de prix personnalisé
    ligne.prix_personnalise_type = ligne.type === 'service' ? 'piece' : 'pack';
    ligne.prix_personnalise_saisi = 0;

    // Prix par défaut : grossiste > détaillant > 0
    ligne.prix_vente_ht = article.prix_grossiste || article.prix_detailant || 0;

    ligne.suggestions = [];

    console.log('📦 Article sélectionné:', article.nom);
    console.log('🔖 Type:', ligne.type);
    console.log('🏢 Stock disponible:', ligne.stock_actuel);
    console.log('💰 Article complet:', article);
    console.log('💰 Prix - Achat:', ligne.prix_achat, 'Grossiste:', ligne.prix_grossiste, 'Détaillant:', ligne.prix_detaillant);

    // Vérifier que la quantité ne dépasse pas le stock (uniquement pour les articles avec stock)
    if (ligne.type !== 'service' && ligne.stock_actuel !== null && ligne.stock_actuel !== undefined && ligne.quantite > ligne.stock_actuel) {
        ligne.quantite = ligne.stock_actuel;
    }

    // Message de confirmation
    if (window.$toast) {
        const messageStock = ligne.type === 'service' ? 'Service' : `Stock disponible: ${ligne.stock_actuel}`;
        window.$toast.success(`✓ Article "${article.nom}" ajouté (${messageStock})`);
    }
}

const onTypePrixChange = (ligne) => {
    // Si c'est un prix personnalisé, initialiser les valeurs par défaut
    if (ligne.type_prix === 'personnalise') {
        if (!ligne.prix_personnalise_type) {
            ligne.prix_personnalise_type = 'pack'; // Par défaut : pack
        }
        if (!ligne.prix_personnalise_saisi) {
            ligne.prix_personnalise_saisi = 0;
        }
        // Le prix_vente_ht sera calculé dans onPrixPersonnaliseChange
        return;
    }

    // Remplir automatiquement le champ de saisie selon le type de prix sélectionné
    const prixMap = {
        grossiste: ligne.prix_grossiste,
        detailant: ligne.prix_detaillant,
        relationnel: ligne.prix_relationnel,
        passager: ligne.prix_passager,
        supermarche: ligne.prix_supermarche,
        caviste: ligne.prix_caviste,
        special: ligne.prix_special,
    };

    if (ligne.type_prix && prixMap[ligne.type_prix]) {
        ligne.prix_vente_ht = prixMap[ligne.type_prix];
        ligne.prix_pour = ligne.type === 'service' ? 'piece' : 'pack';
        ligne.multiplicateur = ligne.type === 'service' ? 1 : 0;
        calculerTotaux();
    }
};

// Fonction pour gérer le changement de prix personnalisé
const onPrixPersonnaliseChange = (ligne) => {
    const prixSaisi = ligne.prix_personnalise_saisi || 0;
    const typePrix = ligne.type === 'service' ? 'piece' : (ligne.prix_personnalise_type || 'pack');

    // Utiliser le prix saisi tel quel (pas de multiplication par 24)
    // Le prix_vente_ht contient le prix unitaire selon ce que l'utilisateur a choisi
    ligne.prix_vente_ht = prixSaisi;
    
    // Mettre à jour prix_pour pour correspondre au choix de l'utilisateur
    ligne.prix_pour = typePrix === 'piece' ? 'piece' : 'pack';
    
    // Réinitialiser le multiplicateur selon le mode
    if (typePrix === 'piece') {
        ligne.multiplicateur = 1;
    } else {
        ligne.multiplicateur = 0; // Forcer la saisie en mode pack
    }

    console.log('💰 Prix personnalisé - Type:', typePrix, 'Prix saisi:', prixSaisi, 'Prix unitaire HT:', ligne.prix_vente_ht, 'Prix pour:', ligne.prix_pour);
    calculerTotaux();
};

// Fonction pour calculer la quantité en pièces selon le prix_pour et le multiplicateur
function getQuantiteEnPieces(ligne) {
    if (!ligne || ligne.type === 'service') {
        return 0;
    }
    const quantite = parseFloat(ligne.quantite) || 0;
    const prixPour = ligne.prix_pour || 'piece';
    
    // Le stock est toujours en pièces dans la base de données
    // Si prix_pour = 'piece', la quantité est déjà en pièces (multiplicateur = 1, ignoré)
    // Si prix_pour = 'pack', il faut multiplier par le multiplicateur pour obtenir les pièces
    if (prixPour === 'pack') {
        const multiplicateur = parseFloat(ligne.multiplicateur);
        // Si le multiplicateur n'est pas défini ou est 0 en mode pack, retourner 0 pour éviter les calculs erronés
        if (!multiplicateur || multiplicateur <= 0) {
            return 0;
        }
        return quantite * multiplicateur;
    }
    // prix_pour = 'piece', la quantité est déjà en pièces (multiplicateur toujours = 1)
    return quantite;
}

// Fonction pour formater un nombre
function formatNombre(nombre) {
    if (nombre === null || nombre === undefined || isNaN(nombre)) {
        return '0';
    }
    return parseFloat(nombre).toLocaleString('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    });
}

// Fonction pour gérer le changement de prix_pour
function onPrixPourChange(ligne) {
    if (ligne.type === 'service') {
        ligne.prix_pour = 'piece';
        ligne.multiplicateur = 1;
        calculerTotaux();
        return;
    }

    if (ligne.prix_pour === 'piece') {
        // Mode "Pièce" : mettre le multiplicateur à 1 et désactiver le champ
        ligne.multiplicateur = 1;
    } else if (ligne.prix_pour === 'pack') {
        // Mode "Pack" : mettre le multiplicateur à 0 pour forcer la saisie (éviter les oublis)
        ligne.multiplicateur = 0;
    }

    // Vérifier et ajuster la quantité si nécessaire (seulement si le multiplicateur est défini en mode pack)
    if (ligne.type !== 'service' && ligne.stock_actuel !== null && ligne.stock_actuel !== undefined) {
        const prixPour = ligne.prix_pour || 'piece';
        const multiplicateur = parseFloat(ligne.multiplicateur);

        if (prixPour === 'pack') {
            // Si on passe en pack, vérifier que le multiplicateur est défini
            if (!multiplicateur || multiplicateur <= 0) {
                // Le multiplicateur n'est pas encore défini, ne pas vérifier le stock pour l'instant
                // L'utilisateur doit d'abord saisir le multiplicateur
                calculerTotaux();
                return; // Sortir de la fonction, on vérifiera le stock quand le multiplicateur sera saisi
            }
            
            // Vérifier combien de packs complets on peut facturer
            const packsDisponibles = Math.floor(ligne.stock_actuel / multiplicateur);
            if (packsDisponibles === 0) {
                // Pas assez de stock pour un pack complet, passer en pièces
                ligne.prix_pour = 'piece';
                ligne.multiplicateur = 1;
                ligne.quantite = Math.min(ligne.quantite, ligne.stock_actuel);
                alert(
                    `⚠️ Stock insuffisant : Vous avez seulement ${ligne.stock_actuel} pièce(s) en stock. Impossible de facturer un pack complet (${multiplicateur} pièces/pack). Passage en mode "Pièce".`,
                );
            } else if (ligne.quantite > packsDisponibles) {
                // Réduire la quantité au nombre de packs disponibles
                ligne.quantite = packsDisponibles;
                alert(
                    `⚠️ Stock insuffisant : Vous pouvez facturer maximum ${packsDisponibles} pack(s) complet(s) (${packsDisponibles * multiplicateur} pièces sur ${ligne.stock_actuel} disponibles).`,
                );
            }
        } else {
            // Si c'est en pièces, s'assurer que la quantité ne dépasse pas le stock
            const quantiteEnPieces = getQuantiteEnPieces(ligne);
            if (quantiteEnPieces > ligne.stock_actuel) {
                ligne.quantite = ligne.stock_actuel;
            }
        }
    }
    calculerTotaux();
}

// Fonction pour gérer le changement de multiplicateur
function onMultiplicateurChange(ligne) {
    if (ligne.type === 'service') {
        ligne.prix_pour = 'piece';
        ligne.multiplicateur = 1;
        calculerTotaux();
        return;
    }

    // Si on est en mode "Pièce", forcer le multiplicateur à 1
    if (ligne.prix_pour === 'piece') {
        ligne.multiplicateur = 1;
        calculerTotaux();
        return;
    }
    
    // Vérifier que le multiplicateur est valide en mode "Pack"
    if (ligne.prix_pour === 'pack') {
        const multiplicateur = parseFloat(ligne.multiplicateur);
        if (!multiplicateur || multiplicateur <= 0) {
            // Multiplicateur invalide, ne pas continuer
            return;
        }
    }
    
    // Vérifier et ajuster la quantité si nécessaire
    if (ligne.type !== 'service' && ligne.stock_actuel !== null && ligne.stock_actuel !== undefined) {
        const quantiteEnPieces = getQuantiteEnPieces(ligne);
        if (quantiteEnPieces > ligne.stock_actuel) {
            // Ajuster la quantité selon le prix_pour
            const prixPour = ligne.prix_pour || 'piece';
            const multiplicateur = parseFloat(ligne.multiplicateur) || 1;
            
            if (prixPour === 'pack') {
                // Si c'est en packs, réduire à la quantité de packs disponibles
                const packsDisponibles = Math.floor(ligne.stock_actuel / multiplicateur);
                ligne.quantite = Math.max(0, packsDisponibles);
                if (packsDisponibles === 0) {
                    alert(
                        `⚠️ Stock insuffisant : Vous avez seulement ${ligne.stock_actuel} pièce(s) en stock. Impossible de facturer un pack complet (${multiplicateur} pièces/pack).`,
                    );
                }
            } else {
                // Si c'est en pièces, réduire directement
                ligne.quantite = Math.max(0, ligne.stock_actuel);
            }
        }
    }
    calculerTotaux();
}

// Fonction vide pour calculer les totaux (les totaux sont automatiquement calculés via computed properties)
function calculerTotaux() {
    // Les totaux sont automatiquement recalculés via les computed properties
    // Cette fonction existe pour maintenir la compatibilité avec les @change
}

const calculerTotalLigne = (ligne) => {
    const quantite = ligne.quantite || 0;
    const prixVente = ligne.prix_vente_ht || 0;

    // Calcul : Prix unitaire × Quantité
    // Le prix_vente_ht est le prix pour "prix_pour" (1 pièce ou 1 pack)
    // Le multiplicateur est uniquement informatif (conversion pack/pièce) et ne modifie pas le prix
    return quantite * prixVente;
};

// Fonction pour calculer le montant HT d'une ligne d'article
const calculerMontantHTLigne = (ligne) => {
    const quantite = ligne.quantite || 0;
    const prixVente = ligne.prix_vente_ht || 0;
    const totalTTCBrut = quantite * prixVente;

    if (facturationTTC.value) {
        // Mode TTC : calculer le HT à partir du TTC
        // En mode TTC, le TTC inclut HT + TVA + Précompte
        // Donc : HT = TTC / (1 + tauxTVA + tauxPrecompte)
        const tauxTVA = (form.value.tva_global || 0) / 100;
        const tauxPrecompte = (form.value.precompte_global || 0) / 100;
        const tauxTotal = 1 + tauxTVA + tauxPrecompte;

        if (tauxTotal > 1) {
            return totalTTCBrut / tauxTotal;
        } else {
            return totalTTCBrut;
        }
    } else {
        // Mode HT : le montant est déjà HT
        return totalTTCBrut;
    }
};

// Calcul du total brut selon le mode de facturation
const calculTotalBrut = computed(() => {
    return form.value.articles.reduce((total, art) => {
        return total + calculerTotalLigne(art);
    }, 0);
});

const calculRemise = computed(() => {
    return (calculTotalBrut.value * (form.value.remise_global || 0)) / 100;
});

const calculEscompte = computed(() => {
    const baseApresRemise = calculTotalBrut.value - calculRemise.value;
    return (baseApresRemise * (form.value.escompte_global || 0)) / 100;
});

// Calcul selon le mode de facturation (HT ou TTC)
const calculTotalHT = computed(() => {
    if (facturationTTC.value) {
        // Mode TTC : le total brut est TTC, on calcule le HT
        const totalTTCBrut = calculTotalBrut.value;
        // Appliquer remise et escompte sur le TTC
        const remiseTTC = (totalTTCBrut * (form.value.remise_global || 0)) / 100;
        const baseApresRemiseTTC = totalTTCBrut - remiseTTC;
        const escompteTTC = (baseApresRemiseTTC * (form.value.escompte_global || 0)) / 100;
        const totalTTCNet = baseApresRemiseTTC + escompteTTC;
        
        // Calculer le HT à partir du TTC net
        // En mode TTC, le TTC inclut HT + TVA + Précompte
        // Donc : TTC = HT * (1 + tauxTVA + tauxPrecompte)
        // Donc : HT = TTC / (1 + tauxTVA + tauxPrecompte)
        const tauxTVA = (form.value.tva_global || 0) / 100;
        const tauxPrecompte = (form.value.precompte_global || 0) / 100;
        const tauxTotal = 1 + tauxTVA + tauxPrecompte;
        
        if (tauxTotal > 1) {
            return totalTTCNet / tauxTotal;
        } else {
            return totalTTCNet;
        }
    } else {
        // Mode HT : le total brut est HT (comportement actuel)
        return calculTotalBrut.value - calculRemise.value + calculEscompte.value;
    }
});

const calculTVA = computed(() => {
    return (calculTotalHT.value * (form.value.tva_global || 0)) / 100;
});

const calculPrecompte = computed(() => {
    return (calculTotalHT.value * (form.value.precompte_global || 0)) / 100;
});

const calculTTC = computed(() => {
    if (facturationTTC.value) {
        // Mode TTC : le total brut est déjà TTC (inclut HT + TVA + Précompte)
        // On applique remise et escompte sur le TTC
        const totalTTCBrut = calculTotalBrut.value;
        const totalTTCNet = totalTTCBrut - calculRemise.value + calculEscompte.value;
        // En mode TTC, le prix saisi est déjà TTC complet (inclut précompte), donc on retourne directement le TTC net
        return totalTTCNet;
    } else {
        // Mode HT : on ajoute TVA et précompte
        return calculTotalHT.value + calculTVA.value + calculPrecompte.value;
    }
});

const calculSolde = computed(() => calculTTC.value - (form.value.acompte || 0));

// Computed property pour le taux de TVA formaté
const tauxTvaFormate = computed(() => {
    if (!form.value.tva_global) return '0';
    return form.value.tva_global.toString();
});

// Fonction pour gérer le changement de client
function onClientChange() {
    // Ne s'applique que pour les clients enregistrés
    if (form.value.client_type === 'client' && form.value.client_id && clientSelectionne.value) {
        // Appliquer automatiquement la TVA du client
        const client = clientSelectionne.value;

        // Gérer le cas où taux_tva est un objet ou une valeur simple
        if (typeof client.taux_tva === 'object' && client.taux_tva !== null) {
            // Si c'est un objet, extraire le taux
            form.value.tva_global = parseFloat(client.taux_tva.taux_tva) || 0;
        } else {
            // Si c'est une valeur simple
            form.value.tva_global = parseFloat(client.taux_tva) || 0;
        }

        // Gérer le cas où taux_precompte est un objet ou une valeur simple
        if (typeof client.taux_precompte === 'object' && client.taux_precompte !== null) {
            // Si c'est un objet, extraire le taux
            form.value.precompte_global = parseFloat(client.taux_precompte.taux_precompte) || 0;
        } else {
            // Si c'est une valeur simple
            form.value.precompte_global = parseFloat(client.taux_precompte) || 0;
        }
    } else if (form.value.client_type === 'comptoir') {
        // Pour les clients comptoir, ne pas modifier la TVA et précompte (saisie manuelle)
        // La TVA et le précompte restent inchangés
    } else {
        // Réinitialiser la TVA et le précompte si aucun client n'est sélectionné
        form.value.tva_global = 0;
        form.value.precompte_global = 0;
    }
}

// Fonction pour gérer le changement de type de client
function onClientTypeChange() {
    // Réinitialiser la sélection du client et la TVA
    form.value.client_id = '';
    form.value.client_detail = '';

    // Réinitialiser les variables de recherche
    clientRecherche.value = '';
    clientSelectionne.value = null;

    // Réinitialiser la TVA selon le type de client
    if (form.value.client_type === 'comptoir') {
        // Pour les clients comptoir, laisser la TVA à 0 pour permettre la saisie manuelle
        form.value.tva_global = 0;
    } else {
        // Pour les clients enregistrés, réinitialiser la TVA
        form.value.tva_global = 0;
    }
}

// Computed properties pour les remises
const remiseSelectionnee = computed(() => {
    if (!form.value.remise_id) return null;
    return remises.value.find((r) => r.id === form.value.remise_id);
});

const motifSelectionne = computed(() => {
    if (!form.value.motif_remise_id) return null;
    return motifsRemise.value.find((m) => m.id === form.value.motif_remise_id);
});

// Computed properties pour formater les prix
const totalHTFormate = computed(() => formaterPrix(calculTotalHT.value));
const totalTVAFormate = computed(() => formaterPrix(calculTVA.value));
const totalPrecompteFormate = computed(() => formaterPrix(calculPrecompte.value));
const totalTTCFormate = computed(() => formaterPrix(calculTTC.value));
const soldeFormate = computed(() => formaterPrix(calculSolde.value));

function ouvrirRecapitulatif() {
    // Validation des champs obligatoires
    const erreurs = [];

    // Vérifier le type de client et les champs associés
    if (form.value.client_type === 'client' && !form.value.client_id) {
        erreurs.push('Veuillez sélectionner un client');
    } else if (form.value.client_type === 'comptoir' && !form.value.client_detail.trim()) {
        erreurs.push('Veuillez saisir les détails du client comptoir');
    }

    // Debug: afficher les valeurs pour vérification
    console.log('Validation - Client type:', form.value.client_type);
    console.log('Validation - Client ID:', form.value.client_id);
    console.log('Validation - Client detail:', form.value.client_detail);
    console.log('Validation - Client detail trimmed:', form.value.client_detail.trim());

    // Le commercial est maintenant optionnel, pas de validation requise

    // Vérifier l'agence
    if (!form.value.agence_id) {
        erreurs.push('Veuillez sélectionner une agence');
    }

    // Vérifier l'acheteur
    if (!form.value.acheteur.trim()) {
        erreurs.push("Veuillez saisir le nom de l'acheteur");
    }

    // Vérifier le vendeur
    // if (!form.value.vendeur_id) {
    //     erreurs.push('Veuillez sélectionner un vendeur');
    // }

    // Pour un Proforma, le mode de paiement n'est pas requis car il sera défini lors de la validation
    // form.value.mode_paiement sera automatiquement défini à "APRES VALIDATION"

    // Vérifier la remise si activée
    if (form.value.remise_active) {
        if (!form.value.remise_id) {
            erreurs.push('Veuillez sélectionner un type de remise');
        }
        if (!form.value.motif_remise_id) {
            erreurs.push('Veuillez sélectionner un motif de remise');
        }
        // La justification est automatiquement remplie avec la description du motif
    }

    // Vérifier qu'il y a au moins un article
    if (form.value.articles.length === 0) {
        erreurs.push('Veuillez ajouter au moins un article');
    }

    // Vérifier que tous les articles ont un nom
    const articlesSansNom = form.value.articles.filter((art) => !art.nom.trim());
    if (articlesSansNom.length > 0) {
        erreurs.push('Tous les articles doivent avoir un nom');
    }

    // Afficher les erreurs s'il y en a
    if (erreurs.length > 0) {
        alert('Erreurs de validation du Proforma :\n' + erreurs.join('\n'));
        return;
    }

    // Pour un Proforma, on ne vérifie pas le stock car il sera vérifié lors de la validation
    // Le Proforma est juste un devis en attente de confirmation

    recapitulatif.value = {
        client:
            form.value.client_type === 'comptoir'
                ? `Client Comptoir - ${form.value.client_detail}`
                : clients.value.find((c) => c?.id === form.value.client_id)?.nom || 'Non défini',
        agence: agences.value.find((a) => a?.id === form.value.agence_id)?.libelle || 'Non défini',
        commercial: form.value.commercial_id
            ? commerciaux.value.find((c) => c?.id === form.value.commercial_id)?.nom_complet ||
              commerciaux.value.find((c) => c?.id === form.value.commercial_id)?.nom ||
              'Non défini'
            : 'Aucun',
        acheteur: form.value.acheteur,
        vendeur: (() => {
            const vendeur = vendeurs.value.find((v) => v?.id === form.value.vendeur_id);
            return vendeur ? (vendeur.prenom || '') + ' ' + (vendeur.nom || '') : 'Non défini';
        })(),
        totalHT: totalHTFormate.value,
        tva: totalTVAFormate.value,
        ttc: totalTTCFormate.value,
        acompte: formaterPrix(form.value.acompte || 0),
        solde: soldeFormate.value,
        articles: form.value.articles,
        paiement: 'APRES VALIDATION',
    };
    showRecapModal.value = true;
}

function resetForm() {
    form.value = {
        client_type: 'client',
        client_id: '',
        client_detail: '',
        agence_id: '',
        commercial_id: '',
        acheteur: '',
        vendeur_id: '',
        vendeur: '',
        remise_active: false,
        remise_id: '',
        motif_remise_id: '',
        remise_global: 0,
        escompte_global: 0,
        tva_global: 0,
        precompte_global: 0,
        mode_paiement: 'APRES_VALIDATION', // Maintenir la valeur par défaut pour proforma
        acompte: 0, // Acompte à définir lors de la validation
        articles: [],
    };

    // Régénérer un nouveau Numéro du proforma
    numeroFacture.value = genererNumeroBonCommande();
    dateActuelle.value = new Date().toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    });

    // Réinitialiser les sélections d'agence, commercial et client
    agenceRecherche.value = '';
    agenceSelectionnee.value = null;
    commercialRecherche.value = '';
    commercialSelectionne.value = null;
    clientRecherche.value = '';
    clientSelectionne.value = null;

    // Vider la liste des articles
    tousLesArticles.value = [];

    // Recharger les données pour avoir les stocks à jour
    rechargerDonnees();
}

// Fonction pour gérer le changement d'agence
async function onAgenceChange() {
    console.log("🏢 Changement d'agence détecté, agence_id:", form.value.agence_id);

    // Réinitialiser le vendeur sélectionné quand l'agence change
    form.value.vendeur_id = '';
    form.value.vendeur = '';

    // Vider la liste des articles actuels
    form.value.articles = [];

    // Mettre à jour le Numéro du proforma avec les informations de l'agence
    if (form.value.agence_id && form.value.agence_id !== 'INCONNU') {
        const agence = agences.value.find((a) => a.id === form.value.agence_id);
        console.log('Agence sélectionnée:', agence);

        if (agence) {
            // Déterminer le ville_id
            let villeId = null;

            if (agence.ville_id) {
                villeId = agence.ville_id;
            } else if (agence.ville && typeof agence.ville === 'object' && agence.ville.id) {
                villeId = agence.ville.id;
            }

            numeroFacture.value = genererNumeroBonCommande(form.value.agence_id, villeId);
            console.log('✅ Nouveau Numéro du proforma:', numeroFacture.value);

            // Charger les articles de l'agence sélectionnée
            await chargerArticlesParAgence(form.value.agence_id);
        }
    }
}

// Fonction pour gérer le changement de vendeur
function onVendeurChange() {
    if (form.value.vendeur_id) {
        const vendeur = vendeurs.value.find((v) => v?.id === form.value.vendeur_id);
        if (vendeur) {
            form.value.vendeur = (vendeur.prenom || '') + ' ' + (vendeur.nom || '');
        }
    } else {
        form.value.vendeur = '';
    }
}

// Fonction pour gérer l'activation/désactivation de la remise
function onRemiseActiveChange() {
    if (!form.value.remise_active) {
        // Réinitialiser les champs de remise
        form.value.remise_id = '';
        form.value.motif_remise_id = '';
        form.value.remise_global = 0;
    }
}

// Fonction pour gérer le changement de remise
function onRemiseChange() {
    if (form.value.remise_id && remiseSelectionnee.value) {
        // Appliquer le taux de remise automatiquement
        const remise = remiseSelectionnee.value;
        if (remise.type_remise === 'pourcentage') {
            form.value.remise_global = remise.taux_remise;
        } else if (remise.type_remise === 'montant_fixe') {
            // Pour les montants fixes, calculer le pourcentage équivalent
            const totalHT = calculTotalBrut.value;
            if (totalHT > 0) {
                form.value.remise_global = (remise.taux_remise / totalHT) * 100;
            }
        }
    } else {
        form.value.remise_global = 0;
    }
}

// Fonction pour récupérer la description d'un motif
function getMotifDescription(motif) {
    if (!motif) return null;
    return motif.description || null;
}

// Fonction pour gérer le changement de motif de remise
function onMotifRemiseChange() {
    // Cette fonction peut être utilisée pour des validations ou actions supplémentaires
}

// Fonction pour formater les labels des modes de paiement
function getModePaiementLabel(libelle) {
    if (!libelle) return 'Non spécifié';

    const labels = {
        espece: 'Espèces',
        cheque: 'Chèque',
        virement: 'Virement',
        mobile: 'Mobile Money',
        comptant: 'Comptant',
        credit: 'Crédit',
        non_specifie: 'Non spécifié',
    };
    return labels[libelle] || libelle;
}

// Fonction pour charger un proforma existant
async function chargerProforma(id) {
    try {
        console.log('🔄 Chargement du proforma:', id);
        isLoading.value = true;

        const response = await axiosInstance.get(`/proforma/${id}`);
        const data = response.data;

        console.log('📦 Données du proforma:', data);

        // Pré-remplir le formulaire avec les données du proforma
        form.value = {
            client_type: data.client_type,
            client_id: data.client_id || '',
            client_detail: data.client_detail || '',
            agence_id: data.agence_id,
            commercial_id: data.commercial_id,
            acheteur: data.acheteur,
            vendeur_id: data.vendeur_id,
            vendeur: data.vendeur,
            remise_active: data.remise_global > 0,
            remise_id: data.remise_id || remises.value.find((item) => Number(item.taux_remise) === Number(data.remise_global))?.id || '',
            motif_remise_id: data.motif_remise_id || '',
            remise_global: data.remise_global || 0,
            escompte_global: data.escompte_global || 0,
            tva_global: data.tva_global || 0,
            precompte_global: data.precompte_global || 0,
            mode_paiement: data.mode_paiement || 'APRES_VALIDATION',
            acompte: data.acompte || 0,
            commentaire: data.commentaire || '',
            articles: (data.articles || []).map((article) => ({
                ...article,
                type: article.type || 'marchandise',
                prix_pour: article.type === 'service' ? 'piece' : (article.prix_pour || 'pack'),
                multiplicateur: article.type === 'service' ? 1 : (article.multiplicateur || (article.prix_pour === 'piece' ? 1 : 0)),
                prix_personnalise_type: article.type === 'service' ? 'piece' : (article.prix_personnalise_type || article.prix_pour || 'pack'),
                prix_personnalise_saisi: article.prix_personnalise_saisi || 0,
                suggestions: [],
            })),
        };

        // Pré-remplir le client si c'est un client enregistré
        if (data.client_type === 'client' && data.client_id) {
            const client = clients.value.find((c) => c.id === data.client_id);
            if (client) {
                clientRecherche.value = client.nom;
                clientSelectionne.value = client;
            }
        }

        const agence = agences.value.find((item) => Number(item.id) === Number(data.agence_id));
        if (agence) {
            agenceRecherche.value = agence.libelle || agence.nom || '';
            agenceSelectionnee.value = agence;
        }
        const commercial = commerciaux.value.find((item) => Number(item.id) === Number(data.commercial_id));
        if (commercial) {
            commercialRecherche.value = commercial.nom_complet || commercial.nom || '';
            commercialSelectionne.value = commercial;
        }

        // Mettre à jour le Numéro du proforma
        numeroFacture.value = data.code_facture;

        // Charger les articles de l'agence sélectionnée
        if (form.value.agence_id) {
            await chargerArticlesParAgence(form.value.agence_id);
        }

        console.log('✅ Formulaire pré-rempli:', form.value);

        isLoading.value = false;
    } catch (error) {
        console.error('❌ Erreur lors du chargement du proforma:', error);
        if (window.$toast) {
            window.$toast.error('Erreur lors du chargement du proforma');
        } else {
            alert('Erreur lors du chargement du proforma');
        }
        isLoading.value = false;
    }
}

async function confirmerFacture() {
    try {
        // Créer le payload avec tous les champs nécessaires pour le proforma
        const payload = {
            client_type: form.value.client_type,
            client_id: form.value.client_id,
            client_detail: form.value.client_detail,
            agence_id: form.value.agence_id,
            commercial_id: form.value.commercial_id, // Sera ignoré et remplacé par l'utilisateur connecté côté backend
            acheteur: form.value.acheteur,
            // vendeur_id et vendeur ne sont plus envoyés, ils seront remplis côté backend avec l'utilisateur connecté
            remise_global: form.value.remise_global,
            remise_id: form.value.remise_id,
            motif_remise_id: form.value.motif_remise_id,
            remise_info: {
                justification: getMotifDescription(motifSelectionne.value) || '',
            },
            escompte_global: form.value.escompte_global,
            tva_global: form.value.tva_global,
            precompte_global: form.value.precompte_global,
            mode_paiement: 'APRES_VALIDATION', // Mode de paiement fixe pour proforma
            acompte: 0, // Acompte à définir lors de la validation
            commentaire: form.value.commentaire || '',
            articles: form.value.articles.map((article) => ({
                nom: article.nom,
                quantite: article.quantite,
                unite: article.unite,
                prix_pour: article.type === 'service' ? 'piece' : (article.prix_pour || 'pack'), // Envoyer prix_pour pour déterminer type_unite côté backend
                type_unite: article.type === 'service' ? 'piece' : (article.prix_pour || 'pack'),
                multiplicateur: article.type === 'service' ? 1 : (article.multiplicateur || 1),
                prix_vente_ht: article.prix_vente_ht,
                taux_tva: parseFloat(form.value.tva_global) || 0, // Utiliser le taux TVA global
                remise: 0, // Pas de remise par ligne pour le proforma
            })),
        };

        // Debug: afficher le payload pour vérification
        console.log('Payload envoyé pour proforma:', payload);
        console.log('Client detail:', form.value.client_detail);
        console.log('Client type:', form.value.client_type);

        // Validation supplémentaire avant envoi
        if (form.value.client_type === 'comptoir' && !form.value.client_detail.trim()) {
            throw new Error('Les détails du client comptoir sont requis');
        }

        let response;
        if (modeEdition.value && proformaId.value) {
            // Mode édition : mettre à jour le proforma existant
            response = await axiosInstance.put(`/proforma/${proformaId.value}`, payload);

            if (window.$toast) {
                window.$toast.success(`Proforma mis à jour avec succès ! Numéro : ${response.data.code_facture}`);
            } else {
                alert(`✅ Proforma mis à jour avec succès !\nNuméro : ${response.data.code_facture}`);
            }
            emit('saved', response.data.proforma || { id: Number(proformaId.value), code_proforma: response.data.code_facture });
            emit('updated', response.data.proforma || response.data);
        } else {
            // Mode création : créer un nouveau proforma
            response = await axiosInstance.post('/proforma', payload);

            if (window.$toast) {
                window.$toast.success(`Proforma créé avec succès ! Numéro : ${response.data.code_facture}`);
            } else {
                alert(
                    `✅ Proforma créé avec succès !\nNuméro : ${response.data.code_facture}\n\nLe Proforma est maintenant en attente de validation pour déduire le stock et comptabiliser.`,
                );
            }
        }

        if (!modeEdition.value) {
            resetForm();
            await rechargerDonnees(); // Recharger les données après la validation
        }
    } catch (error) {
        console.error("Erreur d'enregistrement :", error);
        // Utiliser le système de toast pour l'erreur
        if (window.$toast) {
            window.$toast.error("Erreur lors de l'enregistrement du Proforma");
        } else {
            alert("Erreur lors de l'enregistrement du Proforma.");
        }
    } finally {
        showRecapModal.value = false;
    }
}
</script>

<style scoped>
input:read-only {
    background-color: #f3f4f6;
}
</style>
