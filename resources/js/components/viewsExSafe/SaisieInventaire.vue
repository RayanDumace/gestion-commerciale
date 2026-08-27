<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <!-- En-tête -->
        <div class="mb-6 flex flex-col items-start justify-between sm:flex-row sm:items-center">
            <div>
                <h1 class="mb-2 text-3xl font-bold text-blue-800">📊 Saisie d'Inventaire Physique</h1>
                <p class="text-gray-600">Vérifiez et corrigez les stocks réels par rapport aux stocks théoriques</p>
            </div>
            <div class="mt-4 flex flex-wrap gap-2 sm:mt-0">
                <button
                    @click="demarrerInventaire"
                    :disabled="inventaireEnCours"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-white shadow transition hover:bg-blue-700 disabled:bg-gray-400"
                >
                    🚀 Démarrer l'inventaire
                </button>
                <button
                    @click="validerInventaire"
                    :disabled="!inventaireEnCours || !hasEcart"
                    class="rounded-lg bg-green-600 px-4 py-2 text-white shadow transition hover:bg-green-700 disabled:bg-gray-400"
                >
                    ✅ Valider l'inventaire
                </button>
                <button
                    @click="exporterInventaire"
                    :disabled="!inventaireEnCours"
                    class="rounded-lg bg-purple-600 px-4 py-2 text-white shadow transition hover:bg-purple-700 disabled:bg-gray-400"
                >
                    📄 Exporter
                </button>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-1 gap-6 md:grid-cols-5">
            <div class="rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 p-6 text-white shadow-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold">{{ articlesInventaire.length }}</div>
                        <div class="text-sm font-medium text-blue-100">Articles à inventorier</div>
                    </div>
                    <div class="text-4xl">📋</div>
                </div>
            </div>
            <div class="rounded-xl bg-gradient-to-br from-green-500 to-green-600 p-6 text-white shadow-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold">{{ articlesComptes.length }}</div>
                        <div class="text-sm font-medium text-green-100">Articles comptés</div>
                    </div>
                    <div class="text-4xl">✅</div>
                </div>
            </div>
            <div class="rounded-xl bg-gradient-to-br from-orange-500 to-orange-600 p-6 text-white shadow-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold">{{ articlesAvecEcart.length }}</div>
                        <div class="text-sm font-medium text-orange-100">Avec écarts</div>
                    </div>
                    <div class="text-4xl">⚠️</div>
                </div>
            </div>
            <div class="rounded-xl bg-gradient-to-br from-red-500 to-red-600 p-6 text-white shadow-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold">{{ formatQuantite(totalEcart) }}</div>
                        <div class="text-sm font-medium text-red-100">Total écarts</div>
                    </div>
                    <div class="text-4xl">📊</div>
                </div>
            </div>
            <div class="rounded-xl bg-gradient-to-br from-purple-500 to-purple-600 p-6 text-white shadow-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold">{{ formatMontant(valeurEcart) }}</div>
                        <div class="text-sm font-medium text-purple-100">Valeur écarts</div>
                    </div>
                    <div class="text-4xl">💰</div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mb-6 rounded-xl border border-gray-200 bg-white p-6 shadow-lg">
            <div class="mb-6 flex items-center justify-between">
                <div class="flex items-center">
                    <div class="mr-3 rounded-lg bg-blue-100 p-2">
                        <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                            ></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800">Filtres de recherche</h3>
                </div>
                <button
                    @click="reinitialiserFiltres"
                    class="flex items-center rounded-lg bg-gray-100 px-4 py-2 text-gray-700 transition-colors duration-200 hover:bg-gray-200"
                >
                    <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                        ></path>
                    </svg>
                    Réinitialiser
                </button>
            </div>
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <div class="space-y-2">
                    <label class="block flex items-center text-sm font-semibold text-gray-700">
                        <svg class="mr-2 h-4 w-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                            ></path>
                        </svg>
                        Recherche
                    </label>
                    <input
                        v-model="filtres.recherche"
                        placeholder="Code, nom article..."
                        class="w-full rounded-lg border-2 border-gray-200 p-3 transition-all duration-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    />
                </div>
                <div class="space-y-2">
                    <label class="block flex items-center text-sm font-semibold text-gray-700">
                        <svg class="mr-2 h-4 w-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"
                            ></path>
                        </svg>
                        Entrepôt
                    </label>
                    <select
                        v-model="filtres.entrepot"
                        class="w-full rounded-lg border-2 border-gray-200 p-3 transition-all duration-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                        :disabled="loading"
                    >
                        <option value="">Tous les entrepôts</option>
                        <option v-if="loading" value="" disabled>Chargement des entrepôts...</option>
                        <option v-else v-for="e in entrepots" :key="e?.id || 'temp'" :value="e?.id">{{ e?.libelle || 'Chargement...' }}</option>
                    </select>
                </div>
                <div class="space-y-2">
                    <label class="block flex items-center text-sm font-semibold text-gray-700">
                        <svg class="mr-2 h-4 w-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"
                            ></path>
                        </svg>
                        Catégorie
                    </label>
                    <select
                        v-model="filtres.categorie"
                        class="w-full rounded-lg border-2 border-gray-200 p-3 transition-all duration-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                        :disabled="loading"
                    >
                        <option value="">Toutes les catégories</option>
                        <option v-if="loading" value="" disabled>Chargement des catégories...</option>
                        <option v-else v-for="c in categories" :key="c?.id || 'temp'" :value="c?.id">{{ c?.libelle || 'Chargement...' }}</option>
                    </select>
                </div>
                <div class="space-y-2">
                    <label class="block flex items-center text-sm font-semibold text-gray-700">
                        <svg class="mr-2 h-4 w-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                            ></path>
                        </svg>
                        Statut
                    </label>
                    <select
                        v-model="filtres.statut"
                        class="w-full rounded-lg border-2 border-gray-200 p-3 transition-all duration-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    >
                        <option value="">Tous</option>
                        <option value="non_compte">Non compté</option>
                        <option value="compte">Compté</option>
                        <option value="avec_ecart">Avec écart</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Tableau d'inventaire -->
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg">
            <!-- En-tête du tableau -->
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-4">
                <h3 class="flex items-center text-lg font-semibold text-white">
                    📋 Tableau d'Inventaire
                    <span class="ml-2 rounded-full bg-blue-500 px-2 py-1 text-sm"> {{ articlesFiltres.length }} article(s) </span>
                </h3>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50">
                        <tr>
                            <th class="p-4 text-left font-semibold tracking-wider text-gray-700 uppercase">Code</th>
                            <th class="p-4 text-left font-semibold tracking-wider text-gray-700 uppercase">Article</th>
                            <th class="p-4 text-left font-semibold tracking-wider text-gray-700 uppercase">Catégorie</th>
                            <th class="p-4 text-left font-semibold tracking-wider text-gray-700 uppercase">Entrepôt</th>
                            <th class="p-4 text-right font-semibold tracking-wider text-gray-700 uppercase">Stock Théorique</th>
                            <th class="border-l-2 border-blue-200 bg-blue-50 p-4 text-center font-semibold tracking-wider text-gray-700 uppercase">
                                Stock Réel
                            </th>
                            <th class="p-4 text-right font-semibold tracking-wider text-gray-700 uppercase">Écart</th>
                            <th class="p-4 text-right font-semibold tracking-wider text-gray-700 uppercase">Prix Unitaire</th>
                            <th class="p-4 text-right font-semibold tracking-wider text-gray-700 uppercase">Valeur Écart</th>
                            <th class="p-4 text-center font-semibold tracking-wider text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr
                            v-for="article in articlesFiltres"
                            :key="article.id"
                            class="transition-all duration-200 hover:bg-gray-50"
                            :class="getRowClass(article)"
                        >
                            <td class="p-4">
                                <div class="rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 font-mono text-sm font-semibold text-gray-700">
                                    {{ article.code }}
                                </div>
                            </td>
                            <td class="p-4">
                                <div class="font-semibold text-gray-900">{{ article.nom }}</div>
                                <div class="mt-1 inline-block rounded bg-gray-100 px-2 py-1 text-xs text-gray-500">
                                    {{ article.unite }}
                                </div>
                            </td>
                            <td class="p-4">
                                <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-medium text-blue-800">
                                    {{ article.categorie?.libelle || '-' }}
                                </span>
                            </td>
                            <td class="p-4">
                                <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-medium text-green-800">
                                    {{ article.entrepot?.libelle || '-' }}
                                </span>
                            </td>
                            <td class="p-4 text-right">
                                <div class="text-lg font-bold text-gray-900">
                                    {{ formatQuantite(article.stock_theorique || 0) }}
                                </div>
                            </td>
                            <td class="border-l-2 border-blue-200 bg-blue-50 p-4 text-center">
                                <div class="relative">
                                    <input
                                        v-model.number="article.stock_reel"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        placeholder="0"
                                        class="w-24 rounded-lg border-2 p-3 text-center text-lg font-semibold transition-all duration-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                        :class="getInputClass(article)"
                                        @input="calculerEcart(article)"
                                        @blur="validerSaisie(article)"
                                    />
                                    <div class="mt-1 text-xs text-gray-500">Saisie</div>
                                </div>
                            </td>
                            <td class="p-4 text-right">
                                <div class="text-lg font-bold" :class="getEcartClass(article)">
                                    {{ formatQuantite(article.ecart || 0) }}
                                </div>
                                <div class="mt-1 text-xs text-gray-500">
                                    {{ article.ecart > 0 ? 'Surplus' : article.ecart < 0 ? 'Manque' : 'Conforme' }}
                                </div>
                            </td>
                            <td class="p-4 text-right">
                                <div class="font-semibold text-gray-900">
                                    {{ formatMontant(article.prix_achat || article.prix_vente_ht || 0) }}
                                </div>
                            </td>
                            <td class="p-4 text-right">
                                <div class="text-lg font-bold" :class="getEcartClass(article)">
                                    {{ formatMontant(article.valeur_ecart || 0) }}
                                </div>
                            </td>
                            <td class="p-4 text-center">
                                <div class="flex justify-center space-x-2">
                                    <button
                                        @click="reinitialiserArticle(article)"
                                        class="rounded-lg bg-gray-100 p-2 text-gray-600 transition-colors duration-200 hover:bg-gray-200"
                                        title="Réinitialiser"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                            ></path>
                                        </svg>
                                    </button>
                                    <button
                                        @click="voirHistorique(article)"
                                        class="rounded-lg bg-blue-100 p-2 text-blue-600 transition-colors duration-200 hover:bg-blue-200"
                                        title="Historique"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"
                                            ></path>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Message si aucun résultat -->
            <div v-if="articlesFiltres.length === 0" class="p-12 text-center">
                <div class="mx-auto max-w-md rounded-xl bg-gray-50 p-8">
                    <div class="mb-6 text-6xl">🔍</div>
                    <div class="mb-4 text-xl font-bold text-gray-700">Aucun article trouvé</div>
                    <div class="mb-6 text-gray-500">Essayez de modifier vos critères de recherche ou démarrez un inventaire</div>
                    <button
                        @click="demarrerInventaire"
                        :disabled="inventaireEnCours"
                        class="rounded-lg bg-blue-600 px-6 py-3 font-semibold text-white transition-colors duration-200 hover:bg-blue-700 disabled:bg-gray-400"
                    >
                        🚀 Démarrer l'inventaire
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de validation -->
        <div
            v-if="showModalValidation"
            class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black p-4 backdrop-blur-sm"
        >
            <div class="flex max-h-[95vh] min-h-0 w-full max-w-4xl flex-col rounded-2xl bg-white shadow-2xl">
                <!-- Header -->
                <div class="bg-gradient-to-r from-green-600 to-green-700 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="bg-opacity-20 mr-3 rounded-lg bg-white p-2">
                                <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                    ></path>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-white">Validation de l'Inventaire</h3>
                                <p class="text-sm text-green-100">Confirmez la génération des corrections</p>
                            </div>
                        </div>
                        <button @click="showModalValidation = false" class="text-white transition-colors hover:text-green-100">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Content -->
                <div class="flex-1 space-y-6 overflow-y-auto p-6">
                    <!-- Résumé des corrections -->
                    <div class="rounded-xl border border-yellow-200 bg-gradient-to-r from-yellow-50 to-orange-50 p-6">
                        <h4 class="mb-4 flex items-center text-lg font-bold text-yellow-800">
                            <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                ></path>
                            </svg>
                            Résumé des corrections à générer
                        </h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="rounded-lg border border-yellow-200 bg-white p-4">
                                <div class="text-2xl font-bold text-green-600">{{ correctionsEntrees.length }}</div>
                                <div class="text-sm text-gray-600">Entrées de stock</div>
                            </div>
                            <div class="rounded-lg border border-yellow-200 bg-white p-4">
                                <div class="text-2xl font-bold text-red-600">{{ correctionsSorties.length }}</div>
                                <div class="text-sm text-gray-600">Sorties de stock</div>
                            </div>
                            <div class="rounded-lg border border-yellow-200 bg-white p-4">
                                <div class="text-2xl font-bold text-blue-600">{{ formatQuantite(totalEcart) }}</div>
                                <div class="text-sm text-gray-600">Total des écarts</div>
                            </div>
                            <div class="rounded-lg border border-yellow-200 bg-white p-4">
                                <div class="text-2xl font-bold text-purple-600">{{ formatMontant(valeurEcart) }}</div>
                                <div class="text-sm text-gray-600">Valeur totale</div>
                            </div>
                        </div>
                    </div>

                    <!-- Détail des corrections -->
                    <div class="rounded-xl bg-gray-50 p-6">
                        <h4 class="mb-4 flex items-center text-lg font-bold text-gray-800">
                            <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                ></path>
                            </svg>
                            Détail des corrections
                        </h4>
                        <div class="max-h-80 space-y-3 overflow-y-auto">
                            <div
                                v-for="correction in toutesCorrections"
                                :key="correction.id"
                                class="flex items-center justify-between rounded-lg border border-gray-200 bg-white p-4 shadow-sm"
                            >
                                <div class="flex-1">
                                    <div class="font-semibold text-gray-900">{{ correction.article_code }}</div>
                                    <div class="text-sm text-gray-600">{{ correction.article_nom }}</div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="text-sm font-medium text-gray-600">{{ correction.type }}</span>
                                    <div class="flex items-center">
                                        <span class="text-lg font-bold" :class="correction.type === 'Entrée' ? 'text-green-600' : 'text-red-600'">
                                            {{ formatQuantite(correction.quantite) }}
                                        </span>
                                        <span class="ml-1 text-xs text-gray-500">
                                            {{ correction.type === 'Entrée' ? '📈' : '📉' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="flex flex-shrink-0 justify-end gap-3 border-t border-gray-200 bg-gray-50 p-6">
                    <button
                        @click="showModalValidation = false"
                        class="rounded-lg border border-gray-300 px-6 py-3 font-semibold text-gray-700 transition-colors duration-200 hover:bg-gray-100"
                    >
                        Annuler
                    </button>
                    <button
                        @click="confirmerValidation"
                        :disabled="validationEnCours"
                        class="flex items-center rounded-lg bg-gradient-to-r from-green-600 to-green-700 px-6 py-3 font-semibold text-white transition-all duration-200 hover:from-green-700 hover:to-green-800 disabled:from-gray-400 disabled:to-gray-500"
                    >
                        <svg
                            v-if="validationEnCours"
                            class="mr-3 -ml-1 h-5 w-5 animate-spin text-white"
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                        >
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path
                                class="opacity-75"
                                fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                            ></path>
                        </svg>
                        {{ validationEnCours ? 'Validation en cours...' : 'Confirmer la validation' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { computed, onMounted, ref, watch } from 'vue';

// État réactif
const articlesInventaire = ref([]);
const entrepots = ref([]);
const categories = ref([]);
const inventaireEnCours = ref(false);
const showModalValidation = ref(false);
const validationEnCours = ref(false);
const loading = ref(true);

const filtres = ref({
    recherche: '',
    entrepot: '',
    categorie: '',
    statut: '',
});

// Computed properties
const articlesComptes = computed(() => {
    return articlesInventaire.value.filter((a) => a.stock_reel !== null && a.stock_reel !== undefined);
});

const articlesAvecEcart = computed(() => {
    return articlesInventaire.value.filter((a) => a.ecart !== 0);
});

const totalEcart = computed(() => {
    return articlesInventaire.value.reduce((total, a) => total + Math.abs(a.ecart || 0), 0);
});

const valeurEcart = computed(() => {
    return articlesInventaire.value.reduce((total, a) => {
        const prix = a.prix_achat || a.prix_vente_ht || 0;
        const valeur = (a.ecart || 0) * prix;
        return total + Math.abs(valeur);
    }, 0);
});

const articlesFiltres = computed(() => {
    let filtered = articlesInventaire.value;

    // Filtre par recherche
    if (filtres.value.recherche) {
        const terme = filtres.value.recherche.toLowerCase();
        filtered = filtered.filter((a) => a.code.toLowerCase().includes(terme) || a.nom.toLowerCase().includes(terme));
    }

    // Filtre par entrepôt
    if (filtres.value.entrepot) {
        filtered = filtered.filter((a) => a.entrepot?.id == filtres.value.entrepot);
    }

    // Filtre par catégorie
    if (filtres.value.categorie) {
        filtered = filtered.filter((a) => a.categorie?.id == filtres.value.categorie);
    }

    // Filtre par statut
    if (filtres.value.statut) {
        switch (filtres.value.statut) {
            case 'non_compte':
                filtered = filtered.filter((a) => a.stock_reel === null || a.stock_reel === undefined);
                break;
            case 'compte':
                filtered = filtered.filter((a) => a.stock_reel !== null && a.stock_reel !== undefined && a.ecart === 0);
                break;
            case 'avec_ecart':
                filtered = filtered.filter((a) => a.ecart !== 0);
                break;
        }
    }

    return filtered;
});

const hasEcart = computed(() => {
    return articlesAvecEcart.value.length > 0;
});

const correctionsEntrees = computed(() => {
    return articlesInventaire.value
        .filter((a) => a.ecart > 0)
        .map((a) => ({
            article_id: a.id,
            article_code: a.code,
            article_nom: a.nom,
            type: 'Entrée',
            quantite: a.ecart,
            entrepot_id: a.entrepot?.id || 0,
            prix_achat: a.prix_achat || a.prix_vente_ht || 0,
        }));
});

const correctionsSorties = computed(() => {
    return articlesInventaire.value
        .filter((a) => a.ecart < 0)
        .map((a) => ({
            article_id: a.id,
            article_code: a.code,
            article_nom: a.nom,
            type: 'Sortie',
            quantite: Math.abs(a.ecart),
            entrepot_id: a.entrepot?.id || 0,
            prix_achat: a.prix_achat || a.prix_vente_ht || 0,
        }));
});

const toutesCorrections = computed(() => {
    return [...correctionsEntrees.value, ...correctionsSorties.value];
});

// Méthodes
const demarrerInventaire = async () => {
    try {
        inventaireEnCours.value = true;

        // Charger les articles avec leur stock théorique par entrepôt
        const params = {
            ...(filtres.value.entrepot ? { entrepot_id: filtres.value.entrepot } : {}),
            inclure_tous_articles: true,
        };

        console.log('Paramètres de requête:', params);
        const response = await axiosInstance.get('/inventaire', { params });
        console.log("Données d'inventaire reçues:", response.data);

        articlesInventaire.value = (response.data || []).map((item) => ({
            ...item,
            stock_theorique: item.stock_theorique || 0,
            stock_reel: null,
            ecart: 0,
            valeur_ecart: 0,
        }));

        console.log('Inventaire démarré avec', articlesInventaire.value.length, 'articles');
        if (articlesInventaire.value.length > 0) {
            console.log('Premier article:', articlesInventaire.value[0]);
        }

        // Debug des prix
        articlesInventaire.value.forEach((article) => {
            console.log(`Article ${article.code}: prix_achat=${article.prix_achat}, prix_vente_ht=${article.prix_vente_ht}`);
        });
    } catch (error) {
        console.error("Erreur lors du démarrage de l'inventaire:", error);
        alert("Erreur lors du démarrage de l'inventaire: " + error.message);
    }
};

const calculerEcart = (article) => {
    if (article.stock_reel !== null && article.stock_reel !== undefined) {
        article.ecart = article.stock_reel - article.stock_theorique;
        const prix = article.prix_achat || article.prix_vente_ht || 0;
        article.valeur_ecart = article.ecart * prix;
    } else {
        article.ecart = 0;
        article.valeur_ecart = 0;
    }
};

const validerSaisie = (article) => {
    if (article.stock_reel < 0) {
        article.stock_reel = 0;
        calculerEcart(article);
    }
};

const reinitialiserArticle = (article) => {
    article.stock_reel = null;
    article.ecart = 0;
    article.valeur_ecart = 0;
};

const reinitialiserFiltres = () => {
    filtres.value = {
        recherche: '',
        entrepot: '',
        categorie: '',
        statut: '',
    };
};

const voirHistorique = (article) => {
    // TODO: Implémenter la vue historique des mouvements
    console.log('Historique pour', article.code);
};

const validerInventaire = () => {
    if (!hasEcart.value) {
        alert("Aucun écart détecté. L'inventaire est conforme.");
        return;
    }
    showModalValidation.value = true;
};

const confirmerValidation = async () => {
    try {
        validationEnCours.value = true;

        // Générer les corrections avec toutes les données nécessaires
        const corrections = {
            entrees: correctionsEntrees.value,
            sorties: correctionsSorties.value,
            articles: articlesInventaire.value.map((a) => ({
                id: a.id,
                entrepot_id: a.entrepot?.id || filtres.value.entrepot || null,
                stock_theorique: a.stock_theorique || 0,
                stock_reel: a.stock_reel,
                ecart: a.ecart || 0,
                prix_unitaire: a.prix_achat || a.prix_vente_ht || 0,
                valeur_ecart: a.valeur_ecart || 0,
            })),
            entrepot_id: filtres.value.entrepot || null,
            commentaire: '',
        };

        const response = await axiosInstance.post('/inventaire/valider', corrections);

        if (response.data.success) {
            alert(
                '✅ Inventaire validé avec succès !\n' +
                    `${correctionsEntrees.value.length} entrées et ${correctionsSorties.value.length} sorties générées.`,
            );

            // Réinitialiser l'inventaire
            inventaireEnCours.value = false;
            articlesInventaire.value = [];
            showModalValidation.value = false;
        } else {
            alert("Erreur lors de la validation de l'inventaire");
        }
    } catch (error) {
        console.error('Erreur lors de la validation:', error);
        alert("Erreur lors de la validation de l'inventaire");
    } finally {
        validationEnCours.value = false;
    }
};

const exporterInventaire = () => {
    // TODO: Implémenter l'export
    console.log("Export de l'inventaire");
};

const getRowClass = (article) => {
    if (article.ecart > 0) return 'bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500';
    if (article.ecart < 0) return 'bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500';
    if (article.stock_reel !== null && article.stock_reel !== undefined)
        return 'bg-gradient-to-r from-blue-50 to-blue-100 border-l-4 border-blue-500';
    return '';
};

const getInputClass = (article) => {
    if (article.ecart > 0) return 'border-green-500 bg-green-50 text-green-900 shadow-lg shadow-green-100';
    if (article.ecart < 0) return 'border-red-500 bg-red-50 text-red-900 shadow-lg shadow-red-100';
    if (article.stock_reel !== null && article.stock_reel !== undefined) return 'border-blue-500 bg-blue-50 text-blue-900 shadow-lg shadow-blue-100';
    return 'border-gray-300 bg-white text-gray-900';
};

const getEcartClass = (article) => {
    if (article.ecart > 0) return 'text-green-600';
    if (article.ecart < 0) return 'text-red-600';
    return 'text-gray-600';
};

const formatMontant = (montant) => {
    return (
        new Intl.NumberFormat('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0,
        }).format(montant || 0) + ' FCFA'
    );
};

const formatQuantite = (quantite) => {
    // Convertir en nombre et formater sans décimales inutiles
    const nombre = parseFloat(quantite || 0);
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2, // Maximum 2 décimales si nécessaire
    }).format(nombre);
};

// Watchers pour les filtres
watch(
    () => [filtres.value.entrepot, filtres.value.categorie],
    async ([newEntrepot, newCategorie]) => {
        if (inventaireEnCours.value) {
            // Recharger les données si l'inventaire est en cours
            await demarrerInventaire();
        }
    },
    { deep: true },
);

// Chargement initial
onMounted(async () => {
    try {
        loading.value = true;

        // Charger les entrepôts (agences)
        const entrepotsResponse = await axiosInstance.get('/agences', {
            params: { all: true }, // Demander toutes les agences
        });
        entrepots.value = entrepotsResponse.data || [];
        console.log('Entrepôts chargés:', entrepots.value);

        // Charger les catégories d'articles
        const categoriesResponse = await axiosInstance.get('/categories/all');
        categories.value = categoriesResponse.data || [];
        console.log('Catégories chargées:', categories.value);
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
        // Initialiser avec des tableaux vides en cas d'erreur
        entrepots.value = [];
        categories.value = [];
    } finally {
        loading.value = false;
    }
});
</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
    text-align: left;
}
</style>
