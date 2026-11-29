<template>
    <div class="space-y-6">
        <!-- Header avec statistiques -->
        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-lg">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h2 class="text-3xl font-bold text-green-700">📊 Gestion des Taux de TVA</h2>
                    <p class="mt-1 text-gray-600">Configuration et suivi des taux de TVA applicables</p>
                </div>
                <div class="flex items-center gap-3">
                    <button
                        @click="exportData"
                        class="flex items-center gap-2 rounded-lg bg-blue-500 px-4 py-2 font-medium text-white shadow-lg transition-all duration-200 hover:bg-blue-600"
                    >
                        📊 Exporter
                    </button>
                    <button
                        @click="showAdd = true"
                        class="flex items-center gap-2 rounded-lg bg-green-500 px-6 py-3 font-medium text-white shadow-lg transition-all duration-200 hover:bg-green-600"
                    >
                        ➕ Ajouter un taux
                    </button>
                </div>
            </div>

            <!-- Statistiques -->
            <div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-4">
                <div class="rounded-lg border-l-4 border-blue-400 bg-blue-50 p-4">
                    <div class="flex items-center">
                        <div class="rounded-lg bg-blue-100 p-2">
                            <span class="text-xl text-blue-600">📊</span>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-blue-600">Total</p>
                            <p class="text-2xl font-bold text-blue-900">{{ stats.total || 0 }}</p>
                        </div>
                    </div>
                </div>
                <div class="rounded-lg border-l-4 border-green-400 bg-green-50 p-4">
                    <div class="flex items-center">
                        <div class="rounded-lg bg-green-100 p-2">
                            <span class="text-xl text-green-600">✅</span>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-green-600">Actifs</p>
                            <p class="text-2xl font-bold text-green-900">{{ stats.actifs || 0 }}</p>
                        </div>
                    </div>
                </div>
                <div class="rounded-lg border-l-4 border-red-400 bg-red-50 p-4">
                    <div class="flex items-center">
                        <div class="rounded-lg bg-red-100 p-2">
                            <span class="text-xl text-red-600">🔴</span>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-red-600">Inactifs</p>
                            <p class="text-2xl font-bold text-red-900">{{ stats.inactifs || 0 }}</p>
                        </div>
                    </div>
                </div>
                <div class="rounded-lg border-l-4 border-orange-400 bg-orange-50 p-4">
                    <div class="flex items-center">
                        <div class="rounded-lg bg-orange-100 p-2">
                            <span class="text-xl text-orange-600">⏰</span>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-orange-600">Expirés</p>
                            <p class="text-2xl font-bold text-orange-900">{{ stats.expires || 0 }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filtres -->
            <div class="mb-4 flex flex-wrap items-end gap-3">
                <input
                    v-model="filtres.recherche"
                    placeholder="Rechercher par code ou libellé..."
                    class="w-64 rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                />
                <select
                    v-model="filtres.type_tva"
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                >
                    <option value="">Tous les types</option>
                    <option value="standard">🟢 Standard</option>
                    <option value="reduit">🟡 Réduit</option>
                    <option value="super_reduit">🟠 Super Réduit</option>
                    <option value="zero">⚪ Zéro</option>
                    <option value="exonere">🔵 Exonéré</option>
                </select>
                <select
                    v-model="filtres.statut"
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                >
                    <option value="">Tous les statuts</option>
                    <option value="actif">✅ Actif</option>
                    <option value="inactif">🔴 Inactif</option>
                    <option value="en_attente">⏳ En attente</option>
                    <option value="expire">⏰ Expiré</option>
                </select>
                <button
                    @click="reinitialiserFiltres"
                    class="rounded-lg bg-gray-500 px-4 py-3 text-white transition-all duration-200 hover:bg-gray-600"
                >
                    🔄 Réinitialiser
                </button>
            </div>
        </div>

        <!-- Tableau principal -->
        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg">
            <div class="border-b border-gray-200 bg-gray-50 p-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-800">📋 Liste des Taux de TVA</h3>
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-gray-600">{{ tauxFiltres.length }} taux trouvé(s)</span>
                        <button @click="refreshData" class="text-blue-600 hover:text-blue-800">🔄 Actualiser</button>
                    </div>
                </div>
            </div>
            <table class="w-full">
                <thead>
                    <tr class="bg-gradient-to-r from-green-500 to-green-600 text-white">
                        <th class="p-4 text-left font-semibold">📋 Code</th>
                        <th class="p-4 text-left font-semibold">📝 Libellé</th>
                        <th class="p-4 text-left font-semibold">💰 Taux</th>
                        <th class="p-4 text-left font-semibold">🏷️ Type</th>
                        <th class="p-4 text-left font-semibold">📊 Statut</th>
                        <th class="p-4 text-left font-semibold">📅 Période</th>
                        <th class="p-4 text-left font-semibold">👤 Créé par</th>
                        <th class="p-4 text-left font-semibold">⚙️ Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="taux in tauxFiltres"
                        :key="taux.id"
                        class="border-b border-gray-200 transition-all duration-200 hover:bg-gradient-to-r hover:from-blue-50 hover:to-indigo-50"
                    >
                        <td class="p-4">
                            <span class="rounded bg-blue-100 px-2 py-1 font-mono text-sm text-blue-800">{{ taux.code }}</span>
                        </td>
                        <td class="p-4">
                            <div>
                                <div class="font-medium text-gray-900">{{ taux.libelle }}</div>
                                <div v-if="taux.description" class="text-sm text-gray-500">{{ taux.description }}</div>
                            </div>
                        </td>
                        <td class="p-4">
                            <span class="font-mono text-lg font-bold text-green-600">{{ Math.round(taux.taux_tva) }}%</span>
                        </td>
                        <td class="p-4">
                            <span :class="taux.type_tva_class" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium">
                                {{ taux.type_tva_label }}
                            </span>
                        </td>
                        <td class="p-4">
                            <span :class="taux.statut_class" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium">
                                {{ taux.statut }}
                            </span>
                        </td>
                        <td class="p-4 text-sm text-gray-600">
                            <div v-if="taux.date_debut || taux.date_fin">
                                <div v-if="taux.date_debut">Début: {{ formatDate(taux.date_debut) }}</div>
                                <div v-if="taux.date_fin">Fin: {{ formatDate(taux.date_fin) }}</div>
                            </div>
                            <div v-else class="text-gray-400">Permanent</div>
                        </td>
                        <td class="p-4 text-sm text-gray-600">
                            {{ taux.created_by_user?.name || '-' }}
                        </td>
                        <td class="p-4">
                            <div class="flex space-x-2">
                                <button
                                    @click="editTaux(taux)"
                                    class="inline-flex items-center rounded-md border border-blue-300 px-3 py-1 text-sm text-blue-700 transition-colors hover:bg-blue-50"
                                >
                                    ✏️ Modifier
                                </button>
                                <button
                                    @click="duplicateTaux(taux)"
                                    class="inline-flex items-center rounded-md border border-green-300 px-3 py-1 text-sm text-green-700 transition-colors hover:bg-green-50"
                                >
                                    📋 Copier
                                </button>
                                <button
                                    @click="confirmDelete(taux.id)"
                                    class="inline-flex items-center rounded-md border border-red-300 px-3 py-1 text-sm text-red-700 transition-colors hover:bg-red-50"
                                >
                                    🗑️ Supprimer
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="tauxFiltres.length === 0">
                        <td colspan="8" class="p-8 text-center text-gray-500">
                            <div class="flex flex-col items-center">
                                <span class="mb-2 text-4xl">📊</span>
                                <p>Aucun taux de TVA trouvé</p>
                                <button @click="showAdd = true" class="mt-2 text-blue-600 hover:text-blue-800">Ajouter le premier taux</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Formulaire Ajout/Modification -->
        <div v-if="showAdd || editedTaux" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div class="max-h-[90vh] w-[800px] overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-2xl">
                <!-- Header du formulaire -->
                <div class="rounded-t-xl bg-gradient-to-r from-green-500 to-green-600 p-6 text-white">
                    <h3 class="text-2xl font-bold">{{ editedTaux ? '✏️ Modifier' : '➕ Ajouter' }} un taux de TVA</h3>
                    <p class="mt-1 text-green-100">Configurez les paramètres du taux de TVA</p>
                </div>

                <form @submit.prevent="saveTaux" class="space-y-6 p-6">
                    <!-- Informations de base -->
                    <div class="rounded-lg border-l-4 border-blue-400 bg-blue-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-blue-800">📋 Informations de base</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Code *</label>
                                <div class="flex items-center space-x-2">
                                    <input
                                        v-model="form.code"
                                        placeholder="Ex: TVA-STD01"
                                        class="flex-1 rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                        required
                                    />
                                    <button
                                        type="button"
                                        @click="genererCode"
                                        class="rounded bg-blue-500 px-3 py-3 text-sm text-white transition-colors hover:bg-blue-600"
                                    >
                                        🔄 Générer
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Libellé *</label>
                                <input
                                    v-model="form.libelle"
                                    placeholder="Ex: TVA Standard"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    required
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Type de TVA *</label>
                                <select
                                    v-model="form.type_tva"
                                    @change="onTypeChange"
                                    required
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                >
                                    <option value="">-- Sélectionner le type --</option>
                                    <option value="standard">🟢 Standard</option>
                                    <option value="reduit">🟡 Réduit</option>
                                    <option value="super_reduit">🟠 Super Réduit</option>
                                    <option value="zero">⚪ Zéro</option>
                                    <option value="exonere">🔵 Exonéré</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Taux (%) *</label>
                                <input
                                    v-model.number="form.taux_tva"
                                    type="number"
                                    step="0.01"
                                    placeholder="Ex: 20"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    required
                                />
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="mb-2 block text-sm font-medium text-gray-700">Description</label>
                            <textarea
                                v-model="form.description"
                                placeholder="Description détaillée du taux de TVA"
                                class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                rows="2"
                            ></textarea>
                        </div>
                    </div>

                    <!-- Période de validité -->
                    <div class="rounded-lg border-l-4 border-purple-400 bg-purple-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-purple-800">📅 Période de validité</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Date de début</label>
                                <input
                                    v-model="form.date_debut"
                                    type="date"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Date de fin</label>
                                <input
                                    v-model="form.date_fin"
                                    type="date"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                />
                            </div>
                        </div>
                        <p class="mt-2 text-sm text-purple-600">💡 Laissez vide pour une validité permanente</p>
                    </div>

                    <!-- Comptabilité -->
                    <div class="rounded-lg border-l-4 border-green-400 bg-green-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-green-800">🏦 Comptabilité</h4>
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Compte comptable</label>
                                <input
                                    v-model="form.compte_comptable"
                                    placeholder="Ex: 4457"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-green-500 focus:ring-2 focus:ring-green-500"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Notes et statut -->
                    <div class="rounded-lg border-l-4 border-indigo-400 bg-indigo-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-indigo-800">📝 Notes et statut</h4>
                        <div class="space-y-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Notes internes</label>
                                <textarea
                                    v-model="form.notes"
                                    placeholder="Notes pour usage interne"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500"
                                    rows="2"
                                ></textarea>
                            </div>
                            <div class="flex items-center">
                                <input v-model="form.actif" type="checkbox" class="h-5 w-5 rounded text-green-600 focus:ring-green-500" />
                                <label class="ml-3 text-sm font-medium text-gray-700">✅ Actif</label>
                            </div>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex justify-end space-x-3 border-t border-gray-200 pt-4">
                        <button
                            @click="closeForm"
                            class="rounded-lg border border-gray-300 px-6 py-3 font-medium text-gray-700 transition-all duration-200 hover:bg-gray-50"
                        >
                            ❌ Annuler
                        </button>
                        <button
                            type="submit"
                            class="rounded-lg bg-gradient-to-r from-green-500 to-green-600 px-6 py-3 font-medium text-white shadow-lg transition-all duration-200 hover:from-green-600 hover:to-green-700"
                        >
                            💾 {{ editedTaux ? 'Modifier' : 'Enregistrer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de confirmation de suppression -->
        <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
            <div class="mx-4 w-full max-w-md rounded-lg bg-white p-6">
                <div class="mb-4 flex items-center">
                    <div class="flex-shrink-0">
                        <div class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-red-100">
                            <span class="text-xl text-red-600">⚠️</span>
                        </div>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-lg font-medium text-gray-900">Confirmer la suppression</h3>
                    </div>
                </div>
                <div class="mt-2">
                    <p class="text-sm text-gray-500">Êtes-vous sûr de vouloir supprimer ce taux de TVA ? Cette action est irréversible.</p>
                </div>
                <div class="mt-4 flex justify-end space-x-3">
                    <button @click="showDeleteModal = false" class="rounded-md border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50">
                        Annuler
                    </button>
                    <button @click="deleteTaux" class="rounded-md bg-red-600 px-4 py-2 text-white hover:bg-red-700">Supprimer</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { routeIdentifier } from '@/utils/uuidForeignKeys';
import { computed, onMounted, reactive, ref } from 'vue';

// Types
interface TauxTVA {
    id: number;
    code: string;
    libelle: string;
    description?: string;
    taux_tva: number;
    type_tva: string;
    actif: boolean;
    date_debut?: string;
    date_fin?: string;
    compte_comptable?: string;
    notes?: string;
    statut?: string;
    type_tva_class?: string;
    type_tva_label?: string;
    statut_class?: string;
    created_by_user?: {
        name: string;
    };
}

interface Stats {
    total?: number;
    actifs?: number;
    inactifs?: number;
    expires?: number;
}

const taux = ref<TauxTVA[]>([]);
const stats = ref<Stats>({});
const form = reactive({
    id: null as number | null,
    code: '',
    libelle: '',
    description: '',
    taux_tva: null as number | null,
    type_tva: '',
    actif: true,
    date_debut: '',
    date_fin: '',
    compte_comptable: '',
    notes: '',
});

const showAdd = ref(false);
const editedTaux = ref<TauxTVA | null>(null);
const showDeleteModal = ref(false);
const tauxToDelete = ref<number | null>(null);
const loading = ref(false);

const filtres = reactive({
    recherche: '',
    type_tva: '',
    statut: '',
});

const tauxFiltres = computed(() => {
    return taux.value.filter((t) => {
        // Recherche
        const rech = filtres.recherche?.toLowerCase() || '';
        if (rech && !(t.code?.toLowerCase().includes(rech) || t.libelle?.toLowerCase().includes(rech))) return false;

        // Type de TVA
        if (filtres.type_tva && t.type_tva !== filtres.type_tva) return false;

        // Statut
        if (filtres.statut) {
            const statut = (t.statut || '').toLowerCase();
            if (filtres.statut === 'actif' && !statut.includes('actif')) return false;
            if (filtres.statut === 'inactif' && !statut.includes('inactif')) return false;
            if (filtres.statut === 'en_attente' && !statut.includes('attente')) return false;
            if (filtres.statut === 'expire' && !statut.includes('expiré')) return false;
        }

        return true;
    });
});

onMounted(async () => {
    await Promise.all([fetchTaux(), fetchStats()]);
});

async function fetchTaux() {
    try {
        loading.value = true;
        const response = await axiosInstance.get('/taux');
        taux.value = response.data.map((t: TauxTVA) => ({
            ...t,
            type_tva_class: getTypeTVAClass(t.type_tva),
            type_tva_label: getTypeTVALabel(t.type_tva),
            statut_class: getStatutClass(t.statut || ''),
            statut: getStatutLabel(t.statut || ''),
        }));
    } catch (error) {
        console.error('Erreur lors du chargement des taux:', error);
        alert('Erreur lors du chargement des taux de TVA');
    } finally {
        loading.value = false;
    }
}

async function fetchStats() {
    try {
        const response = await axiosInstance.get('/taux/statistiques');
        stats.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques:', error);
    }
}

function getTypeTVAClass(type: string): string {
    const classes = {
        standard: 'bg-green-100 text-green-800',
        reduit: 'bg-yellow-100 text-yellow-800',
        super_reduit: 'bg-orange-100 text-orange-800',
        zero: 'bg-gray-100 text-gray-800',
        exonere: 'bg-blue-100 text-blue-800',
    };
    return classes[type as keyof typeof classes] || 'bg-gray-100 text-gray-800';
}

function getTypeTVALabel(type: string): string {
    const labels = {
        standard: '🟢 Standard',
        reduit: '🟡 Réduit',
        super_reduit: '🟠 Super Réduit',
        zero: '⚪ Zéro',
        exonere: '🔵 Exonéré',
    };
    return labels[type as keyof typeof labels] || type;
}

function getStatutClass(statut: string): string {
    const classes = {
        actif: 'bg-green-100 text-green-800',
        inactif: 'bg-red-100 text-red-800',
        en_attente: 'bg-yellow-100 text-yellow-800',
        expire: 'bg-orange-100 text-orange-800',
    };
    return classes[statut as keyof typeof classes] || 'bg-gray-100 text-gray-800';
}

function getStatutLabel(statut: string): string {
    const labels = {
        actif: '✅ Actif',
        inactif: '🔴 Inactif',
        en_attente: '⏳ En attente',
        expire: '⏰ Expiré',
    };
    return labels[statut as keyof typeof labels] || statut;
}

async function genererCode() {
    if (!form.type_tva) {
        alert("Veuillez d'abord sélectionner un type de TVA");
        return;
    }

    try {
        const response = await axiosInstance.post('/taux/generer-code', {
            type_tva: form.type_tva,
        });
        form.code = response.data.code;
    } catch (error) {
        console.error('Erreur lors de la génération du code:', error);
        alert('Erreur lors de la génération du code');
    }
}

function onTypeChange() {
    if (form.type_tva && !form.code) {
        genererCode();
    }
}

async function saveTaux() {
    try {
        loading.value = true;

        // Validation des données
        if (!form.code || !form.libelle || !form.type_tva || form.taux_tva === null) {
            alert('Veuillez remplir tous les champs obligatoires');
            return;
        }

        // Validation des dates
        if (form.date_debut && form.date_fin && new Date(form.date_debut) > new Date(form.date_fin)) {
            alert('La date de début ne peut pas être postérieure à la date de fin');
            return;
        }

        // Préparation des données avec formatage des dates
        const dataToSend = {
            ...form,
            date_debut: form.date_debut ? new Date(form.date_debut).toISOString() : null,
            date_fin: form.date_fin ? new Date(form.date_fin).toISOString() : null,
        };

        const request = editedTaux.value
            ? axiosInstance.put(`/taux/${routeIdentifier(editedTaux.value)}`, dataToSend)
            : axiosInstance.post('/taux', dataToSend);

        await request;
        await Promise.all([fetchTaux(), fetchStats()]);
        closeForm();
    } catch (err: any) {
        console.error("Erreur d'enregistrement :", err.response?.data);
        const errorMessage = err.response?.data?.message || err.response?.data?.error || "Erreur lors de l'enregistrement";
        alert('Erreur : ' + errorMessage);
    } finally {
        loading.value = false;
    }
}

function formatDateForInput(dateString: string | null | undefined): string {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toISOString().split('T')[0];
}

function editTaux(taux: TauxTVA) {
    editedTaux.value = taux;
    Object.assign(form, {
        id: taux.id,
        code: taux.code,
        libelle: taux.libelle,
        description: taux.description || '',
        taux_tva: taux.taux_tva,
        type_tva: taux.type_tva,
        actif: taux.actif,
        date_debut: formatDateForInput(taux.date_debut),
        date_fin: formatDateForInput(taux.date_fin),
        compte_comptable: taux.compte_comptable || '',
        notes: taux.notes || '',
    });
    showAdd.value = true;
}

function duplicateTaux(taux: TauxTVA) {
    editedTaux.value = null;
    Object.assign(form, {
        id: null,
        code: taux.code + '_COPY',
        libelle: taux.libelle + ' (Copie)',
        description: taux.description || '',
        taux_tva: taux.taux_tva,
        type_tva: taux.type_tva,
        actif: false, // Par défaut inactif pour une copie
        date_debut: '',
        date_fin: '',
        compte_comptable: taux.compte_comptable || '',
        notes: taux.notes || '',
    });
    showAdd.value = true;
}

function confirmDelete(id: number) {
    tauxToDelete.value = id;
    showDeleteModal.value = true;
}

async function deleteTaux() {
    if (!tauxToDelete.value) return;

    try {
        loading.value = true;
        await axiosInstance.delete(`/taux/${tauxToDelete.value}`);
        await Promise.all([fetchTaux(), fetchStats()]);
        showDeleteModal.value = false;
        tauxToDelete.value = null;
    } catch (err: any) {
        const errorMessage = err.response?.data?.message || err.response?.data?.error || 'Erreur lors de la suppression';
        alert(errorMessage);
    } finally {
        loading.value = false;
    }
}

function closeForm() {
    showAdd.value = false;
    editedTaux.value = null;
    resetForm();
}

function resetForm() {
    Object.assign(form, {
        id: null,
        code: '',
        libelle: '',
        description: '',
        taux_tva: null,
        type_tva: '',
        actif: true,
        date_debut: '',
        date_fin: '',
        compte_comptable: '',
        notes: '',
    });
}

function reinitialiserFiltres() {
    Object.assign(filtres, {
        recherche: '',
        type_tva: '',
        statut: '',
    });
}

async function refreshData() {
    await Promise.all([fetchTaux(), fetchStats()]);
}

function exportData() {
    // Logique d'export des données
    alert("Fonctionnalité d'export en cours de développement");
}

function formatDate(date: string | null | undefined): string {
    if (!date) return '-';
    try {
        const d = new Date(date);
        if (isNaN(d.getTime())) return '-';
        return d.toLocaleDateString('fr-FR', { year: 'numeric', month: '2-digit', day: '2-digit' });
    } catch (error) {
        return '-';
    }
}
</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
}
</style>
