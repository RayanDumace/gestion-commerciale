<template>
    <div :class="showAdd || editedSortie ? 'min-h-screen bg-slate-50' : 'mx-auto min-h-screen max-w-[1600px] bg-slate-50/60 p-4 sm:p-6'">
        <template v-if="!showAdd && !editedSortie">
            <!-- En-tête -->
            <div class="mb-6 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-4 bg-gradient-to-r from-rose-50 via-white to-slate-50 px-5 py-5 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-[11px] font-semibold tracking-[0.18em] text-rose-600 uppercase">Gestion de stock</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                        {{
                            isConsultationMode
                                ? 'Consultation des sorties de stock'
                                : isActionMode
                                  ? 'Actions sur les sorties de stock'
                                  : isCreateMode
                                    ? 'Créer des sorties de stock'
                                    : 'Bons de sortie de stock'
                        }}
                    </h1>
                    <p v-if="isConsultationMode || isActionMode || isCreateMode" class="mt-2 max-w-3xl text-sm text-slate-500">
                        {{
                            isConsultationMode
                                ? 'Consultez les informations détaillées des sorties de stock, leurs statuts et historiques.'
                                : isActionMode
                                  ? 'Validez, modifiez ou suivez les sorties de stock avec une vue claire et centralisée.'
                                  : isCreateMode
                                    ? "Créez de nouvelles sorties de stock. Par défaut, les sorties du jour sont affichées."
                                    : ''
                        }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        @click="exporter('pdf')"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                        title="Exporter en PDF"
                    >
                        PDF
                    </button>
                    <button
                        v-if="!isActionMode && !isConsultationMode"
                        @click="ouvrirNouvelleSortie"
                        class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700"
                    >
                        <Plus class="h-4 w-4" />
                        Nouvelle sortie
                    </button>
                </div>
            </div>
            </div>

            <!-- Statistiques - Masquées en mode Créer -->
            <div v-if="!isCreateMode && hasActiveFilters" class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Total bons</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ meta.total }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Total lignes</p>
                    <p class="mt-2 text-2xl font-bold text-sky-600">{{ totalLignes }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Quantité totale</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-600">{{ formatQuantite(totalQuantite) }} <span class="text-sm font-medium text-slate-400">pcs</span></p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Articles uniques</p>
                    <p class="mt-2 text-2xl font-bold text-violet-600">{{ articlesUniques }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">En attente</p>
                    <p class="mt-2 text-2xl font-bold text-amber-600">{{ sortiesEnAttente }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Validées</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-600">{{ sortiesValidees }}</p>
                </div>
            </div>

            <!-- Filtres - Masqués en mode Créer -->
            <div v-if="!isCreateMode" class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">Filtres de recherche</h3>
                        <p class="mt-0.5 text-sm text-slate-500">Affinez la liste par agence, motif, statut, article ou période.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Recherche globale</label>
                        <input
                            v-model="filtre.recherche"
                            placeholder="N° bon, motif, article..."
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm transition focus:border-rose-400 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">entrepôt</label>
                        <select v-model="filtre.entrepot" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm transition focus:border-rose-400 focus:ring-2 focus:ring-rose-100 focus:outline-none">
                            <option value="">Tous entrepôts</option>
                            <option v-for="e in entrepots" :key="e?.id || 'null'" :value="e?.id">{{ e?.libelle || 'entrepôt inconnu' }}</option>
                        </select>
                    </div>
                    <div class="relative">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Article</label>
                        <input
                            v-model="filtreArticleSearch"
                            @focus="
                                ensureArticlesEtCategoriesLoaded();
                                showFiltreArticleDropdown = true;
                                filterFiltreArticles();
                            "
                            @input="filterFiltreArticles"
                            placeholder="Rechercher un article..."
                            class="filtre-article-search-input w-full rounded border p-2 focus:border-red-500 focus:ring-2 focus:ring-red-500"
                        />
                        <!-- Dropdown suggestions Articles -->
                        <div
                            v-if="showFiltreArticleDropdown && filteredFiltreArticles.length > 0"
                            class="filtre-article-dropdown absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-md border border-gray-300 bg-white shadow-lg"
                        >
                            <div
                                v-for="article in filteredFiltreArticles"
                                :key="article.id"
                                @click="selectFiltreArticle(article)"
                                class="cursor-pointer px-3 py-2 hover:bg-red-100"
                            >
                                <div class="font-semibold text-gray-900">{{ article.nom }}</div>
                                <div class="text-xs text-gray-500">{{ article.categorie?.libelle || 'Sans catégorie' }} • {{ article.code }}</div>
                            </div>
                        </div>
                        <!-- Afficher l'article sélectionné -->
                        <div v-if="filtre.article" class="mt-1 flex items-center justify-between rounded bg-red-50 px-2 py-1 text-xs">
                            <span class="text-rose-700">{{ getArticleNom(filtre.article) }}</span>
                            <button @click="clearFiltreArticle" class="text-red-600 hover:text-slate-700">✕</button>
                        </div>
                    </div>
                    <div class="relative">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Catégorie</label>
                        <input
                            v-model="filtreCategorieSearch"
                            @focus="
                                ensureArticlesEtCategoriesLoaded();
                                showFiltreCategorieDropdown = true;
                                filterFiltreCategories();
                            "
                            @input="filterFiltreCategories"
                            placeholder="Rechercher une catégorie..."
                            class="filtre-categorie-search-input w-full rounded border p-2 focus:border-red-500 focus:ring-2 focus:ring-red-500"
                        />
                        <!-- Dropdown suggestions Catégories -->
                        <div
                            v-if="showFiltreCategorieDropdown && filteredFiltreCategories.length > 0"
                            class="filtre-categorie-dropdown absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-md border border-gray-300 bg-white shadow-lg"
                        >
                            <div
                                v-for="categorie in filteredFiltreCategories"
                                :key="categorie.id"
                                @click="selectFiltreCategorie(categorie)"
                                class="cursor-pointer px-3 py-2 hover:bg-red-100"
                            >
                                <div class="font-semibold text-gray-900">{{ categorie.libelle }}</div>
                                <div class="text-xs text-gray-500">{{ categorie.articles_count || 0 }} article(s)</div>
                            </div>
                        </div>
                        <!-- Afficher la catégorie sélectionnée -->
                        <div v-if="filtre.categorie" class="mt-1 flex items-center justify-between rounded bg-red-50 px-2 py-1 text-xs">
                            <span class="text-rose-700">{{ getCategorieLibelle(filtre.categorie) }}</span>
                            <button @click="clearFiltreCategorie" class="text-red-600 hover:text-slate-700">✕</button>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Motif</label>
                        <select v-model="filtre.motif" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm transition focus:border-rose-400 focus:ring-2 focus:ring-rose-100 focus:outline-none">
                            <option value="">Tous motifs</option>
                            <optgroup label="Mouvements internes">
                                <option value="Transfert">Transfert interne</option>
                                <option value="Approvisionnement">Approvisionnement interne</option>
                                <option value="Sortie pour usage interne">Sortie pour usage interne</option>
                            </optgroup>
                            <optgroup label="Ajustements et écarts">
                                <option value="Correction">Correction d’inventaire / Comptage</option>
                                <option value="Perte">Perte / Casse / Avarie</option>
                                <option value="Dépréciation">Dépréciation</option>
                                <option value="Péremption">Péremption / Produit expiré</option>
                                <option value="Mise au rebut">Mise au rebut / Destruction</option>
                            </optgroup>
                            <optgroup label="Autres sorties">
                                <option value="Retour fournisseur">Retour fournisseur</option>
                                <option value="Don">Don</option>
                                <option value="Autre">Autre</option>
                            </optgroup>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Statut</label>
                        <select v-model="filtre.statut" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm transition focus:border-rose-400 focus:ring-2 focus:ring-rose-100 focus:outline-none">
                            <option value="">Tous statuts</option>
                            <option value="en_attente">En attente</option>
                            <option value="validee">Validée</option>
                            <option value="rejetee">Rejetée</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Date début</label>
                        <input
                            v-model="filtre.dateDebut"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm transition focus:border-rose-400 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Date fin</label>
                        <input
                            v-model="filtre.dateFin"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm transition focus:border-rose-400 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Quantité min</label>
                        <input
                            v-model.number="filtre.qteMin"
                            type="number"
                            placeholder="Min"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm transition focus:border-rose-400 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Quantité max</label>
                        <input
                            v-model.number="filtre.qteMax"
                            type="number"
                            placeholder="Max"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm transition focus:border-rose-400 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                        />
                    </div>
                    <div class="relative">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Client</label>
                        <input
                            v-model="clientSearch"
                            @focus="
                                ensureClientsLoaded();
                                showClientDropdown = true;
                                filterClients();
                            "
                            @input="filterClients"
                            placeholder="Rechercher un client..."
                            class="client-search-input w-full rounded border p-2 focus:border-red-500 focus:ring-2 focus:ring-red-500"
                        />
                        <!-- Dropdown suggestions Clients -->
                        <div
                            v-if="showClientDropdown && filteredClients.length > 0"
                            class="client-dropdown absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-md border border-gray-300 bg-white shadow-lg"
                        >
                            <div
                                v-for="client in filteredClients"
                                :key="client.id"
                                @click="selectClient(client)"
                                class="cursor-pointer px-3 py-2 hover:bg-red-100"
                            >
                                <div class="font-semibold text-gray-900">{{ client.nom }}</div>
                                <div class="text-xs text-gray-500">{{ client.code }}</div>
                            </div>
                        </div>
                        <!-- Afficher le client sélectionné -->
                        <div v-if="filtre.client" class="mt-1 flex items-center justify-between rounded bg-red-50 px-2 py-1 text-xs">
                            <span class="text-rose-700">{{ getClientName(filtre.client) }}</span>
                            <button @click="clearClient" class="text-red-600 hover:text-slate-700">✕</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Message informatif en mode Créer -->
            <div v-if="isCreateMode" class="mb-4 rounded-lg border-l-4 border-red-500 bg-red-50 p-4">
                <div class="flex items-center">
                    <span class="mr-3 text-2xl">ℹ️</span>
                    <div>
                        <p class="font-semibold text-slate-700">Mode Création</p>
                        <p class="text-sm text-rose-700">Seules les sorties créées aujourd'hui sont affichées ci-dessous.</p>
                    </div>
                </div>
            </div>

            <!-- Tableau - Affiche seulement les sorties créées aujourd'hui en mode Créer -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white pb-44 shadow-sm" style="overflow-x: auto; overflow-y: visible">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th class="cursor-pointer p-3 text-left hover:bg-slate-100" @click="sortBy('numero')">
                                N° Bon
                                <span v-if="sortField === 'numero'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="cursor-pointer p-3 text-left hover:bg-slate-100" @click="sortBy('date_sortie')">
                                Date
                                <span v-if="sortField === 'date_sortie'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="cursor-pointer p-3 text-left hover:bg-slate-100" @click="sortBy('motif')">
                                Motif
                                <span v-if="sortField === 'motif'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="p-3 text-left">entrepôt</th>
                            <th class="p-3 text-left">Client</th>
                            <th class="p-3 text-left">Article</th>
                            <th class="cursor-pointer p-3 text-right hover:bg-slate-100" @click="sortBy('quantite')">
                                Quantité
                                <span v-if="sortField === 'quantite'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="cursor-pointer p-3 text-center hover:bg-slate-100" @click="sortBy('statut')">
                                Statut
                                <span v-if="sortField === 'statut'" class="ml-1">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="p-3 text-left">Créé par</th>
                            <th class="p-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template v-for="sortie in sortiesPagines" :key="sortie.id">
                            <!-- Ligne principale du bon -->
                            <tr class="relative cursor-pointer border-b border-slate-100 bg-white transition hover:bg-rose-50/40" @click="showDetails(sortie)">
                                <td class="p-3 font-bold text-rose-700">
                                    {{ sortie.numero }}
                                </td>
                                <td class="p-3 font-medium">
                                    {{ formatDate(sortie.date_sortie) }}
                                </td>
                                <td class="p-3 font-medium">
                                    <span :class="getMotifBadgeClass(sortie.motif)" class="rounded-full px-2 py-1 text-xs font-semibold">
                                        {{ sortie.motif }}
                                    </span>
                                </td>
                                <td class="p-3">
                                    <div v-if="sortie.motif === 'Approvisionnement' && sortie.entrepot_id && sortie.entrepot_destination">
                                        <div class="text-sm">
                                            <span class="font-semibold text-blue-600">Source:</span> {{ getAgenceLibelle(sortie.entrepot_id) }}
                                        </div>
                                        <div class="text-sm">
                                            <span class="font-semibold text-green-600">Dest:</span>
                                            {{ getAgenceLibelle(sortie.entrepot_destination) }}
                                        </div>
                                    </div>
                                    <div v-else-if="sortie.motif === 'Transfert' && sortie.entrepot_id && sortie.entrepot_destination">
                                        <div class="text-sm">
                                            <span class="font-semibold text-blue-600">Source:</span> {{ getAgenceLibelle(sortie.entrepot_id) }}
                                        </div>
                                        <div class="text-sm">
                                            <span class="font-semibold text-green-600">Dest:</span>
                                            {{ getAgenceLibelle(sortie.entrepot_destination) }}
                                        </div>
                                    </div>
                                    <div v-else>
                                        {{ sortie.entrepot?.libelle || '-' }}
                                    </div>
                                </td>
                                <td class="p-3">{{ sortie.client || '-' }}</td>
                                <td class="p-3 font-semibold">
                                    <span class="font-bold text-blue-600">{{ sortie.lignes?.length || 0 }}</span> article(s)
                                </td>
                                <td class="p-3 text-right font-semibold whitespace-nowrap text-green-600">
                                    {{ formatQuantite(calculerQuantiteTotale(sortie)) }} pcs
                                </td>
                                <td class="p-3 text-center">
                                    <div class="space-y-1">
                                        <span :class="getStatutBadgeClass(sortie.statut)" class="rounded-full px-2 py-1 text-xs font-semibold">
                                            {{ getStatutLabel(sortie.statut) }}
                                        </span>
                                        <!-- Afficher qui a validé ou rejeté sous le statut -->
                                        <div v-if="sortie.statut === 'validee'" class="text-xs text-green-600">
                                            Validé par {{ sortie.valideur?.name || 'N/A' }}
                                        </div>
                                        <div v-else-if="sortie.statut === 'rejetee'" class="text-xs text-red-600">
                                            Rejeté par {{ sortie.valideur?.name || 'N/A' }}
                                        </div>
                                    </div>
                                </td>
                                <td class="p-3">
                                    <span class="text-xs text-gray-700">{{ sortie.createur_utilisateur?.name || 'N/A' }}</span>
                                </td>
                                <td class="p-3 text-center" @click.stop>
                                    <details class="stock-exit-actions-menu group relative inline-block text-left">
                                        <summary
                                            class="flex h-9 w-9 cursor-pointer list-none items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 shadow-sm transition hover:border-red-300 hover:bg-red-50 hover:text-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
                                            :aria-label="`Actions du bon ${sortie.numero}`"
                                            title="Plus d'actions"
                                        >
                                            <EllipsisVertical class="h-5 w-5" aria-hidden="true" />
                                        </summary>
                                        <div
                                            class="absolute right-0 z-50 mt-2 w-52 overflow-hidden rounded-xl border border-gray-200 bg-white p-1.5 shadow-xl"
                                        >
                                            <template v-if="isActionMode && sortie.statut === 'en_attente'">
                                                <button
                                                    type="button"
                                                    class="action-menu-item text-green-700"
                                                    @click="
                                                        closeActionMenu($event);
                                                        validerSortie(sortie);
                                                    "
                                                >
                                                    <CircleCheck class="h-4 w-4" aria-hidden="true" />
                                                    Valider
                                                </button>
                                                <button
                                                    type="button"
                                                    class="action-menu-item text-rose-700"
                                                    @click="
                                                        closeActionMenu($event);
                                                        rejeterSortie(sortie);
                                                    "
                                                >
                                                    <CircleX class="h-4 w-4" aria-hidden="true" />
                                                    Rejeter
                                                </button>
                                                <button
                                                    type="button"
                                                    class="action-menu-item text-blue-700"
                                                    @click="
                                                        closeActionMenu($event);
                                                        editSortie(sortie);
                                                    "
                                                >
                                                    <Pencil class="h-4 w-4" aria-hidden="true" />
                                                    Modifier
                                                </button>
                                                <button
                                                    type="button"
                                                    class="action-menu-item text-rose-700"
                                                    @click="
                                                        closeActionMenu($event);
                                                        confirmDelete(sortie.id);
                                                    "
                                                >
                                                    <Trash2 class="h-4 w-4" aria-hidden="true" />
                                                    Supprimer
                                                </button>
                                                <div class="my-1 border-t border-gray-100"></div>
                                            </template>
                                            <button
                                                type="button"
                                                class="action-menu-item text-purple-700"
                                                @click="
                                                    closeActionMenu($event);
                                                    showDetails(sortie);
                                                "
                                            >
                                                <Eye class="h-4 w-4" aria-hidden="true" />
                                                Voir les détails
                                            </button>
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                <!-- Message si aucun résultat -->
                <div v-if="sortiesFiltres.length === 0" class="p-8 text-center text-gray-500">
                    <div class="mb-4 text-4xl">🔍</div>
                    <div class="mb-2 text-lg font-semibold">Aucun bon de sortie trouvé</div>
                    <div class="text-sm">Essayez de modifier vos critères de recherche</div>
                </div>
            </div>

            <!-- Pagination -->
            <div
                v-if="sortiesFiltres.length > 0"
                class="mt-4 flex flex-col items-center justify-between gap-3 rounded-lg border border-gray-200 bg-white px-4 py-3 shadow-sm sm:flex-row"
            >
                <div class="text-sm text-gray-600">Affichage de {{ debutAffichage }} à {{ finAffichage }} sur {{ meta.total }} sortie(s)</div>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        :disabled="pageCourante <= 1"
                        class="rounded border border-gray-300 bg-white px-3 py-1 text-sm text-gray-700 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-50"
                        @click="changerPage(pageCourante - 1)"
                    >
                        ← Précédent
                    </button>
                    <button
                        v-for="page in pagesVisibles"
                        :key="page"
                        type="button"
                        class="rounded border px-3 py-1 text-sm transition"
                        :class="
                            page === pageCourante
                                ? 'border-red-600 bg-red-600 text-white'
                                : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-100'
                        "
                        @click="changerPage(page)"
                    >
                        {{ page }}
                    </button>
                    <button
                        type="button"
                        :disabled="pageCourante >= totalPages"
                        class="rounded border border-gray-300 bg-white px-3 py-1 text-sm text-gray-700 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-50"
                        @click="changerPage(pageCourante + 1)"
                    >
                        Suivant →
                    </button>
                </div>
            </div>
        </template>

        <!-- Formulaire pleine page -->
        <DocumentFormLayout
            v-if="showAdd || editedSortie"
            :title="editedSortie ? 'Modifier la sortie de stock' : 'Nouvelle sortie de stock'"
            tone="rose"
        >
            <template #icon>
                <PackageMinus class="h-5 w-5" />
            </template>

            <template #actions>
                <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700 ring-1 ring-rose-100">
                    {{ editedSortie ? 'Modification' : 'Brouillon' }}
                </span>
                <span v-if="form.motif" :class="getMotifBadgeClass(form.motif)" class="rounded-full px-3 py-1 text-xs font-semibold">
                    {{ form.motif }}
                </span>
                <button
                    type="button"
                    @click="closeForm"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                >
                    <X class="h-4 w-4" />
                    Fermer
                </button>
            </template>

            <template #meta>
                <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5">
                        <Hash class="h-3.5 w-3.5 text-slate-400" />
                        {{ form.numero || 'N° non généré' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <Calendar class="h-3.5 w-3.5 text-slate-400" />
                        {{ form.date || 'Date non définie' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <ClipboardList class="h-3.5 w-3.5 text-slate-400" />
                        {{ form.motif || 'Motif non défini' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <Boxes class="h-3.5 w-3.5 text-slate-400" />
                        {{ lignesSortie.length }} article(s)
                    </span>
                </div>
            </template>

            <div v-if="form.motif" class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3">
                <Lightbulb class="mt-0.5 h-5 w-5 shrink-0 text-rose-500" />
                <div class="text-xs leading-5 text-rose-800">
                    <p class="font-semibold">Aide — {{ form.motif }}</p>
                    <p>{{ getMotifHelpText() }}</p>
                </div>
            </div>

            <form id="sortieForm" @submit.prevent="saveSortie" class="space-y-4">
                <div class="grid grid-cols-1 gap-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[10px] font-bold tracking-[0.14em] text-rose-600 uppercase">Informations générales</p>
                                <h3 class="mt-1 text-base font-semibold text-slate-900">Motif et localisation</h3>
                                <p class="mt-1 text-sm text-slate-500">N° bon, date, motif et agences selon le type de sortie.</p>
                            </div>
                            <button
                                type="button"
                                @click="ouvrirModal('informations')"
                                class="inline-flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-medium text-rose-700 transition hover:bg-rose-100"
                            >
                                <Pencil class="h-4 w-4" />
                                {{ form.motif ? 'Modifier' : 'Définir' }}
                            </button>
                        </div>
                        <dl class="mt-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-xs text-slate-500">N° bon <span class="text-rose-500">*</span></dt>
                                <dd :class="['font-medium', form.numero ? 'text-slate-900' : 'text-rose-600']">{{ form.numero || 'Obligatoire' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500">Date <span class="text-rose-500">*</span></dt>
                                <dd :class="['font-medium', form.date ? 'text-slate-900' : 'text-rose-600']">{{ form.date || 'Obligatoire' }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-xs text-slate-500">Agence <span class="text-rose-500">*</span></dt>
                                <dd :class="['font-medium', localisationResume ? 'text-slate-900' : 'text-rose-600']">
                                    {{ localisationResume || 'Obligatoire' }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[10px] font-bold tracking-[0.14em] text-emerald-600 uppercase">Articles à sortir</p>
                                <h3 class="mt-1 text-base font-semibold text-slate-900">Lignes de sortie</h3>
                                <p class="mt-1 text-sm text-slate-500">Ajoutez les articles et quantités à sortir du stock.</p>
                            </div>
                            <button
                                type="button"
                                @click="ouvrirModal('articles')"
                                class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-700 transition hover:bg-emerald-100"
                            >
                                <Pencil class="h-4 w-4" />
                                {{ lignesSortie.length ? 'Modifier' : 'Définir' }}
                            </button>
                        </div>
                        <div class="mt-4 space-y-2">
                            <div
                                v-if="lignesSortie.length === 0"
                                class="rounded-lg border border-rose-100 bg-rose-50 px-3 py-2 text-sm text-rose-600"
                            >
                                Aucun article sélectionné <span class="font-semibold">*</span>
                            </div>
                            <div
                                v-for="(l, i) in lignesSortie"
                                :key="i"
                                class="flex items-center justify-between gap-3 rounded-lg border border-slate-100 bg-slate-50 px-3 py-2 text-sm"
                            >
                                <span class="min-w-0 truncate font-medium text-slate-900">{{ l.article_nom || 'Article' }}</span>
                                <span class="shrink-0 text-slate-600">
                                    {{ displayNumber(l.quantite_saisie ?? l.quantite) }}
                                    {{ l.type_saisie === 'pack' ? (l.conditionnement || l.conditionnement_libelle || 'pack') : (l.type_saisie === 'sous_pack' ? (l.conditionnement || l.conditionnement_libelle || 'sous-pack') : (l.conditionnement_libelle || l.conditionnement || 'unité')) }}
                                    <span v-if="l.type_saisie === 'pack' || l.type_saisie === 'sous_pack'" class="text-slate-400">
                                        ({{ formatQuantite(l.quantite) }} {{ l.conditionnement_libelle || 'unité' }})
                                    </span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[10px] font-bold tracking-[0.14em] text-amber-600 uppercase">Motif</p>
                                <h3 class="mt-1 text-base font-semibold text-slate-900">Détails du motif</h3>
                                <p class="mt-1 text-sm text-slate-500">Motif de sortie et informations complémentaires.</p>
                            </div>
                            <button
                                type="button"
                                @click="ouvrirModal('informations')"
                                class="inline-flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-medium text-amber-700 transition hover:bg-amber-100"
                            >
                                <Pencil class="h-4 w-4" />
                                {{ form.motif ? 'Modifier' : 'Définir' }}
                            </button>
                        </div>

                        <div class="mt-4">
                            <p class="text-xs text-slate-500">Motif <span class="text-rose-500">*</span></p>
                            <p :class="['mt-1 text-sm font-semibold', form.motif ? 'text-slate-900' : 'text-rose-600']">
                                {{ form.motif || 'Obligatoire' }}
                            </p>
                        </div>

                        <dl v-if="form.motif" class="mt-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                            <div v-if="form.motif === 'Perte'" class="sm:col-span-2">
                                <dt class="text-xs text-slate-500">Précision de la perte</dt>
                                <dd class="mt-1 font-medium text-slate-900 whitespace-pre-line">{{ form.commentaire_perte || '—' }}</dd>
                            </div>

                            <template v-if="form.motif === 'Correction' || form.motif === 'Dépréciation'">
                                <div>
                                    <dt class="text-xs text-slate-500">Type</dt>
                                    <dd class="mt-1 font-medium text-slate-900">{{ form.type_correction || '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-slate-500">Responsable</dt>
                                    <dd class="mt-1 font-medium text-slate-900">{{ form.responsable_correction || '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-slate-500">Date de constat</dt>
                                    <dd class="mt-1 font-medium text-slate-900">{{ form.date_constat || '—' }}</dd>
                                </div>
                                <div class="sm:col-span-2">
                                    <dt class="text-xs text-slate-500">Commentaire</dt>
                                    <dd class="mt-1 font-medium text-slate-900 whitespace-pre-line">{{ form.commentaire_correction || '—' }}</dd>
                                </div>
                            </template>

                            <template v-if="form.motif === 'Retour fournisseur'">
                                <div>
                                    <dt class="text-xs text-slate-500">Fournisseur</dt>
                                    <dd class="mt-1 font-medium text-slate-900">{{ form.fournisseur || '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-slate-500">N° Bon de retour</dt>
                                    <dd class="mt-1 font-medium text-slate-900">{{ form.numero_bon_retour || '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-slate-500">Motif du retour</dt>
                                    <dd class="mt-1 font-medium text-slate-900">{{ form.motif_retour_fournisseur || '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-slate-500">État du produit</dt>
                                    <dd class="mt-1 font-medium text-slate-900">{{ form.etat_produit || '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-slate-500">Date de constat</dt>
                                    <dd class="mt-1 font-medium text-slate-900">{{ form.date_constat || '—' }}</dd>
                                </div>
                            </template>

                            <template v-if="form.motif === 'Transfert'">
                                <div>
                                    <dt class="text-xs text-slate-500">Motif du transfert</dt>
                                    <dd class="mt-1 font-medium text-slate-900">{{ form.motif_transfert || '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-slate-500">Responsable</dt>
                                    <dd class="mt-1 font-medium text-slate-900">{{ form.responsable_transfert || '—' }}</dd>
                                </div>
                            </template>

                            <template v-if="form.motif === 'Approvisionnement'">
                                <div>
                                    <dt class="text-xs text-slate-500">Type d’approvisionnement</dt>
                                    <dd class="mt-1 font-medium text-slate-900">{{ form.type_approvisionnement || '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-slate-500">Responsable</dt>
                                    <dd class="mt-1 font-medium text-slate-900">{{ form.responsable_approvisionnement || '—' }}</dd>
                                </div>
                                <div class="sm:col-span-2">
                                    <dt class="text-xs text-slate-500">Justification</dt>
                                    <dd class="mt-1 font-medium text-slate-900 whitespace-pre-line">{{ form.justification_approvisionnement || '—' }}</dd>
                                </div>
                            </template>

                            <template v-if="form.motif === 'Sortie pour usage interne'">
                                <div>
                                    <dt class="text-xs text-slate-500">Service demandeur</dt>
                                    <dd class="mt-1 font-medium text-slate-900">{{ form.service_demandeur || '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-slate-500">Responsable</dt>
                                    <dd class="mt-1 font-medium text-slate-900">{{ form.responsable_service || '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-slate-500">Type d’usage</dt>
                                    <dd class="mt-1 font-medium text-slate-900">{{ form.type_usage || '—' }}</dd>
                                </div>
                                <div class="sm:col-span-2">
                                    <dt class="text-xs text-slate-500">Justification</dt>
                                    <dd class="mt-1 font-medium text-slate-900 whitespace-pre-line">{{ form.justification || '—' }}</dd>
                                </div>
                            </template>
                        </dl>
                    </div>
                </div>

                <div
                    v-if="activeModal === 'informations'"
                    class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/65 p-2 backdrop-blur-md sm:p-4"
                    role="dialog"
                    aria-modal="true"
                    @click.self="fermerModal"
                >
                    <div class="flex max-h-[92vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-white/40">
                        <div
                            class="flex shrink-0 items-center justify-between gap-4 border-b border-rose-100 bg-gradient-to-r from-rose-50 via-white to-slate-50 px-4 py-3 sm:px-5"
                        >
                            <div>
                                <p class="text-[10px] font-bold tracking-[0.14em] text-rose-600 uppercase">Informations générales</p>
                                <h2 class="mt-0.5 text-base font-bold text-slate-900 sm:text-lg">Renseigner les informations de sortie</h2>
                            </div>
                            <button
                                type="button"
                                @click="fermerModal"
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-white hover:text-slate-700"
                                aria-label="Fermer"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>
                        <div class="space-y-4 overflow-y-auto bg-slate-50/80 p-3 sm:p-4">
                            <FormSection title="Informations générales" tone="rose" step="1" overflow-visible>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">N° Bon</label>
                                        <input
                                            v-model="form.numero"
                                            readonly
                                            class="w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 font-mono text-sm text-slate-600"
                                        />
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700"
                                            >Date de sortie <span class="text-rose-500">*</span></label
                                        >
                                        <input
                                            type="date"
                                            v-model="form.date"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                        />
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700"
                                            >Motif <span class="text-rose-500">*</span></label
                                        >
                                        <select
                                            v-model="form.motif"
                                            @change="onMotifChange"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                        >
                                            <option disabled value="">Choisir un motif</option>
                                            <option v-if="form.motif && !motifsDisponibles.includes(form.motif)" :value="form.motif">
                                                {{ form.motif }} (ancien)
                                            </option>
                                            <optgroup label="Mouvements internes">
                                                <option value="Transfert">Transfert interne</option>
                                                <option value="Approvisionnement">Approvisionnement interne</option>
                                                <option value="Sortie pour usage interne">Sortie pour usage interne</option>
                                            </optgroup>
                                            <optgroup label="Ajustements et écarts">
                                                <option value="Correction">Correction d’inventaire / Comptage</option>
                                                <option value="Perte">Perte / Casse / Avarie</option>
                                                <option value="Dépréciation">Dépréciation</option>
                                                <option value="Péremption">Péremption / Produit expiré</option>
                                                <option value="Mise au rebut">Mise au rebut / Destruction</option>
                                            </optgroup>
                                            <optgroup label="Autres sorties">
                                                <option value="Retour fournisseur">Retour fournisseur</option>
                                                <option value="Don">Don</option>
                                                <option value="Autre">Autre</option>
                                            </optgroup>
                                        </select>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection v-if="form.motif" title="Localisation" tone="indigo" step="2" overflow-visible>
                                <div v-if="form.motif === 'Transfert'">
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div class="agence-source-container">
                                            <label class="mb-1 block text-xs font-medium text-slate-700">
                                                Agence source <span class="text-rose-500">*</span>
                                            </label>
                                            <div class="relative">
                                                <input
                                                    v-model="agenceSourceSearch"
                                                    @input="filterAgencesSource"
                                                    @focus="
                                                        showAgenceSourceDropdown = true;
                                                        filterAgencesSource();
                                                    "
                                                    @blur="handleBlurAgenceSource"
                                                    placeholder="Rechercher l’agence source…"
                                                    required
                                                    class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-9 pl-3.5 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                                />
                                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                                    <Search class="h-4 w-4 text-slate-400" />
                                                </div>

                                                <div
                                                    v-if="showAgenceSourceDropdown && filteredAgencesSource.length > 0"
                                                    class="absolute bottom-full z-50 mb-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl"
                                                >
                                                    <div
                                                        v-for="agence in filteredAgencesSource"
                                                        :key="agence.id"
                                                        @mousedown="selectAgenceSource(agence)"
                                                        class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-rose-50"
                                                    >
                                                        <div class="text-sm font-medium text-slate-900">{{ agence.libelle }}</div>
                                                        <div class="text-xs text-slate-500">
                                                            {{ agence.identifiant || 'N/A' }} • {{ agence.type_agence || 'Type inconnu' }}
                                                        </div>
                                                    </div>
                                                </div>

                                                <div v-if="selectedAgenceSource" class="absolute inset-y-0 right-9 flex items-center">
                                                    <button
                                                        @click="clearAgenceSource"
                                                        type="button"
                                                        class="rounded-full p-1 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700"
                                                    >
                                                        <X class="h-3.5 w-3.5" />
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="agence-destination-container">
                                            <label class="mb-1 block text-xs font-medium text-slate-700">
                                                Agence de destination <span class="text-rose-500">*</span>
                                            </label>
                                            <div class="relative">
                                                <input
                                                    v-model="agenceDestinationSearch"
                                                    @input="filterAgencesDestination"
                                                    @focus="
                                                        showAgenceDestinationDropdown = true;
                                                        filterAgencesDestination();
                                                    "
                                                    @blur="handleBlurAgenceDestination"
                                                    placeholder="Rechercher l’agence de destination…"
                                                    required
                                                    class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-9 pl-3.5 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                                />
                                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                                    <Search class="h-4 w-4 text-slate-400" />
                                                </div>

                                                <div
                                                    v-if="showAgenceDestinationDropdown && filteredAgencesDestination.length > 0"
                                                    class="absolute bottom-full z-50 mb-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl"
                                                >
                                                    <div
                                                        v-for="agence in filteredAgencesDestination"
                                                        :key="agence.id"
                                                        @mousedown="selectAgenceDestination(agence)"
                                                        class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-rose-50"
                                                    >
                                                        <div class="text-sm font-medium text-slate-900">{{ agence.libelle }}</div>
                                                        <div class="text-xs text-slate-500">
                                                            {{ agence.identifiant || 'N/A' }} • {{ agence.type_agence || 'Type inconnu' }}
                                                        </div>
                                                    </div>
                                                </div>

                                                <div v-if="selectedAgenceDestination" class="absolute inset-y-0 right-9 flex items-center">
                                                    <button
                                                        @click="clearAgenceDestination"
                                                        type="button"
                                                        class="rounded-full p-1 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700"
                                                    >
                                                        <X class="h-3.5 w-3.5" />
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <div>
                                            <label class="mb-1 block text-xs font-medium text-slate-700">
                                                Responsable <span class="text-rose-500">*</span>
                                            </label>
                                            <input
                                                v-model="form.responsable_transfert"
                                                type="text"
                                                placeholder="Nom du responsable"
                                                required
                                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                            />
                                            <p class="mt-1 text-xs text-slate-500">Valeur actuelle : {{ form.responsable_transfert || 'vide' }}</p>
                                        </div>

                                        <div>
                                            <label class="mb-1 block text-xs font-medium text-slate-700">
                                                Date de transfert <span class="text-rose-500">*</span>
                                            </label>
                                            <input
                                                v-model="form.date_transfert"
                                                type="date"
                                                required
                                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                            />
                                        </div>

                                        <div class="sm:col-span-2">
                                            <label class="mb-1 block text-xs font-medium text-slate-700">
                                                Motif du transfert <span class="text-rose-500">*</span>
                                            </label>
                                            <select
                                                v-model="form.motif_transfert"
                                                required
                                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                            >
                                                <option disabled value="">Choisir le motif</option>
                                                <option value="Réapprovisionnement">Réapprovisionnement</option>
                                                <option value="Équilibrage des stocks">Équilibrage des stocks</option>
                                                <option value="Fermeture d'agence">Fermeture d'agence</option>
                                                <option value="Optimisation logistique">Optimisation logistique</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    v-else-if="
                                        [
                                            'Correction',
                                            'Perte',
                                            'Dépréciation',
                                            'Péremption',
                                            'Mise au rebut',
                                            'Don',
                                            'Autre',
                                            'Retour fournisseur',
                                            'Erreur de Comptage',
                                        ].includes(form.motif)
                                    "
                                    class="entrepot-container"
                                >
                                    <label class="mb-1 block text-xs font-medium text-slate-700"> Agence <span class="text-rose-500">*</span> </label>
                                    <div class="relative">
                                        <input
                                            v-model="entrepotSearch"
                                            @input="filterEntrepots"
                                            @focus="
                                                showEntrepotDropdown = true;
                                                filterEntrepots();
                                            "
                                            @blur="handleBlurEntrepot"
                                            @keydown="handleEntrepotKeydown"
                                            placeholder="Tapez pour rechercher une agence, magasin, dépôt ou entrepôt…"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-9 pl-3.5 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                        />
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                            <Search class="h-4 w-4 text-slate-400" />
                                        </div>

                                        <div
                                            v-if="showEntrepotDropdown && filteredEntrepots.length > 0"
                                            class="absolute bottom-full z-50 mb-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl"
                                        >
                                            <div
                                                v-for="agence in filteredEntrepots"
                                                :key="agence.id"
                                                @mousedown="
                                                    selectEntrepot(agence);
                                                    onEntrepotChange();
                                                "
                                                class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-rose-50"
                                            >
                                                <div class="text-sm font-medium text-slate-900">{{ agence.libelle }}</div>
                                                <div class="flex items-center gap-2 text-xs text-slate-500">
                                                    <span>{{ agence.identifiant || agence.code || 'N/A' }}</span>
                                                    <span
                                                        v-if="agence.type_agence || agence.type"
                                                        class="rounded bg-slate-100 px-2 py-0.5 text-slate-600"
                                                    >
                                                        {{
                                                            (agence.type_agence || agence.type) === 'agence'
                                                                ? 'Agence'
                                                                : (agence.type_agence || agence.type) === 'magasin'
                                                                  ? 'Magasin'
                                                                  : (agence.type_agence || agence.type) === 'depot' ||
                                                                      (agence.type_agence || agence.type) === 'depot_principale'
                                                                    ? 'Dépôt'
                                                                    : (agence.type_agence || agence.type) === 'entrepot'
                                                                      ? 'Entrepôt'
                                                                      : agence.type_agence || agence.type
                                                        }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div
                                            v-if="showEntrepotDropdown && filteredEntrepots.length === 0 && entrepotSearch.length > 0"
                                            class="absolute bottom-full z-50 mb-1 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-500 shadow-xl"
                                        >
                                            Aucune agence trouvée pour « {{ entrepotSearch }} »
                                        </div>

                                        <div v-if="selectedEntrepot" class="absolute inset-y-0 right-9 flex items-center">
                                            <button
                                                @click="clearEntrepot"
                                                type="button"
                                                class="rounded-full p-1 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700"
                                            >
                                                <X class="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div v-else-if="form.motif === 'Sortie pour usage interne'" class="entrepot-container">
                                    <label class="mb-1 block text-xs font-medium text-slate-700"> Agence <span class="text-rose-500">*</span> </label>
                                    <div class="relative">
                                        <input
                                            v-model="entrepotSearch"
                                            @input="filterEntrepots"
                                            @focus="
                                                showEntrepotDropdown = true;
                                                filterEntrepots();
                                            "
                                            @blur="handleBlurEntrepot"
                                            @keydown="handleEntrepotKeydown"
                                            placeholder="Tapez pour rechercher une agence, magasin, dépôt ou entrepôt…"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-9 pl-3.5 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                        />
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                            <Search class="h-4 w-4 text-slate-400" />
                                        </div>

                                        <div
                                            v-if="showEntrepotDropdown && filteredEntrepots.length > 0"
                                            class="absolute bottom-full z-50 mb-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl"
                                        >
                                            <div
                                                v-for="agence in filteredEntrepots"
                                                :key="agence.id"
                                                @mousedown="
                                                    selectEntrepot(agence);
                                                    onEntrepotChange();
                                                "
                                                class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-rose-50"
                                            >
                                                <div class="text-sm font-medium text-slate-900">{{ agence.libelle }}</div>
                                                <div class="flex items-center gap-2 text-xs text-slate-500">
                                                    <span>{{ agence.identifiant || agence.code || 'N/A' }}</span>
                                                    <span
                                                        v-if="agence.type_agence || agence.type"
                                                        class="rounded bg-slate-100 px-2 py-0.5 text-slate-600"
                                                    >
                                                        {{
                                                            (agence.type_agence || agence.type) === 'agence'
                                                                ? 'Agence'
                                                                : (agence.type_agence || agence.type) === 'magasin'
                                                                  ? 'Magasin'
                                                                  : (agence.type_agence || agence.type) === 'depot' ||
                                                                      (agence.type_agence || agence.type) === 'depot_principale'
                                                                    ? 'Dépôt'
                                                                    : (agence.type_agence || agence.type) === 'entrepot'
                                                                      ? 'Entrepôt'
                                                                      : agence.type_agence || agence.type
                                                        }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div
                                            v-if="showEntrepotDropdown && filteredEntrepots.length === 0 && entrepotSearch.length > 0"
                                            class="absolute bottom-full z-50 mb-1 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-500 shadow-xl"
                                        >
                                            Aucune agence trouvée pour « {{ entrepotSearch }} »
                                        </div>

                                        <div v-if="selectedEntrepot" class="absolute inset-y-0 right-9 flex items-center">
                                            <button
                                                @click="clearEntrepot"
                                                type="button"
                                                class="rounded-full p-1 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700"
                                            >
                                                <X class="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div v-else-if="form.motif === 'Approvisionnement'">
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div class="agence-source-container">
                                            <label class="mb-1 block text-xs font-medium text-slate-700">
                                                Dépôt d’origine <span class="text-rose-500">*</span>
                                            </label>
                                            <div class="relative">
                                                <input
                                                    v-model="agenceSourceSearch"
                                                    @input="filterAgencesSource"
                                                    @focus="
                                                        showAgenceSourceDropdown = true;
                                                        filterAgencesSource();
                                                    "
                                                    @blur="handleBlurAgenceSource"
                                                    placeholder="Rechercher le dépôt d’origine…"
                                                    required
                                                    class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-9 pl-3.5 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                                />
                                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                                    <Search class="h-4 w-4 text-slate-400" />
                                                </div>

                                                <div
                                                    v-if="showAgenceSourceDropdown && filteredAgencesSource.length > 0"
                                                    class="absolute bottom-full z-50 mb-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl"
                                                >
                                                    <div
                                                        v-for="agence in filteredAgencesSource"
                                                        :key="agence.id"
                                                        @mousedown="selectAgenceSource(agence)"
                                                        class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-rose-50"
                                                    >
                                                        <div class="text-sm font-medium text-slate-900">{{ agence.libelle }}</div>
                                                        <div class="text-xs text-slate-500">
                                                            {{ agence.identifiant || 'N/A' }} • {{ agence.type_agence || 'Type inconnu' }}
                                                        </div>
                                                    </div>
                                                </div>

                                                <div v-if="selectedAgenceSource" class="absolute inset-y-0 right-9 flex items-center">
                                                    <button
                                                        @click="clearAgenceSource"
                                                        type="button"
                                                        class="rounded-full p-1 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700"
                                                    >
                                                        <X class="h-3.5 w-3.5" />
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="agence-destination-container">
                                            <label class="mb-1 block text-xs font-medium text-slate-700">
                                                Agence de destination <span class="text-rose-500">*</span>
                                            </label>
                                            <div class="relative">
                                                <input
                                                    v-model="agenceDestinationSearch"
                                                    @input="filterAgencesDestination"
                                                    @focus="
                                                        showAgenceDestinationDropdown = true;
                                                        filterAgencesDestination();
                                                    "
                                                    @blur="handleBlurAgenceDestination"
                                                    placeholder="Rechercher l’agence de destination…"
                                                    required
                                                    class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-9 pl-3.5 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                                />
                                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                                    <Search class="h-4 w-4 text-slate-400" />
                                                </div>

                                                <div
                                                    v-if="showAgenceDestinationDropdown && filteredAgencesDestination.length > 0"
                                                    class="absolute bottom-full z-50 mb-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl"
                                                >
                                                    <div
                                                        v-for="agence in filteredAgencesDestination"
                                                        :key="agence.id"
                                                        @mousedown="selectAgenceDestination(agence)"
                                                        class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-rose-50"
                                                    >
                                                        <div class="text-sm font-medium text-slate-900">{{ agence.libelle }}</div>
                                                        <div class="text-xs text-slate-500">
                                                            {{ agence.identifiant || 'N/A' }} • {{ agence.type_agence || 'Type inconnu' }}
                                                        </div>
                                                    </div>
                                                </div>

                                                <div v-if="selectedAgenceDestination" class="absolute inset-y-0 right-9 flex items-center">
                                                    <button
                                                        @click="clearAgenceDestination"
                                                        type="button"
                                                        class="rounded-full p-1 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700"
                                                    >
                                                        <X class="h-3.5 w-3.5" />
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div v-else class="entrepot-container max-w-xl">
                                    <label class="mb-1 block text-xs font-medium text-slate-700">Entrepôt <span class="text-rose-500">*</span></label>
                                    <div class="relative">
                                        <input
                                            v-model="entrepotSearch"
                                            @input="filterEntrepots"
                                            @focus="
                                                showEntrepotDropdown = true;
                                                filterEntrepots();
                                            "
                                            @blur="handleBlurEntrepot"
                                            placeholder="Rechercher un entrepôt…"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-9 pl-3.5 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                        />
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                            <Search class="h-4 w-4 text-slate-400" />
                                        </div>

                                        <div
                                            v-if="showEntrepotDropdown && filteredEntrepots.length > 0"
                                            class="absolute bottom-full z-50 mb-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl"
                                        >
                                            <div
                                                v-for="agence in filteredEntrepots"
                                                :key="agence.id"
                                                @mousedown="
                                                    selectEntrepot(agence);
                                                    onEntrepotChange();
                                                "
                                                class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-rose-50"
                                            >
                                                <div class="text-sm font-medium text-slate-900">{{ agence.libelle }}</div>
                                                <div class="flex items-center gap-2 text-xs text-slate-500">
                                                    <span>{{ agence.identifiant || agence.code || 'N/A' }}</span>
                                                    <span
                                                        v-if="agence.type_agence || agence.type"
                                                        class="rounded bg-slate-100 px-2 py-0.5 text-slate-600"
                                                    >
                                                        {{
                                                            (agence.type_agence || agence.type) === 'agence'
                                                                ? 'Agence'
                                                                : (agence.type_agence || agence.type) === 'magasin'
                                                                  ? 'Magasin'
                                                                  : (agence.type_agence || agence.type) === 'depot' ||
                                                                      (agence.type_agence || agence.type) === 'depot_principale'
                                                                    ? 'Dépôt'
                                                                    : (agence.type_agence || agence.type) === 'entrepot'
                                                                      ? 'Entrepôt'
                                                                      : agence.type_agence || agence.type
                                                        }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div
                                            v-if="showEntrepotDropdown && filteredEntrepots.length === 0 && entrepotSearch.length > 0"
                                            class="absolute bottom-full z-50 mb-1 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-500 shadow-xl"
                                        >
                                            Aucune agence trouvée pour « {{ entrepotSearch }} »
                                        </div>

                                        <div v-if="selectedEntrepot" class="absolute inset-y-0 right-9 flex items-center">
                                            <button
                                                @click="clearEntrepot"
                                                type="button"
                                                class="rounded-full p-1 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700"
                                            >
                                                <X class="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection v-if="form.motif === 'Correction' || form.motif === 'Dépréciation'" :title="form.motif === 'Dépréciation' ? 'Détails de la dépréciation' : 'Détails de la correction'" tone="amber" step="3" overflow-visible>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Type <span class="text-rose-500">*</span>
                                        </label>
                                        <select v-model="form.type_correction" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none">
                                            <option disabled value="">Choisir le type</option>
                                            <option value="Erreur de saisie">Erreur de saisie</option>
                                            <option value="Écart d'inventaire">Écart d’inventaire / Comptage</option>
                                            <option value="Article défectueux">Article défectueux</option>
                                            <option value="Périmé">Périmé</option>
                                            <option value="Volé">Volé / Manquant</option>
                                            <option value="Casse">Casse / Avarie</option>
                                            <option value="Dépréciation">Dépréciation</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">Responsable <span class="text-rose-500">*</span></label>
                                        <input v-model="form.responsable_correction" type="text" placeholder="Nom du responsable" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none" />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">Date de constat <span class="text-rose-500">*</span></label>
                                        <input v-model="form.date_constat" type="date" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none" />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1 block text-xs font-medium text-slate-700">Commentaire / précision <span class="text-rose-500">*</span></label>
                                        <textarea v-model="form.commentaire_correction" placeholder="Décrivez la correction / dépréciation…" rows="3" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"></textarea>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection v-if="form.motif === 'Retour fournisseur'" title="Détails du retour fournisseur" tone="amber" step="3" overflow-visible>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">Fournisseur <span class="text-rose-500">*</span></label>
                                        <input v-model="form.fournisseur" type="text" placeholder="Nom du fournisseur" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none" />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">N° Bon de retour <span class="text-rose-500">*</span></label>
                                        <input v-model="form.numero_bon_retour" type="text" placeholder="Numéro du bon de retour" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none" />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">Motif du retour <span class="text-rose-500">*</span></label>
                                        <input v-model="form.motif_retour_fournisseur" type="text" placeholder="Motif du retour" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none" />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">État du produit <span class="text-rose-500">*</span></label>
                                        <input v-model="form.etat_produit" type="text" placeholder="Ex: défectueux, non conforme..." required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none" />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">Date de constat <span class="text-rose-500">*</span></label>
                                        <input v-model="form.date_constat" type="date" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none" />
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection v-if="form.motif === 'Perte'" title="Détails de la perte" tone="amber" step="3" overflow-visible>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-700">
                                        Précision de la perte <span class="text-rose-500">*</span>
                                    </label>
                                    <textarea
                                        v-model="form.commentaire_perte"
                                        placeholder="Précisez la nature et les circonstances de la perte (casse, avarie, vol, etc.)…"
                                        rows="3"
                                        required
                                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                    ></textarea>
                                </div>
                            </FormSection>
                        </div>
                        <div class="flex shrink-0 flex-wrap justify-end gap-3 border-t border-slate-200 bg-white px-4 py-3 sm:px-5">
                            <button
                                type="button"
                                @click="fermerModal"
                                class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                            >
                                Fermer
                            </button>
                            <button
                                type="button"
                                @click="fermerModal"
                                class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700"
                            >
                                <CircleCheck class="h-4 w-4" />Valider
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    v-if="activeModal === 'articles'"
                    class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/65 p-2 backdrop-blur-md sm:p-4"
                    role="dialog"
                    aria-modal="true"
                    @click.self="fermerModal"
                >
                    <div class="flex max-h-[92vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-white/40">
                        <div
                            class="flex shrink-0 items-center justify-between gap-4 border-b border-emerald-100 bg-gradient-to-r from-emerald-50 via-white to-slate-50 px-4 py-3 sm:px-5"
                        >
                            <div>
                                <p class="text-[10px] font-bold tracking-[0.14em] text-emerald-600 uppercase">Articles à sortir</p>
                                <h2 class="mt-0.5 text-base font-bold text-slate-900 sm:text-lg">Composer les lignes de sortie</h2>
                            </div>
                            <button
                                type="button"
                                @click="fermerModal"
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-white hover:text-slate-700"
                                aria-label="Fermer"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>
                        <div class="overflow-visible bg-slate-50/80 p-3 sm:p-4">
                            <FormSection title="Articles à sortir" tone="emerald" step="2" overflow-visible>
                                <template #actions>
                                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-100">
                                        {{ lignesSortie.length }} article{{ lignesSortie.length > 1 ? 's' : '' }}
                                    </span>
                                </template>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_170px_130px]">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700"
                                            >Article <span class="text-rose-500">*</span></label
                                        >
                                        <div class="relative">
                                            <input
                                                v-model="articleSearch"
                                                @input="filterArticles"
                                                @focus="
                                                    ensureArticlesEtCategoriesLoaded();
                                                    showArticleDropdown = true;
                                                "
                                                @blur="handleBlur"
                                                placeholder="Rechercher un article…"
                                                class="article-search-input w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-9 pl-9 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                            />
                                            <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />

                                            <div
                                                v-if="showArticleDropdown && filteredArticles.length > 0"
                                                class="article-dropdown absolute top-full z-[200] mt-1 max-h-72 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl"
                                            >
                                                <div v-if="selectedEntrepot || selectedAgenceSource" class="sticky top-0 z-10 border-b border-emerald-100 bg-emerald-50/95 px-3.5 py-2 text-[11px] font-medium text-emerald-700 backdrop-blur">
                                                    Stock affiché pour : {{ (selectedEntrepot || selectedAgenceSource)?.libelle || 'agence sélectionnée' }}
                                                </div>
                                                <div
                                                    v-for="article in filteredArticles"
                                                    :key="article.id"
                                                    @mousedown="selectArticle(article)"
                                                    class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-emerald-50"
                                                >
                                                    <div class="flex items-start justify-between gap-3">
                                                        <div class="min-w-0">
                                                            <div class="truncate text-sm font-medium text-slate-900">{{ article.nom }}</div>
                                                            <div class="text-xs text-slate-500">
                                                                {{ article.categorie?.libelle || article.categorie?.nom || 'Sans catégorie' }} •
                                                                {{ article.unite || 'unité' }}
                                                            </div>
                                                        </div>
                                                        <div class="shrink-0 text-right">
                                                            <div
                                                                v-if="article.stock_disponible !== undefined && article.stock_disponible !== null"
                                                                class="inline-flex flex-col items-end gap-0.5"
                                                            >
                                                                <span
                                                                    class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                                                    :class="Number(article.stock_disponible) > 0 ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-rose-50 text-rose-700 ring-1 ring-rose-200'"
                                                                >
                                                                    Stock: {{ displayNumber(article.stock_disponible) }} {{ conditionnementArticle(article)?.libelle || article.unite || 'pièce(s)' }}
                                                                </span>
                                                                <span
                                                                    v-if="Number(conditionnementArticle(article)?.multiplicateur || 1) > 1"
                                                                    class="text-[10px] font-medium text-slate-500"
                                                                >
                                                                    {{ stockConditionnementLabel(article) }}
                                                                </span>
                                                            </div>
                                                            <span v-else class="text-[11px] text-slate-400">Stock: —</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div v-if="selectedArticle" class="absolute inset-y-0 right-9 flex items-center">
                                                <button
                                                    @click="clearSelectedArticle"
                                                    class="rounded-full p-1 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700"
                                                >
                                                    <X class="h-3.5 w-3.5" />
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700"
                                            >Type de saisie <span class="text-rose-500">*</span></label
                                        >
                                        <select
                                            v-model="typeSaisie"
                                            @change="changerTypeSaisie"
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                        >
                                            <option value="piece">
                                                {{
                                                    conditionnementSelectionne.sousConditionnement?.libelle ||
                                                    conditionnementSelectionne.sousConditionnement?.conditionnement ||
                                                    (conditionnementSelectionne.multiplicateur > 1
                                                        ? 'Unité'
                                                        : conditionnementSelectionne.libelle || 'Pièce')
                                                }}
                                            </option>
                                            <option
                                                v-if="
                                                    conditionnementSelectionne.sousConditionnement &&
                                                    Number(conditionnementSelectionne.sousConditionnement.multiplicateur) > 1
                                                "
                                                value="sous_pack"
                                            >
                                                {{
                                                    conditionnementSelectionne.sousConditionnement.conditionnement ||
                                                    conditionnementSelectionne.sousConditionnement.libelle
                                                }}
                                            </option>
                                            <option value="pack">
                                                {{ conditionnementSelectionne.conditionnement || conditionnementSelectionne.libelle || 'Pack' }}
                                            </option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700"
                                            >Quantité <span class="text-rose-500">*</span></label
                                        >
                                        <input
                                            v-model="form.quantite"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            :max="stockActuel"
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                            @input="validateQuantite"
                                        />
                                    </div>
                                </div>

                                <div
                                    v-if="form.article_id && (stockActuel > 0 || form.quantite)"
                                    class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-xs xl:flex-nowrap"
                                >
                                    <div v-if="stockActuel > 0" class="text-slate-600">
                                        <span class="font-medium text-slate-700">Stock disponible :</span>
                                        <span
                                            v-if="Number(conditionnementSelectionne.multiplicateur) > 1"
                                            class="ml-1 font-semibold text-emerald-700"
                                        >
                                            {{ Math.floor(Number(stockActuel) / Number(conditionnementSelectionne.multiplicateur)) }}
                                            {{ conditionnementSelectionne.conditionnement }}
                                            <template v-if="Number(stockActuel) % Number(conditionnementSelectionne.multiplicateur) !== 0">
                                                +
                                                {{
                                                    trimDecimalZeros(
                                                        (Number(stockActuel) % Number(conditionnementSelectionne.multiplicateur)).toFixed(2),
                                                    )
                                                }}
                                                {{ conditionnementSelectionne.libelle }}
                                            </template>
                                            <span class="font-medium text-slate-500"
                                                >(Total : {{ displayNumber(stockActuel) }} {{ conditionnementSelectionne.libelle }})</span
                                            >
                                        </span>
                                        <span v-else class="ml-1 font-semibold text-emerald-700">
                                            {{ displayNumber(stockActuel) }} {{ conditionnementSelectionne.libelle || 'pièce(s)' }}
                                        </span>
                                    </div>

                                    <div v-if="form.quantite && Number(form.quantite) > 0" class="font-semibold text-indigo-700">
                                        {{ displayNumber(form.quantite) }}
                                        {{
                                            typeSaisie === 'pack'
                                                ? conditionnementSelectionne.conditionnement
                                                : typeSaisie === 'sous_pack'
                                                  ? conditionnementSelectionne.sousConditionnement?.conditionnement
                                                  : conditionnementSelectionne.libelle || 'pièce(s)'
                                        }}
                                        <template v-if="typeSaisie === 'pack' && form.multiplicateur">
                                            × {{ displayNumber(conditionnementSelectionne.multiplicateur) }}
                                            {{ conditionnementSelectionne.libelle }} — total : {{ trimDecimalZeros(quantiteEnPieces.toFixed(2)) }}
                                            {{ conditionnementSelectionne.libelle }}
                                        </template>
                                        <template v-else-if="typeSaisie === 'sous_pack' && form.multiplicateur">
                                            ×
                                            {{ displayNumber(conditionnementSelectionne.sousConditionnement?.multiplicateur || form.multiplicateur) }}
                                            {{ conditionnementSelectionne.sousConditionnement?.libelle || conditionnementSelectionne.libelle }} —
                                            total : {{ trimDecimalZeros(quantiteEnPieces.toFixed(2)) }}
                                            {{ conditionnementSelectionne.sousConditionnement?.libelle || conditionnementSelectionne.libelle }}
                                        </template>
                                    </div>

                                    <div
                                        v-if="form.quantite && Number(form.quantite) > 0 && stockActuel > 0"
                                        class="font-semibold"
                                        :class="stockActuel - quantiteEnPieces < 0 ? 'text-rose-600' : 'text-slate-700'"
                                    >
                                        Différence :
                                        {{ trimDecimalZeros((stockActuel - quantiteEnPieces).toFixed(2)) }}
                                        {{ conditionnementSelectionne.libelle || 'pièce(s)' }}
                                    </div>
                                </div>

                                <div
                                    v-if="quantiteEnPieces > stockActuel && form.quantite > 0"
                                    class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-600"
                                >
                                    Attention : la quantité saisie ({{ quantiteEnPieces }} {{ conditionnementSelectionne.libelle }}) dépasse le stock
                                    disponible !
                                </div>

                                <div
                                    v-if="form.article_id && (form.motif === 'Transfert' || form.motif === 'Approvisionnement')"
                                    class="mt-4 rounded-xl border border-slate-200 bg-white p-4"
                                >
                                    <h6 class="mb-3 flex items-center gap-1.5 text-xs font-semibold tracking-wide text-slate-600 uppercase">
                                        <Warehouse class="h-3.5 w-3.5 text-slate-400" />
                                        Quantités disponibles
                                    </h6>
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div v-if="form.motif === 'Transfert' || form.motif === 'Approvisionnement'">
                                            <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-3">
                                                <div class="mb-2">
                                                    <div class="text-[11px] font-medium text-slate-500">
                                                        {{ form.motif === 'Transfert' ? 'Agence source' : 'Dépôt d’origine' }}
                                                    </div>
                                                    <div class="truncate text-sm font-semibold text-slate-900">
                                                        {{
                                                            selectedAgenceSource?.libelle ||
                                                            (form.entrepot_source ? getAgenceNameById(form.entrepot_source) : 'Non sélectionnée')
                                                        }}
                                                    </div>
                                                </div>
                                                <div v-if="form.stock_origine !== null && form.stock_origine !== undefined" class="space-y-1">
                                                    <div class="flex items-center justify-between">
                                                        <span class="text-xs text-slate-500">{{ conditionnementSelectionne.conditionnement }} :</span>
                                                        <span class="text-base font-bold text-slate-800">
                                                            {{
                                                                Math.floor(
                                                                    Number(form.stock_origine || 0) / conditionnementSelectionne.multiplicateur,
                                                                )
                                                            }}
                                                        </span>
                                                    </div>
                                                    <div class="flex items-center justify-between">
                                                        <span class="text-xs text-slate-500">{{ conditionnementSelectionne.libelle }} :</span>
                                                        <span class="text-base font-bold text-slate-800">
                                                            {{ Number(form.stock_origine || 0).toFixed(0) }}
                                                        </span>
                                                    </div>
                                                </div>
                                                <div v-else class="py-2 text-center text-sm text-slate-400 italic">
                                                    {{ form.entrepot_source ? 'Chargement…' : 'Sélectionnez une agence source' }}
                                                </div>
                                            </div>
                                        </div>

                                        <div>
                                            <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-3">
                                                <div class="mb-2">
                                                    <div class="text-[11px] font-medium text-slate-500">
                                                        {{ form.motif === 'Transfert' ? 'Agence destination' : 'Entrepôt' }}
                                                    </div>
                                                    <div class="truncate text-sm font-semibold text-slate-900">
                                                        {{
                                                            selectedAgenceDestination?.libelle ||
                                                            selectedEntrepot?.libelle ||
                                                            (form.entrepot_id
                                                                ? getAgenceNameById(form.entrepot_id)
                                                                : form.entrepot_destination
                                                                  ? getAgenceNameById(form.entrepot_destination)
                                                                  : 'Non sélectionnée')
                                                        }}
                                                    </div>
                                                </div>
                                                <div v-if="form.stock_destination !== null && form.stock_destination !== undefined" class="space-y-1">
                                                    <div class="flex items-center justify-between">
                                                        <span class="text-xs text-slate-500">{{ conditionnementSelectionne.conditionnement }} :</span>
                                                        <span class="text-base font-bold text-emerald-600">
                                                            {{
                                                                Math.floor(
                                                                    Number(form.stock_destination || 0) / conditionnementSelectionne.multiplicateur,
                                                                )
                                                            }}
                                                        </span>
                                                    </div>
                                                    <div class="flex items-center justify-between">
                                                        <span class="text-xs text-slate-500">{{ conditionnementSelectionne.libelle }} :</span>
                                                        <span class="text-base font-bold text-emerald-600">
                                                            {{ Number(form.stock_destination || 0).toFixed(0) }}
                                                        </span>
                                                    </div>
                                                </div>
                                                <div v-else class="py-2 text-center text-sm text-slate-400 italic">
                                                    {{
                                                        form.entrepot_id || form.entrepot_destination ? 'Chargement…' : 'Sélectionnez une destination'
                                                    }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-4 flex justify-end">
                                    <button
                                        type="button"
                                        @click="ajouterLigneSortie"
                                        :disabled="!form.article_id || Number(form.quantite) <= 0"
                                        class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 focus:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        <Plus class="h-4 w-4" />
                                        Ajouter l’article
                                    </button>
                                </div>

                                <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white">
                                    <div v-if="lignesSortie.length === 0" class="px-4 py-8 text-center">
                                        <Boxes class="mx-auto h-8 w-8 text-slate-300" />
                                        <p class="mt-2 text-sm font-medium text-slate-600">Aucun article ajouté</p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Sélectionnez un article, indiquez la quantité puis cliquez sur « Ajouter l’article ».
                                        </p>
                                    </div>
                                    <div v-else>
                                        <div
                                            class="hidden grid-cols-[minmax(0,1fr)_140px_130px_48px] gap-3 border-b border-slate-200 bg-slate-50 px-4 py-3 text-[11px] font-semibold tracking-wide text-slate-500 uppercase sm:grid"
                                        >
                                            <span>Article</span>
                                            <span>Quantité saisie</span>
                                            <span>Total converti</span>
                                            <span class="sr-only">Actions</span>
                                        </div>
                                        <div
                                            v-for="(ligne, index) in lignesSortie"
                                            :key="`${ligne.article_id}-${index}`"
                                            class="grid gap-3 border-b border-slate-100 px-4 py-3 last:border-b-0 sm:grid-cols-[minmax(0,1fr)_140px_130px_48px] sm:items-center"
                                        >
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-slate-900">{{ ligne.article_nom }}</p>
                                                <p class="mt-0.5 text-xs text-slate-500">{{ ligne.article_code || 'Sans code' }}</p>
                                            </div>
                                            <div class="text-sm text-slate-700">
                                                <span class="mr-2 font-medium sm:hidden">Saisie :</span>{{ displayNumber(ligne.quantite_saisie) }}
                                                {{ ligne.type_saisie === 'pack' ? ligne.conditionnement : 'pièce(s)' }}
                                            </div>
                                            <div class="text-sm font-semibold text-emerald-700">
                                                <span class="mr-2 font-medium text-slate-700 sm:hidden">Total :</span
                                                >{{ formatQuantite(ligne.quantite) }}
                                                {{ ligne.conditionnement_libelle || 'pièce(s)' }}
                                            </div>
                                            <button
                                                type="button"
                                                @click="supprimerLigneSortie(index)"
                                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-rose-600 transition hover:bg-rose-50 focus:ring-2 focus:ring-rose-500 focus:outline-none"
                                                :aria-label="`Retirer ${ligne.article_nom}`"
                                                title="Retirer l’article"
                                            >
                                                <Trash class="h-4 w-4" />
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection
                                v-if="form.motif === 'Sortie pour usage interne'"
                                title="Détails de l’usage interne"
                                tone="amber"
                                step="4"
                                overflow-visible
                            >
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Service demandeur <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.service_demandeur"
                                            type="text"
                                            placeholder="Nom du service"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Responsable du service <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.responsable_service"
                                            type="text"
                                            placeholder="Nom du responsable"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Type d’usage <span class="text-rose-500">*</span>
                                        </label>
                                        <select
                                            v-model="form.type_usage"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        >
                                            <option disabled value="">Choisir le type d’usage</option>
                                            <option value="Échantillon client">Échantillon client</option>
                                            <option value="Démonstration commerciale">Démonstration commerciale</option>
                                            <option value="Prospection commerciale">Prospection commerciale</option>
                                            <option value="Promotion ou animation commerciale">Promotion ou animation commerciale</option>
                                            <option value="Cadeau client">Cadeau client</option>
                                            <option value="Consommation interne de l'agence">Consommation interne de l’agence</option>
                                            <option value="Autre usage commercial">Autre usage commercial</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Justification <span class="text-rose-500">*</span>
                                        </label>
                                        <textarea
                                            v-model="form.justification"
                                            placeholder="Justification de la sortie"
                                            rows="3"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        ></textarea>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection v-if="form.motif === 'Correction'" title="Détails de la correction" tone="amber" step="4" overflow-visible>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Type de correction <span class="text-rose-500">*</span>
                                        </label>
                                        <select
                                            v-model="form.type_correction"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        >
                                            <option disabled value="">Choisir le type</option>
                                            <option value="Erreur de saisie">Erreur de saisie</option>
                                            <option value="Article défectueux">Article défectueux</option>
                                            <option value="Périmé">Périmé</option>
                                            <option value="Volé">Volé</option>
                                            <option value="Casse">Casse</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Responsable de la correction <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.responsable_correction"
                                            type="text"
                                            placeholder="Nom du responsable"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Date de constat <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.date_constat"
                                            type="date"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Commentaire <span class="text-rose-500">*</span>
                                        </label>
                                        <textarea
                                            v-model="form.commentaire_correction"
                                            placeholder="Commentaire sur la correction"
                                            rows="3"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        ></textarea>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection
                                v-if="form.motif === 'Approvisionnement'"
                                title="Détails de l’approvisionnement"
                                tone="amber"
                                step="4"
                                overflow-visible
                            >
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Type d’approvisionnement <span class="text-rose-500">*</span>
                                        </label>
                                        <select
                                            v-model="form.type_approvisionnement"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        >
                                            <option disabled value="">Choisir le type</option>
                                            <option value="Réapprovisionnement">Réapprovisionnement</option>
                                            <option value="Approvisionnement initial">Approvisionnement initial</option>
                                            <option value="Approvisionnement d'urgence">Approvisionnement d’urgence</option>
                                            <option value="Approvisionnement saisonnier">Approvisionnement saisonnier</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Responsable de l’approvisionnement <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.responsable_approvisionnement"
                                            type="text"
                                            placeholder="Nom du responsable"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Date d’approvisionnement <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.date_approvisionnement"
                                            type="date"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Justification <span class="text-rose-500">*</span>
                                        </label>
                                        <textarea
                                            v-model="form.justification_approvisionnement"
                                            placeholder="Justification de l’approvisionnement"
                                            rows="3"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        ></textarea>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection
                                v-if="form.motif === 'Livraison Client' || form.motif === 'Livraison client' || form.motif === 'Vente commerciale'"
                                title="Informations de livraison"
                                tone="amber"
                                step="4"
                                overflow-visible
                            >
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Client <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.client"
                                            type="text"
                                            placeholder="Nom du client"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            N° Commande <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.numero_commande"
                                            type="text"
                                            placeholder="Numéro de commande"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Date de commande <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.date_commande"
                                            type="date"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Mode de livraison <span class="text-rose-500">*</span>
                                        </label>
                                        <select
                                            v-model="form.mode_livraison"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        >
                                            <option disabled value="">Choisir le mode</option>
                                            <option value="Transporteur">Transporteur</option>
                                            <option value="Livraison directe">Livraison directe</option>
                                            <option value="Point relais">Point relais</option>
                                            <option value="Retrait magasin">Retrait magasin</option>
                                        </select>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection
                                v-if="form.motif === 'Vente Direct'"
                                title="Informations de vente directe"
                                tone="amber"
                                step="4"
                                overflow-visible
                            >
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Client <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.client"
                                            type="text"
                                            placeholder="Nom du client"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            N° Facture <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.numero_facture"
                                            type="text"
                                            placeholder="Numéro de facture"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Date de facture <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.date_facture"
                                            type="date"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Mode de paiement <span class="text-rose-500">*</span>
                                        </label>
                                        <select
                                            v-model="form.mode_paiement"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        >
                                            <option disabled value="">Choisir le mode</option>
                                            <option value="Espèces">Espèces</option>
                                            <option value="Carte bancaire">Carte bancaire</option>
                                            <option value="Chèque">Chèque</option>
                                            <option value="Virement">Virement</option>
                                        </select>
                                    </div>
                                </div>
                            </FormSection>



                            <FormSection
                                v-if="form.motif === 'Retour fournisseur'"
                                title="Informations du retour fournisseur"
                                tone="rose"
                                step="4"
                                overflow-visible
                            >
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Fournisseur <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.fournisseur"
                                            type="text"
                                            placeholder="Nom du fournisseur"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            N° Bon de retour <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.numero_bon_retour"
                                            type="text"
                                            placeholder="Numéro du bon de retour"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Motif du retour <span class="text-rose-500">*</span>
                                        </label>
                                        <select
                                            v-model="form.motif_retour_fournisseur"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                        >
                                            <option disabled value="">Choisir le motif</option>
                                            <option value="Produit défectueux">Produit défectueux</option>
                                            <option value="Erreur de commande">Erreur de commande</option>
                                            <option value="Non conforme">Non conforme</option>
                                            <option value="Périmé">Périmé</option>
                                            <option value="Surcharge de stock">Surcharge de stock</option>
                                            <option value="Autre">Autre</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            État du produit <span class="text-rose-500">*</span>
                                        </label>
                                        <select
                                            v-model="form.etat_produit"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                        >
                                            <option disabled value="">Choisir l’état</option>
                                            <option value="Bon état">Bon état</option>
                                            <option value="Légèrement endommagé">Légèrement endommagé</option>
                                            <option value="Très endommagé">Très endommagé</option>
                                            <option value="Inutilisable">Inutilisable</option>
                                        </select>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Date de constat <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.date_constat"
                                            type="date"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                        />
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection
                                v-if="form.motif === 'Échantillon ou promotion' || form.motif === 'Don commercial'"
                                :title="form.motif === 'Don commercial' ? 'Informations du don commercial' : 'Informations de l’échantillon'"
                                tone="purple"
                                step="4"
                                overflow-visible
                            >
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Bénéficiaire <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.beneficiaire"
                                            type="text"
                                            placeholder="Nom du bénéficiaire"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-purple-500 focus:ring-2 focus:ring-purple-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Responsable <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.responsable_service"
                                            type="text"
                                            placeholder="Nom du responsable"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-purple-500 focus:ring-2 focus:ring-purple-100 focus:outline-none"
                                        />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Justification <span class="text-rose-500">*</span>
                                        </label>
                                        <textarea
                                            v-model="form.justification"
                                            rows="3"
                                            required
                                            placeholder="Justification de la sortie…"
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-purple-500 focus:ring-2 focus:ring-purple-100 focus:outline-none"
                                        ></textarea>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection
                                v-if="form.motif === 'Dépréciation'"
                                title="Détails de la dépréciation"
                                tone="amber"
                                step="4"
                                overflow-visible
                            >
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Type de dépréciation <span class="text-rose-500">*</span>
                                        </label>
                                        <select
                                            v-model="form.type_correction"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        >
                                            <option disabled value="">Choisir le type</option>
                                            <option value="Produit défectueux">Produit défectueux</option>
                                            <option value="Péremption">Péremption</option>
                                            <option value="Casse">Casse</option>
                                            <option value="Obsolescence">Obsolescence</option>
                                            <option value="Autre">Autre</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Responsable de la constatation <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.responsable_correction"
                                            type="text"
                                            placeholder="Nom du responsable"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Date de constat <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.date_constat"
                                            type="date"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Commentaire <span class="text-rose-500">*</span>
                                        </label>
                                        <textarea
                                            v-model="form.commentaire_correction"
                                            rows="3"
                                            required
                                            placeholder="Commentaire sur la dépréciation…"
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        ></textarea>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection v-if="form.motif === 'Erreur de Comptage'" title="Erreur de comptage" tone="amber" step="4" overflow-visible>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Stock théorique <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model.number="form.stock_theorique"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            placeholder="0"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Stock physique <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model.number="form.stock_physique"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            placeholder="0"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Responsable du comptage <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.responsable_comptage"
                                            type="text"
                                            placeholder="Nom du responsable"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Date du comptage <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model="form.date_comptage"
                                            type="date"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            Précision de l’erreur <span class="text-rose-500">*</span>
                                        </label>
                                        <textarea
                                            v-model="form.commentaire"
                                            rows="3"
                                            required
                                            placeholder="Expliquez l’erreur de comptage constatée…"
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                        ></textarea>
                                    </div>
                                </div>
                            </FormSection>
                        </div>
                        <div class="flex shrink-0 flex-wrap justify-end gap-3 border-t border-slate-200 bg-white px-4 py-3 sm:px-5">
                            <button
                                type="button"
                                @click="fermerModal"
                                class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                            >
                                Fermer
                            </button>
                            <button
                                type="button"
                                @click="fermerModal"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700"
                            >
                                <CircleCheck class="h-4 w-4" />Valider
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <template #summary>
                <SummaryPanel title="Récapitulatif de la sortie" subtitle="Aperçu avant enregistrement">
                    <template #actions>
                        <Calculator class="h-4 w-4 text-slate-400" />
                    </template>

                    <SummaryRow label="N° Bon" :value="form.numero || 'Non généré'" tone="strong" />
                    <SummaryRow label="Date" :value="form.date || 'Non définie'" :tone="form.date ? 'default' : 'warning'" />
                    <SummaryRow label="Motif" :value="form.motif || 'Non défini'" :tone="form.motif ? 'default' : 'warning'" />
                    <SummaryRow
                        label="Emplacement"
                        :value="
                            form.motif === 'Transfert' || form.motif === 'Approvisionnement'
                                ? `${selectedAgenceSource?.libelle || '—'} → ${selectedAgenceDestination?.libelle || '—'}`
                                : selectedEntrepot?.libelle || selectedAgenceDestination?.libelle || 'Non sélectionné'
                        "
                    />
                    <SummaryRow label="Articles" :value="`${lignesSortie.length} ligne(s)`" tone="strong" />
                    <SummaryRow label="Quantité totale" :value="`${displayNumber(quantiteTotaleSortieForm)} unité(s)`" />

                    <template #footer>
                        <div class="space-y-2 text-sm">
                            <div v-if="form.motif && form.article_id" class="rounded-lg bg-slate-50 px-3 py-2 text-xs leading-5 text-slate-600">
                                {{ genererResumeSortie() }}
                            </div>
                            <p class="text-[11px] leading-5 text-slate-500">
                                La sortie sera enregistrée avec le statut « En attente » et devra être validée.
                            </p>
                        </div>
                    </template>
                </SummaryPanel>

                <div class="flex items-start gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-xs text-slate-500 shadow-sm">
                    <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" />
                    <p>Vérifiez les quantités et l’emplacement avant d’enregistrer.</p>
                </div>
            </template>

            <template #footer>
                <span v-if="!form.motif" class="mr-auto text-xs text-slate-500">Sélectionnez un motif pour afficher les sections adaptées.</span>
                <button
                    type="button"
                    @click="closeForm"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                >
                    <X class="h-4 w-4" />
                    Annuler
                </button>
                <button
                    type="submit"
                    form="sortieForm"
                    class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                >
                    <Save class="h-4 w-4" />
                    {{ editedSortie ? 'Enregistrer les modifications' : 'Créer la sortie' }}
                </button>
            </template>
        </DocumentFormLayout>

        <!-- Modal Détails -->
        <SortieStockDetailsModal
            v-if="showDetailsModal"
            v-model="showDetailsModal"
            :sortie="selectedSortie"
            :entrepots="entrepots"
            @print="imprimerDetailsSortie"
        />
    </div>

        <MessageModal
            v-model="messageModal.open"
            :title="messageModal.title"
            :message="messageModal.message"
            :type="messageModal.type"
            :confirm-text="messageModal.confirmText"
            :cancel-text="messageModal.cancelText"
            :show-cancel="messageModal.showCancel"
            @confirm="confirmMessageModal"
            @cancel="closeMessageModal(false)"
        />
</template>

<script setup lang="ts">
import DocumentFormLayout from '@/components/shared/DocumentFormLayout.vue';
import FormSection from '@/components/shared/FormSection.vue';
import SummaryPanel from '@/components/shared/SummaryPanel.vue';
import SummaryRow from '@/components/shared/SummaryRow.vue';
import { useDataRefresh } from '@/composables/useDataRefresh';
import { useModeDetection } from '@/composables/useModeDetection';
import axiosInstance from '@/lib/axios';
import { conditionnementArticle } from '@/lib/conditionnement';
import MessageModal from '@/components/modals/MessageModal.vue';
import { useMessageModal } from '@/composables/useMessageModal.js';
import { displayNumber, trimDecimalZeros } from '@/lib/numberDisplay';
import { getDownloadUrl } from '@/utils/url';
import {
    AlertTriangle,
    Boxes,
    Calculator,
    Calendar,
    CircleCheck,
    CircleX,
    ClipboardList,
    EllipsisVertical,
    Eye,
    Hash,
    Lightbulb,
    PackageMinus,
    Pencil,
    Plus,
    Save,
    Search,
    Trash,
    Trash2,
    Warehouse,
    X,
} from 'lucide-vue-next';
import { computed, defineAsyncComponent, onMounted, onUnmounted, ref, watch } from 'vue';

const SortieStockDetailsModal = defineAsyncComponent(() => import('@/components/modals/SortieStockDetailsModal.vue'));

// Props pour détecter le mode
const props = defineProps({
    title: {
        type: String,
        default: '',
    },
});

// Détecter les modes avec le composable - utiliser computed pour la réactivité
const titleRef = computed(() => props.title || '');
const { isCreateMode, isActionMode, isConsultationMode } = useModeDetection(titleRef);

const sorties = ref([]);
const entrepots = ref([]); // Entrepôts avec stock (pour le champ entrepôt principal)
const toutesAgences = ref([]); // Toutes les agences (pour les destinations de transfert)
const articles = ref([]);
const categories = ref([]);
const clients = ref([]);

// Variables pour la recherche de clients
const clientSearch = ref('');
const showClientDropdown = ref(false);
const filteredClients = ref([]);

// Variables pour la recherche d'articles (formulaire)
const articleSearch = ref('');
const showArticleDropdown = ref(false);
const filteredArticles = ref([]);
const selectedArticle = ref(null);
const lignesSortie = ref([]);

const quantiteTotaleSortieForm = computed(() => lignesSortie.value.reduce((total, ligne) => total + Number(ligne.quantite || 0), 0));

// Variables pour la recherche d'articles (filtres)
const filtreArticleSearch = ref('');
const showFiltreArticleDropdown = ref(false);
const filteredFiltreArticles = ref([]);

// Variables pour la recherche de catégories (filtres)
const filtreCategorieSearch = ref('');
const showFiltreCategorieDropdown = ref(false);
const filteredFiltreCategories = ref([]);

// Variables pour la recherche d'agence source
const agenceSourceSearch = ref('');
const showAgenceSourceDropdown = ref(false);
const filteredAgencesSource = ref([]);
const selectedAgenceSource = ref(null);

// Variables pour la recherche d'agence destination
const agenceDestinationSearch = ref('');
const showAgenceDestinationDropdown = ref(false);
const filteredAgencesDestination = ref([]);
const selectedAgenceDestination = ref(null);

const { messageModal, showMessage, showConfirm, closeMessageModal, confirmMessageModal } = useMessageModal();

// Variables pour la recherche d'entrepôt général
const entrepotSearch = ref('');
const showEntrepotDropdown = ref(false);
const filteredEntrepots = ref([]);
const selectedEntrepot = ref(null);

const libelleLocalisation = (agence: any): string => agence?.libelle || agence?.nom_agence || agence?.nom_entrepot || '';

const localisationResume = computed<string>(() => {
    if (['Transfert', 'Approvisionnement'].includes(form.value.motif)) {
        const source = libelleLocalisation(selectedAgenceSource.value);
        const destination = libelleLocalisation(selectedAgenceDestination.value);

        if (source && destination) {
            return `${source} → ${destination}`;
        }

        return source || destination || '';
    }

    return libelleLocalisation(selectedEntrepot.value);
});

const showAdd = ref(false);
const editedSortie = ref(null);
const selectedSortie = ref(null);
const showDetailsModal = ref(false);
const activeModal = ref(null);

const ouvrirModal = (name) => {
    activeModal.value = name;
};

const fermerModal = () => {
    activeModal.value = null;
};

const filtre = ref({
    afficher_tous: false, // Case à cocher pour afficher tous les éléments en mode Créer
    recherche: '',
    entrepot: '',
    article: '',
    categorie: '',
    motif: '',
    statut: '',
    dateDebut: '',
    dateFin: '',
    qteMin: '',
    qteMax: '',
    client: '',
});

// Variables pour le tri
const sortField = ref('date_sortie');
const sortOrder = ref('desc');

// Variables pour la pagination
const pageCourante = ref(1);
const parPage = ref(10);
const meta = ref({ current_page: 1, last_page: 1, per_page: 10, from: 0, to: 0, total: 0 });
const serverStats = ref({
    total: 0,
    total_lignes: 0,
    quantite_totale: 0,
    articles_uniques: 0,
    en_attente: 0,
    validees: 0,
    rejetees: 0,
});
let filtreFetchTimeout = null;
let requeteSortiesId = 0;

function planifierChargementSorties() {
    if (filtreFetchTimeout) {
        clearTimeout(filtreFetchTimeout);
    }

    filtreFetchTimeout = setTimeout(() => {
        filtreFetchTimeout = null;
        fetchSorties();
    }, 300);
}

// Fonction de tri
function sortBy(field) {
    if (sortField.value === field) {
        sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortField.value = field;
        sortOrder.value = 'asc';
    }
}

const sortiesFiltres = computed(() => (Array.isArray(sorties.value) ? sorties.value : []));

const totalPages = computed(() => Math.max(1, meta.value.last_page || 1));

const sortiesPagines = computed(() => sortiesFiltres.value);

const pagesVisibles = computed(() => {
    const premierePage = Math.max(1, pageCourante.value - 2);
    const dernierePage = Math.min(totalPages.value, premierePage + 4);
    const debutAjuste = Math.max(1, dernierePage - 4);

    return Array.from({ length: dernierePage - debutAjuste + 1 }, (_, index) => debutAjuste + index);
});

const debutAffichage = computed(() => meta.value.from || 0);

const finAffichage = computed(() => meta.value.to || 0);

function changerPage(page) {
    const pageCible = Math.min(Math.max(1, page), totalPages.value);

    if (pageCible !== pageCourante.value) {
        pageCourante.value = pageCible;
        fetchSorties();
    }
}

watch(
    [filtre, sortField, sortOrder],
    () => {
        pageCourante.value = 1;
        planifierChargementSorties();
    },
    { deep: true },
);

watch(totalPages, (total) => {
    if (pageCourante.value > total) {
        pageCourante.value = total;
        fetchSorties();
    }
});

const hasActiveFilters = computed(() => {
    return Object.entries(filtre.value).some(([key, value]) => {
        return key !== 'afficher_tous' && value !== '' && value !== null && value !== undefined && value !== false && value !== 0;
    });
});

// Variable pour le type de saisie (pack ou pièce)
const typeSaisie = ref('piece'); // par défaut en pièce

// Computed property pour calculer la quantité en pièces
const quantiteEnPieces = computed(() => {
    if (!form.value.quantite) return 0;
    if (typeSaisie.value === 'pack') {
        const multiplicateur = form.value.multiplicateur || 1;
        return parseFloat(form.value.quantite) * multiplicateur;
    }
    return parseFloat(form.value.quantite);
});

const form = ref({
    numero: '',
    date: '',
    motif: '',
    entrepot_id: '',
    article_id: '',
    article_uuid: null,
    quantite: 0,
    multiplicateur: 1,
    // Champs spécifiques pour Livraison Client
    client: '',
    numero_commande: '',
    date_commande: '',
    mode_livraison: '',
    // Champs spécifiques pour Vente Direct
    numero_facture: '',
    date_facture: '',
    mode_paiement: '',
    // Champs spécifiques pour Transfert
    entrepot_source: '',
    entrepot_destination: '',
    responsable_transfert: '',
    date_transfert: '',
    motif_transfert: '',
    // Champs spécifiques pour Sortie pour usage interne
    service_demandeur: '',
    responsable_service: '',
    type_usage: '',
    justification: '',
    // Champs spécifiques pour Correction
    type_correction: '',
    responsable_correction: '',
    date_constat: '',
    commentaire_correction: '',
    // Champs spécifiques pour Approvisionnement
    type_approvisionnement: '',
    responsable_approvisionnement: '',
    date_approvisionnement: '',
    justification_approvisionnement: '',
    // Champs spécifiques pour Perte
    commentaire_perte: '',
    // Champs spécifiques pour Retour fournisseur
    fournisseur: '',
    numero_bon_retour: '',
    motif_retour_fournisseur: '',
    etat_produit: '',
    // Champs spécifiques pour Échantillon / Don commercial
    beneficiaire: '',
    // Champs spécifiques pour Erreur de Comptage
    stock_theorique: '',
    stock_physique: '',
    responsable_comptage: '',
    date_comptage: '',
    commentaire: '',
    // Stocks par agence
    stock_origine: null,
    stock_destination: null,
});

const motifsDisponibles = [
    'Transfert',
    'Approvisionnement',
    'Sortie pour usage interne',
    'Correction',
    'Perte',
    'Dépréciation',
    'Péremption',
    'Mise au rebut',
    'Retour fournisseur',
    'Don',
    'Autre',
];

const stockActuel = computed(() => {
    const article = articles.value.find((a) => a.id === form.value.article_id);
    if (!article) return 0;

    // Utiliser le stock_disponible qui est chargé depuis l'API pour l'entrepôt sélectionné
    if (article.stock_disponible !== undefined && article.stock_disponible !== null) {
        return parseFloat(article.stock_disponible) || 0;
    }

    // Fallback vers stock_actuel si stock_disponible n'est pas disponible
    return parseFloat(article.stock_actuel) || 0;
});

// Statistiques
const totalLignes = computed(() => serverStats.value.total_lignes);

const totalQuantite = computed(() => serverStats.value.quantite_totale);

const articlesUniques = computed(() => serverStats.value.articles_uniques);

const sortiesEnAttente = computed(() => serverStats.value.en_attente);

const sortiesValidees = computed(() => serverStats.value.validees);

const totalQuantiteSortie = computed(() => {
    return (
        selectedSortie.value?.lignes?.reduce((total, ligne) => {
            return total + (parseFloat(ligne.quantite) || 0);
        }, 0) || 0
    );
});

// Fonction pour vérifier si une sortie est modifiable
function isSortieModifiable(sortie) {
    return sortie.statut === 'en_attente';
}

// Fonction pour obtenir la classe CSS du badge selon le statut
function getStatutBadgeClass(statut) {
    const classes = {
        en_attente: 'bg-yellow-100 text-yellow-800',
        validee: 'bg-green-100 text-green-800',
        rejetee: 'bg-red-100 text-slate-700',
    };
    return classes[statut] || 'bg-gray-100 text-gray-800';
}

// Fonction pour obtenir le label du statut
function getStatutLabel(statut) {
    const labels = {
        en_attente: 'En attente',
        validee: 'Validée',
        rejetee: 'Rejetée',
    };
    return labels[statut] || statut;
}

// Fonction pour obtenir le libellé d'une agence par son ID
function getAgenceLibelle(agenceId) {
    // Si c'est déjà un objet avec libelle, retourner directement
    if (agenceId && typeof agenceId === 'object' && agenceId.libelle) {
        return agenceId.libelle;
    }

    // Si c'est un ID numérique, chercher dans la liste
    const agence = entrepots.value.find((a) => a.id === agenceId);
    return agence ? agence.libelle : `Agence ${agenceId}`;
}

// Fonction pour obtenir seulement les agences (pas les entrepôts)
function getAgencesOnly() {
    // Filtrer pour inclure agences, dépôts principaux et entrepôts
    return entrepots.value.filter((e) => {
        const type_agence = e.type_agence || e.type;
        return ['agence', 'depot_principale', 'entrepot'].includes(type_agence);
    });
}

// Fonction pour obtenir seulement les dépôts (pas les agences)
function getDepotsOnly() {
    const depots = entrepots.value.filter((e) => {
        // Vérifier différents critères possibles pour identifier les dépôts
        const isDepot =
            e.type === 'depot' ||
            e.type === 'depot_principale' ||
            e.type === 'depot_principal' ||
            (e.libelle && e.libelle.toLowerCase().includes('depot')) ||
            (e.identifiant && e.identifiant.toLowerCase().includes('depot'));
        return isDepot;
    });

    // Si aucun dépôt n'est trouvé avec le filtrage, retourner toutes les options
    if (depots.length === 0) {
        return entrepots.value;
    }

    return depots;
}

// Fonction pour obtenir le message de stock selon le motif
function getStockMessage() {
    if (!form.value.motif) return '';

    switch (form.value.motif) {
        case 'Transfert':
            if (form.value.entrepot_source) {
                const agenceSource = entrepots.value.find((e) => e.id === form.value.entrepot_source);
                return `Stock dans l'agence source (${agenceSource?.libelle || 'agence inconnue'})`;
            }
            return 'Sélectionnez une agence source pour voir le stock';

        case 'Approvisionnement':
            if (form.value.entrepot_source) {
                const depotSource = entrepots.value.find((e) => e.id === form.value.entrepot_source);
                return `Stock dans le dépôt d'origine (${depotSource?.libelle || 'dépôt inconnu'})`;
            }
            return "Sélectionnez un dépôt d'origine pour voir le stock";

        case 'Correction':
        case 'Sortie pour usage interne':
            if (form.value.entrepot_id) {
                const agence = entrepots.value.find((e) => e.id === form.value.entrepot_id);
                return `Stock dans l'agence (${agence?.libelle || 'agence inconnue'})`;
            }
            return 'Sélectionnez une agence pour voir le stock';

        default:
            if (form.value.entrepot_id) {
                const entrepot = entrepots.value.find((e) => e.id === form.value.entrepot_id);
                return `Stock dans l'entrepôt (${entrepot?.libelle || 'entrepôt inconnu'})`;
            }
            return 'Stock global disponible';
    }
}

// Fonction pour obtenir la quantité de stock selon l'agence/entrepôt d'origine
function getStockQuantite(article) {
    if (!article) return 0;

    // Déterminer l'entrepôt/agence d'origine selon le motif
    let entrepotId = null;

    switch (form.value.motif) {
        case 'Transfert':
            entrepotId = form.value.entrepot_source; // Agence source
            break;
        case 'Approvisionnement':
            entrepotId = form.value.entrepot_source; // Dépôt d'origine
            break;
        case 'Correction':
        case 'Sortie pour usage interne':
            entrepotId = form.value.entrepot_id; // Agence sélectionnée
            break;
        default:
            entrepotId = form.value.entrepot_id; // Entrepôt sélectionné
            break;
    }

    // Si un entrepôt/agence d'origine est sélectionné, utiliser le stock par entrepôt
    if (entrepotId) {
        // Vérifier si l'article a déjà le stock chargé pour cet entrepôt
        if (article.stock_par_entrepot !== undefined && article.stock_par_entrepot !== null) {
            return article.stock_par_entrepot;
        }

        // Si pas encore chargé, retourner le stock global temporairement
        return article.stock_actuel || 0;
    }

    // Sinon, utiliser le stock global
    return article.stock_actuel || 0;
}

// Fonction pour charger les stocks par agence pour l'article sélectionné
function chargerStocksParAgencePourArticle() {
    if (!form.value.article_id) {
        return;
    }

    // Vérifier que l'article_id est valide (nombre)
    const articleId = Number(form.value.article_id);
    if (!articleId || isNaN(articleId)) {
        return;
    }

    // Charger le stock de l'agence d'origine (si applicable)
    if ((form.value.motif === 'Transfert' || form.value.motif === 'Approvisionnement') && form.value.entrepot_source) {
        const agenceOrigineId = Number(form.value.entrepot_source);
        if (agenceOrigineId && !isNaN(agenceOrigineId)) {
            axiosInstance
                .get(`/stocks-par-agence/${articleId}/${agenceOrigineId}`)
                .then((response) => {
                    // Convertir en nombre pour éviter les erreurs avec toFixed()
                    form.value.stock_origine = Number(response.data.stock_actuel) || 0;
                })
                .catch((error) => {
                    // Gérer silencieusement les erreurs (stock inexistant = 0)
                    form.value.stock_origine = 0;
                    // Ne logger que les erreurs non-500 (erreurs de réseau, etc.)
                    if (error.response?.status !== 500 && error.response?.status !== 404) {
                        console.warn(`Erreur lors du chargement du stock origine:`, error.message);
                    }
                });
        }
    }

    // Charger le stock de l'agence de destination ou entrepôt principal
    let agenceDestinationId = null;
    if (form.value.motif === 'Transfert' && form.value.entrepot_destination) {
        agenceDestinationId = Number(form.value.entrepot_destination);
    } else if (form.value.entrepot_id) {
        agenceDestinationId = Number(form.value.entrepot_id);
    }

    if (agenceDestinationId && !isNaN(agenceDestinationId)) {
        axiosInstance
            .get(`/stocks-par-agence/${articleId}/${agenceDestinationId}`)
            .then((response) => {
                // Convertir en nombre pour éviter les erreurs avec toFixed()
                form.value.stock_destination = Number(response.data.stock_actuel) || 0;
            })
            .catch((error) => {
                // Gérer silencieusement les erreurs (stock inexistant = 0)
                form.value.stock_destination = 0;
                // Ne logger que les erreurs non-500 (erreurs de réseau, etc.)
                if (error.response?.status !== 500 && error.response?.status !== 404) {
                    console.warn(`Erreur lors du chargement du stock destination:`, error.message);
                }
            });
    }
}

// Fonction pour obtenir le nom d'une agence par son ID
function getAgenceNameById(agenceId) {
    const agence = entrepots.value.find((a) => a.id == agenceId) || toutesAgences.value.find((a) => a.id == agenceId);
    return agence ? agence.libelle : 'N/A';
}

// Cache pour éviter les appels répétés
const stockCache = new Map();
const stockLoading = new Set(); // Pour éviter les chargements simultanés

// Fonction pour charger le stock par agence/entrepôt
async function chargerStockParAgence(agenceId) {
    if (!agenceId) {
        return;
    }

    // Vérifier le cache
    const cacheKey = `stock_${agenceId}`;
    if (stockCache.has(cacheKey)) {
        return;
    }

    // Vérifier si un chargement est déjà en cours
    if (stockLoading.has(agenceId)) {
        return;
    }

    // Marquer comme en cours de chargement
    stockLoading.add(agenceId);

    try {
        // Charger le stock pour tous les articles de la liste
        for (const article of articles.value) {
            try {
                const response = await axiosInstance.get(`/stocks-par-agence/${article.id}/${agenceId}`);

                // Mettre à jour le stock dans la liste des articles
                const articleIndex = articles.value.findIndex((a) => a.id === article.id);
                if (articleIndex !== -1) {
                    articles.value[articleIndex].stock_par_entrepot = response.data.stock_actuel;
                }
            } catch (error) {
                console.error(`Erreur lors du chargement du stock pour l'article ${article.id}:`, error);
                // En cas d'erreur, utiliser le stock global
                const articleIndex = articles.value.findIndex((a) => a.id === article.id);
                if (articleIndex !== -1) {
                    articles.value[articleIndex].stock_par_entrepot = article.stock_actuel || 0;
                }
            }
        }

        // Marquer comme chargé dans le cache
        stockCache.set(cacheKey, true);
    } catch (error) {
        console.error('Erreur lors du chargement du stock par agence:', error);
    } finally {
        // Retirer du set de chargement
        stockLoading.delete(agenceId);
    }
}

// Watcher unique pour recharger le stock quand nécessaire
watch(
    () => {
        const motif = form.value.motif;
        const agenceId = motif === 'Transfert' || motif === 'Approvisionnement' ? form.value.entrepot_source : form.value.entrepot_id;
        return { motif, agenceId };
    },
    ({ motif, agenceId }) => {
        if (agenceId && (motif === 'Transfert' || motif === 'Approvisionnement' || motif === 'Correction' || motif === 'Sortie pour usage interne')) {
            chargerStockParAgence(agenceId);
        }
    },
    { deep: true },
);

// Fonction pour valider une sortie
async function validerSortie(sortie) {
    const ok = await showConfirm(`Êtes-vous sûr de vouloir valider la sortie ${sortie.numero} ?`, {
        title: 'Valider la sortie',
        confirmText: 'Valider',
        cancelText: 'Annuler',
        type: 'confirm',
    });
    if (!ok) return;
    axios
        .post(`/sorties-stock/${sortie.id}/valider`)
        .then(() => {
            showMessage('Sortie validée avec succès.', { type: 'success', title: 'Succès' });
            fetchSorties();
        })
        .catch((error) => {
            if (error.response?.data?.error) {
                showMessage(error.response?.data?.error || 'Une erreur est survenue.', { type: 'error', title: 'Erreur' });
            } else {
                showMessage('Erreur lors de la validation.', { type: 'error', title: 'Erreur' });
            }
        });
}

// Fonction pour rejeter une sortie
function rejeterSortie(sortie) {
    const motifRejet = prompt('Veuillez indiquer le motif du rejet :');
    if (motifRejet && motifRejet.trim()) {
        axios
            .post(`/sorties-stock/${sortie.id}/rejeter`, {
                motif_rejet: motifRejet.trim(),
            })
            .then(() => {
                showMessage('Sortie rejetée avec succès.', { type: 'success', title: 'Succès' });
                fetchSorties();
            })
            .catch((error) => {
                if (error.response?.data?.error) {
                    showMessage(error.response?.data?.error || 'Une erreur est survenue.', { type: 'error', title: 'Erreur' });
                } else {
                    showMessage('Erreur lors du rejet.', { type: 'error', title: 'Erreur' });
                }
            });
    } else if (motifRejet !== null) {
        showMessage('Le motif de rejet est obligatoire.', { type: 'warning', title: 'Champ requis' });
    }
}

// Fonction pour obtenir la classe CSS du badge selon le motif
function getMotifBadgeClass(motif) {
    const classes = {
        Transfert: 'bg-purple-100 text-purple-800',
        Approvisionnement: 'bg-blue-100 text-blue-800',
        'Sortie pour usage interne': 'bg-orange-100 text-orange-800',
        Correction: 'bg-red-100 text-slate-700',
        Dépréciation: 'bg-amber-100 text-amber-800',
        Perte: 'bg-slate-100 text-slate-800',
        Péremption: 'bg-rose-100 text-rose-800',
        'Mise au rebut': 'bg-stone-100 text-stone-800',
        'Retour fournisseur': 'bg-rose-100 text-rose-800',
        Don: 'bg-teal-100 text-teal-800',
        Autre: 'bg-gray-100 text-gray-800',
        // Compat anciens motifs
        'Vente commerciale': 'bg-emerald-100 text-emerald-800',
        'Vente Direct': 'bg-emerald-100 text-emerald-800',
        'Livraison Client': 'bg-sky-100 text-sky-800',
        'Échantillon ou promotion': 'bg-purple-100 text-purple-800',
        'Don commercial': 'bg-purple-100 text-purple-800',
        'Erreur de Comptage': 'bg-yellow-100 text-yellow-800',
    };
    return classes[motif] || 'bg-gray-100 text-gray-800';
}

// Fonction pour obtenir le texte d'aide selon le motif
function getMotifHelpText() {
    const helpTexts = {
        Transfert:
            "Spécifiez l'entrepôt/agence source, la destination et le responsable du transfert. Lors de la validation, une entrée de stock peut être générée côté destination selon le flux configuré.",
        Approvisionnement: 'Indiquez le dépôt d’origine, l’agence de destination, le responsable et la justification.',
        'Sortie pour usage interne': 'Indiquez le service demandeur et la justification de la sortie.',
        Correction: 'Précisez le type de correction, le responsable et la date du constat (écart d’inventaire/comptage).',
        Dépréciation: 'Précisez la nature de la dépréciation, le responsable et la date du constat.',
        Perte: 'Précisez la nature et les circonstances de la perte/casse/avarie constatée.',
        Péremption: 'Enregistrez la sortie des produits expirés/périmés en précisant l’entrepôt concerné.',
        'Mise au rebut': 'Enregistrez la destruction/mise au rebut des articles non utilisables.',
        'Retour fournisseur': 'Rattachez la sortie au fournisseur / bon de retour, puis précisez le motif, l’état du produit et la date du constat.',
        Don: 'Précisez le bénéficiaire et la justification du don.',
        Autre: 'Précisez le motif dans les détails/commentaire de la sortie.',
        // Compat anciens motifs
        'Erreur de Comptage': 'Saisissez le stock théorique et le stock physique : l’écart négatif est retiré du stock.',
        'Vente commerciale': 'Motif commercial (ancien). Les ventes sont normalement gérées par le module de vente.',
        'Vente Direct': 'Motif commercial (ancien). Les ventes sont normalement gérées par le module de vente.',
        'Livraison Client': 'Motif commercial (ancien). Les livraisons/ventes sont normalement gérées par le module de vente.',
    };
    return helpTexts[form.value.motif] || '';
}

// Fonction pour générer le résumé de la sortie
function genererResumeSortie() {
    const article = selectedArticle.value;
    if (!article) return '';

    let resume = `Sortie de ${form.value.quantite} ${article.unite} de "${article.nom}" (${article.categorie?.libelle})`;

    switch (form.value.motif) {
        case 'Vente commerciale':
        case 'Livraison Client':
        case 'Livraison client':
            resume += ` - Commande ${form.value.numero_commande} pour ${form.value.client} (${form.value.mode_livraison})`;
            break;
        case 'Transfert':
            const entrepotSource = entrepots.value.find((e) => e.id == form.value.entrepot_source);
            const entrepotDest = entrepots.value.find((e) => e.id == form.value.entrepot_destination);
            resume += ` de ${entrepotSource?.libelle || 'entrepôt inconnu'} vers ${entrepotDest?.libelle || 'entrepôt inconnu'} (${form.value.motif_transfert}). Une entrée de stock sera créée automatiquement dans l'agence de destination.`;
            break;
        case 'Approvisionnement':
            resume += ` de ${getEntrepotName(form.value.entrepot_source)} vers ${getEntrepotName(form.value.entrepot_destination)} (${form.value.type_approvisionnement})`;
            break;
        case 'Sortie pour usage interne':
            resume += ` pour le service "${form.value.service_demandeur}" (${form.value.type_usage})`;
            break;
        case 'Retour fournisseur':
            resume += ` - Retour ${form.value.numero_bon_retour} au fournisseur ${form.value.fournisseur} (${form.value.motif_retour_fournisseur})`;
            break;
        case 'Échantillon ou promotion':
        case 'Don commercial':
            resume += ` au bénéfice de ${form.value.beneficiaire || 'bénéficiaire non renseigné'}`;
            break;
        case 'Correction':
        case 'Dépréciation':
            resume += ` - ${form.value.type_correction} (Responsable: ${form.value.responsable_correction})`;
            break;
        case 'Erreur de Comptage':
            resume += ` - Écart de comptage: ${(Number(form.value.stock_physique || 0) - Number(form.value.stock_theorique || 0)).toFixed(2)} (Responsable: ${form.value.responsable_comptage})`;
            break;
        case 'Vente Direct':
            resume += ` - Facture ${form.value.numero_facture} pour ${form.value.client}`;
            break;
    }

    return resume;
}

// Fonction pour obtenir le nom d'un entrepôt par ID
function getEntrepotName(entrepotId) {
    const entrepot = entrepots.value.find((e) => e.id == entrepotId);
    return entrepot?.libelle || 'entrepôt inconnu';
}

// Fonction pour valider la quantité en temps réel
function validateQuantite() {
    const quantiteSaisie = parseFloat(form.value.quantite) || 0;
    const stockDisponible = stockActuel.value;

    // Si la quantité en pièces dépasse le stock disponible, limiter à la quantité disponible
    if (quantiteEnPieces.value > stockDisponible) {
        // Calculer la quantité maximale autorisée selon le type de saisie
        let quantiteMax = 0;
        if (typeSaisie.value === 'pack') {
            const multiplicateur = form.value.multiplicateur || 1;
            quantiteMax = Math.floor(stockDisponible / multiplicateur);
        } else {
            quantiteMax = stockDisponible;
        }

        // Limiter la quantité saisie
        form.value.quantite = quantiteMax;
        console.warn(`Quantité limitée à ${quantiteMax} (stock disponible: ${stockDisponible})`);
    }
}

// Fonction pour gérer le changement d'entrepôt
function onEntrepotChange() {
    // Si le motif est "Transfert", définir automatiquement l'entrepôt source
    if (form.value.motif === 'Transfert' && form.value.entrepot_id) {
        form.value.entrepot_source = form.value.entrepot_id;
    }

    // Recharger les articles avec le stock de l'entrepôt sélectionné
    if (form.value.entrepot_id) {
        lignesSortie.value = [];
        // Réinitialiser l'article sélectionné quand on change d'entrepôt
        selectedArticle.value = null;
        form.value.article_id = '';
        articleSearch.value = '';
        form.value.quantite = 0;
        // Charger les articles de l'entrepôt sélectionné
        loadArticlesForEntrepot(form.value.entrepot_id);
    } else {
        // Si aucun entrepôt n'est sélectionné, vider la liste des articles
        articles.value = [];
    }
}

// Watcher pour le motif - définir automatiquement l'entrepôt source pour les transferts
watch(
    () => form.value.motif,
    (newMotif) => {
        if (newMotif === 'Transfert' && form.value.entrepot_id) {
            form.value.entrepot_source = form.value.entrepot_id;
        }
        // Recharger les stocks quand le motif change
        if (form.value.article_id) {
            chargerStocksParAgencePourArticle();
        }
    },
);

// Watcher pour recharger les stocks quand l'entrepôt source change
watch(
    () => form.value.entrepot_source,
    () => {
        if (form.value.article_id && (form.value.motif === 'Transfert' || form.value.motif === 'Approvisionnement')) {
            chargerStocksParAgencePourArticle();
        }
    },
);

// Watcher pour recharger les stocks quand l'entrepôt de destination change
watch(
    () => form.value.entrepot_destination,
    () => {
        if (form.value.article_id && form.value.motif === 'Transfert') {
            chargerStocksParAgencePourArticle();
        }
    },
);

// Watcher pour recharger les stocks quand l'entrepôt principal change
watch(
    () => form.value.entrepot_id,
    () => {
        if (form.value.article_id) {
            chargerStocksParAgencePourArticle();
        }
    },
);

// Fonction pour charger les articles avec le stock d'un entrepôt spécifique
function loadArticlesForEntrepot(entrepotId) {
    if (!entrepotId) {
        articles.value = [];
        return;
    }

    axiosInstance
        .get(`/sorties-stock/articles-par-entrepot/${entrepotId}`)
        .then((res) => {
            // Filtrer les articles null ou undefined
            articles.value = Array.isArray(res.data) ? res.data.filter((article) => article && article.id) : [];
        })
        .catch((err) => {
            console.error('Erreur lors du chargement des articles:', err);
            articles.value = [];
        });
}

// Watcher pour réinitialiser les filtres quand on change de mode
watch(
    [isActionMode, isConsultationMode],
    ([actionMode, consultationMode]) => {
        // En mode Action ou Consultation, réinitialiser les filtres pour afficher toutes les sorties
        if (actionMode || consultationMode) {
            filtre.value.dateDebut = '';
            filtre.value.dateFin = '';
            filtre.value.recherche = '';
            filtre.value.entrepot = '';
            filtre.value.article = '';
            filtre.value.categorie = '';
            filtre.value.motif = '';
            filtre.value.statut = '';
            filtre.value.qteMin = '';
            filtre.value.qteMax = '';
            filtre.value.client = '';
        }
    },
    { immediate: true },
);

let articlesCategoriesPromise = null;
function ensureArticlesEtCategoriesLoaded() {
    const hasSelectedEntrepot = !!(form.value.entrepot_id || form.value.entrepot_source);
    const hasAgencyStock = articles.value.some((a) => a && a.stock_disponible !== undefined && a.stock_disponible !== null);
    if (categories.value.length > 0 && articles.value.length > 0 && (!hasSelectedEntrepot || hasAgencyStock)) {
        return Promise.resolve();
    }
    if (hasSelectedEntrepot && form.value.entrepot_id && categories.value.length > 0 && !hasAgencyStock) {
        loadArticlesForEntrepot(form.value.entrepot_id);
        return Promise.resolve();
    }

    if (articlesCategoriesPromise) {
        return articlesCategoriesPromise;
    }

    articlesCategoriesPromise = Promise.all([
        hasSelectedEntrepot && form.value.entrepot_id
            ? axiosInstance.get(`/sorties-stock/articles-par-entrepot/${form.value.entrepot_id}`)
            : axiosInstance.get('/articles', { params: { compact: 1 } }),
        axiosInstance.get('/categories/all', { params: { include_inactive: 1 } }),
    ])
        .then(([articlesResponse, categoriesResponse]) => {
            const articlesData = Array.isArray(articlesResponse.data) ? articlesResponse.data : articlesResponse.data?.data || [];
            const categoriesData = Array.isArray(categoriesResponse.data) ? categoriesResponse.data : [];
            articles.value = articlesData.filter((article) => article && article.id);
            categories.value = categoriesData.map((categorie) => ({
                ...categorie,
                articles_count: articles.value.filter((article) => article.categorie_id === categorie.id).length,
            }));

            if (showFiltreArticleDropdown.value) {
                filterFiltreArticles();
            }
            if (showFiltreCategorieDropdown.value) {
                filterFiltreCategories();
            }
            if (showArticleDropdown.value) {
                filterArticles();
            }
        })
        .catch((error) => {
            console.error('Erreur lors du chargement des articles et catégories:', error);
        })
        .finally(() => {
            articlesCategoriesPromise = null;
        });

    return articlesCategoriesPromise;
}

let clientsPromise = null;
function ensureClientsLoaded() {
    if (clients.value.length > 0) {
        return Promise.resolve();
    }

    if (clientsPromise) {
        return clientsPromise;
    }

    clientsPromise = axiosInstance
        .get('/clients')
        .then((response) => {
            clients.value = Array.isArray(response.data) ? response.data : response.data?.data || [];
            if (showClientDropdown.value) {
                filterClients();
            }
        })
        .catch((error) => {
            console.error('Erreur lors du chargement des clients:', error);
            clients.value = [];
        })
        .finally(() => {
            clientsPromise = null;
        });

    return clientsPromise;
}

let agencesFormulairePromise = null;
function ensureAgencesFormulaireLoaded() {
    if (toutesAgences.value.length > 0) {
        return Promise.resolve();
    }

    if (agencesFormulairePromise) {
        return agencesFormulairePromise;
    }

    agencesFormulairePromise = axiosInstance
        .get('/agences', {
            params: { per_page: 'all', tous_types: '1' },
        })
        .then((response) => {
            const data = Array.isArray(response.data) ? response.data : response.data?.data || [];
            toutesAgences.value = data.filter((agence) => agence && agence.id);
        })
        .catch((error) => {
            console.error('Erreur lors du chargement des agences du formulaire:', error);
            toutesAgences.value = [];
        })
        .finally(() => {
            agencesFormulairePromise = null;
        });

    return agencesFormulairePromise;
}

function ouvrirNouvelleSortie() {
    initForm();
    showAdd.value = true;
    ensureAgencesFormulaireLoaded();
}

function handleDocumentClick(event: MouseEvent) {
    const target = event.target as Element;

    const clickedMenu = target.closest('.stock-exit-actions-menu');
    document.querySelectorAll('.stock-exit-actions-menu[open]').forEach((menu) => {
        if (menu !== clickedMenu) {
            menu.removeAttribute('open');
        }
    });

    // Dropdown article formulaire
    const dropdown = document.querySelector('.article-dropdown');
    const input = document.querySelector('.article-search-input');
    if (dropdown && input && !dropdown.contains(target) && !input.contains(target)) {
        showArticleDropdown.value = false;
    }

    // Dropdown article filtre
    const filtreArticleDropdown = document.querySelector('.filtre-article-dropdown');
    const filtreArticleInput = document.querySelector('.filtre-article-search-input');
    if (filtreArticleDropdown && filtreArticleInput && !filtreArticleDropdown.contains(target) && !filtreArticleInput.contains(target)) {
        showFiltreArticleDropdown.value = false;
    }

    // Dropdown catégorie filtre
    const filtreCategorieDropdown = document.querySelector('.filtre-categorie-dropdown');
    const filtreCategorieInput = document.querySelector('.filtre-categorie-search-input');
    if (filtreCategorieDropdown && filtreCategorieInput && !filtreCategorieDropdown.contains(target) && !filtreCategorieInput.contains(target)) {
        showFiltreCategorieDropdown.value = false;
    }

    // Dropdown client filtre
    if (showClientDropdown.value && !target.closest('.client-search-input') && !target.closest('.client-dropdown')) {
        showClientDropdown.value = false;
    }

    // Dropdown agence source
    if (!target.closest('.agence-source-container')) {
        showAgenceSourceDropdown.value = false;
    }

    // Dropdown agence destination
    if (!target.closest('.agence-destination-container')) {
        showAgenceDestinationDropdown.value = false;
    }

    // Dropdown entrepôt général
    if (!target.closest('.entrepot-container')) {
        showEntrepotDropdown.value = false;
    }
}

function closeActionMenu(event: MouseEvent) {
    (event.currentTarget as Element | null)?.closest('details')?.removeAttribute('open');
}

let prefetchReferentielsIdleId = null;

function planifierPrefetchReferentielsFormulaire() {
    const idleWindow = window as Window & {
        requestIdleCallback?: (callback: () => void, options?: { timeout?: number }) => number;
        cancelIdleCallback?: (handle: number) => void;
    };

    const charger = () => {
        prefetchReferentielsIdleId = null;
        ensureArticlesEtCategoriesLoaded();
        ensureAgencesFormulaireLoaded();
    };

    if (typeof idleWindow.requestIdleCallback === 'function') {
        prefetchReferentielsIdleId = idleWindow.requestIdleCallback(charger, { timeout: 800 });
    } else {
        prefetchReferentielsIdleId = window.setTimeout(charger, 300);
    }
}

let chargementListeIdleId = null;

function planifierChargementListe() {
    const idleWindow = window as Window & {
        requestIdleCallback?: (callback: () => void, options?: { timeout?: number }) => number;
        cancelIdleCallback?: (handle: number) => void;
    };

    const charger = () => {
        chargementListeIdleId = null;
        fetchSorties();
    };

    if (typeof idleWindow.requestIdleCallback === 'function') {
        chargementListeIdleId = idleWindow.requestIdleCallback(charger, { timeout: 1500 });
    } else {
        chargementListeIdleId = window.setTimeout(charger, 300);
    }
}

function annulerChargementListe() {
    if (chargementListeIdleId === null) {
        return;
    }

    const idleWindow = window as Window & {
        cancelIdleCallback?: (handle: number) => void;
    };

    if (typeof idleWindow.cancelIdleCallback === 'function') {
        idleWindow.cancelIdleCallback(chargementListeIdleId);
    } else {
        window.clearTimeout(chargementListeIdleId);
    }

    chargementListeIdleId = null;
}

function annulerPrefetchReferentielsFormulaire() {
    if (prefetchReferentielsIdleId === null) {
        return;
    }

    const idleWindow = window as Window & {
        cancelIdleCallback?: (handle: number) => void;
    };

    if (typeof idleWindow.cancelIdleCallback === 'function') {
        idleWindow.cancelIdleCallback(prefetchReferentielsIdleId);
    } else {
        window.clearTimeout(prefetchReferentielsIdleId);
    }

    prefetchReferentielsIdleId = null;
}

async function rafraichirReferentielsSortieStock() {
    articles.value = [];
    categories.value = [];
    clients.value = [];
    toutesAgences.value = [];

    await Promise.all([
        ensureArticlesEtCategoriesLoaded(),
        ensureClientsLoaded(),
        ensureAgencesFormulaireLoaded(),
        axiosInstance.get('/sorties-stock/entrepots-avec-stock').then((res) => {
            const data = res.data || [];
            entrepots.value = (Array.isArray(data) ? data.filter((entrepot) => entrepot && entrepot.id) : []) as any;
        }),
    ]).catch((error) => {
        console.error('Erreur lors du rafraîchissement des référentiels des sorties:', error);
    });
}

useDataRefresh(['sorties-stock', 'stock', 'articles', 'categories-articles', 'agences', 'clients', 'production', 'conditionnements'], async () => {
    await Promise.all([fetchSorties(), rafraichirReferentielsSortieStock()]);
});

onMounted(() => {
    // En mode "Créer", afficher directement le formulaire et différer la liste
    if (isCreateMode.value) {
        filtre.value.afficher_tous = false;
        ouvrirNouvelleSortie();
        planifierChargementListe();
    } else {
        // En mode Action ou Consultation, s'assurer que les filtres ne masquent pas les données par défaut
        if (isActionMode.value || isConsultationMode.value) {
            filtre.value.dateDebut = '';
            filtre.value.dateFin = '';
        }
        fetchSorties();
    }
    // Charger uniquement les entrepôts qui ont du stock dans stocks_par_agence
    axiosInstance
        .get('/sorties-stock/entrepots-avec-stock')
        .then((res) => {
            // Récupérer les entrepôts avec stock
            const data = res.data || [];
            entrepots.value = Array.isArray(data) ? data.filter((entrepot) => entrepot && entrepot.id) : [];
            if (entrepots.value.length > 0) {
            }
        })
        .catch((err) => {
            console.error('❌ Erreur lors du chargement des entrepôts avec stock:', err);
            entrepots.value = [];
        });

    // En mode Créer, les référentiels sont déjà demandés par l'ouverture du formulaire.
    if (!isCreateMode.value) {
        planifierPrefetchReferentielsFormulaire();
    }

    document.addEventListener('click', handleDocumentClick);
});

onUnmounted(() => {
    document.removeEventListener('click', handleDocumentClick);

    annulerPrefetchReferentielsFormulaire();
    annulerChargementListe();

    if (filtreFetchTimeout) {
        clearTimeout(filtreFetchTimeout);
        filtreFetchTimeout = null;
    }

    requeteSortiesId++;
});

// Fonction pour générer automatiquement le numéro de bon de sortie (format 18 caractères)
function genererNumeroSortie(motif = 'Sortie pour usage interne') {
    const aujourdhui = new Date();
    const annee = aujourdhui.getFullYear().toString().slice(-2);
    const mois = String(aujourdhui.getMonth() + 1).padStart(2, '0');
    const jour = String(aujourdhui.getDate()).padStart(2, '0');
    const minute = String(aujourdhui.getMinutes()).padStart(2, '0');
    const seconde = String(aujourdhui.getSeconds()).padStart(2, '0');
    const heure = String(aujourdhui.getHours()).padStart(2, '0');

    // Format: Type document(2) + ID ville(2) + ID agence(2) + Année(2) + Mois(2) + Jour(2) + Minute(2) + Seconde(2) + Heure(2) = 18 caractères
    const typeDocument = getTypeDocumentByMotif(motif);
    const idVille = '01'; // Valeur par défaut
    const idAgence = '01'; // Valeur par défaut

    const numero = typeDocument + idVille + idAgence + annee + mois + jour + minute + seconde + heure;
    return numero;
}

// Fonction pour obtenir le type de document selon le motif
function getTypeDocumentByMotif(motif) {
    const motifToTypeDocument = {
        'Vente commerciale': 'BV', // Bon de Vente
        'Vente Direct': 'VD', // Vente Directe
        'Livraison Client': 'BL', // Bon de Livraison
        'Retour fournisseur': 'BR', // Bon de Retour
        'Échantillon ou promotion': 'EP', // Échantillon / Promotion
        'Don commercial': 'DC', // Don Commercial
        Transfert: 'BT', // Bon de Transfert
        Approvisionnement: 'BA', // Bon d'Approvisionnement
        'Sortie pour usage interne': 'BS', // Bon de Sortie
        Correction: 'BC', // Bon de Correction
        Dépréciation: 'DP', // Dépréciation
        Perte: 'BP', // Bon de Perte
        'Erreur de Comptage': 'EC', // Erreur de Comptage
    };
    return motifToTypeDocument[motif] || 'BS';
}

// Fonction pour générer le numéro via l'API backend
async function genererNumeroViaAPI(motif) {
    try {
        const typeDocument = getTypeDocumentByMotif(motif);
        const response = await axiosInstance.get(`/sorties-stock/generer-numero?type_document=${typeDocument}`);
        return response.data.numero;
    } catch (error) {
        console.error('Erreur lors de la génération du numéro:', error);
        // Fallback vers la génération locale
        return genererNumeroSortie(motif);
    }
}

// Fonction pour filtrer les articles avec ordre de priorité
function filterArticles() {
    const searchTerm = articleSearch.value.toLowerCase();

    if (searchTerm.length === 0) {
        // Si pas de recherche, afficher les 10 premiers articles
        filteredArticles.value = articles.value.slice(0, 10);
        return;
    }

    // Filtrer les articles dès le premier caractère
    const filtered = articles.value.filter(
        (article) =>
            article &&
            article.nom &&
            (article.nom.toLowerCase().includes(searchTerm) ||
                (article.categorie?.libelle || '').toLowerCase().includes(searchTerm) ||
                (article.code || '').toLowerCase().includes(searchTerm)),
    );

    // Trier par priorité orthographique
    filtered.sort((a, b) => {
        const aName = (a?.nom || '').toLowerCase();
        const bName = (b?.nom || '').toLowerCase();

        // Priorité 1: Commence par le terme recherché
        const aStartsWith = aName.startsWith(searchTerm);
        const bStartsWith = bName.startsWith(searchTerm);

        if (aStartsWith && !bStartsWith) return -1;
        if (!aStartsWith && bStartsWith) return 1;

        // Priorité 2: Contient le terme recherché
        const aContains = aName.includes(searchTerm);
        const bContains = bName.includes(searchTerm);

        if (aContains && !bContains) return -1;
        if (!aContains && bContains) return 1;

        // Priorité 3: Ordre alphabétique
        return aName.localeCompare(bName);
    });

    filteredArticles.value = filtered.slice(0, 20); // Limiter à 20 résultats
}

// Fonction pour sélectionner un article
function selectArticle(article) {
    if (!article || !article.id) {
        console.error('Article invalide sélectionné:', article);
        return;
    }
    selectedArticle.value = article;
    form.value.article_id = article.id;
    articleSearch.value = article.nom;
    form.value.stock_origine = null;
    form.value.stock_destination = null;
    showArticleDropdown.value = false;
    const conditionnement = conditionnementArticle(article);
    typeSaisie.value = Number(conditionnement.multiplicateur) > 1 ? 'pack' : 'piece';
    form.value.multiplicateur = typeSaisie.value === 'pack' ? conditionnement.multiplicateur : 1;

    // Charger les stocks par agence d'origine et de destination
    chargerStocksParAgencePourArticle();
}

const conditionnementSelectionne = computed(() => conditionnementArticle(selectedArticle.value));

function stockConditionnementLabel(article) {
    const stock = Number(article?.stock_disponible ?? 0);
    const c = conditionnementArticle(article);
    const mult = Number(c?.multiplicateur || 1);
    const unite = c?.libelle || article?.unite || 'pièce(s)';
    if (!Number.isFinite(stock)) return '—';
    if (mult > 1) {
        const packs = Math.floor(stock / mult);
        const reste = +(stock - packs * mult).toFixed(6);
        const packLabel = c?.conditionnement || 'pack';
        const resteLabel = reste > 0 ? ` + ${trimDecimalZeros(reste.toFixed(2))} ${unite}` : '';
        return `${displayNumber(packs)} ${packLabel}${resteLabel} (${displayNumber(stock)} ${unite})`;
    }
    return `${displayNumber(stock)} ${unite}`;
}

function changerTypeSaisie() {
    if (typeSaisie.value === 'pack') {
        form.value.multiplicateur = conditionnementSelectionne.value.multiplicateur;
    } else if (typeSaisie.value === 'sous_pack') {
        form.value.multiplicateur = conditionnementSelectionne.value.sousConditionnement?.multiplicateur || 1;
    } else {
        form.value.multiplicateur = 1;
    }
}

// Fonction pour gérer la fermeture du dropdown
function handleBlur() {
    // Délai pour permettre le clic sur une option du dropdown
    setTimeout(() => {
        showArticleDropdown.value = false;
    }, 150);
}

// Fonction pour effacer l'article sélectionné
function clearSelectedArticle() {
    selectedArticle.value = null;
    form.value.article_id = '';
    articleSearch.value = '';
    showArticleDropdown.value = false;
}

function reinitialiserSaisieArticle() {
    selectedArticle.value = null;
    form.value.article_id = '';
    form.value.quantite = 0;
    form.value.multiplicateur = 1;
    form.value.stock_origine = null;
    form.value.stock_destination = null;
    articleSearch.value = '';
    filteredArticles.value = [];
    showArticleDropdown.value = false;
    typeSaisie.value = 'piece';
}

function ajouterLigneSortie() {
    const article = selectedArticle.value || articles.value.find((item) => item.id === form.value.article_id);
    const quantite = Number(quantiteEnPieces.value);

    if (!article || !form.value.article_id) {
        showMessage('Veuillez sélectionner un article.', { type: 'warning', title: 'Validation' });
        return false;
    }

    if (!Number.isFinite(quantite) || quantite <= 0) {
        showMessage('Veuillez saisir une quantité supérieure à zéro.', { type: 'warning', title: 'Validation' });
        return false;
    }

    const quantiteDejaAjoutee = lignesSortie.value
        .filter((ligne) => String(ligne.article_id) === String(form.value.article_id))
        .reduce((total, ligne) => total + Number(ligne.quantite || 0), 0);

    if (quantiteDejaAjoutee + quantite > stockActuel.value) {
        showMessage(
            `La quantité totale demandée pour cet article dépasse le stock disponible (${stockActuel.value} ${conditionnementSelectionne.value.libelle}).`,
            { type: 'warning', title: 'Stock insuffisant' }
        );
        return false;
    }

    const conditionnement = conditionnementSelectionne.value;
    const sous = conditionnement?.sousConditionnement;
    const estPack = typeSaisie.value === 'pack';
    const estSousPack = typeSaisie.value === 'sous_pack';

    lignesSortie.value.push({
        article_id: form.value.article_id,
        article_uuid: form.value.article_uuid ?? null,
        article_nom: article.nom,
        article_code: article.code || '',
        quantite,
        quantite_saisie: Number(form.value.quantite),
        type_saisie: typeSaisie.value,
        multiplicateur: estPack
            ? Number(form.value.multiplicateur || 1)
            : estSousPack
              ? Number(sous?.multiplicateur || form.value.multiplicateur || 1)
              : 1,
        conditionnement: estPack
            ? conditionnement.conditionnement
            : estSousPack
              ? sous?.conditionnement || conditionnement.libelle || 'Sous-pack'
              : conditionnement.libelle || 'Pièce',
        conditionnement_libelle: estPack
            ? conditionnement.libelle || conditionnement.conditionnement
            : estSousPack
              ? sous?.libelle || sous?.conditionnement || 'Sous-pack'
              : conditionnement.libelle || 'Pièce',
    });

    reinitialiserSaisieArticle();
    return true;
}

function supprimerLigneSortie(index) {
    lignesSortie.value.splice(index, 1);
}

// ========== FONCTIONS POUR LES FILTRES ==========

// Fonction pour filtrer les articles dans les filtres
function filterFiltreArticles() {
    const searchTerm = filtreArticleSearch.value.toLowerCase();

    if (searchTerm.length === 0) {
        // Si pas de recherche, afficher les 10 premiers articles
        filteredFiltreArticles.value = articles.value.slice(0, 10);
        return;
    }

    // Filtrer les articles dès le premier caractère
    const filtered = articles.value.filter(
        (article) =>
            article &&
            article.nom &&
            (article.nom.toLowerCase().includes(searchTerm) ||
                (article.categorie?.libelle || '').toLowerCase().includes(searchTerm) ||
                (article.code || '').toLowerCase().includes(searchTerm)),
    );

    // Trier par priorité orthographique
    filtered.sort((a, b) => {
        const aName = (a?.nom || '').toLowerCase();
        const bName = (b?.nom || '').toLowerCase();

        // Priorité 1: Commence par le terme recherché
        const aStartsWith = aName.startsWith(searchTerm);
        const bStartsWith = bName.startsWith(searchTerm);

        if (aStartsWith && !bStartsWith) return -1;
        if (!aStartsWith && bStartsWith) return 1;

        // Priorité 2: Ordre alphabétique
        return aName.localeCompare(bName);
    });

    filteredFiltreArticles.value = filtered.slice(0, 20); // Limiter à 20 résultats
}

// Fonction pour sélectionner un article dans les filtres
function selectFiltreArticle(article) {
    if (!article || !article.id) {
        console.error('Article invalide sélectionné:', article);
        return;
    }
    filtre.value.article = article.id;
    filtreArticleSearch.value = article.nom;
    showFiltreArticleDropdown.value = false;
}

// Fonction pour effacer l'article sélectionné dans les filtres
function clearFiltreArticle() {
    filtre.value.article = '';
    filtreArticleSearch.value = '';
    showFiltreArticleDropdown.value = false;
}

// Fonction pour filtrer les clients dans les filtres
function filterClients() {
    const search = clientSearch.value.toLowerCase();
    if (!search) {
        filteredClients.value = clients.value.slice(0, 10); // Limiter à 10 résultats par défaut
    } else {
        filteredClients.value = clients.value
            .filter((client) => {
                const nom = (client.nom || '').toLowerCase();
                const code = (client.code || '').toLowerCase();
                return nom.includes(search) || code.includes(search);
            })
            .slice(0, 10); // Limiter à 10 résultats
    }
}

// Fonction pour sélectionner un client dans les filtres
function selectClient(client) {
    filtre.value.client = client.id; // Stocker l'ID pour l'affichage
    clientSearch.value = '';
    showClientDropdown.value = false;
}

// Fonction pour effacer le client sélectionné dans les filtres
function clearClient() {
    filtre.value.client = '';
    clientSearch.value = '';
    showClientDropdown.value = false;
}

// Fonction pour obtenir le nom du client
function getClientName(clientId) {
    const client = clients.value.find((c) => c.id === Number(clientId));
    return client ? `${client.nom} - ${client.code}` : 'Client inconnu';
}

// Fonction pour filtrer les catégories dans les filtres
function filterFiltreCategories() {
    const searchTerm = filtreCategorieSearch.value.toLowerCase();

    if (searchTerm.length === 0) {
        // Si pas de recherche, afficher les 10 premières catégories
        filteredFiltreCategories.value = categories.value.slice(0, 10);
        return;
    }

    // Filtrer les catégories
    const filtered = categories.value.filter((categorie) => categorie && categorie.libelle && categorie.libelle.toLowerCase().includes(searchTerm));

    // Trier par ordre alphabétique
    filtered.sort((a, b) => {
        const aLibelle = (a?.libelle || '').toLowerCase();
        const bLibelle = (b?.libelle || '').toLowerCase();

        // Priorité 1: Commence par le terme recherché
        const aStartsWith = aLibelle.startsWith(searchTerm);
        const bStartsWith = bLibelle.startsWith(searchTerm);

        if (aStartsWith && !bStartsWith) return -1;
        if (!aStartsWith && bStartsWith) return 1;

        // Priorité 2: Ordre alphabétique
        return aLibelle.localeCompare(bLibelle);
    });

    filteredFiltreCategories.value = filtered.slice(0, 20); // Limiter à 20 résultats
}

// Fonction pour sélectionner une catégorie dans les filtres
function selectFiltreCategorie(categorie) {
    if (!categorie || !categorie.id) {
        console.error('Catégorie invalide sélectionnée:', categorie);
        return;
    }
    filtre.value.categorie = categorie.id;
    filtreCategorieSearch.value = categorie.libelle;
    showFiltreCategorieDropdown.value = false;
}

// Fonction pour effacer la catégorie sélectionnée dans les filtres
function clearFiltreCategorie() {
    filtre.value.categorie = '';
    filtreCategorieSearch.value = '';
    showFiltreCategorieDropdown.value = false;
}

// ========== FONCTIONS POUR L'AUTOCOMPLÉTION DES AGENCES ==========

// Fonction pour filtrer les agences source (pour Transfert et Approvisionnement)
function filterAgencesSource() {
    const searchTerm = agenceSourceSearch.value.toLowerCase();

    if (searchTerm.length === 0) {
        filteredAgencesSource.value = [];
        return;
    }

    // Obtenir toutes les agences disponibles
    const agences = entrepots.value.filter((e) => {
        const type_agence = e.type_agence || e.type;
        return ['agence', 'depot_principale', 'entrepot'].includes(type_agence);
    });

    const filtered = agences.filter(
        (agence) =>
            agence.libelle.toLowerCase().includes(searchTerm) ||
            (agence.identifiant && agence.identifiant.toLowerCase().includes(searchTerm)) ||
            (agence.code && agence.code.toLowerCase().includes(searchTerm)),
    );

    // Trier par pertinence
    filtered.sort((a, b) => {
        const aLabel = a.libelle.toLowerCase();
        const bLabel = b.libelle.toLowerCase();

        const aStartsWith = aLabel.startsWith(searchTerm);
        const bStartsWith = bLabel.startsWith(searchTerm);

        if (aStartsWith && !bStartsWith) return -1;
        if (!aStartsWith && bStartsWith) return 1;

        return aLabel.localeCompare(bLabel);
    });

    filteredAgencesSource.value = filtered.slice(0, 20);
}

// Fonction pour sélectionner une agence source
function selectAgenceSource(agence) {
    selectedAgenceSource.value = agence;
    form.value.entrepot_source = agence.id;
    agenceSourceSearch.value = agence.libelle;
    showAgenceSourceDropdown.value = false;
}

// Fonction pour effacer la sélection d'agence source
function clearAgenceSource() {
    selectedAgenceSource.value = null;
    form.value.entrepot_source = '';
    agenceSourceSearch.value = '';
    showAgenceSourceDropdown.value = false;
}

// Fonction pour gérer le blur de l'agence source
function handleBlurAgenceSource() {
    setTimeout(() => {
        showAgenceSourceDropdown.value = false;
    }, 150);
}

// Fonction pour filtrer les agences de destination
function filterAgencesDestination() {
    const searchTerm = agenceDestinationSearch.value.toLowerCase();

    // Si pas de terme de recherche, afficher toutes les agences (limitées à 20)
    if (searchTerm.length === 0) {
        const agences = toutesAgences.value.filter((e) => {
            const type_agence = e.type_agence || e.type;
            return ['agence', 'depot_principale', 'entrepot', 'magasin'].includes(type_agence);
        });
        filteredAgencesDestination.value = agences.slice(0, 20);
        return;
    }

    // Obtenir toutes les agences disponibles (tous types, même sans stock)
    const agences = toutesAgences.value.filter((e) => {
        const type_agence = e.type_agence || e.type;
        return ['agence', 'depot_principale', 'entrepot', 'magasin'].includes(type_agence);
    });

    const filtered = agences.filter(
        (agence) =>
            agence.libelle.toLowerCase().includes(searchTerm) ||
            (agence.identifiant && agence.identifiant.toLowerCase().includes(searchTerm)) ||
            (agence.code && agence.code.toLowerCase().includes(searchTerm)),
    );

    // Trier par pertinence
    filtered.sort((a, b) => {
        const aLabel = a.libelle.toLowerCase();
        const bLabel = b.libelle.toLowerCase();

        const aStartsWith = aLabel.startsWith(searchTerm);
        const bStartsWith = bLabel.startsWith(searchTerm);

        if (aStartsWith && !bStartsWith) return -1;
        if (!aStartsWith && bStartsWith) return 1;

        return aLabel.localeCompare(bLabel);
    });

    filteredAgencesDestination.value = filtered.slice(0, 20);
}

// Fonction pour sélectionner une agence de destination
function selectAgenceDestination(agence) {
    selectedAgenceDestination.value = agence;
    form.value.entrepot_destination = agence.id;
    agenceDestinationSearch.value = agence.libelle;
    showAgenceDestinationDropdown.value = false;
}

// Fonction pour effacer la sélection d'agence de destination
function clearAgenceDestination() {
    selectedAgenceDestination.value = null;
    form.value.entrepot_destination = '';
    agenceDestinationSearch.value = '';
    showAgenceDestinationDropdown.value = false;
}

// Fonction pour gérer le blur de l'agence de destination
function handleBlurAgenceDestination() {
    setTimeout(() => {
        showAgenceDestinationDropdown.value = false;
    }, 150);
}

// Fonction pour filtrer les entrepôts généraux
function filterEntrepots() {
    const searchTerm = entrepotSearch.value?.trim().toLowerCase() || '';

    // Toujours afficher les suggestions quand on tape
    showEntrepotDropdown.value = true;

    // Si pas de terme, afficher toutes les agences (limitées à 20)
    if (searchTerm.length === 0) {
        filteredEntrepots.value = entrepots.value.slice(0, 20);
        return;
    }

    // Filtrer dès la première lettre - inclure tous les types (agences, magasins, dépôts, entrepôts)
    const filtered = entrepots.value.filter((agence) => {
        const libelle = (agence.libelle || '').toLowerCase();
        const identifiant = (agence.identifiant || '').toLowerCase();
        const code = (agence.code || '').toLowerCase();
        const typeAgence = (agence.type_agence || agence.type || '').toLowerCase();

        // Recherche dans le libellé, identifiant, code ou type d'agence
        return libelle.includes(searchTerm) || identifiant.includes(searchTerm) || code.includes(searchTerm) || typeAgence.includes(searchTerm);
    });

    // Trier par pertinence
    filtered.sort((a, b) => {
        const aLabel = (a.libelle || '').toLowerCase();
        const bLabel = (b.libelle || '').toLowerCase();

        const aStartsWith = aLabel.startsWith(searchTerm);
        const bStartsWith = bLabel.startsWith(searchTerm);

        if (aStartsWith && !bStartsWith) return -1;
        if (!aStartsWith && bStartsWith) return 1;

        return aLabel.localeCompare(bLabel);
    });

    filteredEntrepots.value = filtered.slice(0, 20);
}

// Fonction pour sélectionner un entrepôt
function selectEntrepot(agence) {
    selectedEntrepot.value = agence;
    form.value.entrepot_id = agence.id;
    entrepotSearch.value = agence.libelle;
    showEntrepotDropdown.value = false;
}

// Fonction pour effacer la sélection d'entrepôt
function clearEntrepot() {
    selectedEntrepot.value = null;
    form.value.entrepot_id = '';
    entrepotSearch.value = '';
    showEntrepotDropdown.value = false;
}

// Fonction pour gérer le blur de l'entrepôt
function handleBlurEntrepot() {
    setTimeout(() => {
        showEntrepotDropdown.value = false;
    }, 150);
}

// Gérer les touches du clavier pour la navigation dans les suggestions d'entrepôts
function handleEntrepotKeydown(event) {
    if (event.key === 'Escape') {
        showEntrepotDropdown.value = false;
    }
    // Les autres touches (Enter, ArrowDown, ArrowUp) peuvent être gérées ici si nécessaire
}

// ========== FIN FONCTIONS AUTOCOMPLÉTION AGENCES ==========

// Fonction helper pour obtenir le nom d'un article par son ID
function getArticleNom(articleId) {
    const article = articles.value.find((a) => a.id === articleId);
    return article ? article.nom : 'Article inconnu';
}

// Fonction helper pour obtenir le libellé d'une catégorie par son ID
function getCategorieLibelle(categorieId) {
    const categorie = categories.value.find((c) => c.id === categorieId);
    return categorie ? categorie.libelle : 'Catégorie inconnue';
}

// ========== FIN FONCTIONS FILTRES ==========

function construireParametresSorties() {
    const params = {
        page: pageCourante.value,
        per_page: parPage.value,
        sort_by: sortField.value,
        sort_direction: sortOrder.value,
    };

    if (isActionMode.value) {
        params.action_mode = 1;
    }

    if (isCreateMode.value && !filtre.value.afficher_tous && !filtre.value.dateDebut && !filtre.value.dateFin) {
        params.created_today = 1;
    }

    const correspondance = {
        recherche: 'recherche',
        statut: 'statut',
        entrepot: 'entrepot_id',
        motif: 'motif',
        article: 'article_id',
        categorie: 'categorie_id',
        dateDebut: 'date_debut',
        dateFin: 'date_fin',
        qteMin: 'qte_min',
        qteMax: 'qte_max',
        client: 'client',
    };

    Object.entries(correspondance).forEach(([champ, parametre]) => {
        const valeur = filtre.value[champ];

        if (valeur !== '' && valeur !== null && valeur !== undefined && valeur !== false) {
            params[parametre] = valeur;
        }
    });

    return params;
}

function fetchSorties() {
    const requeteId = ++requeteSortiesId;

    axiosInstance
        .get('/sorties-stock', { params: construireParametresSorties() })
        .then((res) => {
            if (requeteId !== requeteSortiesId) {
                return;
            }

            const payload = res.data || {};
            const donnees = Array.isArray(payload) ? payload : payload.data;

            sorties.value = Array.isArray(donnees) ? donnees : [];
            meta.value = payload.meta || {
                current_page: 1,
                last_page: 1,
                per_page: parPage.value,
                from: sorties.value.length > 0 ? 1 : 0,
                to: sorties.value.length,
                total: sorties.value.length,
            };
            serverStats.value = payload.stats || {
                total: sorties.value.length,
                total_lignes: sorties.value.reduce((total, sortie) => total + (sortie.lignes?.length || 0), 0),
                quantite_totale: sorties.value.reduce(
                    (total, sortie) => total + (sortie.lignes?.reduce((somme, ligne) => somme + (Number(ligne.quantite) || 0), 0) || 0),
                    0,
                ),
                articles_uniques: new Set(sorties.value.flatMap((sortie) => sortie.lignes?.map((ligne) => ligne.article_id) || [])).size,
                en_attente: sorties.value.filter((sortie) => sortie.statut === 'en_attente').length,
                validees: sorties.value.filter((sortie) => sortie.statut === 'validee').length,
                rejetees: sorties.value.filter((sortie) => sortie.statut === 'rejetee').length,
            };
        })
        .catch((error) => {
            if (requeteId !== requeteSortiesId) {
                return;
            }

            console.error('Erreur lors du chargement des sorties:', error);
            sorties.value = [];
            meta.value = { current_page: 1, last_page: 1, per_page: parPage.value, from: 0, to: 0, total: 0 };
            serverStats.value = {
                total: 0,
                total_lignes: 0,
                quantite_totale: 0,
                articles_uniques: 0,
                en_attente: 0,
                validees: 0,
                rejetees: 0,
            };
        });
}

async function saveSortie() {
    // Validation des champs obligatoires selon le motif
    if (!validateMotifFields()) {
        return;
    }

    // Déterminer l'entrepot_id selon le motif
    let entrepotId = form.value.entrepot_id;
    if (form.value.motif === 'Transfert' || form.value.motif === 'Approvisionnement') {
        entrepotId = form.value.entrepot_source; // Utiliser l'agence source comme entrepôt principal
    }

    // Ajouter automatiquement la saisie en cours avant l'enregistrement.
    if (form.value.article_id || Number(form.value.quantite) > 0) {
        if (!ajouterLigneSortie()) return;
    }

    if (lignesSortie.value.length === 0) {
        showMessage('Veuillez ajouter au moins un article à la sortie de stock.', { type: 'warning', title: 'Validation' });
        return;
    }

    const ok = await showConfirm(
        `Confirmer l'enregistrement de cette sortie de stock ?\n\nMotif : ${form.value.motif || '—'}\nArticles : ${lignesSortie.value.length}`,
        {
            title: 'Confirmer l’enregistrement',
            confirmText: 'Enregistrer',
            cancelText: 'Annuler',
            type: 'confirm',
        }
    );
    if (!ok) return;

    const payload = {
        numero: form.value.numero,
        date_sortie: form.value.date,
        motif: form.value.motif,
        entrepot_id: entrepotId,
        lignes: lignesSortie.value.map((ligne) => ({
            article_id: ligne.article_id,
            article_uuid: ligne.article_uuid ?? null,
            quantite: ligne.quantite,
        })),
        // Ajouter les champs spécifiques au motif
        ...getMotifSpecificFields(),
    };

    const request = editedSortie.value
        ? axiosInstance.put(`/sorties-stock/${editedSortie.value.id}`, payload)
        : axiosInstance.post('/sorties-stock', payload);

    request
        .then(() => {
            fetchSorties();
            closeForm();
            // Vider le cache du stock par agence pour forcer le rechargement
            stockCache.clear();
            stockLoading.clear();
        })
        .catch((error) => {
            console.error('Erreur complète:', error);
            if (error.response) {
                console.error("Réponse d'erreur:", error.response.data);
                console.error('Status:', error.response.status);
                if (error.response.status === 422) {
                    const errors = error.response.data.details || error.response.data.errors || error.response.data;
                    console.error('Erreurs de validation:', errors);
                    showMessage(`Erreurs de validation :\n${JSON.stringify(errors, null, 2)}`, { type: 'error', title: 'Validation' });
                } else if (error.response.status === 403) {
                    showMessage(error.response?.data?.message || 'Une erreur est survenue.', { type: 'error', title: 'Erreur' });
                } else {
                    showMessage(`Erreur ${error.response.status} : ${JSON.stringify(error.response.data)}`, { type: 'error', title: 'Erreur' });
                }
            } else {
                showMessage("Erreur lors de l'enregistrement.", { type: 'error', title: 'Erreur' });
            }
        });
}

// Fonction pour valider les champs selon le motif
function validateMotifFields() {
    switch (form.value.motif) {
        case 'Vente commerciale':
        case 'Livraison Client':
        case 'Livraison client':
            if (!form.value.client || !form.value.numero_commande || !form.value.date_commande || !form.value.mode_livraison) {
                showMessage('Veuillez remplir tous les champs obligatoires pour une livraison client (client, n° commande, date commande, mode livraison).', { type: 'warning', title: 'Validation' });
                return false;
            }
            break;
        case 'Vente Direct':
            if (!form.value.client || !form.value.numero_facture || !form.value.date_facture || !form.value.mode_paiement) {
                showMessage('Veuillez remplir tous les champs obligatoires pour une vente directe (client, n° facture, date facture, mode paiement).', { type: 'warning', title: 'Validation' });
                return false;
            }
            break;
        case 'Retour fournisseur':
            if (
                !form.value.fournisseur ||
                !form.value.numero_bon_retour ||
                !form.value.motif_retour_fournisseur ||
                !form.value.etat_produit ||
                !form.value.date_constat
            ) {
                showMessage('Veuillez remplir tous les champs obligatoires pour un retour fournisseur (fournisseur, n° bon, motif, état, date de constat).', { type: 'warning', title: 'Validation' });
                return false;
            }
            break;
        case 'Échantillon ou promotion':
        case 'Don commercial':
            if (!form.value.beneficiaire || !form.value.responsable_service || !form.value.justification) {
                showMessage('Veuillez renseigner le bénéficiaire, le responsable et la justification.', { type: 'warning', title: 'Validation' });
                return false;
            }
            break;
        case 'Transfert':
            if (
                !form.value.entrepot_source ||
                !form.value.entrepot_destination ||
                !form.value.responsable_transfert ||
                !form.value.date_transfert ||
                !form.value.motif_transfert
            ) {
                showMessage('Veuillez remplir tous les champs obligatoires pour un transfert (entrepôt source, entrepôt destination, responsable, date, motif).', { type: 'warning', title: 'Validation' });
                return false;
            }
            break;
        case 'Approvisionnement':
            if (
                !form.value.entrepot_source ||
                !form.value.entrepot_destination ||
                !form.value.type_approvisionnement ||
                !form.value.responsable_approvisionnement ||
                !form.value.date_approvisionnement ||
                !form.value.justification_approvisionnement
            ) {
                showMessage('Veuillez remplir tous les champs obligatoires pour un approvisionnement (origine, destination, type, responsable, date, justification).', { type: 'warning', title: 'Validation' });
                return false;
            }
            break;
        case 'Sortie pour usage interne':
            if (!form.value.service_demandeur || !form.value.responsable_service || !form.value.type_usage || !form.value.justification) {
                showMessage('Veuillez remplir tous les champs obligatoires pour une sortie interne (service, responsable, type d’usage, justification).', { type: 'warning', title: 'Validation' });
                return false;
            }
            break;
        case 'Correction':
        case 'Dépréciation':
            if (!form.value.type_correction || !form.value.responsable_correction || !form.value.date_constat || !form.value.commentaire_correction) {
                showMessage('Veuillez remplir tous les champs obligatoires (type, responsable, date de constat, commentaire).', { type: 'warning', title: 'Validation' });
                return false;
            }
            break;
        case 'Perte':
            if (!form.value.commentaire_perte || form.value.commentaire_perte.trim() === '') {
                showMessage('Veuillez préciser la nature et les circonstances de la perte.', { type: 'warning', title: 'Validation' });
                return false;
            }
            break;
        case 'Erreur de Comptage':
            if (
                form.value.stock_theorique === '' ||
                form.value.stock_theorique === null ||
                form.value.stock_physique === '' ||
                form.value.stock_physique === null ||
                !form.value.responsable_comptage ||
                !form.value.date_comptage ||
                !form.value.commentaire
            ) {
                showMessage('Veuillez remplir les stocks théorique et physique, le responsable, la date et la précision de l’erreur.', { type: 'warning', title: 'Validation' });
                return false;
            }
            break;
    }
    return true;
}

// Fonction pour obtenir les champs spécifiques au motif
function getMotifSpecificFields() {
    const fields = {};

    switch (form.value.motif) {
        case 'Vente commerciale':
        case 'Livraison Client':
        case 'Livraison client':
            fields.client = form.value.client;
            fields.numero_commande = form.value.numero_commande;
            fields.date_commande = form.value.date_commande;
            fields.mode_livraison = form.value.mode_livraison;
            break;
        case 'Vente Direct':
            fields.client = form.value.client;
            fields.numero_facture = form.value.numero_facture;
            fields.date_facture = form.value.date_facture;
            fields.mode_paiement = form.value.mode_paiement;
            break;
        case 'Retour fournisseur':
            fields.fournisseur = form.value.fournisseur;
            fields.numero_bon_retour = form.value.numero_bon_retour;
            fields.motif_retour_fournisseur = form.value.motif_retour_fournisseur;
            fields.etat_produit = form.value.etat_produit;
            fields.date_constat = form.value.date_constat;
            break;
        case 'Échantillon ou promotion':
        case 'Don commercial':
            fields.beneficiaire = form.value.beneficiaire;
            fields.responsable_service = form.value.responsable_service;
            fields.justification = form.value.justification;
            break;
        case 'Transfert':
            fields.entrepot_source = form.value.entrepot_source;
            fields.entrepot_destination = form.value.entrepot_destination;
            fields.responsable_transfert = form.value.responsable_transfert;
            fields.date_transfert = form.value.date_transfert;
            fields.motif_transfert = form.value.motif_transfert;
            break;
        case 'Sortie pour usage interne':
            fields.service_demandeur = form.value.service_demandeur;
            fields.responsable_service = form.value.responsable_service;
            fields.type_usage = form.value.type_usage;
            fields.justification = form.value.justification;
            break;
        case 'Correction':
        case 'Dépréciation':
            fields.type_correction = form.value.type_correction;
            fields.responsable_correction = form.value.responsable_correction;
            fields.date_constat = form.value.date_constat;
            fields.commentaire_correction = form.value.commentaire_correction;
            break;
        case 'Approvisionnement':
            fields.entrepot_source = form.value.entrepot_source;
            fields.entrepot_destination = form.value.entrepot_destination;
            fields.type_approvisionnement = form.value.type_approvisionnement;
            fields.responsable_approvisionnement = form.value.responsable_approvisionnement;
            fields.date_approvisionnement = form.value.date_approvisionnement;
            fields.justification_approvisionnement = form.value.justification_approvisionnement;
            break;
        case 'Perte':
            // Sauvegarder la précision de la perte dans le champ commentaire
            fields.commentaire = form.value.commentaire_perte;
            break;
        case 'Erreur de Comptage':
            fields.stock_theorique = form.value.stock_theorique;
            fields.stock_physique = form.value.stock_physique;
            fields.responsable_comptage = form.value.responsable_comptage;
            fields.date_comptage = form.value.date_comptage;
            fields.commentaire = form.value.commentaire;
            break;
    }

    return fields;
}

async function editSortie(s) {
    editedSortie.value = s;
    showAdd.value = true;

    const motifNormalise = s.motif === 'Livraison client' ? 'Livraison Client' : s.motif;

    form.value = {
        numero: s.numero,
        date: formatDateForInput(s.date_sortie),
        motif: motifNormalise,
        entrepot_id: s.entrepot_id,
        article_id: '',
        article_uuid: null,
        quantite: 0,
        multiplicateur: 1,
        // Charger les champs spécifiques au motif
        client: s.client || '',
        numero_commande: s.numero_commande || '',
        date_commande: formatDateForInput(s.date_commande || ''),
        mode_livraison: s.mode_livraison || '',
        numero_facture: s.numero_facture || '',
        date_facture: formatDateForInput(s.date_facture || ''),
        mode_paiement: s.mode_paiement || '',
        entrepot_source: s.entrepot_source || '',
        entrepot_destination: s.entrepot_destination || '',
        responsable_transfert: s.responsable_transfert || '',
        date_transfert: formatDateForInput(s.date_transfert || ''),
        motif_transfert: s.motif_transfert || '',
        service_demandeur: s.service_demandeur || '',
        responsable_service: s.responsable_service || '',
        type_usage: s.type_usage || '',
        justification: s.justification || '',
        type_approvisionnement: s.type_approvisionnement || '',
        responsable_approvisionnement: s.responsable_approvisionnement || '',
        date_approvisionnement: formatDateForInput(s.date_approvisionnement || ''),
        justification_approvisionnement: s.justification_approvisionnement || '',
        type_correction: s.type_correction || '',
        responsable_correction: s.responsable_correction || '',
        date_constat: formatDateForInput(s.date_constat || ''),
        commentaire_correction: s.commentaire_correction || '',
        // Charger le commentaire de perte depuis le champ commentaire si le motif est "Perte"
        commentaire_perte: s.motif === 'Perte' ? s.commentaire || '' : '',
        // Champs spécifiques pour Retour fournisseur
        fournisseur: s.fournisseur || '',
        numero_bon_retour: s.numero_bon_retour || '',
        motif_retour_fournisseur: s.motif_retour_fournisseur || '',
        etat_produit: s.etat_produit || '',
        // Champs spécifiques pour Échantillon / Don commercial
        beneficiaire: s.beneficiaire || '',
        // Champs spécifiques pour Erreur de Comptage
        stock_theorique: s.stock_theorique ?? '',
        stock_physique: s.stock_physique ?? '',
        responsable_comptage: s.responsable_comptage || '',
        date_comptage: formatDateForInput(s.date_comptage || ''),
        commentaire: s.motif === 'Erreur de Comptage' ? s.commentaire || '' : '',
        // Réinitialiser les stocks
        stock_origine: null,
        stock_destination: null,
    };

    lignesSortie.value = (s.lignes || []).map((ligne) => ({
        article_id: ligne.article_id,
        article_uuid: ligne.article_uuid ?? null,
        article_nom: ligne.article?.nom || getArticleNom(ligne.article_id),
        article_code: ligne.article?.code || '',
        quantite: Number(ligne.quantite || 0),
        quantite_saisie: Number(ligne.quantite || 0),
        type_saisie: 'piece',
        multiplicateur: 1,
    }));

    reinitialiserSaisieArticle();

    await Promise.all([ensureArticlesEtCategoriesLoaded(), ensureAgencesFormulaireLoaded()]);

    if (editedSortie.value?.id !== s.id) {
        return;
    }

    const agencesDisponibles = [...entrepots.value, ...toutesAgences.value];
    const trouverAgence = (agenceId) => {
        if (!agenceId) return null;

        const agence = agencesDisponibles.find((agenceItem) => Number(agenceItem.id) === Number(agenceId));
        if (agence) return agence;

        if (s.entrepot && Number(s.entrepot.id) === Number(agenceId)) {
            return s.entrepot;
        }

        return null;
    };

    selectedAgenceSource.value = null;
    agenceSourceSearch.value = '';
    selectedAgenceDestination.value = null;
    agenceDestinationSearch.value = '';
    selectedEntrepot.value = null;
    entrepotSearch.value = '';

    if (motifNormalise === 'Transfert' || motifNormalise === 'Approvisionnement') {
        const agenceSource = trouverAgence(s.entrepot_source || s.entrepot_id);
        selectedAgenceSource.value = agenceSource;
        agenceSourceSearch.value = agenceSource?.libelle || s.entrepot?.libelle || '';

        const agenceDestination = trouverAgence(s.entrepot_destination);
        selectedAgenceDestination.value = agenceDestination;
        agenceDestinationSearch.value = agenceDestination?.libelle || s.entrepotDestination?.libelle || '';
    } else {
        const entrepot = trouverAgence(s.entrepot_id);
        selectedEntrepot.value = entrepot;
        entrepotSearch.value = entrepot?.libelle || s.entrepot?.libelle || '';
    }
}

async function confirmDelete(id) {
    const ok = await showConfirm('Confirmer la suppression de cette sortie ?', {
        title: 'Supprimer la sortie',
        confirmText: 'Supprimer',
        cancelText: 'Annuler',
        type: 'warning',
    });
    if (!ok) return;
    axios
        .delete(`/sorties-stock/${id}`)
        .then(fetchSorties)
        .catch((error) => {
            if (error.response && error.response.status === 403) {
                showMessage(error.response?.data?.message || 'Une erreur est survenue.', { type: 'error', title: 'Erreur' });
            } else {
                showMessage('Erreur lors de la suppression.', { type: 'error', title: 'Erreur' });
            }
        });
}

function closeForm() {
    editedSortie.value = null;
    showAdd.value = false;
    lignesSortie.value = [];
    form.value = {
        numero: '',
        date: '',
        motif: '',
        entrepot_id: '',
        article_id: '',
        article_uuid: null,
        quantite: 0,
        multiplicateur: 1,
        // Réinitialiser tous les champs spécifiques
        client: '',
        numero_commande: '',
        date_commande: '',
        mode_livraison: '',
        numero_facture: '',
        date_facture: '',
        mode_paiement: '',
        entrepot_source: '',
        entrepot_destination: '',
        responsable_transfert: '',
        date_transfert: '',
        motif_transfert: '',
        service_demandeur: '',
        responsable_service: '',
        type_usage: '',
        justification: '',
        type_correction: '',
        responsable_correction: '',
        date_constat: '',
        commentaire_correction: '',
        type_approvisionnement: '',
        responsable_approvisionnement: '',
        date_approvisionnement: '',
        justification_approvisionnement: '',
        commentaire_perte: '',
        fournisseur: '',
        numero_bon_retour: '',
        motif_retour_fournisseur: '',
        etat_produit: '',
        beneficiaire: '',
        stock_theorique: '',
        stock_physique: '',
        responsable_comptage: '',
        date_comptage: '',
        commentaire: '',
    };
    // Réinitialiser la recherche d'articles
    articleSearch.value = '';
    selectedArticle.value = null;
    filteredArticles.value = [];
    showArticleDropdown.value = false;
    // Réinitialiser la recherche d'agences
    agenceSourceSearch.value = '';
    selectedAgenceSource.value = null;
    filteredAgencesSource.value = [];
    showAgenceSourceDropdown.value = false;
    agenceDestinationSearch.value = '';
    selectedAgenceDestination.value = null;
    filteredAgencesDestination.value = [];
    showAgenceDestinationDropdown.value = false;
    entrepotSearch.value = '';
    selectedEntrepot.value = null;
    filteredEntrepots.value = [];
    showEntrepotDropdown.value = false;
}

function construireFormulaireSortieVide(numero) {
    return {
        numero,
        date: new Date().toISOString().split('T')[0],
        motif: '',
        entrepot_id: '',
        article_id: '',
        article_uuid: null,
        quantite: 0,
        multiplicateur: 1,
        client: '',
        numero_commande: '',
        date_commande: '',
        mode_livraison: '',
        numero_facture: '',
        date_facture: '',
        mode_paiement: '',
        entrepot_source: '',
        entrepot_destination: '',
        responsable_transfert: '',
        date_transfert: '',
        motif_transfert: '',
        service_demandeur: '',
        responsable_service: '',
        type_usage: '',
        justification: '',
        type_correction: '',
        responsable_correction: '',
        date_constat: '',
        commentaire_correction: '',
        type_approvisionnement: '',
        responsable_approvisionnement: '',
        date_approvisionnement: '',
        justification_approvisionnement: '',
        commentaire_perte: '',
        fournisseur: '',
        numero_bon_retour: '',
        motif_retour_fournisseur: '',
        etat_produit: '',
        beneficiaire: '',
        stock_theorique: '',
        stock_physique: '',
        responsable_comptage: '',
        date_comptage: '',
        commentaire: '',
    };
}

function reinitialiserEtatFormulaireSortie() {
    articleSearch.value = '';
    selectedArticle.value = null;
    filteredArticles.value = [];
    showArticleDropdown.value = false;
    agenceSourceSearch.value = '';
    selectedAgenceSource.value = null;
    filteredAgencesSource.value = [];
    typeSaisie.value = 'piece';
    showAgenceSourceDropdown.value = false;
    agenceDestinationSearch.value = '';
    selectedAgenceDestination.value = null;
    filteredAgencesDestination.value = [];
    showAgenceDestinationDropdown.value = false;
    entrepotSearch.value = '';
    selectedEntrepot.value = null;
    filteredEntrepots.value = [];
    showEntrepotDropdown.value = false;
}

// Fonction pour initialiser le formulaire avec les valeurs par défaut
function initForm() {
    // Afficher immédiatement le formulaire avec un numéro local
    lignesSortie.value = [];
    form.value = construireFormulaireSortieVide(genererNumeroSortie('Sortie pour usage interne'));
    reinitialiserEtatFormulaireSortie();

    // Remplacer ensuite le numéro par celui généré côté serveur
    genererNumeroViaAPI('Sortie pour usage interne').then((numero) => {
        if (!editedSortie.value && showAdd.value && numero) {
            form.value.numero = numero;
        }
    });
}

// Fonction pour gérer le changement de motif
async function onMotifChange() {
    if (form.value.motif) {
        // Régénérer le numéro selon le nouveau motif
        const nouveauNumero = await genererNumeroViaAPI(form.value.motif);
        form.value.numero = nouveauNumero;

        // Réinitialiser les champs spécifiques au motif
        resetMotifSpecificFields();
    }
}

// Fonction pour réinitialiser les champs spécifiques au motif
function resetMotifSpecificFields() {
    form.value.client = '';
    form.value.numero_commande = '';
    form.value.date_commande = '';
    form.value.mode_livraison = '';
    form.value.numero_facture = '';
    form.value.date_facture = '';
    form.value.mode_paiement = '';
    form.value.entrepot_source = '';
    form.value.entrepot_destination = '';
    form.value.responsable_transfert = '';
    form.value.date_transfert = '';
    form.value.motif_transfert = '';
    form.value.service_demandeur = '';
    form.value.responsable_service = '';
    form.value.type_usage = '';
    form.value.justification = '';
    form.value.type_correction = '';
    form.value.responsable_correction = '';
    form.value.date_constat = '';
    form.value.commentaire_correction = '';
    form.value.commentaire_perte = '';
    form.value.type_approvisionnement = '';
    form.value.responsable_approvisionnement = '';
    form.value.date_approvisionnement = '';
    form.value.justification_approvisionnement = '';
    form.value.fournisseur = '';
    form.value.numero_bon_retour = '';
    form.value.motif_retour_fournisseur = '';
    form.value.etat_produit = '';
    form.value.beneficiaire = '';
    form.value.stock_theorique = '';
    form.value.stock_physique = '';
    form.value.responsable_comptage = '';
    form.value.date_comptage = '';
    form.value.commentaire = '';
}

function formatDate(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    const day = String(date.getDate()).padStart(2, '0');
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const year = date.getFullYear();
    return `${day}/${month}/${year}`;
}

// Fonction pour formater une date ISO en format yyyy-MM-dd pour les inputs type="date"
function formatDateForInput(dateString) {
    if (!dateString) return '';
    // Si c'est déjà au format yyyy-MM-dd, le retourner tel quel
    if (typeof dateString === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(dateString)) {
        return dateString;
    }
    // Sinon, convertir depuis ISO
    const date = new Date(dateString);
    if (isNaN(date.getTime())) return '';
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function formatMontant(montant) {
    if (!montant || montant === 0 || montant === null || montant === undefined) return '0';
    return trimDecimalZeros(parseFloat(montant).toFixed(2));
}

function formatQuantite(quantite) {
    if (!quantite || quantite === 0 || quantite === null || quantite === undefined) return '0';
    const qte = parseFloat(quantite);
    // Si c'est un nombre entier, l'afficher sans décimales
    if (qte % 1 === 0) {
        return qte.toString();
    }
    // Sinon, afficher avec 2 décimales maximum
    return qte.toFixed(2).replace(/\.?0+$/, '');
}

const imprimerDetailsSortie = (sortie) => {
    const sortieToPrint = sortie || selectedSortie.value;
    if (!sortieToPrint || !sortieToPrint.id) {
        if (window.$toast) {
            window.$toast.error('Aucune sortie sélectionnée');
        }
        return;
    }

    // Ouvrir le PDF dans un nouvel onglet pour téléchargement
    const url = getDownloadUrl(`/sorties-stock/${sortieToPrint.id}/pdf`);
    window.open(url, '_blank');
};

function showDetails(sortie) {
    selectedSortie.value = sortie;
    showDetailsModal.value = true;
}

// Fonctions pour le calcul des montants
const totalHT = computed(() => {
    // Si la facture a un montant HT, l'utiliser directement
    if (selectedSortie.value?.facture_montant_ht && parseFloat(selectedSortie.value.facture_montant_ht) > 0) {
        return parseFloat(selectedSortie.value.facture_montant_ht);
    }
    // Sinon, calculer depuis les lignes
    const total =
        selectedSortie.value?.lignes?.reduce((sum, ligne) => {
            // Utiliser le montant HT déjà calculé si disponible
            if (ligne.montant_ht !== undefined && ligne.montant_ht !== null && parseFloat(ligne.montant_ht) > 0) {
                return sum + parseFloat(ligne.montant_ht);
            }
            // Sinon, calculer depuis le prix unitaire et la quantité
            const prixUnitaire = parseFloat(ligne.prix_vente_ht || ligne.article?.prix_vente_ht || 0);
            const quantite = parseFloat(ligne.quantite || 0);
            const montantHT = quantite * prixUnitaire;
            const montantRemise = (montantHT * parseFloat(ligne.remise || 0)) / 100;
            return sum + (montantHT - montantRemise);
        }, 0) || 0;

    return total;
});

const totalRemises = computed(() => {
    return (
        selectedSortie.value?.lignes?.reduce((total, ligne) => {
            const prixUnitaire = ligne.prix_vente_ht || ligne.article?.prix_vente_ht || 0;
            const montantHT = (ligne.quantite || 0) * prixUnitaire;
            return total + (montantHT * (ligne.remise || 0)) / 100;
        }, 0) || 0
    );
});

const netHT = computed(() => {
    // Si la facture a un montant HT, l'utiliser directement
    if (selectedSortie.value?.facture_montant_ht && selectedSortie.value.facture_montant_ht > 0) {
        return selectedSortie.value.facture_montant_ht;
    }
    // Sinon, calculer depuis les lignes
    return totalHT.value - totalRemises.value;
});

const escompteMontant = computed(() => {
    // Si la facture a un escompte, le calculer depuis le montant HT
    if (selectedSortie.value?.facture_escompte && selectedSortie.value?.facture_montant_ht) {
        const baseApresRemise = selectedSortie.value.facture_montant_ht;
        return (baseApresRemise * selectedSortie.value.facture_escompte) / 100;
    }
    // Sinon, calculer depuis le net HT
    return (netHT.value * (selectedSortie.value?.facture_escompte || selectedSortie.value?.escompte || 0)) / 100;
});

const totalTVA = computed(() => {
    // Si la facture a un montant TVA, l'utiliser directement
    if (selectedSortie.value?.facture_montant_tva !== undefined && selectedSortie.value?.facture_montant_tva !== null) {
        return selectedSortie.value.facture_montant_tva;
    }
    // Sinon, calculer depuis les lignes
    return (
        selectedSortie.value?.lignes?.reduce((total, ligne) => {
            // Utiliser le montant TVA de la ligne si disponible
            if (ligne.montant_tva !== undefined && ligne.montant_tva !== null) {
                return total + ligne.montant_tva;
            }
            const montantHT = calculerMontantHT(ligne);
            const tauxTVA = ligne.tva || ligne.article?.tva || 0;
            return total + (montantHT * tauxTVA) / 100;
        }, 0) || 0
    );
});

const precompteMontant = computed(() => {
    // Si la facture a un montant précompte, l'utiliser directement
    if (selectedSortie.value?.facture_montant_precompte !== undefined && selectedSortie.value?.facture_montant_precompte !== null) {
        return selectedSortie.value.facture_montant_precompte;
    }
    // Sinon, calculer depuis le net HT
    const baseHT = netHT.value - escompteMontant.value;
    return (baseHT * (selectedSortie.value?.facture_precompte || selectedSortie.value?.precompte || 0)) / 100;
});

const totalTTC = computed(() => {
    // Si la facture a un montant TTC, l'utiliser directement
    if (selectedSortie.value?.facture_montant_ttc && selectedSortie.value.facture_montant_ttc > 0) {
        return selectedSortie.value.facture_montant_ttc;
    }
    // Sinon, calculer depuis les montants de la facture ou des lignes
    const baseHT = netHT.value;
    const tva = totalTVA.value;
    const precompte = precompteMontant.value;
    return baseHT + tva + precompte;
});

const detailsTVA = computed(() => {
    const details = {};

    // Si la facture a un montant TVA global, l'utiliser
    if (selectedSortie.value?.facture_montant_tva && parseFloat(selectedSortie.value.facture_montant_tva) > 0) {
        const tauxTVA = selectedSortie.value?.facture_tva || 0;
        if (tauxTVA > 0) {
            details[tauxTVA] = { montant: parseFloat(selectedSortie.value.facture_montant_tva) };
        }
    } else {
        // Sinon, calculer depuis les lignes
        selectedSortie.value?.lignes?.forEach((ligne) => {
            // Utiliser la TVA de la ligne si disponible, sinon celle de la facture
            const taux = parseFloat(ligne.tva || selectedSortie.value?.facture_tva || ligne.article?.tva || 0);
            if (taux > 0) {
                if (!details[taux]) {
                    details[taux] = { montant: 0 };
                }
                // Utiliser le montant TVA de la ligne si disponible
                if (ligne.montant_tva !== undefined && ligne.montant_tva !== null) {
                    details[taux].montant += parseFloat(ligne.montant_tva);
                } else {
                    const montantHT = calculerMontantHT(ligne);
                    details[taux].montant += (montantHT * taux) / 100;
                }
            }
        });
    }

    return details;
});

function calculerMontantHT(ligne) {
    // Si le montant HT est déjà calculé (depuis la facture), l'utiliser directement
    if (ligne.montant_ht !== undefined && ligne.montant_ht !== null) {
        return ligne.montant_ht;
    }

    // Sinon, calculer à partir du prix unitaire
    const prixUnitaire = ligne.prix_vente_ht || ligne.article?.prix_vente_ht || 0;
    const montantHT = (ligne.quantite || 0) * prixUnitaire;
    const montantRemise = (montantHT * (ligne.remise || 0)) / 100;
    return montantHT - montantRemise;
}

function calculerMontantTTC(ligne) {
    // Si le montant TTC est déjà calculé (depuis la facture), l'utiliser directement
    if (ligne.montant_ttc !== undefined && ligne.montant_ttc !== null) {
        return ligne.montant_ttc;
    }

    // Sinon, calculer à partir du montant HT
    const montantHT = calculerMontantHT(ligne);
    const tauxTVA = ligne.tva || ligne.article?.tva || 0;
    return montantHT + (montantHT * tauxTVA) / 100;
}

function calculerQuantiteTotale(sortie) {
    return (
        sortie.lignes?.reduce((total, ligne) => {
            return total + (parseFloat(ligne.quantite) || 0);
        }, 0) || 0
    );
}

// Fonction pour exporter les données
const exporter = async (format) => {
    try {
        // Afficher un indicateur de chargement

        // Construire l'URL avec les paramètres de tri et de filtrage
        const params = new URLSearchParams({
            sort_by: sortField.value,
            sort_direction: sortOrder.value,
        });

        // Ajouter les filtres
        if (filtre.value.recherche) {
            params.append('recherche', filtre.value.recherche);
        }
        if (filtre.value.statut) {
            params.append('statut', filtre.value.statut);
        }
        if (filtre.value.entrepot) {
            params.append('entrepot_id', filtre.value.entrepot);
        }
        if (filtre.value.motif) {
            params.append('motif', filtre.value.motif);
        }
        if (filtre.value.categorie) {
            params.append('categorie_id', filtre.value.categorie);
        }
        if (filtre.value.article) {
            params.append('article_id', filtre.value.article);
        }
        if (filtre.value.dateDebut) {
            params.append('date_debut', filtre.value.dateDebut);
        }
        if (filtre.value.dateFin) {
            params.append('date_fin', filtre.value.dateFin);
        }
        if (filtre.value.qteMin !== '' && filtre.value.qteMin !== null && filtre.value.qteMin !== undefined) {
            params.append('qte_min', filtre.value.qteMin);
        }
        if (filtre.value.qteMax !== '' && filtre.value.qteMax !== null && filtre.value.qteMax !== undefined) {
            params.append('qte_max', filtre.value.qteMax);
        }
        if (filtre.value.client) {
            params.append('client', filtre.value.client);
        }

        // Utiliser getDownloadUrl comme dans ListeMouvementsEntreeSortieStock pour garantir la bonne URL
        const url = getDownloadUrl(`/sorties-stock/export/${format}?${params.toString()}`);

        // Ouvrir l'URL dans une nouvelle fenêtre pour déclencher le téléchargement
        // Les cookies de session sont transmis automatiquement par le navigateur
        window.open(url, '_blank');
    } catch (error) {
        console.error("❌ Erreur lors de l'export:", error);
        showMessage(`Erreur lors de l'export ${format.toUpperCase()} : ${error.message}`, { type: 'error', title: 'Erreur' });
    }
};
</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
}

summary::-webkit-details-marker {
    display: none;
}

.action-menu-item {
    display: flex;
    width: 100%;
    align-items: center;
    gap: 0.75rem;
    border-radius: 0.5rem;
    padding: 0.5rem 0.75rem;
    text-align: left;
    font-size: 0.875rem;
    font-weight: 500;
    transition:
        background-color 150ms,
        color 150ms;
}

.action-menu-item:hover,
.action-menu-item:focus-visible {
    background-color: rgb(249 250 251);
    outline: none;
}
</style>
