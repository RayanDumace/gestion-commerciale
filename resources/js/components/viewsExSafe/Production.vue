<template>
    <div class="min-h-screen bg-gray-50 py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- En-tête -->
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-900">Gestion de la Production</h1>
                <p class="mt-2 text-gray-600">Suivez et enregistrez vos productions d'articles</p>
            </div>

            <!-- Bouton Ajouter -->
            <div class="mb-6 flex justify-between items-center">
                <button @click="nouvelleProduction"
                    class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg font-medium transition-colors">
                    + Nouvelle Production
                </button>
                <div class="flex gap-2">
                    <button @click="exporterCSV"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors">
                        📊 Export CSV
                    </button>
                    <button @click="afficherStatistiques"
                        class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg transition-colors">
                        📈 Statistiques
                    </button>
                </div>
            </div>

            <!-- Filtres avancés -->
            <div class="bg-white p-6 rounded-lg shadow mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">🔍 Filtres avancés</h3>
                    <button @click="reinitialiserFiltres"
                        class="bg-gray-500 hover:bg-gray-600 text-white px-3 py-1 rounded text-sm transition-colors">
                        🔄 Réinitialiser
                    </button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Recherche</label>
                        <input v-model="filtres.recherche" placeholder="Numéro, article, ordre..."
                            class="w-full border p-2 rounded focus:ring-2 focus:ring-green-500 focus:border-green-500" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Statut</label>
                        <select v-model="filtres.statut"
                            class="w-full border p-2 rounded focus:ring-2 focus:ring-green-500 focus:border-green-500">
                            <option value="">Tous</option>
                            <option value="en_cours">En cours</option>
                            <option value="termine">Terminé</option>
                            <option value="annule">Annulé</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Article produit</label>
                        <select v-model="filtres.article_id"
                            class="w-full border p-2 rounded focus:ring-2 focus:ring-green-500 focus:border-green-500">
                            <option value="">Tous</option>
                            <option v-for="article in articles" :key="article.id" :value="article.id">
                                {{ article.libelle || article.nom }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Période</label>
                        <select v-model="filtres.periode"
                            class="w-full border p-2 rounded focus:ring-2 focus:ring-green-500 focus:border-green-500">
                            <option value="">Toutes</option>
                            <option value="aujourd_hui">Aujourd'hui</option>
                            <option value="cette_semaine">Cette semaine</option>
                            <option value="ce_mois">Ce mois</option>
                            <option value="ce_trimestre">Ce trimestre</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Formulaire Modal -->
            <div v-if="afficherModal"
                class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
                <div class="bg-white rounded-lg p-8 max-w-6xl w-full mx-4 max-h-[90vh] overflow-y-auto">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-bold text-gray-900">
                            {{ productionEditee ? 'Modifier' : 'Nouvelle' }} Production
                        </h2>
                        <button @click="fermerModal" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <form @submit.prevent="sauverProduction" class="space-y-6">
                        <!-- Informations de base -->
                        <div class="bg-blue-50 p-4 rounded-lg">
                            <h3 class="text-lg font-semibold mb-4 text-blue-800">📋 Informations de base</h3>
                            <div class="grid md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Numéro de production
                                        *</label>
                                    <div class="flex gap-2">
                                        <input v-model="form.numero" type="text" required maxlength="20" readonly
                                            class="flex-1 border border-gray-300 p-3 rounded-lg bg-gray-100 transition-all"
                                            placeholder="PROD20240001" />
                                        <button v-if="!productionEditee" type="button" @click="genererNumero"
                                            class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-3 rounded-lg transition-colors">
                                            🔄 Régénérer
                                        </button>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Ordre de
                                        production</label>
                                    <select v-model="form.ordre_production_id" @change="chargerOrdreProduction"
                                        class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all">
                                        <option value="">Sélectionner un ordre en attente (optionnel)</option>
                                        <option v-for="ordre in ordresProduction" :key="ordre.id" :value="ordre.id">
                                            {{ ordre.numero_ordre }} - {{ getArticleLibelle(ordre.article_produit_id) }}
                                        </option>
                                    </select>
                                    <p class="text-xs text-gray-500 mt-1">Seuls les ordres de production en attente sont
                                        affichés</p>
                                </div>
                            </div>
                            <div class="grid md:grid-cols-3 gap-6 mt-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Article à produire
                                        *</label>
                                    <select v-model="form.article_id" required @change="chargerComposants"
                                        class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all">
                                        <option value="">Sélectionner un article</option>
                                        <option v-for="article in articles" :key="article.id" :value="article.id">
                                            {{ article.libelle || article.nom }} ({{ article.code }})
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Quantité produite
                                        *</label>
                                    <input v-model.number="form.quantite_produite" type="number" min="1" required
                                        class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                        placeholder="100" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Date de production
                                        *</label>
                                    <input v-model="form.date_production" type="date" required
                                        class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all" />
                                </div>
                            </div>
                        </div>

                        <!-- Consommation des composants -->
                        <div class="bg-green-50 p-4 rounded-lg">
                            <h3 class="text-lg font-semibold mb-4 text-green-800">🧩 Consommation des composants</h3>
                            <div v-if="composants.length > 0" class="space-y-4">
                                <div v-for="(composant, index) in composants" :key="index"
                                    class="grid md:grid-cols-4 gap-4 p-3 bg-white rounded border">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Article</label>
                                        <input v-model="composant.article_libelle" readonly
                                            class="w-full border border-gray-300 p-2 rounded bg-gray-100" />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Quantité
                                            nécessaire</label>
                                        <input v-model="composant.quantite_necessaire" type="number" readonly
                                            class="w-full border border-gray-300 p-2 rounded bg-gray-100" />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Quantité
                                            consommée</label>
                                        <input v-model.number="composant.quantite_consommee" type="number" min="0"
                                            step="0.01" required
                                            class="w-full border border-gray-300 p-2 rounded focus:ring-2 focus:ring-green-500 focus:border-green-500" />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Stock
                                            disponible</label>
                                        <input v-model="composant.stock_disponible" type="number" readonly
                                            class="w-full border border-gray-300 p-2 rounded bg-gray-100" />
                                    </div>
                                </div>
                            </div>
                            <div v-else class="text-center py-4 text-gray-500">
                                Sélectionnez un article pour voir les composants nécessaires
                            </div>
                        </div>

                        <!-- Coûts de production -->
                        <div class="bg-orange-50 p-4 rounded-lg">
                            <h3 class="text-lg font-semibold mb-4 text-orange-800">💰 Coûts de production</h3>
                            <div class="grid md:grid-cols-4 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Coût matières
                                        premières</label>
                                    <input v-model.number="form.cout_materiaux" type="number" min="0" step="0.01"
                                        class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                        placeholder="0.00" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Coût main
                                        d'œuvre</label>
                                    <input v-model.number="form.cout_main_oeuvre" type="number" min="0" step="0.01"
                                        class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                        placeholder="0.00" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Coût indirect</label>
                                    <input v-model.number="form.cout_indirect" type="number" min="0" step="0.01"
                                        class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                        placeholder="0.00" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Coût total</label>
                                    <input v-model="coutTotal" type="number" readonly
                                        class="w-full border border-gray-300 p-3 rounded-lg bg-gray-100" />
                                </div>
                            </div>
                        </div>

                        <!-- Qualité et contrôle -->
                        <div class="bg-purple-50 p-4 rounded-lg">
                            <h3 class="text-lg font-semibold mb-4 text-purple-800">🔍 Qualité et contrôle</h3>
                            <div class="grid md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Quantité
                                        conforme</label>
                                    <input v-model.number="form.quantite_conforme" type="number" min="0" step="0.01"
                                        class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                        placeholder="0.00" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Quantité
                                        défectueuse</label>
                                    <input v-model.number="form.quantite_defectueuse" type="number" min="0" step="0.01"
                                        class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                        placeholder="0.00" />
                                </div>
                            </div>
                            <div class="mt-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Observations qualité</label>
                                <textarea v-model="form.observations_qualite" rows="3"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                    placeholder="Observations sur la qualité de la production"></textarea>
                            </div>
                        </div>

                        <!-- Stockage -->
                        <div class="bg-indigo-50 p-4 rounded-lg">
                            <h3 class="text-lg font-semibold mb-4 text-indigo-800">📦 Stockage</h3>
                            <div class="grid md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Entrepôt de
                                        destination</label>
                                    <select v-model="form.entrepot_id"
                                        class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all">
                                        <option value="">Sélectionner un entrepôt</option>
                                        <option v-for="entrepot in entrepots" :key="entrepot.id" :value="entrepot.id">
                                            {{ entrepot.nom }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Emplacement</label>
                                    <input v-model="form.emplacement" type="text"
                                        class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                        placeholder="Zone, rayon, étagère..." />
                                </div>
                            </div>
                        </div>

                        <!-- Statut et validation -->
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h3 class="text-lg font-semibold mb-4 text-gray-800">✅ Statut et validation</h3>
                            <div class="grid md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Statut</label>
                                    <select v-model="form.statut" required
                                        class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all">
                                        <option value="en_cours">En cours</option>
                                        <option value="termine">Terminé</option>
                                        <option value="annule">Annulé</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Responsable</label>
                                    <select v-model="form.responsable_id"
                                        class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all">
                                        <option value="">Sélectionner un responsable</option>
                                        <option v-for="user in utilisateurs" :key="user.id" :value="user.id">
                                            {{ user.name }}
                                        </option>
                                    </select>
                                </div>
                            </div>
                            <div class="mt-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                                <textarea v-model="form.notes" rows="3"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                    placeholder="Notes supplémentaires sur la production"></textarea>
                            </div>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="flex justify-end gap-4 pt-6 border-t">
                            <button type="button" @click="fermerModal"
                                class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                                Annuler
                            </button>
                            <button type="submit"
                                class="px-6 py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition-colors">
                                {{ productionEditee ? 'Modifier' : 'Créer' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Liste des productions -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <div class="flex justify-between items-center">
                        <h3 class="text-lg font-medium text-gray-900">
                            Productions
                            <span class="text-sm text-gray-500 ml-2">({{ productionsFiltrees.length }} résultat{{
                                productionsFiltrees.length > 1 ? 's' : '' }})</span>
                        </h3>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Numéro</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Article</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Quantité</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Date</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Coût total</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Statut</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="production in productionsFiltrees" :key="production?.id || index"
                                class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    {{ production?.numero || 'N/A' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <div>
                                        <div class="font-medium">{{ getArticleLibelle(production?.article_id) }}
                                        </div>
                                        <div v-if="production?.ordre_production_id" class="text-gray-500 text-xs">
                                            Ordre: {{ getOrdreNumero(production.ordre_production_id) }}
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <div>
                                        <div>{{ production?.quantite_produite || 0 }}</div>
                                        <div v-if="production?.quantite_conforme" class="text-xs text-green-600">
                                            Conforme: {{ production.quantite_conforme }}
                                        </div>
                                        <div v-if="production?.quantite_defectueuse" class="text-xs text-red-600">
                                            Défectueux: {{ production.quantite_defectueuse }}
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ formatDate(production?.date_production) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ formatPrix(production?.cout_total) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getStatutClass(production?.statut)"
                                        class="px-2 py-1 text-xs font-medium rounded-full">
                                        {{ getStatutLabel(production?.statut) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex space-x-2">
                                        <button @click="voirDetails(production)"
                                            class="text-blue-600 hover:text-blue-900">Détails</button>
                                        <button @click="editerProduction(production)"
                                            class="text-green-600 hover:text-green-900">Modifier</button>
                                        <button @click="confirmerSuppression(production)"
                                            class="text-red-600 hover:text-red-900">Supprimer</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="productionsFiltrees.length === 0" class="text-center py-8 text-gray-500">
                    Aucune production trouvée
                </div>
            </div>
        </div>

        <!-- Modal Détails Production -->
        <div v-if="afficherModalDetails"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg p-8 max-w-4xl w-full mx-4 max-h-[90vh] overflow-y-auto">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold text-gray-900">
                        Détails de la Production
                    </h2>
                    <button @click="fermerModalDetails" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <div v-if="productionDetails" class="space-y-6">
                    <!-- En-tête avec actions -->
                    <div class="bg-blue-50 p-4 rounded-lg">
                        <div class="flex justify-between items-center">
                            <div>
                                <h3 class="text-xl font-semibold text-blue-800">
                                    {{ productionDetails.numero }}
                                </h3>
                                <p class="text-blue-600">
                                    {{ getArticleLibelle(productionDetails.article_id) }}
                                </p>
                            </div>
                            <div class="flex gap-2">
                                <button v-if="productionDetails.statut === 'en_attente'"
                                    @click="demarrerProduction(productionDetails)"
                                    class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition-colors">
                                    🚀 Démarrer
                                </button>
                                <button v-if="productionDetails.statut === 'en_cours'"
                                    @click="finirProduction(productionDetails)"
                                    class="bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 rounded-lg transition-colors">
                                    ✅ Terminer
                                </button>
                                <span :class="getStatutClass(productionDetails.statut)"
                                    class="px-3 py-2 text-sm font-medium rounded-full">
                                    {{ getStatutLabel(productionDetails.statut) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Informations de base -->
                    <div class="grid md:grid-cols-2 gap-6">
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h4 class="font-semibold mb-3 text-gray-800">📋 Informations de base</h4>
                            <div class="space-y-2 text-sm">
                                <div><strong>Numéro:</strong> {{ productionDetails.numero }}</div>
                                <div><strong>Article:</strong> {{ getArticleLibelle(productionDetails.article_id) }}
                                </div>
                                <div><strong>Quantité produite:</strong> {{ productionDetails.quantite_produite }}</div>
                                <div><strong>Date de production:</strong> {{
                                    formatDate(productionDetails.date_production) }}</div>
                                <div v-if="productionDetails.ordre_production_id">
                                    <strong>Ordre de production:</strong> {{
                                        getOrdreNumero(productionDetails.ordre_production_id) }}
                                </div>
                            </div>
                        </div>

                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h4 class="font-semibold mb-3 text-gray-800">⏰ Horaires</h4>
                            <div class="space-y-2 text-sm">
                                <div v-if="productionDetails.heure_debut">
                                    <strong>Heure de début:</strong> {{ productionDetails.heure_debut }}
                                </div>
                                <div v-if="productionDetails.heure_fin">
                                    <strong>Heure de fin:</strong> {{ productionDetails.heure_fin }}
                                </div>
                                <div v-if="!productionDetails.heure_debut && !productionDetails.heure_fin">
                                    <em class="text-gray-500">Aucun horaire enregistré</em>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Coûts -->
                    <div class="bg-orange-50 p-4 rounded-lg">
                        <h4 class="font-semibold mb-3 text-orange-800">💰 Coûts de production</h4>
                        <div class="grid md:grid-cols-3 gap-4 text-sm">
                            <div><strong>Coût matières:</strong> {{ formatPrix(productionDetails.cout_materiaux) }}
                            </div>
                            <div><strong>Coût main d'œuvre:</strong> {{ formatPrix(productionDetails.cout_main_oeuvre)
                            }}</div>
                            <div><strong>Coût indirect:</strong> {{ formatPrix(productionDetails.cout_indirect) }}</div>
                            <div class="md:col-span-3 border-t pt-2">
                                <strong>Coût total:</strong> {{ formatPrix(productionDetails.cout_total) }}
                            </div>
                        </div>
                    </div>

                    <!-- Qualité -->
                    <div class="bg-purple-50 p-4 rounded-lg">
                        <h4 class="font-semibold mb-3 text-purple-800">🔍 Contrôle qualité</h4>
                        <div class="grid md:grid-cols-2 gap-4 text-sm">
                            <div><strong>Quantité conforme:</strong> {{ productionDetails.quantite_conforme || 0 }}
                            </div>
                            <div><strong>Quantité défectueuse:</strong> {{ productionDetails.quantite_defectueuse || 0
                            }}</div>
                        </div>
                        <div v-if="productionDetails.observations_qualite" class="mt-3">
                            <strong>Observations:</strong>
                            <p class="text-gray-700 mt-1">{{ productionDetails.observations_qualite }}</p>
                        </div>
                    </div>

                    <!-- Stockage -->
                    <div class="bg-indigo-50 p-4 rounded-lg">
                        <h4 class="font-semibold mb-3 text-indigo-800">📦 Stockage</h4>
                        <div class="grid md:grid-cols-2 gap-4 text-sm">
                            <div v-if="productionDetails.entrepot_id">
                                <strong>Entrepôt:</strong> {{ productionDetails.entrepot_id }}
                            </div>
                            <div v-if="productionDetails.emplacement">
                                <strong>Emplacement:</strong> {{ productionDetails.emplacement }}
                            </div>
                            <div v-if="!productionDetails.entrepot_id && !productionDetails.emplacement">
                                <em class="text-gray-500">Aucune information de stockage</em>
                            </div>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div v-if="productionDetails.notes" class="bg-gray-50 p-4 rounded-lg">
                        <h4 class="font-semibold mb-3 text-gray-800">📝 Notes</h4>
                        <p class="text-gray-700">{{ productionDetails.notes }}</p>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex justify-end gap-4 pt-6 border-t">
                        <button @click="fermerModalDetails"
                            class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                            Fermer
                        </button>
                        <button @click="editerProduction(productionDetails)"
                            class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                            Modifier
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import axiosInstance from '@/lib/axios'
import { getDownloadUrl } from '@/utils/url';

// État réactif
const productions = ref([])
const articles = ref([])
const ordresProduction = ref([])
const entrepots = ref([])
const utilisateurs = ref([])
const afficherModal = ref(false)
const afficherModalDetails = ref(false)
const productionEditee = ref(null)
const productionDetails = ref(null)
const composants = ref([])

// Filtres
const filtres = ref({
    recherche: '',
    statut: '',
    article_id: '',
    periode: ''
})

// Formulaire
const form = ref({
    numero: '',
    ordre_production_id: '',
    article_id: '',
    quantite_produite: 1,
    date_production: '',
    heure_debut: '',
    heure_fin: '',
    cout_materiaux: 0,
    cout_main_oeuvre: 0,
    cout_indirect: 0,
    quantite_conforme: 0,
    quantite_defectueuse: 0,
    observations_qualite: '',
    entrepot_id: '',
    emplacement: '',
    statut: 'en_cours',
    responsable_id: '',
    notes: ''
})

const coutTotal = computed(() => {
    return (form.value.cout_materiaux || 0) + (form.value.cout_main_oeuvre || 0) + (form.value.cout_indirect || 0)
})

// Méthodes
const chargerDonnees = async () => {
    try {
        const [articlesRes, ordresRes, productionsRes] = await Promise.all([
            axiosInstance.get('/articles'),
            axiosInstance.get('/api/ordres-production?statut=en_attente'),
            axiosInstance.get('/api/productions')
        ])

        articles.value = articlesRes.data
        ordresProduction.value = ordresRes.data
        productions.value = productionsRes.data.data || productionsRes.data || []
        entrepots.value = []
        utilisateurs.value = []
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error)
        // Initialiser avec des tableaux vides en cas d'erreur
        productions.value = []
        articles.value = []
        ordresProduction.value = []
        entrepots.value = []
        utilisateurs.value = []
    }
}

const nouvelleProduction = async () => {
    productionEditee.value = null
    reinitialiserForm()
    afficherModal.value = true

    // Générer automatiquement le numéro de production
    try {
        await genererNumero()
    } catch (error) {
        console.error('Erreur lors de la génération du numéro:', error)
        // En cas d'erreur, on peut quand même continuer
    }
}

const editerProduction = (production) => {
    if (!production) return
    productionEditee.value = production
    form.value = { ...production }
    // Charger les composants de la production
    chargerComposantsProduction(production.id)
    afficherModal.value = true
    // Fermer le modal de détails si ouvert
    afficherModalDetails.value = false
}

const fermerModal = () => {
    afficherModal.value = false
    productionEditee.value = null
    reinitialiserForm()
}

const reinitialiserForm = () => {
    form.value = {
        numero: '',
        ordre_production_id: '',
        article_id: '',
        quantite_produite: 1,
        date_production: '',
        heure_debut: '',
        heure_fin: '',
        cout_materiaux: 0,
        cout_main_oeuvre: 0,
        cout_indirect: 0,
        quantite_conforme: 0,
        quantite_defectueuse: 0,
        observations_qualite: '',
        entrepot_id: '',
        emplacement: '',
        statut: 'en_cours',
        responsable_id: '',
        notes: ''
    }
    composants.value = []
}

const genererNumero = async () => {
    try {
        const response = await axiosInstance.get('/api/productions/generer-numero')
        form.value.numero = response.data.numero
    } catch (error) {
        console.error('Erreur lors de la génération du numéro:', error)
    }
}

const chargerOrdreProduction = async () => {
    if (form.value.ordre_production_id) {
        try {
            const response = await axiosInstance.get(`/api/ordres-production/${form.value.ordre_production_id}`)
            const ordre = response.data
            form.value.article_id = ordre.article_produit_id
            form.value.quantite_produite = ordre.quantite_a_produire
            await chargerComposants()
        } catch (error) {
            console.error('Erreur lors du chargement de l\'ordre:', error)
        }
    }
}

const chargerComposants = async () => {
    if (form.value.article_id) {
        try {
            const response = await axiosInstance.get(`/api/articles/${form.value.article_id}/composants`)
            composants.value = response.data.map(comp => ({
                article_id: comp.article_id,
                article_libelle: comp.article_libelle,
                quantite_necessaire: comp.quantite_necessaire * form.value.quantite_produite,
                quantite_consommee: 0,
                stock_disponible: comp.stock_disponible || 0
            }))
        } catch (error) {
            console.error('Erreur lors du chargement des composants:', error)
            composants.value = []
        }
    }
}

const chargerComposantsProduction = async (productionId) => {
    try {
        // Pour l'instant, on initialise avec un tableau vide
        composants.value = []
    } catch (error) {
        console.error('Erreur lors du chargement des composants:', error)
        composants.value = []
    }
}

// Méthodes utilitaires
const getArticleLibelle = (articleId) => {
    if (!articleId) return 'N/A'
    const article = articles.value.find(a => a.id === articleId)
    return article ? (article.libelle || article.nom) : 'Article inconnu'
}

const getOrdreNumero = (ordreId) => {
    if (!ordreId) return 'N/A'
    const ordre = ordresProduction.value.find(o => o.id === ordreId)
    return ordre ? ordre.numero_ordre : 'Ordre inconnu'
}

const formatDate = (date) => {
    if (!date) return '-'
    return new Date(date).toLocaleDateString('fr-FR')
}

const formatPrix = (prix) => {
    if (!prix) return '0 FCFA'
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XOF'
    }).format(prix)
}

const getStatutLabel = (statut) => {
    const labels = {
        'en_cours': 'En cours',
        'termine': 'Terminé',
        'annule': 'Annulé',
        'en_attente': 'En attente'
    }
    return labels[statut] || statut
}

const getStatutClass = (statut) => {
    const classes = {
        'en_cours': 'bg-blue-100 text-blue-800',
        'termine': 'bg-green-100 text-green-800',
        'annule': 'bg-red-100 text-red-800',
        'en_attente': 'bg-yellow-100 text-yellow-800'
    }
    return classes[statut] || 'bg-gray-100 text-gray-800'
}

const voirDetails = (production) => {
    if (!production) return
    console.log('Voir détails de la production:', production)
    productionDetails.value = production
    afficherModalDetails.value = true
}

const fermerModalDetails = () => {
    afficherModalDetails.value = false
    productionDetails.value = null
}

const demarrerProduction = async (production) => {
    if (!production) return
    if (!confirm(`Êtes-vous sûr de vouloir démarrer la production "${production.numero}" ?`)) {
        return
    }

    try {
        const response = await axiosInstance.put(`/api/productions/${production.id}`, {
            ...production,
            statut: 'en_cours',
            heure_debut: new Date().toTimeString().slice(0, 5)
        })

        // Mettre à jour la production dans la liste
        const index = productions.value.findIndex(p => p.id === production.id)
        if (index > -1) {
            productions.value[index] = response.data
        }

        // Mettre à jour les détails si le modal est ouvert
        if (productionDetails.value && productionDetails.value.id === production.id) {
            productionDetails.value = response.data
        }

        alert('Production démarrée avec succès !')
    } catch (error) {
        console.error('Erreur lors du démarrage:', error)
        alert('Erreur lors du démarrage de la production')
    }
}

const finirProduction = async (production) => {
    if (!production) return
    if (!confirm(`Êtes-vous sûr de vouloir terminer la production "${production.numero}" ?`)) {
        return
    }

    try {
        const response = await axiosInstance.put(`/api/productions/${production.id}`, {
            ...production,
            statut: 'termine',
            heure_fin: new Date().toTimeString().slice(0, 5)
        })

        // Mettre à jour la production dans la liste
        const index = productions.value.findIndex(p => p.id === production.id)
        if (index > -1) {
            productions.value[index] = response.data
        }

        // Mettre à jour les détails si le modal est ouvert
        if (productionDetails.value && productionDetails.value.id === production.id) {
            productionDetails.value = response.data
        }

        alert('Production terminée avec succès !')
    } catch (error) {
        console.error('Erreur lors de la finalisation:', error)
        alert('Erreur lors de la finalisation de la production')
    }
}





// Computed properties
const productionsFiltrees = computed(() => {
    let result = productions.value || []

    if (filtres.value.recherche) {
        const recherche = filtres.value.recherche.toLowerCase()
        result = result.filter(p =>
            p && (p.numero?.toLowerCase().includes(recherche) ||
                getArticleLibelle(p.article_id).toLowerCase().includes(recherche))
        )
    }

    if (filtres.value.statut) {
        result = result.filter(p => p && p.statut === filtres.value.statut)
    }

    if (filtres.value.article_id) {
        result = result.filter(p => p && p.article_id === filtres.value.article_id)
    }

    return result
})

const sauverProduction = async () => {
    try {
        // Protection contre les soumissions multiples
        const submitButton = document.querySelector('button[type="submit"]')
        if (submitButton) {
            submitButton.disabled = true
            submitButton.textContent = 'Enregistrement...'
        }

        const dataToSend = {
            ...form.value,
            composants: composants.value
        }

        console.log('Données envoyées:', dataToSend)

        let response
        if (productionEditee.value) {
            response = await axiosInstance.put(`/api/productions/${productionEditee.value.id}`, dataToSend)
            const index = productions.value.findIndex(p => p.id === productionEditee.value.id)
            productions.value[index] = response.data
        } else {
            response = await axiosInstance.post('/api/productions', dataToSend)
            productions.value.push(response.data)
        }

        fermerModal()
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error)
        console.error('Response data:', error.response?.data)

        // Gestion spécifique des erreurs de validation
        if (error.response?.data?.errors) {
            const errors = error.response.data.errors
            let errorMessage = 'Erreurs de validation:\n'

            for (const [field, messages] of Object.entries(errors)) {
                errorMessage += `- ${field}: ${messages.join(', ')}\n`
            }

            alert(errorMessage)
        } else if (error.response?.data?.message) {
            alert('Erreur: ' + error.response.data.message)
        } else {
            alert('Erreur lors de la sauvegarde: ' + error.message)
        }
    } finally {
        // Réactiver le bouton
        const submitButton = document.querySelector('button[type="submit"]')
        if (submitButton) {
            submitButton.disabled = false
            submitButton.textContent = productionEditee.value ? 'Modifier' : 'Créer'
        }
    }
}

const confirmerSuppression = async (production) => {
    if (!production) return
    if (!confirm(`Êtes-vous sûr de vouloir supprimer la production "${production.numero_production || 'cette production'}" ?`)) {
        return
    }

    try {
        await axiosInstance.delete(`/api/productions/${production.id}`)
        const index = productions.value.findIndex(p => p.id === production.id)
        if (index > -1) {
            productions.value.splice(index, 1)
        }
    } catch (error) {
        console.error('Erreur lors de la suppression:', error)
        if (error.response?.data?.message) {
            alert(error.response.data.message)
        }
    }
}

const reinitialiserFiltres = () => {
    filtres.value = {
        recherche: '',
        statut: '',
        article_id: '',
        periode: ''
    }
}

const exporterCSV = async () => {
    try {
        const response = await axiosInstance.get('/api/productions/export/csv', {
            responseType: 'blob'
        })

        const url = window.URL.createObjectURL(new Blob([response.data]))
        const link = document.createElement('a')
        link.href = url
        link.setAttribute('download', `productions_${new Date().toISOString().split('T')[0]}.csv`)
        document.body.appendChild(link)
        link.click()
        link.remove()
    } catch (error) {
        console.error('Erreur lors de l\'export:', error)
        alert('Erreur lors de l\'export CSV')
    }
}

const afficherStatistiques = async () => {
    try {
        const response = await axiosInstance.get('/api/productions/statistiques')
        // Implémenter l'affichage des statistiques
        console.log('Statistiques:', response.data)
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques:', error)
    }
}

// Initialisation
onMounted(() => {
    chargerDonnees()
})
</script>
