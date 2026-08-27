<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold" :class="isConsultationMode ? 'text-blue-800' : isActionMode ? 'text-orange-800' : isCreateMode ? 'text-green-700' : 'text-gray-800'">
                    {{ isConsultationMode ? '📋 Consultation des Articles' : isActionMode ? '⚙️ Actions sur les Articles' : isCreateMode ? '➕ Créer des Articles' : 'Gestion des Articles' }}
                </h2>
                <p v-if="isConsultationMode || isActionMode || isCreateMode" class="mt-1 text-sm text-gray-600">
                    {{ isConsultationMode ? 'Consultez les informations détaillées des articles, leurs statuts et historiques' : isActionMode ? 'Effectuez des actions sur les articles : modifier, supprimer, valider, etc.' : isCreateMode ? 'Créez de nouveaux articles. Par défaut, seuls les articles créés aujourd\'hui sont affichés.' : '' }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button v-if="isCreateMode || (!isConsultationMode && !isActionMode)" @click="openAdd" class="rounded bg-green-500 px-4 py-2 text-white shadow">+ Ajouter</button>
                <!-- Bouton menu déroulant export -->
                <div class="group relative">
                    <button class="flex items-center gap-1 rounded bg-gray-200 px-4 py-2 text-green-700 shadow">Imprimer ▼</button>
                    <div
                        class="absolute right-0 z-10 mt-2 w-32 rounded border bg-white opacity-0 shadow-lg transition-opacity group-hover:pointer-events-auto group-hover:opacity-100"
                    >
                        <button @click="exporter('pdf')" class="block w-full px-4 py-2 text-left hover:bg-gray-100">PDF</button>
                        <button @click="exporter('csv')" class="block w-full px-4 py-2 text-left hover:bg-gray-100">CSV</button>
                        <button @click="exporter('txt')" class="block w-full px-4 py-2 text-left hover:bg-gray-100">TXT</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mb-2 flex flex-wrap items-end gap-2">
            <input v-model="filtre.recherche" placeholder="Recherche nom ou code..." class="w-48 rounded border p-2" />
            <!-- <select v-model="filtre.stock" class="rounded border p-2">
                <option value="">Tous les stocks</option>
                <option value="en_stock">En stock</option>
                <option value="rupture">En rupture</option>
                <option value="sous_min">Sous le min</option>
                <option value="sur_max">Au-dessus du max</option>
            </select> -->
            <select v-model="filtre.categorie" class="rounded border p-2">
                <option value="">Toutes catégories</option>
                <option v-for="c in categories" :key="c?.id || 'null'" :value="c?.id">{{ c?.libelle }}</option>
            </select>
            <select v-model="filtre.agence" class="rounded border p-2">
                <option value="">Toutes agences</option>
                <option v-for="a in agences" :key="a?.id || 'null'" :value="a?.id">{{ a?.libelle }}</option>
            </select>
            <select v-model="filtre.type" class="rounded border p-2">
                <option value="">Tous types</option>
                <option value="marchandise">🛍️ Marchandise</option>
                <option value="matiere_premiere">🏭 Matière Première</option>
                <option value="produit_fini">🏭 Produit Fini</option>
                <option value="emballage">📦 Emballage</option>
                <option value="service">🛠️ Service</option>
                <option value="autre">📋 Autre</option>
            </select>
            <select v-model="filtre.actif" class="rounded border p-2">
                <option value="">Tous</option>
                <option :value="true">Actif</option>
                <option :value="false">Inactif</option>
            </select>
            <input v-model.number="filtre.prixMin" type="number" placeholder="Prix min" class="w-24 rounded border p-2" />
            <input v-model.number="filtre.prixMax" type="number" placeholder="Prix max" class="w-24 rounded border p-2" />
            <input v-model="filtre.dateDebut" type="date" class="w-36 rounded border p-2" placeholder="Date début" />
            <input v-model="filtre.dateFin" type="date" class="w-36 rounded border p-2" placeholder="Date fin" />
            <label v-if="isCreateMode" class="flex items-center space-x-2">
                <input
                    type="checkbox"
                    v-model="filtre.afficher_tous"
                    class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                />
                <span class="text-sm font-medium text-gray-700">Afficher tous les articles</span>
            </label>
        </div>
        <!-- Table -->
        <div class="rounded-lg border border-gray-200 bg-white shadow-lg" style="overflow-x: auto; overflow-y: visible;">
            <table class="w-full">
                <thead>
                    <tr class="bg-gradient-to-r from-green-500 to-green-600 text-white">
                        <th class="p-4 text-left font-semibold">📋 Code</th>
                        <th class="p-4 text-left font-semibold">📝 Nom</th>
                        <th class="p-4 text-left font-semibold">🏷️ Catégorie</th>
                        <th class="p-4 text-left font-semibold">📦 Type</th>
                        <!-- <th class="p-4 text-left font-semibold">💰 Prix d'achat</th> -->
                        <!-- <th class="p-4 text-left font-semibold">🏪 Prix Grossiste</th> -->
                        <!-- <th class="p-4 text-left font-semibold">🛒 Prix Détaillant</th> -->
                        <th class="p-4 text-left font-semibold">📊 Prix</th>
                        <!-- <th class="p-4 text-left font-semibold">📈 Stock actuel</th> -->
                        <th class="p-4 text-left font-semibold">⚙️ Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="article in articlesFiltres"
                        :key="article.id"
                        class="border-b border-gray-200 transition-all duration-200 hover:bg-gradient-to-r hover:from-blue-50 hover:to-indigo-50 relative"
                    >
                        <td class="p-4">
                            <span class="rounded bg-blue-100 px-2 py-1 font-mono text-sm text-blue-800">{{ article.code }}</span>
                        </td>
                        <td class="p-4 font-medium">{{ article.nom }}</td>
                        <td class="p-4">
                            <span class="inline-flex items-center rounded-full bg-purple-100 px-2.5 py-0.5 text-xs font-medium text-purple-800">
                                {{ article.categorie?.libelle }}
                            </span>
                        </td>
                        <td class="p-4">
                            <span
                                :class="getTypeBadgeClass(article.type)"
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                            >
                                {{ getTypeLabel(article.type) }}
                            </span>
                        </td>
                        <!-- <td class="p-4 font-mono text-green-600">{{ formatPrix(article.prix_achat) }} FCFA</td> -->
                        <!-- <td class="p-4 font-mono text-blue-600">{{ formatPrix(article.prix_grossiste) }} FCFA</td> -->
                        <!-- <td class="p-4 font-mono text-purple-600">{{ formatPrix(article.prix_detailant) }} FCFA</td> -->
                        <td class="p-4" style="position: relative; overflow: visible;">
                            <div class="group relative">
                                <button
                                    :data-article-id="article.id"
                                    @click="togglePrixTooltip(article.id, $event)"
                                    class="inline-flex items-center gap-1 rounded-full bg-gradient-to-r from-orange-400 to-pink-400 px-3 py-1 text-sm font-medium text-white shadow-md transition-all duration-200 hover:scale-105 hover:shadow-lg"
                                >
                                    <span>📊</span>
                                    <span>{{ getPrixCount(article) }}</span>
                                </button>

                                <!-- Info-bulle des prix -->
                                <Teleport to="body">
                                    <div
                                        v-if="showPrixTooltip === article.id"
                                        class="fixed z-[9999] rounded-lg border border-gray-200 bg-white p-4 shadow-xl"
                                        :style="tooltipPosition"
                                        style="min-width: 280px;"
                                    >
                                    <div class="space-y-2">
                                        <h4 class="border-b pb-2 font-semibold text-gray-800">💰 Tous les prix</h4>
                                        <div v-if="article.prix_achat > 0" class="flex justify-between">
                                            <span class="text-sm text-gray-600">Achat:</span>
                                            <span class="font-mono text-green-600">{{ formatPrix(article.prix_achat) }} FCFA</span>
                                        </div>
                                        <div v-if="article.prix_grossiste > 0" class="flex justify-between">
                                            <span class="text-sm text-gray-600">Grossiste:</span>
                                            <span class="font-mono text-blue-600">{{ formatPrix(article.prix_grossiste) }} FCFA</span>
                                        </div>
                                        <div v-if="article.prix_detailant > 0" class="flex justify-between">
                                            <span class="text-sm text-gray-600">Détaillant:</span>
                                            <span class="font-mono text-purple-600">{{ formatPrix(article.prix_detailant) }} FCFA</span>
                                        </div>
                                        <div v-if="article.prix_relationnel > 0" class="flex justify-between">
                                            <span class="text-sm text-gray-600">Relationnel:</span>
                                            <span class="font-mono text-indigo-600">{{ formatPrix(article.prix_relationnel) }} FCFA</span>
                                        </div>
                                        <div v-if="article.prix_passager > 0" class="flex justify-between">
                                            <span class="text-sm text-gray-600">Passager:</span>
                                            <span class="font-mono text-yellow-600">{{ formatPrix(article.prix_passager) }} FCFA</span>
                                        </div>
                                        <div v-if="article.prix_supermarche > 0" class="flex justify-between">
                                            <span class="text-sm text-gray-600">Supermarché:</span>
                                            <span class="font-mono text-teal-600">{{ formatPrix(article.prix_supermarche) }} FCFA</span>
                                        </div>
                                        <div v-if="article.prix_caviste > 0" class="flex justify-between">
                                            <span class="text-sm text-gray-600">Caviste:</span>
                                            <span class="font-mono text-rose-600">{{ formatPrix(article.prix_caviste) }} FCFA</span>
                                        </div>
                                        <div v-if="article.prix_special > 0" class="flex justify-between">
                                            <span class="text-sm text-gray-600">Spécial:</span>
                                            <span class="font-mono text-amber-600">{{ formatPrix(article.prix_special) }} FCFA</span>
                                        </div>
                                    </div>
                                    </div>
                                </Teleport>
                            </div>
                        </td>
                        <!-- <td class="p-4">
                            <span
                                :class="getStockClass(getStockAgence(article))"
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                            >
                                {{ getStockAgence(article) }}
                            </span>
                        </td> -->
                        <td class="p-4">
                            <div class="flex space-x-2">
                                <button
                                    @click="showDetails(article)"
                                    class="inline-flex items-center rounded-md border border-green-300 px-3 py-1 text-sm text-green-700 transition-colors hover:bg-green-50"
                                >
                                    👁️ {{ isConsultationMode ? 'Voir' : 'Détails' }}
                                </button>
                                <button
                                    v-if="!isConsultationMode"
                                    @click="editArticle(article)"
                                    class="inline-flex items-center rounded-md border border-blue-300 px-3 py-1 text-sm text-blue-700 transition-colors hover:bg-blue-50"
                                >
                                    ✏️ Modifier
                                </button>
                                <button
                                    v-if="!isConsultationMode"
                                    @click="confirmDelete(article.id)"
                                    class="inline-flex items-center rounded-md border border-red-300 px-3 py-1 text-sm text-red-700 transition-colors hover:bg-red-50"
                                >
                                    🗑️ Supprimer
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Formulaire Ajout/Modif -->
        <div v-if="showForm" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div class="max-h-[90vh] w-[800px] overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-2xl">
                <!-- Header du formulaire -->
                <div class="rounded-t-xl bg-gradient-to-r from-green-500 to-green-600 p-6 text-white">
                    <h3 class="text-2xl font-bold">{{ editedArticle ? '✏️ Modifier' : '➕ Ajouter' }} un article</h3>
                    <p class="mt-1 text-green-100">Remplissez les informations de l'article</p>
                </div>

                <form @submit.prevent="saveArticle" class="space-y-6 p-6">
                    <!-- Catégorie -->
                    <div class="rounded-lg border-l-4 border-purple-400 bg-purple-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-purple-800">🏷️ Catégorie</h4>
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Catégorie *</label>
                                <select
                                    v-model="form.categorie_id"
                                    @change="onCategorieChange"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                >
                                    <option value="" disabled>-- Sélectionner une catégorie --</option>
                                    <option v-for="c in categories" :key="c?.id || 'null'" :value="c?.id">{{ c?.libelle }}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Informations de base -->
                    <div class="rounded-lg border-l-4 border-blue-400 bg-blue-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-blue-800">📋 Informations de base</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Code Article *</label>
                                <div class="flex items-center space-x-2">
                                    <span class="font-mono text-lg text-gray-600">{{ codeCategorie || 'CAT' }}</span>
                                    <span class="font-mono text-lg text-gray-400">-</span>
                                    <input
                                        v-model="form.reference"
                                        @input="onReferenceChange"
                                        placeholder="12345"
                                        maxlength="5"
                                        :readonly="editedArticle !== null"
                                        :class="editedArticle ? 'cursor-not-allowed bg-gray-100' : ''"
                                        class="w-20 rounded border border-gray-300 p-2 text-center font-mono text-sm transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    />
                                    <span class="font-mono text-lg text-gray-400">-</span>
                                    <span class="font-mono text-lg text-gray-600">0001</span>
                                </div>
                                <div class="mt-2">
                                    <span class="text-sm text-gray-500">Code complet: </span>
                                    <span class="rounded bg-blue-100 px-2 py-1 font-mono text-sm text-blue-800">{{ form.code }}</span>
                                </div>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Nom de l'article *</label>
                                <input
                                    v-model="form.nom"
                                    placeholder="Nom complet de l'article"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    required
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Type d'article *</label>
                                <select
                                    v-model="form.type"
                                    @change="onTypeChange"
                                    required
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                >
                                    <option value="">-- Sélectionner le type --</option>
                                    <option value="marchandise">🛍️ Marchandise</option>
                                    <option value="matiere_premiere">🏭 Matière Première</option>
                                    <option value="produit_fini">🏭 Produit Fini</option>
                                    <option value="emballage">📦 Emballage</option>
                                    <option value="service">🛠️ Service</option>
                                    <option value="autre">📋 Autre</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Description</label>
                                <textarea
                                    v-model="form.description"
                                    placeholder="Description détaillée"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    rows="2"
                                ></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Caractéristiques automatiques -->
                    <div class="rounded-lg border-l-4 border-green-400 bg-green-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-green-800">⚙️ Caractéristiques (automatiques)</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Type d'élément</label>
                                <input
                                    :value="getTypeLabel(form.type)"
                                    placeholder="Défini par la catégorie"
                                    readonly
                                    class="w-full rounded-lg border border-gray-300 bg-green-100 p-3 font-medium text-green-800"
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Unité de mesure <span v-if="uniteRequired" class="text-red-600">*</span>
                                    <span v-else class="text-xs font-normal text-gray-500">(optionnelle pour les services)</span>
                                </label>
                                <input
                                    v-model="form.unite"
                                    placeholder="Défini par la catégorie"
                                    readonly
                                    :required="uniteRequired"
                                    class="w-full rounded-lg border border-gray-300 bg-green-100 p-3 font-medium text-green-800"
                                />
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                Conditionnement <span v-if="conditionnementRequired" class="text-red-600">*</span>
                                <span v-else class="text-xs font-normal text-gray-500">(optionnel pour les services)</span>
                            </label>
                            <div class="relative" style="z-index: 1000;">
                                <select
                                    v-model="form.conditionnement"
                                    :required="conditionnementRequired"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                >
                                    <option value="">-- Sélectionner un conditionnement --</option>
                                    <option v-for="cond in conditionnements" :key="cond.id" :value="cond.libelle">📦 {{ cond.libelle }}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Champs spécifiques aux matières premières -->
                    <div v-if="form.type === 'matiere_premiere'" class="rounded-lg border-l-4 border-purple-400 bg-purple-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-purple-800">🏭 Spécificités Matière Première</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Catégorie MP</label>
                                <select
                                    v-model="form.categorie_mp_id"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                >
                                    <option value="">-- Sélectionner une catégorie MP --</option>
                                    <option v-for="c in categoriesMP" :key="c?.id || 'null'" :value="c?.id">{{ c?.libelle }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Responsable</label>
                                <select
                                    v-model="form.responsable_id"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                >
                                    <option value="">-- Sélectionner un responsable --</option>
                                    <option v-for="u in utilisateurs" :key="u?.id || 'null'" :value="u?.id">{{ u?.name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Conditions de stockage</label>
                                <select
                                    v-model="form.conditions_stockage"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                >
                                    <option value="">-- Sélectionner --</option>
                                    <option value="ambiant">🌡️ Ambiant</option>
                                    <option value="refrigere">❄️ Réfrigéré</option>
                                    <option value="congele">🧊 Congelé</option>
                                    <option value="sec">☀️ Sec</option>
                                    <option value="hors_sol">📦 Hors sol</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Seuil d'alerte</label>
                                <input
                                    v-model.number="form.seuil_alerte"
                                    type="number"
                                    step="0.01"
                                    placeholder="0.00"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Stock et localisation -->
                    <div class="rounded-lg border-l-4 border-orange-400 bg-orange-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-orange-800">📦 Stock et localisation</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <!-- <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Localisation</label>
                                <select v-model="form.localisation"
                                    class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all">
                                    <option value="">-- Sélectionner une agence --</option>
                                    <option v-for="a in agences" :key="a?.id || 'null'" :value="a?.id">{{ a?.libelle }}
                                    </option>
                                </select>
                            </div> -->
                            <div class="grid grid-cols-3 gap-2">
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Stock minimum</label>
                                    <input
                                        v-model.number="form.stock_min"
                                        type="number"
                                        placeholder="0"
                                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-orange-500 focus:ring-2 focus:ring-orange-500"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Stock maximum</label>
                                    <input
                                        v-model.number="form.stock_max"
                                        type="number"
                                        placeholder="0"
                                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-orange-500 focus:ring-2 focus:ring-orange-500"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">Seuil d'alerte</label>
                                    <input
                                        v-model.number="form.seuil_alerte"
                                        type="number"
                                        placeholder="0"
                                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-orange-500 focus:ring-2 focus:ring-orange-500"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Prix et tarification -->
                    <div class="rounded-lg border-l-4 border-yellow-400 bg-yellow-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-yellow-800">💰 Prix et tarification</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Prix d'achat (FCFA)</label>
                                <input
                                    v-model.number="form.prix_achat"
                                    type="number"
                                    step="0.01"
                                    placeholder="0.00"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-yellow-500 focus:ring-2 focus:ring-yellow-500"
                                />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Prix Grossiste (FCFA)</label>
                                <input
                                    v-model.number="form.prix_grossiste"
                                    @input="calculerTTC"
                                    type="number"
                                    step="0.01"
                                    placeholder="0.00"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-yellow-500 focus:ring-2 focus:ring-yellow-500"
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Prix Détaillant (FCFA)</label>
                                <input
                                    v-model.number="form.prix_detailant"
                                    @input="calculerTTC"
                                    type="number"
                                    step="0.01"
                                    placeholder="0.00"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-yellow-500 focus:ring-2 focus:ring-yellow-500"
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"
                                    >Prix Relationnel (FCFA)</label
                                >
                                <input
                                    v-model.number="form.prix_relationnel"
                                    type="number"
                                    step="0.01"
                                    placeholder="0.00"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-yellow-500 focus:ring-2 focus:ring-yellow-500"
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"
                                    >Prix Passager (FCFA)</label
                                >
                                <input
                                    v-model.number="form.prix_passager"
                                    type="number"
                                    step="0.01"
                                    placeholder="0.00"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-yellow-500 focus:ring-2 focus:ring-yellow-500"
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"
                                    >Prix Supermarché (FCFA)</label
                                >
                                <input
                                    v-model.number="form.prix_supermarche"
                                    type="number"
                                    step="0.01"
                                    placeholder="0.00"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-yellow-500 focus:ring-2 focus:ring-yellow-500"
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700"
                                    >Prix Caviste (FCFA)</label
                                >
                                <input
                                    v-model.number="form.prix_caviste"
                                    type="number"
                                    step="0.01"
                                    placeholder="0.00"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-yellow-500 focus:ring-2 focus:ring-yellow-500"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Métadonnées -->
                    <div class="rounded-lg border-l-4 border-indigo-400 bg-indigo-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-indigo-800">🏷️ Métadonnées</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Tags</label>
                                <input
                                    v-model="form.tags"
                                    placeholder="tag1, tag2, tag3"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500"
                                />
                            </div>
                            <div class="col-span-2">
                                <label class="mb-2 block text-sm font-medium text-gray-700">Notes internes</label>
                                <textarea
                                    v-model="form.notes_internes"
                                    placeholder="Notes pour usage interne"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500"
                                    rows="2"
                                ></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Statut -->
                    <div class="rounded-lg border-l-4 border-gray-400 bg-gray-50 p-4">
                        <div class="flex items-center">
                            <input v-model="form.actif" type="checkbox" class="h-5 w-5 rounded text-green-600 focus:ring-green-500" />
                            <label class="ml-3 text-sm font-medium text-gray-700">✅ Actif à la vente</label>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex justify-end space-x-3 border-t border-gray-200 pt-4">
                        <button
                            @click="closeForm"
                            class="rounded-lg border border-gray-300 px-6 py-3 font-medium text-gray-700 transition-all duration-200 hover:bg-gray-50"
                        >
                            ❌ Annuler
                        </button>
                        <button
                            type="submit"
                            class="rounded-lg bg-gradient-to-r from-green-500 to-green-600 px-6 py-3 font-medium text-white shadow-lg transition-all duration-200 hover:from-green-600 hover:to-green-700"
                        >
                            💾 {{ editedArticle ? 'Modifier' : 'Enregistrer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Détails Article -->
        <ArticleDetailsModal
            v-model="showDetailsModal"
            :article="selectedArticle"
            :is-consultation-mode="isConsultationMode"
            @edit="editArticle"
            @print="imprimerDetails"
        />
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { getDownloadUrl } from '@/utils/url';
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue';
import { useModeDetection } from '@/composables/useModeDetection';
import ArticleDetailsModal from '@/components/modals/ArticleDetailsModal.vue';

// Props pour détecter le mode consultation
const props = defineProps({
    title: {
        type: String,
        default: ''
    }
});

// Détecter les modes avec le composable
const { isCreateMode, isActionMode, isConsultationMode } = useModeDetection(() => props.title);

const articles = ref([]);
const categories = ref([]);
const categoriesMP = ref([]);
const utilisateurs = ref([]);
const taux = ref([]);
const agences = ref([]);
const tvas = ref([]);
const remises = ref([]);
const conditionnements = ref([]);

const form = reactive({
    code: '',
    reference: '',
    nom: '',
    categorie_id: '',
    compte: '',
    description: '',
    unite: '',
    conditionnement: '',
    type: '',
    localisation: '',
    stock_min: null,
    stock_max: null,
    prix_achat: null,
    prix_grossiste: null,
    prix_detailant: null,
    prix_relationnel: null,
    prix_passager: null,
    prix_supermarche: null,
    prix_caviste: null,
    actif: true,
    remise: 0,
    // Nouveaux champs pour MP et marchandises
    categorie_mp_id: null,
    responsable_id: null,
    seuil_alerte: null,
    stock_maximum: null,
    conditions_stockage: '',
    compte_comptable: '',
    tags: '',
    notes_internes: '',
});

const conditionnementRequired = computed(() => form.type !== 'service');
const uniteRequired = computed(() => form.type !== 'service');

const showForm = ref(false);
const editedArticle = ref(null);
const showDetailsModal = ref(false);
const selectedArticle = ref(null);
const showPrixTooltip = ref(null);
const tooltipPosition = ref({ top: '0px', left: '0px' });

const filtre = reactive({
    recherche: '',
    stock: '',
    categorie: '',
    agence: '',
    type: '',
    actif: '',
    prixMin: '',
    prixMax: '',
    dateDebut: '',
    dateFin: '',
    afficher_tous: false, // Case à cocher pour afficher tous les éléments en mode Créer
});

// Fonction pour recharger les articles avec le filtre agence
async function rechargerArticles() {
    try {
        const params = new URLSearchParams();
        params.append('with_stocks', 'true');

        if (filtre.agence) {
            params.append('agence_id', filtre.agence);
        }

        const response = await axiosInstance.get(`/articles?${params.toString()}`);
        // Gérer à la fois les réponses paginées et les tableaux simples
        if (response.data && Array.isArray(response.data)) {
            articles.value = response.data;
        } else if (response.data && response.data.data && Array.isArray(response.data.data)) {
            // Si c'est une réponse paginée
            articles.value = response.data.data;
        } else {
            articles.value = [];
        }

        console.log('Articles rechargés avec filtre agence:', {
            agence: filtre.agence,
            nombreArticles: articles.value.length,
        });
    } catch (error) {
        console.error('Erreur lors du rechargement des articles:', error);
    }
}

const articlesFiltres = computed(() => {
    return articles.value.filter((a) => {
        // Recherche nom/code
        const rech = filtre.recherche?.toLowerCase() || '';
        if (rech && !(a.nom?.toLowerCase().includes(rech) || a.code?.toLowerCase().includes(rech))) return false;
        // Stock (utilise le stock par agence si une agence est sélectionnée)
        const stockActuel = getStockAgence(a);
        if (filtre.stock === 'en_stock' && !(stockActuel > 0)) return false;
        if (filtre.stock === 'rupture' && !(stockActuel === 0)) return false;
        if (filtre.stock === 'sous_min' && !(stockActuel < a.stock_min)) return false;
        if (filtre.stock === 'sur_max' && !(stockActuel > a.stock_max)) return false;
        // Catégorie
        if (filtre.categorie && String(a.categorie_id) !== String(filtre.categorie)) return false;
        // Type
        if (filtre.type && a.type !== filtre.type) return false;
        // Actif
        if (filtre.actif !== '' && Boolean(a.actif) !== (filtre.actif === 'true' || filtre.actif === true)) return false;
        // Prix
        if (filtre.prixMin !== '' && Number(a.prix_detailant) < filtre.prixMin) return false;
        if (filtre.prixMax !== '' && Number(a.prix_detailant) > filtre.prixMax) return false;
        // Date d'enregistrement
        if (filtre.dateDebut && (!a.created_at || a.created_at < filtre.dateDebut)) return false;
        if (filtre.dateFin && (!a.created_at || a.created_at > filtre.dateFin + 'T23:59:59')) return false;
        
        // En mode "Créer", filtrer par défaut les articles créés aujourd'hui sauf si "Afficher tous" est coché
        if (isCreateMode.value && !filtre.afficher_tous && !filtre.dateDebut && !filtre.dateFin) {
            const aujourdhui = new Date();
            aujourdhui.setHours(0, 0, 0, 0);
            const demain = new Date(aujourdhui);
            demain.setDate(demain.getDate() + 1);
            
            if (a.created_at) {
                const dateCreation = new Date(a.created_at);
                if (dateCreation < aujourdhui || dateCreation >= demain) return false;
            } else {
                return false; // Pas de date de création = ne pas afficher
            }
        }
        
        return true;
    });
});

onMounted(async () => {
    // En mode "Créer", initialiser le filtre pour n'afficher que les articles créés aujourd'hui
    if (isCreateMode.value) {
        filtre.afficher_tous = false;
    }
    
    try {
        const [arts, cats, catsMP, users, tauxRes, locs, rems, conds] = await Promise.all([
            axiosInstance.get('/articles?with_stocks=true'),
            axiosInstance.get('/categories'),
            axiosInstance.get('/categories-mp'),
            axiosInstance.get('/api/utilisateurs'),
            axiosInstance.get('/api/proformas/taux-tva'),
            axiosInstance.get('/agences/avec-articles'),
            axiosInstance.get('/api/proformas/taux-remise'),
            axiosInstance.get('/api/conditionnements'),
        ]);
        // Gérer à la fois les réponses paginées et les tableaux simples
        if (arts.data && Array.isArray(arts.data)) {
            articles.value = arts.data;
        } else if (arts.data && arts.data.data && Array.isArray(arts.data.data)) {
            // Si c'est une réponse paginée
            articles.value = arts.data.data;
        } else {
            articles.value = [];
        }
        console.log('Articles chargés:', articles.value.length);
        categories.value = cats.data || [];
        categoriesMP.value = catsMP.data || [];
        utilisateurs.value = users.data || [];
        taux.value = tauxRes.data || [];
        agences.value = locs.data || [];
        remises.value = rems.data || [];
        // Gérer la réponse des conditionnements
        if (conds.data && conds.data.success && conds.data.data) {
            conditionnements.value = conds.data.data;
        } else if (Array.isArray(conds.data)) {
            conditionnements.value = conds.data;
        } else {
            conditionnements.value = [];
        }

        // Gestionnaire pour fermer l'info-bulle des prix
        document.addEventListener('click', (event) => {
            const isInGroup = event.target.closest('.group');
            const isInTooltip = event.target.closest('[class*="z-[9999]"]');
            if (!isInGroup && !isInTooltip) {
                showPrixTooltip.value = null;
            }
        });

        // Debug pour vérifier les données
        console.log('Agences avec articles chargées:', agences.value.length);
        console.log('Articles chargés avec stocks:', articles.value.length);
        if (articles.value.length > 0) {
            console.log("Exemple d'article avec stocks:", {
                id: articles.value[0].id,
                nom: articles.value[0].nom,
                stock_actuel: articles.value[0].stock_actuel,
                stocksParEntrepot: articles.value[0].stocksParEntrepot,
            });
        }
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
        // Initialiser avec des tableaux vides en cas d'erreur
        articles.value = [];
        categories.value = [];
        categoriesMP.value = [];
        utilisateurs.value = [];
        taux.value = [];
        agences.value = [];
        remises.value = [];
    }
});

// Watcher pour recharger les articles quand l'agence change
watch(
    () => filtre.agence,
    (newAgence, oldAgence) => {
        if (newAgence !== oldAgence) {
            rechargerArticles();
        }
    },
);

const codeCategorie = computed(() => {
    if (!form.categorie_id) return 'CAT';
    const cat = categories.value.find((c) => c && String(c.id) === String(form.categorie_id));
    return cat?.code || 'CAT';
});

function openAdd() {
    editedArticle.value = null;
    resetForm();
    showForm.value = true;
}

function editArticle(article) {
    editedArticle.value = article;
    Object.assign(form, article);
    showForm.value = true;
}

function showDetails(article) {
    selectedArticle.value = article;
    showDetailsModal.value = true;
}

function closeDetails() {
    showDetailsModal.value = false;
    selectedArticle.value = null;
}

const imprimerDetails = (article) => {
    const articleToPrint = article || selectedArticle.value;
    if (!articleToPrint || !articleToPrint.id) {
        if (window.$toast) {
            window.$toast.error('Aucun article sélectionné');
        }
        return;
    }

    // Ouvrir le PDF dans un nouvel onglet pour téléchargement
    const url = getDownloadUrl(`/articles/${articleToPrint.id}/pdf`);
    window.open(url, '_blank');
};

function onTypeChange() {
    // Réinitialiser les champs spécifiques au type
    if (form.type === 'matiere_premiere') {
        // Garder les champs MP
    } else {
        // Réinitialiser les champs MP pour tous les autres types
        form.categorie_mp_id = null;
        form.responsable_id = null;
        form.conditions_stockage = '';
    }
}

async function onCategorieChange() {
    if (!form.categorie_id) return;

    try {
        // Récupérer les informations de la catégorie
        const cat = categories.value.find((c) => c && String(c.id) === String(form.categorie_id));
        if (!cat) return;

        // Remplir automatiquement les champs de base
        // S'assurer que l'unité est toujours remplie (obligatoire)
        form.unite = cat.conditionnement || cat.unite || '';
        form.conditionnement = cat.conditionnement || '';

        // Utiliser directement le type d'élément de la catégorie
        // S'assurer que le type est valide selon les options disponibles
        const validTypes = ['marchandise', 'matiere_premiere', 'produit_fini', 'emballage', 'service', 'autre'];
        form.type = validTypes.includes(cat.type_element) ? cat.type_element : '';

        // Plus de génération de compte comptable

        // Générer automatiquement le code uniquement en mode création
        if (!editedArticle.value) {
            genererCodeArticle();
        }
    } catch (error) {
        console.error('Erreur lors de la récupération des informations de catégorie:', error);
    }
}

function calculerTTC() {
    // déclenché via @input/@change
}

function onNomChange() {
    // Cette fonction n'est plus utilisée pour la génération de code
}

function onReferenceChange() {
    // Générer automatiquement le code uniquement en mode création
    if (!editedArticle.value) {
        genererCodeArticle();
    }
}

function saveArticle() {
    // Validation côté client
    const validTypes = ['marchandise', 'matiere_premiere', 'produit_fini', 'emballage', 'service', 'autre'];
    if (!validTypes.includes(form.type)) {
        alert("Type d'article invalide. Veuillez sélectionner un type valide.");
        return;
    }

    // Validation du conditionnement obligatoire sauf pour les services
    if (conditionnementRequired.value && (!form.conditionnement || form.conditionnement.trim() === '')) {
        alert('Le conditionnement est obligatoire. Veuillez sélectionner un conditionnement.');
        return;
    }

    // Validation de l'unité obligatoire sauf pour les services
    if (uniteRequired.value && (!form.unite || form.unite.trim() === '')) {
        // Si l'unité est vide, utiliser le conditionnement comme valeur par défaut
        if (form.conditionnement && form.conditionnement.trim() !== '') {
            form.unite = form.conditionnement;
        } else {
            alert('L\'unité de mesure est obligatoire. Veuillez sélectionner une catégorie ou saisir une unité.');
            return;
        }
    }

    // Validation logique des prix uniquement quand les deux valeurs sont renseignées
    if (form.prix_detailant > 0 && form.prix_grossiste > 0 && form.prix_detailant < form.prix_grossiste) {
        alert('Le prix détaillant doit être supérieur ou égal au prix grossiste.');
        return;
    }

    // Validation de la catégorie obligatoire
    if (!form.categorie_id || form.categorie_id === '') {
        alert('La catégorie est obligatoire. Veuillez sélectionner une catégorie.');
        return;
    }

    // Générer le code si nécessaire (en mode création uniquement)
    if (!editedArticle.value && (!form.code || form.code.trim() === '')) {
        genererCodeArticle();
    }

    // Validation du code obligatoire
    if (!form.code || form.code.trim() === '') {
        alert('Le code article est obligatoire. Veuillez sélectionner une catégorie.');
        return;
    }

    const request = editedArticle.value ? axiosInstance.put(`/articles/${editedArticle.value.id}`, form) : axiosInstance.post('/articles', form);

    request
        .then(() => {
            axiosInstance.get('/articles').then((res) => (articles.value = res.data));
            closeForm();
        })
        .catch((err) => {
            console.error("Erreur d'enregistrement :", err.response?.data);
            alert('Erreur : ' + JSON.stringify(err.response?.data?.errors));
        });
}

function confirmDelete(id) {
    if (confirm('Supprimer cet article ?')) {
        axiosInstance.delete(`/articles/${id}`).then(() => {
            articles.value = articles.value.filter((a) => a.id !== id);
        });
    }
}

function closeForm() {
    showForm.value = false;
    resetForm();
}

function closeAllModals() {
    showForm.value = false;
    showDetailsModal.value = false;
    resetForm();
    selectedArticle.value = null;
}

function resetForm() {
    Object.assign(form, {
        code: '',
        reference: '',
        nom: '',
        categorie_id: '',
        compte: '',
        description: '',
        unite: '',
        conditionnement: '',
        type: '',
        localisation: '',
        stock_min: null,
        stock_max: null,
        prix_achat: null,
        prix_grossiste: null,
        prix_detailant: null,
        prix_relationnel: null,
        prix_passager: null,
        prix_supermarche: null,
        prix_caviste: null,
        actif: true,
        remise: 0,
        // Nouveaux champs
        categorie_mp_id: null,
        responsable_id: null,
        seuil_alerte: null,
        stock_maximum: null,
        conditions_stockage: '',
        compte_comptable: '',
        tags: '',
        notes_internes: '',
    });
}

function exporter(format) {
    const params = new URLSearchParams();
    if (filtre.recherche) params.append('recherche', filtre.recherche);
    if (filtre.categorie) params.append('categorie_id', filtre.categorie);
    if (filtre.agence) params.append('agence_id', filtre.agence);
    if (filtre.type) params.append('type', filtre.type);
    if (filtre.actif !== '') params.append('actif', String(filtre.actif));
    if (filtre.prixMin !== '') params.append('prix_min', String(filtre.prixMin));
    if (filtre.prixMax !== '') params.append('prix_max', String(filtre.prixMax));
    if (filtre.stock) params.append('stock', filtre.stock);
    if (filtre.dateDebut) params.append('date_debut', filtre.dateDebut);
    if (filtre.dateFin) params.append('date_fin', filtre.dateFin);

    if (isCreateMode.value && !filtre.afficher_tous && !filtre.dateDebut && !filtre.dateFin) {
        const today = new Date().toISOString().split('T')[0];
        params.append('date_debut', today);
        params.append('date_fin', today);
    }

    const query = params.toString();
    window.open(getDownloadUrl(`/articles/export/${format}${query ? `?${query}` : ''}`), '_blank');
}

function formatDate(date) {
    if (!date) return '-';
    const d = new Date(date);
    return d.toLocaleDateString('fr-FR', { year: 'numeric', month: '2-digit', day: '2-digit' });
}

function formatPrix(prix) {
    if (!prix) return '0';
    return new Intl.NumberFormat('fr-FR').format(prix);
}

function calculerPrixTTC(article) {
    // Retourner le prix détaillant (pas de calcul TTC car la TVA est gérée au niveau client)
    return article.prix_detailant || 0;
}

function getStockAgence(article) {
    if (!filtre.agence) {
        // Si aucune agence n'est sélectionnée, retourner le stock global de l'article
        return article.stock_actuel || 0;
    }

    // Chercher le stock spécifique à l'agence sélectionnée dans stocks_par_agence
    const stockAgence = article.stocksParEntrepot?.find((stock) => String(stock.entrepot_id) === String(filtre.agence));

    return stockAgence ? stockAgence.stock_actuel : 0;
}

function getStockClass(stock) {
    if (stock === 0) return 'bg-red-100 text-red-800';
    if (stock < 10) return 'bg-orange-100 text-orange-800';
    return 'bg-green-100 text-green-800';
}

function getTypeLabel(type) {
    const typeLabels = {
        marchandise: '🛍️ Marchandise',
        matiere_premiere: '🏭 Matière Première',
        produit_fini: '🏭 Produit Fini',
        emballage: '📦 Emballage',
        service: '🛠️ Service',
        autre: '📋 Autre',
    };
    return typeLabels[type] || type || '';
}

function getTypeBadgeClass(type) {
    const badgeClasses = {
        marchandise: 'bg-green-100 text-green-800',
        matiere_premiere: 'bg-orange-100 text-orange-800',
        produit_fini: 'bg-blue-100 text-blue-800',
        emballage: 'bg-purple-100 text-purple-800',
        service: 'bg-yellow-100 text-yellow-800',
        autre: 'bg-gray-100 text-gray-800',
    };
    return badgeClasses[type] || 'bg-gray-100 text-gray-800';
}

async function genererCodeArticle() {
    // Vérifier que la catégorie est sélectionnée
    if (!form.categorie_id) {
        console.warn('Impossible de générer le code : aucune catégorie sélectionnée');
        return;
    }

    try {
        // Nettoyer et formater la référence (max 5 caractères)
        const reference = form.reference
            ? form.reference
                  .toUpperCase()
                  .replace(/[^A-Z0-9]/g, '') // Garder seulement lettres et chiffres
                  .substring(0, 5)
            : '';

        // Appeler le backend pour générer le code avec incrémentation automatique
        const response = await axiosInstance.post('/articles/generer-code', {
            categorie_id: form.categorie_id,
            reference: reference,
        });

        if (response.data && response.data.code) {
            form.code = response.data.code;
        } else {
            console.error('Erreur: réponse invalide du serveur', response.data);
        }
    } catch (error) {
        console.error('Erreur lors de la génération du code:', error);
        // Fallback: générer un code basique si l'appel échoue
        const codeCat = codeCategorie.value || 'CAT';
        const reference = form.reference
            ? form.reference
                  .toUpperCase()
                  .replace(/[^A-Z0-9]/g, '')
                  .substring(0, 5)
            : '';
        form.code = `${codeCat}-${reference}-0001`;
    }
}

// Fonctions pour l'info-bulle des prix
function togglePrixTooltip(articleId, event) {
    if (showPrixTooltip.value === articleId) {
        showPrixTooltip.value = null;
    } else {
        showPrixTooltip.value = articleId;
        nextTick(() => {
            updateTooltipPosition(event);
        });
    }
}

function updateTooltipPosition(event) {
    if (!event || !event.target) {
        return;
    }
    
    const button = event.target.closest('button');
    if (!button) {
        return;
    }
    
    const rect = button.getBoundingClientRect();
    const tooltipWidth = 280;
    const tooltipHeight = 300; // Estimation
    const spacing = 8;
    
    let left = rect.left + (rect.width / 2) - (tooltipWidth / 2);
    let top = rect.bottom + spacing;
    
    // Ajuster si le tooltip dépasse à droite
    if (left + tooltipWidth > window.innerWidth) {
        left = window.innerWidth - tooltipWidth - 10;
    }
    
    // Ajuster si le tooltip dépasse à gauche
    if (left < 10) {
        left = 10;
    }
    
    // Ajuster si le tooltip dépasse en bas
    if (top + tooltipHeight > window.innerHeight) {
        top = rect.top - tooltipHeight - spacing;
    }
    
    tooltipPosition.value = {
        top: `${top}px`,
        left: `${left}px`,
    };
}

function getPrixCount(article) {
    let count = 0;
    const prixFields = [
        'prix_achat',
        'prix_grossiste',
        'prix_detailant',
        'prix_relationnel',
        'prix_passager',
        'prix_supermarche',
        'prix_caviste',
        'prix_special',
    ];

    prixFields.forEach((field) => {
        if (article[field] && article[field] > 0) {
            count++;
        }
    });

    return count;
}

</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
}
</style>
