import { inject, type InjectionKey } from 'vue';

export type OpenWindowPayload = {
    title: string;
    viewName: string;
    props?: Record<string, any>;
};

export const OpenWindowKey: InjectionKey<(payload: OpenWindowPayload) => void> = Symbol('open-window');

/**
 * Permet à une vue ouverte dans une FloatingWindow de demander l'ouverture
 * d'une autre fenêtre sans transmettre d'écouteur de dom parent-enfant
 * (les vues avec plusieurs racines ne peuvent pas hériter des listeners).
 */
export function useOpenWindow(): ((payload: OpenWindowPayload) => void) | null {
    return inject(OpenWindowKey, null);
}
