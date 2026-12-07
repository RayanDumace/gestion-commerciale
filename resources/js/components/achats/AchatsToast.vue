<script setup lang="ts">
import type { ToastState } from './useAchats';

defineProps<{ toast: ToastState }>();
</script>

<template>
    <div
        v-if="toast.show"
        class="fixed top-4 right-4 z-[1200] max-w-sm rounded-xl px-4 py-3 text-sm font-medium shadow-lg"
        :class="
            toast.type === 'success' ? 'bg-emerald-600 text-white' : toast.type === 'warning' ? 'bg-amber-500 text-white' : 'bg-rose-600 text-white'
        "
    >
        {{ toast.message }}
    </div>
</template>
