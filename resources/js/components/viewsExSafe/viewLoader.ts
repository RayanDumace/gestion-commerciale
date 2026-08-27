// resources/js/components/views/viewLoader.ts
import { defineAsyncComponent, markRaw } from 'vue'

const components = import.meta.glob('@/components/viewsExSafe/*.vue')

export function loadView(viewName: string) {
    const match = Object.entries(components).find(([path]) =>
        path.endsWith(`${viewName}.vue`)
    )

    if (!match) throw new Error(`View "${viewName}" introuvable.`)

    const loader = match[1]
    return markRaw(defineAsyncComponent(loader as any))
}
