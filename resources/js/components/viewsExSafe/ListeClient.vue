<template>
    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-white to-sky-50/60 p-4 sm:p-6">
        <!-- En-tête -->
        <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-sky-500 to-indigo-600 text-white shadow-lg shadow-sky-500/25"
                >
                    <component :is="modeIcon" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                            {{ pageTitle }}
                        </h1>
                        <span class="rounded-full bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-sky-700 ring-1 ring-sky-100">
                            {{ clients.length }} au total
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-slate-500">{{ pageSubtitle }}</p>
                </div>
            </div>

            <button
                v-if="peutAjouterClient"
                type="button"
                @click="ouvrirFormulaire('add')"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-700 hover:shadow-indigo-600/30 focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 focus:outline-none"
            >
                <Plus class="h-4 w-4" />
                Nouveau client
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

        <!-- Barre d'outils : recherche, filtres et export -->
        <div class="mb-4 rounded-2xl border border-slate-200/80 bg-white p-3 shadow-sm sm:p-4">
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <label class="relative block sm:w-72">
                        <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="filtres.nom"
                            type="search"
                            placeholder="Nom, abrégé ou code..."
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/60 py-2.5 pr-3 pl-9 text-sm text-slate-700 transition outline-none placeholder:text-slate-400 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100"
                            @input="filtrerClients"
                        />
                    </label>
                    <select
                        v-model="filtres.type"
                        class="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 text-sm text-slate-600 transition outline-none focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100"
                        @change="filtrerClients"
                    >
                        <option value="">Tous les types</option>
                        <option v-for="option in typeOptions" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                    <select
                        v-model="filtres.categorie"
                        class="rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 text-sm text-slate-600 transition outline-none focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100"
                        @change="filtrerClients"
                    >
                        <option value="">Toutes les catégories</option>
                        <option v-for="option in categorieOptions" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                    <button
                        type="button"
                        @click="filtersOpen = !filtersOpen"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-600 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700"
                        :aria-expanded="String(filtersOpen)"
                    >
                        <SlidersHorizontal class="h-3.5 w-3.5" />
                        Filtres
                        <span v-if="nombreFiltresActifs" class="rounded-full bg-indigo-600 px-1.5 py-0.5 text-[10px] font-bold text-white">
                            {{ nombreFiltresActifs }}
                        </span>
                        <ChevronDown class="h-3.5 w-3.5 transition-transform" :class="filtersOpen ? 'rotate-180' : ''" />
                    </button>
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

                <div class="flex flex-wrap items-center gap-3">
                    <label v-if="isCreateMode" class="flex cursor-pointer items-center gap-2">
                        <input
                            v-model="filtres.afficher_tous"
                            type="checkbox"
                            @change="handleAfficherTousChange"
                            class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span class="text-xs font-medium text-slate-600">Afficher tous les clients</span>
                    </label>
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
                </div>
            </div>

            <!-- Filtres avancés -->
            <div v-if="filtersOpen" class="mt-4 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label :class="labelClass">Code comptable</label>
                    <input v-model="filtres.code" type="text" placeholder="Ex: 41111..." :class="inputClass" @input="filtrerClients" />
                </div>
                <div>
                    <label :class="labelClass">TVA</label>
                    <select v-model="filtres.tva" :class="inputClass" @change="filtrerClients">
                        <option value="">Tous les taux</option>
                        <option v-for="tva in tauxTva" :key="tva.id" :value="tva.id">{{ tva.libelle }} - {{ displayNumber(tva.taux_tva) }}%</option>
                    </select>
                </div>
                <div>
                    <label :class="labelClass">Précompte</label>
                    <select v-model="filtres.precompte" :class="inputClass" @change="filtrerClients">
                        <option value="">Tous les taux</option>
                        <option v-for="precompte in tauxPrecomptes" :key="precompte.id" :value="precompte.id">
                            {{ precompte.libelle }} - {{ displayNumber(precompte.taux_precompte) }}%
                        </option>
                    </select>
                </div>
                <div v-if="!isCreateMode">
                    <label :class="labelClass">Date de création</label>
                    <input v-model="filtres.date_creation" type="date" :class="inputClass" @change="filtrerClients" />
                </div>
            </div>
        </div>

        <!-- Résultats -->
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 px-1">
            <p class="text-xs font-medium text-slate-500">{{ intervalleAffichage }}</p>
            <div
                v-if="filtresActifs"
                class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-[11px] font-semibold text-indigo-600"
            >
                <span class="h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
                Filtres actifs
            </div>
        </div>

        <!-- Tableau des clients -->
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Répertoire des clients</h2>
                    <p class="mt-0.5 text-xs text-slate-400">Fiches clients, catégories et paramètres comptables</p>
                </div>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                    {{ pagination.total }}
                </span>
            </div>

            <div v-if="isLoading" class="space-y-4 p-5" aria-label="Chargement des clients">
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

            <div v-else-if="clientsVisibles.length === 0" class="flex flex-col items-center justify-center px-5 py-16 text-center">
                <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-50 text-slate-400">
                    <Inbox class="h-7 w-7" />
                </div>
                <p class="text-sm font-semibold text-slate-700">Aucun client trouvé</p>
                <p class="mt-1 max-w-sm text-xs text-slate-400">
                    {{ filtresActifs ? 'Essayez de modifier vos critères de recherche.' : "Aucun client n'a encore été enregistré." }}
                </p>
                <button
                    v-if="peutAjouterClient && !filtresActifs"
                    type="button"
                    @click="ouvrirFormulaire('add')"
                    class="mt-4 inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-indigo-700"
                >
                    <Plus class="h-3.5 w-3.5" />
                    Ajouter le premier client
                </button>
            </div>

            <div v-else>
                <!-- Tableau large : la colonne d'actions reste toujours visible -->
                <div class="hidden overflow-x-auto lg:block">
                    <table class="w-full min-w-[960px]">
                        <thead>
                            <tr
                                class="border-b border-slate-100 bg-slate-50/70 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase"
                            >
                                <th class="px-5 py-3">
                                    <button
                                        type="button"
                                        @click="trierPar('nom')"
                                        class="inline-flex items-center gap-1.5 transition hover:text-indigo-600"
                                    >
                                        Client
                                        <component :is="iconTri('nom')" class="h-3.5 w-3.5" />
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
                                        @click="trierPar('type')"
                                        class="inline-flex items-center gap-1.5 transition hover:text-indigo-600"
                                    >
                                        Type
                                        <component :is="iconTri('type')" class="h-3.5 w-3.5" />
                                    </button>
                                </th>
                                <th class="px-4 py-3">
                                    <button
                                        type="button"
                                        @click="trierPar('categorie')"
                                        class="inline-flex items-center gap-1.5 transition hover:text-indigo-600"
                                    >
                                        Catégorie
                                        <component :is="iconTri('categorie')" class="h-3.5 w-3.5" />
                                    </button>
                                </th>
                                <th class="px-4 py-3">Fiscalité</th>
                                <th class="px-4 py-3">
                                    <button
                                        type="button"
                                        @click="trierPar('delai_echeance')"
                                        class="inline-flex items-center gap-1.5 transition hover:text-indigo-600"
                                    >
                                        Délai
                                        <component :is="iconTri('delai_echeance')" class="h-3.5 w-3.5" />
                                    </button>
                                </th>
                                <th class="px-4 py-3">Export</th>
                                <th class="sticky right-0 z-10 bg-slate-50/95 px-4 py-3 text-right shadow-[-8px_0_12px_-12px_rgba(15,23,42,0.35)]">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="client in clientsVisibles" :key="client.id" class="group transition-colors hover:bg-sky-50/40">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-sky-100 to-indigo-100 text-xs font-bold text-indigo-600 ring-1 ring-indigo-100"
                                        >
                                            {{ initialesClient(client) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-slate-800">{{ client.nom || '—' }}</p>
                                            <p class="mt-0.5 truncate text-[11px] text-slate-400">
                                                {{ client.abrege || client.email || client.telephone || '—' }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="rounded-lg bg-slate-100 px-2 py-1 font-mono text-xs font-semibold text-slate-600">
                                        {{ client.code || 'N/A' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                        :class="getTypeBadgeClass(client.type)"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                        {{ getTypeLabel(client.type) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                        :class="getCategorieBadgeClass(client.categorie)"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                        {{ client.categorie || 'Non définie' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-1.5 text-[11px]">
                                            <Percent class="h-3 w-3 text-emerald-500" />
                                            <span class="text-slate-400">TVA</span>
                                            <span v-if="client.taux_tva" class="font-semibold text-emerald-700">
                                                {{ displayNumber(client.taux_tva.taux_tva) }}%
                                            </span>
                                            <span v-else class="font-medium text-rose-500">Non définie</span>
                                        </div>
                                        <div class="flex items-center gap-1.5 text-[11px]">
                                            <Landmark class="h-3 w-3 text-violet-500" />
                                            <span class="text-slate-400">Précompte</span>
                                            <span v-if="client.taux_precompte" class="font-semibold text-violet-700">
                                                {{ displayNumber(client.taux_precompte.taux_precompte) }}%
                                            </span>
                                            <span v-else class="font-medium text-slate-400">Non défini</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600">
                                        <Clock class="h-3.5 w-3.5 text-slate-400" />
                                        {{ client.delai_echeance || 30 }} j
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                        :class="
                                            client.is_export
                                                ? 'bg-amber-50 text-amber-700 ring-1 ring-amber-200/70'
                                                : 'bg-slate-100 text-slate-600 ring-1 ring-slate-200'
                                        "
                                    >
                                        <Globe v-if="client.is_export" class="h-3 w-3" />
                                        <MapPin v-else class="h-3 w-3" />
                                        {{ client.is_export ? 'Export' : 'Local' }}
                                    </span>
                                </td>
                                <td
                                    class="sticky right-0 z-10 bg-white px-4 py-3.5 text-right shadow-[-8px_0_12px_-12px_rgba(15,23,42,0.25)] group-hover:bg-sky-50/60"
                                >
                                    <button
                                        type="button"
                                        @click.stop="toggleActionsMenu(client.id, $event)"
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-sky-300 hover:bg-sky-50 hover:text-sky-700"
                                        :aria-expanded="String(openActionsMenuId) === String(client.id)"
                                        aria-label="Plus d'actions"
                                        title="Actions sur le client"
                                    >
                                        <EllipsisVertical class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Cartes mobiles : bouton d'actions toujours accessible -->
                <div class="grid grid-cols-1 gap-3 p-3 sm:grid-cols-2 lg:hidden">
                    <article
                        v-for="client in clientsVisibles"
                        :key="`carte-${client.id}`"
                        class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm"
                    >
                        <div class="flex items-start gap-3">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-sky-100 to-indigo-100 text-xs font-bold text-indigo-600 ring-1 ring-indigo-100"
                            >
                                {{ initialesClient(client) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-bold text-slate-800">{{ client.nom || '—' }}</p>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-600">
                                        {{ client.code || 'N/A' }}
                                    </span>
                                    <span
                                        class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                        :class="getCategorieBadgeClass(client.categorie)"
                                    >
                                        {{ client.categorie || 'Non définie' }}
                                    </span>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click.stop="toggleActionsMenu(client.id, $event)"
                                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-sky-300 hover:bg-sky-50 hover:text-sky-700"
                                :aria-expanded="String(openActionsMenuId) === String(client.id)"
                                aria-label="Plus d'actions"
                                title="Actions sur le client"
                            >
                                <EllipsisVertical class="h-4 w-4" />
                            </button>
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-2 border-t border-slate-100 pt-3 text-[11px]">
                            <div class="space-y-1">
                                <p class="flex items-center gap-1.5 text-slate-400">
                                    <Percent class="h-3 w-3 text-emerald-500" />
                                    TVA
                                    <span v-if="client.taux_tva" class="font-semibold text-emerald-700">
                                        {{ displayNumber(client.taux_tva.taux_tva) }}%
                                    </span>
                                    <span v-else class="text-rose-500">—</span>
                                </p>
                                <p class="flex items-center gap-1.5 text-slate-400">
                                    <Landmark class="h-3 w-3 text-violet-500" />
                                    Précompte
                                    <span v-if="client.taux_precompte" class="font-semibold text-violet-700">
                                        {{ displayNumber(client.taux_precompte.taux_precompte) }}%
                                    </span>
                                    <span v-else>—</span>
                                </p>
                            </div>
                            <div class="space-y-1 text-right">
                                <p class="font-semibold text-slate-600">{{ getTypeLabel(client.type) }}</p>
                                <p class="flex items-center justify-end gap-1.5 text-slate-500">
                                    <Clock class="h-3 w-3 text-slate-400" />
                                    {{ client.delai_echeance || 30 }} j
                                    <Globe v-if="client.is_export" class="h-3 w-3 text-amber-500" />
                                </p>
                            </div>
                        </div>
                    </article>
                </div>

                <!-- Pagination -->
                <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">{{ intervalleAffichage }}</p>
                    <nav class="flex items-center gap-1" aria-label="Pagination des clients">
                        <button
                            type="button"
                            :disabled="pagination.current_page <= 1"
                            @click="allerPage(pagination.current_page - 1)"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-indigo-300 hover:text-indigo-600 disabled:cursor-not-allowed disabled:opacity-40"
                            aria-label="Page précédente"
                        >
                            <ChevronLeft class="h-4 w-4" />
                        </button>
                        <button
                            v-for="page in pagesVisibles"
                            :key="page"
                            type="button"
                            @click="allerPage(page)"
                            class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-xs font-semibold transition"
                            :class="
                                page === pagination.current_page
                                    ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/20'
                                    : 'border border-slate-200 bg-white text-slate-500 hover:border-indigo-300 hover:text-indigo-600'
                            "
                            :aria-current="page === pagination.current_page ? 'page' : undefined"
                        >
                            {{ page }}
                        </button>
                        <button
                            type="button"
                            :disabled="pagination.current_page >= pagination.last_page"
                            @click="allerPage(pagination.current_page + 1)"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-indigo-300 hover:text-indigo-600 disabled:cursor-not-allowed disabled:opacity-40"
                            aria-label="Page suivante"
                        >
                            <ChevronRight class="h-4 w-4" />
                        </button>
                    </nav>
                </div>
            </div>
        </div>

        <!-- Menu d'actions de ligne -->
        <Teleport to="body">
            <div v-if="clientActionsOuvert" class="fixed inset-0 z-[2000]" @click="closeActionsMenu"></div>
            <div
                v-if="clientActionsOuvert"
                class="fixed z-[2010] w-60 overflow-hidden rounded-2xl border border-slate-200 bg-white p-1.5 shadow-2xl ring-1 ring-slate-900/5"
                :style="{
                    top: actionsMenuPosition.top + 'px',
                    left: actionsMenuPosition.left + 'px',
                }"
                role="menu"
                @click.stop
            >
                <div class="flex items-center gap-3 border-b border-slate-100 px-2.5 py-2">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-[11px] font-bold text-sky-700">
                        {{ initialesClient(clientActionsOuvert) }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-slate-900">
                            {{ clientActionsOuvert.nom || '—' }}
                        </p>
                        <p class="truncate font-mono text-[11px] text-slate-400">
                            {{ clientActionsOuvert.code || 'N/A' }}
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="
                        voirDetails(clientActionsOuvert);
                        closeActionsMenu();
                    "
                    class="mt-1 flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700"
                >
                    <Eye class="h-4 w-4 text-indigo-500" />
                    Voir les détails
                </button>
                <template v-if="!isConsultationMode">
                    <button
                        type="button"
                        @click="
                            ouvrirEdition(clientActionsOuvert);
                            closeActionsMenu();
                        "
                        class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 transition hover:bg-sky-50 hover:text-sky-700"
                    >
                        <Pencil class="h-4 w-4 text-sky-600" />
                        Modifier le client
                    </button>
                    <div class="my-1 border-t border-slate-100"></div>
                    <button
                        type="button"
                        @click="
                            supprimerClient(clientActionsOuvert.id);
                            closeActionsMenu();
                        "
                        class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-rose-600 transition hover:bg-rose-50 hover:text-rose-700"
                    >
                        <Trash2 class="h-4 w-4" />
                        Supprimer
                    </button>
                </template>
            </div>
        </Teleport>

        <!-- Modal de détails (mode consultation) -->
        <div
            v-if="showDetailsModal && selectedClient && isConsultationMode"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
        >
            <div class="flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex shrink-0 items-center justify-between bg-gradient-to-r from-sky-600 to-indigo-600 px-6 py-5 text-white">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15">
                            <Eye class="h-5 w-5" />
                        </span>
                        <div>
                            <h2 class="text-lg font-bold">Détails du client</h2>
                            <p class="text-xs text-sky-100">{{ selectedClient.nom || '—' }}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="showDetailsModal = false"
                        class="flex h-9 w-9 items-center justify-center rounded-xl text-white/80 transition hover:bg-white/15 hover:text-white"
                        aria-label="Fermer"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="space-y-4 overflow-y-auto px-6 py-5">
                    <div
                        v-if="clientCompletEnChargement"
                        class="flex items-center gap-2 rounded-xl border border-sky-100 bg-sky-50 px-4 py-3 text-xs font-medium text-sky-700"
                    >
                        <span class="h-3 w-3 animate-spin rounded-full border-2 border-sky-300 border-t-sky-600"></span>
                        Chargement de la fiche complète...
                    </div>
                    <div v-for="section in detailSections" :key="section.titre" :class="sectionClass">
                        <div class="mb-4 flex items-center gap-2">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600">
                                <component :is="section.icon" class="h-4 w-4" />
                            </span>
                            <h3 class="text-sm font-bold text-slate-800">{{ section.titre }}</h3>
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div v-for="champ in section.champs" :key="champ.label" :class="champ.large ? 'sm:col-span-2' : ''">
                                <p class="text-[11px] font-medium text-slate-400">{{ champ.label }}</p>
                                <span
                                    v-if="champ.badgeClass"
                                    class="mt-1 inline-flex rounded-lg px-3 py-2 text-sm font-semibold"
                                    :class="champ.badgeClass"
                                >
                                    {{ champ.valeur }}
                                </span>
                                <p
                                    v-else
                                    class="mt-1 rounded-lg border border-slate-100 bg-white px-3 py-2 text-sm text-slate-700"
                                    :class="[champ.mono ? 'font-mono font-semibold' : '', champ.accent ? 'text-indigo-600' : '']"
                                >
                                    {{ champ.valeur }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 flex-col-reverse justify-end gap-3 border-t border-slate-200 px-6 py-4 sm:flex-row">
                    <button
                        type="button"
                        @click="showDetailsModal = false"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                    >
                        <X class="h-4 w-4" />
                        Fermer
                    </button>
                    <button
                        v-if="selectedClient"
                        type="button"
                        @click="imprimerDetails(selectedClient)"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-600/20 transition hover:bg-emerald-700"
                    >
                        <Printer class="h-4 w-4" />
                        Imprimer la fiche
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal du formulaire -->
        <div v-if="showModal && !isConsultationMode" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex shrink-0 items-center justify-between bg-gradient-to-r from-indigo-600 to-violet-600 px-6 py-5 text-white">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15">
                            <component :is="formMode === 'add' ? Plus : Pencil" class="h-5 w-5" />
                        </span>
                        <div>
                            <h2 class="text-lg font-bold">
                                {{ formMode === 'add' ? 'Nouveau client' : 'Modifier le client' }}
                            </h2>
                            <p class="text-xs text-indigo-100">Renseignez les informations administratives et comptables.</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="fermerModal"
                        class="flex h-9 w-9 items-center justify-center rounded-xl text-white/80 transition hover:bg-white/15 hover:text-white"
                        aria-label="Fermer"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="overflow-y-auto px-6 py-5">
                    <div
                        v-if="chargementFormulaire"
                        class="mb-4 flex items-center gap-2 rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-3 text-xs font-medium text-indigo-700"
                    >
                        <span class="h-3 w-3 animate-spin rounded-full border-2 border-indigo-300 border-t-indigo-600"></span>
                        Chargement des référentiels (villes, TVA, remises)...
                    </div>
                    <div
                        v-if="formMode === 'edition' && form.code"
                        class="mb-5 flex items-center gap-3 rounded-xl border border-sky-100 bg-sky-50/70 px-4 py-3"
                    >
                        <Hash class="h-4 w-4 shrink-0 text-sky-500" />
                        <div>
                            <p class="text-xs font-semibold text-sky-800">Code comptable attribué</p>
                            <p class="font-mono text-base font-bold text-sky-700">{{ form.code }}</p>
                        </div>
                    </div>

                    <form @submit.prevent="enregistrer()" class="space-y-4">
                        <!-- Informations principales -->
                        <div :class="sectionClass">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600">
                                    <UserRound class="h-4 w-4" />
                                </span>
                                <h3 class="text-sm font-bold text-slate-800">Informations principales</h3>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label :class="labelClass"> Nom <span class="text-rose-500">*</span> </label>
                                    <input
                                        v-model="form.nom"
                                        type="text"
                                        required
                                        :disabled="isConsultationMode"
                                        :readonly="isConsultationMode"
                                        :class="[inputClass, isConsultationMode ? 'cursor-not-allowed bg-slate-100' : '']"
                                        placeholder="Nom complet du client"
                                    />
                                    <p class="mt-1 text-[11px] text-slate-400">Nom complet de l'entreprise ou du client</p>
                                </div>
                                <div>
                                    <label :class="labelClass"> Type <span class="text-rose-500">*</span> </label>
                                    <select v-model="form.type" required :class="inputClass">
                                        <option value="">Sélectionner un type</option>
                                        <option v-for="option in typeOptions" :key="option.value" :value="option.value">
                                            {{ option.label }}
                                        </option>
                                    </select>
                                    <p class="mt-1 text-[11px] text-slate-400">Type de client pour la catégorisation</p>
                                </div>
                                <div>
                                    <label :class="labelClass"> Téléphone <span class="text-rose-500">*</span> </label>
                                    <input v-model="form.telephone" type="tel" required :class="inputClass" placeholder="Numéro de téléphone" />
                                    <p class="mt-1 text-[11px] text-slate-400">Numéro de contact principal</p>
                                </div>
                                <div>
                                    <label :class="labelClass">Email</label>
                                    <input v-model="form.email" type="email" :class="inputClass" placeholder="exemple@email.com" />
                                </div>
                            </div>
                        </div>

                        <!-- Informations complémentaires -->
                        <div :class="sectionClass">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-600">
                                    <IdCard class="h-4 w-4" />
                                </span>
                                <h3 class="text-sm font-bold text-slate-800">Informations complémentaires</h3>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label :class="labelClass">Abrégé</label>
                                    <input v-model="form.abrege" type="text" :class="inputClass" placeholder="Nom abrégé du client" />
                                </div>
                                <div>
                                    <label :class="labelClass">
                                        NUI (Numéro Unique d'Identification)
                                        <span class="text-rose-500">*</span>
                                    </label>
                                    <input v-model="form.nui" type="text" required :class="inputClass" placeholder="Numéro fiscal" />
                                </div>
                                <div>
                                    <label :class="labelClass">RCC</label>
                                    <input v-model="form.rcc" type="text" :class="inputClass" placeholder="Numéro de registre de commerce" />
                                </div>
                                <div>
                                    <label :class="labelClass">Commercial assigné</label>
                                    <select v-model="form.commercial" :class="inputClass">
                                        <option value="">-- Sélectionner un commercial --</option>
                                        <option v-for="commercial in commerciaux" :key="commercial.id" :value="commercial.nom_complet">
                                            {{ commercial.nom_complet }}
                                            ({{ commercial.zone_geographique || 'Zone non définie' }})
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label :class="labelClass">Transporteur</label>
                                    <select v-model="form.transporteur" :class="inputClass">
                                        <option value="">-- Sélectionner un transporteur --</option>
                                        <option v-for="transporteur in transporteurs" :key="transporteur.id" :value="transporteur.nom">
                                            {{ transporteur.nom }}
                                            ({{ transporteur.type_vehicule || 'Véhicule non défini' }})
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label :class="labelClass">Mode de livraison</label>
                                    <input
                                        v-model="form.mode_livraison"
                                        type="text"
                                        :class="inputClass"
                                        placeholder="Ex: Transport, Livraison directe"
                                    />
                                </div>
                                <div>
                                    <label :class="labelClass">Catégorie comptable</label>
                                    <input
                                        v-model="form.categorie_comptable"
                                        type="text"
                                        :class="inputClass"
                                        placeholder="Catégorie pour la comptabilité"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Informations financières -->
                        <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/50 p-5">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600">
                                    <Wallet class="h-4 w-4" />
                                </span>
                                <h3 class="text-sm font-bold text-emerald-900">Informations financières</h3>
                            </div>

                            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                                <div class="space-y-4">
                                    <div>
                                        <label :class="labelClass">
                                            Catégorie client
                                            <span class="text-rose-500">*</span>
                                        </label>
                                        <select v-model="selectedCategorie" @change="gererCategorie" :class="inputClass">
                                            <option value="">-- Choisir une catégorie --</option>
                                            <option v-for="option in categorieOptions" :key="option.value" :value="option.value">
                                                {{ option.label }}
                                            </option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass"> Taux de TVA <span class="text-rose-500">*</span> </label>
                                        <select
                                            v-model="form.taux_tva_id"
                                            :required="selectedCategorie === 'taxable' || selectedCategorie === 'autre'"
                                            :disabled="selectedCategorie === 'exonere' || selectedCategorie === 'export'"
                                            :class="[
                                                inputClass,
                                                selectedCategorie === 'exonere' || selectedCategorie === 'export'
                                                    ? 'cursor-not-allowed border-emerald-200 bg-emerald-100'
                                                    : '',
                                            ]"
                                        >
                                            <option value="">-- Choisir un taux de TVA --</option>
                                            <option v-for="tva in tauxTva" :key="tva.id" :value="tva.id">
                                                {{ tva.libelle }} - {{ displayNumber(tva.taux_tva) }}% ({{ getTypeTvaLabel(tva.type_tva) }})
                                            </option>
                                        </select>
                                        <p v-if="selectedCategorie === 'export'" class="mt-1 text-[11px] text-emerald-700">
                                            Client export — exonéré de TVA (0%)
                                        </p>
                                        <p v-else-if="selectedCategorie === 'exonere'" class="mt-1 text-[11px] text-emerald-700">
                                            Client exonéré — pas de TVA
                                        </p>
                                        <p
                                            v-else-if="selectedCategorie === 'taxable' || selectedCategorie === 'autre'"
                                            class="mt-1 text-[11px] text-emerald-700"
                                        >
                                            Le taux de TVA est obligatoire pour les clients taxables et autres
                                        </p>
                                        <p v-else class="mt-1 text-[11px] text-slate-500">
                                            Sélectionnez une catégorie pour définir les champs requis
                                        </p>
                                    </div>
                                    <div>
                                        <label :class="labelClass"> Taux de précompte <span class="text-rose-500">*</span> </label>
                                        <template v-if="tauxPrecomptes.length > 0">
                                            <select
                                                v-model="form.taux_precompte_id"
                                                :disabled="selectedCategorie === 'exonere' || selectedCategorie === 'export'"
                                                :required="selectedCategorie === 'taxable' || selectedCategorie === 'autre'"
                                                :class="[
                                                    inputClass,
                                                    selectedCategorie === 'exonere' || selectedCategorie === 'export'
                                                        ? 'cursor-not-allowed border-emerald-200 bg-emerald-100'
                                                        : '',
                                                ]"
                                            >
                                                <option value="">-- Choisir un taux de précompte --</option>
                                                <option v-for="precompte in tauxPrecomptes" :key="precompte.id" :value="precompte.id">
                                                    {{ precompte.libelle }} - {{ displayNumber(precompte.taux_precompte) }}% ({{
                                                        getTypePrecompteLabel(precompte.type_precompte)
                                                    }})
                                                </option>
                                            </select>
                                            <p v-if="selectedCategorie === 'export'" class="mt-1 text-[11px] text-emerald-700">
                                                Client export — exonéré de précompte (0%)
                                            </p>
                                            <p v-else-if="selectedCategorie === 'exonere'" class="mt-1 text-[11px] text-emerald-700">
                                                Client exonéré — pas de précompte
                                            </p>
                                            <p
                                                v-else-if="selectedCategorie === 'taxable' || selectedCategorie === 'autre'"
                                                class="mt-1 text-[11px] text-emerald-700"
                                            >
                                                Le taux de précompte est obligatoire pour les clients taxables et autres
                                            </p>
                                            <p v-else class="mt-1 text-[11px] text-slate-500">
                                                Sélectionnez une catégorie pour définir les champs requis
                                            </p>
                                        </template>
                                        <div v-else class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5">
                                            <Info class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                                            <p class="text-xs text-amber-800">
                                                Aucun taux de précompte n'est configuré. Contactez l'administrateur pour en ajouter.
                                            </p>
                                        </div>
                                    </div>
                                    <div>
                                        <label :class="labelClass">
                                            Remise client
                                            <span class="text-[10px] font-normal text-slate-400"> ({{ tauxRemises.length }} disponible(s)) </span>
                                        </label>
                                        <select v-model="selectedRemiseId" @change="appliquerRemise" :class="inputClass">
                                            <option value="">-- Choisir un taux de remise --</option>
                                            <option v-for="remise in tauxRemises" :key="remise.id" :value="remise.id">
                                                {{ remise.libelle }} -
                                                {{ getMontantRemiseFormate(remise) }}
                                                ({{ getCategorieClientLabel(remise.categorie_client) }})
                                            </option>
                                        </select>
                                        <div
                                            v-if="selectedRemiseId"
                                            class="mt-2 flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-800"
                                        >
                                            <CircleCheck class="h-3.5 w-3.5 shrink-0" />
                                            {{ getSelectedRemiseInfo() }}
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-4">
                                    <div>
                                        <label :class="labelClass">
                                            Délai échéance (jours)
                                            <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            v-model.number="form.delai_echeance"
                                            type="number"
                                            min="0"
                                            required
                                            list="delais-echeance-suggestions"
                                            :class="inputClass"
                                            placeholder="30"
                                        />
                                        <datalist id="delais-echeance-suggestions">
                                            <option value="15">15 jours</option>
                                            <option value="30">30 jours</option>
                                            <option value="45">45 jours</option>
                                            <option value="60">60 jours</option>
                                            <option value="75">75 jours</option>
                                            <option value="90">90 jours</option>
                                            <option value="120">120 jours</option>
                                        </datalist>
                                        <p class="mt-1 text-[11px] text-slate-400">Délai de paiement accordé au client</p>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Solde initial (FCFA)</label>
                                        <input v-model="form.solde" type="number" step="0.01" :class="inputClass" placeholder="0" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Crédit autorisé (FCFA)</label>
                                        <input v-model="form.credit" type="number" step="0.01" min="0" :class="inputClass" placeholder="0" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Plafond crédit (FCFA)</label>
                                        <input v-model="form.plafond_credit" type="number" step="0.01" min="0" :class="inputClass" placeholder="0" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Code comptable -->
                        <div :class="sectionClass">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-100 text-sky-600">
                                    <Hash class="h-4 w-4" />
                                </span>
                                <h3 class="text-sm font-bold text-slate-800">Code comptable</h3>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label :class="labelClass">Code de base</label>
                                    <input
                                        v-model="codeBase"
                                        type="text"
                                        readonly
                                        disabled
                                        :class="[
                                            inputClass,
                                            'cursor-not-allowed border-sky-200 bg-sky-50 font-mono text-base font-bold text-sky-700',
                                        ]"
                                        placeholder="4111"
                                    />
                                    <p class="mt-1 text-[11px] text-slate-400">Code de base configuré</p>
                                </div>
                                <div>
                                    <label :class="labelClass">Référence</label>
                                    <input
                                        v-model="referenceClient"
                                        type="text"
                                        maxlength="10"
                                        :class="inputClass + ' font-mono'"
                                        placeholder="REF001"
                                        @input="genererCodeComplet"
                                    />
                                    <p class="mt-1 text-[11px] text-slate-400">Référence unique du client</p>
                                </div>
                                <div>
                                    <label :class="labelClass">Code complet</label>
                                    <input
                                        v-model="form.code"
                                        type="text"
                                        readonly
                                        disabled
                                        :class="[
                                            inputClass,
                                            'cursor-not-allowed border-emerald-200 bg-emerald-50 font-mono text-base font-bold text-emerald-700',
                                        ]"
                                        :placeholder="formMode === 'add' ? 'Code généré automatiquement' : form.code || 'Code comptable du client'"
                                    />
                                    <p class="mt-1 text-[11px] text-slate-400">
                                        {{
                                            formMode === 'edition' && form.code
                                                ? 'Code actuel du client (non modifiable)'
                                                : 'Code de base + Référence'
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Adresse -->
                        <div :class="sectionClass">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-600">
                                    <MapPin class="h-4 w-4" />
                                </span>
                                <h3 class="text-sm font-bold text-slate-800">Adresse</h3>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label :class="labelClass"> Adresse <span class="text-rose-500">*</span> </label>
                                    <input v-model="form.adresse" type="text" required :class="inputClass" placeholder="Adresse complète du client" />
                                </div>
                                <div>
                                    <label :class="labelClass"> Ville <span class="text-rose-500">*</span> </label>
                                    <select v-model="form.ville_id" required :class="inputClass">
                                        <option value="">-- Sélectionner une ville --</option>
                                        <option v-for="ville in villes" :key="ville.id" :value="ville.id">
                                            {{ ville.nom }}
                                            {{ ville.pays ? `(${ville.pays})` : '' }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label :class="labelClass">BP (Boîte Postale)</label>
                                    <input v-model="form.bp" type="text" :class="inputClass" placeholder="Ex: BP 1234 Yaoundé" />
                                </div>
                                <div>
                                    <label :class="labelClass">Lieu de livraison</label>
                                    <input
                                        v-model="form.lieu_de_livraison"
                                        type="text"
                                        :class="inputClass"
                                        placeholder="Adresse de livraison (si différente)"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Personne à contacter -->
                        <div :class="sectionClass">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-orange-100 text-orange-600">
                                    <Contact class="h-4 w-4" />
                                </span>
                                <h3 class="text-sm font-bold text-slate-800">Personne à contacter</h3>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label :class="labelClass">Nom du contact</label>
                                    <input v-model="form.nom_contact" type="text" :class="inputClass" placeholder="Nom complet du contact" />
                                </div>
                                <div>
                                    <label :class="labelClass">Téléphone</label>
                                    <input v-model="form.tel_contact" type="tel" :class="inputClass" placeholder="Numéro de téléphone du contact" />
                                </div>
                                <div>
                                    <label :class="labelClass">Adresse</label>
                                    <input v-model="form.adresse_contact" type="text" :class="inputClass" placeholder="Adresse du contact" />
                                </div>
                                <div>
                                    <label :class="labelClass">Email</label>
                                    <input v-model="form.mail_contact" type="email" :class="inputClass" placeholder="exemple@email.com" />
                                </div>
                            </div>
                        </div>

                        <!-- Informations supplémentaires -->
                        <div :class="sectionClass">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-rose-100 text-rose-600">
                                    <NotebookPen class="h-4 w-4" />
                                </span>
                                <h3 class="text-sm font-bold text-slate-800">Informations supplémentaires</h3>
                            </div>
                            <div>
                                <label :class="labelClass">Info libre facture</label>
                                <textarea
                                    v-model="form.info_libre_facture"
                                    rows="3"
                                    :class="inputClass"
                                    placeholder="Informations libres à afficher sur les factures..."
                                ></textarea>
                            </div>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-200 pt-5 sm:flex-row">
                            <button
                                type="button"
                                @click="fermerModal"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                            >
                                <X class="h-4 w-4" />
                                Annuler
                            </button>
                            <button
                                v-if="!isConsultationMode"
                                type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-700"
                            >
                                <Save class="h-4 w-4" />
                                {{ formMode === 'add' ? 'Enregistrer' : 'Mettre à jour' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { useDataRefresh } from '@/composables/useDataRefresh';
import { useModeDetection } from '@/composables/useModeDetection';
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { getDownloadUrl } from '@/utils/url';
import {
    BadgeCheck,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ChevronUp,
    CircleCheck,
    Clock,
    Contact,
    EllipsisVertical,
    Eye,
    FileText,
    Globe,
    Hash,
    IdCard,
    Inbox,
    Info,
    Landmark,
    MapPin,
    NotebookPen,
    Pencil,
    Percent,
    Plus,
    Printer,
    RotateCcw,
    Save,
    Search,
    Settings2,
    ShieldCheck,
    SlidersHorizontal,
    Tags,
    Trash2,
    UserPlus,
    UserRound,
    UsersRound,
    Wallet,
    X,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue';

// Props pour détecter le mode
const props = defineProps({
    title: {
        type: String,
        default: '',
    },
});

const { isCreateMode, isActionMode, isConsultationMode } = useModeDetection(() => props.title);

const clients = shallowRef([]);
const pagination = ref({ current_page: 1, last_page: 1, per_page: 10, total: 0, from: 0, to: 0 });
const compteurs = ref({ total: 0, taxable: 0, exonere: 0, export: 0, autre: 0 });
const donneesFormulaireChargees = ref(false);
const chargementFormulaire = ref(false);
const clientCompletEnChargement = ref(null);
const tauxRemises = ref([]);
const tauxTva = ref([]);
const tauxPrecomptes = ref([]);
const commerciaux = ref([]);
const transporteurs = ref([]);
const villes = ref([]);
const showModal = ref(false);
const showDetailsModal = ref(false);
const selectedClient = ref(null);
const formMode = ref('add');
const codeBase = ref('4111');
const referenceClient = ref('');
const selectedRemiseId = ref('');
const selectedCategorie = ref('');
const isLoading = ref(false);
const filtersOpen = ref(false);

// Tri et menu d'actions
const tri = ref({ colonne: 'nom', direction: 'asc' });
const openActionsMenuId = ref(null);
const actionsMenuPosition = ref({ top: 0, left: 0 });

const typeOptions = [
    { value: 'societe', label: 'Société' },
    { value: 'commercial', label: 'Commercial' },
    { value: 'comptoire', label: 'Comptoire' },
];

const categorieOptions = [
    { value: 'taxable', label: 'Taxable' },
    { value: 'exonere', label: 'Exonéré' },
    { value: 'export', label: 'Export' },
    { value: 'autre', label: 'Autre' },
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

// Variables de filtres
const filtres = ref({
    nom: '',
    type: '',
    categorie: '',
    code: '',
    tva: '',
    precompte: '',
    date_creation: '',
    afficher_tous: false,
});

const pageTitle = computed(() => {
    if (isConsultationMode.value) {
        return 'Consultation des Clients';
    }
    if (isActionMode.value) {
        return 'Actions sur les Clients';
    }
    if (isCreateMode.value) {
        return 'Créer un Client';
    }
    return 'Gestion des Clients';
});

const pageSubtitle = computed(() => {
    if (isConsultationMode.value) {
        return 'Consultez les informations détaillées des clients, leurs statuts et historiques';
    }
    if (isActionMode.value) {
        return 'Effectuez des actions sur les clients : modifier, supprimer, etc.';
    }
    if (isCreateMode.value) {
        return "Créez de nouveaux clients. Par défaut, seuls les clients créés aujourd'hui sont affichés.";
    }
    return 'Gérez vos clients et leurs informations comptables';
});

const modeIcon = computed(() => {
    if (isConsultationMode.value) {
        return Eye;
    }
    if (isActionMode.value) {
        return Settings2;
    }
    if (isCreateMode.value) {
        return UserPlus;
    }
    return UsersRound;
});

const peutAjouterClient = computed(() => {
    return isCreateMode.value || (!isConsultationMode.value && !isActionMode.value);
});

const filtresActifs = computed(() => {
    return Boolean(
        filtres.value.nom ||
            filtres.value.type ||
            filtres.value.categorie ||
            filtres.value.code ||
            filtres.value.tva ||
            filtres.value.precompte ||
            filtres.value.date_creation,
    );
});

const nombreFiltresActifs = computed(() => {
    return [
        filtres.value.nom,
        filtres.value.type,
        filtres.value.categorie,
        filtres.value.code,
        filtres.value.tva,
        filtres.value.precompte,
        filtres.value.date_creation,
    ].filter(Boolean).length;
});

// La page affichée est fournie par le serveur (10 clients maximum par requête).
const clientsVisibles = computed(() => clients.value);

const pagesVisibles = computed(() => {
    const total = pagination.value.last_page;
    const courante = pagination.value.current_page;

    if (total <= 5) {
        return Array.from({ length: total }, (_, index) => index + 1);
    }

    const debut = Math.max(1, Math.min(courante - 2, total - 4));
    return Array.from({ length: 5 }, (_, index) => debut + index);
});

const intervalleAffichage = computed(() => {
    const { from, to, total } = pagination.value;
    return total ? `Affichage de ${from} à ${to} sur ${total} client(s)` : 'Aucun client à afficher';
});

const kpis = computed(() => [
    {
        label: 'Total Clients',
        valeur: compteurs.value.total,
        hint: 'Fiches enregistrées',
        icon: UsersRound,
        tileClass: 'bg-indigo-50 text-indigo-600',
    },
    {
        label: 'Taxables',
        valeur: compteurs.value.taxable,
        hint: 'Assujettis à la TVA',
        icon: BadgeCheck,
        tileClass: 'bg-emerald-50 text-emerald-600',
    },
    {
        label: 'Exonérés',
        valeur: compteurs.value.exonere,
        hint: 'Sans TVA ni précompte',
        icon: ShieldCheck,
        tileClass: 'bg-violet-50 text-violet-600',
    },
    {
        label: 'Export',
        valeur: compteurs.value.export,
        hint: 'Clients à l’international',
        icon: Globe,
        tileClass: 'bg-amber-50 text-amber-600',
    },
    {
        label: 'Autres',
        valeur: compteurs.value.autre,
        hint: 'Catégorie diverse',
        icon: Tags,
        tileClass: 'bg-sky-50 text-sky-600',
    },
]);

const clientActionsOuvert = computed(() => {
    if (openActionsMenuId.value === null) {
        return null;
    }

    return clients.value.find((client) => String(client?.id) === String(openActionsMenuId.value)) || null;
});

const detailSections = computed(() => {
    const client = selectedClient.value;
    if (!client) {
        return [];
    }

    return [
        {
            titre: 'Informations principales',
            icon: UserRound,
            champs: [
                { label: 'Code comptable', valeur: client.code || 'N/A', mono: true, accent: true },
                { label: 'Nom', valeur: client.nom || 'N/A' },
                { label: 'Abrégé', valeur: client.abrege || 'N/A' },
                {
                    label: 'Type',
                    valeur: getTypeLabel(client.type),
                    badgeClass: getTypeBadgeClass(client.type),
                },
                { label: 'Catégorie', valeur: client.categorie || 'Non définie' },
                { label: 'Téléphone', valeur: client.telephone || 'N/A' },
                { label: 'Email', valeur: client.email || 'N/A' },
                { label: 'NUI', valeur: client.nui || 'N/A', mono: true },
            ],
        },
        {
            titre: 'Informations financières',
            icon: Wallet,
            champs: [
                { label: 'Remise', valeur: `${displayNumber(client.remise || 0)}%` },
                {
                    label: 'Taux TVA',
                    valeur: client.taux_tva ? `${displayNumber(client.taux_tva.taux_tva)}% (${client.taux_tva.libelle})` : 'N/A',
                },
                {
                    label: 'Taux Précompte',
                    valeur: client.taux_precompte
                        ? `${displayNumber(client.taux_precompte.taux_precompte)}% (${client.taux_precompte.libelle})`
                        : 'N/A',
                },
                { label: 'Délai échéance', valeur: `${client.delai_echeance || 30} jours` },
                { label: 'Solde initial', valeur: formatMontant(client.solde || 0) },
                { label: 'Crédit autorisé', valeur: formatMontant(client.credit || 0) },
                { label: 'Plafond crédit', valeur: formatMontant(client.plafond_credit || 0) },
                {
                    label: 'Export',
                    valeur: client.is_export ? 'Export (exonéré)' : 'Local',
                    badgeClass: client.is_export
                        ? 'bg-amber-50 text-amber-700 ring-1 ring-amber-200/70'
                        : 'bg-slate-100 text-slate-600 ring-1 ring-slate-200',
                },
            ],
        },
        {
            titre: 'Adresse',
            icon: MapPin,
            champs: [
                { label: 'Adresse', valeur: client.adresse || 'N/A', large: true },
                { label: 'Ville', valeur: client.ville?.nom || 'N/A' },
                { label: 'BP', valeur: client.bp || 'N/A' },
                { label: 'Lieu de livraison', valeur: client.lieu_de_livraison || 'N/A', large: true },
            ],
        },
        {
            titre: 'Autres informations',
            icon: FileText,
            champs: [
                { label: 'Commercial assigné', valeur: client.commercial || 'N/A' },
                { label: 'Transporteur', valeur: client.transporteur || 'N/A' },
                { label: 'Mode de livraison', valeur: client.mode_livraison || 'N/A' },
                { label: 'Catégorie comptable', valeur: client.categorie_comptable || 'N/A' },
                { label: 'Info libre facture', valeur: client.info_libre_facture || 'N/A', large: true },
            ],
        },
        {
            titre: 'Traçabilité',
            icon: Clock,
            champs: [
                { label: 'Créé le', valeur: formatDate(client.created_at) },
                { label: 'Modifié le', valeur: formatDate(client.updated_at) },
                {
                    label: 'Créé par',
                    valeur: client.created_by_name || client.created_by?.name || 'Non disponible',
                },
                {
                    label: 'Modifié par',
                    valeur: client.updated_by_name || client.updated_by?.name || 'Non disponible',
                },
            ],
        },
    ];
});

// Formulaire
const form = ref({
    code: '',
    nom: '',
    abrege: '',
    type: 'societe',
    categorie: '',
    remise: 0,
    commercial: '',
    transporteur: '',
    adresse: '',
    ville_id: '',
    lieu_de_livraison: '',
    telephone: '',
    email: '',
    nui: '',
    rcc: '',
    bp: '',
    info_libre_facture: '',
    mode_livraison: '',
    categorie_comptable: '',
    solde: 0,
    delai_echeance: 30,
    credit: 0,
    plafond_credit: 0,
    taux_tva_id: '',
    taux_precompte_id: '',
    is_export: false,
    nom_contact: '',
    tel_contact: '',
    adresse_contact: '',
    mail_contact: '',
});

// Fonctions utilitaires
const getTypeLabel = (type) => {
    const labels = {
        societe: 'Société',
        commercial: 'Commercial',
        comptoire: 'Comptoire',
    };
    return labels[type] || type;
};

const getTypeBadgeClass = (type) => {
    const classes = {
        societe: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/70',
        commercial: 'bg-violet-50 text-violet-700 ring-1 ring-violet-200/70',
        comptoire: 'bg-amber-50 text-amber-700 ring-1 ring-amber-200/70',
    };
    return classes[type] || 'bg-slate-100 text-slate-600 ring-1 ring-slate-200';
};

const getCategorieBadgeClass = (categorie) => {
    const classes = {
        taxable: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/70',
        exonere: 'bg-violet-50 text-violet-700 ring-1 ring-violet-200/70',
        export: 'bg-amber-50 text-amber-700 ring-1 ring-amber-200/70',
        autre: 'bg-sky-50 text-sky-700 ring-1 ring-sky-200/70',
    };
    return classes[categorie] || 'bg-slate-100 text-slate-600 ring-1 ring-slate-200';
};

const getCategorieClientLabel = (categorie) => {
    const labels = {
        particulier: '👤 Particulier',
        professionnel: '🏢 Professionnel',
        gros_client: '💼 Gros Client',
        distributeur: '🚚 Distributeur',
        tous: '🌍 Tous',
    };
    return labels[categorie] || categorie;
};

const getTypeTvaLabel = (type) => {
    const labels = {
        standard: '🟢 Standard',
        reduit: '🟡 Réduit',
        super_reduit: '🟠 Super Réduit',
        zero: '⚪ Zéro',
        exonere: '🔵 Exonéré',
    };
    return labels[type] || type;
};

const getTypePrecompteLabel = (type) => {
    const labels = {
        standard: '🟢 Standard',
        reduit: '🟡 Réduit',
        exonere: '🔵 Exonéré',
        special: '🟠 Spécial',
    };
    return labels[type] || type;
};

const initialesClient = (client) => {
    return (client?.nom || '?')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((mot) => mot.charAt(0).toUpperCase())
        .join('');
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
        return SlidersHorizontal;
    }
    return tri.value.direction === 'asc' ? ChevronUp : ChevronDown;
}

function positionActionsMenu() {
    const rect = ancreMenuActions?.getBoundingClientRect?.();
    if (!rect) {
        return;
    }

    const largeurMenu = 240;
    const marge = 8;
    const hauteurEstimee = 220;
    const left = Math.min(Math.max(marge, rect.right - largeurMenu), window.innerWidth - largeurMenu - marge);
    const top = rect.bottom + hauteurEstimee > window.innerHeight ? Math.max(marge, rect.top - hauteurEstimee - 6) : rect.bottom + 6;

    actionsMenuPosition.value = { top, left };
}

function toggleActionsMenu(id, event) {
    if (String(openActionsMenuId.value) === String(id)) {
        closeActionsMenu();
        return;
    }

    openActionsMenuId.value = id;
    ancreMenuActions = event?.currentTarget || null;
    positionActionsMenu();
}

function closeActionsMenu() {
    openActionsMenuId.value = null;
    ancreMenuActions = null;
}

function synchroniserMenuActions() {
    if (openActionsMenuId.value !== null) {
        positionActionsMenu();
    }
}

function allerPage(page) {
    if (page < 1 || page > pagination.value.last_page || page === pagination.value.current_page) {
        return;
    }

    if (minuteurFiltres) {
        clearTimeout(minuteurFiltres);
        minuteurFiltres = null;
    }
    pagination.value.current_page = page;
}

let identifiantRequete = 0;
let minuteurFiltres = null;
let ancreMenuActions = null;

const dateDuJour = () => {
    const maintenant = new Date();
    const mois = String(maintenant.getMonth() + 1).padStart(2, '0');
    const jour = String(maintenant.getDate()).padStart(2, '0');
    return `${maintenant.getFullYear()}-${mois}-${jour}`;
};

// Une seule requête paginée (10 clients) remplace le chargement de tout le répertoire.
const chargerClients = async () => {
    const requete = ++identifiantRequete;
    isLoading.value = true;

    try {
        const params = {
            paginate: 1,
            page: pagination.value.current_page,
            per_page: 10,
            tri: tri.value.colonne,
            direction: tri.value.direction,
        };

        if (filtres.value.nom) params.recherche = filtres.value.nom;
        if (filtres.value.type) params.type = filtres.value.type;
        if (filtres.value.categorie) params.categorie = filtres.value.categorie;
        if (filtres.value.code) params.code = filtres.value.code;
        if (filtres.value.tva) params.tva = filtres.value.tva;
        if (filtres.value.precompte) params.precompte = filtres.value.precompte;
        if (filtres.value.date_creation) params.date_creation = filtres.value.date_creation;

        if (isCreateMode.value && !filtres.value.afficher_tous && !filtres.value.date_creation) {
            params.date_creation = dateDuJour();
        }

        const response = await axiosInstance.get('/clients', { params });
        if (requete !== identifiantRequete) {
            return;
        }

        clients.value = Array.isArray(response.data?.data) ? response.data.data : [];
        const meta = response.data?.meta || {};
        pagination.value = { ...pagination.value, ...meta };
        compteurs.value = { ...compteurs.value, ...(meta.counts || {}) };

        if (pagination.value.last_page > 0 && pagination.value.current_page > pagination.value.last_page) {
            pagination.value.current_page = pagination.value.last_page;
        }
    } catch (error) {
        if (requete !== identifiantRequete) {
            return;
        }
        console.error('Erreur lors du chargement des clients:', error);
        clients.value = [];
        if (window.$toast) {
            window.$toast.error('Erreur lors du chargement des clients');
        }
    } finally {
        if (requete === identifiantRequete) {
            isLoading.value = false;
        }
    }
};

const planifierChargement = () => {
    pagination.value.current_page = 1;
    if (minuteurFiltres) {
        clearTimeout(minuteurFiltres);
    }
    minuteurFiltres = setTimeout(() => {
        minuteurFiltres = null;
        chargerClients();
    }, 200);
};

// Chargement des données pour le formulaire
const chargerDonneesFormulaire = async () => {
    try {
        const response = await axiosInstance.get('/clients/form-data');

        tauxRemises.value = response.data.taux_remises || [];
        tauxTva.value = response.data.taux_tva || [];
        tauxPrecomptes.value = response.data.taux_precomptes || [];
        commerciaux.value = response.data.commerciaux || [];
        transporteurs.value = response.data.transporteurs || [];
        villes.value = response.data.villes || [];
        donneesFormulaireChargees.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement des données du formulaire:', error);
    }
};

const chargerDonneesAuBesoin = async () => {
    if (donneesFormulaireChargees.value) {
        return;
    }

    chargementFormulaire.value = true;
    try {
        await Promise.all([chargerDonneesFormulaire(), chargerCodeBase()]);
    } finally {
        chargementFormulaire.value = false;
    }
};

const getMontantRemiseFormate = (remise) => {
    if (remise.montant_remise_formate) {
        return remise.montant_remise_formate;
    }

    switch (remise.type_remise) {
        case 'pourcentage':
            return remise.taux_remise + '%';
        case 'montant_fixe':
            return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XOF' }).format(remise.taux_remise);
        case 'quantite':
            return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XOF' }).format(remise.taux_remise) + '/unité';
        default:
            return remise.taux_remise;
    }
};

const gererCategorie = () => {
    form.value.categorie = selectedCategorie.value;

    if (selectedCategorie.value === 'export') {
        form.value.is_export = true;
        const tauxTvaExonere = tauxTva.value.find((tva) => tva.type_tva === 'exonere' || tva.taux_tva === 0);
        const tauxPrecompteExonere = tauxPrecomptes.value.find(
            (precompte) => precompte.type_precompte === 'exonere' || precompte.taux_precompte === 0,
        );

        if (tauxTvaExonere) {
            form.value.taux_tva_id = tauxTvaExonere.id;
        }
        if (tauxPrecompteExonere) {
            form.value.taux_precompte_id = tauxPrecompteExonere.id;
        }
    } else if (selectedCategorie.value === 'exonere') {
        form.value.is_export = false;
        form.value.taux_tva_id = '';
        form.value.taux_precompte_id = '';
    } else {
        form.value.is_export = false;
    }

    genererCodeComplet();
};

const getSelectedRemiseInfo = () => {
    if (!selectedRemiseId.value) {
        return '';
    }

    const remise = tauxRemises.value.find((r) => r.id == selectedRemiseId.value);
    if (!remise) {
        return '';
    }

    return `${remise.libelle} - ${getMontantRemiseFormate(remise)} (${getCategorieClientLabel(remise.categorie_client)})`;
};

const appliquerRemise = () => {
    if (selectedRemiseId.value && selectedRemiseId.value !== '') {
        const remise = tauxRemises.value.find((r) => r.id == selectedRemiseId.value);

        if (remise) {
            if (remise.type_remise === 'pourcentage') {
                form.value.remise = remise.taux_remise;
            } else {
                const message =
                    `Remise sélectionnée: ${remise.libelle}\n` +
                    `Type: ${remise.type_remise}\n` +
                    `Valeur: ${getMontantRemiseFormate(remise)}\n` +
                    `Catégorie: ${getCategorieClientLabel(remise.categorie_client)}\n\n` +
                    `Note: Cette remise sera appliquée lors de la facturation selon les conditions définies.`;
                alert(message);
                form.value.remise = 0;
            }
        }
    } else {
        form.value.remise = 0;
    }
};

const genererCodeComplet = () => {
    if (!codeBase.value) {
        form.value.code = '';
        return;
    }

    if (!selectedCategorie.value) {
        form.value.code = '';
        return;
    }

    let codeComplet = codeBase.value;

    if (selectedCategorie.value === 'taxable') {
        codeComplet += '1';
    } else if (selectedCategorie.value === 'exonere') {
        codeComplet += '2';
    } else if (selectedCategorie.value === 'export') {
        codeComplet += '3';
    } else if (selectedCategorie.value === 'autre') {
        codeComplet += '4';
    } else {
        codeComplet += '1';
    }

    if (referenceClient.value && referenceClient.value.trim()) {
        const reference = referenceClient.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        codeComplet += reference;
    }

    form.value.code = codeComplet;
};

const nouveauFormulaire = () => ({
    code: '',
    nom: '',
    abrege: '',
    type: 'societe',
    categorie: '',
    remise: 0,
    commercial: '',
    transporteur: '',
    adresse: '',
    ville_id: '',
    lieu_de_livraison: '',
    telephone: '',
    email: '',
    nui: '',
    rcc: '',
    bp: '',
    info_libre_facture: '',
    mode_livraison: '',
    categorie_comptable: '',
    solde: 0,
    delai_echeance: 30,
    credit: 0,
    plafond_credit: 0,
    taux_tva_id: '',
    taux_precompte_id: '',
    is_export: false,
    nom_contact: '',
    tel_contact: '',
    adresse_contact: '',
    mail_contact: '',
});

const chargerClientComplet = async (client) => {
    if (!client?.id) {
        return client;
    }

    clientCompletEnChargement.value = client.id;
    try {
        const response = await axiosInstance.get(`/clients/${client.id}`);
        return response.data || client;
    } catch (error) {
        console.error('Erreur lors du chargement du client:', error);
        return client;
    } finally {
        clientCompletEnChargement.value = null;
    }
};

const ouvrirEdition = async (client) => {
    if (isConsultationMode.value) {
        return;
    }

    const clientComplet = await chargerClientComplet(client);
    ouvrirFormulaire('edition', clientComplet);
};

const ouvrirFormulaire = (mode, client = null) => {
    if (isConsultationMode.value) {
        return;
    }

    void chargerDonneesAuBesoin();
    formMode.value = mode;
    selectedClient.value = client;

    if (mode === 'edition' && client) {
        form.value = { ...client };
        if (client.code && client.code.length > 4) {
            referenceClient.value = client.code.substring(5) || '';
        } else {
            referenceClient.value = '';
        }
        selectedRemiseId.value = '';
        if (client.categorie) {
            const categorieMap = {
                taxable: 'taxable',
                exonere: 'exonere',
                export: 'export',
                autre: 'autre',
            };
            selectedCategorie.value = categorieMap[client.categorie] || client.categorie;
        } else {
            selectedCategorie.value = '';
        }
    } else {
        form.value = nouveauFormulaire();
        referenceClient.value = '';
        selectedRemiseId.value = '';
        selectedCategorie.value = '';
        genererCodeComplet();
    }
    showModal.value = true;
};

const fermerModal = () => {
    showModal.value = false;
    selectedClient.value = null;
};

const chargerCodeBase = async () => {
    try {
        const response = await axiosInstance.get('/comptabilite/regles');
        if (response.data && response.data.compte_client_base) {
            codeBase.value = '4111';
        }
    } catch (error) {
        console.error('Erreur lors du chargement du code de base:', error);
        codeBase.value = '4111';
    }
};

const validerFormulaire = () => {
    const erreurs = [];

    if (!form.value.nom || form.value.nom.trim() === '') {
        erreurs.push('Le nom du client est obligatoire');
    }

    if (!form.value.telephone || form.value.telephone.trim() === '') {
        erreurs.push('Le numéro de téléphone est obligatoire');
    }

    if (!form.value.adresse || form.value.adresse.trim() === '') {
        erreurs.push("L'adresse est obligatoire");
    }

    if (!form.value.nui || form.value.nui.trim() === '') {
        erreurs.push("Le NUI (Numéro Unique d'Identification) est obligatoire");
    }

    if (!form.value.ville_id || form.value.ville_id === '') {
        erreurs.push('La ville est obligatoire');
    }

    if (!form.value.type || form.value.type === '') {
        erreurs.push('Le type de client est obligatoire');
    }

    if (
        (selectedCategorie.value === 'taxable' || selectedCategorie.value === 'autre') &&
        (!form.value.taux_tva_id || form.value.taux_tva_id === '')
    ) {
        erreurs.push('Le taux de TVA est obligatoire pour les clients taxables et autres');
    }

    if (
        (selectedCategorie.value === 'taxable' || selectedCategorie.value === 'autre') &&
        (!form.value.taux_precompte_id || form.value.taux_precompte_id === '')
    ) {
        erreurs.push('Le taux de précompte est obligatoire pour les clients taxables et autres');
    }

    if (!form.value.delai_echeance || form.value.delai_echeance === '') {
        erreurs.push("Le délai d'échéance est obligatoire");
    }

    if (referenceClient.value && referenceClient.value.trim() !== '') {
        const reference = referenceClient.value.replace(/[^A-Z0-9]/g, '');
        if (reference.length < 2) {
            erreurs.push('La référence doit contenir au moins 2 caractères (lettres ou chiffres)');
        }
    }

    if (form.value.remise && (form.value.remise < 0 || form.value.remise > 100)) {
        erreurs.push('La remise doit être comprise entre 0 et 100%');
    }

    if (form.value.credit && form.value.credit < 0) {
        erreurs.push('Le crédit autorisé ne peut pas être négatif');
    }

    if (form.value.plafond_credit && form.value.plafond_credit < 0) {
        erreurs.push('Le plafond de crédit ne peut pas être négatif');
    }

    return erreurs;
};

const enregistrer = async () => {
    try {
        const erreurs = validerFormulaire();
        if (erreurs.length > 0) {
            alert('Erreurs de validation:\n' + erreurs.join('\n'));
            return;
        }

        const selectedVille = villes.value?.find((v) => String(v?.id) === String(form.value.ville_id));
        const selectedTauxTva = tauxTva.value?.find((t) => String(t?.id) === String(form.value.taux_tva_id));
        const selectedTauxPrecompte = tauxPrecomptes.value?.find((t) => String(t?.id) === String(form.value.taux_precompte_id));
        const donnees = {
            ...form.value,
            ville_uuid: selectedVille?.uuid ?? null,
            taux_tva_uuid: selectedTauxTva?.uuid ?? null,
            taux_precompte_uuid: selectedTauxPrecompte?.uuid ?? null,
            remise: parseFloat(form.value.remise) || 0,
            delai_echeance: parseInt(form.value.delai_echeance) || 30,
            credit: parseFloat(form.value.credit) || 0,
            plafond_credit: parseFloat(form.value.plafond_credit) || 0,
            solde: parseFloat(form.value.solde) || 0,
        };

        if (formMode.value === 'add') {
            await axiosInstance.post('/clients', donnees);
        } else if (formMode.value === 'edition') {
            await axiosInstance.put(`/clients/${selectedClient.value.id}`, donnees);
        }

        fermerModal();
        if (pagination.value.current_page !== 1) {
            pagination.value.current_page = 1;
        } else {
            await chargerClients();
        }
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);

        let messageErreur = 'Erreur lors de la sauvegarde du client.';

        if (error.response) {
            const data = error.response.data;

            if (data.errors) {
                const erreursValidation = Object.values(data.errors).flat();
                messageErreur = 'Erreurs de validation:\n' + erreursValidation.join('\n');
            } else if (data.message) {
                messageErreur = data.message;
            } else {
                messageErreur = `Erreur ${error.response.status}: ${error.response.statusText}`;
            }
        } else if (error.request) {
            messageErreur = 'Impossible de contacter le serveur. Vérifiez votre connexion.';
        } else {
            messageErreur = 'Erreur de configuration: ' + error.message;
        }

        alert(messageErreur);
    }
};

const supprimerClient = async (id) => {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce client ?')) {
        try {
            await axiosInstance.delete(`/clients/${id}`);
            const dernierePage =
                pagination.value.current_page > 1 && pagination.value.total - 1 <= (pagination.value.current_page - 1) * pagination.value.per_page;
            if (dernierePage) {
                pagination.value.current_page -= 1;
            } else {
                await chargerClients();
            }
        } catch (error) {
            console.error('Erreur lors de la suppression:', error);
            alert('Erreur lors de la suppression du client.');
        }
    }
};

const exporter = (format) => {
    const params = new URLSearchParams();
    if (filtres.value.nom) params.append('nom', filtres.value.nom);
    if (filtres.value.type) params.append('type', filtres.value.type);
    if (filtres.value.categorie) params.append('categorie', filtres.value.categorie);
    if (filtres.value.code) params.append('code', filtres.value.code);
    if (filtres.value.tva) params.append('tva', filtres.value.tva);
    if (filtres.value.precompte) params.append('precompte', filtres.value.precompte);
    if (filtres.value.date_creation) params.append('date_creation', filtres.value.date_creation);

    if (isCreateMode.value && !filtres.value.afficher_tous && !filtres.value.date_creation) {
        params.append('date_creation', dateDuJour());
    }

    const query = params.toString();
    window.open(getDownloadUrl(`/export/clients.${format}${query ? `?${query}` : ''}`), '_blank');
};

const filtrerClients = () => {
    planifierChargement();
};

const voirDetails = async (client) => {
    const clientComplet = await chargerClientComplet(client);
    if (isConsultationMode.value) {
        selectedClient.value = clientComplet;
        showDetailsModal.value = true;
    } else {
        ouvrirFormulaire('edition', clientComplet);
    }
};

const imprimerDetails = async (client) => {
    if (!client || !client.id) {
        console.error("Client invalide pour l'impression");
        return;
    }

    try {
        const url = getDownloadUrl(`/api/clients/${client.id}/pdf`);
        const response = await axiosInstance.get(url, { responseType: 'blob' });

        const blob = new Blob([response.data], { type: 'application/pdf' });
        const downloadUrl = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = downloadUrl;
        link.download = `client_${client.code}_${new Date().toISOString().split('T')[0]}.pdf`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        window.URL.revokeObjectURL(downloadUrl);
    } catch (error) {
        console.error('❌ Erreur lors du téléchargement du PDF:', error);
        alert('Erreur lors du téléchargement du PDF. Veuillez réessayer.');
    }
};

const handleAfficherTousChange = () => {
    if (filtres.value.afficher_tous) {
        filtres.value.date_creation = '';
    }
};

const formatMontant = (montant) => {
    if (!montant && montant !== 0) {
        return '0 FCFA';
    }
    return (
        new Intl.NumberFormat('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2,
        }).format(montant) + ' FCFA'
    );
};

const formatDate = (date) => {
    if (!date) {
        return 'N/A';
    }
    const d = new Date(date);
    return d.toLocaleDateString('fr-FR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const reinitialiserFiltres = () => {
    filtres.value = {
        nom: '',
        type: '',
        categorie: '',
        code: '',
        tva: '',
        precompte: '',
        date_creation: '',
        afficher_tous: false,
    };
};

watch(
    [() => form.value.is_export, () => selectedCategorie.value, () => form.value.taux_tva_id],
    () => {
        if (showModal.value) {
            genererCodeComplet();
        }
    },
    { deep: true },
);

watch(
    [
        () => filtres.value.nom,
        () => filtres.value.type,
        () => filtres.value.categorie,
        () => filtres.value.code,
        () => filtres.value.tva,
        () => filtres.value.precompte,
        () => filtres.value.date_creation,
        () => filtres.value.afficher_tous,
        () => tri.value.colonne,
        () => tri.value.direction,
    ],
    () => {
        planifierChargement();
    },
);

watch(
    () => pagination.value.current_page,
    () => {
        chargerClients();
    },
);

// Synchronisation entre fenêtres : seul le répertoire affiché est rechargé.
useDataRefresh(['clients', 'commerciaux', 'agences', 'villes', 'remises', 'tva', 'precomptes', 'comptabilite'], async () => {
    await chargerClients();
    if (donneesFormulaireChargees.value) {
        await Promise.all([chargerDonneesFormulaire(), chargerCodeBase()]);
    }
});

onMounted(async () => {
    if (isCreateMode.value) {
        filtres.value.afficher_tous = false;
    }

    window.addEventListener('scroll', synchroniserMenuActions, true);
    window.addEventListener('resize', synchroniserMenuActions);
    await chargerClients();
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', synchroniserMenuActions, true);
    window.removeEventListener('resize', synchroniserMenuActions);
    if (minuteurFiltres) {
        clearTimeout(minuteurFiltres);
    }
});
</script>
