<template>
    <div class="p-6 bg-gradient-to-br from-indigo-50 to-purple-50 min-h-screen">
        <!-- En-tête avec titre et actions -->
        <div class="mb-8">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-800 mb-2">👤 Gestion des Autres Utilisateurs</h1>
                    <p class="text-gray-600">Gérez les utilisateurs avec des rôles personnalisés</p>
                </div>

                <div class="flex items-center gap-4">
                    <!-- Bouton nouveau utilisateur -->
                    <button @click="ouvrirFormulaire('add')"
                        class="flex items-center gap-2 px-6 py-3 bg-indigo-500 hover:bg-indigo-600 text-white rounded-lg shadow-lg transition-all duration-200 font-semibold">
                        <span>➕</span> Nouvel Utilisateur
                    </button>
                </div>
            </div>

            <!-- Statistiques rapides -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-white p-4 rounded-xl shadow-md border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Utilisateurs</p>
                            <p class="text-2xl font-bold text-indigo-600">{{ utilisateurs.length }}</p>
                        </div>
                        <span class="text-3xl">👥</span>
                    </div>
                </div>
                <div class="bg-white p-4 rounded-xl shadow-md border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Rôles Distincts</p>
                            <p class="text-2xl font-bold text-purple-600">{{ rolesUniques.length }}</p>
                        </div>
                        <span class="text-3xl">🎭</span>
                    </div>
                </div>
                <div class="bg-white p-4 rounded-xl shadow-md border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Créés ce mois</p>
                            <p class="text-2xl font-bold text-green-600">{{ utilisateursCeMois }}</p>
                        </div>
                        <span class="text-3xl">📅</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tableau des utilisateurs -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gradient-to-r from-indigo-600 to-purple-600 text-white">
                        <tr>
                            <th class="px-6 py-4 text-left font-semibold">Nom</th>
                            <th class="px-6 py-4 text-left font-semibold">Email</th>
                            <th class="px-6 py-4 text-left font-semibold">Rôle</th>
                            <th class="px-6 py-4 text-left font-semibold">Date de création</th>
                            <th class="px-6 py-4 text-center font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr v-if="utilisateurs.length === 0">
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                <div class="flex flex-col items-center gap-3">
                                    <span class="text-5xl">📭</span>
                                    <p class="text-lg">Aucun utilisateur trouvé</p>
                                    <button @click="ouvrirFormulaire('add')"
                                        class="mt-2 px-4 py-2 bg-indigo-500 hover:bg-indigo-600 text-white rounded-lg">
                                        Créer le premier utilisateur
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-for="utilisateur in utilisateurs" :key="utilisateur.id"
                            class="hover:bg-indigo-50 transition-colors duration-200">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-800">{{ utilisateur.name }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-600">{{ utilisateur.email }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <span v-if="utilisateur.role"
                                    class="px-3 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-700">
                                    {{ utilisateur.role }}
                                </span>
                                <span v-else class="text-sm text-gray-400 italic">Aucun rôle</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-600">{{ formatDate(utilisateur.created_at) }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    <button @click="ouvrirFormulaire('edit', utilisateur)"
                                        class="px-3 py-1 bg-blue-500 hover:bg-blue-600 text-white rounded-lg text-sm transition-colors duration-200">
                                        ✏️ Modifier
                                    </button>
                                    <button @click="confirmerSuppression(utilisateur)"
                                        class="px-3 py-1 bg-red-500 hover:bg-red-600 text-white rounded-lg text-sm transition-colors duration-200">
                                        🗑️ Supprimer
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal formulaire -->
        <div v-if="afficherFormulaire"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <!-- En-tête du modal -->
                <div class="bg-gradient-to-r from-indigo-600 to-purple-600 text-white px-6 py-4 flex justify-between items-center sticky top-0">
                    <h2 class="text-2xl font-bold">
                        {{ modeFormulaire === 'add' ? '➕ Nouvel Utilisateur' : '✏️ Modifier Utilisateur' }}
                    </h2>
                    <button @click="fermerFormulaire"
                        class="text-white hover:bg-white hover:bg-opacity-20 rounded-full p-2 transition-all duration-200">
                        ✕
                    </button>
                </div>

                <!-- Corps du formulaire -->
                <form @submit.prevent="sauvegarderUtilisateur" class="p-6 space-y-6">
                    <!-- Nom -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Nom complet <span class="text-red-500">*</span>
                        </label>
                        <input v-model="formulaire.name" type="text" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all duration-200"
                            placeholder="Ex: Jean Dupont">
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Email <span class="text-red-500">*</span>
                        </label>
                        <input v-model="formulaire.email" type="email" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all duration-200"
                            placeholder="Ex: jean.dupont@entreprise.com">
                    </div>

                    <!-- Mot de passe -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Mot de passe <span v-if="modeFormulaire === 'add'" class="text-red-500">*</span>
                            <span v-else class="text-gray-500 text-xs">(Laisser vide pour ne pas changer)</span>
                        </label>
                        <input v-model="formulaire.password" type="password"
                            :required="modeFormulaire === 'add'"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all duration-200"
                            placeholder="Minimum 8 caractères">
                    </div>

                    <!-- Rôle avec autocomplétion -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Rôle
                        </label>
                        <div class="relative">
                            <input v-model="formulaire.role"
                                @input="filtrerRoles"
                                @focus="afficherSuggestionsRoles = true"
                                type="text"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all duration-200"
                                placeholder="Ex: Gestionnaire de stock, Responsable inventaire">

                            <!-- Suggestions de rôles -->
                            <div v-if="afficherSuggestionsRoles && rolesFiltres.length > 0"
                                class="absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-48 overflow-y-auto">
                                <button v-for="role in rolesFiltres" :key="role" type="button"
                                    @click="selectionnerRole(role)"
                                    class="w-full text-left px-4 py-2 hover:bg-indigo-50 transition-colors duration-200">
                                    <span class="text-purple-600">🎭</span> {{ role }}
                                </button>
                            </div>
                        </div>
                        <p class="mt-2 text-xs text-gray-500">
                            💡 Saisissez un nouveau rôle ou sélectionnez-en un existant
                        </p>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex gap-3 pt-4">
                        <button type="submit" :disabled="chargement"
                            class="flex-1 px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-semibold transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed">
                            <span v-if="!chargement">{{ modeFormulaire === 'add' ? '✅ Créer' : '💾 Enregistrer' }}</span>
                            <span v-else>⏳ Chargement...</span>
                        </button>
                        <button type="button" @click="fermerFormulaire"
                            class="px-6 py-3 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg font-semibold transition-all duration-200">
                            ❌ Annuler
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de confirmation de suppression -->
        <div v-if="afficherConfirmationSuppression"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
                <div class="text-center">
                    <div class="text-6xl mb-4">⚠️</div>
                    <h3 class="text-2xl font-bold text-gray-800 mb-2">Confirmer la suppression</h3>
                    <p class="text-gray-600 mb-6">
                        Êtes-vous sûr de vouloir supprimer l'utilisateur<br>
                        <strong class="text-red-600">{{ utilisateurASupprimer?.name }}</strong> ?<br>
                        Cette action est irréversible.
                    </p>
                    <div class="flex gap-3">
                        <button @click="supprimerUtilisateur"
                            class="flex-1 px-6 py-3 bg-red-600 hover:bg-red-700 text-white rounded-lg font-semibold transition-all duration-200">
                            🗑️ Supprimer
                        </button>
                        <button @click="annulerSuppression"
                            class="flex-1 px-6 py-3 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg font-semibold transition-all duration-200">
                            Annuler
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notification toast -->
        <div v-if="notification.afficher"
            :class="[
                'fixed bottom-6 right-6 px-6 py-4 rounded-lg shadow-lg transform transition-all duration-300 z-50',
                notification.type === 'success' ? 'bg-green-500' : 'bg-red-500',
                'text-white'
            ]">
            {{ notification.message }}
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import axiosInstance from '@/lib/axios';

// État
const utilisateurs = ref([]);
const rolesExistants = ref([]);
const afficherFormulaire = ref(false);
const afficherConfirmationSuppression = ref(false);
const afficherSuggestionsRoles = ref(false);
const modeFormulaire = ref('add'); // 'add' ou 'edit'
const chargement = ref(false);
const utilisateurASupprimer = ref(null);

const formulaire = ref({
    id: null,
    name: '',
    email: '',
    password: '',
    role: ''
});

const notification = ref({
    afficher: false,
    message: '',
    type: 'success'
});

// Computed
const rolesUniques = computed(() => {
    return [...new Set(utilisateurs.value.map(u => u.role).filter(Boolean))];
});

const utilisateursCeMois = computed(() => {
    const maintenant = new Date();
    const debutMois = new Date(maintenant.getFullYear(), maintenant.getMonth(), 1);
    return utilisateurs.value.filter(u => {
        const dateCreation = new Date(u.created_at);
        return dateCreation >= debutMois;
    }).length;
});

const rolesFiltres = computed(() => {
    if (!formulaire.value.role) return rolesExistants.value;
    const recherche = formulaire.value.role.toLowerCase();
    return rolesExistants.value.filter(role =>
        role.toLowerCase().includes(recherche)
    );
});

// Méthodes
const chargerUtilisateurs = async () => {
    try {
        const response = await axiosInstance.get('/autres-utilisateurs');
        utilisateurs.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des utilisateurs:', error);
        afficherNotification('Erreur lors du chargement des utilisateurs', 'error');
    }
};

const chargerRoles = async () => {
    try {
        const response = await axiosInstance.get('/autres-utilisateurs/roles');
        rolesExistants.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des rôles:', error);
    }
};

const ouvrirFormulaire = (mode, utilisateur = null) => {
    modeFormulaire.value = mode;

    if (mode === 'edit' && utilisateur) {
        formulaire.value = {
            id: utilisateur.id,
            name: utilisateur.name,
            email: utilisateur.email,
            password: '',
            role: utilisateur.role || ''
        };
    } else {
        formulaire.value = {
            id: null,
            name: '',
            email: '',
            password: '',
            role: ''
        };
    }

    afficherFormulaire.value = true;
};

const fermerFormulaire = () => {
    afficherFormulaire.value = false;
    afficherSuggestionsRoles.value = false;
    formulaire.value = {
        id: null,
        name: '',
        email: '',
        password: '',
        role: ''
    };
};

const filtrerRoles = () => {
    afficherSuggestionsRoles.value = true;
};

const selectionnerRole = (role) => {
    formulaire.value.role = role;
    afficherSuggestionsRoles.value = false;
};

const sauvegarderUtilisateur = async () => {
    chargement.value = true;

    try {
        const data = {
            name: formulaire.value.name,
            email: formulaire.value.email,
            role: formulaire.value.role || null
        };

        if (formulaire.value.password) {
            data.password = formulaire.value.password;
        }

        if (modeFormulaire.value === 'add') {
            await axiosInstance.post('/autres-utilisateurs', data);
            afficherNotification('Utilisateur créé avec succès', 'success');
        } else {
            await axiosInstance.put(`/autres-utilisateurs/${formulaire.value.id}`, data);
            afficherNotification('Utilisateur modifié avec succès', 'success');
        }

        await chargerUtilisateurs();
        await chargerRoles();
        fermerFormulaire();
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        const message = error.response?.data?.message || 'Erreur lors de la sauvegarde';
        afficherNotification(message, 'error');
    } finally {
        chargement.value = false;
    }
};

const confirmerSuppression = (utilisateur) => {
    utilisateurASupprimer.value = utilisateur;
    afficherConfirmationSuppression.value = true;
};

const annulerSuppression = () => {
    utilisateurASupprimer.value = null;
    afficherConfirmationSuppression.value = false;
};

const supprimerUtilisateur = async () => {
    try {
        await axiosInstance.delete(`/autres-utilisateurs/${utilisateurASupprimer.value.id}`);
        afficherNotification('Utilisateur supprimé avec succès', 'success');
        await chargerUtilisateurs();
        await chargerRoles();
        annulerSuppression();
    } catch (error) {
        console.error('Erreur lors de la suppression:', error);
        afficherNotification('Erreur lors de la suppression', 'error');
    }
};

const afficherNotification = (message, type = 'success') => {
    notification.value = {
        afficher: true,
        message,
        type
    };

    setTimeout(() => {
        notification.value.afficher = false;
    }, 3000);
};

const formatDate = (dateString) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
};

// Fermer les suggestions au clic en dehors
const handleClickOutside = (event) => {
    if (!event.target.closest('.relative')) {
        afficherSuggestionsRoles.value = false;
    }
};

// Lifecycle
onMounted(() => {
    chargerUtilisateurs();
    chargerRoles();
    document.addEventListener('click', handleClickOutside);
});
</script>

<style scoped>
/* Animations personnalisées */
@keyframes slideIn {
    from {
        transform: translateY(100%);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.notification {
    animation: slideIn 0.3s ease-out;
}
</style>

