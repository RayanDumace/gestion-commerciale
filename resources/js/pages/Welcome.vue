<template>
    <Head title="Bienvenue - ExcelTax Safe" />

    <div class="min-h-screen overflow-hidden bg-gradient-to-br from-green-50 via-white to-orange-50">
        <!-- Navigation Header -->
        <header class="fixed top-0 z-50 w-full border-b border-green-100 bg-white/80 backdrop-blur-md">
            <nav class="mx-auto flex max-w-7xl items-center justify-between px-6 py-4 lg:px-8">
                <div class="flex items-center space-x-3">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-green-500 to-green-600 shadow-lg">
                        <svg class="h-7 w-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"
                            />
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-green-800">ExcelTax Safe</h1>
                        <p class="text-xs text-gray-500">Solution de gestion intégrée</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <Link
                        v-if="isAuthenticated"
                        :href="route('accueil')"
                        class="group rounded-xl border-2 border-green-600 bg-green-600 px-8 py-3 text-base font-bold text-white shadow-xl transition-all hover:scale-105 hover:bg-green-700 hover:shadow-2xl"
                    >
                        <span class="flex items-center gap-2">
                            <svg class="h-5 w-5 transition-transform group-hover:rotate-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"
                                />
                            </svg>
                            Accueil
                        </span>
                    </Link>
                    <Link
                        v-else
                        :href="route('login')"
                        class="group animate-pulse-slow rounded-xl border-2 border-green-600 bg-gradient-to-r from-green-600 to-green-700 px-8 py-3 text-base font-bold text-white shadow-2xl transition-all hover:scale-110 hover:from-green-700 hover:to-green-800 hover:shadow-green-500/50"
                    >
                        <span class="flex items-center gap-2">
                            <svg class="h-5 w-5 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"
                                />
                            </svg>
                            Se connecter
                            <svg class="h-5 w-5 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </span>
                    </Link>
                </div>
            </nav>
        </header>

        <!-- Hero Section -->
        <section class="relative overflow-hidden pt-32 pb-20">
            <!-- Animated Background Elements -->
            <div class="absolute inset-0 overflow-hidden">
                <div class="animate-float absolute top-20 left-10 h-64 w-64 rounded-full bg-green-200/30 blur-3xl"></div>
                <div class="animate-float-delayed absolute right-10 bottom-20 h-96 w-96 rounded-full bg-orange-200/30 blur-3xl"></div>
                <div
                    class="animate-pulse-slow absolute top-1/2 left-1/2 h-72 w-72 -translate-x-1/2 -translate-y-1/2 rounded-full bg-green-100/20 blur-3xl"
                ></div>
                <div class="animate-spin-slow absolute top-40 right-20 h-48 w-48 rounded-full bg-blue-200/20 blur-2xl"></div>
                <div class="animate-ping-slow absolute bottom-40 left-40 h-32 w-32 rounded-full bg-purple-200/20 blur-2xl"></div>
            </div>

            <div class="relative mx-auto max-w-7xl px-6 lg:px-8">
                <div class="text-center">
                    <div
                        class="animate-fade-in-up mb-6 inline-flex items-center space-x-2 rounded-full bg-green-100 px-4 py-2 text-sm font-medium text-green-800"
                    >
                        <span class="relative flex h-2 w-2">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-green-400 opacity-75"></span>
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-green-500"></span>
                        </span>
                        <span>Solution de gestion complète pour votre entreprise</span>
                    </div>

                    <h1
                        class="animate-fade-in-up animation-delay-100 mb-6 text-5xl font-extrabold tracking-tight text-gray-900 sm:text-6xl lg:text-7xl"
                    >
                        Gérez votre entreprise
                        <span class="bg-gradient-to-r from-green-600 to-orange-500 bg-clip-text text-transparent">avec efficacité</span>
                    </h1>

                    <p class="animate-fade-in-up animation-delay-200 mx-auto max-w-3xl text-lg leading-8 text-gray-600 sm:text-xl">
                        ExcelTax Safe est une plateforme intégrée qui centralise la gestion de vos stocks, ventes, finances et production. Optimisez
                        vos opérations et prenez des décisions éclairées grâce à nos outils puissants.
                    </p>

                    <div class="animate-fade-in-up animation-delay-300 mt-10 flex items-center justify-center gap-4">
                        <Link
                            v-if="!isAuthenticated"
                            :href="route('login')"
                            class="group animate-pulse-slow relative overflow-hidden rounded-2xl bg-gradient-to-r from-green-600 via-green-700 to-green-800 px-12 py-5 text-xl font-extrabold text-white shadow-2xl transition-all hover:scale-110 hover:shadow-green-500/50"
                        >
                            <span class="relative z-10 flex items-center gap-3">
                                <svg class="h-6 w-6 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"
                                    />
                                </svg>
                                SE CONNECTER MAINTENANT
                                <svg
                                    class="h-6 w-6 transition-transform group-hover:translate-x-2"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </span>
                            <div
                                class="absolute inset-0 -z-0 bg-gradient-to-r from-green-700 via-green-800 to-green-900 opacity-0 transition-opacity group-hover:opacity-100"
                            ></div>
                            <div class="absolute inset-0 -z-10 animate-ping rounded-2xl bg-green-400 opacity-20"></div>
                        </Link>
                        <a
                            href="#features"
                            class="group rounded-xl border-2 border-gray-300 bg-white px-8 py-4 text-lg font-semibold text-gray-700 shadow-sm transition-all hover:scale-105 hover:border-green-600 hover:text-green-700 hover:shadow-md"
                        >
                            Découvrir les fonctionnalités
                            <svg
                                class="ml-2 inline-block h-5 w-5 transition-transform group-hover:translate-x-1"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                            </svg>
                        </a>
                    </div>
                </div>

                <!-- Hero Illustration -->
                <div class="animate-fade-in-up animation-delay-400 mt-16">
                    <div class="relative mx-auto max-w-5xl">
                        <div class="absolute inset-0 bg-gradient-to-r from-green-400 to-orange-400 opacity-20 blur-3xl"></div>
                        <div class="relative rounded-2xl bg-white p-8 shadow-2xl">
                            <svg class="h-auto w-full" viewBox="0 0 800 400" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <!-- Dashboard Illustration -->
                                <g class="animate-float">
                                    <!-- Main Dashboard Screen -->
                                    <rect x="50" y="50" width="700" height="300" rx="12" fill="url(#gradient1)" />
                                    <rect
                                        x="50"
                                        y="50"
                                        width="700"
                                        height="300"
                                        rx="12"
                                        stroke="#10B981"
                                        stroke-width="2"
                                        fill="none"
                                        class="animate-pulse-slow"
                                    />

                                    <!-- Header Bar -->
                                    <rect x="50" y="50" width="700" height="50" rx="12" fill="#10B981" fill-opacity="0.1" class="animate-pulse" />

                                    <!-- Sidebar -->
                                    <rect x="50" y="100" width="150" height="250" fill="#F3F4F6" />

                                    <!-- Content Cards with individual animations -->
                                    <g>
                                        <rect
                                            x="230"
                                            y="130"
                                            width="200"
                                            height="80"
                                            rx="8"
                                            fill="#10B981"
                                            fill-opacity="0.2"
                                            class="animate-pulse-slow"
                                        />
                                        <rect
                                            x="460"
                                            y="130"
                                            width="200"
                                            height="80"
                                            rx="8"
                                            fill="#F97316"
                                            fill-opacity="0.2"
                                            class="animate-pulse-slow animation-delay-100"
                                        />
                                        <rect
                                            x="230"
                                            y="240"
                                            width="200"
                                            height="80"
                                            rx="8"
                                            fill="#3B82F6"
                                            fill-opacity="0.2"
                                            class="animate-pulse-slow animation-delay-200"
                                        />
                                        <rect
                                            x="460"
                                            y="240"
                                            width="200"
                                            height="80"
                                            rx="8"
                                            fill="#8B5CF6"
                                            fill-opacity="0.2"
                                            class="animate-pulse-slow animation-delay-300"
                                        />
                                    </g>

                                    <!-- Progress bars animés -->
                                    <g class="animate-pulse">
                                        <rect x="250" y="150" width="160" height="8" rx="4" fill="#10B981" opacity="0.3" />
                                        <rect x="250" y="150" width="120" height="8" rx="4" fill="#10B981" class="animate-progress" />

                                        <rect x="480" y="150" width="160" height="8" rx="4" fill="#F97316" opacity="0.3" />
                                        <rect
                                            x="480"
                                            y="150"
                                            width="140"
                                            height="8"
                                            rx="4"
                                            fill="#F97316"
                                            class="animate-progress animation-delay-100"
                                        />
                                    </g>
                                </g>

                                <!-- Floating Icons -->
                                <g class="animate-float-delayed">
                                    <!-- Stock Icon -->
                                    <circle cx="100" cy="380" r="30" fill="#10B981" opacity="0.8" class="animate-pulse-slow" />
                                    <circle
                                        cx="100"
                                        cy="380"
                                        r="35"
                                        fill="none"
                                        stroke="#10B981"
                                        stroke-width="2"
                                        opacity="0.3"
                                        class="animate-ping-slow"
                                    />
                                    <path d="M95 375 L105 375 L105 385 L95 385 Z M90 370 L110 370 L110 375 L90 375 Z" fill="white" />

                                    <!-- Money Icon -->
                                    <circle cx="700" cy="380" r="30" fill="#F97316" opacity="0.8" class="animate-pulse-slow animation-delay-200" />
                                    <circle
                                        cx="700"
                                        cy="380"
                                        r="35"
                                        fill="none"
                                        stroke="#F97316"
                                        stroke-width="2"
                                        opacity="0.3"
                                        class="animate-ping-slow animation-delay-200"
                                    />
                                    <text x="700" y="390" text-anchor="middle" fill="white" font-size="24" font-weight="bold">F</text>
                                </g>

                                <!-- Animated Lines -->
                                <g>
                                    <line x1="80" y1="140" x2="160" y2="140" stroke="#10B981" stroke-width="3" opacity="0.5" class="animate-pulse" />
                                    <line
                                        x1="80"
                                        y1="160"
                                        x2="140"
                                        y2="160"
                                        stroke="#10B981"
                                        stroke-width="3"
                                        opacity="0.5"
                                        class="animation-delay-100 animate-pulse"
                                    />
                                    <line
                                        x1="80"
                                        y1="180"
                                        x2="150"
                                        y2="180"
                                        stroke="#10B981"
                                        stroke-width="3"
                                        opacity="0.5"
                                        class="animation-delay-200 animate-pulse"
                                    />

                                    <!-- Dots animés -->
                                    <circle cx="170" cy="140" r="3" fill="#10B981" class="animate-bounce" />
                                    <circle cx="150" cy="160" r="3" fill="#10B981" class="animation-delay-100 animate-bounce" />
                                    <circle cx="160" cy="180" r="3" fill="#10B981" class="animation-delay-200 animate-bounce" />
                                </g>

                                <!-- Gradients -->
                                <defs>
                                    <linearGradient id="gradient1" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" style="stop-color: #ffffff; stop-opacity: 1" />
                                        <stop offset="100%" style="stop-color: #f0fdf4; stop-opacity: 1" />
                                    </linearGradient>
                                </defs>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Features Section -->
        <section id="features" class="relative bg-white py-24">
            <div class="mx-auto max-w-7xl px-6 lg:px-8">
                <div class="text-center">
                    <h2 class="text-base font-semibold tracking-wide text-green-600 uppercase">Fonctionnalités</h2>
                    <p class="mt-2 text-4xl font-bold tracking-tight text-gray-900 sm:text-5xl">Tout ce dont vous avez besoin pour réussir</p>
                    <p class="mx-auto mt-4 max-w-2xl text-xl text-gray-600">
                        Une suite complète d'outils pour gérer tous les aspects de votre entreprise
                    </p>
                </div>

                <div class="mt-20 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                    <!-- Stock Management Card -->
                    <div
                        class="feature-card group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-8 shadow-lg transition-all hover:-translate-y-2 hover:rotate-1 hover:border-green-400 hover:shadow-2xl"
                    >
                        <div
                            class="group-hover:animate-spin-slow absolute top-0 right-0 h-32 w-32 translate-x-8 -translate-y-8 rounded-full bg-green-100 opacity-50 transition-transform group-hover:scale-150"
                        ></div>
                        <div class="relative">
                            <div
                                class="animate-pulse-slow mb-4 inline-flex h-16 w-16 items-center justify-center rounded-xl bg-gradient-to-br from-green-500 to-green-600 shadow-lg transition-all group-hover:scale-110 group-hover:rotate-12"
                            >
                                <svg
                                    class="h-8 w-8 text-white transition-transform group-hover:scale-125"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"
                                    />
                                </svg>
                            </div>
                            <h3 class="mb-2 text-xl font-bold text-gray-900">Gestion de Stock</h3>
                            <p class="mb-4 text-gray-600">
                                Suivez vos articles, entrepôts et mouvements de stock en temps réel. Optimisez vos inventaires et évitez les ruptures.
                            </p>
                            <ul class="space-y-2 text-sm text-gray-600">
                                <li class="flex items-center">
                                    <svg class="mr-2 h-4 w-4 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    Gestion multi-entrepôts
                                </li>
                                <li class="flex items-center">
                                    <svg class="mr-2 h-4 w-4 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    Alertes de stock critique
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Commercial Management Card -->
                    <div
                        class="feature-card group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-8 shadow-lg transition-all hover:-translate-y-2 hover:-rotate-1 hover:border-blue-400 hover:shadow-2xl"
                    >
                        <div
                            class="absolute top-0 right-0 h-32 w-32 translate-x-8 -translate-y-8 rounded-full bg-blue-100 opacity-50 transition-transform group-hover:scale-150 group-hover:animate-pulse"
                        ></div>
                        <div class="relative">
                            <div
                                class="animate-pulse-slow animation-delay-100 mb-4 inline-flex h-16 w-16 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 shadow-lg transition-all group-hover:scale-110 group-hover:-rotate-12"
                            >
                                <svg
                                    class="h-8 w-8 text-white transition-transform group-hover:scale-125"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"
                                    />
                                </svg>
                            </div>
                            <h3 class="mb-2 text-xl font-bold text-gray-900">Gestion Commerciale</h3>
                            <p class="mb-4 text-gray-600">
                                Créez des factures, proformas et bons de livraison. Suivez vos clients et analysez vos ventes en détail.
                            </p>
                            <ul class="space-y-2 text-sm text-gray-600">
                                <li class="flex items-center">
                                    <svg class="mr-2 h-4 w-4 text-blue-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    Facturation automatique
                                </li>
                                <li class="flex items-center">
                                    <svg class="mr-2 h-4 w-4 text-blue-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    Gestion des livraisons
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Financial Management Card -->
                    <div
                        class="feature-card group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-8 shadow-lg transition-all hover:-translate-y-2 hover:rotate-1 hover:border-orange-400 hover:shadow-2xl"
                    >
                        <div
                            class="absolute top-0 right-0 h-32 w-32 translate-x-8 -translate-y-8 rounded-full bg-orange-100 opacity-50 transition-transform group-hover:scale-150 group-hover:animate-bounce"
                        ></div>
                        <div class="relative">
                            <div
                                class="animate-pulse-slow animation-delay-200 mb-4 inline-flex h-16 w-16 items-center justify-center rounded-xl bg-gradient-to-br from-orange-500 to-orange-600 shadow-lg transition-all group-hover:scale-110 group-hover:rotate-12"
                            >
                                <svg
                                    class="h-8 w-8 text-white transition-transform group-hover:scale-125"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                    />
                                </svg>
                            </div>
                            <h3 class="mb-2 text-xl font-bold text-gray-900">Gestion Financière</h3>
                            <p class="mb-4 text-gray-600">
                                Gérez votre trésorerie, banques et caisses. Suivez les encaissements, décaissements et créances clients.
                            </p>
                            <ul class="space-y-2 text-sm text-gray-600">
                                <li class="flex items-center">
                                    <svg class="mr-2 h-4 w-4 text-orange-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    Gestion multi-caisses
                                </li>
                                <li class="flex items-center">
                                    <svg class="mr-2 h-4 w-4 text-orange-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    Rapprochement bancaire
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Production Management Card -->
                    <div
                        class="feature-card group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-8 shadow-lg transition-all hover:-translate-y-2 hover:-rotate-1 hover:border-purple-400 hover:shadow-2xl"
                    >
                        <div
                            class="group-hover:animate-spin-slow absolute top-0 right-0 h-32 w-32 translate-x-8 -translate-y-8 rounded-full bg-purple-100 opacity-50 transition-transform group-hover:scale-150"
                        ></div>
                        <div class="relative">
                            <div
                                class="animate-pulse-slow animation-delay-300 mb-4 inline-flex h-16 w-16 items-center justify-center rounded-xl bg-gradient-to-br from-purple-500 to-purple-600 shadow-lg transition-all group-hover:scale-110 group-hover:-rotate-12"
                            >
                                <svg
                                    class="h-8 w-8 text-white transition-transform group-hover:scale-125 group-hover:rotate-180"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"
                                    />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                            <h3 class="mb-2 text-xl font-bold text-gray-900">Gestion Production</h3>
                            <p class="mb-4 text-gray-600">
                                Planifiez et suivez vos ordres de production. Gérez les nomenclatures et calculez les coûts de production.
                            </p>
                            <ul class="space-y-2 text-sm text-gray-600">
                                <li class="flex items-center">
                                    <svg class="mr-2 h-4 w-4 text-purple-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    Ordres de production
                                </li>
                                <li class="flex items-center">
                                    <svg class="mr-2 h-4 w-4 text-purple-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    Nomenclatures (BOM)
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Conformité Card -->
                    <!-- Fonctionnalité de conformité : Assurez-vous que votre entreprise respecte toutes les normes et réglementations en vigueur -->
                    <div
                        class="feature-card group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-8 shadow-lg transition-all hover:-translate-y-2 hover:rotate-1 hover:border-indigo-400 hover:shadow-2xl"
                    >
                        <div
                            class="absolute top-0 right-0 h-32 w-32 translate-x-8 -translate-y-8 rounded-full bg-indigo-100 opacity-50 transition-transform group-hover:scale-150 group-hover:animate-pulse"
                        ></div>
                        <div class="relative">
                            <div
                                class="animate-pulse-slow animation-delay-400 mb-4 inline-flex h-16 w-16 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-indigo-600 shadow-lg transition-all group-hover:scale-110 group-hover:rotate-12"
                            >
                                <svg
                                    class="h-8 w-8 text-white transition-transform group-hover:scale-125"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"
                                    />
                                </svg>
                            </div>
                            <h3 class="mb-2 text-xl font-bold text-gray-900">Conformité</h3>
                            <p class="mb-4 text-gray-600">
                                Assurez-vous que votre entreprise respecte toutes les normes et réglementations en vigueur. Gérez vos obligations légales et fiscales en toute sérénité.
                            </p>
                            <ul class="space-y-2 text-sm text-gray-600">
                                <li class="flex items-center">
                                    <svg class="mr-2 h-4 w-4 text-indigo-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    Respect des normes
                                </li>
                                <li class="flex items-center">
                                    <svg class="mr-2 h-4 w-4 text-indigo-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    Obligations légales et fiscales
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Traçabilité Card -->
                    <!-- Fonctionnalité de traçabilité : Suivez l'origine et le parcours de vos produits et matières premières tout au long de la chaîne de production -->
                    <div
                        class="feature-card group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-8 shadow-lg transition-all hover:-translate-y-2 hover:-rotate-1 hover:border-teal-400 hover:shadow-2xl"
                    >
                        <div
                            class="group-hover:animate-spin-slow absolute top-0 right-0 h-32 w-32 translate-x-8 -translate-y-8 rounded-full bg-teal-100 opacity-50 transition-transform group-hover:scale-150"
                        ></div>
                        <div class="relative">
                            <div
                                class="animate-pulse-slow animation-delay-500 mb-4 inline-flex h-16 w-16 items-center justify-center rounded-xl bg-gradient-to-br from-teal-500 to-teal-600 shadow-lg transition-all group-hover:scale-110 group-hover:-rotate-12"
                            >
                                <svg
                                    class="h-8 w-8 text-white transition-transform group-hover:scale-125"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"
                                    />
                                </svg>
                            </div>
                            <h3 class="mb-2 text-xl font-bold text-gray-900">Traçabilité</h3>
                            <p class="mb-4 text-gray-600">
                                Suivez l'origine et le parcours de vos produits et matières premières tout au long de la chaîne de production. Garantissez la qualité et la sécurité de vos produits.
                            </p>
                            <ul class="space-y-2 text-sm text-gray-600">
                                <li class="flex items-center">
                                    <svg class="mr-2 h-4 w-4 text-teal-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    Historique complet des produits
                                </li>
                                <li class="flex items-center">
                                    <svg class="mr-2 h-4 w-4 text-teal-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    Suivi de la chaîne de production
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Transportabilité Card -->
                    <!-- Fonctionnalité de transportabilité : Importez et exportez facilement vos données dans différents formats pour une meilleure interopérabilité -->
                    <div
                        class="feature-card group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-8 shadow-lg transition-all hover:-translate-y-2 hover:rotate-1 hover:border-rose-400 hover:shadow-2xl"
                    >
                        <div
                            class="absolute top-0 right-0 h-32 w-32 translate-x-8 -translate-y-8 rounded-full bg-rose-100 opacity-50 transition-transform group-hover:scale-150 group-hover:animate-bounce"
                        ></div>
                        <div class="relative">
                            <div
                                class="animate-pulse-slow animation-delay-600 mb-4 inline-flex h-16 w-16 items-center justify-center rounded-xl bg-gradient-to-br from-rose-500 to-rose-600 shadow-lg transition-all group-hover:scale-110 group-hover:rotate-12"
                            >
                                <svg
                                    class="h-8 w-8 text-white transition-transform group-hover:scale-125"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"
                                    />
                                </svg>
                            </div>
                            <h3 class="mb-2 text-xl font-bold text-gray-900">Transportabilité</h3>
                            <p class="mb-4 text-gray-600">
                                Importez et exportez facilement vos données dans différents formats pour une meilleure interopérabilité. Échangez vos informations avec d'autres systèmes en toute simplicité.
                            </p>
                            <ul class="space-y-2 text-sm text-gray-600">
                                <li class="flex items-center">
                                    <svg class="mr-2 h-4 w-4 text-rose-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    Import/Export multi-formats
                                </li>
                                <li class="flex items-center">
                                    <svg class="mr-2 h-4 w-4 text-rose-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    Interopérabilité avec autres systèmes
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Stats Section -->
        <section class="relative bg-gradient-to-r from-green-600 to-green-700 py-20">
            <div
                class="absolute inset-0 bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGRlZnM+PHBhdHRlcm4gaWQ9ImdyaWQiIHdpZHRoPSI2MCIgaGVpZ2h0PSI2MCIgcGF0dGVyblVuaXRzPSJ1c2VyU3BhY2VPblVzZSI+PHBhdGggZD0iTSAxMCAwIEwgMCAwIDAgMTAiIGZpbGw9Im5vbmUiIHN0cm9rZT0id2hpdGUiIHN0cm9rZS1vcGFjaXR5PSIwLjEiIHN0cm9rZS13aWR0aD0iMSIvPjwvcGF0dGVybj48L2RlZnM+PHJlY3Qgd2lkdGg9IjEwMCUiIGhlaWdodD0iMTAwJSIgZmlsbD0idXJsKCNncmlkKSIvPjwvc3ZnPg==')] opacity-20"
            ></div>

            <div class="relative mx-auto max-w-7xl px-6 lg:px-8">
                <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="text-center">
                        <div class="text-5xl font-bold text-white">100%</div>
                        <div class="mt-2 text-lg text-green-100">Intégré</div>
                        <p class="mt-1 text-sm text-green-200">Tous vos modules connectés</p>
                    </div>
                    <div class="text-center">
                        <div class="text-5xl font-bold text-white">24/7</div>
                        <div class="mt-2 text-lg text-green-100">Disponible</div>
                        <p class="mt-1 text-sm text-green-200">Accès à tout moment</p>
                    </div>
                    <div class="text-center">
                        <div class="text-5xl font-bold text-white">∞</div>
                        <div class="mt-2 text-lg text-green-100">Évolutif</div>
                        <p class="mt-1 text-sm text-green-200">Grandit avec votre entreprise</p>
                    </div>
                    <div class="text-center">
                        <div class="text-5xl font-bold text-white">
                            <svg class="inline-block h-12 w-12" fill="currentColor" viewBox="0 0 20 20">
                                <path
                                    fill-rule="evenodd"
                                    d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                        </div>
                        <div class="mt-2 text-lg text-green-100">Sécurisé</div>
                        <p class="mt-1 text-sm text-green-200">Vos données protégées</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA Section -->
        <section class="relative py-24">
            <div class="mx-auto max-w-7xl px-6 lg:px-8">
                <div
                    class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-green-600 via-green-700 to-orange-600 px-8 py-20 shadow-2xl sm:px-16"
                >
                    <div
                        class="absolute inset-0 bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iODAiIGhlaWdodD0iODAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGRlZnM+PHBhdHRlcm4gaWQ9ImdyaWQtc21hbGwiIHdpZHRoPSI4MCIgaGVpZ2h0PSI4MCIgcGF0dGVyblVuaXRzPSJ1c2VyU3BhY2VPblVzZSI+PGNpcmNsZSBjeD0iMiIgY3k9IjIiIHI9IjEiIGZpbGw9IndoaXRlIiBvcGFjaXR5PSIwLjIiLz48L3BhdHRlcm4+PC9kZWZzPjxyZWN0IHdpZHRoPSIxMDAlIiBoZWlnaHQ9IjEwMCUiIGZpbGw9InVybCgjZ3JpZC1zbWFsbCkiLz48L3N2Zz4=')] opacity-30"
                    ></div>

                    <div class="relative text-center">
                        <h2 class="text-4xl font-bold tracking-tight text-white sm:text-5xl">Prêt à transformer votre entreprise ?</h2>
                        <p class="mx-auto mt-6 max-w-2xl text-xl text-green-50">
                            Rejoignez les entreprises qui ont choisi ExcelTax Safe pour optimiser leur gestion et booster leur croissance.
                        </p>
                        <div class="mt-10 flex items-center justify-center gap-6">
                            <Link
                                v-if="!isAuthenticated"
                                :href="route('login')"
                                class="group animate-bounce-slow rounded-2xl bg-white px-12 py-5 text-xl font-black text-green-700 shadow-2xl transition-all hover:scale-110 hover:bg-green-50"
                            >
                                <span class="flex items-center gap-3">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"
                                        />
                                    </svg>
                                    SE CONNECTER
                                    <svg
                                        class="h-6 w-6 animate-pulse transition-transform group-hover:translate-x-2"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                    </svg>
                                </span>
                            </Link>
                            <Link
                                v-else
                                :href="route('accueil')"
                                class="group rounded-xl bg-white px-8 py-4 text-lg font-bold text-green-700 shadow-xl transition-all hover:scale-105 hover:bg-green-50"
                            >
                                Accueil
                                <svg
                                    class="ml-2 inline-block h-5 w-5 transition-transform group-hover:translate-x-1"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="border-t border-gray-200 bg-white py-12">
            <div class="mx-auto max-w-7xl px-6 lg:px-8">
                <div class="flex flex-col items-center justify-between gap-6 sm:flex-row">
                    <div class="flex items-center space-x-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-gradient-to-br from-green-500 to-green-600">
                            <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"
                                />
                            </svg>
                        </div>
                        <span class="text-lg font-bold text-gray-900">ExcelTax Safe</span>
                    </div>
                    <p class="text-center text-sm text-gray-600">© {{ new Date().getFullYear() }} ExcelTax Safe.</p>
                    <div class="flex gap-4">
                        <a href="#" class="text-gray-600 transition hover:text-green-600">
                            <span class="sr-only">Support</span>
                            <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z" />
                            </svg>
                        </a>
                        <a href="#" class="text-gray-600 transition hover:text-green-600">
                            <span class="sr-only">Contact</span>
                            <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24">
                                <path
                                    d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"
                                />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </footer>
    </div>
</template>

<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const isAuthenticated = computed(() => page.props.auth?.user);
</script>

<style scoped>
@keyframes float {
    0%,
    100% {
        transform: translateY(0px);
    }
    50% {
        transform: translateY(-20px);
    }
}

@keyframes float-delayed {
    0%,
    100% {
        transform: translateY(0px);
    }
    50% {
        transform: translateY(-15px);
    }
}

@keyframes fade-in-up {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes spin-slow {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}

@keyframes ping-slow {
    0% {
        transform: scale(1);
        opacity: 0.8;
    }
    50% {
        transform: scale(1.3);
        opacity: 0.3;
    }
    100% {
        transform: scale(1);
        opacity: 0.8;
    }
}

@keyframes bounce-slow {
    0%,
    100% {
        transform: translateY(0);
        animation-timing-function: cubic-bezier(0.8, 0, 1, 1);
    }
    50% {
        transform: translateY(-10px);
        animation-timing-function: cubic-bezier(0, 0, 0.2, 1);
    }
}

@keyframes progress {
    0% {
        width: 0%;
    }
    100% {
        width: 100%;
    }
}

.animate-float {
    animation: float 6s ease-in-out infinite;
}

.animate-float-delayed {
    animation: float-delayed 8s ease-in-out infinite;
    animation-delay: 1s;
}

.animate-pulse-slow {
    animation: pulse 4s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

.animate-spin-slow {
    animation: spin-slow 8s linear infinite;
}

.animate-ping-slow {
    animation: ping-slow 3s cubic-bezier(0, 0, 0.2, 1) infinite;
}

.animate-bounce-slow {
    animation: bounce-slow 2s ease-in-out infinite;
}

.animate-progress {
    animation: progress 2s ease-in-out infinite;
}

.animate-fade-in-up {
    animation: fade-in-up 0.8s ease-out forwards;
    opacity: 0;
}

.animation-delay-100 {
    animation-delay: 0.1s;
}

.animation-delay-200 {
    animation-delay: 0.2s;
}

.animation-delay-300 {
    animation-delay: 0.3s;
}

.animation-delay-400 {
    animation-delay: 0.4s;
}

html {
    scroll-behavior: smooth;
}

.feature-card {
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.feature-card:hover {
    transform: translateY(-12px) scale(1.03);
}
</style>
