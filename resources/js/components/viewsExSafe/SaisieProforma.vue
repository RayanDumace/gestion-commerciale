<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <!-- En-tête -->
        <div class="mb-6 flex flex-col items-start justify-between sm:flex-row sm:items-center">
            <div>
                <h1 class="mb-2 text-3xl font-bold text-purple-800">📋 Saisie de Proforma</h1>
                <p class="text-gray-600">Créez des proformas en attente de validation pour déduire le stock et comptabiliser</p>
            </div>
            <div class="mt-4 flex flex-wrap gap-2 sm:mt-0">
                <button
                    @click="nouveauProforma"
                    :disabled="proformaEnCours"
                    class="rounded-lg bg-purple-600 px-4 py-2 text-white shadow transition hover:bg-purple-700 disabled:bg-gray-400"
                >
                    🚀 Nouveau Proforma
                </button>
                <button
                    @click="validerProforma"
                    :disabled="!proformaEnCours || !hasArticles"
                    class="rounded-lg bg-green-600 px-4 py-2 text-white shadow transition hover:bg-green-700 disabled:bg-gray-400"
                >
                    ✅ Valider le Proforma
                </button>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-purple-600">{{ form.articles.length }}</div>
                <div class="text-sm text-gray-600">Articles sélectionnés</div>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-green-600">{{ totalHTFormate }}</div>
                <div class="text-sm text-gray-600">Total HT</div>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-blue-600">{{ totalTVAFormate }}</div>
                <div class="text-sm text-gray-600">Total TVA</div>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <div class="text-2xl font-bold text-orange-600">{{ totalTTCFormate }}</div>
                <div class="text-sm text-gray-600">Total TTC</div>
            </div>
        </div>

        <!-- Informations du proforma -->
        <div v-if="proformaEnCours" class="mb-6 rounded-lg bg-white p-6 shadow">
            <h3 class="mb-4 text-lg font-semibold text-purple-800">📋 Informations du Proforma</h3>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Numéro Proforma</label>
                    <div class="font-mono text-lg font-bold text-purple-900">{{ numeroProforma }}</div>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Client</label>
                    <select v-model="form.client_id" class="w-full rounded-lg border px-3 py-2 shadow-sm focus:ring focus:ring-purple-200">
                        <option disabled value="">-- Choisissez un client --</option>
                        <option v-for="client in clients" :key="client.id" :value="client.id">
                            {{ client.nom }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Agence</label>
                    <select v-model="form.agence_id" class="w-full rounded-lg border px-3 py-2 shadow-sm focus:ring focus:ring-purple-200">
                        <option disabled value="">-- Choisissez une agence --</option>
                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                            {{ agence.libelle }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Mode de paiement</label>
                    <select v-model="form.mode_paiement" class="w-full rounded-lg border px-3 py-2 shadow-sm focus:ring focus:ring-purple-200">
                        <option disabled value="">-- Choisissez un mode --</option>
                        <option v-for="mode in modesPaiement" :key="mode.id" :value="mode.id">
                            {{ mode.libelle }}
                        </option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Sélection des articles -->
        <div v-if="proformaEnCours" class="mb-6 rounded-lg bg-white p-6 shadow">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-purple-800">📦 Sélection des Articles</h3>
                <button
                    @click="ajouterArticle"
                    class="flex items-center gap-2 rounded-lg bg-purple-600 px-4 py-2 text-white transition-colors hover:bg-purple-700"
                >
                    ➕ Ajouter un article
                </button>
            </div>

            <!-- Liste des articles -->
            <div v-for="(article, index) in form.articles" :key="index" class="mb-4 space-y-4 rounded-lg border border-gray-200 p-4">
                <div class="flex items-center justify-between">
                    <h4 class="font-medium text-gray-800">Article {{ index + 1 }}</h4>
                    <button @click="supprimerArticle(index)" class="text-red-600 transition-colors hover:text-red-800">🗑️</button>
                </div>

                <div class="grid gap-4 md:grid-cols-6">
                    <!-- Recherche d'article -->
                    <div class="relative md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-gray-700"> Article <span class="text-red-500">*</span> </label>
                        <input
                            v-model="article.nom"
                            @input="chercherArticles(article.nom, article)"
                            @blur="masquerSuggestions(article)"
                            @focus="chercherArticles(article.nom, article)"
                            placeholder="Nom de l'article"
                            class="w-full rounded-lg border px-3 py-2 shadow-sm focus:ring focus:ring-purple-200"
                        />
                        <ul
                            v-if="article.suggestions?.length"
                            class="absolute z-10 mt-1 max-h-48 w-full overflow-auto rounded border border-gray-300 bg-white text-sm shadow-md"
                        >
                            <li
                                v-for="s in article.suggestions"
                                :key="s.id"
                                @click="choisirArticle(index, s)"
                                class="cursor-pointer px-3 py-1 hover:bg-purple-50"
                            >
                                <div class="flex items-center justify-between">
                                    <span>{{ s.nom }}</span>
                                    <span class="text-xs text-gray-500">Stock: {{ displayNumber(s.stock_actuel || 0) }}</span>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <!-- Quantité -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700"> Quantité <span class="text-red-500">*</span> </label>
                        <input
                            v-model.number="article.quantite"
                            type="number"
                            min="1"
                            :max="article.stock_actuel || 1"
                            :class="[
                                'w-full rounded-lg border px-3 py-2 shadow-sm focus:ring focus:ring-purple-200',
                                article.quantite > (article.stock_actuel || 0) ? 'border-red-500 bg-red-50' : '',
                            ]"
                            @input="
                                verifierStock(article);
                                calculerMontants();
                            "
                        />
                        <div v-if="article.stock_actuel !== undefined" class="mt-1 text-xs">
                            <span :class="article.quantite > article.stock_actuel ? 'font-semibold text-red-600' : 'text-gray-600'">
                                Stock disponible : {{ displayNumber(article.stock_actuel) }}
                            </span>
                        </div>
                    </div>

                    <!-- Prix unitaire -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700"> Prix unitaire HT <span class="text-red-500">*</span> </label>
                        <input
                            :value="formaterPrix(article.prix_vente_ht || 0)"
                            @input="
                                article.prix_vente_ht = parseFloat($event.target.value.replace(/\./g, '')) || 0;
                                calculerMontants();
                            "
                            type="text"
                            class="w-full rounded-lg border px-3 py-2 text-right shadow-sm focus:ring focus:ring-purple-200"
                            placeholder="0"
                        />
                    </div>

                    <!-- TVA -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700"> TVA (%) <span class="text-red-500">*</span> </label>
                        <input
                            v-model.number="article.taux_tva"
                            type="number"
                            step="0.01"
                            min="0"
                            @input="calculerMontants"
                            class="w-full rounded-lg border px-3 py-2 shadow-sm focus:ring focus:ring-purple-200"
                        />
                    </div>

                    <!-- Montant TTC -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700"> Montant TTC </label>
                        <input
                            :value="formaterPrix(article.montantTTC || 0)"
                            readonly
                            class="w-full rounded border bg-gray-100 px-3 py-2 text-right text-gray-700 shadow-inner"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- Récapitulatif -->
        <div v-if="proformaEnCours" class="rounded-lg border border-gray-200 bg-gray-50 p-6">
            <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold text-gray-800">🧮 Récapitulatif</h3>

            <div class="grid gap-6 md:grid-cols-2">
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Total HT:</span>
                        <span class="font-mono font-bold text-gray-800">{{ totalHTFormate }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">TVA:</span>
                        <span class="font-mono font-bold text-gray-800">{{ totalTVAFormate }}</span>
                    </div>
                </div>

                <div class="space-y-3">
                    <div class="flex justify-between text-lg font-bold text-purple-800">
                        <span>Total TTC:</span>
                        <span class="font-mono">{{ totalTTCFormate }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Message si aucun proforma en cours -->
        <div v-if="!proformaEnCours" class="rounded-lg bg-white p-8 text-center shadow">
            <div class="mb-4 text-6xl">📋</div>
            <div class="mb-2 text-xl font-semibold text-gray-800">Aucun proforma en cours</div>
            <div class="mb-4 text-gray-600">Cliquez sur "Nouveau Proforma" pour commencer</div>
            <button @click="nouveauProforma" class="rounded-lg bg-purple-600 px-6 py-3 text-white transition-colors hover:bg-purple-700">
                🚀 Créer un nouveau proforma
            </button>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { displayNumber } from '@/lib/numberDisplay';
import { computed, onMounted, reactive, ref } from 'vue';

// État réactif
const proformaEnCours = ref(false);
const clients = ref([]);
const agences = ref([]);
const modesPaiement = ref([]);
const tousLesArticles = ref([]);

const numeroProforma = ref('');

// Formulaire
const form = reactive({
    client_id: '',
    client_uuid: null,
    agence_id: '',
    agence_uuid: null,
    mode_paiement: '',
    articles: [],
});

// Computed properties
const hasArticles = computed(() => {
    return form.articles.length > 0 && form.articles.every((article) => article.nom && article.quantite > 0);
});

const totalHT = computed(() => {
    return form.articles.reduce((total, article) => {
        return total + (article.quantite || 0) * (article.prix_vente_ht || 0);
    }, 0);
});

const totalTVA = computed(() => {
    return form.articles.reduce((total, article) => {
        const ht = (article.quantite || 0) * (article.prix_vente_ht || 0);
        return total + (ht * (article.taux_tva || 0)) / 100;
    }, 0);
});

const totalTTC = computed(() => {
    return totalHT.value + totalTVA.value;
});

const totalHTFormate = computed(() => formaterPrix(totalHT.value));
const totalTVAFormate = computed(() => formaterPrix(totalTVA.value));
const totalTTCFormate = computed(() => formaterPrix(totalTTC.value));

// Méthodes
const nouveauProforma = () => {
    proformaEnCours.value = true;
    numeroProforma.value =
        'PRO' +
        new Date()
            .toISOString()
            .replace(/[-:T.]/g, '')
            .slice(0, 14);

    // Réinitialiser le formulaire
    form.client_id = '';
    form.agence_id = '';
    form.mode_paiement = '';
    form.articles = [];
};

const ajouterArticle = () => {
    form.articles.push({
        nom: '',
        quantite: 1,
        prix_vente_ht: 0,
        taux_tva: 0,
        stock_actuel: undefined,
        montantTTC: 0,
        suggestions: [],
    });
};

const supprimerArticle = (index) => {
    form.articles.splice(index, 1);
    calculerMontants();
};

const chercherArticles = (query, article) => {
    if (!query) {
        article.suggestions = [];
        return;
    }

    article.suggestions = tousLesArticles.value.filter((art) => art.nom.toLowerCase().includes(query.toLowerCase()));
};

const masquerSuggestions = (article) => {
    setTimeout(() => {
        article.suggestions = [];
    }, 200);
};

const choisirArticle = (index, articleChoisi) => {
    const article = form.articles[index];
    article.nom = articleChoisi.nom;
    article.prix_vente_ht = articleChoisi.prix_vente_ht;
    article.taux_tva = articleChoisi.taux_tva;
    article.stock_actuel = articleChoisi.stock_actuel;
    article.suggestions = [];

    if (article.quantite > article.stock_actuel) {
        article.quantite = article.stock_actuel;
    }

    calculerMontants();
};

const verifierStock = (article) => {
    if (article.stock_actuel !== undefined && article.quantite > article.stock_actuel) {
        article.quantite = article.stock_actuel;
    }
};

const calculerMontants = () => {
    form.articles.forEach((article) => {
        const quantite = parseFloat(article.quantite) || 0;
        const prixHT = parseFloat(article.prix_vente_ht) || 0;
        const tvaPourcent = parseFloat(article.taux_tva) || 0;

        const montantHT = quantite * prixHT;
        const montantTVA = montantHT * (tvaPourcent / 100);
        article.montantTTC = montantHT + montantTVA;
    });
};

const validerProforma = () => {
    // Validation des champs obligatoires
    if (!form.client_id) {
        alert('Veuillez sélectionner un client');
        return;
    }

    if (!form.agence_id) {
        alert('Veuillez sélectionner une agence');
        return;
    }

    if (!form.mode_paiement) {
        alert('Veuillez sélectionner un mode de paiement');
        return;
    }

    if (form.articles.length === 0) {
        alert('Veuillez ajouter au moins un article');
        return;
    }

    // Validation des articles
    for (let i = 0; i < form.articles.length; i++) {
        const article = form.articles[i];
        if (!article.nom) {
            alert(`Veuillez sélectionner un article pour l'article ${i + 1}`);
            return;
        }
        if (!article.quantite || article.quantite <= 0) {
            alert(`Veuillez saisir une quantité valide pour l'article ${i + 1}`);
            return;
        }
        if (!article.prix_vente_ht || article.prix_vente_ht <= 0) {
            alert(`Veuillez saisir un prix valide pour l'article ${i + 1}`);
            return;
        }
        if (!article.taux_tva || article.taux_tva < 0) {
            alert(`Veuillez saisir un taux de TVA valide pour l'article ${i + 1}`);
            return;
        }
    }

    // Créer le proforma
    confirmerValidation();
};

const confirmerValidation = async () => {
    try {
        // Nettoyer et préparer les données avant envoi
        const payload = {
            ...form,
            client_type: 'client',
            acompte: 0,
            detailParLigne: false,
            remise_global: 0,
            escompte_global: 0,
            tva_global: 0,
        };

        const response = await axiosInstance.post('/proforma', payload);

        // Utiliser le système de toast pour le succès
        if (window.$toast) {
            window.$toast.success(`Proforma créé avec succès ! Numéro : ${response.data.code_facture}`);
        } else {
            alert(
                `✅ Proforma créé avec succès !\nNuméro : ${response.data.code_facture}\n\nLe proforma est maintenant en attente de validation pour déduire le stock et comptabiliser.`,
            );
        }

        // Réinitialiser
        proformaEnCours.value = false;
        form.client_id = '';
        form.agence_id = '';
        form.mode_paiement = '';
        form.articles = [];
    } catch (error) {
        console.error("Erreur d'enregistrement :", error);
        // Utiliser le système de toast pour l'erreur
        if (window.$toast) {
            window.$toast.error('Erreur lors de la création du proforma');
        } else {
            alert('Erreur lors de la création du proforma');
        }
    }
};

const formaterPrix = (prix) => {
    return new Intl.NumberFormat('fr-FR').format(prix);
};

// Chargement initial
onMounted(async () => {
    try {
        const [clientsRes, agencesRes, modesPaiementRes, articlesRes] = await Promise.all([
            axiosInstance.get('/clients'),
            axiosInstance.get('/agences?all=true&tous_types=1'),
            axiosInstance.get('/mode-paiements'),
            axiosInstance.get('/vente-articles'),
        ]);

        clients.value = clientsRes.data;
        agences.value = agencesRes.data;
        modesPaiement.value = modesPaiementRes.data;
        tousLesArticles.value = articlesRes.data;
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error);
    }
});
</script>
