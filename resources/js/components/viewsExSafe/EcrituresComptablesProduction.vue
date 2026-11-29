<template>
    <div class="min-h-screen bg-gray-50 py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <!-- En-tête -->
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-900">Écritures Comptables de Production</h1>
                <p class="mt-2 text-gray-600">Gérez les écritures comptables automatiques liées à la production</p>
            </div>

            <!-- Boutons d'action -->
            <div class="mb-6 flex items-center justify-between">
                <div class="flex gap-2">
                    <button
                        @click="genererEcritures"
                        class="rounded-lg bg-green-600 px-6 py-3 font-medium text-white transition-colors hover:bg-green-700"
                    >
                        🔄 Générer Écritures
                    </button>
                    <button
                        @click="validerEcritures"
                        class="rounded-lg bg-blue-600 px-6 py-3 font-medium text-white transition-colors hover:bg-blue-700"
                    >
                        ✅ Valider Écritures
                    </button>
                </div>
                <div class="flex gap-2">
                    <button @click="exporterCSV" class="rounded-lg bg-purple-600 px-4 py-2 text-white transition-colors hover:bg-purple-700">
                        📊 Export CSV
                    </button>
                    <button @click="afficherStatistiques" class="rounded-lg bg-orange-600 px-4 py-2 text-white transition-colors hover:bg-orange-700">
                        📈 Statistiques
                    </button>
                </div>
            </div>

            <!-- Filtres avancés -->
            <div class="mb-6 rounded-lg bg-white p-6 shadow">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-900">🔍 Filtres avancés</h3>
                    <button
                        @click="reinitialiserFiltres"
                        class="rounded bg-gray-500 px-3 py-1 text-sm text-white transition-colors hover:bg-gray-600"
                    >
                        🔄 Réinitialiser
                    </button>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Recherche</label>
                        <input
                            v-model="filtres.recherche"
                            placeholder="Numéro, libellé, compte..."
                            class="w-full rounded border p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Statut</label>
                        <select v-model="filtres.statut" class="w-full rounded border p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500">
                            <option value="">Tous</option>
                            <option value="brouillon">Brouillon</option>
                            <option value="validé">Validé</option>
                            <option value="comptabilisé">Comptabilisé</option>
                            <option value="annulé">Annulé</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Type d'écriture</label>
                        <select
                            v-model="filtres.type_ecriture"
                            class="w-full rounded border p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                        >
                            <option value="">Tous</option>
                            <option value="consommation_mp">Consommation MP</option>
                            <option value="fin_production">Fin Production</option>
                            <option value="charges_production">Charges Production</option>
                            <option value="variation_stock">Variation Stock</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Période</label>
                        <select v-model="filtres.periode" class="w-full rounded border p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500">
                            <option value="">Toutes</option>
                            <option value="aujourd_hui">Aujourd'hui</option>
                            <option value="cette_semaine">Cette semaine</option>
                            <option value="ce_mois">Ce mois</option>
                            <option value="ce_trimestre">Ce trimestre</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Configuration des paramètres -->
            <div class="mb-6 rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-gray-900">⚙️ Configuration des paramètres comptables</h3>
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Compte matières premières</label>
                        <input
                            v-model="parametres.compte_matieres"
                            placeholder="601000"
                            class="w-full rounded border p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                        />
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Compte stocks produits</label>
                        <input
                            v-model="parametres.compte_stocks_produits"
                            placeholder="350000"
                            class="w-full rounded border p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                        />
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Compte charges production</label>
                        <input
                            v-model="parametres.compte_charges_production"
                            placeholder="602000"
                            class="w-full rounded border p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                        />
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Compte variation stocks</label>
                        <input
                            v-model="parametres.compte_variation_stocks"
                            placeholder="603000"
                            class="w-full rounded border p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                        />
                    </div>
                </div>
                <div class="mt-4 flex gap-2">
                    <button @click="sauvegarderParametres" class="rounded bg-blue-600 px-4 py-2 text-white transition-colors hover:bg-blue-700">
                        💾 Sauvegarder
                    </button>
                    <button @click="chargerParametres" class="rounded bg-gray-600 px-4 py-2 text-white transition-colors hover:bg-gray-700">
                        🔄 Charger
                    </button>
                </div>
            </div>

            <!-- Liste des écritures -->
            <div class="overflow-hidden rounded-lg bg-white shadow">
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-medium text-gray-900">
                            Écritures Comptables
                            <span class="ml-2 text-sm text-gray-500"
                                >({{ ecrituresFiltrees.length }} résultat{{ ecrituresFiltrees.length > 1 ? 's' : '' }})</span
                            >
                        </h3>
                        <div class="flex gap-2">
                            <button @click="selectionnerTout" class="text-sm text-blue-600 hover:text-blue-800">Sélectionner tout</button>
                            <button @click="validerSelection" class="text-sm text-green-600 hover:text-green-800">Valider sélection</button>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">
                                    <input type="checkbox" v-model="selectionTout" @change="toggleSelectionTout" />
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Numéro</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Libellé</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Débit</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Crédit</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <tr v-for="ecriture in ecrituresFiltrees" :key="identifiant(ecriture)" class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <input type="checkbox" v-model="ecriture.selectionne" :disabled="ecriture.statut === 'comptabilisé'" />
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                    {{ formatDate(ecriture.date_ecriture) }}
                                </td>
                                <td class="px-6 py-4 text-sm font-medium whitespace-nowrap text-gray-900">
                                    {{ ecriture.numero_ecriture }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    <div>
                                        <div class="font-medium">{{ ecriture.libelle }}</div>
                                        <div v-if="ecriture.reference_production" class="text-xs text-gray-500">
                                            Ref: {{ ecriture.reference_production }}
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getTypeClass(ecriture.type_ecriture)" class="rounded-full px-2 py-1 text-xs font-medium">
                                        {{ getTypeLabel(ecriture.type_ecriture) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                    <div v-if="ecriture.montant_debit > 0">
                                        <div class="font-medium">{{ ecriture.compte_debit }}</div>
                                        <div class="text-gray-500">{{ formatPrix(ecriture.montant_debit) }}</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                    <div v-if="ecriture.montant_credit > 0">
                                        <div class="font-medium">{{ ecriture.compte_credit }}</div>
                                        <div class="text-gray-500">{{ formatPrix(ecriture.montant_credit) }}</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getStatutClass(ecriture.statut)" class="rounded-full px-2 py-1 text-xs font-medium">
                                        {{ getStatutLabel(ecriture.statut) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                    <div class="flex space-x-2">
                                        <button @click="voirDetails(ecriture)" class="text-blue-600 hover:text-blue-900">Détails</button>
                                        <button
                                            v-if="ecriture.statut === 'brouillon'"
                                            @click="validerEcriture(ecriture)"
                                            class="text-green-600 hover:text-green-900"
                                        >
                                            Valider
                                        </button>
                                        <button
                                            v-if="ecriture.statut === 'validé'"
                                            @click="comptabiliserEcriture(ecriture)"
                                            class="text-purple-600 hover:text-purple-900"
                                        >
                                            Comptabiliser
                                        </button>
                                        <button @click="confirmerSuppression(ecriture)" class="text-red-600 hover:text-red-900">Supprimer</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="ecrituresFiltrees.length === 0" class="py-8 text-center text-gray-500">Aucune écriture comptable trouvée</div>
            </div>

            <!-- Résumé -->
            <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-4">
                <div class="rounded-lg bg-white p-4 shadow">
                    <h4 class="text-sm font-medium text-gray-500">Total écritures</h4>
                    <p class="text-2xl font-bold text-gray-900">{{ ecrituresFiltrees.length }}</p>
                </div>
                <div class="rounded-lg bg-white p-4 shadow">
                    <h4 class="text-sm font-medium text-gray-500">Montant total</h4>
                    <p class="text-2xl font-bold text-green-600">{{ formatPrix(montantTotal) }}</p>
                </div>
                <div class="rounded-lg bg-white p-4 shadow">
                    <h4 class="text-sm font-medium text-gray-500">En attente</h4>
                    <p class="text-2xl font-bold text-yellow-600">{{ ecrituresEnAttente }}</p>
                </div>
                <div class="rounded-lg bg-white p-4 shadow">
                    <h4 class="text-sm font-medium text-gray-500">Comptabilisées</h4>
                    <p class="text-2xl font-bold text-blue-600">{{ ecrituresComptabilisees }}</p>
                </div>
            </div>
        </div>

        <!-- Modal Détails Écriture -->
        <div v-if="modalDetailsVisible" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
            <div class="relative top-20 mx-auto w-11/12 rounded-md border bg-white p-5 shadow-lg md:w-3/4 lg:w-1/2">
                <div class="mt-3">
                    <!-- En-tête du modal -->
                    <div class="mb-6 flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900">📋 Détails de l'Écriture Comptable</h3>
                        <button @click="fermerModalDetails" class="text-xl font-bold text-gray-400 hover:text-gray-600">×</button>
                    </div>

                    <!-- Contenu du modal -->
                    <div v-if="ecritureSelectionnee" class="space-y-6">
                        <!-- Informations générales -->
                        <div class="rounded-lg bg-gray-50 p-4">
                            <h4 class="text-md mb-3 font-semibold text-gray-800">📄 Informations Générales</h4>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Numéro d'écriture</label>
                                    <p class="text-sm font-medium text-gray-900">{{ ecritureSelectionnee.numero_ecriture }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Date d'écriture</label>
                                    <p class="text-sm text-gray-900">{{ formatDate(ecritureSelectionnee.date_ecriture) }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Type d'écriture</label>
                                    <span
                                        :class="getTypeClass(ecritureSelectionnee.type_ecriture)"
                                        class="rounded-full px-2 py-1 text-xs font-medium"
                                    >
                                        {{ getTypeLabel(ecritureSelectionnee.type_ecriture) }}
                                    </span>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Statut</label>
                                    <span :class="getStatutClass(ecritureSelectionnee.statut)" class="rounded-full px-2 py-1 text-xs font-medium">
                                        {{ getStatutLabel(ecritureSelectionnee.statut) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Libellé et description -->
                        <div class="rounded-lg bg-gray-50 p-4">
                            <h4 class="text-md mb-3 font-semibold text-gray-800">📝 Libellé et Description</h4>
                            <div class="space-y-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Libellé</label>
                                    <p class="text-sm text-gray-900">{{ ecritureSelectionnee.libelle }}</p>
                                </div>
                                <div v-if="ecritureSelectionnee.description">
                                    <label class="block text-sm font-medium text-gray-600">Description</label>
                                    <p class="text-sm text-gray-900">{{ ecritureSelectionnee.description }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Informations comptables -->
                        <div class="rounded-lg bg-gray-50 p-4">
                            <h4 class="text-md mb-3 font-semibold text-gray-800">💰 Informations Comptables</h4>
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                                <!-- Débit -->
                                <div class="rounded border-l-4 border-red-400 bg-red-50 p-3">
                                    <h5 class="mb-2 text-sm font-semibold text-red-800">Débit</h5>
                                    <div class="space-y-1">
                                        <div>
                                            <label class="block text-xs font-medium text-red-600">Compte</label>
                                            <p class="text-sm font-medium text-red-900">{{ ecritureSelectionnee.compte_debit || 'Non défini' }}</p>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-red-600">Montant</label>
                                            <p class="text-sm font-bold text-red-900">{{ formatPrix(ecritureSelectionnee.montant_debit) }}</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Crédit -->
                                <div class="rounded border-l-4 border-green-400 bg-green-50 p-3">
                                    <h5 class="mb-2 text-sm font-semibold text-green-800">Crédit</h5>
                                    <div class="space-y-1">
                                        <div>
                                            <label class="block text-xs font-medium text-green-600">Compte</label>
                                            <p class="text-sm font-medium text-green-900">{{ ecritureSelectionnee.compte_credit || 'Non défini' }}</p>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-green-600">Montant</label>
                                            <p class="text-sm font-bold text-green-900">{{ formatPrix(ecritureSelectionnee.montant_credit) }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Montants totaux -->
                            <div class="mt-4 border-t border-gray-200 pt-4">
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600">Montant HT</label>
                                        <p class="text-sm font-medium text-gray-900">{{ formatPrix(ecritureSelectionnee.montant_ht) }}</p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600">TVA</label>
                                        <p class="text-sm font-medium text-gray-900">{{ formatPrix(ecritureSelectionnee.montant_tva) }}</p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600">Montant TTC</label>
                                        <p class="text-sm font-bold text-gray-900">{{ formatPrix(ecritureSelectionnee.montant_ttc) }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Informations de production -->
                        <div class="rounded-lg bg-gray-50 p-4">
                            <h4 class="text-md mb-3 font-semibold text-gray-800">🏭 Informations de Production</h4>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div v-if="ecritureSelectionnee.ordre_production_id">
                                    <label class="block text-sm font-medium text-gray-600">Ordre de production</label>
                                    <p class="text-sm text-gray-900">ID: {{ ecritureSelectionnee.ordre_production_id }}</p>
                                </div>
                                <div v-if="ecritureSelectionnee.type_production">
                                    <label class="block text-sm font-medium text-gray-600">Type de production</label>
                                    <p class="text-sm text-gray-900">{{ ecritureSelectionnee.type_production }}</p>
                                </div>
                                <div v-if="ecritureSelectionnee.reference_production">
                                    <label class="block text-sm font-medium text-gray-600">Référence production</label>
                                    <p class="text-sm text-gray-900">{{ ecritureSelectionnee.reference_production }}</p>
                                </div>
                                <div v-if="ecritureSelectionnee.responsable_id">
                                    <label class="block text-sm font-medium text-gray-600">Responsable</label>
                                    <p class="text-sm text-gray-900">ID: {{ ecritureSelectionnee.responsable_id }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Écriture comptable complète -->
                        <div class="rounded-lg border-l-4 border-blue-400 bg-blue-50 p-4">
                            <h4 class="text-md mb-3 font-semibold text-blue-800">📊 Écriture Comptable Complète</h4>
                            <div class="rounded border bg-white p-3">
                                <div class="grid grid-cols-1 gap-4 text-sm md:grid-cols-3">
                                    <div class="text-center">
                                        <div class="font-semibold text-red-600">DÉBIT</div>
                                        <div class="text-lg font-bold text-red-700">{{ ecritureSelectionnee.compte_debit || 'N/A' }}</div>
                                        <div class="text-sm text-red-600">{{ formatPrix(ecritureSelectionnee.montant_debit) }}</div>
                                    </div>
                                    <div class="border-r border-l border-gray-300 text-center">
                                        <div class="font-semibold text-gray-600">ÉCRITURE</div>
                                        <div class="text-lg font-bold text-gray-700">{{ ecritureSelectionnee.numero_ecriture }}</div>
                                        <div class="text-xs text-gray-500">{{ formatDate(ecritureSelectionnee.date_ecriture) }}</div>
                                    </div>
                                    <div class="text-center">
                                        <div class="font-semibold text-green-600">CRÉDIT</div>
                                        <div class="text-lg font-bold text-green-700">{{ ecritureSelectionnee.compte_credit || 'N/A' }}</div>
                                        <div class="text-sm text-green-600">{{ formatPrix(ecritureSelectionnee.montant_credit) }}</div>
                                    </div>
                                </div>
                                <div class="mt-3 border-t border-gray-200 pt-3 text-center">
                                    <div class="text-sm font-medium text-gray-700">{{ ecritureSelectionnee.libelle }}</div>
                                    <div v-if="ecritureSelectionnee.description" class="mt-1 text-xs text-gray-500">
                                        {{ ecritureSelectionnee.description }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Notes et métadonnées -->
                        <div v-if="ecritureSelectionnee.notes || ecritureSelectionnee.created_at" class="rounded-lg bg-gray-50 p-4">
                            <h4 class="text-md mb-3 font-semibold text-gray-800">📝 Notes et Métadonnées</h4>
                            <div class="space-y-3">
                                <div v-if="ecritureSelectionnee.notes">
                                    <label class="block text-sm font-medium text-gray-600">Notes</label>
                                    <p class="text-sm text-gray-900">{{ ecritureSelectionnee.notes }}</p>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                    <div v-if="ecritureSelectionnee.created_at">
                                        <label class="block text-sm font-medium text-gray-600">Créée le</label>
                                        <p class="text-sm text-gray-900">{{ formatDate(ecritureSelectionnee.created_at) }}</p>
                                    </div>
                                    <div v-if="ecritureSelectionnee.updated_at">
                                        <label class="block text-sm font-medium text-gray-600">Modifiée le</label>
                                        <p class="text-sm text-gray-900">{{ formatDate(ecritureSelectionnee.updated_at) }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="mt-6 flex justify-end space-x-3 border-t border-gray-200 pt-4">
                        <button @click="fermerModalDetails" class="rounded bg-gray-500 px-4 py-2 text-white transition-colors hover:bg-gray-600">
                            Fermer
                        </button>
                        <button
                            v-if="ecritureSelectionnee && ecritureSelectionnee.statut === 'brouillon'"
                            @click="validerEcriture(ecritureSelectionnee)"
                            class="rounded bg-green-600 px-4 py-2 text-white transition-colors hover:bg-green-700"
                        >
                            ✅ Valider
                        </button>
                        <button
                            v-if="ecritureSelectionnee && ecritureSelectionnee.statut === 'validé'"
                            @click="comptabiliserEcriture(ecritureSelectionnee)"
                            class="rounded bg-purple-600 px-4 py-2 text-white transition-colors hover:bg-purple-700"
                        >
                            📊 Comptabiliser
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { computed, onMounted, ref } from 'vue';

const identifiant = (ecriture) => ecriture?.uuid || ecriture?.id;

const normaliserStatut = (statut) => {
    const statuts = {
        valide: 'validé',
        comptabilise: 'comptabilisé',
        annule: 'annulé',
    };
    return statuts[statut] || statut;
};

// État réactif
const ecritures = ref([]);
const selectionTout = ref(false);

// Modal détails
const modalDetailsVisible = ref(false);
const ecritureSelectionnee = ref(null);

// Filtres
const filtres = ref({
    recherche: '',
    statut: '',
    type_ecriture: '',
    periode: '',
});

// Paramètres comptables
const parametres = ref({
    compte_matieres: '601000',
    compte_stocks_produits: '350000',
    compte_charges_production: '602000',
    compte_variation_stocks: '603000',
});

// Computed properties
const ecrituresFiltrees = computed(() => {
    let result = ecritures.value;

    // Filtre par recherche
    if (filtres.value.recherche) {
        const terme = filtres.value.recherche.toLowerCase();
        result = result.filter(
            (ecriture) => ecriture.numero_ecriture.toLowerCase().includes(terme) || ecriture.libelle.toLowerCase().includes(terme),
        );
    }

    // Filtre par statut
    if (filtres.value.statut) {
        result = result.filter((ecriture) => ecriture.statut === filtres.value.statut);
    }

    // Filtre par type d'écriture
    if (filtres.value.type_ecriture) {
        result = result.filter((ecriture) => ecriture.type_ecriture === filtres.value.type_ecriture);
    }

    // Filtre par période
    if (filtres.value.periode) {
        const aujourdhui = new Date();

        switch (filtres.value.periode) {
            case 'aujourd_hui':
                result = result.filter((ecriture) => {
                    const dateEcriture = new Date(ecriture.date_ecriture);
                    return dateEcriture.toDateString() === aujourdhui.toDateString();
                });
                break;
            case 'cette_semaine':
                const debutSemaine = new Date(aujourdhui.setDate(aujourdhui.getDate() - aujourdhui.getDay()));
                result = result.filter((ecriture) => {
                    const dateEcriture = new Date(ecriture.date_ecriture);
                    return dateEcriture >= debutSemaine;
                });
                break;
            case 'ce_mois':
                result = result.filter((ecriture) => {
                    const dateEcriture = new Date(ecriture.date_ecriture);
                    return dateEcriture.getMonth() === aujourdhui.getMonth() && dateEcriture.getFullYear() === aujourdhui.getFullYear();
                });
                break;
        }
    }

    return result;
});

const montantTotal = computed(() => {
    return ecrituresFiltrees.value.reduce((total, ecriture) => {
        // Les montants sont directement dans l'écriture, pas dans des lignes
        const montantEcriture = (ecriture.montant_debit || 0) + (ecriture.montant_credit || 0);
        return total + montantEcriture;
    }, 0);
});

const ecrituresEnAttente = computed(() => {
    return ecrituresFiltrees.value.filter((e) => e.statut === 'brouillon').length;
});

const ecrituresComptabilisees = computed(() => {
    return ecrituresFiltrees.value.filter((e) => e.statut === 'comptabilisé').length;
});

// Méthodes
const chargerDonnees = async () => {
    try {
        const response = await axiosInstance.get('/api/ecritures-comptables-production');

        // Les endpoints paginés renvoient le paginateur à la racine de response.data
        const data = response.data?.data || response.data;

        ecritures.value = data.map((ecriture) => ({
            ...ecriture,
            statut: normaliserStatut(ecriture.statut),
            selectionne: false,
        }));
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
        if (window.$toast) {
            window.$toast.error('Erreur lors du chargement des écritures comptables');
        } else {
            alert('Erreur lors du chargement des écritures comptables');
        }
    }
};

const chargerParametres = async () => {
    try {
        const response = await axiosInstance.get('/api/parametres-comptables-production');
        parametres.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des paramètres:', error);
    }
};

const sauvegarderParametres = async () => {
    try {
        await axiosInstance.post('/api/parametres-comptables-production', parametres.value);
        if (window.$toast) {
            window.$toast.success('Paramètres sauvegardés avec succès');
        } else {
            alert('Paramètres sauvegardés avec succès');
        }
    } catch (error) {
        console.error('Erreur lors de la sauvegarde des paramètres:', error);
        if (window.$toast) {
            window.$toast.error('Erreur lors de la sauvegarde des paramètres');
        } else {
            alert('Erreur lors de la sauvegarde des paramètres');
        }
    }
};

const genererEcritures = async () => {
    try {
        const response = await axiosInstance.post('/api/ecritures-comptables-production/generer', {
            parametres: { ...parametres.value },
        });

        // Recharger les données
        await chargerDonnees();

        if (window.$toast) {
            window.$toast.success(`${response.data.nombre_ecritures} écritures générées avec succès`);
        } else {
            alert(`${response.data.nombre_ecritures} écritures générées avec succès`);
        }
    } catch (error) {
        console.error('Erreur lors de la génération des écritures:', error);
        if (window.$toast) {
            window.$toast.error('Erreur lors de la génération des écritures');
        } else {
            alert('Erreur lors de la génération des écritures');
        }
    }
};

const validerEcritures = async () => {
    const ecrituresSelectionnees = ecrituresFiltrees.value.filter((e) => e.selectionne);

    if (ecrituresSelectionnees.length === 0) {
        if (window.$toast) {
            window.$toast.warning('Aucune écriture sélectionnée');
        } else {
            alert('Aucune écriture sélectionnée');
        }
        return;
    }

    if (!confirm(`Valider ${ecrituresSelectionnees.length} écriture(s) ?`)) {
        return;
    }

    try {
        const ids = ecrituresSelectionnees.map(identifiant);
        await axiosInstance.post('/api/ecritures-comptables-production/valider-multiple', { ids });

        // Recharger les données
        await chargerDonnees();

        if (window.$toast) {
            window.$toast.success('Écritures validées avec succès');
        } else {
            alert('Écritures validées avec succès');
        }
    } catch (error) {
        console.error('Erreur lors de la validation:', error);
        if (window.$toast) {
            window.$toast.error('Erreur lors de la validation des écritures');
        } else {
            alert('Erreur lors de la validation des écritures');
        }
    }
};

const validerEcriture = async (ecriture) => {
    try {
        await axiosInstance.patch(`/api/ecritures-comptables-production/${identifiant(ecriture)}/valider`);

        // Mettre à jour le statut localement
        ecriture.statut = 'validé';

        // Fermer le modal si ouvert
        if (modalDetailsVisible.value) {
            fermerModalDetails();
        }

        if (window.$toast) {
            window.$toast.success('Écriture validée avec succès');
        } else {
            alert('Écriture validée avec succès');
        }
    } catch (error) {
        console.error('Erreur lors de la validation:', error);
        if (window.$toast) {
            window.$toast.error("Erreur lors de la validation de l'écriture");
        } else {
            alert("Erreur lors de la validation de l'écriture");
        }
    }
};

const comptabiliserEcriture = async (ecriture) => {
    try {
        await axiosInstance.patch(`/api/ecritures-comptables-production/${identifiant(ecriture)}/comptabiliser`);

        // Mettre à jour le statut localement
        ecriture.statut = 'comptabilisé';

        // Fermer le modal si ouvert
        if (modalDetailsVisible.value) {
            fermerModalDetails();
        }

        if (window.$toast) {
            window.$toast.success('Écriture comptabilisée avec succès');
        } else {
            alert('Écriture comptabilisée avec succès');
        }
    } catch (error) {
        console.error('Erreur lors de la comptabilisation:', error);
        if (window.$toast) {
            window.$toast.error("Erreur lors de la comptabilisation de l'écriture");
        } else {
            alert("Erreur lors de la comptabilisation de l'écriture");
        }
    }
};

const confirmerSuppression = async (ecriture) => {
    if (!confirm(`Supprimer l'écriture "${ecriture.numero_ecriture}" ?`)) {
        return;
    }

    try {
        await axiosInstance.delete(`/api/ecritures-comptables-production/${identifiant(ecriture)}`);

        // Retirer de la liste
        const index = ecritures.value.findIndex((e) => (e.uuid || e.id) === identifiant(ecriture));
        if (index > -1) {
            ecritures.value.splice(index, 1);
        }

        if (window.$toast) {
            window.$toast.success('Écriture supprimée avec succès');
        } else {
            alert('Écriture supprimée avec succès');
        }
    } catch (error) {
        console.error('Erreur lors de la suppression:', error);
        if (window.$toast) {
            window.$toast.error("Erreur lors de la suppression de l'écriture");
        } else {
            alert("Erreur lors de la suppression de l'écriture");
        }
    }
};

const voirDetails = (ecriture) => {
    ecritureSelectionnee.value = ecriture;
    modalDetailsVisible.value = true;
};

const fermerModalDetails = () => {
    modalDetailsVisible.value = false;
    ecritureSelectionnee.value = null;
};

const toggleSelectionTout = () => {
    ecrituresFiltrees.value.forEach((ecriture) => {
        if (ecriture.statut !== 'comptabilisé') {
            ecriture.selectionne = selectionTout.value;
        }
    });
};

const selectionnerTout = () => {
    selectionTout.value = true;
    toggleSelectionTout();
};

const validerSelection = () => {
    validerEcritures();
};

// Méthodes utilitaires
const getTypeLabel = (type) => {
    const labels = {
        consommation_mp: 'Consommation MP',
        fin_production: 'Fin Production',
        charges_production: 'Charges Production',
        variation_stock: 'Variation Stock',
    };
    return labels[type] || type;
};

const getTypeClass = (type) => {
    const classes = {
        consommation_mp: 'bg-red-100 text-red-800',
        fin_production: 'bg-green-100 text-green-800',
        charges_production: 'bg-blue-100 text-blue-800',
        variation_stock: 'bg-purple-100 text-purple-800',
    };
    return classes[type] || 'bg-gray-100 text-gray-800';
};

const getStatutLabel = (statut) => {
    const statutNormalise = normaliserStatut(statut);
    const labels = {
        brouillon: 'Brouillon',
        'validé': 'Validé',
        'comptabilisé': 'Comptabilisé',
        'annulé': 'Annulé',
    };
    return labels[statutNormalise] || statut;
};

const getStatutClass = (statut) => {
    const statutNormalise = normaliserStatut(statut);
    const classes = {
        brouillon: 'bg-yellow-100 text-yellow-800',
        'validé': 'bg-blue-100 text-blue-800',
        'comptabilisé': 'bg-green-100 text-green-800',
        'annulé': 'bg-red-100 text-red-800',
    };
    return classes[statutNormalise] || 'bg-gray-100 text-gray-800';
};

const formatDate = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('fr-FR');
};

const formatPrix = (prix) => {
    if (prix === null || prix === undefined) return '0 FCFA';
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XAF' }).format(prix);
};

const reinitialiserFiltres = () => {
    filtres.value = {
        recherche: '',
        statut: '',
        type_ecriture: '',
        periode: '',
    };
};

const exporterCSV = async () => {
    try {
        const response = await axiosInstance.get('/api/ecritures-comptables-production/export/csv', {
            responseType: 'blob',
        });

        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `ecritures_production_${new Date().toISOString().split('T')[0]}.csv`);
        document.body.appendChild(link);
        link.click();
        link.remove();
    } catch (error) {
        console.error("Erreur lors de l'export:", error);
        if (window.$toast) {
            window.$toast.error("Erreur lors de l'export CSV");
        } else {
            alert("Erreur lors de l'export CSV");
        }
    }
};

const afficherStatistiques = async () => {
    try {
        const response = await axiosInstance.get('/api/ecritures-comptables-production/statistiques');
        // Implémenter l'affichage des statistiques
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques:', error);
    }
};

// Initialisation
onMounted(() => {
    chargerDonnees();
    chargerParametres();
});
</script>
