<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <h1 class="mb-6 text-3xl font-bold text-blue-700">📅 Clôture Journalière</h1>

        <!-- En-tête avec informations de la journée -->
        <div class="mb-6 rounded-lg bg-white p-6 shadow">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-blue-700">📊 Bilan de la journée</h3>
                    <p class="text-sm text-gray-600">{{ dateCloture }}</p>
                </div>
                <div class="flex space-x-2">
                    <button
                        @click="ouvrirCloture"
                        :disabled="clotureOuverte"
                        class="rounded bg-green-600 px-4 py-2 text-white transition hover:bg-green-700 disabled:bg-gray-400"
                    >
                        🔓 Ouvrir clôture
                    </button>
                    <button
                        @click="fermerCloture"
                        :disabled="!clotureOuverte"
                        class="rounded bg-red-600 px-4 py-2 text-white transition hover:bg-red-700 disabled:bg-gray-400"
                    >
                        🔒 Fermer clôture
                    </button>
                </div>
            </div>

            <!-- Statut de la clôture -->
            <div class="flex items-center space-x-4">
                <div
                    :class="clotureOuverte ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                    class="rounded-full px-3 py-1 text-sm font-medium"
                >
                    {{ clotureOuverte ? '🔓 Clôture ouverte' : '🔒 Clôture fermée' }}
                </div>
                <div class="text-sm text-gray-600">Dernière clôture : {{ derniereCloture }}</div>
            </div>
        </div>

        <!-- Sélecteur de date -->
        <div class="mb-4 flex items-center gap-4 rounded-lg bg-white p-4 shadow">
            <label for="date-cloture" class="text-sm font-medium text-gray-700">📅 Date de clôture :</label>
            <input
                id="date-cloture"
                type="date"
                v-model="dateSelectionnee"
                @change="chargerDonnees"
                class="rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none"
            />
        </div>

        <!-- Statistiques de la journée -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-5">
            <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                <div class="text-2xl font-bold text-green-600">{{ stats.encaissements }}</div>
                <div class="text-sm text-green-700">Encaissements</div>
            </div>
            <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                <div class="text-2xl font-bold text-red-600">{{ stats.decaissements }}</div>
                <div class="text-sm text-red-700">Décaissements</div>
            </div>
            <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                <div class="text-2xl font-bold text-blue-600">{{ stats.solde_initial_journee || '0 FCFA' }}</div>
                <div class="text-sm text-blue-700">Solde initial</div>
            </div>
            <div class="rounded-lg border border-indigo-200 bg-indigo-50 p-4">
                <div class="text-2xl font-bold text-indigo-600">{{ stats.solde_fin_journee }}</div>
                <div class="text-sm text-indigo-700">Solde final</div>
            </div>
            <div class="rounded-lg border border-purple-200 bg-purple-50 p-4">
                <div class="text-2xl font-bold text-purple-600">{{ stats.nombre_mouvements }}</div>
                <div class="text-sm text-purple-700">Mouvements</div>
            </div>
        </div>

        <!-- Onglets -->
        <div class="mb-6 flex flex-wrap gap-2 rounded-lg bg-white p-2 shadow">
            <button
                @click="
                    ongletActif = 'factures';
                    chargerFactures();
                "
                :class="ongletActif === 'factures' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="rounded-lg px-4 py-2 text-sm transition-colors"
            >
                📄 Factures
            </button>
            <button
                @click="
                    ongletActif = 'encaissements';
                    chargerEncaissements();
                "
                :class="ongletActif === 'encaissements' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="rounded-lg px-4 py-2 text-sm transition-colors"
            >
                💰 Encaissements
            </button>
            <button
                @click="
                    ongletActif = 'decaissements';
                    chargerDecaissements();
                "
                :class="ongletActif === 'decaissements' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="rounded-lg px-4 py-2 text-sm transition-colors"
            >
                💸 Décaissements
            </button>
            <button
                @click="ongletActif = 'mouvements'"
                :class="ongletActif === 'mouvements' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="rounded-lg px-4 py-2 text-sm transition-colors"
            >
                📋 Mouvements
            </button>
            <button
                @click="
                    ongletActif = 'synthese';
                    chargerSynthese();
                "
                :class="ongletActif === 'synthese' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="rounded-lg px-4 py-2 text-sm transition-colors"
            >
                📊 Synthèse
            </button>
            <button
                @click="
                    ongletActif = 'arrete';
                    chargerArrete();
                "
                :class="ongletActif === 'arrete' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="rounded-lg px-4 py-2 text-sm transition-colors"
            >
                🏦 Arrêté Caisses
            </button>
            <button
                @click="ongletActif = 'rapprochement'"
                :class="ongletActif === 'rapprochement' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="rounded-lg px-4 py-2 text-sm transition-colors"
            >
                🔍 Rapprochement
            </button>
            <button
                @click="ongletActif = 'validation'"
                :class="ongletActif === 'validation' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="rounded-lg px-4 py-2 text-sm transition-colors"
            >
                ✅ Validation
            </button>
            <button
                @click="
                    ongletActif = 'historique';
                    chargerHistorique();
                "
                :class="ongletActif === 'historique' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="rounded-lg px-4 py-2 text-sm transition-colors"
            >
                📜 Historique
            </button>
        </div>

        <!-- Contenu de l'onglet Factures -->
        <div v-if="ongletActif === 'factures'" class="space-y-6">
            <!-- Filtre par caisse -->
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="flex items-center gap-4">
                    <label for="filtre-caisse-factures" class="text-sm font-medium text-gray-700">🏦 Caisse :</label>
                    <select
                        id="filtre-caisse-factures"
                        v-model="filtreCaisseFactures"
                        @change="chargerFactures"
                        class="max-w-md flex-1 rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                    >
                        <option value="">Toutes les caisses</option>
                        <option v-for="caisse in caisses" :key="caisse.id" :value="caisse.id">{{ caisse.nom }} ({{ caisse.agence }})</option>
                    </select>
                </div>
            </div>

            <!-- Statistiques des factures -->
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-700">📊 Statistiques des Factures</h3>

                <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <!-- Nombre total de factures -->
                    <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                        <div class="text-2xl font-bold text-blue-600">{{ statsFactures.nombre_total }}</div>
                        <div class="text-sm text-blue-700">Total Factures</div>
                        <div class="mt-1 text-xs text-gray-600">
                            {{ statsFactures.nombre_vente_direct }} vente direct, {{ statsFactures.nombre_terme }} à terme
                        </div>
                    </div>

                    <!-- Montant total HT -->
                    <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                        <div class="text-2xl font-bold text-green-600">{{ formatMontant(statsFactures.total_ht) }}</div>
                        <div class="text-sm text-green-700">Total HT</div>
                        <div class="mt-1 text-xs text-gray-600">{{ formatMontant(statsFactures.total_ht_vente_direct) }} vente direct</div>
                    </div>

                    <!-- Montant total TTC -->
                    <div class="rounded-lg border border-indigo-200 bg-indigo-50 p-4">
                        <div class="text-2xl font-bold text-indigo-600">{{ formatMontant(statsFactures.total_ttc) }}</div>
                        <div class="text-sm text-indigo-700">Total TTC</div>
                        <div class="mt-1 text-xs text-gray-600">{{ formatMontant(statsFactures.total_ttc_vente_direct) }} vente direct</div>
                    </div>

                    <!-- Nombre de modes de paiement -->
                    <div class="rounded-lg border border-purple-200 bg-purple-50 p-4">
                        <div class="text-2xl font-bold text-purple-600">{{ statsFactures.nombre_modes_paiement }}</div>
                        <div class="text-sm text-purple-700">Modes de Paiement</div>
                        <div class="mt-1 text-xs text-gray-600">{{ statsFactures.nombre_clients }} clients différents</div>
                    </div>
                </div>

                <!-- Montants par mode de paiement -->
                <div v-if="statsFactures.montants_par_mode && statsFactures.montants_par_mode.length > 0" class="mt-4">
                    <h4 class="mb-3 font-semibold text-gray-700">💰 Montants par Mode de Paiement</h4>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="mode in statsFactures.montants_par_mode"
                            :key="mode.mode"
                            class="rounded-lg border border-gray-200 bg-gray-50 p-3"
                        >
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <div class="mb-1 text-sm font-medium text-gray-700">{{ mode.mode }}</div>
                                    <div class="text-xs text-gray-500">{{ mode.nombre }} facture(s)</div>
                                </div>
                                <div class="ml-3 text-right">
                                    <div class="mb-1 text-xs text-gray-500">TTC</div>
                                    <div class="text-lg font-bold text-green-600">{{ formatMontant(mode.total_ttc) }}</div>
                                    <div class="mt-1 text-xs text-gray-500">HT: {{ formatMontant(mode.total_ht) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-700">📄 Factures de la journée</h3>

                <!-- Factures Vente Direct -->
                <div class="mb-6">
                    <h4 class="mb-3 font-semibold text-gray-700">💰 Vente Direct</h4>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Client</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">HT</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">TVA</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Précompte</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">TTC</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mode Paiement</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                <tr v-for="facture in factures.vente_direct" :key="facture.id" class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-sm">{{ facture.code_facture }}</td>
                                    <td class="px-4 py-3 text-sm">{{ facture.client }}</td>
                                    <td class="px-4 py-3 text-sm">{{ facture.date_facture }}</td>
                                    <td class="px-4 py-3 text-right text-sm">{{ formatMontant(facture.montant_ht || 0) }}</td>
                                    <td class="px-4 py-3 text-right text-sm">{{ formatMontant(facture.tva || 0) }}</td>
                                    <td class="px-4 py-3 text-right text-sm">{{ formatMontant(facture.precompte || 0) }}</td>
                                    <td class="px-4 py-3 text-right text-sm font-semibold text-green-600">
                                        {{ formatMontant(facture.montant_ttc) }}
                                    </td>
                                    <td class="px-4 py-3 text-sm">{{ facture.mode_paiement }}</td>
                                </tr>
                                <tr v-if="factures.vente_direct.length === 0">
                                    <td colspan="8" class="px-4 py-3 text-center text-gray-500">Aucune facture vente direct</td>
                                </tr>
                                <!-- Totaux Vente Direct -->
                                <tr v-if="factures.vente_direct.length > 0" class="bg-blue-50 font-semibold">
                                    <td colspan="3" class="px-4 py-3 text-right text-sm">Total Vente Direct:</td>
                                    <td class="px-4 py-3 text-right text-sm">{{ formatMontant(statsFactures.total_ht_vente_direct) }}</td>
                                    <td class="px-4 py-3 text-right text-sm">
                                        {{ formatMontant(factures.vente_direct.reduce((sum, f) => sum + (f.tva || 0), 0)) }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm">
                                        {{ formatMontant(factures.vente_direct.reduce((sum, f) => sum + (f.precompte || 0), 0)) }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm text-green-600">
                                        {{ formatMontant(statsFactures.total_ttc_vente_direct) }}
                                    </td>
                                    <td class="px-4 py-3 text-sm"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Factures à Terme -->
                <div class="mb-6">
                    <h4 class="mb-3 font-semibold text-gray-700">📋 Factures à Terme</h4>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Client</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">HT</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">TVA</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Précompte</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">TTC</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mode Paiement</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                <tr v-for="facture in factures.terme" :key="facture.id" class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-sm">{{ facture.code_facture }}</td>
                                    <td class="px-4 py-3 text-sm">{{ facture.client }}</td>
                                    <td class="px-4 py-3 text-sm">{{ facture.date_facture }}</td>
                                    <td class="px-4 py-3 text-right text-sm">{{ formatMontant(facture.montant_ht || 0) }}</td>
                                    <td class="px-4 py-3 text-right text-sm">{{ formatMontant(facture.tva || 0) }}</td>
                                    <td class="px-4 py-3 text-right text-sm">{{ formatMontant(facture.precompte || 0) }}</td>
                                    <td class="px-4 py-3 text-right text-sm font-semibold text-green-600">
                                        {{ formatMontant(facture.montant_ttc) }}
                                    </td>
                                    <td class="px-4 py-3 text-sm">{{ facture.mode_paiement }}</td>
                                </tr>
                                <tr v-if="factures.terme.length === 0">
                                    <td colspan="8" class="px-4 py-3 text-center text-gray-500">Aucune facture à terme</td>
                                </tr>
                                <!-- Totaux Factures à Terme -->
                                <tr v-if="factures.terme.length > 0" class="bg-green-50 font-semibold">
                                    <td colspan="3" class="px-4 py-3 text-right text-sm">Total Factures à Terme:</td>
                                    <td class="px-4 py-3 text-right text-sm">{{ formatMontant(statsFactures.total_ht_terme) }}</td>
                                    <td class="px-4 py-3 text-right text-sm">
                                        {{ formatMontant(factures.terme.reduce((sum, f) => sum + (f.tva || 0), 0)) }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm">
                                        {{ formatMontant(factures.terme.reduce((sum, f) => sum + (f.precompte || 0), 0)) }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm text-green-600">{{ formatMontant(statsFactures.total_ttc_terme) }}</td>
                                    <td class="px-4 py-3 text-sm"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contenu de l'onglet Encaissements -->
        <div v-if="ongletActif === 'encaissements'" class="space-y-6">
            <!-- Filtre par caisse -->
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="flex items-center gap-4">
                    <label for="filtre-caisse-encaissements" class="text-sm font-medium text-gray-700">🏦 Caisse :</label>
                    <select
                        id="filtre-caisse-encaissements"
                        v-model="filtreCaisseEncaissements"
                        @change="chargerEncaissements"
                        class="max-w-md flex-1 rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                    >
                        <option value="">Toutes les caisses</option>
                        <option v-for="caisse in caisses" :key="caisse.id" :value="caisse.id">{{ caisse.nom }} ({{ caisse.agence }})</option>
                    </select>
                </div>
            </div>

            <!-- Statistiques des encaissements -->
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-700">📊 Statistiques des Encaissements</h3>

                <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <!-- Nombre total d'encaissements -->
                    <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                        <div class="text-2xl font-bold text-blue-600">{{ statsEncaissements.nombre_total }}</div>
                        <div class="text-sm text-blue-700">Total Encaissements</div>
                        <div class="mt-1 text-xs text-gray-600">{{ statsEncaissements.nombre_modes_paiement }} mode(s) de paiement</div>
                    </div>

                    <!-- Montant total -->
                    <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                        <div class="text-2xl font-bold text-green-600">{{ formatMontant(statsEncaissements.montant_total) }}</div>
                        <div class="text-sm text-green-700">Montant Total</div>
                        <div class="mt-1 text-xs text-gray-600">Moyenne: {{ formatMontant(statsEncaissements.montant_moyen) }}</div>
                    </div>

                    <!-- Nombre de caissiers -->
                    <div class="rounded-lg border border-purple-200 bg-purple-50 p-4">
                        <div class="text-2xl font-bold text-purple-600">{{ statsEncaissements.nombre_caissiers }}</div>
                        <div class="text-sm text-purple-700">Caissiers</div>
                        <div class="mt-1 text-xs text-gray-600">{{ statsEncaissements.nombre_caisses }} caisse(s)</div>
                    </div>

                    <!-- Plus grand encaissement -->
                    <div class="rounded-lg border border-indigo-200 bg-indigo-50 p-4">
                        <div class="text-2xl font-bold text-indigo-600">{{ formatMontant(statsEncaissements.montant_max) }}</div>
                        <div class="text-sm text-indigo-700">Plus Grand</div>
                        <div class="mt-1 text-xs text-gray-600">Plus petit: {{ formatMontant(statsEncaissements.montant_min) }}</div>
                    </div>
                </div>

                <!-- Répartition par mode de paiement -->
                <div v-if="statsEncaissements.repartition_mode && statsEncaissements.repartition_mode.length > 0" class="mt-4">
                    <h4 class="mb-3 font-semibold text-gray-700">💰 Répartition par Mode de Paiement</h4>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="mode in statsEncaissements.repartition_mode"
                            :key="mode.mode"
                            class="rounded-lg border border-gray-200 bg-gray-50 p-3"
                        >
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <div class="mb-1 text-sm font-medium text-gray-700">{{ mode.mode }}</div>
                                    <div class="text-xs text-gray-500">{{ mode.nombre }} encaissement(s)</div>
                                    <div class="mt-1 text-xs text-gray-500">{{ mode.pourcentage }}% du total</div>
                                </div>
                                <div class="ml-3 text-right">
                                    <div class="text-lg font-bold text-green-600">{{ formatMontant(mode.montant) }}</div>
                                    <div class="mt-1 text-xs text-gray-500">Moyenne: {{ formatMontant(mode.moyenne) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-700">💰 Encaissements par Mode de Paiement</h3>

                <div v-for="groupe in encaissementsParMode" :key="groupe.mode_paiement" class="mb-6 border-b pb-4">
                    <div class="mb-3 flex items-center justify-between">
                        <h4 class="font-semibold text-gray-700">{{ groupe.mode_paiement }}</h4>
                        <div class="text-lg font-bold text-green-600">{{ formatMontant(groupe.montant_total) }}</div>
                    </div>
                    <div class="mb-2 text-sm text-gray-600">{{ groupe.nombre }} encaissement(s)</div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Heure</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Référence</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Document</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Caissier</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Montant</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                <tr v-for="mvt in groupe.mouvements" :key="mvt.id" class="hover:bg-gray-50">
                                    <td class="px-3 py-2">{{ mvt.heure }}</td>
                                    <td class="px-3 py-2">{{ mvt.reference }}</td>
                                    <td class="px-3 py-2">{{ mvt.document || '-' }}</td>
                                    <td class="px-3 py-2">{{ mvt.description }}</td>
                                    <td class="px-3 py-2">{{ mvt.caissier }}</td>
                                    <td class="px-3 py-2 font-semibold text-green-600">{{ formatMontant(mvt.montant) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div v-if="encaissementsParMode.length === 0" class="py-8 text-center text-gray-500">Aucun encaissement trouvé</div>

                <!-- Total des encaissements -->
                <div
                    v-if="encaissementsParMode.length > 0"
                    class="mt-6 rounded-lg border-2 border-green-300 bg-gradient-to-r from-green-100 to-emerald-100 p-6 shadow-lg"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-xl font-bold text-gray-900">💰 Total des Encaissements (Tous Modes)</h4>
                            <div class="mt-1 text-sm text-gray-600">{{ statsEncaissements.nombre_total }} encaissement(s) au total</div>
                        </div>
                        <div class="text-right">
                            <div class="text-3xl font-bold text-green-700">
                                {{
                                    formatMontant(
                                        statsEncaissements.montant_total || encaissementsParMode.reduce((sum, g) => sum + (g.montant_total || 0), 0),
                                    )
                                }}
                            </div>
                            <div class="mt-1 text-xs text-gray-500">{{ encaissementsParMode.length }} mode(s) de paiement</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contenu de l'onglet Décaissements -->
        <div v-if="ongletActif === 'decaissements'" class="space-y-6">
            <!-- Filtre par caisse -->
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="flex items-center gap-4">
                    <label for="filtre-caisse-decaissements" class="text-sm font-medium text-gray-700">🏦 Caisse :</label>
                    <select
                        id="filtre-caisse-decaissements"
                        v-model="filtreCaisseDecaissements"
                        @change="chargerDecaissements"
                        class="max-w-md flex-1 rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                    >
                        <option value="">Toutes les caisses</option>
                        <option v-for="caisse in caisses" :key="caisse.id" :value="caisse.id">{{ caisse.nom }} ({{ caisse.agence }})</option>
                    </select>
                </div>
            </div>

            <!-- Statistiques des décaissements -->
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-700">📊 Statistiques des Décaissements</h3>

                <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <!-- Nombre total de décaissements -->
                    <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                        <div class="text-2xl font-bold text-red-600">{{ statsDecaissements.nombre_total }}</div>
                        <div class="text-sm text-red-700">Total Décaissements</div>
                        <div class="mt-1 text-xs text-gray-600">{{ statsDecaissements.nombre_natures }} nature(s) différente(s)</div>
                    </div>

                    <!-- Montant total -->
                    <div class="rounded-lg border border-orange-200 bg-orange-50 p-4">
                        <div class="text-2xl font-bold text-orange-600">{{ formatMontant(statsDecaissements.montant_total) }}</div>
                        <div class="text-sm text-orange-700">Montant Total</div>
                        <div class="mt-1 text-xs text-gray-600">Moyenne: {{ formatMontant(statsDecaissements.montant_moyen) }}</div>
                    </div>

                    <!-- Nombre de caissiers -->
                    <div class="rounded-lg border border-purple-200 bg-purple-50 p-4">
                        <div class="text-2xl font-bold text-purple-600">{{ statsDecaissements.nombre_caissiers }}</div>
                        <div class="text-sm text-purple-700">Caissiers</div>
                        <div class="mt-1 text-xs text-gray-600">{{ statsDecaissements.nombre_caisses }} caisse(s)</div>
                    </div>

                    <!-- Plus grand décaissement -->
                    <div class="rounded-lg border border-pink-200 bg-pink-50 p-4">
                        <div class="text-2xl font-bold text-pink-600">{{ formatMontant(statsDecaissements.montant_max) }}</div>
                        <div class="text-sm text-pink-700">Plus Grand</div>
                        <div class="mt-1 text-xs text-gray-600">Plus petit: {{ formatMontant(statsDecaissements.montant_min) }}</div>
                    </div>
                </div>

                <!-- Répartition par nature -->
                <div v-if="statsDecaissements.repartition_nature && statsDecaissements.repartition_nature.length > 0" class="mt-4">
                    <h4 class="mb-3 font-semibold text-gray-700">💸 Répartition par Nature</h4>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="nature in statsDecaissements.repartition_nature"
                            :key="nature.nature"
                            class="rounded-lg border border-gray-200 bg-gray-50 p-3"
                        >
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <div class="mb-1 text-sm font-medium text-gray-700">{{ nature.nature }}</div>
                                    <div class="text-xs text-gray-500">{{ nature.nombre }} décaissement(s)</div>
                                    <div class="mt-1 text-xs text-gray-500">{{ nature.pourcentage }}% du total</div>
                                </div>
                                <div class="ml-3 text-right">
                                    <div class="text-lg font-bold text-red-600">{{ formatMontant(nature.montant) }}</div>
                                    <div class="mt-1 text-xs text-gray-500">Moyenne: {{ formatMontant(nature.moyenne) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-700">💸 Décaissements par Nature</h3>

                <div v-for="groupe in decaissementsParNature" :key="groupe.nature" class="mb-6 border-b pb-4">
                    <div class="mb-3 flex items-center justify-between">
                        <h4 class="font-semibold text-gray-700">{{ groupe.nature }}</h4>
                        <div class="text-lg font-bold text-red-600">{{ formatMontant(groupe.montant_total) }}</div>
                    </div>
                    <div class="mb-2 text-sm text-gray-600">{{ groupe.nombre }} décaissement(s)</div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Heure</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Référence</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Caissier</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Montant</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                <tr v-for="mvt in groupe.mouvements" :key="mvt.id" class="hover:bg-gray-50">
                                    <td class="px-3 py-2">{{ mvt.heure }}</td>
                                    <td class="px-3 py-2">{{ mvt.reference }}</td>
                                    <td class="px-3 py-2">{{ mvt.description }}</td>
                                    <td class="px-3 py-2">{{ mvt.caissier }}</td>
                                    <td class="px-3 py-2 font-semibold text-red-600">{{ formatMontant(mvt.montant) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div v-if="decaissementsParNature.length === 0" class="py-8 text-center text-gray-500">Aucun décaissement trouvé</div>
            </div>
        </div>

        <!-- Contenu de l'onglet Synthèse -->
        <div v-if="ongletActif === 'synthese'" class="space-y-6">
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-700">📊 État de Synthèse Récapitulatif</h3>

                <!-- Résumé Factures -->
                <div class="mb-6 rounded-lg bg-gray-50 p-4">
                    <h4 class="mb-3 font-semibold text-gray-700">📄 Factures</h4>
                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <div class="text-sm text-gray-600">Vente Direct</div>
                            <div class="text-lg font-bold text-green-600">{{ synthese.factures?.vente_direct?.total_formatted || '0 FCFA' }}</div>
                            <div class="text-xs text-gray-500">{{ synthese.factures?.vente_direct?.nombre || 0 }} facture(s)</div>
                        </div>
                        <div>
                            <div class="text-sm text-gray-600">À Terme</div>
                            <div class="text-lg font-bold text-green-600">{{ synthese.factures?.terme?.total_formatted || '0 FCFA' }}</div>
                            <div class="text-xs text-gray-500">{{ synthese.factures?.terme?.nombre || 0 }} facture(s)</div>
                        </div>
                        <div>
                            <div class="text-sm text-gray-600">Total</div>
                            <div class="text-lg font-bold text-blue-600">{{ synthese.factures?.total_formatted || '0 FCFA' }}</div>
                        </div>
                    </div>
                </div>

                <!-- Résumé Encaissements -->
                <div class="mb-6 rounded-lg bg-green-50 p-4">
                    <h4 class="mb-3 font-semibold text-gray-700">💰 Encaissements</h4>
                    <div class="mb-3">
                        <div class="text-sm text-gray-600">Total Encaissements</div>
                        <div class="text-2xl font-bold text-green-600">{{ synthese.encaissements?.total_formatted || '0 FCFA' }}</div>
                    </div>
                    <div class="space-y-2">
                        <div
                            v-for="mode in synthese.encaissements?.par_mode || []"
                            :key="mode.mode_paiement"
                            class="flex items-center justify-between text-sm"
                        >
                            <span>{{ mode.mode_paiement }}</span>
                            <span class="font-semibold">{{ formatMontant(mode.montant_total) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Résumé Décaissements -->
                <div class="mb-6 rounded-lg bg-red-50 p-4">
                    <h4 class="mb-3 font-semibold text-gray-700">💸 Décaissements</h4>
                    <div class="mb-3">
                        <div class="text-sm text-gray-600">Total Décaissements</div>
                        <div class="text-2xl font-bold text-red-600">{{ synthese.decaissements?.total_formatted || '0 FCFA' }}</div>
                    </div>
                    <div class="space-y-2">
                        <div
                            v-for="nature in synthese.decaissements?.par_nature || []"
                            :key="nature.nature"
                            class="flex items-center justify-between text-sm"
                        >
                            <span>{{ nature.nature }}</span>
                            <span class="font-semibold">{{ formatMontant(nature.montant_total) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Solde Net -->
                <div class="rounded-lg bg-blue-50 p-4">
                    <h4 class="mb-3 font-semibold text-gray-700">💵 Solde Net</h4>
                    <div class="text-3xl font-bold" :class="synthese.solde_net?.total >= 0 ? 'text-green-600' : 'text-red-600'">
                        {{ synthese.solde_net?.total_formatted || '0 FCFA' }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Contenu de l'onglet Arrêté -->
        <div v-if="ongletActif === 'arrete'" class="space-y-6">
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-700">🏦 Arrêté des Caisses</h3>

                <div v-for="caisse in arreteCaisses" :key="caisse.caisse_id" class="mb-6 border-b pb-6">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h4 class="text-lg font-semibold text-gray-700">{{ caisse.caisse_nom }}</h4>
                            <div class="text-sm text-gray-600">{{ caisse.agence }}</div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm text-gray-600">Variation</div>
                            <div class="text-lg font-bold" :class="caisse.variation >= 0 ? 'text-green-600' : 'text-red-600'">
                                {{ caisse.variation_formatted }}
                            </div>
                        </div>
                    </div>

                    <div class="mb-4 grid grid-cols-3 gap-4">
                        <div class="rounded bg-blue-50 p-3">
                            <div class="text-sm text-gray-600">Solde Initial</div>
                            <div class="text-lg font-bold text-blue-600">{{ caisse.solde_initial_formatted }}</div>
                        </div>
                        <div class="rounded bg-green-50 p-3">
                            <div class="text-sm text-gray-600">Solde Final</div>
                            <div class="text-lg font-bold text-green-600">{{ caisse.solde_final_formatted }}</div>
                        </div>
                        <div class="rounded bg-purple-50 p-3">
                            <div class="text-sm text-gray-600">Mouvements</div>
                            <div class="text-lg font-bold text-purple-600">{{ caisse.nombre_mouvements }}</div>
                        </div>
                    </div>

                    <div v-if="caisse.mouvements.length > 0" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Heure</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Caissier</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Montant</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Statut</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                <tr v-for="mvt in caisse.mouvements" :key="mvt.id" class="hover:bg-gray-50">
                                    <td class="px-3 py-2">{{ mvt.heure }}</td>
                                    <td class="px-3 py-2">{{ mvt.type }}</td>
                                    <td class="px-3 py-2">{{ mvt.description }}</td>
                                    <td class="px-3 py-2">{{ mvt.caissier }}</td>
                                    <td
                                        class="px-3 py-2 font-semibold"
                                        :class="['encaissement', 'entree'].includes(mvt.type) ? 'text-green-600' : 'text-red-600'"
                                    >
                                        {{ formatMontant(mvt.montant) }}
                                    </td>
                                    <td class="px-3 py-2">
                                        <span :class="mvt.statut === 'valide' ? 'text-green-600' : 'text-yellow-600'">
                                            {{ mvt.statut }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div v-if="arreteCaisses.length === 0" class="py-8 text-center text-gray-500">Aucune caisse trouvée</div>
            </div>
        </div>

        <!-- Contenu de l'onglet Mouvements -->
        <div v-if="ongletActif === 'mouvements'" class="space-y-6">
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-700">📋 Mouvements de la journée</h3>

                <!-- Filtres -->
                <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                    <!-- Recherche dynamique de caissier -->
                    <div class="relative">
                        <label class="mb-1 block text-sm font-medium text-gray-700">👨‍💼 Caissier</label>
                        <input
                            v-model="rechercheCaissier"
                            @input="rechercherCaissiers"
                            @focus="showCaissierSuggestions = true"
                            @blur="setTimeout(() => (showCaissierSuggestions = false), 200)"
                            type="text"
                            placeholder="Rechercher un caissier..."
                            class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                        />
                        <!-- Suggestions de caissiers -->
                        <div
                            v-if="showCaissierSuggestions && caissierSuggestions.length > 0"
                            class="absolute z-50 mt-1 max-h-64 w-full overflow-y-auto rounded-lg border border-gray-300 bg-white shadow-lg"
                        >
                            <button @click="selectionnerCaissier(null)" class="w-full px-4 py-2 text-left text-sm hover:bg-gray-100">
                                Tous les caissiers
                            </button>
                            <button
                                v-for="caissier in caissierSuggestions"
                                :key="caissier.id"
                                @click="selectionnerCaissier(caissier)"
                                class="w-full px-4 py-2 text-left text-sm hover:bg-gray-100"
                            >
                                {{ caissier.nom_complet || caissier.nom }}
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">💳 Type de mouvement</label>
                        <select v-model="filtres.type_mouvement" class="input">
                            <option value="">Tous les types</option>
                            <option value="encaissement">💰 Encaissement</option>
                            <option value="decaissement">💸 Décaissement</option>
                            <option value="avance">🛒 Avance</option>
                            <option value="transfert">🔄 Transfert</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">📊 Statut</label>
                        <select v-model="filtres.statut" class="input">
                            <option value="">Tous les statuts</option>
                            <option value="valide">✅ Validé</option>
                            <option value="en_attente">⏳ En attente</option>
                            <option value="rejete">❌ Rejeté</option>
                            <option value="annule">🚫 Annulé</option>
                        </select>
                    </div>
                </div>

                <!-- Tableau des mouvements -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Heure</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Caissier</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Libellé</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Montant</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Solde Initial</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Solde Final</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <tr
                                v-for="mouvement in mouvements"
                                :key="mouvement.id"
                                :class="getRowClass(mouvement.type, mouvement.statut)"
                                class="transition-all duration-200 hover:opacity-90"
                            >
                                <td class="px-6 py-4 text-sm font-medium whitespace-nowrap text-gray-700">
                                    <div class="flex items-center">
                                        <span class="mr-2 text-gray-400">🕐</span>
                                        {{ mouvement.heure }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-700">
                                    <div class="flex items-center">
                                        <span class="mr-2 text-blue-500">👤</span>
                                        {{ mouvement.caissier }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        :class="getTypeClass(mouvement.type)"
                                        class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-bold shadow-sm"
                                    >
                                        <span>{{ getTypeIcon(mouvement.type) }}</span>
                                        {{ getTypeLabel(mouvement.type) }}
                                    </span>
                                </td>
                                <td class="max-w-xs truncate px-6 py-4 text-sm text-gray-700" :title="mouvement.libelle">
                                    {{ mouvement.libelle }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getMontantClass(mouvement.type)" class="text-sm font-bold">
                                        {{ mouvement.montant }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="rounded bg-blue-50 px-2 py-1 text-sm font-semibold text-blue-600">
                                        {{ mouvement.solde_initial || mouvement.solde }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="rounded bg-green-50 px-2 py-1 text-sm font-semibold text-green-600">
                                        {{ mouvement.solde_final || mouvement.solde }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        :class="getStatutClass(mouvement.statut)"
                                        class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-bold shadow-sm"
                                    >
                                        <span>{{ getStatutIcon(mouvement.statut) }}</span>
                                        {{ mouvement.statut }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Contenu de l'onglet Rapprochement -->
        <div v-if="ongletActif === 'rapprochement'" class="space-y-6">
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-700">🔍 Rapprochement bancaire</h3>

                <!-- Rapprochement par caissier -->
                <div class="space-y-4">
                    <div v-for="rapprochement in rapprochements" :key="rapprochement.caissier_id" class="rounded-lg border border-gray-200 p-4">
                        <div class="mb-4 flex items-center justify-between">
                            <h4 class="font-semibold text-gray-800">{{ rapprochement.caissier }}</h4>
                            <span :class="getRapprochementClass(rapprochement.statut)" class="rounded-full px-2 py-1 text-xs font-medium">
                                {{ rapprochement.statut }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">💰 Solde théorique</label>
                                <input type="number" v-model="rapprochement.solde_theorique" class="input" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">💰 Solde réel</label>
                                <input type="number" v-model="rapprochement.solde_reel" class="input" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">💰 Écart</label>
                                <div class="text-lg font-semibold" :class="rapprochement.ecart >= 0 ? 'text-green-600' : 'text-red-600'">
                                    {{ rapprochement.ecart }} FCFA
                                </div>
                            </div>
                        </div>

                        <div class="mt-4">
                            <label class="mb-1 block text-sm font-medium text-gray-700">📝 Observations</label>
                            <textarea v-model="rapprochement.observations" class="input" rows="2" placeholder="Observations..."></textarea>
                        </div>
                    </div>
                </div>

                <!-- Boutons d'action -->
                <div class="mt-6 flex justify-end space-x-3">
                    <button @click="validerRapprochement" class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700">
                        ✅ Valider rapprochement
                    </button>
                    <button @click="exporterRapprochement" class="rounded bg-green-600 px-4 py-2 text-white transition hover:bg-green-700">
                        📄 Exporter
                    </button>
                </div>
            </div>
        </div>

        <!-- Contenu de l'onglet Historique -->
        <div v-if="ongletActif === 'historique'" class="space-y-6">
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-700">📜 Historique des clôtures validées</h3>

                <div v-if="historiqueClotures.length === 0" class="py-8 text-center text-gray-500">Aucune clôture validée trouvée</div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-gray-700 uppercase">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-gray-700 uppercase">Agence</th>
                                <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-gray-700 uppercase">Caisse</th>
                                <th class="px-4 py-3 text-right text-xs font-medium tracking-wider text-gray-700 uppercase">Encaissements</th>
                                <th class="px-4 py-3 text-right text-xs font-medium tracking-wider text-gray-700 uppercase">Décaissements</th>
                                <th class="px-4 py-3 text-right text-xs font-medium tracking-wider text-gray-700 uppercase">Solde Initial</th>
                                <th class="px-4 py-3 text-right text-xs font-medium tracking-wider text-gray-700 uppercase">Solde Final</th>
                                <th class="px-4 py-3 text-center text-xs font-medium tracking-wider text-gray-700 uppercase">Mouvements</th>
                                <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-gray-700 uppercase">Validé par</th>
                                <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-gray-700 uppercase">Date validation</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <tr v-for="cloture in historiqueClotures" :key="cloture.id" class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm font-medium whitespace-nowrap text-gray-900">
                                    {{ cloture.date_cloture_formatee }}
                                </td>
                                <td class="px-4 py-3 text-sm whitespace-nowrap text-gray-700">{{ cloture.agence }}</td>
                                <td class="px-4 py-3 text-sm whitespace-nowrap text-gray-700">{{ cloture.caisse }}</td>
                                <td class="px-4 py-3 text-right text-sm font-semibold whitespace-nowrap text-green-600">
                                    {{ formatMontant(cloture.encaissements) }}
                                </td>
                                <td class="px-4 py-3 text-right text-sm font-semibold whitespace-nowrap text-red-600">
                                    {{ formatMontant(cloture.decaissements) }}
                                </td>
                                <td class="px-4 py-3 text-right text-sm whitespace-nowrap text-gray-700">
                                    {{ formatMontant(cloture.solde_initial) }}
                                </td>
                                <td class="px-4 py-3 text-right text-sm font-semibold whitespace-nowrap text-blue-600">
                                    {{ formatMontant(cloture.solde_final) }}
                                </td>
                                <td class="px-4 py-3 text-center text-sm whitespace-nowrap text-gray-700">
                                    {{ cloture.nombre_mouvements }}
                                </td>
                                <td class="px-4 py-3 text-sm whitespace-nowrap text-gray-700">{{ cloture.valide_par }}</td>
                                <td class="px-4 py-3 text-sm whitespace-nowrap text-gray-500">{{ cloture.date_validation || '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Contenu de l'onglet Validation -->
        <div v-if="ongletActif === 'validation'" class="space-y-6">
            <div class="rounded-lg bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold text-blue-700">✅ Validation de la clôture</h3>

                <!-- Checklist de validation -->
                <div class="space-y-4">
                    <div
                        v-for="check in checklist"
                        :key="check.id"
                        class="flex items-center justify-between rounded-lg border border-gray-200 p-4"
                        :class="check.id === 3 && !check.valide ? 'cursor-pointer transition-colors hover:bg-gray-50' : ''"
                        @click="check.id === 3 && !check.valide ? ouvrirModalEcarts() : null"
                    >
                        <div class="flex items-center space-x-3">
                            <input type="checkbox" v-model="check.valide" class="h-4 w-4 rounded text-blue-600" @click.stop />
                            <div>
                                <div class="font-medium">{{ check.libelle }}</div>
                                <div class="text-sm text-gray-600">{{ check.description }}</div>
                                <div v-if="check.id === 3 && !check.valide" class="mt-1 text-xs font-medium text-blue-600">
                                    👆 Si vous avez un écart cliquez ici pour le constater
                                </div>
                                <div v-if="check.id === 3 && ecartsSignificatifs.length > 0" class="mt-2 space-y-1">
                                    <div class="text-xs font-semibold text-orange-700">
                                        Écarts constatés : {{ formatMontant(totalEcartAbsolu) }} (valeur absolue cumulée)
                                    </div>
                                    <div
                                        v-for="ecart in ecartsSignificatifs"
                                        :key="`check-ecart-${ecart.caisse_id}`"
                                        class="text-xs text-gray-700"
                                    >
                                        • {{ ecart.caisse_nom }} : {{ formatMontant(ecart.ecart) }}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <span :class="check.valide ? 'text-green-600' : 'text-red-600'" class="text-sm font-medium">
                            {{ check.valide ? '✅ Validé' : '❌ En attente' }}
                        </span>
                    </div>
                </div>

                <!-- Sélection du type de clôture -->
                <div class="mt-6 rounded-lg border border-gray-200 bg-white p-4">
                    <label class="mb-2 block text-sm font-semibold text-gray-700"> 🏦 Type de clôture </label>
                    <div class="space-y-3">
                        <!-- Clôture globale : uniquement pour superviseurs caissiers et super admins -->
                        <label
                            v-if="canViewClotureGlobale"
                            class="flex cursor-pointer items-center space-x-3 rounded-lg border-2 p-3 transition-colors"
                            :class="caisseClotureSelectionnee === null ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:border-gray-300'"
                        >
                            <input type="radio" v-model="caisseClotureSelectionnee" :value="null" class="h-4 w-4 text-blue-600" />
                            <div class="flex-1">
                                <div class="font-medium text-gray-900">🌐 Clôture globale</div>
                                <div class="text-xs text-gray-600">Clôture de toutes les caisses de l'agence</div>
                            </div>
                        </label>
                        <label
                            v-for="caisse in caisses"
                            :key="caisse.id"
                            class="flex cursor-pointer items-center space-x-3 rounded-lg border-2 p-3 transition-colors"
                            :class="caisseClotureSelectionnee === caisse.id ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:border-gray-300'"
                        >
                            <input type="radio" v-model="caisseClotureSelectionnee" :value="caisse.id" class="h-4 w-4 text-blue-600" />
                            <div class="flex-1">
                                <div class="font-medium text-gray-900">{{ caisse.nom }}</div>
                                <div class="text-xs text-gray-600">{{ caisse.agence || 'N/A' }}</div>
                                <div class="text-xs font-semibold text-green-600 mt-1">💰 Solde final : {{ caisse.solde_final_formatted || '0 FCFA' }}</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Résumé de validation -->
                <div class="mt-6 rounded-lg bg-gray-50 p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="font-semibold">Résumé de validation</div>
                            <div class="text-sm text-gray-600">{{ checklistValides }}/{{ checklist.length }} éléments validés</div>
                        </div>
                        <div class="text-right">
                            <div class="text-lg font-bold" :class="checklistValides === checklist.length ? 'text-green-600' : 'text-red-600'">
                                {{ checklistValides === checklist.length ? '✅ Clôture prête' : '❌ Clôture incomplète' }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Boutons d'action -->
                <div class="mt-6 flex justify-end space-x-3">
                    <button
                        @click="validerCloture"
                        :disabled="checklistValides !== checklist.length"
                        class="rounded bg-green-600 px-4 py-2 text-white transition hover:bg-green-700 disabled:cursor-not-allowed disabled:bg-gray-400"
                    >
                        🔒 Valider clôture
                    </button>
                    <button @click="genererRapport" class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700">
                        📊 Générer rapport
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de questions sur les écarts -->
    <Transition name="modal-fade">
        <div
            v-if="showModalEcartQuestion"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm"
            @click.self="fermerModalEcartQuestion"
        >
            <div class="mx-4 w-full max-w-md overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-2xl">
                <!-- Header du modal -->
                <div class="sticky top-0 z-10 rounded-t-xl bg-gradient-to-r from-blue-600 to-blue-700 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="flex items-center gap-2 text-2xl font-bold">❓ Vérification des écarts</h3>
                            <p class="mt-1 text-white/90">Répondez aux questions pour constater les écarts</p>
                        </div>
                        <button @click="fermerModalEcartQuestion" class="rounded-full p-2 text-white transition-all duration-200 hover:bg-white/20">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Contenu du modal -->
                <div class="p-6">
                    <!-- Première question : Y a-t-il un écart ? -->
                    <div v-if="ecartDetecte === null" class="space-y-4">
                        <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                            <p class="text-sm text-blue-800">
                                <strong>ℹ️ Note d'information :</strong> Un écart est une différence entre le solde théorique (calculé) et le solde
                                réel (compté manuellement) d'une caisse.
                            </p>
                        </div>

                        <div>
                            <h4 class="mb-4 text-lg font-semibold text-gray-800">Question 1/2 : Y a-t-il un écart de caisse ?</h4>
                            <div class="flex gap-4">
                                <button
                                    @click="repondreEcartDetecte(true)"
                                    class="flex-1 rounded-lg bg-red-600 px-6 py-3 font-semibold text-white transition-colors hover:bg-red-700"
                                >
                                    ❌ Oui, il y a un écart
                                </button>
                                <button
                                    @click="repondreEcartDetecte(false)"
                                    class="flex-1 rounded-lg bg-green-600 px-6 py-3 font-semibold text-white transition-colors hover:bg-green-700"
                                >
                                    ✅ Non, aucun écart
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Deuxième question : L'écart est-il justifié ? -->
                    <div v-else-if="ecartDetecte === true && ecartJustifie === null" class="space-y-4">
                        <div class="rounded-lg border border-orange-200 bg-orange-50 p-4">
                            <p class="text-sm text-orange-800">
                                <strong>ℹ️ Note d'information :</strong> Un écart est justifié lorsqu'il a une explication valable et documentée
                                (erreur de saisie corrigée, fonds de caisse ajusté, etc.). Un écart non justifié nécessite une investigation.
                            </p>
                        </div>

                        <div>
                            <h4 class="mb-4 text-lg font-semibold text-gray-800">Question 2/2 : L'écart est-il justifié ?</h4>
                            <div class="flex gap-4">
                                <button
                                    @click="repondreEcartJustifie(true)"
                                    class="flex-1 rounded-lg bg-green-600 px-6 py-3 font-semibold text-white transition-colors hover:bg-green-700"
                                >
                                    ✅ Oui, justifié
                                </button>
                                <button
                                    @click="repondreEcartJustifie(false)"
                                    class="flex-1 rounded-lg bg-red-600 px-6 py-3 font-semibold text-white transition-colors hover:bg-red-700"
                                >
                                    ❌ Non, non justifié
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer du modal -->
                <div class="sticky bottom-0 flex justify-end gap-3 rounded-b-xl border-t border-gray-200 bg-gray-50 px-6 py-4">
                    <button
                        @click="fermerModalEcartQuestion"
                        class="rounded-lg border border-gray-300 bg-white px-4 py-2 font-medium text-gray-700 transition-colors hover:bg-gray-50"
                    >
                        Annuler
                    </button>
                </div>
            </div>
        </div>
    </Transition>

    <!-- Modal de gestion des écarts -->
    <Transition name="modal-fade">
        <div
            v-if="showModalEcarts"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm"
            @click.self="fermerModalEcarts"
        >
            <div class="mx-4 max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-2xl">
                <!-- Header du modal -->
                <div class="sticky top-0 z-10 rounded-t-xl bg-gradient-to-r from-orange-600 to-red-600 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="flex items-center gap-2 text-2xl font-bold">⚠️ Vérification des écarts</h3>
                            <p class="mt-1 text-white/90">Veuillez vérifier et justifier les écarts éventuels avant la validation finale de la clôture</p>
                        </div>
                        <button @click="fermerModalEcarts" class="rounded-full p-2 text-white transition-all duration-200 hover:bg-white/20">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Contenu du modal -->
                <div class="p-6">
                    <div v-if="ecarts.length === 0" class="mb-6 rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                        <p class="text-sm text-yellow-800">
                            <strong>⚠️ Aucune caisse trouvée.</strong> Vous pouvez valider la clôture directement ou vérifier votre configuration.
                        </p>
                    </div>
                    <div v-else class="space-y-6">
                        <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-4">
                            <p class="text-sm text-blue-800">
                                <strong>📋 Vérification des écarts :</strong> Veuillez saisir le solde réel pour chaque caisse. Si un écart est
                                détecté, vous devrez le justifier avant de valider.
                            </p>
                        </div>
                        <div v-for="(ecart, index) in ecarts" :key="ecart.caisse_id" class="rounded-lg border border-gray-200 p-4">
                            <div class="mb-4">
                                <h4 class="text-lg font-semibold text-gray-800">{{ ecart.caisse_nom }}</h4>
                                <p class="text-sm text-gray-500">{{ ecart.agence }}</p>
                            </div>

                            <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">💰 Solde théorique</label>
                                    <div class="rounded border border-gray-300 bg-gray-50 px-3 py-2 text-gray-700">
                                        {{ formatMontant(ecart.solde_theorique) }}
                                    </div>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">💰 Solde réel</label>
                                    <input
                                        type="number"
                                        v-model.number="ecart.solde_reel"
                                        @input="calculerEcart(index)"
                                        class="w-full rounded border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 focus:outline-none"
                                        placeholder="Saisir le solde réel compté..."
                                        step="0.01"
                                    />
                                    <p class="mt-1 text-xs text-gray-500">Laissez vide si pas de comptage manuel effectué</p>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">💰 Écart</label>
                                    <div
                                        class="rounded border border-gray-300 bg-gray-50 px-3 py-2 text-lg font-semibold"
                                        :class="ecart.ecart >= 0 ? 'text-green-600' : 'text-red-600'"
                                    >
                                        {{ formatMontant(ecart.ecart || 0) }}
                                    </div>
                                </div>
                            </div>

                            <!-- Note d'information sur les écarts justifiés -->
                            <div class="mt-4 rounded-lg border border-blue-200 bg-blue-50 p-3">
                                <p class="text-xs text-blue-800">
                                    <strong>ℹ️ Note d'information sur les écarts justifiés :</strong> Un écart est considéré comme
                                    <strong>justifié</strong> lorsqu'il a une explication valable et documentée, par exemple :
                                </p>
                                <ul class="mt-2 ml-4 list-disc space-y-1 text-xs text-blue-800">
                                    <li>Erreur de saisie corrigée et documentée</li>
                                    <li>Fonds de caisse ajusté avec autorisation</li>
                                    <li>Frais de service ou commission prélevés</li>
                                    <li>Différence de change documentée</li>
                                    <li>Autre raison valable et approuvée par la hiérarchie</li>
                                </ul>
                                <p class="mt-2 text-xs text-blue-800">
                                    Un écart <strong>non justifié</strong> nécessite une investigation approfondie et doit être documenté avec des
                                    détails complets.
                                </p>
                            </div>

                            <!-- Champ de saisie pour la note d'information sur l'écart -->
                            <div class="mt-4">
                                <label class="mb-1 block text-sm font-medium text-gray-700">
                                    📝 Note d'information sur l'écart <span class="text-red-600">*</span>
                                </label>
                                <textarea
                                    v-model="ecart.note"
                                    rows="3"
                                    required
                                    class="w-full rounded border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 focus:outline-none"
                                    placeholder="Saisissez vos observations ou commentaires sur cette caisse (obligatoire)..."
                                ></textarea>
                                <p class="mt-1 text-xs text-gray-500">
                                    <strong>Obligatoire :</strong> Vous devez saisir des observations sur cette caisse avant de valider.
                                </p>
                            </div>

                            <div
                                v-if="ecart.ecart !== null && ecart.ecart !== 0"
                                class="mt-4 space-y-4 rounded-lg border border-orange-200 bg-orange-50 p-4"
                            >
                                <div class="flex items-center gap-2">
                                    <span class="text-lg">⚠️</span>
                                    <p class="text-sm font-semibold text-orange-800">
                                        Un écart de {{ formatMontant(Math.abs(ecart.ecart)) }} a été détecté
                                    </p>
                                </div>
                                <div>
                                    <label class="mb-1 flex items-center gap-2 text-sm font-medium text-gray-700">
                                        <input
                                            type="checkbox"
                                            v-model="ecart.justifie"
                                            class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                        />
                                        <span>✅ Écart justifié</span>
                                    </label>
                                    <p class="mt-1 ml-6 text-xs text-gray-500">Cochez cette case si l'écart est justifié et documenté</p>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">
                                        Détails / Justification <span class="text-red-600">*</span>
                                    </label>
                                    <textarea
                                        v-model="ecart.details"
                                        rows="4"
                                        class="w-full rounded border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 focus:outline-none"
                                        placeholder="Précisez les détails de l'écart (obligatoire même si non justifié)..."
                                        required
                                    ></textarea>
                                    <p class="mt-1 text-xs text-gray-500">
                                        <strong>Important :</strong> Les détails sont obligatoires pour tous les écarts, même s'ils ne sont pas
                                        justifiés.
                                    </p>
                                </div>
                            </div>
                            <div v-else-if="ecart.ecart === 0" class="mt-4 rounded-lg border border-green-200 bg-green-50 p-4">
                                <p class="text-sm font-semibold text-green-800">✅ Aucun écart : le solde réel correspond au solde théorique</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer du modal -->
                <div class="sticky bottom-0 flex justify-end gap-3 rounded-b-xl border-t border-gray-200 bg-gray-50 px-6 py-4">
                    <button
                        @click="fermerModalEcarts"
                        class="rounded-lg border border-gray-300 bg-white px-4 py-2 font-medium text-gray-700 transition-colors hover:bg-gray-50"
                    >
                        Annuler
                    </button>
                    <button
                        @click="finaliserValidation"
                        :disabled="!peutValider"
                        class="rounded-lg bg-green-600 px-4 py-2 font-medium text-white transition-colors hover:bg-green-700 disabled:cursor-not-allowed disabled:bg-gray-400"
                    >
                        ✅ Enregistrer le constat d'écarts
                    </button>
                </div>
            </div>
        </div>
    </Transition>

    <!-- Modal de récapitulatif avant validation finale -->
    <Transition name="modal-fade">
        <div
            v-if="showModalRecapValidation"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm"
            @click.self="showModalRecapValidation = false"
        >
            <div class="mx-4 w-full max-w-2xl rounded-xl border border-gray-200 bg-white shadow-2xl">
                <div class="rounded-t-xl bg-gradient-to-r from-green-600 to-emerald-600 p-6 text-white">
                    <h3 class="text-xl font-bold">🔒 Récapitulatif de clôture</h3>
                    <p class="mt-1 text-white/90">Vérifiez les informations avant de confirmer la clôture</p>
                </div>

                <div class="max-h-[70vh] space-y-4 overflow-y-auto p-6">
                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm">
                        <div><strong>📅 Date :</strong> {{ dateClotureFormatee }}</div>
                        <div class="mt-1"><strong>🏦 Type :</strong> {{ typeClotureSelectionnee }}</div>
                        <div class="mt-1"><strong>✅ Checklist :</strong> {{ checklistValides }}/{{ checklist.length }}</div>
                    </div>

                    <div class="rounded-lg border border-orange-200 bg-orange-50 p-4">
                        <div class="text-sm font-semibold text-orange-800">📌 Récapitulatif des écarts</div>
                        <div v-if="ecartsSignificatifs.length === 0" class="mt-2 text-sm text-green-700">Aucun écart constaté.</div>
                        <div v-else class="mt-2 space-y-1 text-sm text-gray-800">
                            <div><strong>Total écarts (absolu)</strong> : {{ formatMontant(totalEcartAbsolu) }}</div>
                            <div v-for="ecart in ecartsSignificatifs" :key="`recap-ecart-${ecart.caisse_id}`">
                                - {{ ecart.caisse_nom }} ({{ ecart.agence || 'N/A' }}) : {{ formatMontant(ecart.ecart) }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 rounded-b-xl border-t border-gray-200 bg-gray-50 px-6 py-4">
                    <button
                        @click="showModalRecapValidation = false"
                        class="rounded-lg border border-gray-300 bg-white px-4 py-2 font-medium text-gray-700 transition-colors hover:bg-gray-50"
                    >
                        Annuler
                    </button>
                    <button
                        @click="confirmerValidationCloture"
                        class="rounded-lg bg-green-600 px-4 py-2 font-medium text-white transition-colors hover:bg-green-700"
                    >
                        Confirmer la clôture
                    </button>
                </div>
            </div>
        </div>
    </Transition>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { getDownloadUrl } from '@/utils/url';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { usePermissions } from '@/composables/usePermissions';

// Déclaration des props
defineProps<{
    title?: string;
}>();

// Déclaration des événements émis
defineEmits(['fermer', 'updated']);

// Récupérer les informations de l'utilisateur connecté
const page = usePage();
const currentUser = computed(() => page.props.auth?.user as any);

// Utiliser le composable de permissions pour vérifier les rôles
const { hasRole, isSuperAdmin } = usePermissions();

// Vérifier si l'utilisateur est un caissier
const isCurrentUserCaissier = computed(() => {
    return currentUser.value?.authenticatable_type === 'App\\Models\\Caissier';
});

// Vérifier si l'utilisateur est un superviseur caissier
const isSuperviseurCaissier = computed(() => {
    return hasRole('superviseur_caissier');
});

// Vérifier si l'utilisateur peut voir la clôture globale
// Seuls les superviseurs caissiers et super admins peuvent la voir
const canViewClotureGlobale = computed(() => {
    return isSuperAdmin.value || isSuperviseurCaissier.value;
});

// État réactif
const ongletActif = ref('mouvements');
const clotureOuverte = ref(false);
const dateCloture = ref('');
const derniereCloture = ref('');
const dateSelectionnee = ref(new Date().toISOString().split('T')[0]); // Date pour filtrer les mouvements

// Données
const caissiers = ref([]);
const caisses = ref([]);
const mouvements = ref([]);
const rapprochements = ref([]);
const filtreCaisseFactures = ref('');
const filtreCaisseEncaissements = ref('');
const filtreCaisseDecaissements = ref('');
const caisseClotureSelectionnee = ref<number | null>(null); // null = clôture globale, sinon ID de la caisse

// Modal des écarts
const showModalEcarts = ref(false);
const showModalEcartQuestion = ref(false);
const showModalRecapValidation = ref(false);
const ecartDetecte = ref<boolean | null>(null);
const ecartJustifie = ref<boolean | null>(null);
const ecarts = ref<any[]>([]);
const factures = reactive({
    vente_direct: [],
    terme: [],
});
const statsFactures = reactive({
    nombre_total: 0,
    nombre_vente_direct: 0,
    nombre_terme: 0,
    total_ht: 0,
    total_ttc: 0,
    total_ht_vente_direct: 0,
    total_ttc_vente_direct: 0,
    total_ht_terme: 0,
    total_ttc_terme: 0,
    nombre_modes_paiement: 0,
    nombre_clients: 0,
    montants_par_mode: [],
});
const encaissementsParMode = ref([]);
const statsEncaissements = reactive({
    nombre_total: 0,
    montant_total: 0,
    montant_moyen: 0,
    montant_max: 0,
    montant_min: 0,
    nombre_modes_paiement: 0,
    nombre_caissiers: 0,
    nombre_caisses: 0,
    repartition_mode: [],
});
const decaissementsParNature = ref([]);
const statsDecaissements = reactive({
    nombre_total: 0,
    montant_total: 0,
    montant_moyen: 0,
    montant_max: 0,
    montant_min: 0,
    nombre_natures: 0,
    nombre_caissiers: 0,
    nombre_caisses: 0,
    repartition_nature: [],
});
const synthese = reactive({});
const arreteCaisses = ref([]);
const historiqueClotures = ref([]);

// Recherche dynamique de caissier
const rechercheCaissier = ref('');
const caissierSuggestions = ref([]);
const showCaissierSuggestions = ref(false);
const caissierSelectionne = ref(null);

// Filtres
const filtres = reactive({
    caissier_id: '',
    type_mouvement: '',
    statut: '',
});

// Statistiques
const stats = reactive({
    encaissements: 0,
    decaissements: 0,
    solde_initial_journee: '0 FCFA',
    solde_fin_journee: '0 FCFA',
    nombre_mouvements: 0,
});

// Checklist de validation
const checklist = ref([
    {
        id: 1,
        libelle: 'Tous les mouvements validés',
        description: 'Vérifier que tous les mouvements de la journée sont validés',
        valide: false,
    },
    {
        id: 2,
        libelle: 'Rapprochement bancaire effectué',
        description: 'Vérifier les soldes théoriques vs réels',
        valide: false,
    },
    {
        id: 3,
        libelle: 'Aucun écart',
        description: "S'il y a un écart, préciser les détails de l'écart",
        valide: false,
    },
    {
        id: 4,
        libelle: 'Rapport de clôture généré',
        description: 'Le rapport de clôture est disponible',
        valide: false,
    },
    {
        id: 5,
        libelle: 'Validation hiérarchique',
        description: 'La clôture est validée par le responsable',
        valide: false,
    },
]);

// Computed
const checklistValides = computed(() => {
    return checklist.value.filter((check) => check.valide).length;
});

const ecartsSignificatifs = computed(() => {
    return ecarts.value.filter((ecart) => ecart.ecart !== null && ecart.ecart !== undefined && Number(ecart.ecart) !== 0);
});

const totalEcartAbsolu = computed(() => {
    return ecartsSignificatifs.value.reduce((sum, ecart) => sum + Math.abs(Number(ecart.ecart || 0)), 0);
});

const dateClotureFormatee = computed(() => {
    return new Date(dateSelectionnee.value).toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
});

const typeClotureSelectionnee = computed(() => {
    const caisseSelectionnee =
        caisseClotureSelectionnee.value !== null ? caisses.value.find((c: any) => c.id === caisseClotureSelectionnee.value) : null;

    return caisseSelectionnee ? `Caisse: ${caisseSelectionnee.nom}` : 'Clôture globale (toutes les caisses)';
});

// Méthodes
// Fonction pour obtenir la classe CSS selon le type de mouvement
const getTypeClass = (type: string) => {
    switch (type?.toLowerCase()) {
        case 'encaissement':
        case 'entree':
            return 'bg-gradient-to-r from-green-500 to-green-600 text-white shadow-md';
        case 'decaissement':
        case 'sortie':
            return 'bg-gradient-to-r from-red-500 to-red-600 text-white shadow-md';
        case 'avance':
            return 'bg-gradient-to-r from-orange-500 to-orange-600 text-white shadow-md';
        case 'transfert':
            return 'bg-gradient-to-r from-blue-500 to-blue-600 text-white shadow-md';
        default:
            return 'bg-gray-200 text-gray-700';
    }
};

// Fonction pour obtenir l'icône selon le type
const getTypeIcon = (type: string) => {
    switch (type?.toLowerCase()) {
        case 'encaissement':
        case 'entree':
            return '💰';
        case 'decaissement':
        case 'sortie':
            return '💸';
        case 'avance':
            return '🛒';
        case 'transfert':
            return '🔄';
        default:
            return '📋';
    }
};

// Fonction pour obtenir le label formaté
const getTypeLabel = (type: string) => {
    switch (type?.toLowerCase()) {
        case 'encaissement':
        case 'entree':
            return 'Encaissement';
        case 'decaissement':
        case 'sortie':
            return 'Décaissement';
        case 'avance':
            return 'Avance';
        case 'transfert':
            return 'Transfert';
        default:
            return type;
    }
};

// Fonction pour obtenir la classe CSS du montant selon le type
const getMontantClass = (type: string) => {
    switch (type?.toLowerCase()) {
        case 'encaissement':
        case 'entree':
            return 'text-green-600';
        case 'decaissement':
        case 'sortie':
            return 'text-red-600';
        case 'avance':
            return 'text-orange-600';
        case 'transfert':
            return 'text-blue-600';
        default:
            return 'text-gray-600';
    }
};

// Fonction pour obtenir la classe CSS de la ligne selon le type et le statut
const getRowClass = (type: string, statut: string) => {
    const baseClass = 'border-l-4';
    const statutLower = statut?.toLowerCase();

    // Si rejeté ou annulé, ligne avec bordure rouge
    if (statutLower === 'rejete' || statutLower === 'rejeté' || statutLower === 'annule' || statutLower === 'annulé') {
        return `${baseClass} border-red-500 bg-red-50`;
    }

    // Si en attente, ligne avec bordure jaune
    if (statutLower === 'en_attente' || statutLower === 'en attente') {
        return `${baseClass} border-yellow-500 bg-yellow-50`;
    }

    // Sinon, couleur selon le type
    switch (type?.toLowerCase()) {
        case 'encaissement':
        case 'entree':
            return `${baseClass} border-green-500 bg-green-50/30`;
        case 'decaissement':
        case 'sortie':
            return `${baseClass} border-red-500 bg-red-50/30`;
        case 'avance':
            return `${baseClass} border-orange-500 bg-orange-50/30`;
        case 'transfert':
            return `${baseClass} border-blue-500 bg-blue-50/30`;
        default:
            return `${baseClass} border-gray-300 bg-white`;
    }
};

// Fonction pour obtenir la classe CSS selon le statut
const getStatutClass = (statut: string) => {
    switch (statut?.toLowerCase()) {
        case 'valide':
        case 'validé':
            return 'bg-gradient-to-r from-green-500 to-green-600 text-white shadow-md';
        case 'en_attente':
        case 'en attente':
            return 'bg-gradient-to-r from-yellow-500 to-yellow-600 text-white shadow-md';
        case 'rejete':
        case 'rejeté':
            return 'bg-gradient-to-r from-red-500 to-red-600 text-white shadow-md';
        case 'annule':
        case 'annulé':
            return 'bg-gradient-to-r from-gray-500 to-gray-600 text-white shadow-md';
        default:
            return 'bg-gray-200 text-gray-700';
    }
};

// Fonction pour obtenir l'icône selon le statut
const getStatutIcon = (statut: string) => {
    switch (statut?.toLowerCase()) {
        case 'valide':
        case 'validé':
            return '✅';
        case 'en_attente':
        case 'en attente':
            return '⏳';
        case 'rejete':
        case 'rejeté':
            return '❌';
        case 'annule':
        case 'annulé':
            return '🚫';
        default:
            return '📋';
    }
};

const getRapprochementClass = (statut: string) => {
    switch (statut) {
        case 'Conforme':
            return 'bg-green-100 text-green-800';
        case 'Écart':
            return 'bg-red-100 text-red-800';
        case 'En cours':
            return 'bg-yellow-100 text-yellow-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const ouvrirCloture = async () => {
    try {
        await axiosInstance.post('/cloture-journaliere/ouvrir');
        clotureOuverte.value = true;
        alert('Clôture ouverte avec succès!');
    } catch (error) {
        console.error("Erreur lors de l'ouverture de la clôture:", error);
        alert("Erreur lors de l'ouverture de la clôture");
    }
};

const fermerCloture = async () => {
    try {
        await axiosInstance.post('/cloture-journaliere/fermer');
        clotureOuverte.value = false;
        alert('Clôture fermée avec succès!');
    } catch (error) {
        console.error('Erreur lors de la fermeture de la clôture:', error);
        alert('Erreur lors de la fermeture de la clôture');
    }
};

const validerRapprochement = async () => {
    try {
        console.log('Validation du rapprochement:', rapprochements.value);
        // Ici on appellerait l'API
        alert('Rapprochement validé avec succès!');
    } catch (error) {
        console.error('Erreur lors de la validation:', error);
        alert('Erreur lors de la validation');
    }
};

const exporterRapprochement = async () => {
    try {
        console.log('Export du rapprochement');
        // Ici on appellerait l'API
        alert('Export en cours...');
    } catch (error) {
        console.error("Erreur lors de l'export:", error);
        alert("Erreur lors de l'export");
    }
};

// Fonction pour calculer l'écart
const calculerEcart = (index: number) => {
    const ecart = ecarts.value[index];
    if (ecart.solde_reel !== null && ecart.solde_reel !== undefined) {
        ecart.ecart = ecart.solde_reel - ecart.solde_theorique;
    } else {
        ecart.ecart = null;
    }
};

// Vérifier si on peut valider (tous les écarts doivent avoir des détails si écart != 0 et la note est obligatoire)
const peutValider = computed(() => {
    if (ecarts.value.length === 0) return true;

    return ecarts.value.every((ecart) => {
        // La note est obligatoire pour tous les écarts
        if (!ecart.note || ecart.note.trim().length === 0) {
            return false;
        }

        // Si le solde réel n'est pas saisi, on considère qu'il n'y a pas d'écart
        if (ecart.solde_reel === null || ecart.solde_reel === undefined) return true;

        // Si pas d'écart ou écart = 0, pas besoin de détails
        if (!ecart.ecart || ecart.ecart === 0) return true;

        // Si écart != 0, les détails sont obligatoires
        return ecart.details && ecart.details.trim().length > 0;
    });
});

// Fermer la modal des écarts (mais ne pas vider les écarts car ils seront nécessaires pour la validation)
const fermerModalEcarts = () => {
    showModalEcarts.value = false;
    // Ne pas vider ecarts.value car ils seront nécessaires lors de la validation finale
};

// Fonction pour ouvrir la modal de questions sur les écarts
const ouvrirModalEcarts = async () => {
    try {
        // Réinitialiser les valeurs
        ecartDetecte.value = null;
        ecartJustifie.value = null;

        // Ouvrir la première modal (détection d'écart)
        showModalEcartQuestion.value = true;
    } catch (error: any) {
        console.error("Erreur lors de l'ouverture de la modal:", error);
        const errorMessage = error.response?.data?.message || error.response?.data?.error || error.message || "Erreur lors de l'ouverture";

        if (window.$toast) {
            window.$toast.error(`❌ ${errorMessage}`);
        } else {
            alert(`❌ ${errorMessage}`);
        }
    }
};

// Fonction pour répondre à la première question (Y a-t-il un écart ?)
const repondreEcartDetecte = (aEcart: boolean) => {
    ecartDetecte.value = aEcart;

    if (!aEcart) {
        // Pas d'écart, cocher directement et fermer
        const ecartsCheck = checklist.value.find((check) => check.id === 3);
        if (ecartsCheck) {
            ecartsCheck.valide = true;
        }
        showModalEcartQuestion.value = false;

        if (window.$toast) {
            window.$toast.success('✅ Aucun écart détecté - Constat enregistré');
        }
    }
    // Si oui, on reste dans la modal pour la deuxième question
};

// Fonction pour répondre à la deuxième question (L'écart est-il justifié ?)
const repondreEcartJustifie = async (justifie: boolean) => {
    ecartJustifie.value = justifie;

    // Fermer la modal de questions
    showModalEcartQuestion.value = false;

    // Maintenant, charger les écarts et ouvrir la modal complète
    try {
        const params = new URLSearchParams();
        if (dateSelectionnee.value) {
            params.append('date', dateSelectionnee.value);
        }

        if (caisseClotureSelectionnee.value !== null) {
            params.append('caisse_id', caisseClotureSelectionnee.value.toString());
        }

        const ecartsResponse = await axiosInstance.get(`/cloture-journee/detecter-ecarts?${params.toString()}`);

        if (ecartsResponse.data.ecarts && ecartsResponse.data.ecarts.length > 0) {
            ecarts.value = ecartsResponse.data.ecarts;
            // Afficher la modal complète pour gérer les écarts
            showModalEcarts.value = true;
        } else {
            // Aucune caisse trouvée, mais on coche quand même la case car l'utilisateur a répondu aux questions
            ecarts.value = [];
            const ecartsCheck = checklist.value.find((check) => check.id === 3);
            if (ecartsCheck) {
                ecartsCheck.valide = true;
            }

            if (window.$toast) {
                window.$toast.success('✅ Écarts constatés - Aucune caisse à vérifier');
            } else {
                alert('✅ Écarts constatés - Aucune caisse à vérifier');
            }
        }
    } catch (error: any) {
        console.error('Erreur lors de la détection des écarts:', error);
        const errorMessage =
            error.response?.data?.message || error.response?.data?.error || error.message || 'Erreur lors de la détection des écarts';

        if (window.$toast) {
            window.$toast.error(`❌ ${errorMessage}`);
        } else {
            alert(`❌ ${errorMessage}`);
        }
    }
};

// Fonction pour fermer la modal de questions
const fermerModalEcartQuestion = () => {
    showModalEcartQuestion.value = false;
    ecartDetecte.value = null;
    ecartJustifie.value = null;
};

// Fonction pour valider la clôture (appelée depuis le bouton final)
const validerCloture = async () => {
    console.log('validerCloture appelée');

    // Vérifier si un caissier simple essaie de valider une clôture globale
    if (!canViewClotureGlobale.value && caisseClotureSelectionnee.value === null) {
        alert('❌ Vous n\'avez pas les permissions pour effectuer une clôture globale. Veuillez sélectionner une caisse spécifique.');
        return;
    }

    showModalRecapValidation.value = true;
};

const confirmerValidationCloture = async () => {
    showModalRecapValidation.value = false;

    try {
        // Recharger les écarts si nécessaire (au cas où ils ont été vidés)
        if (ecarts.value.length === 0) {
            try {
                const params = new URLSearchParams();
                if (dateSelectionnee.value) {
                    params.append('date', dateSelectionnee.value);
                }
                if (caisseClotureSelectionnee.value !== null) {
                    params.append('caisse_id', caisseClotureSelectionnee.value.toString());
                }
                const ecartsResponse = await axiosInstance.get(`/cloture-journee/detecter-ecarts?${params.toString()}`);
                if (ecartsResponse.data.ecarts && ecartsResponse.data.ecarts.length > 0) {
                    ecarts.value = ecartsResponse.data.ecarts;
                }
            } catch (error) {
                console.warn('Erreur lors du rechargement des écarts:', error);
                // Continuer même si le rechargement échoue
            }
        }

        const params: any = {
            date: dateSelectionnee.value,
        };

        // Ajouter l'ID de la caisse si une caisse spécifique est sélectionnée
        if (caisseClotureSelectionnee.value !== null) {
            params.caisse_id = caisseClotureSelectionnee.value;
        }

        // Envoyer tous les écarts (même ceux sans écart détecté) avec leurs notes
        if (ecarts.value.length > 0) {
            params.ecarts = ecarts.value.map((e) => ({
                caisse_id: e.caisse_id,
                caisse_nom: e.caisse_nom,
                solde_theorique: e.solde_theorique,
                solde_reel: e.solde_reel || null,
                ecart: e.ecart || null,
                justifie: e.justifie || false,
                details: e.details || '',
                note: e.note || '', // Note d'information sur l'écart
            }));
        }

        console.log('Envoi de la requête de validation:', params);
        const response = await axiosInstance.post('/cloture-journaliere/valider', params);
        console.log('Réponse reçue:', response.data);

        if (response.data.success) {
            if (window.$toast) {
                window.$toast.success('✅ Clôture validée avec succès !');
            } else {
                alert('✅ Clôture validée avec succès !');
            }

            // Fermer la modal
            fermerModalEcarts();

            // Recharger les données pour mettre à jour le statut
            await chargerDonnees();
        } else {
            console.error('Erreur dans la réponse:', response.data);
            throw new Error(response.data.message || 'Erreur lors de la validation');
        }
    } catch (error: any) {
        console.error('Erreur lors de la validation:', error);
        console.error("Détails de l'erreur:", {
            message: error.message,
            response: error.response?.data,
            status: error.response?.status,
        });
        const errorMessage = error.response?.data?.message || error.response?.data?.error || error.message || 'Erreur lors de la validation';

        if (window.$toast) {
            window.$toast.error(`❌ ${errorMessage}`);
        } else {
            alert(`❌ ${errorMessage}`);
        }
    }
};

// Fonction pour enregistrer le constat des écarts depuis la modal (cocher la checklist)
const finaliserValidation = async () => {
    try {
        if (!peutValider.value) {
            if (window.$toast) {
                window.$toast.error('❌ Veuillez remplir tous les détails obligatoires pour les écarts');
            } else {
                alert('❌ Veuillez remplir tous les détails obligatoires pour les écarts');
            }
            return;
        }

        // Cocher l'élément "Écarts justifiés" dans la checklist
        const ecartsCheck = checklist.value.find((check) => check.id === 3);
        if (ecartsCheck) {
            ecartsCheck.valide = true;
        }

        // Fermer la modal
        fermerModalEcarts();

        if (window.$toast) {
            window.$toast.success('✅ Constat des écarts enregistré avec succès !');
        } else {
            alert('✅ Constat des écarts enregistré avec succès !');
        }
    } catch (error: any) {
        console.error('Erreur lors de la validation des écarts:', error);
        const errorMessage =
            error.response?.data?.message || error.response?.data?.error || error.message || 'Erreur lors de la validation des écarts';

        if (window.$toast) {
            window.$toast.error(`❌ ${errorMessage}`);
        } else {
            alert(`❌ ${errorMessage}`);
        }
    }
};

const genererRapport = async () => {
    try {
        const params = new URLSearchParams();
        if (dateSelectionnee.value) {
            params.append('date', dateSelectionnee.value);
        }
        if (filtreCaisseFactures.value) {
            params.append('caisse_id', filtreCaisseFactures.value);
        }

        // Télécharger le PDF directement
        const url = getDownloadUrl(`/cloture-journee/rapport-pdf?${params.toString()}`);
        const link = document.createElement('a');
        link.href = url;
        link.download = `rapport_cloture_${dateSelectionnee.value || new Date().toISOString().split('T')[0]}.pdf`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);

        if (window.$toast) {
            window.$toast.success('✅ Rapport généré avec succès !');
        } else {
            alert('✅ Rapport généré avec succès !');
        }
    } catch (error) {
        console.error('Erreur lors de la génération:', error);
        alert('Erreur lors de la génération du rapport');
    }
};

// Fonction pour rechercher les caissiers
const rechercherCaissiers = () => {
    const terme = rechercheCaissier.value.toLowerCase();

    if (!terme || terme.length === 0) {
        caissierSuggestions.value = caissiers.value.slice(0, 20);
        return;
    }

    caissierSuggestions.value = caissiers.value
        .filter((caissier) => {
            const nom = (caissier.nom_complet || caissier.nom || '').toLowerCase();
            return nom.includes(terme);
        })
        .slice(0, 20);
};

// Fonction pour sélectionner un caissier
const selectionnerCaissier = (caissier: any) => {
    if (!caissier) {
        filtres.caissier_id = '';
        rechercheCaissier.value = '';
        caissierSelectionne.value = null;
    } else {
        filtres.caissier_id = caissier.id;
        rechercheCaissier.value = caissier.nom_complet || caissier.nom;
        caissierSelectionne.value = caissier;
    }
    showCaissierSuggestions.value = false;
    chargerMouvements();
};

// Fonction pour charger les mouvements avec filtres
const chargerMouvements = async () => {
    try {
        const params = new URLSearchParams();
        // Ajouter la date sélectionnée
        if (dateSelectionnee.value) {
            params.append('date', dateSelectionnee.value);
        }
        if (filtres.caissier_id) params.append('caissier_id', filtres.caissier_id);
        if (filtres.type_mouvement) params.append('type_mouvement', filtres.type_mouvement);
        if (filtres.statut) params.append('statut', filtres.statut);

        const mouvementsRes = await axiosInstance.get(`/mouvements-journee?${params.toString()}`);
        mouvements.value = mouvementsRes.data;
    } catch (error) {
        console.error('Erreur lors du chargement des mouvements:', error);
    }
};

const chargerDonnees = async () => {
    try {
        // Charger les caissiers
        const caissiersRes = await axiosInstance.get('/caissiers');
        caissiers.value = caissiersRes.data;
        caissierSuggestions.value = caissiers.value.slice(0, 20);

        // Charger les caisses actives
        const caissesRes = await axiosInstance.get('/caisses/actives');
        caisses.value = caissesRes.data.map((c) => ({
            id: c.id,
            nom: c.nom || c.nom_caisse,
            agence: c.agence || 'N/A',
            solde_final: c.solde_final || c.solde_actuel || 0,
            solde_final_formatted: c.solde_final_formatted || (c.solde_final ? new Intl.NumberFormat('fr-FR').format(c.solde_final) + ' FCFA' : '0 FCFA'),
        }));

        // Si l'utilisateur est un caissier simple et ne peut pas voir la clôture globale,
        // réinitialiser la sélection si elle est sur "clôture globale"
        if (!canViewClotureGlobale.value) {
            if (caisseClotureSelectionnee.value === null) {
                // Sélectionner la première caisse disponible
                if (caisses.value.length > 0) {
                    caisseClotureSelectionnee.value = caisses.value[0].id;
                }
            }
        }

        // Charger les mouvements de la journée
        await chargerMouvements();

        // Charger les rapprochements
        const rapprochementsRes = await axiosInstance.get('/rapprochements-journee');
        rapprochements.value = rapprochementsRes.data;

        // Charger les statistiques avec la date sélectionnée
        const statsParams = new URLSearchParams();
        if (dateSelectionnee.value) {
            statsParams.append('date', dateSelectionnee.value);
        }
        const statsRes = await axiosInstance.get(`/cloture-journee/statistiques?${statsParams.toString()}`);
        Object.assign(stats, statsRes.data);

        // Charger le statut de la clôture avec la date sélectionnée
        const clotureParams = new URLSearchParams();
        if (dateSelectionnee.value) {
            clotureParams.append('date', dateSelectionnee.value);
        }
        const clotureRes = await axiosInstance.get(`/cloture-journee/statut?${clotureParams.toString()}`);
        clotureOuverte.value = clotureRes.data.ouverte;
        dateCloture.value = clotureRes.data.date;
        derniereCloture.value = clotureRes.data.derniere_cloture;
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
    }
};

// Watcher pour recharger les mouvements quand les filtres changent
watch(
    () => [filtres.type_mouvement, filtres.statut],
    () => {
        chargerMouvements();
    },
);

// Fonction pour formater les montants
const formatMontant = (montant) => {
    if (!montant) return '0 FCFA';
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XOF',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    })
        .format(montant)
        .replace('XOF', 'FCFA');
};

// Fonction pour charger les factures
const chargerFactures = async () => {
    try {
        const params = new URLSearchParams();
        if (dateSelectionnee.value) {
            params.append('date', dateSelectionnee.value);
        }
        if (filtreCaisseFactures.value) {
            params.append('caisse_id', filtreCaisseFactures.value);
        }
        const res = await axiosInstance.get(`/cloture-journee/factures?${params.toString()}`);
        Object.assign(factures, res.data);

        // Calculer les statistiques
        calculerStatsFactures();
    } catch (error) {
        console.error('Erreur lors du chargement des factures:', error);
    }
};

// Fonction pour calculer les statistiques des factures
const calculerStatsFactures = () => {
    const toutesFactures = [...factures.vente_direct, ...factures.terme];

    // Comptages
    statsFactures.nombre_total = toutesFactures.length;
    statsFactures.nombre_vente_direct = factures.vente_direct.length;
    statsFactures.nombre_terme = factures.terme.length;

    // Totaux HT
    statsFactures.total_ht_vente_direct = factures.vente_direct.reduce((sum, f) => sum + (f.montant_ht || 0), 0);
    statsFactures.total_ht_terme = factures.terme.reduce((sum, f) => sum + (f.montant_ht || 0), 0);
    statsFactures.total_ht = statsFactures.total_ht_vente_direct + statsFactures.total_ht_terme;

    // Totaux TTC
    statsFactures.total_ttc_vente_direct = factures.vente_direct.reduce((sum, f) => sum + (f.montant_ttc || 0), 0);
    statsFactures.total_ttc_terme = factures.terme.reduce((sum, f) => sum + (f.montant_ttc || 0), 0);
    statsFactures.total_ttc = statsFactures.total_ttc_vente_direct + statsFactures.total_ttc_terme;

    // Modes de paiement
    const modesPaiement = new Map();
    const clients = new Set();

    toutesFactures.forEach((facture) => {
        const mode = facture.mode_paiement || 'Non spécifié';
        if (!modesPaiement.has(mode)) {
            modesPaiement.set(mode, {
                mode: mode,
                nombre: 0,
                total_ht: 0,
                total_ttc: 0,
            });
        }
        const modeData = modesPaiement.get(mode);
        modeData.nombre++;
        modeData.total_ht += facture.montant_ht || 0;
        modeData.total_ttc += facture.montant_ttc || 0;

        // Compter les clients uniques
        if (facture.client && facture.client !== 'N/A') {
            clients.add(facture.client);
        }
    });

    statsFactures.nombre_modes_paiement = modesPaiement.size;
    statsFactures.nombre_clients = clients.size;
    statsFactures.montants_par_mode = Array.from(modesPaiement.values()).sort((a, b) => b.total_ttc - a.total_ttc);
};

// Fonction pour charger les encaissements par mode
const chargerEncaissements = async () => {
    try {
        const params = new URLSearchParams();
        if (dateSelectionnee.value) {
            params.append('date', dateSelectionnee.value);
        }
        if (filtreCaisseEncaissements.value) {
            params.append('caisse_id', filtreCaisseEncaissements.value);
        }
        const res = await axiosInstance.get(`/cloture-journee/encaissements-par-mode?${params.toString()}`);
        encaissementsParMode.value = res.data;

        // Calculer les statistiques
        calculerStatsEncaissements();
    } catch (error) {
        console.error('Erreur lors du chargement des encaissements:', error);
    }
};

// Fonction pour calculer les statistiques des encaissements
const calculerStatsEncaissements = () => {
    if (!encaissementsParMode.value || encaissementsParMode.value.length === 0) {
        // Réinitialiser les stats
        statsEncaissements.nombre_total = 0;
        statsEncaissements.montant_total = 0;
        statsEncaissements.montant_moyen = 0;
        statsEncaissements.montant_max = 0;
        statsEncaissements.montant_min = 0;
        statsEncaissements.nombre_modes_paiement = 0;
        statsEncaissements.nombre_caissiers = 0;
        statsEncaissements.nombre_caisses = 0;
        statsEncaissements.repartition_mode = [];
        return;
    }

    // Collecter tous les mouvements et calculer le montant total depuis les groupes
    const tousMouvements = [];
    const caissiers = new Set();
    const caisses = new Set();
    let montantTotal = 0;
    let montantMax = 0;
    let montantMin = Infinity;

    encaissementsParMode.value.forEach((groupe) => {
        // Utiliser le montant_total du groupe (déjà calculé côté backend)
        const montantGroupe = parseFloat(groupe.montant_total) || 0;
        montantTotal += montantGroupe;

        groupe.mouvements.forEach((mvt) => {
            tousMouvements.push(mvt);
            const montantMvt = parseFloat(mvt.montant) || 0;
            if (montantMvt > montantMax) montantMax = montantMvt;
            if (montantMvt < montantMin && montantMvt > 0) montantMin = montantMvt;

            // Extraire caissier et caisse
            if (mvt.caissier && mvt.caissier !== 'N/A') {
                caissiers.add(mvt.caissier);
            }
            if (mvt.caisse && mvt.caisse !== 'N/A') {
                caisses.add(mvt.caisse);
            }
        });
    });

    // Calculs
    statsEncaissements.nombre_total = tousMouvements.length;
    statsEncaissements.montant_total = montantTotal;
    statsEncaissements.montant_moyen = tousMouvements.length > 0 ? montantTotal / tousMouvements.length : 0;
    statsEncaissements.montant_max = montantMax;
    statsEncaissements.montant_min = montantMin === Infinity ? 0 : montantMin;
    statsEncaissements.nombre_modes_paiement = encaissementsParMode.value.length;
    statsEncaissements.nombre_caissiers = caissiers.size;
    statsEncaissements.nombre_caisses = caisses.size;

    // Répartition par mode avec pourcentages
    statsEncaissements.repartition_mode = encaissementsParMode.value
        .map((groupe) => {
            const montantGroupe = parseFloat(groupe.montant_total) || 0;
            const nombreGroupe = parseInt(groupe.nombre) || 0;
            return {
                mode: groupe.mode_paiement,
                nombre: nombreGroupe,
                montant: montantGroupe,
                moyenne: nombreGroupe > 0 ? montantGroupe / nombreGroupe : 0,
                pourcentage: montantTotal > 0 ? parseFloat(((montantGroupe / montantTotal) * 100).toFixed(1)) : 0,
            };
        })
        .sort((a, b) => b.montant - a.montant);
};

// Fonction pour charger les décaissements par nature
const chargerDecaissements = async () => {
    try {
        const params = new URLSearchParams();
        if (dateSelectionnee.value) {
            params.append('date', dateSelectionnee.value);
        }
        if (filtreCaisseDecaissements.value) {
            params.append('caisse_id', filtreCaisseDecaissements.value);
        }
        const res = await axiosInstance.get(`/cloture-journee/decaissements-par-nature?${params.toString()}`);
        decaissementsParNature.value = res.data;

        // Calculer les statistiques
        calculerStatsDecaissements();
    } catch (error) {
        console.error('Erreur lors du chargement des décaissements:', error);
    }
};

// Fonction pour calculer les statistiques des décaissements
const calculerStatsDecaissements = () => {
    if (!decaissementsParNature.value || decaissementsParNature.value.length === 0) {
        // Réinitialiser les stats
        statsDecaissements.nombre_total = 0;
        statsDecaissements.montant_total = 0;
        statsDecaissements.montant_moyen = 0;
        statsDecaissements.montant_max = 0;
        statsDecaissements.montant_min = 0;
        statsDecaissements.nombre_natures = 0;
        statsDecaissements.nombre_caissiers = 0;
        statsDecaissements.nombre_caisses = 0;
        statsDecaissements.repartition_nature = [];
        return;
    }

    // Collecter tous les mouvements et calculer le montant total depuis les groupes
    const tousMouvements = [];
    const caissiers = new Set();
    const caisses = new Set();
    let montantTotal = 0;
    let montantMax = 0;
    let montantMin = Infinity;

    decaissementsParNature.value.forEach((groupe) => {
        // Utiliser le montant_total du groupe (déjà calculé côté backend)
        const montantGroupe = parseFloat(groupe.montant_total) || 0;
        montantTotal += montantGroupe;

        groupe.mouvements.forEach((mvt) => {
            tousMouvements.push(mvt);
            const montantMvt = parseFloat(mvt.montant) || 0;
            if (montantMvt > montantMax) montantMax = montantMvt;
            if (montantMvt < montantMin && montantMvt > 0) montantMin = montantMvt;

            // Extraire caissier et caisse
            if (mvt.caissier && mvt.caissier !== 'N/A') {
                caissiers.add(mvt.caissier);
            }
            if (mvt.caisse && mvt.caisse !== 'N/A') {
                caisses.add(mvt.caisse);
            }
        });
    });

    // Calculs
    statsDecaissements.nombre_total = tousMouvements.length;
    statsDecaissements.montant_total = montantTotal;
    statsDecaissements.montant_moyen = tousMouvements.length > 0 ? montantTotal / tousMouvements.length : 0;
    statsDecaissements.montant_max = montantMax;
    statsDecaissements.montant_min = montantMin === Infinity ? 0 : montantMin;
    statsDecaissements.nombre_natures = decaissementsParNature.value.length;
    statsDecaissements.nombre_caissiers = caissiers.size;
    statsDecaissements.nombre_caisses = caisses.size;

    // Répartition par nature avec pourcentages
    statsDecaissements.repartition_nature = decaissementsParNature.value
        .map((groupe) => {
            const montantGroupe = parseFloat(groupe.montant_total) || 0;
            const nombreGroupe = parseInt(groupe.nombre) || 0;
            return {
                nature: groupe.nature,
                nombre: nombreGroupe,
                montant: montantGroupe,
                moyenne: nombreGroupe > 0 ? montantGroupe / nombreGroupe : 0,
                pourcentage: montantTotal > 0 ? parseFloat(((montantGroupe / montantTotal) * 100).toFixed(1)) : 0,
            };
        })
        .sort((a, b) => b.montant - a.montant);
};

// Fonction pour charger l'état de synthèse
const chargerSynthese = async () => {
    try {
        const params = new URLSearchParams();
        if (dateSelectionnee.value) {
            params.append('date', dateSelectionnee.value);
        }
        const res = await axiosInstance.get(`/cloture-journee/etat-synthese?${params.toString()}`);
        Object.assign(synthese, res.data);
    } catch (error) {
        console.error('Erreur lors du chargement de la synthèse:', error);
    }
};

// Fonction pour charger l'arrêté des caisses
const chargerArrete = async () => {
    try {
        const params = new URLSearchParams();
        if (dateSelectionnee.value) {
            params.append('date', dateSelectionnee.value);
        }
        const res = await axiosInstance.get(`/cloture-journee/arrete-caisses?${params.toString()}`);
        arreteCaisses.value = res.data;
    } catch (error) {
        console.error("Erreur lors du chargement de l'arrêté:", error);
    }
};

// Fonction pour charger l'historique des clôtures
const chargerHistorique = async () => {
    try {
        const res = await axiosInstance.get('/cloture-journee/historique');
        historiqueClotures.value = res.data.historique || [];
    } catch (error) {
        console.error("Erreur lors du chargement de l'historique:", error);
    }
};

// Watcher pour recharger les mouvements quand les filtres changent
watch(
    () => [filtres.type_mouvement, filtres.statut],
    () => {
        chargerMouvements();
    },
);

// Watcher pour réinitialiser la sélection de clôture globale si l'utilisateur n'a pas les permissions
watch(canViewClotureGlobale, (canView: boolean) => {
    if (!canView && caisseClotureSelectionnee.value === null) {
        // Si l'utilisateur ne peut plus voir la clôture globale et qu'elle est sélectionnée,
        // sélectionner la première caisse disponible
        if (caisses.value.length > 0) {
            caisseClotureSelectionnee.value = caisses.value[0].id;
        }
    }
});

// Watcher pour recharger les données quand la date change
watch(dateSelectionnee, () => {
    if (ongletActif.value === 'factures') chargerFactures();
    else if (ongletActif.value === 'encaissements') chargerEncaissements();
    else if (ongletActif.value === 'decaissements') chargerDecaissements();
    else if (ongletActif.value === 'synthese') chargerSynthese();
    else if (ongletActif.value === 'arrete') chargerArrete();
    else chargerDonnees();
});

// Chargement initial
onMounted(async () => {
    await chargerDonnees();
});
</script>

<style scoped>
.modal-fade-enter-active {
    transition: all 0.3s ease-out;
}

.modal-fade-leave-active {
    transition: all 0.2s ease-in;
}

.modal-fade-enter-from {
    opacity: 0;
}

.modal-fade-leave-to {
    opacity: 0;
}

.modal-fade-enter-active > div {
    transition: all 0.3s ease-out;
    transform: scale(0.95);
}

.modal-fade-enter-to > div {
    transform: scale(1);
}

.modal-fade-leave-active > div {
    transition: all 0.2s ease-in;
    transform: scale(0.95);
}
</style>

<style module>
.input {
    @apply w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none;
}
</style>
