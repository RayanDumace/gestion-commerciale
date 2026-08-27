// Configuration du mode d'authentification
// Changez cette valeur pour basculer entre développement et production

export const AUTH_CONFIG = {
    // MODE DÉVELOPPEMENT : true = authentification désactivée, false = authentification activée
    DEV_MODE: true,

    // Messages d'information
    DEV_MESSAGE: 'Mode développement : Authentification désactivée',
    PROD_MESSAGE: 'Mode production : Authentification requise',

    // Configuration des timeouts
    AUTH_TIMEOUT: 5000,

    // URLs de redirection
    LOGIN_URL: '/login',
    LOGOUT_URL: '/logout',

    // Headers de sécurité
    SECURITY_HEADERS: {
        'X-CSRF-TOKEN': true,
        'X-Requested-With': 'XMLHttpRequest',
        withCredentials: true,
    },
};

// Fonction utilitaire pour vérifier le mode
export const isDevMode = () => AUTH_CONFIG.DEV_MODE;
export const isProdMode = () => !AUTH_CONFIG.DEV_MODE;

// Fonction pour obtenir le message approprié
export const getAuthMessage = () => {
    return isDevMode() ? AUTH_CONFIG.DEV_MESSAGE : AUTH_CONFIG.PROD_MESSAGE;
};

// Fonction pour basculer le mode (utile pour les tests)
export const toggleAuthMode = () => {
    AUTH_CONFIG.DEV_MODE = !AUTH_CONFIG.DEV_MODE;
    return AUTH_CONFIG.DEV_MODE;
};

export default AUTH_CONFIG;