import { describe, expect, it } from 'vitest';
import { optimizeArguments, shouldOptimizeForVersion } from '../src/server/startupCache';

describe('shouldOptimizeForVersion', () => {
    it('reconstruit les caches quand la version applicative a changé', () => {
        expect(shouldOptimizeForVersion('1.2.10', '1.2.11', 'production')).toBe(true);
        expect(shouldOptimizeForVersion(undefined, '1.2.11', 'production')).toBe(true);
    });

    it('ignore les caches quand la version est inchangée', () => {
        expect(shouldOptimizeForVersion('1.2.11', '1.2.11', 'production')).toBe(false);
    });

    it('ne reconstruit jamais les caches en développement', () => {
        expect(shouldOptimizeForVersion('1.2.10', '1.2.11', 'development')).toBe(false);
    });
});

describe('optimizeArguments', () => {
    it('reconstruit tous les caches après une mise à jour', () => {
        expect(optimizeArguments(true)).toEqual(['artisan', 'optimize']);
    });

    it('rafraîchit uniquement la configuration les autres lancements', () => {
        expect(optimizeArguments(false)).toEqual(['artisan', 'optimize', '--except=views,routes']);
    });
});
