<template>
    <div class="min-h-screen bg-gradient-to-br from-green-50 to-orange-50">
        <!-- Sidebar -->
        <aside class="fixed h-full w-72 overflow-y-auto border-r border-green-200 bg-white shadow-xl z-50">
            <div class="border-b border-green-200 p-6 text-center text-2xl font-bold tracking-wide text-green-700">ExcelTax Safe</div>
            <nav class="mt-4 text-sm">
                <ul>
                    <li v-for="(menu, index) in menuItems" :key="index" class="mb-3">
                        <details class="group mx-3 overflow-hidden rounded-lg bg-green-100 transition-all" :open="openMenus.has(menu.label)">
                            <summary
                                class="cursor-pointer px-4 py-2 font-semibold text-green-900 transition-colors hover:bg-green-200"
                                @click.prevent="toggleMenu(menu.label)"
                            >
                                {{ menu.label }}
                            </summary>
                            <ul class="pt-2 pb-2 pl-6 text-gray-700">
                                <template v-for="(item, i) in menu.children" :key="i">
                                    <li
                                        v-if="typeof item === 'string' && canView(item)"
                                        @click="openWindow(item, viewMap[item])"
                                        class="cursor-pointer rounded px-2 py-1 transition hover:bg-orange-100 hover:text-orange-700"
                                    >
                                        {{ item }}
                                    </li>
                                    <li v-else-if="item && item.children" class="px-2 py-1">
                                        <details :open="openMenus.has(item.label)">
                                            <summary class="cursor-pointer hover:text-orange-700" @click="toggleMenu(item.label)">
                                                {{ item.label }}
                                            </summary>
                                            <ul class="pl-4">
                                                <template v-for="(child, j) in item.children || []" :key="j">
                                                    <li
                                                        v-if="typeof child === 'string' && canView(child)"
                                                        @click="openWindow(child, viewMap[child])"
                                                        class="cursor-pointer rounded px-2 py-1 transition hover:bg-orange-100 hover:text-orange-700"
                                                    >
                                                        {{ child }}
                                                    </li>
                                                    <li v-else-if="child && child.children" class="px-2 py-1">
                                                        <details :open="openMenus.has(child.label)">
                                                            <summary class="cursor-pointer hover:text-orange-700" @click="toggleMenu(child.label)">
                                                                {{ child.label }}
                                                            </summary>
                                                            <ul class="pl-4">
                                                                <template v-for="(grandChild, k) in child.children || []" :key="k">
                                                                    <li
                                                                        v-if="typeof grandChild === 'string' && canView(grandChild)"
                                                                        @click="openWindow(grandChild, viewMap[grandChild])"
                                                                        class="cursor-pointer rounded px-2 py-1 transition hover:bg-orange-100 hover:text-orange-700"
                                                                    >
                                                                        {{ grandChild }}
                                                                    </li>
                                                                </template>
                                                            </ul>
                                                        </details>
                                                    </li>
                                                </template>
                                            </ul>
                                        </details>
                                    </li>
                                </template>
                            </ul>
                        </details>
                    </li>
                </ul>
            </nav>
        </aside>

        <!-- Page content -->
        <div class="ml-72">
            <header class="flex items-center justify-between border-b border-green-200 bg-white px-8 py-4 shadow-md">
                <div>
                    <div class="text-sm text-gray-500">
                        {{ currentPath?.join(' / ') || 'Accueil / Tableau de bord' }}
                    </div>
                    <div class="mt-1 text-xl font-semibold text-green-800">
                        {{ entrepriseNom || currentPath?.at(-1) || 'Tableau de bord' }}
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <!-- Voyant de connexion base de données -->
                    <div
                        class="flex items-center gap-2 rounded-lg border px-3 py-1.5"
                        :class="[dbConnectionType === 'mysql' ? 'border-green-300 bg-green-50' : 'border-gray-300 bg-gray-50']"
                        :title="dbConnectionType === 'mysql' ? 'Connexion MySQL (En ligne)' : 'Connexion SQLite (Hors ligne)'"
                    >
                        <div
                            class="h-2.5 w-2.5 rounded-full"
                            :class="[dbConnectionType === 'mysql' ? 'animate-pulse bg-green-500' : 'bg-gray-400']"
                        ></div>
                        <span class="text-xs font-semibold" :class="[dbConnectionType === 'mysql' ? 'text-green-700' : 'text-gray-700']">
                            {{ dbConnectionType === 'mysql' ? 'En ligne' : 'Hors ligne' }}
                        </span>
                    </div>
                    <div class="text-sm text-gray-600 italic">Fenêtres ouvertes : {{ windows.length }}</div>
                    <div class="flex items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 px-4 py-2">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-green-600 text-sm font-semibold text-white">
                                {{ userName.charAt(0).toUpperCase() }}
                            </div>
                            <div class="text-sm">
                                <div class="font-semibold text-gray-800">{{ userName }}</div>
                                <div class="text-xs text-gray-500">Connecté</div>
                            </div>
                        </div>
                        <div class="h-6 w-px bg-gray-300"></div>
                        <button
                            @click="debugPermissions"
                            class="flex items-center gap-1 rounded-lg bg-blue-600 px-3 py-1.5 text-sm font-semibold text-white transition-all duration-200 hover:bg-blue-700"
                            title="Debug permissions"
                        >
                            <span>🔍</span>
                            <span>Debug</span>
                        </button>
                        <button
                            @click="deconnexion"
                            class="flex items-center gap-1 rounded-lg bg-red-600 px-3 py-1.5 text-sm font-semibold text-white transition-all duration-200 hover:bg-red-700"
                            title="Se déconnecter"
                        >
                            <span>🚪</span>
                            <span>Déconnexion</span>
                        </button>
                    </div>
                </div>
            </header>

            <main class="p-8">
                <!-- Tableau de bord commercial si l'utilisateur est un commercial -->
                <TableauBordCommercial v-if="isCommercial" />

                <!-- Tableau de bord vendeur si l'utilisateur est un vendeur -->
                <TableauBordVendeur v-else-if="isVendeur" />

                <!-- Message de bienvenue par défaut pour les autres utilisateurs -->
                <div v-else class="py-12">
                    <div class="mb-8 text-center">
                        <div class="mb-4 bg-gradient-to-r from-orange-600 to-red-600 bg-clip-text text-4xl font-bold text-transparent shadow-sm">
                            ExSafe Manager 360
                        </div>
                        <p class="text-lg text-gray-600">Bienvenue sur votre système de gestion</p>
                    </div>

                    <!-- Section Nouvelles Mises à Jour avec effets 3D -->
                    <div class="mx-auto mt-12 max-w-7xl perspective-1000">
                        <!-- Conteneur principal avec effet 3D -->
                        <div
                            class="relative rounded-3xl border-2 border-white/20 bg-gradient-to-br from-blue-100/90 via-purple-100/90 to-pink-100/90 p-10 shadow-2xl backdrop-blur-sm transform-gpu"
                            style="transform-style: preserve-3d; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25), 0 0 0 1px rgba(255, 255, 255, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.6);"
                        >
                            <!-- Effet de brillance animé -->
                            <div
                                class="absolute inset-0 rounded-3xl bg-gradient-to-r from-transparent via-white/20 to-transparent opacity-50 pointer-events-none"
                                style="animation: shimmer 3s infinite; transform: translateX(-100%) skewX(-25deg);"
                            ></div>

                            <!-- Header avec effet 3D amélioré -->
                            <div class="relative mb-8 flex flex-col items-center justify-center">
                                <!-- Icône principale avec effet 3D -->
                                <div class="relative mb-6 transform-gpu" style="transform-style: preserve-3d;">
                                    <!-- Ombre portée multiple pour effet de profondeur -->
                                    <div
                                        class="absolute inset-0 rounded-full bg-gradient-to-r from-blue-400 to-purple-500 opacity-30 blur-2xl animate-pulse pointer-events-none"
                                        style="transform: translateZ(-20px) scale(1.1);"
                                    ></div>
                                    <div
                                        class="absolute inset-0 rounded-full bg-gradient-to-r from-purple-400 to-pink-500 opacity-20 blur-xl animate-pulse pointer-events-none"
                                        style="transform: translateZ(-10px) scale(1.05); animation-delay: 0.5s;"
                                    ></div>
                                    <div
                                        class="relative rounded-full bg-gradient-to-r from-blue-500 via-purple-600 to-pink-600 p-6 shadow-2xl transform-gpu hover:scale-110 transition-transform duration-500"
                                        style="transform-style: preserve-3d; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3), inset 0 2px 0 rgba(255, 255, 255, 0.4), inset 0 -2px 0 rgba(0, 0, 0, 0.2);"
                                    >
                                        <div class="relative" style="transform: translateZ(10px);">
                                            <svg
                                                class="h-10 w-10 text-white drop-shadow-lg"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                                style="filter: drop-shadow(0 4px 6px rgba(0, 0, 0, 0.3));"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M13 10V3L4 14h7v7l9-11h-7z"
                                                />
                                            </svg>
                                        </div>
                                    </div>
                                </div>

                                <!-- Titre avec effet 3D -->
                                <h2
                                    class="relative mb-4 bg-gradient-to-r from-blue-600 via-purple-600 to-pink-600 bg-clip-text text-4xl font-extrabold text-transparent drop-shadow-lg transform-gpu"
                                    style="text-shadow: 0 4px 8px rgba(0, 0, 0, 0.1), 0 2px 4px rgba(0, 0, 0, 0.06); letter-spacing: -0.02em; transform: translateZ(5px);"
                                >
                                    🎉 Nouvelles Mises à Jour
                                </h2>

                                <!-- Badges avec effet 3D -->
                                <div class="mt-4 flex items-center justify-center gap-4 flex-wrap">
                                    <div
                                        class="group relative inline-flex items-center rounded-2xl bg-white/90 px-4 py-2.5 text-sm font-bold text-blue-800 shadow-xl backdrop-blur-sm transform-gpu transition-all duration-300 hover:scale-110 hover:shadow-2xl"
                                        style="transform-style: preserve-3d; box-shadow: 0 10px 25px -5px rgba(59, 130, 246, 0.4), 0 0 0 1px rgba(59, 130, 246, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.9);"
                                    >
                                        <div
                                            class="absolute inset-0 rounded-2xl bg-gradient-to-r from-blue-400 to-blue-600 opacity-0 group-hover:opacity-10 transition-opacity duration-300 pointer-events-none"
                                        ></div>
                                        <svg
                                            class="mr-2 h-5 w-5 transform-gpu transition-transform duration-300 group-hover:rotate-12"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            style="transform: translateZ(5px);"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"
                                            />
                                        </svg>
                                        <span class="relative" style="transform: translateZ(5px);">Version IV.3.1.0</span>
                                    </div>
                                    <div
                                        class="group relative inline-flex items-center rounded-2xl bg-white/90 px-4 py-2.5 text-sm font-bold text-purple-800 shadow-xl backdrop-blur-sm transform-gpu transition-all duration-300 hover:scale-110 hover:shadow-2xl"
                                        style="transform-style: preserve-3d; box-shadow: 0 10px 25px -5px rgba(147, 51, 234, 0.4), 0 0 0 1px rgba(147, 51, 234, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.9);"
                                    >
                                        <div
                                            class="absolute inset-0 rounded-2xl bg-gradient-to-r from-purple-400 to-pink-600 opacity-0 group-hover:opacity-10 transition-opacity duration-300 pointer-events-none"
                                        ></div>
                                        <svg
                                            class="mr-2 h-5 w-5 transform-gpu transition-transform duration-300 group-hover:rotate-12"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            style="transform: translateZ(5px);"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                            />
                                        </svg>
                                        <span class="relative" style="transform: translateZ(5px);">18 janvier 2026</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Sous-titre avec effet de brillance -->
                            <p
                                class="relative mb-10 text-center text-xl font-semibold text-gray-800 transform-gpu"
                                style="text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); transform: translateZ(2px);"
                            >
                                Découvrez les améliorations majeures de la gestion des créances et du suivi financier
                            </p>

                            <!-- Features Grid avec effets 3D -->
                            <div class="grid grid-cols-1 gap-8 md:grid-cols-2 lg:grid-cols-3 relative">
                                <!-- Feature 1: Gestion Unifiée des Créances -->
                                <div
                                    class="group relative transform-gpu rounded-2xl border-2 border-white/30 bg-white/95 p-7 shadow-2xl backdrop-blur-sm transition-all duration-500 hover:-translate-y-4 hover:scale-105 hover:rotate-1"
                                    style="transform-style: preserve-3d; box-shadow: 0 20px 40px -10px rgba(59, 130, 246, 0.2), 0 0 0 1px rgba(255, 255, 255, 0.5), inset 0 1px 0 rgba(255, 255, 255, 0.9), inset 0 -1px 0 rgba(0, 0, 0, 0.05);"
                                >
                                    <!-- Effet de brillance au survol -->
                                        <div
                                            class="absolute inset-0 rounded-2xl bg-gradient-to-br from-blue-400/0 via-blue-400/10 to-purple-400/0 opacity-0 transition-opacity duration-500 group-hover:opacity-100 pointer-events-none"
                                            style="transform: translateZ(-1px);"
                                        ></div>
                                    <div class="relative mb-5 flex items-center" style="transform: translateZ(10px);">
                                        <!-- Icône avec effet 3D et ombre -->
                                        <div
                                            class="relative rounded-xl bg-gradient-to-br from-blue-500 via-blue-600 to-purple-600 p-4 shadow-xl transform-gpu transition-all duration-500 group-hover:scale-110 group-hover:rotate-6"
                                            style="transform-style: preserve-3d; box-shadow: 0 15px 35px -5px rgba(59, 130, 246, 0.4), inset 0 2px 0 rgba(255, 255, 255, 0.3), inset 0 -2px 0 rgba(0, 0, 0, 0.2);"
                                        >
                                            <!-- Reflet lumineux -->
                                            <div
                                                class="absolute top-1 left-1 h-3 w-3 rounded-full bg-white/40 blur-sm"
                                                style="transform: translateZ(5px);"
                                            ></div>
                                            <svg
                                                class="relative h-7 w-7 text-white drop-shadow-lg"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                                style="filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.2)); transform: translateZ(5px);"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"
                                                />
                                            </svg>
                                        </div>
                                        <h3
                                            class="ml-4 text-2xl font-extrabold text-gray-900 transform-gpu transition-all duration-300 group-hover:text-blue-600"
                                            style="text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); transform: translateZ(5px);"
                                        >
                                            Gestion Unifiée des Créances
                                        </h3>
                                    </div>
                                    <p class="relative mb-4 text-gray-700 leading-relaxed" style="transform: translateZ(5px);">
                                        Affichage simultané des <strong class="text-blue-600 font-bold">créances manuelles et calculées</strong> dans une vue
                                        unique
                                    </p>
                                    <ul class="relative space-y-3 text-sm text-gray-700" style="transform: translateZ(5px);">
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">📋</span>
                                            <span class="pt-0.5">Créances manuelles (Suivi personnalisé)</span>
                                        </li>
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">🧮</span>
                                            <span class="pt-0.5">Créances calculées (Depuis factures)</span>
                                        </li>
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">👁️</span>
                                            <span class="pt-0.5">Distinction claire par source</span>
                                        </li>
                                    </ul>
                                </div>

                                <!-- Feature 2: Paiements Intégrés -->
                                <div
                                    class="group relative transform-gpu rounded-2xl border-2 border-white/30 bg-white/95 p-7 shadow-2xl backdrop-blur-sm transition-all duration-500 hover:-translate-y-4 hover:scale-105 hover:-rotate-1"
                                    style="transform-style: preserve-3d; box-shadow: 0 20px 40px -10px rgba(147, 51, 234, 0.2), 0 0 0 1px rgba(255, 255, 255, 0.5), inset 0 1px 0 rgba(255, 255, 255, 0.9), inset 0 -1px 0 rgba(0, 0, 0, 0.05);"
                                >
                                        <div
                                            class="absolute inset-0 rounded-2xl bg-gradient-to-br from-purple-400/0 via-purple-400/10 to-pink-400/0 opacity-0 transition-opacity duration-500 group-hover:opacity-100 pointer-events-none"
                                            style="transform: translateZ(-1px);"
                                        ></div>
                                    <div class="relative mb-5 flex items-center" style="transform: translateZ(10px);">
                                        <div
                                            class="relative rounded-xl bg-gradient-to-br from-purple-500 via-purple-600 to-pink-600 p-4 shadow-xl transform-gpu transition-all duration-500 group-hover:scale-110 group-hover:rotate-6"
                                            style="transform-style: preserve-3d; box-shadow: 0 15px 35px -5px rgba(147, 51, 234, 0.4), inset 0 2px 0 rgba(255, 255, 255, 0.3), inset 0 -2px 0 rgba(0, 0, 0, 0.2);"
                                        >
                                            <div
                                                class="absolute top-1 left-1 h-3 w-3 rounded-full bg-white/40 blur-sm"
                                                style="transform: translateZ(5px);"
                                            ></div>
                                            <svg
                                                class="relative h-7 w-7 text-white drop-shadow-lg"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                                style="filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.2)); transform: translateZ(5px);"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"
                                                />
                                            </svg>
                                        </div>
                                        <h3
                                            class="ml-4 text-2xl font-extrabold text-gray-900 transform-gpu transition-all duration-300 group-hover:text-purple-600"
                                            style="text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); transform: translateZ(5px);"
                                        >
                                            Paiements Intégrés
                                        </h3>
                                    </div>
                                    <p class="relative mb-4 text-gray-700 leading-relaxed" style="transform: translateZ(5px);">
                                        Enregistrement de paiements sur <strong class="text-purple-600 font-bold">créances manuelles et calculées</strong> avec
                                        mise à jour automatique
                                    </p>
                                    <ul class="relative space-y-3 text-sm text-gray-700" style="transform: translateZ(5px);">
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">💰</span>
                                            <span class="pt-0.5">Paiements partiels et complets</span>
                                        </li>
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">🔄</span>
                                            <span class="pt-0.5">Mise à jour automatique du solde restant</span>
                                        </li>
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">📊</span>
                                            <span class="pt-0.5">Historique complet des paiements</span>
                                        </li>
                                    </ul>
                                </div>

                                <!-- Feature 3: Synchronisation Caisse -->
                                <div
                                    class="group relative transform-gpu rounded-2xl border-2 border-white/30 bg-white/95 p-7 shadow-2xl backdrop-blur-sm transition-all duration-500 hover:-translate-y-4 hover:scale-105 hover:rotate-1"
                                    style="transform-style: preserve-3d; box-shadow: 0 20px 40px -10px rgba(34, 197, 94, 0.2), 0 0 0 1px rgba(255, 255, 255, 0.5), inset 0 1px 0 rgba(255, 255, 255, 0.9), inset 0 -1px 0 rgba(0, 0, 0, 0.05);"
                                >
                                    <div
                                        class="absolute inset-0 rounded-2xl bg-gradient-to-br from-green-400/0 via-green-400/10 to-emerald-400/0 opacity-0 transition-opacity duration-500 group-hover:opacity-100 pointer-events-none"
                                        style="transform: translateZ(-1px);"
                                    ></div>
                                    <div class="relative mb-5 flex items-center" style="transform: translateZ(10px);">
                                        <div
                                            class="relative rounded-xl bg-gradient-to-br from-green-500 via-emerald-600 to-teal-600 p-4 shadow-xl transform-gpu transition-all duration-500 group-hover:scale-110 group-hover:rotate-6"
                                            style="transform-style: preserve-3d; box-shadow: 0 15px 35px -5px rgba(34, 197, 94, 0.4), inset 0 2px 0 rgba(255, 255, 255, 0.3), inset 0 -2px 0 rgba(0, 0, 0, 0.2);"
                                        >
                                            <div
                                                class="absolute top-1 left-1 h-3 w-3 rounded-full bg-white/40 blur-sm"
                                                style="transform: translateZ(5px);"
                                            ></div>
                                            <svg
                                                class="relative h-7 w-7 text-white drop-shadow-lg"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                                style="filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.2)); transform: translateZ(5px);"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                                />
                                            </svg>
                                        </div>
                                        <h3
                                            class="ml-4 text-2xl font-extrabold text-gray-900 transform-gpu transition-all duration-300 group-hover:text-green-600"
                                            style="text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); transform: translateZ(5px);"
                                        >
                                            Synchronisation Caisse
                                        </h3>
                                    </div>
                                    <p class="relative mb-4 text-gray-700 leading-relaxed" style="transform: translateZ(5px);">
                                        Mise à jour <strong class="text-green-600 font-bold">automatique et instantanée</strong> du solde de caisse après
                                        chaque paiement
                                    </p>
                                    <ul class="relative space-y-3 text-sm text-gray-700" style="transform: translateZ(5px);">
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">⚡</span>
                                            <span class="pt-0.5">Actualisation en temps réel</span>
                                        </li>
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">💵</span>
                                            <span class="pt-0.5">Encaissement automatique dans la caisse</span>
                                        </li>
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">📈</span>
                                            <span class="pt-0.5">Traçabilité complète des mouvements</span>
                                        </li>
                                    </ul>
                                </div>

                                <!-- Feature 4: Vue Complète par Client -->
                                <div
                                    class="group relative transform-gpu rounded-2xl border-2 border-white/30 bg-white/95 p-7 shadow-2xl backdrop-blur-sm transition-all duration-500 hover:-translate-y-4 hover:scale-105 hover:-rotate-1"
                                    style="transform-style: preserve-3d; box-shadow: 0 20px 40px -10px rgba(249, 115, 22, 0.2), 0 0 0 1px rgba(255, 255, 255, 0.5), inset 0 1px 0 rgba(255, 255, 255, 0.9), inset 0 -1px 0 rgba(0, 0, 0, 0.05);"
                                >
                                    <div
                                        class="absolute inset-0 rounded-2xl bg-gradient-to-br from-orange-400/0 via-orange-400/10 to-red-400/0 opacity-0 transition-opacity duration-500 group-hover:opacity-100 pointer-events-none"
                                        style="transform: translateZ(-1px);"
                                    ></div>
                                    <div class="relative mb-5 flex items-center" style="transform: translateZ(10px);">
                                        <div
                                            class="relative rounded-xl bg-gradient-to-br from-orange-500 via-red-600 to-rose-600 p-4 shadow-xl transform-gpu transition-all duration-500 group-hover:scale-110 group-hover:rotate-6"
                                            style="transform-style: preserve-3d; box-shadow: 0 15px 35px -5px rgba(249, 115, 22, 0.4), inset 0 2px 0 rgba(255, 255, 255, 0.3), inset 0 -2px 0 rgba(0, 0, 0, 0.2);"
                                        >
                                            <div
                                                class="absolute top-1 left-1 h-3 w-3 rounded-full bg-white/40 blur-sm"
                                                style="transform: translateZ(5px);"
                                            ></div>
                                            <svg
                                                class="relative h-7 w-7 text-white drop-shadow-lg"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                                style="filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.2)); transform: translateZ(5px);"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"
                                                />
                                            </svg>
                                        </div>
                                        <h3
                                            class="ml-4 text-2xl font-extrabold text-gray-900 transform-gpu transition-all duration-300 group-hover:text-orange-600"
                                            style="text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); transform: translateZ(5px);"
                                        >
                                            Vue Complète par Client
                                        </h3>
                                    </div>
                                    <p class="relative mb-4 text-gray-700 leading-relaxed" style="transform: translateZ(5px);">
                                        Visualisation consolidée de <strong class="text-orange-600 font-bold">toutes les créances</strong> par client avec
                                        montants totaux
                                    </p>
                                    <ul class="relative space-y-3 text-sm text-gray-700" style="transform: translateZ(5px);">
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">👥</span>
                                            <span class="pt-0.5">Agrégation manuelles + calculées</span>
                                        </li>
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">📊</span>
                                            <span class="pt-0.5">Montant total et nombre d'échéances</span>
                                        </li>
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">🔍</span>
                                            <span class="pt-0.5">Filtres avancés par type et montant</span>
                                        </li>
                                    </ul>
                                </div>

                                <!-- Feature 5: Créances Soldées -->
                                <div
                                    class="group relative transform-gpu rounded-2xl border-2 border-white/30 bg-white/95 p-7 shadow-2xl backdrop-blur-sm transition-all duration-500 hover:-translate-y-4 hover:scale-105 hover:rotate-1"
                                    style="transform-style: preserve-3d; box-shadow: 0 20px 40px -10px rgba(99, 102, 241, 0.2), 0 0 0 1px rgba(255, 255, 255, 0.5), inset 0 1px 0 rgba(255, 255, 255, 0.9), inset 0 -1px 0 rgba(0, 0, 0, 0.05);"
                                >
                                    <div
                                        class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400/0 via-indigo-400/10 to-blue-400/0 opacity-0 transition-opacity duration-500 group-hover:opacity-100 pointer-events-none"
                                        style="transform: translateZ(-1px);"
                                    ></div>
                                    <div class="relative mb-5 flex items-center" style="transform: translateZ(10px);">
                                        <div
                                            class="relative rounded-xl bg-gradient-to-br from-indigo-500 via-indigo-600 to-blue-600 p-4 shadow-xl transform-gpu transition-all duration-500 group-hover:scale-110 group-hover:rotate-6"
                                            style="transform-style: preserve-3d; box-shadow: 0 15px 35px -5px rgba(99, 102, 241, 0.4), inset 0 2px 0 rgba(255, 255, 255, 0.3), inset 0 -2px 0 rgba(0, 0, 0, 0.2);"
                                        >
                                            <div
                                                class="absolute top-1 left-1 h-3 w-3 rounded-full bg-white/40 blur-sm"
                                                style="transform: translateZ(5px);"
                                            ></div>
                                            <svg
                                                class="relative h-7 w-7 text-white drop-shadow-lg"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                                style="filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.2)); transform: translateZ(5px);"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                                />
                                            </svg>
                                        </div>
                                        <h3
                                            class="ml-4 text-2xl font-extrabold text-gray-900 transform-gpu transition-all duration-300 group-hover:text-indigo-600"
                                            style="text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); transform: translateZ(5px);"
                                        >
                                            Créances Soldées
                                        </h3>
                                    </div>
                                    <p class="relative mb-4 text-gray-700 leading-relaxed" style="transform: translateZ(5px);">
                                        Suivi complet des créances <strong class="text-indigo-600 font-bold">entièrement payées</strong> avec historique et
                                        statistiques
                                    </p>
                                    <ul class="relative space-y-3 text-sm text-gray-700" style="transform: translateZ(5px);">
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">✅</span>
                                            <span class="pt-0.5">Détection automatique du solde</span>
                                        </li>
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">📅</span>
                                            <span class="pt-0.5">Délai de règlement calculé</span>
                                        </li>
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">📈</span>
                                            <span class="pt-0.5">Statistiques de recouvrement</span>
                                        </li>
                                    </ul>
                                </div>

                                <!-- Feature 6: Tous les Onglets Améliorés -->
                                <div
                                    class="group relative transform-gpu rounded-2xl border-2 border-white/30 bg-white/95 p-7 shadow-2xl backdrop-blur-sm transition-all duration-500 hover:-translate-y-4 hover:scale-105 hover:-rotate-1"
                                    style="transform-style: preserve-3d; box-shadow: 0 20px 40px -10px rgba(20, 184, 166, 0.2), 0 0 0 1px rgba(255, 255, 255, 0.5), inset 0 1px 0 rgba(255, 255, 255, 0.9), inset 0 -1px 0 rgba(0, 0, 0, 0.05);"
                                >
                                    <div
                                        class="absolute inset-0 rounded-2xl bg-gradient-to-br from-teal-400/0 via-teal-400/10 to-cyan-400/0 opacity-0 transition-opacity duration-500 group-hover:opacity-100 pointer-events-none"
                                        style="transform: translateZ(-1px);"
                                    ></div>
                                    <div class="relative mb-5 flex items-center" style="transform: translateZ(10px);">
                                        <div
                                            class="relative rounded-xl bg-gradient-to-br from-teal-500 via-cyan-600 to-blue-600 p-4 shadow-xl transform-gpu transition-all duration-500 group-hover:scale-110 group-hover:rotate-6"
                                            style="transform-style: preserve-3d; box-shadow: 0 15px 35px -5px rgba(20, 184, 166, 0.4), inset 0 2px 0 rgba(255, 255, 255, 0.3), inset 0 -2px 0 rgba(0, 0, 0, 0.2);"
                                        >
                                            <div
                                                class="absolute top-1 left-1 h-3 w-3 rounded-full bg-white/40 blur-sm"
                                                style="transform: translateZ(5px);"
                                            ></div>
                                            <svg
                                                class="relative h-7 w-7 text-white drop-shadow-lg"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                                style="filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.2)); transform: translateZ(5px);"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"
                                                />
                                            </svg>
                                        </div>
                                        <h3
                                            class="ml-4 text-2xl font-extrabold text-gray-900 transform-gpu transition-all duration-300 group-hover:text-teal-600"
                                            style="text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); transform: translateZ(5px);"
                                        >
                                            Tous les Onglets Améliorés
                                        </h3>
                                    </div>
                                    <p class="relative mb-4 text-gray-700 leading-relaxed" style="transform: translateZ(5px);">
                                        Intégration complète dans <strong class="text-teal-600 font-bold">tous les modules</strong> de gestion des créances
                                    </p>
                                    <ul class="relative space-y-3 text-sm text-gray-700" style="transform: translateZ(5px);">
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">📊</span>
                                            <span class="pt-0.5">Échéances : Vue unifiée</span>
                                        </li>
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">🚨</span>
                                            <span class="pt-0.5">Recouvrement : Toutes créances</span>
                                        </li>
                                        <li class="flex items-start transform-gpu transition-transform duration-300 hover:translate-x-1">
                                            <span class="mr-3 text-2xl">💳</span>
                                            <span class="pt-0.5">Paiements : Historique complet</span>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <!-- Footer avec call-to-action avec effet 3D -->
                            <div class="relative mt-10 text-center" style="transform: translateZ(10px);">
                                <div
                                    class="group relative inline-flex transform-gpu items-center rounded-2xl bg-gradient-to-r from-blue-600 via-purple-600 to-pink-600 px-8 py-4 font-bold text-white shadow-2xl transition-all duration-500 hover:scale-110 hover:shadow-3xl"
                                    style="transform-style: preserve-3d; box-shadow: 0 20px 60px -10px rgba(0, 0, 0, 0.4), 0 0 0 1px rgba(255, 255, 255, 0.1), inset 0 2px 0 rgba(255, 255, 255, 0.4), inset 0 -2px 0 rgba(0, 0, 0, 0.3);"
                                >
                                    <!-- Effet de brillance animé au survol -->
                                    <div
                                        class="absolute inset-0 rounded-2xl bg-gradient-to-r from-transparent via-white/30 to-transparent opacity-0 transition-opacity duration-500 group-hover:opacity-100 pointer-events-none"
                                        style="animation: shimmer 2s infinite; transform: translateX(-100%) skewX(-25deg);"
                                    ></div>
                                    <svg
                                        class="relative mr-3 h-6 w-6 transform-gpu transition-transform duration-500 group-hover:translate-x-2"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        style="filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.3)); transform: translateZ(5px);"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                    </svg>
                                    <span class="relative text-lg" style="transform: translateZ(5px); text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);">
                                        Testez les nouvelles fonctionnalités dans "Gestion des Créances"
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>

        <!-- Floating Windows -->
        <FloatingWindow
            v-for="(win, i) in windows"
            :key="i"
            v-bind="win"
            :title="win.title"
            :viewName="win.viewName"
            :x="win.x"
            :y="win.y"
            :minimized="win.minimized"
            :maximized="win.maximized"
            :index="i"
            :isActive="activeWindowIndex === i"
            :otherWindowsPositions="otherWindowsPositions(i)"
            @close="closeWindow(i)"
            @minimize="minimizeWindow(i)"
            @restore="restoreWindow(i)"
            @toggle-maximize="toggleMaximize(i)"
            @bringToFront="bringToFront(i)"
            @updatePosition="updateWindowPosition(i, $event)"
        />

        <!-- Toast Component -->
        <Toast />

        <!-- Barre des vignettes -->
        <div class="fixed bottom-0 left-0 z-[60] flex w-full space-x-2 overflow-x-auto border-t border-gray-300 bg-gray-100 p-2" v-if="windows.length > 0">
            <div
                v-for="(win, i) in windows"
                :key="win.title + '-thumb'"
                @click="win.minimized ? restoreWindow(i) : bringToFront(i)"
                :title="win.minimized ? 'Cliquer pour restaurer ' + win.title : win.title"
                :class="[
                    'flex min-w-[120px] cursor-pointer items-center space-x-2 rounded bg-white px-3 py-1 shadow hover:bg-green-200',
                    activeWindowIndex === i ? 'ring-2 ring-green-500' : '',
                    win.minimized ? 'border border-orange-300 bg-orange-50' : '',
                ]"
            >
                <span>🗂️</span>
                <span class="truncate">{{ win.title }}</span>
                <button @click.stop="closeWindow(i)" class="rounded px-1 font-bold text-red-500 hover:text-red-700" title="Fermer la fenêtre">
                    ×
                </button>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import FloatingWindow from '@/components/ui/FloatingWindow.vue';
import TableauBordCommercial from '@/components/viewsExSafe/TableauBordCommercial.vue';
import TableauBordVendeur from '@/components/viewsExSafe/TableauBordVendeur.vue';
import axiosInstance from '@/lib/axios';
import { redirectTo } from '@/utils/url';
import { usePage, router } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, ref } from 'vue';
import { useMenuFilter } from '../composables/usePermissions';

interface MenuItemType {
    label: string;
    children: (string | MenuItemType)[];
}

// Récupérer les informations de l'utilisateur connecté
const page = usePage();
const user = computed(() => page.props.auth?.user);
const userName = computed(() => user.value?.name || 'Utilisateur');

// Vérifier si l'utilisateur est un commercial
const isCommercial = computed(() => {
    const authenticatableType = user.value?.authenticatable_type;
    return authenticatableType === 'App\\Models\\Commercial';
});

// Vérifier si l'utilisateur est un vendeur
const isVendeur = computed(() => {
    const authenticatableType = user.value?.authenticatable_type;
    return authenticatableType === 'App\\Models\\Vendeur';
});

// Système de permissions
const { filterMenuItems, canView, initializeFromProps } = useMenuFilter();

// Type de connexion à la base de données
const dbConnectionType = ref<'sqlite' | 'mysql'>('sqlite');

// Nom de l'entreprise
const entrepriseNom = ref<string>('');

// Charger le nom de l'entreprise depuis l'API
const loadEntrepriseNom = async () => {
    try {
        const response = await axiosInstance.get('/entreprise');
        if (response.data && response.data.nom) {
            entrepriseNom.value = response.data.nom;
        }
    } catch (error) {
        console.warn('Impossible de charger le nom de l\'entreprise:', error);
    }
};

// Charger le type de connexion depuis l'API
const loadDatabaseConnectionType = async () => {
    try {
        const response = await axiosInstance.get('/api/database-settings');
        if (response.data.success && response.data.config) {
            dbConnectionType.value = response.data.config.type || 'sqlite';
        }
    } catch (error) {
        console.warn('Impossible de charger le type de connexion:', error);
        // Par défaut, SQLite
        dbConnectionType.value = 'sqlite';
    }
};

// Initialiser authenticatable_type depuis les props Inertia dès le chargement
if (user.value) {
    initializeFromProps(user.value);
}

// Charger les données au montage
onMounted(() => {
    loadEntrepriseNom();
    loadDatabaseConnectionType();
});

// Fonction de debug pour les permissions
const debugPermissions = async () => {
    console.log('🔍 Début du debug des permissions...');
    console.log('🔄 Rechargement de la page pour appliquer les corrections...');
    window.location.reload();
};

const currentPath = ref<string[]>();
function updatePath(...segments: string[]) {
    currentPath.value = segments;
}

// Fonction de déconnexion
async function deconnexion() {
    if (confirm('🚪 Voulez-vous vraiment vous déconnecter ?')) {
        try {
            await axiosInstance.post('/logout');
            redirectTo('/login');
        } catch (error) {
            console.error('Erreur lors de la déconnexion:', error);
            // Même en cas d'erreur, rediriger vers la page de connexion
            redirectTo('/login');
        }
    }
}

function bringToFront(index: number) {
    // Mettre à jour l'index de la fenêtre active
    activeWindowIndex.value = index;

    // Réordonner les fenêtres pour que la fenêtre active soit à la fin du tableau
    if (index !== windows.value.length - 1) {
        const win = windows.value.splice(index, 1)[0];
        windows.value.push(win);
        activeWindowIndex.value = windows.value.length - 1;
    }

    // Forcer la mise à jour du DOM
    nextTick(() => {
        // S'assurer que la fenêtre est bien au premier plan
        const windowElements = document.querySelectorAll('.floating-window');
        windowElements.forEach((el, i) => {
            if (i === activeWindowIndex.value) {
                (el as HTMLElement).style.zIndex = '1000';
            } else {
                (el as HTMLElement).style.zIndex = '100';
            }
        });
    });

    // Ajouter un délai pour s'assurer que le z-index est bien appliqué
    setTimeout(() => {
        if (activeWindowIndex.value !== null) {
            const activeWindow = document.querySelector(`.floating-window:nth-child(${activeWindowIndex.value + 1})`) as HTMLElement;
            if (activeWindow) {
                activeWindow.style.zIndex = '1000';
            }
        }
    }, 10);
}

function updateWindowPosition(index: number, pos: { x: number; y: number }) {
    if (windows.value[index]) {
        windows.value[index].x = pos.x;
        windows.value[index].y = pos.y;
    }
}

function closeWindow(index: number) {
    windows.value.splice(index, 1);
    // Réajuster l'index de la fenêtre active
    if (activeWindowIndex.value === index) {
        activeWindowIndex.value = windows.value.length > 0 ? windows.value.length - 1 : null;
    } else if (activeWindowIndex.value !== null && activeWindowIndex.value > index) {
        activeWindowIndex.value--;
    }
}

const openMenuIndex = ref<number | null>(null);

const zIndexCounter = ref(200);
const windows = ref<
    {
        title: string;
        viewName: string;
        minimized?: boolean;
        maximized?: boolean;
        x: number;
        y: number;
    }[]
>([]);

const activeWindowIndex = ref<number | null>(null);

function openWindow(title: string, viewName: string) {
    if (!viewName) return;
    if (viewName.startsWith('route:')) {
        router.visit((window as any).route(viewName.slice(6)));
        return;
    }
    if (viewName.startsWith('/')) {
        router.visit(viewName);
        return;
    }
    if (windows.value.find((w) => w.title === title)) return;
    const offset = 40 * windows.value.length;
    const screenWidth = window.innerWidth;
    const screenHeight = window.innerHeight;
    const baseX = 100 + offset;
    const baseY = 100 + offset;
    windows.value.push({
        title,
        viewName,
        minimized: false,
        maximized: false,
        x: baseX % (screenWidth - 500),
        y: baseY % (screenHeight - 300),
    });
    bringToFront(windows.value.length - 1);
}

function minimizeWindow(index: number) {
    windows.value[index].minimized = true;
    if (activeWindowIndex.value === index) {
        activeWindowIndex.value = null;
    }
}

function restoreWindow(index: number) {
    windows.value[index].minimized = false;
    bringToFront(index);
}

function toggleMaximize(index: number) {
    windows.value[index].maximized = !windows.value[index].maximized;
    bringToFront(index);
}

// Prépare la liste des autres fenêtres pour le snap (exclut la fenêtre courante)
function otherWindowsPositions(currentIndex: number) {
    return windows.value
        .filter((_, i) => i !== currentIndex && !windows.value[i].minimized && !windows.value[i].maximized)
        .map((w) => ({
            x: w.x,
            y: w.y,
            width: 400, // largeur fixe
            height: 300, // hauteur approximative, tu peux adapter
        }));
}

// // Exemple d'ouverture au démarrage (tu peux supprimer ou adapter)
// openWindow('Dashboard', 'DashboardView')
// openWindow('Facturation', 'FacturationView')

// ...viewMap and menuItems remain unchanged

const viewMap: Record<string, string> = {
    Villes: 'Villes',
    Agence: 'Agence',
    'Paramètre société': 'ParametreSociete',
    'Paramètre réseau': 'ParametreReseau',
    'Paramètre ROOT': 'Utilisateurs',
    'Gestion des accès': 'GestionAcces',
    'Gestion des rôles et permissions': 'GestionRolesPermissions',
    'Autres utilisateurs': 'AutresUtilisateurs',
    Import: 'Import',
    Export: 'Export',
    'Correction mappings': 'ImportMapping',
    'Mapping champs': 'MappingChamps',
    'Personnaliser interface': 'PersonnaliserInterface',
    'Pont comptable': 'PontComptable',
    'Annuler pont': 'AnnulerPont',
    'Écritures comptables GesPro': 'EcrituresComptablesGesPro',

    'Créer Clients': 'ListeClient',
    'Action Clients': 'ListeClient',
    'Afficher Clients': 'ListeClient',
    Commerciaux: 'Commerciaux',
    "Chiffre d'affaire": 'ChiffreAffaire',
    'Gestion des Créances': 'GestionCreances',
    'Saisie créance manuelle': 'SaisieCreanceManuelle',
    "Vue d'ensemble": 'VueEnsemble',
    'Indicateurs détaillés': 'IndicateursDetail',
    'Alertes critiques': 'AlertesCritiques',
    'Chiffre mensuel comptable': 'ChiffreMensuelComptable',

    'Facture vente direct': 'FactureVenteDirect',
    'Facture avoir': 'FactureAvoir',
    'Gestion des Livraisons': 'GestionLivraisons',
    'Bordereau de livraison partielle': 'BordereauLivraisonPartielle',
    'Suivi des livraisons': 'SuiviLivraisons',
    'Conversion bordereau → facture': 'ConversionBLFacture',
    Transporteurs: 'Transporteur',
    'Action Facture': 'ConsultFacture',
    'Afficher Facture': 'ConsultFacture',
    'Action Proforma': 'ConsultProforma',
    'Afficher Proforma': 'ConsultProforma',
    'Action Avoir': 'ConsultAvoir',
    'Afficher Avoir': 'ConsultAvoir',
    'Action Bon de commande': 'ConsultBonCommande',
    'Afficher Bon de commande': 'ConsultBonCommande',
    'Créer Bon de commande': 'ConsultBonCommande',
    // 'Règlement': 'ConsultReglement',
    'Saisie des règles*': 'SaisieRegles',
    'B. commande': 'BonCommande',
    'Créer Proforma': 'Proforma',
    Vendeur: 'ParamVendeur',
    // 'Code facture': 'ParamCodeFacture',
    // 'Facturier': 'ParamFacturier',
    // 'Catégorie comptable': 'ParamCategorieComptable',
    'Taux TVA': 'ParamTauxTVA',
    'Taux precompte': 'TauxPrecompte',
    'Taux remise': 'ParamTauxRemise',
    'Types règlement': 'ModePaiement',
    'Type avoir': 'ParamTypeAvoir',
    Conditionnement: 'Conditionnement',
    // 'Lieu de livraison': 'ParamLieuLivraison',
    // 'Paramètres par défaut': 'ParametresParDefaut',
    'Écritures comptables GesCom': 'EcrituresComptablesGesCom',
    'Paramètres comptables GesCom': 'ParametresComptablesGesCom',
    'Paramètres comptables': 'ParametresComptables',
    'Gestion Comptes Standards': 'GestionComptesStandards',
    'Paramètres facturation': 'ParametresFacturation',
    'Format de facturation': 'BillingFormats',

    'Créer Familles articles': 'CategoriesArticlesForm',
    'Créer Articles': 'ListeArticle',
    'Action Familles articles': 'CategoriesArticlesForm',
    'Action Articles': 'ListeArticle',
    'Afficher Familles articles': 'CategoriesArticlesForm',
    'Afficher Articles': 'ListeArticle',
    // "Types d'éléments et comptes": 'TypesElementsComptes',
    'Créer Entrée stock': 'EntreeStock',
    'Créer Sortie stock': 'SortieStock',
    'Action Entrée stock': 'EntreeStock',
    'Action Sortie stock': 'SortieStock',
    'Afficher Entrée stock': 'EntreeStock',
    'Afficher Sortie stock': 'SortieStock',
    'Afficher Liste mouvements': 'ListeMouvementsEntreeSortieStock',
    'Saisie inventaire': 'SaisieInventaire',
    'Liste inventaires': 'ListeInventaires',
    // 'Saisie règles*': 'SaisieRegles',
    'Stocks par entrepôt': 'StocksParEntrepot',
    'Suivi des articles': 'SuiviDesArticles',
    // 'Alertes de stock': 'AlertesStock',

    Banque: 'Banque',
    'Clôture journalière': 'ClotureJournaliere',
    // 'Saisie avance sur achat': 'SaisieAvanceAchat',
    'Saisie encaissement': 'SaisieEncaissement',
    'Saisie décaissement': 'SaisieDecaissement',
    'Gestion mouvements caisse': 'GestionMouvementsCaisse',
    'Gestion caissiers': 'GestionCaissiers',
    Magasiniers: 'GestionMagasiniers',
    'Configuration caisses': 'ConfigurationCaisses',
    // 'Types mouvements': 'TypesMouvements',
    // 'Régularisation': 'Regularisation',
    // 'Comptes Tresorerie': 'CompteTresorerie',

    'Ordre de production': 'OrdreProduction',
    Production: 'Production',
    'Écritures comptables de production': 'EcrituresComptablesProduction',
    'Paramètres comptables GesPro': 'ParametresComptablesGesPro',
    // 'Import de données': 'Import',
};

// Menu original
const originalMenuItems: MenuItemType[] = [
    {
        label: 'Paramétrage',
        children: [
            'Villes',
            'Agence',
            'Paramètre société',
            'Paramètre réseau',
            // 'Import de données',
            {
                label: 'Paramètres utilisateurs',
                children: [
                    'Paramètre ROOT',
                    'Gestion des accès',
                    'Gestion des rôles et permissions',
                    'Commerciaux',
                    'Vendeur',
                    'Gestion caissiers',
                    'Magasiniers',
                    'Autres utilisateurs',
                ],
            },
            {
                label: 'Configuration système',
                children: ['Personnaliser interface', 'Pont comptable', 'Annuler pont', 'Mapping champs'],
            },
            {
                label: 'Configurations commerciales',
                children: ['Taux TVA', 'Taux remise', 'Types règlement', 'Type avoir', 'Taux precompte'],
            },
            {
                label: 'Configurations de stocks',
                children: ['Conditionnement'],
            },
        ],
    },
    {
        label: 'Gestion de Stock',
        children: [
            {
                label: 'Articles',
                children: [
                    {
                        label: 'Créer',
                        children: ['Créer Familles articles', 'Créer Articles'],
                    },
                    {
                        label: 'Action',
                        children: ['Action Familles articles', 'Action Articles'],
                    },
                    {
                        label: 'Afficher',
                        children: ['Afficher Familles articles', 'Afficher Articles'],
                    },
                ],
            },
            {
                label: 'Mouvements',
                children: [
                    {
                        label: 'Créer',
                        children: ['Créer Entrée stock', 'Créer Sortie stock'],
                    },
                    {
                        label: 'Action',
                        children: ['Action Entrée stock', 'Action Sortie stock'],
                    },
                    {
                        label: 'Afficher',
                        children: ['Afficher Entrée stock', 'Afficher Sortie stock', 'Afficher Liste mouvements'],
                    },
                ],
            },
            {
                label: 'Inventaire',
                children: [
                    'Saisie inventaire',
                    'Liste inventaires',
                    // 'Saisie règles*'
                ],
            },
            {
                label: 'Stocks par Entrepôt',
                children: [
                    'Stocks par entrepôt',
                    'Suivi des articles',
                    // 'Alertes de stock'
                ],
            },

            // "Types d'éléments et comptes",
        ],
    },
    {
        label: 'Gestion Commerciale',
        children: [
            {
                label: 'Clients',
                children: ['Créer Clients', 'Action Clients', 'Afficher Clients'],
            },
            {
                label: 'Ventes',
                children: [
                    {
                        label: 'Créer',
                        children: ['Facture vente direct', 'Facture avoir', 'Créer Proforma', 'B. commande'],
                    },
                    {
                        label: 'Action',
                        children: ['Action Facture', 'Action Proforma', 'Action Avoir', 'Action Bon de commande'],
                    },
                    {
                        label: 'Afficher',
                        children: ['Afficher Facture', 'Afficher Proforma', 'Afficher Avoir', 'Afficher Bon de commande'],
                    },
                ],
            },
            {
                label: 'Livraisons',
                children: ['Gestion des Livraisons', 'Conversion bordereau → facture', 'Transporteurs'],
            },
            {
                label: 'Paramètres facturation',
                children: [
                    'Paramètres facturation',
                    'Format de facturation',
                    // 'Code facture',
                    // 'Facturier',
                    // 'Catégorie comptable',
                    // 'Lieu de livraison',
                    // 'Paramètres par défaut'
                ],
            },
            {
                label: 'Comptabilité GesCom',
                children: ['Écritures comptables GesCom', 'Paramètres comptables GesCom', 'Paramètres comptables', 'Gestion Comptes Standards'],
            },
        ],
    },
    {
        label: 'Gestion Financière',
        children: [
            {
                label: 'Créances',
                children: [
                    'Gestion des Créances',
                    'Saisie créance manuelle',
                    // 'Saisie des règles*'
                ],
            },
            {
                label: 'Trésorerie',
                children: [
                    'Banque',
                    // 'Règlement',
                    'Clôture journalière',
                    // 'Saisie avance sur achat',
                    'Saisie encaissement',
                    'Saisie décaissement',
                    'Gestion mouvements caisse',
                ],
            },
            {
                label: 'Paramètres trésorerie',
                children: [
                    'Configuration caisses',
                    // 'Types mouvements', 'Régularisation', 'Comptes Tresorerie'
                ],
            },
            'Écritures Comptables',
        ],
    },
    {
        label: 'Gestion Production',
        children: [
            {
                label: 'Production',
                children: ['Ordre de production', 'Production', 'Écritures comptables de production'],
            },
            {
                label: 'Paramètres',
                children: ['Paramètres comptables GesPro'],
            },
        ],
    },
    {
        label: 'Rapports & Analyses',
        children: [
            {
                label: 'Commercial',
                children: ["Chiffre d'affaire", 'Chiffre mensuel comptable'],
            },
            {
                label: 'Financier',
                children: ['Rapport de trésorerie', 'Analyse des créances', 'Rapport de caisse'],
            },
            {
                label: 'Stock',
                children: ['État des stocks', 'Mouvements de stock', 'Valeur du stock'],
            },
            {
                label: 'Production',
                children: ['Rapport de production', 'Analyse des coûts', 'Rendement production'],
            },
        ],
    },
    {
        label: 'Utilitaires',
        children: ['Import', 'Export', 'Correction mappings', 'Sauvegarde', 'Restauration', 'Logs système'],
    },
    {
        label: 'Tableau de Bord',
        children: ["Vue d'ensemble", 'Indicateurs détaillés', 'Alertes critiques'],
    },
];

// État d'ouverture des menus (tous fermés par défaut)
const openMenus = ref(new Set<string>());

// Fonction pour basculer l'état d'un menu
const toggleMenu = (menuLabel: string) => {
    if (openMenus.value.has(menuLabel)) {
        openMenus.value.delete(menuLabel);
    } else {
        openMenus.value.add(menuLabel);
    }
};

// Menu filtré selon les permissions de l'utilisateur
const menuItems = computed(() => {
    return filterMenuItems(originalMenuItems);
});
</script>

<style scoped>
details summary::after {
    content: '▶';
    float: right;
    margin-right: 1rem;
    transition: transform 0.2s;
}

details[open] summary::after {
    transform: rotate(90deg);
}

/* Effets 3D et animations */
.perspective-1000 {
    perspective: 1000px;
}

.transform-gpu {
    transform: translateZ(0);
    will-change: transform;
}

@keyframes shimmer {
    0% {
        transform: translateX(-100%) translateY(0) skewX(-25deg);
    }
    100% {
        transform: translateX(200%) translateY(0) skewX(-25deg);
    }
}

/* Amélioration des ombres pour effet 3D */
.shadow-3xl {
    box-shadow: 0 35px 60px -12px rgba(0, 0, 0, 0.5), 0 0 0 1px rgba(255, 255, 255, 0.1), inset 0 2px 0 rgba(255, 255, 255, 0.5), inset 0 -2px 0 rgba(0, 0, 0, 0.3);
}

/* Animation de rotation subtile au survol - seulement pour les cartes de fonctionnalités */
.perspective-1000 .group:hover {
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Effet de profondeur pour les cartes - seulement dans la section des nouvelles mises à jour */
.perspective-1000 .group::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    border-radius: inherit;
    opacity: 0;
    transition: opacity 0.3s;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0) 100%);
    pointer-events: none;
    z-index: -1;
}

.perspective-1000 .group:hover::before {
    opacity: 1;
}

/* S'assurer que la sidebar est toujours cliquable */
aside {
    z-index: 50 !important;
}

/* S'assurer que les éléments details/summary dans la sidebar sont cliquables */
aside details,
aside summary {
    pointer-events: auto !important;
    z-index: 1;
}

/* Éviter que les transformations 3D n'affectent la sidebar */
aside * {
    transform-style: flat !important;
}

/* S'assurer qu'aucun élément de la section principale ne bloque la sidebar */
.perspective-1000 {
    z-index: 1;
}
</style>
