<script setup lang="ts">
import ModuleBientotDisponible from '@/components/ui/ModuleBientotDisponible.vue';

withDefaults(defineProps<{ title?: string }>(), {
    title: 'Annuler pont',
});
</script>

<template>
    <ModuleBientotDisponible
        :titre="title"
        description="La consultation et l’annulation des ponts comptables générés seront disponibles prochainement."
    />
</template>
