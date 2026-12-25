<template>
    <div class="min-h-screen bg-gradient-to-br from-green-50 to-orange-50">
        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-50 flex h-screen flex-col overflow-hidden border-r border-emerald-950/50 bg-gradient-to-b from-slate-900 via-slate-900 to-emerald-950 text-slate-200 shadow-2xl transition-[width] duration-300 ease-out"
            :class="sidebarCollapsed ? 'w-20' : 'w-72'"
        >
            <!-- Marque -->
            <div class="flex items-center gap-3 border-b border-white/10 px-3 py-4" :class="sidebarCollapsed ? 'flex-col gap-2 px-2' : ''">
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-400 to-teal-600 text-white shadow-lg ring-1 shadow-emerald-950/40 ring-white/20"
                >
                    <Building2 class="h-5 w-5" />
                </div>

                <div v-if="!sidebarCollapsed" class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold text-white" :title="entrepriseNomCourt">
                        {{ entrepriseNomCourt || 'Exceltax' }}
                    </p>
                    <p class="truncate text-[10px] font-semibold tracking-widest text-emerald-200/70 uppercase">ExcelTax Safe</p>
                </div>

                <button
                    type="button"
                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/5 text-slate-300 ring-1 ring-white/10 transition-colors hover:bg-white/10 hover:text-white"
                    :title="sidebarCollapsed ? 'Déployer le menu' : 'Réduire le menu'"
                    :aria-label="sidebarCollapsed ? 'Déployer le menu' : 'Réduire le menu'"
                    @click="toggleSidebar"
                >
                    <PanelLeftOpen v-if="sidebarCollapsed" class="h-4 w-4" />
                    <PanelLeftClose v-else class="h-4 w-4" />
                </button>
            </div>

            <!-- Navigation -->
            <nav class="sidebar-scroll flex-1 overflow-x-hidden overflow-y-auto px-2 py-3 text-sm">
                <ul class="space-y-1">
                    <li v-for="(menu, index) in menuItems" :key="index">
                        <button
                            type="button"
                            class="group flex w-full items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition-colors"
                            :class="[
                                openMenus.has(menu.label) && !sidebarCollapsed
                                    ? 'bg-white/10 text-white shadow-inner ring-1 ring-white/10'
                                    : 'text-slate-300 hover:bg-white/5 hover:text-white',
                                sidebarCollapsed ? 'justify-center px-0' : '',
                            ]"
                            :title="sidebarCollapsed ? menu.label : undefined"
                            :aria-expanded="openMenus.has(menu.label)"
                            @click="gererClicMenu(menu.label)"
                        >
                            <component
                                :is="getMenuIcon(menu.label)"
                                class="h-[18px] w-[18px] shrink-0 transition-colors"
                                :class="openMenus.has(menu.label) ? 'text-emerald-300' : 'text-slate-400 group-hover:text-emerald-300'"
                            />
                            <span v-if="!sidebarCollapsed" class="flex-1 truncate text-left text-[13px]">{{ menu.label }}</span>
                            <ChevronDown
                                v-if="!sidebarCollapsed"
                                class="h-4 w-4 shrink-0 text-slate-500 transition-transform duration-200"
                                :class="openMenus.has(menu.label) ? 'rotate-0 text-emerald-300' : '-rotate-90'"
                            />
                        </button>

                        <ul v-if="!sidebarCollapsed && openMenus.has(menu.label)" class="mt-1 ml-3 space-y-0.5 border-l border-white/10 pl-2">
                            <template v-for="(item, i) in menu.children" :key="i">
                                <li v-if="typeof item === 'string' && canView(item)">
                                    <button
                                        type="button"
                                        class="group flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-[13px] transition-colors"
                                        :class="
                                            estActif(item)
                                                ? 'bg-emerald-500/15 font-semibold text-emerald-200'
                                                : 'text-slate-300 hover:bg-white/5 hover:text-white'
                                        "
                                        @mouseenter="preloadWindowView(item)"
                                        @focus="preloadWindowView(item)"
                                        @click="openWindow(item, viewMap[item])"
                                    >
                                        <span
                                            class="h-1.5 w-1.5 shrink-0 rounded-full transition-colors"
                                            :class="estActif(item) ? 'bg-emerald-400' : 'bg-slate-500 group-hover:bg-emerald-400'"
                                        ></span>
                                        <span class="truncate">{{ item }}</span>
                                    </button>
                                </li>
                                <li v-else-if="item && item.children">
                                    <button
                                        type="button"
                                        class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-[13px] font-medium transition-colors"
                                        :class="openMenus.has(item.label) ? 'text-white' : 'text-slate-200 hover:bg-white/5 hover:text-white'"
                                        @click="toggleMenu(item.label)"
                                    >
                                        <ChevronRight
                                            class="h-3.5 w-3.5 shrink-0 text-slate-500 transition-transform duration-200"
                                            :class="openMenus.has(item.label) ? 'rotate-90 text-emerald-300' : ''"
                                        />
                                        <span class="flex-1 truncate">{{ item.label }}</span>
                                    </button>
                                    <ul v-if="openMenus.has(item.label)" class="mt-0.5 space-y-0.5 pl-3">
                                        <template v-for="(child, j) in item.children || []" :key="j">
                                            <li v-if="typeof child === 'string' && canView(child)">
                                                <button
                                                    type="button"
                                                    class="group flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs transition-colors"
                                                    :class="
                                                        estActif(child)
                                                            ? 'bg-emerald-500/15 font-semibold text-emerald-200'
                                                            : 'text-slate-400 hover:bg-white/5 hover:text-white'
                                                    "
                                                    @mouseenter="preloadWindowView(child)"
                                                    @focus="preloadWindowView(child)"
                                                    @click="openWindow(child, viewMap[child], viewPropsMap[child])"
                                                >
                                                    <span
                                                        class="h-1 w-1 shrink-0 rounded-full transition-colors"
                                                        :class="estActif(child) ? 'bg-emerald-400' : 'bg-slate-600 group-hover:bg-emerald-400'"
                                                    ></span>
                                                    <span class="truncate">{{ child }}</span>
                                                </button>
                                            </li>
                                            <li v-else-if="child && child.children">
                                                <button
                                                    type="button"
                                                    class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs font-medium transition-colors"
                                                    :class="
                                                        openMenus.has(child.label) ? 'text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white'
                                                    "
                                                    @click="toggleMenu(child.label)"
                                                >
                                                    <ChevronRight
                                                        class="h-3 w-3 shrink-0 text-slate-500 transition-transform duration-200"
                                                        :class="openMenus.has(child.label) ? 'rotate-90 text-emerald-300' : ''"
                                                    />
                                                    <span class="flex-1 truncate">{{ child.label }}</span>
                                                </button>
                                                <ul v-if="openMenus.has(child.label)" class="mt-0.5 space-y-0.5 pl-3">
                                                    <template v-for="(grandChild, k) in child.children || []" :key="k">
                                                        <li v-if="typeof grandChild === 'string' && canView(grandChild)">
                                                            <button
                                                                type="button"
                                                                class="group flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs transition-colors"
                                                                :class="
                                                                    estActif(grandChild)
                                                                        ? 'bg-emerald-500/15 font-semibold text-emerald-200'
                                                                        : 'text-slate-400 hover:bg-white/5 hover:text-white'
                                                                "
                                                                @mouseenter="preloadWindowView(grandChild)"
                                                                @focus="preloadWindowView(grandChild)"
                                                                @click="openWindow(grandChild, viewMap[grandChild], viewPropsMap[grandChild])"
                                                            >
                                                                <span
                                                                    class="h-1 w-1 shrink-0 rounded-full transition-colors"
                                                                    :class="
                                                                        estActif(grandChild)
                                                                            ? 'bg-emerald-400'
                                                                            : 'bg-slate-600 group-hover:bg-emerald-400'
                                                                    "
                                                                ></span>
                                                                <span class="truncate">{{ grandChild }}</span>
                                                            </button>
                                                        </li>
                                                    </template>
                                                </ul>
                                            </li>
                                        </template>
                                    </ul>
                                </li>
                            </template>
                        </ul>
                    </li>
                </ul>
            </nav>

            <!-- Pied -->
            <div class="border-t border-white/10 px-3 py-3">
                <div v-if="!sidebarCollapsed" class="flex items-center justify-between text-[10px] font-medium text-slate-400">
                    <span>Version {{ appVersion }}</span>
                    <span class="inline-flex items-center gap-1 text-emerald-300">
                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-400"></span>
                        En ligne
                    </span>
                </div>
                <div v-else class="flex justify-center">
                    <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-400"></span>
                </div>
            </div>
        </aside>

        <!-- Page content -->
        <div class="transition-[margin] duration-300 ease-out" :class="sidebarCollapsed ? 'ml-20' : 'ml-72'">
            <!-- En-tête -->
            <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/85 px-5 py-3 shadow-sm backdrop-blur-xl sm:px-8">
                <div class="mx-auto flex max-w-[1600px] flex-wrap items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="hidden h-9 w-1 rounded-full bg-gradient-to-b from-emerald-400 to-teal-600 sm:block"></div>
                        <div class="min-w-0">
                            <p class="truncate text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                                {{ currentPath?.join(' / ') || 'Accueil / Tableau de bord' }}
                            </p>
                            <p class="truncate text-lg font-bold text-slate-900">
                                {{ entrepriseNom || currentPath?.at(-1) || 'Tableau de bord' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div
                            v-if="page.props.auth?.can_view_online_users"
                            class="inline-flex items-center rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold shadow-sm"
                        >
                            <OnlineUsersBadge />
                        </div>

                        <div
                            class="hidden items-center gap-2 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600 lg:inline-flex"
                        >
                            <AppWindow class="h-3.5 w-3.5" />
                            {{ windows.length }} fenêtre(s)
                        </div>

                        <div class="flex items-center gap-2 rounded-full border border-slate-200 bg-white py-1 pr-1 pl-1.5 shadow-sm">
                            <div
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-emerald-500 to-teal-600 text-xs font-bold text-white shadow"
                            >
                                {{ userInitials }}
                            </div>
                            <div class="hidden leading-tight sm:block">
                                <p class="text-xs font-bold text-slate-800">{{ userName }}</p>
                                <p class="text-[10px] text-slate-400">Connecté</p>
                            </div>
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-blue-50 text-blue-600 transition-colors hover:bg-blue-100"
                                title="Debug permissions"
                                aria-label="Debug permissions"
                                @click="debugPermissions"
                            >
                                <SearchCheck class="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-rose-50 text-rose-600 transition-colors hover:bg-rose-100"
                                title="Se déconnecter"
                                aria-label="Se déconnecter"
                                @click="deconnexion"
                            >
                                <LogOut class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Contenu -->
            <main class="mx-auto max-w-[1600px] space-y-8 p-5 pb-28 sm:p-8 sm:pb-32">
                <!-- Tableaux de bord dédiés -->
                <TableauBordCommercial v-if="isCommercial" />
                <TableauBordVendeur v-else-if="isVendeur" />

                <!-- Page d'accueil complète -->
                <template v-else>
                    <!-- Bannière d'accueil -->
                    <section
                        class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-emerald-950 to-teal-900 p-7 text-white shadow-2xl shadow-emerald-950/20 sm:p-10"
                    >
                        <div class="pointer-events-none absolute -top-28 -right-20 h-80 w-80 rounded-full bg-emerald-400/15 blur-3xl"></div>
                        <div class="pointer-events-none absolute -bottom-32 -left-20 h-80 w-80 rounded-full bg-teal-300/10 blur-3xl"></div>
                        <div
                            class="pointer-events-none absolute top-1/3 left-1/2 h-64 w-64 rounded-full border border-white/5"
                            aria-hidden="true"
                        ></div>

                        <div class="relative grid gap-8 lg:grid-cols-[1fr_300px] lg:items-center">
                            <div>
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <span
                                        class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-[11px] font-bold tracking-wider uppercase ring-1 ring-white/20"
                                    >
                                        <span class="h-2 w-2 animate-pulse rounded-full bg-lime-300"></span>
                                        Espace de travail
                                    </span>
                                    <span
                                        class="rounded-full bg-white/10 px-3 py-1.5 text-[11px] font-bold tracking-wider uppercase ring-1 ring-white/20"
                                    >
                                        v {{ appVersion }}
                                    </span>
                                </div>

                                <h1 class="mt-6 text-3xl leading-tight font-black tracking-tight sm:text-5xl">
                                    Bonjour,
                                    <span class="bg-gradient-to-r from-emerald-300 to-teal-200 bg-clip-text text-transparent">
                                        {{ userName.split(' ')[0] }}
                                    </span>
                                    <span class="animate-wave-hand inline-block origin-bottom-right">👋</span>
                                </h1>
                                <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">
                                    Votre environnement Exceltax Manager 360 est prêt. Accédez à vos modules, suivez l’activité de l’équipe et
                                    découvrez les dernières améliorations apportées à votre espace.
                                </p>

                                <div class="mt-7 flex flex-wrap items-center gap-3">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-emerald-900 shadow-lg transition-transform hover:-translate-y-0.5"
                                        @mouseenter="preloadWindowView('Suivi de livraison')"
                                        @focus="preloadWindowView('Suivi de livraison')"
                                        @click="openWindow('Suivi de livraison', viewMap['Suivi de livraison'])"
                                    >
                                        <Truck class="h-4 w-4" />
                                        Ouvrir le suivi de livraison
                                        <ArrowUpRight class="h-4 w-4" />
                                    </button>
                                    <a
                                        href="#nouveautes"
                                        class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-5 py-3 text-sm font-bold text-white ring-1 ring-white/20 transition-colors hover:bg-white/20"
                                    >
                                        Voir les nouveautés
                                        <ChevronRight class="h-4 w-4" />
                                    </a>
                                </div>
                            </div>

                            <!-- Carte résumé -->
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-5 shadow-xl backdrop-blur-xl">
                                <div class="flex items-center gap-2 text-emerald-200">
                                    <CalendarDays class="h-4 w-4" />
                                    <span class="text-[11px] font-bold tracking-widest uppercase">Aujourd’hui</span>
                                </div>
                                <p class="mt-2 flex flex-wrap items-center gap-2 text-lg leading-snug font-bold capitalize">
                                    <span>{{ dateDuJour }}</span>
                                    <span
                                        class="inline-flex items-center gap-1 rounded-lg bg-white/10 px-2 py-0.5 text-sm font-semibold tracking-wide text-emerald-100 tabular-nums"
                                    >
                                        <Clock3 class="h-3.5 w-3.5" />
                                        {{ heureActuelle }}
                                    </span>
                                </p>

                                <div class="my-4 h-px bg-white/10"></div>

                                <div class="space-y-3 text-sm">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="text-slate-300">Modules disponibles</span>
                                        <span class="font-bold text-white">{{ menuItems.length }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="text-slate-300">Fenêtres ouvertes</span>
                                        <span class="font-bold text-white">{{ windows.length }}</span>
                                    </div>
                                    <div v-if="page.props.auth?.can_view_online_users" class="flex items-center justify-between gap-3">
                                        <span class="text-slate-300">Équipe connectée</span>
                                        <OnlineUsersBadge />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Indicateurs -->
                    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <article
                            class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div
                                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"
                                >
                                    <LayoutGrid class="h-5 w-5" />
                                </div>
                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 uppercase">Actif</span>
                            </div>
                            <p class="mt-4 text-3xl font-black text-slate-900">{{ menuItems.length }}</p>
                            <p class="text-xs font-semibold text-slate-500">Modules accessibles</p>
                        </article>

                        <article
                            class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                                    <AppWindow class="h-5 w-5" />
                                </div>
                                <span class="rounded-full bg-sky-50 px-2.5 py-1 text-[10px] font-bold text-sky-700 uppercase">Session</span>
                            </div>
                            <p class="mt-4 text-3xl font-black text-slate-900">{{ windows.length }}</p>
                            <p class="text-xs font-semibold text-slate-500">Fenêtres ouvertes</p>
                        </article>

                        <article
                            class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div
                                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100"
                                >
                                    <KeyRound class="h-5 w-5" />
                                </div>
                                <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-[10px] font-bold text-indigo-700 uppercase">Sécurisé</span>
                            </div>
                            <p class="mt-4 text-xl font-black text-slate-900">Accès contrôlés</p>
                            <p class="text-xs font-semibold text-slate-500">Permissions par rôle et par société</p>
                        </article>

                        <article
                            class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div
                                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-violet-600 ring-1 ring-violet-100"
                                >
                                    <Sparkles class="h-5 w-5" />
                                </div>
                                <span class="rounded-full bg-violet-50 px-2.5 py-1 text-[10px] font-bold text-violet-700 uppercase">Release</span>
                            </div>
                            <p class="mt-4 text-3xl font-black text-slate-900">{{ appVersionShort }}</p>
                            <p class="text-xs font-semibold text-slate-500">Version en cours</p>
                        </article>
                    </section>

                    <!-- Accès rapides -->
                    <section class="space-y-4">
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <h2 class="text-xl font-black tracking-tight text-slate-900">Accès rapides</h2>
                                <p class="mt-1 text-sm text-slate-500">Vos modules les plus utilisés, à portée de clic.</p>
                            </div>
                            <span
                                class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-slate-500 ring-1 ring-slate-200"
                            >
                                <Zap class="h-3.5 w-3.5 text-amber-500" />
                                Chargement à la demande
                            </span>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            <template v-for="item in accesRapides" :key="item.titre">
                                <button
                                    v-if="canView(item.titre) && viewMap[item.titre]"
                                    type="button"
                                    class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-left shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-emerald-300 hover:shadow-lg"
                                    @mouseenter="preloadWindowView(item.titre)"
                                    @focus="preloadWindowView(item.titre)"
                                    @click="openWindow(item.titre, viewMap[item.titre])"
                                >
                                    <div
                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl ring-1"
                                        :class="[item.iconClass, item.ringClass]"
                                    >
                                        <component :is="item.icon" class="h-5 w-5" />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-bold text-slate-800">{{ item.titre }}</p>
                                        <p class="truncate text-[11px] text-slate-400">{{ item.description }}</p>
                                    </div>
                                    <ArrowUpRight class="h-4 w-4 shrink-0 text-slate-300 transition-colors group-hover:text-emerald-600" />
                                </button>
                            </template>
                        </div>
                    </section>

                    <!-- Dernières mises à jour -->
                    <section id="nouveautes" class="scroll-mt-24 space-y-5">
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <h2 class="text-xl font-black tracking-tight text-slate-900">Dernières mises à jour</h2>
                                <p class="mt-1 text-sm text-slate-500">Ce qui a changé récemment dans votre espace de travail.</p>
                            </div>
                            <span
                                class="inline-flex items-center gap-2 rounded-full bg-gradient-to-r from-emerald-600 to-teal-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-sm"
                            >
                                <Sparkles class="h-3.5 w-3.5" />
                                Version {{ appVersion }} · 23 novembre 2026
                            </span>
                        </div>

                        <div class="grid gap-5">
                            <!-- Cartes de nouveautés -->
                            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                <NouveauteCard v-for="item in nouveautesVisibles" :key="item.titre" :item="item" />
                            </div>

                            <div v-if="nouveautes.length > nouveautesVisibles.length" class="flex justify-center">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-bold text-slate-700 shadow-sm transition-colors hover:border-emerald-300 hover:text-emerald-700"
                                    @click="modalNouveautesOuverte = true"
                                >
                                    Tout afficher ({{ nouveautes.length }})
                                    <ArrowUpRight class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    </section>

                    <!-- Appel à l'action -->
                    <section
                        class="flex flex-col items-start justify-between gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:flex-row sm:items-center"
                    >
                        <div class="flex items-start gap-4">
                            <div
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"
                            >
                                <UsersRound class="h-6 w-6" />
                            </div>
                            <div>
                                <p class="text-base font-black text-slate-900">Un réglage à ajuster ?</p>
                                <p class="mt-1 text-sm text-slate-500">
                                    Les rôles, permissions et options de présence se gèrent désormais depuis un espace dédié.
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white shadow-sm transition-colors hover:bg-slate-800"
                            @mouseenter="preloadWindowView('Gestion des rôles et permissions')"
                            @focus="preloadWindowView('Gestion des rôles et permissions')"
                            @click="openWindow('Gestion des rôles et permissions', viewMap['Gestion des rôles et permissions'])"
                        >
                            <KeyRound class="h-4 w-4" />
                            Gérer les accès
                            <ArrowUpRight class="h-4 w-4" />
                        </button>
                    </section>
                </template>
            </main>
        </div>

        <!-- Toutes les mises à jour -->
        <Dialog v-model:open="modalNouveautesOuverte">
            <DialogPortal>
                <DialogOverlay class="fixed inset-0 z-[1200] bg-slate-950/50 backdrop-blur-sm" />
                <DialogContent
                    class="fixed top-1/2 left-1/2 z-[1201] flex max-h-[88vh] w-[calc(100%-2rem)] max-w-6xl -translate-x-1/2 -translate-y-1/2 flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
                >
                    <DialogHeader class="shrink-0 border-b border-slate-100 px-6 py-5 pr-14">
                        <DialogTitle class="text-xl font-black text-slate-900">Toutes les mises à jour</DialogTitle>
                        <DialogDescription class="mt-1 text-sm text-slate-500">
                            {{ nouveautes.length }} changements récents dans votre espace de travail.
                        </DialogDescription>
                    </DialogHeader>

                    <div class="overflow-y-auto px-6 py-5">
                        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            <NouveauteCard v-for="item in nouveautes" :key="item.titre" :item="item" />
                        </div>
                    </div>

                    <DialogClose
                        class="absolute top-5 right-5 rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700"
                        aria-label="Fermer"
                    >
                        <X class="h-5 w-5" />
                    </DialogClose>
                </DialogContent>
            </DialogPortal>
        </Dialog>

        <!-- Floating Windows -->
        <FloatingWindow
            v-for="(win, i) in windows"
            :key="win.id"
            :windowId="'win-' + win.id"
            :title="win.title"
            :viewName="win.viewName"
            :props="win.props"
            :x="win.x"
            :y="win.y"
            :minimized="win.minimized"
            :maximized="win.maximized"
            :index="i"
            :isActive="activeWindowId === win.id"
            @close="closeWindow(win.id)"
            @minimize="minimizeWindow(win.id)"
            @restore="restoreWindow(win.id)"
            @toggle-maximize="toggleMaximize(win.id)"
            @bringToFront="bringToFront(win.id)"
            @updatePosition="updateWindowPosition(win.id, $event)"
            @updated="loadEntrepriseNom"
            @open-window="handleOpenWindow"
        />

        <!-- Toast Component -->
        <Toast />

        <!-- Barre des vignettes -->
        <div
            v-if="windows.length > 0"
            class="fixed bottom-0 left-0 z-[60] w-full border-t border-slate-200/80 bg-white/85 shadow-[0_-8px_30px_-12px_rgba(15,23,42,0.15)] backdrop-blur-xl"
        >
            <div class="mx-auto flex max-w-[1600px] items-center gap-2 overflow-x-auto px-4 py-2.5 sm:px-8">
                <div class="hidden shrink-0 items-center gap-2 pr-2 text-slate-400 sm:flex">
                    <AppWindow class="h-4 w-4" />
                    <span class="text-[10px] font-bold tracking-widest uppercase">Session</span>
                </div>
                <div class="h-6 w-px shrink-0 bg-slate-200"></div>

                <button
                    v-for="win in windows"
                    :key="win.id + '-thumb'"
                    type="button"
                    class="group flex max-w-[220px] min-w-[150px] shrink-0 items-center gap-2 rounded-xl border px-3 py-2 text-left shadow-sm transition-all duration-200"
                    :class="[
                        activeWindowId === win.id
                            ? 'border-emerald-300 bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200'
                            : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50',
                        win.minimized ? 'opacity-70' : '',
                    ]"
                    :title="win.minimized ? 'Cliquer pour restaurer ' + win.title : win.title"
                    @click="win.minimized ? restoreWindow(win.id) : bringToFront(win.id)"
                >
                    <span
                        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg"
                        :class="activeWindowId === win.id ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-500'"
                    >
                        <AppWindow class="h-3.5 w-3.5" />
                    </span>
                    <span class="min-w-0 flex-1 truncate text-xs font-semibold">{{ win.title }}</span>
                    <span v-if="win.minimized" class="shrink-0 rounded bg-amber-100 px-1.5 py-0.5 text-[9px] font-bold text-amber-700 uppercase">
                        Min.
                    </span>
                    <span
                        role="button"
                        tabindex="0"
                        class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md text-slate-400 transition-colors hover:bg-rose-100 hover:text-rose-600"
                        title="Fermer la fenêtre"
                        @click.stop="closeWindow(win.id)"
                        @keydown.enter.stop="closeWindow(win.id)"
                    >
                        ×
                    </span>
                </button>
            </div>
        </div>

        <MessageModal
            v-model="messageModal.open"
            :title="messageModal.title"
            :message="messageModal.message"
            :type="messageModal.type"
            :confirm-text="messageModal.confirmText"
            :cancel-text="messageModal.cancelText"
            :show-cancel="messageModal.showCancel"
            confirm-button-class="bg-rose-600 hover:bg-rose-700"
            @confirm="confirmMessageModal"
            @cancel="closeMessageModal(false)"
        />
    </div>
</template>

<script setup lang="ts">
import MessageModal from '@/components/modals/MessageModal.vue';
import OnlineUsersBadge from '@/components/OnlineUsersBadge.vue';
import { Dialog, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import FloatingWindow from '@/components/ui/FloatingWindow.vue';
import NouveauteCard from '@/components/ui/NouveauteCard.vue';
import { preloadView } from '@/components/views/viewLoader';
import TableauBordCommercial from '@/components/viewsExSafe/TableauBordCommercial.vue';
import TableauBordVendeur from '@/components/viewsExSafe/TableauBordVendeur.vue';
import axiosInstance from '@/lib/axios';
import { redirectTo } from '@/utils/url';
import { router, usePage } from '@inertiajs/vue3';
import {
    AppWindow,
    ArrowUpRight,
    BarChart3,
    Building2,
    Calculator,
    CalendarClock,
    CalendarDays,
    ChevronDown,
    ChevronRight,
    CircleDollarSign,
    ClipboardList,
    Clock3,
    Factory,
    FileText,
    FolderKanban,
    FolderTree,
    HandCoins,
    KeyRound,
    LayoutDashboard,
    LayoutGrid,
    LogOut,
    Package,
    PanelLeftClose,
    PanelLeftOpen,
    SearchCheck,
    Settings2,
    ShoppingCart,
    Sparkles,
    Truck,
    UsersRound,
    Wallet,
    Wrench,
    X,
    Zap,
} from 'lucide-vue-next';
import { DialogClose, DialogContent, DialogOverlay, DialogPortal } from 'reka-ui';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { useMessageModal } from '../composables/useMessageModal';
import { useMenuFilter } from '../composables/usePermissions';

interface MenuItemType {
    label: string;
    children: (string | MenuItemType)[];
}

// Récupérer les informations de l'utilisateur connecté
const page = usePage();
const user = computed(() => page.props.auth?.user);
const userName = computed(() => user.value?.name || 'Utilisateur');

const userInitials = computed(() => {
    const parties = userName.value.trim().split(/\s+/).filter(Boolean);
    return `${parties[0]?.[0] || 'U'}${parties[1]?.[0] || ''}`.toUpperCase();
});

const formatHeure = (): string =>
    new Intl.DateTimeFormat('fr-FR', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    }).format(new Date());

const dateDuJour = computed(() =>
    new Intl.DateTimeFormat('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date()),
);

const heureActuelle = ref<string>(formatHeure());
let horlogeTimer: ReturnType<typeof setInterval> | undefined;

const appVersion = computed(() => String(page.props.appVersion || '1.0.0'));
const appVersionShort = computed(() => String(page.props.appVersionShort || appVersion.value));

// État du menu latéral (repliable, mémorisé)
const SIDEBAR_STORAGE_KEY = 'exceltax.sidebar.collapsed';

const lireEtatSidebar = (): boolean => {
    try {
        return typeof window !== 'undefined' && window.localStorage.getItem(SIDEBAR_STORAGE_KEY) === '1';
    } catch {
        return false;
    }
};

const sidebarCollapsed = ref(lireEtatSidebar());

const persistSidebarState = (): void => {
    try {
        localStorage.setItem(SIDEBAR_STORAGE_KEY, sidebarCollapsed.value ? '1' : '0');
    } catch {
        // Stockage indisponible : on ignore silencieusement.
    }
};

const toggleSidebar = (): void => {
    sidebarCollapsed.value = !sidebarCollapsed.value;
    persistSidebarState();
};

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

// Nouveautés présentées sur la page d'accueil
const nouveautes = [
    {
        icon: '🚚',
        titre: 'Suivi de livraison',
        badge: 'Nouveau',
        badgeClass: 'bg-emerald-100 text-emerald-700',
        iconClass: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100',
        hoverClass: 'hover:border-emerald-300',
        dotClass: 'bg-emerald-500',
        footerClass: 'text-emerald-700',
        description: 'Un espace dédié aux livreurs pour piloter chaque tournée, du départ à la validation sur le terrain.',
        points: ['Livraisons affectées et étapes de tournée', 'Points de livraison géolocalisés', 'Signature client et rapports de terrain'],
        acces: 'Logistique → Livraisons → Suivi de livraison',
    },
    {
        icon: '🏗️',
        titre: 'Module de location',
        badge: 'Nouveau',
        badgeClass: 'bg-orange-100 text-orange-700',
        iconClass: 'bg-orange-50 text-orange-700 ring-1 ring-orange-100',
        hoverClass: 'hover:border-orange-300',
        dotClass: 'bg-orange-500',
        footerClass: 'text-orange-700',
        description: 'Un cycle de location complet, du contrat jusqu’au retour du matériel et à sa facturation.',
        points: [
            'Articles retournables ou consommables avec caution',
            'Proforma, bon de commande, bon de livraison et facture liés',
            'Prolongations, avenants, retours et facturation d’anomalies',
        ],
        acces: 'Gestion Commerciale → Location',
    },
    {
        icon: '🗺️',
        titre: 'Tournées & feuilles de route',
        badge: 'Nouveau',
        badgeClass: 'bg-blue-100 text-blue-700',
        iconClass: 'bg-blue-50 text-blue-700 ring-1 ring-blue-100',
        hoverClass: 'hover:border-blue-300',
        dotClass: 'bg-blue-500',
        footerClass: 'text-blue-700',
        description: 'Planifiez les livraisons par bordereau et suivez chaque arrêt jusqu’à sa clôture.',
        points: [
            'Création depuis les bordereaux ou livraisons existantes',
            'Arrêts, échecs et stock régularisé automatiquement',
            'Feuille de route imprimable pour les livreurs',
        ],
        acces: 'Logistique → Livraisons',
    },
    {
        icon: '📊',
        titre: 'Analyse du chiffre d’affaires',
        badge: 'Nouveau',
        badgeClass: 'bg-lime-100 text-lime-700',
        iconClass: 'bg-lime-50 text-lime-700 ring-1 ring-lime-100',
        hoverClass: 'hover:border-lime-300',
        dotClass: 'bg-lime-500',
        footerClass: 'text-lime-700',
        description: 'Une lecture fine des ventes avec des rapports exportables et des données filtrées par agence.',
        points: [
            'Filtres période, client, article, vendeur et mode de paiement',
            'Classements, indicateurs financiers et répartitions',
            'Export CSV, Excel et PDF',
        ],
        acces: 'Rapports & Analyses → Commercial',
    },
    {
        icon: '🏆',
        titre: 'Performance & commissions',
        badge: 'Amélioré',
        badgeClass: 'bg-fuchsia-100 text-fuchsia-700',
        iconClass: 'bg-fuchsia-50 text-fuchsia-700 ring-1 ring-fuchsia-100',
        hoverClass: 'hover:border-fuchsia-300',
        dotClass: 'bg-fuchsia-500',
        footerClass: 'text-fuchsia-700',
        description: 'Le suivi des équipes commerciales intègre de nouveaux paliers et objectifs adaptés à la période.',
        points: [
            'Commissions calculées sur les ventes et conversions validées',
            'Paliers et objectifs adaptés à chaque période',
            'Tableau de bord commercial enrichi',
        ],
        acces: 'Tableau de Bord → Indicateurs détaillés',
    },
    {
        icon: '🔄',
        titre: 'Synchronisation des données',
        badge: 'Nouveau',
        badgeClass: 'bg-sky-100 text-sky-700',
        iconClass: 'bg-sky-50 text-sky-700 ring-1 ring-sky-100',
        hoverClass: 'hover:border-sky-300',
        dotClass: 'bg-sky-500',
        footerClass: 'text-sky-700',
        description: 'Les données restent à jour sur tous les postes de travail après chaque modification.',
        points: [
            'Modifications publiées aux autres sessions connectées',
            'Listes ouvertes actualisées automatiquement',
            'Cohérence des données sans rechargement manuel',
        ],
        acces: 'Automatique dans tout l’espace de travail',
    },
    {
        icon: '🧱',
        titre: 'Interfaces & listes',
        badge: 'Amélioré',
        badgeClass: 'bg-cyan-100 text-cyan-700',
        iconClass: 'bg-cyan-50 text-cyan-700 ring-1 ring-cyan-100',
        hoverClass: 'hover:border-cyan-300',
        dotClass: 'bg-cyan-500',
        footerClass: 'text-cyan-700',
        description: 'Des listes plus rapides et des écrans plus clairs pour travailler au quotidien.',
        points: [
            'Pagination sur les articles, clients et créances',
            'Listes de stock et modales de détail repensées',
            'Recherche et filtres affinés sur les documents',
        ],
        acces: 'Gestion de Stock et Gestion Commerciale',
    },
    {
        icon: '🟢',
        titre: 'Présence en ligne',
        badge: 'Nouveau',
        badgeClass: 'bg-sky-100 text-sky-700',
        iconClass: 'bg-sky-50 text-sky-700 ring-1 ring-sky-100',
        hoverClass: 'hover:border-sky-300',
        dotClass: 'bg-sky-500',
        footerClass: 'text-sky-700',
        description: 'Savoir en un coup d’œil qui est connecté, avec une liste détaillée mise à jour automatiquement.',
        points: [
            'Compteur temps réel des utilisateurs connectés',
            'Rôle et heure de connexion de chaque personne',
            'Actualisation automatique par heartbeat',
        ],
        acces: 'Badge visible dans l’en-tête (super utilisateur)',
    },
    {
        icon: '📦',
        titre: 'Conditionnements intelligents',
        badge: 'Amélioré',
        badgeClass: 'bg-violet-100 text-violet-700',
        iconClass: 'bg-violet-50 text-violet-700 ring-1 ring-violet-100',
        hoverClass: 'hover:border-violet-300',
        dotClass: 'bg-violet-500',
        footerClass: 'text-violet-700',
        description: 'Des conditionnements paramétrables qui connaissent leur contenance et se convertissent seuls.',
        points: ['Multiplicateur par carton, pack ou palette', 'Conversion automatique pack ↔ pièces', 'Conditionnement mémorisé sur les documents'],
        acces: 'Gestion de Stock → Paramètre stock → Conditionnement',
    },
    {
        icon: '↩️',
        titre: 'Avoirs en unités mixtes',
        badge: 'Amélioré',
        badgeClass: 'bg-amber-100 text-amber-700',
        iconClass: 'bg-amber-50 text-amber-700 ring-1 ring-amber-100',
        hoverClass: 'hover:border-amber-300',
        dotClass: 'bg-amber-500',
        footerClass: 'text-amber-700',
        description: 'Les retours conservent leur unité d’origine et acceptent désormais les quantités décimales.',
        points: ['Quantités décimales prises en charge', 'Retour en pack ou en pièce', 'Conditionnement et libellé d’origine conservés'],
        acces: 'Gestion Commerciale → Facture avoir',
    },
    {
        icon: '🧾',
        titre: 'Motifs de stock enrichis',
        badge: 'Nouveau',
        badgeClass: 'bg-rose-100 text-rose-700',
        iconClass: 'bg-rose-50 text-rose-700 ring-1 ring-rose-100',
        hoverClass: 'hover:border-rose-300',
        dotClass: 'bg-rose-500',
        footerClass: 'text-rose-700',
        description: 'De nouveaux motifs encadrent les mouvements sensibles avec les informations obligatoires.',
        points: [
            'Retour fournisseur, échantillon, don, dépréciation',
            'Champs obligatoires adaptés à chaque motif',
            'Contrôles et traçabilité renforcés',
        ],
        acces: 'Gestion de Stock → Créer une sortie de stock',
    },
    {
        icon: '💰',
        titre: 'Documents & affichage',
        badge: 'Amélioré',
        badgeClass: 'bg-teal-100 text-teal-700',
        iconClass: 'bg-teal-50 text-teal-700 ring-1 ring-teal-100',
        hoverClass: 'hover:border-teal-300',
        dotClass: 'bg-teal-500',
        footerClass: 'text-teal-700',
        description: 'Des documents plus lisibles et des montants toujours présentés avec justesse.',
        points: ['Montants FCFA arrondis automatiquement', 'Quantités sans décimales inutiles', 'PDF et impressions modernisés, nouvelle signature'],
        acces: 'Tous les documents : factures, bons, bordereaux, stocks',
    },
    {
        icon: '🔐',
        titre: 'Espace rôles & permissions',
        badge: 'Refondu',
        badgeClass: 'bg-indigo-100 text-indigo-700',
        iconClass: 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-100',
        hoverClass: 'hover:border-indigo-300',
        dotClass: 'bg-indigo-500',
        footerClass: 'text-indigo-700',
        description: 'Une gestion des accès plus claire, plus rapide et entièrement repensée.',
        points: [
            'Interface compacte avec chargement à la demande',
            'Modal de permissions avec recherche et progression',
            'Réglage de la présence en ligne par rôle',
        ],
        acces: 'Menu → Gestion des rôles et permissions → Options',
    },
    {
        icon: '🧭',
        titre: 'Navigation repliable',
        badge: 'Nouveau',
        badgeClass: 'bg-cyan-100 text-cyan-700',
        iconClass: 'bg-cyan-50 text-cyan-700 ring-1 ring-cyan-100',
        hoverClass: 'hover:border-cyan-300',
        dotClass: 'bg-cyan-500',
        footerClass: 'text-cyan-700',
        description: 'Le menu latéral adopte un design sombre et peut se réduire d’un simple clic.',
        points: ['Mode compact à 80 px avec infobulles', 'État mémorisé entre les sessions', 'Icônes par module et élément actif surligné'],
        acces: 'Bouton flèche en haut du menu latéral',
    },
];

const nouveautesVisibles = computed(() => nouveautes.slice(0, 6));
const modalNouveautesOuverte = ref(false);

// Accès rapides affichés sur la page d'accueil
const accesRapides = [
    {
        titre: 'Facture vente direct',
        description: 'Émettre une facture de vente',
        icon: ShoppingCart,
        iconClass: 'bg-teal-50 text-teal-600',
        ringClass: 'ring-teal-100',
    },
    {
        titre: 'Créer Proforma',
        description: 'Établir une facture proforma',
        icon: FileText,
        iconClass: 'bg-sky-50 text-sky-600',
        ringClass: 'ring-sky-100',
    },
    {
        titre: 'B. commande',
        description: 'Créer un bon de commande',
        icon: ClipboardList,
        iconClass: 'bg-indigo-50 text-indigo-600',
        ringClass: 'ring-indigo-100',
    },
    {
        titre: 'Saisie décaissement',
        description: 'Enregistrer une sortie de caisse',
        icon: Wallet,
        iconClass: 'bg-rose-50 text-rose-600',
        ringClass: 'ring-rose-100',
    },
    {
        titre: 'Saisie encaissement',
        description: 'Enregistrer une entrée de caisse',
        icon: CircleDollarSign,
        iconClass: 'bg-emerald-50 text-emerald-600',
        ringClass: 'ring-emerald-100',
    },
    {
        titre: 'Gestion des Créances',
        description: 'Suivre et recouvrer les créances',
        icon: HandCoins,
        iconClass: 'bg-amber-50 text-amber-600',
        ringClass: 'ring-amber-100',
    },
    {
        titre: 'Créer Location',
        description: 'Contrats, retours et facturation',
        icon: CalendarClock,
        iconClass: 'bg-orange-50 text-orange-600',
        ringClass: 'ring-orange-100',
    },
    {
        titre: 'Gestion de Projets',
        description: 'Piloter les projets et tâches',
        icon: FolderKanban,
        iconClass: 'bg-violet-50 text-violet-600',
        ringClass: 'ring-violet-100',
    },
    {
        titre: 'Gérer Articles',
        description: 'Catalogue et conditionnements',
        icon: Package,
        iconClass: 'bg-cyan-50 text-cyan-600',
        ringClass: 'ring-cyan-100',
    },
    {
        titre: 'Gestion des rôles et permissions',
        description: 'Accès, rôles et présence',
        icon: KeyRound,
        iconClass: 'bg-fuchsia-50 text-fuchsia-600',
        ringClass: 'ring-fuchsia-100',
    },
    {
        titre: 'Paramètre société',
        description: 'Identité et options de la société',
        icon: Building2,
        iconClass: 'bg-slate-100 text-slate-700',
        ringClass: 'ring-slate-200',
    },
    {
        titre: 'Production',
        description: 'Ordres et suivi de production',
        icon: Factory,
        iconClass: 'bg-lime-50 text-lime-700',
        ringClass: 'ring-lime-100',
    },
];

// Système de permissions
const { filterMenuItems, canView, initializeFromProps } = useMenuFilter();
const { messageModal, showConfirm, closeMessageModal, confirmMessageModal } = useMessageModal();

// Nom de l'entreprise
const entrepriseNom = ref<string>('');
const entrepriseNomCourt = ref<string>('');

// Charger le nom de l'entreprise depuis l'API
const loadEntrepriseNom = async () => {
    try {
        const response = await axiosInstance.get('/entreprise');
        const entrepriseActive = response.data?.active;
        entrepriseNom.value = entrepriseActive?.nom || '';
        entrepriseNomCourt.value = entrepriseActive?.nom_court?.trim() || entrepriseNom.value;
    } catch (error) {
        console.warn("Impossible de charger le nom de l'entreprise:", error);
    }
};

// Initialiser authenticatable_type depuis les props Inertia dès le chargement
if (user.value) {
    initializeFromProps(user.value);
}

// Charger les données au montage
onMounted(() => {
    loadEntrepriseNom();
    horlogeTimer = setInterval(() => {
        heureActuelle.value = formatHeure();
    }, 1000);
});

onUnmounted(() => {
    if (horlogeTimer) {
        clearInterval(horlogeTimer);
    }
});

// Fonction de debug pour les permissions
const debugPermissions = async () => {
    window.location.reload();
};

const currentPath = ref<string[]>();

// Fonction de déconnexion
const deconnexionEnCours = ref(false);

async function deconnexion(): Promise<void> {
    if (deconnexionEnCours.value) {
        return;
    }

    const confirme = await showConfirm('Voulez-vous vraiment vous déconnecter ?', {
        title: 'Déconnexion',
        confirmText: 'Se déconnecter',
        cancelText: 'Annuler',
        type: 'warning',
    });

    if (!confirme) {
        return;
    }

    deconnexionEnCours.value = true;

    try {
        await axiosInstance.post('/logout');
    } catch (error) {
        console.error('Erreur lors de la déconnexion:', error);
    } finally {
        // Même en cas d'erreur, rediriger vers la page de connexion
        redirectTo('/login');
    }
}

type FenetreOuverte = {
    id: number;
    title: string;
    viewName: string;
    minimized?: boolean;
    maximized?: boolean;
    x: number;
    y: number;
    props?: Record<string, any>;
};

const windows = ref<FenetreOuverte[]>([]);
let nextWindowId = 0;

const fenetresOuvertes = computed(() => new Set(windows.value.map((win) => win.title)));
const estActif = (titre: string): boolean => fenetresOuvertes.value.has(titre);

const activeWindowId = ref<number | null>(null);

function bringToFront(id: number): void {
    activeWindowId.value = id;
}

function updateWindowPosition(id: number, pos: { x: number; y: number }): void {
    const fenetre = windows.value.find((win) => win.id === id);

    if (fenetre) {
        fenetre.x = pos.x;
        fenetre.y = pos.y;
    }
}

function closeWindow(id: number): void {
    const index = windows.value.findIndex((win) => win.id === id);

    if (index === -1) {
        return;
    }

    windows.value.splice(index, 1);

    if (activeWindowId.value === id) {
        activeWindowId.value = windows.value.length > 0 ? windows.value[windows.value.length - 1].id : null;
    }
}

function preloadWindowView(title: string): void {
    const viewName = viewMap[title];

    if (!viewName || viewName.startsWith('route:') || viewName.startsWith('/')) {
        return;
    }

    preloadView(viewName);
}

function openWindow(title: string, viewName: string, childProps?: Record<string, any>): void {
    if (!viewName) {
        return;
    }

    if (viewName.startsWith('route:')) {
        router.visit((window as any).route(viewName.slice(6)));
        return;
    }

    if (viewName.startsWith('/')) {
        router.visit(viewName);
        return;
    }

    const fenetreExistante = windows.value.find((win) => win.title === title);

    if (fenetreExistante) {
        fenetreExistante.minimized = false;
        if (childProps) {
            fenetreExistante.props = childProps;
        }
        bringToFront(fenetreExistante.id);
        return;
    }

    const offset = 40 * windows.value.length;
    const screenWidth = window.innerWidth;
    const screenHeight = window.innerHeight;
    const baseX = 100 + offset;
    const baseY = 100 + offset;
    const id = nextWindowId++;

    windows.value.push({
        id,
        title,
        viewName,
        minimized: false,
        maximized: false,
        props: childProps,
        x: baseX % Math.max(screenWidth - 500, 1),
        y: baseY % Math.max(screenHeight - 300, 1),
    });

    bringToFront(id);
}

type OpenWindowPayload = {
    title: string;
    viewName: string;
    props?: Record<string, any>;
};

function handleOpenWindow(payload: OpenWindowPayload): void {
    if (!payload?.title || !payload?.viewName) {
        return;
    }
    openWindow(payload.title, payload.viewName, payload.props);
}

function minimizeWindow(id: number): void {
    const fenetre = windows.value.find((win) => win.id === id);

    if (!fenetre) {
        return;
    }

    fenetre.minimized = true;

    if (activeWindowId.value === id) {
        activeWindowId.value = null;
    }
}

function restoreWindow(id: number): void {
    const fenetre = windows.value.find((win) => win.id === id);

    if (!fenetre) {
        return;
    }

    fenetre.minimized = false;
    bringToFront(id);
}

function toggleMaximize(id: number): void {
    const fenetre = windows.value.find((win) => win.id === id);

    if (!fenetre) {
        return;
    }

    fenetre.maximized = !fenetre.maximized;
    bringToFront(id);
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
    'Paramètre comptable': 'ParametreComptable',
    'Paramètre ROOT': 'Utilisateurs',
    'Gestion des accès': 'GestionAcces',
    'Gestion des rôles et permissions': 'GestionRolesPermissions',
    'Autres utilisateurs': 'AutresUtilisateurs',
    Import: 'Import',
    Export: 'Export',
    'Correction mappings': 'ImportMapping',
    Sauvegarde: 'Sauvegarde',
    Restauration: 'Restauration',
    'Logs système': 'LogsActivite',
    'Personnaliser interface': 'PersonnaliserInterface',
    'Pont comptable': 'PontComptable',
    'Annuler pont': 'AnnulerPont',
    'Écritures comptables GesPro': 'EcrituresComptablesGesPro',

    Clients: 'ListeClient',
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
    'Suivi de livraison': 'SuiviLivraisons',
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
    'Créer Location': 'LocationManager',
    'Action Location': 'LocationManager',
    'Afficher Location': 'LocationManager',
    'Créer Exploitation': 'ExploitationCreate',
    'Action Exploitation': 'ExploitationAction',
    'Afficher Exploitation': 'ExploitationView',
    'Créer Achats': 'AchatsCreate',
    Achats: 'AchatsAction',
    'Fournisseurs achats': 'AchatsFournisseurs',
    'Autres tiers': 'AutresTiers',
    'Créances fournisseurs': 'AchatsCreances',
    // 'Règlement': 'ConsultReglement',
    'Saisie des règles*': 'SaisieRegles',
    'B. commande': 'BonCommande',
    'Créer Proforma': 'Proforma',
    Vendeur: 'ParamVendeur',
    // 'Code facture': 'ParamCodeFacture',
    // 'Facturier': 'ParamFacturier',
    // 'Catégorie comptable': 'ParamCategorieComptable',
    'Taux deTaxes': 'ParamTauxTVA',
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
    'Tableau de bord comptable': 'TableauBordComptable',
    'Paramètres Généraux': 'ParametresGeneraux',
    'Structure des comptes': 'ParametreComptable',
    Monnaie: 'ParametreComptable',
    'Catégories comptables': 'GestionComptesStandards',
    "Modèles d'écritures": 'ComptaModelesEcritures',
    'Règles automatiques': 'ComptaReglesComptabilisation',
    'Taux de change': 'ComptaDevisesTaux',
    'Comptes auxiliaires & tiers': 'ComptaAuxiliaires',
    Analytique: 'ComptaAnalytique',
    Budgets: 'ComptaBudgets',
    'Budget prévisionnel': 'ComptaBudgets',
    Immobilisations: 'ComptaImmobilisations',
    'Clôture & périodes': 'ComptaCloturePeriodes',
    'Départements & services': 'ComptaDepartements',
    'Plan comptable': 'GestionComptesStandards',
    'Gestion Comptes Standards': 'GestionComptesStandards',
    'Paramètres facturation': 'ParametresFacturation',
    'Format de facturation': 'BillingFormats',

    'Gérer Familles articles': 'CategoriesArticlesForm',
    'Gérer Articles': 'ListeArticle',
    // "Types d'éléments et comptes": 'TypesElementsComptes',
    'Créer Entrée stock': 'EntreeStock',
    'Créer Sortie stock': 'SortieStock',
    'Action Entrée stock': 'EntreeStock',
    'Action Sortie stock': 'SortieStock',
    'Afficher Entrée stock': 'EntreeStock',
    'Afficher Sortie stock': 'SortieStock',
    'Afficher Liste mouvements': 'ListeMouvementsEntreeSortieStock',
    'Saisie inventaire': 'SaisieInventaire',
    'Valorisation du stock': 'ValorisationStock',
    'Constater une dépréciation': 'ConstaterDepreciation',
    'Suivi des dépréciations': 'SuiviDepreciations',
    'Paramètres dépréciation': 'ParametresDepreciation',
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
    'Configuration banques': 'ConfigurationCaisses',
    'Écritures Comptables': 'EcrituresComptables',
    'Saisie par journal': 'SaisieParJournal',
    'Saisie OD (Opérations diverses)': 'SaisieOD',
    'Saisie achat': 'SaisieAchat',
    'Saisie vente': 'SaisieVente',
    'Saisie banque': 'SaisieBanque',
    'Saisie caisse': 'SaisieCaisse',
    "Saisie à-nouveaux": 'SaisieANouveaux',
    'Saisie paie': 'SaisiePaie',
    'Saisie régularisation / situation': 'SaisieRegularisation',
    'Saisie immobilisation': 'SaisieImmobilisation',
    // 'Types mouvements': 'TypesMouvements',
    // 'Régularisation': 'Regularisation',
    // 'Comptes Tresorerie': 'CompteTresorerie',

    'Gestion de Projets': 'gestionProjets/GestionProjets',
    Projets: 'gestionProjets/GestionProjets',
    'Ordre de production': 'OrdreProduction',
    Production: 'Production',
    'Écritures comptables de production': 'EcrituresComptablesProduction',
    'Paramètres comptables GesPro': 'ParametresComptablesGesPro',
    // 'Import de données': 'Import',

    // Rapports & Analyses
    'Rapport de trésorerie': 'RapportAnalyses',
    'Analyse des créances': 'RapportAnalyses',
    'Rapport de caisse': 'RapportAnalyses',
    'État des stocks': 'RapportAnalyses',
    'Mouvements de stock': 'RapportAnalyses',
    'Valeur du stock': 'RapportAnalyses',
    'Rapport de production': 'RapportAnalyses',
    'Analyse des coûts': 'RapportAnalyses',
    'Rendement production': 'RapportAnalyses',
};

const viewPropsMap: Record<string, Record<string, any>> = {
    'Saisie par journal': { typeSaisie: 'journal' },
    'Saisie OD (Opérations diverses)': { typeSaisie: 'od' },
    'Saisie achat': { typeSaisie: 'achat' },
    'Saisie vente': { typeSaisie: 'vente' },
    'Saisie banque': { typeSaisie: 'banque' },
    'Saisie caisse': { typeSaisie: 'caisse' },
    "Saisie à-nouveaux": { typeSaisie: 'a_nouveaux' },
    'Saisie paie': { typeSaisie: 'paie' },
    'Saisie régularisation / situation': { typeSaisie: 'situation' },
    'Saisie immobilisation': { typeSaisie: 'immobilisation' },
    'Structure des comptes': { section: 'comptes' },
    Monnaie: { section: 'monnaie' },
    'Plan comptable': { section: 'plan' },
    'Gestion Comptes Standards': { section: 'plan' },
    'Catégories comptables': { section: 'categories' },
    'Configuration banques': { initialTab: 'banques' },
    'Configuration caisses': { initialTab: 'caisses' },
    'Rapport de trésorerie': { reportType: 'tresorerie' },
    'Analyse des créances': { reportType: 'analyse_creances' },
    'Rapport de caisse': { reportType: 'rapport_caisse' },
    'État des stocks': { reportType: 'etat_stocks' },
    'Mouvements de stock': { reportType: 'mouvements_stock' },
    'Valeur du stock': { reportType: 'valeur_stock' },
    'Rapport de production': { reportType: 'rapport_production' },
    'Analyse des coûts': { reportType: 'analyse_couts' },
    'Rendement production': { reportType: 'rendement_production' },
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
            {
                label: 'Paramètres comptables',
                children: [
                    'Tableau de bord comptable',
                    'Paramètres Généraux',
                    'Structure des comptes',
                    'Plan comptable',
                    "Modèles d'écritures",
                    'Règles automatiques',
                    'Taux de change',
                    'Comptes auxiliaires & tiers',
                    'Analytique',
                    'Budgets',
                    'Immobilisations',
                    'Clôture & périodes',
                    'Départements & services',
                ],
            },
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
                children: ['Personnaliser interface', 'Pont comptable', 'Annuler pont'],
            },
        ],
    },
    {
        label: 'Gestion de Stock',
        children: [
            {
                label: 'Articles',
                children: ['Gérer Familles articles', 'Gérer Articles'],
            },
            {
                label: 'Mouvements',
                children: [
                    {
                        label: 'Entrées de stock',
                        children: ['Créer Entrée stock', 'Action Entrée stock'],
                    },
                    {
                        label: 'Sorties de stock',
                        children: ['Créer Sortie stock', 'Action Sortie stock'],
                    },
                    'Afficher Liste mouvements',
                ],
            },
            {
                label: 'Inventaire',
                children: [
                    'Saisie inventaire',
                    'Valorisation du stock',
                    // 'Saisie règles*'
                ],
            },
            {
                label: 'Dépréciation du stock',
                children: ['Constater une dépréciation', 'Suivi des dépréciations', 'Paramètres dépréciation'],
            },
            {
                label: 'Stocks par Entrepôt',
                children: [
                    'Stocks par entrepôt',
                    'Suivi des articles',
                    // 'Alertes de stock'
                ],
            },
            {
                label: 'Paramètre stock',
                children: ['Conditionnement'],
            },

            // "Types d'éléments et comptes",
        ],
    },
    {
        label: 'Gestion Commerciale',
        children: [
            {
                label: 'Tiers',
                children: ['Clients', 'Fournisseurs achats', 'Autres tiers'],
            },
            {
                label: 'Ventes',
                children: [
                    {
                        label: 'Créer',
                        children: ['Facture vente direct', 'Facture avoir', 'Créer Proforma', 'B. commande'],
                    },
                    {
                        label: 'Suivi & actions',
                        children: ['Afficher Facture', 'Afficher Proforma', 'Afficher Avoir', 'Afficher Bon de commande'],
                    },
                ],
            },
            {
                label: 'Location',
                children: [
                    {
                        label: 'Créer',
                        children: ['Créer Location'],
                    },
                    {
                        label: 'Action',
                        children: ['Action Location'],
                    },
                    {
                        label: 'Afficher',
                        children: ['Afficher Location'],
                    },
                ],
            },
            {
                label: 'Exploitation',
                children: [
                    {
                        label: 'Créer',
                        children: ['Créer Exploitation'],
                    },
                    {
                        label: 'Action',
                        children: ['Action Exploitation'],
                    },
                    {
                        label: 'Afficher',
                        children: ['Afficher Exploitation'],
                    },
                ],
            },
            {
                label: 'Achats',
                children: ['Créer Achats', 'Achats', 'Créances fournisseurs'],
            },
            {
                label: 'Configurations commerciales',
                children: ['Taux deTaxes', 'Taux remise', 'Types règlement', 'Type avoir', 'Taux precompte'],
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
                    'Configuration banques',
                    // 'Types mouvements', 'Régularisation', 'Comptes Tresorerie'
                ],
            },
            {
                label: 'Budget',
                children: [
                    'Budget prévisionnel',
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
        label: 'Gestion de Projets',
        children: ['Projets'],
    },
    {
        label: 'Logistique',
        children: ['Gestion des Livraisons', 'Conversion bordereau → facture', 'Transporteurs', 'Suivi de livraison'],
    },
    {
        label: 'Comptabilité',
        children: [
            {
                label: 'Saisie',
                children: [
                    'Saisie par journal',
                    'Saisie OD (Opérations diverses)',
                    'Saisie achat',
                    'Saisie vente',
                    'Saisie banque',
                    'Saisie caisse',
                    "Saisie à-nouveaux",
                    'Saisie paie',
                    'Saisie régularisation / situation',
                    'Saisie immobilisation',
                ],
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

// Icônes associées aux grandes rubriques du menu
const menuIconMap: Record<string, any> = {
    Paramétrage: Settings2,
    'Gestion de Stock': Package,
    'Gestion Commerciale': ShoppingCart,
    Location: CalendarClock,
    'Gestion Financière': Wallet,
    'Gestion Production': Factory,
    Logistique: Truck,
    Comptabilité: Calculator,
    'Rapports & Analyses': BarChart3,
    Utilitaires: Wrench,
    'Tableau de Bord': LayoutDashboard,
};

const getMenuIcon = (label: string): any => menuIconMap[label] ?? FolderTree;

// Fonction pour basculer l'état d'un menu
const toggleMenu = (menuLabel: string) => {
    if (openMenus.value.has(menuLabel)) {
        openMenus.value.delete(menuLabel);
    } else {
        openMenus.value.add(menuLabel);
    }
};

// Depuis le menu réduit, un clic déploie la barre puis ouvre la rubrique
const gererClicMenu = (menuLabel: string): void => {
    if (sidebarCollapsed.value) {
        sidebarCollapsed.value = false;
        persistSidebarState();
        openMenus.value.add(menuLabel);
        return;
    }

    toggleMenu(menuLabel);
};

// Menu filtré selon les permissions de l'utilisateur
const menuItems = computed(() => {
    return filterMenuItems(originalMenuItems);
});
</script>

<style scoped>
/* Barre de défilement fine du menu latéral */
.sidebar-scroll {
    scrollbar-width: thin;
    scrollbar-color: rgba(148, 163, 184, 0.35) transparent;
}

.sidebar-scroll::-webkit-scrollbar {
    width: 6px;
}

.sidebar-scroll::-webkit-scrollbar-track {
    background: transparent;
}

.sidebar-scroll::-webkit-scrollbar-thumb {
    border-radius: 9999px;
    background-color: rgba(148, 163, 184, 0.35);
}

.sidebar-scroll::-webkit-scrollbar-thumb:hover {
    background-color: rgba(148, 163, 184, 0.55);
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

@keyframes wave-hand {
    0%,
    60%,
    100% {
        transform: rotate(0deg);
    }
    70% {
        transform: rotate(16deg);
    }
    80% {
        transform: rotate(-10deg);
    }
    90% {
        transform: rotate(12deg);
    }
}

.animate-wave-hand {
    animation: wave-hand 2.2s ease-in-out infinite;
}

/* Amélioration des ombres pour effet 3D */
.shadow-3xl {
    box-shadow:
        0 35px 60px -12px rgba(0, 0, 0, 0.5),
        0 0 0 1px rgba(255, 255, 255, 0.1),
        inset 0 2px 0 rgba(255, 255, 255, 0.5),
        inset 0 -2px 0 rgba(0, 0, 0, 0.3);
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

/* Éviter que les transformations 3D n'affectent la sidebar */
aside * {
    transform-style: flat !important;
}

/* S'assurer qu'aucun élément de la section principale ne bloque la sidebar */
.perspective-1000 {
    z-index: 1;
}
</style>
