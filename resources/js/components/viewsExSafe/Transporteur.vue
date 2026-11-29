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
            <div class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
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
                                <div class="inline-flex items-center gap-1">
                                    <button
                                        @click="editerTransporteur(transporteur)"
                                        title="Modifier"
                                        aria-label="Modifier"
                                        class="rounded-lg p-2 text-blue-600 transition hover:bg-blue-50 hover:text-blue-800"
                                    >
                                        ✏️
                                    </button>
                                    <button
                                        @click="voirDetails(transporteur)"
                                        title="Voir les détails"
                                        aria-label="Voir les détails"
                                        class="rounded-lg p-2 text-emerald-600 transition hover:bg-emerald-50 hover:text-emerald-800"
                                    >
                                        👁️
                                    </button>
                                    <button
                                        @click="calculerTarif(transporteur)"
                                        title="Calculer un tarif"
                                        aria-label="Calculer un tarif"
                                        class="rounded-lg p-2 text-violet-600 transition hover:bg-violet-50 hover:text-violet-800"
                                    >
                                        💰
                                    </button>
                                    <button
                                        @click="supprimerTransporteur(transporteur)"
                                        title="Supprimer"
                                        aria-label="Supprimer"
                                        class="rounded-lg p-2 text-red-600 transition hover:bg-red-50 hover:text-red-800"
                                    >
                                        🗑️
                                    </button>
                                </div>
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

        <!-- Modal de création / modification -->
        <div v-if="showForm" class="fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-900/60 p-3 backdrop-blur-sm sm:p-6">
            <div class="mx-auto w-full max-w-5xl overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-black/5">
                <!-- En-tête du modal -->
                <div class="relative overflow-hidden bg-gradient-to-r from-blue-600 via-blue-600 to-indigo-600 px-5 py-5 text-white sm:px-6">
                    <div class="pointer-events-none absolute -top-16 -right-12 h-40 w-40 rounded-full bg-white/10"></div>
                    <div class="pointer-events-none absolute -bottom-20 left-24 h-40 w-40 rounded-full bg-white/5"></div>

                    <div class="relative flex items-start justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15 text-2xl ring-1 ring-white/20">
                                🚛
                            </div>
                            <div>
                                <h2 class="text-lg font-bold">
                                    {{ isEditing ? 'Modifier le transporteur' : 'Nouveau transporteur' }}
                                </h2>
                                <p class="text-sm text-blue-100">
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
                            class="rounded-lg p-1.5 text-2xl leading-none text-white/70 transition hover:bg-white/10 hover:text-white"
                            aria-label="Fermer"
                        >
                            ✕
                        </button>
                    </div>

                    <div class="relative mt-4 flex flex-wrap gap-2 text-[11px] font-semibold">
                        <span class="rounded-full bg-white/15 px-3 py-1 ring-1 ring-white/20">🔐 Compte de connexion</span>
                        <span class="rounded-full bg-white/10 px-3 py-1">🏢 Identité</span>
                        <span class="rounded-full bg-white/10 px-3 py-1">📍 Localisation</span>
                        <span class="rounded-full bg-white/10 px-3 py-1">🚚 Véhicule</span>
                        <span class="rounded-full bg-white/10 px-3 py-1">💰 Tarifs</span>
                    </div>
                </div>

                <form @submit.prevent="sauvegarderTransporteur">
                    <div class="max-h-[68vh] space-y-5 overflow-y-auto bg-gray-50 px-4 py-5 sm:px-6">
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
                            class="rounded-2xl border border-indigo-100 bg-gradient-to-br from-indigo-50/80 via-white to-white p-4 shadow-sm sm:p-5"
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
                        <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                            <div class="mb-4 flex items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-base text-blue-700">🏢</div>
                                <div>
                                    <h3 class="text-base font-semibold text-gray-900">Identité</h3>
                                    <p class="text-xs text-gray-500">Coordonnées du transporteur</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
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
                        <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                            <div class="mb-4 flex items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-base text-emerald-700">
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
                        <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                            <div class="mb-4 flex items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-orange-100 text-base text-orange-700">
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
                        <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                            <div class="mb-4 flex items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-violet-100 text-base text-violet-700">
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
                                <div class="md:col-span-3">
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700">📝 Notes internes</label>
                                    <textarea
                                        v-model="formTransporteur.notes"
                                        class="input"
                                        rows="3"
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
            <div class="w-full max-w-md rounded-lg bg-white shadow-xl">
                <div class="p-6">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-purple-700">💰 Calcul de tarif</h3>
                        <button @click="fermerTarifModal" class="text-gray-500 hover:text-gray-700">✕</button>
                    </div>

                    <div v-if="transporteurTarif" class="space-y-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">🚛 Transporteur</label>
                            <p class="text-sm text-gray-900">{{ transporteurTarif.nom }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">🛣️ Distance (km)</label>
                            <input type="number" v-model="tarifForm.distance" class="input" min="0" step="0.1" />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">⚖️ Poids (kg)</label>
                            <input type="number" v-model="tarifForm.poids" class="input" min="0" step="0.1" />
                        </div>
                        <div class="flex justify-end space-x-3">
                            <button @click="fermerTarifModal" class="rounded bg-gray-500 px-4 py-2 text-white transition hover:bg-gray-600">
                                Annuler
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
import { computed, onMounted, reactive, ref, watch } from 'vue';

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

interface Transporteur {
    id: number;
    nom: string;
    adresse?: string;
    telephone?: string;
    email?: string;
    user?: CompteUtilisateur | null;
    contact_principal?: string;
    numero_agrement?: string;
    actif: boolean;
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
    adresse: string;
    telephone: string;
    email: string;
    password: string;
    roles: number[];
    permissions: number[];
    contact_principal: string;
    numero_agrement: string;
    actif: boolean;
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
}

// État réactif
const transporteurs = ref<Transporteur[]>([]);
const showForm = ref(false);
const showDetailsModal = ref(false);
const showTarifModal = ref(false);
const isEditing = ref(false);
const transporteurSelectionne = ref<Transporteur | null>(null);
const transporteurTarif = ref<Transporteur | null>(null);
const rolesDisponibles = ref<Role[]>([]);
const permissionsDisponibles = ref<Permission[]>([]);
const enregistrement = ref(false);
const showPassword = ref(false);
const recherchePermission = ref('');
const messageErreur = ref('');

// Filtres
const filtres = reactive<Filtres>({
    recherche: '',
    statut: '',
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

// Formulaire
const formTransporteur = reactive<FormTransporteur>({
    id: null,
    nom: '',
    adresse: '',
    telephone: '',
    email: '',
    password: '',
    roles: [],
    permissions: [],
    contact_principal: '',
    numero_agrement: '',
    actif: true,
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
});

// Formulaire de tarif
const tarifForm = reactive({
    distance: 0,
    poids: 0,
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

const permissionsFiltrees = computed(() => {
    const terme = recherchePermission.value.trim().toLowerCase();

    if (!terme) {
        return permissionsDisponibles.value;
    }

    return permissionsDisponibles.value.filter((permission) => {
        const libelle = `${permission.display_name || ''} ${permission.name || ''} ${permission.module || ''}`.toLowerCase();

        return libelle.includes(terme);
    });
});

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
        adresse: '',
        telephone: '',
        email: '',
        password: '',
        roles: [],
        permissions: [],
        contact_principal: '',
        numero_agrement: '',
        actif: true,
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
    });
};

const editerTransporteur = (transporteur: Transporteur) => {
    isEditing.value = true;
    reinitialiserFormulaire();
    showForm.value = true;
    Object.assign(formTransporteur, {
        ...transporteur,
        password: '',
        roles: (transporteur.user?.roles || []).map((role) => role.id),
        permissions: (transporteur.user?.permissions || []).map((permission) => permission.id),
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
            roles: formTransporteur.roles,
            permissions: formTransporteur.permissions,
        };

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

const calculerTarif = (transporteur: Transporteur) => {
    transporteurTarif.value = transporteur;
    showTarifModal.value = true;
};

const fermerTarifModal = () => {
    showTarifModal.value = false;
    transporteurTarif.value = null;
    tarifForm.distance = 0;
    tarifForm.poids = 0;
};

const calculerTarifFinal = async () => {
    if (!transporteurTarif.value) return;

    try {
        const response = await axiosInstance.post(`/transporteurs/${transporteurTarif.value.id}/calculer-tarif`, tarifForm);
        const resultat = response.data;

        notifier(
            'info',
            `Tarif calculé pour ${transporteurTarif.value.nom} : distance ${resultat.distance} km, poids ${resultat.poids} kg, total ${formatMontant(resultat.tarif_calcule)} FCFA.`,
        );

        fermerTarifModal();
    } catch (error: any) {
        console.error('Erreur lors du calcul du tarif:', error);
        notifier('error', 'Erreur lors du calcul du tarif');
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
        const params = {
            page: pagination.current_page,
            recherche: filtres.recherche,
            statut: filtres.statut,
            zone: filtres.zone,
            type_vehicule: filtres.type_vehicule,
        };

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

const formatMontant = (montant: number | undefined): string => {
    return new Intl.NumberFormat('fr-FR').format(montant || 0);
};

// Chargement initial
onMounted(async () => {
    await Promise.all([chargerDonnees(), chargerRolesEtPermissions()]);
});
</script>

<style scoped>
@reference '../../../css/app.css';

.input {
    @apply w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 shadow-sm transition placeholder:text-gray-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none;
}
</style>
