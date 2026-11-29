<template>
    <div class="mx-auto w-full max-w-[1600px] space-y-6 p-4 sm:p-6">
        <!-- En-tête -->
        <section
            class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-teal-950 to-emerald-900 p-6 text-white shadow-xl shadow-emerald-950/10 sm:p-8"
        >
            <div class="pointer-events-none absolute -top-24 -right-16 h-72 w-72 rounded-full bg-teal-400/15 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-28 -left-16 h-72 w-72 rounded-full bg-emerald-300/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-[11px] font-bold tracking-wider uppercase ring-1 ring-white/20"
                        >
                            <Package class="h-3.5 w-3.5" />
                            Gestion de Stock
                        </span>
                        <span class="rounded-full bg-white/10 px-3 py-1.5 text-[11px] font-bold tracking-wider uppercase ring-1 ring-white/20">
                            Catalogue
                        </span>
                    </div>

                    <h1 class="mt-5 text-3xl leading-tight font-black tracking-tight sm:text-4xl">Articles</h1>
                    <p class="mt-3 text-sm leading-relaxed text-slate-300">
                        Pilotez votre catalogue : création, tarification, stock, catégories et traçabilité en une seule vue.
                    </p>

                    <div class="mt-5 flex flex-wrap items-center gap-3 text-xs text-slate-300">
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/5 px-3 py-1.5 ring-1 ring-white/10">
                            <CircleCheck class="h-3.5 w-3.5 text-emerald-300" />
                            {{ statistiques.actifs }} article(s) actif(s) sur cette page
                        </span>
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/5 px-3 py-1.5 ring-1 ring-white/10">
                            <Tag class="h-3.5 w-3.5 text-sky-300" />
                            {{ statistiques.tarifies }} article(s) tarifé(s)
                        </span>
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap gap-2">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-bold text-emerald-900 shadow-lg transition-transform hover:-translate-y-0.5"
                        @click="openAdd"
                    >
                        <Plus class="h-4 w-4" />
                        Nouvel article
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-3 text-sm font-bold text-white ring-1 ring-white/20 transition-colors hover:bg-white/20"
                        @click="ouvrirModalExport"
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
                        <Package class="h-5 w-5" />
                    </div>
                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 uppercase">Total</span>
                </div>
                <p class="mt-3 text-2xl font-black text-slate-900">{{ pagination.total }}</p>
                <p class="text-xs font-semibold text-slate-500">Articles enregistrés</p>
            </article>

            <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:shadow-md">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                        <CircleCheck class="h-5 w-5" />
                    </div>
                    <span class="rounded-full bg-sky-50 px-2.5 py-1 text-[10px] font-bold text-sky-700 uppercase">Actifs</span>
                </div>
                <p class="mt-3 text-2xl font-black text-slate-900">{{ statistiques.actifs }}</p>
                <p class="text-xs font-semibold text-slate-500">Disponibles à la vente</p>
            </article>

            <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:shadow-md">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-50 text-violet-600 ring-1 ring-violet-100">
                        <FolderTree class="h-5 w-5" />
                    </div>
                    <span class="rounded-full bg-violet-50 px-2.5 py-1 text-[10px] font-bold text-violet-700 uppercase">Familles</span>
                </div>
                <p class="mt-3 text-2xl font-black text-slate-900">{{ statistiques.categories }}</p>
                <p class="text-xs font-semibold text-slate-500">Familles représentées</p>
            </article>

            <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:shadow-md">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100">
                        <Tag class="h-5 w-5" />
                    </div>
                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-700 uppercase">Tarifs</span>
                </div>
                <p class="mt-3 text-2xl font-black text-slate-900">{{ statistiques.tarifies }}</p>
                <p class="text-xs font-semibold text-slate-500">Articles avec prix renseignés</p>
            </article>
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
                        <p class="text-[11px] text-slate-500">Affinez la liste des articles.</p>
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

            <div class="grid gap-3 p-4 sm:grid-cols-2 sm:px-5 sm:py-4 lg:grid-cols-3 xl:grid-cols-4">
                <div>
                    <label :class="labelClass">Recherche</label>
                    <div class="relative">
                        <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input v-model="filtre.recherche" :class="[inputClass, 'pl-9']" placeholder="Nom ou code…" />
                    </div>
                </div>
                <div>
                    <label :class="labelClass">Catégorie</label>
                    <select v-model="filtre.categorie" :class="inputClass">
                        <option value="">Toutes les catégories</option>
                        <option v-for="c in categories" :key="c?.id || 'null'" :value="c?.id">{{ c?.libelle }}</option>
                    </select>
                </div>
                <div>
                    <label :class="labelClass">Agence</label>
                    <select v-model="filtre.agence" :class="inputClass">
                        <option value="">Toutes les agences</option>
                        <option v-for="a in agences" :key="a?.id || 'null'" :value="a?.id">{{ a?.libelle }}</option>
                    </select>
                </div>
                <div>
                    <label :class="labelClass">Type d’article</label>
                    <select v-model="filtre.type" :class="inputClass">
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
                    <select v-model="filtre.actif" :class="inputClass">
                        <option value="">Tous les statuts</option>
                        <option :value="true">Actif</option>
                        <option :value="false">Inactif</option>
                    </select>
                </div>
                <div>
                    <label :class="labelClass">Disponibilité stock</label>
                    <select v-model="filtre.stock" :class="inputClass">
                        <option value="">Tous les stocks</option>
                        <option value="en_stock">En stock</option>
                        <option value="rupture">En rupture</option>
                        <option value="sous_min">Sous le minimum</option>
                        <option value="sur_max">Au-dessus du maximum</option>
                    </select>
                </div>
                <div>
                    <label :class="labelClass">Prix minimum</label>
                    <input v-model.number="filtre.prixMin" type="number" :class="inputClass" placeholder="0" />
                </div>
                <div>
                    <label :class="labelClass">Prix maximum</label>
                    <input v-model.number="filtre.prixMax" type="number" :class="inputClass" placeholder="0" />
                </div>
                <div>
                    <label :class="labelClass">Date de début</label>
                    <input v-model="filtre.dateDebut" type="date" :class="inputClass" />
                </div>
                <div>
                    <label :class="labelClass">Date de fin</label>
                    <input v-model="filtre.dateFin" type="date" :class="inputClass" />
                </div>
            </div>
        </section>

        <!-- Liste des articles -->
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3.5 sm:px-5">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Articles enregistrés</h2>
                    <p class="text-[11px] text-slate-500">{{ pagination.total }} résultat(s) au total</p>
                </div>
                <span v-if="articlesLoading" class="inline-flex items-center gap-2 text-[11px] font-semibold text-emerald-600">
                    <RefreshCw class="h-3.5 w-3.5 animate-spin" />
                    Actualisation…
                </span>
            </header>

            <div class="overflow-x-auto pb-24">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th class="px-4 py-3">Code</th>
                            <th class="px-4 py-3">Nom</th>
                            <th class="px-4 py-3">Catégorie</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3 text-center">Prix</th>
                            <th class="px-4 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="article in articlesFiltres" :key="article.id" class="transition-colors hover:bg-emerald-50/40">
                            <td class="px-4 py-3">
                                <span class="rounded-lg bg-slate-100 px-2 py-1 font-mono text-xs font-semibold text-slate-700">{{
                                    article.code
                                }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-800">{{ article.nom }}</p>
                                <p v-if="article.description" class="mt-0.5 line-clamp-1 text-[11px] text-slate-400">{{ article.description }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-violet-50 px-2.5 py-1 text-[11px] font-bold text-violet-700">
                                    {{ article.categorie?.libelle || 'Non classé' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    :class="getTypeBadgeClass(article.type)"
                                    class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-bold"
                                >
                                    {{ getTypeLabel(article.type) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <button
                                    type="button"
                                    :data-article-id="article.id"
                                    class="group relative inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 px-3 py-1.5 text-xs font-bold text-white shadow-sm transition-transform hover:-translate-y-0.5"
                                    @click="togglePrixTooltip(article.id, $event)"
                                >
                                    <Tag class="h-3.5 w-3.5" aria-hidden="true" />
                                    {{ getPrixCount(article) }}
                                </button>

                                <Teleport to="body">
                                    <div
                                        v-if="showPrixTooltip === article.id"
                                        class="fixed z-[9999] w-[290px] rounded-xl border border-slate-200 bg-white p-4 shadow-2xl"
                                        :style="tooltipPosition"
                                    >
                                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                                            <h4 class="text-xs font-black text-slate-900">Tous les prix</h4>
                                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">FCFA</span>
                                        </div>
                                        <div class="mt-3 space-y-2">
                                            <div v-if="article.prix_achat > 0" class="flex items-center justify-between gap-3">
                                                <span class="text-[11px] font-semibold text-slate-500">Achat</span>
                                                <span class="font-mono text-xs font-bold text-emerald-600">{{ formatPrix(article.prix_achat) }}</span>
                                            </div>
                                            <div v-if="article.prix_grossiste > 0" class="flex items-center justify-between gap-3">
                                                <span class="text-[11px] font-semibold text-slate-500">Grossiste</span>
                                                <span class="font-mono text-xs font-bold text-sky-600">{{ formatPrix(article.prix_grossiste) }}</span>
                                            </div>
                                            <div v-if="article.prix_detailant > 0" class="flex items-center justify-between gap-3">
                                                <span class="text-[11px] font-semibold text-slate-500">Détaillant</span>
                                                <span class="font-mono text-xs font-bold text-violet-600">{{
                                                    formatPrix(article.prix_detailant)
                                                }}</span>
                                            </div>
                                            <div v-if="article.prix_relationnel > 0" class="flex items-center justify-between gap-3">
                                                <span class="text-[11px] font-semibold text-slate-500">Relationnel</span>
                                                <span class="font-mono text-xs font-bold text-indigo-600">{{
                                                    formatPrix(article.prix_relationnel)
                                                }}</span>
                                            </div>
                                            <div v-if="article.prix_passager > 0" class="flex items-center justify-between gap-3">
                                                <span class="text-[11px] font-semibold text-slate-500">Passager</span>
                                                <span class="font-mono text-xs font-bold text-amber-600">{{
                                                    formatPrix(article.prix_passager)
                                                }}</span>
                                            </div>
                                            <div v-if="article.prix_supermarche > 0" class="flex items-center justify-between gap-3">
                                                <span class="text-[11px] font-semibold text-slate-500">Supermarché</span>
                                                <span class="font-mono text-xs font-bold text-teal-600">{{
                                                    formatPrix(article.prix_supermarche)
                                                }}</span>
                                            </div>
                                            <div v-if="article.prix_caviste > 0" class="flex items-center justify-between gap-3">
                                                <span class="text-[11px] font-semibold text-slate-500">Caviste</span>
                                                <span class="font-mono text-xs font-bold text-rose-600">{{ formatPrix(article.prix_caviste) }}</span>
                                            </div>
                                            <div v-if="article.prix_special > 0" class="flex items-center justify-between gap-3">
                                                <span class="text-[11px] font-semibold text-slate-500">Spécial</span>
                                                <span class="font-mono text-xs font-bold text-orange-600">{{
                                                    formatPrix(article.prix_special)
                                                }}</span>
                                            </div>
                                            <p v-if="getPrixCount(article) === 0" class="py-2 text-center text-[11px] text-slate-400">
                                                Aucun prix renseigné
                                            </p>
                                        </div>
                                    </div>
                                </Teleport>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <details class="article-actions-menu group relative inline-block text-left">
                                    <summary
                                        class="flex h-9 w-9 cursor-pointer list-none items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
                                        :aria-label="`Actions de l'article ${article.nom}`"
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
                                                showDetails(article);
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
                                                editArticle(article);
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
                                                confirmDelete(article.id);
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

                <div v-if="!articlesLoading && articlesFiltres.length === 0" class="flex flex-col items-center justify-center px-4 py-14 text-center">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <Package class="h-7 w-7" />
                    </div>
                    <p class="mt-4 text-sm font-bold text-slate-700">Aucun article trouvé</p>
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

                <div v-if="articlesLoading" class="flex items-center justify-center gap-2 py-10 text-xs font-semibold text-slate-400">
                    <RefreshCw class="h-4 w-4 animate-spin" />
                    Chargement des articles…
                </div>
            </div>

            <PaginationSimple :pagination="paginationMeta" :disabled="articlesLoading" label="article(s)" @change="allerPage" />
        </section>

        <Teleport to="body">
            <!-- Ajout / modification -->
            <div
                v-if="showForm"
                class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
                @click.self="closeForm"
            >
                <div class="flex max-h-[94vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                    <header class="flex items-start justify-between gap-4 bg-gradient-to-r from-emerald-600 to-teal-600 px-6 py-5 text-white">
                        <div>
                            <p class="text-[11px] font-bold tracking-wider text-emerald-100 uppercase">Catalogue</p>
                            <h3 class="mt-1 text-xl font-black">{{ editedArticle ? 'Modifier l’article' : 'Nouvel article' }}</h3>
                            <p class="mt-1 text-xs text-emerald-100">Renseignez les informations et les tarifs de l’article.</p>
                        </div>
                        <button
                            type="button"
                            class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/15 transition hover:bg-white/25"
                            aria-label="Fermer"
                            @click="closeForm"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </header>

                    <div class="flex-1 overflow-y-auto bg-slate-50/70 p-4 sm:p-5">
                        <form id="formulaire-article" class="space-y-4" @submit.prevent="saveArticle">
                            <FormSection title="Catégorie" description="Rattachement de l’article au catalogue." :step="1" tone="purple">
                                <template #icon><FolderTree class="h-4 w-4" /></template>
                                <label :class="labelClass">Catégorie <span class="text-rose-500">*</span></label>
                                <select v-model="form.categorie_id" required :class="inputClass" @change="onCategorieChange">
                                    <option value="" disabled>-- Sélectionner une catégorie --</option>
                                    <option v-for="c in categories" :key="c?.id || 'null'" :value="c?.id">{{ c?.libelle }}</option>
                                </select>
                            </FormSection>

                            <FormSection
                                title="Informations de base"
                                description="Identification et description de l’article."
                                :step="2"
                                tone="emerald"
                            >
                                <template #icon><Package class="h-4 w-4" /></template>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label :class="labelClass">Code article <span class="text-rose-500">*</span></label>
                                        <div
                                            class="flex flex-wrap items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 font-mono text-xs text-slate-600"
                                        >
                                            <span class="font-bold text-slate-800">{{ codeCategorie || 'CAT' }}</span>
                                            <span class="text-slate-300">-</span>
                                            <input
                                                v-model="form.reference"
                                                maxlength="5"
                                                placeholder="12345"
                                                :readonly="editedArticle !== null"
                                                :class="
                                                    editedArticle
                                                        ? 'w-20 bg-transparent text-center uppercase outline-none'
                                                        : 'w-20 rounded border border-slate-200 bg-white px-2 py-1 text-center uppercase outline-none focus:border-emerald-400'
                                                "
                                                @input="onReferenceChange"
                                            />
                                            <span class="text-slate-300">-</span>
                                            <span class="font-bold text-slate-800">0001</span>
                                        </div>
                                        <p class="mt-1.5 text-[11px] text-slate-400">
                                            Code complet : <span class="font-mono font-semibold text-emerald-700">{{ form.code || '—' }}</span>
                                        </p>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Nom de l’article <span class="text-rose-500">*</span></label>
                                        <input v-model="form.nom" required :class="inputClass" placeholder="Nom complet de l’article" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Type d’article <span class="text-rose-500">*</span></label>
                                        <select v-model="form.type" required :class="inputClass" @change="onTypeChange">
                                            <option value="">-- Sélectionner le type --</option>
                                            <option value="marchandise">Marchandise</option>
                                            <option value="matiere_premiere">Matière première</option>
                                            <option value="produit_fini">Produit fini</option>
                                            <option value="emballage">Emballage</option>
                                            <option value="service">Service</option>
                                            <option value="autre">Autre</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Description</label>
                                        <textarea
                                            v-model="form.description"
                                            rows="2"
                                            :class="inputClass"
                                            placeholder="Description détaillée…"
                                        ></textarea>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection
                                title="Caractéristiques"
                                description="Valeurs reprises automatiquement de la famille d’articles."
                                :step="3"
                                tone="sky"
                            >
                                <template #icon><Layers3 class="h-4 w-4" /></template>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label :class="labelClass">Type d’élément</label>
                                        <input
                                            :value="getTypeLabel(form.type)"
                                            readonly
                                            :class="[inputClass, 'cursor-not-allowed bg-sky-50 font-semibold text-sky-800']"
                                        />
                                    </div>
                                    <div>
                                        <label :class="labelClass">
                                            Unité de mesure <span v-if="uniteRequired" class="text-rose-500">*</span>
                                            <span v-else class="font-normal text-slate-400">(optionnelle pour les services)</span>
                                        </label>
                                        <input
                                            v-model="form.unite"
                                            readonly
                                            :required="uniteRequired"
                                            :class="[inputClass, 'cursor-not-allowed bg-sky-50 font-semibold text-sky-800']"
                                            placeholder="Définie par la catégorie"
                                        />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label :class="labelClass">
                                            Conditionnement <span v-if="conditionnementRequired" class="text-rose-500">*</span>
                                            <span v-else class="font-normal text-slate-400">(optionnel pour les services)</span>
                                        </label>
                                        <select v-model="form.conditionnement" :required="conditionnementRequired" :class="inputClass">
                                            <option value="">-- Sélectionner un conditionnement --</option>
                                            <option v-for="cond in conditionnements" :key="cond.id" :value="cond.conditionnement">
                                                {{ cond.conditionnement }} — {{ cond.libelle }} × {{ displayNumber(cond.multiplicateur) }}
                                            </option>
                                        </select>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection
                                v-if="form.type === 'matiere_premiere'"
                                title="Spécificités matière première"
                                description="Suivi et conditions de conservation des matières premières."
                                :step="4"
                                tone="amber"
                            >
                                <template #icon><Warehouse class="h-4 w-4" /></template>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label :class="labelClass">Catégorie MP</label>
                                        <select v-model="form.categorie_mp_id" :class="inputClass">
                                            <option value="">-- Sélectionner une catégorie MP --</option>
                                            <option v-for="c in categoriesMP" :key="c?.id || 'null'" :value="c?.id">{{ c?.libelle }}</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Responsable</label>
                                        <select v-model="form.responsable_id" :class="inputClass">
                                            <option value="">-- Sélectionner un responsable --</option>
                                            <option v-for="u in utilisateurs" :key="u?.id || 'null'" :value="u?.id">{{ u?.name }}</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Conditions de stockage</label>
                                        <select v-model="form.conditions_stockage" :class="inputClass">
                                            <option value="">-- Sélectionner --</option>
                                            <option value="ambiant">Ambiant</option>
                                            <option value="refrigere">Réfrigéré</option>
                                            <option value="congele">Congelé</option>
                                            <option value="sec">Sec</option>
                                            <option value="hors_sol">Hors sol</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Seuil d’alerte</label>
                                        <input v-model.number="form.seuil_alerte" type="number" step="0.01" :class="inputClass" placeholder="0" />
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection
                                title="Stock et seuils"
                                description="Paramètres de suivi des quantités."
                                :step="form.type === 'matiere_premiere' ? 5 : 4"
                                tone="amber"
                            >
                                <template #icon><Warehouse class="h-4 w-4" /></template>
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label :class="labelClass">Stock minimum</label>
                                        <input v-model.number="form.stock_min" type="number" :class="inputClass" placeholder="0" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Stock maximum</label>
                                        <input v-model.number="form.stock_max" type="number" :class="inputClass" placeholder="0" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Seuil d’alerte</label>
                                        <input v-model.number="form.seuil_alerte" type="number" :class="inputClass" placeholder="0" />
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection
                                title="Prix et tarification"
                                description="Grille tarifaire exprimée en FCFA."
                                :step="form.type === 'matiere_premiere' ? 6 : 5"
                                tone="indigo"
                            >
                                <template #icon><Tag class="h-4 w-4" /></template>
                                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    <div>
                                        <label :class="labelClass">Prix d’achat</label>
                                        <input v-model.number="form.prix_achat" type="number" step="0.01" :class="inputClass" placeholder="0" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Prix grossiste</label>
                                        <input
                                            v-model.number="form.prix_grossiste"
                                            type="number"
                                            step="0.01"
                                            :class="inputClass"
                                            placeholder="0"
                                            @input="calculerTTC"
                                        />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Prix détaillant</label>
                                        <input
                                            v-model.number="form.prix_detailant"
                                            type="number"
                                            step="0.01"
                                            :class="inputClass"
                                            placeholder="0"
                                            @input="calculerTTC"
                                        />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Prix relationnel</label>
                                        <input v-model.number="form.prix_relationnel" type="number" step="0.01" :class="inputClass" placeholder="0" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Prix passager</label>
                                        <input v-model.number="form.prix_passager" type="number" step="0.01" :class="inputClass" placeholder="0" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Prix supermarché</label>
                                        <input v-model.number="form.prix_supermarche" type="number" step="0.01" :class="inputClass" placeholder="0" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Prix caviste</label>
                                        <input v-model.number="form.prix_caviste" type="number" step="0.01" :class="inputClass" placeholder="0" />
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection
                                title="Métadonnées"
                                description="Tags et notes internes."
                                :step="form.type === 'matiere_premiere' ? 7 : 6"
                                tone="slate"
                            >
                                <template #icon><ClipboardList class="h-4 w-4" /></template>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label :class="labelClass">Tags / mots-clés</label>
                                        <input v-model="form.tags" :class="inputClass" placeholder="tag1, tag2, tag3…" />
                                        <p class="mt-1.5 text-[11px] text-slate-400">Séparez les tags par des virgules.</p>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Notes internes</label>
                                        <textarea
                                            v-model="form.notes_internes"
                                            rows="2"
                                            :class="inputClass"
                                            placeholder="Notes pour l’équipe…"
                                        ></textarea>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection
                                title="Statut"
                                description="Disponibilité de l’article."
                                :step="form.type === 'matiere_premiere' ? 8 : 7"
                                tone="emerald"
                            >
                                <template #icon><ShieldCheck class="h-4 w-4" /></template>
                                <label class="flex cursor-pointer items-center gap-2.5">
                                    <input
                                        v-model="form.actif"
                                        type="checkbox"
                                        class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                    />
                                    <span class="text-xs font-semibold text-slate-700">Actif à la vente</span>
                                </label>
                            </FormSection>
                        </form>
                    </div>

                    <footer class="flex items-center justify-end gap-2 border-t border-slate-200 bg-white px-5 py-3.5">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50"
                            @click="closeForm"
                        >
                            Annuler
                        </button>
                        <button
                            type="submit"
                            form="formulaire-article"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700"
                        >
                            <CheckCircle2 class="h-3.5 w-3.5" />
                            {{ editedArticle ? 'Modifier' : 'Créer l’article' }}
                        </button>
                    </footer>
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
                            <h3 class="text-lg font-black text-slate-900">Exporter les articles</h3>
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
                            @click="exporter(format.code)"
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
        </Teleport>

        <!-- Modal Détails Article -->
        <ArticleDetailsModal v-model="showDetailsModal" :article="selectedArticle" @edit="editArticle" @print="imprimerDetails" />
    </div>
</template>

<script setup lang="ts">
import ArticleDetailsModal from '@/components/modals/ArticleDetailsModal.vue';
import FormSection from '@/components/shared/FormSection.vue';
import PaginationSimple from '@/components/ui/PaginationSimple.vue';
import { useDataRefresh } from '@/composables/useDataRefresh';
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { getDownloadUrl } from '@/utils/url';
import {
    ArrowUpRight,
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
    RefreshCw,
    RotateCcw,
    Search,
    ShieldCheck,
    SlidersHorizontal,
    Tag,
    Trash2,
    Warehouse,
    X,
} from 'lucide-vue-next';
import { computed, nextTick, onMounted, onUnmounted, reactive, ref, watch } from 'vue';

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

const articles = ref([]);
const categories = ref([]);
const categoriesMP = ref([]);
const utilisateurs = ref([]);
const agences = ref([]);
const conditionnements = ref([]);
const referentielsFormulaireCharges = ref(false);
let referentielsFormulairePromise;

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
const showModalExport = ref(false);
const editedArticle = ref(null);
const showDetailsModal = ref(false);
const selectedArticle = ref(null);
const showPrixTooltip = ref(null);
const tooltipPosition = ref({ top: '0px', left: '0px' });
const articlesLoading = ref(false);
const pagination = reactive({
    currentPage: 1,
    lastPage: 1,
    from: 0,
    to: 0,
    total: 0,
});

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
});

const articlesFiltres = computed(() => articles.value);

const paginationMeta = computed(() => ({
    current_page: pagination.currentPage,
    last_page: pagination.lastPage,
    per_page: 10,
    total: pagination.total,
    from: pagination.from,
    to: pagination.to,
}));

const statistiques = computed(() => {
    const liste = articlesFiltres.value;

    return {
        actifs: liste.filter((article) => article.actif).length,
        categories: new Set(liste.map((article) => article.categorie?.id).filter(Boolean)).size,
        tarifies: liste.filter((article) => getPrixCount(article) > 0).length,
    };
});

function parametresArticles(page = 1) {
    return {
        paginated: 1,
        compact: 1,
        page,
        recherche: filtre.recherche || undefined,
        categorie_id: filtre.categorie || undefined,
        agence_id: filtre.agence || undefined,
        agence_uuid: null,
        type: filtre.type || undefined,
        actif: filtre.actif === '' ? undefined : filtre.actif,
        prix_min: filtre.prixMin === '' ? undefined : filtre.prixMin,
        prix_max: filtre.prixMax === '' ? undefined : filtre.prixMax,
        stock: filtre.stock || undefined,
        date_debut: filtre.dateDebut || undefined,
        date_fin: filtre.dateFin || undefined,
    };
}

let articlesRequestController;
async function chargerArticles(page = 1) {
    articlesRequestController?.abort();
    const requestController = new AbortController();
    articlesRequestController = requestController;
    articlesLoading.value = true;

    try {
        const response = await axiosInstance.get('/articles', {
            params: parametresArticles(page),
            signal: requestController.signal,
        });
        articles.value = Array.isArray(response.data?.data) ? response.data.data : [];
        pagination.currentPage = response.data?.current_page || 1;
        pagination.lastPage = response.data?.last_page || 1;
        pagination.from = response.data?.from || 0;
        pagination.to = response.data?.to || 0;
        pagination.total = response.data?.total || 0;
    } catch (error) {
        if (requestController.signal.aborted) {
            return;
        }

        console.error('Erreur lors du chargement des articles:', error);
        articles.value = [];
    } finally {
        if (articlesRequestController === requestController) {
            articlesLoading.value = false;
        }
    }
}

function allerPage(page) {
    if (page < 1 || page > pagination.lastPage || page === pagination.currentPage) {
        return;
    }

    chargerArticles(page);
}

async function chargerReferentielsFormulaire() {
    if (referentielsFormulaireCharges.value) {
        return;
    }

    if (referentielsFormulairePromise) {
        return referentielsFormulairePromise;
    }

    referentielsFormulairePromise = Promise.all([
        axiosInstance.get('/categories-mp'),
        axiosInstance.get('/api/utilisateurs'),
        axiosInstance.get('/api/conditionnements'),
    ])
        .then(([catsMP, users, conds]) => {
            categoriesMP.value = catsMP.data || [];
            utilisateurs.value = users.data || [];

            if (conds.data?.success && conds.data?.data) {
                conditionnements.value = conds.data.data;
            } else {
                conditionnements.value = Array.isArray(conds.data) ? conds.data : [];
            }

            referentielsFormulaireCharges.value = true;
        })
        .catch((error) => {
            console.error('Erreur lors du chargement des référentiels du formulaire:', error);
        })
        .finally(() => {
            referentielsFormulairePromise = null;
        });

    return referentielsFormulairePromise;
}

function fermerTooltipAuClic(event) {
    const isInGroup = event.target.closest('.group');
    const isInTooltip = event.target.closest('[class*="z-[9999]"]');
    if (!isInGroup && !isInTooltip) {
        showPrixTooltip.value = null;
    }

    const menuClique = event.target.closest('.article-actions-menu');
    document.querySelectorAll('.article-actions-menu[open]').forEach((menu) => {
        if (menu !== menuClique) {
            menu.removeAttribute('open');
        }
    });
}

function closeActionMenu(event) {
    event.currentTarget?.closest('details')?.removeAttribute('open');
}

async function rafraichirReferentielsArticles() {
    const [cats, locs] = await Promise.all([
        axiosInstance.get('/categories/all', { params: { include_inactive: 1 } }),
        axiosInstance.get('/agences/avec-articles'),
    ]);
    categories.value = cats.data || [];
    agences.value = locs.data || [];
}

useDataRefresh(['articles', 'categories-articles', 'agences', 'conditionnements'], async () => {
    referentielsFormulaireCharges.value = false;
    await Promise.all([chargerArticles(), rafraichirReferentielsArticles(), chargerReferentielsFormulaire()]);
});

onMounted(async () => {
    document.addEventListener('click', fermerTooltipAuClic);
    document.addEventListener('keydown', fermerModauxAuClavier);

    try {
        const [cats, locs] = await Promise.all([
            axiosInstance.get('/categories/all', { params: { include_inactive: 1 } }),
            axiosInstance.get('/agences/avec-articles'),
            chargerArticles(),
        ]);
        categories.value = cats.data || [];
        agences.value = locs.data || [];
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
        categories.value = [];
        agences.value = [];
    }
});

let filtreDebounce;
watch(filtre, () => {
    window.clearTimeout(filtreDebounce);
    filtreDebounce = window.setTimeout(() => chargerArticles(1), 300);
});

onUnmounted(() => {
    articlesRequestController?.abort();
    window.clearTimeout(filtreDebounce);
    document.removeEventListener('click', fermerTooltipAuClic);
    document.removeEventListener('keydown', fermerModauxAuClavier);
});

const codeCategorie = computed(() => {
    if (!form.categorie_id) return 'CAT';
    const cat = categories.value.find((c) => c && String(c.id) === String(form.categorie_id));
    return cat?.code || 'CAT';
});

function openAdd() {
    editedArticle.value = null;
    resetForm();
    showForm.value = true;
    chargerReferentielsFormulaire();
}

function editArticle(article) {
    editedArticle.value = article;
    Object.assign(form, article);
    showForm.value = true;
    chargerReferentielsFormulaire();
}

async function showDetails(article) {
    selectedArticle.value = article;
    showDetailsModal.value = true;

    try {
        const response = await axiosInstance.get('/articles/' + article.id);
        if (selectedArticle.value?.id === article.id) {
            selectedArticle.value = response.data;
        }
    } catch (error) {
        console.error("Erreur lors du chargement des détails de l'article:", error);
    }
}

const imprimerDetails = (article) => {
    const articleToPrint = article || selectedArticle.value;
    if (!articleToPrint || !articleToPrint.id) {
        if (window.$toast) {
            window.$toast.error('Aucun article sélectionné');
        }
        return;
    }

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
        form.unite = cat.conditionnement || cat.unite || '';
        form.conditionnement = cat.conditionnement || '';

        // Utiliser directement le type d'élément de la catégorie
        const validTypes = ['marchandise', 'matiere_premiere', 'produit_fini', 'emballage', 'service', 'autre'];
        form.type = validTypes.includes(cat.type_element) ? cat.type_element : '';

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
            alert("L'unité de mesure est obligatoire. Veuillez sélectionner une catégorie ou saisir une unité.");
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

    const selectedCategorie = categories.value?.find((c) => String(c?.id) === String(form.categorie_id));
    const selectedCategorieMP = categoriesMP.value?.find((c) => String(c?.id) === String(form.categorie_mp_id));
    const selectedResponsable = utilisateurs.value?.find((u) => String(u?.id) === String(form.responsable_id));
    const selectedLocalisation = agences.value?.find((a) => String(a?.id) === String(form.localisation));
    const payload = {
        ...form,
        categorie_uuid: selectedCategorie?.uuid ?? null,
        categorie_mp_uuid: selectedCategorieMP?.uuid ?? null,
        responsable_uuid: selectedResponsable?.uuid ?? null,
        localisation_uuid: selectedLocalisation?.uuid ?? null,
    };

    const pageApresEnregistrement = editedArticle.value ? pagination.currentPage : 1;
    const request = editedArticle.value
        ? axiosInstance.put(`/articles/${editedArticle.value.id}`, payload)
        : axiosInstance.post('/articles', payload);

    request
        .then(async () => {
            closeForm();
            await chargerArticles(pageApresEnregistrement);
        })
        .catch((err) => {
            console.error("Erreur d'enregistrement :", err.response?.data);
            alert('Erreur : ' + JSON.stringify(err.response?.data?.errors));
        });
}

function confirmDelete(id) {
    if (confirm('Supprimer cet article ?')) {
        axiosInstance.delete(`/articles/${id}`).then(async () => {
            const pageCible = articles.value.length === 1 && pagination.currentPage > 1 ? pagination.currentPage - 1 : pagination.currentPage;
            await chargerArticles(pageCible);
        });
    }
}

function closeForm() {
    showForm.value = false;
    resetForm();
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

function reinitialiserFiltres() {
    Object.assign(filtre, {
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
    });
}

function ouvrirModalExport() {
    showModalExport.value = true;
}

function fermerModalExport() {
    showModalExport.value = false;
}

function fermerModauxAuClavier(event) {
    if (event.key !== 'Escape') return;
    if (showForm.value) closeForm();
    else if (showModalExport.value) fermerModalExport();
    else if (showDetailsModal.value) showDetailsModal.value = false;
    else showPrixTooltip.value = null;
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

    const query = params.toString();
    window.open(getDownloadUrl(`/articles/export/${format}${query ? `?${query}` : ''}`), '_blank');
    fermerModalExport();
}

function formatPrix(prix) {
    if (!prix) return '0';
    return new Intl.NumberFormat('fr-FR').format(prix);
}

function getTypeLabel(type) {
    const typeLabels = {
        marchandise: 'Marchandise',
        matiere_premiere: 'Matière première',
        produit_fini: 'Produit fini',
        emballage: 'Emballage',
        service: 'Service',
        autre: 'Autre',
    };
    return typeLabels[type] || type || '';
}

function getTypeBadgeClass(type) {
    const badgeClasses = {
        marchandise: 'bg-emerald-50 text-emerald-700',
        matiere_premiere: 'bg-amber-50 text-amber-700',
        produit_fini: 'bg-sky-50 text-sky-700',
        emballage: 'bg-violet-50 text-violet-700',
        service: 'bg-yellow-50 text-yellow-700',
        autre: 'bg-slate-100 text-slate-600',
    };
    return badgeClasses[type] || 'bg-slate-100 text-slate-600';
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
    const tooltipWidth = 290;
    const tooltipHeight = 300; // Estimation
    const spacing = 8;

    let left = rect.left + rect.width / 2 - tooltipWidth / 2;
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
.line-clamp-1 {
    display: -webkit-box;
    overflow: hidden;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 1;
}

summary::-webkit-details-marker {
    display: none;
}
</style>
