<template>
    <div class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-indigo-50">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <!-- En-tête -->
            <div class="mb-8 rounded-2xl border border-gray-100 bg-gradient-to-br from-white via-blue-50/30 to-indigo-50/30 p-8 shadow-xl">
                <div class="flex items-center space-x-3">
                    <div class="rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 p-3">
                        <svg class="h-8 w-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 6v6m0 0v6m0-6h6m-6 0H6"
                            ></path>
                        </svg>
                    </div>
                    <div>
                        <h1 class="bg-gradient-to-r from-gray-800 to-gray-600 bg-clip-text text-3xl font-bold text-transparent">
                            Enregistrer une Créance
                        </h1>
                        <p class="mt-1 text-gray-600">Saisie manuelle d'une nouvelle créance</p>
                    </div>
                </div>
            </div>

            <!-- Formulaire -->
            <div class="rounded-2xl border border-gray-100 bg-white p-8 shadow-xl">
                <form @submit.prevent="enregistrerCreance" class="space-y-6">
                    <!-- Informations Client -->
                    <div class="form-section">
                        <div class="form-section-header">
                            <div class="form-section-icon">
                                <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                            </div>
                            <h2 class="form-section-title">Informations Client</h2>
                        </div>

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div class="relative">
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Client <span class="text-red-500">*</span>
                                </label>
                                <input
                                    v-model="rechercheClient"
                                    @input="rechercherClients"
                                    @focus="showClientSuggestions = true; rechercherClients()"
                                    @blur="masquerSuggestionsClient"
                                    type="text"
                                    :required="!form.client_id"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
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
                                        @click="selectionnerClient(client)"
                                        class="cursor-pointer px-4 py-2 hover:bg-blue-50 transition-colors"
                                    >
                                        <div class="font-medium text-gray-900">{{ client.nom }}</div>
                                        <div class="text-sm text-gray-500">{{ client.code }}</div>
                                    </div>
                                </div>
                                <p v-if="errors.client_id" class="mt-1 text-sm text-red-600">{{ errors.client_id }}</p>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Agence
                                </label>
                                <select
                                    v-model="form.agence_id"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                >
                                    <option value="">Sélectionner une agence</option>
                                    <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                        {{ agence.libelle }}
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Vendeur <span class="text-red-500">*</span>
                                </label>
                                <select
                                    v-model="form.vendeur_id"
                                    @change="onVendeurChange"
                                    required
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                >
                                    <option value="">Sélectionner un vendeur</option>
                                    <option v-for="vendeur in vendeurs" :key="vendeur.id" :value="vendeur.id">
                                        {{ vendeur.nom }} {{ vendeur.prenom }}
                                    </option>
                                </select>
                                <p v-if="errors.vendeur_id" class="mt-1 text-sm text-red-600">{{ errors.vendeur_id }}</p>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Mode de paiement <span class="text-red-500">*</span>
                                </label>
                                <select
                                    v-model="form.mode_paiement_id"
                                    required
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                >
                                    <option value="">Sélectionner un mode de paiement</option>
                                    <option v-for="mode in modesPaiement" :key="mode.id" :value="mode.id">
                                        {{ mode.libelle }}
                                    </option>
                                </select>
                                <p v-if="errors.mode_paiement_id" class="mt-1 text-sm text-red-600">{{ errors.mode_paiement_id }}</p>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Commercial
                                </label>
                                <select
                                    v-model="form.commercial_id"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                >
                                    <option value="">Sélectionner un commercial</option>
                                    <option v-for="commercial in commerciaux" :key="commercial.id" :value="commercial.id">
                                        {{ commercial.nom }} {{ commercial.prenom }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Informations Facture -->
                    <div class="form-section">
                        <div class="form-section-header">
                            <div class="form-section-icon">
                                <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                            <h2 class="form-section-title">Informations Facture</h2>
                        </div>

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Numéro de facture externe
                                </label>
                                <input
                                    v-model="form.numero_facture"
                                    type="text"
                                    placeholder="Ex: FAC-2024-001"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Code facture (si existe déjà)
                                </label>
                                <input
                                    v-model="form.code_facture"
                                    type="text"
                                    placeholder="Laissez vide pour créer une nouvelle facture"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                />
                                <p class="mt-1 text-xs text-gray-500">Si laissé vide, une nouvelle facture sera créée automatiquement</p>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Date de facture <span class="text-red-500">*</span>
                                </label>
                                <input
                                    v-model="form.date_facture"
                                    type="date"
                                    required
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                />
                                <p v-if="errors.date_facture" class="mt-1 text-sm text-red-600">{{ errors.date_facture }}</p>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Date d'échéance <span class="text-red-500">*</span>
                                </label>
                                <input
                                    v-model="form.date_echeance"
                                    type="date"
                                    required
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                />
                                <p v-if="errors.date_echeance" class="mt-1 text-sm text-red-600">{{ errors.date_echeance }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Montants -->
                    <div class="form-section">
                        <div class="form-section-header">
                            <div class="form-section-icon">
                                <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <h2 class="form-section-title">Montants</h2>
                        </div>

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Montant initial (FCFA) <span class="text-red-500">*</span>
                                </label>
                                <input
                                    v-model.number="form.montant_initial"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    required
                                    @input="calculerMontantRestant"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                />
                                <p v-if="errors.montant_initial" class="mt-1 text-sm text-red-600">{{ errors.montant_initial }}</p>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Acompte initial (FCFA)
                                </label>
                                <input
                                    v-model.number="form.acompte_initial"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    @input="calculerMontantRestant"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Montant restant (FCFA) <span class="text-red-500">*</span>
                                </label>
                                <input
                                    v-model.number="form.montant_restant"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    required
                                    class="w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                    readonly
                                />
                                <p v-if="errors.montant_restant" class="mt-1 text-sm text-red-600">{{ errors.montant_restant }}</p>
                            </div>
                        </div>

                        <div v-if="(form.acompte_initial || 0) > 0" class="mt-4">
                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                Caisse pour l'acompte <span class="text-red-500">*</span>
                            </label>
                            <select
                                v-model="form.caisse_id"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                            >
                                <option value="">Sélectionner la caisse d'encaissement</option>
                                <option v-for="c in caisses" :key="c.id" :value="c.id">
                                    {{ c.nom_caisse || c.nom }} ({{ c.agence || 'N/A' }})
                                </option>
                            </select>
                            <p class="mt-1 text-xs text-gray-500">L'acompte sera enregistré en caisse et apparaîtra dans les mouvements de caisse.</p>
                            <p v-if="errors.caisse_id" class="mt-1 text-sm text-red-600">{{ errors.caisse_id }}</p>
                        </div>

                        <div class="mt-4 rounded-lg bg-blue-50 p-4">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium text-gray-700">Pourcentage payé:</span>
                                <span class="text-lg font-bold text-blue-600">{{ pourcentagePaye }}%</span>
                            </div>
                        </div>
                    </div>

                    <!-- Statut et Commentaires -->
                    <div class="form-section">
                        <div class="form-section-header">
                            <div class="form-section-icon">
                                <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <h2 class="form-section-title">Statut et Commentaires</h2>
                        </div>

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Statut de suivi
                                </label>
                                <select
                                    v-model="form.statut_suivi"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                >
                                    <option value="actif">Actif</option>
                                    <option value="en_retard">En retard</option>
                                    <option value="recouvrement">Recouvrement</option>
                                    <option value="solde">Soldé</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Date dernier paiement
                                </label>
                                <input
                                    v-model="form.date_dernier_paiement"
                                    type="date"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                />
                            </div>
                        </div>

                        <div class="mt-6">
                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                Commentaires
                            </label>
                            <textarea
                                v-model="form.commentaires_suivi"
                                rows="4"
                                placeholder="Ajoutez des commentaires sur cette créance..."
                                class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                            ></textarea>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex justify-end space-x-4 border-t pt-6">
                        <button type="button" @click="retourListe" class="btn-action btn-action-secondary">
                            Annuler
                        </button>
                        <button type="submit" :disabled="enregistrementEnCours" class="btn-action btn-action-primary">
                            <span v-if="enregistrementEnCours">Enregistrement...</span>
                            <span v-else>Enregistrer la créance</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Liste des créances manuelles -->
            <div class="mt-10 rounded-2xl border border-gray-100 bg-white p-8 shadow-xl">
                <div class="form-section-header mb-6">
                    <div class="form-section-icon">
                        <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                        </svg>
                    </div>
                    <h2 class="form-section-title">Liste des créances manuelles</h2>
                </div>

                <div class="mb-6 flex flex-col gap-4">
                    <label class="flex cursor-pointer items-center gap-2">
                        <input
                            v-model="afficherToutesCreances"
                            type="checkbox"
                            class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                            @change="chargerListeCreances(1)"
                        />
                        <span class="text-sm font-medium text-gray-700">Afficher toutes les créances manuelles créées</span>
                    </label>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="relative">
                            <label class="mb-1 block text-xs font-medium text-gray-600">Nom client</label>
                            <input
                                v-model="filtresListe.nom_client"
                                type="text"
                                placeholder="Filtrer par nom..."
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                @focus="showSuggestionsNomClient = true"
                                @input="appliquerFiltresDynamiqueDebounce()"
                                @blur="masquerSuggestionsNomClientFiltre()"
                            />
                            <div
                                v-if="showSuggestionsNomClient && suggestionsNomClientFiltre.length > 0"
                                class="absolute z-[100] mt-1 max-h-48 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg"
                            >
                                <div
                                    v-for="client in suggestionsNomClientFiltre"
                                    :key="client.id"
                                    @mousedown.prevent="selectionnerNomClientFiltre(client)"
                                    class="cursor-pointer px-3 py-2 text-sm hover:bg-blue-50"
                                >
                                    <span class="font-medium text-gray-900">{{ client.nom }}</span>
                                    <span class="ml-2 text-gray-500">{{ client.code }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="relative">
                            <label class="mb-1 block text-xs font-medium text-gray-600">Code facture</label>
                            <input
                                v-model="filtresListe.code_facture"
                                type="text"
                                placeholder="Filtrer par code facture..."
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                @focus="showSuggestionsCodeFacture = true"
                                @input="appliquerFiltresDynamiqueDebounce()"
                                @blur="masquerSuggestionsCodeFactureFiltre()"
                            />
                            <div
                                v-if="showSuggestionsCodeFacture && suggestionsCodeFactureFiltre.length > 0"
                                class="absolute z-[100] mt-1 max-h-48 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg"
                            >
                                <div
                                    v-for="code in suggestionsCodeFactureFiltre"
                                    :key="code"
                                    @mousedown.prevent="selectionnerCodeFactureFiltre(code)"
                                    class="cursor-pointer px-3 py-2 text-sm hover:bg-blue-50 text-gray-700"
                                >
                                    {{ code }}
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Statut</label>
                            <select
                                v-model="filtresListe.statut"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                @change="appliquerFiltresDynamique()"
                            >
                                <option value="">Tous</option>
                                <option value="actif">Actif</option>
                                <option value="en_retard">En retard</option>
                                <option value="recouvrement">Recouvrement</option>
                                <option value="solde">Soldé</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Agence</label>
                            <select
                                v-model="filtresListe.agence_id"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                @change="appliquerFiltresDynamique()"
                            >
                                <option value="">Toutes</option>
                                <option v-for="a in agences" :key="a.id" :value="a.id">{{ a.libelle }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Caisse</label>
                            <select
                                v-model="filtresListe.caisse_id"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                @change="appliquerFiltresDynamique()"
                            >
                                <option value="">Toutes</option>
                                <option v-for="c in caisses" :key="c.id" :value="c.id">{{ c.nom_caisse || c.nom }} ({{ c.agence || 'N/A' }})</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Montant min (FCFA)</label>
                            <input
                                v-model.number="filtresListe.montant_min"
                                type="number"
                                min="0"
                                step="0.01"
                                placeholder="Min"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                @input="appliquerFiltresDynamiqueDebounce()"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Montant max (FCFA)</label>
                            <input
                                v-model.number="filtresListe.montant_max"
                                type="number"
                                min="0"
                                step="0.01"
                                placeholder="Max"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                @input="appliquerFiltresDynamiqueDebounce()"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Date création début</label>
                            <input
                                v-model="filtresListe.date_creation_debut"
                                type="date"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                @change="appliquerFiltresDynamique()"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-600">Date création fin</label>
                            <input
                                v-model="filtresListe.date_creation_fin"
                                type="date"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                @change="appliquerFiltresDynamique()"
                            />
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            @click="chargerListeCreances(1)"
                            :disabled="loadingListe"
                            class="rounded-lg bg-gradient-to-r from-blue-600 to-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:from-blue-700 hover:to-indigo-700 disabled:opacity-50"
                        >
                            <span v-if="loadingListe">Chargement...</span>
                            <span v-else>Rafraîchir</span>
                        </button>
                        <button
                            type="button"
                            @click="reinitialiserFiltresListe"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50"
                        >
                            Réinitialiser les filtres
                        </button>
                    </div>
                    <p v-if="libellePeriodeAffichee" class="text-sm font-medium text-gray-600">
                        {{ libellePeriodeAffichee }}
                    </p>
                </div>

                <div v-if="loadingListe" class="flex justify-center py-12">
                    <div class="h-8 w-8 animate-spin rounded-full border-4 border-blue-200 border-t-blue-600"></div>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Client</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Code</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Code facture</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600">Montant initial</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600">Montant restant</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Date création</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Date échéance</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Statut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <tr v-for="c in creancesListe" :key="c.id" class="hover:bg-gray-50">
                                <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-900">{{ c.client?.nom ?? '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{{ c.client?.code ?? '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{{ c.facture?.code_facture ?? '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-sm font-medium text-gray-900">{{ formatterMontant(Number(c.montant_initial)) }} FCFA</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-sm font-medium text-gray-900">{{ formatterMontant(Number(c.montant_restant)) }} FCFA</td>
                                <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{{ formatterDateShort(c.created_at) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{{ formatterDateShort(c.facture?.date_echeance) }}</td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span
                                        class="inline-flex rounded-full px-2 py-1 text-xs font-medium"
                                        :class="statutCreanceClass(c.statut_suivi)"
                                    >
                                        {{ libelleStatutCreance(c.statut_suivi) }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="creancesListe.length === 0">
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500">Aucune créance trouvée</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="paginationListe.last_page > 1"
                    class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-gray-200 pt-4"
                >
                    <p class="text-sm text-gray-600">
                        Page {{ paginationListe.current_page }} / {{ paginationListe.last_page }}
                        ({{ paginationListe.total }} créance(s))
                    </p>
                    <div class="flex gap-2">
                        <button
                            type="button"
                            :disabled="paginationListe.current_page <= 1"
                            @click="chargerListeCreances(paginationListe.current_page - 1)"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 disabled:opacity-50 hover:bg-gray-50"
                        >
                            Précédent
                        </button>
                        <button
                            type="button"
                            :disabled="paginationListe.current_page >= paginationListe.last_page"
                            @click="chargerListeCreances(paginationListe.current_page + 1)"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 disabled:opacity-50 hover:bg-gray-50"
                        >
                            Suivant
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de confirmation -->
        <Teleport to="body">
            <div
                v-if="showModalConfirmation"
                class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-50 p-4"
                style="z-index: 9999;"
                @click.self="showModalConfirmation = false"
            >
            <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
                <!-- En-tête du modal -->
                <div class="rounded-t-2xl bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <div class="rounded-lg bg-white/20 p-2">
                                <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <h3 class="text-xl font-bold text-white">Confirmation d'enregistrement</h3>
                        </div>
                        <button
                            @click="showModalConfirmation = false"
                            class="rounded-lg p-1 text-white transition hover:bg-white/20"
                        >
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Contenu du modal -->
                <div class="max-h-[70vh] overflow-y-auto p-6">
                    <p class="mb-6 text-gray-600">Veuillez vérifier les informations avant de confirmer l'enregistrement :</p>

                    <div class="space-y-4">
                        <!-- Informations Client -->
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                            <h4 class="mb-3 flex items-center text-sm font-semibold text-gray-700">
                                <svg class="mr-2 h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                                Informations Client
                            </h4>
                            <div class="grid grid-cols-2 gap-4 text-sm">
                                <div>
                                    <span class="font-medium text-gray-600">Client :</span>
                                    <span class="ml-2 text-gray-900">{{ libelleClient }}</span>
                                </div>
                                <div>
                                    <span class="font-medium text-gray-600">Agence :</span>
                                    <span class="ml-2 text-gray-900">{{ libelleAgence }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Informations Facture -->
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                            <h4 class="mb-3 flex items-center text-sm font-semibold text-gray-700">
                                <svg class="mr-2 h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                Informations Facture
                            </h4>
                            <div class="grid grid-cols-2 gap-4 text-sm">
                                <div>
                                    <span class="font-medium text-gray-600">Numéro facture :</span>
                                    <span class="ml-2 text-gray-900">{{ form.numero_facture || 'Non spécifié' }}</span>
                                </div>
                                <div>
                                    <span class="font-medium text-gray-600">Code facture :</span>
                                    <span class="ml-2 text-gray-900">{{ form.code_facture || 'Généré automatiquement' }}</span>
                                </div>
                                <div>
                                    <span class="font-medium text-gray-600">Date de facture :</span>
                                    <span class="ml-2 text-gray-900">{{ formatterDate(form.date_facture) }}</span>
                                </div>
                                <div>
                                    <span class="font-medium text-gray-600">Date d'échéance :</span>
                                    <span class="ml-2 text-gray-900">{{ formatterDate(form.date_echeance) }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Informations Vente -->
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                            <h4 class="mb-3 flex items-center text-sm font-semibold text-gray-700">
                                <svg class="mr-2 h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                                Informations Vente
                            </h4>
                            <div class="grid grid-cols-2 gap-4 text-sm">
                                <div>
                                    <span class="font-medium text-gray-600">Vendeur :</span>
                                    <span class="ml-2 text-gray-900">{{ libelleVendeur }}</span>
                                </div>
                                <div>
                                    <span class="font-medium text-gray-600">Commercial :</span>
                                    <span class="ml-2 text-gray-900">{{ libelleCommercial }}</span>
                                </div>
                                <div>
                                    <span class="font-medium text-gray-600">Mode de paiement :</span>
                                    <span class="ml-2 text-gray-900">{{ libelleModePaiement }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Montants -->
                        <div class="rounded-lg border border-gray-200 bg-blue-50 p-4">
                            <h4 class="mb-3 flex items-center text-sm font-semibold text-gray-700">
                                <svg class="mr-2 h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                Montants
                            </h4>
                            <div class="grid grid-cols-2 gap-4 text-sm">
                                <div>
                                    <span class="font-medium text-gray-600">Montant initial :</span>
                                    <span class="ml-2 text-lg font-bold text-blue-600">{{ formatterMontant(form.montant_initial) }} FCFA</span>
                                </div>
                                <div>
                                    <span class="font-medium text-gray-600">Acompte initial :</span>
                                    <span class="ml-2 text-gray-900">{{ formatterMontant(form.acompte_initial) }} FCFA</span>
                                </div>
                                <div>
                                    <span class="font-medium text-gray-600">Montant restant :</span>
                                    <span class="ml-2 text-lg font-bold text-red-600">{{ formatterMontant(form.montant_restant) }} FCFA</span>
                                </div>
                                <div>
                                    <span class="font-medium text-gray-600">Pourcentage payé :</span>
                                    <span class="ml-2 text-gray-900">{{ pourcentagePaye.toFixed(2) }}%</span>
                                </div>
                            </div>
                        </div>

                        <!-- Statut et Commentaires -->
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                            <h4 class="mb-3 flex items-center text-sm font-semibold text-gray-700">
                                <svg class="mr-2 h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                Statut et Commentaires
                            </h4>
                            <div class="space-y-2 text-sm">
                                <div>
                                    <span class="font-medium text-gray-600">Statut :</span>
                                    <span class="ml-2 rounded-full bg-blue-100 px-3 py-1 text-blue-800">{{ libelleStatut }}</span>
                                </div>
                                <div v-if="form.date_dernier_paiement">
                                    <span class="font-medium text-gray-600">Date dernier paiement :</span>
                                    <span class="ml-2 text-gray-900">{{ formatterDate(form.date_dernier_paiement) }}</span>
                                </div>
                                <div v-if="form.commentaires_suivi">
                                    <span class="font-medium text-gray-600">Commentaires :</span>
                                    <p class="mt-1 rounded bg-gray-100 p-2 text-gray-700">{{ form.commentaires_suivi }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pied du modal -->
                <div class="flex justify-end space-x-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                    <button
                        @click="showModalConfirmation = false"
                        class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50"
                    >
                        Annuler
                    </button>
                    <button
                        @click="confirmerEnregistrement"
                        :disabled="enregistrementEnCours"
                        class="rounded-lg bg-gradient-to-r from-blue-600 to-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:from-blue-700 hover:to-indigo-700 disabled:opacity-50"
                    >
                        <span v-if="enregistrementEnCours">Enregistrement...</span>
                        <span v-else>Confirmer et enregistrer</span>
                    </button>
                </div>
            </div>
            </div>
        </Teleport>
    </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';
import axiosInstance from '@/lib/axios';

// État réactif
const form = ref({
    client_id: '',
    agence_id: '',
    vendeur_id: '',
    commercial_id: '',
    mode_paiement_id: '',
    numero_facture: '',
    code_facture: '',
    date_facture: new Date().toISOString().split('T')[0],
    date_echeance: '',
    montant_initial: 0,
    acompte_initial: 0,
    montant_restant: 0,
    statut_suivi: 'actif',
    date_dernier_paiement: '',
    commentaires_suivi: '',
    caisse_id: '',
});

const clients = ref<any[]>([]);
const agences = ref<any[]>([]);
const vendeurs = ref<any[]>([]);
const commerciaux = ref<any[]>([]);
const modesPaiement = ref<any[]>([]);
const errors = ref<any>({});
const enregistrementEnCours = ref(false);
const rechercheClient = ref('');
const clientSuggestions = ref<any[]>([]);
const showClientSuggestions = ref(false);
const clientSelectionne = ref<any>(null);
const showModalConfirmation = ref(false);

// Liste des créances manuelles
const creancesListe = ref<any[]>([]);
const paginationListe = ref({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0,
});
const filtresListe = ref({
    nom_client: '',
    code_facture: '',
    statut: '',
    agence_id: '',
    caisse_id: '',
    montant_min: '' as number | '',
    montant_max: '' as number | '',
    date_creation_debut: '',
    date_creation_fin: '',
});
const caisses = ref<any[]>([]);
const afficherToutesCreances = ref(false);
const loadingListe = ref(false);
const periodeAffichee = ref<{ debut: string | null; fin: string | null }>({ debut: null, fin: null });
const showSuggestionsNomClient = ref(false);
const showSuggestionsCodeFacture = ref(false);
let debounceTimer: ReturnType<typeof setTimeout> | null = null;
const DEBOUNCE_MS = 400;

// Suggestions dynamiques pour les filtres (propositions)
const suggestionsNomClientFiltre = computed(() => {
    const terme = (filtresListe.value.nom_client || '').trim().toLowerCase();
    if (!terme) return clients.value.slice(0, 15);
    return clients.value
        .filter(
            (c: any) =>
                (c.nom && c.nom.toLowerCase().includes(terme)) ||
                (c.code && c.code.toLowerCase().includes(terme))
        )
        .slice(0, 15);
});

const suggestionsCodeFactureFiltre = computed(() => {
    const terme = (filtresListe.value.code_facture || '').trim().toLowerCase();
    const codes = new Set<string>();
    creancesListe.value.forEach((c: any) => {
        const code = c.facture?.code_facture;
        if (code && typeof code === 'string') codes.add(code);
    });
    const list = Array.from(codes).sort();
    if (!terme) return list.slice(0, 15);
    return list.filter((code) => code.toLowerCase().includes(terme)).slice(0, 15);
});

function selectionnerNomClientFiltre(client: any) {
    filtresListe.value.nom_client = client.nom || '';
    showSuggestionsNomClient.value = false;
    appliquerFiltresDynamique();
}

function selectionnerCodeFactureFiltre(code: string) {
    filtresListe.value.code_facture = code;
    showSuggestionsCodeFacture.value = false;
    appliquerFiltresDynamique();
}

function masquerSuggestionsNomClientFiltre() {
    setTimeout(() => {
        showSuggestionsNomClient.value = false;
    }, 200);
}

function masquerSuggestionsCodeFactureFiltre() {
    setTimeout(() => {
        showSuggestionsCodeFacture.value = false;
    }, 200);
}

function appliquerFiltresDynamique() {
    chargerListeCreances(1);
}

function appliquerFiltresDynamiqueDebounce() {
    if (debounceTimer) clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        debounceTimer = null;
        chargerListeCreances(1);
    }, DEBOUNCE_MS);
}

// Calculs
const calculerMontantRestant = () => {
    const montantInitial = form.value.montant_initial || 0;
    const acompte = form.value.acompte_initial || 0;
    form.value.montant_restant = Math.max(0, montantInitial - acompte);
};

// Chargement des données
const chargerClients = async () => {
    try {
        const response = await axiosInstance.get('/clients');
        if (Array.isArray(response.data)) {
            clients.value = response.data;
        } else if (response.data?.data) {
            clients.value = response.data.data;
        }
    } catch (error) {
        console.error('Erreur lors du chargement des clients:', error);
    }
};

const chargerAgences = async () => {
    try {
        const response = await axiosInstance.get('/api/agences');
        if (Array.isArray(response.data)) {
            agences.value = response.data;
        } else if (response.data?.data) {
            agences.value = response.data.data;
        }
    } catch (error) {
        console.error('Erreur lors du chargement des agences:', error);
    }
};

const chargerVendeurs = async () => {
    try {
        const response = await axiosInstance.get('/vendeurs', { params: { all: true } });
        if (Array.isArray(response.data)) {
            vendeurs.value = response.data;
        } else if (response.data?.data) {
            vendeurs.value = response.data.data;
        }
    } catch (error) {
        console.error('Erreur lors du chargement des vendeurs:', error);
    }
};

const chargerCommerciaux = async () => {
    try {
        const response = await axiosInstance.get('/commerciaux', { params: { all: true } });
        if (Array.isArray(response.data)) {
            commerciaux.value = response.data;
        } else if (response.data?.data) {
            commerciaux.value = response.data.data;
        }
    } catch (error) {
        console.error('Erreur lors du chargement des commerciaux:', error);
    }
};

const chargerModesPaiement = async () => {
    try {
        const response = await axiosInstance.get('/mode-paiements');
        if (Array.isArray(response.data)) {
            modesPaiement.value = response.data;
        } else if (response.data?.data) {
            modesPaiement.value = response.data.data;
        }
    } catch (error) {
        console.error('Erreur lors du chargement des modes de paiement:', error);
    }
};

const chargerCaisses = async () => {
    try {
        const response = await axiosInstance.get('/api/caisses/actives');
        if (Array.isArray(response.data)) {
            caisses.value = response.data;
        } else if (response.data?.data) {
            caisses.value = response.data.data;
        } else {
            caisses.value = [];
        }
    } catch (error) {
        console.error('Erreur lors du chargement des caisses:', error);
        caisses.value = [];
    }
};

const rechercherClients = () => {
    const terme = rechercheClient.value;
    
    // Si le champ est vidé, réinitialiser la sélection
    if (!terme || terme.length === 0) {
        // Vérifier si le texte correspond encore au client sélectionné
        if (clientSelectionne.value) {
            const texteAttendu = clientSelectionne.value.nom 
                ? `${clientSelectionne.value.code} - ${clientSelectionne.value.nom}`
                : clientSelectionne.value.code;
            if (rechercheClient.value !== texteAttendu) {
                // L'utilisateur a modifié le texte, réinitialiser la sélection
                form.value.client_id = '';
                clientSelectionne.value = null;
            }
        }
        clientSuggestions.value = clients.value.slice(0, 20);
        return;
    }
    
    // Filtrer dès le 1er caractère
    clientSuggestions.value = clients.value.filter((client: any) => 
        (client.nom && client.nom.toLowerCase().includes(terme.toLowerCase())) ||
        (client.code && client.code.toLowerCase().includes(terme.toLowerCase()))
    ).slice(0, 20);
    
    // Si le texte ne correspond plus au client sélectionné, réinitialiser
    if (clientSelectionne.value) {
        const texteAttendu = clientSelectionne.value.nom 
            ? `${clientSelectionne.value.code} - ${clientSelectionne.value.nom}`
            : clientSelectionne.value.code;
        if (terme !== texteAttendu && !texteAttendu.toLowerCase().includes(terme.toLowerCase())) {
            form.value.client_id = '';
            clientSelectionne.value = null;
        }
    }
};

const selectionnerClient = (client: any) => {
    clientSelectionne.value = client;
    form.value.client_id = client.id;
    rechercheClient.value = client.nom ? `${client.code} - ${client.nom}` : client.code;
    showClientSuggestions.value = false;
    
    // Calculer automatiquement la date d'échéance si le client a un délai
    if (client.delai_echeance && form.value.date_facture) {
        const dateFacture = new Date(form.value.date_facture);
        dateFacture.setDate(dateFacture.getDate() + client.delai_echeance);
        form.value.date_echeance = dateFacture.toISOString().split('T')[0];
    }
};

const masquerSuggestionsClient = () => {
    setTimeout(() => {
        showClientSuggestions.value = false;
    }, 200);
};

const onClientChange = () => {
    const client = clients.value.find((c: any) => c.id === form.value.client_id);
    if (client && client.delai_echeance && form.value.date_facture) {
        const dateFacture = new Date(form.value.date_facture);
        dateFacture.setDate(dateFacture.getDate() + client.delai_echeance);
        form.value.date_echeance = dateFacture.toISOString().split('T')[0];
    }
};

// Computed pour les libellés
const libelleClient = computed(() => {
    if (clientSelectionne.value) {
        return clientSelectionne.value.nom ? `${clientSelectionne.value.code} - ${clientSelectionne.value.nom}` : clientSelectionne.value.code;
    }
    return 'Non sélectionné';
});

const libelleAgence = computed(() => {
    if (form.value.agence_id) {
        const agence = agences.value.find((a: any) => a.id === form.value.agence_id);
        return agence ? agence.libelle : 'Non spécifiée';
    }
    return 'Non spécifiée';
});

const libelleVendeur = computed(() => {
    if (form.value.vendeur_id) {
        const vendeur = vendeurs.value.find((v: any) => v.id === form.value.vendeur_id);
        return vendeur ? `${vendeur.nom} ${vendeur.prenom || ''}`.trim() : 'Non sélectionné';
    }
    return 'Non sélectionné';
});

const libelleCommercial = computed(() => {
    if (form.value.commercial_id) {
        const commercial = commerciaux.value.find((c: any) => c.id === form.value.commercial_id);
        return commercial ? `${commercial.nom} ${commercial.prenom || ''}`.trim() : 'Non sélectionné';
    }
    return 'Non sélectionné';
});

const libelleModePaiement = computed(() => {
    if (form.value.mode_paiement_id) {
        const mode = modesPaiement.value.find((m: any) => m.id === form.value.mode_paiement_id);
        return mode ? mode.libelle : 'Non sélectionné';
    }
    return 'Non sélectionné';
});

const libelleStatut = computed(() => {
    const statuts: Record<string, string> = {
        'actif': 'Actif',
        'en_retard': 'En retard',
        'recouvrement': 'Recouvrement',
        'solde': 'Soldé'
    };
    return statuts[form.value.statut_suivi] || form.value.statut_suivi;
});

const pourcentagePaye = computed(() => {
    if (form.value.montant_initial > 0) {
        return ((form.value.montant_initial - form.value.montant_restant) / form.value.montant_initial) * 100;
    }
    return 0;
});

// Fonctions utilitaires
const formatterDate = (date: string) => {
    if (!date) return 'Non spécifiée';
    const d = new Date(date);
    return d.toLocaleDateString('fr-FR', { year: 'numeric', month: 'long', day: 'numeric' });
};

const formatterMontant = (montant: number) => {
    return new Intl.NumberFormat('fr-FR').format(montant);
};

const formatterDateShort = (date: string | null | undefined) => {
    if (!date) return '—';
    const d = new Date(date);
    return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });
};

const libellePeriodeAffichee = computed(() => {
    if (periodeAffichee.value.debut && periodeAffichee.value.fin) {
        return `Période affichée : ${formatterDateShort(periodeAffichee.value.debut)} au ${formatterDateShort(periodeAffichee.value.fin)}`;
    }
    if (!afficherToutesCreances.value) {
        return 'Période : mois courant';
    }
    return '';
});

function getMoisCourantDebut(): string {
    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    return `${y}-${m}-01`;
}

function getMoisCourantFin(): string {
    const now = new Date();
    const y = now.getFullYear();
    const m = now.getMonth() + 1;
    const lastDay = new Date(y, m, 0).getDate();
    const mm = String(m).padStart(2, '0');
    const dd = String(lastDay).padStart(2, '0');
    return `${y}-${mm}-${dd}`;
}

function libelleStatutCreance(statut: string): string {
    const lib: Record<string, string> = {
        actif: 'Actif',
        en_retard: 'En retard',
        recouvrement: 'Recouvrement',
        solde: 'Soldé',
    };
    return lib[statut] ?? statut;
}

function statutCreanceClass(statut: string): string {
    const classes: Record<string, string> = {
        actif: 'bg-green-100 text-green-800',
        en_retard: 'bg-yellow-100 text-yellow-800',
        recouvrement: 'bg-red-100 text-red-800',
        solde: 'bg-gray-100 text-gray-800',
    };
    return classes[statut] ?? 'bg-gray-100 text-gray-800';
}

const chargerListeCreances = async (page: number = 1) => {
    loadingListe.value = true;
    try {
        const params: Record<string, string | number> = {
            page,
            per_page: 15,
            inclure_soldees: 1,
        };
        // Quand la case n'est pas cochée : mois courant côté serveur (paramètre mois_courant)
        if (!afficherToutesCreances.value) {
            params.mois_courant = 1;
        } else {
            if (filtresListe.value.date_creation_debut) params.date_creation_debut = filtresListe.value.date_creation_debut;
            if (filtresListe.value.date_creation_fin) params.date_creation_fin = filtresListe.value.date_creation_fin;
        }
        if (filtresListe.value.nom_client?.trim()) params.nom_client = filtresListe.value.nom_client.trim();
        if (filtresListe.value.code_facture?.trim()) params.code_facture = filtresListe.value.code_facture.trim();
        if (filtresListe.value.statut) params.statut = filtresListe.value.statut;
        if (filtresListe.value.agence_id) params.agence_id = filtresListe.value.agence_id;
        if (filtresListe.value.caisse_id) params.caisse_id = filtresListe.value.caisse_id;
        if (filtresListe.value.montant_min !== '' && filtresListe.value.montant_min != null) params.montant_min = Number(filtresListe.value.montant_min);
        if (filtresListe.value.montant_max !== '' && filtresListe.value.montant_max != null) params.montant_max = Number(filtresListe.value.montant_max);

        const response = await axiosInstance.get('/api/suivi-creances', { params });
        if (response.data.success) {
            creancesListe.value = response.data.data ?? [];
            paginationListe.value = {
                current_page: response.data.pagination?.current_page ?? 1,
                last_page: response.data.pagination?.last_page ?? 1,
                per_page: response.data.pagination?.per_page ?? 15,
                total: response.data.pagination?.total ?? 0,
            };
            if (response.data.periode_debut != null || response.data.periode_fin != null) {
                periodeAffichee.value = {
                    debut: response.data.periode_debut ?? null,
                    fin: response.data.periode_fin ?? null,
                };
            } else {
                periodeAffichee.value = { debut: null, fin: null };
            }
        }
    } catch (err) {
        console.error('Erreur chargement liste créances:', err);
        creancesListe.value = [];
        periodeAffichee.value = { debut: null, fin: null };
    } finally {
        loadingListe.value = false;
    }
};

const reinitialiserFiltresListe = () => {
    filtresListe.value = {
        nom_client: '',
        code_facture: '',
        statut: '',
        agence_id: '',
        caisse_id: '',
        montant_min: '',
        montant_max: '',
        date_creation_debut: '',
        date_creation_fin: '',
    };
    afficherToutesCreances.value = false;
    periodeAffichee.value = { debut: null, fin: null };
    chargerListeCreances(1);
};

// Validation et affichage du modal
const enregistrerCreance = () => {
    errors.value = {};
    
    // Validation : vérifier que tous les champs requis sont remplis
    if (!form.value.client_id) {
        errors.value.client_id = 'Veuillez sélectionner un client';
        if (window.$toast) {
            window.$toast.error('Veuillez sélectionner un client');
        }
        return;
    }
    
    if (!form.value.vendeur_id) {
        errors.value.vendeur_id = 'Veuillez sélectionner un vendeur';
        if (window.$toast) {
            window.$toast.error('Veuillez sélectionner un vendeur');
        }
        return;
    }
    
    if (!form.value.mode_paiement_id) {
        errors.value.mode_paiement_id = 'Veuillez sélectionner un mode de paiement';
        if (window.$toast) {
            window.$toast.error('Veuillez sélectionner un mode de paiement');
        }
        return;
    }

    if ((form.value.acompte_initial || 0) > 0 && !form.value.caisse_id) {
        errors.value.caisse_id = 'Veuillez sélectionner une caisse pour enregistrer l\'acompte en mouvements de caisse';
        if (window.$toast) {
            window.$toast.error('Veuillez sélectionner une caisse pour l\'acompte');
        }
        return;
    }
    
    // Afficher le modal de confirmation
    showModalConfirmation.value = true;
};

// Confirmation et enregistrement réel
const confirmerEnregistrement = async () => {
    enregistrementEnCours.value = true;
    showModalConfirmation.value = false;

    try {
        const payload = {
            ...form.value,
            agence_id: form.value.agence_id || null,
            commercial_id: form.value.commercial_id || null,
            code_facture: form.value.code_facture || null,
            numero_facture: form.value.numero_facture || null,
            date_dernier_paiement: form.value.date_dernier_paiement || null,
            commentaires_suivi: form.value.commentaires_suivi || null,
            caisse_id: (form.value.acompte_initial || 0) > 0 ? (form.value.caisse_id || null) : null,
        };

        const response = await axiosInstance.post('/api/suivi-creances', payload);

        if (response.data.success) {
            if (window.$toast) {
                window.$toast.success('✅ Créance enregistrée avec succès ! Vous pouvez maintenant saisir une nouvelle créance.', 10000);
            }
            
            // Réinitialiser le formulaire pour permettre une nouvelle saisie
            form.value = {
                client_id: '',
                agence_id: '',
                vendeur_id: '',
                commercial_id: '',
                mode_paiement_id: '',
                numero_facture: '',
                code_facture: '',
                date_facture: new Date().toISOString().split('T')[0],
                date_echeance: '',
                montant_initial: 0,
                acompte_initial: 0,
                montant_restant: 0,
                statut_suivi: 'actif',
                date_dernier_paiement: '',
                commentaires_suivi: '',
                caisse_id: '',
            };
            
            // Réinitialiser les autres états
            rechercheClient.value = '';
            clientSelectionne.value = null;
            errors.value = {};
            chargerListeCreances(1);
        } else {
            if (response.data.errors) {
                errors.value = response.data.errors;
            }
            if (window.$toast) {
                window.$toast.error(response.data.message || 'Erreur lors de l\'enregistrement');
            }
        }
    } catch (error: any) {
        console.error('Erreur lors de l\'enregistrement:', error);

        const status = error.response?.status;
        if (error.response?.data?.errors) {
            errors.value = error.response.data.errors;
        }

        let message = error.response?.data?.message as string | undefined;

        if (!message) {
            if (status === 419) {
                message = 'Session expirée ou jeton CSRF invalide. Veuillez recharger la page puis réessayer.';
            } else if (status === 422) {
                message = 'Erreur de validation du formulaire. Vérifiez les champs obligatoires.';
            }
        }

        if (!message && error.response?.data?.errors) {
            const allErrors = Object.values(error.response.data.errors) as any[];
            const firstFieldErrors = Array.isArray(allErrors[0]) ? allErrors[0] : null;
            if (firstFieldErrors && firstFieldErrors.length > 0 && typeof firstFieldErrors[0] === 'string') {
                message = firstFieldErrors[0];
            }
        }

        if (window.$toast) {
            window.$toast.error(message || 'Erreur lors de l\'enregistrement de la créance');
        }
    } finally {
        enregistrementEnCours.value = false;
    }
};

const retourListe = () => {
    // Utiliser Inertia router pour naviguer vers la gestion des créances
    router.get('/gestion-creances');
};

onMounted(() => {
    chargerClients();
    chargerAgences();
    chargerVendeurs();
    chargerCommerciaux();
    chargerModesPaiement();
    chargerCaisses();
    chargerListeCreances();
});
</script>

<style scoped>
.btn-secondary-modern {
    display: flex;
    align-items: center;
    border-radius: 0.5rem;
    border: 1px solid rgb(209 213 219);
    background-color: white;
    padding: 0.5rem 1rem;
    font-size: 0.875rem;
    font-weight: 500;
    color: rgb(55 65 81);
    box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05);
    transition: all 0.2s;
}

.btn-secondary-modern:hover {
    background-color: rgb(249 250 251);
}

.btn-action {
    transform: scale(1);
    border-radius: 0.75rem;
    padding: 0.75rem 1.5rem;
    font-weight: 600;
    color: white;
    box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
    transition: all 0.3s;
}

.btn-action:hover {
    transform: scale(1.05);
    box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
}

.btn-action-primary {
    background: linear-gradient(to right, rgb(37 99 235), rgb(29 78 216));
}

.btn-action-primary:hover {
    background: linear-gradient(to right, rgb(29 78 216), rgb(30 64 175));
}

.btn-action-secondary {
    background: linear-gradient(to right, rgb(107 114 128), rgb(75 85 99));
}

.btn-action-secondary:hover {
    background: linear-gradient(to right, rgb(75 85 99), rgb(55 65 81));
}

.form-section {
    border-radius: 0.75rem;
    border: 1px solid rgb(229 231 235);
    background: linear-gradient(to right, rgb(249 250 251), white);
    padding: 1.5rem;
    box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05);
    transition: all 0.3s;
}

.form-section:hover {
    box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
}

.form-section-header {
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.form-section-icon {
    border-radius: 0.5rem;
    background-color: rgb(59 130 246);
    padding: 0.5rem;
}

.form-section-title {
    font-size: 1.125rem;
    font-weight: 600;
    color: rgb(17 24 39);
}
</style>
