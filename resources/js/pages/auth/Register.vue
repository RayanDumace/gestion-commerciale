<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Création de compte - ExcelTax Safe" />

    <div class="flex min-h-screen overflow-hidden bg-gradient-to-br from-emerald-50 via-cyan-50 via-white to-violet-50">
        <!-- Animated Background Particles -->
        <div class="fixed inset-0 overflow-hidden pointer-events-none">
            <div class="animate-float absolute top-20 left-10 h-80 w-80 rounded-full bg-gradient-to-br from-emerald-400/40 to-cyan-400/40 blur-[100px]"></div>
            <div class="animate-float-delayed absolute bottom-20 right-10 h-96 w-96 rounded-full bg-gradient-to-br from-violet-400/40 to-pink-400/40 blur-[120px]"></div>
            <div class="animate-pulse-slow absolute top-1/2 left-1/2 h-[500px] w-[500px] -translate-x-1/2 -translate-y-1/2 rounded-full bg-gradient-to-br from-cyan-300/30 to-emerald-300/30 blur-[150px]"></div>
            <div class="animate-float-slow absolute top-1/4 right-1/4 h-64 w-64 rounded-full bg-gradient-to-br from-blue-400/30 to-indigo-400/30 blur-[80px]"></div>
        </div>

        <!-- Left Side - Illustration -->
        <div class="relative hidden w-1/2 overflow-hidden lg:block z-10">

            <!-- Content -->
            <div class="relative flex h-full flex-col items-center justify-center p-12">
                <div class="w-full max-w-lg">
                    <!-- Logo & Title -->
                    <div class="mb-10 text-center">
                        <div class="animate-bounce-slow mx-auto mb-6 flex h-24 w-24 items-center justify-center rounded-3xl bg-gradient-to-br from-emerald-500 via-cyan-500 to-violet-500 shadow-[0_20px_60px_-15px_rgba(16,185,129,0.5)] ring-4 ring-emerald-500/20">
                            <svg class="h-14 w-14 text-white drop-shadow-lg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                        <h1 class="mb-3 bg-gradient-to-r from-gray-900 via-emerald-700 to-cyan-700 bg-clip-text text-5xl font-black text-transparent">ExcelTax Safe</h1>
                        <p class="text-xl font-semibold text-gray-700">Créez votre compte et commencez</p>
                    </div>

                    <!-- Illustration SVG -->
                    <div class="rounded-3xl bg-white/70 p-8 shadow-2xl backdrop-blur-xl border border-white/50 ring-1 ring-black/5">
                        <svg class="h-auto w-full" viewBox="0 0 400 300" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <!-- Registration Illustration -->
                            <g class="animate-float">
                                <rect x="20" y="20" width="360" height="260" rx="16" fill="url(#regGradient)" />
                                <rect x="20" y="20" width="360" height="260" rx="16" stroke="url(#borderGradient)" stroke-width="2.5" fill="none" class="animate-pulse-slow" />

                                <!-- Header -->
                                <rect x="20" y="20" width="360" height="40" rx="16" fill="url(#headerGradient)" fill-opacity="0.15" class="animate-pulse" />

                                <!-- User Icon -->
                                <g class="animate-bounce-slow" transform="translate(170, 100)">
                                    <circle cx="30" cy="30" r="35" fill="url(#userGradient)" opacity="0.95" />
                                    <circle cx="30" cy="25" r="12" fill="white" />
                                    <path d="M10 50 Q10 40 20 40 L40 40 Q50 40 50 50 L50 60 Q50 65 45 65 L15 65 Q10 65 10 60 Z" fill="white" />
                                </g>

                                <!-- Form Elements -->
                                <g class="animate-pulse-slow">
                                    <rect x="80" y="180" width="240" height="20" rx="6" fill="url(#form1Gradient)" fill-opacity="0.25" />
                                    <rect x="80" y="210" width="200" height="20" rx="6" fill="url(#form2Gradient)" fill-opacity="0.25" />
                                    <rect x="80" y="240" width="180" height="20" rx="6" fill="url(#form3Gradient)" fill-opacity="0.25" />
                                </g>

                                <!-- Success Checkmark -->
                                <g class="animate-bounce-slow" transform="translate(320, 220)">
                                    <circle cx="15" cy="15" r="18" fill="url(#successGradient)" opacity="0.95" />
                                    <path d="M8 15 L13 20 L22 9" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none" />
                                </g>
                            </g>

                            <defs>
                                <linearGradient id="regGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" style="stop-color: #ffffff; stop-opacity: 1" />
                                    <stop offset="50%" style="stop-color: #ecfdf5; stop-opacity: 1" />
                                    <stop offset="100%" style="stop-color: #f0f9ff; stop-opacity: 1" />
                                </linearGradient>
                                <linearGradient id="borderGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" style="stop-color: #10b981; stop-opacity: 1" />
                                    <stop offset="50%" style="stop-color: #06b6d4; stop-opacity: 1" />
                                    <stop offset="100%" style="stop-color: #8b5cf6; stop-opacity: 1" />
                                </linearGradient>
                                <linearGradient id="headerGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" style="stop-color: #10b981; stop-opacity: 1" />
                                    <stop offset="100%" style="stop-color: #06b6d4; stop-opacity: 1" />
                                </linearGradient>
                                <linearGradient id="userGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" style="stop-color: #10b981; stop-opacity: 1" />
                                    <stop offset="100%" style="stop-color: #06b6d4; stop-opacity: 1" />
                                </linearGradient>
                                <linearGradient id="form1Gradient" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" style="stop-color: #10b981; stop-opacity: 1" />
                                    <stop offset="100%" style="stop-color: #34d399; stop-opacity: 1" />
                                </linearGradient>
                                <linearGradient id="form2Gradient" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" style="stop-color: #06b6d4; stop-opacity: 1" />
                                    <stop offset="100%" style="stop-color: #22d3ee; stop-opacity: 1" />
                                </linearGradient>
                                <linearGradient id="form3Gradient" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" style="stop-color: #8b5cf6; stop-opacity: 1" />
                                    <stop offset="100%" style="stop-color: #a78bfa; stop-opacity: 1" />
                                </linearGradient>
                                <linearGradient id="successGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" style="stop-color: #10b981; stop-opacity: 1" />
                                    <stop offset="100%" style="stop-color: #34d399; stop-opacity: 1" />
                                </linearGradient>
                            </defs>
                        </svg>
                    </div>

                    <!-- Features -->
                    <div class="mt-8 grid grid-cols-2 gap-5">
                        <div class="group relative overflow-hidden rounded-2xl bg-gradient-to-br from-white/80 to-white/60 p-5 backdrop-blur-xl border border-white/50 shadow-lg transition-all duration-300 hover:scale-105 hover:shadow-2xl hover:shadow-emerald-500/20">
                            <div class="absolute inset-0 bg-gradient-to-br from-emerald-500/0 to-cyan-500/0 group-hover:from-emerald-500/10 group-hover:to-cyan-500/10 transition-all duration-300"></div>
                            <div class="relative mb-3 text-3xl transition-transform duration-300 group-hover:scale-110 group-hover:rotate-12">🚀</div>
                            <p class="relative text-sm font-bold text-gray-900">Démarrage rapide</p>
                            <p class="relative text-xs font-medium text-gray-600">En quelques clics</p>
                        </div>
                        <div class="group relative overflow-hidden rounded-2xl bg-gradient-to-br from-white/80 to-white/60 p-5 backdrop-blur-xl border border-white/50 shadow-lg transition-all duration-300 hover:scale-105 hover:shadow-2xl hover:shadow-violet-500/20">
                            <div class="absolute inset-0 bg-gradient-to-br from-violet-500/0 to-pink-500/0 group-hover:from-violet-500/10 group-hover:to-pink-500/10 transition-all duration-300"></div>
                            <div class="relative mb-3 text-3xl transition-transform duration-300 group-hover:scale-110 group-hover:rotate-12">✨</div>
                            <p class="relative text-sm font-bold text-gray-900">Gratuit</p>
                            <p class="relative text-xs font-medium text-gray-600">Sans engagement</p>
                        </div>
                    </div>

                    <!-- Welcome Message -->
                    <div class="mt-8 rounded-3xl bg-gradient-to-br from-emerald-500/20 via-cyan-500/20 to-violet-500/20 p-7 backdrop-blur-xl border border-white/30 shadow-xl ring-1 ring-black/5">
                        <div class="flex items-start gap-5">
                            <div class="flex-shrink-0 rounded-2xl bg-gradient-to-br from-emerald-500 to-cyan-500 p-3 shadow-lg ring-2 ring-emerald-500/30">
                                <svg class="h-7 w-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="mb-2 text-xl font-black text-gray-900">Bienvenue !</h3>
                                <p class="text-sm font-medium leading-relaxed text-gray-700">
                                    Vous êtes sur le point de créer le premier compte administrateur. 
                                    Ce compte aura tous les privilèges pour gérer votre application.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side - Register Form -->
        <div class="relative flex w-full items-center justify-center p-6 lg:w-1/2 z-10">
            <div class="relative w-full max-w-2xl">
                <!-- Logo for mobile -->
                <div class="mb-10 text-center lg:hidden">
                    <div class="mx-auto mb-6 flex h-24 w-24 items-center justify-center rounded-3xl bg-gradient-to-br from-emerald-500 via-cyan-500 to-violet-500 shadow-[0_20px_60px_-15px_rgba(16,185,129,0.5)] ring-4 ring-emerald-500/20">
                        <svg class="h-14 w-14 text-white drop-shadow-lg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <h1 class="bg-gradient-to-r from-gray-900 via-emerald-700 to-cyan-700 bg-clip-text text-4xl font-black text-transparent">ExcelTax Safe</h1>
                </div>

                <!-- Register Card -->
                <div class="animate-fade-in-up rounded-[2.5rem] bg-white/80 backdrop-blur-2xl p-10 shadow-[0_25px_100px_-20px_rgba(0,0,0,0.15)] border border-white/50 ring-1 ring-black/5 lg:p-16">
                    <!-- Header -->
                    <div class="mb-12">
                        <h2 class="mb-4 bg-gradient-to-r from-gray-900 via-emerald-700 to-cyan-700 bg-clip-text text-4xl font-black text-transparent lg:text-6xl">Créer un compte</h2>
                        <p class="text-lg font-semibold text-gray-600">Remplissez les informations ci-dessous pour commencer</p>
                    </div>

                    <!-- Form -->
                    <form @submit.prevent="submit" class="space-y-7">
                        <!-- Name -->
                        <div>
                            <label for="name" class="mb-3 block text-base font-bold text-gray-900">
                                Nom complet
                            </label>
                            <div class="relative group">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-5 transition-colors duration-300 group-focus-within:text-emerald-600">
                                    <svg class="h-6 w-6 text-gray-400 group-focus-within:text-emerald-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </div>
                                <input
                                    id="name"
                                    type="text"
                                    required
                                    autofocus
                                    v-model="form.name"
                                    autocomplete="name"
                                    placeholder="Votre nom complet"
                                    class="block w-full rounded-2xl border-2 border-gray-200 bg-gradient-to-br from-gray-50 to-white py-5 pl-14 pr-5 text-base font-medium text-gray-900 placeholder-gray-400 shadow-sm transition-all duration-300 focus:border-emerald-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-emerald-500/20 focus:shadow-lg focus:shadow-emerald-500/10"
                                    :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-500/20 focus:shadow-red-500/10': form.errors.name }"
                                />
                            </div>
                            <p v-if="form.errors.name" class="mt-3 text-sm font-semibold text-red-600 flex items-center gap-2 animate-shake">
                                <svg class="h-5 w-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <!-- Email -->
                        <div>
                            <label for="email" class="mb-3 block text-base font-bold text-gray-900">
                                Adresse email
                            </label>
                            <div class="relative group">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-5 transition-colors duration-300 group-focus-within:text-cyan-600">
                                    <svg class="h-6 w-6 text-gray-400 group-focus-within:text-cyan-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                                    </svg>
                                </div>
                                <input
                                    id="email"
                                    type="email"
                                    required
                                    v-model="form.email"
                                    autocomplete="email"
                                    placeholder="votre.email@exemple.com"
                                    class="block w-full rounded-2xl border-2 border-gray-200 bg-gradient-to-br from-gray-50 to-white py-5 pl-14 pr-5 text-base font-medium text-gray-900 placeholder-gray-400 shadow-sm transition-all duration-300 focus:border-cyan-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-cyan-500/20 focus:shadow-lg focus:shadow-cyan-500/10"
                                    :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-500/20 focus:shadow-red-500/10': form.errors.email }"
                                />
                            </div>
                            <p v-if="form.errors.email" class="mt-3 text-sm font-semibold text-red-600 flex items-center gap-2 animate-shake">
                                <svg class="h-5 w-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <!-- Password -->
                        <div>
                            <label for="password" class="mb-3 block text-base font-bold text-gray-900">
                                Mot de passe
                            </label>
                            <div class="relative group">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-5 transition-colors duration-300 group-focus-within:text-violet-600">
                                    <svg class="h-6 w-6 text-gray-400 group-focus-within:text-violet-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                </div>
                                <input
                                    id="password"
                                    type="password"
                                    required
                                    v-model="form.password"
                                    autocomplete="new-password"
                                    placeholder="••••••••"
                                    class="block w-full rounded-2xl border-2 border-gray-200 bg-gradient-to-br from-gray-50 to-white py-5 pl-14 pr-5 text-base font-medium text-gray-900 placeholder-gray-400 shadow-sm transition-all duration-300 focus:border-violet-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-violet-500/20 focus:shadow-lg focus:shadow-violet-500/10"
                                    :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-500/20 focus:shadow-red-500/10': form.errors.password }"
                                />
                            </div>
                            <p v-if="form.errors.password" class="mt-3 text-sm font-semibold text-red-600 flex items-center gap-2 animate-shake">
                                <svg class="h-5 w-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                                {{ form.errors.password }}
                            </p>
                        </div>

                        <!-- Password Confirmation -->
                        <div>
                            <label for="password_confirmation" class="mb-3 block text-base font-bold text-gray-900">
                                Confirmer le mot de passe
                            </label>
                            <div class="relative group">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-5 transition-colors duration-300 group-focus-within:text-emerald-600">
                                    <svg class="h-6 w-6 text-gray-400 group-focus-within:text-emerald-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                </div>
                                <input
                                    id="password_confirmation"
                                    type="password"
                                    required
                                    v-model="form.password_confirmation"
                                    autocomplete="new-password"
                                    placeholder="••••••••"
                                    class="block w-full rounded-2xl border-2 border-gray-200 bg-gradient-to-br from-gray-50 to-white py-5 pl-14 pr-5 text-base font-medium text-gray-900 placeholder-gray-400 shadow-sm transition-all duration-300 focus:border-emerald-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-emerald-500/20 focus:shadow-lg focus:shadow-emerald-500/10"
                                    :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-500/20 focus:shadow-red-500/10': form.errors.password_confirmation }"
                                />
                            </div>
                            <p v-if="form.errors.password_confirmation" class="mt-3 text-sm font-semibold text-red-600 flex items-center gap-2 animate-shake">
                                <svg class="h-5 w-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                                {{ form.errors.password_confirmation }}
                            </p>
                        </div>

                        <!-- Submit Button -->
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="group relative w-full overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-600 via-cyan-600 to-violet-600 py-6 text-lg font-black text-white shadow-[0_20px_60px_-15px_rgba(16,185,129,0.5)] transition-all duration-300 hover:scale-[1.02] hover:shadow-[0_25px_80px_-15px_rgba(16,185,129,0.6)] hover:from-emerald-500 hover:via-cyan-500 hover:to-violet-500 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100 disabled:hover:shadow-[0_20px_60px_-15px_rgba(16,185,129,0.5)]"
                        >
                            <!-- Animated background gradient -->
                            <div class="absolute inset-0 bg-gradient-to-r from-emerald-500 via-cyan-500 to-violet-500 opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>
                            
                            <!-- Shine effect -->
                            <div class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/30 to-transparent transition-transform duration-1000 group-hover:translate-x-full"></div>
                            
                            <span v-if="!form.processing" class="relative flex items-center justify-center gap-3">
                                <svg class="h-6 w-6 transition-transform duration-300 group-hover:translate-x-1 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                                </svg>
                                <span class="tracking-wide">CRÉER MON COMPTE</span>
                                <svg class="h-6 w-6 transition-transform duration-300 group-hover:translate-x-1 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </span>
                            <span v-else class="relative flex items-center justify-center gap-3">
                                <svg class="h-6 w-6 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span class="tracking-wide">Création en cours...</span>
                            </span>
                        </button>
                    </form>

                    <!-- Divider -->
                    <div class="my-10 flex items-center gap-4">
                        <div class="flex-1 h-px bg-gradient-to-r from-transparent via-gray-300 to-gray-300"></div>
                        <div class="h-px w-px bg-gray-300"></div>
                        <div class="flex-1 h-px bg-gradient-to-l from-transparent via-gray-300 to-gray-300"></div>
                    </div>

                    <!-- Login Link -->
                    <div class="text-center">
                        <p class="text-base font-semibold text-gray-600">
                            Vous avez déjà un compte ?
                            <Link :href="route('login')" class="ml-2 font-black bg-gradient-to-r from-emerald-600 to-cyan-600 bg-clip-text text-transparent transition-all duration-300 hover:from-emerald-500 hover:to-cyan-500 hover:underline hover:underline-offset-4">
                                Se connecter
                            </Link>
                        </p>
                    </div>
                </div>

                <!-- Back to Home -->
                <div class="mt-8 text-center">
                    <Link :href="route('home')" class="group inline-flex items-center gap-2 rounded-xl px-4 py-2 text-base font-bold text-gray-700 transition-all duration-300 hover:bg-white/60 hover:text-emerald-600 hover:shadow-lg">
                        <svg class="h-5 w-5 transition-transform duration-300 group-hover:-translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        Retour à l'accueil
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes float {
    0%, 100% { 
        transform: translateY(0px) translateX(0px); 
    }
    33% { 
        transform: translateY(-20px) translateX(10px); 
    }
    66% { 
        transform: translateY(-10px) translateX(-5px); 
    }
}

@keyframes float-delayed {
    0%, 100% { 
        transform: translateY(0px) translateX(0px); 
    }
    33% { 
        transform: translateY(-25px) translateX(-10px); 
    }
    66% { 
        transform: translateY(-15px) translateX(5px); 
    }
}

@keyframes float-slow {
    0%, 100% { 
        transform: translateY(0px) translateX(0px) scale(1); 
    }
    50% { 
        transform: translateY(-30px) translateX(15px) scale(1.1); 
    }
}

@keyframes fade-in-up {
    from {
        opacity: 0;
        transform: translateY(40px) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@keyframes bounce-slow {
    0%, 100% {
        transform: translateY(0) scale(1);
        animation-timing-function: cubic-bezier(0.8, 0, 1, 1);
    }
    50% {
        transform: translateY(-12px) scale(1.05);
        animation-timing-function: cubic-bezier(0, 0, 0.2, 1);
    }
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    10%, 30%, 50%, 70%, 90% { transform: translateX(-4px); }
    20%, 40%, 60%, 80% { transform: translateX(4px); }
}

.animate-float {
    animation: float 8s ease-in-out infinite;
}

.animate-float-delayed {
    animation: float-delayed 10s ease-in-out infinite;
    animation-delay: 1.5s;
}

.animate-float-slow {
    animation: float-slow 12s ease-in-out infinite;
    animation-delay: 2s;
}

.animate-pulse-slow {
    animation: pulse 5s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

.animate-bounce-slow {
    animation: bounce-slow 3s ease-in-out infinite;
}

.animate-fade-in-up {
    animation: fade-in-up 1s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

.animate-shake {
    animation: shake 0.5s ease-in-out;
}

html {
    scroll-behavior: smooth;
}

/* Smooth transitions for all interactive elements */
* {
    transition-property: color, background-color, border-color, text-decoration-color, fill, stroke, opacity, box-shadow, transform, filter, backdrop-filter;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
}
</style>
