<template>
    <div class="relative min-h-full overflow-hidden bg-slate-50">
        <!-- Ambiance de fond -->
        <div class="pointer-events-none absolute inset-x-0 top-0 h-96 bg-gradient-to-b from-emerald-100/80 via-teal-50/50 to-transparent"></div>
        <div class="pointer-events-none absolute -top-24 right-0 h-80 w-80 rounded-full bg-teal-200/30 blur-3xl"></div>
        <div class="pointer-events-none absolute top-1/3 -left-32 h-72 w-72 rounded-full bg-cyan-100/50 blur-3xl"></div>

        <div class="relative mx-auto max-w-7xl space-y-8 p-4 sm:p-6 lg:p-8">
            <!-- En-tête -->
            <section
                class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-700 p-6 text-white shadow-2xl shadow-emerald-900/20 sm:p-8"
            >
                <div class="pointer-events-none absolute -top-20 -right-10 h-64 w-64 rounded-full border border-white/10 bg-white/5"></div>
                <div class="pointer-events-none absolute -right-16 -bottom-24 h-56 w-56 rounded-full bg-cyan-300/20 blur-2xl"></div>
                <div class="pointer-events-none absolute top-8 right-1/3 h-20 w-20 rounded-full bg-white/10 blur-xl"></div>

                <div class="relative flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                    <div class="max-w-2xl">
                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold tracking-[0.18em] text-white/90 uppercase ring-1 ring-white/20"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"
                                />
                            </svg>
                            Réseau
                        </span>
                        <h1 class="mt-4 text-3xl font-bold tracking-tight sm:text-4xl">Paramètre Réseau</h1>
                        <p class="mt-3 max-w-xl text-sm leading-relaxed text-emerald-50/90 sm:text-base">
                            Choisissez où vos données sont hébergées et gardez une connexion fluide, sécurisée et toujours sous votre contrôle.
                        </p>
                    </div>

                    <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center lg:flex-col lg:items-end">
                        <div
                            class="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-sm font-medium ring-1 ring-white/20 backdrop-blur transition-colors"
                        >
                            <span class="relative flex h-2.5 w-2.5">
                                <span
                                    v-if="config.type !== 'sqlite'"
                                    class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-300 opacity-75"
                                ></span>
                                <span
                                    class="relative inline-flex h-2.5 w-2.5 rounded-full"
                                    :class="config.type === 'sqlite' ? 'bg-amber-300' : 'bg-emerald-300'"
                                ></span>
                            </span>
                            {{ config.type === 'sqlite' ? 'Mode local' : 'Mode en ligne' }}
                        </div>

                        <button
                            v-if="config.type === 'sqlite'"
                            type="button"
                            @click="requestSwitchToOnline"
                            :disabled="switching"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-white px-5 py-3 text-sm font-semibold text-emerald-700 shadow-lg shadow-emerald-950/10 transition-all duration-300 hover:-translate-y-0.5 hover:bg-emerald-50 focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-emerald-600 focus:outline-none active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
                        >
                            <svg v-if="switching" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path
                                    class="opacity-75"
                                    fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                ></path>
                            </svg>
                            <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                            {{ switching ? 'Passage en cours...' : 'Passer en ligne' }}
                        </button>

                        <button
                            v-else
                            type="button"
                            @click="requestSwitchToOffline"
                            :disabled="switching"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-white/10 px-5 py-3 text-sm font-semibold text-white ring-1 ring-white/30 backdrop-blur transition-all duration-300 hover:-translate-y-0.5 hover:bg-white/20 focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-emerald-600 focus:outline-none active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
                        >
                            <svg v-if="switching" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path
                                    class="opacity-75"
                                    fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                ></path>
                            </svg>
                            <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"
                                />
                            </svg>
                            {{ switching ? 'Passage en cours...' : 'Passer hors ligne' }}
                        </button>
                    </div>
                </div>
            </section>

            <!-- Message de statut -->
            <transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="-translate-y-2 opacity-0"
                enter-to-class="translate-y-0 opacity-100"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="translate-y-0 opacity-100"
                leave-to-class="-translate-y-2 opacity-0"
            >
                <div
                    v-if="message"
                    class="flex items-start gap-3 rounded-2xl border p-4 shadow-sm backdrop-blur"
                    :class="
                        messageType === 'success'
                            ? 'border-emerald-200 bg-emerald-50/90 text-emerald-900'
                            : 'border-rose-200 bg-rose-50/90 text-rose-900'
                    "
                >
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl"
                        :class="messageType === 'success' ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600'"
                    >
                        <svg v-if="messageType === 'success'" class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                            <path
                                fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                clip-rule="evenodd"
                            ></path>
                        </svg>
                        <svg v-else class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                            <path
                                fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                clip-rule="evenodd"
                            ></path>
                        </svg>
                    </div>
                    <p class="pt-1.5 text-sm font-medium">{{ friendlyMessage }}</p>
                </div>
            </transition>

            <div class="grid gap-6 lg:grid-cols-3">
                <!-- Formulaire -->
                <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-8 lg:col-span-2">
                    <div class="flex items-start gap-4">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-lg shadow-emerald-500/20"
                        >
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 7c0 1.657 3.582 3 8 3s8-1.343 8-3-3.582-3-8-3-8 1.343-8 3zm0 0v10c0 1.657 3.582 3 8 3s8-1.343 8-3V7m-16 5c0 1.657 3.582 3 8 3s8-1.343 8-3"
                                />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-xl font-semibold tracking-tight text-slate-900">Votre espace de données</h2>
                            <p class="mt-1 text-sm leading-relaxed text-slate-500">
                                Choisissez le mode qui correspond à votre façon de travailler. Vous pouvez en changer à tout moment.
                            </p>
                        </div>
                    </div>

                    <form @submit.prevent="saveConfig" class="mt-8 space-y-8">
                        <!-- Mode de fonctionnement -->
                        <div>
                            <p class="mb-3 text-sm font-semibold text-slate-700">Mode de fonctionnement</p>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <label
                                    class="group relative flex cursor-pointer flex-col rounded-2xl border p-5 transition-all duration-300 focus-within:ring-2 focus-within:ring-emerald-500 focus-within:ring-offset-2"
                                    :class="
                                        form.type === 'sqlite'
                                            ? 'border-emerald-500 bg-emerald-50/70 shadow-lg shadow-emerald-500/10'
                                            : 'border-slate-200 bg-white hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-md'
                                    "
                                >
                                    <input v-model="form.type" type="radio" value="sqlite" class="sr-only" @change="onTypeChange" />
                                    <div class="flex items-start justify-between gap-3">
                                        <div
                                            class="flex h-11 w-11 items-center justify-center rounded-xl transition-colors"
                                            :class="
                                                form.type === 'sqlite'
                                                    ? 'bg-emerald-500 text-white'
                                                    : 'bg-slate-100 text-slate-500 group-hover:bg-slate-200'
                                            "
                                        >
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                                                />
                                            </svg>
                                        </div>
                                        <span
                                            class="flex h-5 w-5 items-center justify-center rounded-full border-2 transition-colors"
                                            :class="
                                                form.type === 'sqlite' ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-slate-300 bg-white'
                                            "
                                        >
                                            <svg
                                                v-if="form.type === 'sqlite'"
                                                class="h-3.5 w-3.5"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </span>
                                    </div>
                                    <span class="mt-4 text-sm font-semibold text-slate-900">Mode local</span>
                                    <span class="mt-1 text-xs leading-relaxed text-slate-500">
                                        Vos données restent sur cet appareil, sans dépendre d'une connexion internet.
                                    </span>
                                </label>

                                <label
                                    class="group relative flex cursor-pointer flex-col rounded-2xl border p-5 transition-all duration-300 focus-within:ring-2 focus-within:ring-emerald-500 focus-within:ring-offset-2"
                                    :class="
                                        form.type === 'mysql'
                                            ? 'border-emerald-500 bg-emerald-50/70 shadow-lg shadow-emerald-500/10'
                                            : 'border-slate-200 bg-white hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-md'
                                    "
                                >
                                    <input v-model="form.type" type="radio" value="mysql" class="sr-only" @change="onTypeChange" />
                                    <div class="flex items-start justify-between gap-3">
                                        <div
                                            class="flex h-11 w-11 items-center justify-center rounded-xl transition-colors"
                                            :class="
                                                form.type === 'mysql'
                                                    ? 'bg-emerald-500 text-white'
                                                    : 'bg-slate-100 text-slate-500 group-hover:bg-slate-200'
                                            "
                                        >
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"
                                                />
                                            </svg>
                                        </div>
                                        <span
                                            class="flex h-5 w-5 items-center justify-center rounded-full border-2 transition-colors"
                                            :class="
                                                form.type === 'mysql' ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-slate-300 bg-white'
                                            "
                                        >
                                            <svg
                                                v-if="form.type === 'mysql'"
                                                class="h-3.5 w-3.5"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </span>
                                    </div>
                                    <span class="mt-4 text-sm font-semibold text-slate-900">Mode en ligne</span>
                                    <span class="mt-1 text-xs leading-relaxed text-slate-500">
                                        Vos données sont synchronisées sur un serveur sécurisé, accessibles depuis tous vos appareils.
                                    </span>
                                </label>
                            </div>
                        </div>

                        <!-- Connexion au serveur -->
                        <transition
                            enter-active-class="transition duration-300 ease-out"
                            enter-from-class="-translate-y-2 opacity-0"
                            enter-to-class="translate-y-0 opacity-100"
                            leave-active-class="transition duration-200 ease-in"
                            leave-from-class="translate-y-0 opacity-100"
                            leave-to-class="-translate-y-2 opacity-0"
                        >
                            <div v-if="form.type === 'mysql'" class="space-y-5 border-t border-slate-100 pt-8">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                                            />
                                        </svg>
                                    </span>
                                    <h3 class="text-base font-semibold text-slate-900">Connexion au serveur</h3>
                                </div>

                                <div class="grid gap-5 sm:grid-cols-2">
                                    <div class="sm:col-span-2">
                                        <label for="host" class="mb-2 block text-sm font-medium text-slate-700">Adresse du serveur</label>
                                        <div class="relative">
                                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M21 12a9 9 0 11-18 0 9 9 0 0118 0zM3.6 9h16.8M3.6 15h16.8"
                                                    />
                                                </svg>
                                            </span>
                                            <input
                                                id="host"
                                                v-model="form.host"
                                                type="text"
                                                placeholder="ex. serveur.mondomaine.com"
                                                class="w-full rounded-2xl border border-slate-200 bg-slate-50/70 py-3 pr-4 pl-11 text-sm text-slate-900 transition-all placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                                required
                                            />
                                        </div>
                                    </div>

                                    <div>
                                        <label for="database" class="mb-2 block text-sm font-medium text-slate-700">Nom de l'espace</label>
                                        <div class="relative">
                                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"
                                                    />
                                                </svg>
                                            </span>
                                            <input
                                                id="database"
                                                v-model="form.database"
                                                type="text"
                                                placeholder="Nom de votre espace"
                                                class="w-full rounded-2xl border border-slate-200 bg-slate-50/70 py-3 pr-4 pl-11 text-sm text-slate-900 transition-all placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                                required
                                            />
                                        </div>
                                    </div>

                                    <div>
                                        <label for="username" class="mb-2 block text-sm font-medium text-slate-700">Identifiant</label>
                                        <div class="relative">
                                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                                                    />
                                                </svg>
                                            </span>
                                            <input
                                                id="username"
                                                v-model="form.username"
                                                type="text"
                                                placeholder="Votre identifiant"
                                                class="w-full rounded-2xl border border-slate-200 bg-slate-50/70 py-3 pr-4 pl-11 text-sm text-slate-900 transition-all placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                                required
                                            />
                                        </div>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label for="password" class="mb-2 block text-sm font-medium text-slate-700">Mot de passe</label>
                                        <div class="relative">
                                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                                                    />
                                                </svg>
                                            </span>
                                            <input
                                                v-if="!showPassword"
                                                id="password"
                                                :value="displayPassword"
                                                type="password"
                                                autocomplete="current-password"
                                                :placeholder="isPasswordMasked ? 'Mot de passe sauvegardé' : '••••••••'"
                                                @input="handlePasswordInput"
                                                @focus="handlePasswordFocus"
                                                class="w-full rounded-2xl border border-slate-200 bg-slate-50/70 py-3 pr-12 pl-11 text-sm text-slate-900 transition-all placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                            />
                                            <input
                                                v-else
                                                id="password-text"
                                                :value="displayPassword"
                                                type="text"
                                                autocomplete="current-password"
                                                :placeholder="isPasswordMasked ? 'Mot de passe sauvegardé' : '••••••••'"
                                                @input="handlePasswordInput"
                                                @focus="handlePasswordFocus"
                                                class="w-full rounded-2xl border border-slate-200 bg-slate-50/70 py-3 pr-12 pl-11 text-sm text-slate-900 transition-all placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                            />
                                            <button
                                                type="button"
                                                @click="togglePasswordVisibility"
                                                class="absolute inset-y-0 right-0 z-10 flex cursor-pointer items-center pr-4 text-slate-400 transition-colors hover:text-emerald-600 focus:outline-none"
                                            >
                                                <svg v-if="showPassword" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"
                                                    />
                                                </svg>
                                                <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                    />
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                    />
                                                </svg>
                                            </button>
                                        </div>
                                        <p class="mt-2 text-xs text-slate-500">
                                            <span v-if="isPasswordMasked" class="inline-flex items-center gap-1 font-medium text-emerald-600">
                                                <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20">
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                                Mot de passe sauvegardé
                                            </span>
                                            <span v-else>Laissez vide si le mot de passe n'a pas changé.</span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </transition>

                        <!-- Actions -->
                        <div class="flex flex-col gap-4 border-t border-slate-100 pt-6 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                                <button
                                    v-if="form.type === 'mysql'"
                                    type="button"
                                    @click="testConnection"
                                    :disabled="testing || saving"
                                    class="inline-flex items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-slate-300 hover:bg-slate-50 hover:shadow-md focus:ring-2 focus:ring-emerald-500/30 focus:outline-none active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    <svg v-if="testing" class="h-4 w-4 animate-spin text-slate-500" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path
                                            class="opacity-75"
                                            fill="currentColor"
                                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                        ></path>
                                    </svg>
                                    <svg v-else class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                        />
                                    </svg>
                                    {{ testing ? 'Vérification...' : 'Vérifier la connexion' }}
                                </button>

                                <button
                                    v-if="form.type === 'mysql' && config.type === 'sqlite'"
                                    type="button"
                                    @click="openMigrationModal"
                                    :disabled="saving"
                                    class="inline-flex items-center justify-center gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3 text-sm font-semibold text-amber-700 shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-amber-300 hover:bg-amber-100 hover:shadow-md focus:ring-2 focus:ring-amber-500/30 focus:outline-none active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                        />
                                    </svg>
                                    Transférer mes données
                                </button>
                            </div>

                            <button
                                type="submit"
                                :disabled="saving || testing"
                                class="inline-flex items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-600/20 transition-all duration-300 hover:-translate-y-0.5 hover:from-emerald-500 hover:to-teal-500 hover:shadow-xl focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 focus:outline-none active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <svg v-if="saving" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path
                                        class="opacity-75"
                                        fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                    ></path>
                                </svg>
                                <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                {{ saving ? 'Sauvegarde...' : 'Sauvegarder' }}
                            </button>
                        </div>
                    </form>
                </section>

                <!-- Panneau latéral -->
                <aside class="space-y-5">
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-slate-100 text-slate-600">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"
                                    />
                                </svg>
                            </span>
                            <h3 class="text-base font-semibold text-slate-900">Votre configuration</h3>
                        </div>

                        <dl class="mt-5 space-y-4 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">Mode actuel</dt>
                                <dd>
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold"
                                        :class="config.type === 'sqlite' ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700'"
                                    >
                                        <span
                                            class="h-1.5 w-1.5 rounded-full"
                                            :class="config.type === 'sqlite' ? 'bg-amber-500' : 'bg-emerald-500'"
                                        ></span>
                                        {{ config.type === 'sqlite' ? 'Local' : 'En ligne' }}
                                    </span>
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">État</dt>
                                <dd
                                    class="inline-flex items-center gap-1.5 font-medium"
                                    :class="config.type === 'sqlite' ? 'text-amber-600' : 'text-emerald-600'"
                                >
                                    <span
                                        class="h-1.5 w-1.5 rounded-full"
                                        :class="config.type === 'sqlite' ? 'bg-amber-500' : 'bg-emerald-500'"
                                    ></span>
                                    {{ config.type === 'sqlite' ? 'Hors ligne' : 'Connecté' }}
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">Dernier transfert</dt>
                                <dd class="font-medium text-slate-700">{{ lastMigrationDate ? formatDate(lastMigrationDate) : '—' }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 to-slate-800 p-6 text-white shadow-lg">
                        <div class="pointer-events-none absolute -right-8 -bottom-10 h-32 w-32 rounded-full bg-emerald-400/10 blur-2xl"></div>
                        <div class="flex items-center gap-2 text-emerald-300">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                />
                            </svg>
                            <p class="text-xs font-semibold tracking-[0.16em] uppercase">Bon à savoir</p>
                        </div>
                        <ul class="mt-4 space-y-3 text-sm leading-relaxed text-slate-200">
                            <li class="flex gap-2.5">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-400"></span>
                                La synchronisation partielle suffit pour le travail quotidien.
                            </li>
                            <li class="flex gap-2.5">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-400"></span>
                                La synchronisation complète réaligne tout le snapshot : à lancer ponctuellement.
                            </li>
                            <li class="flex gap-2.5">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-400"></span>
                                Testez la connexion distante après un changement de réseau ou de serveur.
                            </li>
                        </ul>
                    </div>
                </aside>
            </div>

            <!-- Synchronisation des données -->
            <section class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex flex-col gap-4 border-b border-slate-100 px-6 py-5 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Synchronisation des données</h2>
                            <p class="text-xs text-slate-500">Réglez le rythme, lancez une action et vérifiez la connexion au serveur.</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold"
                            :class="form.sync_mode === 'automatic' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-700'"
                        >
                            <span class="h-1.5 w-1.5 rounded-full" :class="form.sync_mode === 'automatic' ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                            {{ syncStatusLabel }}
                        </span>
                        <span
                            class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold"
                            :class="syncStatus?.can_run ? 'bg-cyan-50 text-cyan-700' : 'bg-amber-50 text-amber-700'"
                        >
                            {{ syncStatus?.can_run ? 'Prêt' : 'Configuration requise' }}
                        </span>
                    </div>
                </div>

                <div class="space-y-6 px-6 py-6">
                    <div
                        v-if="syncFeedback"
                        class="rounded-2xl border px-4 py-3 text-sm"
                        :class="{
                            'border-emerald-200 bg-emerald-50 text-emerald-800': syncFeedback.type === 'success',
                            'border-rose-200 bg-rose-50 text-rose-800': syncFeedback.type === 'error',
                            'border-sky-200 bg-sky-50 text-sky-800': syncFeedback.type === 'info',
                        }"
                    >
                        <p class="break-words whitespace-pre-wrap">{{ syncFeedback.text }}</p>

                        <div v-if="syncProgress.active" class="mt-3">
                            <div class="mb-1.5 flex items-center justify-between gap-3 text-[11px] font-medium">
                                <span>{{ syncProgress.label }}</span>
                                <span>{{ syncProgress.total > 0 ? `${syncProgress.percent}%` : 'En cours...' }}</span>
                            </div>
                            <div class="h-2.5 overflow-hidden rounded-full bg-white/70 ring-1 ring-slate-200/70">
                                <div
                                    class="h-full rounded-full bg-emerald-500 transition-all duration-300"
                                    :class="syncProgress.total > 0 ? '' : 'w-1/3 animate-pulse'"
                                    :style="syncProgress.total > 0 ? { width: `${syncProgress.percent}%` } : undefined"
                                ></div>
                            </div>
                            <p class="mt-1.5 text-[11px] opacity-80">
                                <template v-if="syncProgress.total > 0">
                                    {{ syncProgress.processed }} / {{ syncProgress.total }} traité(s)
                                    <span v-if="syncStatus?.pending_changes !== undefined"> · {{ syncStatus.pending_changes }} en attente</span>
                                </template>
                                <template v-else>Préparation en cours, veuillez patienter...</template>
                            </p>
                        </div>

                        <details v-if="syncFeedback.details" class="mt-2">
                            <summary class="cursor-pointer text-[11px] font-semibold hover:underline">Voir le détail technique</summary>
                            <pre
                                class="mt-2 max-h-40 overflow-auto rounded-xl bg-white/70 p-3 text-[10px] leading-relaxed break-all whitespace-pre-wrap"
                                >{{ syncFeedback.details }}</pre
                            >
                        </details>
                    </div>

                    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.25fr)_minmax(0,0.75fr)]">
                        <!-- Réglages et actions -->
                        <div class="space-y-6">
                            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                                <div>
                                    <p class="text-xs font-semibold tracking-[0.18em] text-slate-400 uppercase">Mode de synchronisation</p>
                                    <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                        La partielle peut se lancer seule à intervalle régulier. La complète reste toujours manuelle.
                                    </p>
                                </div>

                                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                    <label
                                        class="relative flex cursor-pointer items-start gap-3 rounded-2xl border-2 p-4 transition-all"
                                        :class="
                                            form.sync_mode === 'manual'
                                                ? 'border-emerald-500 bg-emerald-50/50 shadow-sm'
                                                : 'border-slate-200 bg-white hover:border-slate-300'
                                        "
                                    >
                                        <input v-model="form.sync_mode" type="radio" value="manual" class="sr-only" @change="saveSyncSettings" />
                                        <span
                                            class="mt-0.5 flex h-5 w-5 items-center justify-center rounded-full border-2"
                                            :class="form.sync_mode === 'manual' ? 'border-emerald-500 bg-emerald-500' : 'border-slate-300 bg-white'"
                                        >
                                            <span v-if="form.sync_mode === 'manual'" class="h-1.5 w-1.5 rounded-full bg-white"></span>
                                        </span>
                                        <div>
                                            <p class="text-sm font-semibold text-slate-900">Manuelle</p>
                                            <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                                Vous lancez la synchronisation partielle quand vous le souhaitez.
                                            </p>
                                        </div>
                                    </label>

                                    <label
                                        class="relative flex cursor-pointer items-start gap-3 rounded-2xl border-2 p-4 transition-all"
                                        :class="
                                            form.sync_mode === 'automatic'
                                                ? 'border-emerald-500 bg-emerald-50/50 shadow-sm'
                                                : 'border-slate-200 bg-white hover:border-slate-300'
                                        "
                                    >
                                        <input v-model="form.sync_mode" type="radio" value="automatic" class="sr-only" @change="saveSyncSettings" />
                                        <span
                                            class="mt-0.5 flex h-5 w-5 items-center justify-center rounded-full border-2"
                                            :class="
                                                form.sync_mode === 'automatic' ? 'border-emerald-500 bg-emerald-500' : 'border-slate-300 bg-white'
                                            "
                                        >
                                            <span v-if="form.sync_mode === 'automatic'" class="h-1.5 w-1.5 rounded-full bg-white"></span>
                                        </span>
                                        <div>
                                            <p class="text-sm font-semibold text-slate-900">Automatique</p>
                                            <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                                La synchronisation partielle se lance périodiquement pendant que la page est ouverte.
                                            </p>
                                        </div>
                                    </label>
                                </div>

                                <div v-if="form.sync_mode === 'automatic'" class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                        <label for="sync_interval" class="text-sm font-medium text-slate-700">Fréquence automatique</label>
                                        <select
                                            id="sync_interval"
                                            v-model.number="form.sync_interval_minutes"
                                            @change="saveSyncSettings"
                                            class="block rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 sm:w-56"
                                        >
                                            <option v-for="minutes in syncIntervalOptions" :key="minutes" :value="minutes">
                                                Toutes les {{ minutes }} minutes
                                            </option>
                                        </select>
                                    </div>
                                    <p class="mt-2 text-xs leading-relaxed text-slate-500">
                                        La synchronisation partielle se lance toutes les {{ form.sync_interval_minutes }} minutes tant que cette page
                                        est ouverte.
                                    </p>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        <p class="text-xs font-semibold tracking-[0.18em] text-slate-400 uppercase">Périmètre des agences</p>
                                        <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                            Choisissez les agences à synchroniser sur cette machine. Les données des autres agences restent sur le
                                            serveur en ligne.
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        @click="saveSyncSettings"
                                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                                    >
                                        Enregistrer le périmètre
                                    </button>
                                </div>

                                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                    <label
                                        class="relative flex cursor-pointer items-start gap-3 rounded-2xl border-2 p-4 transition-all"
                                        :class="
                                            form.sync_scope_mode === 'all'
                                                ? 'border-emerald-500 bg-emerald-50/50 shadow-sm'
                                                : 'border-slate-200 bg-white hover:border-slate-300'
                                        "
                                    >
                                        <input v-model="form.sync_scope_mode" type="radio" value="all" class="sr-only" />
                                        <span
                                            class="mt-0.5 flex h-5 w-5 items-center justify-center rounded-full border-2"
                                            :class="
                                                form.sync_scope_mode === 'all' ? 'border-emerald-500 bg-emerald-500' : 'border-slate-300 bg-white'
                                            "
                                        >
                                            <span v-if="form.sync_scope_mode === 'all'" class="h-1.5 w-1.5 rounded-full bg-white"></span>
                                        </span>
                                        <div>
                                            <p class="text-sm font-semibold text-slate-900">Toutes les agences</p>
                                            <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                                Synchroniser toutes les données (comportement par défaut).
                                            </p>
                                        </div>
                                    </label>
                                    <label
                                        class="relative flex cursor-pointer items-start gap-3 rounded-2xl border-2 p-4 transition-all"
                                        :class="
                                            form.sync_scope_mode === 'selected'
                                                ? 'border-emerald-500 bg-emerald-50/50 shadow-sm'
                                                : 'border-slate-200 bg-white hover:border-slate-300'
                                        "
                                    >
                                        <input v-model="form.sync_scope_mode" type="radio" value="selected" class="sr-only" />
                                        <span
                                            class="mt-0.5 flex h-5 w-5 items-center justify-center rounded-full border-2"
                                            :class="
                                                form.sync_scope_mode === 'selected'
                                                    ? 'border-emerald-500 bg-emerald-500'
                                                    : 'border-slate-300 bg-white'
                                            "
                                        >
                                            <span v-if="form.sync_scope_mode === 'selected'" class="h-1.5 w-1.5 rounded-full bg-white"></span>
                                        </span>
                                        <div>
                                            <p class="text-sm font-semibold text-slate-900">Agences sélectionnées</p>
                                            <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                                Synchroniser uniquement les agences choisies (et leurs données liées).
                                            </p>
                                        </div>
                                    </label>
                                </div>

                                <div v-if="form.sync_scope_mode === 'selected'" class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                                    <p class="text-xs font-medium text-slate-600">Agences disponibles</p>
                                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                        <label
                                            v-for="agence in syncStatus?.available_agences ?? []"
                                            :key="agence.uuid"
                                            class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700"
                                        >
                                            <input
                                                type="checkbox"
                                                :value="agence.uuid"
                                                v-model="form.sync_agence_uuids"
                                                class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                            />
                                            <span class="min-w-0 truncate">
                                                <span class="font-medium">{{ agence.libelle || agence.identifiant || agence.uuid }}</span>
                                                <span v-if="agence.identifiant" class="text-xs text-slate-400"> ({{ agence.identifiant }})</span>
                                            </span>
                                        </label>
                                    </div>
                                    <p v-if="!syncStatus?.available_agences?.length" class="mt-2 text-xs text-slate-500">Aucune agence trouvée.</p>
                                    <p class="mt-3 text-xs text-amber-700">
                                        Si aucune agence n'est sélectionnée, le système basculera sur “Toutes les agences”.
                                    </p>
                                </div>

                                <div
                                    v-if="syncStatus?.scope_mode === 'selected'"
                                    class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800"
                                >
                                    Périmètre actif :
                                    {{
                                        (syncStatus.scope_agences || []).map((a) => a.libelle || a.identifiant || a.uuid).join(', ') ||
                                        'Agences sélectionnées'
                                    }}
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                                <div>
                                    <p class="text-xs font-semibold tracking-[0.18em] text-slate-400 uppercase">Actions</p>
                                    <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                        Utilisez la partielle au quotidien. Lancez la complète pour réaligner le périmètre sélectionné.
                                    </p>
                                </div>

                                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                    <button
                                        type="button"
                                        @click="runPartialSync()"
                                        :disabled="!canRunSync"
                                        class="group flex flex-col items-start rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 text-left transition-all hover:-translate-y-0.5 hover:border-emerald-300 hover:bg-emerald-100/70 hover:shadow-sm disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0"
                                    >
                                        <span class="flex items-center gap-2 text-sm font-semibold text-emerald-900">
                                            <svg v-if="syncing" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path
                                                    class="opacity-75"
                                                    fill="currentColor"
                                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                                ></path>
                                            </svg>
                                            <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                                />
                                            </svg>
                                            {{ syncing ? 'Synchronisation...' : 'Synchronisation partielle' }}
                                        </span>
                                        <span class="mt-1.5 text-xs leading-relaxed text-emerald-800/80">
                                            Envoie et reçoit les opérations récentes. Rapide, à utiliser régulièrement.
                                        </span>
                                        <span
                                            class="mt-3 inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-700"
                                        >
                                            Rapide
                                        </span>
                                    </button>

                                    <button
                                        type="button"
                                        @click="runFullSync()"
                                        :disabled="!canRunSync"
                                        class="group flex flex-col items-start rounded-2xl border border-cyan-200 bg-cyan-50/70 p-4 text-left transition-all hover:-translate-y-0.5 hover:border-cyan-300 hover:bg-cyan-100/70 hover:shadow-sm disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0"
                                    >
                                        <span class="flex items-center gap-2 text-sm font-semibold text-cyan-900">
                                            <svg v-if="syncing" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path
                                                    class="opacity-75"
                                                    fill="currentColor"
                                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                                ></path>
                                            </svg>
                                            <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"
                                                />
                                            </svg>
                                            Synchronisation complète
                                        </span>
                                        <span class="mt-1.5 text-xs leading-relaxed text-cyan-800/80">
                                            Snapshot distant + envoi complet. À lancer manuellement pour un alignement total.
                                        </span>
                                        <span
                                            class="mt-3 inline-flex items-center rounded-full bg-cyan-100 px-2 py-0.5 text-[11px] font-semibold text-cyan-700"
                                        >
                                            Manuelle uniquement
                                        </span>
                                    </button>
                                </div>
                            </div>

                            <p
                                v-if="!syncStatus?.remote_configured"
                                class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-800"
                            >
                                Le serveur distant n’est pas configuré. Renseignez l’adresse du serveur web, l’ID (si fourni) et la clé
                                d’authentification dans le bloc “Serveur distant”, puis enregistrez.
                            </p>
                            <p
                                v-else-if="config.type !== 'sqlite'"
                                class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-800"
                            >
                                La synchronisation push/pull locale ↔ en ligne est disponible lorsque l’application est en mode local (SQLite).
                            </p>
                        </div>

                        <!-- État et connexion -->
                        <div class="space-y-6">
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-xs font-semibold tracking-[0.18em] text-slate-400 uppercase">Serveur distant</p>
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                        :class="syncStatus?.remote_configured ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                                    >
                                        {{ syncStatus?.remote_configured ? 'Configuré' : 'Incomplet' }}
                                    </span>
                                </div>

                                <dl class="mt-4 space-y-3 text-sm">
                                    <div>
                                        <dt class="text-xs font-medium text-slate-500">Adresse du serveur web</dt>
                                        <dd class="mt-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm break-all text-slate-800">
                                            {{ syncStatus?.remote_url || 'Non configuré' }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs font-medium text-slate-500">ID application / site</dt>
                                        <dd class="mt-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm break-all text-slate-800">
                                            {{ syncStatus?.remote_app_id || '—' }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs font-medium text-slate-500">Clé d’authentification</dt>
                                        <dd class="mt-1 flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2">
                                            <span class="min-w-0 flex-1 font-mono text-xs break-all text-slate-800">{{ maskedSyncToken }}</span>
                                            <button
                                                type="button"
                                                class="shrink-0 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-50 hover:text-slate-600 disabled:opacity-50"
                                                :disabled="loadingSyncToken || !syncStatus?.has_remote_token"
                                                @click="toggleSyncTokenReveal"
                                                :title="showSyncToken ? 'Masquer la clé' : 'Afficher la clé'"
                                            >
                                                <svg v-if="loadingSyncToken" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path
                                                        class="opacity-75"
                                                        fill="currentColor"
                                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                                    ></path>
                                                </svg>
                                                <svg v-else-if="showSyncToken" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"
                                                    />
                                                </svg>
                                                <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                    />
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                    />
                                                </svg>
                                            </button>
                                        </dd>
                                    </div>
                                </dl>

                                <div class="mt-4 flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        @click="openSyncConfigEditModal"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800"
                                    >
                                        Modifier
                                    </button>
                                    <button
                                        type="button"
                                        @click="testRemoteSyncConnection"
                                        :disabled="testingRemoteSync || !syncStatus?.remote_configured"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-sky-200 bg-sky-50 px-4 py-2.5 text-sm font-semibold text-sky-800 shadow-sm transition hover:bg-sky-100 disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        <svg v-if="testingRemoteSync" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path
                                                class="opacity-75"
                                                fill="currentColor"
                                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                            ></path>
                                        </svg>
                                        {{ testingRemoteSync ? 'Test en cours...' : 'Tester la connexion' }}
                                    </button>
                                </div>

                                <div
                                    v-if="syncConfigFeedback"
                                    class="mt-3 rounded-xl border px-3 py-2 text-xs"
                                    :class="
                                        syncConfigFeedback.type === 'success'
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                            : 'border-rose-200 bg-rose-50 text-rose-800'
                                    "
                                >
                                    {{ syncConfigFeedback.text }}
                                </div>

                                <div
                                    v-if="remoteSyncTestResult"
                                    class="mt-3 rounded-xl border px-3 py-2 text-xs"
                                    :class="
                                        remoteSyncTestResult.type === 'success'
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                            : 'border-rose-200 bg-rose-50 text-rose-800'
                                    "
                                >
                                    <p class="font-semibold">
                                        {{ remoteSyncTestResult.type === 'success' ? 'Connexion établie' : 'Connexion non établie' }}
                                    </p>
                                    <p class="mt-1 max-h-40 overflow-auto leading-relaxed break-words whitespace-pre-wrap">
                                        {{ remoteSyncTestResult.text }}
                                        <span v-if="remoteSyncTestResult.durationMs != null"> ({{ remoteSyncTestResult.durationMs }} ms)</span>
                                    </p>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-xs font-semibold tracking-[0.18em] text-slate-400 uppercase">Dernière activité</p>
                                    <button
                                        type="button"
                                        @click="loadSyncStatus"
                                        :disabled="loadingSyncStatus"
                                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-medium text-slate-600 shadow-sm transition-all hover:bg-slate-50 disabled:opacity-50"
                                    >
                                        <svg
                                            :class="['h-3 w-3', loadingSyncStatus ? 'animate-spin' : '']"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                            />
                                        </svg>
                                        Actualiser
                                    </button>
                                </div>
                                <dl class="mt-4 space-y-4 text-sm">
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-slate-500">Changements en attente</dt>
                                        <dd>
                                            <span
                                                class="inline-flex min-w-8 items-center justify-center rounded-full bg-white px-2.5 py-1 text-sm font-semibold text-slate-900 ring-1 ring-slate-200"
                                            >
                                                {{ syncStatus?.pending_changes ?? 0 }}
                                            </span>
                                        </dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="text-slate-500">Dernier envoi</dt>
                                        <dd class="text-right">
                                            <p class="font-medium text-slate-900">{{ formatDateTime(syncStatus?.last_push?.finished_at) }}</p>
                                            <p class="text-xs text-slate-500">
                                                {{
                                                    syncStatus?.last_push
                                                        ? `${syncRunStatusLabel(syncStatus.last_push.status)} · ${syncStatus.last_push.pushed_count ?? 0} envoyés`
                                                        : 'Aucun'
                                                }}
                                            </p>
                                        </dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="text-slate-500">Dernière réception</dt>
                                        <dd class="text-right">
                                            <p class="font-medium text-slate-900">{{ formatDateTime(syncStatus?.last_pull?.finished_at) }}</p>
                                            <p class="text-xs text-slate-500">
                                                {{
                                                    syncStatus?.last_pull
                                                        ? `${syncRunStatusLabel(syncStatus.last_pull.status)} · ${syncStatus.last_pull.pulled_count ?? 0} reçus`
                                                        : 'Aucun'
                                                }}
                                            </p>
                                        </dd>
                                    </div>
                                </dl>
                                <div v-if="syncLastError" class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                                    <p class="font-semibold">Dernière erreur de synchronisation</p>
                                    <p class="mt-1 break-words">{{ syncLastError.summary }}</p>
                                    <details v-if="syncLastError.details" class="mt-2">
                                        <summary class="cursor-pointer text-[11px] font-semibold text-rose-600 hover:underline">
                                            Voir le détail technique
                                        </summary>
                                        <pre
                                            class="mt-2 max-h-40 overflow-auto rounded-lg bg-white/70 p-2 text-[10px] leading-relaxed break-all whitespace-pre-wrap"
                                            >{{ syncLastError.details }}</pre
                                        >
                                    </details>
                                </div>

                                <button
                                    type="button"
                                    @click="loadSyncReport()"
                                    :disabled="loadingSyncReport"
                                    class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition-all hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                        />
                                    </svg>
                                    Voir le rapport détaillé
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Historique des transferts de données -->
            <section
                v-if="form.type === 'mysql' && config.type === 'sqlite'"
                class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm"
            >
                <div class="flex flex-col gap-3 border-b border-slate-100 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-slate-100 text-slate-600">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                                />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Historique des transferts de données</h2>
                            <p class="text-xs text-slate-500">Retrouvez les transferts effectués entre le mode local et l’espace en ligne.</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="loadMigrationHistory"
                        :disabled="loadingHistory"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition-all hover:bg-slate-50 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none disabled:opacity-50"
                    >
                        <svg v-if="loadingHistory" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path
                                class="opacity-75"
                                fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                            ></path>
                        </svg>
                        <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                            />
                        </svg>
                        Actualiser
                    </button>
                </div>

                <div v-if="loadingHistory" class="flex flex-col items-center justify-center py-12">
                    <div class="h-9 w-9 animate-spin rounded-full border-2 border-slate-200 border-t-emerald-600"></div>
                    <p class="mt-3 text-sm text-slate-500">Chargement de l'historique...</p>
                </div>

                <div v-else-if="migrationHistory.length === 0" class="flex flex-col items-center justify-center px-6 py-12 text-center">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                            />
                        </svg>
                    </span>
                    <p class="mt-4 text-sm font-medium text-slate-700">Aucun transfert pour le moment</p>
                    <p class="mt-1 text-xs text-slate-500">Vos prochains transferts apparaîtront ici.</p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50/80">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">Données jusqu'au</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">Statut</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">Sections</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">Éléments</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">Durée</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="migration in migrationHistory"
                                :key="migration.id"
                                @click="openMigrationDetails(migration)"
                                class="cursor-pointer transition-colors hover:bg-emerald-50/40"
                            >
                                <td class="px-6 py-4 text-sm font-medium whitespace-nowrap text-slate-900">
                                    {{ new Date(migration.date_execution).toLocaleDateString('fr-FR') }}
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-slate-600">
                                    {{ new Date(migration.date_migration).toLocaleDateString('fr-FR') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        :class="{
                                            'bg-emerald-50 text-emerald-700': migration.statut === 'reussie',
                                            'bg-rose-50 text-rose-700': migration.statut === 'echec',
                                            'bg-amber-50 text-amber-700': migration.statut === 'en_cours',
                                        }"
                                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                                    >
                                        {{ migration.statut === 'reussie' ? 'Réussie' : migration.statut === 'echec' ? 'Échec' : 'En cours' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-slate-600">{{ migration.nombre_tables || 0 }}</td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-slate-600">{{ migration.nombre_enregistrements || 0 }}</td>
                                <td class="px-6 py-4 text-sm whitespace-nowrap text-slate-600">
                                    <span v-if="migration.debut_migration && migration.fin_migration">
                                        {{ Math.round((new Date(migration.fin_migration) - new Date(migration.debut_migration)) / 1000) }}s
                                    </span>
                                    <span v-else>—</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- Modal de confirmation de changement de mode -->
        <div
            v-if="showSwitchModeModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            aria-labelledby="switch-mode-modal-title"
            @click="closeSwitchModeModal"
        >
            <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl" @click.stop>
                <div class="px-6 py-5 sm:p-6">
                    <div class="flex items-start gap-4">
                        <div
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl"
                            :class="pendingSwitchMode === 'online' ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600'"
                        >
                            <svg v-if="pendingSwitchMode === 'online'" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"
                                />
                            </svg>
                            <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                                />
                            </svg>
                        </div>
                        <div>
                            <h3 id="switch-mode-modal-title" class="text-lg font-semibold text-slate-900">
                                {{ pendingSwitchMode === 'online' ? 'Passer en mode en ligne' : 'Passer en mode hors ligne' }}
                            </h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-500">
                                {{
                                    pendingSwitchMode === 'online'
                                        ? 'Vos données seront synchronisées avec votre serveur sécurisé. Vous pourrez revenir au mode local à tout moment.'
                                        : 'Toutes vos données resteront accessibles depuis cet appareil. La synchronisation en ligne sera interrompue.'
                                }}
                            </p>
                        </div>
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-3 bg-slate-50/80 px-6 py-4 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        @click="closeSwitchModeModal"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        @click="confirmSwitchMode"
                        :disabled="switching"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-600/20 transition-all hover:from-emerald-500 hover:to-teal-500 focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 focus:outline-none disabled:opacity-60"
                    >
                        <svg v-if="switching" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path
                                class="opacity-75"
                                fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                            ></path>
                        </svg>
                        {{ pendingSwitchMode === 'online' ? 'Passer en ligne' : 'Passer hors ligne' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de détails du transfert -->
        <div
            v-if="showMigrationDetailsModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
            @click="showMigrationDetailsModal = false"
        >
            <div class="relative z-10 flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl" @click.stop>
                <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/80 px-6 py-5">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900">Détails du transfert</h3>
                            <p v-if="selectedMigration" class="text-sm text-slate-500">
                                {{
                                    new Date(selectedMigration.date_execution).toLocaleDateString('fr-FR', {
                                        day: '2-digit',
                                        month: '2-digit',
                                        year: 'numeric',
                                        hour: '2-digit',
                                        minute: '2-digit',
                                    })
                                }}
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="showMigrationDetailsModal = false"
                        class="rounded-xl p-2 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="max-h-[calc(90vh-150px)] overflow-y-auto px-6 py-6">
                    <div v-if="selectedMigration" class="space-y-6">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="rounded-2xl bg-slate-50 p-4">
                                <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Date d'exécution</p>
                                <p class="mt-1 text-sm font-medium text-slate-900">
                                    {{
                                        new Date(selectedMigration.date_execution).toLocaleDateString('fr-FR', {
                                            day: '2-digit',
                                            month: '2-digit',
                                            year: 'numeric',
                                            hour: '2-digit',
                                            minute: '2-digit',
                                        })
                                    }}
                                </p>
                            </div>
                            <div class="rounded-2xl bg-slate-50 p-4">
                                <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Données jusqu'au</p>
                                <p class="mt-1 text-sm font-medium text-slate-900">
                                    {{ new Date(selectedMigration.date_migration).toLocaleDateString('fr-FR') }}
                                </p>
                            </div>
                            <div class="rounded-2xl bg-slate-50 p-4">
                                <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Statut</p>
                                <p class="mt-1">
                                    <span
                                        :class="{
                                            'bg-emerald-100 text-emerald-700': selectedMigration.statut === 'reussie',
                                            'bg-rose-100 text-rose-700': selectedMigration.statut === 'echec',
                                            'bg-amber-100 text-amber-700': selectedMigration.statut === 'en_cours',
                                        }"
                                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                                    >
                                        {{
                                            selectedMigration.statut === 'reussie'
                                                ? 'Réussie'
                                                : selectedMigration.statut === 'echec'
                                                  ? 'Échec'
                                                  : 'En cours'
                                        }}
                                    </span>
                                </p>
                            </div>
                            <div class="rounded-2xl bg-slate-50 p-4">
                                <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Durée</p>
                                <p class="mt-1 text-sm font-medium text-slate-900">
                                    <span v-if="selectedMigration.debut_migration && selectedMigration.fin_migration">
                                        {{
                                            Math.round(
                                                (new Date(selectedMigration.fin_migration) - new Date(selectedMigration.debut_migration)) / 1000,
                                            )
                                        }}s
                                    </span>
                                    <span v-else>—</span>
                                </p>
                            </div>
                        </div>

                        <div>
                            <h4 class="mb-3 text-base font-semibold text-slate-900">Sections transférées</h4>
                            <div v-if="getMigrationTables(selectedMigration).length > 0" class="overflow-hidden rounded-2xl border border-slate-100">
                                <table class="min-w-full divide-y divide-slate-100">
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">Section</th>
                                            <th class="px-4 py-3 text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">
                                                Éléments
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        <tr v-for="table in getMigrationTables(selectedMigration)" :key="table.table">
                                            <td class="px-4 py-3 text-sm font-medium whitespace-nowrap text-slate-900">{{ table.table }}</td>
                                            <td class="px-4 py-3 text-sm whitespace-nowrap text-slate-600">{{ table.records || 0 }}</td>
                                        </tr>
                                    </tbody>
                                    <tfoot class="bg-slate-50">
                                        <tr>
                                            <td class="px-4 py-3 text-sm font-semibold text-slate-900">Total</td>
                                            <td class="px-4 py-3 text-sm font-semibold text-slate-900">{{ getTotalRecords(selectedMigration) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <div v-else class="rounded-2xl bg-slate-50 py-6 text-center text-sm text-slate-500">Aucune section transférée</div>
                        </div>

                        <div v-if="selectedMigration.erreurs && Array.isArray(selectedMigration.erreurs) && selectedMigration.erreurs.length > 0">
                            <h4 class="mb-3 text-base font-semibold text-rose-900">Erreurs</h4>
                            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4">
                                <ul class="list-inside list-disc space-y-2 text-sm text-rose-800">
                                    <li v-for="(error, index) in selectedMigration.erreurs" :key="index">
                                        <span v-if="error.table" class="font-medium">{{ error.table }} :</span>
                                        {{ error.error || error }}
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end border-t border-slate-100 bg-slate-50/80 px-6 py-4">
                    <button
                        type="button"
                        @click="showMigrationDetailsModal = false"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none"
                    >
                        Fermer
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de transfert des données -->
        <div v-if="showMigrationModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="relative z-10 w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl" @click.stop>
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                />
                            </svg>
                        </div>
                        <h3 id="modal-title" class="text-lg font-semibold text-slate-900">Transférer les données vers l’espace en ligne</h3>
                    </div>
                    <button
                        @click="showMigrationModal = false"
                        class="rounded-xl p-2 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="px-6 py-5">
                    <p class="text-sm leading-relaxed text-slate-600">
                        Cette action va transférer vos données vers votre espace en ligne depuis le dernier transfert.
                    </p>

                    <div v-if="lastMigrationDate" class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
                        <p class="text-sm font-medium text-emerald-900"><strong>Dernier transfert :</strong> {{ formatDate(lastMigrationDate) }}</p>
                        <p class="mt-1 text-xs text-emerald-700">Seules les données ajoutées depuis cette date seront transférées.</p>
                    </div>

                    <div v-else class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-4">
                        <p class="text-sm font-medium text-amber-900"><strong>Premier transfert :</strong> toutes vos données seront transférées.</p>
                    </div>

                    <div v-if="hasMigrationToday" class="mt-4 rounded-2xl border border-orange-200 bg-orange-50 p-4">
                        <p class="text-sm font-medium text-orange-900">
                            <strong>⚠️ Attention :</strong> un transfert a déjà été effectué aujourd’hui. Il sera remplacé.
                        </p>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/80 px-6 py-4 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        @click="showMigrationModal = false"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        @click="migrateData"
                        :disabled="migrating"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-amber-500/20 transition-all hover:from-amber-400 hover:to-orange-400 focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 focus:outline-none disabled:opacity-50"
                    >
                        <svg v-if="migrating" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path
                                class="opacity-75"
                                fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                            ></path>
                        </svg>
                        {{ migrating ? 'Transfert en cours...' : 'Lancer le transfert' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de confirmation de sauvegarde -->
        <div
            v-if="showConfirmSaveModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
            aria-labelledby="confirm-save-modal-title"
            role="dialog"
            aria-modal="true"
        >
            <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl" @click.stop>
                <div class="px-6 py-5 sm:p-6">
                    <div class="flex items-start gap-4">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                                />
                            </svg>
                        </div>
                        <div>
                            <h3 id="confirm-save-modal-title" class="text-lg font-semibold text-slate-900">Confirmer la sauvegarde</h3>
                            <p class="mt-2 text-sm text-slate-500">La vérification de la connexion a échoué :</p>
                            <p class="mt-2 text-sm font-semibold text-rose-600">{{ friendlyConnectionTestError }}</p>
                            <p class="mt-3 text-sm leading-relaxed text-slate-500">
                                Voulez-vous quand même sauvegarder cette configuration ? La connexion ne fonctionnera pas tant que les paramètres
                                n'auront pas été corrigés.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-3 bg-slate-50/80 px-6 py-4 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        @click="showConfirmSaveModal = false"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        @click="confirmSaveConfig"
                        :disabled="saving"
                        class="rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-amber-500/20 transition-colors hover:bg-amber-400 focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 focus:outline-none disabled:opacity-50"
                    >
                        {{ saving ? 'Sauvegarde...' : 'Sauvegarder quand même' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal d'erreur de passage en ligne -->
        <div
            v-if="showSwitchOnlineErrorModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
            aria-labelledby="switch-online-error-modal-title"
            role="dialog"
            aria-modal="true"
        >
            <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl" @click.stop>
                <div class="px-6 py-5 sm:p-6">
                    <div class="flex items-start gap-4">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-rose-50 text-rose-600">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                                />
                            </svg>
                        </div>
                        <div>
                            <h3 id="switch-online-error-modal-title" class="text-lg font-semibold text-slate-900">
                                Impossible de passer en mode en ligne
                            </h3>
                            <p class="mt-2 text-sm text-slate-500">La connexion au serveur a échoué avec les paramètres enregistrés :</p>
                            <p class="mt-2 text-sm font-semibold text-rose-600">{{ friendlySwitchOnlineError }}</p>
                            <p class="mt-3 text-sm leading-relaxed text-slate-500">
                                Le système reste en mode local. Veuillez vérifier les paramètres de connexion puis réessayer.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-3 bg-slate-50/80 px-6 py-4 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        @click="closeSwitchOnlineErrorModal"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none"
                    >
                        Fermer
                    </button>
                    <button
                        type="button"
                        @click="correctConnectionParams"
                        class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-600/20 transition-colors hover:bg-emerald-500 focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 focus:outline-none"
                    >
                        Corriger les paramètres
                    </button>
                </div>
            </div>
        </div>
        <!-- Modal de rapport de synchronisation -->
        <div
            v-if="showSyncReportModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            @click="showSyncReportModal = false"
        >
            <div class="relative z-10 flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl" @click.stop>
                <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/80 px-6 py-5">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900">Rapport de synchronisation</h3>
                            <p class="text-sm text-slate-500">Résultat de la dernière synchronisation. L’historique est disponible sur demande.</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="showSyncReportModal = false"
                        class="rounded-xl p-2 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="max-h-[calc(90vh-150px)] overflow-y-auto px-6 py-6">
                    <div
                        v-if="syncReportError"
                        class="mb-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm break-words whitespace-pre-wrap text-rose-800"
                    >
                        {{ syncReportError }}
                    </div>

                    <div v-if="loadingSyncReport" class="flex flex-col items-center justify-center py-12">
                        <div class="h-9 w-9 animate-spin rounded-full border-2 border-slate-200 border-t-emerald-600"></div>
                        <p class="mt-3 text-sm text-slate-500">Chargement du rapport...</p>
                    </div>

                    <div v-else-if="(syncReport?.runs?.length ?? 0) === 0" class="flex flex-col items-center justify-center px-6 py-12 text-center">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                />
                            </svg>
                        </span>
                        <p class="mt-4 text-sm font-medium text-slate-700">Aucune synchronisation enregistrée</p>
                        <p class="mt-1 text-xs text-slate-500">Lancez une synchronisation partielle ou complète pour voir le rapport.</p>
                    </div>

                    <div v-else class="space-y-4">
                        <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Résultat actuel</p>
                        <template v-for="(run, index) in visibleSyncRuns" :key="run.id">
                            <div v-if="showSyncHistory && index === currentSyncGroup.length" class="pt-1">
                                <p class="mb-2 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Historique</p>
                            </div>
                            <article class="rounded-2xl border border-slate-200 bg-white p-4">
                                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-3">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">{{ syncRunTitle(run) }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">
                                            {{ formatDateTime(run.finished_at || run.started_at) }} · {{ formatSyncDuration(run.duration_ms) }}
                                        </p>
                                    </div>
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                        :class="{
                                            'bg-emerald-100 text-emerald-700': run.status === 'success',
                                            'bg-rose-100 text-rose-700': run.status === 'failed',
                                            'bg-amber-100 text-amber-700': run.status === 'running',
                                        }"
                                    >
                                        {{ run.status === 'success' ? 'Réussie' : run.status === 'failed' ? 'Échec' : 'En cours' }}
                                    </span>
                                </div>

                                <dl class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                                        <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Envoyés</dt>
                                        <dd class="mt-0.5 text-sm font-semibold text-slate-900">{{ run.pushed_count }}</dd>
                                    </div>
                                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                                        <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Reçus</dt>
                                        <dd class="mt-0.5 text-sm font-semibold text-slate-900">{{ run.pulled_count }}</dd>
                                    </div>
                                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                                        <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Conflits</dt>
                                        <dd class="mt-0.5 text-sm font-semibold text-slate-900">{{ run.conflict_count }}</dd>
                                    </div>
                                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                                        <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">En attente</dt>
                                        <dd class="mt-0.5 text-sm font-semibold text-slate-900">{{ run.pending_count }}</dd>
                                    </div>
                                </dl>

                                <button
                                    type="button"
                                    class="mt-3 inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50"
                                    @click="toggleSyncRunDetails(run.id)"
                                >
                                    <svg
                                        class="h-3.5 w-3.5 transition-transform"
                                        :class="{ 'rotate-90': expandedSyncRuns[run.id] }"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                    {{ expandedSyncRuns[run.id] ? 'Masquer le détail' : 'Voir le détail' }}
                                    <span
                                        v-if="sortedRunDetails(run.details).length > 0"
                                        class="rounded-full bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-500"
                                    >
                                        {{ sortedRunDetails(run.details).length }}
                                    </span>
                                </button>

                                <div v-if="expandedSyncRuns[run.id]" class="mt-3 space-y-3">
                                    <div v-if="reportTableEntries(run.tables).length > 0" class="overflow-hidden rounded-xl border border-slate-100">
                                        <p
                                            class="border-b border-slate-100 bg-slate-50 px-3 py-2 text-[11px] font-semibold tracking-wider text-slate-500 uppercase"
                                        >
                                            Résumé par section
                                        </p>
                                        <table class="min-w-full divide-y divide-slate-100 text-xs">
                                            <thead class="bg-slate-50">
                                                <tr>
                                                    <th class="px-3 py-2 text-left font-semibold tracking-wider text-slate-500 uppercase">Section</th>
                                                    <th class="px-3 py-2 text-right font-semibold tracking-wider text-slate-500 uppercase">
                                                        Envoyés
                                                    </th>
                                                    <th class="px-3 py-2 text-right font-semibold tracking-wider text-slate-500 uppercase">
                                                        Appliqués
                                                    </th>
                                                    <th class="px-3 py-2 text-right font-semibold tracking-wider text-slate-500 uppercase">
                                                        Conflits
                                                    </th>
                                                    <th class="px-3 py-2 text-right font-semibold tracking-wider text-slate-500 uppercase">
                                                        En attente
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100 bg-white">
                                                <tr v-for="[table, counts] in reportTableEntries(run.tables)" :key="table">
                                                    <td class="px-3 py-2 font-medium text-slate-900">{{ formatTableLabel(table) }}</td>
                                                    <td class="px-3 py-2 text-right text-slate-600">{{ counts.sent ?? 0 }}</td>
                                                    <td class="px-3 py-2 text-right text-slate-600">{{ counts.applied ?? 0 }}</td>
                                                    <td class="px-3 py-2 text-right text-slate-600">{{ counts.conflicts ?? 0 }}</td>
                                                    <td class="px-3 py-2 text-right text-slate-600">{{ counts.pending ?? 0 }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <div>
                                        <p class="mb-2 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Détail des éléments</p>

                                        <div
                                            v-if="sortedRunDetails(run.details).length > 0"
                                            class="overflow-hidden rounded-xl border border-slate-100"
                                        >
                                            <div class="max-h-72 overflow-auto">
                                                <table class="min-w-full divide-y divide-slate-100 text-xs">
                                                    <thead class="sticky top-0 bg-slate-50">
                                                        <tr>
                                                            <th class="px-3 py-2 text-left font-semibold tracking-wider text-slate-500 uppercase">
                                                                Sens
                                                            </th>
                                                            <th class="px-3 py-2 text-left font-semibold tracking-wider text-slate-500 uppercase">
                                                                Section
                                                            </th>
                                                            <th class="px-3 py-2 text-left font-semibold tracking-wider text-slate-500 uppercase">
                                                                Élément
                                                            </th>
                                                            <th class="px-3 py-2 text-left font-semibold tracking-wider text-slate-500 uppercase">
                                                                Opération
                                                            </th>
                                                            <th class="px-3 py-2 text-left font-semibold tracking-wider text-slate-500 uppercase">
                                                                Résultat
                                                            </th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-slate-100 bg-white">
                                                        <tr
                                                            v-for="(detail, index) in sortedRunDetails(run.details)"
                                                            :key="syncDetailKey(detail, index)"
                                                        >
                                                            <td class="px-3 py-2 whitespace-nowrap text-slate-600">
                                                                {{ syncDirectionLabel(detail.direction) }}
                                                            </td>
                                                            <td class="px-3 py-2 font-medium whitespace-nowrap text-slate-900">
                                                                {{ formatTableLabel(detail.table) }}
                                                            </td>
                                                            <td class="min-w-[14rem] px-3 py-2 text-slate-700">
                                                                <p class="font-medium text-slate-900">{{ detail.label || 'Sans libellé' }}</p>
                                                                <p class="mt-0.5 font-mono text-[10px] break-all text-slate-400">{{ detail.uuid }}</p>
                                                                <p v-if="detail.error" class="mt-1 text-[11px] break-words text-rose-600">
                                                                    {{ detail.error }}
                                                                </p>
                                                            </td>
                                                            <td class="px-3 py-2 whitespace-nowrap text-slate-600">
                                                                {{ syncOperationLabel(detail.operation) }}
                                                            </td>
                                                            <td class="px-3 py-2 whitespace-nowrap">
                                                                <span
                                                                    class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                                                    :class="syncResultClass(detail.result)"
                                                                >
                                                                    {{ syncResultLabel(detail.result) }}
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <p v-else class="rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-500">
                                            Aucun détail d’élément disponible pour cette exécution. Les anciennes synchronisations n’enregistrent pas
                                            encore ce niveau de détail.
                                        </p>
                                    </div>
                                </div>

                                <p
                                    v-if="run.error"
                                    class="mt-3 max-h-40 overflow-auto rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs break-all whitespace-pre-wrap text-rose-700"
                                >
                                    {{ run.error }}
                                </p>
                            </article>
                        </template>

                        <div v-if="historyRunCount > 0" class="pt-1">
                            <button
                                type="button"
                                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 transition hover:bg-slate-50"
                                @click="showSyncHistory = !showSyncHistory"
                            >
                                <svg
                                    class="h-3.5 w-3.5 transition-transform"
                                    :class="{ 'rotate-90': showSyncHistory }"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                                {{ showSyncHistory ? 'Masquer l’historique' : `Voir l’historique (${historyRunCount})` }}
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/80 px-6 py-4 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        @click="loadSyncReport()"
                        :disabled="loadingSyncReport"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none disabled:opacity-50"
                    >
                        Actualiser
                    </button>
                    <button
                        type="button"
                        @click="showSyncReportModal = false"
                        class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-600/20 transition-colors hover:bg-emerald-500 focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 focus:outline-none"
                    >
                        Fermer
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal modification config synchronisation -->
        <div
            v-if="showSyncConfigEditModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
            @click="showSyncConfigEditModal = false"
        >
            <div class="w-full max-w-lg rounded-3xl bg-white shadow-2xl" @click.stop>
                <div class="border-b border-slate-100 px-6 py-5">
                    <h3 class="text-lg font-semibold text-slate-900">Modifier le serveur de synchronisation</h3>
                    <p class="mt-1 text-sm text-slate-500">Ces informations permettent au logiciel de se connecter au serveur en ligne.</p>
                </div>
                <div class="space-y-4 px-6 py-5">
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-600">Adresse du serveur web</label>
                        <input
                            v-model="syncRemoteForm.url"
                            type="url"
                            placeholder="https://exemple.com"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-600">ID application / site</label>
                        <input
                            v-model="syncRemoteForm.app_id"
                            type="text"
                            placeholder="Ex: site-01"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-600">Clé d’authentification</label>
                        <input
                            v-model="syncRemoteForm.token"
                            type="password"
                            :placeholder="
                                syncStatus?.has_remote_token ? 'Laisser vide pour conserver la clé actuelle' : 'Coller la clé d’authentification'
                            "
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100"
                        />
                        <p class="mt-1 text-[11px] text-slate-500">Laissez vide pour ne pas changer la clé actuelle.</p>
                    </div>
                </div>
                <div class="flex justify-end gap-3 border-t border-slate-100 px-6 py-4">
                    <button
                        type="button"
                        @click="showSyncConfigEditModal = false"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        @click="requestSaveSyncConfig"
                        :disabled="savingSyncConfig"
                        class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500 disabled:opacity-60"
                    >
                        Enregistrer
                    </button>
                </div>
            </div>
        </div>

        <!-- Confirmation modification config synchronisation -->
        <div
            v-if="showSyncConfigConfirmModal"
            class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
            @click="showSyncConfigConfirmModal = false"
        >
            <div class="w-full max-w-md rounded-3xl bg-white shadow-2xl" @click.stop>
                <div class="px-6 py-5">
                    <h3 class="text-lg font-semibold text-slate-900">Confirmer la modification</h3>
                    <p class="mt-2 text-sm text-slate-600">
                        Voulez-vous vraiment enregistrer les modifications du serveur de synchronisation ? Une mauvaise configuration peut empêcher la
                        synchronisation.
                    </p>
                </div>
                <div class="flex justify-end gap-3 border-t border-slate-100 px-6 py-4">
                    <button
                        type="button"
                        @click="showSyncConfigConfirmModal = false"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        @click="confirmSaveSyncConfig"
                        :disabled="savingSyncConfig"
                        class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500 disabled:opacity-60"
                    >
                        {{ savingSyncConfig ? 'Enregistrement...' : 'Confirmer' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { computed, nextTick, onMounted, onUnmounted, reactive, ref } from 'vue';

interface DatabaseConfig {
    type: 'sqlite' | 'mysql';
    host?: string | null;
    port?: number | null;
    database?: string | null;
    username?: string | null;
    password?: string;
    charset?: string;
    collation?: string;
    sync_mode?: 'manual' | 'automatic';
    sync_interval_minutes?: number;
    sync_scope_mode?: 'all' | 'selected';
    sync_agence_uuids?: string[];
}

interface SyncAgenceOption {
    uuid: string;
    identifiant?: string | null;
    libelle?: string | null;
    type_agence?: string | null;
    statut?: string | null;
}

interface SyncStatus {
    mode: 'manual' | 'automatic';
    interval_minutes: number;
    remote_configured: boolean;
    remote_url?: string | null;
    remote_app_id?: string | null;
    has_remote_token?: boolean;
    can_run: boolean;
    pending_changes: number;
    scope_mode?: 'all' | 'selected';
    scope_agence_uuids?: string[];
    scope_agences?: SyncAgenceOption[];
    available_agences?: SyncAgenceOption[];
    last_push: {
        status: string;
        finished_at: string | null;
        pushed_count: number | null;
        error: string | null;
    } | null;
    last_pull: {
        status: string;
        finished_at: string | null;
        pulled_count: number | null;
        conflict_count: number | null;
        error: string | null;
    } | null;
}

interface SyncRunTableBreakdown {
    sent?: number;
    applied?: number;
    conflicts?: number;
    pending?: number;
}

interface SyncRunDetail {
    direction: 'push' | 'pull' | string;
    table: string;
    uuid: string;
    operation: string;
    result: string;
    label?: string | null;
    error?: string | null;
}

interface SyncRunReport {
    id: number;
    type: 'complete' | 'partial';
    direction: string;
    status: string;
    started_at: string | null;
    finished_at: string | null;
    duration_ms: number | null;
    pushed_count: number;
    pulled_count: number;
    conflict_count: number;
    pending_count: number;
    tables: Record<string, SyncRunTableBreakdown>;
    details: SyncRunDetail[];
    error: string | null;
}

// Initialiser le formulaire avec des valeurs vides, elles seront chargées depuis l'API
const form = reactive<DatabaseConfig>({
    type: 'sqlite',
    host: null,
    port: null,
    database: null,
    username: null,
    password: '',
    charset: 'utf8mb4',
    collation: 'utf8mb4_unicode_ci',
    sync_mode: 'manual',
    sync_interval_minutes: 30,
    sync_scope_mode: 'all',
    sync_agence_uuids: [],
});

const config = reactive<DatabaseConfig>({
    type: 'sqlite',
    host: null,
    port: null,
    database: null,
    username: null,
    charset: 'utf8mb4',
    collation: 'utf8mb4_unicode_ci',
    sync_mode: 'manual',
    sync_interval_minutes: 30,
    sync_scope_mode: 'all',
    sync_agence_uuids: [],
});

const syncIntervalOptions = [5, 15, 30, 60, 120];

// Stocker les valeurs MySQL sauvegardées pour les restaurer si nécessaire
const savedMysqlConfig = ref<Partial<DatabaseConfig>>({});

const message = ref('');
const messageType = ref<'success' | 'error'>('success');

const friendlyText = (text: string): string => {
    if (!text) {
        return '';
    }

    const normalized = text.toLowerCase();
    if (normalized.includes('unauthenticated')) {
        return 'Votre session a expiré. Rechargez la page puis réessayez.';
    }

    return text
        .replace(/base de données MySQL/gi, 'espace de données en ligne')
        .replace(/base de données SQLite/gi, 'espace de données local')
        .replace(/base de données/gi, 'espace de données')
        .replace(/Mode MySQL \(En ligne\)/gi, 'Mode en ligne')
        .replace(/Mode SQLite \(Hors ligne\)/gi, 'Mode local')
        .replace(/MySQL \(En ligne\)/gi, 'mode en ligne')
        .replace(/SQLite \(Hors ligne\)/gi, 'mode local')
        .replace(/\bMySQL\b/gi, 'le serveur')
        .replace(/\bSQLite\b/gi, 'le mode local')
        .replace(/\bSQL\b/gi, 'données')
        .replace(/\bmigrations?\b/gi, 'transfert');
};

const friendlyMessage = computed(() => friendlyText(message.value));

const saving = ref(false);
const testing = ref(false);
const migrating = ref(false);
const switching = ref(false);
const syncing = ref(false);
const loadingSyncStatus = ref(false);
const testingRemoteSync = ref(false);
const showMigrationModal = ref(false);
const showMigrationDetailsModal = ref(false);
const selectedMigration = ref<any>(null);
const syncStatus = ref<SyncStatus | null>(null);
const syncFeedback = ref<{ type: 'success' | 'error' | 'info'; text: string; details?: string | null } | null>(null);
const remoteSyncTestResult = ref<{ type: 'success' | 'error'; text: string; durationMs?: number | null } | null>(null);
const syncRemoteForm = reactive({
    url: '',
    app_id: '',
    token: '',
});
const savingSyncConfig = ref(false);
const showSyncToken = ref(false);
const syncConfigFeedback = ref<{ type: 'success' | 'error'; text: string } | null>(null);
const revealedSyncToken = ref('');
const syncTokenLoaded = ref(false);
const loadingSyncToken = ref(false);
const showSyncConfigEditModal = ref(false);
const showSyncConfigConfirmModal = ref(false);
const showSyncReportModal = ref(false);
const loadingSyncReport = ref(false);
const syncReport = ref<{ runs: SyncRunReport[] } | null>(null);
const syncReportError = ref('');
const expandedSyncRuns = ref<Record<number, boolean>>({});
const showSyncHistory = ref(false);
const toggleSyncRunDetails = (runId: number) => {
    expandedSyncRuns.value[runId] = !expandedSyncRuns.value[runId];
};

const syncRunGroups = computed<SyncRunReport[][]>(() => {
    const runs = syncReport.value?.runs ?? [];
    const groups: SyncRunReport[][] = [];

    for (const run of runs) {
        const last = groups[groups.length - 1];
        if (last) {
            const lastTime = Date.parse(last[0].started_at ?? last[0].finished_at ?? '') || 0;
            const runTime = Date.parse(run.started_at ?? run.finished_at ?? '') || 0;
            const sameWindow = Math.abs(lastTime - runTime) <= 5 * 60 * 1000;
            const hasPush = last.some((item) => item.direction === 'push');
            const hasPull = last.some((item) => item.direction === 'pull');
            const complements = (run.direction === 'push' && !hasPush) || (run.direction === 'pull' && !hasPull);

            if (sameWindow && complements && last.length < 2) {
                last.push(run);
                continue;
            }
        }

        groups.push([run]);
    }

    return groups;
});
const currentSyncGroup = computed(() => syncRunGroups.value[0] ?? []);
const visibleSyncRuns = computed(() => (showSyncHistory.value ? (syncReport.value?.runs ?? []) : currentSyncGroup.value));
const historyRunCount = computed(() => Math.max((syncReport.value?.runs?.length ?? 0) - currentSyncGroup.value.length, 0));
let syncTimer: ReturnType<typeof setInterval> | null = null;
const showConfirmSaveModal = ref(false);
const showSwitchOnlineErrorModal = ref(false);
const showSwitchModeModal = ref(false);
const pendingSwitchMode = ref<'online' | 'offline' | null>(null);
const switchOnlineError = ref<string>('');
const shouldSwitchOnlineAfterSave = ref(false);
const pendingSaveData = ref<any>(null);
const connectionTestError = ref<string>('');
const friendlyConnectionTestError = computed(() => friendlyText(connectionTestError.value));
const friendlySwitchOnlineError = computed(() => friendlyText(switchOnlineError.value));
const showPassword = ref(false);
const isPasswordMasked = ref(false);
const actualPassword = ref(''); // Stocker le vrai mot de passe saisi par l'utilisateur
const savedPasswordDecrypted = ref(''); // Stocker le mot de passe déchiffré du serveur
const passwordLoaded = ref(false); // Indique si le mot de passe a été chargé depuis le serveur
const passwordModified = ref(false); // Indique si l'utilisateur a modifié le champ mot de passe

// Computed pour afficher le mot de passe
const displayPassword = computed(() => {
    // Si l'utilisateur a saisi quelque chose, afficher ce qu'il a saisi
    if (actualPassword.value) {
        return actualPassword.value;
    }
    // Si on affiche le mot de passe et qu'il est chargé, afficher le mot de passe déchiffré
    if (showPassword.value && isPasswordMasked.value && passwordLoaded.value) {
        return savedPasswordDecrypted.value;
    }
    // Si le mot de passe est masqué, afficher les points
    if (isPasswordMasked.value) {
        return '••••••••';
    }
    // Sinon, afficher la valeur du formulaire
    return form.password || '';
});

// Fonction pour charger le mot de passe déchiffré depuis le serveur
const loadDecryptedPassword = async () => {
    if (passwordLoaded.value) {
        return; // Déjà chargé
    }

    try {
        const response = await axiosInstance.get('/api/database-settings/password');
        if (response.data.success && response.data.has_password) {
            savedPasswordDecrypted.value = response.data.password || '';
            passwordLoaded.value = true;
        }
    } catch (error) {
        console.error('Erreur lors du chargement du mot de passe:', error);
    }
};

// Fonction pour gérer l'affichage/masquage du mot de passe
const togglePasswordVisibility = async () => {
    // Si on veut afficher le mot de passe et qu'il est masqué, charger le mot de passe déchiffré
    if (!showPassword.value && isPasswordMasked.value && !passwordLoaded.value) {
        await loadDecryptedPassword();
    }
    showPassword.value = !showPassword.value;
};

// Fonction pour gérer la saisie du mot de passe
const handlePasswordInput = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const value = target.value;

    // Si l'utilisateur tape quelque chose qui n'est pas seulement des points
    if (value !== '••••••••') {
        // L'utilisateur modifie le mot de passe
        isPasswordMasked.value = false;
        passwordModified.value = true; // Marquer comme modifié
        actualPassword.value = value; // Peut être une chaîne vide
        form.password = value; // Peut être une chaîne vide
        // Réinitialiser le mot de passe déchiffré car l'utilisateur modifie
        savedPasswordDecrypted.value = '';
        passwordLoaded.value = false;
    }
    // Si value === '••••••••', on ne fait rien (l'utilisateur n'a pas encore modifié)
};

// Fonction pour gérer le focus sur le champ
const handlePasswordFocus = () => {
    // Si l'utilisateur commence à taper, ce n'est plus un mot de passe masqué
    // On garde les points affichés jusqu'à ce qu'il tape quelque chose
};

const onTypeChange = () => {
    if (form.type === 'sqlite') {
        // Sauvegarder les valeurs MySQL actuelles avant de passer en SQLite
        if (form.type === 'mysql' || (form.host && form.database && form.username)) {
            savedMysqlConfig.value = {
                host: form.host,
                port: form.port,
                database: form.database,
                username: form.username,
                charset: form.charset,
                collation: form.collation,
            };
        }
        // Seulement vider le mot de passe pour des raisons de sécurité
        form.password = '';
    } else if (form.type === 'mysql') {
        // Restaurer les valeurs MySQL sauvegardées si elles existent
        if (savedMysqlConfig.value.host) {
            form.host = savedMysqlConfig.value.host;
            form.port = savedMysqlConfig.value.port || 3306;
            form.database = savedMysqlConfig.value.database || '';
            form.username = savedMysqlConfig.value.username || '';
            form.charset = savedMysqlConfig.value.charset || 'utf8mb4';
            form.collation = savedMysqlConfig.value.collation || 'utf8mb4_unicode_ci';
        } else {
            // Si aucune valeur sauvegardée, utiliser les valeurs par défaut
            if (!form.host || form.host === '') {
                form.host = '127.0.0.1';
            }
            if (!form.port || form.port === 0) {
                form.port = 3306;
            }
            if (!form.charset || form.charset === '') {
                form.charset = 'utf8mb4';
            }
            if (!form.collation || form.collation === '') {
                form.collation = 'utf8mb4_unicode_ci';
            }
        }
    }
};

const testConnection = async () => {
    testing.value = true;
    message.value = '';

    try {
        // Préparer les données pour le test
        const testData: any = {
            type: form.type || 'mysql',
        };

        // Pour MySQL, inclure tous les champs requis
        if (testData.type === 'mysql') {
            testData.host = form.host || '127.0.0.1';
            testData.port = form.port ? Number(form.port) : 3306;
            testData.database = form.database || '';
            testData.username = form.username || '';
            testData.charset = form.charset || 'utf8mb4';
            testData.collation = form.collation || 'utf8mb4_unicode_ci';

            // Utiliser le mot de passe réel saisi par l'utilisateur
            // Si l'utilisateur a modifié le champ (même pour le vider), utiliser sa valeur
            if (passwordModified.value) {
                // L'utilisateur a modifié le champ - utiliser la valeur (peut être vide)
                testData.password = actualPassword.value !== undefined ? actualPassword.value : '';
            } else if (form.password && /^•+$/.test(form.password)) {
                // Si le mot de passe contient seulement des points (mot de passe masqué), ne pas l'envoyer
                // Le serveur utilisera le mot de passe sauvegardé
                // Ne pas définir password pour que le serveur utilise le mot de passe sauvegardé
                delete testData.password;
            } else {
                // Sinon, utiliser la valeur du formulaire
                testData.password = form.password || '';
            }
        }

        const response = await axiosInstance.post('/api/database-settings/test', testData);

        if (response.data.success) {
            message.value = response.data.message;
            messageType.value = 'success';
        } else {
            message.value = response.data.message;
            messageType.value = 'error';
        }
    } catch (error: any) {
        console.error('Erreur lors du test de connexion:', error);
        if (error.response?.data?.errors) {
            // Afficher les erreurs de validation
            const errors = error.response.data.errors;
            const firstError = Object.values(errors)[0];
            message.value = Array.isArray(firstError) ? firstError[0] : firstError;
        } else {
            message.value = error.response?.data?.message || 'Erreur lors du test de connexion';
        }
        messageType.value = 'error';
    } finally {
        testing.value = false;
    }
};

const saveConfig = async (forceSave = false) => {
    saving.value = true;
    message.value = '';

    try {
        // Préparer les données à sauvegarder
        const dataToSave: any = { ...form };

        // Utiliser le mot de passe réel saisi par l'utilisateur
        // Si l'utilisateur a modifié le champ (même pour le vider), utiliser sa valeur
        if (passwordModified.value) {
            // L'utilisateur a modifié le champ - envoyer la valeur (peut être vide)
            dataToSave.password = actualPassword.value !== undefined ? actualPassword.value : '';
        } else if (dataToSave.password && /^•+$/.test(dataToSave.password)) {
            // Si le mot de passe contient seulement des points (mot de passe masqué), ne pas l'envoyer
            // Le serveur conservera l'ancien mot de passe
            delete dataToSave.password;
        } else {
            // Sinon, envoyer la valeur du formulaire
            dataToSave.password = dataToSave.password || '';
        }

        // Si MySQL et pas de force, tester d'abord la connexion
        if (form.type === 'mysql' && !forceSave) {
            // Préparer les données pour le test (identique à la fonction testConnection)
            const testData: any = {
                type: form.type || 'mysql',
                host: form.host || '127.0.0.1',
                port: form.port ? Number(form.port) : 3306,
                database: form.database || '',
                username: form.username || '',
                charset: form.charset || 'utf8mb4',
                collation: form.collation || 'utf8mb4_unicode_ci',
            };

            // Utiliser le mot de passe réel saisi par l'utilisateur
            if (passwordModified.value) {
                testData.password = actualPassword.value !== undefined ? actualPassword.value : '';
            } else if (form.password && /^•+$/.test(form.password)) {
                // Si le mot de passe est masqué, ne pas l'envoyer (le serveur utilisera le mot de passe sauvegardé)
                delete testData.password;
            } else {
                testData.password = form.password || '';
            }

            try {
                const testResponse = await axiosInstance.post('/api/database-settings/test', testData);
                // Vérifier si le test a échoué (status 400 ou success: false)
                if (!testResponse.data.success || testResponse.status === 400 || testResponse.status === 422) {
                    // Le test a échoué, demander confirmation
                    pendingSaveData.value = dataToSave;
                    connectionTestError.value = testResponse.data.message || 'Erreur de connexion';
                    showConfirmSaveModal.value = true;
                    saving.value = false;
                    return;
                }
            } catch (testError: any) {
                // Si le test échoue (erreur réseau, validation, etc.), demander confirmation
                pendingSaveData.value = dataToSave;
                let errorMsg = 'Erreur lors du test de connexion';

                if (testError.response?.data?.message) {
                    errorMsg = testError.response.data.message;
                } else if (testError.response?.data?.error) {
                    errorMsg = testError.response.data.error;
                } else if (testError.response?.data?.errors) {
                    // Si c'est une erreur de validation, extraire le premier message
                    const errors = testError.response.data.errors;
                    const firstError = Object.values(errors)[0];
                    errorMsg = Array.isArray(firstError) ? firstError[0] : String(firstError);
                } else if (testError.message) {
                    errorMsg = testError.message;
                }

                connectionTestError.value = errorMsg;
                // Forcer l'affichage de la modal
                showConfirmSaveModal.value = true;
                saving.value = false;
                // Double vérification après un court délai
                setTimeout(() => {
                    if (!showConfirmSaveModal.value) {
                        console.error("La modal ne s'est pas affichée, nouvelle tentative...");
                        showConfirmSaveModal.value = true;
                    }
                }, 100);
                return;
            }
        }

        // Si on arrive ici, soit le test a réussi, soit on force la sauvegarde
        const response = await axiosInstance.post('/api/database-settings', dataToSave);

        if (response.data.success) {
            message.value = response.data.message || 'Configuration sauvegardée avec succès';
            messageType.value = 'success';

            // Mettre à jour la configuration avec la réponse (qui contient le mot de passe masqué)
            if (response.data.config) {
                Object.assign(config, response.data.config);

                // Gérer le mot de passe masqué
                const savedPassword = response.data.config.password || '';
                // Utiliser l'indicateur has_password du serveur
                if (response.data.config.has_password === true || (savedPassword && /^•+$/.test(savedPassword))) {
                    // Le mot de passe est masqué (sauvegardé mais non visible)
                    isPasswordMasked.value = true;
                    form.password = '••••••••'; // Afficher les points
                    actualPassword.value = ''; // Vider le mot de passe réel saisi
                    savedPasswordDecrypted.value = ''; // Réinitialiser
                    passwordLoaded.value = false; // Réinitialiser
                    passwordModified.value = false; // Réinitialiser le flag de modification
                } else if (savedPassword) {
                    // Un nouveau mot de passe a été sauvegardé
                    isPasswordMasked.value = false;
                    form.password = savedPassword;
                    actualPassword.value = savedPassword;
                    savedPasswordDecrypted.value = '';
                    passwordLoaded.value = false;
                    passwordModified.value = false; // Réinitialiser le flag de modification
                } else {
                    // Pas de mot de passe (mot de passe vide sauvegardé)
                    isPasswordMasked.value = false;
                    form.password = '';
                    actualPassword.value = '';
                    savedPasswordDecrypted.value = '';
                    passwordLoaded.value = false;
                    passwordModified.value = false; // Réinitialiser le flag de modification
                }
            } else {
                Object.assign(config, form);
            }

            // Fermer la modal de confirmation si elle était ouverte
            showConfirmSaveModal.value = false;

            if (shouldSwitchOnlineAfterSave.value && (dataToSave.type === 'mysql' || form.type === 'mysql')) {
                shouldSwitchOnlineAfterSave.value = false;
                message.value = 'Paramètres enregistrés. Passage en ligne…';
                messageType.value = 'success';
                saving.value = false;
                await switchToOnline();
                return;
            }
        } else {
            message.value = response.data.message || 'Erreur lors de la sauvegarde';
            messageType.value = 'error';
        }
    } catch (error: any) {
        message.value = error.response?.data?.message || 'Erreur lors de la sauvegarde de la configuration';
        messageType.value = 'error';
    } finally {
        saving.value = false;
    }
};

const confirmSaveConfig = async () => {
    if (pendingSaveData.value) {
        showConfirmSaveModal.value = false;
        // Appeler saveConfig avec forceSave=true pour sauvegarder même si le test a échoué
        await saveConfig(true);
    }
};

const migrationHistory = ref<any[]>([]);
const lastMigrationDate = ref<string | null>(null);
const hasMigrationToday = ref(false);
const loadingHistory = ref(false);

const extractSyncError = (raw?: string | null): { summary: string; details: string | null } => {
    const text = (raw || '').trim();
    if (!text) {
        return { summary: '', details: null };
    }

    const jsonStart = text.indexOf('{');
    if (jsonStart !== -1) {
        const prefix = text.slice(0, jsonStart).trim();
        try {
            const payload = JSON.parse(text.slice(jsonStart));
            const message = typeof payload?.message === 'string' ? payload.message.trim() : '';
            if (message) {
                const summary = [prefix, message].filter(Boolean).join(' — ');
                return {
                    summary: summary.length > 300 ? `${summary.slice(0, 297)}…` : summary,
                    details: text,
                };
            }
        } catch {
            // Le contenu n'est pas un JSON complet : on retombe sur la première ligne.
        }
    }

    const firstLine = text.split(/\r?\n/)[0].trim();
    const summary = firstLine.length > 300 ? `${firstLine.slice(0, 297)}…` : firstLine;

    return {
        summary,
        details: text.length > summary.length ? text : null,
    };
};

const syncLastError = computed(() => {
    const raw = syncStatus.value?.last_push?.error || syncStatus.value?.last_pull?.error || '';

    return raw ? extractSyncError(raw) : null;
});

const syncRunStatusLabel = (status?: string | null): string => {
    if (status === 'success') return 'Réussi';
    if (status === 'failed') return 'Échec';
    if (status === 'running') return 'En cours';

    return 'Inconnu';
};

const syncStatusLabel = computed(() => {
    if (!syncStatus.value) return 'Inconnu';
    if (syncStatus.value.mode === 'automatic') return 'Automatique';
    return 'Manuel';
});

const canRunSync = computed(() => Boolean(syncStatus.value?.can_run) && !syncing.value);

const loadSyncStatus = async () => {
    loadingSyncStatus.value = true;
    try {
        const response = await axiosInstance.get('/api/database-settings/sync-status');
        if (response.data.success) {
            syncStatus.value = response.data.sync;
            if (response.data.sync?.mode) {
                form.sync_mode = response.data.sync.mode;
                config.sync_mode = response.data.sync.mode;
            }
            if (response.data.sync?.interval_minutes) {
                form.sync_interval_minutes = response.data.sync.interval_minutes;
                config.sync_interval_minutes = response.data.sync.interval_minutes;
            }
            form.sync_scope_mode = response.data.sync?.scope_mode === 'selected' ? 'selected' : 'all';
            config.sync_scope_mode = form.sync_scope_mode;
            form.sync_agence_uuids = Array.isArray(response.data.sync?.scope_agence_uuids) ? response.data.sync.scope_agence_uuids : [];
            config.sync_agence_uuids = [...form.sync_agence_uuids];
            syncRemoteForm.url = response.data.sync?.remote_url ?? '';
            syncRemoteForm.app_id = response.data.sync?.remote_app_id ?? '';
            applySyncTimer();
        }
    } catch (error: any) {
        console.error('Erreur lors du chargement du statut de synchronisation:', error);
    } finally {
        loadingSyncStatus.value = false;
    }
};

const formatSyncDuration = (durationMs: number | null): string => {
    if (durationMs === null || Number.isNaN(durationMs)) return '—';
    if (durationMs < 1000) return `${Math.max(0, Math.round(durationMs))} ms`;
    return `${(durationMs / 1000).toFixed(1)} s`;
};

const formatTableLabel = (table: string): string => table.replace(/_/g, ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());

const reportTableEntries = (tables: Record<string, SyncRunTableBreakdown> | null | undefined): Array<[string, SyncRunTableBreakdown]> =>
    Object.entries(tables ?? {}).sort(([left], [right]) => left.localeCompare(right));

const syncDirectionLabel = (direction?: string | null): string => {
    if (direction === 'push') return 'Envoyé';
    if (direction === 'pull') return 'Reçu';
    return '—';
};

const syncRunTitle = (run: SyncRunReport): string => {
    if (run.type === 'complete') return 'Synchronisation complète';

    if (run.direction === 'push') return 'Synchronisation partielle — Envoi';
    if (run.direction === 'pull') return 'Synchronisation partielle — Réception';

    return 'Synchronisation partielle';
};

const syncOperationLabel = (operation?: string | null): string => {
    if (operation === 'created') return 'Création';
    if (operation === 'updated') return 'Modification';
    if (operation === 'deleted') return 'Suppression';
    if (operation === 'snapshot') return 'Snapshot';
    return operation || '—';
};

const syncResultLabel = (result?: string | null): string => {
    if (result === 'applied') return 'Synchronisé';
    if (result === 'conflict') return 'Conflit';
    if (result === 'pending') return 'En attente';
    if (result === 'error') return 'Erreur';
    if (result === 'ignored') return 'Ignoré';
    return result || '—';
};

const syncResultClass = (result?: string | null): string => {
    if (result === 'applied') return 'bg-emerald-100 text-emerald-700';
    if (result === 'conflict') return 'bg-amber-100 text-amber-700';
    if (result === 'pending') return 'bg-sky-100 text-sky-700';
    if (result === 'error') return 'bg-rose-100 text-rose-700';
    return 'bg-slate-100 text-slate-600';
};

const syncDetailKey = (detail: SyncRunDetail, index: number): string =>
    `${detail.direction}-${detail.table}-${detail.uuid}-${detail.operation}-${detail.result}-${index}`;

const sortedRunDetails = (details: SyncRunDetail[] | null | undefined): SyncRunDetail[] => {
    const rank: Record<string, number> = { error: 0, conflict: 1, pending: 2, applied: 3, ignored: 4 };
    return [...(details ?? [])].sort((left, right) => (rank[left.result] ?? 9) - (rank[right.result] ?? 9));
};

const loadSyncReport = async (open = true) => {
    loadingSyncReport.value = true;
    syncReportError.value = '';
    if (open) {
        showSyncReportModal.value = true;
        showSyncHistory.value = false;
    }

    try {
        const response = await axiosInstance.get('/api/database-settings/sync-report');
        if (response.data.success) {
            syncReport.value = response.data.report ?? { runs: [] };
        } else {
            syncReportError.value = response.data.message || 'Impossible de charger le rapport de synchronisation.';
        }
    } catch (error: any) {
        syncReportError.value = error.response?.data?.message || 'Impossible de charger le rapport de synchronisation.';
    } finally {
        loadingSyncReport.value = false;
    }
};

const applySyncTimer = () => {
    if (syncTimer) {
        clearInterval(syncTimer);
        syncTimer = null;
    }

    const shouldRun = form.sync_mode === 'automatic' && Boolean(syncStatus.value?.can_run) && !document.hidden;

    if (!shouldRun) return;

    const intervalMs = Math.max(5, Number(form.sync_interval_minutes || 30)) * 60 * 1000;
    syncTimer = setInterval(() => {
        if (!syncing.value && !document.hidden) {
            void runPartialSync(true);
        }
    }, intervalMs);
};

const saveSyncSettings = async () => {
    const previousMode = config.sync_mode || 'manual';
    const previousInterval = config.sync_interval_minutes || 30;
    config.sync_mode = form.sync_mode || 'manual';
    config.sync_interval_minutes = form.sync_interval_minutes || 30;

    try {
        await axiosInstance.post('/api/database-settings', {
            ...form,
            password: passwordModified.value ? (actualPassword.value ?? '') : undefined,
        });
        const scopeText =
            form.sync_scope_mode === 'selected'
                ? `Périmètre: ${form.sync_agence_uuids?.length || 0} agence(s) sélectionnée(s).`
                : 'Périmètre: toutes les agences.';
        syncFeedback.value = {
            type: 'success',
            text:
                (form.sync_mode === 'automatic'
                    ? `Synchronisation automatique activée (toutes les ${form.sync_interval_minutes} min). `
                    : 'Paramètres de synchronisation enregistrés. ') + scopeText,
        };
        await loadSyncStatus();
    } catch (error: any) {
        config.sync_mode = previousMode;
        config.sync_interval_minutes = previousInterval;
        form.sync_mode = previousMode;
        form.sync_interval_minutes = previousInterval;
        syncFeedback.value = {
            type: 'error',
            text: error.response?.data?.message || 'Impossible d’enregistrer les paramètres de synchronisation.',
        };
    }
};

const testRemoteSyncConnection = async () => {
    if (testingRemoteSync.value) return;
    testingRemoteSync.value = true;
    remoteSyncTestResult.value = null;

    try {
        const response = await axiosInstance.post('/api/database-settings/sync-test');
        syncStatus.value = response.data.sync ?? syncStatus.value;
        remoteSyncTestResult.value = {
            type: response.data.success ? 'success' : 'error',
            text: response.data.message || (response.data.success ? 'Connexion établie.' : 'Test de connexion échoué.'),
            durationMs: response.data.test?.duration_ms ?? null,
        };
    } catch (error: any) {
        syncStatus.value = error.response?.data?.sync ?? syncStatus.value;
        remoteSyncTestResult.value = {
            type: 'error',
            text: error.response?.data?.message || 'Impossible de tester la connexion au serveur distant.',
            durationMs: error.response?.data?.test?.duration_ms ?? null,
        };
    } finally {
        testingRemoteSync.value = false;
    }
};

const toggleSyncTokenReveal = async () => {
    if (showSyncToken.value) {
        showSyncToken.value = false;
        return;
    }

    if (!syncTokenLoaded.value && syncStatus.value?.has_remote_token) {
        loadingSyncToken.value = true;
        try {
            const response = await axiosInstance.get('/api/database-settings/sync-token');
            if (response.data.success) {
                revealedSyncToken.value = response.data.token || '';
                syncTokenLoaded.value = true;
            }
        } catch (error) {
            console.error('Erreur lors du chargement de la clé de synchronisation:', error);
        } finally {
            loadingSyncToken.value = false;
        }
    }

    showSyncToken.value = true;
};

const maskedSyncToken = computed(() => {
    if (!syncStatus.value?.has_remote_token) return 'Non configurée';
    if (showSyncToken.value) return revealedSyncToken.value || '—';
    return '••••••••••••••••';
});

const openSyncConfigEditModal = () => {
    syncRemoteForm.url = syncStatus.value?.remote_url ?? '';
    syncRemoteForm.app_id = syncStatus.value?.remote_app_id ?? '';
    syncRemoteForm.token = '';
    syncConfigFeedback.value = null;
    showSyncConfigEditModal.value = true;
};

const requestSaveSyncConfig = () => {
    showSyncConfigConfirmModal.value = true;
};

const confirmSaveSyncConfig = async () => {
    showSyncConfigConfirmModal.value = false;
    await saveSyncConfig();
};

const saveSyncConfig = async () => {
    if (savingSyncConfig.value) return;
    savingSyncConfig.value = true;
    syncConfigFeedback.value = null;

    try {
        const payload: Record<string, string> = {
            sync_remote_url: syncRemoteForm.url.trim(),
            sync_remote_app_id: syncRemoteForm.app_id.trim(),
        };
        if (syncRemoteForm.token.trim() !== '') {
            payload.sync_remote_token = syncRemoteForm.token.trim();
        }

        const response = await axiosInstance.post('/api/database-settings/sync-config', payload);
        syncStatus.value = response.data.sync ?? syncStatus.value;
        syncRemoteForm.token = '';
        revealedSyncToken.value = '';
        syncTokenLoaded.value = false;
        showSyncToken.value = false;
        showSyncConfigEditModal.value = false;
        syncConfigFeedback.value = {
            type: 'success',
            text: response.data.message || 'Configuration enregistrée.',
        };
    } catch (error: any) {
        syncConfigFeedback.value = {
            type: 'error',
            text: error.response?.data?.message || 'Impossible d’enregistrer la configuration.',
        };
    } finally {
        savingSyncConfig.value = false;
    }
};

const syncProgress = ref({
    active: false,
    mode: null as 'partial' | 'complete' | null,
    label: '',
    total: 0,
    processed: 0,
    percent: 0,
});
const reconcileResume = ref({ snapshotIndex: 0, queueIndex: 0 });

const updateSyncProgress = (mode: 'partial' | 'complete', label: string, total: number, remaining: number) => {
    const safeTotal = Math.max(total, remaining, 0);
    const processed = Math.max(0, safeTotal - remaining);
    const percent = safeTotal > 0 ? Math.min(100, Math.round((processed / safeTotal) * 100)) : 100;
    syncProgress.value = { active: true, mode, label, total: safeTotal, processed, percent };
};

const finishSyncProgress = () => {
    syncProgress.value = { active: false, mode: null, label: '', total: 0, processed: 0, percent: 0 };
};

const runPartialSync = async (silent = false) => {
    if (syncing.value) return;
    syncing.value = true;
    if (!silent) {
        syncFeedback.value = { type: 'info', text: 'Synchronisation partielle en cours...' };
    }

    let totalPushed = 0;
    let totalPulled = 0;
    let totalConflicts = 0;
    let lastPending = Number(syncStatus.value?.pending_changes ?? 0);
    const initialTotal = Math.max(lastPending, 0);
    let safety = 0;

    try {
        if (!silent) updateSyncProgress('partial', 'Synchronisation partielle en cours...', initialTotal, initialTotal);

        while (true) {
            safety += 1;
            const response = await postWithRetry(
                '/api/database-settings/sync-run',
                { direction: 'both' },
                '3/3 Envoi/réception des données...',
                Math.max(initialTotal, 1),
                Math.max(lastPending, 0),
            );
            syncStatus.value = response.data.sync ?? syncStatus.value;

            if (!response.data.success) {
                if (!silent) {
                    const parsedError = extractSyncError(response.data.message || 'Erreur lors de la synchronisation partielle.');
                    syncFeedback.value = { type: 'error', text: parsedError.summary, details: parsedError.details };
                }
                break;
            }

            const pushed = Number(response.data.result?.push?.pushed ?? 0);
            const pulled = Number(response.data.result?.pull?.pulled ?? 0);
            const conflicts = Number(response.data.result?.pull?.conflicts ?? 0) + Number(response.data.result?.push?.conflicts ?? 0);
            const pending = Number(response.data.result?.pull?.pending ?? 0) + Number(response.data.result?.push?.pending ?? 0);
            totalPushed += pushed;
            totalPulled += pulled;
            totalConflicts += conflicts;
            lastPending = pending;

            const total = Math.max(initialTotal, totalPushed + totalPulled + pending, 0);
            if (!silent) updateSyncProgress('partial', 'Synchronisation partielle en cours...', total, pending);

            if (pending === 0 && pushed === 0 && pulled === 0) break;
            if (safety > 500) {
                if (!silent) {
                    syncFeedback.value = {
                        type: 'error',
                        text: 'Synchronisation interrompue : trop d’étapes. Relancez pour continuer.',
                        details: null,
                    };
                }
                break;
            }
            if (silent) break; // auto-sync: one batch only
        }

        if (!silent && !syncFeedback.value?.type?.includes('error')) {
            syncFeedback.value = {
                type: lastPending > 0 ? 'info' : 'success',
                text: `Synchronisation partielle terminée. Envoyés: ${totalPushed}, reçus: ${totalPulled}, conflits: ${totalConflicts}${lastPending > 0 ? `, en attente: ${lastPending}` : ''}.`,
            };
            await loadSyncReport();
        }
    } catch (error: any) {
        syncStatus.value = error.response?.data?.sync ?? syncStatus.value;
        if (!silent) {
            const parsedError = extractSyncError(error.response?.data?.message || 'Erreur lors de la synchronisation partielle.');
            syncFeedback.value = { type: 'error', text: parsedError.summary, details: parsedError.details };
        }
    } finally {
        finishSyncProgress();
        syncing.value = false;
        await loadSyncStatus();
        applySyncTimer();
    }
};

const runFullSync = async () => {
    if (syncing.value) return;
    syncing.value = true;
    syncFeedback.value = { type: 'info', text: 'Préparation de la synchronisation complète...' };

    let totalPushed = 0;
    let totalPulled = 0;
    let totalConflicts = 0;
    let lastPending = 0;
    let initialTotal = 0;
    let safety = 0;

    const postWithRetry = async (url: string, data: Record<string, unknown>, label: string, total: number, remaining: number) => {
        let lastError: any = null;
        for (let attempt = 0; attempt <= 3; attempt += 1) {
            try {
                return await axiosInstance.post(url, data);
            } catch (error: any) {
                lastError = error;
                const message = error.response?.data?.message || error.message || '';
                const isNetwork =
                    !error.response ||
                    /Serveur introuvable|connexion internet|temps à répondre|Could not resolve host|Network|timed out/i.test(String(message));
                if (!isNetwork || attempt === 3) throw error;
                updateSyncProgress('complete', `${label} (connexion instable, nouvelle tentative ${attempt + 1}/3)...`, total, remaining);
                await new Promise((resolve) => setTimeout(resolve, 1500 * (attempt + 1)));
            }
        }
        throw lastError;
    };

    try {
        // Phase 1: snapshot distant table par table
        let snapshotIndex = reconcileResume.value.snapshotIndex;
        let snapshotTotal = 1;
        while (true) {
            const snapshotResponse = await postWithRetry(
                '/api/database-settings/sync-reconcile-prepare',
                { phase: 'snapshot', index: snapshotIndex },
                `1/3 Snapshot distant (${Math.min(snapshotIndex, snapshotTotal)}/${snapshotTotal})...`,
                snapshotTotal,
                Math.max(snapshotTotal - snapshotIndex, 0),
            );
            syncStatus.value = snapshotResponse.data.sync ?? syncStatus.value;
            if (!snapshotResponse.data.success) {
                const parsedError = extractSyncError(snapshotResponse.data.message || 'Erreur lors du snapshot distant.');
                syncFeedback.value = { type: 'error', text: parsedError.summary, details: parsedError.details };
                return;
            }
            snapshotTotal = Math.max(1, Number(snapshotResponse.data.result?.total ?? 1));
            snapshotIndex = Number(snapshotResponse.data.result?.next_index ?? snapshotIndex + 1);
            reconcileResume.value.snapshotIndex = snapshotIndex;
            const done = snapshotIndex;
            updateSyncProgress(
                'complete',
                `1/3 Snapshot distant (${Math.min(done, snapshotTotal)}/${snapshotTotal})...`,
                snapshotTotal,
                Math.max(snapshotTotal - done, 0),
            );
            if (snapshotResponse.data.result?.done) break;
        }

        // Phase 2: mise en file locale table par table
        let queueIndex = reconcileResume.value.queueIndex;
        let queueTotal = 1;
        let differentialMode = false;
        while (true) {
            const prepareResponse = await postWithRetry(
                '/api/database-settings/sync-reconcile-prepare',
                { phase: 'queue', index: queueIndex },
                `2/3 Préparation locale (${Math.min(queueIndex, queueTotal)}/${queueTotal})...`,
                queueTotal,
                Math.max(queueTotal - queueIndex, 0),
            );
            syncStatus.value = prepareResponse.data.sync ?? syncStatus.value;
            if (!prepareResponse.data.success) {
                const parsedError = extractSyncError(prepareResponse.data.message || 'Erreur lors de la préparation de la synchronisation complète.');
                syncFeedback.value = { type: 'error', text: parsedError.summary, details: parsedError.details };
                return;
            }
            queueTotal = Math.max(1, Number(prepareResponse.data.result?.total ?? 1));
            queueIndex = Number(prepareResponse.data.result?.next_index ?? queueIndex + 1);
            reconcileResume.value.queueIndex = queueIndex;
            lastPending = Number(prepareResponse.data.result?.pending ?? lastPending);
            differentialMode = Boolean(prepareResponse.data.result?.differential);
            const done = queueIndex;
            const modeLabel = differentialMode ? ' (modifications récentes)' : '';
            updateSyncProgress(
                'complete',
                `2/3 Préparation locale${modeLabel} (${Math.min(done, queueTotal)}/${queueTotal})...`,
                queueTotal,
                Math.max(queueTotal - done, 0),
            );
            if (prepareResponse.data.result?.done) break;
        }

        initialTotal = Math.max(lastPending, 0);
        updateSyncProgress('complete', '3/3 Envoi/réception des données...', Math.max(initialTotal, 1), Math.max(lastPending, 0));

        while (true) {
            safety += 1;
            const response = await axiosInstance.post('/api/database-settings/sync-run', { direction: 'both' });
            syncStatus.value = response.data.sync ?? syncStatus.value;

            if (!response.data.success) {
                const parsedError = extractSyncError(response.data.message || 'Erreur lors de la synchronisation complète.');
                syncFeedback.value = { type: 'error', text: parsedError.summary, details: parsedError.details };
                break;
            }

            const pushed = Number(response.data.result?.push?.pushed ?? 0);
            const pulled = Number(response.data.result?.pull?.pulled ?? 0);
            const conflicts = Number(response.data.result?.pull?.conflicts ?? 0) + Number(response.data.result?.push?.conflicts ?? 0);
            const pending = Number(response.data.result?.pull?.pending ?? 0) + Number(response.data.result?.push?.pending ?? 0);
            totalPushed += pushed;
            totalPulled += pulled;
            totalConflicts += conflicts;
            lastPending = pending;

            const total = Math.max(initialTotal, totalPushed + totalPulled + pending, 0);
            updateSyncProgress('complete', 'Envoi/réception des données...', total, pending);

            if (pending === 0 && pushed === 0 && pulled === 0) break;
            if (safety > 1000) {
                syncFeedback.value = { type: 'error', text: 'Synchronisation interrompue : trop d’étapes. Relancez pour continuer.', details: null };
                break;
            }
        }

        if (!syncFeedback.value || syncFeedback.value.type !== 'error') {
            if (lastPending === 0) {
                try {
                    await axiosInstance.post('/api/database-settings/sync-reconcile-prepare', { phase: 'finish' });
                } catch {
                    // best effort: next run remains differential from last known checkpoint
                }
            }
            reconcileResume.value = { snapshotIndex: 0, queueIndex: 0 };
            syncFeedback.value = {
                type: lastPending > 0 ? 'info' : 'success',
                text: `Synchronisation complète terminée. Envoyés: ${totalPushed}, reçus/appliqués: ${totalPulled}, conflits: ${totalConflicts}${lastPending > 0 ? `, en attente: ${lastPending}` : ''}.${lastPending === 0 ? ' Le prochain alignement complet ne reprendra que les modifications récentes.' : ''}`,
            };
            await loadSyncReport();
        }
    } catch (error: any) {
        syncStatus.value = error.response?.data?.sync ?? syncStatus.value;
        const parsedError = extractSyncError(error.response?.data?.message || 'Erreur lors de la synchronisation complète.');
        syncFeedback.value = { type: 'error', text: parsedError.summary, details: parsedError.details };
    } finally {
        finishSyncProgress();
        syncing.value = false;
        await loadSyncStatus();
        applySyncTimer();
    }
};

const loadMigrationHistory = async () => {
    loadingHistory.value = true;
    try {
        const response = await axiosInstance.get('/api/database-settings/migration-history');
        if (response.data.success) {
            migrationHistory.value = response.data.history || [];
        }
    } catch (error: any) {
        console.error("Erreur lors du chargement de l'historique:", error);
    } finally {
        loadingHistory.value = false;
    }
};

const loadLastMigrationDate = async () => {
    try {
        const response = await axiosInstance.get('/api/database-settings/last-migration-date');
        if (response.data.success) {
            lastMigrationDate.value = response.data.last_migration_date;
            hasMigrationToday.value = response.data.has_migration_today || false;
        }
    } catch (error: any) {
        console.error('Erreur lors du chargement de la date:', error);
        // En cas d'erreur, initialiser avec des valeurs par défaut
        lastMigrationDate.value = null;
        hasMigrationToday.value = false;
    }
};

const formatDate = (dateString: string | null): string => {
    if (!dateString) return '';
    try {
        return new Date(dateString).toLocaleDateString('fr-FR');
    } catch {
        return dateString;
    }
};

const formatDateTime = (dateString: string | null | undefined): string => {
    if (!dateString) return '—';
    try {
        const date = new Date(dateString);
        if (Number.isNaN(date.getTime())) return '—';
        return date.toLocaleString('fr-FR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch {
        return String(dateString);
    }
};

const openMigrationDetails = (migration: any) => {
    selectedMigration.value = migration;
    showMigrationDetailsModal.value = true;
};

const getMigrationTables = (migration: any): Array<{ table: string; records: number }> => {
    if (!migration) return [];

    // Vérifier d'abord si tables_migrees est un tableau d'objets {table, records}
    if (Array.isArray(migration.tables_migrees) && migration.tables_migrees.length > 0) {
        const firstItem = migration.tables_migrees[0];

        // Vérifier si c'est un tableau d'objets
        if (typeof firstItem === 'object' && firstItem !== null && !Array.isArray(firstItem)) {
            // Vérifier si l'objet a les propriétés table et records
            if ('table' in firstItem || 'records' in firstItem) {
                const result = migration.tables_migrees.map((item: any) => {
                    const tableName = item.table || item.name || String(item);
                    const recordCount = typeof item.records === 'number' ? item.records : typeof item.count === 'number' ? item.count : 0;
                    return {
                        table: tableName,
                        records: recordCount,
                    };
                });
                return result;
            }
        }
        // Si c'est un tableau de strings (noms de tables)
        if (typeof firstItem === 'string') {
            return migration.tables_migrees.map((table: string) => ({ table, records: 0 }));
        }
    }

    // Si c'est dans details.table_details
    if (migration.details && typeof migration.details === 'object') {
        if (Array.isArray(migration.details.table_details)) {
            const result = migration.details.table_details.map((item: any) => {
                const tableName = item.table || item.name || String(item);
                const recordCount = typeof item.records === 'number' ? item.records : typeof item.count === 'number' ? item.count : 0;
                return {
                    table: tableName,
                    records: recordCount,
                };
            });
            return result;
        }
    }

    return [];
};

const getTotalRecords = (migration: any): number => {
    if (!migration) return 0;

    // Si on a nombre_enregistrements directement
    if (migration.nombre_enregistrements) {
        return migration.nombre_enregistrements;
    }

    // Sinon, calculer depuis les tables
    const tables = getMigrationTables(migration);
    return tables.reduce((total, table) => total + (table.records || 0), 0);
};

const openMigrationModal = () => {
    try {
        // Initialiser les valeurs par défaut AVANT d'ouvrir la modal
        lastMigrationDate.value = null;
        hasMigrationToday.value = false;

        // Ouvrir la modal immédiatement
        showMigrationModal.value = true;

        // Charger les données de manière asynchrone sans bloquer (avec un délai pour laisser la modal s'afficher)
        setTimeout(() => {
            loadLastMigrationDate().catch((error: any) => {
                console.error('❌ Erreur lors du chargement des données de migration:', error);
            });
        }, 200);
    } catch (error: any) {
        console.error("❌ Erreur lors de l'ouverture de la modal:", error);
        // Ouvrir quand même la modal même en cas d'erreur
        showMigrationModal.value = true;
    }
};

const migrateData = async () => {
    migrating.value = true;
    message.value = '';
    showMigrationModal.value = false; // Fermer la modal immédiatement pour éviter les clics multiples

    try {
        const response = await axiosInstance.post('/api/database-settings/migrate', { confirm: true });

        if (response.data.success) {
            message.value = response.data.message || 'Synchronisation réussie';
            messageType.value = 'success';

            // Recharger l'historique après migration
            try {
                await loadMigrationHistory();
                await loadLastMigrationDate();
            } catch (error: any) {
                console.error("Erreur lors du rechargement de l'historique:", error);
            }
        } else {
            message.value = response.data.message || 'Erreur lors de la synchronisation';
            messageType.value = 'error';
        }
    } catch (error: any) {
        console.error('Erreur lors de la synchronisation:', error);
        message.value = error.response?.data?.message || 'Erreur lors de la synchronisation des données';
        messageType.value = 'error';
    } finally {
        migrating.value = false;
    }
};

const requestSwitchToOnline = () => {
    pendingSwitchMode.value = 'online';
    showSwitchModeModal.value = true;
};

const requestSwitchToOffline = () => {
    pendingSwitchMode.value = 'offline';
    showSwitchModeModal.value = true;
};

const closeSwitchModeModal = () => {
    showSwitchModeModal.value = false;
    pendingSwitchMode.value = null;
};

const confirmSwitchMode = async () => {
    const mode = pendingSwitchMode.value;
    closeSwitchModeModal();

    if (mode === 'online') {
        await switchToOnline();
    } else if (mode === 'offline') {
        await switchToOffline();
    }
};

const closeSwitchOnlineErrorModal = () => {
    showSwitchOnlineErrorModal.value = false;
    shouldSwitchOnlineAfterSave.value = false;
};

const correctConnectionParams = async () => {
    showSwitchOnlineErrorModal.value = false;
    await nextTick();
    const hostInput = document.getElementById('host') as HTMLInputElement | null;
    if (hostInput) {
        hostInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
        hostInput.focus();
    }
};

const switchToOnline = async () => {
    switching.value = true;
    message.value = '';

    try {
        // 1. Tester d'abord la connexion avec les paramètres sauvegardés
        const testData: any = {
            type: 'mysql',
            host: form.host || savedMysqlConfig.value.host || '127.0.0.1',
            port: form.port || savedMysqlConfig.value.port || 3306,
            database: form.database || savedMysqlConfig.value.database || '',
            username: form.username || savedMysqlConfig.value.username || '',
            charset: form.charset || 'utf8mb4',
            collation: form.collation || 'utf8mb4_unicode_ci',
        };

        // Gérer le mot de passe
        if (passwordModified.value) {
            testData.password = actualPassword.value;
        } else if (isPasswordMasked.value && !passwordLoaded.value) {
            await loadDecryptedPassword();
            testData.password = savedPasswordDecrypted.value || '';
        } else {
            testData.password = form.password || '';
        }

        const testResponse = await axiosInstance.post('/api/database-settings/test', testData);

        // 2. Si le test échoue, afficher un message d'erreur
        if (!testResponse.data.success) {
            switchOnlineError.value = testResponse.data.message || 'Impossible de se connecter au serveur';
            shouldSwitchOnlineAfterSave.value = true;
            switching.value = false;
            showSwitchOnlineErrorModal.value = true;
            return;
        }

        // 3. Si le test réussit, faire le switch
        const response = await axiosInstance.post('/api/database-settings/switch-to-online');

        if (response.data.success) {
            message.value = response.data.message || 'Mode en ligne activé avec succès';
            messageType.value = 'success';

            setTimeout(() => {
                window.location.reload();
            }, 1000);
        }
    } catch (error: any) {
        // Si une erreur survient, afficher un message d'erreur
        const errorMsg = error.response?.data?.message || 'Erreur lors de la vérification de la connexion';
        switchOnlineError.value = errorMsg;
        shouldSwitchOnlineAfterSave.value = true;
        switching.value = false;
        showSwitchOnlineErrorModal.value = true;
    } finally {
        switching.value = false;
    }
};

const switchToOffline = async () => {
    switching.value = true;
    message.value = '';

    try {
        // Sauvegarder la configuration SQLite
        // IMPORTANT: On garde les valeurs MySQL existantes pour les réutiliser plus tard
        const sqliteConfig = {
            type: 'sqlite',
            // Conserver les valeurs MySQL existantes si elles existent
            host: form.host || savedMysqlConfig.value.host || null,
            port: form.port || savedMysqlConfig.value.port || null,
            database: form.database || savedMysqlConfig.value.database || null,
            username: form.username || savedMysqlConfig.value.username || null,
            charset: form.charset || 'utf8mb4',
            collation: form.collation || 'utf8mb4_unicode_ci',
        };

        const response = await axiosInstance.post('/api/database-settings', sqliteConfig);

        if (response.data.success) {
            form.type = 'sqlite';
            Object.assign(config, sqliteConfig);
            message.value = 'Mode local activé avec succès';
            messageType.value = 'success';

            // Recharger la page après 1 seconde pour appliquer les changements
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            message.value = response.data.message || 'Erreur lors du passage en mode hors ligne';
            messageType.value = 'error';
        }
    } catch (error: any) {
        message.value = error.response?.data?.message || 'Erreur lors du passage en mode hors ligne';
        messageType.value = 'error';
    } finally {
        switching.value = false;
    }
};

onMounted(async () => {
    // Charger l'historique des migrations
    await loadLastMigrationDate();
    await loadMigrationHistory();
    await loadSyncStatus();

    // Charger la configuration actuelle depuis l'API
    axiosInstance
        .get('/api/database-settings')
        .then((response) => {
            if (response.data.success && response.data.config) {
                const loadedConfig = response.data.config;

                // Utiliser config_type (type dans le JSON) pour le formulaire
                // car c'est ce qui est réellement sauvegardé, même si la connexion a échoué
                const configType = loadedConfig.config_type || loadedConfig.type || 'sqlite';
                // Utiliser actual_type (ou type qui est maintenant le type réel) pour l'affichage du statut
                const actualType = loadedConfig.actual_type || loadedConfig.type || 'sqlite';

                form.type = configType;

                // Pour MySQL, charger les valeurs sauvegardées
                if (configType === 'mysql') {
                    form.host = loadedConfig.host || '127.0.0.1';
                    form.port = loadedConfig.port || 3306;
                    form.database = loadedConfig.database || '';
                    form.username = loadedConfig.username || '';
                    form.charset = loadedConfig.charset || 'utf8mb4';
                    form.collation = loadedConfig.collation || 'utf8mb4_unicode_ci';

                    // Sauvegarder les valeurs MySQL pour les restaurer si nécessaire
                    savedMysqlConfig.value = {
                        host: form.host,
                        port: form.port,
                        database: form.database,
                        username: form.username,
                        charset: form.charset,
                        collation: form.collation,
                    };
                } else {
                    // Pour SQLite, mais garder les valeurs MySQL si elles existent
                    form.host = loadedConfig.host || null;
                    form.port = loadedConfig.port || null;
                    form.database = loadedConfig.database || null;
                    form.username = loadedConfig.username || null;
                    form.charset = loadedConfig.charset || 'utf8mb4';
                    form.collation = loadedConfig.collation || 'utf8mb4_unicode_ci';

                    // Sauvegarder les valeurs MySQL si elles existent
                    if (loadedConfig.host && loadedConfig.database && loadedConfig.username) {
                        savedMysqlConfig.value = {
                            host: loadedConfig.host,
                            port: loadedConfig.port,
                            database: loadedConfig.database,
                            username: loadedConfig.username,
                            charset: loadedConfig.charset || 'utf8mb4',
                            collation: loadedConfig.collation || 'utf8mb4_unicode_ci',
                        };
                    }
                }

                // Charger le mot de passe masqué s'il existe
                const savedPassword = loadedConfig.password || '';

                // Utiliser l'indicateur has_password du serveur pour savoir si un mot de passe est sauvegardé
                if (loadedConfig.has_password === true || (savedPassword && /^•+$/.test(savedPassword))) {
                    isPasswordMasked.value = true;
                    form.password = '••••••••'; // Afficher les points dans le champ
                    actualPassword.value = ''; // Vider le mot de passe réel saisi
                    savedPasswordDecrypted.value = ''; // Réinitialiser le mot de passe déchiffré
                    passwordLoaded.value = false; // Réinitialiser le flag de chargement
                    passwordModified.value = false; // Réinitialiser le flag de modification
                } else {
                    isPasswordMasked.value = false;
                    form.password = savedPassword;
                    actualPassword.value = savedPassword;
                    savedPasswordDecrypted.value = '';
                    passwordLoaded.value = false;
                    passwordModified.value = false;
                }

                form.sync_mode = (loadedConfig.sync_mode as 'manual' | 'automatic') || 'manual';
                form.sync_interval_minutes = Number(loadedConfig.sync_interval_minutes || 30);
                form.sync_scope_mode = loadedConfig.sync_scope_mode === 'selected' ? 'selected' : 'all';
                form.sync_agence_uuids = Array.isArray(loadedConfig.sync_agence_uuids) ? loadedConfig.sync_agence_uuids : [];

                // Mettre à jour config pour l'affichage
                // Utiliser actualType pour le type (statut "En ligne"/"Hors ligne")
                // mais garder les autres valeurs du formulaire
                Object.assign(config, {
                    type: actualType, // Type réel pour l'affichage du statut
                    host: form.host,
                    port: form.port,
                    database: form.database,
                    username: form.username,
                    charset: form.charset,
                    collation: form.collation,
                    sync_mode: form.sync_mode,
                    sync_interval_minutes: form.sync_interval_minutes,
                    sync_scope_mode: form.sync_scope_mode,
                    sync_agence_uuids: form.sync_agence_uuids,
                });
                applySyncTimer();
            } else {
                console.warn('Aucune configuration trouvée, utilisation des valeurs par défaut');
            }
        })
        .catch((error) => {
            console.error('Erreur lors du chargement de la configuration:', error);
            // En cas d'erreur, utiliser les valeurs par défaut (SQLite)
        });
});

// Gestionnaire d'événements global pour la touche Échap
const handleEscapeKey = (event: KeyboardEvent) => {
    if (event.key !== 'Escape') {
        return;
    }

    if (showSyncConfigConfirmModal.value) {
        showSyncConfigConfirmModal.value = false;
        return;
    }

    if (showSyncConfigEditModal.value) {
        showSyncConfigEditModal.value = false;
        return;
    }

    if (showSwitchModeModal.value) {
        closeSwitchModeModal();
        return;
    }

    if (showSwitchOnlineErrorModal.value) {
        showSwitchOnlineErrorModal.value = false;
    }
};

const handleVisibilityChange = () => {
    applySyncTimer();
    if (!document.hidden && form.sync_mode === 'automatic' && syncStatus.value?.can_run) {
        void loadSyncStatus();
    }
};

// Ajouter le listener au montage
onMounted(() => {
    window.addEventListener('keydown', handleEscapeKey);
    document.addEventListener('visibilitychange', handleVisibilityChange);
});

// Nettoyer le listener au démontage
onUnmounted(() => {
    window.removeEventListener('keydown', handleEscapeKey);
    document.removeEventListener('visibilitychange', handleVisibilityChange);
    if (syncTimer) {
        clearInterval(syncTimer);
        syncTimer = null;
    }
});
</script>
