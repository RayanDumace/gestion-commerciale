<template>
    <div class="min-h-screen bg-slate-50">
        <div class="mx-auto w-full max-w-[1600px] space-y-5 px-4 py-5 lg:px-6">
            <!-- En-tête -->
            <header class="relative overflow-hidden rounded-3xl border border-indigo-100 bg-white shadow-sm">
                <div
                    class="pointer-events-none absolute inset-y-0 right-0 w-2/3 bg-gradient-to-l from-indigo-50 via-indigo-50/40 to-transparent"
                ></div>
                <div class="relative flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between lg:p-6">
                    <div class="flex items-start gap-4">
                        <div
                            class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-500 text-white shadow-lg shadow-indigo-500/25 sm:flex"
                        >
                            <ClipboardList class="h-6 w-6" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-indigo-600 uppercase">Gestion de stock · Inventaire</p>
                            <h1 class="mt-1 truncate text-xl font-bold text-slate-900 lg:text-2xl">Liste des inventaires</h1>
                            <p class="mt-1 max-w-2xl text-sm leading-5 text-slate-500">
                                Validez les brouillons, justifiez les écarts et consultez l'historique complet des comptages physiques.
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700"
                            @click="exporterListeCSV"
                        >
                            <Download class="h-4 w-4" />
                            CSV
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700"
                            @click="chargerInventaires"
                        >
                            <RefreshCw class="h-4 w-4" :class="loading ? 'animate-spin' : ''" />
                            Actualiser
                        </button>
                    </div>
                </div>
            </header>

            <!-- Statistiques -->
            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Total inventaires</p>
                            <p class="mt-1 text-2xl font-bold text-indigo-600">{{ inventaires.length }}</p>
                            <p class="text-xs text-slate-500">{{ statistiques.brouillons }} brouillon(s) · {{ statistiques.valides }} validé(s)</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                            <ClipboardList class="h-5 w-5" />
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
                            <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Écarts justifiés</p>
                            <p class="mt-1 text-2xl font-bold text-emerald-600">{{ statistiques.ecartsJustifies }}</p>
                            <p class="text-xs text-slate-500">sur les inventaires validés</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                            <ShieldCheck class="h-5 w-5" />
                        </span>
                    </div>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Valeur des écarts</p>
                            <p class="mt-1 text-2xl font-bold text-violet-600">{{ fmtMontant(statistiques.valeurEcarts) }}</p>
                            <p class="text-xs text-slate-500">cumul des inventaires</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                            <Coins class="h-5 w-5" />
                        </span>
                    </div>
                </article>
            </section>

            <!-- Filtres -->
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-6">
                    <div class="xl:col-span-2">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500 uppercase">Recherche</label>
                        <div class="relative">
                            <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                v-model="filtres.recherche"
                                type="search"
                                placeholder="Numéro, agence…"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pr-3 pl-9 text-sm focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                            />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500 uppercase">Agence</label>
                        <select
                            v-model="filtres.entrepot"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                        >
                            <option value="">Toutes les agences</option>
                            <option v-for="agence in agences" :key="agence.id" :value="agence.id">{{ agence.libelle }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500 uppercase">Statut</label>
                        <select
                            v-model="filtres.statut"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                        >
                            <option value="">Tous les statuts</option>
                            <option value="brouillon">Brouillon</option>
                            <option value="valide">Validé</option>
                            <option value="annule">Annulé</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500 uppercase">Du</label>
                        <input
                            v-model="filtres.date_debut"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500 uppercase">Au</label>
                        <input
                            v-model="filtres.date_fin"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                        />
                    </div>
                </div>
                <div class="mt-3 flex items-center justify-between gap-3">
                    <p class="text-xs text-slate-500">{{ inventairesFiltres.length }} inventaire(s) affiché(s)</p>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-slate-700"
                        @click="reinitialiserFiltres"
                    >
                        <RotateCcw class="h-3.5 w-3.5" /> Réinitialiser
                    </button>
                </div>
            </section>

            <!-- Tableau -->
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1120px] text-sm">
                        <thead class="bg-slate-50 text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th class="px-4 py-3 text-left">Numéro</th>
                                <th class="px-4 py-3 text-left">Date</th>
                                <th class="px-4 py-3 text-left">Agence</th>
                                <th class="px-4 py-3 text-center">Articles</th>
                                <th class="px-4 py-3 text-center">Écarts</th>
                                <th class="px-4 py-3 text-right">Valeur</th>
                                <th class="px-4 py-3 text-center">Justification</th>
                                <th class="px-4 py-3 text-center">Statut</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="loading">
                                <td colspan="9" class="px-4 py-16 text-center text-sm text-slate-500">
                                    <Loader2 class="mx-auto mb-3 h-5 w-5 animate-spin text-indigo-500" />
                                    Chargement des inventaires…
                                </td>
                            </tr>
                            <tr v-else-if="inventairesFiltres.length === 0">
                                <td colspan="9" class="px-4 py-16 text-center">
                                    <PackageSearch class="mx-auto mb-3 h-8 w-8 text-slate-300" />
                                    <p class="text-sm font-semibold text-slate-600">Aucun inventaire trouvé</p>
                                    <p class="mt-1 text-xs text-slate-400">Modifiez les filtres ou créez un inventaire depuis la saisie.</p>
                                </td>
                            </tr>
                            <template v-else>
                                <tr v-for="inventaire in inventairesFiltres" :key="inventaire.id" class="transition hover:bg-slate-50/70">
                                    <td class="px-4 py-3">
                                        <button
                                            type="button"
                                            class="font-mono text-xs font-bold text-indigo-700 hover:underline"
                                            @click="voirDetails(inventaire.id)"
                                        >
                                            {{ inventaire.numero }}
                                        </button>
                                        <p class="mt-0.5 text-[11px] text-slate-400">{{ inventaire.createur?.name ?? '—' }}</p>
                                        <span
                                            v-if="inventaire.origine === 'import'"
                                            class="mt-1 inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-sky-700 uppercase"
                                        >
                                            <Upload class="h-2.5 w-2.5" /> Importé
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600">{{ formatDate(inventaire.date_inventaire) }}</td>
                                    <td class="px-4 py-3">
                                        <p class="text-xs font-semibold text-slate-700">{{ inventaire.entrepot?.libelle ?? 'Toutes' }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <p class="text-sm font-bold text-slate-700">{{ inventaire.total_articles ?? 0 }}</p>
                                        <p class="text-[11px] text-slate-400">{{ inventaire.articles_comptes ?? 0 }} compté(s)</p>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span
                                            class="inline-flex min-w-7 justify-center rounded-full px-2 py-0.5 text-xs font-bold"
                                            :class="
                                                Number(inventaire.articles_avec_ecarts) > 0
                                                    ? 'bg-rose-50 text-rose-600'
                                                    : 'bg-emerald-50 text-emerald-600'
                                            "
                                        >
                                            {{ inventaire.articles_avec_ecarts ?? 0 }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right text-xs font-semibold text-violet-600">
                                        {{ fmtMontant(inventaire.valeur_ecarts) }}
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span
                                            class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold uppercase"
                                            :class="justificationBadgeClass(inventaire)"
                                        >
                                            <ShieldCheck v-if="justificationEtat(inventaire) === 'justifie'" class="h-3 w-3" />
                                            <AlertTriangle v-else-if="justificationEtat(inventaire) === 'a_justifier'" class="h-3 w-3" />
                                            <Minus v-else class="h-3 w-3" />
                                            {{ justificationLabel(inventaire) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span
                                            class="rounded-full px-2.5 py-1 text-[10px] font-bold uppercase"
                                            :class="statutBadgeClass(inventaire.statut)"
                                        >
                                            {{ statutLabel(inventaire.statut) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <button
                                                v-if="inventaire.statut === 'brouillon'"
                                                type="button"
                                                class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-[11px] font-semibold text-white transition hover:bg-emerald-700"
                                                @click="demanderValidation(inventaire)"
                                            >
                                                <CheckCircle2 class="h-3.5 w-3.5" /> Valider
                                            </button>
                                            <button
                                                v-if="
                                                    inventaire.statut === 'valide' &&
                                                    Number(inventaire.lignes_ecart) > Number(inventaire.lignes_ecart_justifiees)
                                                "
                                                type="button"
                                                class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-[11px] font-semibold text-amber-700 transition hover:bg-amber-100"
                                                @click="ouvrirJustification(inventaire)"
                                            >
                                                <MessageSquareWarning class="h-3.5 w-3.5" /> Justifier
                                            </button>
                                            <button
                                                type="button"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700"
                                                title="Voir les détails"
                                                aria-label="Voir les détails"
                                                @click="voirDetails(inventaire.id)"
                                            >
                                                <Eye class="h-4 w-4" />
                                            </button>
                                            <button
                                                type="button"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600"
                                                title="Exporter en PDF"
                                                aria-label="Exporter en PDF"
                                                @click="exporterPDF(inventaire.id)"
                                            >
                                                <FileText class="h-4 w-4" />
                                            </button>
                                            <button
                                                v-if="inventaire.statut === 'brouillon'"
                                                type="button"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-400 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600"
                                                title="Supprimer le brouillon"
                                                aria-label="Supprimer le brouillon"
                                                @click="supprimerInventaire(inventaire)"
                                            >
                                                <Trash2 class="h-4 w-4" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- Détails -->
        <div
            v-if="showDetails && selection"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-2 backdrop-blur-sm sm:p-4"
            @click.self="fermerDetails"
        >
            <div class="flex max-h-[96vh] w-full max-w-[1400px] flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 bg-gradient-to-r from-indigo-600 to-violet-600 px-5 py-4 text-white">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15">
                            <ClipboardList class="h-5 w-5" />
                        </span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-mono text-base font-bold">{{ selection.numero }}</h3>
                                <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-[10px] font-bold uppercase">{{
                                    statutLabel(selection.statut)
                                }}</span>
                                <span
                                    v-if="selection.origine === 'import'"
                                    class="inline-flex items-center gap-1 rounded-full bg-sky-400/20 px-2.5 py-0.5 text-[10px] font-bold uppercase"
                                >
                                    <Upload class="h-3 w-3" /> Importé
                                </span>
                            </div>
                            <p class="text-xs text-indigo-100">
                                {{ selection.entrepot?.libelle ?? 'Toutes les agences' }} · {{ formatDate(selection.date_inventaire) }}
                                <span v-if="selection.fichier_importe"> · {{ selection.fichier_importe }}</span>
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1 text-indigo-100 transition hover:bg-white/10"
                        aria-label="Fermer"
                        @click="fermerDetails"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-4 sm:p-5">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                        <div class="rounded-xl border border-slate-200 p-3">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase">Articles</p>
                            <p class="text-lg font-bold text-slate-800">{{ selection.total_articles ?? 0 }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-3">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase">Comptés</p>
                            <p class="text-lg font-bold text-indigo-600">{{ selection.articles_comptes ?? 0 }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-3">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase">Avec écart</p>
                            <p class="text-lg font-bold text-rose-600">{{ selection.articles_avec_ecarts ?? 0 }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-3">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase">Entrées</p>
                            <p class="text-lg font-bold text-emerald-600">{{ selection.entrees_creees ?? 0 }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-3">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase">Sorties</p>
                            <p class="text-lg font-bold text-rose-600">{{ selection.sorties_creees ?? 0 }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-3">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase">Valeur écarts</p>
                            <p class="text-sm font-bold text-violet-600">{{ fmtMontant(selection.valeur_ecarts) }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">
                        <span><strong>Créé par :</strong> {{ selection.createur?.name ?? '—' }}</span>
                        <span class="text-slate-300">·</span>
                        <span><strong>Validé par :</strong> {{ selection.valideur?.name ?? '—' }}</span>
                        <span v-if="selection.date_validation" class="text-slate-300">·</span>
                        <span v-if="selection.date_validation">{{ formatDateTime(selection.date_validation) }}</span>
                        <template v-if="selection.commentaire">
                            <span class="text-slate-300">·</span>
                            <span class="truncate"><strong>Note :</strong> {{ selection.commentaire }}</span>
                        </template>
                    </div>

                    <div
                        v-if="selection.statut === 'valide' && detailEcarts.length > 0"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3"
                    >
                        <div class="flex items-center gap-2 text-xs text-amber-800">
                            <MessageSquareWarning class="h-4 w-4" />
                            <span>
                                {{ detailJustifies.length }}/{{ detailEcarts.length }} écart(s) justifié(s).
                                <span v-if="detailNonJustifies.length > 0">{{ detailNonJustifies.length }} restant(s) à justifier.</span>
                            </span>
                        </div>
                        <button
                            v-if="detailNonJustifies.length > 0"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-amber-700"
                            @click="ouvrirJustification(selection)"
                        >
                            <MessageSquareWarning class="h-3.5 w-3.5" /> Justifier les écarts
                        </button>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="w-full min-w-[980px] text-sm">
                            <thead class="bg-slate-50 text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                <tr>
                                    <th class="px-3 py-2.5 text-left">Code</th>
                                    <th class="px-3 py-2.5 text-left">Article</th>
                                    <th class="px-3 py-2.5 text-right">Théorique</th>
                                    <th class="px-3 py-2.5 text-right">Réel</th>
                                    <th class="px-3 py-2.5 text-right">Écart</th>
                                    <th class="px-3 py-2.5 text-right">Valeur</th>
                                    <th class="px-3 py-2.5 text-left">Mouvement</th>
                                    <th class="px-3 py-2.5 text-left">Justification</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="ligne in selection.lignes" :key="ligne.id" class="align-top">
                                    <td class="px-3 py-2.5 font-mono text-[11px] text-slate-600">{{ ligne.article?.code ?? '—' }}</td>
                                    <td class="px-3 py-2.5 text-xs font-semibold text-slate-700">{{ ligne.article?.nom ?? '—' }}</td>
                                    <td class="px-3 py-2.5 text-right text-xs text-slate-600">{{ fmtQty(ligne.stock_theorique) }}</td>
                                    <td class="px-3 py-2.5 text-right text-xs text-slate-600">
                                        {{ ligne.stock_reel !== null ? fmtQty(ligne.stock_reel) : '—' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-right text-xs font-bold" :class="ecartClass(ligne.ecart)">
                                        {{ Number(ligne.ecart) > 0 ? '+' : '' }}{{ fmtQty(ligne.ecart) }}
                                    </td>
                                    <td class="px-3 py-2.5 text-right text-xs text-violet-600">{{ fmtMontant(ligne.valeur_ecart) }}</td>
                                    <td class="px-3 py-2.5 text-xs">
                                        <span
                                            v-if="ligne.entree_stock_theorique"
                                            class="mb-1 inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 font-mono text-[10px] font-semibold text-sky-700"
                                        >
                                            <TrendingUp class="h-3 w-3" /> {{ ligne.entree_stock_theorique.numero }}
                                        </span>
                                        <span
                                            v-if="ligne.entree_stock"
                                            class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 font-mono text-[10px] font-semibold text-emerald-700"
                                        >
                                            <TrendingUp class="h-3 w-3" /> {{ ligne.entree_stock.numero }}
                                        </span>
                                        <span
                                            v-else-if="ligne.sortie_stock"
                                            class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 font-mono text-[10px] font-semibold text-rose-700"
                                        >
                                            <TrendingDown class="h-3 w-3" /> {{ ligne.sortie_stock.numero }}
                                        </span>
                                        <span
                                            v-if="!ligne.entree_stock && !ligne.sortie_stock && !ligne.entree_stock_theorique"
                                            class="text-slate-400"
                                            >—</span
                                        >
                                    </td>
                                    <td class="px-3 py-2.5 text-xs">
                                        <template v-if="Number(ligne.ecart) === 0">
                                            <span class="text-slate-400">Conforme</span>
                                        </template>
                                        <template v-else-if="ligne.justifie">
                                            <span
                                                class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700"
                                            >
                                                <ShieldCheck class="h-3 w-3" /> Justifié
                                            </span>
                                            <p class="mt-1 max-w-xs text-[11px] leading-4 text-slate-600">{{ ligne.justification }}</p>
                                            <p class="text-[10px] text-slate-400">
                                                {{ ligne.justifie_par?.name ?? '—' }} ·
                                                {{ ligne.date_justification ? formatDateTime(ligne.date_justification) : '' }}
                                            </p>
                                        </template>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700"
                                        >
                                            <AlertTriangle class="h-3 w-3" /> Non justifié
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="!selection.lignes?.length">
                                    <td colspan="8" class="px-3 py-10 text-center text-xs text-slate-400">Aucune ligne d'inventaire.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 bg-white px-4 py-3 sm:px-5">
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-if="selection.statut === 'brouillon'"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700"
                            @click="demanderValidation(selection)"
                        >
                            <CheckCircle2 class="h-4 w-4" /> Valider l'inventaire
                        </button>
                        <button
                            v-if="selection.statut === 'valide' && detailNonJustifies.length > 0"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-amber-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-amber-700"
                            @click="ouvrirJustification(selection)"
                        >
                            <MessageSquareWarning class="h-4 w-4" /> Justifier les écarts
                        </button>
                    </div>
                    <div class="flex gap-2">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50"
                            @click="exporterPDF(selection.id)"
                        >
                            <FileText class="h-4 w-4" /> PDF
                        </button>
                        <button
                            type="button"
                            class="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50"
                            @click="fermerDetails"
                        >
                            Fermer
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Validation -->
        <div
            v-if="showValidation && inventaireAValider"
            class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
            @click.self="showValidation = false"
        >
            <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 bg-gradient-to-r from-emerald-600 to-teal-600 px-5 py-4 text-white">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15">
                            <CheckCircle2 class="h-5 w-5" />
                        </span>
                        <div>
                            <h3 class="text-base font-bold">Valider l'inventaire</h3>
                            <p class="font-mono text-xs text-emerald-100">{{ inventaireAValider.numero }}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1 text-emerald-100 transition hover:bg-white/10"
                        aria-label="Fermer"
                        @click="showValidation = false"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="space-y-4 p-5">
                    <div class="grid grid-cols-3 gap-3">
                        <div class="rounded-xl border border-slate-200 p-3 text-center">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase">Comptés</p>
                            <p class="text-lg font-bold text-indigo-600">{{ inventaireAValider.articles_comptes ?? 0 }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-3 text-center">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase">Écarts</p>
                            <p class="text-lg font-bold text-rose-600">{{ inventaireAValider.articles_avec_ecarts ?? 0 }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-3 text-center">
                            <p class="text-[10px] font-semibold text-slate-400 uppercase">Valeur</p>
                            <p class="text-sm font-bold text-violet-600">{{ fmtMontant(inventaireAValider.valeur_ecarts) }}</p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-[11px] leading-5 text-amber-800">
                        <p class="font-semibold">Cette action est définitive.</p>
                        <p>
                            Le stock de l'agence sera aligné sur les stocks réels comptés. Une <strong>entrée</strong> sera créée pour chaque écart
                            positif et une <strong>sortie</strong> pour chaque écart négatif, avec le motif « Correction d'Inventaire ». Les lignes
                            non comptées seront ignorées.
                        </p>
                    </div>

                    <div
                        v-if="inventaireAValider.origine === 'import'"
                        class="rounded-xl border border-sky-200 bg-sky-50 p-3 text-[11px] leading-5 text-sky-800"
                    >
                        <p class="font-semibold">Inventaire importé</p>
                        <p>
                            Une <strong>entrée de stock théorique</strong> sera d'abord générée pour chaque ligne, puis corrigée par l'écart (entrée
                            si positif, sortie si négatif). Les stocks négatifs sont ramenés à zéro.
                        </p>
                    </div>

                    <div class="flex justify-end gap-2">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                            @click="showValidation = false"
                        >
                            Annuler
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="validating"
                            @click="confirmerValidation"
                        >
                            <Loader2 v-if="validating" class="h-4 w-4 animate-spin" />
                            <CheckCircle2 v-else class="h-4 w-4" />
                            Confirmer la validation
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Justification des écarts -->
        <div
            v-if="showJustification && inventaireJustification"
            class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/60 p-2 backdrop-blur-sm sm:p-4"
            @click.self="fermerJustification"
        >
            <div class="flex max-h-[94vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 bg-gradient-to-r from-amber-500 to-orange-500 px-5 py-4 text-white">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15">
                            <MessageSquareWarning class="h-5 w-5" />
                        </span>
                        <div>
                            <h3 class="text-base font-bold">Justifier les écarts</h3>
                            <p class="font-mono text-xs text-amber-100">{{ inventaireJustification.numero }}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1 text-amber-100 transition hover:bg-white/10"
                        aria-label="Fermer"
                        @click="fermerJustification"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="min-h-0 flex-1 space-y-3 overflow-y-auto p-4 sm:p-5">
                    <p class="rounded-xl bg-amber-50 px-3 py-2 text-[11px] leading-5 text-amber-800">
                        Expliquez chaque écart (erreur de saisie, casse, perte, vol, écart de comptage…). La justification est conservée dans le
                        détail et le PDF de l'inventaire.
                    </p>

                    <article v-for="ligne in justificationLignes" :key="ligne.id" class="rounded-xl border border-slate-200 p-3">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ ligne.nom }}</p>
                                <p class="font-mono text-[11px] text-slate-400">{{ ligne.code }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-lg bg-slate-100 px-2 py-1 text-[11px] text-slate-600"
                                    >Théorique : {{ fmtQty(ligne.stock_theorique) }}</span
                                >
                                <span class="rounded-lg bg-slate-100 px-2 py-1 text-[11px] text-slate-600"
                                    >Réel : {{ fmtQty(ligne.stock_reel) }}</span
                                >
                                <span
                                    class="rounded-lg px-2 py-1 text-[11px] font-bold"
                                    :class="Number(ligne.ecart) > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                >
                                    {{ Number(ligne.ecart) > 0 ? '+' : '' }}{{ fmtQty(ligne.ecart) }}
                                </span>
                            </div>
                        </div>
                        <textarea
                            v-model="ligne.justification"
                            rows="2"
                            class="mt-2 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10"
                            :placeholder="`Justification pour ${ligne.nom}…`"
                        ></textarea>
                        <p v-if="ligne.justifie" class="mt-1 text-[10px] text-emerald-600">
                            Déjà justifié par {{ ligne.justifie_par?.name ?? '—'
                            }}<span v-if="ligne.date_justification"> le {{ formatDateTime(ligne.date_justification) }}</span>
                        </p>
                    </article>

                    <p v-if="justificationLignes.length === 0" class="py-8 text-center text-sm text-slate-400">Aucun écart à justifier.</p>
                </div>

                <div class="flex justify-end gap-2 border-t border-slate-100 bg-white px-4 py-3 sm:px-5">
                    <button
                        type="button"
                        class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                        @click="fermerJustification"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-amber-700 disabled:cursor-not-allowed disabled:opacity-50"
                        :disabled="savingJustification || justificationLignes.length === 0"
                        @click="enregistrerJustification"
                    >
                        <Loader2 v-if="savingJustification" class="h-4 w-4 animate-spin" />
                        <Save v-else class="h-4 w-4" />
                        Enregistrer les justifications
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { useDataRefresh } from '@/composables/useDataRefresh';
import axiosInstance from '@/lib/axios';
import { getDownloadUrl } from '@/utils/url';
import {
    AlertTriangle,
    CheckCircle2,
    ClipboardList,
    Coins,
    Download,
    Eye,
    FileText,
    Loader2,
    MessageSquareWarning,
    Minus,
    PackageSearch,
    RefreshCw,
    RotateCcw,
    Save,
    Search,
    ShieldCheck,
    Trash2,
    TrendingDown,
    TrendingUp,
    Upload,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, reactive, ref } from 'vue';

const inventaires = ref([]);
const agences = ref([]);
const loading = ref(false);

const showDetails = ref(false);
const selection = ref(null);

const showValidation = ref(false);
const inventaireAValider = ref(null);
const validating = ref(false);

const showJustification = ref(false);
const inventaireJustification = ref(null);
const justificationLignes = ref([]);
const savingJustification = ref(false);

const filtres = reactive({
    recherche: '',
    entrepot: '',
    statut: '',
    date_debut: '',
    date_fin: '',
});

const inventairesFiltres = computed(() => {
    const terme = filtres.recherche.trim().toLowerCase();

    return inventaires.value.filter((inventaire) => {
        if (terme) {
            const cible = [inventaire.numero, inventaire.entrepot?.libelle].filter(Boolean).join(' ').toLowerCase();

            if (!cible.includes(terme)) {
                return false;
            }
        }

        if (filtres.entrepot && String(inventaire.entrepot_id ?? inventaire.entrepot?.id ?? '') !== String(filtres.entrepot)) {
            return false;
        }

        if (filtres.statut && inventaire.statut !== filtres.statut) {
            return false;
        }

        const date = String(inventaire.date_inventaire || '').slice(0, 10);

        if (filtres.date_debut && date < filtres.date_debut) {
            return false;
        }

        if (filtres.date_fin && date > filtres.date_fin) {
            return false;
        }

        return true;
    });
});

const statistiques = computed(() => {
    const valides = inventaires.value.filter((inventaire) => inventaire.statut === 'valide');

    const ecartsJustifies = valides.reduce((total, inventaire) => total + Number(inventaire.lignes_ecart_justifiees ?? 0), 0);
    const ecartsNonJustifies = valides.reduce(
        (total, inventaire) => total + Math.max(0, Number(inventaire.lignes_ecart ?? 0) - Number(inventaire.lignes_ecart_justifiees ?? 0)),
        0,
    );

    return {
        brouillons: inventaires.value.filter((inventaire) => inventaire.statut === 'brouillon').length,
        valides: valides.length,
        ecartsJustifies,
        ecartsNonJustifies,
        valeurEcarts: inventaires.value.reduce((total, inventaire) => total + Number(inventaire.valeur_ecarts || 0), 0),
    };
});

const detailEcarts = computed(() => (selection.value?.lignes || []).filter((ligne) => Math.abs(Number(ligne.ecart || 0)) > 0.0001));
const detailJustifies = computed(() => detailEcarts.value.filter((ligne) => Boolean(ligne.justifie)));
const detailNonJustifies = computed(() => detailEcarts.value.filter((ligne) => !ligne.justifie));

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

function formatDateTime(valeur) {
    if (!valeur) {
        return '—';
    }

    const date = new Date(valeur);

    return Number.isNaN(date.getTime()) ? '—' : date.toLocaleString('fr-FR');
}

function ecartClass(valeur) {
    if (Number(valeur) > 0) {
        return 'text-emerald-600';
    }

    if (Number(valeur) < 0) {
        return 'text-rose-600';
    }

    return 'text-slate-400';
}

function statutLabel(statut) {
    return { brouillon: 'Brouillon', valide: 'Validé', annule: 'Annulé' }[statut] || statut || '—';
}

function statutBadgeClass(statut) {
    return (
        {
            brouillon: 'bg-amber-50 text-amber-700',
            valide: 'bg-emerald-50 text-emerald-700',
            annule: 'bg-rose-50 text-rose-700',
        }[statut] || 'bg-slate-100 text-slate-600'
    );
}

function justificationEtat(inventaire) {
    if (inventaire.statut !== 'valide' || Number(inventaire.lignes_ecart) === 0) {
        return 'aucun';
    }

    return Number(inventaire.lignes_ecart_justifiees) >= Number(inventaire.lignes_ecart) ? 'justifie' : 'a_justifier';
}

function justificationLabel(inventaire) {
    const etat = justificationEtat(inventaire);

    if (etat === 'justifie') {
        return 'Justifié';
    }

    if (etat === 'a_justifier') {
        return `${Number(inventaire.lignes_ecart) - Number(inventaire.lignes_ecart_justifiees)} à justifier`;
    }

    return inventaire.statut === 'valide' ? 'Aucun écart' : '—';
}

function justificationBadgeClass(inventaire) {
    return (
        {
            justifie: 'bg-emerald-50 text-emerald-700',
            a_justifier: 'bg-amber-50 text-amber-700',
            aucun: 'bg-slate-100 text-slate-500',
        }[justificationEtat(inventaire)] || 'bg-slate-100 text-slate-500'
    );
}

async function chargerInventaires() {
    loading.value = true;

    try {
        const response = await axiosInstance.get('/inventaire/liste');
        inventaires.value = response.data?.data || [];
    } catch (error) {
        console.error('Erreur lors du chargement des inventaires:', error);
        window.$toast?.error('Impossible de charger les inventaires.');
    } finally {
        loading.value = false;
    }
}

async function chargerAgences() {
    try {
        const response = await axiosInstance.get('/agences', { params: { all: 1, tous_types: 1 } });
        agences.value = Array.isArray(response.data) ? response.data : response.data?.data || [];
    } catch (error) {
        console.error('Erreur lors du chargement des agences:', error);
    }
}

async function voirDetails(id) {
    try {
        const response = await axiosInstance.get(`/inventaire/${id}`);

        if (response.data?.success) {
            selection.value = response.data.data;
            showDetails.value = true;
        }
    } catch (error) {
        console.error('Erreur lors du chargement des détails:', error);
        window.$toast?.error("Impossible de charger le détail de l'inventaire.");
    }
}

function fermerDetails() {
    showDetails.value = false;
    selection.value = null;
}

function demanderValidation(inventaire) {
    inventaireAValider.value = inventaire;
    showValidation.value = true;
}

async function confirmerValidation() {
    if (!inventaireAValider.value) {
        return;
    }

    validating.value = true;

    try {
        const inventaireId = inventaireAValider.value.id;
        const numero = inventaireAValider.value.numero;
        const detailsOuvert = showDetails.value && selection.value?.id === inventaireId;
        const response = await axiosInstance.post(`/inventaire/${inventaireId}/valider`);

        window.$toast?.success(response.data?.message || `Inventaire ${numero} validé.`);
        showValidation.value = false;
        inventaireAValider.value = null;
        await chargerInventaires();

        if (detailsOuvert) {
            await voirDetails(inventaireId);
        }
    } catch (error) {
        console.error('Erreur lors de la validation:', error);
        window.$toast?.error(error?.response?.data?.message || "Impossible de valider l'inventaire.");
    } finally {
        validating.value = false;
    }
}

async function ouvrirJustification(inventaire) {
    try {
        const response = await axiosInstance.get(`/inventaire/${inventaire.id}`);
        const data = response.data?.data;

        if (!data) {
            throw new Error('Inventaire introuvable');
        }

        inventaireJustification.value = data;
        justificationLignes.value = (data.lignes || [])
            .filter((ligne) => Math.abs(Number(ligne.ecart || 0)) > 0.0001)
            .map((ligne) => ({
                id: ligne.id,
                nom: ligne.article?.nom ?? 'Article',
                code: ligne.article?.code ?? '—',
                stock_theorique: ligne.stock_theorique,
                stock_reel: ligne.stock_reel,
                ecart: ligne.ecart,
                justifie: Boolean(ligne.justifie),
                justification: ligne.justification ?? '',
                justifie_par: ligne.justifie_par,
                date_justification: ligne.date_justification,
            }));

        showJustification.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement des écarts:', error);
        window.$toast?.error('Impossible de charger les écarts à justifier.');
    }
}

function fermerJustification() {
    showJustification.value = false;
    inventaireJustification.value = null;
    justificationLignes.value = [];
}

async function enregistrerJustification() {
    if (!inventaireJustification.value) {
        return;
    }

    const justifications = justificationLignes.value
        .filter((ligne) => String(ligne.justification || '').trim() !== '')
        .map((ligne) => ({ id: ligne.id, justification: String(ligne.justification).trim() }));

    if (justifications.length === 0) {
        window.$toast?.warning('Renseignez au moins une justification.');

        return;
    }

    savingJustification.value = true;

    try {
        const response = await axiosInstance.post(`/inventaire/${inventaireJustification.value.id}/justifier`, { justifications });
        window.$toast?.success(response.data?.message || 'Justifications enregistrées.');
        const inventaireId = inventaireJustification.value.id;
        fermerJustification();
        await chargerInventaires();

        if (showDetails.value && selection.value?.id === inventaireId) {
            await voirDetails(inventaireId);
        }
    } catch (error) {
        console.error('Erreur lors de l’enregistrement des justifications:', error);
        window.$toast?.error(error?.response?.data?.message || "Impossible d'enregistrer les justifications.");
    } finally {
        savingJustification.value = false;
    }
}

async function supprimerInventaire(inventaire) {
    if (!window.confirm(`Supprimer le brouillon ${inventaire.numero} ? Cette action est définitive.`)) {
        return;
    }

    try {
        await axiosInstance.delete(`/inventaire/${inventaire.id}`);
        window.$toast?.success('Brouillon supprimé.');
        await chargerInventaires();
    } catch (error) {
        console.error('Erreur lors de la suppression:', error);
        window.$toast?.error(error?.response?.data?.message || 'Impossible de supprimer ce brouillon.');
    }
}

function exporterPDF(id) {
    window.open(getDownloadUrl(`/inventaire/${id}/export/pdf`), '_blank');
}

function reinitialiserFiltres() {
    filtres.recherche = '';
    filtres.entrepot = '';
    filtres.statut = '';
    filtres.date_debut = '';
    filtres.date_fin = '';
}

function exporterListeCSV() {
    try {
        const headers = [
            'Numéro',
            'Date',
            'Agence',
            'Articles',
            'Comptés',
            'Avec écarts',
            'Écarts justifiés',
            'Valeur écarts (FCFA)',
            'Statut',
            'Validé par',
            'Date validation',
            'Entrées créées',
            'Sorties créées',
            'Commentaire',
        ];

        const lignes = inventairesFiltres.value.map((inventaire) => [
            inventaire.numero || '',
            formatDate(inventaire.date_inventaire),
            inventaire.entrepot?.libelle || 'Toutes',
            inventaire.total_articles || 0,
            inventaire.articles_comptes || 0,
            inventaire.articles_avec_ecarts || 0,
            inventaire.lignes_ecart_justifiees || 0,
            Number(inventaire.valeur_ecarts || 0),
            statutLabel(inventaire.statut),
            inventaire.valideur?.name || '—',
            inventaire.date_validation ? formatDateTime(inventaire.date_validation) : '',
            inventaire.entrees_creees || 0,
            inventaire.sorties_creees || 0,
            inventaire.commentaire || '',
        ]);

        let csvContent = '\uFEFF';
        csvContent += headers.join(';') + '\n';

        lignes.forEach((ligne) => {
            csvContent +=
                ligne
                    .map((cell) => {
                        const valeur = String(cell ?? '');

                        return valeur.includes(';') || valeur.includes('"') || valeur.includes('\n') ? `"${valeur.replace(/"/g, '""')}"` : valeur;
                    })
                    .join(';') + '\n';
        });

        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);

        link.href = url;
        link.download = `liste_inventaires_${new Date().toISOString().split('T')[0]}.csv`;
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    } catch (error) {
        console.error("Erreur lors de l'export CSV:", error);
        window.$toast?.error("Impossible d'exporter la liste des inventaires.");
    }
}

useDataRefresh(['inventaires', 'stock', 'agences'], async () => {
    await Promise.all([chargerInventaires(), chargerAgences()]);
});

onMounted(async () => {
    await Promise.all([chargerInventaires(), chargerAgences()]);
});
</script>
