import { subscribeDataChanged, type DataTag } from '@/lib/dataSync';
import { computed, inject, onBeforeUnmount, onMounted, watch, type ComputedRef, type InjectionKey } from 'vue';

export type DataRefreshWindowContext = {
    windowId: string;
    minimized: ComputedRef<boolean>;
};

export const DataRefreshWindowKey: InjectionKey<DataRefreshWindowContext> = Symbol('data-refresh-window');

type ReadTags = DataTag[] | (() => DataTag[]);

type DataRefreshOptions = {
    /** Regroupe les événements rapprochés en un seul rechargement. */
    debounce?: number;
};

/**
 * Abonne une fenêtre aux tags qu'elle affiche.
 *
 * - ignore l'événement émis par la fenêtre elle-même ;
 * - debounce les rafales (une action = un rechargement) ;
 * - diffère le rechargement si la fenêtre est minimisée ou l'onglet caché,
 *   puis le rejoue à la restauration.
 */
export function useDataRefresh(readTags: ReadTags, reload: () => unknown | Promise<unknown>, options: DataRefreshOptions = {}) {
    const context = inject(DataRefreshWindowKey, null);
    const tagsSource = typeof readTags === 'function' ? readTags : () => readTags;
    const debounceDelay = options.debounce ?? 250;

    let debounceTimer: ReturnType<typeof setTimeout> | null = null;
    let reloadInProgress = false;
    let reloadPending = false;

    const isDeferred = (): boolean => Boolean(context?.minimized.value) || (typeof document !== 'undefined' && document.hidden);

    const runReload = async (): Promise<void> => {
        if (reloadInProgress) {
            reloadPending = true;

            return;
        }

        if (tagsSource().length === 0) {
            return;
        }

        reloadInProgress = true;

        try {
            await reload();
        } catch (error) {
            console.error('[dataSync] Échec du rafraîchissement de la fenêtre :', error);
        } finally {
            reloadInProgress = false;

            if (reloadPending) {
                reloadPending = false;
                scheduleReload();
            }
        }
    };

    const scheduleReload = (delay = debounceDelay): void => {
        if (isDeferred()) {
            reloadPending = true;

            return;
        }

        if (debounceTimer !== null) {
            clearTimeout(debounceTimer);
        }

        debounceTimer = setTimeout(() => {
            debounceTimer = null;
            void runReload();
        }, delay);
    };

    const unsubscribe = subscribeDataChanged(tagsSource, (_matchedTags, sourceWindowId) => {
        if (context && sourceWindowId === context.windowId) {
            return;
        }

        scheduleReload();
    });

    const flushDeferredReload = (): void => {
        if (!isDeferred() && reloadPending) {
            reloadPending = false;
            scheduleReload(0);
        }
    };

    const stopMinimizedWatch = context
        ? watch(context.minimized, (minimized) => {
              if (!minimized) {
                  flushDeferredReload();
              }
          })
        : () => {};

    onMounted(() => {
        document.addEventListener('visibilitychange', flushDeferredReload);
    });

    onBeforeUnmount(() => {
        unsubscribe();
        stopMinimizedWatch();
        document.removeEventListener('visibilitychange', flushDeferredReload);

        if (debounceTimer !== null) {
            clearTimeout(debounceTimer);
            debounceTimer = null;
        }
    });

    return {
        /** Force un rafraîchissement immédiat (utile après une action locale). */
        refreshNow: () => scheduleReload(0),
        /** Nombre de tags suivis, pratique pour les composants sans abonnement. */
        subscribedTagCount: computed(() => tagsSource().length),
    };
}
