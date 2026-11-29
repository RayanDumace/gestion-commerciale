<template>
    <div class="min-h-full bg-slate-50">
        <div class="@container mx-auto w-full max-w-[1600px]" :class="compact ? 'px-3 py-2.5 lg:px-4 lg:py-3' : 'px-4 py-4 lg:px-6 lg:py-5'">
            <header class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" :class="compact ? 'p-3 lg:p-4' : 'p-4 lg:p-5'">
                    <div class="flex min-w-0 items-start gap-3">
                        <div
                            class="flex shrink-0 items-center justify-center rounded-xl font-semibold ring-1 ring-inset"
                            :class="[iconToneClass, compact ? 'h-8 w-8 text-sm' : 'h-9 w-9 text-base']"
                        >
                            <slot name="icon">📄</slot>
                        </div>
                        <div class="min-w-0">
                            <p v-if="eyebrow" class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">
                                {{ eyebrow }}
                            </p>
                            <h1 class="mt-0.5 truncate text-lg font-bold text-slate-900 lg:text-xl">{{ title }}</h1>
                            <p v-if="subtitle" class="mt-0.5 text-xs leading-4 text-slate-500">{{ subtitle }}</p>
                        </div>
                    </div>
                    <div v-if="$slots.actions" class="flex shrink-0 flex-wrap items-center gap-2">
                        <slot name="actions" />
                    </div>
                </div>
                <div
                    v-if="$slots.meta"
                    class="border-t border-slate-100 bg-slate-50/70"
                    :class="compact ? 'px-3 py-2 lg:px-4' : 'px-4 py-2.5 lg:px-5'"
                >
                    <slot name="meta" />
                </div>
            </header>

            <div class="grid grid-cols-1 items-start @xl:grid-cols-[minmax(0,1fr)_340px]" :class="compact ? 'mt-3 gap-3' : 'mt-4 gap-4'">
                <div class="min-w-0" :class="compact ? 'space-y-3' : 'space-y-4'">
                    <slot />
                </div>

                <aside v-if="$slots.summary" class="min-w-0 space-y-3 @xl:sticky @xl:top-4">
                    <slot name="summary" />
                </aside>
            </div>

            <div
                v-if="$slots.footer"
                class="sticky bottom-0 z-30 mt-3 border-t border-slate-200 bg-white/95 backdrop-blur"
                :class="compact ? '-mx-3 px-3 py-2 lg:-mx-4 lg:px-4' : '-mx-4 px-4 py-2.5 lg:-mx-6 lg:px-6'"
            >
                <div class="mx-auto flex w-full max-w-[1600px] flex-wrap items-center justify-end gap-3">
                    <slot name="footer" />
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

type Tone = 'blue' | 'emerald' | 'rose' | 'amber' | 'indigo' | 'slate';

const props = withDefaults(
    defineProps<{
        title: string;
        subtitle?: string;
        eyebrow?: string;
        tone?: Tone;
        compact?: boolean;
    }>(),
    {
        subtitle: '',
        eyebrow: '',
        tone: 'blue',
        compact: false,
    },
);

const toneClasses: Record<Tone, string> = {
    blue: 'bg-blue-50 text-blue-600 ring-blue-100',
    emerald: 'bg-emerald-50 text-emerald-600 ring-emerald-100',
    rose: 'bg-rose-50 text-rose-600 ring-rose-100',
    amber: 'bg-amber-50 text-amber-600 ring-amber-100',
    indigo: 'bg-indigo-50 text-indigo-600 ring-indigo-100',
    slate: 'bg-slate-100 text-slate-600 ring-slate-200',
};

const iconToneClass = computed(() => toneClasses[props.tone] ?? toneClasses.blue);
</script>
