<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, reactive, ref } from 'vue';

interface DatabaseConfig {
    type: 'sqlite' | 'mysql';
    host?: string | null;
    port?: number | null;
    database?: string | null;
    username?: string | null;
    password?: string;
    charset?: string;
    collation?: string;
}

const props = defineProps<{
    status?: string;
    canResetPassword: boolean;
    dbError?: string | null;
    dbConfig?: DatabaseConfig | null;
    isOnline?: boolean;
    entrepriseNom?: string | null;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};

// Modal de configuration DB
const showDbConfigModal = ref(false);
const dbConfigForm = reactive<DatabaseConfig>({
    type: 'sqlite',
    host: null,
    port: null,
    database: null,
    username: null,
    password: '',
    charset: 'utf8mb4',
    collation: 'utf8mb4_unicode_ci',
});

const testingConnection = ref(false);
const savingConfig = ref(false);
const testMessage = ref('');
const testMessageType = ref<'success' | 'error'>('success');
const showPassword = ref(false);
const showConfirmSaveModal = ref(false);
const pendingSaveData = ref<any>(null);
const connectionTestError = ref<string>('');
const isPasswordMasked = ref(false);
const actualPassword = ref(''); // Stocker le vrai mot de passe saisi par l'utilisateur
const savedPasswordDecrypted = ref(''); // Stocker le mot de passe déchiffré du serveur
const passwordLoaded = ref(false); // Indique si le mot de passe a été chargé depuis le serveur
const passwordInputValue = ref(''); // Valeur affichée dans l'input
const passwordInputKey = ref(0); // Clé pour forcer la recréation de l'input
const passwordInputRef = ref<HTMLInputElement | null>(null); // Référence à l'input

// Fonction pour charger le mot de passe déchiffré depuis le serveur
const loadDecryptedPassword = async () => {
    if (passwordLoaded.value) {
        return; // Déjà chargé
    }

    try {
        const response = await axiosInstance.get('/api/public/database-config/password');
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
    // Détecter si le mot de passe est masqué (soit par isPasswordMasked, soit par la valeur)
    const isMasked = isPasswordMasked.value || passwordInputValue.value === '••••••••' || dbConfigForm.password === '••••••••';

    // Déterminer la nouvelle valeur AVANT de basculer
    let newValue = '';
    if (!showPassword.value) {
        // On va AFFICHER
        if (isMasked) {
            // Si le mot de passe est masqué, charger le mot de passe déchiffré
            if (!passwordLoaded.value) {
                await loadDecryptedPassword();
            }
            // Afficher le mot de passe déchiffré s'il est chargé
            newValue = passwordLoaded.value ? savedPasswordDecrypted.value : '';
        } else {
            newValue = dbConfigForm.password || actualPassword.value || '';
        }
    } else {
        // On va MASQUER
        if (isMasked) {
            newValue = '••••••••';
        } else {
            newValue = dbConfigForm.password || actualPassword.value || '';
        }
    }

    // Mettre à jour la valeur AVANT de basculer
    passwordInputValue.value = newValue;

    // Bascule l'état d'affichage
    showPassword.value = !showPassword.value;

    // Incrémenter la clé pour forcer la recréation de l'input
    passwordInputKey.value++;

    // Attendre que le DOM se mette à jour
    await nextTick();
    await nextTick();

    // Forcer la mise à jour de l'input directement
    if (passwordInputRef.value) {
        passwordInputRef.value.value = passwordInputValue.value;
    }
};

// Fonction pour gérer la saisie du mot de passe
const handlePasswordInput = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const value = target.value;

    // Mettre à jour passwordInputValue
    passwordInputValue.value = value;

    // Si l'utilisateur tape quelque chose qui n'est pas seulement des points
    if (value !== '••••••••') {
        // L'utilisateur modifie le mot de passe
        isPasswordMasked.value = false;
        actualPassword.value = value; // Peut être une chaîne vide
        dbConfigForm.password = value; // Peut être une chaîne vide
        // Réinitialiser le mot de passe déchiffré car l'utilisateur modifie
        savedPasswordDecrypted.value = '';
        passwordLoaded.value = false;
    }
};

// Charger la configuration au montage
onMounted(() => {
    if (props.dbConfig) {
        Object.assign(dbConfigForm, {
            type: props.dbConfig.type || 'sqlite',
            host: props.dbConfig.host || null,
            port: props.dbConfig.port || null,
            database: props.dbConfig.database || null,
            username: props.dbConfig.username || null,
            password: '',
            charset: props.dbConfig.charset || 'utf8mb4',
            collation: props.dbConfig.collation || 'utf8mb4_unicode_ci',
        });
    }

    // Si erreur DB, ouvrir automatiquement la modal
    if (props.dbError) {
        showDbConfigModal.value = true;
    }
});

const openDbConfigModal = () => {
    showDbConfigModal.value = true;
    loadCurrentConfig();
};

const closeDbConfigModal = () => {
    showDbConfigModal.value = false;
    testMessage.value = '';
};

const loadCurrentConfig = async () => {
    try {
        const response = await axiosInstance.get('/api/public/database-config');
        if (response.data.success && response.data.config) {
            const config = response.data.config;
            const hasPassword = config.has_password === true;

            Object.assign(dbConfigForm, {
                type: config.type || 'sqlite',
                host: config.host || null,
                port: config.port || null,
                database: config.database || null,
                username: config.username || null,
                password: hasPassword ? '••••••••' : '',
                charset: config.charset || 'utf8mb4',
                collation: config.collation || 'utf8mb4_unicode_ci',
            });
            isPasswordMasked.value = hasPassword;
            actualPassword.value = '';
            savedPasswordDecrypted.value = '';
            passwordLoaded.value = false;
            showPassword.value = false;
            passwordInputValue.value = hasPassword ? '••••••••' : '';
            passwordInputKey.value = 0;
        }
    } catch (error) {
        console.error('Erreur lors du chargement de la configuration:', error);
    }
};

const testConnection = async () => {
    testingConnection.value = true;
    testMessage.value = '';

    try {
        const testData = {
            type: dbConfigForm.type,
            host: dbConfigForm.host || '127.0.0.1',
            port: dbConfigForm.port || 3306,
            database: dbConfigForm.database || '',
            username: dbConfigForm.username || '',
            password: dbConfigForm.password === '••••••••' ? '' : dbConfigForm.password,
            charset: dbConfigForm.charset,
            collation: dbConfigForm.collation,
        };

        const response = await axiosInstance.post('/api/public/database-config/test', testData);

        if (response.data.success) {
            testMessage.value = response.data.message || 'Connexion réussie !';
            testMessageType.value = 'success';
        } else {
            testMessage.value = response.data.message || 'Erreur de connexion';
            testMessageType.value = 'error';
        }
    } catch (error: any) {
        testMessage.value = error.response?.data?.message || 'Erreur lors du test de connexion';
        testMessageType.value = 'error';
    } finally {
        testingConnection.value = false;
    }
};

const saveConfig = async (forceSave = false) => {
    savingConfig.value = true;
    testMessage.value = '';

    try {
        const dataToSave = {
            type: dbConfigForm.type,
            host: dbConfigForm.type === 'mysql' ? dbConfigForm.host || '127.0.0.1' : null,
            port: dbConfigForm.type === 'mysql' ? dbConfigForm.port || 3306 : null,
            database: dbConfigForm.type === 'mysql' ? dbConfigForm.database : null,
            username: dbConfigForm.type === 'mysql' ? dbConfigForm.username : null,
            password: dbConfigForm.password === '••••••••' ? undefined : dbConfigForm.password,
            charset: dbConfigForm.charset,
            collation: dbConfigForm.collation,
        };

        // Si MySQL et pas de force, tester d'abord la connexion
        if (dbConfigForm.type === 'mysql' && !forceSave) {
            try {
                const testResponse = await axiosInstance.post('/api/public/database-config/test', dataToSave);
                if (!testResponse.data.success) {
                    // Le test a échoué, demander confirmation
                    pendingSaveData.value = dataToSave;
                    connectionTestError.value = testResponse.data.message || 'Erreur de connexion';
                    showConfirmSaveModal.value = true;
                    savingConfig.value = false;
                    return;
                }
            } catch (testError: any) {
                // Si le test échoue, demander confirmation
                pendingSaveData.value = dataToSave;
                connectionTestError.value = testError.response?.data?.message || 'Erreur lors du test de connexion';
                showConfirmSaveModal.value = true;
                savingConfig.value = false;
                return;
            }
        }

        // Si on arrive ici, soit le test a réussi, soit on force la sauvegarde
        const response = await axiosInstance.post('/api/public/database-config', dataToSave);

        if (response.data.success) {
            testMessage.value = 'Configuration sauvegardée avec succès ! Rechargement de la page...';
            testMessageType.value = 'success';
            showConfirmSaveModal.value = false;

            // Recharger la page après 1.5 secondes
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            testMessage.value = response.data.message || 'Erreur lors de la sauvegarde';
            testMessageType.value = 'error';
        }
    } catch (error: any) {
        testMessage.value = error.response?.data?.message || 'Erreur lors de la sauvegarde';
        testMessageType.value = 'error';
    } finally {
        savingConfig.value = false;
    }
};

const confirmSaveConfig = async () => {
    if (pendingSaveData.value) {
        showConfirmSaveModal.value = false;
        // Appeler saveConfig avec forceSave=true pour sauvegarder même si le test a échoué
        await saveConfig(true);
    }
};

const isMysqlConfig = computed(() => dbConfigForm.type === 'mysql');
</script>

<template>
    <Head title="Connexion - ExcelTax Safe" />

    <div class="flex min-h-screen overflow-hidden bg-gradient-to-br from-green-50 via-white to-orange-50">
        <!-- Left Side - Illustration -->
        <div class="relative hidden w-1/2 overflow-hidden lg:block">
            <!-- Animated Background -->
            <div class="absolute inset-0">
                <div class="animate-float absolute top-20 left-10 h-64 w-64 rounded-full bg-green-200/30 blur-3xl"></div>
                <div class="animate-float-delayed absolute right-10 bottom-20 h-96 w-96 rounded-full bg-orange-200/30 blur-3xl"></div>
                <div
                    class="animate-pulse-slow absolute top-1/2 left-1/2 h-72 w-72 -translate-x-1/2 -translate-y-1/2 rounded-full bg-green-100/20 blur-3xl"
                ></div>
            </div>

            <!-- Content -->
            <div class="relative flex h-full flex-col items-center justify-center p-12">
                <div class="w-full max-w-lg">
                    <!-- Logo & Title -->
                    <div class="mb-8 text-center">
                        <div
                            class="animate-bounce-slow mx-auto mb-4 flex h-20 w-20 items-center justify-center rounded-2xl bg-gradient-to-br from-green-500 to-green-600 shadow-2xl"
                        >
                            <svg class="h-12 w-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"
                                />
                            </svg>
                        </div>
                        <h1 class="mb-2 text-4xl font-extrabold text-gray-900">ExcelTax Safe</h1>
                        <p class="text-lg text-gray-600">Votre solution de gestion complète</p>
                    </div>

                    <!-- Illustration SVG -->
                    <div class="rounded-2xl bg-white/80 p-6 shadow-xl backdrop-blur-sm">
                        <svg class="h-auto w-full" viewBox="0 0 400 300" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <!-- Dashboard Illustration -->
                            <g class="animate-float">
                                <rect x="20" y="20" width="360" height="260" rx="12" fill="url(#dashGradient)" />
                                <rect
                                    x="20"
                                    y="20"
                                    width="360"
                                    height="260"
                                    rx="12"
                                    stroke="#10B981"
                                    stroke-width="2"
                                    fill="none"
                                    class="animate-pulse-slow"
                                />

                                <!-- Header -->
                                <rect x="20" y="20" width="360" height="40" rx="12" fill="#10B981" fill-opacity="0.1" class="animate-pulse" />

                                <!-- Sidebar -->
                                <rect x="20" y="60" width="100" height="220" fill="#F3F4F6" />

                                <!-- Content Cards -->
                                <g class="animate-pulse-slow">
                                    <rect x="140" y="80" width="110" height="60" rx="8" fill="#10B981" fill-opacity="0.2" />
                                    <rect x="260" y="80" width="100" height="60" rx="8" fill="#F97316" fill-opacity="0.2" />
                                    <rect x="140" y="160" width="220" height="100" rx="8" fill="#3B82F6" fill-opacity="0.2" />
                                </g>

                                <!-- Lock Icon -->
                                <g class="animate-bounce-slow" transform="translate(180, 180)">
                                    <circle cx="20" cy="20" r="25" fill="#10B981" opacity="0.9" />
                                    <path
                                        d="M20 15 C20 12 17 10 15 12 L15 15 M25 15 C25 12 28 10 30 12 L30 15"
                                        stroke="white"
                                        stroke-width="2"
                                        fill="none"
                                    />
                                    <rect x="12" y="15" width="16" height="12" rx="2" fill="white" />
                                    <circle cx="20" cy="21" r="2" fill="#10B981" />
                                </g>
                            </g>

                            <defs>
                                <linearGradient id="dashGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" style="stop-color: #ffffff; stop-opacity: 1" />
                                    <stop offset="100%" style="stop-color: #f0fdf4; stop-opacity: 1" />
                                </linearGradient>
                            </defs>
                        </svg>
                    </div>

                    <!-- Features -->
                    <div class="mt-8 grid grid-cols-2 gap-4">
                        <div class="rounded-xl bg-white/60 p-4 backdrop-blur-sm transition-all hover:scale-105 hover:bg-white">
                            <div class="mb-2 text-2xl">🔒</div>
                            <p class="text-sm font-semibold text-gray-900">Sécurisé</p>
                            <p class="text-xs text-gray-600">Protection avancée</p>
                        </div>
                        <div class="rounded-xl bg-white/60 p-4 backdrop-blur-sm transition-all hover:scale-105 hover:bg-white">
                            <div class="mb-2 text-2xl">⚡</div>
                            <p class="text-sm font-semibold text-gray-900">Rapide</p>
                            <p class="text-xs text-gray-600">Accès instantané</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side - Login Form -->
        <div class="relative flex w-full items-center justify-center p-8 lg:w-1/2">
            <!-- Background decoration for mobile -->
            <div class="absolute inset-0 lg:hidden">
                <div class="animate-float absolute top-10 left-5 h-32 w-32 rounded-full bg-green-200/20 blur-2xl"></div>
                <div class="animate-float-delayed absolute right-5 bottom-10 h-48 w-48 rounded-full bg-orange-200/20 blur-2xl"></div>
            </div>

            <div class="relative w-full max-w-2xl">
                <!-- Logo for mobile -->
                <div class="mb-12 text-center lg:hidden">
                    <div
                        class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-2xl bg-gradient-to-br from-green-500 to-green-600 shadow-2xl"
                    >
                        <svg class="h-12 w-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"
                            />
                        </svg>
                    </div>
                    <h1 class="text-3xl font-extrabold text-gray-900">ExcelTax Safe</h1>
                </div>

                <!-- Login Card -->
                <div class="animate-fade-in-up rounded-3xl bg-white p-12 shadow-2xl lg:p-16">
                    <!-- Header -->
                    <div class="mb-10">
                        <div class="mb-4 flex items-center justify-between">
                            <div>
                                <div
                                    v-if="props.entrepriseNom"
                                    class="mb-3 inline-flex max-w-full items-center gap-2 rounded-full bg-green-50 px-4 py-1.5 text-sm font-semibold text-green-700"
                                >
                                    <svg class="h-4 w-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"
                                        />
                                    </svg>
                                    <span class="truncate" :title="props.entrepriseNom">{{ props.entrepriseNom }}</span>
                                </div>
                                <h2 class="mb-3 text-4xl font-extrabold text-gray-900 lg:text-5xl">Bon retour !</h2>
                                <p class="text-lg text-gray-600">Connectez-vous à votre compte pour continuer</p>
                            </div>
                            <!-- Indicateur de mode réseau -->
                            <button
                                @click="openDbConfigModal"
                                type="button"
                                class="group flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-all hover:scale-105"
                                :class="
                                    props.isOnline
                                        ? 'bg-green-100 text-green-700 hover:bg-green-200'
                                        : 'bg-orange-100 text-orange-700 hover:bg-orange-200'
                                "
                            >
                                <span class="relative flex h-2 w-2">
                                    <span
                                        v-if="props.isOnline"
                                        class="absolute inline-flex h-full w-full animate-ping rounded-full opacity-75"
                                        :class="props.isOnline ? 'bg-green-400' : 'bg-orange-400'"
                                    ></span>
                                    <span
                                        class="relative inline-flex h-2 w-2 rounded-full"
                                        :class="props.isOnline ? 'bg-green-500' : 'bg-orange-500'"
                                    ></span>
                                </span>
                                <span>{{ props.isOnline ? 'En ligne' : 'Hors ligne' }}</span>
                                <svg class="h-4 w-4 transition-transform group-hover:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"
                                    />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Alerte erreur DB -->
                    <div v-if="props.dbError" class="mb-8 rounded-xl border-2 border-red-200 bg-red-50 p-5">
                        <div class="flex items-start gap-3">
                            <svg class="mt-0.5 h-6 w-6 flex-shrink-0 text-red-600" fill="currentColor" viewBox="0 0 20 20">
                                <path
                                    fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                            <div class="flex-1">
                                <p class="mb-2 text-base font-semibold text-red-800">{{ props.dbError }}</p>
                                <button
                                    @click="openDbConfigModal"
                                    type="button"
                                    class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white transition-all hover:scale-105 hover:bg-red-700"
                                >
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"
                                        />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    Configurer la base de données
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Status Message -->
                    <div v-if="props.status" class="mb-8 rounded-xl border-2 border-green-200 bg-green-50 p-5 text-center">
                        <p class="text-base font-semibold text-green-800">{{ props.status }}</p>
                    </div>

                    <!-- Form -->
                    <form @submit.prevent="submit" class="space-y-8">
                        <!-- Email -->
                        <div>
                            <label for="email" class="mb-3 block text-base font-bold text-gray-900"> Adresse email </label>
                            <div class="relative">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-5">
                                    <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"
                                        />
                                    </svg>
                                </div>
                                <input
                                    id="email"
                                    type="email"
                                    required
                                    autofocus
                                    v-model="form.email"
                                    autocomplete="email"
                                    placeholder="votre.email@exemple.com"
                                    class="block w-full rounded-2xl border-2 border-gray-200 bg-gray-50 py-5 pr-5 pl-14 text-base text-gray-900 placeholder-gray-400 transition-all focus:border-green-500 focus:bg-white focus:ring-4 focus:ring-green-500/20 focus:outline-none"
                                    :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500/20': form.errors.email }"
                                />
                            </div>
                            <p v-if="form.errors.email" class="mt-3 flex items-center gap-2 text-base text-red-600">
                                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path
                                        fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd"
                                    />
                                </svg>
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <!-- Password -->
                        <div>
                            <div class="mb-3 flex items-center justify-between">
                                <label for="password" class="block text-base font-bold text-gray-900"> Mot de passe </label>
                                <!-- <Link v-if="props.canResetPassword" :href="route('password.request')" class="text-base font-semibold text-green-600 transition-colors hover:text-green-700">
                                    Mot de passe oublié ?
                                </Link> -->
                            </div>
                            <div class="relative">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-5">
                                    <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                                        />
                                    </svg>
                                </div>
                                <input
                                    id="password"
                                    type="password"
                                    required
                                    v-model="form.password"
                                    autocomplete="current-password"
                                    placeholder="••••••••"
                                    class="block w-full rounded-2xl border-2 border-gray-200 bg-gray-50 py-5 pr-5 pl-14 text-base text-gray-900 placeholder-gray-400 transition-all focus:border-green-500 focus:bg-white focus:ring-4 focus:ring-green-500/20 focus:outline-none"
                                    :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500/20': form.errors.password }"
                                />
                            </div>
                            <p v-if="form.errors.password" class="mt-3 flex items-center gap-2 text-base text-red-600">
                                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path
                                        fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd"
                                    />
                                </svg>
                                {{ form.errors.password }}
                            </p>
                        </div>

                        <!-- Remember Me -->
                        <div class="flex items-center">
                            <input
                                id="remember"
                                type="checkbox"
                                v-model="form.remember"
                                class="h-6 w-6 rounded-lg border-gray-300 text-green-600 transition-all focus:ring-2 focus:ring-green-500 focus:ring-offset-2"
                            />
                            <label for="remember" class="ml-4 text-base font-semibold text-gray-700"> Se souvenir de moi </label>
                        </div>

                        <!-- Submit Button -->
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="group relative w-full overflow-hidden rounded-2xl bg-gradient-to-r from-green-600 via-green-700 to-green-800 py-6 text-lg font-extrabold text-white shadow-2xl transition-all hover:scale-105 hover:shadow-2xl hover:shadow-green-500/50 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:scale-100"
                        >
                            <span v-if="!form.processing" class="flex items-center justify-center gap-3">
                                <svg
                                    class="h-6 w-6 transition-transform group-hover:translate-x-1"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"
                                    />
                                </svg>
                                SE CONNECTER
                                <svg
                                    class="h-6 w-6 transition-transform group-hover:translate-x-1"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </span>
                            <span v-else class="flex items-center justify-center gap-3">
                                <svg class="h-6 w-6 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                    />
                                </svg>
                                Connexion en cours...
                            </span>
                            <div
                                class="absolute inset-0 -z-10 bg-gradient-to-r from-green-700 via-green-800 to-green-900 opacity-0 transition-opacity group-hover:opacity-100"
                            ></div>
                        </button>
                    </form>

                    <!-- Divider -->
                    <div class="my-10 flex items-center">
                        <div class="flex-1 border-t-2 border-gray-200"></div>
                        <!-- <span class="px-6 text-base font-medium text-gray-500">OU</span> -->
                        <div class="flex-1 border-t-2 border-gray-200"></div>
                    </div>

                    <!-- Register Link -->
                    <!-- <div class="text-center">
                        <p class="text-base text-gray-600">
                            Vous n'avez pas encore de compte ?
                            <Link :href="route('register')" class="font-bold text-green-600 transition-colors hover:text-green-700 hover:underline">
                                Créer un compte
                            </Link>
                        </p>
                    </div> -->
                </div>

                <!-- Back to Home -->
                <div class="mt-8 text-center">
                    <Link
                        :href="route('home')"
                        class="group inline-flex items-center gap-2 text-base font-semibold text-gray-600 transition-colors hover:text-green-600"
                    >
                        <svg class="h-5 w-5 transition-transform group-hover:-translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        Retour à l'accueil
                    </Link>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de configuration de la base de données -->
    <div
        v-if="showDbConfigModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
        @click.self="closeDbConfigModal"
    >
        <div class="relative max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white p-8 shadow-2xl">
            <!-- Header -->
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h3 class="text-2xl font-extrabold text-gray-900">Configuration de la base de données</h3>
                    <p class="mt-1 text-sm text-gray-600">Configurez votre connexion pour continuer</p>
                </div>
                <button
                    @click="closeDbConfigModal"
                    type="button"
                    class="rounded-lg p-2 text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-600"
                >
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Type de base de données -->
            <div class="mb-6">
                <label class="mb-3 block text-base font-bold text-gray-900">Mode de connexion</label>
                <div class="grid grid-cols-2 gap-4">
                    <button
                        @click="dbConfigForm.type = 'sqlite'"
                        type="button"
                        class="rounded-xl border-2 p-4 text-left transition-all"
                        :class="dbConfigForm.type === 'sqlite' ? 'border-green-500 bg-green-50' : 'border-gray-200 hover:border-gray-300'"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-lg"
                                :class="dbConfigForm.type === 'sqlite' ? 'bg-green-500' : 'bg-gray-200'"
                            >
                                <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                    />
                                </svg>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900">Hors ligne (SQLite)</p>
                                <p class="text-xs text-gray-600">Base de données locale</p>
                            </div>
                        </div>
                    </button>
                    <button
                        @click="dbConfigForm.type = 'mysql'"
                        type="button"
                        class="rounded-xl border-2 p-4 text-left transition-all"
                        :class="dbConfigForm.type === 'mysql' ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:border-gray-300'"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-lg"
                                :class="dbConfigForm.type === 'mysql' ? 'bg-blue-500' : 'bg-gray-200'"
                            >
                                <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"
                                    />
                                </svg>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900">En ligne (MySQL)</p>
                                <p class="text-xs text-gray-600">Serveur distant</p>
                            </div>
                        </div>
                    </button>
                </div>
            </div>

            <!-- Configuration MySQL -->
            <div v-if="isMysqlConfig" class="mb-6 space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-gray-700">Hôte</label>
                        <input
                            v-model="dbConfigForm.host"
                            type="text"
                            placeholder="127.0.0.1"
                            class="w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-3 text-sm transition-all focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-gray-700">Port</label>
                        <input
                            v-model.number="dbConfigForm.port"
                            type="number"
                            placeholder="3306"
                            class="w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-3 text-sm transition-all focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        />
                    </div>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-gray-700">Base de données</label>
                    <input
                        v-model="dbConfigForm.database"
                        type="text"
                        placeholder="nom_de_la_base"
                        class="w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-3 text-sm transition-all focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-gray-700">Utilisateur</label>
                        <input
                            v-model="dbConfigForm.username"
                            type="text"
                            placeholder="root"
                            class="w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-3 text-sm transition-all focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-gray-700">Mot de passe</label>
                        <div class="relative">
                            <input
                                v-if="!showPassword"
                                ref="passwordInputRef"
                                :key="`password-${passwordInputKey}-${passwordInputValue}`"
                                v-model="passwordInputValue"
                                type="password"
                                placeholder="••••••••"
                                @input="handlePasswordInput"
                                class="w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-3 pr-12 text-sm transition-all focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                            />
                            <input
                                v-else
                                ref="passwordInputRef"
                                :key="`text-${passwordInputKey}-${passwordInputValue}`"
                                v-model="passwordInputValue"
                                type="text"
                                placeholder="Saisissez un nouveau mot de passe"
                                @input="handlePasswordInput"
                                class="w-full rounded-xl border-2 border-gray-200 bg-gray-50 px-4 py-3 pr-12 text-sm transition-all focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Message de test -->
            <div
                v-if="testMessage"
                class="mb-4 rounded-xl p-4"
                :class="testMessageType === 'success' ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800'"
            >
                <p class="text-sm font-semibold">{{ testMessage }}</p>
            </div>

            <!-- Actions -->
            <div class="flex items-center justify-end gap-3">
                <button
                    @click="closeDbConfigModal"
                    type="button"
                    class="rounded-xl border-2 border-gray-300 bg-white px-6 py-3 text-sm font-semibold text-gray-700 transition-all hover:bg-gray-50"
                >
                    Annuler
                </button>
                <button
                    v-if="isMysqlConfig"
                    @click="testConnection"
                    type="button"
                    :disabled="testingConnection"
                    class="rounded-xl border-2 border-blue-500 bg-blue-500 px-6 py-3 text-sm font-semibold text-white transition-all hover:bg-blue-600 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <span v-if="!testingConnection">Tester la connexion</span>
                    <span v-else class="flex items-center gap-2">
                        <svg class="h-4 w-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                            />
                        </svg>
                        Test en cours...
                    </span>
                </button>
                <button
                    @click="saveConfig"
                    type="button"
                    :disabled="savingConfig"
                    class="rounded-xl bg-gradient-to-r from-green-600 to-green-700 px-6 py-3 text-sm font-semibold text-white shadow-lg transition-all hover:scale-105 hover:from-green-700 hover:to-green-800 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <span v-if="!savingConfig">Sauvegarder</span>
                    <span v-else class="flex items-center gap-2">
                        <svg class="h-4 w-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                            />
                        </svg>
                        Sauvegarde...
                    </span>
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de confirmation de sauvegarde (si test de connexion échoué) -->
    <div
        v-if="showConfirmSaveModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
        @click.self="showConfirmSaveModal = false"
    >
        <div class="relative w-full max-w-lg rounded-3xl bg-white p-8 shadow-2xl">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-yellow-100">
                    <svg class="h-6 w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                        />
                    </svg>
                </div>
                <div class="flex-1">
                    <h3 class="mb-2 text-lg font-extrabold text-gray-900">Confirmer la sauvegarde</h3>
                    <p class="mb-3 text-sm text-gray-600">Le test de connexion a échoué :</p>
                    <p class="mb-4 text-sm font-semibold text-red-600">
                        {{ connectionTestError }}
                    </p>
                    <p class="text-sm text-gray-600">
                        Voulez-vous quand même sauvegarder cette configuration ? La connexion ne fonctionnera pas jusqu'à ce que vous corrigiez les
                        paramètres.
                    </p>
                </div>
            </div>
            <div class="mt-6 flex items-center justify-end gap-3">
                <button
                    @click="showConfirmSaveModal = false"
                    type="button"
                    class="rounded-xl border-2 border-gray-300 bg-white px-6 py-3 text-sm font-semibold text-gray-700 transition-all hover:bg-gray-50"
                >
                    Annuler
                </button>
                <button
                    @click="confirmSaveConfig"
                    type="button"
                    :disabled="savingConfig"
                    class="rounded-xl bg-yellow-600 px-6 py-3 text-sm font-semibold text-white shadow-lg transition-all hover:scale-105 hover:bg-yellow-700 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{ savingConfig ? 'Sauvegarde...' : 'Sauvegarder quand même' }}
                </button>
            </div>
        </div>
    </div>
</template>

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

.animate-bounce-slow {
    animation: bounce-slow 2s ease-in-out infinite;
}

.animate-fade-in-up {
    animation: fade-in-up 0.8s ease-out forwards;
}

html {
    scroll-behavior: smooth;
}

/* Custom checkbox styling */
input[type='checkbox']:checked {
    background-image: url("data:image/svg+xml,%3csvg viewBox='0 0 16 16' fill='white' xmlns='http://www.w3.org/2000/svg'%3e%3cpath d='M12.207 4.793a1 1 0 010 1.414l-5 5a1 1 0 01-1.414 0l-2-2a1 1 0 011.414-1.414L6.5 9.086l4.293-4.293a1 1 0 011.414 0z'/%3e%3c/svg%3e");
}
</style>
