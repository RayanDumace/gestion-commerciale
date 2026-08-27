<template>
    <div class="max-w-7xl mx-auto p-6 bg-gray-50 min-h-screen">
        <h1 class="text-3xl font-bold text-blue-700 mb-6">📋 Bordereau de Livraison Partielle</h1>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                <div class="text-2xl font-bold text-blue-600">{{ stats.total_bordereaux }}</div>
                <div class="text-sm text-blue-700">Total bordereaux</div>
            </div>
            <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                <div class="text-2xl font-bold text-green-600">{{ stats.bordereaux_valides }}</div>
                <div class="text-sm text-green-700">Validés</div>
            </div>
            <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                <div class="text-2xl font-bold text-yellow-600">{{ stats.bordereaux_en_attente }}</div>
                <div class="text-sm text-yellow-700">En attente</div>
            </div>
            <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
                <div class="text-2xl font-bold text-purple-600">{{ stats.livraisons_partielles }}</div>
                <div class="text-sm text-purple-700">Livraisons partielles</div>
            </div>
        </div>

        <!-- Interface principale -->
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-lg font-semibold text-blue-700">📋 Création d'un Bordereau Partiel</h3>
                <button @click="ouvrirModalBordereau()"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded transition">
                    ➕ Nouveau bordereau
                </button>
            </div>

            <!-- Formulaire de création de bordereau -->
            <form @submit.prevent="creerBordereau" class="space-y-6">
                <!-- Informations de base -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📅 Date bordereau</label>
                        <input type="date" v-model="formBordereau.date_bordereau" class="input" required />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">👤 Client</label>
                        <select v-model="formBordereau.client_id" @change="chargerFacturesClient" class="input"
                            required>
                            <option value="">Sélectionner un client</option>
                            <option v-for="client in clients" :key="client.id" :value="client.id">
                                {{ client.nom }} - {{ client.code }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">🏢 Agence</label>
                        <select v-model="formBordereau.agence_id" @change="chargerArticlesAgence" class="input"
                            required>
                            <option value="">Sélectionner une agence</option>
                            <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                {{ agence.libelle }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📄 Facture de référence
                            (optionnel)</label>
                        <div class="relative">
                            <input type="text" v-model="rechercheFacture" @input="rechercherFactures"
                                @focus="afficherSuggestions = true" class="input pr-10"
                                placeholder="Rechercher par code facture..." />
                            <div v-if="afficherSuggestions && suggestionsFactures.length > 0"
                                class="absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-md shadow-lg max-h-60 overflow-y-auto">
                                <div v-for="facture in suggestionsFactures" :key="facture.id"
                                    @click="selectionnerFacture(facture)"
                                    class="px-4 py-2 hover:bg-gray-100 cursor-pointer border-b border-gray-200 last:border-b-0">
                                    <div class="font-medium">{{ facture.code_facture }}</div>
                                    <div class="text-sm text-gray-600">{{ facture.montant_ttc }} FCFA</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Informations de livraison -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📋 Numéro bordereau</label>
                        <input type="text" v-model="formBordereau.numero_bordereau" class="input" readonly />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📍 Adresse de livraison</label>
                        <input type="text" v-model="formBordereau.adresse_livraison" class="input"
                            placeholder="Adresse complète..." required />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📞 Contact livraison</label>
                        <input type="text" v-model="formBordereau.contact_livraison" class="input"
                            placeholder="Nom et téléphone..." required />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">👤 Client</label>
                        <input type="text" v-model="formBordereau.client_nom" class="input" readonly />
                    </div>
                </div>

                <!-- Détails de la facture -->
                <div v-if="detailsFacture" class="bg-gray-50 p-4 rounded-lg">
                    <h4 class="font-semibold text-gray-800 mb-3">📋 Détails de la facture de référence</h4>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Code facture</label>
                            <div class="text-sm font-medium">{{ detailsFacture.code_facture }}</div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Date facture</label>
                            <div class="text-sm font-medium">{{ detailsFacture.date_facture }}</div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Total commandé</label>
                            <div class="text-sm font-medium">{{ detailsFacture.total_commande }} articles</div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Montant TTC</label>
                            <div class="text-sm font-medium">{{ detailsFacture.montant_ttc }} FCFA</div>
                        </div>
                    </div>
                </div>

                <!-- Articles du bordereau -->
                <div>
                    <div class="flex justify-between items-center border-b pb-2 mb-3">
                        <h4 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                            📦 Articles du bordereau <span class="text-red-500">*</span>
                        </h4>
                        <button type="button" @click="ajouterLigne"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-1.5 rounded-lg shadow flex items-center gap-2">
                            ➕ Ajouter un article
                        </button>
                    </div>

                    <div v-for="(ligne, index) in formBordereau.lignes" :key="index"
                        class="grid grid-cols-1 md:grid-cols-8 gap-3 items-end py-3 border-b border-gray-100">
                        <!-- Recherche d'article -->
                        <div class="md:col-span-2 relative">
                            <label class="block mb-1 text-sm font-medium text-gray-600">Article</label>
                            <input v-model="ligne.designation" @input="chercherArticles(ligne.designation, ligne)"
                                @blur="masquerSuggestions(ligne)" @focus="chercherArticles(ligne.designation, ligne)"
                                placeholder="Nom de l'article" class="w-full border rounded px-3 py-2 shadow-sm" />
                            <ul v-if="ligne.suggestions?.length"
                                class="absolute z-10 bg-white border border-gray-300 shadow-md rounded mt-1 w-full max-h-48 overflow-auto text-sm">
                                <li v-for="s in ligne.suggestions" :key="s.id" @click="choisirArticle(index, s)" :class="[
                                    'px-3 py-1 cursor-pointer',
                                    s.stock > 0 ? 'hover:bg-blue-50' : 'hover:bg-red-50 opacity-60'
                                ]">
                                    <div class="flex justify-between items-center">
                                        <span>{{ s.designation }}</span>
                                        <span :class="[
                                            'text-xs',
                                            s.stock > 0 ? 'text-gray-500' : 'text-red-600 font-semibold'
                                        ]">
                                            Stock: {{ s.stock || 0 }}
                                            <span v-if="s.stock <= 0" class="ml-1">(Rupture)</span>
                                        </span>
                                    </div>
                                </li>
                            </ul>
                        </div>

                        <div>
                            <label class="block mb-1 text-sm font-medium text-gray-600">Qté</label>
                            <input v-model.number="ligne.quantite" type="number" min="1"
                                :max="ligne.stock_disponible || 1" :class="[
                                    'w-full border rounded px-3 py-2 shadow-sm',
                                    ligne.quantite > (ligne.stock_disponible || 0) ? 'border-red-500 bg-red-50' : ''
                                ]" @input="calculerMontantLigne(ligne)" />
                            <div v-if="ligne.stock_disponible !== undefined" class="text-xs mt-1">
                                <span
                                    :class="ligne.quantite > ligne.stock_disponible ? 'text-red-600 font-semibold' : 'text-gray-600'">
                                    Stock disponible : {{ ligne.stock_disponible }}
                                </span>
                            </div>
                        </div>
                        <div>
                            <label class="block mb-1 text-sm font-medium text-gray-600">Prix HT</label>
                            <input v-model.number="ligne.prix_unitaire" type="number" step="0.01"
                                class="w-full border rounded px-3 py-2 shadow-sm text-right" placeholder="0"
                                @input="calculerMontantLigne(ligne)" />
                        </div>
                        <div>
                            <label class="block mb-1 text-sm font-medium text-gray-600">TVA (%)</label>
                            <input v-model.number="ligne.taux_tva" type="number" step="0.01"
                                class="w-full border rounded px-3 py-2 shadow-sm text-right" placeholder="0"
                                @input="calculerMontantLigne(ligne)" />
                        </div>
                        <div>
                            <label class="block mb-1 text-sm font-medium text-gray-600">Montant HT</label>
                            <input :value="formaterPrix(ligne.montant_ht || 0)" type="text"
                                class="w-full border rounded px-3 py-2 shadow-sm text-right" readonly />
                        </div>
                        <div>
                            <label class="block mb-1 text-sm font-medium text-gray-600">Montant TVA</label>
                            <input :value="formaterPrix(ligne.montant_tva || 0)" type="text"
                                class="w-full border rounded px-3 py-2 shadow-sm text-right" readonly />
                        </div>
                        <div class="flex justify-center">
                            <button @click="supprimerLigne(index)" class="text-red-600 hover:text-red-800"
                                title="Supprimer">
                                🗑️
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Totaux du bordereau -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📦 Total articles</label>
                        <input :value="formBordereau.total_articles" type="text" class="input" readonly />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">💰 Montant HT</label>
                        <input :value="formaterPrix(formBordereau.montant_ht)" type="text" class="input" readonly />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">💰 Montant TVA</label>
                        <input :value="formaterPrix(formBordereau.montant_tva)" type="text" class="input" readonly />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">💰 Montant TTC</label>
                        <input :value="formaterPrix(formBordereau.montant_ttc)" type="text" class="input" readonly />
                    </div>
                </div>

                <!-- Informations logistiques -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">🚛 Transporteur</label>
                        <select v-model="formBordereau.transporteur_id" class="input">
                            <option value="">Sélectionner un transporteur</option>
                            <option v-for="transporteur in transporteurs" :key="transporteur.id"
                                :value="transporteur.id">
                                {{ transporteur.nom }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📅 Date de livraison prévue</label>
                        <input type="date" v-model="formBordereau.date_livraison_prevue" class="input" required />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">⏰ Heure de livraison</label>
                        <input type="time" v-model="formBordereau.heure_livraison" class="input" />
                    </div>
                </div>

                <!-- Observations -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">📝 Observations</label>
                    <textarea v-model="formBordereau.observations" class="input" rows="3"
                        placeholder="Instructions spéciales, accès, horaires..."></textarea>
                </div>

                <!-- Boutons d'action -->
                <div class="flex justify-end space-x-3">
                    <button type="button" @click="annulerBordereau"
                        class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded transition">
                        ❌ Annuler
                    </button>
                    <button type="button" @click="previsualiserBordereau"
                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded transition">
                        👁️ Prévisualiser
                    </button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded transition">
                        💾 Créer le bordereau
                    </button>
                </div>
            </form>
        </div>

        <!-- Liste des bordereaux -->
        <div class="mt-6 bg-white p-6 rounded-lg shadow">
            <h3 class="text-lg font-semibold mb-4 text-blue-700">📋 Bordereaux récents</h3>

            <!-- Filtres -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">🔍 Recherche</label>
                    <input type="text" v-model="filtres.recherche" @input="rechercheDynamique" class="input"
                        placeholder="Numéro bordereau, client..." />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">📊 Statut</label>
                    <select v-model="filtres.statut" @change="rechercheDynamique" class="input">
                        <option value="">Tous les statuts</option>
                        <option value="valide">Validé</option>
                        <option value="en_attente">En attente</option>
                        <option value="livre">Livré</option>
                        <option value="annule">Annulé</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">📅 Date début</label>
                    <input type="date" v-model="filtres.date_debut" @change="rechercheDynamique" class="input" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">📅 Date fin</label>
                    <input type="date" v-model="filtres.date_fin" @change="rechercheDynamique" class="input" />
                </div>
            </div>

            <!-- Tableau des bordereaux -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Numéro bordereau</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Client</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Facture</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Articles</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Montant</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr v-for="bordereau in bordereaux" :key="bordereau.id" class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ bordereau.numero_bordereau }}</div>
                                <div class="text-sm text-gray-500">{{ bordereau.date_bordereau }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ bordereau.client }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ bordereau.facture_reference
                                }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ bordereau.nombre_articles
                                }} articles</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ bordereau.montant_ttc }}
                                FCFA</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getStatutClass(bordereau.statut)"
                                    class="px-2 py-1 text-xs font-medium rounded-full">
                                    {{ bordereau.statut }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button @click="voirDetails(bordereau)"
                                    class="text-green-600 hover:text-green-900 mr-3">👁️</button>
                                <button @click="imprimerBordereau(bordereau)"
                                    class="text-blue-600 hover:text-blue-900 mr-3">🖨️</button>
                                <button @click="validerBordereau(bordereau)" v-if="bordereau.statut === 'en_attente'"
                                    class="text-orange-600 hover:text-orange-900">✅</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal de prévisualisation -->
        <div v-if="afficherModalPrevisualisation"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 modal-print-content">
            <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full mx-4 max-h-[90vh] overflow-y-auto">
                <!-- En-tête de la modal -->
                <div class="flex justify-between items-center p-6 border-b border-gray-200 no-print">
                    <h2 class="text-2xl font-bold text-blue-700">👁️ Prévisualisation du Bordereau</h2>
                    <button @click="afficherModalPrevisualisation = false"
                        class="text-gray-500 hover:text-gray-700 text-2xl font-bold">
                        ×
                    </button>
                </div>

                <!-- Contenu de la prévisualisation -->
                <div class="p-6">
                    <!-- En-tête du bordereau -->
                    <div class="text-center mb-6">
                        <h1 class="text-3xl font-bold text-blue-800 mb-2">BORDEREAU DE LIVRAISON</h1>
                        <div class="text-lg text-gray-600">{{ formBordereau.numero_bordereau }}</div>
                    </div>

                    <!-- Informations principales -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <h3 class="font-semibold text-gray-800 mb-3">📋 Informations générales</h3>
                            <div class="space-y-2 text-sm">
                                <div><span class="font-medium">Date :</span> {{ formBordereau.date_bordereau }}</div>
                                <div><span class="font-medium">Client :</span> {{ formBordereau.client_nom }}</div>
                                <div><span class="font-medium">Adresse de livraison :</span> {{
                                    formBordereau.adresse_livraison }}</div>
                                <div><span class="font-medium">Contact :</span> {{ formBordereau.contact_livraison }}
                                </div>
                            </div>
                        </div>
                        <div>
                            <h3 class="font-semibold text-gray-800 mb-3">🚛 Informations logistiques</h3>
                            <div class="space-y-2 text-sm">
                                <div><span class="font-medium">Date de livraison prévue :</span> {{
                                    formBordereau.date_livraison_prevue }}</div>
                                <div><span class="font-medium">Heure de livraison :</span> {{
                                    formBordereau.heure_livraison }}</div>
                                <div v-if="formBordereau.facture_id">
                                    <span class="font-medium">Facture de référence :</span> {{ rechercheFacture }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tableau des articles -->
                    <div class="mb-6">
                        <h3 class="font-semibold text-gray-800 mb-3">📦 Articles à livrer</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full border border-gray-300">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th
                                            class="border border-gray-300 px-3 py-2 text-left text-sm font-medium text-gray-700">
                                            Article</th>
                                        <th
                                            class="border border-gray-300 px-3 py-2 text-left text-sm font-medium text-gray-700">
                                            Code</th>
                                        <th
                                            class="border border-gray-300 px-3 py-2 text-center text-sm font-medium text-gray-700">
                                            Qté</th>
                                        <th
                                            class="border border-gray-300 px-3 py-2 text-right text-sm font-medium text-gray-700">
                                            Prix HT</th>
                                        <th
                                            class="border border-gray-300 px-3 py-2 text-center text-sm font-medium text-gray-700">
                                            TVA %</th>
                                        <th
                                            class="border border-gray-300 px-3 py-2 text-right text-sm font-medium text-gray-700">
                                            Montant HT</th>
                                        <th
                                            class="border border-gray-300 px-3 py-2 text-right text-sm font-medium text-gray-700">
                                            Montant TVA</th>
                                        <th
                                            class="border border-gray-300 px-3 py-2 text-right text-sm font-medium text-gray-700">
                                            Montant TTC</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(ligne, index) in formBordereau.lignes" :key="index"
                                        class="hover:bg-gray-50">
                                        <td class="border border-gray-300 px-3 py-2 text-sm">{{ ligne.designation }}
                                        </td>
                                        <td class="border border-gray-300 px-3 py-2 text-sm">{{ ligne.code_article }}
                                        </td>
                                        <td class="border border-gray-300 px-3 py-2 text-sm text-center">{{
                                            ligne.quantite }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-sm text-right">{{
                                            formaterPrix(ligne.prix_unitaire) }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-sm text-center">{{
                                            ligne.taux_tva }}%</td>
                                        <td class="border border-gray-300 px-3 py-2 text-sm text-right">{{
                                            formaterPrix(ligne.montant_ht) }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-sm text-right">{{
                                            formaterPrix(ligne.montant_tva) }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-sm text-right font-medium">{{
                                            formaterPrix(ligne.montant_ttc) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Totaux -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <div class="text-sm text-gray-600">📦 Total articles</div>
                            <div class="text-xl font-bold text-gray-800">{{ formBordereau.total_articles }}</div>
                        </div>
                        <div class="bg-blue-50 p-4 rounded-lg">
                            <div class="text-sm text-blue-600">💰 Montant HT</div>
                            <div class="text-xl font-bold text-blue-800">{{ formaterPrix(formBordereau.montant_ht) }}
                            </div>
                        </div>
                        <div class="bg-green-50 p-4 rounded-lg">
                            <div class="text-sm text-green-600">💰 Montant TVA</div>
                            <div class="text-xl font-bold text-green-800">{{ formaterPrix(formBordereau.montant_tva) }}
                            </div>
                        </div>
                        <div class="bg-purple-50 p-4 rounded-lg">
                            <div class="text-sm text-purple-600">💰 Montant TTC</div>
                            <div class="text-xl font-bold text-purple-800">{{ formaterPrix(formBordereau.montant_ttc) }}
                            </div>
                        </div>
                    </div>

                    <!-- Observations -->
                    <div v-if="formBordereau.observations" class="mb-6">
                        <h3 class="font-semibold text-gray-800 mb-2">📝 Observations</h3>
                        <div class="bg-gray-50 p-4 rounded-lg text-sm">
                            {{ formBordereau.observations }}
                        </div>
                    </div>

                    <!-- Espaces pour signatures -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-8 pt-6 border-t border-gray-300">
                        <div class="text-center">
                            <div class="border-t-2 border-gray-400 pt-2 mb-2"></div>
                            <div class="text-sm text-gray-600">Signature du livreur</div>
                        </div>
                        <div class="text-center">
                            <div class="border-t-2 border-gray-400 pt-2 mb-2"></div>
                            <div class="text-sm text-gray-600">Signature du client</div>
                        </div>
                        <div class="text-center">
                            <div class="border-t-2 border-gray-400 pt-2 mb-2"></div>
                            <div class="text-sm text-gray-600">Cachet de l'entreprise</div>
                        </div>
                    </div>
                </div>

                <!-- Boutons d'action -->
                <div class="flex justify-end space-x-3 p-6 border-t border-gray-200 no-print">
                    <button @click="afficherModalPrevisualisation = false"
                        class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded transition">
                        ❌ Fermer
                    </button>
                    <button @click="imprimerPrevisualisation"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded transition">
                        🖨️ Imprimer
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted, watch } from 'vue'
import axiosInstance from '@/lib/axios'

// État réactif
const clients = ref([])
const agences = ref([])
const transporteurs = ref([])
const bordereaux = ref([])
const detailsFacture = ref(null)

// Recherche intelligente
const rechercheFacture = ref('')
const suggestionsFactures = ref([])
const afficherSuggestions = ref(false)

// Modal de prévisualisation
const afficherModalPrevisualisation = ref(false)

// Liste des articles récupérés à la montée du composant
const tousLesArticles = ref([])

// Filtres
const filtres = reactive({
    recherche: '',
    statut: '',
    date_debut: '',
    date_fin: ''
})

// Statistiques
const stats = reactive({
    total_bordereaux: 0,
    bordereaux_valides: 0,
    bordereaux_en_attente: 0,
    livraisons_partielles: 0
})

// Formulaire
const formBordereau = reactive({
    date_bordereau: '',
    client_id: '',
    client_nom: '',
    agence_id: '',
    facture_id: '',
    numero_bordereau: '',
    adresse_livraison: '',
    contact_livraison: '',
    total_articles: 0,
    montant_ht: 0,
    montant_tva: 0,
    montant_ttc: 0,
    transporteur_id: '',
    date_livraison_prevue: '',
    heure_livraison: '',
    observations: '',
    lignes: []
})

// Méthodes
const getStatutClass = (statut: string) => {
    switch (statut) {
        case 'valide':
            return 'bg-green-100 text-green-800'
        case 'en_attente':
            return 'bg-yellow-100 text-yellow-800'
        case 'livre':
            return 'bg-blue-100 text-blue-800'
        case 'annule':
            return 'bg-red-100 text-red-800'
        default:
            return 'bg-gray-100 text-gray-800'
    }
}

const ouvrirModalBordereau = async () => {
    // Réinitialiser le formulaire
    Object.assign(formBordereau, {
        date_bordereau: new Date().toISOString().split('T')[0],
        client_id: '',
        client_nom: '',
        agence_id: '',
        facture_id: '',
        numero_bordereau: '',
        adresse_livraison: '',
        contact_livraison: '',
        total_articles: 0,
        montant_ht: 0,
        montant_tva: 0,
        montant_ttc: 0,
        transporteur_id: '',
        date_livraison_prevue: '',
        heure_livraison: '',
        observations: '',
        lignes: []
    })

    // Générer le numéro de bordereau
    await genererNumeroBordereau()

    // Réinitialiser les recherches
    rechercheFacture.value = ''
    suggestionsFactures.value = []
}

// Générer le numéro de bordereau
const genererNumeroBordereau = async () => {
    try {
        const response = await axiosInstance.get('/bordereaux-livraison/generer-numero')
        formBordereau.numero_bordereau = response.data.numero
    } catch (error) {
        console.error('Erreur lors de la génération du numéro:', error)
        formBordereau.numero_bordereau = 'BL-' + new Date().getFullYear() + '-' + String(Date.now()).slice(-4)
    }
}

// Recherche intelligente des factures
const rechercherFactures = async () => {
    if (rechercheFacture.value.length < 2) {
        suggestionsFactures.value = []
        return
    }

    try {
        const response = await axiosInstance.get('/factures/recherche', {
            params: { code: rechercheFacture.value }
        })
        suggestionsFactures.value = response.data
    } catch (error) {
        console.error('Erreur lors de la recherche des factures:', error)
        suggestionsFactures.value = []
    }
}

const selectionnerFacture = (facture) => {
    formBordereau.facture_id = facture.id
    rechercheFacture.value = facture.code_facture
    afficherSuggestions.value = false
    suggestionsFactures.value = []
    // Charger les détails de la facture
    chargerDetailsFacture(facture.id)
}

const chargerFacturesClient = async () => {
    // Cette méthode est appelée quand on change de client
    if (formBordereau.client_id) {
        const client = clients.value.find(c => c.id == formBordereau.client_id)
        if (client) {
            formBordereau.client_nom = client.nom
        }
    } else {
        formBordereau.client_nom = ''
    }

    // Réinitialiser la facture de référence
    rechercheFacture.value = ''
    formBordereau.facture_id = ''
    detailsFacture.value = null
}

const chargerDetailsFacture = async (factureId) => {
    if (!factureId) {
        detailsFacture.value = null
        return
    }

    try {
        const response = await axiosInstance.get(`/factures/${factureId}`)
        detailsFacture.value = response.data
    } catch (error) {
        console.error('Erreur lors du chargement des détails de la facture:', error)
        detailsFacture.value = null
    }
}

// Charger les articles par agence
const chargerArticlesAgence = async () => {
    if (!formBordereau.agence_id) {
        return
    }
    // Les articles seront chargés lors de la recherche
}

// Gestion des lignes
const ajouterLigne = () => {
    formBordereau.lignes.push({
        article_id: null,
        designation: '',
        code_article: '',
        quantite: 1,
        prix_unitaire: 0,
        taux_tva: 0,
        stock_disponible: 0,
        montant_ht: 0,
        montant_tva: 0,
        montant_ttc: 0,
        suggestions: []
    })
}

const chercherArticles = async (query, ligne) => {
    if (!query || query.length < 1) {
        ligne.suggestions = []
        return
    }

    try {
        // Debug: afficher les paramètres de recherche
        console.log('Paramètres de recherche:', {
            recherche: query,
            agence_id: formBordereau.agence_id
        })

        // Utiliser l'API de recherche au lieu du filtrage côté client
        const response = await axiosInstance.get('/articles/recherche', {
            params: {
                recherche: query,
                agence_id: formBordereau.agence_id
            }
        })

        console.log('Réponse de l\'API articles/recherche:', response.data)

        // Filtrer les articles déjà sélectionnés dans d'autres lignes
        const articlesDejaSelectionnes = formBordereau.lignes
            .filter((l, idx) => idx !== formBordereau.lignes.indeXAF(ligne) && l.designation)
            .map(l => l.designation)

        // Filtrer les articles déjà sélectionnés
        const articlesFiltres = response.data.filter(article =>
            !articlesDejaSelectionnes.includes(article.designation)
        )

        ligne.suggestions = articlesFiltres.slice(0, 10)
        console.log('Suggestions trouvées via API:', ligne.suggestions)
    } catch (error) {
        console.error('Erreur lors de la recherche d\'articles:', error)
        console.error('Détails de l\'erreur:', error.response?.data || error.message)
        ligne.suggestions = []
    }
}

const masquerSuggestions = (ligne) => {
    setTimeout(() => {
        ligne.suggestions = []
    }, 200)
}

const choisirArticle = (index, article) => {
    // Empêcher la sélection d'articles en rupture de stock
    if (article.stock <= 0) {
        alert(`Impossible de sélectionner "${article.designation}" : Article en rupture de stock`)
        return
    }

    const ligne = formBordereau.lignes[index]
    ligne.article_id = article.id
    ligne.designation = article.designation
    ligne.code_article = article.code_article
    ligne.prix_unitaire = article.prix_vente || 0
    ligne.taux_tva = article.taux_tva || 0
    ligne.stock_disponible = article.stock || 0
    ligne.suggestions = []

    // Calculer automatiquement les montants de la ligne
    calculerMontantLigne(ligne)
}

const calculerMontantLigne = (ligne) => {
    if (!ligne) return

    const montantHT = ligne.quantite * ligne.prix_unitaire
    const tauxTVA = ligne.taux_tva / 100 // Convertir le pourcentage en décimal
    const montantTVA = montantHT * tauxTVA
    const montantTTC = montantHT + montantTVA

    ligne.montant_ht = montantHT
    ligne.montant_tva = montantTVA
    ligne.montant_ttc = montantTTC

    // Recalculer les totaux après chaque modification de ligne
    calculerTotaux()
}

const formaterPrix = (prix) => {
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(prix)
}

const supprimerLigne = (index) => {
    formBordereau.lignes.splice(index, 1)
    calculerTotaux()
}

const calculerTotaux = () => {
    let totalArticles = 0
    let montantHT = 0
    let montantTVA = 0
    let montantTTC = 0

    formBordereau.lignes.forEach(ligne => {
        totalArticles += ligne.quantite
        montantHT += ligne.montant_ht
        montantTVA += ligne.montant_tva
        montantTTC += ligne.montant_ttc
    })

    formBordereau.total_articles = totalArticles
    formBordereau.montant_ht = montantHT
    formBordereau.montant_tva = montantTVA
    formBordereau.montant_ttc = montantTTC
}

// Fermer les suggestions quand on clique ailleurs
const fermerSuggestions = () => {
    afficherSuggestions.value = false
}

// Ajouter un event listener pour fermer les suggestions
onMounted(() => {
    document.addEventListener('click', fermerSuggestions)
})

const creerBordereau = async () => {
    // Validation
    const erreurs = []

    // Vérifier qu'il y a au moins un article
    if (formBordereau.lignes.length === 0) {
        erreurs.push('Veuillez ajouter au moins un article')
    }

    // Vérifier que tous les articles ont un nom
    const articlesSansNom = formBordereau.lignes.filter(ligne => !ligne.designation.trim())
    if (articlesSansNom.length > 0) {
        erreurs.push('Tous les articles doivent avoir un nom')
    }

    // Vérifier si tous les articles ont un stock suffisant
    const articlesSansStock = formBordereau.lignes.filter(ligne =>
        ligne.stock_disponible !== undefined && ligne.quantite > ligne.stock_disponible
    )
    if (articlesSansStock.length > 0) {
        const nomsArticles = articlesSansStock.map(ligne => ligne.designation).join(', ')
        alert(`Impossible de valider le bordereau. Les articles suivants dépassent le stock disponible : ${nomsArticles}`)
        return
    }

    if (erreurs.length > 0) {
        alert('Erreurs de validation :\n' + erreurs.join('\n'))
        return
    }

    try {
        const response = await axiosInstance.post('/bordereaux-livraison', formBordereau)
        alert('Bordereau créé avec succès!')
        await chargerDonnees()
        ouvrirModalBordereau()
    } catch (error) {
        console.error('Erreur lors de la création:', error)
        alert('Erreur lors de la création du bordereau')
    }
}

const annulerBordereau = () => {
    ouvrirModalBordereau()
}

const previsualiserBordereau = () => {
    // Ouvrir la modal de prévisualisation
    afficherModalPrevisualisation.value = true
}

const voirDetails = (bordereau: any) => {
    console.log('Voir détails:', bordereau)
}

const imprimerBordereau = (bordereau: any) => {
    console.log('Imprimer bordereau:', bordereau)
    alert('Impression en cours...')
}

const imprimerPrevisualisation = () => {
    // Ouvrir la fenêtre d'impression du navigateur
    window.print()
}

const validerBordereau = async (bordereau: any) => {
    try {
        await axiosInstance.put(`/bordereaux-livraison/${bordereau.id}/valider`)
        await chargerDonnees()
        alert('Bordereau validé avec succès!')
    } catch (error) {
        console.error('Erreur lors de la validation:', error)
        alert('Erreur lors de la validation')
    }
}

// Timer pour la recherche dynamique
let searchTimer: NodeJS.Timeout | null = null

const rechercheDynamique = () => {
    // Annuler le timer précédent
    if (searchTimer) {
        clearTimeout(searchTimer)
    }

    // Créer un nouveau timer pour éviter trop de requêtes
    searchTimer = setTimeout(() => {
        chargerDonnees()
    }, 300) // Délai de 300ms
}

const chargerDonnees = async () => {
    try {
        // Paramètres de requête pour les filtres
        const params = {
            recherche: filtres.recherche,
            statut: filtres.statut,
            date_debut: filtres.date_debut,
            date_fin: filtres.date_fin
        }

        // Charger les clients
        const clientsRes = await axiosInstance.get('/clients')
        clients.value = clientsRes.data

        // Charger les agences
        const agencesRes = await axiosInstance.get('/agences')
        agences.value = agencesRes.data

        // Charger les articles (seulement les actifs)
        const articlesRes = await axiosInstance.get('/articles')
        tousLesArticles.value = articlesRes.data.filter(article => article.actif === true)

        // Charger les transporteurs
        const transporteursRes = await axiosInstance.get('/transporteurs')
        transporteurs.value = transporteursRes.data

        // Charger les bordereaux avec filtres
        const bordereauxRes = await axiosInstance.get('/bordereaux-livraison', { params })
        bordereaux.value = bordereauxRes.data

        // Charger les statistiques
        const statsRes = await axiosInstance.get('/bordereaux-livraison/statistiques')
        Object.assign(stats, statsRes.data)

    } catch (error) {
        console.error('Erreur lors du chargement des données:', error)
    }
}

// Watcher pour recalculer les totaux automatiquement
watch(() => formBordereau.lignes, () => {
    calculerTotaux()
}, { deep: true })

// Chargement initial
onMounted(async () => {
    await chargerDonnees()
})
</script>

<style module>
.input {
    @apply w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500;
}

/* Styles pour l'impression */
@media print {
    body * {
        visibility: hidden;
    }

    .modal-print-content,
    .modal-print-content * {
        visibility: visible;
    }

    .modal-print-content {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }

    .no-print {
        display: none !important;
    }
}
</style>