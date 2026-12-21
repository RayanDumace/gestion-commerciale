export type StartupProgress = {
    percent: number;
    label: string;
    detail?: string;
    stage?: 'prepare' | 'database' | 'start' | 'done';
    error?: boolean;
};

export type MigrationMarker = {
    type: 'total' | 'migrated';
    value: number;
};

function isStartupProgress(value: unknown): value is StartupProgress {
    if (typeof value !== 'object' || value === null) {
        return false;
    }

    const progress = value as Record<string, unknown>;

    return (
        typeof progress.percent === 'number' && Number.isFinite(progress.percent) && typeof progress.label === 'string'
    );
}

/**
 * Electron peut émettre l'événement avec un objet événement en premier
 * argument, ou directement avec le payload. On accepte les deux formes afin
 * que la barre de progression ne reste pas bloquée à 0 %.
 */
export function startupProgressFromEventArguments(args: unknown[]): StartupProgress | null {
    const candidates = args.length > 1 ? [args[1], args[0]] : args;

    for (const candidate of candidates) {
        if (isStartupProgress(candidate)) {
            return candidate;
        }
    }

    return null;
}

/**
 * Lit les marqueurs émis par `app:migrate-with-progress`.
 *
 * Laravel écrit la ligne de tâche et le marqueur sur la même ligne, donc on
 * cherche le motif n'importe où dans la ligne plutôt qu'en préfixe.
 */
export function parseMigrationMarker(line: string): MigrationMarker | null {
    const total = line.match(/EM360_TOTAL=(\d+)/);

    if (total) {
        return { type: 'total', value: Number.parseInt(total[1], 10) };
    }

    const migrated = line.match(/EM360_MIGRATED=(\d+)/);

    if (migrated) {
        return { type: 'migrated', value: Number.parseInt(migrated[1], 10) };
    }

    return null;
}
