<template>
    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100">
                    <Wallet class="h-5 w-5" />
                </div>
                <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-[10px] font-bold text-indigo-700 uppercase">Caisse active</span>
            </div>
            <p class="mt-3 text-xl font-black text-slate-900">{{ formatMontant(espace.soldeActuel.value) }}</p>
            <p class="truncate text-xs font-semibold text-slate-500">{{ espace.caisseSelectionnee.value?.nom || 'Aucune caisse sélectionnée' }}</p>
        </article>

        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                    <ArrowDownLeft class="h-5 w-5" />
                </div>
                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 uppercase">Aujourd’hui</span>
            </div>
            <p class="mt-3 text-xl font-black text-slate-900">{{ formatMontant(espace.contexte.stats_jour?.encaissements_brut) }}</p>
            <p class="text-xs font-semibold text-slate-500">{{ espace.contexte.stats_jour?.nombre_mouvements || 0 }} mouvement(s) du jour</p>
        </article>

        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-rose-600 ring-1 ring-rose-100">
                    <ArrowUpRight class="h-5 w-5" />
                </div>
                <span class="rounded-full bg-rose-50 px-2.5 py-1 text-[10px] font-bold text-rose-700 uppercase">Aujourd’hui</span>
            </div>
            <p class="mt-3 text-xl font-black text-slate-900">{{ formatMontant(espace.contexte.stats_jour?.decaissements_brut) }}</p>
            <p class="text-xs font-semibold text-slate-500">Sorties validées du jour</p>
        </article>

        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100">
                    <Clock3 class="h-5 w-5" />
                </div>
                <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-700 uppercase">File d’attente</span>
            </div>
            <p class="mt-3 text-2xl font-black text-slate-900">{{ espace.contexte.nombre_en_attente }}</p>
            <p class="text-xs font-semibold text-slate-500">Opérations à décider</p>
        </article>
    </section>
</template>

<script setup lang="ts">
import { useCaisseWorkspace } from '@/composables/useCaisseWorkspace';
import { formatMontant } from '@/utils/formatCaisse';
import { ArrowDownLeft, ArrowUpRight, Clock3, Wallet } from 'lucide-vue-next';

const espace = useCaisseWorkspace();
</script>
