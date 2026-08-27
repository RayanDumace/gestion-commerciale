import {
    ref
} from 'vue';
import axiosInstance from '@/lib/axios';

export function usePasswordManagement() {
    const loading = ref(false);
    const showModal = ref(false);
    const currentUser = ref(null);
    const newPassword = ref('');
    const passwordGenerated = ref('');
    const showSuccessAlert = ref(false);
    const successMessage = ref('');

    /**
     * Ouvrir la modal de réinitialisation de mot de passe
     */
    const openPasswordModal = (user, userType) => {
        currentUser.value = {
            ...user,
            type: userType,
        };
        newPassword.value = '';
        passwordGenerated.value = '';
        showModal.value = true;
    };

    /**
     * Fermer la modal
     */
    const closePasswordModal = () => {
        showModal.value = false;
        currentUser.value = null;
        newPassword.value = '';
        passwordGenerated.value = '';
    };

    /**
     * Générer un mot de passe automatique
     */
    const generatePassword = () => {
        // Générer basé sur le matricule ou aléatoire
        if (currentUser.value && currentUser.value.matricule) {
            newPassword.value = currentUser.value.matricule;
        } else {
            newPassword.value = Math.random().toString(36).slice(-10);
        }
    };

    /**
     * Réinitialiser le mot de passe
     */
    const resetPassword = async (autoGenerate = false) => {
        if (!currentUser.value) return;

        loading.value = true;

        try {
            const response = await axiosInstance.post('/api/user-passwords/reset', {
                user_type: currentUser.value.type,
                user_id: currentUser.value.authenticatable_id || currentUser.value.id,
                new_password: newPassword.value,
                auto_generate: autoGenerate,
            });

            if (response.data.success) {
                passwordGenerated.value = response.data.new_password;
                successMessage.value = `Mot de passe réinitialisé avec succès pour ${response.data.user.name}`;
                showSuccessAlert.value = true;

                // Auto-fermer l'alerte après 5 secondes
                setTimeout(() => {
                    showSuccessAlert.value = false;
                }, 5000);
            }
        } catch (error) {
            console.error('Erreur lors de la réinitialisation:', error);
            const errorMessage = error.response && error.response.data && error.response.data.error ?
                error.response.data.error :
                'Erreur lors de la réinitialisation du mot de passe';
            alert(errorMessage);
        } finally {
            loading.value = false;
        }
    };

    /**
     * Copier le mot de passe dans le presse-papier
     */
    const copyPassword = (password) => {
        navigator.clipboard.writeText(password).then(() => {
            alert('✅ Mot de passe copié dans le presse-papier !');
        });
    };

    /**
     * Réinitialiser plusieurs mots de passe en masse
     */
    const bulkResetPasswords = async (users) => {
        loading.value = true;

        try {
            const response = await axiosInstance.post('/api/user-passwords/bulk-reset', {
                users: users,
            });

            if (response.data.success) {
                return response.data.results;
            }
        } catch (error) {
            console.error('Erreur lors de la réinitialisation en masse:', error);
            throw error;
        } finally {
            loading.value = false;
        }
    };

    return {
        // État
        loading,
        showModal,
        currentUser,
        newPassword,
        passwordGenerated,
        showSuccessAlert,
        successMessage,

        // Méthodes
        openPasswordModal,
        closePasswordModal,
        generatePassword,
        resetPassword,
        copyPassword,
        bulkResetPasswords,
    };
}