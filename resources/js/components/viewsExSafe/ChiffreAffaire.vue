<template>
    <div class="max-w-7xl mx-auto p-6 bg-gray-50 min-h-screen">
        <!-- En-tête -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
            <div>
                <h1 class="text-3xl font-bold text-blue-800 mb-2">
                    📊 Analyse des Ventes
                </h1>
                <p class="text-gray-600">Analysez vos ventes et générez des relevés</p>
            </div>
            <div class="flex flex-wrap gap-2 mt-4 sm:mt-0">
                <button @click="chargerDonnees" :disabled="chargementEnCours"
                    class="bg-blue-600 hover:bg-blue-700 disabled:bg-gray-400 text-white px-4 py-2 rounded-lg shadow transition">
                    🔄 Actualiser
                </button>
                <button @click="exporterDonnees('pdf')" :disabled="!donneesChargees"
                    class="bg-red-600 hover:bg-red-700 disabled:bg-gray-400 text-white px-4 py-2 rounded-lg shadow transition">
                    📄 Exporter PDF
                </button>
                <button @click="exporterDonnees('csv')" :disabled="!donneesChargees"
                    class="bg-green-600 hover:bg-green-700 disabled:bg-gray-400 text-white px-4 py-2 rounded-lg shadow transition">
                    📊 Exporter CSV
                </button>
            </div>
        </div>

        <!-- Onglets -->
        <div class="flex space-x-1 mb-6 bg-white p-2 rounded-lg shadow">
            <button @click="ongletActif = 'analyse'"
                :class="ongletActif === 'analyse' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="px-4 py-2 rounded-lg transition-colors">
                📈 Analyse
            </button>
            <button @click="ongletActif = 'releves'"
                :class="ongletActif === 'releves' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="px-4 py-2 rounded-lg transition-colors">
                📄 Relevés
            </button>
            <button @click="ongletActif = 'graphiques'"
                :class="ongletActif === 'graphiques' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="px-4 py-2 rounded-lg transition-colors">
                📊 Graphiques
            </button>
        </div>

        <!-- Contenu de l'onglet Analyse -->
        <div v-if="ongletActif === 'analyse'">
            <!-- Filtres -->
            <div class="bg-white p-6 rounded-lg shadow mb-6">
                <h3 class="text-lg font-semibold mb-4">🔍 Critères de filtrage</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-4">
                    <!-- Période -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📅 Période</label>
                        <select v-model="filtres.periode" @change="onPeriodeChange"
                            class="w-full border p-2 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="personnalisee">Personnalisée</option>
                            <option value="aujourd_hui">Aujourd'hui</option>
                            <option value="hier">Hier</option>
                            <option value="semaine">Cette semaine</option>
                            <option value="mois">Ce mois</option>
                            <option value="trimestre">Ce trimestre</option>
                            <option value="annee">Cette année</option>
                        </select>
                    </div>

                    <!-- Date début -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📅 Date début</label>
                        <input type="date" v-model="filtres.date_debut"
                            class="w-full border p-2 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500" />
                    </div>

                    <!-- Date fin -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📅 Date fin</label>
                        <input type="date" v-model="filtres.date_fin"
                            class="w-full border p-2 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500" />
                    </div>

                    <!-- Type d'analyse -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📊 Type d'analyse</label>
                        <select v-model="filtres.type_analyse" @change="onTypeAnalyseChange"
                            class="w-full border p-2 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="global">Global</option>
                            <option value="agence">Par agence</option>
                            <option value="commercial">Par commercial</option>
                            <option value="vendeur">Par vendeur</option>
                            <option value="client">Par client</option>
                            <option value="categorie">Par catégorie produit</option>
                            <option value="produit">Par produit</option>
                            <option value="mode_paiement">Par mode de paiement</option>
                            <option value="statut">Par statut facture</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">🏢 Agence</label>
                        <select v-model="filtres.agence_id"
                            class="w-full border p-2 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Toutes les agences</option>
                            <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                {{ agence.libelle }}
                            </option>
                        </select>
                    </div>
                </div>

                <!-- Filtres spécifiques selon le type d'analyse -->
                <div v-if="filtres.type_analyse !== 'global'"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-4">
                    <!-- Filtre commercial -->
                    <div v-if="filtres.type_analyse === 'commercial'">
                        <label class="block text-sm font-medium text-gray-700 mb-1">👤 Commercial</label>
                        <select v-model="filtres.commercial_id"
                            class="w-full border p-2 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Tous les commerciaux</option>
                            <option v-for="commercial in commerciaux" :key="commercial.id" :value="commercial.id">
                                {{ commercial.nom }}
                            </option>
                        </select>
                    </div>

                    <!-- Filtre client -->
                    <div v-if="filtres.type_analyse === 'client'">
                        <label class="block text-sm font-medium text-gray-700 mb-1">👥 Client</label>
                        <select v-model="filtres.client_id"
                            class="w-full border p-2 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Tous les clients</option>
                            <option v-for="client in clients" :key="client.id" :value="client.id">
                                {{ client.nom }}
                            </option>
                        </select>
                    </div>

                    <!-- Filtre catégorie -->
                    <div v-if="filtres.type_analyse === 'categorie'">
                        <label class="block text-sm font-medium text-gray-700 mb-1">📦 Catégorie</label>
                        <select v-model="filtres.categorie_id"
                            class="w-full border p-2 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Toutes les catégories</option>
                            <option v-for="categorie in categories" :key="categorie.id" :value="categorie.id">
                                {{ categorie.libelle }}
                            </option>
                        </select>
                    </div>

                    <!-- Filtre produit -->
                    <div v-if="filtres.type_analyse === 'produit'">
                        <label class="block text-sm font-medium text-gray-700 mb-1">🛍️ Produit</label>
                        <select v-model="filtres.produit_id"
                            class="w-full border p-2 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Tous les produits</option>
                            <option v-for="produit in produits" :key="produit.id" :value="produit.id">
                                {{ produit.code }} - {{ produit.nom }}
                            </option>
                        </select>
                    </div>

                    <!-- Filtre mode de paiement -->
                    <div v-if="filtres.type_analyse === 'mode_paiement'">
                        <label class="block text-sm font-medium text-gray-700 mb-1">💳 Mode de paiement</label>
                        <select v-model="filtres.mode_paiement"
                            class="w-full border p-2 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Tous les modes de paiement</option>
                            <option v-for="mode in modesPaiement" :key="mode.id" :value="mode.libelle">
                                {{ getModePaiementLabel(mode.libelle) }}
                            </option>
                        </select>
                    </div>

                    <!-- Filtre vendeur -->
                    <div v-if="filtres.type_analyse === 'vendeur'">
                        <label class="block text-sm font-medium text-gray-700 mb-1">🛒 Vendeur</label>
                        <select v-model="filtres.vendeur_id"
                            class="w-full border p-2 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Tous les vendeurs</option>
                            <option v-for="vendeur in vendeurs" :key="vendeur.id" :value="vendeur.id">
                                {{ vendeur.code }} - {{ vendeur.prenom }} {{ vendeur.nom }}
                            </option>
                        </select>
                    </div>

                    <!-- Filtre statut facture -->
                    <div v-if="filtres.type_analyse === 'statut'">
                        <label class="block text-sm font-medium text-gray-700 mb-1">📋 Statut facture</label>
                        <select v-model="filtres.statut"
                            class="w-full border p-2 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Tous les statuts</option>
                            <option value="brouillon">Brouillon</option>
                            <option value="validée">Validée</option>
                            <option value="annulée">Annulée</option>
                        </select>
                    </div>
                </div>

                <!-- Boutons d'action -->
                <div class="flex justify-end gap-2">
                    <button @click="reinitialiserFiltres"
                        class="px-4 py-2 border border-gray-300 rounded hover:bg-gray-50 transition">
                        🔄 Réinitialiser
                    </button>
                    <button @click="chargerDonnees" :disabled="chargementEnCours"
                        class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 disabled:bg-gray-400 transition">
                        {{ chargementEnCours ? 'Chargement...' : 'Analyser' }}
                    </button>
                </div>
            </div>

            <!-- Statistiques globales -->
            <div v-if="donneesChargees" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
                <div class="bg-white p-4 rounded-lg shadow">
                    <div class="text-2xl font-bold text-blue-600">{{ statistiques.total_ventes }}</div>
                    <div class="text-sm text-gray-600">Total ventes</div>
                </div>
                <div class="bg-white p-4 rounded-lg shadow">
                    <div class="text-2xl font-bold text-green-600">{{ formatMontant(statistiques.montant_total) }}</div>
                    <div class="text-sm text-gray-600">Montant total</div>
                </div>
                <div class="bg-white p-4 rounded-lg shadow">
                    <div class="text-2xl font-bold text-orange-600">{{ statistiques.moyenne_vente }}</div>
                    <div class="text-sm text-gray-600">Moyenne/vente</div>
                </div>
                <div class="bg-white p-4 rounded-lg shadow">
                    <div class="text-2xl font-bold text-purple-600">{{ statistiques.nombre_clients }}</div>
                    <div class="text-sm text-gray-600">Clients uniques</div>
                </div>
                <div class="bg-white p-4 rounded-lg shadow">
                    <div class="text-2xl font-bold text-rose-600">{{ formatMontant(statistiques.montant_avoirs) }}</div>
                    <div class="text-sm text-gray-600">Avoirs validés</div>
                </div>
                <div class="bg-white p-4 rounded-lg shadow">
                    <div class="text-2xl font-bold text-cyan-700">{{ formatMontant(statistiques.precompte) }}</div>
                    <div class="text-sm text-gray-600">Précompte</div>
                </div>
                <div class="bg-white p-4 rounded-lg shadow">
                    <div class="text-2xl font-bold text-emerald-600">{{ formatMontant(statistiques.montant_paye) }}</div>
                    <div class="text-sm text-gray-600">Montant payé</div>
                </div>
                <div class="bg-white p-4 rounded-lg shadow">
                    <div class="text-2xl font-bold text-amber-600">{{ formatMontant(statistiques.reste_a_payer) }}</div>
                    <div class="text-sm text-gray-600">Reste à payer</div>
                </div>
                <div class="bg-white p-4 rounded-lg shadow">
                    <div class="text-2xl font-bold text-slate-700">
                        {{ statistiques.factures_soldees }} / {{ statistiques.factures_non_soldees }}
                    </div>
                    <div class="text-sm text-gray-600">Soldées / non soldées</div>
                </div>
            </div>

            <!-- Tableau des résultats -->
            <div v-if="donneesChargees" class="bg-white rounded-lg shadow overflow-hidden">
                <div class="p-4 border-b">
                    <h3 class="text-lg font-semibold">📊 Résultats de l'analyse</h3>
                    <p class="text-sm text-gray-600">{{ resultats.length }} lignes trouvées</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-blue-100 text-blue-800 uppercase tracking-wider">
                            <tr>
                                <th class="p-3 text-left">{{ getColonneLabel('groupe') }}</th>
                                <th class="p-3 text-right">Nombre ventes</th>
                                <th class="p-3 text-right">Montant HT</th>
                                <th class="p-3 text-right">TVA</th>
                                <th class="p-3 text-right">Précompte</th>
                                <th class="p-3 text-right">Montant TTC</th>
                                <th class="p-3 text-right">Moyenne</th>
                                <th class="p-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="ligne in resultats" :key="ligne.id"
                                class="border-b hover:bg-gray-50 transition-colors">
                                <td class="p-3 font-medium">
                                    <div class="flex items-center gap-2">
                                        <span class="text-lg">{{ getIcone(ligne.groupe) }}</span>
                                        <span>{{ filtres.type_analyse === 'mode_paiement' ?
                                            getModePaiementLabel(ligne.groupe) : ligne.groupe }}</span>
                                    </div>
                                </td>
                                <td class="p-3 text-right font-semibold">{{ ligne.nombre_ventes }}</td>
                                <td class="p-3 text-right">{{ formatMontant(ligne.montant_ht) }}</td>
                                <td class="p-3 text-right">{{ formatMontant(ligne.tva) }}</td>
                                <td class="p-3 text-right">{{ formatMontant(ligne.precompte) }}</td>
                                <td class="p-3 text-right font-semibold">{{ formatMontant(ligne.montant_ttc) }}</td>
                                <td class="p-3 text-right">{{ formatMontant(ligne.moyenne) }}</td>
                                <td class="p-3 text-center">
                                    <button @click="voirDetails(ligne)"
                                        class="text-blue-600 hover:text-blue-800 transition" title="Voir détails">
                                        👁️
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Message si aucun résultat -->
                <div v-if="resultats.length === 0" class="p-8 text-center text-gray-500">
                    <div class="text-4xl mb-4">🔍</div>
                    <div class="text-lg font-semibold mb-2">Aucun résultat trouvé</div>
                    <div class="text-sm">Essayez de modifier vos critères de recherche</div>
                </div>
            </div>

        </div>

        <!-- Contenu de l'onglet Relevés -->
        <div v-if="ongletActif === 'releves'" class="space-y-6">
            <!-- Interface des relevés -->
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-4 text-blue-700">📄 Génération de Relevés</h3>

                <!-- Filtres pour les relevés -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📅 Période</label>
                        <div class="flex gap-2">
                            <input type="date" v-model="filtresReleves.date_debut" class="input flex-1" />
                            <input type="date" v-model="filtresReleves.date_fin" class="input flex-1" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">👤 Client</label>
                        <select v-model="filtresReleves.client_id" class="input">
                            <option value="">Tous les clients</option>
                            <option v-for="client in clients" :key="client.id" :value="client.id">
                                {{ client.nom }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">👨‍💼 Commercial</label>
                        <select v-model="filtresReleves.commercial_id" class="input">
                            <option value="">Tous les commerciaux</option>
                            <option v-for="commercial in commerciaux" :key="commercial.id" :value="commercial.id">
                                {{ commercial.nom }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">🏢 Agence</label>
                        <select v-model="filtresReleves.agence_id" class="input">
                            <option value="">Toutes les agences</option>
                            <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                {{ agence.libelle }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">💳 Mode de paiement</label>
                        <select v-model="filtresReleves.mode_paiement" class="input">
                            <option value="">Tous</option>
                            <option value="especes">Espèces</option>
                            <option value="cheque">Chèque</option>
                            <option value="virement">Virement</option>
                            <option value="carte">Carte bancaire</option>
                            <option value="credit">Crédit</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📋 Type de facture</label>
                        <select v-model="filtresReleves.type_facture" class="input">
                            <option value="">Tous</option>
                            <option value="vente_directe">Vente directe</option>
                            <option value="sur_commande">Sur commande</option>
                            <option value="export">Export</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📊 Statut</label>
                        <select v-model="filtresReleves.statut" class="input">
                            <option value="">Tous</option>
                            <option value="validee">Validée</option>
                            <option value="en_attente">En attente</option>
                            <option value="annulee">Annulée</option>
                        </select>
                    </div>
                </div>

                <!-- Types de relevés -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div
                        class="bg-gradient-to-br from-purple-50 to-purple-100 p-4 rounded-lg border border-purple-200 text-center">
                        <h4 class="font-semibold text-purple-700 mb-2">📄 Factures</h4>
                        <p class="text-sm text-gray-600 mb-3">{{ nbFactures }} factures</p>
                        <div class="space-y-2">
                            <button @click="imprimerReleve('factures')"
                                class="w-full bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded text-sm transition-colors">
                                📄 Imprimer
                            </button>
                            <button @click="exporterReleve('factures')"
                                class="w-full bg-purple-500 hover:bg-purple-600 text-white px-4 py-2 rounded text-sm transition-colors">
                                📊 Excel
                            </button>
                        </div>
                    </div>

                    <div
                        class="bg-gradient-to-br from-green-50 to-green-100 p-4 rounded-lg border border-green-200 text-center">
                        <h4 class="font-semibold text-green-700 mb-2">💰 Avoirs</h4>
                        <p class="text-sm text-gray-600 mb-3">{{ nbAvoirs }} avoirs</p>
                        <div class="space-y-2">
                            <button @click="imprimerReleve('avoirs')"
                                class="w-full bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded text-sm transition-colors">
                                📄 Imprimer
                            </button>
                            <button @click="exporterReleve('avoirs')"
                                class="w-full bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded text-sm transition-colors">
                                📊 Excel
                            </button>
                        </div>
                    </div>

                    <div
                        class="bg-gradient-to-br from-blue-50 to-blue-100 p-4 rounded-lg border border-blue-200 text-center">
                        <h4 class="font-semibold text-blue-700 mb-2">💳 Règlements</h4>
                        <p class="text-sm text-gray-600 mb-3">{{ nbReglements }} règlements</p>
                        <div class="space-y-2">
                            <button @click="imprimerReleve('reglements')"
                                class="w-full bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded text-sm transition-colors">
                                📄 Imprimer
                            </button>
                            <button @click="exporterReleve('reglements')"
                                class="w-full bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded text-sm transition-colors">
                                📊 Excel
                            </button>
                        </div>
                    </div>

                    <div
                        class="bg-gradient-to-br from-red-50 to-red-100 p-4 rounded-lg border border-red-200 text-center">
                        <h4 class="font-semibold text-red-700 mb-2">❌ Annulées</h4>
                        <p class="text-sm text-gray-600 mb-3">{{ nbAnnulees }} annulées</p>
                        <div class="space-y-2">
                            <button @click="imprimerReleve('annulees')"
                                class="w-full bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded text-sm transition-colors">
                                📄 Imprimer
                            </button>
                            <button @click="exporterReleve('annulees')"
                                class="w-full bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded text-sm transition-colors">
                                📊 Excel
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Aperçu des données -->
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-4 text-blue-700">👁️ Aperçu des données</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Type</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Date</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    N° Pièce</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Client</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Commercial</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Montant HT</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    TVA</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Précompte</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Montant TTC</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Payé</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Reste</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Statut</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="facture in facturesApercu" :key="facture.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span :class="getTypeClass(facture.type)"
                                        class="px-2 py-1 text-xs font-medium rounded-full">
                                        {{ facture.type }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ facture.date }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ facture.numero }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ facture.client }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ facture.commercial }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ formatMontant(facture.montant_ht) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ formatMontant(facture.tva) }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ formatMontant(facture.precompte) }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ formatMontant(facture.montant_ttc) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ formatMontant(facture.montant_paye) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ formatMontant(facture.reste_a_payer) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getStatutClass(facture.statut)"
                                        class="px-2 py-1 text-xs font-medium rounded-full">
                                        {{ facture.statut }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Contenu de l'onglet Graphiques -->
        <div v-if="ongletActif === 'graphiques'" class="space-y-6">
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-4 text-blue-700">📈 Évolution des ventes</h3>
                <div class="h-64 bg-gray-100 rounded flex items-center justify-center">
                    <p class="text-gray-500">Graphique d'évolution des ventes</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white p-6 rounded-lg shadow">
                    <h3 class="text-lg font-semibold mb-4 text-green-700">💰 Répartition par commercial</h3>
                    <div class="h-48 bg-gray-100 rounded flex items-center justify-center">
                        <p class="text-gray-500">Graphique en secteurs</p>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-lg shadow">
                    <h3 class="text-lg font-semibold mb-4 text-purple-700">📦 Top produits</h3>
                    <div class="h-48 bg-gray-100 rounded flex items-center justify-center">
                        <p class="text-gray-500">Graphique en barres</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import axiosInstance from '@/lib/axios'

// État réactif
const chargementEnCours = ref(false)
const donneesChargees = ref(false)
const resultats = ref([])
const statistiques = ref({
    total_ventes: 0,
    montant_total: 0,
    moyenne_vente: 0,
    nombre_clients: 0,
    precompte: 0,
    montant_avoirs: 0,
    montant_paye: 0,
    reste_a_payer: 0,
    factures_soldees: 0,
    factures_non_soldees: 0
})
const ongletActif = ref('analyse')

// Données de référence
const agences = ref([])
const commerciaux = ref([])
const clients = ref([])
const categories = ref([])
const produits = ref([])
const modesPaiement = ref([])
const vendeurs = ref([])

// Filtres
const filtres = ref({
    periode: 'mois',
    date_debut: '',
    date_fin: '',
    type_analyse: 'global',
    agence_id: '',
    commercial_id: '',
    client_id: '',
    categorie_id: '',
    produit_id: '',
    mode_paiement: '',
    vendeur_id: ''
})

// Filtres pour les relevés
const filtresReleves = ref({
    date_debut: '',
    date_fin: '',
    agence_id: '',
    client_id: '',
    commercial_id: '',
    mode_paiement: '',
    type_facture: '',
    statut: ''
})

// Données pour les relevés
const nbFactures = ref(0)
const nbAvoirs = ref(0)
const nbReglements = ref(0)
const nbAnnulees = ref(0)

const facturesApercu = ref([])

// Computed properties
const filtresActifs = computed(() => {
    const actifs = { ...filtres.value }
    // Supprimer les valeurs vides
    Object.keys(actifs).forEach(key => {
        if (actifs[key] === '' || actifs[key] === null || actifs[key] === undefined) {
            delete actifs[key]
        }
    })
    return actifs
})

// Méthodes
const onPeriodeChange = () => {
    const aujourd_hui = new Date()

    switch (filtres.value.periode) {
        case 'aujourd_hui':
            filtres.value.date_debut = aujourd_hui.toISOString().split('T')[0]
            filtres.value.date_fin = aujourd_hui.toISOString().split('T')[0]
            break
        case 'hier':
            const hier = new Date(aujourd_hui)
            hier.setDate(hier.getDate() - 1)
            filtres.value.date_debut = hier.toISOString().split('T')[0]
            filtres.value.date_fin = hier.toISOString().split('T')[0]
            break
        case 'semaine':
            const debutSemaine = new Date(aujourd_hui)
            debutSemaine.setDate(aujourd_hui.getDate() - aujourd_hui.getDay())
            const finSemaine = new Date(debutSemaine)
            finSemaine.setDate(debutSemaine.getDate() + 6)
            filtres.value.date_debut = debutSemaine.toISOString().split('T')[0]
            filtres.value.date_fin = finSemaine.toISOString().split('T')[0]
            break
        case 'mois':
            const debutMois = new Date(aujourd_hui.getFullYear(), aujourd_hui.getMonth(), 1)
            const finMois = new Date(aujourd_hui.getFullYear(), aujourd_hui.getMonth() + 1, 0)
            filtres.value.date_debut = debutMois.toISOString().split('T')[0]
            filtres.value.date_fin = finMois.toISOString().split('T')[0]
            break
        case 'trimestre':
            const trimestre = Math.floor(aujourd_hui.getMonth() / 3)
            const debutTrimestre = new Date(aujourd_hui.getFullYear(), trimestre * 3, 1)
            const finTrimestre = new Date(aujourd_hui.getFullYear(), (trimestre + 1) * 3, 0)
            filtres.value.date_debut = debutTrimestre.toISOString().split('T')[0]
            filtres.value.date_fin = finTrimestre.toISOString().split('T')[0]
            break
        case 'annee':
            const debutAnnee = new Date(aujourd_hui.getFullYear(), 0, 1)
            const finAnnee = new Date(aujourd_hui.getFullYear(), 11, 31)
            filtres.value.date_debut = debutAnnee.toISOString().split('T')[0]
            filtres.value.date_fin = finAnnee.toISOString().split('T')[0]
            break
    }
}

const onTypeAnalyseChange = () => {
    // Réinitialiser les filtres spécifiques
    filtres.value.commercial_id = ''
    filtres.value.client_id = ''
    filtres.value.categorie_id = ''
    filtres.value.produit_id = ''
    filtres.value.mode_paiement = ''
    filtres.value.vendeur_id = ''
}

const chargerDonnees = async () => {
    try {
        chargementEnCours.value = true

        const response = await axiosInstance.get('/chiffre-affaire/analyser', {
            params: filtresActifs.value
        })

        resultats.value = response.data.resultats || []
        statistiques.value = response.data.statistiques || {}
        nbFactures.value = response.data.releves?.nb_factures || 0
        nbAvoirs.value = response.data.releves?.nb_avoirs || 0
        nbReglements.value = response.data.releves?.nb_reglements || 0
        nbAnnulees.value = response.data.releves?.nb_annulees || 0
        facturesApercu.value = response.data.releves?.apercu || []
        donneesChargees.value = true

        console.log('Données chargées:', response.data)
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error)
        alert('Erreur lors du chargement des données')
    } finally {
        chargementEnCours.value = false
    }
}

const reinitialiserFiltres = () => {
    filtres.value = {
        periode: 'mois',
        date_debut: '',
        date_fin: '',
        type_analyse: 'global',
        agence_id: '',
        commercial_id: '',
        client_id: '',
        categorie_id: '',
        produit_id: '',
        mode_paiement: '',
        vendeur_id: ''
    }
    onPeriodeChange()
}

const exporterDonnees = (format) => {
    const params = new URLSearchParams(filtresActifs.value)
    const url = getDownloadUrl(`/chiffre-affaire/export/${format}?${params.toString()}`)
    window.open(url, '_blank')
}

const voirDetails = (ligne) => {
    // TODO: Implémenter la vue détaillée
    console.log('Voir détails pour:', ligne)
}

const getColonneLabel = (type) => {
    switch (filtres.value.type_analyse) {
        case 'agence': return 'Agence'
        case 'commercial': return 'Commercial'
        case 'vendeur': return 'Vendeur'
        case 'client': return 'Client'
        case 'categorie': return 'Catégorie'
        case 'produit': return 'Produit'
        case 'mode_paiement': return 'Mode de paiement'
        case 'statut': return 'Statut'
        default: return 'Groupe'
    }
}

const getIcone = (groupe) => {
    switch (filtres.value.type_analyse) {
        case 'agence': return '🏢'
        case 'commercial': return '👤'
        case 'vendeur': return '🛒'
        case 'client': return '👥'
        case 'categorie': return '📦'
        case 'produit': return '🛍️'
        case 'mode_paiement': return '💳'
        case 'statut': return '📋'
        default: return '📊'
    }
}

const formatMontant = (montant) => {
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(montant || 0) + ' FCFA'
}

const getModePaiementLabel = (libelle) => {
    const labels = {
        'espece': 'Espèces',
        'cheque': 'Chèque',
        'virement': 'Virement',
        'mobile': 'Mobile Money',
        'non_specifie': 'Non spécifié'
    }
    return labels[libelle] || libelle
}

// Méthodes pour les relevés
const getStatutClass = (statut) => {
    switch (statut) {
        case 'soldée':
            return 'bg-green-100 text-green-800'
        case 'non soldée':
            return 'bg-amber-100 text-amber-800'
        case 'Validée':
            return 'bg-green-100 text-green-800'
        case 'En attente':
            return 'bg-yellow-100 text-yellow-800'
        case 'Annulée':
            return 'bg-red-100 text-red-800'
        default:
            return 'bg-gray-100 text-gray-800'
    }
}

const getTypeClass = (type) => {
    switch (type) {
        case 'Vente directe':
            return 'bg-blue-100 text-blue-800'
        case 'Conversion':
            return 'bg-purple-100 text-purple-800'
        case 'Avoir':
            return 'bg-rose-100 text-rose-800'
        default:
            return 'bg-gray-100 text-gray-800'
    }
}

const imprimerReleve = async (type) => {
    try {
        console.log(`Impression du relevé ${type} avec les filtres:`, filtresReleves.value)
        // Ici on appellerait l'API pour générer le PDF
        alert(`Impression du relevé ${type} en cours...`)
    } catch (error) {
        console.error('Erreur lors de l\'impression:', error)
        alert('Erreur lors de l\'impression')
    }
}

const exporterReleve = async (type) => {
    try {
        console.log(`Export Excel du relevé ${type} avec les filtres:`, filtresReleves.value)
        // Ici on appellerait l'API pour générer l'Excel
        alert(`Export Excel du relevé ${type} en cours...`)
    } catch (error) {
        console.error('Erreur lors de l\'export:', error)
        alert('Erreur lors de l\'export')
    }
}

// Chargement initial
onMounted(async () => {
    try {
        // Charger les données de référence
        const [agencesRes, commerciauxRes, clientsRes, categoriesRes, produitsRes, modesPaiementRes, vendeursRes] = await Promise.all([
            axiosInstance.get('/agences'),
            axiosInstance.get('/commerciaux'),
            axiosInstance.get('/clients'),
            axiosInstance.get('/categories'),
            axiosInstance.get('/articles'),
            axiosInstance.get('/mode-paiements'),
            axiosInstance.get('/vendeurs')
        ])

        // Filtrer seulement les modes de paiement actifs pour l'analyse
        const modesActifs = modesPaiementRes.data.filter(mode => mode.actif)
        // Filtrer seulement les vendeurs actifs pour l'analyse
        const vendeursActifs = vendeursRes.data.filter(vendeur => vendeur.actif)

        agences.value = agencesRes.data
        commerciaux.value = commerciauxRes.data
        clients.value = clientsRes.data
        categories.value = categoriesRes.data
        produits.value = produitsRes.data
        modesPaiement.value = modesActifs
        vendeurs.value = vendeursActifs

        // Initialiser les dates
        onPeriodeChange()

    } catch (error) {
        console.error('Erreur lors du chargement des données de référence:', error)
    }
})
</script>

<style module>
th,
td {
    font-size: 0.875rem;
    text-align: left;
}

.input {
    @apply w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500;
}
</style>
