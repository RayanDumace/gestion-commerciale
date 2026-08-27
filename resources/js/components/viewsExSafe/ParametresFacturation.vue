<template>
    <div class="min-h-screen bg-gray-50 py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- En-tête -->
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-900">Paramètres Facturation</h1>
                <p class="mt-2 text-gray-600">Configurez le mode de facturation (HT ou TTC)</p>
            </div>

            <!-- Formulaire de configuration -->
            <div class="bg-white rounded-lg shadow-lg p-8">
                <div v-if="loading" class="text-center py-8">
                    <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                    <p class="mt-2 text-gray-600">Chargement...</p>
                </div>

                <div v-else class="space-y-6">
                    <!-- Explication -->
                    <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-blue-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                        clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-blue-700">
                                    <strong>Mode HT :</strong> Les prix saisis sont considérés comme Hors Taxes. La TVA et le précompte sont calculés et ajoutés au prix HT.
                                    <br />
                                    <strong>Mode TTC :</strong> Les prix saisis sont considérés comme Toutes Taxes Comprises. Le système calcule automatiquement le HT, la TVA et le précompte à partir du prix TTC.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Sélection du mode -->
                    <div class="border-t pt-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">Mode de facturation</h2>
                        <div class="space-y-4">
                            <label
                                class="flex items-center p-4 border-2 rounded-lg cursor-pointer transition-all"
                                :class="!parametre.facturation_ttc 
                                    ? 'border-blue-500 bg-blue-50' 
                                    : 'border-gray-200 hover:border-gray-300'">
                                <input type="radio" v-model="parametre.facturation_ttc" :value="false"
                                    class="h-4 w-4 text-blue-600 focus:ring-blue-500" />
                                <div class="ml-3 flex-1">
                                    <div class="font-medium text-gray-900">Facturation HT (Hors Taxes)</div>
                                    <div class="text-sm text-gray-500">
                                        Les prix saisis sont en HT. La TVA et le précompte sont calculés et ajoutés.
                                    </div>
                                </div>
                            </label>

                            <label
                                class="flex items-center p-4 border-2 rounded-lg cursor-pointer transition-all"
                                :class="parametre.facturation_ttc 
                                    ? 'border-blue-500 bg-blue-50' 
                                    : 'border-gray-200 hover:border-gray-300'">
                                <input type="radio" v-model="parametre.facturation_ttc" :value="true"
                                    class="h-4 w-4 text-blue-600 focus:ring-blue-500" />
                                <div class="ml-3 flex-1">
                                    <div class="font-medium text-gray-900">Facturation TTC (Toutes Taxes Comprises)</div>
                                    <div class="text-sm text-gray-500">
                                        Les prix saisis sont en TTC. Le système calcule automatiquement le HT, la TVA et le précompte.
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Message de succès/erreur -->
                    <div v-if="message" :class="[
                        'p-4 rounded-lg',
                        messageType === 'success' ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-red-50 text-red-800 border border-red-200'
                    ]">
                        {{ message }}
                    </div>

                    <!-- Bouton de sauvegarde -->
                    <div class="flex justify-end pt-6 border-t">
                        <button @click="sauvegarderParametres" :disabled="saving"
                            class="bg-blue-600 hover:bg-blue-700 disabled:bg-gray-400 text-white px-6 py-3 rounded-lg shadow-lg transition-all duration-200 font-medium flex items-center gap-2">
                            <svg v-if="saving" class="animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none"
                                viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                            <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7"></path>
                            </svg>
                            {{ saving ? 'Sauvegarde...' : 'Sauvegarder' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axiosInstance from '@/lib/axios'

const parametre = ref({
    facturation_ttc: false
})

const loading = ref(true)
const saving = ref(false)
const message = ref('')
const messageType = ref('')

const chargerParametres = async () => {
    try {
        loading.value = true
        const response = await axiosInstance.get('/api/parametres-facturation')
        
        if (response.data.success) {
            parametre.value = response.data.data
        }
    } catch (error) {
        console.error('Erreur lors du chargement des paramètres:', error)
        message.value = 'Erreur lors du chargement des paramètres'
        messageType.value = 'error'
    } finally {
        loading.value = false
    }
}

const sauvegarderParametres = async () => {
    try {
        saving.value = true
        message.value = ''
        
        const response = await axiosInstance.put('/api/parametres-facturation', {
            facturation_ttc: parametre.value.facturation_ttc
        })
        
        if (response.data.success) {
            message.value = 'Paramètres sauvegardés avec succès'
            messageType.value = 'success'
            
            // Masquer le message après 3 secondes
            setTimeout(() => {
                message.value = ''
            }, 3000)
        }
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error)
        message.value = error.response?.data?.message || 'Erreur lors de la sauvegarde des paramètres'
        messageType.value = 'error'
    } finally {
        saving.value = false
    }
}

onMounted(() => {
    chargerParametres()
})
</script>
