<template>
    <div class="min-h-screen bg-gradient-to-br from-gray-50 via-orange-50 to-gray-100 p-6">
        <div class="mx-auto max-w-4xl">
            <!-- En-tête avec gradient -->
            <div class="mb-8 rounded-2xl bg-gradient-to-r from-orange-600 to-orange-800 p-8 text-white shadow-xl">
                <h1 class="mb-2 text-4xl font-bold">🛒 Saisie Avance sur Achat</h1>
                <p class="text-lg text-orange-100">Enregistrez les avances accordées aux fournisseurs</p>
            </div>

            <!-- Formulaire principal -->
            <div class="mb-6 rounded-2xl bg-white p-8 shadow-xl">
                <div class="mb-6 flex items-center gap-3">
                    <div class="rounded-lg bg-orange-100 p-3">
                        <svg class="h-6 w-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                            ></path>
                        </svg>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800">Nouvelle Avance</h2>
                </div>

                <form @submit.prevent="sauvegarderAvance" class="space-y-6">
                    <!-- Informations générales -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700"> 🏢 Agence <span class="text-red-500">*</span> </label>
                            <select
                                v-model="form.agence_id"
                                required
                                @change="filtrerCaissesParAgence"
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-3 transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500"
                            >
                                <option value="">Sélectionner une agence</option>
                                <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                    {{ agence.libelle }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700"> 🏦 Caisse <span class="text-red-500">*</span> </label>
                            <select
                                v-model="form.caisse_id"
                                required
                                :disabled="!form.agence_id"
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-3 transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500 disabled:cursor-not-allowed disabled:bg-gray-100"
                            >
                                <option value="">{{ form.agence_id ? 'Sélectionner une caisse' : "Sélectionnez d'abord une agence" }}</option>
                                <option v-for="caisse in caisses" :key="caisse.id" :value="caisse.id">
                                    {{ caisse.nom }} ({{ formatMontant(caisse.solde_actuel) }})
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700"> 👨‍💼 Caissier <span class="text-red-500">*</span> </label>
                            <select
                                v-model="form.caissier_id"
                                required
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-3 transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500"
                            >
                                <option value="">Sélectionner un caissier</option>
                                <option v-for="caissier in caissiers" :key="caissier.id" :value="caissier.id">
                                    {{ caissier.nom_complet }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">
                                📅 Date d'opération <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="datetime-local"
                                v-model="form.date_operation"
                                required
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-3 transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">
                                💰 Montant (FCFA) <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="number"
                                v-model="form.montant"
                                step="0.01"
                                min="0.01"
                                required
                                placeholder="0"
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-3 transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500"
                            />
                        </div>

                        <div class="relative md:col-span-2">
                            <label class="mb-2 block text-sm font-semibold text-gray-700">
                                📄 Facture source <span class="text-xs text-gray-400">(optionnel)</span>
                            </label>
                            <div class="relative">
                                <input
                                    type="text"
                                    v-model="rechercheDocument"
                                    @input="filtrerDocuments"
                                    @focus="showSuggestionsDocument = true"
                                    @blur="masquerSuggestionsAvecDelai"
                                    placeholder="Rechercher une facture (code, client, montant)..."
                                    class="w-full rounded-lg border-2 border-gray-300 bg-white px-4 py-3 pr-10 transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500"
                                />
                                <svg
                                    class="absolute top-1/2 right-3 h-5 w-5 -translate-y-1/2 text-gray-400"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                                    ></path>
                                </svg>

                                <!-- Liste de suggestions - Factures uniquement -->
                                <div
                                    v-if="showSuggestionsDocument && documentsFiltres.length > 0"
                                    class="absolute z-50 mt-1 max-h-96 w-full overflow-auto rounded-lg border-2 border-blue-200 bg-white shadow-2xl"
                                >
                                    <!-- Factures non soldées uniquement -->
                                    <div class="sticky top-0 bg-blue-50 px-4 py-2 text-xs font-semibold text-blue-800">📄 Factures non soldées</div>
                                    <button
                                        v-for="doc in documentsFiltres"
                                        :key="doc.code"
                                        type="button"
                                        @click="selectionnerDocument(doc)"
                                        class="w-full border-b border-gray-100 px-4 py-3 text-left transition hover:bg-blue-50 focus:bg-blue-50 focus:outline-none"
                                    >
                                        <div class="flex items-start justify-between">
                                            <div class="flex-1">
                                                <div class="font-semibold text-gray-900">{{ doc.code }}</div>
                                                <div class="text-sm text-gray-600">{{ doc.client }}</div>
                                            </div>
                                            <div class="text-right">
                                                <div class="text-xs text-gray-500">Total: {{ displayNumber(doc.montant_format) }}</div>
                                                <div class="font-semibold text-orange-600">Reste: {{ doc.reste_a_payer_format }}</div>
                                            </div>
                                        </div>
                                    </button>
                                </div>

                                <!-- Message si aucun résultat -->
                                <div
                                    v-if="showSuggestionsDocument && rechercheDocument && documentsFiltres.length === 0"
                                    class="absolute z-50 mt-1 w-full rounded-lg border-2 border-gray-200 bg-white p-4 text-center text-gray-500 shadow-xl"
                                >
                                    🔍 Aucune facture non soldée trouvée
                                </div>
                            </div>
                            <p class="mt-1 text-xs text-gray-500">💡 Tapez pour rechercher une facture (code, client, montant...)</p>
                        </div>

                        <div class="md:col-span-2">
                            <label class="mb-2 block text-sm font-semibold text-gray-700"> 📝 Description <span class="text-red-500">*</span> </label>
                            <textarea
                                v-model="form.description"
                                required
                                rows="3"
                                placeholder="Description détaillée de l'avance..."
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-3 transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500"
                            ></textarea>
                        </div>

                        <div class="md:col-span-2">
                            <label class="mb-2 block text-sm font-semibold text-gray-700"> 💬 Motif <span class="text-red-500">*</span> </label>
                            <input
                                type="text"
                                v-model="form.motif"
                                required
                                placeholder="Motif de l'avance (ex: Achat matière première, Commande fournisseur...)"
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-3 transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500"
                            />
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700"> 📊 Statut </label>
                            <select
                                v-model="form.statut"
                                class="w-full rounded-lg border-2 border-gray-300 px-4 py-3 transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500"
                            >
                                <option value="valide">✅ Valider immédiatement</option>
                                <option value="en_attente">⏳ En attente de validation</option>
                            </select>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex items-center justify-between border-t-2 border-gray-200 pt-6">
                        <button
                            type="button"
                            @click="reinitialiserFormulaire"
                            class="flex items-center gap-2 rounded-lg bg-gray-500 px-6 py-3 font-semibold text-white shadow-md transition-all duration-200 hover:bg-gray-600 hover:shadow-lg"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                ></path>
                            </svg>
                            Réinitialiser
                        </button>
                        <button
                            type="submit"
                            :disabled="enCoursEnregistrement"
                            class="flex items-center gap-2 rounded-lg bg-gradient-to-r from-orange-600 to-orange-700 px-8 py-3 font-bold text-white shadow-lg transition-all duration-200 hover:from-orange-700 hover:to-orange-800 hover:shadow-xl disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <svg v-if="!enCoursEnregistrement" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            <svg v-else class="h-5 w-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                ></path>
                            </svg>
                            {{ enCoursEnregistrement ? 'Enregistrement...' : "Enregistrer l'avance" }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Historique récent -->
            <div v-if="avancesRecentes.length > 0" class="rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="mb-4 flex items-center gap-2 text-xl font-bold text-gray-800">
                    <svg class="h-6 w-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Avances récentes
                </h3>
                <div class="space-y-3">
                    <div
                        v-for="avance in avancesRecentes"
                        :key="avance.id"
                        class="flex items-center justify-between rounded-lg bg-gray-50 p-4 transition-colors hover:bg-gray-100"
                    >
                        <div class="flex-1">
                            <div class="font-semibold text-gray-900">{{ avance.description }}</div>
                            <div class="text-sm text-gray-600">{{ avance.date }} • {{ avance.caissier }}</div>
                        </div>
                        <div class="text-right">
                            <div class="font-bold text-orange-600">{{ displayNumber(avance.montant) }}</div>
                            <div class="text-xs text-gray-500">{{ avance.statut }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notification Toast -->
            <transition name="slide-fade">
                <div
                    v-if="notification.visible"
                    :class="notification.type === 'success' ? 'bg-green-500' : 'bg-red-500'"
                    class="fixed right-6 bottom-6 z-50 flex max-w-md items-center gap-3 rounded-lg px-6 py-4 text-white shadow-2xl"
                >
                    <svg v-if="notification.type === 'success'" class="h-6 w-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                        ></path>
                    </svg>
                    <svg v-else class="h-6 w-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                        ></path>
                    </svg>
                    <div class="flex-1 font-semibold">{{ notification.message }}</div>
                    <button @click="notification.visible = false" class="flex-shrink-0 transition-opacity hover:opacity-75">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </transition>
        </div>
    </div>
</template>

<script setup lang="ts">
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { onMounted, reactive, ref } from 'vue';

// Données
const agences = ref([]);
const caisses = ref([]);
const caissesToutes = ref([]);
const caissiers = ref([]);
const avancesRecentes = ref([]);
const documentsDisponibles = ref({
    bons_commande: [],
    factures: [],
    proformas: [],
    bordereaux_livraison: [],
});
const rechercheDocument = ref('');
const documentsFiltres = ref([]);
const showSuggestionsDocument = ref(false);
const enCoursEnregistrement = ref(false);

// Formulaire
const form = reactive({
    agence_id: '',
    agence_uuid: null,
    caisse_id: '',
    caisse_uuid: null,
    caissier_id: '',
    montant: '',
    description: '',
    date_operation: new Date().toISOString().slice(0, 16),
    document: '',
    motif: '',
    statut: 'valide',
});

// Notification
const notification = ref({ visible: false, message: '', type: 'success' });

// Méthodes
const afficherNotification = (message: string, type: 'success' | 'error' = 'success') => {
    notification.value = { visible: true, message, type };
    setTimeout(() => {
        notification.value.visible = false;
    }, 5000);
};

const formatMontant = (montant: number) => {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XOF',
        minimumFractionDigits: 0,
    })
        .format(montant)
        .replace('XOF', 'FCFA');
};

const sauvegarderAvance = async () => {
    enCoursEnregistrement.value = true;
    try {
        const response = await axiosInstance.post('/mouvements-caisse/avance', form);

        if (response.data.success) {
            afficherNotification('✅ Avance enregistrée avec succès!', 'success');
            reinitialiserFormulaire();
            chargerAvancesRecentes();
        }
    } catch (error: any) {
        console.error("Erreur lors de l'enregistrement:", error);
        const message = error.response?.data?.message || "Erreur lors de l'enregistrement de l'avance";
        afficherNotification(message, 'error');
    } finally {
        enCoursEnregistrement.value = false;
    }
};

const filtrerCaissesParAgence = () => {
    if (form.agence_id) {
        // Convertir les deux valeurs en nombres pour une comparaison fiable
        // En production, les types peuvent différer (string vs number)
        const agenceIdNumber = Number(form.agence_id);
        caisses.value = caissesToutes.value.filter((c: any) => {
            // Convertir aussi l'agence_id de la caisse en nombre pour la comparaison
            const caisseAgenceId = Number(c.agence_id);
            return caisseAgenceId === agenceIdNumber;
        });
        // Charger les documents disponibles pour cette agence
        chargerDocumentsDisponibles();
    } else {
        caisses.value = [];
        documentsDisponibles.value = {
            bons_commande: [],
            factures: [],
            proformas: [],
            bordereaux_livraison: [],
        };
    }
    // Réinitialiser la caisse sélectionnée si elle n'est plus dans la liste
    if (form.caisse_id && !caisses.value.find((c: any) => c.id === form.caisse_id)) {
        form.caisse_id = '';
    }
};

const chargerDocumentsDisponibles = async () => {
    try {
        const params = form.agence_id ? { agence_id: form.agence_id } : {};
        const response = await axiosInstance.get('/mouvements-caisse/documents-disponibles', { params });

        if (response.data.success) {
            documentsDisponibles.value = response.data.documents;
            // Initialiser les documents filtrés avec tous les documents
            filtrerDocuments();
        }
    } catch (error) {
        console.error('Erreur lors du chargement des documents:', error);
    }
};

const filtrerDocuments = () => {
    const recherche = rechercheDocument.value.toLowerCase().trim();

    // Afficher uniquement les factures (limité aux 20 premières si pas de recherche)
    if (!recherche) {
        documentsFiltres.value = documentsDisponibles.value.factures.slice(0, 20);
        return;
    }

    // Filtrer les factures par code, client, montant total ou reste à payer
    documentsFiltres.value = documentsDisponibles.value.factures.filter((doc: any) => {
        const codeMatch = doc.code.toLowerCase().includes(recherche);
        const clientMatch = doc.client.toLowerCase().includes(recherche);
        const montantMatch = doc.montant_format.toLowerCase().includes(recherche);
        const resteMatch = doc.reste_a_payer_format?.toLowerCase().includes(recherche) || false;
        return codeMatch || clientMatch || montantMatch || resteMatch;
    });
};

const selectionnerDocument = (doc: any) => {
    form.document = doc.code;
    rechercheDocument.value = `${doc.code} - ${doc.client}`;
    showSuggestionsDocument.value = false;
};

const masquerSuggestionsAvecDelai = () => {
    // Délai pour permettre le clic sur une suggestion
    setTimeout(() => {
        showSuggestionsDocument.value = false;
    }, 200);
};

const reinitialiserFormulaire = () => {
    form.agence_id = '';
    form.caisse_id = '';
    form.caissier_id = '';
    form.montant = '';
    form.description = '';
    form.date_operation = new Date().toISOString().slice(0, 16);
    form.document = '';
    form.motif = '';
    form.statut = 'valide';
    rechercheDocument.value = '';
    documentsFiltres.value = [];
    caisses.value = [];
};

const chargerAvancesRecentes = async () => {
    try {
        const response = await axiosInstance.get('/mouvements-caisse', {
            params: { type_mouvement: 'avance', limit: 5 },
        });
        avancesRecentes.value = response.data.slice(0, 5);
    } catch (error) {
        console.error('Erreur lors du chargement des avances récentes:', error);
    }
};

// Chargement initial
onMounted(async () => {
    try {
        const [agencesRes, caissesRes, caissiersRes] = await Promise.all([
            axiosInstance.get('/api/agences', { params: { all: true } }),
            axiosInstance.get('/caisses'),
            axiosInstance.get('/caissiers'),
        ]);

        agences.value = agencesRes.data;
        caissesToutes.value = caissesRes.data;
        caissiers.value = caissiersRes.data;

        // Charger les données initiales
        chargerAvancesRecentes();
        chargerDocumentsDisponibles();
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
        afficherNotification('Erreur lors du chargement des données', 'error');
    }
});
</script>

<style scoped>
.slide-fade-enter-active {
    transition: all 0.3s ease-out;
}

.slide-fade-leave-active {
    transition: all 0.2s cubic-bezier(1, 0.5, 0.8, 1);
}

.slide-fade-enter-from,
.slide-fade-leave-to {
    transform: translateX(20px);
    opacity: 0;
}
</style>
