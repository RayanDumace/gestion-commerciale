<template>
    <div class="mx-auto max-w-6xl space-y-6 p-6">
        <!-- En-tête -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Paramètre Réseau</h1>
                <p class="mt-2 text-gray-600">Configurez la connexion à votre base de données (SQLite locale ou MySQL en ligne)</p>
            </div>
            <div class="flex items-center space-x-3">
                <!-- Bouton de bascule rapide -->
                <button
                    v-if="config.type === 'sqlite'"
                    @click="switchToOnline"
                    :disabled="switching"
                    class="inline-flex items-center rounded-md border border-transparent bg-green-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-all duration-200 hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:outline-none disabled:opacity-50"
                    title="Passer en mode MySQL (En ligne)"
                >
                    <svg v-if="switching" class="mr-2 -ml-1 h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path
                            class="opacity-75"
                            fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                        ></path>
                    </svg>
                    <svg v-else class="mr-2 -ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                    {{ switching ? 'Passage en cours...' : 'Passer en ligne' }}
                </button>
                <button
                    v-else
                    @click="switchToOffline"
                    :disabled="switching"
                    class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition-all duration-200 hover:bg-gray-50 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:outline-none disabled:opacity-50"
                    title="Passer en mode SQLite (Hors ligne)"
                >
                    <svg v-if="switching" class="mr-2 -ml-1 h-4 w-4 animate-spin text-gray-500" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path
                            class="opacity-75"
                            fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                        ></path>
                    </svg>
                    <svg v-else class="mr-2 -ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"
                        ></path>
                    </svg>
                    {{ switching ? 'Passage en cours...' : 'Passer hors ligne' }}
                </button>
                <span
                    v-if="config.type === 'sqlite'"
                    class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-800"
                >
                    <svg class="mr-1 h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                        <path
                            fill-rule="evenodd"
                            d="M3 5a2 2 0 012-2h10a2 2 0 012 2v8a2 2 0 01-2 2h-2.22l.123.489.804.804A1 1 0 0113 18H7a1 1 0 01-.707-1.707l.804-.804L7.22 15H5a2 2 0 01-2-2V5zm5.771 7H5V5h10v7H8.771z"
                            clip-rule="evenodd"
                        ></path>
                    </svg>
                    SQLite (Local)
                </span>
                <span v-else class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-800">
                    <svg class="mr-1 h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                        <path
                            fill-rule="evenodd"
                            d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                            clip-rule="evenodd"
                        ></path>
                    </svg>
                    MySQL (En ligne)
                </span>
            </div>
        </div>

        <!-- Messages de statut -->
        <div
            v-if="message"
            :class="['rounded-md p-4', messageType === 'success' ? 'border border-green-200 bg-green-50' : 'border border-red-200 bg-red-50']"
        >
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg v-if="messageType === 'success'" class="h-5 w-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                        <path
                            fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                            clip-rule="evenodd"
                        ></path>
                    </svg>
                    <svg v-else class="h-5 w-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                        <path
                            fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                            clip-rule="evenodd"
                        ></path>
                    </svg>
                </div>
                <div class="ml-3">
                    <p :class="['text-sm font-medium', messageType === 'success' ? 'text-green-800' : 'text-red-800']">
                        {{ message }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Formulaire principal -->
        <div class="rounded-lg bg-white shadow-lg">
            <div class="border-b border-gray-200 px-6 py-4">
                <h2 class="flex items-center text-xl font-semibold text-gray-900">
                    <svg class="mr-2 h-5 w-5 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                        <path
                            d="M3 4a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H4a1 1 0 01-1-1V4zM3 10a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H4a1 1 0 01-1-1v-6zM14 9a1 1 0 00-1 1v6a1 1 0 001 1h2a1 1 0 001-1v-6a1 1 0 00-1-1h-2z"
                        ></path>
                    </svg>
                    Configuration de la base de données
                </h2>
                <p class="mt-1 text-sm text-gray-600">Sélectionnez le type de base de données et configurez les paramètres de connexion</p>
            </div>

            <div class="p-6">
                <form @submit.prevent="saveConfig" class="space-y-6">
                    <!-- Type de base de données -->
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Type de base de données *</label>
                        <div class="grid grid-cols-2 gap-4">
                            <label
                                :class="[
                                    'relative flex cursor-pointer rounded-lg border p-4 focus:outline-none',
                                    form.type === 'sqlite'
                                        ? 'border-blue-600 bg-blue-50 ring-2 ring-blue-600'
                                        : 'border-gray-300 bg-white hover:bg-gray-50',
                                ]"
                            >
                                <input v-model="form.type" type="radio" value="sqlite" class="sr-only" @change="onTypeChange" />
                                <div class="flex flex-1">
                                    <div class="flex flex-col">
                                        <span class="block text-sm font-medium text-gray-900">SQLite (Local)</span>
                                        <span class="mt-1 flex items-center text-sm text-gray-500">
                                            Base de données locale, idéale pour le développement
                                        </span>
                                    </div>
                                </div>
                                <svg v-if="form.type === 'sqlite'" class="h-5 w-5 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path
                                        fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                        clip-rule="evenodd"
                                    ></path>
                                </svg>
                            </label>

                            <label
                                :class="[
                                    'relative flex cursor-pointer rounded-lg border p-4 focus:outline-none',
                                    form.type === 'mysql'
                                        ? 'border-blue-600 bg-blue-50 ring-2 ring-blue-600'
                                        : 'border-gray-300 bg-white hover:bg-gray-50',
                                ]"
                            >
                                <input v-model="form.type" type="radio" value="mysql" class="sr-only" @change="onTypeChange" />
                                <div class="flex flex-1">
                                    <div class="flex flex-col">
                                        <span class="block text-sm font-medium text-gray-900">MySQL (En ligne)</span>
                                        <span class="mt-1 flex items-center text-sm text-gray-500">
                                            Base de données distante, pour la production
                                        </span>
                                    </div>
                                </div>
                                <svg v-if="form.type === 'mysql'" class="h-5 w-5 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path
                                        fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                        clip-rule="evenodd"
                                    ></path>
                                </svg>
                            </label>
                        </div>
                    </div>

                    <!-- Configuration MySQL (affichée uniquement si MySQL est sélectionné) -->
                    <div v-if="form.type === 'mysql'" class="space-y-4 border-t pt-6">
                        <h3 class="text-lg font-semibold text-gray-800">Paramètres de connexion MySQL</h3>

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <label for="host" class="mb-1 block text-sm font-medium text-gray-700"> Hôte (Host) * </label>
                                <input
                                    id="host"
                                    v-model="form.host"
                                    type="text"
                                    placeholder="127.0.0.1 ou localhost"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    required
                                />
                            </div>

                            <div>
                                <label for="port" class="mb-1 block text-sm font-medium text-gray-700">Port *</label>
                                <input
                                    id="port"
                                    v-model.number="form.port"
                                    type="number"
                                    placeholder="3306"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    required
                                />
                            </div>

                            <div>
                                <label for="database" class="mb-1 block text-sm font-medium text-gray-700"> Nom de la base de données * </label>
                                <input
                                    id="database"
                                    v-model="form.database"
                                    type="text"
                                    placeholder="nom_de_la_base"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    required
                                />
                            </div>

                            <div>
                                <label for="username" class="mb-1 block text-sm font-medium text-gray-700"> Nom d'utilisateur * </label>
                                <input
                                    id="username"
                                    v-model="form.username"
                                    type="text"
                                    placeholder="root"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    required
                                />
                            </div>

                            <div>
                                <label for="password" class="mb-1 block text-sm font-medium text-gray-700"> Mot de passe </label>
                                <div class="relative">
                                    <input
                                        v-if="!showPassword"
                                        id="password"
                                        :value="displayPassword"
                                        type="password"
                                        :placeholder="isPasswordMasked ? 'Mot de passe sauvegardé' : '••••••••'"
                                        @input="handlePasswordInput"
                                        @focus="handlePasswordFocus"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 pr-10 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                    <input
                                        v-else
                                        id="password-text"
                                        :value="displayPassword"
                                        type="text"
                                        :placeholder="isPasswordMasked ? 'Mot de passe sauvegardé' : '••••••••'"
                                        @input="handlePasswordInput"
                                        @focus="handlePasswordFocus"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 pr-10 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                    <button
                                        type="button"
                                        @click="togglePasswordVisibility"
                                        class="absolute inset-y-0 right-0 z-10 flex cursor-pointer items-center pr-3 text-gray-500 hover:text-gray-700 focus:outline-none"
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
                                <p class="mt-1 text-xs text-gray-500">
                                    <span v-if="isPasswordMasked" class="font-medium text-blue-600">✓ Mot de passe sauvegardé</span>
                                    <span v-else>Laissez vide si le mot de passe n'a pas changé</span>
                                </p>
                            </div>

                            <div>
                                <label for="charset" class="mb-1 block text-sm font-medium text-gray-700"> Charset </label>
                                <input
                                    id="charset"
                                    v-model="form.charset"
                                    type="text"
                                    placeholder="utf8mb4"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex items-center justify-between border-t pt-6">
                        <div class="flex items-center space-x-4">
                            <button
                                v-if="form.type === 'mysql'"
                                type="button"
                                @click="testConnection"
                                :disabled="testing || saving"
                                class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:outline-none disabled:opacity-50"
                            >
                                <svg v-if="testing" class="mr-2 -ml-1 h-4 w-4 animate-spin text-gray-500" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path
                                        class="opacity-75"
                                        fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                    ></path>
                                </svg>
                                <svg v-else class="mr-2 -ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                    ></path>
                                </svg>
                                {{ testing ? 'Test en cours...' : 'Tester la connexion' }}
                            </button>

                            <button
                                v-if="form.type === 'mysql' && config.type === 'sqlite'"
                                type="button"
                                @click="openMigrationModal"
                                :disabled="saving"
                                class="inline-flex items-center rounded-md border border-orange-300 bg-orange-50 px-4 py-2 text-sm font-medium text-orange-700 shadow-sm hover:bg-orange-100 focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 focus:outline-none disabled:opacity-50"
                            >
                                <svg class="mr-2 -ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                    ></path>
                                </svg>
                                Migrer les données SQLite → MySQL
                            </button>
                        </div>

                        <button
                            type="submit"
                            :disabled="saving || testing"
                            class="inline-flex items-center rounded-md border border-transparent bg-blue-600 px-6 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-700 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:outline-none disabled:opacity-50"
                        >
                            <svg v-if="saving" class="mr-2 -ml-1 h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path
                                    class="opacity-75"
                                    fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                ></path>
                            </svg>
                            {{ saving ? 'Sauvegarde...' : 'Sauvegarder' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de détails de migration -->
        <div v-if="showMigrationDetailsModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm" @click="showMigrationDetailsModal = false">
            <div class="relative z-10 w-full max-w-4xl max-h-[90vh] rounded-xl bg-white shadow-2xl overflow-hidden" @click.stop>
                <!-- Header -->
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 bg-gray-50">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100">
                            <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Détails de la migration</h3>
                            <p class="text-sm text-gray-500" v-if="selectedMigration">
                                {{ new Date(selectedMigration.date_execution).toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }) }}
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="showMigrationDetailsModal = false"
                        class="rounded-lg p-2 text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-700"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Content -->
                <div class="px-6 py-4 overflow-y-auto max-h-[calc(90vh-140px)]">
                    <div v-if="selectedMigration" class="space-y-6">
                        <!-- Informations générales -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="text-sm font-medium text-gray-500">Date d'exécution</label>
                                <p class="mt-1 text-sm text-gray-900">
                                    {{ new Date(selectedMigration.date_execution).toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }) }}
                                </p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Date des données</label>
                                <p class="mt-1 text-sm text-gray-900">
                                    {{ new Date(selectedMigration.date_migration).toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' }) }}
                                </p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Statut</label>
                                <p class="mt-1">
                                    <span
                                        :class="{
                                            'bg-green-100 text-green-800': selectedMigration.statut === 'reussie',
                                            'bg-red-100 text-red-800': selectedMigration.statut === 'echec',
                                            'bg-yellow-100 text-yellow-800': selectedMigration.statut === 'en_cours',
                                        }"
                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
                                    >
                                        {{ selectedMigration.statut === 'reussie' ? 'Réussie' : selectedMigration.statut === 'echec' ? 'Échec' : 'En cours' }}
                                    </span>
                                </p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-500">Durée</label>
                                <p class="mt-1 text-sm text-gray-900">
                                    <span v-if="selectedMigration.debut_migration && selectedMigration.fin_migration">
                                        {{ Math.round((new Date(selectedMigration.fin_migration) - new Date(selectedMigration.debut_migration)) / 1000) }}s
                                    </span>
                                    <span v-else>-</span>
                                </p>
                            </div>
                        </div>

                        <!-- Tables migrées -->
                        <div>
                            <h4 class="text-base font-semibold text-gray-900 mb-3">Tables migrées</h4>
                            <div v-if="getMigrationTables(selectedMigration).length > 0" class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Table</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Enregistrements</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <tr v-for="table in getMigrationTables(selectedMigration)" :key="table.table">
                                            <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900">
                                                {{ table.table }}
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">
                                                {{ table.records || 0 }}
                                            </td>
                                        </tr>
                                    </tbody>
                                    <tfoot class="bg-gray-50">
                                        <tr>
                                            <td class="px-4 py-3 text-sm font-semibold text-gray-900">Total</td>
                                            <td class="px-4 py-3 text-sm font-semibold text-gray-900">
                                                {{ getTotalRecords(selectedMigration) }}
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <div v-else class="text-center py-4 text-sm text-gray-500">
                                Aucune table migrée
                            </div>
                        </div>

                        <!-- Erreurs éventuelles -->
                        <div v-if="selectedMigration.erreurs && Array.isArray(selectedMigration.erreurs) && selectedMigration.erreurs.length > 0">
                            <h4 class="text-base font-semibold text-red-900 mb-3">Erreurs</h4>
                            <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                                <ul class="list-disc list-inside space-y-2 text-sm text-red-800">
                                    <li v-for="(error, index) in selectedMigration.erreurs" :key="index">
                                        <span v-if="error.table" class="font-medium">{{ error.table }}:</span>
                                        {{ error.error || error }}
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="flex items-center justify-end gap-3 border-t border-gray-200 px-6 py-4 bg-gray-50">
                    <button
                        type="button"
                        @click="showMigrationDetailsModal = false"
                        class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                    >
                        Fermer
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de migration -->
        <div v-if="showMigrationModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div class="relative z-10 w-full max-w-lg rounded-xl bg-white shadow-2xl" @click.stop>
                <!-- Header -->
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-orange-100">
                            <svg class="h-6 w-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                ></path>
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900" id="modal-title">Migration des données</h3>
                    </div>
                    <button
                        @click="showMigrationModal = false"
                        class="rounded-lg p-2 text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-700"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Content -->
                <div class="px-6 py-4">
                    <p class="text-sm text-gray-600">
                        Cette action va migrer les données d'opérations (proformas, factures, bons de commande, etc.) de votre base SQLite vers MySQL depuis la dernière migration.
                    </p>
                    
                    <div v-if="lastMigrationDate" class="mt-4 rounded-lg border border-blue-200 bg-blue-50 p-4">
                        <p class="text-sm font-medium text-blue-900">
                            <strong>Dernière migration :</strong> {{ formatDate(lastMigrationDate) }}
                        </p>
                        <p class="mt-1 text-xs text-blue-700">
                            Les données depuis cette date seront migrées.
                        </p>
                    </div>
                    
                    <div v-else class="mt-4 rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                        <p class="text-sm font-medium text-yellow-900">
                            <strong>Première migration :</strong> Toutes les données d'opérations seront migrées.
                        </p>
                    </div>
                    
                    <div v-if="hasMigrationToday" class="mt-4 rounded-lg border border-orange-200 bg-orange-50 p-4">
                        <p class="text-sm font-medium text-orange-900">
                            <strong>⚠️ Attention :</strong> Une migration a déjà été effectuée aujourd'hui. Elle sera écrasée.
                        </p>
                    </div>
                </div>

                <!-- Footer -->
                <div class="flex items-center justify-end gap-3 border-t border-gray-200 px-6 py-4">
                    <button
                        type="button"
                        @click="showMigrationModal = false"
                        class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        @click="migrateData"
                        :disabled="migrating"
                        class="inline-flex items-center rounded-md border border-transparent bg-orange-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 disabled:opacity-50"
                    >
                        <svg v-if="migrating" class="mr-2 h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        {{ migrating ? 'Migration en cours...' : 'Confirmer la migration' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Historique des migrations -->
        <div v-if="form.type === 'mysql' && config.type === 'sqlite'" class="mt-8 bg-white shadow rounded-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900">Historique des migrations</h3>
                <button
                    type="button"
                    @click="loadMigrationHistory"
                    :disabled="loadingHistory"
                    class="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50"
                >
                    <svg v-if="loadingHistory" class="mr-2 h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Actualiser
                </button>
            </div>

            <div v-if="loadingHistory" class="text-center py-8">
                <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                <p class="mt-2 text-sm text-gray-500">Chargement de l'historique...</p>
            </div>

            <div v-else-if="migrationHistory.length === 0" class="text-center py-8">
                <p class="text-sm text-gray-500">Aucune migration effectuée</p>
            </div>

            <div v-else class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date exécution</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date données</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tables</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Enregistrements</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durée</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr 
                            v-for="migration in migrationHistory" 
                            :key="migration.id"
                            @click="openMigrationDetails(migration)"
                            class="cursor-pointer hover:bg-gray-50 transition-colors"
                        >
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ new Date(migration.date_execution).toLocaleDateString('fr-FR') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ new Date(migration.date_migration).toLocaleDateString('fr-FR') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span
                                    :class="{
                                        'bg-green-100 text-green-800': migration.statut === 'reussie',
                                        'bg-red-100 text-red-800': migration.statut === 'echec',
                                        'bg-yellow-100 text-yellow-800': migration.statut === 'en_cours',
                                    }"
                                    class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
                                >
                                    {{ migration.statut === 'reussie' ? 'Réussie' : migration.statut === 'echec' ? 'Échec' : 'En cours' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ migration.nombre_tables || 0 }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ migration.nombre_enregistrements || 0 }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <span v-if="migration.debut_migration && migration.fin_migration">
                                    {{ Math.round((new Date(migration.fin_migration) - new Date(migration.debut_migration)) / 1000) }}s
                                </span>
                                <span v-else>-</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal de confirmation de sauvegarde (si test de connexion échoué) -->
        <div
            v-if="showConfirmSaveModal"
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-labelledby="confirm-save-modal-title"
            role="dialog"
            aria-modal="true"
        >
            <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="bg-opacity-75 fixed inset-0 bg-gray-500 transition-opacity" @click="showConfirmSaveModal = false"></div>

                <span class="hidden sm:inline-block sm:h-screen sm:align-middle" aria-hidden="true">&#8203;</span>

                <div
                    class="inline-block transform overflow-hidden rounded-lg bg-white text-left align-bottom shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg sm:align-middle"
                >
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div
                                class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-yellow-100 sm:mx-0 sm:h-10 sm:w-10"
                            >
                                <svg class="h-6 w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                                    ></path>
                                </svg>
                            </div>
                            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                                <h3 class="text-lg leading-6 font-medium text-gray-900" id="confirm-save-modal-title">Confirmer la sauvegarde</h3>
                                <div class="mt-2">
                                    <p class="text-sm text-gray-500">Le test de connexion a échoué :</p>
                                    <p class="mt-2 text-sm font-semibold text-red-600">
                                        {{ connectionTestError }}
                                    </p>
                                    <p class="mt-3 text-sm text-gray-500">
                                        Voulez-vous quand même sauvegarder cette configuration ? La connexion ne fonctionnera pas jusqu'à ce que vous
                                        corrigiez les paramètres.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                        <button
                            type="button"
                            @click="confirmSaveConfig"
                            :disabled="saving"
                            class="inline-flex w-full justify-center rounded-md border border-transparent bg-yellow-600 px-4 py-2 text-base font-medium text-white shadow-sm hover:bg-yellow-700 focus:ring-2 focus:ring-yellow-500 focus:ring-offset-2 focus:outline-none disabled:opacity-50 sm:ml-3 sm:w-auto sm:text-sm"
                        >
                            {{ saving ? 'Sauvegarde...' : 'Sauvegarder quand même' }}
                        </button>
                        <button
                            type="button"
                            @click="showConfirmSaveModal = false"
                            class="mt-3 inline-flex w-full justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-base font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm"
                        >
                            Annuler
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal d'erreur pour "Passer en ligne" -->
        <div
            v-if="showSwitchOnlineErrorModal"
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-labelledby="switch-online-error-modal-title"
            role="dialog"
            aria-modal="true"
        >
            <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="bg-opacity-75 fixed inset-0 bg-gray-500 transition-opacity" @click="showSwitchOnlineErrorModal = false"></div>

                <span class="hidden sm:inline-block sm:h-screen sm:align-middle" aria-hidden="true">&#8203;</span>

                <div
                    class="relative z-10 inline-block transform overflow-hidden rounded-lg bg-white text-left align-bottom shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg sm:align-middle"
                >
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div
                                class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10"
                            >
                                <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                                    />
                                </svg>
                            </div>
                            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                                <h3 class="text-lg leading-6 font-medium text-gray-900" id="switch-online-error-modal-title">
                                    Impossible de passer en mode en ligne
                                </h3>
                                <div class="mt-2">
                                    <p class="text-sm text-gray-500">Le test de connexion MySQL a échoué avec les paramètres sauvegardés :</p>
                                    <p class="mt-2 text-sm font-semibold text-red-600">
                                        {{ switchOnlineError }}
                                    </p>
                                    <p class="mt-3 text-sm text-gray-500">
                                        Le système reste en mode hors ligne (SQLite). Veuillez corriger les paramètres MySQL et réessayer.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                        <button
                            type="button"
                            @click="showSwitchOnlineErrorModal = false"
                            class="inline-flex w-full justify-center rounded-md border border-transparent bg-blue-600 px-4 py-2 text-base font-medium text-white shadow-sm hover:bg-blue-700 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm"
                        >
                            Compris
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue';

interface DatabaseConfig {
    type: 'sqlite' | 'mysql';
    host?: string;
    port?: number;
    database?: string;
    username?: string;
    password?: string;
    charset?: string;
    collation?: string;
}

const props = withDefaults(
    defineProps<{
        config?: DatabaseConfig;
    }>(),
    {
        config: () => ({
            type: 'sqlite' as const,
            host: '127.0.0.1',
            port: 3306,
            database: '',
            username: '',
            password: '',
            charset: 'utf8mb4',
            collation: 'utf8mb4_unicode_ci',
        }),
    },
);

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
});

const config = reactive<DatabaseConfig>({
    type: 'sqlite',
    host: null,
    port: null,
    database: null,
    username: null,
    charset: 'utf8mb4',
    collation: 'utf8mb4_unicode_ci',
});

// Stocker les valeurs MySQL sauvegardées pour les restaurer si nécessaire
const savedMysqlConfig = ref<Partial<DatabaseConfig>>({});

const message = ref('');
const messageType = ref<'success' | 'error'>('success');
const saving = ref(false);
const testing = ref(false);
const migrating = ref(false);
const switching = ref(false);
const showMigrationModal = ref(false);
const showMigrationDetailsModal = ref(false);
const selectedMigration = ref<any>(null);
const showConfirmSaveModal = ref(false);
const showSwitchOnlineErrorModal = ref(false);
const switchOnlineError = ref<string>('');
const pendingSaveData = ref<any>(null);
const connectionTestError = ref<string>('');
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
    console.log('saveConfig appelé avec forceSave:', forceSave, 'form.type:', form.type);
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
                    console.log('Test échoué (dans try), affichage de la modal de confirmation');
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
                console.log('Test échoué (dans catch), affichage de la modal de confirmation:', errorMsg);
                console.log('Données à sauvegarder:', pendingSaveData.value);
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

const loadMigrationHistory = async () => {
    loadingHistory.value = true;
    try {
        const response = await axiosInstance.get('/api/database-settings/migration-history');
        if (response.data.success) {
            migrationHistory.value = response.data.history || [];
        }
    } catch (error: any) {
        console.error('Erreur lors du chargement de l\'historique:', error);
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
    } catch (error) {
        return dateString;
    }
};

const openMigrationDetails = (migration: any) => {
    selectedMigration.value = migration;
    console.log('🔍 Migration data (raw):', migration);
    console.log('🔍 Migration data (parsed):', {
        tables_migrees: migration.tables_migrees,
        tables_migrees_type: typeof migration.tables_migrees,
        tables_migrees_is_array: Array.isArray(migration.tables_migrees),
        details: migration.details,
        details_type: typeof migration.details,
        nombre_enregistrements: migration.nombre_enregistrements
    });
    showMigrationDetailsModal.value = true;
};

const getMigrationTables = (migration: any): Array<{table: string, records: number}> => {
    if (!migration) return [];
    
    console.log('🔍 getMigrationTables - migration data:', {
        tables_migrees: migration.tables_migrees,
        details: migration.details,
        nombre_enregistrements: migration.nombre_enregistrements
    });
    
    // Vérifier d'abord si tables_migrees est un tableau d'objets {table, records}
    if (Array.isArray(migration.tables_migrees) && migration.tables_migrees.length > 0) {
        const firstItem = migration.tables_migrees[0];
        console.log('🔍 First item type:', typeof firstItem, 'Value:', firstItem);
        
        // Vérifier si c'est un tableau d'objets
        if (typeof firstItem === 'object' && firstItem !== null && !Array.isArray(firstItem)) {
            // Vérifier si l'objet a les propriétés table et records
            if ('table' in firstItem || 'records' in firstItem) {
                const result = migration.tables_migrees.map((item: any) => {
                    const tableName = item.table || item.name || String(item);
                    const recordCount = typeof item.records === 'number' ? item.records : (typeof item.count === 'number' ? item.count : 0);
                    console.log('🔍 Mapping item:', { tableName, recordCount, item });
                    return {
                        table: tableName,
                        records: recordCount
                    };
                });
                console.log('🔍 Returning result from tables_migrees (objects):', result);
                return result;
            }
        }
        // Si c'est un tableau de strings (noms de tables)
        if (typeof firstItem === 'string') {
            console.log('🔍 tables_migrees is array of strings');
            return migration.tables_migrees.map((table: string) => ({ table, records: 0 }));
        }
    }
    
    // Si c'est dans details.table_details
    if (migration.details && typeof migration.details === 'object') {
        if (Array.isArray(migration.details.table_details)) {
            const result = migration.details.table_details.map((item: any) => {
                const tableName = item.table || item.name || String(item);
                const recordCount = typeof item.records === 'number' ? item.records : (typeof item.count === 'number' ? item.count : 0);
                return {
                    table: tableName,
                    records: recordCount
                };
            });
            console.log('🔍 Returning result from details.table_details:', result);
            return result;
        }
    }
    
    console.log('🔍 No tables found, returning empty array');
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
    console.log('🔵 openMigrationModal appelée');
    try {
        // Initialiser les valeurs par défaut AVANT d'ouvrir la modal
        lastMigrationDate.value = null;
        hasMigrationToday.value = false;
        
        console.log('🔵 Ouverture de la modal');
        // Ouvrir la modal immédiatement
        showMigrationModal.value = true;
        console.log('🔵 showMigrationModal.value =', showMigrationModal.value);
        
        // Charger les données de manière asynchrone sans bloquer (avec un délai pour laisser la modal s'afficher)
        setTimeout(() => {
            console.log('🔵 Chargement des données de migration');
            loadLastMigrationDate().catch((error: any) => {
                console.error('❌ Erreur lors du chargement des données de migration:', error);
            });
        }, 200);
    } catch (error: any) {
        console.error('❌ Erreur lors de l\'ouverture de la modal:', error);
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
            message.value = response.data.message || 'Migration réussie';
            messageType.value = 'success';
            
            // Recharger l'historique après migration
            try {
                await loadMigrationHistory();
                await loadLastMigrationDate();
            } catch (error: any) {
                console.error('Erreur lors du rechargement de l\'historique:', error);
            }
        } else {
            message.value = response.data.message || 'Erreur lors de la migration';
            messageType.value = 'error';
        }
    } catch (error: any) {
        console.error('Erreur lors de la migration:', error);
        message.value = error.response?.data?.message || 'Erreur lors de la migration des données';
        messageType.value = 'error';
    } finally {
        migrating.value = false;
    }
};

const switchToOnline = async () => {
    if (!confirm('Passer en mode en ligne (MySQL) ?')) {
        return;
    }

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
            switchOnlineError.value = testResponse.data.message || 'Impossible de se connecter à la base de données MySQL';
            switching.value = false;
            showSwitchOnlineErrorModal.value = true;
            return;
        }

        // 3. Si le test réussit, faire le switch
        const response = await axiosInstance.post('/api/database-settings/switch-to-online');

        if (response.data.success) {
            message.value = response.data.message || 'Mode MySQL (En ligne) activé avec succès';
            messageType.value = 'success';

            setTimeout(() => {
                window.location.reload();
            }, 1000);
        }
    } catch (error: any) {
        // Si une erreur survient, afficher un message d'erreur
        const errorMsg = error.response?.data?.message || 'Erreur lors du test de connexion MySQL';
        switchOnlineError.value = errorMsg;
        switching.value = false;
        showSwitchOnlineErrorModal.value = true;
    } finally {
        switching.value = false;
    }
};

const switchToOffline = async () => {
    if (!confirm('Passer en mode hors ligne (SQLite) ?\n\nToutes les données seront accessibles depuis la base SQLite locale.')) {
        return;
    }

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
            password: null, // Ne pas envoyer le mot de passe, il sera conservé côté serveur
            charset: form.charset || 'utf8mb4',
            collation: form.collation || 'utf8mb4_unicode_ci',
        };

        const response = await axiosInstance.post('/api/database-settings', sqliteConfig);

        if (response.data.success) {
            form.type = 'sqlite';
            Object.assign(config, sqliteConfig);
            message.value = 'Mode SQLite (Hors ligne) activé avec succès';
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
    
    // Charger la configuration actuelle depuis l'API
    axiosInstance
        .get('/api/database-settings')
        .then((response) => {
            console.log("Configuration chargée depuis l'API:", response.data);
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
                });

                console.log('Formulaire mis à jour avec:', form);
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
    if (event.key === 'Escape' && showSwitchOnlineErrorModal.value) {
        showSwitchOnlineErrorModal.value = false;
    }
};

// Ajouter le listener au montage
onMounted(() => {
    window.addEventListener('keydown', handleEscapeKey);
});

// Watcher supprimé - la modal doit rester ouverte jusqu'à ce que l'utilisateur la ferme manuellement

// Nettoyer le listener au démontage
onUnmounted(() => {
    window.removeEventListener('keydown', handleEscapeKey);
});
</script>
