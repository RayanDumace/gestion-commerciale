<template>
    <div class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-indigo-50 py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <!-- En-tête -->
            <div class="mb-8">
                <div class="mb-4 flex items-center">
                    <div class="mr-4 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 p-3">
                        <svg class="h-8 w-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"
                            ></path>
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Gestion des Ordres de Production</h1>
                        <p class="mt-1 text-gray-600">Créez et gérez les ordres de production pour vos articles</p>
                    </div>
                </div>
            </div>

            <!-- Bouton Ajouter -->
            <div class="mb-6 flex items-center justify-between">
                <button
                    @click="nouvelOrdre"
                    class="flex items-center rounded-xl bg-gradient-to-r from-green-600 to-emerald-600 px-6 py-3 font-medium text-white shadow-lg transition-all duration-200 hover:from-green-700 hover:to-emerald-700 hover:shadow-xl"
                >
                    <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    Nouvel Ordre de Production
                </button>
                <div class="flex gap-3">
                    <button
                        @click="exporterCSV"
                        class="flex items-center rounded-lg bg-gradient-to-r from-blue-600 to-indigo-600 px-4 py-2 text-white shadow-md transition-all duration-200 hover:from-blue-700 hover:to-indigo-700 hover:shadow-lg"
                    >
                        <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                            ></path>
                        </svg>
                        Export CSV
                    </button>
                    <button
                        @click="afficherStatistiques"
                        class="flex items-center rounded-lg bg-gradient-to-r from-purple-600 to-pink-600 px-4 py-2 text-white shadow-md transition-all duration-200 hover:from-purple-700 hover:to-pink-700 hover:shadow-lg"
                    >
                        <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"
                            ></path>
                        </svg>
                        Statistiques
                    </button>
                </div>
            </div>

            <!-- Filtres avancés -->
            <div class="mb-6 rounded-xl border border-gray-100 bg-white p-6 shadow-lg">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="flex items-center text-lg font-semibold text-gray-900">
                        <svg class="mr-2 h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                            ></path>
                        </svg>
                        Filtres avancés
                    </h3>
                    <button
                        @click="reinitialiserFiltres"
                        class="flex items-center rounded-lg bg-gradient-to-r from-gray-500 to-gray-600 px-3 py-1 text-sm text-white transition-all duration-200 hover:from-gray-600 hover:to-gray-700"
                    >
                        <svg class="mr-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Recherche</label>
                        <input
                            v-model="filtres.recherche"
                            placeholder="Numéro, article, description..."
                            class="w-full rounded border p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Statut</label>
                        <select v-model="filtres.statut" class="w-full rounded border p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500">
                            <option value="">Tous</option>
                            <option value="en_attente">En attente</option>
                            <option value="en_cours">En cours</option>
                            <option value="termine">Terminé</option>
                            <option value="annule">Annulé</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Article produit</label>
                        <select
                            v-model="filtres.article_produit_id"
                            class="w-full rounded border p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                        >
                            <option value="">Tous</option>
                            <option v-for="article in articles" :key="identifiant(article)" :value="identifiant(article)">
                                {{ article.libelle || article.nom }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Priorité</label>
                        <select v-model="filtres.priorite" class="w-full rounded border p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500">
                            <option value="">Toutes</option>
                            <option value="basse">Faible</option>
                            <option value="normale">Normale</option>
                            <option value="haute">Élevée</option>
                            <option value="urgente">Urgente</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Formulaire Modal -->
            <div v-if="afficherModal" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
                <div class="flex max-h-[90vh] w-full max-w-6xl flex-col rounded-xl bg-white shadow-2xl">
                    <!-- En-tête du modal -->
                    <div
                        class="flex items-center justify-between rounded-t-xl border-b border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50 p-6"
                    >
                        <h2 class="flex items-center text-2xl font-bold text-gray-900">
                            <div class="mr-3 rounded-lg bg-gradient-to-r from-blue-600 to-indigo-600 p-2">
                                <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                </svg>
                            </div>
                            {{ ordreEdite ? 'Modifier' : 'Nouvel' }} Ordre de Production
                        </h2>
                        <button @click="fermerModal" class="text-gray-400 transition-colors hover:text-gray-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Contenu principal avec défilement -->
                    <div class="flex-1 overflow-y-auto p-6">
                        <form id="ordreForm" @submit.prevent="sauverOrdre" class="space-y-6">
                            <!-- Informations de base -->
                            <div class="rounded-xl border border-blue-200 bg-gradient-to-r from-blue-50 to-indigo-50 p-6">
                                <h3 class="mb-4 flex items-center text-lg font-semibold text-blue-800">
                                    <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                        ></path>
                                    </svg>
                                    Informations de base
                                </h3>
                                <div class="grid gap-6 md:grid-cols-2">
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-gray-700">Numéro d'ordre *</label>
                                        <p class="mb-2 text-xs text-gray-500">Champ obligatoire</p>
                                        <div class="flex gap-2">
                                            <input
                                                v-model="form.numero_ordre"
                                                type="text"
                                                required
                                                maxlength="20"
                                                class="flex-1 rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                                placeholder="OP20240001"
                                            />
                                            <button
                                                v-if="!ordreEdite"
                                                type="button"
                                                @click="genererNumero"
                                                class="rounded-lg bg-blue-600 px-4 py-3 text-white transition-colors hover:bg-blue-700"
                                            >
                                                Générer
                                            </button>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-gray-700">Article à produire *</label>
                                        <p class="mb-2 text-xs text-gray-500">Champ obligatoire - Tapez pour rechercher par nom, code ou catégorie</p>
                                        <div class="relative">
                                            <input
                                                v-model="rechercheArticle"
                                                @input="filtrerArticles"
                                                @focus="afficherListeArticles = true"
                                                @blur="fermerListeArticles"
                                                @keydown="handleKeydown"
                                                type="text"
                                                placeholder="Rechercher un article..."
                                                class="w-full rounded-lg border border-gray-300 p-3 pr-10 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                            />
                                            <div class="absolute inset-y-0 right-0 flex items-center pr-3">
                                                <svg
                                                    v-if="rechercheEnCours"
                                                    class="h-5 w-5 animate-spin text-blue-500"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                                    ></path>
                                                </svg>
                                                <svg v-else class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                                                    ></path>
                                                </svg>
                                            </div>

                                            <!-- Liste déroulante des articles filtrés -->
                                            <div
                                                v-if="afficherListeRecherche"
                                                class="absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-lg border border-gray-300 bg-white shadow-lg"
                                            >
                                                <div v-if="rechercheEnCours" class="px-4 py-3 text-center text-gray-500">
                                                    <div class="flex items-center justify-center">
                                                        <svg class="mr-2 h-4 w-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                                            ></path>
                                                        </svg>
                                                        Recherche en cours...
                                                    </div>
                                                </div>
                                                <div v-else-if="aucunResultatTrouve" class="px-4 py-3 text-center text-gray-500">
                                                    Aucun article trouvé pour "{{ rechercheArticle }}"
                                                </div>
                                                <div
                                                    v-else
                                                    v-for="article in articlesFiltres"
                                                    :key="article.id"
                                                    @click="selectionnerArticle(article)"
                                                    class="cursor-pointer border-b border-gray-100 px-4 py-3 last:border-b-0 hover:bg-gray-100"
                                                >
                                                    <div class="flex items-start justify-between">
                                                        <div class="flex-1">
                                                            <div class="font-medium text-gray-900">
                                                                {{ article.libelle || article.nom }}
                                                            </div>
                                                            <div class="text-sm text-gray-500">Code: {{ article.code }}</div>
                                                            <div class="text-xs text-gray-400">
                                                                Stock: {{ displayNumber(article.stock_actuel || 0) }} | Prix:
                                                                {{ formatPrix(article.prix_vente) }}
                                                            </div>
                                                        </div>
                                                        <div class="ml-2 text-xs text-gray-400">
                                                            {{ article.categorie?.nom || 'Sans catégorie' }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Article sélectionné -->
                                            <div
                                                v-if="form.article_produit_id && articleSelectionne"
                                                class="mt-2 rounded border border-green-200 bg-green-50 p-2"
                                            >
                                                <div class="flex items-center justify-between">
                                                    <div>
                                                        <div class="font-medium text-green-800">
                                                            {{ articleSelectionne.libelle || articleSelectionne.nom }}
                                                        </div>
                                                        <div class="text-sm text-green-600">
                                                            Code: {{ articleSelectionne.code }} | Stock:
                                                            {{ displayNumber(articleSelectionne.stock_actuel || 0) }}
                                                        </div>
                                                    </div>
                                                    <button @click="deselectionnerArticle" type="button" class="text-green-600 hover:text-green-800">
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M6 18L18 6M6 6l12 12"
                                                            ></path>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- Indicateur d'erreur si aucun article sélectionné -->
                                            <div v-if="afficherErreurSelection" class="mt-2 rounded border border-red-200 bg-red-50 p-2">
                                                <div class="text-sm text-red-600">⚠️ Veuillez sélectionner un article dans la liste</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-4 grid gap-6 md:grid-cols-3">
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-gray-700">Quantité à produire *</label>
                                        <p class="mb-2 text-xs text-gray-500">Champ obligatoire - Minimum 1</p>
                                        <input
                                            v-model.number="form.quantite_a_produire"
                                            type="number"
                                            min="1"
                                            required
                                            class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                            placeholder="100"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-gray-700">Date de début *</label>
                                        <p class="mb-2 text-xs text-gray-500">Champ obligatoire</p>
                                        <input
                                            v-model="form.date_debut"
                                            type="date"
                                            required
                                            class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-gray-700">Date de fin prévue *</label>
                                        <p class="mb-2 text-xs text-gray-500">Champ obligatoire - Doit être après la date de début</p>
                                        <input
                                            v-model="form.date_fin_prevue"
                                            type="date"
                                            required
                                            class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Composants nécessaires (optionnels) -->
                            <div class="rounded-xl border border-green-200 bg-gradient-to-r from-green-50 to-emerald-50 p-6">
                                <h3 class="mb-4 flex items-center text-lg font-semibold text-green-800">
                                    <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"
                                        ></path>
                                    </svg>
                                    Composants nécessaires (optionnels)
                                </h3>
                                <p class="mb-4 text-sm text-green-700">
                                    Ajoutez les composants nécessaires à la production de cet article. Cette section est optionnelle.
                                </p>
                                <div v-if="composants.length > 0" class="space-y-4">
                                    <div
                                        v-for="(composant, index) in composants"
                                        :key="index"
                                        class="grid gap-4 rounded border bg-white p-3 md:grid-cols-4"
                                    >
                                        <div>
                                            <label class="mb-1 block text-sm font-medium text-gray-700">Article</label>
                                            <select
                                                v-model="composant.article_uuid"
                                                class="w-full rounded border border-gray-300 p-2 focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                            >
                                                <option value="">Sélectionner</option>
                                                <option v-for="article in articles" :key="identifiant(article)" :value="identifiant(article)">
                                                    {{ article.libelle || article.nom }}
                                                </option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-sm font-medium text-gray-700">Quantité nécessaire</label>
                                            <input
                                                v-model.number="composant.quantite_necessaire"
                                                type="number"
                                                min="0"
                                                step="0.01"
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
                                        <div class="flex items-end">
                                            <button
                                                @click="supprimerComposant(index)"
                                                type="button"
                                                class="rounded bg-red-500 px-3 py-2 text-white transition-colors hover:bg-red-600"
                                            >
                                                🗑️
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <button
                                    @click="ajouterComposant"
                                    type="button"
                                    class="rounded-lg bg-green-600 px-4 py-2 text-white transition-colors hover:bg-green-700"
                                >
                                    ➕ Ajouter un composant
                                </button>
                            </div>

                            <!-- Paramètres de production -->
                            <div class="rounded-xl border border-purple-200 bg-gradient-to-r from-purple-50 to-pink-50 p-6">
                                <h3 class="mb-4 flex items-center text-lg font-semibold text-purple-800">
                                    <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"
                                        ></path>
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                        ></path>
                                    </svg>
                                    Paramètres de production
                                </h3>
                                <div class="grid gap-6 md:grid-cols-2">
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-gray-700">Priorité *</label>
                                        <select
                                            v-model="form.priorite"
                                            required
                                            class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                        >
                                            <option value="normale">Normale</option>
                                            <option value="basse">Faible</option>
                                            <option value="haute">Élevée</option>
                                            <option value="urgente">Urgente</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-gray-700">Statut *</label>
                                        <select
                                            v-model="form.statut"
                                            required
                                            class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                        >
                                            <option value="en_attente">En attente</option>
                                            <option value="en_cours">En cours</option>
                                            <option value="termine">Terminé</option>
                                            <option value="annule">Annulé</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mt-4">
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Description</label>
                                    <p class="mb-2 text-xs text-gray-500">Champ optionnel</p>
                                    <textarea
                                        v-model="form.description"
                                        rows="3"
                                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                        placeholder="Description détaillée de l'ordre de production"
                                    ></textarea>
                                </div>
                            </div>

                            <!-- Coûts estimés -->
                            <div class="rounded-xl border border-orange-200 bg-gradient-to-r from-orange-50 to-amber-50 p-6">
                                <h3 class="mb-4 flex items-center text-lg font-semibold text-orange-800">
                                    <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"
                                        ></path>
                                    </svg>
                                    Coûts estimés
                                </h3>
                                <div class="grid gap-6 md:grid-cols-3">
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-gray-700">Coût matières premières</label>
                                        <p class="mb-2 text-xs text-gray-500">Champ optionnel</p>
                                        <input
                                            v-model.number="form.cout_matieres"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-gray-700">Coût main d'œuvre</label>
                                        <p class="mb-2 text-xs text-gray-500">Champ optionnel</p>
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
                                        <label class="mb-2 block text-sm font-medium text-gray-700">Coût total estimé</label>
                                        <p class="mb-2 text-xs text-gray-500">Calculé automatiquement</p>
                                        <input
                                            v-model="coutTotalEstime"
                                            type="number"
                                            readonly
                                            class="w-full rounded-lg border border-gray-300 bg-gray-100 p-3"
                                        />
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Boutons d'action (fixe en bas) -->
                    <div class="flex justify-end gap-4 rounded-b-xl border-t border-gray-200 bg-gray-50 p-6">
                        <button
                            type="button"
                            @click="fermerModal"
                            class="rounded-lg border border-gray-300 px-6 py-3 font-medium text-gray-700 transition-colors hover:bg-gray-50"
                        >
                            Annuler
                        </button>
                        <button
                            type="submit"
                            form="ordreForm"
                            class="flex items-center rounded-lg bg-gradient-to-r from-green-600 to-emerald-600 px-6 py-3 font-medium text-white shadow-lg transition-all duration-200 hover:from-green-700 hover:to-emerald-700 hover:shadow-xl"
                        >
                            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            {{ ordreEdite ? 'Mettre à jour' : 'Créer' }} l'ordre
                        </button>
                    </div>
                </div>
            </div>

            <!-- Liste des ordres de production -->
            <div class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-lg">
                <div class="border-b border-gray-200 bg-gradient-to-r from-gray-50 to-blue-50 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <h3 class="flex items-center text-lg font-semibold text-gray-900">
                            <svg class="mr-2 h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                ></path>
                            </svg>
                            Ordres de Production
                            <span class="ml-2 text-sm text-gray-500"
                                >({{ ordresFiltres.length }} résultat{{ ordresFiltres.length > 1 ? 's' : '' }})</span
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
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Dates</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Priorité</th>
                                <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <tr v-for="ordre in ordresFiltres" :key="identifiant(ordre)" class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium whitespace-nowrap text-gray-900">
                                    {{ ordre.numero_ordre }}
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                    <div>
                                        <div class="font-medium">{{ getArticleLibelle(ordre.article_produit_uuid || ordre.article_produit_id) }}</div>
                                        <div v-if="ordre.description" class="max-w-xs truncate text-xs text-gray-500">
                                            {{ ordre.description }}
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                    {{ displayNumber(ordre.quantite_a_produire) }}
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                    <div>
                                        <div>Début: {{ formatDate(ordre.date_debut) }}</div>
                                        <div>Fin: {{ formatDate(ordre.date_fin_prevue) }}</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getStatutClass(ordre.statut)" class="rounded-full px-2 py-1 text-xs font-medium">
                                        {{ getStatutLabel(ordre.statut) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getPrioriteClass(ordre.priorite)" class="rounded-full px-2 py-1 text-xs font-medium">
                                        {{ getPrioriteLabel(ordre.priorite) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                    <div class="flex space-x-2">
                                        <button
                                            v-if="ordre.statut === 'en_attente'"
                                            @click="demarrerOrdre(ordre)"
                                            class="flex items-center rounded-lg bg-orange-100 px-3 py-1 text-xs font-medium text-orange-700 transition-colors hover:bg-orange-200"
                                        >
                                            <svg class="mr-1 h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M14.828 14.828a4 4 0 01-5.656 0M9 10h1m4 0h1m-6 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                                ></path>
                                            </svg>
                                            Démarrer
                                        </button>
                                        <button
                                            v-if="ordre.statut === 'en_cours'"
                                            @click="terminerOrdre(ordre)"
                                            class="flex items-center rounded-lg bg-green-100 px-3 py-1 text-xs font-medium text-green-700 transition-colors hover:bg-green-200"
                                        >
                                            <svg class="mr-1 h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                            </svg>
                                            Terminer
                                        </button>
                                        <button
                                            @click="voirDetails(ordre)"
                                            class="flex items-center rounded-lg bg-blue-100 px-3 py-1 text-xs font-medium text-blue-700 transition-colors hover:bg-blue-200"
                                        >
                                            <svg class="mr-1 h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                ></path>
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                ></path>
                                            </svg>
                                            Détails
                                        </button>
                                        <button
                                            v-if="ordre.statut === 'en_attente'"
                                            @click="editerOrdre(ordre)"
                                            class="flex items-center rounded-lg bg-green-100 px-3 py-1 text-xs font-medium text-green-700 transition-colors hover:bg-green-200"
                                        >
                                            <svg class="mr-1 h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                                ></path>
                                            </svg>
                                            Modifier
                                        </button>
                                        <button
                                            v-if="ordre.statut === 'en_attente'"
                                            @click="confirmerSuppression(ordre)"
                                            class="flex items-center rounded-lg bg-red-100 px-3 py-1 text-xs font-medium text-red-700 transition-colors hover:bg-red-200"
                                        >
                                            <svg class="mr-1 h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                                ></path>
                                            </svg>
                                            Supprimer
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="ordresFiltres.length === 0" class="py-8 text-center text-gray-500">Aucun ordre de production trouvé</div>
            </div>
        </div>

        <!-- Modal Détails de l'Ordre -->
        <div v-if="afficherModalDetails" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
            <div class="flex max-h-[90vh] w-full max-w-4xl flex-col rounded-xl bg-white shadow-2xl">
                <!-- En-tête du modal -->
                <div class="flex items-center justify-between rounded-t-xl border-b border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50 p-6">
                    <h2 class="flex items-center text-2xl font-bold text-gray-900">
                        <svg class="mr-3 h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                            ></path>
                        </svg>
                        Détails de l'Ordre de Production
                    </h2>
                    <button @click="fermerModalDetails" class="text-gray-400 transition-colors hover:text-gray-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <!-- Contenu principal avec défilement -->
                <div v-if="ordreDetails" class="flex-1 space-y-6 overflow-y-auto p-6">
                    <!-- En-tête avec statut et priorité -->
                    <div class="rounded-xl border border-blue-200 bg-gradient-to-r from-blue-50 to-indigo-50 p-6">
                        <div class="flex items-start justify-between">
                            <div>
                                <h3 class="mb-2 text-xl font-bold text-gray-900">{{ ordreDetails.numero_ordre }}</h3>
                                <p class="text-gray-600">{{ ordreDetails.description || 'Aucune description' }}</p>
                            </div>
                            <div class="flex gap-3">
                                <span :class="getStatutClass(ordreDetails.statut)" class="rounded-full px-3 py-1 text-sm font-medium">
                                    {{ getStatutLabel(ordreDetails.statut) }}
                                </span>
                                <span :class="getPrioriteClass(ordreDetails.priorite)" class="rounded-full px-3 py-1 text-sm font-medium">
                                    {{ getPrioriteLabel(ordreDetails.priorite) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Informations principales -->
                    <div class="grid gap-6 md:grid-cols-2">
                        <!-- Article à produire -->
                        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                            <h4 class="mb-4 flex items-center text-lg font-semibold text-gray-900">
                                <svg class="mr-2 h-5 w-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"
                                    ></path>
                                </svg>
                                Article à Produire
                            </h4>
                            <div class="space-y-2">
                                <p class="text-sm text-gray-600">
                                    <span class="font-medium">Nom:</span> {{ getArticleLibelle(ordreDetails.article_produit_uuid || ordreDetails.article_produit_id) }}
                                </p>
                                <p class="text-sm text-gray-600">
                                    <span class="font-medium">Quantité:</span> {{ displayNumber(ordreDetails.quantite_a_produire) }}
                                    unités
                                </p>
                                <p class="text-sm text-gray-600">
                                    <span class="font-medium">Produit:</span> {{ displayNumber(ordreDetails.quantite_produite || 0) }}
                                    unités
                                </p>
                                <div class="mt-3">
                                    <div class="mb-1 flex justify-between text-sm text-gray-600">
                                        <span>Progression</span>
                                        <span
                                            >{{ Math.round(((ordreDetails.quantite_produite || 0) / ordreDetails.quantite_a_produire) * 100) }}%</span
                                        >
                                    </div>
                                    <div class="h-2 w-full rounded-full bg-gray-200">
                                        <div
                                            class="h-2 rounded-full bg-green-600"
                                            :style="{
                                                width:
                                                    Math.min(((ordreDetails.quantite_produite || 0) / ordreDetails.quantite_a_produire) * 100, 100) +
                                                    '%',
                                            }"
                                        ></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Dates et planning -->
                        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                            <h4 class="mb-4 flex items-center text-lg font-semibold text-gray-900">
                                <svg class="mr-2 h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                    ></path>
                                </svg>
                                Planning
                            </h4>
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-600">Date de début:</span>
                                    <span class="text-sm font-medium">{{ formatDate(ordreDetails.date_debut) }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-600">Date de fin prévue:</span>
                                    <span class="text-sm font-medium">{{ formatDate(ordreDetails.date_fin_prevue) }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-600">Durée prévue:</span>
                                    <span class="text-sm font-medium"
                                        >{{ calculerDuree(ordreDetails.date_debut, ordreDetails.date_fin_prevue) }} jours</span
                                    >
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Coûts -->
                    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                        <h4 class="mb-4 flex items-center text-lg font-semibold text-gray-900">
                            <svg class="mr-2 h-5 w-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"
                                ></path>
                            </svg>
                            Coûts Estimés
                        </h4>
                        <div class="grid gap-4 md:grid-cols-3">
                            <div class="rounded-lg bg-blue-50 p-4 text-center">
                                <p class="text-sm text-gray-600">Matières premières</p>
                                <p class="text-lg font-bold text-blue-600">{{ formatPrix(ordreDetails.cout_matieres) }}</p>
                            </div>
                            <div class="rounded-lg bg-green-50 p-4 text-center">
                                <p class="text-sm text-gray-600">Main d'œuvre</p>
                                <p class="text-lg font-bold text-green-600">{{ formatPrix(ordreDetails.cout_main_oeuvre) }}</p>
                            </div>
                            <div class="rounded-lg bg-purple-50 p-4 text-center">
                                <p class="text-sm text-gray-600">Total estimé</p>
                                <p class="text-lg font-bold text-purple-600">{{ formatPrix(ordreDetails.cout_total_estime) }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Composants -->
                    <div
                        v-if="ordreDetails.composants && ordreDetails.composants.length > 0"
                        class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
                    >
                        <h4 class="mb-4 flex items-center text-lg font-semibold text-gray-900">
                            <svg class="mr-2 h-5 w-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"
                                ></path>
                            </svg>
                            Composants Nécessaires
                        </h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Article</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Quantité requise</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Quantité consommée</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Coût unitaire</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Coût total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <tr v-for="composant in ordreDetails.composants" :key="composant.id" class="hover:bg-gray-50">
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ getArticleLibelle(composant.article_uuid || composant.article_id) }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ displayNumber(composant.quantite_requise) }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ displayNumber(composant.quantite_consommee || 0) }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ formatPrix(composant.cout_unitaire) }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ formatPrix(composant.cout_total) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Informations supplémentaires -->
                    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                        <h4 class="mb-4 flex items-center text-lg font-semibold text-gray-900">
                            <svg class="mr-2 h-5 w-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                ></path>
                            </svg>
                            Informations Supplémentaires
                        </h4>
                        <div class="grid gap-4 text-sm md:grid-cols-2">
                            <div>
                                <p class="text-gray-600">
                                    <span class="font-medium">Créé le:</span> {{ formatDateComplete(ordreDetails.created_at) }}
                                </p>
                                <p class="text-gray-600">
                                    <span class="font-medium">Modifié le:</span> {{ formatDateComplete(ordreDetails.updated_at) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-gray-600">
                                    <span class="font-medium">Responsable:</span>
                                    {{ ordreDetails.responsable ? ordreDetails.responsable.name : 'Non assigné' }}
                                </p>
                                <p class="text-gray-600"><span class="font-medium">ID:</span> {{ ordreDetails.id }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Boutons d'action (fixe en bas) -->
                <div class="flex justify-end gap-4 rounded-b-xl border-t border-gray-200 bg-gray-50 p-6">
                    <button
                        @click="fermerModalDetails"
                        class="rounded-lg border border-gray-300 px-6 py-3 text-gray-700 transition-colors hover:bg-gray-50"
                    >
                        Fermer
                    </button>
                    <button
                        v-if="ordreDetails.statut === 'en_attente'"
                        @click="demarrerOrdre(ordreDetails)"
                        class="rounded-lg bg-green-600 px-6 py-3 font-medium text-white transition-colors hover:bg-green-700"
                    >
                        🚀 Démarrer
                    </button>
                    <button
                        v-if="ordreDetails.statut === 'en_cours'"
                        @click="terminerOrdre(ordreDetails)"
                        class="rounded-lg bg-orange-600 px-6 py-3 font-medium text-white transition-colors hover:bg-orange-700"
                    >
                        ✅ Terminer
                    </button>
                    <button
                        v-if="ordreDetails.statut === 'en_attente'"
                        @click="editerOrdre(ordreDetails)"
                        class="rounded-lg bg-blue-600 px-6 py-3 font-medium text-white transition-colors hover:bg-blue-700"
                    >
                        Modifier
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de confirmation pour terminer l'ordre -->
        <div v-if="afficherModalTerminer" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
            <div class="flex max-h-[90vh] w-full max-w-2xl flex-col rounded-xl bg-white shadow-2xl">
                <!-- En-tête du modal -->
                <div class="flex items-center justify-between rounded-t-xl border-b border-gray-200 bg-gradient-to-r from-green-50 to-emerald-50 p-6">
                    <h2 class="flex items-center text-2xl font-bold text-gray-900">
                        <div class="mr-3 rounded-lg bg-gradient-to-r from-green-600 to-emerald-600 p-2">
                            <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>
                        Finaliser l'Ordre de Production
                    </h2>
                    <button @click="fermerModalTerminer" class="text-gray-400 transition-colors hover:text-gray-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <!-- Contenu principal avec défilement -->
                <div v-if="ordreATerminer" class="flex-1 space-y-6 overflow-y-auto p-6">
                    <!-- Récapitulatif de l'ordre -->
                    <div class="rounded-xl border border-blue-200 bg-gradient-to-r from-blue-50 to-indigo-50 p-6">
                        <h3 class="mb-4 flex items-center text-lg font-semibold text-blue-800">
                            <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                ></path>
                            </svg>
                            Récapitulatif de l'ordre
                        </h3>
                        <div class="grid gap-4 text-sm md:grid-cols-2">
                            <div>
                                <p class="text-gray-700"><span class="font-medium">Numéro:</span> {{ ordreATerminer.numero_ordre }}</p>
                                <p class="text-gray-700">
                                    <span class="font-medium">Article:</span> {{ getArticleLibelle(ordreATerminer.article_produit_uuid || ordreATerminer.article_produit_id) }}
                                </p>
                                <p class="text-gray-700">
                                    <span class="font-medium">Quantité prévue:</span> {{ displayNumber(ordreATerminer.quantite_a_produire) }} unités
                                </p>
                            </div>
                            <div>
                                <p class="text-gray-700"><span class="font-medium">Date début:</span> {{ formatDate(ordreATerminer.date_debut) }}</p>
                                <p class="text-gray-700">
                                    <span class="font-medium">Date fin prévue:</span> {{ formatDate(ordreATerminer.date_fin_prevue) }}
                                </p>
                                <p class="text-gray-700">
                                    <span class="font-medium">Priorité:</span> {{ getPrioriteLabel(ordreATerminer.priorite) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Formulaire de saisie de la quantité produite -->
                    <div class="rounded-xl border border-green-200 bg-gradient-to-r from-green-50 to-emerald-50 p-6">
                        <h3 class="mb-4 flex items-center text-lg font-semibold text-green-800">
                            <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"
                                ></path>
                            </svg>
                            Quantité réellement produite
                        </h3>
                        <div class="space-y-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Quantité produite * <span class="text-red-500">(obligatoire)</span>
                                </label>
                                <p class="mb-2 text-xs text-gray-500">Saisissez la quantité réellement produite lors de cette production</p>
                                <input
                                    v-model.number="formTerminer.quantite_produite"
                                    type="number"
                                    min="0.01"
                                    step="0.01"
                                    required
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    placeholder="Ex: 95.5"
                                />
                                <p class="mt-1 text-xs text-gray-500">
                                    Quantité prévue: {{ displayNumber(ordreATerminer.quantite_a_produire) }} unités
                                </p>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Observations qualité (optionnel) </label>
                                <textarea
                                    v-model="formTerminer.observations_qualite"
                                    rows="3"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    placeholder="Notes sur la qualité, problèmes rencontrés, etc."
                                ></textarea>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"> Notes supplémentaires (optionnel) </label>
                                <textarea
                                    v-model="formTerminer.notes"
                                    rows="2"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                    placeholder="Autres observations, commentaires..."
                                ></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Avertissement -->
                    <div class="rounded-xl border border-orange-200 bg-gradient-to-r from-orange-50 to-amber-50 p-4">
                        <div class="flex items-start">
                            <svg class="mt-0.5 mr-2 h-5 w-5 flex-shrink-0 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"
                                ></path>
                            </svg>
                            <div>
                                <p class="text-sm font-medium text-orange-800">Important</p>
                                <p class="mt-1 text-sm text-orange-700">
                                    Cette action va créer un enregistrement de production dans la base de données et marquer l'ordre comme terminé. La
                                    quantité saisie sera utilisée pour mettre à jour les stocks.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Boutons d'action (fixe en bas) -->
                <div class="flex justify-end gap-4 rounded-b-xl border-t border-gray-200 bg-gray-50 p-6">
                    <button
                        @click="fermerModalTerminer"
                        class="rounded-lg border border-gray-300 px-6 py-3 font-medium text-gray-700 transition-colors hover:bg-gray-50"
                    >
                        Annuler
                    </button>
                    <button
                        @click="finaliserOrdre"
                        :disabled="!formTerminer.quantite_produite || formTerminer.quantite_produite <= 0"
                        class="flex items-center rounded-lg bg-gradient-to-r from-green-600 to-emerald-600 px-6 py-3 font-medium text-white shadow-lg transition-all duration-200 hover:from-green-700 hover:to-emerald-700 hover:shadow-xl disabled:cursor-not-allowed disabled:from-gray-400 disabled:to-gray-500"
                    >
                        <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        Finaliser la production
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { computed, onMounted, ref } from 'vue';

const identifiant = (element) => element?.uuid || element?.id;
const memeElement = (element, identifiantAttendu) =>
    element && identifiantAttendu && (element.uuid === identifiantAttendu || String(element.id) === String(identifiantAttendu));

// État réactif
const ordres = ref([]);
const articles = ref([]);
const afficherModal = ref(false);
const ordreEdite = ref(null);
const composants = ref([]);

// Variables pour la recherche intelligente d'articles
const rechercheArticle = ref('');
const articlesFiltres = ref([]);
const afficherListeArticles = ref(false);
const articleSelectionne = ref(null);
const rechercheEnCours = ref(false);

// Variables pour le modal de détails
const afficherModalDetails = ref(false);
const ordreDetails = ref(null);

// Variables pour le modal de finalisation
const afficherModalTerminer = ref(false);
const ordreATerminer = ref(null);
const formTerminer = ref({
    quantite_produite: 0,
    observations_qualite: '',
    notes: '',
});

// Filtres
const filtres = ref({
    recherche: '',
    statut: '',
    article_produit_id: '',
    article_produit_uuid: '',
    priorite: '',
});

// Formulaire
const form = ref({
    numero_ordre: '',
    article_produit_id: '',
    article_produit_uuid: '',
    quantite_a_produire: 1,
    date_debut: '',
    date_fin_prevue: '',
    priorite: 'NORMALE',
    statut: 'EN_ATTENTE',
    description: '',
    cout_matieres: 0,
    cout_main_oeuvre: 0,
});

// Computed properties
const ordresFiltres = computed(() => {
    let result = ordres.value;

    // Filtre par recherche
    if (filtres.value.recherche) {
        const terme = filtres.value.recherche.toLowerCase();
        result = result.filter((ordre) => ordre.numero_ordre.toLowerCase().includes(terme) || ordre.description?.toLowerCase().includes(terme));
    }

    // Filtre par statut
    if (filtres.value.statut) {
        result = result.filter((ordre) => ordre.statut === filtres.value.statut);
    }

    // Filtre par article produit
    if (filtres.value.article_produit_id) {
        result = result.filter((ordre) => memeElement({ id: ordre.article_produit_id, uuid: ordre.article_produit_uuid }, filtres.value.article_produit_id));
    }

    // Filtre par priorité
    if (filtres.value.priorite) {
        result = result.filter((ordre) => ordre.priorite === filtres.value.priorite);
    }

    return result;
});

const coutTotalEstime = computed(() => {
    return (form.value.cout_matieres || 0) + (form.value.cout_main_oeuvre || 0);
});

// Computed properties pour la recherche intelligente
const rechercheArticleTrim = computed(() => {
    return rechercheArticle.value ? rechercheArticle.value.trim() : '';
});

const afficherListeRecherche = computed(() => {
    return afficherListeArticles.value && (articlesFiltres.value.length > 0 || rechercheArticleTrim.value);
});

const aucunResultatTrouve = computed(() => {
    return articlesFiltres.value.length === 0 && rechercheArticleTrim.value;
});

const afficherErreurSelection = computed(() => {
    return !form.value.article_produit_id && rechercheArticle.value;
});

// Méthodes
const chargerDonnees = async () => {
    try {
        const [ordresRes, articlesRes] = await Promise.all([
            axiosInstance.get('/api/ordres-production'),
            axiosInstance.get('/articles?with=categorie'),
        ]);
        ordres.value = ordresRes.data;
        articles.value = articlesRes.data;

        // Initialiser la liste des articles filtrés
        articlesFiltres.value = articles.value.slice(0, 10);
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
    }
};

const nouvelOrdre = () => {
    ordreEdite.value = null;
    reinitialiserForm();
    afficherModal.value = true;
};

const editerOrdre = (ordre) => {
    ordreEdite.value = ordre;
    form.value = { ...ordre };

    // Mettre à jour l'article sélectionné pour la recherche
    const articleIdentifiant = ordre.article_produit_uuid || ordre.article_produit_id;
    if (articleIdentifiant) {
        const article = articles.value.find((a) => memeElement(a, articleIdentifiant));
        if (article) {
            articleSelectionne.value = article;
            rechercheArticle.value = article.libelle || article.nom;
        }
    }

    // Charger les composants de l'ordre
    chargerComposantsOrdre(identifiant(ordre));
    afficherModal.value = true;
};

const fermerModal = () => {
    afficherModal.value = false;
    ordreEdite.value = null;
    reinitialiserForm();
};

const reinitialiserForm = () => {
    form.value = {
        numero_ordre: '',
        article_produit_id: '',
        quantite_a_produire: 1,
        date_debut: '',
        date_fin_prevue: '',
        priorite: 'normale',
        statut: 'en_attente',
        description: '',
        cout_matieres: 0,
        cout_main_oeuvre: 0,
    };
    composants.value = [];

    // Réinitialiser la recherche d'articles
    rechercheArticle.value = '';
    articlesFiltres.value = [];
    afficherListeArticles.value = false;
    articleSelectionne.value = null;
};

const genererNumero = async () => {
    try {
        const response = await axiosInstance.get('/api/ordres-production/generer-numero');
        form.value.numero_ordre = response.data.numero_ordre;
    } catch (error) {
        console.error('Erreur lors de la génération du numéro:', error);
    }
};

// Méthodes pour la recherche intelligente d'articles
let timeoutRecherche = null;

const filtrerArticles = () => {
    // Annuler la recherche précédente
    if (timeoutRecherche) {
        clearTimeout(timeoutRecherche);
    }

    // Délai de 300ms pour éviter trop de recherches
    timeoutRecherche = setTimeout(() => {
        rechercheEnCours.value = true;

        if (!rechercheArticle.value.trim()) {
            articlesFiltres.value = articles.value.slice(0, 10); // Afficher les 10 premiers articles
            rechercheEnCours.value = false;
            return;
        }

        const terme = rechercheArticle.value.toLowerCase();
        articlesFiltres.value = articles.value
            .filter((article) => {
                const nom = (article.libelle || article.nom || '').toLowerCase();
                const code = (article.code || '').toLowerCase();
                const categorie = (article.categorie?.nom || '').toLowerCase();

                return nom.includes(terme) || code.includes(terme) || categorie.includes(terme);
            })
            .slice(0, 10); // Limiter à 10 résultats

        rechercheEnCours.value = false;
    }, 300);
};

const selectionnerArticle = (article) => {
    form.value.article_produit_id = article.id;
    form.value.article_produit_uuid = identifiant(article);
    articleSelectionne.value = article;
    rechercheArticle.value = article.libelle || article.nom;
    afficherListeArticles.value = false;

    // Charger les composants pour cet article
    chargerComposants();
};

const deselectionnerArticle = () => {
    form.value.article_produit_id = '';
    form.value.article_produit_uuid = '';
    articleSelectionne.value = null;
    rechercheArticle.value = '';
    composants.value = [];
};

const fermerListeArticles = () => {
    setTimeout(() => {
        afficherListeArticles.value = false;
    }, 200);
};

const formatPrix = (prix) => {
    if (!prix) return 'N/A';
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XOF',
    }).format(prix);
};

// Gestion du clavier pour la recherche
const handleKeydown = (event) => {
    if (!afficherListeArticles.value || articlesFiltres.value.length === 0) return;

    const currentIndex = articlesFiltres.value.findIndex((article) => article.id == form.value.article_produit_id);

    switch (event.key) {
        case 'ArrowDown':
            event.preventDefault();
            const nextIndex = currentIndex < articlesFiltres.value.length - 1 ? currentIndex + 1 : 0;
            selectionnerArticle(articlesFiltres.value[nextIndex]);
            break;
        case 'ArrowUp':
            event.preventDefault();
            const prevIndex = currentIndex > 0 ? currentIndex - 1 : articlesFiltres.value.length - 1;
            selectionnerArticle(articlesFiltres.value[prevIndex]);
            break;
        case 'Enter':
            event.preventDefault();
            if (articlesFiltres.value.length > 0) {
                selectionnerArticle(articlesFiltres.value[0]);
            }
            break;
        case 'Escape':
            afficherListeArticles.value = false;
            break;
    }
};

const ajouterComposant = () => {
    composants.value.push({
        article_uuid: '',
        quantite_necessaire: 0,
        stock_disponible: 0,
    });
};

const supprimerComposant = (index) => {
    composants.value.splice(index, 1);
};

const chargerComposants = async () => {
    if (form.value.article_produit_uuid || form.value.article_produit_id) {
        try {
            // Pour l'instant, on ne crée pas de composants automatiquement
            // L'utilisateur peut en ajouter manuellement s'il le souhaite
            composants.value = [];

            // TODO: Implémenter l'API des composants
            // const response = await axiosInstance.get(`/api/articles/${form.value.article_produit_id}/composants`)
            // composants.value = response.data.map(comp => ({
            //     article_id: comp.article_id,
            //     quantite_necessaire: comp.quantite_necessaire,
            //     stock_disponible: comp.stock_disponible || 0
            // }))
        } catch (error) {
            console.error('Erreur lors du chargement des composants:', error);
            composants.value = [];
        }
    }
};

const chargerComposantsOrdre = async (ordreId) => {
    try {
        const response = await axiosInstance.get(`/api/ordres-production/${ordreId}/composants`);
        composants.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des composants:', error);
        composants.value = [];
    }
};

const sauverOrdre = async () => {
    try {
        // Filtrer les composants vides
        const composantsValides = composants.value.filter((comp) => comp.article_uuid && comp.quantite_necessaire > 0);

        const dataToSend = {
            ...form.value,
            composants: composantsValides,
        };

        let response;
        if (ordreEdite.value) {
            response = await axiosInstance.put(`/api/ordres-production/${identifiant(ordreEdite.value)}`, dataToSend);
            const index = ordres.value.findIndex((o) => memeElement(o, identifiant(ordreEdite.value)));
            ordres.value[index] = response.data;
        } else {
            response = await axiosInstance.post('/api/ordres-production', dataToSend);
            ordres.value.push(response.data);
        }

        fermerModal();
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        if (window.$toast) {
            if (error.response?.data?.errors) {
                window.$toast.error('Erreurs de validation: ' + JSON.stringify(error.response.data.errors));
            } else {
                window.$toast.error('Erreur lors de la sauvegarde');
            }
        } else {
            if (error.response?.data?.errors) {
                alert('Erreurs de validation: ' + JSON.stringify(error.response.data.errors));
            }
        }
    }
};

const confirmerSuppression = async (ordre) => {
    if (!confirm(`Êtes-vous sûr de vouloir supprimer l'ordre de production "${ordre.numero_ordre}" ?`)) {
        return;
    }

    try {
        await axiosInstance.delete(`/api/ordres-production/${identifiant(ordre)}`);
        const index = ordres.value.findIndex((o) => memeElement(o, identifiant(ordre)));
        if (index > -1) {
            ordres.value.splice(index, 1);
        }
    } catch (error) {
        console.error('Erreur lors de la suppression:', error);
        if (window.$toast) {
            if (error.response?.data?.message) {
                window.$toast.error(error.response.data.message);
            } else {
                window.$toast.error('Erreur lors de la suppression');
            }
        } else {
            if (error.response?.data?.message) {
                alert(error.response.data.message);
            }
        }
    }
};

const voirDetails = async (ordre) => {
    try {
        // Charger les détails complets de l'ordre
        const response = await axiosInstance.get(`/api/ordres-production/${identifiant(ordre)}`);
        ordreDetails.value = response.data;
        afficherModalDetails.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement des détails:', error);
        // Fallback: utiliser les données de base
        ordreDetails.value = ordre;
        afficherModalDetails.value = true;
    }
};

const fermerModalDetails = () => {
    afficherModalDetails.value = false;
    ordreDetails.value = null;
};

const calculerDuree = (dateDebut, dateFin) => {
    if (!dateDebut || !dateFin) return 0;
    const debut = new Date(dateDebut);
    const fin = new Date(dateFin);
    const diffTime = Math.abs(fin - debut);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    return diffDays;
};

const formatDateComplete = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

// Méthodes utilitaires
const getArticleLibelle = (articleIdentifiant) => {
    const article = articles.value.find((a) => memeElement(a, articleIdentifiant));
    return article ? article.libelle || article.nom : 'Article inconnu';
};

const getStatutLabel = (statut) => {
    const labels = {
        en_attente: 'En attente',
        en_cours: 'En cours',
        termine: 'Terminé',
        annule: 'Annulé',
    };
    return labels[statut] || statut;
};

const getStatutClass = (statut) => {
    const classes = {
        en_attente: 'bg-yellow-100 text-yellow-800',
        en_cours: 'bg-blue-100 text-blue-800',
        termine: 'bg-green-100 text-green-800',
        annule: 'bg-red-100 text-red-800',
    };
    return classes[statut] || 'bg-gray-100 text-gray-800';
};

const getPrioriteLabel = (priorite) => {
    const labels = {
        basse: 'Faible',
        normale: 'Normale',
        haute: 'Élevée',
        urgente: 'Urgente',
    };
    return labels[priorite] || priorite;
};

const getPrioriteClass = (priorite) => {
    const classes = {
        basse: 'bg-green-100 text-green-800',
        normale: 'bg-blue-100 text-blue-800',
        haute: 'bg-orange-100 text-orange-800',
        urgente: 'bg-red-100 text-red-800',
    };
    return classes[priorite] || 'bg-gray-100 text-gray-800';
};

const formatDate = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('fr-FR');
};

const reinitialiserFiltres = () => {
    filtres.value = {
        recherche: '',
        statut: '',
        article_produit_id: '',
        priorite: '',
    };
};

const exporterCSV = async () => {
    try {
        const response = await axiosInstance.get('/api/ordres-production/export/csv', {
            responseType: 'blob',
        });

        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `ordres_production_${new Date().toISOString().split('T')[0]}.csv`);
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
        const response = await axiosInstance.get('/api/ordres-production/statistiques');
        // Implémenter l'affichage des statistiques
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques:', error);
    }
};

const demarrerOrdre = async (ordre) => {
    if (!ordre) return;

    // Vérifier que l'ordre peut être démarré
    if (ordre.statut !== 'en_attente') {
        if (window.$toast) {
            window.$toast.warning('Seuls les ordres en attente peuvent être démarrés');
        } else {
            alert('Seuls les ordres en attente peuvent être démarrés');
        }
        return;
    }

    if (
        !confirm(
            `Êtes-vous sûr de vouloir démarrer l'ordre de production "${ordre.numero_ordre}" ?\n\nCette action va :\n• Marquer l'ordre comme "En cours"\n• Enregistrer la date de début réelle`,
        )
    ) {
        return;
    }

    try {
        const response = await axiosInstance.post(`/api/ordres-production/${identifiant(ordre)}/demarrer`);

        // Mettre à jour l'ordre dans la liste
        const index = ordres.value.findIndex((o) => memeElement(o, identifiant(ordre)));
        if (index > -1) {
            ordres.value[index] = response.data.ordre;
        }

        // Mettre à jour les détails si le modal est ouvert
        if (ordreDetails.value && memeElement(ordreDetails.value, identifiant(ordre))) {
            ordreDetails.value = response.data.ordre;
        }

        // Utiliser le système de toast pour le succès
        if (window.$toast) {
            window.$toast.success("Ordre de production démarré avec succès !\n\nL'ordre est maintenant en cours de production.");
        } else {
            alert("✅ Ordre de production démarré avec succès !\n\nL'ordre est maintenant en cours de production.");
        }
    } catch (error) {
        console.error('Erreur lors du démarrage:', error);
        if (window.$toast) {
            if (error.response?.data?.message) {
                window.$toast.error('Erreur lors du démarrage: ' + error.response.data.message);
            } else {
                window.$toast.error("Erreur lors du démarrage de l'ordre de production");
            }
        } else {
            if (error.response?.data?.message) {
                alert('Erreur lors du démarrage: ' + error.response.data.message);
            } else {
                alert("Erreur lors du démarrage de l'ordre de production");
            }
        }
    }
};

const terminerOrdre = async (ordre) => {
    if (!ordre) return;

    // Afficher le modal de finalisation
    ordreATerminer.value = ordre;
    formTerminer.value = {
        quantite_produite: ordre.quantite_a_produire, // Valeur par défaut
        observations_qualite: '',
        notes: '',
    };
    afficherModalTerminer.value = true;
};

const fermerModalTerminer = () => {
    afficherModalTerminer.value = false;
    ordreATerminer.value = null;
    formTerminer.value = {
        quantite_produite: 0,
        observations_qualite: '',
        notes: '',
    };
};

const finaliserOrdre = async () => {
    if (!ordreATerminer.value) return;

    // Debug: Afficher la valeur avant validation

    // Validation
    if (!formTerminer.value.quantite_produite || formTerminer.value.quantite_produite <= 0) {
        if (window.$toast) {
            window.$toast.error('Veuillez saisir une quantité produite valide');
        } else {
            alert('Veuillez saisir une quantité produite valide');
        }
        return;
    }

    try {
        const dataToSend = {
            quantite_produite: parseFloat(formTerminer.value.quantite_produite),
            observations_qualite: formTerminer.value.observations_qualite,
            notes: formTerminer.value.notes,
        };

        const response = await axiosInstance.post(`/api/ordres-production/${identifiant(ordreATerminer.value)}/terminer`, dataToSend);

        // Mettre à jour l'ordre dans la liste
        const index = ordres.value.findIndex((o) => memeElement(o, identifiant(ordreATerminer.value)));
        if (index > -1) {
            ordres.value[index] = response.data.ordre;
        }

        // Mettre à jour les détails si le modal est ouvert
        if (ordreDetails.value && memeElement(ordreDetails.value, identifiant(ordreATerminer.value))) {
            ordreDetails.value = response.data.ordre;
        }

        // Debug: Afficher la valeur dans la réponse

        // Fermer le modal
        fermerModalTerminer();

        // Utiliser la valeur de la réponse du serveur pour le message
        const quantiteProduite = response.data.ordre?.quantite_produite || formTerminer.value.quantite_produite;

        // Utiliser le système de toast pour le succès
        if (window.$toast) {
            window.$toast.success(
                `Ordre de production finalisé avec succès !\n\nQuantité produite: ${quantiteProduite} unités\nUn enregistrement de production a été créé dans la base de données.`,
            );
        } else {
            // Fallback vers alert si toast non disponible
            alert(
                '✅ Ordre de production finalisé avec succès !\n\n' +
                    `Quantité produite: ${quantiteProduite} unités\n` +
                    'Un enregistrement de production a été créé dans la base de données.',
            );
        }
    } catch (error) {
        console.error('Erreur lors de la finalisation:', error);
        if (window.$toast) {
            if (error.response?.data?.message) {
                window.$toast.error('Erreur lors de la finalisation: ' + error.response.data.message);
            } else {
                window.$toast.error("Erreur lors de la finalisation de l'ordre de production");
            }
        } else {
            if (error.response?.data?.message) {
                alert('Erreur lors de la finalisation: ' + error.response.data.message);
            } else {
                alert("Erreur lors de la finalisation de l'ordre de production");
            }
        }
    }
};

// Initialisation
onMounted(() => {
    chargerDonnees();
});
</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
}
</style>
