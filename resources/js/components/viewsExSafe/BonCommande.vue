<template>
    <div class="space-y-8 rounded-2xl border border-gray-200 bg-white p-6 shadow-xl">
        <h2 class="flex items-center gap-2 text-2xl font-bold text-green-700">
            <FileText class="h-6 w-6 text-green-500" />
            {{ isEditMode ? 'Modifier le Bon de Commande' : 'Bon de Commande' }}
        </h2>

        <!-- Indicateur de chargement -->
        <div v-if="isLoading" class="flex items-center justify-center py-8">
            <div class="h-8 w-8 animate-spin rounded-full border-b-2 border-green-600"></div>
            <span class="ml-3 text-gray-600">Chargement des données...</span>
        </div>

        <!-- Contenu principal -->
        <div v-if="!isLoading">
            <!-- Note informative sur le Bon de Commande -->
            <div class="mb-4 rounded-lg border border-green-200 bg-green-50 p-4">
                <div class="flex items-center gap-2">
                    <div class="flex h-6 w-6 items-center justify-center rounded-full bg-green-100">
                        <span class="text-sm font-bold text-green-600">ℹ️</span>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-green-800">Bon de Commande en brouillon</p>
                        <p class="text-xs text-green-600">
                            Ce Bon de Commande sera créé en brouillon. Il devra être confirmé puis validé avant conversion en facture.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Numéro du bon de commande -->
            <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <label class="block text-sm font-medium text-green-800">
                            <Hash class="mr-1 inline h-4 w-4" />
                            Numéro du Bon de Commande
                        </label>
                        <p class="font-mono text-lg font-bold text-green-900">
                            {{ numeroBonCommande }}
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm text-green-600">
                            {{ isEditMode ? 'Numéro existant conservé' : (form.reference_externe ? 'Généré depuis référence' : 'Généré automatiquement') }}
                        </p>
                        <p class="text-xs text-green-500">{{ dateActuelle }}</p>
                    </div>
                </div>
            </div>

            <!-- Document de référence (optionnel) -->
            <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                <label class="mb-2 block text-sm font-medium text-gray-700">
                    <FileText class="mr-1 inline h-4 w-4" />
                    Document de référence (optionnel)
                </label>
                <p class="text-xs text-gray-500 mb-2">Si vous saisissez un numéro de proforma (ex: PR...), le numéro du BC sera généré à partir de celui-ci</p>
                <div class="relative" style="z-index: 50">
                    <input
                        v-model="form.reference_externe"
                        @input="rechercherProformas"
                        @focus="showProformaSuggestions = true"
                        @blur="masquerSuggestionsProforma"
                        type="text"
                        class="w-full rounded-lg border px-3 py-2 shadow-sm focus:ring focus:ring-green-200"
                        placeholder="Ex: PR0102251012143025"
                    />
                    <!-- Suggestions de proformas -->
                    <div
                        v-if="showProformaSuggestions && proformaSuggestions.length > 0"
                        class="absolute z-[100] mt-1 max-h-60 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-2xl"
                        style="top: 100%; left: 0"
                    >
                        <div
                            v-for="proforma in proformaSuggestions"
                            :key="proforma.id"
                            @mousedown="selectionnerProforma(proforma)"
                            class="cursor-pointer border-b px-3 py-2 last:border-b-0 hover:bg-green-50"
                        >
                            <div class="font-medium text-gray-900">{{ proforma.code_proforma || proforma.code_facture }}</div>
                            <div class="text-xs text-gray-600">
                                Client: {{ proforma.client?.nom || proforma.client_detail || 'N/A' }} - 
                                {{ formatMontant(proforma.total_ttc) }} FCFA
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Zone Client -->
            <div class="grid gap-6 md:grid-cols-3">
                <!-- Type de client -->
                <div>
                    <label class="mb-1 block font-medium text-gray-700">
                        <Users class="mr-1 inline h-4 w-4" />
                        Type de client <span class="text-red-500">*</span>
                    </label>
                    <select
                        v-model="form.client_type"
                        @change="onClientTypeChange"
                        class="w-full rounded-lg border px-3 py-2 shadow-sm focus:ring focus:ring-green-200"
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
                    <!-- Debug: afficher le nombre de clients -->
                    <p v-if="clients.length === 0" class="text-xs text-red-500 mb-1">
                        ⚠️ Aucun client chargé. Vérifiez la console (F12).
                    </p>
                    <p v-else class="text-xs text-green-600 mb-1">
                        ✓ {{ clients.length }} client(s) disponible(s)
                    </p>
                    <input
                        v-model="rechercheClient"
                        @input="rechercherClients"
                        @focus="showClientSuggestions = true; rechercherClients()"
                        @blur="masquerSuggestionsClient"
                        type="text"
                        class="w-full rounded-lg border px-3 py-2 shadow-sm focus:ring focus:ring-green-200"
                        placeholder="Rechercher un client..."
                    />
                    <!-- Suggestions de clients -->
                    <div
                        v-if="showClientSuggestions && clientSuggestions.length > 0"
                        class="absolute z-[100] mt-1 max-h-60 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-2xl"
                        style="top: 100%; left: 0"
                    >
                        <div
                            v-for="client in clientSuggestions"
                            :key="client.id"
                            @mousedown="selectionnerClient(client)"
                            class="cursor-pointer border-b px-3 py-2 last:border-b-0 hover:bg-green-50"
                        >
                            <div class="font-medium text-gray-900">{{ client.nom }}</div>
                            <div class="text-xs text-gray-600">
                                Code: {{ client.code }}
                                <span v-if="client.taux_tva" class="ml-2">
                                    - TVA: {{ client.taux_tva.taux_tva }}%
                                </span>
                            </div>
                        </div>
                    </div>
                    <!-- Client sélectionné -->
                    <div v-if="clientSelectionne" class="mt-2 rounded-lg border border-green-200 bg-green-50 p-2">
                        <div class="flex items-center justify-between">
                            <div class="text-sm">
                                <span class="font-semibold text-green-800">Client :</span>
                                <span class="ml-1 text-green-700">{{ clientSelectionne.nom }}</span>
                            </div>
                            <button
                                @click="clearClientSelection"
                                class="text-xs text-red-600 hover:text-red-800 hover:underline"
                            >
                                Changer
                            </button>
                        </div>
                    </div>
                </div>

                <div v-else class="md:col-span-2">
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

                <!-- Commercial (seulement si client type = client) -->
                <div v-if="form.client_type === 'client'">
                    <label class="mb-1 block font-medium text-gray-700">
                        <UserCheck class="mr-1 inline h-4 w-4" />
                        Commercial
                    </label>
                    <div class="w-full rounded-lg border bg-gray-50 px-3 py-2 text-gray-700">
                        <span>{{ currentUserName }}</span>
                        <input type="hidden" v-model="form.commercial_id" />
                    </div>
                </div>
            </div>

            <!-- Acheteur -->
            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <label class="mb-1 block font-medium text-gray-700">
                        <User class="mr-1 inline h-4 w-4" />
                        Acheteur <span class="text-red-500">*</span>
                    </label>
                    <input type="text" v-model="form.acheteur" class="w-full rounded-lg border px-3 py-2 shadow-sm" placeholder="Nom de l'acheteur" />
                </div>
            </div>

            <!-- Sélection d'agence OBLIGATOIRE -->
            <div class="mb-4 rounded-lg border-2 border-green-300 bg-green-50 p-4">
                <div class="relative">
                    <label class="mb-1 block font-semibold text-green-800">
                        <Building class="mr-1 inline h-5 w-5" />
                        Agence <span class="text-red-500">*</span>
                    </label>
                    <p class="text-xs text-green-600 mb-2">La sélection d'une agence est obligatoire pour créer un bon de commande</p>
                    <select
                        v-model="form.agence_id"
                        @change="onAgenceChange"
                        :disabled="!isSuperAdmin && !isVendeur"
                        class="w-full rounded-lg border-2 border-green-400 px-3 py-2 shadow-sm focus:ring focus:ring-green-200"
                        :class="{ 'bg-gray-100 cursor-not-allowed': !isSuperAdmin && !isVendeur }"
                    >
                        <option disabled value="">-- Choisissez une agence --</option>
                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                            {{ agence.libelle || agence.nom }}
                        </option>
                    </select>
                </div>
            </div>

            <!-- Articles -->
            <div>
                <div class="mb-3 flex items-center justify-between border-b pb-2">
                    <div>
                        <h3 class="flex items-center gap-2 text-lg font-semibold text-gray-800">
                            <Boxes class="h-5 w-5 text-green-500" />
                            Articles <span class="text-red-500">*</span>
                        </h3>
                        <p v-if="form.agence_id && articlesParAgence.length > 0" class="text-xs text-green-600 mt-1">
                            ✓ {{ articlesParAgence.length }} article(s) en stock dans cette agence
                        </p>
                        <p v-else-if="form.agence_id" class="text-xs text-orange-600 mt-1">
                            ⏳ Chargement des articles pour cette agence...
                        </p>
                    </div>
                    <button
                        @click="addArticle"
                        :disabled="!form.agence_id"
                        :class="[
                            'flex items-center gap-2 rounded-lg px-4 py-1.5 text-white shadow transition-all',
                            form.agence_id 
                                ? 'bg-green-600 hover:bg-green-700 cursor-pointer' 
                                : 'bg-gray-400 cursor-not-allowed opacity-60'
                        ]"
                        :title="!form.agence_id ? 'Veuillez d\'abord sélectionner une agence' : 'Ajouter un article'"
                    >
                        <Plus class="h-4 w-4" />
                        Ajouter un article
                    </button>
                </div>
                
                <!-- Message si aucune agence sélectionnée -->
                <div v-if="!form.agence_id && form.articles.length === 0" 
                     class="mb-4 rounded-lg border border-orange-200 bg-orange-50 p-4 text-center">
                    <p class="text-sm font-medium text-orange-800">
                        ⚠️ Veuillez d'abord sélectionner une agence pour ajouter des articles
                    </p>
                </div>

                <div
                    v-for="(ligne, index) in form.articles"
                    :key="index"
                    class="grid grid-cols-1 items-end gap-3 border-b border-gray-100 py-3 md:grid-cols-7"
                >
                    <!-- Article -->
                    <div class="relative md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-gray-600">Article</label>
                        <input
                            v-model="ligne.nom"
                            @input="rechercherArticles(ligne)"
                            @focus="rechercherArticles(ligne)"
                            @blur="masquerSuggestionsArticle(ligne)"
                            type="text"
                            class="w-full rounded border px-3 py-2 shadow-sm"
                            :disabled="!form.agence_id"
                            placeholder="Rechercher un article..."
                        />
                        <!-- Suggestions d'articles -->
                        <div
                            v-if="ligne.showSuggestions && ligne.suggestions && ligne.suggestions.length > 0"
                            class="absolute z-30 mt-1 max-h-48 w-full overflow-y-auto rounded-lg border bg-white shadow-lg"
                        >
                            <div
                                v-for="article in ligne.suggestions"
                                :key="article.id"
                                @mousedown="selectionnerArticle(ligne, article)"
                                class="cursor-pointer border-b px-3 py-2 last:border-b-0 hover:bg-green-50"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="font-medium text-gray-900">{{ article.nom }}</div>
                                        <div class="text-xs text-gray-600">
                                            Code: {{ article.code }} - Prix: {{ formatMontant(article.prix_vente_ht) }} FCFA
                                        </div>
                                    </div>
                                    <div class="ml-2 rounded bg-green-100 px-2 py-1 text-xs font-semibold text-green-700">
                                        📦 {{ article.stock_actuel || 0 }} {{ article.unite || '' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quantité -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-600">Quantité</label>
                        <input
                            v-model.number="ligne.quantite"
                            @input="calculerLigne(ligne)"
                            type="number"
                            step="0.01"
                            min="0.01"
                            class="w-full rounded border px-3 py-2 shadow-sm"
                        />
                    </div>

                    <!-- Prix pour -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-600">
                            Prix pour
                        </label>
                        <select
                            v-model="ligne.prix_pour"
                            @change="onPrixPourChange(ligne)"
                            class="w-full rounded border px-3 py-2 shadow-sm"
                        >
                            <option value="piece">🔹 1 Pièce</option>
                            <option value="pack">📦 1 Pack</option>
                        </select>
                    </div>

                    <!-- Multiplicateur -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-600">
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
                                'w-full rounded border px-3 py-2 shadow-sm text-center',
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
                        <div class="mt-0.5 text-xs text-gray-500">Ex: 0.5, 3, 5, 10, 12, 24...</div>
                    </div>

                    <!-- Prix HT avec sélecteur -->
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-gray-600">Prix {{ facturationTTC ? 'TTC' : 'HT' }}</label>
                        <div class="flex gap-2 mb-1">
                            <!-- Menu déroulant des types de prix -->
                            <select
                                v-model="ligne.type_prix"
                                @change="onTypePrixChange(ligne)"
                                class="flex-1 rounded border px-3 py-2 shadow-sm text-sm"
                            >
                                <option value="">-- Type de prix --</option>
                                <option v-if="ligne.prix_grossiste" value="grossiste">
                                    Grossiste - {{ formatMontant(ligne.prix_grossiste) }} FCFA
                                </option>
                                <option v-if="ligne.prix_detailant" value="detailant">
                                    Détaillant - {{ formatMontant(ligne.prix_detailant) }} FCFA
                                </option>
                                <option v-if="ligne.prix_relationnel" value="relationnel">
                                    Relationnel - {{ formatMontant(ligne.prix_relationnel) }} FCFA
                                </option>
                                <option v-if="ligne.prix_passager" value="passager">
                                    Passager - {{ formatMontant(ligne.prix_passager) }} FCFA
                                </option>
                                <option v-if="ligne.prix_supermarche" value="supermarche">
                                    Supermarché - {{ formatMontant(ligne.prix_supermarche) }} FCFA
                                </option>
                                <option v-if="ligne.prix_caviste" value="caviste">
                                    Caviste - {{ formatMontant(ligne.prix_caviste) }} FCFA
                                </option>
                                <option v-if="ligne.prix_special" value="special">
                                    Spécial - {{ formatMontant(ligne.prix_special) }} FCFA
                                </option>
                            </select>
                            
                            <!-- Champ de saisie manuel -->
                            <input
                                v-model.number="ligne.prix_vente_ht"
                                @input="calculerLigne(ligne)"
                                type="number"
                                step="0.01"
                                min="0"
                                placeholder="Prix manuel"
                                class="flex-1 rounded border px-3 py-2 shadow-sm"
                            />
                        </div>
                        
                        <!-- Indication du prix pour -->
                        <div class="text-xs text-gray-500 mt-1">
                            💰 Prix unitaire {{ facturationTTC ? 'TTC' : 'HT' }} ({{ ligne.prix_pour === 'piece' ? 'pour 1 pièce' : 'pour 1 pack' }})
                        </div>
                    </div>

                    <!-- Total ligne -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-600">
                            Total {{ facturationTTC ? 'TTC' : 'HT' }}
                        </label>
                        <input
                            :value="formatMontant(facturationTTC ? (ligne.total_ligne_ttc || 0) : (ligne.total_ligne_ht || 0))"
                            type="text"
                            class="w-full rounded border bg-gray-50 px-3 py-2 shadow-sm font-semibold"
                            readonly
                        />
                    </div>

                    <!-- Bouton supprimer -->
                    <div class="flex items-end">
                        <button
                            @click="removeArticle(index)"
                            class="rounded-lg bg-red-500 px-3 py-2 text-white hover:bg-red-600"
                            title="Supprimer"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Remises et taxes globales -->
            <div class="grid gap-6 md:grid-cols-4">
                <div>
                    <label class="mb-1 block font-medium text-gray-700">Remise globale (%)</label>
                    <input
                        v-model.number="form.remise"
                        @input="calculerTotaux"
                        type="number"
                        step="0.01"
                        min="0"
                        max="100"
                        class="w-full rounded-lg border px-3 py-2 shadow-sm"
                    />
                </div>
                <div>
                    <label class="mb-1 block font-medium text-gray-700">Escompte (%)</label>
                    <input
                        v-model.number="form.escompte"
                        @input="calculerTotaux"
                        type="number"
                        step="0.01"
                        min="0"
                        max="100"
                        class="w-full rounded-lg border px-3 py-2 shadow-sm"
                    />
                </div>
                <div>
                    <label class="mb-1 block font-medium text-gray-700">TVA globale (%)</label>
                    <input
                        v-model.number="form.tva"
                        @input="calculerTotaux"
                        type="number"
                        step="0.01"
                        min="0"
                        class="w-full rounded-lg border px-3 py-2 shadow-sm"
                    />
                </div>
                <div>
                    <label class="mb-1 block font-medium text-gray-700">Précompte (%)</label>
                    <input
                        v-model.number="form.precompte"
                        @input="calculerTotaux"
                        type="number"
                        step="0.01"
                        min="0"
                        class="w-full rounded-lg border px-3 py-2 shadow-sm"
                    />
                </div>
            </div>

            <!-- Mode de paiement -->
            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <label class="mb-1 block font-medium text-gray-700">
                        <CreditCard class="mr-1 inline h-4 w-4" />
                        Mode de paiement <span class="text-red-500">*</span>
                    </label>
                    <select
                        v-model="form.mode_paiement_id"
                        @change="onModePaiementChange"
                        class="w-full rounded-lg border px-3 py-2 shadow-sm focus:ring focus:ring-green-200"
                    >
                        <option disabled value="">-- Choisissez un mode de paiement --</option>
                        <option v-for="mode in modesPaiement" :key="mode.id" :value="mode.id">
                            {{ mode.libelle }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block font-medium text-gray-700">Date de livraison souhaitée</label>
                    <input
                        v-model="form.date_livraison_souhaitee"
                        type="date"
                        class="w-full rounded-lg border px-3 py-2 shadow-sm"
                    />
                </div>
            </div>

            <!-- Commentaire -->
            <div>
                <label class="mb-1 block font-medium text-gray-700">Commentaire</label>
                <textarea
                    v-model="form.commentaire"
                    class="w-full rounded-lg border px-3 py-2 shadow-sm"
                    rows="3"
                    placeholder="Commentaires ou notes..."
                ></textarea>
            </div>

            <!-- Totaux -->
            <div class="rounded-lg border-2 border-green-300 bg-green-50 p-4">
                <h3 class="mb-3 text-lg font-semibold text-green-800">Récapitulatif</h3>
                <SalesDocumentFilledFields :document="form" class="mb-4" />
                <!-- Indicateur mode TTC -->
                <div v-if="facturationTTC" class="mb-3 rounded-lg border-2 border-blue-300 bg-blue-50 p-2 text-center">
                    <span class="text-xs font-semibold text-blue-700">ℹ️ Mode TTC activé - Les prix saisis sont TTC</span>
                </div>
                
                <div class="grid gap-2 text-sm md:grid-cols-2">
                    <div class="flex justify-between">
                        <span class="text-gray-700">
                            {{ facturationTTC ? 'Total HT (calculé)' : 'Total HT' }} :
                        </span>
                        <span class="font-semibold">{{ formatMontant(totaux.total_ht) }} FCFA</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-700">
                            TVA ({{ facturationTTC ? 'incluse' : '+' }}{{ form.tva }}%) :
                        </span>
                        <span class="font-semibold">
                            {{ facturationTTC ? '' : '+' }}{{ formatMontant(totaux.montant_tva) }} FCFA
                        </span>
                    </div>
                    <div v-if="form.precompte > 0" class="flex justify-between">
                        <span class="text-gray-700">
                            Précompte ({{ facturationTTC ? 'inclus' : '+' }}{{ form.precompte }}%) :
                        </span>
                        <span class="font-semibold">
                            {{ facturationTTC ? '' : '+' }}{{ formatMontant(totaux.montant_precompte) }} FCFA
                        </span>
                    </div>
                    <div class="flex justify-between border-t-2 border-green-400 pt-2">
                        <span class="text-lg font-bold text-green-800">
                            Total TTC {{ facturationTTC ? '(saisi)' : '' }} :
                        </span>
                        <span class="text-lg font-bold text-green-800">{{ formatMontant(totaux.total_ttc) }} FCFA</span>
                    </div>
                </div>
            </div>

            <!-- Boutons d'action -->
            <div class="flex justify-end gap-3">
                <button
                    @click="resetForm"
                    class="rounded-lg border border-gray-300 bg-white px-6 py-2 text-gray-700 hover:bg-gray-50"
                >
                    Réinitialiser
                </button>
                <button
                    @click="saveBonCommande"
                    :disabled="isSaving || !isFormValid"
                    :class="[
                        'rounded-lg px-6 py-2 text-white',
                        isSaving || !isFormValid
                            ? 'bg-gray-400 cursor-not-allowed'
                            : 'bg-green-600 hover:bg-green-700'
                    ]"
                >
                    {{ isSaving ? 'Enregistrement...' : (isEditMode ? 'Enregistrer les modifications' : 'Enregistrer en brouillon') }}
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import SalesDocumentFilledFields from '@/components/ui/SalesDocumentFilledFields.vue';
import { ref, computed, onMounted } from 'vue';
import { FileText, Hash, Users, Search, UserCheck, User, Building, Boxes, Plus, Trash2, CreditCard } from 'lucide-vue-next';
import axiosInstance from '@/lib/axios';
import { usePage } from '@inertiajs/vue3';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    initialDocument: { type: Object, default: null },
    editMode: { type: Boolean, default: false },
});
const emit = defineEmits(['saved', 'updated', 'cancel']);
const isEditMode = computed(() => props.editMode && Boolean(props.initialDocument?.id));

// Récupérer les informations de l'utilisateur connecté via Inertia
const page = usePage();
const currentUser = computed(() => page.props.auth?.user);

// Permissions
const { isSuperAdmin, initializeFromProps } = usePermissions();

// Initialiser les permissions depuis les props
if (currentUser.value) {
    initializeFromProps(currentUser.value);
}

// Computed pour vérifier si l'utilisateur est un vendeur
const isVendeur = computed(() => {
    if (!currentUser.value) {
        return false;
    }
    // Vérifier si l'utilisateur est un vendeur via authenticatable_type
    const authenticatableType = currentUser.value.authenticatable_type;
    return authenticatableType === 'App\\Models\\Vendeur' || authenticatableType === 'Vendeur';
});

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

// États
const isLoading = ref(true);
const isSaving = ref(false);
const clients = ref([]);
const agences = ref([]);
const articles = ref([]);
const articlesParAgence = ref([]);
const modesPaiement = ref([]);
const currentUserName = ref('');
const showProformaSuggestions = ref(false);
const proformaSuggestions = ref([]);
const proformas = ref([]);
const showClientSuggestions = ref(false);
const clientSuggestions = ref([]);
const rechercheClient = ref('');
const clientSelectionne = ref(null);

// Formulaire
const form = ref({
    client_type: 'client',
    client_id: '',
    client_detail: '',
    agence_id: '',
    commercial_id: null,
    acheteur: '',
    vendeur_id: null,
    mode_paiement: '',
    mode_paiement_id: '',
    remise: 0,
    escompte: 0,
    tva: 0,
    precompte: 0,
    acompte: 0,
    date_livraison_souhaitee: null,
    commentaire: '',
    reference_externe: '',
    articles: []
});

// Numéro et date
const numeroBonCommande = computed(() => {
    if (isEditMode.value && props.initialDocument?.code_bon_commande) {
        return props.initialDocument.code_bon_commande;
    }

    if (form.value.reference_externe) {
        return 'BC' + form.value.reference_externe.substring(2);
    }
    
    // Générer un aperçu du numéro basé sur l'agence sélectionnée
    if (form.value.agence_id) {
        const agence = agences.value.find(a => a.id === parseInt(form.value.agence_id));
        if (agence) {
            const now = new Date();
            const villeId = String(agence.ville_id || '00').padStart(2, '0');
            const agenceId = String(agence.id).padStart(2, '0');
            const annee = String(now.getFullYear()).slice(-2);
            const mois = String(now.getMonth() + 1).padStart(2, '0');
            const jour = String(now.getDate()).padStart(2, '0');
            const heure = String(now.getHours()).padStart(2, '0');
            const minute = String(now.getMinutes()).padStart(2, '0');
            const seconde = String(now.getSeconds()).padStart(2, '0');
            
            return `BC${villeId}${agenceId}${annee}${mois}${jour}${heure}${minute}${seconde}`;
        }
    }
    
    return 'BC... (sélectionnez une agence)';
});

const dateActuelle = computed(() => {
    if (isEditMode.value && props.initialDocument?.date_bon_commande) {
        return new Date(props.initialDocument.date_bon_commande).toLocaleDateString('fr-FR');
    }
    return new Date().toLocaleDateString('fr-FR');
});

// Totaux
const totaux = ref({
    total_ht: 0,
    montant_tva: 0,
    montant_precompte: 0,
    total_ttc: 0
});

// Validation
const isFormValid = computed(() => {
    if (!form.value.agence_id) return false;
    if (form.value.client_type === 'client' && !clientSelectionne.value) return false;
    if (form.value.client_type === 'comptoir' && !form.value.client_detail) return false;
    if (!form.value.acheteur) return false;
    if (!form.value.mode_paiement_id) return false;
    if (form.value.articles.length === 0) return false;
    return true;
});

// Fonctions
const onClientTypeChange = () => {
    form.value.client_id = '';
    form.value.client_detail = '';
    clientSelectionne.value = null;
    rechercheClient.value = '';
};

const rechercherClients = () => {
    const terme = rechercheClient.value;
    
    // Si pas de terme, afficher tous les clients
    if (!terme || terme.length === 0) {
        clientSuggestions.value = clients.value.slice(0, 20);
        console.log(`📋 Affichage de ${clientSuggestions.value.length} premiers clients`);
        return;
    }
    
    // Filtrer dès le 1er caractère
    clientSuggestions.value = clients.value.filter(client => 
        client.nom && client.nom.toLowerCase().includes(terme.toLowerCase()) ||
        client.code && client.code.toLowerCase().includes(terme.toLowerCase())
    ).slice(0, 20);
    
    console.log(`🔍 ${clientSuggestions.value.length} client(s) trouvé(s) avec le terme "${terme}"`);
};

const selectionnerClient = (client) => {
    clientSelectionne.value = client;
    form.value.client_id = client.id;
    rechercheClient.value = client.nom;
    showClientSuggestions.value = false;
    
    // Charger automatiquement les taux du client
    onClientChange();
};

const clearClientSelection = () => {
    clientSelectionne.value = null;
    form.value.client_id = '';
    rechercheClient.value = '';
    form.value.tva = 0;
    form.value.precompte = 0;
    calculerTotaux();
};

const masquerSuggestionsClient = () => {
    setTimeout(() => {
        showClientSuggestions.value = false;
    }, 200);
};

const onClientChange = async () => {
    const client = clients.value.find(c => c.id === form.value.client_id);
    if (client) {
        // Remplir l'acheteur si vide
        if (!form.value.acheteur) {
            form.value.acheteur = client.nom;
        }
        
        console.log('📋 Client sélectionné:', client);
        
        // Récupérer le taux TVA depuis la relation
        if (client.taux_tva && typeof client.taux_tva === 'object') {
            form.value.tva = client.taux_tva.taux_tva || 19.25;
            console.log(`✅ TVA du client (${client.taux_tva.libelle}): ${form.value.tva}%`);
        } else if (client.taux_tva_id) {
            // Si la relation n'est pas chargée, utiliser une valeur par défaut
            console.warn('⚠️ Relation taux_tva non chargée, utilisation de 19.25%');
            form.value.tva = 19.25;
        } else {
            form.value.tva = 19.25; // TVA par défaut
            console.log('ℹ️ Pas de taux TVA défini pour ce client, utilisation de 19.25%');
        }
        
        // Récupérer le taux précompte depuis la relation
        if (client.taux_precompte && typeof client.taux_precompte === 'object') {
            form.value.precompte = client.taux_precompte.taux_precompte || 0;
            console.log(`✅ Précompte du client (${client.taux_precompte.libelle}): ${form.value.precompte}%`);
        } else if (client.taux_precompte_id) {
            console.warn('⚠️ Relation taux_precompte non chargée, utilisation de 0%');
            form.value.precompte = 0;
        } else {
            form.value.precompte = 0;
            console.log('ℹ️ Pas de taux précompte défini pour ce client, utilisation de 0%');
        }
        
        // Recalculer les totaux avec les nouveaux taux
        calculerTotaux();
    }
};

const onAgenceChange = async () => {
    // Réinitialiser les articles par agence
    articlesParAgence.value = [];
    
    // Charger les articles disponibles pour cette agence
    if (form.value.agence_id) {
        console.log(`🔄 Chargement des articles pour l'agence ${form.value.agence_id}...`);
        
        try {
            // Charger les articles avec leur stock pour cette agence
            const response = await axiosInstance.get(`/api/bons-commande/articles-par-agence`, {
                params: { agence_id: form.value.agence_id }
            });
            articlesParAgence.value = response.data;
            console.log(`✅ ${articlesParAgence.value.length} articles en stock pour l'agence ${form.value.agence_id}`);
            console.log('📦 Articles chargés:', articlesParAgence.value.map(a => a.nom));
            
            if (articlesParAgence.value.length === 0) {
                console.warn('⚠️ Aucun article en stock pour cette agence');
                alert('⚠️ Aucun article en stock pour cette agence. Veuillez vérifier le stock ou choisir une autre agence.');
            }
        } catch (error) {
            console.error('❌ Erreur lors du chargement des articles par agence:', error);
            console.error('Détails erreur:', error.response?.data || error.message);
            alert('❌ Erreur lors du chargement des articles. Les articles généraux seront utilisés.');
            articlesParAgence.value = []; // Ne pas utiliser de fallback, forcer l'agence
        }
    }
};

const rechercherProformas = async () => {
    const terme = form.value.reference_externe;
    
    console.log(`🔍 Recherche proforma, terme: "${terme}", ${proformas.value.length} proformas disponibles`);
    
    // Si pas de terme, afficher tous les proformas
    if (!terme || terme.length === 0) {
        proformaSuggestions.value = proformas.value.slice(0, 10);
        console.log(`📋 Affichage de ${proformaSuggestions.value.length} premiers proformas`);
        return;
    }
    
    // Filtrer dès le 1er caractère
    try {
        // Filtrer localement depuis les proformas déjà chargés
        // Utiliser code_proforma au lieu de code_facture
        const resultats = proformas.value.filter(p => {
            const code = p.code_proforma || p.code_facture || '';
            return code.toLowerCase().includes(terme.toLowerCase());
        });
        
        proformaSuggestions.value = resultats.slice(0, 10);
        console.log(`🔍 ${proformaSuggestions.value.length} proforma(s) trouvé(s) avec le terme "${terme}"`);
        
        if (proformaSuggestions.value.length > 0) {
            console.log('📄 Proformas trouvés:', proformaSuggestions.value.map(p => p.code_proforma || p.code_facture));
        }
    } catch (error) {
        console.error('Erreur lors de la recherche de proformas:', error);
        proformaSuggestions.value = [];
    }
};

const selectionnerProforma = async (proforma) => {
    console.log('📄 Proforma sélectionné:', proforma);
    
    // Remplir le champ de référence
    form.value.reference_externe = proforma.code_proforma || proforma.code_facture;
    showProformaSuggestions.value = false;
    
    // Charger les détails complets du proforma si nécessaire
    try {
        let proformaComplet = proforma;
        
        // Si le proforma n'a pas de lignes, le recharger depuis l'API
        if (!proforma.lignes || proforma.lignes.length === 0) {
            try {
                const response = await axiosInstance.get(`/api/new-proformas/${proforma.id}`);
                proformaComplet = response.data;
            } catch (e) {
                console.warn('⚠️ Impossible de charger via new-proformas, utilisation des données existantes');
                // Utiliser les données du proforma existant
                proformaComplet = proforma;
            }
        }
        
        console.log('📋 Proforma complet:', proformaComplet);
        
        // Remplir automatiquement tous les champs du formulaire
        
        // 1. Client
        if (proformaComplet.client_id) {
            form.value.client_type = 'client';
            form.value.client_id = proformaComplet.client_id;
            form.value.client_detail = '';
            
            // Mettre à jour le client sélectionné pour l'autocomplétion
            const client = clients.value.find(c => c.id === proformaComplet.client_id);
            if (client) {
                clientSelectionne.value = client;
                rechercheClient.value = client.nom;
            }
        } else if (proformaComplet.client_detail) {
            form.value.client_type = 'comptoir';
            form.value.client_id = '';
            form.value.client_detail = proformaComplet.client_detail;
            clientSelectionne.value = null;
            rechercheClient.value = '';
        }
        
        // 2. Agence
        if (proformaComplet.agence_id) {
            form.value.agence_id = proformaComplet.agence_id;
            // Charger les articles pour cette agence
            await onAgenceChange();
        }
        
        // 3. Commercial et acheteur
        form.value.commercial_id = proformaComplet.commercial_id || form.value.commercial_id;
        form.value.acheteur = proformaComplet.acheteur || '';
        
        // 4. Vendeur
        form.value.vendeur_id = proformaComplet.vendeur_id || form.value.vendeur_id;
        
        // 5. Mode de paiement
        if (proformaComplet.mode_paiement_id) {
            form.value.mode_paiement_id = proformaComplet.mode_paiement_id;
            form.value.mode_paiement = proformaComplet.mode_paiement;
        }
        
        // 6. Remises et taxes
        form.value.remise = proformaComplet.remise || 0;
        form.value.escompte = proformaComplet.escompte || 0;
        form.value.tva = proformaComplet.tva || 0;
        form.value.precompte = proformaComplet.precompte || 0;
        form.value.acompte = proformaComplet.acompte || 0;
        
        // 7. Commentaire
        form.value.commentaire = proformaComplet.commentaire || '';
        
        // 8. Articles (sans remise ni TVA individuelles)
        if (proformaComplet.lignes && proformaComplet.lignes.length > 0) {
            form.value.articles = proformaComplet.lignes.map(ligne => ({
                article_id: ligne.article_id,
                nom: ligne.nom,
                quantite: ligne.quantite,
                unite: ligne.unite || '',
                prix_vente_ht: ligne.prix_vente_ht,
                description: ligne.description || '',
                total_ligne_ht: (ligne.quantite || 0) * (ligne.prix_vente_ht || 0),
                showSuggestions: false,
                suggestions: []
            }));
            
            console.log(`✅ ${form.value.articles.length} articles importés du proforma`);
        }
        
        // Recalculer les totaux
        calculerTotaux();
        
        alert(`✅ Données importées depuis le proforma ${form.value.reference_externe}`);
        
    } catch (error) {
        console.error('❌ Erreur lors du chargement du proforma:', error);
        alert('⚠️ Impossible de charger les détails du proforma. Seul le numéro a été importé.');
    }
};

const masquerSuggestionsProforma = () => {
    setTimeout(() => {
        showProformaSuggestions.value = false;
    }, 200);
};

const rechercherArticles = async (ligne) => {
    const terme = ligne.nom;
    
    // Utiliser UNIQUEMENT les articles de l'agence sélectionnée
    const listeArticles = articlesParAgence.value;
    
    console.log(`🔍 Recherche article pour terme: "${terme}", ${listeArticles.length} articles disponibles pour cette agence`);
    
    // Si pas d'articles pour cette agence, ne rien afficher
    if (listeArticles.length === 0) {
        ligne.suggestions = [];
        ligne.showSuggestions = false;
        console.warn('⚠️ Aucun article disponible pour cette agence');
        return;
    }
    
    // Si pas de terme, afficher tous les articles de l'agence
    if (!terme || terme.length === 0) {
        ligne.suggestions = listeArticles.slice(0, 20); // Afficher les 20 premiers
        ligne.showSuggestions = true;
        console.log(`📦 Affichage de ${ligne.suggestions.length} articles de l'agence`);
        return;
    }
    
    // Sinon, filtrer dès le premier caractère
    ligne.suggestions = listeArticles.filter(article => 
        article.nom && article.nom.toLowerCase().includes(terme.toLowerCase()) ||
        article.code && article.code.toLowerCase().includes(terme.toLowerCase())
    ).slice(0, 20);
    ligne.showSuggestions = true;
    console.log(`🔎 ${ligne.suggestions.length} articles trouvés avec le terme "${terme}"`);
};

const selectionnerArticle = (ligne, article) => {
    ligne.article_id = article.id;
    ligne.nom = article.nom;
    ligne.unite = article.unite || '';
    ligne.type_prix = ''; // Pas de type de prix sélectionné par défaut
    ligne.prix_pour = 'pack'; // Par défaut, les prix en DB sont pour un pack
    
    // Initialiser le multiplicateur à 0 pour forcer la saisie (éviter les oublis)
    // L'utilisateur devra saisir le multiplicateur manuellement
    ligne.multiplicateur = 0;
    
    // Stocker le type d'article (important pour les services)
    ligne.type = article.type || 'marchandise';
    
    // Charger tous les prix disponibles pour cet article
    ligne.prix_grossiste = article.prix_grossiste || 0;
    ligne.prix_detailant = article.prix_detailant || 0;
    ligne.prix_relationnel = article.prix_relationnel || 0;
    ligne.prix_passager = article.prix_passager || 0;
    ligne.prix_supermarche = article.prix_supermarche || 0;
    ligne.prix_caviste = article.prix_caviste || 0;
    ligne.prix_special = article.prix_special || 0;
    
    // Initialiser les taux de TVA et précompte
    ligne.taux_tva = article.taux_tva || 0;
    ligne.precompte = 0; // Pas de précompte par défaut au niveau ligne
    
    // Prix par défaut : essayer grossiste, sinon détaillant, sinon 0
    ligne.prix_vente_ht = article.prix_grossiste || article.prix_detailant || 0;
    
    ligne.showSuggestions = false;
    ligne.suggestions = [];
    calculerLigne(ligne);
};

const masquerSuggestionsArticle = (ligne) => {
    setTimeout(() => {
        ligne.showSuggestions = false;
    }, 200);
};

const onTypePrixChange = (ligne) => {
    // Remplir automatiquement le champ de saisie selon le type de prix sélectionné
    const prixMap = {
        'grossiste': ligne.prix_grossiste,
        'detailant': ligne.prix_detailant,
        'relationnel': ligne.prix_relationnel,
        'passager': ligne.prix_passager,
        'supermarche': ligne.prix_supermarche,
        'caviste': ligne.prix_caviste,
        'special': ligne.prix_special
    };
    
    if (ligne.type_prix && prixMap[ligne.type_prix]) {
        ligne.prix_vente_ht = prixMap[ligne.type_prix];
        ligne.prix_pour = 'pack'; // Les prix prédéfinis sont pour un pack
        ligne.multiplicateur = 0; // Mettre à 0 pour forcer la saisie
        calculerLigne(ligne);
    }
};

const onModePaiementChange = () => {
    if (!form.value.mode_paiement_id) {
        form.value.mode_paiement = '';
        return;
    }
    
    const modeId = parseInt(form.value.mode_paiement_id);
    const mode = modesPaiement.value.find(m => m.id === modeId);
    if (mode) {
        form.value.mode_paiement = mode.libelle || mode.nom || '';
    } else {
        form.value.mode_paiement = '';
    }
};

const addArticle = () => {
    form.value.articles.push({
        article_id: '',
        nom: '',
        quantite: 1,
        unite: '',
        type_prix: '', // Pas de type de prix sélectionné par défaut
        prix_pour: 'piece', // 'piece' ou 'pack' - précise pour quoi est le prix
        multiplicateur: 0, // Initialisé à 0 pour forcer la saisie (sera mis à 1 en mode "Pièce" automatiquement)
        prix_vente_ht: 0,
        // Prix disponibles
        prix_grossiste: 0,
        prix_detailant: 0,
        prix_relationnel: 0,
        prix_passager: 0,
        prix_supermarche: 0,
        prix_caviste: 0,
        prix_special: 0,
        // Taux et montants
        taux_tva: 0,
        precompte: 0,
        total_ligne_ht: 0,
        total_ligne_ttc: 0,
        description: '',
        type: undefined, // Type d'article (service, marchandise, etc.)
        showSuggestions: false,
        suggestions: []
    });
};

const removeArticle = (index) => {
    form.value.articles.splice(index, 1);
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
    if (ligne.prix_pour === 'piece') {
        // Mode "Pièce" : mettre le multiplicateur à 1 et désactiver le champ
        ligne.multiplicateur = 1;
    } else if (ligne.prix_pour === 'pack') {
        // Mode "Pack" : mettre le multiplicateur à 0 pour forcer la saisie (éviter les oublis)
        ligne.multiplicateur = 0;
    }
    calculerLigne(ligne);
}

// Fonction pour gérer le changement de multiplicateur
function onMultiplicateurChange(ligne) {
    // Si on est en mode "Pièce", forcer le multiplicateur à 1
    if (ligne.prix_pour === 'piece') {
        ligne.multiplicateur = 1;
        calculerLigne(ligne);
        return;
    }
    calculerLigne(ligne);
}

const calculerLigne = (ligne) => {
    const quantite = ligne.quantite || 0;
    const prixSaisi = ligne.prix_vente_ht || 0; // Peut être HT ou TTC selon le paramètre
    const tauxTVA = ligne.taux_tva || form.value.tva || 0;
    const tauxPrecompte = ligne.precompte || form.value.precompte || 0;

    if (facturationTTC.value) {
        // Mode TTC : le prix saisi est TTC (inclut HT + TVA + Précompte)
        const totalTTCBrut = quantite * prixSaisi;
        
        // Calculer le HT à partir du TTC
        // En mode TTC, le TTC inclut HT + TVA + Précompte
        // Donc : HT = TTC / (1 + tauxTVA + tauxPrecompte)
        const tauxTVAValue = tauxTVA / 100;
        const tauxPrecompteValue = tauxPrecompte / 100;
        const tauxTotal = 1 + tauxTVAValue + tauxPrecompteValue;
        
        let totalHT = 0;
        if (tauxTotal > 1) {
            totalHT = totalTTCBrut / tauxTotal;
        } else {
            totalHT = totalTTCBrut;
        }
        
        ligne.total_ligne_ht = totalHT;
        // En mode TTC, le total TTC de la ligne est le prix saisi (déjà TTC complet)
        ligne.total_ligne_ttc = totalTTCBrut;
    } else {
        // Mode HT : le prix saisi est HT (comportement actuel)
        const totalHT = quantite * prixSaisi;
        ligne.total_ligne_ht = totalHT;
        
        // Calculer le TTC de la ligne (avec TVA et précompte de la ligne)
        const montantTVA = totalHT * (tauxTVA / 100);
        const montantPrecompte = totalHT * (tauxPrecompte / 100);
        ligne.total_ligne_ttc = totalHT + montantTVA + montantPrecompte;
    }
    
    calculerTotaux();
};

const calculerTotaux = () => {
    if (facturationTTC.value) {
        // Mode TTC : calculer depuis les totaux TTC des lignes
        let totalTTCBrut = 0;
        
        form.value.articles.forEach(ligne => {
            totalTTCBrut += ligne.total_ligne_ttc || 0;
        });
        
        // Appliquer remise et escompte sur le TTC
        const remiseGlobale = totalTTCBrut * ((form.value.remise || 0) / 100);
        const totalApresRemiseTTC = totalTTCBrut - remiseGlobale;
        const escompteGlobal = totalApresRemiseTTC * ((form.value.escompte || 0) / 100);
        const totalTTCNet = totalApresRemiseTTC + escompteGlobal;
        
        // Calculer le HT à partir du TTC net
        // En mode TTC, le TTC inclut HT + TVA + Précompte
        // Donc : TTC = HT * (1 + tauxTVA + tauxPrecompte)
        // Donc : HT = TTC / (1 + tauxTVA + tauxPrecompte)
        const tauxTVA = (form.value.tva || 0) / 100;
        const tauxPrecompte = (form.value.precompte || 0) / 100;
        const tauxTotal = 1 + tauxTVA + tauxPrecompte;
        
        let montantHT = 0;
        if (tauxTotal > 1) {
            montantHT = totalTTCNet / tauxTotal;
        } else {
            montantHT = totalTTCNet;
        }
        
        // Calculer TVA et précompte sur le HT (pour affichage)
        const montantTVA = montantHT * tauxTVA;
        const montantPrecompte = montantHT * tauxPrecompte;
        
        totaux.value = {
            total_ht: montantHT,
            montant_tva: montantTVA,
            montant_precompte: montantPrecompte,
            total_ttc: totalTTCNet // TTC net (prix saisi après remise/escompte)
        };
    } else {
        // Mode HT : comportement actuel
        let totalHT = 0;
        
        form.value.articles.forEach(ligne => {
            totalHT += ligne.total_ligne_ht || 0;
        });
        
        // Appliquer remise et escompte globaux
        const remiseGlobale = totalHT * ((form.value.remise || 0) / 100);
        const totalApresRemise = totalHT - remiseGlobale;
        const escompteGlobal = totalApresRemise * ((form.value.escompte || 0) / 100);
        const montantHT = totalApresRemise - escompteGlobal;
        
        // Calculer TVA et précompte (précompte AJOUTÉ, pas soustrait)
        const montantTVA = montantHT * ((form.value.tva || 0) / 100);
        const montantPrecompte = montantHT * ((form.value.precompte || 0) / 100);
        const totalTTC = montantHT + montantTVA + montantPrecompte; // Précompte ajouté
        
        totaux.value = {
            total_ht: montantHT,
            montant_tva: montantTVA,
            montant_precompte: montantPrecompte,
            total_ttc: totalTTC
        };
    }
};

const formatMontant = (montant) => {
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(montant || 0);
};

const saveBonCommande = async () => {
    if (!isFormValid.value || isSaving.value) return;
    
    isSaving.value = true;
    try {
        // Préparer les données à envoyer
        const dataToSend = { ...form.value };
        
        // Convertir mode_paiement_id en nombre d'abord
        let modePaiementIdNum = null;
        if (dataToSend.mode_paiement_id) {
            modePaiementIdNum = parseInt(dataToSend.mode_paiement_id);
            dataToSend.mode_paiement_id = modePaiementIdNum;
        }
        
        // S'assurer que mode_paiement est rempli si mode_paiement_id est sélectionné
        if (modePaiementIdNum && !dataToSend.mode_paiement) {
            const mode = modesPaiement.value.find(m => m.id === modePaiementIdNum);
            if (mode) {
                dataToSend.mode_paiement = mode.libelle || mode.nom || '';
            } else {
                console.warn('⚠️ Mode de paiement non trouvé pour ID:', modePaiementIdNum);
                console.warn('📋 Modes disponibles:', modesPaiement.value);
            }
        }
        
        // S'assurer que mode_paiement est toujours rempli (requis par le backend)
        if (!dataToSend.mode_paiement && modePaiementIdNum) {
            console.error('❌ mode_paiement est vide mais mode_paiement_id est défini:', modePaiementIdNum);
            throw new Error('Le mode de paiement est requis');
        }
        
        // Formater client_id : convertir chaîne vide en null pour client_type = 'client'
        if (dataToSend.client_type === 'client') {
            dataToSend.client_id = dataToSend.client_id ? parseInt(dataToSend.client_id) : null;
            dataToSend.client_detail = null;
        } else {
            // Pour comptoir, client_id doit être null
            dataToSend.client_id = null;
        }
        
        // Convertir les IDs en nombres si nécessaire
        if (dataToSend.agence_id) {
            dataToSend.agence_id = parseInt(dataToSend.agence_id);
        }
        
        // Convertir commercial_id et vendeur_id en null si vides ou en nombres
        dataToSend.commercial_id = dataToSend.commercial_id ? parseInt(dataToSend.commercial_id) : null;
        // Pour vendeur_id, vérifier qu'il est valide avant de l'envoyer
        // Si vendeur_id est 0 ou invalide, le mettre à null pour éviter l'erreur de validation
        if (dataToSend.vendeur_id) {
            const vendeurIdNum = parseInt(dataToSend.vendeur_id);
            dataToSend.vendeur_id = (vendeurIdNum > 0) ? vendeurIdNum : null;
        } else {
            dataToSend.vendeur_id = null;
        }
        
        // Convertir les valeurs numériques en nombres (pas de chaînes)
        dataToSend.remise = parseFloat(dataToSend.remise) || 0;
        dataToSend.escompte = parseFloat(dataToSend.escompte) || 0;
        dataToSend.tva = parseFloat(dataToSend.tva) || 0;
        dataToSend.precompte = parseFloat(dataToSend.precompte) || 0;
        dataToSend.acompte = parseFloat(dataToSend.acompte) || 0;
        
        // Préparer les articles avec les nouveaux champs
        dataToSend.articles = form.value.articles.map(article => {
            return {
                article_id: article.article_id ? parseInt(article.article_id) : null,
                nom: article.nom || '',
                quantite: parseFloat(article.quantite) || 0,
                unite: article.unite || null,
                prix_pour: article.prix_pour || 'pack',
                multiplicateur: parseFloat(article.multiplicateur) || 1,
                prix_vente_ht: parseFloat(article.prix_vente_ht) || 0,
                description: article.description || null
            };
        });
        
        // Logger les données avant l'envoi pour debug
        console.log('📤 Données envoyées au serveur:', JSON.stringify(dataToSend, null, 2));
        
        if (isEditMode.value) {
            dataToSend.date_bon_commande = props.initialDocument.date_bon_commande;
        }
        const response = isEditMode.value
            ? await axiosInstance.put(`/api/bons-commande/${props.initialDocument.id}`, dataToSend)
            : await axiosInstance.post('/api/bons-commande', dataToSend);
        
        alert(isEditMode.value ? '✅ Bon de commande modifié avec succès !' : '✅ Bon de commande créé avec succès en brouillon !');
        if (isEditMode.value) {
            emit('saved', response.data.bon_commande);
            emit('updated', response.data.bon_commande);
        } else {
            resetForm();
        }
    } catch (error) {
        console.error('❌ Erreur lors de la création du bon de commande:', error);
        console.error('📋 Réponse erreur complète:', error.response?.data);
        
        const errorMessage = error.response?.data?.message || 
                           error.response?.data?.error || 
                           error.message || 
                           'Erreur lors de la création du bon de commande';
        
        // Formater les erreurs de validation de manière lisible
        let errorDetails = '';
        if (error.response?.data?.errors) {
            const errors = error.response.data.errors;
            errorDetails = '\n\n❌ Erreurs de validation:\n';
            Object.keys(errors).forEach(key => {
                errorDetails += `\n• ${key}: ${Array.isArray(errors[key]) ? errors[key].join(', ') : errors[key]}`;
            });
            // Logger aussi dans la console pour debug
            console.error('❌ Erreurs de validation détaillées:', errors);
        }
        
        alert(`❌ ${errorMessage}${errorDetails}`);
    } finally {
        isSaving.value = false;
    }
};

const resetForm = () => {
    form.value = {
        client_type: 'client',
        client_id: '',
        client_detail: '',
        agence_id: '',
        commercial_id: null,
        acheteur: '',
        vendeur_id: null,
        mode_paiement: '',
        mode_paiement_id: '',
        remise: 0,
        escompte: 0,
        tva: 0,
        precompte: 0,
        acompte: 0,
        date_livraison_souhaitee: null,
        commentaire: '',
        reference_externe: '',
        articles: []
    };
    totaux.value = {
        total_ht: 0,
        montant_tva: 0,
        montant_precompte: 0,
        total_ttc: 0
    };
    clientSelectionne.value = null;
    rechercheClient.value = '';
    articlesParAgence.value = [];
};

const chargerDonnees = async () => {
    isLoading.value = true;
    try {
        const [bcDataResponse, userResponse] = await Promise.all([
            axiosInstance.get('/api/bons-commande/data'),
            axiosInstance.get('/api/user')
        ]);
        
        clients.value = bcDataResponse.data.clients || [];
        agences.value = bcDataResponse.data.agences || [];
        articles.value = bcDataResponse.data.articles || [];
        modesPaiement.value = bcDataResponse.data.modes_paiement || [];
        
        // Charger les proformas séparément avec gestion d'erreur (avec leurs lignes)
        try {
            const proformasResponse = await axiosInstance.get('/api/proformas/consultation');
            
            // La réponse est un tableau de proformas
            if (Array.isArray(proformasResponse.data)) {
                proformas.value = proformasResponse.data;
            } else if (proformasResponse.data.data && Array.isArray(proformasResponse.data.data)) {
                proformas.value = proformasResponse.data.data;
            } else {
                proformas.value = [];
            }
            
            console.log(`📄 ${proformas.value.length} proforma(s) chargé(s)`);
            if (proformas.value.length > 0) {
                console.log('📋 Premier proforma:', {
                    id: proformas.value[0].id,
                    code_proforma: proformas.value[0].code_proforma,
                    code_facture: proformas.value[0].code_facture,
                    statut: proformas.value[0].statut,
                    lignes: proformas.value[0].lignes?.length || 0
                });
            }
        } catch (error) {
            console.warn('⚠️ Impossible de charger les proformas:', error.message);
            console.error('Détails erreur:', error);
            proformas.value = [];
        }
        
        console.log('✅ Données chargées:', {
            clients: clients.value.length,
            agences: agences.value.length,
            articles: articles.value.length,
            modesPaiement: modesPaiement.value.length,
            proformas: proformas.value.length
        });
        
        // Récupérer l'utilisateur connecté
        currentUserName.value = userResponse.data.name || 'Utilisateur';
        // Définir commercial_id si l'utilisateur est un commercial
        if (userResponse.data.authenticatable_type === 'App\\Models\\Commercial') {
            form.value.commercial_id = userResponse.data.authenticatable_id;
        }
        // Ne pas définir vendeur_id automatiquement car il doit correspondre à un vendeur valide
        // vendeur_id reste null par défaut et doit être sélectionné manuellement si nécessaire

        // Pré-remplir l'agence si l'utilisateur n'est pas super admin et n'est pas un vendeur
        // Les vendeurs doivent pouvoir choisir leur agence manuellement
        if (!isSuperAdmin.value && !isVendeur.value && currentUserAgenceId.value) {
            // Trouver l'agence dans la liste
            const agence = agences.value.find((a) => a.id === currentUserAgenceId.value);
            if (agence) {
                form.value.agence_id = agence.id;
                // Appeler onAgenceChange pour charger les articles
                await onAgenceChange();
                console.log('✅ Agence pré-remplie automatiquement:', agence.libelle || agence.nom);
            } else {
                console.log('⚠️ Agence de l\'utilisateur non trouvée dans la liste des agences disponibles');
            }
        } else if (isSuperAdmin.value) {
            console.log('ℹ️ Utilisateur super admin, sélection manuelle de l\'agence');
        } else if (isVendeur.value) {
            console.log('ℹ️ Utilisateur vendeur, sélection manuelle de l\'agence requise');
        } else {
            console.log('⚠️ Utilisateur sans agence, sélection manuelle requise');
        }
    } catch (error) {
        console.error('❌ Erreur lors du chargement des données:', error);
        alert('Erreur lors du chargement des données. Veuillez rafraîchir la page.');
    } finally {
        isLoading.value = false;
    }
};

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

onMounted(async () => {
    await chargerParametreFacturation();
    await chargerDonnees();
    if (isEditMode.value) {
        const data = props.initialDocument;
        const prixTtcEnregistre = (ligne) => {
            const quantite = Number(ligne.quantite) || 0;
            if (quantite <= 0) return 0;

            const totalTtcLigne = Number(ligne.total_ligne_ttc || 0);
            const totalHtLigne = Number(ligne.total_ligne_ht || 0);
            if (totalTtcLigne > totalHtLigne) return totalTtcLigne / quantite;

            const prixHt = Number(ligne.prix_vente_ht) || 0;
            const coefficientTaxes = 1 + (Number(data.tva) || 0) / 100 + (Number(data.precompte) || 0) / 100;
            return prixHt * coefficientTaxes;
        };
        const retrouverMultiplicateur = (ligne) => {
            const typePrix = ligne.prix_pour || ligne.type_unite || 'piece';
            const multiplicateurEnregistre = Number(ligne.multiplicateur) || 0;
            if (typePrix !== 'pack') return 1;
            if (multiplicateurEnregistre > 1) return multiplicateurEnregistre;

            const nomArticle = ligne.nom || ligne.article?.nom || '';
            const conditionnement = String(nomArticle).match(/(?:^|\s)(\d+)\s*[*xX×]/);
            return Number(conditionnement?.[1] || multiplicateurEnregistre || 1);
        };
        form.value = {
            ...form.value,
            client_type: data.client_id ? 'client' : 'comptoir',
            client_id: data.client_id || '',
            client_detail: data.client_detail || '',
            agence_id: data.agence_id || '',
            commercial_id: data.commercial_id || null,
            acheteur: data.acheteur || '',
            vendeur_id: data.vendeur_id || null,
            mode_paiement: typeof data.mode_paiement === 'string' ? data.mode_paiement : (data.mode_paiement?.libelle || ''),
            mode_paiement_id: data.mode_paiement_id || '',
            remise: Number(data.remise) || 0,
            escompte: Number(data.escompte) || 0,
            tva: Number(data.tva) || 0,
            precompte: Number(data.precompte) || 0,
            acompte: Number(data.acompte) || 0,
            date_livraison_souhaitee: data.date_livraison_souhaitee ? String(data.date_livraison_souhaitee).slice(0, 10) : null,
            commentaire: data.commentaire || '',
            reference_externe: data.reference_externe || '',
            articles: (data.lignes || []).map((ligne) => ({
                article_id: ligne.article_id || null,
                nom: ligne.nom || ligne.article?.nom || '',
                description: ligne.description || '',
                quantite: Number(ligne.quantite) || 1,
                unite: ligne.unite || '',
                prix_pour: ligne.prix_pour || ligne.type_unite || 'piece',
                multiplicateur: retrouverMultiplicateur(ligne),
                prix_vente_ht: facturationTTC.value
                    ? prixTtcEnregistre(ligne)
                    : Number(ligne.prix_vente_ht) || 0,
                total_ligne_ht: Number(ligne.total_ligne_ht) || 0,
                total_ligne_ttc: Number(ligne.total_ligne_ttc) || 0,
            })),
        };
        if (!form.value.mode_paiement_id && form.value.mode_paiement) {
            const modeExistant = modesPaiement.value.find((mode) =>
                [mode.libelle, mode.nom, mode.code].filter(Boolean).some((valeur) =>
                    String(valeur).trim().toLowerCase() === String(form.value.mode_paiement).trim().toLowerCase()
                )
            );
            form.value.mode_paiement_id = modeExistant?.id || '';
        }
        form.value.articles.forEach((ligne) => calculerLigne(ligne));
        calculerTotaux();
        rechercheClient.value = data.client?.nom || data.client_detail || '';
        clientSelectionne.value = data.client || null;
    }
});
</script>
