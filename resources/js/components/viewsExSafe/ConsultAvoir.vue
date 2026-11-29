<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <h1 class="mb-6 text-3xl font-bold" :class="isConsultationMode ? 'text-blue-700' : isActionMode ? 'text-orange-700' : 'text-blue-700'">
            {{ isConsultationMode ? '📋 Afficher les Avoirs' : isActionMode ? '⚙️ Actions sur les Avoirs' : '📄 Consultation des Avoirs' }}
        </h1>

        <!-- Statistiques -->
        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            <div class="rounded-lg border-l-4 border-blue-500 bg-white p-4 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-blue-100 p-2">
                        <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                            ></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Avoirs</p>
                        <p class="text-2xl font-bold text-gray-900">{{ stats.totalAvoirs }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border-l-4 border-green-500 bg-white p-4 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-green-100 p-2">
                        <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"
                            ></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Montant TTC</p>
                        <p class="text-xl leading-tight font-bold break-words text-gray-900 2xl:text-2xl">{{ formatMontant(stats.montantTTC) }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border-l-4 border-cyan-500 bg-white p-4 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-cyan-100 p-2">
                        <svg class="h-6 w-6 text-cyan-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7h16M4 12h16M4 17h10"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total HT</p>
                        <p class="text-xl leading-tight font-bold break-words text-gray-900 2xl:text-2xl">{{ formatMontant(stats.montantHT) }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border-l-4 border-purple-500 bg-white p-4 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-purple-100 p-2">
                        <svg class="h-6 w-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M11 11V7a4 4 0 118 0v4m-4 4v2m-7 4h14a2 2 0 002-2v-6a2 2 0 00-2-2H8a2 2 0 00-2 2v6a2 2 0 002 2z"
                            ></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total TVA</p>
                        <p class="text-xl leading-tight font-bold break-words text-gray-900 2xl:text-2xl">{{ formatMontant(stats.montantTVA) }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border-l-4 border-orange-500 bg-white p-4 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-orange-100 p-2">
                        <svg class="h-6 w-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l2 2 4-4M7 4h10l2 4-7 12L5 8l2-4z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Précompte</p>
                        <p class="text-xl leading-tight font-bold break-words text-gray-900 2xl:text-2xl">
                            {{ formatMontant(stats.montantPrecompte) }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border-l-4 border-yellow-500 bg-white p-4 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-yellow-100 p-2">
                        <svg class="h-6 w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                            ></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">En Attente</p>
                        <p class="text-2xl font-bold text-gray-900">{{ stats.enAttente }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border-l-4 border-red-500 bg-white p-4 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-red-100 p-2">
                        <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                            ></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Validés</p>
                        <p class="text-2xl font-bold text-gray-900">{{ stats.valides }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres de recherche -->
        <div class="mb-6 rounded-lg bg-white p-6 shadow">
            <h2 class="mb-4 text-lg font-semibold text-gray-800">🔍 Filtres de Recherche</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3 lg:grid-cols-6">
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Client</label>
                    <input
                        v-model="filtres.client"
                        type="text"
                        placeholder="Nom du client..."
                        @input="rechercherAvoirs"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                    />
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Numéro Avoir</label>
                    <input
                        v-model="filtres.numeroAvoir"
                        type="text"
                        placeholder="Numéro..."
                        @input="rechercherAvoirs"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                    />
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Agence</label>
                    <select
                        v-model="filtres.agence_id"
                        @change="rechercherAvoirs"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                    >
                        <option value="">Toutes les agences</option>
                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                            {{ agence.libelle }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Statut</label>
                    <select
                        v-model="filtres.statut"
                        @change="rechercherAvoirs"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                    >
                        <option value="">Tous les statuts</option>
                        <option value="en_attente">En attente</option>
                        <option value="valide">Validé</option>
                        <option value="annule">Annulé</option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Date Début</label>
                    <input
                        v-model="filtres.dateDebut"
                        type="date"
                        @change="rechercherAvoirs"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                    />
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Date Fin</label>
                    <input
                        v-model="filtres.dateFin"
                        type="date"
                        @change="rechercherAvoirs"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                    />
                </div>
            </div>

            <div class="mt-4 flex justify-end space-x-3">
                <button @click="reinitialiserFiltres" class="rounded-md bg-gray-100 px-4 py-2 text-gray-600 transition-colors hover:bg-gray-200">
                    🔄 Réinitialiser
                </button>
                <button @click="rechercherAvoirs" class="rounded-md bg-blue-600 px-4 py-2 text-white transition-colors hover:bg-blue-700">
                    🔍 Rechercher
                </button>
                <button @click="ouvrirModalNoteListe" class="rounded-md bg-purple-600 px-4 py-2 text-white transition-colors hover:bg-purple-700">
                    📄 Imprimer la liste
                </button>
            </div>
        </div>

        <!-- Tableau des avoirs -->
        <div class="rounded-lg bg-white shadow">
            <div class="border-b border-gray-200 p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-800">📋 Liste des Avoirs</h2>
                    <div class="flex space-x-2">
                        <button @click="exporterExcel" class="rounded-md bg-green-100 px-4 py-2 text-green-600 transition-colors hover:bg-green-200">
                            📊 Excel
                        </button>
                        <button @click="exporterPDF" class="rounded-md bg-red-100 px-4 py-2 text-red-600 transition-colors hover:bg-red-200">
                            📄 PDF
                        </button>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto" :class="{ 'min-h-96': avoirs.length > 0 && avoirs.length <= 3 }">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Code avoir</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Client</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Montant HT</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">TVA</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Précompte</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Montant TTC</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Créé par</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Validé par</th>
                            <th class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        <tr
                            v-for="avoir in avoirs"
                            :key="avoir.id"
                            :class="[
                                'border-b',
                                avoir.statut === 'annule' || avoir.statut === 'annulé' || avoir.statut === 'annulee' || avoir.statut === 'annulée'
                                    ? 'border-red-200 bg-red-50 hover:bg-red-100'
                                    : 'border-gray-200 hover:bg-gray-50',
                            ]"
                        >
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    :class="[
                                        'text-sm',
                                        avoir.statut === 'annule' ||
                                        avoir.statut === 'annulé' ||
                                        avoir.statut === 'annulee' ||
                                        avoir.statut === 'annulée'
                                            ? 'text-red-600'
                                            : 'text-gray-900',
                                    ]"
                                >
                                    {{ formatDate(avoir.date_avoir || avoir.created_at) }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    :class="[
                                        'text-sm font-medium',
                                        avoir.statut === 'annule' ||
                                        avoir.statut === 'annulé' ||
                                        avoir.statut === 'annulee' ||
                                        avoir.statut === 'annulée'
                                            ? 'text-red-600'
                                            : 'text-blue-600',
                                    ]"
                                >
                                    {{ avoir.numero_avoir || avoir.code_avoir || 'N/A' }}
                                </div>
                            </td>
                            <td
                                :class="[
                                    'px-6 py-4 text-sm whitespace-nowrap',
                                    avoir.statut === 'annule' || avoir.statut === 'annulé' || avoir.statut === 'annulee' || avoir.statut === 'annulée'
                                        ? 'text-red-600'
                                        : 'text-gray-900',
                                ]"
                            >
                                {{ avoir.client_nom || (avoir.client ? avoir.client.nom : 'Client inconnu') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    :class="[
                                        'text-sm font-semibold',
                                        avoir.statut === 'annule' ||
                                        avoir.statut === 'annulé' ||
                                        avoir.statut === 'annulee' ||
                                        avoir.statut === 'annulée'
                                            ? 'text-red-600'
                                            : 'text-gray-900',
                                    ]"
                                >
                                    {{ formatMontant(avoir.montant_ht) }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-blue-700">
                                    {{ formatMontant(avoir.montant_tva) }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-orange-700">
                                    {{ formatMontant(avoir.montant_precompte) }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    :class="[
                                        'text-sm font-semibold',
                                        avoir.statut === 'annule' ||
                                        avoir.statut === 'annulé' ||
                                        avoir.statut === 'annulee' ||
                                        avoir.statut === 'annulée'
                                            ? 'text-red-600'
                                            : 'text-gray-900',
                                    ]"
                                >
                                    {{ formatMontant(avoir.montant_ttc) }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex flex-col items-start gap-1">
                                    <span :class="getStatutClass(avoir.statut)" class="rounded-full px-2 py-1 text-xs font-medium">
                                        {{ getStatutLabel(avoir.statut) }}
                                    </span>
                                    <span
                                        v-if="
                                            (avoir.statut === 'annule' ||
                                                avoir.statut === 'annulé' ||
                                                avoir.statut === 'annulee' ||
                                                avoir.statut === 'annulée') &&
                                            avoir.annule_par_nom &&
                                            avoir.annule_par_nom !== '-'
                                        "
                                        class="mt-1 text-xs font-semibold text-red-600"
                                        title="Annulé par"
                                    >
                                        {{ avoir.annule_par_nom }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    :class="[
                                        'text-sm',
                                        avoir.statut === 'annule' ||
                                        avoir.statut === 'annulé' ||
                                        avoir.statut === 'annulee' ||
                                        avoir.statut === 'annulée'
                                            ? 'text-red-600'
                                            : 'text-gray-900',
                                    ]"
                                >
                                    {{ avoir.cree_par_nom || '-' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    :class="[
                                        'text-sm',
                                        avoir.statut === 'valide' ||
                                        avoir.statut === 'validee' ||
                                        avoir.statut === 'validé' ||
                                        avoir.statut === 'validée'
                                            ? 'font-medium text-green-700'
                                            : 'text-gray-500',
                                    ]"
                                    :title="
                                        (avoir.statut === 'valide' ||
                                            avoir.statut === 'validee' ||
                                            avoir.statut === 'validé' ||
                                            avoir.statut === 'validée') &&
                                        avoir.valide_par_nom
                                            ? 'Validé par ' + avoir.valide_par_nom
                                            : ''
                                    "
                                >
                                    {{
                                        (avoir.statut === 'valide' ||
                                            avoir.statut === 'validee' ||
                                            avoir.statut === 'validé' ||
                                            avoir.statut === 'validée') &&
                                        avoir.valide_par_nom &&
                                        avoir.valide_par_nom !== '-'
                                            ? avoir.valide_par_nom
                                            : '-'
                                    }}
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm font-medium whitespace-nowrap">
                                <DocumentActionsMenu
                                    document-type="avoir"
                                    :document-id="avoir.id"
                                    :label="avoir.numero_avoir || avoir.code_avoir || 'avoir'"
                                    @duplicated="chargerAvoirs"
                                >
                                    <template #default="{ itemClass, close }">
                                        <!-- Bouton Voir détail - toujours visible -->
                                        <button
                                            @click="
                                                voirDetails(avoir);
                                                close();
                                            "
                                            :class="itemClass"
                                            title="Voir les détails"
                                        >
                                            <span aria-hidden="true">👁️</span><span>Voir le détail</span>
                                        </button>

                                        <button
                                            :disabled="avoir.statut !== 'en_attente'"
                                            @click="
                                                modifierAvoir(avoir);
                                                close();
                                            "
                                            :class="itemClass"
                                            title="Modifier complètement l'avoir"
                                        >
                                            <span aria-hidden="true">✏️</span><span>Modifier</span>
                                        </button>

                                        <!-- Bouton Imprimer - toujours visible -->
                                        <button @click="imprimerAvoir(avoir)" :class="itemClass" title="Imprimer">
                                            <span aria-hidden="true">🖨️</span><span>Imprimer</span>
                                        </button>

                                        <!-- Bouton Valider - visible pour les avoirs en attente avec permission -->
                                        <button
                                            :disabled="avoir.statut !== 'en_attente' || !hasPermission('validate.avoirs')"
                                            @click="validerAvoir(avoir)"
                                            :class="itemClass"
                                            title="Valider l'avoir"
                                        >
                                            <span aria-hidden="true">✅</span><span>Valider</span>
                                        </button>

                                        <!-- Bouton Annuler - visible pour les avoirs en attente -->
                                        <button
                                            :disabled="avoir.statut !== 'en_attente'"
                                            @click="annulerAvoir(avoir)"
                                            :class="itemClass"
                                            title="Annuler l'avoir"
                                        >
                                            <span aria-hidden="true">❌</span><span>Annuler</span>
                                        </button>
                                    </template>
                                </DocumentActionsMenu>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="border-t border-gray-200 bg-white px-4 py-3 sm:px-6">
                <div class="flex items-center justify-between">
                    <div class="flex flex-1 justify-between sm:hidden">
                        <button
                            @click="pagePrecedente"
                            :disabled="pagination.current_page === 1"
                            class="relative inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                        >
                            Précédent
                        </button>
                        <button
                            @click="pageSuivante"
                            :disabled="pagination.current_page === pagination.last_page"
                            class="relative ml-3 inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                        >
                            Suivant
                        </button>
                    </div>
                    <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm text-gray-700">
                                Affichage de <span class="font-medium">{{ pagination.from }}</span> à
                                <span class="font-medium">{{ pagination.to }}</span> sur
                                <span class="font-medium">{{ pagination.total }}</span> résultats
                            </p>
                        </div>
                        <div>
                            <nav class="relative z-0 inline-flex -space-x-px rounded-md shadow-sm">
                                <button
                                    @click="pagePrecedente"
                                    :disabled="pagination.current_page === 1"
                                    class="relative inline-flex items-center rounded-l-md border border-gray-300 bg-white px-2 py-2 text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50"
                                >
                                    Précédent
                                </button>
                                <button
                                    @click="pageSuivante"
                                    :disabled="pagination.current_page === pagination.last_page"
                                    class="relative inline-flex items-center rounded-r-md border border-gray-300 bg-white px-2 py-2 text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50"
                                >
                                    Suivant
                                </button>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Détails Avoir -->
        <div v-if="modalDetails" class="bg-opacity-50 fixed inset-0 z-50 h-full w-full overflow-y-auto bg-gray-600">
            <div class="relative top-20 mx-auto w-11/12 rounded-md border bg-white p-5 shadow-lg md:w-3/4 lg:w-1/2">
                <div class="mt-3">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900">📄 Détails de l'Avoir</h3>
                        <button @click="modalDetails = false" class="text-gray-400 hover:text-gray-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <div v-if="avoirSelectionne" class="space-y-4">
                        <SalesDocumentFilledFields :document="avoirSelectionne" />
                        <!-- Informations générales -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Numéro Avoir</label>
                                <p class="mt-1 text-sm text-gray-900">{{ avoirSelectionne.numero_avoir || avoirSelectionne.code_avoir }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Date</label>
                                <p class="mt-1 text-sm text-gray-900">{{ formatDate(avoirSelectionne.date_avoir) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Client</label>
                                <p class="mt-1 text-sm text-gray-900">
                                    {{ avoirSelectionne.client_nom || (avoirSelectionne.client ? avoirSelectionne.client.nom : 'Client inconnu') }}
                                </p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Statut</label>
                                <span :class="getStatutClass(avoirSelectionne.statut)" class="rounded-full px-2 py-1 text-xs font-medium">
                                    {{ getStatutLabel(avoirSelectionne.statut) }}
                                </span>
                            </div>
                        </div>

                        <!-- Facture de référence -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Facture de Référence</label>
                            <p class="mt-1 text-sm text-gray-900">{{ avoirSelectionne.facture_reference }}</p>
                        </div>

                        <!-- Motif -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Motif</label>
                            <p class="mt-1 text-sm text-gray-900">{{ avoirSelectionne.motif }}</p>
                        </div>

                        <!-- Articles -->
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Articles</label>
                            <div class="overflow-hidden rounded-lg border">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Article</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Quantité</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Prix Unitaire</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Montant HT</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white">
                                        <tr v-for="ligne in avoirSelectionne.lignes" :key="ligne.id">
                                            <td class="px-4 py-2 text-sm text-gray-900">
                                                <div class="font-medium">{{ ligne.article?.nom || ligne.article_nom || 'Article inconnu' }}</div>
                                                <div v-if="ligne.article?.code" class="text-xs text-gray-500">{{ ligne.article.code }}</div>
                                            </td>
                                            <td class="px-4 py-2 text-sm text-gray-900">
                                                <div class="flex items-center space-x-1">
                                                    <span class="font-semibold">{{
                                                        formaterNombreAvoir(Number(ligne.quantite_avoir || ligne.quantite || 0))
                                                    }}</span>
                                                    <span class="text-xs text-gray-600">
                                                        {{
                                                            ligne.type_saisie_retour === 'pack'
                                                                ? conditionnementAvoir(ligne).conditionnement
                                                                : 'pièce(s)'
                                                        }}
                                                    </span>
                                                </div>
                                                <div
                                                    v-if="ligne.type_saisie_retour === 'pack' && ligne.multiplicateur_retour"
                                                    class="mt-1 text-xs text-gray-500"
                                                >
                                                    {{
                                                        conversionConditionnement(
                                                            {
                                                                conditionnement: conditionnementAvoir(ligne).conditionnement,
                                                                conditionnement_libelle: conditionnementAvoir(ligne).libelle,
                                                            },
                                                            ligne.quantite_avoir || ligne.quantite || 0,
                                                            ligne.multiplicateur_retour,
                                                        )
                                                    }}
                                                </div>
                                            </td>
                                            <td class="px-4 py-2 text-sm text-gray-900">
                                                {{ formatMontant(prixUnitaireAvoir(ligne)) }} FCFA
                                                <span v-if="ligne.type_saisie_retour === 'pack'" class="text-xs text-gray-500"
                                                    >/{{ conditionnementAvoir(ligne).conditionnement }}</span
                                                >
                                                <span v-else class="text-xs text-gray-500">/pièce</span>
                                            </td>
                                            <td class="px-4 py-2 text-sm text-gray-900">
                                                {{ formatMontant(ligne.montant_ht || ligne.montant || 0) }} FCFA
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Totaux -->
                        <div class="grid grid-cols-3 gap-4 border-t pt-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Montant HT</label>
                                <p class="mt-1 text-lg font-semibold text-gray-900">{{ formatMontant(avoirSelectionne.montant_ht) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">TVA</label>
                                <p class="mt-1 text-lg font-semibold text-gray-900">{{ formatMontant(avoirSelectionne.montant_tva) }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Total TTC</label>
                                <p class="mt-1 text-lg font-semibold text-blue-600">{{ formatMontant(avoirSelectionne.montant_ttc) }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end space-x-3">
                        <button
                            @click="modalDetails = false"
                            class="rounded-md bg-gray-100 px-4 py-2 text-gray-600 transition-colors hover:bg-gray-200"
                        >
                            Fermer
                        </button>
                        <button
                            @click="imprimerAvoir(avoirSelectionne)"
                            class="rounded-md bg-blue-600 px-4 py-2 text-white transition-colors hover:bg-blue-700"
                        >
                            🖨️ Imprimer
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <PrintCommentEditor
            :open="showCommentaireModal"
            v-model="commentaireImpression"
            document-label="de l'avoir"
            @close="fermerModalCommentaire"
            @print-without-comment="imprimerSansCommentaire"
            @save-and-print="confirmerEtImprimerAvoir"
        />

        <!-- Ancien modal conservé temporairement hors rendu -->
        <div v-if="false" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
            <div class="w-full max-w-3xl rounded-2xl bg-white shadow-2xl">
                <!-- En-tête du modal -->
                <div class="rounded-t-2xl border-b border-gray-200 bg-gradient-to-r from-blue-500 to-indigo-500 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="flex items-center gap-2 text-xl font-bold">📝 Commentaire d'impression</h3>
                            <p class="mt-1 text-sm text-blue-100">Ajoutez un commentaire formaté qui sera affiché sur le PDF de l'avoir</p>
                        </div>
                        <button @click="fermerModalCommentaire" class="text-white transition-colors hover:text-blue-200">
                            <span class="text-3xl">&times;</span>
                        </button>
                    </div>
                </div>

                <!-- Corps du modal -->
                <div class="p-6">
                    <!-- Barre d'outils de formatage -->
                    <div class="mb-3 flex gap-2 rounded-lg border border-gray-300 bg-gray-50 p-2">
                        <button @click="appliquerFormatage('bold')" class="rounded px-3 py-1 text-sm font-bold hover:bg-gray-200" title="Gras">
                            <strong>G</strong>
                        </button>
                        <button @click="appliquerFormatage('italic')" class="rounded px-3 py-1 text-sm italic hover:bg-gray-200" title="Italique">
                            <em>I</em>
                        </button>
                        <button
                            @click="appliquerFormatage('underline')"
                            class="rounded px-3 py-1 text-sm underline hover:bg-gray-200"
                            title="Souligné"
                        >
                            <u>S</u>
                        </button>
                        <button @click="insererSautDeLigne" class="rounded px-3 py-1 text-sm hover:bg-gray-200" title="Saut de ligne">↵</button>
                    </div>

                    <!-- Zone de texte -->
                    <div class="mb-4">
                        <label class="mb-2 block text-sm font-medium text-gray-700"> Commentaire (HTML supporté) </label>
                        <textarea
                            id="commentaireTextarea"
                            v-model="commentaireImpression"
                            rows="8"
                            class="w-full rounded-lg border border-gray-300 px-4 py-3 font-mono text-sm shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200"
                            placeholder="Saisissez votre commentaire ici..."
                        ></textarea>
                    </div>

                    <!-- Aperçu du rendu -->
                    <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
                        <h4 class="mb-2 text-sm font-semibold text-blue-900">📋 Aperçu du rendu :</h4>
                        <div
                            class="rounded bg-white p-3 text-sm"
                            v-html="commentaireImpression || '<span class=\'text-gray-400\'>Aucun commentaire</span>'"
                        ></div>
                    </div>

                    <!-- Message d'information -->
                    <div class="mt-4 rounded-lg bg-yellow-50 p-3 text-xs text-yellow-800">
                        <strong>💡 Conseil :</strong> Sélectionnez du texte et cliquez sur les boutons de formatage (G, I, S) pour le formater
                        rapidement. Ce commentaire sera enregistré et affiché sur le PDF au-dessus des informations du client.
                    </div>
                </div>

                <!-- Pied du modal -->
                <div class="flex gap-3 rounded-b-2xl border-t border-gray-200 bg-gray-50 p-4">
                    <button
                        @click="fermerModalCommentaire"
                        class="rounded-lg bg-gray-200 px-4 py-2 text-gray-800 transition-colors hover:bg-gray-300"
                    >
                        Annuler
                    </button>
                    <button
                        @click="imprimerSansCommentaire"
                        class="rounded-lg bg-yellow-500 px-4 py-2 text-white transition-colors hover:bg-yellow-600"
                    >
                        Imprimer sans commentaire
                    </button>
                    <button
                        @click="confirmerEtImprimerAvoir"
                        class="flex-1 rounded-lg bg-blue-600 px-4 py-2 text-white transition-colors hover:bg-blue-700"
                    >
                        💾 Enregistrer et imprimer
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de confirmation de validation avec récapitulatif complet -->
        <div v-if="modalValidationOuvert" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black">
            <div class="mx-4 my-8 w-full max-w-4xl rounded-2xl border border-white/20 bg-white p-8 shadow-xl">
                <div class="mb-6 flex items-center justify-between">
                    <h3 class="flex items-center space-x-2 text-2xl font-bold text-gray-800">
                        <span>✅</span>
                        <span>Confirmer la validation de l'avoir</span>
                    </h3>
                    <button @click="modalValidationOuvert = false" class="text-2xl font-bold text-gray-500 hover:text-gray-700">×</button>
                </div>

                <div class="space-y-6">
                    <!-- Alerte d'attention -->
                    <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-4">
                        <div class="flex items-center space-x-2 text-yellow-800">
                            <span>⚠️</span>
                            <span class="font-medium">Attention</span>
                        </div>
                        <p class="mt-2 text-sm text-yellow-700">
                            Vous êtes sur le point de valider l'avoir <strong>{{ avoirAValider?.code_avoir || avoirAValider?.numero_avoir }}</strong
                            >. Cette action est irréversible.
                            <span v-if="avoirAValider?.motif === 'retour_article'" class="mt-1 block">
                                Les articles retournés seront automatiquement ajoutés au stock.
                            </span>
                        </p>
                    </div>

                    <!-- Récapitulatif complet -->
                    <div v-if="avoirAValider" class="space-y-4">
                        <!-- Informations générales -->
                        <div class="rounded-xl border border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50 p-6">
                            <h4 class="mb-4 flex items-center space-x-2 text-lg font-bold text-gray-800">
                                <span>📋</span>
                                <span>Informations générales</span>
                            </h4>
                            <div class="grid grid-cols-2 gap-4 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Code avoir:</span>
                                    <span class="font-semibold text-gray-900">{{
                                        avoirAValider.code_avoir || avoirAValider.numero_avoir || 'N/A'
                                    }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Date avoir:</span>
                                    <span class="font-semibold text-gray-900">{{ formatDate(avoirAValider.date_avoir) }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Client:</span>
                                    <span class="font-semibold text-gray-900">{{
                                        avoirAValider.client?.nom || avoirAValider.client_nom || 'N/A'
                                    }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Facture de référence:</span>
                                    <span class="font-semibold text-gray-900">{{
                                        avoirAValider.facture?.code_facture || avoirAValider.facture_reference || 'N/A'
                                    }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Motif:</span>
                                    <span :class="getMotifClass(avoirAValider.motif)" class="rounded-full px-3 py-1 text-xs font-medium">
                                        {{ getMotifLabel(avoirAValider.motif) }}
                                    </span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Statut actuel:</span>
                                    <span :class="getStatutClass(avoirAValider.statut)" class="rounded-full px-3 py-1 text-xs font-medium">
                                        {{ getStatutLabel(avoirAValider.statut) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Liste des articles -->
                        <div v-if="avoirAValider.lignes && avoirAValider.lignes.length > 0" class="rounded-xl border border-gray-200 bg-white p-6">
                            <h4 class="mb-4 flex items-center space-x-2 text-lg font-bold text-gray-800">
                                <span>📦</span>
                                <span>Articles concernés ({{ avoirAValider.lignes.length }})</span>
                            </h4>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">Article</th>
                                            <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">Quantité</th>
                                            <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">
                                                Prix unitaire
                                            </th>
                                            <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">Montant HT</th>
                                            <th class="px-4 py-3 text-left text-xs font-bold tracking-wider text-gray-700 uppercase">TVA</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white">
                                        <tr v-for="ligne in avoirAValider.lignes" :key="ligne.id" class="hover:bg-gray-50">
                                            <td class="px-4 py-3">
                                                <div class="text-sm font-medium text-gray-900">
                                                    {{ ligne.article?.nom || ligne.article?.designation || 'N/A' }}
                                                </div>
                                                <div class="text-xs text-gray-500">
                                                    {{ ligne.article?.code || ligne.article?.code_article || '' }}
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-900">
                                                <div class="flex items-center space-x-1">
                                                    <span class="font-semibold">{{
                                                        formaterNombreAvoir(Number(ligne.quantite_avoir || ligne.quantite || 0))
                                                    }}</span>
                                                    <span class="text-xs text-gray-600">
                                                        {{
                                                            ligne.type_saisie_retour === 'pack'
                                                                ? conditionnementAvoir(ligne).conditionnement
                                                                : 'pièce(s)'
                                                        }}
                                                    </span>
                                                </div>
                                                <div
                                                    v-if="ligne.type_saisie_retour === 'pack' && ligne.multiplicateur_retour"
                                                    class="mt-1 text-xs text-gray-500"
                                                >
                                                    {{
                                                        conversionConditionnement(
                                                            {
                                                                conditionnement: conditionnementAvoir(ligne).conditionnement,
                                                                conditionnement_libelle: conditionnementAvoir(ligne).libelle,
                                                            },
                                                            ligne.quantite_avoir || ligne.quantite || 0,
                                                            ligne.multiplicateur_retour,
                                                        )
                                                    }}
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-900">{{ formatMontant(prixUnitaireAvoir(ligne)) }} FCFA</td>
                                            <td class="px-4 py-3 text-sm text-gray-900">{{ formatMontant(ligne.montant_ht || 0) }} FCFA</td>
                                            <td class="px-4 py-3 text-sm text-gray-900">
                                                {{ formaterNombreAvoir(parseFloat(ligne.taux_tva || 0), 2) }}%
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Montants détaillés -->
                        <div class="rounded-xl border border-gray-200 bg-gradient-to-r from-green-50 to-emerald-50 p-6">
                            <h4 class="mb-4 flex items-center space-x-2 text-lg font-bold text-gray-800">
                                <span>💰</span>
                                <span>Récapitulatif des montants</span>
                            </h4>
                            <div class="space-y-3">
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600">Montant HT:</span>
                                    <span class="font-semibold text-gray-900">{{ formatMontant(avoirAValider.montant_ht) }} FCFA</span>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600">Montant TVA:</span>
                                    <span class="font-semibold text-blue-600">{{ formatMontant(avoirAValider.montant_tva) }} FCFA</span>
                                </div>
                                <div
                                    v-if="avoirAValider.montant_precompte && parseFloat(avoirAValider.montant_precompte) > 0"
                                    class="flex justify-between text-sm"
                                >
                                    <span class="text-gray-600">Précompte:</span>
                                    <span class="font-semibold text-orange-600">{{ formatMontant(avoirAValider.montant_precompte) }} FCFA</span>
                                </div>
                                <div class="flex justify-between border-t border-gray-300 pt-3 text-base">
                                    <span class="font-bold text-gray-800">Montant TTC:</span>
                                    <span class="text-xl font-bold text-green-600">{{ formatMontant(avoirAValider.montant_ttc) }} FCFA</span>
                                </div>
                            </div>
                        </div>

                        <!-- Observations -->
                        <div v-if="avoirAValider.observations" class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                            <h4 class="mb-2 flex items-center space-x-2 text-sm font-semibold text-gray-800">
                                <span>📝</span>
                                <span>Observations</span>
                            </h4>
                            <p class="text-sm text-gray-700">{{ avoirAValider.observations }}</p>
                        </div>

                        <!-- Information sur le stock (si retour d'article) -->
                        <div v-if="avoirAValider.motif === 'retour_article'" class="rounded-xl border border-blue-200 bg-blue-50 p-4">
                            <div class="flex items-center space-x-2 text-blue-800">
                                <span>📦</span>
                                <span class="font-medium">Gestion du stock</span>
                            </div>
                            <p class="mt-2 text-sm text-blue-700">
                                Les articles retournés seront automatiquement ajoutés au stock lors de la validation.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Boutons d'action -->
                <div class="mt-8 flex justify-end space-x-3 border-t border-gray-200 pt-6">
                    <button
                        @click="modalValidationOuvert = false"
                        class="group flex transform items-center space-x-2 rounded-xl bg-gray-500 px-6 py-3 text-white shadow-lg transition-all duration-300 hover:scale-105 hover:bg-gray-600 hover:shadow-xl"
                    >
                        <span>❌</span>
                        <span class="font-medium">Annuler</span>
                    </button>
                    <button
                        @click="confirmerValidation"
                        class="group flex transform items-center space-x-2 rounded-xl bg-green-500 px-6 py-3 text-white shadow-lg transition-all duration-300 hover:scale-105 hover:bg-green-600 hover:shadow-xl"
                    >
                        <span>✅</span>
                        <span class="font-medium">Confirmer la validation</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal d'annulation -->
        <div v-if="modalAnnulationOuvert" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
            <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl">
                <div class="rounded-t-2xl border-b border-gray-200 bg-gradient-to-r from-red-500 to-pink-500 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xl font-bold">Annuler l'Avoir</h3>
                        <button @click="fermerModalAnnulation" class="text-white transition-colors hover:text-red-200">
                            <span class="text-3xl">&times;</span>
                        </button>
                    </div>
                </div>

                <div class="p-6">
                    <p class="mb-4 text-gray-700">
                        Voulez-vous vraiment annuler l'avoir
                        <strong>{{ avoirAAnnuler?.numero_avoir || avoirAAnnuler?.code_avoir || 'Code non défini' }}</strong> ?
                    </p>
                    <div class="mb-4">
                        <label class="mb-2 block text-sm font-medium text-gray-700">Motif d'annulation *</label>
                        <textarea
                            v-model="motifAnnulation"
                            rows="3"
                            class="w-full rounded-lg border border-gray-300 px-4 py-3 shadow-sm focus:border-red-500 focus:ring focus:ring-red-200"
                            placeholder="Saisissez le motif d'annulation..."
                            required
                        ></textarea>
                    </div>
                </div>

                <div class="flex gap-3 rounded-b-2xl border-t border-gray-200 bg-gray-50 p-4">
                    <button @click="fermerModalAnnulation" class="rounded-lg bg-gray-200 px-4 py-2 text-gray-800 transition-colors hover:bg-gray-300">
                        Annuler
                    </button>
                    <button @click="confirmerAnnulation" class="flex-1 rounded-lg bg-red-600 px-4 py-2 text-white transition-colors hover:bg-red-700">
                        Confirmer l'annulation
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de note pour impression de la liste -->
        <div v-if="showNoteListeModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
            <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
                <!-- En-tête du modal -->
                <div class="rounded-t-2xl border-b border-gray-200 bg-gradient-to-r from-purple-500 to-pink-500 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="flex items-center gap-2 text-xl font-bold">📋 Note pour la liste des avoirs</h3>
                            <p class="mt-1 text-sm text-purple-100">
                                Ajoutez une note qui sera affichée sur le document imprimé ({{ avoirs.length }} avoir(s))
                            </p>
                        </div>
                        <button @click="fermerModalNoteListe" class="text-white transition-colors hover:text-purple-200">
                            <span class="text-3xl">&times;</span>
                        </button>
                    </div>
                </div>

                <!-- Corps du modal -->
                <div class="p-6">
                    <!-- Zone de texte -->
                    <div class="mb-4">
                        <label class="mb-2 block text-sm font-medium text-gray-700"> Note / Titre du document (optionnel) </label>
                        <textarea
                            v-model="noteListeImpression"
                            rows="4"
                            class="w-full rounded-lg border border-gray-300 px-4 py-3 shadow-sm focus:border-purple-500 focus:ring focus:ring-purple-200"
                            placeholder="Ex: Liste des avoirs du mois d'octobre 2025..."
                        ></textarea>
                    </div>

                    <!-- Résumé du filtre appliqué -->
                    <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-4">
                        <h4 class="mb-2 text-sm font-semibold text-gray-700">📊 Filtres appliqués :</h4>
                        <div class="space-y-1 text-xs text-gray-600">
                            <div v-if="filtres.client"><strong>Client :</strong> {{ filtres.client }}</div>
                            <div v-if="filtres.numeroAvoir"><strong>Numéro avoir :</strong> {{ filtres.numeroAvoir }}</div>
                            <div v-if="filtres.agence_id"><strong>Agence :</strong> {{ getAgenceLabel(filtres.agence_id) }}</div>
                            <div v-if="filtres.statut"><strong>Statut :</strong> {{ filtres.statut }}</div>
                            <div v-if="filtres.dateDebut || filtres.dateFin">
                                <strong>Période :</strong>
                                {{ filtres.dateDebut || '...' }} → {{ filtres.dateFin || '...' }}
                            </div>
                            <div
                                v-if="
                                    !filtres.client &&
                                    !filtres.numeroAvoir &&
                                    !filtres.agence_id &&
                                    !filtres.statut &&
                                    !filtres.dateDebut &&
                                    !filtres.dateFin
                                "
                            >
                                <em>Aucun filtre appliqué - Tous les avoirs</em>
                            </div>
                        </div>
                    </div>

                    <!-- Statistiques à imprimer -->
                    <div class="rounded-lg border border-purple-200 bg-purple-50 p-4">
                        <h4 class="mb-2 text-sm font-semibold text-purple-700">📈 Statistiques :</h4>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div><strong>Total avoirs :</strong> {{ statistiques.total }}</div>
                            <div><strong>Validés :</strong> {{ statistiques.valides }}</div>
                            <div><strong>En attente :</strong> {{ statistiques.en_attente }}</div>
                            <div><strong>Total HT :</strong> {{ formatMontant(statistiques.montant_ht) }}</div>
                            <div><strong>Total TVA :</strong> {{ formatMontant(statistiques.montant_tva) }}</div>
                            <div><strong>Précompte :</strong> {{ formatMontant(statistiques.montant_precompte) }}</div>
                            <div><strong>Total TTC :</strong> {{ formatMontant(statistiques.montant_ttc) }}</div>
                        </div>
                    </div>

                    <!-- Message d'information -->
                    <div class="mt-4 rounded-lg bg-blue-50 p-3 text-xs text-blue-800">
                        <strong>💡 Information :</strong> Cette note sera affichée en haut du document PDF mais ne sera pas enregistrée en base de
                        données.
                    </div>
                </div>

                <!-- Pied du modal -->
                <div class="flex gap-3 rounded-b-2xl border-t border-gray-200 bg-gray-50 p-4">
                    <button @click="fermerModalNoteListe" class="rounded-lg bg-gray-200 px-4 py-2 text-gray-800 transition-colors hover:bg-gray-300">
                        Annuler
                    </button>
                    <button
                        @click="imprimerListeSansNote"
                        class="rounded-lg bg-yellow-500 px-4 py-2 text-white transition-colors hover:bg-yellow-600"
                    >
                        Imprimer sans note
                    </button>
                    <button
                        @click="imprimerListeAvecNote"
                        class="flex-1 rounded-lg bg-purple-600 px-4 py-2 text-white transition-colors hover:bg-purple-700"
                    >
                        🖨️ Générer le PDF
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import DocumentActionsMenu from '@/components/ui/DocumentActionsMenu.vue';
import PrintCommentEditor from '@/components/ui/PrintCommentEditor.vue';
import SalesDocumentFilledFields from '@/components/ui/SalesDocumentFilledFields.vue';
import { useDataRefresh } from '@/composables/useDataRefresh';
import { useModeDetection } from '@/composables/useModeDetection';
import { conditionnementAvoir, formaterNombreAvoir, prixUnitaireAvoir } from '@/lib/avoirUnits';
import axiosInstance from '@/lib/axios';
import { conversionConditionnement } from '@/lib/conditionnement';
import { getDownloadUrl, getFullUrl } from '@/utils/url';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { usePermissions } from '../../composables/usePermissions';

// Props
const props = defineProps<{
    title?: string;
}>();

// Déclarer les événements émis
const emit = defineEmits(['fermer', 'updated']);

// Détection du mode
const { isActionMode, isConsultationMode } = useModeDetection(() => props.title || '');

// Permissions
const { hasPermission } = usePermissions();

const modifierAvoir = (avoir: Avoir) => {
    window.location.href = `${getFullUrl('/facture-avoir')}?edit=${avoir.id}`;
};

// Interfaces TypeScript
interface Avoir {
    id: number;
    numero_avoir?: string;
    code_avoir?: string;
    client_nom?: string;
    client?: {
        id: number;
        nom: string;
        code: string;
    };
    date_avoir: string;
    montant_ht: number;
    montant_tva: number;
    montant_precompte: number;
    montant_ttc: number;
    statut: string;
    motif: string;
    facture_reference: string;
    lignes?: any[];
}

interface Pagination {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
}

// États réactifs
interface Agence {
    id: number;
    libelle: string;
}

const avoirs = ref<Avoir[]>([]);
const agences = ref<Agence[]>([]);
const stats = reactive({
    totalAvoirs: 0,
    montantTotal: 0,
    montantHT: 0,
    montantTVA: 0,
    montantPrecompte: 0,
    montantTTC: 0,
    enAttente: 0,
    valides: 0,
});

// Computed pour les statistiques (pour compatibilité avec le template)
const statistiques = computed(() => ({
    total: stats.totalAvoirs,
    valides: stats.valides,
    en_attente: stats.enAttente,
    montant_total: stats.montantTotal,
    montant_ht: stats.montantHT,
    montant_tva: stats.montantTVA,
    montant_precompte: stats.montantPrecompte,
    montant_ttc: stats.montantTTC,
}));

const filtres = reactive({
    client: '',
    numeroAvoir: '',
    statut: '',
    dateDebut: '',
    dateFin: '',
    agence_id: '',
    agence_uuid: null,
});

const pagination = reactive<Pagination>({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0,
    from: 0,
    to: 0,
});

const modalDetails = ref(false);
const avoirSelectionne = ref<Avoir | null>(null);

// Variables pour l'impression de la liste
const showNoteListeModal = ref(false);
const noteListeImpression = ref('');

// Variables pour le modal de commentaire d'impression
const showCommentaireModal = ref(false);
const commentaireImpression = ref('');
const avoirAImprimer = ref<Avoir | null>(null);

// Méthodes
let derniereRequeteAvoirs = 0;

const chargerAvoirs = async () => {
    const identifiantRequete = ++derniereRequeteAvoirs;

    try {
        const params = {
            page: pagination.current_page,
            ...filtres,
        };

        const response = await axiosInstance.get('/avoirs', { params });

        if (identifiantRequete !== derniereRequeteAvoirs) {
            return;
        }

        avoirs.value = response.data.data || [];
        Object.assign(pagination, response.data.pagination || {});

        // Charger les statistiques
        const statsResponse = await axiosInstance.get('/avoirs/statistiques', { params: { ...filtres } });

        if (identifiantRequete !== derniereRequeteAvoirs) {
            return;
        }

        Object.assign(stats, statsResponse.data || {});
    } catch (error) {
        if (identifiantRequete !== derniereRequeteAvoirs) {
            return;
        }
        console.error('Erreur lors du chargement des avoirs:', error);
        avoirs.value = [];
        Object.assign(stats, {
            totalAvoirs: 0,
            montantTotal: 0,
            montantHT: 0,
            montantTVA: 0,
            montantPrecompte: 0,
            montantTTC: 0,
            enAttente: 0,
            valides: 0,
        });
    }
};

const chargerAgences = async () => {
    try {
        const response = await axiosInstance.get('/agences');
        agences.value = Array.isArray(response.data) ? response.data : [];
    } catch (error) {
        console.error('Erreur lors du chargement des agences:', error);
        agences.value = [];
    }
};

const getAgenceLabel = (agenceId: string | number) => {
    const agence = agences.value.find((item) => String(item.id) === String(agenceId));
    return agence?.libelle || 'Agence sélectionnée';
};

let timeoutId: number | null = null;

const rechercherAvoirs = () => {
    if (timeoutId) {
        clearTimeout(timeoutId);
    }

    timeoutId = setTimeout(() => {
        pagination.current_page = 1;
        chargerAvoirs();
    }, 300);
};

const reinitialiserFiltres = () => {
    Object.assign(filtres, {
        client: '',
        numeroAvoir: '',
        statut: '',
        dateDebut: '',
        dateFin: '',
        agence_id: '',
        agence_uuid: null,
    });
    rechercherAvoirs();
};

const pagePrecedente = () => {
    if (pagination.current_page > 1) {
        pagination.current_page--;
        chargerAvoirs();
    }
};

const pageSuivante = () => {
    if (pagination.current_page < pagination.last_page) {
        pagination.current_page++;
        chargerAvoirs();
    }
};

const voirDetails = async (avoir: any) => {
    try {
        // Charger les détails complets de l'avoir depuis l'API pour s'assurer d'avoir toutes les relations
        const response = await axiosInstance.get(`/avoirs/${avoir.id}`);
        avoirSelectionne.value = response.data;
        modalDetails.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement des détails:', error);
        // En cas d'erreur, utiliser les données de la liste
        avoirSelectionne.value = avoir;
        modalDetails.value = true;
    }
};

const imprimerAvoir = async (avoir: any) => {
    if (!avoir || !avoir.id) {
        console.error('Avoir invalide');
        return;
    }

    // Charger le commentaire d'impression existant
    try {
        const response = await axiosInstance.get(`/api/avoirs/${avoir.id}/commentaire-impression`);
        commentaireImpression.value = response.data.commentaire_impression || '';
    } catch (error) {
        console.error('Erreur lors du chargement du commentaire:', error);
        commentaireImpression.value = '';
    }

    // Stocker l'avoir et ouvrir le modal
    avoirAImprimer.value = avoir;
    showCommentaireModal.value = true;
};

// Fonctions pour le modal de commentaire d'impression
const appliquerFormatage = (type: string) => {
    const textarea = document.getElementById('commentaireTextarea') as HTMLTextAreaElement;
    if (!textarea) return;

    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const selectedText = commentaireImpression.value.substring(start, end);

    if (!selectedText) return;

    let formattedText = '';
    switch (type) {
        case 'bold':
            formattedText = `<strong>${selectedText}</strong>`;
            break;
        case 'italic':
            formattedText = `<em>${selectedText}</em>`;
            break;
        case 'underline':
            formattedText = `<u>${selectedText}</u>`;
            break;
    }

    commentaireImpression.value = commentaireImpression.value.substring(0, start) + formattedText + commentaireImpression.value.substring(end);
};

const insererSautDeLigne = () => {
    const textarea = document.getElementById('commentaireTextarea') as HTMLTextAreaElement;
    if (!textarea) return;

    const start = textarea.selectionStart;
    commentaireImpression.value = commentaireImpression.value.substring(0, start) + '<br>' + commentaireImpression.value.substring(start);
};

const confirmerEtImprimerAvoir = async () => {
    if (!avoirAImprimer.value) return;

    try {
        // Sauvegarder le commentaire
        await axiosInstance.put(`/api/avoirs/${avoirAImprimer.value.id}/commentaire-impression`, {
            commentaire_impression: commentaireImpression.value,
        });

        // Ouvrir le PDF
        showCommentaireModal.value = false;
        const url = getDownloadUrl(`/avoirs/${avoirAImprimer.value.id}/pdf`);
        window.open(url, '_blank');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde du commentaire:', error);
        alert('Erreur lors de la sauvegarde du commentaire');
    }
};

const imprimerSansCommentaire = () => {
    if (!avoirAImprimer.value) return;

    showCommentaireModal.value = false;
    const url = getDownloadUrl(`/avoirs/${avoirAImprimer.value.id}/pdf`);
    window.open(url, '_blank');
};

const fermerModalCommentaire = () => {
    showCommentaireModal.value = false;
    commentaireImpression.value = '';
    avoirAImprimer.value = null;
};

// Fonctions pour l'impression de la liste
const ouvrirModalNoteListe = () => {
    noteListeImpression.value = '';
    showNoteListeModal.value = true;
};

const fermerModalNoteListe = () => {
    showNoteListeModal.value = false;
    noteListeImpression.value = '';
};

const imprimerListeSansNote = () => {
    showNoteListeModal.value = false;
    genererPDFListe();
};

const imprimerListeAvecNote = () => {
    showNoteListeModal.value = false;
    genererPDFListe(noteListeImpression.value);
};

const genererPDFListe = (note: string | null = null) => {
    // Construire l'URL avec les filtres et la note
    const params = new URLSearchParams();

    // Ajouter tous les filtres actifs
    Object.keys(filtres).forEach((key) => {
        const value = filtres[key as keyof typeof filtres];
        if (value) {
            params.append(key, String(value));
        }
    });

    // Ajouter la note si présente
    if (note) {
        params.append('note', note);
    }

    // Ouvrir le PDF dans un nouvel onglet
    const url = getDownloadUrl(`/avoirs/liste/pdf?${params.toString()}`);
    window.open(url, '_blank');
};

const exporterExcel = () => {
    // Logique d'export Excel
};

const exporterPDF = () => {
    // Logique d'export PDF
};

const formatMontant = (montant: number) => {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XAF',
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(montant || 0);
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('fr-FR');
};

const getStatutClass = (statut: string) => {
    const classes: Record<string, string> = {
        en_attente: 'bg-yellow-100 text-yellow-800',
        valide: 'bg-green-100 text-green-800',
        annule: 'bg-red-100 text-red-800',
    };
    return classes[statut] || 'bg-gray-100 text-gray-800';
};

const getStatutLabel = (statut: string) => {
    const labels: Record<string, string> = {
        en_attente: 'En attente',
        valide: 'Validé',
        validee: 'Validé',
        validé: 'Validé',
        validée: 'Validé',
        annule: 'Annulé',
        annulé: 'Annulé',
        annulee: 'Annulé',
        annulée: 'Annulé',
    };
    return labels[statut] || statut;
};

const getMotifClass = (motif: string) => {
    const classes: Record<string, string> = {
        retour_article: 'bg-red-100 text-red-800',
        erreur_facturation: 'bg-yellow-100 text-yellow-800',
        remise_commerciale: 'bg-green-100 text-green-800',
        autre: 'bg-gray-100 text-gray-800',
    };
    return classes[motif] || 'bg-gray-100 text-gray-800';
};

const getMotifLabel = (motif: string) => {
    const labels: Record<string, string> = {
        retour_article: "🔄 Retour d'article",
        erreur_facturation: '❌ Erreur de facturation',
        remise_commerciale: '💰 Remise commerciale',
        autre: '📝 Autre',
    };
    return labels[motif] || motif;
};

// Variables pour la validation
const modalValidationOuvert = ref(false);
const avoirAValider = ref<Avoir | null>(null);

// Variables pour l'annulation
const modalAnnulationOuvert = ref(false);
const avoirAAnnuler = ref<Avoir | null>(null);
const motifAnnulation = ref('');

// Valider un avoir - charger les détails et ouvrir la modal
const validerAvoir = async (avoir: Avoir) => {
    try {
        // Charger les détails complets de l'avoir avec les lignes
        const response = await axiosInstance.get(`/avoirs/${avoir.id}`);
        avoirAValider.value = response.data;
        modalValidationOuvert.value = true;
    } catch (error: any) {
        console.error('Erreur lors du chargement des détails:', error);
        const errorMessage = error.response?.data?.error || "Erreur lors du chargement des détails de l'avoir";

        if (window.$toast) {
            window.$toast.error(errorMessage);
        } else {
            alert(errorMessage);
        }
    }
};

// Confirmer la validation de l'avoir
const confirmerValidation = async () => {
    if (!avoirAValider.value) return;

    try {
        const response = await axiosInstance.put(`/avoirs/${avoirAValider.value.id}/valider`);

        if (window.$toast) {
            window.$toast.success('Avoir validé avec succès');
        } else {
            alert('Avoir validé avec succès');
        }

        // Fermer la modal et recharger la liste
        modalValidationOuvert.value = false;
        avoirAValider.value = null;
        chargerAvoirs();
    } catch (error: any) {
        console.error("Erreur lors de la validation de l'avoir:", error);
        const errorMessage = error.response?.data?.error || "Erreur lors de la validation de l'avoir";

        if (window.$toast) {
            window.$toast.error(errorMessage);
        } else {
            alert(errorMessage);
        }
    }
};

// Annuler un avoir
const annulerAvoir = (avoir: Avoir) => {
    avoirAAnnuler.value = avoir;
    motifAnnulation.value = '';
    modalAnnulationOuvert.value = true;
};

const confirmerAnnulation = async () => {
    if (!avoirAAnnuler.value) return;

    if (!motifAnnulation.value.trim()) {
        alert("Veuillez saisir un motif d'annulation");
        return;
    }

    try {
        const response = await axiosInstance.post(`/avoirs/${avoirAAnnuler.value.id}/annuler`, {
            motif_annulation: motifAnnulation.value,
        });

        // Mettre à jour l'avoir dans la liste avec les données complètes retournées par le serveur
        const index = avoirs.value.findIndex((a) => a.id === avoirAAnnuler.value?.id);
        if (index !== -1 && response.data?.avoir) {
            // Utiliser Object.assign pour garantir la réactivité de Vue
            Object.assign(avoirs.value[index], response.data.avoir);
        } else if (index !== -1) {
            // Fallback : si l'avoir n'est pas dans la réponse, mettre à jour au moins le statut
            avoirs.value[index].statut = 'annule';
            // Recharger la liste pour obtenir les données complètes
            chargerAvoirs();
        }

        if (window.$toast) {
            window.$toast.success('Avoir annulé avec succès');
        } else {
            alert('Avoir annulé avec succès');
        }

        modalAnnulationOuvert.value = false;
        avoirAAnnuler.value = null;
        motifAnnulation.value = '';
    } catch (error: any) {
        console.error("Erreur lors de l'annulation de l'avoir:", error);
        const errorMessage = error.response?.data?.error || "Erreur lors de l'annulation de l'avoir";

        if (window.$toast) {
            window.$toast.error(errorMessage);
        } else {
            alert(errorMessage);
        }
    }
};

const fermerModalAnnulation = () => {
    modalAnnulationOuvert.value = false;
    avoirAAnnuler.value = null;
    motifAnnulation.value = '';
};

// Initialisation
useDataRefresh(
    ['avoirs', 'clients', 'agences', 'factures', 'creances', 'reglements', 'caisses', 'articles', 'conditionnements', 'types-avoir'],
    async () => {
        await Promise.all([chargerAvoirs(), chargerAgences()]);
    },
);

onMounted(() => {
    chargerAgences();
    chargerAvoirs();
});

// Watcher pour rendre les filtres automatiques
watch(
    filtres,
    () => {
        pagination.current_page = 1;
        chargerAvoirs();
    },
    { deep: true },
);
</script>

<style module>
/* Styles personnalisés si nécessaire */
</style>
