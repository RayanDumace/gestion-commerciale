/**
 * Réponse renvoyée à Laravel quand un processus enfant ne peut pas démarrer.
 *
 * `Native\Desktop\ChildProcess` lit `settings` sans vérifier la réponse : il
 * faut donc toujours fournir un JSON valide, même en cas d'erreur.
 */
export function childProcessErrorResponse(settings: unknown, error: unknown) {
    return {
        pid: null,
        proc: null,
        settings: settings ?? {},
        error: error instanceof Error ? error.message : String(error),
    };
}
