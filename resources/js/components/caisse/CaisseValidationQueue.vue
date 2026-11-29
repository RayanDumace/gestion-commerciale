<template>
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
            <div class="flex items-center gap-2.5">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100">
                    <ClipboardCheck class="h-4 w-4" />
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">File de validation</h2>
                    <p class="text-[11px] text-slate-500">{{ mouvements.length }} opération(s) en attente de décision</p>
                </div>
            </div>
            <button type="button" class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 hover:text-indigo-800" @click="$emit('actualiser')">
                <RefreshCw class="h-3.5 w-3.5" />
                Actualiser la file
            </button>
        </header>

        <div class="flex flex-wrap items-end gap-3 border-b border-slate-100 bg-slate-50/60 px-4 py-3">
            <div class="min-w-[220px] flex-1">
                <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Motif de rejet (obligatoire)</label>
                <input v-model="motifRejet" type="text" placeholder="Ex. pièce justificative manquante" :class="inputClass" />
            </div>
            <button type="button" :class="boutonVert" :disabled="selection.length === 0 || traitement" @click="deciderGroupe('valide')">
                <Check class="h-4 w-4" />
                Valider la sélection ({{ selection.length }})
            </button>
            <button type="button" :class="boutonRouge" :disabled="selection.length === 0 || traitement || !motifRejet.trim()" @click="deciderGroupe('rejete')">
                <X class="h-4 w-4" />
                Rejeter la sélection
            </button>
        </div>

        <div v-if="chargement" class="p-10 text-center">
            <LoaderCircle class="mx-auto h-6 w-6 animate-spin text-indigo-500" />
        </div>
        <div v-else-if="mouvements.length === 0" class="p-10 text-center text-sm text-slate-500">
            Aucune opération en attente pour la caisse sélectionnée.
        </div>
        <div v-else-if="mouvements.length > 0" class="divide-y divide-slate-100">
            <article v-for="mouvement in mouvements" :key="mouvement.id" class="flex flex-wrap items-center gap-3 px-4 py-3">
                <input
                    type="checkbox"
                    class="h-4 w-4 rounded border-slate-300 text-indigo-600"
                    :checked="selection.includes(mouvement.id)"
                    @change="basculer(mouvement.id)"
                />
                <button type="button" class="min-w-[180px] flex-1 text-left" @click="$emit('detail', mouvement)">
                    <p class="font-mono text-xs font-bold text-indigo-700">{{ mouvement.reference || mouvement.document || 'Mouvement ' + mouvement.id }}</p>
                    <p class="truncate text-xs text-slate-600">{{ mouvement.description || '—' }}</p>
                    <p class="text-[11px] text-slate-400">{{ mouvement.date }} {{ mouvement.heure }} · {{ mouvement.caisse }} · {{ mouvement.caissier }}</p>
                </button>
                <span class="rounded-full px-2.5 py-1 text-[10px] font-bold" :class="classeType(mouvement.type)">
                    {{ typeMouvementLabel(mouvement.type) }}
                </span>
                <span class="text-sm font-black text-slate-800">{{ formatMontant(mouvement.montant_brut) }}</span>
                <div class="flex items-center gap-1">
                    <button type="button" class="rounded-lg bg-emerald-50 p-2 text-emerald-600 transition hover:bg-emerald-100" title="Valider" @click="deciderUn(mouvement, 'valide')">
                        <Check class="h-4 w-4" />
                    </button>
                    <button
                        type="button"
                        class="rounded-lg bg-rose-50 p-2 text-rose-600 transition hover:bg-rose-100 disabled:opacity-40"
                        :disabled="!motifRejet.trim()"
                        title="Rejeter (renseigner d’abord le motif)"
                        @click="deciderUn(mouvement, 'rejete')"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>
            </article>
        </div>
        <PaginationSimple :pagination="pagination" label="opération(s)" :disabled="chargement" @change="$emit('change', $event)" />
    </section>
</template>

<script setup lang="ts">
import PaginationSimple from '@/components/ui/PaginationSimple.vue';
import { useCaisseWorkspace } from '@/composables/useCaisseWorkspace';
import { classeType, formatMontant, typeMouvementLabel } from '@/utils/formatCaisse';
import { Check, ClipboardCheck, LoaderCircle, RefreshCw, X } from 'lucide-vue-next';
import { ref } from 'vue';

withDefaults(
    defineProps<{
        mouvements: any[];
        chargement?: boolean;
        pagination?: {
            current_page: number;
            last_page: number;
            per_page: number;
            total: number;
            from: number | null;
            to: number | null;
        } | null;
    }>(),
    { chargement: false, pagination: null },
);

defineEmits<{
    detail: [mouvement: any];
    actualiser: [];
    change: [page: number];
}>();

const espace = useCaisseWorkspace();
const inputClass =
    'w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm outline-none transition focus:border-rose-400 focus:ring-2 focus:ring-rose-100';
const boutonVert = 'inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-40';
const boutonRouge = 'inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-3 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-rose-700 disabled:opacity-40';

const selection = ref<Array<string | number>>([]);
const motifRejet = ref('');
const traitement = ref(false);

function basculer(id: string | number): void {
    const index = selection.value.indexOf(id);
    if (index >= 0) {
        selection.value.splice(index, 1);
    } else {
        selection.value.push(id);
    }
}

async function deciderUn(mouvement: any, statut: 'valide' | 'rejete'): Promise<void> {
    traitement.value = true;
    await espace.deciderMouvement(mouvement.id, statut, motifRejet.value.trim() || undefined);
    traitement.value = false;
}

async function deciderGroupe(statut: 'valide' | 'rejete'): Promise<void> {
    traitement.value = true;
    await espace.deciderGroupe(selection.value, statut, motifRejet.value.trim() || undefined);
    selection.value = [];
    traitement.value = false;
}
</script>
