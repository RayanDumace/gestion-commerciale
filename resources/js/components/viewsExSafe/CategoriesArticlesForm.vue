<template>
    <div class="mx-auto w-full max-w-[1600px] space-y-6 p-4 sm:p-6">
        <!-- En-tête -->
        <section
            class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-emerald-950 to-teal-900 p-6 text-white shadow-xl shadow-emerald-950/10 sm:p-8"
        >
            <div class="pointer-events-none absolute -top-24 -right-16 h-72 w-72 rounded-full bg-emerald-400/15 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-28 -left-16 h-72 w-72 rounded-full bg-teal-300/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-[11px] font-bold tracking-wider uppercase ring-1 ring-white/20"
                        >
                            <FolderTree class="h-3.5 w-3.5" />
                            Gestion de Stock
                        </span>
                        <span class="rounded-full bg-white/10 px-3 py-1.5 text-[11px] font-bold tracking-wider uppercase ring-1 ring-white/20">
                            Catalogue
                        </span>
                    </div>

                    <h1 class="mt-5 text-3xl leading-tight font-black tracking-tight sm:text-4xl">Familles d’articles</h1>
                    <p class="mt-3 text-sm leading-relaxed text-slate-300">
                        Organisez votre catalogue : familles, hiérarchie, conditionnements, responsables et règles de stock en un seul endroit.
                    </p>

                    <div class="mt-5 flex flex-wrap items-center gap-3 text-xs text-slate-300">
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/5 px-3 py-1.5 ring-1 ring-white/10">
                            <CircleCheck class="h-3.5 w-3.5 text-emerald-300" />
                            {{ statistiques.actives }} famille(s) active(s)
                        </span>
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/5 px-3 py-1.5 ring-1 ring-white/10">
                            <Package class="h-3.5 w-3.5 text-sky-300" />
                            {{ statistiques.totalArticles }} article(s) classé(s)
                        </span>
                        <span
                            v-if="statistiques.creeesAujourdhui > 0"
                            class="inline-flex items-center gap-2 rounded-full bg-lime-400/15 px-3 py-1.5 text-lime-200 ring-1 ring-lime-300/20"
                        >
                            <Sparkles class="h-3.5 w-3.5" />
                            {{ statistiques.creeesAujourdhui }} créée(s) aujourd’hui
                        </span>
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap gap-2">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-bold text-emerald-900 shadow-lg transition-transform hover:-translate-y-0.5"
                        @click="ouvrirModalAjout"
                    >
                        <Plus class="h-4 w-4" />
                        Nouvelle famille
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-3 text-sm font-bold text-white ring-1 ring-white/20 transition-colors hover:bg-white/20"
                        @click="exporterCategories"
                    >
                        <Download class="h-4 w-4" />
                        Exporter
                    </button>
                </div>
            </div>
        </section>

        <!-- Indicateurs -->
        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:shadow-md">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                        <FolderTree class="h-5 w-5" />
                    </div>
                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 uppercase">Total</span>
                </div>
                <p class="mt-3 text-2xl font-black text-slate-900">{{ statistiques.total }}</p>
                <p class="text-xs font-semibold text-slate-500">Familles enregistrées</p>
            </article>

            <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:shadow-md">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                        <CircleCheck class="h-5 w-5" />
                    </div>
                    <span class="rounded-full bg-sky-50 px-2.5 py-1 text-[10px] font-bold text-sky-700 uppercase">Actives</span>
                </div>
                <p class="mt-3 text-2xl font-black text-slate-900">{{ statistiques.actives }}</p>
                <p class="text-xs font-semibold text-slate-500">Familles opérationnelles</p>
            </article>

            <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:shadow-md">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100">
                        <Package class="h-5 w-5" />
                    </div>
                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-700 uppercase">Articles</span>
                </div>
                <p class="mt-3 text-2xl font-black text-slate-900">{{ statistiques.totalArticles }}</p>
                <p class="text-xs font-semibold text-slate-500">Articles classés</p>
            </article>

            <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:shadow-md">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-50 text-violet-600 ring-1 ring-violet-100">
                        <Layers3 class="h-5 w-5" />
                    </div>
                    <span class="rounded-full bg-violet-50 px-2.5 py-1 text-[10px] font-bold text-violet-700 uppercase">Couverture</span>
                </div>
                <p class="mt-3 text-2xl font-black text-slate-900">{{ statistiques.avecArticles }}</p>
                <p class="text-xs font-semibold text-slate-500">Familles avec articles</p>
            </article>
        </section>

        <!-- Indicateurs ERP -->
        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                    <Boxes class="h-4 w-4" />
                </div>
                <div>
                    <p class="text-sm font-black text-slate-900">{{ statistiques.hierarchiques }}</p>
                    <p class="text-[11px] font-semibold text-slate-500">Hiérarchiques</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                    <UserRoundCheck class="h-4 w-4" />
                </div>
                <div>
                    <p class="text-sm font-black text-slate-900">{{ statistiques.avecResponsable }}</p>
                    <p class="text-[11px] font-semibold text-slate-500">Avec responsable</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-sky-50 text-sky-600">
                    <RefreshCw class="h-4 w-4" />
                </div>
                <div>
                    <p class="text-sm font-black text-slate-900">{{ statistiques.synchronisees }}</p>
                    <p class="text-[11px] font-semibold text-slate-500">Synchronisées ERP</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-rose-50 text-rose-600">
                    <TriangleAlert class="h-4 w-4" />
                </div>
                <div>
                    <p class="text-sm font-black text-slate-900">{{ statistiques.avecAlerte }}</p>
                    <p class="text-[11px] font-semibold text-slate-500">Avec alerte stock</p>
                </div>
            </div>
        </section>

        <!-- Filtres -->
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/40">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3.5 sm:px-5">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                        <SlidersHorizontal class="h-4 w-4" />
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Recherche & filtres</h2>
                        <p class="text-[11px] text-slate-500">Affinez la liste des familles d’articles.</p>
                    </div>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-emerald-300 hover:text-emerald-700"
                    @click="reinitialiserFiltres"
                >
                    <RotateCcw class="h-3.5 w-3.5" />
                    Réinitialiser
                </button>
            </header>

            <div class="grid gap-3 p-4 sm:grid-cols-2 sm:px-5 sm:py-4 lg:grid-cols-4">
                <div>
                    <label :class="labelClass">Recherche</label>
                    <div class="relative">
                        <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input v-model="filtres.recherche" :class="[inputClass, 'pl-9']" placeholder="Nom, code, description…" />
                    </div>
                </div>
                <div>
                    <label :class="labelClass">Type d’élément</label>
                    <select v-model="filtres.type_element" :class="inputClass">
                        <option value="">Tous les types</option>
                        <option value="marchandise">Marchandise</option>
                        <option value="matiere_premiere">Matière première</option>
                        <option value="produit_fini">Produit fini</option>
                        <option value="emballage">Emballage</option>
                        <option value="service">Service</option>
                        <option value="autre">Autre</option>
                    </select>
                </div>
                <div>
                    <label :class="labelClass">Statut</label>
                    <select v-model="filtres.statut" :class="inputClass">
                        <option value="">Tous les statuts</option>
                        <option value="actif">Actif</option>
                        <option value="inactif">Inactif</option>
                    </select>
                </div>
                <div>
                    <label :class="labelClass">Conditionnement</label>
                    <select v-model="filtres.conditionnement" :class="inputClass">
                        <option value="">Tous les conditionnements</option>
                        <option v-for="conditionnement in conditionnements" :key="conditionnement.id" :value="conditionnement.conditionnement">
                            {{ conditionnement.conditionnement }} — {{ conditionnement.libelle }} ×
                            {{ displayNumber(conditionnement.multiplicateur) }}
                        </option>
                    </select>
                </div>
                <div>
                    <label :class="labelClass">Date de début</label>
                    <input v-model="filtres.date_debut" type="date" :class="inputClass" @change="handleDateChange" />
                </div>
                <div>
                    <label :class="labelClass">Date de fin</label>
                    <input v-model="filtres.date_fin" type="date" :class="inputClass" @change="handleDateChange" />
                </div>
                <div class="flex items-end sm:col-span-2">
                    <label
                        class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 transition hover:border-emerald-300"
                    >
                        <input
                            v-model="filtres.crees_aujourdhui"
                            type="checkbox"
                            class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                            @change="handleCreesAujourdhuiChange"
                        />
                        <span class="text-xs font-semibold text-slate-600">Uniquement les familles créées aujourd’hui</span>
                    </label>
                </div>
            </div>
        </section>

        <!-- Liste des familles -->
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/40">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3.5 sm:px-5">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Familles enregistrées</h2>
                    <p class="text-[11px] text-slate-500">{{ pagination.total }} résultat(s) au total</p>
                </div>
                <span v-if="categoriesLoading" class="inline-flex items-center gap-2 text-[11px] font-semibold text-emerald-600">
                    <RefreshCw class="h-3.5 w-3.5 animate-spin" />
                    Actualisation…
                </span>
            </header>

            <div class="overflow-x-auto pb-24">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th class="px-4 py-3">Référence</th>
                            <th class="px-4 py-3">Libellé</th>
                            <th class="px-4 py-3">Parent</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Conditionnement</th>
                            <th class="px-4 py-3 text-center">Articles</th>
                            <th class="px-4 py-3 text-center">Statut</th>
                            <th class="px-4 py-3">Responsable</th>
                            <th class="px-4 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="categorie in categoriesFiltrees" :key="categorie.id" class="transition-colors hover:bg-emerald-50/40">
                            <td class="px-4 py-3">
                                <span class="rounded-lg bg-slate-100 px-2 py-1 font-mono text-xs font-semibold text-slate-700">{{
                                    categorie.code
                                }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-800">{{ categorie.libelle }}</p>
                                <p v-if="categorie.description" class="mt-0.5 line-clamp-1 text-[11px] text-slate-400">{{ categorie.description }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <div v-if="categorie.categorie_parente" class="text-xs">
                                    <span class="font-mono font-semibold text-slate-500">{{ categorie.categorie_parente.code }}</span>
                                    <span class="ml-1.5 text-slate-600">{{ categorie.categorie_parente.libelle }}</span>
                                </div>
                                <span v-else class="text-xs text-slate-300 italic">Aucune</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2.5 py-1 text-[11px] font-bold" :class="getTypeBadgeClass(categorie.type_element)">
                                    {{ getTypeLabel(categorie.type_element) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2.5 py-1 text-[11px] font-bold"
                                    :class="getConditionnementClass(categorie.conditionnement)"
                                >
                                    {{ getConditionnementLabel(categorie.conditionnement) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span
                                    class="inline-flex h-7 min-w-7 items-center justify-center rounded-lg bg-slate-100 px-2 text-xs font-black text-slate-700"
                                >
                                    {{ categorie.articles_count || 0 }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold"
                                    :class="categorie.actif ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full" :class="categorie.actif ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                                    {{ categorie.actif ? 'Actif' : 'Inactif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span v-if="categorie.responsable" class="text-xs font-medium text-slate-600">
                                    {{ categorie.responsable.name || categorie.responsable.email || 'N/A' }}
                                </span>
                                <span v-else class="text-xs text-slate-300 italic">Non assigné</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <details class="category-actions-menu group relative inline-block text-left">
                                    <summary
                                        class="flex h-9 w-9 cursor-pointer list-none items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
                                        :aria-label="`Actions de la famille ${categorie.libelle}`"
                                        title="Plus d'actions"
                                    >
                                        <EllipsisVertical class="h-5 w-5" aria-hidden="true" />
                                    </summary>
                                    <div
                                        class="absolute right-0 z-50 mt-2 w-48 overflow-hidden rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl"
                                    >
                                        <button
                                            type="button"
                                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-xs font-semibold text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-700 focus-visible:bg-emerald-50 focus-visible:outline-none"
                                            @click="
                                                closeActionMenu($event);
                                                voirDetailsCategorie(categorie);
                                            "
                                        >
                                            <Eye class="h-4 w-4" aria-hidden="true" />
                                            Voir les détails
                                        </button>
                                        <button
                                            type="button"
                                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-xs font-semibold text-slate-700 transition hover:bg-sky-50 hover:text-sky-700 focus-visible:bg-sky-50 focus-visible:outline-none"
                                            @click="
                                                closeActionMenu($event);
                                                editerCategorie(categorie);
                                            "
                                        >
                                            <Pencil class="h-4 w-4" aria-hidden="true" />
                                            Modifier
                                        </button>
                                        <button
                                            type="button"
                                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-xs font-semibold text-rose-600 transition hover:bg-rose-50 focus-visible:bg-rose-50 focus-visible:outline-none"
                                            @click="
                                                closeActionMenu($event);
                                                supprimerCategorie(categorie);
                                            "
                                        >
                                            <Trash2 class="h-4 w-4" aria-hidden="true" />
                                            Supprimer
                                        </button>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div
                    v-if="!categoriesLoading && categoriesFiltrees.length === 0"
                    class="flex flex-col items-center justify-center px-4 py-14 text-center"
                >
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <FolderTree class="h-7 w-7" />
                    </div>
                    <p class="mt-4 text-sm font-bold text-slate-700">Aucune famille trouvée</p>
                    <p class="mt-1 text-xs text-slate-500">Essayez de modifier vos critères de recherche.</p>
                    <button
                        type="button"
                        class="mt-4 inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-emerald-300 hover:text-emerald-700"
                        @click="reinitialiserFiltres"
                    >
                        <RotateCcw class="h-3.5 w-3.5" />
                        Réinitialiser les filtres
                    </button>
                </div>

                <div v-if="categoriesLoading" class="flex items-center justify-center gap-2 py-10 text-xs font-semibold text-slate-400">
                    <RefreshCw class="h-4 w-4 animate-spin" />
                    Chargement des familles…
                </div>
            </div>

            <PaginationSimple :pagination="paginationMeta" :disabled="categoriesLoading" label="famille(s)" @change="allerPage" />
        </section>

        <!-- Modales -->
        <Teleport to="body">
            <!-- Ajout / modification -->
            <Transition name="drawer-fade">
                <div
                    v-if="showModal"
                    class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-950/45 p-3 backdrop-blur-[2px] sm:p-6"
                    @click.self="fermerModal"
                >
                    <Transition name="drawer-slide" appear>
                        <div
                            v-if="showModal"
                            class="mx-auto mt-8 mb-6 flex w-full max-w-5xl flex-col overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-2xl shadow-slate-900/20 sm:mt-10 sm:mb-8"
                        >
                            <header class="relative overflow-hidden border-b border-emerald-800/20 bg-gradient-to-r from-emerald-700 via-emerald-700 to-teal-600 px-6 py-6 text-white sm:px-7">
                                <div class="pointer-events-none absolute -top-10 right-10 h-32 w-32 rounded-full bg-white/10 blur-2xl"></div>
                                <div class="pointer-events-none absolute -bottom-12 left-20 h-32 w-32 rounded-full bg-teal-200/10 blur-2xl"></div>
                                <div class="relative flex items-start justify-between gap-4">
                                    <div class="flex min-w-0 items-start gap-4">
                                        <div class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/12 ring-1 ring-white/20 sm:flex">
                                            <FolderTree class="h-6 w-6" />
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="inline-flex items-center rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-bold tracking-wider uppercase ring-1 ring-white/15">
                                                    Catalogue
                                                </span>
                                                <span class="inline-flex items-center rounded-full bg-emerald-950/20 px-2.5 py-1 text-[10px] font-bold tracking-wider uppercase ring-1 ring-white/10">
                                                    {{ isEditing ? 'Modification' : 'Nouvelle famille' }}
                                                </span>
                                            </div>
                                            <h3 class="mt-3 text-2xl font-black tracking-tight sm:text-[28px]">{{ isEditing ? 'Modifier la famille' : 'Créer une famille d’articles' }}</h3>
                                            <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-emerald-50/85">
                                                Structurez l’identité, les paramètres de valorisation, l’analytique et les règles de gestion.
                                            </p>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white ring-1 ring-white/10 transition hover:bg-white/20"
                                        aria-label="Fermer"
                                        @click="fermerModal"
                                    >
                                        <X class="h-5 w-5" />
                                    </button>
                                </div>
                            </header>

                            <div class="bg-slate-100/70 p-4 sm:p-5">
                                <div class="-mx-4 -mt-4 mb-4 border-b border-slate-200/80 bg-white/95 px-4 py-3 sm:-mx-5 sm:-mt-5 sm:px-5">
                                    <div class="flex gap-2 overflow-x-auto pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                                        <button type="button" class="inline-flex shrink-0 items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100" @click="document.getElementById('sec-identification')?.scrollIntoView({behavior:'smooth',block:'start'})"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-600 text-[10px] font-bold text-white">1</span>Identification</button>
                                        <button type="button" class="inline-flex shrink-0 items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-sky-200 hover:bg-sky-50 hover:text-sky-800" @click="document.getElementById('sec-parametres')?.scrollIntoView({behavior:'smooth',block:'start'})"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-sky-100 text-[10px] font-bold text-sky-700">2</span>Paramètres</button>
                                        <button type="button" class="inline-flex shrink-0 items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-violet-200 hover:bg-violet-50 hover:text-violet-800" @click="document.getElementById('sec-analytique')?.scrollIntoView({behavior:'smooth',block:'start'})"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-violet-100 text-[10px] font-bold text-violet-700">3</span>Analytique</button>
                                        <button type="button" class="inline-flex shrink-0 items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-amber-200 hover:bg-amber-50 hover:text-amber-800" @click="document.getElementById('sec-remises')?.scrollIntoView({behavior:'smooth',block:'start'})"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-amber-100 text-[10px] font-bold text-amber-700">4</span>Remises</button>
                                        <button type="button" class="inline-flex shrink-0 items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-800" @click="document.getElementById('sec-lots')?.scrollIntoView({behavior:'smooth',block:'start'})"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-teal-100 text-[10px] font-bold text-teal-700">5</span>Lots</button>
                                        <button type="button" class="inline-flex shrink-0 items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-100 hover:text-slate-800" @click="document.getElementById('sec-organisation')?.scrollIntoView({behavior:'smooth',block:'start'})"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-slate-100 text-[10px] font-bold text-slate-700">6</span>Organisation</button>
                                    </div>
                                </div>
                                <form id="formulaire-famille" class="space-y-4" @submit.prevent="sauvegarderCategorie">
                                    <!-- Volet 1 : Identification -->
                                    <section id="sec-identification" class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/40">
                                        <div class="border-b border-slate-100 bg-slate-50/50 px-5 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100">
                                                    <FolderTree class="h-4 w-4" />
                                                </div>
                                                <div>
                                                    <p class="text-[11px] font-bold tracking-wider text-emerald-700 uppercase">Volet 1</p>
                                                    <h4 class="text-sm font-bold text-slate-900">Identification</h4>
                                                    <p class="text-xs text-slate-500">Code, libellé, type d’élément et conditionnement.</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="space-y-4 p-5">
                                            <div class="grid gap-4 sm:grid-cols-2">
                                                <div>
                                                    <div class="mb-1.5 flex items-center justify-between gap-2">
                                                        <label class="block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Code <span class="text-rose-500">*</span></label>
                                                        <button type="button" class="text-[11px] font-semibold text-emerald-700 hover:text-emerald-800 hover:underline" @click="regenererCode">
                                                            Générer automatiquement
                                                        </button>
                                                    </div>
                                                    <input
                                                        v-model="form.code"
                                                        type="text"
                                                        required
                                                        :class="[inputClass, 'font-mono uppercase', codeDejaUtilise ? '!border-amber-300 !bg-amber-50/40 focus:!border-amber-400 focus:!ring-amber-100' : '']"
                                                        placeholder="Ex : MCH-PAMP"
                                                        @input="onCodeManualInput"
                                                    />
                                                    <p v-if="!codeDejaUtilise" class="mt-1.5 text-[11px] text-slate-400">
                                                        Code court généré depuis le type + libellé (modifiable, unique).
                                                    </p>
                                                    <div v-else class="mt-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5">
                                                        <p class="text-[11px] font-semibold text-amber-800">Ce code existe déjà.</p>
                                                        <p class="mt-0.5 text-[11px] text-amber-700">Vous pouvez valider l’incrémentation proposée ou saisir un autre code.</p>
                                                        <div class="mt-2 flex flex-wrap items-center gap-2">
                                                            <button
                                                                type="button"
                                                                class="inline-flex items-center rounded-lg bg-amber-600 px-2.5 py-1.5 text-[11px] font-semibold text-white transition hover:bg-amber-700"
                                                                @click="incrementerCode"
                                                            >
                                                                Utiliser {{ suggestionCodeIncremente }}
                                                            </button>
                                                            <span class="text-[11px] text-amber-700">ou modifiez le code manuellement.</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div>
                                                    <label :class="labelClass">Libellé <span class="text-rose-500">*</span></label>
                                                    <AutoSuggestInput
                                                        v-model="form.libelle"
                                                        :suggestions="suggestionsLibelles"
                                                        placeholder="Ex : Matières premières"
                                                        required
                                                        @suggestion-selected="onSuggestionSelected"
                                                    />
                                                </div>
                                            </div>

                                            <div class="grid gap-4 sm:grid-cols-2">
                                                <div>
                                                    <label :class="labelClass">Type d’élément <span class="text-rose-500">*</span></label>
                                                    <select v-model="form.type_element" required :class="inputClass" @change="onTypeElementChange">
                                                        <option value="">Sélectionner un type</option>
                                                        <option v-for="type in typesElementsOptions" :key="type.type_element" :value="type.type_element">
                                                            {{ type.libelle }}
                                                        </option>
                                                    </select>
                                                    <p class="mt-1.5 text-[11px] text-slate-400">Le type détermine le compte général proposé par défaut.</p>
                                                </div>
                                                <div>
                                                    <label :class="labelClass">Conditionnement</label>
                                                    <select v-model="form.conditionnement_id" :class="inputClass">
                                                        <option value="">Aucun conditionnement</option>
                                                        <option v-for="conditionnement in conditionnements" :key="conditionnement.id" :value="conditionnement.id">
                                                            {{ conditionnement.conditionnement }} — {{ conditionnement.libelle }} × {{ displayNumber(conditionnement.multiplicateur) }}
                                                        </option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div>
                                                <label :class="labelClass">Description</label>
                                                <textarea
                                                    v-model="form.description"
                                                    rows="3"
                                                    :class="inputClass"
                                                    placeholder="Description de la famille, usage, particularités…"
                                                ></textarea>
                                            </div>
                                        </div>
                                    </section>

                                    <!-- Volet 2 : Paramètres -->
                                    <section id="sec-parametres" class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/40">
                                        <div class="border-b border-slate-100 bg-slate-50/50 px-5 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-700 ring-1 ring-sky-100">
                                                    <SlidersHorizontal class="h-4 w-4" />
                                                </div>
                                                <div>
                                                    <p class="text-[11px] font-bold tracking-wider text-sky-700 uppercase">Volet 2</p>
                                                    <h4 class="text-sm font-bold text-slate-900">Paramètres</h4>
                                                    <p class="text-xs text-slate-500">Péremption, valorisation, compte général et règles de stock.</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="space-y-5 p-5">
                                            <div class="grid gap-4 sm:grid-cols-2">
                                                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                                                    <label class="flex cursor-pointer items-start gap-3">
                                                        <input
                                                            v-model="form.perissable"
                                                            type="checkbox"
                                                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                                        />
                                                        <div>
                                                            <span class="block text-sm font-semibold text-slate-800">Article périssable</span>
                                                            <span class="mt-1 block text-xs leading-relaxed text-slate-500">Active le suivi de la durée de conservation / péremption.</span>
                                                        </div>
                                                    </label>
                                                    <div class="mt-4">
                                                        <label :class="labelClass">Période de péremption (jours)</label>
                                                        <input
                                                            v-model="form.duree_conservation"
                                                            type="number"
                                                            min="0"
                                                            :disabled="!form.perissable"
                                                            :class="[inputClass, !form.perissable ? 'cursor-not-allowed bg-slate-100 text-slate-400' : '']"
                                                            placeholder="Ex : 180"
                                                        />
                                                    </div>
                                                </div>

                                                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                                                    <label :class="labelClass">Méthode de valorisation</label>
                                                    <select v-model="form.methode_valorisation" :class="inputClass">
                                                        <option v-for="methode in methodesValorisation" :key="methode.value" :value="methode.value">
                                                            {{ methode.label }}
                                                        </option>
                                                    </select>
                                                    <p class="mt-2 text-[11px] leading-relaxed text-slate-500">
                                                        {{ methodesValorisation.find((m) => m.value === form.methode_valorisation)?.description || 'Choisissez la méthode utilisée pour valoriser les sorties de stock.' }}
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="grid gap-4 sm:grid-cols-2">
                                                <div class="relative">
                                                    <label :class="labelClass">N° compte général</label>
                                                    <div class="relative">
                                                        <input
                                                            v-model="form.compte_comptable"
                                                            type="text"
                                                            :class="[inputClass, 'pr-10 font-mono']"
                                                            placeholder="Rechercher ou saisir un compte…"
                                                            @focus="showComptesSuggestions = true"
                                                            @blur="setTimeout(() => (showComptesSuggestions = false), 150)"
                                                        />
                                                        <Search class="pointer-events-none absolute top-1/2 right-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                                    </div>
                                                    <div
                                                        v-if="showComptesSuggestions && comptesSuggeres.length"
                                                        class="absolute z-20 mt-1 max-h-52 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl"
                                                    >
                                                        <button
                                                            v-for="compte in comptesSuggeres"
                                                            :key="compte.type + '-' + compte.code"
                                                            type="button"
                                                            class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm transition hover:bg-emerald-50"
                                                            @mousedown.prevent="selectionnerCompte(compte.code)"
                                                        >
                                                            <span>
                                                                <span class="font-mono font-semibold text-slate-800">{{ compte.code }}</span>
                                                                <span class="ml-2 text-slate-500">{{ compte.libelle }}</span>
                                                            </span>
                                                            <span class="text-[10px] font-semibold uppercase text-slate-400">{{ compte.type }}</span>
                                                        </button>
                                                    </div>
                                                    <p class="mt-1.5 text-[11px] text-slate-400">
                                                        Défaut selon le type : <span class="font-mono font-semibold text-slate-600">{{ compteParDefautPourType(form.type_element) || '—' }}</span>.
                                                        <button type="button" class="font-semibold text-emerald-700 hover:underline" @click="form.compte_comptable = compteParDefautPourType(form.type_element)">
                                                            Réappliquer
                                                        </button>
                                                    </p>
                                                </div>
                                                <div>
                                                    <label :class="labelClass">Conditions de stockage</label>
                                                    <select v-model="form.conditions_stockage" :class="inputClass">
                                                        <option value="">Aucune condition spéciale</option>
                                                        <option value="temperature_controlee">Température contrôlée</option>
                                                        <option value="refrigeration">Réfrigération</option>
                                                        <option value="congelation">Congélation</option>
                                                        <option value="secheresse">Sécheresse</option>
                                                        <option value="humidite_controlee">Humidité contrôlée</option>
                                                        <option value="obscurite">Obscurité</option>
                                                        <option value="ventilation">Ventilation</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="grid gap-4 sm:grid-cols-2">
                                                <div>
                                                    <label :class="labelClass">Seuil d’alerte</label>
                                                    <input v-model="form.seuil_alerte" type="number" min="0" :class="inputClass" placeholder="0" />
                                                </div>
                                                <div>
                                                    <label :class="labelClass">Stock maximum</label>
                                                    <input v-model="form.stock_maximum" type="number" min="0" :class="inputClass" placeholder="0" />
                                                </div>
                                            </div>
                                        </div>
                                    </section>

                                    <!-- Volet 3 : Analytique -->
                                    <section id="sec-analytique" class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/40">
                                        <div class="border-b border-slate-100 bg-slate-50/50 px-5 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-violet-50 text-violet-700 ring-1 ring-violet-100">
                                                    <Layers3 class="h-4 w-4" />
                                                </div>
                                                <div>
                                                    <p class="text-[11px] font-bold tracking-wider text-violet-700 uppercase">Volet 3</p>
                                                    <h4 class="text-sm font-bold text-slate-900">Section analytique</h4>
                                                    <p class="text-xs text-slate-500">Axe d’analyse pour le suivi comptable/gestion (centre, activité, projet…).</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="grid gap-4 p-5 sm:grid-cols-2">
                                            <div>
                                                <label :class="labelClass">Code analytique</label>
                                                <input
                                                    v-model="form.code_analytique"
                                                    type="text"
                                                    :class="[inputClass, 'font-mono uppercase']"
                                                    placeholder="Ex : AXE-VENTES / 90-001"
                                                />
                                                <p class="mt-1.5 text-[11px] text-slate-400">Code de l’axe ou de la section analytique associée.</p>
                                            </div>
                                            <div>
                                                <label :class="labelClass">Section / libellé analytique</label>
                                                <input
                                                    v-model="form.section_analytique"
                                                    type="text"
                                                    :class="inputClass"
                                                    placeholder="Ex : Activité commerciale, Agence Douala…"
                                                />
                                            </div>
                                            <div class="sm:col-span-2 rounded-xl border border-violet-100 bg-violet-50/50 px-4 py-3 text-xs leading-relaxed text-violet-800">
                                                L’analytique permet de ventiler les charges/produits de cette famille par centre de coût, activité ou projet (utile pour le contrôle de gestion). Laissez vide si non utilisé.
                                            </div>
                                        </div>
                                    </section>

                                    <!-- Volet 4 : Remises -->
                                    <section id="sec-remises" class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/40">
                                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/50 px-5 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-700 ring-1 ring-amber-100">
                                                    <BadgePercent class="h-4 w-4" />
                                                </div>
                                                <div>
                                                    <p class="text-[11px] font-bold tracking-wider text-amber-700 uppercase">Volet 4</p>
                                                    <h4 class="text-sm font-bold text-slate-900">Remises applicables</h4>
                                                    <p class="text-xs text-slate-500">Définissez zéro, une ou plusieurs remises autorisées pour cette famille.</p>
                                                </div>
                                            </div>
                                            <button
                                                type="button"
                                                class="inline-flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-800 transition hover:bg-amber-100"
                                                @click="ajouterRemise"
                                            >
                                                <Plus class="h-3.5 w-3.5" />
                                                Ajouter
                                            </button>
                                        </div>
                                        <div class="p-5">
                                            <div v-if="!form.remises_autorisees.length" class="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-6 text-center">
                                                <p class="text-sm font-medium text-slate-700">Aucune remise configurée</p>
                                                <p class="mt-1 text-xs text-slate-500">Ajoutez une remise si cette famille autorise des réductions (commerciale, promotion, volume…).</p>
                                            </div>
                                            <div v-else class="space-y-3">
                                                <div
                                                    v-for="(remise, index) in form.remises_autorisees"
                                                    :key="index"
                                                    class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50/50 p-3 sm:grid-cols-[1.2fr_1fr_0.7fr_0.7fr_auto] sm:items-end"
                                                >
                                                    <div>
                                                        <label :class="labelClass">Taux de remise</label>
                                                        <select v-model="remise.taux_remise_id" :class="inputClass" @change="onTauxRemiseChange(remise)">
                                                            <option value="">Sélectionner un taux</option>
                                                            <option v-for="taux in tauxRemises" :key="taux.id" :value="taux.id">
                                                                {{ taux.code ? taux.code + ' — ' : '' }}{{ taux.libelle }}{{ taux.taux_remise ? ' (' + taux.taux_remise + (taux.type_remise === 'montant_fixe' ? ' FCFA' : '%') + ')' : '' }}
                                                            </option>
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label :class="labelClass">Libellé</label>
                                                        <input v-model="remise.libelle" type="text" :class="inputClass" placeholder="Libellé de la remise" />
                                                    </div>
                                                    <div>
                                                        <label :class="labelClass">Mode</label>
                                                        <select v-model="remise.type" :class="inputClass">
                                                            <option value="pourcentage">%</option>
                                                            <option value="montant">Montant</option>
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label :class="labelClass">Valeur</label>
                                                        <input v-model="remise.valeur" type="number" min="0" step="0.01" :class="inputClass" placeholder="0" />
                                                    </div>
                                                    <button
                                                        type="button"
                                                        class="inline-flex h-10 items-center justify-center rounded-xl border border-rose-200 bg-white px-3 text-rose-600 transition hover:bg-rose-50"
                                                        title="Supprimer la remise"
                                                        @click="supprimerRemise(index)"
                                                    >
                                                        <Trash2 class="h-4 w-4" />
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </section>

                                    <!-- Volet 5 : Lots -->
                                    <section id="sec-lots" class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/40">
                                        <div class="border-b border-slate-100 bg-slate-50/50 px-5 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-teal-700 ring-1 ring-teal-100">
                                                    <Boxes class="h-4 w-4" />
                                                </div>
                                                <div>
                                                    <p class="text-[11px] font-bold tracking-wider text-teal-700 uppercase">Volet 5</p>
                                                    <h4 class="text-sm font-bold text-slate-900">Gestion des lots</h4>
                                                    <p class="text-xs text-slate-500">Activez la traçabilité par lot pour les articles de cette famille.</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="space-y-4 p-5">
                                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                                                <input
                                                    v-model="form.gestion_lot"
                                                    type="checkbox"
                                                    :disabled="form.type_element === 'service'"
                                                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 disabled:cursor-not-allowed"
                                                />
                                                <div>
                                                    <span class="block text-sm font-semibold text-slate-800">Gérer cette famille en lots</span>
                                                    <span class="mt-1 block text-xs leading-relaxed text-slate-500">
                                                        Permet de suivre les entrées/sorties par numéro de lot (utile pour la traçabilité, la péremption et les rappels).
                                                    </span>
                                                    <span v-if="form.type_element === 'service'" class="mt-2 block text-xs font-medium text-amber-700">Non applicable aux services.</span>
                                                </div>
                                            </label>

                                            <div class="grid gap-4 sm:grid-cols-2">
                                                <div>
                                                    <label :class="labelClass">Préfixe de lot</label>
                                                    <input
                                                        v-model="form.prefixe_lot"
                                                        type="text"
                                                        :disabled="!form.gestion_lot"
                                                        :class="[inputClass, 'font-mono uppercase', !form.gestion_lot ? 'cursor-not-allowed bg-slate-100 text-slate-400' : '']"
                                                        placeholder="Ex : LOT-MP"
                                                    />
                                                    <p class="mt-1.5 text-[11px] text-slate-400">Préfixe utilisé lors de la génération des numéros de lot.</p>
                                                </div>
                                                <div class="rounded-xl border border-teal-100 bg-teal-50/50 px-4 py-3 text-xs leading-relaxed text-teal-800">
                                                    <p class="font-semibold">Logique lot (quand activée)</p>
                                                    <ul class="mt-1.5 list-inside list-disc space-y-1">
                                                        <li>Numéro de lot obligatoire à l’entrée en stock.</li>
                                                        <li>Traçabilité par lot en entrée/sortie/inventaire.</li>
                                                        <li>FEFO recommandé si la famille est périssable.</li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    </section>

                                    <!-- Volet 6 : Organisation & système -->
                                    <section id="sec-organisation" class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/40">
                                        <div class="border-b border-slate-100 bg-slate-50/50 px-5 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-700 ring-1 ring-slate-200">
                                                    <ShieldCheck class="h-4 w-4" />
                                                </div>
                                                <div>
                                                    <p class="text-[11px] font-bold tracking-wider text-slate-600 uppercase">Volet 6</p>
                                                    <h4 class="text-sm font-bold text-slate-900">Organisation & système</h4>
                                                    <p class="text-xs text-slate-500">Hiérarchie, responsable, tags et activation.</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="space-y-4 p-5">
                                            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                                                <div>
                                                    <label :class="labelClass">Famille parente</label>
                                                    <select v-model="form.categorie_parente_id" :class="inputClass">
                                                        <option value="">Aucune famille parente</option>
                                                        <option v-for="cat in categoriesDisponibles" :key="cat.id" :value="cat.id">
                                                            {{ cat.code }} — {{ cat.libelle }}
                                                        </option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label :class="labelClass">Responsable</label>
                                                    <input
                                                        v-model="form.responsable_nom"
                                                        type="text"
                                                        :class="inputClass"
                                                        placeholder="Nom du responsable"
                                                    />
                                                </div>
                                                <div>
                                                    <label :class="labelClass">Coordonnées responsable</label>
                                                    <input
                                                        v-model="form.responsable_contact"
                                                        type="text"
                                                        :class="inputClass"
                                                        placeholder="Téléphone / email"
                                                    />
                                                </div>
                                                <div>
                                                    <label :class="labelClass">Niveau hiérarchique</label>
                                                    <input v-model="form.niveau_hierarchique" type="number" min="1" max="10" :class="inputClass" placeholder="1" />
                                                </div>
                                            </div>

                                            <div class="grid gap-4 sm:grid-cols-2">
                                                <div>
                                                    <label :class="labelClass">Tags / mots-clés</label>
                                                    <input v-model="form.tags" type="text" :class="inputClass" placeholder="tag1, tag2, tag3…" />
                                                </div>
                                                <div>
                                                    <label :class="labelClass">Notes internes</label>
                                                    <textarea v-model="form.notes_internes" rows="3" :class="inputClass" placeholder="Notes pour l’équipe…"></textarea>
                                                </div>
                                            </div>

                                            <div class="flex flex-wrap gap-5 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                                                <label class="flex cursor-pointer items-center gap-2.5">
                                                    <input v-model="form.actif" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                                                    <span class="text-sm font-semibold text-slate-700">Famille active</span>
                                                </label>
                                                <label class="flex cursor-pointer items-center gap-2.5">
                                                    <input v-model="form.synchronisation_erp" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                                                    <span class="text-sm font-semibold text-slate-700">Synchronisation ERP</span>
                                                </label>
                                            </div>
                                        </div>
                                    </section>
                                </form>
                            </div>

                            <footer class="flex items-center justify-between gap-3 border-t border-slate-200 bg-white px-5 py-4 sm:px-6">
                                <p class="hidden text-xs text-slate-500 sm:block">
                                    <span class="font-semibold text-rose-500">*</span> Champs obligatoires
                                </p>
                                <div class="flex w-full items-center justify-end gap-2 sm:w-auto">
                                    <button
                                        type="button"
                                        class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                                        @click="fermerModal"
                                    >
                                        Annuler
                                    </button>
                                    <button
                                        type="submit"
                                        form="formulaire-famille"
                                        :disabled="sauvegardeEnCours"
                                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        <RefreshCw v-if="sauvegardeEnCours" class="h-4 w-4 animate-spin" />
                                        <CheckCircle2 v-else class="h-4 w-4" />
                                        {{ sauvegardeEnCours ? 'Enregistrement…' : isEditing ? 'Enregistrer les modifications' : 'Créer la famille' }}
                                    </button>
                                </div>
                            </footer>
                        </div>
                    </Transition>
                </div>
            </Transition>

            <!-- Confirmation de suppression -->
            <div
                v-if="showModalSuppression"
                class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
                @click.self="annulerSuppression"
            >
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-rose-50 text-rose-600 ring-1 ring-rose-100">
                        <Trash2 class="h-6 w-6" />
                    </div>
                    <h3 class="mt-4 text-lg font-black text-slate-900">Confirmer la suppression</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-500">
                        Voulez-vous vraiment supprimer la famille <strong class="text-slate-800">{{ categorieASupprimer?.libelle }}</strong> ? Cette
                        action est irréversible.
                    </p>
                    <div class="mt-6 flex justify-end gap-2">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50"
                            @click="annulerSuppression"
                        >
                            Annuler
                        </button>
                        <button
                            type="button"
                            class="rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-rose-700"
                            @click="confirmerSuppression"
                        >
                            Supprimer définitivement
                        </button>
                    </div>
                </div>
            </div>

            <!-- Export -->
            <div
                v-if="showModalExport"
                class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
                @click.self="fermerModalExport"
            >
                <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-black text-slate-900">Exporter les familles</h3>
                            <p class="mt-1 text-xs text-slate-500">Choisissez le format souhaité.</p>
                        </div>
                        <button
                            type="button"
                            class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            aria-label="Fermer"
                            @click="fermerModalExport"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="mt-5 space-y-2.5">
                        <button
                            v-for="format in formatsExport"
                            :key="format.code"
                            type="button"
                            class="flex w-full items-center gap-3 rounded-xl border border-slate-200 p-3.5 text-left transition hover:-translate-y-0.5 hover:shadow-md"
                            :class="format.hoverClass"
                            @click="telechargerFichier(format.code)"
                        >
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg" :class="format.iconClass">
                                <component :is="format.icon" class="h-5 w-5" />
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-bold text-slate-800">{{ format.label }}</p>
                                <p class="text-[11px] text-slate-500">{{ format.description }}</p>
                            </div>
                            <ArrowUpRight class="h-4 w-4 text-slate-300" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Détails -->
            <div
                v-if="showModalDetailsCategorie"
                class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
                @click.self="fermerModalDetailsCategorie"
            >
                <div class="modal-details-print flex max-h-[94vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                    <header class="flex items-start justify-between gap-4 bg-gradient-to-r from-slate-900 to-emerald-900 px-6 py-5 text-white">
                        <div>
                            <p class="text-[11px] font-bold tracking-wider text-emerald-200 uppercase">Fiche famille</p>
                            <h3 class="mt-1 text-xl font-black">{{ categorieSelectionne?.libelle }}</h3>
                            <p class="mt-1 font-mono text-xs text-slate-300">{{ categorieSelectionne?.code }}</p>
                        </div>
                        <button
                            type="button"
                            class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 transition hover:bg-white/20"
                            aria-label="Fermer"
                            @click="fermerModalDetailsCategorie"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </header>

                    <div v-if="categorieSelectionne" class="flex-1 overflow-y-auto bg-slate-50/70 p-5">
                        <div class="grid gap-4 md:grid-cols-2">
                            <section class="rounded-2xl border border-slate-200 bg-white p-4">
                                <h4 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                                    <FolderTree class="h-4 w-4 text-emerald-600" /> Informations de base
                                </h4>
                                <dl class="mt-3 space-y-2.5 text-xs">
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-slate-500">Type</dt>
                                        <dd class="font-semibold text-slate-800">{{ getTypeLabel(categorieSelectionne.type_element) }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-slate-500">Conditionnement</dt>
                                        <dd class="font-semibold text-slate-800">
                                            {{ getConditionnementLabel(categorieSelectionne.conditionnement) }}
                                        </dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-slate-500">Statut</dt>
                                        <dd>
                                            <span
                                                class="rounded-full px-2.5 py-1 text-[10px] font-bold"
                                                :class="categorieSelectionne.actif ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                            >
                                                {{ categorieSelectionne.actif ? 'Actif' : 'Inactif' }}
                                            </span>
                                        </dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-slate-500">Famille parente</dt>
                                        <dd class="font-semibold text-slate-800">
                                            {{ categorieSelectionne.categorie_parente?.libelle || 'Aucune' }}
                                        </dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-slate-500">Responsable</dt>
                                        <dd class="font-semibold text-slate-800">{{ categorieSelectionne.responsable?.name || 'Non assigné' }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-slate-500">Niveau hiérarchique</dt>
                                        <dd class="font-semibold text-slate-800">{{ categorieSelectionne.niveau_hierarchique || 1 }}</dd>
                                    </div>
                                </dl>
                            </section>

                            <section class="rounded-2xl border border-slate-200 bg-white p-4">
                                <h4 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                                    <Warehouse class="h-4 w-4 text-amber-600" /> Gestion des stocks
                                </h4>
                                <dl class="mt-3 space-y-2.5 text-xs">
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-slate-500">Seuil d’alerte</dt>
                                        <dd class="font-semibold text-amber-700">{{ displayNumber(categorieSelectionne.seuil_alerte || 0) }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-slate-500">Stock maximum</dt>
                                        <dd class="font-semibold text-slate-800">{{ displayNumber(categorieSelectionne.stock_maximum || 0) }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-slate-500">Conditions de stockage</dt>
                                        <dd class="font-semibold text-slate-800">
                                            {{ getConditionsStockageLabel(categorieSelectionne.conditions_stockage) }}
                                        </dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-slate-500">Durée de conservation</dt>
                                        <dd class="font-semibold text-slate-800">{{ categorieSelectionne.duree_conservation || 0 }} jours</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-slate-500">Synchronisation ERP</dt>
                                        <dd
                                            class="font-semibold"
                                            :class="categorieSelectionne.synchronisation_erp ? 'text-emerald-600' : 'text-slate-400'"
                                        >
                                            {{ categorieSelectionne.synchronisation_erp ? 'Activée' : 'Désactivée' }}
                                        </dd>
                                    </div>
                                </dl>
                            </section>
                        </div>

                        <section class="mt-4 rounded-2xl border border-slate-200 bg-white p-4">
                            <h4 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                                <RefreshCw class="h-4 w-4 text-sky-600" /> Traçabilité
                            </h4>
                            <div class="mt-3 grid gap-3 text-xs sm:grid-cols-2">
                                <div class="rounded-xl bg-slate-50 p-3">
                                    <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Création</p>
                                    <p class="mt-1 font-semibold text-slate-700">{{ formatDate(categorieSelectionne.created_at) }}</p>
                                    <p class="mt-0.5 text-slate-500">
                                        Par {{ categorieSelectionne.created_by?.name || categorieSelectionne.created_by?.email || 'Non disponible' }}
                                    </p>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-3">
                                    <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Dernière modification</p>
                                    <p class="mt-1 font-semibold text-slate-700">{{ formatDate(categorieSelectionne.updated_at) }}</p>
                                    <p class="mt-0.5 text-slate-500">
                                        Par {{ categorieSelectionne.updated_by?.name || categorieSelectionne.updated_by?.email || 'Non disponible' }}
                                    </p>
                                </div>
                            </div>
                        </section>

                        <section class="mt-4 rounded-2xl border border-slate-200 bg-white p-4">
                            <h4 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                                <ClipboardList class="h-4 w-4 text-indigo-600" /> Description & notes
                            </h4>
                            <p class="mt-3 text-xs leading-relaxed text-slate-600">{{ categorieSelectionne.description || 'Aucune description' }}</p>
                            <div v-if="categorieSelectionne.tags" class="mt-3 flex flex-wrap gap-1.5">
                                <span
                                    v-for="tag in categorieSelectionne.tags.split(',')"
                                    :key="tag"
                                    class="rounded-full bg-indigo-50 px-2.5 py-1 text-[10px] font-bold text-indigo-700"
                                >
                                    {{ tag.trim() }}
                                </span>
                            </div>
                            <p v-if="categorieSelectionne.notes_internes" class="mt-3 rounded-xl bg-slate-50 p-3 text-xs text-slate-600">
                                {{ categorieSelectionne.notes_internes }}
                            </p>
                        </section>
                    </div>

                    <footer class="flex items-center justify-end gap-2 border-t border-slate-200 bg-white px-5 py-3.5">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50"
                            @click="imprimerDetails"
                        >
                            <Printer class="h-3.5 w-3.5" />
                            Imprimer
                        </button>
                        <button
                            type="button"
                            class="rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-slate-800"
                            @click="fermerModalDetailsCategorie"
                        >
                            Fermer
                        </button>
                    </footer>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<script setup lang="ts">
import { useDataRefresh } from '@/composables/useDataRefresh';
import { displayNumber } from '@/lib/numberDisplay';
import { getDownloadUrl } from '@/utils/url';
import { usePage } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    Boxes,
    CheckCircle2,
    CircleCheck,
    ClipboardList,
    Download,
    EllipsisVertical,
    Eye,
    FileDown,
    FileSpreadsheet,
    FileText,
    FolderTree,
    Layers3,
    Package,
    Pencil,
    Plus,
    Printer,
    RefreshCw,
    RotateCcw,
    Search,
    ShieldCheck,
    SlidersHorizontal,
    BadgePercent,
    Sparkles,
    Trash2,
    TriangleAlert,
    UserRoundCheck,
    UsersRound,
    Warehouse,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import axiosInstance from '../../lib/axios';
import FormSection from '../shared/FormSection.vue';
import PaginationSimple from '../ui/PaginationSimple.vue';
import AutoSuggestInput from './AutoSuggestInput.vue';

const inputClass =
    'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100';
const labelClass = 'mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase';

const formatsExport = [
    {
        code: 'pdf',
        label: 'Export PDF',
        description: 'Document imprimable et professionnel.',
        icon: FileDown,
        iconClass: 'bg-rose-50 text-rose-600',
        hoverClass: 'hover:border-rose-300',
    },
    {
        code: 'csv',
        label: 'Export CSV',
        description: 'Fichier compatible tableur et Excel.',
        icon: FileSpreadsheet,
        iconClass: 'bg-emerald-50 text-emerald-600',
        hoverClass: 'hover:border-emerald-300',
    },
    {
        code: 'txt',
        label: 'Export TXT',
        description: 'Fichier texte simple et léger.',
        icon: FileText,
        iconClass: 'bg-sky-50 text-sky-600',
        hoverClass: 'hover:border-sky-300',
    },
];

// Récupérer l'utilisateur connecté
const page = usePage();
const currentUser = computed(() => page.props.auth?.user);

// État réactif
const categories = ref([]);
const categoriesDisponibles = ref([]);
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
const categoriesLoading = ref(false);
const pagination = reactive({
    currentPage: 1,
    lastPage: 1,
    from: 0,
    to: 0,
    total: 0,
});
const statistiques = reactive({
    total: 0,
    actives: 0,
    totalArticles: 0,
    avecArticles: 0,
    hierarchiques: 0,
    avecResponsable: 0,
    synchronisees: 0,
    avecAlerte: 0,
    creeesAujourdhui: 0,
});

const filtres = ref({
    recherche: '',
    type_element: '',
    statut: '',
    conditionnement: '',
    date_debut: '',
    date_fin: '',
    crees_aujourdhui: false,
});

const form = ref({
    id: null,
    code: '',
    libelle: '',
    description: '',
    type_element: '',
    conditionnement: '',
    conditionnement_id: '',
    compte_comptable: '',
    actif: true,
    categorie_parente_id: '',
    responsable_id: '',
    responsable_nom: '',
    responsable_contact: '',
    niveau_hierarchique: 1,
    seuil_alerte: 0,
    stock_maximum: 0,
    conditions_stockage: '',
    duree_conservation: 0,
    perissable: false,
    methode_valorisation: 'CMUP',
    gestion_lot: false,
    prefixe_lot: '',
    section_analytique: '',
    code_analytique: '',
    remises_autorisees: [],
    tags: '',
    notes_internes: '',
    synchronisation_erp: false,
});

const codeManuel = ref(false);
const tauxRemises = ref([]);
const comptesRecherche = ref('');
const showComptesSuggestions = ref(false);

const typesElementsOptions = ref([
    { type_element: 'marchandise', libelle: 'Marchandise', compte_defaut: '37110000' },
    { type_element: 'matiere_premiere', libelle: 'Matière première', compte_defaut: '31110000' },
    { type_element: 'produit_fini', libelle: 'Produit fini', compte_defaut: '35510000' },
    { type_element: 'emballage', libelle: 'Emballage', compte_defaut: '32610000' },
    { type_element: 'fourniture', libelle: 'Fourniture', compte_defaut: '32110000' },
    { type_element: 'immobilisation', libelle: 'Immobilisation', compte_defaut: '24100000' },
    { type_element: 'service', libelle: 'Service', compte_defaut: '70610000' },
    { type_element: 'autre', libelle: 'Autre', compte_defaut: '' },
]);

const methodesValorisation = [
    { value: 'CMUP', label: 'CMUP (Coût moyen unitaire pondéré)', description: 'Moyenne pondérée après chaque entrée.' },
    { value: 'CUMP', label: 'CUMP (Coût unitaire moyen pondéré)', description: 'Moyenne calculée sur la période.' },
    { value: 'FIFO', label: 'FIFO / PEPS (Premier entré, premier sorti)', description: 'Les plus anciens lots sortent en premier.' },
    { value: 'LIFO', label: 'LIFO / DEPS (Dernier entré, premier sorti)', description: 'Les lots les plus récents sortent en premier.' },
    { value: 'FEFO', label: 'FEFO (Premier périmé, premier sorti)', description: 'Priorité aux dates de péremption les plus proches.' },
    { value: 'PRMP', label: 'PRMP (Prix de revient moyen pondéré)', description: 'Valorisation au prix de revient moyen.' },
];

const paginationMeta = computed(() => ({
    current_page: pagination.currentPage,
    last_page: pagination.lastPage,
    per_page: 10,
    total: pagination.total,
    from: pagination.from,
    to: pagination.to,
}));

const suggestionsLibelles = computed(() => {
    return categoriesDisponibles.value.map((categorie) => ({
        libelle: categorie.libelle,
        type: 'Catégorie existante',
        description: `Code: ${categorie.code} - Type: ${getTypeLabel(categorie.type_element)}`,
    }));
});

const categoriesFiltrees = computed(() => categories.value);

// Méthodes
let categoriesRequestController;
const chargerCategories = async (page = 1) => {
    categoriesRequestController?.abort();
    const requestController = new AbortController();
    categoriesRequestController = requestController;
    categoriesLoading.value = true;

    try {
        const response = await axiosInstance.get('/categories', {
            params: {
                paginated: 1,
                page,
                recherche: filtres.value.recherche || undefined,
                type_element: filtres.value.type_element || undefined,
                statut: filtres.value.statut || undefined,
                conditionnement: filtres.value.conditionnement || undefined,
                date_debut: filtres.value.date_debut || undefined,
                date_fin: filtres.value.date_fin || undefined,
                crees_aujourdhui: filtres.value.crees_aujourdhui ? 1 : undefined,
            },
            signal: requestController.signal,
        });
        categories.value = Array.isArray(response.data?.data) ? response.data.data : [];
        pagination.currentPage = response.data?.current_page || 1;
        pagination.lastPage = response.data?.last_page || 1;
        pagination.from = response.data?.from || 0;
        pagination.to = response.data?.to || 0;
        pagination.total = response.data?.total || 0;

        const stats = response.data?.stats || {};
        statistiques.total = stats.total || 0;
        statistiques.actives = stats.actives || 0;
        statistiques.totalArticles = stats.total_articles || 0;
        statistiques.avecArticles = stats.avec_articles || 0;
        statistiques.hierarchiques = stats.hierarchiques || 0;
        statistiques.avecResponsable = stats.avec_responsable || 0;
        statistiques.synchronisees = stats.synchronisees || 0;
        statistiques.avecAlerte = stats.avec_alerte || 0;
        statistiques.creeesAujourdhui = stats.creees_aujourdhui || 0;
    } catch (error) {
        if (requestController.signal.aborted) {
            return;
        }

        console.error('Erreur lors du chargement des catégories:', error);
        categories.value = [];
    } finally {
        if (categoriesRequestController === requestController) {
            categoriesLoading.value = false;
        }
    }
};

const chargerCategoriesDisponibles = async () => {
    try {
        const response = await axiosInstance.get('/categories/all');
        categoriesDisponibles.value = Array.isArray(response.data) ? response.data : [];
    } catch (error) {
        console.error('Erreur lors du chargement des catégories disponibles:', error);
        categoriesDisponibles.value = [];
    }
};

const allerPage = (page) => {
    if (page < 1 || page > pagination.lastPage || page === pagination.currentPage) {
        return;
    }

    chargerCategories(page);
};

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

const chargerTypesElements = async () => {
    try {
        const response = await axiosInstance.get('/categories/types-elements');
        if (Array.isArray(response.data) && response.data.length > 0) {
            const fallback = new Map(typesElementsOptions.value.map((item) => [item.type_element, item]));
            typesElementsOptions.value = response.data.map((item) => ({
                type_element: item.type_element,
                libelle: item.libelle || fallback.get(item.type_element)?.libelle || item.type_element,
                compte_defaut: item.compte_defaut || fallback.get(item.type_element)?.compte_defaut || '',
            }));
        }
    } catch (error) {
        console.error('Erreur lors du chargement des types d\'éléments:', error);
    }
};

const chargerTauxRemises = async () => {
    try {
        const response = await axiosInstance.get('/taux-remises/actifs');
        const data = Array.isArray(response.data) ? response.data : response.data?.data;
        tauxRemises.value = Array.isArray(data) ? data : [];
    } catch (error) {
        console.error('Erreur lors du chargement des taux de remise:', error);
        tauxRemises.value = [];
    }
};

const compteParDefautPourType = (type) => {
    const found = typesElementsOptions.value.find((item) => item.type_element === type);
    return found?.compte_defaut || '';
};

const updateCompteComptable = () => {
    const defaut = compteParDefautPourType(form.value.type_element);
    if (!form.value.compte_comptable || form.value.compte_comptable === compteParDefautPourType.__last) {
        form.value.compte_comptable = defaut;
    } else if (!isEditing.value) {
        form.value.compte_comptable = defaut;
    } else if (!form.value.compte_comptable) {
        form.value.compte_comptable = defaut;
    }
    updateCompteComptable.__last = defaut;
};

const onTypeElementChange = () => {
    const defaut = compteParDefautPourType(form.value.type_element);
    // Pré-remplit le compte si vide ou s'il correspond encore à l'ancien défaut.
    const anciensDefauts = typesElementsOptions.value.map((item) => item.compte_defaut).filter(Boolean);
    if (!form.value.compte_comptable || anciensDefauts.includes(form.value.compte_comptable)) {
        form.value.compte_comptable = defaut;
    }
    if (form.value.type_element === 'service') {
        form.value.gestion_lot = false;
    }
    appliquerCodeAuto();
};

const ajouterRemise = () => {
    form.value.remises_autorisees.push({ taux_remise_id: '', libelle: '', type: 'pourcentage', valeur: 0 });
};

const onTauxRemiseChange = (remise) => {
    const taux = tauxRemises.value.find((m) => String(m.id) === String(remise.taux_remise_id));
    if (taux) {
        remise.libelle = taux.libelle || remise.libelle;
        remise.type = taux.type_remise === 'montant_fixe' ? 'montant' : 'pourcentage';
        remise.valeur = Number(taux.taux_remise ?? remise.valeur ?? 0);
    }
};

const supprimerRemise = (index) => {
    form.value.remises_autorisees.splice(index, 1);
};

let referentielsFormulaireCharges = false;
let referentielsFormulairePromise;
const chargerReferentielsFormulaire = async (force = false) => {
    if (referentielsFormulaireCharges && !force) {
        // S'assurer qu'on a bien la liste des codes pour la vérification d'unicité.
        if (!categoriesDisponibles.value?.length) {
            chargerCategoriesDisponibles();
        }
        return;
    }

    if (referentielsFormulairePromise) {
        return referentielsFormulairePromise;
    }

    referentielsFormulairePromise = Promise.all([chargerCategoriesDisponibles(), chargerUtilisateurs(), chargerTypesElements(), chargerTauxRemises()])
        .then(() => {
            referentielsFormulaireCharges = true;
        })
        .finally(() => {
            referentielsFormulairePromise = null;
        });

    return referentielsFormulairePromise;
};

const normaliserCodePart = (value, max = 6) => {
    return String(value || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toUpperCase()
        .replace(/[^A-Z0-9]+/g, '_')
        .replace(/^_+|_+$/g, '')
        .slice(0, max);
};

const abreviationType = (type) => {
    const map = {
        marchandise: 'MCH',
        matiere_premiere: 'MPR',
        produit_fini: 'PFN',
        emballage: 'EMB',
        fourniture: 'FRN',
        immobilisation: 'IMO',
        service: 'SRV',
        autre: 'AUT',
    };
    return map[type] || normaliserCodePart(type, 3) || 'CAT';
};

const codeBaseCategorie = () => {
    const prefixType = abreviationType(form.value.type_element);
    const mots = String(form.value.libelle || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toUpperCase()
        .replace(/[^A-Z0-9\s]/g, ' ')
        .split(/\s+/)
        .filter(Boolean)
        .filter((m) => m.length > 1);
    const libellePart = (mots[0] || 'FAM').slice(0, 4);
    return prefixType && libellePart ? `${prefixType}-${libellePart}` : (libellePart || prefixType || 'FAM');
};

const codeExiste = (code) => {
    const c = String(code || '').toUpperCase().trim();
    if (!c) return false;
    const listes = [...(categoriesDisponibles.value || []), ...(categories.value || [])];
    return listes.some((cat) => {
        if (isEditing.value && String(cat.id) === String(form.value.id)) return false;
        return String(cat.code || '').toUpperCase().trim() === c;
    });
};

const genererCodeCategorie = (forcerIncrement = false) => {
    const base = codeBaseCategorie();
    const existants = new Set(
        (categoriesDisponibles.value || [])
            .filter((cat) => !(isEditing.value && cat.id === form.value.id))
            .map((c) => String(c.code || '').toUpperCase())
    );
    const codeActuel = String(form.value.code || '').toUpperCase();

    let candidat = base;
    if (!forcerIncrement && (!existants.has(candidat) || candidat === codeActuel)) {
        return candidat;
    }
    if (forcerIncrement && !existants.has(candidat) && candidat !== codeActuel) {
        return candidat;
    }

    let i = 2;
    while (existants.has(`${base}-${String(i).padStart(2, '0')}`.toUpperCase())) {
        i += 1;
    }
    return `${base}-${String(i).padStart(2, '0')}`;
};

const comptesSuggeres = computed(() => {
    const q = String(form.value.compte_comptable || comptesRecherche.value || '').toLowerCase().trim();
    const base = typesElementsOptions.value
        .filter((t) => t.compte_defaut)
        .map((t) => ({
            code: t.compte_defaut,
            libelle: t.libelle,
            type: t.type_element,
        }));
    const uniques = [];
    const seen = new Set();
    for (const item of base) {
        const key = item.code;
        if (seen.has(key)) continue;
        seen.add(key);
        uniques.push(item);
    }
    if (!q) return uniques;
    return uniques.filter((item) => item.code.toLowerCase().includes(q) || item.libelle.toLowerCase().includes(q) || item.type.toLowerCase().includes(q));
});

const selectionnerCompte = (code) => {
    form.value.compte_comptable = code;
    showComptesSuggestions.value = false;
};

const appliquerCodeAuto = () => {
    if (isEditing.value || codeManuel.value) return;
    if (!form.value.type_element && !form.value.libelle) return;
    form.value.code = genererCodeCategorie(false);
};

const onCodeManualInput = () => {
    codeManuel.value = true;
    form.value.code = String(form.value.code || '')
        .toUpperCase()
        .replace(/\s+/g, '-')
        .replace(/[^A-Z0-9-]/g, '');
};

const regenererCode = () => {
    codeManuel.value = false;
    form.value.code = genererCodeCategorie(false);
};

const incrementerCode = () => {
    form.value.code = genererCodeCategorie(true);
    codeManuel.value = true;
};

const codeDejaUtilise = computed(() => codeExiste(form.value.code));
const suggestionCodeIncremente = computed(() => genererCodeCategorie(true));

const scrollToSection = (id) => {
    const el = document.getElementById(id);
    if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
};

const ouvrirModalAjout = () => {
    isEditing.value = false;
    reinitialiserForm();
    if (currentUser.value?.id) {
        form.value.responsable_id = currentUser.value.id;
        form.value.responsable_nom = currentUser.value.name || '';
        form.value.responsable_contact = currentUser.value.email || currentUser.value.telephone || '';
    }
    codeManuel.value = false;
    showModal.value = true;
    chargerReferentielsFormulaire();
    chargerCategoriesDisponibles();
};

const editerCategorie = (categorie) => {
    if (!categorie || !categorie.id) {
        console.error('Catégorie invalide:', categorie);
        window.$toast?.error?.('Impossible de charger les données de la famille.');
        return;
    }

    isEditing.value = true;

    const getValue = (value, defaultValue = '') => {
        return value !== null && value !== undefined ? value : defaultValue;
    };

    const getNumericValue = (value, defaultValue = 0) => {
        if (value === null || value === undefined) return defaultValue;
        const num = Number(value);
        return isNaN(num) ? defaultValue : num;
    };

    const getBooleanValue = (value, defaultValue = false) => {
        if (value === null || value === undefined) return defaultValue;
        return Boolean(value);
    };

    let conditionnementId = '';
    const conditionnementLibelle = getValue(categorie.conditionnement);
    if (conditionnementLibelle && conditionnements.value.length > 0) {
        const conditionnementTrouve = conditionnements.value.find((c) => {
            const libelle1 = (c.conditionnement || '').toLowerCase().trim();
            const libelle2 = conditionnementLibelle.toLowerCase().trim();
            return libelle1 === libelle2;
        });
        if (conditionnementTrouve) {
            conditionnementId = conditionnementTrouve.id;
        }
    }

    let categorieParenteId = '';
    if (categorie.categorie_parente_id !== null && categorie.categorie_parente_id !== undefined) {
        categorieParenteId = categorie.categorie_parente_id;
    } else if (categorie.categorie_parente?.id !== null && categorie.categorie_parente?.id !== undefined) {
        categorieParenteId = categorie.categorie_parente.id;
    }

    let responsableId = '';
    if (categorie.responsable_id !== null && categorie.responsable_id !== undefined) {
        responsableId = categorie.responsable_id;
    } else if (categorie.responsable?.id !== null && categorie.responsable?.id !== undefined) {
        responsableId = categorie.responsable.id;
    }

    form.value = {
        id: categorie.id,
        code: getValue(categorie.code),
        libelle: getValue(categorie.libelle),
        description: getValue(categorie.description),
        type_element: getValue(categorie.type_element),
        conditionnement: conditionnementLibelle,
        conditionnement_id: conditionnementId,
        compte_comptable: getValue(categorie.compte_comptable),
        actif: getBooleanValue(categorie.actif, true),
        categorie_parente_id: categorieParenteId,
        responsable_id: responsableId,
        responsable_nom: getValue(categorie.responsable_nom, categorie.responsable?.name || ''),
        responsable_contact: getValue(categorie.responsable_contact, categorie.responsable?.email || ''),
        niveau_hierarchique: getNumericValue(categorie.niveau_hierarchique, 1),
        seuil_alerte: getNumericValue(categorie.seuil_alerte, 0),
        stock_maximum: getNumericValue(categorie.stock_maximum, 0),
        conditions_stockage: getValue(categorie.conditions_stockage),
        duree_conservation: getNumericValue(categorie.duree_conservation, 0),
        perissable: getBooleanValue(categorie.perissable, false),
        methode_valorisation: getValue(categorie.methode_valorisation, 'CMUP'),
        gestion_lot: getBooleanValue(categorie.gestion_lot, false),
        prefixe_lot: getValue(categorie.prefixe_lot),
        section_analytique: getValue(categorie.section_analytique),
        code_analytique: getValue(categorie.code_analytique),
        remises_autorisees: Array.isArray(categorie.remises_autorisees) ? categorie.remises_autorisees : [],
        tags: getValue(categorie.tags),
        notes_internes: getValue(categorie.notes_internes),
        synchronisation_erp: getBooleanValue(categorie.synchronisation_erp, false),
    };

    codeManuel.value = true;
    showModal.value = true;
    chargerReferentielsFormulaire();
    chargerCategoriesDisponibles();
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
        window.$toast?.error?.('Aucune famille sélectionnée.');
        return;
    }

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
        compte_comptable: '',
        actif: true,
        categorie_parente_id: '',
        responsable_id: '',
        responsable_nom: '',
        responsable_contact: '',
        niveau_hierarchique: 1,
        seuil_alerte: 0,
        stock_maximum: 0,
        conditions_stockage: '',
        duree_conservation: 0,
        perissable: false,
        methode_valorisation: 'CMUP',
        gestion_lot: false,
        prefixe_lot: '',
        section_analytique: '',
        code_analytique: '',
        remises_autorisees: [],
        tags: '',
        notes_internes: '',
        synchronisation_erp: false,
    };
    codeManuel.value = false;
    comptesRecherche.value = '';
};

const sauvegarderCategorie = async () => {
    try {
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
            window.$toast?.error?.(`Champs obligatoires manquants : ${champsManquants.join(', ')}`);
            alert(`Veuillez remplir les champs obligatoires suivants :\n${champsManquants.join('\n')}`);
            return;
        }

        if (codeDejaUtilise.value) {
            window.$toast?.error?.('Ce code de famille existe déjà. Utilisez le code incrémenté ou choisissez un autre code.');
            alert('Ce code de famille existe déjà.\n\nCliquez sur "Utiliser ' + suggestionCodeIncremente.value + '" ou saisissez un code différent.');
            return;
        }

        sauvegardeEnCours.value = true;

        const dataToSend = { ...form.value };

        if (form.value.conditionnement_id) {
            const conditionnementSelectionne = conditionnements.value.find((c) => c.id === form.value.conditionnement_id);
            if (conditionnementSelectionne) {
                dataToSend.conditionnement = conditionnementSelectionne.conditionnement;
            }
        }

        delete dataToSend.conditionnement_id;

        const pageApresEnregistrement = isEditing.value ? pagination.currentPage : 1;

        if (isEditing.value) {
            await axiosInstance.put(`/categories/${form.value.id}`, dataToSend);
        } else {
            await axiosInstance.post('/categories', dataToSend);
        }

        await Promise.all([chargerCategories(pageApresEnregistrement), chargerCategoriesDisponibles()]);
        fermerModal();
        window.$toast?.success?.(isEditing.value ? 'Famille mise à jour.' : 'Famille créée avec succès.');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);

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
        const pageCible = categories.value.length === 1 && pagination.currentPage > 1 ? pagination.currentPage - 1 : pagination.currentPage;
        await Promise.all([chargerCategories(pageCible), chargerCategoriesDisponibles()]);
        showModalSuppression.value = false;
        categorieASupprimer.value = null;
        window.$toast?.success?.('Famille supprimée avec succès.');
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

    if (filtres.value.crees_aujourdhui) {
        params.append('crees_aujourdhui', '1');
    }

    const link = document.createElement('a');
    const query = params.toString();
    link.href = getDownloadUrl(`/categories/export/${format}${query ? `?${query}` : ''}`);
    link.download = `categories_articles_${new Date().toISOString().split('T')[0]}.${format}`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    fermerModalExport();
};

const reinitialiserFiltres = () => {
    filtres.value = {
        recherche: '',
        type_element: '',
        statut: '',
        conditionnement: '',
        date_debut: '',
        date_fin: '',
        crees_aujourdhui: false,
    };
};

const handleCreesAujourdhuiChange = () => {
    if (filtres.value.crees_aujourdhui) {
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
        pièce: 'bg-sky-50 text-sky-700',
        kg: 'bg-emerald-50 text-emerald-700',
        litre: 'bg-violet-50 text-violet-700',
        mètre: 'bg-amber-50 text-amber-700',
        boîte: 'bg-yellow-50 text-yellow-700',
        carton: 'bg-indigo-50 text-indigo-700',
        sachet: 'bg-pink-50 text-pink-700',
        autre: 'bg-slate-100 text-slate-600',
    };
    return classes[conditionnement] || 'bg-slate-100 text-slate-600';
};

const getTypeLabel = (type) => {
    const typeLabels = {
        marchandise: 'Marchandise',
        matiere_premiere: 'Matière première',
        produit_fini: 'Produit fini',
        emballage: 'Emballage',
        service: 'Service',
        autre: 'Autre',
    };
    return typeLabels[type] || type || '';
};

const getTypeBadgeClass = (type) => {
    const badgeClasses = {
        marchandise: 'bg-emerald-50 text-emerald-700',
        matiere_premiere: 'bg-amber-50 text-amber-700',
        produit_fini: 'bg-sky-50 text-sky-700',
        emballage: 'bg-violet-50 text-violet-700',
        service: 'bg-yellow-50 text-yellow-700',
        autre: 'bg-slate-100 text-slate-600',
    };
    return badgeClasses[type] || 'bg-slate-100 text-slate-600';
};

const getConditionnementLabel = (conditionnement) => {
    const labels = {
        piece: 'Pièce',
        lot: 'Lot',
        palette: 'Palette',
        boite: 'Boîte',
        sac: 'Sac',
        bidon: 'Bidon',
        baril: 'Baril',
        tonne: 'Tonne',
        metre_cube: 'Mètre cube',
        litre: 'Litre',
        kilogramme: 'Kilogramme',
        gramme: 'Gramme',
        unite: 'Unité',
    };
    return labels[conditionnement] || conditionnement || 'Aucun';
};

const getConditionsStockageLabel = (conditions) => {
    const labels = {
        temperature_controlee: 'Température contrôlée',
        refrigeration: 'Réfrigération',
        congelation: 'Congélation',
        secheresse: 'Sécheresse',
        humidite_controlee: 'Humidité contrôlée',
        obscurite: 'Obscurité',
        ventilation: 'Ventilation',
        ambiant: 'Ambiance',
        refrigere: 'Réfrigéré',
        congele: 'Congelé',
        sec: 'Sec',
        hors_sol: 'Hors sol',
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
    form.value.code = form.value.code.toUpperCase();
};

const onSuggestionSelected = () => {};

const closeActionMenu = (event) => {
    event.currentTarget?.closest('details')?.removeAttribute('open');
};

const fermerMenusActions = (event) => {
    const menuClique = event.target.closest('.category-actions-menu');
    document.querySelectorAll('.category-actions-menu[open]').forEach((menu) => {
        if (menu !== menuClique) {
            menu.removeAttribute('open');
        }
    });
};

const fermerModauxAuClavier = (event) => {
    if (event.key !== 'Escape') return;
    if (showModal.value) fermerModal();
    else if (showModalSuppression.value) annulerSuppression();
    else if (showModalExport.value) fermerModalExport();
    else if (showModalDetailsCategorie.value) fermerModalDetailsCategorie();
};

let filtresDebounce;
watch(
    filtres,
    () => {
        window.clearTimeout(filtresDebounce);
        filtresDebounce = window.setTimeout(() => chargerCategories(1), 300);
    },
    { deep: true },
);

useDataRefresh(['categories-articles', 'articles', 'conditionnements', 'utilisateurs'], async () => {
    await Promise.all([chargerCategories(), chargerReferentielsFormulaire()]);
});

watch(
    () => [form.value.libelle, form.value.type_element],
    () => {
        if (showModal.value && !isEditing.value && !codeManuel.value) {
            appliquerCodeAuto();
        }
    },
);

onMounted(() => {
    chargerCategories();
    chargerConditionnements();
    document.addEventListener('click', fermerMenusActions);
    document.addEventListener('keydown', fermerModauxAuClavier);
});

onUnmounted(() => {
    categoriesRequestController?.abort();
    window.clearTimeout(filtresDebounce);
    document.removeEventListener('click', fermerMenusActions);
    document.removeEventListener('keydown', fermerModauxAuClavier);
});
</script>

<style scoped>
summary::-webkit-details-marker {
    display: none;
}

.line-clamp-1 {
    display: -webkit-box;
    overflow: hidden;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 1;
}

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
        top: 0;
        left: 0;
        width: 100%;
        padding: 20px;
        background: white;
    }

    .modal-details-print button {
        display: none;
    }
}

<style>
.drawer-fade-enter-active,
.drawer-fade-leave-active {
    transition: opacity 0.22s ease;
}
.drawer-fade-enter-from,
.drawer-fade-leave-to {
    opacity: 0;
}
.drawer-slide-enter-active,
.drawer-slide-leave-active {
    transition: transform 0.24s ease, opacity 0.24s ease;
}
.drawer-slide-enter-from,
.drawer-slide-leave-to {
    transform: translateY(10px) scale(0.985);
    opacity: 0;
}
</style>
