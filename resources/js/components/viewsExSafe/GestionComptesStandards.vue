<template>
    <div class="p-6 flex flex-col gap-6 antialiased">
        <!-- En-tête -->
        <div class="flex justify-between items-start bg-white rounded-lg shadow-sm p-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 mb-2 flex items-center gap-3">
                    <svg class="w-6 h-6 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                        <path
                            d="M2 11a1 1 0 011-1h2a1 1 0 011 1v5a1 1 0 01-1 1H3a1 1 0 01-1-1v-5zM8 7a1 1 0 011-1h2a1 1 0 011 1v9a1 1 0 01-1 1H9a1 1 0 01-1-1V7zM14 4a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1h-2a1 1 0 01-1-1V4z" />
                    </svg>
                    Gestion des Comptes Standards SYCOHADA
                </h1>
                <p class="text-gray-600">
                    Gérez le plan comptable standard selon les normes SYCOHADA
                </p>
            </div>
            <div class="flex gap-3">
                <button @click="ouvrirModalAjout"
                    class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium transition-colors duration-200 flex items-center gap-2 border-none cursor-pointer hover:bg-blue-700">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z"
                            clip-rule="evenodd" />
                    </svg>
                    Nouveau Compte
                </button>
                <button @click="exporterComptes"
                    class="bg-gray-600 text-white px-4 py-2 rounded-lg font-medium transition-colors duration-200 flex items-center gap-2 border-none cursor-pointer hover:bg-gray-700">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z"
                            clip-rule="evenodd" />
                    </svg>
                    Exporter
                </button>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-lg shadow-sm p-6 flex items-center gap-4">
                <div
                    class="w-12 h-12 rounded-full flex items-center justify-center text-xl bg-blue-100 text-blue-600 subpixel-antialiased">
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M3 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z"
                            clip-rule="evenodd" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-2xl font-bold text-gray-900">{{ comptes.length }}</h3>
                    <p class="text-sm text-gray-600">Total Comptes</p>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow-sm p-6 flex items-center gap-4">
                <div
                    class="w-12 h-12 rounded-full flex items-center justify-center text-xl bg-green-100 text-green-600 subpixel-antialiased">
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                            clip-rule="evenodd" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-2xl font-bold text-gray-900">{{ comptesActifs }}</h3>
                    <p class="text-sm text-gray-600">Comptes Actifs</p>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow-sm p-6 flex items-center gap-4">
                <div
                    class="w-12 h-12 rounded-full flex items-center justify-center text-xl bg-purple-100 text-purple-600 subpixel-antialiased">
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                        <path
                            d="M3 4a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H4a1 1 0 01-1-1V4zM3 10a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H4a1 1 0 01-1-1v-6zM14 9a1 1 0 00-1 1v6a1 1 0 001 1h2a1 1 0 001-1v-6a1 1 0 00-1-1h-2z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-2xl font-bold text-gray-900">{{ comptesCollectifs }}</h3>
                    <p class="text-sm text-gray-600">Comptes Collectifs</p>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow-sm p-6 flex items-center gap-4">
                <div
                    class="w-12 h-12 rounded-full flex items-center justify-center text-xl bg-orange-100 text-orange-600 subpixel-antialiased">
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                            clip-rule="evenodd" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-2xl font-bold text-gray-900">{{ comptesObligatoires }}</h3>
                    <p class="text-sm text-gray-600">Comptes Obligatoires</p>
                </div>
            </div>
        </div>

        <!-- Filtres et recherche -->
        <div class="bg-white rounded-lg shadow-sm p-6 flex flex-col gap-4">
            <div class="relative">
                <svg class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400"
                    fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z"
                        clip-rule="evenodd" />
                </svg>
                <input v-model="recherche" type="text" placeholder="Rechercher par numéro ou libellé..."
                    class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-200">
            </div>
            <div class="flex gap-4 items-center">
                <select v-model="filtreType"
                    class="px-3 py-2 border border-gray-300 rounded-lg outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-200">
                    <option value="">Tous les types</option>
                    <option value="actif">Actif</option>
                    <option value="passif">Passif</option>
                    <option value="charge">Charge</option>
                    <option value="produit">Produit</option>
                    <option value="tresorerie">Trésorerie</option>
                </select>
                <select v-model="filtreNiveau"
                    class="px-3 py-2 border border-gray-300 rounded-lg outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-200">
                    <option value="">Tous les niveaux</option>
                    <option v-for="n in 10" :key="n" :value="n">Niveau {{ n }}</option>
                </select>
                <button @click="reinitialiserFiltres"
                    class="border border-gray-300 bg-transparent text-gray-700 px-4 py-2 rounded-lg font-medium transition-all duration-200 flex items-center gap-2 cursor-pointer hover:bg-gray-50">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M4 2a1 1 0 011 1v2.101a7.002 7.002 0 0111.601 2.566 1 1 0 11-1.885.666A5.002 5.002 0 005.999 7H9a1 1 0 010 2H4a1 1 0 01-1-1V3a1 1 0 011-1zm.008 9.057a1 1 0 011.276.61A5.002 5.002 0 0014.001 13H11a1 1 0 110-2h5a1 1 0 011 1v5a1 1 0 11-2 0v-2.101a7.002 7.002 0 01-11.601-2.566 1 1 0 01.61-1.276z"
                            clip-rule="evenodd" />
                    </svg>
                    Réinitialiser
                </button>
            </div>
        </div>

        <!-- Tableau des comptes -->
        <div class="bg-white rounded-lg shadow-sm overflow-hidden">
            <div class="flex justify-between items-center p-4 border-b border-gray-200 bg-gray-50">
                <div class="text-sm text-gray-600">
                    <span class="font-medium">{{ comptesFiltres.length }} compte(s) trouvé(s)</span>
                    <span class="ml-2 text-gray-500">(Page {{ pageActuelle }} sur {{ totalPages }})</span>
                </div>
                <div class="flex gap-2">
                    <button @click="ouvrirModalAjout"
                        class="bg-blue-600 text-white px-3 py-1.5 text-sm rounded-lg font-medium transition-colors duration-200 flex items-center gap-2 border-none cursor-pointer hover:bg-blue-700">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z"
                                clip-rule="evenodd" />
                        </svg>
                        Ajouter
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead class="bg-gray-50">
                        <tr>
                            <th
                                class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider border-b border-gray-200 w-24">
                                Numéro</th>
                            <th
                                class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider border-b border-gray-200 min-w-64">
                                Libellé</th>
                            <th
                                class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider border-b border-gray-200 w-24">
                                Type</th>
                            <th
                                class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider border-b border-gray-200 w-20">
                                Niveau</th>
                            <th
                                class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider border-b border-gray-200 w-24">
                                Parent</th>
                            <th
                                class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider border-b border-gray-200 w-20">
                                Collectif</th>
                            <th
                                class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider border-b border-gray-200 w-20">
                                Obligatoire</th>
                            <th
                                class="px-4 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider border-b border-gray-200 w-24">
                                Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="compte in comptesPagination" :key="compte.numero"
                            class="transition-colors duration-150 hover:bg-blue-50">
                            <td class="px-4 py-3 text-sm text-gray-900 border-b border-gray-100 font-mono">
                                <span
                                    class="bg-blue-100 text-blue-800 px-3 py-1.5 rounded-lg text-sm font-bold border border-blue-200">{{
                                        compte.numero }}</span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-900 border-b border-gray-100 max-w-64">
                                <div class="flex flex-col gap-1">
                                    <span class="text-gray-900 font-medium">{{ compte.libelle }}</span>
                                    <span v-if="compte.collectif"
                                        class="inline-block px-3 py-1.5 rounded-lg text-xs font-bold bg-purple-100 text-purple-700 border border-purple-200">Collectif</span>
                                    <span v-if="compte.obligatoire"
                                        class="inline-block px-3 py-1.5 rounded-lg text-xs font-bold bg-orange-100 text-orange-700 border border-orange-200">Obligatoire</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-900 border-b border-gray-100">
                                <span :class="getTypeBadgeClass(compte.type)"
                                    class="px-3 py-1.5 rounded-full text-xs font-bold border">
                                    {{ getTypeLabel(compte.type) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-900 border-b border-gray-100">
                                <span
                                    class="bg-gray-100 text-gray-700 px-3 py-1.5 rounded-lg text-sm font-bold border border-gray-200">N{{
                                        compte.niveau }}</span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-900 border-b border-gray-100">
                                <span v-if="compte.parent_numero"
                                    class="bg-green-100 text-green-700 px-3 py-1.5 rounded-lg text-sm font-bold border border-green-200 font-mono">
                                    {{ compte.parent_numero }}
                                </span>
                                <span v-else class="text-gray-400 text-sm">-</span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-900 border-b border-gray-100">
                                <span v-if="compte.collectif"
                                    class="w-8 h-8 rounded-full flex items-center justify-center bg-green-100 text-green-600 border-2 border-green-200">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd"
                                            d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                            clip-rule="evenodd" />
                                    </svg>
                                </span>
                                <span v-else
                                    class="w-8 h-8 rounded-full flex items-center justify-center bg-gray-100 text-gray-500 border-2 border-gray-200">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd"
                                            d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                            clip-rule="evenodd" />
                                    </svg>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-900 border-b border-gray-100">
                                <span v-if="compte.obligatoire"
                                    class="w-8 h-8 rounded-full flex items-center justify-center bg-yellow-100 text-yellow-600 border-2 border-yellow-200">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd"
                                            d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                            clip-rule="evenodd" />
                                    </svg>
                                </span>
                                <span v-else
                                    class="w-8 h-8 rounded-full flex items-center justify-center bg-gray-100 text-gray-500 border-2 border-gray-200">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M3 10a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z"
                                            clip-rule="evenodd" />
                                    </svg>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-900 border-b border-gray-100">
                                <div class="flex gap-1">
                                    <button @click="modifierCompte(compte)"
                                        class="btn-edit p-2 rounded-lg transition-all duration-200 border border-blue-200 cursor-pointer text-blue-600 bg-blue-50 hover:bg-blue-100 hover:scale-105"
                                        title="Modifier">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                            <path
                                                d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z" />
                                        </svg>
                                    </button>
                                    <button @click="supprimerCompte(compte)"
                                        class="btn-delete p-2 rounded-lg transition-all duration-200 border border-red-200 cursor-pointer text-red-600 bg-red-50 hover:bg-red-100 hover:scale-105"
                                        title="Supprimer">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd"
                                                d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z"
                                                clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="chargementEnCours" class="bg-blue-50">
                            <td colspan="8" class="text-center py-8">
                                <div class="flex items-center justify-center gap-2 text-blue-600">
                                    <svg class="w-5 h-5 animate-spin" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd"
                                            d="M4 2a1 1 0 011 1v2.101a7.002 7.002 0 0111.601 2.566 1 1 0 11-1.885.666A5.002 5.002 0 005.999 7H9a1 1 0 010 2H4a1 1 0 01-1-1V3a1 1 0 011-1zm.008 9.057a1 1 0 011.276.61A5.002 5.002 0 0014.001 13H11a1 1 0 110-2h5a1 1 0 011 1v5a1 1 0 11-2 0v-2.101a7.002 7.002 0 01-11.601-2.566 1 1 0 01.61-1.276z"
                                            clip-rule="evenodd" />
                                    </svg>
                                    <span>Chargement des comptes...</span>
                                </div>
                            </td>
                        </tr>
                        <tr v-else-if="comptesFiltres.length === 0" class="bg-gray-50">
                            <td colspan="8" class="text-center py-8 text-gray-500">
                                <svg class="w-8 h-8 mx-auto mb-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z"
                                        clip-rule="evenodd" />
                                </svg>
                                <p>Aucun compte trouvé</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="totalPages > 1"
                class="flex items-center justify-between px-4 py-3 border-t border-gray-200 bg-gray-50">
                <div class="flex items-center text-sm text-gray-700">
                    <span>Affichage de {{ (pageActuelle - 1) * comptesParPage + 1 }} à {{ Math.min(pageActuelle *
                        comptesParPage, comptesFiltres.length) }} sur {{ comptesFiltres.length }} comptes</span>
                </div>
                <div class="flex items-center space-x-2">
                    <!-- Bouton précédent -->
                    <button @click="pagePrecedente" :disabled="pageActuelle === 1"
                        class="px-3 py-1 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z"
                                clip-rule="evenodd" />
                        </svg>
                    </button>

                    <!-- Pages -->
                    <div class="flex items-center space-x-1">
                        <button v-for="page in pagesVisibles" :key="page"
                            @click="page === '...' ? null : allerPage(page)" :disabled="page === '...'" :class="[
                                page === pageActuelle
                                    ? 'bg-blue-600 text-white border-blue-600'
                                    : 'text-gray-500 bg-white border-gray-300 hover:bg-gray-50',
                                page === '...' ? 'cursor-default' : 'cursor-pointer',
                                'px-3 py-1 text-sm font-medium border rounded-md'
                            ]">
                            {{ page }}
                        </button>
                    </div>

                    <!-- Bouton suivant -->
                    <button @click="pageSuivante" :disabled="pageActuelle === totalPages"
                        class="px-3 py-1 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"
                                clip-rule="evenodd" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal d'ajout/modification -->
        <div v-if="modalVisible" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
            @click="fermerModal">
            <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex justify-between items-center p-6 border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-gray-900 flex items-center gap-2">
                        {{ modeEdition ? 'Modifier le Compte' : 'Nouveau Compte Standard' }}
                    </h2>
                    <button @click="fermerModal"
                        class="text-gray-400 transition-colors duration-200 bg-none border-none cursor-pointer hover:text-gray-600">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                clip-rule="evenodd" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="sauvegarderCompte" class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="flex flex-col gap-2">
                            <label for="numero" class="block text-sm font-medium text-gray-700">Numéro de compte
                                *</label>
                            <input id="numero" v-model="form.numero" type="text" required maxlength="20"
                                placeholder="Ex: 701, 4111, 5124"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg outline-none transition-colors duration-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                                :disabled="modeEdition" pattern="[0-9]+"
                                title="Le numéro doit contenir uniquement des chiffres">
                            <small class="text-xs text-gray-600 mt-1 block">Format: chiffres uniquement (ex: 701,
                                4111)</small>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="libelle" class="block text-sm font-medium text-gray-700">Libellé *</label>
                            <input id="libelle" v-model="form.libelle" type="text" required maxlength="255"
                                placeholder="Ex: Ventes de produits finis"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg outline-none transition-colors duration-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200">
                            <small class="text-xs text-gray-600 mt-1 block">Description claire du compte</small>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="type" class="block text-sm font-medium text-gray-700">Type de compte *</label>
                            <select id="type" v-model="form.type" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg outline-none transition-colors duration-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200">
                                <option value="">Sélectionner un type</option>
                                <option value="actif">Actif</option>
                                <option value="passif">Passif</option>
                                <option value="charge">Charge</option>
                                <option value="produit">Produit</option>
                                <option value="tresorerie">Trésorerie</option>
                            </select>
                            <small class="text-xs text-gray-600 mt-1 block">Catégorie comptable du compte</small>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="niveau" class="block text-sm font-medium text-gray-700">Niveau *</label>
                            <select id="niveau" v-model="form.niveau" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg outline-none transition-colors duration-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200">
                                <option value="">Sélectionner un niveau</option>
                                <option v-for="n in 10" :key="n" :value="n">Niveau {{ n }}</option>
                            </select>
                            <small class="text-xs text-gray-600 mt-1 block">Niveau hiérarchique dans le plan
                                comptable</small>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="parent_numero" class="block text-sm font-medium text-gray-700">Compte
                                parent</label>
                            <select id="parent_numero" v-model="form.parent_numero"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg outline-none transition-colors duration-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200">
                                <option value="">Aucun parent</option>
                                <option v-for="compte in comptesParents" :key="compte.numero" :value="compte.numero">
                                    {{ compte.numero }} - {{ compte.libelle }}
                                </option>
                            </select>
                            <small class="text-xs text-gray-600 mt-1 block">Compte parent dans la hiérarchie</small>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="collectif" class="block text-sm font-medium text-gray-700">Compte
                                collectif</label>
                            <div
                                class="flex items-center gap-2 p-2 border border-gray-200 rounded-lg transition-colors duration-200 hover:bg-gray-50">
                                <input id="collectif" v-model="form.collectif" type="checkbox"
                                    class="h-4 w-4 text-blue-600 border border-gray-300 rounded cursor-pointer">
                                <label for="collectif" class="text-sm text-gray-700 font-medium">Ce compte est
                                    collectif</label>
                            </div>
                            <small class="text-xs text-gray-600 mt-1 block">Compte qui regroupe plusieurs
                                sous-comptes</small>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="obligatoire" class="block text-sm font-medium text-gray-700">Compte
                                obligatoire</label>
                            <div
                                class="flex items-center gap-2 p-2 border border-gray-200 rounded-lg transition-colors duration-200 hover:bg-gray-50">
                                <input id="obligatoire" v-model="form.obligatoire" type="checkbox"
                                    class="h-4 w-4 text-blue-600 border border-gray-300 rounded cursor-pointer">
                                <label for="obligatoire" class="text-sm text-gray-700 font-medium">Ce compte est
                                    obligatoire</label>
                            </div>
                            <small class="text-xs text-gray-600 mt-1 block">Compte requis selon les normes
                                comptables</small>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-6 border-t border-gray-200">
                        <button type="button" @click="fermerModal"
                            class="bg-gray-600 text-white px-4 py-2 rounded-lg font-medium transition-colors duration-200 flex items-center gap-2 border-none cursor-pointer hover:bg-gray-700">
                            Annuler
                        </button>
                        <button type="submit"
                            class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium transition-colors duration-200 flex items-center gap-2 border-none cursor-pointer hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed"
                            :disabled="sauvegardeEnCours || !formValide">
                            <svg v-if="sauvegardeEnCours" class="w-4 h-4 animate-spin" fill="currentColor"
                                viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M4 2a1 1 0 011 1v2.101a7.002 7.002 0 0111.601 2.566 1 1 0 11-1.885.666A5.002 5.002 0 005.999 7H9a1 1 0 010 2H4a1 1 0 01-1-1V3a1 1 0 011-1zm.008 9.057a1 1 0 011.276.61A5.002 5.002 0 0014.001 13H11a1 1 0 110-2h5a1 1 0 011 1v5a1 1 0 11-2 0v-2.101a7.002 7.002 0 01-11.601-2.566 1 1 0 01.61-1.276z"
                                    clip-rule="evenodd" />
                            </svg>
                            {{ modeEdition ? 'Modifier' : 'Créer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de confirmation de suppression -->
        <div v-if="modalSuppressionVisible"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
            @click="annulerSuppression">
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4 max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="flex justify-between items-center p-6 border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-red-600 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                clip-rule="evenodd" />
                        </svg>
                        Confirmer la suppression
                    </h2>
                </div>

                <div class="p-6">
                    <p>Êtes-vous sûr de vouloir supprimer le compte <strong>{{ compteASupprimer?.numero }} - {{
                        compteASupprimer?.libelle }}</strong> ?</p>
                    <p class="text-sm text-gray-600 mt-2">Cette action est irréversible.</p>
                </div>

                <div class="flex justify-end gap-3 p-6 border-t border-gray-200">
                    <button @click="annulerSuppression"
                        class="bg-gray-600 text-white px-4 py-2 rounded-lg font-medium transition-colors duration-200 flex items-center gap-2 border-none cursor-pointer hover:bg-gray-700">
                        Annuler
                    </button>
                    <button @click="confirmerSuppression"
                        class="bg-red-600 text-white px-4 py-2 rounded-lg font-medium transition-colors duration-200 flex items-center gap-2 border-none cursor-pointer hover:bg-red-700 disabled:opacity-50 disabled:cursor-not-allowed"
                        :disabled="suppressionEnCours">
                        <svg v-if="suppressionEnCours" class="w-4 h-4 animate-spin" fill="currentColor"
                            viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M4 2a1 1 0 011 1v2.101a7.002 7.002 0 0111.601 2.566 1 1 0 11-1.885.666A5.002 5.002 0 005.999 7H9a1 1 0 010 2H4a1 1 0 01-1-1V3a1 1 0 011-1zm.008 9.057a1 1 0 011.276.61A5.002 5.002 0 0014.001 13H11a1 1 0 110-2h5a1 1 0 011 1v5a1 1 0 11-2 0v-2.101a7.002 7.002 0 01-11.601-2.566 1 1 0 01.61-1.276z"
                                clip-rule="evenodd" />
                        </svg>
                        Supprimer
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import axiosInstance from '@/lib/axios'

// Données réactives
const comptes = ref([])
const modalVisible = ref(false)
const modalSuppressionVisible = ref(false)
const modeEdition = ref(false)
const sauvegardeEnCours = ref(false)
const suppressionEnCours = ref(false)
const chargementEnCours = ref(false)
const recherche = ref('')
const filtreType = ref('')
const filtreNiveau = ref('')
const compteASupprimer = ref(null)

// Pagination
const pageActuelle = ref(1)
const comptesParPage = ref(20)

// Formulaire
const form = ref({
    plan_standard_id: 2, // ID du plan comptable standard SYCOHADA
    numero: '',
    libelle: '',
    type: '',
    niveau: '',
    parent_numero: '',
    collectif: false,
    obligatoire: false
})

// Computed properties
const comptesFiltres = computed(() => {
    let filtres = comptes.value

    // Filtre par recherche
    if (recherche.value) {
        const terme = recherche.value.toLowerCase()
        filtres = filtres.filter(compte =>
            compte.numero.toLowerCase().includes(terme) ||
            compte.libelle.toLowerCase().includes(terme)
        )
    }

    // Filtre par type
    if (filtreType.value) {
        filtres = filtres.filter(compte => compte.type === filtreType.value)
    }

    // Filtre par niveau
    if (filtreNiveau.value) {
        filtres = filtres.filter(compte => compte.niveau === parseInt(filtreNiveau.value))
    }

    return filtres
})

// Pagination
const totalPages = computed(() => Math.ceil(comptesFiltres.value.length / comptesParPage.value))

const comptesPagination = computed(() => {
    const debut = (pageActuelle.value - 1) * comptesParPage.value
    const fin = debut + comptesParPage.value
    return comptesFiltres.value.slice(debut, fin)
})

const pagesVisibles = computed(() => {
    const total = totalPages.value
    const actuelle = pageActuelle.value
    const pages = []

    if (total <= 7) {
        // Si moins de 7 pages, afficher toutes
        for (let i = 1; i <= total; i++) {
            pages.push(i)
        }
    } else {
        // Sinon, afficher les pages autour de la page actuelle
        if (actuelle <= 4) {
            // Début
            for (let i = 1; i <= 5; i++) {
                pages.push(i)
            }
            pages.push('...')
            pages.push(total)
        } else if (actuelle >= total - 3) {
            // Fin
            pages.push(1)
            pages.push('...')
            for (let i = total - 4; i <= total; i++) {
                pages.push(i)
            }
        } else {
            // Milieu
            pages.push(1)
            pages.push('...')
            for (let i = actuelle - 1; i <= actuelle + 1; i++) {
                pages.push(i)
            }
            pages.push('...')
            pages.push(total)
        }
    }

    return pages
})

const comptesActifs = computed(() => comptes.value.length)
const comptesCollectifs = computed(() => comptes.value.filter(c => c.collectif).length)
const comptesObligatoires = computed(() => comptes.value.filter(c => c.obligatoire).length)

const comptesParents = computed(() => {
    return comptes.value.filter(compte =>
        !modeEdition.value || compte.numero !== form.value.numero
    )
})

const formValide = computed(() => {
    return form.value.numero &&
        form.value.libelle &&
        form.value.type &&
        form.value.niveau &&
        /^[0-9]+$/.test(form.value.numero)
})

// Méthodes
async function chargerComptes() {
    chargementEnCours.value = true
    try {
        const response = await axiosInstance.get('/api/parametres-comptables-gescom/all-comptes-standards')
        if (response.data.success) {
            comptes.value = response.data.data
        }
    } catch (error) {
        console.error('Erreur lors du chargement des comptes:', error)
        if (window.$toast) {
            window.$toast.error('Erreur lors du chargement des comptes standards')
        }
    } finally {
        chargementEnCours.value = false
    }
}

function ouvrirModalAjout() {
    modeEdition.value = false
    reinitialiserForm()
    modalVisible.value = true
}

function modifierCompte(compte) {
    modeEdition.value = true
    form.value = { ...compte }
    modalVisible.value = true
}

function reinitialiserForm() {
    form.value = {
        plan_standard_id: 2, // ID du plan comptable standard SYCOHADA
        numero: '',
        libelle: '',
        type: '',
        niveau: '',
        parent_numero: '',
        collectif: false,
        obligatoire: false
    }
}

function fermerModal() {
    modalVisible.value = false
    reinitialiserForm()
}

async function sauvegarderCompte() {
    sauvegardeEnCours.value = true

    try {
        let response
        if (modeEdition.value) {
            response = await axiosInstance.put(`/api/parametres-comptables-gescom/comptes-standards/${form.value.numero}`, form.value)
        } else {
            response = await axiosInstance.post('/api/parametres-comptables-gescom/comptes-standards', form.value)
        }

        if (response.data.success) {
            if (window.$toast) {
                window.$toast.success(response.data.message)
            }
            fermerModal()
            await chargerComptes()
        }
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error)
        if (error.response?.data?.errors) {
            const errors = error.response.data.errors
            let errorMessage = 'Erreurs de validation:\n'
            Object.keys(errors).forEach(field => {
                const fieldLabel = getFieldLabel(field)
                errorMessage += `- ${fieldLabel}: ${errors[field].join(', ')}\n`
            })
            alert(errorMessage)
        } else {
            const message = error.response?.data?.message || 'Erreur lors de la sauvegarde du compte'
            alert(message)
        }
    } finally {
        sauvegardeEnCours.value = false
    }
}

function supprimerCompte(compte) {
    compteASupprimer.value = compte
    modalSuppressionVisible.value = true
}

function annulerSuppression() {
    modalSuppressionVisible.value = false
    compteASupprimer.value = null
}

async function confirmerSuppression() {
    suppressionEnCours.value = true

    try {
        const response = await axiosInstance.delete(`/api/parametres-comptables-gescom/comptes-standards/${compteASupprimer.value.numero}`)

        if (response.data.success) {
            if (window.$toast) {
                window.$toast.success(response.data.message)
            }
            annulerSuppression()
            await chargerComptes()
        }
    } catch (error) {
        console.error('Erreur lors de la suppression:', error)
        alert(error.response?.data?.message || 'Erreur lors de la suppression du compte')
    } finally {
        suppressionEnCours.value = false
    }
}

function reinitialiserFiltres() {
    recherche.value = ''
    filtreType.value = ''
    filtreNiveau.value = ''
    pageActuelle.value = 1 // Retour à la première page
}

// Fonctions de pagination
function allerPage(page) {
    if (page >= 1 && page <= totalPages.value) {
        pageActuelle.value = page
    }
}

function pagePrecedente() {
    if (pageActuelle.value > 1) {
        pageActuelle.value--
    }
}

function pageSuivante() {
    if (pageActuelle.value < totalPages.value) {
        pageActuelle.value++
    }
}

function exporterComptes() {
    const csvContent = generateCSV()
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' })
    const link = document.createElement('a')
    const url = URL.createObjectURL(blob)
    link.setAttribute('href', url)
    link.setAttribute('download', `comptes_standards_${new Date().toISOString().split('T')[0]}.csv`)
    link.style.visibility = 'hidden'
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
}

function generateCSV() {
    const headers = ['Numéro', 'Libellé', 'Type', 'Niveau', 'Parent', 'Collectif', 'Obligatoire']
    const rows = comptesFiltres.value.map(compte => [
        compte.numero,
        compte.libelle,
        getTypeLabel(compte.type),
        compte.niveau,
        compte.parent_numero || '',
        compte.collectif ? 'Oui' : 'Non',
        compte.obligatoire ? 'Oui' : 'Non'
    ])

    return [headers, ...rows].map(row => row.map(cell => `"${cell}"`).join(',')).join('\n')
}

function getTypeLabel(type) {
    const labels = {
        'actif': 'Actif',
        'passif': 'Passif',
        'charge': 'Charge',
        'produit': 'Produit',
        'tresorerie': 'Trésorerie'
    }
    return labels[type] || type
}

function getTypeBadgeClass(type) {
    const classes = {
        'actif': 'bg-blue-100 text-blue-700',
        'passif': 'bg-green-100 text-green-700',
        'charge': 'bg-red-100 text-red-700',
        'produit': 'bg-purple-100 text-purple-700',
        'tresorerie': 'bg-orange-100 text-orange-700'
    }
    return classes[type] || 'bg-gray-100 text-gray-700'
}

function getFieldLabel(field) {
    const labels = {
        'numero': 'Numéro de compte',
        'libelle': 'Libellé',
        'type': 'Type de compte',
        'niveau': 'Niveau',
        'parent_numero': 'Compte parent',
        'collectif': 'Compte collectif',
        'obligatoire': 'Compte obligatoire',
        'plan_standard_id': 'Plan comptable'
    }
    return labels[field] || field
}

// Watchers
watch([recherche, filtreType, filtreNiveau], () => {
    // Retour à la première page quand les filtres changent
    pageActuelle.value = 1
})

// Initialisation
onMounted(() => {
    chargerComptes()
})
</script>

<style>
/* Amélioration de la netteté générale */
* {
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

/* Amélioration de la netteté des icônes SVG */
svg {
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
    text-rendering: optimizeLegibility;
}

/* Amélioration pour les badges et éléments arrondis */
.rounded-lg,
.rounded-full,
.rounded {
    -webkit-backface-visibility: hidden;
    backface-visibility: hidden;
}

/* Amélioration pour les transitions */
.transition-all,
.transition-colors {
    -webkit-backface-visibility: hidden;
    backface-visibility: hidden;
}

/* Amélioration de la visibilité des couleurs */
.bg-blue-100 {
    background-color: #dbeafe !important;
}

.bg-green-100 {
    background-color: #dcfce7 !important;
}

.bg-purple-100 {
    background-color: #f3e8ff !important;
}

.bg-orange-100 {
    background-color: #fed7aa !important;
}

.bg-red-100 {
    background-color: #fee2e2 !important;
}

.bg-yellow-100 {
    background-color: #fef3c7 !important;
}

.bg-gray-100 {
    background-color: #f3f4f6 !important;
}

.text-blue-600 {
    color: #2563eb !important;
}

.text-green-600 {
    color: #16a34a !important;
}

.text-purple-600 {
    color: #9333ea !important;
}

.text-orange-600 {
    color: #ea580c !important;
}

.text-red-600 {
    color: #dc2626 !important;
}

.text-yellow-600 {
    color: #ca8a04 !important;
}

.text-gray-600 {
    color: #4b5563 !important;
}

.text-blue-700 {
    color: #1d4ed8 !important;
}

.text-green-700 {
    color: #15803d !important;
}

.text-purple-700 {
    color: #7c3aed !important;
}

.text-orange-700 {
    color: #c2410c !important;
}

.text-red-700 {
    color: #b91c1c !important;
}

.text-gray-700 {
    color: #374151 !important;
}

.text-blue-800 {
    color: #1e40af !important;
}

.text-gray-800 {
    color: #1f2937 !important;
}

.text-gray-900 {
    color: #111827 !important;
}

/* Amélioration de la visibilité des boutons d'action */
.btn-edit,
.btn-delete {
    opacity: 1 !important;
    visibility: visible !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    min-width: 32px !important;
    min-height: 32px !important;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1) !important;
}

.btn-edit:hover {
    box-shadow: 0 2px 6px rgba(59, 130, 246, 0.3) !important;
    transform: translateY(-1px) !important;
}

.btn-delete:hover {
    box-shadow: 0 2px 6px rgba(220, 38, 38, 0.3) !important;
    transform: translateY(-1px) !important;
}

/* Amélioration spécifique des icônes dans les boutons d'action */
.btn-edit .fas,
.btn-delete .fas {
    font-size: 14px !important;
    font-weight: 900 !important;
    line-height: 1 !important;
    display: block !important;
}

/* Amélioration de la visibilité des icônes de statut */
.status-badge {
    opacity: 1 !important;
    visibility: visible !important;
}

/* Amélioration de la visibilité des badges */
.badge-blue,
.badge-green,
.badge-red,
.badge-purple,
.badge-orange,
.badge-gray {
    opacity: 1 !important;
    visibility: visible !important;
    font-weight: 600 !important;
}

/* Amélioration de la visibilité des numéros de compte */
.numero-compte {
    opacity: 1 !important;
    visibility: visible !important;
    font-weight: 700 !important;
}

/* Amélioration de la visibilité des libellés */
.libelle-compte {
    opacity: 1 !important;
    visibility: visible !important;
    font-weight: 500 !important;
}

/* Amélioration de la visibilité des couleurs de fond */
.bg-blue-50 {
    background-color: #eff6ff !important;
}

.bg-red-50 {
    background-color: #fef2f2 !important;
}

.bg-green-50 {
    background-color: #f0fdf4 !important;
}

.bg-purple-50 {
    background-color: #faf5ff !important;
}

.bg-orange-50 {
    background-color: #fff7ed !important;
}

.bg-yellow-50 {
    background-color: #fefce8 !important;
}

.bg-gray-50 {
    background-color: #f9fafb !important;
}

/* Amélioration de la visibilité des bordures */
.border-blue-200 {
    border-color: #bfdbfe !important;
}

.border-red-200 {
    border-color: #fecaca !important;
}

.border-green-200 {
    border-color: #bbf7d0 !important;
}

.border-purple-200 {
    border-color: #e9d5ff !important;
}

.border-orange-200 {
    border-color: #fed7aa !important;
}

.border-yellow-200 {
    border-color: #fde68a !important;
}

.border-gray-200 {
    border-color: #e5e7eb !important;
}

/* Amélioration de la visibilité des icônes SVG */
svg {
    display: inline-block !important;
    vertical-align: middle !important;
}

/* Animation pour les icônes de chargement */
.animate-spin {
    animation: spin 1s linear infinite !important;
}

@keyframes spin {
    from {
        transform: rotate(0deg);
    }

    to {
        transform: rotate(360deg);
    }
}

/* Amélioration de la visibilité des boutons */
button {
    opacity: 1 !important;
    visibility: visible !important;
}

/* Amélioration de la visibilité des tableaux */
table {
    border-collapse: separate !important;
    border-spacing: 0 !important;
}

td,
th {
    opacity: 1 !important;
    visibility: visible !important;
}
</style>