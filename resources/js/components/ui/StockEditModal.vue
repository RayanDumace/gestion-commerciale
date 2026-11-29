<template>
    <div v-if="show" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-2/3 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900">Modifier les seuils de stock</h3>
                    <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="saveStock" class="space-y-4">
                    <div v-if="stock" class="space-y-4">
                        <!-- Informations de l'article -->
                        <div class="bg-gray-50 rounded-lg p-4">
                            <h4 class="text-sm font-medium text-gray-900 mb-2">Article</h4>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-gray-700">Nom</label>
                                    <p class="text-sm text-gray-900">{{ stock.article?.nom }}</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700">Code</label>
                                    <p class="text-sm text-gray-900">{{ stock.article?.code }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Informations de l'entrepôt -->
                        <div class="bg-gray-50 rounded-lg p-4">
                            <h4 class="text-sm font-medium text-gray-900 mb-2">Entrepôt</h4>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-gray-700">Nom</label>
                                    <p class="text-sm text-gray-900">{{ stock.entrepot?.libelle }}</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700">Ville</label>
                                    <p class="text-sm text-gray-900">{{ stock.entrepot?.ville }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Stock actuel (lecture seule) -->
                        <div class="bg-blue-50 rounded-lg p-4">
                            <h4 class="text-sm font-medium text-blue-900 mb-2">Stock Actuel</h4>
                            <p class="text-2xl font-bold text-blue-600">{{ formatNumber(stock.stock_actuel) }} {{ stock.article?.unite }}</p>
                        </div>

                        <!-- Seuils modifiables -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label for="stock_min" class="block text-sm font-medium text-gray-700 mb-1">
                                    Stock Minimum
                                </label>
                                <input
                                    id="stock_min"
                                    v-model="formData.stock_min"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500"
                                />
                            </div>

                            <div>
                                <label for="stock_max" class="block text-sm font-medium text-gray-700 mb-1">
                                    Stock Maximum
                                </label>
                                <input
                                    id="stock_max"
                                    v-model="formData.stock_max"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500"
                                />
                            </div>

                            <div>
                                <label for="seuil_alerte" class="block text-sm font-medium text-gray-700 mb-1">
                                    Seuil d'Alerte
                                </label>
                                <input
                                    id="seuil_alerte"
                                    v-model="formData.seuil_alerte"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500"
                                />
                            </div>
                        </div>

                        <!-- Aide contextuelle -->
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-yellow-800">Conseils</h3>
                                    <div class="mt-2 text-sm text-yellow-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li>Le <strong>stock minimum</strong> déclenche une alerte quand le stock descend en dessous</li>
                                            <li>Le <strong>seuil d'alerte</strong> doit être supérieur au stock minimum</li>
                                            <li>Le <strong>stock maximum</strong> aide à éviter la sur-stockage</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                        <button
                            type="button"
                            @click="$emit('close')"
                            class="px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500"
                        >
                            Annuler
                        </button>
                        <button
                            type="submit"
                            :disabled="saving"
                            class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 disabled:opacity-50"
                        >
                            <span v-if="saving" class="flex items-center">
                                <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Sauvegarde...
                            </span>
                            <span v-else>Sauvegarder</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { trimDecimalZeros } from '@/lib/numberDisplay';
import { ref, reactive, watch } from 'vue'
import axiosInstance from '@/lib/axios'

interface Props {
    show: boolean
    stock: any
}

interface Emits {
    (e: 'close'): void
    (e: 'saved', stock: any): void
}

const props = defineProps<Props>()
const emit = defineEmits<Emits>()

const saving = ref(false)
const formData = reactive({
    stock_min: '',
    stock_max: '',
    seuil_alerte: ''
})

// Initialiser le formulaire quand le stock change
watch(() => props.stock, (newStock) => {
    if (newStock) {
        formData.stock_min = newStock.stock_min || ''
        formData.stock_max = newStock.stock_max || ''
        formData.seuil_alerte = newStock.seuil_alerte || ''
    }
}, { immediate: true })

const formatNumber = (value: any) => {
    if (value === null || value === undefined) return '0'
    return trimDecimalZeros(parseFloat(value).toFixed(2))
}

const saveStock = async () => {
    if (!props.stock) return

    saving.value = true
    try {
        const response = await axiosInstance.put(`/api/stocks-par-entrepot/${props.stock.id}`, {
            stock_min: formData.stock_min ? parseFloat(formData.stock_min) : null,
            stock_max: formData.stock_max ? parseFloat(formData.stock_max) : null,
            seuil_alerte: formData.seuil_alerte ? parseFloat(formData.seuil_alerte) : null
        })

        emit('saved', response.data.stock)
        emit('close')
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error)
        // Ici vous pourriez ajouter une notification d'erreur
    } finally {
        saving.value = false
    }
}
</script>

<style scoped>
.animate-spin {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}
</style>
