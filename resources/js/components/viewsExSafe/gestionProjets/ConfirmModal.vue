<template>
    <div class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm" @click.self="$emit('cancel')">
        <div class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5">
            <div class="p-6">
                <div class="flex items-start gap-4">
                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl ring-1"
                        :class="danger ? 'bg-rose-50 text-rose-600 ring-rose-100' : 'bg-emerald-50 text-emerald-600 ring-emerald-100'"
                    >
                        <AlertTriangle v-if="danger" class="h-6 w-6" />
                        <CheckCircle2 v-else class="h-6 w-6" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-lg font-black tracking-tight text-slate-900">{{ title }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-500">{{ message }}</p>
                    </div>
                    <button type="button" class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" aria-label="Fermer" @click="$emit('cancel')">
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <div v-if="requireMotif" class="mt-5">
                    <label class="mb-1.5 block text-[10px] font-black tracking-wider text-slate-500 uppercase" for="confirm-motif">
                        Motif <span class="text-rose-500">*</span>
                    </label>
                    <textarea
                        id="confirm-motif"
                        v-model="motif"
                        rows="3"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        placeholder="Indiquez la raison de cette action (5 caractères minimum)"
                    ></textarea>
                    <p v-if="erreur" class="mt-1.5 text-[11px] font-bold text-rose-600">{{ erreur }}</p>
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-3">
                <button
                    type="button"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
                    @click="$emit('cancel')"
                >
                    Annuler
                </button>
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-sm font-black text-white shadow-sm transition hover:-translate-y-0.5"
                    :class="danger ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700'"
                    @click="confirmer"
                >
                    <component :is="danger ? AlertTriangle : CheckCircle2" class="h-4 w-4" />
                    {{ confirmLabel }}
                </button>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { AlertTriangle, CheckCircle2, X } from 'lucide-vue-next';

const props = withDefaults(
    defineProps<{
        title: string;
        message: string;
        confirmLabel?: string;
        requireMotif?: boolean;
        danger?: boolean;
    }>(),
    {
        confirmLabel: 'Confirmer',
        requireMotif: false,
        danger: false,
    }
);

const emit = defineEmits<{
    confirm: [motif: string];
    cancel: [];
}>();

const motif = ref('');
const erreur = ref('');

function confirmer(): void {
    if (props.requireMotif && motif.value.trim().length < 5) {
        erreur.value = 'Le motif doit contenir au moins 5 caractères.';
        return;
    }

    emit('confirm', motif.value.trim());
}
</script>
