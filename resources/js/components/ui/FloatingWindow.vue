<template>
    <div
        v-show="!minimized"
        class="floating-window fixed flex flex-col rounded-lg border border-green-300 bg-white transition-shadow duration-200 ease-out"
        :class="[maximized ? 'top-0 left-0 m-0 h-screen w-screen' : 'max-w-[90vw]', isActive ? 'shadow-2xl' : 'shadow-md', dragging ? 'dragging' : '']"
        :style="windowStyle"
        ref="windowEl"
        @pointerdown.capture="markMutationSource"
        @focusin.capture="markMutationSource"
        @mousedown="bringToFront"
    >
        <div
            class="flex cursor-move items-center justify-between rounded-t-lg bg-green-600 px-4 py-2 text-white select-none"
            @mousedown.stop.prevent="startDrag"
        >
            <span>{{ title }}</span>
            <div class="space-x-2">
                <button @click.stop="$emit('minimize')" class="rounded bg-orange-400 px-2 text-sm hover:bg-orange-500">_</button>
                <button @click.stop="$emit('toggle-maximize')" class="rounded bg-blue-400 px-2 text-sm hover:bg-blue-500">
                    {{ maximized ? '🗗' : '🗖' }}
                </button>
                <button @click.stop="refreshWindow" class="rounded bg-teal-500 px-2 text-sm hover:bg-teal-600" title="Rafraîchir la fenêtre">
                    ⟳
                </button>
                <button @click.stop="$emit('close')" class="rounded bg-red-500 px-2 text-sm hover:bg-red-600">×</button>
            </div>
        </div>

        <div
            class="resize overflow-auto p-4"
            :class="maximized ? 'max-h-[calc(100vh-3rem)] min-h-0 flex-1' : 'h-[min(72vh,760px)] max-h-[72vh] min-h-[240px] w-[min(1100px,calc(100vw-4rem))] min-w-[320px]'"
        >
            <component
                v-if="component"
                :key="refreshKey"
                :is="component"
                v-bind="childProps"
                @fermer="$emit('close')"
                @updated="$emit('updated')"
            />
            <div v-else class="text-red-500">Vue "{{ viewName }}" introuvable.</div>
        </div>
    </div>
    <transition name="fade">
        <div
            v-if="minimized && !iconHidden"
            class="fixed z-[60] cursor-pointer rounded border border-green-400 bg-green-100 px-2 py-1 text-sm shadow transition transform hover:scale-105 hover:bg-green-200"
            :style="{ left: minimizedLeft + 'px', bottom: minimizedBottom + 'px' }"
            @click="$emit('restore')"
            :title="'Restaurer ' + title"
        >
            <span class="mr-1 inline-block">🗂️</span> {{ title }}
        </div>
    </transition>
</template>

<script setup lang="ts">
import { loadView } from '@/components/views/viewLoader';
import { DataRefreshWindowKey } from '@/composables/useDataRefresh';
import { OpenWindowKey } from '@/composables/useOpenWindow';
import { setMutationSource } from '@/lib/dataSync';
import { computed, onBeforeUnmount, onMounted, provide, ref, watch } from 'vue';

const props = defineProps<{
    /** Identifiant unique de la fenêtre (permet d'ignorer ses propres mutations). */
    windowId: string;
    title: string;
    viewName: string;
    minimized?: boolean;
    maximized?: boolean;
    index?: number;
    x?: number;
    y?: number;
    isActive?: boolean;

    /** Attributs transmis au composant enfant. */
    props?: Record<string, any>;
}>();

// Déclaration des événements que ce composant peut émettre
const emit = defineEmits(['close', 'minimize', 'restore', 'toggle-maximize', 'bringToFront', 'updatePosition', 'updated', 'refresh', 'open-window']);

/** Incrémenté à chaque rechargement : force le remontage de la vue de la fenêtre. */
const refreshKey = ref(0);

function refreshWindow(): void {
    refreshKey.value += 1;
    emit('refresh');
}

// Contexte fourni aux vues : identité de la fenêtre + état minimisé.
provide(DataRefreshWindowKey, {
    windowId: props.windowId,
    minimized: computed(() => Boolean(props.minimized)),
});

provide(OpenWindowKey, (payload) => {
    emit('open-window', payload);
});

function markMutationSource(): void {
    setMutationSource(props.windowId);
}

// Le composant est mis en cache par viewLoader : son identité reste stable d'un rendu à l'autre.
const component = computed(() => {
    try {
        return loadView(props.viewName);
    } catch (error) {
        console.error(`Erreur lors du chargement de la vue "${props.viewName}":`, error);
        return null;
    }
});

const childProps = computed(() => ({
    ...(props.props ?? {}),
    title: props.title,
}));

const x = ref(props.x ?? 100);
const y = ref(props.y ?? 100);
const dragging = ref(false);
const iconHidden = ref(false);
const windowEl = ref<HTMLElement>();

let dragStartX = 0;
let dragStartY = 0;
let dragOriginX = 0;
let dragOriginY = 0;

const columns = 8;
const iconWidth = 130;
const iconHeight = 50;

const minimizedLeft = computed(() => 12 + ((props.index ?? 0) % columns) * iconWidth);
const minimizedBottom = computed(() => 12 + Math.floor((props.index ?? 0) / columns) * iconHeight);

const windowStyle = computed(() => {
    const style: Record<string, string | number> = {
        zIndex: props.isActive ? 1000 : 100 + (props.index ?? 0),
    };

    if (!props.maximized) {
        style.top = `${y.value}px`;
        style.left = `${x.value}px`;
    }

    return style;
});

watch(
    () => [props.x, props.y],
    ([nextX, nextY]) => {
        if (dragging.value) {
            return;
        }

        if (typeof nextX === 'number') {
            x.value = nextX;
        }

        if (typeof nextY === 'number') {
            y.value = nextY;
        }
    },
);

function bringToFront() {
    emit('bringToFront');
}

function startDrag(e: MouseEvent) {
    if (props.maximized) {
        return;
    }

    emit('bringToFront');

    dragging.value = true;
    dragStartX = e.clientX;
    dragStartY = e.clientY;
    dragOriginX = x.value;
    dragOriginY = y.value;

    window.addEventListener('mousemove', handleMouseMove);
    window.addEventListener('mouseup', stopDrag);
}

function handleMouseMove(e: MouseEvent) {
    if (!dragging.value) {
        return;
    }

    const nextX = dragOriginX + (e.clientX - dragStartX);
    const nextY = dragOriginY + (e.clientY - dragStartY);

    // Garde la barre de titre accessible même si la souris sort de l'écran.
    x.value = Math.min(Math.max(nextX, 0), Math.max(0, window.innerWidth - 240));
    y.value = Math.min(Math.max(nextY, 0), Math.max(0, window.innerHeight - 60));
}

function stopDrag() {
    if (!dragging.value) {
        return;
    }

    dragging.value = false;
    window.removeEventListener('mousemove', handleMouseMove);
    window.removeEventListener('mouseup', stopDrag);

    // La position n'est remontée au parent qu'une seule fois, au relâchement.
    emit('updatePosition', { x: x.value, y: y.value });
}

function checkIfIconHidden() {
    const right = minimizedLeft.value + iconWidth;
    const bottom = minimizedBottom.value + iconHeight;
    iconHidden.value = right > window.innerWidth || bottom > window.innerHeight;
}

onMounted(() => {
    checkIfIconHidden();

    if (props.x === undefined || props.y === undefined) {
        const screenWidth = window.innerWidth;
        const screenHeight = window.innerHeight;
        x.value = screenWidth / 2 - 200;
        y.value = screenHeight / 2 - 150;
        emit('updatePosition', { x: x.value, y: y.value });
    }
});

onBeforeUnmount(() => {
    stopDrag();

    // Nettoyer les formulaires avant la destruction du composant
    // Cela évite les erreurs "Form submission canceled because the form is not connected"
    if (windowEl.value) {
        const forms = windowEl.value.querySelectorAll('form');
        forms.forEach((form: HTMLFormElement) => {
            if (form.isConnected) {
                form.style.pointerEvents = 'none';
            }
        });
    }
});

watch([minimizedLeft, minimizedBottom], () => {
    checkIfIconHidden();
});
</script>

<style scoped>
.resize {
    resize: both;
}

/* Pendant le déplacement : aucune transition, pour un glisser parfaitement synchrone avec la souris. */
.floating-window.dragging {
    transition: none;
    will-change: left, top;
}

/* Styles de transition pour les icônes minimisées */
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

/* Styles d'ombre */
.shadow-md {
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

.shadow-2xl {
    box-shadow: 0 12px 24px rgba(0, 0, 0, 0.3);
}
</style>
