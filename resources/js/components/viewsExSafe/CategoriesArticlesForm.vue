<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <!-- En-tête -->
        <div class="mb-6 flex flex-col items-start justify-between sm:flex-row sm:items-center">
            <div>
                <h1 class="mb-2 text-3xl font-bold" :class="isConsultationMode ? 'text-blue-800' : isActionMode ? 'text-orange-800' : isCreateMode ? 'text-green-800' : 'text-gray-800'">
                    {{ isConsultationMode ? '📋 Consultation des Familles d\'Articles' : isActionMode ? '⚙️ Actions sur les Familles d\'Articles' : isCreateMode ? '➕ Créer des Familles d\'Articles' : '📂 Gestion des Familles d\'Articles' }}
                </h1>
                <p class="text-gray-600">
                    {{ isConsultationMode ? 'Consultez les informations détaillées des familles d\'articles, leurs statuts et historiques' : isActionMode ? 'Effectuez des actions sur les familles d\'articles : modifier, supprimer, valider, etc.' : isCreateMode ? 'Créez de nouvelles familles d\'articles. Par défaut, seules les familles créées aujourd\'hui sont affichées.' : 'Gérez vos familles d\'articles' }}
                </p>
            </div>
            <div class="mt-4 flex flex-wrap gap-2 sm:mt-0">
                <button v-if="isCreateMode || (!isConsultationMode && !isActionMode)" @click="ouvrirModalAjout" class="rounded-lg bg-green-600 px-4 py-2 text-white shadow transition hover:bg-green-700">
                    ➕ Nouvelle Catégorie
                </button>
                <button @click="exporterCategories" class="rounded-lg bg-green-600 px-4 py-2 text-white shadow transition hover:bg-green-700">
                    📄 Exporter
                </button>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-blue-600">{{ categories.length }}</div>
                <div class="text-sm text-gray-600">Total Catégories</div>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-green-600">{{ categoriesActives.length }}</div>
                <div class="text-sm text-gray-600">Catégories Actives</div>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-orange-600">{{ totalArticles }}</div>
                <div class="text-sm text-gray-600">Articles Classés</div>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-purple-600">{{ categoriesAvecArticles.length }}</div>
                <div class="text-sm text-gray-600">Avec Articles</div>
            </div>
        </div>

        <!-- Statistiques ERP -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-indigo-600">{{ categoriesHierarchiques.length }}</div>
                <div class="text-sm text-gray-600">Hiérarchiques</div>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-teal-600">{{ categoriesAvecResponsable.length }}</div>
                <div class="text-sm text-gray-600">Avec Responsable</div>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-pink-600">{{ categoriesSynchronisees.length }}</div>
                <div class="text-sm text-gray-600">Synchronisées ERP</div>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-yellow-600">{{ categoriesAvecAlerte.length }}</div>
                <div class="text-sm text-gray-600">Avec Alerte Stock</div>
            </div>
        </div>

        <!-- Statistique éléments créés aujourd'hui -->
        <div v-if="categoriesCreesAujourdhui.length > 0" class="mb-6 rounded-lg border-2 border-blue-300 bg-blue-50 p-4 shadow">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-blue-700">{{ categoriesCreesAujourdhui.length }}</div>
                    <div class="text-sm font-medium text-blue-800">📅 Familles créées aujourd'hui</div>
                </div>
                <button
                    @click="filtres.crees_aujourdhui = true"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow transition hover:bg-blue-700"
                >
                    Voir les détails
                </button>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mb-6 rounded-lg bg-white p-4 shadow">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-lg font-semibold">🔍 Filtres de recherche</h3>
                <button @click="reinitialiserFiltres" class="rounded bg-gray-500 px-3 py-1 text-sm text-white transition-colors hover:bg-gray-600">
                    🔄 Réinitialiser
                </button>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Recherche</label>
                    <input
                        v-model="filtres.recherche"
                        placeholder="Nom, description..."
                        class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                    />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Type</label>
                    <select v-model="filtres.type_element" class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500">
                        <option value="">Tous les types</option>
                        <option value="marchandise">🛍️ Marchandise</option>
                        <option value="matiere_premiere">🏭 Matière Première</option>
                        <option value="produit_fini">🏭 Produit Fini</option>
                        <option value="emballage">📦 Emballage</option>
                        <option value="service">🛠️ Service</option>
                        <option value="autre">📋 Autre</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Statut</label>
                    <select v-model="filtres.statut" class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500">
                        <option value="">Tous les statuts</option>
                        <option value="actif">Actif</option>
                        <option value="inactif">Inactif</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Conditionnement</label>
                    <select
                        v-model="filtres.conditionnement"
                        class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Tous les conditionnements</option>
                        <option v-for="conditionnement in conditionnements" :key="conditionnement.id" :value="conditionnement.libelle">
                            📦 {{ conditionnement.libelle }}
                        </option>
                    </select>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date de début</label>
                    <input
                        type="date"
                        v-model="filtres.date_debut"
                        @change="handleDateChange"
                        class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                    />
                    <p class="mt-1 text-xs text-gray-500">Date de création minimale</p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date de fin</label>
                    <input
                        type="date"
                        v-model="filtres.date_fin"
                        @change="handleDateChange"
                        class="w-full rounded border p-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                    />
                    <p class="mt-1 text-xs text-gray-500">Date de création maximale</p>
                </div>
                <div class="flex items-end gap-4">
                    <label v-if="isCreateMode" class="flex items-center space-x-2">
                        <input
                            type="checkbox"
                            v-model="filtres.afficher_tous"
                            @change="handleAfficherTousChange"
                            class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                        />
                        <span class="text-sm font-medium text-gray-700">Afficher tous les éléments</span>
                    </label>
                    <label v-if="!isCreateMode" class="flex items-center space-x-2">
                        <input
                            type="checkbox"
                            v-model="filtres.crees_aujourdhui"
                            @change="handleCreesAujourdhuiChange"
                            class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                        />
                        <span class="text-sm font-medium text-gray-700">Afficher uniquement les éléments créés aujourd'hui</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Liste des catégories -->
        <div class="overflow-hidden rounded-lg bg-white shadow">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-blue-100 tracking-wider text-blue-800 uppercase">
                        <tr>
                            <th class="p-3 text-left">REF</th>
                            <th class="p-3 text-left">Libellé</th>
                            <th class="p-3 text-left">Catégorie parente</th>
                            <th class="p-3 text-left">Type</th>
                            <th class="p-3 text-left">Conditionnement</th>
                            <th class="p-3 text-center">Articles</th>
                            <th class="p-3 text-center">Statut</th>
                            <th class="p-3 text-left">Responsable</th>
                            <th class="p-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="categorie in categoriesFiltrees" :key="categorie.id" class="border-b transition-colors hover:bg-gray-50">
                            <td class="rounded bg-gray-100 p-3 px-2 py-1 font-mono text-sm">
                                {{ categorie.code }}
                            </td>
                            <td class="p-3">
                                <div class="font-medium">{{ categorie.libelle }}</div>
                            </td>
                            <td class="p-3">
                                <div v-if="categorie.categorie_parente" class="text-sm">
                                    <span class="font-mono text-gray-600">{{ categorie.categorie_parente.code }}</span>
                                    <span class="ml-2 text-gray-700">- {{ categorie.categorie_parente.libelle }}</span>
                                </div>
                                <span v-else class="text-sm text-gray-400 italic">Aucune</span>
                            </td>
                            <td class="p-3">
                                <span class="rounded-full px-2 py-1 text-xs" :class="getTypeBadgeClass(categorie.type_element)">
                                    {{ getTypeLabel(categorie.type_element) }}
                                </span>
                            </td>
                            <td class="p-3">
                                <span class="rounded-full px-2 py-1 text-xs" :class="getConditionnementClass(categorie.conditionnement)">
                                    {{ getConditionnementLabel(categorie.conditionnement) }}
                                </span>
                            </td>
                            <td class="p-3 text-center">
                                <span class="font-semibold">{{ categorie.articles_count || 0 }}</span>
                            </td>
                            <td class="p-3 text-center">
                                <span
                                    class="rounded-full px-2 py-1 text-xs"
                                    :class="categorie.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                >
                                    {{ categorie.actif ? 'Actif' : 'Inactif' }}
                                </span>
                            </td>
                            <td class="p-3">
                                <span v-if="categorie.responsable" class="text-sm text-gray-700">
                                    {{ categorie.responsable.name || categorie.responsable.email || 'N/A' }}
                                </span>
                                <span v-else class="text-sm text-gray-400 italic">Non assigné</span>
                            </td>
                            <td class="p-3 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <button
                                        @click="voirDetailsCategorie(categorie)"
                                        class="text-purple-600 transition hover:text-purple-800"
                                        :title="isConsultationMode ? 'Voir détails' : 'Voir détails'"
                                    >
                                        👁️
                                    </button>
                                    <button
                                        v-if="!isConsultationMode"
                                        @click="editerCategorie(categorie)"
                                        class="text-blue-600 transition hover:text-blue-800"
                                        title="Modifier"
                                    >
                                        ✏️
                                    </button>
                                    <button
                                        v-if="!isConsultationMode"
                                        @click="supprimerCategorie(categorie)"
                                        class="text-red-600 transition hover:text-red-800"
                                        title="Supprimer"
                                    >
                                        🗑️
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Message si aucun résultat -->
            <div v-if="categoriesFiltrees.length === 0" class="p-8 text-center text-gray-500">
                <div class="mb-4 text-4xl">📂</div>
                <div class="mb-2 text-lg font-semibold">Aucune catégorie trouvée</div>
                <div class="text-sm">Essayez de modifier vos critères de recherche</div>
            </div>
        </div>

        <!-- Modal d'ajout/modification -->
        <div v-if="showModal" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
            <div class="flex max-h-[95vh] w-full max-w-4xl flex-col rounded-lg bg-white shadow-xl">
                <!-- Header -->
                <div class="flex items-center justify-between rounded-t-lg border-b bg-gray-50 p-4">
                    <div>
                        <h3 class="text-lg font-semibold">{{ isEditing ? 'Modifier' : 'Nouvelle' }} Catégorie</h3>
                        <p class="text-sm text-gray-600">
                            {{ isEditing ? 'Modifiez les informations de la catégorie' : "Créez une nouvelle catégorie d'articles" }}
                        </p>
                        <p class="mt-1 text-xs text-red-600">* Champs obligatoires</p>
                    </div>
                    <button @click="fermerModal" class="p-2 text-gray-400 hover:text-gray-600">
                        <span class="text-2xl">×</span>
                    </button>
                </div>

                <!-- Content - Scrollable -->
                <div class="flex-1 overflow-y-auto p-6">
                    <form @submit.prevent="sauvegarderCategorie" class="space-y-6">
                        <!-- Section 1: Informations de base -->
                        <div class="rounded-lg border-2 border-blue-200 bg-blue-50 p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="text-2xl">📋</span>
                                <h4 class="text-lg font-bold text-blue-900">Informations de base</h4>
                            </div>

                            <div class="space-y-4">
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">
                                            Code <span class="text-red-600">*</span>
                                        </label>
                                        <input
                                            v-model="form.code"
                                            type="text"
                                            required
                                            class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 font-mono text-sm uppercase shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:outline-none"
                                            placeholder="Ex: HTPR0001"
                                            @input="onCodeChange"
                                        />
                                        <p class="mt-1.5 text-xs text-gray-600">💡 Saisissez le code complet (ex: HTPR0001, FSTO0001)</p>
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">
                                            Libellé <span class="text-red-600">*</span>
                                        </label>
                                        <AutoSuggestInput
                                            v-model="form.libelle"
                                            :suggestions="suggestionsLibelles"
                                            placeholder="Ex: Matières Premières"
                                            required
                                            @suggestion-selected="onSuggestionSelected"
                                        />
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800">Description</label>
                                    <textarea
                                        v-model="form.description"
                                        rows="3"
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:outline-none"
                                        placeholder="Description détaillée de la catégorie..."
                                    ></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Section 2: Configuration produit -->
                        <div class="rounded-lg border-2 border-green-200 bg-green-50 p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="text-2xl">🏭</span>
                                <h4 class="text-lg font-bold text-green-900">Configuration produit</h4>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800">
                                        Type d'élément <span class="text-red-600">*</span>
                                    </label>
                                    <select
                                        v-model="form.type_element"
                                        @change="updateCompteComptable"
                                        required
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-green-500 focus:ring-2 focus:ring-green-200 focus:outline-none"
                                    >
                                        <option value="">Sélectionner un type</option>
                                        <option value="marchandise">🛍️ Marchandise</option>
                                        <option value="matiere_premiere">🏭 Matière Première</option>
                                        <option value="produit_fini">🏭 Produit Fini</option>
                                        <option value="emballage">📦 Emballage</option>
                                        <option value="service">🛠️ Service</option>
                                        <option value="service">🚚 Transport</option>
                                        <option value="autre">📋 Autre</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800">Conditionnement</label>
                                    <select
                                        v-model="form.conditionnement_id"
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-green-500 focus:ring-2 focus:ring-green-200 focus:outline-none"
                                    >
                                        <option value="">Sélectionner un conditionnement</option>
                                        <option v-for="conditionnement in conditionnements" :key="conditionnement.id" :value="conditionnement.id">
                                            📦 {{ conditionnement.libelle }}
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Section 3: Informations ERP & Hiérarchie -->
                        <div class="rounded-lg border-2 border-purple-200 bg-purple-50 p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="text-2xl">📊</span>
                                <h4 class="text-lg font-bold text-purple-900">Informations ERP & Hiérarchie</h4>
                            </div>

                            <div class="space-y-4">
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                    <div>
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">Catégorie parente</label>
                                        <select
                                            v-model="form.categorie_parente_id"
                                            class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-purple-500 focus:ring-2 focus:ring-purple-200 focus:outline-none"
                                        >
                                            <option value="">Aucune catégorie parente</option>
                                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                                {{ cat.code }} - {{ cat.libelle }}
                                            </option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">Responsable</label>
                                        <input
                                            v-if="!isEditing"
                                            type="text"
                                            :value="currentUser?.name || 'Non disponible'"
                                            disabled
                                            class="w-full cursor-not-allowed rounded-lg border-2 border-gray-300 bg-gray-100 p-2.5 text-sm font-semibold text-gray-700 shadow-sm"
                                        />
                                        <select
                                            v-else
                                            v-model="form.responsable_id"
                                            class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-purple-500 focus:ring-2 focus:ring-purple-200 focus:outline-none"
                                        >
                                            <option value="">Aucun responsable</option>
                                            <option v-for="user in utilisateurs" :key="user.id" :value="user.id">
                                                {{ user.name }}
                                            </option>
                                        </select>
                                        <p v-if="!isEditing" class="mt-1.5 text-xs text-gray-600">
                                            👤 Responsable par défaut (non modifiable lors de la création)
                                        </p>
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">Niveau hiérarchique</label>
                                        <input
                                            v-model="form.niveau_hierarchique"
                                            type="number"
                                            min="1"
                                            max="10"
                                            class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-purple-500 focus:ring-2 focus:ring-purple-200 focus:outline-none"
                                            placeholder="1"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section 4: Gestion des stocks -->
                        <div class="rounded-lg border-2 border-orange-200 bg-orange-50 p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="text-2xl">📦</span>
                                <h4 class="text-lg font-bold text-orange-900">Gestion des stocks</h4>
                            </div>

                            <div class="space-y-4">
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">Seuil d'alerte stock</label>
                                        <input
                                            v-model="form.seuil_alerte"
                                            type="number"
                                            min="0"
                                            class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-orange-500 focus:ring-2 focus:ring-orange-200 focus:outline-none"
                                            placeholder="0"
                                        />
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">Stock maximum</label>
                                        <input
                                            v-model="form.stock_maximum"
                                            type="number"
                                            min="0"
                                            class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-orange-500 focus:ring-2 focus:ring-orange-200 focus:outline-none"
                                            placeholder="0"
                                        />
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">Conditions de stockage</label>
                                        <select
                                            v-model="form.conditions_stockage"
                                            class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-orange-500 focus:ring-2 focus:ring-orange-200 focus:outline-none"
                                        >
                                            <option value="">Aucune condition spéciale</option>
                                            <option value="temperature_controlee">🌡️ Température contrôlée</option>
                                            <option value="refrigeration">❄️ Réfrigération</option>
                                            <option value="congelation">🧊 Congélation</option>
                                            <option value="secheresse">☀️ Sécheresse</option>
                                            <option value="humidite_controlee">💧 Humidité contrôlée</option>
                                            <option value="obscurite">🌑 Obscurité</option>
                                            <option value="ventilation">💨 Ventilation</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-sm font-semibold text-gray-800">Durée de conservation (jours)</label>
                                        <input
                                            v-model="form.duree_conservation"
                                            type="number"
                                            min="0"
                                            class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-orange-500 focus:ring-2 focus:ring-orange-200 focus:outline-none"
                                            placeholder="0"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section 5: Informations complémentaires -->
                        <div class="rounded-lg border-2 border-indigo-200 bg-indigo-50 p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="text-2xl">📝</span>
                                <h4 class="text-lg font-bold text-indigo-900">Informations complémentaires</h4>
                            </div>

                            <div class="space-y-4">
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800">Tags/Mots-clés</label>
                                    <input
                                        v-model="form.tags"
                                        type="text"
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none"
                                        placeholder="tag1, tag2, tag3..."
                                    />
                                    <p class="mt-1.5 text-xs text-gray-600">💡 Séparez les tags par des virgules</p>
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-800">Notes internes</label>
                                    <textarea
                                        v-model="form.notes_internes"
                                        rows="3"
                                        class="w-full rounded-lg border-2 border-gray-300 bg-white p-2.5 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 focus:outline-none"
                                        placeholder="Notes internes pour la gestion..."
                                    ></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Section 6: Paramètres système -->
                        <div class="rounded-lg border-2 border-teal-200 bg-teal-50 p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="text-2xl">⚙️</span>
                                <h4 class="text-lg font-bold text-teal-900">Paramètres système</h4>
                            </div>

                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:gap-8">
                                <label class="group flex cursor-pointer items-center gap-2">
                                    <input
                                        v-model="form.actif"
                                        type="checkbox"
                                        class="h-5 w-5 rounded border-2 border-gray-300 text-teal-600 transition focus:ring-2 focus:ring-teal-200"
                                    />
                                    <span class="text-sm font-semibold text-gray-800 group-hover:text-teal-700"> ✅ Catégorie active </span>
                                </label>

                                <label class="group flex cursor-pointer items-center gap-2">
                                    <input
                                        v-model="form.synchronisation_erp"
                                        type="checkbox"
                                        class="h-5 w-5 rounded border-2 border-gray-300 text-teal-600 transition focus:ring-2 focus:ring-teal-200"
                                    />
                                    <span class="text-sm font-semibold text-gray-800 group-hover:text-teal-700"> 🔄 Synchronisation ERP </span>
                                </label>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Footer -->
                <div class="flex justify-end gap-2 rounded-b-lg border-t bg-gray-50 p-4">
                    <button @click="fermerModal" class="rounded border px-4 py-2 transition-colors hover:bg-gray-50">Annuler</button>
                    <button
                        @click="sauvegarderCategorie"
                        :disabled="sauvegardeEnCours"
                        class="rounded bg-blue-600 px-4 py-2 text-white transition-colors hover:bg-blue-700 disabled:bg-gray-400"
                    >
                        {{ sauvegardeEnCours ? 'Sauvegarde...' : isEditing ? 'Modifier' : 'Créer' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de confirmation de suppression -->
        <div v-if="showModalSuppression" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
            <div class="w-full max-w-md rounded-lg bg-white shadow-xl">
                <div class="p-6">
                    <h3 class="mb-4 text-lg font-semibold text-red-600">🗑️ Confirmer la suppression</h3>
                    <p class="mb-6 text-gray-600">
                        Êtes-vous sûr de vouloir supprimer la catégorie <strong>{{ categorieASupprimer?.libelle }}</strong> ? Cette action est
                        irréversible.
                    </p>
                    <div class="flex justify-end gap-2">
                        <button @click="annulerSuppression" class="rounded border px-4 py-2 transition-colors hover:bg-gray-50">Annuler</button>
                        <button @click="confirmerSuppression" class="rounded bg-red-600 px-4 py-2 text-white transition-colors hover:bg-red-700">
                            Supprimer
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de choix du format d'export -->
        <div v-if="showModalExport" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
            <div class="w-full max-w-md rounded-lg bg-white shadow-xl">
                <div class="p-6">
                    <h3 class="mb-4 text-lg font-semibold text-blue-800">📄 Exporter les catégories</h3>
                    <p class="mb-6 text-sm text-gray-600">Choisissez le format d'export souhaité :</p>

                    <div class="space-y-3">
                        <button
                            @click="telechargerFichier('pdf')"
                            class="flex w-full items-center justify-between rounded-lg border-2 border-red-200 bg-red-50 p-4 text-left transition hover:border-red-400 hover:bg-red-100"
                        >
                            <div>
                                <div class="font-semibold text-red-800">📕 Export PDF</div>
                                <div class="text-xs text-red-600">Document imprimable et professionnel (serveur)</div>
                            </div>
                            <span class="text-2xl">→</span>
                        </button>

                        <button
                            @click="telechargerFichier('csv')"
                            class="flex w-full items-center justify-between rounded-lg border-2 border-green-200 bg-green-50 p-4 text-left transition hover:border-green-400 hover:bg-green-100"
                        >
                            <div>
                                <div class="font-semibold text-green-800">📊 Export CSV</div>
                                <div class="text-xs text-green-600">Fichier Excel/tableur compatible</div>
                            </div>
                            <span class="text-2xl">→</span>
                        </button>

                        <button
                            @click="telechargerFichier('txt')"
                            class="flex w-full items-center justify-between rounded-lg border-2 border-blue-200 bg-blue-50 p-4 text-left transition hover:border-blue-400 hover:bg-blue-100"
                        >
                            <div>
                                <div class="font-semibold text-blue-800">📝 Export TXT</div>
                                <div class="text-xs text-blue-600">Fichier texte simple</div>
                            </div>
                            <span class="text-2xl">→</span>
                        </button>
                    </div>

                    <button @click="fermerModalExport" class="mt-6 w-full rounded border px-4 py-2 transition-colors hover:bg-gray-50">
                        Annuler
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de détails de catégorie -->
        <div v-if="showModalDetailsCategorie" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
            <div class="modal-details-print flex max-h-[95vh] w-full max-w-4xl flex-col rounded-lg bg-white shadow-xl">
                <!-- Header -->
                <div class="flex items-center justify-between rounded-t-lg border-b bg-gray-50 p-4">
                    <div>
                        <h3 class="text-lg font-semibold">🏷️ Détails de la catégorie</h3>
                        <p class="text-sm text-gray-600">{{ categorieSelectionne?.libelle }}</p>
                    </div>
                    <button @click="fermerModalDetailsCategorie" class="p-2 text-gray-400 hover:text-gray-600">
                        <span class="text-2xl">×</span>
                    </button>
                </div>

                <!-- Content -->
                <div class="flex-1 overflow-y-auto p-4">
                    <div v-if="categorieSelectionne" class="space-y-6">
                        <!-- Informations de base -->
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <h4 class="mb-3 text-lg font-semibold text-gray-800">📋 Informations de base</h4>
                                <div class="space-y-3">
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">Code:</span>
                                        <span class="rounded bg-gray-100 px-2 py-1 font-mono">{{ categorieSelectionne.code }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">Libellé:</span>
                                        <span class="font-semibold">{{ categorieSelectionne.libelle }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">Type d'élément:</span>
                                        <span class="rounded-full bg-blue-100 px-2 py-1 text-xs text-blue-800">
                                            {{ getTypeLabel(categorieSelectionne.type_element) }}
                                        </span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">Conditionnement:</span>
                                        <span>{{ getConditionnementLabel(categorieSelectionne.conditionnement) }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">Statut:</span>
                                        <span
                                            class="rounded-full px-2 py-1 text-xs"
                                            :class="categorieSelectionne.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                        >
                                            {{ categorieSelectionne.actif ? 'Actif' : 'Inactif' }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <h4 class="mb-3 text-lg font-semibold text-gray-800">📊 Informations ERP</h4>
                                <div class="space-y-3">
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">Catégorie parente:</span>
                                        <span>{{ categorieSelectionne.categorie_parente?.libelle || 'Aucune' }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">Responsable:</span>
                                        <span>{{ categorieSelectionne.responsable?.name || 'Non assigné' }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">Niveau hiérarchique:</span>
                                        <span>{{ categorieSelectionne.niveau_hierarchique || 1 }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Gestion des stocks -->
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <h4 class="mb-3 text-lg font-semibold text-gray-800">📦 Gestion des stocks</h4>
                                <div class="space-y-3">
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">Seuil d'alerte:</span>
                                        <span class="font-semibold text-orange-600">{{ categorieSelectionne.seuil_alerte || 0 }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">Stock maximum:</span>
                                        <span>{{ categorieSelectionne.stock_maximum || 0 }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">Conditions de stockage:</span>
                                        <span>{{ getConditionsStockageLabel(categorieSelectionne.conditions_stockage) }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">Durée de conservation:</span>
                                        <span>{{ categorieSelectionne.duree_conservation || 0 }} jours</span>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <h4 class="mb-3 text-lg font-semibold text-gray-800">🔄 Synchronisation</h4>
                                <div class="space-y-3">
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">Synchronisation ERP:</span>
                                        <span
                                            class="rounded-full px-2 py-1 text-xs"
                                            :class="
                                                categorieSelectionne.synchronisation_erp ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
                                            "
                                        >
                                            {{ categorieSelectionne.synchronisation_erp ? 'Activée' : 'Désactivée' }}
                                        </span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">Date de création:</span>
                                        <span>{{ formatDate(categorieSelectionne.created_at) }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">Créé par:</span>
                                        <span>{{ categorieSelectionne.created_by?.name || categorieSelectionne.created_by?.email || 'Non disponible' }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">Dernière modification:</span>
                                        <span>{{ formatDate(categorieSelectionne.updated_at) }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">Modifié par:</span>
                                        <span>{{ categorieSelectionne.updated_by?.name || categorieSelectionne.updated_by?.email || 'Non disponible' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Description et notes -->
                        <div>
                            <h4 class="mb-3 text-lg font-semibold text-gray-800">📝 Description et notes</h4>
                            <div class="space-y-4">
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">Description</label>
                                    <div class="rounded border bg-gray-50 p-3">
                                        {{ categorieSelectionne.description || 'Aucune description' }}
                                    </div>
                                </div>
                                <div v-if="categorieSelectionne.tags">
                                    <label class="mb-1 block text-sm font-medium text-gray-700">Tags</label>
                                    <div class="flex flex-wrap gap-2">
                                        <span
                                            v-for="tag in categorieSelectionne.tags.split(',')"
                                            :key="tag"
                                            class="rounded-full bg-purple-100 px-2 py-1 text-xs text-purple-800"
                                        >
                                            {{ tag.trim() }}
                                        </span>
                                    </div>
                                </div>
                                <div v-if="categorieSelectionne.notes_internes">
                                    <label class="mb-1 block text-sm font-medium text-gray-700">Notes internes</label>
                                    <div class="rounded border bg-gray-50 p-3">
                                        {{ categorieSelectionne.notes_internes }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Statistiques -->
                        <div>
                            <h4 class="mb-3 text-lg font-semibold text-gray-800">📊 Statistiques</h4>
                            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                                <div class="rounded bg-blue-50 p-3">
                                    <div class="text-2xl font-bold text-blue-600">{{ categories.length }}</div>
                                    <div class="text-sm text-gray-600">Total Catégories</div>
                                </div>
                                <div class="rounded bg-green-50 p-3">
                                    <div class="text-2xl font-bold text-green-600">{{ categoriesActives.length }}</div>
                                    <div class="text-sm text-gray-600">Catégories Actives</div>
                                </div>
                                <div class="rounded bg-orange-50 p-3">
                                    <div class="text-2xl font-bold text-orange-600">{{ categoriesHierarchiques.length }}</div>
                                    <div class="text-sm text-gray-600">Avec Sous-catégories</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="flex justify-end gap-2 rounded-b-lg border-t bg-gray-50 p-4">
                    <button @click="imprimerDetails" class="rounded bg-blue-600 px-4 py-2 text-white transition-colors hover:bg-blue-700">
                        🖨️ Imprimer
                    </button>
                    
                    <button @click="fermerModalDetailsCategorie" class="rounded border px-4 py-2 transition-colors hover:bg-gray-50">Fermer</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { getDownloadUrl } from '@/utils/url';
import { usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import axiosInstance from '../../lib/axios';
import AutoSuggestInput from './AutoSuggestInput.vue';
import { useModeDetection } from '@/composables/useModeDetection';

// Props pour détecter le mode
const props = defineProps({
    title: {
        type: String,
        default: ''
    }
});

// Détecter les modes avec le composable
const { isCreateMode, isActionMode, isConsultationMode } = useModeDetection(() => props.title);

// Récupérer l'utilisateur connecté
const page = usePage();
const currentUser = computed(() => page.props.auth?.user);

// État réactif
const categories = ref([]);
const utilisateurs = ref([]);
const conditionnements = ref([]);
const showModal = ref(false);
const showModalSuppression = ref(false);
const showModalDetailsCategorie = ref(false);
const showModalExport = ref(false);
const isEditing = ref(false);
const sauvegardeEnCours = ref(false);
const categorieASupprimer = ref(null);
const categorieSelectionne = ref(null);

// Initialiser les filtres selon le mode
const filtres = ref({
    recherche: '',
    type_element: '',
    statut: '',
    conditionnement: '',
    date_debut: '',
    date_fin: '',
    crees_aujourdhui: false, // Sera initialisé dans onMounted selon le mode
    afficher_tous: false, // Case à cocher pour afficher tous les éléments
});

const form = ref({
    id: null,
    code: '',
    libelle: '',
    description: '',
    type_element: '',
    conditionnement: '',
    conditionnement_id: '', // Ajout du champ conditionnement_id pour la base de données
    actif: true,
    categorie_parente_id: '', // Ajout du champ catégorie parente
    responsable_id: '', // Ajout du champ responsable
    niveau_hierarchique: 1, // Ajout du champ niveau hiérarchique
    seuil_alerte: 0, // Ajout du champ seuil d'alerte
    stock_maximum: 0, // Ajout du champ stock maximum
    conditions_stockage: '', // Ajout du champ conditions de stockage
    duree_conservation: 0, // Ajout du champ durée de conservation
    tags: '', // Ajout du champ tags
    notes_internes: '', // Ajout du champ notes internes
    synchronisation_erp: false, // Ajout du champ synchronisation ERP
});

// Computed properties
const categoriesActives = computed(() => {
    return categories.value.filter((c) => c.actif);
});

const totalArticles = computed(() => {
    return categories.value.reduce((total, c) => total + (c.articles_count || 0), 0);
});

const categoriesAvecArticles = computed(() => {
    return categories.value.filter((c) => c.articles_count > 0);
});

const categoriesHierarchiques = computed(() => {
    return categories.value.filter((c) => c.categorie_parente_id);
});

const categoriesAvecResponsable = computed(() => {
    return categories.value.filter((c) => c.responsable_id);
});

const categoriesSynchronisees = computed(() => {
    return categories.value.filter((c) => c.synchronisation_erp);
});

const categoriesAvecAlerte = computed(() => {
    return categories.value.filter((c) => c.seuil_alerte > 0);
});

const categoriesCreesAujourdhui = computed(() => {
    const aujourdhui = new Date();
    aujourdhui.setHours(0, 0, 0, 0);
    const demain = new Date(aujourdhui);
    demain.setDate(demain.getDate() + 1);

    return categories.value.filter((c) => {
        if (!c.created_at) return false;
        const dateCreation = new Date(c.created_at);
        return dateCreation >= aujourdhui && dateCreation < demain;
    });
});

// Suggestions pour éviter les doublons de libellés
const suggestionsLibelles = computed(() => {
    return categories.value.map((categorie) => ({
        libelle: categorie.libelle,
        type: 'Catégorie existante',
        description: `Code: ${categorie.code} - Type: ${getTypeLabel(categorie.type_element)}`,
    }));
});

const categoriesFiltrees = computed(() => {
    let filtered = categories.value;

    // Filtre par recherche
    if (filtres.value.recherche) {
        const terme = filtres.value.recherche.toLowerCase();
        filtered = filtered.filter(
            (c) =>
                c.code.toLowerCase().includes(terme) ||
                c.libelle.toLowerCase().includes(terme) ||
                (c.description && c.description.toLowerCase().includes(terme)),
        );
    }

    // Filtre par type d'élément
    if (filtres.value.type_element) {
        filtered = filtered.filter((c) => c.type_element === filtres.value.type_element);
    }

    // Filtre par statut
    if (filtres.value.statut) {
        filtered = filtered.filter((c) => (filtres.value.statut === 'actif' ? c.actif : !c.actif));
    }

    // Filtre par conditionnement (comparaison normalisée)
    if (filtres.value.conditionnement) {
        // Fonction pour normaliser un conditionnement
        const normaliser = (cond) => {
            return cond
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '') // Enlever les accents
                .replace(/s$/, '') // Enlever le 's' final
                .trim();
        };

        const conditionnementsRecherche = normaliser(filtres.value.conditionnement);
        filtered = filtered.filter((c) => {
            if (!c.conditionnement) return false;
            const condCategorie = normaliser(c.conditionnement);
            return condCategorie === conditionnementsRecherche;
        });
    }

    // Filtre par intervalle de dates de création
    if (filtres.value.date_debut || filtres.value.date_fin) {
        filtered = filtered.filter((c) => {
            if (!c.created_at) return false;
            const dateCreation = new Date(c.created_at);
            dateCreation.setHours(0, 0, 0, 0);

            // Filtre par date de début
            if (filtres.value.date_debut) {
                const dateDebut = new Date(filtres.value.date_debut);
                dateDebut.setHours(0, 0, 0, 0);
                if (dateCreation < dateDebut) return false;
            }

            // Filtre par date de fin
            if (filtres.value.date_fin) {
                const dateFin = new Date(filtres.value.date_fin);
                dateFin.setHours(23, 59, 59, 999);
                if (dateCreation > dateFin) return false;
            }

            return true;
        });
    }

    // Filtre par date de création (aujourd'hui)
    // En mode "Créer", filtrer par défaut les éléments créés aujourd'hui sauf si "Afficher tous" est coché
    // Dans les autres modes, utiliser la case "créés aujourd'hui" si activée
    const doitFiltrerAujourdhui = isCreateMode.value 
        ? !filtres.value.afficher_tous 
        : filtres.value.crees_aujourdhui;
    
    if (doitFiltrerAujourdhui && !filtres.value.date_debut && !filtres.value.date_fin) {
        const aujourdhui = new Date();
        aujourdhui.setHours(0, 0, 0, 0);
        const demain = new Date(aujourdhui);
        demain.setDate(demain.getDate() + 1);

        filtered = filtered.filter((c) => {
            if (!c.created_at) return false;
            const dateCreation = new Date(c.created_at);
            return dateCreation >= aujourdhui && dateCreation < demain;
        });
    }

    return filtered;
});

// Méthodes
const chargerCategories = async () => {
    try {
        const response = await axiosInstance.get('/categories');
        categories.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des catégories:', error);
    }
};

// Les types d'éléments sont maintenant définis directement dans le template

const chargerUtilisateurs = async () => {
    try {
        const response = await axiosInstance.get('/categories/utilisateurs');
        utilisateurs.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des utilisateurs:', error);
    }
};

const chargerConditionnements = async () => {
    try {
        const response = await axiosInstance.get('/api/conditionnements');

        // Gérer la réponse des conditionnements
        if (response.data && response.data.success && response.data.data) {
            conditionnements.value = response.data.data;
        } else if (Array.isArray(response.data)) {
            conditionnements.value = response.data;
        } else {
            conditionnements.value = [];
        }
    } catch (error) {
        console.error('Erreur lors du chargement des conditionnements:', error);
        conditionnements.value = [];
    }
};

const ouvrirModalAjout = () => {
    console.log('Ouverture modal ajout');
    isEditing.value = false;
    reinitialiserForm();
    // Pré-remplir le responsable avec l'utilisateur connecté
    if (currentUser.value?.id) {
        form.value.responsable_id = currentUser.value.id;
    }
    showModal.value = true;
};

const editerCategorie = (categorie) => {
    console.log('Édition de la catégorie complète:', JSON.stringify(categorie, null, 2));
    
    if (!categorie || !categorie.id) {
        console.error('Catégorie invalide:', categorie);
        alert('Erreur: Impossible de charger les données de la catégorie');
        return;
    }

    isEditing.value = true;

    // Fonction helper pour obtenir une valeur ou une valeur par défaut
    const getValue = (value, defaultValue = '') => {
        return value !== null && value !== undefined ? value : defaultValue;
    };

    // Fonction helper pour obtenir une valeur numérique
    const getNumericValue = (value, defaultValue = 0) => {
        if (value === null || value === undefined) return defaultValue;
        const num = Number(value);
        return isNaN(num) ? defaultValue : num;
    };

    // Fonction helper pour obtenir une valeur booléenne
    const getBooleanValue = (value, defaultValue = false) => {
        if (value === null || value === undefined) return defaultValue;
        return Boolean(value);
    };

    // Trouver le conditionnement_id depuis le libellé
    let conditionnementId = '';
    const conditionnementLibelle = getValue(categorie.conditionnement);
    if (conditionnementLibelle && conditionnements.value.length > 0) {
        const conditionnementTrouve = conditionnements.value.find((c) => {
            // Comparaison insensible à la casse et aux accents
            const libelle1 = (c.libelle || '').toLowerCase().trim();
            const libelle2 = conditionnementLibelle.toLowerCase().trim();
            return libelle1 === libelle2;
        });
        if (conditionnementTrouve) {
            conditionnementId = conditionnementTrouve.id;
        }
    }

    // Extraire l'ID de la catégorie parente (peut être dans categorie_parente.id ou categorie_parente_id)
    let categorieParenteId = '';
    if (categorie.categorie_parente_id !== null && categorie.categorie_parente_id !== undefined) {
        categorieParenteId = categorie.categorie_parente_id;
    } else if (categorie.categorie_parente?.id !== null && categorie.categorie_parente?.id !== undefined) {
        categorieParenteId = categorie.categorie_parente.id;
    }

    // Extraire l'ID du responsable (peut être dans responsable.id ou responsable_id)
    let responsableId = '';
    if (categorie.responsable_id !== null && categorie.responsable_id !== undefined) {
        responsableId = categorie.responsable_id;
    } else if (categorie.responsable?.id !== null && categorie.responsable?.id !== undefined) {
        responsableId = categorie.responsable.id;
    }

    // Remplir le formulaire avec toutes les données disponibles
    form.value = {
        id: categorie.id,
        code: getValue(categorie.code),
        libelle: getValue(categorie.libelle),
        description: getValue(categorie.description),
        type_element: getValue(categorie.type_element),
        conditionnement: conditionnementLibelle,
        conditionnement_id: conditionnementId,
        actif: getBooleanValue(categorie.actif, true),
        categorie_parente_id: categorieParenteId,
        responsable_id: responsableId,
        niveau_hierarchique: getNumericValue(categorie.niveau_hierarchique, 1),
        seuil_alerte: getNumericValue(categorie.seuil_alerte, 0),
        stock_maximum: getNumericValue(categorie.stock_maximum, 0),
        conditions_stockage: getValue(categorie.conditions_stockage),
        duree_conservation: getNumericValue(categorie.duree_conservation, 0),
        tags: getValue(categorie.tags),
        notes_internes: getValue(categorie.notes_internes),
        synchronisation_erp: getBooleanValue(categorie.synchronisation_erp, false),
    };

    console.log('Formulaire rempli avec les données:', JSON.stringify(form.value, null, 2));
    console.log('Conditionnement trouvé:', conditionnementId, 'pour libellé:', conditionnementLibelle);
    console.log('Catégorie parente ID:', categorieParenteId);
    console.log('Responsable ID:', responsableId);
    
    // Ouvrir le modal après avoir rempli le formulaire
    showModal.value = true;
};

const fermerModal = () => {
    showModal.value = false;
    isEditing.value = false;
    reinitialiserForm();
};

const fermerModalDetailsCategorie = () => {
    showModalDetailsCategorie.value = false;
    categorieSelectionne.value = null;
};

const voirDetailsCategorie = (categorie) => {
    categorieSelectionne.value = categorie;
    showModalDetailsCategorie.value = true;
};

const imprimerDetails = () => {
    if (!categorieSelectionne.value || !categorieSelectionne.value.id) {
        if (window.$toast) {
            window.$toast.error('Aucune catégorie sélectionnée');
        }
        return;
    }

    // Ouvrir le PDF dans un nouvel onglet pour téléchargement
    const url = getDownloadUrl(`/categories/${categorieSelectionne.value.id}/pdf`);
    window.open(url, '_blank');
};

const reinitialiserForm = () => {
    form.value = {
        id: null,
        code: '',
        libelle: '',
        description: '',
        type_element: '',
        conditionnement: '',
        conditionnement_id: '',
        actif: true,
        categorie_parente_id: '', // Ajout de la catégorie parente
        responsable_id: '', // Ajout du responsable
        niveau_hierarchique: 1, // Ajout du niveau hiérarchique
        seuil_alerte: 0, // Ajout du seuil d'alerte
        stock_maximum: 0, // Ajout du stock maximum
        conditions_stockage: '', // Ajout des conditions de stockage
        duree_conservation: 0, // Ajout de la durée de conservation
        tags: '', // Ajout des tags
        notes_internes: '', // Ajout des notes internes
        synchronisation_erp: false, // Ajout de la synchronisation ERP
    };
};

const sauvegarderCategorie = async () => {
    try {
        // Validation côté client des champs obligatoires
        const champsObligatoires = {
            Code: form.value.code,
            Libellé: form.value.libelle,
            "Type d'élément": form.value.type_element,
        };

        const champsManquants = [];
        for (const [champ, valeur] of Object.entries(champsObligatoires)) {
            if (!valeur || valeur.trim() === '') {
                champsManquants.push(champ);
            }
        }

        if (champsManquants.length > 0) {
            alert(`Veuillez remplir les champs obligatoires suivants :\n${champsManquants.join('\n')}`);
            return;
        }

        sauvegardeEnCours.value = true;

        // Préparer les données pour l'envoi
        const dataToSend = { ...form.value };

        // Convertir conditionnement_id en conditionnement (libellé)
        if (form.value.conditionnement_id) {
            const conditionnementSelectionne = conditionnements.value.find((c) => c.id === form.value.conditionnement_id);
            if (conditionnementSelectionne) {
                dataToSend.conditionnement = conditionnementSelectionne.libelle;
            }
        }

        // Supprimer conditionnement_id car ce n'est pas un champ de la base de données
        delete dataToSend.conditionnement_id;

        if (isEditing.value) {
            await axiosInstance.put(`/categories/${form.value.id}`, dataToSend);
        } else {
            await axiosInstance.post('/categories', dataToSend);
        }

        await chargerCategories();
        fermerModal();
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);

        // Afficher les détails de l'erreur de validation
        if (error.response && error.response.status === 422) {
            const errors = error.response.data.errors;
            let errorMessage = 'Erreurs de validation:\n';

            for (const field in errors) {
                errorMessage += `- ${field}: ${errors[field].join(', ')}\n`;
            }

            alert(errorMessage);
        } else {
            alert('Erreur lors de la sauvegarde de la catégorie');
        }
    } finally {
        sauvegardeEnCours.value = false;
    }
};

const supprimerCategorie = (categorie) => {
    if (categorie.articles_count > 0) {
        alert('Impossible de supprimer une catégorie qui contient des articles');
        return;
    }
    categorieASupprimer.value = categorie;
    showModalSuppression.value = true;
};

const confirmerSuppression = async () => {
    try {
        await axiosInstance.delete(`/categories/${categorieASupprimer.value.id}`);
        await chargerCategories();
        showModalSuppression.value = false;
        categorieASupprimer.value = null;
    } catch (error) {
        console.error('Erreur lors de la suppression:', error);
        alert('Erreur lors de la suppression de la catégorie');
    }
};

const exporterCategories = () => {
    showModalExport.value = true;
};

const fermerModalExport = () => {
    showModalExport.value = false;
};

const telechargerFichier = (format) => {
    const params = new URLSearchParams();
    if (filtres.value.recherche) params.append('recherche', filtres.value.recherche);
    if (filtres.value.type_element) params.append('type_element', filtres.value.type_element);
    if (filtres.value.statut) params.append('statut', filtres.value.statut);
    if (filtres.value.conditionnement) params.append('conditionnement', filtres.value.conditionnement);
    if (filtres.value.date_debut) params.append('date_debut', filtres.value.date_debut);
    if (filtres.value.date_fin) params.append('date_fin', filtres.value.date_fin);

    if (filtres.value.crees_aujourdhui || (isCreateMode.value && !filtres.value.afficher_tous && !filtres.value.date_debut && !filtres.value.date_fin)) {
        params.append('crees_aujourdhui', '1');
    }

    // Créer un lien temporaire pour télécharger le fichier
    const link = document.createElement('a');
    const query = params.toString();
    link.href = getDownloadUrl(`/categories/export/${format}${query ? `?${query}` : ''}`);
    link.download = `categories_articles_${new Date().toISOString().split('T')[0]}.${format}`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    fermerModalExport();
};

// Les anciennes fonctions d'export côté client ne sont plus nécessaires
// L'export se fait maintenant côté serveur avec un template Blade personnalisable

const reinitialiserFiltres = () => {
    filtres.value = {
        recherche: '',
        type_element: '',
        statut: '',
        conditionnement: '',
        date_debut: '',
        date_fin: '',
        crees_aujourdhui: false,
        afficher_tous: isCreateMode.value ? false : false, // En mode Créer, par défaut false (affiche seulement aujourd'hui)
    };
};

const handleCreesAujourdhuiChange = () => {
    if (filtres.value.crees_aujourdhui) {
        filtres.value.date_debut = '';
        filtres.value.date_fin = '';
    }
};

const handleAfficherTousChange = () => {
    // Si on coche "Afficher tous", désactiver le filtre "créés aujourd'hui"
    if (filtres.value.afficher_tous) {
        filtres.value.crees_aujourdhui = false;
        filtres.value.date_debut = '';
        filtres.value.date_fin = '';
    }
};

const handleDateChange = () => {
    if (filtres.value.date_debut || filtres.value.date_fin) {
        filtres.value.crees_aujourdhui = false;
    }
};

const getConditionnementClass = (conditionnement) => {
    const classes = {
        pièce: 'bg-blue-100 text-blue-800',
        kg: 'bg-green-100 text-green-800',
        litre: 'bg-purple-100 text-purple-800',
        mètre: 'bg-orange-100 text-orange-800',
        boîte: 'bg-yellow-100 text-yellow-800',
        carton: 'bg-indigo-100 text-indigo-800',
        sachet: 'bg-pink-100 text-pink-800',
        autre: 'bg-gray-100 text-gray-800',
    };
    return classes[conditionnement] || 'bg-gray-100 text-gray-800';
};

const getTypeLabel = (type) => {
    const typeLabels = {
        marchandise: '🛍️ Marchandise',
        matiere_premiere: '🏭 Matière Première',
        produit_fini: '🏭 Produit Fini',
        emballage: '📦 Emballage',
        service: '🛠️ Service',
        autre: '📋 Autre',
    };
    return typeLabels[type] || type || '';
};

const getTypeBadgeClass = (type) => {
    const badgeClasses = {
        marchandise: 'bg-green-100 text-green-800',
        matiere_premiere: 'bg-orange-100 text-orange-800',
        produit_fini: 'bg-blue-100 text-blue-800',
        emballage: 'bg-purple-100 text-purple-800',
        service: 'bg-yellow-100 text-yellow-800',
        autre: 'bg-gray-100 text-gray-800',
    };
    return badgeClasses[type] || 'bg-gray-100 text-gray-800';
};

const getConditionnementLabel = (conditionnement) => {
    const labels = {
        piece: '🧾 Pièce',
        lot: '🧺 Lot',
        palette: '🧺 Palette',
        boite: '📦 Boite',
        sac: '📦 Sac',
        bidon: '💧 Bidon',
        baril: '🧺 Baril',
        tonne: '🚚 Tonne',
        metre_cube: '🧱 Mètre cube',
        litre: '💧 Litre',
        kilogramme: '🧊 Kilogramme',
        gramme: '🧊 Gramme',
        unite: '🧾 Unité',
    };
    return labels[conditionnement] || conditionnement || 'Aucun conditionnement';
};

const getConditionsStockageLabel = (conditions) => {
    const labels = {
        temperature_controlee: '🌡️ Température contrôlée',
        refrigeration: '❄️ Réfrigération',
        congelation: '🧊 Congélation',
        secheresse: '☀️ Sécheresse',
        humidite_controlee: '💧 Humidité contrôlée',
        obscurite: '🌑 Obscurité',
        ventilation: '💨 Ventilation',
        ambiant: '🌡️ Ambiance',
        refrigere: '❄️ Réfrigéré',
        congele: '🧊 Congelé',
        sec: '☀️ Sec',
        hors_sol: '📦 Hors sol',
    };
    return labels[conditions] || conditions || 'Aucune condition spéciale';
};

const formatDate = (dateString) => {
    if (!dateString) return 'Date inconnue';
    const date = new Date(dateString);
    return date.toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'numeric',
        day: 'numeric',
        hour: 'numeric',
        minute: 'numeric',
    });
};

const onCodeChange = () => {
    // Mettre le code en majuscules
    form.value.code = form.value.code.toUpperCase();
};

// Gérer la sélection d'une suggestion
const onSuggestionSelected = (suggestion) => {
    console.log('Suggestion sélectionnée:', suggestion);
    // Optionnel : vous pouvez ajouter une logique supplémentaire ici
    // Par exemple, pré-remplir d'autres champs basés sur la catégorie sélectionnée
};

// Chargement initial
onMounted(() => {
    // En mode "Créer", activer par défaut le filtre "créés aujourd'hui"
    if (isCreateMode.value) {
        filtres.value.crees_aujourdhui = true;
        filtres.value.afficher_tous = false;
    }
    
    chargerCategories();
    chargerUtilisateurs();
    chargerConditionnements();
});
</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
    text-align: left;
}

/* Styles d'impression pour la modal de détails */
@media print {
    body * {
        visibility: hidden;
    }
    
    .modal-details-print,
    .modal-details-print * {
        visibility: visible;
    }
    
    .modal-details-print {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        background: white;
        padding: 20px;
    }
    
    .modal-details-print button {
        display: none;
    }
}
</style>
