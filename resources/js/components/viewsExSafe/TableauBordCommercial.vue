<template>
    <div class="space-y-6 p-6">
        <!-- Header Section -->
        <div class="bg-gradient-to-r from-green-500 to-orange-500 rounded-lg p-6 text-white shadow-lg">
            <h1 class="text-3xl font-bold mb-2">📊 Tableau de Bord Commercial</h1>
            <p v-if="commercial" class="text-lg">
                Bienvenue, <span class="font-semibold">{{ commercial.nom_complet }}</span>
                <span v-if="commercial.poste" class="ml-2 text-sm opacity-90">• {{ commercial.poste }}</span>
            </p>
        </div>

        <!-- Loading State -->
        <div v-if="loading" class="flex items-center justify-center p-12">
            <div class="text-center">
                <div class="inline-block h-12 w-12 animate-spin rounded-full border-4 border-solid border-green-600 border-r-transparent"></div>
                <p class="mt-4 text-gray-600">Chargement de vos données...</p>
            </div>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="rounded-lg bg-red-50 border border-red-200 p-6">
            <div class="flex items-center gap-3 text-red-700">
                <span class="text-2xl">⚠️</span>
                <div>
                    <h3 class="font-semibold">Erreur de chargement</h3>
                    <p class="text-sm">{{ error }}</p>
                </div>
            </div>
        </div>

        <!-- Dashboard Content -->
        <div v-else>
            <!-- Statistiques Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- CA Mensuel -->
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600 font-medium">CA du Mois</p>
                            <p class="text-2xl font-bold text-gray-900 mt-1">{{ formatMontant(statistiques.ca_mois) }}</p>
                            <p class="text-xs text-gray-500 mt-1">{{ statistiques.factures_mois }} factures</p>
                        </div>
                        <div class="text-4xl text-green-500">💰</div>
                    </div>
                </div>

                <!-- CA Annuel -->
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600 font-medium">CA de l'Année</p>
                            <p class="text-2xl font-bold text-gray-900 mt-1">{{ formatMontant(statistiques.ca_annuel) }}</p>
                            <p class="text-xs text-gray-500 mt-1">{{ statistiques.total_factures }} factures</p>
                        </div>
                        <div class="text-4xl text-blue-500">📈</div>
                    </div>
                </div>

                <!-- Documents -->
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-orange-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600 font-medium">Documents Émis</p>
                            <p class="text-2xl font-bold text-gray-900 mt-1">{{ statistiques.total_documents }}</p>
                            <p class="text-xs text-gray-500 mt-1">
                                <span class="text-green-600 font-semibold">{{ statistiques.documents_valides }}</span> validés •
                                <span class="text-purple-600 font-semibold">{{ statistiques.documents_confirmes }}</span> confirmés •
                                <span class="text-orange-600 font-semibold">{{ statistiques.documents_en_attente }}</span> en attente
                            </p>
                        </div>
                        <div class="text-4xl text-orange-500">📋</div>
                    </div>
                </div>

                <!-- Clients -->
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-purple-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600 font-medium">Clients</p>
                            <p class="text-2xl font-bold text-gray-900 mt-1">{{ statistiques.nombre_clients }}</p>
                            <p class="text-xs text-gray-500 mt-1">Clients actifs</p>
                        </div>
                        <div class="text-4xl text-purple-500">👥</div>
                    </div>
                </div>
            </div>

            <!-- Graphiques de performance -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Graphique évolution CA 12 mois -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                        📈 Évolution du CA (12 mois)
                    </h2>
                    <div class="relative h-64">
                        <canvas ref="evolutionCAChart"></canvas>
                    </div>
                </div>

                <!-- Graphique répartition documents -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                        📊 Répartition Documents
                    </h2>
                    <div class="relative h-64">
                        <canvas ref="documentsChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Objectifs et Commissions -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Objectifs -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                        🎯 Objectifs
                    </h2>

                    <!-- Objectif Mensuel -->
                    <div class="mb-6">
                        <div class="flex justify-between items-center mb-2">
                            <span class="text-sm font-medium text-gray-700">Objectif Mensuel</span>
                            <span class="text-sm font-semibold text-gray-900">
                                {{ formatMontant(objectifs.ca_mois) }} / {{ formatMontant(objectifs.objectif_mensuel) }}
                            </span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-3">
                            <div
                                class="h-3 rounded-full transition-all duration-500"
                                :class="getProgressBarColor(objectifs.realisation_mensuelle)"
                                :style="{ width: Math.min(objectifs.realisation_mensuelle, 100) + '%' }"
                            ></div>
                        </div>
                        <p class="text-sm text-gray-600 mt-1">
                            <span class="font-semibold" :class="getPercentageColor(objectifs.realisation_mensuelle)">
                                {{ objectifs.realisation_mensuelle }}%
                            </span>
                            réalisé
                            <span v-if="objectifs.reste_objectif_mensuel > 0" class="ml-2">
                                • Reste : {{ formatMontant(objectifs.reste_objectif_mensuel) }}
                            </span>
                        </p>
                    </div>

                    <!-- Objectif Annuel -->
                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <span class="text-sm font-medium text-gray-700">Objectif Annuel</span>
                            <span class="text-sm font-semibold text-gray-900">
                                {{ formatMontant(objectifs.ca_annuel) }} / {{ formatMontant(objectifs.objectif_annuel) }}
                            </span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-3">
                            <div
                                class="h-3 rounded-full transition-all duration-500"
                                :class="getProgressBarColor(objectifs.realisation_annuelle)"
                                :style="{ width: Math.min(objectifs.realisation_annuelle, 100) + '%' }"
                            ></div>
                        </div>
                        <p class="text-sm text-gray-600 mt-1">
                            <span class="font-semibold" :class="getPercentageColor(objectifs.realisation_annuelle)">
                                {{ objectifs.realisation_annuelle }}%
                            </span>
                            réalisé
                            <span v-if="objectifs.reste_objectif_annuel > 0" class="ml-2">
                                • Reste : {{ formatMontant(objectifs.reste_objectif_annuel) }}
                            </span>
                        </p>
                    </div>
                </div>

                <!-- Commissions -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                        💵 Commissions du Mois
                    </h2>

                    <div class="space-y-4">
                        <!-- Commission de base -->
                        <div class="flex justify-between items-center p-3 bg-green-50 rounded-lg">
                            <div>
                                <p class="text-sm font-medium text-gray-700">Commission de Base</p>
                                <p class="text-xs text-gray-500">{{ commissions.taux_commission_base }}% du CA</p>
                            </div>
                            <p class="text-xl font-bold text-green-600">
                                {{ formatMontant(commissions.commission_base) }}
                            </p>
                        </div>

                        <!-- Commission supplémentaire -->
                        <div class="flex justify-between items-center p-3 bg-blue-50 rounded-lg">
                            <div>
                                <p class="text-sm font-medium text-gray-700">Commission Supplémentaire</p>
                                <p class="text-xs text-gray-500">{{ commissions.taux_commission_supplementaire }}% du CA</p>
                            </div>
                            <p class="text-xl font-bold text-blue-600">
                                {{ formatMontant(commissions.commission_supplementaire) }}
                            </p>
                        </div>

                        <!-- Total -->
                        <div class="flex justify-between items-center p-4 bg-gradient-to-r from-green-100 to-blue-100 rounded-lg border-2 border-green-300">
                            <div>
                                <p class="text-base font-bold text-gray-800">Commission Totale</p>
                                <p class="text-xs text-gray-600">Sur CA : {{ formatMontant(commissions.ca_mois) }}</p>
                            </div>
                            <p class="text-2xl font-bold text-gray-900">
                                {{ formatMontant(commissions.commission_totale) }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Graphique de Performance -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                    📊 Performance des 12 Derniers Mois
                </h2>
                <div class="h-64 flex items-end justify-between gap-2">
                    <div
                        v-for="(item, index) in graphique"
                        :key="index"
                        class="flex-1 flex flex-col items-center group cursor-pointer"
                    >
                        <div class="relative w-full">
                            <!-- Barre CA -->
                            <div
                                class="w-full bg-gradient-to-t from-green-400 to-green-600 rounded-t transition-all duration-300 hover:from-green-500 hover:to-green-700"
                                :style="{ height: getBarHeight(item.ca) + 'px' }"
                                :title="`CA: ${formatMontant(item.ca)}`"
                            ></div>
                        </div>
                        <!-- Infos au survol -->
                        <div class="mt-2 text-center">
                            <p class="text-xs font-medium text-gray-700 transform rotate-0">{{ item.mois }}</p>
                            <p class="text-xs text-gray-500 opacity-0 group-hover:opacity-100 transition-opacity">
                                {{ formatMontantCourt(item.ca) }}
                            </p>
                            <p class="text-xs text-orange-600 opacity-0 group-hover:opacity-100 transition-opacity">
                                {{ item.nb_factures }} F • {{ item.nb_proformas }} P
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Graphique Top Clients -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                    🏆 Top 10 Clients
                </h2>
                <div class="relative h-96">
                    <canvas ref="topClientsChart"></canvas>
                </div>
            </div>

            <!-- Top Clients et Proformas Récents -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Liste Top Clients avec détails -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                        🏆 Détails Top Clients
                    </h2>
                    <div class="space-y-2 max-h-96 overflow-y-auto pr-2">
                        <div
                            v-for="client in topClients"
                            :key="client.rang"
                            class="flex items-center justify-between p-3 hover:bg-gray-50 rounded-lg transition-colors"
                        >
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex items-center justify-center w-8 h-8 rounded-full font-bold text-white text-sm"
                                    :class="getMedalClass(client.rang)"
                                >
                                    {{ client.rang }}
                                </span>
                                <div>
                                    <p class="font-medium text-gray-800">{{ client.client }}</p>
                                    <p class="text-xs text-gray-500">{{ client.nombre_ventes }} vente(s)</p>
                                </div>
                            </div>
                            <p class="font-semibold text-green-600">
                                {{ formatMontantCourt(client.total_ca) }}
                            </p>
                        </div>
                        <div v-if="topClients.length === 0" class="text-center py-8 text-gray-500">
                            <p>Aucun client pour le moment</p>
                        </div>
                    </div>
                </div>

                <!-- Documents Récents -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                        📋 Documents Récents
                    </h2>
                    <div class="space-y-2 max-h-96 overflow-y-auto pr-2">
                        <div
                            v-for="document in proformas.slice(0, 10)"
                            :key="document.id"
                            @click="ouvrirDetailDocument(document)"
                            class="flex items-center justify-between p-3 hover:bg-gray-50 rounded-lg transition-colors border-l-4 cursor-pointer"
                            :class="getDocumentStatusBorder(document.statut)"
                        >
                            <div class="flex-1">
                                <div class="flex items-center gap-2">
                                    <p class="font-medium text-gray-800 text-sm">{{ document.code_facture }}</p>
                                    <span
                                        class="text-xs px-2 py-0.5 rounded-full font-semibold"
                                        :class="getStatusBadge(document.statut)"
                                    >
                                        {{ getStatusLabel(document.statut) }}
                                    </span>
                                    <span
                                        class="text-xs px-2 py-0.5 rounded-full bg-gray-100 text-gray-700"
                                        :title="'Type: ' + document.type_document"
                                    >
                                        {{ getTypeDocumentLabel(document.type_document) }}
                                    </span>
                                    <span
                                        v-if="document.provenance_proforma"
                                        class="text-xs px-2 py-0.5 rounded-full bg-blue-100 text-blue-700 font-semibold"
                                        :title="'Transformé depuis le proforma ' + (document.proforma_code || '')"
                                    >
                                        🔄 Depuis Proforma
                                    </span>
                                </div>
                                <p class="text-xs text-gray-600 mt-1">{{ document.client }}</p>
                                <div class="flex items-center gap-2 mt-1">
                                    <p class="text-xs text-gray-500">{{ document.date_facture }}</p>
                                    <span
                                        v-if="document.provenance_proforma && document.proforma_code"
                                        class="text-xs text-blue-600 font-medium"
                                    >
                                        Depuis {{ document.proforma_code }}
                                    </span>
                                    <span
                                        class="text-xs font-semibold"
                                        :class="document.converti === 'Oui' ? 'text-green-600' : 'text-gray-500'"
                                    >
                                        {{ document.converti === 'Oui' ? '✓ Converti' : '○ Non converti' }}
                                    </span>
                                </div>
                            </div>
                            <p class="font-semibold text-gray-900 ml-4">
                                {{ formatMontantCourt(document.total_ttc) }}
                            </p>
                        </div>
                        <div v-if="proformas.length === 0" class="text-center py-8 text-gray-500">
                            <p>Aucun document pour le moment</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Détail du Document -->
        <div
            v-if="documentSelectionne"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
            @click.self="fermerDetailDocument"
        >
            <div class="bg-white rounded-lg shadow-2xl max-w-4xl w-full mx-4 max-h-[90vh] overflow-y-auto">
                <!-- Header du Modal -->
                <div class="sticky top-0 bg-gradient-to-r from-green-500 to-orange-500 text-white p-6 flex justify-between items-center">
                    <div>
                        <h2 class="text-2xl font-bold">{{ documentDetail ? getTypeDocumentLabel(documentDetail.type_document) : (documentSelectionne ? getTypeDocumentLabel(documentSelectionne.type_document) : 'Document') }}</h2>
                        <p class="text-sm opacity-90 mt-1">{{ documentDetail ? documentDetail.code_facture : (documentSelectionne ? documentSelectionne.code_facture : '') }}</p>
                    </div>
                    <button
                        @click="fermerDetailDocument"
                        class="text-white hover:bg-white hover:bg-opacity-20 rounded-full p-2 transition-colors"
                    >
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <!-- Contenu du Modal -->
                <div class="p-6">
                    <!-- Chargement des détails -->
                    <div v-if="chargementDetail" class="text-center py-12">
                        <div class="inline-block h-12 w-12 animate-spin rounded-full border-4 border-solid border-green-600 border-r-transparent"></div>
                        <p class="mt-4 text-gray-600">Chargement des détails...</p>
                    </div>

                    <!-- Détails du document -->
                    <div v-else-if="documentDetail" class="space-y-6">
                        <!-- Informations Principales -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-gray-50 rounded-lg p-4">
                                <h3 class="text-sm font-semibold text-gray-700 mb-3">Informations Générales</h3>
                                <div class="space-y-2 text-sm">
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Code :</span>
                                        <span class="font-semibold">{{ documentDetail.code_facture }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Type :</span>
                                        <span class="font-semibold">{{ getTypeDocumentLabel(documentDetail.type_document) }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Date :</span>
                                        <span class="font-semibold">{{ documentDetail.date_facture }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Statut :</span>
                                        <span
                                            class="px-2 py-1 rounded-full text-xs font-semibold"
                                            :class="getStatusBadge(documentDetail.statut)"
                                        >
                                            {{ getStatusLabel(documentDetail.statut) }}
                                        </span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Converti :</span>
                                        <span :class="documentDetail.converti ? 'text-green-600 font-semibold' : 'text-gray-500'">
                                            {{ documentDetail.converti ? '✓ Oui' : '○ Non' }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-gray-50 rounded-lg p-4">
                                <h3 class="text-sm font-semibold text-gray-700 mb-3">Client & Acheteur</h3>
                                <div class="space-y-2 text-sm">
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Client (Entreprise) :</span>
                                        <span class="font-semibold">{{ documentDetail.client?.nom || documentDetail.client_detail || 'N/A' }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Acheteur (Personne) :</span>
                                        <span class="font-semibold">{{ documentDetail.acheteur || 'N/A' }}</span>
                                    </div>
                                    <div v-if="documentDetail.agence" class="flex justify-between">
                                        <span class="text-gray-600">Agence :</span>
                                        <span class="font-semibold">{{ documentDetail.agence.libelle || documentDetail.agence.nom }}</span>
                                    </div>
                                    <div v-if="documentDetail.commercial" class="flex justify-between">
                                        <span class="text-gray-600">Commercial :</span>
                                        <span class="font-semibold">{{ documentDetail.commercial.nom }} {{ documentDetail.commercial.prenom }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Montants -->
                        <div class="bg-gradient-to-r from-green-50 to-blue-50 rounded-lg p-4 border-2 border-green-200">
                            <h3 class="text-sm font-semibold text-gray-700 mb-3">Montants</h3>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                                <div>
                                    <p class="text-gray-600">Montant HT</p>
                                    <p class="text-lg font-bold text-gray-900">{{ formatMontant(documentDetail.montant_ht || documentDetail.total_ht) }}</p>
                                </div>
                                <div>
                                    <p class="text-gray-600">TVA</p>
                                    <p class="text-lg font-bold text-blue-600">{{ formatMontant(documentDetail.montant_tva) }}</p>
                                </div>
                                <div>
                                    <p class="text-gray-600">Précompte</p>
                                    <p class="text-lg font-bold text-orange-600">{{ formatMontant(documentDetail.montant_precompte) }}</p>
                                </div>
                                <div class="col-span-2 md:col-span-1">
                                    <p class="text-gray-600">Total TTC</p>
                                    <p class="text-2xl font-bold text-green-600">{{ formatMontant(documentDetail.montant_ttc || documentDetail.total_ttc) }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Lignes du Document -->
                        <div v-if="documentDetail.lignes && documentDetail.lignes.length > 0" class="bg-gray-50 rounded-lg p-4">
                            <h3 class="text-sm font-semibold text-gray-700 mb-3">Articles ({{ documentDetail.lignes.length }})</h3>
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead class="bg-gray-200">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Article</th>
                                            <th class="px-3 py-2 text-right">Qté</th>
                                            <th class="px-3 py-2 text-right">P.U. HT</th>
                                            <th class="px-3 py-2 text-right">Total HT</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="ligne in documentDetail.lignes" :key="ligne.id" class="border-b">
                                            <td class="px-3 py-2">{{ ligne.designation || ligne.article?.designation }}</td>
                                            <td class="px-3 py-2 text-right">{{ ligne.quantite }}</td>
                                            <td class="px-3 py-2 text-right">{{ formatMontantCourt(ligne.prix_vente_ht) }}</td>
                                            <td class="px-3 py-2 text-right font-semibold">{{ formatMontantCourt(ligne.quantite * ligne.prix_vente_ht) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="flex gap-3 pt-4 border-t">
                            <button
                                @click="exporterPDF(documentDetail)"
                                class="flex-1 bg-gradient-to-r from-red-500 to-red-600 text-white px-6 py-3 rounded-lg font-semibold hover:from-red-600 hover:to-red-700 transition-all shadow-md flex items-center justify-center gap-2"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                </svg>
                                Exporter en PDF
                            </button>
                            <button
                                @click="fermerDetailDocument"
                                class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg font-semibold hover:bg-gray-300 transition-colors"
                            >
                                Fermer
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue';
import { Chart, registerables } from 'chart.js';

// Enregistrer tous les composants Chart.js
Chart.register(...registerables);
import axiosInstance from '@/lib/axios';
import { getDownloadUrl } from '@/utils/url';

// État de chargement
const loading = ref(true);
const error = ref(null);

// Données du tableau de bord
const commercial = ref(null);
const statistiques = ref({
    total_documents: 0,
    documents_mois: 0,
    documents_valides: 0,
    documents_confirmes: 0,
    documents_en_attente: 0,
    ca_mois: 0,
    ca_annuel: 0,
    nombre_clients: 0,
    taux_conversion: 0,
    documents_convertis: 0,
});
const proformas = ref([]);
const factures = ref([]);
const commissions = ref({
    taux_commission_base: 0,
    taux_commission_supplementaire: 0,
    taux_commission_totale: 0,
    ca_mois: 0,
    commission_base: 0,
    commission_supplementaire: 0,
    commission_totale: 0,
});
const objectifs = ref({
    objectif_mensuel: 0,
    objectif_annuel: 0,
    ca_mois: 0,
    ca_annuel: 0,
    realisation_mensuelle: 0,
    realisation_annuelle: 0,
    reste_objectif_mensuel: 0,
    reste_objectif_annuel: 0,
});
const topClients = ref([]);
const graphique = ref([]);

// Références pour les graphiques Chart.js
const evolutionCAChart = ref(null);
const documentsChart = ref(null);
const topClientsChart = ref(null);

// Modal détails document
const documentSelectionne = ref(null);
const documentDetail = ref(null);
const chargementDetail = ref(false);

// Charger les données du tableau de bord
const chargerDonnees = async () => {
    loading.value = true;
    error.value = null;

    try {
        const response = await axiosInstance.get('/api/dashboard-commercial');

        commercial.value = response.data.commercial;
        statistiques.value = response.data.statistiques;
        proformas.value = response.data.proformas;
        factures.value = response.data.factures;
        commissions.value = response.data.commissions;
        objectifs.value = response.data.objectifs;
        topClients.value = response.data.topClients;
        graphique.value = response.data.graphique;

        loading.value = false;

        // Créer les graphiques après le chargement
        setTimeout(() => {
            creerGraphiqueEvolutionCA();
            creerGraphiqueDocuments();
            creerGraphiqueTopClients();
        }, 100);
    } catch (err) {
        console.error('Erreur lors du chargement des données:', err);
        error.value = err.response?.data?.error || 'Impossible de charger les données du tableau de bord';
        loading.value = false;
    }
};

// Formater un montant en FCFA
const formatMontant = (montant) => {
    return new Intl.NumberFormat('fr-FR', {
        style: 'decimal',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(montant || 0) + ' FCFA';
};

// Formater un montant de manière courte (K pour milliers, M pour millions)
const formatMontantCourt = (montant) => {
    if (!montant) return '0 FCFA';

    if (montant >= 1000000) {
        return (montant / 1000000).toFixed(1) + 'M FCFA';
    } else if (montant >= 1000) {
        return (montant / 1000).toFixed(0) + 'K FCFA';
    }
    return montant.toFixed(0) + ' FCFA';
};

// Obtenir la couleur de la barre de progression
const getProgressBarColor = (percentage) => {
    if (percentage >= 100) return 'bg-green-500';
    if (percentage >= 75) return 'bg-blue-500';
    if (percentage >= 50) return 'bg-yellow-500';
    return 'bg-orange-500';
};

// Obtenir la couleur du pourcentage
const getPercentageColor = (percentage) => {
    if (percentage >= 100) return 'text-green-600';
    if (percentage >= 75) return 'text-blue-600';
    if (percentage >= 50) return 'text-yellow-600';
    return 'text-orange-600';
};

// Obtenir la classe de médaille pour le classement
const getMedalClass = (rang) => {
    if (rang === 1) return 'bg-yellow-500';
    if (rang === 2) return 'bg-gray-400';
    if (rang === 3) return 'bg-orange-600';
    return 'bg-blue-500';
};

// Obtenir la bordure selon le statut du document
const getDocumentStatusBorder = (statut) => {
    if (statut === 'validée') return 'border-green-500';
    if (statut === 'en_attente') return 'border-orange-400';
    if (statut === 'annulée') return 'border-red-400';
    return 'border-gray-300';
};

// Obtenir le label du type de document
const getTypeDocumentLabel = (typeDocument) => {
    const labels = {
        'proforma': '📄 Proforma',
        'facture': '💰 Facture',
        'bon_livraison': '📦 BL',
        'bon_commande': '📋 Bon de Commande',
        'avoir': '↩️ Avoir',
    };
    return labels[typeDocument] || typeDocument;
};

// Obtenir le label formaté du statut
const getStatusLabel = (statut) => {
    const labels = {
        'en_attente': 'En attente',
        'confirme': 'Confirmé',
        'valide': 'Validé',
        'validee': 'Validé',
        'validée': 'Validé',
        'annule': 'Annulé',
        'annulee': 'Annulé',
        'annulée': 'Annulé',
        'brouillon': 'Brouillon',
    };
    return labels[statut] || statut;
};

// Obtenir le badge de statut
const getStatusBadge = (statut) => {
    const badges = {
        'en_attente': 'bg-yellow-100 text-yellow-800',
        'confirme': 'bg-purple-100 text-purple-800',
        'valide': 'bg-green-100 text-green-800',
        'validee': 'bg-green-100 text-green-800',
        'validée': 'bg-green-100 text-green-800',
        'annule': 'bg-red-100 text-red-800',
        'annulee': 'bg-red-100 text-red-800',
        'annulée': 'bg-red-100 text-red-800',
        'brouillon': 'bg-gray-100 text-gray-800',
    };
    return badges[statut] || 'bg-gray-100 text-gray-800';
};

// Calculer la hauteur des barres du graphique
const getBarHeight = (ca) => {
    if (!graphique.value || graphique.value.length === 0) return 0;

    const maxCA = Math.max(...graphique.value.map(item => item.ca || 0));
    if (maxCA === 0) return 0;

    const maxHeight = 200; // hauteur maximale en pixels
    return (ca / maxCA) * maxHeight;
};

// Ouvrir le détail d'un document
const ouvrirDetailDocument = async (document) => {
    documentSelectionne.value = document;
    chargementDetail.value = true;
    documentDetail.value = null;

    try {
        // Charger les détails complets du document depuis l'API du dashboard commercial
        // Inclure le type de document pour faciliter la recherche
        const typeParam = document.type_document ? `?type=${document.type_document}` : '';
        const response = await axiosInstance.get(`/api/dashboard-commercial/document/${document.id}${typeParam}`);
        documentDetail.value = response.data;
    } catch (err) {
        console.error('Erreur lors du chargement des détails:', err);
        // En cas d'erreur, utiliser les données déjà disponibles
        documentDetail.value = document;
    } finally {
        chargementDetail.value = false;
    }
};

// Fermer le modal
const fermerDetailDocument = () => {
    documentSelectionne.value = null;
    documentDetail.value = null;
};

// Exporter le document en PDF
const exporterPDF = async (doc) => {
    try {
        if (!doc || !doc.id) {
            alert('❌ Document invalide');
            return;
        }

        // Déterminer la route selon le type de document
        let pdfUrl = '';
        let filename = '';
        const typeDoc = doc.type_document || doc.type;
        const codeDoc = doc.code_facture || doc.code_proforma || doc.code_bon_commande || 'document';

        switch (typeDoc) {
            case 'proforma':
                pdfUrl = getDownloadUrl(`/proforma/${doc.id}/imprimer`);
                filename = `${codeDoc}.pdf`;
                break;
            case 'bon_commande':
                pdfUrl = getDownloadUrl(`/api/bons-commande/${doc.id}/pdf`);
                filename = `${codeDoc}.pdf`;
                break;
            case 'facture':
            case 'facture_vente_direct':
                pdfUrl = getDownloadUrl(`/api/factures-vente-direct/${doc.id}/pdf`);
                filename = `${codeDoc}.pdf`;
                break;
            case 'avoir':
                pdfUrl = getDownloadUrl(`/api/avoirs/${doc.id}/pdf`);
                filename = `${codeDoc}.pdf`;
                break;
            case 'bon_livraison':
            case 'bordereau_livraison':
                pdfUrl = getDownloadUrl(`/api/bordereaux/${doc.id}/pdf`);
                filename = `${codeDoc}.pdf`;
                break;
            default:
                // Par défaut, essayer facture vente directe
                pdfUrl = getDownloadUrl(`/api/factures-vente-direct/${doc.id}/pdf`);
                filename = `${codeDoc}.pdf`;
        }

        // Faire une requête pour vérifier le type de contenu avant d'ouvrir
        const response = await fetch(pdfUrl, {
            method: 'GET',
            headers: {
                'Accept': 'application/pdf, application/json'
            }
        });

        // Vérifier le type de contenu
        const contentType = response.headers.get('content-type') || '';

        if (!response.ok || contentType.includes('application/json')) {
            // C'est une erreur JSON
            const errorData = await response.json().catch(() => ({}));
            throw new Error(errorData.error || errorData.message || `Erreur serveur (${response.status})`);
        }

        if (contentType.includes('application/pdf')) {
            // C'est un PDF valide, l'ouvrir
            window.open(pdfUrl, '_blank');
        } else {
            // Type de contenu inattendu
            throw new Error('Réponse serveur inattendue');
        }
    } catch (err) {
        console.error('Erreur lors de l\'export PDF:', err);
        alert(`❌ Erreur lors de l'export PDF: ${err.message || 'Erreur serveur'}\n\nVérifiez les logs du serveur pour plus de détails.`);
    }
};

// Créer le graphique d'évolution du CA sur 12 mois
function creerGraphiqueEvolutionCA() {
    if (!evolutionCAChart.value) return;

    const ctx = evolutionCAChart.value.getContext('2d');
    if (!ctx) return;

    const donnees = graphique.value || [];

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: donnees.map(item => item.mois),
            datasets: [
                {
                    label: 'Factures',
                    data: donnees.map(item => item.ca),
                    borderColor: '#22c55e',
                    backgroundColor: 'rgba(34, 197, 94, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'CA: ' + formatMontant(context.parsed.y) + ' FCFA';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return formatMontantCourt(value);
                        }
                    }
                }
            }
        }
    });
}

// Créer le graphique de répartition des documents
function creerGraphiqueDocuments() {
    if (!documentsChart.value) return;

    const ctx = documentsChart.value.getContext('2d');
    if (!ctx) return;

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Validés', 'En Attente', 'Brouillons'],
            datasets: [{
                data: [
                    statistiques.value.documents_valides || 0,
                    statistiques.value.documents_en_attente || 0,
                    (statistiques.value.total_documents || 0) - (statistiques.value.documents_valides || 0) - (statistiques.value.documents_en_attente || 0)
                ],
                backgroundColor: [
                    '#22c55e', // green
                    '#fbbf24', // yellow
                    '#fb923c'  // orange
                ],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 15,
                        font: {
                            size: 12
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });
}

// Créer le graphique du top clients
function creerGraphiqueTopClients() {
    if (!topClientsChart.value) return;

    const ctx = topClientsChart.value.getContext('2d');
    if (!ctx) return;

    const clients = topClients.value.slice(0, 10);

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: clients.map(c => c.client.length > 20 ? c.client.substring(0, 20) + '...' : c.client),
            datasets: [{
                label: 'CA (FCFA)',
                data: clients.map(c => c.total_ca),
                backgroundColor: [
                    '#fbbf24', // gold
                    '#d1d5db', // silver
                    '#ea580c', // bronze
                    '#8b5cf6', // purple
                    '#3b82f6', // blue
                    '#06b6d4', // cyan
                    '#10b981', // emerald
                    '#84cc16', // lime
                    '#f59e0b', // amber
                    '#ec4899'  // pink
                ],
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'CA: ' + formatMontant(context.parsed.x) + ' FCFA';
                        }
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return formatMontantCourt(value);
                        }
                    }
                }
            }
        }
    });
}

// Charger les données au montage du composant
onMounted(() => {
    chargerDonnees();
});
</script>

<style scoped>
/* Style de la barre de défilement */
.overflow-y-auto::-webkit-scrollbar {
    width: 8px;
}

.overflow-y-auto::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 4px;
}

.overflow-y-auto::-webkit-scrollbar-thumb {
    background: #94a3b8;
    border-radius: 4px;
}

.overflow-y-auto::-webkit-scrollbar-thumb:hover {
    background: #64748b;
}
</style>
