<script setup lang="ts">
import { ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        show: boolean;
        title: string;
        message?: string;
        details?: string[];
        confirmLabel?: string;
        confirmClass?: string;
        processing?: boolean;
        requireMotif?: boolean;
        motifLabel?: string;
        motif?: string;
    }>(),
    {
        message: '',
        details: () => [],
        confirmLabel: 'Confirmer',
        confirmClass: 'bg-indigo-600 hover:bg-indigo-700',
        processing: false,
        requireMotif: false,
        motifLabel: 'Motif',
        motif: '',
    },
);

const emit = defineEmits<{
    cancel: [];
    confirm: [motif: string];
}>();

const localMotif = ref(props.motif);

watch(
    () => props.show,
    (visible) => {
        if (visible) {
            localMotif.value = props.motif;
        }
    },
);

function confirm(): void {
    emit('confirm', localMotif.value);
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm">
        <div class="w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl ring-1 shadow-slate-900/10 ring-slate-200/60">
            <h3 class="text-lg font-semibold text-slate-800">{{ title }}</h3>
            <p v-if="message" class="mt-2 text-sm text-slate-600">{{ message }}</p>
            <ul v-if="details.length" class="mt-4 max-h-64 space-y-2 overflow-auto rounded-xl bg-slate-50 p-4 text-sm text-slate-600">
                <li v-for="(detail, index) in details" :key="index" class="flex gap-2">
                    <span class="text-slate-400">•</span><span>{{ detail }}</span>
                </li>
            </ul>
            <div v-if="requireMotif" class="mt-4">
                <label class="mb-1 block text-xs font-medium text-slate-600">{{ motifLabel }}</label>
                <textarea
                    v-model="localMotif"
                    rows="3"
                    class="w-full rounded-xl border-slate-200 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                    placeholder="Indiquez le motif..."
                ></textarea>
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" class="rounded-xl border px-4 py-2 text-sm hover:bg-slate-50" :disabled="processing" @click="emit('cancel')">
                    Annuler
                </button>
                <button
                    type="button"
                    class="rounded-xl px-4 py-2 text-sm font-medium text-white disabled:opacity-60"
                    :class="confirmClass"
                    :disabled="processing || (requireMotif && !localMotif.trim())"
                    @click="confirm"
                >
                    {{ processing ? 'Traitement...' : confirmLabel }}
                </button>
            </div>
        </div>
    </div>
</template>
