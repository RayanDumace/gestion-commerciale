<template>
    <div class="min-h-screen bg-gradient-to-br from-indigo-50 to-purple-50 p-6">
        <!-- En-tête -->
        <div class="mb-8">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h1 class="mb-2 text-3xl font-bold text-gray-800">🔐 Gestion des Accès Utilisateurs</h1>
                    <p class="text-gray-600">Gérez les comptes et mots de passe de tous vos utilisateurs</p>
                </div>

                <div class="flex gap-3">
                    <button
                        @click="genererRapport"
                        class="flex items-center gap-2 rounded-lg bg-blue-600 px-6 py-3 font-semibold text-white shadow-lg transition-all duration-200 hover:bg-blue-700"
                    >
                        <span>📄</span> Générer Rapport
                    </button>
                    <button
                        @click="chargerDonnees"
                        class="flex items-center gap-2 rounded-lg bg-green-600 px-6 py-3 font-semibold text-white shadow-lg transition-all duration-200 hover:bg-green-700"
                    >
                        <span>🔄</span> Actualiser
                    </button>
                </div>
            </div>

            <!-- Statistiques -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                <div class="rounded-xl border border-indigo-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Comptes</p>
                            <p class="text-2xl font-bold text-indigo-600">{{ stats.total_users }}</p>
                        </div>
                        <span class="text-3xl">👥</span>
                    </div>
                </div>
                <div class="rounded-xl border border-purple-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Commerciaux</p>
                            <p class="text-2xl font-bold text-purple-600">{{ stats.commerciaux?.with_account || 0 }}</p>
                        </div>
                        <span class="text-3xl">👨‍💼</span>
                    </div>
                </div>
                <div class="rounded-xl border border-orange-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Vendeurs</p>
                            <p class="text-2xl font-bold text-orange-600">{{ stats.vendeurs?.with_account || 0 }}</p>
                        </div>
                        <span class="text-3xl">👤</span>
                    </div>
                </div>
                <div class="rounded-xl border border-green-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Caissiers</p>
                            <p class="text-2xl font-bold text-green-600">{{ stats.caissiers?.with_account || 0 }}</p>
                        </div>
                        <span class="text-3xl">💰</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mb-6 rounded-xl border border-gray-200 bg-white p-4 shadow-lg">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">🔍 Recherche</label>
                    <input
                        v-model="filtres.recherche"
                        type="text"
                        placeholder="Nom, email..."
                        class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                    />
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">👤 Type d'utilisateur</label>
                    <select
                        v-model="filtres.type"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                    >
                        <option value="">Tous les types</option>
                        <option value="commercial">Commerciaux</option>
                        <option value="vendeur">Vendeurs</option>
                        <option value="caissier">Caissiers</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button
                        @click="filtres.recherche = ''; filtres.type = ''"
                        class="w-full rounded-lg border border-gray-300 bg-gray-100 px-4 py-2 transition-colors hover:bg-gray-200"
                    >
                        🗑️ Réinitialiser filtres
                    </button>
                </div>
            </div>
        </div>

        <!-- Tableau des utilisateurs -->
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gradient-to-r from-indigo-600 to-purple-600 text-white">
                        <tr>
                            <th class="px-6 py-4 text-left font-semibold">Type</th>
                            <th class="px-6 py-4 text-left font-semibold">Nom</th>
                            <th class="px-6 py-4 text-left font-semibold">Email</th>
                            <th class="px-6 py-4 text-left font-semibold">Compte créé</th>
                            <th class="px-6 py-4 text-center font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr
                            v-for="user in utilisateursFiltres"
                            :key="`${user.type}-${user.id}`"
                            class="transition-colors duration-200 hover:bg-indigo-50"
                        >
                            <td class="px-6 py-4">
                                <span
                                    :class="getTypeBadgeClass(user.type)"
                                    class="inline-flex rounded-full px-3 py-1 text-xs font-medium"
                                >
                                    {{ getTypeLabel(user.type) }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-800">{{ user.name }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-600">{{ user.email }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-500">{{ formatDate(user.created_at) }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex justify-center gap-2">
                                    <button
                                        @click="openPasswordModal(user, user.type)"
                                        class="rounded-lg bg-yellow-500 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-yellow-600"
                                        title="Réinitialiser le mot de passe"
                                    >
                                        🔑 Réinitialiser
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="utilisateursFiltres.length === 0">
                            <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                Aucun utilisateur trouvé
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Alerte de succès -->
        <div
            v-if="showSuccessAlert"
            class="fixed right-6 top-6 z-50 rounded-lg border border-green-200 bg-green-50 p-4 shadow-xl"
        >
            <div class="flex items-center gap-3">
                <span class="text-2xl">✅</span>
                <div>
                    <div class="font-semibold text-green-800">{{ successMessage }}</div>
                    <div v-if="passwordGenerated" class="mt-2 flex items-center gap-2">
                        <code class="rounded bg-green-100 px-2 py-1 text-sm font-mono text-green-800">{{
                            passwordGenerated
                        }}</code>
                        <button
                            @click="copyPassword(passwordGenerated)"
                            class="text-sm text-green-600 hover:text-green-800"
                        >
                            📋 Copier
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de réinitialisation de mot de passe -->
        <div
            v-if="showModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4"
            @click.self="closePasswordModal"
        >
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-2xl">
                <h3 class="mb-4 text-xl font-bold text-gray-800">🔑 Réinitialiser le mot de passe</h3>

                <div v-if="currentUser" class="mb-6 space-y-3">
                    <div class="rounded-lg bg-gray-50 p-3">
                        <div class="text-sm text-gray-600">Utilisateur</div>
                        <div class="font-semibold text-gray-800">{{ currentUser.name }}</div>
                    </div>
                    <div class="rounded-lg bg-gray-50 p-3">
                        <div class="text-sm text-gray-600">Email</div>
                        <div class="font-semibold text-gray-800">{{ currentUser.email }}</div>
                    </div>
                    <div class="rounded-lg bg-gray-50 p-3">
                        <div class="text-sm text-gray-600">Type</div>
                        <div class="font-semibold text-gray-800">{{ getTypeLabel(currentUser.type) }}</div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="mb-2 block text-sm font-medium text-gray-700">Nouveau mot de passe</label>
                    <div class="flex gap-2">
                        <input
                            v-model="newPassword"
                            type="text"
                            placeholder="Laisser vide pour générer automatiquement"
                            class="flex-1 rounded-lg border border-gray-300 px-4 py-2 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                        />
                        <button
                            @click="generatePassword"
                            class="rounded-lg bg-indigo-100 px-4 py-2 text-indigo-600 transition-colors hover:bg-indigo-200"
                            title="Générer un mot de passe"
                        >
                            🎲
                        </button>
                    </div>
                </div>

                <div v-if="passwordGenerated" class="mb-4 rounded-lg border border-green-200 bg-green-50 p-4">
                    <div class="mb-2 text-sm font-medium text-green-800">✅ Nouveau mot de passe généré :</div>
                    <div class="flex items-center gap-2">
                        <code class="flex-1 rounded bg-white px-3 py-2 font-mono text-lg font-bold text-green-700">{{
                            passwordGenerated
                        }}</code>
                        <button
                            @click="copyPassword(passwordGenerated)"
                            class="rounded-lg bg-green-600 px-4 py-2 text-white transition-colors hover:bg-green-700"
                        >
                            📋 Copier
                        </button>
                    </div>
                </div>

                <div class="flex gap-3">
                    <button
                        @click="closePasswordModal"
                        class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-2 font-medium text-gray-700 transition-colors hover:bg-gray-50"
                        :disabled="loading"
                    >
                        Annuler
                    </button>
                    <button
                        @click="resetPassword(newPassword === '')"
                        class="flex-1 rounded-lg bg-indigo-600 px-4 py-2 font-medium text-white transition-colors hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                        :disabled="loading"
                    >
                        <span v-if="!loading">{{ newPassword ? 'Réinitialiser' : 'Générer & Réinitialiser' }}</span>
                        <span v-else>⏳ Traitement...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import axiosInstance from '@/lib/axios';
import { usePasswordManagement } from '../../composables/usePasswordManagement';
import { getDownloadUrl } from '@/utils/url';

// Composable de gestion des mots de passe
const {
    loading,
    showModal,
    currentUser,
    newPassword,
    passwordGenerated,
    showSuccessAlert,
    successMessage,
    openPasswordModal,
    closePasswordModal,
    generatePassword,
    resetPassword,
    copyPassword,
} = usePasswordManagement();

// Données
const utilisateurs = ref([]);
const stats = ref({});
const filtres = ref({
    recherche: '',
    type: '',
});

// Utilisateurs filtrés
const utilisateursFiltres = computed(() => {
    let result = utilisateurs.value;

    if (filtres.value.type) {
        result = result.filter((u) => u.type === filtres.value.type);
    }

    if (filtres.value.recherche) {
        const recherche = filtres.value.recherche.toLowerCase();
        result = result.filter(
            (u) =>
                u.name.toLowerCase().includes(recherche) ||
                u.email.toLowerCase().includes(recherche)
        );
    }

    return result;
});

// Charger les données
const chargerDonnees = async () => {
    try {
        const [usersResponse, statsResponse] = await Promise.all([
            axiosInstance.get('/api/user-passwords'),
            axiosInstance.get('/api/user-passwords/statistics'),
        ]);

        utilisateurs.value = usersResponse.data;
        stats.value = statsResponse.data;
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
        alert('Erreur lors du chargement des données');
    }
};

// Générer un rapport
const genererRapport = async () => {
    try {
        const response = await axiosInstance.post('/api/user-passwords/generate-report', {
            user_type: filtres.value.type || 'all',
        });

        if (response.data.success) {
            // Créer un fichier texte avec le rapport
            let rapport = '═══════════════════════════════════════════════════\n';
            rapport += '    RAPPORT DES COMPTES UTILISATEURS\n';
            rapport += `    Date : ${new Date().toLocaleString('fr-FR')}\n`;
            rapport += '═══════════════════════════════════════════════════\n\n';

            response.data.users.forEach((user) => {
                rapport += `Type          : ${user.type}\n`;
                rapport += `Nom           : ${user.nom}\n`;
                rapport += `Email         : ${user.email}\n`;
                rapport += `Matricule     : ${user.matricule || 'N/A'}\n`;
                rapport += '---------------------------------------------------\n\n';
            });

            // Télécharger le fichier (corrigé : utiliser directement l'URL du blob)
            const blob = new Blob([rapport], { type: 'text/plain; charset=utf-8' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url; // Utiliser directement l'URL du blob, pas getDownloadUrl()
            a.download = `rapport_comptes_${new Date().toISOString().split('T')[0]}.txt`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);

            if (window.$toast) {
                window.$toast.success('✅ Rapport généré avec succès !');
            } else {
                alert('✅ Rapport généré avec succès !');
            }
        }
    } catch (error) {
        console.error('Erreur lors de la génération du rapport:', error);
        const errorMessage = error?.response?.data?.message || error?.message || 'Erreur lors de la génération du rapport';
        if (window.$toast) {
            window.$toast.error(errorMessage);
        } else {
            alert(`❌ ${errorMessage}`);
        }
    }
};

// Helpers
const getTypeBadgeClass = (type) => {
    const classes = {
        commercial: 'bg-purple-100 text-purple-700',
        vendeur: 'bg-orange-100 text-orange-700',
        caissier: 'bg-green-100 text-green-700',
    };
    return classes[type] || 'bg-gray-100 text-gray-700';
};

const getTypeLabel = (type) => {
    const labels = {
        commercial: '👨‍💼 Commercial',
        vendeur: '👤 Vendeur',
        caissier: '💰 Caissier',
    };
    return labels[type] || type;
};

const formatDate = (date) => {
    if (!date) return 'N/A';
    return new Date(date).toLocaleDateString('fr-FR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });
};

// Charger au montage
onMounted(() => {
    chargerDonnees();
});
</script>

