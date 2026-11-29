<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gradient-to-br from-gray-50 to-blue-50 p-6">
        <!-- En-tête avec sélecteur de période -->
        <div class="mb-6 flex items-center justify-between">
            <h1 class="text-3xl font-bold text-gray-800">📊 Vue d'Ensemble</h1>
            <div class="flex gap-2">
                <button
                    v-for="p in periodes"
                    :key="p.value"
                    @click="
                        periode = p.value;
                        chargerDonnees();
                    "
                    :class="[
                        'rounded-lg px-4 py-2 text-sm font-semibold transition-all',
                        periode === p.value ? 'bg-green-600 text-white shadow-lg' : 'bg-white text-gray-700 hover:bg-gray-100',
                    ]"
                >
                    {{ p.label }}
                </button>
            </div>
        </div>

        <!-- Chargement -->
        <div v-if="chargement" class="flex items-center justify-center py-20">
            <div class="text-center">
                <div class="mb-4 inline-block h-12 w-12 animate-spin rounded-full border-4 border-green-600 border-t-transparent"></div>
                <p class="text-gray-600">Chargement des données...</p>
            </div>
        </div>

        <div v-else>
            <!-- KPIs Principaux -->
            <div class="mb-6 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4">
                <!-- Chiffre d'affaires -->
                <div class="rounded-xl bg-gradient-to-br from-green-500 to-green-600 p-6 text-white shadow-xl">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-sm font-semibold opacity-90">Chiffre d'Affaires</h3>
                        <span class="text-2xl">💰</span>
                    </div>
                    <div class="mb-1 text-3xl font-bold">
                        {{ formatMontant(vueEnsemble.chiffre_affaires?.montant || 0) }}
                    </div>
                    <div class="flex items-center text-sm">
                        <span
                            :class="[
                                'rounded-full px-2 py-0.5 font-semibold',
                                (vueEnsemble.chiffre_affaires?.evolution || 0) >= 0 ? 'bg-green-700' : 'bg-red-500',
                            ]"
                        >
                            {{ (vueEnsemble.chiffre_affaires?.evolution || 0) >= 0 ? '↗' : '↘' }}
                            {{ trimDecimalZeros(Math.abs(vueEnsemble.chiffre_affaires?.evolution || 0).toFixed(1)) }}%
                        </span>
                        <span class="ml-2 opacity-90">vs période précédente</span>
                    </div>
                </div>

                <!-- Factures du jour -->
                <div class="rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 p-6 text-white shadow-xl">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-sm font-semibold opacity-90">Factures du Jour</h3>
                        <span class="text-2xl">📄</span>
                    </div>
                    <div class="mb-1 text-3xl font-bold">
                        {{ vueEnsemble.factures_du_jour?.nombre || 0 }}
                    </div>
                    <div class="text-sm opacity-90">
                        {{ formatMontant(vueEnsemble.factures_du_jour?.montant || 0) }}
                    </div>
                </div>

                <!-- Stock critique -->
                <div class="rounded-xl bg-gradient-to-br from-orange-500 to-orange-600 p-6 text-white shadow-xl">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-sm font-semibold opacity-90">Stock Critique</h3>
                        <span class="text-2xl">📦</span>
                    </div>
                    <div class="mb-1 text-3xl font-bold">
                        {{ vueEnsemble.stock_critique?.nombre || 0 }}
                    </div>
                    <div class="text-sm opacity-90">{{ vueEnsemble.stock_critique?.articles_en_rupture || 0 }} articles en rupture</div>
                </div>

                <!-- Trésorerie -->
                <div class="rounded-xl bg-gradient-to-br from-purple-500 to-purple-600 p-6 text-white shadow-xl">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-sm font-semibold opacity-90">Trésorerie</h3>
                        <span class="text-2xl">💳</span>
                    </div>
                    <div class="mb-1 text-3xl font-bold">
                        {{ formatMontant(vueEnsemble.tresorerie?.montant || 0) }}
                    </div>
                    <div class="flex items-center text-sm">
                        <span
                            :class="[
                                'rounded-full px-2 py-0.5 font-semibold',
                                (vueEnsemble.tresorerie?.evolution || 0) >= 0 ? 'bg-purple-700' : 'bg-red-500',
                            ]"
                        >
                            {{ (vueEnsemble.tresorerie?.evolution || 0) >= 0 ? '↗' : '↘' }}
                            {{ trimDecimalZeros(Math.abs(vueEnsemble.tresorerie?.evolution || 0).toFixed(1)) }}%
                        </span>
                    </div>
                </div>
            </div>

            <!-- Statistiques détaillées -->
            <div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Statistiques de la période -->
                <div class="rounded-xl bg-white p-6 shadow-lg">
                    <h3 class="mb-4 text-xl font-bold text-gray-800">📊 Statistiques de la Période</h3>
                    <div class="space-y-4">
                        <!-- Total des ventes -->
                        <div class="flex items-center justify-between rounded-lg bg-gradient-to-r from-green-50 to-green-100 p-4">
                            <div>
                                <p class="text-sm text-gray-600">Total des Ventes</p>
                                <p class="text-2xl font-bold text-green-700">{{ formatMontant(vueEnsemble.chiffre_affaires?.montant || 0) }}</p>
                            </div>
                            <div class="text-4xl">💰</div>
                        </div>

                        <!-- Nombre de factures -->
                        <div class="flex items-center justify-between rounded-lg bg-gradient-to-r from-blue-50 to-blue-100 p-4">
                            <div>
                                <p class="text-sm text-gray-600">Factures Validées</p>
                                <p class="text-2xl font-bold text-blue-700">{{ topClients.reduce((sum, c) => sum + (c.nombre_factures || 0), 0) }}</p>
                            </div>
                            <div class="text-4xl">📄</div>
                        </div>

                        <!-- Clients actifs -->
                        <div class="flex items-center justify-between rounded-lg bg-gradient-to-r from-purple-50 to-purple-100 p-4">
                            <div>
                                <p class="text-sm text-gray-600">Clients Actifs</p>
                                <p class="text-2xl font-bold text-purple-700">{{ topClients.length }}</p>
                            </div>
                            <div class="text-4xl">👥</div>
                        </div>

                        <!-- Valeur moyenne -->
                        <div class="flex items-center justify-between rounded-lg bg-gradient-to-r from-orange-50 to-orange-100 p-4">
                            <div>
                                <p class="text-sm text-gray-600">Valeur Moyenne Facture</p>
                                <p class="text-2xl font-bold text-orange-700">
                                    {{
                                        formatMontant(
                                            topClients.reduce((sum, c) => sum + (c.nombre_factures || 0), 0) > 0
                                                ? (vueEnsemble.chiffre_affaires?.montant || 0) /
                                                      topClients.reduce((sum, c) => sum + (c.nombre_factures || 0), 0)
                                                : 0,
                                        )
                                    }}
                                </p>
                            </div>
                            <div class="text-4xl">📊</div>
                        </div>
                    </div>
                </div>

                <!-- Top Clients -->
                <div class="rounded-xl bg-white p-6 shadow-lg">
                    <h3 class="mb-4 text-xl font-bold text-gray-800">🏆 Top 5 Clients</h3>
                    <div class="space-y-3">
                        <div
                            v-for="(client, index) in topClients"
                            :key="client.id"
                            class="flex cursor-pointer items-center justify-between rounded-lg border border-gray-200 p-4 transition-all hover:border-green-500 hover:bg-green-50"
                        >
                            <div class="flex items-center gap-4">
                                <div
                                    class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-green-400 to-green-600 text-lg font-bold text-white"
                                >
                                    {{ index + 1 }}
                                </div>
                                <div>
                                    <div class="font-semibold text-gray-800">{{ client.nom }}</div>
                                    <div class="text-sm text-gray-600">
                                        {{ client.nombre_factures }} facture{{ client.nombre_factures > 1 ? 's' : '' }}
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="font-bold text-green-600">{{ formatMontant(client.total_ca) }}</div>
                                <div :class="['text-sm font-semibold', client.evolution >= 0 ? 'text-green-600' : 'text-red-600']">
                                    {{ client.evolution >= 0 ? '+' : '' }}{{ client.evolution }}%
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-if="topClients.length === 0" class="py-8 text-center text-gray-500">Aucun client pour cette période</div>
                </div>
            </div>

            <!-- Alertes et Activité Récente -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Alertes Urgentes -->
                <div class="rounded-xl bg-white p-6 shadow-lg">
                    <h3 class="mb-4 text-xl font-bold text-gray-800">🚨 Alertes Urgentes</h3>
                    <div class="max-h-96 space-y-3 overflow-y-auto">
                        <div
                            v-for="(alerte, index) in alertesUrgentes"
                            :key="index"
                            :class="[
                                'cursor-pointer rounded-lg border-l-4 p-3 transition-all hover:bg-gray-50',
                                alerte.priorite === 'haute'
                                    ? 'border-red-500 bg-red-50'
                                    : alerte.priorite === 'moyenne'
                                      ? 'border-orange-500 bg-orange-50'
                                      : 'border-yellow-500 bg-yellow-50',
                            ]"
                        >
                            <div class="flex items-start gap-2">
                                <span class="text-lg">
                                    {{ alerte.type === 'stock_rupture' ? '📦' : alerte.type === 'echeance_paiement' ? '⏰' : '⚠️' }}
                                </span>
                                <div class="flex-1">
                                    <div class="font-semibold text-gray-800">{{ alerte.titre }}</div>
                                    <div class="text-sm text-gray-600">{{ alerte.message }}</div>
                                    <div class="mt-1 text-xs text-gray-500">
                                        {{ formatDate(alerte.date) }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-if="alertesUrgentes.length === 0" class="py-8 text-center text-gray-500">Aucune alerte urgente</div>
                </div>

                <!-- Activité Récente -->
                <div class="rounded-xl bg-white p-6 shadow-lg">
                    <h3 class="mb-4 text-xl font-bold text-gray-800">📋 Activité Récente</h3>
                    <div class="max-h-96 space-y-3 overflow-y-auto">
                        <div
                            v-for="(activite, index) in activiteRecente"
                            :key="index"
                            class="rounded-lg border border-gray-200 p-3 transition-all hover:border-blue-500 hover:bg-blue-50"
                        >
                            <div class="flex items-start gap-2">
                                <span class="text-lg">{{ activite.icon }}</span>
                                <div class="flex-1">
                                    <div class="font-semibold text-gray-800">{{ activite.titre }}</div>
                                    <div class="text-sm text-gray-600">{{ activite.description }}</div>
                                    <div class="mt-1 text-xs text-gray-500">
                                        {{ formatDate(activite.date) }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-if="activiteRecente.length === 0" class="py-8 text-center text-gray-500">Aucune activité récente</div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { useDataRefresh } from '@/composables/useDataRefresh';
import axiosInstance from '@/lib/axios';
import { trimDecimalZeros } from '@/lib/numberDisplay';
import { onMounted, ref, watch } from 'vue';

// État
const chargement = ref(true);
const periode = ref('mois');
const vueEnsemble = ref<any>({});
const evolutionVentes = ref<any[]>([]);
const topClients = ref<any[]>([]);
const alertesUrgentes = ref<any[]>([]);
const activiteRecente = ref<any[]>([]);

const periodes = [
    { value: 'jour', label: "Aujourd'hui" },
    { value: 'semaine', label: 'Semaine' },
    { value: 'mois', label: 'Mois' },
    { value: 'annee', label: 'Année' },
];

// Charger les données
const chargerDonnees = async () => {
    chargement.value = true;
    try {
        const response = await axiosInstance.get('/api/dashboard', {
            params: { periode: periode.value },
        });

        vueEnsemble.value = response.data.vue_ensemble || {};
        evolutionVentes.value = response.data.evolution_ventes || [];
        topClients.value = response.data.top_clients || [];
        alertesUrgentes.value = response.data.alertes_urgentes || [];
        activiteRecente.value = response.data.activites_recentes || [];
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
    } finally {
        chargement.value = false;
    }
};

// Formater un montant
const formatMontant = (montant: number) => {
    return (
        new Intl.NumberFormat('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0,
        }).format(montant) + ' FCFA'
    );
};

// Formater une date
const formatDate = (date: string | Date) => {
    const d = new Date(date);
    const now = new Date();
    const diff = now.getTime() - d.getTime();
    const minutes = Math.floor(diff / 60000);
    const hours = Math.floor(diff / 3600000);
    const days = Math.floor(diff / 86400000);

    if (minutes < 1) return "À l'instant";
    if (minutes < 60) return `Il y a ${minutes} min`;
    if (hours < 24) return `Il y a ${hours}h`;
    if (days < 7) return `Il y a ${days} jour${days > 1 ? 's' : ''}`;

    return d.toLocaleDateString('fr-FR', {
        day: 'numeric',
        month: 'short',
        year: d.getFullYear() !== now.getFullYear() ? 'numeric' : undefined,
    });
};

// Watcher pour recharger les données quand la période change
watch(periode, () => {
    chargerDonnees();
});

// Charger les données au montage
useDataRefresh(
    [
        'factures',
        'proformas',
        'avoirs',
        'bons-commandes',
        'bordereaux',
        'livraisons',
        'stock',
        'articles',
        'clients',
        'creances',
        'reglements',
        'encaissements',
        'decaissements',
        'caisses',
        'mouvements-caisse',
        'tresorerie',
        'banques',
        'operations-bancaires',
        'production',
        'inventaires',
        'agences',
        'commerciaux',
        'vendeurs',
        'modes-paiement',
        'comptabilite',
    ],
    async () => {
        await chargerDonnees();
    },
);

onMounted(() => {
    chargerDonnees();
});
</script>

<style scoped>
/* Animations personnalisées */
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.rounded-xl {
    animation: fadeIn 0.5s ease-out;
}

/* Barre de défilement personnalisée */
.overflow-y-auto::-webkit-scrollbar {
    width: 6px;
}

.overflow-y-auto::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.overflow-y-auto::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 10px;
}

.overflow-y-auto::-webkit-scrollbar-thumb:hover {
    background: #555;
}
</style>
