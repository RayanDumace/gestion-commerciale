<template>
    <div class="min-h-screen bg-gradient-to-br from-gray-50 via-green-50 to-gray-100 p-6">
        <div class="mx-auto max-w-4xl">
            <!-- En-tête avec gradient -->
            <div class="mb-8 rounded-2xl bg-gradient-to-r from-green-600 to-green-800 p-8 text-white shadow-xl">
                <h1 class="mb-2 text-4xl font-bold">💰 Saisie Encaissement</h1>
                <p class="text-lg text-green-100">Enregistrez les entrées d'argent dans la caisse</p>
            </div>

            <!-- Formulaire principal -->
            <div class="mb-6 rounded-2xl bg-white p-8 shadow-xl">
                <div class="mb-6 flex items-center gap-3">
                    <div class="rounded-lg bg-green-100 p-3">
                        <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800">Nouvel Encaissement</h2>
                </div>

                <form @submit.prevent="sauvegarderEncaissement" class="space-y-6">
                    <!-- Informations générales -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700"> 🏢 Agence <span class="text-red-500">*</span> </label>
                            <select
                                v-model="form.agence_id"
                                required
                                @change="filtrerCaissesParAgence"
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-3 transition focus:border-green-500 focus:ring-2 focus:ring-green-500"
                            >
                                <option value="">Sélectionner une agence</option>
                                <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                    {{ agence.libelle }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700"> 🏦 Caisse <span class="text-red-500">*</span> </label>
                            <select
                                v-model="form.caisse_id"
                                required
                                :disabled="!form.agence_id"
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-3 transition focus:border-green-500 focus:ring-2 focus:ring-green-500 disabled:cursor-not-allowed disabled:bg-gray-100"
                            >
                                <option value="">{{ form.agence_id ? 'Sélectionner une caisse' : "Sélectionnez d'abord une agence" }}</option>
                                <option v-for="caisse in caisses" :key="caisse.id" :value="caisse.id">
                                    {{ caisse.nom }} ({{ formatMontant(caisse.solde_actuel) }})
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700"> 👨‍💼 Caissier <span class="text-red-500">*</span> </label>
                            <select
                                v-model="form.caissier_id"
                                required
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-3 transition focus:border-green-500 focus:ring-2 focus:ring-green-500"
                            >
                                <option value="">Sélectionner un caissier</option>
                                <option v-for="caissier in caissiers" :key="caissier.id" :value="caissier.id">
                                    {{ caissier.nom_complet }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">
                                📅 Date d'opération <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="datetime-local"
                                v-model="form.date_operation"
                                required
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-3 transition focus:border-green-500 focus:ring-2 focus:ring-green-500"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">
                                💰 Montant (FCFA) <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="number"
                                v-model="form.montant"
                                step="0.01"
                                min="0.01"
                                required
                                placeholder="0.00"
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-3 transition focus:border-green-500 focus:ring-2 focus:ring-green-500"
                            />
                        </div>

                        <div class="md:col-span-2">
                            <label class="mb-2 block text-sm font-semibold text-gray-700">
                                📄 Document (référence) <span class="text-xs text-gray-400">(optionnel)</span>
                            </label>
                            <AutoSuggestInput
                                v-model="form.document"
                                :suggestions="documentSuggestions"
                                placeholder="Ex: FV2025-001, PF2025-123, BC2025-456..."
                                :min-length="1"
                                input-class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition"
                                @suggestion-selected="onDocumentSelected"
                            />
                            <p class="mt-1 text-xs text-gray-500">💡 Tapez pour rechercher une facture, proforma ou bon de commande</p>
                        </div>

                        <div class="md:col-span-2">
                            <label class="mb-2 block text-sm font-semibold text-gray-700"> 📝 Description <span class="text-red-500">*</span> </label>
                            <textarea
                                v-model="form.description"
                                required
                                rows="3"
                                placeholder="Description détaillée de l'encaissement..."
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-3 transition focus:border-green-500 focus:ring-2 focus:ring-green-500"
                            ></textarea>
                        </div>

                        <div class="md:col-span-2">
                            <label class="mb-2 block text-sm font-semibold text-gray-700">
                                💬 Motif <span class="text-xs text-gray-400">(optionnel)</span>
                            </label>
                            <input
                                type="text"
                                v-model="form.motif"
                                placeholder="Motif de l'encaissement (ex: Vente client, Règlement facture...)"
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-3 transition focus:border-green-500 focus:ring-2 focus:ring-green-500"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700"> 📊 Statut </label>
                            <select
                                v-model="form.statut"
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-3 transition focus:border-green-500 focus:ring-2 focus:ring-green-500"
                            >
                                <option value="valide">✅ Valider immédiatement</option>
                                <option value="en_attente">⏳ En attente de validation</option>
                            </select>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex items-center justify-between border-t-2 border-gray-200 pt-6">
                        <button
                            type="button"
                            @click="reinitialiserFormulaire"
                            class="flex items-center gap-2 rounded-lg bg-gray-500 px-6 py-3 font-semibold text-white shadow-md transition-all duration-200 hover:bg-gray-600 hover:shadow-lg"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                ></path>
                            </svg>
                            Réinitialiser
                        </button>
                        <button
                            type="submit"
                            :disabled="enCoursEnregistrement"
                            class="flex items-center gap-2 rounded-lg bg-gradient-to-r from-green-600 to-green-700 px-8 py-3 font-bold text-white shadow-lg transition-all duration-200 hover:from-green-700 hover:to-green-800 hover:shadow-xl disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <svg v-if="!enCoursEnregistrement" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            <svg v-else class="h-5 w-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                ></path>
                            </svg>
                            {{ enCoursEnregistrement ? 'Enregistrement...' : "Enregistrer l'encaissement" }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Historique récent -->
            <div class="rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="flex items-center gap-2 text-xl font-bold text-gray-800">
                        <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        Encaissements récents
                    </h3>
                    <div class="rounded-lg bg-green-100 px-4 py-2">
                        <div class="text-sm font-medium text-green-700">Total</div>
                        <div class="text-xl font-bold text-green-800">{{ formatMontant(totalEncaissements) }}</div>
                    </div>
                </div>

                <!-- Filtres -->
                <div class="mb-4 space-y-4">
                    <div class="flex items-center gap-3 rounded-lg border-2 border-green-200 bg-green-50 p-4 shadow-sm">
                        <input
                            type="checkbox"
                            id="afficherTout"
                            v-model="filtresDate.afficherTout"
                            @change="chargerEncaissementsRecents"
                            class="h-5 w-5 rounded border-2 border-gray-400 text-green-600 focus:ring-2 focus:ring-green-500 cursor-pointer"
                        />
                        <label for="afficherTout" class="text-base font-semibold text-gray-800 cursor-pointer flex items-center gap-2">
                            <span>📋</span>
                            <span>Afficher toutes les opérations</span>
                        </label>
                    </div>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">🏦 Caisse</label>
                            <select
                                v-model="filtresDate.caisse_id"
                                @change="chargerEncaissementsRecents"
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-2 transition focus:border-green-500 focus:ring-2 focus:ring-green-500"
                            >
                                <option value="">Toutes les caisses</option>
                                <option v-for="caisse in caissesToutes" :key="caisse.id" :value="caisse.id">
                                    {{ caisse.nom }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">👨‍💼 Qui a effectué l'encaissement</label>
                            <select
                                v-model="filtresDate.caissier_id"
                                @change="chargerEncaissementsRecents"
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-2 transition focus:border-green-500 focus:ring-2 focus:ring-green-500"
                            >
                                <option value="">Tous les caissiers</option>
                                <option v-for="caissier in caissiers" :key="caissier.id" :value="caissier.id">
                                    {{ caissier.nom_complet }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">👤 Nom du client</label>
                            <input
                                type="text"
                                v-model="filtresDate.nom_client"
                                @input="appliquerFiltresAvecDebounce"
                                placeholder="Rechercher par client..."
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-2 transition focus:border-green-500 focus:ring-2 focus:ring-green-500"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">📄 N° document / facture</label>
                            <input
                                type="text"
                                v-model="filtresDate.document"
                                @input="appliquerFiltresAvecDebounce"
                                placeholder="Ex: FV2025-001, référence..."
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-2 transition focus:border-green-500 focus:ring-2 focus:ring-green-500"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date de début</label>
                            <input
                                type="date"
                                v-model="filtresDate.date_debut"
                                @change="chargerEncaissementsRecents"
                                :disabled="filtresDate.afficherTout"
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-2 transition focus:border-green-500 focus:ring-2 focus:ring-green-500 disabled:bg-gray-100 disabled:cursor-not-allowed"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date de fin</label>
                            <input
                                type="date"
                                v-model="filtresDate.date_fin"
                                @change="chargerEncaissementsRecents"
                                :disabled="filtresDate.afficherTout"
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-2 transition focus:border-green-500 focus:ring-2 focus:ring-green-500 disabled:bg-gray-100 disabled:cursor-not-allowed"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">📊 Statut</label>
                            <select
                                v-model="filtresDate.statut"
                                @change="chargerEncaissementsRecents"
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-2 transition focus:border-green-500 focus:ring-2 focus:ring-green-500"
                            >
                                <option value="">Tous les statuts</option>
                                <option value="valide">✅ Validé</option>
                                <option value="en_attente">⏳ En attente</option>
                                <option value="rejete">❌ Rejeté</option>
                                <option value="annule">🚫 Annulé</option>
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button
                                @click="reinitialiserFiltresDate"
                                class="w-full rounded-lg bg-gray-500 px-4 py-2 font-semibold text-white transition hover:bg-gray-600"
                            >
                                🔄 Réinitialiser
                            </button>
                        </div>
                    </div>
                </div>

                <div v-if="chargementEncaissements" class="flex items-center justify-center gap-3 py-12 text-green-600">
                    <svg class="h-8 w-8 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    <span class="font-medium">Chargement des encaissements...</span>
                </div>
                <div v-else-if="encaissementsRecents.length > 0" class="space-y-3">
                    <div
                        v-for="encaissement in encaissementsRecents"
                        :key="encaissement.id"
                        :class="[
                            'flex items-center justify-between rounded-lg p-4 transition-colors border-l-4',
                            getStatutClass(encaissement.statut)
                        ]"
                    >
                        <div class="flex-1">
                            <div class="flex items-center gap-2">
                                <div class="font-semibold text-gray-900">{{ encaissement.description }}</div>
                                <span :class="getStatutBadgeClass(encaissement.statut)" class="rounded-full px-2 py-1 text-xs font-medium">
                                    {{ getStatutLabel(encaissement.statut) }}
                                </span>
                            </div>
                            <div class="text-sm text-gray-600 mt-1">{{ encaissement.date }} • {{ encaissement.caissier }}</div>
                            <div v-if="encaissement.statut === 'rejete' && encaissement.motif" class="text-xs text-red-600 mt-1 italic">
                                Motif: {{ encaissement.motif }}
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="text-right">
                                <div :class="['font-bold', getMontantClass(encaissement.statut)]">{{ encaissement.montant }}</div>
                            </div>
                            <!-- Bouton Imprimer reçu (pour encaissements validés) -->
                            <button 
                                v-if="encaissement.statut === 'valide'"
                                @click="imprimerRecu(encaissement)"
                                class="text-blue-600 hover:text-blue-800 hover:bg-blue-50 p-2 rounded-lg transition-all duration-200"
                                title="Imprimer le reçu">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
                <div v-else class="py-8 text-center text-gray-500">
                    <p>Aucun encaissement trouvé pour la période sélectionnée</p>
                </div>
            </div>

            <!-- Modal de Confirmation -->
            <transition name="fade">
                <div v-if="modalConfirmation" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
                    <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl" @click.stop>
                        <!-- En-tête de la modal -->
                        <div class="rounded-t-2xl bg-gradient-to-r from-green-600 to-green-700 p-6 text-white">
                            <h3 class="flex items-center gap-3 text-2xl font-bold">
                                <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                    ></path>
                                </svg>
                                Confirmer l'encaissement
                            </h3>
                            <p class="mt-2 text-green-100">Veuillez vérifier les informations avant de valider</p>
                        </div>

                        <!-- Contenu de la modal -->
                        <div class="p-6">
                            <div class="space-y-4">
                                <!-- Caisse -->
                                <div class="rounded-lg border-2 border-green-100 bg-green-50 p-4">
                                    <div class="mb-2 text-sm font-medium text-green-700">🏦 Caisse</div>
                                    <div class="font-bold text-gray-900">
                                        {{ caisses.find((c) => c.id === form.caisse_id)?.nom || 'N/A' }}
                                    </div>
                                </div>

                                <!-- Montant -->
                                <div class="rounded-lg border-2 border-green-100 bg-green-50 p-4">
                                    <div class="mb-2 text-sm font-medium text-green-700">💰 Montant</div>
                                    <div class="text-3xl font-bold text-green-600">{{ formatMontant(Number(form.montant)) }}</div>
                                </div>

                                <!-- Informations complémentaires -->
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="rounded-lg bg-gray-50 p-4">
                                        <div class="mb-1 text-xs font-medium text-gray-600">📅 Date</div>
                                        <div class="font-semibold text-gray-900">{{ new Date(form.date_operation).toLocaleString('fr-FR') }}</div>
                                    </div>
                                    <div class="rounded-lg bg-gray-50 p-4">
                                        <div class="mb-1 text-xs font-medium text-gray-600">👨‍💼 Caissier</div>
                                        <div class="font-semibold text-gray-900">
                                            {{ caissiers.find((c) => c.id === form.caissier_id)?.nom_complet || 'N/A' }}
                                        </div>
                                    </div>
                                </div>

                                <!-- Document (si fourni) -->
                                <div v-if="form.document" class="rounded-lg bg-blue-50 p-4">
                                    <div class="mb-1 text-sm font-medium text-blue-700">📄 Document</div>
                                    <div class="font-semibold text-gray-900">{{ form.document }}</div>
                                </div>

                                <!-- Description -->
                                <div class="rounded-lg bg-gray-50 p-4">
                                    <div class="mb-1 text-sm font-medium text-gray-600">📝 Description</div>
                                    <div class="text-gray-900">{{ form.description }}</div>
                                </div>

                                <!-- Motif (si fourni) -->
                                <div v-if="form.motif" class="rounded-lg bg-gray-50 p-4">
                                    <div class="mb-1 text-sm font-medium text-gray-600">💬 Motif</div>
                                    <div class="text-gray-900">{{ form.motif }}</div>
                                </div>

                                <!-- Statut -->
                                <div class="rounded-lg bg-gray-50 p-4">
                                    <div class="mb-1 text-sm font-medium text-gray-600">📊 Statut</div>
                                    <div class="font-semibold" :class="form.statut === 'valide' ? 'text-green-600' : 'text-yellow-600'">
                                        {{ form.statut === 'valide' ? '✅ Validation immédiate' : '⏳ En attente de validation' }}
                                    </div>
                                </div>
                            </div>

                            <!-- Boutons d'action -->
                            <div class="mt-6 flex justify-end gap-4">
                                <button
                                    type="button"
                                    @click="annulerConfirmation"
                                    :disabled="enCoursEnregistrement"
                                    class="rounded-lg bg-gray-500 px-6 py-3 font-semibold text-white shadow-md transition-all duration-200 hover:bg-gray-600 hover:shadow-lg disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    ❌ Annuler
                                </button>
                                <button
                                    type="button"
                                    @click="confirmerEnregistrement"
                                    :disabled="enCoursEnregistrement"
                                    class="flex items-center gap-2 rounded-lg bg-gradient-to-r from-green-600 to-green-700 px-8 py-3 font-bold text-white shadow-lg transition-all duration-200 hover:from-green-700 hover:to-green-800 hover:shadow-xl disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <svg v-if="!enCoursEnregistrement" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    <svg v-else class="h-5 w-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                        ></path>
                                    </svg>
                                    {{ enCoursEnregistrement ? 'Enregistrement...' : "✅ Confirmer l'encaissement" }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </transition>

            <!-- Notification Toast -->
            <transition name="slide-fade">
                <div
                    v-if="notification.visible"
                    :class="notification.type === 'success' ? 'bg-green-500' : 'bg-red-500'"
                    class="fixed right-6 bottom-6 z-50 flex max-w-md items-center gap-3 rounded-lg px-6 py-4 text-white shadow-2xl"
                >
                    <svg v-if="notification.type === 'success'" class="h-6 w-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                        ></path>
                    </svg>
                    <svg v-else class="h-6 w-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                        ></path>
                    </svg>
                    <div class="flex-1 font-semibold">{{ notification.message }}</div>
                    <button @click="notification.visible = false" class="flex-shrink-0 transition-opacity hover:opacity-75">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </transition>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { onMounted, reactive, ref, watch } from 'vue';
import AutoSuggestInput from './AutoSuggestInput.vue';
import { getDownloadUrl } from '@/utils/url';

// Données
const agences = ref([]);
const caisses = ref([]);
const caissesToutes = ref([]);
const caissiers = ref([]);
const encaissementsRecents = ref([]);
const enCoursEnregistrement = ref(false);
const chargementEncaissements = ref(false);
const documentSuggestions = ref([]);
const totalEncaissements = ref(0);

// Debounce des filtres texte (évite une requête à chaque frappe)
let debounceFiltresTimer: ReturnType<typeof setTimeout> | null = null;
let abortControllerEncaissements: AbortController | null = null;

// Filtres
const filtresDate = reactive({
    afficherTout: false,
    caisse_id: '',
    date_debut: '',
    date_fin: '',
    statut: '',
    caissier_id: '',
    nom_client: '',
    document: '',
});

// Formulaire
const form = reactive({
    agence_id: '',
    caisse_id: '',
    caissier_id: '',
    montant: '',
    description: '',
    date_operation: new Date().toISOString().slice(0, 16),
    document: '',
    motif: '',
    statut: 'valide',
});

// Notification
const notification = ref({ visible: false, message: '', type: 'success' });

// Modal de confirmation
const modalConfirmation = ref(false);

// Méthodes
const afficherNotification = (message: string, type: 'success' | 'error' = 'success') => {
    notification.value = { visible: true, message, type };
    setTimeout(() => {
        notification.value.visible = false;
    }, 5000);
};

const formatMontant = (montant: number) => {
    // Gérer les cas NaN, null, undefined
    if (!montant || isNaN(montant) || montant === null || montant === undefined) {
        return '0 FCFA';
    }
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XOF',
        minimumFractionDigits: 0,
    })
        .format(montant)
        .replace('XOF', 'FCFA');
};

const getStatutClass = (statut: string) => {
    switch (statut) {
        case 'valide':
            return 'bg-green-50 border-green-400 hover:bg-green-100';
        case 'rejete':
            return 'bg-red-50 border-red-400 hover:bg-red-100';
        case 'annule':
            return 'bg-gray-100 border-gray-400 hover:bg-gray-200';
        case 'en_attente':
            return 'bg-yellow-50 border-yellow-400 hover:bg-yellow-100';
        default:
            return 'bg-gray-50 border-gray-300 hover:bg-gray-100';
    }
};

const getStatutLabel = (statut: string) => {
    switch (statut) {
        case 'valide':
            return '✅ Validé';
        case 'rejete':
            return '❌ Rejeté';
        case 'annule':
            return '🚫 Annulé';
        case 'en_attente':
            return '⏳ En attente';
        default:
            return statut;
    }
};

const getStatutTextClass = (statut: string) => {
    switch (statut) {
        case 'rejete':
            return 'text-red-700';
        case 'annule':
            return 'text-gray-700';
        case 'en_attente':
            return 'text-yellow-700';
        default:
            return 'text-gray-600';
    }
};

const getStatutBadgeClass = (statut: string) => {
    switch (statut) {
        case 'valide':
            return 'text-green-700 font-semibold';
        case 'rejete':
            return 'text-red-700 font-semibold';
        case 'annule':
            return 'text-gray-600 font-semibold';
        case 'en_attente':
            return 'text-yellow-700 font-semibold';
        default:
            return 'text-gray-500';
    }
};

const getMontantClass = (statut: string) => {
    switch (statut) {
        case 'valide':
            return 'text-green-600';
        case 'rejete':
            return 'text-red-600 line-through';
        case 'annule':
            return 'text-gray-500 line-through';
        case 'en_attente':
            return 'text-yellow-600';
        default:
            return 'text-gray-600';
    }
};

const sauvegarderEncaissement = () => {
    // Afficher la modal de confirmation au lieu d'enregistrer directement
    modalConfirmation.value = true;
};

const confirmerEnregistrement = async () => {
    enCoursEnregistrement.value = true;
    try {
        const response = await axiosInstance.post('/mouvements-caisse/encaissement', form);

        if (response.data.success) {
            modalConfirmation.value = false;
            afficherNotification('✅ Encaissement enregistré avec succès!', 'success');
            reinitialiserFormulaire();
            // Recharger les données
            await Promise.all([chargerEncaissementsRecents(), chargerCaisses()]);
        }
    } catch (error: any) {
        console.error("Erreur lors de l'enregistrement:", error);
        const message = error.response?.data?.message || "Erreur lors de l'enregistrement de l'encaissement";
        afficherNotification(message, 'error');
    } finally {
        enCoursEnregistrement.value = false;
    }
};

const annulerConfirmation = () => {
    modalConfirmation.value = false;
};

const chargerCaisses = async () => {
    try {
        const response = await axiosInstance.get('/caisses');
        caissesToutes.value = response.data;
        // Réappliquer le filtre si une agence est sélectionnée
        if (form.agence_id) {
            filtrerCaissesParAgence();
        }
    } catch (error) {
        console.error('Erreur lors du chargement des caisses:', error);
    }
};

const filtrerCaissesParAgence = () => {
    if (form.agence_id) {
        // Convertir les deux valeurs en nombres pour une comparaison fiable
        // En production, les types peuvent différer (string vs number)
        const agenceIdNumber = Number(form.agence_id);
        caisses.value = caissesToutes.value.filter((c: any) => {
            // Convertir aussi l'agence_id de la caisse en nombre pour la comparaison
            const caisseAgenceId = Number(c.agence_id);
            return caisseAgenceId === agenceIdNumber;
        });

        // Debug : afficher les caisses filtrées
        console.log('🏦 Filtrage des caisses pour agence_id:', agenceIdNumber);
        console.log('📦 Nombre de caisses trouvées:', caisses.value.length);
        console.log(
            '💰 Détails des caisses:',
            caisses.value.map((c: any) => ({
                nom: c.nom,
                solde: c.solde_actuel,
            })),
        );
    } else {
        caisses.value = [];
    }
    // Réinitialiser la caisse sélectionnée si elle n'est plus dans la liste
    if (form.caisse_id && !caisses.value.find((c: any) => c.id === form.caisse_id)) {
        form.caisse_id = '';
    }
};

const reinitialiserFormulaire = () => {
    form.agence_id = '';
    form.caisse_id = '';
    form.caissier_id = '';
    form.montant = '';
    form.description = '';
    form.date_operation = new Date().toISOString().slice(0, 16);
    form.document = '';
    form.motif = '';
    form.statut = 'valide';
    caisses.value = [];
};

const chargerEncaissementsRecents = async () => {
    // Annuler la requête précédente si elle est encore en cours
    if (abortControllerEncaissements) {
        abortControllerEncaissements.abort();
    }
    abortControllerEncaissements = new AbortController();
    const signal = abortControllerEncaissements.signal; // utilisé dans finally

    chargementEncaissements.value = true;
    try {
        const params: any = { type_mouvement: 'encaissement' };
        
        // Si "Afficher tout" est coché, ne pas appliquer de filtre de date
        if (!filtresDate.afficherTout) {
            // Par défaut, charger seulement les opérations de la journée si aucune date n'est spécifiée
            const aujourdhui = new Date().toISOString().split('T')[0];
            if (!filtresDate.date_debut && !filtresDate.date_fin) {
                params.date_debut = aujourdhui;
                params.date_fin = aujourdhui;
            } else {
                // Ajouter les filtres de date si définis
                if (filtresDate.date_debut) {
                    params.date_debut = filtresDate.date_debut;
                }
                if (filtresDate.date_fin) {
                    params.date_fin = filtresDate.date_fin;
                }
            }
        } else {
            // Si "Afficher tout" est coché mais que des dates sont spécifiées, les utiliser
            if (filtresDate.date_debut) {
                params.date_debut = filtresDate.date_debut;
            }
            if (filtresDate.date_fin) {
                params.date_fin = filtresDate.date_fin;
            }
        }
        
        // Ajouter le filtre par caisse si défini
        if (filtresDate.caisse_id) {
            params.caisse_id = filtresDate.caisse_id;
        }
        
        // Ajouter le filtre par statut si défini
        if (filtresDate.statut) {
            params.statut = filtresDate.statut;
        }
        
        // Filtre par caissier (qui a effectué l'encaissement)
        if (filtresDate.caissier_id) {
            params.caissier_id = filtresDate.caissier_id;
        }
        
        // Filtre par nom du client (recherche dans la description)
        if (filtresDate.nom_client && filtresDate.nom_client.trim()) {
            params.nom_client = filtresDate.nom_client.trim();
        }
        
        // Filtre par numéro de document / référence
        if (filtresDate.document && filtresDate.document.trim()) {
            params.document = filtresDate.document.trim();
        }
        
        const response = await axiosInstance.get('/mouvements-caisse', { params, signal });
        
        // Ne pas mettre à jour si la requête a été annulée
        if (signal.aborted) return;
        
        const listeComplete = Array.isArray(response.data) ? response.data : [];
        // Afficher au plus 50 lignes dans la liste
        encaissementsRecents.value = listeComplete.slice(0, 50);
        
        // Total = somme de TOUS les encaissements validés (pas seulement les 50 affichés)
        const sommeMontant = (enc: any) => {
            if (enc.statut !== 'valide') return 0;
            if (enc.montant_brut !== undefined && enc.montant_brut !== null) {
                return Number(enc.montant_brut) || 0;
            }
            if (enc.montant) {
                const montantStr = enc.montant.toString().replace(/\s/g, '').replace('FCFA', '').trim();
                return Number(montantStr) || 0;
            }
            return 0;
        };
        totalEncaissements.value = listeComplete.reduce((total: number, enc: any) => {
            const montant = sommeMontant(enc);
            return isNaN(total + montant) ? total : total + montant;
        }, 0);
    } catch (error: any) {
        if (error.name === 'AbortError' || error.code === 'ERR_CANCELED') return;
        console.error('Erreur lors du chargement des encaissements récents:', error);
        encaissementsRecents.value = [];
        totalEncaissements.value = 0;
    } finally {
        if (!signal.aborted) {
            chargementEncaissements.value = false;
        }
    }
};

// Debounce 400 ms pour les champs texte : une seule requête après que l'utilisateur ait arrêté de taper
const appliquerFiltresAvecDebounce = () => {
    if (debounceFiltresTimer) clearTimeout(debounceFiltresTimer);
    debounceFiltresTimer = setTimeout(() => {
        debounceFiltresTimer = null;
        chargerEncaissementsRecents();
    }, 400);
};

const reinitialiserFiltresDate = () => {
    filtresDate.afficherTout = false;
    filtresDate.caisse_id = '';
    filtresDate.date_debut = '';
    filtresDate.date_fin = '';
    filtresDate.statut = '';
    filtresDate.caissier_id = '';
    filtresDate.nom_client = '';
    filtresDate.document = '';
    if (debounceFiltresTimer) {
        clearTimeout(debounceFiltresTimer);
        debounceFiltresTimer = null;
    }
    chargerEncaissementsRecents();
};

const chargerSuggestionsDocuments = async (searchTerm: string = '') => {
    try {
        const response = await axiosInstance.get('/api/documents/search', {
            params: { q: searchTerm, limit: 20 },
        });
        documentSuggestions.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des suggestions de documents:', error);
        documentSuggestions.value = [];
    }
};

const onDocumentSelected = (suggestion: any) => {
    console.log('Document sélectionné:', suggestion);
    // Pré-remplir la description si elle est vide
    if (!form.description && suggestion.description) {
        const docDescription = `Encaissement pour ${suggestion.type}: ${suggestion.reference}`;
        form.description = docDescription;
    }
};

// Imprimer le reçu d'encaissement
const imprimerRecu = (encaissement: any) => {
    if (!encaissement || !encaissement.id) {
        afficherNotification('Encaissement invalide', 'error');
        return;
    }
    
    // Vérifier que c'est un encaissement validé
    if (encaissement.statut !== 'valide') {
        afficherNotification('Seuls les encaissements validés peuvent être imprimés', 'error');
        return;
    }
    
    try {
        // Ouvrir le PDF dans un nouvel onglet en utilisant getDownloadUrl pour le chemin correct
        const url = getDownloadUrl(`/mouvements-caisse/${encaissement.id}/recu/pdf`);
        window.open(url, '_blank');
        afficherNotification('Génération du reçu en cours...', 'success');
    } catch (error) {
        console.error('Erreur lors de l\'impression:', error);
        afficherNotification('Erreur lors de l\'impression du reçu', 'error');
    }
};

// Surveiller les changements du champ document pour charger les suggestions
watch(
    () => form.document,
    (newValue: string) => {
        if (newValue && newValue.length >= 1) {
            chargerSuggestionsDocuments(newValue);
        } else {
            // Charger les documents récents si le champ est vide
            chargerSuggestionsDocuments('');
        }
    },
    { immediate: false },
);

// Chargement initial
onMounted(async () => {
    try {
        const [agencesRes, caissesRes, caissiersRes] = await Promise.all([
            axiosInstance.get('/api/agences', { params: { all: true } }),
            axiosInstance.get('/caisses'),
            axiosInstance.get('/caissiers'),
        ]);

        agences.value = agencesRes.data;
        caissesToutes.value = caissesRes.data;
        caissiers.value = caissiersRes.data;

        // Debug : afficher les données chargées
        console.log('✅ Données chargées:');
        console.log("🏢 Nombre d'agences:", agences.value.length);
        console.log('🏦 Nombre de caisses totales:', caissesToutes.value.length);
        console.log(
            '💰 Détail des caisses:',
            caissesToutes.value.map((c: any) => ({
                id: c.id,
                nom: c.nom,
                agence_id: c.agence_id,
                solde_actuel: c.solde_actuel,
            })),
        );
        console.log('👨‍💼 Nombre de caissiers:', caissiers.value.length);

        chargerEncaissementsRecents();
        // Charger les suggestions de documents récents au démarrage
        chargerSuggestionsDocuments('');
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
        afficherNotification('Erreur lors du chargement des données', 'error');
    }
});
</script>

<style scoped>
.slide-fade-enter-active {
    transition: all 0.3s ease-out;
}

.slide-fade-leave-active {
    transition: all 0.2s cubic-bezier(1, 0.5, 0.8, 1);
}

.slide-fade-enter-from,
.slide-fade-leave-to {
    transform: translateX(20px);
    opacity: 0;
}

.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
