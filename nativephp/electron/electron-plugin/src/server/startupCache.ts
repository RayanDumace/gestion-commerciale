/**
 * Les caches Laravel sont enregistrés dans userData. Ils ne doivent être
 * reconstruits qu'une fois par version applicative : inutile de refaire
 * `artisan optimize` à chaque lancement, mais obligatoire après une mise à jour.
 */
export function shouldOptimizeForVersion(optimizedVersion: unknown, appVersion: string, nodeEnv?: string): boolean {
    if (nodeEnv === 'development') {
        return false;
    }

    return optimizedVersion !== appVersion;
}

/**
 * Même quand les caches vues/routes sont déjà bons, `config:cache` doit être
 * régénéré à chaque lancement : le secret de communication avec l'API Electron
 * change à chaque processus.
 */
export function optimizeArguments(fullOptimize: boolean): string[] {
    return fullOptimize ? ['artisan', 'optimize'] : ['artisan', 'optimize', '--except=views,routes'];
}
