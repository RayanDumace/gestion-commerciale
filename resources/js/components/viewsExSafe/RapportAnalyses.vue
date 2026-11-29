<template>
    <div class="min-h-screen space-y-5 bg-slate-50 p-6 text-slate-800">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-blue-800">📊 {{ titre }}</h1>
                <p class="text-sm text-slate-600">
                    {{ rapport.categorie || 'Rapports & Analyses' }} · Période du {{ rapport.periode?.debut }} au {{ rapport.periode?.fin }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow transition hover:bg-blue-700 disabled:bg-slate-400"
                    :disabled="chargementEnCours"
                    @click="chargerDonnees"
                >
                    🔄 Actualiser
                </button>
                <button
                    type="button"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-100 disabled:opacity-50"
                    :disabled="!lignes.length"
                    @click="exporterCsv"
                >
                    ⬇️ CSV
                </button>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
                <label class="block text-xs font-semibold text-slate-600">
                    Du
                    <input v-model="filtres.date_debut" type="date" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </label>
                <label class="block text-xs font-semibold text-slate-600">
                    Au
                    <input v-model="filtres.date_fin" type="date" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </label>
                <label class="block text-xs font-semibold text-slate-600">
                    Agence / entrepôt (UUID ou ID)
                    <input v-model="filtres.agence_uuid" type="text" placeholder="Optionnel" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </label>
                <label class="block text-xs font-semibold text-slate-600">
                    Article (UUID ou ID)
                    <input v-model="filtres.article_uuid" type="text" placeholder="Optionnel" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </label>
                <label class="block text-xs font-semibold text-slate-600">
                    Statut / type
                    <input v-model="filtres.statut" type="text" placeholder="Optionnel" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </label>
            </div>
            <div class="mt-3 flex flex-wrap gap-2">
                <button
                    v-for="periode in periodes"
                    :key="periode.code"
                    type="button"
                    class="rounded-full border px-3 py-1 text-xs font-semibold transition"
                    :class="periodeActive === periode.code
                        ? 'border-blue-600 bg-blue-50 text-blue-700'
                        : 'border-slate-300 bg-white text-slate-600 hover:bg-slate-100'"
                    @click="appliquerPeriode(periode.code)"
                >
                    {{ periode.libelle }}
                </button>
            </div>
        </div>

        <p v-if="erreur" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ erreur }}</p>
        <p v-else-if="rapport.message" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700">{{ rapport.message }}</p>

        <div v-if="indicateurs.length" class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
            <div v-for="indicateur in indicateurs" :key="indicateur.libelle" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ indicateur.libelle }}</p>
                <p class="mt-1 text-xl font-bold text-blue-700">{{ indicateur.valeur }}</p>
            </div>
        </div>

        <div v-if="rapport.graphique?.length" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-slate-700">Répartition</h2>
            <div class="space-y-2">
                <div v-for="entree in rapport.graphique" :key="entree.label" class="grid grid-cols-[140px_1fr_90px] items-center gap-3">
                    <span class="truncate text-xs text-slate-600">{{ entree.label }}</span>
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-emerald-500" :style="{ width: `${largeurBarre(entree.valeur)}%` }"></div>
                    </div>
                    <span class="text-right text-xs font-semibold text-slate-700">{{ formatNombre(entree.valeur) }}</span>
                </div>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                <h2 class="text-sm font-bold text-slate-700">Détail ({{ lignes.length }} ligne(s))</h2>
                <span class="text-xs text-slate-500">Généré le {{ formatDateHeure(rapport.genere_le) }}</span>
            </div>
            <div v-if="!lignes.length" class="px-4 py-8 text-center text-sm text-slate-500">Aucune donnée à afficher.</div>
            <div v-else class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th v-for="colonne in colonnes" :key="colonne" class="whitespace-nowrap px-4 py-2 font-semibold">{{ libelleColonne(colonne) }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="(ligne, index) in lignes" :key="index" class="hover:bg-slate-50">
                            <td v-for="colonne in colonnes" :key="colonne" class="whitespace-nowrap px-4 py-2 text-slate-700">
                                {{ formaterValeur(ligne[colonne]) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script setup>
import { useDataRefresh } from '@/composables/useDataRefresh';
import axiosInstance from '@/lib/axios';
import { computed, onMounted, ref, watch } from 'vue';

const props = defineProps({
    reportType: {
        type: String,
        default: 'tresorerie',
    },
    titreOptionnel: {
        type: String,
        default: null,
    },
});

const rapport = ref({});
const chargementEnCours = ref(false);
const erreur = ref('');
const periodeActive = ref('mois');
const filtres = ref({
    date_debut: '',
    date_fin: '',
    agence_uuid: '',
    article_uuid: '',
    statut: '',
});

const periodes = [
    { code: 'aujourd_hui', libelle: "Aujourd'hui" },
    { code: 'semaine', libelle: 'Semaine' },
    { code: 'mois', libelle: 'Mois' },
    { code: 'annee', libelle: 'Année' },
];

const titre = computed(() => props.titreOptionnel || rapport.value.titre || 'Rapport');
const lignes = computed(() => rapport.value.lignes || []);
const indicateurs = computed(() =>
    Object.entries(rapport.value.resume || {}).map(([libelle, valeur]) => ({
        libelle: libelle.replaceAll('_', ' '),
        valeur: typeof valeur === 'number' ? formatNombre(valeur) : valeur ?? '—',
    })),
);
const colonnes = computed(() => {
    if (!lignes.value.length) {
        return [];
    }

    return Object.keys(lignes.value[0]).filter((colonne) => colonne !== 'uuid');
});
const valeurMaxGraphique = computed(() => Math.max(1, ...(rapport.value.graphique || []).map((entree) => Math.abs(Number(entree.valeur) || 0))));

const dateLocale = (date) => {
    const annee = date.getFullYear();
    const mois = String(date.getMonth() + 1).padStart(2, '0');
    const jour = String(date.getDate()).padStart(2, '0');

    return `${annee}-${mois}-${jour}`;
};

const appliquerPeriode = (code) => {
    periodeActive.value = code;
    const aujourdHui = new Date();

    if (code === 'aujourd_hui') {
        filtres.value.date_debut = dateLocale(aujourdHui);
        filtres.value.date_fin = dateLocale(aujourdHui);

        return;
    }
    if (code === 'semaine') {
        const debut = new Date(aujourdHui);
        debut.setDate(debut.getDate() - debut.getDay());
        const fin = new Date(debut);
        fin.setDate(fin.getDate() + 6);
        filtres.value.date_debut = dateLocale(debut);
        filtres.value.date_fin = dateLocale(fin);

        return;
    }
    if (code === 'annee') {
        filtres.value.date_debut = `${aujourdHui.getFullYear()}-01-01`;
        filtres.value.date_fin = `${aujourdHui.getFullYear()}-12-31`;

        return;
    }

    filtres.value.date_debut = dateLocale(new Date(aujourdHui.getFullYear(), aujourdHui.getMonth(), 1));
    filtres.value.date_fin = dateLocale(new Date(aujourdHui.getFullYear(), aujourdHui.getMonth() + 1, 0));
};

const parametres = () => {
    const resultat = {};
    Object.entries(filtres.value).forEach(([cle, valeur]) => {
        if (valeur !== null && valeur !== undefined && valeur !== '') {
            resultat[cle] = valeur;
        }
    });

    return resultat;
};

const chargerDonnees = async () => {
    chargementEnCours.value = true;
    erreur.value = '';

    try {
        const response = await axiosInstance.get(`/api/rapports-analyses/${props.reportType}`, {
            params: parametres(),
        });
        rapport.value = response.data || {};
    } catch (error) {
        erreur.value = error.response?.data?.message || `Impossible de charger « ${props.reportType} ».`;
        rapport.value = {};
    } finally {
        chargementEnCours.value = false;
    }
};

const formatNombre = (valeur) => {
    const nombre = Number(valeur);
    if (!Number.isFinite(nombre)) {
        return valeur ?? '—';
    }

    return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(nombre);
};

const formatDateHeure = (valeur) => {
    if (!valeur) {
        return '—';
    }
    const date = new Date(valeur);

    return Number.isNaN(date.getTime()) ? valeur : date.toLocaleString('fr-FR');
};

const libelleColonne = (colonne) => colonne.replaceAll('_', ' ');

const formaterValeur = (valeur) => {
    if (valeur === null || valeur === undefined || valeur === '') {
        return '—';
    }
    if (typeof valeur === 'number') {
        return formatNombre(valeur);
    }

    return String(valeur);
};

const largeurBarre = (valeur) => (Math.abs(Number(valeur) || 0) / valeurMaxGraphique.value) * 100;

const exporterCsv = () => {
    if (!lignes.value.length) {
        return;
    }
    const entetes = colonnes.value;
    const echapper = (valeur) => `"${String(valeur ?? '').replaceAll('"', '""')}"`;
    const contenu = [
        entetes.map(echapper).join(','),
        ...lignes.value.map((ligne) => entetes.map((colonne) => echapper(ligne[colonne])).join(',')),
    ].join('\n');
    const url = URL.createObjectURL(new Blob([`\uFEFF${contenu}`], { type: 'text/csv;charset=utf-8' }));
    const lien = document.createElement('a');
    lien.href = url;
    lien.download = `${props.reportType}.csv`;
    lien.click();
    URL.revokeObjectURL(url);
};

onMounted(() => {
    appliquerPeriode('mois');
    chargerDonnees();
});

watch(() => props.reportType, chargerDonnees);

useDataRefresh(
    ['tresorerie', 'creances', 'caisse', 'stock', 'mouvements-stock', 'production', 'articles', 'clients', 'agences'],
    chargerDonnees,
);
</script>
