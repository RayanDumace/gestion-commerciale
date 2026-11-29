<template>
    <div class="mx-auto w-full max-w-[1600px] space-y-5">
        <!-- Toast de notification -->
        <Teleport to="body">
            <Transition name="toast">
                <div
                    v-if="toast.show"
                    class="fixed top-4 right-4 z-[10001] w-[min(24rem,calc(100vw_-_2rem))] overflow-hidden rounded-xl shadow-2xl ring-1 ring-black/10"
                    :class="toastTheme.panel"
                    role="status"
                    aria-live="polite"
                >
                    <div class="flex items-start gap-3 p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/20 text-lg ring-1 ring-white/20">
                            {{ toastTheme.icon }}
                        </span>
                        <div class="min-w-0 flex-1 pt-0.5">
                            <p class="text-sm font-semibold text-white">{{ toastTheme.title }}</p>
                            <p class="mt-0.5 text-sm whitespace-pre-line text-white/90">{{ toast.message }}</p>
                        </div>
                        <button
                            type="button"
                            class="rounded-lg p-1 text-lg leading-none text-white/70 transition hover:bg-white/10 hover:text-white"
                            aria-label="Fermer la notification"
                            @click="hideToast"
                        >
                            ✕
                        </button>
                    </div>
                    <div class="h-1 bg-black/10">
                        <div class="h-full bg-white/80 transition-[width] duration-100 ease-linear" :style="{ width: toast.progress + '%' }"></div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- En-tête -->
        <header class="flex flex-col gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex min-w-0 items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-600 text-2xl text-white shadow-md shadow-blue-600/20"
                >
                    🏙️
                </div>
                <div class="min-w-0">
                    <h1 class="truncate text-2xl font-bold tracking-tight text-gray-900">Villes &amp; localités</h1>
                    <p class="mt-0.5 text-sm text-gray-500">Gérez les villes, zones de livraison et paramètres régionaux.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <button
                        type="button"
                        :disabled="exporting"
                        class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50"
                        @click="showExportMenu = !showExportMenu"
                    >
                        <span aria-hidden="true">📤</span>
                        <span>{{ exporting ? 'Export en cours…' : 'Exporter' }}</span>
                        <span class="text-xs text-gray-400">▾</span>
                    </button>

                    <div v-if="showExportMenu" class="fixed inset-0 z-[60]" @click="showExportMenu = false"></div>

                    <Transition name="dropdown">
                        <div
                            v-if="showExportMenu"
                            class="absolute right-0 z-[70] mt-2 w-64 overflow-hidden rounded-xl border border-gray-200 bg-white p-1.5 shadow-xl"
                        >
                            <p class="px-2.5 pt-1 pb-1.5 text-[11px] font-semibold tracking-wide text-gray-400 uppercase">Format d'export</p>
                            <button
                                v-for="format in exportFormats"
                                :key="format.value"
                                type="button"
                                class="flex w-full items-center gap-3 rounded-lg px-2.5 py-2 text-left text-sm text-gray-700 transition hover:bg-blue-50"
                                @click="requestExport(format)"
                            >
                                <span class="text-base">{{ format.icon }}</span>
                                <span class="min-w-0">
                                    <span class="block font-medium">{{ format.label }}</span>
                                    <span class="block text-xs text-gray-400">{{ format.hint }}</span>
                                </span>
                            </button>
                        </div>
                    </Transition>
                </div>

                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-blue-700"
                    @click="openCreate"
                >
                    <span aria-hidden="true">➕</span>
                    <span>Nouvelle ville</span>
                </button>
            </div>
        </header>

        <!-- Statistiques -->
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-xs font-medium text-blue-700">Total villes</p>
                    <span class="text-base leading-none">🏙️</span>
                </div>
                <p class="mt-1 text-2xl font-bold text-blue-800">{{ statistiques.total_villes || 0 }}</p>
            </div>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-xs font-medium text-emerald-700">Villes actives</p>
                    <span class="text-base leading-none">✅</span>
                </div>
                <p class="mt-1 text-2xl font-bold text-emerald-800">{{ statistiques.villes_actives || 0 }}</p>
            </div>
            <div class="rounded-xl border border-violet-200 bg-violet-50 px-4 py-3">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-xs font-medium text-violet-700">Zone de livraison</p>
                    <span class="text-base leading-none">🚚</span>
                </div>
                <p class="mt-1 text-2xl font-bold text-violet-800">{{ statistiques.villes_zone_livraison || 0 }}</p>
            </div>
            <div class="rounded-xl border border-orange-200 bg-orange-50 px-4 py-3">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-xs font-medium text-orange-700">Villes inactives</p>
                    <span class="text-base leading-none">⏸️</span>
                </div>
                <p class="mt-1 text-2xl font-bold text-orange-800">{{ statistiques.villes_inactives || 0 }}</p>
            </div>
        </div>

        <!-- Liste des villes -->
        <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-200">
            <div class="border-b border-gray-100 p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-base text-blue-700 ring-1 ring-blue-100">
                            📋
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-gray-900">Liste des villes</h2>
                            <p class="text-xs text-gray-500">{{ paginationLabel }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                            {{ statistiques.villes_actives || 0 }} active(s)
                        </span>
                        <button
                            type="button"
                            class="rounded-lg border border-gray-200 p-2 text-sm text-gray-500 transition hover:bg-gray-50 hover:text-gray-700"
                            title="Actualiser les données"
                            aria-label="Actualiser les données"
                            @click="refresh"
                        >
                            <span :class="{ 'inline-block animate-spin': loading }">🔄</span>
                        </button>
                    </div>
                </div>

                <!-- Filtres -->
                <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-6">
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-gray-600" for="ville-recherche">🔍 Recherche</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-gray-400">🔍</span>
                            <input
                                id="ville-recherche"
                                v-model="filtres.recherche"
                                type="search"
                                class="input pr-9 pl-9"
                                placeholder="Nom, code, pays…"
                                @input="onSearchInput"
                            />
                            <button
                                v-if="filtres.recherche"
                                type="button"
                                class="absolute inset-y-0 right-2 my-auto flex h-6 w-6 items-center justify-center rounded-md text-gray-400 transition hover:bg-gray-100 hover:text-gray-600"
                                aria-label="Effacer la recherche"
                                @click="clearSearch"
                            >
                                ✕
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600" for="ville-pays">🌍 Pays</label>
                        <select id="ville-pays" v-model="filtres.pays" class="input" @change="loadVilles(1)">
                            <option value="">Tous les pays</option>
                            <option v-for="pays in paysList" :key="pays" :value="pays === 'Non spécifié' ? '' : pays">
                                {{ pays }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600" for="ville-statut">📊 Statut</label>
                        <select id="ville-statut" v-model="filtres.actif" class="input" @change="loadVilles(1)">
                            <option value="">Tous les statuts</option>
                            <option value="true">Actives</option>
                            <option value="false">Inactives</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600" for="ville-livraison">🚚 Livraison</label>
                        <select id="ville-livraison" v-model="filtres.zone_livraison" class="input" @change="loadVilles(1)">
                            <option value="">Toutes</option>
                            <option value="true">Disponible</option>
                            <option value="false">Non disponible</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button
                            type="button"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-gray-600 shadow-sm transition hover:bg-gray-50 hover:text-gray-800"
                            @click="resetFilters"
                        >
                            <span aria-hidden="true">↺</span>
                            <span>Réinitialiser</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tableau -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50/80">
                        <tr>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold tracking-wide text-gray-500 uppercase">
                                <button type="button" class="inline-flex items-center gap-1 transition hover:text-gray-800" @click="sortBy('nom')">
                                    Ville <span class="text-gray-400">{{ sortIndicator('nom') }}</span>
                                </button>
                            </th>
                            <th class="hidden px-4 py-3 text-left text-[11px] font-semibold tracking-wide text-gray-500 uppercase sm:table-cell">
                                <button type="button" class="inline-flex items-center gap-1 transition hover:text-gray-800" @click="sortBy('pays')">
                                    Localisation <span class="text-gray-400">{{ sortIndicator('pays') }}</span>
                                </button>
                            </th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold tracking-wide text-gray-500 uppercase">Livraison</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold tracking-wide text-gray-500 uppercase">Statut</th>
                            <th class="hidden px-4 py-3 text-left text-[11px] font-semibold tracking-wide text-gray-500 uppercase lg:table-cell">
                                Créée le
                            </th>
                            <th class="px-4 py-3 text-right text-[11px] font-semibold tracking-wide text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        <!-- Chargement -->
                        <template v-if="loading">
                            <tr v-for="n in 6" :key="`skeleton-${n}`">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="h-10 w-10 animate-pulse rounded-xl bg-gray-100"></div>
                                        <div class="space-y-2">
                                            <div class="h-3 w-28 animate-pulse rounded bg-gray-100"></div>
                                            <div class="h-2.5 w-16 animate-pulse rounded bg-gray-100"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="hidden px-4 py-3 sm:table-cell">
                                    <div class="h-3 w-24 animate-pulse rounded bg-gray-100"></div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="h-5 w-24 animate-pulse rounded-full bg-gray-100"></div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="h-5 w-16 animate-pulse rounded-full bg-gray-100"></div>
                                </td>
                                <td class="hidden px-4 py-3 lg:table-cell">
                                    <div class="h-3 w-20 animate-pulse rounded bg-gray-100"></div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="ml-auto h-8 w-8 animate-pulse rounded-lg bg-gray-100"></div>
                                </td>
                            </tr>
                        </template>

                        <!-- Données -->
                        <template v-else-if="villes.length">
                            <tr v-for="ville in villes" :key="ville.id" class="group transition-colors hover:bg-blue-50/40">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-blue-100 to-indigo-100 text-sm font-bold text-blue-700 ring-1 ring-blue-200/60"
                                        >
                                            {{ initial(ville) }}
                                        </div>
                                        <div class="min-w-0">
                                            <button
                                                type="button"
                                                class="block max-w-[16rem] truncate text-left text-sm font-semibold text-gray-900 transition hover:text-blue-700"
                                                @click="openView(ville)"
                                            >
                                                {{ ville.nom }}
                                            </button>
                                            <div class="mt-0.5 flex items-center gap-1.5">
                                                <span
                                                    class="rounded bg-gray-100 px-1.5 py-0.5 text-[10px] font-semibold tracking-wide text-gray-600 uppercase"
                                                >
                                                    {{ ville.code || 'Sans code' }}
                                                </span>
                                                <span class="truncate text-xs text-gray-400 sm:hidden">{{ ville.pays }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="hidden px-4 py-3 whitespace-nowrap sm:table-cell">
                                    <div class="text-sm font-medium text-gray-800">{{ ville.pays || '—' }}</div>
                                    <div class="text-xs text-gray-400">CP {{ ville.code_postal || '—' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        :class="
                                            ville.zone_livraison
                                                ? 'bg-emerald-50 text-emerald-700 ring-emerald-200'
                                                : 'bg-gray-50 text-gray-500 ring-gray-200'
                                        "
                                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1"
                                    >
                                        <span
                                            :class="ville.zone_livraison ? 'bg-emerald-500' : 'bg-gray-400'"
                                            class="h-1.5 w-1.5 rounded-full"
                                        ></span>
                                        {{ ville.zone_livraison ? 'Disponible' : 'Non disponible' }}
                                    </span>
                                    <div
                                        v-if="ville.zone_livraison && ville.transporteur_principal"
                                        class="mt-1 max-w-[10rem] truncate text-xs text-gray-500"
                                    >
                                        🚚 {{ ville.transporteur_principal }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 transition hover:brightness-95"
                                        :class="
                                            ville.actif
                                                ? 'bg-emerald-50 text-emerald-700 ring-emerald-200'
                                                : 'bg-orange-50 text-orange-700 ring-orange-200'
                                        "
                                        :title="ville.actif ? 'Cliquer pour désactiver' : 'Cliquer pour activer'"
                                        @click="requestToggleStatus(ville)"
                                    >
                                        <span :class="ville.actif ? 'bg-emerald-500' : 'bg-orange-400'" class="h-1.5 w-1.5 rounded-full"></span>
                                        {{ ville.actif ? 'Active' : 'Inactive' }}
                                    </button>
                                </td>
                                <td class="hidden px-4 py-3 text-xs whitespace-nowrap text-gray-500 lg:table-cell">
                                    {{ formatDate(ville.created_at) }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        data-action-menu-trigger
                                        class="rounded-lg p-2 text-gray-500 transition hover:bg-gray-100 hover:text-gray-900"
                                        :class="actionMenu?.ville?.id === ville.id ? 'bg-gray-100 text-gray-900' : ''"
                                        :aria-expanded="actionMenu?.ville?.id === ville.id"
                                        aria-haspopup="menu"
                                        title="Actions"
                                        aria-label="Actions"
                                        @click="toggleActionMenu(ville, $event)"
                                    >
                                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <circle cx="10" cy="4" r="1.6" />
                                            <circle cx="10" cy="10" r="1.6" />
                                            <circle cx="10" cy="16" r="1.6" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        </template>

                        <!-- État vide -->
                        <tr v-else>
                            <td colspan="6" class="px-6 py-14 text-center">
                                <div
                                    class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-blue-50 to-indigo-50 text-3xl ring-1 ring-blue-100"
                                >
                                    🏙️
                                </div>
                                <h3 class="mt-3 text-base font-semibold text-gray-900">
                                    {{ hasActiveFilters ? 'Aucune ville ne correspond aux filtres' : 'Aucune ville enregistrée' }}
                                </h3>
                                <p class="mx-auto mt-1 max-w-sm text-sm text-gray-500">
                                    {{
                                        hasActiveFilters
                                            ? 'Modifiez ou réinitialisez les filtres pour retrouver vos villes.'
                                            : 'Créez votre première ville pour configurer les livraisons et les paramètres régionaux.'
                                    }}
                                </p>
                                <div class="mt-4 flex items-center justify-center gap-2">
                                    <button
                                        v-if="hasActiveFilters"
                                        type="button"
                                        class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50"
                                        @click="resetFilters"
                                    >
                                        ↺ Réinitialiser les filtres
                                    </button>
                                    <button
                                        v-else
                                        type="button"
                                        class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700"
                                        @click="openCreate"
                                    >
                                        ➕ Créer une ville
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div
                v-if="pagination"
                class="flex flex-col gap-3 border-t border-gray-100 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex flex-wrap items-center gap-3 text-xs text-gray-500">
                    <span>{{ paginationLabel }}</span>
                    <label class="flex items-center gap-1.5">
                        Par page
                        <select
                            v-model.number="perPage"
                            class="rounded-lg border border-gray-200 bg-white px-2 py-1 text-xs font-medium text-gray-700 transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                            @change="loadVilles(1)"
                        >
                            <option :value="10">10</option>
                            <option :value="15">15</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                        </select>
                    </label>
                </div>
                <div v-if="pagination.total > 0" class="flex items-center gap-1">
                    <button
                        type="button"
                        class="rounded-lg border border-gray-200 px-2.5 py-1.5 text-sm font-medium text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40"
                        :disabled="!pagination.prev_page_url"
                        aria-label="Page précédente"
                        @click="loadVilles(pagination.current_page - 1)"
                    >
                        ‹
                    </button>
                    <button
                        v-for="page in pageNumbers"
                        :key="page"
                        type="button"
                        class="min-w-[2rem] rounded-lg px-2.5 py-1.5 text-sm font-semibold transition"
                        :class="
                            page === pagination.current_page
                                ? 'bg-blue-600 text-white shadow-sm'
                                : 'border border-gray-200 text-gray-600 hover:bg-gray-50'
                        "
                        @click="loadVilles(page)"
                    >
                        {{ page }}
                    </button>
                    <button
                        type="button"
                        class="rounded-lg border border-gray-200 px-2.5 py-1.5 text-sm font-medium text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40"
                        :disabled="!pagination.next_page_url"
                        aria-label="Page suivante"
                        @click="loadVilles(pagination.current_page + 1)"
                    >
                        ›
                    </button>
                </div>
            </div>
        </section>

        <!-- Modal d'ajout / modification -->
        <Teleport to="body">
            <Transition name="modal">
                <div
                    v-if="showForm"
                    class="fixed inset-0 z-[9999] flex items-start justify-center overflow-y-auto bg-gray-900/60 p-3 backdrop-blur-sm sm:items-center sm:p-6"
                    @click.self="requestCloseForm"
                >
                    <div class="my-auto w-full max-w-3xl overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-black/5">
                        <!-- En-tête du modal -->
                        <div class="relative overflow-hidden bg-gradient-to-r from-blue-600 via-blue-600 to-indigo-600 px-5 py-5 text-white sm:px-6">
                            <div class="pointer-events-none absolute -top-16 -right-12 h-40 w-40 rounded-full bg-white/10"></div>
                            <div class="pointer-events-none absolute -bottom-20 left-24 h-40 w-40 rounded-full bg-white/5"></div>

                            <div class="relative flex items-start justify-between gap-4">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/20 text-2xl ring-1 ring-white/20"
                                    >
                                        {{ isEditing ? '✏️' : '🏙️' }}
                                    </div>
                                    <div>
                                        <h2 class="text-lg font-bold">
                                            {{ isEditing ? 'Modifier la ville' : 'Nouvelle ville' }}
                                        </h2>
                                        <p class="text-sm text-blue-100">
                                            {{
                                                isEditing
                                                    ? `Mise à jour de « ${form.nom || 'la ville'} ».`
                                                    : 'Ajoutez une ville et configurez sa zone de livraison.'
                                            }}
                                        </p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    class="rounded-lg p-1.5 text-2xl leading-none text-white/70 transition hover:bg-white/10 hover:text-white"
                                    aria-label="Fermer"
                                    @click="requestCloseForm"
                                >
                                    ✕
                                </button>
                            </div>

                            <div class="relative mt-4 flex flex-wrap gap-2 text-[11px] font-semibold">
                                <span class="rounded-full bg-white/20 px-3 py-1 ring-1 ring-white/20">🏙️ Identité</span>
                                <span class="rounded-full bg-white/10 px-3 py-1">🚚 Livraison</span>
                                <span class="rounded-full bg-white/10 px-3 py-1">⚙️ Paramètres</span>
                            </div>
                        </div>

                        <form @submit.prevent="saveVille">
                            <div class="max-h-[70vh] space-y-4 overflow-y-auto bg-gray-50 px-4 py-5 sm:px-6">
                                <div
                                    v-if="formError"
                                    class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
                                >
                                    <span class="text-lg">⚠️</span>
                                    <p>{{ formError }}</p>
                                </div>

                                <!-- Identité et localisation -->
                                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                                    <div class="mb-4 flex items-start gap-3">
                                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-base text-blue-700">
                                            🏙️
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-semibold text-gray-900">Identité et localisation</h3>
                                            <p class="text-xs text-gray-500">Nom, code et rattachement géographique de la ville.</p>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                        <div class="sm:col-span-2 lg:col-span-1">
                                            <label class="mb-1.5 block text-sm font-medium text-gray-700" for="ville-nom">
                                                Nom de la ville <span class="text-rose-500">*</span>
                                            </label>
                                            <input
                                                id="ville-nom"
                                                v-model.trim="form.nom"
                                                type="text"
                                                class="input"
                                                required
                                                placeholder="Ex : Douala"
                                            />
                                        </div>
                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-gray-700" for="ville-code">Code</label>
                                            <input
                                                id="ville-code"
                                                v-model.trim="form.code"
                                                type="text"
                                                class="input uppercase"
                                                placeholder="Ex : DLA"
                                            />
                                            <p class="mt-1 text-[11px] text-gray-400">Généré automatiquement si vide.</p>
                                        </div>
                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-gray-700" for="ville-pays-form">
                                                Pays <span class="text-rose-500">*</span>
                                            </label>
                                            <input
                                                id="ville-pays-form"
                                                v-model.trim="form.pays"
                                                type="text"
                                                class="input"
                                                required
                                                placeholder="Ex : Cameroun"
                                            />
                                        </div>
                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-gray-700" for="ville-cp">Code postal</label>
                                            <input id="ville-cp" v-model.trim="form.code_postal" type="text" class="input" placeholder="Ex : 00237" />
                                        </div>
                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-gray-700" for="ville-zone-horaire">
                                                Zone horaire
                                            </label>
                                            <input
                                                id="ville-zone-horaire"
                                                v-model.trim="form.zone_horaire"
                                                type="text"
                                                class="input"
                                                placeholder="Ex : GMT+1"
                                            />
                                        </div>
                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-gray-700" for="ville-monnaie">Monnaie</label>
                                            <input id="ville-monnaie" v-model.trim="form.monnaie" type="text" class="input" placeholder="Ex : FCFA" />
                                        </div>
                                    </div>
                                </section>

                                <!-- Zone de livraison -->
                                <section class="rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm sm:p-5">
                                    <div class="mb-4 flex items-start gap-3">
                                        <div
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-base text-emerald-700"
                                        >
                                            🚚
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-semibold text-gray-900">Zone de livraison</h3>
                                            <p class="text-xs text-gray-500">Indiquez si la ville est desservie par la livraison.</p>
                                        </div>
                                    </div>

                                    <label
                                        class="flex cursor-pointer items-center justify-between gap-4 rounded-xl border p-3.5 transition"
                                        :class="
                                            form.zone_livraison
                                                ? 'border-emerald-200 bg-emerald-50/60'
                                                : 'border-gray-200 bg-gray-50/60 hover:bg-white'
                                        "
                                    >
                                        <span class="min-w-0">
                                            <span class="block text-sm font-semibold text-gray-900">Livraison disponible dans cette ville</span>
                                            <span class="mt-0.5 block text-xs text-gray-500">
                                                La ville pourra être sélectionnée comme zone de livraison.
                                            </span>
                                        </span>
                                        <span class="relative inline-flex h-6 w-11 shrink-0 items-center">
                                            <input v-model="form.zone_livraison" type="checkbox" class="peer sr-only" />
                                            <span
                                                class="h-6 w-11 rounded-full bg-gray-300 transition peer-checked:bg-emerald-500 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-400/40"
                                            ></span>
                                            <span
                                                class="absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"
                                            ></span>
                                        </span>
                                    </label>

                                    <Transition name="collapse">
                                        <div v-if="form.zone_livraison" class="mt-4">
                                            <label class="mb-1.5 block text-sm font-medium text-gray-700" for="ville-transporteur">
                                                Transporteur principal
                                            </label>
                                            <input
                                                id="ville-transporteur"
                                                v-model.trim="form.transporteur_principal"
                                                type="text"
                                                class="input"
                                                placeholder="Ex : Trans Express"
                                            />
                                            <p class="mt-1.5 text-xs text-gray-500">
                                                Facultatif — utilisé par défaut pour les livraisons de cette ville.
                                            </p>
                                        </div>
                                    </Transition>
                                </section>

                                <!-- Statut et notes -->
                                <section class="rounded-2xl border border-violet-100 bg-white p-4 shadow-sm sm:p-5">
                                    <div class="mb-4 flex items-start gap-3">
                                        <div
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-violet-100 text-base text-violet-700"
                                        >
                                            ⚙️
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-semibold text-gray-900">Statut et notes</h3>
                                            <p class="text-xs text-gray-500">Disponibilité de la ville et informations internes.</p>
                                        </div>
                                    </div>

                                    <div class="space-y-4">
                                        <label
                                            class="flex cursor-pointer items-center justify-between gap-4 rounded-xl border p-3.5 transition"
                                            :class="form.actif ? 'border-violet-200 bg-violet-50/60' : 'border-gray-200 bg-gray-50/60 hover:bg-white'"
                                        >
                                            <span class="min-w-0">
                                                <span class="block text-sm font-semibold text-gray-900">Ville active</span>
                                                <span class="mt-0.5 block text-xs text-gray-500">
                                                    Une ville inactive reste visible mais n'est plus proposée.
                                                </span>
                                            </span>
                                            <span class="relative inline-flex h-6 w-11 shrink-0 items-center">
                                                <input v-model="form.actif" type="checkbox" class="peer sr-only" />
                                                <span
                                                    class="h-6 w-11 rounded-full bg-gray-300 transition peer-checked:bg-violet-600 peer-focus-visible:ring-2 peer-focus-visible:ring-violet-400/40"
                                                ></span>
                                                <span
                                                    class="absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"
                                                ></span>
                                            </span>
                                        </label>

                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-gray-700" for="ville-notes">Notes internes</label>
                                            <textarea
                                                id="ville-notes"
                                                v-model.trim="form.notes"
                                                rows="3"
                                                class="input resize-none"
                                                placeholder="Informations complémentaires…"
                                            ></textarea>
                                        </div>
                                    </div>
                                </section>
                            </div>

                            <!-- Actions -->
                            <div
                                class="flex flex-col-reverse gap-3 border-t border-gray-200 bg-white px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
                            >
                                <p class="text-xs text-gray-500"><span class="text-rose-500">*</span> Champs obligatoires</p>
                                <div class="flex flex-col-reverse gap-2 sm:flex-row">
                                    <button
                                        type="button"
                                        :disabled="saving"
                                        class="rounded-xl border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 disabled:opacity-50"
                                        @click="requestCloseForm"
                                    >
                                        Annuler
                                    </button>
                                    <button
                                        type="submit"
                                        :disabled="saving"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        <span
                                            v-if="saving"
                                            class="h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"
                                        ></span>
                                        <span>{{ saving ? 'Enregistrement…' : isEditing ? 'Enregistrer les modifications' : 'Créer la ville' }}</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Modal de visualisation -->
        <Teleport to="body">
            <Transition name="modal">
                <div
                    v-if="showView && selectedVille"
                    class="fixed inset-0 z-[9999] flex items-start justify-center overflow-y-auto bg-gray-900/60 p-3 backdrop-blur-sm sm:items-center sm:p-6"
                    @click.self="closeView"
                >
                    <div class="my-auto w-full max-w-3xl overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-black/5">
                        <!-- En-tête -->
                        <div class="relative overflow-hidden bg-gradient-to-r from-slate-800 via-slate-800 to-blue-900 px-5 py-5 text-white sm:px-6">
                            <div class="pointer-events-none absolute -top-16 -right-12 h-40 w-40 rounded-full bg-white/10"></div>
                            <div class="pointer-events-none absolute -bottom-20 left-24 h-40 w-40 rounded-full bg-white/5"></div>

                            <div class="relative flex items-start justify-between gap-4">
                                <div class="flex min-w-0 items-center gap-3">
                                    <div
                                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-xl font-bold ring-1 ring-white/20"
                                    >
                                        {{ initial(selectedVille) }}
                                    </div>
                                    <div class="min-w-0">
                                        <h2 class="truncate text-xl font-bold">{{ selectedVille.nom }}</h2>
                                        <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                                            <span class="rounded-full bg-white/10 px-2.5 py-0.5 tracking-wide ring-1 ring-white/20">
                                                {{ selectedVille.code || 'Sans code' }}
                                            </span>
                                            <span
                                                class="rounded-full px-2.5 py-0.5 ring-1"
                                                :class="
                                                    selectedVille.actif
                                                        ? 'bg-emerald-400/20 text-emerald-100 ring-emerald-300/30'
                                                        : 'bg-rose-400/20 text-rose-100 ring-rose-300/30'
                                                "
                                            >
                                                {{ selectedVille.actif ? 'Active' : 'Inactive' }}
                                            </span>
                                            <span v-if="selectedVille.zone_livraison" class="rounded-full bg-white/10 px-2.5 py-0.5">
                                                🚚 Livraison disponible
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    class="rounded-lg p-1.5 text-2xl leading-none text-white/70 transition hover:bg-white/10 hover:text-white"
                                    aria-label="Fermer"
                                    @click="closeView"
                                >
                                    ✕
                                </button>
                            </div>
                        </div>

                        <!-- Contenu -->
                        <div class="max-h-[65vh] space-y-4 overflow-y-auto bg-gray-50 px-4 py-5 sm:px-6">
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                                    <div class="mb-3 flex items-center gap-2">
                                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-100 text-sm text-blue-700">🏙️</span>
                                        <h3 class="text-sm font-semibold text-gray-900">Identité</h3>
                                    </div>
                                    <dl class="grid grid-cols-2 gap-2.5">
                                        <div class="rounded-xl bg-gray-50 px-3 py-2">
                                            <dt class="text-[10px] font-semibold tracking-wide text-gray-400 uppercase">Nom</dt>
                                            <dd class="mt-0.5 truncate text-sm font-semibold text-gray-900">{{ selectedVille.nom }}</dd>
                                        </div>
                                        <div class="rounded-xl bg-gray-50 px-3 py-2">
                                            <dt class="text-[10px] font-semibold tracking-wide text-gray-400 uppercase">Code</dt>
                                            <dd class="mt-0.5 truncate text-sm font-semibold text-gray-900">
                                                {{ selectedVille.code || '—' }}
                                            </dd>
                                        </div>
                                        <div class="rounded-xl bg-gray-50 px-3 py-2">
                                            <dt class="text-[10px] font-semibold tracking-wide text-gray-400 uppercase">Pays</dt>
                                            <dd class="mt-0.5 truncate text-sm font-semibold text-gray-900">
                                                {{ selectedVille.pays || '—' }}
                                            </dd>
                                        </div>
                                        <div class="rounded-xl bg-gray-50 px-3 py-2">
                                            <dt class="text-[10px] font-semibold tracking-wide text-gray-400 uppercase">Code postal</dt>
                                            <dd class="mt-0.5 truncate text-sm font-semibold text-gray-900">
                                                {{ selectedVille.code_postal || '—' }}
                                            </dd>
                                        </div>
                                    </dl>
                                </section>

                                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                                    <div class="mb-3 flex items-center gap-2">
                                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-sm text-violet-700"
                                            >🌍</span
                                        >
                                        <h3 class="text-sm font-semibold text-gray-900">Paramètres régionaux</h3>
                                    </div>
                                    <dl class="grid grid-cols-2 gap-2.5">
                                        <div class="rounded-xl bg-gray-50 px-3 py-2">
                                            <dt class="text-[10px] font-semibold tracking-wide text-gray-400 uppercase">Zone horaire</dt>
                                            <dd class="mt-0.5 truncate text-sm font-semibold text-gray-900">
                                                {{ selectedVille.zone_horaire || '—' }}
                                            </dd>
                                        </div>
                                        <div class="rounded-xl bg-gray-50 px-3 py-2">
                                            <dt class="text-[10px] font-semibold tracking-wide text-gray-400 uppercase">Monnaie</dt>
                                            <dd class="mt-0.5 truncate text-sm font-semibold text-gray-900">
                                                {{ selectedVille.monnaie || '—' }}
                                            </dd>
                                        </div>
                                        <div class="col-span-2 rounded-xl bg-gray-50 px-3 py-2">
                                            <dt class="text-[10px] font-semibold tracking-wide text-gray-400 uppercase">Créée le</dt>
                                            <dd class="mt-0.5 text-sm font-semibold text-gray-900">
                                                {{ formatDate(selectedVille.created_at) }}
                                            </dd>
                                        </div>
                                    </dl>
                                </section>

                                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:col-span-2">
                                    <div class="mb-3 flex items-center gap-2">
                                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-sm text-emerald-700"
                                            >🚚</span
                                        >
                                        <h3 class="text-sm font-semibold text-gray-900">Livraison</h3>
                                    </div>
                                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                        <div class="flex items-center justify-between gap-3 rounded-xl bg-gray-50 px-3 py-2.5">
                                            <span class="text-sm text-gray-600">Zone de livraison</span>
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1"
                                                :class="
                                                    selectedVille.zone_livraison
                                                        ? 'bg-emerald-50 text-emerald-700 ring-emerald-200'
                                                        : 'bg-gray-100 text-gray-500 ring-gray-200'
                                                "
                                            >
                                                <span
                                                    :class="selectedVille.zone_livraison ? 'bg-emerald-500' : 'bg-gray-400'"
                                                    class="h-1.5 w-1.5 rounded-full"
                                                ></span>
                                                {{ selectedVille.zone_livraison ? 'Disponible' : 'Non disponible' }}
                                            </span>
                                        </div>
                                        <div class="flex items-center justify-between gap-3 rounded-xl bg-gray-50 px-3 py-2.5">
                                            <span class="text-sm text-gray-600">Transporteur principal</span>
                                            <span class="max-w-[60%] truncate text-sm font-semibold text-gray-900">
                                                {{ selectedVille.transporteur_principal || '—' }}
                                            </span>
                                        </div>
                                    </div>
                                    <div v-if="selectedVille.notes" class="mt-2.5 rounded-xl border border-amber-100 bg-amber-50/60 px-3 py-2.5">
                                        <p class="text-[10px] font-semibold tracking-wide text-amber-700 uppercase">📝 Notes</p>
                                        <p class="mt-1 text-sm whitespace-pre-wrap text-gray-700">{{ selectedVille.notes }}</p>
                                    </div>
                                </section>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div
                            class="flex flex-col-reverse gap-3 border-t border-gray-200 bg-white px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
                        >
                            <button
                                type="button"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-100"
                                @click="requestDelete(selectedVille)"
                            >
                                🗑️ Supprimer
                            </button>
                            <div class="flex flex-col-reverse gap-2 sm:flex-row">
                                <button
                                    type="button"
                                    class="rounded-xl border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
                                    @click="closeView"
                                >
                                    Fermer
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700"
                                    @click="editSelectedVille"
                                >
                                    ✏️ Modifier
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Menu d'actions -->
        <Teleport to="body">
            <Transition name="dropdown">
                <div
                    v-if="actionMenu"
                    ref="actionMenuRef"
                    class="fixed z-[9998] w-56 overflow-hidden rounded-xl border border-gray-200 bg-white p-1.5 shadow-xl shadow-gray-900/10"
                    role="menu"
                    :style="{ top: `${actionMenu.top}px`, left: `${actionMenu.left}px` }"
                >
                    <p class="truncate px-2.5 py-1.5 text-[11px] font-semibold tracking-wide text-gray-400 uppercase">
                        {{ actionMenu.ville.nom }}
                    </p>
                    <button
                        type="button"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm font-medium text-gray-700 transition hover:bg-gray-100 hover:text-gray-900"
                        @click="runMenuAction(openView)"
                    >
                        <span class="text-base" aria-hidden="true">👁️</span>
                        Voir les détails
                    </button>
                    <button
                        type="button"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm font-medium text-gray-700 transition hover:bg-gray-100 hover:text-gray-900"
                        @click="runMenuAction(openEdit)"
                    >
                        <span class="text-base" aria-hidden="true">✏️</span>
                        Modifier
                    </button>
                    <button
                        type="button"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm font-medium text-gray-700 transition hover:bg-gray-100 hover:text-gray-900"
                        @click="runMenuAction(requestToggleStatus)"
                    >
                        <span class="text-base" aria-hidden="true">{{ actionMenu.ville.actif ? '⏸️' : '▶️' }}</span>
                        {{ actionMenu.ville.actif ? 'Désactiver' : 'Activer' }}
                    </button>
                    <div class="my-1 h-px bg-gray-100"></div>
                    <button
                        type="button"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm font-medium text-rose-600 transition hover:bg-rose-50 hover:text-rose-700"
                        @click="runMenuAction(requestDelete)"
                    >
                        <span class="text-base" aria-hidden="true">🗑️</span>
                        Supprimer
                    </button>
                </div>
            </Transition>
        </Teleport>

        <!-- Modal de confirmation -->
        <Teleport to="body">
            <Transition name="modal">
                <div
                    v-if="confirmState.show"
                    class="fixed inset-0 z-[10000] flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm"
                    @click.self="cancelConfirmation"
                >
                    <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-black/5">
                        <div class="px-6 pt-6 pb-5">
                            <div
                                class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl text-2xl ring-1"
                                :class="confirmTheme.iconClass"
                            >
                                {{ confirmTheme.icon }}
                            </div>
                            <h3 class="mt-4 text-center text-lg font-bold text-gray-900">{{ confirmState.title }}</h3>
                            <p class="mt-1.5 text-center text-sm whitespace-pre-line text-gray-500">{{ confirmState.message }}</p>
                        </div>
                        <div class="flex gap-2 border-t border-gray-100 bg-gray-50 p-4">
                            <button
                                type="button"
                                class="flex-1 rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
                                :disabled="confirmState.loading"
                                @click="cancelConfirmation"
                            >
                                {{ confirmState.cancelLabel }}
                            </button>
                            <button
                                type="button"
                                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition disabled:cursor-not-allowed disabled:opacity-60"
                                :class="confirmTheme.buttonClass"
                                :disabled="confirmState.loading"
                                @click="runConfirmation"
                            >
                                <span
                                    v-if="confirmState.loading"
                                    class="h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"
                                ></span>
                                <span>{{ confirmState.loading ? 'Traitement…' : confirmState.confirmLabel }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<script setup lang="ts">
import { useDataRefresh } from '@/composables/useDataRefresh';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import axiosInstance from '../../lib/axios';

// État principal
const villes = ref([]);
const statistiques = ref({});
const pagination = ref(null);
const loading = ref(false);
const saving = ref(false);
const exporting = ref(false);
const paysList = ref([]);
const perPage = ref(15);

// Filtres et tri
const filtres = reactive({
    recherche: '',
    pays: '',
    actif: '',
    zone_livraison: '',
});

const sort = reactive({
    by: 'nom',
    order: 'asc',
});

// Modales
const showForm = ref(false);
const showView = ref(false);
const showExportMenu = ref(false);
const selectedVille = ref(null);
const formError = ref('');
const formSnapshot = ref('');

const routeIdentifier = (item) => item?.uuid || item?.id;

const createDefaultForm = () => ({
    id: null,
    uuid: null,
    code: '',
    nom: '',
    pays: 'Cameroun',
    code_postal: '',
    zone_horaire: 'GMT+1',
    langues_officielles: ['français'],
    monnaie: 'FCFA',
    notes: '',
    description: '',
    site_web: '',
    email_contact: '',
    telephone_contact: '',
    adresse_contact: '',
    zone_livraison: true,
    transporteur_principal: '',
    conditions_livraison: [],
    restrictions_livraison: [],
    horaires_livraison: [],
    actif: true,
});

const form = reactive(createDefaultForm());

const isEditing = computed(() => Boolean(form.id));
const hasActiveFilters = computed(() => Boolean(filtres.recherche.trim() || filtres.pays || filtres.actif !== '' || filtres.zone_livraison !== ''));

const exportFormats = [
    { value: 'pdf', label: 'PDF complet', hint: 'Document mis en forme', icon: '📋' },
    { value: 'csv', label: 'CSV données', hint: 'Tableur exploitable', icon: '📊' },
    { value: 'txt', label: 'TXT simple', hint: 'Texte brut', icon: '📝' },
];

// Toast
const toast = reactive({
    show: false,
    message: '',
    type: 'success',
    progress: 0,
});

let toastTimer = null;
let toastProgressTimer = null;

const toastTheme = computed(() => {
    const themes = {
        success: {
            panel: 'bg-gradient-to-r from-emerald-600 to-emerald-500',
            icon: '✅',
            title: 'Succès',
        },
        error: {
            panel: 'bg-gradient-to-r from-rose-600 to-rose-500',
            icon: '⛔',
            title: 'Erreur',
        },
        warning: {
            panel: 'bg-gradient-to-r from-amber-500 to-orange-500',
            icon: '⚠️',
            title: 'Attention',
        },
        info: {
            panel: 'bg-gradient-to-r from-sky-600 to-blue-600',
            icon: 'ℹ️',
            title: 'Information',
        },
    };

    return themes[toast.type] ?? themes.info;
});

const showToast = (message, type = 'success') => {
    clearTimeout(toastTimer);
    clearInterval(toastProgressTimer);

    toast.message = message;
    toast.type = type;
    toast.show = true;
    toast.progress = 0;

    const duration = 4500;
    const startedAt = Date.now();

    toastProgressTimer = setInterval(() => {
        toast.progress = Math.min(100, ((Date.now() - startedAt) / duration) * 100);

        if (toast.progress >= 100) {
            hideToast();
        }
    }, 50);

    toastTimer = setTimeout(hideToast, duration);
};

const hideToast = () => {
    clearTimeout(toastTimer);
    clearInterval(toastProgressTimer);
    toast.show = false;
};

// Confirmation
const confirmState = reactive({
    show: false,
    type: 'warning',
    title: '',
    message: '',
    confirmLabel: 'Confirmer',
    cancelLabel: 'Annuler',
    loading: false,
});

let confirmAction = null;

const confirmThemes = {
    danger: {
        icon: '🗑️',
        iconClass: 'bg-rose-50 text-rose-600 ring-rose-100',
        buttonClass: 'bg-rose-600 shadow-rose-600/20 hover:bg-rose-700',
    },
    warning: {
        icon: '⚠️',
        iconClass: 'bg-amber-50 text-amber-600 ring-amber-100',
        buttonClass: 'bg-amber-500 shadow-amber-500/20 hover:bg-amber-600',
    },
    info: {
        icon: 'ℹ️',
        iconClass: 'bg-sky-50 text-sky-600 ring-sky-100',
        buttonClass: 'bg-sky-600 shadow-sky-600/20 hover:bg-sky-700',
    },
    success: {
        icon: '✅',
        iconClass: 'bg-emerald-50 text-emerald-600 ring-emerald-100',
        buttonClass: 'bg-emerald-600 shadow-emerald-600/20 hover:bg-emerald-700',
    },
};

const confirmTheme = computed(() => confirmThemes[confirmState.type] ?? confirmThemes.warning);

const askConfirmation = ({ type = 'warning', title, message, confirmLabel = 'Confirmer', cancelLabel = 'Annuler', action }) => {
    confirmState.type = type;
    confirmState.title = title;
    confirmState.message = message;
    confirmState.confirmLabel = confirmLabel;
    confirmState.cancelLabel = cancelLabel;
    confirmState.loading = false;
    confirmAction = action;
    confirmState.show = true;
};

const cancelConfirmation = () => {
    if (confirmState.loading) {
        return;
    }

    confirmState.show = false;
    confirmAction = null;
};

const runConfirmation = async () => {
    if (!confirmAction || confirmState.loading) {
        return;
    }

    confirmState.loading = true;

    try {
        await confirmAction();
    } catch (error) {
        console.error('Erreur pendant la confirmation :', error);
    } finally {
        confirmState.loading = false;
        confirmState.show = false;
        confirmAction = null;
    }
};

// Chargement des données
let loadRequestId = 0;

const buildFilterParams = () => {
    const params = {};

    if (filtres.recherche.trim()) {
        params.recherche = filtres.recherche.trim();
    }

    if (filtres.pays) {
        params.pays = filtres.pays;
    }

    if (filtres.actif !== '') {
        params.actif = filtres.actif;
    }

    if (filtres.zone_livraison !== '') {
        params.zone_livraison = filtres.zone_livraison;
    }

    return params;
};

const loadVilles = async (page = 1) => {
    const requestId = ++loadRequestId;
    closeActionMenu();
    loading.value = true;

    try {
        const response = await axiosInstance.get('/api/villes', {
            params: {
                page,
                per_page: perPage.value,
                sort_by: sort.by,
                sort_order: sort.order,
                ...buildFilterParams(),
            },
        });

        if (requestId !== loadRequestId) {
            return false;
        }

        villes.value = response.data.data ?? [];
        pagination.value = {
            current_page: response.data.current_page,
            last_page: response.data.last_page,
            per_page: response.data.per_page,
            total: response.data.total,
            from: response.data.from,
            to: response.data.to,
            prev_page_url: response.data.prev_page_url,
            next_page_url: response.data.next_page_url,
        };

        return true;
    } catch (error) {
        console.error('Erreur lors du chargement des villes :', error);

        if (requestId === loadRequestId) {
            villes.value = [];
            pagination.value = null;
            showToast('Impossible de charger la liste des villes.', 'error');
        }

        return false;
    } finally {
        if (requestId === loadRequestId) {
            loading.value = false;
        }
    }
};

const loadStatistiques = async () => {
    try {
        const response = await axiosInstance.get('/api/villes/statistiques');
        statistiques.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques :', error);
    }
};

const loadPays = async () => {
    try {
        const response = await axiosInstance.get('/api/villes/pays');
        paysList.value = Array.isArray(response.data) && response.data.length ? response.data : ['Non spécifié'];
    } catch (error) {
        console.error('Erreur lors du chargement des pays :', error);
        paysList.value = ['Non spécifié'];
    }
};

const refresh = async () => {
    const loaded = await loadVilles(pagination.value?.current_page ?? 1);
    await loadStatistiques();

    if (loaded) {
        showToast('Données actualisées avec succès.', 'info');
    }
};

// Recherche
let searchTimeout = null;

const onSearchInput = () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => loadVilles(1), 400);
};

const clearSearch = () => {
    filtres.recherche = '';
    loadVilles(1);
};

const resetFilters = () => {
    filtres.recherche = '';
    filtres.pays = '';
    filtres.actif = '';
    filtres.zone_livraison = '';
    sort.by = 'nom';
    sort.order = 'asc';
    loadVilles(1);
};

// Tri et pagination
const sortBy = (field) => {
    if (sort.by === field) {
        sort.order = sort.order === 'asc' ? 'desc' : 'asc';
    } else {
        sort.by = field;
        sort.order = 'asc';
    }

    loadVilles(1);
};

const sortIndicator = (field) => {
    if (sort.by !== field) {
        return '↕';
    }

    return sort.order === 'asc' ? '↑' : '↓';
};

const pageNumbers = computed(() => {
    if (!pagination.value) {
        return [];
    }

    const total = pagination.value.last_page;
    const current = pagination.value.current_page;

    if (total <= 7) {
        return Array.from({ length: total }, (_, index) => index + 1);
    }

    const start = Math.max(1, Math.min(current - 2, total - 4));

    return Array.from({ length: 5 }, (_, index) => start + index);
});

const paginationLabel = computed(() => {
    if (!pagination.value || !pagination.value.total) {
        return 'Aucun résultat';
    }

    return `Affichage de ${pagination.value.from} à ${pagination.value.to} sur ${pagination.value.total} ville(s)`;
});

// Formulaire
const fillForm = (ville = null) => {
    const nextForm = createDefaultForm();

    if (ville) {
        Object.keys(nextForm).forEach((key) => {
            if (ville[key] !== undefined && ville[key] !== null) {
                nextForm[key] = ville[key];
            }
        });
        nextForm.id = ville.id;
        nextForm.uuid = ville.uuid ?? null;
    }

    Object.assign(form, nextForm);
};

const snapshotForm = () => {
    formSnapshot.value = JSON.stringify(form);
};

const isFormDirty = computed(() => showForm.value && JSON.stringify(form) !== formSnapshot.value);

const openCreate = () => {
    formError.value = '';
    fillForm();
    snapshotForm();
    showForm.value = true;
};

const openEdit = (ville) => {
    formError.value = '';
    fillForm(ville);
    snapshotForm();
    showForm.value = true;
};

const closeForm = () => {
    showForm.value = false;
    formError.value = '';
};

const requestCloseForm = () => {
    if (saving.value) {
        return;
    }

    if (!isFormDirty.value) {
        closeForm();
        return;
    }

    askConfirmation({
        type: 'warning',
        title: 'Abandonner les modifications ?',
        message: 'Les informations saisies dans le formulaire seront perdues.',
        confirmLabel: 'Abandonner',
        action: () => {
            closeForm();
        },
    });
};

const saveVille = async () => {
    const editing = isEditing.value;
    const currentPage = pagination.value?.current_page ?? 1;

    formError.value = '';
    saving.value = true;

    try {
        if (editing) {
            await axiosInstance.put(`/api/villes/${routeIdentifier(form)}`, { ...form });
            showToast('Ville modifiée avec succès.', 'success');
        } else {
            await axiosInstance.post('/api/villes', { ...form });
            showToast('Ville créée avec succès.', 'success');
        }

        closeForm();
        await Promise.all([loadVilles(editing ? currentPage : 1), loadStatistiques()]);
    } catch (error) {
        console.error('Erreur lors de la sauvegarde de la ville :', error);

        const validationErrors = error.response?.data?.errors;
        const firstError = validationErrors ? Object.values(validationErrors)[0] : null;

        formError.value =
            (Array.isArray(firstError) ? firstError[0] : firstError) || error.response?.data?.error || 'Erreur lors de la sauvegarde de la ville.';

        showToast(formError.value, 'error');
    } finally {
        saving.value = false;
    }
};

// Visualisation
const openView = async (ville) => {
    selectedVille.value = ville;
    showView.value = true;

    try {
        const response = await axiosInstance.get(`/api/villes/${routeIdentifier(ville)}`);

        if (routeIdentifier(selectedVille.value) === routeIdentifier(ville)) {
            selectedVille.value = response.data;
        }
    } catch (error) {
        console.error('Erreur lors du chargement des détails de la ville :', error);
    }
};

const closeView = () => {
    showView.value = false;
};

const editSelectedVille = () => {
    const ville = selectedVille.value;

    if (!ville) {
        return;
    }

    showView.value = false;
    openEdit(ville);
};

// Menu d'actions
const actionMenu = ref(null);
const actionMenuRef = ref(null);

const closeActionMenu = () => {
    actionMenu.value = null;
};

const toggleActionMenu = (ville, event) => {
    if (actionMenu.value?.ville?.id === ville.id) {
        closeActionMenu();
        return;
    }

    const rect = event.currentTarget.getBoundingClientRect();
    const menuWidth = 224;
    const menuHeight = 224;
    const margin = 12;

    const left = Math.min(Math.max(margin, rect.right - menuWidth), window.innerWidth - menuWidth - margin);
    const top = rect.bottom + 6 + menuHeight > window.innerHeight - margin ? Math.max(margin, rect.top - menuHeight - 6) : rect.bottom + 6;

    actionMenu.value = { ville, top, left };
};

const runMenuAction = (handler) => {
    const ville = actionMenu.value?.ville;
    closeActionMenu();

    if (ville) {
        handler(ville);
    }
};

const onDocumentPointerDown = (event) => {
    if (!actionMenu.value) {
        return;
    }

    const target = event.target;

    if (target instanceof Element && (actionMenuRef.value?.contains(target) || target.closest('[data-action-menu-trigger]'))) {
        return;
    }

    closeActionMenu();
};

const onViewportChange = () => {
    if (actionMenu.value) {
        closeActionMenu();
    }
};

// Actions
const requestDelete = (ville) => {
    if (!ville) {
        return;
    }

    askConfirmation({
        type: 'danger',
        title: 'Supprimer cette ville ?',
        message: `La ville « ${ville.nom} » sera définitivement supprimée.\nCette action est irréversible.`,
        confirmLabel: 'Supprimer',
        action: () => deleteVille(ville),
    });
};

const deleteVille = async (ville) => {
    const currentPage = pagination.value?.current_page ?? 1;
    const isLastRowOnPage = villes.value.length === 1;

    try {
        await axiosInstance.delete(`/api/villes/${routeIdentifier(ville)}`);

        if (routeIdentifier(selectedVille.value) === routeIdentifier(ville)) {
            closeView();
        }

        showToast('Ville supprimée avec succès.', 'success');

        const targetPage = isLastRowOnPage && currentPage > 1 ? currentPage - 1 : currentPage;
        await Promise.all([loadVilles(targetPage), loadStatistiques()]);
    } catch (error) {
        console.error('Erreur lors de la suppression de la ville :', error);
        showToast(error.response?.data?.error || 'Erreur lors de la suppression de la ville.', 'error');
    }
};

const requestToggleStatus = (ville) => {
    if (!ville) {
        return;
    }

    const nextStatus = !ville.actif;

    askConfirmation({
        type: nextStatus ? 'info' : 'warning',
        title: nextStatus ? 'Activer cette ville ?' : 'Désactiver cette ville ?',
        message: nextStatus
            ? `La ville « ${ville.nom} » sera de nouveau proposée dans les sélecteurs.`
            : `La ville « ${ville.nom} » ne sera plus proposée dans les sélecteurs, sans être supprimée.`,
        confirmLabel: nextStatus ? 'Activer' : 'Désactiver',
        action: () => toggleStatus(ville, nextStatus),
    });
};

const toggleStatus = async (ville, nextStatus) => {
    try {
        await axiosInstance.put(`/api/villes/${routeIdentifier(ville)}`, { ...ville, actif: nextStatus });
        showToast(nextStatus ? 'Ville activée avec succès.' : 'Ville désactivée avec succès.', nextStatus ? 'success' : 'warning');
        await Promise.all([loadVilles(pagination.value?.current_page ?? 1), loadStatistiques()]);
    } catch (error) {
        console.error('Erreur lors du changement de statut :', error);
        showToast(error.response?.data?.error || 'Erreur lors du changement de statut.', 'error');
    }
};

// Export
const requestExport = (format) => {
    showExportMenu.value = false;

    askConfirmation({
        type: 'info',
        title: 'Exporter les villes ?',
        message: `Le fichier « ${format.label} » sera téléchargé avec les filtres actuels.`,
        confirmLabel: 'Télécharger',
        action: () => exportData(format),
    });
};

const exportData = async (format) => {
    exporting.value = true;

    try {
        const response = await axiosInstance.get('/api/villes/export', {
            params: {
                format: format.value,
                ...buildFilterParams(),
            },
            responseType: 'blob',
        });

        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `villes_${new Date().toISOString().split('T')[0]}.${format.value}`);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);

        showToast(`Export ${format.label} réalisé avec succès.`, 'success');
    } catch (error) {
        console.error("Erreur lors de l'export :", error);
        showToast("Erreur lors de l'export des villes.", 'error');
    } finally {
        exporting.value = false;
    }
};

// Utilitaires
const initial = (ville) => {
    const name = ville?.nom?.trim();

    return name ? name.charAt(0).toUpperCase() : '?';
};

const formatDate = (value) => {
    if (!value) {
        return '—';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    return new Intl.DateTimeFormat('fr-FR', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(date);
};

// Clavier et verrouillage du défilement
const anyOverlayOpen = computed(() => showForm.value || showView.value || confirmState.show);

const handleKeydown = (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    if (actionMenu.value) {
        closeActionMenu();
        return;
    }

    if (confirmState.show) {
        cancelConfirmation();
        return;
    }

    if (showForm.value) {
        requestCloseForm();
        return;
    }

    if (showView.value) {
        closeView();
    }
};

watch(anyOverlayOpen, (isOpen) => {
    if (typeof document === 'undefined') {
        return;
    }

    document.body.style.overflow = isOpen ? 'hidden' : '';
});

// Initialisation
useDataRefresh(['villes', 'agences'], async () => {
    await Promise.all([loadVilles(pagination.value?.current_page ?? 1), loadStatistiques()]);
});

onMounted(() => {
    loadVilles();
    loadStatistiques();
    loadPays();
    window.addEventListener('keydown', handleKeydown);
    document.addEventListener('pointerdown', onDocumentPointerDown);
    window.addEventListener('resize', onViewportChange);
    window.addEventListener('scroll', onViewportChange, true);
});

onBeforeUnmount(() => {
    clearTimeout(searchTimeout);
    clearTimeout(toastTimer);
    clearInterval(toastProgressTimer);
    window.removeEventListener('keydown', handleKeydown);
    document.removeEventListener('pointerdown', onDocumentPointerDown);
    window.removeEventListener('resize', onViewportChange);
    window.removeEventListener('scroll', onViewportChange, true);

    if (typeof document !== 'undefined') {
        document.body.style.overflow = '';
    }
});
</script>

<style scoped>
@reference '../../../css/app.css';

.input {
    @apply w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 shadow-sm transition placeholder:text-gray-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-400;
}

.input[type='search']::-webkit-search-cancel-button,
.input[type='search']::-webkit-search-decoration {
    -webkit-appearance: none;
}

/* Toast */
.toast-enter-active,
.toast-leave-active {
    transition: all 0.3s cubic-bezier(0.34, 1.4, 0.64, 1);
}

.toast-enter-from,
.toast-leave-to {
    opacity: 0;
    transform: translateX(110%) scale(0.96);
}

/* Modales */
.modal-enter-active,
.modal-leave-active {
    transition: opacity 0.2s ease;
}

.modal-enter-active > div,
.modal-leave-active > div {
    transition:
        transform 0.25s ease,
        opacity 0.25s ease;
}

.modal-enter-from,
.modal-leave-to {
    opacity: 0;
}

.modal-enter-from > div,
.modal-leave-to > div {
    opacity: 0;
    transform: translateY(10px) scale(0.97);
}

/* Menu déroulant */
.dropdown-enter-active,
.dropdown-leave-active {
    transition: all 0.15s ease;
}

.dropdown-enter-from,
.dropdown-leave-to {
    opacity: 0;
    transform: translateY(-4px) scale(0.98);
}

/* Section conditionnelle */
.collapse-enter-active,
.collapse-leave-active {
    transition: all 0.2s ease;
    overflow: hidden;
}

.collapse-enter-from,
.collapse-leave-to {
    opacity: 0;
    transform: translateY(-4px);
}
</style>
