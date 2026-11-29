<template>
    <div class="rounded-lg bg-white p-6 shadow-lg">
        <!-- En-tête -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">📅 Suivi des Échéances</h1>
                <p class="text-gray-600">Gestion et suivi des échéances clients</p>
            </div>
            <div class="flex space-x-2">
                <button @click="rechargerDonnees" class="btn-secondary">
                    <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                        ></path>
                    </svg>
                    Actualiser
                </button>
                <button @click="exporterDonnees" class="btn-primary">
                    <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                        ></path>
                    </svg>
                    Exporter
                </button>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                <div class="text-sm font-medium text-blue-600">Total Échéances</div>
                <div class="text-2xl font-bold text-blue-800">{{ formatMontant(statistiques.total_echeances) }}</div>
                <div class="text-xs text-blue-600">{{ statistiques.nombre_echeances }} factures</div>
            </div>
            <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                <div class="text-sm font-medium text-green-600">À Venir (7j)</div>
                <div class="text-2xl font-bold text-green-800">{{ formatMontant(statistiques.a_venir_7j) }}</div>
                <div class="text-xs text-green-600">{{ statistiques.nombre_a_venir_7j }} factures</div>
            </div>
            <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                <div class="text-sm font-medium text-yellow-600">En Retard</div>
                <div class="text-2xl font-bold text-yellow-800">{{ formatMontant(statistiques.en_retard) }}</div>
                <div class="text-xs text-yellow-600">{{ statistiques.nombre_en_retard }} factures</div>
            </div>
            <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                <div class="text-sm font-medium text-red-600">Retard > 30j</div>
                <div class="text-2xl font-bold text-red-800">{{ formatMontant(statistiques.retard_30j) }}</div>
                <div class="text-xs text-red-600">{{ statistiques.nombre_retard_30j }} factures</div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mb-6 rounded-lg bg-gray-50 p-4">
            <h3 class="mb-4 text-lg font-medium text-gray-900">🔍 Filtres</h3>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Client</label>
                    <select v-model="filtres.client_id" class="input">
                        <option value="">Tous les clients</option>
                        <option v-for="client in clients" :key="client.id" :value="client.id">
                            {{ client.nom }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Statut</label>
                    <select v-model="filtres.statut" class="input">
                        <option value="">Tous les statuts</option>
                        <option value="a_venir">À venir</option>
                        <option value="en_retard">En retard</option>
                        <option value="recouvre">Recouvré</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Montant minimum</label>
                    <input v-model="filtres.montant_min" type="number" placeholder="0" class="input" />
                </div>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Date début</label>
                    <input v-model="filtres.date_debut" type="date" class="input" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Date fin</label>
                    <input v-model="filtres.date_fin" type="date" class="input" />
                </div>
                <div class="flex items-end">
                    <button @click="reinitialiserFiltres" class="btn-secondary">Réinitialiser</button>
                </div>
            </div>
        </div>

        <!-- Onglets -->
        <div class="mb-6">
            <div class="border-b border-gray-200">
                <nav class="-mb-px flex space-x-8">
                    <button
                        @click="ongletActif = 'a_venir'"
                        :class="[
                            'border-b-2 px-1 py-2 text-sm font-medium',
                            ongletActif === 'a_venir'
                                ? 'border-blue-500 text-blue-600'
                                : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700',
                        ]"
                    >
                        ⏰ À Venir
                    </button>
                    <button
                        @click="ongletActif = 'en_retard'"
                        :class="[
                            'border-b-2 px-1 py-2 text-sm font-medium',
                            ongletActif === 'en_retard'
                                ? 'border-blue-500 text-blue-600'
                                : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700',
                        ]"
                    >
                        ⚠️ En Retard
                    </button>
                </nav>
            </div>
        </div>

        <!-- Contenu des onglets -->
        <div v-if="ongletActif === 'a_venir'">
            <div class="overflow-hidden bg-white shadow sm:rounded-md">
                <ul class="divide-y divide-gray-200">
                    <li v-for="echeance in echeancesAVenir" :key="echeance.id" class="px-6 py-4 hover:bg-gray-50">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-green-100">
                                        <span class="font-medium text-green-800">{{ echeance.jours_restants }}</span>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-medium text-gray-900">{{ echeance.client_nom }}</div>
                                    <div class="text-sm text-gray-500">{{ echeance.numero_facture }}</div>
                                </div>
                            </div>
                            <div class="flex items-center space-x-4">
                                <div class="text-right">
                                    <div class="text-sm font-medium text-gray-900">{{ formatMontant(echeance.montant) }}</div>
                                    <div class="text-sm text-gray-500">{{ formatDate(echeance.date_echeance) }}</div>
                                </div>
                                <button @click="voirDetails(echeance)" class="text-blue-600 hover:text-blue-900">👁️</button>
                            </div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <div v-if="ongletActif === 'en_retard'">
            <div class="overflow-hidden bg-white shadow sm:rounded-md">
                <ul class="divide-y divide-gray-200">
                    <li v-for="echeance in echeancesEnRetard" :key="echeance.id" class="px-6 py-4 hover:bg-gray-50">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-red-100">
                                        <span class="font-medium text-red-800">{{ echeance.jours_retard }}</span>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-medium text-gray-900">{{ echeance.client_nom }}</div>
                                    <div class="text-sm text-gray-500">{{ echeance.numero_facture }}</div>
                                </div>
                            </div>
                            <div class="flex items-center space-x-4">
                                <div class="text-right">
                                    <div class="text-sm font-medium text-gray-900">{{ formatMontant(echeance.montant) }}</div>
                                    <div class="text-sm text-gray-500">{{ formatDate(echeance.date_echeance) }}</div>
                                </div>
                                <button @click="voirDetails(echeance)" class="text-blue-600 hover:text-blue-900">👁️</button>
                            </div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Modal Détails -->
        <div v-if="modalDetails" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
            <div class="relative top-20 mx-auto w-11/12 rounded-md border bg-white p-5 shadow-lg md:w-3/4 lg:w-1/2">
                <div class="mt-3">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900">📋 Détails de l'Échéance</h3>
                        <button @click="modalDetails = false" class="text-gray-400 hover:text-gray-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <div v-if="echeanceSelectionnee" class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Client</label>
                                <p class="mt-1 text-sm text-gray-900">{{ echeanceSelectionnee.client_nom }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Numéro Facture</label>
                                <p class="mt-1 text-sm text-gray-900">{{ echeanceSelectionnee.numero_facture }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Date Échéance</label>
                                <p class="mt-1 text-sm text-gray-900">{{ formatDate(echeanceSelectionnee.date_echeance) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Montant</label>
                                <p class="mt-1 text-sm text-gray-900">{{ formatMontant(echeanceSelectionnee.montant) }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Jours Restants/Retard</label>
                                <p class="mt-1 text-sm text-gray-900">
                                    <span :class="echeanceSelectionnee.jours_retard > 0 ? 'text-red-600' : 'text-green-600'">
                                        {{
                                            echeanceSelectionnee.jours_retard > 0
                                                ? echeanceSelectionnee.jours_retard + ' jours de retard'
                                                : echeanceSelectionnee.jours_restants + ' jours restants'
                                        }}
                                    </span>
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Statut</label>
                                <span :class="getStatutClass(echeanceSelectionnee.statut)" class="rounded-full px-2 py-1 text-xs font-medium">
                                    {{ getStatutLabel(echeanceSelectionnee.statut) }}
                                </span>
                            </div>
                        </div>

                        <div class="flex justify-end space-x-2 pt-4">
                            <button @click="modalDetails = false" class="btn-secondary">Fermer</button>
                            <button @click="modifierEcheance(echeanceSelectionnee)" class="btn-primary">Modifier</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { onMounted, reactive, ref, watch } from 'vue';

// État réactif
const ongletActif = ref('a_venir');
const modalDetails = ref(false);
const echeanceSelectionnee = ref(null);
const clients = ref([]);
const echeancesAVenir = ref([]);
const echeancesEnRetard = ref([]);
const statistiques = ref({
    total_echeances: 0,
    nombre_echeances: 0,
    a_venir_7j: 0,
    nombre_a_venir_7j: 0,
    en_retard: 0,
    nombre_en_retard: 0,
    retard_30j: 0,
    nombre_retard_30j: 0,
});

// Filtres
const filtres = reactive({
    client_id: '',
    client_uuid: null,
    statut: '',
    date_debut: '',
    date_fin: '',
    montant_min: '',
});

// Fonction pour charger les données
const chargerDonnees = async () => {
    try {
        const response = await axiosInstance.get('/api/echeances', { params: filtres });
        const data = response.data;

        // Mettre à jour les données
        echeancesAVenir.value = data.a_venir || [];
        echeancesEnRetard.value = data.en_retard || [];
        statistiques.value = data.statistiques || {
            total_echeances: 0,
            nombre_echeances: 0,
            a_venir_7j: 0,
            nombre_a_venir_7j: 0,
            en_retard: 0,
            nombre_en_retard: 0,
            retard_30j: 0,
            nombre_retard_30j: 0,
        };
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
    }
};

// Fonction pour charger les clients
const chargerClients = async () => {
    try {
        const response = await axiosInstance.get('/api/clients');
        clients.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des clients:', error);
    }
};

// Actions
const rechargerDonnees = () => {
    chargerDonnees();
};

const reinitialiserFiltres = () => {
    Object.keys(filtres).forEach((key) => {
        filtres[key] = '';
    });
};

const exporterDonnees = () => {};

const voirDetails = (echeance: any) => {
    // S'assurer que toutes les propriétés nécessaires sont présentes
    const echeanceFormatee = {
        id: echeance.id || 0,
        client_id: echeance.client_id || 0,
        client_uuid: echeance.client_uuid ?? null,
        client_nom: echeance.client_nom || 'Client inconnu',
        client_code: echeance.client_code || '',
        numero_facture: echeance.numero_facture || 'N/A',
        date_facture: echeance.date_facture || null,
        date_echeance: echeance.date_echeance || null,
        montant: echeance.montant || 0,
        montant_ttc: echeance.montant_ttc || 0,
        reste_a_payer: echeance.reste_a_payer || 0,
        jours_retard: echeance.jours_retard || 0,
        jours_restants: echeance.jours_restants || 0,
        statut: echeance.statut || 'inconnu',
        facture_id: echeance.facture_id || 0,
    };

    echeanceSelectionnee.value = echeanceFormatee;
    modalDetails.value = true;
};

const modifierEcheance = async (echeance: any) => {
    try {
        // Demander la nouvelle date d'échéance
        const nouvelleDate = prompt("Nouvelle date d'échéance (YYYY-MM-DD):", echeance.date_echeance);

        if (!nouvelleDate) return;

        // Valider le format de date
        const dateRegex = /^\d{4}-\d{2}-\d{2}$/;
        if (!dateRegex.test(nouvelleDate)) {
            alert('Format de date invalide. Utilisez YYYY-MM-DD');
            return;
        }

        // Envoyer la modification au serveur
        const response = await axiosInstance.put(`/api/echeances/${echeance.id}/modifier`, {
            date_echeance: nouvelleDate,
        });

        if (response.data.message) {
            alert('Échéance modifiée avec succès');
            // Recharger les données
            chargerDonnees();
            modalDetails.value = false;
        } else {
            alert('Erreur lors de la modification: ' + (response.data.error || ''));
        }
    } catch (error) {
        console.error("Erreur lors de la modification de l'échéance:", error);
        alert("Erreur lors de la modification de l'échéance");
    }
};

// Utilitaires
const formatMontant = (montant: number) => {
    if (!montant || isNaN(montant)) return '0 F CFA';
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XAF',
    }).format(montant);
};

const formatDate = (date: string) => {
    if (!date) return 'Date invalide';
    try {
        return new Date(date).toLocaleDateString('fr-FR');
    } catch (error) {
        return 'Date invalide';
    }
};

const getStatutClass = (statut: string) => {
    switch (statut) {
        case 'a_venir':
            return 'bg-blue-100 text-blue-800';
        case 'en_retard':
            return 'bg-red-100 text-red-800';
        case 'recouvre':
            return 'bg-green-100 text-green-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const getStatutLabel = (statut: string) => {
    switch (statut) {
        case 'a_venir':
            return 'À venir';
        case 'en_retard':
            return 'En retard';
        case 'recouvre':
            return 'Recouvré';
        default:
            return 'Inconnu';
    }
};

// Watcher pour les filtres
watch(
    filtres,
    () => {
        chargerDonnees();
    },
    { deep: true },
);

// Initialisation
onMounted(() => {
    chargerClients();
    chargerDonnees();
});
</script>

<style module>
.btn-primary {
    @apply rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700;
}

.btn-secondary {
    @apply rounded bg-gray-600 px-4 py-2 text-white transition hover:bg-gray-700;
}

.input {
    @apply block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500 focus:outline-none;
}
</style>
