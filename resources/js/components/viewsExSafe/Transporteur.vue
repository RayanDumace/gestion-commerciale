<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <!-- En-tête -->
        <div class="mb-6 flex flex-col gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-blue-600 to-indigo-600 text-2xl text-white shadow-sm"
                >
                    🚛
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Gestion des Transporteurs</h1>
                    <p class="text-sm text-gray-500">Livreurs, véhicules, comptes de connexion et affectations</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button
                    @click="exporterDonnees"
                    class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50"
                >
                    <span aria-hidden="true">📊</span>
                    <span>Exporter</span>
                </button>
                <button
                    @click="ouvrirModalTransporteur()"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700"
                >
                    <span aria-hidden="true">➕</span>
                    <span>Nouveau transporteur</span>
                </button>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3">
                <div class="text-xs font-medium text-blue-700">Total transporteurs</div>
                <div class="mt-1 text-2xl font-bold text-blue-800">{{ stats.total_transporteurs }}</div>
            </div>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3">
                <div class="text-xs font-medium text-emerald-700">Transporteurs actifs</div>
                <div class="mt-1 text-2xl font-bold text-emerald-800">{{ stats.transporteurs_actifs }}</div>
            </div>
            <div class="rounded-xl border border-orange-200 bg-orange-50 px-4 py-3">
                <div class="text-xs font-medium text-orange-700">Livraisons en cours</div>
                <div class="mt-1 text-2xl font-bold text-orange-800">{{ stats.livraisons_en_cours }}</div>
            </div>
            <div class="rounded-xl border border-violet-200 bg-violet-50 px-4 py-3">
                <div class="text-xs font-medium text-violet-700">Bordereaux associés</div>
                <div class="mt-1 text-2xl font-bold text-violet-800">{{ stats.bordereaux_associes }}</div>
            </div>
        </div>

        <!-- Liste des transporteurs -->
        <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-200 sm:p-6">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">📋 Liste des transporteurs</h2>
                    <p class="text-sm text-gray-500">{{ pagination.total }} transporteur(s) enregistré(s)</p>
                </div>
                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700"> {{ stats.transporteurs_actifs }} actif(s) </span>
            </div>

            <!-- Filtres avancés -->
            <div class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">🔍 Recherche</label>
                    <input type="text" v-model="filtres.recherche" @input="rechercheDynamique" class="input" placeholder="Nom, téléphone, email..." />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">📊 Statut</label>
                    <select v-model="filtres.statut" @change="rechercheDynamique" class="input">
                        <option value="">Tous les statuts</option>
                        <option value="actif">Actif</option>
                        <option value="inactif">Inactif</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">🏢 Agence</label>
                    <select v-model="filtres.agence_uuid" @change="rechercheDynamique" class="input">
                        <option value="">Toutes les agences</option>
                        <option value="__global__">Transporteurs globaux</option>
                        <option v-for="agence in agences" :key="agence.uuid" :value="agence.uuid">
                            {{ agence.libelle }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">🗺️ Zone</label>
                    <select v-model="filtres.zone" @change="rechercheDynamique" class="input">
                        <option value="">Toutes les zones</option>
                        <option v-for="zone in zonesDisponibles" :key="zone" :value="zone">{{ zone }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">🚛 Type véhicule</label>
                    <select v-model="filtres.type_vehicule" @change="rechercheDynamique" class="input">
                        <option value="">Tous les types</option>
                        <option value="camion">Camion</option>
                        <option value="camionnette">Camionnette</option>
                        <option value="pickup">Pickup</option>
                        <option value="moto">Moto</option>
                        <option value="autre">Autre</option>
                    </select>
                </div>
            </div>

            <!-- Tableau des transporteurs -->
            <div class="overflow-x-auto rounded-xl border border-gray-200">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gradient-to-r from-blue-50 to-blue-100">
                        <tr>
                            <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-blue-700 uppercase">Transporteur</th>
                            <th class="hidden px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-blue-700 uppercase md:table-cell">
                                Agence
                            </th>
                            <th class="hidden px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-blue-700 uppercase sm:table-cell">
                                Contact
                            </th>
                            <th class="hidden px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-blue-700 uppercase md:table-cell">
                                Zone / Véhicule
                            </th>
                            <th class="hidden px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-blue-700 uppercase lg:table-cell">
                                Tarifs
                            </th>
                            <th class="px-5 py-3 text-left text-[11px] font-semibold tracking-wide text-blue-700 uppercase">Statut</th>
                            <th class="px-5 py-3 text-right text-[11px] font-semibold tracking-wide text-blue-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        <tr v-for="transporteur in transporteurs" :key="transporteur.id" class="transition-colors hover:bg-blue-50/40">
                            <td class="px-5 py-4">
                                <div class="text-sm font-semibold text-gray-900">{{ transporteur.nom }}</div>
                                <div class="text-xs text-gray-500">{{ transporteur.adresse_complete || 'Adresse non renseignée' }}</div>
                                <div class="mt-1 text-xs text-gray-500 sm:hidden">{{ transporteur.contact_formate }}</div>
                            </td>
                            <td class="hidden px-5 py-4 md:table-cell">
                                <div v-if="agencesAffichees(transporteur).length" class="flex flex-wrap gap-1">
                                    <span
                                        v-for="agence in agencesAffichees(transporteur)"
                                        :key="agence.uuid"
                                        class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700"
                                        :title="agence.identifiant"
                                    >
                                        🏢 {{ agence.libelle }}
                                    </span>
                                </div>
                                <span v-else class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600">
                                    🌍 Globale
                                </span>
                            </td>
                            <td class="hidden px-5 py-4 whitespace-nowrap sm:table-cell">
                                <div class="text-sm text-gray-900">{{ transporteur.contact_formate }}</div>
                            </td>
                            <td class="hidden px-5 py-4 whitespace-nowrap md:table-cell">
                                <div class="text-sm text-gray-900">{{ transporteur.zone_geographique || 'Non définie' }}</div>
                                <div class="text-sm text-gray-500">{{ transporteur.type_vehicule || 'Non défini' }}</div>
                            </td>
                            <td class="hidden px-5 py-4 whitespace-nowrap lg:table-cell">
                                <div class="text-sm text-gray-900">{{ formatMontant(transporteur.tarif_base) }} FCFA</div>
                                <div class="text-xs text-gray-500">{{ transporteur.tarif_km }} FCFA/km</div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span
                                    :class="transporteur.actif ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800'"
                                    class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                >
                                    {{ transporteur.actif ? 'Actif' : 'Inactif' }}
                                </span>
                                <div v-if="transporteur.statut_agrement" class="mt-1 text-xs text-gray-500">
                                    {{ transporteur.statut_agrement }}
                                </div>
                            </td>
                            <td class="px-5 py-4 text-right text-sm font-medium whitespace-nowrap">
                                <button
                                    type="button"
                                    @click="ouvrirMenuActions($event, transporteur)"
                                    :aria-expanded="menuActions?.id === transporteur.id"
                                    title="Plus d'actions"
                                    aria-label="Plus d'actions"
                                    :class="[
                                        'inline-flex h-9 w-9 items-center justify-center rounded-lg text-lg leading-none transition',
                                        menuActions?.id === transporteur.id
                                            ? 'bg-blue-600 text-white shadow-sm'
                                            : 'text-gray-500 hover:bg-gray-100 hover:text-gray-800',
                                    ]"
                                >
                                    ⋯
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-4 flex flex-col gap-2 border-t border-gray-100 pt-3 text-sm text-gray-600 sm:flex-row sm:items-center sm:justify-between">
                <div>Affichage de {{ pagination.from }} à {{ pagination.to }} sur {{ pagination.total }} transporteurs</div>
                <div class="flex items-center gap-2">
                    <button
                        @click="pagePrecedente"
                        :disabled="pagination.current_page === 1"
                        class="rounded-lg border border-gray-200 px-3 py-1.5 font-medium transition hover:bg-gray-50 disabled:opacity-40"
                    >
                        ‹ Précédent
                    </button>
                    <span class="rounded-lg bg-gray-100 px-3 py-1.5 font-semibold text-gray-700">
                        {{ pagination.current_page }} / {{ pagination.last_page }}
                    </span>
                    <button
                        @click="pageSuivante"
                        :disabled="pagination.current_page === pagination.last_page"
                        class="rounded-lg border border-gray-200 px-3 py-1.5 font-medium transition hover:bg-gray-50 disabled:opacity-40"
                    >
                        Suivant ›
                    </button>
                </div>
            </div>
        </div>

        <!-- Menu d'actions flottant -->
        <Teleport to="body">
            <div v-if="menuActions" class="fixed inset-0 z-[9998]" @click="fermerMenuActions"></div>
            <div
                v-if="menuActions"
                class="fixed z-[9999] w-60 overflow-hidden rounded-2xl border border-gray-100 bg-white p-1.5 shadow-2xl ring-1 ring-black/5"
                :style="{ top: `${positionMenu.top}px`, right: `${positionMenu.right}px` }"
            >
                <div class="px-3 pb-2 pt-2 text-[11px] font-semibold tracking-wide text-gray-400 uppercase">
                    {{ menuActions.nom }}
                </div>
                <button
                    type="button"
                    @click="executerAction(voirDetails)"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-sm font-medium text-gray-700 transition hover:bg-emerald-50 hover:text-emerald-700"
                >
                    <span class="text-base">👁️</span>
                    <span>Voir les détails</span>
                </button>
                <button
                    type="button"
                    @click="executerAction(editerTransporteur)"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-sm font-medium text-gray-700 transition hover:bg-blue-50 hover:text-blue-700"
                >
                    <span class="text-base">✏️</span>
                    <span>Modifier</span>
                </button>
                <button
                    type="button"
                    @click="executerAction(calculerTarif)"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-sm font-medium text-gray-700 transition hover:bg-violet-50 hover:text-violet-700"
                >
                    <span class="text-base">💰</span>
                    <span>Calculer un tarif</span>
                </button>
                <div class="my-1 h-px bg-gray-100"></div>
                <button
                    type="button"
                    @click="executerAction(supprimerTransporteur)"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-sm font-medium text-red-600 transition hover:bg-red-50"
                >
                    <span class="text-base">🗑️</span>
                    <span>Supprimer</span>
                </button>
            </div>
        </Teleport>

        <!-- Modal de création / modification -->
        <div v-if="showForm" class="fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-900/60 p-3 backdrop-blur-sm sm:p-6">
            <div class="mx-auto w-full max-w-4xl overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-black/5">
                <!-- En-tête du modal -->
                <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-blue-950 to-indigo-950 px-5 py-6 text-white sm:px-7">
                    <div class="pointer-events-none absolute -top-24 -right-16 h-56 w-56 rounded-full bg-blue-500/25 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-28 left-16 h-56 w-56 rounded-full bg-indigo-500/25 blur-3xl"></div>

                    <div class="relative flex items-start justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <div
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-2xl ring-1 ring-white/20 backdrop-blur"
                            >
                                🚛
                            </div>
                            <div>
                                <h2 class="text-xl font-semibold tracking-tight">
                                    {{ isEditing ? 'Modifier le transporteur' : 'Nouveau transporteur' }}
                                </h2>
                                <p class="mt-0.5 text-sm text-blue-100/80">
                                    {{
                                        isEditing
                                            ? 'Mettez à jour les informations et le compte de connexion du livreur.'
                                            : 'Créez le transporteur et attribuez-lui son compte de connexion.'
                                    }}
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="annulerTransporteur"
                            class="rounded-full bg-white/10 p-2 text-lg leading-none text-white/70 ring-1 ring-white/15 transition hover:bg-white/20 hover:text-white"
                            aria-label="Fermer"
                        >
                            ✕
                        </button>
                    </div>

                    <div class="relative mt-5 flex flex-wrap gap-2 text-[11px] font-semibold">
                        <span class="rounded-full bg-white px-3 py-1 text-blue-950 shadow-sm">🔐 Compte</span>
                        <span class="rounded-full bg-white/10 px-3 py-1 text-blue-50/90 ring-1 ring-white/15">🏢 Identité</span>
                        <span class="rounded-full bg-white/10 px-3 py-1 text-blue-50/90 ring-1 ring-white/15">📍 Localisation</span>
                        <span class="rounded-full bg-white/10 px-3 py-1 text-blue-50/90 ring-1 ring-white/15">🚚 Véhicule</span>
                        <span class="rounded-full bg-white/10 px-3 py-1 text-blue-50/90 ring-1 ring-white/15">💰 Tarifs</span>
                    </div>
                </div>

                <form @submit.prevent="sauvegarderTransporteur">
                    <div class="max-h-[70vh] space-y-4 overflow-y-auto bg-slate-50/70 px-4 py-5 sm:px-7 sm:py-6">
                        <!-- Message d'erreur -->
                        <div
                            v-if="messageErreur"
                            class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
                        >
                            <span class="text-lg">⚠️</span>
                            <p>{{ messageErreur }}</p>
                        </div>

                        <!-- Compte de connexion -->
                        <section
                            class="rounded-2xl border border-indigo-100 bg-white p-5 shadow-sm"
                        >
                            <div class="mb-4 flex items-start gap-3">
                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-lg text-white shadow-sm"
                                >
                                    🔐
                                </div>
                                <div>
                                    <h3 class="text-base font-semibold text-gray-900">Compte de connexion du livreur</h3>
                                    <p class="text-xs text-gray-500">
                                        Le transporteur se connecte avec cet email et ce mot de passe pour accéder au module « Suivi de livraison ».
                                    </p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                        📧 Email de connexion <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        type="email"
                                        v-model="formTransporteur.email"
                                        class="input"
                                        required
                                        autocomplete="email"
                                        placeholder="livreur@exemple.com"
                                    />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                        🔑 Mot de passe
                                        <span class="text-red-500">{{ isEditing ? '' : '*' }}</span>
                                        <span v-if="isEditing" class="font-normal text-gray-400">(laisser vide pour conserver)</span>
                                    </label>
                                    <div class="relative">
                                        <input
                                            :type="showPassword ? 'text' : 'password'"
                                            v-model="formTransporteur.password"
                                            class="input pr-28"
                                            :required="!isEditing"
                                            minlength="8"
                                            autocomplete="new-password"
                                            placeholder="8 caractères minimum"
                                        />
                                        <div class="absolute inset-y-0 right-1.5 flex items-center gap-0.5">
                                            <button
                                                type="button"
                                                @click="showPassword = !showPassword"
                                                class="rounded-lg p-1.5 text-base text-gray-500 transition hover:bg-gray-100"
                                                :title="showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'"
                                            >
                                                {{ showPassword ? '🙈' : '👁️' }}
                                            </button>
                                            <button
                                                type="button"
                                                @click="genererMotDePasse"
                                                class="rounded-lg p-1.5 text-base text-indigo-600 transition hover:bg-indigo-50"
                                                title="Générer un mot de passe sécurisé"
                                            >
                                                🎲
                                            </button>
                                            <button
                                                v-if="formTransporteur.password"
                                                type="button"
                                                @click="copierMotDePasse"
                                                class="rounded-lg p-1.5 text-base text-gray-500 transition hover:bg-gray-100"
                                                title="Copier le mot de passe"
                                            >
                                                📋
                                            </button>
                                        </div>
                                    </div>
                                    <div class="mt-2 flex items-center gap-2">
                                        <div class="flex flex-1 gap-1">
                                            <span
                                                v-for="index in 5"
                                                :key="index"
                                                :class="[
                                                    'h-1.5 flex-1 rounded-full transition-colors',
                                                    index <= forceMotDePasse ? forceMotDePasseClass : 'bg-gray-200',
                                                ]"
                                            ></span>
                                        </div>
                                        <span :class="['text-xs font-semibold', forceMotDePasseTexte]">
                                            {{ forceMotDePasseLabel }}
                                        </span>
                                    </div>
                                    <p class="mt-1.5 text-xs text-gray-500">
                                        8 caractères minimum. Utilisez 🎲 pour générer un mot de passe puis 📋 pour le copier.
                                    </p>
                                </div>
                            </div>

                            <div class="mt-5 grid grid-cols-1 gap-4 lg:grid-cols-2">
                                <div>
                                    <div class="mb-2 flex items-center justify-between">
                                        <label class="text-sm font-medium text-gray-700">🎭 Rôles <span class="text-red-500">*</span></label>
                                        <span class="text-[11px] text-gray-500">{{ formTransporteur.roles.length }} sélectionné(s)</span>
                                    </div>
                                    <div class="grid max-h-48 grid-cols-1 gap-2 overflow-y-auto pr-1 sm:grid-cols-2">
                                        <label
                                            v-for="role in rolesDisponibles"
                                            :key="role.id"
                                            :class="[
                                                'flex cursor-pointer items-center gap-2 rounded-xl border p-2.5 transition',
                                                formTransporteur.roles.includes(role.id)
                                                    ? 'border-blue-500 bg-blue-50 ring-1 ring-blue-500/20'
                                                    : 'border-gray-200 bg-white hover:border-blue-200 hover:bg-blue-50/40',
                                            ]"
                                        >
                                            <input type="checkbox" :value="role.id" v-model="formTransporteur.roles" class="sr-only" />
                                            <span
                                                :class="[
                                                    'flex h-5 w-5 shrink-0 items-center justify-center rounded-md border text-xs font-bold',
                                                    formTransporteur.roles.includes(role.id)
                                                        ? 'border-blue-600 bg-blue-600 text-white'
                                                        : 'border-gray-300 bg-white text-transparent',
                                                ]"
                                            >
                                                ✓
                                            </span>
                                            <span class="min-w-0">
                                                <span class="block truncate text-sm font-medium text-gray-800">
                                                    {{ role.display_name || role.name }}
                                                </span>
                                                <span v-if="role.name === 'livreur'" class="block text-[11px] text-blue-600"> Rôle livreur </span>
                                            </span>
                                        </label>
                                        <p v-if="rolesDisponibles.length === 0" class="text-sm text-gray-500">Aucun rôle disponible</p>
                                    </div>
                                </div>

                                <div>
                                    <div class="mb-2 flex items-center justify-between">
                                        <label class="text-sm font-medium text-gray-700">✅ Permissions</label>
                                        <span class="text-[11px] text-gray-500"> {{ formTransporteur.permissions.length }} sélectionnée(s) </span>
                                    </div>
                                    <input v-model="recherchePermission" type="search" class="input mb-2" placeholder="Filtrer les permissions…" />
                                    <div class="max-h-40 space-y-1 overflow-y-auto rounded-xl border border-gray-200 bg-white p-2">
                                        <label
                                            v-for="permission in permissionsFiltrees"
                                            :key="permission.id"
                                            class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm text-gray-700 transition hover:bg-blue-50/60"
                                        >
                                            <input type="checkbox" :value="permission.id" v-model="formTransporteur.permissions" />
                                            <span class="min-w-0 flex-1 truncate">
                                                {{ permission.display_name || permission.name }}
                                            </span>
                                            <span v-if="permission.module" class="rounded bg-gray-100 px-1.5 py-0.5 text-[10px] text-gray-500">
                                                {{ permission.module }}
                                            </span>
                                        </label>
                                        <p v-if="permissionsFiltrees.length === 0" class="px-2 py-2 text-sm text-gray-500">
                                            Aucune permission trouvée
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <p class="mt-3 text-xs text-indigo-700">
                                Le rôle « livreur » est ajouté automatiquement s'il n'est pas sélectionné. Il donne accès au suivi de livraison.
                            </p>
                        </section>

                        <!-- Identité -->
                        <section class="rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-blue-100 text-base text-blue-700">🏢</div>
                                <div>
                                    <h3 class="text-base font-semibold text-gray-900">Identité</h3>
                                    <p class="text-xs text-gray-500">Coordonnées du transporteur</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div v-if="peutAttribuerAgence" class="md:col-span-2">
                                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                        <label class="text-sm font-medium text-gray-700">🏢 Agences de rattachement</label>
                                        <div class="flex items-center gap-2">
                                            <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700">
                                                {{ formTransporteur.agence_uuids.length }} sélectionnée(s)
                                            </span>
                                            <button
                                                type="button"
                                                @click="basculerToutesAgences"
                                                class="text-[11px] font-semibold text-blue-600 transition hover:text-blue-800"
                                            >
                                                {{ toutesAgencesSelectionnees ? 'Tout désélectionner' : 'Tout sélectionner' }}
                                            </button>
                                        </div>
                                    </div>
                                    <div
                                        class="grid max-h-44 grid-cols-1 gap-2 overflow-y-auto rounded-xl border border-gray-200 bg-gray-50/60 p-2 sm:grid-cols-2"
                                    >
                                        <label
                                            v-for="agence in agences"
                                            :key="agence.uuid"
                                            :class="[
                                                'flex cursor-pointer items-center gap-2.5 rounded-lg border p-2.5 transition',
                                                formTransporteur.agence_uuids.includes(agence.uuid)
                                                    ? 'border-blue-500 bg-white ring-1 ring-blue-500/20'
                                                    : 'border-transparent bg-white hover:border-blue-200',
                                            ]"
                                        >
                                            <input type="checkbox" :value="agence.uuid" v-model="formTransporteur.agence_uuids" class="sr-only" />
                                            <span
                                                :class="[
                                                    'flex h-5 w-5 shrink-0 items-center justify-center rounded-md border text-xs font-bold',
                                                    formTransporteur.agence_uuids.includes(agence.uuid)
                                                        ? 'border-blue-600 bg-blue-600 text-white'
                                                        : 'border-gray-300 bg-white text-transparent',
                                                ]"
                                            >
                                                ✓
                                            </span>
                                            <span class="min-w-0">
                                                <span class="block truncate text-sm font-medium text-gray-800">{{ agence.libelle }}</span>
                                                <span v-if="agence.identifiant" class="block truncate text-[11px] text-gray-500">
                                                    {{ agence.identifiant }}
                                                </span>
                                            </span>
                                        </label>
                                        <p v-if="agences.length === 0" class="col-span-full px-2 py-1 text-sm text-gray-500">
                                            Aucune agence disponible.
                                        </p>
                                    </div>
                                    <p class="mt-1.5 text-xs text-gray-500">
                                        Sélectionnez une ou plusieurs agences. Sans sélection, le transporteur est
                                        <span class="font-semibold text-gray-700">global</span> et proposé à toutes les agences.
                                    </p>
                                </div>
                                <div v-else class="md:col-span-2 rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-xs font-medium text-blue-700">
                                    🏢 Ce transporteur sera automatiquement rattaché à votre agence.
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                        🏢 Nom du transporteur <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" v-model="formTransporteur.nom" class="input" required placeholder="Ex : Trans Express" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">📞 Téléphone</label>
                                    <input type="text" v-model="formTransporteur.telephone" class="input" placeholder="+237 6XX XXX XXX" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">👤 Contact principal</label>
                                    <input type="text" v-model="formTransporteur.contact_principal" class="input" placeholder="Nom du responsable" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">📊 Statut</label>
                                    <select v-model="formTransporteur.actif" class="input">
                                        <option :value="true">Actif</option>
                                        <option :value="false">Inactif</option>
                                    </select>
                                </div>
                            </div>
                        </section>

                        <!-- Localisation -->
                        <section class="rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-base text-emerald-700">
                                    📍
                                </div>
                                <div>
                                    <h3 class="text-base font-semibold text-gray-900">Localisation</h3>
                                    <p class="text-xs text-gray-500">Zone d'intervention du transporteur</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div class="md:col-span-2">
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">📍 Adresse</label>
                                    <textarea v-model="formTransporteur.adresse" class="input" rows="2" placeholder="Adresse complète"></textarea>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">🏙️ Ville</label>
                                    <input type="text" v-model="formTransporteur.ville" class="input" placeholder="Ex : Douala" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">🌍 Pays</label>
                                    <input type="text" v-model="formTransporteur.pays" class="input" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">🗺️ Zone géographique</label>
                                    <input type="text" v-model="formTransporteur.zone_geographique" class="input" placeholder="Ex : Littoral" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">🎯 Zones de couverture</label>
                                    <input
                                        type="text"
                                        v-model="formTransporteur.zone_couverture"
                                        class="input"
                                        placeholder="Zone 1, Zone 2, Zone 3…"
                                    />
                                    <p class="mt-1 text-xs text-gray-500">Séparez les zones par des virgules</p>
                                </div>
                            </div>
                        </section>

                        <!-- Véhicule et agrément -->
                        <section class="rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-orange-100 text-base text-orange-700">
                                    🚚
                                </div>
                                <div>
                                    <h3 class="text-base font-semibold text-gray-900">Véhicule et agrément</h3>
                                    <p class="text-xs text-gray-500">Capacité et documents réglementaires</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">🚛 Type de véhicule</label>
                                    <select v-model="formTransporteur.type_vehicule" class="input">
                                        <option value="">Sélectionner</option>
                                        <option value="camion">Camion</option>
                                        <option value="camionnette">Camionnette</option>
                                        <option value="pickup">Pickup</option>
                                        <option value="moto">Moto</option>
                                        <option value="autre">Autre</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">⚖️ Capacité de charge (kg)</label>
                                    <input type="number" v-model="formTransporteur.capacite_charge" class="input" min="0" step="0.01" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">📋 Numéro d'agrément</label>
                                    <input type="text" v-model="formTransporteur.numero_agrement" class="input" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">📅 Date d'agrément</label>
                                    <input type="date" v-model="formTransporteur.date_agrement" class="input" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">⏰ Expiration de l'agrément</label>
                                    <input type="date" v-model="formTransporteur.date_expiration_agrement" class="input" />
                                </div>
                            </div>
                        </section>

                        <!-- Tarification et notes -->
                        <section class="rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm">
                            <div class="mb-4 flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-violet-100 text-base text-violet-700">
                                    💰
                                </div>
                                <div>
                                    <h3 class="text-base font-semibold text-gray-900">Tarification et notes</h3>
                                    <p class="text-xs text-gray-500">Barème appliqué aux livraisons</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">💵 Tarif de base (FCFA)</label>
                                    <input type="number" v-model="formTransporteur.tarif_base" class="input" min="0" step="0.01" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">🛣️ Tarif par km (FCFA)</label>
                                    <input type="number" v-model="formTransporteur.tarif_km" class="input" min="0" step="0.01" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">⚖️ Tarif par kg (FCFA)</label>
                                    <input type="number" v-model="formTransporteur.tarif_kg" class="input" min="0" step="0.01" />
                                </div>
                            </div>

                            <!-- Frais d'expédition -->
                            <div class="mt-5 rounded-xl border border-violet-200 bg-violet-50/40 p-4">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="flex items-start gap-3">
                                        <input
                                            id="frais_expedition_actif"
                                            type="checkbox"
                                            v-model="formTransporteur.frais_expedition_actif"
                                            class="mt-1 h-4 w-4 rounded border-gray-300 text-violet-600 focus:ring-violet-500"
                                        />
                                        <div>
                                            <label for="frais_expedition_actif" class="text-sm font-semibold text-gray-900">
                                                Activer les frais d'expédition
                                            </label>
                                            <p class="text-xs text-gray-500">
                                                Définissez un ou plusieurs modes de calcul (forfaitaire, quantité, poids, distance, temps). Les règles actives seront utilisées pour calculer les frais.
                                            </p>
                                        </div>
                                    </div>
                                    <button
                                        v-if="formTransporteur.frais_expedition_actif"
                                        type="button"
                                        @click="ajouterRegleFrais()"
                                        class="inline-flex items-center gap-1 self-start rounded-lg bg-violet-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-violet-700"
                                    >
                                        <span>➕</span>
                                        <span>Ajouter un mode</span>
                                    </button>
                                </div>

                                <div v-if="formTransporteur.frais_expedition_actif" class="mt-4 space-y-3">
                                    <div
                                        v-if="formTransporteur.frais_expeditions.length === 0"
                                        class="rounded-lg border border-dashed border-violet-200 bg-white px-4 py-6 text-center text-sm text-gray-500"
                                    >
                                        Aucune règle configurée. Ajoutez un mode de calcul (forfait, quantité, poids, distance, temps).
                                    </div>

                                    <div
                                        v-for="(regle, index) in formTransporteur.frais_expeditions"
                                        :key="regle.id ?? `new-${index}`"
                                        class="rounded-xl border border-gray-200 bg-white p-3 shadow-sm"
                                    >
                                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <span class="rounded-full bg-violet-100 px-2 py-0.5 text-[11px] font-semibold text-violet-700">
                                                    Mode {{ index + 1 }}
                                                </span>
                                                <label class="inline-flex items-center gap-1.5 text-xs text-gray-600">
                                                    <input type="checkbox" v-model="regle.actif" class="rounded border-gray-300 text-violet-600" />
                                                    Actif
                                                </label>
                                                <label class="inline-flex items-center gap-1.5 text-xs text-gray-600">
                                                    <input
                                                        type="radio"
                                                        name="regle_par_defaut"
                                                        :checked="regle.par_defaut"
                                                        @change="definirRegleParDefaut(index)"
                                                        class="border-gray-300 text-violet-600"
                                                    />
                                                    Par défaut
                                                </label>
                                            </div>
                                            <button
                                                type="button"
                                                @click="supprimerRegleFrais(index)"
                                                class="rounded-lg px-2 py-1 text-xs font-medium text-red-600 transition hover:bg-red-50"
                                            >
                                                Supprimer
                                            </button>
                                        </div>

                                        <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-gray-700">Libellé</label>
                                                <input type="text" v-model="regle.libelle" class="input" placeholder="Ex : Livraison zone" />
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-gray-700">Mode de calcul</label>
                                                <select v-model="regle.mode_calcul" @change="onModeFraisChange(regle)" class="input">
                                                    <option value="forfaitaire">Forfaitaire</option>
                                                    <option value="quantite">Quantité</option>
                                                    <option value="poids">Poids</option>
                                                    <option value="distance">Distance</option>
                                                    <option value="temps">Temps</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-gray-700">Montant de base (FCFA)</label>
                                                <input type="number" v-model.number="regle.montant_base" class="input" min="0" step="0.01" />
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-gray-700">
                                                    {{ regle.mode_calcul === 'forfaitaire' ? 'Montant / unité (optionnel)' : 'Montant par unité (FCFA)' }}
                                                </label>
                                                <input
                                                    type="number"
                                                    v-model.number="regle.montant_par_unite"
                                                    class="input"
                                                    min="0"
                                                    step="0.01"
                                                    :disabled="regle.mode_calcul === 'forfaitaire'"
                                                />
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-xs font-medium text-gray-700">Unité</label>
                                                <input
                                                    type="text"
                                                    v-model="regle.unite"
                                                    class="input"
                                                    :placeholder="uniteParDefautMode(regle.mode_calcul)"
                                                    :disabled="regle.mode_calcul === 'forfaitaire'"
                                                />
                                            </div>
                                        </div>
                                        <p class="mt-2 text-[11px] text-gray-500">
                                            {{ apercuRegleFrais(regle) }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4">
                                <label class="mb-1.5 block text-sm font-medium text-gray-700">📝 Notes internes</label>
                                <textarea
                                    v-model="formTransporteur.notes"
                                    class="input"
                                    rows="3"
                                    placeholder="Informations complémentaires…"
                                ></textarea>
                            </div>
                        </section>
                    </div>

                    <!-- Actions -->
                    <div
                        class="flex flex-col-reverse gap-3 border-t border-gray-200/80 bg-white/90 px-4 py-4 backdrop-blur sm:flex-row sm:items-center sm:justify-between sm:px-7"
                    >
                        <p class="text-xs text-gray-500"><span class="text-red-500">*</span> Champs obligatoires</p>
                        <div class="flex flex-col-reverse gap-2 sm:flex-row">
                            <button
                                type="button"
                                @click="annulerTransporteur"
                                :disabled="enregistrement"
                                class="rounded-xl border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 disabled:opacity-50"
                            >
                                Annuler
                            </button>
                            <button
                                type="submit"
                                :disabled="enregistrement"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <span
                                    v-if="enregistrement"
                                    class="h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"
                                ></span>
                                <span>{{
                                    enregistrement ? 'Enregistrement…' : isEditing ? 'Enregistrer les modifications' : 'Créer le transporteur'
                                }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de détails -->
        <div v-if="showDetailsModal" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
            <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-lg bg-white shadow-xl">
                <div class="p-6">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-blue-700">👁️ Détails du transporteur</h3>
                        <button @click="fermerDetailsModal" class="text-gray-500 hover:text-gray-700">✕</button>
                    </div>

                    <div v-if="transporteurSelectionne" class="space-y-6">
                        <!-- Informations de base -->
                        <div class="rounded-lg bg-blue-50 p-4">
                            <h4 class="mb-3 text-lg font-semibold text-blue-800">📋 Informations de base</h4>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">🏢 Nom</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.nom }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">📞 Téléphone</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.telephone || 'Non  renseigne' }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">📧 Email</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.email || 'Non renseigne' }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">👤 Contact principal</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.contact_principal || 'Non renseigné' }}</p>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700">🏢 Agences</label>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        <span
                                            v-for="agence in agencesAffichees(transporteurSelectionne)"
                                            :key="agence.uuid"
                                            class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-700"
                                        >
                                            🏢 {{ agence.libelle }}
                                        </span>
                                        <span
                                            v-if="agencesAffichees(transporteurSelectionne).length === 0"
                                            class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-600"
                                        >
                                            🌍 Globale
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Informations géographiques -->
                        <div class="rounded-lg bg-green-50 p-4">
                            <h4 class="mb-3 text-lg font-semibold text-green-800">📍 Informations géographiques</h4>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">📍 Adresse</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.adresse || 'Non renseignée' }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">🏙️ Ville</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.ville || 'Non renseignée' }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">🌍 Pays</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.pays || 'Non renseigné' }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">🗺️ Zone géographique</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.zone_geographique || 'Non renseignée' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Informations sur les véhicules -->
                        <div class="rounded-lg bg-yellow-50 p-4">
                            <h4 class="mb-3 text-lg font-semibold text-yellow-800">🚚 Informations sur les véhicules</h4>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">🚛 Type de véhicule</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.type_vehicule || 'Non défini' }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">⚖️ Capacité de charge</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.capacite_charge || 0 }} kg</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">📋 Numéro d'agrément</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.numero_agrement || 'Non  renseigné' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Informations tarifaires -->
                        <div class="rounded-lg bg-purple-50 p-4">
                            <h4 class="mb-3 text-lg font-semibold text-purple-800">💰 Informations tarifaires</h4>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">💵 Tarif de base</label>
                                    <p class="text-sm text-gray-900">{{ formatMontant(transporteurSelectionne.tarif_base) }} FCFA</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">🛣️ Tarif par km</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.tarif_km || 0 }} FCFA</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">⚖️ Tarif par kg</label>
                                    <p class="text-sm text-gray-900">{{ transporteurSelectionne.tarif_kg || 0 }} FCFA</p>
                                </div>
                            </div>
                        </div>

                        <!-- Compte de connexion -->
                        <div class="rounded-lg bg-indigo-50 p-4">
                            <h4 class="mb-3 text-lg font-semibold text-indigo-800">🔐 Compte de connexion</h4>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">📧 Email</label>
                                    <p class="text-sm text-gray-900">
                                        {{ transporteurSelectionne.user?.email || 'Aucun compte' }}
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">🎭 Rôles</label>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        <span
                                            v-for="role in transporteurSelectionne.user?.roles || []"
                                            :key="role.id"
                                            class="rounded-full bg-indigo-100 px-2 py-0.5 text-xs text-indigo-700"
                                        >
                                            {{ role.display_name || role.name }}
                                        </span>
                                        <span v-if="!(transporteurSelectionne.user?.roles || []).length" class="text-sm text-gray-900"
                                            >Aucun rôle</span
                                        >
                                    </div>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700">✅ Permissions</label>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        <span
                                            v-for="permission in transporteurSelectionne.user?.permissions || []"
                                            :key="permission.id"
                                            class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-700"
                                        >
                                            {{ permission.display_name || permission.name }}
                                        </span>
                                        <span v-if="!(transporteurSelectionne.user?.permissions || []).length" class="text-sm text-gray-900"
                                            >Aucune permission</span
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Statistiques -->
                        <div class="rounded-lg bg-gray-50 p-4">
                            <h4 class="mb-3 text-lg font-semibold text-gray-800">📊 Statistiques</h4>
                            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                                <div>
                                    <span class="text-sm text-gray-600">Livraisons totales:</span>
                                    <span class="font-medium">{{ transporteurSelectionne.livraisons_count || 0 }}</span>
                                </div>
                                <div>
                                    <span class="text-sm text-gray-600">Bordereaux associés:</span>
                                    <span class="font-medium">{{ transporteurSelectionne.bordereaux_count || 0 }}</span>
                                </div>
                                <div>
                                    <span class="text-sm text-gray-600">Taux de réussite:</span>
                                    <span class="font-medium"
                                        >{{ displayNumber(transporteurSelectionne.stats?.performance?.taux_reussite || 0) }}%</span
                                    >
                                </div>
                                <div>
                                    <span class="text-sm text-gray-600">Statut agrément:</span>
                                    <span class="font-medium">{{ transporteurSelectionne.stats?.statut_agrement || 'Non renseigné' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de calcul de tarif -->
        <div v-if="showTarifModal" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
            <div class="w-full max-w-lg rounded-lg bg-white shadow-xl">
                <div class="p-6">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-purple-700">💰 Calcul des frais d'expédition</h3>
                        <button @click="fermerTarifModal" class="text-gray-500 hover:text-gray-700">✕</button>
                    </div>

                    <div v-if="transporteurTarif" class="space-y-4">
                        <div class="rounded-lg bg-gray-50 px-3 py-2">
                            <div class="text-sm font-medium text-gray-900">{{ transporteurTarif.nom }}</div>
                            <div class="text-xs text-gray-500">
                                {{
                                    transporteurTarif.frais_expedition_actif
                                        ? 'Frais d\'expédition activés (règles configurées).'
                                        : 'Mode tarif simple (tarif de base / km / kg).'
                                }}
                            </div>
                        </div>

                        <div v-if="transporteurTarif.frais_expedition_actif">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Mode de calcul</label>
                            <select v-model="tarifForm.mode_calcul" class="input">
                                <option value="">Automatique (règle par défaut)</option>
                                <option
                                    v-for="regle in (transporteurTarif.frais_expeditions || []).filter((r) => r.actif)"
                                    :key="(regle.id ?? regle.mode_calcul) + '-' + (regle.libelle ?? '')"
                                    :value="regle.mode_calcul"
                                >
                                    {{ regle.libelle || regle.mode_calcul }} ({{ regle.mode_calcul }})
                                </option>
                            </select>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">🛣️ Distance (km)</label>
                                <input type="number" v-model.number="tarifForm.distance" class="input" min="0" step="0.1" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">⚖️ Poids (kg)</label>
                                <input type="number" v-model.number="tarifForm.poids" class="input" min="0" step="0.1" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">📦 Quantité</label>
                                <input type="number" v-model.number="tarifForm.quantite" class="input" min="0" step="1" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">⏱️ Temps (min)</label>
                                <input type="number" v-model.number="tarifForm.duree" class="input" min="0" step="1" />
                            </div>
                        </div>

                        <div v-if="resultatTarif" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3">
                            <div class="text-sm font-semibold text-emerald-800">
                                Tarif calculé : {{ formatMontant(resultatTarif.tarif_calcule) }} FCFA
                            </div>
                            <div class="mt-1 text-xs text-emerald-700">
                                Mode : {{ resultatTarif.mode_calcul || 'tarif simple' }}
                                <span v-if="resultatTarif.regle_appliquee"> — {{ resultatTarif.regle_appliquee.libelle }}</span>
                            </div>
                        </div>

                        <div class="flex justify-end space-x-3">
                            <button @click="fermerTarifModal" class="rounded bg-gray-500 px-4 py-2 text-white transition hover:bg-gray-600">
                                Fermer
                            </button>
                            <button @click="calculerTarifFinal" class="rounded bg-purple-600 px-4 py-2 text-white transition hover:bg-purple-700">
                                Calculer
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';

// Types
interface CompteUtilisateur {
    id: number;
    name?: string;
    email: string;
    roles?: Role[];
    permissions?: Permission[];
}

interface Role {
    id: number;
    name: string;
    display_name?: string;
}

interface Permission {
    id: number;
    name: string;
    display_name?: string;
    module?: string;
}

interface FraisExpedition {
    id?: number | null;
    libelle: string;
    mode_calcul: 'forfaitaire' | 'quantite' | 'poids' | 'distance' | 'temps';
    montant_base: number;
    montant_par_unite: number;
    unite: string;
    actif: boolean;
    par_defaut: boolean;
    ordre: number;
}

interface Agence {
    id: number;
    uuid: string;
    libelle: string;
    identifiant?: string;
    statut?: string;
}

interface Transporteur {
    id: number;
    uuid?: string;
    nom: string;
    agence_id?: number | null;
    agence_uuid?: string | null;
    agence?: Agence | null;
    agences?: Agence[];
    adresse?: string;
    telephone?: string;
    email?: string;
    user?: CompteUtilisateur | null;
    contact_principal?: string;
    numero_agrement?: string;
    actif: boolean;
    frais_expedition_actif?: boolean;
    frais_expeditions?: FraisExpedition[];
    livraisons_count?: number;
    bordereaux_count?: number;
    ville?: string;
    pays?: string;
    zone_geographique?: string;
    zone_couverture?: string;
    type_vehicule?: string;
    capacite_charge?: number;
    tarif_base?: number;
    tarif_km?: number;
    tarif_kg?: number;
    date_agrement?: string;
    date_expiration_agrement?: string;
    notes?: string;
    created_at?: string;
    updated_at?: string;
    stats?: any;
    adresse_complete?: string;
    contact_formate?: string;
    statut_agrement?: string;
}

interface Filtres {
    recherche: string;
    statut: string;
    agence_uuid: string;
    zone: string;
    type_vehicule: string;
}

interface Pagination {
    current_page: number;
    last_page: number;
    total: number;
    from: number;
    to: number;
}

interface Stats {
    total_transporteurs: number;
    transporteurs_actifs: number;
    livraisons_en_cours: number;
    bordereaux_associes: number;
}

interface FormTransporteur {
    id: number | null;
    nom: string;
    agence_uuids: string[];
    adresse: string;
    telephone: string;
    email: string;
    password: string;
    roles: number[];
    permissions: number[];
    contact_principal: string;
    numero_agrement: string;
    actif: boolean;
    frais_expedition_actif: boolean;
    ville: string;
    pays: string;
    zone_geographique: string;
    zone_couverture: string;
    type_vehicule: string;
    capacite_charge: number;
    tarif_base: number;
    tarif_km: number;
    tarif_kg: number;
    date_agrement: string;
    date_expiration_agrement: string;
    notes: string;
    frais_expeditions: FraisExpedition[];
}

// État réactif
const transporteurs = ref<Transporteur[]>([]);
const showForm = ref(false);
const showDetailsModal = ref(false);
const showTarifModal = ref(false);
const isEditing = ref(false);
const transporteurSelectionne = ref<Transporteur | null>(null);
const transporteurTarif = ref<Transporteur | null>(null);
const resultatTarif = ref<any>(null);
const rolesDisponibles = ref<Role[]>([]);
const permissionsDisponibles = ref<Permission[]>([]);
const agences = ref<Agence[]>([]);
const enregistrement = ref(false);
const showPassword = ref(false);
const recherchePermission = ref('');
const messageErreur = ref('');
const menuActions = ref<Transporteur | null>(null);
const positionMenu = reactive({ top: 0, right: 0 });

const page = usePage();
const peutAttribuerAgence = computed(() => {
    const auth = ((page.props as any).auth || {}) as any;

    if (typeof auth.is_supervisor === 'boolean' && auth.is_supervisor) {
        return true;
    }

    const roles = Array.isArray(auth.user?.roles) ? auth.user.roles : [];

    return roles.some((role: Role) => {
        const nom = role?.name || '';

        return nom === 'super_admin' || nom.startsWith('superviseur_');
    });
});

// Filtres
const filtres = reactive<Filtres>({
    recherche: '',
    statut: '',
    agence_uuid: '',
    zone: '',
    type_vehicule: '',
});

// Pagination
const pagination = reactive<Pagination>({
    current_page: 1,
    last_page: 1,
    total: 0,
    from: 0,
    to: 0,
});

// Statistiques
const stats = reactive<Stats>({
    total_transporteurs: 0,
    transporteurs_actifs: 0,
    livraisons_en_cours: 0,
    bordereaux_associes: 0,
});

const creerRegleFrais = (mode: FraisExpedition['mode_calcul'] = 'forfaitaire', ordre = 0): FraisExpedition => {
    const unites: Record<FraisExpedition['mode_calcul'], string> = {
        forfaitaire: '',
        quantite: 'article',
        poids: 'kg',
        distance: 'km',
        temps: 'min',
    };
    const libelles: Record<FraisExpedition['mode_calcul'], string> = {
        forfaitaire: 'Forfait',
        quantite: 'Par quantité',
        poids: 'Par poids',
        distance: 'Par distance',
        temps: 'Par temps',
    };

    return {
        id: null,
        libelle: libelles[mode],
        mode_calcul: mode,
        montant_base: 0,
        montant_par_unite: 0,
        unite: unites[mode],
        actif: true,
        par_defaut: ordre === 0,
        ordre,
    };
};

// Formulaire
const formTransporteur = reactive<FormTransporteur>({
    id: null,
    nom: '',
    agence_uuids: [],
    adresse: '',
    telephone: '',
    email: '',
    password: '',
    roles: [],
    permissions: [],
    contact_principal: '',
    numero_agrement: '',
    actif: true,
    frais_expedition_actif: false,
    ville: '',
    pays: 'Burkina Faso',
    zone_geographique: '',
    zone_couverture: '',
    type_vehicule: '',
    capacite_charge: 0,
    tarif_base: 0,
    tarif_km: 0,
    tarif_kg: 0,
    date_agrement: '',
    date_expiration_agrement: '',
    notes: '',
    frais_expeditions: [],
});

// Formulaire de tarif
const tarifForm = reactive({
    distance: 0,
    poids: 0,
    quantite: 0,
    duree: 0,
    mode_calcul: '' as '' | FraisExpedition['mode_calcul'],
});

// Zones disponibles
const zonesDisponibles = computed(() => {
    const zones = new Set<string>();
    transporteurs.value.forEach((t) => {
        if (t.zone_geographique) {
            zones.add(t.zone_geographique);
        }
    });
    return Array.from(zones).sort();
});

// Valeurs par défaut du compte livreur
const roleLivreur = computed(() => rolesDisponibles.value.find((role) => role.name === 'livreur'));
const permissionSuivi = computed(() => permissionsDisponibles.value.find((permission) => permission.name === 'view.suivi_livraisons'));

const permissionsFiltrees = computed(() => {    const terme = recherchePermission.value.trim().toLowerCase();

    if (!terme) {
        return permissionsDisponibles.value;
    }

    return permissionsDisponibles.value.filter((permission) => {
        const libelle = `${permission.display_name || ''} ${permission.name || ''} ${permission.module || ''}`.toLowerCase();

        return libelle.includes(terme);
    });
});

const toutesAgencesSelectionnees = computed(
    () => agences.value.length > 0 && formTransporteur.agence_uuids.length === agences.value.length,
);

const basculerToutesAgences = () => {
    formTransporteur.agence_uuids = toutesAgencesSelectionnees.value ? [] : agences.value.map((agence) => agence.uuid);
};

const agencesAffichees = (transporteur: Transporteur): Agence[] => {
    if (Array.isArray(transporteur.agences) && transporteur.agences.length > 0) {
        return transporteur.agences;
    }

    return transporteur.agence ? [transporteur.agence] : [];
};

const ouvrirMenuActions = (event: MouseEvent, transporteur: Transporteur) => {
    if (menuActions.value?.id === transporteur.id) {
        menuActions.value = null;

        return;
    }

    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();
    const hauteurMenu = 240;
    let top = rect.bottom + 8;

    if (top + hauteurMenu > window.innerHeight) {
        top = Math.max(12, rect.top - hauteurMenu - 8);
    }

    positionMenu.top = top;
    positionMenu.right = Math.max(12, window.innerWidth - rect.right);
    menuActions.value = transporteur;
};

const fermerMenuActions = () => {
    menuActions.value = null;
};

const fermerMenuSurEchap = (event: KeyboardEvent) => {
    if (event.key === 'Escape') {
        fermerMenuActions();
    }
};

const fermerMenuSurDefilement = () => {
    if (menuActions.value) {
        fermerMenuActions();
    }
};

const executerAction = (action: (transporteur: Transporteur) => void) => {
    const transporteur = menuActions.value;
    fermerMenuActions();

    if (transporteur) {
        action(transporteur);
    }
};

const forceMotDePasse = computed(() => {
    const motDePasse = formTransporteur.password || '';
    let score = 0;

    if (motDePasse.length >= 8) score += 1;
    if (motDePasse.length >= 12) score += 1;
    if (/[a-z]/.test(motDePasse) && /[A-Z]/.test(motDePasse)) score += 1;
    if (/\d/.test(motDePasse)) score += 1;
    if (/[^A-Za-z0-9]/.test(motDePasse)) score += 1;

    return Math.min(score, 5);
});

const forceMotDePasseLabel = computed(() => {
    return ['Très faible', 'Faible', 'Moyen', 'Bon', 'Fort', 'Excellent'][forceMotDePasse.value];
});

const forceMotDePasseClass = computed(() => {
    if (forceMotDePasse.value <= 1) {
        return 'bg-red-500';
    }
    if (forceMotDePasse.value === 2) {
        return 'bg-orange-500';
    }
    if (forceMotDePasse.value === 3) {
        return 'bg-yellow-500';
    }

    return 'bg-emerald-500';
});

const forceMotDePasseTexte = computed(() => {
    if (forceMotDePasse.value <= 1) {
        return 'text-red-600';
    }
    if (forceMotDePasse.value === 2) {
        return 'text-orange-600';
    }
    if (forceMotDePasse.value === 3) {
        return 'text-yellow-600';
    }

    return 'text-emerald-600';
});

const notifier = (type: 'success' | 'error' | 'warning' | 'info', message: string) => {
    if (typeof window !== 'undefined' && window.$toast && typeof window.$toast[type] === 'function') {
        window.$toast[type](message);
        return;
    }

    alert(message);
};

const genererMotDePasse = () => {
    const jeux = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnopqrstuvwxyz', '23456789', '!@#$%&*?'];
    const tous = jeux.join('');
    const longueur = 14;

    const valeurAleatoire = (maximum: number): number => {
        if (typeof window !== 'undefined' && window.crypto?.getRandomValues) {
            const tampon = new Uint32Array(1);
            window.crypto.getRandomValues(tampon);

            return tampon[0] % maximum;
        }

        return Math.floor(Math.random() * maximum);
    };

    const caracteres = jeux.map((jeu) => jeu[valeurAleatoire(jeu.length)]);

    while (caracteres.length < longueur) {
        caracteres.push(tous[valeurAleatoire(tous.length)]);
    }

    for (let index = caracteres.length - 1; index > 0; index--) {
        const autre = valeurAleatoire(index + 1);
        [caracteres[index], caracteres[autre]] = [caracteres[autre], caracteres[index]];
    }

    formTransporteur.password = caracteres.join('');
    showPassword.value = true;
    messageErreur.value = '';
};

const copierMotDePasse = async () => {
    if (!formTransporteur.password) {
        return;
    }

    try {
        await navigator.clipboard.writeText(formTransporteur.password);
        notifier('success', 'Mot de passe copié dans le presse-papiers.');
    } catch {
        notifier('warning', 'Copie impossible. Sélectionnez le mot de passe pour le copier manuellement.');
    }
};

const appliquerValeursParDefaut = () => {
    if (isEditing.value) {
        return;
    }

    if (formTransporteur.roles.length === 0 && roleLivreur.value) {
        formTransporteur.roles = [roleLivreur.value.id];
    }

    if (formTransporteur.permissions.length === 0 && permissionSuivi.value) {
        formTransporteur.permissions = [permissionSuivi.value.id];
    }
};

watch([rolesDisponibles, permissionsDisponibles], () => {
    if (showForm.value) {
        appliquerValeursParDefaut();
    }
});

// Méthodes
const ouvrirModalTransporteur = () => {
    isEditing.value = false;
    reinitialiserFormulaire();
    appliquerValeursParDefaut();
    genererMotDePasse();
    showForm.value = true;
};

const reinitialiserFormulaire = () => {
    showPassword.value = false;
    recherchePermission.value = '';
    messageErreur.value = '';

    Object.assign(formTransporteur, {
        id: null,
        nom: '',
        agence_uuids: [],
        adresse: '',
        telephone: '',
        email: '',
        password: '',
        roles: [],
        permissions: [],
        contact_principal: '',
        numero_agrement: '',
        actif: true,
        frais_expedition_actif: false,
        ville: '',
        pays: 'Burkina Faso',
        zone_geographique: '',
        zone_couverture: '',
        type_vehicule: '',
        capacite_charge: 0,
        tarif_base: 0,
        tarif_km: 0,
        tarif_kg: 0,
        date_agrement: '',
        date_expiration_agrement: '',
        notes: '',
        frais_expeditions: [],
    });
};

const normaliserFraisExpeditions = (regles?: FraisExpedition[] | null): FraisExpedition[] => {
    if (!Array.isArray(regles)) {
        return [];
    }

    return regles.map((regle, index) => ({
        id: regle.id ?? null,
        libelle: regle.libelle ?? '',
        mode_calcul: regle.mode_calcul ?? 'forfaitaire',
        montant_base: Number(regle.montant_base ?? 0),
        montant_par_unite: Number(regle.montant_par_unite ?? 0),
        unite: regle.unite ?? '',
        actif: regle.actif ?? true,
        par_defaut: regle.par_defaut ?? index === 0,
        ordre: regle.ordre ?? index,
    }));
};

const uniteParDefautMode = (mode: FraisExpedition['mode_calcul']): string => {
    const map: Record<FraisExpedition['mode_calcul'], string> = {
        forfaitaire: '',
        quantite: 'article',
        poids: 'kg',
        distance: 'km',
        temps: 'min',
    };
    return map[mode] || '';
};

const ajouterRegleFrais = () => {
    formTransporteur.frais_expeditions.push(creerRegleFrais('forfaitaire', formTransporteur.frais_expeditions.length));
};

const supprimerRegleFrais = (index: number) => {
    const etaitDefaut = formTransporteur.frais_expeditions[index]?.par_defaut;
    formTransporteur.frais_expeditions.splice(index, 1);
    if (etaitDefaut && formTransporteur.frais_expeditions.length > 0) {
        formTransporteur.frais_expeditions[0].par_defaut = true;
    }
    formTransporteur.frais_expeditions.forEach((regle, i) => {
        regle.ordre = i;
    });
};

const definirRegleParDefaut = (index: number) => {
    formTransporteur.frais_expeditions.forEach((regle, i) => {
        regle.par_defaut = i === index;
    });
};

const onModeFraisChange = (regle: FraisExpedition) => {
    if (!regle.unite) {
        regle.unite = uniteParDefautMode(regle.mode_calcul);
    } else if (['article', 'kg', 'km', 'min', 'heure', ''].includes(regle.unite)) {
        regle.unite = uniteParDefautMode(regle.mode_calcul);
    }
    if (regle.mode_calcul === 'forfaitaire') {
        regle.montant_par_unite = 0;
        regle.unite = '';
    }
    if (!regle.libelle) {
        const libelles: Record<FraisExpedition['mode_calcul'], string> = {
            forfaitaire: 'Forfait',
            quantite: 'Par quantité',
            poids: 'Par poids',
            distance: 'Par distance',
            temps: 'Par temps',
        };
        regle.libelle = libelles[regle.mode_calcul];
    }
};

const apercuRegleFrais = (regle: FraisExpedition): string => {
    const base = formatMontant(Number(regle.montant_base || 0));
    if (regle.mode_calcul === 'forfaitaire') {
        return `Montant fixe : ${base} FCFA par expédition.`;
    }
    const unite = regle.unite || uniteParDefautMode(regle.mode_calcul);
    const parUnite = formatMontant(Number(regle.montant_par_unite || 0));
    return `Calcul : ${base} FCFA + (${parUnite} FCFA × ${unite}).`;
};

const editerTransporteur = async (transporteur: Transporteur) => {
    isEditing.value = true;
    reinitialiserFormulaire();
    showForm.value = true;

    let source: Transporteur = transporteur;
    try {
        const response = await axiosInstance.get(`/transporteurs/${transporteur.id}`);
        source = response.data;
    } catch {
        // fallback sur la ligne déjà chargée
    }

    Object.assign(formTransporteur, {
        ...source,
        agence_uuids: (source.agences || [])
            .map((agence) => agence.uuid)
            .filter((uuid): uuid is string => typeof uuid === 'string' && uuid !== ''),
        password: '',
        frais_expedition_actif: !!source.frais_expedition_actif,
        frais_expeditions: normaliserFraisExpeditions(source.frais_expeditions),
        roles: (source.user?.roles || []).map((role) => role.id),
        permissions: (source.user?.permissions || []).map((permission) => permission.id),
    });
};

const annulerTransporteur = () => {
    showForm.value = false;
    reinitialiserFormulaire();
};

const sauvegarderTransporteur = async () => {
    messageErreur.value = '';

    if (!formTransporteur.email) {
        messageErreur.value = "L'email de connexion est obligatoire.";
        notifier('warning', messageErreur.value);
        return;
    }

    if (!isEditing.value && !formTransporteur.password) {
        messageErreur.value = 'Le mot de passe est obligatoire pour créer le compte du livreur.';
        notifier('warning', messageErreur.value);
        return;
    }

    if (formTransporteur.roles.length === 0) {
        messageErreur.value = 'Sélectionnez au moins un rôle pour le livreur.';
        notifier('warning', messageErreur.value);
        return;
    }

    enregistrement.value = true;

    try {
        const payload: any = {
            ...formTransporteur,
            agence_uuids: [...formTransporteur.agence_uuids],
            roles: formTransporteur.roles,
            permissions: formTransporteur.permissions,
        };

        delete payload.agence;
        delete payload.agences;

        if (isEditing.value && !payload.password) {
            delete payload.password;
        }

        if (isEditing.value && formTransporteur.id) {
            await axiosInstance.put(`/transporteurs/${formTransporteur.id}`, payload);
            notifier('success', 'Transporteur modifié avec succès.');
        } else {
            await axiosInstance.post('/transporteurs', payload);
            notifier('success', 'Transporteur et compte livreur créés avec succès.');
        }

        await chargerDonnees();
        annulerTransporteur();
    } catch (error: any) {
        console.error('Erreur lors de la sauvegarde:', error);
        const details = error.response?.data?.details;
        const premierDetail = details ? Object.values(details)[0] : null;
        messageErreur.value =
            (Array.isArray(premierDetail) ? premierDetail[0] : premierDetail) ||
            error.response?.data?.error ||
            'Erreur lors de la sauvegarde du transporteur';
        notifier('error', messageErreur.value);
    } finally {
        enregistrement.value = false;
    }
};

const supprimerTransporteur = async (transporteur: Transporteur) => {
    if (!confirm(`Êtes-vous sûr de vouloir supprimer le transporteur "${transporteur.nom}" ?`)) {
        return;
    }

    try {
        await axiosInstance.delete(`/transporteurs/${transporteur.id}`);
        notifier('success', 'Transporteur supprimé avec succès.');
        await chargerDonnees();
    } catch (error: any) {
        console.error('Erreur lors de la suppression:', error);
        const message = error.response?.data?.error || 'Erreur lors de la suppression du transporteur';
        notifier('error', message);
    }
};

const voirDetails = async (transporteur: Transporteur) => {
    try {
        const response = await axiosInstance.get(`/transporteurs/${transporteur.id}`);
        transporteurSelectionne.value = response.data;
        showDetailsModal.value = true;
    } catch (error: any) {
        console.error('Erreur lors du chargement des détails:', error);
        notifier('error', 'Erreur lors du chargement des détails du transporteur');
    }
};

const fermerDetailsModal = () => {
    showDetailsModal.value = false;
    transporteurSelectionne.value = null;
};

const calculerTarif = async (transporteur: Transporteur) => {
    let source = transporteur;
    try {
        const response = await axiosInstance.get(`/transporteurs/${transporteur.id}`);
        source = response.data;
    } catch {
        // fallback
    }

    transporteurTarif.value = source;
    tarifForm.distance = 0;
    tarifForm.poids = 0;
    tarifForm.quantite = 0;
    tarifForm.duree = 0;

    const regles = (source.frais_expeditions || []).filter((r: FraisExpedition) => r.actif);
    const defaut = regles.find((r: FraisExpedition) => r.par_defaut) || regles[0];
    tarifForm.mode_calcul = defaut?.mode_calcul || '';
    resultatTarif.value = null;

    showTarifModal.value = true;
};

const fermerTarifModal = () => {
    showTarifModal.value = false;
    transporteurTarif.value = null;
    resultatTarif.value = null;
    tarifForm.distance = 0;
    tarifForm.poids = 0;
    tarifForm.quantite = 0;
    tarifForm.duree = 0;
    tarifForm.mode_calcul = '';
};

const calculerTarifFinal = async () => {
    if (!transporteurTarif.value) return;

    try {
        const payload: any = {
            distance: tarifForm.distance,
            poids: tarifForm.poids,
            quantite: tarifForm.quantite,
            duree: tarifForm.duree,
        };
        if (tarifForm.mode_calcul) {
            payload.mode_calcul = tarifForm.mode_calcul;
        }

        const response = await axiosInstance.post(`/transporteurs/${transporteurTarif.value.id}/calculer-tarif`, payload);
        resultatTarif.value = response.data;
    } catch (error: any) {
        console.error('Erreur lors du calcul du tarif:', error);
        notifier('error', error.response?.data?.error || 'Erreur lors du calcul du tarif');
    }
};

const exporterDonnees = async () => {
    try {
        const response = await axiosInstance.get('/transporteurs/export', {
            params: {
                format: 'json',
                recherche: filtres.recherche,
                statut: filtres.statut,
                zone: filtres.zone,
                type_vehicule: filtres.type_vehicule,
            },
        });

        // Créer un fichier de téléchargement
        const dataStr = JSON.stringify(response.data, null, 2);
        const dataBlob = new Blob([dataStr], { type: 'application/json' });
        const url = URL.createObjectURL(dataBlob);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'transporteurs.json';
        link.click();
        URL.revokeObjectURL(url);

        notifier('success', 'Export terminé avec succès.');
    } catch (error: any) {
        console.error("Erreur lors de l'export:", error);
        notifier('error', "Erreur lors de l'export des données");
    }
};

// Timer pour la recherche dynamique
let searchTimer: number | null = null;

const rechercheDynamique = () => {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }

    searchTimer = setTimeout(() => {
        pagination.current_page = 1;
        chargerDonnees();
    }, 300);
};

const pagePrecedente = async () => {
    if (pagination.current_page > 1) {
        pagination.current_page--;
        await chargerDonnees();
    }
};

const pageSuivante = async () => {
    if (pagination.current_page < pagination.last_page) {
        pagination.current_page++;
        await chargerDonnees();
    }
};

let derniereRequeteTransporteurs = 0;

const chargerDonnees = async () => {
    const identifiantRequete = ++derniereRequeteTransporteurs;

    try {
        const params: Record<string, unknown> = {
            page: pagination.current_page,
            recherche: filtres.recherche,
            statut: filtres.statut,
            zone: filtres.zone,
            type_vehicule: filtres.type_vehicule,
        };

        if (filtres.agence_uuid === '__global__') {
            params.sans_agence = 1;
        } else if (filtres.agence_uuid) {
            params.agence_uuid = filtres.agence_uuid;
        }

        const response = await axiosInstance.get('/transporteurs', { params });

        if (identifiantRequete !== derniereRequeteTransporteurs) {
            return;
        }

        transporteurs.value = response.data.data || response.data;

        if (response.data.meta) {
            Object.assign(pagination, response.data.meta);
        }

        const statsRes = await axiosInstance.get('/transporteurs/statistiques');

        if (identifiantRequete !== derniereRequeteTransporteurs) {
            return;
        }

        Object.assign(stats, statsRes.data);
    } catch (error: any) {
        if (identifiantRequete !== derniereRequeteTransporteurs) {
            return;
        }
        console.error('Erreur lors du chargement des données:', error);
        const message = error.response?.data?.error || 'Erreur lors du chargement des données';
        notifier('error', message);
    }
};

const aplatirPermissions = (source: any): Permission[] => {
    if (Array.isArray(source)) {
        return source.filter((item) => item && typeof item.id === 'number');
    }

    if (!source || typeof source !== 'object') {
        return [];
    }

    return Object.values(source).flatMap((value) => aplatirPermissions(value));
};

const chargerRolesEtPermissions = async () => {
    try {
        const [rolesRes, permissionsRes] = await Promise.all([
            axiosInstance.get('/api/security/roles'),
            axiosInstance.get('/api/security/permissions'),
        ]);

        rolesDisponibles.value = rolesRes.data?.data || rolesRes.data || [];
        permissionsDisponibles.value = aplatirPermissions(permissionsRes.data?.data || permissionsRes.data);
    } catch (error) {
        console.error('Erreur lors du chargement des rôles et permissions:', error);
    }
};

const chargerAgences = async () => {
    try {
        const response = await axiosInstance.get('/api/agences', { params: { all: 1 } });
        agences.value = Array.isArray(response.data) ? response.data : response.data?.data || [];
    } catch (error) {
        console.error('Erreur lors du chargement des agences:', error);
        agences.value = [];
    }
};

const formatMontant = (montant: number | undefined): string => {
    return new Intl.NumberFormat('fr-FR').format(montant || 0);
};

// Chargement initial
onMounted(async () => {
    await Promise.all([chargerDonnees(), chargerRolesEtPermissions(), chargerAgences()]);

    window.addEventListener('keydown', fermerMenuSurEchap);
    window.addEventListener('scroll', fermerMenuSurDefilement, true);
    window.addEventListener('resize', fermerMenuSurDefilement);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', fermerMenuSurEchap);
    window.removeEventListener('scroll', fermerMenuSurDefilement, true);
    window.removeEventListener('resize', fermerMenuSurDefilement);
});
</script>

<style scoped>
@reference '../../../css/app.css';

.input {
    @apply w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 shadow-sm transition placeholder:text-gray-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none;
}
</style>
