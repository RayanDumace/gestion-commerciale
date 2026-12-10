<template>
    <div class="space-y-6">
        <!-- En-tête -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M9 14.25l6-6m-5.25 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm6 6a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                        />
                    </svg>
                </div>
                <div>
                    <h1 class="text-2xl font-semibold text-slate-900">Gestion des taux de taxes</h1>
                    <p class="text-sm text-slate-500">Configurez et suivez les taux de taxes applicables.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                    @click="exportData"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"
                        />
                    </svg>
                    Exporter
                </button>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
                    @click="ouvrirAjout"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Ajouter un taux
                </button>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-slate-500">Total</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M3 13.5h4.5v6H3v-6zm6.75-6h4.5v12h-4.5v-12zM16.5 3h4.5v16.5h-4.5V3z"
                            />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-semibold text-slate-900">{{ stats.total || 0 }}</p>
                <p class="mt-1 text-xs text-slate-400">Taux enregistrés</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-slate-500">Actifs</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-semibold text-slate-900">{{ stats.actifs || 0 }}</p>
                <p class="mt-1 text-xs text-slate-400">Taux actuellement actifs</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-slate-500">Inactifs</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-rose-50 text-rose-600">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                            />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-semibold text-slate-900">{{ stats.inactifs || 0 }}</p>
                <p class="mt-1 text-xs text-slate-400">Taux désactivés</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-slate-500">Expirés</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-semibold text-slate-900">{{ stats.expires || 0 }}</p>
                <p class="mt-1 text-xs text-slate-400">Période de validité dépassée</p>
            </div>
        </div>

        <!-- Filtres -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                <div class="relative w-full lg:max-w-xs">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 105.4 5.4a7.5 7.5 0 0011.25 11.25z"
                            />
                        </svg>
                    </span>
                    <input
                        v-model="filtres.recherche"
                        type="text"
                        placeholder="Rechercher par code ou libellé..."
                        class="w-full rounded-lg border border-slate-200 bg-white py-2 pr-3 pl-9 text-sm text-slate-700 shadow-sm transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                    />
                </div>
                <select
                    v-model="filtres.categorie"
                    class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                >
                    <option value="">Toutes les catégories</option>
                    <option v-for="categorie in categoriesTaxe" :key="categorie.value" :value="categorie.value">
                        {{ categorie.label.split(' — ')[0] }}
                    </option>
                </select>
                <select
                    v-model="filtres.statut"
                    class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                >
                    <option value="">Tous les statuts</option>
                    <option value="actif">Actif</option>
                    <option value="inactif">Inactif</option>
                    <option value="en_attente">En attente</option>
                    <option value="expire">Expiré</option>
                </select>
                <button
                    type="button"
                    class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 shadow-sm transition hover:bg-slate-50 lg:ml-auto"
                    @click="reinitialiserFiltres"
                >
                    Réinitialiser
                </button>
            </div>
        </div>

        <!-- Tableau principal -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Liste des taux de taxes</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ tauxFiltres.length }} taux trouvé(s)</p>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 self-start rounded-lg px-2.5 py-1.5 text-sm font-medium text-indigo-600 transition hover:bg-indigo-50 sm:self-auto"
                    @click="refreshData"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M16.023 9.348h4.992V4.356m-4.992 4.992l-3.181-3.182a8.25 8.25 0 10-5.884 14.05m12.57-10.868a8.25 8.25 0 00-12.57 10.868"
                        />
                    </svg>
                    Actualiser
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th class="px-5 py-3 text-left">Code</th>
                            <th class="px-5 py-3 text-left">Libellé</th>
                            <th class="px-5 py-3 text-left">Taux</th>
                            <th class="px-5 py-3 text-left">Type</th>
                            <th class="px-5 py-3 text-left">Statut</th>
                            <th class="px-5 py-3 text-left">Période</th>
                            <th class="px-5 py-3 text-left">Créé par</th>
                            <th class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="taux in tauxFiltres" :key="taux.id" class="transition-colors hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="rounded-md bg-indigo-50 px-2 py-1 font-mono text-xs font-medium text-indigo-700">{{ taux.code }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-medium text-slate-900">{{ taux.libelle }}</div>
                                <div v-if="taux.description" class="mt-0.5 line-clamp-1 text-xs text-slate-500">{{ taux.description }}</div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <template v-if="taux.nature_calcul === 'montant_fixe'">
                                    <span class="text-lg font-semibold text-slate-900">{{ formatTaux(taux.montant_fixe) }}</span>
                                    <span class="ml-0.5 text-xs font-medium text-slate-400">FCFA</span>
                                </template>
                                <template v-else>
                                    <span class="text-lg font-semibold text-slate-900">{{ formatTaux(taux.taux_tva) }}</span>
                                    <span class="ml-0.5 text-xs font-medium text-slate-400">%</span>
                                </template>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span :class="taux.type_tva_class" class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium">
                                    {{ getCategorieLabel(taux.categorie_taxe) }}
                                </span>
                                <div v-if="taux.categorie_taxe === 'tva'" class="mt-1 text-[11px] text-slate-400">
                                    {{ taux.type_tva_label }}
                                </div>
                                <div v-else-if="taux.action_taxe" class="mt-1 text-[11px] text-slate-400">
                                    {{ getActionLabel(taux.action_taxe) }}
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span
                                    :class="taux.statut_class"
                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full bg-current opacity-70"></span>
                                    {{ taux.statut_label }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">
                                <template v-if="taux.date_debut || taux.date_fin">
                                    <div v-if="taux.date_debut">Début : {{ formatDate(taux.date_debut) }}</div>
                                    <div v-if="taux.date_fin">Fin : {{ formatDate(taux.date_fin) }}</div>
                                </template>
                                <span v-else class="text-slate-400">Permanent</span>
                            </td>
                            <td class="px-5 py-3.5 text-xs whitespace-nowrap text-slate-600">
                                {{ taux.created_by_user?.name || '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="relative inline-block text-left">
                                    <button
                                        type="button"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800"
                                        title="Actions"
                                        @click.stop="toggleMenu($event, taux.id)"
                                    >
                                        ⋯
                                    </button>
                                    <Teleport to="body">
                                        <div v-if="menuOuvert?.id === taux.id" class="fixed inset-0 z-[1990]" @click="fermerMenu"></div>
                                        <div
                                            v-if="menuOuvert?.id === taux.id"
                                            class="fixed z-[2000] w-48 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 shadow-xl"
                                            :style="{ top: menuOuvert.top + 'px', left: menuOuvert.left + 'px' }"
                                        >
                                            <button
                                                type="button"
                                                class="block w-full px-3.5 py-2 text-left text-sm text-slate-700 transition hover:bg-slate-50"
                                                @click="editTaux(taux)"
                                            >
                                                Modifier
                                            </button>
                                            <button
                                                type="button"
                                                class="block w-full px-3.5 py-2 text-left text-sm text-slate-700 transition hover:bg-slate-50"
                                                @click="duplicateTaux(taux)"
                                            >
                                                Dupliquer
                                            </button>
                                            <div class="my-1 h-px bg-slate-100"></div>
                                            <button
                                                type="button"
                                                class="block w-full px-3.5 py-2 text-left text-sm text-rose-600 transition hover:bg-rose-50"
                                                @click="confirmDelete(taux)"
                                            >
                                                Supprimer
                                            </button>
                                        </div>
                                    </Teleport>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="tauxFiltres.length === 0">
                            <td colspan="8" class="px-5 py-16">
                                <div class="flex flex-col items-center text-center">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M9 14.25l6-6m-5.25 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm6 6a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                            />
                                        </svg>
                                    </div>
                                    <p class="mt-3 text-sm font-medium text-slate-700">Aucun taux de taxe trouvé</p>
                                    <p class="mt-1 text-xs text-slate-500">Ajustez vos filtres ou ajoutez un nouveau taux.</p>
                                    <button type="button" class="mt-4 text-sm font-medium text-indigo-600 hover:text-indigo-700" @click="ouvrirAjout">
                                        Ajouter le premier taux
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Formulaire Ajout/Modification -->
        <Teleport to="body">
            <div
                v-if="showAdd || editedTaux"
                class="fixed inset-0 z-[1000] flex items-start justify-center overflow-y-auto bg-slate-900/40 p-4 backdrop-blur-sm"
            >
                <div class="my-6 w-full max-w-4xl overflow-hidden rounded-2xl bg-white shadow-2xl">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-200 bg-white px-6 py-5">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M9 14.25l6-6m-5.25 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm6 6a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                    />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-slate-900">
                                    {{ editedTaux ? 'Modifier un taux de taxe' : 'Ajouter un taux de taxe' }}
                                </h3>
                                <p class="mt-0.5 text-sm text-slate-500">Configurez la fiscalité, les comptes et les règles d'application.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            title="Fermer"
                            @click="closeForm"
                        >
                            ✕
                        </button>
                    </div>

                    <form @submit.prevent="saveTaux">
                        <div class="max-h-[calc(90vh-170px)] space-y-5 overflow-y-auto px-6 py-5">
                            <!-- Identification -->
                            <section class="rounded-xl border border-slate-200 p-5">
                                <div class="mb-4 flex items-center gap-2">
                                    <span
                                        class="flex h-6 w-6 items-center justify-center rounded-md bg-indigo-50 text-[11px] font-semibold text-indigo-600"
                                        >01</span
                                    >
                                    <h4 class="text-sm font-semibold text-slate-800">Identification</h4>
                                </div>
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-slate-700"
                                            >Code <span class="text-rose-500">*</span></label
                                        >
                                        <div class="flex items-center gap-2">
                                            <input
                                                v-model="form.code"
                                                placeholder="Ex : TVA-STD01"
                                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                                required
                                            />
                                            <button
                                                type="button"
                                                class="shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
                                                @click="genererCode"
                                            >
                                                Générer
                                            </button>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-slate-700"
                                            >Libellé <span class="text-rose-500">*</span></label
                                        >
                                        <input
                                            v-model="form.libelle"
                                            placeholder="Ex : TVA standard"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                            required
                                        />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Description</label>
                                        <textarea
                                            v-model="form.description"
                                            rows="2"
                                            placeholder="Description détaillée du taux de taxe"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                        ></textarea>
                                    </div>
                                </div>
                            </section>

                            <!-- Configuration fiscale -->
                            <section class="rounded-xl border border-slate-200 p-5">
                                <div class="mb-4 flex items-center gap-2">
                                    <span
                                        class="flex h-6 w-6 items-center justify-center rounded-md bg-indigo-50 text-[11px] font-semibold text-indigo-600"
                                        >02</span
                                    >
                                    <h4 class="text-sm font-semibold text-slate-800">Configuration fiscale</h4>
                                </div>
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-slate-700"
                                            >Type de taxe <span class="text-rose-500">*</span></label
                                        >
                                        <select
                                            v-model="form.categorie_taxe"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                            required
                                            @change="onCategorieChange"
                                        >
                                            <option v-for="categorie in categoriesTaxe" :key="categorie.value" :value="categorie.value">
                                                {{ categorie.label }}
                                            </option>
                                        </select>
                                    </div>
                                    <div v-if="form.categorie_taxe === 'tva'">
                                        <label class="mb-1.5 block text-sm font-medium text-slate-700"
                                            >Type de TVA <span class="text-rose-500">*</span></label
                                        >
                                        <select
                                            v-model="form.type_tva"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                            required
                                            @change="onTypeChange"
                                        >
                                            <option value="">Sélectionner le type</option>
                                            <option value="standard">Standard</option>
                                            <option value="reduit">Réduit</option>
                                            <option value="super_reduit">Super réduit</option>
                                            <option value="zero">Zéro</option>
                                            <option value="exonere">Exonéré</option>
                                        </select>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Nature du calcul</label>
                                        <div class="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1">
                                            <button
                                                type="button"
                                                class="rounded-lg px-3 py-2 text-sm font-medium transition"
                                                :class="
                                                    form.nature_calcul === 'pourcentage'
                                                        ? 'bg-white text-indigo-700 shadow-sm'
                                                        : 'text-slate-500 hover:text-slate-700'
                                                "
                                                @click="form.nature_calcul = 'pourcentage'"
                                            >
                                                Pourcentage (%)
                                            </button>
                                            <button
                                                type="button"
                                                class="rounded-lg px-3 py-2 text-sm font-medium transition"
                                                :class="
                                                    form.nature_calcul === 'montant_fixe'
                                                        ? 'bg-white text-indigo-700 shadow-sm'
                                                        : 'text-slate-500 hover:text-slate-700'
                                                "
                                                @click="form.nature_calcul = 'montant_fixe'"
                                            >
                                                Montant fixe
                                            </button>
                                        </div>
                                    </div>
                                    <div v-if="form.nature_calcul === 'pourcentage'">
                                        <label class="mb-1.5 block text-sm font-medium text-slate-700"
                                            >Taux (%) <span class="text-rose-500">*</span></label
                                        >
                                        <div class="relative">
                                            <input
                                                v-model.number="form.taux_tva"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                max="100"
                                                placeholder="Ex : 19,25"
                                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 pr-10 text-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                                required
                                            />
                                            <span class="absolute inset-y-0 right-3 flex items-center text-sm text-slate-400">%</span>
                                        </div>
                                    </div>
                                    <div v-else>
                                        <label class="mb-1.5 block text-sm font-medium text-slate-700"
                                            >Montant fixe <span class="text-rose-500">*</span></label
                                        >
                                        <div class="relative">
                                            <span class="absolute inset-y-0 left-3 flex items-center text-xs font-medium text-slate-400">FCFA</span>
                                            <input
                                                v-model.number="form.montant_fixe"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                placeholder="Ex : 5000"
                                                class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pr-3 pl-14 text-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                                required
                                            />
                                        </div>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Taux d'assujettissement (%)</label>
                                        <div class="relative">
                                            <input
                                                v-model.number="form.taux_assujettissement"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                max="100"
                                                placeholder="100"
                                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 pr-10 text-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                            />
                                            <span class="absolute inset-y-0 right-3 flex items-center text-sm text-slate-400">%</span>
                                        </div>
                                        <p class="mt-1.5 text-xs text-slate-500">Part de la base réellement soumise à cette taxe.</p>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Action fiscale</label>
                                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                            <button
                                                v-for="action in actionsTaxe"
                                                :key="action.value"
                                                type="button"
                                                class="rounded-xl border px-3 py-3 text-left transition"
                                                :class="
                                                    form.action_taxe === action.value
                                                        ? 'border-indigo-500 bg-indigo-50/60 ring-1 ring-indigo-500'
                                                        : 'border-slate-200 hover:border-slate-300 hover:bg-slate-50'
                                                "
                                                @click="form.action_taxe = action.value"
                                            >
                                                <span class="block text-sm font-semibold text-slate-900">{{ action.label }}</span>
                                                <span class="mt-0.5 block text-xs text-slate-500">{{ action.description }}</span>
                                            </button>
                                        </div>
                                    </div>
                                    <div v-if="form.categorie_taxe === 'tva'">
                                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Régime de TVA</label>
                                        <select
                                            v-model="form.regime_tva"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                        >
                                            <option value="debit">Débit (facturation)</option>
                                            <option value="encaissement">Encaissement (paiement)</option>
                                            <option value="mixte">Mixte</option>
                                        </select>
                                        <div class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">
                                            <strong class="text-slate-700">Débit</strong> : la TVA est due dès la facturation.
                                            <strong class="text-slate-700">Encaissement</strong> : elle est due à l'encaissement du paiement.
                                        </div>
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Périmètre d'application</label>
                                        <select
                                            v-model="form.perimetre"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                        >
                                            <option v-for="option in perimetres" :key="option.value" :value="option.value">
                                                {{ option.label }}
                                            </option>
                                        </select>
                                    </div>
                                </div>
                            </section>

                            <!-- Comptes -->
                            <section class="rounded-xl border border-slate-200 p-5">
                                <div class="mb-4 flex items-center gap-2">
                                    <span
                                        class="flex h-6 w-6 items-center justify-center rounded-md bg-indigo-50 text-[11px] font-semibold text-indigo-600"
                                        >03</span
                                    >
                                    <h4 class="text-sm font-semibold text-slate-800">Comptes et imputation</h4>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Compte de taxe</label>
                                    <div class="relative">
                                        <div class="relative">
                                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 105.4 5.4a7.5 7.5 0 0011.25 11.25z"
                                                    />
                                                </svg>
                                            </span>
                                            <input
                                                v-model="compteTaxeRecherche"
                                                type="text"
                                                placeholder="Rechercher un compte par numéro ou libellé..."
                                                class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pr-9 pl-9 text-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                                @focus="compteTaxeOuvert = true"
                                                @input="compteTaxeOuvert = true"
                                            />
                                            <button
                                                v-if="form.compte_taxe_numero"
                                                type="button"
                                                class="absolute inset-y-0 right-2 my-auto flex h-6 w-6 items-center justify-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                                                title="Effacer"
                                                @click="effacerCompteTaxe"
                                            >
                                                ✕
                                            </button>
                                        </div>
                                        <div v-if="compteTaxeOuvert" class="fixed inset-0 z-10" @click="compteTaxeOuvert = false"></div>
                                        <div
                                            v-if="compteTaxeOuvert"
                                            class="absolute z-20 mt-1 max-h-56 w-full overflow-auto rounded-xl border border-slate-200 bg-white py-1 shadow-xl"
                                        >
                                            <button
                                                v-for="compte in comptesFiltresTaxe"
                                                :key="compte.numero"
                                                type="button"
                                                class="flex w-full items-center gap-3 px-3 py-2 text-left text-sm transition hover:bg-slate-50"
                                                @click="choisirCompteTaxe(compte)"
                                            >
                                                <span class="font-mono text-xs font-medium text-indigo-600">{{ compte.numero }}</span>
                                                <span class="truncate text-slate-700">{{ compte.libelle }}</span>
                                            </button>
                                            <p v-if="comptesFiltresTaxe.length === 0" class="px-3 py-3 text-xs text-slate-500">
                                                Aucun compte ne correspond à votre recherche.
                                            </p>
                                        </div>
                                    </div>
                                    <p v-if="libelleCompteTaxe" class="mt-2 text-xs text-slate-500">
                                        Compte sélectionné :
                                        <span class="font-medium text-slate-700">{{ libelleCompteTaxe }}</span>
                                    </p>
                                </div>

                                <div class="mt-5 border-t border-slate-100 pt-5">
                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            <p class="text-sm font-medium text-slate-700">Comptes généraux d'application</p>
                                            <p class="mt-0.5 text-xs text-slate-500">Comptes sur lesquels cette taxe peut être appliquée.</p>
                                        </div>
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-2 self-start rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-sm font-medium text-indigo-700 transition hover:bg-indigo-100 sm:self-auto"
                                            @click="ouvrirComptesModal"
                                        >
                                            <span class="text-base leading-none">+</span>
                                            Ajouter un compte
                                        </button>
                                    </div>

                                    <div
                                        v-if="form.comptes_application.length"
                                        class="mt-3 divide-y divide-slate-100 rounded-xl border border-slate-200"
                                    >
                                        <div
                                            v-for="(compte, index) in form.comptes_application"
                                            :key="compte.numero"
                                            class="flex items-center justify-between gap-3 px-3 py-2.5"
                                        >
                                            <div class="flex min-w-0 items-center gap-3">
                                                <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs font-medium text-slate-700">{{
                                                    compte.numero
                                                }}</span>
                                                <span class="truncate text-sm text-slate-700">{{ compte.libelle }}</span>
                                            </div>
                                            <button
                                                type="button"
                                                class="shrink-0 rounded-md px-2 py-1 text-xs font-medium text-rose-600 transition hover:bg-rose-50"
                                                @click="retirerCompteApplication(index)"
                                            >
                                                Retirer
                                            </button>
                                        </div>
                                    </div>
                                    <div v-else class="mt-3 rounded-xl border border-dashed border-slate-200 px-4 py-6 text-center">
                                        <p class="text-xs text-slate-500">Aucun compte d'application sélectionné.</p>
                                    </div>
                                </div>
                            </section>

                            <!-- Validité et notes -->
                            <section class="rounded-xl border border-slate-200 p-5">
                                <div class="mb-4 flex items-center gap-2">
                                    <span
                                        class="flex h-6 w-6 items-center justify-center rounded-md bg-indigo-50 text-[11px] font-semibold text-indigo-600"
                                        >04</span
                                    >
                                    <h4 class="text-sm font-semibold text-slate-800">Validité et notes</h4>
                                </div>
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Date de début</label>
                                        <input
                                            v-model="form.date_debut"
                                            type="date"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Date de fin</label>
                                        <input
                                            v-model="form.date_fin"
                                            type="date"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                        />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Notes internes</label>
                                        <textarea
                                            v-model="form.notes"
                                            rows="2"
                                            placeholder="Notes pour usage interne"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                        ></textarea>
                                    </div>
                                </div>
                                <p class="mt-2 text-xs text-slate-500">Laissez les dates vides pour une validité permanente.</p>
                            </section>
                        </div>

                        <div
                            class="flex flex-col gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <label class="flex w-fit cursor-pointer items-center gap-3">
                                <input
                                    v-model="form.actif"
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                />
                                <span class="text-sm font-medium text-slate-700">Taux actif</span>
                            </label>
                            <div class="flex gap-3">
                                <button
                                    type="button"
                                    class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                                    @click="closeForm"
                                >
                                    Annuler
                                </button>
                                <button
                                    type="submit"
                                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:opacity-60"
                                    :disabled="loading"
                                >
                                    {{ editedTaux ? 'Enregistrer les modifications' : 'Enregistrer' }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- Modal de sélection des comptes généraux -->
        <Teleport to="body">
            <div
                v-if="showComptesModal"
                class="fixed inset-0 z-[3000] flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm"
            >
                <div class="my-10 w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4">
                        <div>
                            <h3 class="text-base font-semibold text-slate-900">Ajouter un compte d'application</h3>
                            <p class="mt-0.5 text-sm text-slate-500">Recherchez un compte par son numéro ou son libellé.</p>
                        </div>
                        <button
                            type="button"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            @click="showComptesModal = false"
                        >
                            ✕
                        </button>
                    </div>
                    <div class="border-b border-slate-200 px-5 py-3">
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 105.4 5.4a7.5 7.5 0 0011.25 11.25z"
                                    />
                                </svg>
                            </span>
                            <input
                                v-model="modalRecherche"
                                type="text"
                                placeholder="Rechercher un compte..."
                                class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pr-3 pl-9 text-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                            />
                        </div>
                    </div>
                    <div class="max-h-[55vh] overflow-y-auto px-2 py-2">
                        <button
                            v-for="compte in comptesFiltresModal"
                            :key="compte.numero"
                            type="button"
                            class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-left transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="compteEstSelectionne(compte.numero)"
                            @click="ajouterCompteApplication(compte)"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="rounded-md bg-indigo-50 px-2 py-0.5 font-mono text-xs font-medium text-indigo-700">{{
                                    compte.numero
                                }}</span>
                                <span class="truncate text-sm text-slate-700">{{ compte.libelle }}</span>
                            </div>
                            <span v-if="compteEstSelectionne(compte.numero)" class="shrink-0 text-xs font-medium text-slate-400">Déjà ajouté</span>
                            <span v-else class="shrink-0 text-xs font-medium text-indigo-600">Ajouter</span>
                        </button>
                        <p v-if="comptesFiltresModal.length === 0" class="px-3 py-8 text-center text-sm text-slate-500">
                            Aucun compte ne correspond à votre recherche.
                        </p>
                    </div>
                    <div class="flex justify-end border-t border-slate-200 px-5 py-3">
                        <button
                            type="button"
                            class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            @click="showComptesModal = false"
                        >
                            Fermer
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- Modal de confirmation de suppression -->
        <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start gap-4">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"
                            />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">Supprimer ce taux ?</h3>
                        <p class="mt-1 text-sm text-slate-500">
                            Le taux
                            <span class="font-medium text-slate-700">{{ tauxToDelete?.libelle }}</span>
                            sera définitivement supprimé. Cette action est irréversible.
                        </p>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        @click="showDeleteModal = false"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 disabled:opacity-60"
                        :disabled="loading"
                        @click="deleteTaux"
                    >
                        Supprimer
                    </button>
                </div>
            </div>
        </div>

        <!-- Toast -->
        <Teleport to="body">
            <div
                v-if="toast.show"
                class="fixed top-4 right-4 z-[2100] flex max-w-sm items-start gap-3 rounded-xl border px-4 py-3 text-sm font-medium shadow-lg"
                :class="toastClasses"
            >
                <span class="mt-0.5">{{ toast.type === 'success' ? '✓' : toast.type === 'warning' ? '!' : '✕' }}</span>
                <span>{{ toast.message }}</span>
            </div>
        </Teleport>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';

interface CompteOption {
    numero: string;
    libelle: string;
    type?: string;
}

interface TauxTVA {
    id: number;
    code: string;
    libelle: string;
    description?: string;
    taux_tva: number;
    type_tva: string;
    categorie_taxe?: string;
    nature_calcul?: string;
    montant_fixe?: number | null;
    action_taxe?: string;
    regime_tva?: string;
    taux_assujettissement?: number | null;
    perimetre?: string;
    actif: boolean;
    date_debut?: string;
    date_fin?: string;
    compte_comptable?: string;
    compte_taxe_numero?: string;
    compte_taxe_libelle?: string;
    comptes_application?: CompteOption[];
    notes?: string;
    statut?: string;
    statut_code?: string;
    statut_label?: string;
    type_tva_class?: string;
    type_tva_label?: string;
    statut_class?: string;
    created_by_user?: {
        name: string;
    };
}

interface Stats {
    total?: number;
    actifs?: number;
    inactifs?: number;
    expires?: number;
}

const taux = ref<TauxTVA[]>([]);
const stats = ref<Stats>({});

const categoriesTaxe = [
    { value: 'tva', label: 'TVA — Taxe sur la valeur ajoutée' },
    { value: 'tva_import', label: "TVA à l'importation" },
    { value: 'precompte', label: 'Précompte sur salaires' },
    { value: 'precompte_tva', label: 'Précompte de TVA' },
    { value: 'retenue_salaire', label: 'Retenue à la source (salaires)' },
    { value: 'retenue_loyer', label: 'Retenue à la source (loyers)' },
    { value: 'retenue_prestation', label: 'Retenue à la source (prestations)' },
    { value: 'droits_accises', label: "Droits d'accises" },
    { value: 'droit_timbre', label: 'Droit de timbre' },
    { value: 'taxe_communale', label: 'Taxe communale' },
    { value: 'taxe_environnementale', label: 'Taxe environnementale' },
    { value: 'taxe_specifique', label: 'Taxe spécifique / autre' },
];

const actionsTaxe = [
    { value: 'collectee', label: 'Collectée', description: "Taxe facturée au client par l'entreprise" },
    { value: 'deductible', label: 'Déductible', description: 'Taxe supportée sur les achats, récupérable' },
    { value: 'les_deux', label: 'Déductible et collectée', description: 'Taxe neutre applicable en débit et crédit' },
];

const perimetres = [
    { value: 'national', label: 'National' },
    { value: 'local', label: 'Local / régional (interne)' },
    { value: 'export', label: 'Exportation' },
    { value: 'import', label: 'Importation' },
    { value: 'cemac', label: 'Zone CEMAC' },
    { value: 'ohada', label: 'Zone OHADA' },
    { value: 'ue', label: 'Union européenne' },
    { value: 'hors_ue', label: 'Hors Union européenne' },
    { value: 'international', label: 'International' },
];

const form = reactive({
    id: null as number | null,
    code: '',
    libelle: '',
    description: '',
    taux_tva: null as number | null,
    type_tva: '',
    categorie_taxe: 'tva',
    nature_calcul: 'pourcentage',
    montant_fixe: null as number | null,
    action_taxe: 'collectee',
    regime_tva: 'debit',
    taux_assujettissement: 100 as number | null,
    perimetre: 'national',
    actif: true,
    date_debut: '',
    date_fin: '',
    compte_comptable: '',
    compte_taxe_numero: '',
    compte_taxe_libelle: '',
    comptes_application: [] as CompteOption[],
    notes: '',
});

const comptes = ref<CompteOption[]>([]);
const compteTaxeRecherche = ref('');
const compteTaxeOuvert = ref(false);
const showComptesModal = ref(false);
const modalRecherche = ref('');

const showAdd = ref(false);
const editedTaux = ref<TauxTVA | null>(null);
const showDeleteModal = ref(false);
const tauxToDelete = ref<TauxTVA | null>(null);
const loading = ref(false);
const menuOuvert = ref<{ id: number; top: number; left: number } | null>(null);
const toast = ref<{ show: boolean; type: 'success' | 'error' | 'warning'; message: string }>({
    show: false,
    type: 'success',
    message: '',
});
let toastTimer: ReturnType<typeof setTimeout> | null = null;

const toastClasses = computed(() => {
    const classes = {
        success: 'border-emerald-200 bg-emerald-50 text-emerald-800',
        error: 'border-rose-200 bg-rose-50 text-rose-800',
        warning: 'border-amber-200 bg-amber-50 text-amber-800',
    };

    return classes[toast.value.type];
});

const filtres = reactive({
    recherche: '',
    categorie: '',
    statut: '',
});

const tauxFiltres = computed(() => {
    return taux.value.filter((t) => {
        const rech = filtres.recherche?.toLowerCase() || '';
        if (rech && !(t.code?.toLowerCase().includes(rech) || t.libelle?.toLowerCase().includes(rech))) {
            return false;
        }

        if (filtres.categorie && (t.categorie_taxe || 'tva') !== filtres.categorie) {
            return false;
        }

        if (filtres.statut && t.statut_code !== filtres.statut) {
            return false;
        }

        return true;
    });
});

const comptesFiltresTaxe = computed(() => {
    const recherche = compteTaxeRecherche.value.trim().toLowerCase();

    if (!recherche) {
        return comptes.value.slice(0, 50);
    }

    return comptes.value.filter((c) => c.numero.toLowerCase().includes(recherche) || c.libelle.toLowerCase().includes(recherche)).slice(0, 50);
});

const libelleCompteTaxe = computed(() => {
    if (!form.compte_taxe_numero) {
        return '';
    }

    const compte = comptes.value.find((c) => c.numero === form.compte_taxe_numero);

    return compte ? `${compte.numero} — ${compte.libelle}` : form.compte_taxe_libelle || form.compte_taxe_numero;
});

const comptesFiltresModal = computed(() => {
    const recherche = modalRecherche.value.trim().toLowerCase();

    if (!recherche) {
        return comptes.value.slice(0, 80);
    }

    return comptes.value.filter((c) => c.numero.toLowerCase().includes(recherche) || c.libelle.toLowerCase().includes(recherche)).slice(0, 80);
});

onMounted(async () => {
    await Promise.all([fetchTaux(), fetchStats(), fetchComptes()]);
});

onBeforeUnmount(() => {
    if (toastTimer) {
        clearTimeout(toastTimer);
    }
});

function showToast(message: string, type: 'success' | 'error' | 'warning' = 'success'): void {
    toast.value = { show: true, type, message };
    if (toastTimer) {
        clearTimeout(toastTimer);
    }
    toastTimer = setTimeout(() => (toast.value.show = false), 3200);
}

function toggleMenu(event: MouseEvent, id: number): void {
    if (menuOuvert.value?.id === id) {
        menuOuvert.value = null;
        return;
    }

    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();
    const menuWidth = 192;
    const left = Math.max(8, Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 8));
    const top = Math.min(rect.bottom + 6, window.innerHeight - 170);
    menuOuvert.value = { id, top, left };
}

function fermerMenu(): void {
    menuOuvert.value = null;
}

async function fetchTaux() {
    try {
        loading.value = true;
        const response = await axiosInstance.get('/taux');
        taux.value = response.data.map((t: TauxTVA) => {
            const statutCode = getStatutCode(t.statut || '');

            return {
                ...t,
                type_tva_class: getTypeTVAClass(t.type_tva),
                type_tva_label: getTypeTVALabel(t.type_tva),
                statut_code: statutCode,
                statut_label: getStatutLabel(statutCode),
                statut_class: getStatutClass(statutCode),
            };
        });
    } catch (error) {
        console.error('Erreur lors du chargement des taux :', error);
        showToast('Erreur lors du chargement des taux de taxes.', 'error');
    } finally {
        loading.value = false;
    }
}

async function fetchStats() {
    try {
        const response = await axiosInstance.get('/taux/statistiques');
        stats.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques :', error);
    }
}

async function fetchComptes() {
    try {
        const response = await axiosInstance.get('/plan-comptable/comptes');
        const comptesData = Array.isArray(response.data) ? response.data : [];

        comptes.value = comptesData
            .map((compte: any) => ({
                numero: String(compte.numero ?? ''),
                libelle: compte.libelle ?? '',
                type: compte.type,
            }))
            .filter((compte: CompteOption) => compte.numero !== '');
    } catch (error) {
        console.error('Erreur lors du chargement des comptes comptables :', error);
        showToast('Impossible de charger les comptes comptables.', 'error');
    }
}

function onCategorieChange() {
    if (form.categorie_taxe !== 'tva' && !form.type_tva) {
        form.type_tva = 'standard';
    }

    if (form.categorie_taxe && !form.code) {
        genererCode();
    }
}

function choisirCompteTaxe(compte: CompteOption) {
    form.compte_taxe_numero = compte.numero;
    form.compte_taxe_libelle = compte.libelle;
    form.compte_comptable = compte.numero;
    compteTaxeRecherche.value = `${compte.numero} — ${compte.libelle}`;
    compteTaxeOuvert.value = false;
}

function effacerCompteTaxe() {
    form.compte_taxe_numero = '';
    form.compte_taxe_libelle = '';
    form.compte_comptable = '';
    compteTaxeRecherche.value = '';
    compteTaxeOuvert.value = false;
}

function ouvrirComptesModal() {
    modalRecherche.value = '';
    showComptesModal.value = true;
}

function compteEstSelectionne(numero: string): boolean {
    return form.comptes_application.some((c) => c.numero === numero);
}

function ajouterCompteApplication(compte: CompteOption) {
    if (compteEstSelectionne(compte.numero)) {
        return;
    }

    form.comptes_application.push({ numero: compte.numero, libelle: compte.libelle, type: compte.type });
}

function retirerCompteApplication(index: number) {
    form.comptes_application.splice(index, 1);
}

function getTypeTVAClass(type: string): string {
    const classes = {
        standard: 'bg-emerald-50 text-emerald-700',
        reduit: 'bg-amber-50 text-amber-700',
        super_reduit: 'bg-orange-50 text-orange-700',
        zero: 'bg-slate-100 text-slate-600',
        exonere: 'bg-sky-50 text-sky-700',
    };

    return classes[type as keyof typeof classes] || 'bg-slate-100 text-slate-600';
}

function getTypeTVALabel(type: string): string {
    const labels = {
        standard: 'Standard',
        reduit: 'Réduit',
        super_reduit: 'Super réduit',
        zero: 'Zéro',
        exonere: 'Exonéré',
    };

    return labels[type as keyof typeof labels] || type;
}

function getCategorieLabel(categorie: string | undefined): string {
    const categorieTrouvee = categoriesTaxe.find((c) => c.value === categorie);

    if (categorieTrouvee) {
        return categorieTrouvee.label.split(' — ')[0];
    }

    return 'TVA';
}

function getActionLabel(action: string | undefined): string {
    const actionTrouvee = actionsTaxe.find((a) => a.value === action);

    return actionTrouvee ? actionTrouvee.label : '';
}

function getStatutCode(statut: string): string {
    const normalized = statut.toLowerCase();

    if (normalized.includes('inactif')) {
        return 'inactif';
    }

    if (normalized.includes('attente')) {
        return 'en_attente';
    }

    if (normalized.includes('expir')) {
        return 'expire';
    }

    return 'actif';
}

function getStatutClass(statut: string): string {
    const classes = {
        actif: 'bg-emerald-50 text-emerald-700',
        inactif: 'bg-rose-50 text-rose-700',
        en_attente: 'bg-amber-50 text-amber-700',
        expire: 'bg-orange-50 text-orange-700',
    };

    return classes[statut as keyof typeof classes] || 'bg-slate-100 text-slate-600';
}

function getStatutLabel(statut: string): string {
    const labels = {
        actif: 'Actif',
        inactif: 'Inactif',
        en_attente: 'En attente',
        expire: 'Expiré',
    };

    return labels[statut as keyof typeof labels] || statut;
}

function formatTaux(value: number | string | null | undefined): string {
    if (value === null || value === undefined || value === '') {
        return '-';
    }

    return Number(value).toLocaleString('fr-FR', { maximumFractionDigits: 2 });
}

async function genererCode() {
    try {
        const response = await axiosInstance.post('/taux/generer-code', {
            type_tva: form.type_tva || 'standard',
            categorie_taxe: form.categorie_taxe || 'tva',
        });
        form.code = response.data.code;
    } catch (error) {
        console.error('Erreur lors de la génération du code :', error);
        showToast('Erreur lors de la génération du code.', 'error');
    }
}

function onTypeChange() {
    if (form.type_tva && !form.code) {
        genererCode();
    }
}

async function saveTaux() {
    try {
        loading.value = true;

        const natureCalcul = form.nature_calcul || 'pourcentage';
        const montantFixe = natureCalcul === 'montant_fixe' ? form.montant_fixe : null;

        if (natureCalcul === 'montant_fixe' && (montantFixe === null || montantFixe === undefined)) {
            showToast('Veuillez saisir un montant fixe.', 'warning');
            return;
        }

        if (natureCalcul === 'pourcentage' && form.taux_tva === null) {
            showToast('Veuillez saisir un taux.', 'warning');
            return;
        }

        if (!form.code || !form.libelle || (form.categorie_taxe === 'tva' && !form.type_tva)) {
            showToast('Veuillez remplir tous les champs obligatoires.', 'warning');
            return;
        }

        if (form.date_debut && form.date_fin && new Date(form.date_debut) > new Date(form.date_fin)) {
            showToast('La date de début ne peut pas être postérieure à la date de fin.', 'warning');
            return;
        }

        const dataToSend = {
            ...form,
            type_tva: form.type_tva || 'standard',
            taux_tva: natureCalcul === 'pourcentage' ? form.taux_tva : (form.taux_tva ?? 0),
            montant_fixe: montantFixe,
            compte_comptable: form.compte_taxe_numero || form.compte_comptable || null,
            date_debut: form.date_debut ? new Date(form.date_debut).toISOString() : null,
            date_fin: form.date_fin ? new Date(form.date_fin).toISOString() : null,
        };

        const request = editedTaux.value ? axiosInstance.put(`/taux/${editedTaux.value.id}`, dataToSend) : axiosInstance.post('/taux', dataToSend);

        await request;
        await Promise.all([fetchTaux(), fetchStats()]);
        showToast(editedTaux.value ? 'Taux modifié avec succès.' : 'Taux créé avec succès.', 'success');
        closeForm();
    } catch (err: any) {
        console.error("Erreur d'enregistrement :", err.response?.data);
        const errorMessage = err.response?.data?.message || err.response?.data?.error || "Erreur lors de l'enregistrement";
        showToast(errorMessage, 'error');
    } finally {
        loading.value = false;
    }
}

function formatDateForInput(dateString: string | null | undefined): string {
    if (!dateString) {
        return '';
    }

    const date = new Date(dateString);

    return date.toISOString().split('T')[0];
}

function ouvrirAjout() {
    editedTaux.value = null;
    resetForm();
    showAdd.value = true;
}

function editTaux(tauxSelectionne: TauxTVA) {
    fermerMenu();
    editedTaux.value = tauxSelectionne;
    Object.assign(form, {
        id: tauxSelectionne.id,
        code: tauxSelectionne.code,
        libelle: tauxSelectionne.libelle,
        description: tauxSelectionne.description || '',
        taux_tva: tauxSelectionne.taux_tva,
        type_tva: tauxSelectionne.type_tva,
        categorie_taxe: tauxSelectionne.categorie_taxe || 'tva',
        nature_calcul: tauxSelectionne.nature_calcul || 'pourcentage',
        montant_fixe: tauxSelectionne.montant_fixe ?? null,
        action_taxe: tauxSelectionne.action_taxe || 'collectee',
        regime_tva: tauxSelectionne.regime_tva || 'debit',
        taux_assujettissement: tauxSelectionne.taux_assujettissement ?? 100,
        perimetre: tauxSelectionne.perimetre || 'national',
        actif: tauxSelectionne.actif,
        date_debut: formatDateForInput(tauxSelectionne.date_debut),
        date_fin: formatDateForInput(tauxSelectionne.date_fin),
        compte_comptable: tauxSelectionne.compte_comptable || '',
        compte_taxe_numero: tauxSelectionne.compte_taxe_numero || tauxSelectionne.compte_comptable || '',
        compte_taxe_libelle: tauxSelectionne.compte_taxe_libelle || '',
        comptes_application: Array.isArray(tauxSelectionne.comptes_application) ? [...tauxSelectionne.comptes_application] : [],
        notes: tauxSelectionne.notes || '',
    });
    compteTaxeRecherche.value = tauxSelectionne.compte_taxe_numero
        ? `${tauxSelectionne.compte_taxe_numero} — ${tauxSelectionne.compte_taxe_libelle || ''}`
        : '';
    showAdd.value = true;
}

function duplicateTaux(tauxSelectionne: TauxTVA) {
    fermerMenu();
    editedTaux.value = null;
    Object.assign(form, {
        id: null,
        code: `${tauxSelectionne.code}_COPY`,
        libelle: `${tauxSelectionne.libelle} (copie)`,
        description: tauxSelectionne.description || '',
        taux_tva: tauxSelectionne.taux_tva,
        type_tva: tauxSelectionne.type_tva,
        categorie_taxe: tauxSelectionne.categorie_taxe || 'tva',
        nature_calcul: tauxSelectionne.nature_calcul || 'pourcentage',
        montant_fixe: tauxSelectionne.montant_fixe ?? null,
        action_taxe: tauxSelectionne.action_taxe || 'collectee',
        regime_tva: tauxSelectionne.regime_tva || 'debit',
        taux_assujettissement: tauxSelectionne.taux_assujettissement ?? 100,
        perimetre: tauxSelectionne.perimetre || 'national',
        actif: false,
        date_debut: '',
        date_fin: '',
        compte_comptable: tauxSelectionne.compte_comptable || '',
        compte_taxe_numero: tauxSelectionne.compte_taxe_numero || tauxSelectionne.compte_comptable || '',
        compte_taxe_libelle: tauxSelectionne.compte_taxe_libelle || '',
        comptes_application: Array.isArray(tauxSelectionne.comptes_application) ? [...tauxSelectionne.comptes_application] : [],
        notes: tauxSelectionne.notes || '',
    });
    compteTaxeRecherche.value = tauxSelectionne.compte_taxe_numero
        ? `${tauxSelectionne.compte_taxe_numero} — ${tauxSelectionne.compte_taxe_libelle || ''}`
        : '';
    showAdd.value = true;
}

function confirmDelete(tauxSelectionne: TauxTVA) {
    fermerMenu();
    tauxToDelete.value = tauxSelectionne;
    showDeleteModal.value = true;
}

async function deleteTaux() {
    if (!tauxToDelete.value) {
        return;
    }

    try {
        loading.value = true;
        await axiosInstance.delete(`/taux/${tauxToDelete.value.id}`);
        await Promise.all([fetchTaux(), fetchStats()]);
        showDeleteModal.value = false;
        showToast('Taux supprimé avec succès.', 'success');
        tauxToDelete.value = null;
    } catch (err: any) {
        const errorMessage = err.response?.data?.message || err.response?.data?.error || 'Erreur lors de la suppression';
        showToast(errorMessage, 'error');
    } finally {
        loading.value = false;
    }
}

function closeForm() {
    showAdd.value = false;
    editedTaux.value = null;
    resetForm();
}

function resetForm() {
    Object.assign(form, {
        id: null,
        code: '',
        libelle: '',
        description: '',
        taux_tva: null,
        type_tva: '',
        categorie_taxe: 'tva',
        nature_calcul: 'pourcentage',
        montant_fixe: null,
        action_taxe: 'collectee',
        regime_tva: 'debit',
        taux_assujettissement: 100,
        perimetre: 'national',
        actif: true,
        date_debut: '',
        date_fin: '',
        compte_comptable: '',
        compte_taxe_numero: '',
        compte_taxe_libelle: '',
        comptes_application: [],
        notes: '',
    });
    compteTaxeRecherche.value = '';
    compteTaxeOuvert.value = false;
    showComptesModal.value = false;
    modalRecherche.value = '';
}

function reinitialiserFiltres() {
    Object.assign(filtres, {
        recherche: '',
        categorie: '',
        statut: '',
    });
}

async function refreshData() {
    await Promise.all([fetchTaux(), fetchStats()]);
}

function exportData() {
    showToast("Fonctionnalité d'export en cours de développement.", 'warning');
}

function formatDate(date: string | null | undefined): string {
    if (!date) {
        return '-';
    }

    try {
        const d = new Date(date);
        if (isNaN(d.getTime())) {
            return '-';
        }

        return d.toLocaleDateString('fr-FR', { year: 'numeric', month: '2-digit', day: '2-digit' });
    } catch {
        return '-';
    }
}
</script>
