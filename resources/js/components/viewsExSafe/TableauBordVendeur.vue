<template>
    <div class="space-y-6 p-6">
        <!-- Header Section -->
        <div class="rounded-lg bg-gradient-to-r from-blue-500 to-purple-500 p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="mb-2 text-3xl font-bold">🛒 Tableau de Bord Vendeur</h1>
                    <p v-if="vendeur" class="text-lg">
                        Bienvenue, <span class="font-semibold">{{ vendeur.nom_complet }}</span>
                        <span v-if="vendeur.agence" class="ml-2 text-sm opacity-90">• {{ vendeur.agence.libelle }}</span>
                    </p>
                </div>
                <button
                    @click="chargerDonnees"
                    :disabled="loading"
                    class="flex items-center gap-2 rounded-lg bg-white/20 px-4 py-2 font-semibold transition hover:bg-white/30 disabled:cursor-not-allowed disabled:opacity-50"
                    title="Rafraîchir les données"
                >
                    <span v-if="!loading">🔄</span>
                    <span
                        v-else
                        class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-solid border-white border-r-transparent"
                    ></span>
                    <span>Actualiser</span>
                </button>
            </div>
        </div>

        <!-- Loading State -->
        <div v-if="loading" class="flex items-center justify-center p-12">
            <div class="text-center">
                <div class="inline-block h-12 w-12 animate-spin rounded-full border-4 border-solid border-blue-600 border-r-transparent"></div>
                <p class="mt-4 text-gray-600">Chargement de vos données...</p>
            </div>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="rounded-lg border border-red-200 bg-red-50 p-6">
            <div class="flex items-center gap-3 text-red-700">
                <span class="text-2xl">⚠️</span>
                <div>
                    <h3 class="font-semibold">Erreur de chargement</h3>
                    <p class="text-sm">{{ error }}</p>
                </div>
            </div>
        </div>

        <!-- Dashboard Content -->
        <div v-else>
            <!-- Statistiques Cards -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <!-- Factures du Jour -->
                <div class="rounded-lg border-l-4 border-blue-500 bg-white p-6 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Factures du Jour</p>
                            <p class="mt-1 text-2xl font-bold text-gray-900">{{ statistiques.factures_jour }}</p>
                            <p class="mt-1 text-xs text-gray-500">{{ formatMontant(statistiques.montant_jour) }} FCFA</p>
                        </div>
                        <div class="text-4xl text-blue-500">📅</div>
                    </div>
                </div>

                <!-- Factures du Mois -->
                <div class="rounded-lg border-l-4 border-green-500 bg-white p-6 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Factures du Mois</p>
                            <p class="mt-1 text-2xl font-bold text-gray-900">{{ statistiques.factures_mois }}</p>
                            <p class="mt-1 text-xs text-gray-500">{{ formatMontant(statistiques.montant_mois) }} FCFA</p>
                        </div>
                        <div class="text-4xl text-green-500">📊</div>
                    </div>
                </div>

                <!-- Documents Confirmés -->
                <div class="rounded-lg border-l-4 border-orange-500 bg-white p-6 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Documents Confirmés</p>
                            <p class="mt-1 text-2xl font-bold text-gray-900">{{ statistiques.factures_confirmees }}</p>
                            <p class="mt-1 text-xs text-gray-500">En attente de validation</p>
                        </div>
                        <div class="text-4xl text-orange-500">⏳</div>
                    </div>
                </div>

                <!-- Factures Validées -->
                <div class="rounded-lg border-l-4 border-purple-500 bg-white p-6 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Factures Validées</p>
                            <p class="mt-1 text-2xl font-bold text-gray-900">{{ statistiques.factures_validees }}</p>
                            <p class="mt-1 text-xs text-gray-500">{{ formatMontant(statistiques.montant_total) }} FCFA</p>
                        </div>
                        <div class="text-4xl text-purple-500">✅</div>
                    </div>
                </div>
            </div>

            <!-- Répartition des factures par statut -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Graphique des statuts -->
                <div class="rounded-lg bg-white p-6 shadow-md">
                    <h2 class="mb-4 flex items-center gap-2 text-xl font-bold text-gray-800">📈 Répartition par Statut</h2>
                    <div class="relative h-64">
                        <canvas ref="statutChart"></canvas>
                    </div>
                </div>

                <!-- Graphique des ventes par période -->
                <div class="rounded-lg bg-white p-6 shadow-md">
                    <h2 class="mb-4 flex items-center gap-2 text-xl font-bold text-gray-800">📊 Ventes des 7 derniers jours</h2>
                    <div class="relative h-64">
                        <canvas ref="ventesChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Détails des factures -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Documents en brouillon -->
                <div class="rounded-lg bg-white p-6 shadow-md">
                    <h3 class="mb-4 flex items-center gap-2 text-lg font-bold text-gray-800"><span class="text-orange-500">📝</span> Brouillons</h3>
                    <div class="space-y-3">
                        <div v-if="statistiques.brouillons && statistiques.brouillons.length > 0">
                            <div
                                v-for="item in statistiques.brouillons.slice(0, 5)"
                                :key="`${item.type}-${item.id}`"
                                :class="[
                                    'rounded border p-3 transition',
                                    item.type === 'facture'
                                        ? 'border-orange-300 bg-orange-50 hover:bg-orange-100'
                                        : item.type === 'proforma'
                                          ? 'border-blue-300 bg-blue-50 hover:bg-blue-100'
                                          : 'border-purple-300 bg-purple-50 hover:bg-purple-100',
                                ]"
                            >
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <div class="mb-1 flex items-center gap-2">
                                            <span v-if="item.type === 'facture'" class="text-lg">🧾</span>
                                            <span v-else-if="item.type === 'proforma'" class="text-lg">📋</span>
                                            <span v-else class="text-lg">📦</span>
                                            <p class="text-sm font-semibold text-gray-900">{{ item.code_facture }}</p>
                                            <span
                                                v-if="item.type === 'facture'"
                                                class="rounded bg-green-600 px-2 py-0.5 text-xs font-bold text-white"
                                            >
                                                FACTURE
                                            </span>
                                            <span
                                                v-else-if="item.type === 'proforma'"
                                                class="rounded bg-blue-600 px-2 py-0.5 text-xs font-bold text-white"
                                            >
                                                PROFORMA
                                            </span>
                                            <span v-else class="rounded bg-purple-600 px-2 py-0.5 text-xs font-bold text-white"> BON COMMANDE </span>
                                        </div>
                                        <p class="mb-1 text-xs text-gray-600">{{ item.acheteur }}</p>
                                        <p class="text-xs font-medium text-orange-700">📝 Statut: Brouillon</p>

                                        <!-- Détails supplémentaires pour Proforma -->
                                        <div v-if="item.type === 'proforma' && item.date_validite" class="mt-1">
                                            <p class="text-xs text-gray-500">📅 Validité: {{ formatDateSimple(item.date_validite) }}</p>
                                        </div>

                                        <!-- Détails supplémentaires pour Bon de Commande -->
                                        <div v-if="item.type === 'bon_commande' && item.date_livraison_souhaitee" class="mt-1">
                                            <p class="text-xs text-gray-500">📦 Livraison: {{ formatDateSimple(item.date_livraison_souhaitee) }}</p>
                                        </div>
                                    </div>
                                    <div class="ml-2 text-right">
                                        <p class="text-sm font-bold text-orange-600">{{ formatMontant(item.total_ttc) }}</p>
                                        <p class="text-xs text-gray-500">{{ formatDate(item.created_at) }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p v-else class="py-4 text-center text-sm text-gray-500 italic">Aucun brouillon</p>
                    </div>
                </div>

                <!-- Factures, Proformas et Bons de Commande en attente -->
                <div class="rounded-lg bg-white p-6 shadow-md">
                    <h3 class="mb-4 flex items-center gap-2 text-lg font-bold text-gray-800"><span class="text-yellow-500">⏳</span> En Attente</h3>
                    <div class="space-y-3">
                        <div v-if="statistiques.en_attente && statistiques.en_attente.length > 0">
                            <div
                                v-for="item in statistiques.en_attente.slice(0, 5)"
                                :key="`${item.type}-${item.id}`"
                                :class="[
                                    'rounded border-2 p-3 transition',
                                    item.type === 'facture'
                                        ? 'border-green-400 bg-green-50 hover:bg-green-100'
                                        : item.type === 'proforma'
                                          ? 'border-blue-400 bg-blue-50 hover:bg-blue-100'
                                          : 'border-purple-400 bg-purple-50 hover:bg-purple-100',
                                ]"
                            >
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <div class="mb-2 flex items-center gap-2">
                                            <span v-if="item.type === 'facture'" class="text-2xl">🧾</span>
                                            <span v-else-if="item.type === 'proforma'" class="text-2xl">📋</span>
                                            <span v-else class="text-2xl">📦</span>
                                            <p class="text-base font-bold text-gray-900">{{ item.code_facture }}</p>
                                            <span
                                                v-if="item.type === 'facture'"
                                                class="rounded bg-green-600 px-2.5 py-1 text-xs font-bold text-white shadow-sm"
                                            >
                                                FACTURE VENTE DIRECTE
                                            </span>
                                            <span
                                                v-else-if="item.type === 'proforma'"
                                                class="rounded bg-blue-600 px-2.5 py-1 text-xs font-bold text-white shadow-sm"
                                            >
                                                PROFORMA
                                            </span>
                                            <span v-else class="rounded bg-purple-600 px-2.5 py-1 text-xs font-bold text-white shadow-sm">
                                                BON DE COMMANDE
                                            </span>
                                        </div>
                                        <p class="mb-2 text-sm font-medium text-gray-700">{{ item.acheteur }}</p>
                                        <p
                                            class="mb-2 text-xs font-bold"
                                            :class="{
                                                'text-yellow-700': item.statut === 'en_attente',
                                                'text-orange-700': item.statut === 'brouillon',
                                                'text-green-700':
                                                    item.statut === 'validée' ||
                                                    item.statut === 'validee' ||
                                                    item.statut === 'valide' ||
                                                    item.statut === 'confirme',
                                                'text-red-700': item.statut === 'annulée' || item.statut === 'annulee' || item.statut === 'annule',
                                            }"
                                        >
                                            <span v-if="item.statut === 'en_attente'">⏳ Statut: En attente de validation</span>
                                            <span v-else-if="item.statut === 'brouillon'">📝 Statut: Brouillon</span>
                                            <span
                                                v-else-if="
                                                    item.statut === 'validée' ||
                                                    item.statut === 'validee' ||
                                                    item.statut === 'valide' ||
                                                    item.statut === 'confirme'
                                                "
                                                >✅ Statut: {{ item.statut === 'confirme' ? 'Confirmé' : 'Validé' }}</span
                                            >
                                            <span v-else-if="item.statut === 'annulée' || item.statut === 'annulee' || item.statut === 'annule'"
                                                >❌ Statut: Annulé</span
                                            >
                                            <span v-else>📄 Statut: {{ item.statut }}</span>
                                        </p>

                                        <!-- Détails supplémentaires pour Proforma -->
                                        <div v-if="item.type === 'proforma'" class="mt-2 space-y-1 rounded bg-blue-100/50 p-2">
                                            <p v-if="item.date_validite" class="text-xs font-medium text-gray-700">
                                                📅 <span class="font-semibold">Validité:</span> {{ formatDateSimple(item.date_validite) }}
                                            </p>
                                            <p v-if="item.mode_paiement" class="text-xs font-medium text-gray-700">
                                                💳 <span class="font-semibold">Paiement:</span> {{ item.mode_paiement }}
                                            </p>
                                        </div>

                                        <!-- Détails supplémentaires pour Bon de Commande -->
                                        <div v-if="item.type === 'bon_commande'" class="mt-2 space-y-1 rounded bg-purple-100/50 p-2">
                                            <p v-if="item.date_livraison_souhaitee" class="text-xs font-medium text-gray-700">
                                                📦 <span class="font-semibold">Livraison souhaitée:</span>
                                                {{ formatDateSimple(item.date_livraison_souhaitee) }}
                                            </p>
                                        </div>

                                        <!-- Détails pour Facture -->
                                        <div v-if="item.type === 'facture'" class="mt-2 rounded bg-green-100/50 p-2">
                                            <p class="text-xs font-medium text-gray-700">
                                                🧾 <span class="font-semibold">Type:</span> Facture Vente Directe
                                            </p>
                                        </div>
                                    </div>
                                    <div class="ml-3 flex flex-col items-end text-right">
                                        <p class="mb-1 text-base font-bold text-yellow-700">{{ formatMontant(item.total_ttc) }} FCFA</p>
                                        <p class="text-xs text-gray-500">{{ formatDate(item.created_at) }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p v-else class="py-4 text-center text-sm text-gray-500 italic">Aucun document en attente</p>
                    </div>
                </div>

                <!-- Dernières factures validées -->
                <div class="rounded-lg bg-white p-6 shadow-md">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="flex items-center gap-2 text-lg font-bold text-gray-800">
                            <span class="text-green-500">✅</span> Récemment Validées
                        </h3>
                        <div class="flex gap-2">
                            <button
                                @click="periodeValidees = 7"
                                :class="[
                                    'rounded-lg px-3 py-1 text-xs font-semibold transition',
                                    periodeValidees === 7 ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300',
                                ]"
                            >
                                7j
                            </button>
                            <button
                                @click="periodeValidees = 30"
                                :class="[
                                    'rounded-lg px-3 py-1 text-xs font-semibold transition',
                                    periodeValidees === 30 ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300',
                                ]"
                            >
                                30j
                            </button>
                        </div>
                    </div>
                    <div class="max-h-96 space-y-3 overflow-y-auto pr-2">
                        <div v-if="facturesValideesFilterees && facturesValideesFilterees.length > 0">
                            <div
                                v-for="facture in facturesValideesFilterees"
                                :key="facture.id"
                                class="rounded border border-green-200 bg-green-50 p-3 transition hover:bg-green-100"
                            >
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-sm font-semibold text-gray-900">{{ facture.code_facture }}</p>
                                        <p class="text-xs text-gray-600">{{ facture.acheteur }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-sm font-bold text-green-600">{{ formatMontant(facture.total_ttc) }}</p>
                                        <p class="text-xs text-gray-500">{{ formatDate(facture.created_at) }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p v-else class="py-4 text-center text-sm text-gray-500 italic">Aucune facture validée</p>
                    </div>
                </div>
            </div>

            <!-- Top Articles Vendus -->
            <div class="rounded-lg bg-white p-6 shadow-md">
                <h2 class="mb-4 flex items-center gap-2 text-xl font-bold text-gray-800">🏆 Top 10 Articles Vendus ce Mois</h2>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="border-b bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">#</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Article</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Quantité</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Montant</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <tr v-for="(article, index) in statistiques.top_articles" :key="index" class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm text-gray-900">{{ index + 1 }}</td>
                                <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ article.nom }}</td>
                                <td class="px-4 py-3 text-right text-sm text-gray-900">{{ displayNumber(article.quantite_totale) }}</td>
                                <td class="px-4 py-3 text-right text-sm font-semibold text-green-600">
                                    {{ formatMontant(article.montant_total) }} FCFA
                                </td>
                            </tr>
                            <tr v-if="!statistiques.top_articles || statistiques.top_articles.length === 0">
                                <td colspan="4" class="px-4 py-6 text-center text-sm text-gray-500 italic">Aucune vente ce mois</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Performance par jour de la semaine -->
            <div class="rounded-lg bg-white p-6 shadow-md">
                <h2 class="mb-4 flex items-center gap-2 text-xl font-bold text-gray-800">📆 Performance Hebdomadaire</h2>
                <div class="relative h-80">
                    <canvas ref="performanceChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { displayNumber, trimDecimalZeros } from '@/lib/numberDisplay';
import { usePage } from '@inertiajs/vue3';
import { Chart, registerables } from 'chart.js';
import { computed, onMounted, ref } from 'vue';

// Enregistrer tous les composants Chart.js
Chart.register(...registerables);

// Récupérer les informations de l'utilisateur connecté
const page = usePage();
const currentUser = computed(() => page.props.auth?.user);

const loading = ref<boolean>(true);
const error = ref<string | null>(null);
const vendeur = ref<any>(null);
const statistiques = ref<any>({
    factures_jour: 0,
    montant_jour: 0,
    factures_mois: 0,
    montant_mois: 0,
    factures_confirmees: 0,
    factures_validees: 0,
    montant_total: 0,
    brouillons: [],
    en_attente: [],
    dernieres_validees: [],
    top_articles: [],
    ventes_par_jour: [],
    repartition_statuts: {
        brouillon: 0,
        en_attente: 0,
        validée: 0,
        annulée: 0,
    },
});

// Références pour les graphiques
const statutChart = ref<HTMLCanvasElement | null>(null);
const ventesChart = ref<HTMLCanvasElement | null>(null);
const performanceChart = ref<HTMLCanvasElement | null>(null);

// Période pour les factures validées (7 ou 30 jours)
const periodeValidees = ref<number>(7);

// Computed property pour filtrer les factures validées selon la période
const facturesValideesFilterees = computed(() => {
    if (!statistiques.value.dernieres_validees) return [];

    const maintenant = new Date();
    const dateDebut = new Date();
    dateDebut.setDate(maintenant.getDate() - periodeValidees.value);

    return statistiques.value.dernieres_validees.filter((facture: any) => {
        const dateFacture = new Date(facture.created_at);
        return dateFacture >= dateDebut;
    });
});

// Charger les données du vendeur
async function chargerDonnees() {
    loading.value = true;
    error.value = null;

    try {
        const response = await axiosInstance.get('/api/vendeur/dashboard');

        if (response.data) {
            vendeur.value = response.data.vendeur;
            statistiques.value = response.data.statistiques;

            // Créer les graphiques après le chargement des données
            setTimeout(() => {
                creerGraphiqueStatuts();
                creerGraphiqueVentes();
                creerGraphiquePerformance();
            }, 100);
        }
    } catch (err: any) {
        console.error('❌ Erreur lors du chargement des données du vendeur:', err);
        error.value = err.response?.data?.message || 'Erreur lors du chargement des données';
    } finally {
        loading.value = false;
    }
}

// Créer le graphique de répartition par statut
function creerGraphiqueStatuts() {
    if (!statutChart.value) return;

    const ctx = statutChart.value.getContext('2d');
    if (!ctx) return;

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Brouillons', 'En Attente', 'Validées', 'Annulées'],
            datasets: [
                {
                    data: [
                        statistiques.value.repartition_statuts.brouillon,
                        statistiques.value.repartition_statuts.en_attente,
                        statistiques.value.repartition_statuts.validée,
                        statistiques.value.repartition_statuts.annulée,
                    ],
                    backgroundColor: [
                        '#fb923c', // orange
                        '#fbbf24', // yellow
                        '#22c55e', // green
                        '#ef4444', // red
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 15,
                        font: {
                            size: 12,
                        },
                    },
                },
                tooltip: {
                    callbacks: {
                        label: function (context: any) {
                            const label = context.label || '';
                            const value = context.parsed || 0;
                            const total = context.dataset.data.reduce((a: number, b: number) => a + b, 0);
                            const percentage = total > 0 ? trimDecimalZeros(((value / total) * 100).toFixed(1)) : 0;
                            return `${label}: ${value} (${percentage}%)`;
                        },
                    },
                },
            },
        },
    });
}

// Créer le graphique des ventes sur 7 jours
function creerGraphiqueVentes() {
    if (!ventesChart.value) return;

    const ctx = ventesChart.value.getContext('2d');
    if (!ctx) return;
    const ventes = statistiques.value.ventes_par_jour || [];

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: ventes.map((v: any) => v.date),
            datasets: [
                {
                    label: 'Montant (FCFA)',
                    data: ventes.map((v: any) => v.montant),
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointRadius: 5,
                    pointHoverRadius: 7,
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
                        label: function (context: any) {
                            return formatMontant(context.parsed.y) + ' FCFA';
                        },
                    },
                },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function (value: any) {
                            return formatMontant(value);
                        },
                    },
                },
            },
        },
    });
}

// Créer le graphique de performance hebdomadaire
function creerGraphiquePerformance() {
    if (!performanceChart.value) return;

    const ctx = performanceChart.value.getContext('2d');
    if (!ctx) return;
    const ventes = statistiques.value.ventes_par_jour || [];

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ventes.map((v: any) => v.date),
            datasets: [
                {
                    label: 'Nombre de factures',
                    data: ventes.map((v: any) => v.nombre_factures),
                    backgroundColor: '#8b5cf6',
                    borderRadius: 6,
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
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                    },
                },
            },
        },
    });
}

// Formater les montants
function formatMontant(montant: any): string {
    if (!montant || isNaN(montant)) return '0';
    return Math.round(montant).toLocaleString('fr-FR');
}

// Formater les dates
function formatDate(date: string): string {
    if (!date) return '';
    const d = new Date(date);
    return d.toLocaleDateString('fr-FR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

// Formater les dates sans l'heure (pour dates de validité, livraison, etc.)
function formatDateSimple(date: string): string {
    if (!date) return '';
    const d = new Date(date);
    return d.toLocaleDateString('fr-FR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });
}

onMounted(() => {
    chargerDonnees();
});
</script>

<style scoped>
/* Style de la barre de défilement */
.overflow-y-auto::-webkit-scrollbar {
    width: 8px;
}

.overflow-y-auto::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 4px;
}

.overflow-y-auto::-webkit-scrollbar-thumb {
    background: #94a3b8;
    border-radius: 4px;
}

.overflow-y-auto::-webkit-scrollbar-thumb:hover {
    background: #64748b;
}
</style>
