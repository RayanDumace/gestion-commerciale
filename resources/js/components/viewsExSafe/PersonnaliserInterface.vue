<script setup lang="ts">
import ModuleBientotDisponible from '@/components/ui/ModuleBientotDisponible.vue';

withDefaults(defineProps<{ title?: string }>(), {
    title: 'Personnaliser interface',
});
</script>

<template>
    <ModuleBientotDisponible :titre="title" description="Le choix du thème, des couleurs et des options d’affichage sera disponible prochainement." />
</template>
