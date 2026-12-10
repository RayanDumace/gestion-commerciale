<script setup lang="ts">
import { getDownloadUrl } from '@/utils/url';
import { BookOpen, Check, Download, FileText, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

type ExportType = 'clients' | 'fournisseurs';
type ExportFormat = 'pdf' | 'csv';
type ExportMode = 'liste' | 'auxiliaire';

const props = withDefaults(
    defineProps<{
        show: boolean;
        type: ExportType;
        filters?: Record<string, unknown>;
    }>(),
    {
        filters: () => ({}),
    },
);

const emit = defineEmits<{
    close: [];
}>();

const format = ref<ExportFormat>('pdf');
const mode = ref<ExportMode>('auxiliaire');
const inclureInactifs = ref(false);
const inclureSoldeZero = ref(true);
const avecSoldes = ref(true);
const ventilation = ref(true);

watch(
    () => props.show,
    (visible) => {
        if (visible) {
            withSoldesForce();
        }
    },
);

watch(mode, () => {
    withSoldesForce();
});

function withSoldesForce(): void {
    if (mode.value === 'auxiliaire') {
        avecSoldes.value = true;
    }
}

const formatOptions: { value: ExportFormat; label: string; description: string }[] = [
    { value: 'pdf', label: 'PDF', description: 'Document paginé prêt à imprimer' },
    { value: 'csv', label: 'CSV', description: 'Tableur compatible Excel' },
];

const libelleTiers = computed(() => (props.type === 'clients' ? 'clients' : 'fournisseurs'));

const libellesFiltres: Record<string, string> = {
    nom: 'Recherche',
    recherche: 'Recherche',
    search: 'Recherche',
    type: 'Type',
    categorie: 'Catégorie',
    code: 'Code',
    statut: 'Statut',
    ville_id: 'Ville',
    date_creation: 'Date de création',
    tva: 'TVA',
    precompte: 'Précompte',
};

const filtresActifs = computed(() => {
    const actifs = new Set<string>();

    Object.entries(props.filters ?? {}).forEach(([cle, valeur]) => {
        if (cle === 'afficher_tous' || valeur === '' || valeur === null || valeur === undefined || valeur === false) {
            return;
        }

        actifs.add(libellesFiltres[cle] ?? cle);
    });

    return Array.from(actifs);
});

const texteExporter = computed(() => `Exporter en ${format.value.toUpperCase()}`);

function exporter(): void {
    const params = new URLSearchParams();

    Object.entries(props.filters ?? {}).forEach(([cle, valeur]) => {
        if (cle === 'afficher_tous' || valeur === '' || valeur === null || valeur === undefined || valeur === false) {
            return;
        }

        params.set(cle, String(valeur));
    });

    params.set('mode', mode.value);
    params.set('inclure_inactifs', inclureInactifs.value ? '1' : '0');
    params.set('inclure_solde_zero', inclureSoldeZero.value ? '1' : '0');
    params.set('avec_soldes', avecSoldes.value ? '1' : '0');
    params.set('ventilation', ventilation.value ? '1' : '0');

    window.open(getDownloadUrl(`/export/plan-tiers/${props.type}.${format.value}?${params.toString()}`), '_blank');
    emit('close');
}
</script>

<template>
    <Teleport to="body">
        <div
            v-if="show"
            class="fixed inset-0 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
            style="z-index: 100000"
            role="dialog"
            aria-modal="true"
            aria-labelledby="plan-tiers-export-title"
            @click.self="emit('close')"
            @keydown.esc="emit('close')"
        >
            <div
                class="relative max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white shadow-2xl ring-1 shadow-slate-900/10 ring-slate-200/60"
            >
                <div class="flex items-start gap-3 border-b border-slate-100 px-6 py-5">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                        <BookOpen class="h-5 w-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 id="plan-tiers-export-title" class="text-lg font-semibold text-slate-800">Exporter le plan tiers</h2>
                        <p class="mt-1 text-sm text-slate-500">État auxiliaire des {{ libelleTiers }} rattaché aux comptes collectifs SYSCOHADA.</p>
                    </div>
                    <button
                        type="button"
                        class="rounded-xl p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Fermer"
                        @click="emit('close')"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <div class="space-y-5 px-6 py-5">
                    <div class="rounded-2xl border border-indigo-100 bg-indigo-50/60 p-3.5">
                        <p class="text-[11px] font-semibold tracking-wide text-indigo-700 uppercase">Filtres repris de l’écran</p>
                        <p v-if="!filtresActifs.length" class="mt-1 text-xs text-indigo-900/70">
                            Aucun filtre actif : l’export portera sur l’ensemble des {{ libelleTiers }}.
                        </p>
                        <div v-else class="mt-2 flex flex-wrap gap-1.5">
                            <span
                                v-for="filtre in filtresActifs"
                                :key="filtre"
                                class="rounded-full bg-white px-2.5 py-1 text-[11px] font-medium text-indigo-700 ring-1 ring-indigo-200/70"
                            >
                                {{ filtre }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <p class="mb-2 text-xs font-semibold text-slate-600">Format du fichier</p>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                v-for="option in formatOptions"
                                :key="option.value"
                                type="button"
                                class="flex items-start gap-2 rounded-2xl border p-3 text-left transition"
                                :class="
                                    format === option.value
                                        ? 'border-indigo-400 bg-indigo-50/70 ring-2 ring-indigo-100'
                                        : 'border-slate-200 bg-white hover:border-indigo-200'
                                "
                                @click="format = option.value"
                            >
                                <span
                                    class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl"
                                    :class="format === option.value ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-500'"
                                >
                                    <FileText class="h-4 w-4" />
                                </span>
                                <span class="min-w-0">
                                    <span class="flex items-center gap-1.5 text-sm font-semibold text-slate-800">
                                        {{ option.label }}
                                        <Check v-if="format === option.value" class="h-3.5 w-3.5 text-indigo-600" />
                                    </span>
                                    <span class="mt-0.5 block text-[11px] text-slate-500">{{ option.description }}</span>
                                </span>
                            </button>
                        </div>
                    </div>

                    <div>
                        <p class="mb-2 text-xs font-semibold text-slate-600">Type d’état</p>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <button
                                type="button"
                                class="rounded-2xl border p-3 text-left transition"
                                :class="
                                    mode === 'auxiliaire'
                                        ? 'border-indigo-400 bg-indigo-50/70 ring-2 ring-indigo-100'
                                        : 'border-slate-200 bg-white hover:border-indigo-200'
                                "
                                @click="mode = 'auxiliaire'"
                            >
                                <span class="flex items-center gap-1.5 text-sm font-semibold text-slate-800">
                                    État auxiliaire comptable
                                    <Check v-if="mode === 'auxiliaire'" class="h-3.5 w-3.5 text-indigo-600" />
                                </span>
                                <span class="mt-1 block text-[11px] leading-relaxed text-slate-500">
                                    Regroupé par compte collectif (40x / 41x), avec sous-totaux débit, crédit et solde.
                                </span>
                            </button>
                            <button
                                type="button"
                                class="rounded-2xl border p-3 text-left transition"
                                :class="
                                    mode === 'liste'
                                        ? 'border-indigo-400 bg-indigo-50/70 ring-2 ring-indigo-100'
                                        : 'border-slate-200 bg-white hover:border-indigo-200'
                                "
                                @click="mode = 'liste'"
                            >
                                <span class="flex items-center gap-1.5 text-sm font-semibold text-slate-800">
                                    Liste des tiers
                                    <Check v-if="mode === 'liste'" class="h-3.5 w-3.5 text-indigo-600" />
                                </span>
                                <span class="mt-1 block text-[11px] leading-relaxed text-slate-500">
                                    Annuaire des tiers avec fiche, compte collectif et solde optionnel.
                                </span>
                            </button>
                        </div>
                    </div>

                    <div class="space-y-2 rounded-2xl border border-slate-200 bg-slate-50/60 p-3">
                        <p class="text-xs font-semibold text-slate-600">Contenu et filtres de l’export</p>

                        <div class="flex items-start justify-between gap-3 rounded-xl bg-white p-3">
                            <div>
                                <p class="text-sm font-medium text-slate-700">Inclure les tiers inactifs</p>
                                <p class="text-[11px] text-slate-500">Sinon, seuls les tiers actifs sont exportés.</p>
                            </div>
                            <button
                                type="button"
                                role="switch"
                                :aria-checked="inclureInactifs"
                                class="relative mt-0.5 inline-flex h-5 w-9 shrink-0 items-center rounded-full transition"
                                :class="inclureInactifs ? 'bg-indigo-600' : 'bg-slate-200'"
                                @click="inclureInactifs = !inclureInactifs"
                            >
                                <span
                                    class="inline-block h-4 w-4 rounded-full bg-white shadow transition"
                                    :class="inclureInactifs ? 'translate-x-4' : 'translate-x-0.5'"
                                ></span>
                            </button>
                        </div>

                        <div class="flex items-start justify-between gap-3 rounded-xl bg-white p-3">
                            <div>
                                <p class="text-sm font-medium text-slate-700">Inclure les tiers à solde zéro</p>
                                <p class="text-[11px] text-slate-500">Conserve les tiers sans mouvement ou totalement soldés.</p>
                            </div>
                            <button
                                type="button"
                                role="switch"
                                :aria-checked="inclureSoldeZero"
                                class="relative mt-0.5 inline-flex h-5 w-9 shrink-0 items-center rounded-full transition"
                                :class="inclureSoldeZero ? 'bg-indigo-600' : 'bg-slate-200'"
                                @click="inclureSoldeZero = !inclureSoldeZero"
                            >
                                <span
                                    class="inline-block h-4 w-4 rounded-full bg-white shadow transition"
                                    :class="inclureSoldeZero ? 'translate-x-4' : 'translate-x-0.5'"
                                ></span>
                            </button>
                        </div>

                        <div class="flex items-start justify-between gap-3 rounded-xl bg-white p-3">
                            <div>
                                <p class="text-sm font-medium text-slate-700">Afficher les soldes et totaux</p>
                                <p class="text-[11px] text-slate-500">
                                    {{
                                        mode === 'auxiliaire'
                                            ? 'Obligatoire pour un état auxiliaire comptable.'
                                            : 'Ajoute le solde par tiers et le récapitulatif.'
                                    }}
                                </p>
                            </div>
                            <button
                                type="button"
                                role="switch"
                                :aria-checked="avecSoldes"
                                :disabled="mode === 'auxiliaire'"
                                class="relative mt-0.5 inline-flex h-5 w-9 shrink-0 items-center rounded-full transition disabled:cursor-not-allowed disabled:opacity-60"
                                :class="avecSoldes ? 'bg-indigo-600' : 'bg-slate-200'"
                                @click="avecSoldes = !avecSoldes"
                            >
                                <span
                                    class="inline-block h-4 w-4 rounded-full bg-white shadow transition"
                                    :class="avecSoldes ? 'translate-x-4' : 'translate-x-0.5'"
                                ></span>
                            </button>
                        </div>

                        <div class="flex items-start justify-between gap-3 rounded-xl bg-white p-3">
                            <div>
                                <p class="text-sm font-medium text-slate-700">Ventilation par compte collectif</p>
                                <p class="text-[11px] text-slate-500">Ajoute les sous-totaux et le contrôle d’égalité par compte 40x / 41x.</p>
                            </div>
                            <button
                                type="button"
                                role="switch"
                                :aria-checked="ventilation"
                                class="relative mt-0.5 inline-flex h-5 w-9 shrink-0 items-center rounded-full transition"
                                :class="ventilation ? 'bg-indigo-600' : 'bg-slate-200'"
                                @click="ventilation = !ventilation"
                            >
                                <span
                                    class="inline-block h-4 w-4 rounded-full bg-white shadow transition"
                                    :class="ventilation ? 'translate-x-4' : 'translate-x-0.5'"
                                ></span>
                            </button>
                        </div>
                    </div>

                    <p class="rounded-xl bg-amber-50 px-3 py-2 text-[11px] leading-relaxed text-amber-700 ring-1 ring-amber-100">
                        Le CSV utilise le point-virgule et les dates au format JJ/MM/AAAA. Le PDF est généré en paysage avec les informations légales
                        de la société.
                    </p>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                        @click="emit('close')"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-700"
                        @click="exporter"
                    >
                        <Download class="h-4 w-4" />
                        {{ texteExporter }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
