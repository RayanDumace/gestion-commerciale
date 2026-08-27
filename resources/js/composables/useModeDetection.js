import { computed } from 'vue';

/**
 * Composable pour détecter le mode d'utilisation d'un composant
 * basé sur le titre passé en prop
 * 
 * @param {string|import('vue').Ref<string>} title - Le titre du composant
 * @returns {Object} Objet contenant les computed properties pour les différents modes
 */
export function useModeDetection(title) {
    // Gérer à la fois les refs et les valeurs directes
    const titleValue = computed(() => {
        if (typeof title === 'object' && title?.value !== undefined) {
            return title.value;
        }
        return title || '';
    });

    const isCreateMode = computed(() => {
        const t = titleValue.value;
        return typeof t === 'string' && t.includes('Créer');
    });

    const isActionMode = computed(() => {
        const t = titleValue.value;
        return typeof t === 'string' && t.includes('Action');
    });

    const isConsultationMode = computed(() => {
        const t = titleValue.value;
        return typeof t === 'string' && t.includes('Afficher');
    });

    return {
        isCreateMode,
        isActionMode,
        isConsultationMode,
    };
}
