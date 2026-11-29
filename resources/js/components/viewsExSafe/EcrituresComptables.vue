<template>
    <div class="space-y-6">
        <!-- En-tête -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Écritures Comptables</h1>
                <p class="text-gray-600">Gestion et visualisation des écritures comptables</p>
            </div>
            <div class="flex gap-2">
                <Button @click="exportFEC" variant="outline">
                    <Download class="w-4 h-4 mr-2" />
                    Export FEC
                </Button>
                <Button @click="refreshData">
                    <RefreshCw class="w-4 h-4 mr-2" />
                    Actualiser
                </Button>
            </div>
        </div>

        <!-- Filtres -->
        <Card>
            <CardHeader>
                <CardTitle>Filtres</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <Label for="date_debut">Date début</Label>
                        <Input id="date_debut" v-model="filtres.date_debut" type="date" @change="appliquerFiltres" />
                    </div>
                    <div>
                        <Label for="date_fin">Date fin</Label>
                        <Input id="date_fin" v-model="filtres.date_fin" type="date" @change="appliquerFiltres" />
                    </div>
                    <div>
                        <Label for="compte">Compte</Label>
                        <Input id="compte" v-model="filtres.compte" placeholder="Ex: 411, 707..."
                            @input="appliquerFiltres" />
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Onglets -->
        <div class="border-b border-gray-200">
            <nav class="-mb-px flex space-x-8">
                <button v-for="onglet in onglets" :key="onglet.id" @click="ongletActif = onglet.id" :class="[
                    'py-2 px-1 border-b-2 font-medium text-sm',
                    ongletActif === onglet.id
                        ? 'border-blue-500 text-blue-600'
                        : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
                ]">
                    {{ onglet.nom }}
                </button>
            </nav>
        </div>

        <!-- Contenu des onglets -->
        <div v-if="ongletActif === 'grand-livre'" class="space-y-4">
            <GrandLivre :lignes="grandLivreData.lignes" :soldes="grandLivreData.soldes" />
        </div>

        <div v-else-if="ongletActif === 'balance'" class="space-y-4">
            <BalanceComptable :balance="balanceData" />
        </div>

        <div v-else-if="ongletActif === 'factures'" class="space-y-4">
            <EcrituresFactures :factures="factures" />
        </div>

        <div v-else-if="ongletActif === 'parametres'" class="space-y-4">
            <ParametresComptables />
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Download, RefreshCw } from 'lucide-vue-next'
import GrandLivre from './comptabilite/GrandLivre.vue'
import BalanceComptable from './comptabilite/BalanceComptable.vue'
import EcrituresFactures from './comptabilite/EcrituresFactures.vue'
import ParametresComptables from './comptabilite/ParametresComptables.vue'
import { getDownloadUrl } from '@/utils/url';

// État réactif
const ongletActif = ref('grand-livre')
const grandLivreData = ref({ lignes: [], soldes: {} })
const balanceData = ref({ balance: [], total_debit: 0, total_credit: 0, solde_general: 0 })
const factures = ref([])
const loading = ref(false)

const filtres = ref({
    date_debut: '',
    date_fin: '',
    compte: ''
})

const onglets = [
    { id: 'grand-livre', nom: 'Grand Livre' },
    { id: 'balance', nom: 'Balance Comptable' },
    { id: 'factures', nom: 'Écritures par Facture' },
    { id: 'parametres', nom: 'Paramètres Comptables' }
]

// Méthodes
const fetchJson = (url) => fetch(url, {
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
    }
});

const chargerGrandLivre = async () => {
    try {
        loading.value = true
        const params = new URLSearchParams()
        if (filtres.value.date_debut) params.append('date_debut', filtres.value.date_debut)
        if (filtres.value.date_fin) params.append('date_fin', filtres.value.date_fin)
        if (filtres.value.compte) params.append('compte', filtres.value.compte)

        const response = await fetchJson(`/ecritures-comptables/grand-livre?${params}`)
        if (response.ok) {
            const data = await response.json()
            grandLivreData.value = Array.isArray(data) ? { lignes: data, soldes: {} } : data
        }
    } catch (error) {
        console.error('Erreur lors du chargement du grand livre:', error)
    } finally {
        loading.value = false
    }
}

const chargerBalance = async () => {
    try {
        loading.value = true
        const params = new URLSearchParams()
        if (filtres.value.date_debut) params.append('date_debut', filtres.value.date_debut)
        if (filtres.value.date_fin) params.append('date_fin', filtres.value.date_fin)

        const response = await fetchJson(`/ecritures-comptables/balance?${params}`)
        if (response.ok) {
            const data = await response.json()
            balanceData.value = data
        }
    } catch (error) {
        console.error('Erreur lors du chargement de la balance:', error)
    } finally {
        loading.value = false
    }
}

const chargerFactures = async () => {
    try {
        loading.value = true
        const response = await fetchJson('/factures')
        if (response.ok) {
            const data = await response.json()
            factures.value = data
        }
    } catch (error) {
        console.error('Erreur lors du chargement des factures:', error)
    } finally {
        loading.value = false
    }
}

const appliquerFiltres = () => {
    if (ongletActif.value === 'grand-livre') {
        chargerGrandLivre()
    } else if (ongletActif.value === 'balance') {
        chargerBalance()
    }
}

const refreshData = () => {
    if (ongletActif.value === 'grand-livre') {
        chargerGrandLivre()
    } else if (ongletActif.value === 'balance') {
        chargerBalance()
    } else if (ongletActif.value === 'factures') {
        chargerFactures()
    }
}

const exportFEC = async () => {
    try {
        const response = await fetchJson('/ecritures-comptables/export-fec')
        if (response.ok) {
            const data = await response.json()

            // Créer le fichier CSV
            const csvContent = [
                'JournalCode,JournalLib,EcritureNum,EcritureDate,CompteNum,CompteLib,Debit,Credit'
            ]

            data.fec_data.forEach(ligne => {
                csvContent.push(
                    `${ligne.JournalCode},${ligne.JournalLib},${ligne.EcritureNum},${ligne.EcritureDate},${ligne.CompteNum},${ligne.CompteLib},${ligne.Debit},${ligne.Credit}`
                )
            })

            // Télécharger le fichier
            const blob = new Blob([csvContent.join('\n')], { type: 'text/csv' })
            const url = window.URL.createObjectURL(blob)
            const a = document.createElement('a')
            a.href = url
            a.download = `FEC_${new Date().toISOString().split('T')[0]}.csv`
            a.click()
            window.URL.revokeObjectURL(url)
        }
    } catch (error) {
        console.error('Erreur lors de l\'export FEC:', error)
    }
}

// Surveillance des changements d'onglet
const ongletActifChange = computed(() => ongletActif.value)

watch(ongletActifChange, (nouvelOnglet) => {
    if (nouvelOnglet === 'grand-livre') {
        chargerGrandLivre()
    } else if (nouvelOnglet === 'balance') {
        chargerBalance()
    } else if (nouvelOnglet === 'factures') {
        chargerFactures()
    }
})

// Initialisation
onMounted(() => {
    chargerGrandLivre()
})
</script>