<template>
    <Transition name="modal">
        <div v-if="show" class="fixed inset-0 z-[9999] flex items-center justify-center">
            <!-- Overlay -->
            <div class="absolute inset-0 bg-black bg-opacity-50" @click="fermer"></div>
            
            <!-- Modal -->
            <div class="relative z-10 w-full max-w-2xl rounded-xl bg-white shadow-2xl" @click.stop>
                <!-- Header -->
                <div class="flex items-center justify-between border-b border-gray-200 p-6">
                    <h2 class="text-2xl font-bold text-gray-800">{{ titre }}</h2>
                    <button
                        @click="fermer"
                        class="rounded-lg p-2 text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-700"
                    >
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Content -->
                <div class="max-h-[70vh] overflow-y-auto p-6">
                    <slot></slot>
                </div>

                <!-- Footer -->
                <div class="flex justify-end gap-3 border-t border-gray-200 p-6">
                    <button
                        @click="fermer"
                        class="rounded-lg bg-gray-200 px-6 py-2 font-semibold text-gray-700 transition-colors hover:bg-gray-300"
                    >
                        Fermer
                    </button>
                    <slot name="footer-actions"></slot>
                </div>
            </div>
        </div>
    </Transition>
</template>

<script setup lang="ts">
interface Props {
    show: boolean;
    titre: string;
}

const props = defineProps<Props>();
const emit = defineEmits(['close']);

const fermer = () => {
    emit('close');
};
</script>

<style scoped>
.modal-enter-active,
.modal-leave-active {
    transition: opacity 0.3s ease;
}

.modal-enter-from,
.modal-leave-to {
    opacity: 0;
}

.modal-enter-active .relative,
.modal-leave-active .relative {
    transition: transform 0.3s ease;
}

.modal-enter-from .relative,
.modal-leave-to .relative {
    transform: scale(0.9);
}
</style>

