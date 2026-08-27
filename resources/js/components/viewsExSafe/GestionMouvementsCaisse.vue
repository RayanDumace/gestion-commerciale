<template>
    <div class="min-h-screen bg-gradient-to-br from-gray-50 via-blue-50 to-gray-100 p-6">
        <div class="max-w-7xl mx-auto">
            <!-- En-tête avec gradient -->
            <div class="bg-gradient-to-r from-blue-600 to-blue-800 rounded-2xl shadow-xl p-8 mb-8 text-white">
                <h1 class="text-4xl font-bold mb-2">🏦 Gestion Mouvements Caisse</h1>
                <p class="text-blue-100 text-lg">Suivi et validation des opérations de caisse</p>
            </div>

            <!-- Statistiques en cartes (masquées pour les caissiers simples) -->
            <div v-if="canViewGlobalStats" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-green-500 hover:shadow-xl transition-shadow duration-300">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-600 text-sm font-medium mb-1">💰 Encaissements</p>
                            <p class="text-3xl font-bold text-green-600">{{ stats.total_entrees_format || '0 FCFA' }}</p>
                            <p class="text-xs text-gray-500 mt-2">{{ stats.nombre_entrees || 0 }} opérations</p>
                        </div>
                        <div class="bg-green-100 p-3 rounded-full">
                            <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-red-500 hover:shadow-xl transition-shadow duration-300">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-600 text-sm font-medium mb-1">💸 Décaissements</p>
                            <p class="text-3xl font-bold text-red-600">{{ stats.total_decaissements_format || '0 FCFA' }}</p>
                            <p class="text-xs text-gray-500 mt-2">{{ stats.nombre_decaissements || 0 }} opérations</p>
                        </div>
                        <div class="bg-red-100 p-3 rounded-full">
                            <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-orange-500 hover:shadow-xl transition-shadow duration-300">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-600 text-sm font-medium mb-1">🛒 Avances</p>
                            <p class="text-3xl font-bold text-orange-600">{{ stats.total_avances_format || '0 FCFA' }}</p>
                            <p class="text-xs text-gray-500 mt-2">{{ stats.nombre_avances || 0 }} opérations</p>
                        </div>
                        <div class="bg-orange-100 p-3 rounded-full">
                            <svg class="w-8 h-8 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-purple-500 hover:shadow-xl transition-shadow duration-300">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-600 text-sm font-medium mb-1">🔄 Transferts</p>
                            <p class="text-3xl font-bold text-purple-600">{{ stats.total_transferts_format || '0 FCFA' }}</p>
                            <p class="text-xs text-gray-500 mt-2">{{ stats.nombre_transferts || 0 }} opérations</p>
                        </div>
                        <div class="bg-purple-100 p-3 rounded-full">
                            <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Onglets modernes -->
            <div class="bg-white rounded-xl shadow-lg mb-6 p-2">
                <div class="flex space-x-2">
                    <button @click="ongletActif = 'consultation'"
                        :class="ongletActif === 'consultation'
                            ? 'bg-gradient-to-r from-blue-600 to-blue-700 text-white shadow-md'
                            : 'text-gray-600 hover:bg-gray-100'"
                        class="flex-1 px-6 py-3 rounded-lg font-semibold transition-all duration-200 flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        Consultation
                    </button>
                    <button @click="ongletActif = 'validation'"
                        :class="ongletActif === 'validation'
                            ? 'bg-gradient-to-r from-blue-600 to-blue-700 text-white shadow-md'
                            : 'text-gray-600 hover:bg-gray-100'"
                        class="flex-1 px-6 py-3 rounded-lg font-semibold transition-all duration-200 flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        Validation
                        <span v-if="stats.en_attente > 0" class="bg-red-500 text-white text-xs px-2 py-1 rounded-full">
                            {{ stats.en_attente }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- Contenu de l'onglet Consultation -->
            <div v-if="ongletActif === 'consultation'" class="space-y-6">
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="bg-blue-100 p-2 rounded-lg">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-800">Recherche & Filtres</h3>
                    </div>

                    <!-- Filtres améliorés -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                        <!-- Recherche textuelle -->
                        <div class="md:col-span-2 lg:col-span-3">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">🔍 Recherche (Référence, Description, Document)</label>
                            <input 
                                type="text" 
                                v-model="filtres.recherche"
                                placeholder="Tapez pour rechercher par référence, description ou document..."
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                                @input="debounceRecherche"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">📅 Date début</label>
                            <input type="date" v-model="filtres.date_debut"
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" />
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">📅 Date fin</label>
                            <input type="date" v-model="filtres.date_fin"
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" />
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">🏦 Caisse</label>
                            <select v-model="filtres.caisse_id"
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                                <option value="">Toutes les caisses</option>
                                <option v-for="caisse in caisses" :key="caisse.id" :value="caisse.id">
                                    {{ caisse.nom }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">👨‍💼 Caissier</label>
                            <select v-model="filtres.caissier_id"
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                                <option value="">Tous les caissiers</option>
                                <option v-for="caissier in caissiers" :key="caissier.id" :value="caissier.id">
                                    {{ caissier.nom_complet }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">💳 Type</label>
                            <select v-model="filtres.type_mouvement"
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                                <option value="">Tous les types</option>
                                <option value="encaissement">💰 Encaissement</option>
                                <option value="decaissement">💸 Décaissement</option>
                                <option value="avance">🛒 Avance</option>
                                <option value="transfert">🔄 Transfert</option>
                                <option value="entree">📥 Entrée (ancien)</option>
                                <option value="sortie">📤 Sortie (ancien)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">📊 Statut</label>
                            <select v-model="filtres.statut"
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                                <option value="">Tous les statuts</option>
                                <option value="valide">✅ Validé</option>
                                <option value="en_attente">⏳ En attente</option>
                                <option value="annule">❌ Annulé</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">💰 Montant minimum (FCFA)</label>
                            <input 
                                type="number" 
                                v-model.number="filtres.montant_min"
                                placeholder="0"
                                min="0"
                                step="0.01"
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" />
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">💰 Montant maximum (FCFA)</label>
                            <input 
                                type="number" 
                                v-model.number="filtres.montant_max"
                                placeholder="Aucune limite"
                                min="0"
                                step="0.01"
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" />
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex justify-end items-center pt-4 border-t border-gray-200">
                        <div class="flex space-x-3">
                            <button @click="exporterMouvements('pdf')"
                                class="bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 text-white px-4 py-3 rounded-lg font-semibold shadow-md hover:shadow-lg transition-all duration-200 flex items-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                </svg>
                                PDF
                            </button>
                            <button @click="exporterMouvements('excel')"
                                class="bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white px-4 py-3 rounded-lg font-semibold shadow-md hover:shadow-lg transition-all duration-200 flex items-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                Excel
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Tableau des mouvements amélioré -->
                <!-- Statistiques des résultats filtrés -->
                <div v-if="mouvements.length > 0" class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
                    <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl p-4 border border-green-200">
                        <div class="text-xs font-semibold text-green-700 mb-1">💰 Encaissements</div>
                        <div class="text-xl font-bold text-green-800">{{ statsFiltrees.total_encaissements_format }}</div>
                        <div class="text-xs text-green-600 mt-1">{{ statsFiltrees.nombre_encaissements }} opération(s)</div>
                    </div>
                    <div class="bg-gradient-to-br from-red-50 to-red-100 rounded-xl p-4 border border-red-200">
                        <div class="text-xs font-semibold text-red-700 mb-1">💸 Décaissements</div>
                        <div class="text-xl font-bold text-red-800">{{ statsFiltrees.total_decaissements_format }}</div>
                        <div class="text-xs text-red-600 mt-1">{{ statsFiltrees.nombre_decaissements }} opération(s)</div>
                    </div>
                    <div class="bg-gradient-to-br from-orange-50 to-orange-100 rounded-xl p-4 border border-orange-200">
                        <div class="text-xs font-semibold text-orange-700 mb-1">🛒 Avances</div>
                        <div class="text-xl font-bold text-orange-800">{{ statsFiltrees.total_avances_format }}</div>
                        <div class="text-xs text-orange-600 mt-1">{{ statsFiltrees.nombre_avances }} opération(s)</div>
                    </div>
                    <div class="bg-gradient-to-br from-purple-50 to-purple-100 rounded-xl p-4 border border-purple-200">
                        <div class="text-xs font-semibold text-purple-700 mb-1">🔄 Transferts</div>
                        <div class="text-xl font-bold text-purple-800">{{ statsFiltrees.total_transferts_format }}</div>
                        <div class="text-xs text-purple-600 mt-1">{{ statsFiltrees.nombre_transferts }} opération(s)</div>
                    </div>
                    <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl p-4 border border-blue-200">
                        <template v-if="filtres.caisse_id && soldeCaisseSelectionnee !== null">
                            <div class="text-xs font-semibold text-blue-700 mb-1">🏦 Solde actuel (caisse)</div>
                            <div class="text-xl font-bold text-indigo-800">{{ formatMontant(soldeCaisseSelectionnee) }}</div>
                            <div class="text-xs text-blue-600 mt-1">Identique à la clôture journalière</div>
                            <div class="text-xs text-gray-500 mt-0.5">Variation (période) : {{ statsFiltrees.solde_net_format }}</div>
                        </template>
                        <template v-else>
                            <div class="text-xs font-semibold text-blue-700 mb-1">📊 Variation (période)</div>
                            <div class="text-xl font-bold" :class="statsFiltrees.solde_net >= 0 ? 'text-green-800' : 'text-red-800'">
                                {{ statsFiltrees.solde_net_format }}
                            </div>
                            <div class="text-xs text-blue-600 mt-1">Solde net des mouvements filtrés</div>
                        </template>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                    <div class="p-6 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xl font-bold text-gray-800">📋 Liste des mouvements</h3>
                            <span class="text-sm text-gray-600 bg-gray-100 px-3 py-1 rounded-full">
                                {{ mouvements.length }} résultat(s)
                            </span>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Date & Heure</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Référence</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Type</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Caisse</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Caissier</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Document</th>
                                    <th class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">Montant</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Statut</th>
                                    <th class="px-6 py-4 text-center text-xs font-bold text-gray-700 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="mouvement in mouvements" :key="mouvement.id"
                                    class="hover:bg-blue-50 transition-colors duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">{{ mouvement.date }}</div>
                                        <div class="text-xs text-gray-500">{{ mouvement.heure }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-mono text-blue-600">{{ mouvement.reference }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span :class="getTypeClass(mouvement.type)"
                                            class="px-3 py-1 text-xs font-semibold rounded-full">
                                            {{ getTypeLabel(mouvement.type) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ mouvement.caisse }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ mouvement.caissier }}</td>
                                    <td class="px-6 py-4">
                                        <div v-if="mouvement.document" class="text-xs font-mono text-purple-600 bg-purple-50 px-2 py-1 rounded inline-block" :title="mouvement.document">
                                            {{ mouvement.document }}
                                        </div>
                                        <span v-else class="text-xs text-gray-400">-</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right">
                                        <span class="text-sm font-bold" :class="getMontantClass(mouvement.type)">
                                            {{ mouvement.montant }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span :class="getStatutClass(mouvement.statut)"
                                            class="px-3 py-1 text-xs font-semibold rounded-full">
                                            {{ getStatutLabel(mouvement.statut) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <button @click="voirDetails(mouvement)"
                                                class="text-blue-600 hover:text-blue-800 hover:bg-blue-50 p-2 rounded-lg transition-all duration-200"
                                                title="Voir détails">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                </svg>
                                            </button>
                                            <!-- Bouton Modifier (seulement si le mouvement est en attente) -->
                                            <button 
                                                v-if="mouvement.statut === 'en_attente' || mouvement.statut === 'En attente'"
                                                @click="ouvrirModalModification(mouvement)"
                                                class="text-purple-600 hover:text-purple-800 hover:bg-purple-50 p-2 rounded-lg transition-all duration-200"
                                                title="Modifier">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                            </button>
                                            <!-- Bouton Imprimer reçu (pour encaissements et décaissements validés) -->
                                            <button 
                                                v-if="((mouvement.type === 'encaissement' || mouvement.type === 'Encaissement' || mouvement.type === 'entree' || mouvement.type === 'Entrée') || (mouvement.type === 'decaissement' || mouvement.type === 'Décaissement' || mouvement.type === 'Decaissement' || mouvement.type === 'sortie' || mouvement.type === 'Sortie')) && (mouvement.statut === 'valide' || mouvement.statut === 'Validé')"
                                                @click="imprimerRecu(mouvement)"
                                                class="text-blue-600 hover:text-blue-800 hover:bg-blue-50 p-2 rounded-lg transition-all duration-200"
                                                title="Imprimer le reçu">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                                </svg>
                                            </button>
                                            <!-- Bouton Valider (si en attente) -->
                                            <button 
                                                v-if="mouvement.statut === 'en_attente' || mouvement.statut === 'En attente'"
                                                @click="ouvrirModalValidation(mouvement, 'valide')"
                                                class="text-green-600 hover:text-green-800 hover:bg-green-50 p-2 rounded-lg transition-all duration-200"
                                                title="Valider">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                </svg>
                                            </button>
                                            <!-- Bouton Rejeter (si en attente) -->
                                            <button 
                                                v-if="mouvement.statut === 'en_attente' || mouvement.statut === 'En attente'"
                                                @click="ouvrirModalValidation(mouvement, 'rejete')"
                                                class="text-orange-600 hover:text-orange-800 hover:bg-orange-50 p-2 rounded-lg transition-all duration-200"
                                                title="Rejeter">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="mouvements.length === 0">
                                    <td colspan="10" class="px-6 py-12 text-center">
                                        <div class="flex flex-col items-center justify-center text-gray-400">
                                            <svg class="w-16 h-16 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                                            </svg>
                                            <p class="text-lg font-semibold">Aucun mouvement trouvé</p>
                                            <p class="text-sm mt-1">Essayez de modifier vos filtres de recherche</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Contenu de l'onglet Validation -->
            <div v-if="ongletActif === 'validation'" class="space-y-6">
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="bg-yellow-100 p-2 rounded-lg">
                            <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-800">Validation des Mouvements</h3>
                    </div>

                    <!-- Statistiques de validation -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                        <div class="bg-yellow-50 p-4 rounded-lg border-l-4 border-yellow-400">
                            <div class="text-2xl font-bold text-yellow-600">{{ stats.en_attente || 0 }}</div>
                            <div class="text-sm text-yellow-700 font-medium">⏳ En attente</div>
                        </div>
                        <div class="bg-green-50 p-4 rounded-lg border-l-4 border-green-400">
                            <div class="text-2xl font-bold text-green-600">{{ stats.valides || 0 }}</div>
                            <div class="text-sm text-green-700 font-medium">✅ Validés</div>
                        </div>
                        <div class="bg-red-50 p-4 rounded-lg border-l-4 border-red-400">
                            <div class="text-2xl font-bold text-red-600">{{ stats.rejetes || 0 }}</div>
                            <div class="text-sm text-red-700 font-medium">❌ Rejetés</div>
                        </div>
                        <div class="bg-blue-50 p-4 rounded-lg border-l-4 border-blue-400">
                            <div class="text-2xl font-bold text-blue-600">{{ stats.total || 0 }}</div>
                            <div class="text-sm text-blue-700 font-medium">📊 Total</div>
                        </div>
                    </div>

                    <!-- Mouvements en attente -->
                    <div class="space-y-4">
                        <h4 class="text-lg font-semibold text-gray-700 flex items-center gap-2">
                            <span class="bg-yellow-100 px-3 py-1 rounded-full text-yellow-700 text-sm">
                                {{ mouvementsEnAttente.length }}
                            </span>
                            Mouvements en attente de validation
                        </h4>

                        <div v-for="mouvement in mouvementsEnAttente" :key="mouvement.id"
                            class="border-2 border-gray-200 rounded-xl p-5 hover:border-blue-300 hover:shadow-md transition-all duration-200">
                            <div class="flex justify-between items-start">
                                <div class="flex-1">
                                    <div class="flex items-center gap-3 mb-3">
                                        <span :class="getTypeClass(mouvement.type)"
                                            class="px-3 py-1 text-xs font-semibold rounded-full">
                                            {{ getTypeLabel(mouvement.type) }}
                                        </span>
                                        <span class="text-sm text-gray-500 flex items-center gap-1">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                            </svg>
                                            {{ mouvement.date }} à {{ mouvement.heure }}
                                        </span>
                                        <span v-if="mouvement.reference" class="text-xs font-mono text-blue-600 bg-blue-50 px-2 py-1 rounded">
                                            {{ mouvement.reference }}
                                        </span>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-3">
                                        <div>
                                            <span class="text-xs text-gray-500 font-medium">Description:</span>
                                            <p class="font-semibold text-gray-900">{{ mouvement.description || mouvement.libelle }}</p>
                                        </div>
                                        <div>
                                            <span class="text-xs text-gray-500 font-medium">Caissier:</span>
                                            <p class="font-semibold text-gray-900">{{ mouvement.caissier }}</p>
                                        </div>
                                        <div>
                                            <span class="text-xs text-gray-500 font-medium">Montant:</span>
                                            <p class="text-xl font-bold" :class="getMontantClass(mouvement.type)">
                                                {{ mouvement.montant }}
                                            </p>
                                        </div>
                                        <div v-if="mouvement.document">
                                            <span class="text-xs text-gray-500 font-medium">Document:</span>
                                            <p class="font-mono text-sm text-purple-600">{{ mouvement.document }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex flex-col gap-2 ml-4">
                                    <button @click="ouvrirModalModification(mouvement)"
                                        class="bg-gradient-to-r from-purple-500 to-purple-600 hover:from-purple-600 hover:to-purple-700 text-white px-4 py-2 rounded-lg text-sm font-semibold shadow-md hover:shadow-lg transition-all duration-200 flex items-center gap-2 whitespace-nowrap">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                        Modifier
                                    </button>
                                    <button @click="ouvrirModalValidation(mouvement, 'valide')"
                                        class="bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white px-4 py-2 rounded-lg text-sm font-semibold shadow-md hover:shadow-lg transition-all duration-200 flex items-center gap-2 whitespace-nowrap">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        Valider
                                    </button>
                                    <button @click="ouvrirModalValidation(mouvement, 'rejete')"
                                        class="bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 text-white px-4 py-2 rounded-lg text-sm font-semibold shadow-md hover:shadow-lg transition-all duration-200 flex items-center gap-2 whitespace-nowrap">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                        Rejeter
                                    </button>
                                    <button @click="voirDetails(mouvement)"
                                        class="bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white px-4 py-2 rounded-lg text-sm font-semibold shadow-md hover:shadow-lg transition-all duration-200 flex items-center gap-2 whitespace-nowrap">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                        Détails
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div v-if="mouvementsEnAttente.length === 0" class="text-center py-16">
                            <div class="flex flex-col items-center justify-center text-gray-400">
                                <div class="bg-green-100 p-6 rounded-full mb-4">
                                    <svg class="w-16 h-16 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                                <p class="text-xl font-bold text-gray-600 mb-2">Aucun mouvement en attente</p>
                                <p class="text-sm text-gray-500">Tous les mouvements ont été traités ✨</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Détails du Mouvement -->
            <transition name="modal-fade">
                <div v-if="showDetailsModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm" @click.self="fermerDetailsModal">
                    <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-2xl mx-4">
                        <!-- Header du modal -->
                        <div class="rounded-t-xl bg-gradient-to-r from-blue-600 to-blue-700 p-6 text-white sticky top-0 z-10">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-2xl font-bold flex items-center gap-2">
                                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                        </svg>
                                        Détails du Mouvement
                                    </h3>
                                    <p class="mt-1 text-blue-100 font-mono">{{ mouvementSelectionne?.reference }}</p>
                                </div>
                                <button @click="fermerDetailsModal" class="text-white hover:bg-white/20 rounded-full p-2 transition-all duration-200">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Contenu du modal -->
                        <div class="space-y-6 p-6" v-if="mouvementSelectionne">
                            <!-- Informations générales -->
                            <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl p-6 border border-blue-200">
                                <h4 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    Informations Générales
                                </h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="bg-white rounded-lg p-4 border border-blue-100">
                                        <p class="text-xs text-gray-500 font-medium mb-1">📅 Date</p>
                                        <p class="font-semibold text-gray-900">{{ mouvementSelectionne.date }}</p>
                                    </div>
                                    <div class="bg-white rounded-lg p-4 border border-blue-100">
                                        <p class="text-xs text-gray-500 font-medium mb-1">🕐 Heure</p>
                                        <p class="font-semibold text-gray-900">{{ mouvementSelectionne.heure }}</p>
                                    </div>
                                    <div class="bg-white rounded-lg p-4 border border-blue-100">
                                        <p class="text-xs text-gray-500 font-medium mb-1">🔖 Référence</p>
                                        <p class="font-mono text-sm text-blue-600 font-semibold">{{ mouvementSelectionne.reference }}</p>
                                    </div>
                                    <div class="bg-white rounded-lg p-4 border border-blue-100">
                                        <p class="text-xs text-gray-500 font-medium mb-1">📊 Statut</p>
                                        <span :class="getStatutClass(mouvementSelectionne.statut)"
                                            class="inline-block px-3 py-1 text-xs font-semibold rounded-full">
                                            {{ getStatutLabel(mouvementSelectionne.statut) }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Détails de l'opération -->
                            <div class="bg-gradient-to-br from-green-50 to-emerald-50 rounded-xl p-6 border border-green-200">
                                <h4 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                                    <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    Détails de l'Opération
                                </h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="bg-white rounded-lg p-4 border border-green-100">
                                        <p class="text-xs text-gray-500 font-medium mb-1">💳 Type de Mouvement</p>
                                        <span :class="getTypeClass(mouvementSelectionne.type)"
                                            class="inline-block px-3 py-1 text-sm font-semibold rounded-full">
                                            {{ getTypeLabel(mouvementSelectionne.type) }}
                                        </span>
                                    </div>
                                    <div class="bg-white rounded-lg p-4 border border-green-100">
                                        <p class="text-xs text-gray-500 font-medium mb-1">💰 Montant</p>
                                        <p class="text-2xl font-bold" :class="getMontantClass(mouvementSelectionne.type)">
                                            {{ mouvementSelectionne.montant }}
                                        </p>
                                    </div>
                                    <div class="bg-white rounded-lg p-4 border border-green-100">
                                        <p class="text-xs text-gray-500 font-medium mb-1">🏦 Caisse</p>
                                        <p class="font-semibold text-gray-900">{{ mouvementSelectionne.caisse }}</p>
                                    </div>
                                    <div class="bg-white rounded-lg p-4 border border-green-100">
                                        <p class="text-xs text-gray-500 font-medium mb-1">👨‍💼 Caissier</p>
                                        <p class="font-semibold text-gray-900">{{ mouvementSelectionne.caissier }}</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Informations complémentaires -->
                            <div class="bg-gradient-to-br from-purple-50 to-pink-50 rounded-xl p-6 border border-purple-200">
                                <h4 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                                    <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                    Informations Complémentaires
                                </h4>
                                <div class="space-y-4">
                                    <div class="bg-white rounded-lg p-4 border border-purple-100">
                                        <p class="text-xs text-gray-500 font-medium mb-2">📝 Description</p>
                                        <p class="text-gray-900">{{ mouvementSelectionne.description || 'Aucune description' }}</p>
                                    </div>
                                    <div v-if="mouvementSelectionne.document" class="bg-white rounded-lg p-4 border border-purple-100">
                                        <p class="text-xs text-gray-500 font-medium mb-2">📄 Document Référencé</p>
                                        <p class="font-mono text-sm text-purple-600 bg-purple-50 inline-block px-3 py-1 rounded">
                                            {{ mouvementSelectionne.document }}
                                        </p>
                                    </div>
                                    <div v-if="mouvementSelectionne.motif" class="bg-white rounded-lg p-4 border border-purple-100">
                                        <p class="text-xs text-gray-500 font-medium mb-2">🎯 Motif</p>
                                        <p class="text-gray-900">{{ mouvementSelectionne.motif }}</p>
                                    </div>
                                    <div v-if="mouvementSelectionne.modified_by || mouvementSelectionne.modified_at" class="bg-white rounded-lg p-4 border border-purple-100">
                                        <p class="text-xs text-gray-500 font-medium mb-2">✏️ Informations de Modification</p>
                                        <p v-if="mouvementSelectionne.modified_by" class="text-gray-900">
                                            <span class="font-semibold">Modifié par:</span> {{ mouvementSelectionne.modified_by }}
                                        </p>
                                        <p v-if="mouvementSelectionne.modified_at" class="text-gray-900 mt-1">
                                            <span class="font-semibold">Le:</span> {{ mouvementSelectionne.modified_at }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Caisse de destination (pour les transferts) -->
                            <div v-if="mouvementSelectionne.type === 'transfert' || mouvementSelectionne.type === 'Transfert'" 
                                class="bg-gradient-to-br from-orange-50 to-amber-50 rounded-xl p-6 border border-orange-200">
                                <h4 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                                    <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                                    </svg>
                                    Informations de Transfert
                                </h4>
                                <div class="bg-white rounded-lg p-4 border border-orange-100">
                                    <p class="text-xs text-gray-500 font-medium mb-2">🏦 Caisse de Destination</p>
                                    <p class="font-semibold text-gray-900">{{ mouvementSelectionne.caisse_destination || 'Non spécifiée' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Footer du modal -->
                        <div class="border-t border-gray-200 bg-gray-50 p-6 rounded-b-xl sticky bottom-0">
                            <div class="flex justify-between items-center gap-4">
                                <button @click="fermerDetailsModal"
                                    class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg font-semibold shadow-md hover:shadow-lg transition-all duration-200 flex items-center gap-2">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                    Fermer
                                </button>
                                <div class="flex gap-3">
                                    <!-- Boutons d'action selon le statut -->
                                    <button 
                                        v-if="mouvementSelectionne && (mouvementSelectionne.statut === 'en_attente' || mouvementSelectionne.statut === 'En attente')"
                                        @click="ouvrirModalValidation(mouvementSelectionne, 'valide'); fermerDetailsModal()"
                                        class="bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white px-6 py-3 rounded-lg font-semibold shadow-md hover:shadow-lg transition-all duration-200 flex items-center gap-2">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        ✅ Valider
                                    </button>
                                    <button 
                                        v-if="mouvementSelectionne && (mouvementSelectionne.statut === 'en_attente' || mouvementSelectionne.statut === 'En attente')"
                                        @click="ouvrirModalValidation(mouvementSelectionne, 'rejete'); fermerDetailsModal()"
                                        class="bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white px-6 py-3 rounded-lg font-semibold shadow-md hover:shadow-lg transition-all duration-200 flex items-center gap-2">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                        ❌ Rejeter
                                    </button>
                                    <button 
                                        v-if="mouvementSelectionne && ((mouvementSelectionne.type === 'encaissement' || mouvementSelectionne.type === 'Encaissement' || mouvementSelectionne.type === 'entree' || mouvementSelectionne.type === 'Entrée') || (mouvementSelectionne.type === 'decaissement' || mouvementSelectionne.type === 'Décaissement' || mouvementSelectionne.type === 'Decaissement' || mouvementSelectionne.type === 'sortie' || mouvementSelectionne.type === 'Sortie'))"
                                        @click="imprimerRecu(mouvementSelectionne)"
                                        class="bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white px-6 py-3 rounded-lg font-semibold shadow-md hover:shadow-lg transition-all duration-200 flex items-center gap-2">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                        </svg>
                                        📄 Imprimer le reçu
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </transition>

            <!-- Modal de Confirmation de Validation -->
            <transition name="modal-fade">
                <div v-if="showValidationModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm" @click.self="fermerModalValidation">
                    <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-2xl mx-4">
                        <!-- Header du modal -->
                        <div :class="statutValidation === 'valide' ? 'bg-gradient-to-r from-green-600 to-green-700' : 'bg-gradient-to-r from-red-600 to-red-700'" class="rounded-t-xl p-6 text-white sticky top-0 z-10">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-2xl font-bold flex items-center gap-2">
                                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        {{ statutValidation === 'valide' ? 'Confirmer la Validation' : 'Confirmer le Rejet' }}
                                    </h3>
                                    <p class="mt-1 text-white/90">Veuillez vérifier les informations avant de confirmer</p>
                                </div>
                                <button @click="fermerModalValidation" class="text-white hover:bg-white/20 rounded-full p-2 transition-all duration-200">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Contenu du modal -->
                        <div class="space-y-6 p-6" v-if="mouvementAValider">
                            <!-- Récapitulatif -->
                            <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl p-6 border border-blue-200">
                                <h4 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                                    📋 Récapitulatif du Mouvement
                                </h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="bg-white rounded-lg p-4 border border-blue-100">
                                        <p class="text-xs text-gray-500 font-medium mb-1">🔖 Référence</p>
                                        <p class="font-mono text-sm text-blue-600 font-semibold">{{ mouvementAValider.reference }}</p>
                                    </div>
                                    <div class="bg-white rounded-lg p-4 border border-blue-100">
                                        <p class="text-xs text-gray-500 font-medium mb-1">💳 Type</p>
                                        <span :class="getTypeClass(mouvementAValider.type)" class="inline-block px-3 py-1 text-sm font-semibold rounded-full">
                                            {{ getTypeLabel(mouvementAValider.type) }}
                                        </span>
                                    </div>
                                    <div class="bg-white rounded-lg p-4 border border-blue-100">
                                        <p class="text-xs text-gray-500 font-medium mb-1">💰 Montant</p>
                                        <p class="text-2xl font-bold" :class="getMontantClass(mouvementAValider.type)">
                                            {{ mouvementAValider.montant }}
                                        </p>
                                    </div>
                                    <div class="bg-white rounded-lg p-4 border border-blue-100">
                                        <p class="text-xs text-gray-500 font-medium mb-1">🏦 Caisse</p>
                                        <p class="font-semibold text-gray-900">{{ mouvementAValider.caisse }}</p>
                                    </div>
                                    <div class="bg-white rounded-lg p-4 border border-blue-100">
                                        <p class="text-xs text-gray-500 font-medium mb-1">👨‍💼 Caissier</p>
                                        <p class="font-semibold text-gray-900">{{ mouvementAValider.caissier }}</p>
                                    </div>
                                    <div class="bg-white rounded-lg p-4 border border-blue-100">
                                        <p class="text-xs text-gray-500 font-medium mb-1">📅 Date</p>
                                        <p class="font-semibold text-gray-900">{{ mouvementAValider.date }} à {{ mouvementAValider.heure }}</p>
                                    </div>
                                </div>
                                <div v-if="mouvementAValider.description" class="mt-4 bg-white rounded-lg p-4 border border-blue-100">
                                    <p class="text-xs text-gray-500 font-medium mb-2">📝 Description</p>
                                    <p class="text-gray-900">{{ mouvementAValider.description }}</p>
                                </div>
                            </div>

                            <!-- Avertissement pour décaissement -->
                            <div v-if="statutValidation === 'valide' && (mouvementAValider.type === 'decaissement' || mouvementAValider.type === 'Décaissement' || mouvementAValider.type === 'sortie' || mouvementAValider.type === 'Sortie' || mouvementAValider.type === 'avance' || mouvementAValider.type === 'Avance')" 
                                class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-lg">
                                <div class="flex items-start">
                                    <svg class="w-6 h-6 text-yellow-600 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                    </svg>
                                    <div>
                                        <p class="font-semibold text-yellow-800">⚠️ Attention</p>
                                        <p class="text-sm text-yellow-700 mt-1">La validation de ce décaissement réduira le solde de la caisse. Assurez-vous que le solde est suffisant.</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Motif de rejet (obligatoire) -->
                            <div v-if="statutValidation === 'rejete'">
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    💬 Motif de rejet <span class="text-red-500 font-bold">* (OBLIGATOIRE)</span>
                                </label>
                                <textarea 
                                    v-model.trim="motifRejet"
                                    rows="4"
                                    placeholder="Ex: Erreur de saisie, Mouvement dupliqué, Solde insuffisant, Demande du client..."
                                    required
                                    @input="() => {}"
                                    :class="[
                                        'w-full px-4 py-3 border-2 rounded-lg focus:ring-2 transition',
                                        motifRejetValide
                                            ? 'border-green-300 focus:ring-green-500 focus:border-green-500' 
                                            : 'border-red-300 focus:ring-red-500 focus:border-red-500'
                                    ]"
                                ></textarea>
                                <div v-if="!motifRejetValide" class="mt-2 flex items-center gap-2 text-red-600 text-sm">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                    </svg>
                                    <span class="font-semibold">⚠️ Le motif de rejet est obligatoire</span>
                                </div>
                                <p class="mt-2 text-xs text-gray-500">Ce motif sera enregistré pour traçabilité</p>
                            </div>
                        </div>

                        <!-- Footer du modal -->
                        <div class="border-t border-gray-200 bg-gray-50 p-6 rounded-b-xl sticky bottom-0">
                            <div class="flex justify-end gap-4">
                                <button @click="fermerModalValidation"
                                    class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg font-semibold shadow-md hover:shadow-lg transition-all duration-200 flex items-center gap-2">
                                    ❌ Annuler
                                </button>
                                <button @click="confirmerValidation"
                                    :disabled="statutValidation === 'rejete' && !motifRejetValide"
                                    :class="statutValidation === 'valide' ? 'bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700' : 'bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700'"
                                    class="text-white px-6 py-3 rounded-lg font-semibold shadow-md hover:shadow-lg transition-all duration-200 flex items-center gap-2 disabled:from-gray-400 disabled:to-gray-500 disabled:cursor-not-allowed disabled:opacity-50">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    <span v-if="statutValidation === 'rejete' && !motifRejetValide">⚠️ Motif requis</span>
                                    <span v-else>{{ statutValidation === 'valide' ? '✅ Confirmer la Validation' : '❌ Confirmer le Rejet' }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </transition>

            <!-- Modal de Modification -->
            <transition name="modal-fade">
                <div v-if="showModificationModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm" @click.self="fermerModalModification">
                    <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-2xl mx-4">
                        <!-- Header du modal -->
                        <div class="rounded-t-xl bg-gradient-to-r from-purple-600 to-purple-700 p-6 text-white sticky top-0 z-10">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-2xl font-bold flex items-center gap-2">
                                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                        Modifier le Mouvement
                                    </h3>
                                    <p class="mt-1 text-purple-100 font-mono" v-if="mouvementAModifier">{{ mouvementAModifier.reference }}</p>
                                </div>
                                <button @click="fermerModalModification" class="text-white hover:bg-white/20 rounded-full p-2 transition-all duration-200">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Contenu du modal -->
                        <div class="space-y-6 p-6" v-if="mouvementAModifier">
                            <!-- Formulaire de modification -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">🏦 Caisse <span class="text-red-500">*</span></label>
                                    <select v-model="formulaireModification.caisse_id"
                                        class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition">
                                        <option value="">Sélectionner une caisse</option>
                                        <option v-for="caisse in caisses" :key="caisse.id" :value="caisse.id">
                                            {{ caisse.nom }}
                                        </option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">💳 Type de Mouvement <span class="text-red-500">*</span></label>
                                    <select v-model="formulaireModification.type_mouvement"
                                        class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition">
                                        <option value="">Sélectionner un type</option>
                                        <option value="encaissement">💰 Encaissement</option>
                                        <option value="decaissement">💸 Décaissement</option>
                                        <option value="avance">🛒 Avance</option>
                                        <option value="transfert">🔄 Transfert</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">💰 Montant (FCFA) <span class="text-red-500">*</span></label>
                                    <input 
                                        type="number" 
                                        v-model.number="formulaireModification.montant"
                                        min="0"
                                        step="0.01"
                                        class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition" />
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">👨‍💼 Caissier <span class="text-red-500">*</span></label>
                                    <select v-model="formulaireModification.caissier_id"
                                        class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition">
                                        <option value="">Sélectionner un caissier</option>
                                        <option v-for="caissier in caissiers" :key="caissier.id" :value="caissier.id">
                                            {{ caissier.nom_complet }}
                                        </option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">📅 Date d'opération <span class="text-red-500">*</span></label>
                                    <input 
                                        type="date" 
                                        v-model="formulaireModification.date_operation"
                                        class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition" />
                                </div>

                                <div v-if="formulaireModification.type_mouvement === 'transfert'">
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">🏦 Caisse de Destination <span class="text-red-500">*</span></label>
                                    <select v-model="formulaireModification.caisse_destination_id"
                                        class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition">
                                        <option value="">Sélectionner une caisse</option>
                                        <option v-for="caisse in caissesFiltreesDestination" :key="caisse.id" :value="caisse.id">
                                            {{ caisse.nom }}
                                        </option>
                                    </select>
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">📝 Description</label>
                                    <textarea 
                                        v-model="formulaireModification.description"
                                        rows="3"
                                        class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition"></textarea>
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">📄 Document Référencé</label>
                                    <input 
                                        type="text" 
                                        v-model="formulaireModification.document"
                                        placeholder="Référence du document (ex: FACT-2025-001)"
                                        class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition" />
                                </div>
                            </div>

                            <!-- Avertissement -->
                            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-lg">
                                <div class="flex items-start">
                                    <svg class="w-6 h-6 text-yellow-600 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                    </svg>
                                    <div>
                                        <p class="font-semibold text-yellow-800">⚠️ Attention</p>
                                        <p class="text-sm text-yellow-700 mt-1">Seuls les mouvements en attente peuvent être modifiés. Une fois validé ou rejeté, un mouvement ne peut plus être modifié. Assurez-vous que les informations sont correctes avant de valider.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Footer du modal -->
                        <div class="border-t border-gray-200 bg-gray-50 p-6 rounded-b-xl sticky bottom-0">
                            <div class="flex justify-end gap-4">
                                <button @click="fermerModalModification"
                                    class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg font-semibold shadow-md hover:shadow-lg transition-all duration-200 flex items-center gap-2">
                                    ❌ Annuler
                                </button>
                                <button @click="sauvegarderModification"
                                    :disabled="enCoursModification"
                                    class="bg-gradient-to-r from-purple-500 to-purple-600 hover:from-purple-600 hover:to-purple-700 text-white px-6 py-3 rounded-lg font-semibold shadow-md hover:shadow-lg transition-all duration-200 flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                                    <svg v-if="!enCoursModification" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    <svg v-else class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                    </svg>
                                    <span>{{ enCoursModification ? 'Modification en cours...' : '✅ Enregistrer les modifications' }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </transition>


            <!-- Notification Toast -->
            <transition name="slide-fade">
                <div v-if="notification.visible"
                    :class="notification.type === 'success' ? 'bg-green-500' : 'bg-red-500'"
                    class="fixed bottom-6 right-6 text-white px-6 py-4 rounded-lg shadow-2xl flex items-center gap-3 max-w-md z-50">
                    <svg v-if="notification.type === 'success'" class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <svg v-else class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div class="flex-1 font-semibold">{{ notification.message }}</div>
                    <button @click="notification.visible = false" class="flex-shrink-0 hover:opacity-75 transition-opacity">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </transition>
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted, watch, computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import axiosInstance from '@/lib/axios'
import { getDownloadUrl } from '@/utils/url'
import { usePermissions } from '@/composables/usePermissions'

// Récupérer les informations de l'utilisateur connecté
const page = usePage()
const currentUser = computed(() => page.props.auth?.user as any)

// Utiliser le composable de permissions pour vérifier les rôles
const { hasRole, isSuperAdmin } = usePermissions()

// Vérifier si l'utilisateur est un caissier
const isCurrentUserCaissier = computed(() => {
    return currentUser.value?.authenticatable_type === 'App\\Models\\Caissier'
})

// Vérifier si l'utilisateur est un superviseur caissier
const isSuperviseurCaissier = computed(() => {
    return hasRole('superviseur_caissier')
})

// Vérifier si l'utilisateur peut voir les statistiques globales
// Seuls les superviseurs caissiers et super admins peuvent les voir
const canViewGlobalStats = computed(() => {
    return isSuperAdmin.value || isSuperviseurCaissier.value
})

// État réactif
const ongletActif = ref('consultation')

// Données
const caissiers = ref([])
const caisses = ref([])
const mouvements = ref([])
const mouvementsEnAttente = ref([])
/** Solde actuel (solde_calcule) de la caisse sélectionnée, depuis GET /caisses/actives */
const soldeCaisseSelectionnee = ref<number | null>(null)

// Modal de détails
const showDetailsModal = ref(false)
const mouvementSelectionne = ref(null)

// Modal de confirmation de validation
const showValidationModal = ref(false)
const mouvementAValider = ref(null)
const statutValidation = ref('valide')
const motifRejet = ref('')

// Computed pour vérifier si le motif de rejet est valide
const motifRejetValide = computed(() => {
    if (!motifRejet.value) return false
    const trimmed = String(motifRejet.value).trim()
    return trimmed.length > 0
})

// Computed pour filtrer les caisses de destination (exclure la caisse source)
const caissesFiltreesDestination = computed(() => {
    return caisses.value.filter((caisse: any) => caisse.id != formulaireModification.caisse_id)
})

// Modal de modification
const showModificationModal = ref(false)
const mouvementAModifier = ref(null)
const formulaireModification = reactive({
    caisse_id: '',
    type_mouvement: '',
    montant: '',
    description: '',
    caissier_id: '',
    date_operation: '',
    caisse_destination_id: '',
    document: ''
})
const enCoursModification = ref(false)


// Filtres
const filtres = reactive({
    recherche: '',
    date_debut: '',
    date_fin: '',
    caisse_id: '',
    caissier_id: '',
    type_mouvement: '',
    statut: '',
    montant_min: '',
    montant_max: ''
})

// Debounce pour la recherche textuelle
let rechercheTimeout: ReturnType<typeof setTimeout> | null = null
const debounceRecherche = () => {
    if (rechercheTimeout) {
        clearTimeout(rechercheTimeout)
    }
    rechercheTimeout = setTimeout(() => {
        rechercherMouvements()
    }, 500)
}

// Statistiques globales
const stats = reactive({
    en_attente: 0,
    valides: 0,
    rejetes: 0,
    total: 0,
    total_encaissements: 0,
    total_decaissements: 0,
    total_avances: 0,
    total_transferts: 0,
    total_encaissements_format: '0 FCFA',
    total_decaissements_format: '0 FCFA',
    total_avances_format: '0 FCFA',
    total_transferts_format: '0 FCFA',
    nombre_encaissements: 0,
    nombre_decaissements: 0,
    nombre_avances: 0,
    nombre_transferts: 0
})

// Statistiques des résultats filtrés (computed)
const statsFiltrees = computed(() => {
    // Fusionner 'entree' avec 'encaissement' et 'sortie' avec 'decaissement'
    const encaissements = mouvements.value.filter((m: any) => 
        (m.type === 'encaissement' || m.type === 'Encaissement' || m.type === 'entree' || m.type === 'Entrée')
    )
    const decaissements = mouvements.value.filter((m: any) => 
        (m.type === 'decaissement' || m.type === 'Décaissement' || m.type === 'sortie' || m.type === 'Sortie')
    )
    const avances = mouvements.value.filter((m: any) => m.type === 'avance' || m.type === 'Avance')
    const transferts = mouvements.value.filter((m: any) => m.type === 'transfert' || m.type === 'Transfert')
    
    // Pour les montants : seulement les mouvements validés (exclure rejetés et annulés)
    // Pour les nombres : tous les mouvements (pour l'affichage)
    const encaissementsValides = encaissements.filter((m: any) => 
        m.statut === 'valide' || m.statut === 'Validé' || m.statut === 'Valide'
    )
    const decaissementsValides = decaissements.filter((m: any) => 
        m.statut === 'valide' || m.statut === 'Validé' || m.statut === 'Valide'
    )
    const avancesValides = avances.filter((m: any) => 
        m.statut === 'valide' || m.statut === 'Validé' || m.statut === 'Valide'
    )
    const transfertsValides = transferts.filter((m: any) => 
        m.statut === 'valide' || m.statut === 'Validé' || m.statut === 'Valide'
    )
    
    const totalEncaissements = encaissementsValides.reduce((sum: number, m: any) => sum + parseFloat(m.montant_brut || 0), 0)
    const totalDecaissements = decaissementsValides.reduce((sum: number, m: any) => sum + parseFloat(m.montant_brut || 0), 0)
    const totalAvances = avancesValides.reduce((sum: number, m: any) => sum + parseFloat(m.montant_brut || 0), 0)
    const totalTransfertsValides = transfertsValides.reduce((sum: number, m: any) => sum + parseFloat(m.montant_brut || 0), 0)
    // Quand une caisse est filtrée, les transferts dans la liste sont émis (caisse source) : on les soustrait du solde
    const variationMouvements = totalEncaissements - totalDecaissements - totalAvances - totalTransfertsValides

    return {
        nombre_encaissements: encaissements.length,
        nombre_decaissements: decaissements.length,
        nombre_avances: avances.length,
        nombre_transferts: transferts.length,
        total_encaissements: totalEncaissements,
        total_decaissements: totalDecaissements,
        total_avances: totalAvances,
        total_transferts: totalTransfertsValides,
        total_encaissements_format: formatMontant(totalEncaissements),
        total_decaissements_format: formatMontant(totalDecaissements),
        total_avances_format: formatMontant(totalAvances),
        total_transferts_format: formatMontant(totalTransfertsValides),
        solde_net: variationMouvements,
        solde_net_format: formatMontant(variationMouvements)
    }
})

const formatMontant = (montant: number) => {
    return new Intl.NumberFormat('fr-FR', {
        style: 'decimal',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(montant).replace(/\s/g, ' ') + ' FCFA'
}

// Notification
const notification = ref({ visible: false, message: '', type: 'success' })

// Méthodes utilitaires
const getTypeClass = (type: string) => {
    const typeMap: Record<string, string> = {
        'encaissement': 'bg-green-100 text-green-800 border border-green-200',
        'decaissement': 'bg-red-100 text-red-800 border border-red-200',
        'avance': 'bg-orange-100 text-orange-800 border border-orange-200',
        'transfert': 'bg-purple-100 text-purple-800 border border-purple-200',
        'entree': 'bg-green-100 text-green-800 border border-green-200',  // Même style que encaissement
        'sortie': 'bg-red-100 text-red-800 border border-red-200',  // Même style que décaissement
        'Entrée': 'bg-green-100 text-green-800 border border-green-200',
        'Sortie': 'bg-red-100 text-red-800 border border-red-200',
        'Transfert': 'bg-purple-100 text-purple-800 border border-purple-200',
    }
    return typeMap[type] || 'bg-gray-100 text-gray-800 border border-gray-200'
}

const getTypeLabel = (type: string) => {
    const labels: Record<string, string> = {
        'encaissement': '💰 Encaissement',
        'decaissement': '💸 Décaissement',
        'avance': '🛒 Avance',
        'transfert': '🔄 Transfert',
        'entree': '💰 Encaissement',  // Fusionné avec encaissement
        'sortie': '💸 Décaissement',  // Fusionné avec décaissement
        'Entrée': '💰 Encaissement',
        'Sortie': '💸 Décaissement',
        'Transfert': '🔄 Transfert',
    }
    return labels[type] || type
}

const getMontantClass = (type: string) => {
    if (['encaissement', 'entree', 'Entrée'].includes(type)) {
        return 'text-green-600'
    } else if (['decaissement', 'avance', 'sortie', 'Sortie'].includes(type)) {
        return 'text-red-600'
    }
    return 'text-purple-600'
}

const getStatutClass = (statut: string) => {
    const statutMap: Record<string, string> = {
        'Validé': 'bg-green-100 text-green-800 border border-green-200',
        'valide': 'bg-green-100 text-green-800 border border-green-200',
        'En attente': 'bg-yellow-100 text-yellow-800 border border-yellow-200',
        'en_attente': 'bg-yellow-100 text-yellow-800 border border-yellow-200',
        'Rejeté': 'bg-red-100 text-red-800 border border-red-200',
        'rejete': 'bg-red-100 text-red-800 border border-red-200',
        'Annulé': 'bg-gray-100 text-gray-800 border border-gray-200',
        'annule': 'bg-gray-100 text-gray-800 border border-gray-200',
    }
    return statutMap[statut] || 'bg-gray-100 text-gray-800 border border-gray-200'
}

const getStatutLabel = (statut: string) => {
    const labels: Record<string, string> = {
        'Validé': '✅ Validé',
        'valide': '✅ Validé',
        'En attente': '⏳ En attente',
        'en_attente': '⏳ En attente',
        'Rejeté': '❌ Rejeté',
        'rejete': '❌ Rejeté',
        'Annulé': '🚫 Annulé',
        'annule': '🚫 Annulé',
    }
    return labels[statut] || statut
}

const afficherNotification = (message: string, type: 'success' | 'error' = 'success') => {
    notification.value = { visible: true, message, type }
    setTimeout(() => {
        notification.value.visible = false
    }, 5000)
}

// Méthodes principales
const rechercherMouvements = async () => {
    try {
        // Construire les paramètres en excluant les valeurs vides et en gérant la recherche textuelle
        const params: any = {}
        
        if (filtres.date_debut) params.date_debut = filtres.date_debut
        if (filtres.date_fin) params.date_fin = filtres.date_fin
        if (filtres.caisse_id) params.caisse_id = filtres.caisse_id
        if (filtres.caissier_id) params.caissier_id = filtres.caissier_id
        if (filtres.type_mouvement) params.type_mouvement = filtres.type_mouvement
        if (filtres.statut) params.statut = filtres.statut
        
        const response = await axiosInstance.get('/mouvements-caisse', { params })
        let resultats = response.data
        
        // Filtrer côté client pour la recherche textuelle et les montants
        if (filtres.recherche) {
            const rechercheLower = filtres.recherche.toLowerCase()
            resultats = resultats.filter((m: any) => 
                (m.reference && m.reference.toLowerCase().includes(rechercheLower)) ||
                (m.description && m.description.toLowerCase().includes(rechercheLower)) ||
                (m.document && m.document.toLowerCase().includes(rechercheLower))
            )
        }
        
        // Filtrer par montant min/max
        if (filtres.montant_min) {
            resultats = resultats.filter((m: any) => parseFloat(m.montant_brut || 0) >= parseFloat(filtres.montant_min))
        }
        if (filtres.montant_max) {
            resultats = resultats.filter((m: any) => parseFloat(m.montant_brut || 0) <= parseFloat(filtres.montant_max))
        }
        
        mouvements.value = resultats
    } catch (error) {
        console.error('Erreur lors de la recherche:', error)
        afficherNotification('Erreur lors de la recherche des mouvements', 'error')
    }
}

// Imprimer le reçu d'encaissement ou de décaissement
const imprimerRecu = (mouvement: any) => {
    if (!mouvement || !mouvement.id) {
        afficherNotification('Mouvement invalide', 'error')
        return
    }
    
    // Vérifier que c'est un encaissement ou un décaissement
    const typeEncaissement = ['encaissement', 'Encaissement', 'entree', 'Entrée']
    const typeDecaissement = ['decaissement', 'Décaissement', 'Decaissement', 'sortie', 'Sortie']
    const typeValide = typeEncaissement.includes(mouvement.type) || typeDecaissement.includes(mouvement.type)
    
    if (!typeValide) {
        afficherNotification('Seuls les encaissements et décaissements peuvent être imprimés', 'error')
        return
    }
    
    try {
        // Ouvrir le PDF dans un nouvel onglet en utilisant getDownloadUrl pour le chemin correct
        const url = getDownloadUrl(`/mouvements-caisse/${mouvement.id}/recu/pdf`)
        window.open(url, '_blank')
        afficherNotification('Génération du reçu en cours...', 'success')
    } catch (error) {
        console.error('Erreur lors de l\'impression:', error)
        afficherNotification('Erreur lors de l\'impression du reçu', 'error')
    }
}

const exporterMouvements = async (format: string) => {
    try {
        afficherNotification(`Export ${format.toUpperCase()} en cours...`, 'success')
        
        // Construire les paramètres de requête avec les filtres actuels
        const params = new URLSearchParams()
        
        if (filtres.recherche) params.append('recherche', filtres.recherche)
        if (filtres.date_debut) params.append('date_debut', filtres.date_debut)
        if (filtres.date_fin) params.append('date_fin', filtres.date_fin)
        if (filtres.caisse_id) params.append('caisse_id', filtres.caisse_id)
        if (filtres.caissier_id) params.append('caissier_id', filtres.caissier_id)
        if (filtres.type_mouvement) params.append('type_mouvement', filtres.type_mouvement)
        if (filtres.statut) params.append('statut', filtres.statut)
        if (filtres.montant_min) params.append('montant_min', filtres.montant_min)
        if (filtres.montant_max) params.append('montant_max', filtres.montant_max)
        
        // Construire l'URL avec getDownloadUrl
        const url = getDownloadUrl(`/mouvements-caisse/export/${format}?${params.toString()}`)
        
        // Pour PDF, ouvrir dans un nouvel onglet
        if (format === 'pdf') {
            window.open(url, '_blank')
        } else {
            // Pour Excel/CSV, créer un lien de téléchargement
            const link = document.createElement('a')
            link.href = url
            link.download = `mouvements_caisse_${new Date().toISOString().split('T')[0]}.${format === 'excel' ? 'csv' : format}`
            document.body.appendChild(link)
            link.click()
            document.body.removeChild(link)
        }
        
        afficherNotification(`Export ${format.toUpperCase()} lancé avec succès`, 'success')
    } catch (error) {
        console.error('Erreur lors de l\'export:', error)
        afficherNotification('Erreur lors de l\'export', 'error')
    }
}

// Ouvrir modal de validation
const ouvrirModalValidation = (mouvement: any, statut: string) => {
    mouvementAValider.value = mouvement
    statutValidation.value = statut
    motifRejet.value = '' // Réinitialiser le motif à chaque ouverture
    showValidationModal.value = true
}

// Fermer modal de validation
const fermerModalValidation = () => {
    showValidationModal.value = false
    mouvementAValider.value = null
    statutValidation.value = 'valide'
    motifRejet.value = ''
}

// Confirmer la validation
const confirmerValidation = async () => {
    if (!mouvementAValider.value) return
    
    // Vérifier que le motif est fourni pour un rejet
    if (statutValidation.value === 'rejete' && !motifRejetValide.value) {
        afficherNotification('Veuillez indiquer le motif de rejet', 'error')
        return
    }
    
    try {
        const data: any = { 
            statut: statutValidation.value 
        }
        
        // Ajouter le motif si c'est un rejet
        if (statutValidation.value === 'rejete' && motifRejet.value) {
            data.motif = motifRejet.value
        }
        
        const response = await axiosInstance.post(`/mouvements-caisse/${mouvementAValider.value.id}/valider`, data)
        const action = statutValidation.value === 'valide' ? 'validé' : 'rejeté'
        afficherNotification(response.data?.message || `Mouvement ${action} avec succès!`, 'success')
        fermerModalValidation()
        await Promise.all([
            rechercherMouvements(),
            chargerMouvementsEnAttente(),
            chargerStatistiques()
        ])
    } catch (error: any) {
        console.error('Erreur lors de la validation:', error)
        const message = error.response?.data?.message || 'Erreur lors de la validation du mouvement'
        afficherNotification(message, 'error')
    }
}



// Ouvrir modal de modification
const ouvrirModalModification = (mouvement: any) => {
    mouvementAModifier.value = mouvement
    // Remplir le formulaire avec les données actuelles
    formulaireModification.caisse_id = mouvement.caisse_id || ''
    formulaireModification.type_mouvement = mouvement.type || mouvement.type_mouvement || ''
    formulaireModification.montant = mouvement.montant_brut || mouvement.montant || ''
    formulaireModification.description = mouvement.description || ''
    formulaireModification.caissier_id = mouvement.caissier_id || ''
    
    // Formater la date pour l'input date
    if (mouvement.date_operation) {
        const date = new Date(mouvement.date_operation)
        formulaireModification.date_operation = date.toISOString().split('T')[0]
    } else if (mouvement.date) {
        const dateParts = mouvement.date.split('/')
        if (dateParts.length === 3) {
            formulaireModification.date_operation = `${dateParts[2]}-${dateParts[1]}-${dateParts[0]}`
        }
    }
    
    formulaireModification.caisse_destination_id = mouvement.caisse_destination_id || ''
    formulaireModification.document = mouvement.document || ''
    showModificationModal.value = true
}

// Fermer modal de modification
const fermerModalModification = () => {
    showModificationModal.value = false
    mouvementAModifier.value = null
    // Réinitialiser le formulaire
    Object.assign(formulaireModification, {
        caisse_id: '',
        type_mouvement: '',
        montant: '',
        description: '',
        caissier_id: '',
        date_operation: '',
        caisse_destination_id: '',
        document: ''
    })
}

// Sauvegarder les modifications
const sauvegarderModification = async () => {
    if (!mouvementAModifier.value) return
    
    enCoursModification.value = true
    
    try {
        // Préparer les données à envoyer (seulement les champs modifiés)
        const data: any = {}
        
        if (formulaireModification.caisse_id) data.caisse_id = formulaireModification.caisse_id
        if (formulaireModification.type_mouvement) data.type_mouvement = formulaireModification.type_mouvement
        if (formulaireModification.montant) data.montant = parseFloat(formulaireModification.montant)
        if (formulaireModification.description !== undefined) data.description = formulaireModification.description
        if (formulaireModification.caissier_id) data.caissier_id = formulaireModification.caissier_id
        if (formulaireModification.date_operation) {
            // Convertir la date au format datetime
            const dateTime = new Date(formulaireModification.date_operation)
            data.date_operation = dateTime.toISOString()
        }
        if (formulaireModification.caisse_destination_id !== undefined) {
            data.caisse_destination_id = formulaireModification.caisse_destination_id || null
        }
        if (formulaireModification.document !== undefined) data.document = formulaireModification.document
        
        const response = await axiosInstance.put(`/mouvements-caisse/${mouvementAModifier.value.id}`, data)
        afficherNotification(response.data?.message || 'Mouvement modifié avec succès!', 'success')
        fermerModalModification()
        await Promise.all([
            rechercherMouvements(),
            chargerMouvementsEnAttente(),
            chargerStatistiques()
        ])
    } catch (error: any) {
        console.error('Erreur lors de la modification:', error)
        const message = error.response?.data?.message || 'Erreur lors de la modification du mouvement'
        afficherNotification(message, 'error')
    } finally {
        enCoursModification.value = false
    }
}

const voirDetails = (mouvement: any) => {
    mouvementSelectionne.value = mouvement
    showDetailsModal.value = true
}

const fermerDetailsModal = () => {
    showDetailsModal.value = false
    mouvementSelectionne.value = null
}

const chargerMouvementsEnAttente = async () => {
    try {
        const response = await axiosInstance.get('/mouvements-caisse', {
            params: { statut: 'en_attente' }
        })
        mouvementsEnAttente.value = response.data
    } catch (error) {
        console.error('Erreur lors du chargement des mouvements en attente:', error)
    }
}

const chargerStatistiques = async () => {
    // Ne charger les statistiques globales que pour les superviseurs et super admins
    if (!canViewGlobalStats.value) {
        return
    }
    try {
        const response = await axiosInstance.get('/mouvements-caisse/statistiques')
        Object.assign(stats, response.data)
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques:', error)
    }
}

/** Charge le solde actuel (solde_calcule) de la caisse sélectionnée depuis GET /caisses/actives (même source que la clôture) */
const chargerSoldeCaisseSelectionnee = async () => {
    if (!filtres.caisse_id) {
        soldeCaisseSelectionnee.value = null
        return
    }
    try {
        const response = await axiosInstance.get('/caisses/actives')
        const raw = response.data
        const liste = Array.isArray(raw) ? raw : (raw?.data ? raw.data : [])
        const caisse = liste.find((c: any) => String(c.id) === String(filtres.caisse_id))
        const val = caisse?.solde_final ?? caisse?.solde_final_formatted
        const num = typeof val === 'number' ? val : (typeof val === 'string' ? parseFloat(val.replace(/\s/g, '').replace(/FCFA/i, '').trim()) : NaN)
        soldeCaisseSelectionnee.value = Number.isFinite(num) ? num : null
    } catch (error) {
        console.error('Erreur lors du chargement du solde caisse:', error)
        soldeCaisseSelectionnee.value = null
    }
}

// Watchers pour les filtres automatiques
watch(() => filtres.date_debut, () => {
    rechercherMouvements()
    chargerStatistiques()
})

watch(() => filtres.date_fin, () => {
    rechercherMouvements()
    chargerStatistiques()
})

watch(() => filtres.caisse_id, () => {
    rechercherMouvements()
    chargerStatistiques()
    chargerSoldeCaisseSelectionnee()
})

watch(() => filtres.caissier_id, () => {
    rechercherMouvements()
    chargerStatistiques()
})

watch(() => filtres.type_mouvement, () => {
    rechercherMouvements()
    chargerStatistiques()
})

watch(() => filtres.statut, () => {
    rechercherMouvements()
    chargerStatistiques()
})

watch(() => filtres.montant_min, () => {
    rechercherMouvements()
})

watch(() => filtres.montant_max, () => {
    rechercherMouvements()
})

// Chargement initial
onMounted(async () => {
    try {
        // Charger les données de référence en parallèle
        const [caissiersRes, caissesRes] = await Promise.all([
            axiosInstance.get('/caissiers'),
            axiosInstance.get('/caisses')
        ])

        caissiers.value = caissiersRes.data
        caisses.value = caissesRes.data

        // Charger les données initiales
        await Promise.all([
            rechercherMouvements(),
            chargerMouvementsEnAttente(),
            chargerStatistiques()
        ])
        await chargerSoldeCaisseSelectionnee()

    } catch (error) {
        console.error('Erreur lors du chargement initial:', error)
        afficherNotification('Erreur lors du chargement des données', 'error')
    }
})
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

/* Animation pour le modal */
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

/* Animations supplémentaires */
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-fadeIn {
    animation: fadeIn 0.3s ease-out;
}
</style>
