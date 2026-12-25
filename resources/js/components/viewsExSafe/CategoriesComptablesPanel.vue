<template>
    <div>
        <section class="rounded-3xl border border-slate-200/80 bg-white/90 p-5 shadow-sm backdrop-blur sm:p-6">
            <div class="flex flex-col gap-4 border-b border-slate-100 pb-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-violet-50 text-violet-700 ring-1 ring-violet-100">
                        <FolderTree class="h-5 w-5" />
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Catégories comptables</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Gérez les catégories utilisées dans votre plan comptable. Les catégories système restent inchangées.
                        </p>
                    </div>
                </div>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative w-full sm:w-72">
                        <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input v-model="categorySearch" type="text" placeholder="Rechercher (code, libellé, nature...)" class="field-input !pl-9" />
                    </div>
                    <button
                        type="button"
                        @click="openResetModal"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:border-amber-200 hover:bg-amber-50 hover:text-amber-700"
                        title="Réinitialiser les catégories et rattachements par défaut"
                    >
                        <RotateCcw class="h-4 w-4" />
                        Par défaut
                    </button>
                    <button
                        type="button"
                        @click="openCreateCategory"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800"
                    >
                        <Plus class="h-4 w-4" />
                        Nouvelle catégorie
                    </button>
                </div>
            </div>

            <div
                v-if="categoryFeedback"
                class="mt-4 rounded-xl px-3 py-2 text-xs"
                :class="
                    categoryFeedback.type === 'success'
                        ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'
                        : 'bg-rose-50 text-rose-700 ring-1 ring-rose-200'
                "
            >
                {{ categoryFeedback.text }}
            </div>

            <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200">
                <div class="overflow-x-auto">
                    <table class="min-w-[980px] table-fixed divide-y divide-slate-200">
                        <thead class="bg-slate-50/80">
                            <tr>
                                <th class="w-24 px-4 py-3 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Code</th>
                                <th class="px-4 py-3 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Libellé</th>
                                <th
                                    class="hidden w-32 px-4 py-3 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase lg:table-cell"
                                >
                                    Nature
                                </th>
                                <th
                                    class="hidden w-48 px-4 py-3 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase md:table-cell"
                                >
                                    Compte de base
                                </th>
                                <th class="w-24 px-4 py-3 text-center text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Comptes</th>
                                <th
                                    class="hidden w-24 px-4 py-3 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase sm:table-cell"
                                >
                                    Statut
                                </th>
                                <th class="w-32 px-4 py-3 text-right text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="cat in filteredCategories" :key="cat.id" class="transition hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-semibold text-slate-700">{{
                                        cat.code
                                    }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-medium text-slate-800">{{ cat.libelle }}</span>
                                        <span
                                            v-if="cat.is_system"
                                            class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700 ring-1 ring-amber-200"
                                            >Système</span
                                        >
                                        <span
                                            v-if="cat.reporter_solde"
                                            class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 ring-1 ring-emerald-200"
                                            >Report solde</span
                                        >
                                        <span
                                            v-if="cat.saisie_analytique"
                                            class="inline-flex items-center rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700 ring-1 ring-sky-200"
                                            >Saisie analytique</span
                                        >
                                        <span class="text-xs text-slate-400 md:hidden">
                                            · {{ natureLabel(cat.nature) }} · Base {{ cat.compte_base_numero || '—' }}
                                        </span>
                                        <span class="text-xs text-slate-400 lg:hidden"> · {{ natureLabel(cat.nature) }}</span>
                                    </div>
                                </td>
                                <td class="hidden px-4 py-3 text-sm text-slate-500 lg:table-cell">{{ natureLabel(cat.nature) }}</td>
                                <td class="hidden px-4 py-3 md:table-cell">
                                    <div v-if="cat.compte_base_numero" class="min-w-0">
                                        <p class="font-mono text-xs font-bold text-slate-700">{{ cat.compte_base_numero }}</p>
                                        <p class="truncate text-[11px] text-slate-400">{{ cat.compte_base?.libelle || 'Compte introuvable' }}</p>
                                    </div>
                                    <span v-else class="text-xs text-slate-400">—</span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <button
                                        type="button"
                                        @click="openAccountsModal(cat)"
                                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700"
                                        title="Gérer les comptes rattachés à cette catégorie"
                                    >
                                        <ListChecks class="h-3.5 w-3.5" />
                                        {{ cat.comptes_count ?? 0 }}
                                    </button>
                                </td>
                                <td class="hidden px-4 py-3 sm:table-cell">
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                        :class="
                                            cat.is_active
                                                ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'
                                                : 'bg-slate-100 text-slate-500 ring-1 ring-slate-200'
                                        "
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full" :class="cat.is_active ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                                        {{ cat.is_active ? 'Actif' : 'Inactif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <button
                                            type="button"
                                            @click="editCategory(cat)"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700"
                                            :title="cat.is_system ? 'Modifier le compte de base' : 'Modifier'"
                                        >
                                            <Pencil class="h-3.5 w-3.5" />
                                        </button>
                                        <button
                                            type="button"
                                            @click="removeCategory(cat)"
                                            :disabled="cat.is_system || deletingCategoryId === cat.id"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 disabled:cursor-not-allowed disabled:opacity-40"
                                            :title="cat.is_system ? 'Catégorie système (non supprimable)' : 'Supprimer'"
                                        >
                                            <Loader2 v-if="deletingCategoryId === cat.id" class="h-3.5 w-3.5 animate-spin" />
                                            <Trash2 v-else class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!filteredCategories.length && !loadingCategories">
                                <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">
                                    {{ categorySearch ? 'Aucune catégorie ne correspond à la recherche.' : 'Aucune catégorie comptable.' }}
                                </td>
                            </tr>
                            <tr v-if="loadingCategories">
                                <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">Chargement des catégories...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Modal catégorie -->
        <Teleport to="body">
            <Transition name="fade">
                <div
                    v-if="showCategoryModal"
                    class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
                    @click.self="closeCategoryModal"
                >
                    <div class="w-full max-w-lg rounded-3xl border border-slate-200 bg-white shadow-2xl">
                        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                            <div>
                                <p class="text-[11px] font-semibold tracking-[0.16em] text-slate-400 uppercase">
                                    {{ categoryForm.id ? 'Modification' : 'Création' }}
                                </p>
                                <h3 class="mt-1 text-lg font-bold text-slate-900">
                                    {{
                                        categoryForm.id
                                            ? categoryForm.is_system
                                                ? 'Paramètres de la catégorie'
                                                : 'Modifier la catégorie'
                                            : 'Nouvelle catégorie'
                                    }}
                                </h3>
                                <p class="mt-1 text-sm text-slate-500">
                                    {{
                                        categoryForm.is_system
                                            ? 'Catégorie système : code, libellé et nature restent inchangés. Le compte de base et les caractéristiques sont modifiables.'
                                            : 'Les catégories système (OHADA/classes) sont protégées.'
                                    }}
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="closeCategoryModal"
                                class="rounded-xl p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>

                        <div class="space-y-4 px-6 py-5">
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div class="space-y-1.5">
                                    <label class="text-xs font-bold tracking-wide text-slate-500 uppercase"
                                        >Code <span v-if="!categoryForm.is_system" class="text-rose-500">*</span></label
                                    >
                                    <input
                                        v-model="categoryForm.code"
                                        type="text"
                                        placeholder="Ex : CL10"
                                        class="field-input font-mono uppercase disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500"
                                        :disabled="categoryForm.is_system"
                                    />
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-xs font-bold tracking-wide text-slate-500 uppercase">Nature</label>
                                    <select
                                        v-model="categoryForm.nature"
                                        class="field-input disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500"
                                        :disabled="categoryForm.is_system"
                                    >
                                        <option value="">— Sélectionner —</option>
                                        <option value="actif">Actif</option>
                                        <option value="passif">Passif</option>
                                        <option value="charge">Charge</option>
                                        <option value="produit">Produit</option>
                                        <option value="tresorerie">Trésorerie</option>
                                        <option value="mixte">Mixte / Tiers</option>
                                        <option value="analytique">Analytique</option>
                                        <option value="special">Spécial</option>
                                    </select>
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold tracking-wide text-slate-500 uppercase"
                                    >Libellé <span v-if="!categoryForm.is_system" class="text-rose-500">*</span></label
                                >
                                <input
                                    v-model="categoryForm.libelle"
                                    type="text"
                                    placeholder="Ex : Comptes de liaison"
                                    class="field-input disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500"
                                    :disabled="categoryForm.is_system"
                                />
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold tracking-wide text-slate-500 uppercase">Compte de base</label>
                                <select v-model="categoryForm.compte_base_numero" class="field-input">
                                    <option value="">{{ loadingComptesReference ? 'Chargement des comptes…' : '— Aucun compte de base —' }}</option>
                                    <option v-for="compte in comptesReference" :key="compte.numero" :value="compte.numero">
                                        {{ compte.numero }} · {{ compte.libelle }}
                                    </option>
                                </select>
                                <p class="text-xs text-slate-500">Compte de référence utilisé pour rattacher les comptes de cette catégorie.</p>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                                <p class="text-xs font-bold tracking-wide text-slate-600 uppercase">Caractéristiques des comptes</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    Les comptes rattachés à cette catégorie héritent automatiquement de ces options.
                                </p>
                                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <label
                                        class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 transition hover:border-emerald-200 hover:bg-emerald-50/40"
                                    >
                                        <input v-model="categoryForm.reporter_solde" type="checkbox" class="peer sr-only" />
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
                                        class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 transition hover:border-emerald-200 hover:bg-emerald-50/40"
                                    >
                                        <input v-model="categoryForm.saisie_analytique" type="checkbox" class="peer sr-only" />
                                        <span
                                            class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md border border-slate-300 bg-white text-transparent transition peer-checked:border-emerald-600 peer-checked:bg-emerald-600 peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-emerald-500/20"
                                        >
                                            <Check class="h-3.5 w-3.5" />
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-semibold text-slate-900">Saisie analytique</span>
                                            <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">
                                                Active la ventilation analytique sur les comptes rattachés.
                                            </span>
                                        </span>
                                    </label>
                                </div>
                            </div>

                            <label v-if="!categoryForm.is_system" class="flex items-center gap-2 text-sm text-slate-700">
                                <input
                                    v-model="categoryForm.is_active"
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                />
                                Catégorie active
                            </label>

                            <div
                                v-if="categoryModalFeedback"
                                class="rounded-xl px-3 py-2 text-xs"
                                :class="
                                    categoryModalFeedback.type === 'success'
                                        ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'
                                        : 'bg-rose-50 text-rose-700 ring-1 ring-rose-200'
                                "
                            >
                                {{ categoryModalFeedback.text }}
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 border-t border-slate-100 px-6 py-4">
                            <button
                                type="button"
                                @click="closeCategoryModal"
                                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                            >
                                Annuler
                            </button>
                            <button
                                type="button"
                                @click="saveCategory"
                                :disabled="savingCategory"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60"
                            >
                                <Loader2 v-if="savingCategory" class="h-4 w-4 animate-spin" />
                                <Save v-else class="h-4 w-4" />
                                {{ categoryForm.id ? 'Mettre à jour' : 'Ajouter' }}
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Modal comptes rattachés à une catégorie -->
        <Teleport to="body">
            <Transition name="fade">
                <div
                    v-if="showAccountsModal"
                    class="fixed inset-0 z-[1250] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
                    @click.self="fermerModalComptes"
                >
                    <div class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl">
                        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                            <div>
                                <p class="text-[11px] font-semibold tracking-[0.16em] text-slate-400 uppercase">Rattachement des comptes</p>
                                <h3 class="mt-1 text-lg font-bold text-slate-900">{{ accountsCategory?.code }} · {{ accountsCategory?.libelle }}</h3>
                                <p class="mt-1 text-sm text-slate-500">
                                    Modifiez les comptes rattachés à cette catégorie. Un compte déplacé vers cette catégorie est retiré de son
                                    ancienne catégorie.
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="fermerModalComptes"
                                class="rounded-xl p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>

                        <div class="flex-1 space-y-5 overflow-y-auto px-6 py-5">
                            <div>
                                <div class="flex items-center justify-between gap-3">
                                    <label class="text-xs font-bold tracking-wide text-slate-500 uppercase">Comptes rattachés</label>
                                    <span
                                        class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200"
                                    >
                                        {{ linkedNumeros.length }} compte(s)
                                    </span>
                                </div>
                                <div
                                    v-if="accountsLoading"
                                    class="mt-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-6 text-center text-sm text-slate-500"
                                >
                                    Chargement des comptes rattachés...
                                </div>
                                <div
                                    v-else-if="linkedComptes.length === 0"
                                    class="mt-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 px-4 py-6 text-center text-sm text-slate-500"
                                >
                                    Aucun compte rattaché. Recherchez un compte ci-dessous pour l’ajouter.
                                </div>
                                <div v-else class="mt-3 max-h-48 space-y-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/50 p-2">
                                    <div
                                        v-for="compte in linkedComptes"
                                        :key="compte.numero"
                                        class="flex items-center justify-between gap-3 rounded-lg bg-white px-3 py-2 shadow-sm ring-1 ring-slate-100"
                                    >
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-slate-800">
                                                <span class="font-mono">{{ compte.numero }}</span> · {{ compte.libelle }}
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            @click="retirerCompte(compte.numero)"
                                            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-400 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600"
                                            title="Retirer de la catégorie"
                                        >
                                            <X class="h-4 w-4" />
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label for="recherche-comptes-rattachement" class="text-xs font-bold tracking-wide text-slate-500 uppercase">
                                    Ajouter un compte
                                </label>
                                <div class="relative mt-2">
                                    <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                    <input
                                        id="recherche-comptes-rattachement"
                                        v-model="accountSearch"
                                        type="text"
                                        placeholder="Rechercher par numéro ou libellé…"
                                        class="field-input !pl-9"
                                        @input="onAccountSearchInput"
                                    />
                                </div>
                                <div class="mt-3 max-h-64 overflow-y-auto rounded-xl border border-slate-200">
                                    <div v-if="accountSearchLoading" class="px-4 py-5 text-center text-sm text-slate-500">
                                        Recherche des comptes...
                                    </div>
                                    <div v-else-if="accountSearchResults.length === 0" class="px-4 py-5 text-center text-sm text-slate-500">
                                        Aucun compte ne correspond à la recherche.
                                    </div>
                                    <ul v-else class="divide-y divide-slate-100">
                                        <li v-for="compte in accountSearchResults" :key="compte.numero">
                                            <button
                                                type="button"
                                                @click="toggleRattachement(compte)"
                                                class="flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left transition hover:bg-slate-50"
                                            >
                                                <span class="min-w-0">
                                                    <span class="block truncate text-sm text-slate-800">
                                                        <span class="font-mono font-semibold">{{ compte.numero }}</span> · {{ compte.libelle }}
                                                    </span>
                                                    <span
                                                        v-if="compte.categorie_comptable?.libelle"
                                                        class="mt-0.5 block truncate text-[11px] text-slate-400"
                                                    >
                                                        Catégorie actuelle : {{ compte.categorie_comptable.code }} ·
                                                        {{ compte.categorie_comptable.libelle }}
                                                    </span>
                                                </span>
                                                <span
                                                    class="inline-flex shrink-0 items-center gap-1 rounded-lg px-2.5 py-1 text-[11px] font-semibold transition"
                                                    :class="
                                                        estRattache(compte.numero)
                                                            ? 'bg-emerald-600 text-white'
                                                            : 'border border-slate-200 bg-white text-slate-600'
                                                    "
                                                >
                                                    <Check v-if="estRattache(compte.numero)" class="h-3.5 w-3.5" />
                                                    {{ estRattache(compte.numero) ? 'Rattaché' : 'Ajouter' }}
                                                </span>
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <div
                                v-if="accountsFeedback"
                                class="rounded-xl px-3 py-2 text-xs"
                                :class="
                                    accountsFeedback.type === 'success'
                                        ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'
                                        : 'bg-rose-50 text-rose-700 ring-1 ring-rose-200'
                                "
                            >
                                {{ accountsFeedback.text }}
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 border-t border-slate-100 px-6 py-4">
                            <button
                                type="button"
                                @click="fermerModalComptes"
                                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                            >
                                Annuler
                            </button>
                            <button
                                type="button"
                                @click="enregistrerComptes"
                                :disabled="accountsSaving || accountsLoading"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60"
                            >
                                <Loader2 v-if="accountsSaving" class="h-4 w-4 animate-spin" />
                                <Save v-else class="h-4 w-4" />
                                Enregistrer les rattachements
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Modal réinitialisation -->
        <Teleport to="body">
            <Transition name="fade">
                <div
                    v-if="showResetModal"
                    class="fixed inset-0 z-[1300] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
                    @click.self="closeResetModal"
                >
                    <div class="w-full max-w-md rounded-3xl border border-amber-200 bg-white shadow-2xl">
                        <div class="p-6">
                            <div class="flex items-start gap-4">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                                    <AlertTriangle class="h-5 w-5" />
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">Réinitialiser aux paramètres par défaut ?</h3>
                                    <p class="mt-2 text-sm text-slate-600">
                                        Les catégories personnalisées seront supprimées, les catégories système et leurs comptes de base seront
                                        restaurés, puis les comptes du plan comptable seront rattachés selon les règles par défaut.
                                    </p>
                                </div>
                            </div>
                            <div v-if="resetModalFeedback" class="mt-4 rounded-xl bg-rose-50 px-3 py-2 text-xs text-rose-700 ring-1 ring-rose-200">
                                {{ resetModalFeedback }}
                            </div>
                            <div class="mt-6 flex justify-end gap-3">
                                <button
                                    type="button"
                                    @click="closeResetModal"
                                    :disabled="resettingCategories"
                                    class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-50"
                                >
                                    Annuler
                                </button>
                                <button
                                    type="button"
                                    @click="confirmerReinitialisation"
                                    :disabled="resettingCategories"
                                    class="inline-flex items-center gap-2 rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-amber-700 disabled:opacity-50"
                                >
                                    <Loader2 v-if="resettingCategories" class="h-4 w-4 animate-spin" />
                                    <RotateCcw v-else class="h-4 w-4" />
                                    Réinitialiser
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { AlertTriangle, Check, FolderTree, ListChecks, Loader2, Pencil, Plus, RotateCcw, Save, Search, Trash2, X } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

type CategorieComptable = {
    id: number;
    uuid?: string;
    code: string;
    libelle: string;
    nature?: string | null;
    compte_base_numero?: string | null;
    compte_base?: { id?: number; numero?: string; libelle?: string } | null;
    reporter_solde?: boolean;
    saisie_analytique?: boolean;
    comptes_count?: number;
    is_system: boolean;
    is_active: boolean;
};

type CompteOption = {
    id?: number;
    numero: string;
    libelle: string;
    type?: string;
    categorie_comptable_uuid?: string | null;
    categorie_comptable?: { code?: string; libelle?: string } | null;
};

const emit = defineEmits<{
    updated: [categories: CategorieComptable[]];
}>();

const categories = ref<CategorieComptable[]>([]);
const loadingCategories = ref(false);
const savingCategory = ref(false);
const deletingCategoryId = ref<number | null>(null);
const categoryFeedback = ref<{ type: 'success' | 'error'; text: string } | null>(null);
const categoryModalFeedback = ref<{ type: 'success' | 'error'; text: string } | null>(null);
const showCategoryModal = ref(false);
const categorySearch = ref('');
const categoryForm = ref<{
    id: number | null;
    code: string;
    libelle: string;
    nature: string;
    compte_base_numero: string;
    reporter_solde: boolean;
    saisie_analytique: boolean;
    is_active: boolean;
    is_system: boolean;
}>({
    id: null,
    code: '',
    libelle: '',
    nature: '',
    compte_base_numero: '',
    reporter_solde: false,
    saisie_analytique: false,
    is_active: true,
    is_system: false,
});

const comptesReference = ref<CompteOption[]>([]);
const loadingComptesReference = ref(false);
let comptesReferenceCharge = false;

const showResetModal = ref(false);
const resettingCategories = ref(false);
const resetModalFeedback = ref('');

const showAccountsModal = ref(false);
const accountsCategory = ref<CategorieComptable | null>(null);
const accountsLoading = ref(false);
const accountsSaving = ref(false);
const accountsFeedback = ref<{ type: 'success' | 'error'; text: string } | null>(null);
const linkedNumeros = ref<string[]>([]);
const linkedComptes = ref<CompteOption[]>([]);
const accountSearch = ref('');
const accountSearchResults = ref<CompteOption[]>([]);
const accountSearchLoading = ref(false);
let accountSearchTimer: ReturnType<typeof setTimeout> | null = null;
let accountSearchSeq = 0;

function natureLabel(nature?: string | null): string {
    const map: Record<string, string> = {
        actif: 'Actif',
        passif: 'Passif',
        charge: 'Charge',
        produit: 'Produit',
        tresorerie: 'Trésorerie',
        mixte: 'Mixte / Tiers',
        analytique: 'Analytique',
        special: 'Spécial',
    };
    if (!nature) return '—';
    return map[nature] ?? nature;
}

function normaliserCompte(compte: any): CompteOption {
    return {
        id: compte?.id,
        numero: String(compte?.numero ?? ''),
        libelle: String(compte?.libelle ?? ''),
        type: compte?.type,
        categorie_comptable_uuid: compte?.categorie_comptable_uuid ?? null,
        categorie_comptable: compte?.categorie_comptable ?? null,
    };
}

const filteredCategories = computed(() => {
    const q = categorySearch.value.trim().toLowerCase();
    if (!q) return categories.value;
    return categories.value.filter((c) => {
        const nature = natureLabel(c.nature).toLowerCase();
        const statut = c.is_active ? 'actif' : 'inactif';
        const base = `${c.compte_base_numero ?? ''} ${c.compte_base?.libelle ?? ''}`.toLowerCase();
        const caracteristiques = `${c.reporter_solde ? 'report solde reporter' : ''} ${c.saisie_analytique ? 'saisie analytique' : ''}`.toLowerCase();
        return [c.code, c.libelle, c.nature ?? '', nature, statut, base, caracteristiques].some((v) => String(v).toLowerCase().includes(q));
    });
});

async function loadCategories() {
    loadingCategories.value = true;
    try {
        const response = await axiosInstance.get('/categorie-comptables');
        categories.value = response.data?.data ?? [];
        emit('updated', categories.value);
    } catch (error) {
        console.error('Erreur chargement catégories comptables:', error);
        categoryFeedback.value = { type: 'error', text: 'Impossible de charger les catégories comptables.' };
    } finally {
        loadingCategories.value = false;
    }
}

async function chargerComptesReference() {
    if (comptesReferenceCharge || loadingComptesReference.value) return;
    loadingComptesReference.value = true;
    try {
        const response = await axiosInstance.get('/api/parametres-comptables-gescom/all-comptes-standards', {
            params: { all: 1 },
        });
        const items = Array.isArray(response.data?.data) ? response.data.data : [];
        comptesReference.value = items.map((item: any) => normaliserCompte(item));
        comptesReferenceCharge = true;
    } catch (error) {
        console.error('Erreur chargement des comptes standards:', error);
        if (showCategoryModal.value) {
            categoryModalFeedback.value = { type: 'error', text: 'Impossible de charger la liste des comptes de base.' };
        }
    } finally {
        loadingComptesReference.value = false;
    }
}

function openCreateCategory() {
    resetCategoryForm();
    categoryModalFeedback.value = null;
    showCategoryModal.value = true;
    void chargerComptesReference();
}

function closeCategoryModal() {
    showCategoryModal.value = false;
    categoryModalFeedback.value = null;
}

function resetCategoryForm() {
    categoryForm.value = {
        id: null,
        code: '',
        libelle: '',
        nature: '',
        compte_base_numero: '',
        reporter_solde: false,
        saisie_analytique: false,
        is_active: true,
        is_system: false,
    };
}

function editCategory(cat: CategorieComptable) {
    categoryModalFeedback.value = null;
    categoryForm.value = {
        id: cat.id,
        code: cat.code,
        libelle: cat.libelle,
        nature: cat.nature ?? '',
        compte_base_numero: cat.compte_base_numero ?? cat.compte_base?.numero ?? '',
        reporter_solde: !!cat.reporter_solde,
        saisie_analytique: !!cat.saisie_analytique,
        is_active: cat.is_active,
        is_system: !!cat.is_system,
    };
    showCategoryModal.value = true;
    void chargerComptesReference();
}

async function saveCategory() {
    savingCategory.value = true;
    categoryModalFeedback.value = null;
    try {
        const payload: Record<string, unknown> = {};
        if (categoryForm.value.is_system) {
            payload.compte_base_numero = categoryForm.value.compte_base_numero || null;
            payload.reporter_solde = categoryForm.value.reporter_solde;
            payload.saisie_analytique = categoryForm.value.saisie_analytique;
        } else {
            payload.code = categoryForm.value.code.trim().toUpperCase();
            payload.libelle = categoryForm.value.libelle.trim();
            payload.nature = categoryForm.value.nature || null;
            payload.is_active = categoryForm.value.is_active;
            payload.compte_base_numero = categoryForm.value.compte_base_numero || null;
            payload.reporter_solde = categoryForm.value.reporter_solde;
            payload.saisie_analytique = categoryForm.value.saisie_analytique;
        }
        const url = categoryForm.value.id ? `/categorie-comptables/${categoryForm.value.id}` : '/categorie-comptables';
        const method = categoryForm.value.id ? 'put' : 'post';
        const response = await axiosInstance[method](url, payload);
        categoryFeedback.value = { type: 'success', text: response.data?.message || 'Catégorie enregistrée.' };
        await loadCategories();
        closeCategoryModal();
        resetCategoryForm();
    } catch (error: any) {
        const msg =
            error?.response?.data?.message ||
            error?.response?.data?.errors?.code?.[0] ||
            error?.response?.data?.errors?.compte_base_numero?.[0] ||
            "Erreur lors de l'enregistrement de la catégorie.";
        categoryModalFeedback.value = { type: 'error', text: msg };
    } finally {
        savingCategory.value = false;
    }
}

async function removeCategory(cat: CategorieComptable) {
    if (cat.is_system) return;
    if (!window.confirm(`Supprimer la catégorie "${cat.libelle}" ?`)) return;
    deletingCategoryId.value = cat.id;
    categoryFeedback.value = null;
    try {
        const response = await axiosInstance.delete(`/categorie-comptables/${cat.id}`);
        categoryFeedback.value = { type: 'success', text: response.data?.message || 'Catégorie supprimée.' };
        await loadCategories();
    } catch (error: any) {
        categoryFeedback.value = { type: 'error', text: error?.response?.data?.message || 'Suppression impossible.' };
    } finally {
        deletingCategoryId.value = null;
    }
}

function openResetModal() {
    resetModalFeedback.value = '';
    showResetModal.value = true;
}

function closeResetModal() {
    if (resettingCategories.value) return;
    showResetModal.value = false;
    resetModalFeedback.value = '';
}

async function confirmerReinitialisation() {
    resettingCategories.value = true;
    resetModalFeedback.value = '';
    try {
        const response = await axiosInstance.post('/categorie-comptables/reinitialiser');
        const items = response.data?.data;
        if (Array.isArray(items)) {
            categories.value = items;
            emit('updated', categories.value);
        } else {
            await loadCategories();
        }
        categoryFeedback.value = {
            type: 'success',
            text: response.data?.message || 'Catégories comptables réinitialisées.',
        };
        showResetModal.value = false;
    } catch (error: any) {
        resetModalFeedback.value = error?.response?.data?.message || 'Impossible de réinitialiser les catégories comptables.';
    } finally {
        resettingCategories.value = false;
    }
}

function estRattache(numero: string): boolean {
    return linkedNumeros.value.includes(numero);
}

function retirerCompte(numero: string): void {
    linkedNumeros.value = linkedNumeros.value.filter((item) => item !== numero);
    linkedComptes.value = linkedComptes.value.filter((compte) => compte.numero !== numero);
}

function toggleRattachement(compte: CompteOption): void {
    if (estRattache(compte.numero)) {
        retirerCompte(compte.numero);
        return;
    }
    linkedNumeros.value = [...linkedNumeros.value, compte.numero];
    if (!linkedComptes.value.some((item) => item.numero === compte.numero)) {
        linkedComptes.value = [...linkedComptes.value, compte];
    }
}

function onAccountSearchInput(): void {
    if (accountSearchTimer) clearTimeout(accountSearchTimer);
    accountSearchTimer = setTimeout(() => {
        void rechercherComptes();
    }, 300);
}

async function rechercherComptes(): Promise<void> {
    const sequence = ++accountSearchSeq;
    accountSearchLoading.value = true;
    try {
        const response = await axiosInstance.get('/api/parametres-comptables-gescom/all-comptes-standards', {
            params: {
                search: accountSearch.value.trim() || undefined,
                per_page: 40,
                page: 1,
            },
        });
        if (sequence !== accountSearchSeq) return;
        const items = Array.isArray(response.data?.data) ? response.data.data : [];
        accountSearchResults.value = items.map((item: any) => normaliserCompte(item));
    } catch (error) {
        if (sequence !== accountSearchSeq) return;
        console.error('Erreur recherche comptes standards:', error);
    } finally {
        if (sequence === accountSearchSeq) {
            accountSearchLoading.value = false;
        }
    }
}

async function openAccountsModal(cat: CategorieComptable): Promise<void> {
    accountsCategory.value = cat;
    accountsFeedback.value = null;
    accountSearch.value = '';
    accountSearchResults.value = [];
    linkedNumeros.value = [];
    linkedComptes.value = [];
    showAccountsModal.value = true;
    accountsLoading.value = true;
    try {
        const response = await axiosInstance.get(`/categorie-comptables/${cat.id}/comptes`);
        const items = Array.isArray(response.data?.data) ? response.data.data : [];
        linkedComptes.value = items.map((item: any) => normaliserCompte(item));
        linkedNumeros.value = linkedComptes.value.map((compte) => compte.numero);
        if (response.data?.categorie) {
            accountsCategory.value = response.data.categorie;
        }
    } catch (error) {
        console.error('Erreur chargement comptes de la catégorie:', error);
        accountsFeedback.value = { type: 'error', text: 'Impossible de charger les comptes rattachés.' };
    } finally {
        accountsLoading.value = false;
        void rechercherComptes();
    }
}

function fermerModalComptes(): void {
    if (accountsSaving.value) return;
    if (accountSearchTimer) {
        clearTimeout(accountSearchTimer);
        accountSearchTimer = null;
    }
    accountSearchSeq++;
    accountSearchLoading.value = false;
    showAccountsModal.value = false;
    accountsFeedback.value = null;
}

async function enregistrerComptes(): Promise<void> {
    if (!accountsCategory.value) return;
    accountsSaving.value = true;
    accountsFeedback.value = null;
    try {
        const response = await axiosInstance.put(`/categorie-comptables/${accountsCategory.value.id}/comptes`, {
            numeros: linkedNumeros.value,
        });
        const message = response.data?.message || 'Comptes rattachés mis à jour.';
        await loadCategories();
        categoryFeedback.value = { type: 'success', text: message };
        showAccountsModal.value = false;
    } catch (error: any) {
        accountsFeedback.value = {
            type: 'error',
            text: error?.response?.data?.message || 'Impossible d’enregistrer les rattachements.',
        };
    } finally {
        accountsSaving.value = false;
    }
}

onMounted(() => {
    void loadCategories();
});
</script>

<style scoped>
.field-input {
    width: 100%;
    border-radius: 0.75rem;
    border: 1px solid #cbd5e1;
    background: white;
    padding: 0.625rem 0.875rem;
    font-size: 0.875rem;
    color: #1e293b;
    box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.04);
    outline: none;
    transition:
        border-color 0.15s,
        box-shadow 0.15s;
}
.field-input:focus {
    border-color: #10b981;
    box-shadow: 0 0 0 4px rgb(16 185 129 / 0.1);
}
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.2s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
