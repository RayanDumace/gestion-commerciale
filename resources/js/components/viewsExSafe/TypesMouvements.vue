<template>
    <div class="max-w-7xl mx-auto p-6 bg-gray-50 min-h-screen">
        <h1 class="text-3xl font-bold text-blue-700 mb-6">🔄 Types de Mouvements</h1>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                <div class="text-2xl font-bold text-blue-600">{{ stats.total_types }}</div>
                <div class="text-sm text-blue-700">Total types</div>
            </div>
            <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                <div class="text-2xl font-bold text-green-600">{{ stats.types_actifs }}</div>
                <div class="text-sm text-green-700">Types actifs</div>
            </div>
            <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
                <div class="text-2xl font-bold text-purple-600">{{ stats.mouvements_jour }}</div>
                <div class="text-sm text-purple-700">Mouvements aujourd'hui</div>
            </div>
            <div class="bg-orange-50 p-4 rounded-lg border border-orange-200">
                <div class="text-2xl font-bold text-orange-600">{{ stats.montant_total }}</div>
                <div class="text-sm text-orange-700">Montant total</div>
            </div>
        </div>

        <!-- Interface principale -->
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-lg font-semibold text-blue-700">🔄 Configuration des Types de Mouvements</h3>
                <button @click="ouvrirModalType()"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded transition">
                    ➕ Ajouter type
                </button>
            </div>

            <!-- Tableau des types -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Catégorie</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Description</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Validation</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Limite</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr v-for="type in types" :key="type.id" class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div
                                            class="h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center">
                                            <span class="text-blue-600 font-semibold">{{ type.icone }}</span>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">{{ type.nom }}</div>
                                        <div class="text-sm text-gray-500">{{ type.code }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getCategorieClass(type.categorie)"
                                    class="px-2 py-1 text-xs font-medium rounded-full">
                                    {{ type.categorie }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ type.description }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getValidationClass(type.validation)"
                                    class="px-2 py-1 text-xs font-medium rounded-full">
                                    {{ type.validation }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ type.limite }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getStatutClass(type.statut)"
                                    class="px-2 py-1 text-xs font-medium rounded-full">
                                    {{ type.statut }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button @click="editerType(type)"
                                    class="text-blue-600 hover:text-blue-900 mr-3">✏️</button>
                                <button @click="voirDetails(type)"
                                    class="text-green-600 hover:text-green-900 mr-3">👁️</button>
                                <button @click="toggleStatut(type)"
                                    class="text-orange-600 hover:text-orange-900">🔄</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal pour ajouter/éditer type -->
        <div v-if="modalTypeOuvert" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg p-6 w-full max-w-md">
                <h3 class="text-lg font-semibold mb-4">{{ modeEdition ? 'Modifier' : 'Ajouter' }} un type de mouvement
                </h3>

                <form @submit.prevent="sauvegarderType" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nom du type</label>
                        <input type="text" v-model="formType.nom" class="input" required />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Code</label>
                        <input type="text" v-model="formType.code" class="input" required />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea v-model="formType.description" class="input" rows="2"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Catégorie</label>
                        <select v-model="formType.categorie" class="input" required>
                            <option value="">Sélectionner une catégorie</option>
                            <option value="entree">Entrée</option>
                            <option value="sortie">Sortie</option>
                            <option value="transfert">Transfert</option>
                            <option value="regularisation">Régularisation</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Validation requise</label>
                        <select v-model="formType.validation" class="input" required>
                            <option value="">Sélectionner le niveau</option>
                            <option value="aucune">Aucune</option>
                            <option value="superviseur">Superviseur</option>
                            <option value="ordonnateur">Ordonnateur</option>
                            <option value="directeur">Directeur</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Limite de montant</label>
                        <input type="number" v-model="formType.limite" class="input" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Icône</label>
                        <input type="text" v-model="formType.icone" class="input" placeholder="🔄" />
                    </div>

                    <div class="flex justify-end space-x-3">
                        <button type="button" @click="fermerModalType"
                            class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded transition">
                            Annuler
                        </button>
                        <button type="submit"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded transition">
                            {{ modeEdition ? 'Modifier' : 'Ajouter' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import axiosInstance from '@/lib/axios'

// État réactif
const modalTypeOuvert = ref(false)
const modeEdition = ref(false)

// Données
const types = ref([])

// Statistiques
const stats = reactive({
    total_types: 0,
    types_actifs: 0,
    mouvements_jour: 0,
    montant_total: '0 FCFA'
})

// Formulaires
const formType = reactive({
    nom: '',
    code: '',
    description: '',
    categorie: '',
    validation: '',
    limite: 0,
    icone: '🔄'
})

// Méthodes
const getCategorieClass = (categorie: string) => {
    switch (categorie) {
        case 'entree':
            return 'bg-green-100 text-green-800'
        case 'sortie':
            return 'bg-red-100 text-red-800'
        case 'transfert':
            return 'bg-blue-100 text-blue-800'
        case 'regularisation':
            return 'bg-purple-100 text-purple-800'
        default:
            return 'bg-gray-100 text-gray-800'
    }
}

const getValidationClass = (validation: string) => {
    switch (validation) {
        case 'aucune':
            return 'bg-gray-100 text-gray-800'
        case 'superviseur':
            return 'bg-yellow-100 text-yellow-800'
        case 'ordonnateur':
            return 'bg-orange-100 text-orange-800'
        case 'directeur':
            return 'bg-red-100 text-red-800'
        default:
            return 'bg-gray-100 text-gray-800'
    }
}

const getStatutClass = (statut: string) => {
    switch (statut) {
        case 'actif':
            return 'bg-green-100 text-green-800'
        case 'inactif':
            return 'bg-red-100 text-red-800'
        default:
            return 'bg-gray-100 text-gray-800'
    }
}

const ouvrirModalType = (type = null) => {
    if (type) {
        Object.assign(formType, type)
        modeEdition.value = true
    } else {
        Object.assign(formType, {
            nom: '',
            code: '',
            description: '',
            categorie: '',
            validation: '',
            limite: 0,
            icone: '🔄'
        })
        modeEdition.value = false
    }
    modalTypeOuvert.value = true
}

const fermerModalType = () => {
    modalTypeOuvert.value = false
    modeEdition.value = false
}

const sauvegarderType = async () => {
    try {
        if (modeEdition.value) {
            await axiosInstance.put(`/types-mouvements/${formType.id}`, formType)
        } else {
            await axiosInstance.post('/types-mouvements', formType)
        }
        fermerModalType()
        await chargerDonnees()
        alert(modeEdition.value ? 'Type modifié avec succès!' : 'Type ajouté avec succès!')
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error)
        alert('Erreur lors de la sauvegarde')
    }
}

const editerType = (type: any) => {
    ouvrirModalType(type)
}

const voirDetails = (type: any) => {
    console.log('Voir détails:', type)
}

const toggleStatut = async (type: any) => {
    try {
        await axiosInstance.put(`/types-mouvements/${type.id}/toggle-statut`)
        await chargerDonnees()
        alert('Statut modifié avec succès!')
    } catch (error) {
        console.error('Erreur lors de la modification:', error)
        alert('Erreur lors de la modification')
    }
}

const chargerDonnees = async () => {
    try {
        // Charger les types de mouvements
        const typesRes = await axiosInstance.get('/types-mouvements')
        types.value = typesRes.data

        // Charger les statistiques
        const statsRes = await axiosInstance.get('/types-mouvements/statistiques')
        Object.assign(stats, statsRes.data)

    } catch (error) {
        console.error('Erreur lors du chargement des données:', error)
    }
}

// Chargement initial
onMounted(async () => {
    await chargerDonnees()
})
</script>

<style module>
.input {
    @apply w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500;
}
</style>