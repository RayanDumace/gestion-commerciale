<template>
    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-8">
            <div class="xl:col-span-2">
                <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Recherche</label>
                <div class="relative">
                    <Search class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input v-model="local.recherche" type="search" placeholder="Document ou description" :class="`${inputClass} pl-9`" />
                </div>
            </div>
            <div>
                <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Type</label>
                <select v-model="local.type_mouvement" :class="inputClass">
                    <option value="">Tous les types</option>
                    <option value="encaissement">Encaissements</option>
                    <option value="decaissement">Décaissements</option>
                    <option value="transfert">Transferts</option>
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Statut</label>
                <select v-model="local.statut" :class="inputClass">
                    <option value="">Tous les statuts</option>
                    <option value="valide">Validé</option>
                    <option value="en_attente">En attente</option>
                    <option value="rejete">Rejeté</option>
                    <option value="annule">Annulé</option>
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Montant min.</label>
                <input v-model="local.montant_min" type="number" min="0" step="0.01" placeholder="0" :class="inputClass" />
            </div>
            <div>
                <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Montant max.</label>
                <input v-model="local.montant_max" type="number" min="0" step="0.01" placeholder="Aucun" :class="inputClass" />
            </div>
            <div>
                <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Du</label>
                <input v-model="local.date_debut" type="date" :class="inputClass" />
            </div>
            <div>
                <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Au</label>
                <input v-model="local.date_fin" type="date" :class="inputClass" />
            </div>
        </div>
        <p v-if="erreurMontants" class="mt-2 text-[11px] font-bold text-rose-600">{{ erreurMontants }}</p>
        <div class="mt-3 flex items-center justify-between gap-3 border-t border-slate-100 pt-3">
            <p class="text-[11px] font-semibold text-slate-500">
                {{ nombreResultats }} mouvement(s) au total — {{ totalMontant }} sur la page
            </p>
            <button type="button" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 transition hover:text-indigo-600" @click="reinitialiser">
                <RotateCcw class="h-3.5 w-3.5" />
                Réinitialiser les filtres
            </button>
        </div>
    </section>
</template>

<script setup lang="ts">
import { formatMontant } from '@/utils/formatCaisse';
import { RotateCcw, Search } from 'lucide-vue-next';
import { computed, reactive, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue: Record<string, any>;
        mouvements?: any[];
        total?: number;
    }>(),
    { mouvements: () => [], total: 0 },
);

const emit = defineEmits<{
    'update:modelValue': [value: Record<string, any>];
}>();

const inputClass =
    'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100';

const valeursVides: Record<string, any> = {
    recherche: '',
    type_mouvement: '',
    statut: '',
    date_debut: '',
    date_fin: '',
    montant_min: '',
    montant_max: '',
};

const local = reactive<Record<string, any>>({ ...valeursVides, ...props.modelValue });

let timer: ReturnType<typeof setTimeout> | null = null;
let synchronisation = false;

const erreurMontants = computed(() => {
    const min = String(local.montant_min ?? '').trim();
    const max = String(local.montant_max ?? '').trim();
    if (!min && !max) {
        return '';
    }
    if ((min && Number.isNaN(Number(min))) || (max && Number.isNaN(Number(max)))) {
        return 'Saisissez des montants numériques valides.';
    }
    if ((min && Number(min) < 0) || (max && Number(max) < 0)) {
        return 'Les montants ne peuvent pas être négatifs.';
    }
    if (min && max && Number(min) > Number(max)) {
        return 'Le montant minimum doit être inférieur au montant maximum.';
    }
    return '';
});

watch(
    local,
    () => {
        if (synchronisation || erreurMontants.value) {
            return;
        }
        if (timer) {
            clearTimeout(timer);
        }
        timer = setTimeout(() => emit('update:modelValue', { ...local }), 250);
    },
    { deep: true },
);

watch(
    () => props.modelValue,
    (nouvellesValeurs) => {
        if (JSON.stringify(nouvellesValeurs) === JSON.stringify(local)) {
            return;
        }
        synchronisation = true;
        Object.keys(local).forEach((cle) => delete local[cle]);
        Object.assign(local, valeursVides, nouvellesValeurs);
        queueMicrotask(() => {
            synchronisation = false;
        });
    },
    { deep: true },
);

function reinitialiser(): void {
    synchronisation = true;
    Object.keys(local).forEach((cle) => delete local[cle]);
    Object.assign(local, valeursVides);
    emit('update:modelValue', { ...valeursVides });
    queueMicrotask(() => {
        synchronisation = false;
    });
}

const nombreResultats = computed(() => Number(props.total) || props.mouvements?.length || 0);
const totalMontant = computed(() => {
    const total = (props.mouvements || []).reduce((somme: number, mouvement: any) => somme + (Number(mouvement.montant_brut) || 0), 0);
    return formatMontant(total);
});
</script>
