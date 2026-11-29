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
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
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
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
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
            <div
                v-if="showModal"
                class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
                @click.self="fermerModal"
            >
                <div class="flex max-h-[94vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                    <header class="flex items-start justify-between gap-4 bg-gradient-to-r from-emerald-600 to-teal-600 px-6 py-5 text-white">
                        <div>
                            <p class="text-[11px] font-bold tracking-wider text-emerald-100 uppercase">Catalogue</p>
                            <h3 class="mt-1 text-xl font-black">{{ isEditing ? 'Modifier la famille' : 'Nouvelle famille' }}</h3>
                            <p class="mt-1 text-xs text-emerald-100">
                                {{ isEditing ? 'Mettez à jour les informations de la famille.' : 'Créez une nouvelle famille d’articles.' }}
                            </p>
                        </div>
                        <button
                            type="button"
                            class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/15 transition hover:bg-white/25"
                            aria-label="Fermer"
                            @click="fermerModal"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </header>

                    <div class="flex-1 overflow-y-auto bg-slate-50/70 p-4 sm:p-5">
                        <form id="formulaire-famille" class="space-y-4" @submit.prevent="sauvegarderCategorie">
                            <FormSection title="Informations de base" description="Identification et libellé de la famille." :step="1" tone="emerald">
                                <template #icon><FolderTree class="h-4 w-4" /></template>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label :class="labelClass">Code <span class="text-rose-500">*</span></label>
                                        <input
                                            v-model="form.code"
                                            type="text"
                                            required
                                            :class="[inputClass, 'font-mono uppercase']"
                                            placeholder="Ex : HTPR0001"
                                            @input="onCodeChange"
                                        />
                                        <p class="mt-1.5 text-[11px] text-slate-400">Saisissez le code complet (ex : HTPR0001, FSTO0001).</p>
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
                                <div class="mt-4">
                                    <label :class="labelClass">Description</label>
                                    <textarea
                                        v-model="form.description"
                                        rows="3"
                                        :class="inputClass"
                                        placeholder="Description détaillée de la famille…"
                                    ></textarea>
                                </div>
                            </FormSection>

                            <FormSection
                                title="Configuration produit"
                                description="Type d’élément et conditionnement par défaut."
                                :step="2"
                                tone="sky"
                            >
                                <template #icon><Package class="h-4 w-4" /></template>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label :class="labelClass">Type d’élément <span class="text-rose-500">*</span></label>
                                        <select v-model="form.type_element" required :class="inputClass" @change="updateCompteComptable">
                                            <option value="">Sélectionner un type</option>
                                            <option value="marchandise">Marchandise</option>
                                            <option value="matiere_premiere">Matière première</option>
                                            <option value="produit_fini">Produit fini</option>
                                            <option value="emballage">Emballage</option>
                                            <option value="service">Service / Transport</option>
                                            <option value="autre">Autre</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Conditionnement</label>
                                        <select v-model="form.conditionnement_id" :class="inputClass">
                                            <option value="">Sélectionner un conditionnement</option>
                                            <option v-for="conditionnement in conditionnements" :key="conditionnement.id" :value="conditionnement.id">
                                                {{ conditionnement.conditionnement }} — {{ conditionnement.libelle }} ×
                                                {{ displayNumber(conditionnement.multiplicateur) }}
                                            </option>
                                        </select>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection title="Hiérarchie & responsable" description="Rattachement et suivi de la famille." :step="3" tone="purple">
                                <template #icon><UsersRound class="h-4 w-4" /></template>
                                <div class="grid gap-4 sm:grid-cols-3">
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
                                            v-if="!isEditing"
                                            type="text"
                                            :value="currentUser?.name || 'Non disponible'"
                                            disabled
                                            :class="[inputClass, 'cursor-not-allowed bg-slate-100 font-semibold text-slate-500']"
                                        />
                                        <select v-else v-model="form.responsable_id" :class="inputClass">
                                            <option value="">Aucun responsable</option>
                                            <option v-for="user in utilisateurs" :key="user.id" :value="user.id">{{ user.name }}</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Niveau hiérarchique</label>
                                        <input
                                            v-model="form.niveau_hierarchique"
                                            type="number"
                                            min="1"
                                            max="10"
                                            :class="inputClass"
                                            placeholder="1"
                                        />
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection
                                title="Règles de stock"
                                description="Seuils, conservation et conditions particulières."
                                :step="4"
                                tone="amber"
                            >
                                <template #icon><Warehouse class="h-4 w-4" /></template>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label :class="labelClass">Seuil d’alerte</label>
                                        <input v-model="form.seuil_alerte" type="number" min="0" :class="inputClass" placeholder="0" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Stock maximum</label>
                                        <input v-model="form.stock_maximum" type="number" min="0" :class="inputClass" placeholder="0" />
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
                                    <div>
                                        <label :class="labelClass">Durée de conservation (jours)</label>
                                        <input v-model="form.duree_conservation" type="number" min="0" :class="inputClass" placeholder="0" />
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection title="Informations complémentaires" description="Tags et notes internes." :step="5" tone="indigo">
                                <template #icon><ClipboardList class="h-4 w-4" /></template>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label :class="labelClass">Tags / mots-clés</label>
                                        <input v-model="form.tags" type="text" :class="inputClass" placeholder="tag1, tag2, tag3…" />
                                        <p class="mt-1.5 text-[11px] text-slate-400">Séparez les tags par des virgules.</p>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Notes internes</label>
                                        <textarea
                                            v-model="form.notes_internes"
                                            rows="3"
                                            :class="inputClass"
                                            placeholder="Notes pour l’équipe…"
                                        ></textarea>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection title="Paramètres système" description="Disponibilité et synchronisation." :step="6" tone="slate">
                                <template #icon><ShieldCheck class="h-4 w-4" /></template>
                                <div class="flex flex-wrap gap-6">
                                    <label class="flex cursor-pointer items-center gap-2.5">
                                        <input
                                            v-model="form.actif"
                                            type="checkbox"
                                            class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                        />
                                        <span class="text-xs font-semibold text-slate-700">Famille active</span>
                                    </label>
                                    <label class="flex cursor-pointer items-center gap-2.5">
                                        <input
                                            v-model="form.synchronisation_erp"
                                            type="checkbox"
                                            class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                        />
                                        <span class="text-xs font-semibold text-slate-700">Synchronisation ERP</span>
                                    </label>
                                </div>
                            </FormSection>
                        </form>
                    </div>

                    <footer class="flex items-center justify-end gap-2 border-t border-slate-200 bg-white px-5 py-3.5">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50"
                            @click="fermerModal"
                        >
                            Annuler
                        </button>
                        <button
                            type="submit"
                            form="formulaire-famille"
                            :disabled="sauvegardeEnCours"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <RefreshCw v-if="sauvegardeEnCours" class="h-3.5 w-3.5 animate-spin" />
                            <CheckCircle2 v-else class="h-3.5 w-3.5" />
                            {{ sauvegardeEnCours ? 'Sauvegarde…' : isEditing ? 'Modifier' : 'Créer la famille' }}
                        </button>
                    </footer>
                </div>
            </div>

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
    actif: true,
    categorie_parente_id: '',
    responsable_id: '',
    niveau_hierarchique: 1,
    seuil_alerte: 0,
    stock_maximum: 0,
    conditions_stockage: '',
    duree_conservation: 0,
    tags: '',
    notes_internes: '',
    synchronisation_erp: false,
});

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

let referentielsFormulaireCharges = false;
let referentielsFormulairePromise;
const chargerReferentielsFormulaire = async () => {
    if (referentielsFormulaireCharges) {
        return;
    }

    if (referentielsFormulairePromise) {
        return referentielsFormulairePromise;
    }

    referentielsFormulairePromise = Promise.all([chargerCategoriesDisponibles(), chargerUtilisateurs()])
        .then(() => {
            referentielsFormulaireCharges = true;
        })
        .finally(() => {
            referentielsFormulairePromise = null;
        });

    return referentielsFormulairePromise;
};

const ouvrirModalAjout = () => {
    isEditing.value = false;
    reinitialiserForm();
    if (currentUser.value?.id) {
        form.value.responsable_id = currentUser.value.id;
    }
    showModal.value = true;
    chargerReferentielsFormulaire();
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

    showModal.value = true;
    chargerReferentielsFormulaire();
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
        actif: true,
        categorie_parente_id: '',
        responsable_id: '',
        niveau_hierarchique: 1,
        seuil_alerte: 0,
        stock_maximum: 0,
        conditions_stockage: '',
        duree_conservation: 0,
        tags: '',
        notes_internes: '',
        synchronisation_erp: false,
    };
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
</style>
