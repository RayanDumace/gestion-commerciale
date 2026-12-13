<template>
    <div :class="showAdd || editedEntree ? 'min-h-screen bg-slate-50' : 'min-h-screen bg-slate-100/70'">
        <template v-if="!showAdd && !editedEntree">
            <div class="mx-auto w-full max-w-[1600px] space-y-5 px-4 py-5 lg:px-6">
                <!-- En-tête -->
                <header class="relative overflow-hidden rounded-3xl border border-emerald-100 bg-white shadow-sm">
                    <div
                        class="pointer-events-none absolute inset-y-0 right-0 w-2/3 bg-gradient-to-l from-emerald-50 via-emerald-50/40 to-transparent"
                    ></div>
                    <div class="relative flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between lg:p-6">
                        <div class="flex items-start gap-4">
                            <div
                                class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-500 text-white shadow-lg shadow-emerald-500/25 sm:flex"
                            >
                                <PackagePlus class="h-6 w-6" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold tracking-[0.18em] text-emerald-600 uppercase">Gestion de stock · Entrées</p>
                                <h1 class="mt-1 truncate text-xl font-bold text-slate-900 lg:text-2xl">{{ pageTitle }}</h1>
                                <p class="mt-1 max-w-2xl text-sm leading-5 text-slate-500">{{ pageSubtitle }}</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-semibold ring-1 ring-inset"
                                :class="modeBadgeClass"
                            >
                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                {{ modeLabel }}
                            </span>
                            <button
                                v-if="!isActionMode && !isConsultationMode"
                                type="button"
                                @click="ouvrirNouvelleEntree"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700"
                            >
                                <Plus class="h-4 w-4" />
                                Nouvelle entrée
                            </button>
                            <button
                                type="button"
                                @click="fetchEntrees()"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700"
                                title="Rafraîchir la liste"
                                aria-label="Rafraîchir la liste"
                            >
                                <RefreshCw class="h-4 w-4" />
                            </button>
                            <div class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white p-1 shadow-sm">
                                <span class="hidden px-1.5 text-[10px] font-semibold tracking-wide text-slate-400 uppercase sm:inline">Export</span>
                                <button
                                    v-for="format in ['pdf', 'csv', 'txt']"
                                    :key="format"
                                    type="button"
                                    @click="exporter(format)"
                                    class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-[11px] font-semibold text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-700"
                                >
                                    <Download class="h-3.5 w-3.5" />
                                    {{ format.toUpperCase() }}
                                </button>
                            </div>
                        </div>
                    </div>
                </header>

                <!-- Statistiques -->
                <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                    <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                <ClipboardList class="h-4 w-4" />
                            </span>
                            <span class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Total</span>
                        </div>
                        <p class="mt-3 text-2xl font-bold text-slate-900">{{ serverStats.total }}</p>
                        <p class="text-xs font-medium text-slate-500">Bons d’entrée</p>
                        <p class="mt-1 text-[11px] text-slate-400">{{ totalLignesFiltrees }} ligne(s) · {{ articlesUniquesFiltres }} article(s)</p>
                    </article>
                    <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                                <Clock class="h-4 w-4" />
                            </span>
                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700">À traiter</span>
                        </div>
                        <p class="mt-3 text-2xl font-bold text-slate-900">{{ entreesEnAttenteFiltrees }}</p>
                        <p class="text-xs font-medium text-slate-500">En attente</p>
                        <p class="mt-1 text-[11px] text-slate-400">En validation</p>
                    </article>
                    <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                                <CircleCheck class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-3 text-2xl font-bold text-slate-900">{{ entreesValideesFiltrees }}</p>
                        <p class="text-xs font-medium text-slate-500">Validées</p>
                        <p class="mt-1 text-[11px] text-slate-400">Stock mis à jour</p>
                    </article>
                    <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                                <CircleX class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-3 text-2xl font-bold text-slate-900">{{ entreesRejeteesFiltrees }}</p>
                        <p class="text-xs font-medium text-slate-500">Rejetées</p>
                        <p class="mt-1 text-[11px] text-slate-400">Non intégrées au stock</p>
                    </article>
                    <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                <Boxes class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-3 text-2xl font-bold text-slate-900">{{ formatQuantite(quantiteTotaleFiltree) }}</p>
                        <p class="text-xs font-medium text-slate-500">Unités totales</p>
                        <p class="mt-1 text-[11px] text-slate-400">Toutes lignes confondues</p>
                    </article>
                </section>

                <!-- Message informatif en mode Créer -->
                <div v-if="isCreateMode" class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/70 px-4 py-3">
                    <Info class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
                    <div>
                        <p class="text-sm font-semibold text-emerald-800">Mode création</p>
                        <p class="text-xs leading-5 text-emerald-700">Seules les entrées créées aujourd’hui sont affichées ci-dessous.</p>
                    </div>
                </div>

                <!-- Filtres -->
                <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center lg:justify-between">
                        <div class="relative w-full lg:max-w-md">
                            <Search class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                v-model="filtre.recherche"
                                placeholder="Rechercher un bon, un motif, un article…"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/60 py-2.5 pr-3.5 pl-10 text-sm text-slate-800 transition placeholder:text-slate-400 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                            />
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="flex flex-wrap items-center gap-1 rounded-xl bg-slate-100/80 p-1">
                                <button
                                    v-for="option in statutOptions"
                                    :key="option.value || 'tous'"
                                    type="button"
                                    @click="filtre.statut = option.value"
                                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                                    :class="
                                        filtre.statut === option.value ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800'
                                    "
                                >
                                    {{ option.label }}
                                </button>
                            </div>
                            <button
                                type="button"
                                @click="filtersOpen = !filtersOpen"
                                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 shadow-sm transition hover:border-emerald-300 hover:text-emerald-700"
                                :aria-expanded="filtersOpen"
                            >
                                <SlidersHorizontal class="h-3.5 w-3.5" />
                                Filtres avancés
                                <span
                                    v-if="filtresAvancesActifs > 0"
                                    class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-emerald-600 px-1 text-[10px] font-bold text-white"
                                >
                                    {{ filtresAvancesActifs }}
                                </span>
                                <ChevronDown class="h-3.5 w-3.5 transition" :class="filtersOpen ? 'rotate-180' : ''" />
                            </button>
                            <button
                                v-if="hasActiveFilters"
                                type="button"
                                @click="reinitialiserFiltres"
                                class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50"
                            >
                                <X class="h-3.5 w-3.5" />
                                Réinitialiser
                            </button>
                        </div>
                    </div>

                    <div v-if="filtersOpen" class="grid grid-cols-1 gap-4 border-t border-slate-100 bg-slate-50/40 p-4 sm:grid-cols-2 lg:grid-cols-4">
                        <label class="block">
                            <span class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Agence / Entrepôt</span>
                            <select
                                v-model="filtre.entrepot"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 transition focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                            >
                                <option value="">Toutes les agences</option>
                                <option v-for="e in entrepotsFiltres" :key="e.id" :value="e.id">{{ e.libelle }}</option>
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Catégorie</span>
                            <select
                                v-model="filtre.categorie"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 transition focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                            >
                                <option value="">Toutes les catégories</option>
                                <option v-for="categorie in categoriesUniques" :key="categorie.id" :value="categorie.id">
                                    {{ categorie.libelle }}
                                </option>
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Motif</span>
                            <select
                                v-model="filtre.motif"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 transition focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                            >
                                <option value="">Tous les motifs</option>
                                <option value="Achat Fournisseur">Achat fournisseur</option>
                                <option value="Approvisionnement">Approvisionnement / Réception</option>
                                <option value="Transfert Interne">Transfert interne</option>
                                <option value="Production">Production / Fabrication</option>
                                <option value="Stock Initial">Stock initial</option>
                                <option value="Don reçu">Don reçu</option>
                                <option value="Retour Fournisseur">Retour fournisseur</option>
                                <option value="Correction d'Inventaire">Correction d’inventaire / Comptage</option>
                                <option value="Autre">Autre</option>
                                <option value="Autre">Autre</option>
                            </select>
                        </label>
                        <div class="relative z-20">
                            <span class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Client</span>
                            <div class="relative">
                                <Search class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                <input
                                    v-model="clientSearch"
                                    @focus="
                                        ensureClientsLoaded();
                                        showClientDropdown = true;
                                        filterClients();
                                    "
                                    @input="filterClients"
                                    placeholder="Rechercher un client…"
                                    class="client-search-input w-full rounded-xl border border-slate-200 bg-white py-2 pr-3 pl-9 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                />
                                <div
                                    v-if="showClientDropdown && filteredClients.length > 0"
                                    class="client-dropdown absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl"
                                >
                                    <div
                                        v-for="client in filteredClients"
                                        :key="client.id"
                                        @click="selectClient(client)"
                                        class="cursor-pointer border-b border-slate-100 px-3 py-2 last:border-b-0 hover:bg-emerald-50"
                                    >
                                        <div class="text-sm font-semibold text-slate-900">{{ client.nom }}</div>
                                        <div class="text-[11px] text-slate-500">{{ client.code }}</div>
                                    </div>
                                </div>
                            </div>
                            <div
                                v-if="filtre.client"
                                class="mt-1.5 flex items-center justify-between gap-2 rounded-lg bg-emerald-50 px-2 py-1 text-[11px]"
                            >
                                <span class="truncate font-medium text-emerald-700">{{ getClientName(filtre.client) }}</span>
                                <button type="button" @click="clearClient" class="shrink-0 text-emerald-600 hover:text-emerald-800">
                                    <X class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                        <label class="block">
                            <span class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Date début</span>
                            <input
                                v-model="filtre.dateDebut"
                                type="date"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 transition focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                            />
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Date fin</span>
                            <input
                                v-model="filtre.dateFin"
                                type="date"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 transition focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                            />
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Quantité min. / max.</span>
                            <div class="grid grid-cols-2 gap-2">
                                <input
                                    v-model.number="filtre.qteMin"
                                    type="number"
                                    placeholder="Min"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                />
                                <input
                                    v-model.number="filtre.qteMax"
                                    type="number"
                                    placeholder="Max"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                />
                            </div>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">PU min. / max.</span>
                            <div class="grid grid-cols-2 gap-2">
                                <input
                                    v-model.number="filtre.prixMin"
                                    type="number"
                                    placeholder="Min"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                />
                                <input
                                    v-model.number="filtre.prixMax"
                                    type="number"
                                    placeholder="Max"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                />
                            </div>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Total min. / max.</span>
                            <div class="grid grid-cols-2 gap-2">
                                <input
                                    v-model.number="filtre.totalMin"
                                    type="number"
                                    placeholder="Min"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                />
                                <input
                                    v-model.number="filtre.totalMax"
                                    type="number"
                                    placeholder="Max"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                />
                            </div>
                        </label>
                    </div>
                </section>

                <!-- Tableau -->
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3.5 lg:px-5">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">Entrées en stock</h2>
                            <p class="text-[11px] text-slate-500">{{ meta.total }} résultat(s) · page {{ pageCourante }} sur {{ totalPages }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-[11px] font-medium text-slate-500">
                            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-amber-400"></span>En attente</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Validée</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-rose-500"></span>Rejetée</span>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[1080px] text-sm">
                            <thead>
                                <tr class="bg-slate-50/80 text-[11px] tracking-wider text-slate-500 uppercase">
                                    <th class="px-4 py-3 text-left">
                                        <button type="button" class="inline-flex items-center gap-1 hover:text-slate-800" @click="sortBy('numero')">
                                            N° Bon
                                            <span v-if="sortField === 'numero'" class="text-emerald-600">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                                        </button>
                                    </th>
                                    <th class="px-4 py-3 text-left">
                                        <button type="button" class="inline-flex items-center gap-1 hover:text-slate-800" @click="sortBy('motif')">
                                            Motif
                                            <span v-if="sortField === 'motif'" class="text-emerald-600">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                                        </button>
                                    </th>
                                    <th class="px-4 py-3 text-left">Articles</th>
                                    <th class="px-4 py-3 text-left">Destination</th>
                                    <th class="px-4 py-3 text-right">Montant HT</th>
                                    <th class="px-4 py-3 text-left">
                                        <button type="button" class="inline-flex items-center gap-1 hover:text-slate-800" @click="sortBy('statut')">
                                            Statut
                                            <span v-if="sortField === 'statut'" class="text-emerald-600">{{ sortOrder === 'asc' ? '↑' : '↓' }}</span>
                                        </button>
                                    </th>
                                    <th class="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-if="!entreesFiltres || entreesFiltres.length === 0">
                                    <td colspan="7" class="px-4 py-16 text-center">
                                        <div class="flex flex-col items-center justify-center gap-3">
                                            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                                <Boxes class="h-6 w-6" />
                                            </span>
                                            <div>
                                                <p class="text-base font-semibold text-slate-800">Aucune entrée en stock trouvée</p>
                                                <p class="mt-0.5 text-sm text-slate-500">
                                                    Ajustez vos filtres ou créez une nouvelle entrée pour commencer.
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-for="entree in entreesPagines" :key="entree?.id || Math.random()" class="transition hover:bg-emerald-50/40">
                                    <td class="px-4 py-3.5 align-top">
                                        <p class="font-semibold text-slate-900">{{ entree?.numero || 'N/A' }}</p>
                                        <p class="mt-0.5 inline-flex items-center gap-1 text-[11px] text-slate-500">
                                            <Calendar class="h-3 w-3" />
                                            {{ formatDate(entree?.date_entree) }}
                                        </p>
                                        <p class="mt-0.5 inline-flex items-center gap-1 text-[11px] text-slate-400">
                                            <User class="h-3 w-3" />
                                            {{ entree?.createur_utilisateur?.name || 'N/A' }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <span
                                            class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-700"
                                        >
                                            {{ entree?.motif || 'N/A' }}
                                        </span>
                                        <p v-if="entree?.client" class="mt-1.5 inline-flex items-center gap-1 text-[11px] text-slate-500">
                                            <User class="h-3 w-3" />
                                            {{ entree.client }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <div class="space-y-1">
                                            <template v-if="entree?.lignes && Array.isArray(entree.lignes) && entree.lignes.length > 0">
                                                <div
                                                    v-for="(ligne, index) in entree.lignes.slice(0, 3)"
                                                    :key="ligne?.id || index"
                                                    class="flex items-baseline justify-between gap-3"
                                                >
                                                    <span class="truncate text-xs font-medium text-slate-800">{{
                                                        ligne?.article?.nom || 'N/A'
                                                    }}</span>
                                                    <span
                                                        class="shrink-0 rounded-md bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700"
                                                    >
                                                        {{ ligne?.quantite_affichee || `${ligne?.quantite || 0} pcs` }}
                                                    </span>
                                                </div>
                                                <p v-if="entree.lignes.length > 3" class="text-[11px] text-slate-400">
                                                    + {{ entree.lignes.length - 3 }} autre(s) ligne(s)
                                                </p>
                                            </template>
                                            <span v-else class="text-xs text-slate-400">Aucune ligne</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <p class="text-xs leading-5 text-slate-700">{{ destinationEntree(entree) }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-right align-top">
                                        <p class="text-sm font-semibold text-slate-900">{{ displayNumber(totalEntree(entree)) }} FCFA</p>
                                        <p class="text-[10px] text-slate-400 uppercase">HT</p>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                            :class="statutClasses(entree?.statut)"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                            {{ getStatutLabel(entree?.statut) }}
                                        </span>
                                        <p
                                            v-if="entree?.valideur?.name"
                                            class="mt-1.5 text-[11px]"
                                            :class="entree?.statut === 'rejetee' ? 'text-rose-500' : 'text-emerald-600'"
                                        >
                                            {{ entree?.statut === 'rejetee' ? 'Rejeté' : 'Validé' }} par {{ entree.valideur.name }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-3.5 text-right align-top">
                                        <button
                                            type="button"
                                            @click.stop="toggleActionsMenu(entree?.id, $event)"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700"
                                            :aria-expanded="String(openActionsMenuId) === String(entree?.id)"
                                            aria-label="Plus d’actions"
                                            title="Actions sur l’entrée"
                                        >
                                            <EllipsisVertical class="h-4 w-4" />
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="entreesFiltres.length > 0"
                        class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 sm:flex-row lg:px-5"
                    >
                        <p class="text-xs text-slate-500">
                            Affichage de <span class="font-semibold text-slate-700">{{ debutAffichage }}</span> à
                            <span class="font-semibold text-slate-700">{{ finAffichage }}</span> sur
                            <span class="font-semibold text-slate-700">{{ meta.total }}</span> entrée(s)
                        </p>
                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                :disabled="pageCourante <= 1"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                                @click="changerPage(pageCourante - 1)"
                            >
                                <ChevronLeft class="h-3.5 w-3.5" />
                                Précédent
                            </button>
                            <button
                                v-for="page in pagesVisibles"
                                :key="page"
                                type="button"
                                class="h-8 min-w-8 rounded-lg px-2 text-xs font-semibold transition"
                                :class="
                                    page === pageCourante
                                        ? 'bg-emerald-600 text-white shadow-sm'
                                        : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                "
                                @click="changerPage(page)"
                            >
                                {{ page }}
                            </button>
                            <button
                                type="button"
                                :disabled="pageCourante >= totalPages"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                                @click="changerPage(pageCourante + 1)"
                            >
                                Suivant
                                <ChevronRight class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Menu d'actions de ligne (téléporté pour ne pas être coupé par le tableau) -->
            <Teleport to="body">
                <div v-if="entreeActionsOuverte" class="fixed inset-0 z-[2000]" @click="closeActionsMenu"></div>
                <div
                    v-if="entreeActionsOuverte"
                    class="fixed z-[2010] w-60 overflow-hidden rounded-2xl border border-slate-200 bg-white p-1.5 shadow-2xl ring-1 ring-slate-900/5"
                    :style="{ top: actionsMenuPosition.top + 'px', left: actionsMenuPosition.left + 'px' }"
                    role="menu"
                    @click.stop
                >
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-3 py-2">
                        <div class="min-w-0">
                            <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Entrée</p>
                            <p class="truncate text-sm font-bold text-slate-900">{{ entreeActionsOuverte.numero || 'N/A' }}</p>
                        </div>
                        <span
                            class="inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold"
                            :class="statutClasses(entreeActionsOuverte.statut)"
                        >
                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                            {{ getStatutLabel(entreeActionsOuverte.statut) }}
                        </span>
                    </div>
                    <button
                        type="button"
                        @click="
                            voirDetails(entreeActionsOuverte);
                            closeActionsMenu();
                        "
                        class="mt-1 flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        <Eye class="h-4 w-4 text-purple-600" />
                        Voir les détails
                    </button>
                    <button
                        type="button"
                        @click="
                            imprimerDetailsFromModal(entreeActionsOuverte);
                            closeActionsMenu();
                        "
                        class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        <Printer class="h-4 w-4 text-slate-500" />
                        Imprimer le PDF
                    </button>
                    <template v-if="!isCreateMode && !isConsultationMode && entreeActionsOuverte.statut === 'en_attente'">
                        <div class="my-1 border-t border-slate-100"></div>
                        <button
                            type="button"
                            @click="
                                validerEntree(entreeActionsOuverte);
                                closeActionsMenu();
                            "
                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-700"
                        >
                            <CircleCheck class="h-4 w-4 text-emerald-600" />
                            Valider l’entrée
                        </button>
                        <button
                            type="button"
                            @click="
                                editEntree(entreeActionsOuverte);
                                closeActionsMenu();
                            "
                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 transition hover:bg-blue-50 hover:text-blue-700"
                        >
                            <Pencil class="h-4 w-4 text-blue-600" />
                            Modifier
                        </button>
                        <button
                            type="button"
                            @click="
                                rejeterEntree(entreeActionsOuverte);
                                closeActionsMenu();
                            "
                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 transition hover:bg-amber-50 hover:text-amber-700"
                        >
                            <CircleX class="h-4 w-4 text-amber-600" />
                            Rejeter
                        </button>
                        <div class="my-1 border-t border-slate-100"></div>
                        <button
                            type="button"
                            @click="
                                confirmDelete(entreeActionsOuverte.id);
                                closeActionsMenu();
                            "
                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-rose-600 transition hover:bg-rose-50 hover:text-rose-700"
                        >
                            <Trash2 class="h-4 w-4" />
                            Supprimer
                        </button>
                    </template>
                    <template v-if="entreeActionsOuverte.statut === 'rejetee'">
                        <div class="my-1 border-t border-slate-100"></div>
                        <button
                            type="button"
                            @click="
                                showMotifRejet(entreeActionsOuverte);
                                closeActionsMenu();
                            "
                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 transition hover:bg-amber-50 hover:text-amber-700"
                        >
                            <ClipboardList class="h-4 w-4 text-amber-600" />
                            Voir le motif de rejet
                        </button>
                    </template>
                </div>
            </Teleport>
        </template>

        <!-- Formulaire pleine page -->
        <DocumentFormLayout
            v-if="showAdd || editedEntree"
            :title="
                isConsultationMode && editedEntree
                    ? 'Détails de l’entrée en stock'
                    : editedEntree
                      ? 'Modifier l’entrée en stock'
                      : 'Nouvelle entrée en stock'
            "
            subtitle=""
            eyebrow="Gestion de stock · Entrées"
            tone="emerald"
        >
            <template #icon>
                <PackagePlus class="h-5 w-5" />
            </template>

            <template #actions>
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-100">
                    {{ isConsultationMode && editedEntree ? 'Consultation' : editedEntree ? 'Modification' : 'Brouillon' }}
                </span>
                <button
                    type="button"
                    @click="closeForm"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                >
                    <X class="h-4 w-4" />
                    Fermer
                </button>
            </template>

            <template #meta>
                <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5">
                        <Hash class="h-3.5 w-3.5 text-slate-400" />
                        {{ form.numero || 'N° non généré' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <Calendar class="h-3.5 w-3.5 text-slate-400" />
                        {{ form.date || 'Date non définie' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <ClipboardList class="h-3.5 w-3.5 text-slate-400" />
                        {{ form.motif || 'Motif non défini' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <Boxes class="h-3.5 w-3.5 text-slate-400" />
                        {{ totalArticlesEntree }} article(s)
                    </span>
                </div>
            </template>

            <form id="entreeForm" @submit.prevent="isConsultationMode ? null : saveEntree()" class="space-y-4">
                <div class="grid grid-cols-1 gap-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[10px] font-bold tracking-[0.14em] text-emerald-600 uppercase">Informations générales</p>
                                <h3 class="mt-1 text-base font-semibold text-slate-900">Origine et motif</h3>
                                <p class="mt-1 text-sm text-slate-500">N° bon, date, motif et informations de l’entrée.</p>
                            </div>
                            <button
                                type="button"
                                @click="ouvrirModal('informations')"
                                class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-700 transition hover:bg-emerald-100"
                            >
                                <Pencil class="h-4 w-4" />
                                {{ form.motif ? 'Modifier' : 'Définir' }}
                            </button>
                        </div>
                        <dl class="mt-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-xs text-slate-500">N° bon <span class="text-rose-500">*</span></dt>
                                <dd :class="['font-medium', form.numero ? 'text-slate-900' : 'text-rose-600']">{{ form.numero || 'Obligatoire' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500">Date <span class="text-rose-500">*</span></dt>
                                <dd :class="['font-medium', form.date ? 'text-slate-900' : 'text-rose-600']">{{ form.date || 'Obligatoire' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500">Motif <span class="text-rose-500">*</span></dt>
                                <dd :class="['font-medium', form.motif ? 'text-slate-900' : 'text-rose-600']">{{ form.motif || 'Obligatoire' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500">Agence / dépôt <span class="text-rose-500">*</span></dt>
                                <dd
                                    :class="[
                                        'font-medium',
                                        selectedAgenceDestination?.libelle ||
                                        (form.entrepot_id ? getAgenceNameById(form.entrepot_id) : '') ||
                                        selectedAgenceOrigine?.libelle ||
                                        (form.agence_origine ? getAgenceNameById(form.agence_origine) : '')
                                            ? 'text-slate-900'
                                            : 'text-rose-600',
                                    ]"
                                >
                                    {{
                                        selectedAgenceDestination?.libelle ||
                                        (form.entrepot_id ? getAgenceNameById(form.entrepot_id) : '') ||
                                        selectedAgenceOrigine?.libelle ||
                                        (form.agence_origine ? getAgenceNameById(form.agence_origine) : '') ||
                                        'Obligatoire'
                                    }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500">Articles <span class="text-rose-500">*</span></dt>
                                <dd :class="['font-medium', totalArticlesEntree > 0 ? 'text-slate-900' : 'text-rose-600']">
                                    {{ totalArticlesEntree > 0 ? `${totalArticlesEntree} article(s)` : 'Obligatoire' }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[10px] font-bold tracking-[0.14em] text-purple-600 uppercase">Articles à enregistrer</p>
                                <h3 class="mt-1 text-base font-semibold text-slate-900">Lignes d’articles</h3>
                                <p class="mt-1 text-sm text-slate-500">Ajoutez les articles, quantités et prix.</p>
                            </div>
                            <button
                                type="button"
                                @click="ouvrirModal('articles')"
                                class="inline-flex items-center gap-2 rounded-xl border border-purple-200 bg-purple-50 px-3 py-2 text-sm font-medium text-purple-700 transition hover:bg-purple-100"
                            >
                                <Pencil class="h-4 w-4" />
                                {{ form.articles?.length ? 'Modifier' : 'Définir' }}
                            </button>
                        </div>
                        <div class="mt-4 space-y-2">
                            <div
                                v-if="!form.articles?.length"
                                class="rounded-lg border border-rose-100 bg-rose-50 px-3 py-2 text-sm font-medium text-rose-600"
                            >
                                Aucun article ajouté <span class="font-semibold">*</span>
                            </div>
                            <div
                                v-for="(l, i) in form.articles || []"
                                :key="i"
                                class="flex items-center justify-between gap-3 rounded-lg border border-slate-100 bg-slate-50 px-3 py-2 text-sm"
                            >
                                <span class="min-w-0 truncate font-medium text-slate-900">{{ l.nom || 'Article' }}</span>
                                <span class="shrink-0 text-slate-600"
                                    >{{ displayNumber(l.quantite) }} {{ uniteSaisie(l) || l.unite || 'unité' }}</span
                                >
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[10px] font-bold tracking-[0.14em] text-slate-600 uppercase">Informations complémentaires</p>
                                <h3 class="mt-1 text-base font-semibold text-slate-900">Commentaire / notes</h3>
                                <p class="mt-1 text-sm text-slate-500">Ajoutez un commentaire si nécessaire.</p>
                            </div>
                            <button
                                type="button"
                                @click="ouvrirModal('complements')"
                                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100"
                            >
                                <Pencil class="h-4 w-4" />
                                {{ form.commentaire ? 'Modifier' : 'Définir' }}
                            </button>
                        </div>
                        <p class="mt-4 text-sm text-slate-700">{{ form.commentaire || 'Aucun commentaire.' }}</p>
                    </div>
                </div>

                <div
                    v-if="activeModal === 'informations'"
                    class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/65 p-2 backdrop-blur-md sm:p-4"
                    role="dialog"
                    aria-modal="true"
                    @click.self="fermerModal"
                >
                    <div class="flex max-h-[92vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-white/40">
                        <div
                            class="flex shrink-0 items-center justify-between gap-4 border-b border-emerald-100 bg-gradient-to-r from-emerald-50 via-white to-slate-50 px-4 py-3 sm:px-5"
                        >
                            <div>
                                <p class="text-[10px] font-bold tracking-[0.14em] text-emerald-600 uppercase">Informations générales</p>
                                <h2 class="mt-0.5 text-base font-bold text-slate-900 sm:text-lg">Renseigner les informations de l’entrée</h2>
                            </div>
                            <button
                                type="button"
                                @click="fermerModal"
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-white hover:text-slate-700"
                                aria-label="Fermer"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>
                        <div class="overflow-y-auto bg-slate-50/80 p-3 sm:p-4">
                            <FormSection title="Informations générales" tone="emerald" step="1">
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">
                                            N° Bon <span class="text-rose-500">*</span>
                                            <span class="text-xs font-normal text-emerald-600">(généré automatiquement)</span>
                                        </label>
                                        <input
                                            v-model="form.numero"
                                            readonly
                                            class="w-full cursor-not-allowed rounded-xl border border-slate-300 bg-slate-100 px-3.5 py-2.5 font-mono text-sm text-slate-600 shadow-sm"
                                        />
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">Date <span class="text-rose-500">*</span></label>
                                        <input
                                            v-model="form.date"
                                            type="date"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                        />
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700"
                                            >Motif <span class="text-rose-500">*</span></label
                                        >
                                        <select
                                            v-model="form.motif"
                                            @change="onMotifChange"
                                            required
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                        >
                                            <option disabled value="">Sélectionner un motif</option>
                                            <option value="Achat Fournisseur">Achat fournisseur</option>
                                            <option value="Approvisionnement">Approvisionnement / Réception</option>
                                            <option value="Transfert Interne">Transfert interne</option>
                                            <option value="Production">Production / Fabrication</option>
                                            <option value="Stock Initial">Stock initial</option>
                                            <option value="Don reçu">Don reçu</option>
                                            <option value="Retour Fournisseur">Retour fournisseur</option>
                                            <option value="Correction d'Inventaire">Correction d’inventaire / Comptage</option>
                                            <option value="Autre">Autre</option>
                                        </select>
                                    </div>
                                </div>
                            </FormSection>

                            <FormSection
                                v-if="form.motif"
                                :title="form.motif === 'Transfert Interne' ? 'Origine et destination' : 'Agence de réception'"
                                :description="
                                    form.motif === 'Transfert Interne'
                                        ? 'Sélectionnez l’agence d’origine et l’agence de destination.'
                                        : 'Sélectionnez l’agence où le stock sera entré.'
                                "
                                tone="blue"
                                step="2"
                                overflow-visible
                                class="relative z-20"
                            >
                                <div class="space-y-4">
                                    <div
                                        class="grid grid-cols-1 gap-5"
                                        :class="form.motif === 'Transfert Interne' ? 'sm:grid-cols-2' : 'sm:grid-cols-1'"
                                    >
                                        <div v-if="form.motif === 'Transfert Interne'" class="agence-origine-container">
                                            <label class="mb-1 block text-xs font-medium text-slate-700">
                                                Agence d’origine <span class="text-rose-500">*</span>
                                            </label>
                                            <div class="relative">
                                                <input
                                                    v-model="agenceOrigineSearch"
                                                    @input="filterAgencesOrigine"
                                                    @focus="
                                                        showAgenceOrigineDropdown = true;
                                                        filterAgencesOrigine();
                                                    "
                                                    @blur="handleBlurAgenceOrigine"
                                                    placeholder="Rechercher l’agence d’origine..."
                                                    :required="form.motif === 'Transfert Interne'"
                                                    class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-9 pl-3.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                                />
                                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                                    <Search class="h-4 w-4 text-slate-400" />
                                                </div>

                                                <div
                                                    v-if="showAgenceOrigineDropdown && filteredAgencesOrigine.length > 0"
                                                    class="absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl"
                                                >
                                                    <div
                                                        v-for="agence in filteredAgencesOrigine"
                                                        :key="agence.id"
                                                        @mousedown="selectAgenceOrigine(agence)"
                                                        class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-emerald-50"
                                                    >
                                                        <div class="text-sm font-medium text-slate-900">{{ agence.libelle }}</div>
                                                        <div class="text-xs text-slate-500">
                                                            {{ agence.identifiant || 'N/A' }} • {{ agence.type_agence || 'Type inconnu' }}
                                                        </div>
                                                    </div>
                                                </div>

                                                <div v-if="selectedAgenceOrigine" class="absolute inset-y-0 right-9 flex items-center">
                                                    <button
                                                        @click="clearAgenceOrigine"
                                                        type="button"
                                                        class="rounded-full p-1 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700"
                                                    >
                                                        <X class="h-3.5 w-3.5" />
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="agence-destination-container">
                                            <label class="mb-1 block text-xs font-medium text-slate-700">
                                                {{ form.motif === 'Transfert Interne' ? 'Agence de destination' : 'Agence / Entrepôt de réception' }}
                                                <span class="text-rose-500">*</span>
                                            </label>
                                            <div class="relative">
                                                <input
                                                    v-model="agenceDestinationSearch"
                                                    @input="filterAgencesDestination"
                                                    @focus="
                                                        showAgenceDestinationDropdown = true;
                                                        filterAgencesDestination();
                                                    "
                                                    @blur="handleBlurAgenceDestination"
                                                    :placeholder="
                                                        form.motif === 'Transfert Interne'
                                                            ? 'Rechercher l’agence de destination...'
                                                            : 'Rechercher l’agence de réception...'
                                                    "
                                                    required
                                                    class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-9 pl-3.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                                />
                                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                                    <Search class="h-4 w-4 text-slate-400" />
                                                </div>

                                                <div
                                                    v-if="showAgenceDestinationDropdown && filteredAgencesDestination.length > 0"
                                                    class="absolute z-50 mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl"
                                                >
                                                    <div
                                                        v-for="agence in filteredAgencesDestination"
                                                        :key="agence.id"
                                                        @mousedown="selectAgenceDestination(agence)"
                                                        class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-emerald-50"
                                                    >
                                                        <div class="text-sm font-medium text-slate-900">{{ agence.libelle }}</div>
                                                        <div class="text-xs text-slate-500">
                                                            {{ agence.identifiant || 'N/A' }} • {{ agence.type_agence || 'Type inconnu' }}
                                                        </div>
                                                    </div>
                                                </div>

                                                <div v-if="selectedAgenceDestination" class="absolute inset-y-0 right-9 flex items-center">
                                                    <button
                                                        @click="clearAgenceDestination"
                                                        type="button"
                                                        class="rounded-full p-1 text-rose-500 transition hover:bg-rose-50 hover:text-rose-700"
                                                    >
                                                        <X class="h-3.5 w-3.5" />
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </FormSection>
                        </div>
                        <div class="flex shrink-0 flex-wrap justify-end gap-3 border-t border-slate-200 bg-white px-4 py-3 sm:px-5">
                            <button
                                type="button"
                                @click="fermerModal"
                                class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                            >
                                Fermer
                            </button>
                            <button
                                type="button"
                                @click="fermerModal"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700"
                            >
                                <CircleCheck class="h-4 w-4" />Valider
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    v-if="activeModal === 'articles'"
                    class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/65 p-2 backdrop-blur-md sm:p-4"
                    role="dialog"
                    aria-modal="true"
                    @click.self="fermerModal"
                >
                    <div class="flex max-h-[92vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-white/40">
                        <div
                            class="flex shrink-0 items-center justify-between gap-4 border-b border-purple-100 bg-gradient-to-r from-purple-50 via-white to-slate-50 px-4 py-3 sm:px-5"
                        >
                            <div>
                                <p class="text-[10px] font-bold tracking-[0.14em] text-purple-600 uppercase">Articles à enregistrer</p>
                                <h2 class="mt-0.5 text-base font-bold text-slate-900 sm:text-lg">Composer les lignes d’articles</h2>
                            </div>
                            <button
                                type="button"
                                @click="fermerModal"
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-white hover:text-slate-700"
                                aria-label="Fermer"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>
                        <div class="overflow-y-auto bg-slate-50/80 p-3 sm:p-4">
                            <FormSection
                                title="Articles à enregistrer"
                                description="Ajoutez chaque article concerné par l’entrée et précisez la quantité en pièces ou en pack."
                                tone="purple"
                                step="3"
                            >
                                <template #actions>
                                    <button
                                        @click="addArticle"
                                        type="button"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700"
                                    >
                                        <Plus class="h-3.5 w-3.5" />
                                        Ajouter un article
                                    </button>
                                </template>

                                <div class="space-y-4">
                                    <div
                                        v-for="(ligne, index) in form.articles"
                                        :key="index"
                                        class="rounded-xl border border-slate-200 bg-slate-50/40 p-4"
                                    >
                                        <div class="mb-4 flex items-center justify-between gap-3">
                                            <span class="inline-flex items-center gap-2 text-sm font-semibold text-slate-900">
                                                <span
                                                    class="flex h-6 w-6 items-center justify-center rounded-full bg-purple-100 text-xs font-bold text-purple-700"
                                                >
                                                    {{ index + 1 }}
                                                </span>
                                                Article {{ index + 1 }}
                                            </span>
                                            <button
                                                v-if="form.articles.length > 1"
                                                @click="removeArticle(index)"
                                                type="button"
                                                class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-50"
                                            >
                                                <Trash class="h-3.5 w-3.5" />
                                                Supprimer
                                            </button>
                                        </div>

                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_170px_130px]">
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-slate-700">
                                                    Rechercher un article <span class="text-rose-500">*</span>
                                                </label>
                                                <div class="relative">
                                                    <input
                                                        v-model="ligne.nom"
                                                        @input="chercherArticles(ligne.nom, ligne)"
                                                        @blur="masquerSuggestions(ligne)"
                                                        @focus="chercherArticles(ligne.nom, ligne)"
                                                        placeholder="Rechercher un article…"
                                                        required
                                                        class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-3.5 pl-9 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                                    />
                                                    <Search
                                                        class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                                                    />

                                                    <ul
                                                        v-if="ligne.suggestions?.length"
                                                        class="absolute z-50 mt-1 max-h-64 w-full overflow-auto rounded-xl border border-slate-200 bg-white text-sm shadow-xl"
                                                    >
                                                        <li
                                                            v-for="s in ligne.suggestions"
                                                            :key="s?.id"
                                                            @mousedown="choisirArticle(index, s)"
                                                            class="cursor-pointer border-b border-slate-100 px-3.5 py-2.5 last:border-b-0 hover:bg-emerald-50"
                                                        >
                                                            <div class="font-medium text-slate-900">{{ s?.nom || 'Article sans nom' }}</div>
                                                            <div class="text-xs text-slate-500">
                                                                {{ s?.categorie?.libelle || 'Sans catégorie' }} • {{ conditionnementSuggestion(s) }}
                                                                <span class="ml-2 text-emerald-600"
                                                                    >• PV : {{ displayNumber(s?.prix_vente_ht || '0') }} FCFA</span
                                                                >
                                                            </div>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </div>

                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-slate-700">
                                                    Type de saisie <span class="text-rose-500">*</span>
                                                </label>
                                                <select
                                                    v-model="ligne.type_saisie"
                                                    @change="changerTypeSaisie(ligne)"
                                                    required
                                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                                >
                                                    <option value="piece">
                                                        {{
                                                            ligne.sous_conditionnement_libelle ||
                                                            ligne.sous_conditionnement ||
                                                            ligne.unite ||
                                                            ligne.conditionnement_libelle ||
                                                            'Pièce'
                                                        }}
                                                    </option>
                                                    <option
                                                        v-if="ligne.sous_conditionnement && Number(ligne.sous_conditionnement_multiplicateur) > 1"
                                                        value="sous_pack"
                                                    >
                                                        {{ ligne.sous_conditionnement_libelle || ligne.sous_conditionnement }}
                                                    </option>
                                                    <option value="pack">
                                                        {{ ligne.conditionnement || ligne.conditionnement_libelle || 'Pack' }}
                                                    </option>
                                                </select>
                                            </div>

                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-slate-700">
                                                    Quantité <span class="text-rose-500">*</span>
                                                </label>
                                                <input
                                                    v-model="ligne.quantite"
                                                    type="number"
                                                    min="0"
                                                    step="0.01"
                                                    placeholder="0"
                                                    required
                                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                                />
                                            </div>
                                        </div>

                                        <div
                                            v-if="
                                                ligne.article_id &&
                                                (ligne.stock_destination !== null ||
                                                    ligne.stock_origine !== null ||
                                                    (ligne.quantite && Number(ligne.quantite) > 0))
                                            "
                                            class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs"
                                        >
                                            <span
                                                v-if="ligne.stock_destination !== null && ligne.stock_destination !== undefined"
                                                class="inline-flex items-center gap-1 text-slate-500"
                                            >
                                                <span class="font-medium text-slate-600">{{ getDestinationLabel() }} :</span>
                                                <span class="font-semibold text-emerald-700">
                                                    <template
                                                        v-for="(d, di) in [decomposerStockLigne(ligne, ligne.stock_destination)]"
                                                        :key="'dst-' + di"
                                                    >
                                                        {{ displayNumber(d.packs) }} {{ d.condLabel }}
                                                        <template v-if="d.hasSous && d.sousPacks > 0">
                                                            + {{ displayNumber(d.sousPacks) }} {{ d.sousLabel }}</template
                                                        >
                                                        <template v-if="d.reste > 0"> + {{ displayNumber(d.reste) }} {{ d.baseLabel }}</template>
                                                        <span class="font-medium text-slate-400"
                                                            >(Total : {{ displayNumber(ligne.stock_destination || 0) }} {{ d.baseLabel }})</span
                                                        >
                                                    </template>
                                                </span>
                                            </span>
                                            <span
                                                v-if="
                                                    ligne.stock_origine !== null &&
                                                    ligne.stock_origine !== undefined &&
                                                    !['Achat Fournisseur', 'Retour Client', 'Retour de Marchandise'].includes(form.motif)
                                                "
                                                class="inline-flex items-center gap-1 text-slate-500"
                                            >
                                                <span class="font-medium text-slate-600">{{ getOrigineLabel() }} :</span>
                                                <span class="font-semibold text-slate-700">
                                                    <template
                                                        v-for="(d, di) in [decomposerStockLigne(ligne, ligne.stock_origine)]"
                                                        :key="'src-' + di"
                                                    >
                                                        {{ displayNumber(d.packs) }} {{ d.condLabel }}
                                                        <template v-if="d.hasSous && d.sousPacks > 0">
                                                            + {{ displayNumber(d.sousPacks) }} {{ d.sousLabel }}</template
                                                        >
                                                        <template v-if="d.reste > 0"> + {{ displayNumber(d.reste) }} {{ d.baseLabel }}</template>
                                                        <span class="font-medium text-slate-400"
                                                            >(Total : {{ displayNumber(ligne.stock_origine || 0) }} {{ d.baseLabel }})</span
                                                        >
                                                    </template>
                                                </span>
                                            </span>
                                            <span
                                                v-if="ligne.quantite && Number(ligne.quantite) > 0"
                                                class="inline-flex items-center font-semibold text-indigo-700"
                                            >
                                                {{ displayNumber(ligne.quantite) }}
                                                {{
                                                    ligne.type_saisie === 'pack'
                                                        ? ligne.conditionnement || 'pack'
                                                        : ligne.type_saisie === 'sous_pack'
                                                          ? ligne.sous_conditionnement || 'sous-conditionnement'
                                                          : ligne.conditionnement_libelle || 'pièce(s)'
                                                }}
                                                <template
                                                    v-if="(ligne.type_saisie === 'pack' || ligne.type_saisie === 'sous_pack') && ligne.multiplicateur"
                                                >
                                                    &nbsp;× {{ displayNumber(ligne.multiplicateur) }} — total :
                                                    {{
                                                        trimDecimalZeros((Number(ligne.quantite || 0) * Number(ligne.multiplicateur || 1)).toFixed(2))
                                                    }}
                                                    {{
                                                        ligne.type_saisie === 'sous_pack'
                                                            ? ligne.sous_conditionnement_libelle || ligne.conditionnement_libelle || 'unité(s)'
                                                            : ligne.conditionnement_libelle || 'unité(s)'
                                                    }}
                                                </template>
                                            </span>
                                        </div>

                                        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-slate-700">Prix unitaire (FCFA)</label>
                                                <input
                                                    v-model="ligne.prix_unitaire"
                                                    type="number"
                                                    step="0.01"
                                                    placeholder="0"
                                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                                />
                                            </div>

                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-slate-700">Montant HT (FCFA)</label>
                                                <input
                                                    :value="
                                                        trimDecimalZeros((Number(ligne.quantite || 0) * Number(ligne.prix_unitaire || 0)).toFixed(2))
                                                    "
                                                    disabled
                                                    class="w-full cursor-not-allowed rounded-xl border border-slate-300 bg-slate-100 px-3 py-2.5 text-sm font-semibold text-slate-700 shadow-sm"
                                                />
                                            </div>

                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-slate-700">Date de péremption</label>
                                                <input
                                                    v-model="ligne.date_peremption"
                                                    type="date"
                                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                                                />
                                            </div>
                                        </div>
                                    </div>

                                    <div
                                        v-if="form.articles.length === 0"
                                        class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center"
                                    >
                                        <Boxes class="mx-auto h-8 w-8 text-slate-300" />
                                        <p class="mt-2 text-sm font-medium text-slate-600">Aucun article ajouté</p>
                                        <p class="mt-0.5 text-xs text-slate-500">Cliquez sur « Ajouter un article » pour commencer.</p>
                                    </div>
                                </div>
                            </FormSection>
                        </div>
                        <div class="flex shrink-0 flex-wrap justify-end gap-3 border-t border-slate-200 bg-white px-4 py-3 sm:px-5">
                            <button
                                type="button"
                                @click="fermerModal"
                                class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                            >
                                Fermer
                            </button>
                            <button
                                type="button"
                                @click="fermerModal"
                                class="inline-flex items-center gap-2 rounded-xl bg-purple-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-purple-700"
                            >
                                <CircleCheck class="h-4 w-4" />Valider
                            </button>
                        </div>
                    </div>
                </div>

                <FormSection
                    v-if="form.motif === 'Transfert Interne'"
                    title="Informations du transfert"
                    description="Renseignez le responsable et la date effective du transfert interne."
                    tone="indigo"
                    step="4"
                >
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700"> Responsable <span class="text-rose-500">*</span> </label>
                            <input
                                v-model="form.responsable_transfert"
                                placeholder="Nom du responsable"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">
                                Date de transfert <span class="text-rose-500">*</span>
                            </label>
                            <input
                                v-model="form.date_transfert"
                                type="date"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none"
                            />
                        </div>
                    </div>
                </FormSection>

                <FormSection
                    v-if="form.motif === 'Retour Client'"
                    title="Informations de retour"
                    description="Rattachez le retour à une facture et précisez le motif du retour client."
                    tone="rose"
                    step="4"
                >
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700"> N° Facture <span class="text-rose-500">*</span> </label>
                                <input
                                    v-model="form.numero_facture"
                                    placeholder="N° de facture"
                                    required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">
                                    Date facture <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    v-model="form.date_facture"
                                    type="date"
                                    required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">
                                    Quantité retournée <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    v-model="form.quantite_retournee"
                                    type="number"
                                    min="0"
                                    placeholder="Saisir la quantité retournée"
                                    required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">
                                    Prix unitaire (FCFA) <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    v-model="form.prix_unitaire_retour"
                                    type="number"
                                    step="0.01"
                                    placeholder="Prix unitaire"
                                    required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">
                                Motif de retour <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model="form.motif_retour"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                            >
                                <option disabled value="">Choisir le motif</option>
                                <option value="defaut_produit">Défaut produit</option>
                                <option value="erreur_commande">Erreur de commande</option>
                                <option value="non_conforme">Produit non conforme</option>
                                <option value="expire">Produit expiré</option>
                                <option value="autre">Autre</option>
                            </select>
                        </div>
                    </div>
                </FormSection>

                <FormSection
                    v-if="form.motif === 'Retour de Marchandise'"
                    title="Informations du retour de marchandise"
                    description="Rattachez le retour à un client ou à un document, puis précisez le motif et l’état des produits."
                    tone="rose"
                    step="4"
                >
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">Client / Provenance</label>
                                <input
                                    v-model="form.client"
                                    placeholder="Nom du client ou provenance"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">N° Facture</label>
                                <input
                                    v-model="form.numero_facture_client"
                                    placeholder="N° de facture"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">Date facture</label>
                                <input
                                    v-model="form.date_facture_client"
                                    type="date"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">
                                    Motif du retour <span class="text-rose-500">*</span>
                                </label>
                                <select
                                    v-model="form.motif_retour"
                                    required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                >
                                    <option disabled value="">Choisir le motif</option>
                                    <option value="retour_client">Retour client</option>
                                    <option value="erreur_livraison">Erreur de livraison</option>
                                    <option value="produit_non_conforme">Produit non conforme</option>
                                    <option value="produit_endommage">Produit endommagé</option>
                                    <option value="surcharge_stock">Surcharge de stock</option>
                                    <option value="autre">Autre</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">
                                    État du produit <span class="text-rose-500">*</span>
                                </label>
                                <select
                                    v-model="form.etat_produit"
                                    required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                >
                                    <option disabled value="">Choisir l’état</option>
                                    <option value="bon_etat">Bon état</option>
                                    <option value="legerement_endommage">Légèrement endommagé</option>
                                    <option value="tres_endommage">Très endommagé</option>
                                    <option value="inutilisable">Inutilisable</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">
                                    Remise en stock possible <span class="text-rose-500">*</span>
                                </label>
                                <select
                                    v-model="form.remise_stock_possible"
                                    required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                >
                                    <option disabled value="">Choisir</option>
                                    <option value="oui">Oui</option>
                                    <option value="non">Non</option>
                                    <option value="partielle">Partielle</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </FormSection>

                <FormSection
                    v-if="form.motif === 'Correction d\'Inventaire'"
                    title="Correction d’inventaire"
                    description="Saisissez le type de correction et l’écart constaté entre le stock théorique et le stock physique."
                    tone="indigo"
                    step="4"
                >
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">
                                Type de correction <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model="form.type_correction"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                            >
                                <option disabled value="">Choisir le type</option>
                                <option value="ajustement_positif">Ajustement positif</option>
                                <option value="ajustement_negatif">Ajustement négatif</option>
                                <option value="correction_erreur">Correction d’erreur</option>
                                <option value="inventaire_physique">Inventaire physique</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700"
                                >Responsable inventaire <span class="text-rose-500">*</span></label
                            >
                            <input
                                v-model="form.responsable_inventaire"
                                placeholder="Nom du responsable"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Stock théorique</label>
                            <input
                                v-model.number="form.stock_theorique"
                                type="number"
                                step="0.01"
                                min="0"
                                placeholder="0"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Stock physique <span class="text-rose-500">*</span></label>
                            <input
                                v-model.number="form.stock_physique"
                                type="number"
                                step="0.01"
                                min="0"
                                placeholder="0"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-slate-700"
                                >Date d’inventaire <span class="text-rose-500">*</span></label
                            >
                            <input
                                v-model="form.date_inventaire"
                                type="date"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                            />
                        </div>
                    </div>
                </FormSection>

                <FormSection
                    v-if="form.motif === 'Erreur de Comptage'"
                    title="Erreur de comptage"
                    description="Déclarez l’écart entre le stock théorique et le stock physique constaté lors du comptage."
                    tone="amber"
                    step="4"
                >
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Stock théorique <span class="text-rose-500">*</span></label>
                            <input
                                v-model.number="form.stock_theorique"
                                type="number"
                                step="0.01"
                                min="0"
                                placeholder="0"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Stock physique <span class="text-rose-500">*</span></label>
                            <input
                                v-model.number="form.stock_physique"
                                type="number"
                                step="0.01"
                                min="0"
                                placeholder="0"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700"
                                >Responsable du comptage <span class="text-rose-500">*</span></label
                            >
                            <input
                                v-model="form.responsable_inventaire"
                                placeholder="Nom du responsable"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Date du comptage <span class="text-rose-500">*</span></label>
                            <input
                                v-model="form.date_inventaire"
                                type="date"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-slate-700"
                                >Précision de l’erreur <span class="text-rose-500">*</span></label
                            >
                            <textarea
                                v-model="form.detail_motif"
                                rows="3"
                                required
                                placeholder="Expliquez l’erreur de comptage constatée…"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                            ></textarea>
                        </div>
                    </div>
                </FormSection>

                <FormSection
                    v-if="form.motif === 'Autre'"
                    title="Détails du motif"
                    description="Expliquez précisément le motif et l’origine de cette entrée en stock."
                    tone="amber"
                    step="4"
                >
                    <div class="space-y-4">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">
                                Détail du motif <span class="text-rose-500">*</span>
                            </label>
                            <textarea
                                v-model="form.detail_motif"
                                rows="3"
                                required
                                placeholder="Expliquez en détail le motif de cette entrée en stock…"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                            ></textarea>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">Type d’entrée</label>
                                <select
                                    v-model="form.type_entree"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                >
                                    <option value="">Sélectionner</option>
                                    <option value="don">Don</option>
                                    <option value="echange">Échange</option>
                                    <option value="transfert">Transfert</option>
                                    <option value="regularisation">Régularisation</option>
                                    <option value="autre">Autre</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">Source</label>
                                <input
                                    v-model="form.source_autre"
                                    placeholder="Source de l’entrée (ex : donateur, partenaire…)"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100 focus:outline-none"
                                />
                            </div>
                        </div>
                    </div>
                </FormSection>

                <div
                    v-if="activeModal === 'complements'"
                    class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/65 p-2 backdrop-blur-md sm:p-4"
                    role="dialog"
                    aria-modal="true"
                    @click.self="fermerModal"
                >
                    <div class="flex max-h-[92vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-white/40">
                        <div
                            class="flex shrink-0 items-center justify-between gap-4 border-b border-slate-200 bg-gradient-to-r from-slate-50 via-white to-slate-50 px-4 py-3 sm:px-5"
                        >
                            <div>
                                <p class="text-[10px] font-bold tracking-[0.14em] text-slate-600 uppercase">Informations complémentaires</p>
                                <h2 class="mt-0.5 text-base font-bold text-slate-900 sm:text-lg">Commentaire et compléments</h2>
                            </div>
                            <button
                                type="button"
                                @click="fermerModal"
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-white hover:text-slate-700"
                                aria-label="Fermer"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>
                        <div class="overflow-y-auto bg-slate-50/80 p-3 sm:p-4">
                            <FormSection title="Informations complémentaires" tone="slate" step="5">
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">Date de péremption</label>
                                        <input
                                            v-model="form.date_peremption"
                                            type="date"
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200 focus:outline-none"
                                        />
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-700">Document source</label>
                                        <input
                                            v-model="form.document_source"
                                            placeholder="Ex : BL123456"
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200 focus:outline-none"
                                        />
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="mb-1 block text-xs font-medium text-slate-700">Commentaire</label>
                                        <textarea
                                            v-model="form.commentaire"
                                            rows="3"
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200 focus:outline-none"
                                        ></textarea>
                                    </div>
                                </div>
                            </FormSection>
                        </div>
                        <div class="flex shrink-0 flex-wrap justify-end gap-3 border-t border-slate-200 bg-white px-4 py-3 sm:px-5">
                            <button
                                type="button"
                                @click="fermerModal"
                                class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                            >
                                Fermer
                            </button>
                            <button
                                type="button"
                                @click="fermerModal"
                                class="inline-flex items-center gap-2 rounded-xl bg-slate-800 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-900"
                            >
                                <CircleCheck class="h-4 w-4" />Valider
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <template #summary>
                <SummaryPanel title="Récapitulatif de l’entrée" subtitle="Aperçu avant enregistrement">
                    <template #actions>
                        <Calculator class="h-4 w-4 text-slate-400" />
                    </template>

                    <SummaryRow label="N° Bon" :value="form.numero || 'Non généré'" tone="strong" />
                    <SummaryRow label="Date" :value="form.date || 'Non définie'" :tone="form.date ? 'default' : 'warning'" />
                    <SummaryRow label="Motif" :value="form.motif || 'Non défini'" :tone="form.motif ? 'default' : 'warning'" />
                    <SummaryRow
                        label="Origine"
                        :value="
                            ['Achat Fournisseur', 'Retour Client', 'Retour de Marchandise'].includes(form.motif)
                                ? '—'
                                : selectedAgenceOrigine?.libelle || 'Non sélectionnée'
                        "
                    />
                    <SummaryRow
                        label="Destination"
                        :value="selectedAgenceDestination?.libelle || (form.entrepot_id ? getAgenceNameById(form.entrepot_id) : 'Non sélectionnée')"
                    />
                    <SummaryRow label="Articles" :value="`${totalArticlesEntree} ligne(s)`" tone="strong" />
                    <SummaryRow label="Quantité totale" :value="`${displayNumber(quantiteTotaleEntree)} unité(s)`" />

                    <template #footer>
                        <div class="space-y-2 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-500">Montant total HT</span>
                                <span class="text-lg font-bold text-emerald-600">{{ displayNumber(montantTotalEntree) }} FCFA</span>
                            </div>
                            <p class="text-[11px] leading-5 text-slate-500">Le stock sera mis à jour uniquement après validation de l’entrée.</p>
                        </div>
                    </template>
                </SummaryPanel>

                <div class="flex items-start gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-xs text-slate-500 shadow-sm">
                    <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" />
                    <p>Les champs marqués d’un astérisque sont obligatoires.</p>
                </div>
            </template>

            <template #footer>
                <span v-if="!form.motif" class="mr-auto text-xs text-slate-500">Sélectionnez un motif pour afficher les sections adaptées.</span>
                <button
                    type="button"
                    @click="closeForm"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                >
                    <X class="h-4 w-4" />
                    Annuler
                </button>
                <button
                    type="submit"
                    form="entreeForm"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                >
                    <Save class="h-4 w-4" />
                    {{ editedEntree ? 'Enregistrer les modifications' : 'Créer l’entrée' }}
                </button>
            </template>
        </DocumentFormLayout>

        <!-- Modal récapitulatif avant enregistrement -->
        <Teleport to="body">
            <div
                v-if="showRecapModal"
                class="fixed inset-0 z-[1200] flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4 backdrop-blur-sm"
                role="dialog"
                aria-modal="true"
                aria-label="Récapitulatif de l’entrée en stock"
                @click.self="showRecapModal = false"
            >
                <div class="my-auto w-full max-w-3xl overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/10">
                    <header class="relative overflow-hidden bg-gradient-to-br from-emerald-600 via-emerald-500 to-teal-500 px-6 py-5 text-white">
                        <div class="pointer-events-none absolute -top-16 -right-10 h-40 w-40 rounded-full bg-white/10 blur-2xl"></div>
                        <div class="relative flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <div
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/30 ring-inset"
                                >
                                    <ClipboardList class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-semibold tracking-[0.2em] text-emerald-50/80 uppercase">Confirmation</p>
                                    <h2 class="mt-0.5 text-lg font-bold">Récapitulatif de l’entrée en stock</h2>
                                    <p class="mt-0.5 text-xs text-emerald-50/90">Vérifiez les informations ci-dessous avant d’enregistrer.</p>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="showRecapModal = false"
                                class="rounded-full p-1.5 text-emerald-50/90 transition hover:bg-white/15 hover:text-white"
                                aria-label="Fermer le récapitulatif"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>
                        <div class="relative mt-4 flex flex-wrap gap-2 text-[11px] font-medium">
                            <span class="rounded-full bg-white/15 px-2.5 py-1 ring-1 ring-white/25 ring-inset">N° {{ recapEntree.numero }}</span>
                            <span class="rounded-full bg-white/15 px-2.5 py-1 ring-1 ring-white/25 ring-inset">{{ recapEntree.date }}</span>
                            <span class="rounded-full bg-white/15 px-2.5 py-1 ring-1 ring-white/25 ring-inset">{{ recapEntree.motif }}</span>
                            <span class="rounded-full bg-white/15 px-2.5 py-1 ring-1 ring-white/25 ring-inset"
                                >Doc. {{ recapEntree.typeDocument }}</span
                            >
                        </div>
                    </header>

                    <div class="max-h-[58vh] space-y-4 overflow-y-auto bg-slate-50/70 px-6 py-5">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <p class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">{{ recapEntree.origineLabel }}</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ recapEntree.origine }}</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <p class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">{{ recapEntree.destinationLabel }}</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ recapEntree.destination }}</p>
                                <div v-if="recapEntree.repartitions.length" class="mt-2 space-y-1">
                                    <div
                                        v-for="repartition in recapEntree.repartitions"
                                        :key="repartition.cle"
                                        class="flex items-center justify-between gap-3 text-xs text-slate-500"
                                    >
                                        <span class="truncate">{{ repartition.libelle }}</span>
                                        <span class="shrink-0 font-semibold text-slate-700">{{ displayNumber(repartition.quantite) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-2.5">
                                <h3 class="text-[11px] font-semibold tracking-wide text-slate-600 uppercase">Articles</h3>
                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
                                    {{ recapEntree.articles.length }} ligne(s)
                                </span>
                            </div>
                            <div class="divide-y divide-slate-100">
                                <div
                                    v-for="(article, index) in recapEntree.articles"
                                    :key="article.cle"
                                    class="flex items-start justify-between gap-4 px-4 py-3"
                                >
                                    <div class="min-w-0">
                                        <p class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                                            <span
                                                class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[10px] font-bold text-slate-600"
                                            >
                                                {{ index + 1 }}
                                            </span>
                                            <span class="truncate">{{ article.nom }}</span>
                                        </p>
                                        <p class="mt-1 pl-7 text-xs text-slate-500">
                                            {{ article.libelleQuantite }} • {{ displayNumber(article.prixUnitaire) }} FCFA / unité
                                        </p>
                                    </div>
                                    <p class="shrink-0 text-sm font-bold text-slate-800">{{ displayNumber(article.total) }} FCFA</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-emerald-50/60 px-4 py-3">
                                <p class="text-xs text-slate-500">
                                    Quantité totale :
                                    <span class="font-semibold text-slate-700">{{ displayNumber(recapEntree.quantiteTotale) }} unité(s)</span>
                                </p>
                                <div class="text-right">
                                    <p class="text-[10px] font-semibold tracking-wide text-emerald-700/70 uppercase">Montant total HT</p>
                                    <p class="text-lg font-bold text-emerald-600">{{ displayNumber(recapEntree.montantTotal) }} FCFA</p>
                                </div>
                            </div>
                        </div>

                        <div v-if="recapEntree.details.length" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <h3 class="text-[11px] font-semibold tracking-wide text-slate-600 uppercase">Informations complémentaires</h3>
                            <dl class="mt-2 grid gap-x-6 gap-y-2 sm:grid-cols-2">
                                <div v-for="detail in recapEntree.details" :key="detail.label" class="min-w-0">
                                    <dt class="text-[11px] font-medium text-slate-500">{{ detail.label }}</dt>
                                    <dd class="truncate text-xs font-semibold text-slate-800">{{ detail.value }}</dd>
                                </div>
                            </dl>
                        </div>

                        <div v-if="recapEntree.commentaire" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <p class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Commentaire</p>
                            <p class="mt-1 text-xs leading-5 text-slate-700">{{ recapEntree.commentaire }}</p>
                        </div>
                    </div>

                    <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-white px-6 py-4">
                        <p class="flex items-center gap-1.5 text-[11px] text-slate-500">
                            <Info class="h-3.5 w-3.5 shrink-0 text-amber-500" />
                            Le stock sera mis à jour après validation de l’entrée.
                        </p>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="showRecapModal = false"
                                :disabled="enregistrementEnCours"
                                class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <X class="h-4 w-4" />
                                Modifier
                            </button>
                            <button
                                type="button"
                                @click="enregistrerEntree"
                                :disabled="enregistrementEnCours"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-emerald-400"
                            >
                                <span
                                    v-if="enregistrementEnCours"
                                    class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
                                ></span>
                                <Save v-else class="h-4 w-4" />
                                {{
                                    enregistrementEnCours
                                        ? 'Enregistrement…'
                                        : editedEntree
                                          ? 'Confirmer les modifications'
                                          : 'Confirmer l’enregistrement'
                                }}
                            </button>
                        </div>
                    </footer>
                </div>
            </div>
        </Teleport>

        <!-- Modal de confirmation générique -->
        <Teleport to="body">
            <div
                v-if="confirmationAction"
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
                role="dialog"
                aria-modal="true"
                :aria-label="confirmationAction.titre"
                @click.self="annulerConfirmation"
            >
                <div class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/10">
                    <div class="px-6 pt-6">
                        <div
                            class="flex h-12 w-12 items-center justify-center rounded-2xl"
                            :class="confirmationAction.ton === 'rose' ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600'"
                        >
                            <AlertTriangle class="h-6 w-6" />
                        </div>
                        <h2 class="mt-4 text-lg font-bold text-slate-900">{{ confirmationAction.titre }}</h2>
                        <p class="mt-1 text-sm leading-6 text-slate-600">{{ confirmationAction.message }}</p>
                    </div>
                    <div class="flex justify-end gap-2 px-6 py-5">
                        <button
                            type="button"
                            @click="annulerConfirmation"
                            :disabled="confirmationEnCours"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            Annuler
                        </button>
                        <button
                            type="button"
                            @click="executerConfirmation"
                            :disabled="confirmationEnCours"
                            class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition disabled:cursor-not-allowed disabled:opacity-70"
                            :class="confirmationAction.ton === 'rose' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700'"
                        >
                            <span v-if="confirmationEnCours" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                            {{ confirmationEnCours ? 'Traitement…' : confirmationAction.libelleConfirmer }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- Modal de rejet -->
        <Teleport to="body">
            <div
                v-if="showRejetModal"
                class="fixed inset-0 z-[1200] flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4 backdrop-blur-sm"
                role="dialog"
                aria-modal="true"
                aria-label="Rejeter l’entrée en stock"
                @click.self="showRejetModal = false"
            >
                <div class="my-auto w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/10">
                    <header class="relative overflow-hidden bg-gradient-to-br from-rose-600 via-rose-500 to-orange-500 px-6 py-5 text-white">
                        <div class="pointer-events-none absolute -top-14 -right-10 h-36 w-36 rounded-full bg-white/10 blur-2xl"></div>
                        <div class="relative flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <div
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/30 ring-inset"
                                >
                                    <CircleX class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-semibold tracking-[0.2em] text-rose-50/80 uppercase">Rejet</p>
                                    <h2 class="mt-0.5 text-lg font-bold">Rejeter l’entrée en stock</h2>
                                    <p class="mt-0.5 text-xs text-rose-50/90">
                                        Entrée <span class="font-semibold">{{ entreeARejeter?.numero || 'N/A' }}</span>
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="showRejetModal = false"
                                class="rounded-full p-1.5 text-rose-50/90 transition hover:bg-white/15 hover:text-white"
                                aria-label="Fermer"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>
                    </header>

                    <form @submit.prevent="confirmerRejet" class="space-y-4 bg-slate-50/70 px-6 py-5">
                        <div class="rounded-2xl border border-rose-100 bg-rose-50/70 px-4 py-3">
                            <p class="flex items-start gap-2 text-xs leading-5 text-rose-700">
                                <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
                                Le rejet est définitif et ne modifiera pas le stock. L’entrée restera consultable dans l’historique.
                            </p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700"> Motif du rejet <span class="text-rose-500">*</span> </label>
                            <textarea
                                v-model="motifRejet"
                                rows="3"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                                placeholder="Expliquez pourquoi cette entrée est rejetée…"
                            ></textarea>
                        </div>
                        <div class="flex justify-end gap-2 pt-1">
                            <button
                                type="button"
                                @click="showRejetModal = false"
                                :disabled="rejetEnCours"
                                class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                Annuler
                            </button>
                            <button
                                type="submit"
                                :disabled="rejetEnCours"
                                class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-70"
                            >
                                <span v-if="rejetEnCours" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                                {{ rejetEnCours ? 'Rejet en cours…' : 'Rejeter l’entrée' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- Modal de consultation des détails -->
        <EntreeStockDetailsModal
            v-if="showDetailsModal"
            v-model="showDetailsModal"
            :entree="selectedEntreeForDetails"
            :agences="agences"
            @print="imprimerDetailsFromModal"
        />

        <!-- Modal d'affichage du motif de rejet -->
        <Teleport to="body">
            <div
                v-if="showMotifModal"
                class="fixed inset-0 z-[1200] flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4 backdrop-blur-sm"
                role="dialog"
                aria-modal="true"
                aria-label="Motif du rejet"
                @click.self="showMotifModal = false"
            >
                <div class="my-auto w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/10">
                    <header class="relative overflow-hidden bg-gradient-to-br from-amber-500 to-orange-500 px-6 py-5 text-white">
                        <div class="pointer-events-none absolute -top-14 -right-10 h-36 w-36 rounded-full bg-white/10 blur-2xl"></div>
                        <div class="relative flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <div
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/30 ring-inset"
                                >
                                    <ClipboardList class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-semibold tracking-[0.2em] text-amber-50/80 uppercase">Historique</p>
                                    <h2 class="mt-0.5 text-lg font-bold">Motif du rejet</h2>
                                    <p class="mt-0.5 text-xs text-amber-50/90">
                                        Entrée <span class="font-semibold">{{ entreeMotif?.numero || 'N/A' }}</span>
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="showMotifModal = false"
                                class="rounded-full p-1.5 text-amber-50/90 transition hover:bg-white/15 hover:text-white"
                                aria-label="Fermer"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>
                    </header>

                    <div class="space-y-4 bg-slate-50/70 px-6 py-5">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <p class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Rejetée par</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ entreeMotif?.valideur?.name || 'N/A' }}</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <p class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Date du rejet</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ formatDate(entreeMotif?.date_validation) || 'N/A' }}</p>
                            </div>
                        </div>
                        <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4">
                            <p class="text-[10px] font-semibold tracking-wider text-amber-700/70 uppercase">Motif communiqué</p>
                            <p class="mt-1 text-sm leading-6 text-amber-900">{{ entreeMotif?.motif_rejet || 'Aucun motif spécifié' }}</p>
                        </div>
                    </div>

                    <footer class="flex justify-end border-t border-slate-200 bg-white px-6 py-4">
                        <button
                            type="button"
                            @click="showMotifModal = false"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                        >
                            Fermer
                        </button>
                    </footer>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<script setup>
import DocumentFormLayout from '@/components/shared/DocumentFormLayout.vue';
import FormSection from '@/components/shared/FormSection.vue';
import SummaryPanel from '@/components/shared/SummaryPanel.vue';
import SummaryRow from '@/components/shared/SummaryRow.vue';
import { useDataRefresh } from '@/composables/useDataRefresh';
import { useModeDetection } from '@/composables/useModeDetection';
import axiosInstance from '@/lib/axios';
import { conditionnementArticle } from '@/lib/conditionnement';
import { displayNumber, trimDecimalZeros } from '@/lib/numberDisplay';
import { getDownloadUrl, redirectTo } from '@/utils/url';
import {
    AlertTriangle,
    Boxes,
    Calculator,
    Calendar,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    CircleCheck,
    CircleX,
    ClipboardList,
    Clock,
    Download,
    EllipsisVertical,
    Eye,
    Hash,
    Info,
    PackagePlus,
    Pencil,
    Plus,
    Printer,
    RefreshCw,
    Save,
    Search,
    SlidersHorizontal,
    Trash,
    Trash2,
    User,
    X,
} from 'lucide-vue-next';
import { computed, defineAsyncComponent, onMounted, onUnmounted, ref, watch } from 'vue';

const EntreeStockDetailsModal = defineAsyncComponent(() => import('@/components/modals/EntreeStockDetailsModal.vue'));

// Props pour détecter le mode
const props = defineProps({
    title: {
        type: String,
        default: '',
    },
});

// Détecter les modes avec le composable - utiliser computed pour la réactivité
const titleRef = computed(() => props.title || '');
const { isCreateMode, isActionMode, isConsultationMode } = useModeDetection(titleRef);

// Déclaration des événements émis par le composant
defineEmits(['fermer', 'updated']);

const entrees = ref([]);
const articles = ref([]);
const clients = ref([]);
const categoriesFiltrees = ref([]);

// Variables pour la recherche de clients
const clientSearch = ref('');
const showClientDropdown = ref(false);
const filteredClients = ref([]);

const articlesDepot = ref([]); // Articles avec stock du dépôt d'origine pour Approvisionnement
const entrepots = ref([]);
const agences = ref([]);
const matieresPremieres = ref([]);
const marchandises = ref([]);
const productionsApprovisionnement = ref([]);
const stockParAgence = ref(0);

// Variables pour la recherche d'articles
const articleSearch = ref('');
const showArticleDropdown = ref(false);
const filteredArticles = ref([]);
const selectedArticle = ref(null);

// Variables pour la recherche d'agence origine
const agenceOrigineSearch = ref('');
const showAgenceOrigineDropdown = ref(false);
const filteredAgencesOrigine = ref([]);
const selectedAgenceOrigine = ref(null);

// Variables pour la recherche d'agence destination
const agenceDestinationSearch = ref('');
const showAgenceDestinationDropdown = ref(false);
const filteredAgencesDestination = ref([]);
const selectedAgenceDestination = ref(null);

// Note: Les variables de production ne sont plus utilisées

// Variable pour le type de saisie (pack ou pièce)
const typeSaisie = ref('piece'); // par défaut en pièce

// Computed property pour calculer la quantité en pièces
const quantiteEnPieces = computed(() => {
    if (!form.value.quantite) return 0;
    if (typeSaisie.value === 'pack') {
        return parseFloat(form.value.quantite) * conditionnementArticle(selectedArticle.value).multiplicateur;
    }
    return parseFloat(form.value.quantite);
});

const form = ref({
    numero: '',
    date: '',
    motif: '',
    type_document: '',
    document_source: '',
    entrepot_id: '',
    agence_id: '',
    agence_uuid: null,
    commentaire: '',
    // Type de destination
    typeDestination: 'entrepot',
    // Champs spécifiques pour Approvisionnement
    type_approvisionnement: '',
    agence_origine: '',
    agence_destination: '',
    responsable_approvisionnement: '',
    // Champs spécifiques pour Transfert Interne
    responsable_transfert: '',
    date_transfert: '',
    // Champs spécifiques pour Retour Client
    numero_facture: '',
    date_facture: '',
    quantite_retournee: '',
    prix_unitaire_retour: 0,
    motif_retour: '',
    // Champs spécifiques pour Retour de Marchandise
    client: '',
    numero_facture_client: '',
    date_facture_client: '',
    etat_produit: '',
    remise_stock_possible: '',
    // Champs spécifiques pour Correction d'Inventaire / Erreur de Comptage
    type_correction: '',
    stock_theorique: '',
    stock_physique: '',
    responsable_inventaire: '',
    date_inventaire: '',
    // Champs spécifiques pour Autre
    detail_motif: '',
    type_entree: '',
    source_autre: '',
    // Répartition par agences
    repartitionAgences: [],
    // Support multi-articles
    articles: [],
});

// Variable pour calculer le total de la répartition
const totalRepartition = ref(0);

const totalArticlesEntree = computed(() => form.value.articles?.length ?? 0);

const quantiteTotaleEntree = computed(() =>
    (form.value.articles ?? []).reduce(
        (total, ligne) =>
            total +
            Number(ligne.type_saisie === 'pack' ? Number(ligne.quantite || 0) * Number(ligne.multiplicateur || 1) : Number(ligne.quantite || 0)),
        0,
    ),
);

const montantTotalEntree = computed(() =>
    (form.value.articles ?? []).reduce((total, ligne) => {
        return total + Number(ligne.quantite || 0) * Number(ligne.prix_unitaire || 0);
    }, 0),
);

/** Données structurées affichées dans la fenêtre de confirmation avant enregistrement. */
const recapEntree = computed(() => {
    const motif = form.value.motif;

    const articles = (form.value.articles ?? []).map((ligne) => {
        const multiplicateur = Number(ligne.multiplicateur || 1);
        const quantiteBase = Number(ligne.quantite || 0) * (ligne.type_saisie === 'pack' ? multiplicateur : 1);
        const prixUnitaire = Number(ligne.prix_unitaire || 0);
        const libelleBase = ligne.sous_conditionnement_libelle || ligne.sous_conditionnement || 'unité(s)';
        const libellePack = ligne.conditionnement || ligne.conditionnement_libelle || 'pack';
        const libelleQuantite =
            ligne.type_saisie === 'pack'
                ? `${displayNumber(Number(ligne.quantite || 0))} ${libellePack} × ${displayNumber(multiplicateur)} ${libelleBase} — total : ${displayNumber(quantiteBase)} ${libelleBase}`
                : `${displayNumber(Number(ligne.quantite || 0))} ${uniteSaisie(ligne) || libelleBase}`;

        return {
            cle: `${ligne.article_id ?? 'article'}-${ligne.nom ?? ''}`,
            nom: ligne.nom || 'Article sans nom',
            libelleQuantite,
            prixUnitaire,
            total: Number(ligne.quantite || 0) * prixUnitaire,
        };
    });

    const repartitions =
        form.value.typeDestination === 'agences'
            ? form.value.repartitionAgences.map((repartition, index) => {
                  const entite = getRepartitionOptions().find((agence) => agence.id == repartition.agence_id);

                  return {
                      cle: `${repartition.agence_id ?? 'agence'}-${index}`,
                      libelle: entite?.libelle || 'Agence non définie',
                      quantite: Number(repartition.quantite || 0),
                  };
              })
            : [];

    const details = [];

    if (motif === 'Approvisionnement') {
        details.push({
            label: "Type d'approvisionnement",
            value: form.value.type_approvisionnement === 'agence' ? 'Vers une agence' : 'Vers un dépôt principal',
        });
        details.push({ label: 'Responsable', value: form.value.responsable_approvisionnement || 'Non renseigné' });

        if (selectedArticle.value) {
            details.push({ label: "Type d'article", value: getArticleType(selectedArticle.value) });

            if (isMatierePremiere(selectedArticle.value)) {
                details.push({ label: 'Stock MP actuel', value: `${displayNumber(getStockMP(selectedArticle.value))} ${form.value.unite}` });
            } else if (isMarchandise(selectedArticle.value)) {
                details.push({
                    label: 'Stock marchandise actuel',
                    value: `${displayNumber(getStockMarchandise(selectedArticle.value))} ${form.value.unite}`,
                });
            } else {
                details.push({
                    label: 'Stock actuel',
                    value: `${displayNumber(selectedArticle.value.stock_actuel || 0)} ${form.value.unite}`,
                });
            }
        }
    } else if (motif === 'Transfert Interne') {
        details.push({ label: 'Responsable du transfert', value: form.value.responsable_transfert || 'Non renseigné' });
        details.push({
            label: 'Date du transfert',
            value: form.value.date_transfert ? formatDate(form.value.date_transfert) : 'Non renseignée',
        });
    } else if (motif === 'Retour Client') {
        details.push({ label: 'N° facture', value: form.value.numero_facture || 'Non renseigné' });
        details.push({ label: 'Date facture', value: form.value.date_facture ? formatDate(form.value.date_facture) : 'Non renseignée' });
        details.push({
            label: 'Quantité retournée',
            value: form.value.quantite_retournee ? displayNumber(form.value.quantite_retournee) : 'Non renseignée',
        });
        details.push({ label: 'Motif du retour', value: form.value.motif_retour || 'Non renseigné' });
    } else if (motif === 'Retour de Marchandise') {
        details.push({ label: 'Client / Provenance', value: form.value.client || 'Non renseigné' });
        details.push({ label: 'N° facture client', value: form.value.numero_facture_client || 'Non renseigné' });
        details.push({ label: 'Motif du retour', value: form.value.motif_retour || 'Non renseigné' });
        details.push({ label: 'État du produit', value: form.value.etat_produit || 'Non renseigné' });
        details.push({ label: 'Remise en stock', value: form.value.remise_stock_possible || 'Non renseignée' });
    } else if (motif === "Correction d'Inventaire") {
        details.push({ label: 'Type de correction', value: form.value.type_correction || 'Non renseigné' });
        details.push({ label: 'Stock théorique', value: displayNumber(form.value.stock_theorique || 0) });
        details.push({ label: 'Stock physique', value: displayNumber(form.value.stock_physique || 0) });
        details.push({ label: 'Responsable', value: form.value.responsable_inventaire || 'Non renseigné' });
        details.push({
            label: "Date d'inventaire",
            value: form.value.date_inventaire ? formatDate(form.value.date_inventaire) : 'Non renseignée',
        });
    } else if (motif === 'Erreur de Comptage') {
        details.push({ label: 'Stock théorique', value: displayNumber(form.value.stock_theorique || 0) });
        details.push({ label: 'Stock physique', value: displayNumber(form.value.stock_physique || 0) });
        details.push({
            label: 'Écart',
            value: displayNumber(Number(form.value.stock_physique || 0) - Number(form.value.stock_theorique || 0)),
        });
        details.push({ label: 'Responsable du comptage', value: form.value.responsable_inventaire || 'Non renseigné' });
        details.push({ label: 'Précision', value: form.value.detail_motif || 'Non renseignée' });
    } else if (motif === 'Autre') {
        details.push({ label: 'Détail du motif', value: form.value.detail_motif || 'Non renseigné' });
        details.push({ label: "Type d'entrée", value: form.value.type_entree || 'Non renseigné' });
        details.push({ label: 'Source', value: form.value.source_autre || 'Non renseignée' });
    }

    const origine = ['Achat Fournisseur', 'Retour Client', 'Retour de Marchandise'].includes(motif)
        ? '—'
        : selectedAgenceOrigine.value?.libelle || (form.value.agence_origine ? getAgenceNameById(form.value.agence_origine) : 'Non renseignée');

    let destination = 'Non renseignée';

    if (form.value.typeDestination === 'agences') {
        destination = `Répartition par ${getRepartitionLabel()}`;
    } else if (motif === 'Approvisionnement' || motif === 'Transfert Interne') {
        destination = selectedAgenceDestination.value?.libelle || getAgenceNameById(form.value.agence_destination);
    } else if (form.value.typeDestination === 'entrepot') {
        destination = getAgenceNameById(form.value.entrepot_id);
    } else if (form.value.agence_destination) {
        destination = getAgenceNameById(form.value.agence_destination);
    }

    return {
        numero: form.value.numero || 'Non généré',
        date: form.value.date ? formatDate(form.value.date) : 'Non définie',
        motif: motif || 'Non défini',
        typeDocument: form.value.type_document || '—',
        articles,
        repartitions,
        details,
        origine,
        origineLabel: getOrigineLabel(),
        destination,
        destinationLabel: getDestinationLabel(),
        quantiteTotale: quantiteTotaleEntree.value,
        montantTotal: montantTotalEntree.value,
        commentaire: form.value.commentaire || '',
    };
});

const showAdd = ref(false);
const editedEntree = ref(null);
const showRejetModal = ref(false);
const showMotifModal = ref(false);
const entreeARejeter = ref(null);
const entreeMotif = ref(null);
const motifRejet = ref('');
const showDetailsModal = ref(false);
const selectedEntreeForDetails = ref(null);
const showRecapModal = ref(false);
const enregistrementEnCours = ref(false);
const rejetEnCours = ref(false);
const filtersOpen = ref(false);
const activeModal = ref(null);
const ouvrirModal = (name) => {
    activeModal.value = name;
};
const fermerModal = () => {
    activeModal.value = null;
};
const openActionsMenuId = ref(null);
const actionsMenuPosition = ref({ top: 0, left: 0 });
const confirmationAction = ref(null);
const confirmationEnCours = ref(false);

const statutOptions = [
    { value: '', label: 'Tous' },
    { value: 'en_attente', label: 'En attente' },
    { value: 'validee', label: 'Validées' },
    { value: 'rejetee', label: 'Rejetées' },
];

const filtre = ref({
    recherche: '',
    entrepot: '',
    agence: '',
    article: '',
    categorie: '',
    motif: '',
    dateDebut: '',
    dateFin: '',
    qteMin: '',
    qteMax: '',
    prixMin: '',
    prixMax: '',
    totalMin: '',
    totalMax: '',
    statut: '',
    client: '',
    afficher_tous: false, // Case à cocher pour afficher tous les éléments en mode Créer
});

// Variables pour le tri
const sortField = ref('date_entree');
const sortOrder = ref('desc');

// Variables pour la pagination
const pageCourante = ref(1);
const parPage = ref(10);
const meta = ref({ current_page: 1, last_page: 1, per_page: 10, from: 0, to: 0, total: 0 });
const serverStats = ref({
    total: 0,
    total_lignes: 0,
    quantite_totale: 0,
    articles_uniques: 0,
    en_attente: 0,
    validees: 0,
    rejetees: 0,
});
let filtreFetchTimeout = null;
let requeteEntreesId = 0;

function planifierChargementEntrees() {
    if (filtreFetchTimeout) {
        clearTimeout(filtreFetchTimeout);
    }

    filtreFetchTimeout = setTimeout(() => {
        filtreFetchTimeout = null;
        fetchEntrees();
    }, 300);
}

// Fonction de tri
function sortBy(field) {
    if (sortField.value === field) {
        sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortField.value = field;
        sortOrder.value = 'asc';
    }
}

const pageTitle = computed(() => {
    if (isConsultationMode.value) {
        return 'Consultation des entrées en stock';
    }
    if (isActionMode.value) {
        return 'Actions sur les entrées en stock';
    }
    return 'Bons d’entrée en stock';
});

const pageSubtitle = computed(() => {
    if (isConsultationMode.value) {
        return 'Consultez les informations détaillées des entrées, leurs statuts et leur historique.';
    }
    if (isActionMode.value) {
        return 'Validez, rejetez, modifiez ou supprimez les entrées en attente depuis un seul menu d’actions.';
    }
    if (isCreateMode.value) {
        return 'Créez de nouvelles entrées. Par défaut, seules les entrées créées aujourd’hui sont affichées.';
    }
    return 'Suivez toutes les entrées de marchandises et retrouvez rapidement les bons à traiter.';
});

const modeLabel = computed(() => {
    if (isConsultationMode.value) {
        return 'Consultation';
    }
    if (isActionMode.value) {
        return 'Actions';
    }
    if (isCreateMode.value) {
        return 'Création';
    }
    return 'Gestion';
});

const modeBadgeClass = computed(() => {
    if (isConsultationMode.value) {
        return 'bg-blue-50 text-blue-700 ring-blue-200';
    }
    if (isActionMode.value) {
        return 'bg-amber-50 text-amber-700 ring-amber-200';
    }
    return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
});

// Computed property pour les articles filtrés (sans les éléments null)
const articlesFiltres = computed(() => {
    return (articles.value || []).filter((article) => article && article.id);
});

// Computed property pour les catégories uniques
const categoriesUniques = computed(() => {
    if (categoriesFiltrees.value.length > 0) {
        return categoriesFiltrees.value;
    }

    const categoriesMap = new Map();

    entrees.value.forEach((entree) => {
        entree.lignes?.forEach((ligne) => {
            const article = ligne.article;
            if (article?.categorie_id && article.categorie && !categoriesMap.has(article.categorie_id)) {
                categoriesMap.set(article.categorie_id, {
                    id: article.categorie_id,
                    libelle: article.categorie.libelle || 'Sans catégorie',
                });
            }
        });
    });

    // Convertir le Map en array et trier par libellé
    return Array.from(categoriesMap.values()).sort((a, b) => (a.libelle || '').localeCompare(b.libelle || ''));
});

// Computed property pour les entrepots filtrés (sans les éléments null)
const entrepotsFiltres = computed(() => {
    return (entrepots.value || []).filter((entrepot) => entrepot && entrepot.id);
});

// Computed property pour les agences filtrées (sans les éléments null)
const agencesFiltres = computed(() => {
    return (agences.value || []).filter((agence) => agence && agence.id);
});

const entreesFiltres = computed(() => (Array.isArray(entrees.value) ? entrees.value : []));

const entreeActionsOuverte = computed(() => {
    if (openActionsMenuId.value === null) {
        return null;
    }

    return entrees.value.find((entree) => String(entree?.id) === String(openActionsMenuId.value)) || null;
});

const totalPages = computed(() => Math.max(1, meta.value.last_page || 1));

const entreesPagines = computed(() => entreesFiltres.value);

const pagesVisibles = computed(() => {
    const premierePage = Math.max(1, pageCourante.value - 2);
    const dernierePage = Math.min(totalPages.value, premierePage + 4);
    const debutAjuste = Math.max(1, dernierePage - 4);

    return Array.from({ length: dernierePage - debutAjuste + 1 }, (_, index) => debutAjuste + index);
});

const debutAffichage = computed(() => meta.value.from || 0);

const finAffichage = computed(() => meta.value.to || 0);

function changerPage(page) {
    const pageCible = Math.min(Math.max(1, page), totalPages.value);

    if (pageCible !== pageCourante.value) {
        pageCourante.value = pageCible;
        fetchEntrees();
    }
}

watch(
    [filtre, sortField, sortOrder],
    () => {
        pageCourante.value = 1;
        planifierChargementEntrees();
    },
    { deep: true },
);

watch(totalPages, (total) => {
    if (pageCourante.value > total) {
        pageCourante.value = total;
        fetchEntrees();
    }
});

const hasActiveFilters = computed(() => {
    return Object.entries(filtre.value).some(([key, value]) => {
        return key !== 'afficher_tous' && value !== '' && value !== null && value !== undefined && value !== false && value !== 0;
    });
});

const champsFiltresAvances = [
    'entrepot',
    'categorie',
    'motif',
    'client',
    'dateDebut',
    'dateFin',
    'qteMin',
    'qteMax',
    'prixMin',
    'prixMax',
    'totalMin',
    'totalMax',
];

const filtresAvancesActifs = computed(() => {
    return champsFiltresAvances.filter((champ) => {
        const valeur = filtre.value[champ];
        return valeur !== '' && valeur !== null && valeur !== undefined && valeur !== false && valeur !== 0;
    }).length;
});

const totalLignesFiltrees = computed(() => serverStats.value.total_lignes);

const quantiteTotaleFiltree = computed(() => serverStats.value.quantite_totale);

const articlesUniquesFiltres = computed(() => serverStats.value.articles_uniques);

const entreesEnAttenteFiltrees = computed(() => serverStats.value.en_attente);
const entreesValideesFiltrees = computed(() => serverStats.value.validees);
const entreesRejeteesFiltrees = computed(() => serverStats.value.rejetees);

function reinitialiserFiltres() {
    Object.assign(filtre.value, {
        recherche: '',
        entrepot: '',
        agence: '',
        article: '',
        categorie: '',
        motif: '',
        dateDebut: '',
        dateFin: '',
        qteMin: '',
        qteMax: '',
        prixMin: '',
        prixMax: '',
        totalMin: '',
        totalMax: '',
        statut: '',
        client: '',
    });
    clientSearch.value = '';
    closeActionsMenu();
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

    const largeurMenu = 240;
    const marge = 8;
    const hauteurEstimee = 280;
    const left = Math.min(Math.max(marge, rect.right - largeurMenu), window.innerWidth - largeurMenu - marge);
    const top = rect.bottom + hauteurEstimee > window.innerHeight ? Math.max(marge, rect.top - hauteurEstimee - 6) : rect.bottom + 6;

    actionsMenuPosition.value = { top, left };
}

function closeActionsMenu() {
    openActionsMenuId.value = null;
}

function destinationEntree(entree) {
    if (!entree) {
        return '—';
    }

    if (['Approvisionnement', 'Transfert Interne'].includes(entree.motif)) {
        return `${getAgenceNameById(entree.agence_origine)} → ${getAgenceNameById(entree.agence_destination)}`;
    }

    return entree.entrepot?.libelle || entree.destination || (entree.entrepot_id ? getAgenceNameById(entree.entrepot_id) : '—');
}

function totalEntree(entree) {
    return (entree?.lignes || []).reduce((total, ligne) => {
        const montant = Number(ligne?.montant_total_ht);
        if (Number.isFinite(montant) && montant !== 0) {
            return total + montant;
        }

        return total + (Number(ligne?.quantite) || 0) * (Number(ligne?.prix_achat) || 0);
    }, 0);
}

function statutClasses(statut) {
    if (statut === 'validee') {
        return 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200';
    }
    if (statut === 'rejetee') {
        return 'bg-rose-50 text-rose-700 ring-1 ring-rose-200';
    }
    return 'bg-amber-50 text-amber-700 ring-1 ring-amber-200';
}

function formatQuantite(quantite) {
    return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(Number(quantite) || 0);
}

// Computed property pour déterminer le stock maximum disponible selon le type d'article et le motif
const stockMaxDisponible = computed(() => {
    if (!selectedArticle.value) return 0;

    // Pour Approvisionnement et Transfert Interne : utiliser le stock du dépôt d'origine
    if (form.value.motif === 'Approvisionnement' || form.value.motif === 'Transfert Interne') {
        return stockParAgence.value || 0;
    }

    // Pour les autres motifs : pas de limitation (on peut ajouter autant qu'on veut)
    return Infinity;
});

// Fonction pour voir les détails d'une entrée (toujours en lecture seule)
const voirDetails = (entree) => {
    selectedEntreeForDetails.value = entree;
    showDetailsModal.value = true;
};

let referentielsFormulairePromise = null;
function ensureReferentielsFormulaireLoaded() {
    if (articles.value.length > 0) {
        return Promise.resolve();
    }

    if (referentielsFormulairePromise) {
        return referentielsFormulairePromise;
    }

    referentielsFormulairePromise = Promise.all([
        axiosInstance.get('/articles', { params: { compact: 1 } }),
        axiosInstance.get('/matieres-premieres'),
        axiosInstance.get('/marchandises'),
    ])
        .then(([articlesResponse, matieresResponse, marchandisesResponse]) => {
            const articlesData = Array.isArray(articlesResponse.data) ? articlesResponse.data : articlesResponse.data?.data || [];
            articles.value = articlesData.filter((article) => article && article.id);
            matieresPremieres.value = Array.isArray(matieresResponse.data) ? matieresResponse.data : matieresResponse.data?.data || [];
            marchandises.value = Array.isArray(marchandisesResponse.data) ? marchandisesResponse.data : marchandisesResponse.data?.data || [];
        })
        .catch((error) => {
            console.error('Erreur lors du chargement des référentiels du formulaire:', error);
        })
        .finally(() => {
            referentielsFormulairePromise = null;
        });

    return referentielsFormulairePromise;
}

let clientsPromise = null;
function ensureClientsLoaded() {
    if (clients.value.length > 0) {
        return Promise.resolve();
    }

    if (clientsPromise) {
        return clientsPromise;
    }

    clientsPromise = axiosInstance
        .get('/clients')
        .then((response) => {
            clients.value = Array.isArray(response.data) ? response.data : response.data?.data || [];
            if (showClientDropdown.value) {
                filterClients();
            }
        })
        .catch((error) => {
            console.error('Erreur lors du chargement des clients:', error);
            clients.value = [];
        })
        .finally(() => {
            clientsPromise = null;
        });

    return clientsPromise;
}

function ouvrirNouvelleEntree() {
    initForm();
    showAdd.value = true;
    ensureReferentielsFormulaireLoaded();
}

function handleDocumentClick(event) {
    const target = event.target;

    // Dropdown clients
    if (showClientDropdown.value && !target.closest('.client-search-input') && !target.closest('.client-dropdown')) {
        showClientDropdown.value = false;
    }

    // Dropdown articles
    const dropdown = document.querySelector('.article-dropdown');
    const input = document.querySelector('.article-search-input');
    if (dropdown && input && !dropdown.contains(target) && !input.contains(target)) {
        showArticleDropdown.value = false;
    }

    // Dropdown agence origine
    if (!target.closest('.agence-origine-container')) {
        showAgenceOrigineDropdown.value = false;
    }

    // Dropdown agence destination
    if (!target.closest('.agence-destination-container')) {
        showAgenceDestinationDropdown.value = false;
    }
}

let prefetchReferentielsIdleId = null;
let chargementListeIdleId = null;

function planifierPrefetchReferentielsFormulaire() {
    const charger = () => {
        prefetchReferentielsIdleId = null;
        ensureReferentielsFormulaireLoaded();
    };

    if (typeof window.requestIdleCallback === 'function') {
        prefetchReferentielsIdleId = window.requestIdleCallback(charger, { timeout: 800 });
    } else {
        prefetchReferentielsIdleId = window.setTimeout(charger, 300);
    }
}

function planifierChargementListe() {
    const charger = () => {
        chargementListeIdleId = null;
        fetchEntrees();
    };

    if (typeof window.requestIdleCallback === 'function') {
        chargementListeIdleId = window.requestIdleCallback(charger, { timeout: 1500 });
    } else {
        chargementListeIdleId = window.setTimeout(charger, 300);
    }
}

function annulerChargementListe() {
    if (chargementListeIdleId === null) {
        return;
    }

    if (typeof window.cancelIdleCallback === 'function') {
        window.cancelIdleCallback(chargementListeIdleId);
    } else {
        window.clearTimeout(chargementListeIdleId);
    }

    chargementListeIdleId = null;
}

function annulerPrefetchReferentielsFormulaire() {
    if (prefetchReferentielsIdleId === null) {
        return;
    }

    if (typeof window.cancelIdleCallback === 'function') {
        window.cancelIdleCallback(prefetchReferentielsIdleId);
    } else {
        window.clearTimeout(prefetchReferentielsIdleId);
    }

    prefetchReferentielsIdleId = null;
}

async function rafraichirReferentielsEntreeStock() {
    articles.value = [];
    matieresPremieres.value = [];
    marchandises.value = [];
    clients.value = [];

    await Promise.all([
        ensureReferentielsFormulaireLoaded(),
        ensureClientsLoaded(),
        axiosInstance.get('/categories/all', { params: { include_inactive: 1 } }).then((res) => {
            const data = Array.isArray(res.data) ? res.data : [];
            categoriesFiltrees.value = data.filter((categorie) => categorie && categorie.id);
        }),
        axiosInstance.get('/agences', { params: { per_page: 'all', tous_types: '1' } }).then((res) => {
            let data = [];
            if (res.data && Array.isArray(res.data)) {
                data = res.data;
            } else if (res.data && res.data.data && Array.isArray(res.data.data)) {
                data = res.data.data;
            }
            const agencesFiltrees = Array.isArray(data) ? data.filter((agence) => agence && agence.id) : [];
            entrepots.value = agencesFiltrees;
            agences.value = agencesFiltrees;
        }),
    ]).catch((error) => {
        console.error('Erreur lors du rafraîchissement des référentiels des entrées:', error);
    });
}

useDataRefresh(['entrees-stock', 'stock', 'articles', 'categories-articles', 'agences', 'clients', 'production', 'conditionnements'], async () => {
    await Promise.all([fetchEntrees(), rafraichirReferentielsEntreeStock()]);
});

onMounted(() => {
    // En mode "Créer", afficher directement le formulaire et différer la liste
    if (isCreateMode.value) {
        filtre.value.afficher_tous = false;
        ouvrirNouvelleEntree();
        planifierChargementListe();
    } else {
        fetchEntrees();
    }

    // Les catégories ne servent qu'aux filtres, masqués en mode Création
    if (!isCreateMode.value) {
        axiosInstance
            .get('/categories/all', { params: { include_inactive: 1 } })
            .then((res) => {
                const data = Array.isArray(res.data) ? res.data : [];
                categoriesFiltrees.value = data.filter((categorie) => categorie && categorie.id);
            })
            .catch((err) => {
                console.error('Erreur lors du chargement des catégories:', err);
                categoriesFiltrees.value = [];
            });
    }

    // Charger les agences/entrepôts (TOUS les types: agence, entrepot, depot_principale)
    axiosInstance
        .get('/agences', {
            params: {
                per_page: 'all',
                tous_types: '1',
            },
        })
        .then((res) => {
            // Gérer à la fois les réponses paginées et les tableaux simples
            let data = [];
            if (res.data && Array.isArray(res.data)) {
                data = res.data;
            } else if (res.data && res.data.data && Array.isArray(res.data.data)) {
                // Si c'est une réponse paginée
                data = res.data.data;
            }
            // Récupérer toutes les agences sans pagination
            const agencesFiltrees = Array.isArray(data) ? data.filter((agence) => agence && agence.id) : [];
            entrepots.value = agencesFiltrees;
            agences.value = agencesFiltrees;
        })
        .catch((err) => {
            console.error('Erreur lors du chargement des agences:', err);
            entrepots.value = [];
            agences.value = [];
        });

    // En mode Créer, les référentiels sont déjà demandés par l'ouverture du formulaire.
    if (!isCreateMode.value) {
        planifierPrefetchReferentielsFormulaire();
    }

    document.addEventListener('click', handleDocumentClick);
});

onUnmounted(() => {
    document.removeEventListener('click', handleDocumentClick);

    annulerPrefetchReferentielsFormulaire();
    annulerChargementListe();

    if (filtreFetchTimeout) {
        clearTimeout(filtreFetchTimeout);
        filtreFetchTimeout = null;
    }

    requeteEntreesId++;
});

// Fonction pour filtrer les clients dans les filtres
function filterClients() {
    const search = clientSearch.value.toLowerCase();
    if (!search) {
        filteredClients.value = clients.value.slice(0, 10); // Limiter à 10 résultats par défaut
    } else {
        filteredClients.value = clients.value
            .filter((client) => {
                const nom = (client.nom || '').toLowerCase();
                const code = (client.code || '').toLowerCase();
                return nom.includes(search) || code.includes(search);
            })
            .slice(0, 10); // Limiter à 10 résultats
    }
}

// Fonction pour sélectionner un client dans les filtres
function selectClient(client) {
    filtre.value.client = client.id;
    clientSearch.value = '';
    showClientDropdown.value = false;
}

// Fonction pour effacer le client sélectionné dans les filtres
function clearClient() {
    filtre.value.client = '';
    clientSearch.value = '';
    showClientDropdown.value = false;
}

// Fonction pour obtenir le nom du client
function getClientName(clientId) {
    const client = clients.value.find((c) => c.id === Number(clientId));
    return client ? `${client.nom} - ${client.code}` : 'Client inconnu';
}

// Note: Les productions ne sont plus utilisées pour l'approvisionnement

// Note: Les fonctions de production ne sont plus utilisées

// Fonction pour générer automatiquement le numéro de bon d'entrée selon le nouveau format
// Format: Type document(2) + ID ville(2) + ID agence(2) + Année(2) + Mois(2) + Jour(2) + Minute(2) + Seconde(2) + Heure(2) = 18 caractères
function genererNumeroEntree(typeDocument = 'BE') {
    const aujourdhui = new Date();

    // Type de document (2 caractères)
    const typeDoc = String(typeDocument).padStart(2, '0').substring(0, 2);

    // ID ville (2 caractères) - sera récupéré depuis l'API
    const idVille = '01'; // Valeur par défaut, sera remplacée par l'API

    // ID agence (2 caractères) - sera récupéré depuis l'API
    const idAgence = '01'; // Valeur par défaut, sera remplacée par l'API

    // Année (2 derniers chiffres)
    const annee = String(aujourdhui.getFullYear()).slice(-2);

    // Mois, jour, minute, seconde, heure
    const mois = String(aujourdhui.getMonth() + 1).padStart(2, '0');
    const jour = String(aujourdhui.getDate()).padStart(2, '0');
    const minute = String(aujourdhui.getMinutes()).padStart(2, '0');
    const seconde = String(aujourdhui.getSeconds()).padStart(2, '0');
    const heure = String(aujourdhui.getHours()).padStart(2, '0');

    // Construire le numéro selon le nouveau format (18 caractères)
    return typeDoc + idVille + idAgence + annee + mois + jour + minute + seconde + heure;
}

// Fonction pour gérer le changement de motif
function onMotifChange() {
    // Mettre à jour le type de document selon le motif
    const motifToTypeDocument = {
        'Achat Fournisseur': 'BE', // Bon d'Entrée
        Approvisionnement: 'AP', // Approvisionnement
        'Transfert Interne': 'BT', // Bon de Transfert
        'Retour Fournisseur': 'RF', // Retour fournisseur
        Production: 'BP', // Bon de production
        'Stock Initial': 'SI', // Stock initial
        'Don reçu': 'BD', // Bon de don
        "Correction d'Inventaire": 'BC', // Bon de Correction
        // Compat anciens motifs
        'Retour Client': 'BR',
        'Retour de Marchandise': 'BR',
        'Erreur de Comptage': 'BC',
        Autre: 'BE', // Bon d'Entrée par défaut
    };

    form.value.type_document = motifToTypeDocument[form.value.motif] || 'BE';

    // Règle métier: seul le transfert interne demande origine + destination.
    form.value.typeDestination = 'entrepot';
    if (form.value.motif !== 'Transfert Interne') {
        form.value.agence_origine = '';
        selectedAgenceOrigine.value = null;
        agenceOrigineSearch.value = '';
    }

    // Générer un nouveau numéro via l'API avec le type de document approprié
    axios
        .get('/entrees-stock/generer-numero', {
            params: {
                type_document: form.value.type_document,
            },
        })
        .then((res) => {
            form.value.numero = res.data.numero;
            if (res.data.details) {
            }
        })
        .catch((err) => {
            console.error('Erreur lors de la génération du numéro:', err);

            // Vérifier si c'est une erreur d'authentification
            if (err.response && err.response.status === 401) {
                console.warn("Erreur d'authentification détectée. Génération locale du numéro.");
            }

            // Fallback avec génération locale
            form.value.numero = genererNumeroEntree(form.value.type_document);
        });

    // Réinitialiser les champs spécifiques au motif
    resetMotifSpecificFields();
}

// Fonction pour réinitialiser les champs spécifiques au motif
function resetMotifSpecificFields() {
    // Réinitialiser le type de destination
    form.value.typeDestination = 'entrepot';
    form.value.entrepot_id = '';

    // Réinitialiser les champs spécifiques
    // form.value.type_approvisionnement = ''; // Désactivé - affichage direct
    form.value.agence_origine = '';
    form.value.agence_destination = '';
    form.value.responsable_approvisionnement = '';
    form.value.responsable_transfert = '';
    form.value.date_transfert = '';
    // Champs obsolètes supprimés - remplacés par agence_origine et agence_destination
    form.value.numero_facture = '';
    form.value.date_facture = '';
    form.value.quantite_retournee = '';
    form.value.prix_unitaire_retour = 0;
    form.value.motif_retour = '';
    form.value.client = '';
    form.value.numero_facture_client = '';
    form.value.date_facture_client = '';
    form.value.etat_produit = '';
    form.value.remise_stock_possible = '';
    form.value.type_correction = '';
    form.value.stock_theorique = '';
    form.value.stock_physique = '';
    form.value.responsable_inventaire = '';
    form.value.date_inventaire = '';
    form.value.detail_motif = '';
    form.value.type_entree = '';
    form.value.source_autre = '';
    agenceOrigineSearch.value = '';
    selectedAgenceOrigine.value = null;
    agenceDestinationSearch.value = '';
    selectedAgenceDestination.value = null;
    // Note: production_id n'est plus utilisé

    // Note: Les productions ne sont plus utilisées
}

// Fonction pour obtenir les agences par type
function getAgencesParType(typeAgence) {
    return entrepotsFiltres.value.filter((agence) => agence.type_agence === typeAgence);
}

// Fonction pour obtenir le label de répartition selon le motif
function getRepartitionLabel() {
    if (form.value.motif === 'Achat Fournisseur') {
        return 'dépôts';
    }
    return 'agences';
}

// Fonction pour obtenir le label d'option selon le motif
function getRepartitionOptionLabel() {
    if (form.value.motif === 'Achat Fournisseur') {
        return 'Choisir un dépôt';
    }
    return 'Choisir une agence';
}

// Fonction pour obtenir les options de répartition selon le motif
function getRepartitionOptions() {
    // Retourner tous les types d'agences
    return entrepotsFiltres.value.filter((agence) => ['agence', 'depot_principale', 'entrepot'].includes(agence.type_agence));
}

// Fonction pour obtenir le texte de l'option de répartition
function getRepartitionOptionText() {
    if (form.value.motif === 'Achat Fournisseur') {
        return 'Répartition par dépôts';
    }
    return 'Répartition par agences';
}

// Fonction pour obtenir le label d'origine selon le motif
function getOrigineLabel() {
    if (form.value.motif === 'Transfert Interne') {
        return "Agence d'origine";
    }
    return 'Origine';
}

// Fonction pour obtenir le label de destination selon le motif
function getDestinationLabel() {
    if (form.value.motif === 'Transfert Interne') {
        return 'Agence de destination';
    }
    return 'Agence / Entrepôt de réception';
}

// Fonction pour obtenir le label d'option d'origine
function getOrigineOptionLabel() {
    if (form.value.motif === 'Transfert Interne') {
        return "Choisir l'agence d'origine";
    }
    return "Choisir l'origine";
}

// Fonction pour obtenir le label d'option de destination
function getDestinationOptionLabel() {
    if (form.value.motif === 'Transfert Interne') {
        return "Choisir l'agence de destination";
    }
    return "Choisir l'agence de réception";
}

// Fonction pour obtenir les options d'origine selon le motif
function getOrigineOptions() {
    return entrepotsFiltres.value.filter((agence) => ['agence', 'depot_principale', 'entrepot'].includes(agence.type_agence));
}

// Fonction pour obtenir les options de destination selon le motif
function getDestinationOptions() {
    return entrepotsFiltres.value.filter((agence) => ['agence', 'depot_principale', 'entrepot'].includes(agence.type_agence));
}

// Fonction pour obtenir le message de stock selon le motif
function getStockMessage() {
    if (form.value.motif === 'Transfert Interne') {
        return 'Sélectionnez une agence source pour voir le stock disponible';
    } else if (form.value.motif === 'Approvisionnement') {
        return "Sélectionnez un dépôt d'origine pour voir le stock disponible";
    } else if (form.value.motif === 'Achat Fournisseur') {
        return 'Sélectionnez un dépôt de destination pour voir le stock spécifique';
    }
    return 'Sélectionnez une agence de destination pour voir le stock spécifique';
}

// Fonction obsolète supprimée - remplacée par l'affichage direct des champs

// Fonctions obsolètes supprimées - remplacées par les nouvelles fonctions unifiées

// Fonction pour filtrer les articles avec ordre de priorité
function filterArticles() {
    const searchTerm = articleSearch.value.toLowerCase();

    // Pour Approvisionnement avec dépôt d'origine : utiliser articlesDepot (articles avec stock)
    // Sinon utiliser tous les articles
    const articlesValides =
        form.value.motif === 'Approvisionnement' && form.value.agence_origine && articlesDepot.value.length > 0
            ? articlesDepot.value
            : articlesFiltres.value;

    if (searchTerm.length === 0) {
        // Si pas de recherche, ne rien afficher
        filteredArticles.value = [];
        return;
    }

    // Filtrer les articles dès le premier caractère
    const filtered = articlesValides.filter(
        (article) =>
            article.nom &&
            (article.nom.toLowerCase().includes(searchTerm) ||
                (article.categorie?.libelle || '').toLowerCase().includes(searchTerm) ||
                (article.code || '').toLowerCase().includes(searchTerm)),
    );

    // Trier par priorité orthographique
    filtered.sort((a, b) => {
        const aName = a.nom.toLowerCase();
        const bName = b.nom.toLowerCase();

        // Priorité 1: Commence par le terme recherché
        const aStartsWith = aName.startsWith(searchTerm);
        const bStartsWith = bName.startsWith(searchTerm);

        if (aStartsWith && !bStartsWith) return -1;
        if (!aStartsWith && bStartsWith) return 1;

        // Priorité 2: Contient le terme recherché
        const aContains = aName.includes(searchTerm);
        const bContains = bName.includes(searchTerm);

        if (aContains && !bContains) return -1;
        if (!aContains && bContains) return 1;

        // Priorité 3: Ordre alphabétique
        return aName.localeCompare(bName);
    });

    filteredArticles.value = filtered.slice(0, 20); // Limiter à 20 résultats
}

// Fonction pour sélectionner un article
function selectArticle(article) {
    if (!article || !article.id) {
        console.error('Article invalide sélectionné:', article);
        return;
    }

    // Debug
    // Debug
    // Debug
    // Debug
    selectedArticle.value = article;
    form.value.article_id = article.id;
    form.value.categorie = article.categorie?.libelle || '';
    form.value.unite = article.unite || '';
    // Afficher automatiquement le prix de vente de l'article
    form.value.prix_unitaire = article.prix_vente_ht || 0;
    // Debug
    articleSearch.value = article.nom;
    showArticleDropdown.value = false;
}

// Fonction pour gérer la fermeture du dropdown
function handleBlur() {
    // Délai pour permettre le clic sur une option du dropdown
    setTimeout(() => {
        showArticleDropdown.value = false;
    }, 150);
}

// Fonctions pour gérer les articles multiples
function addArticle() {
    // S'assurer que form.value.articles existe et est un tableau
    if (!form.value.articles) {
        form.value.articles = [];
    }

    form.value.articles.push({
        nom: '',
        article_id: '',
        article_uuid: null,
        categorie: '',
        quantite: 1,
        type_saisie: 'piece',
        multiplicateur: 1,
        conditionnement_multiplicateur: 1,
        conditionnement: '',
        conditionnement_libelle: '',
        unite: '',
        prix_unitaire: 0,
        date_peremption: '',
        stock_actuel: undefined,
        stock_origine: null,
        stock_destination: null,
        suggestions: [],
    });
}

function removeArticle(index) {
    form.value.articles.splice(index, 1);
}

function chercherArticles(query, ligne) {
    if (!query) {
        ligne.suggestions = [];
        return;
    }

    const articlesArray = articles.value || [];
    ligne.suggestions = articlesArray.filter((article) => article && article.nom && article.nom.toLowerCase().includes(query.toLowerCase()));
}

function masquerSuggestions(ligne) {
    setTimeout(() => {
        ligne.suggestions = [];
    }, 200);
}

function choisirArticle(index, article) {
    if (!article || !article.id) {
        console.error('Article invalide sélectionné:', article);
        return;
    }

    const ligne = form.value.articles[index];
    ligne.article_id = article.id;
    ligne.nom = article.nom;
    ligne.categorie = article.categorie?.libelle || '';
    const conditionnement = conditionnementArticle(article);
    ligne.conditionnement = conditionnement.conditionnement;
    ligne.conditionnement_libelle = conditionnement.libelle;
    ligne.conditionnement_multiplicateur = conditionnement.multiplicateur;
    ligne.sous_conditionnement = conditionnement.sousConditionnement?.conditionnement || '';
    ligne.sous_conditionnement_libelle = conditionnement.sousConditionnement?.libelle || '';
    ligne.sous_conditionnement_multiplicateur = conditionnement.sousConditionnement?.multiplicateur || 1;
    ligne.type_saisie = conditionnement.multiplicateur > 1 ? 'pack' : 'piece';
    changerTypeSaisie(ligne);
    ligne.prix_unitaire = article.prix_vente_ht || 0;
    ligne.stock_actuel = article.stock_actuel;
    ligne.suggestions = [];
    ligne.stock_origine = null;
    ligne.stock_destination = null;

    // Charger les stocks par agence d'origine et de destination
    chargerStocksParAgencePourArticle(index);
}

function uniteSaisie(ligne) {
    if (ligne.type_saisie === 'pack') return ligne.conditionnement || ligne.conditionnement_libelle || 'Pack';
    if (ligne.type_saisie === 'sous_pack') return ligne.sous_conditionnement_libelle || ligne.sous_conditionnement || 'Sous-pack';
    return ligne.sous_conditionnement_libelle || ligne.sous_conditionnement || ligne.unite || ligne.conditionnement_libelle || 'unité';
}

function conditionnementSuggestion(article) {
    const conditionnement = conditionnementArticle(article);

    return conditionnement.multiplicateur > 1
        ? `${conditionnement.conditionnement} × ${conditionnement.multiplicateur} ${conditionnement.libelle}`
        : conditionnement.conditionnement;
}

function decomposerStockLigne(ligne, stock) {
    const total = Number(stock || 0);
    const condMult = Math.max(1, Number(ligne.conditionnement_multiplicateur || 1));
    const sousMult = Math.max(1, Number(ligne.sous_conditionnement_multiplicateur || 1));
    const hasSous = Boolean(ligne.sous_conditionnement) && sousMult > 1 && sousMult < condMult;
    const packs = Math.floor(total / condMult);
    let reste = total % condMult;
    let sousPacks = 0;
    if (hasSous) {
        sousPacks = Math.floor(reste / sousMult);
        reste = reste % sousMult;
    }
    return {
        packs,
        sousPacks,
        reste,
        hasSous,
        condLabel: ligne.conditionnement || 'Pack',
        sousLabel: ligne.sous_conditionnement_libelle || ligne.sous_conditionnement || '',
        baseLabel: ligne.sous_conditionnement_libelle || ligne.sous_conditionnement || 'unité(s)',
    };
}

function changerTypeSaisie(ligne) {
    const ancienMultiplicateur = Number(ligne.multiplicateur || 1);
    const ancienPrix = Number(ligne.prix_unitaire || 0);

    let nouveauMultiplicateur = 1;
    if (ligne.type_saisie === 'pack') {
        nouveauMultiplicateur = Number(ligne.conditionnement_multiplicateur) || 1;
        ligne.unite = ligne.conditionnement || '';
    } else if (ligne.type_saisie === 'sous_pack') {
        nouveauMultiplicateur = Number(ligne.sous_conditionnement_multiplicateur) || 1;
        ligne.unite = ligne.sous_conditionnement || '';
    } else {
        nouveauMultiplicateur = 1;
        ligne.unite = ligne.conditionnement_libelle || 'Pièce';
    }

    // Le prix unitaire suit le conditionnement sélectionné (prix par palette/carton/pièce).
    if (ancienMultiplicateur > 0 && nouveauMultiplicateur > 0 && ancienPrix > 0 && ancienMultiplicateur !== nouveauMultiplicateur) {
        const prixBase = ancienPrix / ancienMultiplicateur;
        ligne.prix_unitaire = Number((prixBase * nouveauMultiplicateur).toFixed(4));
    }

    ligne.multiplicateur = nouveauMultiplicateur;
}

// Fonction pour effacer l'article sélectionné
function clearSelectedArticle() {
    selectedArticle.value = null;
    form.value.article_id = '';
    form.value.categorie = '';
    form.value.unite = '';
    form.value.prix_unitaire = 0;
    articleSearch.value = '';
    showArticleDropdown.value = false;
}

// ========== FONCTIONS POUR L'AUTOCOMPLÉTION DES AGENCES ==========

// Fonction pour filtrer les agences d'origine
function filterAgencesOrigine() {
    const searchTerm = agenceOrigineSearch.value.toLowerCase().trim();
    const agences = getOrigineOptions();

    if (searchTerm.length === 0) {
        filteredAgencesOrigine.value = agences.slice(0, 20);
        return;
    }

    const filtered = agences.filter(
        (agence) =>
            agence.libelle.toLowerCase().includes(searchTerm) ||
            (agence.identifiant && agence.identifiant.toLowerCase().includes(searchTerm)) ||
            (agence.code && agence.code.toLowerCase().includes(searchTerm)),
    );

    // Trier par pertinence
    filtered.sort((a, b) => {
        const aLabel = a.libelle.toLowerCase();
        const bLabel = b.libelle.toLowerCase();

        // Priorité 1: Commence par le terme recherché
        const aStartsWith = aLabel.startsWith(searchTerm);
        const bStartsWith = bLabel.startsWith(searchTerm);

        if (aStartsWith && !bStartsWith) return -1;
        if (!aStartsWith && bStartsWith) return 1;

        // Priorité 2: Ordre alphabétique
        return aLabel.localeCompare(bLabel);
    });

    filteredAgencesOrigine.value = filtered.slice(0, 20); // Limiter à 20 résultats
}

// Fonction pour sélectionner une agence d'origine
function selectAgenceOrigine(agence) {
    selectedAgenceOrigine.value = agence;
    form.value.agence_origine = agence.id;
    agenceOrigineSearch.value = agence.libelle;
    showAgenceOrigineDropdown.value = false;

    // Recharger les stocks pour tous les articles sélectionnés
    if (form.value.articles && Array.isArray(form.value.articles)) {
        form.value.articles.forEach((ligne, index) => {
            if (ligne.article_id) {
                chargerStocksParAgencePourArticle(index);
            }
        });
    }
}

// Fonction pour effacer la sélection d'agence d'origine
function clearAgenceOrigine() {
    selectedAgenceOrigine.value = null;
    form.value.agence_origine = '';
    agenceOrigineSearch.value = '';
    showAgenceOrigineDropdown.value = false;
}

// Fonction pour gérer le blur de l'agence d'origine
function handleBlurAgenceOrigine() {
    setTimeout(() => {
        showAgenceOrigineDropdown.value = false;
    }, 150);
}

// Fonction pour filtrer les agences de destination
function filterAgencesDestination() {
    const searchTerm = agenceDestinationSearch.value.toLowerCase().trim();
    const agences = getDestinationOptions();

    if (searchTerm.length === 0) {
        filteredAgencesDestination.value = agences.slice(0, 20);
        return;
    }

    const filtered = agences.filter(
        (agence) =>
            agence.libelle.toLowerCase().includes(searchTerm) ||
            (agence.identifiant && agence.identifiant.toLowerCase().includes(searchTerm)) ||
            (agence.code && agence.code.toLowerCase().includes(searchTerm)),
    );

    // Trier par pertinence
    filtered.sort((a, b) => {
        const aLabel = a.libelle.toLowerCase();
        const bLabel = b.libelle.toLowerCase();

        // Priorité 1: Commence par le terme recherché
        const aStartsWith = aLabel.startsWith(searchTerm);
        const bStartsWith = bLabel.startsWith(searchTerm);

        if (aStartsWith && !bStartsWith) return -1;
        if (!aStartsWith && bStartsWith) return 1;

        // Priorité 2: Ordre alphabétique
        return aLabel.localeCompare(bLabel);
    });

    filteredAgencesDestination.value = filtered.slice(0, 20); // Limiter à 20 résultats
}

// Fonction pour sélectionner une agence de destination
function selectAgenceDestination(agence) {
    selectedAgenceDestination.value = agence;
    if (form.value.motif === 'Approvisionnement' || form.value.motif === 'Transfert Interne') {
        form.value.agence_destination = agence.id;
    } else {
        form.value.entrepot_id = agence.id;
    }
    agenceDestinationSearch.value = agence.libelle;
    showAgenceDestinationDropdown.value = false;

    // Recharger les stocks pour tous les articles sélectionnés
    if (form.value.articles && Array.isArray(form.value.articles)) {
        form.value.articles.forEach((ligne, index) => {
            if (ligne.article_id) {
                chargerStocksParAgencePourArticle(index);
            }
        });
    }
}

// Fonction pour effacer la sélection d'agence de destination
function clearAgenceDestination() {
    selectedAgenceDestination.value = null;
    if (form.value.motif === 'Approvisionnement' || form.value.motif === 'Transfert Interne') {
        form.value.agence_destination = '';
    } else {
        form.value.entrepot_id = '';
    }
    agenceDestinationSearch.value = '';
    showAgenceDestinationDropdown.value = false;
}

// Fonction pour gérer le blur de l'agence de destination
function handleBlurAgenceDestination() {
    setTimeout(() => {
        showAgenceDestinationDropdown.value = false;
    }, 150);
}

// ========== FIN FONCTIONS AUTOCOMPLÉTION AGENCES ==========

// Watch pour synchroniser avec l'ancien système
watch(
    () => form.value.article_id,
    (val) => {
        const articlesValides = articlesFiltres.value;
        const selected = articlesValides.find((a) => a.id === val);
        if (selected) {
            form.value.categorie = selected.categorie?.libelle || '';
            form.value.unite = selected.unite || '';

            // Pour les corrections d'inventaire, remplir automatiquement le stock théorique
            if (form.value.motif === "Correction d'Inventaire") {
                // Le stock théorique doit toujours être le stock de la table articles
                form.value.stock_theorique = selected.stock_actuel || 0;
            }
        } else {
            form.value.categorie = '';
            form.value.unite = '';
        }
    },
);

// Watch pour réinitialiser les données quand le motif change
watch(
    () => form.value.motif,
    () => {
        // Note: Les variables de production ne sont plus utilisées
        // selectedProduction, productionSearch, filteredProductions ont été supprimées
        // car le système de production n'est plus utilisé pour les entrées en stock
    },
);

// Watch pour réinitialiser articlesDepot quand le motif change
watch(
    () => form.value.motif,
    (newMotif) => {
        // Si le motif n'est plus Approvisionnement, vider articlesDepot
        if (newMotif !== 'Approvisionnement') {
            articlesDepot.value = [];
        }
        // Si on passe à Approvisionnement et qu'un dépôt est déjà sélectionné, charger les articles
        else if (form.value.agence_origine) {
            chargerArticlesDepot(form.value.agence_origine);
        }
    },
);

// Watch pour charger les articles du dépôt d'origine pour Approvisionnement
watch(
    () => form.value.agence_origine,
    (agenceOrigineId) => {
        if (form.value.motif === 'Approvisionnement' && agenceOrigineId) {
            chargerArticlesDepot(agenceOrigineId);
        } else {
            articlesDepot.value = [];
        }
    },
);

// Watch pour charger le stock par agence quand l'article ou l'agence change
watch(
    [() => form.value.article_id, () => form.value.agence_destination, () => form.value.agence_origine, () => form.value.entrepot_id],
    ([articleId, agenceDestinationId, agenceOrigineId, entrepotId]) => {
        // Pour Approvisionnement : utiliser agence_origine (dépôt d'origine)
        if (form.value.motif === 'Approvisionnement' && articleId && agenceOrigineId) {
            chargerStockParAgence(articleId, agenceOrigineId);
        }
        // Pour Transfert Interne : utiliser agence_origine (source)
        else if (form.value.motif === 'Transfert Interne' && articleId && agenceOrigineId) {
            chargerStockParAgence(articleId, agenceOrigineId);
        }
        // Pour les autres motifs avec entrepôt unique : utiliser entrepot_id
        else if (form.value.motif !== 'Approvisionnement' && form.value.typeDestination === 'entrepot' && articleId && entrepotId) {
            chargerStockParAgence(articleId, entrepotId);
        }
        // Pour les autres motifs avec agence de destination sélectionnée
        else if (articleId && agenceDestinationId) {
            chargerStockParAgence(articleId, agenceDestinationId);
        }

        // Recharger les stocks pour tous les articles sélectionnés
        if (form.value.articles && Array.isArray(form.value.articles)) {
            form.value.articles.forEach((ligne, index) => {
                if (ligne.article_id) {
                    chargerStocksParAgencePourArticle(index);
                }
            });
        }
    },
);

// Watch pour ajuster les répartitions quand la quantité totale change
watch(
    () => form.value.quantite,
    (newQuantite) => {
        if (form.value.typeDestination === 'agences' && form.value.repartitionAgences.length > 0) {
            // Si la nouvelle quantité est inférieure au total actuel, ajuster
            if (newQuantite < totalRepartition.value) {
                validerQuantitesRepartition();
            }
            calculerTotalRepartition();
        }
    },
);

// Watch pour recharger les stocks quand l'entrepôt de destination change
watch(
    () => form.value.entrepot_id,
    () => {
        // Recharger les stocks pour tous les articles sélectionnés
        if (form.value.articles && Array.isArray(form.value.articles)) {
            form.value.articles.forEach((ligne, index) => {
                if (ligne.article_id) {
                    chargerStocksParAgencePourArticle(index);
                }
            });
        }
    },
);

// Watch pour recharger les stocks quand le type de destination change
watch(
    () => form.value.typeDestination,
    () => {
        // Recharger les stocks pour tous les articles sélectionnés
        if (form.value.articles && Array.isArray(form.value.articles)) {
            form.value.articles.forEach((ligne, index) => {
                if (ligne.article_id) {
                    chargerStocksParAgencePourArticle(index);
                }
            });
        }
    },
);

// Fonction pour valider la quantité en temps réel
function validateQuantite() {
    // Vérifier que la quantité n'est pas vide
    if (!form.value.quantite || form.value.quantite === '') {
        return;
    }

    // Pour Approvisionnement et Transfert Interne : valider selon le stock du dépôt d'origine
    if ((form.value.motif === 'Approvisionnement' || form.value.motif === 'Transfert Interne') && selectedArticle.value) {
        const stockDisponible = stockParAgence.value || 0;

        if (form.value.quantite > stockDisponible) {
            // Bloquer la saisie en remettant la valeur maximale autorisée
            form.value.quantite = stockDisponible;
            // Afficher un message d'alerte
            notifierErreur(
                `⚠️ La quantité ne peut pas dépasser le stock disponible dans le dépôt d'origine (${stockDisponible} ${selectedArticle.value.unite})`,
            );
        }
    }
}

function construireParametresEntrees() {
    const params = {
        page: pageCourante.value,
        per_page: parPage.value,
        sort_by: sortField.value,
        sort_direction: sortOrder.value,
    };

    if (isActionMode.value) {
        params.action_mode = 1;
    }

    if (isCreateMode.value && !filtre.value.afficher_tous && !filtre.value.dateDebut && !filtre.value.dateFin) {
        params.created_today = 1;
    }

    const correspondance = {
        recherche: 'recherche',
        statut: 'statut',
        entrepot: 'entrepot_id',
        motif: 'motif',
        article: 'article_id',
        categorie: 'categorie_id',
        dateDebut: 'date_debut',
        dateFin: 'date_fin',
        qteMin: 'qte_min',
        qteMax: 'qte_max',
        prixMin: 'prix_min',
        prixMax: 'prix_max',
        totalMin: 'total_min',
        totalMax: 'total_max',
        client: 'client',
    };

    Object.entries(correspondance).forEach(([champ, parametre]) => {
        const valeur = filtre.value[champ];

        if (valeur !== '' && valeur !== null && valeur !== undefined && valeur !== false) {
            params[parametre] = valeur;
        }
    });

    return params;
}

function fetchEntrees() {
    const requeteId = ++requeteEntreesId;

    axiosInstance
        .get('/entrees-stock', { params: construireParametresEntrees() })
        .then((res) => {
            if (requeteId !== requeteEntreesId) {
                return;
            }

            const payload = res.data || {};
            const donnees = Array.isArray(payload) ? payload : payload.data;

            entrees.value = Array.isArray(donnees) ? donnees : [];
            meta.value = payload.meta || {
                current_page: 1,
                last_page: 1,
                per_page: parPage.value,
                from: entrees.value.length > 0 ? 1 : 0,
                to: entrees.value.length,
                total: entrees.value.length,
            };
            serverStats.value = payload.stats || {
                total: entrees.value.length,
                total_lignes: entrees.value.reduce((total, entree) => total + (entree.lignes?.length || 0), 0),
                quantite_totale: entrees.value.reduce(
                    (total, entree) => total + (entree.lignes?.reduce((somme, ligne) => somme + (Number(ligne.quantite) || 0), 0) || 0),
                    0,
                ),
                articles_uniques: new Set(entrees.value.flatMap((entree) => entree.lignes?.map((ligne) => ligne.article_id) || [])).size,
                en_attente: entrees.value.filter((entree) => entree.statut === 'en_attente').length,
                validees: entrees.value.filter((entree) => entree.statut === 'validee').length,
                rejetees: entrees.value.filter((entree) => entree.statut === 'rejetee').length,
            };
        })
        .catch((error) => {
            if (requeteId !== requeteEntreesId) {
                return;
            }

            console.error('Erreur lors du chargement des entrées:', error);
            entrees.value = []; // S'assurer que entrees.value reste un tableau
            meta.value = { current_page: 1, last_page: 1, per_page: parPage.value, from: 0, to: 0, total: 0 };
            serverStats.value = {
                total: 0,
                total_lignes: 0,
                quantite_totale: 0,
                articles_uniques: 0,
                en_attente: 0,
                validees: 0,
                rejetees: 0,
            };
            if (window.$toast) {
                window.$toast.error('Erreur lors du chargement des entrées en stock');
            }
        });
}

function saveEntree() {
    // Validation : au moins un article
    if (!form.value.articles || form.value.articles.length === 0) {
        notifierErreur('Veuillez ajouter au moins un article');
        return;
    }

    // Validation de chaque article
    for (let i = 0; i < form.value.articles.length; i++) {
        const article = form.value.articles[i];
        if (!article.article_id) {
            notifierErreur(`Veuillez sélectionner l'article ${i + 1}`);
            return;
        }
        if (!article.quantite || article.quantite <= 0) {
            notifierErreur(`Veuillez saisir une quantité valide pour l'article ${i + 1}`);
            return;
        }
        if (article.type_saisie === 'pack' && !article.conditionnement) {
            notifierErreur(`Aucun conditionnement n'est défini pour l'article ${i + 1}`);
            return;
        }
    }

    // Validation des champs obligatoires selon le motif
    if (form.value.motif === 'Approvisionnement') {
        if (!form.value.type_approvisionnement) {
            notifierErreur("Veuillez sélectionner le type d'approvisionnement");
            return;
        }
        if (!form.value.agence_origine) {
            notifierErreur("Veuillez sélectionner l'origine");
            return;
        }
        if (!form.value.agence_destination) {
            notifierErreur('Veuillez sélectionner la destination');
            return;
        }
        if (!form.value.responsable_approvisionnement) {
            notifierErreur('Veuillez saisir le nom du responsable');
            return;
        }
    } else if (form.value.motif === 'Autre') {
        if (!form.value.detail_motif) {
            notifierErreur('Veuillez remplir le détail du motif pour le type "Autre"');
            return;
        }
    } else if (form.value.motif === 'Retour de Marchandise') {
        if (!form.value.motif_retour) {
            notifierErreur('Veuillez sélectionner le motif du retour de marchandise');
            return;
        }
        if (!form.value.etat_produit) {
            notifierErreur('Veuillez sélectionner l’état du produit');
            return;
        }
        if (!form.value.remise_stock_possible) {
            notifierErreur('Veuillez préciser si la remise en stock est possible');
            return;
        }
    } else if (form.value.motif === "Correction d'Inventaire") {
        if (!form.value.type_correction) {
            notifierErreur('Veuillez sélectionner le type de correction');
            return;
        }
        if (form.value.stock_physique === '' || form.value.stock_physique === null) {
            notifierErreur('Veuillez saisir le stock physique');
            return;
        }
        if (!form.value.responsable_inventaire) {
            notifierErreur('Veuillez saisir le responsable de l’inventaire');
            return;
        }
        if (!form.value.date_inventaire) {
            notifierErreur('Veuillez saisir la date de l’inventaire');
            return;
        }
    } else if (form.value.motif === 'Erreur de Comptage') {
        if (form.value.stock_theorique === '' || form.value.stock_theorique === null) {
            notifierErreur('Veuillez saisir le stock théorique');
            return;
        }
        if (form.value.stock_physique === '' || form.value.stock_physique === null) {
            notifierErreur('Veuillez saisir le stock physique');
            return;
        }
        if (!form.value.responsable_inventaire) {
            notifierErreur('Veuillez saisir le responsable du comptage');
            return;
        }
        if (!form.value.date_inventaire) {
            notifierErreur('Veuillez saisir la date du comptage');
            return;
        }
        if (!form.value.detail_motif) {
            notifierErreur('Veuillez préciser l’erreur de comptage');
            return;
        }
    }

    // Destination : agence où le stock sera entré (tous motifs)
    if (form.value.typeDestination === 'agences') {
        // Compatibilité anciens brouillons avec répartition
        if (form.value.repartitionAgences.length === 0) {
            notifierErreur('Veuillez ajouter au moins une agence pour la répartition');
            return;
        }
        for (let i = 0; i < form.value.repartitionAgences.length; i++) {
            const repartition = form.value.repartitionAgences[i];
            if (!repartition.agence_id) {
                notifierErreur(`Veuillez sélectionner une agence pour la répartition ${i + 1}`);
                return;
            }
            if (!repartition.quantite || repartition.quantite <= 0) {
                notifierErreur(`Veuillez saisir une quantité valide pour la répartition ${i + 1}`);
                return;
            }
        }
        if (totalRepartition.value !== form.value.quantite) {
            notifierErreur(
                `Le total de la répartition (${totalRepartition.value}) doit être exactement égal à la quantité totale (${form.value.quantite})`,
            );
            return;
        }
        for (let i = 0; i < form.value.repartitionAgences.length; i++) {
            const repartition = form.value.repartitionAgences[i];
            const maxQuantite = getMaxQuantitePourRepartition(i);
            if (repartition.quantite > maxQuantite) {
                notifierErreur(`La quantité pour la répartition ${i + 1} (${repartition.quantite}) dépasse la limite autorisée (${maxQuantite})`);
                return;
            }
        }
    } else {
        form.value.typeDestination = 'entrepot';
        if (!form.value.entrepot_id) {
            notifierErreur(
                form.value.motif === 'Transfert Interne'
                    ? "Veuillez sélectionner l'agence de destination."
                    : "Veuillez sélectionner l'agence où le stock sera entré.",
            );
            return;
        }
    }

    // Origine : uniquement pour Transfert interne
    if (form.value.motif === 'Transfert Interne' && !form.value.agence_origine) {
        notifierErreur("Veuillez sélectionner l'agence d'origine.");
        return;
    }
    if (
        form.value.motif === 'Transfert Interne' &&
        form.value.agence_origine &&
        form.value.entrepot_id &&
        String(form.value.agence_origine) === String(form.value.entrepot_id)
    ) {
        notifierErreur("L'agence d'origine et l'agence de destination doivent être différentes.");
        return;
    }

    // Validation de la quantité selon le motif - Pour Approvisionnement, vérifier le stock du dépôt d'origine
    if (selectedArticle.value && form.value.motif === 'Approvisionnement') {
        // Utiliser le stock du dépôt d'origine (stockParAgence)
        const stockDisponible = stockParAgence.value || 0;

        if (form.value.quantite > stockDisponible) {
            notifierErreur(
                `La quantité saisie (${form.value.quantite}) ne peut pas être supérieure au stock disponible dans le dépôt d'origine (${stockDisponible} ${selectedArticle.value.unite})`,
            );
            return;
        }
    }
    // Pour les autres motifs (Achat Fournisseur, Retour Client, Correction d'Inventaire) :
    // pas de limitation de quantité

    // Le récapitulatif est présenté dans une fenêtre de confirmation dédiée.
    showRecapModal.value = true;
}

function enregistrerEntree() {
    enregistrementEnCours.value = true;
    const estModification = Boolean(editedEntree.value);

    // Restructurer les données pour correspondre à la structure attendue par le backend
    const dataToSend = {
        numero: form.value.numero,
        date_entree: form.value.date,
        motif: form.value.motif,
        type_document: form.value.type_document,
        document_source: form.value.document_source,
        entrepot_id:
            form.value.motif === 'Approvisionnement'
                ? form.value.agence_destination
                : form.value.motif === 'Transfert Interne'
                  ? form.value.agence_destination
                  : form.value.typeDestination === 'entrepot'
                    ? form.value.entrepot_id
                    : form.value.repartitionAgences[0]?.agence_id || form.value.entrepot_id || entrepotsFiltres.value[0]?.id,
        agence_id: form.value.agence_id,
        agence_uuid: form.value.agence_uuid ?? null,
        commentaire: form.value.commentaire,
        // Type de destination
        type_destination: form.value.typeDestination,
        // Champs spécifiques selon le motif
        ...(form.value.motif === 'Approvisionnement' && {
            type_approvisionnement: form.value.type_approvisionnement,
            agence_origine: form.value.agence_origine,
            agence_destination: form.value.agence_destination,
            responsable_approvisionnement: form.value.responsable_approvisionnement,
        }),
        ...(form.value.motif === 'Transfert Interne' && {
            agence_origine: form.value.agence_origine,
            agence_destination: form.value.agence_destination,
            // Mapping vers les anciens champs pour compatibilité backend
            agence_source: form.value.agence_origine,
            responsable_transfert: form.value.responsable_transfert,
            date_transfert: form.value.date_transfert,
        }),
        ...(form.value.motif === 'Retour Client' && {
            numero_facture: form.value.numero_facture,
            date_facture: form.value.date_facture,
            quantite_retournee: form.value.quantite_retournee,
            prix_unitaire_retour: form.value.prix_unitaire_retour,
            motif_retour: form.value.motif_retour,
        }),
        ...(form.value.motif === 'Retour de Marchandise' && {
            client: form.value.client,
            numero_facture_client: form.value.numero_facture_client,
            date_facture_client: form.value.date_facture_client,
            motif_retour: form.value.motif_retour,
            etat_produit: form.value.etat_produit,
            remise_stock_possible: form.value.remise_stock_possible,
        }),
        ...(form.value.motif === "Correction d'Inventaire" && {
            type_correction: form.value.type_correction,
            stock_theorique: form.value.stock_theorique,
            stock_physique: form.value.stock_physique,
            responsable_inventaire: form.value.responsable_inventaire,
            date_inventaire: form.value.date_inventaire,
        }),
        ...(form.value.motif === 'Erreur de Comptage' && {
            stock_theorique: form.value.stock_theorique,
            stock_physique: form.value.stock_physique,
            responsable_inventaire: form.value.responsable_inventaire,
            date_inventaire: form.value.date_inventaire,
            detail_motif: form.value.detail_motif,
        }),
        ...(form.value.motif === 'Autre' && {
            detail_motif: form.value.detail_motif,
            type_entree: form.value.type_entree,
            source_autre: form.value.source_autre,
        }),
        // Répartition par agences
        ...(form.value.typeDestination === 'agences' && {
            repartition_agences: form.value.repartitionAgences,
        }),
        lignes: form.value.articles.flatMap((article) => {
            // Quantité saisie = dans le conditionnement choisi ; prix saisi = prix par unité choisie.
            // On stocke en base (pièces/unités de base) pour le stock, et le prix par unité de base.
            const estConditionne = article.type_saisie === 'pack' || article.type_saisie === 'sous_pack';
            const multiplicateur = estConditionne ? Number(article.multiplicateur) || 1 : 1;
            const quantiteSaisie = Number(article.quantite || 0);
            const quantiteEnPieces = quantiteSaisie * multiplicateur;
            const prixUnitaireSaisi = Number(article.prix_unitaire || 0);
            const prixAchatBase = multiplicateur > 0 ? prixUnitaireSaisi / multiplicateur : prixUnitaireSaisi;
            const libelleBase = article.sous_conditionnement_libelle || article.sous_conditionnement || 'Pièce';

            // Si c'est un entrepôt unique ou motifs spéciaux
            if (form.value.motif === 'Approvisionnement' || form.value.motif === 'Transfert Interne' || form.value.typeDestination === 'entrepot') {
                return [
                    {
                        article_id: article.article_id,
                        article_uuid: article.article_uuid ?? null,
                        categorie_id: null,
                        quantite: quantiteEnPieces,
                        unite: libelleBase,
                        type_saisie: article.type_saisie,
                        multiplicateur: estConditionne ? multiplicateur : 1,
                        conditionnement: article.conditionnement || null,
                        prix_achat: prixAchatBase,
                        date_peremption: article.date_peremption || null,
                        production_id: null,
                        entrepot_id:
                            form.value.motif === 'Approvisionnement'
                                ? form.value.agence_destination
                                : form.value.motif === 'Transfert Interne'
                                  ? form.value.agence_destination
                                  : form.value.entrepot_id,
                    },
                ];
            }
            // Si c'est une répartition par agences
            else if (form.value.typeDestination === 'agences') {
                return form.value.repartitionAgences.map((repartition) => ({
                    article_id: article.article_id,
                    article_uuid: article.article_uuid ?? null,
                    categorie_id: null,
                    quantite: Number(repartition.quantite || 0) * multiplicateur,
                    unite: libelleBase,
                    type_saisie: article.type_saisie,
                    multiplicateur: estConditionne ? multiplicateur : 1,
                    conditionnement: article.conditionnement || null,
                    prix_achat: prixAchatBase,
                    date_peremption: article.date_peremption || null,
                    entrepot_id: repartition.agence_id,
                    production_id: null,
                }));
            }
            return [];
        }),
    };

    // Debug pour voir les données envoyées

    const request = editedEntree.value
        ? axiosInstance.put(`/entrees-stock/${editedEntree.value.id}`, dataToSend)
        : axiosInstance.post('/entrees-stock', dataToSend);

    request
        .then(() => {
            fetchEntrees();
            closeForm();
            window.$toast?.success(estModification ? 'Entrée en stock modifiée avec succès.' : 'Entrée en stock enregistrée avec succès.');
        })
        .catch((e) => {
            console.error('Erreur lors de la sauvegarde:', e.response?.data || e.message);
            // Afficher les erreurs de validation si disponibles
            if (e.response?.data?.errors) {
                notifierErreur('Erreurs de validation: ' + JSON.stringify(e.response.data.errors));
            } else {
                window.$toast?.error("Impossible d'enregistrer l'entrée en stock.");
            }
        })
        .finally(() => {
            enregistrementEnCours.value = false;
        });
}

async function editEntree(entree) {
    await ensureReferentielsFormulaireLoaded();
    editedEntree.value = entree;
    showAdd.value = true;
    // Si l'entrée a des lignes, prendre la première ligne pour remplir le formulaire
    if (entree.lignes && entree.lignes.length > 0) {
        const ligne = entree.lignes[0];
        const article = articles.value.find((a) => a.id === ligne.article_id);

        // Debug pour voir les lignes

        // Déterminer le type de destination basé sur les lignes
        const entrepotIds = entree.lignes.map((l) => l.entrepot_id).filter((id) => id !== null && id !== undefined);
        const uniqueEntrepotIds = [...new Set(entrepotIds)];
        const hasMultipleEntrepots = uniqueEntrepotIds.length > 1;
        const typeDestination = hasMultipleEntrepots ? 'agences' : 'entrepot';

        // Préparer la répartition des agences si nécessaire
        let repartitionAgences = [];
        if (typeDestination === 'agences') {
            repartitionAgences = entree.lignes.map((l) => ({
                agence_id: l.entrepot_id,
                agence_uuid: null,
                quantite: l.quantite_saisie ?? l.quantite,
            }));
        }

        // Fonction helper pour convertir les dates au format yyyy-MM-dd
        const formatDateForInput = (dateString) => {
            if (!dateString) return '';
            // Si c'est déjà au format yyyy-MM-dd, retourner tel quel
            if (/^\d{4}-\d{2}-\d{2}$/.test(dateString)) return dateString;
            // Sinon, convertir depuis ISO format
            const date = new Date(dateString);
            if (isNaN(date.getTime())) return '';
            return date.toISOString().split('T')[0];
        };

        form.value = {
            numero: entree.numero,
            date: formatDateForInput(entree.date_entree),
            motif: entree.motif,
            type_document: entree.type_document || '',
            document_source: entree.document_source,
            entrepot_id: entree.entrepot_id,
            agence_id: entree.agence_id,
            agence_uuid: entree.agence_uuid ?? null,
            commentaire: entree.commentaire,
            typeDestination: typeDestination,
            repartitionAgences: repartitionAgences,
            article_id: ligne.article_id,
            article_uuid: ligne.article_uuid ?? null,
            categorie: article?.categorie?.libelle || '',
            quantite: typeDestination === 'agences' ? entree.lignes.reduce((sum, l) => sum + l.quantite, 0) : ligne.quantite,
            unite: ligne.unite,
            prix_unitaire: ligne.prix_achat || article?.prix_vente_ht || 0,
            date_peremption: formatDateForInput(ligne.date_peremption),
            // Champs spécifiques selon le motif
            type_approvisionnement: entree.type_approvisionnement || '',
            agence_origine: entree.agence_origine || '',
            agence_destination: entree.agence_destination || '',
            responsable_approvisionnement: entree.responsable_approvisionnement || '',
            // Champs spécifiques pour Transfert Interne
            responsable_transfert: entree.responsable_transfert || '',
            date_transfert: formatDateForInput(entree.date_transfert),
            // Champs obsolètes supprimés - remplacés par agence_origine et agence_destination
            numero_facture: entree.numero_facture || '',
            date_facture: formatDateForInput(entree.date_facture),
            quantite_retournee: entree.quantite_retournee || 0,
            prix_unitaire_retour: entree.prix_unitaire_retour || 0,
            motif_retour: entree.motif_retour || '',
            client: entree.client || '',
            numero_facture_client: entree.numero_facture_client || '',
            date_facture_client: formatDateForInput(entree.date_facture_client),
            etat_produit: entree.etat_produit || '',
            remise_stock_possible: entree.remise_stock_possible || '',
            type_correction: entree.type_correction || '',
            stock_theorique: entree.stock_theorique ?? '',
            stock_physique: entree.stock_physique ?? '',
            responsable_inventaire: entree.responsable_inventaire || '',
            date_inventaire: formatDateForInput(entree.date_inventaire),
            detail_motif: entree.detail_motif || '',
            type_entree: entree.type_entree || '',
            source_autre: entree.source_autre || '',
            production_id: entree.production_id || '',
        };

        // Initialiser form.value.articles avec les lignes de l'entrée
        form.value.articles = entree.lignes.map((ligneItem) => {
            const articleItem = articles.value.find((a) => a.id === ligneItem.article_id);
            const conditionnement = conditionnementArticle(articleItem);
            const sous = conditionnement.sousConditionnement;
            const sousMultiplicateur = Number(sous?.multiplicateur || 1);
            const baseLibelle =
                sous && Number.isFinite(sousMultiplicateur) && Math.round(sousMultiplicateur) === 1 ? sous.libelle || sous.conditionnement : '';
            const typeSaisie = ligneItem.type_saisie_effectif || ligneItem.type_saisie || 'piece';
            const multiplicateur = Number(ligneItem.multiplicateur_effectif || ligneItem.multiplicateur || 1);
            const prixBase = Number(ligneItem.prix_achat || 0);
            const prixUnitaire =
                (typeSaisie === 'pack' || typeSaisie === 'sous_pack') && multiplicateur > 0
                    ? prixBase * multiplicateur
                    : prixBase || articleItem?.prix_vente_ht || 0;
            const unite =
                typeSaisie === 'pack'
                    ? conditionnement.conditionnement
                    : typeSaisie === 'sous_pack'
                      ? sous?.libelle || sous?.conditionnement || conditionnement.libelle
                      : baseLibelle || ligneItem.unite || conditionnement.libelle || 'Pièce';
            return {
                nom: articleItem?.nom || '',
                article_id: ligneItem.article_id,
                article_uuid: ligneItem.article_uuid ?? null,
                categorie: articleItem?.categorie?.libelle || '',
                quantite: ligneItem.quantite_saisie ?? ligneItem.quantite,
                type_saisie: typeSaisie,
                multiplicateur,
                conditionnement: conditionnement.conditionnement || ligneItem.conditionnement,
                conditionnement_libelle: conditionnement.libelle || ligneItem.conditionnement,
                conditionnement_multiplicateur: conditionnement.multiplicateur,
                sous_conditionnement: sous?.conditionnement || '',
                sous_conditionnement_libelle: sous?.libelle || '',
                sous_conditionnement_multiplicateur: sous?.multiplicateur || 1,
                unite,
                prix_unitaire: prixUnitaire,
                date_peremption: formatDateForInput(ligneItem.date_peremption),
                stock_actuel: articleItem?.stock_actuel,
                stock_origine: null,
                stock_destination: null,
                suggestions: [],
            };
        });

        form.value.unite = form.value.articles[0]?.unite || '';

        const trouverAgence = (agenceId) => {
            if (!agenceId) return null;

            const agenceConnue = entrepotsFiltres.value.find((agence) => Number(agence.id) === Number(agenceId));
            if (agenceConnue) return agenceConnue;

            if (entree.entrepot && Number(entree.entrepot.id) === Number(agenceId)) {
                return entree.entrepot;
            }

            const ligneCorrespondante = entree.lignes.find((ligneItem) => Number(ligneItem.entrepot_id) === Number(agenceId));
            return ligneCorrespondante?.entrepot || null;
        };

        const agenceOrigine = trouverAgence(form.value.agence_origine);
        selectedAgenceOrigine.value = agenceOrigine || null;
        agenceOrigineSearch.value = agenceOrigine?.libelle || '';

        const utiliseDestinationSpecifique = form.value.motif === 'Approvisionnement' || form.value.motif === 'Transfert Interne';
        const destinationId = utiliseDestinationSpecifique
            ? form.value.agence_destination || form.value.entrepot_id
            : form.value.typeDestination === 'entrepot'
              ? form.value.entrepot_id
              : null;
        const agenceDestination = trouverAgence(destinationId);
        selectedAgenceDestination.value = agenceDestination || null;
        agenceDestinationSearch.value = agenceDestination?.libelle || '';

        // Mettre à jour la sélection d'article
        if (article) {
            selectedArticle.value = article;
            articleSearch.value = article.nom;
        }

        // Note: Les productions ne sont plus utilisées pour l'approvisionnement
    } else {
        // Fallback si pas de lignes
        form.value = { ...entree };
        // S'assurer que articles est un tableau
        if (!form.value.articles) {
            form.value.articles = [];
        }
    }
}

function notifierErreur(message) {
    if (window.$toast?.error) {
        window.$toast.error(message);
        return;
    }

    console.warn(message);
}

function demanderConfirmation({ titre, message, libelleConfirmer, action, ton = 'emerald' }) {
    confirmationAction.value = {
        titre,
        message,
        libelleConfirmer: libelleConfirmer || 'Confirmer',
        action,
        ton,
    };
}

function annulerConfirmation() {
    if (!confirmationEnCours.value) {
        confirmationAction.value = null;
    }
}

async function executerConfirmation() {
    if (!confirmationAction.value) {
        return;
    }

    confirmationEnCours.value = true;

    try {
        const succes = await confirmationAction.value.action();

        if (succes !== false) {
            confirmationAction.value = null;
        }
    } catch (error) {
        console.error('Erreur lors de la confirmation :', error);
    } finally {
        confirmationEnCours.value = false;
    }
}

function confirmDelete(id) {
    demanderConfirmation({
        titre: 'Supprimer cette entrée ?',
        message: 'Cette action est irréversible. L’entrée et ses lignes seront définitivement supprimées.',
        libelleConfirmer: 'Supprimer',
        ton: 'rose',
        action: async () => {
            try {
                await axiosInstance.delete(`/entrees-stock/${id}`);
                window.$toast?.success('Entrée supprimée avec succès');
                fetchEntrees();
                return true;
            } catch (error) {
                notifierErreur('Erreur lors de la suppression : ' + (error.response?.data?.error || error.message));
                return false;
            }
        },
    });
}

// Fonction pour obtenir le label du statut
function getStatutLabel(statut) {
    const labels = {
        en_attente: 'En attente',
        validee: 'Validée',
        rejetee: 'Rejetée',
    };
    return labels[statut] || statut;
}

// Fonction pour compter le nombre d'articles différents dans une entrée
function getNombreArticlesDifferents(lignes) {
    if (!lignes || lignes.length === 0) return 0;
    const articleIds = new Set(lignes.map((ligne) => ligne.article_id));
    return articleIds.size;
}

// Fonction pour regrouper les lignes par article et calculer les quantités totales
function getArticlesGroupes(lignes) {
    if (!lignes || lignes.length === 0) return [];

    const articlesMap = new Map();

    lignes.forEach((ligne) => {
        const articleId = ligne.article_id;
        const articleNom = ligne.article?.nom || 'Article sans nom';

        if (articlesMap.has(articleId)) {
            // Article déjà existant, on additionne la quantité
            articlesMap.get(articleId).quantite_totale += ligne.quantite;
        } else {
            // Nouvel article
            articlesMap.set(articleId, {
                article_id: articleId,
                article_uuid: null,
                nom: articleNom,
                quantite_totale: ligne.quantite,
            });
        }
    });

    return Array.from(articlesMap.values());
}

// Fonction pour obtenir le libellé d'une agence par son ID
function getAgenceLibelle(agenceId) {
    const agence = entrepotsFiltres.value.find((a) => a.id === agenceId);
    return agence ? agence.libelle : `Agence ${agenceId}`;
}

// Fonction pour formater une date
function formatDate(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleDateString('fr-FR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

// Fonction pour valider une entrée
function validerEntree(entree) {
    demanderConfirmation({
        titre: `Valider l’entrée ${entree?.numero || ''} ?`,
        message: 'Cette action mettra à jour le stock des articles concernés. Elle est définitive.',
        libelleConfirmer: 'Valider l’entrée',
        ton: 'emerald',
        action: async () => {
            try {
                await axiosInstance.post(`/entrees-stock/${entree.id}/valider`);
                window.$toast?.success('Entrée validée avec succès');
                fetchEntrees();
                return true;
            } catch (error) {
                notifierErreur('Erreur lors de la validation : ' + (error.response?.data?.error || error.message));
                return false;
            }
        },
    });
}

// Fonction pour ouvrir le modal de rejet
function rejeterEntree(entree) {
    entreeARejeter.value = entree;
    motifRejet.value = '';
    showRejetModal.value = true;
}

// Fonction pour confirmer le rejet
async function confirmerRejet() {
    if (!motifRejet.value.trim()) {
        notifierErreur('Veuillez indiquer un motif de rejet');
        return;
    }

    rejetEnCours.value = true;

    try {
        await axiosInstance.post(`/entrees-stock/${entreeARejeter.value.id}/rejeter`, {
            motif_rejet: motifRejet.value,
        });
        window.$toast?.success('Entrée rejetée avec succès');
        showRejetModal.value = false;
        entreeARejeter.value = null;
        motifRejet.value = '';
        fetchEntrees();
    } catch (error) {
        notifierErreur('Erreur lors du rejet : ' + (error.response?.data?.error || error.message));
    } finally {
        rejetEnCours.value = false;
    }
}

// Fonction pour afficher le motif de rejet
function showMotifRejet(entree) {
    entreeMotif.value = entree;
    showMotifModal.value = true;
}

const imprimerDetails = () => {
    if (!editedEntree.value || !editedEntree.value.id) {
        if (window.$toast) {
            window.$toast.error('Aucune entrée sélectionnée');
        }
        return;
    }

    // Ouvrir le PDF dans un nouvel onglet pour téléchargement
    const url = getDownloadUrl(`/entrees-stock/${editedEntree.value.id}/pdf`);
    window.open(url, '_blank');
};

const imprimerDetailsFromModal = (entree) => {
    const entreeToPrint = entree || selectedEntreeForDetails.value;
    if (!entreeToPrint || !entreeToPrint.id) {
        if (window.$toast) {
            window.$toast.error('Aucune entrée sélectionnée');
        }
        return;
    }

    // Ouvrir le PDF dans un nouvel onglet pour téléchargement
    const url = getDownloadUrl(`/entrees-stock/${entreeToPrint.id}/pdf`);
    window.open(url, '_blank');
};

function closeForm() {
    editedEntree.value = null;
    showAdd.value = false;
    showRecapModal.value = false;
    enregistrementEnCours.value = false;
    form.value = {
        numero: '',
        date: '',
        motif: '',
        type_document: '',
        document_source: '',
        entrepot_id: '',
        agence_id: '',
        agence_uuid: null,
        commentaire: '',
        article_id: '',
        article_uuid: null,
        categorie: '',
        quantite: '',
        unite: '',
        prix_unitaire: 0,
        date_peremption: '',
        // Type de destination
        typeDestination: '',
        // Champs spécifiques pour Approvisionnement
        type_approvisionnement: '',
        agence_origine: '',
        agence_destination: '',
        responsable_approvisionnement: '',
        // Champs spécifiques pour Transfert Interne
        responsable_transfert: '',
        date_transfert: '',
        // Champs obsolètes supprimés - remplacés par agence_origine et agence_destination
        // Champs spécifiques pour Retour Client
        numero_facture: '',
        date_facture: '',
        quantite_retournee: '',
        prix_unitaire_retour: 0,
        motif_retour: '',
        // Champs spécifiques pour Retour de Marchandise
        client: '',
        numero_facture_client: '',
        date_facture_client: '',
        etat_produit: '',
        remise_stock_possible: '',
        // Champs spécifiques pour Correction d'Inventaire / Erreur de Comptage
        type_correction: '',
        stock_theorique: '',
        stock_physique: '',
        responsable_inventaire: '',
        date_inventaire: '',
        // Champs spécifiques pour Autre
        detail_motif: '',
        type_entree: '',
        source_autre: '',
        // Répartition par agences
        repartitionAgences: [],
        // Champ pour l'approvisionnement
        production_id: '',
    };
    // Réinitialiser la recherche d'articles
    articleSearch.value = '';
    selectedArticle.value = null;
    filteredArticles.value = [];
    showArticleDropdown.value = false;
    // Réinitialiser la recherche d'agences
    agenceOrigineSearch.value = '';
    selectedAgenceOrigine.value = null;
    filteredAgencesOrigine.value = [];
    showAgenceOrigineDropdown.value = false;
    agenceDestinationSearch.value = '';
    selectedAgenceDestination.value = null;
    filteredAgencesDestination.value = [];
    showAgenceDestinationDropdown.value = false;
    // Note: Les productions ne sont plus utilisées
    // Réinitialiser le total de répartition
    totalRepartition.value = 0;
}

function construireFormulaireEntreeVide(numero) {
    return {
        numero,
        date: new Date().toISOString().split('T')[0],
        motif: '',
        type_document: 'BE',
        document_source: '',
        entrepot_id: '',
        agence_id: '',
        agence_uuid: null,
        commentaire: '',
        typeDestination: '',
        type_approvisionnement: 'depot_principal',
        agence_origine: '',
        agence_destination: '',
        responsable_approvisionnement: '',
        responsable_transfert: '',
        date_transfert: '',
        numero_facture: '',
        date_facture: '',
        quantite_retournee: '',
        prix_unitaire_retour: 0,
        motif_retour: '',
        client: '',
        numero_facture_client: '',
        date_facture_client: '',
        etat_produit: '',
        remise_stock_possible: '',
        type_correction: '',
        stock_theorique: '',
        stock_physique: '',
        responsable_inventaire: '',
        date_inventaire: '',
        detail_motif: '',
        type_entree: '',
        source_autre: '',
        repartitionAgences: [],
        articles: [],
    };
}

function reinitialiserEtatFormulaireEntree() {
    articlesDepot.value = [];
    selectedArticle.value = null;
    articleSearch.value = '';
    agenceOrigineSearch.value = '';
    selectedAgenceOrigine.value = null;
    filteredAgencesOrigine.value = [];
    showAgenceOrigineDropdown.value = false;
    agenceDestinationSearch.value = '';
    selectedAgenceDestination.value = null;
    filteredAgencesDestination.value = [];
    showAgenceDestinationDropdown.value = false;
    typeSaisie.value = 'piece';
    totalRepartition.value = 0;
}

// Fonction pour initialiser le formulaire avec les valeurs par défaut
function initForm() {
    // Afficher immédiatement le formulaire avec un numéro local
    form.value = construireFormulaireEntreeVide(genererNumeroEntree('BE'));
    addArticle();
    reinitialiserEtatFormulaireEntree();

    // Remplacer ensuite le numéro par celui généré côté serveur
    axios
        .get('/entrees-stock/generer-numero', {
            params: {
                type_document: 'BE',
            },
        })
        .then((res) => {
            if (!editedEntree.value && showAdd.value && res.data?.numero) {
                form.value.numero = res.data.numero;
            }
        })
        .catch((err) => {
            console.error('Erreur lors de la génération du numéro:', err);

            if (err.response && err.response.status === 401) {
                console.warn("Erreur d'authentification détectée. Le numéro local est conservé.");
                setTimeout(() => {
                    if (confirm('Votre session a expiré. Voulez-vous vous reconnecter ?')) {
                        redirectTo('/login');
                    }
                }, 3000);
            }
        });
}

// Fonction pour gérer le changement de type de destination
function onTypeDestinationChange() {
    if (form.value.typeDestination === 'agences') {
        form.value.entrepot_id = '';
        selectedAgenceDestination.value = null;
        agenceDestinationSearch.value = '';

        // Initialiser avec une première répartition
        if (form.value.repartitionAgences.length === 0) {
            ajouterRepartition();
        }
    } else {
        // Réinitialiser la répartition si on passe à entrepôt unique
        form.value.repartitionAgences = [];
        totalRepartition.value = 0;
    }

    // Recharger les stocks pour tous les articles sélectionnés
    if (form.value.articles && Array.isArray(form.value.articles)) {
        form.value.articles.forEach((ligne, index) => {
            if (ligne.article_id) {
                chargerStocksParAgencePourArticle(index);
            }
        });
    }
}

// Fonction pour ajouter une répartition d'agence
function ajouterRepartition() {
    form.value.repartitionAgences.push({
        agence_id: '',
        agence_uuid: null,
        quantite: '',
    });
}

// Fonction pour supprimer une répartition d'agence
function supprimerRepartition(index) {
    form.value.repartitionAgences.splice(index, 1);
    calculerTotalRepartition();
}

// Fonction pour calculer le total de la répartition
function calculerTotalRepartition() {
    totalRepartition.value = form.value.repartitionAgences.reduce((total, repartition) => {
        return total + (parseFloat(repartition.quantite) || 0);
    }, 0);
}

// Fonction pour obtenir la quantité maximale autorisée pour une répartition
function getMaxQuantitePourRepartition(index) {
    const quantiteTotale = form.value.quantite || 0;
    const quantiteActuelle = form.value.repartitionAgences[index]?.quantite || 0;

    // Calculer le total des autres répartitions (sans celle-ci)
    const totalAutres = form.value.repartitionAgences.reduce((total, repartition, i) => {
        if (i !== index) {
            return total + (parseFloat(repartition.quantite) || 0);
        }
        return total;
    }, 0);

    // La quantité maximale = quantité totale - total des autres répartitions
    return quantiteTotale - totalAutres;
}

// Fonction pour valider automatiquement les quantités
function validerQuantitesRepartition() {
    form.value.repartitionAgences.forEach((repartition, index) => {
        const maxQuantite = getMaxQuantitePourRepartition(index);
        if (repartition.quantite > maxQuantite) {
            // Corriger automatiquement la quantité
            repartition.quantite = maxQuantite;
        }
    });
    calculerTotalRepartition();
}

// Fonction pour répartir automatiquement la quantité totale
function repartirAutomatiquement() {
    if (form.value.repartitionAgences.length === 0 || form.value.quantite <= 0) {
        return;
    }

    const quantiteTotale = form.value.quantite;
    const nombreAgences = form.value.repartitionAgences.length;
    const quantiteParAgence = Math.floor(quantiteTotale / nombreAgences);
    const reste = quantiteTotale % nombreAgences;

    // Répartir équitablement
    form.value.repartitionAgences.forEach((repartition, index) => {
        if (index < reste) {
            // Les premières agences reçoivent une unité supplémentaire
            repartition.quantite = quantiteParAgence + 1;
        } else {
            repartition.quantite = quantiteParAgence;
        }
    });

    calculerTotalRepartition();
}

// Fonction pour déterminer si un article est une matière première
function isMatierePremiere(article) {
    if (!article) return false;

    // Vérifier d'abord les liens directs
    if (article.source_sync === 'mp' || article.matiere_premiere_id) {
        return true;
    }

    // Vérifier si l'article a une catégorie MP
    const categorieLibelle = (article.categorie?.libelle || '').toLowerCase();
    if (categorieLibelle.includes('mp') || categorieLibelle.includes('matière première') || categorieLibelle.includes('matiere premiere')) {
        return true;
    }

    // Vérifier le nom et le code
    if (article.nom?.toLowerCase().includes('mp') || article.code?.toLowerCase().includes('mp')) {
        return true;
    }

    // Vérifier si l'article existe dans la liste des matières premières
    const mpExists = matieresPremieres.value.some(
        (mp) => mp.nom?.toLowerCase() === article.nom?.toLowerCase() || mp.code?.toLowerCase() === article.code?.toLowerCase(),
    );

    return mpExists;
}

// Fonction pour déterminer si un article est une marchandise
function isMarchandise(article) {
    if (!article) return false;

    // Vérifier d'abord les liens directs
    if (article.source_sync === 'marchandise' || article.marchandise_id) {
        return true;
    }

    // Vérifier si l'article a une catégorie marchandise
    if (
        article.categorie?.libelle?.toLowerCase().includes('marchandise') ||
        article.categorie?.libelle?.toLowerCase().includes('produit fini') ||
        article.categorie?.libelle?.toLowerCase().includes('produit')
    ) {
        return true;
    }

    // Vérifier le nom et le code
    if (article.nom?.toLowerCase().includes('marchandise') || article.code?.toLowerCase().includes('MCH')) {
        return true;
    }

    // Vérifier si l'article existe dans la liste des marchandises
    const marchandiseExists = marchandises.value.some(
        (m) => m.libelle?.toLowerCase() === article.nom?.toLowerCase() || m.code?.toLowerCase() === article.code?.toLowerCase(),
    );

    return marchandiseExists;
}

// Fonction pour obtenir le type d'article
function getArticleType(article) {
    if (isMatierePremiere(article)) {
        return 'Matière Première';
    } else if (isMarchandise(article)) {
        return 'Marchandise';
    } else {
        return 'Article Standard';
    }
}

// Fonction pour obtenir la classe CSS selon le type d'article
function getArticleTypeClass(article) {
    if (isMatierePremiere(article)) {
        return 'bg-orange-100 text-orange-800';
    } else if (isMarchandise(article)) {
        return 'bg-green-100 text-green-800';
    } else {
        return 'bg-gray-100 text-gray-800';
    }
}

// Fonction pour obtenir le stock MP d'un article
function getStockMP(article) {
    if (!article) return 0;

    // Chercher dans les matières premières par plusieurs critères
    const mp = matieresPremieres.value.find((mp) => {
        // Correspondance par ID d'article (si l'article a un lien direct)
        if (article.matiere_premiere_id && mp.id === article.matiere_premiere_id) {
            return true;
        }
        // Correspondance par nom exact
        if (mp.nom && mp.nom.toLowerCase() === article.nom.toLowerCase()) {
            return true;
        }
        // Correspondance par code exact
        if (mp.code && mp.code.toLowerCase() === article.code.toLowerCase()) {
            return true;
        }
        // Correspondance par nom similaire (contient)
        if (mp.nom && article.nom && mp.nom.toLowerCase().includes(article.nom.toLowerCase())) {
            return true;
        }
        return false;
    });

    if (mp) {
        return mp.stock_actuel || mp.quantite || 0;
    } else {
        return 0;
    }
}

// Fonction pour obtenir le stock marchandise d'un article
function getStockMarchandise(article) {
    if (!article) return 0;

    // Chercher dans les marchandises par plusieurs critères
    const marchandise = marchandises.value.find((m) => {
        // Correspondance par ID de marchandise (si l'article a un lien direct)
        if (article.marchandise_id && m.id === article.marchandise_id) {
            return true;
        }
        // Correspondance par libellé exact
        if (m.libelle && m.libelle.toLowerCase() === article.nom.toLowerCase()) {
            return true;
        }
        // Correspondance par code exact
        if (m.code && m.code.toLowerCase() === article.code.toLowerCase()) {
            return true;
        }
        // Correspondance par libellé similaire (contient)
        if (m.libelle && article.nom && m.libelle.toLowerCase().includes(article.nom.toLowerCase())) {
            return true;
        }
        return false;
    });

    if (marchandise) {
        return marchandise.stock_actuel || marchandise.quantite || 0;
    } else {
        return 0;
    }
}

// Fonction pour charger les articles du dépôt d'origine avec leur stock
function chargerArticlesDepot(agenceId) {
    if (!agenceId) {
        articlesDepot.value = [];
        return;
    }

    // Appel API pour récupérer les articles avec stock dans l'agence
    axios
        .get(`/stock-par-agence/${agenceId}/articles`)
        .then((response) => {
            // L'API retourne directement les articles avec leur stock_actuel
            articlesDepot.value = (response.data || [])
                .filter((item) => item.stock_actuel > 0)
                .map((item) => {
                    // Normaliser la structure de la catégorie
                    if (item.categorie && item.categorie.nom && !item.categorie.libelle) {
                        item.categorie.libelle = item.categorie.nom;
                    }
                    return {
                        ...item,
                        stock_disponible_depot: item.stock_actuel, // Ajouter une propriété spécifique pour le stock du dépôt
                        prix_vente_ht: item.prix_vente_ht || item.prix_detailant || item.prix_grossiste || 0,
                    };
                });
        })
        .catch((error) => {
            console.error('❌ Erreur lors du chargement des articles du dépôt:', error);
            articlesDepot.value = [];
        });
}

// Fonction pour charger le stock d'un article dans une agence spécifique
function chargerStockParAgence(articleId, agenceId) {
    if (!articleId || !agenceId) {
        stockParAgence.value = 0;
        return;
    }

    // Appel API pour récupérer le stock depuis la table stocks_par_agence
    axios
        .get(`/stocks-par-agence/${articleId}/${agenceId}`)
        .then((response) => {
            stockParAgence.value = response.data.stock_actuel || 0;
        })
        .catch((error) => {
            console.error('Erreur lors du chargement du stock par agence:', error);
            stockParAgence.value = 0;
        });
}

// Fonction pour charger les stocks par agence pour un article spécifique dans une ligne
function chargerStocksParAgencePourArticle(index) {
    const ligne = form.value.articles[index];
    if (!ligne || !ligne.article_id) {
        return;
    }

    // Vérifier que l'article_id et les agence_id sont valides (nombres)
    const articleId = Number(ligne.article_id);
    if (!articleId || isNaN(articleId)) {
        return;
    }

    // Charger le stock de l'agence d'origine (si applicable)
    if (form.value.motif !== 'Achat Fournisseur' && form.value.motif !== 'Retour Client' && form.value.agence_origine) {
        const agenceOrigineId = Number(form.value.agence_origine);
        if (agenceOrigineId && !isNaN(agenceOrigineId)) {
            axios
                .get(`/stocks-par-agence/${articleId}/${agenceOrigineId}`)
                .then((response) => {
                    // Convertir en nombre pour éviter les erreurs avec toFixed()
                    ligne.stock_origine = Number(response.data.stock_actuel) || 0;
                })
                .catch((error) => {
                    // Gérer silencieusement les erreurs (stock inexistant = 0)
                    ligne.stock_origine = 0;
                    // Ne logger que les erreurs non-500 (erreurs de réseau, etc.)
                    if (error.response?.status !== 500 && error.response?.status !== 404) {
                        console.warn(`Erreur lors du chargement du stock origine pour article ${ligne.nom}:`, error.message);
                    }
                });
        }
    }

    // Charger le stock de l'agence de destination
    let agenceDestinationId = null;
    if (form.value.typeDestination === 'entrepot' && form.value.entrepot_id) {
        agenceDestinationId = Number(form.value.entrepot_id);
    } else if (form.value.agence_destination) {
        agenceDestinationId = Number(form.value.agence_destination);
    }

    if (agenceDestinationId && !isNaN(agenceDestinationId)) {
        axios
            .get(`/stocks-par-agence/${articleId}/${agenceDestinationId}`)
            .then((response) => {
                // Convertir en nombre pour éviter les erreurs avec toFixed()
                ligne.stock_destination = Number(response.data.stock_actuel) || 0;
            })
            .catch((error) => {
                // Gérer silencieusement les erreurs (stock inexistant = 0)
                ligne.stock_destination = 0;
                // Ne logger que les erreurs non-500 (erreurs de réseau, etc.)
                if (error.response?.status !== 500 && error.response?.status !== 404) {
                    console.warn(`Erreur lors du chargement du stock destination pour article ${ligne.nom}:`, error.message);
                }
            });
    }
}

// Fonction pour obtenir le nom d'une agence par son ID
function getAgenceNameById(agenceId) {
    const agence = entrepotsFiltres.value.find((a) => a.id == agenceId);
    return agence ? agence.libelle : 'N/A';
}

// Fonction pour exporter les données
const exporter = async (format) => {
    try {
        // Afficher un indicateur de chargement

        // Construire l'URL avec les paramètres de tri et de filtrage
        const params = new URLSearchParams({
            sort_by: sortField.value,
            sort_direction: sortOrder.value,
        });

        // Ajouter les filtres
        if (filtre.value.recherche) {
            params.append('recherche', filtre.value.recherche);
        }
        if (filtre.value.statut) {
            params.append('statut', filtre.value.statut);
        }
        if (filtre.value.entrepot) {
            params.append('entrepot_id', filtre.value.entrepot);
        }
        if (filtre.value.motif) {
            params.append('motif', filtre.value.motif);
        }
        if (filtre.value.categorie) {
            params.append('categorie_id', filtre.value.categorie);
        }
        if (filtre.value.article) {
            params.append('article_id', filtre.value.article);
        }
        if (filtre.value.client) {
            params.append('client', filtre.value.client);
        }
        if (filtre.value.dateDebut) {
            params.append('date_debut', filtre.value.dateDebut);
        }
        if (filtre.value.dateFin) {
            params.append('date_fin', filtre.value.dateFin);
        }
        if (filtre.value.qteMin !== '' && filtre.value.qteMin !== null && filtre.value.qteMin !== undefined) {
            params.append('qte_min', filtre.value.qteMin);
        }
        if (filtre.value.qteMax !== '' && filtre.value.qteMax !== null && filtre.value.qteMax !== undefined) {
            params.append('qte_max', filtre.value.qteMax);
        }
        if (filtre.value.prixMin !== '' && filtre.value.prixMin !== null && filtre.value.prixMin !== undefined) {
            params.append('prix_min', filtre.value.prixMin);
        }
        if (filtre.value.prixMax !== '' && filtre.value.prixMax !== null && filtre.value.prixMax !== undefined) {
            params.append('prix_max', filtre.value.prixMax);
        }
        if (filtre.value.totalMin !== '' && filtre.value.totalMin !== null && filtre.value.totalMin !== undefined) {
            params.append('total_min', filtre.value.totalMin);
        }
        if (filtre.value.totalMax !== '' && filtre.value.totalMax !== null && filtre.value.totalMax !== undefined) {
            params.append('total_max', filtre.value.totalMax);
        }

        // Utiliser getDownloadUrl comme dans ListeMouvementsEntreeSortieStock pour garantir la bonne URL
        const url = getDownloadUrl(`/entrees-stock/export/${format}?${params.toString()}`);

        // Ouvrir l'URL dans une nouvelle fenêtre pour déclencher le téléchargement
        // Les cookies de session sont transmis automatiquement par le navigateur
        window.open(url, '_blank');
    } catch (error) {
        console.error("❌ Erreur lors de l'export:", error);
        notifierErreur(`Erreur lors de l'export ${format.toUpperCase()}: ${error.message}`);
    }
};
</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
}
</style>
