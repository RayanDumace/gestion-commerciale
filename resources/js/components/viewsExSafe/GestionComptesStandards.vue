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
                                <h1 class="mt-1 text-xl font-bold tracking-tight sm:text-2xl">Plan comptable</h1>
                                <p class="mt-1 text-sm text-emerald-50/85">Gérez le plan comptable standard selon les normes SYCOHADA.</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="chargerComptes"
                                class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/15"
                            >
                                <RefreshCw class="h-4 w-4" :class="chargementEnCours ? 'animate-spin' : ''" />
                                Actualiser
                            </button>
                            <button
                                type="button"
                                @click="ouvrirModalAjout"
                                class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm transition hover:bg-emerald-50"
                            >
                                <Plus class="h-4 w-4" />
                                Nouveau compte
                            </button>
                        </div>
                    </div>
                </div>
            </header>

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
                <div class="border-b border-slate-200 bg-slate-50/70 p-4">
                    <div class="flex flex-col gap-3 xl:flex-row xl:items-end">
                        <div class="min-w-0 flex-1">
                            <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Recherche</label>
                            <div class="relative">
                                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                <input
                                    v-model="recherche"
                                    type="text"
                                    placeholder="Numéro ou libellé du compte…"
                                    class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-3 pl-9 text-sm text-slate-800 shadow-sm transition outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/15"
                                />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:w-auto">
                            <div>
                                <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Type</label>
                                <select
                                    v-model="filtreType"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/15"
                                >
                                    <option value="">Tous les types</option>
                                    <option value="actif">Actif</option>
                                    <option value="passif">Passif</option>
                                    <option value="charge">Charge</option>
                                    <option value="produit">Produit</option>
                                    <option value="tresorerie">Trésorerie</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[11px] font-bold tracking-wide text-slate-500 uppercase">Origine</label>
                                <select
                                    v-model="filtreOrigine"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/15"
                                >
                                    <option value="">Tous les comptes</option>
                                    <option value="personnel">Mes comptes (personnels)</option>
                                    <option value="standard">Comptes standard</option>
                                </select>
                            </div>
                            <div class="col-span-2 flex items-end sm:col-span-1">
                                <button
                                    type="button"
                                    @click="reinitialiserFiltres"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                                >
                                    <RotateCcw class="h-4 w-4" />
                                    Réinitialiser
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
                    <p class="text-sm text-slate-600">
                        <span class="font-semibold text-slate-900">{{ meta.total }}</span> compte(s)
                        <span class="text-slate-400">·</span>
                        <span class="text-slate-500">page {{ meta.current_page }} / {{ meta.last_page }}</span>
                    </p>
                    <p class="hidden text-xs text-slate-400 sm:block">Affichage optimisé · 10 par page</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 bg-white text-left">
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
                                    <td class="px-4 py-3"><div class="h-4 w-20 rounded bg-slate-100"></div></td>
                                    <td class="px-4 py-3"><div class="h-4 w-56 rounded bg-slate-100"></div></td>
                                    <td class="px-4 py-3"><div class="h-4 w-24 rounded bg-slate-100"></div></td>
                                    <td class="px-4 py-3"><div class="h-5 w-20 rounded-full bg-slate-100"></div></td>
                                    <td class="px-4 py-3"><div class="h-5 w-20 rounded-full bg-slate-100"></div></td>
                                    <td class="px-4 py-3"><div class="ml-auto h-8 w-20 rounded bg-slate-100"></div></td>
                                </tr>
                            </template>

                            <tr v-else-if="comptes.length === 0">
                                <td colspan="6" class="px-4 py-14 text-center">
                                    <div class="mx-auto flex max-w-sm flex-col items-center">
                                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                            <SearchX class="h-6 w-6" />
                                        </div>
                                        <p class="mt-3 text-sm font-semibold text-slate-800">Aucun compte trouvé</p>
                                        <p class="mt-1 text-sm text-slate-500">Ajustez vos filtres ou créez un compte personnel.</p>
                                    </div>
                                </td>
                            </tr>

                            <tr v-else v-for="compte in comptes" :key="compteKey(compte)" class="transition-colors hover:bg-emerald-50/40">
                                <td class="px-4 py-3">
                                    <span
                                        class="inline-flex rounded-lg bg-slate-900 px-2.5 py-1 font-mono text-xs font-bold tracking-wide text-white"
                                        >{{ compte.numero }}</span
                                    >
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-800">{{ compte.libelle }}</p>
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
                                        <span class="h-1.5 w-1.5 rounded-full" :class="compte.created_by ? 'bg-emerald-500' : 'bg-slate-400'"></span>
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
                <div class="flex flex-col gap-3 border-t border-slate-200 bg-slate-50/50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">
                        Affichage de <span class="font-semibold text-slate-700">{{ rangeStart }}</span> à
                        <span class="font-semibold text-slate-700">{{ rangeEnd }}</span> sur
                        <span class="font-semibold text-slate-700">{{ meta.total }}</span>
                    </p>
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
                                    maxlength="20"
                                    placeholder="Ex : 601"
                                    :disabled="modeEdition"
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
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm transition outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/15"
                                />
                                <p class="mt-1.5 text-xs text-slate-500">Description claire et lisible du compte.</p>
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
                                <h3 class="text-base font-bold text-slate-900">Compte déjà existant</h3>
                                <p class="mt-2 text-sm text-slate-600">
                                    Ce numéro de compte existe déjà. Choisissez un autre numéro pour éviter les doublons.
                                </p>
                                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                                    <p class="text-[10px] font-bold tracking-wide text-slate-400 uppercase">Compte existant</p>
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
    ChevronLeft,
    ChevronRight,
    Hash,
    Layers,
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
import { computed, onMounted, ref, watch } from 'vue';

type Compte = {
    id?: number;
    numero: string;
    libelle: string;
    type: string;
    niveau?: number | null;
    created_by?: number | null;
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
const modeEdition = ref(false);
const compteASupprimer = ref<Compte | null>(null);

const recherche = ref('');
const filtreType = ref('');
const filtreOrigine = ref('');

const longueurGenerale = ref<number>(8);

const form = ref<{ numero: string; libelle: string; plan_standard_id: number | null; plan_standard_uuid: string | null }>({
    numero: '',
    libelle: '',
    plan_standard_id: 2,
    plan_standard_uuid: null,
});

const erreurForm = ref('');
const numeroErreur = ref('');
const doublon = ref<Compte | null>(null);
const saveAndNew = ref(false);
const verificationNumeroEnCours = ref(false);

let rechercheTimer: ReturnType<typeof setTimeout> | null = null;
let abortController: AbortController | null = null;
let verificationNumeroTimer: ReturnType<typeof setTimeout> | null = null;
let verificationNumeroSeq = 0;

const numeroNettoye = (value: string): string => value.replace(/\D/g, '').slice(0, 20);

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

async function chargerComptes(page = meta.value.current_page): Promise<void> {
    if (abortController) abortController.abort();
    abortController = new AbortController();
    chargementEnCours.value = true;
    try {
        const response = await axiosInstance.get('/api/parametres-comptables-gescom/all-comptes-standards', {
            params: {
                page,
                per_page: 10,
                search: recherche.value.trim() || undefined,
                type: filtreType.value || undefined,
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
    filtreOrigine.value = '';
}

watch(recherche, () => {
    if (rechercheTimer) clearTimeout(rechercheTimer);
    rechercheTimer = setTimeout(() => {
        chargerComptes(1);
    }, 300);
});

watch([filtreType, filtreOrigine], () => {
    chargerComptes(1);
});

function onNumeroInput(event: Event): void {
    const target = event.target as HTMLInputElement;
    form.value.numero = numeroNettoye(target.value);
    numeroErreur.value = '';
    doublon.value = null;
    if (!modeEdition.value) {
        planifierVerificationNumero();
    }
}

function onNumeroBlur(): void {
    const digits = numeroNettoye(form.value.numero);
    if (!digits) return;
    if (!modeEdition.value) {
        form.value.numero = padNumero(digits);
        if (verificationNumeroTimer) {
            clearTimeout(verificationNumeroTimer);
            verificationNumeroTimer = null;
        }
        void verifierCompteNumero(form.value.numero);
    } else {
        form.value.numero = digits;
    }
}

function planifierVerificationNumero(): void {
    if (modeEdition.value) return;
    if (verificationNumeroTimer) clearTimeout(verificationNumeroTimer);

    const digits = numeroNettoye(form.value.numero);
    if (!digits || digits.length < longueurGenerale.value) return;

    verificationNumeroTimer = setTimeout(() => {
        void verifierCompteNumero(padNumero(digits));
    }, 350);
}

async function verifierCompteNumero(numero: string): Promise<boolean> {
    const digits = numeroNettoye(numero);
    if (!digits || modeEdition.value) return false;

    const sequence = ++verificationNumeroSeq;
    verificationNumeroEnCours.value = true;

    try {
        const response = await axiosInstance.get('/api/parametres-comptables-gescom/comptes-standards/verifier', {
            params: { numero: digits },
        });

        if (sequence !== verificationNumeroSeq) return false;

        const compte = response.data?.compte;
        if (response.data?.exists && compte) {
            doublon.value = compte;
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
    erreurForm.value = '';
    numeroErreur.value = '';
    doublon.value = null;
    form.value = { numero: '', libelle: '', plan_standard_id: 2, plan_standard_uuid: null };
    modalVisible.value = true;
}

function modifierCompte(compte: Compte): void {
    modeEdition.value = true;
    erreurForm.value = '';
    numeroErreur.value = '';
    doublon.value = null;
    form.value = {
        numero: numeroNettoye(compte.numero),
        libelle: compte.libelle || '',
        plan_standard_id: (compte as any).plan_standard_id ?? 2,
        plan_standard_uuid: (compte as any).plan_standard_uuid ?? null,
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
    verificationNumeroSeq++;
    verificationNumeroEnCours.value = false;
}

async function sauvegarderCompte(creerAutre: boolean | Event = false): Promise<void> {
    const autre = creerAutre === true;
    erreurForm.value = '';
    numeroErreur.value = '';
    doublon.value = null;

    const numero = modeEdition.value ? numeroNettoye(form.value.numero) : padNumero(form.value.numero);
    form.value.numero = numero;

    if (!/^\d+$/.test(numero)) {
        numeroErreur.value = 'Le numéro doit contenir uniquement des chiffres.';
        return;
    }
    if (!form.value.libelle.trim()) {
        erreurForm.value = 'Le libellé est obligatoire.';
        return;
    }

    if (!modeEdition.value && (await verifierCompteNumero(numero))) {
        return;
    }

    sauvegardeEnCours.value = true;
    try {
        const payload = {
            plan_standard_id: form.value.plan_standard_id ?? 2,
            plan_standard_uuid: form.value.plan_standard_uuid,
            numero,
            libelle: form.value.libelle.trim(),
        };

        const url = modeEdition.value
            ? `/api/parametres-comptables-gescom/comptes-standards/${encodeURIComponent(numero)}`
            : '/api/parametres-comptables-gescom/comptes-standards';

        const response = modeEdition.value ? await axiosInstance.put(url, payload) : await axiosInstance.post(url, payload);

        if (response.data?.success) {
            (window as any).$toast?.success(response.data.message || (modeEdition.value ? 'Compte modifié.' : 'Compte créé.'));
            await chargerComptes(modeEdition.value ? meta.value.current_page : 1);
            if (!modeEdition.value && autre) {
                form.value = { numero: '', libelle: '', plan_standard_id: 2, plan_standard_uuid: null };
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
            doublon.value = data.existing || { numero: form.value.numero, libelle: '', type: '' };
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

onMounted(async () => {
    await chargerLongueurGenerale();
    await chargerComptes(1);
});
</script>
