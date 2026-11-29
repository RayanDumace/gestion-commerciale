<template>
    <Teleport to="body">
        <div v-if="mouvement" class="fixed inset-0 z-[9999] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-[2px]" @click="$emit('close')"></div>
            <div class="relative w-full max-w-xl rounded-2xl bg-white shadow-2xl">
                <header class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <p class="text-[11px] font-bold tracking-wider text-amber-600 uppercase">Mouvement en attente</p>
                        <h2 class="mt-1 text-lg font-black text-slate-900">Modifier {{ mouvement.reference || '#' + mouvement.id }}</h2>
                    </div>
                    <button type="button" class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100" @click="$emit('close')">
                        <X class="h-5 w-5" />
                    </button>
                </header>

                <form class="space-y-4 p-5" @submit.prevent="enregistrer">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Montant</label>
                            <input v-model="form.montant" type="number" step="0.01" min="0" required :class="inputClass" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Date opération</label>
                            <input v-model="form.date_operation" type="datetime-local" required :class="inputClass" />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Description</label>
                        <textarea v-model="form.description" rows="3" maxlength="1000" :class="inputClass"></textarea>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Document</label>
                        <input v-model="form.document" type="text" maxlength="255" :class="inputClass" />
                    </div>
                    <p class="rounded-xl bg-slate-50 px-3 py-2 text-[11px] font-semibold text-slate-500">
                        Le mouvement restera en attente : la modification ne sera appliquée au solde qu’après validation.
                    </p>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="button" :class="boutonSecondaire" @click="$emit('close')">Annuler</button>
                        <button type="submit" :class="boutonPrimaire" :disabled="enCours">
                            <Save class="h-4 w-4" />
                            {{ enCours ? 'Enregistrement...' : 'Enregistrer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>

<script setup lang="ts">
import { useCaisseWorkspace } from '@/composables/useCaisseWorkspace';
import { Save, X } from 'lucide-vue-next';
import { reactive, ref, watch } from 'vue';

const props = defineProps<{
    mouvement: any | null;
}>();

const emit = defineEmits<{
    close: [];
}>();

const espace = useCaisseWorkspace();
const inputClass =
    'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100';
const boutonSecondaire =
    'rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-600 transition hover:border-indigo-200 hover:text-indigo-700';
const boutonPrimaire = 'inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-indigo-700 disabled:opacity-40';

const form = reactive({
    montant: '',
    date_operation: '',
    description: '',
    document: '',
});

const enCours = ref(false);

watch(
    () => props.mouvement,
    (mouvement) => {
        if (!mouvement) {
            return;
        }
        form.montant = String(mouvement.montant_brut ?? '');
        form.date_operation = String(mouvement.date_operation || '').replace(' ', 'T').slice(0, 16);
        form.description = String(mouvement.description || '');
        form.document = String(mouvement.document || '');
    },
    { immediate: true },
);

async function enregistrer(): Promise<void> {
    if (!props.mouvement) {
        return;
    }
    enCours.value = true;
    const reussi = await espace.modifierMouvement(props.mouvement.id, {
        montant: Number(form.montant),
        date_operation: form.date_operation,
        description: form.description,
        document: form.document,
    });
    enCours.value = false;
    if (reussi) {
        emit('close');
    }
}
</script>
