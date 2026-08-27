<template>
    <div class="max-w-7xl mx-auto p-6 bg-gray-50 min-h-screen">
        <h1 class="text-3xl font-bold text-blue-700 mb-6">📦 Gestion Magasiniers</h1>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                <div class="text-2xl font-bold text-blue-600">{{ stats.total_magasiniers }}</div>
                <div class="text-sm text-blue-700">Total magasiniers</div>
            </div>
            <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                <div class="text-2xl font-bold text-green-600">{{ stats.magasiniers_actifs }}</div>
                <div class="text-sm text-green-700">Magasiniers actifs</div>
            </div>
            <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
                <div class="text-2xl font-bold text-purple-600">{{ stats.superviseurs }}</div>
                <div class="text-sm text-purple-700">Superviseurs</div>
            </div>
            <div class="bg-orange-50 p-4 rounded-lg border border-orange-200">
                <div class="text-2xl font-bold text-orange-600">{{ stats.agences_associees }}</div>
                <div class="text-sm text-orange-700">Agences associées</div>
            </div>
        </div>

        <!-- Liste des magasiniers -->
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-lg font-semibold text-blue-700">📦 Liste des Magasiniers</h3>
                <button @click="ouvrirModalMagasinier()"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded transition">
                    ➕ Ajouter magasinier
                </button>
            </div>

            <!-- Filtres -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">🔍 Recherche</label>
                    <input type="text" v-model="filtres.recherche" class="input" placeholder="Nom, prénom..." />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">📊 Statut</label>
                    <select v-model="filtres.statut" class="input">
                        <option value="">Tous les statuts</option>
                        <option value="actif">Actif</option>
                        <option value="inactif">Inactif</option>
                        <option value="suspendu">Suspendu</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">🏦 Agence</label>
                    <select v-model="filtres.agence_id" class="input">
                        <option value="">Toutes les agences</option>
                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                            {{ agence.libelle || agence.nom }}
                        </option>
                    </select>
                </div>
            </div>

            <!-- Tableau des magasiniers -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Magasinier</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Agence</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Rôle</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr v-for="magasinier in magasiniers" :key="magasinier.id" class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div
                                            class="h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center">
                                            <span class="text-blue-600 font-semibold">{{ magasinier.initials }}</span>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">{{ magasinier.nom_complet }}
                                        </div>
                                        <div class="text-sm text-gray-500">{{ magasinier.email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ magasinier.agence }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getRoleClass(magasinier.role)"
                                    class="px-2 py-1 text-xs font-medium rounded-full">
                                    {{ magasinier.role }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getStatutClass(magasinier.statut)"
                                    class="px-2 py-1 text-xs font-medium rounded-full">
                                    {{ magasinier.statut }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button @click="ouvrirModalMotDePasse(magasinier)"
                                    class="text-yellow-600 hover:text-yellow-900 mr-3"
                                    title="Réinitialiser le mot de passe">🔑</button>
                                <button @click="editerMagasinier(magasinier)"
                                    class="text-blue-600 hover:text-blue-900 mr-3"
                                    title="Modifier">✏️</button>
                                <button @click="voirDetails(magasinier)"
                                    class="text-green-600 hover:text-green-900 mr-3"
                                    title="Voir détails">👁️</button>
                                <button @click="suspendreMagasinier(magasinier)"
                                    class="text-orange-600 hover:text-orange-900 mr-3"
                                    title="Suspendre">⏸️</button>
                                <button @click="supprimerMagasinier(magasinier)"
                                    class="text-red-600 hover:text-red-900"
                                    title="Supprimer">🗑️</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal pour créer/modifier un magasinier -->
        <div v-if="modalMagasinierOuvert" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-2xl max-w-3xl w-full max-h-[95vh] overflow-y-auto">
                <!-- En-tête du modal -->
                <div class="sticky top-0 bg-gradient-to-r from-blue-600 to-blue-700 text-white p-6 rounded-t-xl">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="bg-white bg-opacity-20 rounded-lg p-2">
                                <span class="text-2xl">📦</span>
                            </div>
                            <div>
                                <h3 class="text-2xl font-bold">{{ modeEdition ? 'Modifier' : 'Ajouter' }} un Magasinier</h3>
                                <p class="text-blue-100 text-sm mt-1">{{ modeEdition ? 'Modifiez les informations du magasinier' : 'Remplissez les informations pour créer un nouveau magasinier' }}</p>
                            </div>
                        </div>
                        <button @click="fermerModalMagasinier" 
                            class="text-white hover:bg-white hover:bg-opacity-20 rounded-lg p-2 transition-colors">
                            <span class="text-2xl">✕</span>
                        </button>
                    </div>
                </div>

                <!-- Corps du formulaire -->
                <form @submit.prevent="sauvegarderMagasinier" class="p-6 space-y-6">
                    <!-- Section Informations personnelles -->
                    <div class="bg-gray-50 rounded-lg p-5 border border-gray-200">
                        <h4 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                            <span class="text-xl">👤</span>
                            <span>Informations Personnelles</span>
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                                    <span>Nom</span>
                                    <span class="text-red-500">*</span>
                                </label>
                                <input 
                                    type="text" 
                                    v-model="formMagasinier.nom" 
                                    required 
                                    placeholder="Entrez le nom"
                                    class="input-modern" 
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                                    <span>Prénom</span>
                                    <span class="text-red-500">*</span>
                                </label>
                                <input 
                                    type="text" 
                                    v-model="formMagasinier.prenom" 
                                    required 
                                    placeholder="Entrez le prénom"
                                    class="input-modern" 
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Section Contact -->
                    <div class="bg-gray-50 rounded-lg p-5 border border-gray-200">
                        <h4 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                            <span class="text-xl">📧</span>
                            <span>Informations de Contact</span>
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                                    <span>📧 Email</span>
                                    <span class="text-red-500">*</span>
                                </label>
                                <input 
                                    type="email" 
                                    v-model="formMagasinier.email" 
                                    required
                                    placeholder="exemple@exsafe.cm"
                                    class="input-modern" 
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                                    <span>📱 Téléphone</span>
                                </label>
                                <input 
                                    type="text" 
                                    v-model="formMagasinier.telephone" 
                                    placeholder="+237 6XX XXX XXX"
                                    class="input-modern" 
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Section Informations professionnelles -->
                    <div class="bg-gray-50 rounded-lg p-5 border border-gray-200">
                        <h4 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                            <span class="text-xl">💼</span>
                            <span>Informations Professionnelles</span>
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                                    <span>🆔 Matricule</span>
                                </label>
                                <input 
                                    type="text" 
                                    v-model="formMagasinier.matricule" 
                                    placeholder="Ex: MAG-001"
                                    class="input-modern" 
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                                    <span>🏢 Agence</span>
                                    <span class="text-red-500">*</span>
                                </label>
                                <select v-model="formMagasinier.agence_id" required class="input-modern">
                                    <option value="">Sélectionner une agence</option>
                                    <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                        {{ agence.libelle || agence.nom }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                                    <span>📊 Statut</span>
                                </label>
                                <select v-model="formMagasinier.statut" class="input-modern">
                                    <option value="actif">✅ Actif</option>
                                    <option value="inactif">❌ Inactif</option>
                                    <option value="suspendu">⏸️ Suspendu</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                                    <span>🎭 Rôle</span>
                                </label>
                                <select v-model="formMagasinier.role" class="input-modern">
                                    <option value="magasinier">📦 Magasinier</option>
                                    <option value="superviseur">👨‍💼 Superviseur</option>
                                    <option value="chef_magasin">👔 Chef Magasin</option>
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                                    <span>📅 Date d'affectation</span>
                                    <span class="text-red-500">*</span>
                                </label>
                                <input 
                                    type="date" 
                                    v-model="formMagasinier.date_affectation" 
                                    required 
                                    class="input-modern" 
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Section Notes -->
                    <div class="bg-gray-50 rounded-lg p-5 border border-gray-200">
                        <h4 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                            <span class="text-xl">📝</span>
                            <span>Notes Complémentaires</span>
                        </h4>
                        <textarea 
                            v-model="formMagasinier.notes" 
                            rows="4" 
                            placeholder="Ajoutez des notes ou commentaires sur ce magasinier..."
                            class="input-modern resize-none"
                        ></textarea>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex justify-end gap-3 pt-4 border-t border-gray-200">
                        <button 
                            type="button" 
                            @click="fermerModalMagasinier"
                            class="px-6 py-3 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors font-medium flex items-center gap-2">
                            <span>✕</span>
                            <span>Annuler</span>
                        </button>
                        <button 
                            type="submit"
                            class="px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-lg hover:from-blue-700 hover:to-blue-800 transition-all font-medium shadow-lg hover:shadow-xl flex items-center gap-2">
                            <span>{{ modeEdition ? '💾' : '➕' }}</span>
                            <span>{{ modeEdition ? 'Modifier' : 'Enregistrer' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de réinitialisation de mot de passe -->
        <PasswordResetModal
            :show="showPasswordModal"
            :user="currentUserForPassword"
            user-type="magasinier"
            @close="showPasswordModal = false"
            @success="handlePasswordSuccess"
        />

        <!-- Notification -->
        <div v-if="notification.visible"
            :class="[
                'fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50',
                notification.type === 'success' ? 'bg-green-500 text-white' : '',
                notification.type === 'error' ? 'bg-red-500 text-white' : '',
                notification.type === 'warning' ? 'bg-yellow-500 text-white' : '',
                notification.type === 'info' ? 'bg-blue-500 text-white' : '',
            ]">
            {{ notification.message }}
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted, watch } from 'vue'
import axiosInstance from '@/lib/axios'
import PasswordResetModal from '../shared/PasswordResetModal.vue'

// État réactif
const modalMagasinierOuvert = ref(false)
const modeEdition = ref(false)
const notification = ref({ visible: false, message: '', type: 'success' as 'success' | 'error' | 'warning' | 'info' })
const modalDetailsOuvert = ref(false)
const magasinierDetails = ref(null)

// Variables pour la gestion des mots de passe
const showPasswordModal = ref(false)
const currentUserForPassword = ref(null)

// Données
const magasiniers = ref([])
const agences = ref([])

// Filtres
const filtres = reactive({
    recherche: '',
    statut: '',
    agence_id: '',
    role: ''
})

// Statistiques
const stats = reactive({
    total_magasiniers: 0,
    magasiniers_actifs: 0,
    superviseurs: 0,
    agences_associees: 0
})

// Formulaires
const formMagasinier = reactive({
    id: null,
    nom: '',
    prenom: '',
    email: '',
    telephone: '',
    matricule: '',
    agence_id: '',
    statut: 'actif',
    role: 'magasinier',
    date_affectation: new Date().toISOString().split('T')[0],
    notes: ''
})

// Méthodes
const getRoleClass = (role: string) => {
    switch (role) {
        case 'magasinier':
            return 'bg-blue-100 text-blue-800'
        case 'superviseur':
            return 'bg-green-100 text-green-800'
        case 'chef_magasin':
            return 'bg-purple-100 text-purple-800'
        default:
            return 'bg-gray-100 text-gray-800'
    }
}

const getStatutClass = (statut: string) => {
    switch (statut) {
        case 'actif':
            return 'bg-green-100 text-green-800'
        case 'inactif':
            return 'bg-red-100 text-red-800'
        case 'suspendu':
            return 'bg-yellow-100 text-yellow-800'
        default:
            return 'bg-gray-100 text-gray-800'
    }
}

const formatDateForInput = (dateString: string | null | undefined): string => {
    if (!dateString) return ''
    if (/^\d{4}-\d{2}-\d{2}$/.test(dateString)) {
        return dateString
    }
    if (/^\d{2}\/\d{2}\/\d{4}$/.test(dateString)) {
        const [day, month, year] = dateString.split('/')
        return `${year}-${month}-${day}`
    }
    try {
        const date = new Date(dateString)
        if (!isNaN(date.getTime())) {
            return date.toISOString().split('T')[0]
        }
    } catch (e) {
        // Ignorer les erreurs de parsing
    }
    return ''
}

const ouvrirModalMagasinier = (magasinier = null) => {
    if (magasinier) {
        Object.assign(formMagasinier, {
            id: magasinier.id,
            nom: magasinier.nom,
            prenom: magasinier.prenom,
            email: magasinier.email,
            telephone: magasinier.telephone,
            matricule: magasinier.matricule,
            agence_id: magasinier.agence_id,
            statut: magasinier.statut,
            role: magasinier.role,
            date_affectation: formatDateForInput(magasinier.date_affectation),
            notes: magasinier.notes
        })
        modeEdition.value = true
    } else {
        Object.assign(formMagasinier, {
            id: null,
            nom: '',
            prenom: '',
            email: '',
            telephone: '',
            matricule: '',
            agence_id: '',
            statut: 'actif',
            role: 'magasinier',
            date_affectation: new Date().toISOString().split('T')[0],
            notes: ''
        })
        modeEdition.value = false
    }
    modalMagasinierOuvert.value = true
}

const fermerModalMagasinier = () => {
    modalMagasinierOuvert.value = false
    modeEdition.value = false
}

const afficherNotification = (message: string, type: 'success' | 'error' | 'warning' | 'info' = 'success') => {
    notification.value = { visible: true, message, type }
    setTimeout(() => {
        notification.value.visible = false
    }, 3000)
}

const sauvegarderMagasinier = async () => {
    try {
        if (modeEdition.value) {
            await axiosInstance.put(`/magasiniers/${formMagasinier.id}`, formMagasinier)
        } else {
            await axiosInstance.post('/magasiniers', formMagasinier)
        }
        fermerModalMagasinier()
        await chargerDonnees()
        afficherNotification(
            modeEdition.value ? '✅ Magasinier modifié avec succès!' : '✅ Magasinier enregistré avec succès!',
            'success'
        )
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error)
        afficherNotification('❌ Erreur lors de la sauvegarde du magasinier', 'error')
    }
}

const editerMagasinier = (magasinier: any) => {
    ouvrirModalMagasinier(magasinier)
}

const voirDetails = (magasinier: any) => {
    magasinierDetails.value = magasinier
    modalDetailsOuvert.value = true
}

const suspendreMagasinier = async (magasinier: any) => {
    try {
        await axiosInstance.put(`/magasiniers/${magasinier.id}/suspendre`)
        await chargerDonnees()
        afficherNotification('⏸️ Magasinier suspendu avec succès!', 'warning')
    } catch (error) {
        console.error('Erreur lors de la suspension:', error)
        afficherNotification('❌ Erreur lors de la suspension', 'error')
    }
}

const supprimerMagasinier = async (magasinier: any) => {
    if (!confirm(`Êtes-vous sûr de vouloir supprimer ${magasinier.nom_complet} ?`)) {
        return
    }
    try {
        await axiosInstance.delete(`/magasiniers/${magasinier.id}`)
        await chargerDonnees()
        afficherNotification('🗑️ Magasinier supprimé avec succès!', 'success')
    } catch (error) {
        console.error('Erreur lors de la suppression:', error)
        afficherNotification('❌ Erreur lors de la suppression du magasinier', 'error')
    }
}

const chargerDonnees = async () => {
    try {
        const params = new URLSearchParams()
        if (filtres.recherche) params.append('recherche', filtres.recherche)
        if (filtres.statut) params.append('statut', filtres.statut)
        if (filtres.agence_id) params.append('agence_id', filtres.agence_id)
        if (filtres.role) params.append('role', filtres.role)

        const magasiniersRes = await axiosInstance.get(`/magasiniers?${params.toString()}`)
        magasiniers.value = magasiniersRes.data

        const agencesRes = await axiosInstance.get('/agences')
        agences.value = agencesRes.data

        const statsRes = await axiosInstance.get('/magasiniers/statistiques')
        Object.assign(stats, statsRes.data)
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error)
        afficherNotification('❌ Erreur lors du chargement des données', 'error')
    }
}

const ouvrirModalMotDePasse = (magasinier) => {
    currentUserForPassword.value = magasinier
    showPasswordModal.value = true
}

const handlePasswordSuccess = (data) => {
    alert(`✅ Mot de passe réinitialisé avec succès pour ${data.user.name}\n\nNouveau mot de passe : ${data.password}\n\n(Le mot de passe a été copié dans le presse-papier)`)
    showPasswordModal.value = false
}

watch(filtres, () => {
    chargerDonnees()
}, { deep: true })

onMounted(async () => {
    await chargerDonnees()
})
</script>

<style scoped>
.input-modern {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 2px solid #d1d5db;
    border-radius: 0.5rem;
    box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    background-color: white;
    transition: all 0.2s;
    font-size: 0.875rem;
    line-height: 1.25rem;
}

.input-modern:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.input-modern:hover {
    border-color: #9ca3af;
}

.input-modern::placeholder {
    color: #9ca3af;
}

select.input-modern {
    cursor: pointer;
}

textarea.input-modern {
    min-height: 100px;
    resize: vertical;
}
</style>

