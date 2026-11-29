<template>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-4 py-3">
            <div class="min-w-0">
                <h2 class="text-sm font-semibold text-slate-900">{{ title }}</h2>
                <p v-if="subtitle" class="mt-0.5 text-[11px] leading-4 text-slate-500">{{ subtitle }}</p>
            </div>
            <slot name="actions" />
        </div>
        <div class="divide-y divide-slate-100">
            <slot />
        </div>
        <div v-if="$slots.footer" class="border-t border-slate-100 bg-slate-50/60 px-4 py-3">
            <slot name="footer" />
        </div>
    </div>
</template>

<script setup lang="ts">
withDefaults(
    defineProps<{
        title: string;
        subtitle?: string;
    }>(),
    {
        subtitle: '',
    },
);
</script>
