<template>
    <Teleport to="body">
        <div
            v-if="modelValue && entree"
            class="fixed inset-0 z-[1200] flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            aria-label="Détails de l'entrée en stock"
            @click.self="close"
        >
            <div class="my-auto w-full max-w-5xl overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/10">
                <!-- Header -->
                <header class="relative overflow-hidden bg-gradient-to-br from-emerald-600 via-emerald-600 to-teal-600 px-6 py-6 text-white">
                    <div class="pointer-events-none absolute -top-16 -right-10 h-44 w-44 rounded-full bg-white/10 blur-2xl"></div>
                    <div class="pointer-events-none absolute -bottom-16 left-10 h-40 w-40 rounded-full bg-emerald-300/20 blur-2xl"></div>

                    <div class="relative flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex min-w-0 items-start gap-4">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/30 ring-inset">
                                <PackagePlus class="h-6 w-6" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold tracking-[0.2em] text-emerald-50/80 uppercase">Gestion de stock</p>
                                <h2 class="mt-1 text-xl font-bold tracking-tight sm:text-2xl">Détails de l’entrée en stock</h2>
                                <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-emerald-50/90">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 ring-1 ring-white/20">
                                        <Hash class="h-3.5 w-3.5" />
                                        <span class="font-semibold">{{ entree.numero || 'N/A' }}</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 ring-1 ring-white/20">
                                        <CalendarDays class="h-3.5 w-3.5" />
                                        <span>{{ formatDateOnly(entree.date_entree || entree.date) }}</span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 self-start">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-inset"
                                :class="statutBadgeClass(entree.statut)"
                            >
                                <span class="h-1.5 w-1.5 rounded-full" :class="statutDotClass(entree.statut)"></span>
                                {{ getStatutLabel(entree.statut) }}
                            </span>
                            <button
                                type="button"
                                @click="close"
                                class="rounded-full p-2 text-emerald-50/90 transition hover:bg-white/15 hover:text-white"
                                aria-label="Fermer"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>
                    </div>
                </header>

                <!-- Body -->
                <div class="max-h-[calc(90vh-180px)] overflow-y-auto bg-slate-50/70 px-6 py-6">
                    <!-- Résumé -->
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex items-center gap-3">
                                <div
                                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"
                                >
                                    <Tag class="h-5 w-5" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Motif</p>
                                    <p class="mt-0.5 truncate text-sm font-semibold text-slate-900">{{ entree.motif || 'N/A' }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                                    <Warehouse class="h-5 w-5" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Agence / Entrepôt</p>
                                    <p class="mt-0.5 truncate text-sm font-semibold text-slate-900">
                                        {{ entree.entrepot?.libelle || getAgenceName(entree.entrepot_id) || 'N/A' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex items-center gap-3">
                                <div
                                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-50 text-violet-600 ring-1 ring-violet-100"
                                >
                                    <Boxes class="h-5 w-5" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Articles</p>
                                    <p class="mt-0.5 text-sm font-semibold text-slate-900">
                                        {{ lignes.length }} ligne{{ lignes.length > 1 ? 's' : '' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100">
                                    <Calculator class="h-5 w-5" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Valeur totale</p>
                                    <p class="mt-0.5 text-sm font-semibold text-slate-900">
                                        {{ formatPrix(totalMontant) }} <span class="text-xs font-medium text-slate-500">FCFA</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 grid gap-6 xl:grid-cols-3">
                        <!-- Informations générales -->
                        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-1">
                            <div class="mb-4 flex items-center gap-2">
                                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                                    <FileText class="h-4 w-4" />
                                </div>
                                <h3 class="text-sm font-semibold text-slate-900">Informations générales</h3>
                            </div>

                            <dl class="space-y-3">
                                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3">
                                    <dt class="text-xs font-medium text-slate-500">N° Bon</dt>
                                    <dd class="text-right font-mono text-sm font-semibold text-slate-900">{{ entree.numero || 'N/A' }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3">
                                    <dt class="text-xs font-medium text-slate-500">Date</dt>
                                    <dd class="text-right text-sm font-medium text-slate-900">
                                        {{ formatDateOnly(entree.date_entree || entree.date) }}
                                    </dd>
                                </div>
                                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3">
                                    <dt class="text-xs font-medium text-slate-500">Motif</dt>
                                    <dd class="text-right text-sm font-medium text-slate-900">{{ entree.motif || 'N/A' }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3">
                                    <dt class="text-xs font-medium text-slate-500">Agence / Entrepôt</dt>
                                    <dd class="text-right text-sm font-medium text-slate-900">
                                        {{ entree.entrepot?.libelle || getAgenceName(entree.entrepot_id) || 'N/A' }}
                                    </dd>
                                </div>
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-xs font-medium text-slate-500">Statut</dt>
                                    <dd>
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset"
                                            :class="statutBadgeClass(entree.statut)"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full" :class="statutDotClass(entree.statut)"></span>
                                            {{ getStatutLabel(entree.statut) }}
                                        </span>
                                    </dd>
                                </div>
                            </dl>
                        </section>

                        <!-- Articles -->
                        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-2">
                            <div class="mb-4 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2">
                                    <div
                                        class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"
                                    >
                                        <Package class="h-4 w-4" />
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-semibold text-slate-900">Articles</h3>
                                        <p class="text-xs text-slate-500">Détail des lignes de l’entrée</p>
                                    </div>
                                </div>
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                    {{ lignes.length }} ligne{{ lignes.length > 1 ? 's' : '' }}
                                </span>
                            </div>

                            <div v-if="lignes.length > 0" class="overflow-hidden rounded-xl border border-slate-200">
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-slate-200">
                                        <thead class="bg-slate-50">
                                            <tr>
                                                <th class="px-4 py-3 text-left text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                                                    Article
                                                </th>
                                                <th class="px-4 py-3 text-right text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                                                    Quantité
                                                </th>
                                                <th class="px-4 py-3 text-right text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                                                    Prix unitaire
                                                </th>
                                                <th class="px-4 py-3 text-right text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                                                    Total
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 bg-white">
                                            <tr
                                                v-for="(ligne, index) in lignes"
                                                :key="ligne.id || index"
                                                class="transition-colors hover:bg-slate-50/70"
                                            >
                                                <td class="px-4 py-3">
                                                    <div class="min-w-0">
                                                        <p class="truncate text-sm font-medium text-slate-900">{{ ligne.article?.nom || 'N/A' }}</p>
                                                        <p v-if="ligne.article?.code" class="mt-0.5 text-xs text-slate-500">
                                                            {{ ligne.article.code }}
                                                        </p>
                                                    </div>
                                                </td>
                                                <td class="px-4 py-3 text-right text-sm text-slate-700">
                                                    {{ ligne.quantite_affichee || formaterQuantiteLigne(ligne) }}
                                                </td>
                                                <td class="px-4 py-3 text-right text-sm text-slate-700">
                                                    {{ formatPrix(ligne.prix_achat || 0) }} <span class="text-slate-400">FCFA</span>
                                                </td>
                                                <td class="px-4 py-3 text-right text-sm font-semibold text-slate-900">
                                                    {{ formatPrix((Number(ligne.quantite) || 0) * (Number(ligne.prix_achat) || 0)) }}
                                                    <span class="font-medium text-slate-400">FCFA</span>
                                                </td>
                                            </tr>
                                        </tbody>
                                        <tfoot class="bg-slate-50/80">
                                            <tr>
                                                <td class="px-4 py-3 text-sm font-semibold text-slate-700">Total</td>
                                                <td class="px-4 py-3 text-right text-sm font-semibold text-slate-700">
                                                    {{ formatQuantite(totalQuantite) }}
                                                </td>
                                                <td class="px-4 py-3"></td>
                                                <td class="px-4 py-3 text-right text-sm font-bold text-emerald-700">
                                                    {{ formatPrix(totalMontant) }} FCFA
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>

                            <div v-else class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-10 text-center">
                                <Package class="mx-auto h-8 w-8 text-slate-300" />
                                <p class="mt-2 text-sm font-medium text-slate-600">Aucun article</p>
                                <p class="mt-1 text-xs text-slate-500">Cette entrée ne contient aucune ligne.</p>
                            </div>
                        </section>
                    </div>

                    <!-- Traçabilité -->
                    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="mb-4 flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                                <History class="h-4 w-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-semibold text-slate-900">Traçabilité</h3>
                                <p class="text-xs text-slate-500">Historique de création et de validation</p>
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4">
                                <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Créé par</p>
                                <p class="mt-1 text-sm font-medium text-slate-900">
                                    {{ entree.createur_utilisateur?.name || entree.createurUtilisateur?.name || 'Non disponible' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">{{ formatDateTime(entree.created_at) }}</p>
                            </div>

                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4">
                                <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Modifié par</p>
                                <p class="mt-1 text-sm font-medium text-slate-900">
                                    {{ entree.modificateur_utilisateur?.name || entree.modificateurUtilisateur?.name || 'Non disponible' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">{{ formatDateTime(entree.updated_at) }}</p>
                            </div>

                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4">
                                <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Validée / traitée par</p>
                                <p class="mt-1 text-sm font-medium text-slate-900">{{ entree.valideur?.name || '—' }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ entree.date_validation ? formatDateTime(entree.date_validation) : 'Non traitée' }}
                                </p>
                            </div>

                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4">
                                <p class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Dernière mise à jour</p>
                                <p class="mt-1 text-sm font-medium text-slate-900">{{ formatDateTime(entree.updated_at || entree.created_at) }}</p>
                                <p class="mt-1 text-xs text-slate-500">Référence: #{{ entree.id ?? 'N/A' }}</p>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Footer -->
                <footer
                    class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-white px-6 py-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <p class="text-xs text-slate-500">
                        Entrée <span class="font-medium text-slate-700">{{ entree.numero || 'N/A' }}</span> · {{ lignes.length }} ligne{{
                            lignes.length > 1 ? 's' : ''
                        }}
                    </p>
                    <div class="flex items-center justify-end gap-3">
                        <button
                            type="button"
                            @click="close"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50"
                        >
                            Fermer
                        </button>
                        <button
                            v-if="entree"
                            type="button"
                            @click="emit('print', entree)"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700"
                        >
                            <Printer class="h-4 w-4" />
                            Imprimer
                        </button>
                    </div>
                </footer>
            </div>
        </div>
    </Teleport>
</template>

<script setup lang="ts">
import type { Agence, EntreeStock } from '@/types/modals';
import { Boxes, Calculator, CalendarDays, FileText, Hash, History, Package, PackagePlus, Printer, Tag, Warehouse, X } from 'lucide-vue-next';
import { computed } from 'vue';

interface Props {
    modelValue: boolean;
    entree: EntreeStock | null;
    agences?: Agence[];
}

const props = withDefaults(defineProps<Props>(), {
    modelValue: false,
    entree: null,
    agences: () => [],
});

const emit = defineEmits<{
    'update:modelValue': [value: boolean];
    print: [entree: EntreeStock];
}>();

const lignes = computed(() => (Array.isArray(props.entree?.lignes) ? props.entree!.lignes : []));

const totalMontant = computed(() =>
    lignes.value.reduce((sum: number, ligne: any) => sum + (Number(ligne?.quantite) || 0) * (Number(ligne?.prix_achat) || 0), 0),
);

const totalQuantite = computed(() => lignes.value.reduce((sum: number, ligne: any) => sum + (Number(ligne?.quantite) || 0), 0));

function close() {
    emit('update:modelValue', false);
}

function formatDateTime(date?: string | null) {
    if (!date) return 'N/A';
    const d = new Date(date);
    if (Number.isNaN(d.getTime())) return 'N/A';
    return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function formatDateOnly(date?: string | null) {
    if (!date) return 'N/A';
    const d = new Date(date);
    if (Number.isNaN(d.getTime())) return 'N/A';
    return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

function formatPrix(prix: number | string | null | undefined) {
    const value = Number(prix ?? 0);
    return new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(Number.isFinite(value) ? value : 0);
}

function formatQuantite(qte: number) {
    return new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(Number(qte || 0));
}

function formaterQuantitePieces(quantite?: number, libelle?: string) {
    const quantiteNumerique = Number(quantite || 0);
    const quantiteFormatee = new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: Number.isInteger(quantiteNumerique) ? 0 : 2,
        maximumFractionDigits: 2,
    }).format(quantiteNumerique);

    return `${quantiteFormatee} ${libelle || 'unité(s)'}`;
}

function formaterQuantiteLigne(ligne: any) {
    const quantite = Number(ligne?.quantite || 0);
    const type = ligne?.type_saisie_effectif || ligne?.type_saisie;
    const multiplicateur = Number(ligne?.multiplicateur_effectif || ligne?.multiplicateur || 1);
    const conditionnement = ligne?.conditionnement || 'pack';
    const base = ligne?.article?.sous_conditionnement_libelle || ligne?.article?.sous_conditionnement_nom || 'unité(s)';

    if (type === 'pack' && multiplicateur > 1) {
        const qteCond = quantite / multiplicateur;
        return `${formatQuantite(qteCond)} ${conditionnement} × ${formatQuantite(multiplicateur)} ${base} — total : ${formatQuantite(quantite)} ${base}`;
    }

    return formaterQuantitePieces(quantite, base);
}

function getStatutLabel(statut?: string | null) {
    const statuts: Record<string, string> = {
        en_attente: 'En attente',
        validee: 'Validée',
        rejetee: 'Rejetée',
    };
    return (statut && statuts[statut]) || statut || 'N/A';
}

function statutBadgeClass(statut?: string | null) {
    switch (statut) {
        case 'validee':
            return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
        case 'rejetee':
            return 'bg-rose-50 text-rose-700 ring-rose-200';
        case 'en_attente':
            return 'bg-amber-50 text-amber-700 ring-amber-200';
        default:
            return 'bg-white/15 text-white ring-white/30';
    }
}

function statutDotClass(statut?: string | null) {
    switch (statut) {
        case 'validee':
            return 'bg-emerald-500';
        case 'rejetee':
            return 'bg-rose-500';
        case 'en_attente':
            return 'bg-amber-500';
        default:
            return 'bg-slate-400';
    }
}

function getAgenceName(agenceId: unknown) {
    if (agenceId === null || agenceId === undefined || !props.agences) return 'N/A';
    const agence = props.agences.find((a: any) => String(a.id) === String(agenceId));
    return agence?.libelle || 'N/A';
}
</script>
