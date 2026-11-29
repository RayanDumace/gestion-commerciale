<script setup lang="ts">
import ModuleBientotDisponible from '@/components/ui/ModuleBientotDisponible.vue';

withDefaults(defineProps<{ title?: string }>(), {
    title: 'Pont comptable',
});
</script>

<template>
    <ModuleBientotDisponible
        :titre="title"
        description="La génération et le téléchargement des écritures comptables exportées seront disponibles prochainement."
    />
</template>
