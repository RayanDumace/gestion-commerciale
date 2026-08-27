<template>
    <div class="space-y-4">
        <!-- En-tête -->
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold">Grand Livre Comptable</h2>
            <div class="text-sm text-gray-500">
                {{ lignes.length }} écritures trouvées
            </div>
        </div>

        <!-- Tableau du grand livre -->
        <div class="bg-white rounded-lg border overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Date
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                N° Écriture
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Compte
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Libellé
                            </th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Débit
                            </th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Crédit
                            </th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Solde
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <template v-for="(ligne, index) in lignes" :key="index">
                            <tr :class="index % 2 === 0 ? 'bg-white' : 'bg-gray-50'">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ formatDate(ligne.date_ecriture) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ ligne.numero_ecriture }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-blue-600">
                                    {{ ligne.compte }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    <div>
                                        <div class="font-medium">{{ ligne.libelle_ecriture }}</div>
                                        <div class="text-gray-500 text-xs">{{ ligne.libelle_ligne }}</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                    <span v-if="ligne.debit > 0" class="text-green-600 font-medium">
                                        {{ formatMontant(ligne.debit) }}
                                    </span>
                                    <span v-else class="text-gray-400">-</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                    <span v-if="ligne.credit > 0" class="text-red-600 font-medium">
                                        {{ formatMontant(ligne.credit) }}
                                    </span>
                                    <span v-else class="text-gray-400">-</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                    <span :class="getSoldeClass(ligne.compte)" class="font-medium">
                                        {{ formatMontant(getSoldeCompte(ligne.compte)) }}
                                    </span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Résumé des soldes -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <Card>
                <CardHeader>
                    <CardTitle class="text-sm">Total Débit</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-green-600">
                        {{ formatMontant(totalDebit) }}
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-sm">Total Crédit</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-red-600">
                        {{ formatMontant(totalCredit) }}
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-sm">Solde Général</CardTitle>
                </CardHeader>
                <CardContent>
                    <div :class="soldeGeneral >= 0 ? 'text-green-600' : 'text-red-600'" class="text-2xl font-bold">
                        {{ formatMontant(soldeGeneral) }}
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'

const props = defineProps({
    lignes: {
        type: Array,
        default: () => []
    },
    soldes: {
        type: Object,
        default: () => ({})
    }
})

// Calculs
const totalDebit = computed(() => {
    return props.lignes.reduce((total, ligne) => total + (ligne.debit || 0), 0)
})

const totalCredit = computed(() => {
    return props.lignes.reduce((total, ligne) => total + (ligne.credit || 0), 0)
})

const soldeGeneral = computed(() => {
    return totalDebit.value - totalCredit.value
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

const getSoldeCompte = (compte) => {
    return props.soldes[compte] || 0
}

const getSoldeClass = (compte) => {
    const solde = getSoldeCompte(compte)
    if (solde > 0) return 'text-green-600'
    if (solde < 0) return 'text-red-600'
    return 'text-gray-500'
}
</script>