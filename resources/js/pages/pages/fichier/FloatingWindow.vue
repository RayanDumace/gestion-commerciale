<!-- components/ui/FloatingWindow.vue -->
<template>
    <div class="fixed top-20 right-10 bg-white shadow-xl border rounded-lg w-[500px] z-50">
        <div class="flex justify-between items-center p-4 border-b bg-green-100 rounded-t-lg">
            <h3 class="font-semibold text-green-800">{{ title }}</h3>
            <button @click="$emit('close')" class="text-red-500 hover:text-red-700">✕</button>
        </div>
        <div class="p-4">
            <component :is="component" />
        </div>
    </div>
</template>

<script setup lang="ts">
defineProps<{
    title: string
    component: any
}>()
defineEmits(['close'])
</script>
