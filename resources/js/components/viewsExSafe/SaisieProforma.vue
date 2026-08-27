<template>
    <div class="max-w-7xl mx-auto p-6 bg-gray-50 min-h-screen">
        <!-- En-tête -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
            <div>
                <h1 class="text-3xl font-bold text-purple-800 mb-2">
                    📋 Saisie de Proforma
                </h1>
                <p class="text-gray-600">Créez des proformas en attente de validation pour déduire le stock et
                    comptabiliser</p>
            </div>
            <div class="flex flex-wrap gap-2 mt-4 sm:mt-0">
                <button @click="nouveauProforma" :disabled="proformaEnCours"
                    class="bg-purple-600 hover:bg-purple-700 disabled:bg-gray-400 text-white px-4 py-2 rounded-lg shadow transition">
                    🚀 Nouveau Proforma
                </button>
                <button @click="validerProforma" :disabled="!proformaEnCours || !hasArticles"
                    class="bg-green-600 hover:bg-green-700 disabled:bg-gray-400 text-white px-4 py-2 rounded-lg shadow transition">
                    ✅ Valider le Proforma
                </button>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-2xl font-bold text-purple-600">{{ form.articles.length }}</div>
                <div class="text-sm text-gray-600">Articles sélectionnés</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-2xl font-bold text-green-600">{{ totalHTFormate }}</div>
                <div class="text-sm text-gray-600">Total HT</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-2xl font-bold text-blue-600">{{ totalTVAFormate }}</div>
                <div class="text-sm text-gray-600">Total TVA</div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="text-2xl font-bold text-orange-600">{{ totalTTCFormate }}</div>
                <div class="text-sm text-gray-600">Total TTC</div>
            </div>
        </div>

        <!-- Informations du proforma -->
        <div v-if="proformaEnCours" class="bg-white p-6 rounded-lg shadow mb-6">
            <h3 class="text-lg font-semibold text-purple-800 mb-4">📋 Informations du Proforma</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Numéro Proforma</label>
                    <div class="text-lg font-mono font-bold text-purple-900">{{ numeroProforma }}</div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Client</label>
                    <select v-model="form.client_id"
                        class="w-full border rounded-lg px-3 py-2 shadow-sm focus:ring focus:ring-purple-200">
                        <option disabled value="">-- Choisissez un client --</option>
                        <option v-for="client in clients" :key="client.id" :value="client.id">
                            {{ client.nom }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Agence</label>
                    <select v-model="form.agence_id"
                        class="w-full border rounded-lg px-3 py-2 shadow-sm focus:ring focus:ring-purple-200">
                        <option disabled value="">-- Choisissez une agence --</option>
                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                            {{ agence.libelle }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Mode de paiement</label>
                    <select v-model="form.mode_paiement"
                        class="w-full border rounded-lg px-3 py-2 shadow-sm focus:ring focus:ring-purple-200">
                        <option disabled value="">-- Choisissez un mode --</option>
                        <option v-for="mode in modesPaiement" :key="mode.id" :value="mode.id">
                            {{ mode.libelle }}
                        </option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Sélection des articles -->
        <div v-if="proformaEnCours" class="bg-white p-6 rounded-lg shadow mb-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-purple-800">📦 Sélection des Articles</h3>
                <button @click="ajouterArticle"
                    class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition-colors flex items-center gap-2">
                    ➕ Ajouter un article
                </button>
            </div>

            <!-- Liste des articles -->
            <div v-for="(article, index) in form.articles" :key="index"
                class="border border-gray-200 rounded-lg p-4 space-y-4 mb-4">
                <div class="flex items-center justify-between">
                    <h4 class="font-medium text-gray-800">Article {{ index + 1 }}</h4>
                    <button @click="supprimerArticle(index)" class="text-red-600 hover:text-red-800 transition-colors">
                        🗑️
                    </button>
                </div>

                <div class="grid md:grid-cols-6 gap-4">
                    <!-- Recherche d'article -->
                    <div class="md:col-span-2 relative">
                        <label class="block mb-1 text-sm font-medium text-gray-700">
                            Article <span class="text-red-500">*</span>
                        </label>
                        <input v-model="article.nom" @input="chercherArticles(article.nom, article)"
                            @blur="masquerSuggestions(article)" @focus="chercherArticles(article.nom, article)"
                            placeholder="Nom de l'article"
                            class="w-full border rounded-lg px-3 py-2 shadow-sm focus:ring focus:ring-purple-200" />
                        <ul v-if="article.suggestions?.length"
                            class="absolute z-10 bg-white border border-gray-300 shadow-md rounded mt-1 w-full max-h-48 overflow-auto text-sm">
                            <li v-for="s in article.suggestions" :key="s.id" @click="choisirArticle(index, s)"
                                class="px-3 py-1 hover:bg-purple-50 cursor-pointer">
                                <div class="flex justify-between items-center">
                                    <span>{{ s.nom }}</span>
                                    <span class="text-xs text-gray-500">Stock: {{ s.stock_actuel || 0 }}</span>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <!-- Quantité -->
                    <div>
                        <label class="block mb-1 text-sm font-medium text-gray-700">
                            Quantité <span class="text-red-500">*</span>
                        </label>
                        <input v-model.number="article.quantite" type="number" min="1" :max="article.stock_actuel || 1"
                            :class="[
                                'w-full border rounded-lg px-3 py-2 shadow-sm focus:ring focus:ring-purple-200',
                                article.quantite > (article.stock_actuel || 0) ? 'border-red-500 bg-red-50' : ''
                            ]" @input="verifierStock(article); calculerMontants()" />
                        <div v-if="article.stock_actuel !== undefined" class="text-xs mt-1">
                            <span
                                :class="article.quantite > article.stock_actuel ? 'text-red-600 font-semibold' : 'text-gray-600'">
                                Stock disponible : {{ article.stock_actuel }}
                            </span>
                        </div>
                    </div>

                    <!-- Prix unitaire -->
                    <div>
                        <label class="block mb-1 text-sm font-medium text-gray-700">
                            Prix unitaire HT <span class="text-red-500">*</span>
                        </label>
                        <input :value="formaterPrix(article.prix_vente_ht || 0)"
                            @input="article.prix_vente_ht = parseFloat($event.target.value.replace(/\./g, '')) || 0; calculerMontants()"
                            type="text"
                            class="w-full border rounded-lg px-3 py-2 shadow-sm focus:ring focus:ring-purple-200 text-right"
                            placeholder="0" />
                    </div>

                    <!-- TVA -->
                    <div>
                        <label class="block mb-1 text-sm font-medium text-gray-700">
                            TVA (%) <span class="text-red-500">*</span>
                        </label>
                        <input v-model.number="article.taux_tva" type="number" step="0.01" min="0"
                            @input="calculerMontants"
                            class="w-full border rounded-lg px-3 py-2 shadow-sm focus:ring focus:ring-purple-200">
                    </div>

                    <!-- Montant TTC -->
                    <div>
                        <label class="block mb-1 text-sm font-medium text-gray-700">
                            Montant TTC
                        </label>
                        <input :value="formaterPrix(article.montantTTC || 0)" readonly
                            class="w-full bg-gray-100 text-gray-700 px-3 py-2 border rounded shadow-inner text-right" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Récapitulatif -->
        <div v-if="proformaEnCours" class="bg-gray-50 border border-gray-200 rounded-lg p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                🧮 Récapitulatif
            </h3>

            <div class="grid md:grid-cols-2 gap-6">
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
        <div v-if="!proformaEnCours" class="bg-white p-8 rounded-lg shadow text-center">
            <div class="text-6xl mb-4">📋</div>
            <div class="text-xl font-semibold text-gray-800 mb-2">Aucun proforma en cours</div>
            <div class="text-gray-600 mb-4">Cliquez sur "Nouveau Proforma" pour commencer</div>
            <button @click="nouveauProforma"
                class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 transition-colors">
                🚀 Créer un nouveau proforma
            </button>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import axiosInstance from '@/lib/axios'

// État réactif
const proformaEnCours = ref(false)
const clients = ref([])
const agences = ref([])
const modesPaiement = ref([])
const tousLesArticles = ref([])

const numeroProforma = ref('')

// Formulaire
const form = reactive({
    client_id: '',
    agence_id: '',
    mode_paiement: '',
    articles: [],
})

// Computed properties
const hasArticles = computed(() => {
    return form.articles.length > 0 && form.articles.every(article => article.nom && article.quantite > 0)
})

const totalHT = computed(() => {
    return form.articles.reduce((total, article) => {
        return total + ((article.quantite || 0) * (article.prix_vente_ht || 0))
    }, 0)
})

const totalTVA = computed(() => {
    return form.articles.reduce((total, article) => {
        const ht = (article.quantite || 0) * (article.prix_vente_ht || 0)
        return total + ht * (article.taux_tva || 0) / 100
    }, 0)
})

const totalTTC = computed(() => {
    return totalHT.value + totalTVA.value
})

const totalHTFormate = computed(() => formaterPrix(totalHT.value))
const totalTVAFormate = computed(() => formaterPrix(totalTVA.value))
const totalTTCFormate = computed(() => formaterPrix(totalTTC.value))

// Méthodes
const nouveauProforma = () => {
    proformaEnCours.value = true
    numeroProforma.value = 'PRO' + new Date().toISOString().replace(/[-:T.]/g, '').slice(0, 14)

    // Réinitialiser le formulaire
    form.client_id = ''
    form.agence_id = ''
    form.mode_paiement = ''
    form.articles = []
}

const ajouterArticle = () => {
    form.articles.push({
        nom: '',
        quantite: 1,
        prix_vente_ht: 0,
        taux_tva: 0,
        stock_actuel: undefined,
        montantTTC: 0,
        suggestions: []
    })
}

const supprimerArticle = (index) => {
    form.articles.splice(index, 1)
    calculerMontants()
}

const chercherArticles = (query, article) => {
    if (!query) {
        article.suggestions = []
        return
    }

    const articlesDejaSelectionnes = form.articles
        .filter((art, idx) => idx !== form.articles.indeXAF(article) && art.nom)
        .map(art => art.nom)

    article.suggestions = tousLesArticles.value.filter(art =>
        art.nom.toLowerCase().includes(query.toLowerCase()) &&
        !articlesDejaSelectionnes.includes(art.nom)
    )
}

const masquerSuggestions = (article) => {
    setTimeout(() => {
        article.suggestions = []
    }, 200)
}

const choisirArticle = (index, articleChoisi) => {
    const article = form.articles[index]
    article.nom = articleChoisi.nom
    article.prix_vente_ht = articleChoisi.prix_vente_ht
    article.taux_tva = articleChoisi.taux_tva
    article.stock_actuel = articleChoisi.stock_actuel
    article.suggestions = []

    if (article.quantite > article.stock_actuel) {
        article.quantite = article.stock_actuel
    }

    calculerMontants()
}

const verifierStock = (article) => {
    if (article.stock_actuel !== undefined && article.quantite > article.stock_actuel) {
        article.quantite = article.stock_actuel
    }
}

const calculerMontants = () => {
    form.articles.forEach(article => {
        const quantite = parseFloat(article.quantite) || 0
        const prixHT = parseFloat(article.prix_vente_ht) || 0
        const tvaPourcent = parseFloat(article.taux_tva) || 0

        const montantHT = quantite * prixHT
        const montantTVA = montantHT * (tvaPourcent / 100)
        article.montantTTC = montantHT + montantTVA
    })
}

const validerProforma = () => {
    // Validation des champs obligatoires
    if (!form.client_id) {
        alert('Veuillez sélectionner un client')
        return
    }

    if (!form.agence_id) {
        alert('Veuillez sélectionner une agence')
        return
    }

    if (!form.mode_paiement) {
        alert('Veuillez sélectionner un mode de paiement')
        return
    }

    if (form.articles.length === 0) {
        alert('Veuillez ajouter au moins un article')
        return
    }

    // Validation des articles
    for (let i = 0; i < form.articles.length; i++) {
        const article = form.articles[i]
        if (!article.nom) {
            alert(`Veuillez sélectionner un article pour l'article ${i + 1}`)
            return
        }
        if (!article.quantite || article.quantite <= 0) {
            alert(`Veuillez saisir une quantité valide pour l'article ${i + 1}`)
            return
        }
        if (!article.prix_vente_ht || article.prix_vente_ht <= 0) {
            alert(`Veuillez saisir un prix valide pour l'article ${i + 1}`)
            return
        }
        if (!article.taux_tva || article.taux_tva < 0) {
            alert(`Veuillez saisir un taux de TVA valide pour l'article ${i + 1}`)
            return
        }
    }

    // Créer le proforma
    confirmerValidation()
}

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
            tva_global: 0
        }

        const response = await axiosInstance.post('/proforma', payload)

        // Utiliser le système de toast pour le succès
        if (window.$toast) {
            window.$toast.success(`Proforma créé avec succès ! Numéro : ${response.data.code_facture}`)
        } else {
            alert(`✅ Proforma créé avec succès !\nNuméro : ${response.data.code_facture}\n\nLe proforma est maintenant en attente de validation pour déduire le stock et comptabiliser.`)
        }

        // Réinitialiser
        proformaEnCours.value = false
        form.client_id = ''
        form.agence_id = ''
        form.mode_paiement = ''
        form.articles = []

    } catch (error) {
        console.error("Erreur d'enregistrement :", error)
        // Utiliser le système de toast pour l'erreur
        if (window.$toast) {
            window.$toast.error('Erreur lors de la création du proforma')
        } else {
            alert('Erreur lors de la création du proforma')
        }
    }
}

const formaterPrix = (prix) => {
    return new Intl.NumberFormat('fr-FR').format(prix)
}

// Chargement initial
onMounted(async () => {
    try {
        const [clientsRes, agencesRes, modesPaiementRes, articlesRes] = await Promise.all([
            axiosInstance.get('/clients'),
            axiosInstance.get('/agences?all=true&tous_types=1'),
            axiosInstance.get('/mode-paiements'),
            axiosInstance.get('/vente-articles')
        ])

        clients.value = clientsRes.data
        agences.value = agencesRes.data
        modesPaiement.value = modesPaiementRes.data
        tousLesArticles.value = articlesRes.data
    } catch (error) {
        console.error('Erreur lors du chargement des données:', error)
    }
})
</script>
