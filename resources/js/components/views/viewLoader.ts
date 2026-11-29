import ViewLoadingSkeleton from '@/components/ui/ViewLoadingSkeleton.vue';
import { defineAsyncComponent, markRaw, type Component } from 'vue';

type ViewModule = { default: Component };
type ViewLoader = () => Promise<ViewModule>;

const componentViews = import.meta.glob('@/components/viewsExSafe/*.vue') as unknown as Record<string, ViewLoader>;
const nestedComponentViews = import.meta.glob('@/components/viewsExSafe/**/*.vue') as unknown as Record<string, ViewLoader>;
const pageViews = import.meta.glob('@/pages/**/*.vue') as unknown as Record<string, ViewLoader>;

const resolvedComponents = new Map<string, Component>();
const preloadedViews = new Map<string, Promise<unknown>>();

function findViewLoader(viewName: string): ViewLoader | null {
    const fileName = `/${viewName}.vue`;
    const matchInComponents = Object.entries(componentViews).find(([path]) => path.endsWith(fileName));

    if (matchInComponents) {
        return matchInComponents[1];
    }

    const matchInNestedComponents = Object.entries(nestedComponentViews).find(([path]) => path.endsWith(fileName));

    if (matchInNestedComponents) {
        return matchInNestedComponents[1];
    }

    const matchInPages = Object.entries(pageViews).find(([path]) => path.endsWith(fileName));

    return matchInPages ? matchInPages[1] : null;
}

/**
 * Charge une vue dans une fenêtre. Le composant asynchrone est mémorisé par nom de vue
 * afin d'éviter de recréer un wrapper (et donc de re-télécharger/re-monter) à chaque rendu.
 */
export function loadView(viewName: string): Component {
    const cachedComponent = resolvedComponents.get(viewName);

    if (cachedComponent) {
        return cachedComponent;
    }

    const loader = findViewLoader(viewName);

    if (!loader) {
        console.error(`View "${viewName}" introuvable.`);
        throw new Error(`View "${viewName}" introuvable.`);
    }

    const component = markRaw(
        defineAsyncComponent({
            loader,
            loadingComponent: ViewLoadingSkeleton,
            delay: 150,
            timeout: 30000,
            onError: (error: Error) => {
                console.error(`Erreur lors du chargement du composant "${viewName}":`, error);
            },
        }),
    );

    resolvedComponents.set(viewName, component);

    return component;
}

/**
 * Précharge le chunk d'une vue (au survol du menu par exemple) pour que le clic
 * ouvre la fenêtre sans attendre le réseau.
 */
export function preloadView(viewName: string): void {
    if (!viewName || resolvedComponents.has(viewName) || preloadedViews.has(viewName)) {
        return;
    }

    const loader = findViewLoader(viewName);

    if (!loader) {
        return;
    }

    preloadedViews.set(
        viewName,
        loader().catch(() => {
            preloadedViews.delete(viewName);
        }),
    );
}
