<template>
    <div class="space-y-4">
        <!-- En-tête -->
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold">Écritures par Facture</h2>
            <div class="text-sm text-gray-500">
                {{ factures.length }} factures
            </div>
        </div>

        <!-- Liste des factures avec leurs écritures -->
        <div class="space-y-6">
            <div v-for="facture in factures" :key="facture.id" class="bg-white rounded-lg border">
                <!-- En-tête de la facture -->
                <div class="px-6 py-4 border-b bg-gray-50">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">
                                Facture {{ facture.code_facture }}
                            </h3>
                            <p class="text-sm text-gray-500">
                                {{ facture.acheteur }} - {{ formatDate(facture.created_at) }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="text-right">
                                <div class="text-sm font-medium text-gray-900">
                                    {{ formatMontant(facture.total_ttc) }}
                                </div>
                                <div class="text-xs text-gray-500">Total TTC</div>
                            </div>
                            <Button @click="chargerEcritures(facture.id)" variant="outline" size="sm">
                                <Eye class="w-4 h-4 mr-2" />
                                Voir écritures
                            </Button>
                        </div>
                    </div>
                </div>

                <!-- Écritures de la facture -->
                <div v-if="facture.ecritures" class="p-6">
                    <div class="space-y-4">
                        <div v-for="ecriture in facture.ecritures" :key="ecriture.ecriture.id"
                            class="border rounded-lg">
                            <!-- En-tête de l'écriture -->
                            <div class="px-4 py-3 bg-blue-50 border-b">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h4 class="font-medium text-blue-900">
                                            {{ ecriture.ecriture.numero }}
                                        </h4>
                                        <p class="text-sm text-blue-700">
                                            {{ ecriture.ecriture.libelle }}
                                        </p>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-sm font-medium text-blue-900">
                                            {{ formatMontant(ecriture.ecriture.montant) }}
                                        </div>
                                        <div class="text-xs text-blue-600">
                                            {{ formatDate(ecriture.ecriture.date_ecriture) }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Lignes de l'écriture -->
                            <div class="p-4">
                                <table class="min-w-full">
                                    <thead>
                                        <tr class="border-b">
                                            <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">
                                                Compte</th>
                                            <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">
                                                Libellé</th>
                                            <th class="text-right py-2 text-xs font-medium text-gray-500 uppercase">
                                                Débit</th>
                                            <th class="text-right py-2 text-xs font-medium text-gray-500 uppercase">
                                                Crédit</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="ligne in ecriture.lignes" :key="ligne.id"
                                            class="border-b border-gray-100">
                                            <td class="py-2 text-sm font-medium text-blue-600">
                                                {{ ligne.compte }}
                                            </td>
                                            <td class="py-2 text-sm text-gray-900">
                                                {{ ligne.libelle }}
                                            </td>
                                            <td class="py-2 text-sm text-right">
                                                <span v-if="ligne.debit > 0" class="text-green-600 font-medium">
                                                    {{ formatMontant(ligne.debit) }}
                                                </span>
                                                <span v-else class="text-gray-400">-</span>
                                            </td>
                                            <td class="py-2 text-sm text-right">
                                                <span v-if="ligne.credit > 0" class="text-red-600 font-medium">
                                                    {{ formatMontant(ligne.credit) }}
                                                </span>
                                                <span v-else class="text-gray-400">-</span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="mt-4 flex justify-end gap-2">
                        <Button @click="regenererEcritures(facture.id)" variant="outline" size="sm">
                            <RefreshCw class="w-4 h-4 mr-2" />
                            Régénérer
                        </Button>
                    </div>
                </div>

                <!-- État de chargement -->
                <div v-else-if="facture.chargement" class="p-6 text-center">
                    <div class="text-gray-500">Chargement des écritures...</div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue'
import { Button } from '@/components/ui/button'
import { Eye, RefreshCw } from 'lucide-vue-next'

const props = defineProps({
    factures: {
        type: Array,
        default: () => []
    }
})

// Méthodes
const formatDate = (date) => {
    return new Date(date).toLocaleDateString('fr-FR')
}

const formatMontant = (montant) => {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XAF',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(montant)
}

const chargerEcritures = async (factureId) => {
    try {
        const facture = props.factures.find(f => f.id === factureId)
        if (!facture) return

        // Marquer comme en cours de chargement
        facture.chargement = true

        const response = await fetch(`/ecritures-comptables/facture/${factureId}`)
        if (response.ok) {
            const data = await response.json()
            facture.ecritures = data.ecritures
        }
    } catch (error) {
        console.error('Erreur lors du chargement des écritures:', error)
    } finally {
        const facture = props.factures.find(f => f.id === factureId)
        if (facture) {
            facture.chargement = false
        }
    }
}

const regenererEcritures = async (factureId) => {
    try {
        const response = await fetch(`/ecritures-comptables/facture/${factureId}/regenerer`, {
            method: 'POST'
        })

        if (response.ok) {
            // Recharger les écritures après régénération
            await chargerEcritures(factureId)
        }
    } catch (error) {
        console.error('Erreur lors de la régénération des écritures:', error)
    }
}
</script>