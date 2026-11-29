<template>
    <div class="min-h-screen bg-gray-50 py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <!-- En-tête -->
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-900">Gestion de la Production</h1>
                <p class="mt-2 text-gray-600">Suivez et enregistrez vos productions d'articles</p>
            </div>

            <!-- Bouton Ajouter -->
            <div class="mb-6 flex items-center justify-between">
                <button
                    @click="nouvelleProduction"
                    class="rounded-lg bg-green-600 px-6 py-3 font-medium text-white transition-colors hover:bg-green-700"
                >
                    + Nouvelle Production
                </button>
                <div class="flex gap-2">
                    <button @click="exporterCSV" class="rounded-lg bg-blue-600 px-4 py-2 text-white transition-colors hover:bg-blue-700">
                        📊 Export CSV
                    </button>
                    <button @click="afficherStatistiques" class="rounded-lg bg-purple-600 px-4 py-2 text-white transition-colors hover:bg-purple-700">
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
                            placeholder="Numéro, article, ordre..."
                            class="w-full rounded border p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Statut</label>
                        <select v-model="filtres.statut" class="w-full rounded border p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500">
                            <option value="">Tous</option>
                            <option value="en_cours">En cours</option>
                            <option value="termine">Terminé</option>
                            <option value="annule">Annulé</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Article produit</label>
                        <select
                            v-model="filtres.article_uuid"
                            class="w-full rounded border p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                        >
                            <option value="">Tous</option>
                            <option v-for="article in articles" :key="identifiant(article)" :value="identifiant(article)">
                                {{ article.nom || article.libelle }}
                            </option>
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

            <!-- Formulaire Modal -->
            <div v-if="afficherModal" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
                <div class="mx-4 max-h-[90vh] w-full max-w-6xl overflow-y-auto rounded-lg bg-white p-8">
                    <div class="mb-6 flex items-center justify-between">
                        <h2 class="text-2xl font-bold text-gray-900">{{ productionEditee ? 'Modifier' : 'Nouvelle' }} Production</h2>
                        <button @click="fermerModal" class="text-gray-400 hover:text-gray-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <form @submit.prevent="sauverProduction" class="space-y-6">
                        <!-- Informations de base -->
                        <div class="rounded-lg bg-blue-50 p-4">
                            <h3 class="mb-4 text-lg font-semibold text-blue-800">📋 Informations de base</h3>
                            <div class="grid gap-6 md:grid-cols-2">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Numéro de production *</label>
                                    <div class="flex gap-2">
                                        <input
                                            v-model="form.numero"
                                            type="text"
                                            required
                                            maxlength="20"
                                            readonly
                                            class="flex-1 rounded-lg border border-gray-300 bg-gray-100 p-3 transition-all"
                                            placeholder="PROD20240001"
                                        />
                                        <button
                                            v-if="!productionEditee"
                                            type="button"
                                            @click="genererNumero"
                                            class="rounded-lg bg-blue-600 px-4 py-3 text-white transition-colors hover:bg-blue-700"
                                        >
                                            🔄 Régénérer
                                        </button>
                                    </div>
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Ordre de production</label>
                                    <select
                                        v-model="form.ordre_production_uuid"
                                        @change="chargerOrdreProduction"
                                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    >
                                        <option value="">Sélectionner un ordre en attente (optionnel)</option>
                                        <option v-for="ordre in ordresProduction" :key="identifiant(ordre)" :value="identifiant(ordre)">
                                            {{ ordre.numero_ordre }} - {{ getArticleLibelle(ordre.article_produit_uuid || ordre.article_produit_id) }}
                                        </option>
                                    </select>
                                    <p class="mt-1 text-xs text-gray-500">Seuls les ordres de production en attente sont affichés</p>
                                </div>
                            </div>
                            <div class="mt-4 grid gap-6 md:grid-cols-3">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Article à produire *</label>
                                    <select
                                        v-model="form.article_uuid"
                                        required
                                        @change="chargerComposants"
                                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    >
                                        <option value="">Sélectionner un article</option>
                                        <option v-for="article in articles" :key="identifiant(article)" :value="identifiant(article)">
                                            {{ article.nom || article.libelle }} ({{ article.code }})
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Quantité produite *</label>
                                    <input
                                        v-model.number="form.quantite_produite"
                                        type="number"
                                        min="1"
                                        required
                                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                        placeholder="100"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Date de production *</label>
                                    <input
                                        v-model="form.date_production"
                                        type="date"
                                        required
                                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Consommation des composants -->
                        <div class="rounded-lg bg-green-50 p-4">
                            <h3 class="mb-4 text-lg font-semibold text-green-800">🧩 Consommation des composants</h3>
                            <div v-if="composants.length > 0" class="space-y-4">
                                <div
                                    v-for="(composant, index) in composants"
                                    :key="index"
                                    class="grid gap-4 rounded border bg-white p-3 md:grid-cols-4"
                                >
                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-gray-700">Article</label>
                                        <input
                                            v-model="composant.article_libelle"
                                            readonly
                                            class="w-full rounded border border-gray-300 bg-gray-100 p-2"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-gray-700">Quantité nécessaire</label>
                                        <input
                                            v-model="composant.quantite_necessaire"
                                            type="number"
                                            readonly
                                            class="w-full rounded border border-gray-300 bg-gray-100 p-2"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-gray-700">Quantité consommée</label>
                                        <input
                                            v-model.number="composant.quantite_consommee"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            required
                                            class="w-full rounded border border-gray-300 p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-gray-700">Stock disponible</label>
                                        <input
                                            v-model="composant.stock_disponible"
                                            type="number"
                                            readonly
                                            class="w-full rounded border border-gray-300 bg-gray-100 p-2"
                                        />
                                    </div>
                                </div>
                            </div>
                            <div v-else class="py-4 text-center text-gray-500">Sélectionnez un article pour voir les composants nécessaires</div>
                        </div>

                        <!-- Coûts de production -->
                        <div class="rounded-lg bg-orange-50 p-4">
                            <h3 class="mb-4 text-lg font-semibold text-orange-800">💰 Coûts de production</h3>
                            <div class="grid gap-6 md:grid-cols-4">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Coût matières premières</label>
                                    <input
                                        v-model.number="form.cout_materiaux"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                        placeholder="0"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Coût main d'œuvre</label>
                                    <input
                                        v-model.number="form.cout_main_oeuvre"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                        placeholder="0"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Coût indirect</label>
                                    <input
                                        v-model.number="form.cout_indirect"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                        placeholder="0"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Coût total</label>
                                    <input
                                        v-model="coutTotal"
                                        type="number"
                                        readonly
                                        class="w-full rounded-lg border border-gray-300 bg-gray-100 p-3"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Qualité et contrôle -->
                        <div class="rounded-lg bg-purple-50 p-4">
                            <h3 class="mb-4 text-lg font-semibold text-purple-800">🔍 Qualité et contrôle</h3>
                            <div class="grid gap-6 md:grid-cols-2">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Quantité conforme</label>
                                    <input
                                        v-model.number="form.quantite_conforme"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                        placeholder="0"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Quantité défectueuse</label>
                                    <input
                                        v-model.number="form.quantite_defectueuse"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                        placeholder="0"
                                    />
                                </div>
                            </div>
                            <div class="mt-4">
                                <label class="mb-2 block text-sm font-medium text-gray-700">Observations qualité</label>
                                <textarea
                                    v-model="form.observations_qualite"
                                    rows="3"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    placeholder="Observations sur la qualité de la production"
                                ></textarea>
                            </div>
                        </div>

                        <!-- Stockage -->
                        <div class="rounded-lg bg-indigo-50 p-4">
                            <h3 class="mb-4 text-lg font-semibold text-indigo-800">📦 Stockage</h3>
                            <div class="grid gap-6 md:grid-cols-2">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Entrepôt de destination</label>
                                    <select
                                        v-model="form.entrepot_id"
                                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    >
                                        <option value="">Sélectionner un entrepôt</option>
                                        <option v-for="entrepot in entrepots" :key="entrepot.id" :value="entrepot.id">
                                            {{ entrepot.nom }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Emplacement</label>
                                    <input
                                        v-model="form.emplacement"
                                        type="text"
                                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                        placeholder="Zone, rayon, étagère..."
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Statut et validation -->
                        <div class="rounded-lg bg-gray-50 p-4">
                            <h3 class="mb-4 text-lg font-semibold text-gray-800">✅ Statut et validation</h3>
                            <div class="grid gap-6 md:grid-cols-2">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Statut</label>
                                    <select
                                        v-model="form.statut"
                                        required
                                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    >
                                        <option value="en_cours">En cours</option>
                                        <option value="termine">Terminé</option>
                                        <option value="annule">Annulé</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Responsable</label>
                                    <select
                                        v-model="form.responsable_uuid"
                                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    >
                                        <option value="">Sélectionner un responsable</option>
                                        <option v-for="user in utilisateurs" :key="identifiant(user)" :value="identifiant(user)">
                                            {{ user.name }}
                                        </option>
                                    </select>
                                </div>
                            </div>
                            <div class="mt-4">
                                <label class="mb-2 block text-sm font-medium text-gray-700">Notes</label>
                                <textarea
                                    v-model="form.notes"
                                    rows="3"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    placeholder="Notes supplémentaires sur la production"
                                ></textarea>
                            </div>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="flex justify-end gap-4 border-t pt-6">
                            <button
                                type="button"
                                @click="fermerModal"
                                class="rounded-lg border border-gray-300 px-6 py-3 text-gray-700 transition-colors hover:bg-gray-50"
                            >
                                Annuler
                            </button>
                            <button
                                type="submit"
                                class="rounded-lg bg-green-600 px-6 py-3 font-medium text-white transition-colors hover:bg-green-700"
                            >
                                {{ productionEditee ? 'Modifier' : 'Créer' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Liste des productions -->
            <div class="overflow-hidden rounded-lg bg-white shadow">
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-medium text-gray-900">
                            Productions
                            <span class="ml-2 text-sm text-gray-500"
                                >({{ productionsFiltrees.length }} résultat{{ productionsFiltrees.length > 1 ? 's' : '' }})</span
                            >
                        </h3>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Numéro</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Article</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Quantité</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Coût total</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <tr v-for="(production, index) in productionsFiltrees" :key="identifiant(production) || index" class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium whitespace-nowrap text-gray-900">
                                    {{ production?.numero || 'N/A' }}
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                    <div>
                                        <div class="font-medium">{{ getArticleLibelle(production?.article_uuid || production?.article_id) }}</div>
                                        <div
                                            v-if="production?.ordre_production_uuid || production?.ordre_production_id"
                                            class="text-xs text-gray-500"
                                        >
                                            Ordre: {{ getOrdreNumero(production.ordre_production_uuid || production.ordre_production_id) }}
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                    <div>
                                        <div>{{ displayNumber(production?.quantite_produite || 0) }}</div>
                                        <div v-if="production?.quantite_conforme" class="text-xs text-green-600">
                                            Conforme: {{ displayNumber(production.quantite_conforme) }}
                                        </div>
                                        <div v-if="production?.quantite_defectueuse" class="text-xs text-red-600">
                                            Défectueux: {{ displayNumber(production.quantite_defectueuse) }}
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                    {{ formatDate(production?.date_production) }}
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                    {{ formatPrix(production?.cout_total) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getStatutClass(production?.statut)" class="rounded-full px-2 py-1 text-xs font-medium">
                                        {{ getStatutLabel(production?.statut) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                    <div class="flex space-x-2">
                                        <button @click="voirDetails(production)" class="text-blue-600 hover:text-blue-900">Détails</button>
                                        <button @click="editerProduction(production)" class="text-green-600 hover:text-green-900">Modifier</button>
                                        <button @click="confirmerSuppression(production)" class="text-red-600 hover:text-red-900">Supprimer</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="productionsFiltrees.length === 0" class="py-8 text-center text-gray-500">Aucune production trouvée</div>
            </div>
        </div>

        <!-- Modal Détails Production -->
        <div v-if="afficherModalDetails" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="mx-4 max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-lg bg-white p-8">
                <div class="mb-6 flex items-center justify-between">
                    <h2 class="text-2xl font-bold text-gray-900">Détails de la Production</h2>
                    <button @click="fermerModalDetails" class="text-gray-400 hover:text-gray-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <div v-if="productionDetails" class="space-y-6">
                    <!-- En-tête avec actions -->
                    <div class="rounded-lg bg-blue-50 p-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-xl font-semibold text-blue-800">
                                    {{ productionDetails.numero }}
                                </h3>
                                <p class="text-blue-600">
                                    {{ getArticleLibelle(productionDetails.article_uuid || productionDetails.article_id) }}
                                </p>
                            </div>
                            <div class="flex gap-2">
                                <button
                                    v-if="productionDetails.statut === 'en_attente'"
                                    @click="demarrerProduction(productionDetails)"
                                    class="rounded-lg bg-green-600 px-4 py-2 text-white transition-colors hover:bg-green-700"
                                >
                                    🚀 Démarrer
                                </button>
                                <button
                                    v-if="productionDetails.statut === 'en_cours'"
                                    @click="finirProduction(productionDetails)"
                                    class="rounded-lg bg-orange-600 px-4 py-2 text-white transition-colors hover:bg-orange-700"
                                >
                                    ✅ Terminer
                                </button>
                                <span :class="getStatutClass(productionDetails.statut)" class="rounded-full px-3 py-2 text-sm font-medium">
                                    {{ getStatutLabel(productionDetails.statut) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Informations de base -->
                    <div class="grid gap-6 md:grid-cols-2">
                        <div class="rounded-lg bg-gray-50 p-4">
                            <h4 class="mb-3 font-semibold text-gray-800">📋 Informations de base</h4>
                            <div class="space-y-2 text-sm">
                                <div><strong>Numéro:</strong> {{ productionDetails.numero }}</div>
                                <div>
                                    <strong>Article:</strong> {{ getArticleLibelle(productionDetails.article_uuid || productionDetails.article_id) }}
                                </div>
                                <div><strong>Quantité produite:</strong> {{ displayNumber(productionDetails.quantite_produite) }}</div>
                                <div><strong>Date de production:</strong> {{ formatDate(productionDetails.date_production) }}</div>
                                <div v-if="productionDetails.ordre_production_uuid || productionDetails.ordre_production_id">
                                    <strong>Ordre de production:</strong>
                                    {{ getOrdreNumero(productionDetails.ordre_production_uuid || productionDetails.ordre_production_id) }}
                                </div>
                            </div>
                        </div>

                        <div class="rounded-lg bg-gray-50 p-4">
                            <h4 class="mb-3 font-semibold text-gray-800">⏰ Horaires</h4>
                            <div class="space-y-2 text-sm">
                                <div v-if="productionDetails.heure_debut"><strong>Heure de début:</strong> {{ productionDetails.heure_debut }}</div>
                                <div v-if="productionDetails.heure_fin"><strong>Heure de fin:</strong> {{ productionDetails.heure_fin }}</div>
                                <div v-if="!productionDetails.heure_debut && !productionDetails.heure_fin">
                                    <em class="text-gray-500">Aucun horaire enregistré</em>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Coûts -->
                    <div class="rounded-lg bg-orange-50 p-4">
                        <h4 class="mb-3 font-semibold text-orange-800">💰 Coûts de production</h4>
                        <div class="grid gap-4 text-sm md:grid-cols-3">
                            <div><strong>Coût matières:</strong> {{ formatPrix(productionDetails.cout_materiaux) }}</div>
                            <div><strong>Coût main d'œuvre:</strong> {{ formatPrix(productionDetails.cout_main_oeuvre) }}</div>
                            <div><strong>Coût indirect:</strong> {{ formatPrix(productionDetails.cout_indirect) }}</div>
                            <div class="border-t pt-2 md:col-span-3"><strong>Coût total:</strong> {{ formatPrix(productionDetails.cout_total) }}</div>
                        </div>
                    </div>

                    <!-- Qualité -->
                    <div class="rounded-lg bg-purple-50 p-4">
                        <h4 class="mb-3 font-semibold text-purple-800">🔍 Contrôle qualité</h4>
                        <div class="grid gap-4 text-sm md:grid-cols-2">
                            <div><strong>Quantité conforme:</strong> {{ displayNumber(productionDetails.quantite_conforme || 0) }}</div>
                            <div><strong>Quantité défectueuse:</strong> {{ displayNumber(productionDetails.quantite_defectueuse || 0) }}</div>
                        </div>
                        <div v-if="productionDetails.observations_qualite" class="mt-3">
                            <strong>Observations:</strong>
                            <p class="mt-1 text-gray-700">{{ productionDetails.observations_qualite }}</p>
                        </div>
                    </div>

                    <!-- Stockage -->
                    <div class="rounded-lg bg-indigo-50 p-4">
                        <h4 class="mb-3 font-semibold text-indigo-800">📦 Stockage</h4>
                        <div class="grid gap-4 text-sm md:grid-cols-2">
                            <div v-if="productionDetails.entrepot_id"><strong>Entrepôt:</strong> {{ productionDetails.entrepot_id }}</div>
                            <div v-if="productionDetails.emplacement"><strong>Emplacement:</strong> {{ productionDetails.emplacement }}</div>
                            <div v-if="!productionDetails.entrepot_id && !productionDetails.emplacement">
                                <em class="text-gray-500">Aucune information de stockage</em>
                            </div>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div v-if="productionDetails.notes" class="rounded-lg bg-gray-50 p-4">
                        <h4 class="mb-3 font-semibold text-gray-800">📝 Notes</h4>
                        <p class="text-gray-700">{{ productionDetails.notes }}</p>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex justify-end gap-4 border-t pt-6">
                        <button
                            @click="fermerModalDetails"
                            class="rounded-lg border border-gray-300 px-6 py-3 text-gray-700 transition-colors hover:bg-gray-50"
                        >
                            Fermer
                        </button>
                        <button
                            @click="editerProduction(productionDetails)"
                            class="rounded-lg bg-blue-600 px-6 py-3 text-white transition-colors hover:bg-blue-700"
                        >
                            Modifier
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { computed, onMounted, ref, watch } from 'vue';

const estUuid = (valeur) => typeof valeur === 'string' && /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(valeur);
const identifiant = (element) => element?.uuid || element?.id;
const memeElement = (element, identifiantAttendu) =>
    element && identifiantAttendu && (element.uuid === identifiantAttendu || String(element.id) === String(identifiantAttendu));

// État réactif
const productions = ref([]);
const articles = ref([]);
const ordresProduction = ref([]);
const entrepots = ref([]);
const utilisateurs = ref([]);
const afficherModal = ref(false);
const afficherModalDetails = ref(false);
const productionEditee = ref(null);
const productionDetails = ref(null);
const composants = ref([]);

// Filtres
const filtres = ref({
    recherche: '',
    statut: '',
    article_id: '',
    article_uuid: '',
    periode: '',
});

function construireParametresFiltres() {
    const params = {};

    if (filtres.value.recherche) params.recherche = filtres.value.recherche;
    if (filtres.value.statut) params.statut = filtres.value.statut;
    if (filtres.value.periode) params.periode = filtres.value.periode;

    if (filtres.value.article_uuid) {
        const cle = estUuid(filtres.value.article_uuid) ? 'article_uuid' : 'article_id';
        params[cle] = filtres.value.article_uuid;
    }

    return params;
}

async function chargerProductions() {
    const response = await axiosInstance.get('/api/productions', { params: construireParametresFiltres() });

    return response.data?.data || response.data || [];
}

// Formulaire
const form = ref({
    numero: '',
    ordre_production_id: '',
    ordre_production_uuid: '',
    article_id: '',
    article_uuid: '',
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
    responsable_uuid: '',
    notes: '',
});

const coutTotal = computed(() => {
    return (form.value.cout_materiaux || 0) + (form.value.cout_main_oeuvre || 0) + (form.value.cout_indirect || 0);
});

// Méthodes
const chargerDonnees = async () => {
    try {
        const [articlesRes, ordresRes, productionsRes] = await Promise.all([
            axiosInstance.get('/articles'),
            axiosInstance.get('/api/ordres-production?statut=en_attente'),
            chargerProductions(),
        ]);

        articles.value = articlesRes.data;
        ordresProduction.value = ordresRes.data;
        productions.value = productionsRes;
        entrepots.value = [];
        utilisateurs.value = [];
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
        // Initialiser avec des tableaux vides en cas d'erreur
        productions.value = [];
        articles.value = [];
        ordresProduction.value = [];
        entrepots.value = [];
        utilisateurs.value = [];
    }
};

let timeoutFiltres = null;
watch(
    filtres,
    () => {
        if (timeoutFiltres) clearTimeout(timeoutFiltres);

        timeoutFiltres = setTimeout(async () => {
            try {
                productions.value = await chargerProductions();
            } catch (error) {
                console.error('Erreur lors du filtrage des productions:', error);
            }
        }, 300);
    },
    { deep: true },
);

const nouvelleProduction = async () => {
    productionEditee.value = null;
    reinitialiserForm();
    afficherModal.value = true;

    // Générer automatiquement le numéro de production
    try {
        await genererNumero();
    } catch (error) {
        console.error('Erreur lors de la génération du numéro:', error);
        // En cas d'erreur, on peut quand même continuer
    }
};

const editerProduction = (production) => {
    if (!production) return;
    productionEditee.value = production;
    form.value = {
        numero: production.numero || '',
        ordre_production_uuid: production.ordre_production_uuid || production.ordre_production_id || '',
        article_uuid: production.article_uuid || production.article_id || '',
        quantite_produite: production.quantite_produite ?? 1,
        date_production: production.date_production ? String(production.date_production).slice(0, 10) : '',
        heure_debut: production.heure_debut || '',
        heure_fin: production.heure_fin || '',
        cout_materiaux: production.cout_materiaux ?? 0,
        cout_main_oeuvre: production.cout_main_oeuvre ?? 0,
        cout_indirect: production.cout_indirect ?? 0,
        quantite_conforme: production.quantite_conforme ?? 0,
        quantite_defectueuse: production.quantite_defectueuse ?? 0,
        observations_qualite: production.observations_qualite || '',
        entrepot_id: production.entrepot_id || '',
        emplacement: production.emplacement || '',
        statut: production.statut || 'en_cours',
        responsable_uuid: production.responsable_uuid || production.responsable_id || '',
        notes: production.notes || '',
    };
    // Charger les composants de la production
    chargerComposantsProduction();
    afficherModal.value = true;
    // Fermer le modal de détails si ouvert
    afficherModalDetails.value = false;
};

const fermerModal = () => {
    afficherModal.value = false;
    productionEditee.value = null;
    reinitialiserForm();
};

const reinitialiserForm = () => {
    form.value = {
        numero: '',
        ordre_production_id: '',
        ordre_production_uuid: '',
        article_id: '',
        article_uuid: '',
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
        responsable_uuid: '',
        notes: '',
    };
    composants.value = [];
};

const genererNumero = async () => {
    try {
        const response = await axiosInstance.get('/api/productions/generer-numero');
        form.value.numero = response.data.numero;
    } catch (error) {
        console.error('Erreur lors de la génération du numéro:', error);
    }
};

const chargerOrdreProduction = async () => {
    if (form.value.ordre_production_uuid) {
        try {
            const ordreSelectionne = ordresProduction.value.find((ordre) => memeElement(ordre, form.value.ordre_production_uuid));
            const reference = identifiant(ordreSelectionne) || form.value.ordre_production_uuid;
            const response = await axiosInstance.get(`/api/ordres-production/${reference}`);
            const ordre = response.data;
            form.value.article_uuid = ordre.article_produit_uuid || ordre.article_produit_id;
            form.value.quantite_produite = ordre.quantite_a_produire;
            await chargerComposants();
        } catch (error) {
            console.error("Erreur lors du chargement de l'ordre:", error);
        }
    }
};

const chargerComposants = async () => {
    if (form.value.article_uuid) {
        try {
            const articleSelectionne = articles.value.find((article) => memeElement(article, form.value.article_uuid));
            const reference = identifiant(articleSelectionne) || form.value.article_uuid;
            const response = await axiosInstance.get(`/api/articles/${reference}/composants`);

            composants.value = (response.data || []).map((comp) => {
                const coutUnitaire = Number(comp.cout_unitaire ?? comp.prix_achat ?? 0);
                const quantiteNecessaire = Number(comp.quantite_necessaire ?? 0) * Number(form.value.quantite_produite ?? 0);
                const articleComposant = articles.value.find((article) => memeElement(article, comp.article_uuid || comp.article_id));

                return {
                    article_uuid: comp.article_uuid || articleComposant?.uuid || comp.uuid || '',
                    article_libelle: comp.article_libelle || comp.article?.nom || comp.article?.libelle || '',
                    quantite_necessaire: quantiteNecessaire,
                    quantite_consommee: 0,
                    cout_unitaire: coutUnitaire,
                    cout_total: coutUnitaire * quantiteNecessaire,
                    stock_disponible: comp.stock_disponible || 0,
                    notes: comp.notes || '',
                };
            });
        } catch (error) {
            console.error('Erreur lors du chargement des composants:', error);
            composants.value = [];
        }
    }
};

const chargerComposantsProduction = async () => {
    try {
        // Pour l'instant, on initialise avec un tableau vide
        composants.value = [];
    } catch (error) {
        console.error('Erreur lors du chargement des composants:', error);
        composants.value = [];
    }
};

// Méthodes utilitaires
const getArticleLibelle = (articleIdentifiant) => {
    if (!articleIdentifiant) return 'N/A';
    const article = articles.value.find((a) => memeElement(a, articleIdentifiant));
    return article ? article.nom || article.libelle : 'Article inconnu';
};

const getOrdreNumero = (ordreIdentifiant) => {
    if (!ordreIdentifiant) return 'N/A';
    const ordre = ordresProduction.value.find((o) => memeElement(o, ordreIdentifiant));
    return ordre ? ordre.numero_ordre : 'Ordre inconnu';
};

const formatDate = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('fr-FR');
};

const formatPrix = (prix) => {
    if (!prix) return '0 FCFA';
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XOF',
    }).format(prix);
};

const getStatutLabel = (statut) => {
    const labels = {
        en_cours: 'En cours',
        termine: 'Terminé',
        annule: 'Annulé',
        en_attente: 'En attente',
    };
    return labels[statut] || statut;
};

const getStatutClass = (statut) => {
    const classes = {
        en_cours: 'bg-blue-100 text-blue-800',
        termine: 'bg-green-100 text-green-800',
        annule: 'bg-red-100 text-red-800',
        en_attente: 'bg-yellow-100 text-yellow-800',
    };
    return classes[statut] || 'bg-gray-100 text-gray-800';
};

const voirDetails = (production) => {
    if (!production) return;
    productionDetails.value = production;
    afficherModalDetails.value = true;
};

const fermerModalDetails = () => {
    afficherModalDetails.value = false;
    productionDetails.value = null;
};

const demarrerProduction = async (production) => {
    if (!production) return;
    if (!confirm(`Êtes-vous sûr de vouloir démarrer la production "${production.numero}" ?`)) {
        return;
    }

    try {
        const response = await axiosInstance.put(`/api/productions/${identifiant(production)}`, {
            ...production,
            statut: 'en_cours',
            heure_debut: new Date().toTimeString().slice(0, 5),
        });

        // Mettre à jour la production dans la liste
        const index = productions.value.findIndex((p) => memeElement(p, identifiant(production)));
        if (index > -1) {
            productions.value[index] = response.data;
        }

        // Mettre à jour les détails si le modal est ouvert
        if (productionDetails.value && memeElement(productionDetails.value, identifiant(production))) {
            productionDetails.value = response.data;
        }

        alert('Production démarrée avec succès !');
    } catch (error) {
        console.error('Erreur lors du démarrage:', error);
        alert('Erreur lors du démarrage de la production');
    }
};

const finirProduction = async (production) => {
    if (!production) return;
    if (!confirm(`Êtes-vous sûr de vouloir terminer la production "${production.numero}" ?`)) {
        return;
    }

    try {
        const response = await axiosInstance.put(`/api/productions/${identifiant(production)}`, {
            ...production,
            statut: 'termine',
            heure_fin: new Date().toTimeString().slice(0, 5),
        });

        // Mettre à jour la production dans la liste
        const index = productions.value.findIndex((p) => memeElement(p, identifiant(production)));
        if (index > -1) {
            productions.value[index] = response.data;
        }

        // Mettre à jour les détails si le modal est ouvert
        if (productionDetails.value && memeElement(productionDetails.value, identifiant(production))) {
            productionDetails.value = response.data;
        }

        alert('Production terminée avec succès !');
    } catch (error) {
        console.error('Erreur lors de la finalisation:', error);
        alert('Erreur lors de la finalisation de la production');
    }
};

// Computed properties
const productionsFiltrees = computed(() => {
    let result = productions.value || [];

    if (filtres.value.recherche) {
        const recherche = filtres.value.recherche.toLowerCase();
        result = result.filter(
            (p) =>
                p &&
                (p.numero?.toLowerCase().includes(recherche) ||
                    getArticleLibelle(p.article_uuid || p.article_id)
                        .toLowerCase()
                        .includes(recherche)),
        );
    }

    if (filtres.value.statut) {
        result = result.filter((p) => p && p.statut === filtres.value.statut);
    }

    if (filtres.value.article_uuid) {
        result = result.filter((p) => p && memeElement({ id: p.article_id, uuid: p.article_uuid }, filtres.value.article_uuid));
    }

    return result;
});

const sauverProduction = async () => {
    try {
        // Protection contre les soumissions multiples
        const submitButton = document.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.textContent = 'Enregistrement...';
        }

        const dataToSend = {
            numero: form.value.numero,
            quantite_produite: form.value.quantite_produite,
            date_production: form.value.date_production,
            heure_debut: form.value.heure_debut,
            heure_fin: form.value.heure_fin,
            cout_materiaux: form.value.cout_materiaux,
            cout_main_oeuvre: form.value.cout_main_oeuvre,
            cout_indirect: form.value.cout_indirect,
            quantite_conforme: form.value.quantite_conforme,
            quantite_defectueuse: form.value.quantite_defectueuse,
            observations_qualite: form.value.observations_qualite,
            entrepot_id: form.value.entrepot_id,
            emplacement: form.value.emplacement,
            statut: form.value.statut,
            notes: form.value.notes,
            composants: composants.value
                .map((composant) => ({
                    article_uuid: composant.article_uuid,
                    quantite_necessaire: composant.quantite_necessaire,
                    quantite_consommee: composant.quantite_consommee,
                    cout_unitaire: composant.cout_unitaire || 0,
                    cout_total: composant.cout_total ?? Number(composant.cout_unitaire || 0) * Number(composant.quantite_consommee || 0),
                    notes: composant.notes || '',
                }))
                .filter((composant) => composant.article_uuid && Number(composant.quantite_consommee) > 0),
        };

        if (form.value.article_uuid) {
            const cle = estUuid(form.value.article_uuid) ? 'article_uuid' : 'article_id';
            dataToSend[cle] = form.value.article_uuid;
        }

        if (form.value.ordre_production_uuid) {
            const cle = estUuid(form.value.ordre_production_uuid) ? 'ordre_production_uuid' : 'ordre_production_id';
            dataToSend[cle] = form.value.ordre_production_uuid;
        }

        if (form.value.responsable_uuid) {
            const cle = estUuid(form.value.responsable_uuid) ? 'responsable_uuid' : 'responsable_id';
            dataToSend[cle] = form.value.responsable_uuid;
        }

        let response;
        if (productionEditee.value) {
            response = await axiosInstance.put(`/api/productions/${identifiant(productionEditee.value)}`, dataToSend);
            const index = productions.value.findIndex((p) => memeElement(p, identifiant(productionEditee.value)));
            productions.value[index] = response.data;
        } else {
            response = await axiosInstance.post('/api/productions', dataToSend);
            productions.value.push(response.data);
        }

        fermerModal();
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        console.error('Response data:', error.response?.data);

        // Gestion spécifique des erreurs de validation
        if (error.response?.data?.errors) {
            const errors = error.response.data.errors;
            let errorMessage = 'Erreurs de validation:\n';

            for (const [field, messages] of Object.entries(errors)) {
                errorMessage += `- ${field}: ${messages.join(', ')}\n`;
            }

            alert(errorMessage);
        } else if (error.response?.data?.message) {
            alert('Erreur: ' + error.response.data.message);
        } else {
            alert('Erreur lors de la sauvegarde: ' + error.message);
        }
    } finally {
        // Réactiver le bouton
        const submitButton = document.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.textContent = productionEditee.value ? 'Modifier' : 'Créer';
        }
    }
};

const confirmerSuppression = async (production) => {
    if (!production) return;
    if (!confirm(`Êtes-vous sûr de vouloir supprimer la production "${production.numero_production || 'cette production'}" ?`)) {
        return;
    }

    try {
        await axiosInstance.delete(`/api/productions/${identifiant(production)}`);
        const index = productions.value.findIndex((p) => memeElement(p, identifiant(production)));
        if (index > -1) {
            productions.value.splice(index, 1);
        }
    } catch (error) {
        console.error('Erreur lors de la suppression:', error);
        if (error.response?.data?.message) {
            alert(error.response.data.message);
        }
    }
};

const reinitialiserFiltres = () => {
    filtres.value = {
        recherche: '',
        statut: '',
        article_id: '',
        article_uuid: '',
        periode: '',
    };
};

const exporterCSV = async () => {
    try {
        const response = await axiosInstance.get('/api/productions/export/csv', {
            responseType: 'blob',
        });

        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `productions_${new Date().toISOString().split('T')[0]}.csv`);
        document.body.appendChild(link);
        link.click();
        link.remove();
    } catch (error) {
        console.error("Erreur lors de l'export:", error);
        alert("Erreur lors de l'export CSV");
    }
};

const afficherStatistiques = async () => {
    try {
        const response = await axiosInstance.get('/api/productions/statistiques');
        // Implémenter l'affichage des statistiques
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques:', error);
    }
};

// Initialisation
onMounted(() => {
    chargerDonnees();
});
</script>
