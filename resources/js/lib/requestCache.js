/**
 * Petit cache mémoire pour les requêtes GET.
 *
 * Objectif : ouvrir plusieurs fenêtres (ou rouvrir la même) sans relancer
 * systématiquement les mêmes appels de référentiels.
 *
 * - TTL court (15 s) pour ne jamais afficher de données vraiment périmées.
 * - Toute mutation (POST/PUT/PATCH/DELETE réussie) vide le cache.
 * - Les réponses binaires (exports PDF/Excel) ne sont jamais mises en cache.
 */

const CACHE_TTL_MS = 10_000;
const MAX_ENTRIES = 100;

const cache = new Map();

function buildCacheKey(config) {
    const params = config.params ? JSON.stringify(config.params) : '';

    return `${config.method}:${config.url}:${params}`;
}

function isCacheable(config) {
    if (!config || config.method !== 'get' || config.noCache || config.__fromCache) {
        return false;
    }

    return !config.responseType || config.responseType === 'json';
}

/**
 * Retourne une réponse en cache (ou null). La réponse renvoyée est une copie
 * légère d'un AxiosResponse, suffisante pour l'adaptateur axios.
 */
export function readCachedResponse(config) {
    if (!isCacheable(config)) {
        return null;
    }

    const key = buildCacheKey(config);
    const entry = cache.get(key);

    if (!entry) {
        return null;
    }

    if (Date.now() > entry.expiresAt) {
        cache.delete(key);
        return null;
    }

    return entry.response;
}

export function storeResponse(response) {
    const config = response?.config;

    if (!isCacheable(config)) {
        return;
    }

    const key = buildCacheKey(config);

    if (cache.size >= MAX_ENTRIES) {
        const oldestKey = cache.keys().next().value;

        if (oldestKey !== undefined) {
            cache.delete(oldestKey);
        }
    }

    cache.set(key, {
        expiresAt: Date.now() + CACHE_TTL_MS,
        response: {
            data: response.data,
            status: response.status,
            statusText: response.statusText,
            headers: response.headers,
        },
    });
}

export function invalidateRequestCache() {
    cache.clear();
}
