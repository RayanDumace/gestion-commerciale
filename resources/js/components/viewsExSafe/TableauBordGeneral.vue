<template>
    <div class="min-h-screen bg-gradient-to-br from-gray-50 to-blue-50 p-6">
        <!-- Modale pour les détails -->
        <ModalDetail :show="showModal" :titre="modalTitre" @close="fermerModal">
            <!-- Détails du client -->
            <div v-if="modalContenu?.type === 'client'" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm font-semibold text-gray-600">Code</label>
                        <p class="text-gray-800">{{ modalContenu.data.code }}</p>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-600">Type</label>
                        <p class="text-gray-800">{{ modalContenu.data.type }}</p>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-600">Téléphone</label>
                        <p class="text-gray-800">{{ modalContenu.data.telephone }}</p>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-600">CA Total</label>
                        <p class="text-lg font-bold text-green-600">{{ formatMontant(modalContenu.data.total_ca) }}</p>
                    </div>
                </div>
                <div>
                    <label class="text-sm font-semibold text-gray-600">Adresse</label>
                    <p class="text-gray-800">{{ modalContenu.data.adresse }}</p>
                </div>
                <div class="rounded-lg bg-green-50 p-4">
                    <p class="text-sm text-gray-600">Nombre de factures: <span class="font-bold text-green-600">{{ modalContenu.data.nombre_factures }}</span></p>
                    <p class="text-sm text-gray-600">Évolution: <span :class="modalContenu.data.evolution >= 0 ? 'text-green-600' : 'text-red-600'" class="font-bold">{{ modalContenu.data.evolution >= 0 ? '+' : '' }}{{ modalContenu.data.evolution }}%</span></p>
                </div>
            </div>

            <!-- Détails d'une alerte stock -->
            <div v-else-if="modalContenu?.type === 'stock_rupture'" class="space-y-4">
                <div class="rounded-lg border-l-4 border-red-500 bg-red-50 p-4">
                    <p class="font-semibold text-red-800">{{ modalContenu.alerte.message }}</p>
                </div>
                <div v-if="modalContenu.data.article" class="space-y-3">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="text-sm font-semibold text-gray-600">Article</label>
                            <p class="text-gray-800">{{ modalContenu.data.article.nom }}</p>
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-gray-600">Code</label>
                            <p class="text-gray-800">{{ modalContenu.data.article.code }}</p>
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-gray-600">Stock actuel</label>
                            <p class="text-lg font-bold text-red-600">{{ modalContenu.data.article.stock_actuel }}</p>
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-gray-600">Stock minimum</label>
                            <p class="text-gray-800">{{ modalContenu.data.article.stock_min }}</p>
                        </div>
                    </div>
                    <div v-if="modalContenu.data.stocks_par_entrepot && modalContenu.data.stocks_par_entrepot.length > 0">
                        <label class="mb-2 block text-sm font-semibold text-gray-600">Stock par entrepôt</label>
                        <div class="space-y-2">
                            <div
                                v-for="stock in modalContenu.data.stocks_par_entrepot"
                                :key="stock.id"
                                class="flex justify-between rounded-lg bg-gray-50 p-3"
                            >
                                <span class="text-gray-700">Entrepôt #{{ stock.entrepot_id }}</span>
                                <span :class="stock.stock_actuel <= 0 ? 'text-red-600' : 'text-gray-800'" class="font-semibold">
                                    {{ stock.stock_actuel }} unités
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Détails d'une alerte échéance -->
            <div v-else-if="modalContenu?.type === 'echeance_paiement'" class="space-y-4">
                <div class="rounded-lg border-l-4 border-orange-500 bg-orange-50 p-4">
                    <p class="font-semibold text-orange-800">{{ modalContenu.alerte.message }}</p>
                </div>
                <div v-if="modalContenu.data.facture" class="space-y-3">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="text-sm font-semibold text-gray-600">Facture</label>
                            <p class="text-gray-800">{{ modalContenu.data.facture.code_facture }}</p>
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-gray-600">Date d'échéance</label>
                            <p class="text-gray-800">{{ new Date(modalContenu.data.facture.date_echeance).toLocaleDateString('fr-FR') }}</p>
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-gray-600">Montant total</label>
                            <p class="text-lg font-bold text-gray-800">{{ formatMontant(modalContenu.data.facture.total_ttc) }}</p>
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-gray-600">Reste à payer</label>
                            <p class="text-lg font-bold text-orange-600">{{ formatMontant(modalContenu.data.reste_a_payer) }}</p>
                        </div>
                    </div>
                    <div v-if="modalContenu.data.facture.client">
                        <label class="text-sm font-semibold text-gray-600">Client</label>
                        <p class="text-gray-800">{{ modalContenu.data.facture.client.nom }}</p>
                    </div>
                    <div v-if="modalContenu.data.facture.paiements && modalContenu.data.facture.paiements.length > 0">
                        <label class="mb-2 block text-sm font-semibold text-gray-600">Historique des paiements</label>
                        <div class="space-y-2">
                            <div
                                v-for="paiement in modalContenu.data.facture.paiements"
                                :key="paiement.id"
                                class="flex justify-between rounded-lg bg-gray-50 p-3"
                            >
                                <span class="text-gray-700">{{ new Date(paiement.date_paiement).toLocaleDateString('fr-FR') }}</span>
                                <span class="font-semibold text-green-600">{{ formatMontant(paiement.montant) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Détails d'une alerte seuil dépassé -->
            <div v-else-if="modalContenu?.type === 'seuil_depasse'" class="space-y-4">
                <div class="rounded-lg border-l-4 border-red-500 bg-red-50 p-4">
                    <p class="font-semibold text-red-800">{{ modalContenu.alerte.message }}</p>
                </div>
                <div v-if="modalContenu.data.client" class="space-y-3">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="text-sm font-semibold text-gray-600">Client</label>
                            <p class="text-gray-800">{{ modalContenu.data.client.nom }}</p>
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-gray-600">Code</label>
                            <p class="text-gray-800">{{ modalContenu.data.client.code }}</p>
                        </div>
                        <div class="col-span-2">
                            <label class="text-sm font-semibold text-gray-600">Montant des créances</label>
                            <p class="text-2xl font-bold text-red-600">{{ formatMontant(modalContenu.alerte.data.montant_creances) }}</p>
                        </div>
                    </div>
                    <div v-if="modalContenu.data.client.factures_table && modalContenu.data.client.factures_table.length > 0">
                        <label class="mb-2 block text-sm font-semibold text-gray-600">Factures impayées</label>
                        <div class="space-y-2">
                            <div
                                v-for="facture in modalContenu.data.client.factures_table"
                                :key="facture.id"
                                class="flex justify-between rounded-lg bg-gray-50 p-3"
                            >
                                <div>
                                    <p class="font-semibold text-gray-800">{{ facture.code_facture }}</p>
                                    <p class="text-sm text-gray-600">{{ new Date(facture.date_facture).toLocaleDateString('fr-FR') }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="font-semibold text-red-600">{{ formatMontant(facture.total_ttc - facture.acompte) }}</p>
                                    <p class="text-sm text-gray-600">à payer</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </ModalDetail>
        <!-- En-tête avec sélecteur de période -->
        <div class="mb-6 flex items-center justify-between">
            <h1 class="text-3xl font-bold text-gray-800">📊 Tableau de Bord</h1>
            <div class="flex gap-2">
                <button
                    v-for="p in periodes"
                    :key="p.value"
                    @click="periode = p.value; chargerDonnees()"
                    :class="[
                        'rounded-lg px-4 py-2 font-semibold transition-all',
                        periode === p.value
                            ? 'bg-green-600 text-white shadow-lg'
                            : 'bg-white text-gray-700 hover:bg-gray-100',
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
            <!-- Vue d'ensemble - Statistiques principales -->
            <div class="mb-6 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4">
                <!-- Chiffre d'affaires -->
                <div class="rounded-xl bg-gradient-to-br from-green-500 to-green-600 p-6 text-white shadow-lg">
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
                            {{ Math.abs(vueEnsemble.chiffre_affaires?.evolution || 0) }}%
                        </span>
                        <span class="ml-2 opacity-90">vs période précédente</span>
                    </div>
                </div>

                <!-- Factures du jour -->
                <div class="rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 p-6 text-white shadow-lg">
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
                <div class="rounded-xl bg-gradient-to-br from-orange-500 to-orange-600 p-6 text-white shadow-lg">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-sm font-semibold opacity-90">Stock Critique</h3>
                        <span class="text-2xl">📦</span>
                    </div>
                    <div class="mb-1 text-3xl font-bold">
                        {{ vueEnsemble.stock_critique?.nombre || 0 }}
                    </div>
                    <div class="text-sm opacity-90">
                        {{ vueEnsemble.stock_critique?.articles_en_rupture || 0 }} articles en rupture
                    </div>
                </div>

                <!-- Trésorerie -->
                <div class="rounded-xl bg-gradient-to-br from-purple-500 to-purple-600 p-6 text-white shadow-lg">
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
                            {{ Math.abs(vueEnsemble.tresorerie?.evolution || 0) }}%
                        </span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Colonne gauche (2/3) -->
                <div class="space-y-6 lg:col-span-2">
                    <!-- Évolution des ventes -->
                    <div class="rounded-xl bg-white p-6 shadow-lg">
                        <h2 class="mb-4 text-xl font-bold text-gray-800">📈 Évolution des Ventes</h2>
                        <div class="h-80">
                            <canvas ref="chartCanvas"></canvas>
                        </div>
                    </div>

                    <!-- Top 5 Clients -->
                    <div class="rounded-xl bg-white p-6 shadow-lg">
                        <h2 class="mb-4 text-xl font-bold text-gray-800">🏆 Top 5 Clients</h2>
                        <div class="space-y-3">
                            <div
                                v-for="(client, index) in topClients"
                                :key="client.id"
                                class="flex cursor-pointer items-center justify-between rounded-lg border border-gray-200 p-4 transition-all hover:border-green-500 hover:bg-green-50"
                                @click="afficherDetailClient(client)"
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
                                    <div
                                        :class="[
                                            'text-sm font-semibold',
                                            client.evolution >= 0 ? 'text-green-600' : 'text-red-600',
                                        ]"
                                    >
                                        {{ client.evolution >= 0 ? '+' : '' }}{{ client.evolution }}%
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div v-if="topClients.length === 0" class="py-8 text-center text-gray-500">
                            Aucun client pour cette période
                        </div>
                    </div>
                </div>

                <!-- Colonne droite (1/3) -->
                <div class="space-y-6">
                    <!-- Alertes urgentes -->
                    <div class="rounded-xl bg-white p-6 shadow-lg">
                        <h2 class="mb-4 text-xl font-bold text-gray-800">🚨 Alertes Urgentes</h2>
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
                                @click="afficherDetailAlerte(alerte)"
                            >
                                <div class="flex items-start gap-2">
                                    <span class="text-lg">
                                        {{
                                            alerte.type === 'stock_rupture'
                                                ? '📦'
                                                : alerte.type === 'echeance_paiement'
                                                  ? '⏰'
                                                  : '⚠️'
                                        }}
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
                        <div v-if="alertesUrgentes.length === 0" class="py-8 text-center text-gray-500">
                            Aucune alerte urgente
                        </div>
                    </div>

                    <!-- Activité récente -->
                    <div class="rounded-xl bg-white p-6 shadow-lg">
                        <h2 class="mb-4 text-xl font-bold text-gray-800">📋 Activité Récente</h2>
                        <div class="max-h-96 space-y-3 overflow-y-auto">
                            <div
                                v-for="(activite, index) in activitesRecentes"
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
                        <div v-if="activitesRecentes.length === 0" class="py-8 text-center text-gray-500">
                            Aucune activité récente
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref, onMounted, watch, nextTick } from 'vue';
import axiosInstance from '@/lib/axios';
import { Chart, registerables } from 'chart.js';
import ModalDetail from '@/components/ui/ModalDetail.vue';

Chart.register(...registerables);

// État
const chargement = ref(true);
const periode = ref('mois');
const vueEnsemble = ref<any>({});
const evolutionVentes = ref<any[]>([]);
const topClients = ref<any[]>([]);
const alertesUrgentes = ref<any[]>([]);
const activitesRecentes = ref<any[]>([]);
const chartCanvas = ref<HTMLCanvasElement | null>(null);
let chartInstance: Chart | null = null;

const periodes = [
    { value: 'jour', label: 'Aujourd\'hui' },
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
        activitesRecentes.value = response.data.activites_recentes || [];

        // Mettre à jour le graphique
        await nextTick();
        creerGraphique();
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
    } finally {
        chargement.value = false;
    }
};

// Créer le graphique des ventes
const creerGraphique = () => {
    if (!chartCanvas.value) return;

    // Détruire l'ancien graphique s'il existe
    if (chartInstance) {
        chartInstance.destroy();
    }

    const ctx = chartCanvas.value.getContext('2d');
    if (!ctx) return;

    chartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: evolutionVentes.value.map((v) => v.date),
            datasets: [
                {
                    label: 'Montant des ventes (FCFA)',
                    data: evolutionVentes.value.map((v) => v.montant),
                    borderColor: 'rgb(34, 197, 94)',
                    backgroundColor: 'rgba(34, 197, 94, 0.1)',
                    tension: 0.4,
                    fill: true,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false,
                },
                tooltip: {
                    callbacks: {
                        label: (context) => {
                            return formatMontant(context.parsed.y);
                        },
                    },
                },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: (value) => {
                            return formatMontantCourt(value as number);
                        },
                    },
                },
            },
        },
    });
};

// Formater un montant
const formatMontant = (montant: number) => {
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(montant) + ' FCFA';
};

// Formater un montant en version courte (pour les axes)
const formatMontantCourt = (montant: number) => {
    if (montant >= 1000000) {
        return (montant / 1000000).toFixed(1) + 'M';
    } else if (montant >= 1000) {
        return (montant / 1000).toFixed(0) + 'K';
    }
    return montant.toString();
};

// Formater une date
const formatDate = (date: string | Date) => {
    const d = new Date(date);
    const now = new Date();
    const diff = now.getTime() - d.getTime();
    const minutes = Math.floor(diff / 60000);
    const hours = Math.floor(diff / 3600000);
    const days = Math.floor(diff / 86400000);

    if (minutes < 1) return 'À l\'instant';
    if (minutes < 60) return `Il y a ${minutes} min`;
    if (hours < 24) return `Il y a ${hours}h`;
    if (days < 7) return `Il y a ${days} jour${days > 1 ? 's' : ''}`;
    
    return d.toLocaleDateString('fr-FR', { 
        day: 'numeric', 
        month: 'short',
        year: d.getFullYear() !== now.getFullYear() ? 'numeric' : undefined
    });
};

// État pour la modale
const showModal = ref(false);
const modalTitre = ref('');
const modalContenu = ref<any>(null);

// Afficher les détails d'un client
const afficherDetailClient = async (client: any) => {
    modalTitre.value = `Détails du client: ${client.nom}`;
    modalContenu.value = {
        type: 'client',
        data: client,
    };
    showModal.value = true;
};

// Afficher les détails d'une alerte
const afficherDetailAlerte = async (alerte: any) => {
    modalTitre.value = alerte.titre;
    try {
        const itemId = alerte.data.article_id || alerte.data.facture_id || alerte.data.client_id;
        const response = await axiosInstance.get(`/api/dashboard/alerte/${alerte.type}/${itemId}`);
        modalContenu.value = {
            type: alerte.type,
            data: response.data,
            alerte: alerte,
        };
        showModal.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement des détails:', error);
    }
};

const fermerModal = () => {
    showModal.value = false;
    modalContenu.value = null;
};

// Watcher pour recharger les données quand la période change
watch(periode, () => {
    chargerDonnees();
});

// Charger les données au montage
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

