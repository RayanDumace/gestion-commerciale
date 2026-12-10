<template>
    <div class="min-h-full bg-[radial-gradient(ellipse_at_top,_#ecfdf5_0%,_#f8fafc_45%,_#f1f5f9_100%)] p-4 sm:p-6">
        <div class="mx-auto max-w-6xl space-y-6">
            <header class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-white shadow-sm">
                <div class="absolute inset-0 bg-gradient-to-r from-emerald-700 via-teal-700 to-cyan-800"></div>
                <div class="absolute -top-16 -right-16 h-56 w-56 rounded-full bg-white/10 blur-2xl"></div>
                <div class="relative flex flex-col gap-5 px-6 py-6 sm:px-8 sm:py-7 lg:flex-row lg:items-end lg:justify-between">
                    <div class="flex items-start gap-4">
                        <div
                            class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/15 text-white ring-1 ring-white/25 backdrop-blur"
                        >
                            <Calculator class="h-7 w-7" />
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold tracking-[0.22em] text-emerald-100/90 uppercase">Paramétrage comptable</p>
                            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-white sm:text-3xl">Paramètres comptables</h1>
                            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-emerald-50/90">
                                Personnalisez les numéros de compte, la monnaie et les catégories comptables de votre entreprise.
                            </p>
                        </div>
                    </div>
                    <div class="hidden rounded-2xl bg-white/10 px-4 py-3 text-white ring-1 ring-white/20 backdrop-blur sm:block">
                        <p class="text-[11px] font-medium tracking-wide text-emerald-100/80 uppercase">Aperçu monnaie</p>
                        <p class="mt-1 text-sm font-semibold">{{ form.monnaie_sigle || '—' }} · {{ form.monnaie_code_iso || '—' }}</p>
                    </div>
                </div>
            </header>

            <Transition name="fade">
                <div
                    v-if="feedback"
                    class="rounded-2xl border px-4 py-3 text-sm shadow-sm"
                    :class="
                        feedback.type === 'success'
                            ? 'border-emerald-200 bg-emerald-50/90 text-emerald-800'
                            : 'border-rose-200 bg-rose-50/90 text-rose-800'
                    "
                >
                    <div class="flex items-start gap-2">
                        <CheckCircle2 v-if="feedback.type === 'success'" class="mt-0.5 h-4 w-4 shrink-0" />
                        <AlertCircle v-else class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>{{ feedback.text }}</span>
                    </div>
                </div>
            </Transition>

            <div class="sticky top-2 z-10 rounded-2xl border border-slate-200/80 bg-white/95 p-2 shadow-sm backdrop-blur">
                <nav class="flex flex-wrap gap-2">
                    <button
                        v-for="section in sections"
                        :key="section.key"
                        type="button"
                        @click="scrollToSection(section.key)"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition"
                        :class="
                            activeSection === section.key
                                ? 'bg-emerald-600 text-white shadow-sm'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                        "
                    >
                        <component :is="section.icon" class="h-4 w-4" />
                        {{ section.label }}
                    </button>
                </nav>
            </div>

            <!-- Structure des comptes -->
            <section
                v-show="!props.section || activeSection === 'comptes'"
                class="rounded-3xl border border-slate-200/80 bg-white/90 p-5 shadow-sm backdrop-blur sm:p-6"
            >
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-5">
                    <div class="flex items-start gap-3">
                        <div
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100"
                        >
                            <Hash class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Structure des comptes</h2>
                            <p class="mt-1 text-sm text-slate-500">Définissez la longueur des numéros de compte selon chaque type.</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-[11px] font-semibold text-slate-500">3 à 15 caractères</span>
                </div>

                <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <div
                        v-for="field in accountFields"
                        :key="field.key"
                        class="rounded-2xl border border-slate-200 bg-gradient-to-br from-slate-50 to-white p-4 transition hover:border-emerald-200 hover:shadow-sm"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <label :for="field.key" class="block text-sm font-semibold text-slate-800">{{ field.label }}</label>
                                <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ field.help }}</p>
                            </div>
                            <span
                                class="shrink-0 rounded-md bg-white px-2 py-0.5 text-[10px] font-semibold tracking-wide text-slate-400 uppercase ring-1 ring-slate-200"
                                >{{ form[field.key] }}</span
                            >
                        </div>
                        <div class="mt-4">
                            <select :id="field.key" v-model.number="form[field.key]" class="field-input !py-2.5 font-semibold">
                                <option v-for="n in accountLengthOptions" :key="n" :value="n">{{ n }} caractères</option>
                            </select>
                        </div>
                        <div class="mt-4 flex items-center gap-3">
                            <div class="flex flex-1 gap-1">
                                <span
                                    v-for="i in 15"
                                    :key="i"
                                    class="h-2 min-w-0 flex-1 rounded-full transition-all duration-300"
                                    :class="i <= (form[field.key] || 0) ? 'bg-emerald-400' : 'bg-slate-200/80'"
                                ></span>
                            </div>
                        </div>
                        <p class="mt-2 truncate font-mono text-[11px] text-slate-400">{{ previewAccount(form[field.key]) }}</p>
                        <p v-if="errors[field.key]" class="mt-2 text-xs font-medium text-rose-600">{{ errors[field.key] }}</p>
                    </div>
                </div>
            </section>

            <!-- Monnaie -->
            <section
                v-show="!props.section || activeSection === 'monnaie'"
                class="rounded-3xl border border-slate-200/80 bg-white/90 p-5 shadow-sm backdrop-blur sm:p-6"
            >
                <div class="flex items-start gap-3 border-b border-slate-100 pb-5">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-cyan-50 text-cyan-700 ring-1 ring-cyan-100">
                        <Coins class="h-5 w-5" />
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Monnaie</h2>
                        <p class="mt-1 text-sm text-slate-500">Devise de référence, sigle, code ISO et décimales.</p>
                    </div>
                </div>

                <div class="mt-6 grid gap-6 lg:grid-cols-2">
                    <div class="space-y-4">
                        <div class="space-y-1.5">
                            <label for="monnaie_nom" class="text-xs font-bold tracking-wide text-slate-500 uppercase"
                                >Nom de la monnaie <span class="text-rose-500">*</span></label
                            >
                            <input id="monnaie_nom" v-model="form.monnaie_nom" type="text" placeholder="Ex : Franc CFA" class="field-input" />
                            <p v-if="errors.monnaie_nom" class="text-xs font-medium text-rose-600">{{ errors.monnaie_nom }}</p>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <label for="monnaie_sigle" class="text-xs font-bold tracking-wide text-slate-500 uppercase"
                                    >Sigle <span class="text-rose-500">*</span></label
                                >
                                <input id="monnaie_sigle" v-model="form.monnaie_sigle" type="text" placeholder="Ex : FCFA" class="field-input" />
                                <p v-if="errors.monnaie_sigle" class="text-xs font-medium text-rose-600">{{ errors.monnaie_sigle }}</p>
                            </div>
                            <div class="space-y-1.5">
                                <label for="monnaie_code_iso" class="text-xs font-bold tracking-wide text-slate-500 uppercase"
                                    >Code ISO <span class="text-rose-500">*</span></label
                                >
                                <input
                                    id="monnaie_code_iso"
                                    v-model="form.monnaie_code_iso"
                                    type="text"
                                    placeholder="Ex : XAF"
                                    class="field-input uppercase"
                                />
                                <p v-if="errors.monnaie_code_iso" class="text-xs font-medium text-rose-600">{{ errors.monnaie_code_iso }}</p>
                            </div>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                            <label class="flex items-start gap-3">
                                <input
                                    v-model="form.monnaie_decimales_active"
                                    type="checkbox"
                                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                />
                                <span>
                                    <span class="block text-sm font-semibold text-slate-800">Utiliser des décimales</span>
                                    <span class="mt-0.5 block text-xs leading-relaxed text-slate-500"
                                        >Décochez si la monnaie ne comporte pas de décimales (ex. FCFA).</span
                                    >
                                </span>
                            </label>
                            <div v-if="form.monnaie_decimales_active" class="mt-4 max-w-xs">
                                <label for="monnaie_decimales" class="text-xs font-bold tracking-wide text-slate-500 uppercase"
                                    >Nombre de décimales</label
                                >
                                <select id="monnaie_decimales" v-model.number="form.monnaie_decimales" class="field-input mt-1.5">
                                    <option v-for="n in [0, 1, 2, 3, 4, 5, 6]" :key="n" :value="n">{{ n }} décimale{{ n > 1 ? 's' : '' }}</option>
                                </select>
                            </div>
                            <p v-else class="mt-3 text-xs text-slate-500">Aucune décimale (montants entiers).</p>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-gradient-to-r from-emerald-50 to-cyan-50 px-5 py-5 ring-1 ring-emerald-100">
                        <p class="text-[11px] font-semibold tracking-wide text-emerald-700 uppercase">Aperçu</p>
                        <p class="mt-2 text-xl font-semibold text-slate-900">{{ form.monnaie_nom || '—' }}</p>
                        <p class="mt-2 text-sm text-slate-600">
                            Sigle : <span class="font-semibold text-emerald-700">{{ form.monnaie_sigle || '—' }}</span>
                            <span class="mx-2 text-slate-300">|</span>
                            ISO : <span class="font-mono font-semibold text-slate-800">{{ form.monnaie_code_iso || '—' }}</span>
                        </p>
                        <p class="mt-3 inline-flex rounded-full bg-white px-3 py-1 text-xs font-medium text-slate-600 ring-1 ring-emerald-100">
                            {{ form.monnaie_decimales_active ? `${form.monnaie_decimales} décimale(s)` : 'Sans décimale' }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- Catégories comptables -->
            <section
                v-if="activeSection === 'categories'"
                class="rounded-3xl border border-slate-200/80 bg-white/90 p-5 shadow-sm backdrop-blur sm:p-6"
            >
                <div class="flex flex-col gap-4 border-b border-slate-100 pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div class="flex items-start gap-3">
                        <div
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-violet-50 text-violet-700 ring-1 ring-violet-100"
                        >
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
                            <input
                                v-model="categorySearch"
                                type="text"
                                placeholder="Rechercher (code, libellé, nature...)"
                                class="field-input !pl-9"
                            />
                        </div>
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
                        <table class="min-w-full table-fixed divide-y divide-slate-200">
                            <thead class="bg-slate-50/80">
                                <tr>
                                    <th class="w-28 px-4 py-3 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Code</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Libellé</th>
                                    <th
                                        class="hidden w-36 px-4 py-3 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase md:table-cell"
                                    >
                                        Nature
                                    </th>
                                    <th class="w-28 px-4 py-3 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Statut</th>
                                    <th class="w-24 px-4 py-3 text-right text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr v-for="cat in filteredCategories" :key="cat.id" class="transition hover:bg-slate-50/70">
                                    <td class="px-4 py-3">
                                        <span
                                            class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-semibold text-slate-700"
                                            >{{ cat.code }}</span
                                        >
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-medium text-slate-800">{{ cat.libelle }}</span>
                                            <span
                                                v-if="cat.is_system"
                                                class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700 ring-1 ring-amber-200"
                                                >Système</span
                                            >
                                            <span class="text-xs text-slate-400 md:hidden">· {{ natureLabel(cat.nature) }}</span>
                                        </div>
                                    </td>
                                    <td class="hidden px-4 py-3 text-sm text-slate-500 md:table-cell">{{ natureLabel(cat.nature) }}</td>
                                    <td class="px-4 py-3">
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
                                                :disabled="cat.is_system"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700 disabled:cursor-not-allowed disabled:opacity-40"
                                                :title="cat.is_system ? 'Catégorie système (non modifiable)' : 'Modifier'"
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
                                    <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">
                                        {{ categorySearch ? 'Aucune catégorie ne correspond à la recherche.' : 'Aucune catégorie comptable.' }}
                                    </td>
                                </tr>
                                <tr v-if="loadingCategories">
                                    <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">Chargement des catégories...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Journaux comptables -->
            <section id="section-journaux" class="rounded-3xl border border-slate-200/80 bg-white/90 p-5 shadow-sm backdrop-blur sm:p-6">
                <div class="flex flex-col gap-4 border-b border-slate-100 pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-sky-700 ring-1 ring-sky-100">
                            <BookOpen class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Journaux comptables</h2>
                            <p class="mt-1 text-sm text-slate-500">
                                Créez et gérez les journaux comptables. Les journaux système sont fournis par défaut et restent protégés.
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div class="relative w-full sm:w-72">
                            <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input v-model="journalSearch" type="text" placeholder="Rechercher (code, libellé, type...)" class="field-input !pl-9" />
                        </div>
                        <button
                            type="button"
                            @click="openCreateJournal"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800"
                        >
                            <Plus class="h-4 w-4" />
                            Nouveau journal
                        </button>
                    </div>
                </div>

                <div
                    v-if="journalFeedback"
                    class="mt-4 rounded-xl px-3 py-2 text-xs"
                    :class="
                        journalFeedback.type === 'success'
                            ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'
                            : 'bg-rose-50 text-rose-700 ring-1 ring-rose-200'
                    "
                >
                    {{ journalFeedback.text }}
                </div>

                <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200">
                    <div class="overflow-x-auto">
                        <table class="min-w-full table-fixed divide-y divide-slate-200">
                            <thead class="bg-slate-50/80">
                                <tr>
                                    <th class="w-24 px-4 py-3 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Code</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Journal</th>
                                    <th
                                        class="hidden w-36 px-4 py-3 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase md:table-cell"
                                    >
                                        Type
                                    </th>
                                    <th
                                        class="hidden w-32 px-4 py-3 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase lg:table-cell"
                                    >
                                        Compte
                                    </th>
                                    <th
                                        class="hidden w-28 px-4 py-3 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase lg:table-cell"
                                    >
                                        N° suivant
                                    </th>
                                    <th class="w-24 px-4 py-3 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Statut</th>
                                    <th class="w-24 px-4 py-3 text-right text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr v-for="j in filteredJournals" :key="j.id" class="transition hover:bg-slate-50/70">
                                    <td class="px-4 py-3">
                                        <span
                                            class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-semibold text-slate-700"
                                            >{{ j.code }}</span
                                        >
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-medium text-slate-800">{{ j.libelle }}</span>
                                            <span
                                                v-if="j.is_system"
                                                class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700 ring-1 ring-amber-200"
                                                >Système</span
                                            >
                                            <span class="text-xs text-slate-400 md:hidden">· {{ journalTypeLabel(j.type) }}</span>
                                        </div>
                                        <p v-if="j.description" class="mt-0.5 truncate text-xs text-slate-400">{{ j.description }}</p>
                                    </td>
                                    <td class="hidden px-4 py-3 text-sm text-slate-500 md:table-cell">{{ journalTypeLabel(j.type) }}</td>
                                    <td class="hidden px-4 py-3 font-mono text-xs text-slate-500 lg:table-cell">
                                        <div>{{ j.compte_tresorerie || j.compte_contrepartie || '—' }}</div>
                                        <div class="font-sans text-[11px] text-slate-400">{{ modeContrepartieLabel(j.mode_contrepartie) }}</div>
                                    </td>
                                    <td class="hidden px-4 py-3 text-sm text-slate-500 lg:table-cell">
                                        <div>{{ j.prefixe_piece ? `${j.prefixe_piece}-` : '' }}{{ j.prochain_numero }}</div>
                                        <div class="text-[11px] text-slate-400">{{ numerotationLabel(j.numerotation) }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span
                                            class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                            :class="
                                                j.is_active
                                                    ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'
                                                    : 'bg-slate-100 text-slate-500 ring-1 ring-slate-200'
                                            "
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full" :class="j.is_active ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                                            {{ j.is_active ? 'Actif' : 'Inactif' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex justify-end gap-2">
                                            <button
                                                type="button"
                                                @click="editJournal(j)"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700"
                                                :title="j.is_system ? 'Configurer le journal système' : 'Modifier'"
                                            >
                                                <Pencil class="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                v-if="j.is_system"
                                                type="button"
                                                @click="resetJournal(j)"
                                                :disabled="deletingJournalId === j.id"
                                                class="inline-flex h-8 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 px-2 text-[11px] font-semibold text-amber-700 transition hover:bg-amber-100 disabled:cursor-not-allowed disabled:opacity-40"
                                                title="Réinitialiser aux valeurs par défaut"
                                            >
                                                <Loader2 v-if="deletingJournalId === j.id" class="h-3.5 w-3.5 animate-spin" />
                                                <span v-else>Réinit.</span>
                                            </button>
                                            <button
                                                v-else
                                                type="button"
                                                @click="removeJournal(j)"
                                                :disabled="deletingJournalId === j.id"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 disabled:cursor-not-allowed disabled:opacity-40"
                                                title="Supprimer"
                                            >
                                                <Loader2 v-if="deletingJournalId === j.id" class="h-3.5 w-3.5 animate-spin" />
                                                <Trash2 v-else class="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="!filteredJournals.length && !loadingJournals">
                                    <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">
                                        {{ journalSearch ? 'Aucun journal ne correspond à la recherche.' : 'Aucun journal comptable.' }}
                                    </td>
                                </tr>
                                <tr v-if="loadingJournals">
                                    <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">Chargement des journaux...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
            <div class="flex justify-end pb-2">
                <button
                    type="button"
                    @click="save"
                    :disabled="saving || loading"
                    class="inline-flex items-center justify-center gap-2 rounded-2xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-60"
                >
                    <Loader2 v-if="saving" class="h-4 w-4 animate-spin" />
                    <Save v-else class="h-4 w-4" />
                    {{ saving ? 'Enregistrement…' : 'Enregistrer les paramètres' }}
                </button>
            </div>
        </div>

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
                                    {{ categoryForm.id ? 'Modifier la catégorie' : 'Nouvelle catégorie' }}
                                </h3>
                                <p class="mt-1 text-sm text-slate-500">Les catégories système (OHADA/classes) sont protégées.</p>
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
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold tracking-wide text-slate-500 uppercase"
                                    >Code <span class="text-rose-500">*</span></label
                                >
                                <input v-model="categoryForm.code" type="text" placeholder="Ex : CL10" class="field-input font-mono uppercase" />
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold tracking-wide text-slate-500 uppercase"
                                    >Libellé <span class="text-rose-500">*</span></label
                                >
                                <input v-model="categoryForm.libelle" type="text" placeholder="Ex : Comptes de liaison" class="field-input" />
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold tracking-wide text-slate-500 uppercase">Nature</label>
                                <select v-model="categoryForm.nature" class="field-input">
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
                            <label class="flex items-center gap-2 text-sm text-slate-700">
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

        <!-- Modal journal -->
        <Teleport to="body">
            <Transition name="fade">
                <div
                    v-if="showJournalModal"
                    class="fixed inset-0 z-[1200] flex items-start justify-center overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm sm:items-center"
                    @click.self="closeJournalModal"
                >
                    <div
                        class="my-auto flex max-h-[calc(100vh-2rem)] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl"
                    >
                        <div class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                            <div>
                                <p class="text-[11px] font-semibold tracking-[0.16em] text-slate-400 uppercase">
                                    {{ journalForm.id ? 'Modification' : 'Création' }}
                                </p>
                                <h3 class="mt-1 text-lg font-bold text-slate-900">
                                    {{ journalForm.id ? 'Modifier le journal' : 'Nouveau journal comptable' }}
                                </h3>
                                <p class="mt-1 text-sm text-slate-500">
                                    {{
                                        journalForm.is_system
                                            ? 'Journal système : le code et le type sont fixes, mais vous pouvez configurer les autres paramètres.'
                                            : 'Renseignez les informations comptables utiles pour ce journal.'
                                    }}
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="closeJournalModal"
                                class="rounded-xl p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>

                        <div class="grid min-h-0 gap-4 overflow-y-auto px-6 py-5 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold tracking-wide text-slate-500 uppercase"
                                    >Code journal <span class="text-rose-500">*</span></label
                                >
                                <input
                                    id="journal-code"
                                    v-model="journalForm.code"
                                    :disabled="journalForm.is_system"
                                    type="text"
                                    placeholder="Ex : ACH"
                                    class="field-input font-mono uppercase disabled:bg-slate-100 disabled:text-slate-500"
                                />
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold tracking-wide text-slate-500 uppercase"
                                    >Type de journal <span class="text-rose-500">*</span></label
                                >
                                <select
                                    v-model="journalForm.type"
                                    :disabled="journalForm.is_system"
                                    class="field-input disabled:bg-slate-100 disabled:text-slate-500"
                                    @change="applyTypeDefaults(journalForm.type)"
                                >
                                    <option v-for="opt in journalTypeOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                                </select>
                            </div>
                            <div class="space-y-1.5 sm:col-span-2">
                                <label class="text-xs font-bold tracking-wide text-slate-500 uppercase"
                                    >Intitulé <span class="text-rose-500">*</span></label
                                >
                                <input v-model="journalForm.libelle" type="text" placeholder="Ex : Journal des achats" class="field-input" />
                            </div>
                            <div v-if="isTreasuryJournal" class="space-y-1.5">
                                <label class="text-xs font-bold tracking-wide text-slate-500 uppercase"
                                    >Compte de trésorerie <span class="text-rose-500">*</span></label
                                >
                                <input
                                    v-model="journalForm.compte_tresorerie"
                                    type="text"
                                    placeholder="Ex : 512000 / 571000"
                                    class="field-input font-mono"
                                    @input="scheduleLookup('tresorerie')"
                                    @blur="hideLookupSuggestions('tresorerie')"
                                />
                                <p v-if="tresorerieLookup.loading" class="flex items-center gap-1.5 text-[11px] text-slate-400">
                                    <Loader2 class="h-3 w-3 animate-spin" /> Recherche du compte…
                                </p>
                                <p v-if="tresorerieLookup.found" class="text-[11px] font-medium text-emerald-600">
                                    {{ tresorerieLookup.label }}
                                </p>
                                <div
                                    v-if="tresorerieLookup.showSuggestions && tresorerieLookup.suggestions.length"
                                    class="max-h-48 overflow-y-auto rounded-xl border border-slate-200 bg-white py-1 shadow-sm"
                                >
                                    <p class="px-3 py-1 text-[10px] font-bold tracking-wide text-slate-400 uppercase">Comptes correspondants</p>
                                    <button
                                        v-for="s in tresorerieLookup.suggestions"
                                        :key="s.numero"
                                        type="button"
                                        @mousedown.prevent
                                        @click="selectLookupSuggestion('tresorerie', s.numero, s.libelle)"
                                        class="flex w-full items-center justify-between gap-3 px-3 py-1.5 text-left transition hover:bg-emerald-50"
                                    >
                                        <span class="font-mono text-xs font-semibold text-slate-800">{{ s.numero }}</span>
                                        <span class="truncate text-xs text-slate-500">{{ s.libelle }}</span>
                                    </button>
                                </div>
                                <p
                                    v-if="!tresorerieLookup.loading && !tresorerieLookup.found && !tresorerieLookup.suggestions.length"
                                    class="text-[11px] text-slate-400"
                                >
                                    Saisissez le numéro du compte : les comptes correspondants s’affichent au fur et à mesure.
                                </p>
                            </div>
                            <div v-if="showContrepartieAccount" class="space-y-1.5">
                                <label class="text-xs font-bold tracking-wide text-slate-500 uppercase">{{
                                    isTreasuryJournal
                                        ? journalForm.mode_contrepartie === 'centralisee'
                                            ? 'Compte de contrepartie / compte d’attente'
                                            : 'Compte de contrepartie (rapprochement)'
                                        : 'Compte de contrepartie par défaut'
                                }}</label>
                                <input
                                    v-model="journalForm.compte_contrepartie"
                                    type="text"
                                    placeholder="Ex : 471000"
                                    class="field-input font-mono"
                                    @input="scheduleLookup('contrepartie')"
                                    @blur="hideLookupSuggestions('contrepartie')"
                                />
                                <p v-if="contrepartieLookup.loading" class="flex items-center gap-1.5 text-[11px] text-slate-400">
                                    <Loader2 class="h-3 w-3 animate-spin" /> Recherche du compte…
                                </p>
                                <p v-if="contrepartieLookup.found" class="text-[11px] font-medium text-emerald-600">
                                    {{ contrepartieLookup.label }}
                                </p>
                                <div
                                    v-if="contrepartieLookup.showSuggestions && contrepartieLookup.suggestions.length"
                                    class="max-h-48 overflow-y-auto rounded-xl border border-slate-200 bg-white py-1 shadow-sm"
                                >
                                    <p class="px-3 py-1 text-[10px] font-bold tracking-wide text-slate-400 uppercase">Comptes correspondants</p>
                                    <button
                                        v-for="s in contrepartieLookup.suggestions"
                                        :key="s.numero"
                                        type="button"
                                        @mousedown.prevent
                                        @click="selectLookupSuggestion('contrepartie', s.numero, s.libelle)"
                                        class="flex w-full items-center justify-between gap-3 px-3 py-1.5 text-left transition hover:bg-emerald-50"
                                    >
                                        <span class="font-mono text-xs font-semibold text-slate-800">{{ s.numero }}</span>
                                        <span class="truncate text-xs text-slate-500">{{ s.libelle }}</span>
                                    </button>
                                </div>
                                <p
                                    v-if="!contrepartieLookup.loading && !contrepartieLookup.found && !contrepartieLookup.suggestions.length"
                                    class="text-[11px] text-slate-400"
                                >
                                    {{
                                        !isTreasuryJournal
                                            ? 'Facultatif : laissez vide pour générer la contrepartie au niveau de chaque ligne.'
                                            : journalForm.mode_contrepartie === 'centralisee'
                                              ? 'Compte d’attente utilisé pour centraliser les contreparties du journal.'
                                              : 'Compte utilisé pour le rapprochement du journal.'
                                    }}
                                </p>
                            </div>
                            <div v-if="showModeContrepartie" class="space-y-1.5">
                                <label class="text-xs font-bold tracking-wide text-slate-500 uppercase">Mode de contrepartie</label>
                                <select v-model="journalForm.mode_contrepartie" class="field-input">
                                    <option v-for="opt in modeContrepartieOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                                </select>
                            </div>
                            <div v-if="isTreasuryJournal" class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:col-span-2">
                                <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                                    <input
                                        v-model="journalForm.rapprochement"
                                        type="checkbox"
                                        class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                    />
                                    Activer le rapprochement bancaire / de caisse
                                </label>
                                <template v-if="journalForm.rapprochement">
                                    <div class="space-y-1.5">
                                        <label class="text-xs font-bold tracking-wide text-slate-500 uppercase">Rapprochement sur</label>
                                        <select v-model="rapprochementMode" class="field-input">
                                            <option value="tresorerie">Compte de trésorerie</option>
                                            <option value="contrepartie">Compte de contrepartie du journal</option>
                                            <option value="dedie">Compte de rapprochement dédié</option>
                                        </select>
                                    </div>
                                    <div v-if="rapprochementMode === 'dedie'" class="space-y-1.5">
                                        <input
                                            v-model="journalForm.compte_rapprochement"
                                            type="text"
                                            placeholder="Ex : 521100"
                                            class="field-input font-mono"
                                            @input="scheduleLookup('rapprochement')"
                                            @blur="hideLookupSuggestions('rapprochement')"
                                        />
                                        <p v-if="rapprochementLookup.loading" class="flex items-center gap-1.5 text-[11px] text-slate-400">
                                            <Loader2 class="h-3 w-3 animate-spin" /> Recherche du compte…
                                        </p>
                                        <p v-if="rapprochementLookup.found" class="text-[11px] font-medium text-emerald-600">
                                            {{ rapprochementLookup.label }}
                                        </p>
                                        <div
                                            v-if="rapprochementLookup.showSuggestions && rapprochementLookup.suggestions.length"
                                            class="max-h-48 overflow-y-auto rounded-xl border border-slate-200 bg-white py-1 shadow-sm"
                                        >
                                            <p class="px-3 py-1 text-[10px] font-bold tracking-wide text-slate-400 uppercase">
                                                Comptes correspondants
                                            </p>
                                            <button
                                                v-for="s in rapprochementLookup.suggestions"
                                                :key="s.numero"
                                                type="button"
                                                @mousedown.prevent
                                                @click="selectLookupSuggestion('rapprochement', s.numero, s.libelle)"
                                                class="flex w-full items-center justify-between gap-3 px-3 py-1.5 text-left transition hover:bg-emerald-50"
                                            >
                                                <span class="font-mono text-xs font-semibold text-slate-800">{{ s.numero }}</span>
                                                <span class="truncate text-xs text-slate-500">{{ s.libelle }}</span>
                                            </button>
                                        </div>
                                    </div>
                                    <p v-else-if="rapprochementMode === 'contrepartie'" class="text-[11px] text-slate-400">
                                        Le rapprochement sera effectué sur le compte de contrepartie du journal
                                        <span class="font-mono font-semibold text-slate-600">{{
                                            journalForm.compte_contrepartie || 'non défini'
                                        }}</span
                                        >. Ce compte reste facultatif.
                                    </p>
                                    <p v-else class="text-[11px] text-slate-400">
                                        Le rapprochement sera effectué sur le compte de trésorerie
                                        <span class="font-mono font-semibold text-slate-600">{{ journalForm.compte_tresorerie || 'à définir' }}</span
                                        >.
                                    </p>
                                </template>
                                <p v-else class="text-[11px] text-slate-400">Rapprochement désactivé pour ce journal.</p>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold tracking-wide text-slate-500 uppercase">Préfixe de pièce</label>
                                <input
                                    v-model="journalForm.prefixe_piece"
                                    type="text"
                                    placeholder="Ex : BQ"
                                    class="field-input font-mono uppercase"
                                />
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold tracking-wide text-slate-500 uppercase">Numérotation</label>
                                <select v-model="journalForm.numerotation" class="field-input">
                                    <option v-for="opt in numerotationOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                                </select>
                            </div>
                            <div v-if="!['libre', 'aucune'].includes(journalForm.numerotation)" class="space-y-1.5">
                                <label class="text-xs font-bold tracking-wide text-slate-500 uppercase">Prochain numéro</label>
                                <input v-model.number="journalForm.prochain_numero" type="number" min="1" class="field-input" />
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:col-span-2">
                                <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Options comptables</p>
                                <div class="mt-3 flex flex-wrap gap-x-6 gap-y-3">
                                    <label class="flex items-center gap-2 text-sm text-slate-700">
                                        <input
                                            v-model="journalForm.saisie_analytique"
                                            type="checkbox"
                                            class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                        />
                                        Saisie analytique
                                    </label>
                                    <label v-if="!isTreasuryJournal" class="flex items-center gap-2 text-sm text-slate-700">
                                        <input
                                            v-model="journalForm.rapprochement"
                                            type="checkbox"
                                            class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                        />
                                        Rapprochement / lettrage
                                    </label>
                                    <label class="flex items-center gap-2 text-sm text-slate-700">
                                        <input
                                            v-model="journalForm.is_active"
                                            type="checkbox"
                                            class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                        />
                                        Journal actif
                                    </label>
                                </div>
                                <p class="mt-2 text-[11px] text-slate-400">
                                    Le rapprochement bancaire / de caisse se configure dans le bloc dédié pour les journaux Banque et Caisse.
                                </p>
                            </div>
                            <div class="space-y-1.5 sm:col-span-2">
                                <label class="text-xs font-bold tracking-wide text-slate-500 uppercase">Description / notes</label>
                                <textarea
                                    v-model="journalForm.description"
                                    rows="3"
                                    placeholder="Usage du journal, règles internes, remarques..."
                                    class="field-input resize-y"
                                ></textarea>
                            </div>

                            <div
                                v-if="journalModalFeedback"
                                class="rounded-xl px-3 py-2 text-xs sm:col-span-2"
                                :class="
                                    journalModalFeedback.type === 'success'
                                        ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'
                                        : 'bg-rose-50 text-rose-700 ring-1 ring-rose-200'
                                "
                            >
                                {{ journalModalFeedback.text }}
                            </div>
                        </div>

                        <div
                            class="flex shrink-0 flex-col-reverse gap-3 border-t border-slate-100 px-6 py-4 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <button
                                type="button"
                                @click="closeJournalModal"
                                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                            >
                                Annuler
                            </button>
                            <div class="flex flex-col-reverse gap-3 sm:flex-row">
                                <button
                                    v-if="!journalForm.id"
                                    type="button"
                                    @click="saveJournal(true)"
                                    :disabled="savingJournal"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100 disabled:opacity-60"
                                >
                                    <Loader2 v-if="savingJournal && saveAndNewJournal" class="h-4 w-4 animate-spin" />
                                    <Plus v-else class="h-4 w-4" />
                                    Créer un autre
                                </button>
                                <button
                                    type="button"
                                    @click="saveJournal"
                                    :disabled="savingJournal"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60"
                                >
                                    <Loader2 v-if="savingJournal && !saveAndNewJournal" class="h-4 w-4 animate-spin" />
                                    <Save v-else class="h-4 w-4" />
                                    {{ journalForm.id ? 'Mettre à jour' : 'Ajouter' }}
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
import {
    AlertCircle,
    BookOpen,
    Calculator,
    CheckCircle2,
    Coins,
    FolderTree,
    Hash,
    Loader2,
    Pencil,
    Plus,
    Save,
    Search,
    Trash2,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';

type ParametreComptableForm = {
    longueur_compte_general: number;
    longueur_compte_analytique: number;
    longueur_compte_auxiliaire: number;
    monnaie_nom: string;
    monnaie_sigle: string;
    monnaie_code_iso: string;
    monnaie_decimales_active: boolean;
    monnaie_decimales: number;
};

type CategorieComptable = {
    id: number;
    uuid?: string;
    code: string;
    libelle: string;
    nature?: string | null;
    is_system: boolean;
    is_active: boolean;
};

const accountLengthOptions = Array.from({ length: 13 }, (_, i) => i + 3); // 3..15

const accountFields: Array<{ key: keyof ParametreComptableForm; label: string; help: string }> = [
    { key: 'longueur_compte_general', label: 'Compte général', help: 'Plan comptable général (ex. comptes OHADA).' },
    { key: 'longueur_compte_analytique', label: 'Compte analytique', help: 'Suivi analytique (coûts, centres, projets).' },
    { key: 'longueur_compte_auxiliaire', label: 'Compte auxiliaire / tiers', help: 'Comptes clients, fournisseurs, personnel, etc.' },
];

const props = defineProps<{ section?: 'comptes' | 'monnaie' | 'categories' | 'journaux' }>();
const activeSection = ref<'comptes' | 'monnaie' | 'categories' | 'journaux'>(props.section ?? 'comptes');
const sections = [
    { key: 'comptes', label: 'Structure des comptes', icon: Hash },
    { key: 'monnaie', label: 'Monnaie', icon: Coins },
    { key: 'categories', label: 'Catégories comptables', icon: FolderTree },
    { key: 'journaux', label: 'Journaux', icon: BookOpen },
] as const;

watch(
    () => props.section,
    (value) => {
        if (value) activeSection.value = value;
    },
);

const loading = ref(false);
const saving = ref(false);
const errors = ref<Record<string, string>>({});
const feedback = ref<{ type: 'success' | 'error'; text: string } | null>(null);

const form = ref<ParametreComptableForm>({
    longueur_compte_general: 8,
    longueur_compte_analytique: 10,
    longueur_compte_auxiliaire: 8,
    monnaie_nom: 'Franc CFA',
    monnaie_sigle: 'FCFA',
    monnaie_code_iso: 'XAF',
    monnaie_decimales_active: false,
    monnaie_decimales: 0,
});

const categories = ref<CategorieComptable[]>([]);
const loadingCategories = ref(false);
const savingCategory = ref(false);
const deletingCategoryId = ref<number | null>(null);
const categoryFeedback = ref<{ type: 'success' | 'error'; text: string } | null>(null);
const categoryModalFeedback = ref<{ type: 'success' | 'error'; text: string } | null>(null);
const showCategoryModal = ref(false);
const categorySearch = ref('');
const categoryForm = ref<{ id: number | null; code: string; libelle: string; nature: string; is_active: boolean }>({
    id: null,
    code: '',
    libelle: '',
    nature: '',
    is_active: true,
});

type JournalComptable = {
    id: number;
    uuid?: string;
    code: string;
    libelle: string;
    type: string;
    compte_contrepartie?: string | null;
    mode_contrepartie?: string | null;
    compte_tresorerie?: string | null;
    prefixe_piece?: string | null;
    prochain_numero: number;
    numerotation?: string | null;
    saisie_analytique?: boolean;
    rapprochement?: boolean;
    compte_rapprochement?: string | null;
    rapprochement_sur?: string | null;
    description?: string | null;
    is_system: boolean;
    is_active: boolean;
};

type AccountLookup = {
    loading: boolean;
    found: boolean;
    label: string;
    suggestions: Array<{ numero: string; libelle: string }>;
    showSuggestions: boolean;
};

const journals = ref<JournalComptable[]>([]);
const loadingJournals = ref(false);
const savingJournal = ref(false);
const saveAndNewJournal = ref(false);
const deletingJournalId = ref<number | null>(null);
const journalFeedback = ref<{ type: 'success' | 'error'; text: string } | null>(null);
const journalModalFeedback = ref<{ type: 'success' | 'error'; text: string } | null>(null);
const showJournalModal = ref(false);
const journalSearch = ref('');
const journalForm = ref<{
    id: number | null;
    code: string;
    libelle: string;
    type: string;
    compte_contrepartie: string;
    mode_contrepartie: string;
    compte_tresorerie: string;
    prefixe_piece: string;
    prochain_numero: number;
    numerotation: string;
    saisie_analytique: boolean;
    rapprochement: boolean;
    compte_rapprochement: string;
    description: string;
    is_active: boolean;
    is_system: boolean;
}>({
    id: null,
    code: '',
    libelle: '',
    type: 'general',
    compte_contrepartie: '',
    mode_contrepartie: 'centralisee',
    compte_tresorerie: '',
    prefixe_piece: '',
    prochain_numero: 1,
    numerotation: 'continue',
    saisie_analytique: false,
    rapprochement: false,
    compte_rapprochement: '',
    description: '',
    is_active: true,
    is_system: false,
});

const emptyLookup = (): AccountLookup => ({ loading: false, found: false, label: '', suggestions: [], showSuggestions: false });
const contrepartieLookup = ref<AccountLookup>(emptyLookup());
const tresorerieLookup = ref<AccountLookup>(emptyLookup());
const rapprochementLookup = ref<AccountLookup>(emptyLookup());

type LookupKind = 'contrepartie' | 'tresorerie' | 'rapprochement';
const lookupTimers: Record<LookupKind, ReturnType<typeof setTimeout> | undefined> = {
    contrepartie: undefined,
    tresorerie: undefined,
    rapprochement: undefined,
};
const lookupSequences: Record<LookupKind, number> = { contrepartie: 0, tresorerie: 0, rapprochement: 0 };

const isTreasuryJournal = computed(() => ['banque', 'caisse'].includes(journalForm.value.type));
const showModeContrepartie = computed(() => ['general', 'operations_diverses', 'a_nouveaux', 'banque', 'caisse'].includes(journalForm.value.type));
const showContrepartieAccount = computed(
    () =>
        journalForm.value.mode_contrepartie !== 'aucune' &&
        (!isTreasuryJournal.value ||
            journalForm.value.mode_contrepartie === 'centralisee' ||
            (journalForm.value.rapprochement && rapprochementMode.value === 'contrepartie')),
);

type RapprochementMode = 'tresorerie' | 'contrepartie' | 'dedie';
const rapprochementMode = ref<RapprochementMode>('tresorerie');

function normalizeRapprochementMode(value: string | null | undefined): RapprochementMode {
    return value === 'contrepartie' || value === 'dedie' ? value : 'tresorerie';
}

watch(
    () => journalForm.value.mode_contrepartie,
    (mode) => {
        if (mode === 'aucune' && rapprochementMode.value === 'contrepartie') {
            rapprochementMode.value = 'tresorerie';
        }
    },
);

const journalTypeOptions = [
    { value: 'achats', label: 'Achats' },
    { value: 'ventes', label: 'Ventes' },
    { value: 'banque', label: 'Banque' },
    { value: 'caisse', label: 'Caisse' },
    { value: 'operations_diverses', label: 'Opérations diverses' },
    { value: 'paie', label: 'Paie' },
    { value: 'a_nouveaux', label: 'À-nouveaux' },
    { value: 'general', label: 'Général' },
];

const modeContrepartieOptions = [
    { value: 'detaillee', label: 'Contrepartie par ligne (détaillée)' },
    { value: 'centralisee', label: 'Contrepartie centralisée (compte d’attente)' },
    { value: 'aucune', label: 'Aucune / vide (pas de compte par défaut)' },
];

const numerotationOptions = [
    { value: 'continue', label: 'Continue (sans remise à zéro)' },
    { value: 'annuelle', label: 'Annuelle (remise à zéro chaque exercice)' },
    { value: 'mensuelle', label: 'Mensuelle (remise à zéro chaque mois)' },
    { value: 'libre', label: 'Libre (saisie manuelle du numéro)' },
    { value: 'aucune', label: 'Aucune (pas de numérotation)' },
];

function applyTypeDefaults(type: string) {
    const treasury = ['banque', 'caisse'].includes(type);
    journalForm.value.mode_contrepartie = ['general', 'operations_diverses', 'a_nouveaux'].includes(type) ? 'centralisee' : 'detaillee';
    journalForm.value.rapprochement = treasury;
    journalForm.value.numerotation = ['operations_diverses', 'a_nouveaux'].includes(type) ? 'annuelle' : 'continue';
    if (treasury) {
        journalForm.value.compte_contrepartie = '';
        journalForm.value.compte_rapprochement = '';
        rapprochementMode.value = 'tresorerie';
        contrepartieLookup.value = emptyLookup();
        rapprochementLookup.value = emptyLookup();
    } else {
        journalForm.value.compte_tresorerie = '';
        journalForm.value.compte_rapprochement = '';
        rapprochementMode.value = 'tresorerie';
        tresorerieLookup.value = emptyLookup();
        rapprochementLookup.value = emptyLookup();
    }
}

function lookupTarget(kind: LookupKind): typeof contrepartieLookup {
    if (kind === 'tresorerie') return tresorerieLookup;
    if (kind === 'rapprochement') return rapprochementLookup;
    return contrepartieLookup;
}

function lookupFormValue(kind: LookupKind): string {
    if (kind === 'tresorerie') return journalForm.value.compte_tresorerie;
    if (kind === 'rapprochement') return journalForm.value.compte_rapprochement;
    return journalForm.value.compte_contrepartie;
}

function setLookupFormValue(kind: LookupKind, value: string) {
    if (kind === 'tresorerie') {
        journalForm.value.compte_tresorerie = value;
    } else if (kind === 'rapprochement') {
        journalForm.value.compte_rapprochement = value;
    } else {
        journalForm.value.compte_contrepartie = value;
    }
}

function scheduleLookup(kind: LookupKind, allowSuggestions = true) {
    if (lookupTimers[kind]) clearTimeout(lookupTimers[kind]);
    lookupTimers[kind] = setTimeout(() => void lookupAccount(kind, allowSuggestions), 350);
}

async function lookupAccount(kind: LookupKind, allowSuggestions = true) {
    const numero = lookupFormValue(kind).trim();
    const target = lookupTarget(kind);

    if (!numero) {
        target.value = emptyLookup();
        return;
    }

    target.value = { ...emptyLookup(), loading: true };
    const sequence = ++lookupSequences[kind];

    try {
        const response = await axiosInstance().get('/comptes-comptables/lookup', { params: { numero } });

        if (sequence !== lookupSequences[kind]) {
            return;
        }

        const suggestions = Array.isArray(response.data?.suggestions) ? response.data.suggestions : [];

        if (response.data?.found && response.data?.compte) {
            const compte = response.data.compte;
            target.value = {
                loading: false,
                found: true,
                label: `${compte.numero} — ${compte.libelle}`,
                suggestions,
                showSuggestions: allowSuggestions && suggestions.length > 1,
            };
        } else {
            target.value = {
                loading: false,
                found: false,
                label: '',
                suggestions,
                showSuggestions: allowSuggestions && suggestions.length > 0,
            };
        }
    } catch {
        target.value = emptyLookup();
    }
}

function hideLookupSuggestions(kind: LookupKind) {
    if (lookupTimers[kind]) {
        clearTimeout(lookupTimers[kind]);
        lookupTimers[kind] = undefined;
    }
    lookupSequences[kind]++;
    lookupTarget(kind).value = { ...lookupTarget(kind).value, showSuggestions: false };
}

function selectLookupSuggestion(kind: LookupKind, numero: string, libelle: string) {
    if (lookupTimers[kind]) {
        clearTimeout(lookupTimers[kind]);
        lookupTimers[kind] = undefined;
    }
    lookupSequences[kind]++;
    setLookupFormValue(kind, numero);
    lookupTarget(kind).value = {
        loading: false,
        found: true,
        label: `${numero} — ${libelle}`,
        suggestions: [],
        showSuggestions: false,
    };
}

const filteredJournals = computed(() => {
    const q = journalSearch.value.trim().toLowerCase();
    if (!q) return journals.value;
    return journals.value.filter((j) => {
        const type = journalTypeLabel(j.type).toLowerCase();
        const statut = j.is_active ? 'actif' : 'inactif';
        return [
            j.code,
            j.libelle,
            j.type,
            type,
            j.prefixe_piece ?? '',
            j.compte_contrepartie ?? '',
            j.compte_tresorerie ?? '',
            j.description ?? '',
            statut,
        ].some((v) => String(v).toLowerCase().includes(q));
    });
});

function journalTypeLabel(type?: string | null): string {
    const found = journalTypeOptions.find((o) => o.value === type);
    return found?.label ?? (type || '—');
}

function modeContrepartieLabel(mode?: string | null): string {
    const found = modeContrepartieOptions.find((o) => o.value === mode);
    return found?.label ?? (mode || '—');
}

function numerotationLabel(mode?: string | null): string {
    const found = numerotationOptions.find((o) => o.value === mode);
    return found?.label ?? (mode || '—');
}

const filteredCategories = computed(() => {
    const q = categorySearch.value.trim().toLowerCase();
    if (!q) return categories.value;
    return categories.value.filter((c) => {
        const nature = natureLabel(c.nature).toLowerCase();
        const statut = c.is_active ? 'actif' : 'inactif';
        return [c.code, c.libelle, c.nature ?? '', nature, statut].some((v) => String(v).toLowerCase().includes(q));
    });
});

function axiosInstance() {
    return (window as any).axios;
}

function scrollToSection(key: 'comptes' | 'monnaie' | 'categories' | 'journaux') {
    activeSection.value = key;
    const el = document.getElementById(`section-${key}`);
    if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function previewAccount(length: number): string {
    const n = Math.max(3, Math.min(15, Number(length || 0)));
    return '1'.padEnd(n, '0');
}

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

async function load() {
    loading.value = true;
    feedback.value = null;
    try {
        const response = await axiosInstance().get('/parametres-comptables');
        if (response.data?.success && response.data?.data) {
            const data = response.data.data;
            form.value = {
                longueur_compte_general: Number(data.longueur_compte_general ?? 8),
                longueur_compte_analytique: Number(data.longueur_compte_analytique ?? 10),
                longueur_compte_auxiliaire: Number(data.longueur_compte_auxiliaire ?? 8),
                monnaie_nom: data.monnaie_nom ?? '',
                monnaie_sigle: data.monnaie_sigle ?? '',
                monnaie_code_iso: data.monnaie_code_iso ?? '',
                monnaie_decimales_active: Boolean(data.monnaie_decimales_active),
                monnaie_decimales: Number(data.monnaie_decimales ?? 0),
            };
        }
    } catch (error: any) {
        console.error('Erreur chargement paramètres comptables:', error);
        feedback.value = { type: 'error', text: 'Impossible de charger les paramètres comptables.' };
    } finally {
        loading.value = false;
    }
}

async function loadCategories() {
    loadingCategories.value = true;
    try {
        const response = await axiosInstance().get('/categorie-comptables');
        categories.value = response.data?.data ?? [];
    } catch (error) {
        console.error('Erreur chargement catégories comptables:', error);
        categoryFeedback.value = { type: 'error', text: 'Impossible de charger les catégories comptables.' };
    } finally {
        loadingCategories.value = false;
    }
}

function openCreateCategory() {
    resetCategoryForm();
    categoryModalFeedback.value = null;
    showCategoryModal.value = true;
}

function closeCategoryModal() {
    showCategoryModal.value = false;
    categoryModalFeedback.value = null;
}

function resetCategoryForm() {
    categoryForm.value = { id: null, code: '', libelle: '', nature: '', is_active: true };
}

function editCategory(cat: CategorieComptable) {
    if (cat.is_system) return;
    categoryModalFeedback.value = null;
    categoryForm.value = {
        id: cat.id,
        code: cat.code,
        libelle: cat.libelle,
        nature: cat.nature ?? '',
        is_active: cat.is_active,
    };
    showCategoryModal.value = true;
}

async function saveCategory() {
    savingCategory.value = true;
    categoryModalFeedback.value = null;
    try {
        const payload = {
            code: categoryForm.value.code.trim().toUpperCase(),
            libelle: categoryForm.value.libelle.trim(),
            nature: categoryForm.value.nature || null,
            is_active: categoryForm.value.is_active,
        };
        const url = categoryForm.value.id ? `/categorie-comptables/${categoryForm.value.id}` : '/categorie-comptables';
        const method = categoryForm.value.id ? 'put' : 'post';
        const response = await axiosInstance()[method](url, payload);
        categoryFeedback.value = { type: 'success', text: response.data?.message || 'Catégorie enregistrée.' };
        await loadCategories();
        closeCategoryModal();
        resetCategoryForm();
    } catch (error: any) {
        const msg = error?.response?.data?.message || error?.response?.data?.errors?.code?.[0] || "Erreur lors de l'enregistrement de la catégorie.";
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
        const response = await axiosInstance().delete(`/categorie-comptables/${cat.id}`);
        categoryFeedback.value = { type: 'success', text: response.data?.message || 'Catégorie supprimée.' };
        await loadCategories();
    } catch (error: any) {
        categoryFeedback.value = { type: 'error', text: error?.response?.data?.message || 'Suppression impossible.' };
    } finally {
        deletingCategoryId.value = null;
    }
}

async function loadJournals() {
    loadingJournals.value = true;
    try {
        const response = await axiosInstance().get('/journal-comptables');
        journals.value = response.data?.data ?? [];
    } catch (error) {
        console.error('Erreur chargement journaux comptables:', error);
        journalFeedback.value = { type: 'error', text: 'Impossible de charger les journaux comptables.' };
    } finally {
        loadingJournals.value = false;
    }
}

function openCreateJournal() {
    resetJournalForm();
    journalModalFeedback.value = null;
    showJournalModal.value = true;
    setTimeout(() => {
        document.getElementById('journal-code')?.focus();
    }, 50);
}

function closeJournalModal() {
    showJournalModal.value = false;
    journalModalFeedback.value = null;
}

function resetJournalForm() {
    journalForm.value = {
        id: null,
        code: '',
        libelle: '',
        type: 'general',
        compte_contrepartie: '',
        mode_contrepartie: 'centralisee',
        compte_tresorerie: '',
        prefixe_piece: '',
        prochain_numero: 1,
        numerotation: 'continue',
        saisie_analytique: false,
        rapprochement: false,
        compte_rapprochement: '',
        description: '',
        is_active: true,
        is_system: false,
    };
    rapprochementMode.value = 'tresorerie';
    contrepartieLookup.value = emptyLookup();
    tresorerieLookup.value = emptyLookup();
    rapprochementLookup.value = emptyLookup();
}

function editJournal(j: JournalComptable) {
    journalModalFeedback.value = null;
    journalForm.value = {
        id: j.id,
        code: j.code,
        libelle: j.libelle,
        type: j.type || 'general',
        compte_contrepartie: j.compte_contrepartie ?? '',
        mode_contrepartie: j.mode_contrepartie ?? (['general', 'operations_diverses', 'a_nouveaux'].includes(j.type) ? 'centralisee' : 'detaillee'),
        compte_tresorerie: j.compte_tresorerie ?? '',
        prefixe_piece: j.prefixe_piece ?? '',
        prochain_numero: Number(j.prochain_numero ?? 1),
        numerotation: j.numerotation ?? 'continue',
        saisie_analytique: !!j.saisie_analytique,
        rapprochement: !!j.rapprochement,
        compte_rapprochement: j.compte_rapprochement ?? '',
        description: j.description ?? '',
        is_active: j.is_active,
        is_system: j.is_system,
    };
    rapprochementMode.value = normalizeRapprochementMode(j.rapprochement_sur ?? (j.compte_rapprochement ? 'dedie' : 'tresorerie'));
    contrepartieLookup.value = emptyLookup();
    tresorerieLookup.value = emptyLookup();
    rapprochementLookup.value = emptyLookup();
    showJournalModal.value = true;
    if (journalForm.value.compte_contrepartie) scheduleLookup('contrepartie', false);
    if (journalForm.value.compte_tresorerie) scheduleLookup('tresorerie', false);
    if (journalForm.value.compte_rapprochement) scheduleLookup('rapprochement', false);
}

async function saveJournal(createAnother: boolean | Event = false) {
    const another = createAnother === true && !journalForm.value.id;
    savingJournal.value = true;
    saveAndNewJournal.value = another;
    journalModalFeedback.value = null;
    try {
        const payload = {
            code: journalForm.value.code.trim().toUpperCase(),
            libelle: journalForm.value.libelle.trim(),
            type: journalForm.value.type,
            compte_contrepartie: showContrepartieAccount.value ? journalForm.value.compte_contrepartie.trim() || null : null,
            mode_contrepartie: journalForm.value.mode_contrepartie,
            compte_tresorerie: journalForm.value.compte_tresorerie.trim() || null,
            prefixe_piece: journalForm.value.prefixe_piece.trim().toUpperCase() || null,
            prochain_numero: Number(journalForm.value.prochain_numero || 1),
            numerotation: journalForm.value.numerotation,
            saisie_analytique: journalForm.value.saisie_analytique,
            rapprochement: journalForm.value.rapprochement,
            rapprochement_sur: journalForm.value.rapprochement && isTreasuryJournal.value ? rapprochementMode.value : null,
            compte_rapprochement:
                journalForm.value.rapprochement && isTreasuryJournal.value && rapprochementMode.value === 'dedie'
                    ? journalForm.value.compte_rapprochement.trim() || null
                    : null,
            description: journalForm.value.description.trim() || null,
            is_active: journalForm.value.is_active,
        };
        const url = journalForm.value.id ? `/journal-comptables/${journalForm.value.id}` : '/journal-comptables';
        const method = journalForm.value.id ? 'put' : 'post';
        const response = await axiosInstance()[method](url, payload);
        const successMessage = response.data?.message || 'Journal enregistré.';
        await loadJournals();

        if (another) {
            resetJournalForm();
            journalModalFeedback.value = { type: 'success', text: successMessage };
            setTimeout(() => {
                const el = document.getElementById('journal-code') as HTMLInputElement | null;
                el?.focus();
            }, 50);
        } else {
            journalFeedback.value = { type: 'success', text: successMessage };
            closeJournalModal();
            resetJournalForm();
        }
    } catch (error: any) {
        const validationErrors = error?.response?.data?.errors;
        const firstError = validationErrors && typeof validationErrors === 'object' ? Object.values(validationErrors)[0] : null;
        const msg =
            (Array.isArray(firstError) ? String(firstError[0]) : firstError ? String(firstError) : null) ||
            error?.response?.data?.message ||
            "Erreur lors de l'enregistrement du journal.";
        journalModalFeedback.value = { type: 'error', text: msg };
    } finally {
        savingJournal.value = false;
        saveAndNewJournal.value = false;
    }
}

async function resetJournal(j: JournalComptable) {
    if (!j.is_system) return;
    if (!window.confirm(`Réinitialiser le journal "${j.libelle}" aux valeurs par défaut ?`)) return;
    deletingJournalId.value = j.id;
    journalFeedback.value = null;
    try {
        const response = await axiosInstance().post(`/journal-comptables/${j.id}/reset`);
        journalFeedback.value = { type: 'success', text: response.data?.message || 'Journal réinitialisé.' };
        await loadJournals();
    } catch (error: any) {
        journalFeedback.value = { type: 'error', text: error?.response?.data?.message || 'Réinitialisation impossible.' };
    } finally {
        deletingJournalId.value = null;
    }
}

async function removeJournal(j: JournalComptable) {
    if (j.is_system) return;
    if (!window.confirm(`Supprimer le journal \"${j.libelle}\" ?`)) return;
    deletingJournalId.value = j.id;
    journalFeedback.value = null;
    try {
        const response = await axiosInstance().delete(`/journal-comptables/${j.id}`);
        journalFeedback.value = { type: 'success', text: response.data?.message || 'Journal supprimé.' };
        await loadJournals();
    } catch (error: any) {
        journalFeedback.value = { type: 'error', text: error?.response?.data?.message || 'Suppression impossible.' };
    } finally {
        deletingJournalId.value = null;
    }
}

async function save() {
    saving.value = true;
    errors.value = {};
    feedback.value = null;
    try {
        const payload = {
            ...form.value,
            monnaie_code_iso: form.value.monnaie_code_iso.toUpperCase().trim(),
            monnaie_sigle: form.value.monnaie_sigle.trim(),
            monnaie_nom: form.value.monnaie_nom.trim(),
        };
        const response = await axiosInstance().put('/parametres-comptables', payload);
        if (response.data?.success) {
            feedback.value = { type: 'success', text: response.data.message || 'Paramètres comptables enregistrés.' };
        }
    } catch (error: any) {
        const validationErrors = error?.response?.data?.errors;
        if (validationErrors && typeof validationErrors === 'object') {
            const mapped: Record<string, string> = {};
            for (const [key, value] of Object.entries(validationErrors)) {
                mapped[key] = Array.isArray(value) ? String(value[0]) : String(value);
            }
            errors.value = mapped;
            feedback.value = { type: 'error', text: 'Veuillez corriger les champs indiqués.' };
        } else {
            feedback.value = { type: 'error', text: error?.response?.data?.message || "Erreur lors de l'enregistrement." };
        }
    } finally {
        saving.value = false;
    }
}

onMounted(async () => {
    await Promise.all([load(), loadCategories(), loadJournals()]);
    if (props.section) {
        setTimeout(() => scrollToSection(props.section as 'comptes' | 'monnaie' | 'categories' | 'journaux'), 50);
    }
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
