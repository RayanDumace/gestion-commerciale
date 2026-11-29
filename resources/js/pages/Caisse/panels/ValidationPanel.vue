<template>
    <div class="space-y-5">
        <section class="grid gap-3 sm:grid-cols-3">
            <article class="rounded-2xl border border-amber-200 bg-amber-50 p-4">
                <p class="text-[11px] font-bold tracking-wider text-amber-700 uppercase">En attente</p>
                <p class="mt-1 text-3xl font-black text-amber-900">{{ espace.fileValidation.value.length }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-[11px] font-bold tracking-wider text-slate-500 uppercase">Montant soumis</p>
                <p class="mt-1 text-xl font-black text-slate-900">{{ formatMontant(montantTotal) }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-[11px] font-bold tracking-wider text-slate-500 uppercase">Droits</p>
                <p class="mt-1 text-sm font-bold" :class="espace.peutSuperviser.value ? 'text-emerald-700' : 'text-slate-700'">
                    {{ espace.peutSuperviser.value ? 'Validation autorisée' : 'Validation par le superviseur' }}
                </p>
            </article>
        </section>

        <CaisseValidationQueue
            :mouvements="espace.fileValidation.value"
            :chargement="espace.chargement.validation"
            :pagination="espace.paginationValidation"
            @detail="mouvementSelectionne = $event"
            @actualiser="recharger"
            @change="recharger"
        />

        <CaisseMovementDrawer :mouvement="mouvementSelectionne" @close="mouvementSelectionne = null" @edit="ouvrirEdition" />
        <CaisseEditModal :mouvement="mouvementAEditer" @close="mouvementAEditer = null" />
    </div>
</template>

<script setup lang="ts">
import CaisseEditModal from '@/components/caisse/CaisseEditModal.vue';
import CaisseMovementDrawer from '@/components/caisse/CaisseMovementDrawer.vue';
import CaisseValidationQueue from '@/components/caisse/CaisseValidationQueue.vue';
import { useCaisseWorkspace } from '@/composables/useCaisseWorkspace';
import { formatMontant } from '@/utils/formatCaisse';
import { computed, onMounted, ref, watch } from 'vue';

const espace = useCaisseWorkspace();
const mouvementSelectionne = ref<any>(null);
const mouvementAEditer = ref<any>(null);

const montantTotal = computed(() =>
    espace.fileValidation.value.reduce((somme: number, mouvement: any) => somme + (Number(mouvement.montant_brut) || 0), 0),
);

async function recharger(page = espace.paginationValidation.current_page): Promise<void> {
    await espace.chargerFileValidation(page);
}

function ouvrirEdition(mouvement: any): void {
    mouvementSelectionne.value = null;
    mouvementAEditer.value = mouvement;
}

watch(
    () => espace.contexte.selection.caisse_id,
    () => void recharger(1),
);
onMounted(() => void recharger());
</script>
