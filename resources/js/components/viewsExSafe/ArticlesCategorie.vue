<template>
    <div class="max-w-7xl mx-auto p-6 bg-gray-50 min-h-screen">
        <!-- En-tête -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
            <div>
                <div class="flex items-center mb-2">
                    <button @click="retourCategories" class="text-blue-600 hover:text-blue-800 mr-3">
                        ← Retour aux catégories
                    </button>
                </div>
                <h1 class="text-3xl font-bold text-blue-800 mb-2">
                    📦 Articles de la catégorie : {{ categorie?.libelle }}
                </h1>
                <p class="text-gray-600">{{ categorie?.description || 'Aucune description' }}</p>
                <div class="flex items-center space-x-4 mt-2 text-sm text-gray-500">
                    <span>Code: <strong>{{ categorie?.code }}</strong></span>
                    <span>Type: <strong>{{ getTypeLabel(categorie?.type_element) }}</strong></span>
                    <span>Articles: <strong>{{ articles.length }}</strong></span>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 mt-4 sm:mt-0">
                <button @click="exporterArticles"
                    class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg shadow transition">
                    📄 Exporter
                </button>
                <button @click="ajouterArticle"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg shadow transition">
                    ➕ Nouvel Article
                </button>
            </div>
        </div>

        <!-- Statistiques de la catégorie -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-2xl font-bold text-blue-600">{{ articles.length }}</div>
                <div class="text-sm text-gray-600">Total Articles</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-2xl font-bold text-green-600">{{ articlesActifs.length }}</div>
                <div class="text-sm text-gray-600">Articles Actifs</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-2xl font-bold text-orange-600">{{ totalStock }}</div>
                <div class="text-sm text-gray-600">Stock Total</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-2xl font-bold text-red-600">{{ articlesEnRupture.length }}</div>
                <div class="text-sm text-gray-600">En Rupture</div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="bg-white p-4 rounded-lg shadow mb-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">🔍 Filtres de recherche</h3>
                <button @click="reinitialiserFiltres"
                    class="bg-gray-500 hover:bg-gray-600 text-white px-3 py-1 rounded text-sm transition-colors">
                    🔄 Réinitialiser
                </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Recherche</label>
                    <input v-model="filtres.recherche" placeholder="Code, nom, description..."
                        class="w-full border p-2 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Statut</label>
                    <select v-model="filtres.statut"
                        class="w-full border p-2 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Tous les statuts</option>
                        <option value="actif">Actif</option>
                        <option value="inactif">Inactif</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Stock</label>
                    <select v-model="filtres.stock"
                        class="w-full border p-2 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Tous</option>
                        <option value="en_stock">En stock</option>
                        <option value="rupture">En rupture</option>
                        <option value="alerte">Alerte stock</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Prix</label>
                    <select v-model="filtres.prix"
                        class="w-full border p-2 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Tous les prix</option>
                        <option value="0-1000">0 - 1000 FCFA</option>
                        <option value="1000-5000">1000 - 5000 FCFA</option>
                        <option value="5000-10000">5000 - 10000 FCFA</option>
                        <option value="10000+">10000+ FCFA</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Liste des articles -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-blue-100 text-blue-800 uppercase tracking-wider">
                        <tr>
                            <th class="p-3 text-left">Code</th>
                            <th class="p-3 text-left">Nom</th>
                            <th class="p-3 text-left">Prix</th>
                            <th class="p-3 text-center">Stock</th>
                            <th class="p-3 text-center">Statut</th>
                            <th class="p-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="article in articlesFiltres" :key="article.id"
                            class="border-b hover:bg-gray-50 transition-colors">
                            <td class="p-3 font-mono text-sm bg-gray-100 px-2 py-1 rounded">
                                {{ article.code }}
                            </td>
                            <td class="p-3">
                                <div class="font-medium">{{ article.nom }}</div>
                                <div class="text-xs text-gray-500">{{ article.description }}</div>
                            </td>
                            <td class="p-3">
                                <div class="font-semibold">{{ formatPrix(article.prix_vente) }} FCFA</div>
                                <div class="text-xs text-gray-500">Achat: {{ formatPrix(article.prix_achat) }} FCFA
                                </div>
                            </td>
                            <td class="p-3 text-center">
                                <span class="font-semibold" :class="getStockClass(article.stock_actuel)">
                                    {{ article.stock_actuel || 0 }}
                                </span>
                                <div class="text-xs text-gray-500">{{ article.unite_mesure }}</div>
                            </td>
                            <td class="p-3 text-center">
                                <span class="px-2 py-1 text-xs rounded-full"
                                    :class="article.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                                    {{ article.actif ? 'Actif' : 'Inactif' }}
                                </span>
                            </td>
                            <td class="p-3 text-center space-x-2">
                                <button @click="editerArticle(article)"
                                    class="text-blue-600 hover:text-blue-800 transition" title="Modifier">
                                    ✏️
                                </button>
                                <button @click="voirDetails(article)"
                                    class="text-green-600 hover:text-green-800 transition" title="Voir détails">
                                    👁️
                                </button>
                                <button @click="voirDetailsCategorie(article.categorie)"
                                    class="text-purple-600 hover:text-purple-800 transition"
                                    title="Voir détails catégorie">
                                    🏷️
                                </button>
                                <button @click="supprimerArticle(article)"
                                    class="text-red-600 hover:text-red-800 transition" title="Supprimer">
                                    🗑️
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Message si aucun résultat -->
            <div v-if="articlesFiltres.length === 0" class="p-8 text-center text-gray-500">
                <div class="text-4xl mb-4">📦</div>
                <div class="text-lg font-semibold mb-2">Aucun article trouvé</div>
                <div class="text-sm">Essayez de modifier vos critères de recherche ou ajoutez un nouvel article</div>
            </div>
        </div>
    </div>

    <!-- Modal de détails d'article -->
    <div v-if="showModalDetails" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-[95vh] flex flex-col">
            <!-- Header -->
            <div class="flex justify-between items-center p-4 border-b bg-gray-50 rounded-t-lg">
                <div>
                    <h3 class="text-lg font-semibold">📦 Détails de l'article</h3>
                    <p class="text-sm text-gray-600">{{ articleSelectionne?.nom }}</p>
                </div>
                <button @click="fermerModalDetails" class="text-gray-400 hover:text-gray-600 p-2">
                    <span class="text-2xl">×</span>
                </button>
            </div>

            <!-- Content -->
            <div class="flex-1 overflow-y-auto p-4">
                <div v-if="articleSelectionne" class="space-y-6">
                    <!-- Informations de base -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h4 class="text-lg font-semibold text-gray-800 mb-3">📋 Informations de base</h4>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Code:</span>
                                    <span class="font-mono bg-gray-100 px-2 py-1 rounded">{{ articleSelectionne.code
                                    }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Nom:</span>
                                    <span class="font-semibold">{{ articleSelectionne.nom }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Type:</span>
                                    <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">
                                        {{ getTypeLabel(articleSelectionne.type) }}
                                    </span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Unité:</span>
                                    <span>{{ articleSelectionne.unite_mesure }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Statut:</span>
                                    <span class="px-2 py-1 text-xs rounded-full"
                                        :class="articleSelectionne.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                                        {{ articleSelectionne.actif ? 'Actif' : 'Inactif' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-lg font-semibold text-gray-800 mb-3">💰 Informations financières</h4>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Prix d'achat:</span>
                                    <span class="font-semibold text-green-600">{{
                                        formatPrix(articleSelectionne.prix_achat) }} FCFA</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Prix de vente:</span>
                                    <span class="font-semibold text-blue-600">{{
                                        formatPrix(articleSelectionne.prix_vente_ht) }} FCFA</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">TVA:</span>
                                    <span>{{ articleSelectionne.taux_tva }}%</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Remise:</span>
                                    <span>{{ articleSelectionne.remise }}%</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Marge:</span>
                                    <span class="font-semibold text-orange-600">
                                        {{ calculerMarge(articleSelectionne.prix_achat,
                                            articleSelectionne.prix_vente_ht) }}%
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Stock et localisation -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h4 class="text-lg font-semibold text-gray-800 mb-3">📦 Gestion des stocks</h4>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Stock actuel:</span>
                                    <span class="font-semibold" :class="getStockClass(articleSelectionne.stock_actuel)">
                                        {{ articleSelectionne.stock_actuel || 0 }} {{ articleSelectionne.unite_mesure }}
                                    </span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Stock minimum:</span>
                                    <span>{{ articleSelectionne.stock_min || 0 }} {{ articleSelectionne.unite_mesure
                                    }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Stock maximum:</span>
                                    <span>{{ articleSelectionne.stock_max || 0 }} {{ articleSelectionne.unite_mesure
                                    }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Seuil d'alerte:</span>
                                    <span>{{ articleSelectionne.seuil_alerte || 0 }} {{ articleSelectionne.unite_mesure
                                    }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Localisation:</span>
                                    <span>{{ articleSelectionne.agence?.nom || 'Non définie' }}</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-lg font-semibold text-gray-800 mb-3">🏷️ Classification</h4>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Catégorie:</span>
                                    <span class="font-semibold">{{ articleSelectionne.categorie?.libelle || 'Non définie' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Compte comptable:</span>
                                    <span class="font-mono bg-gray-100 px-2 py-1 rounded">{{
                                        articleSelectionne.compte_comptable || 'Non défini' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Responsable:</span>
                                    <span>{{ articleSelectionne.responsable?.name || 'Non assigné' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Conditions stockage:</span>
                                    <span>{{ getConditionsStockageLabel(articleSelectionne.conditions_stockage)
                                    }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Description et notes -->
                    <div>
                        <h4 class="text-lg font-semibold text-gray-800 mb-3">📝 Description et notes</h4>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                                <div class="bg-gray-50 p-3 rounded border">
                                    {{ articleSelectionne.description || 'Aucune description' }}
                                </div>
                            </div>
                            <div v-if="articleSelectionne.tags">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Tags</label>
                                <div class="flex flex-wrap gap-2">
                                    <span v-for="tag in articleSelectionne.tags.split(',')" :key="tag"
                                        class="px-2 py-1 bg-blue-100 text-blue-800 text-xs rounded-full">
                                        {{ tag.trim() }}
                                    </span>
                                </div>
                            </div>
                            <div v-if="articleSelectionne.notes_internes">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Notes internes</label>
                                <div class="bg-gray-50 p-3 rounded border">
                                    {{ articleSelectionne.notes_internes }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Historique récent -->
                    <div>
                        <h4 class="text-lg font-semibold text-gray-800 mb-3">📊 Statistiques</h4>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div class="bg-blue-50 p-3 rounded">
                                <div class="text-2xl font-bold text-blue-600">{{ articleSelectionne.stock_actuel || 0 }}
                                </div>
                                <div class="text-sm text-gray-600">Stock actuel</div>
                            </div>
                            <div class="bg-green-50 p-3 rounded">
                                <div class="text-2xl font-bold text-green-600">{{
                                    formatPrix(articleSelectionne.prix_vente_ht) }}</div>
                                <div class="text-sm text-gray-600">Prix de vente</div>
                            </div>
                            <div class="bg-orange-50 p-3 rounded">
                                <div class="text-2xl font-bold text-orange-600">{{
                                    calculerMarge(articleSelectionne.prix_achat, articleSelectionne.prix_vente_ht) }}%
                                </div>
                                <div class="text-sm text-gray-600">Marge</div>
                            </div>
                            <div class="bg-purple-50 p-3 rounded">
                                <div class="text-2xl font-bold text-purple-600">{{ articleSelectionne.taux_tva }}%</div>
                                <div class="text-sm text-gray-600">TVA</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="flex justify-end gap-2 p-4 border-t bg-gray-50 rounded-b-lg">
                <button @click="fermerModalDetails" class="px-4 py-2 border rounded hover:bg-gray-50 transition-colors">
                    Fermer
                </button>
                <button @click="editerArticle(articleSelectionne)"
                    class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition-colors">
                    ✏️ Modifier
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de détails de catégorie -->
    <div v-if="showModalCategorie"
        class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-[95vh] flex flex-col">
            <!-- Header -->
            <div class="flex justify-between items-center p-4 border-b bg-gray-50 rounded-t-lg">
                <div>
                    <h3 class="text-lg font-semibold">🏷️ Détails de la catégorie</h3>
                    <p class="text-sm text-gray-600">{{ categorieSelectionne?.libelle }}</p>
                </div>
                <button @click="fermerModalCategorie" class="text-gray-400 hover:text-gray-600 p-2">
                    <span class="text-2xl">×</span>
                </button>
            </div>

            <!-- Content -->
            <div class="flex-1 overflow-y-auto p-4">
                <div v-if="categorieSelectionne" class="space-y-6">
                    <!-- Informations de base -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h4 class="text-lg font-semibold text-gray-800 mb-3">📋 Informations de base</h4>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Code:</span>
                                    <span class="font-mono bg-gray-100 px-2 py-1 rounded">{{ categorieSelectionne.code
                                    }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Libellé:</span>
                                    <span class="font-semibold">{{ categorieSelectionne.libelle }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Type d'élément:</span>
                                    <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">
                                        {{ getTypeLabel(categorieSelectionne.type_element) }}
                                    </span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Conditionnement:</span>
                                    <span>{{ getConditionnementLabel(categorieSelectionne.conditionnement) }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Statut:</span>
                                    <span class="px-2 py-1 text-xs rounded-full"
                                        :class="categorieSelectionne.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                                        {{ categorieSelectionne.actif ? 'Actif' : 'Inactif' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-lg font-semibold text-gray-800 mb-3">💰 Informations comptables</h4>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Compte comptable:</span>
                                    <span class="font-mono bg-gray-100 px-2 py-1 rounded">{{
                                        categorieSelectionne.compte_comptable }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Taux de TVA:</span>
                                    <span class="font-semibold text-blue-600">{{ categorieSelectionne.taux_tva
                                    }}%</span>
                                </div>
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
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h4 class="text-lg font-semibold text-gray-800 mb-3">📦 Gestion des stocks</h4>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Seuil d'alerte:</span>
                                    <span class="font-semibold text-orange-600">{{ categorieSelectionne.seuil_alerte ||
                                        0 }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Stock maximum:</span>
                                    <span>{{ categorieSelectionne.stock_maximum || 0 }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Conditions de stockage:</span>
                                    <span>{{ getConditionsStockageLabel(categorieSelectionne.conditions_stockage)
                                    }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Durée de conservation:</span>
                                    <span>{{ categorieSelectionne.duree_conservation || 0 }} jours</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-lg font-semibold text-gray-800 mb-3">🔄 Synchronisation</h4>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Synchronisation ERP:</span>
                                    <span class="px-2 py-1 text-xs rounded-full"
                                        :class="categorieSelectionne.synchronisation_erp ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                                        {{ categorieSelectionne.synchronisation_erp ? 'Activée' : 'Désactivée' }}
                                    </span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Date de création:</span>
                                    <span>{{ formatDate(categorieSelectionne.created_at) }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Dernière modification:</span>
                                    <span>{{ formatDate(categorieSelectionne.updated_at) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Description et notes -->
                    <div>
                        <h4 class="text-lg font-semibold text-gray-800 mb-3">📝 Description et notes</h4>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                                <div class="bg-gray-50 p-3 rounded border">
                                    {{ categorieSelectionne.description || 'Aucune description' }}
                                </div>
                            </div>
                            <div v-if="categorieSelectionne.tags">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Tags</label>
                                <div class="flex flex-wrap gap-2">
                                    <span v-for="tag in categorieSelectionne.tags.split(',')" :key="tag"
                                        class="px-2 py-1 bg-purple-100 text-purple-800 text-xs rounded-full">
                                        {{ tag.trim() }}
                                    </span>
                                </div>
                            </div>
                            <div v-if="categorieSelectionne.notes_internes">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Notes internes</label>
                                <div class="bg-gray-50 p-3 rounded border">
                                    {{ categorieSelectionne.notes_internes }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Statistiques -->
                    <div>
                        <h4 class="text-lg font-semibold text-gray-800 mb-3">📊 Statistiques</h4>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div class="bg-blue-50 p-3 rounded">
                                <div class="text-2xl font-bold text-blue-600">{{ articles.length }}</div>
                                <div class="text-sm text-gray-600">Total Articles</div>
                            </div>
                            <div class="bg-green-50 p-3 rounded">
                                <div class="text-2xl font-bold text-green-600">{{ articlesActifs.length }}</div>
                                <div class="text-sm text-gray-600">Articles Actifs</div>
                            </div>
                            <div class="bg-orange-50 p-3 rounded">
                                <div class="text-2xl font-bold text-orange-600">{{ totalStock }}</div>
                                <div class="text-sm text-gray-600">Stock Total</div>
                            </div>
                            <div class="bg-purple-50 p-3 rounded">
                                <div class="text-2xl font-bold text-purple-600">{{ categorieSelectionne.taux_tva }}%
                                </div>
                                <div class="text-sm text-gray-600">TVA</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="flex justify-end gap-2 p-4 border-t bg-gray-50 rounded-b-lg">
                <button @click="fermerModalCategorie"
                    class="px-4 py-2 border rounded hover:bg-gray-50 transition-colors">
                    Fermer
                </button>
                <button @click="editerCategorie(categorieSelectionne)"
                    class="px-4 py-2 bg-purple-600 text-white rounded hover:bg-purple-700 transition-colors">
                    ✏️ Modifier Catégorie
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import axios from '../../lib/axios'

const page = usePage()

// État réactif
const categorie = ref(null)
const articles = ref([])
const loading = ref(true)
const showModalDetails = ref(false)
const articleSelectionne = ref(null)
const showModalCategorie = ref(false)
const categorieSelectionne = ref(null)

const filtres = ref({
    recherche: '',
    statut: '',
    stock: '',
    prix: ''
})

// Computed properties
const articlesActifs = computed(() => {
    return articles.value.filter(a => a.actif)
})

const totalStock = computed(() => {
    return articles.value.reduce((total, a) => total + (a.stock_actuel || 0), 0)
})

const articlesEnRupture = computed(() => {
    return articles.value.filter(a => (a.stock_actuel || 0) <= 0)
})

const articlesFiltres = computed(() => {
    let filtered = articles.value

    // Filtre par recherche
    if (filtres.value.recherche) {
        const terme = filtres.value.recherche.toLowerCase()
        filtered = filtered.filter(a =>
            a.code.toLowerCase().includes(terme) ||
            a.nom.toLowerCase().includes(terme) ||
            (a.description && a.description.toLowerCase().includes(terme))
        )
    }

    // Filtre par statut
    if (filtres.value.statut) {
        filtered = filtered.filter(a =>
            filtres.value.statut === 'actif' ? a.actif : !a.actif
        )
    }

    // Filtre par stock
    if (filtres.value.stock) {
        switch (filtres.value.stock) {
            case 'en_stock':
                filtered = filtered.filter(a => (a.stock_actuel || 0) > 0)
                break
            case 'rupture':
                filtered = filtered.filter(a => (a.stock_actuel || 0) <= 0)
                break
            case 'alerte':
                filtered = filtered.filter(a => (a.stock_actuel || 0) <= (a.seuil_alerte || 0))
                break
        }
    }

    // Filtre par prix
    if (filtres.value.prix) {
        const [min, max] = filtres.value.prix.split('-').map(p => p === '+' ? Infinity : parseInt(p))
        filtered = filtered.filter(a => {
            const prix = a.prix_vente || 0
            return prix >= min && (max === Infinity ? true : prix <= max)
        })
    }

    return filtered
})

// Méthodes
const chargerCategorie = async () => {
    try {
        // Récupérer l'ID depuis les props Inertia ou les paramètres de route
        const categorieId = page.props?.categorieId
        if (!categorieId) {
            console.error('ID de catégorie manquant')
            return
        }

        const response = await axiosInstance.get(`/api/categories/${categorieId}`)
        categorie.value = response.data
    } catch (error) {
        console.error('Erreur lors du chargement de la catégorie:', error)
    }
}

const chargerArticles = async () => {
    try {
        // Récupérer l'ID depuis les props Inertia ou les paramètres de route
        const categorieId = page.props?.categorieId
        if (!categorieId) return

        const response = await axiosInstance.get(`/articles/categorie/${categorieId}`)
        articles.value = response.data.articles || response.data
    } catch (error) {
        console.error('Erreur lors du chargement des articles:', error)
    } finally {
        loading.value = false
    }
}

const retourCategories = () => {
    router.visit('/categories')
}

const reinitialiserFiltres = () => {
    filtres.value = {
        recherche: '',
        statut: '',
        stock: '',
        prix: ''
    }
}

const formatPrix = (prix) => {
    return new Intl.NumberFormat('fr-FR').format(prix || 0)
}

const getStockClass = (stock) => {
    if (stock <= 0) return 'text-red-600'
    if (stock <= 10) return 'text-orange-600'
    return 'text-green-600'
}

const getTypeLabel = (type) => {
    const typeLabels = {
        'marchandise': '🛍️ Marchandise',
        'matiere_premiere': '🏭 Matière Première',
        'produit_fini': '🏭 Produit Fini',
        'emballage': '📦 Emballage',
        'service': '🛠️ Service',
        'autre': '📋 Autre'
    };
    return typeLabels[type] || type || '';
}

const editerArticle = (article) => {
    router.visit(`/articles/${article.id}/edit`)
}

const voirDetails = (article) => {
    articleSelectionne.value = article
    showModalDetails.value = true
}

const supprimerArticle = (article) => {
    if (confirm(`Êtes-vous sûr de vouloir supprimer l'article "${article.nom}" ?`)) {
        // Implémenter la suppression
        console.log('Suppression de l\'article:', article.id)
    }
}

const ajouterArticle = () => {
    const categorieId = page.props?.categorieId
    router.visit(`/articles/create?categorie_id=${categorieId}`)
}

const exporterArticles = () => {
    // Implémenter l'export
    console.log('Export des articles de la catégorie')
}

const fermerModalDetails = () => {
    showModalDetails.value = false
    articleSelectionne.value = null
}

const fermerModalCategorie = () => {
    showModalCategorie.value = false
    categorieSelectionne.value = null
}

const voirDetailsCategorie = (categorie) => {
    categorieSelectionne.value = categorie
    showModalCategorie.value = true
}

const calculerMarge = (prixAchat, prixVente) => {
    if (!prixAchat || !prixVente || prixAchat === 0) return 0
    const marge = ((prixVente - prixAchat) / prixAchat) * 100
    return Math.round(marge * 100) / 100
}

const getConditionsStockageLabel = (conditions) => {
    const labels = {
        'temperature_controlee': '🌡️ Température contrôlée',
        'refrigeration': '❄️ Réfrigération',
        'congelation': '🧊 Congélation',
        'secheresse': '☀️ Sécheresse',
        'humidite_controlee': '💧 Humidité contrôlée',
        'obscurite': '🌑 Obscurité',
        'ventilation': '💨 Ventilation',
        'ambiant': '🌡️ Ambiance',
        'refrigere': '❄️ Réfrigéré',
        'congele': '🧊 Congelé',
        'sec': '☀️ Sec',
        'hors_sol': '📦 Hors sol'
    }
    return labels[conditions] || conditions || 'Aucune condition spéciale'
}

const getConditionnementLabel = (conditionnement) => {
    const labels = {
        'piece': '🧾 Pièce',
        'lot': '🧺 Lot',
        'palette': '🧺 Palette',
        'boite': '📦 Boite',
        'sac': '📦 Sac',
        'bidon': '💧 Bidon',
        'baril': '🧺 Baril',
        'tonne': '🚚 Tonne',
        'metre_cube': '🧱 Mètre cube',
        'litre': '💧 Litre',
        'kilogramme': '🧊 Kilogramme',
        'gramme': '🧊 Gramme',
        'unite': '🧾 Unité'
    }
    return labels[conditionnement] || conditionnement || 'Aucun conditionnement'
}

const formatDate = (dateString) => {
    if (!dateString) return 'Date inconnue'
    const date = new Date(dateString)
    return date.toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'numeric',
        day: 'numeric',
        hour: 'numeric',
        minute: 'numeric'
    })
}

const editerCategorie = (categorie) => {
    router.visit(`/categories/${categorie.id}/edit`)
}

// Chargement initial
onMounted(() => {
    chargerCategorie()
    chargerArticles()
})
</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
    text-align: left;
}
</style>
