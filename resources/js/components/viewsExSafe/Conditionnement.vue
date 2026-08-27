<template>
    <div class="p-6">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-green-800 mb-2">Gestion des Conditionnements</h1>
            <p class="text-gray-600">Configurez les différents types de conditionnement pour vos articles</p>
        </div>

        <!-- Formulaire d'ajout/modification -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">
                {{ isEditing ? 'Modifier le conditionnement' : 'Nouveau conditionnement' }}
            </h2>

            <form @submit.prevent="saveConditionnement" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="libelle" class="block text-sm font-medium text-gray-700 mb-1">
                            Libellé *
                        </label>
                        <input
                            type="text"
                            id="libelle"
                            v-model="form.libelle"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent"
                            placeholder="Ex: Carton, Palette, Sachet..."
                            required
                        />
                        <div v-if="errors.libelle" class="text-red-500 text-sm mt-1">
                            {{ errors.libelle }}
                        </div>
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-1">
                            Description
                        </label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="3"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent"
                            placeholder="Description détaillée du conditionnement..."
                        ></textarea>
                        <div v-if="errors.description" class="text-red-500 text-sm mt-1">
                            {{ errors.description }}
                        </div>
                    </div>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <button
                        type="button"
                        @click="resetForm"
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500"
                    >
                        Annuler
                    </button>
                    <button
                        type="submit"
                        :disabled="loading"
                        class="px-4 py-2 text-sm font-medium text-white bg-green-600 border border-transparent rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 disabled:opacity-50"
                    >
                        {{ loading ? 'Enregistrement...' : (isEditing ? 'Modifier' : 'Ajouter') }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Liste des conditionnements -->
        <div class="bg-white rounded-lg shadow-md">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-800">Liste des conditionnements</h2>
            </div>

            <div v-if="loading" class="p-6 text-center">
                <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-green-600"></div>
                <p class="mt-2 text-gray-600">Chargement...</p>
            </div>

            <div v-else-if="conditionnements.length === 0" class="p-6 text-center text-gray-500">
                <p>Aucun conditionnement enregistré</p>
            </div>

            <div v-else class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Libellé
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Description
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Date création
                            </th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr v-for="conditionnement in conditionnements" :key="conditionnement.id" class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                {{ conditionnement.libelle }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">
                                {{ conditionnement.description || '-' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ formatDate(conditionnement.created_at) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <button
                                    @click="editConditionnement(conditionnement)"
                                    class="text-green-600 hover:text-green-900 mr-3"
                                    title="Modifier"
                                >
                                    ✏️
                                </button>
                                <button
                                    @click="deleteConditionnement(conditionnement.id)"
                                    class="text-red-600 hover:text-red-900"
                                    title="Supprimer"
                                >
                                    🗑️
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import axiosInstance from '@/lib/axios';

interface Conditionnement {
    id: number;
    libelle: string;
    description?: string;
    created_at: string;
    updated_at: string;
}

const conditionnements = ref<Conditionnement[]>([]);
const loading = ref(false);
const isEditing = ref(false);

const form = ref({
    id: null as number | null,
    libelle: '',
    description: ''
});

const errors = ref({
    libelle: '',
    description: ''
});

// Charger les conditionnements
async function loadConditionnements() {
    loading.value = true;
    try {
        const response = await axiosInstance.get('/api/conditionnements');
        const result = response.data;

        if (result.success) {
            conditionnements.value = result.data;
        } else {
            console.error('Erreur API:', result.message);
            alert('Erreur lors du chargement des conditionnements: ' + result.message);
        }
    } catch (error: any) {
        console.error('Erreur lors du chargement des conditionnements:', error);
        const errorMessage = error?.response?.data?.message || error?.message || 'Erreur de connexion lors du chargement des conditionnements';
        alert(errorMessage);
    } finally {
        loading.value = false;
    }
}

// Sauvegarder un conditionnement
async function saveConditionnement() {
    // Validation
    errors.value = { libelle: '', description: '' };

    if (!form.value.libelle.trim()) {
        errors.value.libelle = 'Le libellé est obligatoire';
        return;
    }

    loading.value = true;
    try {
        const url = isEditing.value
            ? `/api/conditionnements/${form.value.id}`
            : '/api/conditionnements';

        const data = {
            libelle: form.value.libelle,
            description: form.value.description,
            actif: true
        };

        const response = isEditing.value
            ? await axiosInstance.put(url, data)
            : await axiosInstance.post(url, data);

        const result = response.data;

        if (result.success) {
            if (isEditing.value) {
                // Mise à jour dans la liste
                const index = conditionnements.value.findIndex(c => c.id === form.value.id);
                if (index !== -1) {
                    conditionnements.value[index] = result.data;
                }
            } else {
                // Ajout à la liste
                conditionnements.value.unshift(result.data);
            }
            resetForm();
            alert(result.message);
        } else {
            if (result.errors) {
                // Gestion des erreurs de validation
                Object.keys(result.errors).forEach(field => {
                    if (errors.value.hasOwnProperty(field)) {
                        errors.value[field] = result.errors[field][0];
                    }
                });
            } else {
                alert('Erreur: ' + result.message);
            }
        }
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        alert('Erreur de connexion lors de la sauvegarde');
    } finally {
        loading.value = false;
    }
}

// Modifier un conditionnement
function editConditionnement(conditionnement: Conditionnement) {
    form.value = {
        id: conditionnement.id,
        libelle: conditionnement.libelle,
        description: conditionnement.description || ''
    };
    isEditing.value = true;
}

// Supprimer un conditionnement
async function deleteConditionnement(id: number) {
    if (!confirm('Êtes-vous sûr de vouloir supprimer ce conditionnement ?')) {
        return;
    }

    loading.value = true;
    try {
        const response = await axiosInstance.delete(`/api/conditionnements/${id}`);
        const result = response.data;

        if (result.success) {
            conditionnements.value = conditionnements.value.filter(c => c.id !== id);
            alert(result.message);
        } else {
            alert('Erreur: ' + result.message);
        }
    } catch (error) {
        console.error('Erreur lors de la suppression:', error);
        alert('Erreur de connexion lors de la suppression');
    } finally {
        loading.value = false;
    }
}

// Réinitialiser le formulaire
function resetForm() {
    form.value = {
        id: null,
        libelle: '',
        description: ''
    };
    isEditing.value = false;
    errors.value = { libelle: '', description: '' };
}

// Formater la date
function formatDate(dateString: string) {
    return new Date(dateString).toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    });
}

onMounted(() => {
    loadConditionnements();
});
</script>

<style scoped>
/* Styles spécifiques si nécessaire */
</style>
