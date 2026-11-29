<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-bold text-red-700">Sorties Stock Matières Premières</h2>
            <div class="flex items-center gap-2">
                <button @click="openAdd" class="rounded-lg bg-red-500 px-4 py-2 text-white shadow-lg transition-all hover:bg-red-600">
                    ➕ Nouvelle sortie
                </button>
                <div class="group relative">
                    <button class="flex items-center gap-1 rounded-lg bg-gray-200 px-4 py-2 text-red-700 shadow transition-all hover:bg-gray-300">
                        📊 Exporter ▼
                    </button>
                    <div
                        class="absolute right-0 z-10 mt-2 w-32 rounded-lg border bg-white opacity-0 shadow-lg transition-opacity group-hover:pointer-events-auto group-hover:opacity-100"
                    >
                        <button @click="exporter('pdf')" class="block w-full px-4 py-2 text-left hover:bg-gray-100">PDF</button>
                        <button @click="exporter('csv')" class="block w-full px-4 py-2 text-left hover:bg-gray-100">CSV</button>
                        <button @click="exporter('txt')" class="block w-full px-4 py-2 text-left hover:bg-gray-100">TXT</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-lg">
            <h3 class="mb-4 text-lg font-semibold text-gray-800">🔍 Filtres de recherche</h3>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <input
                    v-model="filtre.recherche"
                    placeholder="Recherche référence..."
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-red-500 focus:ring-2 focus:ring-red-500"
                />
                <select
                    v-model="filtre.matiere_premiere"
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-red-500 focus:ring-2 focus:ring-red-500"
                >
                    <option value="">Toutes les matières premières</option>
                    <option v-for="mp in matieresPremieres" :key="mp.id" :value="mp.id">{{ mp.nom }}</option>
                </select>
                <select
                    v-model="filtre.type_usage"
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-red-500 focus:ring-2 focus:ring-red-500"
                >
                    <option value="">Tous les types d'usage</option>
                    <option value="test">Test/Qualité</option>
                    <option value="maintenance">Maintenance</option>
                    <option value="formation">Formation</option>
                    <option value="bureau">Usage bureau</option>
                    <option value="autre">Autre</option>
                </select>
                <input
                    v-model="filtre.date_debut"
                    type="date"
                    class="rounded-lg border border-gray-300 p-3 transition-all focus:border-red-500 focus:ring-2 focus:ring-red-500"
                />
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg">
            <table class="w-full">
                <thead>
                    <tr class="bg-gradient-to-r from-red-500 to-red-600 text-white">
                        <th class="p-4 text-left font-semibold">📋 Référence</th>
                        <th class="p-4 text-left font-semibold">🏷️ Matière première</th>
                        <th class="p-4 text-left font-semibold">📊 Quantité</th>
                        <th class="p-4 text-left font-semibold">🎯 Type d'usage</th>
                        <th class="p-4 text-left font-semibold">📅 Date sortie</th>
                        <th class="p-4 text-left font-semibold">👤 Responsable</th>
                        <th class="p-4 text-left font-semibold">📝 Motif</th>
                        <th class="p-4 text-left font-semibold">⚙️ Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="sortie in sortiesFiltres"
                        :key="sortie.id"
                        class="cursor-pointer border-b border-gray-200 transition-all duration-200 hover:bg-gradient-to-r hover:from-red-50 hover:to-pink-50"
                        @dblclick="voirDetails(sortie)"
                    >
                        <td class="p-4">
                            <span class="rounded bg-red-100 px-2 py-1 font-mono text-sm text-red-800">{{ sortie.reference }}</span>
                        </td>
                        <td class="p-4 font-medium">{{ sortie.matiere_premiere?.nom }}</td>
                        <td class="p-4">
                            <span class="font-semibold">{{ displayNumber(sortie.quantite_sortie) }}</span>
                            <span class="ml-1 text-sm text-gray-500">{{ sortie.matiere_premiere?.unite }}</span>
                        </td>
                        <td class="p-4">
                            <span
                                :class="getTypeUsageClass(sortie.type_usage)"
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                            >
                                {{ getTypeUsageLabel(sortie.type_usage) }}
                            </span>
                        </td>
                        <td class="p-4 text-sm text-gray-600">{{ formatDate(sortie.date_sortie) }}</td>
                        <td class="p-4 text-sm">{{ sortie.responsable }}</td>
                        <td class="max-w-xs truncate p-4 text-sm text-gray-600">{{ sortie.motif }}</td>
                        <td class="p-4">
                            <div class="flex space-x-2">
                                <button
                                    @click="editSortie(sortie)"
                                    class="inline-flex items-center rounded-md border border-blue-300 px-3 py-1 text-sm text-blue-700 transition-colors hover:bg-blue-50"
                                >
                                    ✏️ Modifier
                                </button>
                                <button
                                    @click="voirDetails(sortie)"
                                    class="inline-flex items-center rounded-md border border-green-300 px-3 py-1 text-sm text-green-700 transition-colors hover:bg-green-50"
                                >
                                    👁️ Détails
                                </button>
                                <button
                                    @click="confirmDelete(sortie.id)"
                                    class="inline-flex items-center rounded-md border border-red-300 px-3 py-1 text-sm text-red-700 transition-colors hover:bg-red-50"
                                >
                                    🗑️ Supprimer
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal Ajout/Modification -->
        <div v-if="showForm" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div class="max-h-[90vh] w-[800px] overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-2xl">
                <!-- Header du formulaire -->
                <div class="rounded-t-xl bg-gradient-to-r from-red-500 to-red-600 p-6 text-white">
                    <h3 class="text-2xl font-bold">{{ editedSortie ? '✏️ Modifier' : '➕ Créer' }} une sortie de stock MP</h3>
                    <p class="mt-1 text-red-100">Enregistrer une consommation ponctuelle de matière première</p>
                </div>

                <form @submit.prevent="saveSortie" class="space-y-6 p-6">
                    <!-- Informations de base -->
                    <div class="rounded-lg border-l-4 border-red-400 bg-red-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-red-800">📋 Informations de base</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Référence *</label>
                                <input
                                    v-model="form.reference"
                                    placeholder="Ex: SORT001"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-red-500 focus:ring-2 focus:ring-red-500"
                                    required
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Matière première *</label>
                                <select
                                    v-model="form.matiere_premiere_id"
                                    @change="onMatierePremiereChange"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-red-500 focus:ring-2 focus:ring-red-500"
                                    required
                                >
                                    <option value="" disabled>-- Sélectionner une MP --</option>
                                    <option v-for="mp in matieresPremieres" :key="mp.id" :value="mp.id">
                                        {{ mp.nom }} - Stock: {{ displayNumber(mp.stock_actuel || 0) }} {{ mp.unite }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Type de saisie -->
                    <div class="rounded-lg border-l-4 border-purple-400 bg-purple-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-purple-800">⚙️ Mode de saisie</h4>
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Type de saisie *</label>
                                <select
                                    v-model="typeSaisie"
                                    @change="
                                        if (typeSaisie === 'piece') {
                                            form.multiplicateur = 1;
                                        } else if (!form.multiplicateur || form.multiplicateur === 1) {
                                            form.multiplicateur = 24;
                                        }
                                    "
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    required
                                >
                                    <option value="piece">🔢 Pièce</option>
                                    <option value="pack">📦 Pack</option>
                                </select>
                            </div>

                            <!-- Multiplicateur (affiché uniquement si typeSaisie est 'pack') -->
                            <div v-if="typeSaisie === 'pack'">
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Multiplicateur <span class="text-red-600">*</span>
                                </label>
                                <input
                                    v-model.number="form.multiplicateur"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    placeholder="24"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    required
                                />
                                <div class="mt-1 text-xs text-gray-500">Ex: 3, 5, 10, 12, 24...</div>
                            </div>
                        </div>
                    </div>

                    <!-- Quantité et type d'usage -->
                    <div class="rounded-lg border-l-4 border-orange-400 bg-orange-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-orange-800">📦 Quantité et usage</h4>
                        <div class="grid grid-cols-3 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Quantité *</label>
                                <input
                                    v-model.number="form.quantite_sortie"
                                    type="number"
                                    step="0.01"
                                    placeholder="0"
                                    :max="getStockDisponible()"
                                    min="0"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-orange-500 focus:ring-2 focus:ring-orange-500"
                                    required
                                />

                                <!-- Affichage de la conversion en temps réel -->
                                <div
                                    v-if="form.quantite_sortie && typeSaisie === 'pack' && form.multiplicateur"
                                    class="mt-2 rounded-lg border border-blue-200 bg-blue-50 p-2"
                                >
                                    <p class="text-xs font-semibold text-blue-800">
                                        📦 {{ displayNumber(form.quantite_sortie) }} pack(s) =
                                        {{ trimDecimalZeros(quantiteEnPieces.toFixed(2)) }} pièces
                                    </p>
                                </div>
                                <div
                                    v-else-if="form.quantite_sortie && typeSaisie === 'piece'"
                                    class="mt-2 rounded-lg border border-green-200 bg-green-50 p-2"
                                >
                                    <p class="text-xs font-semibold text-green-800">🔢 {{ displayNumber(form.quantite_sortie) }} pièce(s)</p>
                                </div>

                                <p class="mt-1 text-xs text-gray-500">Stock disponible: {{ getStockDisponible() }} {{ getUnite() }}</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Type d'usage *</label>
                                <select
                                    v-model="form.type_usage"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-orange-500 focus:ring-2 focus:ring-orange-500"
                                    required
                                >
                                    <option value="">-- Sélectionner --</option>
                                    <option value="test">Test/Qualité</option>
                                    <option value="maintenance">Maintenance</option>
                                    <option value="formation">Formation</option>
                                    <option value="bureau">Usage bureau</option>
                                    <option value="autre">Autre</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Date sortie *</label>
                                <input
                                    v-model="form.date_sortie"
                                    type="date"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-orange-500 focus:ring-2 focus:ring-orange-500"
                                    required
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Responsable et motif -->
                    <div class="rounded-lg border-l-4 border-blue-400 bg-blue-50 p-4">
                        <h4 class="mb-4 text-lg font-semibold text-blue-800">👤 Responsable et motif</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Responsable *</label>
                                <input
                                    v-model="form.responsable"
                                    placeholder="Nom du responsable"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    required
                                />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Motif détaillé</label>
                                <textarea
                                    v-model="form.motif"
                                    placeholder="Détails sur l'usage de la matière première"
                                    class="w-full rounded-lg border border-gray-300 p-3 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                    rows="3"
                                ></textarea>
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
                            class="rounded-lg bg-gradient-to-r from-red-500 to-red-600 px-6 py-3 font-medium text-white shadow-lg transition-all duration-200 hover:from-red-600 hover:to-red-700"
                        >
                            💾 {{ editedSortie ? 'Modifier' : 'Enregistrer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { displayNumber, trimDecimalZeros } from '@/lib/numberDisplay';
import { getDownloadUrl } from '@/utils/url';
import { computed, onMounted, reactive, ref } from 'vue';

const sorties = ref([]);
const matieresPremieres = ref([]);

// Variable pour le type de saisie (pack ou pièce)
const typeSaisie = ref('piece'); // par défaut en pièce

const form = reactive({
    reference: '',
    matiere_premiere_id: '',
    quantite_sortie: 0,
    multiplicateur: 1, // Par défaut 1 pour pièce, sera mis à 24 si pack
    type_usage: '',
    date_sortie: '',
    responsable: '',
    motif: '',
});

const showForm = ref(false);
const editedSortie = ref(null);

const filtre = reactive({
    recherche: '',
    matiere_premiere: '',
    type_usage: '',
    date_debut: '',
});

// Computed property pour calculer la quantité en pièces
const quantiteEnPieces = computed(() => {
    if (!form.quantite_sortie) return 0;
    if (typeSaisie.value === 'pack') {
        const multiplicateur = form.multiplicateur || 24;
        return parseFloat(form.quantite_sortie) * multiplicateur;
    }
    return parseFloat(form.quantite_sortie);
});

const sortiesFiltres = computed(() => {
    return sorties.value.filter((sortie) => {
        // Recherche référence
        const rech = filtre.recherche?.toLowerCase() || '';
        if (rech && !sortie.reference?.toLowerCase().includes(rech)) return false;

        // Matière première
        if (filtre.matiere_premiere && String(sortie.matiere_premiere_id) !== String(filtre.matiere_premiere)) return false;

        // Type d'usage
        if (filtre.type_usage && sortie.type_usage !== filtre.type_usage) return false;

        // Date début
        if (filtre.date_debut && sortie.date_sortie < filtre.date_debut) return false;

        return true;
    });
});

onMounted(async () => {
    try {
        const [sortiesRes, mps] = await Promise.all([axiosInstance.get('/sorties-stock-mp'), axiosInstance.get('/matieres-premieres')]);
        sorties.value = sortiesRes.data;
        matieresPremieres.value = mps.data;
    } catch (error) {
        alert('Erreur lors du chargement des données : ' + (error.response?.data?.message || error.message));
    }
});

function openAdd() {
    editedSortie.value = null;
    resetForm();
    showForm.value = true;
}

function editSortie(sortie) {
    editedSortie.value = sortie;
    Object.assign(form, sortie);

    // Formater la date pour l'input de type date
    if (sortie.date_sortie) {
        form.date_sortie = new Date(sortie.date_sortie).toISOString().split('T')[0];
    }

    showForm.value = true;
}

function voirDetails(sortie) {}

function onMatierePremiereChange() {
    // Réinitialiser la quantité si la MP change
    form.quantite_sortie = 0;
}

function getStockDisponible() {
    if (!form.matiere_premiere_id) return 0;
    const mp = matieresPremieres.value.find((m) => m.id === form.matiere_premiere_id);
    return mp ? mp.stock_actuel || 0 : 0;
}

function getUnite() {
    if (!form.matiere_premiere_id) return '';
    const mp = matieresPremieres.value.find((m) => m.id === form.matiere_premiere_id);
    return mp ? mp.unite : '';
}

function saveSortie() {
    // Validation de la quantité (utiliser la quantité convertie)
    if (quantiteEnPieces.value > getStockDisponible()) {
        const message =
            typeSaisie.value === 'pack'
                ? `❌ Quantité supérieure au stock disponible ! (${form.quantite_sortie} pack(s) = ${quantiteEnPieces.value} pièces > ${getStockDisponible()} pièces disponibles)`
                : `❌ Quantité supérieure au stock disponible !`;
        alert(message);
        return;
    }

    // Créer une copie du formulaire avec la quantité convertie si nécessaire
    const dataToSend = { ...form };

    // Convertir la quantité en pièces si le type de saisie est "pack"
    if (typeSaisie.value === 'pack') {
        dataToSend.quantite_sortie = quantiteEnPieces.value;
    }

    const request = editedSortie.value
        ? axiosInstance.put(`/sorties-stock-mp/${editedSortie.value.id}`, dataToSend)
        : axiosInstance.post('/sorties-stock-mp', dataToSend);

    request
        .then(() => {
            axiosInstance.get('/sorties-stock-mp').then((res) => (sorties.value = res.data));
            closeForm();
            alert('✅ Sortie enregistrée avec succès !');
        })
        .catch((err) => {
            console.error("Erreur d'enregistrement :", err.response?.data);
            alert('Erreur : ' + JSON.stringify(err.response?.data?.errors || err.message));
        });
}

function confirmDelete(id) {
    if (confirm('Supprimer cette sortie de stock ?')) {
        axiosInstance
            .delete(`/sorties-stock-mp/${id}`)
            .then(() => {
                sorties.value = sorties.value.filter((sortie) => sortie.id !== id);
            })
            .catch((err) => {
                alert('Erreur lors de la suppression : ' + (err.response?.data?.message || err.message));
            });
    }
}

function closeForm() {
    showForm.value = false;
    resetForm();
}

function resetForm() {
    Object.assign(form, {
        reference: '',
        matiere_premiere_id: '',
        quantite_sortie: 0,
        type_usage: '',
        date_sortie: '',
        responsable: '',
        motif: '',
    });
    // Réinitialiser le type de saisie à "pièce" par défaut
    typeSaisie.value = 'piece';
}

function exporter(format) {
    window.open(getDownloadUrl(`/sorties-stock-mp/export/${format}`), '_blank');
}

function formatDate(date) {
    if (!date) return '-';
    const d = new Date(date);
    return d.toLocaleDateString('fr-FR', { year: 'numeric', month: '2-digit', day: '2-digit' });
}

function getTypeUsageClass(type) {
    switch (type) {
        case 'test':
            return 'bg-blue-100 text-blue-800';
        case 'maintenance':
            return 'bg-orange-100 text-orange-800';
        case 'formation':
            return 'bg-green-100 text-green-800';
        case 'bureau':
            return 'bg-purple-100 text-purple-800';
        case 'autre':
            return 'bg-gray-100 text-gray-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
}

function getTypeUsageLabel(type) {
    switch (type) {
        case 'test':
            return 'Test/Qualité';
        case 'maintenance':
            return 'Maintenance';
        case 'formation':
            return 'Formation';
        case 'bureau':
            return 'Usage bureau';
        case 'autre':
            return 'Autre';
        default:
            return 'Inconnu';
    }
}
</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
}
</style>
