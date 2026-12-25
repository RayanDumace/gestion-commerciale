<template>
    <div class="min-h-full bg-slate-50/80 p-4 sm:p-6">
        <div class="mx-auto max-w-7xl space-y-5">
            <!-- En-tête -->
            <header class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="bg-gradient-to-r from-slate-900 via-emerald-900 to-teal-800 px-5 py-5 text-white sm:px-6">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex items-center gap-4">
                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/10 ring-1 ring-white/20">
                                <BookOpen class="h-6 w-6" />
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold tracking-[0.18em] text-emerald-200/90 uppercase">Paramétrage comptable</p>
                                <h1 class="mt-1 text-xl font-bold tracking-tight sm:text-2xl">Paramétrage comptable</h1>
                                <p class="mt-1 text-sm text-emerald-50/85">
                                    Gérez le plan comptable et les catégories comptables de votre entreprise.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Navigation sections -->
            <div class="sticky top-2 z-20 rounded-2xl border border-slate-200/80 bg-white/95 p-2 shadow-sm backdrop-blur">
                <nav class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        @click="afficherSection('plan')"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition"
                        :class="
                            activeSection === 'plan'
                                ? 'bg-emerald-600 text-white shadow-sm'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                        "
                    >
                        <BookOpen class="h-4 w-4" />
                        Plan comptable
                    </button>
                    <button
                        type="button"
                        @click="afficherSection('categories')"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition"
                        :class="
                            activeSection === 'categories'
                                ? 'bg-emerald-600 text-white shadow-sm'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                        "
                    >
                        <FolderTree class="h-4 w-4" />
                        Catégories comptables
                    </button>
                </nav>
            </div>

            <!-- Section Plan comptable -->
            <div v-show="activeSection === 'plan'" class="space-y-5">
                <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-4 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div class="flex items-start gap-3">
                            <div
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100"
                            >
                                <BookOpen class="h-5 w-5" />
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">Plan comptable</h2>
                                <p class="mt-1 text-sm text-slate-500">Gérez le plan comptable standard selon les normes SYCOHADA.</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="chargerComptes(1)"
                                class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                            >
                                <RefreshCw class="h-4 w-4" :class="chargementEnCours ? 'animate-spin' : ''" />
                                Actualiser
                            </button>
                            <button
                                type="button"
                                @click="ouvrirModalAjout"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700"
                            >
                                <Plus class="h-4 w-4" />
                                Nouveau compte
                            </button>
                        </div>
                    </div>
                </section>

                <!-- Statistiques -->
                <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                                <Layers class="h-5 w-5" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Total comptes</p>
                                <p class="mt-0.5 text-2xl font-black text-slate-900">{{ stats.total }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100">
                                <UserRound class="h-5 w-5" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Mes comptes</p>
                                <p class="mt-0.5 text-2xl font-black text-slate-900">{{ stats.personnels }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-cyan-50 text-cyan-700 ring-1 ring-cyan-100">
                                <ShieldCheck class="h-5 w-5" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Standard</p>
                                <p class="mt-0.5 text-2xl font-black text-slate-900">{{ Math.max(stats.total - stats.personnels, 0) }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-700 ring-1 ring-amber-100">
                                <Hash class="h-5 w-5" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Taille générale</p>
                                <p class="mt-0.5 text-2xl font-black text-slate-900">
                                    {{ longueurGenerale }}<span class="ml-1 text-xs font-semibold text-slate-400">car.</span>
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Filtres + tableau -->
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 bg-slate-50/70 p-4 sm:p-5">
                        <div class="space-y-3">
                            <div class="min-w-0">
                                <label for="filtre-recherche" class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">
                                    Recherche
                                </label>
                                <div class="relative">
                                    <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                    <input
                                        id="filtre-recherche"
                                        v-model="recherche"
                                        type="text"
                                        placeholder="Numéro ou libellé du compte…"
                                        class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-3 pl-9 text-sm text-slate-800 shadow-sm transition outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/15"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
                                <div class="min-w-0">
                                    <label for="filtre-type" class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">
                                        Type
                                    </label>
                                    <select
                                        id="filtre-type"
                                        v-model="filtreType"
                                        class="w-full min-w-0 truncate rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/15"
                                    >
                                        <option value="">Tous les types</option>
                                        <option value="actif">Actif</option>
                                        <option value="passif">Passif</option>
                                        <option value="charge">Charge</option>
                                        <option value="produit">Produit</option>
                                        <option value="tresorerie">Trésorerie</option>
                                    </select>
                                </div>

                                <div class="min-w-0">
                                    <label for="filtre-classe" class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">
                                        Classe
                                    </label>
                                    <select
                                        id="filtre-classe"
                                        v-model="filtreClasse"
                                        class="w-full min-w-0 truncate rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/15"
                                    >
                                        <option value="">Toutes les classes</option>
                                        <option v-for="classe in classesComptables" :key="classe.value" :value="classe.value">
                                            {{ classe.label }}
                                        </option>
                                    </select>
                                </div>

                                <div ref="categorieComboboxRef" class="relative z-30 min-w-0">
                                    <label for="filtre-categorie" class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">
                                        Catégorie
                                    </label>
                                    <div class="relative">
                                        <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                        <input
                                            id="filtre-categorie"
                                            v-model="categorieRecherche"
                                            type="text"
                                            role="combobox"
                                            autocomplete="off"
                                            aria-controls="filtre-categorie-options"
                                            :aria-expanded="categorieFiltreOuvert"
                                            aria-autocomplete="list"
                                            placeholder="Rechercher une catégorie…"
                                            class="w-full min-w-0 rounded-xl border border-slate-300 bg-white py-2.5 pr-9 pl-9 text-sm text-slate-800 shadow-sm transition outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/15"
                                            @focus="ouvrirCategories"
                                            @click="ouvrirCategories"
                                            @input="onCategorieInput"
                                            @keydown.down.prevent="deplacerOptionCategorie(1)"
                                            @keydown.up.prevent="deplacerOptionCategorie(-1)"
                                            @keydown.enter.prevent="validerOptionCategorie"
                                            @keydown.escape.prevent="fermerCategories"
                                        />
                                        <button
                                            v-if="categorieRecherche"
                                            type="button"
                                            aria-label="Effacer la recherche de catégorie"
                                            class="absolute top-1/2 right-2.5 inline-flex h-5 w-5 -translate-y-1/2 items-center justify-center rounded-md text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                            @click="effacerRechercheCategorie"
                                        >
                                            <X class="h-3.5 w-3.5" />
                                        </button>
                                        <ChevronDown
                                            v-else
                                            class="pointer-events-none absolute top-1/2 right-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                                        />
                                    </div>

                                    <div
                                        v-if="categorieFiltreOuvert"
                                        id="filtre-categorie-options"
                                        role="listbox"
                                        class="absolute top-full right-0 left-0 z-50 mt-1.5 max-h-64 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl"
                                    >
                                        <button
                                            v-for="(option, index) in optionsCategorie"
                                            :key="option.value || 'toutes'"
                                            type="button"
                                            role="option"
                                            :aria-selected="filtreCategorie === option.value"
                                            class="flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm transition"
                                            :class="[
                                                categorieOptionActive === index
                                                    ? 'bg-emerald-50 text-emerald-800'
                                                    : 'text-slate-700 hover:bg-slate-50',
                                                filtreCategorie === option.value ? 'font-semibold' : '',
                                            ]"
                                            @mouseenter="categorieOptionActive = index"
                                            @mousedown.prevent="choisirCategorie(option)"
                                        >
                                            <span class="truncate">{{ option.label }}</span>
                                            <Check v-if="filtreCategorie === option.value" class="h-3.5 w-3.5 shrink-0 text-emerald-600" />
                                        </button>
                                        <p v-if="optionsCategorie.length === 0" class="px-3 py-6 text-center text-xs text-slate-500">
                                            Aucune catégorie trouvée.
                                        </p>
                                    </div>
                                </div>

                                <div class="min-w-0">
                                    <label for="filtre-origine" class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">
                                        Origine
                                    </label>
                                    <select
                                        id="filtre-origine"
                                        v-model="filtreOrigine"
                                        class="w-full min-w-0 truncate rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/15"
                                    >
                                        <option value="">Tous les comptes</option>
                                        <option value="personnel">Mes comptes (personnels)</option>
                                        <option value="standard">Comptes standard</option>
                                    </select>
                                </div>

                                <div class="flex min-w-0 items-end">
                                    <button
                                        type="button"
                                        @click="reinitialiserFiltres"
                                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-400 hover:bg-slate-50"
                                    >
                                        <RotateCcw class="h-4 w-4 shrink-0" />
                                        Réinitialiser
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 border-b border-slate-100 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-wrap items-center gap-2 text-sm text-slate-600">
                            <p>
                                <span class="font-semibold text-slate-900">{{ meta.total }}</span> compte(s)
                                <span class="text-slate-400">·</span>
                                <span class="text-slate-500">page {{ meta.current_page }} / {{ meta.last_page }}</span>
                            </p>
                            <span
                                v-if="selectionCount > 0"
                                class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200 ring-inset"
                            >
                                {{ selectionCount }} sélectionné(s)
                            </span>
                            <span class="hidden text-[11px] text-slate-400 lg:inline">Maintien = inclure les sous-comptes</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                v-if="selectionCount > 0"
                                type="button"
                                @click="viderSelection"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50"
                            >
                                <X class="h-3.5 w-3.5" />
                                Désélectionner
                            </button>
                            <button
                                type="button"
                                @click="ouvrirModalActions"
                                :disabled="selectionCount === 0"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-500"
                            >
                                <ListChecks class="h-4 w-4" />
                                Action<span v-if="selectionCount > 0"> ({{ selectionCount }})</span>
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 bg-white text-left">
                                    <th class="w-10 px-4 py-3">
                                        <button
                                            type="button"
                                            role="checkbox"
                                            :aria-checked="tousSelectionnesPage"
                                            :disabled="comptes.length === 0 || chargementEnCours || selectionEnCours"
                                            aria-label="Sélectionner tous les comptes de la page"
                                            title="Cliquez pour sélectionner la page · Maintenez pour inclure les sous-comptes"
                                            class="flex h-4 w-4 touch-manipulation items-center justify-center rounded border transition select-none focus-visible:ring-4 focus-visible:ring-emerald-500/20 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-40"
                                            :class="[
                                                tousSelectionnesPage
                                                    ? 'border-emerald-600 bg-emerald-600 text-white'
                                                    : 'border-slate-300 bg-white text-transparent',
                                                maintienTout ? 'scale-90 ring-4 ring-emerald-500/25' : '',
                                            ]"
                                            @click="cliquerToutPage"
                                            @pointerdown="demarrerAppuiTout"
                                            @pointerup="annulerAppuiTout"
                                            @pointerleave="annulerAppuiTout"
                                            @pointercancel="annulerAppuiTout"
                                            @contextmenu.prevent
                                        >
                                            <Check class="h-3 w-3" />
                                        </button>
                                    </th>
                                    <th class="px-4 py-3 text-[11px] font-bold tracking-wide text-slate-500 uppercase">Numéro</th>
                                    <th class="px-4 py-3 text-[11px] font-bold tracking-wide text-slate-500 uppercase">Libellé</th>
                                    <th class="px-4 py-3 text-[11px] font-bold tracking-wide text-slate-500 uppercase">Classe</th>
                                    <th class="px-4 py-3 text-[11px] font-bold tracking-wide text-slate-500 uppercase">Type</th>
                                    <th class="px-4 py-3 text-[11px] font-bold tracking-wide text-slate-500 uppercase">Origine</th>
                                    <th class="px-4 py-3 text-right text-[11px] font-bold tracking-wide text-slate-500 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template v-if="chargementEnCours">
                                    <tr v-for="n in 6" :key="'sk-' + n" class="animate-pulse">
                                        <td class="w-10 px-4 py-3"><div class="h-4 w-4 rounded bg-slate-100"></div></td>
                                        <td class="px-4 py-3"><div class="h-4 w-20 rounded bg-slate-100"></div></td>
                                        <td class="px-4 py-3"><div class="h-4 w-56 rounded bg-slate-100"></div></td>
                                        <td class="px-4 py-3"><div class="h-4 w-24 rounded bg-slate-100"></div></td>
                                        <td class="px-4 py-3"><div class="h-5 w-20 rounded-full bg-slate-100"></div></td>
                                        <td class="px-4 py-3"><div class="h-5 w-20 rounded-full bg-slate-100"></div></td>
                                        <td class="px-4 py-3"><div class="ml-auto h-8 w-20 rounded bg-slate-100"></div></td>
                                    </tr>
                                </template>

                                <tr v-else-if="comptes.length === 0">
                                    <td colspan="7" class="px-4 py-14 text-center">
                                        <div class="mx-auto flex max-w-sm flex-col items-center">
                                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                                <SearchX class="h-6 w-6" />
                                            </div>
                                            <p class="mt-3 text-sm font-semibold text-slate-800">Aucun compte trouvé</p>
                                            <p class="mt-1 text-sm text-slate-500">Ajustez vos filtres ou créez un compte personnel.</p>
                                        </div>
                                    </td>
                                </tr>

                                <tr
                                    v-else
                                    v-for="compte in comptes"
                                    :key="compteKey(compte)"
                                    class="transition-colors hover:bg-emerald-50/40"
                                    :class="estSelectionne(compte) ? 'bg-emerald-50/60' : ''"
                                >
                                    <td class="w-10 px-4 py-3">
                                        <button
                                            type="button"
                                            role="checkbox"
                                            :aria-checked="estSelectionne(compte)"
                                            :disabled="selectionEnCours"
                                            :aria-label="`Sélectionner le compte ${compte.numero}`"
                                            title="Cliquez pour sélectionner ce compte · Maintenez pour inclure ses sous-comptes"
                                            class="flex h-4 w-4 touch-manipulation items-center justify-center rounded border transition select-none focus-visible:ring-4 focus-visible:ring-emerald-500/20 focus-visible:outline-none disabled:cursor-not-allowed"
                                            :class="[
                                                estSelectionne(compte)
                                                    ? 'border-emerald-600 bg-emerald-600 text-white'
                                                    : 'border-slate-300 bg-white text-transparent',
                                                maintienNumero === compte.numero ? 'scale-90 ring-4 ring-emerald-500/25' : '',
                                            ]"
                                            @click="cliquerSelection(compte)"
                                            @pointerdown="demarrerAppui(compte)"
                                            @pointerup="annulerAppui"
                                            @pointerleave="annulerAppui"
                                            @pointercancel="annulerAppui"
                                            @contextmenu.prevent
                                        >
                                            <Check class="h-3 w-3" />
                                        </button>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span
                                            class="inline-flex rounded-lg bg-slate-900 px-2.5 py-1 font-mono text-xs font-bold tracking-wide text-white"
                                            >{{ compte.numero }}</span
                                        >
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-slate-800">{{ compte.libelle }}</p>
                                        <div class="mt-1.5 flex flex-wrap gap-1">
                                            <span
                                                v-if="compte.categorie_comptable?.libelle"
                                                class="inline-flex items-center rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-700 ring-1 ring-indigo-200 ring-inset"
                                            >
                                                {{ compte.categorie_comptable.code }} · {{ compte.categorie_comptable.libelle }}
                                            </span>
                                            <span
                                                :class="
                                                    compte.collectif
                                                        ? 'bg-amber-50 text-amber-700 ring-amber-200'
                                                        : 'bg-slate-100 text-slate-600 ring-slate-200'
                                                "
                                                class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset"
                                            >
                                                {{ compte.collectif ? 'Global' : 'Détail' }}
                                            </span>
                                            <span
                                                v-if="compte.reporter_solde"
                                                class="inline-flex items-center rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700 ring-1 ring-sky-200 ring-inset"
                                            >
                                                Report solde
                                            </span>
                                            <span
                                                v-if="compte.saisie_analytique"
                                                class="inline-flex items-center rounded-full bg-violet-50 px-2 py-0.5 text-[10px] font-semibold text-violet-700 ring-1 ring-violet-200 ring-inset"
                                            >
                                                Saisie analytique
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="text-xs font-medium text-slate-600">{{ classeLabel(compte.numero) }}</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span
                                            :class="typeBadgeClass(compte.type)"
                                            class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 ring-inset"
                                        >
                                            {{ typeLabel(compte.type) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span
                                            :class="
                                                compte.created_by
                                                    ? 'bg-emerald-50 text-emerald-700 ring-emerald-200'
                                                    : 'bg-slate-100 text-slate-600 ring-slate-200'
                                            "
                                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset"
                                        >
                                            <span
                                                class="h-1.5 w-1.5 rounded-full"
                                                :class="compte.created_by ? 'bg-emerald-500' : 'bg-slate-400'"
                                            ></span>
                                            {{ compte.created_by ? 'Personnel' : 'Standard' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <button
                                                type="button"
                                                @click="modifierCompte(compte)"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700"
                                                title="Modifier"
                                            >
                                                <Pencil class="h-4 w-4" />
                                            </button>
                                            <button
                                                type="button"
                                                @click="demanderSuppression(compte)"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700"
                                                title="Supprimer"
                                            >
                                                <Trash2 class="h-4 w-4" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div
                        class="flex flex-col gap-3 border-t border-slate-200 bg-slate-50/50 px-4 py-3 xl:flex-row xl:items-center xl:justify-between"
                    >
                        <p class="text-xs text-slate-500">
                            Affichage de <span class="font-semibold text-slate-700">{{ rangeStart }}</span> à
                            <span class="font-semibold text-slate-700">{{ rangeEnd }}</span> sur
                            <span class="font-semibold text-slate-700">{{ meta.total }}</span>
                        </p>

                        <div class="flex flex-wrap items-center gap-2">
                            <div
                                class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white p-1 shadow-sm"
                                :class="toutAfficher ? 'opacity-60' : ''"
                            >
                                <button
                                    type="button"
                                    @click="changerParPage(-10)"
                                    :disabled="toutAfficher || parPage <= 10 || chargementEnCours"
                                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                                    title="Diminuer de 10"
                                    aria-label="Diminuer le nombre de lignes par page de 10"
                                >
                                    <ChevronLeft class="h-3.5 w-3.5" />
                                </button>
                                <span class="min-w-14 px-1 text-center text-xs font-bold text-slate-700">
                                    {{ toutAfficher ? 'Tous' : parPage + ' / page' }}
                                </span>
                                <button
                                    type="button"
                                    @click="changerParPage(10)"
                                    :disabled="toutAfficher || parPage >= maxParPage || chargementEnCours"
                                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                                    title="Augmenter de 10"
                                    aria-label="Augmenter le nombre de lignes par page de 10"
                                >
                                    <ChevronRight class="h-3.5 w-3.5" />
                                </button>
                            </div>
                            <button
                                type="button"
                                @click="basculerToutAfficher"
                                :disabled="chargementEnCours"
                                class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-semibold transition disabled:cursor-not-allowed disabled:opacity-50"
                                :class="
                                    toutAfficher
                                        ? 'border-emerald-600 bg-emerald-600 text-white shadow-sm hover:bg-emerald-700'
                                        : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'
                                "
                            >
                                {{ toutAfficher ? 'Retour à la pagination' : 'Tout afficher' }}
                            </button>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="allerPage(meta.current_page - 1)"
                                :disabled="meta.current_page <= 1 || chargementEnCours"
                                class="inline-flex h-9 items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                <ChevronLeft class="h-4 w-4" />
                                Préc.
                            </button>
                            <div class="hidden items-center gap-1 sm:flex">
                                <button
                                    v-for="p in pagesVisibles"
                                    :key="'p-' + p"
                                    type="button"
                                    @click="typeof p === 'number' ? allerPage(p) : null"
                                    :disabled="p === '...' || chargementEnCours"
                                    class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border px-2 text-xs font-bold transition"
                                    :class="
                                        p === meta.current_page
                                            ? 'border-emerald-600 bg-emerald-600 text-white'
                                            : p === '...'
                                              ? 'cursor-default border-transparent bg-transparent text-slate-400'
                                              : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'
                                    "
                                >
                                    {{ p }}
                                </button>
                            </div>
                            <button
                                type="button"
                                @click="allerPage(meta.current_page + 1)"
                                :disabled="meta.current_page >= meta.last_page || chargementEnCours"
                                class="inline-flex h-9 items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                Suiv.
                                <ChevronRight class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Section Catégories comptables -->
            <div v-show="activeSection === 'categories'">
                <CategoriesComptablesPanel @updated="onCategoriesUpdated" />
            </div>
        </div>

        <!-- Modal actions groupées -->
        <Teleport to="body">
            <div v-if="modalActionsVisible" class="fixed inset-0 z-[1250] flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-slate-900/45 backdrop-blur-[2px]" @click="fermerModalActions"></div>
                <div class="relative w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <div
                        class="flex items-start justify-between gap-4 border-b border-slate-200 bg-gradient-to-r from-slate-50 to-emerald-50/60 px-5 py-4"
                    >
                        <div class="flex items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm">
                                <ListChecks class="h-5 w-5" />
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">Actions sur la sélection</h2>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ selectionCount }} compte(s) sélectionné(s). Cochez les options à enregistrer.
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="fermerModalActions"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="space-y-3 px-5 py-5">
                        <label
                            class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 transition hover:border-emerald-200 hover:bg-emerald-50/40"
                        >
                            <input v-model="actionForm.reporter_solde" type="checkbox" class="peer sr-only" />
                            <span
                                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md border border-slate-300 bg-white text-transparent transition peer-checked:border-emerald-600 peer-checked:bg-emerald-600 peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-emerald-500/20"
                            >
                                <Check class="h-3.5 w-3.5" />
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-slate-900">Reporter à nouveau le solde</span>
                                <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">
                                    Le solde d’ouverture de ce compte sera reporté sur le nouvel exercice.
                                </span>
                            </span>
                        </label>

                        <label
                            class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 transition hover:border-emerald-200 hover:bg-emerald-50/40"
                        >
                            <input v-model="actionForm.saisie_analytique" type="checkbox" class="peer sr-only" />
                            <span
                                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md border border-slate-300 bg-white text-transparent transition peer-checked:border-emerald-600 peer-checked:bg-emerald-600 peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-emerald-500/20"
                            >
                                <Check class="h-3.5 w-3.5" />
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-slate-900">Saisie analytique</span>
                                <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">
                                    Active la ventilation analytique lors des écritures sur ce compte.
                                </span>
                            </span>
                        </label>

                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3">
                            <label for="action-type-compte" class="block text-sm font-semibold text-slate-900">Type de compte</label>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                Définit si les comptes sélectionnés sont de détail ou globaux (collectifs).
                            </p>
                            <select
                                id="action-type-compte"
                                v-model="actionForm.collectif"
                                class="mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/15"
                            >
                                <option :value="false">Détail</option>
                                <option :value="true">Global (collectif)</option>
                            </select>
                        </div>
                    </div>

                    <div
                        class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50/60 px-5 py-4 sm:flex-row sm:items-center sm:justify-end"
                    >
                        <button
                            type="button"
                            @click="fermerModalActions"
                            :disabled="actionsEnCours"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-50"
                        >
                            Annuler
                        </button>
                        <button
                            type="button"
                            @click="appliquerActions"
                            :disabled="actionsEnCours || selectionCount === 0"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <Loader2 v-if="actionsEnCours" class="h-4 w-4 animate-spin" />
                            <Check v-else class="h-4 w-4" />
                            Appliquer aux {{ selectionCount }} compte(s)
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- Modal ajout / modification -->
        <Teleport to="body">
            <div v-if="modalVisible" class="fixed inset-0 z-[1200] flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-slate-900/45 backdrop-blur-[2px]" @click="fermerModal"></div>
                <div class="relative w-full max-w-2xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <div
                        class="flex items-start justify-between gap-4 border-b border-slate-200 bg-gradient-to-r from-slate-50 to-emerald-50/60 px-5 py-4 sm:px-6"
                    >
                        <div class="flex items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm">
                                <BookOpen class="h-5 w-5" />
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">{{ modeEdition ? 'Modifier le compte' : 'Nouveau compte' }}</h2>
                                <p class="mt-0.5 text-sm text-slate-500">Le type, la classe et le niveau sont déterminés automatiquement.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="fermerModal"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <form @submit.prevent="sauvegarderCompte" class="px-5 py-5 sm:px-6">
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div class="sm:col-span-1">
                                <label for="numero" class="mb-1.5 block text-sm font-semibold text-slate-800"
                                    >Numéro de compte <span class="text-rose-500">*</span></label
                                >
                                <input
                                    id="numero"
                                    v-model="form.numero"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    :maxlength="longueurGenerale || 20"
                                    placeholder="Ex : 601"
                                    @input="onNumeroInput"
                                    @blur="onNumeroBlur"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 font-mono text-sm text-slate-900 shadow-sm transition outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/15 disabled:bg-slate-50 disabled:text-slate-500"
                                />
                                <p class="mt-1.5 text-xs text-slate-500">
                                    Chiffres uniquement.
                                    <span v-if="longueurGenerale">
                                        Sera complété à <span class="font-semibold text-slate-700">{{ longueurGenerale }}</span> caractères ({{
                                            '0'.repeat(longueurGenerale)
                                        }}).</span
                                    >
                                </p>
                                <p v-if="verificationNumeroEnCours" class="mt-1.5 flex items-center gap-1.5 text-xs text-slate-500">
                                    <Loader2 class="h-3 w-3 animate-spin" />
                                    Vérification de l’existence du compte…
                                </p>
                                <p v-if="numeroErreur" class="mt-1.5 text-xs font-medium text-rose-600">{{ numeroErreur }}</p>
                            </div>

                            <div class="sm:col-span-1">
                                <label for="libelle" class="mb-1.5 block text-sm font-semibold text-slate-800"
                                    >Libellé <span class="text-rose-500">*</span></label
                                >
                                <input
                                    id="libelle"
                                    v-model="form.libelle"
                                    type="text"
                                    maxlength="255"
                                    placeholder="Ex : Achats de marchandises"
                                    @input="onLibelleInput"
                                    @blur="onLibelleBlur"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm transition outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/15"
                                />
                                <p class="mt-1.5 text-xs text-slate-500">Description claire et lisible du compte.</p>
                            </div>

                            <div class="sm:col-span-1">
                                <label for="type-compte" class="mb-1.5 block text-sm font-semibold text-slate-800">Type de compte</label>
                                <select
                                    id="type-compte"
                                    v-model="form.collectif"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm transition outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/15"
                                >
                                    <option :value="false">Détail</option>
                                    <option :value="true">Global (collectif)</option>
                                </select>
                                <p class="mt-1.5 text-xs leading-relaxed text-slate-500">
                                    {{
                                        form.collectif
                                            ? 'Compte de regroupement (ex. tiers, clients, fournisseurs).'
                                            : 'Compte individuel utilisé directement pour les opérations.'
                                    }}
                                </p>
                            </div>

                            <div class="sm:col-span-1">
                                <label for="categorie-compte" class="mb-1.5 block text-sm font-semibold text-slate-800">Catégorie</label>
                                <select
                                    id="categorie-compte"
                                    v-model="form.categorie_comptable_uuid"
                                    @change="onCategorieCompteChange"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm transition outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/15"
                                >
                                    <option :value="null">Aucune catégorie</option>
                                    <option v-for="cat in categoriesComptables" :key="cat.uuid || cat.id" :value="cat.uuid">
                                        {{ cat.code }} · {{ cat.libelle }}
                                    </option>
                                </select>
                                <p class="mt-1.5 text-xs leading-relaxed text-slate-500">
                                    Catégorie issue de Paramétrage comptable › Catégories comptables. Détectée automatiquement selon le numéro.
                                </p>
                            </div>
                        </div>

                        <!-- Aperçu automatique -->
                        <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50/80 p-4">
                            <div class="flex items-center gap-2">
                                <Sparkles class="h-4 w-4 text-emerald-600" />
                                <p class="text-xs font-bold tracking-wide text-slate-600 uppercase">Détection automatique</p>
                            </div>
                            <div class="mt-3 grid gap-3 sm:grid-cols-4">
                                <div class="rounded-lg bg-white px-3 py-2.5 ring-1 ring-slate-200">
                                    <p class="text-[10px] font-bold tracking-wide text-slate-400 uppercase">Numéro final</p>
                                    <p class="mt-1 font-mono text-sm font-bold text-slate-900">{{ numeroApercu || '—' }}</p>
                                </div>
                                <div class="rounded-lg bg-white px-3 py-2.5 ring-1 ring-slate-200">
                                    <p class="text-[10px] font-bold tracking-wide text-slate-400 uppercase">Classe</p>
                                    <p class="mt-1 text-sm font-semibold text-slate-800">{{ classeDetectee || '—' }}</p>
                                </div>
                                <div class="rounded-lg bg-white px-3 py-2.5 ring-1 ring-slate-200">
                                    <p class="text-[10px] font-bold tracking-wide text-slate-400 uppercase">Type</p>
                                    <p class="mt-1">
                                        <span
                                            v-if="typeDetecte"
                                            :class="typeBadgeClass(typeDetecte)"
                                            class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-bold ring-1 ring-inset"
                                            >{{ typeLabel(typeDetecte) }}</span
                                        >
                                        <span v-else class="text-sm font-semibold text-slate-400">—</span>
                                    </p>
                                </div>
                                <div class="rounded-lg bg-white px-3 py-2.5 ring-1 ring-slate-200">
                                    <p class="text-[10px] font-bold tracking-wide text-slate-400 uppercase">Niveau</p>
                                    <p class="mt-1 text-sm font-semibold text-slate-800">{{ niveauDetecte ? 'Niveau ' + niveauDetecte : '—' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Actions du compte -->
                        <div class="mt-5 rounded-xl border border-slate-200 bg-white p-4">
                            <div class="flex items-center gap-2">
                                <ListChecks class="h-4 w-4 text-emerald-600" />
                                <p class="text-xs font-bold tracking-wide text-slate-600 uppercase">Actions du compte</p>
                            </div>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                <label
                                    class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 transition hover:border-emerald-200 hover:bg-emerald-50/40"
                                >
                                    <input v-model="form.reporter_solde" type="checkbox" class="peer sr-only" />
                                    <span
                                        class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md border border-slate-300 bg-white text-transparent transition peer-checked:border-emerald-600 peer-checked:bg-emerald-600 peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-emerald-500/20"
                                    >
                                        <Check class="h-3.5 w-3.5" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-slate-900">Reporter à nouveau le solde</span>
                                        <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">
                                            Reporter le solde d’ouverture sur le nouvel exercice.
                                        </span>
                                    </span>
                                </label>

                                <label
                                    class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 transition hover:border-emerald-200 hover:bg-emerald-50/40"
                                >
                                    <input v-model="form.saisie_analytique" type="checkbox" class="peer sr-only" />
                                    <span
                                        class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md border border-slate-300 bg-white text-transparent transition peer-checked:border-emerald-600 peer-checked:bg-emerald-600 peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-emerald-500/20"
                                    >
                                        <Check class="h-3.5 w-3.5" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-slate-900">Saisie analytique</span>
                                        <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">
                                            Activer la ventilation analytique sur ce compte.
                                        </span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <p v-if="erreurForm" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-sm text-rose-700">
                            {{ erreurForm }}
                        </p>

                        <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                            <button
                                type="button"
                                @click="fermerModal"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                            >
                                {{ modeEdition ? 'Annuler' : 'Terminer' }}
                            </button>
                            <div class="flex flex-col-reverse gap-3 sm:flex-row">
                                <button
                                    v-if="!modeEdition"
                                    type="button"
                                    @click="sauvegarderCompte(true)"
                                    :disabled="sauvegardeEnCours || !formValide"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-2.5 text-sm font-bold text-emerald-700 transition hover:bg-emerald-100 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <Loader2 v-if="sauvegardeEnCours && saveAndNew" class="h-4 w-4 animate-spin" />
                                    <Plus v-else class="h-4 w-4" />
                                    Créer un autre
                                </button>
                                <button
                                    type="submit"
                                    :disabled="sauvegardeEnCours || !formValide"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <Loader2 v-if="sauvegardeEnCours && !saveAndNew" class="h-4 w-4 animate-spin" />
                                    <Check v-else class="h-4 w-4" />
                                    {{ modeEdition ? 'Enregistrer les modifications' : 'Créer le compte' }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- Modal doublon -->
        <Teleport to="body">
            <div v-if="doublon" class="fixed inset-0 z-[1300] flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-slate-900/45 backdrop-blur-[2px]" @click="fermerDoublon"></div>
                <div class="relative w-full max-w-md overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-2xl">
                    <div class="p-6">
                        <div class="flex items-start gap-4">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-600">
                                <AlertTriangle class="h-5 w-5" />
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-base font-bold text-slate-900">Doublon détecté</h3>
                                <p class="mt-2 text-sm text-slate-600">
                                    <template v-if="doublon?.champ === 'libelle'">
                                        Ce libellé de compte existe déjà. Choisissez un libellé différent pour éviter les doublons.
                                    </template>
                                    <template v-else>
                                        Ce numéro de compte existe déjà. Choisissez un autre numéro pour éviter les doublons.
                                    </template>
                                </p>
                                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                                    <p class="text-[10px] font-bold tracking-wide text-slate-400 uppercase">
                                        Compte existant · Doublon sur le {{ doublon?.champ === 'libelle' ? 'libellé' : 'numéro' }}
                                    </p>
                                    <p class="mt-1 font-mono text-sm font-bold text-slate-900">{{ doublon?.numero }}</p>
                                    <p class="mt-0.5 text-sm text-slate-700">{{ doublon?.libelle }}</p>
                                    <p v-if="doublon?.type" class="mt-2">
                                        <span
                                            :class="typeBadgeClass(doublon?.type || '')"
                                            class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-bold ring-1 ring-inset"
                                            >{{ typeLabel(doublon?.type || '') }}</span
                                        >
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="mt-6 flex justify-end">
                            <button
                                type="button"
                                @click="fermerDoublon"
                                class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800"
                            >
                                Compris
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- Modal suppression -->
        <Teleport to="body">
            <div v-if="modalSuppressionVisible" class="fixed inset-0 z-[1200] flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-slate-900/45 backdrop-blur-[2px]" @click="annulerSuppression"></div>
                <div class="relative w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <div class="p-6">
                        <div class="flex items-start gap-4">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-600">
                                <AlertTriangle class="h-5 w-5" />
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Supprimer ce compte ?</h3>
                                <p class="mt-2 text-sm text-slate-600">
                                    Le compte
                                    <span class="font-semibold text-slate-900">{{ compteASupprimer?.numero }} — {{ compteASupprimer?.libelle }}</span>
                                    sera supprimé définitivement.
                                </p>
                            </div>
                        </div>
                        <div class="mt-6 flex justify-end gap-3">
                            <button
                                type="button"
                                @click="annulerSuppression"
                                class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                            >
                                Annuler
                            </button>
                            <button
                                type="button"
                                @click="confirmerSuppression"
                                :disabled="suppressionEnCours"
                                class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-rose-700 disabled:opacity-50"
                            >
                                <Loader2 v-if="suppressionEnCours" class="h-4 w-4 animate-spin" />
                                Supprimer
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import {
    AlertTriangle,
    BookOpen,
    Check,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    FolderTree,
    Hash,
    Layers,
    ListChecks,
    Loader2,
    Pencil,
    Plus,
    RefreshCw,
    RotateCcw,
    Search,
    SearchX,
    ShieldCheck,
    Sparkles,
    Trash2,
    UserRound,
    X,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import CategoriesComptablesPanel from './CategoriesComptablesPanel.vue';

const props = defineProps<{ section?: 'plan' | 'categories' }>();
const activeSection = ref<'plan' | 'categories'>(props.section ?? 'plan');

watch(
    () => props.section,
    (value) => {
        if (value) activeSection.value = value;
    },
);

function afficherSection(section: 'plan' | 'categories'): void {
    activeSection.value = section;
}

type CategorieComptable = {
    id: number;
    uuid?: string | null;
    code: string;
    libelle: string;
    nature?: string | null;
    compte_base_numero?: string | null;
    compte_base?: { numero?: string | null; libelle?: string | null } | null;
    reporter_solde?: boolean;
    saisie_analytique?: boolean;
    comptes_count?: number;
    is_system?: boolean;
    is_active?: boolean;
};

type Compte = {
    id?: number;
    numero: string;
    libelle: string;
    type: string;
    niveau?: number | null;
    created_by?: number | null;
    reporter_solde?: boolean;
    saisie_analytique?: boolean;
    collectif?: boolean;
    categorie_comptable_uuid?: string | null;
    categorie_comptable?: { uuid?: string | null; code?: string; libelle?: string } | null;
};

type Meta = {
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
};

const comptes = ref<Compte[]>([]);
const meta = ref<Meta>({ current_page: 1, per_page: 10, total: 0, last_page: 1 });
const stats = ref({ total: 0, personnels: 0 });

const chargementEnCours = ref(false);
const sauvegardeEnCours = ref(false);
const suppressionEnCours = ref(false);

const modalVisible = ref(false);
const modalSuppressionVisible = ref(false);
const modalActionsVisible = ref(false);
const actionsEnCours = ref(false);
const modeEdition = ref(false);
const compteASupprimer = ref<Compte | null>(null);

const selection = ref<string[]>([]);
const selectionEnCours = ref(false);
const maintienNumero = ref<string | null>(null);
const maintienTout = ref(false);
const sousComptesCache = new Map<string, string[]>();
const actionForm = ref({ reporter_solde: false, saisie_analytique: false, collectif: false });

const DUREE_MAINTIEN_MS = 550;
let appuiTimer: ReturnType<typeof setTimeout> | null = null;
let appuiToutTimer: ReturnType<typeof setTimeout> | null = null;
let dernierMaintienNumero: string | null = null;
let dernierMaintienAt = 0;
let dernierMaintienToutAt = 0;

const recherche = ref('');
const filtreType = ref('');
const filtreClasse = ref('');
const filtreCategorie = ref('');
const filtreOrigine = ref('');
const categoriesComptables = ref<CategorieComptable[]>([]);

const categorieRecherche = ref('');
const categorieFiltreOuvert = ref(false);
const categorieOptionActive = ref(-1);
const categorieComboboxRef = ref<HTMLElement | null>(null);

type OptionCategorie = { value: string; label: string; code?: string };

const parPage = ref(10);
const toutAfficher = ref(false);
const maxParPage = 5000;

const classesComptables = [
    { value: '1', label: 'Classe 1 · Capitaux' },
    { value: '2', label: 'Classe 2 · Immobilisations' },
    { value: '3', label: 'Classe 3 · Stocks' },
    { value: '4', label: 'Classe 4 · Tiers' },
    { value: '5', label: 'Classe 5 · Trésorerie' },
    { value: '6', label: 'Classe 6 · Charges' },
    { value: '7', label: 'Classe 7 · Produits' },
    { value: '8', label: 'Classe 8 · HAO' },
    { value: '9', label: 'Classe 9 · Analytique' },
];

const longueurGenerale = ref<number>(8);

const form = ref<{
    numero: string;
    libelle: string;
    plan_standard_id: number | null;
    plan_standard_uuid: string | null;
    reporter_solde: boolean;
    saisie_analytique: boolean;
    collectif: boolean;
    categorie_comptable_uuid: string | null;
}>({
    numero: '',
    libelle: '',
    plan_standard_id: 2,
    plan_standard_uuid: null,
    reporter_solde: false,
    saisie_analytique: false,
    collectif: false,
    categorie_comptable_uuid: null,
});

type DoublonCompte = {
    numero: string;
    libelle: string;
    type?: string;
    champ?: 'numero' | 'libelle';
};

const erreurForm = ref('');
const numeroErreur = ref('');
const doublon = ref<DoublonCompte | null>(null);
const saveAndNew = ref(false);
const verificationNumeroEnCours = ref(false);

let rechercheTimer: ReturnType<typeof setTimeout> | null = null;
let abortController: AbortController | null = null;
let verificationNumeroTimer: ReturnType<typeof setTimeout> | null = null;
let verificationLibelleTimer: ReturnType<typeof setTimeout> | null = null;
let verificationNumeroSeq = 0;
let categorieSuggestionTimer: ReturnType<typeof setTimeout> | null = null;
let categorieSuggestionSeq = 0;
let derniereSuggestionCategorieNumero = '';
const categorieManuelle = ref(false);
const numeroOriginal = ref('');

const numeroNettoye = (value: string, maxLen?: number): string => value.replace(/\D/g, '').slice(0, maxLen ?? 20);

const padNumero = (value: string): string => {
    const digits = numeroNettoye(value);
    if (!digits) return '';
    const len = Math.max(1, Number(longueurGenerale.value) || 8);
    if (digits.length >= len) return digits;
    return digits.padEnd(len, '0');
};

const numeroApercu = computed(() => {
    const digits = numeroNettoye(form.value.numero);
    if (!digits) return '';
    // en édition on n'impose pas le re-padding visuel agressif, mais on montre le numéro
    if (modeEdition.value) return digits;
    return padNumero(digits);
});

const typeDetecte = computed(() => {
    const n = numeroApercu.value;
    if (!n) return '';
    const first = n[0];
    const two = n.substring(0, 2);
    switch (first) {
        case '1':
            return 'passif';
        case '2':
        case '3':
            return 'actif';
        case '4':
            return ['40', '42', '43', '44', '49'].includes(two) ? 'passif' : 'actif';
        case '5':
            return 'tresorerie';
        case '6':
            return 'charge';
        case '7':
            return 'produit';
        case '8':
            return ['82', '84', '86', '88'].includes(two) ? 'produit' : 'charge';
        case '9':
            return 'charge';
        default:
            return 'actif';
    }
});

const niveauDetecte = computed(() => {
    const n = numeroApercu.value;
    return n ? n.length : 0;
});

const classeDetectee = computed(() => classeLabel(numeroApercu.value));

const formValide = computed(() => {
    return numeroNettoye(form.value.numero).length > 0 && form.value.libelle.trim().length > 0 && !numeroErreur.value;
});

const rangeStart = computed(() => {
    if (meta.value.total === 0) return 0;
    return (meta.value.current_page - 1) * meta.value.per_page + 1;
});
const rangeEnd = computed(() => {
    if (meta.value.total === 0) return 0;
    return Math.min(meta.value.current_page * meta.value.per_page, meta.value.total);
});

const pagesVisibles = computed<(number | '...')[]>(() => {
    const total = meta.value.last_page;
    const current = meta.value.current_page;
    if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
    const pages: (number | '...')[] = [1];
    let left = Math.max(2, current - 1);
    let right = Math.min(total - 1, current + 1);
    if (current <= 3) right = 4;
    if (current >= total - 2) left = total - 3;
    if (left > 2) pages.push('...');
    for (let i = left; i <= right; i++) pages.push(i);
    if (right < total - 1) pages.push('...');
    pages.push(total);
    return pages;
});

function compteKey(compte: Compte): string {
    return `${compte.id ?? compte.numero}`;
}

const selectionCount = computed(() => selection.value.length);

const tousSelectionnesPage = computed(() => comptes.value.length > 0 && comptes.value.every((compte) => selection.value.includes(compte.numero)));

function estSelectionne(compte: Compte): boolean {
    return selection.value.includes(compte.numero);
}

async function chargerSousComptes(numeros: string[]): Promise<string[]> {
    const uniques = Array.from(new Set(numeros));
    const manquants = uniques.filter((numero) => !sousComptesCache.has(numero));

    if (manquants.length > 0) {
        const response = await axiosInstance.get('/api/parametres-comptables-gescom/comptes-standards/sous-comptes', {
            params: { numeros: manquants.join(',') },
        });
        const parNumero = response.data?.par_numero ?? {};

        for (const numero of manquants) {
            const liste = Array.isArray(parNumero[numero]) ? parNumero[numero].map((item: unknown) => String(item)) : [numero];
            sousComptesCache.set(numero, liste);
        }
    }

    return Array.from(new Set(uniques.flatMap((numero) => sousComptesCache.get(numero) ?? [numero])));
}

async function toggleSelection(compte: Compte, avecSousComptes = false): Promise<void> {
    if (!avecSousComptes) {
        if (estSelectionne(compte)) {
            selection.value = selection.value.filter((numero) => numero !== compte.numero);
        } else {
            selection.value = [...selection.value, compte.numero];
        }

        return;
    }

    if (selectionEnCours.value) return;

    const etaitSelectionne = estSelectionne(compte);
    selectionEnCours.value = true;

    try {
        const numeros = await chargerSousComptes([compte.numero]);

        if (etaitSelectionne) {
            const aRetirer = new Set(numeros);
            selection.value = selection.value.filter((numero) => !aRetirer.has(numero));
        } else {
            selection.value = Array.from(new Set([...selection.value, ...numeros]));
        }
    } catch {
        (window as any).$toast?.error('Impossible de charger les sous-comptes de ce compte.');
    } finally {
        selectionEnCours.value = false;
    }
}

function annulerAppui(): void {
    if (appuiTimer) clearTimeout(appuiTimer);
    appuiTimer = null;
    maintienNumero.value = null;
}

function demarrerAppui(compte: Compte): void {
    if (selectionEnCours.value) return;

    annulerAppui();
    maintienNumero.value = compte.numero;
    appuiTimer = setTimeout(() => {
        appuiTimer = null;
        maintienNumero.value = null;
        dernierMaintienNumero = compte.numero;
        dernierMaintienAt = Date.now();
        void toggleSelection(compte, true);
    }, DUREE_MAINTIEN_MS);
}

function cliquerSelection(compte: Compte): void {
    if (dernierMaintienNumero === compte.numero && Date.now() - dernierMaintienAt < 600) {
        dernierMaintienNumero = null;
        return;
    }
    if (selectionEnCours.value) return;
    void toggleSelection(compte, false);
}

function annulerAppuiTout(): void {
    if (appuiToutTimer) clearTimeout(appuiToutTimer);
    appuiToutTimer = null;
    maintienTout.value = false;
}

function demarrerAppuiTout(): void {
    if (selectionEnCours.value || comptes.value.length === 0) return;

    annulerAppuiTout();
    maintienTout.value = true;
    appuiToutTimer = setTimeout(() => {
        appuiToutTimer = null;
        maintienTout.value = false;
        dernierMaintienToutAt = Date.now();
        void toggleToutPage(true);
    }, DUREE_MAINTIEN_MS);
}

function cliquerToutPage(): void {
    if (Date.now() - dernierMaintienToutAt < 600) {
        dernierMaintienToutAt = 0;
        return;
    }
    if (selectionEnCours.value) return;
    void toggleToutPage(false);
}

async function toggleToutPage(avecSousComptes = false): Promise<void> {
    if (selectionEnCours.value) return;

    const numerosPage = comptes.value.map((compte) => compte.numero);
    if (numerosPage.length === 0) return;

    const etaitToutSelectionne = tousSelectionnesPage.value;

    if (!avecSousComptes) {
        if (etaitToutSelectionne) {
            const aRetirer = new Set(numerosPage);
            selection.value = selection.value.filter((numero) => !aRetirer.has(numero));
        } else {
            selection.value = Array.from(new Set([...selection.value, ...numerosPage]));
        }

        return;
    }

    selectionEnCours.value = true;

    try {
        const numeros = await chargerSousComptes(numerosPage);

        if (etaitToutSelectionne) {
            const aRetirer = new Set(numeros);
            selection.value = selection.value.filter((numero) => !aRetirer.has(numero));
        } else {
            selection.value = Array.from(new Set([...selection.value, ...numeros]));
        }
    } catch {
        (window as any).$toast?.error('Impossible de charger les sous-comptes de la page.');
    } finally {
        selectionEnCours.value = false;
    }
}

function viderSelection(): void {
    selection.value = [];
}

function ouvrirModalActions(): void {
    if (selection.value.length === 0) return;
    const selectionnes = comptes.value.filter((compte) => selection.value.includes(compte.numero));
    actionForm.value = {
        reporter_solde: selectionnes.length > 0 && selectionnes.every((compte) => !!compte.reporter_solde),
        saisie_analytique: selectionnes.length > 0 && selectionnes.every((compte) => !!compte.saisie_analytique),
        collectif: selectionnes.length > 0 && selectionnes.every((compte) => !!compte.collectif),
    };
    modalActionsVisible.value = true;
}

function fermerModalActions(): void {
    if (actionsEnCours.value) return;
    modalActionsVisible.value = false;
}

async function appliquerActions(): Promise<void> {
    if (selection.value.length === 0) return;
    actionsEnCours.value = true;
    try {
        const response = await axiosInstance.post('/api/parametres-comptables-gescom/comptes-standards/actions', {
            numeros: selection.value,
            reporter_solde: actionForm.value.reporter_solde,
            saisie_analytique: actionForm.value.saisie_analytique,
            collectif: actionForm.value.collectif,
        });

        if (response.data?.success) {
            (window as any).$toast?.success(response.data.message || 'Actions appliquées.');
            modalActionsVisible.value = false;
            selection.value = [];
            await chargerComptes(meta.value.current_page);
        } else {
            (window as any).$toast?.error(response.data?.message || 'Impossible d’appliquer les actions.');
        }
    } catch (error: any) {
        (window as any).$toast?.error(error?.response?.data?.message || 'Erreur lors de l’application des actions.');
    } finally {
        actionsEnCours.value = false;
    }
}

function typeLabel(type: string): string {
    const map: Record<string, string> = { actif: 'Actif', passif: 'Passif', charge: 'Charge', produit: 'Produit', tresorerie: 'Trésorerie' };
    return map[type] || type || '—';
}

function typeBadgeClass(type: string): string {
    const map: Record<string, string> = {
        actif: 'bg-sky-50 text-sky-700 ring-sky-200',
        passif: 'bg-violet-50 text-violet-700 ring-violet-200',
        charge: 'bg-rose-50 text-rose-700 ring-rose-200',
        produit: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        tresorerie: 'bg-amber-50 text-amber-700 ring-amber-200',
    };
    return map[type] || 'bg-slate-100 text-slate-600 ring-slate-200';
}

function classeLabel(numero: string): string {
    const n = (numero || '').trim();
    if (!n) return '—';
    const labels: Record<string, string> = {
        '1': 'Classe 1 · Capitaux',
        '2': 'Classe 2 · Immobilisations',
        '3': 'Classe 3 · Stocks',
        '4': 'Classe 4 · Tiers',
        '5': 'Classe 5 · Trésorerie',
        '6': 'Classe 6 · Charges',
        '7': 'Classe 7 · Produits',
        '8': 'Classe 8 · HAO',
        '9': 'Classe 9 · Analytique',
    };
    return labels[n[0]] || 'Classe inconnue';
}

async function chargerLongueurGenerale(): Promise<void> {
    try {
        const response = await axiosInstance.get('/parametres-comptables');
        const data = response.data?.data ?? response.data;
        const len = Number(data?.longueur_compte_general);
        if (len && len >= 3 && len <= 15) longueurGenerale.value = len;
    } catch {
        // garde la valeur par défaut
    }
}

function changerParPage(delta: number): void {
    if (toutAfficher.value) return;
    const next = Math.min(maxParPage, Math.max(10, parPage.value + delta));
    if (next === parPage.value) return;
    parPage.value = next;
    void chargerComptes(1);
}

function basculerToutAfficher(): void {
    toutAfficher.value = !toutAfficher.value;
    void chargerComptes(1);
}

async function chargerComptes(page = meta.value.current_page): Promise<void> {
    if (abortController) abortController.abort();
    abortController = new AbortController();
    chargementEnCours.value = true;
    selection.value = [];
    try {
        const response = await axiosInstance.get('/api/parametres-comptables-gescom/all-comptes-standards', {
            params: {
                page,
                per_page: parPage.value,
                all: toutAfficher.value ? 1 : undefined,
                search: recherche.value.trim() || undefined,
                type: filtreType.value || undefined,
                classe: filtreClasse.value || undefined,
                categorie: filtreCategorie.value || undefined,
                origine: filtreOrigine.value || undefined,
            },
            signal: abortController.signal,
        });

        if (response.data?.success) {
            comptes.value = Array.isArray(response.data.data) ? response.data.data : [];
            const m = response.data.meta || {};
            meta.value = {
                current_page: Number(m.current_page || 1),
                per_page: Number(m.per_page || 10),
                total: Number(m.total || 0),
                last_page: Number(m.last_page || 1),
            };
            if (response.data.stats) {
                stats.value = {
                    total: Number(response.data.stats.total || 0),
                    personnels: Number(response.data.stats.personnels || 0),
                };
            }
        }
    } catch (error: any) {
        if (error?.name === 'CanceledError' || error?.code === 'ERR_CANCELED') return;
        console.error('Erreur lors du chargement des comptes:', error);
        (window as any).$toast?.error('Erreur lors du chargement du plan comptable');
    } finally {
        chargementEnCours.value = false;
    }
}

function allerPage(page: number): void {
    if (page < 1 || page > meta.value.last_page || page === meta.value.current_page) return;
    chargerComptes(page);
}

function reinitialiserFiltres(): void {
    recherche.value = '';
    filtreType.value = '';
    filtreClasse.value = '';
    filtreCategorie.value = '';
    filtreOrigine.value = '';
    categorieRecherche.value = '';
    fermerCategories();
}

watch(recherche, () => {
    if (rechercheTimer) clearTimeout(rechercheTimer);
    rechercheTimer = setTimeout(() => {
        chargerComptes(1);
    }, 300);
});

watch([filtreType, filtreClasse, filtreCategorie, filtreOrigine], () => {
    chargerComptes(1);
});

function onCategoriesUpdated(items: CategorieComptable[]): void {
    const disponibles = Array.isArray(items) ? items.filter((item) => !!item?.uuid) : [];
    categoriesComptables.value = disponibles;

    if (filtreCategorie.value && filtreCategorie.value !== 'aucune' && !disponibles.some((categorie) => categorie.uuid === filtreCategorie.value)) {
        filtreCategorie.value = '';
        categorieRecherche.value = '';
    }

    if (comptes.value.length > 0) {
        void chargerComptes(meta.value.current_page);
    }
}

async function chargerCategories(): Promise<void> {
    try {
        const response = await axiosInstance.get('/categorie-comptables');
        const items = Array.isArray(response.data?.data) ? response.data.data : [];
        onCategoriesUpdated(items);
    } catch (error) {
        console.error('Erreur lors du chargement des catégories comptables:', error);
    }
}

const categorieSelectionLabel = computed(() => {
    if (filtreCategorie.value === 'aucune') return 'Sans catégorie';
    if (!filtreCategorie.value) return '';
    const categorie = categoriesComptables.value.find((cat) => cat.uuid === filtreCategorie.value);
    return categorie ? `${categorie.code} · ${categorie.libelle}` : '';
});

const optionsCategorie = computed<OptionCategorie[]>(() => {
    const saisie = categorieRecherche.value.trim().toLowerCase();
    const labelSelectionne = categorieSelectionLabel.value.trim().toLowerCase();
    const requete = saisie && saisie !== labelSelectionne ? saisie : '';

    const options: OptionCategorie[] = [];

    if (!requete) {
        options.push({ value: '', label: 'Toutes les catégories' });
        options.push({ value: 'aucune', label: 'Sans catégorie' });
    } else if ('sans catégorie'.includes(requete) || 'aucune'.includes(requete)) {
        options.push({ value: 'aucune', label: 'Sans catégorie' });
    }

    for (const categorie of categoriesComptables.value) {
        const label = `${categorie.code} · ${categorie.libelle}`;
        const correspond =
            !requete ||
            categorie.code.toLowerCase().includes(requete) ||
            categorie.libelle.toLowerCase().includes(requete) ||
            label.toLowerCase().includes(requete);

        if (correspond) {
            options.push({ value: categorie.uuid || '', label, code: categorie.code });
        }
    }

    return options.slice(0, 60);
});

function ouvrirCategories(): void {
    categorieFiltreOuvert.value = true;
    categorieOptionActive.value = optionsCategorie.value.length > 0 ? 0 : -1;
}

function fermerCategories(): void {
    categorieFiltreOuvert.value = false;
    categorieOptionActive.value = -1;
}

function onCategorieInput(): void {
    categorieFiltreOuvert.value = true;
    categorieOptionActive.value = optionsCategorie.value.length > 0 ? 0 : -1;

    if (!categorieRecherche.value.trim() && filtreCategorie.value) {
        filtreCategorie.value = '';
    }
}

function choisirCategorie(option: OptionCategorie): void {
    filtreCategorie.value = option.value;
    categorieRecherche.value = option.value ? option.label : '';
    fermerCategories();
}

function effacerRechercheCategorie(): void {
    categorieRecherche.value = '';
    if (filtreCategorie.value) {
        filtreCategorie.value = '';
    }
    categorieFiltreOuvert.value = true;
    categorieOptionActive.value = 0;
}

function deplacerOptionCategorie(delta: number): void {
    if (!categorieFiltreOuvert.value) {
        ouvrirCategories();
        return;
    }

    const total = optionsCategorie.value.length;
    if (total === 0) {
        categorieOptionActive.value = -1;
        return;
    }

    const courant = categorieOptionActive.value < 0 ? (delta > 0 ? -1 : 0) : categorieOptionActive.value;
    categorieOptionActive.value = (courant + delta + total) % total;
}

function validerOptionCategorie(): void {
    if (!categorieFiltreOuvert.value) {
        ouvrirCategories();
        return;
    }

    const option = optionsCategorie.value[categorieOptionActive.value] ?? optionsCategorie.value[0];
    if (option) {
        choisirCategorie(option);
    }
}

function onDocumentPointerDown(event: Event): void {
    if (!categorieComboboxRef.value?.contains(event.target as Node)) {
        fermerCategories();
    }
}

function appliquerCaracteristiquesCategorie(categorie?: Pick<CategorieComptable, 'reporter_solde' | 'saisie_analytique'> | null): void {
    if (!categorie) return;
    form.value.reporter_solde = !!categorie.reporter_solde;
    form.value.saisie_analytique = !!categorie.saisie_analytique;
}

function onCategorieCompteChange(): void {
    categorieManuelle.value = true;
    const categorie = categoriesComptables.value.find((cat) => cat.uuid === form.value.categorie_comptable_uuid);
    appliquerCaracteristiquesCategorie(categorie);
}

function reinitialiserSuggestionCategorie(): void {
    if (categorieSuggestionTimer) {
        clearTimeout(categorieSuggestionTimer);
        categorieSuggestionTimer = null;
    }
    categorieSuggestionSeq++;
    derniereSuggestionCategorieNumero = '';
    categorieManuelle.value = false;
}

function doitDetecterCategorie(digits: string): boolean {
    if (!digits || categorieManuelle.value) return false;
    if (modeEdition.value && digits === numeroOriginal.value) return false;
    return true;
}

function planifierSuggestionCategorie(): void {
    if (categorieSuggestionTimer) clearTimeout(categorieSuggestionTimer);

    const digits = numeroNettoye(form.value.numero);
    if (!digits) {
        categorieSuggestionSeq++;
        derniereSuggestionCategorieNumero = '';
        if (!modeEdition.value && !categorieManuelle.value) {
            form.value.categorie_comptable_uuid = null;
        }
        return;
    }

    if (!doitDetecterCategorie(digits)) return;

    categorieSuggestionTimer = setTimeout(() => {
        categorieSuggestionTimer = null;
        void detecterCategorieCompte(digits);
    }, 250);
}

async function detecterCategorieCompte(numero: string, forcer = false): Promise<void> {
    const digits = numeroNettoye(numero);
    if (!doitDetecterCategorie(digits)) return;
    if (!forcer && digits === derniereSuggestionCategorieNumero) return;

    const sequence = ++categorieSuggestionSeq;
    derniereSuggestionCategorieNumero = digits;

    try {
        const response = await axiosInstance.get('/categorie-comptables/suggestion', {
            params: { numero: digits },
        });

        if (sequence !== categorieSuggestionSeq || !doitDetecterCategorie(digits)) return;

        const suggestion = response.data?.data;
        form.value.categorie_comptable_uuid = suggestion?.uuid ?? null;
        if (suggestion?.uuid) {
            appliquerCaracteristiquesCategorie(suggestion);
        }
    } catch {
        // La détection reste optionnelle : l'utilisateur peut choisir manuellement.
    }
}

function onLibelleInput(): void {
    erreurForm.value = '';
    doublon.value = null;
    if (verificationLibelleTimer) clearTimeout(verificationLibelleTimer);

    const libelle = form.value.libelle.trim();
    if (!libelle) return;

    verificationLibelleTimer = setTimeout(() => {
        verificationLibelleTimer = null;
        void verifierDoublonCompte(null, libelle, modeEdition.value ? numeroOriginal.value : null);
    }, 350);
}

function onLibelleBlur(): void {
    if (verificationLibelleTimer) {
        clearTimeout(verificationLibelleTimer);
        verificationLibelleTimer = null;
    }
    if (doublon.value) return;

    const libelle = form.value.libelle.trim();
    if (!libelle) return;

    void verifierDoublonCompte(null, libelle, modeEdition.value ? numeroOriginal.value : null);
}

function onNumeroInput(event: Event): void {
    const target = event.target as HTMLInputElement;
    form.value.numero = numeroNettoye(target.value, longueurGenerale.value || 20);
    numeroErreur.value = '';
    doublon.value = null;
    planifierVerificationNumero();
    planifierSuggestionCategorie();
}

function onNumeroBlur(): void {
    const digits = numeroNettoye(form.value.numero);
    if (!digits) return;

    if (verificationNumeroTimer) {
        clearTimeout(verificationNumeroTimer);
        verificationNumeroTimer = null;
    }
    if (categorieSuggestionTimer) {
        clearTimeout(categorieSuggestionTimer);
        categorieSuggestionTimer = null;
    }
    if (doublon.value) return;

    if (!modeEdition.value || digits !== numeroOriginal.value) {
        form.value.numero = padNumero(digits);
    } else {
        form.value.numero = digits;
    }

    const numeroFinal = form.value.numero;
    if (modeEdition.value && numeroFinal === numeroOriginal.value) {
        return;
    }

    void verifierDoublonCompte(numeroFinal, null, modeEdition.value ? numeroOriginal.value : null);
    void detecterCategorieCompte(numeroFinal, true);
}

function planifierVerificationNumero(): void {
    if (verificationNumeroTimer) clearTimeout(verificationNumeroTimer);

    const digits = numeroNettoye(form.value.numero);
    if (!digits) return;
    if (modeEdition.value && digits === numeroOriginal.value) return;
    if (!modeEdition.value && digits.length < longueurGenerale.value) return;

    verificationNumeroTimer = setTimeout(() => {
        const numeroAVerifier = padNumero(digits);
        if (modeEdition.value && numeroAVerifier === numeroOriginal.value) return;
        void verifierDoublonCompte(numeroAVerifier, null, modeEdition.value ? numeroOriginal.value : null);
    }, 350);
}

async function verifierDoublonCompte(numero: string | null, libelle: string | null, ignorerNumero: string | null = null): Promise<boolean> {
    const digits = numero !== null ? numeroNettoye(numero) : '';
    const libelleNettoye = libelle !== null ? libelle.trim() : '';
    if (!digits && !libelleNettoye) return false;

    const sequence = ++verificationNumeroSeq;
    verificationNumeroEnCours.value = true;

    try {
        const params: Record<string, string> = {};
        if (digits) params.numero = digits;
        if (libelleNettoye) params.libelle = libelleNettoye;
        if (ignorerNumero && numeroNettoye(ignorerNumero)) params.ignorer_numero = numeroNettoye(ignorerNumero);

        const response = await axiosInstance.get('/api/parametres-comptables-gescom/comptes-standards/verifier', {
            params,
        });

        if (sequence !== verificationNumeroSeq) return false;

        if (response.data?.existe_numero || response.data?.exists) {
            const compte = response.data?.compte || { numero: digits, libelle: '', type: '' };
            doublon.value = {
                numero: compte.numero,
                libelle: compte.libelle,
                type: compte.type,
                champ: 'numero',
            };
            return true;
        }

        if (response.data?.existe_libelle) {
            const compte = response.data?.doublon_libelle || { numero: '', libelle: libelleNettoye, type: '' };
            doublon.value = {
                numero: compte.numero,
                libelle: compte.libelle,
                type: compte.type,
                champ: 'libelle',
            };
            return true;
        }

        return false;
    } catch {
        return false;
    } finally {
        if (sequence === verificationNumeroSeq) {
            verificationNumeroEnCours.value = false;
        }
    }
}

function ouvrirModalAjout(): void {
    modeEdition.value = false;
    saveAndNew.value = false;
    numeroOriginal.value = '';
    if (verificationNumeroTimer) {
        clearTimeout(verificationNumeroTimer);
        verificationNumeroTimer = null;
    }
    if (verificationLibelleTimer) {
        clearTimeout(verificationLibelleTimer);
        verificationLibelleTimer = null;
    }
    erreurForm.value = '';
    numeroErreur.value = '';
    doublon.value = null;
    reinitialiserSuggestionCategorie();
    form.value = {
        numero: '',
        libelle: '',
        plan_standard_id: 2,
        plan_standard_uuid: null,
        reporter_solde: false,
        saisie_analytique: false,
        collectif: false,
        categorie_comptable_uuid: null,
    };
    modalVisible.value = true;
}

function modifierCompte(compte: Compte): void {
    modeEdition.value = true;
    const numeroCompte = numeroNettoye(compte.numero);
    numeroOriginal.value = numeroCompte;
    erreurForm.value = '';
    numeroErreur.value = '';
    doublon.value = null;
    if (verificationNumeroTimer) {
        clearTimeout(verificationNumeroTimer);
        verificationNumeroTimer = null;
    }
    if (verificationLibelleTimer) {
        clearTimeout(verificationLibelleTimer);
        verificationLibelleTimer = null;
    }
    if (categorieSuggestionTimer) {
        clearTimeout(categorieSuggestionTimer);
        categorieSuggestionTimer = null;
    }
    verificationNumeroSeq++;
    verificationNumeroEnCours.value = false;
    categorieSuggestionSeq++;
    derniereSuggestionCategorieNumero = '';
    categorieManuelle.value = false;
    form.value = {
        numero: numeroCompte,
        libelle: compte.libelle || '',
        plan_standard_id: (compte as any).plan_standard_id ?? 2,
        plan_standard_uuid: (compte as any).plan_standard_uuid ?? null,
        reporter_solde: !!compte.reporter_solde,
        saisie_analytique: !!compte.saisie_analytique,
        collectif: !!compte.collectif,
        categorie_comptable_uuid: compte.categorie_comptable_uuid ?? compte.categorie_comptable?.uuid ?? null,
    };
    modalVisible.value = true;
}

function fermerModal(): void {
    modalVisible.value = false;
    erreurForm.value = '';
    numeroErreur.value = '';
    if (verificationNumeroTimer) {
        clearTimeout(verificationNumeroTimer);
        verificationNumeroTimer = null;
    }
    if (verificationLibelleTimer) {
        clearTimeout(verificationLibelleTimer);
        verificationLibelleTimer = null;
    }
    if (categorieSuggestionTimer) {
        clearTimeout(categorieSuggestionTimer);
        categorieSuggestionTimer = null;
    }
    verificationNumeroSeq++;
    verificationNumeroEnCours.value = false;
    categorieSuggestionSeq++;
    derniereSuggestionCategorieNumero = '';
    categorieManuelle.value = false;
}

async function sauvegarderCompte(creerAutre: boolean | Event = false): Promise<void> {
    const autre = creerAutre === true;
    erreurForm.value = '';
    numeroErreur.value = '';
    doublon.value = null;

    const numeroSaisi = numeroNettoye(form.value.numero);
    const numero = modeEdition.value && numeroSaisi === numeroOriginal.value ? numeroSaisi : padNumero(numeroSaisi);
    form.value.numero = numero;

    if (!/^\d+$/.test(numero)) {
        numeroErreur.value = 'Le numéro doit contenir uniquement des chiffres.';
        return;
    }
    if (!form.value.libelle.trim()) {
        erreurForm.value = 'Le libellé est obligatoire.';
        return;
    }

    if (await verifierDoublonCompte(numero, form.value.libelle.trim(), modeEdition.value ? numeroOriginal.value : null)) {
        return;
    }

    if (!categorieManuelle.value) {
        const numeroChange = !modeEdition.value || numero !== numeroOriginal.value;
        if (numeroChange) {
            await detecterCategorieCompte(numero, true);
        }
    }

    sauvegardeEnCours.value = true;
    try {
        const payload = {
            plan_standard_id: form.value.plan_standard_id ?? 2,
            plan_standard_uuid: form.value.plan_standard_uuid,
            numero,
            libelle: form.value.libelle.trim(),
            reporter_solde: form.value.reporter_solde,
            saisie_analytique: form.value.saisie_analytique,
            collectif: form.value.collectif,
            categorie_comptable_uuid: form.value.categorie_comptable_uuid || null,
        };

        const url = modeEdition.value
            ? `/api/parametres-comptables-gescom/comptes-standards/${encodeURIComponent(numeroOriginal.value)}`
            : '/api/parametres-comptables-gescom/comptes-standards';

        const response = modeEdition.value ? await axiosInstance.put(url, payload) : await axiosInstance.post(url, payload);

        if (response.data?.success) {
            if (modeEdition.value) {
                numeroOriginal.value = numero;
                categorieManuelle.value = false;
                derniereSuggestionCategorieNumero = '';
            }
            (window as any).$toast?.success(response.data.message || (modeEdition.value ? 'Compte modifié.' : 'Compte créé.'));
            await chargerComptes(modeEdition.value ? meta.value.current_page : 1);
            if (!modeEdition.value && autre) {
                reinitialiserSuggestionCategorie();
                form.value = {
                    numero: '',
                    libelle: '',
                    plan_standard_id: 2,
                    plan_standard_uuid: null,
                    reporter_solde: false,
                    saisie_analytique: false,
                    collectif: false,
                    categorie_comptable_uuid: null,
                };
                numeroErreur.value = '';
                erreurForm.value = '';
                doublon.value = null;
                // focus numéro
                requestAnimationFrame(() => {
                    const el = document.getElementById('numero') as HTMLInputElement | null;
                    el?.focus();
                });
            } else {
                fermerModal();
            }
        } else {
            erreurForm.value = response.data?.message || 'Une erreur est survenue.';
        }
    } catch (error: any) {
        const data = error?.response?.data;
        if (error?.response?.status === 409 && data?.code === 'duplicate') {
            doublon.value = {
                ...(data.existing || { numero: form.value.numero, libelle: form.value.libelle.trim(), type: '' }),
                champ: data.field || data.existing?.champ || 'numero',
            };
            return;
        }
        if (error?.response?.status === 422 && data?.errors) {
            const first = Object.values(data.errors).flat()[0];
            erreurForm.value = typeof first === 'string' ? first : data.message || 'Données invalides.';
            return;
        }
        erreurForm.value = data?.message || 'Erreur lors de la sauvegarde du compte.';
    } finally {
        sauvegardeEnCours.value = false;
    }
}

function fermerDoublon(): void {
    doublon.value = null;
}

function demanderSuppression(compte: Compte): void {
    compteASupprimer.value = compte;
    modalSuppressionVisible.value = true;
}

function annulerSuppression(): void {
    compteASupprimer.value = null;
    modalSuppressionVisible.value = false;
}

async function confirmerSuppression(): Promise<void> {
    if (!compteASupprimer.value) return;
    suppressionEnCours.value = true;
    try {
        const response = await axiosInstance.delete(
            `/api/parametres-comptables-gescom/comptes-standards/${encodeURIComponent(compteASupprimer.value.numero)}`,
        );
        if (response.data?.success) {
            (window as any).$toast?.success(response.data.message || 'Compte supprimé.');
            annulerSuppression();
            const targetPage = comptes.value.length === 1 && meta.value.current_page > 1 ? meta.value.current_page - 1 : meta.value.current_page;
            await chargerComptes(targetPage);
        } else {
            (window as any).$toast?.error(response.data?.message || 'Suppression impossible.');
        }
    } catch (error: any) {
        (window as any).$toast?.error(error?.response?.data?.message || 'Erreur lors de la suppression.');
    } finally {
        suppressionEnCours.value = false;
    }
}

onBeforeUnmount(() => {
    annulerAppui();
    annulerAppuiTout();
    document.removeEventListener('pointerdown', onDocumentPointerDown);
});

onMounted(async () => {
    document.addEventListener('pointerdown', onDocumentPointerDown);
    await Promise.all([chargerLongueurGenerale(), chargerCategories()]);
    await chargerComptes(1);
});
</script>
