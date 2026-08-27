<template>
    <AppLayout title="Écritures Comptables">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Écritures Comptables
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <EcrituresComptables />
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import AppLayout from '@/layouts/AppLayout.vue'
import EcrituresComptables from '@/components/viewsExSafe/EcrituresComptables.vue'
</script>