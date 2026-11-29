<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <!-- En-tête -->
        <div class="mb-6 flex flex-col items-start justify-between sm:flex-row sm:items-center">
            <div>
                <h1 class="mb-2 text-3xl font-bold text-purple-800">📊 Écritures Comptables GesPro</h1>
                <p class="text-gray-600">Gestion des écritures comptables pour la production</p>
            </div>
            <div class="mt-4 flex flex-wrap gap-2 sm:mt-0">
                <button @click="ouvrirModalAjout" class="rounded-lg bg-purple-600 px-4 py-2 text-white shadow transition hover:bg-purple-700">
                    ➕ Nouvelle Écriture
                </button>
                <button @click="exporterEcritures" class="rounded-lg bg-green-600 px-4 py-2 text-white shadow transition hover:bg-green-700">
                    📄 Exporter
                </button>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-purple-600">{{ totalEcritures }}</div>
                <div class="text-sm text-gray-600">Total Écritures</div>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-green-600">{{ ecrituresValidees }}</div>
                <div class="text-sm text-gray-600">Validées</div>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-orange-600">{{ ecrituresEnAttente }}</div>
                <div class="text-sm text-gray-600">En Attente</div>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-blue-600">{{ montantTotal }} FCFA</div>
                <div class="text-sm text-gray-600">Montant Total</div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mb-6 rounded-lg bg-white p-4 shadow">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-lg font-semibold">🔍 Filtres de recherche</h3>
                <button @click="reinitialiserFiltres" class="rounded bg-gray-500 px-3 py-1 text-sm text-white transition-colors hover:bg-gray-600">
                    🔄 Réinitialiser
                </button>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Recherche</label>
                    <input
                        v-model="filtres.recherche"
                        placeholder="Numéro, description..."
                        class="w-full rounded border p-2 focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                    />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Type d'écriture</label>
                    <select
                        v-model="filtres.type_ecriture"
                        class="w-full rounded border p-2 focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                    >
                        <option value="">Tous les types</option>
                        <option value="production_mp">Production MP</option>
                        <option value="production_marchandise">Production Marchandise</option>
                        <option value="consommation_mp">Consommation MP</option>
                        <option value="cout_production">Coût de Production</option>
                        <option value="amortissement">Amortissement</option>
                        <option value="autre">Autre</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Statut</label>
                    <select v-model="filtres.statut" class="w-full rounded border p-2 focus:border-purple-500 focus:ring-2 focus:ring-purple-500">
                        <option value="">Tous les statuts</option>
                        <option value="brouillon">Brouillon</option>
                        <option value="validé">Validé</option>
                        <option value="comptabilisé">Comptabilisé</option>
                        <option value="annulé">Annulé</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Période</label>
                    <select v-model="filtres.periode" class="w-full rounded border p-2 focus:border-purple-500 focus:ring-2 focus:ring-purple-500">
                        <option value="">Toutes les périodes</option>
                        <option value="aujourd_hui">Aujourd'hui</option>
                        <option value="cette_semaine">Cette semaine</option>
                        <option value="ce_mois">Ce mois</option>
                        <option value="ce_trimestre">Ce trimestre</option>
                        <option value="cette_annee">Cette année</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Liste des écritures -->
        <div class="overflow-hidden rounded-lg bg-white shadow">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-purple-100 tracking-wider text-purple-800 uppercase">
                        <tr>
                            <th class="p-3 text-left">Numéro</th>
                            <th class="p-3 text-left">Date</th>
                            <th class="p-3 text-left">Type</th>
                            <th class="p-3 text-left">Description</th>
                            <th class="p-3 text-right">Débit</th>
                            <th class="p-3 text-right">Crédit</th>
                            <th class="p-3 text-center">Statut</th>
                            <th class="p-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="ecriture in ecrituresFiltrees"
                            :key="identifiantEcriture(ecriture)"
                            class="border-b transition-colors hover:bg-gray-50"
                        >
                            <td class="rounded bg-gray-100 p-3 px-2 py-1 font-mono text-sm">
                                {{ ecriture.numero_ecriture || ecriture.numero }}
                            </td>
                            <td class="p-3">
                                {{ formatDate(ecriture.date_ecriture) }}
                            </td>
                            <td class="p-3">
                                <span class="rounded-full px-2 py-1 text-xs" :class="getTypeBadgeClass(ecriture.type_ecriture)">
                                    {{ getTypeLabel(ecriture.type_ecriture) }}
                                </span>
                            </td>
                            <td class="p-3">
                                <div class="font-medium">{{ ecriture.libelle || ecriture.description }}</div>
                                <div class="text-xs text-gray-500">{{ ecriture.reference }}</div>
                            </td>
                            <td class="p-3 text-right font-mono">
                                {{ formatMontant(ecriture.montant_debit) }}
                            </td>
                            <td class="p-3 text-right font-mono">
                                {{ formatMontant(ecriture.montant_credit) }}
                            </td>
                            <td class="p-3 text-center">
                                <span class="rounded-full px-2 py-1 text-xs" :class="getStatutBadgeClass(ecriture.statut)">
                                    {{ getStatutLabel(ecriture.statut) }}
                                </span>
                            </td>
                            <td class="space-x-2 p-3 text-center">
                                <button @click="voirDetails(ecriture)" class="text-blue-600 transition hover:text-blue-800" title="Voir détails">
                                    👁️
                                </button>
                                <button
                                    @click="editerEcriture(ecriture)"
                                    v-if="ecriture.statut === 'brouillon'"
                                    class="text-green-600 transition hover:text-green-800"
                                    title="Modifier"
                                >
                                    ✏️
                                </button>
                                <button
                                    @click="validerEcriture(ecriture)"
                                    v-if="ecriture.statut === 'brouillon'"
                                    class="text-purple-600 transition hover:text-purple-800"
                                    title="Valider"
                                >
                                    ✅
                                </button>
                                <button
                                    @click="annulerEcriture(ecriture)"
                                    v-if="peutEtreAnnulee(ecriture.statut)"
                                    class="text-red-600 transition hover:text-red-800"
                                    title="Annuler"
                                >
                                    ❌
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Message si aucun résultat -->
            <div v-if="ecrituresFiltrees.length === 0" class="p-8 text-center text-gray-500">
                <div class="mb-4 text-4xl">📊</div>
                <div class="mb-2 text-lg font-semibold">Aucune écriture trouvée</div>
                <div class="text-sm">Essayez de modifier vos critères de recherche ou créez une nouvelle écriture</div>
            </div>
        </div>

        <!-- Modal d'ajout/modification -->
        <div v-if="showModal" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="mx-4 max-h-[90vh] w-full max-w-4xl overflow-hidden rounded-lg bg-white shadow-xl">
                <!-- Header -->
                <div class="flex items-center justify-between border-b p-4">
                    <div>
                        <h3 class="text-lg font-semibold">{{ isEditing ? 'Modifier' : 'Nouvelle' }} Écriture Comptable</h3>
                        <p class="text-sm text-gray-600">
                            {{ isEditing ? "Modifiez les informations de l'écriture" : 'Créez une nouvelle écriture comptable pour la production' }}
                        </p>
                    </div>
                    <button @click="fermerModal" class="text-gray-400 hover:text-gray-600">
                        <span class="text-2xl">×</span>
                    </button>
                </div>

                <!-- Content -->
                <div class="max-h-[70vh] space-y-4 overflow-y-auto p-4">
                    <form @submit.prevent="sauvegarderEcriture">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Numéro *</label>
                                <div class="flex items-center space-x-2">
                                    <input
                                        v-model="form.numero"
                                        type="text"
                                        required
                                        class="flex-1 rounded border p-2 focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                        placeholder="Ex: EC-2024-001"
                                    />
                                    <button
                                        type="button"
                                        @click="genererNumero"
                                        class="rounded bg-purple-500 px-3 py-2 text-sm text-white transition-colors hover:bg-purple-600"
                                    >
                                        🔄 Générer
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Date d'écriture *</label>
                                <input
                                    v-model="form.date_ecriture"
                                    type="date"
                                    required
                                    class="w-full rounded border p-2 focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Type d'écriture *</label>
                                <select
                                    v-model="form.type_ecriture"
                                    required
                                    class="w-full rounded border p-2 focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                >
                                    <option value="">Sélectionner un type</option>
                                    <option value="production_mp">Production MP</option>
                                    <option value="production_marchandise">Production Marchandise</option>
                                    <option value="consommation_mp">Consommation MP</option>
                                    <option value="cout_production">Coût de Production</option>
                                    <option value="amortissement">Amortissement</option>
                                    <option value="autre">Autre</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Référence</label>
                                <input
                                    v-model="form.reference"
                                    type="text"
                                    class="w-full rounded border p-2 focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                    placeholder="Référence document"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Description *</label>
                            <textarea
                                v-model="form.description"
                                rows="3"
                                required
                                class="w-full rounded border p-2 focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                placeholder="Description détaillée de l'écriture..."
                            ></textarea>
                        </div>

                        <!-- Lignes d'écriture -->
                        <div class="border-t pt-4">
                            <h4 class="mb-4 text-lg font-semibold">📝 Lignes d'écriture</h4>
                            <div class="space-y-3">
                                <div v-for="(ligne, index) in form.lignes" :key="index" class="grid grid-cols-12 items-center gap-2">
                                    <div class="col-span-3">
                                        <input v-model="ligne.compte" type="text" placeholder="Compte" class="w-full rounded border p-2 text-sm" />
                                    </div>
                                    <div class="col-span-4">
                                        <input v-model="ligne.libelle" type="text" placeholder="Libellé" class="w-full rounded border p-2 text-sm" />
                                    </div>
                                    <div class="col-span-2">
                                        <input
                                            v-model="ligne.debit"
                                            type="number"
                                            step="0.01"
                                            placeholder="Débit"
                                            class="w-full rounded border p-2 text-sm"
                                        />
                                    </div>
                                    <div class="col-span-2">
                                        <input
                                            v-model="ligne.credit"
                                            type="number"
                                            step="0.01"
                                            placeholder="Crédit"
                                            class="w-full rounded border p-2 text-sm"
                                        />
                                    </div>
                                    <div class="col-span-1">
                                        <button type="button" @click="supprimerLigne(index)" class="text-red-600 hover:text-red-800">🗑️</button>
                                    </div>
                                </div>
                                <button type="button" @click="ajouterLigne" class="text-sm text-purple-600 hover:text-purple-800">
                                    ➕ Ajouter une ligne
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Statut</label>
                                <select
                                    v-model="form.statut"
                                    class="w-full rounded border p-2 focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                >
                                    <option value="brouillon">Brouillon</option>
                                    <option value="validé">Validé</option>
                                    <option value="comptabilisé">Comptabilisé</option>
                                    <option value="annulé">Annulé</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Notes</label>
                                <textarea
                                    v-model="form.notes"
                                    rows="2"
                                    class="w-full rounded border p-2 focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                    placeholder="Notes additionnelles"
                                ></textarea>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Footer -->
                <div class="flex justify-end gap-2 border-t p-4">
                    <button @click="fermerModal" class="rounded border px-4 py-2 hover:bg-gray-50">Annuler</button>
                    <button
                        @click="sauvegarderEcriture"
                        :disabled="sauvegardeEnCours"
                        class="rounded bg-purple-600 px-4 py-2 text-white hover:bg-purple-700 disabled:bg-gray-400"
                    >
                        {{ sauvegardeEnCours ? 'Sauvegarde...' : isEditing ? 'Modifier' : 'Créer' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { computed, onMounted, ref } from 'vue';

const identifiantEcriture = (ecriture) => ecriture?.uuid || ecriture?.id;

const normaliserStatut = (statut) => {
    const statuts = {
        valide: 'validé',
        validee: 'validé',
        comptabilise: 'comptabilisé',
        annule: 'annulé',
        annulee: 'annulé',
        en_attente: 'brouillon',
    };
    return statuts[statut] || statut;
};

const peutEtreAnnulee = (statut) => !['annulé', 'comptabilisé'].includes(normaliserStatut(statut));

// État réactif
const ecritures = ref([]);
const showModal = ref(false);
const isEditing = ref(false);
const sauvegardeEnCours = ref(false);

const filtres = ref({
    recherche: '',
    type_ecriture: '',
    statut: '',
    periode: '',
});

const form = ref({
    id: null,
    uuid: null,
    numero: '',
    date_ecriture: '',
    type_ecriture: '',
    reference: '',
    description: '',
    lignes: [{ compte: '', libelle: '', debit: '', credit: '' }],
    statut: 'brouillon',
    notes: '',
});

// Computed properties
const totalEcritures = computed(() => ecritures.value.length);

const ecrituresValidees = computed(() => {
    return ecritures.value.filter((e) => e.statut === 'validé').length;
});

const ecrituresEnAttente = computed(() => {
    return ecritures.value.filter((e) => e.statut === 'brouillon').length;
});

const montantTotal = computed(() => {
    return ecritures.value
        .filter((e) => e.statut === 'validé')
        .reduce((total, e) => total + (parseFloat(e.montant_debit) || 0), 0)
        .toLocaleString('fr-FR');
});

const ecrituresFiltrees = computed(() => {
    let filtered = ecritures.value;

    // Filtre par recherche
    if (filtres.value.recherche) {
        const terme = filtres.value.recherche.toLowerCase();
        filtered = filtered.filter((e) =>
            [e.numero_ecriture || e.numero, e.libelle || e.description, e.reference].some((valeur) =>
                String(valeur || '').toLowerCase().includes(terme),
            ),
        );
    }

    // Filtre par type d'écriture
    if (filtres.value.type_ecriture) {
        filtered = filtered.filter((e) => e.type_ecriture === filtres.value.type_ecriture);
    }

    // Filtre par statut
    if (filtres.value.statut) {
        filtered = filtered.filter((e) => e.statut === filtres.value.statut);
    }

    // Filtre par période
    if (filtres.value.periode) {
        const aujourdhui = new Date();
        const dateEcriture = new Date();

        switch (filtres.value.periode) {
            case 'aujourd_hui':
                filtered = filtered.filter((e) => {
                    const date = new Date(e.date_ecriture);
                    return date.toDateString() === aujourdhui.toDateString();
                });
                break;
            case 'cette_semaine':
                const debutSemaine = new Date(aujourdhui.setDate(aujourdhui.getDate() - aujourdhui.getDay()));
                filtered = filtered.filter((e) => {
                    const date = new Date(e.date_ecriture);
                    return date >= debutSemaine;
                });
                break;
            // Ajouter d'autres cas selon les besoins
        }
    }

    return filtered;
});

// Méthodes
const chargerEcritures = async () => {
    try {
        // Vue GesPro : vue générale, aucun filtre type_production (MP et marchandises inclus)
        const response = await axiosInstance.get('/api/ecritures-comptables-production');
        const data = response.data?.data ?? response.data ?? [];

        ecritures.value = data.map((ecriture) => ({
            ...ecriture,
            statut: normaliserStatut(ecriture.statut),
        }));
    } catch (error) {
        console.error('Erreur lors du chargement des écritures:', error);
    }
};

const ouvrirModalAjout = () => {
    isEditing.value = false;
    reinitialiserForm();
    showModal.value = true;
};

const editerEcriture = (ecriture) => {
    isEditing.value = true;
    form.value = {
        id: ecriture.id,
        uuid: ecriture.uuid,
        numero: ecriture.numero_ecriture || ecriture.numero,
        date_ecriture: ecriture.date_ecriture,
        type_ecriture: ecriture.type_ecriture,
        reference: ecriture.reference,
        description: ecriture.libelle || ecriture.description,
        lignes: ecriture.lignes || [{ compte: '', libelle: '', debit: '', credit: '' }],
        statut: normaliserStatut(ecriture.statut),
        notes: ecriture.notes,
    };
    showModal.value = true;
};

const fermerModal = () => {
    showModal.value = false;
    reinitialiserForm();
};

const reinitialiserForm = () => {
    form.value = {
        id: null,
        uuid: null,
        numero: '',
        date_ecriture: new Date().toISOString().split('T')[0],
        type_ecriture: '',
        reference: '',
        description: '',
        lignes: [{ compte: '', libelle: '', debit: '', credit: '' }],
        statut: 'brouillon',
        notes: '',
    };
};

const ajouterLigne = () => {
    form.value.lignes.push({ compte: '', libelle: '', debit: '', credit: '' });
};

const supprimerLigne = (index) => {
    if (form.value.lignes.length > 1) {
        form.value.lignes.splice(index, 1);
    }
};

const genererNumero = async () => {
    try {
        const response = await axiosInstance.get('/api/ecritures-comptables-production/generer-numero');
        form.value.numero = response.data.numero || response.data;
    } catch (error) {
        console.error('Erreur lors de la génération du numéro:', error);
        // Repli local si la route canonicale de génération de numéro n'est pas disponible
        form.value.numero = `EC-${new Date().getFullYear()}-${String(Date.now()).slice(-6)}`;
    }
};

const sauvegarderEcriture = async () => {
    try {
        sauvegardeEnCours.value = true;

        if (isEditing.value) {
            await axiosInstance.put(`/api/ecritures-comptables-production/${identifiantEcriture(form.value)}`, form.value);
        } else {
            await axiosInstance.post('/api/ecritures-comptables-production', form.value);
        }

        await chargerEcritures();
        fermerModal();
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);
        alert("Erreur lors de la sauvegarde de l'écriture");
    } finally {
        sauvegardeEnCours.value = false;
    }
};

const validerEcriture = async (ecriture) => {
    if (confirm('Valider cette écriture ?')) {
        try {
            await axiosInstance.post(`/api/ecritures-comptables-production/${identifiantEcriture(ecriture)}/valider`);
            await chargerEcritures();
        } catch (error) {
            console.error('Erreur lors de la validation:', error);
            alert('Erreur lors de la validation');
        }
    }
};

const annulerEcriture = async (ecriture) => {
    if (confirm('Annuler cette écriture ?')) {
        try {
            await axiosInstance.post(`/api/ecritures-comptables-production/${identifiantEcriture(ecriture)}/annuler`);
            await chargerEcritures();
        } catch (error) {
            console.error("Erreur lors de l'annulation:", error);
            alert("Erreur lors de l'annulation");
        }
    }
};

const voirDetails = (ecriture) => {
    // TODO: Implémenter la vue détaillée
};

const exporterEcritures = () => {
    // TODO: Implémenter l'export
};

const reinitialiserFiltres = () => {
    filtres.value = {
        recherche: '',
        type_ecriture: '',
        statut: '',
        periode: '',
    };
};

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('fr-FR');
};

const formatMontant = (montant) => {
    return (
        parseFloat(montant || 0).toLocaleString('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0,
        }) + ' FCFA'
    );
};

const getTypeLabel = (type) => {
    const typeLabels = {
        production_mp: '🏭 Production MP',
        production_marchandise: '🏭 Production Marchandise',
        consommation_mp: '📦 Consommation MP',
        cout_production: '💰 Coût Production',
        amortissement: '📉 Amortissement',
        autre: '📋 Autre',
    };
    return typeLabels[type] || type;
};

const getTypeBadgeClass = (type) => {
    const badgeClasses = {
        production_mp: 'bg-blue-100 text-blue-800',
        production_marchandise: 'bg-green-100 text-green-800',
        consommation_mp: 'bg-orange-100 text-orange-800',
        cout_production: 'bg-purple-100 text-purple-800',
        amortissement: 'bg-gray-100 text-gray-800',
        autre: 'bg-yellow-100 text-yellow-800',
    };
    return badgeClasses[type] || 'bg-gray-100 text-gray-800';
};

const getStatutLabel = (statut) => {
    const statutNormalise = normaliserStatut(statut);
    const statutLabels = {
        brouillon: 'Brouillon',
        'validé': 'Validé',
        'comptabilisé': 'Comptabilisé',
        'annulé': 'Annulé',
    };
    return statutLabels[statutNormalise] || statut;
};

const getStatutBadgeClass = (statut) => {
    const statutNormalise = normaliserStatut(statut);
    const badgeClasses = {
        brouillon: 'bg-yellow-100 text-yellow-800',
        'validé': 'bg-green-100 text-green-800',
        'comptabilisé': 'bg-blue-100 text-blue-800',
        'annulé': 'bg-red-100 text-red-800',
    };
    return badgeClasses[statutNormalise] || 'bg-gray-100 text-gray-800';
};

// Chargement initial
onMounted(() => {
    chargerEcritures();
});
</script>

<style scoped>
th,
td {
    font-size: 0.875rem;
    text-align: left;
}
</style>
