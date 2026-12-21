<template>
    <div class="min-h-screen space-y-6 bg-gray-50 p-6">
        <!-- En-tête -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-3xl font-bold text-blue-800">📊 Chiffre d'affaires — Analyse financière</h1>
                <p class="text-gray-600">Ventes facturées validées, encaissements, créances et classements</p>
                <p v-if="rapport.periode?.libelle" class="mt-1 text-xs text-gray-500">Période : {{ rapport.periode.libelle }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-white shadow transition hover:bg-blue-700 disabled:bg-gray-400"
                    :disabled="chargementEnCours"
                    @click="chargerDonnees"
                >
                    🔄 Actualiser
                </button>
                <button
                    type="button"
                    :disabled="!rapport.kpis"
                    class="rounded-lg bg-red-600 px-4 py-2 text-white shadow transition hover:bg-red-700 disabled:bg-gray-400"
                    @click="exporter('pdf')"
                >
                    📄 PDF
                </button>
                <button
                    type="button"
                    :disabled="!rapport.kpis"
                    class="rounded-lg bg-green-600 px-4 py-2 text-white shadow transition hover:bg-green-700 disabled:bg-gray-400"
                    @click="exporter('xlsx')"
                >
                    📊 Excel
                </button>
                <button
                    type="button"
                    :disabled="!rapport.kpis"
                    class="rounded-lg bg-emerald-600 px-4 py-2 text-white shadow transition hover:bg-emerald-700 disabled:bg-gray-400"
                    @click="exporter('csv')"
                >
                    🧾 CSV
                </button>
            </div>
        </div>

        <!-- Onglets -->
        <div class="flex flex-wrap gap-1 rounded-lg bg-white p-2 shadow">
            <button
                v-for="onglet in onglets"
                :key="onglet.id"
                type="button"
                :class="ongletActif === onglet.id ? 'bg-blue-600 text-white' : 'bg-gray-100 hover:bg-gray-200'"
                class="rounded-lg px-4 py-2 text-sm transition-colors"
                @click="ongletActif = onglet.id"
            >
                {{ onglet.libelle }}
            </button>
        </div>

        <!-- Filtres -->
        <div class="rounded-lg bg-white p-6 shadow">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-blue-700">🔍 Critères de filtrage</h3>
                <button type="button" class="text-sm text-blue-600 hover:underline" @click="reinitialiserFiltres">Réinitialiser</button>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Période</label>
                    <select v-model="filtres.periode" class="w-full rounded border p-2 text-sm" @change="onPeriodeChange">
                        <option value="personnalisee">Personnalisée</option>
                        <option value="aujourd_hui">Aujourd'hui</option>
                        <option value="hier">Hier</option>
                        <option value="semaine">Cette semaine</option>
                        <option value="mois">Ce mois</option>
                        <option value="trimestre">Ce trimestre</option>
                        <option value="annee">Cette année</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Date début</label>
                    <input v-model="filtres.date_debut" type="date" class="w-full rounded border p-2 text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Date fin</label>
                    <input v-model="filtres.date_fin" type="date" class="w-full rounded border p-2 text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Analyse par</label>
                    <select v-model="filtres.type_analyse" class="w-full rounded border p-2 text-sm">
                        <option value="global">Global</option>
                        <option value="agence">Agence</option>
                        <option value="commercial">Commercial</option>
                        <option value="vendeur">Vendeur</option>
                        <option value="client">Client</option>
                        <option value="categorie">Catégorie produit</option>
                        <option value="produit">Produit</option>
                        <option value="mode_paiement">Mode de paiement</option>
                        <option value="type_facture">Type de facture</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Agence</label>
                    <select v-model="filtres.agence_id" class="w-full rounded border p-2 text-sm">
                        <option value="">Toutes les agences</option>
                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">{{ agence.libelle }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Commercial</label>
                    <select v-model="filtres.commercial_id" class="w-full rounded border p-2 text-sm">
                        <option value="">Tous les commerciaux</option>
                        <option v-for="commercial in commerciaux" :key="commercial.id" :value="commercial.id">
                            {{ commercial.nom }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Vendeur</label>
                    <select v-model="filtres.vendeur_id" class="w-full rounded border p-2 text-sm">
                        <option value="">Tous les vendeurs</option>
                        <option v-for="vendeur in vendeurs" :key="vendeur.id" :value="vendeur.id">{{ vendeur.prenom }} {{ vendeur.nom }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Client</label>
                    <select v-model="filtres.client_id" class="w-full rounded border p-2 text-sm">
                        <option value="">Tous les clients</option>
                        <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.nom }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Catégorie</label>
                    <select v-model="filtres.categorie_id" class="w-full rounded border p-2 text-sm">
                        <option value="">Toutes les catégories</option>
                        <option v-for="categorie in categories" :key="categorie.id" :value="categorie.id">
                            {{ categorie.libelle }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Produit</label>
                    <select v-model="filtres.produit_id" class="w-full rounded border p-2 text-sm">
                        <option value="">Tous les produits</option>
                        <option v-for="produit in produits" :key="produit.id" :value="produit.id">{{ produit.code }} - {{ produit.nom }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Mode de paiement</label>
                    <select v-model="filtres.mode_paiement" class="w-full rounded border p-2 text-sm">
                        <option value="">Tous les modes</option>
                        <option v-for="mode in modesPaiement" :key="mode.id" :value="mode.libelle">{{ mode.libelle }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Type de facture</label>
                    <select v-model="filtres.type_facture" class="w-full rounded border p-2 text-sm">
                        <option value="">Tous les types</option>
                        <option value="vente_directe">Vente directe</option>
                        <option value="sur_commande">Facture convertie</option>
                    </select>
                </div>
            </div>

            <div class="mt-4 flex justify-end gap-2">
                <button type="button" class="rounded border border-gray-300 px-4 py-2 text-sm hover:bg-gray-50" @click="reinitialiserFiltres">
                    Réinitialiser
                </button>
                <button
                    type="button"
                    class="rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700 disabled:bg-gray-400"
                    :disabled="chargementEnCours"
                    @click="chargerDonnees"
                >
                    {{ chargementEnCours ? 'Chargement...' : 'Analyser' }}
                </button>
            </div>

            <p v-if="erreur" class="mt-4 rounded bg-red-50 p-3 text-sm text-red-700">{{ erreur }}</p>
        </div>

        <!-- Onglet Analyse -->
        <div v-if="ongletActif === 'analyse'" class="space-y-6">
            <div v-if="kpis" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                <div v-for="indicateur in indicateurs" :key="indicateur.libelle" class="rounded-lg bg-white p-4 shadow">
                    <p class="text-sm font-medium text-gray-500">{{ indicateur.libelle }}</p>
                    <p class="mt-2 text-2xl font-bold" :class="indicateur.couleur">{{ indicateur.valeur }}</p>
                    <p class="mt-1 text-xs text-gray-500">{{ indicateur.detail }}</p>
                </div>
            </div>

            <div v-if="rapport.synthese?.length" class="rounded-lg border-l-4 border-blue-500 bg-white p-5 shadow">
                <h3 class="mb-2 font-semibold text-blue-700">💡 Lecture financière</h3>
                <ul class="list-inside list-disc space-y-1 text-sm text-gray-700">
                    <li v-for="(phrase, index) in rapport.synthese" :key="index">{{ phrase }}</li>
                </ul>
            </div>

            <div class="overflow-hidden rounded-lg bg-white shadow">
                <div class="border-b p-4">
                    <h3 class="text-lg font-semibold">📊 {{ colonneLibelle }}</h3>
                    <p class="text-sm text-gray-600">{{ resultats.length }} lignes</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-blue-100 text-xs text-blue-800 uppercase">
                            <tr>
                                <th class="p-3 text-left">{{ colonneLibelle }}</th>
                                <th class="p-3 text-right">Factures</th>
                                <th class="p-3 text-right">CA HT</th>
                                <th class="p-3 text-right">TVA</th>
                                <th class="p-3 text-right">CA TTC</th>
                                <th class="p-3 text-right">Part du CA</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="ligne in resultats" :key="ligne.cle ?? ligne.libelle" class="hover:bg-gray-50">
                                <td class="p-3 font-medium">{{ ligne.libelle }}</td>
                                <td class="p-3 text-right">{{ ligne.nombre_factures }}</td>
                                <td class="p-3 text-right">{{ formatMontant(ligne.ca_ht) }}</td>
                                <td class="p-3 text-right">{{ formatMontant(ligne.tva) }}</td>
                                <td class="p-3 text-right font-semibold">{{ formatMontant(ligne.ca_ttc) }}</td>
                                <td class="p-3 text-right">{{ formatNombre(ligne.part_du_ca, 1) }} %</td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-if="!resultats.length" class="p-8 text-center text-sm text-gray-500">Aucun résultat pour ces filtres</p>
                </div>
            </div>
        </div>

        <!-- Onglet Classements -->
        <div v-if="ongletActif === 'classements'" class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div v-for="(configuration, dimension) in dimensionsAffichees" :key="dimension" class="rounded-lg bg-white p-5 shadow">
                <h3 class="mb-3 font-semibold text-blue-700">{{ configuration.titre }}</h3>
                <div v-for="(element, index) in (rapport.classements?.[dimension] || []).slice(0, 8)" :key="element.cle" class="mb-2">
                    <div class="mb-1 flex items-center justify-between text-sm">
                        <span class="truncate pr-2">{{ index + 1 }}. {{ element.libelle }}</span>
                        <span class="font-semibold">{{ formatMontant(element.ca_ttc) }}</span>
                    </div>
                    <div class="h-2 rounded bg-gray-100">
                        <div class="h-2 rounded bg-blue-500" :style="{ width: `${Math.min(element.part_du_ca, 100)}%` }"></div>
                    </div>
                </div>
                <p v-if="!rapport.classements?.[dimension]?.length" class="text-sm text-gray-500">Aucune donnée</p>
            </div>
        </div>

        <!-- Onglet Graphiques -->
        <div v-if="ongletActif === 'graphiques'" class="space-y-6">
            <div class="rounded-lg bg-white p-5 shadow">
                <h3 class="mb-4 font-semibold text-blue-700">📈 Évolution mensuelle</h3>
                <div class="h-80"><canvas ref="graphiqueEvolution"></canvas></div>
            </div>
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div class="rounded-lg bg-white p-5 shadow">
                    <h3 class="mb-4 font-semibold text-purple-700">📊 Classement : {{ colonneLibelle }}</h3>
                    <div class="h-80"><canvas ref="graphiqueBarres"></canvas></div>
                </div>
                <div class="rounded-lg bg-white p-5 shadow">
                    <h3 class="mb-4 font-semibold text-green-700">🥧 Répartition du CA</h3>
                    <div class="h-80"><canvas ref="graphiqueRepartition"></canvas></div>
                </div>
            </div>
        </div>

        <!-- Onglet Écritures -->
        <div v-if="ongletActif === 'ecritures'" class="space-y-6">
            <div class="rounded-lg bg-white p-5 shadow">
                <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="font-semibold text-teal-700">💰 Créances recouvrées sur la période</h3>
                        <p class="text-xs text-gray-500">Paiements encaissés entre {{ rapport.periode?.debut }} et {{ rapport.periode?.fin }} (factures + créances manuelles), selon les filtres.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="rounded-full bg-teal-50 px-3 py-1 text-sm font-semibold text-teal-700">
                            {{ formatMontant(rapport.creances_recouvrees?.montant_total) }}
                        </span>
                        <span class="text-xs text-gray-500">{{ rapport.creances_recouvrees?.nombre || 0 }} élément(s)</span>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                            <tr>
                                <th class="px-3 py-2 text-left">Date paiement</th>
                                <th class="px-3 py-2 text-left">Référence</th>
                                <th class="px-3 py-2 text-left">Type</th>
                                <th class="px-3 py-2 text-left">Client</th>
                                <th class="px-3 py-2 text-left">Agence</th>
                                <th class="px-3 py-2 text-right">Montant facture</th>
                                <th class="px-3 py-2 text-right">Recouvré</th>
                                <th class="px-3 py-2 text-right">Reste</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="ligne in rapport.creances_recouvrees?.lignes || []" :key="ligne.source + '-' + ligne.reference_type + '-' + ligne.reference + '-' + ligne.date_paiement" class="hover:bg-gray-50">
                                <td class="px-3 py-2">{{ ligne.date_paiement }}</td>
                                <td class="px-3 py-2 font-medium">{{ ligne.reference }}</td>
                                <td class="px-3 py-2">
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700">{{ ligne.source_libelle || ligne.type }}</span>
                                </td>
                                <td class="px-3 py-2">{{ ligne.client }}</td>
                                <td class="px-3 py-2">{{ ligne.agence }}</td>
                                <td class="px-3 py-2 text-right">{{ formatMontant(ligne.montant_facture) }}</td>
                                <td class="px-3 py-2 text-right font-semibold text-teal-700">{{ formatMontant(ligne.montant_recouvre) }}</td>
                                <td class="px-3 py-2 text-right" :class="Number(ligne.reste) > 0 ? 'text-amber-600' : 'text-gray-500'">{{ formatMontant(ligne.reste) }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-if="!(rapport.creances_recouvrees?.lignes || []).length" class="p-6 text-center text-sm text-gray-500">Aucune créance recouvrée sur cette période pour ces filtres.</p>
                </div>
            </div>

            <div class="rounded-lg bg-white p-5 shadow">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-semibold text-blue-700">📒 Détail des factures et écritures</h3>
                <div class="flex gap-2">
                    <span class="rounded bg-blue-50 px-3 py-1 text-xs text-blue-700">{{ kpis?.nombre_factures || 0 }} factures</span>
                    <span class="rounded bg-rose-50 px-3 py-1 text-xs text-rose-700">{{ kpis?.nombre_avoirs || 0 }} avoirs</span>
                    <span class="rounded bg-emerald-50 px-3 py-1 text-xs text-emerald-700">{{ kpis?.factures_soldees || 0 }} soldées</span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                        <tr>
                            <th class="px-3 py-2 text-left">Date</th>
                            <th class="px-3 py-2 text-left">N° pièce</th>
                            <th class="px-3 py-2 text-left">Source</th>
                            <th class="px-3 py-2 text-left">Client</th>
                            <th class="px-3 py-2 text-right">HT</th>
                            <th class="px-3 py-2 text-right">TTC</th>
                            <th class="px-3 py-2 text-right">Avoirs</th>
                            <th class="px-3 py-2 text-right">Encaissé</th>
                            <th class="px-3 py-2 text-right">Reste</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="ecriture in rapport.ecritures" :key="ecriture.id" class="hover:bg-gray-50">
                            <td class="px-3 py-2">{{ ecriture.date }}</td>
                            <td class="px-3 py-2 font-medium">{{ ecriture.numero }}</td>
                            <td class="px-3 py-2">{{ ecriture.source }}</td>
                            <td class="px-3 py-2">{{ ecriture.client }}</td>
                            <td class="px-3 py-2 text-right">{{ formatMontant(ecriture.ht) }}</td>
                            <td class="px-3 py-2 text-right">{{ formatMontant(ecriture.ttc) }}</td>
                            <td class="px-3 py-2 text-right text-rose-600">{{ formatMontant(ecriture.avoirs) }}</td>
                            <td class="px-3 py-2 text-right text-emerald-600">{{ formatMontant(ecriture.paye) }}</td>
                            <td class="px-3 py-2 text-right text-amber-600">{{ formatMontant(ecriture.reste) }}</td>
                        </tr>
                    </tbody>
                </table>
                <p v-if="!rapport.ecritures?.length" class="p-6 text-center text-sm text-gray-500">Aucune écriture pour ces filtres</p>
            </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import {
    creerGraphiqueBarres,
    creerGraphiqueEvolution,
    creerGraphiqueRepartition,
    detruireGraphiques,
    formatMontant,
    formatNombre,
    formatVariation,
    parametresAnalyse,
} from '@/composables/useChiffreAffaireAnalyse';
import { useDataRefresh } from '@/composables/useDataRefresh';
import axiosInstance from '@/lib/axios';
import { getDownloadUrl } from '@/utils/url';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const onglets = [
    { id: 'analyse', libelle: '📈 Analyse' },
    { id: 'classements', libelle: '🏆 Classements' },
    { id: 'graphiques', libelle: '📊 Graphiques' },
    { id: 'ecritures', libelle: '📒 Écritures' },
];

const dimensionsAffichees = {
    agence: { titre: '🏢 Par agence' },
    commercial: { titre: '👤 Par commercial' },
    vendeur: { titre: '🛒 Par vendeur' },
    client: { titre: '👥 Par client' },
    categorie: { titre: '📦 Par catégorie' },
    produit: { titre: '🛍️ Par produit' },
    mode_paiement: { titre: '💳 Par mode de paiement' },
    type_facture: { titre: '📋 Par type de facture' },
};

const chargementEnCours = ref(false);
const donneesChargees = ref(false);
const erreur = ref('');
const rapport = ref({});
const ongletActif = ref('analyse');

const agences = ref([]);
const commerciaux = ref([]);
const clients = ref([]);
const categories = ref([]);
const produits = ref([]);
const modesPaiement = ref([]);
const vendeurs = ref([]);

const graphiqueEvolution = ref(null);
const graphiqueBarres = ref(null);
const graphiqueRepartition = ref(null);
const graphiques = ref([]);

const filtres = ref({
    periode: 'mois',
    date_debut: '',
    date_fin: '',
    type_analyse: 'global',
    agence_id: '',
    agence_uuid: null,
    commercial_id: '',
    commercial_uuid: null,
    vendeur_id: '',
    vendeur_uuid: null,
    client_id: '',
    client_uuid: null,
    categorie_id: '',
    produit_id: '',
    mode_paiement: '',
    type_facture: '',
});

const kpis = computed(() => rapport.value.kpis || null);

const dimensionActive = computed(() => {
    const dimension = filtres.value.type_analyse;

    return dimension === 'global' || dimension === 'statut' ? 'type_facture' : dimension;
});

const colonneLibelle = computed(() => {
    const libelles = {
        agence: 'Agence',
        commercial: 'Commercial',
        vendeur: 'Vendeur',
        client: 'Client',
        categorie: 'Catégorie',
        produit: 'Produit',
        mode_paiement: 'Mode de paiement',
        type_facture: 'Type de facture',
    };

    return libelles[dimensionActive.value] || 'Synthèse globale';
});

const resultats = computed(() => {
    if (kpis.value && filtres.value.type_analyse === 'global') {
        return [
            {
                cle: 'global',
                libelle: 'Total global',
                nombre_factures: kpis.value.nombre_factures,
                ca_ht: kpis.value.ca_ht,
                tva: kpis.value.tva,
                ca_ttc: kpis.value.ca_ttc,
                part_du_ca: 100,
            },
        ];
    }

    return rapport.value.classements?.[dimensionActive.value] || [];
});

const indicateurs = computed(() => {
    const valeurs = kpis.value || {};

    return [
        {
            libelle: 'CA HT',
            valeur: formatMontant(valeurs.ca_ht),
            couleur: 'text-blue-600',
            detail: `${formatVariation(valeurs.evolution?.ca_ht)} vs période précédente`,
        },
        {
            libelle: 'TVA collectée',
            valeur: formatMontant(valeurs.tva),
            couleur: 'text-green-600',
            detail: `${valeurs.nombre_factures || 0} factures`,
        },
        { libelle: 'Précompte', valeur: formatMontant(valeurs.precompte), couleur: 'text-cyan-700', detail: 'Sur factures validées' },
        {
            libelle: 'CA TTC',
            valeur: formatMontant(valeurs.ca_ttc),
            couleur: 'text-purple-600',
            detail: `Panier moyen ${formatMontant(valeurs.panier_moyen)}`,
        },
        {
            libelle: 'CA net après avoirs',
            valeur: formatMontant(valeurs.ca_net_ttc),
            couleur: 'text-indigo-600',
            detail: `${valeurs.nombre_avoirs || 0} avoirs`,
        },
        {
            libelle: 'Encaissements',
            valeur: formatMontant(valeurs.encaissements),
            couleur: 'text-emerald-600',
            detail: `${formatNombre(valeurs.taux_recouvrement, 1)} % du facturé`,
        },
        {
            libelle: 'Créances',
            valeur: formatMontant(valeurs.creances),
            couleur: 'text-amber-600',
            detail: `${valeurs.factures_non_soldees || 0} factures non soldées`,
        },
        {
            libelle: 'Créances recouvrées',
            valeur: formatMontant(valeurs.creances_recouvrees),
            couleur: 'text-teal-700',
            detail: `${formatNombre(valeurs.nombre_creances_recouvrees || 0, 0)} facture(s)/créance(s) sur la période`,
        },
        { libelle: 'Avoirs validés', valeur: formatMontant(valeurs.avoirs), couleur: 'text-rose-600', detail: 'Déduits du CA TTC' },
        {
            libelle: 'Équilibre',
            valeur: valeurs.equilibre ? '✓ Équilibré' : '✗ Écart',
            couleur: valeurs.equilibre ? 'text-green-600' : 'text-red-600',
            detail: `Écart ${formatMontant(valeurs.difference_equilibre)}`,
        },
    ];
});

const dateLocale = (date) => {
    const annee = date.getFullYear();
    const mois = String(date.getMonth() + 1).padStart(2, '0');
    const jour = String(date.getDate()).padStart(2, '0');

    return `${annee}-${mois}-${jour}`;
};

const onPeriodeChange = () => {
    const aujourdHui = new Date();

    switch (filtres.value.periode) {
        case 'aujourd_hui':
            filtres.value.date_debut = dateLocale(aujourdHui);
            filtres.value.date_fin = dateLocale(aujourdHui);
            break;
        case 'hier': {
            const hier = new Date(aujourdHui);
            hier.setDate(hier.getDate() - 1);
            filtres.value.date_debut = dateLocale(hier);
            filtres.value.date_fin = dateLocale(hier);
            break;
        }
        case 'semaine': {
            const debut = new Date(aujourdHui);
            debut.setDate(debut.getDate() - debut.getDay());
            const fin = new Date(debut);
            fin.setDate(fin.getDate() + 6);
            filtres.value.date_debut = dateLocale(debut);
            filtres.value.date_fin = dateLocale(fin);
            break;
        }
        case 'mois':
            filtres.value.date_debut = dateLocale(new Date(aujourdHui.getFullYear(), aujourdHui.getMonth(), 1));
            filtres.value.date_fin = dateLocale(new Date(aujourdHui.getFullYear(), aujourdHui.getMonth() + 1, 0));
            break;
        case 'trimestre': {
            const trimestre = Math.floor(aujourdHui.getMonth() / 3);
            filtres.value.date_debut = dateLocale(new Date(aujourdHui.getFullYear(), trimestre * 3, 1));
            filtres.value.date_fin = dateLocale(new Date(aujourdHui.getFullYear(), (trimestre + 1) * 3, 0));
            break;
        }
        case 'annee':
            filtres.value.date_debut = dateLocale(new Date(aujourdHui.getFullYear(), 0, 1));
            filtres.value.date_fin = dateLocale(new Date(aujourdHui.getFullYear(), 11, 31));
            break;
        default:
            break;
    }
};

const chargerDonnees = async () => {
    chargementEnCours.value = true;
    erreur.value = '';

    try {
        const response = await axiosInstance.get('/rapports/chiffre-affaire/analyse', {
            params: parametresAnalyse(filtres.value),
        });

        rapport.value = response.data;
        donneesChargees.value = true;

        await nextTick();
        dessinerGraphiques();
    } catch (error) {
        erreur.value = "Impossible de charger l'analyse. Vérifiez la période et les filtres sélectionnés.";
    } finally {
        chargementEnCours.value = false;
    }
};

const dessinerGraphiques = () => {
    if (ongletActif.value !== 'graphiques') {
        return;
    }

    detruireGraphiques(graphiques.value);
    graphiques.value = [];

    const classement = rapport.value.classements?.[dimensionActive.value] || [];
    const graphiqueEvolutionInstance = creerGraphiqueEvolution(graphiqueEvolution.value, rapport.value.evolution || []);
    const graphiqueBarresInstance = creerGraphiqueBarres(graphiqueBarres.value, classement.slice(0, 10));
    const graphiqueRepartitionInstance = creerGraphiqueRepartition(graphiqueRepartition.value, (rapport.value.classements?.agence || []).slice(0, 8));

    graphiques.value = [graphiqueEvolutionInstance, graphiqueBarresInstance, graphiqueRepartitionInstance].filter(Boolean);
};

const chargerReferences = async () => {
    const [agencesRes, commerciauxRes, clientsRes, categoriesRes, produitsRes, modesRes, vendeursRes] = await Promise.all([
        axiosInstance.get('/agences'),
        axiosInstance.get('/commerciaux'),
        axiosInstance.get('/clients'),
        axiosInstance.get('/categories'),
        axiosInstance.get('/articles'),
        axiosInstance.get('/mode-paiements'),
        axiosInstance.get('/vendeurs'),
    ]);

    agences.value = agencesRes.data;
    commerciaux.value = commerciauxRes.data;
    clients.value = clientsRes.data;
    categories.value = categoriesRes.data;
    produits.value = produitsRes.data;
    modesPaiement.value = (modesRes.data || []).filter((mode) => mode.actif !== false);
    vendeurs.value = (vendeursRes.data || []).filter((vendeur) => vendeur.actif !== false);
};

const reinitialiserFiltres = () => {
    filtres.value = {
        periode: 'mois',
        date_debut: '',
        date_fin: '',
        type_analyse: 'global',
        agence_id: '',
        agence_uuid: null,
        commercial_id: '',
        commercial_uuid: null,
        vendeur_id: '',
        vendeur_uuid: null,
        client_id: '',
        client_uuid: null,
        categorie_id: '',
        produit_id: '',
        mode_paiement: '',
        type_facture: '',
    };
    onPeriodeChange();
    chargerDonnees();
};

const exporter = (format) => {
    const params = new URLSearchParams(parametresAnalyse(filtres.value));
    window.open(getDownloadUrl(`/rapports/chiffre-affaire/exporter/${format}?${params.toString()}`), '_blank');
};

watch(ongletActif, async () => {
    await nextTick();
    dessinerGraphiques();
});

useDataRefresh(
    [
        'factures',
        'proformas',
        'avoirs',
        'reglements',
        'creances',
        'clients',
        'agences',
        'commerciaux',
        'vendeurs',
        'modes-paiement',
        'articles',
        'categories-articles',
    ],
    async () => {
        await chargerReferences();
        if (donneesChargees.value) {
            await chargerDonnees();
        }
    },
);

onMounted(async () => {
    onPeriodeChange();
    await chargerDonnees();

    try {
        await chargerReferences();
    } catch (error) {
        erreur.value = "Les listes de filtres n'ont pas pu être chargées.";
    }
});

onBeforeUnmount(() => detruireGraphiques(graphiques.value));
</script>
