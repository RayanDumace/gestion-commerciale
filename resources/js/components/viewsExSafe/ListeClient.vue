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
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-200 bg-white px-3 py-2 text-[11px] font-semibold text-indigo-600 transition hover:border-indigo-300 hover:bg-indigo-50"
                        title="Exporter le plan tiers clients (PDF ou CSV)"
                        @click="planTiersOpen = true"
                    >
                        <BookOpen class="h-3.5 w-3.5" />
                        Plan tiers
                    </button>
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
                                            normaliserCategorie(client.categorie) === 'export'
                                                ? 'bg-amber-50 text-amber-700 ring-1 ring-amber-200/70'
                                                : 'bg-slate-100 text-slate-600 ring-1 ring-slate-200'
                                        "
                                    >
                                        <Globe v-if="normaliserCategorie(client.categorie) === 'export'" class="h-3 w-3" />
                                        <MapPin v-else class="h-3 w-3" />
                                        {{ normaliserCategorie(client.categorie) === 'export' ? 'Export' : 'Local' }}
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
                                    <Globe v-if="normaliserCategorie(client.categorie) === 'export'" class="h-3 w-3 text-amber-500" />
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

        <!-- Modal de confirmation de suppression -->
        <Teleport to="body">
            <div
                v-if="showDeleteModal"
                class="fixed inset-0 z-[2500] flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
                @click.self="showDeleteModal = false"
            >
                <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
                    <div class="flex items-start gap-3 border-b border-slate-100 px-6 py-5">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                            <Trash2 class="h-5 w-5" />
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-slate-900">Supprimer le client</h2>
                            <p class="mt-1 text-sm text-slate-500">
                                Cette action est irréversible. Confirmez la suppression de
                                <span class="font-semibold text-slate-700">{{ clientASupprimer?.nom || 'ce client' }}</span
                                >.
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-col-reverse justify-end gap-3 px-6 py-4 sm:flex-row">
                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                            @click="showDeleteModal = false"
                        >
                            Annuler
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-rose-600/20 transition hover:bg-rose-700"
                            @click="confirmerSuppression()"
                        >
                            <Trash2 class="h-4 w-4" />
                            Supprimer
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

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
                        <!-- Navigation par volets -->
                        <div
                            class="sticky top-0 z-10 flex gap-1 overflow-x-auto rounded-xl border border-slate-200 bg-white/95 p-1.5 shadow-sm backdrop-blur"
                        >
                            <button
                                v-for="tab in formTabs"
                                :key="tab.id"
                                type="button"
                                class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg px-3 py-2.5 text-sm font-semibold whitespace-nowrap transition"
                                :class="
                                    activeFormTab === tab.id
                                        ? 'bg-indigo-600 text-white shadow-sm'
                                        : 'text-slate-500 hover:bg-slate-100 hover:text-slate-700'
                                "
                                @click="activeFormTab = tab.id"
                            >
                                <component :is="tab.icon" class="h-4 w-4" />
                                {{ tab.label }}
                            </button>
                        </div>

                        <!-- ============ VOLET IDENTITÉ ============ -->
                        <div v-if="activeFormTab === 'identite'" class="space-y-4">
                            <div :class="sectionClass">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600">
                                        <UserRound class="h-4 w-4" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-800">Identité du client</h3>
                                        <p class="text-[11px] text-slate-400">Informations légales et administratives du client.</p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div>
                                        <label :class="labelClass">Nom <span class="text-rose-500">*</span></label>
                                        <input v-model="form.nom" type="text" required :class="inputClass" placeholder="Nom complet du client" />
                                        <p class="mt-1 text-[11px] text-slate-400">Nom complet de l'entreprise ou du client</p>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Raison sociale</label>
                                        <input v-model="form.raison_sociale" type="text" :class="inputClass" placeholder="Raison sociale légale" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Sigle</label>
                                        <input v-model="form.sigle" type="text" :class="inputClass" placeholder="Ex : CIMENCAM" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Abrégé</label>
                                        <input v-model="form.abrege" type="text" :class="inputClass" placeholder="Nom abrégé du client" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Type <span class="text-rose-500">*</span></label>
                                        <select v-model="form.type" required :class="inputClass">
                                            <option value="">Sélectionner un type</option>
                                            <option v-for="option in typeOptions" :key="option.value" :value="option.value">
                                                {{ option.label }}
                                            </option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Forme juridique</label>
                                        <select v-model="form.forme_juridique" :class="inputClass">
                                            <option value="">-- Sélectionner --</option>
                                            <option value="SARL">SARL</option>
                                            <option value="SA">SA</option>
                                            <option value="SAS">SAS</option>
                                            <option value="SASU">SASU</option>
                                            <option value="EURL">EURL</option>
                                            <option value="EI">Entreprise individuelle</option>
                                            <option value="GIE">GIE</option>
                                            <option value="Association">Association</option>
                                            <option value="Administration">Administration</option>
                                            <option value="Particulier">Particulier</option>
                                            <option value="Autre">Autre</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Secteur d'activité</label>
                                        <input
                                            v-model="form.secteur_activite"
                                            type="text"
                                            :class="inputClass"
                                            placeholder="Ex : Commerce, BTP, Industrie..."
                                        />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Date de création</label>
                                        <input v-model="form.date_creation_entreprise" type="date" :class="inputClass" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Capital social (FCFA)</label>
                                        <input
                                            v-model.number="form.capital_social"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :class="inputClass"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Statut du client</label>
                                        <select v-model="form.statut_client" :class="inputClass">
                                            <option value="actif">Actif</option>
                                            <option value="prospect">Prospect</option>
                                            <option value="suspendu">Suspendu</option>
                                            <option value="bloque">Bloqué</option>
                                            <option value="inactif">Inactif</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Langue</label>
                                        <select v-model="form.langue" :class="inputClass">
                                            <option value="fr">Français</option>
                                            <option value="en">Anglais</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Devise</label>
                                        <select v-model="form.devise" :class="inputClass">
                                            <option value="XAF">FCFA (XAF)</option>
                                            <option value="EUR">Euro (EUR)</option>
                                            <option value="USD">Dollar (USD)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div :class="sectionClass">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-600">
                                        <IdCard class="h-4 w-4" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-800">Identification légale</h3>
                                        <p class="text-[11px] text-slate-400">Références fiscales et registres officiels.</p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div>
                                        <label :class="labelClass">NUI <span class="text-rose-500">*</span></label>
                                        <input
                                            v-model="form.nui"
                                            type="text"
                                            required
                                            :class="inputClass"
                                            placeholder="Numéro Unique d'Identification"
                                        />
                                    </div>
                                    <div>
                                        <label :class="labelClass">SIRET</label>
                                        <input v-model="form.siret" type="text" :class="inputClass" placeholder="Numéro SIRET" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">RCCM</label>
                                        <input v-model="form.rcc" type="text" :class="inputClass" placeholder="Registre du commerce" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Numéro contribuable</label>
                                        <input v-model="form.numero_contribuable" type="text" :class="inputClass" placeholder="Numéro fiscal" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">CNPS</label>
                                        <input v-model="form.num_cnps" type="text" :class="inputClass" placeholder="Numéro CNPS" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Référence externe</label>
                                        <input
                                            v-model="form.reference_externe"
                                            type="text"
                                            :class="inputClass"
                                            placeholder="Référence ERP / partenaire"
                                        />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Code client</label>
                                        <input v-model="form.code_client" type="text" :class="inputClass" placeholder="Code client interne" />
                                    </div>
                                </div>
                            </div>

                            <div :class="sectionClass">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-100 text-sky-600">
                                        <Hash class="h-4 w-4" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-800">Compte comptable</h3>
                                        <p class="text-[11px] text-slate-400">Codification et rattachement comptable du client.</p>
                                    </div>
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
                                        />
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
                                            :placeholder="
                                                formMode === 'add' ? 'Code généré automatiquement' : form.code || 'Code comptable du client'
                                            "
                                        />
                                        <p v-if="verificationCodeEnCours" class="mt-1 text-[11px] text-slate-400">Vérification du code…</p>
                                        <p v-else-if="codeExiste" class="mt-1 flex items-center gap-1 text-[11px] font-medium text-rose-600">
                                            <AlertTriangle class="h-3 w-3" />
                                            Ce code existe déjà{{ codeExisteClient?.nom ? ` pour le client « ${codeExisteClient.nom} »` : '' }}.
                                            Modifiez la référence pour obtenir un code unique.
                                        </p>
                                        <p v-else-if="form.code" class="mt-1 text-[11px] font-medium text-emerald-600">Code disponible.</p>
                                    </div>
                                    <div class="relative md:col-span-2">
                                        <label :class="labelClass">Compte collectif</label>
                                        <input
                                            v-model="compteCollectifRecherche"
                                            type="text"
                                            :class="inputClass"
                                            placeholder="Rechercher un compte collectif par numéro ou libellé..."
                                            @focus="compteCollectifOuvert = true"
                                            @input="compteCollectifOuvert = true"
                                        />
                                        <p v-if="form.compte_collectif" class="mt-1 text-[11px] text-slate-400">
                                            {{ libelleCompteCollectif }}
                                        </p>
                                        <div v-if="compteCollectifOuvert" class="fixed inset-0 z-10" @click="compteCollectifOuvert = false"></div>
                                        <div
                                            v-if="compteCollectifOuvert"
                                            class="absolute z-20 mt-1 max-h-56 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white py-1 shadow-xl"
                                        >
                                            <button
                                                v-for="compte in comptesCollectifsFiltres"
                                                :key="compte.numero"
                                                type="button"
                                                class="flex w-full items-start gap-2 px-3 py-2 text-left transition hover:bg-indigo-50"
                                                @click="choisirCompteCollectif(compte)"
                                            >
                                                <span class="font-mono text-xs font-semibold text-indigo-600">{{ compte.numero }}</span>
                                                <span class="truncate text-sm text-slate-700">{{ compte.libelle }}</span>
                                            </button>
                                            <p v-if="comptesCollectifsFiltres.length === 0" class="px-3 py-3 text-xs text-slate-500">
                                                Aucun compte ne correspond à votre recherche.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div :class="sectionClass">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-rose-100 text-rose-600">
                                        <NotebookPen class="h-4 w-4" />
                                    </span>
                                    <h3 class="text-sm font-bold text-slate-800">Notes internes</h3>
                                </div>
                                <textarea
                                    v-model="form.notes_internes"
                                    rows="3"
                                    :class="inputClass"
                                    placeholder="Notes internes sur le client (non imprimées sur les documents)..."
                                ></textarea>
                            </div>
                        </div>

                        <!-- ============ VOLET COORDONNÉES ============ -->
                        <div v-if="activeFormTab === 'coordonnees'" class="space-y-4">
                            <div :class="sectionClass">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-600">
                                        <MapPin class="h-4 w-4" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-800">Adresse principale</h3>
                                        <p class="text-[11px] text-slate-400">Localisation géographique et postale du client.</p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div class="md:col-span-2">
                                        <label :class="labelClass">Adresse <span class="text-rose-500">*</span></label>
                                        <input
                                            v-model="form.adresse"
                                            type="text"
                                            required
                                            :class="inputClass"
                                            placeholder="Adresse complète du client"
                                        />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Ville <span class="text-rose-500">*</span></label>
                                        <select v-model="form.ville_id" required :class="inputClass">
                                            <option value="">-- Sélectionner une ville --</option>
                                            <option v-for="ville in villes" :key="ville.id" :value="ville.id">
                                                {{ ville.nom }}
                                                {{ ville.pays ? `(${ville.pays})` : '' }}
                                            </option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Pays</label>
                                        <input v-model="form.pays" type="text" :class="inputClass" placeholder="Ex : Cameroun" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Région</label>
                                        <input v-model="form.region" type="text" :class="inputClass" placeholder="Ex : Littoral" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Département</label>
                                        <input v-model="form.departement" type="text" :class="inputClass" placeholder="Ex : Wouri" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Quartier</label>
                                        <input v-model="form.quartier" type="text" :class="inputClass" placeholder="Quartier" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Rue</label>
                                        <input v-model="form.rue" type="text" :class="inputClass" placeholder="Rue / avenue" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Code postal</label>
                                        <input v-model="form.code_postal" type="text" :class="inputClass" placeholder="Code postal" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">BP</label>
                                        <input v-model="form.bp" type="text" :class="inputClass" placeholder="Ex : BP 1234 Yaoundé" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Coordonnées GPS</label>
                                        <input v-model="form.coordonnees_gps" type="text" :class="inputClass" placeholder="Ex : 4.0511, 9.7679" />
                                    </div>
                                </div>
                            </div>

                            <div :class="sectionClass">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-100 text-sky-600">
                                        <Contact class="h-4 w-4" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-800">Contacts</h3>
                                        <p class="text-[11px] text-slate-400">Canaux de communication du client.</p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div>
                                        <label :class="labelClass">Téléphone <span class="text-rose-500">*</span></label>
                                        <input v-model="form.telephone" type="tel" required :class="inputClass" placeholder="Numéro principal" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Téléphone 2</label>
                                        <input v-model="form.telephone_2" type="tel" :class="inputClass" placeholder="Numéro secondaire" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">WhatsApp</label>
                                        <input v-model="form.whatsapp" type="tel" :class="inputClass" placeholder="Numéro WhatsApp" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Fax</label>
                                        <input v-model="form.fax" type="tel" :class="inputClass" placeholder="Numéro fax" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Email</label>
                                        <input v-model="form.email" type="email" :class="inputClass" placeholder="exemple@email.com" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Site web</label>
                                        <input v-model="form.site_web" type="url" :class="inputClass" placeholder="https://..." />
                                    </div>
                                </div>
                            </div>

                            <div :class="sectionClass">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-orange-100 text-orange-600">
                                        <UserPlus class="h-4 w-4" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-800">Contact principal</h3>
                                        <p class="text-[11px] text-slate-400">Personne de référence chez le client.</p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                    <div>
                                        <label :class="labelClass">Nom du contact</label>
                                        <input v-model="form.nom_contact" type="text" :class="inputClass" placeholder="Nom complet du contact" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Fonction</label>
                                        <input v-model="form.contact_fonction" type="text" :class="inputClass" placeholder="Ex : Directeur achats" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Téléphone</label>
                                        <input v-model="form.tel_contact" type="tel" :class="inputClass" placeholder="Téléphone du contact" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Email</label>
                                        <input v-model="form.mail_contact" type="email" :class="inputClass" placeholder="exemple@email.com" />
                                    </div>
                                    <div class="md:col-span-2">
                                        <label :class="labelClass">Adresse</label>
                                        <input v-model="form.adresse_contact" type="text" :class="inputClass" placeholder="Adresse du contact" />
                                    </div>
                                </div>
                            </div>

                            <div :class="sectionClass">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-600">
                                        <UsersRound class="h-4 w-4" />
                                    </span>
                                    <h3 class="text-sm font-bold text-slate-800">Contact secondaire</h3>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div>
                                        <label :class="labelClass">Nom</label>
                                        <input v-model="form.contact_2_nom" type="text" :class="inputClass" placeholder="Nom du second contact" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Téléphone</label>
                                        <input v-model="form.contact_2_tel" type="tel" :class="inputClass" placeholder="Téléphone" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Email</label>
                                        <input v-model="form.contact_2_email" type="email" :class="inputClass" placeholder="exemple@email.com" />
                                    </div>
                                </div>
                            </div>

                            <div :class="sectionClass">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600">
                                        <Landmark class="h-4 w-4" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-800">Livraison & facturation</h3>
                                        <p class="text-[11px] text-slate-400">Adresses et acteurs logistiques.</p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                    <div>
                                        <label :class="labelClass">Lieu de livraison</label>
                                        <input
                                            v-model="form.lieu_de_livraison"
                                            type="text"
                                            :class="inputClass"
                                            placeholder="Adresse de livraison (si différente)"
                                        />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Mode de livraison</label>
                                        <input
                                            v-model="form.mode_livraison"
                                            type="text"
                                            :class="inputClass"
                                            placeholder="Ex : Transport, Livraison directe"
                                        />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Commercial assigné</label>
                                        <select v-model="form.commercial" :class="inputClass">
                                            <option value="">-- Sélectionner un commercial --</option>
                                            <option v-for="commercial in commerciaux" :key="commercial.id" :value="commercial.nom_complet">
                                                {{ commercial.nom_complet }} ({{ commercial.zone_geographique || 'Zone non définie' }})
                                            </option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Transporteur</label>
                                        <select v-model="form.transporteur" :class="inputClass">
                                            <option value="">-- Sélectionner un transporteur --</option>
                                            <option v-for="transporteur in transporteurs" :key="transporteur.id" :value="transporteur.nom">
                                                {{ transporteur.nom }} ({{ transporteur.type_vehicule || 'Véhicule non défini' }})
                                            </option>
                                        </select>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label :class="labelClass">Adresse de facturation</label>
                                        <textarea
                                            v-model="form.adresse_facturation"
                                            rows="2"
                                            :class="inputClass"
                                            placeholder="Adresse de facturation si différente de l'adresse principale"
                                        ></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ============ VOLET TARIF ============ -->
                        <div v-if="activeFormTab === 'tarif'" class="space-y-4">
                            <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/50 p-5">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600">
                                        <Percent class="h-4 w-4" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-emerald-900">Conditions tarifaires</h3>
                                        <p class="text-[11px] text-emerald-700/70">Remises, majorations et grille de prix appliquées au client.</p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                    <div>
                                        <label :class="labelClass">Catégorie client <span class="text-rose-500">*</span></label>
                                        <select v-model="selectedCategorie" @change="gererCategorie" :class="inputClass">
                                            <option value="">-- Choisir une catégorie --</option>
                                            <option v-for="option in categorieOptions" :key="option.value" :value="option.value">
                                                {{ option.label }}
                                            </option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Tarif catégorie</label>
                                        <select v-model="form.tarif_categorie" :class="inputClass">
                                            <option value="">-- Sélectionner --</option>
                                            <option value="detail">Détail</option>
                                            <option value="semi_gros">Semi-gros</option>
                                            <option value="gros">Gros</option>
                                            <option value="distributeur">Distributeur</option>
                                            <option value="vip">VIP / Partenaire</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass">
                                            Remise client
                                            <span class="text-[10px] font-normal text-slate-400">({{ tauxRemises.length }} disponible(s))</span>
                                        </label>
                                        <select v-model="selectedRemiseId" @change="appliquerRemise" :class="inputClass">
                                            <option value="">-- Choisir un taux de remise --</option>
                                            <option v-for="remise in tauxRemises" :key="remise.id" :value="remise.id">
                                                {{ remise.libelle }} - {{ getMontantRemiseFormate(remise) }} ({{
                                                    getCategorieClientLabel(remise.categorie_client)
                                                }})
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
                                    <div>
                                        <label :class="labelClass">Type de remise</label>
                                        <select v-model="form.type_remise" :class="inputClass">
                                            <option value="pourcentage">Pourcentage (%)</option>
                                            <option value="montant_fixe">Montant fixe (FCFA)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Remise maximale (%)</label>
                                        <input
                                            v-model.number="form.remise_max"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="100"
                                            :class="inputClass"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Majoration (%)</label>
                                        <input
                                            v-model.number="form.majoration"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="100"
                                            :class="inputClass"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div class="md:col-span-2">
                                        <label :class="labelClass">Grille tarifaire</label>
                                        <input
                                            v-model="form.grille_tarifaire"
                                            type="text"
                                            :class="inputClass"
                                            placeholder="Nom / référence de la grille de prix"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div :class="sectionClass">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600">
                                        <Tags class="h-4 w-4" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-800">Fiscalité</h3>
                                        <p class="text-[11px] text-slate-400">TVA, précompte et régime douanier.</p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div>
                                        <label :class="labelClass">Taux de TVA <span class="text-rose-500">*</span></label>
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
                                    </div>
                                    <div>
                                        <label :class="labelClass">Taux de précompte <span class="text-rose-500">*</span></label>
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
                                        </template>
                                        <div v-else class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5">
                                            <Info class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                                            <p class="text-xs text-amber-800">
                                                Aucun taux de précompte n'est configuré. Contactez l'administrateur pour en ajouter.
                                            </p>
                                        </div>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Incoterm</label>
                                        <select v-model="form.incoterm" :class="inputClass">
                                            <option value="">-- Sélectionner --</option>
                                            <option value="EXW">EXW</option>
                                            <option value="FCA">FCA</option>
                                            <option value="FOB">FOB</option>
                                            <option value="CFR">CFR</option>
                                            <option value="CIF">CIF</option>
                                            <option value="DAP">DAP</option>
                                            <option value="DDP">DDP</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div :class="sectionClass">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-600">
                                        <SlidersHorizontal class="h-4 w-4" />
                                    </span>
                                    <h3 class="text-sm font-bold text-slate-800">Conditions commerciales</h3>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                    <div>
                                        <label :class="labelClass">Devise tarifaire</label>
                                        <select v-model="form.devise_tarif" :class="inputClass">
                                            <option value="">-- Utiliser la devise du client --</option>
                                            <option value="XAF">FCFA (XAF)</option>
                                            <option value="EUR">Euro (EUR)</option>
                                            <option value="USD">Dollar (USD)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Mode de paiement</label>
                                        <select v-model="form.mode_paiement" :class="inputClass">
                                            <option value="">-- Sélectionner --</option>
                                            <option
                                                v-if="form.mode_paiement && !modesPaiement.some((mode) => mode.libelle === form.mode_paiement)"
                                                :value="form.mode_paiement"
                                            >
                                                {{ getModePaiementLabel(form.mode_paiement) }}
                                            </option>
                                            <option v-for="mode in modesPaiement" :key="mode.id" :value="mode.libelle">
                                                {{ mode.icone ? `${mode.icone} ` : '' }}{{ mode.libelle }}
                                            </option>
                                        </select>
                                        <p v-if="modesPaiement.length === 0" class="mt-1 text-[11px] text-amber-600">
                                            Aucun mode de paiement actif. Ajoutez-en dans « Modes de Paiement ».
                                        </p>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Minimum de commande (FCFA)</label>
                                        <input
                                            v-model.number="form.minimum_commande"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :class="inputClass"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="flex w-fit cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3"
                                        >
                                            <input
                                                v-model="form.franco_de_port"
                                                type="checkbox"
                                                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                            />
                                            <span class="text-sm font-medium text-slate-700">Franco de port</span>
                                        </label>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label :class="labelClass">Info libre facture</label>
                                        <textarea
                                            v-model="form.info_libre_facture"
                                            rows="2"
                                            :class="inputClass"
                                            placeholder="Informations libres à afficher sur les factures..."
                                        ></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ============ VOLET FINANCIER ============ -->
                        <div v-if="activeFormTab === 'financier'" class="space-y-4">
                            <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/50 p-5">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600">
                                        <Wallet class="h-4 w-4" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-emerald-900">Crédit & encours</h3>
                                        <p class="text-[11px] text-emerald-700/70">Encours, limites et statut de crédit du client.</p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div>
                                        <label :class="labelClass">Délai échéance (jours) <span class="text-rose-500">*</span></label>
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
                                    </div>
                                    <div>
                                        <label :class="labelClass">Solde initial (FCFA)</label>
                                        <input v-model.number="form.solde" type="number" step="0.01" :class="inputClass" placeholder="0" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Solde actuel (FCFA)</label>
                                        <input v-model.number="form.solde_actuel" type="number" step="0.01" :class="inputClass" placeholder="0" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Encours (FCFA)</label>
                                        <input v-model.number="form.encours" type="number" step="0.01" :class="inputClass" placeholder="0" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Crédit autorisé (FCFA)</label>
                                        <input v-model.number="form.credit" type="number" step="0.01" min="0" :class="inputClass" placeholder="0" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Crédit utilisé (FCFA)</label>
                                        <input
                                            v-model.number="form.credit_utilise"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :class="inputClass"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Plafond crédit (FCFA)</label>
                                        <input
                                            v-model.number="form.plafond_credit"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :class="inputClass"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Statut du crédit</label>
                                        <select v-model="form.statut_credit" :class="inputClass">
                                            <option value="autorise">Autorisé</option>
                                            <option value="suspendu">Suspendu</option>
                                            <option value="bloque">Bloqué</option>
                                            <option value="depasse">Plafond dépassé</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label
                                            class="mt-6 flex w-fit cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3"
                                        >
                                            <input
                                                v-model="form.blocage_automatique"
                                                type="checkbox"
                                                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                            />
                                            <span class="text-sm font-medium text-slate-700">Blocage automatique</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div :class="sectionClass">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-100 text-sky-600">
                                        <Landmark class="h-4 w-4" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-800">Règlement & banque</h3>
                                        <p class="text-[11px] text-slate-400">Conditions de paiement et coordonnées bancaires.</p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div>
                                        <label :class="labelClass">Mode de règlement</label>
                                        <select v-model="form.mode_reglement" :class="inputClass">
                                            <option value="comptant">Comptant</option>
                                            <option value="credit">Crédit</option>
                                            <option value="virement">Virement</option>
                                            <option value="cheque">Chèque</option>
                                            <option value="espece">Espèces</option>
                                            <option value="mobile_money">Mobile Money</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Escompte de paiement (%)</label>
                                        <input
                                            v-model.number="form.escompte_paiement"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="100"
                                            :class="inputClass"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Pénalité de retard (%)</label>
                                        <input
                                            v-model.number="form.penalite_retard"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="100"
                                            :class="inputClass"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div class="md:col-span-3">
                                        <label :class="labelClass">Conditions de paiement</label>
                                        <input
                                            v-model="form.conditions_paiement"
                                            type="text"
                                            :class="inputClass"
                                            placeholder="Ex : 30% à la commande, solde à la livraison"
                                        />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Banque</label>
                                        <input v-model="form.banque" type="text" :class="inputClass" placeholder="Nom de la banque" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">RIB</label>
                                        <input v-model="form.rib" type="text" :class="inputClass" placeholder="Relevé d'identité bancaire" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">IBAN</label>
                                        <input v-model="form.iban" type="text" :class="inputClass" placeholder="IBAN" />
                                    </div>
                                    <div class="md:col-span-2">
                                        <label :class="labelClass">Numéro de compte bancaire</label>
                                        <input v-model="form.numero_compte_bancaire" type="text" :class="inputClass" placeholder="Numéro de compte" />
                                    </div>
                                </div>
                            </div>

                            <div :class="sectionClass">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-600">
                                        <ShieldCheck class="h-4 w-4" />
                                    </span>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-800">Garanties & analyse</h3>
                                        <p class="text-[11px] text-slate-400">Assurance crédit, garanties et historique financier.</p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div class="md:col-span-3">
                                        <label
                                            class="flex w-fit cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3"
                                        >
                                            <input
                                                v-model="form.assurance_credit"
                                                type="checkbox"
                                                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                            />
                                            <span class="text-sm font-medium text-slate-700">Assurance crédit souscrite</span>
                                        </label>
                                    </div>
                                    <div>
                                        <label :class="labelClass">Organisme d'assurance</label>
                                        <input v-model="form.organisme_assurance" type="text" :class="inputClass" placeholder="Nom de l'assureur" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Dépôt de garantie (FCFA)</label>
                                        <input
                                            v-model.number="form.depot_garantie"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :class="inputClass"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Chiffre d'affaires annuel (FCFA)</label>
                                        <input
                                            v-model.number="form.chiffre_affaires_annuel"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :class="inputClass"
                                            placeholder="0"
                                        />
                                    </div>
                                    <div class="md:col-span-3">
                                        <label :class="labelClass">Garanties</label>
                                        <input
                                            v-model="form.garantie"
                                            type="text"
                                            :class="inputClass"
                                            placeholder="Ex : caution bancaire, nantissement..."
                                        />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Date dernière transaction</label>
                                        <input v-model="form.date_derniere_transaction" type="date" :class="inputClass" />
                                    </div>
                                    <div>
                                        <label :class="labelClass">Date dernière relance</label>
                                        <input v-model="form.date_derniere_relance" type="date" :class="inputClass" />
                                    </div>
                                </div>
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
                                v-if="!isConsultationMode && formMode === 'add'"
                                type="button"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-5 py-2.5 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-100 disabled:opacity-60"
                                :disabled="enregistrementEnCours"
                                @click="enregistrer({ nouveau: true })"
                            >
                                <Plus class="h-4 w-4" />
                                {{ enregistrementEnCours && enregistrerPuisNouveau ? 'Enregistrement...' : 'Nouveau' }}
                            </button>
                            <button
                                v-if="!isConsultationMode"
                                type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-700 disabled:opacity-60"
                                :disabled="enregistrementEnCours"
                            >
                                <span
                                    v-if="enregistrementEnCours && !enregistrerPuisNouveau"
                                    class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
                                ></span>
                                <Save v-else class="h-4 w-4" />
                                {{
                                    enregistrementEnCours && !enregistrerPuisNouveau
                                        ? 'Enregistrement...'
                                        : formMode === 'add'
                                          ? 'Enregistrer'
                                          : 'Mettre à jour'
                                }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <PlanTiersExportModal :show="planTiersOpen" type="clients" :filters="filtresPlanTiers" @close="planTiersOpen = false" />
    </div>
</template>

<!-- eslint-disable vue/block-lang -->
<script setup>
import PlanTiersExportModal from '@/components/shared/PlanTiersExportModal.vue';
import { useDataRefresh } from '@/composables/useDataRefresh';
import { useModeDetection } from '@/composables/useModeDetection';
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { getDownloadUrl } from '@/utils/url';
import {
    AlertTriangle,
    BadgeCheck,
    BookOpen,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ChevronUp,
    CircleCheck,
    Clock,
    Contact,
    EllipsisVertical,
    Eye,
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
const modesPaiement = ref([]);
const comptesComptables = ref([]);
const compteCollectifRecherche = ref('');
const compteCollectifOuvert = ref(false);
const showModal = ref(false);
const showDetailsModal = ref(false);
const showDeleteModal = ref(false);
const clientASupprimer = ref(null);
const selectedClient = ref(null);
const formMode = ref('add');
const codeBase = ref('4111');
const referenceClient = ref('');
const codeExiste = ref(false);
const codeExisteClient = ref(null);
const verificationCodeEnCours = ref(false);
let minuteurVerificationCode = null;
let jetonVerificationCode = 0;
const selectedRemiseId = ref('');
const selectedCategorie = ref('');
const isLoading = ref(false);
const filtersOpen = ref(false);
const planTiersOpen = ref(false);
const activeFormTab = ref('identite');

const formTabs = [
    { id: 'identite', label: 'Identité', icon: UserRound },
    { id: 'coordonnees', label: 'Coordonnées', icon: MapPin },
    { id: 'tarif', label: 'Tarif', icon: Percent },
    { id: 'financier', label: 'Financier', icon: Wallet },
];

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

    const valeurOuNa = (valeur) => valeur || 'N/A';

    return [
        {
            titre: 'Identité',
            icon: UserRound,
            champs: [
                { label: 'Code comptable', valeur: client.code || 'N/A', mono: true, accent: true },
                { label: 'Nom', valeur: valeurOuNa(client.nom) },
                { label: 'Raison sociale', valeur: valeurOuNa(client.raison_sociale) },
                { label: 'Sigle', valeur: valeurOuNa(client.sigle) },
                { label: 'Abrégé', valeur: valeurOuNa(client.abrege) },
                {
                    label: 'Type',
                    valeur: getTypeLabel(client.type),
                    badgeClass: getTypeBadgeClass(client.type),
                },
                { label: 'Forme juridique', valeur: valeurOuNa(client.forme_juridique) },
                { label: 'Secteur d’activité', valeur: valeurOuNa(client.secteur_activite) },
                {
                    label: 'Date de création',
                    valeur: client.date_creation_entreprise ? formatDate(client.date_creation_entreprise) : 'N/A',
                },
                { label: 'Capital social', valeur: formatMontant(client.capital_social || 0) },
                { label: 'NUI', valeur: valeurOuNa(client.nui), mono: true },
                { label: 'SIRET', valeur: valeurOuNa(client.siret), mono: true },
                { label: 'RCCM', valeur: valeurOuNa(client.rcc), mono: true },
                { label: 'Numéro contribuable', valeur: valeurOuNa(client.numero_contribuable), mono: true },
                { label: 'CNPS', valeur: valeurOuNa(client.num_cnps), mono: true },
                {
                    label: 'Statut',
                    valeur: getStatutClientLabel(client.statut_client),
                    badgeClass: getStatutClientBadgeClass(client.statut_client),
                },
                { label: 'Langue', valeur: (client.langue || 'fr').toUpperCase() },
                { label: 'Devise', valeur: valeurOuNa(client.devise) },
                { label: 'Référence externe', valeur: valeurOuNa(client.reference_externe) },
                { label: 'Code client', valeur: valeurOuNa(client.code_client), mono: true },
                {
                    label: 'Compte collectif',
                    valeur: client.compte_collectif
                        ? `${client.compte_collectif}${client.compte_collectif_libelle ? ` — ${client.compte_collectif_libelle}` : ''}`
                        : 'N/A',
                    mono: true,
                },
                { label: 'Notes internes', valeur: valeurOuNa(client.notes_internes), large: true },
            ],
        },
        {
            titre: 'Coordonnées',
            icon: MapPin,
            champs: [
                { label: 'Adresse', valeur: valeurOuNa(client.adresse), large: true },
                { label: 'Ville', valeur: client.ville?.nom || 'N/A' },
                { label: 'Pays', valeur: valeurOuNa(client.pays) },
                { label: 'Région', valeur: valeurOuNa(client.region) },
                { label: 'Département', valeur: valeurOuNa(client.departement) },
                { label: 'Quartier', valeur: valeurOuNa(client.quartier) },
                { label: 'Rue', valeur: valeurOuNa(client.rue) },
                { label: 'Code postal', valeur: valeurOuNa(client.code_postal) },
                { label: 'BP', valeur: valeurOuNa(client.bp) },
                { label: 'Coordonnées GPS', valeur: valeurOuNa(client.coordonnees_gps) },
                { label: 'Téléphone', valeur: valeurOuNa(client.telephone) },
                { label: 'Téléphone 2', valeur: valeurOuNa(client.telephone_2) },
                { label: 'WhatsApp', valeur: valeurOuNa(client.whatsapp) },
                { label: 'Fax', valeur: valeurOuNa(client.fax) },
                { label: 'Email', valeur: valeurOuNa(client.email) },
                { label: 'Site web', valeur: valeurOuNa(client.site_web) },
                { label: 'Contact principal', valeur: valeurOuNa(client.nom_contact) },
                { label: 'Fonction', valeur: valeurOuNa(client.contact_fonction) },
                { label: 'Téléphone contact', valeur: valeurOuNa(client.tel_contact) },
                { label: 'Email contact', valeur: valeurOuNa(client.mail_contact) },
                { label: 'Contact secondaire', valeur: valeurOuNa(client.contact_2_nom) },
                { label: 'Téléphone contact 2', valeur: valeurOuNa(client.contact_2_tel) },
                { label: 'Email contact 2', valeur: valeurOuNa(client.contact_2_email) },
                { label: 'Lieu de livraison', valeur: valeurOuNa(client.lieu_de_livraison), large: true },
                { label: 'Mode de livraison', valeur: valeurOuNa(client.mode_livraison) },
                { label: 'Adresse de facturation', valeur: valeurOuNa(client.adresse_facturation), large: true },
            ],
        },
        {
            titre: 'Tarif & fiscalité',
            icon: Percent,
            champs: [
                { label: 'Catégorie client', valeur: getCategorieClientLabel(client.categorie) },
                { label: 'Tarif catégorie', valeur: getTarifCategorieLabel(client.tarif_categorie) },
                { label: 'Remise', valeur: `${displayNumber(client.remise || 0)}%` },
                {
                    label: 'Type de remise',
                    valeur: client.type_remise === 'montant_fixe' ? 'Montant fixe' : 'Pourcentage',
                },
                { label: 'Remise maximale', valeur: `${displayNumber(client.remise_max || 0)}%` },
                { label: 'Majoration', valeur: `${displayNumber(client.majoration || 0)}%` },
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
                { label: 'Incoterm', valeur: valeurOuNa(client.incoterm) },
                { label: 'Devise tarifaire', valeur: valeurOuNa(client.devise_tarif) },
                { label: 'Minimum de commande', valeur: formatMontant(client.minimum_commande || 0) },
                {
                    label: 'Franco de port',
                    valeur: client.franco_de_port ? 'Oui' : 'Non',
                },
                { label: 'Grille tarifaire', valeur: valeurOuNa(client.grille_tarifaire) },
                { label: 'Mode de paiement', valeur: getModePaiementLabel(client.mode_paiement) },
                { label: 'Commercial assigné', valeur: valeurOuNa(client.commercial) },
                { label: 'Transporteur', valeur: valeurOuNa(client.transporteur) },
                { label: 'Info libre facture', valeur: valeurOuNa(client.info_libre_facture), large: true },
            ],
        },
        {
            titre: 'Financier',
            icon: Wallet,
            champs: [
                { label: 'Délai échéance', valeur: `${client.delai_echeance || 30} jours` },
                { label: 'Solde initial', valeur: formatMontant(client.solde || 0) },
                { label: 'Solde actuel', valeur: formatMontant(client.solde_actuel || 0) },
                { label: 'Encours', valeur: formatMontant(client.encours || 0) },
                { label: 'Crédit autorisé', valeur: formatMontant(client.credit || 0) },
                { label: 'Crédit utilisé', valeur: formatMontant(client.credit_utilise || 0) },
                { label: 'Plafond crédit', valeur: formatMontant(client.plafond_credit || 0) },
                {
                    label: 'Statut crédit',
                    valeur: getStatutCreditLabel(client.statut_credit),
                    badgeClass: getStatutCreditBadgeClass(client.statut_credit),
                },
                {
                    label: 'Blocage automatique',
                    valeur: client.blocage_automatique ? 'Oui' : 'Non',
                },
                { label: 'Mode de règlement', valeur: getModeReglementLabel(client.mode_reglement) },
                { label: 'Conditions de paiement', valeur: valeurOuNa(client.conditions_paiement), large: true },
                { label: 'Escompte de paiement', valeur: `${displayNumber(client.escompte_paiement || 0)}%` },
                { label: 'Pénalité de retard', valeur: `${displayNumber(client.penalite_retard || 0)}%` },
                { label: 'Banque', valeur: valeurOuNa(client.banque) },
                { label: 'RIB', valeur: valeurOuNa(client.rib) },
                { label: 'IBAN', valeur: valeurOuNa(client.iban) },
                { label: 'Numéro de compte bancaire', valeur: valeurOuNa(client.numero_compte_bancaire) },
                {
                    label: 'Assurance crédit',
                    valeur: client.assurance_credit ? 'Souscrite' : 'Non souscrite',
                },
                { label: 'Organisme d’assurance', valeur: valeurOuNa(client.organisme_assurance) },
                { label: 'Garanties', valeur: valeurOuNa(client.garantie), large: true },
                { label: 'Dépôt de garantie', valeur: formatMontant(client.depot_garantie || 0) },
                { label: 'Chiffre d’affaires annuel', valeur: formatMontant(client.chiffre_affaires_annuel || 0) },
                {
                    label: 'Dernière transaction',
                    valeur: client.date_derniere_transaction ? formatDate(client.date_derniere_transaction) : 'N/A',
                },
                {
                    label: 'Dernière relance',
                    valeur: client.date_derniere_relance ? formatDate(client.date_derniere_relance) : 'N/A',
                },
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
    raison_sociale: '',
    abrege: '',
    sigle: '',
    type: 'societe',
    forme_juridique: '',
    secteur_activite: '',
    date_creation_entreprise: '',
    capital_social: null,
    categorie: '',
    remise: 0,
    commercial: '',
    transporteur: '',
    adresse: '',
    ville_id: '',
    pays: '',
    region: '',
    departement: '',
    quartier: '',
    rue: '',
    code_postal: '',
    lieu_de_livraison: '',
    telephone: '',
    telephone_2: '',
    whatsapp: '',
    fax: '',
    email: '',
    site_web: '',
    nui: '',
    siret: '',
    numero_contribuable: '',
    rcc: '',
    num_cnps: '',
    statut_client: 'actif',
    langue: 'fr',
    devise: 'XAF',
    reference_externe: '',
    code_client: '',
    compte_collectif: '',
    compte_collectif_libelle: '',
    notes_internes: '',
    bp: '',
    info_libre_facture: '',
    mode_livraison: '',
    solde: 0,
    solde_actuel: 0,
    encours: 0,
    delai_echeance: 30,
    credit: 0,
    credit_utilise: 0,
    plafond_credit: 0,
    statut_credit: 'autorise',
    blocage_automatique: false,
    taux_tva_id: '',
    taux_precompte_id: '',
    tarif_categorie: '',
    type_remise: 'pourcentage',
    remise_max: null,
    majoration: null,
    mode_paiement: '',
    devise_tarif: '',
    incoterm: '',
    minimum_commande: 0,
    franco_de_port: false,
    grille_tarifaire: '',
    mode_reglement: 'credit',
    conditions_paiement: '',
    escompte_paiement: null,
    penalite_retard: null,
    banque: '',
    rib: '',
    iban: '',
    numero_compte_bancaire: '',
    assurance_credit: false,
    organisme_assurance: '',
    garantie: '',
    depot_garantie: 0,
    chiffre_affaires_annuel: 0,
    date_derniere_transaction: '',
    date_derniere_relance: '',
    nom_contact: '',
    tel_contact: '',
    contact_fonction: '',
    adresse_contact: '',
    mail_contact: '',
    contact_2_nom: '',
    contact_2_tel: '',
    contact_2_email: '',
    adresse_facturation: '',
    coordonnees_gps: '',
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

const normaliserCategorie = (categorie) => {
    const valeur = String(categorie || '')
        .toLowerCase()
        .trim();
    return valeur === 'exports' ? 'export' : valeur;
};

const getCategorieBadgeClass = (categorie) => {
    const classes = {
        taxable: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/70',
        exonere: 'bg-violet-50 text-violet-700 ring-1 ring-violet-200/70',
        export: 'bg-amber-50 text-amber-700 ring-1 ring-amber-200/70',
        autre: 'bg-sky-50 text-sky-700 ring-1 ring-sky-200/70',
    };
    return classes[normaliserCategorie(categorie)] || 'bg-slate-100 text-slate-600 ring-1 ring-slate-200';
};

const getCategorieClientLabel = (categorie) => {
    const labels = {
        taxable: 'Taxable',
        exonere: 'Exonéré',
        export: 'Export',
        autre: 'Autre',
        particulier: '👤 Particulier',
        professionnel: '🏢 Professionnel',
        gros_client: '💼 Gros Client',
        distributeur: '🚚 Distributeur',
        tous: '🌍 Tous',
    };
    return labels[normaliserCategorie(categorie)] || categorie || 'Non définie';
};

const getTarifCategorieLabel = (tarif) => {
    const labels = {
        detail: 'Détail',
        semi_gros: 'Semi-gros',
        gros: 'Gros',
        distributeur: 'Distributeur',
        vip: 'VIP / Partenaire',
    };
    return labels[tarif] || tarif || 'N/A';
};

const getStatutClientLabel = (statut) => {
    const labels = {
        actif: 'Actif',
        prospect: 'Prospect',
        suspendu: 'Suspendu',
        bloque: 'Bloqué',
        inactif: 'Inactif',
    };
    return labels[statut] || 'Actif';
};

const getStatutClientBadgeClass = (statut) => {
    const classes = {
        actif: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/70',
        prospect: 'bg-sky-50 text-sky-700 ring-1 ring-sky-200/70',
        suspendu: 'bg-amber-50 text-amber-700 ring-1 ring-amber-200/70',
        bloque: 'bg-rose-50 text-rose-700 ring-1 ring-rose-200/70',
        inactif: 'bg-slate-100 text-slate-600 ring-1 ring-slate-200',
    };
    return classes[statut] || classes.actif;
};

const getStatutCreditLabel = (statut) => {
    const labels = {
        autorise: 'Autorisé',
        suspendu: 'Suspendu',
        bloque: 'Bloqué',
        depasse: 'Plafond dépassé',
    };
    return labels[statut] || 'Autorisé';
};

const getStatutCreditBadgeClass = (statut) => {
    const classes = {
        autorise: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/70',
        suspendu: 'bg-amber-50 text-amber-700 ring-1 ring-amber-200/70',
        bloque: 'bg-rose-50 text-rose-700 ring-1 ring-rose-200/70',
        depasse: 'bg-orange-50 text-orange-700 ring-1 ring-orange-200/70',
    };
    return classes[statut] || classes.autorise;
};

const getModePaiementLabel = (mode) => {
    if (!mode) {
        return 'N/A';
    }

    const modePaiement = modesPaiement.value.find((element) => String(element.libelle).toLowerCase() === String(mode).toLowerCase());

    if (modePaiement) {
        return `${modePaiement.icone ? `${modePaiement.icone} ` : ''}${modePaiement.libelle}`;
    }

    const labels = {
        espece: 'Espèces',
        virement: 'Virement',
        cheque: 'Chèque',
        mobile_money: 'Mobile Money',
        carte: 'Carte bancaire',
        credit: 'Crédit',
    };

    return labels[mode] || mode;
};

const getModeReglementLabel = (mode) => {
    const labels = {
        comptant: 'Comptant',
        credit: 'Crédit',
        virement: 'Virement',
        cheque: 'Chèque',
        espece: 'Espèces',
        mobile_money: 'Mobile Money',
    };
    return labels[mode] || mode || 'N/A';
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
        await Promise.all([chargerDonneesFormulaire(), chargerCodeBase(), chargerModesPaiement(), chargerComptesComptables()]);
    } finally {
        chargementFormulaire.value = false;
    }
};

const chargerModesPaiement = async () => {
    try {
        const response = await axiosInstance.get('/mode-paiements');
        const modes = Array.isArray(response.data) ? response.data : [];

        modesPaiement.value = modes.filter((mode) => mode.actif !== false);
    } catch (error) {
        console.error('Erreur lors du chargement des modes de paiement:', error);
        modesPaiement.value = [];
    }
};

const chargerComptesComptables = async () => {
    try {
        const response = await axiosInstance.get('/plan-comptable/comptes');
        const comptesData = Array.isArray(response.data) ? response.data : [];

        comptesComptables.value = comptesData
            .map((compte) => ({
                numero: String(compte.numero ?? ''),
                libelle: compte.libelle ?? '',
                type: compte.type ?? '',
            }))
            .filter((compte) => compte.numero !== '');
    } catch (error) {
        console.error('Erreur lors du chargement des comptes comptables:', error);
        comptesComptables.value = [];
    }
};

const comptesCollectifsFiltres = computed(() => {
    const recherche = compteCollectifRecherche.value.trim().toLowerCase();
    const comptes = comptesComptables.value;

    if (!recherche) {
        return comptes.slice(0, 40);
    }

    return comptes
        .filter((compte) => compte.numero.toLowerCase().includes(recherche) || compte.libelle.toLowerCase().includes(recherche))
        .slice(0, 40);
});

const libelleCompteCollectif = computed(() => {
    if (!form.value.compte_collectif) {
        return '';
    }

    const compte = comptesComptables.value.find((element) => element.numero === form.value.compte_collectif);

    return compte ? `${compte.numero} — ${compte.libelle}` : form.value.compte_collectif_libelle || form.value.compte_collectif;
});

const choisirCompteCollectif = (compte) => {
    form.value.compte_collectif = compte.numero;
    form.value.compte_collectif_libelle = compte.libelle;
    compteCollectifRecherche.value = `${compte.numero} — ${compte.libelle}`;
    compteCollectifOuvert.value = false;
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
        form.value.taux_tva_id = '';
        form.value.taux_precompte_id = '';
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
                window.$toast?.warning(
                    `Remise « ${remise.libelle} » (${getMontantRemiseFormate(remise)}) appliquée lors de la facturation selon les conditions définies.`,
                );
                form.value.remise = 0;
            }
        }
    } else {
        form.value.remise = 0;
    }
};

const verifierDisponibiliteCode = async () => {
    const code = (form.value.code || '').trim();

    if (!code) {
        codeExiste.value = false;
        codeExisteClient.value = null;
        verificationCodeEnCours.value = false;
        return;
    }

    const jeton = ++jetonVerificationCode;
    verificationCodeEnCours.value = true;

    try {
        const params = { code };

        if (formMode.value === 'edition' && selectedClient.value?.id) {
            params.exclude_id = selectedClient.value.id;
        }

        const response = await axiosInstance.get('/clients/verifier-code', { params });

        if (jeton !== jetonVerificationCode) {
            return;
        }

        codeExiste.value = Boolean(response.data?.existe);
        codeExisteClient.value = response.data?.client ?? null;
    } catch (error) {
        if (jeton === jetonVerificationCode) {
            codeExiste.value = false;
            codeExisteClient.value = null;
            console.error('Erreur lors de la vérification du code client:', error);
        }
    } finally {
        if (jeton === jetonVerificationCode) {
            verificationCodeEnCours.value = false;
        }
    }
};

watch(
    () => form.value.code,
    () => {
        if (minuteurVerificationCode) {
            clearTimeout(minuteurVerificationCode);
        }

        if (!form.value.code) {
            codeExiste.value = false;
            codeExisteClient.value = null;
            verificationCodeEnCours.value = false;
            return;
        }

        minuteurVerificationCode = setTimeout(() => {
            void verifierDisponibiliteCode();
        }, 350);
    },
);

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
    raison_sociale: '',
    abrege: '',
    sigle: '',
    type: 'societe',
    forme_juridique: '',
    secteur_activite: '',
    date_creation_entreprise: '',
    capital_social: null,
    categorie: '',
    remise: 0,
    commercial: '',
    transporteur: '',
    adresse: '',
    ville_id: '',
    pays: '',
    region: '',
    departement: '',
    quartier: '',
    rue: '',
    code_postal: '',
    lieu_de_livraison: '',
    telephone: '',
    telephone_2: '',
    whatsapp: '',
    fax: '',
    email: '',
    site_web: '',
    nui: '',
    siret: '',
    numero_contribuable: '',
    rcc: '',
    num_cnps: '',
    statut_client: 'actif',
    langue: 'fr',
    devise: 'XAF',
    reference_externe: '',
    code_client: '',
    compte_collectif: '',
    compte_collectif_libelle: '',
    notes_internes: '',
    bp: '',
    info_libre_facture: '',
    mode_livraison: '',
    solde: 0,
    solde_actuel: 0,
    encours: 0,
    delai_echeance: 30,
    credit: 0,
    credit_utilise: 0,
    plafond_credit: 0,
    statut_credit: 'autorise',
    blocage_automatique: false,
    taux_tva_id: '',
    taux_precompte_id: '',
    tarif_categorie: '',
    type_remise: 'pourcentage',
    remise_max: null,
    majoration: null,
    mode_paiement: '',
    devise_tarif: '',
    incoterm: '',
    minimum_commande: 0,
    franco_de_port: false,
    grille_tarifaire: '',
    mode_reglement: 'credit',
    conditions_paiement: '',
    escompte_paiement: null,
    penalite_retard: null,
    banque: '',
    rib: '',
    iban: '',
    numero_compte_bancaire: '',
    assurance_credit: false,
    organisme_assurance: '',
    garantie: '',
    depot_garantie: 0,
    chiffre_affaires_annuel: 0,
    date_derniere_transaction: '',
    date_derniere_relance: '',
    nom_contact: '',
    tel_contact: '',
    contact_fonction: '',
    adresse_contact: '',
    mail_contact: '',
    contact_2_nom: '',
    contact_2_tel: '',
    contact_2_email: '',
    adresse_facturation: '',
    coordonnees_gps: '',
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

const toDateInput = (date) => {
    if (!date) {
        return '';
    }

    const valeur = new Date(date);

    return isNaN(valeur.getTime()) ? '' : valeur.toISOString().slice(0, 10);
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
    activeFormTab.value = 'identite';

    if (mode === 'edition' && client) {
        form.value = {
            ...nouveauFormulaire(),
            ...client,
            date_creation_entreprise: toDateInput(client.date_creation_entreprise),
            date_derniere_transaction: toDateInput(client.date_derniere_transaction),
            date_derniere_relance: toDateInput(client.date_derniere_relance),
        };
        if (client.code && client.code.length > 4) {
            referenceClient.value = client.code.substring(5) || '';
        } else {
            referenceClient.value = '';
        }
        compteCollectifRecherche.value = client.compte_collectif
            ? `${client.compte_collectif}${client.compte_collectif_libelle ? ` — ${client.compte_collectif_libelle}` : ''}`
            : '';
        codeExiste.value = false;
        codeExisteClient.value = null;
        selectedRemiseId.value = '';
        if (client.categorie) {
            const categorieMap = {
                taxable: 'taxable',
                exonere: 'exonere',
                export: 'export',
                autre: 'autre',
            };
            selectedCategorie.value = categorieMap[normaliserCategorie(client.categorie)] || client.categorie;
        } else {
            selectedCategorie.value = '';
        }
    } else {
        form.value = nouveauFormulaire();
        referenceClient.value = '';
        compteCollectifRecherche.value = '';
        codeExiste.value = false;
        codeExisteClient.value = null;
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
    const ajouterErreur = (message, volet = 'identite') => {
        erreurs.push({ message, volet });
    };

    if (!form.value.nom || form.value.nom.trim() === '') {
        ajouterErreur('Le nom du client est obligatoire', 'identite');
    }

    if (!form.value.type || form.value.type === '') {
        ajouterErreur('Le type de client est obligatoire', 'identite');
    }

    if (!form.value.nui || form.value.nui.trim() === '') {
        ajouterErreur("Le NUI (Numéro Unique d'Identification) est obligatoire", 'identite');
    }

    if (!form.value.telephone || form.value.telephone.trim() === '') {
        ajouterErreur('Le numéro de téléphone est obligatoire', 'coordonnees');
    }

    if (!form.value.adresse || form.value.adresse.trim() === '') {
        ajouterErreur("L'adresse est obligatoire", 'coordonnees');
    }

    if (!form.value.ville_id || form.value.ville_id === '') {
        ajouterErreur('La ville est obligatoire', 'coordonnees');
    }

    if (
        (selectedCategorie.value === 'taxable' || selectedCategorie.value === 'autre') &&
        (!form.value.taux_tva_id || form.value.taux_tva_id === '')
    ) {
        ajouterErreur('Le taux de TVA est obligatoire pour les clients taxables et autres', 'tarif');
    }

    if (
        (selectedCategorie.value === 'taxable' || selectedCategorie.value === 'autre') &&
        (!form.value.taux_precompte_id || form.value.taux_precompte_id === '')
    ) {
        ajouterErreur('Le taux de précompte est obligatoire pour les clients taxables et autres', 'tarif');
    }

    if (!form.value.delai_echeance || form.value.delai_echeance === '') {
        ajouterErreur("Le délai d'échéance est obligatoire", 'financier');
    }

    if (referenceClient.value && referenceClient.value.trim() !== '') {
        const reference = referenceClient.value.replace(/[^A-Z0-9]/g, '');
        if (reference.length < 2) {
            ajouterErreur('La référence doit contenir au moins 2 caractères (lettres ou chiffres)', 'identite');
        }
    }

    if (codeExiste.value) {
        ajouterErreur('Ce code client existe déjà. Modifiez la référence pour générer un code unique.', 'identite');
    }

    if (form.value.remise && (form.value.remise < 0 || form.value.remise > 100)) {
        ajouterErreur('La remise doit être comprise entre 0 et 100%', 'tarif');
    }

    if (form.value.credit && form.value.credit < 0) {
        ajouterErreur('Le crédit autorisé ne peut pas être négatif', 'financier');
    }

    if (form.value.plafond_credit && form.value.plafond_credit < 0) {
        ajouterErreur('Le plafond de crédit ne peut pas être négatif', 'financier');
    }

    return erreurs;
};

const enregistrementEnCours = ref(false);
const enregistrerPuisNouveau = ref(false);

const reinitialiserFormulaireNouveau = () => {
    formMode.value = 'add';
    selectedClient.value = null;
    activeFormTab.value = 'identite';
    form.value = nouveauFormulaire();
    referenceClient.value = '';
    compteCollectifRecherche.value = '';
    codeExiste.value = false;
    codeExisteClient.value = null;
    selectedRemiseId.value = '';
    selectedCategorie.value = '';
    genererCodeComplet();
};

const enregistrer = async (options = {}) => {
    const nouveau = options?.nouveau === true;
    if (enregistrementEnCours.value) {
        return;
    }

    try {
        const erreurs = validerFormulaire();
        if (erreurs.length > 0) {
            activeFormTab.value = erreurs[0].volet;
            window.$toast?.warning(erreurs.map((erreur) => erreur.message).join(' • '));
            return;
        }

        enregistrementEnCours.value = true;
        enregistrerPuisNouveau.value = nouveau;

        const selectedVille = villes.value?.find((v) => String(v?.id) === String(form.value.ville_id));
        const selectedTauxTva = tauxTva.value?.find((t) => String(t?.id) === String(form.value.taux_tva_id));
        const selectedTauxPrecompte = tauxPrecomptes.value?.find((t) => String(t?.id) === String(form.value.taux_precompte_id));
        const nombre = (valeur) => {
            const valeurNumerique = parseFloat(valeur);

            return Number.isFinite(valeurNumerique) ? valeurNumerique : 0;
        };
        const donnees = {
            ...form.value,
            ville_uuid: selectedVille?.uuid ?? null,
            taux_tva_uuid: selectedTauxTva?.uuid ?? null,
            taux_precompte_uuid: selectedTauxPrecompte?.uuid ?? null,
            remise: nombre(form.value.remise),
            delai_echeance: parseInt(form.value.delai_echeance) || 30,
            credit: nombre(form.value.credit),
            plafond_credit: nombre(form.value.plafond_credit),
            solde: nombre(form.value.solde),
            solde_actuel: nombre(form.value.solde_actuel),
            encours: nombre(form.value.encours),
            credit_utilise: nombre(form.value.credit_utilise),
            capital_social: form.value.capital_social === '' ? null : nombre(form.value.capital_social),
            remise_max: form.value.remise_max === '' ? null : nombre(form.value.remise_max),
            majoration: form.value.majoration === '' ? null : nombre(form.value.majoration),
            escompte_paiement: form.value.escompte_paiement === '' ? null : nombre(form.value.escompte_paiement),
            penalite_retard: form.value.penalite_retard === '' ? null : nombre(form.value.penalite_retard),
            minimum_commande: nombre(form.value.minimum_commande),
            depot_garantie: nombre(form.value.depot_garantie),
            chiffre_affaires_annuel: nombre(form.value.chiffre_affaires_annuel),
            franco_de_port: Boolean(form.value.franco_de_port),
            blocage_automatique: Boolean(form.value.blocage_automatique),
            assurance_credit: Boolean(form.value.assurance_credit),
            date_creation_entreprise: form.value.date_creation_entreprise || null,
            date_derniere_transaction: form.value.date_derniere_transaction || null,
            date_derniere_relance: form.value.date_derniere_relance || null,
        };

        if (formMode.value === 'add') {
            await axiosInstance.post('/clients', donnees);
            window.$toast?.success('Client créé avec succès.');
        } else if (formMode.value === 'edition') {
            await axiosInstance.put(`/clients/${selectedClient.value.id}`, donnees);
            window.$toast?.success('Client mis à jour avec succès.');
        }

        const doitReinitialiser = nouveau && formMode.value === 'add';
        if (doitReinitialiser) {
            reinitialiserFormulaireNouveau();
        } else {
            fermerModal();
        }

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
                messageErreur = 'Erreurs de validation : ' + erreursValidation.join(' • ');
            } else if (data.message) {
                messageErreur = data.message;
            } else {
                messageErreur = `Erreur ${error.response.status}: ${error.response.statusText}`;
            }
        } else if (error.request) {
            messageErreur = 'Impossible de contacter le serveur. Vérifiez votre connexion.';
        } else {
            messageErreur = 'Erreur de configuration : ' + error.message;
        }

        window.$toast?.error(messageErreur);
    } finally {
        enregistrementEnCours.value = false;
        enregistrerPuisNouveau.value = false;
    }
};

const supprimerClient = (id) => {
    const client = clients.value.find((element) => String(element.id) === String(id)) || null;
    clientASupprimer.value = client || { id };
    showDeleteModal.value = true;
};

const confirmerSuppression = async () => {
    const id = clientASupprimer.value?.id;
    if (!id) {
        return;
    }

    try {
        await axiosInstance.delete(`/clients/${id}`);
        window.$toast?.success('Client supprimé avec succès.');
        showDeleteModal.value = false;
        clientASupprimer.value = null;
        const dernierePage =
            pagination.value.current_page > 1 && pagination.value.total - 1 <= (pagination.value.current_page - 1) * pagination.value.per_page;
        if (dernierePage) {
            pagination.value.current_page -= 1;
        } else {
            await chargerClients();
        }
    } catch (error) {
        console.error('Erreur lors de la suppression:', error);
        window.$toast?.error('Erreur lors de la suppression du client.');
    }
};

const filtresPlanTiers = computed(() => {
    const resultat = {};

    if (filtres.value.nom) resultat.nom = filtres.value.nom;
    if (filtres.value.type) resultat.type = filtres.value.type;
    if (filtres.value.categorie) resultat.categorie = filtres.value.categorie;
    if (filtres.value.code) resultat.code = filtres.value.code;
    if (filtres.value.tva) resultat.tva = filtres.value.tva;
    if (filtres.value.precompte) resultat.precompte = filtres.value.precompte;
    if (filtres.value.date_creation) resultat.date_creation = filtres.value.date_creation;

    if (isCreateMode.value && !filtres.value.afficher_tous && !filtres.value.date_creation) {
        resultat.date_creation = dateDuJour();
    }

    return resultat;
});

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
        window.$toast?.error('Erreur lors du téléchargement du PDF. Veuillez réessayer.');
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
    [() => selectedCategorie.value, () => form.value.taux_tva_id],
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
    if (minuteurVerificationCode) {
        clearTimeout(minuteurVerificationCode);
    }
    window.removeEventListener('scroll', synchroniserMenuActions, true);
    window.removeEventListener('resize', synchroniserMenuActions);
    if (minuteurFiltres) {
        clearTimeout(minuteurFiltres);
    }
});
</script>
