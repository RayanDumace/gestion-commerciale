<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <h1 class="mb-6 text-3xl font-bold text-blue-700">⚖️ Régularisation</h1>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                <div class="text-2xl font-bold text-blue-600">{{ stats.total_regularisations }}</div>
                <div class="text-sm text-blue-700">Total régularisations</div>
            </div>
            <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                <div class="text-2xl font-bold text-green-600">{{ stats.regularisations_validees }}</div>
                <div class="text-sm text-green-700">Validées</div>
            </div>
            <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                <div class="text-2xl font-bold text-yellow-600">{{ stats.regularisations_en_attente }}</div>
                <div class="text-sm text-yellow-700">En attente</div>
            </div>
            <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                <div class="text-2xl font-bold text-red-600">{{ displayNumber(stats.montant_total_ecarts) }}</div>
                <div class="text-sm text-red-700">Montant total écarts</div>
            </div>
        </div>

        <!-- Interface principale -->
        <div class="rounded-lg bg-white p-6 shadow">
            <div class="mb-6 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-blue-700">⚖️ Gestion des Régularisations</h3>
                <button @click="ouvrirModalRegularisation()" class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700">
                    ➕ Nouvelle régularisation
                </button>
            </div>

            <!-- Filtres -->
            <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">🔍 Recherche</label>
                    <input type="text" v-model="filtres.recherche" class="input" placeholder="Référence, description..." />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">📊 Statut</label>
                    <select v-model="filtres.statut" class="input">
                        <option value="">Tous les statuts</option>
                        <option value="en_attente">En attente</option>
                        <option value="validee">Validée</option>
                        <option value="rejetee">Rejetée</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">🏦 Caisse</label>
                    <select v-model="filtres.caisse_id" class="input">
                        <option value="">Toutes les caisses</option>
                        <option v-for="caisse in caisses" :key="caisse.id" :value="caisse.id">
                            {{ caisse.nom }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">📅 Date</label>
                    <input type="date" v-model="filtres.date" class="input" />
                </div>
            </div>

            <!-- Tableau des régularisations -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Référence</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Caisse</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Écart</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Justification</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        <tr v-for="regularisation in regularisations" :key="regularisation.id" class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ regularisation.reference }}</div>
                                <div class="text-sm text-gray-500">{{ regularisation.date }}</div>
                            </td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">{{ regularisation.caisse }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getTypeClass(regularisation.type)" class="rounded-full px-2 py-1 text-xs font-medium">
                                    {{ regularisation.type }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium" :class="regularisation.ecart >= 0 ? 'text-green-600' : 'text-red-600'">
                                    {{ regularisation.ecart }} FCFA
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">{{ regularisation.justification }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getStatutClass(regularisation.statut)" class="rounded-full px-2 py-1 text-xs font-medium">
                                    {{ regularisation.statut }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                <button @click="voirDetails(regularisation)" class="mr-3 text-green-600 hover:text-green-900">👁️</button>
                                <button
                                    @click="validerRegularisation(regularisation)"
                                    v-if="regularisation.statut === 'en_attente'"
                                    class="mr-3 text-blue-600 hover:text-blue-900"
                                >
                                    ✅
                                </button>
                                <button
                                    @click="rejeterRegularisation(regularisation)"
                                    v-if="regularisation.statut === 'en_attente'"
                                    class="text-red-600 hover:text-red-900"
                                >
                                    ❌
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal pour ajouter/éditer régularisation -->
        <div v-if="modalRegularisationOuvert" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="w-full max-w-md rounded-lg bg-white p-6">
                <h3 class="mb-4 text-lg font-semibold">{{ modeEdition ? 'Modifier' : 'Nouvelle' }} régularisation</h3>

                <form @submit.prevent="sauvegarderRegularisation" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Caisse</label>
                        <select v-model="formRegularisation.caisse_id" class="input" required>
                            <option value="">Sélectionner une caisse</option>
                            <option v-for="caisse in caisses" :key="caisse.id" :value="caisse.id">
                                {{ caisse.nom }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Type de régularisation</label>
                        <select v-model="formRegularisation.type" class="input" required>
                            <option value="">Sélectionner un type</option>
                            <option value="surplus">Surplus</option>
                            <option value="manque">Manque</option>
                            <option value="erreur_comptable">Erreur comptable</option>
                            <option value="vol">Vol</option>
                            <option value="autre">Autre</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Montant de l'écart</label>
                        <input type="number" v-model="formRegularisation.montant" class="input" required />
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Justification</label>
                        <textarea v-model="formRegularisation.justification" class="input" rows="3" required></textarea>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Responsable</label>
                        <input type="text" v-model="formRegularisation.responsable" class="input" required />
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Observations</label>
                        <textarea v-model="formRegularisation.observations" class="input" rows="2"></textarea>
                    </div>

                    <div class="flex justify-end space-x-3">
                        <button
                            type="button"
                            @click="fermerModalRegularisation"
                            class="rounded bg-gray-500 px-4 py-2 text-white transition hover:bg-gray-600"
                        >
                            Annuler
                        </button>
                        <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700">
                            {{ modeEdition ? 'Modifier' : 'Créer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de détails -->
        <div v-if="modalDetailsOuvert" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="w-full max-w-lg rounded-lg bg-white p-6">
                <h3 class="mb-4 text-lg font-semibold">📋 Détails de la régularisation</h3>

                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Référence</label>
                            <div class="text-sm text-gray-900">{{ detailsRegularisation.reference }}</div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Date</label>
                            <div class="text-sm text-gray-900">{{ detailsRegularisation.date }}</div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Caisse</label>
                            <div class="text-sm text-gray-900">{{ detailsRegularisation.caisse }}</div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Type</label>
                            <div class="text-sm text-gray-900">{{ detailsRegularisation.type }}</div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Montant écart</label>
                            <div class="text-sm font-medium" :class="detailsRegularisation.ecart >= 0 ? 'text-green-600' : 'text-red-600'">
                                {{ detailsRegularisation.ecart }} FCFA
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Statut</label>
                            <div class="text-sm text-gray-900">{{ detailsRegularisation.statut }}</div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Justification</label>
                        <div class="rounded bg-gray-50 p-3 text-sm text-gray-900">{{ detailsRegularisation.justification }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Observations</label>
                        <div class="rounded bg-gray-50 p-3 text-sm text-gray-900">
                            {{ detailsRegularisation.observations || 'Aucune observation' }}
                        </div>
                    </div>

                    <div v-if="detailsRegularisation.historique">
                        <label class="block text-sm font-medium text-gray-700">Historique</label>
                        <div class="max-h-32 overflow-y-auto rounded bg-gray-50 p-3 text-sm text-gray-900">
                            <div v-for="(action, index) in detailsRegularisation.historique" :key="index" class="mb-2">
                                <span class="font-medium">{{ action.date }}</span> - {{ action.action }} par {{ action.utilisateur }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <button @click="fermerModalDetails" class="rounded bg-gray-500 px-4 py-2 text-white transition hover:bg-gray-600">Fermer</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { onMounted, reactive, ref } from 'vue';

// État réactif
const modalRegularisationOuvert = ref(false);
const modalDetailsOuvert = ref(false);
const modeEdition = ref(false);

// Données
const regularisations = ref([]);
const caisses = ref([]);

// Filtres
const filtres = reactive({
    recherche: '',
    statut: '',
    caisse_id: '',
    caisse_uuid: null,
    date: '',
});

// Statistiques
const stats = reactive({
    total_regularisations: 0,
    regularisations_validees: 0,
    regularisations_en_attente: 0,
    montant_total_ecarts: '0 FCFA',
});

// Formulaires
const formRegularisation = reactive({
    caisse_id: '',
    caisse_uuid: null,
    type: '',
    montant: 0,
    justification: '',
    responsable: '',
    observations: '',
});

const detailsRegularisation = reactive({
    reference: '',
    date: '',
    caisse: '',
    type: '',
    ecart: 0,
    statut: '',
    justification: '',
    observations: '',
    historique: [],
});

// Méthodes
const getTypeClass = (type: string) => {
    switch (type) {
        case 'surplus':
            return 'bg-green-100 text-green-800';
        case 'manque':
            return 'bg-red-100 text-red-800';
        case 'erreur_comptable':
            return 'bg-yellow-100 text-yellow-800';
        case 'vol':
            return 'bg-red-100 text-red-800';
        case 'autre':
            return 'bg-gray-100 text-gray-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const getStatutClass = (statut: string) => {
    switch (statut) {
        case 'en_attente':
            return 'bg-yellow-100 text-yellow-800';
        case 'validee':
            return 'bg-green-100 text-green-800';
        case 'rejetee':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const ouvrirModalRegularisation = (regularisation = null) => {
    if (regularisation) {
        Object.assign(formRegularisation, regularisation);
        modeEdition.value = true;
    } else {
        Object.assign(formRegularisation, {
            caisse_id: '',
            caisse_uuid: null,
            type: '',
            montant: 0,
            justification: '',
            responsable: '',
            observations: '',
        });
        modeEdition.value = false;
    }
    modalRegularisationOuvert.value = true;
};

const fermerModalRegularisation = () => {
    modalRegularisationOuvert.value = false;
    modeEdition.value = false;
};

const sauvegarderRegularisation = async () => {
    try {
        if (modeEdition.value) {
            await axiosInstance.put(`/regularisations/${formRegularisation.id}`, formRegularisation);
        } else {
            await axiosInstance.post('/regularisations', formRegularisation);
        }
        fermerModalRegularisation();
        await chargerDonnees();
        alert(modeEdition.value ? 'Régularisation modifiée avec succès!' : 'Régularisation créée avec succès!');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        alert('Erreur lors de la sauvegarde');
    }
};

const voirDetails = (regularisation: any) => {
    Object.assign(detailsRegularisation, regularisation);
    modalDetailsOuvert.value = true;
};

const fermerModalDetails = () => {
    modalDetailsOuvert.value = false;
};

const validerRegularisation = async (regularisation: any) => {
    try {
        await axiosInstance.put(`/regularisations/${regularisation.id}/valider`);
        await chargerDonnees();
        alert('Régularisation validée avec succès!');
    } catch (error) {
        console.error('Erreur lors de la validation:', error);
        alert('Erreur lors de la validation');
    }
};

const rejeterRegularisation = async (regularisation: any) => {
    try {
        await axiosInstance.put(`/regularisations/${regularisation.id}/rejeter`);
        await chargerDonnees();
        alert('Régularisation rejetée avec succès!');
    } catch (error) {
        console.error('Erreur lors du rejet:', error);
        alert('Erreur lors du rejet');
    }
};

const chargerDonnees = async () => {
    try {
        // Charger les régularisations
        const regularisationsRes = await axiosInstance.get('/regularisations');
        regularisations.value = regularisationsRes.data;

        // Charger les caisses
        const caissesRes = await axiosInstance.get('/caisses');
        caisses.value = caissesRes.data;

        // Charger les statistiques
        const statsRes = await axiosInstance.get('/regularisations/statistiques');
        Object.assign(stats, statsRes.data);
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
    }
};

// Chargement initial
onMounted(async () => {
    await chargerDonnees();
});
</script>

<style module>
.input {
    @apply w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500 focus:outline-none;
}
</style>
