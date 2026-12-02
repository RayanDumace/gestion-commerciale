<template>
    <div class="mx-auto max-w-5xl space-y-4">
        <h2 class="text-xl font-bold text-green-700">Accès de {{ user.nom }}</h2>

        <form @submit.prevent="submit" class="space-y-6">
            <div v-for="(items, category) in groupedAccess" :key="category" class="rounded border bg-white p-4 shadow">
                <h3 class="mb-2 text-lg font-semibold text-green-600">{{ category }}</h3>
                <div class="grid grid-cols-2 gap-2 md:grid-cols-3">
                    <label v-for="(name, key) in items" :key="key" class="flex items-center space-x-2">
                        <input type="checkbox" v-model="formAccess" :value="key" class="rounded text-green-600" />
                        <span class="text-sm text-gray-800">{{ name }}</span>
                    </label>
                </div>
            </div>

            <button type="submit" class="w-full rounded bg-green-600 py-2 text-white hover:bg-green-700">Enregistrer les accès</button>
        </form>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { onMounted, ref, watch } from 'vue';

const props = defineProps({
    user: Object,
});
const emit = defineEmits(['close']);

const formAccess = ref([]);

const allAccess = {
    manage: {
        Agence: 'Agence',
        'Paramètre société': 'Paramètre société',
        'Paramètre utilisateur': 'Paramètre utilisateur',
        'Sauvegarde donnée': 'Sauvegarde donnée',
        Import: 'Import',
        Export: 'Export',
    },
    'gestion clients': {
        'Créer Clients': 'Créer Clients',
        'Action Clients': 'Action Clients',
        'Afficher Clients': 'Afficher Clients',
        Commerciaux: 'Commerciaux',
        "Chiffre d'affaire": "Chiffre d'affaire",
        'Édition créance': 'Édition créance',
    },
    facturation: {
        'Facture vente direct': 'Facture vente direct',
        Proforma: 'Proforma',
    },
    'gestion stocks': {
        'Gérer Familles articles': 'Gérer Familles articles',
        'Gérer Articles': 'Gérer Articles',
        'Créer Entrée stock': 'Créer Entrée stock',
        'Créer Sortie stock': 'Créer Sortie stock',
        'Action Entrée stock': 'Action Entrée stock',
        'Action Sortie stock': 'Action Sortie stock',
        'Afficher Entrée stock': 'Afficher Entrée stock',
        'Afficher Sortie stock': 'Afficher Sortie stock',
        'Afficher Liste mouvements': 'Afficher Liste mouvements',
    },
    tresorerie: {
        Banque: 'Banque',
        Règlement: 'Règlement',
        'Encaissement espèce': 'Encaissement espèce',
        'Consultation mouvement caisse': 'Consultation mouvement caisse',
    },
    'gestion production': {
        'Liste matière première': 'Liste matière première',
        'Commande fournisseur': 'Commande fournisseur',
        'Ordre de production': 'Ordre de production',
    },
    'gestion projets': {
        Projets: 'Projets',
    },
};

const groupedAccess = allAccess;

watch(
    () => props.user,
    () => {
        if (props.user?.access) {
            try {
                formAccess.value = JSON.parse(props.user.access);
            } catch {
                formAccess.value = [];
            }
        }
    },
);

function submit() {
    axiosInstance
        .put(`/utilisateurs/${props.user.id}`, {
            access: formAccess.value,
        })
        .then(() => emit('close'));
    alert('Acces utilisateur mis à jour avec success');
}

onMounted(() => {
    if (props.user?.access) {
        try {
            formAccess.value = JSON.parse(props.user.access);
        } catch {
            formAccess.value = [];
        }
    }
});
</script>
