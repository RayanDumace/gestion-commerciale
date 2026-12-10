<template>
    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-white to-indigo-50/60 p-4 sm:p-6">
        <!-- En-tête -->
        <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-lg shadow-indigo-500/25"
                >
                    <UserRound class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Gestion des Commerciaux</h1>
                        <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-[11px] font-semibold text-indigo-600 ring-1 ring-indigo-100">
                            {{ commerciaux.length }} au total
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-slate-500">Gérez votre équipe commerciale et suivez leurs performances en temps réel.</p>
                </div>
            </div>

            <button
                type="button"
                @click="ouvrirFormulaire('add')"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-700 hover:shadow-indigo-600/30 focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 focus:outline-none"
            >
                <Plus class="h-4 w-4" />
                Nouveau commercial
            </button>
        </div>

        <!-- Indicateurs clés -->
        <div class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div
                v-for="kpi in kpis"
                :key="kpi.label"
                class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium text-slate-500">{{ kpi.label }}</p>
                        <p class="mt-2 truncate text-xl font-bold tracking-tight text-slate-900">
                            {{ kpi.valeur }}
                        </p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl" :class="kpi.tileClass">
                        <component :is="kpi.icon" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-3 truncate text-[11px] text-slate-400">{{ kpi.hint }}</p>
            </div>
        </div>

        <!-- Barre d'outils : recherche, filtres et actions -->
        <div class="mb-4 rounded-2xl border border-slate-200/80 bg-white p-3 shadow-sm sm:p-4">
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <label class="relative block sm:w-72">
                        <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="filtres.recherche"
                            type="search"
                            placeholder="Nom, code, email, zone..."
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/60 py-2.5 pr-3 pl-9 text-sm text-slate-700 transition outline-none placeholder:text-slate-400 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100"
                        />
                    </label>
                    <select
                        v-model="filtres.statut"
                        class="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 text-sm text-slate-600 transition outline-none focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100"
                    >
                        <option value="">Tous les statuts</option>
                        <option v-for="option in statutOptions" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                    <button
                        v-if="filtresActifs"
                        type="button"
                        @click="reinitialiserFiltres"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-semibold text-slate-500 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600"
                    >
                        <RotateCcw class="h-3.5 w-3.5" />
                        Réinitialiser
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="flex items-center gap-1 rounded-xl border border-slate-200 bg-slate-50/60 p-1">
                        <span class="px-1.5 text-[10px] font-semibold tracking-wide text-slate-400 uppercase"> Exporter </span>
                        <button
                            v-for="format in exportFormats"
                            :key="format.code"
                            type="button"
                            @click="exporter(format.code)"
                            :title="`Exporter en ${format.label}`"
                            class="rounded-lg px-2 py-1.5 text-[11px] font-semibold text-slate-500 transition hover:bg-white hover:text-indigo-600 hover:shadow-sm"
                        >
                            {{ format.label }}
                        </button>
                    </div>
                    <span class="hidden h-6 w-px bg-slate-200 sm:block"></span>
                    <button
                        type="button"
                        @click="ouvrirRapportCommissions"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700"
                    >
                        <Wallet class="h-3.5 w-3.5 text-indigo-500" />
                        Commissions
                    </button>
                    <button
                        type="button"
                        @click="ouvrirClassementPerformance"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-amber-200 hover:bg-amber-50 hover:text-amber-700"
                    >
                        <Trophy class="h-3.5 w-3.5 text-amber-500" />
                        Classement
                    </button>
                    <button
                        type="button"
                        @click="ouvrirStatistiquesAvancees"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-violet-200 hover:bg-violet-50 hover:text-violet-700"
                    >
                        <ChartNoAxesCombined class="h-3.5 w-3.5 text-violet-500" />
                        Statistiques
                    </button>
                </div>
            </div>

            <!-- Filtres de performance -->
            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold tracking-wide text-slate-400 uppercase">
                    <TrendingUp class="h-3.5 w-3.5" />
                    Performance
                </span>
                <select
                    v-model="filtres.periode"
                    @change="chargerPerformances"
                    class="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-600 transition outline-none focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100"
                >
                    <option value="mois">Ce mois</option>
                    <option value="trimestre">Ce trimestre</option>
                    <option value="annee">Cette année</option>
                    <option value="personnalise">Personnalisé</option>
                </select>
                <template v-if="filtres.periode === 'personnalise'">
                    <input
                        v-model="filtres.date_debut"
                        type="date"
                        @change="chargerPerformances"
                        class="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-600 outline-none focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100"
                    />
                    <input
                        v-model="filtres.date_fin"
                        type="date"
                        @change="chargerPerformances"
                        class="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-600 outline-none focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100"
                    />
                </template>
                <select
                    v-model="filtres.palier"
                    class="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-600 transition outline-none focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100"
                >
                    <option value="">Tous les paliers</option>
                    <option v-for="palier in palierOptions" :key="palier.value" :value="palier.value">
                        {{ palier.label }}
                    </option>
                </select>
                <select
                    v-model="filtres.tri"
                    class="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-600 transition outline-none focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100"
                >
                    <option v-for="option in triPerformanceOptions" :key="option.value" :value="option.value">Trier : {{ option.label }}</option>
                </select>
                <span v-if="performanceMeta.total" class="ml-auto text-[11px] text-slate-400">
                    {{ performanceMeta.total }} performance(s) calculée(s)
                </span>
            </div>
        </div>

        <!-- Résultats -->
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 px-1">
            <p class="text-xs text-slate-500">
                Affichage de
                <span class="font-semibold text-slate-700">{{ commerciauxFiltres.length }}</span>
                commercial(s) sur
                <span class="font-semibold text-slate-700">{{ commerciaux.length }}</span>
            </p>
            <div
                v-if="filtresActifs"
                class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-[11px] font-semibold text-indigo-600"
            >
                <span class="h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
                Filtres actifs
            </div>
        </div>

        <!-- Tableau des commerciaux -->
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Équipe commerciale</h2>
                    <p class="mt-0.5 text-xs text-slate-400">Vue d'ensemble des commerciaux et de leurs objectifs</p>
                </div>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                    {{ commerciauxFiltres.length }}
                </span>
            </div>

            <div v-if="isLoading" class="space-y-4 p-5" aria-label="Chargement des commerciaux">
                <div v-for="index in 5" :key="index" class="flex animate-pulse items-center gap-4">
                    <div class="h-10 w-10 shrink-0 rounded-xl bg-slate-100"></div>
                    <div class="flex-1 space-y-2">
                        <div class="h-3 w-1/3 rounded bg-slate-100"></div>
                        <div class="h-2.5 w-1/4 rounded bg-slate-100"></div>
                    </div>
                    <div class="hidden h-3 w-20 rounded bg-slate-100 sm:block"></div>
                    <div class="hidden h-3 w-24 rounded bg-slate-100 md:block"></div>
                </div>
            </div>

            <div v-else-if="commerciauxFiltres.length === 0" class="flex flex-col items-center justify-center px-5 py-16 text-center">
                <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-50 text-slate-400">
                    <Inbox class="h-7 w-7" />
                </div>
                <p class="text-sm font-semibold text-slate-700">Aucun commercial trouvé</p>
                <p class="mt-1 max-w-sm text-xs text-slate-400">
                    {{ filtresActifs ? 'Essayez de modifier vos critères de recherche.' : "Aucun commercial n'a encore été ajouté." }}
                </p>
                <button
                    v-if="!filtresActifs"
                    type="button"
                    @click="ouvrirFormulaire('add')"
                    class="mt-4 inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-indigo-700"
                >
                    <Plus class="h-3.5 w-3.5" />
                    Ajouter le premier commercial
                </button>
            </div>

            <div v-else class="overflow-x-auto">
                <table class="w-full min-w-[960px]">
                    <thead>
                        <tr
                            class="border-b border-slate-100 bg-slate-50/70 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase"
                        >
                            <th class="px-5 py-3">
                                <button
                                    type="button"
                                    @click="trierPar('nom_complet')"
                                    class="inline-flex items-center gap-1.5 transition hover:text-indigo-600"
                                >
                                    Commercial
                                    <component :is="iconTri('nom_complet')" class="h-3.5 w-3.5" />
                                </button>
                            </th>
                            <th class="px-4 py-3">
                                <button
                                    type="button"
                                    @click="trierPar('code')"
                                    class="inline-flex items-center gap-1.5 transition hover:text-indigo-600"
                                >
                                    Code
                                    <component :is="iconTri('code')" class="h-3.5 w-3.5" />
                                </button>
                            </th>
                            <th class="px-4 py-3">
                                <button
                                    type="button"
                                    @click="trierPar('statut')"
                                    class="inline-flex items-center gap-1.5 transition hover:text-indigo-600"
                                >
                                    Statut
                                    <component :is="iconTri('statut')" class="h-3.5 w-3.5" />
                                </button>
                            </th>
                            <th class="px-4 py-3">Poste &amp; zone</th>
                            <th class="px-4 py-3">
                                <button
                                    type="button"
                                    @click="trierPar('realisation_mensuelle')"
                                    class="inline-flex items-center gap-1.5 transition hover:text-indigo-600"
                                >
                                    Performance
                                    <component :is="iconTri('realisation_mensuelle')" class="h-3.5 w-3.5" />
                                </button>
                            </th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="commercial in commerciauxFiltres" :key="commercial.id" class="transition-colors hover:bg-indigo-50/40">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-100 to-violet-100 text-xs font-bold text-indigo-600 ring-1 ring-indigo-100"
                                    >
                                        {{ initiales(commercial) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-800">
                                            {{ nomCommercial(commercial) }}
                                        </p>
                                        <div class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-400">
                                            <span v-if="commercial.email" class="inline-flex items-center gap-1">
                                                <Mail class="h-3 w-3" />
                                                {{ commercial.email }}
                                            </span>
                                            <span v-if="commercial.telephone" class="inline-flex items-center gap-1">
                                                <Phone class="h-3 w-3" />
                                                {{ commercial.telephone }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="rounded-lg bg-slate-100 px-2 py-1 font-mono text-xs font-semibold text-slate-600">
                                    {{ commercial.code || '—' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                    :class="getStatutBadgeClass(commercial.statut)"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                    {{ commercial.statut_label || statutLabel(commercial.statut) }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="text-xs font-medium text-slate-700">
                                    {{ commercial.poste || 'Non défini' }}
                                </p>
                                <p class="mt-0.5 inline-flex items-center gap-1 text-[11px] text-slate-400">
                                    <MapPin class="h-3 w-3" />
                                    {{ commercial.zone_geographique || commercial.departement || 'Non définie' }}
                                </p>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="w-44">
                                    <div class="mb-1.5 flex items-center justify-between gap-2 text-[11px]">
                                        <span
                                            class="font-bold"
                                            :class="
                                                aUnObjectif(commercial)
                                                    ? getPerformanceTextClass(realisationCommercial(commercial))
                                                    : 'text-slate-400'
                                            "
                                        >
                                            <template v-if="aUnObjectif(commercial)">
                                                {{ trimDecimalZeros(Number(realisationCommercial(commercial)).toFixed(1)) }}%
                                            </template>
                                            <template v-else>—</template>
                                        </span>
                                        <span class="truncate text-slate-400">
                                            {{ formatMontant(caCommercial(commercial)) }}
                                        </span>
                                    </div>
                                    <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                                        <div
                                            v-if="aUnObjectif(commercial)"
                                            class="h-full rounded-full transition-all duration-500"
                                            :class="getPerformanceBarClass(realisationCommercial(commercial))"
                                            :style="{
                                                width: Math.min(Math.max(realisationCommercial(commercial), 0), 100) + '%',
                                            }"
                                        ></div>
                                    </div>
                                    <div class="mt-1 flex items-center justify-between gap-2">
                                        <span v-if="aUnObjectif(commercial)" class="text-[10px] text-slate-400">
                                            Objectif : {{ formatMontant(objectifCommercial(commercial)) }}
                                        </span>
                                        <span v-else class="text-[10px] text-slate-400">Objectif non défini</span>
                                        <span
                                            v-if="commercial.performance"
                                            class="rounded-full px-1.5 py-0.5 text-[10px] font-semibold"
                                            :class="
                                                commercial.performance.palier === 'sans_objectif'
                                                    ? 'bg-slate-100 text-slate-400'
                                                    : 'bg-indigo-50 text-indigo-600'
                                            "
                                        >
                                            {{ commercial.performance.palier_label }}
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <button
                                    type="button"
                                    @click.stop="toggleActionsMenu(commercial.id, $event)"
                                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700"
                                    :aria-expanded="String(openActionsMenuId) === String(commercial.id)"
                                    aria-label="Plus d'actions"
                                    title="Actions sur le commercial"
                                >
                                    <EllipsisVertical class="h-4 w-4" />
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Menu d'actions de ligne (téléporté pour ne pas être coupé par le tableau) -->
        <Teleport to="body">
            <div v-if="commercialActionsOuvert" class="fixed inset-0 z-[2000]" @click="closeActionsMenu"></div>
            <div
                v-if="commercialActionsOuvert"
                class="fixed z-[2010] w-64 overflow-hidden rounded-2xl border border-slate-200 bg-white p-1.5 shadow-2xl ring-1 ring-slate-900/5"
                :style="{
                    top: actionsMenuPosition.top + 'px',
                    left: actionsMenuPosition.left + 'px',
                }"
                role="menu"
                @click.stop
            >
                <div class="flex items-center gap-3 border-b border-slate-100 px-2.5 py-2">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-[11px] font-bold text-indigo-600">
                        {{ initiales(commercialActionsOuvert) }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-slate-900">
                            {{ nomCommercial(commercialActionsOuvert) }}
                        </p>
                        <p class="truncate font-mono text-[11px] text-slate-400">
                            {{ commercialActionsOuvert.code || '—' }}
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="
                        ouvrirFormulaire('edition', commercialActionsOuvert);
                        closeActionsMenu();
                    "
                    class="mt-1 flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700"
                >
                    <Pencil class="h-4 w-4 text-indigo-500" />
                    Modifier le commercial
                </button>
                <button
                    type="button"
                    @click="
                        voirRapportPerformance(commercialActionsOuvert);
                        closeActionsMenu();
                    "
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 transition hover:bg-violet-50 hover:text-violet-700"
                >
                    <Eye class="h-4 w-4 text-violet-500" />
                    Rapport de performance
                </button>
                <button
                    type="button"
                    @click="
                        calculerCommissions(commercialActionsOuvert);
                        closeActionsMenu();
                    "
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-700"
                >
                    <Wallet class="h-4 w-4 text-emerald-500" />
                    Calculer les commissions
                </button>
                <button
                    type="button"
                    @click="
                        ouvrirModalMotDePasse(commercialActionsOuvert);
                        closeActionsMenu();
                    "
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 transition hover:bg-amber-50 hover:text-amber-700"
                >
                    <KeyRound class="h-4 w-4 text-amber-500" />
                    Réinitialiser le mot de passe
                </button>
                <div class="my-1 border-t border-slate-100"></div>
                <button
                    type="button"
                    @click="
                        toggleStatut(commercialActionsOuvert);
                        closeActionsMenu();
                    "
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 transition hover:bg-slate-100"
                >
                    <Power class="h-4 w-4 text-slate-500" />
                    {{ commercialActionsOuvert.statut === 'actif' ? 'Désactiver' : 'Activer' }}
                </button>
                <button
                    type="button"
                    @click="
                        supprimerCommercial(commercialActionsOuvert.id);
                        closeActionsMenu();
                    "
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-rose-600 transition hover:bg-rose-50 hover:text-rose-700"
                >
                    <Trash2 class="h-4 w-4" />
                    Supprimer
                </button>
            </div>
        </Teleport>

        <!-- Modal du formulaire -->
        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-3 backdrop-blur-sm sm:p-5">
            <div class="flex max-h-[94vh] w-full max-w-7xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-200/70">
                <div class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-200 bg-white px-5 py-4 sm:px-6">
                    <div class="flex min-w-0 items-start gap-3">
                        <span
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-lg shadow-indigo-500/20"
                        >
                            <component :is="formMode === 'add' ? Plus : Pencil" class="h-5 w-5" />
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-bold tracking-tight text-slate-900">
                                    {{ formMode === 'add' ? 'Nouveau commercial' : 'Modifier la fiche commerciale' }}
                                </h2>
                                <span
                                    class="rounded-full px-2.5 py-1 text-[10px] font-semibold tracking-wide uppercase"
                                    :class="
                                        formMode === 'add'
                                            ? 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-100'
                                            : 'bg-amber-50 text-amber-700 ring-1 ring-amber-100'
                                    "
                                >
                                    {{ formMode === 'add' ? 'Création' : 'Mise à jour' }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">
                                Renseignez les informations du commercial par volet pour une fiche ERP complète.
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="fermerModal"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                        aria-label="Fermer"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-3 sm:px-6">
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="(tab, index) in voletsFormulaire"
                            :key="tab.id"
                            type="button"
                            @click="activeFormTab = tab.id"
                            class="group inline-flex items-center gap-2 rounded-2xl border px-3 py-2 text-left transition"
                            :class="
                                activeFormTab === tab.id
                                    ? 'border-indigo-200 bg-white shadow-sm ring-1 ring-indigo-100'
                                    : 'border-transparent bg-transparent hover:border-slate-200 hover:bg-white/70'
                            "
                        >
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-xl text-xs font-bold"
                                :class="
                                    activeFormTab === tab.id
                                        ? 'bg-indigo-600 text-white'
                                        : 'bg-slate-200 text-slate-600 group-hover:bg-indigo-100 group-hover:text-indigo-700'
                                "
                            >
                                <component :is="tab.icon" class="h-4 w-4" />
                            </span>
                            <span class="min-w-0">
                                <span class="block text-xs font-semibold" :class="activeFormTab === tab.id ? 'text-slate-900' : 'text-slate-600'"
                                    >{{ index + 1 }}. {{ tab.label }}</span
                                >
                                <span class="hidden text-[10px] text-slate-400 sm:block">{{ tab.description }}</span>
                            </span>
                        </button>
                    </div>
                </div>

                <div class="overflow-y-auto px-5 py-5 sm:px-6">
                    <div v-if="formErrors.length" class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3">
                        <div class="flex items-start gap-3">
                            <CircleAlert class="mt-0.5 h-4 w-4 shrink-0 text-rose-500" />
                            <div>
                                <p class="text-xs font-semibold text-rose-800">Veuillez corriger les points suivants</p>
                                <ul class="mt-1 list-disc space-y-0.5 pl-4 text-xs text-rose-700">
                                    <li v-for="erreur in formErrors" :key="erreur">{{ erreur }}</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <form @submit.prevent="enregistrer" class="space-y-5">
                        <!-- Volet Identification -->
                        <div v-show="activeFormTab === 'identification'" class="space-y-5">
                            <div class="grid grid-cols-1 gap-5 xl:grid-cols-[280px_minmax(0,1fr)]">
                                <div class="rounded-2xl border border-slate-200 bg-gradient-to-b from-slate-50 to-white p-5">
                                    <div class="flex items-center gap-4">
                                        <div
                                            class="flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-lg font-bold text-white shadow-lg shadow-indigo-500/20"
                                        >
                                            {{ (form.prenom?.[0] || form.nom?.[0] || 'C').toUpperCase()
                                            }}{{ (form.nom?.[0] || form.prenom?.[1] || '').toUpperCase() }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-bold text-slate-900">
                                                {{ [form.prenom, form.nom].filter(Boolean).join(' ') || 'Nouveau commercial' }}
                                            </p>
                                            <p class="mt-0.5 truncate text-xs text-slate-500">{{ form.poste || 'Poste non défini' }}</p>
                                            <span
                                                class="mt-2 inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                                :class="
                                                    form.statut === 'actif'
                                                        ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'
                                                        : form.statut === 'en_conge'
                                                          ? 'bg-amber-50 text-amber-700 ring-1 ring-amber-200'
                                                          : 'bg-slate-100 text-slate-600 ring-1 ring-slate-200'
                                                "
                                            >
                                                {{ statutOptions.find((s) => s.value === form.statut)?.label || 'Statut' }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="mt-5 space-y-3 border-t border-slate-200 pt-4">
                                        <div>
                                            <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Code commercial</p>
                                            <p class="mt-1 font-mono text-sm font-bold text-indigo-700">
                                                {{ form.code || 'Génération automatique' }}
                                            </p>
                                        </div>
                                        <div>
                                            <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Agence / zone</p>
                                            <p class="mt-1 text-xs text-slate-600">
                                                {{
                                                    agences.find((a) => String(a.id) === String(form.agence_id) || a.uuid === form.agence_id)
                                                        ?.libelle ||
                                                    form.zone_geographique ||
                                                    'Non rattaché'
                                                }}
                                            </p>
                                        </div>
                                        <div>
                                            <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Contact</p>
                                            <p class="mt-1 truncate text-xs text-slate-600">{{ form.email || 'Aucun email' }}</p>
                                            <p class="truncate text-xs text-slate-500">
                                                {{ form.telephone_portable || form.telephone || 'Aucun téléphone' }}
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-5">
                                    <div :class="sectionClass">
                                        <div class="mb-4 flex items-center gap-2">
                                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600"
                                                ><UserRound class="h-4 w-4"
                                            /></span>
                                            <div>
                                                <h3 class="text-sm font-bold text-slate-800">Identité</h3>
                                                <p class="text-[11px] text-slate-400">Informations civiles et professionnelles de base.</p>
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                                            <div>
                                                <label :class="labelClass">Code <span class="text-rose-500">*</span></label>
                                                <input
                                                    v-model="form.code"
                                                    type="text"
                                                    readonly
                                                    :class="[inputClass, 'cursor-not-allowed bg-indigo-50 font-mono font-semibold text-indigo-700']"
                                                    placeholder="Généré automatiquement"
                                                />
                                            </div>
                                            <div>
                                                <label :class="labelClass">Nom <span class="text-rose-500">*</span></label>
                                                <input v-model="form.nom" type="text" :class="inputClass" placeholder="Nom de famille" />
                                            </div>
                                            <div>
                                                <label :class="labelClass">Prénom</label>
                                                <input v-model="form.prenom" type="text" :class="inputClass" placeholder="Prénom" />
                                            </div>
                                            <div>
                                                <label :class="labelClass">Matricule</label>
                                                <input v-model="form.matricule" type="text" :class="inputClass" placeholder="Matricule interne" />
                                            </div>
                                            <div>
                                                <label :class="labelClass">Date de naissance</label>
                                                <input v-model="form.date_naissance" type="date" :class="inputClass" />
                                            </div>
                                            <div>
                                                <label :class="labelClass">Lieu de naissance</label>
                                                <input
                                                    v-model="form.lieu_naissance"
                                                    type="text"
                                                    :class="inputClass"
                                                    placeholder="Lieu de naissance"
                                                />
                                            </div>
                                            <div>
                                                <label :class="labelClass">Sexe</label>
                                                <select v-model="form.sexe" :class="inputClass">
                                                    <option value="">Sélectionner</option>
                                                    <option value="M">Masculin</option>
                                                    <option value="F">Féminin</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label :class="labelClass">N° CNI / pièce d'identité</label>
                                                <input v-model="form.numero_cni" type="text" :class="inputClass" placeholder="Numéro de pièce" />
                                            </div>
                                        </div>
                                    </div>

                                    <div :class="sectionClass">
                                        <div class="mb-4 flex items-center gap-2">
                                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-100 text-sky-600"
                                                ><Contact class="h-4 w-4"
                                            /></span>
                                            <div>
                                                <h3 class="text-sm font-bold text-slate-800">Contacts</h3>
                                                <p class="text-[11px] text-slate-400">
                                                    Canaux de contact utilisés pour l'exploitation et la connexion.
                                                </p>
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                            <div>
                                                <label :class="labelClass">Email professionnel <span class="text-rose-500">*</span></label>
                                                <input v-model="form.email" type="email" :class="inputClass" placeholder="email@exemple.com" />
                                            </div>
                                            <div>
                                                <label :class="labelClass">Téléphone portable</label>
                                                <input
                                                    v-model="form.telephone_portable"
                                                    type="tel"
                                                    :class="inputClass"
                                                    placeholder="Ex: +237 6XX XXX XXX"
                                                />
                                            </div>
                                            <div>
                                                <label :class="labelClass">Téléphone fixe</label>
                                                <input v-model="form.telephone" type="tel" :class="inputClass" placeholder="Numéro fixe" />
                                            </div>
                                        </div>
                                    </div>

                                    <div :class="sectionClass">
                                        <div class="mb-4 flex items-center gap-2">
                                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-600"
                                                ><Briefcase class="h-4 w-4"
                                            /></span>
                                            <div>
                                                <h3 class="text-sm font-bold text-slate-800">Situation professionnelle</h3>
                                                <p class="text-[11px] text-slate-400">Poste, rattachement hiérarchique et statut.</p>
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                                            <div>
                                                <label :class="labelClass">Poste</label>
                                                <input v-model="form.poste" type="text" :class="inputClass" placeholder="Ex: Commercial terrain" />
                                            </div>
                                            <div>
                                                <label :class="labelClass">Département</label>
                                                <input v-model="form.departement" type="text" :class="inputClass" placeholder="Ex: Vente" />
                                            </div>
                                            <div>
                                                <label :class="labelClass">Superviseur</label>
                                                <input v-model="form.superviseur" type="text" :class="inputClass" placeholder="Nom du responsable" />
                                            </div>
                                            <div>
                                                <label :class="labelClass">Date d'embauche</label>
                                                <input v-model="form.date_embauche" type="date" :class="inputClass" />
                                            </div>
                                            <div>
                                                <label :class="labelClass">Statut</label>
                                                <select v-model="form.statut" :class="inputClass">
                                                    <option v-for="option in statutOptions" :key="option.value" :value="option.value">
                                                        {{ option.label }}
                                                    </option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Volet Coordonnées -->
                        <div v-show="activeFormTab === 'coordonnees'" class="space-y-5">
                            <div :class="sectionClass">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-600"
                                        ><MapPin class="h-4 w-4"
                                    /></span>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-800">Coordonnées & rattachement</h3>
                                        <p class="text-[11px] text-slate-400">
                                            Adresse du commercial et agences de rattachement pour le suivi terrain.
                                        </p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
                                    <div class="xl:col-span-2">
                                        <label :class="labelClass">Adresse complète</label>
                                        <textarea
                                            v-model="form.adresse"
                                            rows="3"
                                            :class="inputClass"
                                            placeholder="Quartier, rue, repère..."
                                        ></textarea>
                                    </div>
                                    <div class="space-y-4">
                                        <div>
                                            <label :class="labelClass">Pays</label>
                                            <input v-model="form.pays" type="text" :class="inputClass" placeholder="Pays" />
                                        </div>
                                        <div>
                                            <label :class="labelClass">Ville</label>
                                            <input v-model="form.ville" type="text" :class="inputClass" placeholder="Ville" />
                                        </div>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Zone géographique</label>
                                        <input
                                            v-model="form.zone_geographique"
                                            type="text"
                                            :class="inputClass"
                                            placeholder="Ex: Douala, Littoral, Zone Nord..."
                                        />
                                        <p class="mt-1 text-[11px] text-slate-400">Zone commerciale couverte par le commercial.</p>
                                    </div>
                                    <div class="xl:col-span-2">
                                        <label :class="labelClass">Agence de rattachement</label>
                                        <select v-model="form.agence_id" :class="inputClass">
                                            <option value="">Aucune agence rattachée</option>
                                            <option v-for="agence in agences" :key="agence.uuid || agence.id" :value="agence.id">
                                                {{ agence.libelle || agence.nom || agence.identifiant || `Agence #${agence.id}` }}
                                            </option>
                                        </select>
                                        <p class="mt-1 text-[11px] text-slate-400">
                                            {{
                                                chargementAgences
                                                    ? 'Chargement des agences...'
                                                    : "L'agence sélectionnée sera utilisée pour le rattachement opérationnel du commercial."
                                            }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
                                <div :class="sectionClass">
                                    <div class="mb-4 flex items-center gap-2">
                                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-rose-100 text-rose-600"
                                            ><Phone class="h-4 w-4"
                                        /></span>
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-800">Contact d'urgence</h3>
                                            <p class="text-[11px] text-slate-400">Personne à joindre en cas de besoin.</p>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div class="sm:col-span-2">
                                            <label :class="labelClass">Nom du contact</label>
                                            <input v-model="form.contact_urgence_nom" type="text" :class="inputClass" placeholder="Nom complet" />
                                        </div>
                                        <div>
                                            <label :class="labelClass">Téléphone</label>
                                            <input v-model="form.contact_urgence_telephone" type="tel" :class="inputClass" placeholder="Téléphone" />
                                        </div>
                                        <div>
                                            <label :class="labelClass">Lien / relation</label>
                                            <input
                                                v-model="form.contact_urgence_relation"
                                                type="text"
                                                :class="inputClass"
                                                placeholder="Ex: Conjoint, parent..."
                                            />
                                        </div>
                                    </div>
                                </div>

                                <div :class="sectionClass">
                                    <div class="mb-4 flex items-center gap-2">
                                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-600"
                                            ><IdCard class="h-4 w-4"
                                        /></span>
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-800">Informations administratives</h3>
                                            <p class="text-[11px] text-slate-400">Éléments utiles au dossier RH du commercial.</p>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <label :class="labelClass">Numéro de compte bancaire</label>
                                            <input v-model="form.numero_compte" type="text" :class="inputClass" placeholder="Numéro de compte" />
                                        </div>
                                        <div>
                                            <label :class="labelClass">Banque</label>
                                            <input v-model="form.banque" type="text" :class="inputClass" placeholder="Nom de la banque" />
                                        </div>
                                        <div>
                                            <label :class="labelClass">Code banque / agence</label>
                                            <input v-model="form.code_banque" type="text" :class="inputClass" placeholder="Code banque" />
                                        </div>
                                        <div>
                                            <label :class="labelClass">Permis de conduire</label>
                                            <input v-model="form.permis_conduire" type="text" :class="inputClass" placeholder="Catégorie / numéro" />
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label
                                                class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-3"
                                            >
                                                <input
                                                    v-model="form.vehicule_personnel"
                                                    type="checkbox"
                                                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                                />
                                                <span>
                                                    <span class="block text-xs font-semibold text-slate-700">Dispose d'un véhicule personnel</span>
                                                    <span class="block text-[11px] text-slate-400"
                                                        >Utile pour la planification des tournées et missions.</span
                                                    >
                                                </span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Volet Réalisation -->
                        <div v-show="activeFormTab === 'realisation'" class="space-y-5">
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                                <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4">
                                    <p class="text-[11px] font-semibold tracking-wide text-emerald-700 uppercase">Commission de base</p>
                                    <p class="mt-2 text-2xl font-bold text-emerald-700">{{ displayNumber(form.commission_base || 0) }}%</p>
                                    <p class="mt-1 text-[11px] text-emerald-700/70">Appliquée sur les ventes éligibles.</p>
                                </div>
                                <div class="rounded-2xl border border-sky-200 bg-sky-50/70 p-4">
                                    <p class="text-[11px] font-semibold tracking-wide text-sky-700 uppercase">Commission supplémentaire</p>
                                    <p class="mt-2 text-2xl font-bold text-sky-700">{{ displayNumber(form.commission_supplementaire || 0) }}%</p>
                                    <p class="mt-1 text-[11px] text-sky-700/70">Prime ou bonus selon performance.</p>
                                </div>
                                <div class="rounded-2xl border border-violet-200 bg-violet-50/70 p-4">
                                    <p class="text-[11px] font-semibold tracking-wide text-violet-700 uppercase">Objectif mensuel</p>
                                    <p class="mt-2 text-xl font-bold text-violet-700">{{ formatMontant(form.objectif_mensuel || 0) }}</p>
                                    <p class="mt-1 text-[11px] text-violet-700/70">Cible à atteindre sur le mois.</p>
                                </div>
                                <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4">
                                    <p class="text-[11px] font-semibold tracking-wide text-amber-700 uppercase">Objectif annuel</p>
                                    <p class="mt-2 text-xl font-bold text-amber-700">{{ formatMontant(form.objectif_annuel || 0) }}</p>
                                    <p class="mt-1 text-[11px] text-amber-700/70">Projection annuelle de vente.</p>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/40 p-5">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600"
                                        ><Percent class="h-4 w-4"
                                    /></span>
                                    <div>
                                        <h3 class="text-sm font-bold text-emerald-950">Commissions & objectifs</h3>
                                        <p class="text-[11px] text-emerald-700/70">
                                            Définissez les règles de rémunération variable et les objectifs commerciaux.
                                        </p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-emerald-900">Commission de base (%)</label>
                                        <input
                                            v-model="form.commission_base"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="100"
                                            :class="[inputClass, 'border-emerald-200 focus:border-emerald-400 focus:ring-emerald-100']"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-emerald-900">Commission supplémentaire (%)</label>
                                        <input
                                            v-model="form.commission_supplementaire"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="100"
                                            :class="[inputClass, 'border-emerald-200 focus:border-emerald-400 focus:ring-emerald-100']"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-emerald-900">Objectif mensuel (FCFA)</label>
                                        <input
                                            v-model="form.objectif_mensuel"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :class="[inputClass, 'border-emerald-200 focus:border-emerald-400 focus:ring-emerald-100']"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-xs font-semibold text-emerald-900">Objectif annuel (FCFA)</label>
                                        <input
                                            v-model="form.objectif_annuel"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :class="[inputClass, 'border-emerald-200 focus:border-emerald-400 focus:ring-emerald-100']"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div v-if="formMode === 'edition'">
                                        <label class="mb-1.5 block text-xs font-semibold text-emerald-900">Chiffre d'affaires actuel (FCFA)</label>
                                        <input
                                            v-model="form.chiffre_affaires_actuel"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :class="[inputClass, 'border-emerald-200 focus:border-emerald-400 focus:ring-emerald-100']"
                                            placeholder="0"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div :class="sectionClass">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-orange-100 text-orange-600"
                                        ><NotebookPen class="h-4 w-4"
                                    /></span>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-800">Notes & compétences</h3>
                                        <p class="text-[11px] text-slate-400">Informations utiles pour le pilotage commercial.</p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
                                    <div>
                                        <label :class="labelClass">Compétences / spécialités</label>
                                        <textarea
                                            v-model="form.competences"
                                            rows="4"
                                            :class="inputClass"
                                            placeholder="Prospection, négociation, grands comptes..."
                                        ></textarea>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Langues parlées</label>
                                        <textarea
                                            v-model="form.langues_parlees"
                                            rows="4"
                                            :class="inputClass"
                                            placeholder="Français, Anglais..."
                                        ></textarea>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Notes internes</label>
                                        <textarea
                                            v-model="form.notes"
                                            rows="4"
                                            :class="inputClass"
                                            placeholder="Observations, disponibilités, remarques..."
                                        ></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Volet Paramètres -->
                        <div v-show="activeFormTab === 'parametre'" class="space-y-5">
                            <div class="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)]">
                                <div :class="sectionClass">
                                    <div class="mb-4 flex items-center gap-2">
                                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-200 text-slate-700"
                                            ><KeyRound class="h-4 w-4"
                                        /></span>
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-800">Identifiants de connexion</h3>
                                            <p class="text-[11px] text-slate-400">Paramètres du compte utilisateur lié à ce commercial.</p>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                        <div class="md:col-span-2">
                                            <label :class="labelClass">Email de connexion</label>
                                            <input
                                                :value="form.email"
                                                type="email"
                                                readonly
                                                :class="[inputClass, 'cursor-not-allowed bg-slate-50 text-slate-600']"
                                                placeholder="Renseigné dans l'onglet Identification"
                                            />
                                            <p class="mt-1 text-[11px] text-slate-400">
                                                L'email de connexion est synchronisé avec l'email professionnel du commercial.
                                            </p>
                                        </div>
                                        <div>
                                            <label :class="labelClass">Nouveau mot de passe</label>
                                            <div class="relative">
                                                <input
                                                    v-model="form.mot_de_passe"
                                                    :type="afficherMotDePasse ? 'text' : 'password'"
                                                    :class="[inputClass, 'pr-20']"
                                                    placeholder="Laisser vide pour ne pas modifier"
                                                    autocomplete="new-password"
                                                />
                                                <button
                                                    type="button"
                                                    class="absolute top-1/2 right-2 -translate-y-1/2 rounded-lg px-2 py-1 text-[11px] font-semibold text-slate-500 hover:bg-slate-100 hover:text-slate-700"
                                                    @click="afficherMotDePasse = !afficherMotDePasse"
                                                >
                                                    {{ afficherMotDePasse ? 'Masquer' : 'Afficher' }}
                                                </button>
                                            </div>
                                        </div>
                                        <div>
                                            <label :class="labelClass">Confirmer le mot de passe</label>
                                            <input
                                                v-model="form.mot_de_passe_confirmation"
                                                :type="afficherMotDePasse ? 'text' : 'password'"
                                                :class="inputClass"
                                                placeholder="Confirmer le nouveau mot de passe"
                                                autocomplete="new-password"
                                            />
                                        </div>
                                    </div>

                                    <div class="mt-4 rounded-xl border border-indigo-100 bg-indigo-50/70 px-4 py-3 text-xs text-indigo-800">
                                        <p class="font-semibold">Comment ça fonctionne</p>
                                        <p class="mt-1 leading-relaxed">
                                            {{
                                                formMode === 'add'
                                                    ? "À l'enregistrement, un compte utilisateur est créé automatiquement pour ce commercial. Vous pouvez définir un mot de passe initial ici, sinon le système en générera un."
                                                    : 'Laissez les champs mot de passe vides pour conserver les identifiants actuels. Renseignez un nouveau mot de passe uniquement si vous souhaitez le modifier.'
                                            }}
                                        </p>
                                    </div>
                                </div>

                                <div class="space-y-5">
                                    <div class="rounded-2xl border border-slate-200 bg-white p-5">
                                        <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">État du compte</p>
                                        <div class="mt-3 flex items-center gap-3">
                                            <span
                                                class="flex h-10 w-10 items-center justify-center rounded-xl"
                                                :class="formMode === 'edition' ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500'"
                                            >
                                                <CircleCheck class="h-5 w-5" />
                                            </span>
                                            <div>
                                                <p class="text-sm font-semibold text-slate-800">
                                                    {{ formMode === 'edition' ? 'Compte commercial lié' : 'Compte à créer' }}
                                                </p>
                                                <p class="text-xs text-slate-500">
                                                    {{
                                                        formMode === 'edition'
                                                            ? 'Le compte sera synchronisé lors de la mise à jour.'
                                                            : 'Le compte sera créé automatiquement après enregistrement.'
                                                    }}
                                                </p>
                                            </div>
                                        </div>
                                        <div class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-xs">
                                            <div class="flex items-center justify-between gap-3">
                                                <span class="text-slate-500">Rôle</span>
                                                <span class="font-semibold text-slate-700">Commercial</span>
                                            </div>
                                            <div class="flex items-center justify-between gap-3">
                                                <span class="text-slate-500">Identifiant</span>
                                                <span class="font-mono font-semibold text-slate-700">{{ form.email || '—' }}</span>
                                            </div>
                                            <div class="flex items-center justify-between gap-3">
                                                <span class="text-slate-500">Accès</span>
                                                <span
                                                    class="font-semibold"
                                                    :class="form.statut === 'actif' ? 'text-emerald-600' : 'text-amber-600'"
                                                    >{{ form.statut === 'actif' ? 'Actif' : 'Selon statut' }}</span
                                                >
                                            </div>
                                        </div>
                                        <button
                                            v-if="formMode === 'edition' && selectedCommercial"
                                            type="button"
                                            class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs font-semibold text-amber-700 transition hover:bg-amber-100"
                                            @click="ouvrirModalMotDePasse(selectedCommercial)"
                                        >
                                            <KeyRound class="h-4 w-4" />
                                            Ouvrir le gestionnaire de mot de passe
                                        </button>
                                    </div>

                                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5">
                                        <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Conseils sécurité</p>
                                        <ul class="mt-3 space-y-2 text-xs text-slate-600">
                                            <li class="flex gap-2">
                                                <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-indigo-500"></span>Utilisez un mot de passe
                                                d'au moins 6 caractères.
                                            </li>
                                            <li class="flex gap-2">
                                                <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-indigo-500"></span>Changez le mot de passe lors
                                                du départ ou changement de poste.
                                            </li>
                                            <li class="flex gap-2">
                                                <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-indigo-500"></span>Désactivez le statut du
                                                commercial pour bloquer son usage métier.
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-[11px] text-slate-400">
                                <span class="font-semibold text-rose-500">*</span> Champs obligatoires. Les modifications sont enregistrées dans la
                                fiche commercial.
                            </p>
                            <div class="flex flex-col-reverse gap-3 sm:flex-row">
                                <button
                                    type="button"
                                    @click="fermerModal"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                                >
                                    <X class="h-4 w-4" />
                                    Annuler
                                </button>
                                <button
                                    type="submit"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-700"
                                >
                                    <Save class="h-4 w-4" />
                                    {{ formMode === 'add' ? 'Enregistrer le commercial' : 'Mettre à jour la fiche' }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal pour le rapport de performance -->
        <div v-if="showPerformanceModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="max-h-[92vh] w-full max-w-6xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                <div class="sticky top-0 z-10 flex items-center justify-between bg-gradient-to-r from-violet-600 to-indigo-600 px-6 py-5 text-white">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15">
                            <ChartNoAxesCombined class="h-5 w-5" />
                        </span>
                        <div>
                            <h2 class="text-lg font-bold">Rapport de performance</h2>
                            <p class="text-xs text-violet-100">Synthèse des ventes et commissions</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="fermerPerformanceModal"
                        class="flex h-9 w-9 items-center justify-center rounded-xl text-white/80 transition hover:bg-white/15 hover:text-white"
                        aria-label="Fermer"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <div v-if="performanceData" class="space-y-5 p-6">
                    <!-- Identité du commercial -->
                    <div class="flex flex-wrap items-center gap-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                        <span
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-100 to-violet-100 text-sm font-bold text-indigo-600"
                        >
                            {{ initiales(performanceData.commercial) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold text-slate-900">{{ nomCommercial(performanceData.commercial) }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                Code {{ performanceData.commercial.code || '—' }}
                                <span v-if="performanceData.commercial.poste"> · {{ performanceData.commercial.poste }}</span>
                                <span v-if="performanceData.commercial.zone_geographique"> · {{ performanceData.commercial.zone_geographique }}</span>
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-[11px] text-slate-400">Période analysée</p>
                            <p class="text-xs font-semibold text-slate-600">
                                {{ performanceData.periode.debut }} → {{ performanceData.periode.fin }}
                            </p>
                            <span
                                v-if="performanceData.palier"
                                class="mt-1 inline-block rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                :class="
                                    performanceData.palier.code === 'sans_objectif' ? 'bg-slate-100 text-slate-500' : 'bg-indigo-100 text-indigo-700'
                                "
                            >
                                {{ performanceData.palier.label }}
                            </span>
                        </div>
                    </div>

                    <!-- Synthèse des ventes -->
                    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                        <div class="rounded-2xl border border-sky-100 bg-sky-50/70 p-4">
                            <p class="text-xs font-semibold text-sky-700">Ventes</p>
                            <p class="mt-2 text-2xl font-bold text-sky-700">{{ performanceData.statistiques.total_ventes }}</p>
                        </div>
                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-4">
                            <p class="text-xs font-semibold text-emerald-700">CA total</p>
                            <p class="mt-2 text-2xl font-bold text-emerald-700">
                                {{ formatMontant(performanceData.statistiques.total_ca) }}
                            </p>
                        </div>
                        <div class="rounded-2xl border border-violet-100 bg-violet-50/70 p-4">
                            <p class="text-xs font-semibold text-violet-700">Réalisation</p>
                            <p class="mt-2 text-2xl font-bold text-violet-700">
                                <template v-if="performanceData.statistiques.objectif_defini">
                                    {{ trimDecimalZeros(Number(performanceData.statistiques.realisation_objectif).toFixed(1)) }}%
                                </template>
                                <template v-else>—</template>
                            </p>
                            <p v-if="!performanceData.statistiques.objectif_defini" class="mt-1 text-[10px] text-violet-500">Objectif non défini</p>
                        </div>
                        <div class="rounded-2xl border border-teal-100 bg-teal-50/70 p-4">
                            <p class="text-xs font-semibold text-teal-700">Factures soldées</p>
                            <p class="mt-2 text-2xl font-bold text-teal-700">
                                {{ performanceData.statistiques.factures_soldees }}
                                <span class="text-sm font-medium text-teal-600"> / {{ performanceData.statistiques.total_ventes }} </span>
                            </p>
                        </div>
                    </div>

                    <!-- Encaissements, avances et créances -->
                    <div class="rounded-2xl border border-slate-200 bg-white p-5">
                        <h3 class="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800">
                            <Banknote class="h-4 w-4 text-emerald-500" />
                            Suivi financier des factures
                        </h3>
                        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                            <div>
                                <p class="text-xs text-slate-500">Avance</p>
                                <p class="mt-1 text-lg font-bold text-sky-600">
                                    {{ formatMontant(performanceData.statistiques.avance) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Acompte</p>
                                <p class="mt-1 text-lg font-bold text-teal-600">
                                    {{ formatMontant(performanceData.statistiques.acompte) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Total encaissé</p>
                                <p class="mt-1 text-lg font-bold text-emerald-600">
                                    {{ formatMontant(performanceData.statistiques.encaisse) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">En créance</p>
                                <p class="mt-1 text-lg font-bold text-rose-600">
                                    {{ formatMontant(performanceData.statistiques.en_creance) }}
                                </p>
                            </div>
                        </div>
                        <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-[11px] leading-relaxed text-slate-500">
                            La commission est calculée sur le CA TTC facturé. Les encaissements, avances et créances sont affichés à titre informatif
                            et ne modifient pas l'assiette.
                        </p>
                    </div>

                    <!-- Détail des commissions -->
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-5">
                        <h3 class="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800">
                            <Wallet class="h-4 w-4 text-indigo-500" />
                            Détail des commissions
                        </h3>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div>
                                <p class="text-xs text-slate-500">Commission de base ({{ displayNumber(performanceData.commissions.taux_base) }}%)</p>
                                <p class="mt-1 text-lg font-bold text-sky-600">
                                    {{ formatMontant(performanceData.commissions.base) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">
                                    Commission supplémentaire ({{ displayNumber(performanceData.commissions.taux_supplementaire) }}%)
                                </p>
                                <p class="mt-1 text-lg font-bold text-emerald-600">
                                    {{ formatMontant(performanceData.commissions.supplementaire) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Commission totale</p>
                                <p class="mt-1 text-lg font-bold text-violet-600">
                                    {{ formatMontant(performanceData.commissions.totale) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Factures prises en compte -->
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                            <h3 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                                <FileText class="h-4 w-4 text-indigo-500" />
                                Factures prises en compte
                            </h3>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                {{ performanceData.factures?.length || 0 }}
                            </span>
                        </div>
                        <div v-if="performanceData.factures?.length" class="overflow-x-auto">
                            <table class="w-full min-w-[820px] text-left text-xs">
                                <thead
                                    class="border-b border-slate-100 bg-slate-50/70 text-[10px] font-semibold tracking-wider text-slate-500 uppercase"
                                >
                                    <tr>
                                        <th class="px-4 py-2.5">Référence</th>
                                        <th class="px-4 py-2.5">Date</th>
                                        <th class="px-4 py-2.5">Client</th>
                                        <th class="px-4 py-2.5">Source</th>
                                        <th class="px-4 py-2.5 text-right">CA TTC</th>
                                        <th class="px-4 py-2.5 text-right">Avance</th>
                                        <th class="px-4 py-2.5 text-right">Encaissé</th>
                                        <th class="px-4 py-2.5 text-right">Créance</th>
                                        <th class="px-4 py-2.5 text-center">Statut</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="facture in performanceData.factures" :key="`${facture.source}-${facture.id}`">
                                        <td class="px-4 py-2.5 font-mono font-semibold text-slate-700">{{ facture.reference || '—' }}</td>
                                        <td class="px-4 py-2.5 text-slate-500">{{ facture.date_facture || '—' }}</td>
                                        <td class="px-4 py-2.5 text-slate-600">{{ facture.client }}</td>
                                        <td class="px-4 py-2.5 text-slate-500">{{ facture.source_label }}</td>
                                        <td class="px-4 py-2.5 text-right font-semibold text-slate-700">{{ formatMontant(facture.total_ttc) }}</td>
                                        <td class="px-4 py-2.5 text-right text-sky-600">{{ formatMontant(facture.avance) }}</td>
                                        <td class="px-4 py-2.5 text-right text-emerald-600">{{ formatMontant(facture.encaisse) }}</td>
                                        <td class="px-4 py-2.5 text-right text-rose-600">{{ formatMontant(facture.en_creance) }}</td>
                                        <td class="px-4 py-2.5 text-center">
                                            <span
                                                class="rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                                :class="facture.est_soldee ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                                            >
                                                {{ facture.est_soldee ? 'Soldée' : 'En cours' }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div v-else class="px-5 py-10 text-center text-xs text-slate-400">Aucune facture validée sur cette période.</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal pour les commissions -->
        <div v-if="showCommissionsModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                <div class="sticky top-0 z-10 flex items-center justify-between bg-gradient-to-r from-emerald-600 to-indigo-600 px-6 py-5 text-white">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15">
                            <Wallet class="h-5 w-5" />
                        </span>
                        <div>
                            <h2 class="text-lg font-bold">Calcul des commissions</h2>
                            <p class="text-xs text-emerald-100">Période et détails du calcul</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="fermerCommissionsModal"
                        class="flex h-9 w-9 items-center justify-center rounded-xl text-white/80 transition hover:bg-white/15 hover:text-white"
                        aria-label="Fermer"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <div v-if="commissionsData" class="space-y-5 p-6">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-4">
                            <p class="text-xs font-semibold text-emerald-700">Période</p>
                            <p class="mt-2 text-lg font-bold text-emerald-700">
                                {{ commissionsData.periode.debut }} - {{ commissionsData.periode.fin }}
                            </p>
                        </div>
                        <div class="rounded-2xl border border-sky-100 bg-sky-50/70 p-4">
                            <p class="text-xs font-semibold text-sky-700">CA total</p>
                            <p class="mt-2 text-lg font-bold text-sky-700">
                                {{ formatMontant(commissionsData.commissions.ca_total) }}
                            </p>
                        </div>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-5">
                        <h3 class="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800">
                            <Banknote class="h-4 w-4 text-emerald-500" />
                            Détail des commissions
                        </h3>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div>
                                <p class="text-xs text-slate-500">Commission de base ({{ displayNumber(commissionsData.commissions.taux_base) }}%)</p>
                                <p class="mt-1 text-lg font-bold text-sky-600">
                                    {{ formatMontant(commissionsData.commissions.commission_base) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">
                                    Commission supplémentaire (
                                    {{ displayNumber(commissionsData.commissions.taux_supplementaire) }}%)
                                </p>
                                <p class="mt-1 text-lg font-bold text-emerald-600">
                                    {{ formatMontant(commissionsData.commissions.commission_supplementaire) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Commission totale</p>
                                <p class="mt-1 text-lg font-bold text-violet-600">
                                    {{ formatMontant(commissionsData.commissions.commission_totale) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de réinitialisation de mot de passe -->
        <PasswordResetModal
            :show="showPasswordModal"
            :user="currentUserForPassword"
            user-type="commercial"
            @close="showPasswordModal = false"
            @success="handlePasswordSuccess"
        />
    </div>
</template>

<!-- eslint-disable vue/block-lang -->
<script setup>
import axiosInstance from '@/lib/axios';
import { displayNumber, trimDecimalZeros } from '@/lib/numberDisplay';
import { getDownloadUrl } from '@/utils/url';
import {
    ArrowDown,
    ArrowUp,
    ArrowUpDown,
    Banknote,
    Briefcase,
    CalendarDays,
    ChartNoAxesCombined,
    CircleAlert,
    CircleCheck,
    Contact,
    EllipsisVertical,
    Eye,
    FileText,
    IdCard,
    Inbox,
    KeyRound,
    Mail,
    MapPin,
    NotebookPen,
    Pencil,
    Percent,
    Phone,
    Plus,
    Power,
    RotateCcw,
    Save,
    Search,
    Trash2,
    TrendingUp,
    Trophy,
    UserRound,
    UsersRound,
    Wallet,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import PasswordResetModal from '../shared/PasswordResetModal.vue';

const commerciaux = ref([]);
const showModal = ref(false);
const selectedCommercial = ref(null);
const formMode = ref('add');
const isLoading = ref(false);

// Modals
const showPerformanceModal = ref(false);
const showCommissionsModal = ref(false);
const performanceData = ref(null);
const commissionsData = ref(null);

// Gestion des mots de passe
const showPasswordModal = ref(false);
const currentUserForPassword = ref(null);
const formErrors = ref([]);

// Recherche, filtres et tri
const filtres = reactive({
    recherche: '',
    statut: '',
    periode: 'mois',
    date_debut: '',
    date_fin: '',
    palier: '',
    tri: 'realisation',
});
const tri = ref({ colonne: 'realisation', direction: 'desc' });
const performanceMeta = ref({ total: 0, periode: null });

const statutOptions = [
    { value: 'actif', label: 'Actif' },
    { value: 'inactif', label: 'Inactif' },
    { value: 'en_conge', label: 'En congé' },
    { value: 'licencie', label: 'Licencié' },
];

const palierOptions = [
    { value: 'sans_objectif', label: 'Objectif non défini' },
    { value: 'objectif_atteint', label: 'Objectif atteint (100 %+)' },
    { value: 'proche_objectif', label: '80 % et plus' },
    { value: 'intermediaire', label: '50 à 79 %' },
    { value: 'faible', label: 'Moins de 50 %' },
];

const triPerformanceOptions = [
    { value: 'realisation', label: 'réalisation' },
    { value: 'ca_total', label: 'CA facturé' },
    { value: 'commission_totale', label: 'commission' },
    { value: 'total_ventes', label: 'nombre de ventes' },
    { value: 'factures_soldees', label: 'factures soldées' },
    { value: 'nom', label: 'nom' },
];

const exportFormats = [
    { code: 'pdf', label: 'PDF' },
    { code: 'csv', label: 'CSV' },
    { code: 'txt', label: 'TXT' },
];

const inputClass =
    'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100';
const labelClass = 'mb-1.5 block text-xs font-semibold text-slate-600';
const sectionClass = 'rounded-2xl border border-slate-200/80 bg-slate-50/50 p-5';

// Menu d'actions de ligne
const openActionsMenuId = ref(null);
const actionsMenuPosition = ref({ top: 0, left: 0 });

const commercialActionsOuvert = computed(() => {
    if (openActionsMenuId.value === null) {
        return null;
    }

    return commerciaux.value.find((commercial) => String(commercial?.id) === String(openActionsMenuId.value)) || null;
});

// Formulaire
const activeFormTab = ref('identification');
const agences = ref([]);
const chargementAgences = ref(false);
const afficherMotDePasse = ref(false);

const voletsFormulaire = [
    { id: 'identification', label: 'Identification', description: 'Identité et contacts', icon: UserRound },
    { id: 'coordonnees', label: 'Coordonnées', description: 'Adresse et rattachement', icon: MapPin },
    { id: 'realisation', label: 'Réalisation', description: 'Commissions et objectifs', icon: TrendingUp },
    { id: 'parametre', label: 'Paramètres', description: 'Accès et connexion', icon: KeyRound },
];

const form = ref({
    code: '',
    nom: '',
    prenom: '',
    email: '',
    telephone: '',
    telephone_portable: '',
    matricule: '',
    date_embauche: '',
    statut: 'actif',
    poste: '',
    departement: '',
    superviseur: '',
    adresse: '',
    ville: '',
    pays: 'Cameroun',
    zone_geographique: '',
    agence_id: '',
    agence_uuid: '',
    commission_base: 0,
    commission_supplementaire: 0,
    objectif_mensuel: 0,
    objectif_annuel: 0,
    chiffre_affaires_actuel: 0,
    banque: '',
    numero_compte: '',
    code_banque: '',
    numero_cni: '',
    date_naissance: '',
    lieu_naissance: '',
    sexe: '',
    notes: '',
    competences: '',
    langues_parlees: '',
    vehicule_personnel: false,
    permis_conduire: '',
    contact_urgence_nom: '',
    contact_urgence_telephone: '',
    contact_urgence_relation: '',
    mot_de_passe: '',
    mot_de_passe_confirmation: '',
});

const nouveauFormulaire = () => ({
    code: '',
    nom: '',
    prenom: '',
    email: '',
    telephone: '',
    telephone_portable: '',
    matricule: '',
    date_embauche: '',
    statut: 'actif',
    poste: '',
    departement: '',
    superviseur: '',
    adresse: '',
    ville: '',
    pays: 'Cameroun',
    zone_geographique: '',
    agence_id: '',
    agence_uuid: '',
    commission_base: 0,
    commission_supplementaire: 0,
    objectif_mensuel: 0,
    objectif_annuel: 0,
    chiffre_affaires_actuel: 0,
    banque: '',
    numero_compte: '',
    code_banque: '',
    numero_cni: '',
    date_naissance: '',
    lieu_naissance: '',
    sexe: '',
    notes: '',
    competences: '',
    langues_parlees: '',
    vehicule_personnel: false,
    permis_conduire: '',
    contact_urgence_nom: '',
    contact_urgence_telephone: '',
    contact_urgence_relation: '',
    mot_de_passe: '',
    mot_de_passe_confirmation: '',
});

// Computed
const totalCA = computed(() => commerciaux.value.reduce((total, commercial) => total + (parseFloat(caCommercial(commercial)) || 0), 0));

const realisationGlobale = computed(() => {
    const avecObjectif = commerciaux.value.filter(aUnObjectif);
    if (avecObjectif.length === 0) {
        return null;
    }

    const totalObjectif = avecObjectif.reduce((total, commercial) => total + objectifCommercial(commercial), 0);
    if (totalObjectif <= 0) {
        return null;
    }

    const caAvecObjectif = avecObjectif.reduce((total, commercial) => total + caCommercial(commercial), 0);

    return Math.round((caAvecObjectif / totalObjectif) * 100);
});

const filtresActifs = computed(() => Boolean(filtres.recherche.trim() || filtres.statut || filtres.palier));

const commerciauxFiltres = computed(() => {
    const recherche = filtres.recherche.trim().toLocaleLowerCase('fr-FR');

    const correspondants = commerciaux.value.filter((commercial) => {
        if (filtres.statut && commercial.statut !== filtres.statut) {
            return false;
        }

        if (filtres.palier && commercial.performance?.palier !== filtres.palier) {
            return false;
        }

        if (!recherche) {
            return true;
        }

        return [
            commercial.nom_complet,
            commercial.nom,
            commercial.prenom,
            commercial.code,
            commercial.email,
            commercial.telephone,
            commercial.poste,
            commercial.zone_geographique,
        ].some((valeur) =>
            String(valeur ?? '')
                .toLocaleLowerCase('fr-FR')
                .includes(recherche),
        );
    });

    const { colonne, direction } = tri.value;
    const multiplicateur = direction === 'asc' ? 1 : -1;
    const colonnesPerformance = ['commission_totale', 'total_ventes', 'factures_soldees', 'ca_total', 'commission_base'];

    return [...correspondants].sort((a, b) => {
        if (colonne === 'realisation_mensuelle' || colonne === 'realisation') {
            return (realisationCommercial(a) - realisationCommercial(b)) * multiplicateur;
        }

        if (colonne === 'ca_total') {
            return (caCommercial(a) - caCommercial(b)) * multiplicateur;
        }

        if (colonnesPerformance.includes(colonne)) {
            return ((parseFloat(a.performance?.[colonne]) || 0) - (parseFloat(b.performance?.[colonne]) || 0)) * multiplicateur;
        }

        const valeurA = String(a[colonne] ?? '').toLocaleLowerCase('fr-FR');
        const valeurB = String(b[colonne] ?? '').toLocaleLowerCase('fr-FR');
        return valeurA.localeCompare(valeurB, 'fr-FR') * multiplicateur;
    });
});

const kpis = computed(() => [
    {
        label: 'Total Commerciaux',
        valeur: commerciaux.value.length,
        hint: 'Effectif enregistré',
        icon: UsersRound,
        tileClass: 'bg-indigo-50 text-indigo-600',
    },
    {
        label: 'Actifs',
        valeur: commerciaux.value.filter((commercial) => commercial.statut === 'actif').length,
        hint: 'En service',
        icon: CircleCheck,
        tileClass: 'bg-emerald-50 text-emerald-600',
    },
    {
        label: 'En congé',
        valeur: commerciaux.value.filter((commercial) => commercial.statut === 'en_conge').length,
        hint: 'Absents temporairement',
        icon: CalendarDays,
        tileClass: 'bg-amber-50 text-amber-600',
    },
    {
        label: 'CA Total',
        valeur: formatMontant(totalCA.value),
        hint: "Chiffre d'affaires cumulé",
        icon: Wallet,
        tileClass: 'bg-sky-50 text-sky-600',
    },
    {
        label: 'Réalisation',
        valeur: realisationGlobale.value === null ? '—' : `${realisationGlobale.value}%`,
        hint: realisationGlobale.value === null ? 'Définissez un objectif mensuel' : 'Objectif mensuel atteint',
        icon: TrendingUp,
        tileClass: 'bg-violet-50 text-violet-600',
    },
]);

// Fonctions utilitaires
const formatMontant = (montant) => {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XAF',
        minimumFractionDigits: 0,
    }).format(montant || 0);
};

const realisationCommercial = (commercial) => parseFloat(commercial?.performance?.realisation ?? commercial?.realisation_mensuelle) || 0;

const caCommercial = (commercial) => parseFloat(commercial?.performance?.ca_total ?? commercial?.chiffre_affaires_actuel) || 0;

const objectifCommercial = (commercial) => parseFloat(commercial?.performance?.objectif ?? commercial?.objectif_mensuel) || 0;

const aUnObjectif = (commercial) => {
    if (commercial?.performance) {
        return commercial.performance.objectif_defini === true;
    }

    return objectifCommercial(commercial) > 0;
};

const nomCommercial = (commercial) => {
    if (!commercial) {
        return '—';
    }

    return commercial.nom_complet || `${commercial.nom || ''} ${commercial.prenom || ''}`.trim() || '—';
};

const initiales = (commercial) => {
    return nomCommercial(commercial)
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((mot) => mot.charAt(0).toUpperCase())
        .join('');
};

const statutLabel = (statut) => {
    return statutOptions.find((option) => option.value === statut)?.label || statut || '—';
};

const getStatutBadgeClass = (statut) => {
    const classes = {
        actif: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/70',
        inactif: 'bg-slate-100 text-slate-600 ring-1 ring-slate-200',
        en_conge: 'bg-amber-50 text-amber-700 ring-1 ring-amber-200/70',
        licencie: 'bg-rose-50 text-rose-700 ring-1 ring-rose-200/70',
    };
    return classes[statut] || 'bg-slate-100 text-slate-600 ring-1 ring-slate-200';
};

const getPerformanceBarClass = (realisation) => {
    const valeur = parseFloat(realisation) || 0;
    if (valeur >= 80) {
        return 'bg-emerald-500';
    }
    if (valeur >= 50) {
        return 'bg-amber-500';
    }
    return 'bg-rose-500';
};

const getPerformanceTextClass = (realisation) => {
    const valeur = parseFloat(realisation) || 0;
    if (valeur >= 80) {
        return 'text-emerald-600';
    }
    if (valeur >= 50) {
        return 'text-amber-600';
    }
    return 'text-rose-600';
};

function trierPar(colonne) {
    if (tri.value.colonne === colonne) {
        tri.value.direction = tri.value.direction === 'asc' ? 'desc' : 'asc';
        return;
    }

    tri.value = { colonne, direction: 'asc' };
}

function iconTri(colonne) {
    if (tri.value.colonne !== colonne) {
        return ArrowUpDown;
    }
    return tri.value.direction === 'asc' ? ArrowUp : ArrowDown;
}

function reinitialiserFiltres() {
    filtres.recherche = '';
    filtres.statut = '';
    filtres.palier = '';
    filtres.periode = 'mois';
    filtres.date_debut = '';
    filtres.date_fin = '';
    filtres.tri = 'realisation';
    tri.value = { colonne: 'realisation', direction: 'desc' };
    chargerPerformances();
}

function toggleActionsMenu(id, event) {
    if (String(openActionsMenuId.value) === String(id)) {
        closeActionsMenu();
        return;
    }

    openActionsMenuId.value = id;
    const rect = event?.currentTarget?.getBoundingClientRect?.();

    if (!rect) {
        return;
    }

    const largeurMenu = 256;
    const marge = 8;
    const hauteurEstimee = 320;
    const left = Math.min(Math.max(marge, rect.right - largeurMenu), window.innerWidth - largeurMenu - marge);
    const top = rect.bottom + hauteurEstimee > window.innerHeight ? Math.max(marge, rect.top - hauteurEstimee - 6) : rect.bottom + 6;

    actionsMenuPosition.value = { top, left };
}

function closeActionsMenu() {
    openActionsMenuId.value = null;
}

// Paramètres de période partagés entre la liste et le rapport
const paramsPeriode = () => {
    const params = { periode: filtres.periode };

    if (filtres.periode === 'personnalise' && filtres.date_debut && filtres.date_fin) {
        params.date_debut = filtres.date_debut;
        params.date_fin = filtres.date_fin;
    }

    return params;
};

// Chargement des performances calculées à la volée
const chargerPerformances = async () => {
    if (filtres.periode === 'personnalise' && (!filtres.date_debut || !filtres.date_fin)) {
        return;
    }

    try {
        const response = await axiosInstance.get('/commerciaux/performances', {
            params: { ...paramsPeriode(), tri: filtres.tri, ordre: 'desc' },
        });
        const payload = response.data?.data ?? (Array.isArray(response.data) ? response.data : []);

        performanceMeta.value = {
            total: response.data?.total ?? payload.length,
            periode: response.data?.periode ?? null,
        };

        const parId = new Map(payload.map((ligne) => [String(ligne.id), ligne]));
        commerciaux.value = commerciaux.value.map((commercial) => ({
            ...commercial,
            performance: parId.get(String(commercial.id)) ?? null,
        }));
    } catch (error) {
        console.error('Erreur lors du chargement des performances:', error);
    }
};

// Chargement des commerciaux
const chargerAgences = async () => {
    if (chargementAgences.value || agences.value.length > 0) {
        return;
    }

    chargementAgences.value = true;
    try {
        const response = await axiosInstance.get('/agences');
        agences.value = Array.isArray(response.data) ? response.data : response.data?.data || [];
    } catch (error) {
        console.error('Erreur lors du chargement des agences:', error);
        agences.value = [];
    } finally {
        chargementAgences.value = false;
    }
};

const chargerCommerciaux = async () => {
    isLoading.value = true;
    try {
        const response = await axiosInstance.get('/commerciaux');
        if (response.data && Array.isArray(response.data)) {
            commerciaux.value = response.data;
        } else if (response.data && response.data.data && Array.isArray(response.data.data)) {
            commerciaux.value = response.data.data;
        } else {
            commerciaux.value = [];
        }

        await chargerPerformances();
    } catch (error) {
        console.error('Erreur lors du chargement des commerciaux:', error);
        commerciaux.value = [];
    } finally {
        isLoading.value = false;
    }
};

const ouvrirFormulaire = (mode, commercial = null) => {
    formMode.value = mode;
    selectedCommercial.value = commercial;
    activeFormTab.value = 'identification';
    afficherMotDePasse.value = false;
    formErrors.value = [];

    if (mode === 'edition' && commercial) {
        form.value = {
            ...nouveauFormulaire(),
            ...commercial,
            agence_id: commercial.agence_id ?? commercial.agence?.id ?? '',
            agence_uuid: commercial.agence_uuid ?? commercial.agence?.uuid ?? '',
            mot_de_passe: '',
            mot_de_passe_confirmation: '',
        };
        delete form.value.performance;
        delete form.value.user;
        delete form.value.agence;

        if (commercial.performance) {
            form.value.chiffre_affaires_actuel = commercial.performance.ca_total;
        }
    } else {
        form.value = nouveauFormulaire();
        genererCodeCommercial();
    }

    showModal.value = true;
    chargerAgences();
};

// Génération automatique du code commercial
const genererCodeCommercial = async () => {
    try {
        const response = await axiosInstance.post('/comptabilite/generer-code-commercial', {
            nom: form.value.nom || 'Commercial',
        });
        if (response.data.code) {
            form.value.code = response.data.code;
        }
    } catch (error) {
        console.error('Erreur lors de la génération du code commercial:', error);
    }
};

const fermerModal = () => {
    showModal.value = false;
    selectedCommercial.value = null;
    formErrors.value = [];
};

const validerFormulaire = () => {
    const erreurs = [];

    if (!form.value.nom || String(form.value.nom).trim() === '') {
        erreurs.push('Le nom du commercial est obligatoire.');
        activeFormTab.value = 'identification';
    }

    if (!form.value.email || String(form.value.email).trim() === '') {
        erreurs.push("L'email du commercial est obligatoire.");
        if (!erreurs.some((e) => e.includes('nom'))) activeFormTab.value = 'identification';
    } else {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(String(form.value.email))) {
            erreurs.push("L'email doit être au format valide (ex: email@exemple.com).");
            activeFormTab.value = 'identification';
        }
    }

    if (form.value.commission_base !== '' && (Number(form.value.commission_base) < 0 || Number(form.value.commission_base) > 100)) {
        erreurs.push('La commission de base doit être comprise entre 0 et 100 %.');
        activeFormTab.value = 'realisation';
    }

    if (
        form.value.commission_supplementaire !== '' &&
        (Number(form.value.commission_supplementaire) < 0 || Number(form.value.commission_supplementaire) > 100)
    ) {
        erreurs.push('La commission supplémentaire doit être comprise entre 0 et 100 %.');
        activeFormTab.value = 'realisation';
    }

    if (form.value.objectif_mensuel !== '' && Number(form.value.objectif_mensuel) < 0) {
        erreurs.push("L'objectif mensuel ne peut pas être négatif.");
        activeFormTab.value = 'realisation';
    }

    if (form.value.objectif_annuel !== '' && Number(form.value.objectif_annuel) < 0) {
        erreurs.push("L'objectif annuel ne peut pas être négatif.");
        activeFormTab.value = 'realisation';
    }

    if (form.value.mot_de_passe && String(form.value.mot_de_passe).length < 6) {
        erreurs.push('Le mot de passe doit contenir au moins 6 caractères.');
        activeFormTab.value = 'parametre';
    }

    if (form.value.mot_de_passe && form.value.mot_de_passe !== form.value.mot_de_passe_confirmation) {
        erreurs.push('La confirmation du mot de passe ne correspond pas.');
        activeFormTab.value = 'parametre';
    }

    return erreurs;
};

const enregistrer = async () => {
    try {
        const erreurs = validerFormulaire();
        formErrors.value = erreurs;
        if (erreurs.length > 0) {
            return;
        }

        const donnees = {
            ...form.value,
            commission_base: parseFloat(form.value.commission_base) || 0,
            commission_supplementaire: parseFloat(form.value.commission_supplementaire) || 0,
            objectif_mensuel: parseFloat(form.value.objectif_mensuel) || 0,
            objectif_annuel: parseFloat(form.value.objectif_annuel) || 0,
            chiffre_affaires_actuel: parseFloat(form.value.chiffre_affaires_actuel) || 0,
            vehicule_personnel: Boolean(form.value.vehicule_personnel),
        };

        if (!donnees.mot_de_passe) {
            delete donnees.mot_de_passe;
            delete donnees.mot_de_passe_confirmation;
        }

        if (formMode.value === 'add') {
            await axiosInstance.post('/commerciaux', donnees);
        } else if (formMode.value === 'edition') {
            await axiosInstance.put(`/commerciaux/${selectedCommercial.value.id}`, donnees);
        }

        fermerModal();
        await chargerCommerciaux();
    } catch (error) {
        console.error("Erreur lors de l'enregistrement:", error);
        const message = error.response?.data?.message || error.message || "Erreur lors de l'enregistrement.";
        formErrors.value = [message];
    }
};

// Suppression
const supprimerCommercial = async (id) => {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce commercial ?')) {
        try {
            await axiosInstance.delete(`/commerciaux/${id}`);
            chargerCommerciaux();
        } catch (error) {
            console.error('Erreur lors de la suppression:', error);
            alert('Erreur lors de la suppression du commercial.');
        }
    }
};

// Export
const exporter = (format) => {
    window.open(getDownloadUrl(`/export/commerciaux.${format}`), '_blank');
};

// Fonctionnalités avancées
const ouvrirRapportCommissions = async () => {
    try {
        await axiosInstance.get('/commissions/rapport');
        alert('Rapport de commissions généré avec succès!');
    } catch (error) {
        console.error('Erreur lors de la génération du rapport:', error);
        alert('Erreur lors de la génération du rapport de commissions.');
    }
};

const ouvrirClassementPerformance = async () => {
    try {
        await axiosInstance.get('/commerciaux/classement-performance');
        alert('Classement de performance généré avec succès!');
    } catch (error) {
        console.error('Erreur lors de la génération du classement:', error);
        alert('Erreur lors de la génération du classement.');
    }
};

const ouvrirStatistiquesAvancees = async () => {
    try {
        await axiosInstance.get('/commerciaux/statistiques-agence');
        alert('Statistiques avancées générées avec succès!');
    } catch (error) {
        console.error('Erreur lors de la génération des statistiques:', error);
        alert('Erreur lors de la génération des statistiques.');
    }
};

const voirRapportPerformance = async (commercial) => {
    try {
        const response = await axiosInstance.get(`/commerciaux/${commercial.id}/rapport-performance`, {
            params: paramsPeriode(),
        });
        performanceData.value = response.data;
        showPerformanceModal.value = true;
    } catch (error) {
        console.error('Erreur lors de la récupération du rapport de performance:', error);
        alert('Erreur lors de la récupération du rapport de performance.');
    }
};

const calculerCommissions = async (commercial) => {
    try {
        const response = await axiosInstance.get(`/commissions/commercial/${commercial.id}`);
        commissionsData.value = response.data;
        showCommissionsModal.value = true;
    } catch (error) {
        console.error('Erreur lors du calcul des commissions:', error);
        alert('Erreur lors du calcul des commissions.');
    }
};

const toggleStatut = async (commercial) => {
    try {
        await axiosInstance.patch(`/commerciaux/${commercial.id}/toggle-statut`);
        chargerCommerciaux();
    } catch (error) {
        console.error('Erreur lors de la mise à jour du statut:', error);
        alert('Erreur lors de la mise à jour du statut.');
    }
};

const fermerPerformanceModal = () => {
    showPerformanceModal.value = false;
    performanceData.value = null;
};

const fermerCommissionsModal = () => {
    showCommissionsModal.value = false;
    commissionsData.value = null;
};

// Watcher pour générer automatiquement le code quand le nom change
watch(
    () => form.value.nom,
    async (nouveauNom) => {
        if (formMode.value === 'add' && nouveauNom) {
            try {
                const response = await axiosInstance.post('/comptabilite/generer-code-commercial', {
                    nom: nouveauNom,
                });
                if (response.data.code) {
                    form.value.code = response.data.code;
                }
            } catch (error) {
                console.error('Erreur lors de la génération du code commercial:', error);
            }
        }
    },
);

// Synchronise le tri de la barre d'outils avec le tri du tableau
watch(
    () => filtres.tri,
    (nouveauTri) => {
        tri.value = { colonne: nouveauTri, direction: 'desc' };
    },
);

// Gestion des mots de passe
const ouvrirModalMotDePasse = (commercial) => {
    currentUserForPassword.value = commercial;
    showPasswordModal.value = true;
};

const handlePasswordSuccess = (data) => {
    alert(
        `✅ Mot de passe réinitialisé avec succès pour ${data.user.name}\n\nNouveau mot de passe : ${data.password}\n\n(Le mot de passe a été copié dans le presse-papier)`,
    );
    showPasswordModal.value = false;
};

// Initialisation
onMounted(chargerCommerciaux);
</script>
