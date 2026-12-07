<template>
    <div class="min-h-full bg-slate-50/70 p-4 sm:p-6">
        <div class="mx-auto max-w-7xl space-y-5">
            <!-- En-tête -->
            <section class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
                <div class="relative bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-700 px-5 py-6 sm:px-7 sm:py-7">
                    <div
                        class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(255,255,255,0.22),transparent_45%),radial-gradient(circle_at_bottom_left,rgba(255,255,255,0.12),transparent_35%)]"
                    ></div>
                    <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                        <div class="max-w-2xl">
                            <div
                                class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold tracking-wide text-emerald-50 ring-1 ring-white/20 backdrop-blur-sm"
                            >
                                <Package class="h-3.5 w-3.5" />
                                Paramètres catalogue
                            </div>
                            <h1 class="mt-3 text-2xl font-bold tracking-tight text-white sm:text-3xl">Gestion des conditionnements</h1>
                            <p class="mt-2 max-w-xl text-sm leading-6 text-emerald-50/90">
                                Configurez les unités de conditionnement, leurs multiplicateurs et les libellés affichés dans vos documents.
                            </p>
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-2xl bg-white/10 px-4 py-3 ring-1 ring-white/15 backdrop-blur-sm">
                                    <p class="text-[11px] font-medium tracking-wide text-emerald-100 uppercase">Total</p>
                                    <p class="mt-1 text-xl font-bold text-white">{{ conditionnements.length }}</p>
                                </div>
                                <div class="rounded-2xl bg-white/10 px-4 py-3 ring-1 ring-white/15 backdrop-blur-sm">
                                    <p class="text-[11px] font-medium tracking-wide text-emerald-100 uppercase">Affichés</p>
                                    <p class="mt-1 text-xl font-bold text-white">{{ filteredConditionnements.length }}</p>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="openCreateModal"
                                class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white px-4 py-3 text-sm font-semibold text-emerald-700 shadow-lg shadow-emerald-950/10 transition hover:-translate-y-0.5 hover:bg-emerald-50 focus:ring-2 focus:ring-white/70 focus:outline-none"
                            >
                                <Plus class="h-4 w-4" />
                                Nouveau conditionnement
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Barre d'outils -->
                <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                    <div class="relative w-full sm:max-w-md">
                        <Search class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Rechercher un conditionnement, un libellé..."
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pr-10 pl-10 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-100 focus:outline-none"
                        />
                        <button
                            v-if="searchQuery"
                            type="button"
                            @click="searchQuery = ''"
                            class="absolute top-1/2 right-2.5 -translate-y-1/2 rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            title="Effacer"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="loadConditionnements"
                        :disabled="loading"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <RefreshCw class="h-4 w-4" :class="{ 'animate-spin': loading }" />
                        Actualiser
                    </button>
                </div>

                <!-- Contenu -->
                <div class="px-5 py-5 sm:px-7">
                    <!-- Chargement -->
                    <div v-if="loading" class="flex flex-col items-center justify-center py-16 text-center">
                        <div class="relative">
                            <div class="h-12 w-12 rounded-full border-4 border-emerald-100"></div>
                            <div class="absolute inset-0 h-12 w-12 animate-spin rounded-full border-4 border-transparent border-t-emerald-500"></div>
                        </div>
                        <p class="mt-4 text-sm font-medium text-slate-600">Chargement des conditionnements...</p>
                        <p class="mt-1 text-xs text-slate-400">Merci de patienter un instant.</p>
                    </div>

                    <!-- État vide -->
                    <div
                        v-else-if="filteredConditionnements.length === 0"
                        class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-14 text-center"
                    >
                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-600">
                            <PackageOpen class="h-7 w-7" />
                        </div>
                        <h3 class="mt-4 text-base font-semibold text-slate-800">
                            {{ searchQuery ? 'Aucun résultat trouvé' : 'Aucun conditionnement enregistré' }}
                        </h3>
                        <p class="mt-1 max-w-sm text-sm text-slate-500">
                            {{
                                searchQuery
                                    ? 'Essayez avec un autre terme de recherche ou effacez le filtre.'
                                    : 'Créez votre premier conditionnement pour définir les unités utilisées dans vos documents.'
                            }}
                        </p>
                        <button
                            v-if="!searchQuery"
                            type="button"
                            @click="openCreateModal"
                            class="mt-5 inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700"
                        >
                            <Plus class="h-4 w-4" />
                            Ajouter un conditionnement
                        </button>
                        <button
                            v-else
                            type="button"
                            @click="searchQuery = ''"
                            class="mt-5 inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
                        >
                            <X class="h-4 w-4" />
                            Effacer la recherche
                        </button>
                    </div>

                    <!-- Table -->
                    <div v-else class="overflow-hidden rounded-2xl border border-slate-200">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50/80">
                                    <tr>
                                        <th class="px-4 py-3.5 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase sm:px-5">
                                            Conditionnement
                                        </th>
                                        <th
                                            class="hidden px-4 py-3.5 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase sm:table-cell sm:px-5"
                                        >
                                            Unité de base
                                        </th>
                                        <th class="px-4 py-3.5 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase sm:px-5">
                                            Multiplicateur
                                        </th>
                                        <th
                                            class="hidden px-4 py-3.5 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase sm:px-5 lg:table-cell"
                                        >
                                            Description
                                        </th>
                                        <th
                                            class="hidden px-4 py-3.5 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase sm:table-cell sm:px-5"
                                        >
                                            Sous-conditionnement
                                        </th>
                                        <th class="px-4 py-3.5 text-right text-[11px] font-semibold tracking-wider text-slate-500 uppercase sm:px-5">
                                            <span class="sr-only">Actions</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <tr
                                        v-for="item in filteredConditionnements"
                                        :key="item.id"
                                        class="group transition-colors hover:bg-emerald-50/30"
                                    >
                                        <td class="px-4 py-4 sm:px-5">
                                            <div class="flex items-center gap-3">
                                                <div
                                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-100 to-teal-100 text-emerald-700 ring-1 ring-emerald-200/60"
                                                >
                                                    <Boxes class="h-[18px] w-[18px]" />
                                                </div>
                                                <div class="min-w-0">
                                                    <p class="truncate text-sm font-semibold text-slate-800">{{ item.conditionnement }}</p>
                                                    <p class="text-xs text-slate-400">
                                                        <span class="sm:hidden"
                                                            >{{ item.libelle || '—'
                                                            }}<template v-if="item.sous_conditionnement?.conditionnement">
                                                                · Sous-cond. : {{ item.sous_conditionnement.conditionnement }}</template
                                                            >
                                                            · </span
                                                        >ID #{{ item.id }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="hidden px-4 py-4 sm:table-cell sm:px-5">
                                            <span
                                                class="inline-flex w-fit items-center rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700"
                                            >
                                                {{ item.libelle || '—' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-4 sm:px-5">
                                            <span
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200/70 ring-inset"
                                            >
                                                <Hash class="h-3 w-3" />
                                                × {{ formatMultiplicateur(item.multiplicateur) }}
                                            </span>
                                        </td>
                                        <td class="hidden px-4 py-4 sm:px-5 lg:table-cell">
                                            <p class="max-w-xs truncate text-sm text-slate-500" :title="item.description || ''">
                                                {{ item.description || '—' }}
                                            </p>
                                        </td>
                                        <td class="hidden px-4 py-4 sm:table-cell sm:px-5">
                                            <span
                                                v-if="item.sous_conditionnement?.conditionnement"
                                                class="inline-flex w-fit items-center rounded-lg bg-sky-50 px-2.5 py-1 text-xs font-medium text-sky-700 ring-1 ring-sky-200/70 ring-inset"
                                            >
                                                {{ item.sous_conditionnement.conditionnement }}
                                            </span>
                                            <span v-else class="text-sm text-slate-400">—</span>
                                        </td>
                                        <td class="px-4 py-4 sm:px-5">
                                            <div class="flex justify-end">
                                                <button
                                                    type="button"
                                                    :ref="(el) => setMenuButtonRef(item.id, el)"
                                                    @click.stop="toggleActionMenu(item.id)"
                                                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700 focus:ring-2 focus:ring-emerald-200 focus:outline-none"
                                                    :class="activeMenuId === item.id ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : ''"
                                                    :aria-label="`Actions pour ${item.conditionnement}`"
                                                    title="Actions"
                                                >
                                                    <EllipsisVertical class="h-4 w-4" />
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Modal création / édition -->
        <Teleport to="body">
            <Transition name="modal-fade">
                <div
                    v-if="showFormModal"
                    class="fixed inset-0 z-[1000] flex items-center justify-center bg-slate-950/55 p-4 backdrop-blur-sm"
                    @click.self="closeFormModal"
                >
                    <div
                        class="w-full max-w-2xl overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-2xl"
                        role="dialog"
                        aria-modal="true"
                    >
                        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                            <div class="flex items-start gap-4">
                                <div
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-lg shadow-emerald-600/20"
                                >
                                    <component :is="isEditing ? Pencil : Plus" class="h-5 w-5" />
                                </div>
                                <div>
                                    <h2 class="text-lg font-bold text-slate-900">
                                        {{ isEditing ? 'Modifier le conditionnement' : 'Nouveau conditionnement' }}
                                    </h2>
                                    <p class="mt-0.5 text-sm text-slate-500">
                                        {{
                                            isEditing
                                                ? 'Mettez à jour les informations du conditionnement.'
                                                : 'Ajoutez un nouveau conditionnement au catalogue.'
                                        }}
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="closeFormModal"
                                class="rounded-xl p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                                aria-label="Fermer"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>

                        <form @submit.prevent="saveConditionnement" class="px-6 py-6">
                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label for="cond-name" class="mb-1.5 block text-sm font-medium text-slate-700">
                                        Nom du conditionnement <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        id="cond-name"
                                        v-model="form.conditionnement"
                                        type="text"
                                        placeholder="Ex : Carton 24 bouteilles"
                                        class="w-full rounded-xl border px-3.5 py-2.5 text-sm transition focus:ring-4 focus:outline-none"
                                        :class="
                                            errors.conditionnement
                                                ? 'border-red-300 bg-red-50/30 focus:border-red-400 focus:ring-red-100'
                                                : 'border-slate-200 bg-white focus:border-emerald-400 focus:ring-emerald-100'
                                        "
                                    />
                                    <p v-if="errors.conditionnement" class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-600">
                                        <CircleAlert class="h-3.5 w-3.5" /> {{ errors.conditionnement }}
                                    </p>
                                    <p v-else class="mt-1.5 text-xs text-slate-400">Identifiant utilisé pour associer ce réglage aux articles.</p>
                                </div>

                                <div>
                                    <label for="cond-libelle" class="mb-1.5 block text-sm font-medium text-slate-700">
                                        Unité de base <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        id="cond-libelle"
                                        v-model="form.libelle"
                                        type="text"
                                        placeholder="Ex : Bouteille, Pièce, Sachet"
                                        class="w-full rounded-xl border px-3.5 py-2.5 text-sm transition focus:ring-4 focus:outline-none"
                                        :class="
                                            errors.libelle
                                                ? 'border-red-300 bg-red-50/30 focus:border-red-400 focus:ring-red-100'
                                                : 'border-slate-200 bg-white focus:border-emerald-400 focus:ring-emerald-100'
                                        "
                                    />
                                    <p v-if="errors.libelle" class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-600">
                                        <CircleAlert class="h-3.5 w-3.5" /> {{ errors.libelle }}
                                    </p>
                                    <p v-else class="mt-1.5 text-xs text-slate-400">Unité affichée pour le reste après division (ex. Bouteille).</p>
                                </div>

                                <div>
                                    <label for="cond-mult" class="mb-1.5 block text-sm font-medium text-slate-700">
                                        Multiplicateur <span class="text-red-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <input
                                            id="cond-mult"
                                            v-model.number="form.multiplicateur"
                                            type="number"
                                            min="1"
                                            step="1"
                                            placeholder="Ex : 24"
                                            class="w-full rounded-xl border px-3.5 py-2.5 pr-20 text-sm transition focus:ring-4 focus:outline-none"
                                            :class="
                                                errors.multiplicateur
                                                    ? 'border-red-300 bg-red-50/30 focus:border-red-400 focus:ring-red-100'
                                                    : 'border-slate-200 bg-white focus:border-emerald-400 focus:ring-emerald-100'
                                            "
                                        />
                                        <span
                                            class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs font-medium text-slate-400"
                                        >
                                            {{ form.libelle || 'unités' }}
                                        </span>
                                    </div>
                                    <p v-if="errors.multiplicateur" class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-600">
                                        <CircleAlert class="h-3.5 w-3.5" /> {{ displayNumber(errors.multiplicateur) }}
                                    </p>
                                    <p v-else class="mt-1.5 text-xs text-slate-400">Nombre d’éléments par conditionnement.</p>
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="cond-sub" class="mb-1.5 block text-sm font-medium text-slate-700">
                                        Sous-conditionnement <span class="font-normal text-slate-400">(optionnel)</span>
                                    </label>
                                    <select
                                        id="cond-sub"
                                        v-model="form.sous_conditionnement_uuid"
                                        class="w-full rounded-xl border px-3.5 py-2.5 text-sm transition focus:ring-4 focus:outline-none"
                                        :class="
                                            errors.sous_conditionnement_id
                                                ? 'border-red-300 bg-red-50/30 focus:border-red-400 focus:ring-red-100'
                                                : 'border-slate-200 bg-white focus:border-emerald-400 focus:ring-emerald-100'
                                        "
                                    >
                                        <option :value="null">Aucun (unité de base)</option>
                                        <option v-for="opt in sousConditionnementOptions" :key="routeIdentifier(opt)" :value="routeIdentifier(opt)">
                                            {{ opt.conditionnement }}{{ opt.libelle ? ` — ${opt.libelle}` : '' }}
                                        </option>
                                    </select>
                                    <p v-if="errors.sous_conditionnement_id" class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-600">
                                        <CircleAlert class="h-3.5 w-3.5" /> {{ errors.sous_conditionnement_id }}
                                    </p>
                                    <p v-else class="mt-1.5 text-xs text-slate-400">
                                        Si ce conditionnement contient un autre (ex. Palette → Carton), sélectionnez-le ici.
                                    </p>
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="cond-desc" class="mb-1.5 block text-sm font-medium text-slate-700">
                                        Description <span class="font-normal text-slate-400">(optionnel)</span>
                                    </label>
                                    <textarea
                                        id="cond-desc"
                                        v-model="form.description"
                                        rows="3"
                                        placeholder="Ajoutez une description utile pour l’équipe..."
                                        class="w-full resize-none rounded-xl border px-3.5 py-2.5 text-sm transition focus:ring-4 focus:outline-none"
                                        :class="
                                            errors.description
                                                ? 'border-red-300 bg-red-50/30 focus:border-red-400 focus:ring-red-100'
                                                : 'border-slate-200 bg-white focus:border-emerald-400 focus:ring-emerald-100'
                                        "
                                    ></textarea>
                                    <p v-if="errors.description" class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-600">
                                        <CircleAlert class="h-3.5 w-3.5" /> {{ errors.description }}
                                    </p>
                                </div>
                            </div>

                            <div class="mt-7 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                                <button
                                    type="button"
                                    @click="closeFormModal"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
                                >
                                    Annuler
                                </button>
                                <button
                                    type="submit"
                                    :disabled="saving"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700 focus:ring-4 focus:ring-emerald-100 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    <LoaderCircle v-if="saving" class="h-4 w-4 animate-spin" />
                                    <Save v-else class="h-4 w-4" />
                                    {{ saving ? 'Enregistrement...' : isEditing ? 'Enregistrer les modifications' : 'Créer le conditionnement' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Modal confirmation suppression -->
        <Teleport to="body">
            <Transition name="modal-fade">
                <div
                    v-if="showDeleteModal"
                    class="fixed inset-0 z-[1000] flex items-center justify-center bg-slate-950/55 p-4 backdrop-blur-sm"
                    @click.self="closeDeleteModal"
                >
                    <div
                        class="w-full max-w-md overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-2xl"
                        role="dialog"
                        aria-modal="true"
                    >
                        <div class="px-6 pt-6">
                            <div class="flex items-start gap-4">
                                <div
                                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-red-100 text-red-600 ring-8 ring-red-50"
                                >
                                    <Trash2 class="h-5 w-5" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h2 class="text-lg font-bold text-slate-900">Supprimer le conditionnement</h2>
                                    <p class="mt-1 text-sm leading-6 text-slate-500">
                                        Vous êtes sur le point de supprimer
                                        <span class="font-semibold text-slate-700">« {{ itemToDelete?.conditionnement }} »</span>. Cette action est
                                        irréversible.
                                    </p>
                                </div>
                            </div>

                            <div v-if="itemToDelete" class="mt-5 rounded-2xl border border-slate-200 bg-slate-50/80 p-4">
                                <dl class="space-y-2 text-sm">
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-slate-500">Libellé</dt>
                                        <dd class="font-medium text-slate-700">{{ itemToDelete.libelle || '—' }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-slate-500">Multiplicateur</dt>
                                        <dd class="font-medium text-slate-700">× {{ formatMultiplicateur(itemToDelete.multiplicateur) }}</dd>
                                    </div>
                                </dl>
                            </div>
                        </div>

                        <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-100 px-6 py-5 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                @click="closeDeleteModal"
                                :disabled="deleting"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 disabled:opacity-60"
                            >
                                Annuler
                            </button>
                            <button
                                type="button"
                                @click="deleteConditionnement"
                                :disabled="deleting"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-red-600/20 transition hover:bg-red-700 focus:ring-4 focus:ring-red-100 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <LoaderCircle v-if="deleting" class="h-4 w-4 animate-spin" />
                                <Trash2 v-else class="h-4 w-4" />
                                {{ deleting ? 'Suppression...' : 'Supprimer' }}
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Menu actions -->
        <Teleport to="body">
            <Transition name="modal-fade">
                <div
                    v-if="activeMenuId !== null"
                    id="conditionnement-actions-menu"
                    class="fixed z-[1100] overflow-hidden rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl shadow-slate-900/10"
                    :style="menuPosition"
                >
                    <button
                        type="button"
                        class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-700"
                        @click="
                            (() => {
                                const item = conditionnements.find((c) => c.id === activeMenuId);
                                if (item) openEditModal(item);
                            })()
                        "
                    >
                        <Pencil class="h-4 w-4" />
                        Modifier
                    </button>
                    <button
                        type="button"
                        class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-red-600 transition hover:bg-red-50"
                        @click="
                            (() => {
                                const item = conditionnements.find((c) => c.id === activeMenuId);
                                if (item) openDeleteModal(item);
                            })()
                        "
                    >
                        <Trash2 class="h-4 w-4" />
                        Supprimer
                    </button>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { routeIdentifier } from '@/utils/uuidForeignKeys';
import {
    Boxes,
    CircleAlert,
    EllipsisVertical,
    Hash,
    LoaderCircle,
    Package,
    PackageOpen,
    Pencil,
    Plus,
    RefreshCw,
    Save,
    Search,
    Trash2,
    X,
} from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref } from 'vue';

interface Conditionnement {
    id: string | number;
    uuid?: string | null;
    conditionnement: string;
    libelle: string;
    multiplicateur: number | string;
    sous_conditionnement_id?: string | number | null;
    sous_conditionnement_uuid?: string | null;
    sous_conditionnement?: Conditionnement | null;
    description?: string | null;
    created_at: string;
    updated_at: string;
}

interface ConditionnementForm {
    id: string | number | null;
    uuid: string | null;
    conditionnement: string;
    libelle: string;
    multiplicateur: number;
    sous_conditionnement_id: string | number | null;
    sous_conditionnement_uuid: string | null;
    description: string;
}

type FormErrors = Record<keyof Omit<ConditionnementForm, 'id'>, string>;

const conditionnements = ref<Conditionnement[]>([]);
const loading = ref(false);
const saving = ref(false);
const deleting = ref(false);
const showFormModal = ref(false);
const showDeleteModal = ref(false);
const isEditing = ref(false);
const searchQuery = ref('');
const itemToDelete = ref<Conditionnement | null>(null);

const activeMenuId = ref<string | number | null>(null);
const menuPosition = ref<Record<string, string>>({});
const menuButtonRefs = ref(new Map<string | number, HTMLElement>());

const form = reactive<ConditionnementForm>({
    id: null,
    uuid: null,
    conditionnement: '',
    libelle: '',
    multiplicateur: 1,
    sous_conditionnement_id: null,
    sous_conditionnement_uuid: null,
    description: '',
});

const errors = reactive<FormErrors>({
    conditionnement: '',
    libelle: '',
    multiplicateur: '',
    sous_conditionnement_id: '',
    sous_conditionnement_uuid: '',
    description: '',
});

const filteredConditionnements = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();
    if (!query) return conditionnements.value;
    return conditionnements.value.filter((item) => {
        const haystack = [
            item.conditionnement,
            item.libelle,
            item.description ?? '',
            String(item.multiplicateur),
            item.sous_conditionnement?.conditionnement ?? '',
        ]
            .join(' ')
            .toLowerCase();
        return haystack.includes(query);
    });
});

const sousConditionnementOptions = computed(() => conditionnements.value.filter((item) => item.id !== form.id));

function toast(type: 'success' | 'error' | 'warning' | 'info', message: string, duration?: number): void {
    const api = (window as unknown as { $toast?: Record<string, (msg: string, dur?: number) => void> }).$toast;
    api?.[type]?.(message, duration);
}

function clearErrors(): void {
    errors.conditionnement = '';
    errors.libelle = '';
    errors.multiplicateur = '';
    errors.sous_conditionnement_id = '';
    errors.sous_conditionnement_uuid = '';
    errors.description = '';
}

function resetForm(): void {
    form.id = null;
    form.uuid = null;
    form.conditionnement = '';
    form.libelle = '';
    form.multiplicateur = 1;
    form.sous_conditionnement_id = null;
    form.sous_conditionnement_uuid = null;
    form.description = '';
    clearErrors();
}

function openCreateModal(): void {
    resetForm();
    isEditing.value = false;
    showFormModal.value = true;
}

function openEditModal(item: Conditionnement): void {
    closeActionMenu();
    clearErrors();
    form.id = item.id;
    form.uuid = item.uuid ?? null;
    form.conditionnement = item.conditionnement ?? '';
    form.libelle = item.libelle ?? '';
    form.multiplicateur = Number(item.multiplicateur) || 1;
    form.sous_conditionnement_id = item.sous_conditionnement_id ?? null;
    form.sous_conditionnement_uuid = item.sous_conditionnement_uuid ?? null;
    form.description = item.description ?? '';
    isEditing.value = true;
    showFormModal.value = true;
}

function closeFormModal(): void {
    if (saving.value) return;
    showFormModal.value = false;
}

function openDeleteModal(item: Conditionnement): void {
    closeActionMenu();
    itemToDelete.value = item;
    showDeleteModal.value = true;
}

function closeDeleteModal(): void {
    if (deleting.value) return;
    showDeleteModal.value = false;
    itemToDelete.value = null;
}

function setMenuButtonRef(id: string | number, el: unknown): void {
    if (el instanceof HTMLElement) {
        menuButtonRefs.value.set(id, el);
    } else {
        menuButtonRefs.value.delete(id);
    }
}

function updateMenuPosition(): void {
    if (activeMenuId.value === null) return;
    const btn = menuButtonRefs.value.get(activeMenuId.value);
    if (!btn) return;

    const rect = btn.getBoundingClientRect();
    const panelWidth = 192;
    const panelHeight = 112;
    const left = Math.max(8, Math.min(rect.right - panelWidth, window.innerWidth - panelWidth - 8));
    const openAbove = window.innerHeight - rect.bottom < panelHeight + 8 && rect.top > panelHeight + 8;

    menuPosition.value = {
        left: `${left}px`,
        width: `${panelWidth}px`,
        ...(openAbove ? { bottom: `${window.innerHeight - rect.top + 6}px` } : { top: `${rect.bottom + 6}px` }),
    };
}

function toggleActionMenu(id: string | number): void {
    if (activeMenuId.value === id) {
        closeActionMenu();
        return;
    }
    activeMenuId.value = id;
    void nextTick(updateMenuPosition);
}

function closeActionMenu(): void {
    activeMenuId.value = null;
}

function handleMenuOutsideClick(event: PointerEvent): void {
    if (activeMenuId.value === null) return;
    const target = event.target as Node;
    const btn = menuButtonRefs.value.get(activeMenuId.value);
    const panel = document.getElementById('conditionnement-actions-menu');
    if (btn?.contains(target) || panel?.contains(target)) return;
    closeActionMenu();
}

function handleMenuViewportChange(): void {
    if (activeMenuId.value !== null) updateMenuPosition();
}

function handleMenuEscape(event: KeyboardEvent): void {
    if (event.key === 'Escape' && activeMenuId.value !== null) closeActionMenu();
}

function validateForm(): boolean {
    clearErrors();
    let valid = true;

    if (!form.conditionnement.trim()) {
        errors.conditionnement = 'Le nom du conditionnement est obligatoire.';
        valid = false;
    }
    if (!form.libelle.trim()) {
        errors.libelle = 'Le libellé est obligatoire.';
        valid = false;
    }
    if (!Number.isFinite(Number(form.multiplicateur)) || Number(form.multiplicateur) < 1) {
        errors.multiplicateur = 'Le multiplicateur doit être supérieur ou égal à 1.';
        valid = false;
    }

    return valid;
}

function applyValidationErrors(validationErrors?: Record<string, string[]>): void {
    if (!validationErrors) return;
    (Object.keys(errors) as Array<keyof FormErrors>).forEach((field) => {
        if (validationErrors[field]?.[0]) {
            errors[field] = validationErrors[field][0];
        }
    });
}

async function loadConditionnements(): Promise<void> {
    loading.value = true;
    try {
        const response = await axiosInstance.get('/api/conditionnements');
        const result = response.data;
        if (result?.success) {
            conditionnements.value = Array.isArray(result.data) ? result.data : [];
        } else {
            conditionnements.value = [];
            toast('error', result?.message || 'Impossible de charger les conditionnements.');
        }
    } catch (error: unknown) {
        console.error('Erreur lors du chargement des conditionnements:', error);
        conditionnements.value = [];
        const err = error as { response?: { data?: { message?: string } }; message?: string };
        toast('error', err?.response?.data?.message || err?.message || 'Erreur de connexion lors du chargement.');
    } finally {
        loading.value = false;
    }
}

async function saveConditionnement(): Promise<void> {
    if (!validateForm()) {
        toast('warning', 'Veuillez corriger les champs indiqués.');
        return;
    }

    saving.value = true;
    try {
        const sousConditionnementUuid = typeof form.sous_conditionnement_uuid === 'string' ? form.sous_conditionnement_uuid || null : null;
        const payload = {
            conditionnement: form.conditionnement.trim(),
            libelle: form.libelle.trim(),
            multiplicateur: Number(form.multiplicateur),
            sous_conditionnement_id: sousConditionnementUuid ? null : form.sous_conditionnement_id || null,
            sous_conditionnement_uuid: sousConditionnementUuid,
            description: form.description.trim(),
            actif: true,
        };

        const isUpdate = isEditing.value && (form.id !== null || form.uuid !== null);
        const url = isUpdate ? `/api/conditionnements/${routeIdentifier(form)}` : '/api/conditionnements';
        const response = isUpdate ? await axiosInstance.put(url, payload) : await axiosInstance.post(url, payload);
        const result = response.data;

        if (result?.success) {
            const saved = result.data as Conditionnement;
            if (isUpdate) {
                const index = conditionnements.value.findIndex((c) => String(routeIdentifier(c)) === String(routeIdentifier(form)));
                if (index !== -1) conditionnements.value[index] = saved;
                toast('success', result.message || 'Conditionnement mis à jour avec succès.');
            } else {
                conditionnements.value.unshift(saved);
                toast('success', result.message || 'Conditionnement créé avec succès.');
            }
            showFormModal.value = false;
            resetForm();
        } else {
            applyValidationErrors(result?.errors);
            toast('error', result?.message || 'Enregistrement impossible.');
        }
    } catch (error: unknown) {
        console.error('Erreur lors de la sauvegarde:', error);
        const err = error as { response?: { data?: { message?: string; errors?: Record<string, string[]> } }; message?: string };
        applyValidationErrors(err?.response?.data?.errors);
        toast('error', err?.response?.data?.message || err?.message || 'Erreur de connexion lors de la sauvegarde.');
    } finally {
        saving.value = false;
    }
}

async function deleteConditionnement(): Promise<void> {
    if (!itemToDelete.value) return;

    deleting.value = true;
    try {
        const response = await axiosInstance.delete(`/api/conditionnements/${routeIdentifier(itemToDelete.value)}`);
        const result = response.data;

        if (result?.success) {
            conditionnements.value = conditionnements.value.filter((c) => String(routeIdentifier(c)) !== String(routeIdentifier(itemToDelete.value)));
            toast('success', result.message || 'Conditionnement supprimé avec succès.');
            closeDeleteModal();
        } else {
            toast('error', result?.message || 'Suppression impossible.');
        }
    } catch (error: unknown) {
        console.error('Erreur lors de la suppression:', error);
        const err = error as { response?: { data?: { message?: string } }; message?: string };
        toast('error', err?.response?.data?.message || err?.message || 'Erreur de connexion lors de la suppression.');
    } finally {
        deleting.value = false;
    }
}

function formatMultiplicateur(value: number | string): string {
    const num = Number(value);
    return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 4 }).format(Number.isFinite(num) ? num : 1);
}

onMounted(() => {
    document.addEventListener('pointerdown', handleMenuOutsideClick, true);
    document.addEventListener('keydown', handleMenuEscape);
    window.addEventListener('scroll', handleMenuViewportChange, true);
    window.addEventListener('resize', handleMenuViewportChange);
    void loadConditionnements();
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', handleMenuOutsideClick, true);
    document.removeEventListener('keydown', handleMenuEscape);
    window.removeEventListener('scroll', handleMenuViewportChange, true);
    window.removeEventListener('resize', handleMenuViewportChange);
});
</script>

<style scoped>
.modal-fade-enter-active,
.modal-fade-leave-active {
    transition: opacity 0.2s ease;
}
.modal-fade-enter-active .w-full,
.modal-fade-leave-active .w-full {
    transition:
        transform 0.2s ease,
        opacity 0.2s ease;
}
.modal-fade-enter-from,
.modal-fade-leave-to {
    opacity: 0;
}
.modal-fade-enter-from .w-full,
.modal-fade-leave-to .w-full {
    transform: translateY(8px) scale(0.98);
    opacity: 0;
}
</style>
