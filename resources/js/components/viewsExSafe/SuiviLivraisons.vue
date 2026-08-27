<template>
    <div class="max-w-7xl mx-auto p-6 bg-gray-50 min-h-screen">
        <h1 class="text-3xl font-bold text-blue-700 mb-6">🚚 Suivi des Livraisons</h1>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                <div class="text-2xl font-bold text-blue-600">{{ stats.total_livraisons }}</div>
                <div class="text-sm text-blue-700">Total livraisons</div>
            </div>
            <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                <div class="text-2xl font-bold text-green-600">{{ stats.livraisons_terminees }}</div>
                <div class="text-sm text-green-700">Livraisons terminées</div>
            </div>
            <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                <div class="text-2xl font-bold text-yellow-600">{{ stats.livraisons_en_cours }}</div>
                <div class="text-sm text-yellow-700">En cours</div>
            </div>
            <div class="bg-red-50 p-4 rounded-lg border border-red-200">
                <div class="text-2xl font-bold text-red-600">{{ stats.livraisons_retardees }}</div>
                <div class="text-sm text-red-700">En retard</div>
            </div>
        </div>

        <!-- Interface principale -->
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-lg font-semibold text-blue-700">🚚 Gestion des Livraisons</h3>
                <button @click="ouvrirModalLivraison()"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded transition">
                    ➕ Nouvelle livraison
                </button>
            </div>

            <!-- Formulaire de création de livraison -->
            <form @submit.prevent="creerLivraison" class="space-y-6">
                <!-- Informations de base -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📅 Date livraison</label>
                        <input type="date" v-model="formLivraison.date_livraison" class="input" required />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">👤 Client</label>
                        <select v-model="formLivraison.client_id" @change="chargerFacturesClient" class="input"
                            required>
                            <option value="">Sélectionner un client</option>
                            <option v-for="client in clients" :key="client.id" :value="client.id">
                                {{ client.nom }} - {{ client.code }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📄 Facture associée</label>
                        <select v-model="formLivraison.facture_id" class="input" required>
                            <option value="">Sélectionner une facture</option>
                            <option v-for="facture in facturesClient" :key="facture.id" :value="facture.id">
                                {{ facture.code_facture }} - {{ facture.montant_ttc }} FCFA
                            </option>
                        </select>
                    </div>
                </div>

                <!-- Informations de livraison -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">🚚 Type de livraison</label>
                        <select v-model="formLivraison.type_livraison" class="input" required>
                            <option value="">Sélectionner un type</option>
                            <option value="complete">Livraison complète</option>
                            <option value="partielle">Livraison partielle</option>
                            <option value="urgente">Livraison urgente</option>
                            <option value="programmee">Livraison programmée</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📍 Adresse de livraison</label>
                        <input type="text" v-model="formLivraison.adresse_livraison" class="input"
                            placeholder="Adresse complète..." required />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📞 Contact livraison</label>
                        <input type="text" v-model="formLivraison.contact_livraison" class="input"
                            placeholder="Nom et téléphone..." required />
                    </div>
                </div>

                <!-- Articles à livrer -->
                <div class="border border-gray-200 rounded-lg p-4">
                    <h4 class="font-semibold text-gray-800 mb-4">📦 Articles à livrer</h4>

                    <!-- Ajout d'article -->
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-4">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Article</label>
                            <select v-model="nouvelArticle.article_id" class="input">
                                <option value="">Sélectionner un article</option>
                                <option v-for="article in articles" :key="article.id" :value="article.id">
                                    {{ article.designation }} - Stock: {{ article.stock }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Quantité à livrer</label>
                            <input type="number" v-model="nouvelArticle.quantite" class="input" min="1" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Conditionnement</label>
                            <input type="text" v-model="nouvelArticle.conditionnement" class="input"
                                placeholder="Cartons, palettes..." />
                        </div>
                        <div class="flex items-end">
                            <button type="button" @click="ajouterArticle"
                                class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded transition">
                                ➕ Ajouter
                            </button>
                        </div>
                    </div>

                    <!-- Liste des articles -->
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Article</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Quantité</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Conditionnement</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Statut</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="(article, index) in formLivraison.articles" :key="index"
                                    class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">{{ article.designation }}</div>
                                        <div class="text-sm text-gray-500">{{ article.code_article }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ article.quantite }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{
                                        article.conditionnement }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span
                                            class="px-2 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-800">
                                            En préparation
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <button type="button" @click="supprimerArticle(index)"
                                            class="text-red-600 hover:text-red-900">🗑️</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Informations logistiques -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">🚛 Transporteur</label>
                        <select v-model="formLivraison.transporteur_id" class="input">
                            <option value="">Sélectionner un transporteur</option>
                            <option v-for="transporteur in transporteurs" :key="transporteur.id"
                                :value="transporteur.id">
                                {{ transporteur.nom }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📅 Date prévue</label>
                        <input type="date" v-model="formLivraison.date_prevue" class="input" required />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">⏰ Heure prévue</label>
                        <input type="time" v-model="formLivraison.heure_prevue" class="input" />
                    </div>
                </div>

                <!-- Observations -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">📝 Observations</label>
                    <textarea v-model="formLivraison.observations" class="input" rows="3"
                        placeholder="Instructions spéciales, accès, horaires..."></textarea>
                </div>

                <!-- Boutons d'action -->
                <div class="flex justify-end space-x-3">
                    <button type="button" @click="annulerLivraison"
                        class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded transition">
                        ❌ Annuler
                    </button>
                    <button type="button" @click="previsualiserLivraison"
                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded transition">
                        👁️ Prévisualiser
                    </button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded transition">
                        💾 Créer la livraison
                    </button>
                </div>
            </form>
        </div>

        <!-- Liste des livraisons -->
        <div class="mt-6 bg-white p-6 rounded-lg shadow">
            <h3 class="text-lg font-semibold mb-4 text-blue-700">📋 Livraisons récentes</h3>

            <!-- Filtres -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">🔍 Recherche</label>
                    <input type="text" v-model="filtres.recherche" @input="rechercheDynamique" class="input"
                        placeholder="Code livraison, client..." />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">📊 Statut</label>
                    <select v-model="filtres.statut" @change="rechercheDynamique" class="input">
                        <option value="">Tous les statuts</option>
                        <option value="en_preparation">En préparation</option>
                        <option value="en_cours">En cours</option>
                        <option value="terminee">Terminée</option>
                        <option value="annulee">Annulée</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">📅 Date début</label>
                    <input type="date" v-model="filtres.date_debut" @change="rechercheDynamique" class="input" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">📅 Date fin</label>
                    <input type="date" v-model="filtres.date_fin" @change="rechercheDynamique" class="input" />
                </div>
            </div>

            <!-- Tableau des livraisons -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Code livraison</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Client</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Date prévue</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr v-for="livraison in livraisons" :key="livraison.id" class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ livraison.code_livraison }}</div>
                                <div class="text-sm text-gray-500">{{ livraison.facture_associee }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ livraison.client }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ livraison.date_prevue }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getTypeClass(livraison.type)"
                                    class="px-2 py-1 text-xs font-medium rounded-full">
                                    {{ livraison.type }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="getStatutClass(livraison.statut)"
                                    class="px-2 py-1 text-xs font-medium rounded-full">
                                    {{ livraison.statut }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button @click="voirDetails(livraison)"
                                    class="text-green-600 hover:text-green-900 mr-3">👁️</button>
                                <button @click="imprimerLivraison(livraison)"
                                    class="text-blue-600 hover:text-blue-900 mr-3">🖨️</button>
                                <button @click="commencerLivraison(livraison)"
                                    v-if="livraison.statut === 'en_preparation'"
                                    class="text-orange-600 hover:text-orange-900">🚚</button>
                                <button @click="terminerLivraison(livraison)" v-if="livraison.statut === 'en_cours'"
                                    class="text-green-600 hover:text-green-900">✅</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import axiosInstance from '@/lib/axios'

// État réactif
const clients = ref([])
const facturesClient = ref([])
const articles = ref([])
const transporteurs = ref([])
const livraisons = ref([])

// Filtres
const filtres = reactive({
    recherche: '',
    statut: '',
    date_debut: '',
    date_fin: ''
})

// Statistiques
const stats = reactive({
    total_livraisons: 0,
    livraisons_terminees: 0,
    livraisons_en_cours: 0,
    livraisons_retardees: 0
})

// Formulaire
const formLivraison = reactive({
    date_livraison: '',
    client_id: '',
    facture_id: '',
    type_livraison: '',
    adresse_livraison: '',
    contact_livraison: '',
    articles: [],
    transporteur_id: '',
    date_prevue: '',
    heure_prevue: '',
    observations: ''
})

// Nouvel article
const nouvelArticle = reactive({
    article_id: '',
    quantite: 1,
    conditionnement: ''
})

// Méthodes
const getTypeClass = (type: string) => {
    switch (type) {
        case 'complete':
            return 'bg-green-100 text-green-800'
        case 'partielle':
            return 'bg-blue-100 text-blue-800'
        case 'urgente':
            return 'bg-red-100 text-red-800'
        case 'programmee':
            return 'bg-purple-100 text-purple-800'
        default:
            return 'bg-gray-100 text-gray-800'
    }
}

const getStatutClass = (statut: string) => {
    switch (statut) {
        case 'terminee':
            return 'bg-green-100 text-green-800'
        case 'en_cours':
            return 'bg-blue-100 text-blue-800'
        case 'en_preparation':
            return 'bg-yellow-100 text-yellow-800'
        case 'annulee':
            return 'bg-red-100 text-red-800'
        default:
            return 'bg-gray-100 text-gray-800'
    }
}

const ouvrirModalLivraison = () => {
    // Réinitialiser le formulaire
    Object.assign(formLivraison, {
        date_livraison: new Date().toISOString().split('T')[0],
        client_id: '',
        facture_id: '',
        type_livraison: '',
        adresse_livraison: '',
        contact_livraison: '',
        articles: [],
        transporteur_id: '',
        date_prevue: '',
        heure_prevue: '',
        observations: ''
    })

    Object.assign(nouvelArticle, {
        article_id: '',
        quantite: 1,
        conditionnement: ''
    })
}

const chargerFacturesClient = async () => {
    if (!formLivraison.client_id) {
        facturesClient.value = []
        return
    }

    try {
        const response = await axiosInstance.get(`/clients/${formLivraison.client_id}/factures`)
        facturesClient.value = response.data
    } catch (error) {
        console.error('Erreur lors du chargement des factures:', error)
    }
}

const ajouterArticle = () => {
    if (!nouvelArticle.article_id || nouvelArticle.quantite <= 0) {
        alert('Veuillez sélectionner un article et une quantité valide')
        return
    }

    const article = articles.value.find(a => a.id == nouvelArticle.article_id)
    if (!article) return

    const articleLigne = {
        article_id: nouvelArticle.article_id,
        designation: article.designation,
        code_article: article.code_article,
        quantite: nouvelArticle.quantite,
        conditionnement: nouvelArticle.conditionnement
    }

    formLivraison.articles.push(articleLigne)

    // Réinitialiser le nouvel article
    Object.assign(nouvelArticle, {
        article_id: '',
        quantite: 1,
        conditionnement: ''
    })
}

const supprimerArticle = (index: number) => {
    formLivraison.articles.splice(index, 1)
}

const creerLivraison = async () => {
    try {
        const response = await axiosInstance.post('/livraisons', formLivraison)
        alert('Livraison créée avec succès!')
        await chargerDonnees()
        ouvrirModalLivraison()
    } catch (error) {
        console.error('Erreur lors de la création:', error)
        alert('Erreur lors de la création de la livraison')
    }
}

const annulerLivraison = () => {
    ouvrirModalLivraison()
}

const previsualiserLivraison = () => {
    console.log('Prévisualisation de la livraison:', formLivraison)
    alert('Prévisualisation en cours...')
}

const voirDetails = (livraison: any) => {
    console.log('Voir détails:', livraison)
}

const imprimerLivraison = (livraison: any) => {
    console.log('Imprimer livraison:', livraison)
    alert('Impression en cours...')
}

const commencerLivraison = async (livraison: any) => {
    try {
        await axiosInstance.put(`/livraisons/${livraison.id}/commencer`)
        await chargerDonnees()
        alert('Livraison commencée!')
    } catch (error) {
        console.error('Erreur lors du démarrage:', error)
        alert('Erreur lors du démarrage')
    }
}

const terminerLivraison = async (livraison: any) => {
    try {
        await axiosInstance.put(`/livraisons/${livraison.id}/terminer`)
        await chargerDonnees()
        alert('Livraison terminée!')
    } catch (error) {
        console.error('Erreur lors de la finalisation:', error)
        alert('Erreur lors de la finalisation')
    }
}

// Timer pour la recherche dynamique
let searchTimer: NodeJS.Timeout | null = null

const rechercheDynamique = () => {
    // Annuler le timer précédent
    if (searchTimer) {
        clearTimeout(searchTimer)
    }

    // Créer un nouveau timer pour éviter trop de requêtes
    searchTimer = setTimeout(() => {
        chargerDonnees()
    }, 300) // Délai de 300ms
}

const chargerDonnees = async () => {
    try {
        // Paramètres de requête pour les filtres
        const params = {
            recherche: filtres.recherche,
            statut: filtres.statut,
            date_debut: filtres.date_debut,
            date_fin: filtres.date_fin
        }

        // Charger les clients
        const clientsRes = await axiosInstance.get('/clients')
        clients.value = clientsRes.data

        // Charger les articles
        const articlesRes = await axiosInstance.get('/articles')
        articles.value = articlesRes.data

        // Charger les transporteurs
        const transporteursRes = await axiosInstance.get('/transporteurs')
        transporteurs.value = transporteursRes.data

        // Charger les livraisons avec filtres
        const livraisonsRes = await axiosInstance.get('/livraisons', { params })
        livraisons.value = livraisonsRes.data

        // Charger les statistiques
        const statsRes = await axiosInstance.get('/livraisons/statistiques')
        Object.assign(stats, statsRes.data)

    } catch (error) {
        console.error('Erreur lors du chargement des données:', error)
    }
}

// Chargement initial
onMounted(async () => {
    await chargerDonnees()
})
</script>

<style module>
.input {
    @apply w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500;
}
</style>