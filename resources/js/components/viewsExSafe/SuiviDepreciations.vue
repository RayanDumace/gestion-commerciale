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
                            <ReceiptText class="h-6 w-6" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold tracking-[0.18em] text-indigo-600 uppercase">Gestion de stock · Dépréciation</p>
                            <h1 class="mt-1 truncate text-xl font-bold text-slate-900 lg:text-2xl">Suivi des dépréciations</h1>
                            <p class="mt-1 max-w-2xl text-sm leading-5 text-slate-500">
                                Consultez, validez, annulez et reprenez les constats de dépréciation du stock.
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700"
                        @click="charger"
                    >
                        <RefreshCw class="h-4 w-4" :class="loading ? 'animate-spin' : ''" />
                        Actualiser
                    </button>
                </div>
            </header>

            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Dépréciations nettes</p>
                            <p class="mt-1 text-2xl font-bold text-rose-600">{{ fmtMontant(statistiques.depreciation_nette) }}</p>
                            <p class="text-xs text-slate-500">Validées moins reprises</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                            <TrendingDown class="h-5 w-5" />
                        </span>
                    </div>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Montant déprécié</p>
                            <p class="mt-1 text-2xl font-bold text-slate-800">{{ fmtMontant(statistiques.montant_deprecie) }}</p>
                            <p class="text-xs text-slate-500">Total des constats validés</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                            <Coins class="h-5 w-5" />
                        </span>
                    </div>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Reprises</p>
                            <p class="mt-1 text-2xl font-bold text-emerald-600">{{ fmtMontant(statistiques.montant_repris) }}</p>
                            <p class="text-xs text-slate-500">{{ statistiques.reprises }} document(s) de reprise</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                            <RotateCcw class="h-5 w-5" />
                        </span>
                    </div>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Brouillons</p>
                            <p class="mt-1 text-2xl font-bold text-amber-600">{{ statistiques.brouillons }}</p>
                            <p class="text-xs text-slate-500">{{ statistiques.documents }} document(s) au total</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                            <FileClock class="h-5 w-5" />
                        </span>
                    </div>
                </article>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-6">
                    <div class="relative xl:col-span-2">
                        <Search class="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-slate-400" />
                        <input
                            v-model="filtres.recherche"
                            type="text"
                            placeholder="Rechercher un numéro, une agence…"
                            class="w-full rounded-xl border border-slate-200 py-2 pr-3 pl-9 text-sm outline-none focus:border-indigo-300 focus:ring-2 focus:ring-indigo-100"
                            @keyup.enter="charger"
                        />
                    </div>
                    <select
                        v-model="filtres.statut"
                        class="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-300"
                        @change="charger"
                    >
                        <option value="">Tous les statuts</option>
                        <option value="brouillon">Brouillon</option>
                        <option value="validee">Validé</option>
                        <option value="annulee">Annulé</option>
                    </select>
                    <select
                        v-model="filtres.nature"
                        class="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-300"
                        @change="charger"
                    >
                        <option value="">Toutes les natures</option>
                        <option value="depreciation">Dépréciation</option>
                        <option value="reprise">Reprise</option>
                    </select>
                    <select
                        v-model="filtres.entrepot_id"
                        class="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-300"
                        @change="charger"
                    >
                        <option value="">Toutes les agences</option>
                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">{{ agence.libelle }}</option>
                    </select>
                    <select
                        v-model="filtres.type_depreciation_id"
                        class="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-300"
                        @change="charger"
                    >
                        <option value="">Tous les types</option>
                        <option v-for="type in types" :key="type.id" :value="type.id">{{ type.libelle }}</option>
                    </select>
                    <input
                        v-model="filtres.date_debut"
                        type="date"
                        class="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-300"
                        @change="charger"
                    />
                    <input
                        v-model="filtres.date_fin"
                        type="date"
                        class="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-300"
                        @change="charger"
                    />
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 p-4">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Constats de dépréciation</h2>
                        <p class="text-xs text-slate-500">{{ documents.length }} document(s) affiché(s)</p>
                    </div>
                    <span v-if="loading" class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600">
                        <Loader2 class="h-3.5 w-3.5 animate-spin" />
                        Chargement
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th class="px-4 py-3">Document</th>
                                <th class="px-4 py-3">Date</th>
                                <th class="px-4 py-3">Agence</th>
                                <th class="px-4 py-3">Type</th>
                                <th class="px-4 py-3">Nature</th>
                                <th class="px-4 py-3 text-right">Articles</th>
                                <th class="px-4 py-3 text-right">Valeur brute</th>
                                <th class="px-4 py-3 text-right">Dépréciation</th>
                                <th class="px-4 py-3 text-right">Valeur nette</th>
                                <th class="px-4 py-3">Statut</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="document in documents" :key="document.id" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-800">{{ document.numero }}</p>
                                    <p class="text-xs text-slate-400">{{ document.createur?.name || '—' }}</p>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ formatDate(document.date_constat) }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ document.entrepot?.libelle || '—' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ document.type?.libelle || '—' }}</td>
                                <td class="px-4 py-3">
                                    <span
                                        class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                        :class="document.nature === 'reprise' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                    >
                                        {{ document.nature === 'reprise' ? 'Reprise' : 'Dépréciation' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right text-slate-600">{{ document.lignes_count }}</td>
                                <td class="px-4 py-3 text-right text-slate-600">{{ fmtMontant(document.total_valeur_brute) }}</td>
                                <td
                                    class="px-4 py-3 text-right font-semibold"
                                    :class="document.nature === 'reprise' ? 'text-emerald-600' : 'text-rose-600'"
                                >
                                    {{ fmtMontant(document.total_depreciation) }}
                                </td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ fmtMontant(document.total_valeur_nette) }}</td>
                                <td class="px-4 py-3">
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                        :class="badgeStatut(document.statut)"
                                    >
                                        {{ libelleStatut(document.statut) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <button
                                            type="button"
                                            class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                            title="Voir le détail"
                                            @click="ouvrirDetail(document)"
                                        >
                                            <Eye class="h-4 w-4" />
                                        </button>
                                        <button
                                            v-if="document.statut === 'brouillon' && hasPermission('validate.depreciations')"
                                            type="button"
                                            class="rounded-lg p-2 text-emerald-500 transition hover:bg-emerald-50 hover:text-emerald-700"
                                            title="Valider"
                                            @click="ouvrirValidation(document)"
                                        >
                                            <CheckCircle2 class="h-4 w-4" />
                                        </button>
                                        <button
                                            v-if="
                                                document.statut === 'validee' &&
                                                document.nature === 'depreciation' &&
                                                hasPermission('create.depreciations')
                                            "
                                            type="button"
                                            class="rounded-lg p-2 text-indigo-500 transition hover:bg-indigo-50 hover:text-indigo-700"
                                            title="Reprendre la dépréciation"
                                            @click="ouvrirReprise(document)"
                                        >
                                            <RotateCcw class="h-4 w-4" />
                                        </button>
                                        <button
                                            v-if="document.statut !== 'annulee' && hasPermission('cancel.depreciations')"
                                            type="button"
                                            class="rounded-lg p-2 text-rose-400 transition hover:bg-rose-50 hover:text-rose-700"
                                            title="Annuler"
                                            @click="ouvrirAnnulation(document)"
                                        >
                                            <Ban class="h-4 w-4" />
                                        </button>
                                        <button
                                            type="button"
                                            class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                            title="Exporter en PDF"
                                            @click="exporterPdf(document)"
                                        >
                                            <FileText class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!loading && documents.length === 0">
                                <td colspan="11" class="px-4 py-12 text-center">
                                    <ReceiptText class="mx-auto h-10 w-10 text-slate-300" />
                                    <p class="mt-2 text-sm font-semibold text-slate-700">Aucun constat trouvé</p>
                                    <p class="text-xs text-slate-500">Modifiez les filtres ou créez une nouvelle dépréciation.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <Teleport to="body">
            <div
                v-if="detail"
                class="fixed inset-0 z-[1300] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
                @click.self="detail = null"
            >
                <div class="flex max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/10">
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 bg-slate-50 px-5 py-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-semibold text-slate-900">{{ detail.numero }}</h3>
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="badgeStatut(detail.statut)">{{
                                    libelleStatut(detail.statut)
                                }}</span>
                                <span
                                    class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                    :class="detail.nature === 'reprise' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                >
                                    {{ detail.nature === 'reprise' ? 'Reprise' : 'Dépréciation' }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ formatDate(detail.date_constat) }} · {{ detail.entrepot?.libelle || '—' }} · {{ detail.type?.libelle || '—' }}
                            </p>
                        </div>
                        <button
                            type="button"
                            class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-200 hover:text-slate-600"
                            @click="detail = null"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto p-5">
                        <div v-if="detail.observation" class="mb-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                            <span class="font-semibold text-slate-700">Observation :</span> {{ detail.observation }}
                        </div>

                        <div v-if="detail.origine" class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            Reprise liée au constat <strong>{{ detail.origine.numero }}</strong
                            >.
                        </div>

                        <div class="mb-3 grid gap-3 sm:grid-cols-3">
                            <div class="rounded-xl border border-slate-200 p-3">
                                <p class="text-[11px] font-semibold text-slate-400 uppercase">Valeur brute</p>
                                <p class="text-lg font-bold text-slate-800">{{ fmtMontant(detail.total_valeur_brute) }}</p>
                            </div>
                            <div class="rounded-xl border border-rose-100 bg-rose-50 p-3">
                                <p class="text-[11px] font-semibold text-rose-500 uppercase">Dépréciation</p>
                                <p class="text-lg font-bold text-rose-600">{{ fmtMontant(detail.total_depreciation) }}</p>
                            </div>
                            <div class="rounded-xl border border-emerald-100 bg-emerald-50 p-3">
                                <p class="text-[11px] font-semibold text-emerald-600 uppercase">Valeur nette</p>
                                <p class="text-lg font-bold text-emerald-700">{{ fmtMontant(detail.total_valeur_nette) }}</p>
                            </div>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="min-w-full text-sm">
                                <thead class="bg-slate-50 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                    <tr>
                                        <th class="px-3 py-2">Article</th>
                                        <th class="px-3 py-2 text-right">Qté</th>
                                        <th class="px-3 py-2 text-right">CMUP</th>
                                        <th class="px-3 py-2 text-right">Valeur brute</th>
                                        <th class="px-3 py-2 text-right">Taux</th>
                                        <th class="px-3 py-2 text-right">Dépréciation</th>
                                        <th class="px-3 py-2 text-right">Valeur nette</th>
                                        <th v-if="detail.statut === 'validee' && detail.nature === 'depreciation'" class="px-3 py-2 text-right">
                                            Reste à reprendre
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="ligne in detail.lignes" :key="ligne.id">
                                        <td class="px-3 py-2">
                                            <p class="font-medium text-slate-800">{{ ligne.article?.nom || 'Article supprimé' }}</p>
                                            <p class="text-xs text-slate-500">{{ ligne.article?.code || '—' }} · {{ ligne.unite || '—' }}</p>
                                        </td>
                                        <td class="px-3 py-2 text-right text-slate-600">{{ fmtQte(ligne.quantite) }}</td>
                                        <td class="px-3 py-2 text-right text-slate-600">{{ fmtMontant(ligne.cmup_unitaire) }}</td>
                                        <td class="px-3 py-2 text-right text-slate-600">{{ fmtMontant(ligne.valeur_brute) }}</td>
                                        <td class="px-3 py-2 text-right text-slate-600">
                                            {{ ligne.taux !== null ? fmtNombre(ligne.taux) + ' %' : '—' }}
                                        </td>
                                        <td class="px-3 py-2 text-right font-semibold text-rose-600">{{ fmtMontant(ligne.montant_depreciation) }}</td>
                                        <td class="px-3 py-2 text-right text-emerald-700">{{ fmtMontant(ligne.valeur_nette) }}</td>
                                        <td
                                            v-if="detail.statut === 'validee' && detail.nature === 'depreciation'"
                                            class="px-3 py-2 text-right text-amber-700"
                                        >
                                            {{ fmtMontant(ligne.reste_a_reprendre) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                            <div class="rounded-xl border border-slate-200 p-3">
                                <p class="text-[11px] font-semibold text-slate-400 uppercase">Traçabilité</p>
                                <p class="mt-1 text-slate-600">
                                    Créé par <strong>{{ detail.createur?.name || '—' }}</strong>
                                </p>
                                <p v-if="detail.valideur" class="text-slate-600">
                                    Validé par <strong>{{ detail.valideur.name }}</strong> le {{ formatDateTime(detail.date_validation) }}
                                </p>
                                <p v-if="detail.annuleur" class="text-slate-600">
                                    Annulé par <strong>{{ detail.annuleur.name }}</strong> le {{ formatDateTime(detail.date_annulation) }}
                                </p>
                                <p v-if="detail.motif_annulation" class="mt-1 text-rose-600">Motif : {{ detail.motif_annulation }}</p>
                            </div>
                            <div
                                v-if="detail.nature === 'depreciation' && detail.statut === 'validee'"
                                class="rounded-xl border border-amber-200 bg-amber-50 p-3"
                            >
                                <p class="text-[11px] font-semibold text-amber-600 uppercase">Reprise possible</p>
                                <p class="mt-1 text-2xl font-bold text-amber-700">{{ fmtMontant(detail.reste_a_reprendre) }}</p>
                                <p class="text-xs text-amber-600">{{ fmtMontant(detail.deja_repris) }} déjà repris</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100"
                            @click="exporterPdf(detail)"
                        >
                            <FileText class="h-4 w-4" />
                            PDF
                        </button>
                        <button
                            v-if="detail.statut === 'brouillon' && hasPermission('validate.depreciations')"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700"
                            @click="ouvrirValidation(detail)"
                        >
                            <CheckCircle2 class="h-4 w-4" />
                            Valider
                        </button>
                        <button
                            v-if="
                                detail.statut === 'validee' &&
                                detail.nature === 'depreciation' &&
                                detail.reste_a_reprendre > 0 &&
                                hasPermission('create.depreciations')
                            "
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700"
                            @click="ouvrirRepriseDepuisDetail"
                        >
                            <RotateCcw class="h-4 w-4" />
                            Reprendre
                        </button>
                        <button
                            v-if="detail.statut !== 'annulee' && hasPermission('cancel.depreciations')"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-100"
                            @click="ouvrirAnnulationDepuisDetail"
                        >
                            <Ban class="h-4 w-4" />
                            Annuler
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <Teleport to="body">
            <div
                v-if="annulation.ouverte"
                class="fixed inset-0 z-[1350] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
                @click.self="annulation.ouverte = false"
            >
                <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/10">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h3 class="text-base font-semibold text-slate-900">Annuler {{ annulation.document?.numero }}</h3>
                        <p class="text-xs text-slate-500">Cette action retire l’effet du constat et ses écritures comptables.</p>
                    </div>
                    <div class="p-5">
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-semibold text-slate-600"
                                >Motif d’annulation <span class="text-rose-500">*</span></span
                            >
                            <textarea
                                v-model="annulation.motif"
                                rows="3"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-rose-300 focus:ring-2 focus:ring-rose-100"
                                placeholder="Expliquez la raison de l’annulation…"
                            ></textarea>
                        </label>
                    </div>
                    <div class="flex items-center justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                            @click="annulation.ouverte = false"
                        >
                            Annuler
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
                            :disabled="annulation.loading || annulation.motif.trim().length < 3"
                            @click="confirmerAnnulation"
                        >
                            <Loader2 v-if="annulation.loading" class="h-4 w-4 animate-spin" />
                            <Ban v-else class="h-4 w-4" />
                            Confirmer l’annulation
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <Teleport to="body">
            <div
                v-if="reprise.ouverte"
                class="fixed inset-0 z-[1350] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
                @click.self="reprise.ouverte = false"
            >
                <div class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/10">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h3 class="text-base font-semibold text-slate-900">Reprise de la dépréciation {{ reprise.document?.numero }}</h3>
                        <p class="text-xs text-slate-500">La reprise sera créée en brouillon. Elle devra être validée pour être comptabilisée.</p>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto p-5">
                        <div class="mb-4 grid gap-3 sm:grid-cols-2">
                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-slate-600">Date de la reprise</span>
                                <input
                                    v-model="reprise.date_constat"
                                    type="date"
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-300"
                                />
                            </label>
                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-slate-600">Observation</span>
                                <input
                                    v-model="reprise.observation"
                                    type="text"
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-300"
                                    placeholder="Motif de la reprise…"
                                />
                            </label>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="min-w-full text-sm">
                                <thead class="bg-slate-50 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                    <tr>
                                        <th class="px-3 py-2">Article</th>
                                        <th class="px-3 py-2 text-right">Déprécié</th>
                                        <th class="px-3 py-2 text-right">Reste</th>
                                        <th class="px-3 py-2 text-right">Montant à reprendre</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="ligne in reprise.lignes" :key="ligne.ligne_id">
                                        <td class="px-3 py-2">
                                            <p class="font-medium text-slate-800">{{ ligne.nom }}</p>
                                            <p class="text-xs text-slate-500">{{ ligne.code }}</p>
                                        </td>
                                        <td class="px-3 py-2 text-right text-slate-600">{{ fmtMontant(ligne.montant_initial) }}</td>
                                        <td class="px-3 py-2 text-right text-amber-700">{{ fmtMontant(ligne.reste) }}</td>
                                        <td class="px-3 py-2 text-right">
                                            <input
                                                v-model.number="ligne.montant"
                                                type="number"
                                                min="0"
                                                :max="ligne.reste"
                                                step="0.01"
                                                class="w-32 rounded-lg border border-slate-200 px-2 py-1.5 text-right text-sm outline-none focus:border-indigo-300"
                                            />
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot class="bg-slate-50 font-semibold">
                                    <tr>
                                        <td class="px-3 py-2" colspan="3">Total repris</td>
                                        <td class="px-3 py-2 text-right text-emerald-700">{{ fmtMontant(repriseTotal) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                            @click="reprise.ouverte = false"
                        >
                            Annuler
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
                            :disabled="reprise.loading || repriseTotal <= 0"
                            @click="enregistrerReprise"
                        >
                            <Loader2 v-if="reprise.loading" class="h-4 w-4 animate-spin" />
                            <RotateCcw v-else class="h-4 w-4" />
                            Créer la reprise
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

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
    </div>
</template>

<script setup lang="ts">
import MessageModal from '@/components/modals/MessageModal.vue';
import { useMessageModal } from '@/composables/useMessageModal';
import { usePermissions } from '@/composables/usePermissions';
import axiosInstance from '@/lib/axios';
import { getDownloadUrl } from '@/utils/url';
import {
    Ban,
    CheckCircle2,
    Coins,
    Eye,
    FileClock,
    FileText,
    Loader2,
    ReceiptText,
    RefreshCw,
    RotateCcw,
    Search,
    TrendingDown,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, reactive, ref } from 'vue';

const { messageModal, showMessage, showConfirm, closeMessageModal, confirmMessageModal } = useMessageModal();
const { hasPermission } = usePermissions();

const documents = ref<any[]>([]);
const statistiques = ref<Record<string, number>>({});
const agences = ref<any[]>([]);
const types = ref<any[]>([]);
const detail = ref<any | null>(null);
const loading = ref(false);

const today = new Date().toISOString().slice(0, 10);

const filtres = reactive({
    recherche: '',
    statut: '',
    nature: '',
    entrepot_id: '',
    type_depreciation_id: '',
    date_debut: '',
    date_fin: '',
});

const annulation = reactive({
    ouverte: false,
    loading: false,
    motif: '',
    document: null as any | null,
});

const reprise = reactive({
    ouverte: false,
    loading: false,
    date_constat: today,
    observation: '',
    document: null as any | null,
    lignes: [] as any[],
});

const repriseTotal = computed(() => reprise.lignes.reduce((total, ligne) => total + Number(ligne.montant || 0), 0));

function fmtMontant(valeur: number | null | undefined): string {
    return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(valeur || 0)) + ' FCFA';
}

function fmtNombre(valeur: number | null | undefined): string {
    return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(Number(valeur || 0));
}

function fmtQte(valeur: number | null | undefined): string {
    return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 3 }).format(Number(valeur || 0));
}

function formatDate(valeur: string | null | undefined): string {
    if (!valeur) return '—';
    const date = new Date(valeur);
    return Number.isNaN(date.getTime()) ? valeur : date.toLocaleDateString('fr-FR');
}

function formatDateTime(valeur: string | null | undefined): string {
    if (!valeur) return '—';
    const date = new Date(valeur);
    return Number.isNaN(date.getTime()) ? valeur : date.toLocaleString('fr-FR');
}

function libelleStatut(statut: string): string {
    return statut === 'validee' ? 'Validé' : statut === 'annulee' ? 'Annulé' : 'Brouillon';
}

function badgeStatut(statut: string): string {
    if (statut === 'validee') return 'bg-emerald-50 text-emerald-700';
    if (statut === 'annulee') return 'bg-slate-100 text-slate-500';
    return 'bg-amber-50 text-amber-700';
}

async function chargerOptions(): Promise<void> {
    try {
        const response = await axiosInstance.get('/depreciations/options');
        agences.value = response.data.agences || [];
        types.value = response.data.types || [];
    } catch {
        agences.value = [];
        types.value = [];
    }
}

async function charger(): Promise<void> {
    loading.value = true;

    try {
        const params: Record<string, any> = {};

        Object.entries(filtres).forEach(([cle, valeur]) => {
            if (valeur !== '' && valeur !== null) {
                params[cle] = valeur;
            }
        });

        const response = await axiosInstance.get('/depreciations/donnees', { params });
        documents.value = response.data.documents || [];
        statistiques.value = response.data.statistiques || {};
    } catch (error: any) {
        await showMessage(error?.response?.data?.message || 'Impossible de charger les dépréciations.', { type: 'error' });
    } finally {
        loading.value = false;
    }
}

async function ouvrirDetail(document: any): Promise<void> {
    try {
        const response = await axiosInstance.get(`/depreciations/${document.id}`);
        detail.value = response.data.depreciation;
    } catch (error: any) {
        await showMessage(error?.response?.data?.message || 'Impossible de charger ce document.', { type: 'error' });
    }
}

async function ouvrirValidation(document: any): Promise<void> {
    const confirme = await showConfirm(
        `Valider définitivement le constat ${document.numero} ? Les écritures comptables seront générées et le document ne sera plus modifiable.`,
        { title: 'Valider la dépréciation', confirmText: 'Valider' },
    );

    if (!confirme) return;

    try {
        await axiosInstance.post(`/depreciations/${document.id}/valider`);
        await showMessage('Le constat a été validé avec succès.', { type: 'success' });
        if (detail.value?.id === document.id) {
            detail.value = null;
        }
        await charger();
    } catch (error: any) {
        const messages = error?.response?.data?.errors;
        const premier = messages ? Object.values(messages).flat()[0] : null;
        await showMessage(premier || error?.response?.data?.message || 'La validation a échoué.', { type: 'error' });
    }
}

function ouvrirAnnulation(document: any): void {
    annulation.document = document;
    annulation.motif = '';
    annulation.ouverte = true;
}

function ouvrirAnnulationDepuisDetail(): void {
    if (detail.value) {
        ouvrirAnnulation(detail.value);
    }
}

async function confirmerAnnulation(): Promise<void> {
    if (!annulation.document) return;

    annulation.loading = true;

    try {
        await axiosInstance.post(`/depreciations/${annulation.document.id}/annuler`, { motif: annulation.motif });
        annulation.ouverte = false;
        detail.value = null;
        await showMessage('Le constat a été annulé.', { type: 'success' });
        await charger();
    } catch (error: any) {
        const messages = error?.response?.data?.errors;
        const premier = messages ? Object.values(messages).flat()[0] : null;
        await showMessage(premier || error?.response?.data?.message || 'L’annulation a échoué.', { type: 'error' });
    } finally {
        annulation.loading = false;
    }
}

async function ouvrirReprise(document: any): Promise<void> {
    try {
        const response = await axiosInstance.get(`/depreciations/${document.id}`);
        const source = response.data.depreciation;

        reprise.document = source;
        reprise.date_constat = today;
        reprise.observation = `Reprise de la dépréciation ${source.numero}`;
        reprise.lignes = (source.lignes || [])
            .filter((ligne: any) => Number(ligne.reste_a_reprendre || 0) > 0)
            .map((ligne: any) => ({
                ligne_id: ligne.id,
                code: ligne.article?.code || '—',
                nom: ligne.article?.nom || 'Article supprimé',
                montant_initial: Number(ligne.montant_depreciation || 0),
                reste: Number(ligne.reste_a_reprendre || 0),
                montant: Number(ligne.reste_a_reprendre || 0),
            }));

        if (reprise.lignes.length === 0) {
            await showMessage('Cette dépréciation a déjà été entièrement reprise.', { type: 'info' });
            return;
        }

        reprise.ouverte = true;
    } catch (error: any) {
        await showMessage(error?.response?.data?.message || 'Impossible de préparer la reprise.', { type: 'error' });
    }
}

function ouvrirRepriseDepuisDetail(): void {
    if (detail.value) {
        ouvrirReprise(detail.value);
    }
}

async function enregistrerReprise(): Promise<void> {
    if (!reprise.document) return;

    reprise.loading = true;

    try {
        const response = await axiosInstance.post(`/depreciations/${reprise.document.id}/reprendre`, {
            date_constat: reprise.date_constat,
            observation: reprise.observation,
            lignes: reprise.lignes.map((ligne) => ({ ligne_id: ligne.ligne_id, montant: Number(ligne.montant || 0) })),
        });

        reprise.ouverte = false;
        detail.value = null;
        await showMessage(`La reprise ${response.data.depreciation.numero} a été créée en brouillon.`, { type: 'success' });
        await charger();
    } catch (error: any) {
        const messages = error?.response?.data?.errors;
        const premier = messages ? Object.values(messages).flat()[0] : null;
        await showMessage(premier || error?.response?.data?.message || 'La reprise a échoué.', { type: 'error' });
    } finally {
        reprise.loading = false;
    }
}

function exporterPdf(document: any): void {
    window.open(getDownloadUrl(`/depreciations/${document.id}/pdf`), '_blank');
}

onMounted(async () => {
    await chargerOptions();
    await charger();
});
</script>
