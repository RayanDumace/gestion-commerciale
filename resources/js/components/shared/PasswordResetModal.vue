<template>
    <!-- Modal de réinitialisation de mot de passe -->
    <div
        v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4"
        @click.self="$emit('close')"
    >
        <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-2xl">
            <h3 class="mb-4 text-xl font-bold text-gray-800">🔑 Réinitialiser le mot de passe</h3>

            <div v-if="user" class="mb-6 space-y-3">
                <div class="rounded-lg bg-gray-50 p-3">
                    <div class="text-sm text-gray-600">Utilisateur</div>
                    <div class="font-semibold text-gray-800">{{ user.nom_complet || user.nom }}</div>
                </div>
                <div class="rounded-lg bg-gray-50 p-3">
                    <div class="text-sm text-gray-600">Email</div>
                    <div class="font-semibold text-gray-800">{{ user.email || 'Pas d\'email' }}</div>
                </div>
                <div class="rounded-lg bg-gray-50 p-3">
                    <div class="text-sm text-gray-600">Type</div>
                    <div class="font-semibold text-gray-800">{{ getTypeLabel(userType) }}</div>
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
                        @keyup.enter="handleReset"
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
                        @click="copyPassword"
                        class="rounded-lg bg-green-600 px-4 py-2 text-white transition-colors hover:bg-green-700"
                    >
                        📋 Copier
                    </button>
                </div>
            </div>

            <div class="flex gap-3">
                <button
                    @click="$emit('close')"
                    class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-2 font-medium text-gray-700 transition-colors hover:bg-gray-50"
                    :disabled="loading"
                >
                    Annuler
                </button>
                <button
                    @click="handleReset"
                    class="flex-1 rounded-lg bg-indigo-600 px-4 py-2 font-medium text-white transition-colors hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                    :disabled="loading"
                >
                    <span v-if="!loading">{{ newPassword ? 'Réinitialiser' : 'Générer & Réinitialiser' }}</span>
                    <span v-else>⏳ Traitement...</span>
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import axiosInstance from '@/lib/axios';

const props = defineProps({
    show: Boolean,
    user: Object,
    userType: String,
});

const emit = defineEmits(['close', 'success']);

const newPassword = ref('');
const passwordGenerated = ref('');
const loading = ref(false);

// Réinitialiser quand la modal s'ouvre
watch(() => props.show, (newVal) => {
    if (newVal) {
        newPassword.value = '';
        passwordGenerated.value = '';
    }
});

const generatePassword = () => {
    // Générer basé sur le matricule ou aléatoire
    if (props.user?.matricule) {
        newPassword.value = props.user.matricule;
    } else {
        newPassword.value = Math.random().toString(36).slice(-10);
    }
};

const handleReset = async () => {
    if (!props.user) return;

    loading.value = true;

    try {
        const response = await axiosInstance.post('/api/user-passwords/reset', {
            user_type: props.userType,
            user_id: props.user.id,
            new_password: newPassword.value,
            auto_generate: newPassword.value === '',
        });

        if (response.data.success) {
            passwordGenerated.value = response.data.new_password;

            // Émettre le succès après un court délai pour permettre à l'utilisateur de copier le mot de passe
            setTimeout(() => {
                emit('success', {
                    user: response.data.user,
                    password: response.data.new_password,
                });
            }, 2000);
        }
    } catch (error) {
        console.error('Erreur lors de la réinitialisation:', error);
        alert(error.response?.data?.error || 'Erreur lors de la réinitialisation du mot de passe');
    } finally {
        loading.value = false;
    }
};

const copyPassword = () => {
    navigator.clipboard.writeText(passwordGenerated.value).then(() => {
        alert('✅ Mot de passe copié dans le presse-papier !');
    });
};

const getTypeLabel = (type) => {
    const labels = {
        commercial: '👨‍💼 Commercial',
        vendeur: '👤 Vendeur',
        caissier: '💰 Caissier',
    };
    return labels[type] || type;
};
</script>

