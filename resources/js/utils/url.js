// Fonction pour obtenir le chemin de base depuis l'URL actuelle
export function getBasePath() {
    const pathname = window.location.pathname;
    if (pathname.includes('/public/')) {
        const publicIndex = pathname.indexOf('/public/');
        return pathname.substring(0, publicIndex + '/public'.length);
    }
    const lastSlash = pathname.lastIndexOf('/');
    if (lastSlash > 0) {
        return pathname.substring(0, lastSlash);
    }
    return '';
}

// Fonction utilitaire pour rediriger vers une URL en tenant compte du chemin de base
export function redirectTo(path) {
    const basePath = getBasePath();
    window.location.href = basePath + path;
}

// Fonction utilitaire pour générer une URL complète avec le chemin de base
export function getFullUrl(path) {
    const basePath = getBasePath();
    // Enlever le slash initial du path s'il existe déjà dans basePath
    const cleanPath = path.startsWith('/') ? path : '/' + path;
    return basePath + cleanPath;
}

// Fonction utilitaire pour générer une URL absolue pour les téléchargements
export function getDownloadUrl(path) {
    return getFullUrl(path);
}

