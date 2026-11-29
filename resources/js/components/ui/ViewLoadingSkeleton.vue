<template>
    <div class="animate-pulse space-y-4 p-2" aria-busy="true" aria-live="polite">
        <div class="flex items-center justify-between gap-4">
            <div class="h-5 w-40 rounded bg-slate-200"></div>
            <div class="h-9 w-28 rounded bg-slate-200"></div>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div v-for="n in 4" :key="n" class="h-16 rounded-lg bg-slate-100"></div>
        </div>

        <div class="space-y-2">
            <div v-for="n in 6" :key="n" class="h-9 rounded bg-slate-100" :class="n % 3 === 0 ? 'w-3/4' : 'w-full'"></div>
        </div>

        <span class="sr-only">Chargement de la fenêtre…</span>
    </div>
</template>
