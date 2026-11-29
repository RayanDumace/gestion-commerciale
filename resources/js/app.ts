import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { ZiggyVue } from 'ziggy-js';
import Toast from './components/Toast.vue';
import { initializeTheme } from './composables/useAppearance';
import { usePresenceHeartbeat } from './composables/usePresenceHeartbeat';
import axiosInstance from './lib/axios';
import uuidForeignKeys from './utils/uuidForeignKeys';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

// Déclarer le type pour window.axios et window.$toast
declare global {
    interface Window {
        axios: typeof axiosInstance;
        $toast: {
            success: (message: string, duration?: number) => void;
            error: (message: string, duration?: number) => void;
            warning: (message: string, duration?: number) => void;
            info: (message: string, duration?: number) => void;
            add: (message: string, type?: string, duration?: number) => void;
            remove: (id: number) => void;
        };
        $uuid: typeof uuidForeignKeys;
    }
}

// Remplacer l'instance axios globale par notre instance configurée
window.axios = axiosInstance;
window.$uuid = uuidForeignKeys;

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const app = createApp({
            setup() {
                usePresenceHeartbeat();
                return () => h(App, props);
            },
        });

        // Ajouter le composant Toast globalement
        app.component('Toast', Toast);

        // Helper UUID partagé pour les payloads (clés étrangères supprimées côté backend)
        app.config.globalProperties.$uuid = uuidForeignKeys;

        app.use(plugin).use(ZiggyVue).mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on page load...
initializeTheme();

// Intercepter et ignorer silencieusement les erreurs de soumission de formulaires non connectés
// Ces erreurs se produisent quand un formulaire est soumis après que son composant a été détruit
// Elles ne sont pas critiques et peuvent être ignorées
window.addEventListener(
    'error',
    (event) => {
        if (event.message && event.message.includes('Form submission canceled because the form is not connected')) {
            // Ignorer silencieusement cette erreur car elle n'est pas critique
            event.preventDefault();
            return false;
        }
    },
    true,
);

// Intercepter aussi les erreurs non capturées
window.addEventListener('unhandledrejection', (event) => {
    if (event.reason && typeof event.reason === 'string' && event.reason.includes('Form submission canceled')) {
        // Ignorer silencieusement cette erreur
        event.preventDefault();
    }
});
