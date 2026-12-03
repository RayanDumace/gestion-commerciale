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

const friendlyError = (text: string): string => {
    if (!text) {
        return '';
    }

    const normalized = text.toLowerCase();

    if (normalized.includes('access denied')) {
        return 'Accès refusé. Vérifiez l’identifiant et le mot de passe, puis réessayez.';
    }

    if (normalized.includes('unknown database')) {
        return 'Cet espace est introuvable. Vérifiez le nom de l’espace.';
    }

    if (normalized.includes('connection refused') || normalized.includes('timed out') || normalized.includes('getaddrinfo')) {
        return 'Serveur injoignable. Vérifiez l’adresse du serveur puis réessayez.';
    }

    if (normalized.includes('unauthenticated')) {
        return 'Votre session a expiré. Rechargez la page puis réessayez.';
    }

    if (normalized.includes('sqlstate') || normalized.includes('pdo')) {
        return 'La connexion n’a pas pu être établie. Vérifiez vos informations de connexion.';
    }

    return text;
};

const friendlyTestMessage = computed(() => friendlyError(testMessage.value));

const showPassword = ref(false);
const showLoginPassword = ref(false); // Afficher/masquer le mot de passe du formulaire de connexion
const showConfirmSaveModal = ref(false);
const pendingSaveData = ref<any>(null);
const connectionTestError = ref<string>('');
const friendlyConnectionTestError = computed(() => friendlyError(connectionTestError.value));
const isPasswordMasked = ref(false);
const actualPassword = ref(''); // Stocker le vrai mot de passe saisi par l'utilisateur
const savedPasswordDecrypted = ref(''); // Stocker le mot de passe déchiffré du serveur
const passwordLoaded = ref(false); // Indique si le mot de passe a été chargé depuis le serveur
const passwordInputValue = ref(''); // Valeur affichée dans l'input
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

    // On va AFFICHER un mot de passe enregistré : charger la valeur déchiffrée
    if (!showPassword.value && isMasked) {
        if (!passwordLoaded.value) {
            await loadDecryptedPassword();
        }

        if (passwordLoaded.value && savedPasswordDecrypted.value) {
            passwordInputValue.value = savedPasswordDecrypted.value;
            dbConfigForm.password = savedPasswordDecrypted.value;
            isPasswordMasked.value = false;
        }
    }

    // Bascule l'état d'affichage
    showPassword.value = !showPassword.value;

    // Conserver le focus et placer le curseur en fin de valeur
    await nextTick();

    if (passwordInputRef.value) {
        passwordInputRef.value.focus();
        const length = passwordInputRef.value.value.length;
        passwordInputRef.value.setSelectionRange(length, length);
    }
};

// Sélectionner le contenu lors du focus pour remplacer facilement un mot de passe enregistré
const handlePasswordFocus = (event: FocusEvent) => {
    const target = event.target as HTMLInputElement;

    if (target.value === '••••••••') {
        target.select();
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
        }
    } catch (error) {
        console.error('Erreur lors du chargement de la configuration:', error);
    }
};

const openOnlineConfig = async () => {
    showDbConfigModal.value = true;
    await loadCurrentConfig();
    dbConfigForm.type = 'mysql';
};

const switchingMode = ref(false);
const modeFeedback = ref('');
const modeFeedbackType = ref<'success' | 'error'>('success');
const showNoOnlineConfigModal = ref(false);
const showInstancePickerModal = ref(false);
const savedOnlineInstance = ref<DatabaseConfig | null>(null);

const hasSavedOnlineConfig = (config?: Partial<DatabaseConfig> | null) => {
    return !!(config?.host && config?.database && config?.username);
};

const fetchSavedOnlineInstance = async (): Promise<DatabaseConfig | null> => {
    try {
        const response = await axiosInstance.get('/api/public/database-config');
        const config = response.data?.config;
        if (response.data?.success && hasSavedOnlineConfig(config)) {
            return {
                type: 'mysql',
                host: config.host ?? null,
                port: config.port ?? null,
                database: config.database ?? null,
                username: config.username ?? null,
                password: config.password ?? '',
                charset: config.charset ?? 'utf8mb4',
                collation: config.collation ?? 'utf8mb4_unicode_ci',
            };
        }
    } catch (error) {
        console.error('Erreur lors du chargement de l’instance enregistrée:', error);
    }

    return null;
};

const switchToOnline = async () => {
    switchingMode.value = true;
    modeFeedback.value = '';

    try {
        await axiosInstance.post('/api/public/database-config/switch-to-online');
        modeFeedback.value = 'Mode en ligne activé. Rechargement…';
        modeFeedbackType.value = 'success';
        setTimeout(() => window.location.reload(), 900);
    } catch (error: any) {
        if (error.response?.data?.code === 'no_online_config') {
            showNoOnlineConfigModal.value = true;
        } else {
            modeFeedback.value = friendlyError(error.response?.data?.message || 'Impossible de passer en ligne.');
            modeFeedbackType.value = 'error';
        }
    } finally {
        switchingMode.value = false;
    }
};

const handlePasserEnLigne = async () => {
    switchingMode.value = true;
    modeFeedback.value = '';

    try {
        const instance = await fetchSavedOnlineInstance();
        if (instance) {
            savedOnlineInstance.value = instance;
            showInstancePickerModal.value = true;
        } else {
            showNoOnlineConfigModal.value = true;
        }
    } finally {
        switchingMode.value = false;
    }
};

const useSavedInstance = async () => {
    showInstancePickerModal.value = false;
    await switchToOnline();
};

const configureNewInstance = () => {
    showInstancePickerModal.value = false;
    openOnlineConfig();
};

const switchToOffline = async () => {
    switchingMode.value = true;
    modeFeedback.value = '';

    try {
        await axiosInstance.post('/api/public/database-config/switch-to-offline');
        modeFeedback.value = 'Mode local activé. Rechargement…';
        modeFeedbackType.value = 'success';
        setTimeout(() => window.location.reload(), 900);
    } catch (error: any) {
        modeFeedback.value = error.response?.data?.message || 'Impossible de passer hors ligne.';
        modeFeedbackType.value = 'error';
    } finally {
        switchingMode.value = false;
    }
};

const configureOnlineFromPrompt = () => {
    showNoOnlineConfigModal.value = false;
    openOnlineConfig();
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
            activate: dbConfigForm.type === 'mysql' && !forceSave,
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

const saveButtonLabel = computed(() => {
    if (dbConfigForm.type === 'mysql' && !props.isOnline) {
        return 'Passer en ligne';
    }

    if (dbConfigForm.type === 'sqlite' && props.isOnline) {
        return 'Passer hors ligne';
    }

    return 'Sauvegarder';
});
</script>

<template>
    <Head title="Connexion — ExcelTax Safe" />

    <div class="relative min-h-screen overflow-hidden bg-slate-100">
        <!-- Ambiance de fond -->
        <div class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="auth-aurora absolute -top-40 -left-32 h-[34rem] w-[34rem] bg-emerald-300/40"></div>
            <div class="auth-aurora absolute top-1/3 -right-40 h-[30rem] w-[30rem] bg-teal-300/30" style="animation-delay: -5s"></div>
            <div class="auth-aurora absolute -bottom-40 left-1/3 h-[28rem] w-[28rem] bg-cyan-200/40" style="animation-delay: -9s"></div>
        </div>

        <div class="relative flex min-h-screen">
            <!-- Panneau de présentation -->
            <aside class="relative hidden w-1/2 flex-col justify-between overflow-hidden bg-emerald-950 p-10 lg:flex xl:p-14">
                <div class="absolute inset-0 bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-950"></div>

                <!-- Halos animés -->
                <div class="auth-aurora absolute -top-24 -left-20 h-96 w-96 bg-emerald-400/30"></div>
                <div class="auth-aurora absolute top-1/2 -right-28 h-[26rem] w-[26rem] bg-teal-400/25" style="animation-delay: -6s"></div>
                <div class="auth-aurora absolute -bottom-32 left-10 h-80 w-80 bg-cyan-400/20" style="animation-delay: -11s"></div>
                <div class="auth-grid absolute inset-0"></div>

                <!-- Marque -->
                <div class="auth-fade relative flex items-center gap-3" style="animation-delay: 40ms">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/10 ring-1 ring-white/20 backdrop-blur">
                        <svg class="h-6 w-6 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"
                            />
                        </svg>
                    </div>
                    <div>
                        <p class="text-base font-semibold tracking-tight text-white">ExcelTax Safe</p>
                        <p class="text-xs text-emerald-200/70">Gestion d'entreprise</p>
                    </div>
                </div>

                <!-- Message -->
                <div class="relative mt-12 max-w-xl">
                    <span
                        class="auth-fade inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-emerald-100 ring-1 ring-white/15 backdrop-blur"
                        style="animation-delay: 120ms"
                    >
                        <span class="relative flex h-1.5 w-1.5">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-300 opacity-75"></span>
                            <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                        </span>
                        Plateforme sécurisée
                    </span>

                    <h1
                        class="auth-fade mt-6 text-4xl leading-[1.1] font-semibold tracking-tight text-white xl:text-5xl"
                        style="animation-delay: 180ms"
                    >
                        Pilotez votre activité avec
                        <span class="bg-gradient-to-r from-emerald-300 via-teal-200 to-cyan-200 bg-clip-text text-transparent">sérénité</span>.
                    </h1>

                    <p class="auth-fade mt-5 max-w-md text-sm leading-relaxed text-emerald-100/70 sm:text-base" style="animation-delay: 240ms">
                        Retrouvez vos données, vos équipes et vos indicateurs dans un espace unique, clair et toujours disponible.
                    </p>

                    <div class="mt-9 grid grid-cols-3 gap-3">
                        <div
                            class="auth-fade rounded-2xl border border-white/10 bg-white/5 p-4 backdrop-blur-md transition-colors duration-300 hover:border-white/20 hover:bg-white/10"
                            style="animation-delay: 300ms"
                        >
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-400/15 text-emerald-300">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                                    />
                                </svg>
                            </div>
                            <p class="mt-3 text-xs font-semibold text-white">Sécurisé</p>
                            <p class="mt-0.5 text-[11px] leading-snug text-emerald-100/60">Accès protégé</p>
                        </div>

                        <div
                            class="auth-fade rounded-2xl border border-white/10 bg-white/5 p-4 backdrop-blur-md transition-colors duration-300 hover:border-white/20 hover:bg-white/10"
                            style="animation-delay: 360ms"
                        >
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-400/15 text-teal-300">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                            </div>
                            <p class="mt-3 text-xs font-semibold text-white">Rapide</p>
                            <p class="mt-0.5 text-[11px] leading-snug text-emerald-100/60">Accès instantané</p>
                        </div>

                        <div
                            class="auth-fade rounded-2xl border border-white/10 bg-white/5 p-4 backdrop-blur-md transition-colors duration-300 hover:border-white/20 hover:bg-white/10"
                            style="animation-delay: 420ms"
                        >
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-cyan-400/15 text-cyan-300">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                    />
                                </svg>
                            </div>
                            <p class="mt-3 text-xs font-semibold text-white">À jour</p>
                            <p class="mt-0.5 text-[11px] leading-snug text-emerald-100/60">Données alignées</p>
                        </div>
                    </div>
                </div>

                <!-- Aperçu animé -->
                <div class="auth-preview auth-fade relative mt-12" style="animation-delay: 500ms">
                    <div class="auth-float overflow-hidden rounded-2xl border border-white/10 bg-white/10 p-4 backdrop-blur-xl">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[11px] font-medium tracking-wide text-emerald-100/60 uppercase">Activité du jour</p>
                                <p class="mt-1 text-lg font-semibold text-white">Vue d'ensemble</p>
                            </div>
                            <span
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[11px] font-medium text-emerald-200 ring-1 ring-emerald-400/30"
                            >
                                <span class="relative flex h-1.5 w-1.5">
                                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-300 opacity-75"></span>
                                    <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                                </span>
                                En direct
                            </span>
                        </div>

                        <div class="mt-5 flex h-24 items-end gap-2">
                            <span
                                class="auth-bar w-full rounded-t-md bg-gradient-to-t from-emerald-500/40 to-emerald-300/90"
                                style="height: 38%; animation-delay: 0ms"
                            ></span>
                            <span
                                class="auth-bar w-full rounded-t-md bg-gradient-to-t from-emerald-500/40 to-emerald-300/90"
                                style="height: 62%; animation-delay: 140ms"
                            ></span>
                            <span
                                class="auth-bar w-full rounded-t-md bg-gradient-to-t from-emerald-500/40 to-emerald-300/90"
                                style="height: 48%; animation-delay: 280ms"
                            ></span>
                            <span
                                class="auth-bar w-full rounded-t-md bg-gradient-to-t from-emerald-500/40 to-emerald-300/90"
                                style="height: 82%; animation-delay: 420ms"
                            ></span>
                            <span
                                class="auth-bar w-full rounded-t-md bg-gradient-to-t from-teal-400/40 to-teal-200/90"
                                style="height: 58%; animation-delay: 560ms"
                            ></span>
                            <span
                                class="auth-bar w-full rounded-t-md bg-gradient-to-t from-teal-400/40 to-teal-200/90"
                                style="height: 92%; animation-delay: 700ms"
                            ></span>
                            <span
                                class="auth-bar w-full rounded-t-md bg-gradient-to-t from-teal-400/40 to-teal-200/90"
                                style="height: 70%; animation-delay: 840ms"
                            ></span>
                        </div>

                        <div class="mt-3 flex justify-between text-[10px] font-medium text-emerald-100/40">
                            <span>Lun</span>
                            <span>Mar</span>
                            <span>Mer</span>
                            <span>Jeu</span>
                            <span>Ven</span>
                            <span>Sam</span>
                            <span>Dim</span>
                        </div>
                    </div>
                </div>

                <p class="relative mt-8 text-xs text-emerald-100/40">© {{ new Date().getFullYear() }} ExcelTax Safe</p>
            </aside>

            <!-- Zone de connexion -->
            <main class="relative flex w-full items-center justify-center px-4 py-10 sm:px-8 lg:w-1/2 lg:py-12">
                <div class="relative w-full max-w-md">
                    <!-- Logo mobile -->
                    <div class="auth-fade mb-8 flex flex-col items-center gap-3 text-center lg:hidden" style="animation-delay: 40ms">
                        <div
                            class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 shadow-lg shadow-emerald-600/30"
                        >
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
                            <p class="text-lg font-semibold tracking-tight text-slate-900">ExcelTax Safe</p>
                            <p class="text-sm text-slate-500">Votre solution de gestion</p>
                        </div>
                    </div>

                    <!-- Carte de connexion -->
                    <div
                        class="auth-rise relative overflow-hidden rounded-[2rem] border border-white/80 bg-white/85 p-6 shadow-2xl shadow-emerald-900/10 backdrop-blur-xl sm:p-9"
                    >
                        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 via-teal-400 to-cyan-400"></div>

                        <!-- En-tête -->
                        <div class="auth-fade flex items-start justify-between gap-4" style="animation-delay: 80ms">
                            <div class="min-w-0">
                                <div
                                    v-if="props.entrepriseNom"
                                    class="mb-3 inline-flex max-w-full items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-100"
                                >
                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"
                                        />
                                    </svg>
                                    <span class="truncate" :title="props.entrepriseNom">{{ props.entrepriseNom }}</span>
                                </div>
                                <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Bon retour !</h2>
                                <p class="mt-2 text-sm text-slate-500">Connectez-vous pour accéder à votre espace.</p>
                            </div>

                            <div class="flex shrink-0 flex-col items-end gap-1.5">
                                <button
                                    type="button"
                                    @click="openDbConfigModal"
                                    class="group flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold ring-1 transition-all duration-300 hover:-translate-y-0.5"
                                    :class="
                                        props.isOnline
                                            ? 'bg-emerald-50 text-emerald-700 ring-emerald-100 hover:bg-emerald-100'
                                            : 'bg-amber-50 text-amber-700 ring-amber-100 hover:bg-amber-100'
                                    "
                                    title="Voir les paramètres de connexion"
                                >
                                    <span class="relative flex h-2 w-2">
                                        <span
                                            class="absolute inline-flex h-full w-full animate-ping rounded-full opacity-75"
                                            :class="props.isOnline ? 'bg-emerald-400' : 'bg-amber-400'"
                                        ></span>
                                        <span
                                            class="relative inline-flex h-2 w-2 rounded-full"
                                            :class="props.isOnline ? 'bg-emerald-500' : 'bg-amber-500'"
                                        ></span>
                                    </span>
                                    <span>{{ props.isOnline ? 'En ligne' : 'Hors ligne' }}</span>
                                    <svg
                                        class="h-3.5 w-3.5 transition-transform duration-500 group-hover:rotate-90"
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
                                </button>

                                <button
                                    type="button"
                                    @click="props.isOnline ? switchToOffline() : handlePasserEnLigne()"
                                    :disabled="switchingMode"
                                    class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600 transition-colors hover:text-emerald-700 hover:underline disabled:cursor-wait disabled:opacity-60"
                                >
                                    <svg v-if="switchingMode" class="h-3 w-3 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path
                                            class="opacity-75"
                                            fill="currentColor"
                                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                        ></path>
                                    </svg>
                                    <svg v-else class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                    {{ switchingMode ? 'Bascule en cours…' : props.isOnline ? 'Passer hors ligne' : 'Passer en ligne' }}
                                </button>

                                <p
                                    v-if="modeFeedback"
                                    class="max-w-[11rem] text-right text-[10px] leading-tight"
                                    :class="modeFeedbackType === 'error' ? 'text-rose-600' : 'text-emerald-600'"
                                >
                                    {{ modeFeedback }}
                                </p>
                            </div>
                        </div>

                        <!-- Alerte connexion -->
                        <div
                            v-if="props.dbError"
                            class="auth-fade mt-6 rounded-2xl border border-rose-100 bg-rose-50/80 p-4"
                            style="animation-delay: 120ms"
                        >
                            <div class="flex items-start gap-3">
                                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-600">
                                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-rose-800">{{ props.dbError }}</p>
                                    <button
                                        type="button"
                                        @click="openDbConfigModal"
                                        class="mt-3 inline-flex items-center gap-2 rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white transition-all duration-300 hover:-translate-y-0.5 hover:bg-rose-700"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"
                                            />
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                            />
                                        </svg>
                                        Configurer la connexion
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Message de statut -->
                        <div
                            v-if="props.status"
                            class="auth-fade mt-6 rounded-2xl border border-emerald-100 bg-emerald-50/80 p-4"
                            style="animation-delay: 120ms"
                        >
                            <p class="text-sm font-medium text-emerald-800">{{ props.status }}</p>
                        </div>

                        <!-- Formulaire -->
                        <form @submit.prevent="submit" class="mt-7 space-y-5">
                            <!-- Email -->
                            <div class="auth-fade group" style="animation-delay: 160ms">
                                <label for="email" class="mb-2 block text-sm font-medium text-slate-700">Adresse email</label>
                                <div class="relative">
                                    <span
                                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400 transition-colors duration-200 group-focus-within:text-emerald-600"
                                    >
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"
                                            />
                                        </svg>
                                    </span>
                                    <input
                                        id="email"
                                        v-model="form.email"
                                        type="email"
                                        required
                                        autofocus
                                        autocomplete="email"
                                        placeholder="votre.email@exemple.com"
                                        class="block w-full rounded-2xl border border-slate-200 bg-slate-50/80 py-3.5 pr-4 pl-11 text-sm text-slate-900 transition-all duration-200 placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10 focus:outline-none"
                                        :class="{ 'border-rose-300 bg-rose-50/40 focus:border-rose-500 focus:ring-rose-500/10': form.errors.email }"
                                    />
                                </div>
                                <p v-if="form.errors.email" class="mt-2 flex items-center gap-1.5 text-xs font-medium text-rose-600">
                                    <svg class="h-4 w-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    {{ form.errors.email }}
                                </p>
                            </div>

                            <!-- Mot de passe -->
                            <div class="auth-fade group" style="animation-delay: 220ms">
                                <div class="mb-2 flex items-center justify-between">
                                    <label for="password" class="block text-sm font-medium text-slate-700">Mot de passe</label>
                                    <!-- <Link v-if="props.canResetPassword" :href="route('password.request')" class="text-xs font-semibold text-emerald-600 transition-colors hover:text-emerald-700">
                                        Mot de passe oublié ?
                                    </Link> -->
                                </div>
                                <div class="relative">
                                    <span
                                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400 transition-colors duration-200 group-focus-within:text-emerald-600"
                                    >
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
                                        id="password"
                                        v-model="form.password"
                                        :type="showLoginPassword ? 'text' : 'password'"
                                        required
                                        autocomplete="current-password"
                                        placeholder="••••••••"
                                        class="block w-full rounded-2xl border border-slate-200 bg-slate-50/80 py-3.5 pr-11 pl-11 text-sm text-slate-900 transition-all duration-200 placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10 focus:outline-none"
                                        :class="{
                                            'border-rose-300 bg-rose-50/40 focus:border-rose-500 focus:ring-rose-500/10': form.errors.password,
                                        }"
                                    />
                                    <button
                                        type="button"
                                        @click="showLoginPassword = !showLoginPassword"
                                        class="absolute inset-y-0 right-0 flex items-center pr-4 text-slate-400 transition-colors hover:text-slate-600 focus:outline-none"
                                        :aria-label="showLoginPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'"
                                    >
                                        <svg v-if="showLoginPassword" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                                <p v-if="form.errors.password" class="mt-2 flex items-center gap-1.5 text-xs font-medium text-rose-600">
                                    <svg class="h-4 w-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            fill-rule="evenodd"
                                            d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                    {{ form.errors.password }}
                                </p>
                            </div>

                            <!-- Se souvenir -->
                            <div class="auth-fade flex items-center justify-between" style="animation-delay: 280ms">
                                <label for="remember" class="group flex cursor-pointer items-center gap-2.5">
                                    <input
                                        id="remember"
                                        v-model="form.remember"
                                        type="checkbox"
                                        class="h-5 w-5 rounded-md border-slate-300 text-emerald-600 transition-all focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                                    />
                                    <span class="text-sm font-medium text-slate-600 transition-colors group-hover:text-slate-900"
                                        >Se souvenir de moi</span
                                    >
                                </label>
                            </div>

                            <!-- Bouton -->
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="auth-submit group relative flex w-full items-center justify-center gap-2 overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-600 py-3.5 text-sm font-semibold tracking-wide text-white shadow-lg shadow-emerald-600/25 transition-all duration-300 hover:shadow-xl hover:shadow-emerald-600/30 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-70 disabled:hover:scale-100"
                            >
                                <span
                                    class="auth-shine pointer-events-none absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/25 to-transparent"
                                ></span>
                                <template v-if="!form.processing">
                                    <span>Se connecter</span>
                                    <svg
                                        class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                    </svg>
                                </template>
                                <template v-else>
                                    <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path
                                            class="opacity-75"
                                            fill="currentColor"
                                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                        ></path>
                                    </svg>
                                    <span>Connexion en cours...</span>
                                </template>
                            </button>
                        </form>
                    </div>

                    <!-- Retour -->
                    <div class="auth-fade mt-6 text-center" style="animation-delay: 380ms">
                        <Link
                            :href="route('home')"
                            class="group inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition-colors hover:text-emerald-600"
                        >
                            <svg
                                class="h-4 w-4 transition-transform duration-300 group-hover:-translate-x-1"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            Retour à l'accueil
                        </Link>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal de configuration de la connexion -->
    <div
        v-if="showDbConfigModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-md"
        role="dialog"
        aria-modal="true"
        aria-labelledby="db-config-title"
        @click.self="closeDbConfigModal"
    >
        <div class="relative flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5">
            <!-- En-tête -->
            <div class="relative overflow-hidden bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-700 px-6 py-6 text-white sm:px-8">
                <div class="pointer-events-none absolute -top-16 -right-10 h-44 w-44 rounded-full border border-white/10 bg-white/5"></div>
                <div class="pointer-events-none absolute -bottom-20 -left-10 h-40 w-40 rounded-full bg-cyan-300/20 blur-2xl"></div>

                <div class="relative flex items-start justify-between gap-4">
                    <div class="flex items-start gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/20 backdrop-blur">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                                />
                            </svg>
                        </div>
                        <div>
                            <h3 id="db-config-title" class="text-xl font-semibold tracking-tight sm:text-2xl">Connexion à votre espace</h3>
                            <p class="mt-1 text-sm text-emerald-50/90">Renseignez vos accès pour continuer</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="closeDbConfigModal"
                        class="rounded-xl bg-white/10 p-2 text-white/80 transition hover:bg-white/20 hover:text-white focus:ring-2 focus:ring-white/40 focus:outline-none"
                        aria-label="Fermer"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Contenu -->
            <div class="flex-1 overflow-y-auto px-6 py-6 sm:px-8">
                <p class="mb-3 text-xs font-semibold tracking-wider text-slate-500 uppercase">Mode de connexion</p>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <button
                        type="button"
                        @click="dbConfigForm.type = 'sqlite'"
                        class="group relative rounded-2xl border-2 p-4 text-left transition-all duration-200"
                        :class="
                            dbConfigForm.type === 'sqlite'
                                ? 'border-emerald-500 bg-emerald-50/70 shadow-sm shadow-emerald-600/10'
                                : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50'
                        "
                    >
                        <div class="flex items-start gap-3">
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl transition-colors"
                                :class="
                                    dbConfigForm.type === 'sqlite'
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
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-slate-900">Mode local</p>
                                <p class="mt-0.5 text-xs text-slate-500">Données sur cet appareil</p>
                            </div>
                            <span
                                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 transition-colors"
                                :class="dbConfigForm.type === 'sqlite' ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-slate-300 bg-white'"
                            >
                                <svg v-if="dbConfigForm.type === 'sqlite'" class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                        </div>
                    </button>

                    <button
                        type="button"
                        @click="dbConfigForm.type = 'mysql'"
                        class="group relative rounded-2xl border-2 p-4 text-left transition-all duration-200"
                        :class="
                            dbConfigForm.type === 'mysql'
                                ? 'border-emerald-500 bg-emerald-50/70 shadow-sm shadow-emerald-600/10'
                                : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50'
                        "
                    >
                        <div class="flex items-start gap-3">
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl transition-colors"
                                :class="
                                    dbConfigForm.type === 'mysql'
                                        ? 'bg-emerald-500 text-white'
                                        : 'bg-slate-100 text-slate-500 group-hover:bg-slate-200'
                                "
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"
                                    />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-slate-900">Mode en ligne</p>
                                <p class="mt-0.5 text-xs text-slate-500">Serveur distant sécurisé</p>
                            </div>
                            <span
                                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 transition-colors"
                                :class="dbConfigForm.type === 'mysql' ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-slate-300 bg-white'"
                            >
                                <svg v-if="dbConfigForm.type === 'mysql'" class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                        </div>
                    </button>
                </div>

                <!-- Paramètres de connexion -->
                <div v-if="isMysqlConfig" class="mt-6 space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            <label for="db-host" class="mb-2 block text-sm font-medium text-slate-700">Adresse du serveur</label>
                            <input
                                id="db-host"
                                v-model="dbConfigForm.host"
                                type="text"
                                placeholder="mon-serveur.exemple.com"
                                autocomplete="off"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 transition placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10 focus:outline-none"
                            />
                        </div>
                        <div>
                            <label for="db-port" class="mb-2 block text-sm font-medium text-slate-700">Port</label>
                            <input
                                id="db-port"
                                v-model.number="dbConfigForm.port"
                                type="number"
                                placeholder="Par défaut"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 transition placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10 focus:outline-none"
                            />
                        </div>
                    </div>

                    <div>
                        <label for="db-database" class="mb-2 block text-sm font-medium text-slate-700">Nom de l’espace</label>
                        <input
                            id="db-database"
                            v-model="dbConfigForm.database"
                            type="text"
                            placeholder="Nom de votre espace"
                            autocomplete="off"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 transition placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10 focus:outline-none"
                        />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="db-username" class="mb-2 block text-sm font-medium text-slate-700">Identifiant</label>
                            <input
                                id="db-username"
                                v-model="dbConfigForm.username"
                                type="text"
                                placeholder="Votre identifiant"
                                autocomplete="username"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 transition placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10 focus:outline-none"
                            />
                        </div>
                        <div>
                            <label for="db-password" class="mb-2 block text-sm font-medium text-slate-700">Mot de passe</label>
                            <div class="relative">
                                <input
                                    id="db-password"
                                    ref="passwordInputRef"
                                    v-model="passwordInputValue"
                                    :type="showPassword ? 'text' : 'password'"
                                    placeholder="Saisissez votre mot de passe"
                                    autocomplete="current-password"
                                    @input="handlePasswordInput"
                                    @focus="handlePasswordFocus"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 pr-11 text-sm text-slate-800 transition placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10 focus:outline-none"
                                />
                                <button
                                    type="button"
                                    @click="togglePasswordVisibility"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 transition hover:text-slate-600 focus:outline-none"
                                    :aria-label="showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'"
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
                            <p v-if="isPasswordMasked" class="mt-1.5 text-xs text-slate-400">Un mot de passe est déjà enregistré.</p>
                        </div>
                    </div>

                    <p class="flex items-start gap-2 rounded-xl bg-slate-50 px-3 py-2.5 text-xs leading-relaxed text-slate-500">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"
                            />
                        </svg>
                        Vos informations de connexion sont protégées et restent sur cet appareil.
                    </p>
                </div>

                <!-- Message de vérification -->
                <div
                    v-if="friendlyTestMessage"
                    class="mt-5 flex items-start gap-3 rounded-2xl border p-4"
                    :class="
                        testMessageType === 'success'
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                            : 'border-rose-200 bg-rose-50 text-rose-800'
                    "
                >
                    <span
                        class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full"
                        :class="testMessageType === 'success' ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600'"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                v-if="testMessageType === 'success'"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2.5"
                                d="M5 13l4 4L19 7"
                            />
                            <path
                                v-else
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2.5"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                            />
                        </svg>
                    </span>
                    <p class="text-sm leading-relaxed font-medium">{{ friendlyTestMessage }}</p>
                </div>
            </div>

            <!-- Actions -->
            <div
                class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/80 px-6 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-8"
            >
                <button
                    type="button"
                    @click="closeDbConfigModal"
                    class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none"
                >
                    Annuler
                </button>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <button
                        v-if="isMysqlConfig"
                        type="button"
                        @click="testConnection"
                        :disabled="testingConnection"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <svg v-if="testingConnection" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path
                                class="opacity-75"
                                fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                            ></path>
                        </svg>
                        <svg v-else class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        {{ testingConnection ? 'Vérification...' : 'Vérifier la connexion' }}
                    </button>
                    <button
                        type="button"
                        @click="saveConfig"
                        :disabled="savingConfig"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-600/20 transition-all hover:from-emerald-500 hover:to-teal-500 focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <svg v-if="savingConfig" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path
                                class="opacity-75"
                                fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                            ></path>
                        </svg>
                        {{ savingConfig ? 'Sauvegarde...' : saveButtonLabel }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal : choisir une instance enregistrée -->
    <div
        v-if="showInstancePickerModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-md"
        role="dialog"
        aria-modal="true"
        aria-labelledby="instance-picker-title"
        @click.self="showInstancePickerModal = false"
    >
        <div class="auth-rise relative w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5">
            <div class="px-6 py-6 sm:p-7">
                <div class="flex items-start gap-4">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M12 5l7 7-7 7" />
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 id="instance-picker-title" class="text-lg font-semibold text-slate-900">Connexion enregistrée</h3>
                        <p class="mt-1 text-sm leading-relaxed text-slate-500">
                            Une connexion en ligne est déjà enregistrée. Vous pouvez l’utiliser ou en configurer une nouvelle.
                        </p>

                        <button
                            type="button"
                            class="mt-4 w-full rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 text-left transition hover:border-emerald-300 hover:bg-emerald-50 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none"
                            @click="useSavedInstance"
                        >
                            <div class="flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-900">Instance enregistrée</p>
                                    <p class="mt-1 truncate text-xs text-slate-600">
                                        {{ savedOnlineInstance?.username }}@{{ savedOnlineInstance?.host }} / {{ savedOnlineInstance?.database }}
                                    </p>
                                </div>
                                <span class="shrink-0 rounded-full bg-emerald-600 px-3 py-1 text-xs font-semibold text-white">Utiliser</span>
                            </div>
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/80 px-6 py-4 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    @click="showInstancePickerModal = false"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none"
                >
                    Annuler
                </button>
                <button
                    type="button"
                    @click="configureNewInstance"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-white px-4 py-2.5 text-sm font-semibold text-emerald-700 shadow-sm transition-colors hover:bg-emerald-50 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none"
                >
                    Configurer une autre connexion
                </button>
            </div>
        </div>
    </div>

    <!-- Modal : aucune instance en ligne configurée -->
    <div
        v-if="showNoOnlineConfigModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-md"
        role="dialog"
        aria-modal="true"
        aria-labelledby="no-online-config-title"
        @click.self="showNoOnlineConfigModal = false"
    >
        <div class="auth-rise relative w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5">
            <div class="px-6 py-6 sm:p-7">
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
                    <div class="min-w-0 flex-1">
                        <h3 id="no-online-config-title" class="text-lg font-semibold text-slate-900">Aucune instance en ligne configurée</h3>
                        <p class="mt-1 text-sm leading-relaxed text-slate-500">
                            Vous n’avez pas encore enregistré de paramètres de connexion. Renseignez-les une seule fois : vous pourrez ensuite passer
                            en ligne ou hors ligne sans les ressaisir.
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/80 px-6 py-4 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    @click="showNoOnlineConfigModal = false"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none"
                >
                    Plus tard
                </button>
                <button
                    type="button"
                    @click="configureOnlineFromPrompt"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-600/20 transition-all hover:from-emerald-500 hover:to-teal-500 focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 focus:outline-none"
                >
                    Configurer la connexion
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de confirmation de sauvegarde (si la vérification a échoué) -->
    <div
        v-if="showConfirmSaveModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-md"
        role="dialog"
        aria-modal="true"
        @click.self="showConfirmSaveModal = false"
    >
        <div class="relative w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5">
            <div class="px-6 py-6 sm:p-7">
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
                    <div class="min-w-0 flex-1">
                        <h3 class="text-lg font-semibold text-slate-900">Confirmer la sauvegarde</h3>
                        <p class="mt-1 text-sm leading-relaxed text-slate-500">
                            La connexion n’a pas pu être vérifiée. Vous pouvez tout de même enregistrer ces paramètres.
                        </p>

                        <div v-if="friendlyConnectionTestError" class="mt-4 rounded-2xl border border-rose-100 bg-rose-50 px-4 py-3">
                            <p class="text-sm leading-relaxed font-medium text-rose-700">{{ friendlyConnectionTestError }}</p>
                        </div>

                        <p class="mt-4 text-sm leading-relaxed text-slate-500">
                            La connexion restera indisponible tant que les paramètres ne seront pas corrigés.
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/80 px-6 py-4 sm:flex-row sm:justify-end">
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
                    :disabled="savingConfig"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-amber-600/20 transition-all hover:from-amber-400 hover:to-orange-400 focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <svg v-if="savingConfig" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path
                            class="opacity-75"
                            fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                        ></path>
                    </svg>
                    {{ savingConfig ? 'Sauvegarde...' : 'Sauvegarder quand même' }}
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes auth-aurora {
    0%,
    100% {
        transform: translate3d(0, 0, 0) scale(1);
    }
    50% {
        transform: translate3d(24px, -28px, 0) scale(1.08);
    }
}

@keyframes auth-rise {
    from {
        opacity: 0;
        transform: translateY(26px) scale(0.985);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@keyframes auth-fade {
    from {
        opacity: 0;
        transform: translateY(12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes auth-float {
    0%,
    100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-10px);
    }
}

@keyframes auth-bar {
    0%,
    100% {
        transform: scaleY(0.55);
    }
    50% {
        transform: scaleY(1);
    }
}

@keyframes auth-shine {
    0% {
        transform: translateX(-120%);
    }
    100% {
        transform: translateX(120%);
    }
}

.auth-aurora {
    border-radius: 9999px;
    filter: blur(70px);
    animation: auth-aurora 16s ease-in-out infinite;
    will-change: transform;
}

.auth-grid {
    background-image:
        linear-gradient(to right, rgba(255, 255, 255, 0.07) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(255, 255, 255, 0.07) 1px, transparent 1px);
    background-size: 48px 48px;
    mask-image: radial-gradient(ellipse at 50% 40%, black 30%, transparent 75%);
    -webkit-mask-image: radial-gradient(ellipse at 50% 40%, black 30%, transparent 75%);
}

.auth-rise {
    animation: auth-rise 0.7s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.auth-fade {
    animation: auth-fade 0.6s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.auth-float {
    animation: auth-float 7s ease-in-out infinite;
}

.auth-bar {
    transform-origin: bottom;
    animation: auth-bar 2.8s ease-in-out infinite;
}

.auth-submit:hover .auth-shine {
    animation: auth-shine 0.9s ease;
}

html {
    scroll-behavior: smooth;
}

/* Custom checkbox styling */
input[type='checkbox']:checked {
    background-image: url("data:image/svg+xml,%3csvg viewBox='0 0 16 16' fill='white' xmlns='http://www.w3.org/2000/svg'%3e%3cpath d='M12.207 4.793a1 1 0 010 1.414l-5 5a1 1 0 01-1.414 0l-2-2a1 1 0 011.414-1.414L6.5 9.086l4.293-4.293a1 1 0 011.414 0z'/%3e%3c/svg%3e");
}

@media (prefers-reduced-motion: reduce) {
    .auth-aurora,
    .auth-rise,
    .auth-fade,
    .auth-float,
    .auth-bar,
    .auth-submit:hover .auth-shine {
        animation: none !important;
    }
}

@media (max-height: 820px) {
    .auth-preview {
        display: none;
    }
}
</style>
