<template>
    <div class="min-h-screen bg-slate-50">
        <div class="mx-auto w-full max-w-[1600px] space-y-5 px-4 py-5 lg:px-6">
            <header class="relative overflow-hidden rounded-3xl border border-indigo-100 bg-white shadow-sm">
                <div
                    class="pointer-events-none absolute inset-y-0 right-0 w-2/3 bg-gradient-to-l from-indigo-50 via-indigo-50/40 to-transparent"
                ></div>
                <div class="relative flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between lg:p-6">
                    <div class="flex items-start gap-4">
                        <div
                            class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-500 text-white shadow-lg shadow-indigo-500/25 sm:flex"
                        >
                            <Scale class="h-6 w-6" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-indigo-600 uppercase">Gestion de stock · Inventaire</p>
                            <h1 class="mt-1 truncate text-xl font-bold text-slate-900 lg:text-2xl">Valorisation du stock</h1>
                            <p class="mt-1 max-w-2xl text-sm leading-5 text-slate-500">
                                Coût moyen pondéré et coût standard, à la date du jour ou à une date d'arrêté, avec comparaison et exports.
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm font-semibold text-emerald-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-100"
                            @click="exporterCsv"
                        >
                            <Download class="h-4 w-4" />
                            Exporter CSV
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm font-semibold text-rose-700 shadow-sm transition hover:border-rose-300 hover:bg-rose-100"
                            @click="exporterPdf"
                        >
                            <FileText class="h-4 w-4" />
                            Exporter PDF
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700"
                            @click="chargerValorisation"
                        >
                            <RefreshCw class="h-4 w-4" :class="loading ? 'animate-spin' : ''" />
                            Actualiser
                        </button>
                    </div>
                </div>
            </header>

            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Valeur CMUP</p>
                            <p class="mt-1 text-2xl font-bold text-indigo-600">{{ fmtMontant(totaux.valeur_cmp) }}</p>
                            <p class="text-xs text-slate-500">
                                {{ totaux.articles_valorises }} article(s) valorisé(s) · net {{ fmtMontant(totaux.valeur_nette) }}
                            </p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                            <Coins class="h-5 w-5" />
                        </span>
                    </div>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Valeur standard</p>
                            <p class="mt-1 text-2xl font-bold text-emerald-600">{{ valeurStandardTotale }}</p>
                            <p class="text-xs text-slate-500">{{ totaux.articles_sans_standard }} article(s) sans coût standard</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                            <Gauge class="h-5 w-5" />
                        </span>
                    </div>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Écart standard / CMUP</p>
                            <p class="mt-1 text-2xl font-bold" :class="(totaux.ecart_valeur || 0) >= 0 ? 'text-amber-600' : 'text-rose-600'">
                                {{ fmtMontant(totaux.ecart_valeur) }}
                            </p>
                            <p class="text-xs text-slate-500">standard moins CMUP</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                            <TrendingUp class="h-5 w-5" />
                        </span>
                    </div>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Qualité des coûts</p>
                            <p class="mt-1 text-2xl font-bold text-slate-700">{{ totaux.articles_cout_estime }}</p>
                            <p class="text-xs text-slate-500">coût estimé · {{ totaux.articles_sans_cout }} non valorisé(s)</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                            <AlertTriangle class="h-5 w-5" />
                        </span>
                    </div>
                </article>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-12">
                    <div class="xl:col-span-2">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500 uppercase">Date d'arrêté</label>
                        <input
                            v-model="filtres.date_arret"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                        />
                    </div>
                    <div class="xl:col-span-2">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500 uppercase">Agence</label>
                        <select
                            v-model="filtres.entrepot_id"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                        >
                            <option value="">Toutes les agences</option>
                            <option v-for="agence in agences" :key="agence.id" :value="agence.id">{{ agence.libelle }}</option>
                        </select>
                    </div>
                    <div class="xl:col-span-3">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500 uppercase">Catégorie</label>
                        <select
                            v-model="filtres.categorie_id"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                        >
                            <option value="">Toutes les catégories</option>
                            <option v-for="categorie in categories" :key="categorie.id" :value="categorie.id">{{ categorie.libelle }}</option>
                        </select>
                    </div>
                    <div class="xl:col-span-3">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500 uppercase">Article</label>
                        <select
                            v-model="filtres.article_id"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                        >
                            <option value="">Tous les articles</option>
                            <option v-for="article in articles" :key="article.id" :value="article.id">{{ article.nom }}</option>
                        </select>
                    </div>
                    <div class="flex items-end xl:col-span-2">
                        <label
                            class="flex w-full cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-medium text-slate-600"
                        >
                            <input v-model="filtres.inclure_stock_zero" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                            Stock à zéro
                        </label>
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                    <span>{{ lignes.length }} ligne(s) · arrêté au {{ fmtDate(meta.date_arret) }}</span>
                    <span v-if="meta.genere_le">Calculé le {{ fmtDateHeure(meta.genere_le) }}</span>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-2 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Synthèse et comparaison des méthodes</h2>
                        <p class="text-xs text-slate-500">
                            CMUP calculé sur les mouvements validés (sorties déduites), comparé au coût standard saisi par article.
                        </p>
                    </div>
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-[11px] font-semibold text-slate-700">
                        {{ fmtQty(totaux.quantite) }} unités valorisées
                    </span>
                </div>

                <div
                    v-if="!loading && lignes.length > 0"
                    class="grid grid-cols-2 gap-px border-b border-slate-100 bg-slate-100 sm:grid-cols-3 xl:grid-cols-6"
                >
                    <div class="bg-white px-4 py-3">
                        <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Quantité valorisée</p>
                        <p class="mt-0.5 text-sm font-bold text-slate-800">{{ fmtQty(totaux.quantite) }}</p>
                    </div>
                    <div class="bg-white px-4 py-3">
                        <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Valeur CMUP</p>
                        <p class="mt-0.5 text-sm font-bold text-indigo-600">{{ fmtMontant(totaux.valeur_cmp) }}</p>
                    </div>
                    <div class="bg-white px-4 py-3">
                        <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Dépréciation</p>
                        <p class="mt-0.5 text-sm font-bold text-rose-600">{{ fmtMontant(totaux.depreciation_cumulee) }}</p>
                    </div>
                    <div class="bg-white px-4 py-3">
                        <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Valeur nette</p>
                        <p class="mt-0.5 text-sm font-bold text-slate-900">{{ fmtMontant(totaux.valeur_nette) }}</p>
                    </div>
                    <div class="bg-white px-4 py-3">
                        <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Valeur standard</p>
                        <p class="mt-0.5 text-sm font-bold text-emerald-600">{{ valeurStandardTotale }}</p>
                    </div>
                    <div class="bg-white px-4 py-3">
                        <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Écart standard / CMUP</p>
                        <p class="mt-0.5 text-sm font-bold" :class="(totaux.ecart_valeur || 0) >= 0 ? 'text-amber-600' : 'text-rose-600'">
                            {{ fmtMontant(totaux.ecart_valeur) }}
                        </p>
                    </div>
                </div>

                <div v-if="loading" class="p-10 text-center text-sm text-slate-500">
                    <Loader2 class="mx-auto mb-3 h-5 w-5 animate-spin text-indigo-500" />
                    Calcul de la valorisation…
                </div>
                <div v-else-if="lignes.length === 0" class="p-10 text-center">
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-500">
                        <PackageSearch class="h-6 w-6" />
                    </div>
                    <p class="text-sm font-semibold text-slate-700">Aucun article à valoriser</p>
                    <p class="mt-1 text-xs text-slate-500">Ajustez la date, l'agence ou les filtres.</p>
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full min-w-[1400px] text-sm">
                        <thead class="bg-slate-50 text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th class="px-4 py-3 text-left">Article</th>
                                <th class="px-4 py-3 text-right">Quantité</th>
                                <th class="px-4 py-3 text-right">CMUP unitaire</th>
                                <th class="px-4 py-3 text-right">Valeur CMUP</th>
                                <th class="px-4 py-3 text-right">Dépréciation</th>
                                <th class="px-4 py-3 text-right">Valeur nette</th>
                                <th class="px-4 py-3 text-right">Coût standard</th>
                                <th class="px-4 py-3 text-right">Valeur standard</th>
                                <th class="px-4 py-3 text-right">Écart</th>
                                <th class="px-4 py-3 text-center">Part</th>
                                <th class="px-4 py-3 text-center">Valorisation</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="ligne in lignes" :key="ligne.article_id" class="transition hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <p class="text-xs font-semibold text-slate-800">{{ ligne.nom }}</p>
                                    <p class="font-mono text-[11px] text-slate-400">
                                        {{ ligne.code }}<span v-if="ligne.categorie"> · {{ ligne.categorie }}</span>
                                    </p>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <p class="text-xs font-bold text-slate-700">{{ fmtQty(ligne.quantite) }}</p>
                                    <p class="text-[11px] text-slate-400">{{ ligne.unite }}</p>
                                </td>
                                <td class="px-4 py-3 text-right text-xs text-slate-600">
                                    {{ ligne.cmp_unitaire !== null ? fmtMontant(ligne.cmp_unitaire) : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right text-xs font-semibold text-indigo-700">
                                    {{ ligne.valeur_cmp !== null ? fmtMontant(ligne.valeur_cmp) : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right text-xs font-semibold text-rose-600">
                                    {{ ligne.depreciation_cumulee ? fmtMontant(ligne.depreciation_cumulee) : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right text-xs font-semibold text-slate-800">
                                    {{ ligne.valeur_nette !== null ? fmtMontant(ligne.valeur_nette) : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right text-xs text-slate-600">
                                    <button
                                        v-if="ligne.standard_unitaire === null"
                                        type="button"
                                        class="rounded-lg border border-dashed border-indigo-300 px-2 py-1 text-[11px] font-semibold text-indigo-600 transition hover:bg-indigo-50"
                                        @click="ouvrirStandard(ligne)"
                                    >
                                        Définir
                                    </button>
                                    <span v-else>{{ fmtMontant(ligne.standard_unitaire) }}</span>
                                </td>
                                <td class="px-4 py-3 text-right text-xs font-semibold text-emerald-700">
                                    {{ ligne.valeur_standard !== null ? fmtMontant(ligne.valeur_standard) : '—' }}
                                </td>
                                <td
                                    class="px-4 py-3 text-right text-xs font-semibold"
                                    :class="
                                        ligne.ecart_valeur === null
                                            ? 'text-slate-400'
                                            : ligne.ecart_valeur > 0
                                              ? 'text-amber-600'
                                              : ligne.ecart_valeur < 0
                                                ? 'text-rose-600'
                                                : 'text-slate-500'
                                    "
                                >
                                    {{ ligne.ecart_valeur !== null ? fmtMontant(ligne.ecart_valeur) : '—' }}
                                </td>
                                <td class="px-4 py-3 text-center text-xs text-slate-500">
                                    {{ ligne.part !== null ? `${fmtQty(ligne.part)} %` : '—' }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold uppercase"
                                        :class="statutValorisation(ligne).class"
                                        :title="detailCouts(ligne)"
                                    >
                                        {{ statutValorisation(ligne).label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700"
                                        title="Actions"
                                        aria-label="Actions"
                                        :aria-expanded="menuLigne?.article_id === ligne.article_id"
                                        @click="toggleMenu($event, ligne)"
                                    >
                                        <MoreHorizontal class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-indigo-50/70 font-semibold text-slate-700">
                            <tr>
                                <td class="px-4 py-3 text-xs uppercase">Total</td>
                                <td class="px-4 py-3 text-right text-xs">{{ fmtQty(totaux.quantite) }}</td>
                                <td class="px-4 py-3"></td>
                                <td class="px-4 py-3 text-right text-xs text-indigo-700">{{ fmtMontant(totaux.valeur_cmp) }}</td>
                                <td class="px-4 py-3 text-right text-xs text-rose-600">{{ fmtMontant(totaux.depreciation_cumulee) }}</td>
                                <td class="px-4 py-3 text-right text-xs text-slate-800">{{ fmtMontant(totaux.valeur_nette) }}</td>
                                <td class="px-4 py-3"></td>
                                <td class="px-4 py-3 text-right text-xs text-emerald-700">{{ valeurStandardTotale }}</td>
                                <td class="px-4 py-3 text-right text-xs">{{ fmtMontant(totaux.ecart_valeur) }}</td>
                                <td class="px-4 py-3 text-center text-xs">100 %</td>
                                <td class="px-4 py-3"></td>
                                <td class="px-4 py-3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 p-5">
                    <h2 class="text-sm font-bold text-slate-800">Répartition par catégorie</h2>
                    <p class="text-xs text-slate-500">Agrégation des lignes affichées, selon les filtres actifs.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[860px] text-sm">
                        <thead class="bg-slate-50 text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th class="px-4 py-3 text-left">Catégorie</th>
                                <th class="px-4 py-3 text-center">Articles</th>
                                <th class="px-4 py-3 text-right">Quantité</th>
                                <th class="px-4 py-3 text-right">Valeur CMUP</th>
                                <th class="px-4 py-3 text-right">Valeur standard</th>
                                <th class="px-4 py-3 text-right">Écart</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="groupe in parCategorie" :key="groupe.categorie">
                                <td class="px-4 py-3 text-xs font-semibold text-slate-700">{{ groupe.categorie }}</td>
                                <td class="px-4 py-3 text-center text-xs text-slate-600">{{ groupe.articles }}</td>
                                <td class="px-4 py-3 text-right text-xs text-slate-600">{{ fmtQty(groupe.quantite) }}</td>
                                <td class="px-4 py-3 text-right text-xs font-semibold text-indigo-700">{{ fmtMontant(groupe.valeur_cmp) }}</td>
                                <td class="px-4 py-3 text-right text-xs font-semibold text-emerald-700">{{ fmtMontant(groupe.valeur_standard) }}</td>
                                <td class="px-4 py-3 text-right text-xs text-slate-600">{{ fmtMontant(groupe.ecart) }}</td>
                            </tr>
                            <tr v-if="parCategorie.length === 0">
                                <td colspan="6" class="px-4 py-10 text-center text-xs text-slate-400">Aucune donnée.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <Teleport to="body">
            <div v-if="menuLigne" class="fixed inset-0 z-[1990]" @click="fermerMenu"></div>
            <div
                v-if="menuLigne"
                class="fixed z-[1995] w-60 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 shadow-xl"
                :style="{ top: `${menuPosition.top}px`, left: `${menuPosition.left}px` }"
            >
                <button
                    type="button"
                    class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-medium text-slate-600 transition hover:bg-slate-50"
                    @click="actionDetail"
                >
                    <Eye class="h-4 w-4 text-slate-400" />
                    Voir le détail du calcul
                </button>
                <button
                    type="button"
                    class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-medium text-slate-600 transition hover:bg-slate-50"
                    @click="actionStandard"
                >
                    <Pencil class="h-4 w-4 text-slate-400" />
                    {{ menuLigne.standard_unitaire === null ? 'Définir le coût standard' : 'Modifier le coût standard' }}
                </button>
            </div>

            <div
                v-if="showStandardModal"
                class="fixed inset-0 z-[2000] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
                @click.self="fermerStandard"
            >
                <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
                    <div class="flex items-start justify-between gap-4 bg-gradient-to-r from-indigo-600 to-violet-600 px-5 py-4 text-white">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15">
                                <Coins class="h-5 w-5" />
                            </span>
                            <div>
                                <h3 class="text-base font-bold">Coût standard</h3>
                                <p class="text-xs text-indigo-100">{{ standardForm.nom || 'Article' }}</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="rounded-lg p-1 text-indigo-100 transition hover:bg-white/10"
                            aria-label="Fermer"
                            @click="fermerStandard"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="space-y-4 p-5">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">
                            <span class="font-mono font-semibold text-slate-700">{{ standardForm.code }}</span>
                            <span v-if="standardForm.unite"> · coût par {{ standardForm.unite }}</span>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">
                                Prix standard <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    v-model="standardForm.prix_standard"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 pr-16 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                    placeholder="0"
                                />
                                <span class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-xs font-semibold text-slate-400">
                                    FCFA
                                </span>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-500">
                                Utilisé pour comparer la valeur standard à la valeur CMUP. Laissez vide pour ne pas valoriser.
                            </p>
                        </div>
                        <p v-if="standardErreur" class="rounded-lg bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700">
                            {{ standardErreur }}
                        </p>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-100 bg-white px-5 py-3">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                            :disabled="standardLoading"
                            @click="fermerStandard"
                        >
                            Annuler
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="standardLoading"
                            @click="enregistrerStandard"
                        >
                            <Loader2 v-if="standardLoading" class="h-4 w-4 animate-spin" />
                            <Save v-else class="h-4 w-4" />
                            Enregistrer
                        </button>
                    </div>
                </div>
            </div>

            <div
                v-if="showDetailModal"
                class="fixed inset-0 z-[2100] flex items-center justify-center bg-slate-900/60 p-3 backdrop-blur-sm sm:p-5"
                @click.self="fermerDetail"
            >
                <div class="flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                    <div class="flex items-start justify-between gap-4 bg-gradient-to-r from-slate-900 to-indigo-800 px-5 py-4 text-white">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15">
                                <Eye class="h-5 w-5" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold tracking-[0.18em] text-indigo-200 uppercase">Détail du calcul</p>
                                <h3 class="truncate text-base font-bold">{{ detail?.article.nom || 'Article' }}</h3>
                                <p class="truncate text-xs text-indigo-100">
                                    {{ detail?.article.code }}
                                    <span v-if="detail?.article.categorie"> · {{ detail.article.categorie }}</span>
                                    <span v-if="detail?.article.unite"> · unité : {{ detail.article.unite }}</span>
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="rounded-lg p-1 text-indigo-100 transition hover:bg-white/10"
                            aria-label="Fermer"
                            @click="fermerDetail"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-5">
                        <div v-if="detailLoading" class="py-16 text-center text-sm text-slate-500">
                            <Loader2 class="mx-auto mb-3 h-5 w-5 animate-spin text-indigo-500" />
                            Chargement du détail…
                        </div>
                        <p v-else-if="detailErreur" class="rounded-xl bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
                            {{ detailErreur }}
                        </p>
                        <template v-else-if="detail">
                            <div class="grid gap-3 sm:grid-cols-3">
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                                    <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Stock valorisé</p>
                                    <p class="mt-1 text-lg font-bold text-slate-800">{{ fmtQty(detail.quantite_stock) }}</p>
                                    <p class="text-xs text-slate-500">{{ detail.article.unite }}</p>
                                </div>
                                <div class="rounded-xl border border-indigo-200 bg-indigo-50 p-3">
                                    <p class="text-[10px] font-semibold tracking-wide text-indigo-500 uppercase">CMUP retenu</p>
                                    <p class="mt-1 text-lg font-bold text-indigo-700">{{ fmtMontant(detail.cmp_unitaire) }}</p>
                                    <p class="text-xs text-indigo-500">par {{ detail.article.unite }}</p>
                                </div>
                                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                                    <p class="text-[10px] font-semibold tracking-wide text-emerald-600 uppercase">Valeur CMUP</p>
                                    <p class="mt-1 text-lg font-bold text-emerald-700">{{ fmtMontant(detail.valeur_cmp) }}</p>
                                    <p class="text-xs text-emerald-600">stock × CMUP</p>
                                </div>
                            </div>

                            <div class="mt-3 rounded-xl border border-slate-200 bg-white p-4 text-xs text-slate-600">
                                <p class="flex items-center gap-1.5 text-sm font-semibold text-slate-700">
                                    <Scale class="h-4 w-4 text-indigo-500" />
                                    Pourquoi ce CMUP ?
                                </p>
                                <div class="mt-3 grid gap-2 sm:grid-cols-3">
                                    <div class="rounded-lg bg-emerald-50 px-3 py-2">
                                        <p class="text-[10px] font-semibold tracking-wide text-emerald-600 uppercase">Entrées valorisées</p>
                                        <p class="mt-0.5 font-bold text-emerald-700">
                                            {{ fmtQty(detail.totaux.quantite_entrees) }} {{ detail.article.unite }}
                                        </p>
                                        <p class="text-[11px] text-emerald-600">{{ fmtMontant(detail.totaux.valeur_entrees) }}</p>
                                        <p class="text-[11px] text-emerald-600">prix moyen {{ fmtMontant(detail.totaux.prix_moyen_entrees) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-rose-50 px-3 py-2">
                                        <p class="text-[10px] font-semibold tracking-wide text-rose-500 uppercase">Sorties au CMUP</p>
                                        <p class="mt-0.5 font-bold text-rose-700">
                                            {{ fmtQty(detail.totaux.quantite_sorties) }} {{ detail.article.unite }}
                                        </p>
                                        <p class="text-[11px] text-rose-600">{{ fmtMontant(detail.totaux.valeur_sorties) }}</p>
                                        <p class="text-[11px] text-rose-600">prix moyen {{ fmtMontant(detail.totaux.prix_moyen_sorties) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-indigo-50 px-3 py-2">
                                        <p class="text-[10px] font-semibold tracking-wide text-indigo-500 uppercase">Stock restant</p>
                                        <p class="mt-0.5 font-bold text-indigo-700">
                                            {{ fmtQty(detail.totaux.quantite_restante) }} {{ detail.article.unite }}
                                        </p>
                                        <p class="text-[11px] text-indigo-600">{{ fmtMontant(detail.totaux.valeur_restante) }}</p>
                                        <p class="mt-0.5 text-[11px] font-semibold text-indigo-600">CMUP {{ fmtMontant(detail.cmp_unitaire) }}</p>
                                    </div>
                                </div>
                                <p class="mt-2 leading-5">
                                    CMUP = valeur du stock restant ÷ quantité restante =
                                    <strong class="text-slate-800">{{ fmtMontant(detail.totaux.valeur_restante) }}</strong>
                                    ÷
                                    <strong class="text-slate-800">{{ fmtQty(detail.totaux.quantite_restante) }}</strong>
                                    {{ detail.article.unite }} = <strong class="text-indigo-700">{{ fmtMontant(detail.cmp_unitaire) }}</strong
                                    >. Le prix moyen de <em>toutes</em> les entrées, sans déduire les sorties, serait
                                    <strong class="text-amber-700">{{ fmtMontant(detail.totaux.prix_moyen_entrees) }}</strong> : c'est ce chiffre qui
                                    gonflait l'ancienne moyenne avec les anciens prix et les doublons de transferts.
                                </p>
                            </div>

                            <div
                                v-if="detail.totaux.estimees > 0 || detail.totaux.sans_prix > 0"
                                class="mt-3 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800"
                            >
                                <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" />
                                <p>
                                    <span v-if="detail.totaux.estimees > 0">
                                        {{ detail.totaux.estimees }} entrée(s) sans prix valorisée(s) au dernier prix connu.
                                    </span>
                                    <span v-if="detail.totaux.sans_prix > 0">
                                        {{ detail.totaux.sans_prix }} entrée(s) non valorisée(s) faute de prix.
                                    </span>
                                </p>
                            </div>

                            <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200">
                                <table class="w-full min-w-[1180px] text-sm">
                                    <thead class="bg-slate-50 text-[10px] font-semibold tracking-wide text-slate-500 uppercase">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Date</th>
                                            <th class="px-3 py-2 text-left">Document</th>
                                            <th class="px-3 py-2 text-left">Agence</th>
                                            <th class="px-3 py-2 text-center">Sens</th>
                                            <th class="px-3 py-2 text-right">Quantité</th>
                                            <th class="px-3 py-2 text-right">P.U. saisi</th>
                                            <th class="px-3 py-2 text-right">P.U. retenu / CMUP</th>
                                            <th class="px-3 py-2 text-right">Montant</th>
                                            <th class="px-3 py-2 text-right">Stock après</th>
                                            <th class="px-3 py-2 text-right">CMUP après</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <tr
                                            v-for="mouvement in detail.mouvements"
                                            :key="`${mouvement.type}-${mouvement.id}`"
                                            class="hover:bg-slate-50/70"
                                        >
                                            <td class="px-3 py-2 text-xs whitespace-nowrap text-slate-600">
                                                {{ fmtDate(mouvement.date) }}
                                            </td>
                                            <td class="px-3 py-2">
                                                <p class="text-xs font-semibold text-slate-700">{{ mouvement.motif || '—' }}</p>
                                                <p class="font-mono text-[10px] text-slate-400">{{ mouvement.numero || '—' }}</p>
                                            </td>
                                            <td class="px-3 py-2 text-xs text-slate-600">{{ mouvement.agence || '—' }}</td>
                                            <td class="px-3 py-2 text-center">
                                                <span
                                                    class="inline-flex rounded-full px-2 py-0.5 text-[9px] font-bold uppercase"
                                                    :class="
                                                        mouvement.type === 'entree' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'
                                                    "
                                                >
                                                    {{ mouvement.type === 'entree' ? 'Entrée' : 'Sortie' }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-2 text-right text-xs font-semibold whitespace-nowrap">
                                                <span :class="mouvement.type === 'entree' ? 'text-emerald-700' : 'text-rose-700'">
                                                    {{ mouvement.type === 'entree' ? '+' : '−' }}{{ fmtQty(mouvement.quantite) }}
                                                </span>
                                                <span v-if="mouvement.unite_saisie" class="font-normal text-slate-400">
                                                    {{ mouvement.unite_saisie }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-2 text-right text-xs text-slate-600">
                                                <span v-if="mouvement.prix_saisi !== null">{{ fmtMontant(mouvement.prix_saisi) }}</span>
                                                <span v-else class="text-slate-400">—</span>
                                                <span
                                                    v-if="mouvement.diviseur > 1"
                                                    class="ml-1 rounded bg-amber-100 px-1 py-0.5 text-[9px] font-bold text-amber-700"
                                                    :title="`Prix pack converti en prix ${detail.article.unite}`"
                                                >
                                                    ÷ {{ fmtQty(mouvement.diviseur) }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-2 text-right text-xs font-semibold whitespace-nowrap text-slate-700">
                                                {{ mouvement.prix_retenu !== null ? fmtMontant(mouvement.prix_retenu) : '—' }}
                                                <span
                                                    v-if="mouvement.estime"
                                                    class="ml-1 rounded bg-amber-100 px-1 py-0.5 text-[9px] font-bold text-amber-700"
                                                    title="Entrée sans prix valorisée au dernier prix connu"
                                                >
                                                    estimé
                                                </span>
                                            </td>
                                            <td class="px-3 py-2 text-right text-xs font-semibold text-indigo-700">
                                                {{ mouvement.total !== null ? fmtMontant(mouvement.total) : '—' }}
                                            </td>
                                            <td class="px-3 py-2 text-right text-xs text-slate-600">
                                                {{ mouvement.stock_apres !== null ? fmtQty(mouvement.stock_apres) : '—' }}
                                            </td>
                                            <td class="px-3 py-2 text-right text-xs text-slate-600">
                                                {{ mouvement.cmp_apres !== null ? fmtMontant(mouvement.cmp_apres) : '—' }}
                                            </td>
                                        </tr>
                                        <tr v-if="detail.mouvements.length === 0">
                                            <td colspan="10" class="px-3 py-10 text-center text-xs text-slate-400">
                                                Aucun mouvement validé pour cet article sur la période.
                                            </td>
                                        </tr>
                                    </tbody>
                                    <tfoot class="bg-indigo-50/70 text-xs font-semibold text-slate-700">
                                        <tr>
                                            <td colspan="4" class="px-3 py-2 uppercase">Solde du stock</td>
                                            <td class="px-3 py-2 text-right">{{ fmtQty(detail.totaux.quantite_restante) }}</td>
                                            <td colspan="2" class="px-3 py-2 text-right text-slate-500">
                                                CMUP {{ fmtMontant(detail.cmp_unitaire) }}
                                            </td>
                                            <td class="px-3 py-2 text-right text-indigo-700">{{ fmtMontant(detail.totaux.valeur_restante) }}</td>
                                            <td colspan="2" class="px-3 py-2"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <p class="mt-3 text-[11px] leading-5 text-slate-500">
                                Le CMUP est la moyenne mobile des mouvements validés jusqu'au {{ fmtDate(detail.meta.date_arret) }} : chaque entrée
                                met à jour la valeur du stock, chaque sortie la réduit au CMUP du moment. Les entrées sans prix reprennent le dernier
                                prix connu ; les anciens prix saisis en prix pack sont ramenés au prix {{ detail.article.unite }} (badge
                                ÷&nbsp;multiplicateur), en comparant au coût unitaire de référence
                                <span v-if="detail.meta.prix_reference_base">{{ fmtMontant(detail.meta.prix_reference_base) }}</span
                                ><span v-else>(coût standard, prix base ou prix de vente)</span>. Le CMUP est calculé sur toutes les agences : le
                                filtre agence ne change que la quantité et la valeur affichées. La quantité restante du calcul peut différer
                                légèrement du stock physique lorsque l'historique contient des mouvements incomplets.
                            </p>
                        </template>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-100 bg-white px-5 py-3">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                            @click="fermerDetail"
                        >
                            Fermer
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<script setup lang="ts">
import { useDataRefresh } from '@/composables/useDataRefresh';
import axiosInstance from '@/lib/axios';
import { getDownloadUrl } from '@/utils/url';
import {
    AlertTriangle,
    Coins,
    Download,
    Eye,
    FileText,
    Gauge,
    Loader2,
    MoreHorizontal,
    PackageSearch,
    Pencil,
    RefreshCw,
    Save,
    Scale,
    TrendingUp,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, reactive, ref, watch } from 'vue';

type LigneValorisation = {
    article_id: number;
    code: string;
    nom: string;
    categorie: string | null;
    unite: string;
    quantite: number;
    nombre_entrees: number;
    cmp_unitaire: number | null;
    valeur_cmp: number | null;
    depreciation_cumulee: number | null;
    valeur_nette: number | null;
    standard_unitaire: number | null;
    valeur_standard: number | null;
    ecart_unitaire: number | null;
    ecart_valeur: number | null;
    part: number | null;
    cout_estime: boolean;
    sans_cout: boolean;
    entrees_estimees: number;
    entrees_sans_prix: number;
    dernier_prix: number | null;
};

type Totaux = {
    quantite: number;
    valeur_cmp: number;
    depreciation_cumulee: number;
    valeur_nette: number;
    valeur_standard: number;
    ecart_valeur: number;
    articles: number;
    articles_valorises: number;
    articles_sans_standard: number;
    articles_cout_estime: number;
    articles_sans_cout: number;
};

type Meta = {
    date_arret: string;
    date_courante: string;
    genere_le: string;
};

type LigneDetail = {
    id: number;
    type: 'entree' | 'sortie';
    date: string;
    numero: string | null;
    motif: string | null;
    agence: string | null;
    quantite: number;
    unite_saisie: string | null;
    conditionnement: string | null;
    multiplicateur: number | null;
    prix_saisi: number | null;
    diviseur: number;
    prix_retenu: number | null;
    estime: boolean;
    valorise: boolean;
    total: number | null;
    stock_apres: number | null;
    cmp_apres: number | null;
};

type DetailValorisation = {
    article: {
        id: number;
        code: string;
        nom: string;
        categorie: string | null;
        unite: string;
        conditionnement: string | null;
        multiplicateur: number;
        sous_conditionnement: string | null;
    };
    quantite_stock: number;
    cmp_unitaire: number | null;
    valeur_cmp: number | null;
    mouvements: LigneDetail[];
    totaux: {
        quantite_entrees: number;
        valeur_entrees: number;
        quantite_sorties: number;
        valeur_sorties: number;
        quantite_restante: number;
        valeur_restante: number;
        entrees: number;
        sorties: number;
        estimees: number;
        sans_prix: number;
        prix_moyen_entrees: number | null;
        prix_moyen_sorties: number | null;
    };
    meta: {
        date_arret: string;
        entrepot_id: string | number | null;
        prix_reference_base: number | null;
    };
};

const agences = ref<Array<{ id: number; libelle: string }>>([]);
const categories = ref<Array<{ id: number; libelle: string }>>([]);
const articles = ref<Array<{ id: number; nom: string }>>([]);

const lignes = ref<LigneValorisation[]>([]);
const totaux = ref<Totaux>({
    quantite: 0,
    valeur_cmp: 0,
    depreciation_cumulee: 0,
    valeur_nette: 0,
    valeur_standard: 0,
    ecart_valeur: 0,
    articles: 0,
    articles_valorises: 0,
    articles_sans_standard: 0,
    articles_cout_estime: 0,
    articles_sans_cout: 0,
});
const meta = ref<Meta>({ date_arret: new Date().toISOString().slice(0, 10), date_courante: '1', genere_le: '' });

const loading = ref(false);

const filtres = reactive({
    date_arret: new Date().toISOString().slice(0, 10),
    entrepot_id: '' as string | number,
    categorie_id: '' as string | number,
    article_id: '' as string | number,
    inclure_stock_zero: false,
});

const showStandardModal = ref(false);
const standardLoading = ref(false);
const standardErreur = ref('');
const standardForm = reactive({
    article_id: 0,
    code: '',
    nom: '',
    unite: '',
    prix_standard: '' as string | number,
});

const menuLigne = ref<LigneValorisation | null>(null);
const menuPosition = reactive({ top: 0, left: 0 });

const showDetailModal = ref(false);
const detailLoading = ref(false);
const detailErreur = ref('');
const detail = ref<DetailValorisation | null>(null);

const valeurStandardTotale = computed(() =>
    totaux.value.articles_sans_standard === totaux.value.articles && totaux.value.articles > 0 ? '—' : fmtMontant(totaux.value.valeur_standard),
);

const parCategorie = computed(() => {
    const groupes = new Map<
        string,
        { categorie: string; articles: number; quantite: number; valeur_cmp: number; valeur_standard: number; ecart: number }
    >();

    for (const ligne of lignes.value) {
        const cle = ligne.categorie || 'Sans catégorie';
        const groupe = groupes.get(cle) ?? {
            categorie: cle,
            articles: 0,
            quantite: 0,
            valeur_cmp: 0,
            valeur_standard: 0,
            ecart: 0,
        };

        groupe.articles += 1;
        groupe.quantite += Number(ligne.quantite || 0);
        groupe.valeur_cmp += Number(ligne.valeur_cmp || 0);
        groupe.valeur_standard += Number(ligne.valeur_standard || 0);
        groupe.ecart += Number(ligne.ecart_valeur || 0);
        groupes.set(cle, groupe);
    }

    return [...groupes.values()].sort((a, b) => b.valeur_cmp - a.valeur_cmp);
});

function fmtMontant(valeur: number | null | undefined): string {
    return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(valeur || 0))} FCFA`;
}

function fmtQty(valeur: number | null | undefined): string {
    return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(Number(valeur || 0));
}

function fmtDate(valeur: string | null | undefined): string {
    if (!valeur) {
        return '—';
    }

    const date = new Date(`${String(valeur).slice(0, 10)}T00:00:00`);

    return Number.isNaN(date.getTime()) ? '—' : date.toLocaleDateString('fr-FR');
}

function fmtDateHeure(valeur: string | null | undefined): string {
    if (!valeur) {
        return '—';
    }

    const date = new Date(valeur);

    return Number.isNaN(date.getTime()) ? '—' : date.toLocaleString('fr-FR');
}

function statutValorisation(ligne: LigneValorisation): { label: string; class: string } {
    if (ligne.cmp_unitaire === null) {
        return { label: 'Non valorisé', class: 'bg-rose-50 text-rose-700' };
    }

    if (ligne.sans_cout) {
        return { label: 'Coût incomplet', class: 'bg-amber-50 text-amber-700' };
    }

    if (ligne.cout_estime) {
        return { label: 'Coût estimé', class: 'bg-sky-50 text-sky-700' };
    }

    return { label: 'Complet', class: 'bg-emerald-50 text-emerald-700' };
}

function detailCouts(ligne: LigneValorisation): string {
    if (ligne.cmp_unitaire === null) {
        return 'Aucune entrée valorisée pour cet article.';
    }

    if (ligne.sans_cout) {
        return `${ligne.entrees_sans_prix} entrée(s) sans prix, exclue(s) du calcul.`;
    }

    if (ligne.cout_estime) {
        return `${ligne.entrees_estimees} entrée(s) valorisée(s) au dernier prix connu.`;
    }

    return 'Toutes les entrées sont valorisées à leur prix réel.';
}

function parametres() {
    return {
        date: filtres.date_arret || undefined,
        entrepot_id: filtres.entrepot_id || undefined,
        categorie_id: filtres.categorie_id || undefined,
        article_id: filtres.article_id || undefined,
        inclure_stock_zero: filtres.inclure_stock_zero ? 1 : 0,
    };
}

async function chargerReferentiels() {
    try {
        const [agencesResponse, categoriesResponse, articlesResponse] = await Promise.all([
            axiosInstance.get('/agences', { params: { all: 1, tous_types: 1 } }),
            axiosInstance.get('/categories/all'),
            axiosInstance.get('/articles', { params: { compact: 1 } }),
        ]);

        agences.value = Array.isArray(agencesResponse.data) ? agencesResponse.data : agencesResponse.data?.data || [];
        categories.value = Array.isArray(categoriesResponse.data) ? categoriesResponse.data : categoriesResponse.data?.data || [];
        articles.value = (Array.isArray(articlesResponse.data) ? articlesResponse.data : articlesResponse.data?.data || []).filter(
            (article: { id?: number }) => article?.id,
        );
    } catch (error) {
        console.error('Erreur lors du chargement des référentiels:', error);
        window.$toast?.error('Impossible de charger les filtres de valorisation.');
    }
}

async function chargerValorisation() {
    loading.value = true;

    try {
        const response = await axiosInstance.get('/valorisation-stock/donnees', { params: parametres() });
        lignes.value = response.data?.lignes || [];
        totaux.value = { ...totaux.value, ...(response.data?.totaux || {}) };
        meta.value = { ...meta.value, ...(response.data?.meta || {}) };
    } catch (error) {
        console.error('Erreur lors du calcul de la valorisation:', error);
        window.$toast?.error('Impossible de calculer la valorisation du stock.');
    } finally {
        loading.value = false;
    }
}

function toggleMenu(event: MouseEvent, ligne: LigneValorisation): void {
    if (menuLigne.value?.article_id === ligne.article_id) {
        menuLigne.value = null;

        return;
    }

    const target = event.currentTarget as HTMLElement | null;

    if (!target) {
        return;
    }

    const rect = target.getBoundingClientRect();
    const largeur = 240;
    const hauteur = 96;

    menuPosition.left = Math.max(8, Math.min(rect.right - largeur, window.innerWidth - largeur - 8));
    menuPosition.top = Math.max(8, Math.min(rect.bottom + 6, window.innerHeight - hauteur - 8));
    menuLigne.value = ligne;
}

function fermerMenu(): void {
    menuLigne.value = null;
}

function actionDetail(): void {
    const ligne = menuLigne.value;
    menuLigne.value = null;

    if (ligne) {
        ouvrirDetail(ligne);
    }
}

function actionStandard(): void {
    const ligne = menuLigne.value;
    menuLigne.value = null;

    if (ligne) {
        ouvrirStandard(ligne);
    }
}

function ouvrirDetail(ligne: LigneValorisation): void {
    showDetailModal.value = true;
    detail.value = null;
    detailErreur.value = '';
    detailLoading.value = true;

    axiosInstance
        .get(`/valorisation-stock/detail/${ligne.article_id}`, { params: parametres() })
        .then((response) => {
            detail.value = response.data;
        })
        .catch((error) => {
            console.error('Erreur lors du chargement du détail de valorisation:', error);
            detailErreur.value = error?.response?.data?.message || 'Impossible de charger le détail du calcul.';
        })
        .finally(() => {
            detailLoading.value = false;
        });
}

function fermerDetail(): void {
    showDetailModal.value = false;
    detail.value = null;
    detailErreur.value = '';
}

function ouvrirStandard(ligne: LigneValorisation): void {
    standardForm.article_id = ligne.article_id;
    standardForm.code = ligne.code;
    standardForm.nom = ligne.nom;
    standardForm.unite = ligne.unite;
    standardForm.prix_standard = ligne.standard_unitaire ?? '';
    standardErreur.value = '';
    showStandardModal.value = true;
}

function fermerStandard(): void {
    if (standardLoading.value) {
        return;
    }

    showStandardModal.value = false;
    standardErreur.value = '';
}

async function enregistrerStandard() {
    standardErreur.value = '';

    const prix = Number(standardForm.prix_standard);

    if (!Number.isFinite(prix) || prix < 0) {
        standardErreur.value = 'Saisissez un montant valide.';

        return;
    }

    standardLoading.value = true;

    try {
        await axiosInstance.put(`/valorisation-stock/standard/${standardForm.article_id}`, { prix_standard: prix });
        window.$toast?.success('Coût standard enregistré.');
        showStandardModal.value = false;
        await chargerValorisation();
    } catch (error: any) {
        standardErreur.value = error?.response?.data?.message || "Impossible d'enregistrer le coût standard.";
    } finally {
        standardLoading.value = false;
    }
}

function urlExport(format: 'csv' | 'pdf'): string {
    const query = new URLSearchParams();

    Object.entries(parametres()).forEach(([cle, valeur]) => {
        if (valeur !== undefined && valeur !== '') {
            query.set(cle, String(valeur));
        }
    });

    return getDownloadUrl(`/valorisation-stock/export/${format}?${query.toString()}`);
}

function exporterCsv(): void {
    window.open(urlExport('csv'), '_blank');
}

function exporterPdf(): void {
    window.open(urlExport('pdf'), '_blank');
}

watch(
    () => [filtres.date_arret, filtres.entrepot_id, filtres.categorie_id, filtres.article_id, filtres.inclure_stock_zero],
    () => {
        chargerValorisation();
    },
);

useDataRefresh(['stock', 'entrees-stock', 'sorties-stock', 'articles', 'agences'], async () => {
    await chargerValorisation();
});

onMounted(async () => {
    await chargerReferentiels();
    await chargerValorisation();
});
</script>
