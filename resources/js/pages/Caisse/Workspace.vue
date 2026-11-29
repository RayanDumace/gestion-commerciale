<template>
    <div class="mx-auto w-full" :class="compact ? 'p-1 sm:p-2' : 'max-w-[1600px] p-4 sm:p-6'">
        <header class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-900 text-white shadow-lg">
                    <Wallet class="h-5 w-5" />
                </div>
                <div>
                    <p class="text-[10px] font-bold tracking-[0.2em] text-indigo-600 uppercase">Espace caisse</p>
                    <h1 class="text-xl font-black tracking-tight text-slate-900 sm:text-2xl">Saisie, validation et pilotage</h1>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold text-slate-500">
                <span class="rounded-full bg-slate-100 px-3 py-1.5">Alt + 1 à 6 : changer d’onglet</span>
                <span v-if="espace.contexte.genere_le">Contexte chargé à {{ new Date(espace.contexte.genere_le).toLocaleTimeString('fr-FR') }}</span>
            </div>
        </header>

        <nav class="mb-4 flex gap-1 overflow-x-auto rounded-2xl border border-slate-200 bg-white p-1.5 shadow-sm" aria-label="Navigation caisse">
            <button
                v-for="onglet in onglets"
                :key="onglet.cle"
                type="button"
                class="inline-flex shrink-0 items-center gap-2 rounded-xl px-3 py-2 text-xs font-bold transition sm:px-4"
                :class="ongletActif === onglet.cle ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800'"
                @click="changerOnglet(onglet.cle)"
            >
                <component :is="onglet.icone" class="h-4 w-4" />
                {{ onglet.libelle }}
                <span
                    v-if="onglet.cle === 'validation' && espace.contexte.nombre_en_attente > 0"
                    class="rounded-full px-1.5 py-0.5 text-[10px] font-black"
                    :class="ongletActif === onglet.cle ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-700'"
                >
                    {{ espace.contexte.nombre_en_attente }}
                </span>
            </button>
        </nav>

        <div
            v-if="espace.contexte.aucune_caisse_attribuee"
            class="rounded-2xl border border-amber-200 bg-amber-50 p-6 shadow-sm"
        >
            <div class="flex items-start gap-4">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                    <CircleAlert class="h-5 w-5" />
                </div>
                <div>
                    <h2 class="text-base font-bold text-amber-900">Accès caisse indisponible</h2>
                    <p class="mt-1 text-sm text-amber-800">
                        {{ espace.contexte.message_acces || 'Aucune caisse ne vous est attribuée. Contactez un administrateur pour obtenir un accès.' }}
                    </p>
                </div>
            </div>
        </div>

        <div v-else class="space-y-4">
            <CaisseContextBar />
            <CaisseKpiStrip />

            <SynthesePanel
                v-if="ongletActif === 'synthese'"
                @naviguer="changerOnglet"
                @detail="ouvrirDetail"
            />
            <OperationPanel v-else-if="ongletActif === 'encaissement' || ongletActif === 'decaissement'" :key="ongletActif" :type="ongletActif" />
            <MouvementsPanel v-else-if="ongletActif === 'mouvements'" />
            <ValidationPanel v-else-if="ongletActif === 'validation'" />
            <CloturePanel v-else-if="ongletActif === 'cloture'" />
        </div>

        <CaisseMovementDrawer :mouvement="mouvementSelectionne" @close="mouvementSelectionne = null" />

        <Teleport to="body">
            <transition name="fade">
                <div
                    v-if="notification.visible"
                    class="fixed right-4 bottom-4 z-[10000] flex max-w-sm items-start gap-3 rounded-2xl px-4 py-3 text-white shadow-2xl"
                    :class="notification.type === 'success' ? 'bg-slate-900' : 'bg-rose-600'"
                    role="status"
                >
                    <CircleCheck v-if="notification.type === 'success'" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-400" />
                    <CircleAlert v-else class="mt-0.5 h-4 w-4 shrink-0 text-white" />
                    <p class="text-xs font-semibold">{{ notification.message }}</p>
                    <button type="button" class="ml-2 shrink-0 text-white/60 hover:text-white" @click="fermerNotification()">
                        <X class="h-4 w-4" />
                    </button>
                </div>
            </transition>
        </Teleport>
    </div>
</template>

<script setup lang="ts">
import CaisseContextBar from '@/components/caisse/CaisseContextBar.vue';
import CaisseKpiStrip from '@/components/caisse/CaisseKpiStrip.vue';
import CaisseMovementDrawer from '@/components/caisse/CaisseMovementDrawer.vue';
import { useCaisseWorkspace } from '@/composables/useCaisseWorkspace';
import { useDataRefresh } from '@/composables/useDataRefresh';
import { router } from '@inertiajs/vue3';
import { ArrowDownLeft, ArrowUpRight, CircleAlert, CircleCheck, ClipboardCheck, LayoutDashboard, ListChecks, LockKeyhole, Wallet, X } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import CloturePanel from './panels/CloturePanel.vue';
import MouvementsPanel from './panels/MouvementsPanel.vue';
import OperationPanel from './panels/OperationPanel.vue';
import SynthesePanel from './panels/SynthesePanel.vue';
import ValidationPanel from './panels/ValidationPanel.vue';

const props = withDefaults(
    defineProps<{
        ongletInitial?: string;
        compact?: boolean;
    }>(),
    { ongletInitial: 'synthese', compact: false },
);

const espace = useCaisseWorkspace();
const { ongletActif, notification, chargerContexte, rafraichirTout, fermerNotification } = espace;

const mouvementSelectionne = ref<any>(null);

const onglets = [
    { cle: 'synthese', libelle: 'Synthèse', icone: LayoutDashboard },
    { cle: 'encaissement', libelle: 'Encaisser', icone: ArrowDownLeft },
    { cle: 'decaissement', libelle: 'Décaisser', icone: ArrowUpRight },
    { cle: 'mouvements', libelle: 'Mouvements', icone: ListChecks },
    { cle: 'validation', libelle: 'Validation', icone: ClipboardCheck },
    { cle: 'cloture', libelle: 'Clôture', icone: LockKeyhole },
];

const ongletsAutorises = onglets.map((onglet) => onglet.cle);

function changerOnglet(cle: string): void {
    if (!ongletsAutorises.includes(cle)) {
        return;
    }
    ongletActif.value = cle;
    if (!props.compact) {
        router.visit(`/caisse/${cle}`, { preserveScroll: true, preserveState: true });
    }
}

function ouvrirDetail(mouvement: any): void {
    mouvementSelectionne.value = mouvement;
}

function raccourciClavier(evenement: KeyboardEvent): void {
    if (!evenement.altKey || evenement.ctrlKey || evenement.metaKey) {
        return;
    }
    const cible = evenement.target as HTMLElement | null;
    if (cible && ['INPUT', 'TEXTAREA', 'SELECT'].includes(cible.tagName)) {
        return;
    }
    const index = Number(evenement.key) - 1;
    if (index >= 0 && index < onglets.length) {
        evenement.preventDefault();
        changerOnglet(onglets[index].cle);
    }
}

watch(
    () => props.ongletInitial,
    (nouvelOnglet) => changerOnglet(nouvelOnglet),
);

onMounted(async () => {
    ongletActif.value = ongletsAutorises.includes(props.ongletInitial) ? props.ongletInitial : 'synthese';
    await chargerContexte();
    window.addEventListener('keydown', raccourciClavier);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', raccourciClavier);
});

useDataRefresh(
    ['mouvements-caisse', 'caisses', 'caissiers', 'agences', 'clotures', 'cloture_journalieres'],
    async () => {
        await rafraichirTout();
    },
);
</script>
