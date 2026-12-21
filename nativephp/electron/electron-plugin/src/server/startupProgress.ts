export type MigrationMarker = {
    type: 'total' | 'migrated';
    value: number;
};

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
