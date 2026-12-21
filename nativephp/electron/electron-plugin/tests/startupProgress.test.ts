import { describe, expect, it } from 'vitest';
import { parseMigrationMarker, startupProgressFromEventArguments } from '../src/server/startupProgress';

describe('parseMigrationMarker', () => {
    it('lit le nombre total de migrations', () => {
        expect(parseMigrationMarker('EM360_TOTAL=12')).toEqual({ type: 'total', value: 12 });
    });

    it('lit le marqueur même collé à la fin d’une ligne de tâche', () => {
        expect(parseMigrationMarker('2026_01_01_000000_create_clients_table EM360_MIGRATED=3')).toEqual({
            type: 'migrated',
            value: 3,
        });
    });

    it('ignore les lignes sans marqueur', () => {
        expect(parseMigrationMarker('Nothing to migrate.')).toBeNull();
        expect(parseMigrationMarker('')).toBeNull();
    });
});

describe('startupProgressFromEventArguments', () => {
    const progress = { percent: 56, label: 'Mise à jour de la base de données…', stage: 'database' as const };

    it('lit la progression émise avec un seul argument', () => {
        expect(startupProgressFromEventArguments([progress])).toEqual(progress);
    });

    it('lit la progression même quand Electron ajoute un objet événement', () => {
        expect(startupProgressFromEventArguments([{ sender: 'electron' }, progress])).toEqual(progress);
    });

    it('ignore un argument qui n’est pas une progression', () => {
        expect(startupProgressFromEventArguments([])).toBeNull();
        expect(startupProgressFromEventArguments([undefined])).toBeNull();
        expect(startupProgressFromEventArguments([{ sender: 'electron' }, undefined])).toBeNull();
    });
});
