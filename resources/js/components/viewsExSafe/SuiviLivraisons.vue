<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-3 sm:p-6">
        <!-- En-tête -->
        <div class="mb-6 flex flex-col gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-2xl text-white shadow-sm">🚚</div>
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Suivi de livraison</h1>
                    <p class="text-sm text-gray-500">Vos livraisons affectées, vos étapes et vos rapports</p>
                </div>
            </div>
            <button
                type="button"
                @click="chargerDonnees"
                :disabled="chargement"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 disabled:opacity-50"
            >
                <span :class="{ 'animate-spin': chargement }">🔄</span>
                <span>Actualiser</span>
            </button>
        </div>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3">
                <div class="text-xs font-medium text-indigo-700">Affectées</div>
                <div class="mt-1 text-2xl font-bold text-indigo-800">{{ stats.livraisons_assignees }}</div>
            </div>
            <div class="rounded-xl border border-orange-200 bg-orange-50 px-4 py-3">
                <div class="text-xs font-medium text-orange-700">En cours</div>
                <div class="mt-1 text-2xl font-bold text-orange-800">{{ stats.livraisons_en_cours }}</div>
            </div>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3">
                <div class="text-xs font-medium text-emerald-700">Terminées</div>
                <div class="mt-1 text-2xl font-bold text-emerald-800">{{ stats.livraisons_terminees }}</div>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white px-4 py-3">
                <div class="text-xs font-medium text-gray-500">Total</div>
                <div class="mt-1 text-2xl font-bold text-gray-900">{{ stats.total_livraisons }}</div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mb-6 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-200">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-gray-600">Recherche</label>
                    <input
                        v-model="filtres.recherche"
                        type="text"
                        placeholder="Code livraison, client ou tournée…"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                        @keyup.enter="chargerDonnees"
                    />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600">Statut</label>
                    <select
                        v-model="filtres.statut"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                        @change="chargerDonnees"
                    >
                        <option value="">Tous les statuts</option>
                        <option value="en_preparation">En préparation</option>
                        <option value="assignee">Affectée</option>
                        <option value="en_cours">En cours</option>
                        <option value="terminee">Terminée</option>
                        <option value="annulee">Annulée</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Chargement -->
        <div v-if="chargement" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-200 sm:p-6">
            <div class="flex items-center justify-center gap-3 py-16 text-sm font-medium text-gray-500">
                <span class="h-5 w-5 animate-spin rounded-full border-2 border-blue-600 border-t-transparent"></span>
                Chargement de vos livraisons…
            </div>
        </div>

        <template v-else>
            <!-- Livraisons directes -->
            <div class="mb-6 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-200 sm:p-6">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg font-semibold text-gray-900">🚚 Livraisons directes</h2>
                        <span class="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-700">
                            {{ livraisonsDirectes.length }}
                        </span>
                    </div>
                    <span class="text-xs text-gray-500">{{ totalLivraisons }} livraison{{ totalLivraisons > 1 ? 's' : '' }} au total</span>
                </div>

                <div v-if="livraisonsDirectes.length === 0" class="flex flex-col items-center justify-center gap-2 py-10 text-center">
                    <span class="text-4xl">📦</span>
                    <p class="text-sm font-semibold text-gray-600">Aucune livraison directe</p>
                    <p class="text-xs text-gray-500">Les livraisons affectées hors tournée apparaîtront ici.</p>
                </div>

                <div v-else class="space-y-3">
                    <div
                        v-for="livraison in livraisonsDirectes"
                        :key="livraison.id"
                        class="rounded-xl border border-gray-200 bg-white p-4 transition-colors hover:border-blue-300"
                    >
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-bold text-blue-700">{{ livraison.code_livraison }}</span>
                                    <span :class="getStatutClass(livraison.statut)" class="rounded-full px-2.5 py-0.5 text-xs font-semibold">
                                        {{ getStatutLabel(livraison.statut) }}
                                    </span>
                                    <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600">📍 Directe</span>
                                    <span
                                        v-if="livraison.geolocalisation"
                                        class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700"
                                    >
                                        📡 GPS
                                    </span>
                                </div>
                                <p class="mt-1 truncate text-sm font-semibold text-gray-900">{{ livraison.client || 'Client non renseigné' }}</p>
                                <div class="mt-2 grid gap-1 text-xs text-gray-500 sm:grid-cols-2">
                                    <p class="flex items-start gap-1.5">
                                        <span aria-hidden="true">📍</span>
                                        <span class="line-clamp-2">{{ livraison.adresse_livraison || 'Lieu non renseigné' }}</span>
                                    </p>
                                    <p class="flex items-start gap-1.5">
                                        <span aria-hidden="true">📞</span>
                                        <span>{{ livraison.contact_livraison || 'Contact non renseigné' }}</span>
                                    </p>
                                </div>
                                <p class="mt-2 text-xs text-gray-500">
                                    📅 Prévue : {{ livraison.date_prevue || '—' }}
                                    <span v-if="livraison.points_total">
                                        — {{ livraison.points_valides }}/{{ livraison.points_total }} point(s) validé(s)</span
                                    >
                                </p>
                                <p v-if="livraison.rapport_livraison" class="mt-2 rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-800">
                                    📝 {{ livraison.rapport_livraison }}
                                </p>
                            </div>

                            <div class="w-full shrink-0 lg:w-56">
                                <div class="flex items-center justify-between text-xs text-gray-500">
                                    <span>Progression</span>
                                    <span class="font-semibold text-blue-700">{{ livraison.progression }}%</span>
                                </div>
                                <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-gray-200">
                                    <div class="h-2 rounded-full bg-blue-600 transition-all" :style="{ width: livraison.progression + '%' }"></div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2 border-t border-gray-100 pt-3">
                            <button
                                type="button"
                                @click="ouvrirDetail(livraison)"
                                class="inline-flex items-center gap-1 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                            >
                                👁️ Détails
                            </button>
                            <button
                                type="button"
                                @click="telechargerBl(livraison)"
                                :disabled="!livraison.bordereau_id"
                                class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                🖨️ Télécharger le BL
                            </button>
                            <button
                                v-if="peutDemarrerLivraison(livraison)"
                                type="button"
                                @click="demanderDemarrageLivraison(livraison)"
                                class="inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
                            >
                                🚚 Démarrer
                            </button>
                            <button
                                v-if="livraison.statut === 'en_cours'"
                                type="button"
                                @click="ouvrirValidationLivraison(livraison)"
                                class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100"
                            >
                                ✅ Valider la livraison
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tournées -->
            <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-200 sm:p-6">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg font-semibold text-gray-900">🧭 Tournées</h2>
                        <span class="rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-semibold text-indigo-700">
                            {{ tournees.length }}
                        </span>
                    </div>
                    <span class="text-xs text-gray-500">Cliquez sur une tournée pour afficher ses livraisons.</span>
                </div>

                <div v-if="tournees.length === 0" class="flex flex-col items-center justify-center gap-2 py-10 text-center">
                    <span class="text-4xl">🧭</span>
                    <p class="text-sm font-semibold text-gray-600">Aucune tournée en cours</p>
                    <p class="text-xs text-gray-500">Vos tournées planifiées apparaîtront ici.</p>
                </div>

                <div v-else class="space-y-4">
                    <div v-for="tournee in tournees" :key="tournee.id" class="overflow-hidden rounded-2xl border border-indigo-100 bg-white">
                        <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <button type="button" class="flex min-w-0 flex-1 items-start gap-3 text-left" @click="basculerTournee(tournee.id)">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-xl">🧭</span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-sm font-bold text-indigo-700">{{ tournee.code_tournee }}</span>
                                        <span :class="getStatutTourneeClass(tournee.statut)" class="rounded-full px-2.5 py-0.5 text-xs font-semibold">
                                            {{ getStatutTourneeLabel(tournee.statut) }}
                                        </span>
                                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600">
                                            {{ tournee.nombre_arrets }} arrêt{{ tournee.nombre_arrets > 1 ? 's' : '' }}
                                        </span>
                                    </span>
                                    <span class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500">
                                        <span>📅 {{ tournee.date_tournee || '—' }}</span>
                                        <span>🚛 {{ tournee.transporteur || 'Livreur non affecté' }}</span>
                                        <span>{{ tournee.arrets_termines }}/{{ tournee.nombre_arrets }} arrêt(s) clôturé(s)</span>
                                    </span>
                                    <span class="mt-2 flex items-center gap-2">
                                        <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-gray-200">
                                            <span
                                                class="block h-1.5 rounded-full bg-indigo-600 transition-all"
                                                :style="{ width: tournee.progression + '%' }"
                                            ></span>
                                        </span>
                                        <span class="text-xs font-semibold text-indigo-700">{{ tournee.progression }}%</span>
                                    </span>
                                </span>
                                <span class="mt-1 shrink-0 text-lg text-indigo-400">{{ estTourneeOuverte(tournee.id) ? '▾' : '▸' }}</span>
                            </button>

                            <div class="flex shrink-0 flex-wrap gap-2 sm:justify-end">
                                <button
                                    v-if="peutDemarrerTournee(tournee)"
                                    type="button"
                                    @click="demarrerTourneeSuivi(tournee)"
                                    class="inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
                                >
                                    ▶️ Démarrer la tournée
                                </button>
                            </div>
                        </div>

                        <div v-if="estTourneeOuverte(tournee.id)" class="border-t border-indigo-100 bg-indigo-50/30 p-4">
                            <div v-if="tournee.livraisons.length === 0" class="text-sm text-gray-500">Aucune livraison dans cette tournée.</div>
                            <div v-else class="space-y-3">
                                <div
                                    v-for="livraison in tournee.livraisons"
                                    :key="livraison.id"
                                    class="rounded-xl border border-gray-200 bg-white p-4"
                                >
                                    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-[11px] font-bold text-indigo-700">
                                                    Arrêt {{ livraison.ordre_tournee }}
                                                </span>
                                                <span class="text-sm font-bold text-blue-700">{{ livraison.code_livraison }}</span>
                                                <span
                                                    :class="getStatutClass(livraison.statut)"
                                                    class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                                >
                                                    {{ getStatutLabel(livraison.statut) }}
                                                </span>
                                                <span
                                                    v-if="livraison.geolocalisation"
                                                    class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700"
                                                >
                                                    📡 GPS
                                                </span>
                                            </div>
                                            <p class="mt-1 truncate text-sm font-semibold text-gray-900">
                                                {{ livraison.client || 'Client non renseigné' }}
                                            </p>
                                            <div class="mt-2 grid gap-1 text-xs text-gray-500 sm:grid-cols-2">
                                                <p class="flex items-start gap-1.5">
                                                    <span aria-hidden="true">📍</span>
                                                    <span class="line-clamp-2">{{ livraison.adresse_livraison || 'Lieu non renseigné' }}</span>
                                                </p>
                                                <p class="flex items-start gap-1.5">
                                                    <span aria-hidden="true">📞</span>
                                                    <span>{{ livraison.contact_livraison || 'Contact non renseigné' }}</span>
                                                </p>
                                            </div>
                                            <p class="mt-2 text-xs text-gray-500">📅 Prévue : {{ livraison.date_prevue || '—' }}</p>
                                            <p
                                                v-if="livraison.rapport_livraison"
                                                class="mt-2 rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-800"
                                            >
                                                📝 {{ livraison.rapport_livraison }}
                                            </p>
                                        </div>

                                        <div class="w-full shrink-0 lg:w-48">
                                            <div class="flex items-center justify-between text-xs text-gray-500">
                                                <span>Progression</span>
                                                <span class="font-semibold text-blue-700">{{ livraison.progression }}%</span>
                                            </div>
                                            <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-gray-200">
                                                <div
                                                    class="h-2 rounded-full bg-blue-600 transition-all"
                                                    :style="{ width: livraison.progression + '%' }"
                                                ></div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-3 flex flex-wrap gap-2 border-t border-gray-100 pt-3">
                                        <button
                                            type="button"
                                            @click="ouvrirDetail(livraison)"
                                            class="inline-flex items-center gap-1 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                        >
                                            👁️ Détails
                                        </button>
                                        <button
                                            type="button"
                                            @click="telechargerBl(livraison)"
                                            :disabled="!livraison.bordereau_id"
                                            class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100 disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            🖨️ Télécharger le BL
                                        </button>
                                        <button
                                            v-if="livraison.statut === 'en_cours'"
                                            type="button"
                                            @click="ouvrirValidationLivraison(livraison)"
                                            class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100"
                                        >
                                            ✅ Valider la livraison
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- Modal détail livraison -->
        <div v-if="showDetail" class="fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-900/60 p-3 sm:p-6">
            <div class="mx-auto w-full max-w-5xl rounded-2xl bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-gray-200 px-5 py-4">
                    <div>
                        <h3 class="text-lg font-bold text-blue-700">🚚 {{ livraisonSelectionnee?.code_livraison || 'Livraison' }}</h3>
                        <p class="text-sm text-gray-500">{{ livraisonSelectionnee?.client || 'Client' }}</p>
                    </div>
                    <button type="button" @click="fermerDetail" class="text-2xl leading-none text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <div class="max-h-[72vh] space-y-5 overflow-y-auto px-5 py-5">
                    <div v-if="chargementDetail" class="flex items-center justify-center gap-3 py-12 text-sm font-medium text-gray-500">
                        <span class="h-5 w-5 animate-spin rounded-full border-2 border-blue-600 border-t-transparent"></span>
                        Chargement du détail…
                    </div>

                    <template v-else-if="livraisonSelectionnee">
                        <!-- Bandeau statut / progression -->
                        <div class="rounded-xl bg-gray-50 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span :class="getStatutClass(livraisonSelectionnee.statut)" class="rounded-full px-3 py-1 text-sm font-semibold">
                                    {{ getStatutLabel(livraisonSelectionnee.statut) }}
                                </span>
                                <div class="flex flex-wrap gap-2 text-xs font-semibold">
                                    <span class="rounded-full bg-white px-2.5 py-1 text-gray-600 ring-1 ring-gray-200">
                                        {{ livraisonSelectionnee.mode_livraison === 'multi_points' ? '🗂️ Multi-points' : '📍 Directe' }}
                                    </span>
                                    <span
                                        :class="
                                            livraisonSelectionnee.geolocalisation ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600'
                                        "
                                        class="rounded-full px-2.5 py-1"
                                    >
                                        {{ livraisonSelectionnee.geolocalisation ? '📡 GPS obligatoire' : '📡 GPS non requis' }}
                                    </span>
                                </div>
                            </div>

                            <div class="mt-4 flex items-center justify-between text-xs text-gray-500">
                                <span>{{ livraisonSelectionnee.points_valides }}/{{ livraisonSelectionnee.points_total }} point(s) validé(s)</span>
                                <span class="font-semibold text-blue-700">{{ livraisonSelectionnee.progression }}%</span>
                            </div>
                            <div class="mt-1 h-3 w-full overflow-hidden rounded-full bg-gray-200">
                                <div
                                    class="h-3 rounded-full bg-blue-600 transition-all"
                                    :style="{ width: livraisonSelectionnee.progression + '%' }"
                                ></div>
                            </div>

                            <!-- Barre de progression cliquable -->
                            <div v-if="(livraisonSelectionnee.points || []).length" class="relative mt-5 flex items-center justify-between gap-2">
                                <div class="absolute top-1/2 right-0 left-0 h-0.5 -translate-y-1/2 bg-gray-300"></div>
                                <button
                                    v-for="point in livraisonSelectionnee.points"
                                    :key="point.id"
                                    type="button"
                                    @click="ouvrirPoint(point)"
                                    :title="point.libelle"
                                    :class="[
                                        'relative z-10 flex h-10 w-10 items-center justify-center rounded-full border-2 text-xs font-bold transition-transform hover:scale-110',
                                        point.statut === 'livre'
                                            ? 'border-green-600 bg-green-600 text-white'
                                            : point.statut === 'partiel'
                                              ? 'border-orange-500 bg-orange-500 text-white'
                                              : 'border-gray-400 bg-white text-gray-600',
                                    ]"
                                >
                                    {{ point.statut === 'livre' ? '✓' : point.statut === 'partiel' ? '½' : point.ordre }}
                                </button>
                            </div>
                            <p class="mt-3 text-xs text-gray-500">Cliquez sur un point pour consulter son rapport ou le valider.</p>
                        </div>

                        <!-- Informations -->
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div class="rounded-lg bg-gray-50 p-3">
                                <p class="text-xs font-medium text-gray-500">Bordereau</p>
                                <p class="text-sm font-semibold text-gray-900">{{ livraisonSelectionnee.bordereau_reference || '—' }}</p>
                            </div>
                            <div class="rounded-lg bg-gray-50 p-3">
                                <p class="text-xs font-medium text-gray-500">Date prévue</p>
                                <p class="text-sm font-semibold text-gray-900">{{ livraisonSelectionnee.date_prevue || '—' }}</p>
                            </div>
                            <div class="rounded-lg bg-gray-50 p-3">
                                <p class="text-xs font-medium text-gray-500">Type</p>
                                <p class="text-sm font-semibold text-gray-900">{{ livraisonSelectionnee.type_livraison || '—' }}</p>
                            </div>
                            <div class="rounded-lg bg-gray-50 p-3">
                                <p class="text-xs font-medium text-gray-500">Livreur</p>
                                <p class="text-sm font-semibold text-gray-900">{{ livraisonSelectionnee.transporteur || 'Vous' }}</p>
                            </div>
                        </div>

                        <div v-if="livraisonSelectionnee.tournee" class="rounded-lg bg-indigo-50 p-3 text-sm text-indigo-800">
                            🧭 Tournée {{ livraisonSelectionnee.tournee.code_tournee }} — arrêt
                            {{ livraisonSelectionnee.ordre_tournee || '—' }}
                        </div>

                        <div class="rounded-lg bg-blue-50 p-3 text-sm text-blue-800">
                            📍 {{ livraisonSelectionnee.adresse_livraison || 'Adresse non renseignée' }}
                            <span v-if="livraisonSelectionnee.contact_livraison"> — 📞 {{ livraisonSelectionnee.contact_livraison }}</span>
                        </div>

                        <div v-if="livraisonSelectionnee.rapport_livraison" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">
                            📝 {{ livraisonSelectionnee.rapport_livraison }}
                            <span v-if="livraisonSelectionnee.receptionnaire" class="block text-xs text-emerald-700">
                                Réceptionnaire : {{ livraisonSelectionnee.receptionnaire }}
                            </span>
                        </div>

                        <div v-if="livraisonSelectionnee.observations" class="rounded-lg bg-yellow-50 p-3 text-sm text-yellow-800">
                            📝 {{ livraisonSelectionnee.observations }}
                        </div>

                        <!-- Points -->
                        <div>
                            <h4 class="mb-3 font-semibold text-gray-800">🗂️ Points d'étape</h4>
                            <div v-if="!(livraisonSelectionnee.points || []).length" class="rounded-lg bg-gray-50 p-4 text-sm text-gray-500">
                                Aucun point configuré pour cette livraison.
                            </div>
                            <div v-else class="space-y-3">
                                <button
                                    v-for="point in livraisonSelectionnee.points"
                                    :key="point.id"
                                    type="button"
                                    @click="ouvrirPoint(point)"
                                    class="w-full rounded-xl border border-gray-200 bg-white p-4 text-left transition-colors hover:border-blue-300 hover:bg-blue-50/40"
                                >
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <p class="font-semibold text-gray-900">Point {{ point.ordre }} — {{ point.libelle }}</p>
                                            <p class="text-xs text-gray-500">
                                                {{ point.adresse || 'Adresse non renseignée' }}
                                                <span v-if="point.contact"> — 📞 {{ point.contact }}</span>
                                            </p>
                                        </div>
                                        <span :class="getStatutPointClass(point.statut)" class="rounded-full px-2.5 py-1 text-xs font-semibold">
                                            {{ getStatutPointLabel(point.statut) }}
                                        </span>
                                    </div>
                                    <div class="mt-2 flex flex-wrap items-center gap-3 text-xs">
                                        <span v-if="point.date_validation" class="text-gray-500">
                                            Validé le {{ formaterDateHeure(point.date_validation) }}
                                        </span>
                                        <span v-else-if="point.date_prevue" class="text-gray-500">
                                            Prévu le {{ formaterDateHeure(point.date_prevue) }}
                                        </span>
                                        <a
                                            v-if="lienItineraire(point)"
                                            :href="lienItineraire(point)"
                                            target="_blank"
                                            rel="noopener"
                                            @click.stop
                                            class="font-semibold text-blue-600 hover:underline"
                                        >
                                            🧭 Ouvrir dans Google Maps
                                        </a>
                                    </div>
                                </button>
                            </div>
                        </div>

                        <!-- Chronologie GPS -->
                        <div v-if="(livraisonSelectionnee.positions || []).length">
                            <h4 class="mb-3 font-semibold text-gray-800">📡 Journal GPS</h4>
                            <div class="space-y-2">
                                <div
                                    v-for="position in livraisonSelectionnee.positions"
                                    :key="position.id"
                                    class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-gray-50 px-3 py-2 text-sm"
                                >
                                    <div>
                                        <span class="font-semibold text-gray-800">{{ getActionPositionLabel(position.action) }}</span>
                                        <span class="text-gray-500"> — {{ formaterDateHeure(position.created_at) }}</span>
                                        <span
                                            v-if="position.derogation"
                                            class="ml-2 rounded-full bg-orange-100 px-2 py-0.5 text-xs font-semibold text-orange-800"
                                        >
                                            Dérogation
                                        </span>
                                    </div>
                                    <a
                                        v-if="lienGoogleMaps(position.latitude, position.longitude)"
                                        :href="lienGoogleMaps(position.latitude, position.longitude)"
                                        target="_blank"
                                        rel="noopener"
                                        class="text-xs font-semibold text-blue-600 hover:underline"
                                    >
                                        Ouvrir dans Google Maps
                                    </a>
                                    <span v-else class="text-xs text-gray-400">Aucune coordonnée</span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap gap-2">
                        <a
                            v-if="lienItineraireGlobal"
                            :href="lienItineraireGlobal"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center gap-1 rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                        >
                            🧭 Itinéraire
                        </a>
                        <button
                            type="button"
                            @click="telechargerBl(livraisonSelectionnee)"
                            :disabled="!livraisonSelectionnee?.bordereau_id"
                            class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-100 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            🖨️ Télécharger le BL
                        </button>
                    </div>
                    <div class="flex flex-wrap justify-end gap-2">
                        <button
                            type="button"
                            @click="fermerDetail"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                        >
                            Fermer
                        </button>
                        <button
                            v-if="peutDemarrer"
                            type="button"
                            @click="demanderDemarrage"
                            :disabled="enregistrement"
                            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                        >
                            🚚 Démarrer la livraison
                        </button>
                        <button
                            v-if="livraisonSelectionnee?.statut === 'en_cours'"
                            type="button"
                            @click="ouvrirValidationLivraison(livraisonSelectionnee)"
                            :disabled="enregistrement"
                            class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700 disabled:opacity-50"
                        >
                            ✅ Valider la livraison
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal rapport de point -->
        <div v-if="showRapport && pointActif" class="fixed inset-0 z-[60] h-full w-full overflow-y-auto bg-gray-900/70 p-3 sm:p-6">
            <div class="mx-auto w-full max-w-3xl rounded-2xl bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-gray-200 px-5 py-4">
                    <div>
                        <h3 class="text-lg font-bold text-blue-700">
                            {{ modeRapport === 'validation' ? '📝 Rapport de livraison du point' : '📄 Rapport du point' }}
                        </h3>
                        <p class="text-sm text-gray-500">Point {{ pointActif.ordre }} — {{ pointActif.libelle }}</p>
                    </div>
                    <button type="button" @click="fermerRapport" class="text-2xl leading-none text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <div class="max-h-[70vh] space-y-4 overflow-y-auto px-5 py-5">
                    <!-- Consultation -->
                    <template v-if="modeRapport === 'consultation'">
                        <div class="rounded-lg bg-green-50 p-4 text-sm text-green-900">
                            <p class="font-semibold">Rapport</p>
                            <p class="mt-1 whitespace-pre-line">{{ pointActif.rapport || 'Aucun rapport renseigné.' }}</p>
                            <p class="mt-3 text-xs text-green-700">
                                Réceptionnaire : {{ pointActif.receptionnaire || '—' }}
                                <span v-if="pointActif.valide_par"> — Validé par {{ pointActif.valide_par }}</span>
                                <span v-if="pointActif.date_validation"> le {{ formaterDateHeure(pointActif.date_validation) }}</span>
                            </p>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead>
                                    <tr class="bg-gray-50 text-left text-xs font-semibold text-gray-600 uppercase">
                                        <th class="px-2 py-2">Article</th>
                                        <th class="px-2 py-2">Prévu</th>
                                        <th class="px-2 py-2">Livré</th>
                                        <th class="px-2 py-2">Remarques</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <tr v-for="allocation in pointActif.articles || []" :key="allocation.id">
                                        <td class="px-2 py-2 text-gray-800">{{ allocation.article?.nom || 'Article #' + allocation.article_id }}</td>
                                        <td class="px-2 py-2 text-gray-600">{{ allocation.quantite }} {{ allocation.type_unite || '' }}</td>
                                        <td class="px-2 py-2 text-gray-600">{{ allocation.quantite_livree ?? '—' }}</td>
                                        <td class="px-2 py-2 text-gray-600">{{ allocation.remarques || '—' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <a
                            v-if="lienGoogleMaps(pointActif.latitude, pointActif.longitude)"
                            :href="lienGoogleMaps(pointActif.latitude, pointActif.longitude)"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center gap-1 text-sm font-semibold text-blue-600 hover:underline"
                        >
                            📡 Position GPS du point
                        </a>
                    </template>

                    <!-- Validation -->
                    <template v-else>
                        <div class="rounded-lg bg-blue-50 p-3 text-sm text-blue-800">
                            📍 {{ pointActif.adresse || 'Adresse non renseignée' }}
                            <span v-if="pointActif.contact"> — 📞 {{ pointActif.contact }}</span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead>
                                    <tr class="bg-gray-50 text-left text-xs font-semibold text-gray-600 uppercase">
                                        <th class="px-2 py-2">Article</th>
                                        <th class="px-2 py-2">Prévu</th>
                                        <th class="px-2 py-2">Livré</th>
                                        <th class="px-2 py-2">Remarques</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <tr v-for="ligne in rapportForm.articles" :key="ligne.id">
                                        <td class="px-2 py-2 text-gray-800">{{ ligne.article }}</td>
                                        <td class="px-2 py-2 text-gray-600">{{ ligne.quantite }} {{ ligne.conditionnement || ligne.type_unite || '' }}</td>
                                        <td class="px-2 py-2">
                                            <input
                                                v-model.number="ligne.quantite_livree"
                                                type="number"
                                                min="0"
                                                :max="ligne.quantite"
                                                class="w-24 rounded border border-gray-300 px-2 py-1"
                                            />
                                        </td>
                                        <td class="px-2 py-2">
                                            <input
                                                v-model="ligne.remarques"
                                                type="text"
                                                placeholder="Observation…"
                                                class="w-full rounded border border-gray-300 px-2 py-1"
                                            />
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                📝 Rapport de livraison <span class="text-red-500">*</span>
                            </label>
                            <textarea
                                v-model="rapportForm.rapport"
                                rows="4"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                                placeholder="Décrivez le déroulement de la livraison à ce point…"
                            ></textarea>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">👤 Réceptionnaire</label>
                            <input
                                v-model="rapportForm.receptionnaire"
                                type="text"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                                placeholder="Nom de la personne qui réceptionne"
                            />
                        </div>

                        <div v-if="pointActif.latitude && pointActif.longitude" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">
                            📡 Position enregistrée : {{ pointActif.latitude }}, {{ pointActif.longitude }}
                        </div>
                        <div v-else-if="livraisonSelectionnee?.geolocalisation" class="rounded-lg bg-yellow-50 p-3 text-sm text-yellow-800">
                            📡 La position GPS sera demandée à la validation.
                        </div>
                    </template>
                </div>

                <div class="flex justify-end gap-2 border-t border-gray-200 px-5 py-4">
                    <button
                        type="button"
                        @click="fermerRapport"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        Fermer
                    </button>
                    <button
                        v-if="modeRapport === 'validation'"
                        type="button"
                        @click="demanderValidationPoint"
                        :disabled="enregistrement"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                    >
                        ✅ Valider le point
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal validation livraison -->
        <div v-if="showValidationLivraison && livraisonAValider" class="fixed inset-0 z-[75] h-full w-full overflow-y-auto bg-gray-900/70 p-3 sm:p-6">
            <div class="mx-auto w-full max-w-4xl rounded-2xl bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-gray-200 px-5 py-4">
                    <div>
                        <h3 class="text-lg font-bold text-emerald-700">✅ Valider la livraison</h3>
                        <p class="text-sm text-gray-500">
                            {{ livraisonAValider.code_livraison }} — {{ livraisonAValider.client || 'Client non renseigné' }}
                        </p>
                        <p v-if="livraisonAValider.tournee" class="mt-0.5 text-xs font-semibold text-indigo-600">
                            🧭 {{ livraisonAValider.tournee.code_tournee }} — arrêt {{ livraisonAValider.ordre_tournee }}
                        </p>
                    </div>
                    <button type="button" @click="fermerValidationLivraison" class="text-2xl leading-none text-gray-400 hover:text-gray-600">
                        ✕
                    </button>
                </div>

                <div class="max-h-[70vh] space-y-4 overflow-y-auto px-5 py-5">
                    <div v-if="chargementValidationLivraison" class="flex items-center justify-center gap-3 py-12 text-sm font-medium text-gray-500">
                        <span class="h-5 w-5 animate-spin rounded-full border-2 border-emerald-600 border-t-transparent"></span>
                        Chargement de la livraison…
                    </div>

                    <template v-else>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div class="rounded-lg bg-gray-50 p-3">
                                <p class="text-xs font-medium text-gray-500">Bordereau</p>
                                <p class="text-sm font-semibold text-gray-900">{{ livraisonAValider.bordereau_reference || '—' }}</p>
                            </div>
                            <div class="rounded-lg bg-gray-50 p-3">
                                <p class="text-xs font-medium text-gray-500">Date prévue</p>
                                <p class="text-sm font-semibold text-gray-900">{{ livraisonAValider.date_prevue || '—' }}</p>
                            </div>
                            <div class="rounded-lg bg-gray-50 p-3">
                                <p class="text-xs font-medium text-gray-500">Livreur</p>
                                <p class="text-sm font-semibold text-gray-900">{{ livraisonAValider.transporteur || 'Vous' }}</p>
                            </div>
                            <div class="rounded-lg bg-gray-50 p-3">
                                <p class="text-xs font-medium text-gray-500">Lieu</p>
                                <p class="line-clamp-2 text-sm font-semibold text-gray-900">{{ livraisonAValider.adresse_livraison || '—' }}</p>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Résultat de la livraison</label>
                            <select
                                v-model="validationLivraisonForm.resultat"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none"
                                @change="appliquerResultatValidation"
                            >
                                <option value="livre">✅ Livraison complète</option>
                                <option value="partiel">🟠 Livraison partielle</option>
                                <option value="echec">❌ Échec de livraison</option>
                            </select>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead>
                                    <tr class="bg-gray-50 text-left text-xs font-semibold text-gray-600 uppercase">
                                        <th class="px-2 py-2">Article</th>
                                        <th class="px-2 py-2">Prévu</th>
                                        <th class="px-2 py-2">Livré</th>
                                        <th class="px-2 py-2">Remarques</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <tr v-for="ligne in validationLivraisonForm.articles" :key="ligne.id">
                                        <td class="px-2 py-2 text-gray-800">{{ ligne.article }}</td>
                                        <td class="px-2 py-2 text-gray-600">{{ ligne.quantite }} {{ ligne.conditionnement || ligne.type_unite || '' }}</td>
                                        <td class="px-2 py-2">
                                            <input
                                                v-model.number="ligne.quantite_livree"
                                                type="number"
                                                min="0"
                                                :max="ligne.quantite"
                                                :disabled="validationLivraisonForm.resultat === 'echec'"
                                                class="w-24 rounded border border-gray-300 px-2 py-1 disabled:bg-gray-100"
                                            />
                                        </td>
                                        <td class="px-2 py-2">
                                            <input
                                                v-model="ligne.remarques"
                                                type="text"
                                                placeholder="Observation…"
                                                class="w-full rounded border border-gray-300 px-2 py-1"
                                            />
                                        </td>
                                    </tr>
                                    <tr v-if="validationLivraisonForm.articles.length === 0">
                                        <td colspan="4" class="px-2 py-4 text-center text-xs text-gray-500">
                                            Aucun article détaillé pour cette livraison.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                📝 Rapport de livraison <span class="text-red-500">*</span>
                            </label>
                            <textarea
                                v-model="validationLivraisonForm.rapport"
                                rows="4"
                                maxlength="2000"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none"
                                placeholder="Décrivez le déroulement de la livraison, l'état des colis, les remarques du client…"
                            ></textarea>
                            <p class="mt-1 text-right text-[11px] text-gray-400">{{ validationLivraisonForm.rapport.length }}/2000</p>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">👤 Réceptionnaire</label>
                            <input
                                v-model="validationLivraisonForm.receptionnaire"
                                type="text"
                                maxlength="255"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none"
                                placeholder="Nom de la personne qui réceptionne"
                            />
                        </div>

                        <div v-if="livraisonAValider.geolocalisation" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">
                            📡 Cette livraison exige la géolocalisation : la position sera demandée à la validation.
                        </div>
                    </template>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-gray-200 px-5 py-4 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        @click="fermerValidationLivraison"
                        :disabled="enregistrement"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        @click="confirmerValidationLivraison"
                        :disabled="enregistrement || chargementValidationLivraison || !validationLivraisonForm.rapport.trim()"
                        class="inline-flex items-center gap-2 rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span v-if="enregistrement" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                        <span v-else aria-hidden="true">✅</span>
                        {{ enregistrement ? 'Validation…' : 'Valider la livraison' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal confirmation -->
        <div v-if="confirmation.ouverte" class="fixed inset-0 z-[70] flex items-center justify-center bg-gray-900/70 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl">
                <h3 class="text-lg font-bold text-gray-900">{{ confirmation.titre }}</h3>
                <p class="mt-2 text-sm whitespace-pre-line text-gray-600">{{ confirmation.message }}</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button
                        type="button"
                        @click="confirmation.ouverte = false"
                        :disabled="confirmation.enCours"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        @click="confirmerAction"
                        :disabled="confirmation.enCours"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                    >
                        {{ confirmation.enCours ? 'Traitement…' : 'Confirmer' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal GPS bloquant -->
        <div v-if="gpsBloquant" class="fixed inset-0 z-[80] flex items-center justify-center bg-gray-900/80 p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-5 shadow-2xl">
                <div class="mb-3 flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-red-100 text-xl">📡</span>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Position GPS indisponible</h3>
                        <p class="text-sm text-gray-500">Cette livraison exige la géolocalisation pour cette action.</p>
                    </div>
                </div>

                <div v-if="gps.erreur" class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ gps.erreur }}</div>

                <div class="mt-4 flex flex-col gap-2">
                    <button
                        type="button"
                        @click="reessayerGps"
                        :disabled="gps.chargement"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                    >
                        {{ gps.chargement ? 'Localisation en cours…' : '🔄 Réessayer' }}
                    </button>
                    <button
                        type="button"
                        @click="gpsBloquant = false"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        Annuler
                    </button>
                </div>

                <div v-if="estSuperviseur" class="mt-5 rounded-xl border border-orange-200 bg-orange-50 p-4">
                    <h4 class="text-sm font-bold text-orange-800">Dérogation superviseur</h4>
                    <p class="mt-1 text-xs text-orange-700">La dérogation est journalisée avec votre identité et le motif saisi.</p>
                    <textarea
                        v-model="derogationForm.motif"
                        rows="3"
                        class="mt-2 w-full rounded-lg border border-orange-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none"
                        placeholder="Motif de la dérogation (obligatoire)…"
                    ></textarea>
                    <button
                        type="button"
                        @click="soumettreDerogation"
                        :disabled="enregistrement"
                        class="mt-2 rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700 disabled:opacity-50"
                    >
                        Autoriser sans GPS
                    </button>
                </div>
                <p v-else class="mt-4 text-xs text-gray-500">Seul un superviseur ou un super administrateur peut autoriser une dérogation.</p>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { useDataRefresh } from '@/composables/useDataRefresh';
import axiosInstance from '@/lib/axios';
import { getDownloadUrl } from '@/utils/url';
import { usePage } from '@inertiajs/vue3';
import { computed, onMounted, reactive, ref } from 'vue';

interface RoleUtilisateur {
    name?: string;
    is_active?: boolean;
}

interface UtilisateurCourant {
    id?: number;
    roles?: RoleUtilisateur[];
}

interface AllocationPoint {
    id: number;
    article_id: number;
    article?: { nom?: string } | null;
    quantite: number;
    quantite_livree?: number | null;
    type_unite?: string | null;
    remarques?: string | null;
}

interface PointLivraison {
    id: number;
    ordre: number;
    libelle: string;
    adresse?: string | null;
    contact?: string | null;
    statut: string;
    date_prevue?: string | null;
    date_validation?: string | null;
    latitude?: number | null;
    longitude?: number | null;
    rapport?: string | null;
    receptionnaire?: string | null;
    valide_par?: string | null;
    articles?: AllocationPoint[];
}

interface PositionLivraison {
    id: number;
    action: string;
    latitude?: number | null;
    longitude?: number | null;
    derogation?: boolean;
    created_at?: string | null;
}

interface LigneLivraisonSuivi {
    id: number;
    article_id: number;
    article?: string | null;
    quantite: number;
    quantite_livree?: number | null;
    type_unite?: string | null;
    statut?: string | null;
    remarques?: string | null;
}

interface LivraisonSuivi {
    id: number;
    code_livraison: string;
    client?: string | null;
    bordereau_id?: number | null;
    bordereau_reference?: string | null;
    date_livraison?: string | null;
    date_prevue?: string | null;
    statut: string;
    type_livraison?: string | null;
    mode_livraison: string;
    geolocalisation: boolean;
    adresse_livraison?: string | null;
    contact_livraison?: string | null;
    observations?: string | null;
    transporteur?: string | null;
    tournee_id?: number | null;
    ordre_tournee?: number | null;
    tournee?: {
        id: number;
        code_tournee: string;
        statut: string;
        date_tournee?: string | null;
    } | null;
    rapport_livraison?: string | null;
    receptionnaire?: string | null;
    progression: number;
    points_total: number;
    points_valides: number;
    points?: PointLivraison[];
    positions?: PositionLivraison[];
    articles?: LigneLivraisonSuivi[];
}

interface TourneeSuivi {
    id: number;
    code_tournee: string;
    date_tournee?: string | null;
    statut: string;
    transporteur?: string | null;
    geolocalisation: boolean;
    nombre_arrets: number;
    arrets_termines: number;
    progression: number;
    livraisons: LivraisonSuivi[];
}

interface LigneRapport {
    id: number;
    article: string;
    quantite: number;
    type_unite?: string | null;
    quantite_livree: number;
    remarques: string;
}

const page = usePage();
const utilisateurCourant = computed<UtilisateurCourant>(() => {
    return ((page.props as any).auth?.user || {}) as UtilisateurCourant;
});

const estSuperviseur = computed(() => {
    const auth = (page.props as any).auth || {};
    if (typeof auth.is_supervisor === 'boolean') {
        return auth.is_supervisor;
    }

    const user = utilisateurCourant.value;
    if (user.roles && user.roles.length > 0) {
        return user.roles.some((role) => {
            const nom = role?.name || '';
            return nom === 'super_admin' || nom.startsWith('superviseur_');
        });
    }
    return false;
});

const livraisonsDirectes = ref<LivraisonSuivi[]>([]);
const tournees = ref<TourneeSuivi[]>([]);
const tourneesOuvertes = ref<number[]>([]);
const totalLivraisons = ref(0);
const chargement = ref(false);
const filtres = reactive({ recherche: '', statut: '' });

const stats = reactive({
    total_livraisons: 0,
    livraisons_assignees: 0,
    livraisons_en_cours: 0,
    livraisons_terminees: 0,
    livraisons_annulees: 0,
});

const showDetail = ref(false);
const chargementDetail = ref(false);
const livraisonSelectionnee = ref<LivraisonSuivi | null>(null);

const showRapport = ref(false);
const modeRapport = ref<'validation' | 'consultation'>('consultation');
const pointActif = ref<PointLivraison | null>(null);
const rapportForm = reactive({
    rapport: '',
    receptionnaire: '',
    articles: [] as LigneRapport[],
});

const enregistrement = ref(false);

const showValidationLivraison = ref(false);
const chargementValidationLivraison = ref(false);
const livraisonAValider = ref<LivraisonSuivi | null>(null);
const validationLivraisonForm = reactive({
    rapport: '',
    receptionnaire: '',
    resultat: 'livre' as 'livre' | 'partiel' | 'echec',
    articles: [] as LigneRapport[],
});

const gps = reactive<{
    chargement: boolean;
    erreur: string;
}>({
    chargement: false,
    erreur: '',
});

const gpsBloquant = ref(false);
const derogationForm = reactive({ motif: '' });
const actionGpsEnAttente = ref<null | ((payload: Record<string, any>) => Promise<void>)>(null);

const confirmation = reactive<{
    ouverte: boolean;
    titre: string;
    message: string;
    action: null | (() => Promise<void>);
    enCours: boolean;
}>({
    ouverte: false,
    titre: '',
    message: '',
    action: null,
    enCours: false,
});

const notifier = (type: 'success' | 'error' | 'warning' | 'info', message: string) => {
    const toast = window.$toast;
    if (toast && typeof toast[type] === 'function') {
        toast[type](message);
        return;
    }
    alert(message);
};

const formaterDate = (valeur?: string | null): string => {
    if (!valeur) {
        return '—';
    }
    if (/^\d{2}\/\d{2}\/\d{4}$/.test(valeur)) {
        return valeur;
    }
    const date = new Date(valeur);
    if (Number.isNaN(date.getTime())) {
        return valeur;
    }
    return date.toLocaleDateString('fr-FR');
};

const formaterDateHeure = (valeur?: string | null): string => {
    if (!valeur) {
        return '—';
    }
    const date = new Date(valeur);
    if (Number.isNaN(date.getTime())) {
        return formaterDate(valeur);
    }
    return date.toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' });
};

const getStatutLabel = (statut: string): string => {
    switch (statut) {
        case 'assignee':
            return '📌 Affectée';
        case 'en_preparation':
            return '⏳ En préparation';
        case 'en_cours':
            return '🚚 En cours';
        case 'terminee':
            return '✅ Terminée';
        case 'partielle':
            return '🟠 Partielle';
        case 'echec':
            return '❌ Échec';
        case 'annulee':
            return '❌ Annulée';
        default:
            return statut;
    }
};

const getStatutClass = (statut: string): string => {
    switch (statut) {
        case 'assignee':
            return 'bg-indigo-100 text-indigo-800';
        case 'en_preparation':
            return 'bg-yellow-100 text-yellow-800';
        case 'en_cours':
            return 'bg-blue-100 text-blue-800';
        case 'terminee':
            return 'bg-green-100 text-green-800';
        case 'partielle':
            return 'bg-orange-100 text-orange-800';
        case 'echec':
            return 'bg-red-100 text-red-800';
        case 'annulee':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-700';
    }
};

const getStatutTourneeLabel = (statut?: string | null): string => {
    switch (statut) {
        case 'brouillon':
            return '📝 Brouillon';
        case 'planifiee':
            return '📅 Planifiée';
        case 'en_cours':
            return '🚚 En cours';
        case 'terminee':
            return '✅ Terminée';
        case 'annulee':
            return '❌ Annulée';
        default:
            return statut || '—';
    }
};

const getStatutTourneeClass = (statut?: string | null): string => {
    switch (statut) {
        case 'brouillon':
            return 'bg-gray-100 text-gray-700';
        case 'planifiee':
            return 'bg-indigo-100 text-indigo-800';
        case 'en_cours':
            return 'bg-blue-100 text-blue-800';
        case 'terminee':
            return 'bg-green-100 text-green-800';
        case 'annulee':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-700';
    }
};

const getStatutPointLabel = (statut: string): string => {
    switch (statut) {
        case 'en_attente':
            return '⏳ En attente';
        case 'livre':
            return '✅ Livré';
        case 'partiel':
            return '🟠 Partiel';
        case 'echec':
            return '❌ Échec';
        default:
            return statut || '—';
    }
};

const getStatutPointClass = (statut: string): string => {
    switch (statut) {
        case 'en_attente':
            return 'bg-yellow-100 text-yellow-800';
        case 'livre':
            return 'bg-green-100 text-green-800';
        case 'partiel':
            return 'bg-orange-100 text-orange-800';
        case 'echec':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-700';
    }
};

const getActionPositionLabel = (action: string): string => {
    switch (action) {
        case 'demarrage':
            return 'Démarrage';
        case 'validation_point':
            return 'Validation de point';
        case 'terminaison':
            return 'Terminaison';
        default:
            return action;
    }
};

const lienGoogleMaps = (latitude?: number | null, longitude?: number | null): string | null => {
    if (latitude === null || latitude === undefined || longitude === null || longitude === undefined) {
        return null;
    }
    return `https://www.google.com/maps/search/?api=1&query=${latitude},${longitude}`;
};

const lienItineraire = (point?: PointLivraison | null): string | null => {
    if (!point) {
        return null;
    }

    const destination =
        point.latitude !== null && point.latitude !== undefined && point.longitude !== null && point.longitude !== undefined
            ? `${point.latitude},${point.longitude}`
            : point.adresse;

    if (!destination) {
        return null;
    }

    return `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(destination)}`;
};

const lienItineraireGlobal = computed(() => {
    const livraison = livraisonSelectionnee.value;
    if (!livraison) {
        return null;
    }

    const points = livraison.points || [];
    if (points.length > 0) {
        return lienItineraire(points[points.length - 1]);
    }

    return livraison.adresse_livraison
        ? `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(livraison.adresse_livraison)}`
        : null;
});

const peutDemarrer = computed(() => {
    return !!livraisonSelectionnee.value && ['assignee', 'en_preparation'].includes(livraisonSelectionnee.value.statut);
});

const peutDemarrerLivraison = (livraison: LivraisonSuivi): boolean => {
    return !livraison.tournee_id && ['assignee', 'en_preparation'].includes(livraison.statut);
};

const peutDemarrerTournee = (tournee: TourneeSuivi): boolean => {
    return ['brouillon', 'planifiee'].includes(tournee.statut);
};

const estTourneeOuverte = (tourneeId: number): boolean => {
    return tourneesOuvertes.value.includes(tourneeId);
};

const basculerTournee = (tourneeId: number): void => {
    tourneesOuvertes.value = estTourneeOuverte(tourneeId)
        ? tourneesOuvertes.value.filter((id) => id !== tourneeId)
        : [...tourneesOuvertes.value, tourneeId];
};

const chargerDonnees = async () => {
    chargement.value = true;

    try {
        const [listeRes, statsRes] = await Promise.all([
            axiosInstance.get('/suivi-livraisons/groupes', { params: { ...filtres } }),
            axiosInstance.get('/suivi-livraisons/statistiques'),
        ]);

        const donnees = listeRes.data || {};
        livraisonsDirectes.value = donnees.directes || [];
        tournees.value = donnees.tournees || [];
        totalLivraisons.value =
            donnees.total_livraisons ||
            livraisonsDirectes.value.length + tournees.value.reduce((total, tournee) => total + (tournee.livraisons?.length || 0), 0);

        Object.assign(stats, statsRes.data || {});
    } catch (error) {
        console.error('Erreur lors du chargement des livraisons:', error);
        notifier('error', 'Erreur lors du chargement de vos livraisons.');
    } finally {
        chargement.value = false;
    }
};

const recupererDetail = async (livraisonId: number): Promise<LivraisonSuivi | null> => {
    chargementDetail.value = true;

    try {
        const response = await axiosInstance.get(`/suivi-livraisons/${livraisonId}`);
        return response.data as LivraisonSuivi;
    } catch (error) {
        console.error('Erreur lors du chargement du détail:', error);
        notifier('error', 'Erreur lors du chargement du détail de la livraison.');
        return null;
    } finally {
        chargementDetail.value = false;
    }
};

const chargerDetail = async (livraisonId: number) => {
    const detail = await recupererDetail(livraisonId);

    if (detail) {
        livraisonSelectionnee.value = detail;
    }

    return detail;
};

const ouvrirDetail = async (livraison: LivraisonSuivi) => {
    showDetail.value = true;
    livraisonSelectionnee.value = livraison;
    await chargerDetail(livraison.id);
};

const telechargerBl = (livraison?: LivraisonSuivi | null) => {
    if (!livraison?.bordereau_id) {
        notifier('warning', 'Aucun bordereau associé à cette livraison.');
        return;
    }

    window.open(getDownloadUrl(`/bordereaux-livraison/${livraison.bordereau_id}/pdf`), '_blank');
};

const fermerDetail = () => {
    showDetail.value = false;
    livraisonSelectionnee.value = null;
};

const rafraichirApresAction = async () => {
    await chargerDonnees();

    if (showDetail.value && livraisonSelectionnee.value) {
        await chargerDetail(livraisonSelectionnee.value.id);
    }
};

const ouvrirPoint = (point: PointLivraison) => {
    const livre = ['livre', 'partiel'].includes(point.statut);

    if (livre) {
        pointActif.value = point;
        modeRapport.value = 'consultation';
        showRapport.value = true;
        return;
    }

    if (livraisonSelectionnee.value?.statut !== 'en_cours') {
        notifier('info', 'La livraison doit être en cours pour valider ce point.');
        return;
    }

    pointActif.value = point;
    modeRapport.value = 'validation';
    rapportForm.rapport = '';
    rapportForm.receptionnaire = '';
    rapportForm.articles = (point.articles || []).map((allocation) => ({
        id: allocation.id,
        article: allocation.article?.nom || `Article #${allocation.article_id}`,
        quantite: Number(allocation.quantite || 0),
        type_unite: allocation.type_unite,
        quantite_livree: allocation.quantite_livree ?? Number(allocation.quantite || 0),
        remarques: allocation.remarques || '',
    }));
    showRapport.value = true;
};

const fermerRapport = () => {
    showRapport.value = false;
    pointActif.value = null;
    rapportForm.rapport = '';
    rapportForm.receptionnaire = '';
    rapportForm.articles = [];
};

const appliquerResultatValidation = (): void => {
    if (validationLivraisonForm.resultat === 'echec') {
        validationLivraisonForm.articles.forEach((ligne) => {
            ligne.quantite_livree = 0;
        });
        return;
    }

    if (validationLivraisonForm.resultat === 'livre') {
        validationLivraisonForm.articles.forEach((ligne) => {
            ligne.quantite_livree = ligne.quantite;
        });
    }
};

const ouvrirValidationLivraison = async (livraison: LivraisonSuivi, detail?: LivraisonSuivi) => {
    if (livraison.statut !== 'en_cours') {
        notifier('info', 'La livraison doit être en cours pour être validée.');
        return;
    }

    livraisonAValider.value = livraison;
    validationLivraisonForm.rapport = '';
    validationLivraisonForm.receptionnaire = '';
    validationLivraisonForm.resultat = 'livre';
    validationLivraisonForm.articles = [];
    showValidationLivraison.value = true;
    chargementValidationLivraison.value = !detail;

    const complet = detail || (await recupererDetail(livraison.id));
    chargementValidationLivraison.value = false;

    if (!complet) {
        return;
    }

    livraisonAValider.value = complet;
    validationLivraisonForm.articles = (complet.articles || []).map((ligne) => ({
        id: ligne.id,
        article: ligne.article || `Article #${ligne.article_id}`,
        quantite: Number(ligne.quantite || 0),
        type_unite: ligne.type_unite,
        conditionnement: ligne.conditionnement || (ligne.type_unite === 'piece' ? 'Pièce' : 'Pack'),
        quantite_livree: ligne.quantite_livree ?? Number(ligne.quantite || 0),
        remarques: ligne.remarques || '',
    }));
};

const fermerValidationLivraison = () => {
    if (enregistrement.value) {
        return;
    }

    showValidationLivraison.value = false;
    livraisonAValider.value = null;
    validationLivraisonForm.rapport = '';
    validationLivraisonForm.receptionnaire = '';
    validationLivraisonForm.resultat = 'livre';
    validationLivraisonForm.articles = [];
};

const confirmerValidationLivraison = async () => {
    const livraison = livraisonAValider.value;

    if (!livraison || enregistrement.value) {
        return;
    }

    if (!validationLivraisonForm.rapport.trim()) {
        notifier('warning', 'Le rapport de livraison est obligatoire.');
        return;
    }

    const payload = {
        rapport: validationLivraisonForm.rapport.trim(),
        receptionnaire: validationLivraisonForm.receptionnaire || null,
        resultat: validationLivraisonForm.resultat,
        articles: validationLivraisonForm.articles.map((ligne) => ({
            id: ligne.id,
            quantite_livree: Number(ligne.quantite_livree) || 0,
            remarques: ligne.remarques || null,
        })),
    };

    const url = livraison.tournee_id
        ? `/tournees/${livraison.tournee_id}/arrets/${livraison.id}/terminer`
        : `/suivi-livraisons/${livraison.id}/valider`;

    enregistrement.value = true;

    try {
        await executerAvecGps(async (gpsPayload) => {
            await axiosInstance.put(url, { ...payload, ...gpsPayload });
            notifier('success', `Livraison ${livraison.code_livraison} validée avec succès.`);
            showValidationLivraison.value = false;
            livraisonAValider.value = null;
            await rafraichirApresAction();
        }, livraison);
    } catch (error: any) {
        console.error('Erreur lors de la validation de la livraison:', error);
        const data = error.response?.data;
        const details = data?.details;
        const premierDetail = details ? Object.values(details)[0] : null;
        const message = (Array.isArray(premierDetail) ? premierDetail[0] : premierDetail) || data?.error || 'Une erreur est survenue.';
        notifier('error', message);
    } finally {
        enregistrement.value = false;
    }
};

const demanderConfirmation = (titre: string, message: string, action: () => Promise<void>) => {
    confirmation.ouverte = true;
    confirmation.titre = titre;
    confirmation.message = message;
    confirmation.action = action;
    confirmation.enCours = false;
};

const confirmerAction = async () => {
    if (!confirmation.action) {
        return;
    }

    confirmation.enCours = true;

    try {
        await confirmation.action();
    } catch (error) {
        console.error('Erreur lors de la confirmation:', error);
    } finally {
        confirmation.enCours = false;
        confirmation.ouverte = false;
    }
};

const capturerPosition = (): Promise<{ latitude: number; longitude: number; precision_metres: number } | null> => {
    return new Promise((resolve) => {
        if (!navigator.geolocation) {
            gps.erreur = "La géolocalisation n'est pas supportée par ce navigateur.";
            resolve(null);
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (position) => {
                gps.erreur = '';
                resolve({
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude,
                    precision_metres: Math.round(position.coords.accuracy || 0),
                });
            },
            (error) => {
                switch (error.code) {
                    case error.PERMISSION_DENIED:
                        gps.erreur = 'Accès à la position refusé. Autorisez la géolocalisation puis réessayez.';
                        break;
                    case error.POSITION_UNAVAILABLE:
                        gps.erreur = 'Position indisponible. Vérifiez votre connexion ou le signal GPS.';
                        break;
                    case error.TIMEOUT:
                        gps.erreur = 'La localisation a expiré. Réessayez.';
                        break;
                    default:
                        gps.erreur = 'Impossible de récupérer la position GPS.';
                }
                resolve(null);
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 },
        );
    });
};

const executerAvecGps = async (
    execute: (payload: Record<string, any>) => Promise<void>,
    livraison: LivraisonSuivi | null = livraisonSelectionnee.value,
): Promise<boolean> => {
    if (!livraison?.geolocalisation) {
        await execute({});
        return true;
    }

    gps.chargement = true;
    gps.erreur = '';
    const position = await capturerPosition();
    gps.chargement = false;

    if (!position) {
        actionGpsEnAttente.value = execute;
        gpsBloquant.value = true;
        return false;
    }

    await execute({
        latitude: position.latitude,
        longitude: position.longitude,
        precision_metres: position.precision_metres,
    });

    return true;
};

const reessayerGps = async () => {
    const execute = actionGpsEnAttente.value;
    if (!execute) {
        gpsBloquant.value = false;
        return;
    }

    gps.chargement = true;
    gps.erreur = '';
    const position = await capturerPosition();
    gps.chargement = false;

    if (!position) {
        return;
    }

    gpsBloquant.value = false;
    actionGpsEnAttente.value = null;
    await execute({
        latitude: position.latitude,
        longitude: position.longitude,
        precision_metres: position.precision_metres,
    });
};

const soumettreDerogation = async () => {
    const execute = actionGpsEnAttente.value;

    if (!execute) {
        gpsBloquant.value = false;
        return;
    }

    if (!derogationForm.motif.trim()) {
        notifier('warning', 'Le motif de dérogation est obligatoire.');
        return;
    }

    await execute({
        derogation: true,
        motif_derogation: derogationForm.motif.trim(),
    });

    if (!gps.erreur) {
        gpsBloquant.value = false;
        actionGpsEnAttente.value = null;
        derogationForm.motif = '';
    }
};

const appelSuivi = async (url: string, payload: Record<string, any>, messageSucces: string) => {
    enregistrement.value = true;

    try {
        await axiosInstance.put(url, payload);
        notifier('success', messageSucces);
        await rafraichirApresAction();
        return true;
    } catch (error: any) {
        console.error('Erreur lors de l’action de suivi:', error);
        const data = error.response?.data;
        notifier('error', data?.error || 'Une erreur est survenue.');
        gps.erreur = data?.code?.startsWith('gps_') ? data.error : gps.erreur;
        return false;
    } finally {
        enregistrement.value = false;
    }
};

const demanderDemarrageLivraison = (livraison: LivraisonSuivi) => {
    if (!livraison) {
        return;
    }

    demanderConfirmation(
        'Démarrer la livraison',
        `Vous allez démarrer la livraison ${livraison.code_livraison}.\nLe stock sera déduit et le statut passera à « En cours ».`,
        async () => {
            await executerAvecGps(async (gpsPayload) => {
                await appelSuivi(`/suivi-livraisons/${livraison.id}/demarrer`, gpsPayload, 'Livraison démarrée avec succès.');
            }, livraison);
        },
    );
};

const demanderDemarrage = () => {
    if (livraisonSelectionnee.value) {
        demanderDemarrageLivraison(livraisonSelectionnee.value);
    }
};

const demarrerTourneeSuivi = (tournee: TourneeSuivi) => {
    demanderConfirmation(
        'Démarrer la tournée',
        `Vous allez démarrer la tournée ${tournee.code_tournee} (${tournee.nombre_arrets} arrêt${tournee.nombre_arrets > 1 ? 's' : ''}).\nLe stock sera déduit pour chaque bordereau et toutes les livraisons passeront à « En cours ».`,
        async () => {
            await appelSuivi(`/tournees/${tournee.id}/commencer`, {}, `Tournée ${tournee.code_tournee} démarrée avec succès.`);
        },
    );
};

const demanderValidationPoint = () => {
    const livraison = livraisonSelectionnee.value;
    const point = pointActif.value;

    if (!livraison || !point) {
        return;
    }

    if (!rapportForm.rapport.trim()) {
        notifier('warning', 'Le rapport de livraison est obligatoire.');
        return;
    }

    demanderConfirmation('Valider le point', `Confirmer la validation du point « ${point.libelle} » ?`, async () => {
        await executerAvecGps(async (gpsPayload) => {
            const succes = await appelSuivi(
                `/suivi-livraisons/${livraison.id}/points/${point.id}/valider`,
                {
                    rapport: rapportForm.rapport.trim(),
                    receptionnaire: rapportForm.receptionnaire || null,
                    articles: rapportForm.articles.map((ligne) => ({
                        id: ligne.id,
                        quantite_livree: Number(ligne.quantite_livree) || 0,
                        remarques: ligne.remarques || null,
                    })),
                    ...gpsPayload,
                },
                'Point de livraison validé avec succès.',
            );

            if (succes) {
                fermerRapport();
            }
        });
    });
};

useDataRefresh(['livraisons', 'bordereaux', 'clients', 'factures', 'stock'], async () => {
    await chargerDonnees();
});

onMounted(async () => {
    await chargerDonnees();
});
</script>
