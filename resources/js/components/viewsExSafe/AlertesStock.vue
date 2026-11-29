<template>
    <div class="p-6">
        <!-- En-tête -->
        <div class="mb-6">
            <h1 class="mb-2 text-2xl font-bold text-gray-900">🚨 Alertes de Stock</h1>
            <p class="text-gray-600">Surveillance en temps réel des stocks critiques</p>
        </div>

        <!-- Statistiques globales -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="rounded-xl bg-white p-4 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-red-100 p-2">
                        <span class="text-xl text-red-600">❌</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-gray-600">Ruptures</p>
                        <p class="text-lg font-semibold text-gray-900">{{ stats.ruptures }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-xl bg-white p-4 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-yellow-100 p-2">
                        <span class="text-xl text-yellow-600">⚠️</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-gray-600">En Alerte</p>
                        <p class="text-lg font-semibold text-gray-900">{{ stats.alertes }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-xl bg-white p-4 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-blue-100 p-2">
                        <span class="text-xl text-blue-600">🏢</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-gray-600">Entrepôts Touchés</p>
                        <p class="text-lg font-semibold text-gray-900">{{ stats.entrepots }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-xl bg-white p-4 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-green-100 p-2">
                        <span class="text-xl text-green-600">💰</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-gray-600">Valeur Impactée</p>
                        <p class="text-lg font-semibold text-gray-900">{{ formatMontant(stats.valeurImpactee) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mb-6 rounded-xl bg-white p-6 shadow">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Entrepôt</label>
                    <select v-model="filtres.entrepot_id" class="w-full rounded-lg border px-3 py-2">
                        <option value="">Tous les entrepôts</option>
                        <option v-for="entrepot in entrepots" :key="entrepot.id" :value="entrepot.id">
                            {{ entrepot.libelle }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Type d'Alerte</label>
                    <select v-model="filtres.type_alerte" class="w-full rounded-lg border px-3 py-2">
                        <option value="">Toutes les alertes</option>
                        <option value="rupture">Ruptures</option>
                        <option value="alerte">En alerte</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Catégorie</label>
                    <select v-model="filtres.categorie_id" class="w-full rounded-lg border px-3 py-2">
                        <option value="">Toutes les catégories</option>
                        <option v-for="categorie in categories" :key="categorie.id" :value="categorie.id">
                            {{ categorie.libelle }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Actions</label>
                    <div class="flex space-x-2">
                        <button @click="actualiserAlertes" class="rounded-lg bg-blue-500 px-4 py-2 text-sm text-white hover:bg-blue-600">
                            🔄 Actualiser
                        </button>
                        <button @click="envoyerAlertesEmail" class="rounded-lg bg-green-500 px-4 py-2 text-sm text-white hover:bg-green-600">
                            📧 Envoyer Email
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alertes par entrepôt -->
        <div class="space-y-6">
            <div v-for="entrepot in alertesParEntrepot" :key="entrepot.id" class="overflow-hidden rounded-xl bg-white shadow">
                <div class="border-b bg-gray-50 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900">🏢 {{ entrepot.libelle }}</h3>
                        <div class="flex space-x-4 text-sm">
                            <span class="font-semibold text-red-600"> ❌ {{ entrepot.ruptures.length }} rupture(s) </span>
                            <span class="font-semibold text-yellow-600"> ⚠️ {{ entrepot.alertes.length }} alerte(s) </span>
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <!-- Ruptures -->
                    <div v-if="entrepot.ruptures.length > 0" class="mb-6">
                        <h4 class="text-md mb-3 flex items-center font-semibold text-red-700">
                            ❌ Articles en Rupture ({{ entrepot.ruptures.length }})
                        </h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                            <div v-for="stock in entrepot.ruptures" :key="stock.id" class="rounded-lg border border-red-200 bg-red-50 p-4">
                                <div class="mb-2 flex items-start justify-between">
                                    <h5 class="font-semibold text-red-800">{{ stock.article.nom }}</h5>
                                    <span class="rounded bg-red-200 px-2 py-1 text-xs text-red-800">Rupture</span>
                                </div>
                                <div class="space-y-1 text-sm text-gray-600">
                                    <p><strong>Code:</strong> {{ stock.article.code }}</p>
                                    <p><strong>Catégorie:</strong> {{ stock.article.categorie?.libelle || 'Non définie' }}</p>
                                    <p>
                                        <strong>Stock actuel:</strong>
                                        <span class="font-semibold text-red-600"
                                            >{{ displayNumber(stock.stock_actuel) }} {{ stock.article.unite }}</span
                                        >
                                    </p>
                                    <p><strong>Seuil d'alerte:</strong> {{ stock.seuil_alerte || 'Non défini' }} {{ stock.article.unite }}</p>
                                </div>
                                <div class="mt-3 flex space-x-2">
                                    <button @click="voirMouvements(stock)" class="rounded bg-blue-500 px-3 py-1 text-xs text-white hover:bg-blue-600">
                                        📋 Mouvements
                                    </button>
                                    <button
                                        @click="modifierSeuils(stock)"
                                        class="rounded bg-green-500 px-3 py-1 text-xs text-white hover:bg-green-600"
                                    >
                                        ⚙️ Seuils
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Alertes -->
                    <div v-if="entrepot.alertes.length > 0">
                        <h4 class="text-md mb-3 flex items-center font-semibold text-yellow-700">
                            ⚠️ Articles en Alerte ({{ entrepot.alertes.length }})
                        </h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                            <div v-for="stock in entrepot.alertes" :key="stock.id" class="rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                                <div class="mb-2 flex items-start justify-between">
                                    <h5 class="font-semibold text-yellow-800">{{ stock.article.nom }}</h5>
                                    <span class="rounded bg-yellow-200 px-2 py-1 text-xs text-yellow-800">Alerte</span>
                                </div>
                                <div class="space-y-1 text-sm text-gray-600">
                                    <p><strong>Code:</strong> {{ stock.article.code }}</p>
                                    <p><strong>Catégorie:</strong> {{ stock.article.categorie?.libelle || 'Non définie' }}</p>
                                    <p>
                                        <strong>Stock actuel:</strong>
                                        <span class="font-semibold text-yellow-600"
                                            >{{ displayNumber(stock.stock_actuel) }} {{ stock.article.unite }}</span
                                        >
                                    </p>
                                    <p><strong>Seuil d'alerte:</strong> {{ displayNumber(stock.seuil_alerte) }} {{ stock.article.unite }}</p>
                                </div>
                                <div class="mt-3 flex space-x-2">
                                    <button @click="voirMouvements(stock)" class="rounded bg-blue-500 px-3 py-1 text-xs text-white hover:bg-blue-600">
                                        📋 Mouvements
                                    </button>
                                    <button
                                        @click="modifierSeuils(stock)"
                                        class="rounded bg-green-500 px-3 py-1 text-xs text-white hover:bg-green-600"
                                    >
                                        ⚙️ Seuils
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Message si aucune alerte -->
                    <div v-if="entrepot.ruptures.length === 0 && entrepot.alertes.length === 0" class="py-8 text-center text-gray-500">
                        <div class="mb-4 text-4xl">✅</div>
                        <p>Aucune alerte pour cet entrepôt</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Message si aucune alerte globale -->
        <div v-if="alertesParEntrepot.length === 0" class="py-12 text-center text-gray-500">
            <div class="mb-4 text-6xl">🎉</div>
            <h3 class="mb-2 text-xl font-semibold">Aucune alerte de stock</h3>
            <p>Tous vos stocks sont dans des niveaux acceptables</p>
        </div>

        <!-- Modal pour modifier les seuils -->
        <div v-if="showModalSeuils" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="w-full max-w-md rounded-xl bg-white p-6">
                <h3 class="mb-4 text-lg font-semibold">Modifier les seuils - {{ stockSelectionne?.article?.nom }}</h3>

                <div class="space-y-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Stock Minimum</label>
                        <input v-model.number="formSeuils.stock_min" type="number" min="0" step="0.01" class="w-full rounded-lg border px-3 py-2" />
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Stock Maximum</label>
                        <input v-model.number="formSeuils.stock_max" type="number" min="0" step="0.01" class="w-full rounded-lg border px-3 py-2" />
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Seuil d'Alerte</label>
                        <input
                            v-model.number="formSeuils.seuil_alerte"
                            type="number"
                            min="0"
                            step="0.01"
                            class="w-full rounded-lg border px-3 py-2"
                        />
                    </div>
                </div>

                <div class="mt-6 flex space-x-3">
                    <button @click="sauvegarderSeuils" class="flex-1 rounded-lg bg-blue-500 py-2 text-white hover:bg-blue-600">Sauvegarder</button>
                    <button @click="showModalSeuils = false" class="flex-1 rounded-lg bg-gray-300 py-2 text-gray-700 hover:bg-gray-400">
                        Annuler
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const alertes = ref([]);
const entrepots = ref([]);
const categories = ref([]);
const stats = ref({
    ruptures: 0,
    alertes: 0,
    entrepots: 0,
    valeurImpactee: 0,
});

const filtres = ref({
    entrepot_id: '',
    type_alerte: '',
    categorie_id: '',
});

const showModalSeuils = ref(false);
const stockSelectionne = ref(null);
const formSeuils = ref({
    stock_min: 0,
    stock_max: 0,
    seuil_alerte: 0,
});

let intervalId = null;

// Computed properties
const alertesFiltres = computed(() => {
    return alertes.value.filter((alerte) => {
        if (filtres.value.entrepot_id && alerte.entrepot_id != filtres.value.entrepot_id) return false;
        if (filtres.value.categorie_id && alerte.article.categorie_id != filtres.value.categorie_id) return false;
        if (filtres.value.type_alerte) {
            const type = alerte.stock_actuel <= 0 ? 'rupture' : 'alerte';
            if (type !== filtres.value.type_alerte) return false;
        }
        return true;
    });
});

const alertesParEntrepot = computed(() => {
    const groupes = {};

    alertesFiltres.value.forEach((alerte) => {
        if (!groupes[alerte.entrepot_id]) {
            groupes[alerte.entrepot_id] = {
                id: alerte.entrepot_id,
                libelle: alerte.entrepot.libelle,
                ruptures: [],
                alertes: [],
            };
        }

        if (alerte.stock_actuel <= 0) {
            groupes[alerte.entrepot_id].ruptures.push(alerte);
        } else {
            groupes[alerte.entrepot_id].alertes.push(alerte);
        }
    });

    return Object.values(groupes);
});

// Methods
async function chargerAlertes() {
    try {
        const response = await axiosInstance.get('/api/stocks-par-entrepot/alertes');
        alertes.value = response.data;
        calculerStats();
    } catch (error) {
        console.error('Erreur lors du chargement des alertes:', error);
    }
}

async function chargerDonnees() {
    try {
        const [entrepotsResponse, categoriesResponse] = await Promise.all([axiosInstance.get('/api/agences'), axiosInstance.get('/api/categories')]);

        entrepots.value = entrepotsResponse.data;
        categories.value = categoriesResponse.data;
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
    }
}

function calculerStats() {
    const ruptures = alertes.value.filter((a) => a.stock_actuel <= 0);
    const alertes = alertes.value.filter((a) => a.stock_actuel > 0);
    const entrepotsUniques = new Set(alertes.value.map((a) => a.entrepot_id));

    stats.value = {
        ruptures: ruptures.length,
        alertes: alertes.length,
        entrepots: entrepotsUniques.size,
        valeurImpactee: alertes.value.reduce((total, alerte) => {
            const prix = alerte.article.prix_achat || alerte.article.prix_vente_ht || 0;
            return total + alerte.stock_actuel * prix;
        }, 0),
    };
}

function actualiserAlertes() {
    chargerAlertes();
}

async function envoyerAlertesEmail() {
    try {
        await axiosInstance.post('/api/stocks-par-entrepot/envoyer-alertes');
        alert('Alertes envoyées par email avec succès');
    } catch (error) {
        console.error("Erreur lors de l'envoi des alertes:", error);
        alert("Erreur lors de l'envoi des alertes");
    }
}

function modifierSeuils(stock) {
    stockSelectionne.value = stock;
    formSeuils.value = {
        stock_min: stock.stock_min || 0,
        stock_max: stock.stock_max || 0,
        seuil_alerte: stock.seuil_alerte || 0,
    };
    showModalSeuils.value = true;
}

async function sauvegarderSeuils() {
    try {
        await axiosInstance.put(`/api/stocks-par-entrepot/${stockSelectionne.value.id}`, formSeuils.value);

        // Mettre à jour l'alerte locale
        const index = alertes.value.findIndex((a) => a.id === stockSelectionne.value.id);
        if (index !== -1) {
            alertes.value[index] = { ...alertes.value[index], ...formSeuils.value };
        }

        showModalSeuils.value = false;
        actualiserAlertes();
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        alert('Erreur lors de la sauvegarde des seuils');
    }
}

function voirMouvements(stock) {
    // Rediriger vers la page des mouvements ou ouvrir un modal
}

function formatMontant(montant) {
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XAF' }).format(montant || 0);
}

// Lifecycle
onMounted(() => {
    chargerDonnees();
    chargerAlertes();

    // Actualiser toutes les 5 minutes
    intervalId = setInterval(chargerAlertes, 5 * 60 * 1000);
});

onUnmounted(() => {
    if (intervalId) {
        clearInterval(intervalId);
    }
});
</script>
