<template>
    <div class="p-6 space-y-8 bg-white shadow-xl rounded-2xl border border-gray-200">
        <h2 class="text-2xl font-bold text-blue-700 flex items-center gap-2">
            <Upload class="w-6 h-6 text-blue-500" />
            Import du Plan Comptable
        </h2>

        <!-- Instructions -->
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-6">
            <h3 class="text-lg font-semibold text-blue-800 mb-4">Instructions</h3>
            <div class="space-y-3 text-sm text-blue-700">
                <p>1. Votre fichier Excel doit contenir au minimum 2 colonnes :</p>
                <ul class="list-disc list-inside ml-4 space-y-1">
                    <li><strong>Colonne A :</strong> Numéro du compte (ex: 101, 411, 707)</li>
                    <li><strong>Colonne B :</strong> Libellé du compte (ex: Capital social, Clients, Ventes)</li>
                </ul>
                <p>2. La première ligne sera considérée comme en-tête et ignorée</p>
                <p>3. Les comptes seront automatiquement classés selon leur numéro</p>
            </div>
        </div>

        <!-- Formulaire d'import -->
        <div class="bg-white border border-gray-200 rounded-xl p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Configuration de l'import</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Informations du plan comptable -->
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Nom du plan comptable</label>
                        <input v-model="form.nom" placeholder="ex: SYSCOHADA"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Code du plan</label>
                        <input v-model="form.code" placeholder="ex: SYSCOHADA"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Pays</label>
                        <input v-model="form.pays" placeholder="ex: Afrique"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Version</label>
                        <input v-model="form.version" placeholder="ex: 2022"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 shadow-sm focus:ring-2 focus:ring-blue-200 focus:border-blue-500" />
                    </div>
                </div>

                <!-- Upload de fichier -->
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Fichier Excel</label>
                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center hover:border-blue-400 transition-colors"
                            @click="$refs.fileInput.click()" @dragover.prevent @drop.prevent="handleFileDrop">

                            <input ref="fileInput" type="file" accept=".xlsx,.xls" @change="handleFileSelect"
                                class="hidden" />

                            <div v-if="!selectedFile" class="space-y-2">
                                <Upload class="w-8 h-8 text-gray-400 mx-auto" />
                                <p class="text-gray-600">Cliquez pour sélectionner ou glissez-déposez votre fichier
                                    Excel</p>
                                <p class="text-xs text-gray-500">Formats acceptés : .xlsx, .xls</p>
                            </div>

                            <div v-else class="space-y-2">
                                <FileText class="w-8 h-8 text-green-500 mx-auto" />
                                <p class="text-green-600 font-medium">{{ selectedFile.name }}</p>
                                <p class="text-xs text-gray-500">{{ formatFileSize(selectedFile.size) }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Options d'import -->
                    <div class="space-y-3">
                        <div class="flex items-center">
                            <input v-model="form.ecraser" type="checkbox" id="ecraser"
                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500" />
                            <label for="ecraser" class="ml-2 text-sm text-gray-700">
                                Écraser les comptes existants
                            </label>
                        </div>

                        <div class="flex items-center">
                            <input v-model="form.ignorerDoublons" type="checkbox" id="ignorerDoublons"
                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500" />
                            <label for="ignorerDoublons" class="ml-2 text-sm text-gray-700">
                                Ignorer les doublons
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bouton d'import -->
            <div class="mt-6 flex justify-end">
                <button @click="importerPlanComptable" :disabled="!selectedFile || importing" :class="[
                    'px-6 py-3 rounded-lg font-medium flex items-center gap-2',
                    importing || !selectedFile
                        ? 'bg-gray-300 text-gray-500 cursor-not-allowed'
                        : 'bg-blue-600 hover:bg-blue-700 text-white'
                ]">
                    <Loader v-if="importing" class="w-4 h-4 animate-spin" />
                    <Upload v-else class="w-4 h-4" />
                    {{ importing ? 'Import en cours...' : 'Importer le plan comptable' }}
                </button>
            </div>
        </div>

        <!-- Résultats de l'import -->
        <div v-if="resultatImport" class="bg-white border border-gray-200 rounded-xl p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Résultats de l'import</h3>

            <div v-if="resultatImport.success" class="space-y-4">
                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                    <div class="flex items-center gap-2">
                        <CheckCircle class="w-5 h-5 text-green-500" />
                        <span class="font-medium text-green-800">Import réussi !</span>
                    </div>
                    <p class="text-green-700 mt-2">
                        {{ resultatImport.comptes_importes }} comptes ont été importés avec succès.
                    </p>
                </div>

                <div v-if="resultatImport.erreurs && resultatImport.erreurs.length > 0"
                    class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                    <div class="flex items-center gap-2">
                        <AlertTriangle class="w-5 h-5 text-yellow-500" />
                        <span class="font-medium text-yellow-800">Erreurs rencontrées</span>
                    </div>
                    <ul class="text-yellow-700 mt-2 space-y-1">
                        <li v-for="erreur in resultatImport.erreurs" :key="erreur" class="text-sm">
                            {{ erreur }}
                        </li>
                    </ul>
                </div>
            </div>

            <div v-else class="bg-red-50 border border-red-200 rounded-lg p-4">
                <div class="flex items-center gap-2">
                    <XCircle class="w-5 h-5 text-red-500" />
                    <span class="font-medium text-red-800">Erreur lors de l'import</span>
                </div>
                <p class="text-red-700 mt-2">{{ resultatImport.erreur }}</p>
            </div>
        </div>

        <!-- Plans comptables existants -->
        <div class="bg-white border border-gray-200 rounded-xl p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Plans comptables disponibles</h3>

            <div v-if="plansComptables.length === 0" class="text-center py-8">
                <FileText class="w-12 h-12 text-gray-400 mx-auto mb-4" />
                <p class="text-gray-500">Aucun plan comptable importé pour le moment</p>
            </div>

            <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div v-for="plan in plansComptables" :key="plan.id"
                    class="border border-gray-200 rounded-lg p-4 hover:bg-gray-50">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="font-semibold text-gray-800">{{ plan.nom }}</h4>
                            <p class="text-sm text-gray-600">{{ plan.pays }} - {{ plan.version }}</p>
                            <p class="text-xs text-gray-500">{{ plan.comptes_count }} comptes</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button @click="voirComptes(plan)" class="text-blue-600 hover:text-blue-800">
                                <Eye class="w-4 h-4" />
                            </button>
                            <button @click="supprimerPlan(plan)" class="text-red-600 hover:text-red-800">
                                <Trash2 class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axiosInstance from '@/lib/axios'
import { Upload, FileText, CheckCircle, AlertTriangle, XCircle, Eye, Trash2, Loader } from 'lucide-vue-next'

const selectedFile = ref(null)
const importing = ref(false)
const resultatImport = ref(null)
const plansComptables = ref([])

const form = ref({
    nom: 'SYSCOHADA',
    code: 'SYSCOHADA',
    pays: 'Afrique',
    version: '2022',
    ecraser: false,
    ignorerDoublons: true
})

function handleFileSelect(event) {
    const file = event.target.files[0]
    if (file && (file.name.endsWith('.xlsx') || file.name.endsWith('.xls'))) {
        selectedFile.value = file
    }
}

function handleFileDrop(event) {
    const file = event.dataTransfer.files[0]
    if (file && (file.name.endsWith('.xlsx') || file.name.endsWith('.xls'))) {
        selectedFile.value = file
    }
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes'
    const k = 1024
    const sizes = ['Bytes', 'KB', 'MB', 'GB']
    const i = Math.floor(Math.log(bytes) / Math.log(k))
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i]
}

async function importerPlanComptable() {
    if (!selectedFile.value) return

    importing.value = true
    resultatImport.value = null

    try {
        const formData = new FormData()
        formData.append('file', selectedFile.value)
        formData.append('nom', form.value.nom)
        formData.append('code', form.value.code)
        formData.append('pays', form.value.pays)
        formData.append('version', form.value.version)
        formData.append('ecraser', form.value.ecraser)
        formData.append('ignorerDoublons', form.value.ignorerDoublons)

        const response = await axiosInstance.post('/plan-comptable/import', formData, {
            headers: {
                'Content-Type': 'multipart/form-data'
            }
        })

        resultatImport.value = response.data
        selectedFile.value = null

        // Recharger la liste des plans comptables
        await chargerPlansComptables()

    } catch (error) {
        resultatImport.value = {
            success: false,
            erreur: error.response?.data?.message || 'Erreur lors de l\'import'
        }
    } finally {
        importing.value = false
    }
}

async function chargerPlansComptables() {
    try {
        const response = await axiosInstance.get('/plan-comptable')
        plansComptables.value = response.data
    } catch (error) {
        console.error('Erreur lors du chargement des plans comptables:', error)
    }
}

function voirComptes(plan) {
    // Navigation vers la page de visualisation des comptes
    redirectTo(`/plan-comptable/${plan.id}/comptes`);
}

async function supprimerPlan(plan) {
    if (!confirm(`Êtes-vous sûr de vouloir supprimer le plan comptable "${plan.nom}" ?`)) {
        return
    }

    try {
        await axiosInstance.delete(`/plan-comptable/${plan.id}`)
        await chargerPlansComptables()
    } catch (error) {
        console.error('Erreur lors de la suppression:', error)
    }
}

onMounted(() => {
    chargerPlansComptables()
})
</script>