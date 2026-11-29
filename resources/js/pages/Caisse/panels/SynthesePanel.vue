<template>
    <div class="space-y-5">
        <section class="grid gap-3 lg:grid-cols-3">
            <button
                v-for="action in actions"
                :key="action.onglet"
                type="button"
                class="group flex items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 text-left shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md"
                @click="$emit('naviguer', action.onglet)"
            >
                <span class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl" :class="action.tone">
                        <component :is="action.icone" class="h-5 w-5" />
                    </span>
                    <span>
                        <span class="block text-sm font-bold text-slate-900">{{ action.titre }}</span>
                        <span class="block text-[11px] text-slate-500">{{ action.description }}</span>
                    </span>
                </span>
                <ArrowRight class="h-4 w-4 shrink-0 text-slate-300 transition group-hover:translate-x-1 group-hover:text-indigo-500" />
            </button>
        </section>

        <section class="grid gap-5 xl:grid-cols-3">
            <div class="xl:col-span-2">
                <CaisseMovementTable :mouvements="espace.mouvements.value.slice(0, 8)" :loading="espace.chargement.mouvements" @detail="$emit('detail', $event)" @print="imprimer" />
            </div>

            <aside class="space-y-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <h2 class="text-sm font-bold text-slate-900">Caisses de l’agence</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500">Soldes calculés à partir des mouvements validés</p>
                    <div class="mt-3 space-y-2">
                        <button
                            v-for="caisse in espace.caissesAgence.value"
                            :key="caisse.id"
                            type="button"
                            class="flex w-full items-center justify-between gap-3 rounded-xl border px-3 py-2.5 text-left transition"
                            :class="String(caisse.id) === String(espace.contexte.selection.caisse_id) ? 'border-indigo-300 bg-indigo-50' : 'border-slate-100 hover:border-indigo-200'"
                            @click="espace.definirCaisse(caisse.id)"
                        >
                            <span class="min-w-0">
                                <span class="block truncate text-xs font-bold text-slate-800">{{ caisse.nom }}</span>
                                <span class="block text-[10px] text-slate-400">{{ caisse.type }}</span>
                            </span>
                            <span class="shrink-0 text-xs font-black text-slate-800">{{ formatMontant(caisse.solde_final) }}</span>
                        </button>
                        <p v-if="espace.caissesAgence.value.length === 0" class="py-4 text-center text-xs text-slate-500">Aucune caisse active.</p>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <h2 class="text-sm font-bold text-slate-900">Journal de la caisse</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500">{{ espace.historique.value.length }} mouvement(s) validé(s)</p>
                    <ol class="mt-3 max-h-72 space-y-3 overflow-y-auto border-l-2 border-slate-100 pl-4">
                        <li v-for="entree in espace.historique.value.slice().reverse().slice(0, 12)" :key="entree.id" class="relative">
                            <span
                                class="absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full ring-4 ring-white"
                                :class="entree.impact >= 0 ? 'bg-emerald-500' : 'bg-rose-500'"
                            ></span>
                            <p class="text-xs font-bold text-slate-800">{{ entree.type_libelle }} · {{ formatMontant(entree.montant) }}</p>
                            <p class="truncate text-[11px] text-slate-500">{{ entree.description || entree.reference }}</p>
                            <p class="text-[10px] text-slate-400">{{ entree.date_operation }} → {{ formatMontant(entree.solde_cumule) }}</p>
                        </li>
                        <li v-if="espace.historique.value.length === 0" class="text-xs text-slate-500">Aucune opération validée.</li>
                    </ol>
                </div>
            </aside>
        </section>
    </div>
</template>

<script setup lang="ts">
import CaisseMovementTable from '@/components/caisse/CaisseMovementTable.vue';
import { useCaisseWorkspace } from '@/composables/useCaisseWorkspace';
import { formatMontant } from '@/utils/formatCaisse';
import { getDownloadUrl } from '@/utils/url';
import { ArrowDownLeft, ArrowRight, ArrowUpRight, ClipboardCheck, LockKeyhole } from 'lucide-vue-next';
import { onMounted } from 'vue';

defineEmits<{
    naviguer: [onglet: string];
    detail: [mouvement: any];
}>();

const espace = useCaisseWorkspace();

const actions = [
    { onglet: 'encaissement', titre: 'Encaisser', description: 'Assistant de saisie avec contrôle doublon', icone: ArrowDownLeft, tone: 'bg-emerald-50 text-emerald-600' },
    { onglet: 'decaissement', titre: 'Décaisser', description: 'Solde projeté et contrôle de dépassement', icone: ArrowUpRight, tone: 'bg-rose-50 text-rose-600' },
    { onglet: 'validation', titre: 'Valider', description: `${espace.contexte.nombre_en_attente} opération(s) à décider`, icone: ClipboardCheck, tone: 'bg-amber-50 text-amber-600' },
    { onglet: 'cloture', titre: 'Clôturer', description: 'Rapport du jour et détection des écarts', icone: LockKeyhole, tone: 'bg-indigo-50 text-indigo-600' },
];

function imprimer(mouvement: any): void {
    window.open(getDownloadUrl(`/mouvements-caisse/${mouvement.id}/recu/pdf`), '_blank');
}

onMounted(() => {
    void espace.chargerMouvements(espace.filtresMouvements.value, espace.paginationMouvements.current_page);
    void espace.chargerHistorique();
});
</script>
