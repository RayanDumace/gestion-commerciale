<template>
    <div class="min-h-screen space-y-6 bg-gray-50 p-4">
        <!-- En-tête -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-blue-800">Chiffre mensuel comptable</h2>
                <p class="text-sm text-gray-600">Analyse financière du chiffre d'affaires facturé (ventes directes et factures converties)</p>
                <p v-if="rapport.periode?.libelle" class="mt-1 text-xs text-gray-500">Période analysée : {{ rapport.periode?.libelle }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-white shadow transition hover:bg-blue-700 disabled:bg-gray-400"
                    :disabled="chargement"
                    @click="chargerDonnees"
                >
                    <RefreshCw class="mr-2 inline-block h-4 w-4" :class="chargement ? 'animate-spin' : ''" />
                    Actualiser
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

        <!-- Filtres -->
        <div class="rounded-lg bg-white p-5 shadow">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-blue-700">🔍 Filtres d'analyse</h3>
                <button type="button" class="text-sm text-blue-600 hover:underline" @click="reinitialiserFiltres">Réinitialiser</button>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Mois</label>
                    <select v-model="filtres.mois" class="w-full rounded border p-2 text-sm" @change="chargerDonnees">
                        <option v-for="mois in moisListe" :key="mois.valeur" :value="mois.valeur">{{ mois.libelle }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Année</label>
                    <select v-model="filtres.annee" class="w-full rounded border p-2 text-sm" @change="chargerDonnees">
                        <option v-for="annee in anneesDisponibles" :key="annee" :value="annee">{{ annee }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Agence</label>
                    <select v-model="filtres.agence_id" class="w-full rounded border p-2 text-sm" @change="chargerDonnees">
                        <option value="">Toutes les agences</option>
                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">{{ agence.libelle }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Commercial</label>
                    <select v-model="filtres.commercial_id" class="w-full rounded border p-2 text-sm" @change="chargerDonnees">
                        <option value="">Tous les commerciaux</option>
                        <option v-for="commercial in commerciaux" :key="commercial.id" :value="commercial.id">
                            {{ commercial.nom }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Vendeur</label>
                    <select v-model="filtres.vendeur_id" class="w-full rounded border p-2 text-sm" @change="chargerDonnees">
                        <option value="">Tous les vendeurs</option>
                        <option v-for="vendeur in vendeurs" :key="vendeur.id" :value="vendeur.id">{{ vendeur.prenom }} {{ vendeur.nom }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Client</label>
                    <select v-model="filtres.client_id" class="w-full rounded border p-2 text-sm" @change="chargerDonnees">
                        <option value="">Tous les clients</option>
                        <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.nom }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Catégorie</label>
                    <select v-model="filtres.categorie_id" class="w-full rounded border p-2 text-sm" @change="chargerDonnees">
                        <option value="">Toutes les catégories</option>
                        <option v-for="categorie in categories" :key="categorie.id" :value="categorie.id">
                            {{ categorie.libelle }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Produit</label>
                    <select v-model="filtres.produit_id" class="w-full rounded border p-2 text-sm" @change="chargerDonnees">
                        <option value="">Tous les produits</option>
                        <option v-for="produit in produits" :key="produit.id" :value="produit.id">{{ produit.code }} - {{ produit.nom }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Mode de paiement</label>
                    <select v-model="filtres.mode_paiement" class="w-full rounded border p-2 text-sm" @change="chargerDonnees">
                        <option value="">Tous les modes</option>
                        <option v-for="mode in modesPaiement" :key="mode.id" :value="mode.libelle">{{ mode.libelle }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Type de facture</label>
                    <select v-model="filtres.type_facture" class="w-full rounded border p-2 text-sm" @change="chargerDonnees">
                        <option value="">Tous les types</option>
                        <option value="vente_directe">Vente directe</option>
                        <option value="sur_commande">Facture convertie</option>
                    </select>
                </div>
            </div>

            <p v-if="erreur" class="mt-4 rounded bg-red-50 p-3 text-sm text-red-700">{{ erreur }}</p>
        </div>

        <!-- Indicateurs clés -->
        <div v-if="kpis" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div v-for="indicateur in indicateurs" :key="indicateur.libelle" class="rounded-lg bg-white p-4 shadow">
                <p class="text-sm font-medium text-gray-500">{{ indicateur.libelle }}</p>
                <p class="mt-2 text-2xl font-bold" :class="indicateur.couleur">{{ indicateur.valeur }}</p>
                <p class="mt-1 text-xs text-gray-500">{{ indicateur.detail }}</p>
            </div>
        </div>

        <!-- Synthèse automatique -->
        <div v-if="rapport.synthese?.length" class="rounded-lg border-l-4 border-blue-500 bg-white p-5 shadow">
            <h3 class="mb-2 text-lg font-semibold text-blue-700">💡 Lecture financière</h3>
            <ul class="list-inside list-disc space-y-1 text-sm text-gray-700">
                <li v-for="(phrase, index) in rapport.synthese" :key="index">{{ phrase }}</li>
            </ul>
        </div>

        <!-- Graphiques -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-lg bg-white p-5 shadow">
                <h3 class="mb-4 font-semibold text-blue-700">📈 Évolution du CA (TTC, encaissements, créances)</h3>
                <div class="h-72"><canvas ref="graphiqueEvolution"></canvas></div>
            </div>
            <div class="rounded-lg bg-white p-5 shadow">
                <h3 class="mb-4 font-semibold text-blue-700">🏢 Répartition du CA par agence</h3>
                <div class="h-72"><canvas ref="graphiqueRepartition"></canvas></div>
            </div>
        </div>

        <!-- Classements -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-lg bg-white p-5 shadow">
                <h3 class="mb-4 font-semibold text-green-700">👥 Top clients</h3>
                <div
                    v-for="(client, index) in rapport.classements?.client?.slice(0, 10)"
                    :key="client.cle"
                    class="flex items-center justify-between border-b border-gray-100 py-2 last:border-0"
                >
                    <div class="flex items-center gap-2">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-100 text-xs font-bold text-blue-700">
                            {{ index + 1 }}
                        </span>
                        <span class="text-sm">{{ client.libelle }}</span>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-semibold">{{ formatMontant(client.ca_ttc) }}</div>
                        <div class="text-xs text-gray-500">{{ formatNombre(client.part_du_ca, 1) }} %</div>
                    </div>
                </div>
                <p v-if="!rapport.classements?.client?.length" class="text-sm text-gray-500">Aucune donnée</p>
            </div>

            <div class="rounded-lg bg-white p-5 shadow">
                <h3 class="mb-4 font-semibold text-purple-700">📦 Top produits</h3>
                <div
                    v-for="(produit, index) in rapport.classements?.produit?.slice(0, 10)"
                    :key="produit.cle"
                    class="flex items-center justify-between border-b border-gray-100 py-2 last:border-0"
                >
                    <div class="flex items-center gap-2">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-purple-100 text-xs font-bold text-purple-700">
                            {{ index + 1 }}
                        </span>
                        <span class="text-sm">{{ produit.libelle }}</span>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-semibold">{{ formatMontant(produit.ca_ttc) }}</div>
                        <div class="text-xs text-gray-500">{{ formatNombre(produit.part_du_ca, 1) }} %</div>
                    </div>
                </div>
                <p v-if="!rapport.classements?.produit?.length" class="text-sm text-gray-500">Aucune donnée</p>
            </div>
        </div>

        <!-- Créances recouvrées -->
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

        <!-- Écritures comptables -->
        <div class="rounded-lg bg-white p-5 shadow">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="font-semibold text-blue-700">📒 Écritures comptables</h3>
                <span class="text-xs text-gray-500">{{ rapport.ecritures?.length || 0 }} écritures</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                        <tr>
                            <th class="px-3 py-2 text-left">Date</th>
                            <th class="px-3 py-2 text-left">N° pièce</th>
                            <th class="px-3 py-2 text-left">Source</th>
                            <th class="px-3 py-2 text-left">Client</th>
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
</template>

<script setup>
import {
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
import { RefreshCw } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

const MOIS = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];

const moisListe = MOIS.map((libelle, index) => ({ valeur: index + 1, libelle }));
const anneesDisponibles = computed(() => {
    const anneeActuelle = new Date().getFullYear();

    return Array.from({ length: 6 }, (_, index) => anneeActuelle - 5 + index);
});

const chargement = ref(false);
const erreur = ref('');
const agences = ref([]);
const commerciaux = ref([]);
const vendeurs = ref([]);
const clients = ref([]);
const categories = ref([]);
const produits = ref([]);
const modesPaiement = ref([]);
const graphiqueEvolution = ref(null);
const graphiqueRepartition = ref(null);
const graphiques = ref([]);

const filtres = ref({
    mois: new Date().getMonth() + 1,
    annee: new Date().getFullYear(),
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

const rapport = ref({});
const kpis = computed(() => rapport.value.kpis || null);

const indicateurs = computed(() => {
    const valeurs = kpis.value || {};

    return [
        {
            libelle: "Chiffre d'affaires HT",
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
        { libelle: 'Précompte', valeur: formatMontant(valeurs.precompte), couleur: 'text-cyan-700', detail: 'Sur les factures validées' },
        {
            libelle: "Chiffre d'affaires TTC",
            valeur: formatMontant(valeurs.ca_ttc),
            couleur: 'text-purple-600',
            detail: `Panier moyen : ${formatMontant(valeurs.panier_moyen)}`,
        },
        {
            libelle: 'CA net après avoirs',
            valeur: formatMontant(valeurs.ca_net_ttc),
            couleur: 'text-indigo-600',
            detail: `${valeurs.nombre_avoirs || 0} avoirs validés`,
        },
        {
            libelle: 'Encaissements',
            valeur: formatMontant(valeurs.encaissements),
            couleur: 'text-emerald-600',
            detail: `${formatNombre(valeurs.taux_recouvrement, 1)} % du facturé`,
        },
        {
            libelle: 'Créances restantes',
            valeur: formatMontant(valeurs.creances),
            couleur: 'text-amber-600',
            detail: `${valeurs.factures_non_soldees || 0} factures non soldées`,
        },
        {
            libelle: 'Créances recouvrées',
            valeur: formatMontant(valeurs.creances_recouvrees),
            couleur: 'text-teal-600',
            detail: `${formatNombre(valeurs.nombre_creances_recouvrees || 0, 0)} facture(s)/créance(s) sur la période`,
        },
        { libelle: 'Avoirs validés', valeur: formatMontant(valeurs.avoirs), couleur: 'text-rose-600', detail: 'Déduits du CA TTC' },
        {
            libelle: 'Équilibre comptable',
            valeur: valeurs.equilibre ? '✓ Équilibré' : '✗ Écart',
            couleur: valeurs.equilibre ? 'text-green-600' : 'text-red-600',
            detail: `Différence : ${formatMontant(valeurs.difference_equilibre)}`,
        },
    ];
});

const chargerDonnees = async () => {
    chargement.value = true;
    erreur.value = '';

    try {
        const response = await axiosInstance.get('/rapports/chiffre-affaire/analyse', {
            params: parametresAnalyse(filtres.value),
        });

        rapport.value = response.data;

        await nextTick();
        dessinerGraphiques();
    } catch (error) {
        erreur.value = "Impossible de charger l'analyse financière. Vérifiez vos filtres et réessayez.";
    } finally {
        chargement.value = false;
    }
};

const dessinerGraphiques = () => {
    detruireGraphiques(graphiques.value);
    graphiques.value = [];

    const evolution = creerGraphiqueEvolution(graphiqueEvolution.value, rapport.value.evolution || []);
    const repartition = creerGraphiqueRepartition(graphiqueRepartition.value, (rapport.value.classements?.agence || []).slice(0, 8));

    graphiques.value = [evolution, repartition].filter(Boolean);
};

const chargerReferences = async () => {
    const [agencesRes, commerciauxRes, vendeursRes, clientsRes, categoriesRes, produitsRes, modesRes] = await Promise.all([
        axiosInstance.get('/agences'),
        axiosInstance.get('/commerciaux'),
        axiosInstance.get('/vendeurs'),
        axiosInstance.get('/clients'),
        axiosInstance.get('/categories'),
        axiosInstance.get('/articles'),
        axiosInstance.get('/mode-paiements'),
    ]);

    agences.value = agencesRes.data;
    commerciaux.value = commerciauxRes.data;
    vendeurs.value = (vendeursRes.data || []).filter((vendeur) => vendeur.actif !== false);
    clients.value = clientsRes.data;
    categories.value = categoriesRes.data;
    produits.value = produitsRes.data;
    modesPaiement.value = (modesRes.data || []).filter((mode) => mode.actif !== false);
};

const reinitialiserFiltres = () => {
    filtres.value = {
        mois: new Date().getMonth() + 1,
        annee: new Date().getFullYear(),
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
    chargerDonnees();
};

const exporter = (format) => {
    const params = new URLSearchParams(parametresAnalyse(filtres.value));
    window.open(getDownloadUrl(`/rapports/chiffre-affaire/exporter/${format}?${params.toString()}`), '_blank');
};

useDataRefresh(['factures', 'avoirs', 'reglements', 'clients', 'agences', 'commerciaux', 'vendeurs', 'articles', 'categories-articles'], async () => {
    await chargerDonnees();
});

onMounted(async () => {
    await chargerDonnees();
    try {
        await chargerReferences();
    } catch (error) {
        erreur.value = "Les listes de filtres n'ont pas pu être chargées.";
    }
});

onBeforeUnmount(() => detruireGraphiques(graphiques.value));
</script>
