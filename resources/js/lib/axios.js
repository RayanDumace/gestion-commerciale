import axios from 'axios';
import { notifyDataChanged, parseDataChangedHeader, resolveTagsFromRequest } from './dataSync';
import { invalidateRequestCache, readCachedResponse, storeResponse } from './requestCache';

// Cache pour le baseURL (calculé une seule fois)
let cachedBaseURL = null;

// Fonction pour détecter le chemin de base depuis l'URL actuelle (mise en cache)
function getBaseURL() {
    // Retourner le cache si déjà calculé
    if (cachedBaseURL !== null) {
        return cachedBaseURL;
    }

    // Récupérer le chemin actuel (ex: /BOZA/public/accueil ou /accueil en production)
    const pathname = window.location.pathname;

    // Environnement de développement WAMP avec /public/
    if (pathname.includes('/public/')) {
        const publicIndex = pathname.indexOf('/public/');
        cachedBaseURL = pathname.substring(0, publicIndex + '/public'.length);
        return cachedBaseURL;
    }

    // Production O2switch : si l'app est dans un sous-dossier
    // Exemple: /mon-app/accueil -> retourner /mon-app
    // Mais seulement si ce n'est pas juste la racine
    const pathParts = pathname.split('/').filter((p) => p);

    // Si on est à la racine du domaine (production standard)
    // ou si le premier segment est une route Laravel valide
    if (pathParts.length <= 1) {
        cachedBaseURL = ''; // Racine du domaine
        return cachedBaseURL;
    }

    // Si on est dans un sous-dossier (ex: /mon-app/accueil)
    // Vérifier si c'est probablement un sous-dossier de l'app
    // En production, Laravel est généralement à la racine, donc retourner ''
    // Mais on garde cette logique pour les cas spéciaux
    const lastSlash = pathname.lastIndexOf('/');
    if (lastSlash > 0 && pathname.length > 1) {
        // Ne pas prendre le dernier segment si c'est une route
        // Prendre seulement si on détecte un pattern de sous-dossier
        cachedBaseURL = '';
        return cachedBaseURL;
    }

    // Par défaut, retourner le chemin racine (production standard)
    cachedBaseURL = '';
    return cachedBaseURL;
}

// Configuration globale d'axios
const axiosInstance = axios.create({
    baseURL: getBaseURL(),
    withCredentials: true, // Important : envoyer les cookies de session pour la validation CSRF
    headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Content-Type': 'application/json',
    },
});

// Fonction pour récupérer le token CSRF depuis la meta tag (fallback)
function getCSRFToken() {
    const metaTag = document.querySelector('meta[name="csrf-token"]');
    return metaTag ? metaTag.getAttribute('content') : null;
}

// Le cookie XSRF-TOKEN est réécrit par Laravel à chaque réponse (y compris la
// redirection après connexion). C'est la source la plus fiable : la meta tag,
// elle, n'est rendue qu'au chargement complet de la page et devient obsolète
// dès que la session régénère son token (connexion, rafraîchissement, etc.).
function getXSRFTokenFromCookie() {
    if (typeof document === 'undefined') {
        return null;
    }

    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : null;
}

function updateCSRFMeta(token) {
    if (!token) {
        return;
    }

    const metaTag = document.querySelector('meta[name="csrf-token"]');
    if (metaTag) {
        metaTag.setAttribute('content', token);
    }
}

async function fetchCSRFToken(endpoint) {
    const response = await axios.get(endpoint, {
        baseURL: getBaseURL(),
        withCredentials: true, // Important : envoyer les cookies de session
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            Accept: 'application/json',
            // Ne pas inclure X-CSRF-TOKEN car on demande justement un nouveau token
        },
    });

    const token = response.data?.token ?? response.data?.new_token ?? null;
    updateCSRFMeta(token);

    return token;
}

// Fonction pour rafraîchir le token CSRF. Les deux endpoints renvoient
// désormais le token courant de la session sans l'invalider.
async function refreshCSRFToken(originalRequest = null) {
    const isApiRequest = Boolean(originalRequest?.url?.includes('/api/') || originalRequest?.url?.startsWith('api/'));
    const endpoints = isApiRequest ? ['/api/csrf-token', '/csrf-token'] : ['/csrf-token', '/api/csrf-token'];

    for (const endpoint of endpoints) {
        try {
            const token = await fetchCSRFToken(endpoint);
            if (token) {
                return token;
            }
        } catch (error) {
            console.error(`Erreur lors du rafraîchissement du token CSRF (${endpoint}):`, error);
        }
    }

    return null;
}

function reloadAfterSessionExpiry() {
    if (typeof window === 'undefined') {
        return;
    }

    const message = 'Session expirée. La page va être rechargée pour rafraîchir votre session.';

    if (window.$toast?.warning) {
        window.$toast.warning(message, 4000);
    }

    // Laisser le temps au toast d'être lu avant le rechargement.
    window.setTimeout(() => window.location.reload(), 1200);
}

// Intercepteur pour ajouter automatiquement le token CSRF
axiosInstance.interceptors.request.use(
    (config) => {
        // Réponse servie depuis le cache mémoire : aucun aller-retour réseau.
        const cachedResponse = readCachedResponse(config);

        if (cachedResponse) {
            config.__fromCache = true;
            config.adapter = () => Promise.resolve({ ...cachedResponse, config });

            return config;
        }

        const xsrfToken = getXSRFTokenFromCookie();
        const metaToken = getCSRFToken();

        // Priorité au cookie : il reste à jour après une régénération de session
        // (connexion, rafraîchissement), contrairement à la meta tag.
        if (xsrfToken) {
            config.headers['X-XSRF-TOKEN'] = xsrfToken;
        } else if (metaToken) {
            config.headers['X-CSRF-TOKEN'] = metaToken;
        }

        // Si les données sont FormData, ne pas définir Content-Type
        // Axios le définira automatiquement avec la boundary
        if (config.data instanceof FormData) {
            // Supprimer Content-Type pour que le navigateur le définisse avec la boundary
            delete config.headers['Content-Type'];
            // S'assurer que X-Requested-With est toujours présent
            config.headers['X-Requested-With'] = 'XMLHttpRequest';
        }

        return config;
    },
    (error) => {
        return Promise.reject(error);
    },
);

// Intercepteur pour gérer les erreurs de réponse
axiosInstance.interceptors.response.use(
    (response) => {
        const config = response.config || {};
        const method = String(config.method || 'get').toLowerCase();

        // Une mutation rend immédiatement obsolètes toutes les lectures en cache.
        if (method !== 'get') {
            invalidateRequestCache();

            const isDownload = config.responseType && config.responseType !== 'json';
            const headers = response.headers || {};
            const dataChangedHeader =
                headers['x-data-changed'] ??
                headers['X-Data-Changed'] ??
                (typeof headers.get === 'function' ? headers.get('x-data-changed') : undefined);
            const tags = parseDataChangedHeader(dataChangedHeader);

            if (!isDownload) {
                // L'en-tête vient du backend. À défaut (redirection Inertia, proxy),
                // on retombe sur une table locale ciblée par type de ressource.
                notifyDataChanged(tags.length > 0 ? tags : resolveTagsFromRequest(method, config.url || ''));
            }
        } else {
            storeResponse(response);
        }

        return response;
    },
    async (error) => {
        // Gérer les erreurs CSRF
        if (error.response && error.response.status === 419) {
            const originalRequest = error.config;

            if (!originalRequest) {
                reloadAfterSessionExpiry();

                return Promise.reject(error);
            }

            // Éviter les boucles infinies : si le rafraîchissement a déjà échoué,
            // recharger la page pour repartir d'une session et d'un token sains.
            if (originalRequest.__isRetryRequest || originalRequest._retry) {
                reloadAfterSessionExpiry();

                return Promise.reject(error);
            }

            try {
                // Marquer la requête comme retentée pour éviter les boucles
                originalRequest._retry = true;
                originalRequest.__isRetryRequest = true;

                // Essayer de rafraîchir le token en passant la requête originale pour détecter le contexte
                const newToken = await refreshCSRFToken(originalRequest);

                if (newToken) {
                    // Retenter la requête originale avec le nouveau token
                    // (la meta tag et le cookie XSRF-TOKEN ont aussi été mis à jour)
                    delete originalRequest.headers['X-XSRF-TOKEN'];
                    originalRequest.headers['X-CSRF-TOKEN'] = newToken;
                    // S'assurer que withCredentials est activé
                    originalRequest.withCredentials = true;

                    return axiosInstance(originalRequest);
                }

                reloadAfterSessionExpiry();

                return Promise.reject(error);
            } catch {
                reloadAfterSessionExpiry();

                return Promise.reject(error);
            }
        }

        return Promise.reject(error);
    },
);

export default axiosInstance;
