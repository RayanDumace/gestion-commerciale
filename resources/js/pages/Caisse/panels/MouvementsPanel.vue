<template>
    <div class="space-y-5">
        <CaisseFilterBar
            :model-value="filtres"
            :mouvements="espace.mouvements.value"
            :total="espace.paginationMouvements.total"
            @update:model-value="appliquerFiltres"
        />

        <section class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
            <div>
                <p class="text-sm font-bold text-slate-900">Tous les mouvements</p>
                <p class="text-[11px] text-slate-500">Les filtres sont appliqués au serveur, les exports reprennent exactement la sélection.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button v-for="format in ['csv', 'xlsx', 'pdf']" :key="format" type="button" :class="boutonSecondaire" :disabled="espace.chargement.mouvements" @click="exporter(format)">
                    <Download class="h-4 w-4" />
                    {{ format.toUpperCase() }}
                </button>
            </div>
        </section>

        <CaisseMovementTable
            :mouvements="espace.mouvements.value"
            :loading="espace.chargement.mouvements"
            :pagination="espace.paginationMouvements"
            @detail="mouvementSelectionne = $event"
            @print="imprimer"
            @edit="mouvementAEditer = $event"
            @update:page="charger"
        />

        <CaisseMovementDrawer :mouvement="mouvementSelectionne" @close="mouvementSelectionne = null" @edit="ouvrirEdition" />
        <CaisseEditModal :mouvement="mouvementAEditer" @close="mouvementAEditer = null" />
    </div>
</template>

<script setup lang="ts">
import CaisseEditModal from '@/components/caisse/CaisseEditModal.vue';
import CaisseFilterBar from '@/components/caisse/CaisseFilterBar.vue';
import CaisseMovementDrawer from '@/components/caisse/CaisseMovementDrawer.vue';
import CaisseMovementTable from '@/components/caisse/CaisseMovementTable.vue';
import { useCaisseWorkspace } from '@/composables/useCaisseWorkspace';
import { getDownloadUrl } from '@/utils/url';
import { Download } from 'lucide-vue-next';
import { onMounted, reactive, ref, watch } from 'vue';

const espace = useCaisseWorkspace();
const boutonSecondaire =
    'inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition hover:border-indigo-200 hover:text-indigo-700 disabled:opacity-40';

const filtres = reactive<Record<string, any>>({
    recherche: '',
    type_mouvement: '',
    statut: '',
    date_debut: '',
    date_fin: '',
    montant_min: '',
    montant_max: '',
});

const mouvementSelectionne = ref<any>(null);
const mouvementAEditer = ref<any>(null);

function appliquerFiltres(nouveauxFiltres: Record<string, any>): void {
    Object.keys(filtres).forEach((cle) => delete filtres[cle]);
    Object.assign(filtres, nouveauxFiltres);
    void charger(1);
}

function paramsServeur(): Record<string, any> {
    const params: Record<string, any> = {};
    if (filtres.recherche) params.document = filtres.recherche;
    if (filtres.type_mouvement) params.type_mouvement = filtres.type_mouvement;
    if (filtres.statut) params.statut = filtres.statut;
    if (filtres.date_debut) params.date_debut = filtres.date_debut;
    if (filtres.date_fin) params.date_fin = filtres.date_fin;
    if (filtres.montant_min !== '') params.montant_min = filtres.montant_min;
    if (filtres.montant_max !== '') params.montant_max = filtres.montant_max;
    return params;
}

async function charger(page = 1): Promise<void> {
    await espace.chargerMouvements(paramsServeur(), page);
}

watch(
    () => espace.contexte.selection.caisse_id,
    () => void charger(1),
);
onMounted(() => void charger(espace.paginationMouvements.current_page));

function exporter(format: string): void {
    const params = new URLSearchParams();
    Object.entries(paramsServeur()).forEach(([cle, valeur]) => params.append(cle, String(valeur)));
    if (espace.contexte.selection.caisse_id) {
        params.append('caisse_id', String(espace.contexte.selection.caisse_id));
    }
    window.open(getDownloadUrl(`/mouvements-caisse/export/${format}?${params.toString()}`), '_blank');
}

function imprimer(mouvement: any): void {
    window.open(getDownloadUrl(`/mouvements-caisse/${mouvement.id}/recu/pdf`), '_blank');
}

function ouvrirEdition(mouvement: any): void {
    mouvementSelectionne.value = null;
    mouvementAEditer.value = mouvement;
}
</script>
