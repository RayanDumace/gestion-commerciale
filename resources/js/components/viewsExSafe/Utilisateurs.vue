<template>
    <div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-50 p-6">
        <!-- En-tête -->
        <div class="mb-8">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h1 class="mb-2 text-3xl font-bold text-gray-800">👤 Gestion des Super Utilisateurs</h1>
                    <p class="text-gray-600">Gérez les administrateurs ROOT de l'application</p>
                </div>

                <div class="flex gap-3">
                    <button
                        @click="ouvrirModalAjout"
                        class="flex items-center gap-2 rounded-lg bg-green-600 px-6 py-3 font-semibold text-white shadow-lg transition-all duration-200 hover:bg-green-700"
                    >
                        <span>➕</span> Ajouter Super Utilisateur
                    </button>
                    <button
                        @click="chargerUtilisateurs"
                        class="flex items-center gap-2 rounded-lg bg-blue-600 px-6 py-3 font-semibold text-white shadow-lg transition-all duration-200 hover:bg-blue-700"
                    >
                        <span>🔄</span> Actualiser
                    </button>
                </div>
            </div>

            <!-- Statistiques -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="rounded-xl border border-blue-200 bg-white p-6 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Super Utilisateurs</p>
                            <p class="text-3xl font-bold text-blue-600">{{ utilisateurs.length }}</p>
                        </div>
                        <span class="text-4xl">👥</span>
                    </div>
                </div>
                <div class="rounded-xl border border-green-200 bg-white p-6 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Créés ce mois</p>
                            <p class="text-3xl font-bold text-green-600">{{ utilisateursCeMois }}</p>
                        </div>
                        <span class="text-4xl">📅</span>
                    </div>
                </div>
                <div class="rounded-xl border border-purple-200 bg-white p-6 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Statut Protection</p>
                            <p class="text-lg font-bold text-purple-600">
                                {{ utilisateurs.length === 1 ? '🔒 Protégé' : '✅ Actif' }}
                            </p>
                        </div>
                        <span class="text-4xl">🛡️</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Barre de recherche -->
        <div class="mb-6 rounded-xl border border-gray-200 bg-white p-4 shadow-lg">
            <div class="flex items-center gap-4">
                <div class="flex-1">
                    <label class="mb-2 block text-sm font-medium text-gray-700">🔍 Recherche</label>
                    <input
                        v-model="recherche"
                        type="text"
                        placeholder="Nom, email..."
                        class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                    />
                </div>
                <div class="flex items-end">
                    <button
                        @click="recherche = ''"
                        class="rounded-lg border border-gray-300 bg-gray-100 px-4 py-2 transition-colors hover:bg-gray-200"
                    >
                        🗑️ Réinitialiser
                    </button>
                </div>
            </div>
        </div>

        <!-- Tableau des utilisateurs -->
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white">
                        <tr>
                            <th class="px-6 py-4 text-left font-semibold">ID</th>
                            <th class="px-6 py-4 text-left font-semibold">Nom</th>
                            <th class="px-6 py-4 text-left font-semibold">Email</th>
                            <th class="px-6 py-4 text-left font-semibold">Date de création</th>
                            <th class="px-6 py-4 text-center font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr
                            v-for="user in utilisateursFiltres"
                            :key="user.id"
                            class="transition-colors duration-200 hover:bg-blue-50"
                        >
                            <td class="px-6 py-4">
                                <span class="font-mono text-sm text-gray-600">#{{ user.id }}</span>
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
                                        @click="ouvrirModalModification(user)"
                                        class="rounded-lg bg-blue-500 px-3 py-2 text-sm font-medium text-white transition-colors hover:bg-blue-600"
                                        title="Modifier"
                                    >
                                        ✏️ Modifier
                                    </button>
                                    <button
                                        @click="ouvrirModalMotDePasse(user)"
                                        class="rounded-lg bg-yellow-500 px-3 py-2 text-sm font-medium text-white transition-colors hover:bg-yellow-600"
                                        title="Changer le mot de passe"
                                    >
                                        🔑 Mot de passe
                                    </button>
                                    <button
                                        @click="supprimerUtilisateur(user.id)"
                                        class="rounded-lg bg-red-500 px-3 py-2 text-sm font-medium text-white transition-colors hover:bg-red-600"
                                        :disabled="utilisateurs.length === 1"
                                        :class="{ 'cursor-not-allowed opacity-50': utilisateurs.length === 1 }"
                                        title="Supprimer"
                                    >
                                        🗑️ Supprimer
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="utilisateursFiltres.length === 0">
                            <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                Aucun super utilisateur trouvé
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Message de protection -->
        <div
            v-if="utilisateurs.length === 1"
            class="mt-6 rounded-lg border border-orange-200 bg-orange-50 p-4"
        >
            <div class="flex items-start gap-3">
                <span class="text-2xl">⚠️</span>
                <div>
                    <div class="font-semibold text-orange-800">Protection Activée</div>
                    <div class="text-sm text-orange-700">
                        Il ne reste qu'un seul super utilisateur. La suppression est désactivée pour maintenir
                        l'accès à l'application.
                    </div>
                </div>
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
                    <div v-if="passwordGenere" class="mt-2 flex items-center gap-2">
                        <code class="rounded bg-green-100 px-2 py-1 font-mono text-sm text-green-800">{{
                            passwordGenere
                        }}</code>
                        <button
                            @click="copierMotDePasse(passwordGenere)"
                            class="text-sm text-green-600 hover:text-green-800"
                        >
                            📋 Copier
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Ajout/Modification -->
        <div
            v-if="showModalForm"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4"
            @click.self="fermerModalForm"
        >
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-2xl">
                <h3 class="mb-4 text-xl font-bold text-gray-800">
                    {{ modeEdition ? '✏️ Modifier Super Utilisateur' : '➕ Ajouter Super Utilisateur' }}
                </h3>

                <form @submit.prevent="sauvegarderUtilisateur" class="space-y-4">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Nom complet *</label>
                        <input
                            v-model="formulaire.name"
                            type="text"
                            required
                            class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                            placeholder="Ex: Administrateur Principal"
                        />
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Email *</label>
                        <input
                            v-model="formulaire.email"
                            type="email"
                            required
                            class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                            placeholder="Ex: admin@exsafe.com"
                        />
                    </div>

                    <div v-if="!modeEdition">
                        <label class="mb-2 block text-sm font-medium text-gray-700">Mot de passe *</label>
                        <input
                            v-model="formulaire.password"
                            type="text"
                            required
                            class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                            placeholder="Minimum 6 caractères"
                        />
                        <p class="mt-1 text-xs text-gray-500">Le mot de passe doit contenir au moins 6 caractères</p>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button
                            type="button"
                            @click="fermerModalForm"
                            class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-2 font-medium text-gray-700 transition-colors hover:bg-gray-50"
                            :disabled="loading"
                        >
                            Annuler
                        </button>
                        <button
                            type="submit"
                            class="flex-1 rounded-lg bg-blue-600 px-4 py-2 font-medium text-white transition-colors hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="loading"
                        >
                            <span v-if="!loading">{{ modeEdition ? 'Mettre à jour' : 'Créer' }}</span>
                            <span v-else>⏳ Traitement...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Mot de passe -->
        <div
            v-if="showModalPassword"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4"
            @click.self="fermerModalMotDePasse"
        >
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-2xl">
                <h3 class="mb-4 text-xl font-bold text-gray-800">🔑 Modifier le mot de passe</h3>

                <div v-if="utilisateurCourant" class="mb-6 space-y-3">
                    <div class="rounded-lg bg-gray-50 p-3">
                        <div class="text-sm text-gray-600">Utilisateur</div>
                        <div class="font-semibold text-gray-800">{{ utilisateurCourant.name }}</div>
                    </div>
                    <div class="rounded-lg bg-gray-50 p-3">
                        <div class="text-sm text-gray-600">Email</div>
                        <div class="font-semibold text-gray-800">{{ utilisateurCourant.email }}</div>
                    </div>
                </div>

                <form @submit.prevent="modifierMotDePasse" class="space-y-4">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Nouveau mot de passe *</label>
                        <input
                            v-model="nouveauPassword"
                            type="text"
                            required
                            class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                            placeholder="Minimum 6 caractères"
                        />
                        <p class="mt-1 text-xs text-gray-500">Le mot de passe doit contenir au moins 6 caractères</p>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button
                            type="button"
                            @click="fermerModalMotDePasse"
                            class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-2 font-medium text-gray-700 transition-colors hover:bg-gray-50"
                            :disabled="loading"
                        >
                            Annuler
                        </button>
                        <button
                            type="submit"
                            class="flex-1 rounded-lg bg-yellow-600 px-4 py-2 font-medium text-white transition-colors hover:bg-yellow-700 disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="loading"
                        >
                            <span v-if="!loading">Modifier le mot de passe</span>
                            <span v-else>⏳ Traitement...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import axiosInstance from '@/lib/axios';

// État
const utilisateurs = ref([]);
const recherche = ref('');
const loading = ref(false);
const showSuccessAlert = ref(false);
const successMessage = ref('');
const passwordGenere = ref('');

// Modals
const showModalForm = ref(false);
const showModalPassword = ref(false);
const modeEdition = ref(false);
const utilisateurCourant = ref(null);

// Formulaires
const formulaire = ref({
    name: '',
    email: '',
    password: '',
});
const nouveauPassword = ref('');

// Utilisateurs filtrés
const utilisateursFiltres = computed(() => {
    if (!recherche.value) return utilisateurs.value;

    const rechercheLower = recherche.value.toLowerCase();
    return utilisateurs.value.filter(
        (u) => u.name.toLowerCase().includes(rechercheLower) || u.email.toLowerCase().includes(rechercheLower)
    );
});

// Statistiques
const utilisateursCeMois = computed(() => {
    const maintenant = new Date();
    const debutMois = new Date(maintenant.getFullYear(), maintenant.getMonth(), 1);

    return utilisateurs.value.filter((u) => new Date(u.created_at) >= debutMois).length;
});

// Charger les utilisateurs
const chargerUtilisateurs = async () => {
    try {
        const response = await axiosInstance.get('/super-utilisateurs');
        utilisateurs.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des utilisateurs:', error);
        afficherErreur('Erreur lors du chargement des utilisateurs');
    }
};

// Ouvrir modal ajout
const ouvrirModalAjout = () => {
    modeEdition.value = false;
    formulaire.value = { name: '', email: '', password: '' };
    showModalForm.value = true;
};

// Ouvrir modal modification
const ouvrirModalModification = (user) => {
    modeEdition.value = true;
    utilisateurCourant.value = user;
    formulaire.value = {
        name: user.name,
        email: user.email,
        password: '',
    };
    showModalForm.value = true;
};

// Fermer modal formulaire
const fermerModalForm = () => {
    showModalForm.value = false;
    formulaire.value = { name: '', email: '', password: '' };
    utilisateurCourant.value = null;
};

// Sauvegarder utilisateur
const sauvegarderUtilisateur = async () => {
    loading.value = true;

    try {
        if (modeEdition.value) {
            // Modification
            const response = await axiosInstance.put(`/super-utilisateurs/${utilisateurCourant.value.id}`, {
                name: formulaire.value.name,
                email: formulaire.value.email,
            });

            if (response.data.success) {
                afficherSucces('Super utilisateur modifié avec succès');
                fermerModalForm();
                await chargerUtilisateurs();
            }
        } else {
            // Création
            const response = await axiosInstance.post('/super-utilisateurs', formulaire.value);

            if (response.data.success) {
                afficherSucces('Super utilisateur créé avec succès');
                fermerModalForm();
                await chargerUtilisateurs();
            }
        }
    } catch (error) {
        console.error('Erreur:', error);
        if (error.response?.data?.message) {
            afficherErreur(error.response.data.message);
        } else if (error.response?.data?.errors) {
            const erreurs = Object.values(error.response.data.errors).flat();
            afficherErreur(erreurs.join(', '));
        } else {
            afficherErreur('Une erreur est survenue');
        }
    } finally {
        loading.value = false;
    }
};

// Ouvrir modal mot de passe
const ouvrirModalMotDePasse = (user) => {
    utilisateurCourant.value = user;
    nouveauPassword.value = '';
    showModalPassword.value = true;
};

// Fermer modal mot de passe
const fermerModalMotDePasse = () => {
    showModalPassword.value = false;
    nouveauPassword.value = '';
    utilisateurCourant.value = null;
};

// Modifier mot de passe
const modifierMotDePasse = async () => {
    if (nouveauPassword.value.length < 6) {
        afficherErreur('Le mot de passe doit contenir au moins 6 caractères');
        return;
    }

    loading.value = true;

    try {
        const response = await axiosInstance.put(`/super-utilisateurs/${utilisateurCourant.value.id}/password`, {
            password: nouveauPassword.value,
        });

        if (response.data.success) {
            passwordGenere.value = response.data.password;
            afficherSucces('Mot de passe modifié avec succès');
            fermerModalMotDePasse();
        }
    } catch (error) {
        console.error('Erreur:', error);
        afficherErreur('Erreur lors de la modification du mot de passe');
    } finally {
        loading.value = false;
    }
};

// Supprimer utilisateur
const supprimerUtilisateur = async (id) => {
    if (utilisateurs.value.length === 1) {
        afficherErreur('Impossible de supprimer le dernier super utilisateur');
        return;
    }

    if (!confirm('⚠️ Êtes-vous sûr de vouloir supprimer ce super utilisateur ?')) {
        return;
    }

    loading.value = true;

    try {
        const response = await axiosInstance.delete(`/super-utilisateurs/${id}`);

        if (response.data.success) {
            afficherSucces('Super utilisateur supprimé avec succès');
            await chargerUtilisateurs();
        }
    } catch (error) {
        console.error('Erreur:', error);
        if (error.response?.data?.message) {
            afficherErreur(error.response.data.message);
        } else {
            afficherErreur('Erreur lors de la suppression');
        }
    } finally {
        loading.value = false;
    }
};

// Helpers
const formatDate = (date) => {
    if (!date) return 'N/A';
    return new Date(date).toLocaleString('fr-FR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const afficherSucces = (message) => {
    successMessage.value = message;
    showSuccessAlert.value = true;
    setTimeout(() => {
        showSuccessAlert.value = false;
        passwordGenere.value = '';
    }, 5000);
};

const afficherErreur = (message) => {
    alert('❌ ' + message);
};

const copierMotDePasse = (password) => {
    navigator.clipboard.writeText(password);
    alert('✅ Mot de passe copié dans le presse-papier');
};

// Charger au montage
onMounted(() => {
    chargerUtilisateurs();
});
</script>
