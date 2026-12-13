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
                            <h1 class="mt-1 truncate text-xl font-bold text-slate-900 lg:text-2xl">Saisie d'inventaire physique</h1>
                            <p class="mt-1 max-w-2xl text-sm leading-5 text-slate-500">
                                Choisissez une agence, comptez les articles, enregistrez en brouillon puis validez depuis le tableau ci-dessous.
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm font-semibold text-emerald-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-100"
                            @click="exporterListeCSV"
                        >
                            <Download class="h-4 w-4" />
                            Exporter la liste
                        </button>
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
                            class="inline-flex items-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2.5 text-sm font-semibold text-indigo-700 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-100"
                            @click="showImport = true"
                        >
                            <Upload class="h-4 w-4" />
                            Importer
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

            <!-- Inventaires -->
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-slate-100 p-5">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-sm font-bold text-slate-800">Inventaires</h2>
                            <p class="text-xs text-slate-500">Reprenez, validez, annulez ou supprimez les inventaires selon leur statut.</p>
                        </div>
                        <span
                            class="inline-flex w-fit items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-[11px] font-semibold text-slate-700"
                        >
                            {{ inventairesAffiches.length }} affiché(s) / {{ inventaires.length }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-6">
                        <input
                            v-model="filtresListe.recherche"
                            type="search"
                            placeholder="Rechercher numéro, agence..."
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10 sm:col-span-2 xl:col-span-2"
                        />
                        <select
                            v-model="filtresListe.statut"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-indigo-500 focus:bg-white"
                        >
                            <option value="">Tous les statuts</option>
                            <option value="brouillon">Brouillon</option>
                            <option value="valide">Validé</option>
                            <option value="annule">Annulé</option>
                        </select>
                        <select
                            v-model="filtresListe.entrepot_id"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-indigo-500 focus:bg-white"
                        >
                            <option value="">Toutes les agences</option>
                            <option v-for="agence in agences" :key="agence.id" :value="agence.id">{{ agence.libelle }}</option>
                        </select>
                        <div class="min-w-0">
                            <label class="mb-1 block text-[11px] font-medium text-slate-500">Du</label>
                            <input
                                v-model="filtresListe.date_debut"
                                type="date"
                                class="w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-indigo-500 focus:bg-white"
                            />
                        </div>
                        <div class="min-w-0">
                            <label class="mb-1 block text-[11px] font-medium text-slate-500">Au</label>
                            <input
                                v-model="filtresListe.date_fin"
                                type="date"
                                class="w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-indigo-500 focus:bg-white"
                            />
                        </div>
                    </div>
                </div>

                <div v-if="loadingTableau" class="p-10 text-center text-sm text-slate-500">
                    <Loader2 class="mx-auto mb-3 h-5 w-5 animate-spin text-indigo-500" />
                    Chargement des inventaires…
                </div>
                <div v-else-if="inventairesAffiches.length === 0" class="p-10 text-center">
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-500">
                        <PackageSearch class="h-6 w-6" />
                    </div>
                    <p class="text-sm font-semibold text-slate-700">Aucun inventaire trouvé</p>
                    <p class="mt-1 text-xs text-slate-500">Ajustez les filtres ou créez un nouvel inventaire.</p>
                </div>
                <div v-else class="overflow-x-auto overflow-y-visible">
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
                            <tr v-for="inv in inventairesAffiches" :key="inv.id" class="transition hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <button
                                        type="button"
                                        class="font-mono text-xs font-bold text-indigo-700 hover:underline"
                                        @click="voirDetails(inv.id)"
                                    >
                                        {{ inv.numero }}
                                    </button>
                                    <p class="mt-0.5 text-[11px] text-slate-400">{{ inv.createur?.name ?? '—' }}</p>
                                    <span
                                        v-if="inv.origine === 'import'"
                                        class="mt-1 inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-sky-700 uppercase"
                                    >
                                        <Upload class="h-2.5 w-2.5" /> Importé
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ formatDate(inv.date_inventaire) }}</td>
                                <td class="px-4 py-3">
                                    <p class="text-xs font-semibold text-slate-700">{{ inv.entrepot?.libelle ?? 'Toutes' }}</p>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <p class="text-sm font-bold text-slate-700">{{ inv.total_articles ?? 0 }}</p>
                                    <p class="text-[11px] text-slate-400">{{ inv.articles_comptes ?? 0 }} compté(s)</p>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span
                                        class="inline-flex min-w-7 justify-center rounded-full px-2 py-0.5 text-xs font-bold"
                                        :class="Number(inv.articles_avec_ecarts) > 0 ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600'"
                                    >
                                        {{ inv.articles_avec_ecarts ?? 0 }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right text-xs font-semibold text-violet-600">
                                    {{ fmtMontant(inv.valeur_ecarts) }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold uppercase"
                                        :class="justificationBadgeClass(inv)"
                                    >
                                        <ShieldCheck v-if="justificationEtat(inv) === 'justifie'" class="h-3 w-3" />
                                        <AlertTriangle v-else-if="justificationEtat(inv) === 'a_justifier'" class="h-3 w-3" />
                                        <Minus v-else class="h-3 w-3" />
                                        {{ justificationLabel(inv) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="rounded-full px-2.5 py-1 text-[10px] font-bold uppercase" :class="statutBadgeClass(inv.statut)">
                                        {{ statutLabel(inv.statut) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button
                                            v-if="inv.statut === 'brouillon'"
                                            type="button"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-600 text-white transition hover:bg-emerald-700"
                                            title="Valider l'inventaire"
                                            aria-label="Valider l'inventaire"
                                            @click="ouvrirAction('valider', inv)"
                                        >
                                            <CheckCircle2 class="h-4 w-4" />
                                        </button>
                                        <button
                                            v-if="inv.statut === 'valide' && Number(inv.lignes_ecart) > Number(inv.lignes_ecart_justifiees)"
                                            type="button"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-700 transition hover:bg-amber-100"
                                            title="Justifier les écarts"
                                            aria-label="Justifier les écarts"
                                            @click="ouvrirJustification(inv)"
                                        >
                                            <MessageSquareWarning class="h-4 w-4" />
                                        </button>
                                        <button
                                            type="button"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700"
                                            title="Voir les détails"
                                            aria-label="Voir les détails"
                                            @click="voirDetails(inv.id)"
                                        >
                                            <Eye class="h-4 w-4" />
                                        </button>
                                        <button
                                            type="button"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600"
                                            title="Exporter en PDF"
                                            aria-label="Exporter en PDF"
                                            @click="exporterPDF(inv.id)"
                                        >
                                            <FileText class="h-4 w-4" />
                                        </button>
                                        <div v-if="inv.statut === 'brouillon'" class="relative inline-block text-left">
                                            <button
                                                type="button"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50"
                                                title="Plus d'actions"
                                                aria-label="Plus d'actions"
                                                @click="toggleMenu(inv.id, $event)"
                                            >
                                                <span class="text-lg leading-none">⋯</span>
                                            </button>

                                            <div
                                                v-if="openMenuId === inv.id"
                                                class="fixed z-[80] w-48 rounded-xl border border-slate-200 bg-white p-1 shadow-lg"
                                                :style="{ top: `${menuPos.top}px`, left: `${menuPos.left}px` }"
                                            >
                                                <button
                                                    type="button"
                                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50"
                                                    @click="
                                                        reprendreBrouillon(inv);
                                                        openMenuId = null;
                                                    "
                                                >
                                                    <Pencil class="h-4 w-4 shrink-0 text-slate-400" />
                                                    Reprendre
                                                </button>
                                                <button
                                                    type="button"
                                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-amber-700 hover:bg-amber-50"
                                                    @click="ouvrirAction('annuler', inv)"
                                                >
                                                    <Ban class="h-4 w-4 shrink-0" />
                                                    Annuler
                                                </button>
                                                <button
                                                    type="button"
                                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-rose-700 hover:bg-rose-50"
                                                    @click="ouvrirAction('supprimer', inv)"
                                                >
                                                    <Trash2 class="h-4 w-4 shrink-0" />
                                                    Supprimer
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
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
                            <label
                                class="flex w-full cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50"
                            >
                                <input
                                    v-model="agenceForm.inclure_tous_articles"
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                />
                                Afficher tous les articles
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600"
                            >Commentaire <span class="font-normal text-slate-400">(facultatif)</span></label
                        >
                        <textarea
                            v-model="agenceForm.commentaire"
                            rows="2"
                            placeholder="Ex : inventaire mensuel, comptage du dépôt…"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        ></textarea>
                    </div>

                    <p class="rounded-xl bg-indigo-50/70 px-3 py-2 text-[11px] leading-5 text-indigo-700">
                        « Afficher tous les articles » inclut les articles sans ligne de stock dans l'agence. Décochez pour ne voir que les articles
                        déjà suivis.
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
                                    <span
                                        v-if="entrepotSelectionne"
                                        class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700"
                                    >
                                        {{ entrepotSelectionne.libelle }}
                                    </span>
                                    <span
                                        v-if="currentDraftId"
                                        class="rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700"
                                        >Brouillon</span
                                    >
                                </div>
                                <p class="mt-0.5 text-xs text-slate-500">Saisissez le stock réel constaté. L'écart se calcule automatiquement.</p>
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

                    <div class="flex flex-col gap-2">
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
                            <select
                                v-model="filtres.comptage"
                                class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-indigo-500 focus:bg-white sm:w-44"
                            >
                                <option value="tous">Tous (comptage)</option>
                                <option value="comptes">Comptés</option>
                                <option value="non_comptes">Non comptés</option>
                            </select>
                            <select
                                v-model="filtres.ecart"
                                class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-indigo-500 focus:bg-white sm:w-44"
                            >
                                <option value="tous">Tous (écarts)</option>
                                <option value="avec_ecart">Avec écart</option>
                                <option value="sans_ecart">Sans écart</option>
                            </select>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <label
                                class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-white"
                            >
                                <input
                                    v-model="inclureTous"
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                    @change="rechargerArticles"
                                />
                                Tous les articles
                            </label>
                            <button
                                type="button"
                                class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-600 transition hover:border-indigo-300 hover:text-indigo-700"
                                @click="toutConforme"
                            >
                                <CheckCircle2 class="h-4 w-4" /> Tout conforme
                            </button>
                            <span class="ml-auto text-xs text-slate-500">{{ articlesFiltres.length }} résultat(s)</span>
                        </div>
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
                            <tr v-for="article in articlesPage" :key="article.id" class="transition" :class="ligneClass(article)">
                                <td class="px-4 py-2.5">
                                    <span class="rounded-lg bg-slate-100 px-2 py-1 font-mono text-[11px] font-semibold text-slate-600">{{
                                        article.code
                                    }}</span>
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
                    <div class="flex flex-col gap-3">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                <span>Affichage {{ articlesPage.length }} sur {{ articlesFiltres.length }} ({{ articles.length }} total)</span>
                                <select v-model.number="pagination.perPage" class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs">
                                    <option :value="10">10 / page</option>
                                    <option :value="20">20 / page</option>
                                    <option :value="50">50 / page</option>
                                    <option :value="100">100 / page</option>
                                </select>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 disabled:opacity-40"
                                    :disabled="pagination.page <= 1"
                                    @click="pagination.page--"
                                >
                                    Précédent
                                </button>
                                <span class="text-xs text-slate-600">Page {{ Math.min(pagination.page, totalPages) }} / {{ totalPages }}</span>
                                <button
                                    type="button"
                                    class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 disabled:opacity-40"
                                    :disabled="pagination.page >= totalPages"
                                    @click="pagination.page++"
                                >
                                    Suivant
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="rounded-lg bg-slate-100 px-2.5 py-1.5 font-semibold text-slate-600">
                                    {{ articles.length }} article(s)
                                </span>
                                <span class="rounded-lg bg-indigo-50 px-2.5 py-1.5 font-semibold text-indigo-700">
                                    {{ comptes.length }} compté(s)
                                </span>
                                <span class="rounded-lg bg-rose-50 px-2.5 py-1.5 font-semibold text-rose-700"> {{ ecarts.length }} écart(s) </span>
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
                    <button
                        type="button"
                        class="rounded-lg p-1 text-indigo-100 transition hover:bg-white/10"
                        aria-label="Fermer"
                        @click="showConfirmation = false"
                    >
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
                        Aucun mouvement de stock n'est généré maintenant. Les entrées/sorties seront créées lors de la validation depuis la liste des
                        inventaires.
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

        <ImportInventaire :open="showImport" :agences="agences" @close="showImport = false" @imported="importTermine" />

        <!-- Modal action inventaire -->
        <div
            v-if="showActionModal && actionInventaire"
            class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
            @click.self="fermerAction"
        >
            <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-base font-bold text-slate-900">
                        {{
                            actionType === 'valider'
                                ? "Valider l'inventaire"
                                : actionType === 'annuler'
                                  ? "Annuler l'inventaire"
                                  : "Supprimer l'inventaire"
                        }}
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">{{ actionInventaire.numero }} — {{ actionInventaire.entrepot?.libelle ?? 'Agence' }}</p>
                </div>
                <div class="space-y-4 px-5 py-4">
                    <p class="text-sm text-slate-600">
                        <template v-if="actionType === 'valider'">
                            Confirmez la validation. Les corrections de stock seront générées à partir des écarts.
                        </template>
                        <template v-else-if="actionType === 'annuler'">
                            Confirmez l'annulation de cet inventaire brouillon. Cette action ne modifie pas le stock.
                        </template>
                        <template v-else> Confirmez la suppression définitive de ce brouillon. </template>
                    </p>

                    <div v-if="actionType === 'valider'" class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div class="mb-2 flex items-center justify-between gap-3 text-xs text-slate-600">
                            <span>{{ validationProgress.message || 'Prêt à valider.' }}</span>
                            <span class="font-semibold"
                                >{{ validationProgress.traites }}/{{ validationProgress.total || (actionInventaire.total_articles ?? 0) }}</span
                            >
                        </div>
                        <div class="h-2.5 overflow-hidden rounded-full bg-slate-200">
                            <div
                                class="h-full rounded-full bg-emerald-500 transition-all"
                                :style="{ width: `${validationProgress.pourcentage || 0}%` }"
                            ></div>
                        </div>
                        <p class="mt-2 text-[11px] text-slate-500">
                            Restant : {{ validationProgress.restants ?? 0 }} ligne(s). En cas d'erreur, la validation s'arrête et peut être reprise.
                        </p>
                        <p v-if="validationProgress.erreur" class="mt-2 text-[11px] font-medium text-rose-600">{{ validationProgress.erreur }}</p>
                    </div>

                    <div v-if="actionType === 'annuler'">
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Motif d'annulation <span class="text-rose-500">*</span></label>
                        <textarea
                            v-model="actionMotif"
                            rows="3"
                            placeholder="Saisissez le motif d'annulation..."
                            class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                        ></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3">
                    <button
                        type="button"
                        class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                        :disabled="actionLoading"
                        @click="fermerAction"
                    >
                        Fermer
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-50"
                        :class="
                            actionType === 'valider'
                                ? 'bg-emerald-600 hover:bg-emerald-700'
                                : actionType === 'annuler'
                                  ? 'bg-amber-600 hover:bg-amber-700'
                                  : 'bg-rose-600 hover:bg-rose-700'
                        "
                        :disabled="actionLoading || (actionType === 'annuler' && !actionMotif.trim())"
                        @click="confirmerAction"
                    >
                        <Loader2 v-if="actionLoading" class="h-4 w-4 animate-spin" />
                        {{ actionType === 'valider' ? 'Valider' : actionType === 'annuler' ? "Confirmer l'annulation" : 'Supprimer' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Détails de l'inventaire -->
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
                            @click="ouvrirAction('valider', selection)"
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

<script setup lang="ts">
import { useDataRefresh } from '@/composables/useDataRefresh';
import axiosInstance from '@/lib/axios';
import { getDownloadUrl } from '@/utils/url';
import {
    AlertTriangle,
    ArrowRight,
    Ban,
    Boxes,
    Building2,
    CheckCircle2,
    ClipboardList,
    Coins,
    Download,
    Eye,
    FileClock,
    FileText,
    Loader2,
    MessageSquareWarning,
    Minus,
    PackageSearch,
    Pencil,
    Plus,
    RefreshCw,
    Save,
    Search,
    ShieldCheck,
    TrendingDown,
    TrendingUp,
    Upload,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import ImportInventaire from './ImportInventaire.vue';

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
const showImport = ref(false);
const showActionModal = ref(false);

const showDetails = ref(false);
const selection = ref(null);

const showJustification = ref(false);
const inventaireJustification = ref(null);
const justificationLignes = ref([]);
const savingJustification = ref(false);

const entrepotSelectionne = ref(null);
const currentDraftId = ref(null);
const articles = ref([]);
const inclureTous = ref(false);
const actionType = ref(null); // 'valider' | 'annuler' | 'supprimer'
const actionInventaire = ref(null);
const actionMotif = ref('');
const actionLoading = ref(false);
const openMenuId = ref(null);
const menuPos = ref({ top: 0, left: 0 });
const validationProgress = reactive({
    actif: false,
    total: 0,
    traites: 0,
    restants: 0,
    pourcentage: 0,
    message: '',
    erreur: '',
});

const agenceForm = reactive({
    entrepot_id: '',
    date_inventaire: new Date().toISOString().slice(0, 10),
    commentaire: '',
    inclure_tous_articles: false,
});

const filtres = reactive({
    recherche: '',
    categorie: '',
    ecart: 'tous', // tous | avec_ecart | sans_ecart
    comptage: 'tous', // tous | comptes | non_comptes
});

const pagination = reactive({
    page: 1,
    perPage: 10,
});

const filtresListe = reactive({
    recherche: '',
    statut: '',
    entrepot_id: '',
    date_debut: '',
    date_fin: '',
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

            const estCompte = article.stock_reel !== null && article.stock_reel !== undefined && article.stock_reel !== '';
            const aEcart = Math.abs(Number(article.ecart || 0)) > 0.0001;

            if (filtres.comptage === 'comptes' && !estCompte) return false;
            if (filtres.comptage === 'non_comptes' && estCompte) return false;
            if (filtres.ecart === 'avec_ecart' && !aEcart) return false;
            if (filtres.ecart === 'sans_ecart' && aEcart) return false;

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

const totalPages = computed(() => Math.max(1, Math.ceil(articlesFiltres.value.length / pagination.perPage)));

const articlesPage = computed(() => {
    const page = Math.min(pagination.page, totalPages.value);
    const debut = (page - 1) * pagination.perPage;
    return articlesFiltres.value.slice(debut, debut + pagination.perPage);
});

const inventairesAffiches = computed(() => {
    const terme = filtresListe.recherche.trim().toLowerCase();

    return inventaires.value.filter((inventaire) => {
        if (filtresListe.statut && inventaire.statut !== filtresListe.statut) return false;
        if (filtresListe.entrepot_id && String(inventaire.entrepot_id ?? inventaire.entrepot?.id ?? '') !== String(filtresListe.entrepot_id))
            return false;
        if (filtresListe.date_debut && String(inventaire.date_inventaire || '').slice(0, 10) < filtresListe.date_debut) return false;
        if (filtresListe.date_fin && String(inventaire.date_inventaire || '').slice(0, 10) > filtresListe.date_fin) return false;

        if (!terme) return true;

        return [inventaire.numero, inventaire.entrepot?.libelle, inventaire.commentaire]
            .filter(Boolean)
            .some((valeur) => String(valeur).toLowerCase().includes(terme));
    });
});

watch(
    () => [filtres.recherche, filtres.categorie, filtres.ecart, filtres.comptage, pagination.perPage],
    () => {
        pagination.page = 1;
    },
);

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
    filtres.recherche = '';
    filtres.categorie = '';
    filtres.ecart = 'tous';
    filtres.comptage = 'tous';
    pagination.page = 1;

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

        filtres.recherche = '';
        filtres.categorie = '';
        filtres.ecart = 'tous';
        filtres.comptage = 'tous';
        pagination.page = 1;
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
            stock_theorique: article.stock_theorique,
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
        window.$toast?.success(currentDraftId.value ? 'Brouillon mis à jour avec succès.' : `Inventaire ${numero ?? ''} enregistré en brouillon.`);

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

function toggleMenu(id, event) {
    if (openMenuId.value === id) {
        openMenuId.value = null;
        return;
    }

    const rect = event?.currentTarget?.getBoundingClientRect();
    if (rect) {
        const menuWidth = 192; // w-48
        const menuHeight = 136;
        let top = rect.top - menuHeight - 8;
        if (top < 8) {
            top = rect.bottom + 8;
        }
        let left = rect.right - menuWidth;
        if (left < 8) left = 8;
        menuPos.value = { top, left };
    }

    openMenuId.value = id;
}

function ouvrirAction(type, inventaire) {
    openMenuId.value = null;
    actionType.value = type;
    actionInventaire.value = inventaire;
    actionMotif.value = '';
    validationProgress.actif = false;
    validationProgress.total = Number(inventaire?.articles_comptes ?? inventaire?.total_articles ?? 0);
    validationProgress.traites = 0;
    validationProgress.restants = validationProgress.total;
    validationProgress.pourcentage = 0;
    validationProgress.message = '';
    validationProgress.erreur = '';
    showActionModal.value = true;
}

function fermerAction(force = false) {
    if (actionLoading.value && !force) return;
    showActionModal.value = false;
    actionType.value = null;
    actionInventaire.value = null;
    actionMotif.value = '';
    openMenuId.value = null;
}

async function confirmerAction() {
    if (!actionInventaire.value || !actionType.value) return;
    if (actionType.value === 'annuler' && !actionMotif.value.trim()) {
        window.$toast?.warning("Le motif d'annulation est obligatoire.");
        return;
    }

    actionLoading.value = true;
    validationProgress.erreur = '';

    try {
        const id = actionInventaire.value.id;

        if (actionType.value === 'valider') {
            validationProgress.actif = true;
            validationProgress.total = 0;
            validationProgress.traites = 0;
            validationProgress.restants = 0;
            validationProgress.pourcentage = 0;
            validationProgress.message = 'Démarrage de la validation...';

            let done = false;
            let gardeFou = 0;

            while (!done && gardeFou < 5000) {
                gardeFou++;
                const response = await axiosInstance.post(`/inventaire/${id}/valider-chunk`, { limit: 50 });
                const data = response.data?.data ?? {};
                const restants = Number(data.restants ?? 0);
                done = Boolean(response.data?.done ?? data.done) || restants === 0 || data?.inventaire?.statut === 'valide';

                validationProgress.total = Number(data.total ?? validationProgress.total ?? 0);
                validationProgress.traites = Number(data.traites ?? validationProgress.traites ?? 0);
                validationProgress.restants = Number.isFinite(restants)
                    ? restants
                    : Math.max(0, validationProgress.total - validationProgress.traites);
                validationProgress.pourcentage = Number(
                    data.pourcentage ??
                        (validationProgress.total > 0 ? Math.floor((validationProgress.traites / validationProgress.total) * 100) : done ? 100 : 0),
                );
                validationProgress.message = response.data?.message || 'Traitement en cours...';

                if (done) {
                    validationProgress.pourcentage = 100;
                    validationProgress.restants = 0;
                    window.$toast?.success(response.data?.message || 'Inventaire validé.');
                    break;
                }
            }

            if (!done) {
                throw new Error("La validation n'a pas pu se terminer. Vous pouvez reprendre.");
            }
        } else if (actionType.value === 'annuler') {
            const response = await axiosInstance.post(`/inventaire/${id}/annuler`, { motif: actionMotif.value.trim() });
            window.$toast?.success(response.data?.message || 'Inventaire annulé.');
        } else if (actionType.value === 'supprimer') {
            const response = await axiosInstance.delete(`/inventaire/${id}`);
            window.$toast?.success(response.data?.message || 'Brouillon supprimé.');
        }

        actionLoading.value = false;
        validationProgress.actif = false;
        fermerAction(true);
        await chargerTableauDeBord();

        if (showDetails.value && selection.value && String(selection.value.id) === String(id)) {
            await voirDetails(id);
        }
    } catch (error) {
        console.error('Erreur action inventaire:', error);
        const message = error?.response?.data?.message || error?.message || "Impossible d'effectuer cette action.";
        validationProgress.erreur = message;
        validationProgress.message = message;
        window.$toast?.error(message);
        await chargerTableauDeBord();
    } finally {
        actionLoading.value = false;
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
        await chargerTableauDeBord();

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

function exporterPDF(id) {
    window.open(getDownloadUrl(`/inventaire/${id}/export/pdf`), '_blank');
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

        const lignes = inventairesAffiches.value.map((inventaire) => [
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

async function importTermine() {
    await chargerTableauDeBord();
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
