<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-bold text-blue-700">Écritures Comptables de Production - Marchandises</h2>
            <div class="flex items-center gap-2">
                <button @click="exportEcritures" class="rounded-lg bg-blue-500 px-4 py-2 text-white shadow-lg transition-all hover:bg-blue-600">
                    📊 Exporter
                </button>
                <button @click="voirStatistiques" class="rounded-lg bg-green-500 px-4 py-2 text-white shadow-lg transition-all hover:bg-green-600">
                    📈 Statistiques
                </button>
            </div>
        </div>

        <!-- Filtres -->
        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-lg">
            <h3 class="mb-4 text-lg font-semibold text-gray-800">🔍 Filtres de recherche</h3>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-5">
                <input
                    v-model="filtre.numero_ecriture"
                    placeholder="Numéro écriture..."
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                />
                <select
                    v-model="filtre.type_ecriture"
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                >
                    <option value="">Tous types</option>
                    <option value="debut_production">Début de production</option>
                    <option value="fin_production">Fin de production</option>
                    <option value="consommation_mp">Consommation MP</option>
                    <option value="production_marchandise">Production Marchandise</option>
                </select>
                <div class="rounded-lg border border-gray-300 bg-green-50 p-3 text-green-600">
                    <span class="font-medium">Marchandises</span>
                </div>
                <select
                    v-model="filtre.statut"
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                >
                    <option value="">Tous statuts</option>
                    <option value="brouillon">Brouillon</option>
                    <option value="validé">Validé</option>
                    <option value="comptabilisé">Comptabilisé</option>
                    <option value="annulé">Annulé</option>
                </select>
                <input
                    v-model="filtre.compte_debit"
                    placeholder="Compte débit..."
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                />
            </div>
            <div class="mt-4 grid grid-cols-2 gap-4">
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Date début</label>
                    <input
                        v-model="filtre.date_debut"
                        type="date"
                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                    />
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Date fin</label>
                    <input
                        v-model="filtre.date_fin"
                        type="date"
                        class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                    />
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg">
            <table class="w-full">
                <thead>
                    <tr class="bg-gradient-to-r from-blue-500 to-blue-600 text-white">
                        <th class="p-4 text-left font-semibold">📋 Numéro</th>
                        <th class="p-4 text-left font-semibold">📅 Date</th>
                        <th class="p-4 text-left font-semibold">📝 Libellé</th>
                        <th class="p-4 text-left font-semibold">🏷️ Type</th>
                        <th class="p-4 text-left font-semibold">💰 Comptes</th>
                        <th class="p-4 text-left font-semibold">💵 Montants</th>
                        <th class="p-4 text-left font-semibold">📊 Statut</th>
                        <th class="p-4 text-left font-semibold">⚙️ Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="ecriture in ecritures"
                        :key="ecriture.uuid || ecriture.id"
                        class="border-b border-gray-200 transition-all duration-200 hover:bg-gradient-to-r hover:from-blue-50 hover:to-indigo-50"
                    >
                        <td class="p-4">
                            <span class="rounded bg-blue-100 px-2 py-1 font-mono text-sm text-blue-800">
                                {{ ecriture.numero_ecriture }}
                            </span>
                        </td>
                        <td class="p-4 text-sm text-gray-600">{{ formatDate(ecriture.date_ecriture) }}</td>
                        <td class="p-4 font-medium">{{ ecriture.libelle }}</td>
                        <td class="p-4">
                            <span class="inline-flex items-center rounded-full bg-purple-100 px-2.5 py-0.5 text-xs font-medium text-purple-800">
                                {{ ecriture.type_ecriture_label }}
                            </span>
                        </td>
                        <td class="p-4">
                            <div class="text-sm">
                                <div class="font-medium">Débit: {{ ecriture.compte_debit }}</div>
                                <div class="text-gray-500">Crédit: {{ ecriture.compte_credit }}</div>
                            </div>
                        </td>
                        <td class="p-4">
                            <div class="text-sm">
                                <div class="font-semibold">{{ formatPrix(ecriture.montant_debit) }}</div>
                                <div class="text-gray-500">TTC: {{ formatPrix(ecriture.montant_ttc) }}</div>
                            </div>
                        </td>
                        <td class="p-4">
                            <span :class="ecriture.statut_class" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium">
                                {{ ecriture.statut_label }}
                            </span>
                        </td>
                        <td class="p-4">
                            <div class="flex space-x-2">
                                <button
                                    @click="voirDetails(ecriture)"
                                    class="inline-flex items-center rounded-md border border-gray-300 px-3 py-1 text-sm text-gray-700 transition-colors hover:bg-gray-50"
                                >
                                    👁️ Détails
                                </button>
                                <button
                                    v-if="ecriture.statut === 'brouillon'"
                                    @click="validerEcriture(ecriture)"
                                    class="inline-flex items-center rounded-md border border-green-300 px-3 py-1 text-sm text-green-700 transition-colors hover:bg-green-50"
                                >
                                    ✅ Valider
                                </button>
                                <button
                                    v-if="estValidee(ecriture.statut)"
                                    @click="annulerEcriture(ecriture)"
                                    class="inline-flex items-center rounded-md border border-red-300 px-3 py-1 text-sm text-red-700 transition-colors hover:bg-red-50"
                                >
                                    ❌ Annuler
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div v-if="pagination" class="flex items-center justify-between rounded-lg border border-gray-200 bg-white p-4 shadow-lg">
            <div class="text-sm text-gray-600">Affichage {{ pagination.from }} à {{ pagination.to }} sur {{ pagination.total }} écritures</div>
            <div class="flex space-x-2">
                <button
                    @click="changerPage(pagination.current_page - 1)"
                    :disabled="pagination.current_page === 1"
                    :class="[
                        'rounded-lg px-3 py-2 transition-all',
                        pagination.current_page === 1 ? 'cursor-not-allowed bg-gray-200 text-gray-400' : 'bg-blue-500 text-white hover:bg-blue-600',
                    ]"
                >
                    ← Précédent
                </button>
                <span class="rounded-lg bg-gray-100 px-3 py-2"> Page {{ pagination.current_page }} sur {{ pagination.last_page }} </span>
                <button
                    @click="changerPage(pagination.current_page + 1)"
                    :disabled="pagination.current_page === pagination.last_page"
                    :class="[
                        'rounded-lg px-3 py-2 transition-all',
                        pagination.current_page === pagination.last_page
                            ? 'cursor-not-allowed bg-gray-200 text-gray-400'
                            : 'bg-blue-500 text-white hover:bg-blue-600',
                    ]"
                >
                    Suivant →
                </button>
            </div>
        </div>

        <!-- Modal Détails -->
        <div v-if="showDetails" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-lg bg-white shadow-xl">
                <div class="border-b border-gray-200 p-6">
                    <h3 class="text-xl font-semibold text-gray-800">Détails de l'écriture comptable</h3>
                </div>

                <!-- Contenu des détails -->
                <div class="space-y-6 p-6" v-if="selectedEcriture">
                    <!-- Informations générales -->
                    <div class="rounded-lg border-l-4 border-blue-400 bg-blue-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-blue-800">📊 Informations générales</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Numéro d'écriture</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedEcriture.numero_ecriture }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Date d'écriture</label>
                                <p class="text-gray-800">{{ formatDate(selectedEcriture.date_ecriture) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Libellé</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedEcriture.libelle }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Type d'écriture</label>
                                <span class="inline-flex items-center rounded-full bg-purple-100 px-2.5 py-0.5 text-xs font-medium text-purple-800">
                                    {{ selectedEcriture.type_ecriture_label }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Comptes et montants -->
                    <div class="rounded-lg border-l-4 border-green-400 bg-green-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-green-800">💰 Comptes et montants</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Compte débit</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedEcriture.compte_debit }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Compte crédit</label>
                                <p class="text-lg font-semibold text-gray-800">{{ selectedEcriture.compte_credit }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Montant débit</label>
                                <p class="text-lg font-semibold text-gray-800">{{ formatPrix(selectedEcriture.montant_debit) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Montant crédit</label>
                                <p class="text-lg font-semibold text-gray-800">{{ formatPrix(selectedEcriture.montant_credit) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Montant HT</label>
                                <p class="text-gray-800">{{ formatPrix(selectedEcriture.montant_ht) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Montant TVA</label>
                                <p class="text-gray-800">{{ formatPrix(selectedEcriture.montant_tva) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Montant TTC</label>
                                <p class="text-lg font-semibold text-gray-800">{{ formatPrix(selectedEcriture.montant_ttc) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Statut</label>
                                <span
                                    :class="selectedEcriture.statut_class"
                                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                >
                                    {{ selectedEcriture.statut_label }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Références -->
                    <div class="rounded-lg border-l-4 border-yellow-400 bg-yellow-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-yellow-800">🔗 Références</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Marchandise</label>
                                <p class="text-gray-800">{{ selectedEcriture.marchandise_produite?.marchandise?.nom || '-' }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Ordre de production</label>
                                <p class="text-gray-800">{{ selectedEcriture.ordre_production?.numero || '-' }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Responsable</label>
                                <p class="text-gray-800">{{ selectedEcriture.responsable?.name || '-' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div v-if="selectedEcriture.notes" class="rounded-lg border-l-4 border-gray-400 bg-gray-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-gray-800">📝 Notes</h4>
                        <p class="whitespace-pre-wrap text-gray-800">{{ selectedEcriture.notes }}</p>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-end space-x-3 border-t border-gray-200 pt-4">
                        <button
                            @click="showDetails = false"
                            class="rounded-lg border border-gray-300 px-6 py-3 font-medium text-gray-700 transition-all duration-200 hover:bg-gray-50"
                        >
                            ✕ Fermer
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { onMounted, reactive, ref, watch } from 'vue';

const ecritures = ref([]);
const pagination = ref(null);
const showDetails = ref(false);
const selectedEcriture = ref(null);

const identifiantEcriture = (ecriture) => ecriture?.uuid || ecriture?.id;
const estValidee = (statut) => statut === 'validé' || statut === 'valide';

const filtre = reactive({
    numero_ecriture: '',
    type_ecriture: '',
    statut: '',
    compte_debit: '',
    date_debut: '',
    date_fin: '',
});

// Watcher pour appliquer automatiquement les filtres
let timeoutId = null;
let isInitialized = false;

watch(
    filtre,
    () => {
        if (!isInitialized) {
            isInitialized = true;
            return;
        }

        if (timeoutId) {
            clearTimeout(timeoutId);
        }

        timeoutId = setTimeout(() => {
            appliquerFiltres();
        }, 300);
    },
    { deep: true },
);

onMounted(async () => {
    try {
        await chargerDonneesInitiales();
    } catch (error) {
        console.error('Erreur lors du chargement des données :', error);
        alert('Erreur lors du chargement des données : ' + (error.response?.data?.message || error.message));
    }
});

async function chargerDonneesInitiales() {
    try {
        const response = await axiosInstance.get('/api/ecritures-comptables-production-marchandise');
        ecritures.value = response.data.data || response.data;
        pagination.value = response.data?.current_page ? response.data : null;
    } catch (error) {
        console.error('Erreur lors du chargement des données :', error);
        alert('Erreur lors du chargement des données : ' + (error.response?.data?.message || error.message));
    }
}

async function appliquerFiltres() {
    try {
        const params = new URLSearchParams();
        Object.keys(filtre).forEach((key) => {
            if (filtre[key]) {
                params.append(key, filtre[key]);
            }
        });

        const response = await axiosInstance.get(`/api/ecritures-comptables-production-marchandise?${params.toString()}`);
        ecritures.value = response.data.data || response.data;
        pagination.value = response.data?.current_page ? response.data : null;
    } catch (error) {
        console.error('Erreur lors du filtrage :', error);
        alert('Erreur lors du filtrage : ' + (error.response?.data?.message || error.message));
    }
}

async function changerPage(page) {
    try {
        const params = new URLSearchParams();
        Object.keys(filtre).forEach((key) => {
            if (filtre[key]) {
                params.append(key, filtre[key]);
            }
        });
        params.append('page', page);

        const response = await axiosInstance.get(`/api/ecritures-comptables-production-marchandise?${params.toString()}`);
        ecritures.value = response.data.data || response.data;
        pagination.value = response.data?.current_page ? response.data : null;
    } catch (error) {
        console.error('Erreur lors du changement de page :', error);
        alert('Erreur lors du changement de page : ' + (error.response?.data?.message || error.message));
    }
}

async function exportEcritures() {
    try {
        const params = new URLSearchParams();
        Object.keys(filtre).forEach((key) => {
            if (filtre[key]) {
                params.append(key, filtre[key]);
            }
        });

        const response = await axiosInstance.get(`/api/ecritures-comptables-production-marchandise/export?${params.toString()}`, {
            responseType: 'blob',
        });

        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `ecritures_comptables_production_marchandise_${new Date().toISOString().split('T')[0]}.csv`);
        document.body.appendChild(link);
        link.click();
        link.remove();
    } catch (error) {
        console.error("Erreur lors de l'export :", error);
        alert("Erreur lors de l'export : " + (error.response?.data?.message || error.message));
    }
}

function voirStatistiques() {
    alert('Fonctionnalité des statistiques en cours de développement');
}

function voirDetails(ecriture) {
    selectedEcriture.value = ecriture;
    showDetails.value = true;
}

async function validerEcriture(ecriture) {
    if (!confirm('Êtes-vous sûr de vouloir valider cette écriture comptable ?')) return;

    try {
        await axiosInstance.post(`/api/ecritures-comptables-production-marchandise/${identifiantEcriture(ecriture)}/valider`);
        alert('Écriture comptable validée avec succès');
        appliquerFiltres();
    } catch (error) {
        console.error('Erreur lors de la validation :', error);
        alert('Erreur lors de la validation : ' + (error.response?.data?.message || error.message));
    }
}

async function annulerEcriture(ecriture) {
    if (!confirm('Êtes-vous sûr de vouloir annuler cette écriture comptable ?')) return;

    try {
        await axiosInstance.post(`/api/ecritures-comptables-production-marchandise/${identifiantEcriture(ecriture)}/annuler`);
        alert('Écriture comptable annulée avec succès');
        appliquerFiltres();
    } catch (error) {
        console.error("Erreur lors de l'annulation :", error);
        alert("Erreur lors de l'annulation : " + (error.response?.data?.message || error.message));
    }
}

function formatDate(date) {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('fr-FR');
}

function formatPrix(prix) {
    if (!prix) return '-';
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XAF', minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(prix);
}
</script>
