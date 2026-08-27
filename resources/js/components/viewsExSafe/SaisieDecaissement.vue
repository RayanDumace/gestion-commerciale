<template>
    <div class="min-h-screen bg-gradient-to-br from-gray-50 via-red-50 to-gray-100 p-6">
        <div class="max-w-4xl mx-auto">
            <!-- En-tête avec gradient -->
            <div class="bg-gradient-to-r from-red-600 to-red-800 rounded-2xl shadow-xl p-8 mb-8 text-white">
                <h1 class="text-4xl font-bold mb-2">💸 Saisie Décaissement</h1>
                <p class="text-red-100 text-lg">Enregistrez les sorties d'argent de la caisse</p>
            </div>

            <!-- Formulaire principal -->
            <div class="bg-white rounded-2xl shadow-xl p-8 mb-6">
                <div class="flex items-center gap-3 mb-6">
                    <div class="bg-red-100 p-3 rounded-lg">
                        <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path>
                        </svg>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800">Nouveau Décaissement</h2>
                </div>

                <form @submit.prevent="sauvegarderDecaissement" class="space-y-6">
                    <!-- Informations générales -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                🏢 Agence <span class="text-red-500">*</span>
                            </label>
                            <select v-model="form.agence_id" required @change="filtrerCaissesParAgence"
                                class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition">
                                <option value="">Sélectionner une agence</option>
                                <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                    {{ agence.libelle }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                🏦 Caisse <span class="text-red-500">*</span>
                            </label>
                            <select v-model="form.caisse_id" required :disabled="!form.agence_id"
                                class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition disabled:bg-gray-100 disabled:cursor-not-allowed">
                                <option value="">{{ form.agence_id ? 'Sélectionner une caisse' : 'Sélectionnez d\'abord une agence' }}</option>
                                <option v-for="caisse in caisses" :key="caisse.id" :value="caisse.id">
                                    {{ caisse.nom }} ({{ formatMontant(caisse.solde_actuel) }})
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                👨‍💼 Caissier <span class="text-red-500">*</span>
                            </label>
                            <select v-model="form.caissier_id" required
                                class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition">
                                <option value="">Sélectionner un caissier</option>
                                <option v-for="caissier in caissiers" :key="caissier.id" :value="caissier.id">
                                    {{ caissier.nom_complet }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                📅 Date d'opération <span class="text-red-500">*</span>
                            </label>
                            <input type="datetime-local" v-model="form.date_operation" required
                                class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition" />
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                💰 Montant (FCFA) <span class="text-red-500">*</span>
                            </label>
                            <input type="number" v-model="form.montant" step="0.01" min="0.01" required
                                placeholder="0.00"
                                class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition" />
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                📄 Document (référence) <span class="text-gray-400 text-xs">(optionnel)</span>
                            </label>
                            <AutoSuggestInput
                                v-model="form.document"
                                :suggestions="documentSuggestions"
                                placeholder="Ex: FV2025-001, PF2025-123, BC2025-456..."
                                :min-length="1"
                                input-class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition"
                                @suggestion-selected="onDocumentSelected"
                            />
                            <p class="mt-1 text-xs text-gray-500">💡 Tapez pour rechercher une facture, proforma ou bon de commande</p>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                📝 Description <span class="text-red-500">*</span>
                            </label>
                            <textarea v-model="form.description" required rows="3"
                                placeholder="Description détaillée du décaissement..."
                                class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition"></textarea>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                💬 Motif <span class="text-red-500">*</span>
                            </label>
                            <input type="text" v-model="form.motif" required
                                placeholder="Motif du décaissement (ex: Paiement fournisseur, Frais généraux...)"
                                class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition" />
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                📊 Statut
                            </label>
                            <select v-model="form.statut"
                                class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition">
                                <option value="valide">✅ Valider immédiatement</option>
                                <option value="en_attente">⏳ En attente de validation</option>
                            </select>
                        </div>
                    </div>

                    <!-- Alerte solde insuffisant -->
                    <div v-if="soldeInsuffisant" class="bg-red-50 border-2 border-red-200 rounded-lg p-4 flex items-start gap-3">
                        <svg class="w-6 h-6 text-red-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <div>
                            <h4 class="font-bold text-red-800 mb-1">⚠️ Attention : Solde insuffisant</h4>
                            <p class="text-sm text-red-700">Le montant saisi dépasse le solde disponible dans la caisse sélectionnée.</p>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex justify-between items-center pt-6 border-t-2 border-gray-200">
                        <button type="button" @click="reinitialiserFormulaire"
                            class="px-6 py-3 bg-gray-500 hover:bg-gray-600 text-white rounded-lg font-semibold shadow-md hover:shadow-lg transition-all duration-200 flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                            Réinitialiser
                        </button>
                        <button type="submit" :disabled="enCoursEnregistrement || soldeInsuffisant"
                            class="px-8 py-3 bg-gradient-to-r from-red-600 to-red-700 hover:from-red-700 hover:to-red-800 text-white rounded-lg font-bold shadow-lg hover:shadow-xl transition-all duration-200 flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                            <svg v-if="!enCoursEnregistrement" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            <svg v-else class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                            {{ enCoursEnregistrement ? 'Enregistrement...' : 'Enregistrer le décaissement' }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Historique récent -->
            <div class="bg-white rounded-2xl shadow-xl p-6">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                        <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        Décaissements récents
                    </h3>
                    <div class="rounded-lg bg-red-100 px-4 py-2">
                        <div class="text-sm font-medium text-red-700">Total</div>
                        <div class="text-xl font-bold text-red-800">{{ formatMontant(totalDecaissements) }}</div>
                    </div>
                </div>

                <!-- Filtres -->
                <div class="mb-4 space-y-4">
                    <div class="flex items-center gap-3 rounded-lg border-2 border-red-200 bg-red-50 p-4 shadow-sm">
                        <input
                            type="checkbox"
                            id="afficherToutDecaissement"
                            v-model="filtresDate.afficherTout"
                            @change="chargerDecaissementsRecents"
                            class="h-5 w-5 rounded border-2 border-gray-400 text-red-600 focus:ring-2 focus:ring-red-500 cursor-pointer"
                        />
                        <label for="afficherToutDecaissement" class="text-base font-semibold text-gray-800 cursor-pointer flex items-center gap-2">
                            <span>📋</span>
                            <span>Afficher toutes les opérations</span>
                        </label>
                    </div>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">🏦 Caisse</label>
                            <select
                                v-model="filtresDate.caisse_id"
                                @change="chargerDecaissementsRecents"
                                class="w-full px-4 py-2 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition"
                            >
                                <option value="">Toutes les caisses</option>
                                <option v-for="caisse in caissesToutes" :key="caisse.id" :value="caisse.id">
                                    {{ caisse.nom }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">📅 Date de début</label>
                            <input
                                type="date"
                                v-model="filtresDate.date_debut"
                                @change="chargerDecaissementsRecents"
                                :disabled="filtresDate.afficherTout"
                                class="w-full px-4 py-2 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition disabled:bg-gray-100 disabled:cursor-not-allowed"
                            />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">📅 Date de fin</label>
                            <input
                                type="date"
                                v-model="filtresDate.date_fin"
                                @change="chargerDecaissementsRecents"
                                :disabled="filtresDate.afficherTout"
                                class="w-full px-4 py-2 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition disabled:bg-gray-100 disabled:cursor-not-allowed"
                            />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">📊 Statut</label>
                            <select
                                v-model="filtresDate.statut"
                                @change="chargerDecaissementsRecents"
                                class="w-full px-4 py-2 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 transition"
                            >
                                <option value="">Tous les statuts</option>
                                <option value="valide">✅ Validé</option>
                                <option value="en_attente">⏳ En attente</option>
                                <option value="rejete">❌ Rejeté</option>
                                <option value="annule">🚫 Annulé</option>
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button
                                @click="reinitialiserFiltresDate"
                                class="w-full px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white rounded-lg font-semibold transition"
                            >
                                🔄 Réinitialiser
                            </button>
                        </div>
                    </div>
                </div>

                <div v-if="decaissementsRecents.length > 0" class="space-y-3">
                    <div v-for="decaissement in decaissementsRecents" :key="decaissement.id"
                        :class="[
                            'flex justify-between items-center p-4 rounded-lg transition-colors',
                            decaissement.statut === 'valide' ? 'bg-gray-50 hover:bg-gray-100' : '',
                            decaissement.statut === 'rejete' ? 'bg-red-50 hover:bg-red-100 border-2 border-red-200' : '',
                            decaissement.statut === 'annule' ? 'bg-gray-100 hover:bg-gray-200 border-2 border-gray-300 opacity-75' : '',
                            decaissement.statut === 'en_attente' ? 'bg-yellow-50 hover:bg-yellow-100 border-2 border-yellow-200' : ''
                        ]">
                        <div class="flex-1">
                            <div class="flex items-center gap-2">
                                <div class="font-semibold text-gray-900">{{ decaissement.description }}</div>
                                <span :class="getStatutBadgeClass(decaissement.statut)" class="rounded-full px-2 py-1 text-xs font-medium">
                                    {{ getStatutLabel(decaissement.statut) }}
                                </span>
                            </div>
                            <div class="text-sm text-gray-600 mt-1">{{ decaissement.date }} • {{ decaissement.caissier }}</div>
                            <div v-if="decaissement.statut === 'rejete' && decaissement.motif" class="text-xs text-red-600 mt-1 italic">
                                Motif: {{ decaissement.motif }}
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="text-right">
                                <div :class="[
                                    'font-bold',
                                    decaissement.statut === 'valide' ? 'text-red-600' : 'text-gray-400'
                                ]">
                                    {{ decaissement.montant }}
                                </div>
                            </div>
                            <!-- Bouton Imprimer reçu (pour décaissements validés) -->
                            <button 
                                v-if="decaissement.statut === 'valide'"
                                @click="imprimerRecu(decaissement)"
                                class="text-blue-600 hover:text-blue-800 hover:bg-blue-50 p-2 rounded-lg transition-all duration-200"
                                title="Imprimer le reçu">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
                <div v-else class="py-8 text-center text-gray-500">
                    <p>Aucun décaissement trouvé pour la période sélectionnée</p>
                </div>
            </div>

            <!-- Notification Toast -->
            <transition name="slide-fade">
                <div v-if="notification.visible"
                    :class="notification.type === 'success' ? 'bg-green-500' : 'bg-red-500'"
                    class="fixed bottom-6 right-6 text-white px-6 py-4 rounded-lg shadow-2xl flex items-center gap-3 max-w-md z-50">
                    <svg v-if="notification.type === 'success'" class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <svg v-else class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div class="flex-1 font-semibold">{{ notification.message }}</div>
                    <button @click="notification.visible = false" class="flex-shrink-0 hover:opacity-75 transition-opacity">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </transition>
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted, computed, watch } from 'vue'
import axiosInstance from '@/lib/axios'
import AutoSuggestInput from './AutoSuggestInput.vue'
import { getDownloadUrl } from '@/utils/url'

// Données
const agences = ref([])
const caisses = ref([])
const caissesToutes = ref([])
const caissiers = ref([])
const decaissementsRecents = ref([])
const enCoursEnregistrement = ref(false)
const documentSuggestions = ref([])
const totalDecaissements = ref(0)

// Filtres
const filtresDate = reactive({
    afficherTout: false,
    caisse_id: '',
    date_debut: '',
    date_fin: '',
    statut: ''
})

// Formulaire
const form = reactive({
    agence_id: '',
    caisse_id: '',
    caissier_id: '',
    montant: '',
    description: '',
    date_operation: new Date().toISOString().slice(0, 16),
    document: '',
    motif: '',
    statut: 'valide'
})

// Notification
const notification = ref({ visible: false, message: '', type: 'success' })

// Computed
const caisseSelectionnee = computed(() => {
    return caisses.value.find((c: any) => c.id === form.caisse_id)
})

const soldeInsuffisant = computed(() => {
    if (!caisseSelectionnee.value || !form.montant) return false
    // Utiliser solde_actuel qui devrait maintenant inclure solde_initial + mouvements
    // Le backend calcule correctement le solde disponible
    const soldeDisponible = parseFloat(caisseSelectionnee.value.solde_actuel) || 0
    return parseFloat(form.montant) > soldeDisponible
})

// Méthodes
const afficherNotification = (message: string, type: 'success' | 'error' = 'success') => {
    notification.value = { visible: true, message, type }
    setTimeout(() => {
        notification.value.visible = false
    }, 5000)
}

const formatMontant = (montant: number) => {
    // Gérer les cas NaN, null, undefined
    if (!montant || isNaN(montant) || montant === null || montant === undefined) {
        return '0 FCFA'
    }
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XOF',
        minimumFractionDigits: 0
    }).format(montant).replace('XOF', 'FCFA')
}

const sauvegarderDecaissement = async () => {
    if (soldeInsuffisant.value) {
        afficherNotification('Le solde de la caisse est insuffisant', 'error')
        return
    }

    enCoursEnregistrement.value = true
    try {
        const response = await axiosInstance.post('/mouvements-caisse/decaissement', form)

        if (response.data.success) {
            afficherNotification('✅ Décaissement enregistré avec succès!', 'success')
            reinitialiserFormulaire()
            // Recharger les données
            await Promise.all([
                chargerDecaissementsRecents(),
                chargerCaisses()
            ])
        }
    } catch (error: any) {
        console.error('Erreur lors de l\'enregistrement:', error)
        const message = error.response?.data?.message || 'Erreur lors de l\'enregistrement du décaissement'
        afficherNotification(message, 'error')
    } finally {
        enCoursEnregistrement.value = false
    }
}

const filtrerCaissesParAgence = () => {
    if (form.agence_id) {
        // Convertir les deux valeurs en nombres pour une comparaison fiable
        // En production, les types peuvent différer (string vs number)
        const agenceIdNumber = Number(form.agence_id)
        caisses.value = caissesToutes.value.filter((c: any) => {
            // Convertir aussi l'agence_id de la caisse en nombre pour la comparaison
            const caisseAgenceId = Number(c.agence_id)
            return caisseAgenceId === agenceIdNumber
        })
        
        // Debug : afficher les caisses filtrées
        console.log('🏦 Filtrage des caisses pour agence_id:', agenceIdNumber)
        console.log('📦 Nombre de caisses trouvées:', caisses.value.length)
        console.log('💰 Détails des caisses:', caisses.value.map((c: any) => ({
            nom: c.nom,
            solde: c.solde_actuel
        })))
    } else {
        caisses.value = []
    }
    // Réinitialiser la caisse sélectionnée si elle n'est plus dans la liste
    if (form.caisse_id && !caisses.value.find((c: any) => c.id === form.caisse_id)) {
        form.caisse_id = ''
    }
}

const reinitialiserFormulaire = () => {
    form.agence_id = ''
    form.caisse_id = ''
    form.caissier_id = ''
    form.montant = ''
    form.description = ''
    form.date_operation = new Date().toISOString().slice(0, 16)
    form.document = ''
    form.motif = ''
    form.statut = 'valide'
    caisses.value = []
}

const chargerDecaissementsRecents = async () => {
    try {
        const params: any = { type_mouvement: 'decaissement' }
        const statsParams: any = {}

        // Si "Afficher tout" est coché, ne pas appliquer de filtre de date
        if (!filtresDate.afficherTout) {
            const aujourdhui = new Date().toISOString().split('T')[0]
            if (!filtresDate.date_debut && !filtresDate.date_fin) {
                params.date_debut = aujourdhui
                params.date_fin = aujourdhui
                statsParams.date_debut = aujourdhui
                statsParams.date_fin = aujourdhui
            } else {
                if (filtresDate.date_debut) {
                    params.date_debut = filtresDate.date_debut
                    statsParams.date_debut = filtresDate.date_debut
                }
                if (filtresDate.date_fin) {
                    params.date_fin = filtresDate.date_fin
                    statsParams.date_fin = filtresDate.date_fin
                }
            }
        } else {
            if (filtresDate.date_debut) {
                params.date_debut = filtresDate.date_debut
                statsParams.date_debut = filtresDate.date_debut
            }
            if (filtresDate.date_fin) {
                params.date_fin = filtresDate.date_fin
                statsParams.date_fin = filtresDate.date_fin
            }
        }

        if (filtresDate.caisse_id) {
            params.caisse_id = filtresDate.caisse_id
            statsParams.caisse_id = filtresDate.caisse_id
        }

        if (filtresDate.statut) {
            params.statut = filtresDate.statut
        }

        // Liste affichée : 50 premiers résultats
        const response = await axiosInstance.get('/mouvements-caisse', { params })
        decaissementsRecents.value = response.data.slice(0, 50)

        // Total : via API statistiques (tous les décaissements validés pour les mêmes filtres, sans limite)
        const statsResponse = await axiosInstance.get('/mouvements-caisse/statistiques', { params: statsParams })
        totalDecaissements.value = Number(statsResponse.data.total_decaissements) || 0
    } catch (error) {
        console.error('Erreur lors du chargement des décaissements récents:', error)
        decaissementsRecents.value = []
        totalDecaissements.value = 0
    }
}

const reinitialiserFiltresDate = () => {
    filtresDate.afficherTout = false
    filtresDate.caisse_id = ''
    filtresDate.date_debut = ''
    filtresDate.date_fin = ''
    filtresDate.statut = ''
    chargerDecaissementsRecents()
}

const getStatutLabel = (statut: string) => {
    const labels: { [key: string]: string } = {
        'valide': '✅ Validé',
        'en_attente': '⏳ En attente',
        'rejete': '❌ Rejeté',
        'annule': '🚫 Annulé',
    }
    return labels[statut] || statut
}

const getStatutBadgeClass = (statut: string) => {
    const classes: { [key: string]: string } = {
        'valide': 'bg-green-100 text-green-800',
        'en_attente': 'bg-yellow-100 text-yellow-800',
        'rejete': 'bg-red-100 text-red-800',
        'annule': 'bg-gray-100 text-gray-800',
    }
    return classes[statut] || 'bg-gray-100 text-gray-800'
}

const chargerCaisses = async () => {
    try {
        const response = await axiosInstance.get('/caisses')
        caissesToutes.value = response.data
        // Réappliquer le filtre si une agence est sélectionnée
        if (form.agence_id) {
            filtrerCaissesParAgence()
        }
    } catch (error) {
        console.error('Erreur lors du chargement des caisses:', error)
    }
}

const chargerSuggestionsDocuments = async (searchTerm: string = '') => {
    try {
        const response = await axiosInstance.get('/api/documents/search', {
            params: { q: searchTerm, limit: 20 }
        })
        documentSuggestions.value = response.data
    } catch (error) {
        console.error('Erreur lors du chargement des suggestions de documents:', error)
        documentSuggestions.value = []
    }
}

const onDocumentSelected = (suggestion: any) => {
    console.log('Document sélectionné:', suggestion)
    // Pré-remplir la description si elle est vide
    if (!form.description && suggestion.description) {
        const docDescription = `Décaissement pour ${suggestion.type}: ${suggestion.reference}`
        form.description = docDescription
    }
    // Pré-remplir le motif si vide
    if (!form.motif && suggestion.type) {
        form.motif = `Paiement ${suggestion.type} ${suggestion.reference}`
    }
}

// Imprimer le reçu de décaissement
const imprimerRecu = (decaissement: any) => {
    if (!decaissement || !decaissement.id) {
        afficherNotification('Décaissement invalide', 'error')
        return
    }
    
    // Vérifier que c'est un décaissement validé
    if (decaissement.statut !== 'valide') {
        afficherNotification('Seuls les décaissements validés peuvent être imprimés', 'error')
        return
    }
    
    try {
        // Ouvrir le PDF dans un nouvel onglet en utilisant getDownloadUrl pour le chemin correct
        const url = getDownloadUrl(`/mouvements-caisse/${decaissement.id}/recu/pdf`)
        window.open(url, '_blank')
        afficherNotification('Génération du reçu en cours...', 'success')
    } catch (error) {
        console.error('Erreur lors de l\'impression:', error)
        afficherNotification('Erreur lors de l\'impression du reçu', 'error')
    }
}

// Surveiller les changements du champ document pour charger les suggestions
watch(() => form.document, (newValue: string) => {
    if (newValue && newValue.length >= 1) {
        chargerSuggestionsDocuments(newValue)
    } else {
        // Charger les documents récents si le champ est vide
        chargerSuggestionsDocuments('')
    }
}, { immediate: false })

// Chargement initial
onMounted(async () => {
    try {
        const [agencesRes, caissesRes, caissiersRes] = await Promise.all([
            axiosInstance.get('/api/agences', { params: { all: true } }),
            axiosInstance.get('/caisses'),
            axiosInstance.get('/caissiers')
        ])

        agences.value = agencesRes.data
        caissesToutes.value = caissesRes.data
        caissiers.value = caissiersRes.data
        
        // Debug : afficher les données chargées
        console.log('✅ Données chargées (Décaissement):')
        console.log('🏢 Nombre d\'agences:', agences.value.length)
        console.log('🏦 Nombre de caisses totales:', caissesToutes.value.length)
        console.log('💰 Détail des caisses:', caissesToutes.value.map((c: any) => ({
            id: c.id,
            nom: c.nom,
            agence_id: c.agence_id,
            solde_actuel: c.solde_actuel
        })))
        console.log('👨‍💼 Nombre de caissiers:', caissiers.value.length)
        
        chargerDecaissementsRecents()
        // Charger les suggestions de documents récents au démarrage
        chargerSuggestionsDocuments('')
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error)
        afficherNotification('Erreur lors du chargement des données', 'error')
    }
})
</script>

<style scoped>
.slide-fade-enter-active {
    transition: all 0.3s ease-out;
}

.slide-fade-leave-active {
    transition: all 0.2s cubic-bezier(1, 0.5, 0.8, 1);
}

.slide-fade-enter-from,
.slide-fade-leave-to {
    transform: translateX(20px);
    opacity: 0;
}
</style>

