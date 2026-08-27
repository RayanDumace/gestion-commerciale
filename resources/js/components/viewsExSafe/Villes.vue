<template>
    <div class="space-y-6">
        <!-- Toast de notification -->
        <Transition name="toast">
            <div v-if="toast.show" :class="[
                'fixed top-4 right-4 z-50 p-4 rounded-lg shadow-xl max-w-md transition-all duration-300 transform',
                toast.type === 'success' ? 'bg-gradient-to-r from-green-500 to-green-600 text-white border-l-4 border-green-400' :
                    toast.type === 'error' ? 'bg-gradient-to-r from-red-500 to-red-600 text-white border-l-4 border-red-400' :
                        'bg-gradient-to-r from-blue-500 to-blue-600 text-white border-l-4 border-blue-400'
            ]" @click="hideToast">
                <div class="flex items-center justify-between">
                    <div class="flex items-center flex-1">
                        <span class="mr-3 text-xl">
                            {{ toast.type === 'success' ? '✅' : toast.type === 'error' ? '❌' : 'ℹ️' }}
                        </span>
                        <span class="font-medium text-sm whitespace-pre-line">{{ toast.message }}</span>
                    </div>
                    <button @click.stop="hideToast"
                        class="ml-4 text-white hover:text-gray-200 transition-colors duration-200">
                        <span class="text-lg font-bold">×</span>
                    </button>
                </div>
                <!-- Barre de progression -->
                <div class="mt-2 h-1 bg-white bg-opacity-30 rounded-full overflow-hidden">
                    <div class="h-full bg-white transition-all duration-3000 ease-linear"
                        :style="{ width: toast.progress + '%' }"></div>
                </div>
            </div>
        </Transition>

        <!-- En-tête avec statistiques -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Gestion des Villes ERP</h1>
                    <p class="text-gray-600 mt-2">Gestion complète des villes, localités et zones de livraison</p>
                </div>
                <div class="flex space-x-3">
                    <button @click="initForm(); showAdd = true"
                        class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg shadow-lg transition flex items-center">
                        <span class="mr-2">➕</span> Nouvelle Ville
                    </button>
                    <div class="relative">
                        <button @click="showExportMenu = !showExportMenu"
                            class="bg-orange-500 hover:bg-orange-600 text-white px-6 py-3 rounded-lg shadow-lg transition flex items-center">
                            <span class="mr-2">📄</span> Exporter
                        </button>
                        <div v-if="showExportMenu"
                            class="absolute right-0 mt-2 bg-white border shadow-lg rounded-lg z-50 min-w-48">
                            <div class="p-2 border-b">
                                <h4 class="font-semibold text-gray-700">Format d'export</h4>
                            </div>
                            <ul>
                                <li @click="exportData('pdf')"
                                    class="px-4 py-3 hover:bg-orange-50 cursor-pointer flex items-center">
                                    <span class="mr-2">📋</span> PDF Complet
                                </li>
                                <li @click="exportData('csv')"
                                    class="px-4 py-3 hover:bg-orange-50 cursor-pointer flex items-center">
                                    <span class="mr-2">📊</span> CSV Données
                                </li>
                                <li @click="exportData('txt')"
                                    class="px-4 py-3 hover:bg-orange-50 cursor-pointer flex items-center">
                                    <span class="mr-2">📝</span> TXT Simple
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistiques globales -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                    <div class="flex items-center">
                        <div class="p-2 bg-blue-500 rounded-lg">
                            <span class="text-white text-xl">🏙️</span>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-blue-600">Total Villes</p>
                            <p class="text-2xl font-bold text-blue-900">{{ statistiques.total_villes || 0 }}</p>
                        </div>
                    </div>
                </div>
                <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                    <div class="flex items-center">
                        <div class="p-2 bg-green-500 rounded-lg">
                            <span class="text-white text-xl">✅</span>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-green-600">Villes Actives</p>
                            <p class="text-2xl font-bold text-green-900">{{ statistiques.villes_actives || 0 }}</p>
                        </div>
                    </div>
                </div>
                <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
                    <div class="flex items-center">
                        <div class="p-2 bg-purple-500 rounded-lg">
                            <span class="text-white text-xl">🚚</span>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-purple-600">Zone Livraison</p>
                            <p class="text-2xl font-bold text-purple-900">{{ statistiques.villes_zone_livraison || 0 }}</p>
                        </div>
                    </div>
                </div>
                <div class="bg-orange-50 p-4 rounded-lg border border-orange-200">
                    <div class="flex items-center">
                        <div class="p-2 bg-orange-500 rounded-lg">
                            <span class="text-white text-xl">❌</span>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-orange-600">Villes Inactives</p>
                            <p class="text-2xl font-bold text-orange-900">{{ statistiques.villes_inactives || 0 }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filtres et recherche -->
            <div class="bg-gray-50 p-4 rounded-lg">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Recherche</label>
                        <input v-model="filtres.recherche" @input="debounceSearch"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                            placeholder="Nom, code, pays..." />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Pays</label>
                        <select v-model="filtres.pays" @change="loadVilles"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Tous les pays</option>
                            <option v-for="pays in paysList" :key="pays" :value="pays === 'Non spécifié' ? '' : pays">
                                {{ pays }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Statut</label>
                        <select v-model="filtres.actif" @change="loadVilles"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Tous</option>
                            <option value="true">Actives</option>
                            <option value="false">Inactives</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tableau des villes -->
        <div class="bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Liste des Villes</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Ville
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Pays
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Code Postal
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Zone Livraison
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Statut
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr v-for="ville in villes" :key="ville.id" class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div class="h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center">
                                            <span class="text-blue-600 font-medium">{{ ville.nom.charAt(0) }}</span>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">{{ ville.nom }}</div>
                                        <div class="text-sm text-gray-500">{{ ville.code }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ ville.pays }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ ville.code_postal || 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="[
                                    'inline-flex px-2 py-1 text-xs font-semibold rounded-full',
                                    ville.zone_livraison ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
                                ]">
                                    {{ ville.zone_livraison ? 'Oui' : 'Non' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="[
                                    'inline-flex px-2 py-1 text-xs font-semibold rounded-full',
                                    ville.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
                                ]">
                                    {{ ville.actif ? 'Actif' : 'Inactif' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex space-x-2">
                                    <button @click="editVille(ville)"
                                        class="text-blue-600 hover:text-blue-900 transition-colors">
                                        ✏️ Modifier
                                    </button>
                                    <button @click="viewVille(ville)"
                                        class="text-green-600 hover:text-green-900 transition-colors">
                                        👁️ Voir
                                    </button>
                                    <button @click="deleteVille(ville)"
                                        class="text-red-600 hover:text-red-900 transition-colors">
                                        🗑️ Supprimer
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="pagination" class="px-6 py-4 border-t border-gray-200">
                <div class="flex items-center justify-between">
                    <div class="text-sm text-gray-700">
                        Affichage de {{ pagination.from }} à {{ pagination.to }} sur {{ pagination.total }} résultats
                    </div>
                    <div class="flex space-x-2">
                        <button @click="loadVilles(pagination.current_page - 1)" :disabled="!pagination.prev_page_url"
                            class="px-3 py-1 border border-gray-300 rounded-md text-sm hover:bg-gray-50 disabled:opacity-50">
                            Précédent
                        </button>
                        <button @click="loadVilles(pagination.current_page + 1)" :disabled="!pagination.next_page_url"
                            class="px-3 py-1 border border-gray-300 rounded-md text-sm hover:bg-gray-50 disabled:opacity-50">
                            Suivant
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal d'ajout/modification -->
        <div v-if="showAdd || showEdit" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900">
                            {{ showAdd ? 'Nouvelle Ville' : 'Modifier la Ville' }}
                        </h3>
                        <button @click="closeModal" class="text-gray-400 hover:text-gray-600">
                            <span class="text-xl">×</span>
                        </button>
                    </div>

                    <form @submit.prevent="saveVille" class="space-y-6">
                        <!-- Informations de base -->
                        <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                            <h4 class="text-lg font-semibold text-blue-900 mb-4 flex items-center">
                                <span class="mr-2">🏙️</span>
                                Informations de base
                            </h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Nom de la ville <span class="text-red-500">*</span>
                                    </label>
                                    <input v-model="form.nom" required
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 shadow-sm"
                                        placeholder="Ex: Abidjan" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Code</label>
                                    <input v-model="form.code"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 shadow-sm"
                                        placeholder="Ex: ABJ" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Pays <span class="text-red-500">*</span></label>
                                    <div class="relative">
                                        <input v-model="form.pays" type="text" list="pays-list" required
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 shadow-sm"
                                            placeholder="Saisir le pays..." />
                                        <!-- <datalist id="pays-list">
                                            <option value="Côte d'Ivoire">Côte d'Ivoire</option>
                                            <option value="Cameroun">Cameroun</option>
                                            <option value="Sénégal">Sénégal</option>
                                            <option value="Mali">Mali</option>
                                            <option value="Burkina Faso">Burkina Faso</option>
                                            <option value="Niger">Niger</option>
                                            <option value="Tchad">Tchad</option>
                                            <option value="Guinée">Guinée</option>
                                            <option value="Bénin">Bénin</option>
                                            <option value="Togo">Togo</option>
                                            <option value="Ghana">Ghana</option>
                                            <option value="Nigeria">Nigeria</option>
                                        </datalist> -->
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Code postal</label>
                                    <input v-model="form.code_postal"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 shadow-sm"
                                        placeholder="Ex: 00225" />
                                </div>
                            </div>
                        </div>

                        <!-- Informations générales -->
                        <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                            <h4 class="text-lg font-semibold text-green-900 mb-4 flex items-center">
                                <span class="mr-2">🌍</span>
                                Informations générales
                            </h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Zone horaire</label>
                                    <input v-model="form.zone_horaire"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all duration-200 shadow-sm"
                                        placeholder="Ex: GMT+0" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Monnaie</label>
                                    <input v-model="form.monnaie"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all duration-200 shadow-sm"
                                        placeholder="Ex: FCFA" />
                                </div>
                            </div>
                        </div>

                        <!-- Zone de livraison -->
                        <div class="bg-orange-50 p-4 rounded-lg border border-orange-200">
                            <h4 class="text-lg font-semibold text-orange-900 mb-4 flex items-center">
                                <span class="mr-2">🚚</span>
                                Zone de livraison
                            </h4>
                            <div class="space-y-4">
                                <div class="flex items-center p-3 bg-white rounded-lg border border-orange-200">
                                    <input v-model="form.zone_livraison" type="checkbox" id="zone_livraison"
                                        class="h-5 w-5 text-orange-600 focus:ring-orange-500 border-gray-300 rounded transition-colors">
                                    <label for="zone_livraison" class="ml-3 block text-sm font-medium text-gray-900">
                                        Zone de livraison disponible
                                    </label>
                                </div>
                                <div v-if="form.zone_livraison" class="bg-white p-4 rounded-lg border border-orange-200">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Transporteur principal</label>
                                    <input v-model="form.transporteur_principal"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all duration-200 shadow-sm"
                                        placeholder="Ex: Transport Express" />
                                </div>
                            </div>
                        </div>

                        <!-- Statut et Notes -->
                        <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
                            <h4 class="text-lg font-semibold text-purple-900 mb-4 flex items-center">
                                <span class="mr-2">⚙️</span>
                                Configuration et Notes
                            </h4>
                            <div class="space-y-4">
                                <div class="flex items-center p-3 bg-white rounded-lg border border-purple-200">
                                    <input v-model="form.actif" type="checkbox" id="actif"
                                        class="h-5 w-5 text-purple-600 focus:ring-purple-500 border-gray-300 rounded transition-colors">
                                    <label for="actif" class="ml-3 block text-sm font-medium text-gray-900">
                                        Ville active
                                    </label>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                                    <textarea v-model="form.notes" rows="3"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all duration-200 shadow-sm resize-none"
                                        placeholder="Notes supplémentaires..."></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
                            <button type="button" @click="closeModal"
                                class="px-6 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-all duration-200 font-medium">
                                <span class="mr-2">❌</span>
                                Annuler
                            </button>
                            <button type="submit" :disabled="loading"
                                class="px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-lg hover:from-blue-700 hover:to-blue-800 disabled:opacity-50 transition-all duration-200 font-medium shadow-lg hover:shadow-xl">
                                <span v-if="loading" class="mr-2">⏳</span>
                                <span v-else class="mr-2">{{ showAdd ? '➕' : '✏️' }}</span>
                                {{ loading ? 'Enregistrement...' : (showAdd ? 'Créer la ville' : 'Modifier la ville') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal de visualisation -->
        <div v-if="showView" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900">Détails de la Ville</h3>
                        <button @click="showView = false" class="text-gray-400 hover:text-gray-600">
                            <span class="text-xl">×</span>
                        </button>
                    </div>

                    <div v-if="selectedVille" class="space-y-6">
                        <!-- Informations principales -->
                        <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                            <h4 class="text-lg font-semibold text-blue-900 mb-4 flex items-center">
                                <span class="mr-2">🏙️</span>
                                Informations principales
                            </h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="bg-white p-3 rounded-lg">
                                    <label class="block text-sm font-medium text-gray-700">Nom</label>
                                    <p class="text-lg font-semibold text-gray-900">{{ selectedVille.nom }}</p>
                                </div>
                                <div class="bg-white p-3 rounded-lg">
                                    <label class="block text-sm font-medium text-gray-700">Code</label>
                                    <p class="text-lg font-semibold text-gray-900">{{ selectedVille.code || 'N/A' }}</p>
                                </div>
                                <div class="bg-white p-3 rounded-lg">
                                    <label class="block text-sm font-medium text-gray-700">Pays</label>
                                    <p class="text-lg font-semibold text-gray-900">{{ selectedVille.pays || 'N/A' }}</p>
                                </div>
                                <div class="bg-white p-3 rounded-lg">
                                    <label class="block text-sm font-medium text-gray-700">Code postal</label>
                                    <p class="text-lg font-semibold text-gray-900">{{ selectedVille.code_postal || 'N/A' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Informations techniques -->
                        <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                            <h4 class="text-lg font-semibold text-green-900 mb-4 flex items-center">
                                <span class="mr-2">⚙️</span>
                                Informations techniques
                            </h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="bg-white p-3 rounded-lg">
                                    <label class="block text-sm font-medium text-gray-700">Zone horaire</label>
                                    <p class="text-lg font-semibold text-gray-900">{{ selectedVille.zone_horaire }}</p>
                                </div>
                                <div class="bg-white p-3 rounded-lg">
                                    <label class="block text-sm font-medium text-gray-700">Monnaie</label>
                                    <p class="text-lg font-semibold text-gray-900">{{ selectedVille.monnaie }}</p>
                                </div>
                                <div class="bg-white p-3 rounded-lg">
                                    <label class="block text-sm font-medium text-gray-700">Zone de livraison</label>
                                    <span :class="[
                                        'inline-flex px-3 py-1 text-sm font-semibold rounded-full',
                                        selectedVille.zone_livraison ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
                                    ]">
                                        {{ selectedVille.zone_livraison ? 'Oui' : 'Non' }}
                                    </span>
                                </div>
                                <div class="bg-white p-3 rounded-lg">
                                    <label class="block text-sm font-medium text-gray-700">Statut</label>
                                    <span :class="[
                                        'inline-flex px-3 py-1 text-sm font-semibold rounded-full',
                                        selectedVille.actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
                                    ]">
                                        {{ selectedVille.actif ? 'Actif' : 'Inactif' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div v-if="selectedVille.notes" class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                            <h4 class="text-lg font-semibold text-yellow-900 mb-4 flex items-center">
                                <span class="mr-2">📝</span>
                                Notes
                            </h4>
                            <div class="bg-white p-4 rounded-lg">
                                <p class="text-gray-900 whitespace-pre-wrap">{{ selectedVille.notes }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import axiosInstance from '../../lib/axios'
import { getDownloadUrl } from '@/utils/url';

// État réactif
const villes = ref([])
const statistiques = ref({})
const pagination = ref(null)
const loading = ref(false)
const paysList = ref([])

// Filtres
const filtres = reactive({
    recherche: '',
    pays: '',
    actif: ''
})

// Modales
const showAdd = ref(false)
const showEdit = ref(false)
const showView = ref(false)
const showExportMenu = ref(false)

// Formulaires
const form = reactive({
    id: null,
    code: '',
    nom: '',
    pays: 'Côte d\'Ivoire',
    code_postal: '',
    zone_horaire: 'GMT+0',
    langues_officielles: ['français'],
    monnaie: 'FCFA',
    notes: '',
    description: '',
    site_web: '',
    email_contact: '',
    telephone_contact: '',
    adresse_contact: '',
    zone_livraison: true,
    transporteur_principal: '',
    conditions_livraison: [],
    restrictions_livraison: [],
    horaires_livraison: [],
    actif: true
})

const selectedVille = ref(null)

// Toast
const toast = ref({
    show: false,
    message: '',
    type: 'info',
    progress: 0
})

// Méthodes
const loadVilles = async (page = 1) => {
    try {
        loading.value = true
        const params = {
            page,
            ...filtres
        }

        const response = await axiosInstance.get('/api/villes', { params })
        villes.value = response.data.data
        pagination.value = {
            current_page: response.data.current_page,
            last_page: response.data.last_page,
            per_page: response.data.per_page,
            total: response.data.total,
            from: response.data.from,
            to: response.data.to,
            prev_page_url: response.data.prev_page_url,
            next_page_url: response.data.next_page_url
        }
    } catch (error) {
        console.error('Erreur lors du chargement des villes:', error)
        showToast('Erreur lors du chargement des villes', 'error')
    } finally {
        loading.value = false
    }
}


const loadStatistiques = async () => {
    try {
        const response = await axiosInstance.get('/api/villes/statistiques')
        statistiques.value = response.data
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques:', error)
    }
}

const loadPays = async () => {
    try {
        const response = await axiosInstance.get('/api/villes/pays')
        paysList.value = response.data
        
        // Si aucun pays n'est trouvé, afficher "Non spécifié"
        if (paysList.value.length === 0) {
            paysList.value = ['Non spécifié']
        }
    } catch (error) {
        console.error('Erreur lors du chargement des pays:', error)
        paysList.value = ['Non spécifié']
    }
}

const initForm = () => {
    Object.assign(form, {
        id: null,
        code: '',
        nom: '',
        pays: 'Côte d\'Ivoire',
        code_postal: '',
        zone_horaire: 'GMT+0',
        langues_officielles: ['français'],
        monnaie: 'FCFA',
        notes: '',
        description: '',
        site_web: '',
        email_contact: '',
        telephone_contact: '',
        adresse_contact: '',
        zone_livraison: true,
        transporteur_principal: '',
        conditions_livraison: [],
        restrictions_livraison: [],
        horaires_livraison: [],
        actif: true
    })
}

const saveVille = async () => {
    try {
        loading.value = true

        if (showAdd.value) {
            await axiosInstance.post('/api/villes', form)
            showToast('Ville créée avec succès', 'success')
        } else {
            await axiosInstance.put(`/api/villes/${form.id}`, form)
            showToast('Ville modifiée avec succès', 'success')
        }

        closeModal()
        loadVilles()
        loadStatistiques()
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error)
        if (error.response?.data?.errors) {
            const errors = error.response.data.errors
            const firstError = Object.values(errors)[0]
            showToast(Array.isArray(firstError) ? firstError[0] : firstError, 'error')
        } else {
            showToast(error.response?.data?.error || 'Erreur lors de la sauvegarde', 'error')
        }
    } finally {
        loading.value = false
    }
}

const editVille = (ville) => {
    Object.assign(form, ville)
    showEdit.value = true
}

const viewVille = (ville) => {
    selectedVille.value = ville
    showView.value = true
}

const deleteVille = async (ville) => {
    if (confirm(`Êtes-vous sûr de vouloir supprimer la ville "${ville.nom}" ?`)) {
        try {
            await axiosInstance.delete(`/api/villes/${ville.id}`)
            showToast('Ville supprimée avec succès', 'success')
            loadVilles()
            loadStatistiques()
        } catch (error) {
            console.error('Erreur lors de la suppression:', error)
            showToast('Erreur lors de la suppression', 'error')
        }
    }
}

const closeModal = () => {
    showAdd.value = false
    showEdit.value = false
    showView.value = false
    initForm()
}

const exportData = async (format) => {
    try {
        const params = { format, ...filtres }
        const response = await axiosInstance.get('/api/villes/export', {
            params,
            responseType: 'blob'
        })

        const url = window.URL.createObjectURL(new Blob([response.data]))
        const link = document.createElement('a')
        link.href = url
        link.setAttribute('download', `villes_${new Date().toISOString().split('T')[0]}.${format}`)
        document.body.appendChild(link)
        link.click()
        link.remove()

        showToast('Export réalisé avec succès', 'success')
    } catch (error) {
        console.error('Erreur lors de l\'export:', error)
        showToast('Erreur lors de l\'export', 'error')
    }
}

const debounceSearch = (() => {
    let timeout
    return () => {
        clearTimeout(timeout)
        timeout = setTimeout(() => {
            loadVilles()
        }, 500)
    }
})()

const showToast = (message, type = 'info') => {
    toast.value = {
        show: true,
        message,
        type,
        progress: 0
    }

    // Animation de la barre de progression
    const interval = setInterval(() => {
        toast.value.progress += 2
        if (toast.value.progress >= 100) {
            clearInterval(interval)
            hideToast()
        }
    }, 60)
}

const hideToast = () => {
    toast.value.show = false
}

const formatNumber = (number) => {
    return new Intl.NumberFormat('fr-FR').format(number)
}

const formatCurrency = (amount) => {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XOF'
    }).format(amount)
}

// Initialisation
onMounted(() => {
    loadVilles()
    loadStatistiques()
    loadPays()
})
</script>

<style scoped>
.toast-enter-active, .toast-leave-active {
    transition: all 0.3s ease;
}

.toast-enter-from {
    opacity: 0;
    transform: translateX(100%);
}

.toast-leave-to {
    opacity: 0;
    transform: translateX(100%);
}
</style>
