<template>
    <Teleport to="body">
        <div v-if="mouvement" class="fixed inset-0 z-[9999] flex justify-end" @keydown.esc="$emit('close')">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-[2px]" @click="$emit('close')"></div>
            <aside class="relative flex h-full w-full max-w-lg flex-col bg-white shadow-2xl">
                <header class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <p class="text-[11px] font-bold tracking-wider text-indigo-600 uppercase">Détail du mouvement</p>
                        <h2 class="mt-1 font-mono text-lg font-black text-slate-900">{{ mouvement.reference || mouvement.document || '#' + mouvement.id }}</h2>
                    </div>
                    <button type="button" class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" @click="$emit('close')">
                        <X class="h-5 w-5" />
                    </button>
                </header>

                <div class="flex-1 space-y-5 overflow-y-auto px-5 py-5">
                    <div class="rounded-2xl bg-slate-900 p-5 text-white">
                        <div class="flex items-center justify-between gap-3">
                            <span class="rounded-full px-2.5 py-1 text-[10px] font-bold" :class="classeType(mouvement.type)">
                                {{ typeMouvementLabel(mouvement.type) }}
                            </span>
                            <span class="rounded-full px-2.5 py-1 text-[10px] font-bold" :class="classeStatut(mouvement.statut)">
                                {{ statutMouvementLabel(mouvement.statut) }}
                            </span>
                        </div>
                        <p class="mt-4 text-3xl font-black">{{ estEntree(mouvement.type) ? '+' : '−' }} {{ formatMontant(mouvement.montant_brut) }}</p>
                        <p class="mt-1 text-xs text-slate-300">{{ mouvement.description || 'Aucune description' }}</p>
                    </div>

                    <section>
                        <h3 class="mb-3 text-[11px] font-bold tracking-wider text-slate-500 uppercase">Informations</h3>
                        <dl class="grid grid-cols-2 gap-3">
                            <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                                <dt class="text-[10px] font-bold text-slate-400 uppercase">Date</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-800">{{ mouvement.date }} · {{ mouvement.heure }}</dd>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                                <dt class="text-[10px] font-bold text-slate-400 uppercase">Document</dt>
                                <dd class="mt-1 font-mono text-xs font-semibold text-indigo-700">{{ mouvement.document || '—' }}</dd>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                                <dt class="text-[10px] font-bold text-slate-400 uppercase">Caisse</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-800">
                                    {{ mouvement.caisse }}<span v-if="mouvement.caisse_destination"> → {{ mouvement.caisse_destination }}</span>
                                </dd>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                                <dt class="text-[10px] font-bold text-slate-400 uppercase">Caissier</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-800">{{ mouvement.caissier }}</dd>
                            </div>
                            <div v-if="mouvement.motif" class="col-span-2 rounded-xl border border-amber-100 bg-amber-50/60 p-3">
                                <dt class="text-[10px] font-bold text-amber-500 uppercase">Motif</dt>
                                <dd class="mt-1 text-sm font-semibold text-amber-900">{{ mouvement.motif }}</dd>
                            </div>
                        </dl>
                    </section>

                    <section>
                        <h3 class="mb-3 text-[11px] font-bold tracking-wider text-slate-500 uppercase">Suivi</h3>
                        <ol class="space-y-3 border-l-2 border-slate-100 pl-4">
                            <li class="relative">
                                <span class="absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full bg-indigo-500 ring-4 ring-white"></span>
                                <p class="text-xs font-bold text-slate-800">Opération enregistrée</p>
                                <p class="text-[11px] text-slate-500">{{ mouvement.date }} à {{ mouvement.heure }}</p>
                            </li>
                            <li v-if="mouvement.modified_at" class="relative">
                                <span class="absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full bg-amber-500 ring-4 ring-white"></span>
                                <p class="text-xs font-bold text-slate-800">Dernière modification</p>
                                <p class="text-[11px] text-slate-500">{{ mouvement.modified_at }} par {{ mouvement.modified_by || 'utilisateur inconnu' }}</p>
                            </li>
                            <li class="relative">
                                <span
                                    class="absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full ring-4 ring-white"
                                    :class="estEnAttente(mouvement.statut) ? 'bg-amber-400' : estValide(mouvement.statut) ? 'bg-emerald-500' : 'bg-rose-500'"
                                ></span>
                                <p class="text-xs font-bold text-slate-800">{{ statutMouvementLabel(mouvement.statut) }}</p>
                                <p class="text-[11px] text-slate-500">Statut actuel du mouvement</p>
                            </li>
                        </ol>
                    </section>

                    <div v-if="estEnAttente(mouvement.statut)" class="rounded-xl border border-slate-200 p-3">
                        <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Motif de rejet</label>
                        <input v-model="motif" type="text" placeholder="Obligatoire pour un rejet" :class="inputClass" />
                    </div>
                </div>

                <footer class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 px-5 py-4">
                    <button type="button" :class="boutonSecondaire" @click="imprimer">
                        <Printer class="h-4 w-4" />
                        Reçu PDF
                    </button>
                    <button
                        v-if="estEnAttente(mouvement.statut)"
                        type="button"
                        :class="boutonSecondaire"
                        @click="$emit('edit', mouvement)"
                    >
                        <Pencil class="h-4 w-4" />
                        Modifier
                    </button>
                    <button v-if="estEnAttente(mouvement.statut)" type="button" :class="boutonRouge" :disabled="!motif.trim() || enCours" @click="decider('rejete')">
                        Rejeter
                    </button>
                    <button v-if="estEnAttente(mouvement.statut)" type="button" :class="boutonVert" :disabled="enCours" @click="decider('valide')">
                        <Check class="h-4 w-4" />
                        Valider
                    </button>
                </footer>
            </aside>
        </div>
    </Teleport>
</template>

<script setup lang="ts">
import { useCaisseWorkspace } from '@/composables/useCaisseWorkspace';
import { getDownloadUrl } from '@/utils/url';
import { classeStatut, classeType, estEnAttente, estEntree, estValide, formatMontant, statutMouvementLabel, typeMouvementLabel } from '@/utils/formatCaisse';
import { Check, Pencil, Printer, X } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{
    mouvement: any | null;
}>();

const emit = defineEmits<{
    close: [];
    edit: [mouvement: any];
}>();

const espace = useCaisseWorkspace();
const inputClass =
    'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100';
const boutonSecondaire =
    'inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition hover:border-indigo-200 hover:text-indigo-700';
const boutonVert = 'inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-emerald-700 disabled:opacity-40';
const boutonRouge = 'inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-rose-700 disabled:opacity-40';

const motif = ref('');
const enCours = ref(false);

function imprimer(): void {
    if (props.mouvement?.id) {
        window.open(getDownloadUrl(`/mouvements-caisse/${props.mouvement.id}/recu/pdf`), '_blank');
    }
}

async function decider(statut: 'valide' | 'rejete'): Promise<void> {
    if (!props.mouvement) {
        return;
    }
    enCours.value = true;
    const reussi = await espace.deciderMouvement(props.mouvement.id, statut, motif.value.trim() || undefined);
    enCours.value = false;
    if (reussi) {
        motif.value = '';
        emit('close');
    }
}
</script>
