<template>
    <div class="min-h-full bg-slate-50 p-4 sm:p-6">
        <div class="mx-auto max-w-7xl space-y-5">
            <div class="flex flex-col gap-3 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700">Comptabilité</p>
                    <h1 class="mt-1 text-2xl font-bold text-slate-900">Tableau de bord comptable</h1>
                    <p class="mt-1 text-sm text-slate-500">Vue de synthèse : résultat, trésorerie, créances, dettes, écritures, clôture et anomalies.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <select v-model="filters.exercice_uuid" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm outline-none focus:border-emerald-400" @change="charger"><option value="">Exercice (tous)</option><option v-for="e in options.exercices" :key="e.uuid" :value="e.uuid">{{ e.libelle }}</option></select>
                    <select v-model="filters.journal_uuid" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm outline-none focus:border-emerald-400" @change="charger"><option value="">Journal (tous)</option><option v-for="j in options.journaux" :key="j.uuid" :value="j.uuid">{{ j.code }} - {{ j.libelle }}</option></select>
                    <select v-model="filters.agence_uuid" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm outline-none focus:border-emerald-400" @change="charger"><option value="">Établissement (tous)</option><option v-for="a in options.agences" :key="a.uuid" :value="a.uuid">{{ a.nom }}</option></select>
                    <select v-model="filters.section_analytique_uuid" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm outline-none focus:border-emerald-400" @change="charger"><option value="">Centre analytique (tous)</option><option v-for="s in options.sections_analytiques" :key="s.uuid" :value="s.uuid">{{ s.code }} - {{ s.libelle }}</option></select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div v-for="card in cards" :key="card.label" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ card.label }}</p>
                    <p class="mt-2 text-2xl font-bold" :class="card.class">{{ card.value }}</p>
                    <p class="mt-1 text-xs text-slate-400">{{ card.hint }}</p>
                </div>
            </div>

            <div class="grid gap-5 xl:grid-cols-3">
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 xl:col-span-2">
                    <h2 class="text-sm font-bold text-slate-900">Trésorerie & situations</h2>
                    <div class="mt-4 grid gap-4 md:grid-cols-2">
                        <div>
                            <p class="text-xs font-semibold uppercase text-slate-500">Comptes bancaires</p>
                            <div class="mt-2 space-y-2">
                                <div v-for="b in details.banques" :key="b.id" class="flex justify-between rounded-lg bg-slate-50 px-3 py-2 text-sm"><span>{{ b.banque || 'Banque' }} {{ b.numero_compte || '' }}</span><span class="font-semibold">{{ fmt(b.solde_actuel) }}</span></div>
                                <p v-if="!details.banques?.length" class="text-sm text-slate-400">Aucun compte bancaire.</p>
                            </div>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase text-slate-500">Caisses</p>
                            <div class="mt-2 space-y-2">
                                <div v-for="c in details.caisses" :key="c.id" class="flex justify-between rounded-lg bg-slate-50 px-3 py-2 text-sm"><span>{{ c.nom }}</span><span class="font-semibold">{{ fmt(c.solde_actuel) }}</span></div>
                                <p v-if="!details.caisses?.length" class="text-sm text-slate-400">Aucune caisse.</p>
                            </div>
                        </div>
                    </div>
                    <div class="mt-5 grid gap-3 sm:grid-cols-3">
                        <div class="rounded-xl bg-emerald-50 p-4"><p class="text-xs text-emerald-700">Créances clients</p><p class="mt-1 text-lg font-bold text-emerald-900">{{ fmt(kpis.creances_clients) }}</p></div>
                        <div class="rounded-xl bg-amber-50 p-4"><p class="text-xs text-amber-700">Dettes fournisseurs</p><p class="mt-1 text-lg font-bold text-amber-900">{{ fmt(kpis.dettes_fournisseurs) }}</p></div>
                        <div class="rounded-xl bg-sky-50 p-4"><p class="text-xs text-sky-700">Stocks (valeur)</p><p class="mt-1 text-lg font-bold text-sky-900">{{ fmt(details.stocks?.valeur) }}</p><p class="text-xs text-sky-600">{{ details.stocks?.articles || 0 }} articles</p></div>
                    </div>
                </div>

                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <h2 class="text-sm font-bold text-slate-900">Contrôle & clôture</h2>
                    <div class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between"><span class="text-slate-500">Écritures brouillon</span><span class="font-semibold">{{ kpis.ecritures_brouillon }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">En attente de validation</span><span class="font-semibold">{{ kpis.ecritures_en_attente }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Écritures validées</span><span class="font-semibold text-emerald-700">{{ kpis.ecritures_validees }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Rapprochements non terminés</span><span class="font-semibold">{{ kpis.rapprochements_non_termines }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Factures à comptabiliser</span><span class="font-semibold">{{ kpis.factures_a_comptabiliser }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Factures échues impayées</span><span class="font-semibold text-rose-700">{{ kpis.factures_echues_impayees }}</span></div>
                        <div class="pt-2">
                            <div class="flex justify-between text-xs text-slate-500"><span>Avancement clôture</span><span>{{ details.cloture?.pourcentage || 0 }}%</span></div>
                            <div class="mt-2 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-emerald-500" :style="{ width: (details.cloture?.pourcentage || 0) + '%' }"></div></div>
                            <p class="mt-1 text-xs text-slate-400">{{ details.cloture?.cloturees || 0 }} / {{ details.cloture?.total || 0 }} périodes clôturées</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid gap-5 xl:grid-cols-2">
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <h2 class="text-sm font-bold text-slate-900">Immobilisations & échéances</h2>
                    <div class="mt-4 grid gap-3 sm:grid-cols-3">
                        <div class="rounded-xl bg-slate-50 p-3"><p class="text-xs text-slate-500">Immobilisations</p><p class="font-bold text-slate-900">{{ details.immobilisations?.nombre || 0 }}</p></div>
                        <div class="rounded-xl bg-slate-50 p-3"><p class="text-xs text-slate-500">Valeur brute</p><p class="font-bold text-slate-900">{{ fmt(details.immobilisations?.valeur_brute) }}</p></div>
                        <div class="rounded-xl bg-slate-50 p-3"><p class="text-xs text-slate-500">VNC</p><p class="font-bold text-slate-900">{{ fmt(details.immobilisations?.vnc) }}</p></div>
                    </div>
                    <p class="mt-4 text-xs font-semibold uppercase text-slate-500">Échéances fiscales & sociales</p>
                    <div class="mt-2 space-y-2">
                        <div v-for="(e, i) in details.echeances_fiscales_sociales || []" :key="i" class="flex justify-between rounded-lg bg-slate-50 px-3 py-2 text-sm"><span>{{ e.libelle || e.nom || 'Échéance' }}</span><span class="text-slate-600">{{ e.date_echeance }}</span></div>
                        <p v-if="!(details.echeances_fiscales_sociales || []).length" class="text-sm text-slate-400">Aucune échéance configurée.</p>
                    </div>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <h2 class="text-sm font-bold text-slate-900">Anomalies comptables</h2>
                    <div class="mt-4 space-y-2">
                        <div v-for="(a, i) in details.anomalies || []" :key="i" class="flex items-start gap-3 rounded-lg px-3 py-2 text-sm" :class="a.niveau === 'critique' ? 'bg-rose-50 text-rose-800' : 'bg-amber-50 text-amber-800'">
                            <span class="mt-0.5 h-2 w-2 shrink-0 rounded-full" :class="a.niveau === 'critique' ? 'bg-rose-500' : 'bg-amber-500'"></span>
                            <span>{{ a.message }}</span>
                        </div>
                        <p v-if="!(details.anomalies || []).length" class="text-sm text-emerald-700">Aucune anomalie détectée.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { computed, onMounted, reactive, ref } from 'vue';

const loading = ref(false);
const options = reactive<any>({ exercices: [], journaux: [], agences: [], sections_analytiques: [] });
const filters = reactive({ exercice_uuid: '', journal_uuid: '', agence_uuid: '', section_analytique_uuid: '' });
const kpis = ref<any>({});
const details = ref<any>({ banques: [], caisses: [], anomalies: [], cloture: {}, immobilisations: {}, stocks: {}, echeances_fiscales_sociales: [] });

const fmt = (v: any) => new Intl.NumberFormat('fr-FR').format(Number(v || 0)) + ' FCFA';
const cards = computed(() => [
    { label: "Chiffre d'affaires (mois)", value: fmt(kpis.value.chiffre_affaires_mois), hint: `Période ${details.value.periode?.debut || ''} → ${details.value.periode?.fin || ''}`, class: 'text-emerald-700' },
    { label: 'Charges (mois)', value: fmt(kpis.value.charges_mois), hint: 'Comptes classe 6', class: 'text-amber-700' },
    { label: 'Résultat provisoire', value: fmt(kpis.value.resultat_provisoire), hint: 'Produits - charges', class: Number(kpis.value.resultat_provisoire || 0) >= 0 ? 'text-emerald-700' : 'text-rose-700' },
    { label: 'Solde banques', value: fmt(kpis.value.solde_banques), hint: 'Tous comptes bancaires', class: 'text-slate-900' },
    { label: 'Solde caisse', value: fmt(kpis.value.solde_caisse), hint: 'Toutes caisses', class: 'text-slate-900' },
    { label: 'Créances clients', value: fmt(kpis.value.creances_clients), hint: 'Solde clients / 411', class: 'text-sky-700' },
    { label: 'Dettes fournisseurs', value: fmt(kpis.value.dettes_fournisseurs), hint: 'Solde fournisseurs / 401', class: 'text-orange-700' },
    { label: 'Rapprochements en cours', value: String(kpis.value.rapprochements_non_termines || 0), hint: 'Non terminés', class: 'text-slate-900' },
]);

async function charger() {
    loading.value = true;
    try {
        const { data } = await axiosInstance.get('/comptabilite/tableau-de-bord', { params: filters });
        Object.assign(options, data.filters || {});
        kpis.value = data.kpis || {};
        details.value = data.details || {};
    } finally {
        loading.value = false;
    }
}

onMounted(charger);
</script>

