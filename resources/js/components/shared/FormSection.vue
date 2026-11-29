<template>
    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm" :class="overflowVisible ? 'overflow-visible' : 'overflow-hidden'">
        <header class="flex items-start justify-between border-b border-slate-100" :class="compact ? 'gap-3 px-3 py-2' : 'gap-4 px-4 py-3'">
            <div class="flex min-w-0 items-start gap-2.5">
                <div
                    class="flex shrink-0 items-center justify-center rounded-lg text-xs font-semibold ring-1 ring-inset"
                    :class="[iconToneClass, compact ? 'h-7 w-7' : 'h-8 w-8']"
                >
                    <slot name="icon">{{ step }}</slot>
                </div>
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold text-slate-900">{{ title }}</h2>
                    <p v-if="description" class="mt-0.5 text-[11px] leading-4 text-slate-500">{{ description }}</p>
                </div>
            </div>
            <div v-if="$slots.actions" class="flex shrink-0 items-center gap-2">
                <slot name="actions" />
            </div>
        </header>
        <div :class="compact ? 'p-3' : 'p-4'">
            <slot />
        </div>
    </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';

type Tone = 'blue' | 'emerald' | 'rose' | 'amber' | 'indigo' | 'purple' | 'slate';

const props = withDefaults(
    defineProps<{
        title: string;
        description?: string;
        tone?: Tone;
        step?: string | number;
        overflowVisible?: boolean;
        compact?: boolean;
    }>(),
    {
        description: '',
        tone: 'blue',
        step: '',
        overflowVisible: false,
        compact: false,
    },
);

const toneClasses: Record<Tone, string> = {
    blue: 'bg-blue-50 text-blue-600 ring-blue-100',
    emerald: 'bg-emerald-50 text-emerald-600 ring-emerald-100',
    rose: 'bg-rose-50 text-rose-600 ring-rose-100',
    amber: 'bg-amber-50 text-amber-600 ring-amber-100',
    indigo: 'bg-indigo-50 text-indigo-600 ring-indigo-100',
    purple: 'bg-purple-50 text-purple-600 ring-purple-100',
    slate: 'bg-slate-100 text-slate-600 ring-slate-200',
};

const iconToneClass = computed(() => toneClasses[props.tone] ?? toneClasses.blue);
</script>
