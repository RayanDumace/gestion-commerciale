<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <h1 class="mb-6 text-3xl font-bold text-blue-700">🔄 Types de Mouvements</h1>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                <div class="text-2xl font-bold text-blue-600">{{ stats.total_types }}</div>
                <div class="text-sm text-blue-700">Total types</div>
            </div>
            <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                <div class="text-2xl font-bold text-green-600">{{ stats.types_actifs }}</div>
                <div class="text-sm text-green-700">Types actifs</div>
            </div>
            <div class="rounded-lg border border-purple-200 bg-purple-50 p-4">
                <div class="text-2xl font-bold text-purple-600">{{ stats.mouvements_jour }}</div>
                <div class="text-sm text-purple-700">Mouvements aujourd'hui</div>
            </div>
            <div class="rounded-lg border border-orange-200 bg-orange-50 p-4">
                <div class="text-2xl font-bold text-orange-600">{{ displayNumber(stats.montant_total) }}</div>
                <div class="text-sm text-orange-700">Montant total</div>
            </div>
        </div>

        <!-- Interface principale -->
        <div class="rounded-lg bg-white p-6 shadow">
            <div class="mb-6 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-blue-700">🔄 Configuration des Types de Mouvements</h3>
                <button @click="ouvrirModalType()" class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700">
                    ➕ Ajouter type
                </button>
            </div>

            <!-- Tableau des types -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Catégorie</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Description</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Validation</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Limite</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        <tr v-for="type in types" :key="type.id" class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="h-10 w-10 flex-shrink-0">
                                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100">
                                            <span class="font-semibold text-blue-600">{{ type.icone }}</span>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">{{ type.nom }}</div>
                                        <div class="text-sm text-gray-500">{{ type.code }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getCategorieClass(type.categorie)" class="rounded-full px-2 py-1 text-xs font-medium">
                                    {{ type.categorie }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">{{ type.description }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getValidationClass(type.validation)" class="rounded-full px-2 py-1 text-xs font-medium">
                                    {{ type.validation }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">{{ type.limite }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getStatutClass(type.statut)" class="rounded-full px-2 py-1 text-xs font-medium">
                                    {{ type.statut }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                <button @click="editerType(type)" class="mr-3 text-blue-600 hover:text-blue-900">✏️</button>
                                <button @click="voirDetails(type)" class="mr-3 text-green-600 hover:text-green-900">👁️</button>
                                <button @click="toggleStatut(type)" class="text-orange-600 hover:text-orange-900">🔄</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal pour ajouter/éditer type -->
        <div v-if="modalTypeOuvert" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="w-full max-w-md rounded-lg bg-white p-6">
                <h3 class="mb-4 text-lg font-semibold">{{ modeEdition ? 'Modifier' : 'Ajouter' }} un type de mouvement</h3>

                <form @submit.prevent="sauvegarderType" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Nom du type</label>
                        <input type="text" v-model="formType.nom" class="input" required />
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Code</label>
                        <input type="text" v-model="formType.code" class="input" required />
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Description</label>
                        <textarea v-model="formType.description" class="input" rows="2"></textarea>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Catégorie</label>
                        <select v-model="formType.categorie" class="input" required>
                            <option value="">Sélectionner une catégorie</option>
                            <option value="entree">Entrée</option>
                            <option value="sortie">Sortie</option>
                            <option value="transfert">Transfert</option>
                            <option value="regularisation">Régularisation</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Validation requise</label>
                        <select v-model="formType.validation" class="input" required>
                            <option value="">Sélectionner le niveau</option>
                            <option value="aucune">Aucune</option>
                            <option value="superviseur">Superviseur</option>
                            <option value="ordonnateur">Ordonnateur</option>
                            <option value="directeur">Directeur</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Limite de montant</label>
                        <input type="number" v-model="formType.limite" class="input" />
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Icône</label>
                        <input type="text" v-model="formType.icone" class="input" placeholder="🔄" />
                    </div>

                    <div class="flex justify-end space-x-3">
                        <button type="button" @click="fermerModalType" class="rounded bg-gray-500 px-4 py-2 text-white transition hover:bg-gray-600">
                            Annuler
                        </button>
                        <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700">
                            {{ modeEdition ? 'Modifier' : 'Ajouter' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { onMounted, reactive, ref } from 'vue';

// État réactif
const modalTypeOuvert = ref(false);
const modeEdition = ref(false);

// Données
const types = ref([]);

// Statistiques
const stats = reactive({
    total_types: 0,
    types_actifs: 0,
    mouvements_jour: 0,
    montant_total: '0 FCFA',
});

// Formulaires
const formType = reactive({
    nom: '',
    code: '',
    description: '',
    categorie: '',
    validation: '',
    limite: 0,
    icone: '🔄',
});

// Méthodes
const getCategorieClass = (categorie: string) => {
    switch (categorie) {
        case 'entree':
            return 'bg-green-100 text-green-800';
        case 'sortie':
            return 'bg-red-100 text-red-800';
        case 'transfert':
            return 'bg-blue-100 text-blue-800';
        case 'regularisation':
            return 'bg-purple-100 text-purple-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const getValidationClass = (validation: string) => {
    switch (validation) {
        case 'aucune':
            return 'bg-gray-100 text-gray-800';
        case 'superviseur':
            return 'bg-yellow-100 text-yellow-800';
        case 'ordonnateur':
            return 'bg-orange-100 text-orange-800';
        case 'directeur':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const getStatutClass = (statut: string) => {
    switch (statut) {
        case 'actif':
            return 'bg-green-100 text-green-800';
        case 'inactif':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const ouvrirModalType = (type = null) => {
    if (type) {
        Object.assign(formType, type);
        modeEdition.value = true;
    } else {
        Object.assign(formType, {
            nom: '',
            code: '',
            description: '',
            categorie: '',
            validation: '',
            limite: 0,
            icone: '🔄',
        });
        modeEdition.value = false;
    }
    modalTypeOuvert.value = true;
};

const fermerModalType = () => {
    modalTypeOuvert.value = false;
    modeEdition.value = false;
};

const sauvegarderType = async () => {
    try {
        if (modeEdition.value) {
            await axiosInstance.put(`/types-mouvements/${formType.id}`, formType);
        } else {
            await axiosInstance.post('/types-mouvements', formType);
        }
        fermerModalType();
        await chargerDonnees();
        alert(modeEdition.value ? 'Type modifié avec succès!' : 'Type ajouté avec succès!');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        alert('Erreur lors de la sauvegarde');
    }
};

const editerType = (type: any) => {
    ouvrirModalType(type);
};

const voirDetails = (type: any) => {};

const toggleStatut = async (type: any) => {
    try {
        await axiosInstance.put(`/types-mouvements/${type.id}/toggle-statut`);
        await chargerDonnees();
        alert('Statut modifié avec succès!');
    } catch (error) {
        console.error('Erreur lors de la modification:', error);
        alert('Erreur lors de la modification');
    }
};

const chargerDonnees = async () => {
    try {
        // Charger les types de mouvements
        const typesRes = await axiosInstance.get('/types-mouvements');
        types.value = typesRes.data;

        // Charger les statistiques
        const statsRes = await axiosInstance.get('/types-mouvements/statistiques');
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
