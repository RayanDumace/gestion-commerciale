<template>
    <AppLayout title="Paramètres Généraux">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Paramètres Généraux
            </h2>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <ParametresGeneraux />
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import AppLayout from '@/layouts/AppLayout.vue';
import ParametresGeneraux from '@/components/viewsExSafe/ParametresGeneraux.vue';
</script>
