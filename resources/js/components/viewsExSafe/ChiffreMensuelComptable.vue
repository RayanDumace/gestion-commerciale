<template>
    <div class="space-y-6">
        <!-- En-tête avec filtres -->
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-bold">Chiffre Mensuel Comptable</h2>
            <div class="flex items-center gap-4">
                <!-- Filtre mois/année -->
                <div class="flex items-center gap-2">
                    <label class="text-sm font-medium">Période :</label>
                    <select v-model="filtres.mois" class="border rounded px-3 py-1 text-sm">
                        <option value="1">Janvier</option>
                        <option value="2">Février</option>
                        <option value="3">Mars</option>
                        <option value="4">Avril</option>
                        <option value="5">Mai</option>
                        <option value="6">Juin</option>
                        <option value="7">Juillet</option>
                        <option value="8">Août</option>
                        <option value="9">Septembre</option>
                        <option value="10">Octobre</option>
                        <option value="11">Novembre</option>
                        <option value="12">Décembre</option>
                    </select>
                    <select v-model="filtres.annee" class="border rounded px-3 py-1 text-sm">
                        <option v-for="annee in anneesDisponibles" :key="annee" :value="annee">{{ annee }}</option>
                    </select>
                </div>

                <!-- Filtre agence -->
                <div class="flex items-center gap-2">
                    <label class="text-sm font-medium">Agence :</label>
                    <select v-model="filtres.agence_id" class="border rounded px-3 py-1 text-sm">
                        <option value="">Toutes les agences</option>
                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                            {{ agence.libelle }}
                        </option>
                    </select>
                </div>

                <Button @click="chargerDonnees" :disabled="chargement">
                    <RefreshCw v-if="chargement" class="w-4 h-4 mr-2 animate-spin" />
                    <RefreshCw v-else class="w-4 h-4 mr-2" />
                    Actualiser
                </Button>
            </div>
        </div>

        <!-- Indicateurs clés -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
            <Card>
                <CardHeader>
                    <CardTitle class="text-sm">Chiffre d'Affaires HT</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-blue-600">
                        {{ formatMontant(indicateurs.ca_ht) }}
                    </div>
                    <div class="text-sm text-gray-500 mt-1">
                        <span :class="indicateurs.evolution_ca >= 0 ? 'text-green-600' : 'text-red-600'">
                            {{ indicateurs.evolution_ca >= 0 ? '+' : '' }}{{ indicateurs.evolution_ca }}% vs mois
                            précédent
                        </span>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-sm">TVA Collectée</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-green-600">
                        {{ formatMontant(indicateurs.tva_collectee) }}
                    </div>
                    <div class="text-sm text-gray-500 mt-1">
                        {{ indicateurs.nombre_factures }} factures
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-sm">Précompte</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-cyan-700">
                        {{ formatMontant(indicateurs.precompte) }}
                    </div>
                    <div class="text-sm text-gray-500 mt-1">
                        Sur {{ indicateurs.nombre_factures }} factures
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-sm">Chiffre d'Affaires TTC</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-purple-600">
                        {{ formatMontant(indicateurs.ca_ttc) }}
                    </div>
                    <div class="text-sm text-gray-500 mt-1">
                        Moyenne: {{ formatMontant(indicateurs.moyenne_par_facture) }}
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-sm">Équilibre Comptable</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold" :class="indicateurs.equilibre ? 'text-green-600' : 'text-red-600'">
                        {{ indicateurs.equilibre ? '✓ Équilibré' : '✗ Déséquilibré' }}
                    </div>
                    <div class="text-sm text-gray-500 mt-1">
                        Différence: {{ formatMontant(indicateurs.difference_equilibre) }}
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-sm">Avoirs Validés</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-rose-600">
                        {{ formatMontant(indicateurs.montant_avoirs) }}
                    </div>
                    <div class="text-sm text-gray-500 mt-1">
                        {{ indicateurs.nombre_avoirs }} avoirs
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-sm">Montant Payé</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-emerald-600">
                        {{ formatMontant(indicateurs.montant_paye) }}
                    </div>
                    <div class="text-sm text-gray-500 mt-1">
                        Factures soldées: {{ indicateurs.factures_soldees }}
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-sm">Reste à Payer</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-amber-600">
                        {{ formatMontant(indicateurs.reste_a_payer) }}
                    </div>
                    <div class="text-sm text-gray-500 mt-1">
                        Non soldées: {{ indicateurs.factures_non_soldees }}
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Graphique d'évolution -->
        <Card>
            <CardHeader>
                <CardTitle>Évolution du Chiffre d'Affaires (12 derniers mois)</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="h-64">
                    <canvas ref="graphiqueEvolution"></canvas>
                </div>
            </CardContent>
        </Card>

        <!-- Répartition par type de compte -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <Card>
                <CardHeader>
                    <CardTitle>Répartition par Type de Compte</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="space-y-4">
                        <div v-for="(total, type) in repartitionParType" :key="type"
                            class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="w-3 h-3 rounded-full" :class="getCouleurType(type)"></div>
                                <span class="text-sm font-medium">{{ formatTypeCompte(type) }}</span>
                            </div>
                            <div class="text-right">
                                <div class="font-semibold">{{ formatMontant(total) }}</div>
                                <div class="text-xs text-gray-500">
                                    {{ totalRepartition > 0 ? ((total / totalRepartition) * 100).toFixed(1) : '0.0' }}%
                                </div>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Top Comptes Clients</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="space-y-3">
                        <div v-for="(client, index) in topClients" :key="client.compte"
                            class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div
                                    class="w-6 h-6 rounded-full bg-blue-100 text-blue-600 text-xs font-bold flex items-center justify-center">
                                    {{ index + 1 }}
                                </div>
                                <div>
                                    <div class="text-sm font-medium">{{ client.libelle }}</div>
                                    <div class="text-xs text-gray-500">{{ client.compte }}</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="font-semibold">{{ formatMontant(client.solde) }}</div>
                                <div class="text-xs text-gray-500">{{ client.nombre_factures }} factures</div>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Tableau détaillé des écritures du mois -->
        <Card>
            <CardHeader>
                <CardTitle>Écritures Comptables du Mois</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Date
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    N° Écriture
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Compte
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Libellé
                                </th>
                                <th
                                    class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Débit
                                </th>
                                <th
                                    class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Crédit
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <template v-for="(ecriture, index) in ecrituresMois" :key="index">
                                <tr :class="index % 2 === 0 ? 'bg-white' : 'bg-gray-50'">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ formatDate(ecriture.date_ecriture) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ ecriture.numero_ecriture }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-blue-600">
                                        {{ ecriture.compte }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        <div>
                                            <div class="font-medium">{{ ecriture.libelle_ecriture }}</div>
                                            <div class="text-gray-500 text-xs">{{ ecriture.libelle_ligne }}</div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                        <span v-if="ecriture.debit > 0" class="text-green-600 font-medium">
                                            {{ formatMontant(ecriture.debit) }}
                                        </span>
                                        <span v-else class="text-gray-400">-</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                        <span v-if="ecriture.credit > 0" class="text-red-600 font-medium">
                                            {{ formatMontant(ecriture.credit) }}
                                        </span>
                                        <span v-else class="text-gray-400">-</span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { RefreshCw } from 'lucide-vue-next'
import axiosInstance from '@/lib/axios'

// Réactivité
const chargement = ref(false)
const agences = ref([])
const ecrituresMois = ref([])
const evolutionMensuelle = ref([])

// Filtres
const filtres = ref({
    mois: new Date().getMonth() + 1,
    annee: new Date().getFullYear(),
    agence_id: ''
})

// Indicateurs
const indicateurs = ref({
    ca_ht: 0,
    ca_ttc: 0,
    tva_collectee: 0,
    precompte: 0,
    montant_avoirs: 0,
    montant_paye: 0,
    reste_a_payer: 0,
    nombre_factures: 0,
    nombre_avoirs: 0,
    factures_soldees: 0,
    factures_non_soldees: 0,
    moyenne_par_facture: 0,
    evolution_ca: 0,
    equilibre: true,
    difference_equilibre: 0
})

// Répartition par type
const repartitionParType = ref({
    factures_ttc: 0,
    avoirs_valides: 0,
    montant_paye: 0,
    reste_a_payer: 0
})

// Top clients
const topClients = ref([])

// Années disponibles
const anneesDisponibles = computed(() => {
    const annees = []
    const anneeActuelle = new Date().getFullYear()
    for (let i = anneeActuelle - 2; i <= anneeActuelle; i++) {
        annees.push(i)
    }
    return annees
})

// Total répartition
const totalRepartition = computed(() => {
    return Object.values(repartitionParType.value).reduce((sum, val) => sum + val, 0)
})

// Méthodes
const chargerDonnees = async () => {
    chargement.value = true
    try {
        const params = {
            mois: filtres.value.mois,
            annee: filtres.value.annee,
            agence_id: filtres.value.agence_id || null
        }

        const [indicateursRes, repartitionRes, topClientsRes, ecrituresRes, evolutionRes] = await Promise.all([
            axiosInstance.get('/chiffre-mensuel-comptable/indicateurs', { params }),
            axiosInstance.get('/chiffre-mensuel-comptable/repartition', { params }),
            axiosInstance.get('/chiffre-mensuel-comptable/top-clients', { params }),
            axiosInstance.get('/chiffre-mensuel-comptable/ecritures', { params }),
            axiosInstance.get('/chiffre-mensuel-comptable/evolution', { params })
        ])

        indicateurs.value = indicateursRes.data
        repartitionParType.value = repartitionRes.data
        topClients.value = topClientsRes.data
        ecrituresMois.value = ecrituresRes.data
        evolutionMensuelle.value = evolutionRes.data

        // Mettre à jour le graphique
        if (evolutionMensuelle.value.length > 0) {
            creerGraphique()
        }

    } catch (error) {
        console.error('Erreur lors du chargement des données:', error)
    } finally {
        chargement.value = false
    }
}

const chargerAgences = async () => {
    try {
        const response = await axiosInstance.get('/agences')
        agences.value = response.data
    } catch (error) {
        console.error('Erreur lors du chargement des agences:', error)
    }
}

const formatMontant = (montant) => {
    if (montant === null || montant === undefined || isNaN(montant)) {
        return '0 FCFA'
    }

    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XAF',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(montant)
}

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('fr-FR')
}

const getCouleurType = (type) => {
    const couleurs = {
        actif: 'bg-blue-500',
        passif: 'bg-red-500',
        charge: 'bg-orange-500',
        produit: 'bg-green-500',
        factures_ttc: 'bg-purple-500',
        avoirs_valides: 'bg-rose-500',
        montant_paye: 'bg-emerald-500',
        reste_a_payer: 'bg-amber-500'
    }
    return couleurs[type] || 'bg-gray-500'
}

const formatTypeCompte = (type) => {
    const libelles = {
        factures_ttc: 'Factures TTC',
        avoirs_valides: 'Avoirs validés',
        montant_paye: 'Montant payé',
        reste_a_payer: 'Reste à payer',
        actif: 'Actif',
        passif: 'Passif',
        charge: 'Charge',
        produit: 'Produit'
    }
    return libelles[type] || type
}

const creerGraphique = () => {
    // Ici on pourrait utiliser Chart.js ou une autre librairie
    // Pour l'instant, on affiche juste les données
    console.log('Données d\'évolution:', evolutionMensuelle.value)
}

// Lifecycle
onMounted(() => {
    chargerAgences()
    chargerDonnees()
})
</script>
