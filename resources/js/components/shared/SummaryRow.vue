<template>
    <div class="flex items-start justify-between gap-4 px-4 py-2">
        <div class="min-w-0">
            <p class="text-[11px] font-medium text-slate-500">{{ label }}</p>
            <p v-if="hint" class="mt-0.5 text-[10px] text-slate-400">{{ hint }}</p>
        </div>
        <p class="shrink-0 text-right text-xs font-semibold" :class="valueToneClass">
            <slot>{{ value }}</slot>
        </p>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

type Tone = 'default' | 'strong' | 'success' | 'warning' | 'danger' | 'muted';

const props = withDefaults(
    defineProps<{
        label: string;
        value?: string | number;
        hint?: string;
        tone?: Tone;
    }>(),
    {
        value: '',
        hint: '',
        tone: 'default',
    },
);

const toneClasses: Record<Tone, string> = {
    default: 'text-slate-700',
    strong: 'text-slate-900',
    success: 'text-emerald-600',
    warning: 'text-amber-600',
    danger: 'text-rose-600',
    muted: 'text-slate-400',
};

const valueToneClass = computed(() => toneClasses[props.tone] ?? toneClasses.default);
</script>
