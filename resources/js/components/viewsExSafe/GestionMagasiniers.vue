<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <h1 class="mb-6 text-3xl font-bold text-blue-700">📦 Gestion Magasiniers</h1>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                <div class="text-2xl font-bold text-blue-600">{{ stats.total_magasiniers }}</div>
                <div class="text-sm text-blue-700">Total magasiniers</div>
            </div>
            <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                <div class="text-2xl font-bold text-green-600">{{ stats.magasiniers_actifs }}</div>
                <div class="text-sm text-green-700">Magasiniers actifs</div>
            </div>
            <div class="rounded-lg border border-purple-200 bg-purple-50 p-4">
                <div class="text-2xl font-bold text-purple-600">{{ stats.superviseurs }}</div>
                <div class="text-sm text-purple-700">Superviseurs</div>
            </div>
            <div class="rounded-lg border border-orange-200 bg-orange-50 p-4">
                <div class="text-2xl font-bold text-orange-600">{{ stats.agences_associees }}</div>
                <div class="text-sm text-orange-700">Agences associées</div>
            </div>
        </div>

        <!-- Liste des magasiniers -->
        <div class="rounded-lg bg-white p-6 shadow">
            <div class="mb-6 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-blue-700">📦 Liste des Magasiniers</h3>
                <button @click="ouvrirModalMagasinier()" class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700">
                    ➕ Ajouter magasinier
                </button>
            </div>

            <!-- Filtres -->
            <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">🔍 Recherche</label>
                    <input type="text" v-model="filtres.recherche" class="input" placeholder="Nom, prénom..." />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">📊 Statut</label>
                    <select v-model="filtres.statut" class="input">
                        <option value="">Tous les statuts</option>
                        <option value="actif">Actif</option>
                        <option value="inactif">Inactif</option>
                        <option value="suspendu">Suspendu</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">🏦 Agence</label>
                    <select v-model="filtres.agence_uuid" class="input">
                        <option value="">Toutes les agences</option>
                        <option v-for="agence in agences" :key="routeIdentifier(agence)" :value="routeIdentifier(agence)">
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
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Magasinier</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Agence</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Rôle</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        <tr v-for="magasinier in magasiniers" :key="magasinier.id" class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="h-10 w-10 flex-shrink-0">
                                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100">
                                            <span class="font-semibold text-blue-600">{{ magasinier.initials }}</span>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">{{ magasinier.nom_complet }}</div>
                                        <div class="text-sm text-gray-500">{{ magasinier.email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">{{ magasinier.agence }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getRoleClass(magasinier.role)" class="rounded-full px-2 py-1 text-xs font-medium">
                                    {{ magasinier.role }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getStatutClass(magasinier.statut)" class="rounded-full px-2 py-1 text-xs font-medium">
                                    {{ magasinier.statut }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                <button
                                    @click="ouvrirModalMotDePasse(magasinier)"
                                    class="mr-3 text-yellow-600 hover:text-yellow-900"
                                    title="Réinitialiser le mot de passe"
                                >
                                    🔑
                                </button>
                                <button @click="editerMagasinier(magasinier)" class="mr-3 text-blue-600 hover:text-blue-900" title="Modifier">
                                    ✏️
                                </button>
                                <button @click="voirDetails(magasinier)" class="mr-3 text-green-600 hover:text-green-900" title="Voir détails">
                                    👁️
                                </button>
                                <button @click="suspendreMagasinier(magasinier)" class="mr-3 text-orange-600 hover:text-orange-900" title="Suspendre">
                                    ⏸️
                                </button>
                                <button @click="supprimerMagasinier(magasinier)" class="text-red-600 hover:text-red-900" title="Supprimer">🗑️</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal pour créer/modifier un magasinier -->
        <div v-if="modalMagasinierOuvert" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
            <div class="max-h-[95vh] w-full max-w-3xl overflow-y-auto rounded-xl bg-white shadow-2xl">
                <!-- En-tête du modal -->
                <div class="sticky top-0 rounded-t-xl bg-gradient-to-r from-blue-600 to-blue-700 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="bg-opacity-20 rounded-lg bg-white p-2">
                                <span class="text-2xl">📦</span>
                            </div>
                            <div>
                                <h3 class="text-2xl font-bold">{{ modeEdition ? 'Modifier' : 'Ajouter' }} un Magasinier</h3>
                                <p class="mt-1 text-sm text-blue-100">
                                    {{
                                        modeEdition
                                            ? 'Modifiez les informations du magasinier'
                                            : 'Remplissez les informations pour créer un nouveau magasinier'
                                    }}
                                </p>
                            </div>
                        </div>
                        <button @click="fermerModalMagasinier" class="hover:bg-opacity-20 rounded-lg p-2 text-white transition-colors hover:bg-white">
                            <span class="text-2xl">✕</span>
                        </button>
                    </div>
                </div>

                <!-- Corps du formulaire -->
                <form @submit.prevent="sauvegarderMagasinier" class="space-y-6 p-6">
                    <!-- Section Informations personnelles -->
                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-5">
                        <h4 class="mb-4 flex items-center gap-2 text-lg font-semibold text-gray-800">
                            <span class="text-xl">👤</span>
                            <span>Informations Personnelles</span>
                        </h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block flex items-center gap-1 text-sm font-semibold text-gray-700">
                                    <span>Nom</span>
                                    <span class="text-red-500">*</span>
                                </label>
                                <input type="text" v-model="formMagasinier.nom" required placeholder="Entrez le nom" class="input-modern" />
                            </div>
                            <div>
                                <label class="mb-2 block flex items-center gap-1 text-sm font-semibold text-gray-700">
                                    <span>Prénom</span>
                                    <span class="text-red-500">*</span>
                                </label>
                                <input type="text" v-model="formMagasinier.prenom" required placeholder="Entrez le prénom" class="input-modern" />
                            </div>
                        </div>
                    </div>

                    <!-- Section Contact -->
                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-5">
                        <h4 class="mb-4 flex items-center gap-2 text-lg font-semibold text-gray-800">
                            <span class="text-xl">📧</span>
                            <span>Informations de Contact</span>
                        </h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block flex items-center gap-1 text-sm font-semibold text-gray-700">
                                    <span>📧 Email</span>
                                    <span class="text-red-500">*</span>
                                </label>
                                <input type="email" v-model="formMagasinier.email" required placeholder="exemple@exceltax.cm" class="input-modern" />
                            </div>
                            <div>
                                <label class="mb-2 block flex items-center gap-1 text-sm font-semibold text-gray-700">
                                    <span>📱 Téléphone</span>
                                </label>
                                <input type="text" v-model="formMagasinier.telephone" placeholder="+237 6XX XXX XXX" class="input-modern" />
                            </div>
                        </div>
                    </div>

                    <!-- Section Informations professionnelles -->
                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-5">
                        <h4 class="mb-4 flex items-center gap-2 text-lg font-semibold text-gray-800">
                            <span class="text-xl">💼</span>
                            <span>Informations Professionnelles</span>
                        </h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block flex items-center gap-1 text-sm font-semibold text-gray-700">
                                    <span>🆔 Matricule</span>
                                </label>
                                <input type="text" v-model="formMagasinier.matricule" placeholder="Ex: MAG-001" class="input-modern" />
                            </div>
                            <div>
                                <label class="mb-2 block flex items-center gap-1 text-sm font-semibold text-gray-700">
                                    <span>🏢 Agence</span>
                                    <span class="text-red-500">*</span>
                                </label>
                                <select v-model="formMagasinier.agence_uuid" required class="input-modern">
                                    <option value="">Sélectionner une agence</option>
                                    <option v-for="agence in agences" :key="routeIdentifier(agence)" :value="routeIdentifier(agence)">
                                        {{ agence.libelle || agence.nom }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block flex items-center gap-1 text-sm font-semibold text-gray-700">
                                    <span>📊 Statut</span>
                                </label>
                                <select v-model="formMagasinier.statut" class="input-modern">
                                    <option value="actif">✅ Actif</option>
                                    <option value="inactif">❌ Inactif</option>
                                    <option value="suspendu">⏸️ Suspendu</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block flex items-center gap-1 text-sm font-semibold text-gray-700">
                                    <span>🎭 Rôle</span>
                                </label>
                                <select v-model="formMagasinier.role" class="input-modern">
                                    <option value="magasinier">📦 Magasinier</option>
                                    <option value="superviseur">👨‍💼 Superviseur</option>
                                    <option value="chef_magasin">👔 Chef Magasin</option>
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label class="mb-2 block flex items-center gap-1 text-sm font-semibold text-gray-700">
                                    <span>📅 Date d'affectation</span>
                                    <span class="text-red-500">*</span>
                                </label>
                                <input type="date" v-model="formMagasinier.date_affectation" required class="input-modern" />
                            </div>
                        </div>
                    </div>

                    <!-- Section Notes -->
                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-5">
                        <h4 class="mb-4 flex items-center gap-2 text-lg font-semibold text-gray-800">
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
                    <div class="flex justify-end gap-3 border-t border-gray-200 pt-4">
                        <button
                            type="button"
                            @click="fermerModalMagasinier"
                            class="flex items-center gap-2 rounded-lg bg-gray-100 px-6 py-3 font-medium text-gray-700 transition-colors hover:bg-gray-200"
                        >
                            <span>✕</span>
                            <span>Annuler</span>
                        </button>
                        <button
                            type="submit"
                            class="flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-3 font-medium text-white shadow-lg transition-all hover:from-blue-700 hover:to-blue-800 hover:shadow-xl"
                        >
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
        <div
            v-if="notification.visible"
            :class="[
                'fixed top-4 right-4 z-50 rounded-lg p-4 shadow-lg',
                notification.type === 'success' ? 'bg-green-500 text-white' : '',
                notification.type === 'error' ? 'bg-red-500 text-white' : '',
                notification.type === 'warning' ? 'bg-yellow-500 text-white' : '',
                notification.type === 'info' ? 'bg-blue-500 text-white' : '',
            ]"
        >
            {{ notification.message }}
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { routeIdentifier } from '@/utils/uuidForeignKeys';
import { onMounted, reactive, ref, watch } from 'vue';
import PasswordResetModal from '../shared/PasswordResetModal.vue';

// État réactif
const modalMagasinierOuvert = ref(false);
const modeEdition = ref(false);
const notification = ref({ visible: false, message: '', type: 'success' as 'success' | 'error' | 'warning' | 'info' });
const modalDetailsOuvert = ref(false);
const magasinierDetails = ref(null);

// Variables pour la gestion des mots de passe
const showPasswordModal = ref(false);
const currentUserForPassword = ref(null);

// Données
const magasiniers = ref([]);
const agences = ref([]);

// Filtres
const filtres = reactive({
    recherche: '',
    statut: '',
    agence_id: '',
    agence_uuid: null,
    role: '',
});

// Statistiques
const stats = reactive({
    total_magasiniers: 0,
    magasiniers_actifs: 0,
    superviseurs: 0,
    agences_associees: 0,
});

// Formulaires
const formMagasinier = reactive({
    id: null,
    nom: '',
    prenom: '',
    email: '',
    telephone: '',
    matricule: '',
    agence_id: '',
    agence_uuid: null,
    statut: 'actif',
    role: 'magasinier',
    date_affectation: new Date().toISOString().split('T')[0],
    notes: '',
});

// Méthodes
const getRoleClass = (role: string) => {
    switch (role) {
        case 'magasinier':
            return 'bg-blue-100 text-blue-800';
        case 'superviseur':
            return 'bg-green-100 text-green-800';
        case 'chef_magasin':
            return 'bg-purple-100 text-purple-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const getStatutClass = (statut: string) => {
    switch (statut) {
        case 'actif':
            return 'bg-green-100 text-green-800';
        case 'inactif':
            return 'bg-red-100 text-red-800';
        case 'suspendu':
            return 'bg-yellow-100 text-yellow-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
};

const formatDateForInput = (dateString: string | null | undefined): string => {
    if (!dateString) return '';
    if (/^\d{4}-\d{2}-\d{2}$/.test(dateString)) {
        return dateString;
    }
    if (/^\d{2}\/\d{2}\/\d{4}$/.test(dateString)) {
        const [day, month, year] = dateString.split('/');
        return `${year}-${month}-${day}`;
    }
    try {
        const date = new Date(dateString);
        if (!isNaN(date.getTime())) {
            return date.toISOString().split('T')[0];
        }
    } catch (e) {
        // Ignorer les erreurs de parsing
    }
    return '';
};

const ouvrirModalMagasinier = (magasinier = null) => {
    if (magasinier) {
        Object.assign(formMagasinier, {
            id: routeIdentifier(magasinier),
            nom: magasinier.nom,
            prenom: magasinier.prenom,
            email: magasinier.email,
            telephone: magasinier.telephone,
            matricule: magasinier.matricule,
            agence_id: magasinier.agence_id,
            agence_uuid: magasinier.agence_uuid ?? null,
            statut: magasinier.statut,
            role: magasinier.role,
            date_affectation: formatDateForInput(magasinier.date_affectation),
            notes: magasinier.notes,
        });
        modeEdition.value = true;
    } else {
        Object.assign(formMagasinier, {
            id: null,
            nom: '',
            prenom: '',
            email: '',
            telephone: '',
            matricule: '',
            agence_id: '',
            agence_uuid: null,
            statut: 'actif',
            role: 'magasinier',
            date_affectation: new Date().toISOString().split('T')[0],
            notes: '',
        });
        modeEdition.value = false;
    }
    modalMagasinierOuvert.value = true;
};

const fermerModalMagasinier = () => {
    modalMagasinierOuvert.value = false;
    modeEdition.value = false;
};

const afficherNotification = (message: string, type: 'success' | 'error' | 'warning' | 'info' = 'success') => {
    notification.value = { visible: true, message, type };
    setTimeout(() => {
        notification.value.visible = false;
    }, 3000);
};

const sauvegarderMagasinier = async () => {
    try {
        if (modeEdition.value) {
            await axiosInstance.put(`/magasiniers/${formMagasinier.id}`, formMagasinier);
        } else {
            await axiosInstance.post('/magasiniers', formMagasinier);
        }
        fermerModalMagasinier();
        await chargerDonnees();
        afficherNotification(modeEdition.value ? '✅ Magasinier modifié avec succès!' : '✅ Magasinier enregistré avec succès!', 'success');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        afficherNotification('❌ Erreur lors de la sauvegarde du magasinier', 'error');
    }
};

const editerMagasinier = (magasinier: any) => {
    ouvrirModalMagasinier(magasinier);
};

const voirDetails = (magasinier: any) => {
    magasinierDetails.value = magasinier;
    modalDetailsOuvert.value = true;
};

const suspendreMagasinier = async (magasinier: any) => {
    try {
        await axiosInstance.put(`/magasiniers/${routeIdentifier(magasinier)}/suspendre`);
        await chargerDonnees();
        afficherNotification('⏸️ Magasinier suspendu avec succès!', 'warning');
    } catch (error) {
        console.error('Erreur lors de la suspension:', error);
        afficherNotification('❌ Erreur lors de la suspension', 'error');
    }
};

const supprimerMagasinier = async (magasinier: any) => {
    if (!confirm(`Êtes-vous sûr de vouloir supprimer ${magasinier.nom_complet} ?`)) {
        return;
    }
    try {
        await axiosInstance.delete(`/magasiniers/${routeIdentifier(magasinier)}`);
        await chargerDonnees();
        afficherNotification('🗑️ Magasinier supprimé avec succès!', 'success');
    } catch (error) {
        console.error('Erreur lors de la suppression:', error);
        afficherNotification('❌ Erreur lors de la suppression du magasinier', 'error');
    }
};

const chargerDonnees = async () => {
    try {
        const params = new URLSearchParams();
        if (filtres.recherche) params.append('recherche', filtres.recherche);
        if (filtres.statut) params.append('statut', filtres.statut);
        if (filtres.agence_uuid) params.append('agence_id', filtres.agence_uuid);
        if (filtres.role) params.append('role', filtres.role);

        const magasiniersRes = await axiosInstance.get(`/magasiniers?${params.toString()}`);
        magasiniers.value = magasiniersRes.data;

        const agencesRes = await axiosInstance.get('/agences');
        agences.value = agencesRes.data;

        const statsRes = await axiosInstance.get('/magasiniers/statistiques');
        Object.assign(stats, statsRes.data);
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
        afficherNotification('❌ Erreur lors du chargement des données', 'error');
    }
};

const ouvrirModalMotDePasse = (magasinier) => {
    currentUserForPassword.value = magasinier;
    showPasswordModal.value = true;
};

const handlePasswordSuccess = (data) => {
    alert(
        `✅ Mot de passe réinitialisé avec succès pour ${data.user.name}\n\nNouveau mot de passe : ${data.password}\n\n(Le mot de passe a été copié dans le presse-papier)`,
    );
    showPasswordModal.value = false;
};

watch(
    filtres,
    () => {
        chargerDonnees();
    },
    { deep: true },
);

onMounted(async () => {
    await chargerDonnees();
});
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
