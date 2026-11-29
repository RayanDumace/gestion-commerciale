<template>
    <div class="min-h-screen bg-gradient-to-br from-orange-50 to-red-50 p-6">
        <!-- En-tête avec titre et actions -->
        <div class="mb-8">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h1 class="mb-2 text-3xl font-bold text-gray-800">👤 Vendeurs</h1>
                    <p class="text-gray-600">Gérez votre équipe de vente et leurs performances</p>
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

                    <!-- Bouton nouveau vendeur -->
                    <button
                        @click="ouvrirFormulaire('add')"
                        class="flex items-center gap-2 rounded-lg bg-green-500 px-6 py-3 font-semibold text-white shadow-lg transition-all duration-200 hover:bg-green-600"
                    >
                        <span>➕</span> Nouveau Vendeur
                    </button>
                </div>
            </div>

            <!-- Statistiques rapides -->
            <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-5">
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Vendeurs</p>
                            <p class="text-2xl font-bold text-orange-600">{{ vendeursFiltres.length }}</p>
                        </div>
                        <span class="text-3xl">👥</span>
                    </div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Actifs</p>
                            <p class="text-2xl font-bold text-green-600">{{ vendeursFiltres.filter((v) => v && v.statut === 'actif').length }}</p>
                        </div>
                        <span class="text-3xl">✅</span>
                    </div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">En congé</p>
                            <p class="text-2xl font-bold text-orange-600">{{ vendeursFiltres.filter((v) => v && v.statut === 'en_conge').length }}</p>
                        </div>
                        <span class="text-3xl">🏖️</span>
                    </div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">CA Total</p>
                            <p class="text-2xl font-bold text-blue-600">{{ formatMontant(totalCAFiltre) }}</p>
                        </div>
                        <span class="text-3xl">💰</span>
                    </div>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Réalisation</p>
                            <p class="text-2xl font-bold text-indigo-600">{{ realisationGlobaleFiltre }}%</p>
                        </div>
                        <span class="text-3xl">📈</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres et recherche -->
        <div class="mb-6 rounded-xl border border-gray-200 bg-white p-6 shadow-lg">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Recherche</label>
                    <input
                        v-model="filtres.recherche"
                        type="text"
                        placeholder="Nom, code, email..."
                        class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                    />
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Statut</label>
                    <select
                        v-model="filtres.statut"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                    >
                        <option value="">Tous les statuts</option>
                        <option value="actif">Actif</option>
                        <option value="inactif">Inactif</option>
                        <option value="en_conge">En congé</option>
                        <option value="licencie">Licencié</option>
                    </select>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Agence</label>
                    <select
                        v-model="filtres.agence_uuid"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                        :disabled="isAgencesLoading"
                    >
                        <option value="">
                            {{
                                isAgencesLoading
                                    ? 'Chargement...'
                                    : `Toutes les agences
                            (${nombreAgences})`
                            }}
                        </option>
                        <option
                            v-for="agence in Array.isArray(agences) ? agences.filter((a) => a && (a.uuid || a.id)) : []"
                            :key="agence.uuid || agence.id"
                            :value="agence.uuid || agence.id"
                        >
                            {{ agence.libelle || agence.identifiant || 'Agence sans nom' }}
                        </option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button
                        @click="reinitialiserFiltres"
                        class="w-full rounded-lg bg-gray-500 px-4 py-2 text-white transition-colors duration-200 hover:bg-gray-600"
                    >
                        🔄 Réinitialiser
                    </button>
                </div>
            </div>
        </div>

        <!-- Indicateur de résultats -->
        <div class="mb-4 flex items-center justify-between">
            <div class="text-sm text-gray-600">
                Affichage de <span class="font-semibold">{{ vendeursFiltres.length }}</span> vendeur(s) sur
                <span class="font-semibold">{{ vendeurs.length }}</span> total | Agences: <span class="font-semibold">{{ nombreAgences }}</span>
            </div>
            <div v-if="filtres.recherche || filtres.statut || filtres.agence_uuid" class="text-sm font-medium text-orange-600">🔍 Filtres actifs</div>
        </div>

        <!-- Tableau des vendeurs -->
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg">
            <!-- Indicateur de chargement -->
            <div v-if="isLoading" class="p-8 text-center">
                <div class="inline-block h-8 w-8 animate-spin rounded-full border-b-2 border-orange-600"></div>
                <p class="mt-2 text-gray-600">Chargement des vendeurs...</p>
            </div>

            <div v-else class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gradient-to-r from-orange-600 to-red-600 text-white">
                        <tr>
                            <th class="cursor-pointer px-6 py-4 text-left font-semibold" @click="trierPar('code')">
                                Code <span v-if="tri.colonne === 'code'" class="ml-1">{{ tri.direction === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="cursor-pointer px-6 py-4 text-left font-semibold" @click="trierPar('nom')">
                                Nom Complet <span v-if="tri.colonne === 'nom'" class="ml-1">{{ tri.direction === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="cursor-pointer px-6 py-4 text-left font-semibold" @click="trierPar('statut')">
                                Statut <span v-if="tri.colonne === 'statut'" class="ml-1">{{ tri.direction === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="cursor-pointer px-6 py-4 text-left font-semibold" @click="trierPar('agence')">
                                Agence <span v-if="tri.colonne === 'agence'" class="ml-1">{{ tri.direction === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="cursor-pointer px-6 py-4 text-left font-semibold" @click="trierPar('performance')">
                                Performance <span v-if="tri.colonne === 'performance'" class="ml-1">{{ tri.direction === 'asc' ? '↑' : '↓' }}</span>
                            </th>
                            <th class="px-6 py-4 text-center font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr v-if="vendeursFiltres.length === 0" class="py-8 text-center">
                            <td colspan="6" class="px-6 py-8">
                                <div class="text-gray-500">
                                    <div class="mb-4 text-4xl">🔍</div>
                                    <div class="mb-2 text-lg font-medium">Aucun vendeur trouvé</div>
                                    <div class="text-sm">
                                        {{
                                            filtres.recherche || filtres.statut || filtres.agence_uuid
                                                ? 'Essayez de modifier vos critères de recherche'
                                                : "Aucun vendeur n'a encore été ajouté"
                                        }}
                                    </div>
                                    <button
                                        v-if="!filtres.recherche && !filtres.statut && !filtres.agence_uuid"
                                        @click="ouvrirFormulaire('add')"
                                        class="mt-4 rounded-lg bg-orange-500 px-6 py-2 text-white transition-colors duration-200 hover:bg-orange-600"
                                    >
                                        ➕ Ajouter le premier vendeur
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-for="vendeur in vendeursFiltres" :key="vendeur.id" class="transition-colors duration-200 hover:bg-orange-50">
                            <td class="px-6 py-4">
                                <span class="font-mono text-lg font-bold text-orange-600">{{ vendeur.code }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <div>
                                    <div class="font-semibold text-gray-800">{{ vendeur.nom_complet }}</div>
                                    <div v-if="vendeur.email" class="text-sm text-gray-500">{{ vendeur.email }}</div>
                                    <div v-if="vendeur.telephone" class="text-sm text-gray-500">📞 {{ vendeur.telephone }}</div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span :class="getStatutBadgeClass(vendeur.statut)" class="rounded-full px-3 py-1 text-xs font-medium">
                                    {{ vendeur.statut_label }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-600">
                                    {{ vendeur.agence?.libelle || 'Non assignée' }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-medium">CA: {{ formatMontant(vendeur.chiffre_affaires_actuel) }}</span>
                                        <span class="text-xs text-gray-500">/ {{ formatMontant(vendeur.objectif_mensuel) }}</span>
                                    </div>
                                    <div class="h-2 w-full rounded-full bg-gray-200">
                                        <div
                                            class="h-2 rounded-full bg-green-500"
                                            :style="{ width: Math.min(vendeur.realisation_mensuelle || 0, 100) + '%' }"
                                        ></div>
                                    </div>
                                    <div class="text-xs text-gray-600">{{ trimDecimalZeros((vendeur.realisation_mensuelle || 0).toFixed(1)) }}%</div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    <button
                                        @click="ouvrirModalMotDePasse(vendeur)"
                                        class="flex items-center gap-1 rounded-lg bg-yellow-500 px-3 py-1 text-sm text-white transition-colors duration-200 hover:bg-yellow-600"
                                        title="Réinitialiser le mot de passe"
                                    >
                                        <span>🔑</span> Mot de passe
                                    </button>
                                    <button
                                        @click="ouvrirFormulaire('edition', vendeur)"
                                        class="flex items-center gap-1 rounded-lg bg-blue-500 px-3 py-1 text-sm text-white transition-colors duration-200 hover:bg-blue-600"
                                    >
                                        <span>✏️</span> Modifier
                                    </button>
                                    <button
                                        @click="supprimerVendeur(routeIdentifier(vendeur))"
                                        class="flex items-center gap-1 rounded-lg bg-red-500 px-3 py-1 text-sm text-white transition-colors duration-200 hover:bg-red-600"
                                    >
                                        <span>🗑️</span> Supprimer
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal du formulaire -->
        <div v-if="showModal" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black p-4">
            <div class="max-h-[90vh] w-full max-w-6xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                <!-- En-tête du modal -->
                <div class="sticky top-0 rounded-t-2xl bg-gradient-to-r from-orange-600 to-red-600 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <h2 class="flex items-center gap-3 text-2xl font-bold">
                            <span v-if="formMode === 'add'">🆕 Nouveau vendeur</span>
                            <span v-else>✏️ Modifier vendeur</span>
                        </h2>
                        <button @click="fermerModal" class="text-2xl text-white hover:text-gray-200">✕</button>
                    </div>
                </div>

                <!-- Contenu du formulaire -->
                <div class="p-6">
                    <!-- Indicateur des champs obligatoires -->
                    <div class="mb-6 rounded-xl border border-yellow-200 bg-yellow-50 p-4">
                        <div class="mb-2 flex items-center gap-2">
                            <span class="font-bold text-yellow-600">⚠️</span>
                            <span class="font-medium text-yellow-800">Champs obligatoires</span>
                        </div>
                        <p class="text-sm text-yellow-700">
                            Les champs marqués d'un <span class="font-bold text-red-500">*</span> sont obligatoires.
                        </p>
                    </div>

                    <!-- Affichage du code généré -->
                    <div v-if="formMode === 'add' && form.code" class="mb-6 rounded-xl border border-orange-200 bg-orange-50 p-4">
                        <div class="flex items-center gap-3">
                            <span class="font-bold text-orange-600">📊</span>
                            <div>
                                <div class="text-sm font-medium text-orange-600">Code Vendeur Attribué</div>
                                <div class="font-mono text-lg font-bold text-orange-800">{{ form.code }}</div>
                            </div>
                        </div>
                    </div>

                    <form @submit.prevent="enregistrer" class="space-y-6">
                        <!-- Section Informations Principales -->
                        <div class="rounded-xl border border-gray-200 bg-white p-6">
                            <h3 class="mb-4 text-lg font-semibold text-gray-800">👤 Informations Principales</h3>
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700"> Code <span class="font-bold text-red-500">*</span> </label>
                                    <input
                                        v-model="form.code"
                                        type="text"
                                        required
                                        readonly
                                        class="w-full cursor-not-allowed rounded-xl border border-orange-300 bg-orange-50 px-4 py-2 font-mono text-lg text-orange-800 shadow-sm"
                                        :placeholder="formMode === 'add' ? 'Généré automatiquement' : 'Code du vendeur'"
                                    />
                                    <p class="mt-1 text-xs text-gray-500">Code unique généré automatiquement</p>
                                </div>
                                <div v-if="formMode === 'edition' && form.code">
                                    <label class="mb-2 block font-medium text-orange-700">Statut</label>
                                    <div class="w-full rounded-xl border border-green-300 bg-green-50 px-4 py-2 font-medium text-green-700 shadow-sm">
                                        ✅ Code vendeur actif
                                    </div>
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700"> Nom <span class="font-bold text-red-500">*</span> </label>
                                    <input
                                        v-model="form.nom"
                                        type="text"
                                        required
                                        @input="onNomChange"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Nom de famille"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Prénom</label>
                                    <input
                                        v-model="form.prenom"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Prénom"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations de Contact -->
                        <div class="rounded-xl border border-gray-200 bg-white p-6">
                            <h3 class="mb-4 text-lg font-semibold text-gray-800">📞 Informations de Contact</h3>
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">
                                        Email
                                        <span class="ml-1 text-red-500">*</span>
                                    </label>
                                    <input
                                        v-model="form.email"
                                        type="email"
                                        required
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="email@exemple.com"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Téléphone fixe</label>
                                    <input
                                        v-model="form.telephone"
                                        type="tel"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Numéro de téléphone"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Téléphone portable</label>
                                    <input
                                        v-model="form.telephone_portable"
                                        type="tel"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Numéro portable"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations Professionnelles -->
                        <div class="rounded-xl border border-gray-200 bg-white p-6">
                            <h3 class="mb-4 text-lg font-semibold text-gray-800">💼 Informations Professionnelles</h3>
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-4">
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Matricule</label>
                                    <input
                                        v-model="form.matricule"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Numéro matricule"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Date d'embauche</label>
                                    <input
                                        v-model="form.date_embauche"
                                        type="date"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Statut</label>
                                    <select
                                        v-model="form.statut"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                    >
                                        <option value="actif">Actif</option>
                                        <option value="inactif">Inactif</option>
                                        <option value="en_conge">En congé</option>
                                        <option value="licencie">Licencié</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Poste</label>
                                    <input
                                        v-model="form.poste"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Poste occupé"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Département</label>
                                    <input
                                        v-model="form.departement"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Département"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Superviseur</label>
                                    <input
                                        v-model="form.superviseur"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Nom du superviseur"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700"> Agence <span class="font-bold text-red-500">*</span> </label>
                                    <select
                                        v-model="form.agence_uuid"
                                        required
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        :disabled="isAgencesLoading"
                                    >
                                        <option value="">
                                            {{
                                                isAgencesLoading
                                                    ? '-- Chargement des agences... --'
                                                    : `--
                                            Sélectionner une agence (${nombreAgences} disponibles) --`
                                            }}
                                        </option>
                                        <option
                                            v-for="agence in Array.isArray(agences) ? agences.filter((a) => a && (a.uuid || a.id)) : []"
                                            :key="agence.uuid || agence.id"
                                            :value="agence.uuid || agence.id"
                                        >
                                            {{ agence.libelle || agence.identifiant || 'Agence sans nom' }}
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations Géographiques -->
                        <div class="rounded-xl border border-gray-200 bg-white p-6">
                            <h3 class="mb-4 text-lg font-semibold text-gray-800">📍 Informations Géographiques</h3>
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Adresse</label>
                                    <textarea
                                        v-model="form.adresse"
                                        rows="3"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Adresse complète"
                                    ></textarea>
                                </div>
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div>
                                        <label class="mb-2 block font-medium text-gray-700">Ville</label>
                                        <input
                                            v-model="form.ville"
                                            type="text"
                                            class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                            placeholder="Ville"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-2 block font-medium text-gray-700">Pays</label>
                                        <input
                                            v-model="form.pays"
                                            type="text"
                                            class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                            placeholder="Pays"
                                        />
                                    </div>
                                    <div>
                                        <label class="mb-2 block font-medium text-gray-700">Zone géographique</label>
                                        <input
                                            v-model="form.zone_geographique"
                                            type="text"
                                            class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                            placeholder="Zone de travail"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations Commerciales -->
                        <div class="rounded-xl border border-green-200 bg-gradient-to-r from-green-50 to-blue-50 p-6">
                            <h3 class="mb-4 text-lg font-semibold text-green-800">💰 Informations Commerciales</h3>
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-4">
                                <div>
                                    <label class="mb-2 block font-medium text-green-700">Commission de base (%)</label>
                                    <input
                                        v-model="form.commission_base"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        class="w-full rounded-xl border border-green-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-green-400 focus:ring-2 focus:ring-green-400 focus:outline-none"
                                        placeholder="0"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-green-700">Commission supplémentaire (%)</label>
                                    <input
                                        v-model="form.commission_supplementaire"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        class="w-full rounded-xl border border-green-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-green-400 focus:ring-2 focus:ring-green-400 focus:outline-none"
                                        placeholder="0"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-green-700">Objectif mensuel (FCFA)</label>
                                    <input
                                        v-model="form.objectif_mensuel"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        class="w-full rounded-xl border border-green-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-green-400 focus:ring-2 focus:ring-green-400 focus:outline-none"
                                        placeholder="0"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-green-700">Objectif annuel (FCFA)</label>
                                    <input
                                        v-model="form.objectif_annuel"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        class="w-full rounded-xl border border-green-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-green-400 focus:ring-2 focus:ring-green-400 focus:outline-none"
                                        placeholder="0"
                                    />
                                </div>
                                <div v-if="formMode === 'edition'">
                                    <label class="mb-2 block font-medium text-green-700">Chiffre d'affaires actuel (FCFA)</label>
                                    <input
                                        v-model="form.chiffre_affaires_actuel"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        class="w-full rounded-xl border border-green-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-green-400 focus:ring-2 focus:ring-green-400 focus:outline-none"
                                        placeholder="0"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations Bancaires -->
                        <div class="rounded-xl border border-gray-200 bg-white p-6">
                            <h3 class="mb-4 text-lg font-semibold text-gray-800">🏦 Informations Bancaires</h3>
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Banque</label>
                                    <input
                                        v-model="form.banque"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Nom de la banque"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Numéro de compte</label>
                                    <input
                                        v-model="form.numero_compte"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Numéro de compte"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Code banque</label>
                                    <input
                                        v-model="form.code_banque"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Code banque"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations Administratives -->
                        <div class="rounded-xl border border-gray-200 bg-white p-6">
                            <h3 class="mb-4 text-lg font-semibold text-gray-800">📋 Informations Administratives</h3>
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-4">
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Numéro CNI</label>
                                    <input
                                        v-model="form.numero_cni"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Numéro CNI"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Date de naissance</label>
                                    <input
                                        v-model="form.date_naissance"
                                        type="date"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Lieu de naissance</label>
                                    <input
                                        v-model="form.lieu_naissance"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Lieu de naissance"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Sexe</label>
                                    <select
                                        v-model="form.sexe"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                    >
                                        <option value="">Sélectionner</option>
                                        <option value="M">Masculin</option>
                                        <option value="F">Féminin</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations Supplémentaires -->
                        <div class="rounded-xl border border-gray-200 bg-white p-6">
                            <h3 class="mb-4 text-lg font-semibold text-gray-800">📝 Informations Supplémentaires</h3>
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Notes</label>
                                    <textarea
                                        v-model="form.notes"
                                        rows="3"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Notes et observations..."
                                    ></textarea>
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Compétences</label>
                                    <textarea
                                        v-model="form.competences"
                                        rows="3"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Compétences et spécialités..."
                                    ></textarea>
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Langues parlées</label>
                                    <input
                                        v-model="form.langues_parlees"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Ex: Français, Anglais, Allemand"
                                    />
                                </div>
                                <div class="space-y-4">
                                    <div class="flex items-center gap-3">
                                        <input
                                            v-model="form.vehicule_personnel"
                                            type="checkbox"
                                            id="vehicule"
                                            class="h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500"
                                        />
                                        <label for="vehicule" class="font-medium text-gray-700">Véhicule personnel</label>
                                    </div>
                                    <div v-if="form.vehicule_personnel">
                                        <label class="mb-2 block font-medium text-gray-700">Permis de conduire</label>
                                        <input
                                            v-model="form.permis_conduire"
                                            type="text"
                                            class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                            placeholder="Type de permis"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section Contact d'urgence -->
                        <div class="rounded-xl border border-gray-200 bg-white p-6">
                            <h3 class="mb-4 text-lg font-semibold text-gray-800">🚨 Contact d'urgence</h3>
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Nom du contact</label>
                                    <input
                                        v-model="form.contact_urgence_nom"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Nom du contact d'urgence"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Téléphone</label>
                                    <input
                                        v-model="form.contact_urgence_telephone"
                                        type="tel"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Téléphone d'urgence"
                                    />
                                </div>
                                <div>
                                    <label class="mb-2 block font-medium text-gray-700">Relation</label>
                                    <input
                                        v-model="form.contact_urgence_relation"
                                        type="text"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-2 shadow-sm transition-all duration-200 focus:border-orange-400 focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                        placeholder="Ex: Époux, Parent, Ami"
                                    />
                                </div>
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
                                type="submit"
                                class="rounded-xl bg-orange-600 px-8 py-3 font-semibold text-white shadow-lg transition-all duration-200 hover:bg-orange-700"
                            >
                                {{ formMode === 'add' ? 'Enregistrer' : 'Mettre à jour' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal de réinitialisation de mot de passe -->
        <PasswordResetModal
            :show="showPasswordModal"
            :user="currentUserForPassword"
            user-type="vendeur"
            @close="showPasswordModal = false"
            @success="handlePasswordSuccess"
        />
    </div>
</template>

<script setup>
import axiosInstance from '@/lib/axios';
import { trimDecimalZeros } from '@/lib/numberDisplay';
import { getDownloadUrl } from '@/utils/url';
import { routeIdentifier } from '@/utils/uuidForeignKeys';
import { computed, onMounted, ref } from 'vue';
import PasswordResetModal from '../shared/PasswordResetModal.vue';

const vendeurs = ref([]);
const agences = ref([]);
const showModal = ref(false);
const selectedVendeur = ref(null);
const formMode = ref('add');

// Variables pour la gestion des mots de passe
const showPasswordModal = ref(false);
const currentUserForPassword = ref(null);

// Initialisation des données
const isLoading = ref(false);
const isAgencesLoading = ref(false);

// Filtres et tri
const filtres = ref({
    recherche: '',
    statut: '',
    agence_id: '',
    agence_uuid: null,
});

const tri = ref({
    colonne: 'nom',
    direction: 'asc',
});

// Formulaire
const form = ref({
    code: '',
    nom: '',
    prenom: '',
    email: '',
    telephone: '',
    telephone_portable: '',
    matricule: '',
    date_embauche: '',
    statut: 'actif',
    poste: '',
    departement: '',
    superviseur: '',
    adresse: '',
    ville: '',
    pays: 'Cameroun',
    zone_geographique: '',
    commission_base: 0,
    commission_supplementaire: 0,
    objectif_mensuel: 0,
    objectif_annuel: 0,
    chiffre_affaires_actuel: 0,
    banque: '',
    numero_compte: '',
    code_banque: '',
    numero_cni: '',
    date_naissance: '',
    lieu_naissance: '',
    sexe: '',
    notes: '',
    competences: '',
    langues_parlees: '',
    vehicule_personnel: false,
    permis_conduire: '',
    contact_urgence_nom: '',
    contact_urgence_telephone: '',
    contact_urgence_relation: '',
    agence_id: '',
    agence_uuid: null,
    actif: true,
});

// Computed properties
const totalCA = computed(() => {
    const vendeursArray = Array.isArray(vendeurs.value) ? vendeurs.value : [];
    return vendeursArray.reduce((total, v) => total + (parseFloat(v?.chiffre_affaires_actuel) || 0), 0);
});

const realisationGlobale = computed(() => {
    const vendeursArray = Array.isArray(vendeurs.value) ? vendeurs.value : [];
    const totalObjectif = vendeursArray.reduce((total, v) => total + (parseFloat(v?.objectif_mensuel) || 0), 0);
    return totalObjectif > 0 ? Math.round((totalCA.value / totalObjectif) * 100) : 0;
});

// Statistiques basées sur les filtres
const totalCAFiltre = computed(() => {
    const vendeursFiltresArray = Array.isArray(vendeursFiltres.value) ? vendeursFiltres.value : [];
    return vendeursFiltresArray.reduce((total, v) => total + (parseFloat(v?.chiffre_affaires_actuel) || 0), 0);
});

const realisationGlobaleFiltre = computed(() => {
    const vendeursFiltresArray = Array.isArray(vendeursFiltres.value) ? vendeursFiltres.value : [];
    const totalObjectif = vendeursFiltresArray.reduce((total, v) => total + (parseFloat(v?.objectif_mensuel) || 0), 0);
    return totalObjectif > 0 ? Math.round((totalCAFiltre.value / totalObjectif) * 100) : 0;
});

// Computed pour le nombre d'agences (éviter la boucle)
const nombreAgences = computed(() => {
    return Array.isArray(agences.value) ? agences.value.length : 0;
});

// Vendeurs filtrés et triés
const vendeursFiltres = computed(() => {
    // S'assurer que vendeurs est toujours un tableau et éviter les boucles infinies
    const vendeursArray = Array.isArray(vendeurs.value) ? vendeurs.value : [];
    if (!vendeursArray.length) return [];

    let resultat = [...vendeursArray]; // Créer une copie pour éviter les mutations

    // Filtrage par recherche
    if (filtres.value.recherche && filtres.value.recherche.trim()) {
        const recherche = filtres.value.recherche.toLowerCase().trim();
        resultat = resultat.filter(
            (v) =>
                v &&
                (v.code?.toLowerCase().includes(recherche) ||
                    v.nom?.toLowerCase().includes(recherche) ||
                    v.prenom?.toLowerCase().includes(recherche) ||
                    v.email?.toLowerCase().includes(recherche) ||
                    v.telephone?.includes(recherche)),
        );
    }

    // Filtrage par statut
    if (filtres.value.statut && filtres.value.statut.trim()) {
        resultat = resultat.filter((v) => v && v.statut === filtres.value.statut);
    }

    // Filtrage par agence (UUID prioritaire, compatibilité ID)
    if (filtres.value.agence_uuid) {
        resultat = resultat.filter((v) => v && v.agence_uuid === filtres.value.agence_uuid);
    } else if (filtres.value.agence_id && filtres.value.agence_id !== '') {
        resultat = resultat.filter((v) => v && String(v.agence_id) === String(filtres.value.agence_id));
    }

    // Tri
    if (tri.value.colonne && tri.value.direction) {
        resultat.sort((a, b) => {
            let aValue, bValue;

            switch (tri.value.colonne) {
                case 'code':
                    aValue = a.code || '';
                    bValue = b.code || '';
                    break;
                case 'nom':
                    aValue = a.nom_complet || '';
                    bValue = b.nom_complet || '';
                    break;
                case 'statut':
                    aValue = a.statut || '';
                    bValue = b.statut || '';
                    break;
                case 'agence':
                    aValue = a.agence?.libelle || '';
                    bValue = b.agence?.libelle || '';
                    break;
                case 'performance':
                    aValue = a.realisation_mensuelle || 0;
                    bValue = b.realisation_mensuelle || 0;
                    break;
                default:
                    aValue = a.nom || '';
                    bValue = b.nom || '';
            }

            if (tri.value.direction === 'asc') {
                return aValue > bValue ? 1 : -1;
            } else {
                return aValue < bValue ? 1 : -1;
            }
        });
    }

    return resultat;
});

// Fonctions utilitaires
const formatMontant = (montant) => {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XAF',
        minimumFractionDigits: 0,
    }).format(montant || 0);
};

const getStatutBadgeClass = (statut) => {
    const classes = {
        actif: 'bg-green-100 text-green-800',
        inactif: 'bg-gray-100 text-gray-800',
        en_conge: 'bg-orange-100 text-orange-800',
        licencie: 'bg-red-100 text-red-800',
    };
    return classes[statut] || 'bg-gray-100 text-gray-800';
};

// Chargement des vendeurs
const chargerVendeurs = async () => {
    if (isLoading.value) return; // Éviter les appels multiples
    isLoading.value = true;
    try {
        const response = await axiosInstance.get('/vendeurs');
        // Gérer à la fois les réponses paginées et les tableaux simples
        if (response.data && Array.isArray(response.data)) {
            vendeurs.value = response.data;
        } else if (response.data && response.data.data && Array.isArray(response.data.data)) {
            // Si c'est une réponse paginée
            vendeurs.value = response.data.data;
        } else {
            vendeurs.value = [];
        }
    } catch (error) {
        console.error('Erreur lors du chargement des vendeurs:', error);
        vendeurs.value = []; // S'assurer que vendeurs.value reste un tableau
    } finally {
        isLoading.value = false;
    }
};

// Chargement des agences
const chargerAgences = async () => {
    if (isAgencesLoading.value) return; // Éviter les appels multiples
    isAgencesLoading.value = true;
    try {
        const response = await axiosInstance.get('/agences');
        // La réponse est paginée, on récupère les données
        const data = response.data.data || response.data || [];
        // S'assurer que les données sont bien un tableau
        agences.value = Array.isArray(data) ? data : [];
    } catch (error) {
        console.error('Erreur lors du chargement des agences:', error);
        agences.value = [];
    } finally {
        isAgencesLoading.value = false;
    }
};

// Ouverture du formulaire
const ouvrirFormulaire = (mode, vendeur = null) => {
    formMode.value = mode;
    selectedVendeur.value = vendeur;

    if (mode === 'edition' && vendeur) {
        // Conversion des dates pour le format HTML input
        const vendeurData = { ...vendeur };

        // Convertir les dates ISO en format yyyy-MM-dd pour les inputs HTML
        if (vendeurData.date_embauche) {
            vendeurData.date_embauche = new Date(vendeurData.date_embauche).toISOString().split('T')[0];
        }
        if (vendeurData.date_naissance) {
            vendeurData.date_naissance = new Date(vendeurData.date_naissance).toISOString().split('T')[0];
        }

        // Assigner les données sans déclencher de réactivité excessive
        Object.keys(form.value).forEach((key) => {
            if (vendeurData.hasOwnProperty(key)) {
                form.value[key] = vendeurData[key];
            }
        });
    } else {
        // Réinitialiser le formulaire pour un nouvel ajout
        const defaultForm = {
            code: '',
            nom: '',
            prenom: '',
            email: '',
            telephone: '',
            telephone_portable: '',
            matricule: '',
            date_embauche: '',
            statut: 'actif',
            poste: '',
            departement: '',
            superviseur: '',
            adresse: '',
            ville: '',
            pays: 'Cameroun',
            zone_geographique: '',
            commission_base: 0,
            commission_supplementaire: 0,
            objectif_mensuel: 0,
            objectif_annuel: 0,
            chiffre_affaires_actuel: 0,
            banque: '',
            numero_compte: '',
            code_banque: '',
            numero_cni: '',
            date_naissance: '',
            lieu_naissance: '',
            sexe: '',
            notes: '',
            competences: '',
            langues_parlees: '',
            vehicule_personnel: false,
            permis_conduire: '',
            contact_urgence_nom: '',
            contact_urgence_telephone: '',
            contact_urgence_relation: '',
            agence_id: '',
            agence_uuid: null,
            actif: true,
        };

        // Assigner les valeurs par défaut
        Object.keys(form.value).forEach((key) => {
            if (defaultForm.hasOwnProperty(key)) {
                form.value[key] = defaultForm[key];
            }
        });

        // Générer automatiquement le code pour un nouvel ajout
        genererCodeVendeur();
    }

    showModal.value = true;
};

// Génération automatique du code vendeur
const genererCodeVendeur = async () => {
    try {
        const response = await axiosInstance.post('/comptabilite/generer-code-vendeur', {
            nom: form.value.nom || 'Vendeur',
        });
        if (response.data.code) {
            form.value.code = response.data.code;
        }
    } catch (error) {
        console.error('Erreur lors de la génération du code vendeur:', error);
    }
};

// Fermeture du modal
const fermerModal = () => {
    showModal.value = false;
    selectedVendeur.value = null;
};

// Validation du formulaire
const validerFormulaire = () => {
    const erreurs = [];

    // Champs obligatoires
    if (!form.value.nom || form.value.nom.trim() === '') {
        erreurs.push('Le nom du vendeur est obligatoire');
    }

    if (!form.value.agence_uuid && !form.value.agence_id) {
        erreurs.push("L'agence est obligatoire");
    }

    // Validation du statut
    const statutsValides = ['actif', 'inactif', 'en_conge', 'licencie'];
    if (form.value.statut && !statutsValides.includes(form.value.statut)) {
        erreurs.push(`Le statut doit être l'un des suivants : ${statutsValides.join(', ')}`);
    }

    // Validation des valeurs numériques
    if (form.value.commission_base && (form.value.commission_base < 0 || form.value.commission_base > 100)) {
        erreurs.push('La commission de base doit être comprise entre 0 et 100%');
    }

    if (form.value.commission_supplementaire && (form.value.commission_supplementaire < 0 || form.value.commission_supplementaire > 100)) {
        erreurs.push('La commission supplémentaire doit être comprise entre 0 et 100%');
    }

    if (form.value.objectif_mensuel && form.value.objectif_mensuel < 0) {
        erreurs.push("L'objectif mensuel ne peut pas être négatif");
    }

    if (form.value.objectif_annuel && form.value.objectif_annuel < 0) {
        erreurs.push("L'objectif annuel ne peut pas être négatif");
    }

    if (form.value.chiffre_affaires_actuel && form.value.chiffre_affaires_actuel < 0) {
        erreurs.push("Le chiffre d'affaires ne peut pas être négatif");
    }

    // Validation des dates
    if (form.value.date_embauche) {
        const dateEmbauche = new Date(form.value.date_embauche);
        if (isNaN(dateEmbauche.getTime())) {
            erreurs.push("La date d'embauche n'est pas valide");
        }
    }

    if (form.value.date_naissance) {
        const dateNaissance = new Date(form.value.date_naissance);
        if (isNaN(dateNaissance.getTime())) {
            erreurs.push("La date de naissance n'est pas valide");
        }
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
            commission_base: parseFloat(form.value.commission_base) || 0,
            commission_supplementaire: parseFloat(form.value.commission_supplementaire) || 0,
            objectif_mensuel: parseFloat(form.value.objectif_mensuel) || 0,
            objectif_annuel: parseFloat(form.value.objectif_annuel) || 0,
            chiffre_affaires_actuel: parseFloat(form.value.chiffre_affaires_actuel) || 0,
            vehicule_personnel: Boolean(form.value.vehicule_personnel),
            // S'assurer que le statut est valide
            statut: form.value.statut || 'actif',
        };

        // Conversion des dates vides en null
        if (!donnees.date_embauche) donnees.date_embauche = null;
        if (!donnees.date_naissance) donnees.date_naissance = null;

        // Nettoyer les champs vides
        Object.keys(donnees).forEach((key) => {
            if (donnees[key] === '' || donnees[key] === undefined) {
                donnees[key] = null;
            }
        });

        if (formMode.value === 'add') {
            await axiosInstance.post('/vendeurs', donnees);
        } else if (formMode.value === 'edition') {
            await axiosInstance.put(`/vendeurs/${routeIdentifier(selectedVendeur.value)}`, donnees);
        }

        fermerModal();
        chargerVendeurs();
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);

        if (error.response && error.response.data) {
            const responseData = error.response.data;

            if (responseData.message) {
                alert('Erreur: ' + responseData.message);
            } else if (responseData.errors) {
                const errors = responseData.errors;
                const errorMessages = Object.keys(errors)
                    .map((key) => `${key}: ${errors[key].join(', ')}`)
                    .join('\n');
                alert('Erreurs de validation:\n' + errorMessages);
            } else {
                alert('Erreur lors de la sauvegarde du vendeur.');
            }
        } else {
            alert('Erreur lors de la sauvegarde du vendeur.');
        }
    }
};

// Suppression
const supprimerVendeur = async (id) => {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce vendeur ?')) {
        try {
            await axiosInstance.delete(`/vendeurs/${id}`);
            chargerVendeurs();
        } catch (error) {
            console.error('Erreur lors de la suppression:', error);
            alert('Erreur lors de la suppression du vendeur.');
        }
    }
};

// Export
const exporter = (format) => {
    const params = new URLSearchParams();
    if (filtres.value.recherche) params.append('recherche', filtres.value.recherche);
    if (filtres.value.statut) params.append('statut', filtres.value.statut);
    if (filtres.value.agence_uuid) params.append('agence_uuid', filtres.value.agence_uuid);

    const query = params.toString();
    window.open(getDownloadUrl(`/export/vendeurs.${format}${query ? `?${query}` : ''}`), '_blank');
};

// Fonctions de filtrage et tri
const reinitialiserFiltres = () => {
    filtres.value = {
        recherche: '',
        statut: '',
        agence_id: '',
        agence_uuid: null,
    };
};

const trierPar = (colonne) => {
    if (tri.value.colonne === colonne) {
        tri.value.direction = tri.value.direction === 'asc' ? 'desc' : 'asc';
    } else {
        tri.value.colonne = colonne;
        tri.value.direction = 'asc';
    }
};

// Supprimer le watcher problématique et le remplacer par une fonction manuelle
// watch(
//     () => form.value.nom,
//     async (newNom, oldNom) => {
//         // Éviter la boucle infinie en vérifiant que le nom a vraiment changé
//         if (formMode.value === 'add' && newNom && newNom !== oldNom && newNom.trim() !== '') {
//             try {
//                 const response = await axiosInstance.post('/comptabilite/generer-code-vendeur', {
//                     nom: newNom,
//                 });
//                 if (response.data.code) {
//                     form.value.code = response.data.code;
//                 }
//             } catch (error) {
//                 console.error('Erreur lors de la génération du code vendeur:', error);
//             }
//         }
//     },
//     { immediate: false }, // Ne pas exécuter immédiatement pour éviter la boucle
// );

// Fonction pour générer le code quand le nom change (appelée manuellement)
const onNomChange = async () => {
    if (formMode.value === 'add' && form.value.nom && form.value.nom.trim() !== '') {
        try {
            const response = await axiosInstance.post('/comptabilite/generer-code-vendeur', {
                nom: form.value.nom,
            });
            if (response.data.code) {
                form.value.code = response.data.code;
            }
        } catch (error) {
            console.error('Erreur lors de la génération du code vendeur:', error);
        }
    }
};

// Méthodes pour la gestion des mots de passe
const ouvrirModalMotDePasse = (vendeur) => {
    currentUserForPassword.value = vendeur;
    showPasswordModal.value = true;
};

const handlePasswordSuccess = (data) => {
    alert(
        `✅ Mot de passe réinitialisé avec succès pour ${data.user.name}\n\nNouveau mot de passe : ${data.password}\n\n(Le mot de passe a été copié dans le presse-papier)`,
    );
    showPasswordModal.value = false;
};

// Initialisation
onMounted(async () => {
    // Charger les données de manière séquentielle pour éviter les conflits
    await chargerAgences();
    await chargerVendeurs();
});
</script>

<style scoped>
/* Styles personnalisés si nécessaire */
</style>
