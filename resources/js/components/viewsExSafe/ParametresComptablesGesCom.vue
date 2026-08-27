<template>
    <div class="space-y-6">
        <!-- En-tête -->
        <div class="bg-white rounded-lg shadow-lg p-6 border border-gray-200 mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-3xl font-bold text-purple-700">⚙️ Paramètres Comptables GesCom</h2>
                    <p class="text-gray-600 mt-1">Configuration des paramètres comptables pour le module GesCom</p>
                </div>
                <div class="flex items-center gap-3">
                    <button @click="sauvegarderParametres"
                        class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg shadow-lg transition-all duration-200 font-medium flex items-center gap-2">
                        💾 Sauvegarder
                    </button>
                </div>
            </div>
        </div>

        <!-- Paramètres -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Comptes par défaut -->
            <div class="bg-white rounded-lg shadow border p-6">
                <h3 class="text-lg font-semibold mb-4 text-gray-800 border-b pb-2">🏦 Comptes par Défaut</h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Compte Ventes</label>
                        <select v-model="parametres.compte_ventes"
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all">
                            <option value="">Sélectionner un compte</option>
                            <option v-for="compte in comptesStandards.ventes" :key="compte.numero"
                                :value="compte.numero">
                                {{ compte.numero }} - {{ compte.libelle }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Compte TVA Collectée</label>
                        <select v-model="parametres.compte_tva_collectee"
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all">
                            <option value="">Sélectionner un compte</option>
                            <option v-for="compte in comptesStandards.tva" :key="compte.numero" :value="compte.numero">
                                {{ compte.numero }} - {{ compte.libelle }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Compte Clients</label>
                        <select v-model="parametres.compte_clients"
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all">
                            <option value="">Sélectionner un compte</option>
                            <option v-for="compte in comptesStandards.clients" :key="compte.numero"
                                :value="compte.numero">
                                {{ compte.numero }} - {{ compte.libelle }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Compte Remises</label>
                        <select v-model="parametres.compte_remises"
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all">
                            <option value="">Sélectionner un compte</option>
                            <option v-for="compte in comptesStandards.remises" :key="compte.numero"
                                :value="compte.numero">
                                {{ compte.numero }} - {{ compte.libelle }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Compte Banque</label>
                        <select v-model="parametres.compte_banque"
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all">
                            <option value="">Sélectionner un compte</option>
                            <option v-for="compte in comptesStandards.banque" :key="compte.numero"
                                :value="compte.numero">
                                {{ compte.numero }} - {{ compte.libelle }}
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Paramètres de validation -->
            <div class="bg-white rounded-lg shadow border p-6">
                <h3 class="text-lg font-semibold mb-4 text-gray-800 border-b pb-2">✅ Paramètres de Validation</h3>
                <div class="space-y-4">
                    <div class="flex items-center">
                        <input v-model="parametres.validation_automatique" type="checkbox"
                            class="rounded border-gray-300 text-purple-600 focus:ring-purple-500" />
                        <label class="ml-2 text-sm text-gray-700">Validation automatique des écritures</label>
                    </div>
                    <div class="flex items-center">
                        <input v-model="parametres.controle_equilibre" type="checkbox"
                            class="rounded border-gray-300 text-purple-600 focus:ring-purple-500" />
                        <label class="ml-2 text-sm text-gray-700">Contrôle d'équilibre débit/crédit</label>
                    </div>
                    <div class="flex items-center">
                        <input v-model="parametres.controle_comptes" type="checkbox"
                            class="rounded border-gray-300 text-purple-600 focus:ring-purple-500" />
                        <label class="ml-2 text-sm text-gray-700">Contrôle de l'existence des comptes</label>
                    </div>
                    <div class="flex items-center">
                        <input v-model="parametres.controle_dates" type="checkbox"
                            class="rounded border-gray-300 text-purple-600 focus:ring-purple-500" />
                        <label class="ml-2 text-sm text-gray-700">Contrôle des dates d'écriture</label>
                    </div>
                </div>
            </div>

            <!-- Paramètres de numérotation -->
            <div class="bg-white rounded-lg shadow border p-6">
                <h3 class="text-lg font-semibold mb-4 text-gray-800 border-b pb-2">🔢 Paramètres de Numérotation</h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Préfixe Écritures</label>
                        <input v-model="parametres.prefixe_ecritures" placeholder="Ex: EC"
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Format Numéro</label>
                        <select v-model="parametres.format_numero"
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all">
                            <option value="YYYY-NNNN">Année-Numéro (2024-0001)</option>
                            <option value="MM-YYYY-NNNN">Mois-Année-Numéro (01-2024-0001)</option>
                            <option value="JJ-MM-YYYY-NNNN">Jour-Mois-Année-Numéro (15-01-2024-0001)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Prochain Numéro</label>
                        <input v-model="parametres.prochain_numero" type="number" min="1"
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all" />
                    </div>
                </div>
            </div>

            <!-- Paramètres d'affichage -->
            <div class="bg-white rounded-lg shadow border p-6">
                <h3 class="text-lg font-semibold mb-4 text-gray-800 border-b pb-2">📊 Paramètres d'Affichage</h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Devise</label>
                        <select v-model="parametres.devise"
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all">
                            <option value="XAF">FCFA (XAF)</option>
                            <option value="EUR">Euro (EUR)</option>
                            <option value="USD">Dollar US (USD)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Format Montant</label>
                        <select v-model="parametres.format_montant"
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all">
                            <option value="standard">Standard (1 234,56)</option>
                            <option value="decimal">Décimal (1234.56)</option>
                            <option value="entier">Entier (1235)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Nombre d'écritures par page</label>
                        <select v-model="parametres.ecritures_par_page"
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Paramètres de sécurité -->
            <div class="bg-white rounded-lg shadow border p-6">
                <h3 class="text-lg font-semibold mb-4 text-gray-800 border-b pb-2">🔒 Paramètres de Sécurité</h3>
                <div class="space-y-4">
                    <div class="flex items-center">
                        <input v-model="parametres.confirmation_suppression" type="checkbox"
                            class="rounded border-gray-300 text-purple-600 focus:ring-purple-500" />
                        <label class="ml-2 text-sm text-gray-700">Confirmation avant suppression</label>
                    </div>
                    <div class="flex items-center">
                        <input v-model="parametres.log_modifications" type="checkbox"
                            class="rounded border-gray-300 text-purple-600 focus:ring-purple-500" />
                        <label class="ml-2 text-sm text-gray-700">Journaliser les modifications</label>
                    </div>
                    <div class="flex items-center">
                        <input v-model="parametres.backup_automatique" type="checkbox"
                            class="rounded border-gray-300 text-purple-600 focus:ring-purple-500" />
                        <label class="ml-2 text-sm text-gray-700">Sauvegarde automatique</label>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Niveau d'accès minimum</label>
                        <select v-model="parametres.niveau_acces"
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all">
                            <option value="lecture">Lecture seule</option>
                            <option value="modification">Modification</option>
                            <option value="validation">Validation</option>
                            <option value="administration">Administration</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Paramètres d'export -->
            <div class="bg-white rounded-lg shadow border p-6">
                <h3 class="text-lg font-semibold mb-4 text-gray-800 border-b pb-2">📤 Paramètres d'Export</h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Format d'export par défaut</label>
                        <select v-model="parametres.format_export"
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all">
                            <option value="pdf">PDF</option>
                            <option value="excel">Excel (XLSX)</option>
                            <option value="csv">CSV</option>
                            <option value="txt">TXT</option>
                        </select>
                    </div>
                    <div class="flex items-center">
                        <input v-model="parametres.export_avec_totaux" type="checkbox"
                            class="rounded border-gray-300 text-purple-600 focus:ring-purple-500" />
                        <label class="ml-2 text-sm text-gray-700">Inclure les totaux dans l'export</label>
                    </div>
                    <div class="flex items-center">
                        <input v-model="parametres.export_avec_filtres" type="checkbox"
                            class="rounded border-gray-300 text-purple-600 focus:ring-purple-500" />
                        <label class="ml-2 text-sm text-gray-700">Appliquer les filtres à l'export</label>
                    </div>
                </div>
            </div>
        </div>

        <!-- Boutons d'action -->
        <div class="bg-white rounded-lg shadow border p-6">
            <div class="flex justify-between items-center">
                <div class="flex space-x-3">
                    <button @click="reinitialiserParametres"
                        class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg transition-all duration-200">
                        🔄 Réinitialiser
                    </button>
                    <button @click="chargerParametres"
                        class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-all duration-200">
                        📥 Charger
                    </button>
                </div>
                <div class="flex space-x-3">
                    <button @click="exporterParametres"
                        class="bg-purple-500 hover:bg-purple-600 text-white px-4 py-2 rounded-lg transition-all duration-200">
                        📤 Exporter
                    </button>
                    <button @click="sauvegarderParametres"
                        class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg transition-all duration-200 font-medium">
                        💾 Sauvegarder
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axiosInstance from '@/lib/axios'
import { getDownloadUrl } from '@/utils/url';

// Références réactives
const parametres = ref({
    // Comptes par défaut (utilisant les bons numéros SYCOHADA)
    compte_ventes: '701', // Ventes de produits finis
    compte_tva_collectee: '4457', // Taxes sur le chiffre d'affaire
    compte_clients: '411', // Clients
    compte_remises: '709', // Ristournes, rabais, remises accordés
    compte_banque: '521', // Banques

    // Paramètres de validation
    validation_automatique: true,
    controle_equilibre: true,
    controle_comptes: true,
    controle_dates: true,

    // Paramètres de numérotation
    prefixe_ecritures: 'EC',
    format_numero: 'YYYY-NNNN',
    prochain_numero: 1,

    // Paramètres d'affichage
    devise: 'XAF',
    format_montant: 'standard',
    ecritures_par_page: 25,

    // Paramètres de sécurité
    confirmation_suppression: true,
    log_modifications: true,
    backup_automatique: false,
    niveau_acces: 'modification',

    // Paramètres d'export
    format_export: 'pdf',
    export_avec_totaux: true,
    export_avec_filtres: true
})

// Comptes standards pour les listes déroulantes
const comptesStandards = ref({
    ventes: [],
    tva: [],
    clients: [],
    remises: [],
    banque: []
})

// Méthodes
onMounted(() => {
    chargerParametres()
    chargerComptesStandards()
})

async function chargerComptesStandards() {
    try {
        // Essayer d'abord l'endpoint spécifique
        const response = await axiosInstance.get('/api/parametres-comptables-gescom/comptes-standards')
        if (response.data.success) {
            comptesStandards.value = response.data.data
        }
    } catch (error) {
        console.error('Erreur lors du chargement des comptes standards:', error)

        // En cas d'erreur, essayer l'endpoint général
        try {
            const response = await axiosInstance.get('/api/comptes-standards')
            const tousComptes = response.data

            comptesStandards.value = {
                ventes: tousComptes.filter(c => c.numero.startsWith('7')),
                tva: tousComptes.filter(c => c.numero.startsWith('445')),
                clients: tousComptes.filter(c => c.numero.startsWith('411')),
                remises: tousComptes.filter(c => c.numero.startsWith('709')),
                banque: tousComptes.filter(c => c.numero.startsWith('521'))
            }
        } catch (fallbackError) {
            console.error('Erreur lors du chargement de fallback:', fallbackError)
            // En dernier recours, utiliser des comptes par défaut
            comptesStandards.value = {
                ventes: [
                    { numero: '701', libelle: 'Ventes de produits finis' },
                    { numero: '702', libelle: 'Ventes de produits intermédiaires' },
                    { numero: '703', libelle: 'Ventes de produits résiduels' },
                    { numero: '704', libelle: 'Ventes de produits d\'emballages' },
                    { numero: '705', libelle: 'Prestations de services' },
                    { numero: '706', libelle: 'Ventes de marchandises' },
                    { numero: '707', libelle: 'Ventes de marchandises' }
                ],
                tva: [
                    { numero: '4457', libelle: 'TVA collectée' },
                    { numero: '4458', libelle: 'TVA régularisée' }
                ],
                clients: [
                    { numero: '411', libelle: 'Clients' },
                    { numero: '4111', libelle: 'Clients - Ventes de biens' },
                    { numero: '4112', libelle: 'Clients - Prestations de services' }
                ],
                remises: [
                    { numero: '709', libelle: 'Ristournes, rabais, remises accordés' },
                    { numero: '7091', libelle: 'Ristournes accordées' },
                    { numero: '7092', libelle: 'Rabais accordés' }
                ],
                banque: [
                    { numero: '521', libelle: 'Banques' },
                    { numero: '5211', libelle: 'Banques - Comptes courants' },
                    { numero: '5212', libelle: 'Banques - Comptes d\'épargne' }
                ]
            }
        }
    }
}

async function chargerParametres() {
    try {
        const response = await axiosInstance.get('/api/parametres-comptables-gescom/actifs')
        if (response.data.success && response.data.data) {
            parametres.value = response.data.data
        }
    } catch (error) {
        console.error('Erreur lors du chargement des paramètres:', error)
        // Si aucun paramètre actif, utiliser les valeurs par défaut
        if (error.response?.status === 404) {
            console.log('Aucun paramètre actif trouvé, utilisation des valeurs par défaut')
        }
    }
}

async function sauvegarderParametres() {
    try {
        const response = await axiosInstance.post('/api/parametres-comptables-gescom', parametres.value)
        if (response.data.success) {
            // Utiliser le système de toast pour le succès
            if (window.$toast) {
                window.$toast.success('Paramètres sauvegardés avec succès !')
            } else {
                console.log('Paramètres sauvegardés avec succès !')
            }
            // Recharger les paramètres pour avoir les données mises à jour
            await chargerParametres()
        }
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error)
        if (error.response?.data?.errors) {
            const errors = error.response.data.errors
            let errorMessage = 'Erreurs de validation:\n'
            Object.keys(errors).forEach(field => {
                errorMessage += `- ${field}: ${errors[field].join(', ')}\n`
            })
            alert(errorMessage) // Garder alert pour les erreurs de validation
        } else {
            alert('Erreur lors de la sauvegarde des paramètres') // Garder alert pour les erreurs
        }
    }
}

function reinitialiserParametres() {
    if (confirm('Êtes-vous sûr de vouloir réinitialiser tous les paramètres ?')) {
        parametres.value = {
            compte_ventes: '701',
            compte_tva_collectee: '4457',
            compte_clients: '411',
            compte_remises: '709',
            compte_banque: '521',
            validation_automatique: true,
            controle_equilibre: true,
            controle_comptes: true,
            controle_dates: true,
            prefixe_ecritures: 'EC',
            format_numero: 'YYYY-NNNN',
            prochain_numero: 1,
            devise: 'XAF',
            format_montant: 'standard',
            ecritures_par_page: 25,
            confirmation_suppression: true,
            log_modifications: true,
            backup_automatique: false,
            niveau_acces: 'modification',
            format_export: 'pdf',
            export_avec_totaux: true,
            export_avec_filtres: true
        }
        // Utiliser le système de toast pour le succès
        if (window.$toast) {
            window.$toast.success('Paramètres réinitialisés !')
        } else {
            console.log('Paramètres réinitialisés !')
        }
    }
}

function exporterParametres() {
    try {
        const dataStr = JSON.stringify(parametres.value, null, 2)
        const dataBlob = new Blob([dataStr], { type: 'application/json' })
        const url = URL.createObjectURL(dataBlob)
        const link = document.createElement('a')
        link.href = url
        link.download = 'parametres-comptables-gescom.json'
        link.click()
        URL.revokeObjectURL(url)
        // Utiliser le système de toast pour le succès
        if (window.$toast) {
            window.$toast.success('Paramètres exportés avec succès !')
        } else {
            console.log('Paramètres exportés avec succès !')
        }
    } catch (error) {
        console.error('Erreur lors de l\'export:', error)
        alert('Erreur lors de l\'export des paramètres') // Garder alert pour les erreurs
    }
}
</script>
