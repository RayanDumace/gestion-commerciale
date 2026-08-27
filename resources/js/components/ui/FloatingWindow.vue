<template>
    <div class="fixed bg-white rounded-lg border border-green-300 transition-all duration-300 ease-in-out floating-window"
        :class="[
            maximized ? 'w-screen h-screen top-0 left-0 m-0' : 'max-w-[90vw]',
            isActive ? 'shadow-2xl' : 'shadow-md'
        ]" v-if="!minimized"
        :style="!maximized ? { top: y + 'px', left: x + 'px', zIndex: isActive ? 1000 : 100 } : { zIndex: isActive ? 1000 : 100 }"
        @mousedown="bringToFront" ref="windowEl">
        <div class="flex justify-between items-center bg-green-600 text-white px-4 py-2 rounded-t-lg cursor-move select-none"
            @mousedown.stop.prevent="startDrag">
            <span>{{ title }}</span>
            <div class="space-x-2">
                <button @click.stop="$emit('minimize')"
                    class="text-sm bg-orange-400 hover:bg-orange-500 rounded px-2">_</button>
                <button @click.stop="$emit('toggle-maximize')"
                    class="text-sm bg-blue-400 hover:bg-blue-500 rounded px-2">
                    {{ maximized ? '🗗' : '🗖' }}
                </button>
                <button @click.stop="$emit('close')" class="text-sm bg-red-500 hover:bg-red-600 rounded px-2">×</button>
            </div>
        </div>

        <div class="p-4 resize overflow-auto max-h-[70vh]" :class="maximized ? '' : 'min-h-[200px] min-w-[300px]'">
            <component v-if="component" :is="component" v-bind="childProps" @fermer="$emit('close')"
                @updated="$emit('updated')" />
            <div v-else class="text-red-500">Vue "{{ viewName }}" introuvable.</div>
        </div>
    </div>
    <transition name="fade">
        <div v-if="minimized && !iconHidden"
            class="fixed bg-green-100 border border-green-400 rounded px-2 py-1 shadow cursor-pointer z-[60] hover:bg-green-200 transition transform hover:scale-105 text-sm"
            :style="{ left: minimizedLeft + 'px', bottom: minimizedBottom + 'px' }" @click="$emit('restore')"
            :title="'Restaurer ' + title">
            <span class="inline-block mr-1">🗂️</span> {{ title }}
        </div>
    </transition>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue'
import { loadView } from '@/components/views/viewLoader' // Assurez-vous que ce chemin est correct

const childProps = computed(() => ({
    ...(props.props ?? {}),
    title: props.title
}))

const props = defineProps<{
    title: string
    viewName: string
    minimized?: boolean
    maximized?: boolean
    index?: number
    x?: number
    y?: number
    isActive?: boolean
    otherWindowsPositions?: { x: number; y: number }[]

    // Déclaration explicite de la prop 'props' pour les attributs du composant enfant
    props?: Record<string, any>
    // user?: object           // 👈 AJOUTE ICI

}>()


// Déclaration des événements que ce composant peut émettre
const emit = defineEmits(['close', 'minimize', 'restore', 'toggle-maximize', 'bringToFront', 'updatePosition', 'updated'])

const component = computed(() => {
    try {
        return loadView(props.viewName);
    } catch (error) {
        console.error(`Erreur lors du chargement de la vue "${props.viewName}":`, error);
        return null;
    }
})

const x = ref(props.x ?? 100)
const y = ref(props.y ?? 100)
const dragging = ref(false)
const iconHidden = ref(false)
const windowEl = ref<HTMLElement>()

const columns = 8
const iconWidth = 130
const iconHeight = 50

const minimizedLeft = computed(() => 12 + ((props.index ?? 0) % columns) * iconWidth)
const minimizedBottom = computed(() => 12 + Math.floor((props.index ?? 0) / columns) * iconHeight)

function startDrag(e: MouseEvent) {
    if (props.maximized) return
    dragging.value = true
    window.addEventListener('mousemove', handleMouseMove)
    window.addEventListener('mouseup', stopDrag)
}

function handleMouseMove(e: MouseEvent) {
    if (!dragging.value || props.maximized) return
    x.value += e.movementX
    y.value += e.movementY
    emit('updatePosition', { x: x.value, y: y.value }) // Émettre la position mise à jour
}

function stopDrag() {
    dragging.value = false
    window.removeEventListener('mousemove', handleMouseMove)
    window.removeEventListener('mouseup', stopDrag)
}

function checkIfIconHidden() {
    const right = minimizedLeft.value + iconWidth
    const bottom = minimizedBottom.value + iconHeight
    iconHidden.value = right > window.innerWidth || bottom > window.innerHeight
}

function bringToFront() {
    emit('bringToFront')
    // S'assurer que cette fenêtre est au premier plan
    if (windowEl.value) {
        windowEl.value.style.zIndex = '1000'
    }
}

onMounted(() => {
    checkIfIconHidden()
    // Initialiser la position si elle n'est pas déjà définie
    if (props.x === undefined || props.y === undefined) {
        // Fallback to initial position or calculate based on screen size
        const screenWidth = window.innerWidth
        const screenHeight = window.innerHeight
        x.value = (screenWidth / 2) - 200; // Centrer approximativement
        y.value = (screenHeight / 2) - 150; // Centrer approximativement
        emit('updatePosition', { x: x.value, y: y.value });
    }
})

onBeforeUnmount(() => {
    stopDrag()
    // Nettoyer les formulaires avant la destruction du composant
    // Cela évite les erreurs "Form submission canceled because the form is not connected"
    if (windowEl.value) {
        const forms = windowEl.value.querySelectorAll('form')
        forms.forEach((form: HTMLFormElement) => {
            // Désactiver les formulaires pour empêcher les soumissions après la destruction
            if (form.isConnected) {
                form.style.pointerEvents = 'none'
            }
        })
    }
})

watch([minimizedLeft, minimizedBottom], () => {
    checkIfIconHidden()
})
</script>

<style scoped>
.resize {
    resize: both;
    overflow: auto;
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