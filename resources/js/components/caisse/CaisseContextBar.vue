<template>
    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 p-4 xl:flex-row xl:items-end xl:justify-between">
            <div class="grid flex-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Agence</label>
                    <select :value="espace.contexte.selection.agence_id ?? ''" :class="inputClass" @change="espace.definirAgence(valeur($event))">
                        <option v-for="agence in espace.contexte.agences" :key="agence.id" :value="agence.id">
                            {{ agence.libelle || agence.nom }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Caisse</label>
                    <select :value="espace.contexte.selection.caisse_id ?? ''" :class="inputClass" @change="espace.definirCaisse(valeur($event))">
                        <option value="">Aucune caisse</option>
                        <option v-for="caisse in espace.caissesAgence.value" :key="caisse.id" :value="caisse.id">
                            {{ caisse.nom }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Caissier</label>
                    <select :value="espace.contexte.selection.caissier_id ?? ''" :class="inputClass" @change="espace.definirCaissier(valeur($event))">
                        <option value="">Tous les caissiers</option>
                        <option v-for="caissier in caissiersAgence" :key="caissier.id" :value="caissier.id">
                            {{ caissier.nom }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Solde de la caisse</label>
                    <div class="flex h-[42px] items-center justify-between rounded-xl border border-indigo-100 bg-indigo-50 px-3">
                        <span class="text-sm font-bold text-indigo-900">{{ formatMontant(espace.soldeActuel.value) }}</span>
                        <Wallet class="h-4 w-4 text-indigo-500" />
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-bold"
                    :class="espace.contexte.cloture.cloturee ? 'bg-slate-100 text-slate-600' : 'bg-emerald-50 text-emerald-700'"
                >
                    <LockKeyhole v-if="espace.contexte.cloture.cloturee" class="h-3.5 w-3.5" />
                    <UnlockKeyhole v-else class="h-3.5 w-3.5" />
                    {{ espace.contexte.cloture.cloturee ? 'Journée clôturée' : 'Journée ouverte' }}
                </span>
                <button type="button" :class="buttonClass" :disabled="espace.chargement.contexte" @click="espace.rafraichirTout()">
                    <RefreshCw class="h-4 w-4" :class="espace.chargement.contexte ? 'animate-spin' : ''" />
                    Actualiser
                </button>
            </div>
        </div>
    </section>
</template>

<script setup lang="ts">
import { useCaisseWorkspace } from '@/composables/useCaisseWorkspace';
import { formatMontant } from '@/utils/formatCaisse';
import { LockKeyhole, RefreshCw, UnlockKeyhole, Wallet } from 'lucide-vue-next';
import { computed } from 'vue';

const espace = useCaisseWorkspace();

function valeur(evenement: Event): string | number | null {
    const valeurBrute = (evenement.target as HTMLSelectElement)?.value;
    return valeurBrute === '' ? null : valeurBrute;
}

const inputClass =
    'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 disabled:cursor-not-allowed disabled:bg-slate-100';
const buttonClass =
    'inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 shadow-sm transition hover:border-indigo-200 hover:text-indigo-700 disabled:opacity-50';

const caissiersAgence = computed(() =>
    espace.contexte.caissiers.filter(
        (caissier: any) =>
            !espace.contexte.selection.agence_id || String(caissier.agence_id) === String(espace.contexte.selection.agence_id),
    ),
);
</script>
