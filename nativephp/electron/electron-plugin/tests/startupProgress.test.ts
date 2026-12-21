import { describe, expect, it } from 'vitest';
import { parseMigrationMarker } from '../src/server/startupProgress';

describe('parseMigrationMarker', () => {
    it('lit le nombre total de migrations', () => {
        expect(parseMigrationMarker('EM360_TOTAL=12')).toEqual({ type: 'total', value: 12 });
    });

    it('lit le marqueur même collé à la fin d’une ligne de tâche', () => {
        expect(
            parseMigrationMarker('2026_01_01_000000_create_clients_table EM360_MIGRATED=3'),
        ).toEqual({ type: 'migrated', value: 3 });
    });

    it('ignore les lignes sans marqueur', () => {
        expect(parseMigrationMarker('Nothing to migrate.')).toBeNull();
        expect(parseMigrationMarker('')).toBeNull();
    });
});
