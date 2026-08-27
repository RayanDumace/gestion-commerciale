<template>
    <div v-if="toasts.length > 0" class="fixed top-4 right-4 z-[9999] space-y-2">
        <TransitionGroup name="toast" tag="div">
            <div v-for="toast in toasts" :key="toast.id" :class="[
                'flex items-center rounded-lg shadow-2xl max-w-md border-2',
                toast.type === 'success' ? 'bg-gradient-to-r from-green-500 to-green-600 text-white border-green-400 p-5 animate-pulse-once' : '',
                toast.type === 'error' ? 'bg-red-500 text-white border-red-400 p-4' : '',
                toast.type === 'warning' ? 'bg-yellow-500 text-white border-yellow-400 p-4' : '',
                toast.type === 'info' ? 'bg-blue-500 text-white border-blue-400 p-4' : ''
            ]">
                <div class="flex-shrink-0 mr-4">
                    <span v-if="toast.type === 'success'" class="text-3xl animate-bounce">✅</span>
                    <span v-else-if="toast.type === 'error'" class="text-2xl">❌</span>
                    <span v-else-if="toast.type === 'warning'" class="text-2xl">⚠️</span>
                    <span v-else-if="toast.type === 'info'" class="text-2xl">ℹ️</span>
                </div>
                <div class="flex-1">
                    <p :class="[
                        'font-semibold',
                        toast.type === 'success' ? 'text-base' : 'text-sm'
                    ]">{{ toast.message }}</p>
                </div>
                <button @click="removeToast(toast.id)"
                    class="flex-shrink-0 ml-3 text-white hover:text-gray-200 transition-colors font-bold">
                    <span class="text-xl">×</span>
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'

const toasts = ref([])
let toastId = 0

// Fonction pour ajouter un toast
function addToast(message, type = 'success', duration = 6000) {
    const id = ++toastId
    const toast = {
        id,
        message,
        type,
        duration
    }

    toasts.value.push(toast)

    // Auto-remove après la durée spécifiée
    setTimeout(() => {
        removeToast(id)
    }, duration)
}

// Fonction pour supprimer un toast
function removeToast(id) {
    const index = toasts.value.findIndex(toast => toast.id === id)
    if (index > -1) {
        toasts.value.splice(index, 1)
    }
}

// Exposer les fonctions globalement
onMounted(() => {
    // Rendre les fonctions disponibles globalement
    window.$toast = {
        success: (message, duration) => addToast(message, 'success', duration),
        error: (message, duration) => addToast(message, 'error', duration),
        warning: (message, duration) => addToast(message, 'warning', duration),
        info: (message, duration) => addToast(message, 'info', duration)
    }
})
</script>

<style scoped>
.toast-enter-active,
.toast-leave-active {
    transition: all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
}

.toast-enter-from {
    opacity: 0;
    transform: translateX(100%) scale(0.8);
}

.toast-leave-to {
    opacity: 0;
    transform: translateX(100%) scale(0.8);
}

.toast-move {
    transition: transform 0.4s ease;
}

@keyframes pulse-once {
    0%, 100% {
        opacity: 1;
    }
    50% {
        opacity: 0.8;
    }
}

.animate-pulse-once {
    animation: pulse-once 2s ease-in-out;
}
</style>
