<template>
    <div class="min-h-screen bg-slate-50/80 p-3 text-gray-900 sm:p-5">
        <div class="mx-auto max-w-7xl space-y-4">
            <!-- En-tête -->
            <header class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="relative bg-gradient-to-r from-indigo-700 via-violet-700 to-purple-700 px-4 py-4 text-white sm:px-5">
                    <div class="pointer-events-none absolute -top-16 right-16 h-40 w-40 rounded-full bg-white/10 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-20 left-1/4 h-40 w-40 rounded-full bg-fuchsia-300/20 blur-3xl"></div>

                    <div class="relative flex flex-wrap items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/30">
                                <ShieldCheck class="h-6 w-6" />
                            </div>
                            <div class="min-w-0">
                                <h1 class="text-lg font-bold tracking-tight sm:text-xl">Rôles &amp; Permissions</h1>
                                <p class="truncate text-xs text-indigo-100 sm:text-sm">
                                    Contrôlez les accès, les rôles et la visibilité de votre équipe.
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="chargerDonnees"
                                class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-3 py-2 text-sm font-semibold ring-1 ring-white/25 transition-colors hover:bg-white/25"
                            >
                                <RefreshCw class="h-4 w-4" /> Actualiser
                            </button>
                            <button
                                type="button"
                                @click="afficherStats"
                                class="inline-flex items-center gap-2 rounded-xl bg-white px-3 py-2 text-sm font-bold text-indigo-700 shadow-sm transition-colors hover:bg-indigo-50"
                            >
                                <BarChart3 class="h-4 w-4" /> Statistiques
                            </button>
                        </div>
                    </div>

                    <div class="relative mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <div class="rounded-xl bg-white/10 px-3 py-2.5 ring-1 ring-white/15">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-[11px] font-semibold tracking-wide text-indigo-100 uppercase">Rôles</p>
                                <Users class="h-4 w-4 text-indigo-200" />
                            </div>
                            <p class="mt-1 text-xl leading-none font-bold">{{ stats.roles?.total || 0 }}</p>
                        </div>
                        <div class="rounded-xl bg-white/10 px-3 py-2.5 ring-1 ring-white/15">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-[11px] font-semibold tracking-wide text-indigo-100 uppercase">Permissions</p>
                                <KeyRound class="h-4 w-4 text-indigo-200" />
                            </div>
                            <p class="mt-1 text-xl leading-none font-bold">{{ stats.permissions?.total || 0 }}</p>
                        </div>
                        <div class="rounded-xl bg-white/10 px-3 py-2.5 ring-1 ring-white/15">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-[11px] font-semibold tracking-wide text-indigo-100 uppercase">Utilisateurs</p>
                                <UserCog class="h-4 w-4 text-indigo-200" />
                            </div>
                            <p class="mt-1 text-xl leading-none font-bold">{{ stats.users?.with_roles || 0 }}</p>
                        </div>
                        <div class="rounded-xl bg-white/10 px-3 py-2.5 ring-1 ring-white/15">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-[11px] font-semibold tracking-wide text-indigo-100 uppercase">Activités</p>
                                <ScrollText class="h-4 w-4 text-indigo-200" />
                            </div>
                            <p class="mt-1 text-xl leading-none font-bold">{{ stats.activities?.today || 0 }}</p>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Onglets -->
            <nav class="flex gap-1 overflow-x-auto rounded-xl border border-gray-200 bg-white p-1 shadow-sm">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    @click="changerOnglet(tab.key)"
                    :class="[
                        'inline-flex shrink-0 items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold transition-colors',
                        ongletActif === tab.key ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100',
                    ]"
                >
                    <component :is="tab.icon" class="h-4 w-4" />
                    {{ tab.label }}
                </button>
            </nav>

            <!-- Contenu des onglets -->
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                <!-- Onglet Rôles -->
                <div v-if="ongletActif === 'roles'" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-bold text-gray-900">Gestion des Rôles</h2>
                        <button
                            @click="ouvrirModalRole"
                            class="rounded-lg bg-indigo-600 px-4 py-2 font-medium text-white transition-colors hover:bg-indigo-700"
                        >
                            ➕ Créer un Rôle
                        </button>
                    </div>

                    <!-- Liste des rôles -->
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                        <div v-for="role in roles" :key="role.id" class="rounded-lg border border-gray-200 p-4 transition-shadow hover:shadow-md">
                            <div class="mb-3 flex items-center justify-between">
                                <h3 class="font-semibold text-gray-800">{{ role.display_name }}</h3>
                                <span
                                    :class="[
                                        'rounded-full px-2 py-1 text-xs',
                                        role.is_system ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800',
                                    ]"
                                >
                                    {{ role.is_system ? 'Système' : 'Personnalisé' }}
                                </span>
                            </div>
                            <p class="mb-3 text-sm text-gray-600">{{ role.description }}</p>
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-500"> {{ role.permissions?.length || 0 }} permissions </span>
                                <div class="flex gap-2">
                                    <button
                                        @click="editerRole(role)"
                                        class="text-sm text-indigo-600 transition-colors hover:text-indigo-800"
                                        title="Modifier le rôle"
                                    >
                                        ✏️
                                    </button>
                                    <button
                                        @click="gererPermissions(role)"
                                        class="text-sm text-green-600 transition-colors hover:text-green-800"
                                        title="Gérer les permissions"
                                    >
                                        🔑
                                    </button>
                                    <button
                                        @click="supprimerRole(role)"
                                        class="text-sm text-red-600 transition-colors hover:text-red-800"
                                        title="Supprimer le rôle"
                                    >
                                        🗑️
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Onglet Permissions -->
                <div v-if="ongletActif === 'permissions'" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-bold text-gray-900">Permissions par Module</h2>
                    </div>

                    <!-- Permissions groupées selon la structure du menu -->
                    <p class="text-sm text-gray-500">Total permissions disponibles : {{ totalPermissionsDisponibles }}</p>

                    <div
                        v-if="permissionsLoading"
                        class="flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-gray-50 py-10 text-sm text-gray-500"
                    >
                        <Loader2 class="h-4 w-4 animate-spin" /> Chargement des permissions…
                    </div>

                    <div v-for="categorie in permissionsStructurees" :key="categorie.name" class="mb-3 border-l-4 border-indigo-500 pl-4">
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-3">
                            <button
                                type="button"
                                class="flex items-center justify-between gap-4 rounded-md bg-indigo-50 px-4 py-2 text-left text-indigo-700 transition-colors hover:bg-indigo-100"
                                @click="toggleCategorie(categorie.name)"
                            >
                                <span class="text-lg font-bold">
                                    📂 {{ categorie.name }} ({{ getNombrePermissionsCochees(categorie) }}/{{ categorie.count }})
                                </span>
                                <span class="text-sm font-semibold">
                                    {{ estCategorieOuverte(categorie.name) ? '−' : '+' }}
                                </span>
                            </button>
                            <div class="flex gap-2">
                                <button
                                    @click="cocherCategorieComplete(categorie.name)"
                                    class="rounded-md bg-green-100 px-3 py-1 text-xs font-medium text-green-700 transition-colors hover:bg-green-200"
                                    title="Cocher toute la catégorie"
                                >
                                    ✅ Tout
                                </button>
                                <button
                                    @click="decocherCategorieComplete(categorie.name)"
                                    class="rounded-md bg-red-100 px-3 py-1 text-xs font-medium text-red-700 transition-colors hover:bg-red-200"
                                    title="Décocher toute la catégorie"
                                >
                                    ❌ Rien
                                </button>
                            </div>
                        </div>

                        <transition name="fade">
                            <div v-if="estCategorieOuverte(categorie.name)" class="ml-2 space-y-3">
                                <div v-if="categorie.permissions.length > 0" class="ml-2">
                                    <div class="mb-2 flex items-center justify-between">
                                        <h5 class="text-md font-semibold text-gray-700">
                                            📁 Permissions directes ({{ categorie.permissions.length }})
                                        </h5>
                                    </div>
                                    <div class="grid grid-cols-1 gap-2 md:grid-cols-2 lg:grid-cols-3">
                                        <label
                                            v-for="permission in categorie.permissions"
                                            :key="routeIdentifier(permission)"
                                            class="flex cursor-pointer items-center space-x-2 rounded-lg border border-gray-200 p-3 transition-colors hover:bg-gray-50"
                                        >
                                            <input
                                                type="checkbox"
                                                :value="routeIdentifier(permission)"
                                                v-model="permissionsSelectionnees"
                                                class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                            />
                                            <div class="min-w-0 flex-1">
                                                <div class="text-sm font-medium text-gray-800">{{ permission.display_name }}</div>
                                                <div class="truncate text-xs text-gray-500">{{ permission.name }}</div>
                                                <div class="text-xs text-indigo-600">{{ permission.action }}</div>
                                            </div>
                                        </label>
                                    </div>
                                </div>

                                <template v-for="sousCategorie in categorie.subcategories" :key="sousCategorie.name">
                                    <div v-if="sousCategorie.permissions.length > 0" class="ml-2">
                                        <div class="mb-2 flex items-center justify-between">
                                            <h5 class="text-md font-semibold text-gray-700">
                                                📁 {{ sousCategorie.name }} ({{ sousCategorie.count }})
                                            </h5>
                                            <div class="flex gap-2">
                                                <button
                                                    @click="cocherSousCategorie(categorie.name, sousCategorie.name)"
                                                    class="rounded-md bg-green-50 px-2 py-1 text-xs font-medium text-green-600 transition-colors hover:bg-green-100"
                                                    title="Cocher la sous-catégorie"
                                                >
                                                    ✅
                                                </button>
                                                <button
                                                    @click="decocherSousCategorie(categorie.name, sousCategorie.name)"
                                                    class="rounded-md bg-red-50 px-2 py-1 text-xs font-medium text-red-600 transition-colors hover:bg-red-100"
                                                    title="Décocher la sous-catégorie"
                                                >
                                                    ❌
                                                </button>
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-1 gap-2 md:grid-cols-2 lg:grid-cols-3">
                                            <label
                                                v-for="permission in sousCategorie.permissions"
                                                :key="routeIdentifier(permission)"
                                                class="flex cursor-pointer items-center space-x-2 rounded-lg border border-gray-200 p-3 transition-colors hover:bg-gray-50"
                                            >
                                                <input
                                                    type="checkbox"
                                                    :value="routeIdentifier(permission)"
                                                    v-model="permissionsSelectionnees"
                                                    class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                                />
                                                <div class="min-w-0 flex-1">
                                                    <div class="text-sm font-medium text-gray-800">{{ permission.display_name }}</div>
                                                    <div class="truncate text-xs text-gray-500">{{ permission.name }}</div>
                                                    <div class="text-xs text-indigo-600">{{ permission.action }}</div>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </transition>
                    </div>

                    <div class="mt-6 flex gap-3">
                        <button
                            @click="fermerModalPermissions"
                            class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-2 font-medium text-gray-700 transition-colors hover:bg-gray-50"
                        >
                            Annuler
                        </button>
                        <button
                            @click="sauvegarderPermissions"
                            class="flex-1 rounded-lg bg-indigo-600 px-4 py-2 font-medium text-white transition-colors hover:bg-indigo-700"
                        >
                            Sauvegarder
                        </button>
                    </div>
                </div>

                <!-- Onglet Utilisateurs -->
                <div v-if="ongletActif === 'users'" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-bold text-gray-900">Gestion des Utilisateurs</h2>
                        <div class="flex items-center gap-4">
                            <div class="text-sm text-gray-500">
                                <span v-if="rechercheUtilisateur || filtreRoleUtilisateur || filtreTypeUtilisateur || filtreAvecRoles">
                                    {{ utilisateursFiltres.length }} sur {{ users.length }} utilisateur(s)
                                </span>
                                <span v-else> Total: {{ users.length }} utilisateur(s) </span>
                            </div>
                            <button
                                @click="creerComptesManquants"
                                :disabled="creationEnCours"
                                class="flex items-center gap-2 rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-green-700 disabled:cursor-not-allowed disabled:bg-gray-400"
                                title="Créer les comptes utilisateurs manquants pour les commerciaux, vendeurs, caissiers et magasiniers"
                            >
                                <span v-if="creationEnCours">⏳</span>
                                <span v-else>➕</span>
                                <span>Créer Comptes</span>
                            </button>
                            <button
                                @click="supprimerUtilisateursOrphelins"
                                :disabled="suppressionEnCours || nombreUtilisateursOrphelins === 0"
                                class="flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium text-white transition-colors disabled:cursor-not-allowed"
                                :class="nombreUtilisateursOrphelins > 0 ? 'bg-red-600 hover:bg-red-700' : 'bg-gray-400'"
                                :title="
                                    nombreUtilisateursOrphelins > 0
                                        ? 'Supprimer définitivement les utilisateurs orphelins'
                                        : 'Aucun utilisateur orphelin à nettoyer'
                                "
                            >
                                <span v-if="suppressionEnCours">⏳</span>
                                <span v-else>🗑️</span>
                                <span
                                    >Nettoyer <span v-if="nombreUtilisateursOrphelins > 0">({{ nombreUtilisateursOrphelins }})</span></span
                                >
                            </button>
                        </div>
                    </div>

                    <!-- Barre de recherche et filtres -->
                    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="space-y-4">
                            <!-- Barre de recherche principale -->
                            <div class="relative">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                    <span class="text-xl text-gray-400">🔍</span>
                                </div>
                                <input
                                    v-model="rechercheUtilisateur"
                                    type="text"
                                    placeholder="Rechercher par nom, email, rôle..."
                                    class="w-full rounded-lg border border-gray-300 py-3 pr-4 pl-10 transition-all focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500"
                                />
                                <button
                                    v-if="rechercheUtilisateur"
                                    @click="rechercheUtilisateur = ''"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600"
                                >
                                    <span class="text-xl">✕</span>
                                </button>
                            </div>

                            <!-- Filtres avancés -->
                            <div class="flex flex-wrap items-center gap-3">
                                <div class="min-w-[200px] flex-1">
                                    <label class="mb-1 block text-xs font-medium text-gray-700">Filtrer par rôle</label>
                                    <select
                                        v-model="filtreRoleUtilisateur"
                                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500"
                                    >
                                        <option value="">Tous les rôles</option>
                                        <option v-for="role in roles" :key="role.id" :value="role.id">
                                            {{ role.display_name || role.name }}
                                        </option>
                                    </select>
                                </div>

                                <div class="min-w-[200px] flex-1">
                                    <label class="mb-1 block text-xs font-medium text-gray-700">Filtrer par type</label>
                                    <select
                                        v-model="filtreTypeUtilisateur"
                                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500"
                                    >
                                        <option value="">Tous les types</option>
                                        <option value="admin">👑 Administrateur</option>
                                        <option value="commercial">👨‍💼 Commercial</option>
                                        <option value="vendeur">👤 Vendeur</option>
                                        <option value="caissier">💰 Caissier</option>
                                        <option value="magasinier">📦 Magasinier</option>
                                        <option value="null">Autres</option>
                                    </select>
                                </div>

                                <div class="min-w-[200px] flex-1">
                                    <label class="mb-1 block text-xs font-medium text-gray-700">Avec/Sans rôles</label>
                                    <select
                                        v-model="filtreAvecRoles"
                                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500"
                                    >
                                        <option value="">Tous</option>
                                        <option value="avec">Avec rôles</option>
                                        <option value="sans">Sans rôles</option>
                                    </select>
                                </div>

                                <div class="flex items-end">
                                    <button
                                        @click="reinitialiserFiltresUtilisateurs"
                                        class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-200"
                                    >
                                        🔄 Réinitialiser
                                    </button>
                                </div>
                            </div>

                            <!-- Suggestions de recherche rapide -->
                            <div v-if="suggestionsRecherche.length > 0 && rechercheUtilisateur" class="mt-2">
                                <p class="mb-2 text-xs text-gray-500">Suggestions :</p>
                                <div class="flex flex-wrap gap-2">
                                    <button
                                        v-for="suggestion in suggestionsRecherche"
                                        :key="suggestion"
                                        @click="rechercheUtilisateur = suggestion"
                                        class="rounded-full bg-indigo-50 px-3 py-1 text-xs text-indigo-700 transition-colors hover:bg-indigo-100"
                                    >
                                        {{ suggestion }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Liste des utilisateurs -->
                    <div v-if="utilisateursFiltres.length === 0" class="rounded-xl border border-gray-200 bg-white py-12 text-center">
                        <p class="mb-2 text-lg text-gray-500">Aucun utilisateur trouvé</p>
                        <p class="text-sm text-gray-400">Essayez de modifier vos critères de recherche</p>
                        <button
                            v-if="rechercheUtilisateur || filtreRoleUtilisateur || filtreTypeUtilisateur || filtreAvecRoles"
                            @click="reinitialiserFiltresUtilisateurs"
                            class="mt-4 rounded-lg bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-600 transition-colors hover:bg-indigo-100"
                        >
                            Réinitialiser les filtres
                        </button>
                    </div>

                    <div v-else class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="user in utilisateursFiltres"
                            :key="user.id"
                            :class="[
                                'rounded-lg border p-4 transition-shadow hover:shadow-md',
                                user.is_orphan ? 'border-red-300 bg-red-50' : 'border-gray-200 bg-white',
                            ]"
                        >
                            <!-- Alerte pour utilisateur orphelin -->
                            <div v-if="user.is_orphan" class="mb-3 rounded-lg border border-red-300 bg-red-100 p-2">
                                <p class="flex items-center gap-1 text-xs font-semibold text-red-800">
                                    <span>⚠️</span>
                                    <span>Entité liée supprimée</span>
                                </p>
                                <p class="mt-1 text-xs text-red-600">
                                    <span v-if="user.authenticatable_type === 'App\\Models\\Vendeur'">
                                        Le vendeur (ID: {{ user.authenticatable_id }}) a été supprimé. Cet utilisateur n'apparaît donc pas dans la
                                        liste des vendeurs.
                                    </span>
                                    <span v-else-if="user.authenticatable_type === 'App\\Models\\Commercial'">
                                        Le commercial (ID: {{ user.authenticatable_id }}) a été supprimé. Cet utilisateur n'apparaît donc pas dans la
                                        liste des commerciaux.
                                    </span>
                                    <span v-else-if="user.authenticatable_type === 'App\\Models\\Caissier'">
                                        Le caissier (ID: {{ user.authenticatable_id }}) a été supprimé. Cet utilisateur n'apparaît donc pas dans la
                                        liste des caissiers.
                                    </span>
                                    <span v-else-if="user.authenticatable_type === 'App\\Models\\Magasinier'">
                                        Le magasinier (ID: {{ user.authenticatable_id }}) a été supprimé. Cet utilisateur n'apparaît donc pas dans la
                                        liste des magasiniers.
                                    </span>
                                    <span v-else>
                                        L'entité {{ user.authenticatable_type }} (ID: {{ user.authenticatable_id }}) n'existe plus dans la base de
                                        données.
                                    </span>
                                </p>
                                <p class="mt-2 text-xs font-medium text-red-700">
                                    💡 Utilisez le bouton "Nettoyer" en haut pour supprimer définitivement cet utilisateur orphelin.
                                </p>
                            </div>

                            <div class="mb-3 flex items-start justify-between">
                                <div class="flex-1">
                                    <h3 class="font-semibold text-gray-800">{{ user.name }}</h3>
                                    <p class="text-sm text-gray-500">{{ user.email }}</p>
                                </div>
                                <span
                                    v-if="user.authenticatable_type && !user.is_orphan"
                                    :class="['rounded-full px-2 py-1 text-xs', getTypeBadgeClass(user.authenticatable_type)]"
                                >
                                    {{ getTypeLabel(user.authenticatable_type) }}
                                </span>
                                <span
                                    v-else-if="user.is_orphan"
                                    class="rounded-full border border-red-300 bg-red-200 px-2 py-1 text-xs text-red-800"
                                    title="Utilisateur orphelin - l'entité liée n'existe plus"
                                >
                                    ⚠️ Orphelin
                                </span>
                                <span v-else-if="!user.authenticatable_type" class="rounded-full bg-gray-100 px-2 py-1 text-xs text-gray-800">
                                    Super Admin
                                </span>
                            </div>

                            <!-- Rôles de l'utilisateur -->
                            <div class="mb-3">
                                <p class="mb-2 text-xs font-medium text-gray-600">Rôles assignés:</p>
                                <div v-if="user.roles && user.roles.length > 0" class="flex flex-wrap gap-1">
                                    <span
                                        v-for="role in user.roles"
                                        :key="role.id"
                                        class="rounded-full bg-indigo-100 px-2 py-1 text-xs text-indigo-800"
                                    >
                                        {{ role.display_name || role.name }}
                                    </span>
                                </div>
                                <p v-else class="text-xs text-gray-400 italic">Aucun rôle assigné</p>
                            </div>

                            <!-- Permissions -->
                            <div class="mb-3">
                                <p class="text-xs font-medium text-gray-600">Permissions: {{ user.permissions?.length || 0 }}</p>
                            </div>

                            <!-- Actions -->
                            <div class="flex gap-2 border-t border-gray-100 pt-3">
                                <button
                                    @click="gererRolesUtilisateur(user)"
                                    class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-sm font-medium text-white transition-colors hover:bg-indigo-700"
                                    title="Gérer les rôles de l'utilisateur"
                                >
                                    🔑 Gérer Rôles
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Onglet Logs d'Activité -->
                <div v-if="ongletActif === 'logs'" class="space-y-4">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <h2 class="text-lg font-bold text-gray-900">Logs d'Activité</h2>
                        <div class="flex flex-wrap items-end gap-3">
                            <!-- Filtre Utilisateur -->
                            <div class="min-w-[180px]">
                                <label class="mb-1 block text-xs font-medium text-gray-700">Utilisateur</label>
                                <select
                                    v-model="filtresLogs.user_id"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500"
                                >
                                    <option value="">Tous les utilisateurs</option>
                                    <option v-for="u in availableUsersLogs" :key="u.id" :value="u.id">
                                        {{ u.name }}
                                    </option>
                                </select>
                            </div>
                            <!-- Filtre Code document (type de document) -->
                            <div class="min-w-[180px]">
                                <label class="mb-1 block text-xs font-medium text-gray-700">Code document</label>
                                <select
                                    v-model="filtresLogs.resource"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500"
                                >
                                    <option value="">Tous les documents</option>
                                    <option v-for="r in availableResourcesLogs" :key="r.value" :value="r.value">
                                        {{ r.label }}
                                    </option>
                                </select>
                            </div>
                            <input
                                v-model="filtresLogs.date_from"
                                type="date"
                                placeholder="Date début"
                                class="rounded-lg border border-gray-300 px-3 py-2 text-sm"
                            />
                            <input
                                v-model="filtresLogs.date_to"
                                type="date"
                                placeholder="Date fin"
                                class="rounded-lg border border-gray-300 px-3 py-2 text-sm"
                            />
                            <select v-model="filtresLogs.action" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                <option value="">Toutes les actions</option>
                                <option value="created">Créé</option>
                                <option value="updated">Modifié</option>
                                <option value="deleted">Supprimé</option>
                                <option value="viewed">Consulté</option>
                            </select>
                            <button
                                @click="chargerLogs"
                                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-indigo-700"
                            >
                                🔍 Filtrer
                            </button>
                        </div>
                    </div>

                    <!-- Liste des logs -->
                    <div v-if="logs.length === 0" class="py-12 text-center">
                        <p class="text-lg text-gray-500">Aucun log trouvé</p>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Utilisateur</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Action</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Ressource</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Description</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                <tr v-for="log in logs" :key="log.id" class="hover:bg-gray-50">
                                    <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-500">
                                        {{ formatDate(log.performed_at || log.created_at) }}
                                    </td>
                                    <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                        {{ log.user?.name || 'Système' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="rounded-full bg-blue-100 px-2 py-1 text-xs font-medium text-blue-800">
                                            {{ getActionIcon(log.action) }} {{ log.action }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-500">
                                        {{ log.resource || 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500">
                                        {{ descriptionAvecNumeroDocument(log) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Onglet Options -->
                <div v-if="ongletActif === 'options'" class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">Options</h2>
                            <p class="text-sm text-gray-500">Réglages transverses appliqués à la société active.</p>
                        </div>
                        <span
                            v-if="presenceSociete"
                            class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600"
                        >
                            <Building2 class="h-3.5 w-3.5" /> {{ presenceSociete }}
                        </span>
                    </div>

                    <section class="rounded-2xl border border-sky-200 bg-gradient-to-br from-sky-50 to-white p-4 sm:p-5">
                        <div class="flex items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700 ring-1 ring-sky-200">
                                <Eye class="h-5 w-5" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h3 class="text-sm font-bold text-gray-900">Présence en ligne</h3>
                                        <p class="text-xs text-gray-600">Choisissez les rôles autorisés à voir qui est connecté.</p>
                                    </div>
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-1 text-[11px] font-bold text-sky-700 ring-1 ring-sky-200"
                                    >
                                        {{ presenceSelection.length }} / {{ presenceRolesSelectables.length }} sélectionné(s)
                                    </span>
                                </div>

                                <div class="mt-3 flex items-center gap-2 rounded-lg border border-sky-200 bg-white px-3 py-2">
                                    <ShieldCheck class="h-4 w-4 shrink-0 text-sky-600" />
                                    <p class="text-xs text-gray-600">
                                        Le super administrateur voit toujours les personnes connectées, quel que soit le réglage.
                                    </p>
                                </div>

                                <div v-if="presenceLoading" class="mt-3 flex items-center gap-2 text-sm text-gray-500">
                                    <Loader2 class="h-4 w-4 animate-spin" /> Chargement des rôles…
                                </div>

                                <div
                                    v-else-if="presenceError"
                                    class="mt-3 flex flex-wrap items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2"
                                >
                                    <AlertTriangle class="h-4 w-4 text-red-500" />
                                    <p class="text-xs text-red-700">{{ presenceError }}</p>
                                    <button
                                        v-if="presenceCanRetry"
                                        type="button"
                                        class="rounded-lg border border-red-200 bg-white px-2.5 py-1 text-xs font-semibold text-red-700 transition-colors hover:bg-red-50"
                                        @click="chargerPresence(true)"
                                    >
                                        Réessayer
                                    </button>
                                </div>

                                <template v-else>
                                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-[11px] font-bold tracking-wide text-gray-500 uppercase">Rôles autorisés</p>
                                        <div class="flex items-center gap-2">
                                            <button
                                                type="button"
                                                :disabled="!presenceRolesSelectables.length"
                                                class="rounded-lg border border-sky-200 bg-white px-2.5 py-1 text-xs font-semibold text-sky-700 transition-colors hover:bg-sky-50 disabled:cursor-not-allowed disabled:opacity-50"
                                                @click="toggleTousPresenceRoles"
                                            >
                                                {{ tousPresenceRolesSelectionnes ? 'Tout désélectionner' : 'Tout sélectionner' }}
                                            </button>
                                            <button
                                                type="button"
                                                :disabled="presenceSaving || !presenceDirty"
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-sky-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm transition-colors hover:bg-sky-700 disabled:cursor-not-allowed disabled:opacity-50"
                                                @click="sauvegarderPresence"
                                            >
                                                <Loader2 v-if="presenceSaving" class="h-3.5 w-3.5 animate-spin" />
                                                <Save v-else class="h-3.5 w-3.5" />
                                                {{ presenceSaving ? 'Enregistrement…' : 'Enregistrer' }}
                                            </button>
                                        </div>
                                    </div>

                                    <div v-if="presenceRolesSelectables.length" class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                        <label
                                            v-for="role in presenceRolesSelectables"
                                            :key="role.id"
                                            class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-gray-200 bg-white px-3 py-2.5 transition-colors hover:border-sky-300 hover:bg-sky-50/50"
                                        >
                                            <input
                                                v-model="presenceSelection"
                                                type="checkbox"
                                                :value="role.name"
                                                class="mt-0.5 h-4 w-4 rounded border-gray-300 text-sky-600 focus:ring-sky-500"
                                            />
                                            <span class="min-w-0">
                                                <span class="block truncate text-sm font-semibold text-gray-900">{{
                                                    role.display_name || role.name
                                                }}</span>
                                                <span class="block truncate text-[11px] text-gray-500">
                                                    {{ role.name }}
                                                    <template v-if="role.is_system"> · système</template>
                                                </span>
                                            </span>
                                        </label>
                                    </div>

                                    <p v-else class="mt-2 rounded-lg border border-gray-200 bg-white px-3 py-4 text-center text-xs text-gray-500">
                                        Aucun rôle actif disponible. Créez des rôles dans l'onglet Rôles.
                                    </p>

                                    <p v-if="presenceSuccess" class="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600">
                                        <CheckCircle2 class="h-3.5 w-3.5" /> {{ presenceSuccess }}
                                    </p>
                                </template>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>

        <!-- Modal pour créer/éditer un rôle -->
        <Teleport to="body">
            <div
                v-if="showModalRole"
                class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
                @click.self="fermerModalRole"
            >
                <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl ring-1 ring-black/5">
                    <h3 class="mb-4 text-lg font-bold text-gray-900">
                        {{ roleEdite ? 'Modifier le Rôle' : 'Créer un Nouveau Rôle' }}
                    </h3>

                    <form @submit.prevent="sauvegarderRole" class="space-y-4">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Nom technique</label>
                            <input
                                v-model="formRole.name"
                                type="text"
                                required
                                class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                                placeholder="ex: chef_caisse"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Nom d'affichage</label>
                            <input
                                v-model="formRole.display_name"
                                type="text"
                                required
                                class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                                placeholder="ex: Chef de Caisse"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Description</label>
                            <textarea
                                v-model="formRole.description"
                                rows="3"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                                placeholder="Description du rôle..."
                            ></textarea>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Rôle parent</label>
                            <select
                                v-model="formRole.parent_uuid"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                            >
                                <option value="">Aucun (rôle racine)</option>
                                <option v-for="role in roles" :key="routeIdentifier(role)" :value="routeIdentifier(role)">
                                    {{ role.display_name }}
                                </option>
                            </select>
                        </div>

                        <div class="flex gap-3">
                            <button
                                type="button"
                                @click="fermerModalRole"
                                class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-2 font-medium text-gray-700 transition-colors hover:bg-gray-50"
                            >
                                Annuler
                            </button>
                            <button
                                type="submit"
                                class="flex-1 rounded-lg bg-indigo-600 px-4 py-2 font-medium text-white transition-colors hover:bg-indigo-700"
                            >
                                {{ roleEdite ? 'Modifier' : 'Créer' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- Modal pour gérer les permissions d'un rôle -->
        <Teleport to="body">
            <div
                v-if="showModalPermissions"
                class="fixed inset-0 z-[9999] flex items-end justify-center bg-slate-900/50 backdrop-blur-sm sm:items-center sm:p-4"
                @click.self="fermerModalPermissions"
            >
                <div
                    class="flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-t-2xl bg-white shadow-2xl ring-1 ring-black/5 sm:rounded-2xl"
                    role="dialog"
                    aria-modal="true"
                >
                    <!-- En-tête -->
                    <header class="shrink-0 border-b border-gray-200 bg-white px-4 py-3 sm:px-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200"
                                >
                                    <KeyRound class="h-5 w-5" />
                                </div>
                                <div class="min-w-0">
                                    <h3 class="truncate text-base font-bold text-gray-900 sm:text-lg">Permissions du rôle</h3>
                                    <p class="truncate text-xs text-gray-500 sm:text-sm">
                                        {{ roleSelectionne?.display_name || roleSelectionne?.name }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 transition-colors hover:bg-emerald-100"
                                    title="Cocher toutes les permissions"
                                    @click="toutCocher"
                                >
                                    <CheckCheck class="h-4 w-4" />
                                    <span class="hidden sm:inline">Tout cocher</span>
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition-colors hover:bg-rose-100"
                                    title="Décocher toutes les permissions"
                                    @click="toutDecocher"
                                >
                                    <X class="h-4 w-4" />
                                    <span class="hidden sm:inline">Tout décocher</span>
                                </button>
                                <button
                                    type="button"
                                    class="ml-1 inline-flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-700"
                                    aria-label="Fermer"
                                    @click="fermerModalPermissions"
                                >
                                    <X class="h-5 w-5" />
                                </button>
                            </div>
                        </div>

                        <!-- Recherche + progression -->
                        <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center">
                            <div class="relative flex-1">
                                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                <input
                                    v-model="recherchePermission"
                                    type="search"
                                    placeholder="Rechercher une permission…"
                                    class="w-full rounded-xl border border-gray-300 py-2 pr-3 pl-9 text-sm text-gray-900 transition-colors focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                />
                            </div>
                            <div class="flex items-center gap-3 rounded-xl bg-gray-50 px-3 py-2 ring-1 ring-gray-200">
                                <div class="h-2 w-24 overflow-hidden rounded-full bg-gray-200">
                                    <div
                                        class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-violet-600 transition-all duration-300"
                                        :style="{ width: `${pourcentagePermissions}%` }"
                                    ></div>
                                </div>
                                <span class="text-xs font-bold whitespace-nowrap text-gray-700">
                                    {{ permissionsSelectionnees.length }}/{{ totalPermissionsDisponibles }}
                                </span>
                            </div>
                        </div>
                    </header>

                    <!-- Corps -->
                    <div class="flex-1 overflow-y-auto bg-slate-50/60 px-3 py-3 sm:px-4">
                        <div
                            v-if="permissionsStructureesFiltrees.length === 0"
                            class="flex flex-col items-center justify-center gap-2 py-16 text-center"
                        >
                            <Search class="h-8 w-8 text-gray-300" />
                            <p class="text-sm font-semibold text-gray-600">Aucune permission trouvée</p>
                            <p class="text-xs text-gray-500">Essayez un autre mot-clé.</p>
                        </div>

                        <div v-else class="space-y-2">
                            <section
                                v-for="categorie in permissionsStructureesFiltrees"
                                :key="categorie.name"
                                class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2.5">
                                    <button
                                        type="button"
                                        class="flex min-w-0 flex-1 items-center gap-2 text-left"
                                        @click="toggleCategorie(categorie.name)"
                                    >
                                        <ChevronDown
                                            class="h-4 w-4 shrink-0 text-gray-400 transition-transform"
                                            :class="categorieEstVisible(categorie.name) ? 'rotate-0' : '-rotate-90'"
                                        />
                                        <span class="truncate text-sm font-bold text-gray-800">{{ formatLabel(categorie.name) }}</span>
                                        <span
                                            class="shrink-0 rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-bold text-indigo-700 ring-1 ring-indigo-100"
                                        >
                                            {{ getNombrePermissionsCochees(categorie) }}/{{ categorie.count }}
                                        </span>
                                    </button>
                                    <div class="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-700 transition-colors hover:bg-emerald-100"
                                            title="Cocher toute la catégorie"
                                            @click="cocherCategorieComplete(categorie.name)"
                                        >
                                            <Check class="h-3.5 w-3.5" /> Tout
                                        </button>
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-md bg-rose-50 px-2 py-1 text-[11px] font-semibold text-rose-700 transition-colors hover:bg-rose-100"
                                            title="Décocher toute la catégorie"
                                            @click="decocherCategorieComplete(categorie.name)"
                                        >
                                            <X class="h-3.5 w-3.5" /> Rien
                                        </button>
                                    </div>
                                </div>

                                <div v-if="categorieEstVisible(categorie.name)" class="border-t border-gray-100 px-3 py-3">
                                    <!-- Permissions directes -->
                                    <div v-if="categorie.permissions.length > 0">
                                        <p class="mb-2 text-[11px] font-bold tracking-wide text-gray-500 uppercase">
                                            Permissions directes ({{ categorie.permissions.length }})
                                        </p>
                                        <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2 lg:grid-cols-3">
                                            <label
                                                v-for="permission in categorie.permissions"
                                                :key="routeIdentifier(permission)"
                                                class="flex cursor-pointer items-start gap-2 rounded-lg border border-gray-200 px-2.5 py-2 transition-colors hover:border-indigo-300 hover:bg-indigo-50/50"
                                            >
                                                <input
                                                    v-model="permissionsSelectionnees"
                                                    type="checkbox"
                                                    :value="routeIdentifier(permission)"
                                                    class="mt-0.5 h-4 w-4 shrink-0 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                                />
                                                <span class="min-w-0">
                                                    <span class="block truncate text-sm font-medium text-gray-800">{{
                                                        permission.display_name
                                                    }}</span>
                                                    <span class="block truncate font-mono text-[11px] text-gray-400">{{ permission.name }}</span>
                                                </span>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Sous-catégories -->
                                    <div v-for="sousCategorie in categorie.subcategories" :key="sousCategorie.name" class="mt-3">
                                        <div class="mb-2 flex items-center justify-between gap-2">
                                            <p class="truncate text-[11px] font-bold tracking-wide text-gray-500 uppercase">
                                                {{ formatLabel(sousCategorie.name) }} ({{ sousCategorie.count }})
                                            </p>
                                            <div class="flex items-center gap-1">
                                                <button
                                                    type="button"
                                                    class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-emerald-50 text-emerald-600 transition-colors hover:bg-emerald-100"
                                                    title="Cocher la sous-catégorie"
                                                    @click="cocherSousCategorie(categorie.name, sousCategorie.name)"
                                                >
                                                    <Check class="h-3.5 w-3.5" />
                                                </button>
                                                <button
                                                    type="button"
                                                    class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-rose-50 text-rose-600 transition-colors hover:bg-rose-100"
                                                    title="Décocher la sous-catégorie"
                                                    @click="decocherSousCategorie(categorie.name, sousCategorie.name)"
                                                >
                                                    <X class="h-3.5 w-3.5" />
                                                </button>
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2 lg:grid-cols-3">
                                            <label
                                                v-for="permission in sousCategorie.permissions"
                                                :key="routeIdentifier(permission)"
                                                class="flex cursor-pointer items-start gap-2 rounded-lg border border-gray-200 px-2.5 py-2 transition-colors hover:border-indigo-300 hover:bg-indigo-50/50"
                                            >
                                                <input
                                                    v-model="permissionsSelectionnees"
                                                    type="checkbox"
                                                    :value="routeIdentifier(permission)"
                                                    class="mt-0.5 h-4 w-4 shrink-0 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                                />
                                                <span class="min-w-0">
                                                    <span class="block truncate text-sm font-medium text-gray-800">{{
                                                        permission.display_name
                                                    }}</span>
                                                    <span class="block truncate font-mono text-[11px] text-gray-400">{{ permission.name }}</span>
                                                </span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </section>
                        </div>
                    </div>

                    <!-- Pied -->
                    <footer class="flex shrink-0 items-center justify-between gap-2 border-t border-gray-200 bg-white px-4 py-3 sm:px-5">
                        <p class="hidden text-xs text-gray-500 sm:block">{{ permissionsSelectionnees.length }} permission(s) sélectionnée(s)</p>
                        <div class="flex flex-1 items-center justify-end gap-2">
                            <button
                                type="button"
                                class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition-colors hover:bg-gray-50"
                                @click="fermerModalPermissions"
                            >
                                Annuler
                            </button>
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-bold text-white shadow-sm transition-colors hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
                                :disabled="permissionsSaving"
                                @click="sauvegarderPermissions"
                            >
                                <Loader2 v-if="permissionsSaving" class="h-4 w-4 animate-spin" />
                                <Save v-else class="h-4 w-4" />
                                {{ permissionsSaving ? 'Enregistrement…' : 'Enregistrer' }}
                            </button>
                        </div>
                    </footer>
                </div>
            </div>
        </Teleport>

        <!-- Modal d'assignation des rôles à un utilisateur -->
        <Teleport to="body">
            <Transition name="modal">
                <div
                    v-if="showModalRolesUser"
                    class="fixed inset-0 z-[10000] flex items-end justify-center bg-slate-900/50 backdrop-blur-sm sm:items-center sm:p-4"
                    @click.self="fermerModalRolesUtilisateur"
                >
                    <div
                        class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-t-2xl bg-white shadow-2xl ring-1 ring-black/5 sm:rounded-2xl"
                        role="dialog"
                        aria-modal="true"
                    >
                        <header class="flex shrink-0 items-start justify-between gap-3 border-b border-gray-200 px-4 py-4 sm:px-5">
                            <div class="flex min-w-0 items-center gap-3">
                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200"
                                >
                                    <UserCog class="h-5 w-5" />
                                </div>
                                <div class="min-w-0">
                                    <h3 class="truncate text-base font-bold text-gray-900 sm:text-lg">Rôles de l'utilisateur</h3>
                                    <p class="truncate text-xs text-gray-500 sm:text-sm">{{ utilisateurRolesCible?.name }}</p>
                                </div>
                            </div>
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-700"
                                aria-label="Fermer"
                                @click="fermerModalRolesUtilisateur"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </header>

                        <div class="flex-1 overflow-y-auto bg-slate-50/60 px-4 py-4">
                            <div v-if="rolesUtilisateurLoading" class="space-y-2">
                                <div v-for="n in 4" :key="n" class="h-14 animate-pulse rounded-xl bg-gray-100"></div>
                            </div>
                            <div v-else-if="rolesUtilisateur.length === 0" class="py-12 text-center">
                                <ShieldCheck class="mx-auto h-8 w-8 text-gray-300" />
                                <p class="mt-2 text-sm font-semibold text-gray-600">Aucun rôle disponible</p>
                            </div>
                            <div v-else class="space-y-2">
                                <label
                                    v-for="role in rolesUtilisateur"
                                    :key="role.id"
                                    class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 bg-white px-3 py-2.5 transition-colors hover:border-indigo-300 hover:bg-indigo-50/40"
                                >
                                    <input
                                        v-model="rolesSelectionnesUtilisateur"
                                        type="checkbox"
                                        :value="routeIdentifier(role)"
                                        class="mt-0.5 h-4 w-4 shrink-0 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                    />
                                    <span class="min-w-0 flex-1">
                                        <span class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-semibold text-gray-800">{{ role.display_name || role.name }}</span>
                                            <span
                                                v-if="role.is_system"
                                                class="rounded bg-blue-100 px-1.5 py-0.5 text-[10px] font-bold text-blue-800 uppercase"
                                            >
                                                Système
                                            </span>
                                        </span>
                                        <span v-if="role.description" class="mt-0.5 block text-xs text-gray-500">{{ role.description }}</span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <footer class="flex shrink-0 items-center justify-between gap-2 border-t border-gray-200 bg-white px-4 py-3 sm:px-5">
                            <p class="hidden text-xs text-gray-500 sm:block">{{ rolesSelectionnesUtilisateur.length }} rôle(s) sélectionné(s)</p>
                            <div class="flex flex-1 items-center justify-end gap-2">
                                <button
                                    type="button"
                                    class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition-colors hover:bg-gray-50"
                                    @click="fermerModalRolesUtilisateur"
                                >
                                    Annuler
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-bold text-white shadow-sm transition-colors hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
                                    :disabled="rolesUtilisateurLoading || rolesUtilisateurSaving"
                                    @click="sauvegarderRolesUtilisateur"
                                >
                                    <Loader2 v-if="rolesUtilisateurSaving" class="h-4 w-4 animate-spin" />
                                    <Save v-else class="h-4 w-4" />
                                    {{ rolesUtilisateurSaving ? 'Enregistrement…' : 'Enregistrer' }}
                                </button>
                            </div>
                        </footer>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Modal de confirmation -->
        <Teleport to="body">
            <Transition name="modal">
                <div
                    v-if="confirmation.show"
                    class="fixed inset-0 z-[10001] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
                    role="alertdialog"
                    aria-modal="true"
                    @click.self="resoudreConfirmation(false)"
                >
                    <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-black/5">
                        <div class="p-5 sm:p-6">
                            <div class="flex items-start gap-3">
                                <div
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl ring-1"
                                    :class="confirmationTheme.iconClass"
                                >
                                    <component :is="confirmationTheme.icon" class="h-5 w-5" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-base leading-snug font-bold text-gray-900 sm:text-lg">{{ confirmation.title }}</h3>
                                    <p class="mt-1 text-sm whitespace-pre-line text-gray-500">{{ confirmation.message }}</p>
                                </div>
                                <button
                                    type="button"
                                    class="-mt-1 -mr-1 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-700"
                                    aria-label="Fermer"
                                    @click="resoudreConfirmation(false)"
                                >
                                    <X class="h-5 w-5" />
                                </button>
                            </div>

                            <div
                                v-if="confirmation.details?.length"
                                class="mt-4 max-h-40 overflow-y-auto rounded-xl border border-gray-200 bg-slate-50 px-3 py-2"
                            >
                                <p v-for="(detail, index) in confirmation.details" :key="index" class="py-0.5 text-xs text-gray-600">
                                    {{ detail }}
                                </p>
                            </div>

                            <div
                                v-if="confirmation.hint"
                                class="mt-3 flex items-start gap-2 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800 ring-1 ring-amber-200"
                            >
                                <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
                                <span>{{ confirmation.hint }}</span>
                            </div>
                        </div>

                        <footer class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50 px-5 py-3.5">
                            <button
                                type="button"
                                class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition-colors hover:bg-gray-50"
                                @click="resoudreConfirmation(false)"
                            >
                                {{ confirmation.cancelLabel || 'Annuler' }}
                            </button>
                            <button
                                type="button"
                                class="inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-bold text-white shadow-sm transition-colors"
                                :class="confirmationTheme.buttonClass"
                                @click="resoudreConfirmation(true)"
                            >
                                <Trash2 v-if="confirmation.type === 'danger'" class="h-4 w-4" />
                                <CheckCircle2 v-else class="h-4 w-4" />
                                {{ confirmation.confirmLabel || 'Confirmer' }}
                            </button>
                        </footer>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Notifications -->
        <Teleport to="body">
            <Transition name="toast">
                <div v-if="notification.show" class="fixed top-4 right-4 z-[10002] w-[min(24rem,calc(100vw-2rem))]" role="status" aria-live="polite">
                    <div class="overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-black/5">
                        <div class="flex items-start gap-3 p-4">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl" :class="notificationTheme.iconClass">
                                <component :is="notificationTheme.icon" class="h-5 w-5" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-gray-900">{{ notificationTheme.title }}</p>
                                <p class="mt-0.5 text-sm whitespace-pre-line text-gray-600">{{ notification.message }}</p>
                            </div>
                            <button
                                type="button"
                                class="-mt-1 -mr-1 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-700"
                                aria-label="Fermer la notification"
                                @click="fermerNotification"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>
                        <div class="h-1 bg-gray-100">
                            <div
                                class="h-full bg-current transition-[width] duration-100 ease-linear"
                                :class="notificationTheme.barClass"
                                :style="{ width: `${notification.progress}%` }"
                            ></div>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { routeIdentifier } from '@/utils/uuidForeignKeys';
import {
    AlertTriangle,
    BarChart3,
    Building2,
    Check,
    CheckCheck,
    CheckCircle2,
    ChevronDown,
    Eye,
    Info,
    KeyRound,
    Loader2,
    RefreshCw,
    Save,
    ScrollText,
    Search,
    Settings2,
    ShieldCheck,
    Trash2,
    UserCog,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';

const tabs = [
    { key: 'roles', label: 'Rôles', icon: Users },
    { key: 'permissions', label: 'Permissions', icon: KeyRound },
    { key: 'users', label: 'Utilisateurs', icon: UserCog },
    { key: 'logs', label: 'Logs', icon: ScrollText },
    { key: 'options', label: 'Options', icon: Settings2 },
];

// Données réactives
const ongletActif = ref('roles');
const roles = ref([]);
const permissions = ref([]);
const users = ref([]);
const logs = ref([]);
const stats = ref({});

// Présence en ligne
const presenceRoles = ref<any[]>([]);
const presenceSelection = ref<string[]>([]);
const presenceInitial = ref<string[]>([]);
const presenceLoading = ref(false);
const presenceLoaded = ref(false);
const presenceSaving = ref(false);
const presenceError = ref('');
const presenceSuccess = ref('');
const presenceSociete = ref('');
const presenceCanRetry = ref(true);

// Chargement paresseux par onglet
const rolesCharges = ref(false);
const permissionsChargees = ref(false);
const permissionsLoading = ref(false);
const utilisateursCharges = ref(false);
const statsChargees = ref(false);

// Modales
const showModalRole = ref(false);
const showModalPermissions = ref(false);
const roleEdite = ref(null);
const roleSelectionne = ref(null);

// Rôles d'un utilisateur
const showModalRolesUser = ref(false);
const utilisateurRolesCible = ref(null);
const rolesUtilisateur = ref([]);
const rolesSelectionnesUtilisateur = ref([]);
const rolesUtilisateurLoading = ref(false);
const rolesUtilisateurSaving = ref(false);

// Confirmation
const confirmation = reactive({
    show: false,
    type: 'warning',
    title: '',
    message: '',
    details: [],
    hint: '',
    confirmLabel: 'Confirmer',
    cancelLabel: 'Annuler',
});

const confirmationThemes = {
    danger: {
        icon: Trash2,
        iconClass: 'bg-rose-100 text-rose-600 ring-rose-200',
        buttonClass: 'bg-rose-600 hover:bg-rose-700',
    },
    warning: {
        icon: AlertTriangle,
        iconClass: 'bg-amber-100 text-amber-600 ring-amber-200',
        buttonClass: 'bg-amber-600 hover:bg-amber-700',
    },
    info: {
        icon: Info,
        iconClass: 'bg-indigo-100 text-indigo-600 ring-indigo-200',
        buttonClass: 'bg-indigo-600 hover:bg-indigo-700',
    },
};

const confirmationTheme = computed(() => confirmationThemes[confirmation.type] || confirmationThemes.warning);
let resolveConfirmation = null;

const demanderConfirmation = (options) => {
    if (resolveConfirmation) {
        resolveConfirmation(false);
    }

    Object.assign(confirmation, {
        show: true,
        type: options.type || 'warning',
        title: options.title || 'Confirmer cette action ?',
        message: options.message || '',
        details: options.details || [],
        hint: options.hint || '',
        confirmLabel: options.confirmLabel || 'Confirmer',
        cancelLabel: options.cancelLabel || 'Annuler',
    });

    return new Promise((resolve) => {
        resolveConfirmation = resolve;
    });
};

const resoudreConfirmation = (resultat) => {
    confirmation.show = false;

    if (resolveConfirmation) {
        resolveConfirmation(resultat);
        resolveConfirmation = null;
    }
};

// Notifications
const notification = reactive({
    show: false,
    type: 'success',
    message: '',
    progress: 100,
});

const notificationThemes = {
    success: {
        icon: CheckCircle2,
        iconClass: 'bg-emerald-100 text-emerald-600',
        barClass: 'bg-emerald-500',
        title: 'Succès',
    },
    error: {
        icon: AlertTriangle,
        iconClass: 'bg-rose-100 text-rose-600',
        barClass: 'bg-rose-500',
        title: 'Erreur',
    },
    warning: {
        icon: AlertTriangle,
        iconClass: 'bg-amber-100 text-amber-600',
        barClass: 'bg-amber-500',
        title: 'Attention',
    },
    info: {
        icon: Info,
        iconClass: 'bg-indigo-100 text-indigo-600',
        barClass: 'bg-indigo-500',
        title: 'Information',
    },
};

const notificationTheme = computed(() => notificationThemes[notification.type] || notificationThemes.info);
let notificationTimer = null;
let notificationProgressTimer = null;

const fermerNotification = () => {
    notification.show = false;
    clearTimeout(notificationTimer);
    clearInterval(notificationProgressTimer);
};

const notifier = (message, type = 'success') => {
    fermerNotification();
    notification.type = type;
    notification.message = message;
    notification.progress = 100;
    notification.show = true;

    const duree = 4500;
    const debut = Date.now();

    notificationProgressTimer = setInterval(() => {
        notification.progress = Math.max(0, 100 - ((Date.now() - debut) / duree) * 100);
    }, 100);
    notificationTimer = setTimeout(fermerNotification, duree);
};

// Formulaires
const formRole = ref({
    name: '',
    display_name: '',
    description: '',
    parent_id: '',
    parent_uuid: '',
    level: 0,
});

const permissionsSelectionnees = ref([]);
const recherchePermission = ref('');
const permissionsSaving = ref(false);

// Filtres
const filtresLogs = ref({
    action: '',
    date_from: '',
    date_to: '',
    user_id: '',
    resource: '',
});

// Listes pour les filtres des logs (remplies au chargement des logs)
const availableUsersLogs = ref([]);
const availableResourcesLogs = ref([]);

// Filtres pour les utilisateurs
const rechercheUtilisateur = ref('');
const filtreRoleUtilisateur = ref('');
const filtreTypeUtilisateur = ref('');
const filtreAvecRoles = ref('');
const suppressionEnCours = ref(false);
const creationEnCours = ref(false);

function collectPermissions(source: unknown): any[] {
    const resultat: any[] = [];

    if (Array.isArray(source)) {
        source.forEach((item) => {
            if (item) {
                resultat.push(item);
            }
        });
    } else if (source && typeof source === 'object') {
        Object.values(source as Record<string, unknown>).forEach((value) => {
            resultat.push(...collectPermissions(value));
        });
    }

    return resultat;
}

function uniquePermissions(list: any[]): any[] {
    const vus = new Set();
    return list.filter((permission) => {
        const identifiant = permission?.id ?? permission?.name;
        if (!identifiant || vus.has(identifiant)) {
            return false;
        }

        vus.add(identifiant);
        return true;
    });
}

function formatLabel(value: string): string {
    return value
        .replace(/^_+/, '')
        .replace(/[._]/g, ' ')
        .replace(/\b\w/g, (char) => char.toUpperCase());
}

const permissionsGroupes = computed(() => {
    return permissions.value || {};
});

const permissionsStructurees = computed(() => {
    const modules = permissionsGroupes.value || {};

    // Utiliser un Map pour éviter les doublons basés sur le moduleKey
    const categoriesMap = new Map<
        string,
        {
            name: string;
            permissions: any[];
            subcategories: Array<{ name: string; permissions: any[]; count: number }>;
            count: number;
        }
    >();

    Object.entries(modules).forEach(([moduleKey, moduleValue]) => {
        let directPermissions: any[] = [];
        const subcategories: Array<{ name: string; permissions: any[]; count: number }> = [];

        if (Array.isArray(moduleValue)) {
            // C'est un tableau de permissions directes
            directPermissions = uniquePermissions(moduleValue);
        } else if (moduleValue && typeof moduleValue === 'object') {
            // C'est un objet, peut contenir '__direct__' (permissions directes) et des sous-catégories
            Object.entries(moduleValue as Record<string, unknown>).forEach(([resourceKey, resourceValue]) => {
                if (resourceKey === '__direct__' && Array.isArray(resourceValue)) {
                    // Permissions directes
                    const permissionsRessource = uniquePermissions(resourceValue);
                    directPermissions = directPermissions.concat(permissionsRessource);
                } else if (resourceKey !== '__direct__') {
                    // C'est une sous-catégorie
                    const permissionsRessource = uniquePermissions(collectPermissions(resourceValue));

                    if (!permissionsRessource.length) {
                        return;
                    }

                    const etiquette = formatLabel(resourceKey);
                    subcategories.push({
                        name: etiquette,
                        permissions: permissionsRessource,
                        count: permissionsRessource.length,
                    });
                }
            });
        }

        // Utiliser le nom de catégorie depuis les métadonnées si disponible
        let categoryName = formatLabel(moduleKey);
        if (directPermissions.length > 0) {
            const firstPermission = directPermissions[0];
            if (firstPermission.metadata?.category) {
                categoryName = firstPermission.metadata.category;
            }
        } else if (subcategories.length > 0 && subcategories[0].permissions.length > 0) {
            const firstPermission = subcategories[0].permissions[0];
            if (firstPermission.metadata?.category) {
                categoryName = firstPermission.metadata.category;
            }
        }

        const total = directPermissions.length + subcategories.reduce((acc, categorie) => acc + categorie.count, 0);

        // Utiliser moduleKey comme clé unique pour éviter les doublons
        // Si une catégorie avec le même moduleKey existe déjà, fusionner les permissions
        if (categoriesMap.has(moduleKey)) {
            const existing = categoriesMap.get(moduleKey)!;
            // Fusionner les permissions directes
            const mergedDirect = uniquePermissions([...existing.permissions, ...directPermissions]);
            // Fusionner les sous-catégories
            const mergedSubcategories = new Map<string, { name: string; permissions: any[]; count: number }>();

            existing.subcategories.forEach((sub) => {
                mergedSubcategories.set(sub.name, sub);
            });

            subcategories.forEach((sub) => {
                if (mergedSubcategories.has(sub.name)) {
                    const existingSub = mergedSubcategories.get(sub.name)!;
                    const mergedPermissions = uniquePermissions([...existingSub.permissions, ...sub.permissions]);
                    mergedSubcategories.set(sub.name, {
                        name: sub.name,
                        permissions: mergedPermissions,
                        count: mergedPermissions.length,
                    });
                } else {
                    mergedSubcategories.set(sub.name, sub);
                }
            });

            categoriesMap.set(moduleKey, {
                name: categoryName,
                permissions: mergedDirect,
                subcategories: Array.from(mergedSubcategories.values()),
                count: mergedDirect.length + Array.from(mergedSubcategories.values()).reduce((sum, sub) => sum + sub.count, 0),
            });
        } else {
            categoriesMap.set(moduleKey, {
                name: categoryName,
                permissions: directPermissions,
                subcategories,
                count: total,
            });
        }
    });

    // Retourner un tableau filtré (seulement les catégories avec des permissions)
    return Array.from(categoriesMap.values()).filter((categorie) => categorie.count > 0);
});

const totalPermissionsDisponibles = computed(() => permissionsStructurees.value.reduce((total, categorie) => total + categorie.count, 0));

const permissionsSelectionneesSet = computed(() => new Set(permissionsSelectionnees.value));

const compteursCategories = computed(() => {
    const selection = permissionsSelectionneesSet.value;
    const compteurs = new Map<string, number>();

    permissionsStructurees.value.forEach((categorie) => {
        let total = categorie.permissions.reduce((sum, permission) => sum + (selection.has(routeIdentifier(permission)) ? 1 : 0), 0);

        categorie.subcategories.forEach((sousCategorie) => {
            total += sousCategorie.permissions.reduce((sum, permission) => sum + (selection.has(routeIdentifier(permission)) ? 1 : 0), 0);
        });

        compteurs.set(categorie.name, total);
    });

    return compteurs;
});

const pourcentagePermissions = computed(() => {
    const total = totalPermissionsDisponibles.value;

    return total > 0 ? Math.round((permissionsSelectionnees.value.length / total) * 100) : 0;
});

const permissionsStructureesFiltrees = computed(() => {
    const terme = recherchePermission.value.trim().toLowerCase();

    if (!terme) {
        return permissionsStructurees.value;
    }

    const correspond = (permission: any): boolean =>
        [permission.display_name, permission.name, permission.action].some((valeur) =>
            String(valeur ?? '')
                .toLowerCase()
                .includes(terme),
        );

    return permissionsStructurees.value
        .map((categorie) => {
            const directes = categorie.permissions.filter(correspond);
            const sousCategories = categorie.subcategories
                .map((sousCategorie) => ({
                    ...sousCategorie,
                    permissions: sousCategorie.permissions.filter(correspond),
                }))
                .filter((sousCategorie) => sousCategorie.permissions.length > 0);

            return { ...categorie, permissions: directes, subcategories: sousCategories };
        })
        .filter((categorie) => categorie.permissions.length > 0 || categorie.subcategories.length > 0);
});

// Filtrage intelligent des utilisateurs
const utilisateursFiltres = computed(() => {
    let resultat = [...users.value];

    // Filtre par recherche textuelle (nom, email, rôles)
    if (rechercheUtilisateur.value.trim()) {
        const recherche = rechercheUtilisateur.value.toLowerCase().trim();
        resultat = resultat.filter((user) => {
            // Recherche dans le nom
            const nomMatch = user.name?.toLowerCase().includes(recherche);

            // Recherche dans l'email
            const emailMatch = user.email?.toLowerCase().includes(recherche);

            // Recherche dans les rôles
            const rolesMatch = user.roles?.some((role) => {
                const displayName = role.display_name?.toLowerCase() || '';
                const name = role.name?.toLowerCase() || '';
                return displayName.includes(recherche) || name.includes(recherche);
            });

            // Recherche dans le type d'utilisateur
            const typeLabels: Record<string, string> = {
                admin: '👑 Administrateur',
                commercial: '👨‍💼 Commercial',
                vendeur: '👤 Vendeur',
                caissier: '💰 Caissier',
                magasinier: '📦 Magasinier',
            };
            const typeLabel = typeLabels[user.authenticatable_type || ''] || '';
            const typeMatch = typeLabel.toLowerCase().includes(recherche);

            return nomMatch || emailMatch || rolesMatch || typeMatch;
        });
    }

    // Filtre par rôle
    if (filtreRoleUtilisateur.value) {
        const roleId = parseInt(filtreRoleUtilisateur.value);
        resultat = resultat.filter((user) => {
            return user.roles?.some((role) => role.id === roleId);
        });
    }

    // Filtre par type d'utilisateur
    if (filtreTypeUtilisateur.value) {
        if (filtreTypeUtilisateur.value === 'null') {
            resultat = resultat.filter((user) => !user.authenticatable_type);
        } else {
            resultat = resultat.filter((user) => {
                return user.authenticatable_type === filtreTypeUtilisateur.value;
            });
        }
    }

    // Filtre avec/sans rôles
    if (filtreAvecRoles.value === 'avec') {
        resultat = resultat.filter((user) => {
            return user.roles && user.roles.length > 0;
        });
    } else if (filtreAvecRoles.value === 'sans') {
        resultat = resultat.filter((user) => {
            return !user.roles || user.roles.length === 0;
        });
    }

    return resultat;
});

// Suggestions intelligentes basées sur la recherche
const suggestionsRecherche = computed(() => {
    if (!rechercheUtilisateur.value || rechercheUtilisateur.value.length < 2) {
        return [];
    }

    const recherche = rechercheUtilisateur.value.toLowerCase();
    const suggestions = new Set();

    // Suggestions basées sur les noms d'utilisateurs
    users.value.forEach((user) => {
        if (user.name?.toLowerCase().includes(recherche)) {
            suggestions.add(user.name);
        }
        if (user.email?.toLowerCase().includes(recherche)) {
            suggestions.add(user.email);
        }
    });

    // Suggestions basées sur les rôles
    roles.value.forEach((role) => {
        const displayName = role.display_name?.toLowerCase() || '';
        const name = role.name?.toLowerCase() || '';
        if (displayName.includes(recherche)) {
            suggestions.add(role.display_name);
        }
        if (name.includes(recherche)) {
            suggestions.add(role.name);
        }
    });

    // Suggestions basées sur les types
    const typeLabels: Record<string, string> = {
        admin: '👑 Administrateur',
        commercial: '👨‍💼 Commercial',
        vendeur: '👤 Vendeur',
        caissier: '💰 Caissier',
        magasinier: '📦 Magasinier',
    };
    Object.entries(typeLabels).forEach(([, label]) => {
        if (label.toLowerCase().includes(recherche)) {
            suggestions.add(label);
        }
    });

    return Array.from(suggestions).slice(0, 5); // Limiter à 5 suggestions
});

// Fonction pour réinitialiser les filtres
const reinitialiserFiltresUtilisateurs = () => {
    rechercheUtilisateur.value = '';
    filtreRoleUtilisateur.value = '';
    filtreTypeUtilisateur.value = '';
    filtreAvecRoles.value = '';
};

// Compter les utilisateurs orphelins
const nombreUtilisateursOrphelins = computed(() => {
    const count = users.value.filter((user: any) => user.is_orphan === true).length;
    // Debug temporaire
    if (count > 0) {
    }
    return count;
});

// Supprimer les utilisateurs orphelins
const supprimerUtilisateursOrphelins = async () => {
    const nombreOrphelins = nombreUtilisateursOrphelins.value;

    if (nombreOrphelins === 0) {
        notifier('Aucun utilisateur orphelin à supprimer.', 'info');
        return;
    }

    const confirme = await demanderConfirmation({
        type: 'danger',
        title: 'Supprimer les utilisateurs orphelins ?',
        message: `${nombreOrphelins} utilisateur(s) orphelin(s) vont être supprimés définitivement.`,
        hint: 'Cette action est irréversible : les comptes, leurs rôles et leurs permissions seront supprimés.',
        confirmLabel: 'Supprimer définitivement',
    });

    if (!confirme) {
        return;
    }

    suppressionEnCours.value = true;

    try {
        const response = await axiosInstance.delete('/api/security/users/cleanup-orphaned');

        if (response.data.success) {
            await chargerDonnees();
            notifier(response.data.message || 'Utilisateurs orphelins supprimés avec succès.', 'success');
        } else {
            notifier(response.data.message || 'Erreur lors de la suppression.', 'error');
        }
    } catch (error) {
        console.error('Erreur lors de la suppression des utilisateurs orphelins:', error);
        notifier(error.response?.data?.message || error.message || 'Erreur lors de la suppression.', 'error');
    } finally {
        suppressionEnCours.value = false;
    }
};

// Créer les comptes utilisateurs manquants
const creerComptesManquants = async () => {
    const confirme = await demanderConfirmation({
        type: 'info',
        title: 'Créer les comptes manquants ?',
        message:
            'Les comptes utilisateurs seront créés automatiquement pour les commerciaux, vendeurs, caissiers et magasiniers qui n’en ont pas encore.',
        confirmLabel: 'Créer les comptes',
    });

    if (!confirme) {
        return;
    }

    creationEnCours.value = true;

    try {
        const response = await axiosInstance.post('/create-missing-accounts');

        if (response.data.success) {
            await chargerDonnees();
            notifier(response.data.message || 'Comptes créés avec succès.', 'success');
        } else {
            notifier(response.data.message || 'Erreur lors de la création des comptes.', 'error');
        }
    } catch (error: any) {
        console.error('Erreur lors de la création des comptes manquants:', error);
        notifier(error.response?.data?.message || error.message || 'Erreur lors de la création des comptes.', 'error');
    } finally {
        creationEnCours.value = false;
    }
};

// Fonctions de nettoyage et suppression supprimées - la suppression se fait maintenant dans les interfaces de gestion respectives

const categoriesOuvertes = ref<Record<string, boolean>>({});

watch(
    permissionsStructurees,
    (categories) => {
        const nouvelEtat: Record<string, boolean> = {};
        categories.forEach((categorie) => {
            nouvelEtat[categorie.name] = categoriesOuvertes.value[categorie.name] ?? true;
        });
        categoriesOuvertes.value = nouvelEtat;
    },
    { immediate: true },
);

const toggleCategorie = (name: string) => {
    categoriesOuvertes.value = {
        ...categoriesOuvertes.value,
        [name]: !categoriesOuvertes.value[name],
    };
};

const estCategorieOuverte = (name: string): boolean => {
    return categoriesOuvertes.value[name] ?? false;
};

const categorieEstVisible = (nom: string): boolean => {
    return recherchePermission.value.trim().length > 0 || estCategorieOuverte(nom);
};

// Méthodes
const chargerRoles = async (force = false) => {
    if (rolesCharges.value && !force) {
        return;
    }

    rolesCharges.value = true;

    try {
        const { data } = await axiosInstance.get('/api/security/roles');
        roles.value = Array.isArray(data) ? data : [];
    } catch (error) {
        rolesCharges.value = false;
        console.error('Erreur lors du chargement des rôles:', error);
        throw error;
    }
};

const chargerPermissions = async (force = false) => {
    if (permissionsChargees.value && !force) {
        return;
    }

    permissionsChargees.value = true;
    permissionsLoading.value = true;

    try {
        const { data } = await axiosInstance.get('/api/security/permissions');
        permissions.value = data || {};
    } catch (error) {
        permissionsChargees.value = false;
        console.error('Erreur lors du chargement des permissions:', error);
        throw error;
    } finally {
        permissionsLoading.value = false;
    }
};

const chargerUtilisateurs = async (force = false) => {
    if (utilisateursCharges.value && !force) {
        return;
    }

    utilisateursCharges.value = true;

    try {
        const { data } = await axiosInstance.get('/api/security/users');
        users.value = Array.isArray(data) ? data : [];
    } catch (error) {
        utilisateursCharges.value = false;
        console.error('Erreur lors du chargement des utilisateurs:', error);
        throw error;
    }
};

const chargerStats = async (force = false) => {
    if (statsChargees.value && !force) {
        return;
    }

    statsChargees.value = true;

    try {
        const { data } = await axiosInstance.get('/api/security/stats');
        stats.value = data || {};
    } catch (error) {
        statsChargees.value = false;
        console.error('Erreur lors du chargement des statistiques:', error);
    }
};

const chargerDonnees = async () => {
    try {
        await Promise.all([
            chargerRoles(true),
            chargerStats(true),
            permissionsChargees.value ? chargerPermissions(true) : Promise.resolve(),
            utilisateursCharges.value ? chargerUtilisateurs(true) : Promise.resolve(),
        ]);
    } catch {
        notifier('Erreur lors du chargement des données.', 'error');
    }
};

const chargerPresence = async (force = false) => {
    if (presenceLoading.value || (presenceLoaded.value && !force)) {
        return;
    }

    presenceLoading.value = true;
    presenceError.value = '';
    presenceSuccess.value = '';
    presenceCanRetry.value = true;

    try {
        const { data } = await axiosInstance.get('/api/online-users/roles');
        presenceRoles.value = Array.isArray(data.roles) ? data.roles : [];
        const rolesDisponibles = new Set(presenceRoles.value.map((role: any) => role.name));
        presenceSelection.value = Array.isArray(data.selected)
            ? data.selected.filter((name: string) => name !== 'super_admin' && rolesDisponibles.has(name))
            : [];
        presenceInitial.value = [...presenceSelection.value];
        presenceSociete.value = data.societe?.nom || '';
        presenceLoaded.value = true;
    } catch (error: any) {
        if (error.response?.status === 403) {
            presenceError.value = 'Ce réglage est réservé aux super administrateurs.';
            presenceCanRetry.value = false;
            presenceLoaded.value = true;
        } else {
            presenceError.value = 'Impossible de charger les rôles.';
        }
    } finally {
        presenceLoading.value = false;
    }
};

const presenceRolesSelectables = computed(() => presenceRoles.value.filter((role: any) => role.name !== 'super_admin'));

const tousPresenceRolesSelectionnes = computed(
    () =>
        presenceRolesSelectables.value.length > 0 && presenceRolesSelectables.value.every((role: any) => presenceSelection.value.includes(role.name)),
);

const presenceDirty = computed(() => {
    const actuel = [...presenceSelection.value].sort().join('|');
    const initial = [...presenceInitial.value].sort().join('|');

    return actuel !== initial;
});

const toggleTousPresenceRoles = () => {
    presenceSelection.value = tousPresenceRolesSelectionnes.value ? [] : presenceRolesSelectables.value.map((role: any) => role.name);
};

const sauvegarderPresence = async () => {
    if (presenceSaving.value || !presenceDirty.value) {
        return;
    }

    presenceSaving.value = true;
    presenceError.value = '';
    presenceSuccess.value = '';

    try {
        const { data } = await axiosInstance.put('/api/online-users/roles', { roles: presenceSelection.value });
        const selection = Array.isArray(data.selected) ? data.selected : presenceSelection.value;
        presenceSelection.value = selection;
        presenceInitial.value = [...selection];
        presenceSuccess.value = 'Réglage enregistré.';
        setTimeout(() => {
            presenceSuccess.value = '';
        }, 3000);
    } catch (error: any) {
        presenceError.value = error.response?.data?.message || 'Erreur lors de l’enregistrement.';
    } finally {
        presenceSaving.value = false;
    }
};

const chargerLogs = async () => {
    try {
        const params = { ...filtresLogs.value };
        if (!params.user_id) delete params.user_id;
        if (!params.resource) delete params.resource;
        const response = await axiosInstance.get('/api/security/activity-logs', {
            params,
        });

        // Le contrôleur retourne { success: true, data: [...], filters: {...} }
        if (response.data.success) {
            logs.value = response.data.data || [];
            const filters = response.data.filters || {};
            availableUsersLogs.value = filters.available_users || [];
            availableResourcesLogs.value = filters.available_resources || [];
        } else {
            logs.value = response.data || [];
        }
    } catch (error) {
        console.error('Erreur lors du chargement des logs:', error);
        logs.value = [];
    }
};

/**
 * Affiche la description du log avec l'identifiant de l'entité concernée :
 * - Client : nom du client
 * - Facture : code facture
 * - Livraison : numéro livraison
 * - Bon de commande, proforma, créance, etc. : code / numéro correspondant
 * Utilise entity_identifier envoyé par l'API, sinon extrait depuis properties.
 */
function descriptionAvecNumeroDocument(log) {
    const desc = log.description || 'N/A';
    // Priorité : identifiant entité fourni par l'API (nom client, code facture, n° livraison, etc.)
    if (log.entity_identifier && String(log.entity_identifier).trim()) {
        return `${desc} — ${log.entity_identifier}`;
    }
    // Sinon : extraire depuis properties (code_facture, code_bon_commande, nom, etc.)
    const props = log.properties;
    if (!props || typeof props !== 'object') {
        return desc;
    }
    const codeKeys = [
        'code_facture',
        'code_bon_commande',
        'code_creance',
        'code_proforma',
        'code_livraison',
        'numero_bordereau',
        'code_document',
        'nom',
        'name',
        'code',
        'numero',
        'number',
        'ref',
        'reference',
        'libelle',
    ];
    const numeros: string[] = [];
    for (const key of codeKeys) {
        const val = props[key];
        if (val != null && val !== '' && !numeros.includes(String(val))) {
            numeros.push(String(val));
        }
    }
    if (numeros.length === 0) {
        return desc;
    }
    return `${desc} — ${numeros.join(', ')}`;
}

const ouvrirModalRole = () => {
    roleEdite.value = null;
    formRole.value = {
        name: '',
        display_name: '',
        description: '',
        parent_id: '',
        level: 0,
    };
    showModalRole.value = true;
};

const editerRole = async (role) => {
    // Avertissement pour l'édition des rôles système
    if (role.is_system) {
        const confirme = await demanderConfirmation({
            type: 'warning',
            title: 'Modifier un rôle système ?',
            message: `Le rôle « ${role.display_name || role.name} » est un rôle système.`,
            hint: 'Toute modification peut affecter le fonctionnement de l’application.',
            confirmLabel: 'Modifier quand même',
        });

        if (!confirme) {
            return;
        }
    }

    roleEdite.value = role;
    formRole.value = {
        name: role.name,
        display_name: role.display_name,
        description: role.description || '',
        parent_id: role.parent_id || '',
        parent_uuid: role.parent_uuid || '',
        level: role.level,
    };
    showModalRole.value = true;
};

const fermerModalRole = () => {
    showModalRole.value = false;
    roleEdite.value = null;
};

const sauvegarderRole = async () => {
    try {
        if (roleEdite.value) {
            await axiosInstance.put(`/api/security/roles/${routeIdentifier(roleEdite.value)}`, formRole.value);
        } else {
            await axiosInstance.post('/api/security/roles', formRole.value);
        }

        fermerModalRole();
        await chargerDonnees();
        notifier('Rôle sauvegardé avec succès.', 'success');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        notifier(error.response?.data?.message || 'Erreur lors de la sauvegarde du rôle.', 'error');
    }
};

const supprimerRole = async (role) => {
    const nomRole = role.display_name || role.name;

    const confirme = await demanderConfirmation({
        type: role.is_system ? 'danger' : 'warning',
        title: role.is_system ? 'Supprimer un rôle système ?' : 'Supprimer ce rôle ?',
        message: role.is_system ? `Le rôle « ${nomRole} » est un rôle système.` : `Le rôle « ${nomRole} » sera supprimé définitivement.`,
        hint: role.is_system ? 'La suppression de ce rôle peut affecter le fonctionnement de l’application.' : '',
        confirmLabel: 'Supprimer',
    });

    if (!confirme) {
        return;
    }

    try {
        await axiosInstance.delete(`/api/security/roles/${routeIdentifier(role)}`);
        await chargerDonnees();
        notifier('Rôle supprimé avec succès.', 'success');
    } catch (error) {
        console.error('Erreur lors de la suppression:', error);

        const response = error.response?.data;
        if (error.response?.status !== 403 || !response?.can_force_delete) {
            notifier(response?.message || 'Erreur lors de la suppression du rôle.', 'error');
            return;
        }

        const users = response.users || [];
        const listeUtilisateurs = users.map((user) => `${user.name} (${user.email})`);

        const confirmeDetachement = await demanderConfirmation({
            type: 'danger',
            title: 'Suppression bloquée',
            message: `${users.length} utilisateur(s) possèdent encore le rôle « ${nomRole} ».`,
            details: listeUtilisateurs,
            hint: 'Vous pouvez retirer manuellement le rôle ou le détacher automatiquement avant la suppression.',
            confirmLabel: 'Détacher et supprimer',
        });

        if (!confirmeDetachement) {
            return;
        }

        const dernierConfirme = await demanderConfirmation({
            type: 'danger',
            title: 'Dernière confirmation',
            message: `Les utilisateurs listés seront immédiatement détachés du rôle « ${nomRole} », puis le rôle sera supprimé.`,
            hint: 'Cette action est irréversible.',
            confirmLabel: 'Confirmer la suppression',
        });

        if (!dernierConfirme) {
            return;
        }

        try {
            await axiosInstance.delete(`/api/security/roles/${routeIdentifier(role)}`, {
                data: { force: true },
            });
            await chargerDonnees();
            notifier('Rôle supprimé et utilisateurs détachés avec succès.', 'success');
        } catch (forceError) {
            console.error('Erreur lors de la suppression forcée:', forceError);
            notifier(forceError.response?.data?.message || 'Erreur lors de la suppression forcée du rôle.', 'error');
        }
    }
};

const gererPermissions = async (role) => {
    try {
        await chargerPermissions();
    } catch {
        notifier('Impossible de charger les permissions.', 'error');
        return;
    }

    roleSelectionne.value = role;
    recherchePermission.value = '';
    permissionsSelectionnees.value = role.permissions?.map((p) => p.id) || [];
    showModalPermissions.value = true;
};

const fermerModalPermissions = () => {
    showModalPermissions.value = false;
    roleSelectionne.value = null;
    permissionsSelectionnees.value = [];
    recherchePermission.value = '';
};

const anyOverlayOpen = computed(() => showModalRole.value || showModalPermissions.value || showModalRolesUser.value || confirmation.show);

const fermerAvecEchap = (event: KeyboardEvent) => {
    if (event.key !== 'Escape') {
        return;
    }

    if (confirmation.show) {
        resoudreConfirmation(false);
    } else if (showModalRolesUser.value) {
        fermerModalRolesUtilisateur();
    } else if (showModalPermissions.value) {
        fermerModalPermissions();
    } else if (showModalRole.value) {
        fermerModalRole();
    }
};

watch(anyOverlayOpen, (ouvert) => {
    if (typeof document !== 'undefined') {
        document.body.style.overflow = ouvert ? 'hidden' : '';
    }
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', fermerAvecEchap);
    document.body.style.overflow = '';
    fermerNotification();
});

// Fonction pour tout cocher
const toutCocher = () => {
    const ids = new Set(permissionsSelectionnees.value);

    permissionsStructurees.value.forEach((categorie) => {
        categorie.permissions.forEach((permission) => ids.add(routeIdentifier(permission)));
        categorie.subcategories.forEach((sousCategorie) => {
            sousCategorie.permissions.forEach((permission) => ids.add(routeIdentifier(permission)));
        });
    });

    permissionsSelectionnees.value = Array.from(ids);
};

// Fonction pour tout décocher
const toutDecocher = () => {
    permissionsSelectionnees.value = [];
};

// Fonction pour cocher toute une catégorie principale
const cocherCategorieComplete = (mainCategory) => {
    const categorie = permissionsStructurees.value.find((cat) => cat.name === mainCategory);
    if (!categorie) {
        return;
    }

    const ids = new Set(permissionsSelectionnees.value);
    categorie.permissions.forEach((permission) => ids.add(routeIdentifier(permission)));
    categorie.subcategories.forEach((sousCategorie) => {
        sousCategorie.permissions.forEach((permission) => ids.add(routeIdentifier(permission)));
    });

    permissionsSelectionnees.value = Array.from(ids);
};

// Fonction pour décocher toute une catégorie principale
const decocherCategorieComplete = (mainCategory) => {
    const categorie = permissionsStructurees.value.find((cat) => cat.name === mainCategory);
    if (!categorie) {
        return;
    }

    const idsASupprimer = [
        ...categorie.permissions.map((permission) => routeIdentifier(permission)),
        ...categorie.subcategories.flatMap((sousCategorie) => sousCategorie.permissions.map((permission) => routeIdentifier(permission))),
    ];

    permissionsSelectionnees.value = permissionsSelectionnees.value.filter((id) => !idsASupprimer.includes(id));
};

// Fonction pour cocher une sous-catégorie
const cocherSousCategorie = (mainCategory, subCategory) => {
    const categorie = permissionsStructurees.value.find((cat) => cat.name === mainCategory);
    if (!categorie) {
        return;
    }

    const sousCategorie = categorie.subcategories.find((sub) => sub.name === subCategory);
    if (!sousCategorie) {
        return;
    }

    const ids = new Set(permissionsSelectionnees.value);
    sousCategorie.permissions.forEach((permission) => ids.add(routeIdentifier(permission)));
    permissionsSelectionnees.value = Array.from(ids);
};

// Fonction pour décocher une sous-catégorie
const decocherSousCategorie = (mainCategory, subCategory) => {
    const categorie = permissionsStructurees.value.find((cat) => cat.name === mainCategory);
    if (!categorie) {
        return;
    }

    const sousCategorie = categorie.subcategories.find((sub) => sub.name === subCategory);
    if (!sousCategorie) {
        return;
    }

    const idsASupprimer = sousCategorie.permissions.map((permission) => routeIdentifier(permission));
    permissionsSelectionnees.value = permissionsSelectionnees.value.filter((id) => !idsASupprimer.includes(id));
};

// Fonction pour compter le nombre de permissions cochées dans une catégorie
const getNombrePermissionsCochees = (categorie) => {
    return compteursCategories.value.get(categorie.name) ?? 0;
};

const sauvegarderPermissions = async () => {
    if (permissionsSaving.value) {
        return;
    }

    permissionsSaving.value = true;

    try {
        // Les identifiants peuvent être des IDs (SQLite) ou des UUID (MySQL).
        const permissionsToSave = Array.isArray(permissionsSelectionnees.value)
            ? permissionsSelectionnees.value.filter((id) => id != null && id !== '')
            : [];

        await axiosInstance.put(`/api/security/roles/${routeIdentifier(roleSelectionne.value)}/permissions`, {
            permissions: permissionsToSave,
        });

        fermerModalPermissions();
        await chargerDonnees();
        notifier('Permissions mises à jour avec succès.', 'success');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        console.error('Réponse complète:', error.response?.data);
        const errorMessage = error.response?.data?.message || error.response?.data?.errors || 'Erreur lors de la mise à jour des permissions';
        notifier(typeof errorMessage === 'string' ? errorMessage : JSON.stringify(errorMessage), 'error');
    } finally {
        permissionsSaving.value = false;
    }
};

const fermerModalRolesUtilisateur = () => {
    showModalRolesUser.value = false;
    utilisateurRolesCible.value = null;
    rolesUtilisateur.value = [];
    rolesSelectionnesUtilisateur.value = [];
};

const gererRolesUtilisateur = async (user) => {
    utilisateurRolesCible.value = user;
    rolesUtilisateur.value = [];
    rolesSelectionnesUtilisateur.value = [];
    rolesUtilisateurLoading.value = true;
    showModalRolesUser.value = true;

    try {
        const [rolesResponse, userRolesResponse] = await Promise.all([
            axiosInstance.get('/api/security/roles'),
            axiosInstance.get(`/api/security/users/${routeIdentifier(user)}/roles`),
        ]);

        if (utilisateurRolesCible.value?.id !== user.id) {
            return;
        }

        rolesUtilisateur.value = Array.isArray(rolesResponse.data) ? rolesResponse.data : [];
        const identifiantsUtilisateur = Array.isArray(userRolesResponse.data) ? userRolesResponse.data.map((role) => routeIdentifier(role)) : [];
        rolesSelectionnesUtilisateur.value = rolesUtilisateur.value
            .filter((role) => identifiantsUtilisateur.includes(routeIdentifier(role)))
            .map((role) => routeIdentifier(role));
    } catch (error) {
        console.error('Erreur lors du chargement des rôles:', error);
        fermerModalRolesUtilisateur();
        notifier('Erreur lors du chargement des rôles.', 'error');
    } finally {
        rolesUtilisateurLoading.value = false;
    }
};

const sauvegarderRolesUtilisateur = async () => {
    if (!utilisateurRolesCible.value || rolesUtilisateurSaving.value) {
        return;
    }

    rolesUtilisateurSaving.value = true;

    try {
        await axiosInstance.put(`/api/security/users/${routeIdentifier(utilisateurRolesCible.value)}/roles`, {
            roles: rolesSelectionnesUtilisateur.value,
        });

        fermerModalRolesUtilisateur();
        await chargerDonnees();
        notifier('Rôles mis à jour avec succès.', 'success');
    } catch (error) {
        console.error('Erreur lors de la mise à jour des rôles:', error);
        notifier(error.response?.data?.message || 'Erreur lors de la mise à jour des rôles.', 'error');
    } finally {
        rolesUtilisateurSaving.value = false;
    }
};

const afficherStats = () => {
    ongletActif.value = 'logs';
    chargerLogs();
};

// Charger les données au besoin selon l'onglet
const changerOnglet = (onglet: string) => {
    ongletActif.value = onglet;

    if (onglet === 'permissions') {
        chargerPermissions().catch(() => notifier('Impossible de charger les permissions.', 'error'));
    } else if (onglet === 'users') {
        chargerUtilisateurs().catch(() => notifier('Impossible de charger les utilisateurs.', 'error'));
    } else if (onglet === 'logs') {
        chargerLogs();
    } else if (onglet === 'options') {
        chargerPresence();
    }
};

// Helpers
// Fonction helper pour extraire le type simple depuis le namespace complet
const extractTypeFromNamespace = (type: string | null | undefined): string | null => {
    if (!type) return null;
    // Extraire le nom du modèle depuis "App\Models\Vendeur" -> "vendeur"
    const parts = type.split('\\');
    const modelName = parts[parts.length - 1].toLowerCase();

    // Mapping des noms de modèles vers les types simples
    const mapping: Record<string, string> = {
        vendeur: 'vendeur',
        commercial: 'commercial',
        caissier: 'caissier',
        magasinier: 'magasinier',
        admin: 'admin',
    };

    return mapping[modelName] || modelName;
};

const getTypeBadgeClass = (type: string | null | undefined) => {
    const simpleType = extractTypeFromNamespace(type);
    const classes: Record<string, string> = {
        admin: 'bg-red-100 text-red-800',
        commercial: 'bg-purple-100 text-purple-800',
        vendeur: 'bg-orange-100 text-orange-800',
        caissier: 'bg-green-100 text-green-800',
        magasinier: 'bg-blue-100 text-blue-800',
    };
    return simpleType ? classes[simpleType] || 'bg-gray-100 text-gray-800' : 'bg-gray-100 text-gray-800';
};

const getTypeLabel = (type: string | null | undefined) => {
    const simpleType = extractTypeFromNamespace(type);
    const labels: Record<string, string> = {
        admin: '👑 Administrateur',
        commercial: '👨‍💼 Commercial',
        vendeur: '👤 Vendeur',
        caissier: '💰 Caissier',
        magasinier: '📦 Magasinier',
    };
    return simpleType ? labels[simpleType] || type || 'Inconnu' : type || 'Inconnu';
};

const getActionIcon = (action) => {
    const icons = {
        created: '➕',
        updated: '✏️',
        deleted: '🗑️',
        viewed: '👁️',
    };
    return icons[action] || '📝';
};

const formatDate = (date) => {
    if (!date) return 'N/A';
    return new Date(date).toLocaleString('fr-FR');
};

// Charger au montage
onMounted(() => {
    chargerDonnees();
    document.addEventListener('keydown', fermerAvecEchap);
});
</script>

<style scoped>
@reference '../../../css/app.css';

.modal-enter-active,
.modal-leave-active {
    transition: opacity 0.2s ease;
}

.modal-enter-active > div,
.modal-leave-active > div {
    transition:
        transform 0.25s ease,
        opacity 0.25s ease;
}

.modal-enter-from,
.modal-leave-to {
    opacity: 0;
}

.modal-enter-from > div,
.modal-leave-to > div {
    opacity: 0;
    transform: translateY(10px) scale(0.97);
}

.toast-enter-active,
.toast-leave-active {
    transition: all 0.3s cubic-bezier(0.34, 1.4, 0.64, 1);
}

.toast-enter-from,
.toast-leave-to {
    opacity: 0;
    transform: translateX(110%) scale(0.96);
}
</style>
