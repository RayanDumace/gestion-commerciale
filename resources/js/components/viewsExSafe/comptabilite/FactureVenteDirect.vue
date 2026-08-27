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
                            <h1 class="text-2xl font-bold text-gray-900">Facture de Vente Directe</h1>
                            <p class="text-sm text-gray-600">Créer une nouvelle facture de vente</p>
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
                        <p class="text-sm font-semibold text-amber-800">Facture enregistrée en brouillon</p>
                        <p class="text-sm text-amber-700">
                            Cette facture sera créée en brouillon. Le stock ne sera déduit et la comptabilisation ne sera effectuée qu'après
                            validation.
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
                        <div v-if="form.client_type === 'client'" class="relative">
                            <label class="mb-1 block font-medium text-gray-700">
                                <Search class="mr-1 inline h-4 w-4" />
                                Sélectionner un client <span class="text-red-500">*</span>
                            </label>
                            <input
                                v-model="rechercheClient"
                                @input="rechercherClients"
                                @focus="
                                    showClientSuggestions = true;
                                    rechercherClients();
                                "
                                @blur="masquerSuggestionsClient"
                                type="text"
                                class="w-full rounded-lg border px-3 py-2 shadow-sm focus:ring focus:ring-blue-200"
                                placeholder="Rechercher un client..."
                            />
                            <!-- Suggestions de clients -->
                            <div
                                v-if="showClientSuggestions && clientSuggestions.length > 0"
                                class="absolute z-20 mt-1 max-h-60 w-full overflow-y-auto rounded-lg border bg-white shadow-lg"
                            >
                                <div
                                    v-for="client in clientSuggestions"
                                    :key="client.id"
                                    @mousedown="selectionnerClient(client)"
                                    class="cursor-pointer border-b px-3 py-2 last:border-b-0 hover:bg-blue-50"
                                >
                                    <div class="font-medium text-gray-900">{{ client.nom }}</div>
                                    <div class="text-xs text-gray-600">
                                        Code: {{ client.code }}
                                        <span v-if="client.taux_tva" class="ml-2">- TVA: {{ client.taux_tva.taux_tva }}%</span>
                                    </div>
                                </div>
                            </div>
                            <!-- Client sélectionné -->
                            <div v-if="clientSelectionne" class="mt-2 rounded-lg border border-blue-200 bg-blue-50 p-2">
                                <div class="flex items-center justify-between">
                                    <div class="text-sm">
                                        <span class="font-semibold text-blue-800">Client :</span>
                                        <span class="ml-1 text-blue-700">{{ clientSelectionne.nom }}</span>
                                    </div>
                                    <button @click="clearClientSelection" class="text-xs text-red-600 hover:text-red-800 hover:underline">
                                        Changer
                                    </button>
                                </div>
                            </div>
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
                    </div>

                    <!-- Détails / Précisions complémentaires (pour tous les types de clients) -->
                    <div v-if="form.client_type === 'client' && clientSelectionne">
                        <label class="mb-1 block font-medium text-gray-700">
                            <FileText class="mr-1 inline h-4 w-4" />
                            Précisions complémentaires (optionnel)
                        </label>
                        <textarea
                            v-model="form.client_detail"
                            class="w-full rounded-lg border px-3 py-2 shadow-sm"
                            rows="2"
                            placeholder="Ex: Nom du contact, téléphone spécifique, adresse de livraison différente, etc."
                        ></textarea>
                        <p class="mt-1 text-xs text-gray-500">💡 Ajoutez des informations complémentaires qui apparaîtront sur la facture</p>
                    </div>

                    <!-- Champ caché pour le formulaire -->
                    <input type="hidden" v-model="form.agence_id" />

                    <!-- Commercial -->
                    <div class="relative">
                        <label class="mb-1 block font-medium text-gray-700">
                            <UserCheck class="mr-1 inline h-4 w-4" />
                            Commercial (optionnel)
                        </label>
                        <!-- Si l'utilisateur connecté est un commercial, afficher en lecture seule -->
                        <div v-if="isCurrentUserCommercial" class="w-full rounded-lg border bg-gray-50 px-3 py-2 text-gray-700">
                            <span>{{ currentCommercialName }}</span>
                            <input type="hidden" v-model="form.commercial_id" />
                        </div>
                        <!-- Sinon, afficher l'autocomplétion -->
                        <div v-else>
                            <input
                                v-model="rechercheCommercial"
                                @input="rechercherCommerciaux"
                                @focus="
                                    showCommercialSuggestions = true;
                                    rechercherCommerciaux();
                                "
                                @blur="masquerSuggestionsCommercial"
                                type="text"
                                class="w-full rounded-lg border px-3 py-2 shadow-sm focus:ring focus:ring-blue-200"
                                placeholder="Rechercher un commercial..."
                            />
                            <!-- Suggestions de commerciaux -->
                            <div
                                v-if="showCommercialSuggestions && commercialSuggestions.length > 0"
                                class="absolute z-20 mt-1 max-h-60 w-full overflow-y-auto rounded-lg border bg-white shadow-lg"
                            >
                                <div
                                    v-for="commercial in commercialSuggestions"
                                    :key="commercial.id"
                                    @mousedown="selectionnerCommercial(commercial)"
                                    class="cursor-pointer border-b px-3 py-2 last:border-b-0 hover:bg-blue-50"
                                >
                                    <div class="flex items-center justify-between">
                                        <div class="font-medium text-gray-900">{{ commercial.nom }} {{ commercial.prenom }}</div>
                                        <div v-if="commercial.code" class="rounded bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">
                                            {{ commercial.code }}
                                        </div>
                                    </div>
                                    <div v-if="commercial.email" class="mt-0.5 text-xs text-gray-500">{{ commercial.email }}</div>
                                </div>
                            </div>
                            <!-- Commercial sélectionné -->
                            <div v-if="commercialSelectionne" class="mt-2 rounded-lg border border-blue-200 bg-blue-50 p-2">
                                <div class="flex items-center justify-between">
                                    <div class="text-sm">
                                        <span class="font-semibold text-blue-800">Commercial :</span>
                                        <span class="ml-1 text-blue-700">{{ commercialSelectionne.nom }} {{ commercialSelectionne.prenom }}</span>
                                    </div>
                                    <button @click="clearCommercialSelection" class="text-xs text-red-600 hover:text-red-800 hover:underline">
                                        Changer
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Acheteur / Vendeur -->
            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <label class="mb-1 block font-medium text-gray-700">
                        <User class="mr-1 inline h-4 w-4" />
                        Acheteur <span class="text-red-500">*</span>
                    </label>
                    <input type="text" v-model="form.acheteur" class="w-full rounded-lg border px-3 py-2 shadow-sm" placeholder="Nom de l'acheteur" />
                </div>
                <!-- Vendeur (caché, valeur par défaut) -->
                <input type="hidden" v-model="form.vendeur_id" />
            </div>

            <!-- Section Sélection d'agence (AVANT les articles) -->
            <div class="rounded-xl border-2 border-indigo-100 bg-white shadow-lg" style="overflow: visible">
                <!-- En-tête avec gradient -->
                <div class="bg-gradient-to-r from-indigo-500 to-indigo-600 px-5 py-4">
                    <div class="flex items-center gap-3">
                        <div class="rounded-lg bg-white/20 p-2">
                            <Building class="h-6 w-6 text-white" />
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-white">Sélection de l'agence</h2>
                            <p class="text-xs text-indigo-100">Choisissez l'agence pour rechercher les articles</p>
                        </div>
                    </div>
                </div>

                <div class="p-6" style="overflow: visible">
                    <!-- Information de l'agence du vendeur -->
                    <div class="rounded-lg bg-blue-50 p-4" style="overflow: visible; position: relative">
                        <!-- Case à cocher "Autres agences" -->
                        <div class="mb-3 flex items-center">
                            <input
                                type="checkbox"
                                id="autresAgences"
                                v-model="autresAgencesActive"
                                @change="onAutresAgencesChange"
                                class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                            />
                            <label for="autresAgences" class="ml-2 text-sm font-medium text-gray-700"> Autres agences </label>
                        </div>

                        <!-- Affichage conditionnel selon l'état de la checkbox -->
                        <div v-if="!autresAgencesActive">
                            <!-- Agence automatique -->
                            <div class="flex items-center space-x-2 text-sm text-gray-700">
                                <Building class="h-4 w-4 text-blue-600" />
                                <span class="font-medium">Agence :</span>
                                <span class="font-semibold text-blue-800">{{ agenceVendeurNom || 'Chargement...' }}</span>
                            </div>
                            <p class="mt-2 text-xs text-gray-600">🏢 Recherche automatique dans votre agence</p>
                        </div>

                        <!-- Sélection manuelle d'agence -->
                        <div v-else class="relative" style="z-index: 50">
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                <Building class="mr-1 inline h-4 w-4" />
                                Sélectionner une agence <span class="text-red-500">*</span>
                            </label>
                            <input
                                v-model="rechercheAgence"
                                @input="rechercherAgences"
                                @focus="
                                    showAgenceSuggestions = true;
                                    rechercherAgences();
                                "
                                @blur="masquerSuggestionsAgence"
                                @keydown="handleAgenceKeydown"
                                type="text"
                                class="w-full rounded-lg border px-3 py-2 shadow-sm focus:ring focus:ring-blue-200"
                                placeholder="Tapez pour rechercher une agence, magasin, dépôt ou entrepôt..."
                            />
                            <!-- Suggestions d'agences -->
                            <div
                                v-if="showAgenceSuggestions && agenceSuggestions.length > 0"
                                class="absolute z-[100] mt-1 max-h-60 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-2xl"
                                style="top: 100%; left: 0"
                            >
                                <div
                                    v-for="agence in agenceSuggestions"
                                    :key="agence.id"
                                    @mousedown="selectionnerAgence(agence)"
                                    class="cursor-pointer border-b px-3 py-2 last:border-b-0 hover:bg-blue-50"
                                >
                                    <div class="font-medium text-gray-900">{{ agence.libelle || agence.nom }}</div>
                                    <div class="flex items-center gap-2 text-xs text-gray-600">
                                        <span>Code: {{ agence.code || 'N/A' }}</span>
                                        <span v-if="agence.type_agence" class="rounded bg-blue-100 px-2 py-0.5 text-blue-700">
                                            {{ agence.type_agence === 'agence' ? 'Agence' : 
                                               agence.type_agence === 'magasin' ? 'Magasin' : 
                                               agence.type_agence === 'depot' ? 'Dépôt' : 
                                               agence.type_agence === 'entrepot' ? 'Entrepôt' : 
                                               agence.type_agence }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <!-- Message si aucune suggestion -->
                            <div
                                v-if="showAgenceSuggestions && agenceSuggestions.length === 0 && rechercheAgence.length > 0"
                                class="absolute z-[100] mt-1 w-full rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm text-gray-500 shadow-2xl"
                                style="top: 100%; left: 0"
                            >
                                Aucune agence trouvée pour "{{ rechercheAgence }}"
                            </div>
                            <!-- Agence sélectionnée -->
                            <div v-if="agenceManuelleSelectionnee" class="mt-2 rounded-lg border border-blue-200 bg-blue-50 p-2">
                                <div class="flex items-center justify-between">
                                    <div class="text-sm">
                                        <span class="font-semibold text-blue-800">Agence :</span>
                                        <span class="ml-1 text-blue-700">{{
                                            agenceManuelleSelectionnee.libelle || agenceManuelleSelectionnee.nom
                                        }}</span>
                                    </div>
                                    <button @click="clearAgenceSelection" class="text-xs text-red-600 hover:text-red-800 hover:underline">
                                        Changer
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section Articles à facturer -->
            <div class="overflow-hidden rounded-xl border-2 border-indigo-100 bg-white shadow-lg">
                <!-- En-tête avec gradient -->
                <div class="bg-gradient-to-r from-indigo-500 to-indigo-600 px-5 py-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="rounded-lg bg-white/20 p-2">
                                <Boxes class="h-6 w-6 text-white" />
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-white">Articles à facturer</h2>
                                <p class="text-xs text-indigo-100">Sélectionnez et configurez les articles à facturer</p>
                            </div>
                        </div>
                        <button
                            @click="addArticle"
                            class="flex items-center gap-2 rounded-lg bg-white/20 px-4 py-2 text-sm font-medium text-white shadow-md backdrop-blur-sm transition-all hover:bg-white/30 hover:shadow-lg"
                        >
                            <Plus class="h-4 w-4" />
                            Ajouter un article
                        </button>
                    </div>
                </div>

                <div class="p-5">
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
                                <div class="relative">
                                    <input
                                        v-model="ligne.nom"
                                        @input="chercherArticles(ligne.nom, ligne)"
                                        @blur="masquerSuggestions(ligne)"
                                        @focus="chercherArticles(ligne.nom, ligne)"
                                        placeholder="Nom de l'article"
                                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    />
                                    <ul
                                        v-if="ligne.suggestions?.length"
                                        class="absolute z-20 mt-1 max-h-48 w-full overflow-auto rounded-lg border border-gray-300 bg-white text-sm shadow-lg"
                                    >
                                        <li
                                            v-for="s in ligne.suggestions"
                                            :key="s?.id"
                                            @click="choisirArticle(index, s)"
                                            class="cursor-pointer border-b border-gray-100 px-3 py-2 last:border-b-0 hover:bg-blue-50"
                                        >
                                            <div class="flex flex-col">
                                                <div class="mb-1 flex items-center justify-between">
                                                    <span class="font-medium text-gray-900">{{ s?.nom || 'Article sans nom' }}</span>
                                                    <span class="text-xs font-semibold text-blue-600">Stock: {{ s?.stock_actuel || 0 }}</span>
                                                </div>
                                                <div class="flex items-center justify-between text-xs text-gray-600">
                                                    <span class="flex items-center gap-1">
                                                        <span class="h-2 w-2 rounded-full bg-green-500"></span>
                                                        {{ getAgenceName(s?.agence_id) || 'Agence inconnue' }}
                                                    </span>
                                                    <span class="text-gray-500">{{ s?.code || 'Code: N/A' }}</span>
                                                </div>
                                            </div>
                                        </li>
                                    </ul>
                                </div>

                                <!-- Affichage des agences où l'article est disponible -->
                                <div v-if="ligne.stocks_par_agence && ligne.stocks_par_agence.length > 0" class="mt-2 text-xs">
                                    <div class="mb-1 font-medium text-gray-700">📍 Disponible dans :</div>
                                    <div class="space-y-1">
                                        <div
                                            v-for="stockAgence in ligne.stocks_par_agence"
                                            :key="stockAgence.agence_id"
                                            class="flex items-center justify-between rounded border bg-white px-2 py-1"
                                        >
                                            <span class="text-gray-700">{{ stockAgence.agence_nom }}</span>
                                            <span class="font-semibold text-blue-600">{{ stockAgence.stock }} unités</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Affichage de l'agence -->
                                <div v-if="ligne.nom" class="mt-2 text-xs">
                                    <span class="font-medium text-gray-700">Agence : </span>
                                    <span class="font-semibold text-blue-600">
                                        {{ getAgenceArticle(ligne) }}
                                    </span>
                                </div>
                            </div>

                            <!-- Quantité et Unité -->
                            <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Quantité</label>
                                    <input
                                        v-model.number="ligne.quantite"
                                        type="number"
                                        :min="ligne.type === 'service' ? 0 : 1"
                                        :max="ligne.type === 'service' ? undefined : (ligne.stock_actuel || 1)"
                                        :class="[
                                            'w-full rounded-lg border px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500',
                                            ligne.type !== 'service' && ligne.stock_actuel !== null && ligne.stock_actuel !== undefined && getQuantiteEnPieces(ligne) > ligne.stock_actuel ? 'border-red-500 bg-red-50' : '',
                                        ]"
                                        @input="verifierStock(ligne)"
                                    />
                                    <div v-if="ligne.type === 'service'" class="mt-1 text-xs text-gray-500">
                                        💼 Service - Pas de gestion de stock
                                    </div>
                                    <div v-else-if="ligne.stock_actuel !== null && ligne.stock_actuel !== undefined" class="mt-1 text-xs">
                                        <span :class="getQuantiteEnPieces(ligne) > ligne.stock_actuel ? 'font-semibold text-red-600' : 'text-gray-600'">
                                            📦 Stock : {{ formatNombre(ligne.stock_actuel) }} pièce(s)
                                        </span>
                                    </div>
                                </div>

                                <div>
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
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Total HT</label>
                                    <div
                                        class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-right text-sm font-semibold text-gray-700"
                                    >
                                        {{ formaterPrix(calculerTotalLigne(ligne)) }} FCFA
                                    </div>
                                </div>
                            </div>

                            <!-- Prix HT -->
                            <div class="rounded-lg border border-gray-200 bg-white p-4">
                                <label class="mb-3 block text-sm font-medium text-gray-700">💰 Prix Unitaire HT</label>

                                <!-- Menu déroulant des types de prix prédéfinis -->
                                <div class="mb-3">
                                    <select
                                        v-model="ligne.type_prix"
                                        @change="onTypePrixChange(ligne)"
                                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    >
                                        <option value="">-- Choisir un prix prédéfini --</option>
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
                                    </select>
                                </div>

                                <!-- Séparateur visuel -->
                                <div class="my-3 flex items-center">
                                    <div class="flex-1 border-t border-gray-300"></div>
                                    <span class="px-3 text-sm text-gray-500">ou saisir un prix</span>
                                    <div class="flex-1 border-t border-gray-300"></div>
                                </div>

                                <!-- Saisie manuelle du prix -->
                                <div class="space-y-3">
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-gray-700">
                                            💰 Prix Unitaire HT ({{ ligne.prix_pour === 'piece' ? 'pour 1 pièce' : 'pour 1 pack' }})
                                        </label>
                                        <input
                                            :value="ligne.prix_vente_ht || ''"
                                            @input="onPrixManuelChange(ligne, $event)"
                                            type="text"
                                            placeholder="Saisir un prix personnalisé..."
                                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-right text-sm font-semibold shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Options globales -->
                <div class="mt-3 grid grid-cols-3 gap-4">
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
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Précompte Client</label>
                        <div class="flex items-center gap-2">
                            <input
                                v-if="form.client_type === 'comptoir'"
                                v-model.number="form.precompte_global"
                                type="number"
                                step="0.01"
                                min="0"
                                max="100"
                                class="flex-1 rounded border px-3 py-2 text-center shadow-sm focus:ring focus:ring-purple-200"
                                placeholder="Saisir le taux de précompte"
                            />
                            <input
                                v-else
                                :value="form.precompte_global"
                                type="number"
                                readonly
                                class="flex-1 rounded border bg-gray-100 px-3 py-2 text-center shadow-sm"
                                :placeholder="form.client_id ? 'Précompte du client' : 'Sélectionnez un client'"
                            />
                            <span class="text-sm text-gray-600">%</span>
                        </div>
                        <div v-if="form.client_type === 'comptoir'" class="mt-1 text-xs text-gray-500">
                            Client comptoir - Précompte saisi manuellement
                        </div>
                    </div>
                </div>

                <!-- Paiement -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Mode de Paiement <span class="text-red-500">*</span></label>
                        <select v-model="form.mode_paiement" class="w-full rounded-lg border px-3 py-2 shadow-sm">
                            <option value="">-- Sélectionner --</option>
                            <option v-for="mode in modesPaiement" :key="mode?.id" :value="mode?.libelle">
                                {{ getModePaiementLabel(mode?.libelle) }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Acompte versé</label>
                        <input
                            :value="formaterPrix(form.acompte || 0)"
                            @input="form.acompte = parseFloat($event.target.value.replace(/\./g, '')) || 0"
                            type="text"
                            class="w-full rounded border px-3 py-2 text-right shadow-sm"
                            placeholder="0"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Solde à payer</label>
                        <input
                            :value="soldeFormate"
                            readonly
                            class="w-full rounded border bg-gray-100 px-3 py-2 text-right text-gray-700 shadow-inner"
                        />
                    </div>
                </div>

                <!-- Commentaire (optionnel) -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">
                        <MessageSquare class="mr-1 inline h-4 w-4" />
                        Commentaire (optionnel)
                    </label>
                    <textarea
                        v-model="form.commentaire"
                        rows="3"
                        class="w-full rounded-lg border px-3 py-2 shadow-sm"
                        placeholder="Ajoutez un commentaire ou des notes sur cette facture..."
                    ></textarea>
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
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Mode de Paiement <span class="text-red-500">*</span>
                                </label>
                                <select
                                    v-model="form.mode_paiement"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                >
                                    <option value="">-- Sélectionner --</option>
                                    <option v-for="mode in modesPaiement" :key="mode?.id" :value="mode?.libelle">
                                        {{ getModePaiementLabel(mode?.libelle) }}
                                    </option>
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Acompte versé</label>
                                    <input
                                        :value="formaterPrix(form.acompte || 0)"
                                        @input="form.acompte = parseFloat($event.target.value.replace(/\./g, '')) || 0"
                                        type="text"
                                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-right shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                        placeholder="0"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Solde à payer</label>
                                    <input
                                        :value="soldeFormate"
                                        readonly
                                        class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-right text-gray-700 shadow-sm"
                                    />
                                </div>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    <MessageSquare class="mr-1 inline h-4 w-4" />
                                    Commentaire (optionnel)
                                </label>
                                <textarea
                                    v-model="form.commentaire"
                                    rows="3"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    placeholder="Ajoutez un commentaire ou des notes sur cette facture..."
                                ></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Section Résumé -->
                    <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
                        <div class="border-b border-gray-200 px-6 py-4">
                            <h2 class="flex items-center gap-2 text-lg font-semibold text-gray-900">
                                <Calculator class="h-5 w-5 text-green-600" />
                                Résumé de la Facture
                            </h2>
                        </div>
                        <div class="p-6">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-medium text-gray-700">Total HT Net :</span>
                                    <span class="text-sm font-semibold text-blue-600">{{ totalHTFormate }} FCFA</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-medium text-gray-700">TVA (+{{ tauxTvaFormate }}%) :</span>
                                    <span class="text-sm font-semibold text-yellow-600">+{{ totalTVAFormate }} FCFA</span>
                                </div>
                                <div v-if="form.precompte_global > 0" class="flex items-center justify-between">
                                    <span class="text-sm font-medium text-gray-700">Précompte (+{{ form.precompte_global }}%) :</span>
                                    <span class="text-sm font-semibold text-purple-600">+{{ formaterPrix(calculPrecompte) }} FCFA</span>
                                </div>
                                <div class="border-t border-gray-200 pt-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-base font-semibold text-gray-900">Total TTC :</span>
                                        <span class="text-lg font-bold text-green-700">{{ totalTTCFormate }} FCFA</span>
                                    </div>
                                </div>
                                <div v-if="form.acompte > 0" class="flex items-center justify-between">
                                    <span class="text-sm font-medium text-gray-700">Acompte versé :</span>
                                    <span class="text-sm font-semibold text-green-600">-{{ formaterPrix(form.acompte) }} FCFA</span>
                                </div>
                                <div class="border-t border-gray-200 pt-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-base font-semibold text-gray-900">Solde à payer :</span>
                                        <span class="text-lg font-bold text-red-700">{{ soldeFormate }} FCFA</span>
                                    </div>
                                </div>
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
                            <Check class="h-5 w-5" /> Valider
                        </button>
                    </div>
                    
                    <!-- Message des champs manquants -->
                    <div v-if="!formulaireValide && champsManquants.length > 0" class="mt-4 rounded-lg bg-amber-50 border border-amber-200 p-4">
                        <div class="flex items-start gap-2">
                            <span class="text-amber-600 text-xl">⚠️</span>
                            <div class="flex-1">
                                <p class="text-sm font-semibold text-amber-800 mb-2">Champs manquants pour valider la facture :</p>
                                <ul class="list-disc list-inside space-y-1 text-sm text-amber-700">
                                    <li v-for="(champ, index) in champsManquants" :key="index">{{ champ }}</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="showRecapModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4">
                    <div class="max-h-[90vh] w-full max-w-5xl space-y-6 overflow-auto rounded-xl bg-white p-6 shadow-xl">
                        <div class="flex items-center justify-between border-b pb-3">
                            <h2 class="text-2xl font-bold text-gray-800">🧾 Récapitulatif Bon de Livraison</h2>
                            <button @click="showRecapModal = false" class="text-2xl font-bold text-gray-500 hover:text-red-600">&times;</button>
                        </div>

                        <!-- Numéro de facture dans le récapitulatif -->
                        <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-blue-800">Numéro de facture :</p>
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
                                <p><span class="font-semibold">Acompte :</span> {{ recapitulatif.acompte }} FCFA</p>
                                <p><span class="font-semibold">Solde à Payer :</span> {{ recapitulatif.solde }} FCFA</p>
                            </div>
                        </div>

                        <div class="mt-4 rounded-lg border p-4">
                            <h3 class="mb-3 text-lg font-semibold">🧮 Détails Financiers</h3>

                            <!-- Section 1: Calculs de base -->
                            <div class="mb-4 rounded-lg bg-blue-50 p-3">
                                <h4 class="mb-2 font-semibold text-blue-800">📊 Calculs de Base</h4>
                                <div class="grid grid-cols-1 gap-2 text-sm">
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-700">Total HT Brut :</span>
                                        <span class="font-semibold text-blue-900">{{ formaterPrix(calculTotalHTBrut) }} FCFA</span>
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
                                    <span class="font-semibold text-purple-700">+{{ formaterPrix(calculPrecompte) }} FCFA</span>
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
                                        <span class="font-semibold text-green-600">-{{ formaterPrix(form.acompte || 0) }} FCFA</span>
                                    </div>
                                    <div class="flex justify-between border-t pt-2">
                                        <span class="font-medium text-gray-700">Solde à payer :</span>
                                        <span class="text-lg font-bold text-red-600">{{ recapitulatif.solde }} FCFA</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Détails de la remise si activée -->
                            <div v-if="form.remise_active" class="mt-3 rounded-lg bg-blue-50 p-3">
                                <h4 class="mb-2 font-semibold text-blue-800">📝 Détails de la Remise</h4>
                                <div class="grid grid-cols-1 gap-1 text-xs text-gray-600">
                                    <div><strong>Type :</strong> {{ remiseSelectionnee?.libelle || 'Non défini' }}</div>
                                    <div>
                                        <strong>Motif :</strong> {{ motifSelectionne?.icone || '' }} {{ motifSelectionne?.libelle || 'Non défini' }}
                                    </div>
                                    <div><strong>Justification :</strong> {{ getMotifDescription(motifSelectionne) || 'Aucune description' }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-lg border p-4">
                            <h3 class="mb-3 text-lg font-semibold">📦 Articles Facturés</h3>
                            <table class="w-full border-collapse text-left text-sm">
                                <thead>
                                    <tr class="border-b bg-gray-100">
                                        <th class="border p-2">#</th>
                                        <th class="border p-2">Article</th>
                                        <th class="border p-2">Quantité</th>
                                        <th class="border p-2">Unité</th>
                                        <th class="border p-2">Prix Unitaire HT</th>
                                        <th class="border p-2">Montant HT</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(art, i) in recapitulatif.articles" :key="i" class="border-b hover:bg-gray-50">
                                        <td class="border p-2">{{ i + 1 }}</td>
                                        <td class="border p-2">{{ art.nom }}</td>
                                        <td class="border p-2 text-center">
                                            {{ art.quantite }} 
                                            <span class="text-xs text-gray-600">
                                                {{ (art.prix_pour || 'pack') === 'pack' ? 'pack' : 'pièce' }}{{ art.quantite > 1 ? 's' : '' }}
                                                <span v-if="(art.prix_pour || 'pack') === 'pack' && art.multiplicateur && art.multiplicateur > 1" class="text-gray-500">
                                                    ({{ art.multiplicateur }} pièces/pack)
                                                </span>
                                            </span>
                                        </td>
                                        <td class="border p-2 text-center">{{ art.unite || '-' }}</td>
                                        <td class="border p-2 text-right">{{ formaterPrix(art.prix_vente_ht) }} FCFA</td>
                                        <td class="border p-2 text-right">{{ formaterPrix(art.quantite * art.prix_vente_ht) }} FCFA</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4 flex justify-end gap-4 border-t pt-4">
                            <button @click="showRecapModal = false" class="rounded bg-gray-200 px-4 py-2 text-gray-800 hover:bg-gray-300">
                                Annuler
                            </button>
                            <button @click="confirmerFacture" class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">
                                ✅ Confirmer et Enregistrer
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Modal de sélection de caisse -->
                <div v-if="showCaisseModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
                    <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl">
                        <!-- En-tête du modal -->
                        <div class="rounded-t-2xl border-b border-gray-200 bg-gradient-to-r from-green-500 to-teal-500 p-6 text-white">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="flex items-center gap-2 text-xl font-bold">💰 Sélectionner une Caisse</h3>
                                    <p class="mt-1 text-sm text-green-100">ℹ️ Veuillez choisir la caisse pour enregistrer cette vente</p>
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
                                    @click="selectionnerCaisseModal(caisse)"
                                    class="w-full border-b border-gray-100 p-3 text-left transition-colors hover:bg-green-50 focus:bg-green-100"
                                >
                                    <div class="flex items-center justify-between">
                                        <div class="flex-1">
                                            <div class="flex items-center gap-2 font-semibold text-gray-800">
                                                <span
                                                    :class="
                                                        caisse.statut === 'active'
                                                            ? 'h-2 w-2 rounded-full bg-green-500'
                                                            : 'h-2 w-2 rounded-full bg-red-500'
                                                    "
                                                ></span>
                                                {{ caisse.nom || caisse.nom_caisse }}
                                            </div>
                                            <div class="mt-1 flex items-center gap-3 text-xs text-gray-500">
                                                <span v-if="caisse.agence" class="flex items-center gap-1"> 🏢 {{ caisse.agence }} </span>
                                                <span v-if="caisse.caissier" class="flex items-center gap-1"> 👤 {{ caisse.caissier }} </span>
                                                <span class="font-semibold text-green-600"> 💰 {{ caisse.solde }} </span>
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
                                <strong>💡 Astuce :</strong> Seules les caisses actives sont affichées. La vente sera enregistrée dans la caisse
                                sélectionnée.
                            </div>
                        </div>

                        <!-- Pied du modal -->
                        <div class="rounded-b-2xl border-t border-gray-200 bg-gray-50 p-4">
                            <button
                                @click="fermerModalCaisse"
                                class="w-full rounded-lg bg-gray-200 px-4 py-2 text-gray-800 transition-colors hover:bg-gray-300"
                            >
                                Annuler
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Modal de sélection de vendeur -->
                <div v-if="showVendeurModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
                    <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl">
                        <!-- En-tête du modal -->
                        <div class="rounded-t-2xl border-b border-gray-200 bg-gradient-to-r from-orange-500 to-red-500 p-6 text-white">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="flex items-center gap-2 text-xl font-bold">
                                        <UserCheck class="h-6 w-6" />
                                        Sélectionner un Vendeur
                                    </h3>
                                    <p class="mt-1 text-sm text-orange-100">ℹ️ Veuillez choisir le vendeur pour cette facture</p>
                                </div>
                                <button @click="fermerModalVendeur" class="text-white transition-colors hover:text-orange-200">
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
                                    Rechercher un vendeur
                                </label>
                                <input
                                    v-model="rechercheVendeur"
                                    @input="rechercherVendeurs"
                                    @focus="rechercherVendeurs"
                                    type="text"
                                    placeholder="Nom, code ou email du vendeur..."
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2 shadow-sm focus:border-orange-500 focus:ring focus:ring-orange-200"
                                    autofocus
                                />
                            </div>

                            <!-- Liste des suggestions -->
                            <div
                                v-if="showVendeurSuggestions && vendeurSuggestions.length > 0"
                                class="max-h-64 overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg"
                            >
                                <button
                                    v-for="vendeur in vendeurSuggestions"
                                    :key="vendeur.id"
                                    @click="selectionnerVendeurModal(vendeur)"
                                    class="w-full border-b border-gray-100 p-3 text-left transition-colors hover:bg-orange-50 focus:bg-orange-100"
                                >
                                    <div class="flex items-center justify-between">
                                        <div class="flex-1">
                                            <div class="font-semibold text-gray-800">
                                                {{ vendeur.nom_complet || `${vendeur.nom || ''} ${vendeur.prenom || ''}`.trim() }}
                                            </div>
                                            <div class="mt-1 flex items-center gap-3 text-xs text-gray-500">
                                                <span class="font-mono font-medium text-orange-600">
                                                    {{ vendeur.code }}
                                                </span>
                                                <span v-if="vendeur.email"> 📧 {{ vendeur.email }} </span>
                                                <span v-if="vendeur.agence"> 🏢 {{ vendeur.agence.libelle || vendeur.agence.nom }} </span>
                                            </div>
                                        </div>
                                        <div class="ml-3">
                                            <span class="text-orange-500"> → </span>
                                        </div>
                                    </div>
                                </button>
                            </div>

                            <!-- Message si aucun vendeur trouvé -->
                            <div
                                v-else-if="showVendeurSuggestions && vendeurSuggestions.length === 0"
                                class="rounded-lg border border-gray-200 bg-gray-50 p-4 text-center text-sm text-gray-500"
                            >
                                Aucun vendeur trouvé
                            </div>

                            <!-- Message d'information -->
                            <div class="mt-4 rounded-lg bg-blue-50 p-3 text-xs text-blue-800">
                                <strong>💡 Astuce :</strong> Commencez à taper pour filtrer la liste des vendeurs disponibles.
                            </div>
                        </div>

                        <!-- Pied du modal -->
                        <div class="rounded-b-2xl border-t border-gray-200 bg-gray-50 p-4">
                            <button
                                @click="fermerModalVendeur"
                                class="w-full rounded-lg bg-gray-200 px-4 py-2 text-gray-800 transition-colors hover:bg-gray-300"
                            >
                                Annuler
                            </button>
                        </div>
                    </div>
                </div>
                <!-- Fermeture de la div v-else -->
            </div>
        </div>
    </div>
</template>

<script setup>
import { usePage } from '@inertiajs/vue3';
import axiosInstance from '@/lib/axios';
import { computed, onMounted, ref } from 'vue';

import {
    Boxes,
    Building,
    Calculator,
    Check,
    CreditCard,
    FileText,
    MessageSquare,
    Plus,
    Search,
    Trash,
    User,
    UserCheck,
    Users,
} from 'lucide-vue-next';

// Récupérer les informations de l'utilisateur connecté via Inertia
const page = usePage();
const currentUser = computed(() => page.props.auth?.user);

// Computed properties pour gérer le commercial connecté
const isCurrentUserCommercial = computed(() => {
    return currentUser.value?.authenticatable_type === 'App\\Models\\Commercial';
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

// Computed properties pour gérer le vendeur connecté
const isCurrentUserVendeur = computed(() => {
    return currentUser.value?.authenticatable_type === 'App\\Models\\Vendeur';
});

const currentVendeurId = computed(() => {
    if (isCurrentUserVendeur.value) {
        return currentUser.value?.authenticatable_id || null;
    }
    return null;
});

// Computed properties pour gérer le caissier connecté
const isCurrentUserCaissier = computed(() => {
    return currentUser.value?.authenticatable_type === 'App\\Models\\Caissier';
});

const currentCaissierId = computed(() => {
    if (isCurrentUserCaissier.value) {
        return currentUser.value?.authenticatable_id || null;
    }
    return null;
});

const currentCaissierCaisseId = computed(() => {
    if (isCurrentUserCaissier.value && currentUser.value?.authenticatable) {
        // Si le caissier a une caisse directement accessible
        if (currentUser.value.authenticatable.caisse) {
            return currentUser.value.authenticatable.caisse.id || null;
        }
        // Sinon, essayer d'accéder via caisse_id (au cas où c'est chargé différemment)
        return currentUser.value.authenticatable.caisse_id || null;
    }
    return null;
});

const currentVendeurAgenceId = computed(() => {
    if (isCurrentUserVendeur.value && currentUser.value?.authenticatable) {
        return currentUser.value.authenticatable.agence_id || null;
    }
    return null;
});

// Nom complet du vendeur connecté
const currentVendeurName = computed(() => {
    if (!isCurrentUserVendeur.value) {
        return '';
    }

    if (!currentUser.value?.authenticatable) {
        return currentUser.value?.name || 'Vendeur';
    }

    const vendeur = currentUser.value.authenticatable;
    const prenom = vendeur.prenom || '';
    const nom = vendeur.nom || '';
    const fullName = (prenom + ' ' + nom).trim() || currentUser.value?.name || 'Vendeur';
    console.log('✅ Nom du vendeur trouvé:', fullName);
    return fullName;
});

// Nom de l'agence du vendeur
const agenceVendeurNom = ref('');

// Computed property to get seller's agency name
const getSellerAgencyName = computed(() => {
    if (currentVendeurAgenceId.value) {
        const agence = agences.value.find((a) => a.id === currentVendeurAgenceId.value);
        return agence ? agence.libelle || agence.nom : 'Agence non trouvée';
    }
    return 'Aucune agence associée';
});

// Computed pour vérifier si le formulaire est valide
const formulaireValide = computed(() => {
    // Vérifier le client
    const clientValide =
        form.value.client_type === 'comptoir' ? form.value.client_detail && form.value.client_detail.trim() !== '' : form.value.client_id !== '';

    // Vérifier l'acheteur
    const acheteurValide = form.value.acheteur && form.value.acheteur.trim() !== '';

    // Vérifier l'agence : si "Autres agences" est cochée, une agence doit être sélectionnée
    const agenceValide = autresAgencesActive.value ? agenceManuelleSelectionnee.value !== null : true; // Si non cochée, la validation passe (agence automatique)

    // Vérifier qu'il y a au moins un article valide
    const articlesValides =
        form.value.articles.length > 0 &&
        form.value.articles.every((article) => {
            return article.nom && article.nom.trim() !== '' && article.quantite > 0 && article.prix_vente_ht > 0;
        });

    // Vérifier le mode de paiement
    const modePaiementValide = form.value.mode_paiement && form.value.mode_paiement !== '';

    return clientValide && acheteurValide && agenceValide && articlesValides && modePaiementValide;
});

// Computed pour lister les champs manquants
const champsManquants = computed(() => {
    const manquants = [];

    // Vérifier le client
    if (form.value.client_type === 'comptoir') {
        if (!form.value.client_detail || form.value.client_detail.trim() === '') {
            manquants.push('Détails du client comptoir');
        }
    } else {
        if (!form.value.client_id || form.value.client_id === '') {
            manquants.push('Client');
        }
    }

    // Vérifier l'acheteur
    if (!form.value.acheteur || form.value.acheteur.trim() === '') {
        manquants.push('Nom de l\'acheteur');
    }

    // Vérifier l'agence
    if (autresAgencesActive.value && !agenceManuelleSelectionnee.value) {
        manquants.push('Agence');
    }

    // Vérifier les articles
    if (form.value.articles.length === 0) {
        manquants.push('Au moins un article');
    } else {
        const articlesInvalides = form.value.articles.filter((article) => {
            return !article.nom || article.nom.trim() === '' || article.quantite <= 0 || article.prix_vente_ht <= 0;
        });
        if (articlesInvalides.length > 0) {
            manquants.push('Articles valides (nom, quantité et prix requis)');
        }
    }

    // Vérifier le mode de paiement
    if (!form.value.mode_paiement || form.value.mode_paiement === '') {
        manquants.push('Mode de paiement');
    }

    return manquants;
});

defineEmits(['fermer', 'updated']);

const clients = ref([]); // vide au départ
const commerciaux = ref([]); // liste des commerciaux
const vendeurs = ref([]); // liste des vendeurs
const modesPaiement = ref([]); // liste des modes de paiement
const agences = ref([]); // liste des agences
const remises = ref([]); // liste des remises
const motifsRemise = ref([]); // liste des motifs de remise

// Variables pour autocomplétion
const showClientSuggestions = ref(false);
const clientSuggestions = ref([]);
const rechercheClient = ref('');
const showCommercialSuggestions = ref(false);
const commercialSuggestions = ref([]);
const rechercheCommercial = ref('');
const commercialSelectionne = ref(null);

// Variables pour le modal de sélection de vendeur
const showVendeurModal = ref(false);
const rechercheVendeur = ref('');
const vendeurSuggestions = ref([]);
const showVendeurSuggestions = ref(false);

// Variables pour le modal de sélection de caisse
const showCaisseModal = ref(false);
const rechercheCaisse = ref('');
const caisseSuggestions = ref([]);
const showCaisseSuggestions = ref(false);
const caisseSelectionnee = ref(null);
const caisses = ref([]);

// Variables pour la sélection d'agence
const autresAgencesActive = ref(false);
const showAgenceSuggestions = ref(false);
const agenceSuggestions = ref([]);
const rechercheAgence = ref('');
const agenceManuelleSelectionnee = ref(null);

// S'assurer que les tableaux sont toujours des tableaux valides
const ensureArray = (value) => {
    return Array.isArray(value) ? value : [];
};

// Liste des articles récupérés à la montée du composant
const tousLesArticles = ref([]);

// Fonction pour générer le numéro de facture selon le nouveau format
function genererNumeroFacture(agenceId = null, villeId = null) {
    const now = new Date();

    // Format: FV + id ville (2) + code agence (2) + année (2) + MM JJ HH MM SS
    const prefix = 'FV';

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

// Génération du numéro de facture selon le nouveau format
const numeroFacture = ref(genererNumeroFacture());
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
    const filtres = vendeursArray.filter((vendeur) => vendeur && vendeur.agence_id === form.value.agence_id);
    console.log('Vendeurs filtrés pour agence', form.value.agence_id, ':', filtres.length, filtres);
    return filtres;
});

// Fonction pour recharger les données
async function rechargerDonnees() {
    isLoading.value = true;
    try {
        console.log('Début du chargement des données...');

        // Charger les données une par une pour identifier le problème
        try {
            const clientsRes = await axiosInstance.get('/clients');
            clients.value = Array.isArray(clientsRes.data) ? clientsRes.data : [];
            console.log('Clients chargés:', clients.value.length);
        } catch (error) {
            console.error('Erreur lors du chargement des clients:', error);
            clients.value = [];
        }

        try {
            // Charger tous les commerciaux sans filtre d'agence pour le formulaire de facture
            const commerciauxRes = await axiosInstance.get('/commerciaux', { params: { all: true } });
            commerciaux.value = Array.isArray(commerciauxRes.data) ? commerciauxRes.data : [];
            console.log('Commerciaux chargés:', commerciaux.value.length);
        } catch (error) {
            console.error('Erreur lors du chargement des commerciaux:', error);
            commerciaux.value = [];
        }

        try {
            const vendeursRes = await axiosInstance.get('/vendeurs');
            vendeurs.value = Array.isArray(vendeursRes.data) ? vendeursRes.data : [];
            console.log('Vendeurs chargés:', vendeurs.value.length);
            console.log('Données vendeurs:', vendeurs.value);
        } catch (error) {
            console.error('Erreur lors du chargement des vendeurs:', error);
            vendeurs.value = [];
        }

        try {
            const modesPaiementRes = await axiosInstance.get('/mode-paiements');
            modesPaiement.value = Array.isArray(modesPaiementRes.data) ? modesPaiementRes.data : [];
            console.log('Modes de paiement chargés:', modesPaiement.value.length);
        } catch (error) {
            console.error('Erreur lors du chargement des modes de paiement:', error);
            modesPaiement.value = [];
        }

        try {
            const agencesRes = await axiosInstance.get('/agences?all=true&tous_types=1');
            agences.value = Array.isArray(agencesRes.data) ? agencesRes.data : [];
            console.log('Agences chargées:', agences.value.length);
            console.log('Données agences:', agences.value);
        } catch (error) {
            console.error('Erreur lors du chargement des agences:', error);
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

        try {
            const caissesRes = await axiosInstance.get('/caisses', { params: { statut: 'active' } });
            caisses.value = Array.isArray(caissesRes.data) ? caissesRes.data : [];
            console.log('Caisses actives chargées:', caisses.value.length);
        } catch (error) {
            console.error('Erreur lors du chargement des caisses:', error);
            caisses.value = [];
        }

        // Ne pas charger tous les articles ici, ils seront chargés selon l'agence du vendeur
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

// Nouvelle fonction pour charger les articles de l'agence du vendeur
async function chargerArticlesParAgence(agenceId = null) {
    // Utiliser l'agence du vendeur connecté si disponible
    const agenceAUtiliser = agenceId || currentVendeurAgenceId.value;

    if (agenceAUtiliser) {
        // Charger les articles d'une agence spécifique
        try {
            console.log(`🏢 Chargement des articles pour l'agence ${agenceAUtiliser}...`);
            const response = await axiosInstance.get(`/stock-par-agence/${agenceAUtiliser}/articles`);
            tousLesArticles.value = Array.isArray(response.data) ? response.data : [];
            console.log(`✅ Articles chargés pour l'agence ${agenceAUtiliser}:`, tousLesArticles.value.length);
        } catch (error) {
            console.error(`❌ Erreur lors du chargement des articles:`, error);
            tousLesArticles.value = [];
        }
    } else {
        // Pas d'agence disponible
        console.warn('⚠️ Aucune agence disponible pour charger les articles');
        tousLesArticles.value = [];
    }
}

// Fonction pour récupérer le nom de l'agence
function getAgenceName(agenceId) {
    if (!agenceId) return null;
    const agence = agences.value.find((a) => a.id === agenceId);
    return agence ? agence.libelle : null;
}

// Fonction pour obtenir le nom de l'agence d'un article
function getAgenceArticle(ligne) {
    // Retourner le nom de l'agence du vendeur
    return agenceVendeurNom.value || 'Non définie';
}

// Fonction pour initialiser l'agence du vendeur
async function initialiserAgenceVendeur() {
    if (currentVendeurAgenceId.value) {
        // Mettre à jour le nom de l'agence
        const agence = agences.value.find((a) => a.id === currentVendeurAgenceId.value);
        if (agence) {
            agenceVendeurNom.value = agence.libelle || agence.nom;
            form.value.agence_id = currentVendeurAgenceId.value;
            console.log('✅ Agence du vendeur initialisée:', agenceVendeurNom.value);
            console.log("📍 ID de l'agence:", agence.id);
            console.log('🏙️ ID de la ville:', agence.ville_id);

            // Générer le numéro de facture avec l'agence et la ville du vendeur
            numeroFacture.value = genererNumeroFacture(agence.id, agence.ville_id);
            console.log('📄 Numéro de facture généré:', numeroFacture.value);

            // Charger les articles de cette agence
            await chargerArticlesParAgence(currentVendeurAgenceId.value);
        }
    } else {
        agenceVendeurNom.value = 'Aucune agence associée';
        console.warn('⚠️ Vendeur sans agence associée');
    }
}

// Fonction pour remplir le nom du vendeur
function remplirNomVendeur() {
    if (form.value.vendeur_id) {
        const vendeur = vendeurs.value.find((v) => v?.id === form.value.vendeur_id);
        if (vendeur) {
            const prenom = vendeur.prenom || '';
            const nom = vendeur.nom || '';
            form.value.vendeur = (prenom + ' ' + nom).trim();
            console.log('✅ Nom du vendeur rempli:', form.value.vendeur);
        } else {
            form.value.vendeur = '';
        }
    } else {
        form.value.vendeur = '';
    }
}

onMounted(async () => {
    await rechargerDonnees();

    // Si l'utilisateur connecté est un commercial, pré-remplir automatiquement
    if (isCurrentUserCommercial.value && currentCommercialId.value) {
        form.value.commercial_id = currentCommercialId.value;
        console.log('✅ Commercial automatiquement sélectionné:', currentCommercialName.value);
    }

    // Si l'utilisateur connecté est un vendeur, pré-remplir automatiquement
    if (isCurrentUserVendeur.value && currentVendeurId.value) {
        form.value.vendeur_id = currentVendeurId.value;
        form.value.vendeur = currentVendeurName.value; // Remplir le nom du vendeur
        console.log('✅ Vendeur automatiquement sélectionné:', currentVendeurId.value, '-', form.value.vendeur);

        // Initialiser l'agence du vendeur et charger les articles
        await initialiserAgenceVendeur();
    }
});

// État des sections accordion
const sectionsExpanded = ref({
    client: true, // Ouvert par défaut
    articles: true, // Ouvert par défaut
    taxes: false, // Fermé par défaut
    paiement: true, // Ouvert par défaut
});

// Fonction pour basculer une section
function toggleSection(section) {
    sectionsExpanded.value[section] = !sectionsExpanded.value[section];
}

const form = ref({
    client_type: 'client',
    client_id: '',
    client_detail: '',
    agence_id: '', // Sera rempli automatiquement avec l'agence du vendeur
    commercial_id: '',
    acheteur: '',
    vendeur_id: '', // Sera rempli automatiquement si l'utilisateur est un vendeur
    vendeur: '', // Gardé pour compatibilité avec le backend
    remise_active: false, // Nouveau champ pour activer la remise
    remise_id: '', // ID de la remise sélectionnée
    motif_remise_id: '', // ID du motif de remise sélectionné
    remise_global: 0, // Gardé pour compatibilité
    escompte_global: 0,
    tva_global: 0,
    precompte_global: 0, // Nouveau champ pour le précompte
    mode_paiement: '',
    acompte: 0,
    commentaire: '',
    articles: [],
});

function addArticle() {
    form.value.articles.push({
        nom: '',
        quantite: 1,
        unite: '',
        type_prix: '',
        prix_vente_ht: 0,
        prix_pour: 'piece', // 'piece' ou 'pack' - précise pour quoi est le prix
        multiplicateur: 0, // Initialisé à 0 pour forcer la saisie (sera mis à 1 en mode "Pièce" automatiquement)
        // Prix disponibles
        prix_grossiste: 0,
        prix_detaillant: 0,
        prix_relationnel: 0,
        prix_passager: 0,
        prix_supermarche: 0,
        prix_caviste: 0,
        prix_special: 0,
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

    // Filtrer les articles déjà sélectionnés dans d'autres lignes
    const articlesDejaSelectionnes = form.value.articles
        .filter((art, idx) => idx !== form.value.articles.indexOf(ligne) && art.nom)
        .map((art) => art.nom);

    const articlesArray = ensureArray(tousLesArticles.value);
    ligne.suggestions = articlesArray.filter(
        (article) =>
            article && article.nom && article.nom.toLowerCase().includes(query.toLowerCase()) && !articlesDejaSelectionnes.includes(article.nom),
    );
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

// Fonction pour vérifier le stock (ignorer pour les services)
function verifierStock(ligne) {
    // Les services n'ont pas de stock, donc pas de vérification nécessaire
    if (ligne.type === 'service') {
        return;
    }
    
    // Calculer la quantité en pièces
    const quantiteEnPieces = getQuantiteEnPieces(ligne);
    
    // Le stock est toujours en pièces
    if (ligne.stock_actuel !== undefined && ligne.stock_actuel !== null && quantiteEnPieces > ligne.stock_actuel) {
        // Ajuster la quantité selon le prix_pour
        const prixPour = ligne.prix_pour || 'piece';
        const multiplicateur = parseFloat(ligne.multiplicateur) || 1;
        
        if (prixPour === 'pack') {
            // Si c'est en packs, réduire à la quantité de packs disponibles
            ligne.quantite = Math.floor(ligne.stock_actuel / multiplicateur);
        } else {
            // Si c'est en pièces, réduire directement
            ligne.quantite = ligne.stock_actuel;
        }
    }
    calculerTotaux();
}

function choisirArticle(index, article) {
    if (!article) return;

    const ligne = form.value.articles[index];
    ligne.nom = article.nom || '';
    ligne.unite = article.unite || '';
    ligne.type_prix = '';
    ligne.prix_vente_ht = article.prix_vente_ht || 0;
    ligne.prix_pour = 'pack'; // Par défaut, les prix en DB sont pour un pack
    
    // Initialiser le multiplicateur à 0 pour forcer la saisie (éviter les oublis)
    // L'utilisateur devra saisir le multiplicateur manuellement
    ligne.multiplicateur = 0;

    // Stocker le type d'article (important pour les services)
    ligne.type = article.type || 'marchandise';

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

    // Prix par défaut : grossiste > détaillant > 0
    // Définir aussi le type_prix pour que la carte correspondante soit mise en évidence
    if (article.prix_grossiste && article.prix_grossiste > 0) {
        ligne.type_prix = 'grossiste';
        ligne.prix_vente_ht = article.prix_grossiste;
        ligne.prix_pour = 'pack'; // Les prix prédéfinis sont pour un pack
    } else if (article.prix_detailant && article.prix_detailant > 0) {
        ligne.type_prix = 'detailant';
        ligne.prix_vente_ht = article.prix_detailant;
        ligne.prix_pour = 'pack'; // Les prix prédéfinis sont pour un pack
    } else {
        ligne.type_prix = '';
        ligne.prix_vente_ht = 0;
    }

    ligne.suggestions = [];

    console.log('📦 Article sélectionné:', article.nom);
    console.log('🔖 Type:', ligne.type);
    console.log('🏢 Stocks par agence:', ligne.stocks_par_agence);
    console.log('💰 Article complet:', article);
    console.log('💰 Prix - Achat:', ligne.prix_achat, 'Grossiste:', ligne.prix_grossiste, 'Détaillant:', ligne.prix_detaillant);

    // Vérifier que la quantité ne dépasse pas le stock (uniquement pour les articles avec stock)
    // Le stock est toujours en pièces, donc on doit convertir la quantité en pièces
    if (ligne.type !== 'service' && ligne.stock_actuel !== null && ligne.stock_actuel !== undefined) {
        const prixPour = ligne.prix_pour || 'pack';
        const multiplicateur = parseFloat(ligne.multiplicateur) || 0;
        
        if (prixPour === 'pack') {
            // Si on facture en packs, vérifier combien de packs complets on peut facturer
            if (multiplicateur > 0) {
                const packsDisponibles = Math.floor(ligne.stock_actuel / multiplicateur);
                if (packsDisponibles === 0) {
                    // Pas assez de stock pour un pack complet, passer en pièces
                    ligne.prix_pour = 'piece';
                    ligne.multiplicateur = 1;
                    ligne.quantite = Math.min(ligne.quantite || 1, ligne.stock_actuel);
                    console.warn(
                        `⚠️ Stock insuffisant pour un pack complet. Stock: ${ligne.stock_actuel} pièces, Pack requis: ${multiplicateur} pièces. Passage en mode "Pièce".`,
                    );
                } else {
                    // Limiter la quantité au nombre de packs disponibles
                    ligne.quantite = Math.min(ligne.quantite || 1, packsDisponibles);
                    console.log(
                        `✅ Packs disponibles: ${packsDisponibles} (${packsDisponibles * multiplicateur} pièces sur ${ligne.stock_actuel} disponibles)`,
                    );
                }
            }
        } else {
            // Si c'est en pièces, s'assurer que la quantité ne dépasse pas le stock
            const quantiteEnPieces = getQuantiteEnPieces(ligne);
            if (quantiteEnPieces > ligne.stock_actuel) {
                ligne.quantite = ligne.stock_actuel;
            }
        }
    }
    
    console.log('📊 Configuration après sélection:', {
        nom: ligne.nom,
        prix_pour: ligne.prix_pour,
        multiplicateur: ligne.multiplicateur,
        quantite: ligne.quantite,
        stock_actuel: ligne.stock_actuel,
        quantite_en_pieces: getQuantiteEnPieces(ligne),
    });
}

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

const onTypePrixChange = (ligne) => {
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
        // Les prix prédéfinis sont toujours pour un pack
        ligne.prix_pour = 'pack';
        ligne.multiplicateur = 0; // Mettre à 0 pour forcer la saisie
        calculerTotaux();
    }
};

// Fonction pour gérer le changement de prix manuel
const onPrixManuelChange = (ligne, event) => {
    let valeur = event.target.value;

    // Remplacer les virgules par des points pour la conversion
    valeur = valeur.replace(/,/g, '.');

    // Enlever les espaces (séparateurs de milliers)
    valeur = valeur.replace(/\s/g, '');

    // Enlever les points utilisés comme séparateurs de milliers (conserver le dernier point comme décimal)
    // Si plusieurs points, garder le dernier comme séparateur décimal
    const pointCount = (valeur.match(/\./g) || []).length;
    if (pointCount > 1) {
        // Garder seulement le dernier point comme séparateur décimal
        const parts = valeur.split('.');
        const decimale = parts.pop();
        valeur = parts.join('') + '.' + decimale;
    }

    ligne.prix_vente_ht = parseFloat(valeur) || 0;
    // Réinitialiser le type de prix prédéfini quand on saisit manuellement
    ligne.type_prix = '';
    calculerTotaux();
};

const calculerTotalLigne = (ligne) => {
    const quantite = ligne.quantite || 0;
    const prixVente = ligne.prix_vente_ht || 0;
    const prixPour = ligne.prix_pour || 'piece';
    const multiplicateur = parseFloat(ligne.multiplicateur) || 1;

    // Calcul : Le prix est déjà pour "prix_pour" (1 pièce ou 1 pack)
    // Le multiplicateur sert uniquement à connaître le nombre de pièces dans un pack (pour le stock)
    // Il ne doit PAS multiplier le montant
    // Si prix_pour = "pack" : Total = Quantité × Prix (prix pour 1 pack)
    // Si prix_pour = "piece" : Total = Quantité × Prix (prix pour 1 pièce)
    return quantite * prixVente;
};

const calculTotalHTBrut = computed(() => {
    return form.value.articles.reduce((total, art) => {
        return total + calculerTotalLigne(art);
    }, 0);
});

const calculRemise = computed(() => {
    return (calculTotalHTBrut.value * (form.value.remise_global || 0)) / 100;
});

const calculEscompte = computed(() => {
    const baseApresRemise = calculTotalHTBrut.value - calculRemise.value;
    return (baseApresRemise * (form.value.escompte_global || 0)) / 100;
});

const calculTotalHT = computed(() => {
    return calculTotalHTBrut.value - calculRemise.value + calculEscompte.value;
});

const calculTVA = computed(() => {
    return (calculTotalHT.value * (form.value.tva_global || 0)) / 100;
});

const calculPrecompte = computed(() => {
    return (calculTotalHT.value * (form.value.precompte_global || 0)) / 100;
});

const calculTTC = computed(() => {
    // TVA et précompte sont ajoutés en augmentation
    return calculTotalHT.value + calculTVA.value + calculPrecompte.value;
});

const calculSolde = computed(() => calculTTC.value - (form.value.acompte || 0));

// Computed property pour le client sélectionné
const clientSelectionne = computed(() => {
    if (!form.value.client_id) return null;
    return clients.value.find((c) => c?.id === form.value.client_id);
});

// Computed property pour le taux de TVA formaté
const tauxTvaFormate = computed(() => {
    if (!form.value.tva_global) return '0';
    return form.value.tva_global.toString();
});

// Fonction pour gérer le changement de client
function onClientChange() {
    // Ne s'applique que pour les clients enregistrés
    if (form.value.client_type === 'client' && form.value.client_id && clientSelectionne.value) {
        // Appliquer automatiquement la TVA et le précompte du client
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
        // Les taux restent inchangés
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
    rechercheClient.value = '';

    // Réinitialiser la TVA selon le type de client
    if (form.value.client_type === 'comptoir') {
        // Pour les clients comptoir, laisser la TVA à 0 pour permettre la saisie manuelle
        form.value.tva_global = 0;
    } else {
        // Pour les clients enregistrés, réinitialiser la TVA
        form.value.tva_global = 0;
    }
}

// Autocomplétion des clients
function rechercherClients() {
    const terme = rechercheClient.value;

    if (!terme || terme.length === 0) {
        clientSuggestions.value = clients.value.slice(0, 20);
        return;
    }

    clientSuggestions.value = clients.value
        .filter(
            (client) =>
                (client.nom && client.nom.toLowerCase().includes(terme.toLowerCase())) ||
                (client.code && client.code.toLowerCase().includes(terme.toLowerCase())),
        )
        .slice(0, 20);
}

function selectionnerClient(client) {
    form.value.client_id = client.id;
    rechercheClient.value = client.nom;
    showClientSuggestions.value = false;
    onClientChange(); // clientSelectionne sera mis à jour automatiquement via le computed
}

function clearClientSelection() {
    form.value.client_id = '';
    rechercheClient.value = '';
    form.value.client_detail = ''; // Vider les précisions complémentaires
    form.value.tva_global = 0;
    form.value.precompte_global = 0;
}

function masquerSuggestionsClient() {
    setTimeout(() => {
        showClientSuggestions.value = false;
    }, 200);
}

// Autocomplétion des commerciaux
function rechercherCommerciaux() {
    const terme = rechercheCommercial.value;

    if (!terme || terme.length === 0) {
        commercialSuggestions.value = commerciaux.value;
        return;
    }

    commercialSuggestions.value = commerciaux.value
        .filter((commercial) => {
            const nom = (commercial.nom || '').toLowerCase();
            const prenom = (commercial.prenom || '').toLowerCase();
            const nomComplet = `${nom} ${prenom}`.trim();
            const code = (commercial.code || '').toLowerCase();
            const email = (commercial.email || '').toLowerCase();
            const telephone = (commercial.telephone || '').toLowerCase();
            const telephonePortable = (commercial.telephone_portable || '').toLowerCase();
            const matricule = (commercial.matricule || '').toLowerCase();
            const termeLower = terme.toLowerCase();

            // Recherche dans le nom, prénom, nom complet, code, email, téléphone ou matricule
            return nom.includes(termeLower) || 
                   prenom.includes(termeLower) || 
                   nomComplet.includes(termeLower) ||
                   code.includes(termeLower) ||
                   email.includes(termeLower) ||
                   telephone.includes(termeLower) ||
                   telephonePortable.includes(termeLower) ||
                   matricule.includes(termeLower);
        });
}

function selectionnerCommercial(commercial) {
    commercialSelectionne.value = commercial;
    form.value.commercial_id = commercial.id;
    rechercheCommercial.value = `${commercial.nom} ${commercial.prenom}`;
    showCommercialSuggestions.value = false;
}

function clearCommercialSelection() {
    commercialSelectionne.value = null;
    form.value.commercial_id = '';
    rechercheCommercial.value = '';
}

function masquerSuggestionsCommercial() {
    setTimeout(() => {
        showCommercialSuggestions.value = false;
    }, 200);
}

// Autocomplétion des vendeurs (pour le modal)
function rechercherVendeurs() {
    const terme = rechercheVendeur.value;

    if (!terme || terme.length === 0) {
        vendeurSuggestions.value = vendeurs.value.slice(0, 20);
        showVendeurSuggestions.value = true;
        return;
    }

    vendeurSuggestions.value = vendeurs.value
        .filter((vendeur) => {
            const nomComplet = vendeur.nom_complet || `${vendeur.nom || ''} ${vendeur.prenom || ''}`.trim();
            const code = vendeur.code || '';
            const email = vendeur.email || '';

            return (
                nomComplet.toLowerCase().includes(terme.toLowerCase()) ||
                code.toLowerCase().includes(terme.toLowerCase()) ||
                email.toLowerCase().includes(terme.toLowerCase())
            );
        })
        .slice(0, 20);

    showVendeurSuggestions.value = true;
}

function selectionnerVendeurModal(vendeur) {
    form.value.vendeur_id = vendeur.id;
    const nomComplet = vendeur.nom_complet || `${vendeur.nom || ''} ${vendeur.prenom || ''}`.trim();
    form.value.vendeur = nomComplet;
    rechercheVendeur.value = nomComplet;

    // Fermer le modal
    showVendeurModal.value = false;
    showVendeurSuggestions.value = false;

    // Continuer avec la validation
    continuerValidation();
}

function fermerModalVendeur() {
    showVendeurModal.value = false;
    rechercheVendeur.value = '';
    vendeurSuggestions.value = [];
    showVendeurSuggestions.value = false;
}

// Autocomplétion des caisses (pour le modal)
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

function selectionnerCaisseModal(caisse) {
    caisseSelectionnee.value = caisse;
    rechercheCaisse.value = caisse.nom || caisse.nom_caisse;

    console.log('✅ Caisse sélectionnée:', caisse.nom || caisse.nom_caisse, '- ID:', caisse.id);
    console.log('📝 Cette caisse servira pour créer le mouvement de caisse lors de la validation');

    // Fermer le modal
    showCaisseModal.value = false;
    showCaisseSuggestions.value = false;

    // Continuer avec la validation de la facture
    procederEnregistrementFacture();
}

function fermerModalCaisse() {
    showCaisseModal.value = false;
    rechercheCaisse.value = '';
    caisseSuggestions.value = [];
    showCaisseSuggestions.value = false;
}

// Fonction pour continuer la validation après sélection du vendeur
function continuerValidation() {
    // Remplir le nom du vendeur
    remplirNomVendeur();

    // Continuer avec le reste de la validation (récapitulatif)
    recapitulatif.value = {
        client:
            form.value.client_type === 'comptoir'
                ? `Client Comptoir - ${form.value.client_detail}`
                : clients.value.find((c) => c?.id === form.value.client_id)?.nom || 'Non défini',
        agence:
            autresAgencesActive.value && agenceManuelleSelectionnee.value
                ? agenceManuelleSelectionnee.value.libelle || agenceManuelleSelectionnee.value.nom
                : agences.value.find((a) => a?.id === form.value.agence_id)?.libelle || agenceVendeurNom.value || 'Non défini',
        commercial: commerciaux.value.find((c) => c?.id === form.value.commercial_id)?.nom || 'Non défini',
        acheteur: form.value.acheteur,
        vendeur: (() => {
            const vendeur = vendeurs.value.find((v) => v?.id === form.value.vendeur_id);
            return vendeur ? vendeur.nom_complet || (vendeur.prenom || '') + ' ' + (vendeur.nom || '') : 'Non défini';
        })(),
        totalHT: totalHTFormate.value,
        tva: totalTVAFormate.value,
        ttc: totalTTCFormate.value,
        acompte: formaterPrix(form.value.acompte || 0),
        solde: soldeFormate.value,
        articles: form.value.articles,
        paiement: getModePaiementLabel(form.value.mode_paiement),
    };
    showRecapModal.value = true;
}

// Autocomplétion des agences
function rechercherAgences() {
    const terme = rechercheAgence.value?.trim() || '';
    
    // Toujours afficher les suggestions quand on tape
    showAgenceSuggestions.value = true;

    // Si pas de terme, afficher toutes les agences (limitées à 20)
    if (terme.length === 0) {
        agenceSuggestions.value = agences.value.slice(0, 20);
        return;
    }

    // Filtrer dès la première lettre - inclure tous les types (agences, magasins, dépôts, entrepôts)
    agenceSuggestions.value = agences.value
        .filter((agence) => {
            const libelle = (agence.libelle || '').toLowerCase();
            const nom = (agence.nom || '').toLowerCase();
            const code = (agence.code || '').toLowerCase();
            const typeAgence = (agence.type_agence || '').toLowerCase();
            const termeLower = terme.toLowerCase();
            
            // Recherche dans le libellé, nom, code ou type d'agence
            return libelle.includes(termeLower) || 
                   nom.includes(termeLower) || 
                   code.includes(termeLower) ||
                   typeAgence.includes(termeLower);
        })
        .slice(0, 20);
}

async function selectionnerAgence(agence) {
    agenceManuelleSelectionnee.value = agence;
    rechercheAgence.value = agence.libelle || agence.nom;
    showAgenceSuggestions.value = false;

    // Mettre à jour l'agence dans le formulaire
    form.value.agence_id = agence.id;

    // Régénérer le numéro de facture avec l'agence et la ville sélectionnées
    numeroFacture.value = genererNumeroFacture(agence.id, agence.ville_id);
    console.log('📄 Numéro de facture régénéré:', numeroFacture.value);

    // Charger les articles de cette agence
    await chargerArticlesParAgence(agence.id);

    console.log('✅ Agence manuelle sélectionnée:', agence.libelle || agence.nom, '- ID:', agence.id);
    console.log('🏙️ ID de la ville:', agence.ville_id);
}

function clearAgenceSelection() {
    agenceManuelleSelectionnee.value = null;
    rechercheAgence.value = '';

    // Revenir à l'agence automatique du vendeur
    if (currentVendeurAgenceId.value) {
        form.value.agence_id = currentVendeurAgenceId.value;

        // Régénérer le numéro de facture avec l'agence du vendeur
        const agence = agences.value.find((a) => a.id === currentVendeurAgenceId.value);
        if (agence) {
            numeroFacture.value = genererNumeroFacture(agence.id, agence.ville_id);
            console.log('📄 Numéro de facture régénéré (retour agence vendeur):', numeroFacture.value);
        }

        chargerArticlesParAgence(currentVendeurAgenceId.value);
    } else {
        form.value.agence_id = '';
        tousLesArticles.value = [];
    }
}

function masquerSuggestionsAgence() {
    setTimeout(() => {
        showAgenceSuggestions.value = false;
    }, 200);
}

// Gérer les touches du clavier pour la navigation dans les suggestions d'agences
function handleAgenceKeydown(event) {
    if (event.key === 'Escape') {
        showAgenceSuggestions.value = false;
    }
    // Les autres touches (Enter, ArrowDown, ArrowUp) peuvent être gérées ici si nécessaire
}

// Fonction pour gérer le changement de l'état de la checkbox "Autres agences"
async function onAutresAgencesChange() {
    if (autresAgencesActive.value) {
        // Case cochée : permettre la sélection manuelle
        console.log("🔄 Activation de la sélection manuelle d'agence");
        // Réinitialiser la sélection manuelle
        agenceManuelleSelectionnee.value = null;
        rechercheAgence.value = '';
        // Vider les articles en attendant la sélection d'une agence
        tousLesArticles.value = [];
    } else {
        // Case décochée : revenir à l'agence automatique
        console.log("🔄 Retour à l'agence automatique");
        agenceManuelleSelectionnee.value = null;
        rechercheAgence.value = '';

        // Réinitialiser à l'agence du vendeur
        if (currentVendeurAgenceId.value) {
            form.value.agence_id = currentVendeurAgenceId.value;

            // Régénérer le numéro de facture avec l'agence du vendeur
            const agence = agences.value.find((a) => a.id === currentVendeurAgenceId.value);
            if (agence) {
                numeroFacture.value = genererNumeroFacture(agence.id, agence.ville_id);
                console.log('📄 Numéro de facture régénéré (retour agence automatique):', numeroFacture.value);
            }

            await chargerArticlesParAgence(currentVendeurAgenceId.value);
        }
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

    // Le commercial est maintenant optionnel, donc pas de vérification

    // Vérifier l'agence
    if (!form.value.agence_id) {
        erreurs.push('Veuillez sélectionner une agence');
    }

    // Vérifier l'acheteur
    if (!form.value.acheteur.trim()) {
        erreurs.push("Veuillez saisir le nom de l'acheteur");
    }

    // Vérifier le vendeur - Si l'utilisateur n'est pas un vendeur et qu'aucun vendeur n'est sélectionné
    if (!form.value.vendeur_id) {
        // Si l'utilisateur n'est pas un vendeur, ouvrir le modal de sélection
        if (!isCurrentUserVendeur.value) {
            // Ne pas ajouter à erreurs, on va ouvrir le modal
            // On valide d'abord les autres champs
        } else {
            // Si c'est un vendeur mais que vendeur_id n'est pas rempli (cas anormal)
            erreurs.push('Veuillez sélectionner un vendeur');
        }
    } else {
        // Remplir le nom du vendeur avant validation
        remplirNomVendeur();
    }

    // Vérifier le mode de paiement
    if (!form.value.mode_paiement) {
        erreurs.push('Veuillez sélectionner un mode de paiement');
    }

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

    // Vérifier que les articles en mode "Pack" ont un multiplicateur valide (> 0 et > 1)
    const articlesAvecMultiplicateurInvalide = form.value.articles.filter(
        (art) =>
            art.nom &&
            art.type !== 'service' &&
            art.prix_pour === 'pack' &&
            (!art.multiplicateur || art.multiplicateur === 0 || art.multiplicateur === 1),
    );
    if (articlesAvecMultiplicateurInvalide.length > 0) {
        const nomsArticles = articlesAvecMultiplicateurInvalide.map((art) => art.nom).join(', ');
        erreurs.push(`Les articles suivants facturés en "Pack" doivent avoir un multiplicateur valide (> 1) : ${nomsArticles}`);
    }

    // Afficher les erreurs s'il y en a
    if (erreurs.length > 0) {
        alert('Erreurs de validation :\n' + erreurs.join('\n'));
        return;
    }

    // Vérifier si tous les articles ont un stock suffisant (exclure les services)
    const articlesSansStock = form.value.articles.filter(
        (art) =>
            art.nom &&
            art.type !== 'service' && // Exclure les services de la vérification de stock
            art.stock_actuel !== null &&
            art.stock_actuel !== undefined &&
            getQuantiteEnPieces(art) > art.stock_actuel,
    );

    if (articlesSansStock.length > 0) {
        const nomsArticles = articlesSansStock.map((art) => art.nom).join(', ');
        alert(`Impossible de valider la facture. Les articles suivants dépassent le stock disponible : ${nomsArticles}`);
        return;
    }

    // Si aucun vendeur n'est sélectionné et que l'utilisateur n'est pas un vendeur, ouvrir le modal
    if (!form.value.vendeur_id && !isCurrentUserVendeur.value) {
        showVendeurModal.value = true;
        rechercherVendeurs(); // Charger la liste des vendeurs
        return;
    }

    recapitulatif.value = {
        client:
            form.value.client_type === 'comptoir'
                ? `Client Comptoir - ${form.value.client_detail}`
                : clients.value.find((c) => c?.id === form.value.client_id)?.nom || 'Non défini',
        agence:
            autresAgencesActive.value && agenceManuelleSelectionnee.value
                ? agenceManuelleSelectionnee.value.libelle || agenceManuelleSelectionnee.value.nom
                : agences.value.find((a) => a?.id === form.value.agence_id)?.libelle || agenceVendeurNom.value || 'Non défini',
        commercial: commerciaux.value.find((c) => c?.id === form.value.commercial_id)?.nom || 'Non défini',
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
        paiement: getModePaiementLabel(form.value.mode_paiement),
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
        mode_paiement: '',
        acompte: 0,
        articles: [],
    };

    // Réinitialiser aussi la sélection de caisse
    caisseSelectionnee.value = null;

    // Réinitialiser les variables de sélection d'agence
    autresAgencesActive.value = false;
    agenceManuelleSelectionnee.value = null;
    rechercheAgence.value = '';
    showAgenceSuggestions.value = false;

    // Mettre à jour la date actuelle
    dateActuelle.value = new Date().toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    });

    // Vider la liste des articles
    tousLesArticles.value = [];

    // Recharger les données et réinitialiser l'agence du vendeur
    rechargerDonnees().then(() => {
        // Réinitialiser l'agence du vendeur et le numéro de facture
        if (isCurrentUserVendeur.value && currentVendeurId.value) {
            // Remettre le vendeur automatiquement
            form.value.vendeur_id = currentVendeurId.value;
            form.value.vendeur = currentVendeurName.value;
            console.log('✅ Vendeur réinitialisé après reset:', form.value.vendeur);

            // Réinitialiser l'agence
            initialiserAgenceVendeur();
        } else {
            // Si ce n'est pas un vendeur, générer un numéro de facture par défaut
            numeroFacture.value = genererNumeroFacture();
        }
    });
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
            const totalHT = calculTotalHTBrut.value;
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
        non_specifie: 'Non spécifié',
    };
    return labels[libelle] || libelle;
}

async function confirmerFacture() {
    try {
        // Créer le payload avec tous les champs nécessaires
        // Note: La sélection de caisse se fera lors de la VALIDATION de la facture, pas à sa création en brouillon
        const payload = {
            client_type: form.value.client_type,
            client_id: form.value.client_id,
            client_detail: form.value.client_detail,
            agence_id: form.value.agence_id,
            commercial_id: form.value.commercial_id,
            acheteur: form.value.acheteur,
            vendeur_id: form.value.vendeur_id,
            vendeur: form.value.vendeur,
            type_document: 'bon_livraison', // Définir explicitement le type de document
            remise_active: form.value.remise_active,
            remise_id: form.value.remise_id,
            motif_remise_id: form.value.motif_remise_id,
            remise_global: form.value.remise_global,
            escompte_global: form.value.escompte_global,
            tva_global: form.value.tva_global,
            precompte_global: form.value.precompte_global,
            mode_paiement: form.value.mode_paiement,
            acompte: form.value.acompte,
            articles: form.value.articles,
        };

        // Ajouter les informations de remise si activée
        if (form.value.remise_active) {
            payload.remise_info = {
                remise_id: form.value.remise_id,
                motif_remise_id: form.value.motif_remise_id,
                justification: getMotifDescription(motifSelectionne.value) || '',
                remise_selectionnee: remiseSelectionnee.value,
                motif_selectionne: motifSelectionne.value,
            };
        }

        // Debug: afficher le payload pour vérification
        console.log('Payload envoyé:', payload);
        console.log('Client detail:', form.value.client_detail);
        console.log('Client type:', form.value.client_type);

        // Validation supplémentaire avant envoi
        if (form.value.client_type === 'comptoir' && !form.value.client_detail.trim()) {
            throw new Error('Les détails du client comptoir sont requis');
        }

        const response = await axiosInstance.post('/vente-articles', payload);

        // Utiliser le système de toast pour le succès
        if (window.$toast) {
            window.$toast.success(
                `Facture enregistrée en brouillon ! Numéro : ${response.data.code_facture}\nStatut : Brouillon (en attente de validation)`,
            );
        } else {
            alert(`Facture enregistrée en brouillon.\nNuméro : ${response.data.code_facture}\nStatut : Brouillon (en attente de validation)`);
        }
        resetForm();
        await rechargerDonnees(); // Recharger les données après la validation
    } catch (error) {
        console.error("Erreur d'enregistrement :", error);
        // Utiliser le système de toast pour l'erreur
        if (window.$toast) {
            window.$toast.error("Erreur lors de l'enregistrement de la facture");
        } else {
            alert("Erreur lors de l'enregistrement.");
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
