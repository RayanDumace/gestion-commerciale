<template>
    <div class="min-h-screen bg-gradient-to-br from-indigo-50 to-purple-50 p-6">
        <!-- En-tête -->
        <div class="mb-8">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h1 class="mb-2 text-3xl font-bold text-gray-800">🔐 Gestion des Rôles et Permissions</h1>
                    <p class="text-gray-600">Configurez les rôles et permissions de votre application</p>
                </div>

                <div class="flex gap-3">
                    <button
                        @click="chargerDonnees"
                        class="flex items-center gap-2 rounded-lg bg-green-600 px-6 py-3 font-semibold text-white shadow-lg transition-all duration-200 hover:bg-green-700"
                    >
                        <span>🔄</span> Actualiser
                    </button>
                    <button
                        @click="afficherStats"
                        class="flex items-center gap-2 rounded-lg bg-blue-600 px-6 py-3 font-semibold text-white shadow-lg transition-all duration-200 hover:bg-blue-700"
                    >
                        <span>📊</span> Statistiques
                    </button>
                </div>
            </div>

            <!-- Statistiques -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                <div class="rounded-xl border border-indigo-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Rôles</p>
                            <p class="text-2xl font-bold text-indigo-600">{{ stats.roles?.total || 0 }}</p>
                        </div>
                        <span class="text-3xl">👥</span>
                    </div>
                </div>
                <div class="rounded-xl border border-purple-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Permissions</p>
                            <p class="text-2xl font-bold text-purple-600">{{ stats.permissions?.total || 0 }}</p>
                        </div>
                        <span class="text-3xl">🔑</span>
                    </div>
                </div>
                <div class="rounded-xl border border-orange-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Utilisateurs Actifs</p>
                            <p class="text-2xl font-bold text-orange-600">{{ stats.users?.with_roles || 0 }}</p>
                        </div>
                        <span class="text-3xl">👤</span>
                    </div>
                </div>
                <div class="rounded-xl border border-green-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Activités Aujourd'hui</p>
                            <p class="text-2xl font-bold text-green-600">{{ stats.activities?.today || 0 }}</p>
                        </div>
                        <span class="text-3xl">📈</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Onglets -->
        <div class="mb-6">
            <div class="border-b border-gray-200">
                <nav class="-mb-px flex space-x-8">
                    <button
                        @click="changerOnglet('roles')"
                        :class="[
                            'border-b-2 px-1 py-2 text-sm font-medium',
                            ongletActif === 'roles'
                                ? 'border-indigo-500 text-indigo-600'
                                : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700',
                        ]"
                    >
                        👥 Rôles
                    </button>
                    <button
                        @click="changerOnglet('permissions')"
                        :class="[
                            'border-b-2 px-1 py-2 text-sm font-medium',
                            ongletActif === 'permissions'
                                ? 'border-indigo-500 text-indigo-600'
                                : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700',
                        ]"
                    >
                        🔑 Permissions
                    </button>
                    <button
                        @click="changerOnglet('users')"
                        :class="[
                            'border-b-2 px-1 py-2 text-sm font-medium',
                            ongletActif === 'users'
                                ? 'border-indigo-500 text-indigo-600'
                                : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700',
                        ]"
                    >
                        👤 Utilisateurs
                    </button>
                    <button
                        @click="changerOnglet('logs')"
                        :class="[
                            'border-b-2 px-1 py-2 text-sm font-medium',
                            ongletActif === 'logs'
                                ? 'border-indigo-500 text-indigo-600'
                                : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700',
                        ]"
                    >
                        📋 Logs d'Activité
                    </button>
                </nav>
            </div>
        </div>

        <!-- Contenu des onglets -->
        <div class="rounded-xl bg-white p-6 shadow-lg">
            <!-- Onglet Rôles -->
            <div v-if="ongletActif === 'roles'" class="space-y-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-bold text-gray-800">Gestion des Rôles</h2>
                    <button
                        @click="ouvrirModalRole"
                        class="rounded-lg bg-indigo-600 px-4 py-2 font-medium text-white transition-colors hover:bg-indigo-700"
                    >
                        ➕ Créer un Rôle
                    </button>
                </div>

                <!-- Liste des rôles -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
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
            <div v-if="ongletActif === 'permissions'" class="space-y-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-bold text-gray-800">Permissions par Module</h2>
                </div>

                <!-- Permissions groupées selon la structure du menu -->
                <p class="mb-4 text-sm text-gray-500">Total permissions disponibles : {{ totalPermissionsDisponibles }}</p>

                <div v-for="categorie in permissionsStructurees" :key="categorie.name" class="mb-6 border-l-4 border-indigo-500 pl-4">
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
                        <div v-show="estCategorieOuverte(categorie.name)" class="ml-2 space-y-6">
                            <div v-if="categorie.permissions.length > 0" class="ml-2">
                                <div class="mb-2 flex items-center justify-between">
                                    <h5 class="text-md font-semibold text-gray-700">📁 Permissions directes ({{ categorie.permissions.length }})</h5>
                                </div>
                                <div class="grid grid-cols-1 gap-2 md:grid-cols-2 lg:grid-cols-3">
                                    <label
                                        v-for="permission in categorie.permissions"
                                        :key="permission.id"
                                        class="flex cursor-pointer items-center space-x-2 rounded-lg border border-gray-200 p-3 transition-colors hover:bg-gray-50"
                                    >
                                        <input
                                            type="checkbox"
                                            :value="permission.id"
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
                                        <h5 class="text-md font-semibold text-gray-700">📁 {{ sousCategorie.name }} ({{ sousCategorie.count }})</h5>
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
                                            :key="permission.id"
                                            class="flex cursor-pointer items-center space-x-2 rounded-lg border border-gray-200 p-3 transition-colors hover:bg-gray-50"
                                        >
                                            <input
                                                type="checkbox"
                                                :value="permission.id"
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
            <div v-if="ongletActif === 'users'" class="space-y-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-bold text-gray-800">Gestion des Utilisateurs</h2>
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

                <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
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
                                    Le vendeur (ID: {{ user.authenticatable_id }}) a été supprimé. Cet utilisateur n'apparaît donc pas dans la liste
                                    des vendeurs.
                                </span>
                                <span v-else-if="user.authenticatable_type === 'App\\Models\\Commercial'">
                                    Le commercial (ID: {{ user.authenticatable_id }}) a été supprimé. Cet utilisateur n'apparaît donc pas dans la
                                    liste des commerciaux.
                                </span>
                                <span v-else-if="user.authenticatable_type === 'App\\Models\\Caissier'">
                                    Le caissier (ID: {{ user.authenticatable_id }}) a été supprimé. Cet utilisateur n'apparaît donc pas dans la liste
                                    des caissiers.
                                </span>
                                <span v-else-if="user.authenticatable_type === 'App\\Models\\Magasinier'">
                                    Le magasinier (ID: {{ user.authenticatable_id }}) a été supprimé. Cet utilisateur n'apparaît donc pas dans la liste
                                    des magasiniers.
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
                                <span v-for="role in user.roles" :key="role.id" class="rounded-full bg-indigo-100 px-2 py-1 text-xs text-indigo-800">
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
            <div v-if="ongletActif === 'logs'" class="space-y-6">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <h2 class="text-xl font-bold text-gray-800">Logs d'Activité</h2>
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
        </div>

        <!-- Modal pour créer/éditer un rôle -->
        <div v-if="showModalRole" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-2xl">
                <h3 class="mb-4 text-xl font-bold text-gray-800">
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
                            v-model="formRole.parent_id"
                            class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                        >
                            <option value="">Aucun (rôle racine)</option>
                            <option v-for="role in roles" :key="role.id" :value="role.id">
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

        <!-- Modal pour gérer les permissions d'un rôle -->
        <div v-if="showModalPermissions" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
            <div class="max-h-[80vh] w-full max-w-4xl overflow-y-auto rounded-xl bg-white p-6 shadow-2xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-xl font-bold text-gray-800">Permissions du rôle : {{ roleSelectionne?.display_name }}</h3>
                    <!-- Bouton global Tout cocher / Tout décocher -->
                    <div class="flex gap-2">
                        <button
                            @click="toutCocher"
                            class="rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-green-700"
                            title="Cocher toutes les permissions"
                        >
                            ✅ Tout cocher
                        </button>
                        <button
                            @click="toutDecocher"
                            class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-red-700"
                            title="Décocher toutes les permissions"
                        >
                            ❌ Tout décocher
                        </button>
                    </div>
                </div>

                <p class="mb-4 text-sm text-gray-500">Total permissions disponibles : {{ totalPermissionsDisponibles }}</p>

                <div v-for="categorie in permissionsStructurees" :key="categorie.name" class="mb-6 border-l-4 border-indigo-500 pl-4">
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
                        <div v-show="estCategorieOuverte(categorie.name)" class="ml-2 space-y-6">
                            <div v-if="categorie.permissions.length > 0" class="ml-2">
                                <div class="mb-2 flex items-center justify-between">
                                    <h5 class="text-md font-semibold text-gray-700">📁 Permissions directes ({{ categorie.permissions.length }})</h5>
                                </div>
                                <div class="grid grid-cols-1 gap-2 md:grid-cols-2 lg:grid-cols-3">
                                    <label
                                        v-for="permission in categorie.permissions"
                                        :key="permission.id"
                                        class="flex cursor-pointer items-center space-x-2 rounded-lg border border-gray-200 p-3 transition-colors hover:bg-gray-50"
                                    >
                                        <input
                                            type="checkbox"
                                            :value="permission.id"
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
                                        <h5 class="text-md font-semibold text-gray-700">📁 {{ sousCategorie.name }} ({{ sousCategorie.count }})</h5>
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
                                            :key="permission.id"
                                            class="flex cursor-pointer items-center space-x-2 rounded-lg border border-gray-200 p-3 transition-colors hover:bg-gray-50"
                                        >
                                            <input
                                                type="checkbox"
                                                :value="permission.id"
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
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { computed, onMounted, ref, watch } from 'vue';

// Données réactives
const ongletActif = ref('roles');
const roles = ref([]);
const permissions = ref([]);
const users = ref([]);
const logs = ref([]);
const stats = ref({});

// Modales
const showModalRole = ref(false);
const showModalPermissions = ref(false);
const roleEdite = ref(null);
const roleSelectionne = ref(null);

// Formulaires
const formRole = ref({
    name: '',
    display_name: '',
    description: '',
    parent_id: '',
    level: 0,
});

const permissionsSelectionnees = ref([]);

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
    const valeur = permissions.value || {};
    console.debug('[GestionRolesPermissions] permissionsGroupes', valeur);
    return valeur;
});

const permissionsStructurees = computed(() => {
    const modules = permissionsGroupes.value || {};

    // Utiliser un Map pour éviter les doublons basés sur le moduleKey
    const categoriesMap = new Map<string, {
        name: string;
        permissions: any[];
        subcategories: Array<{ name: string; permissions: any[]; count: number }>;
        count: number;
    }>();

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
            
            existing.subcategories.forEach(sub => {
                mergedSubcategories.set(sub.name, sub);
            });
            
            subcategories.forEach(sub => {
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

watch(permissionsStructurees, (valeur) => {
    console.log('[GestionRolesPermissions] Structure finale', valeur);
});

const totalPermissionsDisponibles = computed(() => permissionsStructurees.value.reduce((total, categorie) => total + categorie.count, 0));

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
    Object.entries(typeLabels).forEach(([type, label]) => {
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
        console.log(
            'Utilisateurs orphelins détectés:',
            count,
            users.value.filter((u: any) => u.is_orphan === true),
        );
    }
    return count;
});

// Supprimer les utilisateurs orphelins
const supprimerUtilisateursOrphelins = async () => {
    const nombreOrphelins = nombreUtilisateursOrphelins.value;

    if (nombreOrphelins === 0) {
        alert('Aucun utilisateur orphelin à supprimer');
        return;
    }

    const confirmation = confirm(
        `⚠️ ATTENTION : Vous êtes sur le point de supprimer définitivement ${nombreOrphelins} utilisateur(s) orphelin(s).\n\n` +
            `Cette action est irréversible. Les utilisateurs et leurs rôles/permissions seront définitivement supprimés.\n\n` +
            `Êtes-vous sûr de vouloir continuer ?`,
    );

    if (!confirmation) {
        return;
    }

    suppressionEnCours.value = true;

    try {
        const response = await axiosInstance.delete('/api/security/users/cleanup-orphaned');

        if (response.data.success) {
            alert(`✅ ${response.data.message}`);
            // Recharger les données
            await chargerDonnees();
        } else {
            alert(`❌ Erreur : ${response.data.message || 'Erreur lors de la suppression'}`);
        }
    } catch (error) {
        console.error('Erreur lors de la suppression des utilisateurs orphelins:', error);
        const errorMessage = error.response?.data?.message || error.message || 'Erreur lors de la suppression';
        alert(`❌ Erreur : ${errorMessage}`);
    } finally {
        suppressionEnCours.value = false;
    }
};

// Créer les comptes utilisateurs manquants
const creerComptesManquants = async () => {
    const confirmation = confirm(
        'Cette action va créer automatiquement les comptes utilisateurs manquants pour tous les commerciaux, vendeurs, caissiers et magasiniers qui n\'ont pas encore de compte.\n\n' +
            'Voulez-vous continuer ?',
    );

    if (!confirmation) {
        return;
    }

    creationEnCours.value = true;

    try {
        const response = await axiosInstance.post('/create-missing-accounts');

        if (response.data.success) {
            alert(`✅ ${response.data.message}`);
            // Recharger les données
            await chargerDonnees();
        } else {
            alert(`❌ Erreur : ${response.data.message || 'Erreur lors de la création des comptes'}`);
        }
    } catch (error: any) {
        console.error("Erreur lors de la création des comptes manquants:", error);
        const errorMessage = error.response?.data?.message || error.message || 'Erreur lors de la création des comptes';
        alert(`❌ Erreur : ${errorMessage}`);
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

// Méthodes
const chargerDonnees = async () => {
    try {
        const [rolesResponse, permissionsResponse, usersResponse, statsResponse] = await Promise.all([
            axiosInstance.get('/api/security/roles'),
            axiosInstance.get('/api/security/permissions'),
            axiosInstance.get('/api/security/users'),
            axiosInstance.get('/api/security/stats'),
        ]);

        roles.value = rolesResponse.data;
        permissions.value = permissionsResponse.data;
        users.value = usersResponse.data;
        stats.value = statsResponse.data;
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
        alert('Erreur lors du chargement des données');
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

        console.log('Logs chargés:', logs.value.length, 'éléments');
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

const editerRole = (role) => {
    // Avertissement pour l'édition des rôles système
    if (role.is_system) {
        if (!confirm('⚠️ Attention : Ce rôle est un rôle système. Êtes-vous sûr de vouloir le modifier ?')) {
            return;
        }
    }

    roleEdite.value = role;
    formRole.value = {
        name: role.name,
        display_name: role.display_name,
        description: role.description || '',
        parent_id: role.parent_id || '',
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
            await axiosInstance.put(`/api/security/roles/${roleEdite.value.id}`, formRole.value);
        } else {
            await axiosInstance.post('/api/security/roles', formRole.value);
        }

        fermerModalRole();
        await chargerDonnees(); // Attendre que les données soient rechargées
        alert('Rôle sauvegardé avec succès !');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        alert('Erreur lors de la sauvegarde du rôle');
    }
};

const supprimerRole = async (role) => {
    const messageBase = role.is_system
        ? `⚠️ ATTENTION : "${role.display_name}" est un rôle système !\n\nLa suppression de ce rôle peut affecter le fonctionnement de l'application.\n\nÊtes-vous vraiment sûr de vouloir le supprimer ?`
        : `Êtes-vous sûr de vouloir supprimer le rôle "${role.display_name}" ?`;

    if (!confirm(messageBase)) {
        return;
    }

    try {
        await axiosInstance.delete(`/api/security/roles/${role.id}`);
        await chargerDonnees();
        alert('Rôle supprimé avec succès !');
    } catch (error) {
        console.error('Erreur lors de la suppression:', error);

        const response = error.response?.data;
        if (error.response?.status === 403 && response?.can_force_delete) {
            const users = response.users || [];
            const listeUtilisateurs = users.map((user) => `- ${user.name} (${user.email})`).join('\n');

            alert(
                `Suppression bloquée : ${users.length} utilisateur(s) possèdent encore le rôle "${role.display_name}".\n\n` +
                    `Merci de retirer manuellement le rôle, ou utilisez l'option de suppression forcée.\n\n` +
                    `Utilisateurs concernés :\n${listeUtilisateurs}`,
            );

            const confirmationForcee = confirm(
                `Voulez-vous détacher automatiquement ces utilisateur(s) avant de supprimer le rôle "${role.display_name}" ?`,
            );

            if (!confirmationForcee) {
                return;
            }

            const doubleConfirmation = confirm(
                'Dernière confirmation : les utilisateurs listés seront immédiatement détachés de ce rôle. Voulez-vous continuer ?',
            );

            if (!doubleConfirmation) {
                return;
            }

            try {
                await axiosInstance.delete(`/api/security/roles/${role.id}`, {
                    data: { force: true },
                });
                await chargerDonnees();
                alert('Rôle supprimé et utilisateurs détachés avec succès.');
            } catch (forceError) {
                console.error('Erreur lors de la suppression forcée:', forceError);
                alert(forceError.response?.data?.message || 'Erreur lors de la suppression forcée du rôle');
            }

            return;
        }

        alert(response?.message || 'Erreur lors de la suppression du rôle');
    }
};

const gererPermissions = (role) => {
    roleSelectionne.value = role;
    permissionsSelectionnees.value = role.permissions?.map((p) => p.id) || [];
    showModalPermissions.value = true;
};

const fermerModalPermissions = () => {
    showModalPermissions.value = false;
    roleSelectionne.value = null;
    permissionsSelectionnees.value = [];
};

// Fonction pour tout cocher
const toutCocher = () => {
    const ids = new Set(permissionsSelectionnees.value);

    permissionsStructurees.value.forEach((categorie) => {
        categorie.permissions.forEach((permission) => ids.add(permission.id));
        categorie.subcategories.forEach((sousCategorie) => {
            sousCategorie.permissions.forEach((permission) => ids.add(permission.id));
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
    categorie.permissions.forEach((permission) => ids.add(permission.id));
    categorie.subcategories.forEach((sousCategorie) => {
        sousCategorie.permissions.forEach((permission) => ids.add(permission.id));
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
        ...categorie.permissions.map((permission) => permission.id),
        ...categorie.subcategories.flatMap((sousCategorie) => sousCategorie.permissions.map((permission) => permission.id)),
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
    sousCategorie.permissions.forEach((permission) => ids.add(permission.id));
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

    const idsASupprimer = sousCategorie.permissions.map((permission) => permission.id);
    permissionsSelectionnees.value = permissionsSelectionnees.value.filter((id) => !idsASupprimer.includes(id));
};

// Fonction pour compter le nombre de permissions cochées dans une catégorie
const getNombrePermissionsCochees = (categorie) => {
    const idsSelectionnes = new Set(permissionsSelectionnees.value);
    let count = 0;

    // Compter les permissions directes
    count += categorie.permissions.filter((permission) => idsSelectionnes.has(permission.id)).length;

    // Compter les permissions des sous-catégories
    categorie.subcategories.forEach((sousCategorie) => {
        count += sousCategorie.permissions.filter((permission) => idsSelectionnes.has(permission.id)).length;
    });

    return count;
};

const sauvegarderPermissions = async () => {
    try {
        // S'assurer que permissionsSelectionnees est un tableau valide avec des IDs numériques
        const permissionsToSave = Array.isArray(permissionsSelectionnees.value)
            ? permissionsSelectionnees.value
                  .filter((id) => id != null && id !== '')
                  .map((id) => Number(id))
                  .filter((id) => !isNaN(id) && id > 0)
            : [];

        console.log('Envoi des permissions:', permissionsToSave);

        await axiosInstance.put(`/api/security/roles/${roleSelectionne.value.id}/permissions`, {
            permissions: permissionsToSave,
        });

        fermerModalPermissions();
        await chargerDonnees(); // Attendre que les données soient rechargées
        alert('Permissions mises à jour avec succès !');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        console.error('Réponse complète:', error.response?.data);
        const errorMessage = error.response?.data?.message || error.response?.data?.errors || 'Erreur lors de la mise à jour des permissions';
        alert(`Erreur : ${typeof errorMessage === 'string' ? errorMessage : JSON.stringify(errorMessage)}`);
    }
};

const gererRolesUtilisateur = async (user) => {
    try {
        // Créer une modal pour gérer les rôles de l'utilisateur
        const modal = document.createElement('div');
        modal.id = 'modal-roles-utilisateur';
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center';
        modal.style.zIndex = '9999';
        modal.innerHTML = `
            <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4 shadow-2xl max-h-[80vh] overflow-y-auto" style="z-index: 10000;">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-bold text-gray-800">Gestion des rôles pour ${user.name}</h3>
                    <button id="close-roles" class="text-gray-400 hover:text-gray-600 text-2xl leading-none" aria-label="Fermer">
                        &times;
                    </button>
                </div>
                <p class="text-sm text-gray-500 mb-4">Sélectionnez les rôles à assigner à cet utilisateur</p>
                <div class="space-y-3 max-h-[50vh] overflow-y-auto" id="roles-container">
                    <div class="text-center py-4 text-gray-400">
                        <span class="animate-spin inline-block">⏳</span> Chargement des rôles...
                    </div>
                </div>
                <div class="flex gap-3 mt-6 pt-4 border-t border-gray-200">
                    <button id="cancel-roles" class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-2 font-medium text-gray-700 transition-colors hover:bg-gray-50">
                        Annuler
                    </button>
                    <button id="save-roles" class="flex-1 rounded-lg bg-indigo-600 px-4 py-2 font-medium text-white transition-colors hover:bg-indigo-700">
                        Sauvegarder
                    </button>
                </div>
            </div>
        `;

        // Ajouter le modal au body avec un z-index élevé
        document.body.appendChild(modal);

        // Empêcher le scroll du body quand le modal est ouvert
        document.body.style.overflow = 'hidden';

        // Charger les rôles disponibles
        const rolesResponse = await axiosInstance.get('/api/security/roles');
        const allRoles = rolesResponse.data;

        // Charger les rôles actuels de l'utilisateur
        const userRolesResponse = await axiosInstance.get(`/api/security/users/${user.id}/roles`);
        const userRoles = userRolesResponse.data.map((role) => role.id);

        // Fonction pour fermer le modal proprement
        const fermerModal = () => {
            if (modal && modal.parentNode) {
                document.body.removeChild(modal);
            }
            // Restaurer le scroll du body
            document.body.style.overflow = '';
        };

        // Créer les checkboxes pour chaque rôle
        const rolesContainer = modal.querySelector('#roles-container');
        if (!rolesContainer) {
            console.error('Container des rôles introuvable');
            fermerModal();
            return;
        }

        rolesContainer.innerHTML = ''; // Vider le message de chargement

        if (allRoles.length === 0) {
            rolesContainer.innerHTML = '<p class="text-center text-gray-500 py-4">Aucun rôle disponible</p>';
        } else {
            allRoles.forEach((role: any) => {
                const isChecked = userRoles.includes(role.id);
                const roleDiv = document.createElement('div');
                roleDiv.className = 'flex items-center space-x-3 p-3 rounded-lg hover:bg-gray-50 transition-colors';
                roleDiv.innerHTML = `
                    <input type="checkbox" id="role-${role.id}" ${isChecked ? 'checked' : ''}
                           class="w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500 cursor-pointer">
                    <label for="role-${role.id}" class="flex-1 text-sm font-medium text-gray-700 cursor-pointer">
                        <span class="font-semibold">${role.display_name || role.name}</span>
                        ${role.description ? `<span class="block text-xs text-gray-500 mt-1">${role.description}</span>` : ''}
                        ${role.is_system ? '<span class="ml-2 px-2 py-0.5 text-xs bg-blue-100 text-blue-800 rounded">Système</span>' : ''}
                    </label>
                `;
                rolesContainer.appendChild(roleDiv);
            });
        }

        // Gérer les événements
        const saveButton = modal.querySelector('#save-roles') as HTMLButtonElement;
        if (saveButton) {
            saveButton.onclick = async () => {
                const selectedRoles = [];
                modal.querySelectorAll('input[type="checkbox"]:checked').forEach((checkbox) => {
                    const roleId = parseInt(checkbox.id.replace('role-', ''));
                    selectedRoles.push(roleId);
                });

                try {
                    await axiosInstance.put(`/api/security/users/${user.id}/roles`, {
                        roles: selectedRoles,
                    });

                    fermerModal();
                    await chargerDonnees(); // Attendre que les données soient rechargées
                    alert('Rôles mis à jour avec succès !');
                } catch (error) {
                    console.error('Erreur lors de la mise à jour des rôles:', error);
                    alert('Erreur lors de la mise à jour des rôles');
                }
            };
        }

        // Bouton Annuler
        const cancelButton = modal.querySelector('#cancel-roles') as HTMLButtonElement;
        if (cancelButton) {
            cancelButton.onclick = fermerModal;
        }

        // Bouton de fermeture (X)
        const closeButton = modal.querySelector('#close-roles') as HTMLButtonElement;
        if (closeButton) {
            closeButton.onclick = fermerModal;
        }

        // Fermer en cliquant à l'extérieur
        modal.onclick = (e) => {
            if (e.target === modal) {
                fermerModal();
            }
        };

        // Fermer avec la touche Escape
        const handleEscape = (e: KeyboardEvent) => {
            if (e.key === 'Escape') {
                fermerModal();
                document.removeEventListener('keydown', handleEscape);
            }
        };
        document.addEventListener('keydown', handleEscape);
    } catch (error) {
        console.error('Erreur lors du chargement des rôles:', error);
        alert('Erreur lors du chargement des données');
    }
};

const afficherStats = () => {
    ongletActif.value = 'logs';
    chargerLogs();
};

// Charger les logs quand on passe à l'onglet logs
const changerOnglet = (onglet) => {
    ongletActif.value = onglet;
    if (onglet === 'logs') {
        chargerLogs();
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
});
</script>
