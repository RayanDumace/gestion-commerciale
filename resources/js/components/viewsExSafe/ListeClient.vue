<template>
    <div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-50 p-6">
        <!-- En-tête avec titre et actions -->
        <div class="mb-8">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h1 class="mb-2 text-3xl font-bold" :class="isConsultationMode ? 'text-blue-800' : isActionMode ? 'text-orange-800' : isCreateMode ? 'text-green-700' : 'text-gray-800'">
                        {{ isConsultationMode ? '📋 Consultation des Clients' : isActionMode ? '⚙️ Actions sur les Clients' : isCreateMode ? '➕ Créer des Clients' : '👥 Gestion des Clients' }}
                    </h1>
                    <p v-if="isConsultationMode || isActionMode || isCreateMode" class="mt-1 text-sm text-gray-600">
                        {{ isConsultationMode ? 'Consultez les informations détaillées des clients, leurs statuts et historiques' : isActionMode ? 'Effectuez des actions sur les clients : modifier, supprimer, etc.' : isCreateMode ? 'Créez de nouveaux clients. Par défaut, seuls les clients créés aujourd\'hui sont affichés.' : 'Gérez vos clients et leurs informations comptables' }}
                    </p>
                    <p v-else class="text-gray-600">Gérez vos clients et leurs informations comptables</p>
                </div>

                <div class="flex items-center gap-4">
                    <!-- Boutons d'export -->
                    <div class="flex gap-2">
                        <button
                            @click="exporter('pdf')"
                            class="flex items-center gap-2 rounded-lg bg-red-500 px-4 py-2 text-white shadow-md transition-all duration-200 hover:bg-red-600"
                        >
                            <span>📄</span> PDF
                        </button>
                        <button
                            @click="exporter('csv')"
                            class="flex items-center gap-2 rounded-lg bg-blue-500 px-4 py-2 text-white shadow-md transition-all duration-200 hover:bg-blue-600"
                        >
                            <span>📊</span> CSV
                        </button>
                        <button
                            @click="exporter('txt')"
                            class="flex items-center gap-2 rounded-lg bg-gray-700 px-4 py-2 text-white shadow-md transition-all duration-200 hover:bg-gray-800"
                        >
                            <span>📝</span> TXT
                        </button>
                    </div>

                    <!-- Bouton nouveau client -->
                    <button
                        v-if="isCreateMode || (!isConsultationMode && !isActionMode)"
                        @click="ouvrirFormulaire('add')"
                        class="flex items-center gap-2 rounded-lg bg-green-500 px-6 py-3 font-semibold text-white shadow-lg transition-all duration-200 hover:bg-green-600"
                    >
                        <span>➕</span> Nouveau Client
                    </button>
                </div>
            </div>

            <!-- Statistiques rapides -->
            <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-5">
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Clients</p>
                            <p class="text-2xl font-bold text-blue-600">{{ clients.length }}</p>
                        </div>
                        <span class="text-3xl">👥</span>
                    </div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Taxables</p>
                            <p class="text-2xl font-bold text-green-600">{{ clients.filter((c) => c.categorie === 'taxable').length }}</p>
                        </div>
                        <span class="text-3xl">💰</span>
                    </div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Exonérés</p>
                            <p class="text-2xl font-bold text-purple-600">{{ clients.filter((c) => c.categorie === 'exonere').length }}</p>
                        </div>
                        <span class="text-3xl">🔓</span>
                    </div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Export</p>
                            <p class="text-2xl font-bold text-orange-600">{{ clients.filter((c) => c.categorie === 'export').length }}</p>
                        </div>
                        <span class="text-3xl">🌍</span>
                    </div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Autres</p>
                            <p class="text-2xl font-bold text-indigo-600">{{ clients.filter((c) => c.categorie === 'autre').length }}</p>
                        </div>
                        <span class="text-3xl">🏷️</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mb-6 rounded-xl border border-gray-200 bg-white p-6 shadow-md">
            <h3 class="mb-4 text-lg font-semibold text-gray-800">🔍 Filtres de recherche</h3>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <!-- Filtre par nom -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Nom</label>
                    <input
                        v-model="filtres.nom"
                        type="text"
                        placeholder="Rechercher par nom..."
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        @input="filtrerClients"
                    />
                </div>

                <!-- Filtre par type -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Type</label>
                    <select
                        v-model="filtres.type"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        @change="filtrerClients"
                    >
                        <option value="">Tous les types</option>
                        <option value="societe">🏢 Société</option>
                        <option value="commercial">👨‍💼 Commercial</option>
                        <option value="comptoire">🏪 Comptoire</option>
                    </select>
                </div>

                <!-- Filtre par catégorie -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Catégorie</label>
                    <select
                        v-model="filtres.categorie"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        @change="filtrerClients"
                    >
                        <option value="">Toutes les catégories</option>
                        <option value="taxable">💰 Taxable</option>
                        <option value="exonere">🔓 Exonéré</option>
                        <option value="export">🌍 Export</option>
                        <option value="autre">🏷️ Autre</option>
                    </select>
                </div>

                <!-- Filtre par code comptable -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Code Comptable</label>
                    <input
                        v-model="filtres.code"
                        type="text"
                        placeholder="Ex: 41111, 41112..."
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        @input="filtrerClients"
                    />
                </div>

                <!-- Filtre par TVA -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">TVA</label>
                    <select
                        v-model="filtres.tva"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        @change="filtrerClients"
                    >
                        <option value="">Tous les taux</option>
                        <option v-for="tva in tauxTva" :key="tva.id" :value="tva.id">{{ tva.libelle }} - {{ tva.taux_tva }}%</option>
                    </select>
                </div>

                <!-- Filtre par précompte -->
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Précompte</label>
                    <select
                        v-model="filtres.precompte"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        @change="filtrerClients"
                    >
                        <option value="">Tous les taux</option>
                        <option v-for="precompte in tauxPrecomptes" :key="precompte.id" :value="precompte.id">
                            {{ precompte.libelle }} - {{ precompte.taux_precompte }}%
                        </option>
                    </select>
                </div>

                <!-- Filtre par date de création -->
                <div v-if="!isCreateMode">
                    <label class="mb-2 block text-sm font-medium text-gray-700">Date de création</label>
                    <input
                        v-model="filtres.date_creation"
                        type="date"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                        @change="filtrerClients"
                    />
                </div>

                <!-- Bouton de réinitialisation -->
                <div class="flex items-end">
                    <button
                        @click="reinitialiserFiltres"
                        class="w-full rounded-lg bg-gray-500 px-4 py-2 text-white transition-colors hover:bg-gray-600"
                    >
                        🔄 Réinitialiser
                    </button>
                </div>
            </div>

            <!-- Case à cocher "Afficher tous" pour le mode Créer -->
            <div v-if="isCreateMode" class="mt-4 flex items-center">
                <label class="flex items-center gap-2">
                    <input
                        v-model="filtres.afficher_tous"
                        type="checkbox"
                        @change="handleAfficherTousChange"
                        class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                    />
                    <span class="text-sm font-medium text-gray-700">Afficher tous les clients</span>
                </label>
            </div>
        </div>

        <!-- Tableau des clients -->
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white">
                        <tr>
                            <th class="px-6 py-4 text-left font-semibold">Code</th>
                            <th class="px-6 py-4 text-left font-semibold">Nom</th>
                            <th class="px-6 py-4 text-left font-semibold">Type</th>
                            <th class="px-6 py-4 text-left font-semibold">Catégorie</th>
                            <th class="px-6 py-4 text-left font-semibold">TVA</th>
                            <th class="px-6 py-4 text-left font-semibold">Précompte</th>
                            <th class="px-6 py-4 text-left font-semibold">Délai échéance</th>
                            <th class="px-6 py-4 text-left font-semibold">Export</th>
                            <!-- <th class="px-6 py-4 text-left font-semibold">Téléphone</th> -->
                            <!-- <th class="px-6 py-4 text-left font-semibold">Adresse</th> -->
                            <th class="px-6 py-4 text-center font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr v-for="client in clientsFiltres" :key="client.id" class="transition-colors duration-200 hover:bg-blue-50">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-sm font-bold text-blue-600">{{ client.code || 'N/A' }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div>
                                    <div class="font-semibold text-gray-800">{{ client.nom }}</div>
                                    <div v-if="client.abrege" class="text-sm text-gray-500">{{ client.abrege }}</div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span :class="getTypeBadgeClass(client.type)" class="rounded-full px-3 py-1 text-xs font-medium">
                                    {{ getTypeLabel(client.type) }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div v-if="client.categorie" class="text-sm text-gray-700">
                                    {{ client.categorie }}
                                </div>
                                <div v-else class="text-sm text-gray-400">Non définie</div>
                            </td>
                            <td class="px-6 py-4">
                                <div v-if="client.taux_tva" class="flex items-center gap-2">
                                    <span class="font-bold text-green-600">📊</span>
                                    <span class="font-medium text-green-700">{{ client.taux_tva.taux_tva }}%</span>
                                    <!-- <span class="text-xs text-gray-500">({{ client.taux_tva.libelle }})</span> -->
                                </div>
                                <div v-else class="text-sm text-red-500">
                                    <span>⚠️ Non défini</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div v-if="client.taux_precompte" class="flex items-center gap-2">
                                    <span class="font-bold text-purple-600">🏛️</span>
                                    <span class="font-medium text-purple-700">{{ client.taux_precompte.taux_precompte }}%</span>
                                    <!-- <span class="text-xs text-gray-500">({{ client.taux_precompte.libelle }})</span> -->
                                </div>
                                <div v-else class="text-sm text-gray-500">
                                    <span>Non défini</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-indigo-600">⏰</span>
                                    <span class="font-medium text-indigo-700">{{ client.delai_echeance || 30 }} jours</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div v-if="client.is_export" class="flex items-center gap-2">
                                    <span class="font-bold text-orange-600">🌍</span>
                                    <span class="font-medium text-orange-700">Export</span>
                                    <span class="text-xs text-gray-500">(Exonéré)</span>
                                </div>
                                <div v-else class="text-sm text-gray-500">
                                    <span>Local</span>
                                </div>
                            </td>
                            <!-- <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <span>📞</span>
                                    <span class="font-medium">{{ client.telephone }}</span>
                                </div>
                            </td> -->
                            <!-- <td class="px-6 py-4">
                                <div class="max-w-xs truncate text-sm text-gray-600">
                                    {{ client.adresse || 'Non renseignée' }}
                                </div>
                            </td> -->
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    <!-- Bouton Voir pour tous les modes -->
                                    <button
                                        @click="voirDetails(client)"
                                        class="flex items-center gap-1 rounded-lg bg-purple-500 px-3 py-1 text-sm text-white transition-colors duration-200 hover:bg-purple-600"
                                        :title="isConsultationMode ? 'Voir les détails' : 'Voir les détails'"
                                    >
                                        <span>👁️</span>
                                        <span v-if="isConsultationMode">Voir</span>
                                    </button>
                                    <!-- Boutons Modifier et Supprimer (cachés en mode Consultation) -->
                                    <button
                                        v-if="!isConsultationMode"
                                        @click="ouvrirFormulaire('edition', client)"
                                        class="flex items-center gap-1 rounded-lg bg-blue-500 px-3 py-1 text-sm text-white transition-colors duration-200 hover:bg-blue-600"
                                        title="Modifier"
                                    >
                                        <span>✏️</span>
                                        <span v-if="isActionMode">Modifier</span>
                                    </button>
                                    <button
                                        v-if="!isConsultationMode"
                                        @click="supprimerClient(client.id)"
                                        class="flex items-center gap-1 rounded-lg bg-red-500 px-3 py-1 text-sm text-white transition-colors duration-200 hover:bg-red-600"
                                        title="Supprimer"
                                    >
                                        <span>🗑️</span>
                                        <span v-if="isActionMode">Supprimer</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Détails Client (Mode Consultation) -->
        <div v-if="showDetailsModal && selectedClient && isConsultationMode" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
            <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                <!-- Header -->
                <div class="sticky top-0 rounded-t-2xl bg-gradient-to-r from-blue-600 to-indigo-600 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <h2 class="text-2xl font-bold">📋 Détails du Client</h2>
                        <button @click="showDetailsModal = false" class="text-2xl text-white hover:text-gray-200">✕</button>
                    </div>
                </div>

                <!-- Contenu -->
                <div v-if="selectedClient" class="space-y-6 p-6">
                    <!-- Informations principales -->
                    <div class="rounded-xl border border-blue-200 bg-blue-50 p-5">
                        <h3 class="mb-4 text-lg font-semibold text-blue-800">👤 Informations Principales</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Code Comptable</label>
                                <p class="rounded-lg border bg-white p-2 font-mono text-sm font-bold text-blue-600">{{ selectedClient.code || 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Nom</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ selectedClient.nom || 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Abrégé</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ selectedClient.abrege || 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Type</label>
                                <span :class="getTypeBadgeClass(selectedClient.type)" class="inline-block rounded-full px-3 py-1 text-sm font-medium">
                                    {{ getTypeLabel(selectedClient.type) }}
                                </span>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Catégorie</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ selectedClient.categorie || 'Non définie' }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Téléphone</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ selectedClient.telephone || 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Email</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ selectedClient.email || 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">NUI</label>
                                <p class="rounded-lg border bg-white p-2 text-sm font-mono">{{ selectedClient.nui || 'N/A' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Informations financières -->
                    <div class="rounded-xl border border-green-200 bg-green-50 p-5">
                        <h3 class="mb-4 text-lg font-semibold text-green-800">💰 Informations Financières</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Remise</label>
                                <p class="rounded-lg border bg-white p-2 text-sm font-semibold text-green-600">{{ selectedClient.remise || 0 }}%</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Taux TVA</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">
                                    {{ selectedClient.taux_tva ? `${selectedClient.taux_tva.taux_tva}% (${selectedClient.taux_tva.libelle})` : 'N/A' }}
                                </p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Taux Précompte</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">
                                    {{ selectedClient.taux_precompte ? `${selectedClient.taux_precompte.taux_precompte}% (${selectedClient.taux_precompte.libelle})` : 'N/A' }}
                                </p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Délai échéance</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ selectedClient.delai_echeance || 30 }} jours</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Solde initial</label>
                                <p class="rounded-lg border bg-white p-2 text-sm font-semibold">{{ formatMontant(selectedClient.solde || 0) }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Crédit autorisé</label>
                                <p class="rounded-lg border bg-white p-2 text-sm font-semibold">{{ formatMontant(selectedClient.credit || 0) }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Plafond crédit</label>
                                <p class="rounded-lg border bg-white p-2 text-sm font-semibold">{{ formatMontant(selectedClient.plafond_credit || 0) }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Export</label>
                                <span :class="selectedClient.is_export ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-800'" class="inline-block rounded-full px-3 py-1 text-sm font-medium">
                                    {{ selectedClient.is_export ? '🌍 Export' : 'Local' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Adresse -->
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-5">
                        <h3 class="mb-4 text-lg font-semibold text-gray-800">📍 Adresse</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="col-span-2">
                                <label class="mb-1 block text-sm font-medium text-gray-700">Adresse</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ selectedClient.adresse || 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Ville</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ selectedClient.ville?.nom || 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">BP</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ selectedClient.bp || 'N/A' }}</p>
                            </div>
                            <div class="col-span-2">
                                <label class="mb-1 block text-sm font-medium text-gray-700">Lieu de livraison</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ selectedClient.lieu_de_livraison || 'N/A' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Autres informations -->
                    <div class="rounded-xl border border-purple-200 bg-purple-50 p-5">
                        <h3 class="mb-4 text-lg font-semibold text-purple-800">📝 Autres Informations</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Commercial assigné</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ selectedClient.commercial || 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Transporteur</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ selectedClient.transporteur || 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Mode de livraison</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ selectedClient.mode_livraison || 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Catégorie comptable</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ selectedClient.categorie_comptable || 'N/A' }}</p>
                            </div>
                            <div class="col-span-2">
                                <label class="mb-1 block text-sm font-medium text-gray-700">Info libre facture</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ selectedClient.info_libre_facture || 'N/A' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Traçabilité -->
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-5">
                        <h3 class="mb-4 text-lg font-semibold text-gray-800">🔄 Traçabilité</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Créé le</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ formatDate(selectedClient.created_at) || 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Modifié le</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ formatDate(selectedClient.updated_at) || 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Créé par</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ selectedClient.created_by_name || selectedClient.created_by?.name || 'Non disponible' }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Modifié par</label>
                                <p class="rounded-lg border bg-white p-2 text-sm">{{ selectedClient.updated_by_name || selectedClient.updated_by?.name || 'Non disponible' }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                    <!-- Boutons d'action -->
                <div class="flex justify-end gap-3 border-t border-gray-200 p-6">
                    <button
                        @click="showDetailsModal = false"
                        class="rounded-lg bg-gray-300 px-6 py-2 font-medium text-gray-700 transition-all duration-200 hover:bg-gray-400"
                    >
                        Fermer
                    </button>
                    <button
                        v-if="selectedClient"
                        @click="imprimerDetails(selectedClient)"
                        class="rounded-lg bg-gradient-to-r from-green-500 to-green-600 px-6 py-2 font-medium text-white shadow-lg transition-all duration-200 hover:from-green-600 hover:to-green-700"
                    >
                        🖨️ Imprimer
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal du formulaire (pas en mode consultation) -->
        <div v-if="showModal && !isConsultationMode" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
            <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                <!-- En-tête du modal -->
                <div class="sticky top-0 rounded-t-2xl bg-gradient-to-r from-blue-600 to-indigo-600 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <h2 class="flex items-center gap-3 text-2xl font-bold">
                            <span v-if="isConsultationMode">📋 Détails du Client</span>
                            <span v-else-if="formMode === 'add'">🆕 Nouveau client</span>
                            <span v-else>✏️ Modifier client</span>
                        </h2>
                        <button @click="fermerModal" class="text-2xl text-white hover:text-gray-200">✕</button>
                    </div>
                </div>

                <!-- Contenu du formulaire -->
                <div class="p-6">
                    <!-- Indicateur des champs obligatoires -->
                    <!-- <div class="mb-6 rounded-xl border border-yellow-200 bg-yellow-50 p-4">
                        <div class="mb-2 flex items-center gap-2">
                            <span class="font-bold text-yellow-600">⚠️</span>
                            <span class="font-medium text-yellow-800">Champs obligatoires</span>
                        </div>
                        <p class="text-sm text-yellow-700">
                            Les champs marqués d'un <span class="font-bold text-red-500">*</span> sont obligatoires pour créer un client.
                        </p>
                        <div class="mt-2 text-xs text-yellow-700">
                            <strong>Champs obligatoires :</strong> Nom, Téléphone, Adresse, Type, Référence, Taux de TVA, Délai d'échéance
                        </div>
                    </div> -->

                    <!-- Affichage du code comptable en mode édition -->
                    <div v-if="formMode === 'edition' && form.code" class="mb-6 rounded-xl border border-blue-200 bg-blue-50 p-4">
                        <div class="flex items-center gap-3">
                            <span class="font-bold text-blue-600">📊</span>
                            <div>
                                <div class="text-sm font-medium text-blue-600">Code Comptable Attribué</div>
                                <div class="font-mono text-lg font-bold text-blue-800">{{ form.code }}</div>
                            </div>
                        </div>
                    </div>

                    <form @submit.prevent="isConsultationMode ? null : enregistrer()" class="space-y-6">
                        <!-- Section Informations Principales -->
                        <div class="rounded-xl border border-gray-200 bg-white p-6">
                            <h3 class="mb-4 text-lg font-semibold text-gray-800">👤 Informations Principales</h3>
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700"> Nom <span class="font-bold text-red-500">*</span> </label>
                                    <input
                                        v-model="form.nom"
                                        type="text"
                                        required
                                        :disabled="isConsultationMode"
                                        :readonly="isConsultationMode"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                        :class="{ 'bg-gray-100 cursor-not-allowed': isConsultationMode }"
                                        placeholder="Nom complet du client"
                                    />
                                    <p class="mt-1 text-xs text-gray-500">Nom complet de l'entreprise ou du client</p>
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700"> Type <span class="font-bold text-red-500">*</span> </label>
                                    <select
                                        v-model="form.type"
                                        required
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                    >
                                        <option value="">Sélectionner un type</option>
                                        <option value="societe">🏢 Société</option>
                                        <option value="commercial">👨‍💼 Commercial</option>
                                        <option value="comptoire">🏪 Comptoire</option>
                                    </select>
                                    <p class="mt-1 text-xs text-gray-500">Type de client pour la catégorisation</p>
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">
                                        Téléphone <span class="font-bold text-red-500">*</span>
                                    </label>
                                    <input
                                        v-model="form.telephone"
                                        type="tel"
                                        required
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                        placeholder="Numéro de téléphone"
                                    />
                                    <p class="mt-1 text-xs text-gray-500">Numéro de contact principal</p>
                                </div>
                            </div>
                            <div class="mt-4 grid grid-cols-1 gap-6 md:grid-cols-3">
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Email</label>
                                    <input
                                        v-model="form.email"
                                        type="email"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                        placeholder="exemple@email.com"
                                    />
                                    <p class="mt-1 text-xs text-gray-500">Adresse email du client</p>
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations Complémentaires -->
                        <div class="rounded-xl border border-gray-200 bg-white p-6">
                            <h3 class="mb-4 text-lg font-semibold text-gray-800">📋 Informations Complémentaires</h3>
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Abrégé</label>
                                    <input
                                        v-model="form.abrege"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                        placeholder="Nom abrégé du client"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">
                                        NUI (Numéro Unique d'Identification) <span class="font-bold text-red-500">*</span>
                                    </label>
                                    <input
                                        v-model="form.nui"
                                        type="text"
                                        required
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                        placeholder="Numéro fiscal"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700"> RCC </label>
                                    <input
                                        v-model="form.rcc"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                        placeholder="Numéro de registre de commerce"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Commercial assigné</label>
                                    <select
                                        v-model="form.commercial"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                    >
                                        <option value="">-- Sélectionner un commercial --</option>
                                        <option v-for="commercial in commerciaux" :key="commercial.id" :value="commercial.nom_complet">
                                            {{ commercial.nom_complet }} ({{ commercial.zone_geographique || 'Zone non définie' }})
                                        </option>
                                    </select>
                                    <p class="mt-1 text-xs text-gray-500">Commercial responsable du client</p>
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Transporteur</label>
                                    <select
                                        v-model="form.transporteur"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                    >
                                        <option value="">-- Sélectionner un transporteur --</option>
                                        <option v-for="transporteur in transporteurs" :key="transporteur.id" :value="transporteur.nom">
                                            {{ transporteur.nom }} ({{ transporteur.type_vehicule || 'Véhicule non défini' }})
                                        </option>
                                    </select>
                                    <p class="mt-1 text-xs text-gray-500">Transporteur pour les livraisons</p>
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Mode de livraison</label>
                                    <input
                                        v-model="form.mode_livraison"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                        placeholder="Ex: Transport, Livraison directe"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Catégorie comptable</label>
                                    <input
                                        v-model="form.categorie_comptable"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                        placeholder="Catégorie pour la comptabilité"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations Financières -->
                        <div class="rounded-xl border border-green-200 bg-gradient-to-r from-green-50 to-blue-50 p-6">
                            <h3 class="mb-4 text-lg font-semibold text-green-800">💰 Informations Financières</h3>

                            <!-- Catégorie Client -->
                            <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 p-4">
                                <div class="mb-4 flex items-center gap-2">
                                    <span class="font-bold text-blue-600">🏷️</span>
                                    <span class="text-lg font-medium text-blue-800">Catégorie Client</span>
                                </div>

                                <div class="mb-4">
                                    <label class="mb-2 block font-medium text-blue-600">Catégorie</label>
                                    <select
                                        v-model="selectedCategorie"
                                        @change="gererCategorie"
                                        class="w-full rounded-xl border border-blue-300 px-4 py-3 text-sm shadow-sm transition-all duration-200 focus:border-blue-400 focus:ring-2 focus:ring-blue-400 focus:outline-none"
                                    >
                                        <option value="">-- Choisir une catégorie --</option>
                                        <option value="taxable">Taxable</option>
                                        <option value="exonere">Exonéré</option>
                                        <option value="export">Export</option>
                                        <option value="autre">Autre</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Taux de TVA -->
                            <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 p-4">
                                <div class="mb-4 flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-blue-600">📊</span>
                                        <span class="text-lg font-medium text-blue-800">Taux de TVA</span>
                                    </div>
                                    <span class="rounded-full bg-blue-100 px-2 py-1 text-xs text-blue-600">
                                        {{ tauxTva.length }} taux disponible(s)
                                    </span>
                                </div>

                                <!-- <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                                    <div
                                        v-for="tva in tauxTva"
                                        :key="tva.id"
                                        :class="[
                                            'cursor-pointer rounded-lg border p-3 transition-all duration-200 hover:shadow-md',
                                            form.taux_tva_id == tva.id
                                                ? 'border-green-300 bg-green-100 shadow-md'
                                                : 'border-blue-200 bg-white hover:bg-blue-50',
                                        ]"
                                        @click="selectTva(tva)"
                                    >
                                        <div class="mb-2 flex items-center justify-between">
                                            <div
                                                :class="form.taux_tva_id == tva.id ? 'text-green-800' : 'text-blue-800'"
                                                class="text-sm font-semibold"
                                            >
                                                {{ tva.libelle }}
                                            </div>
                                            <div v-if="form.taux_tva_id == tva.id" class="text-green-600">✅</div>
                                        </div>
                                        <div :class="form.taux_tva_id == tva.id ? 'text-green-700' : 'text-blue-600'" class="mb-1 text-lg font-bold">
                                            {{ tva.taux_tva }}%
                                        </div>
                                        <div :class="form.taux_tva_id == tva.id ? 'text-green-600' : 'text-blue-500'" class="text-xs">
                                            {{ getTypeTvaLabel(tva.type_tva) }}
                                        </div>
                                        <div class="mt-2 font-mono text-xs text-gray-500">Code: {{ tva.code }}</div>
                                    </div>
                                </div> -->

                                <!-- Sélection manuelle -->
                                <div class="mt-4">
                                    <label class="mb-2 block font-medium text-blue-600">
                                        Taux de TVA <span class="font-bold text-red-500">*</span>
                                    </label>
                                    <select
                                        v-model="form.taux_tva_id"
                                        :required="selectedCategorie === 'taxable' || selectedCategorie === 'autre'"
                                        :disabled="selectedCategorie === 'exonere' || selectedCategorie === 'export'"
                                        :class="[
                                            'w-full rounded-xl border px-4 py-3 text-sm shadow-sm transition-all duration-200 focus:outline-none',
                                            selectedCategorie === 'exonere' || selectedCategorie === 'export'
                                                ? 'cursor-not-allowed border-green-300 bg-green-100'
                                                : 'border-blue-300 focus:border-blue-400 focus:ring-2 focus:ring-blue-400',
                                        ]"
                                    >
                                        <option value="">-- Choisir un taux de TVA --</option>
                                        <option v-for="tva in tauxTva" :key="tva.id" :value="tva.id">
                                            {{ tva.libelle }} - {{ tva.taux_tva }}% ({{ getTypeTvaLabel(tva.type_tva) }})
                                        </option>
                                    </select>
                                    <p v-if="selectedCategorie === 'export'" class="mt-1 text-xs text-green-600">
                                        ✅ Client export - Exonéré de TVA (0%)
                                    </p>
                                    <p v-else-if="selectedCategorie === 'exonere'" class="mt-1 text-xs text-green-600">
                                        ✅ Client exonéré - Pas de TVA
                                    </p>
                                    <p
                                        v-else-if="selectedCategorie === 'taxable' || selectedCategorie === 'autre'"
                                        class="mt-1 text-xs text-blue-600"
                                    >
                                        Le taux de TVA est obligatoire pour les clients taxables et autres
                                    </p>
                                    <p v-else class="mt-1 text-xs text-gray-600">Sélectionnez une catégorie pour définir les champs requis</p>
                                </div>
                            </div>

                            <!-- Informations sur les remises disponibles -->
                            <!-- <div v-if="tauxRemises.length > 0" class="mb-6 rounded-xl border border-blue-200 bg-blue-50 p-4">
                                <div class="mb-4 flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-blue-600">💡</span>
                                        <span class="text-lg font-medium text-blue-800">Remises disponibles</span>
                                    </div>
                                    <span class="rounded-full bg-blue-100 px-2 py-1 text-xs text-blue-600">
                                        {{ tauxRemises.length }} remise(s) disponible(s)
                                    </span>
                                </div>
                            </div> -->

                            <!-- Section Taux de Précompte -->
                            <div class="rounded-xl border border-purple-200 bg-gradient-to-r from-purple-50 to-pink-50 p-6">
                                <h3 class="mb-4 text-lg font-semibold text-purple-800">🏛️ Taux de Précompte</h3>

                                <!-- Affichage des taux de précompte disponibles -->
                                <div v-if="tauxPrecomptes.length > 0" class="mb-6 rounded-xl border border-purple-200 bg-purple-50 p-4">
                                    <!-- <div class="mb-4 flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-purple-600">🏛️</span>
                                        <span class="text-lg font-medium text-purple-800">Taux de précompte disponibles</span>
                                    </div>
                                    <span class="rounded-full bg-purple-100 px-2 py-1 text-xs text-purple-600">
                                        {{ tauxPrecomptes.length }} taux disponible(s)
                                    </span>
                                </div>
                                <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                                    <div
                                        v-for="precompte in tauxPrecomptes"
                                        :key="precompte.id"
                                        :class="[
                                            'cursor-pointer rounded-lg border p-3 transition-all duration-200 hover:shadow-md',
                                            form.taux_precompte_id == precompte.id
                                                ? 'border-purple-300 bg-purple-100 shadow-md'
                                                : 'border-purple-200 bg-white hover:bg-purple-50',
                                        ]"
                                        @click="selectPrecompte(precompte)"
                                    >
                                        <div class="mb-2 flex items-center justify-between">
                                            <div
                                                :class="form.taux_precompte_id == precompte.id ? 'text-purple-800' : 'text-purple-800'"
                                                class="text-sm font-semibold"
                                            >
                                                {{ precompte.libelle }}
                                            </div>
                                            <div v-if="form.taux_precompte_id == precompte.id" class="text-purple-600">✅</div>
                                        </div>
                                        <div :class="form.taux_precompte_id == precompte.id ? 'text-purple-700' : 'text-purple-600'" class="mb-1 text-lg font-bold">
                                            {{ precompte.taux_precompte }}%
                                        </div>
                                        <div :class="form.taux_precompte_id == precompte.id ? 'text-purple-600' : 'text-purple-500'" class="text-xs">
                                            {{ getTypePrecompteLabel(precompte.type_precompte) }}
                                        </div>
                                        <div class="mt-2 font-mono text-xs text-gray-500">Code: {{ precompte.code }}</div>
                                        </div>
                                </div> -->

                                    <!-- Sélection manuelle -->
                                    <div class="mt-4">
                                        <label class="mb-2 block font-medium text-purple-600">
                                            Taux de précompte <span class="font-bold text-red-500">*</span>
                                        </label>
                                        <select
                                            v-model="form.taux_precompte_id"
                                            :disabled="selectedCategorie === 'exonere' || selectedCategorie === 'export'"
                                            :required="selectedCategorie === 'taxable' || selectedCategorie === 'autre'"
                                            :class="[
                                                'w-full rounded-xl border px-4 py-3 text-sm shadow-sm transition-all duration-200 focus:outline-none',
                                                selectedCategorie === 'exonere' || selectedCategorie === 'export'
                                                    ? 'cursor-not-allowed border-green-300 bg-green-100'
                                                    : 'border-purple-300 focus:border-purple-400 focus:ring-2 focus:ring-purple-400',
                                            ]"
                                        >
                                            <option value="">-- Choisir un taux de précompte --</option>
                                            <option v-for="precompte in tauxPrecomptes" :key="precompte.id" :value="precompte.id">
                                                {{ precompte.libelle }} - {{ precompte.taux_precompte }}% ({{
                                                    getTypePrecompteLabel(precompte.type_precompte)
                                                }})
                                            </option>
                                        </select>
                                        <p v-if="selectedCategorie === 'export'" class="mt-1 text-xs text-green-600">
                                            ✅ Client export - Exonéré de précompte (0%)
                                        </p>
                                        <p v-else-if="selectedCategorie === 'exonere'" class="mt-1 text-xs text-green-600">
                                            ✅ Client exonéré - Pas de précompte
                                        </p>
                                        <p
                                            v-else-if="selectedCategorie === 'taxable' || selectedCategorie === 'autre'"
                                            class="mt-1 text-xs text-purple-600"
                                        >
                                            Le taux de précompte est obligatoire pour les clients taxables et autres
                                        </p>
                                        <p v-else class="mt-1 text-xs text-gray-600">Sélectionnez une catégorie pour définir les champs requis</p>
                                    </div>
                                </div>

                                <!-- Message si aucun taux de précompte -->
                                <div v-else class="rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-yellow-600">⚠️</span>
                                        <span class="font-medium text-yellow-800">Aucun taux de précompte disponible</span>
                                    </div>
                                    <p class="mt-1 text-sm text-yellow-700">
                                        Aucun taux de précompte n'est configuré dans le système. Contactez l'administrateur pour en ajouter.
                                    </p>
                                </div>
                            </div>

                            <br />
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                                <!-- Section Remise -->
                                <div class="col-span-1 md:col-span-2">
                                    <label class="mb-3 block text-lg font-medium text-green-700">💳 Remise Client</label>

                                    <!-- Sélection de remise -->
                                    <div class="mb-4">
                                        <label class="mb-2 block font-medium text-green-600">Sélectionner une remise</label>
                                        <select
                                            v-model="selectedRemiseId"
                                            @change="appliquerRemise"
                                            class="w-full rounded-xl border border-green-300 px-4 py-3 text-sm shadow-sm transition-all duration-200 focus:border-green-400 focus:ring-2 focus:ring-green-400 focus:outline-none"
                                        >
                                            <option value="">-- Choisir un taux de remise --</option>
                                            <option v-for="remise in tauxRemises" :key="remise.id" :value="remise.id">
                                                {{ remise.libelle }} - {{ getMontantRemiseFormate(remise) }} ({{
                                                    getCategorieClientLabel(remise.categorie_client)
                                                }})
                                            </option>
                                        </select>
                                        <p class="mt-1 text-xs text-green-600">{{ tauxRemises.length }} remise(s) disponible(s)</p>
                                    </div>

                                    <!-- Valeur manuelle -->
                                    <!-- <div class="mb-4">
                                        <label class="mb-2 block font-medium text-green-600">Ou saisir manuellement (%)</label>
                                        <input
                                            v-model="form.remise"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="100"
                                            class="w-full rounded-xl border border-green-300 px-4 py-3 shadow-sm transition-all duration-200 focus:border-green-400 focus:ring-2 focus:ring-green-400 focus:outline-none"
                                            placeholder="0.00"
                                        />
                                    </div> -->

                                    <!-- Remise sélectionnée -->
                                    <div v-if="selectedRemiseId" class="mb-4 rounded-lg border border-green-200 bg-green-50 p-3">
                                        <div class="mb-2 flex items-center gap-2">
                                            <span class="font-bold text-green-600">✅</span>
                                            <span class="font-medium text-green-800">Remise sélectionnée</span>
                                        </div>
                                        <div class="text-sm text-green-700">
                                            <div class="font-medium">{{ getSelectedRemiseInfo() }}</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Autres paramètres financiers -->
                                <div class="col-span-1 md:col-span-2">
                                    <label class="mb-3 block text-lg font-medium text-green-700">💰 Autres Paramètres Financiers</label>
                                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                        <div>
                                            <label class="mb-2 block font-medium text-green-600">
                                                Délai échéance (jours) <span class="font-bold text-red-500">*</span>
                                            </label>
                                            <input
                                                v-model.number="form.delai_echeance"
                                                type="number"
                                                min="0"
                                                required
                                                list="delais-echeance-suggestions"
                                                class="w-full rounded-xl border border-green-300 px-4 py-3 shadow-sm transition-all duration-200 focus:border-green-400 focus:ring-2 focus:ring-green-400 focus:outline-none"
                                                placeholder="30"
                                            />
                                            <datalist id="delais-echeance-suggestions">
                                                <option value="15">15 jours</option>
                                                <option value="30">30 jours</option>
                                                <option value="45">45 jours</option>
                                                <option value="60">60 jours</option>
                                                <option value="75">75 jours</option>
                                                <option value="90">90 jours</option>
                                                <option value="120">120 jours</option>
                                            </datalist>
                                            <p class="mt-1 text-xs text-green-600">Délai de paiement accordé au client</p>
                                        </div>
                                        <div>
                                            <label class="mb-2 block font-medium text-green-600">Solde initial (FCFA)</label>
                                            <input
                                                v-model="form.solde"
                                                type="number"
                                                step="0.01"
                                                class="w-full rounded-xl border border-green-300 px-4 py-3 shadow-sm transition-all duration-200 focus:border-green-400 focus:ring-2 focus:ring-green-400 focus:outline-none"
                                                placeholder="0.00"
                                            />
                                        </div>
                                        <div>
                                            <label class="mb-2 block font-medium text-green-600">Crédit autorisé (FCFA)</label>
                                            <input
                                                v-model="form.credit"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                class="w-full rounded-xl border border-green-300 px-4 py-3 shadow-sm transition-all duration-200 focus:border-green-400 focus:ring-2 focus:ring-green-400 focus:outline-none"
                                                placeholder="0.00"
                                            />
                                        </div>
                                        <div>
                                            <label class="mb-2 block font-medium text-green-600">Plafond crédit (FCFA)</label>
                                            <input
                                                v-model="form.plafond_credit"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                class="w-full rounded-xl border border-green-300 px-4 py-3 shadow-sm transition-all duration-200 focus:border-green-400 focus:ring-2 focus:ring-green-400 focus:outline-none"
                                                placeholder="0.00"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section Code Comptable -->
                        <div class="rounded-xl border border-blue-200 bg-blue-50 p-6">
                            <h3 class="mb-4 text-lg font-semibold text-blue-800">📊 Code Comptable</h3>
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                                <div>
                                    <label class="mb-2 block font-medium text-blue-700">Code de Base</label>
                                    <input
                                        v-model="codeBase"
                                        type="text"
                                        readonly
                                        disabled
                                        class="w-full cursor-not-allowed rounded-xl border border-blue-300 bg-blue-100 px-4 py-2 font-mono text-lg text-blue-800 shadow-sm"
                                        placeholder="4111"
                                    />
                                    <p class="mt-1 text-xs text-blue-600">Code de base configuré</p>
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-blue-700"> Référence </label>
                                    <input
                                        v-model="referenceClient"
                                        type="text"
                                        class="w-full rounded-xl border border-blue-300 px-4 py-2 font-mono shadow-sm transition-all duration-200 focus:border-blue-400 focus:ring-2 focus:ring-blue-400 focus:outline-none"
                                        placeholder="REF001"
                                        maxlength="10"
                                        @input="genererCodeComplet"
                                    />
                                    <p class="mt-1 text-xs text-blue-600">Référence unique du client</p>
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-blue-700">Code Complet</label>
                                    <input
                                        v-model="form.code"
                                        type="text"
                                        readonly
                                        disabled
                                        class="w-full cursor-not-allowed rounded-xl border border-green-300 bg-green-50 px-4 py-2 font-mono text-lg font-bold text-green-800 shadow-sm"
                                        :placeholder="formMode === 'add' ? 'Code généré automatiquement' : form.code || 'Code comptable du client'"
                                    />
                                    <p class="mt-1 text-xs text-green-600">
                                        <span v-if="formMode === 'edition' && form.code">Code actuel du client (non modifiable)</span>
                                        <span v-else>Code de base + Référence</span>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Section Adresse -->
                        <div class="rounded-xl border border-gray-200 bg-white p-6">
                            <h3 class="mb-4 text-lg font-semibold text-gray-800">📍 Adresse</h3>
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">
                                        Adresse <span class="font-bold text-red-500">*</span>
                                    </label>
                                    <input
                                        v-model="form.adresse"
                                        type="text"
                                        required
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                        placeholder="Adresse complète du client"
                                    />
                                    <p class="mt-1 text-xs text-gray-500">Adresse physique complète</p>
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700"> Ville <span class="font-bold text-red-500">*</span> </label>
                                    <select
                                        v-model="form.ville_id"
                                        required
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                    >
                                        <option value="">-- Sélectionner une ville --</option>
                                        <option v-for="ville in villes" :key="ville.id" :value="ville.id">
                                            {{ ville.nom }} {{ ville.pays ? `(${ville.pays})` : '' }}
                                        </option>
                                    </select>
                                    <p class="mt-1 text-xs text-gray-500">Ville du client</p>
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">
                                        BP (Boîte Postale)
                                    </label>
                                    <input
                                        v-model="form.bp"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                        placeholder="Ex: BP 1234 Yaoundé"
                                    />
                                    <p class="mt-1 text-xs text-gray-500">Boîte postale du client</p>
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Lieu de livraison</label>
                                    <input
                                        v-model="form.lieu_de_livraison"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                        placeholder="Adresse de livraison (si différente)"
                                    />
                                    <p class="mt-1 text-xs text-gray-500">Adresse de livraison spécifique</p>
                                </div>
                            </div>
                        </div>

                        <!-- Section Personne à Contacter -->
                        <div class="rounded-xl border border-gray-200 bg-white p-6">
                            <h3 class="mb-4 text-lg font-semibold text-gray-800">👤 Personne à Contacter</h3>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Nom du contact</label>
                                    <input
                                        v-model="form.nom_contact"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                        placeholder="Nom complet du contact"
                                    />
                                    <p class="mt-1 text-xs text-gray-500">Nom de la personne à contacter</p>
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Téléphone</label>
                                    <input
                                        v-model="form.tel_contact"
                                        type="tel"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                        placeholder="Numéro de téléphone du contact"
                                    />
                                    <p class="mt-1 text-xs text-gray-500">Téléphone du contact</p>
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Adresse</label>
                                    <input
                                        v-model="form.adresse_contact"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                        placeholder="Adresse du contact"
                                    />
                                    <p class="mt-1 text-xs text-gray-500">Adresse du contact</p>
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Email</label>
                                    <input
                                        v-model="form.mail_contact"
                                        type="email"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                        placeholder="exemple@email.com"
                                    />
                                    <p class="mt-1 text-xs text-gray-500">Adresse email du contact</p>
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations Supplémentaires -->
                        <div class="rounded-xl border border-gray-200 bg-white p-6">
                            <h3 class="mb-4 text-lg font-semibold text-gray-800">📝 Informations Supplémentaires</h3>
                            <div>
                                <label class="mb-2 block font-medium text-gray-700">Info libre facture</label>
                                <textarea
                                    v-model="form.info_libre_facture"
                                    rows="3"
                                    class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                                    placeholder="Informations libres à afficher sur les factures..."
                                ></textarea>
                            </div>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="flex justify-end gap-4 border-t border-gray-200 pt-6">
                            <button
                                type="button"
                                @click="fermerModal"
                                class="rounded-xl bg-gray-200 px-6 py-3 font-medium text-gray-700 transition-all duration-200 hover:bg-gray-300"
                            >
                                Annuler
                            </button>
                            <button
                                v-if="!isConsultationMode"
                                type="submit"
                                class="rounded-xl bg-indigo-600 px-8 py-3 font-semibold text-white shadow-lg transition-all duration-200 hover:bg-indigo-700"
                            >
                                {{ formMode === 'add' ? 'Enregistrer' : 'Mettre à jour' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { getDownloadUrl } from '@/utils/url';
import { computed, onMounted, ref, watch } from 'vue';
import { useModeDetection } from '@/composables/useModeDetection';

// Props pour détecter le mode
const props = defineProps({
    title: {
        type: String,
        default: ''
    }
});

// Détecter les modes avec le composable
const { isCreateMode, isActionMode, isConsultationMode } = useModeDetection(() => props.title);

const clients = ref([]);
const tauxRemises = ref([]);
const tauxTva = ref([]);
const tauxPrecomptes = ref([]);
const commerciaux = ref([]);
const transporteurs = ref([]);
const villes = ref([]);
const showModal = ref(false);
const showDetailsModal = ref(false);
const selectedClient = ref(null);
const formMode = ref('add');
const codeBase = ref('4111');
const referenceClient = ref('');
const selectedRemiseId = ref('');
const selectedCategorie = ref('');

// Variables de filtres
const filtres = ref({
    nom: '',
    type: '',
    categorie: '',
    code: '',
    tva: '',
    precompte: '',
    date_creation: '',
    afficher_tous: false, // Case à cocher pour afficher tous les clients en mode Créer
});

// Configuration des champs du formulaire
const champsTexte = ref([
    // Champs obligatoires (déjà dans la section principale)
    { name: 'nom', label: 'Nom *', required: true, type: 'text' },
    { name: 'telephone', label: 'Téléphone *', required: true, type: 'tel' },
    { name: 'adresse', label: 'Adresse *', required: true, type: 'text' },

    // Champs optionnels
    { name: 'abrege', label: 'Abrégé', required: false, type: 'text', placeholder: 'Nom abrégé du client' },
    { name: 'nui', label: "NUI (Numéro Unique d'Identification)", required: false, type: 'text', placeholder: 'Numéro fiscal' },
    { name: 'remise', label: 'Remise (%)', required: false, type: 'number', step: '0.01', min: '0', max: '100', placeholder: '0.00' },
    { name: 'delai_echeance', label: 'Délai échéance (jours)', required: false, type: 'number', min: '0', default: '30', placeholder: '30' },
    { name: 'credit', label: 'Crédit autorisé (FCFA)', required: false, type: 'number', step: '0.01', min: '0', placeholder: '0.00' },
    { name: 'plafond_credit', label: 'Plafond crédit (FCFA)', required: false, type: 'number', step: '0.01', min: '0', placeholder: '0.00' },
    { name: 'solde', label: 'Solde initial (FCFA)', required: false, type: 'number', step: '0.01', placeholder: '0.00' },
    { name: 'mode_livraison', label: 'Mode de livraison', required: false, type: 'text', placeholder: 'Ex: Transport, Livraison directe' },
    { name: 'categorie_comptable', label: 'Catégorie comptable', required: false, type: 'text', placeholder: 'Catégorie pour la comptabilité' },
    { name: 'commercial', label: 'Commercial assigné', required: false, type: 'text', placeholder: 'Nom du commercial' },
    { name: 'transporteur', label: 'Transporteur', required: false, type: 'text', placeholder: 'Nom du transporteur' },
]);

// Champs complémentaires (excluant nom, telephone et adresse qui sont dans la section principale)
const champsComplementaires = computed(() => {
    return champsTexte.value.filter((field) => field.name !== 'nom' && field.name !== 'telephone' && field.name !== 'adresse');
});

// Clients filtrés
const clientsFiltres = computed(() => {
    let filtered = clients.value;

    // En mode "Créer", filtrer par défaut par les clients créés aujourd'hui si "afficher_tous" est false
    if (isCreateMode.value && !filtres.value.afficher_tous && !filtres.value.date_creation) {
        const aujourdhui = new Date();
        aujourdhui.setHours(0, 0, 0, 0);
        const demain = new Date(aujourdhui);
        demain.setDate(demain.getDate() + 1);
        
        filtered = filtered.filter((client) => {
            if (client.created_at) {
                const dateCreation = new Date(client.created_at);
                return dateCreation >= aujourdhui && dateCreation < demain;
            }
            return false; // Pas de date de création = ne pas afficher
        });
    }

    // Filtre par nom
    if (filtres.value.nom) {
        const nom = filtres.value.nom.toLowerCase();
        filtered = filtered.filter(
            (client) => client.nom.toLowerCase().includes(nom) || (client.abrege && client.abrege.toLowerCase().includes(nom)),
        );
    }

    // Filtre par type
    if (filtres.value.type) {
        filtered = filtered.filter((client) => client.type === filtres.value.type);
    }

    // Filtre par catégorie
    if (filtres.value.categorie) {
        filtered = filtered.filter((client) => client.categorie === filtres.value.categorie);
    }

    // Filtre par code comptable
    if (filtres.value.code) {
        const code = filtres.value.code.toLowerCase();
        filtered = filtered.filter((client) => client.code && client.code.toLowerCase().includes(code));
    }

    // Filtre par TVA
    if (filtres.value.tva) {
        filtered = filtered.filter((client) => client.taux_tva_id == filtres.value.tva);
    }

    // Filtre par précompte
    if (filtres.value.precompte) {
        filtered = filtered.filter((client) => client.taux_precompte_id == filtres.value.precompte);
    }

    // Filtre par date de création (si spécifié manuellement)
    if (filtres.value.date_creation) {
        filtered = filtered.filter((client) => {
            const clientDate = new Date(client.created_at).toISOString().split('T')[0];
            return clientDate === filtres.value.date_creation;
        });
    }

    return filtered;
});

// Formulaire
const form = ref({
    code: '',
    nom: '',
    abrege: '',
    type: 'societe',
    categorie: '',
    remise: 0,
    commercial: '',
    transporteur: '',
    adresse: '',
    ville_id: '',
    lieu_de_livraison: '',
    telephone: '',
    email: '',
    nui: '',
    rcc: '',
    bp: '',
    info_libre_facture: '',
    mode_livraison: '',
    categorie_comptable: '',
    solde: 0,
    delai_echeance: 30,
    credit: 0,
    plafond_credit: 0,
    taux_tva_id: '',
    taux_precompte_id: '',
    is_export: false,
    nom_contact: '',
    tel_contact: '',
    adresse_contact: '',
    mail_contact: '',
});

// Fonctions utilitaires
const getTypeLabel = (type) => {
    const labels = {
        societe: 'Société',
        commercial: 'Commercial',
        comptoire: 'Comptoire',
    };
    return labels[type] || type;
};

const getTypeBadgeClass = (type) => {
    const classes = {
        societe: 'bg-green-100 text-green-800',
        commercial: 'bg-purple-100 text-purple-800',
        comptoire: 'bg-orange-100 text-orange-800',
    };
    return classes[type] || 'bg-gray-100 text-gray-800';
};

const getCategorieClientLabel = (categorie) => {
    const labels = {
        particulier: '👤 Particulier',
        professionnel: '🏢 Professionnel',
        gros_client: '💼 Gros Client',
        distributeur: '🚚 Distributeur',
        tous: '🌍 Tous',
    };
    return labels[categorie] || categorie;
};

const getTypeTvaLabel = (type) => {
    const labels = {
        standard: '🟢 Standard',
        reduit: '🟡 Réduit',
        super_reduit: '🟠 Super Réduit',
        zero: '⚪ Zéro',
        exonere: '🔵 Exonéré',
    };
    return labels[type] || type;
};

const getTypePrecompteLabel = (type) => {
    const labels = {
        standard: '🟢 Standard',
        reduit: '🟡 Réduit',
        exonere: '🔵 Exonéré',
        special: '🟠 Spécial',
    };
    return labels[type] || type;
};

// Chargement des clients
const chargerClients = async () => {
    try {
        const response = await axiosInstance.get('/clients');
        // Gérer à la fois les réponses paginées et les tableaux simples
        if (response.data && Array.isArray(response.data)) {
            clients.value = response.data;
        } else if (response.data && response.data.data && Array.isArray(response.data.data)) {
            // Si c'est une réponse paginée
            clients.value = response.data.data;
        } else {
            clients.value = [];
        }
        console.log('Clients chargés:', clients.value.length);
    } catch (error) {
        console.error('Erreur lors du chargement des clients:', error);
        clients.value = []; // S'assurer que clients.value reste un tableau
        if (window.$toast) {
            window.$toast.error('Erreur lors du chargement des clients');
        }
    }
};

// Chargement des données pour le formulaire
const chargerDonneesFormulaire = async () => {
    try {
        console.log('Chargement des données du formulaire...');
        const response = await axiosInstance.get('/clients/form-data');
        console.log('Réponse reçue:', response.data);

        tauxRemises.value = response.data.taux_remises || [];
        tauxTva.value = response.data.taux_tva || [];
        tauxPrecomptes.value = response.data.taux_precomptes || [];
        commerciaux.value = response.data.commerciaux || [];
        transporteurs.value = response.data.transporteurs || [];
        villes.value = response.data.villes || [];

        console.log('Taux remises chargés:', tauxRemises.value);
        console.log('Nombre de remises:', tauxRemises.value.length);
        console.log('Taux TVA chargés:', tauxTva.value);
        console.log('Nombre de taux TVA:', tauxTva.value.length);
        console.log('Taux précomptes chargés:', tauxPrecomptes.value);
        console.log('Nombre de taux précomptes:', tauxPrecomptes.value.length);
        console.log('Commerciaux chargés:', commerciaux.value);
        console.log('Transporteurs chargés:', transporteurs.value);

        // Vérifier si les remises ont la propriété actif
        if (tauxRemises.value.length > 0) {
            console.log('Première remise:', tauxRemises.value[0]);
            console.log('Propriété actif de la première remise:', tauxRemises.value[0].actif);
        }
    } catch (error) {
        console.error('Erreur lors du chargement des données du formulaire:', error);
    }
};

// Chargement des taux de remise (pour compatibilité)
const chargerTauxRemises = async () => {
    try {
        const response = await axiosInstance.get('/taux-remises');
        tauxRemises.value = response.data.data || response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des taux de remise:', error);
    }
};

// Fonction pour formater le montant de remise
const getMontantRemiseFormate = (remise) => {
    // Utiliser l'accesseur du modèle si disponible
    if (remise.montant_remise_formate) {
        return remise.montant_remise_formate;
    }

    switch (remise.type_remise) {
        case 'pourcentage':
            return remise.taux_remise + '%';
        case 'montant_fixe':
            return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XOF' }).format(remise.taux_remise);
        case 'quantite':
            return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XOF' }).format(remise.taux_remise) + '/unité';
        default:
            return remise.taux_remise;
    }
};

// Fonction pour sélectionner une remise (via menu déroulant)
const selectRemise = (remise) => {
    console.log('Sélection de remise:', remise);
    selectedRemiseId.value = remise.id;
    console.log('selectedRemiseId mis à jour:', selectedRemiseId.value);
    appliquerRemise();
};

// Fonction pour sélectionner un taux de TVA en cliquant dessus
const selectTva = (tva) => {
    console.log('Clic sur TVA:', tva);
    form.value.taux_tva_id = tva.id;
    console.log('taux_tva_id mis à jour:', form.value.taux_tva_id);
};

// Fonction pour sélectionner un taux de précompte en cliquant dessus
const selectPrecompte = (precompte) => {
    console.log('Clic sur précompte:', precompte);
    form.value.taux_precompte_id = precompte.id;
    console.log('taux_precompte_id mis à jour:', form.value.taux_precompte_id);
};

// Fonction pour gérer l'export
const gererExport = () => {
    console.log('Gestion export - is_export:', form.value.is_export);

    if (form.value.is_export) {
        // Client export : exonéré de TVA et précompte
        // Chercher les taux exonérés
        const tauxTvaExonere = tauxTva.value.find((tva) => tva.type_tva === 'exonere' || tva.taux_tva === 0);
        const tauxPrecompteExonere = tauxPrecomptes.value.find(
            (precompte) => precompte.type_precompte === 'exonere' || precompte.taux_precompte === 0,
        );

        if (tauxTvaExonere) {
            form.value.taux_tva_id = tauxTvaExonere.id;
            console.log('TVA exonérée appliquée:', tauxTvaExonere);
        } else {
            // Si aucun taux exonéré trouvé, créer un taux temporaire ou utiliser le premier taux zéro
            const tauxZero = tauxTva.value.find((tva) => tva.taux_tva === 0);
            if (tauxZero) {
                form.value.taux_tva_id = tauxZero.id;
            }
        }

        if (tauxPrecompteExonere) {
            form.value.taux_precompte_id = tauxPrecompteExonere.id;
            console.log('Précompte exonéré appliqué:', tauxPrecompteExonere);
        } else {
            // Si aucun taux exonéré trouvé, créer un taux temporaire ou utiliser le premier taux zéro
            const precompteZero = tauxPrecomptes.value.find((precompte) => precompte.taux_precompte === 0);
            if (precompteZero) {
                form.value.taux_precompte_id = precompteZero.id;
            }
        }

        console.log('Client export configuré - TVA et précompte exonérés');
    } else {
        // Client normal : réinitialiser les sélections
        form.value.taux_tva_id = '';
        form.value.taux_precompte_id = '';
        console.log('Client normal - sélections réinitialisées');
    }
};

// Fonction pour gérer la catégorie
const gererCategorie = () => {
    console.log('Gestion catégorie - selectedCategorie:', selectedCategorie.value);

    // Mettre à jour le champ catégorie avec la valeur sélectionnée
    form.value.categorie = selectedCategorie.value;

    // Gérer les impacts selon la catégorie
    if (selectedCategorie.value === 'export') {
        // Client export : exonéré de TVA et précompte
        form.value.is_export = true;
        // Chercher les taux exonérés
        const tauxTvaExonere = tauxTva.value.find((tva) => tva.type_tva === 'exonere' || tva.taux_tva === 0);
        const tauxPrecompteExonere = tauxPrecomptes.value.find(
            (precompte) => precompte.type_precompte === 'exonere' || precompte.taux_precompte === 0,
        );

        if (tauxTvaExonere) {
            form.value.taux_tva_id = tauxTvaExonere.id;
        }
        if (tauxPrecompteExonere) {
            form.value.taux_precompte_id = tauxPrecompteExonere.id;
        }
    } else if (selectedCategorie.value === 'exonere') {
        // Client exonéré : pas de TVA ni précompte
        form.value.is_export = false;
        form.value.taux_tva_id = '';
        form.value.taux_precompte_id = '';
    } else {
        // Client taxable ou autre : réinitialiser l'export
        form.value.is_export = false;
        // Ne pas réinitialiser les taux pour les clients taxables/autres
    }

    // Recalculer le code comptable
    genererCodeComplet();
};

// Fonction pour obtenir les informations de la remise sélectionnée
const getSelectedRemiseInfo = () => {
    if (!selectedRemiseId.value) return '';

    const remise = tauxRemises.value.find((r) => r.id == selectedRemiseId.value);
    if (!remise) return '';

    return `${remise.libelle} - ${getMontantRemiseFormate(remise)} (${getCategorieClientLabel(remise.categorie_client)})`;
};

// Fonction pour appliquer une remise sélectionnée
const appliquerRemise = () => {
    console.log('Appliquer remise - selectedRemiseId:', selectedRemiseId.value);
    console.log('Type de selectedRemiseId:', typeof selectedRemiseId.value);
    console.log('Taux remises disponibles:', tauxRemises.value);

    if (selectedRemiseId.value && selectedRemiseId.value !== '') {
        const remise = tauxRemises.value.find((r) => r.id == selectedRemiseId.value);
        console.log('Remise trouvée:', remise);

        if (remise) {
            if (remise.type_remise === 'pourcentage') {
                form.value.remise = remise.taux_remise;
                console.log('Remise appliquée:', form.value.remise);
            } else {
                // Pour les autres types, afficher un message informatif
                const message =
                    `Remise sélectionnée: ${remise.libelle}\n` +
                    `Type: ${remise.type_remise}\n` +
                    `Valeur: ${getMontantRemiseFormate(remise)}\n` +
                    `Catégorie: ${getCategorieClientLabel(remise.categorie_client)}\n\n` +
                    `Note: Cette remise sera appliquée lors de la facturation selon les conditions définies.`;
                alert(message);
                form.value.remise = 0; // On remet à 0 car ce n'est pas un pourcentage
            }
        }
    } else {
        form.value.remise = 0;
    }
};

// Fonction pour générer le code complet
const genererCodeComplet = () => {
    if (!codeBase.value) {
        form.value.code = '';
        return;
    }

    // Si aucune catégorie n'est sélectionnée, le code complet reste vide
    if (!selectedCategorie.value) {
        form.value.code = '';
        return;
    }

    let codeComplet = codeBase.value;

    // Ajouter le suffixe selon la catégorie de client
    if (selectedCategorie.value === 'taxable') {
        // Client taxable : suffixe 1
        codeComplet += '1';
    } else if (selectedCategorie.value === 'exonere') {
        // Client exonéré : suffixe 2
        codeComplet += '2';
    } else if (selectedCategorie.value === 'export') {
        // Client export : suffixe 3
        codeComplet += '3';
    } else if (selectedCategorie.value === 'autre') {
        // Client autre : suffixe 4
        codeComplet += '4';
    } else {
        // Par défaut : client taxable
        codeComplet += '1';
    }

    // Ajouter la référence si elle existe
    if (referenceClient.value && referenceClient.value.trim()) {
        const reference = referenceClient.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        codeComplet += reference;
    }

    form.value.code = codeComplet;
};

// Ouverture du formulaire
const ouvrirFormulaire = (mode, client = null) => {
    // Ne pas ouvrir le formulaire en mode consultation
    if (isConsultationMode.value) {
        return;
    }
    
    formMode.value = mode;
    selectedClient.value = client;

    if (mode === 'edition' && client) {
        form.value = { ...client };
        // Extraire la référence du code existant si disponible
        if (client.code && client.code.length > 4) {
            // Le code a le format: 4111X + référence (ex: 41111REF001)
            // Extraire tout ce qui vient après les 5 premiers caractères (4111X)
            const codeSansBase = client.code.substring(5);
            referenceClient.value = codeSansBase || '';
        } else {
            referenceClient.value = '';
        }
        // Réinitialiser la sélection de remise
        selectedRemiseId.value = '';
        // Gérer la catégorie
        if (client.categorie) {
            // Mapper les catégories existantes
            const categorieMap = {
                taxable: 'taxable',
                exonere: 'exonere',
                export: 'export',
                autre: 'autre',
            };
            selectedCategorie.value = categorieMap[client.categorie] || client.categorie;
        } else {
            selectedCategorie.value = '';
        }
        // En mode édition, ne pas régénérer le code - conserver celui existant
        // Le code est déjà dans form.value.code depuis { ...client }
    } else {
        // Réinitialiser le formulaire pour un nouvel ajout
        form.value = {
            code: '',
            nom: '',
            abrege: '',
            type: 'societe',
            categorie: '',
            remise: 0,
            commercial: '',
            transporteur: '',
            adresse: '',
            ville_id: '',
            lieu_de_livraison: '',
            telephone: '',
            email: '',
            nui: '',
            rcc: '',
            bp: '',
            info_libre_facture: '',
            mode_livraison: '',
            categorie_comptable: '',
            solde: 0,
            delai_echeance: 30,
            credit: 0,
            plafond_credit: 0,
            taux_tva_id: '',
            nom_contact: '',
            tel_contact: '',
            adresse_contact: '',
            mail_contact: '',
        };
        referenceClient.value = '';
        selectedRemiseId.value = '';
        selectedCategorie.value = '';
        // Générer le code complet seulement en mode création
        genererCodeComplet();
    }
    showModal.value = true;
};

// Fermeture du modal
const fermerModal = () => {
    showModal.value = false;
    selectedClient.value = null;
};

// Charger le code de base depuis la configuration
const chargerCodeBase = async () => {
    try {
        const response = await axiosInstance.get('/comptabilite/regles');
        if (response.data && response.data.compte_client_base) {
            // Forcer le code de base à 4111
            codeBase.value = '4111';
        }
    } catch (error) {
        console.error('Erreur lors du chargement du code de base:', error);
        // Utiliser la valeur par défaut
        codeBase.value = '4111';
    }
};

// Validation du formulaire
const validerFormulaire = () => {
    const erreurs = [];

    // Champs obligatoires
    if (!form.value.nom || form.value.nom.trim() === '') {
        erreurs.push('Le nom du client est obligatoire');
    }

    if (!form.value.telephone || form.value.telephone.trim() === '') {
        erreurs.push('Le numéro de téléphone est obligatoire');
    }

    if (!form.value.adresse || form.value.adresse.trim() === '') {
        erreurs.push("L'adresse est obligatoire");
    }

    if (!form.value.nui || form.value.nui.trim() === '') {
        erreurs.push("Le NUI (Numéro Unique d'Identification) est obligatoire");
    }


    if (!form.value.ville_id || form.value.ville_id === '') {
        erreurs.push('La ville est obligatoire');
    }


    if (!form.value.type || form.value.type === '') {
        erreurs.push('Le type de client est obligatoire');
    }

    // Validation du taux de TVA (selon la catégorie)
    if (
        (selectedCategorie.value === 'taxable' || selectedCategorie.value === 'autre') &&
        (!form.value.taux_tva_id || form.value.taux_tva_id === '')
    ) {
        erreurs.push('Le taux de TVA est obligatoire pour les clients taxables et autres');
    }

    // Validation du taux de précompte (selon la catégorie)
    if (
        (selectedCategorie.value === 'taxable' || selectedCategorie.value === 'autre') &&
        (!form.value.taux_precompte_id || form.value.taux_precompte_id === '')
    ) {
        erreurs.push('Le taux de précompte est obligatoire pour les clients taxables et autres');
    }

    // Validation du délai d'échéance
    if (!form.value.delai_echeance || form.value.delai_echeance === '') {
        erreurs.push("Le délai d'échéance est obligatoire");
    }

    // Validation de la référence (optionnelle)
    if (referenceClient.value && referenceClient.value.trim() !== '') {
        // Vérifier que la référence ne contient que des lettres et chiffres
        const reference = referenceClient.value.replace(/[^A-Z0-9]/g, '');
        if (reference.length < 2) {
            erreurs.push('La référence doit contenir au moins 2 caractères (lettres ou chiffres)');
        }
    }

    // Validation des valeurs numériques
    if (form.value.remise && (form.value.remise < 0 || form.value.remise > 100)) {
        erreurs.push('La remise doit être comprise entre 0 et 100%');
    }

    if (form.value.credit && form.value.credit < 0) {
        erreurs.push('Le crédit autorisé ne peut pas être négatif');
    }

    if (form.value.plafond_credit && form.value.plafond_credit < 0) {
        erreurs.push('Le plafond de crédit ne peut pas être négatif');
    }

    return erreurs;
};

// Enregistrement
const enregistrer = async () => {
    try {
        // Validation côté client
        const erreurs = validerFormulaire();
        if (erreurs.length > 0) {
            alert('Erreurs de validation:\n' + erreurs.join('\n'));
            return;
        }

        // Préparation des données
        const donnees = {
            ...form.value,
            // Conversion des valeurs numériques
            remise: parseFloat(form.value.remise) || 0,
            delai_echeance: parseInt(form.value.delai_echeance) || 30,
            credit: parseFloat(form.value.credit) || 0,
            plafond_credit: parseFloat(form.value.plafond_credit) || 0,
            solde: parseFloat(form.value.solde) || 0,
        };

        let response;
        if (formMode.value === 'add') {
            response = await axiosInstance.post('/clients', donnees);
        } else if (formMode.value === 'edition') {
            response = await axiosInstance.put(`/clients/${selectedClient.value.id}`, donnees);
        }

        fermerModal();
        chargerClients();
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);

        let messageErreur = 'Erreur lors de la sauvegarde du client.';

        if (error.response) {
            // Erreur avec réponse du serveur
            const data = error.response.data;

            if (data.errors) {
                // Erreurs de validation
                const erreursValidation = Object.values(data.errors).flat();
                messageErreur = 'Erreurs de validation:\n' + erreursValidation.join('\n');
            } else if (data.message) {
                messageErreur = data.message;
            } else {
                messageErreur = `Erreur ${error.response.status}: ${error.response.statusText}`;
            }
        } else if (error.request) {
            // Pas de réponse du serveur
            messageErreur = 'Impossible de contacter le serveur. Vérifiez votre connexion.';
        } else {
            // Erreur lors de la configuration de la requête
            messageErreur = 'Erreur de configuration: ' + error.message;
        }

        alert(messageErreur);
    }
};

// Suppression
const supprimerClient = async (id) => {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce client ?')) {
        try {
            await axiosInstance.delete(`/clients/${id}`);
            chargerClients();
        } catch (error) {
            console.error('Erreur lors de la suppression:', error);
            alert('Erreur lors de la suppression du client.');
        }
    }
};

// Export
const exporter = (format) => {
    const params = new URLSearchParams();
    if (filtres.value.nom) params.append('nom', filtres.value.nom);
    if (filtres.value.type) params.append('type', filtres.value.type);
    if (filtres.value.categorie) params.append('categorie', filtres.value.categorie);
    if (filtres.value.code) params.append('code', filtres.value.code);
    if (filtres.value.tva) params.append('tva', filtres.value.tva);
    if (filtres.value.precompte) params.append('precompte', filtres.value.precompte);
    if (filtres.value.date_creation) params.append('date_creation', filtres.value.date_creation);

    if (isCreateMode.value && !filtres.value.afficher_tous && !filtres.value.date_creation) {
        params.append('date_creation', new Date().toISOString().split('T')[0]);
    }

    const query = params.toString();
    window.open(getDownloadUrl(`/export/clients.${format}${query ? `?${query}` : ''}`), '_blank');
};

// Fonctions de filtrage
const filtrerClients = () => {
    // Le filtrage se fait automatiquement via la propriété calculée clientsFiltres
    console.log('Filtrage appliqué:', filtres.value);
};

// Fonction pour voir les détails d'un client
const voirDetails = (client) => {
    if (isConsultationMode.value) {
        // En mode consultation, ouvrir une modale de détails (read-only)
        selectedClient.value = client;
        showDetailsModal.value = true;
    } else {
        // En mode Action ou Créer, ouvrir le formulaire d'édition
        ouvrirFormulaire('edition', client);
    }
};

// Fonction pour imprimer/télécharger le PDF d'un client
const imprimerDetails = async (client) => {
    if (!client || !client.id) {
        console.error('Client invalide pour l\'impression');
        return;
    }

    try {
        console.log(`🔄 Téléchargement du PDF client ${client.code}...`);
        
        const url = getDownloadUrl(`/api/clients/${client.id}/pdf`);
        const response = await axiosInstance.get(url, {
            responseType: 'blob',
        });

        // Créer un lien de téléchargement
        const blob = new Blob([response.data], { type: 'application/pdf' });
        const downloadUrl = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = downloadUrl;
        link.download = `client_${client.code}_${new Date().toISOString().split('T')[0]}.pdf`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        window.URL.revokeObjectURL(downloadUrl);

        console.log('✅ PDF téléchargé avec succès');
    } catch (error) {
        console.error('❌ Erreur lors du téléchargement du PDF:', error);
        alert('Erreur lors du téléchargement du PDF. Veuillez réessayer.');
    }
};

// Fonction pour gérer le changement de "Afficher tous"
const handleAfficherTousChange = () => {
    // Si "Afficher tous" est coché, réinitialiser le filtre de date
    if (filtres.value.afficher_tous) {
        filtres.value.date_creation = '';
    }
};

// Fonctions utilitaires pour la modale
const formatMontant = (montant) => {
    if (!montant && montant !== 0) return '0,00 FCFA';
    return new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(montant) + ' FCFA';
};

const formatDate = (date) => {
    if (!date) return 'N/A';
    const d = new Date(date);
    return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const reinitialiserFiltres = () => {
    filtres.value = {
        nom: '',
        type: '',
        categorie: '',
        code: '',
        tva: '',
        precompte: '',
        date_creation: '',
        afficher_tous: isCreateMode.value ? false : false,
    };
    console.log('Filtres réinitialisés');
};

// Watcher pour déboguer selectedRemiseId
watch(selectedRemiseId, (newValue, oldValue) => {
    console.log('selectedRemiseId changé:', { oldValue, newValue, type: typeof newValue });
});

// Watchers pour recalculer le code automatiquement
watch(
    [() => form.value.is_export, () => selectedCategorie.value, () => form.value.taux_tva_id],
    () => {
        if (showModal.value) {
            genererCodeComplet();
        }
    },
    { deep: true },
);

// Initialisation
// Initialiser les filtres en mode Créer
onMounted(async () => {
    // En mode "Créer", initialiser le filtre pour n'afficher que les clients créés aujourd'hui
    if (isCreateMode.value) {
        filtres.value.afficher_tous = false;
    }
    
    await chargerClients();
    await chargerCodeBase();
    await chargerDonneesFormulaire();
});
</script>

<style scoped>
/* Styles personnalisés si nécessaire */
</style>
