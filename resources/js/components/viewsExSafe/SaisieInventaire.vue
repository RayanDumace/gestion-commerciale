<template>
    <div class="min-h-screen bg-slate-50">
        <div class="mx-auto w-full max-w-[1600px] space-y-5 px-4 py-5 lg:px-6">
            <!-- En-tête -->
            <header class="relative overflow-hidden rounded-3xl border border-indigo-100 bg-white shadow-sm">
                <div class="pointer-events-none absolute inset-y-0 right-0 w-2/3 bg-gradient-to-l from-indigo-50 via-indigo-50/40 to-transparent"></div>
                <div class="relative flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between lg:p-6">
                    <div class="flex items-start gap-4">
                        <div
                            class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-500 text-white shadow-lg shadow-indigo-500/25 sm:flex"
                        >
                            <ClipboardList class="h-6 w-6" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-indigo-600 uppercase">Gestion de stock · Inventaire</p>
                            <h1 class="mt-1 truncate text-xl font-bold text-slate-900 lg:text-2xl">Saisie d'inventaire physique</h1>
                            <p class="mt-1 max-w-2xl text-sm leading-5 text-slate-500">
                                Choisissez une agence, comptez les articles, enregistrez en brouillon puis validez depuis la liste.
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700"
                            @click="chargerTableauDeBord"
                        >
                            <RefreshCw class="h-4 w-4" :class="loadingTableau ? 'animate-spin' : ''" />
                            Actualiser
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-700"
                            @click="ouvrirNouvelInventaire"
                        >
                            <Plus class="h-4 w-4" />
                            Nouvel inventaire
                        </button>
                    </div>
                </div>
            </header>

            <!-- Statistiques -->
            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Brouillons</p>
                            <p class="mt-1 text-2xl font-bold text-amber-600">{{ statistiques.brouillons }}</p>
                            <p class="text-xs text-slate-500">à reprendre ou valider</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                            <FileClock class="h-5 w-5" />
                        </span>
                    </div>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Validés</p>
                            <p class="mt-1 text-2xl font-bold text-emerald-600">{{ statistiques.valides }}</p>
                            <p class="text-xs text-slate-500">inventaires clôturés</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                            <CheckCircle2 class="h-5 w-5" />
                        </span>
                    </div>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Écarts à justifier</p>
                            <p class="mt-1 text-2xl font-bold text-rose-600">{{ statistiques.ecartsNonJustifies }}</p>
                            <p class="text-xs text-slate-500">lignes en écart non justifiées</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                            <AlertTriangle class="h-5 w-5" />
                        </span>
                    </div>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Valeur des écarts</p>
                            <p class="mt-1 text-2xl font-bold text-violet-600">{{ fmtMontant(statistiques.valeurEcarts) }}</p>
                            <p class="text-xs text-slate-500">sur les inventaires validés</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                            <Coins class="h-5 w-5" />
                        </span>
                    </div>
                </article>
            </section>

            <!-- Brouillons -->
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-2 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Brouillons en cours</h2>
                        <p class="text-xs text-slate-500">Reprenez un comptage interrompu. Aucun stock n'est modifié avant validation.</p>
                    </div>
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-[11px] font-semibold text-amber-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        {{ brouillons.length }} brouillon(s)
                    </span>
                </div>

                <div v-if="loadingTableau" class="p-10 text-center text-sm text-slate-500">
                    <Loader2 class="mx-auto mb-3 h-5 w-5 animate-spin text-indigo-500" />
                    Chargement des brouillons…
                </div>
                <div v-else-if="brouillons.length === 0" class="p-10 text-center">
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-500">
                        <PackageSearch class="h-6 w-6" />
                    </div>
                    <p class="text-sm font-semibold text-slate-700">Aucun inventaire en brouillon</p>
                    <p class="mt-1 text-xs text-slate-500">Lancez un nouvel inventaire pour commencer un comptage.</p>
                    <button
                        type="button"
                        class="mt-4 inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
                        @click="ouvrirNouvelInventaire"
                    >
                        <Plus class="h-4 w-4" /> Créer un inventaire
                    </button>
                </div>
                <div v-else class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3">
                    <article
                        v-for="brouillon in brouillons"
                        :key="brouillon.id"
                        class="group rounded-2xl border border-slate-200 bg-slate-50/60 p-4 transition hover:border-indigo-200 hover:bg-white hover:shadow-sm"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-mono text-sm font-bold text-indigo-700">{{ brouillon.numero }}</p>
                                <p class="mt-0.5 truncate text-xs text-slate-500">{{ brouillon.entrepot?.libelle ?? 'Agence non précisée' }}</p>
                            </div>
                            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold text-amber-700 uppercase">Brouillon</span>
                        </div>
                        <dl class="mt-3 grid grid-cols-3 gap-2 text-center">
                            <div class="rounded-xl bg-white p-2 ring-1 ring-slate-100">
                                <dt class="text-[10px] font-semibold text-slate-400 uppercase">Articles</dt>
                                <dd class="text-sm font-bold text-slate-700">{{ brouillon.total_articles ?? 0 }}</dd>
                            </div>
                            <div class="rounded-xl bg-white p-2 ring-1 ring-slate-100">
                                <dt class="text-[10px] font-semibold text-slate-400 uppercase">Comptés</dt>
                                <dd class="text-sm font-bold text-indigo-600">{{ brouillon.articles_comptes ?? 0 }}</dd>
                            </div>
                            <div class="rounded-xl bg-white p-2 ring-1 ring-slate-100">
                                <dt class="text-[10px] font-semibold text-slate-400 uppercase">Écarts</dt>
                                <dd class="text-sm font-bold text-rose-600">{{ brouillon.articles_avec_ecarts ?? 0 }}</dd>
                            </div>
                        </dl>
                        <div class="mt-3 flex items-center gap-2">
                            <button
                                type="button"
                                class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-indigo-700"
                                @click="reprendreBrouillon(brouillon)"
                            >
                                <ArrowRight class="h-3.5 w-3.5" /> Reprendre
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-400 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600"
                                title="Supprimer le brouillon"
                                aria-label="Supprimer le brouillon"
                                @click="supprimerBrouillon(brouillon)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                    </article>
                </div>
            </section>
        </div>

        <!-- Modal 1 : choix de l'agence -->
        <div
            v-if="showAgenceModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
            @click.self="fermerAgenceModal"
        >
            <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 bg-gradient-to-r from-indigo-600 to-violet-600 px-5 py-4 text-white">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15">
                            <Building2 class="h-5 w-5" />
                        </span>
                        <div>
                            <h3 class="text-base font-bold">Nouvel inventaire</h3>
                            <p class="text-xs text-indigo-100">Choisissez l'agence à inventorier.</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1 text-indigo-100 transition hover:bg-white/10 hover:text-white"
                        aria-label="Fermer"
                        @click="fermerAgenceModal"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-4 p-5" @submit.prevent="demarrerComptage">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Agence / entrepôt <span class="text-rose-500">*</span></label>
                        <select
                            v-model="agenceForm.entrepot_id"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        >
                            <option value="" disabled>Sélectionner une agence…</option>
                            <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                {{ agence.libelle }}
                            </option>
                        </select>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Date de l'inventaire</label>
                            <input
                                v-model="agenceForm.date_inventaire"
                                type="date"
                                class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                            />
                        </div>
                        <div class="flex items-end">
                            <label class="flex w-full cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50">
                                <input v-model="agenceForm.inclure_tous_articles" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                Afficher tous les articles
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Commentaire <span class="font-normal text-slate-400">(facultatif)</span></label>
                        <textarea
                            v-model="agenceForm.commentaire"
                            rows="2"
                            placeholder="Ex : inventaire mensuel, comptage du dépôt…"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        ></textarea>
                    </div>

                    <p class="rounded-xl bg-indigo-50/70 px-3 py-2 text-[11px] leading-5 text-indigo-700">
                        « Afficher tous les articles » inclut les articles sans ligne de stock dans l'agence. Décochez pour ne voir que les articles déjà suivis.
                    </p>

                    <div class="flex justify-end gap-2 pt-1">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                            @click="fermerAgenceModal"
                        >
                            Annuler
                        </button>
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="!agenceForm.entrepot_id || loadingArticles"
                        >
                            <Loader2 v-if="loadingArticles" class="h-4 w-4 animate-spin" />
                            <ArrowRight v-else class="h-4 w-4" />
                            Ouvrir le comptage
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal 2 : comptage -->
        <div v-if="showComptage" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-2 backdrop-blur-sm sm:p-4">
            <div class="flex max-h-[96vh] w-full max-w-[1500px] flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex flex-col gap-3 border-b border-slate-100 bg-white px-4 py-3 sm:px-5">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                <Boxes class="h-5 w-5" />
                            </span>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-bold text-slate-900">Comptage physique</h3>
                                    <span v-if="entrepotSelectionne" class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700">
                                        {{ entrepotSelectionne.libelle }}
                                    </span>
                                    <span v-if="currentDraftId" class="rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700">Brouillon</span>
                                </div>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    Saisissez le stock réel constaté. L'écart se calcule automatiquement.
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            aria-label="Fermer le comptage"
                            @click="fermerComptage"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <div class="relative flex-1">
                            <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                v-model="filtres.recherche"
                                type="search"
                                placeholder="Rechercher par nom, code ou catégorie…"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pr-3 pl-9 text-sm focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                            />
                        </div>
                        <select
                            v-model="filtres.categorie"
                            class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10 sm:w-52"
                        >
                            <option value="">Toutes les catégories</option>
                            <option v-for="categorie in categories" :key="categorie.id" :value="categorie.id">{{ categorie.libelle }}</option>
                        </select>
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-white">
                            <input v-model="inclureTous" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" @change="rechargerArticles" />
                            Tous les articles
                        </label>
                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-600 transition hover:border-indigo-300 hover:text-indigo-700"
                            @click="toutConforme"
                        >
                            <CheckCircle2 class="h-4 w-4" /> Tout conforme
                        </button>
                    </div>
                </div>

                <div class="min-h-0 flex-1 overflow-auto">
                    <table class="w-full min-w-[980px] text-sm">
                        <thead class="sticky top-0 z-10 bg-slate-50 text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th class="px-4 py-3 text-left">Code</th>
                                <th class="px-4 py-3 text-left">Article</th>
                                <th class="px-4 py-3 text-left">Catégorie</th>
                                <th class="px-4 py-3 text-right">Stock théorique</th>
                                <th class="px-4 py-3 text-center">Stock réel</th>
                                <th class="px-4 py-3 text-right">Écart</th>
                                <th class="px-4 py-3 text-right">Valeur écart</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="article in articlesFiltres"
                                :key="article.id"
                                class="transition"
                                :class="ligneClass(article)"
                            >
                                <td class="px-4 py-2.5">
                                    <span class="rounded-lg bg-slate-100 px-2 py-1 font-mono text-[11px] font-semibold text-slate-600">{{ article.code }}</span>
                                </td>
                                <td class="px-4 py-2.5">
                                    <p class="font-semibold text-slate-800">{{ article.nom }}</p>
                                    <p class="text-[11px] text-slate-400">{{ article.unite || 'unité' }}</p>
                                </td>
                                <td class="px-4 py-2.5">
                                    <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-[11px] font-medium text-indigo-700">
                                        {{ article.categorie?.libelle || '—' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right font-semibold text-slate-700">{{ fmtQty(article.stock_theorique) }}</td>
                                <td class="px-4 py-2.5 text-center">
                                    <input
                                        v-model.number="article.stock_reel"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        placeholder="—"
                                        class="w-24 rounded-xl border px-3 py-2 text-center text-sm font-bold shadow-sm transition focus:ring-4 focus:outline-none"
                                        :class="inputClass(article)"
                                        @input="calculerEcart(article)"
                                    />
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <span class="inline-flex items-center gap-1 font-bold" :class="ecartClass(article)">
                                        <TrendingUp v-if="article.ecart > 0" class="h-3.5 w-3.5" />
                                        <TrendingDown v-else-if="article.ecart < 0" class="h-3.5 w-3.5" />
                                        <Minus v-else class="h-3.5 w-3.5 text-slate-300" />
                                        {{ article.ecart > 0 ? '+' : '' }}{{ fmtQty(article.ecart) }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right font-medium" :class="ecartClass(article)">
                                    {{ fmtMontant(article.valeur_ecart) }}
                                </td>
                            </tr>
                            <tr v-if="articlesFiltres.length === 0">
                                <td colspan="7" class="px-4 py-16 text-center">
                                    <PackageSearch class="mx-auto mb-3 h-8 w-8 text-slate-300" />
                                    <p class="text-sm font-semibold text-slate-600">Aucun article à afficher</p>
                                    <p class="mt-1 text-xs text-slate-400">Modifiez la recherche ou activez « Tous les articles ».</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-100 bg-white px-4 py-3 sm:px-5">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-lg bg-slate-100 px-2.5 py-1.5 font-semibold text-slate-600">
                                {{ articles.length }} article(s)
                            </span>
                            <span class="rounded-lg bg-indigo-50 px-2.5 py-1.5 font-semibold text-indigo-700">
                                {{ comptes.length }} compté(s)
                            </span>
                            <span class="rounded-lg bg-rose-50 px-2.5 py-1.5 font-semibold text-rose-700">
                                {{ ecarts.length }} écart(s)
                            </span>
                            <span class="rounded-lg bg-violet-50 px-2.5 py-1.5 font-semibold text-violet-700">
                                {{ fmtMontant(valeurEcart) }}
                            </span>
                        </div>
                        <div class="flex flex-wrap justify-end gap-2">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                                @click="fermerComptage"
                            >
                                Fermer
                            </button>
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                                :disabled="comptes.length === 0"
                                @click="ouvrirConfirmation"
                            >
                                <Save class="h-4 w-4" />
                                Enregistrer le brouillon
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal 3 : confirmation -->
        <div
            v-if="showConfirmation"
            class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
            @click.self="showConfirmation = false"
        >
            <div class="w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 bg-gradient-to-r from-indigo-600 to-violet-600 px-5 py-4 text-white">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15">
                            <Save class="h-5 w-5" />
                        </span>
                        <div>
                            <h3 class="text-base font-bold">Confirmer l'enregistrement</h3>
                            <p class="text-xs text-indigo-100">L'inventaire sera enregistré en brouillon.</p>
                        </div>
                    </div>
                    <button type="button" class="rounded-lg p-1 text-indigo-100 transition hover:bg-white/10" aria-label="Fermer" @click="showConfirmation = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="space-y-4 p-5">
                    <div class="rounded-2xl border border-indigo-100 bg-indigo-50/60 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-semibold tracking-wide text-indigo-500 uppercase">Agence</p>
                                <p class="text-sm font-bold text-slate-800">{{ entrepotSelectionne?.libelle ?? '—' }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-[11px] font-semibold tracking-wide text-indigo-500 uppercase">Date</p>
                                <p class="text-sm font-bold text-slate-800">{{ formatDate(agenceForm.date_inventaire) }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div class="rounded-xl border border-slate-200 p-3 text-center">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase">Articles</p>
                            <p class="text-lg font-bold text-slate-800">{{ articles.length }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-3 text-center">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase">Comptés</p>
                            <p class="text-lg font-bold text-indigo-600">{{ comptes.length }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-3 text-center">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase">Écarts</p>
                            <p class="text-lg font-bold text-rose-600">{{ ecarts.length }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-3 text-center">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase">Valeur</p>
                            <p class="text-sm font-bold text-violet-600">{{ fmtMontant(valeurEcart) }}</p>
                        </div>
                    </div>

                    <p class="rounded-xl bg-amber-50 px-3 py-2 text-[11px] leading-5 text-amber-700">
                        Aucun mouvement de stock n'est généré maintenant. Les entrées/sorties seront créées lors de la validation depuis la liste des inventaires.
                    </p>

                    <div class="flex justify-end gap-2">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                            @click="showConfirmation = false"
                        >
                            Revenir au comptage
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="saving"
                            @click="confirmerEnregistrement"
                        >
                            <Loader2 v-if="saving" class="h-4 w-4 animate-spin" />
                            <Save v-else class="h-4 w-4" />
                            Confirmer
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { useDataRefresh } from '@/composables/useDataRefresh';
import axiosInstance from '@/lib/axios';
import {
    AlertTriangle,
    ArrowRight,
    Boxes,
    Building2,
    CheckCircle2,
    ClipboardList,
    Coins,
    FileClock,
    Loader2,
    Minus,
    PackageSearch,
    Plus,
    RefreshCw,
    Save,
    Search,
    Trash2,
    TrendingDown,
    TrendingUp,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, reactive, ref } from 'vue';

const agences = ref([]);
const categories = ref([]);
const inventaires = ref([]);
const brouillons = ref([]);

const loadingTableau = ref(false);
const loadingArticles = ref(false);
const saving = ref(false);

const showAgenceModal = ref(false);
const showComptage = ref(false);
const showConfirmation = ref(false);

const entrepotSelectionne = ref(null);
const currentDraftId = ref(null);
const articles = ref([]);
const inclureTous = ref(false);

const agenceForm = reactive({
    entrepot_id: '',
    date_inventaire: new Date().toISOString().slice(0, 10),
    commentaire: '',
    inclure_tous_articles: false,
});

const filtres = reactive({
    recherche: '',
    categorie: '',
});

const comptes = computed(() =>
    articles.value.filter((article) => article.stock_reel !== null && article.stock_reel !== undefined && article.stock_reel !== ''),
);

const ecarts = computed(() => articles.value.filter((article) => Math.abs(Number(article.ecart || 0)) > 0.0001));

const valeurEcart = computed(() => ecarts.value.reduce((total, article) => total + Math.abs(Number(article.valeur_ecart || 0)), 0));

const articlesFiltres = computed(() => {
    const terme = filtres.recherche.trim().toLowerCase();

    return articles.value
        .filter((article) => {
            if (filtres.categorie && String(article.categorie?.id ?? '') !== String(filtres.categorie)) {
                return false;
            }

            if (!terme) {
                return true;
            }

            return [article.nom, article.code, article.categorie?.libelle]
                .filter(Boolean)
                .some((valeur) => String(valeur).toLowerCase().includes(terme));
        })
        .slice()
        .sort((a, b) => String(a.nom ?? '').localeCompare(String(b.nom ?? ''), 'fr', { sensitivity: 'base' }));
});

const statistiques = computed(() => {
    const valides = inventaires.value.filter((inventaire) => inventaire.statut === 'valide');

    return {
        brouillons: brouillons.value.length,
        valides: valides.length,
        ecartsNonJustifies: valides.reduce(
            (total, inventaire) => total + Math.max(0, Number(inventaire.lignes_ecart ?? 0) - Number(inventaire.lignes_ecart_justifiees ?? 0)),
            0,
        ),
        valeurEcarts: valides.reduce((total, inventaire) => total + Number(inventaire.valeur_ecarts || 0), 0),
    };
});

function fmtQty(valeur) {
    return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(Number(valeur || 0));
}

function fmtMontant(valeur) {
    return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(valeur || 0))} FCFA`;
}

function formatDate(valeur) {
    if (!valeur) {
        return '—';
    }

    const date = new Date(`${String(valeur).slice(0, 10)}T00:00:00`);

    return Number.isNaN(date.getTime()) ? '—' : date.toLocaleDateString('fr-FR');
}

function ligneClass(article) {
    if (Number(article.ecart) > 0) {
        return 'bg-emerald-50/40';
    }

    if (Number(article.ecart) < 0) {
        return 'bg-rose-50/40';
    }

    if (article.stock_reel !== null && article.stock_reel !== undefined && article.stock_reel !== '') {
        return 'bg-indigo-50/30';
    }

    return '';
}

function inputClass(article) {
    if (Number(article.ecart) > 0) {
        return 'border-emerald-300 bg-emerald-50 text-emerald-800 focus:border-emerald-500 focus:ring-emerald-500/10';
    }

    if (Number(article.ecart) < 0) {
        return 'border-rose-300 bg-rose-50 text-rose-800 focus:border-rose-500 focus:ring-rose-500/10';
    }

    if (article.stock_reel !== null && article.stock_reel !== undefined && article.stock_reel !== '') {
        return 'border-indigo-300 bg-indigo-50 text-indigo-800 focus:border-indigo-500 focus:ring-indigo-500/10';
    }

    return 'border-slate-200 bg-white text-slate-700 focus:border-indigo-500 focus:ring-indigo-500/10';
}

function ecartClass(article) {
    if (Number(article.ecart) > 0) {
        return 'text-emerald-600';
    }

    if (Number(article.ecart) < 0) {
        return 'text-rose-600';
    }

    return 'text-slate-400';
}

function calculerEcart(article) {
    if (article.stock_reel === null || article.stock_reel === undefined || article.stock_reel === '') {
        article.stock_reel = null;
        article.ecart = 0;
        article.valeur_ecart = 0;

        return;
    }

    const stockReel = Math.max(0, Number(article.stock_reel));
    article.stock_reel = stockReel;
    article.ecart = stockReel - Number(article.stock_theorique || 0);
    article.valeur_ecart = article.ecart * Number(article.prix_achat || article.prix_vente_ht || 0);
}

function toutConforme() {
    articlesFiltres.value.forEach((article) => {
        article.stock_reel = Number(article.stock_theorique || 0);
        article.ecart = 0;
        article.valeur_ecart = 0;
    });
}

async function chargerReferentiels() {
    const [agencesResponse, categoriesResponse] = await Promise.all([
        axiosInstance.get('/agences', { params: { all: true } }),
        axiosInstance.get('/categories/all'),
    ]);

    agences.value = Array.isArray(agencesResponse.data) ? agencesResponse.data : agencesResponse.data?.data || [];
    categories.value = Array.isArray(categoriesResponse.data) ? categoriesResponse.data : categoriesResponse.data?.data || [];
}

async function chargerTableauDeBord() {
    loadingTableau.value = true;

    try {
        const response = await axiosInstance.get('/inventaire/liste');
        inventaires.value = response.data?.data || [];
        brouillons.value = inventaires.value.filter((inventaire) => inventaire.statut === 'brouillon');
    } catch (error) {
        console.error('Erreur lors du chargement des inventaires:', error);
        window.$toast?.error('Impossible de charger les inventaires.');
    } finally {
        loadingTableau.value = false;
    }
}

function ouvrirNouvelInventaire() {
    currentDraftId.value = null;
    entrepotSelectionne.value = null;
    agenceForm.entrepot_id = '';
    agenceForm.date_inventaire = new Date().toISOString().slice(0, 10);
    agenceForm.commentaire = '';
    agenceForm.inclure_tous_articles = false;
    inclureTous.value = false;
    showAgenceModal.value = true;
}

function fermerAgenceModal() {
    if (loadingArticles.value) {
        return;
    }

    showAgenceModal.value = false;
}

async function demarrerComptage() {
    if (!agenceForm.entrepot_id) {
        return;
    }

    entrepotSelectionne.value = agences.value.find((agence) => String(agence.id) === String(agenceForm.entrepot_id)) ?? null;
    inclureTous.value = Boolean(agenceForm.inclure_tous_articles);
    currentDraftId.value = null;
    articles.value = [];

    await chargerArticles();
    showAgenceModal.value = false;
    showComptage.value = true;
}

async function chargerArticles() {
    if (!agenceForm.entrepot_id) {
        return;
    }

    loadingArticles.value = true;

    try {
        const response = await axiosInstance.get('/inventaire', {
            params: {
                entrepot_id: agenceForm.entrepot_id,
                inclure_tous_articles: inclureTous.value ? 1 : 0,
            },
        });

        const existants = new Map(articles.value.map((article) => [String(article.id), article]));

        articles.value = (response.data || []).map((article) => {
            const existant = existants.get(String(article.id));

            return {
                ...article,
                stock_reel: existant?.stock_reel ?? null,
                ecart: existant?.ecart ?? 0,
                valeur_ecart: existant?.valeur_ecart ?? 0,
            };
        });
    } catch (error) {
        console.error('Erreur lors du chargement des articles:', error);
        window.$toast?.error("Impossible de charger les articles de l'agence.");
    } finally {
        loadingArticles.value = false;
    }
}

async function rechargerArticles() {
    await chargerArticles();
}

async function reprendreBrouillon(brouillon) {
    loadingArticles.value = true;

    try {
        const response = await axiosInstance.get(`/inventaire/${brouillon.id}`);
        const data = response.data?.data;

        if (!data) {
            throw new Error('Inventaire introuvable');
        }

        currentDraftId.value = data.id;
        entrepotSelectionne.value = data.entrepot ?? null;
        agenceForm.entrepot_id = data.entrepot_id ?? data.entrepot?.id ?? '';
        agenceForm.date_inventaire = String(data.date_inventaire || '').slice(0, 10) || new Date().toISOString().slice(0, 10);
        agenceForm.commentaire = data.commentaire ?? '';
        inclureTous.value = false;

        articles.value = (data.lignes || []).map((ligne) => ({
            id: ligne.article_id ?? ligne.article?.id,
            code: ligne.article?.code,
            nom: ligne.article?.nom,
            categorie: ligne.article?.categorie,
            entrepot: ligne.entrepot,
            stock_theorique: ligne.stock_theorique,
            stock_reel: ligne.stock_reel,
            ecart: ligne.ecart,
            valeur_ecart: ligne.valeur_ecart,
            prix_achat: ligne.prix_unitaire,
            prix_vente_ht: ligne.prix_unitaire,
            unite: ligne.unite,
        }));

        showComptage.value = true;
    } catch (error) {
        console.error('Erreur lors de la reprise du brouillon:', error);
        window.$toast?.error('Impossible de reprendre ce brouillon.');
    } finally {
        loadingArticles.value = false;
    }
}

function fermerComptage() {
    showComptage.value = false;
    showConfirmation.value = false;
}

function ouvrirConfirmation() {
    if (comptes.value.length === 0) {
        window.$toast?.warning('Saisissez au moins un stock réel avant d’enregistrer.');

        return;
    }

    showConfirmation.value = true;
}

function construirePayload() {
    return {
        entrepot_id: Number(agenceForm.entrepot_id),
        date_inventaire: agenceForm.date_inventaire,
        commentaire: agenceForm.commentaire,
        inclure_tous_articles: inclureTous.value,
        articles: articles.value.map((article) => ({
            article_id: article.id,
            entrepot_id: article.entrepot?.id ?? Number(agenceForm.entrepot_id),
            stock_reel: article.stock_reel,
            prix_unitaire: article.prix_achat ?? article.prix_vente_ht ?? 0,
            unite: article.unite,
        })),
    };
}

async function confirmerEnregistrement() {
    saving.value = true;

    try {
        const payload = construirePayload();
        const response = currentDraftId.value
            ? await axiosInstance.put(`/inventaire/${currentDraftId.value}`, payload)
            : await axiosInstance.post('/inventaire', payload);

        const numero = response.data?.data?.numero;
        window.$toast?.success(
            currentDraftId.value
                ? 'Brouillon mis à jour avec succès.'
                : `Inventaire ${numero ?? ''} enregistré en brouillon.`,
        );

        showConfirmation.value = false;
        showComptage.value = false;
        currentDraftId.value = null;
        articles.value = [];
        await chargerTableauDeBord();
    } catch (error) {
        console.error('Erreur lors de l’enregistrement de l’inventaire:', error);
        const message = error?.response?.data?.message || "Impossible d'enregistrer l'inventaire.";
        window.$toast?.error(message);
    } finally {
        saving.value = false;
    }
}

async function supprimerBrouillon(brouillon) {
    if (!window.confirm(`Supprimer le brouillon ${brouillon.numero} ?`)) {
        return;
    }

    try {
        await axiosInstance.delete(`/inventaire/${brouillon.id}`);
        window.$toast?.success('Brouillon supprimé.');
        await chargerTableauDeBord();
    } catch (error) {
        console.error('Erreur lors de la suppression du brouillon:', error);
        window.$toast?.error('Impossible de supprimer ce brouillon.');
    }
}

useDataRefresh(['inventaires', 'stock', 'articles', 'categories-articles', 'agences'], async () => {
    await Promise.all([chargerReferentiels(), chargerTableauDeBord()]);
});

onMounted(async () => {
    loadingTableau.value = true;

    try {
        await Promise.all([chargerReferentiels(), chargerTableauDeBord()]);
    } catch (error) {
        console.error('Erreur lors du chargement initial:', error);
        window.$toast?.error('Impossible de charger les données du module inventaire.');
    } finally {
        loadingTableau.value = false;
    }
});
</script>
