import { defineAsyncComponent, markRaw } from 'vue'

const componentViews = import.meta.glob('@/components/viewsExSafe/*.vue')
const pageViews = import.meta.glob('@/pages/**/*.vue')

export function loadView(viewName: string) {
    const matchInComponents = Object.entries(componentViews).find(([path]) =>
        path.endsWith(`/${viewName}.vue`)
    )

    if (matchInComponents) {
        const component = markRaw(defineAsyncComponent({
            loader: matchInComponents[1] as any,
            onError: (error: Error) => {
                console.error(`Erreur lors du chargement du composant "${viewName}":`, error);
            },
            loadingComponent: null,
            errorComponent: null,
            delay: 0,
            timeout: 30000
        }));
        return component;
    }

    const matchInPages = Object.entries(pageViews).find(([path]) =>
        path.endsWith(`/${viewName}.vue`)
    )

    if (matchInPages) {
        return markRaw(defineAsyncComponent(matchInPages[1] as any))
    }

    console.error(`View "${viewName}" introuvable.`);
    throw new Error(`View "${viewName}" introuvable.`)
}
