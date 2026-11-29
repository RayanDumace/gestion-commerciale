<!-- 
    🎨 TEMPLATE OPTIMISÉ - FACTURE VENTE DIRECTE
    Structure en 2 colonnes avec accordions et résumé sticky
    Gain d'espace: ~50%
-->

<template>
    <div class="min-h-screen bg-gray-50">
        <!-- En-tête compact sticky -->
        <div class="sticky top-0 z-30 border-b border-gray-200 bg-white shadow-sm">
            <div class="px-6 py-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-100">
                            <FileText class="h-5 w-5 text-blue-600" />
                        </div>
                        <div>
                            <h1 class="text-xl font-bold text-gray-900">Facture de Vente Directe</h1>
                            <div class="flex items-center gap-2 text-xs text-gray-600">
                                <span class="rounded bg-amber-100 px-2 py-0.5 font-medium text-amber-700">Brouillon</span>
                                <span>Stock déduit après validation</span>
                            </div>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-semibold text-gray-900">{{ numeroFacture }}</p>
                        <p class="text-xs text-gray-500">{{ dateActuelle }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Indicateur de chargement -->
        <div v-if="isLoading" class="flex items-center justify-center py-12">
            <div class="text-center">
                <div class="mx-auto h-8 w-8 animate-spin rounded-full border-b-2 border-blue-600"></div>
                <p class="mt-3 text-gray-600">Chargement...</p>
            </div>
        </div>

        <!-- Layout principal en 2 colonnes -->
        <div v-if="!isLoading" class="mx-auto max-w-7xl p-6">
            <div class="flex gap-6">
                <!-- COLONNE GAUCHE - Formulaire (70%) -->
                <div class="w-full space-y-3 lg:w-7/10">
                    <!-- SECTION 1: CLIENT (Accordion) -->
                    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                        <button
                            @click="toggleSection('client')"
                            class="flex w-full items-center justify-between px-4 py-3 text-left hover:bg-gray-50"
                        >
                            <div class="flex items-center gap-2">
                                <Users class="h-5 w-5 text-blue-600" />
                                <span class="font-semibold text-gray-900">CLIENT</span>
                                <span v-if="clientSelectionne || form.client_detail" class="text-xs text-green-600">✓</span>
                            </div>
                            <ChevronDown class="h-5 w-5 text-gray-400 transition-transform" :class="{ 'rotate-180': sectionsExpanded.client }" />
                        </button>

                        <div v-show="sectionsExpanded.client" class="border-t border-gray-100 p-4">
                            <div class="grid gap-3 md:grid-cols-3">
                                <!-- Type client -->
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-700">Type <span class="text-red-500">*</span></label>
                                    <select v-model="form.client_type" @change="onClientTypeChange" class="w-full rounded border px-2 py-1.5 text-sm">
                                        <option value="client">Enregistré</option>
                                        <option value="comptoir">Comptoir</option>
                                    </select>
                                </div>

                                <!-- Client enregistré -->
                                <div v-if="form.client_type === 'client'" class="relative md:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-700">Client <span class="text-red-500">*</span></label>
                                    <input
                                        v-model="rechercheClient"
                                        @input="rechercherClients"
                                        @focus="
                                            showClientSuggestions = true;
                                            rechercherClients();
                                        "
                                        @blur="masquerSuggestionsClient"
                                        type="text"
                                        class="w-full rounded border px-2 py-1.5 text-sm"
                                        placeholder="Rechercher..."
                                    />
                                    <!-- Suggestions -->
                                    <div
                                        v-if="showClientSuggestions && clientSuggestions.length > 0"
                                        class="absolute z-20 mt-1 max-h-48 w-full overflow-y-auto rounded border bg-white shadow-lg"
                                    >
                                        <div
                                            v-for="client in clientSuggestions"
                                            :key="client.id"
                                            @mousedown="selectionnerClient(client)"
                                            class="cursor-pointer border-b px-2 py-1.5 hover:bg-blue-50"
                                        >
                                            <div class="text-sm font-medium">{{ client.nom }}</div>
                                            <div class="text-xs text-gray-500">{{ client.code }}</div>
                                        </div>
                                    </div>
                                    <!-- Client sélectionné -->
                                    <div v-if="clientSelectionne" class="mt-1.5 flex items-center justify-between rounded bg-blue-50 px-2 py-1">
                                        <span class="text-xs font-medium text-blue-700">{{ clientSelectionne.nom }}</span>
                                        <button @click="clearClientSelection" class="text-xs text-red-600 hover:text-red-800">×</button>
                                    </div>
                                </div>

                                <!-- Client comptoir -->
                                <div v-else class="md:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-700">Détails <span class="text-red-500">*</span></label>
                                    <textarea
                                        v-model="form.client_detail"
                                        class="w-full rounded border px-2 py-1.5 text-sm"
                                        rows="2"
                                        placeholder="Nom, tél..."
                                    ></textarea>
                                </div>
                            </div>

                            <!-- 2ème ligne: Commercial + Acheteur -->
                            <div class="mt-3 grid gap-3 md:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-700">Commercial</label>
                                    <input
                                        v-if="isCurrentUserCommercial"
                                        :value="currentCommercialName"
                                        disabled
                                        class="w-full rounded border bg-gray-50 px-2 py-1.5 text-sm"
                                    />
                                    <div v-else class="relative">
                                        <input
                                            v-model="rechercheCommercial"
                                            @input="rechercherCommerciaux"
                                            @focus="
                                                showCommercialSuggestions = true;
                                                rechercherCommerciaux();
                                            "
                                            @blur="masquerSuggestionsCommercial"
                                            class="w-full rounded border px-2 py-1.5 text-sm"
                                            placeholder="Optionnel..."
                                        />
                                        <!-- Suggestions commerciaux (similaire) -->
                                    </div>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-700">Acheteur <span class="text-red-500">*</span></label>
                                    <input v-model="form.acheteur" type="text" class="w-full rounded border px-2 py-1.5 text-sm" placeholder="Nom" />
                                </div>
                            </div>

                            <!-- Précisions complémentaires (si client enregistré) -->
                            <div v-if="form.client_type === 'client' && clientSelectionne" class="mt-3">
                                <label class="mb-1 block text-xs font-medium text-gray-700">Précisions (optionnel)</label>
                                <textarea
                                    v-model="form.client_detail"
                                    class="w-full rounded border px-2 py-1.5 text-sm"
                                    rows="2"
                                    placeholder="Contact, tél, adresse..."
                                ></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 2: ARTICLES (Accordion) -->
                    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                        <button
                            @click="toggleSection('articles')"
                            class="flex w-full items-center justify-between px-4 py-3 text-left hover:bg-gray-50"
                        >
                            <div class="flex items-center gap-2">
                                <Boxes class="h-5 w-5 text-blue-600" />
                                <span class="font-semibold text-gray-900">ARTICLES</span>
                                <span class="rounded bg-gray-100 px-2 py-0.5 text-xs font-medium">{{ form.articles.length }}</span>
                                <span v-if="form.articles.some((a) => a.nom)" class="text-xs text-green-600">✓</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    @click.stop="addArticle"
                                    class="flex items-center gap-1 rounded bg-blue-600 px-3 py-1 text-xs font-medium text-white hover:bg-blue-700"
                                >
                                    <Plus class="h-3 w-3" />
                                    Ajouter
                                </button>
                                <ChevronDown
                                    class="h-5 w-5 text-gray-400 transition-transform"
                                    :class="{ 'rotate-180': sectionsExpanded.articles }"
                                />
                            </div>
                        </button>

                        <div v-show="sectionsExpanded.articles" class="border-t border-gray-100 p-4">
                            <!-- Agence auto -->
                            <div class="mb-3 flex items-center gap-2 rounded bg-blue-50 px-3 py-2">
                                <Building class="h-4 w-4 text-blue-600" />
                                <span class="text-xs font-medium text-blue-900">{{ agenceVendeurNom }}</span>
                            </div>

                            <!-- Liste articles compacte -->
                            <div class="space-y-2">
                                <div v-for="(ligne, index) in form.articles" :key="index" class="rounded border border-gray-200 bg-gray-50 p-2">
                                    <!-- TODO: Implémenter la ligne article compacte -->
                                    <!-- Grid: Article (40%) | Qté (15%) | Unité (15%) | Prix (20%) | × (10%) -->
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 3: TAXES & REMISES (Accordion - fermé par défaut) -->
                    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                        <button @click="toggleSection('taxes')" class="flex w-full items-center justify-between px-4 py-3 text-left hover:bg-gray-50">
                            <div class="flex items-center gap-2">
                                <Calculator class="h-5 w-5 text-blue-600" />
                                <span class="font-semibold text-gray-900">TAXES & REMISES</span>
                            </div>
                            <ChevronDown class="h-5 w-5 text-gray-400 transition-transform" :class="{ 'rotate-180': sectionsExpanded.taxes }" />
                        </button>

                        <div v-show="sectionsExpanded.taxes" class="border-t border-gray-100 p-4">
                            <!-- TODO: TVA, Précompte, Remise, Escompte en grid compact -->
                        </div>
                    </div>

                    <!-- SECTION 4: PAIEMENT (Accordion) -->
                    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                        <button
                            @click="toggleSection('paiement')"
                            class="flex w-full items-center justify-between px-4 py-3 text-left hover:bg-gray-50"
                        >
                            <div class="flex items-center gap-2">
                                <CreditCard class="h-5 w-5 text-blue-600" />
                                <span class="font-semibold text-gray-900">PAIEMENT</span>
                            </div>
                            <ChevronDown class="h-5 w-5 text-gray-400 transition-transform" :class="{ 'rotate-180': sectionsExpanded.paiement }" />
                        </button>

                        <div v-show="sectionsExpanded.paiement" class="border-t border-gray-100 p-4">
                            <div class="grid gap-3 md:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-700">Mode <span class="text-red-500">*</span></label>
                                    <select v-model="form.mode_paiement" class="w-full rounded border px-2 py-1.5 text-sm">
                                        <option value="">-- Sélectionner --</option>
                                        <option v-for="mode in modesPaiement" :key="mode.id" :value="mode.libelle">
                                            {{ mode.libelle }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-700">Acompte</label>
                                    <input
                                        v-model.number="form.acompte"
                                        type="number"
                                        min="0"
                                        class="w-full rounded border px-2 py-1.5 text-sm"
                                        placeholder="0"
                                    />
                                </div>
                            </div>
                            <div class="mt-3">
                                <label class="mb-1 block text-xs font-medium text-gray-700">Commentaire</label>
                                <textarea
                                    v-model="form.commentaire"
                                    class="w-full rounded border px-2 py-1.5 text-sm"
                                    rows="2"
                                    placeholder="Notes..."
                                ></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- COLONNE DROITE - Résumé sticky (30%) -->
                <div class="hidden lg:block lg:w-3/10">
                    <div class="sticky top-20">
                        <div class="rounded-lg border-2 border-blue-200 bg-gradient-to-br from-blue-50 to-white p-4 shadow-lg">
                            <div class="mb-3 flex items-center gap-2 border-b border-blue-200 pb-2">
                                <Calculator class="h-5 w-5 text-blue-600" />
                                <h3 class="font-bold text-gray-900">RÉSUMÉ</h3>
                            </div>

                            <!-- Montants -->
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Total HT :</span>
                                    <span class="font-semibold">{{ formaterPrix(calculTotalHT) }} FCFA</span>
                                </div>
                                <div v-if="calculTVA > 0" class="flex justify-between text-blue-600">
                                    <span>TVA ({{ form.tva_global }}%) :</span>
                                    <span class="font-semibold">+ {{ formaterPrix(calculTVA) }} FCFA</span>
                                </div>
                                <div v-if="calculPrecompte > 0" class="flex justify-between text-purple-600">
                                    <span>Précompte ({{ displayNumber(form.precompte_global) }}%) :</span>
                                    <span class="font-semibold">+ {{ formaterPrix(calculPrecompte) }} FCFA</span>
                                </div>
                                <div class="border-t border-gray-200 pt-2"></div>
                                <div class="flex justify-between text-base font-bold text-gray-900">
                                    <span>TOTAL TTC :</span>
                                    <span>{{ formaterPrix(calculTTC) }} FCFA</span>
                                </div>
                                <div v-if="form.acompte > 0" class="flex justify-between text-sm text-gray-600">
                                    <span>Acompte :</span>
                                    <span>- {{ formaterPrix(form.acompte) }} FCFA</span>
                                </div>
                                <div class="border-t-2 border-blue-300 pt-2"></div>
                                <div class="flex justify-between text-lg font-bold text-blue-600">
                                    <span>SOLDE À PAYER :</span>
                                    <span>{{ formaterPrix(soldeAPayer) }} FCFA</span>
                                </div>
                            </div>

                            <!-- Bouton valider -->
                            <button
                                @click="confirmerFacture"
                                :disabled="!formulaireValide"
                                class="mt-4 w-full rounded-lg py-3 font-bold text-white shadow-lg transition-all disabled:cursor-not-allowed disabled:opacity-50"
                                :class="formulaireValide ? 'bg-green-600 hover:bg-green-700 hover:shadow-xl' : 'bg-gray-400'"
                            >
                                <Check class="mr-2 inline h-5 w-5" />
                                VALIDER LA FACTURE
                            </button>

                            <!-- Messages d'erreur -->
                            <div v-if="!formulaireValide" class="mt-2 text-xs text-red-600">
                                <p>✗ Vérifiez les champs obligatoires (*)</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { displayNumber } from '@/lib/numberDisplay';
// TODO: Importer le script complet depuis FactureVenteDirect.vue
// Ce template est une structure de démonstration
</script>
