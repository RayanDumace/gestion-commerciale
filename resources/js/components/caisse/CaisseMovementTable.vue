<template>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[880px] text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                    <tr>
                        <th v-if="selectable" class="w-10 px-4 py-3">
                            <input
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-indigo-600"
                                :checked="mouvementsAffiches.length > 0 && mouvementsAffiches.every((m: any) => selected.includes(m.id))"
                                @change="basculerTous"
                            />
                        </th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Référence / document</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Description</th>
                        <th class="px-4 py-3">Caisse / caissier</th>
                        <th class="px-4 py-3 text-right">Montant</th>
                        <th class="px-4 py-3">Statut</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-if="loading">
                        <td :colspan="selectable ? 9 : 8" class="px-4 py-12 text-center">
                            <LoaderCircle class="mx-auto h-6 w-6 animate-spin text-indigo-500" />
                            <p class="mt-2 text-xs font-semibold text-slate-500">Chargement des mouvements...</p>
                        </td>
                    </tr>
                    <tr v-else-if="mouvementsAffiches.length === 0">
                        <td :colspan="selectable ? 9 : 8" class="px-4 py-12 text-center text-sm text-slate-500">
                            Aucun mouvement ne correspond aux filtres sélectionnés.
                        </td>
                    </tr>
                    <tr
                        v-for="mouvement in mouvementsAffiches"
                        v-else
                        :key="mouvement.id"
                        class="cursor-pointer transition hover:bg-slate-50/80"
                        @click="$emit('detail', mouvement)"
                    >
                        <td v-if="selectable" class="px-4 py-3" @click.stop>
                            <input
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-indigo-600"
                                :checked="selected.includes(mouvement.id)"
                                @change="basculer(mouvement.id)"
                            />
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-800">{{ mouvement.date }}</p>
                            <p class="text-[11px] text-slate-400">{{ mouvement.heure }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-mono text-xs font-semibold text-indigo-700">{{ mouvement.reference || mouvement.document || '—' }}</p>
                            <p v-if="mouvement.document && mouvement.reference !== mouvement.document" class="mt-0.5 text-[11px] text-slate-400">
                                {{ mouvement.document }}
                            </p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-1 text-[10px] font-bold" :class="classeType(mouvement.type)">
                                {{ typeMouvementLabel(mouvement.type) }}
                            </span>
                        </td>
                        <td class="max-w-[260px] px-4 py-3">
                            <p class="truncate text-xs text-slate-600" :title="mouvement.description">
                                {{ mouvement.description || '—' }}
                            </p>
                            <p v-if="mouvement.motif" class="mt-0.5 truncate text-[11px] text-slate-400" :title="mouvement.motif">
                                Motif : {{ mouvement.motif }}
                            </p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-xs font-semibold text-slate-700">{{ mouvement.caisse }}</p>
                            <p class="text-[11px] text-slate-400">{{ mouvement.caissier }}</p>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <span class="text-sm font-black" :class="estEntree(mouvement.type) ? 'text-emerald-700' : 'text-rose-700'">
                                {{ estEntree(mouvement.type) ? '+' : '−' }} {{ formatMontant(mouvement.montant_brut) }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-1 text-[10px] font-bold" :class="classeStatut(mouvement.statut)">
                                {{ statutMouvementLabel(mouvement.statut) }}
                            </span>
                        </td>
                        <td class="px-4 py-3" @click.stop>
                            <div class="flex justify-end gap-1">
                                <button
                                    type="button"
                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600"
                                    title="Voir le détail"
                                    @click="$emit('detail', mouvement)"
                                >
                                    <Eye class="h-4 w-4" />
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-emerald-50 hover:text-emerald-600"
                                    title="Imprimer le reçu"
                                    @click="$emit('print', mouvement)"
                                >
                                    <Printer class="h-4 w-4" />
                                </button>
                                <button
                                    v-if="estEnAttente(mouvement.statut)"
                                    type="button"
                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-amber-50 hover:text-amber-600"
                                    title="Modifier le mouvement en attente"
                                    @click="$emit('edit', mouvement)"
                                >
                                    <Pencil class="h-4 w-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <PaginationSimple :pagination="pagination" label="mouvement(s)" :disabled="loading" @change="$emit('update:page', $event)" />
    </div>
</template>

<script setup lang="ts">
import {
    classeStatut,
    classeType,
    estEnAttente,
    estEntree,
    formatMontant,
    statutMouvementLabel,
    typeMouvementLabel,
} from '@/utils/formatCaisse';
import PaginationSimple from '@/components/ui/PaginationSimple.vue';
import { Eye, LoaderCircle, Pencil, Printer } from 'lucide-vue-next';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        mouvements: any[];
        loading?: boolean;
        selectable?: boolean;
        selected?: Array<string | number>;
        pagination?: {
            current_page: number;
            last_page: number;
            per_page: number;
            total: number;
            from: number | null;
            to: number | null;
        } | null;
    }>(),
    { loading: false, selectable: false, selected: () => [], pagination: null },
);

const emit = defineEmits<{
    detail: [mouvement: any];
    print: [mouvement: any];
    edit: [mouvement: any];
    'update:selected': [ids: Array<string | number>];
    'update:page': [page: number];
}>();

const mouvementsAffiches = computed(() => props.mouvements);

function basculer(id: string | number): void {
    const ids = [...props.selected];
    const index = ids.indexOf(id);
    if (index >= 0) {
        ids.splice(index, 1);
    } else {
        ids.push(id);
    }
    emit('update:selected', ids);
}

function basculerTous(): void {
    const visibles = mouvementsAffiches.value.map((mouvement: any) => mouvement.id);
    const tousSelectionnes = visibles.length > 0 && visibles.every((id: string | number) => props.selected.includes(id));
    emit('update:selected', tousSelectionnes ? [] : visibles);
}
</script>
