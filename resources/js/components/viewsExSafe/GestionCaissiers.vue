<template>
    <div class="max-w-7xl mx-auto p-6 bg-gray-50 min-h-screen">
        <h1 class="text-3xl font-bold text-blue-700 mb-6">👨‍💼 Gestion Caissiers</h1>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                <div class="text-2xl font-bold text-blue-600">{{ stats.total_caissiers }}</div>
                <div class="text-sm text-blue-700">Total caissiers</div>
            </div>
            <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                <div class="text-2xl font-bold text-green-600">{{ stats.caissiers_actifs }}</div>
                <div class="text-sm text-green-700">Caissiers actifs</div>
            </div>
            <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
                <div class="text-2xl font-bold text-purple-600">{{ stats.ordonnateurs }}</div>
                <div class="text-sm text-purple-700">Ordonnateurs</div>
            </div>
            <div class="bg-orange-50 p-4 rounded-lg border border-orange-200">
                <div class="text-2xl font-bold text-orange-600">{{ stats.caisses_associees }}</div>
                <div class="text-sm text-orange-700">Caisses associées</div>
            </div>
        </div>

        <!-- Onglets -->
        <div class="flex space-x-1 mb-6 bg-white p-2 rounded-lg shadow">
            <button @click="ongletActif = 'caissiers'"
                :class="ongletActif === 'caissiers' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="px-4 py-2 rounded-lg transition-colors">
                👨‍💼 Caissiers
            </button>
            <button @click="ongletActif = 'ordonnateurs'"
                :class="ongletActif === 'ordonnateurs' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="px-4 py-2 rounded-lg transition-colors">
                👨‍💼 Ordonnateurs
            </button>
            <button @click="ongletActif = 'hierarchie'"
                :class="ongletActif === 'hierarchie' ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'"
                class="px-4 py-2 rounded-lg transition-colors">
                🏗️ Hiérarchie
            </button>
        </div>

        <!-- Contenu de l'onglet Caissiers -->
        <div v-if="ongletActif === 'caissiers'" class="space-y-6">
            <div class="bg-white p-6 rounded-lg shadow">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-semibold text-blue-700">👨‍💼 Liste des Caissiers</h3>
                    <button @click="ouvrirModalCaissier()"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded transition">
                        ➕ Ajouter caissier
                    </button>
                </div>

                <!-- Filtres -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">🔍 Recherche</label>
                        <input type="text" v-model="filtres.recherche" class="input" placeholder="Nom, prénom..." />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">📊 Statut</label>
                        <select v-model="filtres.statut" class="input">
                            <option value="">Tous les statuts</option>
                            <option value="actif">Actif</option>
                            <option value="inactif">Inactif</option>
                            <option value="suspendu">Suspendu</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">🏦 Agence</label>
                        <select v-model="filtres.agence_id" class="input">
                            <option value="">Toutes les agences</option>
                            <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                {{ agence.libelle || agence.nom }}
                            </option>
                        </select>
                    </div>
                </div>

                <!-- Tableau des caissiers -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Caissier</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Agence</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Rôle</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Statut</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Limite</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="caissier in caissiers" :key="caissier.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-10 w-10">
                                            <div
                                                class="h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center">
                                                <span class="text-blue-600 font-semibold">{{ caissier.initials }}</span>
                                            </div>
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900">{{ caissier.nom_complet }}
                                            </div>
                                            <div class="text-sm text-gray-500">{{ caissier.email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ caissier.agence }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getRoleClass(caissier.role)"
                                        class="px-2 py-1 text-xs font-medium rounded-full">
                                        {{ caissier.role }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getStatutClass(caissier.statut)"
                                        class="px-2 py-1 text-xs font-medium rounded-full">
                                        {{ caissier.statut }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ caissier.limite }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button @click="ouvrirModalMotDePasse(caissier)"
                                        class="text-yellow-600 hover:text-yellow-900 mr-3"
                                        title="Réinitialiser le mot de passe">🔑</button>
                                    <button @click="editerCaissier(caissier)"
                                        class="text-blue-600 hover:text-blue-900 mr-3"
                                        title="Modifier">✏️</button>
                                    <button @click="voirDetails(caissier)"
                                        class="text-green-600 hover:text-green-900 mr-3"
                                        title="Voir détails">👁️</button>
                                    <button @click="suspendreCaissier(caissier)"
                                        class="text-orange-600 hover:text-orange-900 mr-3"
                                        title="Suspendre">⏸️</button>
                                    <button @click="supprimerCaissier(caissier)"
                                        class="text-red-600 hover:text-red-900"
                                        title="Supprimer">🗑️</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Contenu de l'onglet Ordonnateurs -->
        <div v-if="ongletActif === 'ordonnateurs'" class="space-y-6">
            <div class="bg-white p-6 rounded-lg shadow">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-semibold text-blue-700">👨‍💼 Gestion des Ordonnateurs</h3>
                    <button @click="ouvrirModalOrdonnateur()"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded transition">
                        ➕ Ajouter ordonnateur
                    </button>
                </div>

                <!-- Tableau des ordonnateurs -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Ordonnateur</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Niveau</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Caisses gérées</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Limite validation</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Statut</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="ordonnateur in ordonnateurs" :key="ordonnateur.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-10 w-10">
                                            <div
                                                class="h-10 w-10 rounded-full bg-purple-100 flex items-center justify-center">
                                                <span class="text-purple-600 font-semibold">{{ ordonnateur.initials
                                                }}</span>
                                            </div>
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900">{{ ordonnateur.nom_complet }}
                                            </div>
                                            <div class="text-sm text-gray-500">{{ ordonnateur.email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getNiveauClass(ordonnateur.niveau)"
                                        class="px-2 py-1 text-xs font-medium rounded-full">
                                        {{ ordonnateur.niveau }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{
                                    ordonnateur.caisses_geres }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{
                                    ordonnateur.limite_validation }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="getStatutClass(ordonnateur.statut)"
                                        class="px-2 py-1 text-xs font-medium rounded-full">
                                        {{ ordonnateur.statut }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button @click="editerOrdonnateur(ordonnateur)"
                                        class="text-blue-600 hover:text-blue-900 mr-3">✏️</button>
                                    <button @click="voirDetailsOrdonnateur(ordonnateur)"
                                        class="text-green-600 hover:text-green-900 mr-3">👁️</button>
                                    <button @click="gererPermissions(ordonnateur)"
                                        class="text-orange-600 hover:text-orange-900">🔐</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Contenu de l'onglet Hiérarchie -->
        <div v-if="ongletActif === 'hierarchie'" class="space-y-6">
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-4 text-blue-700">🏗️ Structure Hiérarchique</h3>

                <!-- Organigramme hiérarchique -->
                <div class="space-y-4">
                    <div v-for="niveau in hierarchie" :key="niveau.id" class="border border-gray-200 rounded-lg p-4">
                        <div class="flex items-center justify-between mb-4">
                            <h4 class="font-semibold text-gray-800">{{ niveau.nom }}</h4>
                            <span :class="getNiveauClass(niveau.type)"
                                class="px-2 py-1 text-xs font-medium rounded-full">
                                {{ niveau.type }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div v-for="membre in niveau.membres" :key="membre.id"
                                class="bg-gray-50 p-3 rounded-lg border border-gray-200">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="font-medium text-sm">{{ membre.nom }}</div>
                                        <div class="text-xs text-gray-600">{{ membre.role }}</div>
                                    </div>
                                    <div class="text-xs text-gray-500">{{ membre.caisses }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Boutons d'action -->
                <div class="flex justify-end space-x-3 mt-6">
                    <button @click="exporterHierarchie"
                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded transition">
                        📄 Exporter
                    </button>
                    <button @click="imprimerHierarchie"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded transition">
                        🖨️ Imprimer
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal pour ajouter/éditer caissier -->
        <transition name="modal">
            <div v-if="modalCaissierOuvert"
                class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4"
                @click.self="fermerModalCaissier">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl max-h-[90vh] overflow-y-auto transform transition-all">
                    <!-- En-tête du modal -->
                    <div class="bg-gradient-to-r from-purple-600 to-purple-700 px-6 py-5 rounded-t-2xl">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="bg-white bg-opacity-20 p-2 rounded-lg">
                                    <span class="text-3xl">👨‍💼</span>
                                </div>
                                <div>
                                    <h3 class="text-2xl font-bold text-white">
                                        {{ modeEdition ? 'Modifier' : 'Nouveau' }} caissier
                                    </h3>
                                    <p class="text-purple-100 text-sm mt-1">
                                        {{ modeEdition ? 'Mettre à jour les informations du caissier' : 'Enregistrer un nouveau caissier dans le système' }}
                                    </p>
                                </div>
                            </div>
                            <button @click="fermerModalCaissier"
                                class="text-white hover:bg-white hover:bg-opacity-20 p-2 rounded-lg transition-colors">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Corps du modal -->
                    <form @submit.prevent="sauvegarderCaissier" class="p-6">
                        <!-- Section 1: Identité -->
                        <div class="mb-6">
                            <div class="flex items-center mb-4">
                                <div class="bg-blue-100 p-2 rounded-lg mr-3">
                                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-gray-800">Identité</h4>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50 p-4 rounded-xl">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <span class="flex items-center">
                                            👤 Nom
                                            <span class="text-red-500 ml-1">*</span>
                                        </span>
                                    </label>
                                    <input type="text" v-model="formCaissier.nom"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition"
                                        placeholder="Ex: KOUASSI" required />
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <span class="flex items-center">
                                            👤 Prénom
                                            <span class="text-red-500 ml-1">*</span>
                                        </span>
                                    </label>
                                    <input type="text" v-model="formCaissier.prenom"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition"
                                        placeholder="Ex: Jean" required />
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <span class="flex items-center">🏷️ Matricule</span>
                                    </label>
                                    <input type="text" v-model="formCaissier.matricule"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition"
                                        placeholder="Ex: CAIS-2025-001" />
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <span class="flex items-center">📅 Date d'affectation
                                            <span class="text-red-500 ml-1">*</span>
                                        </span>
                                    </label>
                                    <input type="date" v-model="formCaissier.date_affectation"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition"
                                        required />
                                </div>
                            </div>
                        </div>

                        <!-- Section 2: Contact -->
                        <div class="mb-6">
                            <div class="flex items-center mb-4">
                                <div class="bg-green-100 p-2 rounded-lg mr-3">
                                    <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-gray-800">Informations de contact</h4>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50 p-4 rounded-xl">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <span class="flex items-center">📧 Email</span>
                                    </label>
                                    <input type="email" v-model="formCaissier.email"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition"
                                        placeholder="exemple@email.com" />
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <span class="flex items-center">📞 Téléphone</span>
                                    </label>
                                    <input type="tel" v-model="formCaissier.telephone"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition"
                                        placeholder="+225 XX XX XX XX XX" />
                                </div>
                            </div>
                        </div>

                        <!-- Section 3: Affectation et Rôle -->
                        <div class="mb-6">
                            <div class="flex items-center mb-4">
                                <div class="bg-orange-100 p-2 rounded-lg mr-3">
                                    <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-gray-800">Affectation et Rôle</h4>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50 p-4 rounded-xl">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <span class="flex items-center">
                                            🏢 Agence
                                            <span class="text-red-500 ml-1">*</span>
                                        </span>
                                    </label>
                                    <select v-model="formCaissier.agence_id"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition bg-white"
                                        required>
                                        <option value="">Sélectionner une agence</option>
                                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                                            {{ agence.libelle || agence.nom }}
                                        </option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <span class="flex items-center">
                                            🎭 Rôle
                                            <span class="text-red-500 ml-1">*</span>
                                        </span>
                                    </label>
                                    <select v-model="formCaissier.role"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition bg-white"
                                        required>
                                        <option value="caissier">👤 Caissier</option>
                                        <option value="superviseur">👨‍💼 Superviseur</option>
                                        <option value="chef_caisse">👑 Chef de caisse</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <span class="flex items-center">
                                            📊 Statut
                                            <span class="text-red-500 ml-1">*</span>
                                        </span>
                                    </label>
                                    <select v-model="formCaissier.statut"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition bg-white"
                                        required>
                                        <option value="actif">✅ Actif</option>
                                        <option value="inactif">❌ Inactif</option>
                                        <option value="suspendu">⏸️ Suspendu</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <span class="flex items-center">💰 Limite journalière</span>
                                    </label>
                                    <div class="relative">
                                        <input type="number" v-model="formCaissier.limite_journaliere"
                                            class="w-full px-4 py-3 pr-16 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition"
                                            min="0" step="1" placeholder="0" />
                                        <span class="absolute right-4 top-3 text-gray-500 font-medium">FCFA</span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">Laisser 0 pour aucune limite</p>
                                </div>
                            </div>
                        </div>

                        <!-- Section 4: Notes additionnelles -->
                        <div class="mb-6">
                            <div class="flex items-center mb-4">
                                <div class="bg-purple-100 p-2 rounded-lg mr-3">
                                    <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-gray-800">Notes et remarques</h4>
                            </div>
                            <div class="bg-gray-50 p-4 rounded-xl">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    <span class="flex items-center">📝 Notes</span>
                                </label>
                                <textarea v-model="formCaissier.notes" rows="3"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition"
                                    placeholder="Ajoutez des remarques ou informations complémentaires..."></textarea>
                            </div>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                            <button type="button" @click="fermerModalCaissier"
                                class="px-6 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-lg transition-colors flex items-center space-x-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                <span>Annuler</span>
                            </button>
                            <button type="submit"
                                class="px-6 py-3 bg-gradient-to-r from-purple-600 to-purple-700 hover:from-purple-700 hover:to-purple-800 text-white font-medium rounded-lg transition-all shadow-lg hover:shadow-xl flex items-center space-x-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>{{ modeEdition ? '✏️ Modifier' : '➕ Enregistrer' }} le caissier</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </transition>

        <!-- Modal de confirmation de suppression -->
        <transition name="modal">
            <div v-if="modalConfirmationOuvert"
                class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[60] p-4"
                @click.self="annulerSuppression">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md transform transition-all">
                    <!-- En-tête de la modal -->
                    <div class="bg-gradient-to-r from-red-600 to-red-700 px-6 py-5 rounded-t-2xl">
                        <div class="flex items-center space-x-3">
                            <div class="bg-white bg-opacity-20 p-2 rounded-lg">
                                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-white">Confirmer la suppression</h3>
                            </div>
                        </div>
                    </div>

                    <!-- Corps de la modal -->
                    <div class="p-6">
                        <div class="mb-6">
                            <p class="text-gray-700 text-base mb-4">
                                Êtes-vous sûr de vouloir supprimer ce caissier ?
                            </p>
                            <div v-if="caissierASupprimer" class="bg-red-50 border border-red-200 rounded-lg p-4">
                                <div class="flex items-center space-x-3">
                                    <div class="flex-shrink-0 h-12 w-12">
                                        <div class="h-12 w-12 rounded-full bg-red-100 flex items-center justify-center">
                                            <span class="text-red-600 font-semibold text-lg">{{ caissierASupprimer.initials }}</span>
                                        </div>
                                    </div>
                                    <div class="flex-1">
                                        <div class="text-base font-semibold text-gray-900">
                                            {{ caissierASupprimer.nom_complet }}
                                        </div>
                                        <div class="text-sm text-gray-600">{{ caissierASupprimer.email }}</div>
                                        <div class="text-sm text-gray-600">{{ caissierASupprimer.agence }}</div>
                                    </div>
                                </div>
                            </div>
                            <p class="text-red-600 text-sm mt-4 font-medium">
                                ⚠️ Cette action est irréversible !
                            </p>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="flex justify-end space-x-3">
                            <button type="button" @click="annulerSuppression"
                                class="px-6 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-lg transition-colors flex items-center space-x-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                <span>Annuler</span>
                            </button>
                            <button type="button" @click="confirmerSuppression"
                                class="px-6 py-3 bg-gradient-to-r from-red-600 to-red-700 hover:from-red-700 hover:to-red-800 text-white font-medium rounded-lg transition-all shadow-lg hover:shadow-xl flex items-center space-x-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                                <span>🗑️ Supprimer définitivement</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </transition>

        <!-- Notification Toast -->
        <transition name="notification">
            <div v-if="notification.visible"
                :class="[
                    'fixed top-4 right-4 z-[70] px-6 py-4 rounded-lg shadow-2xl flex items-center space-x-3 min-w-[300px] max-w-md',
                    notification.type === 'success' ? 'bg-green-500 text-white' : '',
                    notification.type === 'error' ? 'bg-red-500 text-white' : '',
                    notification.type === 'warning' ? 'bg-amber-500 text-white' : '',
                    notification.type === 'info' ? 'bg-blue-500 text-white' : ''
                ]">
                <div class="flex-shrink-0">
                    <svg v-if="notification.type === 'success'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <svg v-else-if="notification.type === 'error'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    <svg v-else-if="notification.type === 'warning'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <svg v-else class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="flex-1 font-medium">{{ notification.message }}</div>
                <button @click="notification.visible = false" class="flex-shrink-0 hover:opacity-75 transition-opacity">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </transition>

        <!-- Modal de réinitialisation de mot de passe -->
        <PasswordResetModal
            :show="showPasswordModal"
            :user="currentUserForPassword"
            user-type="caissier"
            @close="showPasswordModal = false"
            @success="handlePasswordSuccess"
        />

        <!-- Modal de détails du caissier -->
        <transition name="modal">
            <div v-if="modalDetailsOuvert"
                class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4"
                @click.self="fermerModalDetails">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl max-h-[90vh] overflow-y-auto transform transition-all">
                    <!-- En-tête du modal -->
                    <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-5 rounded-t-2xl">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="bg-white bg-opacity-20 p-2 rounded-lg">
                                    <span class="text-3xl">👁️</span>
                                </div>
                                <div>
                                    <h3 class="text-2xl font-bold text-white">
                                        Détails du caissier
                                    </h3>
                                    <p class="text-blue-100 text-sm mt-1">
                                        Informations complètes du caissier
                                    </p>
                                </div>
                            </div>
                            <button @click="fermerModalDetails"
                                class="text-white hover:bg-white hover:bg-opacity-20 p-2 rounded-lg transition-colors">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Corps du modal -->
                    <div class="p-6" v-if="caissierDetails">
                        <!-- Section 1: Identité -->
                        <div class="mb-6">
                            <div class="flex items-center mb-4">
                                <div class="bg-blue-100 p-2 rounded-lg mr-3">
                                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-gray-800">Identité</h4>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50 p-4 rounded-xl">
                                <div>
                                    <label class="block text-sm font-medium text-gray-500 mb-1">👤 Nom</label>
                                    <div class="text-base font-semibold text-gray-900">{{ caissierDetails.nom }}</div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-500 mb-1">👤 Prénom</label>
                                    <div class="text-base font-semibold text-gray-900">{{ caissierDetails.prenom }}</div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-500 mb-1">🏷️ Matricule</label>
                                    <div class="text-base text-gray-900">{{ caissierDetails.matricule || 'Non défini' }}</div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-500 mb-1">📅 Date d'affectation</label>
                                    <div class="text-base text-gray-900">{{ caissierDetails.date_affectation_formatee || caissierDetails.date_affectation || 'Non définie' }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Section 2: Contact -->
                        <div class="mb-6">
                            <div class="flex items-center mb-4">
                                <div class="bg-green-100 p-2 rounded-lg mr-3">
                                    <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-gray-800">Informations de contact</h4>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50 p-4 rounded-xl">
                                <div>
                                    <label class="block text-sm font-medium text-gray-500 mb-1">📧 Email</label>
                                    <div class="text-base text-gray-900">{{ caissierDetails.email || 'Non défini' }}</div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-500 mb-1">📞 Téléphone</label>
                                    <div class="text-base text-gray-900">{{ caissierDetails.telephone || 'Non défini' }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Section 3: Affectation et Rôle -->
                        <div class="mb-6">
                            <div class="flex items-center mb-4">
                                <div class="bg-orange-100 p-2 rounded-lg mr-3">
                                    <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-gray-800">Affectation et Rôle</h4>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50 p-4 rounded-xl">
                                <div>
                                    <label class="block text-sm font-medium text-gray-500 mb-1">🏢 Agence</label>
                                    <div class="text-base font-semibold text-gray-900">{{ caissierDetails.agence || 'Non définie' }}</div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-500 mb-1">🎭 Rôle</label>
                                    <span :class="getRoleClass(caissierDetails.role)"
                                        class="px-3 py-1 text-sm font-medium rounded-full inline-block">
                                        {{ caissierDetails.role }}
                                    </span>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-500 mb-1">📊 Statut</label>
                                    <span :class="getStatutClass(caissierDetails.statut)"
                                        class="px-3 py-1 text-sm font-medium rounded-full inline-block">
                                        {{ caissierDetails.statut }}
                                    </span>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-500 mb-1">💰 Limite journalière</label>
                                    <div class="text-base font-semibold text-gray-900">{{ caissierDetails.limite || '0 FCFA' }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Section 4: Notes additionnelles -->
                        <div class="mb-6" v-if="caissierDetails.notes">
                            <div class="flex items-center mb-4">
                                <div class="bg-purple-100 p-2 rounded-lg mr-3">
                                    <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </div>
                                <h4 class="text-lg font-semibold text-gray-800">Notes et remarques</h4>
                            </div>
                            <div class="bg-gray-50 p-4 rounded-xl">
                                <div class="text-base text-gray-700 whitespace-pre-wrap">{{ caissierDetails.notes }}</div>
                            </div>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                            <button type="button" @click="fermerModalDetails"
                                class="px-6 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-lg transition-colors flex items-center space-x-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                <span>Fermer</span>
                            </button>
                            <button type="button" @click="editerCaissier(caissierDetails); fermerModalDetails()"
                                class="px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-medium rounded-lg transition-all shadow-lg hover:shadow-xl flex items-center space-x-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                                <span>✏️ Modifier</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </transition>
    </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted, watch } from 'vue'
import axiosInstance from '@/lib/axios'
import PasswordResetModal from '../shared/PasswordResetModal.vue'

// État réactif
const ongletActif = ref('caissiers')
const modalCaissierOuvert = ref(false)
const modeEdition = ref(false)
const notification = ref({ visible: false, message: '', type: 'success' })
const modalConfirmationOuvert = ref(false)
const caissierASupprimer = ref(null)
const modalDetailsOuvert = ref(false)
const caissierDetails = ref(null)

// Variables pour la gestion des mots de passe
const showPasswordModal = ref(false)
const currentUserForPassword = ref(null)

// Données
const caissiers = ref([])
const ordonnateurs = ref([])
const agences = ref([])
const hierarchie = ref([])

// Filtres
const filtres = reactive({
    recherche: '',
    statut: '',
    agence_id: '',
    role: ''
})

// Statistiques
const stats = reactive({
    total_caissiers: 0,
    caissiers_actifs: 0,
    ordonnateurs: 0,
    caisses_associees: 0
})

// Formulaires
const formCaissier = reactive({
    id: null,
    nom: '',
    prenom: '',
    email: '',
    telephone: '',
    matricule: '',
    agence_id: '',
    statut: 'actif',
    role: 'caissier',
    limite_journaliere: 0,
    date_affectation: new Date().toISOString().split('T')[0],
    notes: ''
})

// Méthodes
const getRoleClass = (role: string) => {
    switch (role) {
        case 'caissier':
            return 'bg-blue-100 text-blue-800'
        case 'superviseur':
            return 'bg-green-100 text-green-800'
        case 'chef_caisse':
            return 'bg-purple-100 text-purple-800'
        default:
            return 'bg-gray-100 text-gray-800'
    }
}

const getStatutClass = (statut: string) => {
    switch (statut) {
        case 'actif':
            return 'bg-green-100 text-green-800'
        case 'inactif':
            return 'bg-red-100 text-red-800'
        case 'suspendu':
            return 'bg-yellow-100 text-yellow-800'
        default:
            return 'bg-gray-100 text-gray-800'
    }
}

const getNiveauClass = (niveau: string) => {
    switch (niveau) {
        case 'niveau_1':
            return 'bg-red-100 text-red-800'
        case 'niveau_2':
            return 'bg-orange-100 text-orange-800'
        case 'niveau_3':
            return 'bg-yellow-100 text-yellow-800'
        default:
            return 'bg-gray-100 text-gray-800'
    }
}

// Fonction utilitaire pour convertir une date en format yyyy-MM-dd pour les inputs HTML5
const formatDateForInput = (dateString: string | null | undefined): string => {
    if (!dateString) return ''
    
    // Si c'est déjà au format yyyy-MM-dd, le retourner tel quel
    if (/^\d{4}-\d{2}-\d{2}$/.test(dateString)) {
        return dateString
    }
    
    // Si c'est au format dd/MM/yyyy, le convertir
    if (/^\d{2}\/\d{2}\/\d{4}$/.test(dateString)) {
        const [day, month, year] = dateString.split('/')
        return `${year}-${month}-${day}`
    }
    
    // Si c'est une date ISO ou autre format, essayer de la parser
    try {
        const date = new Date(dateString)
        if (!isNaN(date.getTime())) {
            return date.toISOString().split('T')[0]
        }
    } catch (e) {
        // Ignorer les erreurs de parsing
    }
    
    return ''
}

const ouvrirModalCaissier = (caissier = null) => {
    if (caissier) {
        Object.assign(formCaissier, {
            id: caissier.id,
            nom: caissier.nom,
            prenom: caissier.prenom,
            email: caissier.email,
            telephone: caissier.telephone,
            matricule: caissier.matricule,
            agence_id: caissier.agence_id,
            statut: caissier.statut,
            role: caissier.role,
            limite_journaliere: caissier.limite_journaliere,
            date_affectation: formatDateForInput(caissier.date_affectation),
            notes: caissier.notes
        })
        modeEdition.value = true
    } else {
        Object.assign(formCaissier, {
            id: null,
            nom: '',
            prenom: '',
            email: '',
            telephone: '',
            matricule: '',
            agence_id: '',
            statut: 'actif',
            role: 'caissier',
            limite_journaliere: 0,
            date_affectation: new Date().toISOString().split('T')[0],
            notes: ''
        })
        modeEdition.value = false
    }
    modalCaissierOuvert.value = true
}

const fermerModalCaissier = () => {
    modalCaissierOuvert.value = false
    modeEdition.value = false
}

const afficherNotification = (message: string, type: 'success' | 'error' | 'warning' | 'info' = 'success') => {
    notification.value = { visible: true, message, type }
    setTimeout(() => {
        notification.value.visible = false
    }, 3000)
}

const sauvegarderCaissier = async () => {
    try {
        if (modeEdition.value) {
            await axiosInstance.put(`/caissiers/${formCaissier.id}`, formCaissier)
        } else {
            await axiosInstance.post('/caissiers', formCaissier)
        }
        fermerModalCaissier()
        await chargerDonnees()
        afficherNotification(
            modeEdition.value ? '✅ Caissier modifié avec succès!' : '✅ Caissier enregistré avec succès!',
            'success'
        )
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error)
        afficherNotification('❌ Erreur lors de la sauvegarde du caissier', 'error')
    }
}

const editerCaissier = (caissier: any) => {
    ouvrirModalCaissier(caissier)
}

const voirDetails = (caissier: any) => {
    caissierDetails.value = caissier
    modalDetailsOuvert.value = true
}

const fermerModalDetails = () => {
    modalDetailsOuvert.value = false
    caissierDetails.value = null
}

const suspendreCaissier = async (caissier: any) => {
    try {
        await axiosInstance.put(`/caissiers/${caissier.id}/suspendre`)
        await chargerDonnees()
        afficherNotification('⏸️ Caissier suspendu avec succès!', 'warning')
    } catch (error) {
        console.error('Erreur lors de la suspension:', error)
        afficherNotification('❌ Erreur lors de la suspension', 'error')
    }
}

const supprimerCaissier = (caissier: any) => {
    caissierASupprimer.value = caissier
    modalConfirmationOuvert.value = true
}

const confirmerSuppression = async () => {
    if (!caissierASupprimer.value) return

    try {
        await axiosInstance.delete(`/caissiers/${caissierASupprimer.value.id}`)
        modalConfirmationOuvert.value = false
        caissierASupprimer.value = null
        await chargerDonnees()
        afficherNotification('🗑️ Caissier supprimé avec succès!', 'success')
    } catch (error) {
        console.error('Erreur lors de la suppression:', error)
        afficherNotification('❌ Erreur lors de la suppression du caissier', 'error')
    }
}

const annulerSuppression = () => {
    modalConfirmationOuvert.value = false
    caissierASupprimer.value = null
}

const ouvrirModalOrdonnateur = () => {
    console.log('Ouvrir modal ordonnateur')
    // Ici on ouvrirait la modal pour les ordonnateurs
}

const editerOrdonnateur = (ordonnateur: any) => {
    console.log('Éditer ordonnateur:', ordonnateur)
}

const voirDetailsOrdonnateur = (ordonnateur: any) => {
    console.log('Voir détails ordonnateur:', ordonnateur)
}

const gererPermissions = (ordonnateur: any) => {
    console.log('Gérer permissions:', ordonnateur)
}

const exporterHierarchie = async () => {
    try {
        console.log('Export de la hiérarchie')
        afficherNotification('📄 Export en cours...', 'info')
    } catch (error) {
        console.error('Erreur lors de l\'export:', error)
        afficherNotification('❌ Erreur lors de l\'export', 'error')
    }
}

const imprimerHierarchie = async () => {
    try {
        console.log('Impression de la hiérarchie')
        afficherNotification('🖨️ Impression en cours...', 'info')
    } catch (error) {
        console.error('Erreur lors de l\'impression:', error)
        afficherNotification('❌ Erreur lors de l\'impression', 'error')
    }
}

const chargerDonnees = async () => {
    try {
        // Charger les caissiers avec filtres
        const params = new URLSearchParams()
        if (filtres.recherche) params.append('recherche', filtres.recherche)
        if (filtres.statut) params.append('statut', filtres.statut)
        if (filtres.agence_id) params.append('agence_id', filtres.agence_id)
        if (filtres.role) params.append('role', filtres.role)

        const caissiersRes = await axiosInstance.get(`/caissiers?${params.toString()}`)
        caissiers.value = caissiersRes.data

        // Charger les agences
        const agencesRes = await axiosInstance.get('/agences')
        agences.value = agencesRes.data

        // Charger les statistiques
        const statsRes = await axiosInstance.get('/caissiers/statistiques')
        Object.assign(stats, statsRes.data)

    } catch (error) {
        console.error('Erreur lors du chargement des données:', error)
        afficherNotification('❌ Erreur lors du chargement des données', 'error')
    }
}

// Méthodes pour la gestion des mots de passe
const ouvrirModalMotDePasse = (caissier) => {
    currentUserForPassword.value = caissier
    showPasswordModal.value = true
}

const handlePasswordSuccess = (data) => {
    alert(`✅ Mot de passe réinitialisé avec succès pour ${data.user.name}\n\nNouveau mot de passe : ${data.password}\n\n(Le mot de passe a été copié dans le presse-papier)`)
    showPasswordModal.value = false
}

// Watcher pour rendre les filtres automatiques
watch(filtres, () => {
    chargerDonnees()
}, { deep: true })

// Chargement initial
onMounted(async () => {
    await chargerDonnees()
})
</script>

<style module>
.input {
    @apply w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500;
}

/* Animation du modal */
.modal-enter-active,
.modal-leave-active {
    transition: opacity 0.3s ease;
}

.modal-enter-active .bg-white,
.modal-leave-active .bg-white {
    transition: transform 0.3s ease, opacity 0.3s ease;
}

.modal-enter-from,
.modal-leave-to {
    opacity: 0;
}

.modal-enter-from .bg-white,
.modal-leave-to .bg-white {
    transform: scale(0.95);
    opacity: 0;
}

.modal-enter-to .bg-white,
.modal-leave-from .bg-white {
    transform: scale(1);
    opacity: 1;
}

/* Animation des notifications */
.notification-enter-active {
    animation: slideInRight 0.4s ease-out;
}

.notification-leave-active {
    animation: slideOutRight 0.3s ease-in;
}

@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@keyframes slideOutRight {
    from {
        transform: translateX(0);
        opacity: 1;
    }
    to {
        transform: translateX(100%);
        opacity: 0;
    }
}
</style>
