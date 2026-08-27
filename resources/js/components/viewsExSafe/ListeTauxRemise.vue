<template>
    <div class="p-6 bg-gradient-to-br from-green-50 to-blue-50 min-h-screen">
        <!-- En-tête avec titre et actions -->
        <div class="mb-8">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-800 mb-2">💰 Gestion des Taux de Remise</h1>
                    <p class="text-gray-600">Gérez vos taux de remise et leurs conditions d'application</p>
                </div>

                <div class="flex items-center gap-4">
                    <!-- Boutons d'export -->
                    <div class="flex gap-2">
                        <button @click="exporter('pdf')"
                            class="flex items-center gap-2 px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded-lg shadow-md transition-all duration-200">
                            <span>📄</span> PDF
                        </button>
                        <button @click="exporter('csv')"
                            class="flex items-center gap-2 px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded-lg shadow-md transition-all duration-200">
                            <span>📊</span> CSV
                        </button>
                        <button @click="exporter('txt')"
                            class="flex items-center gap-2 px-4 py-2 bg-gray-700 hover:bg-gray-800 text-white rounded-lg shadow-md transition-all duration-200">
                            <span>📝</span> TXT
                        </button>
                    </div>

                    <!-- Bouton nouveau taux de remise -->
                    <button @click="ouvrirFormulaire('add')"
                        class="flex items-center gap-2 px-6 py-3 bg-green-500 hover:bg-green-600 text-white rounded-lg shadow-lg transition-all duration-200 font-semibold">
                        <span>➕</span> Nouveau Taux de Remise
                    </button>
                </div>
            </div>

            <!-- Statistiques rapides -->
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
                <div class="bg-white p-4 rounded-xl shadow-md border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Remises</p>
                            <p class="text-2xl font-bold text-blue-600">{{ tauxRemises.length }}</p>
                        </div>
                        <span class="text-3xl">💰</span>
                    </div>
                </div>
                <div class="bg-white p-4 rounded-xl shadow-md border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Actives</p>
                            <p class="text-2xl font-bold text-green-600">{{tauxRemises.filter(r => r.actif).length}}
                            </p>
                        </div>
                        <span class="text-3xl">✅</span>
                    </div>
                </div>
                <div class="bg-white p-4 rounded-xl shadow-md border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Pourcentages</p>
                            <p class="text-2xl font-bold text-purple-600">{{tauxRemises.filter(r => r.type_remise ===
                                'pourcentage').length}}</p>
                        </div>
                        <span class="text-3xl">📊</span>
                    </div>
                </div>
                <div class="bg-white p-4 rounded-xl shadow-md border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Montants Fixes</p>
                            <p class="text-2xl font-bold text-orange-600">{{tauxRemises.filter(r => r.type_remise ===
                                'montant_fixe').length}}</p>
                        </div>
                        <span class="text-3xl">💵</span>
                    </div>
                </div>
                <div class="bg-white p-4 rounded-xl shadow-md border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Par Quantité</p>
                            <p class="text-2xl font-bold text-indigo-600">{{tauxRemises.filter(r => r.type_remise ===
                                'quantite').length}}</p>
                        </div>
                        <span class="text-3xl">📦</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tableau des taux de remise -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gradient-to-r from-green-600 to-blue-600 text-white">
                        <tr>
                            <th class="px-6 py-4 text-left font-semibold">Code</th>
                            <th class="px-6 py-4 text-left font-semibold">Libellé</th>
                            <th class="px-6 py-4 text-left font-semibold">Type</th>
                            <th class="px-6 py-4 text-left font-semibold">Taux</th>
                            <th class="px-6 py-4 text-left font-semibold">Catégorie Client</th>
                            <th class="px-6 py-4 text-left font-semibold">Statut</th>
                            <th class="px-6 py-4 text-left font-semibold">Validité</th>
                            <th class="px-6 py-4 text-center font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr v-for="remise in tauxRemises" :key="remise.id"
                            class="hover:bg-green-50 transition-colors duration-200">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-green-600 font-bold text-lg">{{ remise.code }}</span>
                                    <span
                                        class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded-full">Remise</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div>
                                    <div class="font-semibold text-gray-800">{{ remise.libelle }}</div>
                                    <div v-if="remise.description" class="text-sm text-gray-500 max-w-xs truncate">
                                        {{ remise.description }}
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span :class="getTypeRemiseClass(remise.type_remise)"
                                    class="px-3 py-1 rounded-full text-xs font-medium">
                                    {{ getTypeRemiseLabel(remise.type_remise) }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-mono text-lg font-bold text-green-600">
                                    {{ getMontantRemiseFormate(remise) }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span :class="getCategorieClientClass(remise.categorie_client)"
                                    class="px-3 py-1 rounded-full text-xs font-medium">
                                    {{ getCategorieClientLabel(remise.categorie_client) }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span :class="getStatutClass(remise)"
                                    class="px-3 py-1 rounded-full text-xs font-medium">
                                    {{ getStatutLabel(remise) }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-600">
                                    <div v-if="remise.date_debut || remise.date_fin">
                                        <div v-if="remise.date_debut">Début: {{ formatDate(remise.date_debut) }}</div>
                                        <div v-if="remise.date_fin">Fin: {{ formatDate(remise.date_fin) }}</div>
                                    </div>
                                    <div v-else class="text-green-600">Permanente</div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    <button @click="ouvrirFormulaire('edition', remise)"
                                        class="flex items-center gap-1 px-3 py-1 bg-blue-500 hover:bg-blue-600 text-white rounded-lg text-sm transition-colors duration-200">
                                        <span>✏️</span> Modifier
                                    </button>
                                    <button @click="toggleStatut(remise.id)" :class="[
                                        'flex items-center gap-1 px-3 py-1 rounded-lg text-sm transition-colors duration-200',
                                        remise.actif
                                            ? 'bg-orange-500 hover:bg-orange-600 text-white'
                                            : 'bg-green-500 hover:bg-green-600 text-white'
                                    ]">
                                        <span>{{ remise.actif ? '🔴' : '✅' }}</span>
                                        {{ remise.actif ? 'Désactiver' : 'Activer' }}
                                    </button>
                                    <button @click="supprimerRemise(remise.id)"
                                        class="flex items-center gap-1 px-3 py-1 bg-red-500 hover:bg-red-600 text-white rounded-lg text-sm transition-colors duration-200">
                                        <span>🗑️</span> Supprimer
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal du formulaire -->
        <div v-if="showModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
                <!-- En-tête du modal -->
                <div class="sticky top-0 bg-gradient-to-r from-green-600 to-blue-600 text-white p-6 rounded-t-2xl">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-bold flex items-center gap-3">
                            <span v-if="formMode === 'add'">🆕 Nouveau taux de remise</span>
                            <span v-else>✏️ Modifier taux de remise</span>
                        </h2>
                        <button @click="fermerModal" class="text-white hover:text-gray-200 text-2xl">
                            ✕
                        </button>
                    </div>
                </div>

                <!-- Contenu du formulaire -->
                <div class="p-6">
                    <!-- Indicateur des champs obligatoires -->
                    <div class="mb-6 p-4 bg-yellow-50 border border-yellow-200 rounded-xl">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="text-yellow-600 font-bold">⚠️</span>
                            <span class="text-yellow-800 font-medium">Champs obligatoires</span>
                        </div>
                        <p class="text-sm text-yellow-700">
                            Les champs marqués d'un <span class="text-red-500 font-bold">*</span> sont obligatoires.
                        </p>
                    </div>

                    <form @submit.prevent="enregistrer" class="space-y-6">
                        <!-- Section Informations de Base -->
                        <div class="bg-white border border-gray-200 rounded-xl p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">📋 Informations de Base</h3>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">
                                        Code <span class="text-red-500 font-bold">*</span>
                                    </label>
                                    <input v-model="form.code" type="text" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200 font-mono"
                                        placeholder="REM001" maxlength="20" />
                                    <p class="text-xs text-gray-500 mt-1">Code unique de la remise</p>
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">
                                        Libellé <span class="text-red-500 font-bold">*</span>
                                    </label>
                                    <input v-model="form.libelle" type="text" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200"
                                        placeholder="Remise fidélité" />
                                    <p class="text-xs text-gray-500 mt-1">Nom de la remise</p>
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">
                                        Type de Remise <span class="text-red-500 font-bold">*</span>
                                    </label>
                                    <select v-model="form.type_remise" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200">
                                        <option value="">Sélectionner un type</option>
                                        <option value="pourcentage">📊 Pourcentage (%)</option>
                                        <option value="montant_fixe">💵 Montant fixe (FCFA)</option>
                                        <option value="quantite">📦 Par quantité (FCFA/unité)</option>
                                    </select>
                                    <p class="text-xs text-gray-500 mt-1">Type de calcul de la remise</p>
                                </div>
                            </div>
                            <div class="mt-6">
                                <label class="block mb-2 text-gray-700 font-medium">Description</label>
                                <textarea v-model="form.description" rows="3"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200"
                                    placeholder="Description détaillée de la remise..."></textarea>
                            </div>
                        </div>

                        <!-- Section Configuration de la Remise -->
                        <div class="bg-gradient-to-r from-green-50 to-blue-50 border border-green-200 rounded-xl p-6">
                            <h3 class="text-lg font-semibold text-green-800 mb-4">💰 Configuration de la Remise</h3>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div>
                                    <label class="block mb-2 text-green-700 font-medium">
                                        Taux de Remise <span class="text-red-500 font-bold">*</span>
                                    </label>
                                    <input v-model="form.taux_remise" type="number" step="0.01" min="0" required
                                        class="w-full px-4 py-2 border border-green-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200"
                                        :placeholder="getPlaceholderTaux()" />
                                    <p class="text-xs text-green-600 mt-1">{{ getPlaceholderTaux() }}</p>
                                </div>
                                <div>
                                    <label class="block mb-2 text-green-700 font-medium">
                                        Catégorie Client <span class="text-red-500 font-bold">*</span>
                                    </label>
                                    <select v-model="form.categorie_client" required
                                        class="w-full px-4 py-2 border border-green-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200">
                                        <option value="">Sélectionner une catégorie</option>
                                        <option value="particulier">👤 Particulier</option>
                                        <option value="professionnel">🏢 Professionnel</option>
                                        <option value="gros_client">💼 Gros Client</option>
                                        <option value="distributeur">🚚 Distributeur</option>
                                        <option value="tous">🌍 Tous les clients</option>
                                    </select>
                                    <p class="text-xs text-green-600 mt-1">Catégorie de clients éligibles</p>
                                </div>
                                <div>
                                    <label class="block mb-2 text-green-700 font-medium">Statut</label>
                                    <div class="flex items-center gap-3 mt-2">
                                        <label class="flex items-center gap-2">
                                            <input v-model="form.actif" type="checkbox" class="rounded text-green-600"
                                                :checked="form.actif" />
                                            <span class="text-sm font-medium">Actif</span>
                                        </label>
                                    </div>
                                    <p class="text-xs text-green-600 mt-1">Activer ou désactiver la remise</p>
                                </div>
                            </div>
                        </div>

                        <!-- Section Conditions d'Application -->
                        <div class="bg-white border border-gray-200 rounded-xl p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">📊 Conditions d'Application</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Montant Minimum (FCFA)</label>
                                    <input v-model="form.montant_minimum" type="number" step="0.01" min="0"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200"
                                        placeholder="0.00" />
                                    <p class="text-xs text-gray-500 mt-1">Montant minimum pour appliquer la remise</p>
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Montant Maximum (FCFA)</label>
                                    <input v-model="form.montant_maximum" type="number" step="0.01" min="0"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200"
                                        placeholder="0.00" />
                                    <p class="text-xs text-gray-500 mt-1">Montant maximum pour appliquer la remise</p>
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Quantité Minimum</label>
                                    <input v-model="form.quantite_minimum" type="number" min="0"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200"
                                        placeholder="0" />
                                    <p class="text-xs text-gray-500 mt-1">Quantité minimum pour appliquer la remise</p>
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Quantité Maximum</label>
                                    <input v-model="form.quantite_maximum" type="number" min="0"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200"
                                        placeholder="0" />
                                    <p class="text-xs text-gray-500 mt-1">Quantité maximum pour appliquer la remise</p>
                                </div>
                            </div>
                        </div>

                        <!-- Section Période de Validité -->
                        <div class="bg-white border border-gray-200 rounded-xl p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">📅 Période de Validité</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Date de Début</label>
                                    <input v-model="form.date_debut" type="date"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200" />
                                    <p class="text-xs text-gray-500 mt-1">Date de début de validité (optionnel)</p>
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Date de Fin</label>
                                    <input v-model="form.date_fin" type="date"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200" />
                                    <p class="text-xs text-gray-500 mt-1">Date de fin de validité (optionnel)</p>
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations Complémentaires -->
                        <div class="bg-white border border-gray-200 rounded-xl p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">📝 Informations Complémentaires</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Compte Comptable</label>
                                    <input v-model="form.compte_comptable" type="text"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200 font-mono"
                                        placeholder="709" maxlength="20" />
                                    <p class="text-xs text-gray-500 mt-1">Compte comptable pour la remise</p>
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Cumulable</label>
                                    <div class="flex items-center gap-3 mt-2">
                                        <label class="flex items-center gap-2">
                                            <input v-model="form.cumulable" type="checkbox"
                                                class="rounded text-green-600" :checked="form.cumulable" />
                                            <span class="text-sm font-medium">Autoriser le cumul</span>
                                        </label>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">Permettre l'application avec d'autres remises
                                    </p>
                                </div>
                            </div>
                            <div class="mt-6">
                                <label class="block mb-2 text-gray-700 font-medium">Notes</label>
                                <textarea v-model="form.notes" rows="3"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200"
                                    placeholder="Notes et commentaires..."></textarea>
                            </div>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="flex justify-end gap-4 pt-6 border-t border-gray-200">
                            <button type="button" @click="fermerModal"
                                class="px-6 py-3 rounded-xl bg-gray-200 hover:bg-gray-300 text-gray-700 transition-all duration-200 font-medium">
                                Annuler
                            </button>
                            <button type="submit"
                                class="px-8 py-3 rounded-xl bg-green-600 hover:bg-green-700 text-white font-semibold shadow-lg transition-all duration-200">
                                {{ formMode === 'add' ? 'Enregistrer' : 'Mettre à jour' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import axiosInstance from '@/lib/axios'
import { getDownloadUrl } from '@/utils/url';

const tauxRemises = ref([])
const showModal = ref(false)
const selectedRemise = ref(null)
const formMode = ref('add')

// Formulaire
const form = ref({
    code: '',
    libelle: '',
    description: '',
    type_remise: 'pourcentage',
    taux_remise: 0,
    categorie_client: 'tous',
    actif: true,
    date_debut: '',
    date_fin: '',
    montant_minimum: null,
    montant_maximum: null,
    quantite_minimum: null,
    quantite_maximum: null,
    cumulable: false,
    compte_comptable: '',
    notes: ''
})

// Fonctions utilitaires
const getTypeRemiseLabel = (type) => {
    const labels = {
        'pourcentage': '📊 Pourcentage',
        'montant_fixe': '💵 Montant Fixe',
        'quantite': '📦 Par Quantité'
    }
    return labels[type] || type
}

const getTypeRemiseClass = (type) => {
    const classes = {
        'pourcentage': 'bg-blue-100 text-blue-800',
        'montant_fixe': 'bg-green-100 text-green-800',
        'quantite': 'bg-purple-100 text-purple-800'
    }
    return classes[type] || 'bg-gray-100 text-gray-800'
}

const getCategorieClientLabel = (categorie) => {
    const labels = {
        'particulier': '👤 Particulier',
        'professionnel': '🏢 Professionnel',
        'gros_client': '💼 Gros Client',
        'distributeur': '🚚 Distributeur',
        'tous': '🌍 Tous'
    }
    return labels[categorie] || categorie
}

const getCategorieClientClass = (categorie) => {
    const classes = {
        'particulier': 'bg-blue-100 text-blue-800',
        'professionnel': 'bg-green-100 text-green-800',
        'gros_client': 'bg-purple-100 text-purple-800',
        'distributeur': 'bg-orange-100 text-orange-800',
        'tous': 'bg-gray-100 text-gray-800'
    }
    return classes[categorie] || 'bg-gray-100 text-gray-800'
}

const getStatutLabel = (remise) => {
    if (!remise.actif) return '🔴 Inactif'

    const now = new Date()
    if (remise.date_debut && new Date(remise.date_debut) > now) {
        return '⏳ En attente'
    }
    if (remise.date_fin && new Date(remise.date_fin) < now) {
        return '⏰ Expiré'
    }
    return '✅ Actif'
}

const getStatutClass = (remise) => {
    if (!remise.actif) return 'bg-red-100 text-red-800'

    const now = new Date()
    if (remise.date_debut && new Date(remise.date_debut) > now) {
        return 'bg-yellow-100 text-yellow-800'
    }
    if (remise.date_fin && new Date(remise.date_fin) < now) {
        return 'bg-orange-100 text-orange-800'
    }
    return 'bg-green-100 text-green-800'
}

const getMontantRemiseFormate = (remise) => {
    switch (remise.type_remise) {
        case 'pourcentage':
            return remise.taux_remise + '%'
        case 'montant_fixe':
            return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XOF' }).format(remise.taux_remise)
        case 'quantite':
            return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XOF' }).format(remise.taux_remise) + '/unité'
        default:
            return remise.taux_remise
    }
}

const getPlaceholderTaux = () => {
    switch (form.value.type_remise) {
        case 'pourcentage':
            return 'Ex: 10.00 (pour 10%)'
        case 'montant_fixe':
            return 'Ex: 5000.00 (en FCFA)'
        case 'quantite':
            return 'Ex: 1000.00 (FCFA/unité)'
        default:
            return 'Taux de remise'
    }
}

const formatDate = (dateString) => {
    if (!dateString) return ''
    return new Date(dateString).toLocaleDateString('fr-FR')
}

// Chargement des taux de remise
const chargerTauxRemises = async () => {
    try {
        const response = await axiosInstance.get('/remises')
        tauxRemises.value = response.data
    } catch (error) {
        console.error('Erreur lors du chargement des taux de remise:', error)
    }
}

// Ouverture du formulaire
const ouvrirFormulaire = (mode, remise = null) => {
    formMode.value = mode
    selectedRemise.value = remise

    if (mode === 'edition' && remise) {
        form.value = { ...remise }
    } else {
        // Réinitialiser le formulaire pour un nouvel ajout
        form.value = {
            code: '',
            libelle: '',
            description: '',
            type_remise: 'pourcentage',
            taux_remise: 0,
            categorie_client: 'tous',
            actif: true,
            date_debut: '',
            date_fin: '',
            montant_minimum: null,
            montant_maximum: null,
            quantite_minimum: null,
            quantite_maximum: null,
            cumulable: false,
            compte_comptable: '',
            notes: ''
        }
    }

    showModal.value = true
}

// Fermeture du modal
const fermerModal = () => {
    showModal.value = false
    selectedRemise.value = null
}

// Validation du formulaire
const validerFormulaire = () => {
    const erreurs = []

    // Champs obligatoires
    if (!form.value.code || form.value.code.trim() === '') {
        erreurs.push('Le code est obligatoire')
    }

    if (!form.value.libelle || form.value.libelle.trim() === '') {
        erreurs.push('Le libellé est obligatoire')
    }

    if (!form.value.type_remise || form.value.type_remise === '') {
        erreurs.push('Le type de remise est obligatoire')
    }

    if (!form.value.taux_remise || form.value.taux_remise <= 0) {
        erreurs.push('Le taux de remise doit être supérieur à 0')
    }

    if (!form.value.categorie_client || form.value.categorie_client === '') {
        erreurs.push('La catégorie client est obligatoire')
    }

    // Validation des dates
    if (form.value.date_debut && form.value.date_fin && form.value.date_debut > form.value.date_fin) {
        erreurs.push('La date de fin doit être postérieure à la date de début')
    }

    // Validation des montants
    if (form.value.montant_minimum && form.value.montant_maximum && form.value.montant_minimum > form.value.montant_maximum) {
        erreurs.push('Le montant maximum doit être supérieur au montant minimum')
    }

    // Validation des quantités
    if (form.value.quantite_minimum && form.value.quantite_maximum && form.value.quantite_minimum > form.value.quantite_maximum) {
        erreurs.push('La quantité maximum doit être supérieure à la quantité minimum')
    }

    return erreurs
}

// Enregistrement
const enregistrer = async () => {
    try {
        // Validation côté client
        const erreurs = validerFormulaire()
        if (erreurs.length > 0) {
            alert('Erreurs de validation:\n' + erreurs.join('\n'))
            return
        }

        // Préparation des données
        const donnees = {
            ...form.value,
            // Conversion des valeurs numériques
            taux_remise: parseFloat(form.value.taux_remise) || 0,
            montant_minimum: form.value.montant_minimum ? parseFloat(form.value.montant_minimum) : null,
            montant_maximum: form.value.montant_maximum ? parseFloat(form.value.montant_maximum) : null,
            quantite_minimum: form.value.quantite_minimum ? parseInt(form.value.quantite_minimum) : null,
            quantite_maximum: form.value.quantite_maximum ? parseInt(form.value.quantite_maximum) : null
        }

        if (formMode.value === 'add') {
            await axiosInstance.post('/remises', donnees)
        } else if (formMode.value === 'edition') {
            await axiosInstance.put(`/remises/${selectedRemise.value.id}`, donnees)
        }

        fermerModal()
        chargerTauxRemises()
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error)
        if (error.response && error.response.data && error.response.data.message) {
            alert('Erreur: ' + error.response.data.message)
        } else {
            alert('Erreur lors de la sauvegarde du taux de remise.')
        }
    }
}

// Toggle statut
const toggleStatut = async (id) => {
    try {
        await axiosInstance.patch(`/remises/${id}/toggle-statut`)
        chargerTauxRemises()
    } catch (error) {
        console.error('Erreur lors du changement de statut:', error)
        alert('Erreur lors du changement de statut.')
    }
}

// Suppression
const supprimerRemise = async (id) => {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce taux de remise ?')) {
        try {
            await axiosInstance.delete(`/remises/${id}`)
            chargerTauxRemises()
        } catch (error) {
            console.error('Erreur lors de la suppression:', error)
            alert('Erreur lors de la suppression du taux de remise.')
        }
    }
}

// Export
const exporter = (format) => {
    window.open(getDownloadUrl(`/export/remises.${format}`), '_blank')
}

// Initialisation
onMounted(chargerTauxRemises)
</script>

<style scoped>
/* Styles personnalisés si nécessaire */
</style>
