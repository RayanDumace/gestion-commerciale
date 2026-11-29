<template>
    <div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-50 p-6">
        <!-- En-tête -->
        <div class="mb-8">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h1 class="mb-2 text-3xl font-bold text-gray-800">📊 Liste des Inventaires</h1>
                    <p class="text-gray-600">Consultez l'historique de tous les inventaires physiques réalisés</p>
                </div>
                <div class="flex items-center gap-4">
                    <button
                        @click="exporterListeCSV"
                        class="flex items-center gap-2 rounded-lg bg-green-500 px-4 py-2 text-white shadow-md transition-all duration-200 hover:bg-green-600"
                    >
                        <span>📥</span> Exporter CSV
                    </button>
                    <button
                        @click="chargerInventaires"
                        class="flex items-center gap-2 rounded-lg bg-blue-500 px-4 py-2 text-white shadow-md transition-all duration-200 hover:bg-blue-600"
                    >
                        <span>🔄</span> Actualiser
                    </button>
                </div>
            </div>

            <!-- Statistiques -->
            <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Inventaires</p>
                            <p class="text-2xl font-bold text-blue-600">{{ inventaires.length }}</p>
                        </div>
                        <span class="text-3xl">📊</span>
                    </div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Validés</p>
                            <p class="text-2xl font-bold text-green-600">{{ inventaires.filter((i) => i.statut === 'valide').length }}</p>
                        </div>
                        <span class="text-3xl">✅</span>
                    </div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Écarts</p>
                            <p class="text-2xl font-bold text-orange-600">{{ formatQuantite(totalEcart) }}</p>
                        </div>
                        <span class="text-3xl">⚠️</span>
                    </div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Valeur Écarts</p>
                            <p class="text-2xl font-bold text-purple-600">{{ formatMontant(valeurEcart) }}</p>
                        </div>
                        <span class="text-3xl">💰</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mb-6 rounded-xl border border-gray-200 bg-white p-6 shadow-md">
            <h3 class="mb-4 text-lg font-semibold text-gray-800">🔍 Filtres de recherche</h3>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Recherche</label>
                    <input
                        v-model="filtres.recherche"
                        type="text"
                        placeholder="Numéro d'inventaire..."
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        @input="filtrerInventaires"
                    />
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Entrepôt</label>
                    <select
                        v-model="filtres.entrepot"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        @change="filtrerInventaires"
                    >
                        <option value="">Tous les entrepôts</option>
                        <option v-for="entrepot in entrepots" :key="entrepot.id" :value="entrepot.id">
                            {{ entrepot.libelle }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Date début</label>
                    <input
                        v-model="filtres.date_debut"
                        type="date"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        @change="filtrerInventaires"
                    />
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Date fin</label>
                    <input
                        v-model="filtres.date_fin"
                        type="date"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        @change="filtrerInventaires"
                    />
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Statut</label>
                    <select
                        v-model="filtres.statut"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        @change="filtrerInventaires"
                    >
                        <option value="">Tous les statuts</option>
                        <option value="en_cours">En cours</option>
                        <option value="valide">Validé</option>
                        <option value="annule">Annulé</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button
                        @click="reinitialiserFiltres"
                        class="w-full rounded-lg bg-gray-500 px-4 py-2 text-white transition-colors hover:bg-gray-600"
                    >
                        🔄 Réinitialiser
                    </button>
                </div>
            </div>
        </div>

        <!-- Tableau des inventaires -->
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white">
                        <tr>
                            <th class="px-6 py-4 text-left font-semibold">Numéro</th>
                            <th class="px-6 py-4 text-left font-semibold">Date</th>
                            <th class="px-6 py-4 text-left font-semibold">Entrepôt</th>
                            <th class="px-6 py-4 text-center font-semibold">Articles</th>
                            <th class="px-6 py-4 text-center font-semibold">Avec Écarts</th>
                            <th class="px-6 py-4 text-right font-semibold">Valeur Écarts</th>
                            <th class="px-6 py-4 text-center font-semibold">Statut</th>
                            <th class="px-6 py-4 text-left font-semibold">Validé par</th>
                            <th class="px-6 py-4 text-center font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr v-for="inventaire in inventairesFiltres" :key="inventaire.id" class="transition-colors duration-200 hover:bg-blue-50">
                            <td class="px-6 py-4">
                                <div class="font-mono font-bold text-blue-600">{{ inventaire.numero }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-700">{{ formatDate(inventaire.date_inventaire) }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-700">{{ inventaire.entrepot?.libelle ?? 'Tous' }}</div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="text-sm font-medium">{{ inventaire.total_articles }}</div>
                                <div class="text-xs text-gray-500">{{ inventaire.articles_comptes }} compté(s)</div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="text-sm font-medium text-orange-600">{{ inventaire.articles_avec_ecarts }}</div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="text-sm font-medium text-purple-600">{{ formatMontant(inventaire.valeur_ecarts) }}</div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span :class="getStatutBadgeClass(inventaire.statut)" class="rounded-full px-3 py-1 text-xs font-medium">
                                    {{ getStatutLabel(inventaire.statut) }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-700">{{ inventaire.valideur?.name ?? 'Système' }}</div>
                                <div class="text-xs text-gray-500" v-if="inventaire.date_validation">
                                    {{ formatDateTime(inventaire.date_validation) }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    <button
                                        @click="voirDetails(inventaire.id)"
                                        class="flex items-center gap-1 rounded-lg bg-blue-500 px-3 py-1 text-sm text-white transition-colors duration-200 hover:bg-blue-600"
                                        title="Voir les détails"
                                    >
                                        <span>👁️</span>
                                    </button>
                                    <button
                                        @click="exporterPDF(inventaire.id)"
                                        class="flex items-center gap-1 rounded-lg bg-red-500 px-3 py-1 text-sm text-white transition-colors duration-200 hover:bg-red-600"
                                        title="Exporter en PDF"
                                    >
                                        <span>📄</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal de détails -->
        <div v-if="showModalDetails && inventaireSelectionne" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
            <div class="max-h-[90vh] w-full max-w-6xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                <div class="sticky top-0 rounded-t-2xl bg-gradient-to-r from-blue-600 to-indigo-600 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <h2 class="text-2xl font-bold">Détails de l'inventaire {{ inventaireSelectionne.numero }}</h2>
                        <button @click="fermerModal" class="text-2xl text-white hover:text-gray-200">✕</button>
                    </div>
                </div>
                <div class="p-6">
                    <div class="mb-6 grid grid-cols-2 gap-4">
                        <div><strong>Date:</strong> {{ formatDate(inventaireSelectionne.date_inventaire) }}</div>
                        <div><strong>Entrepôt:</strong> {{ inventaireSelectionne.entrepot?.libelle ?? 'Tous' }}</div>
                        <div><strong>Total articles:</strong> {{ inventaireSelectionne.total_articles }}</div>
                        <div><strong>Articles comptés:</strong> {{ inventaireSelectionne.articles_comptes }}</div>
                        <div><strong>Articles avec écarts:</strong> {{ inventaireSelectionne.articles_avec_ecarts }}</div>
                        <div><strong>Valeur écarts:</strong> {{ formatMontant(inventaireSelectionne.valeur_ecarts) }}</div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="border p-2 text-left">Code</th>
                                    <th class="border p-2 text-left">Article</th>
                                    <th class="border p-2 text-right">Stock Théorique</th>
                                    <th class="border p-2 text-right">Stock Réel</th>
                                    <th class="border p-2 text-right">Écart</th>
                                    <th class="border p-2 text-right">Valeur Écart</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="ligne in inventaireSelectionne.lignes" :key="ligne.id">
                                    <td class="border p-2 font-mono">{{ ligne.article?.code }}</td>
                                    <td class="border p-2">{{ ligne.article?.nom }}</td>
                                    <td class="border p-2 text-right">{{ formatQuantite(ligne.stock_theorique) }}</td>
                                    <td class="border p-2 text-right">{{ ligne.stock_reel !== null ? formatQuantite(ligne.stock_reel) : '-' }}</td>
                                    <td
                                        class="border p-2 text-right"
                                        :class="ligne.ecart > 0 ? 'text-green-600' : ligne.ecart < 0 ? 'text-red-600' : ''"
                                    >
                                        {{ formatQuantite(ligne.ecart) }}
                                    </td>
                                    <td class="border p-2 text-right">{{ formatMontant(ligne.valeur_ecart) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { useDataRefresh } from '@/composables/useDataRefresh';
import axiosInstance from '@/lib/axios';
import { getDownloadUrl } from '@/utils/url';
import { computed, onMounted, ref } from 'vue';

const inventaires = ref([]);
const entrepots = ref([]);
const showModalDetails = ref(false);
const inventaireSelectionne = ref(null);

const filtres = ref({
    recherche: '',
    entrepot: '',
    date_debut: '',
    date_fin: '',
    statut: '',
});

const inventairesFiltres = computed(() => {
    let filtered = inventaires.value;

    if (filtres.value.recherche) {
        const terme = filtres.value.recherche.toLowerCase();
        filtered = filtered.filter((i) => i.numero.toLowerCase().includes(terme));
    }

    if (filtres.value.entrepot) {
        filtered = filtered.filter((i) => i.entrepot_id == filtres.value.entrepot);
    }

    if (filtres.value.date_debut) {
        filtered = filtered.filter((i) => i.date_inventaire >= filtres.value.date_debut);
    }

    if (filtres.value.date_fin) {
        filtered = filtered.filter((i) => i.date_inventaire <= filtres.value.date_fin);
    }

    if (filtres.value.statut) {
        filtered = filtered.filter((i) => i.statut === filtres.value.statut);
    }

    return filtered;
});

const totalEcart = computed(() => {
    return inventaires.value.reduce((total, i) => total + (i.total_ecarts || 0), 0);
});

const valeurEcart = computed(() => {
    return inventaires.value.reduce((total, i) => total + (i.valeur_ecarts || 0), 0);
});

const chargerInventaires = async () => {
    try {
        const response = await axiosInstance.get('/inventaire/liste');
        if (response.data.success) {
            inventaires.value = response.data.data || [];
        }
    } catch (error) {
        console.error('Erreur lors du chargement des inventaires:', error);
    }
};

const chargerEntrepots = async () => {
    try {
        const response = await axiosInstance.get('/agences?all=1&tous_types=1');
        entrepots.value = Array.isArray(response.data) ? response.data : response.data.data || [];
    } catch (error) {
        console.error('Erreur lors du chargement des entrepôts:', error);
    }
};

const voirDetails = async (id) => {
    try {
        const response = await axiosInstance.get(`/inventaire/${id}`);
        if (response.data.success) {
            inventaireSelectionne.value = response.data.data;
            showModalDetails.value = true;
        }
    } catch (error) {
        console.error('Erreur lors du chargement des détails:', error);
        alert("Erreur lors du chargement des détails de l'inventaire");
    }
};

const exporterPDF = (id) => {
    // Utiliser getDownloadUrl pour gérer le baseURL correctement
    const url = getDownloadUrl(`/inventaire/${id}/export/pdf`);
    window.open(url, '_blank');
};

const exporterListeCSV = () => {
    try {
        // En-têtes du CSV
        const headers = [
            'Numéro',
            'Date',
            'Entrepôt',
            'Total Articles',
            'Articles Comptés',
            'Articles avec Écarts',
            'Total Écarts',
            'Valeur Écarts (FCFA)',
            'Statut',
            'Validé par',
            'Date Validation',
            'Entrées Créées',
            'Sorties Créées',
            'Commentaire',
        ];

        // Préparer les données
        const lignes = inventairesFiltres.value.map((inventaire) => {
            return [
                inventaire.numero || '',
                formatDate(inventaire.date_inventaire) || '',
                inventaire.entrepot?.libelle || 'Tous',
                inventaire.total_articles || 0,
                inventaire.articles_comptes || 0,
                inventaire.articles_avec_ecarts || 0,
                inventaire.total_ecarts || 0,
                (inventaire.valeur_ecarts || 0).toString().replace(/\s/g, ''),
                getStatutLabel(inventaire.statut),
                inventaire.valideur?.name || 'Système',
                inventaire.date_validation ? formatDateTime(inventaire.date_validation) : '',
                inventaire.entrees_creees || 0,
                inventaire.sorties_creees || 0,
                (inventaire.commentaire || '').replace(/"/g, '""'), // Échapper les guillemets
            ];
        });

        // Créer le contenu CSV
        let csvContent = '\uFEFF'; // BOM pour UTF-8 (Excel)
        csvContent += headers.join(';') + '\n';

        lignes.forEach((ligne) => {
            csvContent +=
                ligne
                    .map((cell) => {
                        // Entourer les cellules contenant des points-virgules ou des guillemets
                        if (cell.toString().includes(';') || cell.toString().includes('"') || cell.toString().includes('\n')) {
                            return `"${cell}"`;
                        }
                        return cell;
                    })
                    .join(';') + '\n';
        });

        // Créer le blob et télécharger
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);

        const date = new Date().toISOString().split('T')[0];
        link.href = url;
        link.download = `liste_inventaires_${date}.csv`;
        link.style.display = 'none';

        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);

        // Nettoyer l'URL
        URL.revokeObjectURL(url);
    } catch (error) {
        console.error("Erreur lors de l'export CSV:", error);
        alert("Erreur lors de l'export de la liste des inventaires");
    }
};

const fermerModal = () => {
    showModalDetails.value = false;
    inventaireSelectionne.value = null;
};

const filtrerInventaires = () => {
    // Le filtrage se fait automatiquement via la propriété calculée
};

const reinitialiserFiltres = () => {
    filtres.value = {
        recherche: '',
        entrepot: '',
        date_debut: '',
        date_fin: '',
        statut: '',
    };
};

const formatDate = (dateString) => {
    if (!dateString) return 'N/A';
    return new Date(dateString).toLocaleDateString('fr-FR');
};

const formatDateTime = (dateString) => {
    if (!dateString) return 'N/A';
    return new Date(dateString).toLocaleString('fr-FR');
};

const formatQuantite = (quantite) => {
    return new Intl.NumberFormat('fr-FR').format(quantite || 0);
};

const formatMontant = (montant) => {
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XOF' }).format(montant || 0);
};

const getStatutLabel = (statut) => {
    const labels = {
        en_cours: 'En cours',
        valide: 'Validé',
        annule: 'Annulé',
    };
    return labels[statut] || statut;
};

const getStatutBadgeClass = (statut) => {
    const classes = {
        en_cours: 'bg-yellow-100 text-yellow-800',
        valide: 'bg-green-100 text-green-800',
        annule: 'bg-red-100 text-red-800',
    };
    return classes[statut] || 'bg-gray-100 text-gray-800';
};

useDataRefresh(['inventaires', 'stock', 'agences'], async () => {
    await Promise.all([chargerInventaires(), chargerEntrepots()]);
});

onMounted(async () => {
    await chargerInventaires();
    await chargerEntrepots();
});
</script>

<style scoped>
/* Styles spécifiques si nécessaire */
</style>
