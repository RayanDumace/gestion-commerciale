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

// Fonction pour récupérer le token CSRF
function getCSRFToken() {
    const metaTag = document.querySelector('meta[name="csrf-token"]');
    return metaTag ? metaTag.getAttribute('content') : null;
}

// Fonction pour rafraîchir le token CSRF
async function refreshCSRFToken(originalRequest = null) {
    try {
        // Détecter si la requête originale était vers l'API ou les routes web
        let endpoint = '/csrf-token';
        if (originalRequest && originalRequest.url && originalRequest.url.includes('/api/')) {
            endpoint = '/api/csrf-token';
        }

        // Créer une requête sans le header CSRF pour éviter les erreurs circulaires
        const response = await axios.get(endpoint, {
            baseURL: getBaseURL(),
            withCredentials: true, // Important : envoyer les cookies de session
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                // Ne pas inclure X-CSRF-TOKEN car on demande justement un nouveau token
            },
        });
        const newToken = response.data.token;

        // Mettre à jour la meta tag
        const metaTag = document.querySelector('meta[name="csrf-token"]');
        if (metaTag) {
            metaTag.setAttribute('content', newToken);
        }

        return newToken;
    } catch (error) {
        // Si l'endpoint API échoue, essayer l'endpoint web comme fallback
        if (originalRequest && originalRequest.url && originalRequest.url.includes('/api/')) {
            try {
                const fallbackResponse = await axios.get('/csrf-token', {
                    baseURL: getBaseURL(),
                    withCredentials: true, // Important : envoyer les cookies de session
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const newToken = fallbackResponse.data.token;

                const metaTag = document.querySelector('meta[name="csrf-token"]');
                if (metaTag) {
                    metaTag.setAttribute('content', newToken);
                }

                return newToken;
            } catch (fallbackError) {
                console.error('Erreur lors du rafraîchissement du token CSRF (fallback):', fallbackError);
                return null;
            }
        }

        console.error('Erreur lors du rafraîchissement du token CSRF:', error);
        return null;
    }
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

        const token = getCSRFToken();

        if (token) {
            config.headers['X-CSRF-TOKEN'] = token;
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

            // Éviter les boucles infinies : si on a déjà tenté de rafraîchir, recharger la page
            if (originalRequest.__isRetryRequest || originalRequest._retry) {
                // Afficher un message à l'utilisateur avant de recharger
                if (typeof window !== 'undefined' && window.alert) {
                    alert('Session expirée. La page va être rechargée pour rafraîchir votre session.');
                }
                window.location.reload();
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
                    originalRequest.headers['X-CSRF-TOKEN'] = newToken;
                    // S'assurer que withCredentials est activé
                    originalRequest.withCredentials = true;

                    return axiosInstance(originalRequest);
                } else {
                    // Si le rafraîchissement échoue, recharger la page
                    if (typeof window !== 'undefined' && window.alert) {
                        alert('Session expirée. La page va être rechargée pour rafraîchir votre session.');
                    }
                    window.location.reload();
                    return Promise.reject(error);
                }
            } catch {
                // Recharger la page en cas d'échec
                if (typeof window !== 'undefined' && window.alert) {
                    alert('Session expirée. La page va être rechargée pour rafraîchir votre session.');
                }
                window.location.reload();
                return Promise.reject(error);
            }
        }

        return Promise.reject(error);
    },
);

export default axiosInstance;
