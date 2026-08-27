import { computed, ref } from 'vue';
import { checkAuth, setupAxiosAuth, redirectTo } from '../utils/axios-config';

// État global d'authentification
const isAuthenticated = ref(false);
const authError = ref('');
const isLoading = ref(false);

export const useAuth = () => {
    // Initialiser Axios
    const initAuth = () => {
        setupAxiosAuth();
    };

    // Vérifier l'authentification
    const verifyAuth = async() => {
        try {
            isLoading.value = true;
            authError.value = '';

            const token = document.querySelector('meta[name="csrf-token"]') ? .getAttribute('content');

            if (!token) {
                throw new Error('Token CSRF manquant');
            }

            // Test simple pour vérifier l'authentification
            await checkAuth();

            isAuthenticated.value = true;
            return true;
        } catch (error) {
            isAuthenticated.value = false;
            if (error.response ? .status === 401) {
                authError.value = 'Vous devez être connecté pour accéder à cette page.';
            } else if (error.code === 'ECONNABORTED') {
                authError.value = "Délai d'attente dépassé. Vérifiez votre connexion.";
            } else {
                authError.value = 'Erreur de connexion au serveur.';
            }
            return false;
        } finally {
            isLoading.value = false;
        }
    };

    // Déconnecter l'utilisateur
    const logout = () => {
        isAuthenticated.value = false;
        authError.value = '';
        redirectTo('/login');
    };

    // Computed properties
    const isLoggedIn = computed(() => isAuthenticated.value);
    const hasAuthError = computed(() => !!authError.value);
    const isAuthLoading = computed(() => isLoading.value);

    return {
        // État
        isAuthenticated,
        authError,
        isLoading,

        // Computed
        isLoggedIn,
        hasAuthError,
        isAuthLoading,

        // Méthodes
        initAuth,
        verifyAuth,
        logout,
    };
};