<script setup lang="ts">
import { Clock3 } from 'lucide-vue-next';

defineProps<{
    titre: string;
    description: string;
}>();
</script>

<template>
    <div class="flex min-h-full items-center justify-center p-6">
        <div class="w-full max-w-lg rounded-2xl border border-green-200 bg-white p-8 text-center shadow-sm">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-green-100 text-green-700">
                <Clock3 class="h-7 w-7" />
            </div>
            <h1 class="mt-5 text-xl font-bold text-gray-900">{{ titre }}</h1>
            <p class="mt-2 text-sm text-gray-600">Ce module sera bientôt disponible.</p>
            <p class="mt-4 rounded-lg bg-gray-50 p-3 text-sm text-gray-600">{{ description }}</p>
        </div>
    </div>
</template>
