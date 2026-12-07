<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { onMounted, ref } from 'vue';
import AchatsToast from './AchatsToast.vue';
import { STATUTS_ACHAT, useAchats } from './useAchats';

const { toast, showToast, apiMessage, formatMoney, formatDate } = useAchats();

const loading = ref(true);
const creances = ref<any[]>([]);
const stats = ref<Record<string, any>>({});
const recherche = ref('');
const ouverts = ref<Record<number, boolean>>({});

async function charger(): Promise<void> {
    loading.value = true;
    try {
        const [liste, statistiques] = await Promise.all([
            axiosInstance.get('/api/achats/creances', { params: { search: recherche.value || undefined, per_page: 50 } }),
            axiosInstance.get('/api/achats/creances/stats'),
        ]);
        creances.value = liste.data.data ?? [];
        stats.value = statistiques.data ?? {};
    } catch (error) {
        showToast(apiMessage(error, 'Impossible de charger les créances fournisseurs.'), 'error');
    } finally {
        loading.value = false;
    }
}

function basculer(id: number): void {
    ouverts.value[id] = !ouverts.value[id];
}

function statutLabel(statut: unknown): string {
    return STATUTS_ACHAT[String(statut)]?.label ?? String(statut ?? '—');
}

onMounted(charger);
</script>

<template>
    <div class="min-h-screen bg-slate-50 p-4 text-slate-800 md:p-6">
        <AchatsToast :toast="toast" />

        <header class="mx-auto max-w-7xl">
            <div class="rounded-3xl bg-gradient-to-r from-rose-700 via-rose-600 to-orange-500 p-6 text-white shadow-lg">
                <p class="text-xs font-medium tracking-widest text-rose-100 uppercase">Gestion commerciale · Achats</p>
                <h1 class="mt-2 text-2xl font-semibold">Créances fournisseurs</h1>
                <p class="mt-1 max-w-3xl text-sm text-rose-50">
                    Suivez les dettes, avances et échéances par fournisseur. La dette est calculée sur le TTC moins les avoirs et paiements.
                </p>
            </div>
        </header>

        <main class="mx-auto mt-6 max-w-7xl">
            <div class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-2xl border border-rose-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Dette totale</p>
                    <p class="mt-1 text-2xl font-semibold text-rose-600">{{ formatMoney(stats.dette_totale) }}</p>
                </div>
                <div class="rounded-2xl border border-emerald-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Avances fournisseurs</p>
                    <p class="mt-1 text-2xl font-semibold text-emerald-600">{{ formatMoney(stats.avances_totales) }}</p>
                </div>
                <div class="rounded-2xl border border-amber-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Ordres en retard</p>
                    <p class="mt-1 text-2xl font-semibold text-amber-600">{{ stats.ordres_en_retard ?? 0 }}</p>
                    <p class="text-xs text-slate-500">{{ formatMoney(stats.montant_en_retard) }} en retard</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <p class="text-xs text-slate-500">Fournisseurs endettés</p>
                    <p class="mt-1 text-2xl font-semibold text-slate-800">{{ stats.fournisseurs_endettes ?? 0 }}</p>
                    <p class="text-xs text-slate-500">{{ stats.ordres_endettes ?? 0 }} ordre(s) ouvert(s)</p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-sm font-semibold text-slate-800">Situation par fournisseur</h2>
                    <div class="flex gap-2">
                        <input
                            v-model="recherche"
                            type="text"
                            placeholder="Rechercher un fournisseur..."
                            class="rounded-xl border-slate-200 text-sm shadow-sm focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10"
                            @keyup.enter="charger"
                        />
                        <button class="rounded-xl bg-slate-900 px-3 py-2 text-xs font-medium text-white hover:bg-slate-800" @click="charger">
                            Filtrer
                        </button>
                    </div>
                </div>

                <div v-if="loading" class="mt-4 animate-pulse space-y-2">
                    <div v-for="n in 5" :key="n" class="h-16 rounded-xl bg-slate-100"></div>
                </div>

                <p v-else-if="!creances.length" class="mt-4 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-700">
                    Aucune créance fournisseur en cours.
                </p>

                <div v-else class="mt-4 space-y-3">
                    <article v-for="fournisseur in creances" :key="fournisseur.id" class="rounded-2xl border border-slate-200">
                        <button
                            type="button"
                            class="flex w-full flex-wrap items-center justify-between gap-3 p-4 text-left hover:bg-slate-50"
                            @click="basculer(fournisseur.id)"
                        >
                            <div class="min-w-48">
                                <p class="text-sm font-semibold text-slate-800">{{ fournisseur.nom }}</p>
                                <p class="text-xs text-slate-500">{{ fournisseur.code }} · {{ fournisseur.telephone || '—' }}</p>
                            </div>
                            <div class="grid grid-cols-2 gap-4 text-right sm:grid-cols-4">
                                <div>
                                    <p class="text-[10px] tracking-wide text-slate-400 uppercase">Dette</p>
                                    <p class="text-sm font-semibold text-rose-600">{{ formatMoney(fournisseur.dette) }}</p>
                                </div>
                                <div>
                                    <p class="text-[10px] tracking-wide text-slate-400 uppercase">Avance</p>
                                    <p class="text-sm font-semibold text-emerald-600">{{ formatMoney(fournisseur.avance) }}</p>
                                </div>
                                <div>
                                    <p class="text-[10px] tracking-wide text-slate-400 uppercase">Prochaine échéance</p>
                                    <p class="text-sm font-medium text-slate-700">{{ formatDate(fournisseur.prochaine_echeance) }}</p>
                                </div>
                                <div>
                                    <p class="text-[10px] tracking-wide text-slate-400 uppercase">En retard</p>
                                    <p class="text-sm font-semibold" :class="fournisseur.en_retard > 0 ? 'text-rose-600' : 'text-slate-500'">
                                        {{ fournisseur.en_retard }} ordre(s)
                                    </p>
                                </div>
                            </div>
                            <span class="text-xs text-slate-400">{{ ouverts[fournisseur.id] ? '▲' : '▼' }}</span>
                        </button>

                        <div v-if="ouverts[fournisseur.id]" class="border-t border-slate-200 p-4">
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead>
                                        <tr class="border-b border-slate-200 text-left text-[11px] tracking-wide text-slate-500 uppercase">
                                            <th class="py-2 pr-4">Ordre</th>
                                            <th class="py-2 pr-4">Commande</th>
                                            <th class="py-2 pr-4">Échéance</th>
                                            <th class="py-2 pr-4">Statut</th>
                                            <th class="py-2 pr-4 text-right">TTC</th>
                                            <th class="py-2 pr-4 text-right">Avoir</th>
                                            <th class="py-2 pr-4 text-right">Payé</th>
                                            <th class="py-2 text-right">Reste</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="ordre in fournisseur.ordres" :key="ordre.id" class="border-b border-slate-100 last:border-0">
                                            <td class="py-2 pr-4 font-medium text-slate-800">{{ ordre.numero }}</td>
                                            <td class="py-2 pr-4 text-slate-500">{{ formatDate(ordre.date_commande) }}</td>
                                            <td class="py-2 pr-4" :class="ordre.en_retard ? 'font-medium text-rose-600' : 'text-slate-500'">
                                                {{ formatDate(ordre.date_echeance) }}
                                            </td>
                                            <td class="py-2 pr-4">
                                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600">
                                                    {{ statutLabel(ordre.statut) }}
                                                </span>
                                            </td>
                                            <td class="py-2 pr-4 text-right">{{ formatMoney(ordre.total_ttc) }}</td>
                                            <td class="py-2 pr-4 text-right text-amber-600">{{ formatMoney(ordre.montant_avoir) }}</td>
                                            <td class="py-2 pr-4 text-right text-emerald-600">{{ formatMoney(ordre.montant_paye) }}</td>
                                            <td class="py-2 text-right font-semibold text-rose-600">{{ formatMoney(ordre.montant_restant) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </main>
    </div>
</template>
