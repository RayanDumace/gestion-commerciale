<template>
    <div class="mx-auto min-h-screen max-w-7xl bg-gray-50 p-6">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1
                    class="text-3xl font-bold"
                    :class="
                        isConsultationMode ? 'text-blue-700' : isActionMode ? 'text-orange-700' : isCreateMode ? 'text-green-700' : 'text-green-700'
                    "
                >
                    {{
                        isConsultationMode
                            ? '📋 Afficher les Bons de Commande'
                            : isActionMode
                              ? '⚙️ Actions sur les Bons de Commande'
                              : isCreateMode
                                ? '➕ Créer des Bons de Commande'
                                : '📋 Consultation des Bons de Commande'
                    }}
                </h1>
                <p v-if="isConsultationMode || isActionMode || isCreateMode" class="mt-1 text-sm text-gray-600">
                    {{
                        isConsultationMode
                            ? 'Consultez les informations détaillées des bons de commande, leurs statuts et historiques'
                            : isActionMode
                              ? 'Effectuez des actions sur les bons de commande : modifier, supprimer, valider, etc.'
                              : isCreateMode
                                ? "Créez de nouveaux bons de commande. Par défaut, seuls les bons créés aujourd'hui sont affichés."
                                : ''
                    }}
                </p>
            </div>
        </div>

        <!-- Statistiques - Masquées en mode Créer -->
        <div v-if="!isCreateMode" class="mb-6 grid grid-cols-1 gap-3 md:grid-cols-5">
            <div class="rounded-lg border-l-4 border-green-500 bg-white p-3 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-green-100 p-1.5">
                        <svg class="h-4 w-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                            ></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-xs font-medium text-gray-600">Total Bons Commande</p>
                        <p class="text-lg font-bold text-gray-900">{{ stats.total_bons_commande }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border-l-4 border-blue-500 bg-white p-3 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-blue-100 p-1.5">
                        <svg class="h-4 w-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                            ></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-xs font-medium text-gray-600">Brouillon</p>
                        <p class="text-lg font-bold text-gray-900">{{ stats.total_brouillon }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border-l-4 border-yellow-500 bg-white p-3 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-yellow-100 p-1.5">
                        <svg class="h-4 w-4 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                            ></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-xs font-medium text-gray-600">Confirmé</p>
                        <p class="text-lg font-bold text-gray-900">{{ stats.total_confirme }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border-l-4 border-purple-500 bg-white p-3 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-purple-100 p-1.5">
                        <svg class="h-4 w-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                            ></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-xs font-medium text-gray-600">Validé</p>
                        <p class="text-lg font-bold text-gray-900">{{ stats.total_valide }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border-l-4 border-indigo-500 bg-white p-3 shadow">
                <div class="flex items-center">
                    <div class="rounded-lg bg-indigo-100 p-1.5">
                        <svg class="h-4 w-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"
                            ></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-xs font-medium text-gray-600">Montant Total TTC</p>
                        <p class="text-lg font-bold text-gray-900">{{ formatMontant(stats.montant_total_ttc) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Barre de recherche avancée - Masquée en mode Créer -->
        <div v-if="!isCreateMode" class="mb-6 rounded-xl border border-gray-200 bg-gray-50 p-6">
            <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold text-gray-800">🔍 Recherche avancée</h3>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <!-- Code BC -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Code BC</label>
                    <input
                        v-model="filtres.code_bon_commande"
                        placeholder="BC..."
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:ring-2 focus:ring-green-200"
                    />
                </div>

                <!-- Client -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Client</label>
                    <input
                        v-model="filtres.client"
                        placeholder="Nom du client"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:ring-2 focus:ring-green-200"
                    />
                </div>

                <!-- Agence -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Agence</label>
                    <select
                        v-model="filtres.agence_id"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:ring-2 focus:ring-green-200"
                    >
                        <option value="">Toutes les agences</option>
                        <option v-for="agence in agences" :key="agence.id" :value="agence.id">
                            {{ agence.libelle || agence.nom }}
                        </option>
                    </select>
                </div>

                <!-- Statut -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Statut</label>
                    <select
                        v-model="filtres.statut"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:ring-2 focus:ring-green-200"
                    >
                        <option value="">Tous les statuts</option>
                        <option value="en_attente">En attente</option>
                        <option value="brouillon">Brouillon</option>
                        <option value="confirme">Confirmé</option>
                        <option value="valide">Validé</option>
                        <option value="annule">Annulé</option>
                    </select>
                </div>

                <!-- Document de référence -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Document de référence</label>
                    <input
                        v-model="filtres.reference_externe"
                        placeholder="PR..."
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:ring-2 focus:ring-green-200"
                    />
                </div>

                <!-- Date début -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Date début</label>
                    <input
                        v-model="filtres.date_debut"
                        type="date"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:ring-2 focus:ring-green-200"
                    />
                </div>

                <!-- Date fin -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Date fin</label>
                    <input
                        v-model="filtres.date_fin"
                        type="date"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:ring-2 focus:ring-green-200"
                    />
                </div>
            </div>

            <!-- Boutons de recherche -->
            <div class="mt-4 flex gap-3">
                <button @click="rechercher" class="rounded-lg bg-green-600 px-4 py-2 text-white hover:bg-green-700">🔍 Rechercher</button>
                <button @click="resetFiltres" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-gray-700 hover:bg-gray-50">
                    🔄 Réinitialiser
                </button>
                <button @click="ouvrirModalNoteListe" class="rounded-lg bg-purple-600 px-4 py-2 text-white hover:bg-purple-700">
                    📄 Imprimer la liste
                </button>
            </div>
        </div>

        <!-- Tableau des bons de commande - Masqué en mode Créer -->
        <div v-if="!isCreateMode" class="rounded-xl border border-gray-200 bg-white p-6 shadow">
            <div class="overflow-x-auto" :class="{ 'min-h-96': bonsCommande.length > 0 && bonsCommande.length <= 3 }">
                <table class="w-full">
                    <thead class="border-b-2 border-gray-200 bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Date</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Code BC</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Client</th>
                            <th class="px-4 py-3 text-right text-sm font-semibold text-gray-700">Montant TTC</th>
                            <th class="px-4 py-3 text-center text-sm font-semibold text-gray-700">Statut</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Créé par</th>
                            <th class="px-4 py-3 text-center text-sm font-semibold text-gray-700">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="bc in bonsCommande"
                            :key="bc.id"
                            :class="['border-b', estAnnule(bc) ? 'border-red-200 bg-red-50 hover:bg-red-100' : 'border-gray-100 hover:bg-gray-50']"
                        >
                            <td :class="['px-4 py-3 text-sm', estAnnule(bc) ? 'text-red-600' : 'text-gray-600']">
                                {{ formatDate(bc.date_bon_commande || bc.created_at) }}
                            </td>
                            <td :class="['px-4 py-3 font-mono text-sm', estAnnule(bc) ? 'text-red-600' : 'text-blue-600']">
                                {{ bc.code_bon_commande }}
                            </td>
                            <td :class="['px-4 py-3 text-sm', estAnnule(bc) ? 'text-red-600' : 'text-gray-900']">
                                {{ bc.client?.nom || bc.client_detail || 'N/A' }}
                            </td>
                            <td :class="['px-4 py-3 text-right text-sm font-semibold', estAnnule(bc) ? 'text-red-600' : 'text-gray-900']">
                                {{ formatMontant(bc.montant_ttc) }} FCFA
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="flex flex-col items-center gap-1">
                                    <span :class="getStatutClass(bc.statut)" class="rounded-full px-3 py-1 text-xs font-semibold">
                                        {{ getStatutLabel(bc.statut) }}
                                    </span>
                                    <span
                                        v-if="estMasque(bc)"
                                        class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-semibold text-slate-700"
                                        title="Ce document a été retiré de l'affichage par défaut"
                                    >
                                        Masqué de la liste
                                    </span>
                                    <span
                                        v-if="bc.est_livre || bc.statut_livraison === 'livre'"
                                        class="rounded-full bg-green-500 px-2 py-0.5 text-xs font-semibold text-white"
                                        title="Bordereau de livraison livré"
                                    >
                                        📦 Livré
                                    </span>
                                    <span
                                        v-else-if="bc.statut_livraison === 'en_cours'"
                                        class="rounded-full bg-blue-500 px-2 py-0.5 text-xs font-semibold text-white"
                                        title="Livraison en cours"
                                    >
                                        🚚 En cours
                                    </span>
                                    <span
                                        v-else-if="bc.statut_livraison === 'en_preparation'"
                                        class="rounded-full bg-orange-500 px-2 py-0.5 text-xs font-semibold text-white"
                                        title="Bordereau en préparation"
                                    >
                                        📋 En préparation
                                    </span>
                                    <span
                                        v-else-if="bc.statut_livraison === 'en_attente'"
                                        class="rounded-full bg-gray-500 px-2 py-0.5 text-xs font-semibold text-white"
                                        title="Bordereau en attente"
                                    >
                                        ⏳ En attente
                                    </span>
                                    <span
                                        v-if="
                                            (bc.statut === 'confirme' || bc.statut === 'confirmé') &&
                                            bc.confirme_par_nom &&
                                            bc.confirme_par_nom !== '-'
                                        "
                                        class="mt-1 text-xs text-gray-600"
                                        title="Confirmé par"
                                    >
                                        {{ bc.confirme_par_nom }}
                                    </span>
                                    <span
                                        v-if="estAnnule(bc) && bc.annule_par_nom && bc.annule_par_nom !== '-'"
                                        class="mt-1 text-xs font-semibold text-red-600"
                                        title="Annulé par"
                                    >
                                        {{ bc.annule_par_nom }}
                                    </span>
                                </div>
                            </td>
                            <td :class="['px-4 py-3 text-sm', estAnnule(bc) ? 'text-red-600' : 'text-gray-900']">
                                {{ bc.cree_par_nom || '-' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <DocumentActionsMenu
                                    document-type="bon-commande"
                                    :document-id="bc.id"
                                    :label="bc.code_bon_commande || 'bon de commande'"
                                    @duplicated="chargerDonnees"
                                >
                                    <template #default="{ itemClass, close }">
                                        <!-- Bouton Voir détail - visible en mode Action et Consultation -->
                                        <button
                                            @click="
                                                voirDetail(bc);
                                                close();
                                            "
                                            :class="itemClass"
                                            title="Voir"
                                        >
                                            <span aria-hidden="true">👁️</span><span>Voir le détail</span>
                                        </button>

                                        <!-- Autres actions -->
                                        <!-- Export PDF -->
                                        <button @click="exporterPDF(bc)" :class="itemClass" title="Exporter en PDF">
                                            <span aria-hidden="true">📄</span><span>Exporter en PDF</span>
                                        </button>

                                        <!-- Modifier (brouillon ou en_attente) -->
                                        <button
                                            :disabled="!['brouillon', 'en_attente'].includes(bc.statut)"
                                            @click="modifierBC(bc)"
                                            :class="itemClass"
                                            title="Modifier"
                                        >
                                            <span aria-hidden="true">✏️</span><span>Modifier</span>
                                        </button>

                                        <!-- Confirmer (brouillon ou en_attente) -->
                                        <button
                                            :disabled="!['brouillon', 'en_attente'].includes(bc.statut)"
                                            @click="ouvrirConfirmationBC(bc)"
                                            :class="itemClass"
                                            title="Confirmer"
                                        >
                                            <span aria-hidden="true">✓</span><span>Confirmer</span>
                                        </button>

                                        <!-- Annuler (brouillon ou en_attente) -->
                                        <button
                                            :disabled="!['brouillon', 'en_attente'].includes(bc.statut)"
                                            @click="ouvrirAnnulationBC(bc)"
                                            :class="itemClass"
                                            title="Annuler"
                                        >
                                            <span aria-hidden="true">✖</span><span>Annuler</span>
                                        </button>

                                        <!-- Supprimer de l'affichage uniquement (aucune suppression en base) -->
                                        <button
                                            v-if="!estMasque(bc)"
                                            :disabled="!peutMasquerBC(bc)"
                                            @click="ouvrirSuppressionBC(bc)"
                                            :class="itemClass"
                                            title="Retirer de la liste"
                                        >
                                            <span aria-hidden="true">🗑️</span><span>Supprimer</span>
                                        </button>

                                        <!-- Réafficher un document masqué (présent quand un filtre est actif) -->
                                        <button v-else @click="reafficherBC(bc)" :class="itemClass" title="Réafficher dans la liste">
                                            <span aria-hidden="true">↩️</span><span>Réafficher</span>
                                        </button>
                                    </template>
                                </DocumentActionsMenu>
                            </td>
                        </tr>

                        <tr v-if="bonsCommande.length === 0">
                            <td colspan="7" class="px-4 py-8 text-center text-gray-500">Aucun bon de commande trouvé</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination serveur -->
            <div class="mt-4 flex flex-col items-center justify-between gap-3 border-t border-gray-200 pt-4 sm:flex-row">
                <p class="text-sm text-gray-600">
                    Affichage de {{ pagination.from || 0 }} à {{ pagination.to || 0 }} sur {{ pagination.total }} bon(s) de commande
                </p>
                <div v-if="pagination.total > 0" class="flex items-center gap-2">
                    <button
                        @click="pagePrecedente"
                        :disabled="pagination.current_page <= 1"
                        class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Précédent
                    </button>
                    <span class="text-sm text-gray-600">Page {{ pagination.current_page }} / {{ pagination.last_page }}</span>
                    <button
                        @click="pageSuivante"
                        :disabled="pagination.current_page >= pagination.last_page"
                        class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Suivant
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Détail -->
        <Teleport to="body">
            <div
                v-if="modalDetail"
                class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 p-2 backdrop-blur-md sm:p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="bc-details-title"
                tabindex="-1"
                @click.self="modalDetail = false"
                @keydown.esc="modalDetail = false"
            >
                <div class="flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-white/30">
                    <header
                        class="relative shrink-0 overflow-hidden bg-gradient-to-r from-emerald-700 via-emerald-600 to-teal-500 px-4 py-4 text-white sm:px-6"
                    >
                        <div class="pointer-events-none absolute -top-16 -right-10 h-40 w-40 rounded-full bg-white/10 blur-2xl"></div>
                        <div class="pointer-events-none absolute -bottom-20 left-1/3 h-40 w-40 rounded-full bg-teal-200/20 blur-2xl"></div>

                        <div class="relative flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/25 backdrop-blur"
                                >
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                        />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-[10px] font-bold tracking-[0.18em] text-white/70 uppercase">Détail du bon de commande</p>
                                    <h2 id="bc-details-title" class="mt-0.5 truncate font-mono text-lg font-bold sm:text-xl">
                                        {{ bcSelectionne?.code_bon_commande || 'Bon de commande' }}
                                    </h2>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[11px]">
                                        <span
                                            v-if="bcSelectionne?.date_bon_commande"
                                            class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2 py-0.5 font-medium text-white/90 ring-1 ring-white/20"
                                        >
                                            {{ formatDate(bcSelectionne.date_bon_commande) }}
                                        </span>
                                        <span
                                            v-if="bcSelectionne?.statut"
                                            class="inline-flex items-center rounded-full bg-white/15 px-2 py-0.5 font-semibold text-white ring-1 ring-white/20"
                                        >
                                            {{ getStatutLabel(bcSelectionne.statut) }}
                                        </span>
                                        <span
                                            v-if="bcSelectionne?.reference_externe"
                                            class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2 py-0.5 font-mono font-medium text-white/90 ring-1 ring-white/20"
                                        >
                                            Réf. {{ bcSelectionne.reference_externe }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="modalDetail = false"
                                aria-label="Fermer"
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/10 text-white/80 ring-1 ring-white/20 transition hover:bg-white/20 hover:text-white"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </header>

                    <div class="flex-1 space-y-4 overflow-y-auto bg-slate-50/70 px-4 py-5 sm:px-6">
                        <template v-if="bcSelectionne">
                            <SalesDocumentFilledFields :document="bcSelectionne" />

                            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                                <h3 class="mb-3 text-[11px] font-bold tracking-[0.14em] text-slate-500 uppercase">Informations générales</h3>
                                <dl class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                                    <div class="rounded-lg bg-slate-50 px-3 py-2 ring-1 ring-slate-100">
                                        <dt class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Code BC</dt>
                                        <dd class="mt-0.5 font-mono text-sm font-semibold text-slate-900">{{ bcSelectionne.code_bon_commande }}</dd>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 px-3 py-2 ring-1 ring-slate-100">
                                        <dt class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Date</dt>
                                        <dd class="mt-0.5 text-sm font-semibold text-slate-900">{{ formatDate(bcSelectionne.date_bon_commande) }}</dd>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 px-3 py-2 ring-1 ring-slate-100">
                                        <dt class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Statut</dt>
                                        <dd class="mt-0.5">
                                            <span
                                                :class="getStatutClass(bcSelectionne.statut)"
                                                class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                            >
                                                {{ getStatutLabel(bcSelectionne.statut) }}
                                            </span>
                                        </dd>
                                    </div>
                                    <div v-if="bcSelectionne.reference_externe" class="rounded-lg bg-slate-50 px-3 py-2 ring-1 ring-slate-100">
                                        <dt class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Référence externe</dt>
                                        <dd class="mt-0.5 font-mono text-sm font-semibold text-slate-900">{{ bcSelectionne.reference_externe }}</dd>
                                    </div>
                                </dl>
                            </section>

                            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                                <h3 class="mb-3 text-[11px] font-bold tracking-[0.14em] text-slate-500 uppercase">Client & conditions</h3>
                                <dl class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                                    <div class="rounded-lg bg-slate-50 px-3 py-2 ring-1 ring-slate-100">
                                        <dt class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Client</dt>
                                        <dd class="mt-0.5 truncate text-sm font-semibold text-slate-900">
                                            {{ bcSelectionne.client?.nom || bcSelectionne.client_detail || 'N/A' }}
                                        </dd>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 px-3 py-2 ring-1 ring-slate-100">
                                        <dt class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Acheteur</dt>
                                        <dd class="mt-0.5 truncate text-sm font-semibold text-slate-900">
                                            {{ bcSelectionne.acheteur || 'Non spécifié' }}
                                        </dd>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 px-3 py-2 ring-1 ring-slate-100">
                                        <dt class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Agence</dt>
                                        <dd class="mt-0.5 truncate text-sm font-semibold text-slate-900">
                                            {{ bcSelectionne.agence?.libelle || 'N/A' }}
                                        </dd>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 px-3 py-2 ring-1 ring-slate-100">
                                        <dt class="text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Mode de paiement</dt>
                                        <dd class="mt-0.5 truncate text-sm font-semibold text-slate-900">
                                            {{
                                                typeof bcSelectionne.mode_paiement === 'object'
                                                    ? bcSelectionne.mode_paiement?.libelle
                                                    : bcSelectionne.mode_paiement || '—'
                                            }}
                                        </dd>
                                    </div>
                                </dl>
                            </section>

                            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                                <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
                                    <h3 class="text-[11px] font-bold tracking-[0.14em] text-slate-500 uppercase">Articles</h3>
                                    <span
                                        class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-100"
                                    >
                                        {{ bcSelectionne.lignes?.length || 0 }} ligne(s)
                                    </span>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full text-sm">
                                        <thead>
                                            <tr class="bg-slate-50/80 text-[10px] tracking-[0.08em] text-slate-500 uppercase">
                                                <th class="px-4 py-2.5 text-left font-semibold">Article</th>
                                                <th class="px-3 py-2.5 text-center font-semibold">Qté</th>
                                                <th class="px-4 py-2.5 text-right font-semibold">Prix unitaire</th>
                                                <th class="px-4 py-2.5 text-right font-semibold">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            <tr
                                                v-for="ligne in bcSelectionne.lignes"
                                                :key="ligne.id"
                                                class="transition-colors hover:bg-emerald-50/30"
                                            >
                                                <td class="px-4 py-3">
                                                    <p class="text-sm font-semibold text-slate-900">{{ ligne.nom }}</p>
                                                </td>
                                                <td class="px-3 py-3 text-center">
                                                    <p class="text-sm font-semibold whitespace-nowrap text-slate-900">
                                                        {{ formatQuantite(ligne.quantite) }}
                                                        <span class="text-xs font-medium text-slate-500">{{ getUniteAffichage(ligne) }}</span>
                                                    </p>
                                                    <p
                                                        v-if="getTypeUnite(ligne) === 'pack' && getMultiplicateur(ligne) > 1"
                                                        class="mt-0.5 text-[10px] whitespace-nowrap text-slate-400"
                                                    >
                                                        {{
                                                            conversionConditionnement(
                                                                ligne.article || ligne,
                                                                ligne.quantite,
                                                                getMultiplicateur(ligne),
                                                            )
                                                        }}
                                                    </p>
                                                </td>
                                                <td class="px-4 py-3 text-right text-sm whitespace-nowrap text-slate-700">
                                                    {{ formatMontant(prixUnitaireTtcLigne(ligne, bcSelectionne)) }}
                                                </td>
                                                <td class="px-4 py-3 text-right text-sm font-bold whitespace-nowrap text-slate-900">
                                                    {{ formatMontant(totalTtcLigne(ligne, bcSelectionne)) }}
                                                </td>
                                            </tr>
                                            <tr v-if="!bcSelectionne.lignes?.length">
                                                <td colspan="4" class="px-4 py-8 text-center text-sm text-slate-400">Aucun article</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </section>

                            <section class="sm:ml-auto sm:max-w-md">
                                <div
                                    class="rounded-xl border border-emerald-100 bg-gradient-to-br from-emerald-50 via-white to-teal-50 p-4 shadow-sm"
                                >
                                    <h3 class="mb-3 text-[11px] font-bold tracking-[0.14em] text-emerald-700 uppercase">Récapitulatif</h3>
                                    <dl class="space-y-1.5 text-sm">
                                        <div class="flex items-center justify-between gap-4">
                                            <dt class="text-slate-500">Total HT</dt>
                                            <dd class="font-semibold text-slate-900">{{ formatMontant(bcSelectionne.montant_ht) }} FCFA</dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-4">
                                            <dt class="text-slate-500">TVA</dt>
                                            <dd class="font-semibold text-slate-900">{{ formatMontant(bcSelectionne.montant_tva) }} FCFA</dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-4">
                                            <dt class="text-slate-500">Précompte</dt>
                                            <dd class="font-semibold text-slate-900">{{ formatMontant(bcSelectionne.montant_precompte) }} FCFA</dd>
                                        </div>
                                    </dl>
                                    <div class="mt-3 flex items-end justify-between gap-3 border-t border-emerald-200 pt-3">
                                        <span class="text-[11px] font-bold tracking-[0.14em] text-emerald-700 uppercase">Total TTC</span>
                                        <span class="text-xl font-extrabold text-emerald-700 sm:text-2xl"
                                            >{{ formatMontant(bcSelectionne.montant_ttc) }} FCFA</span
                                        >
                                    </div>
                                </div>
                            </section>

                            <section v-if="bcSelectionne.commentaire" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                                <h3 class="mb-2 text-[11px] font-bold tracking-[0.14em] text-slate-500 uppercase">Commentaire</h3>
                                <p class="rounded-lg bg-slate-50 p-3 text-sm whitespace-pre-line text-slate-700">{{ bcSelectionne.commentaire }}</p>
                            </section>
                        </template>
                    </div>

                    <footer
                        class="flex shrink-0 flex-col-reverse items-stretch justify-end gap-2 border-t border-slate-200 bg-white px-4 py-3 sm:flex-row sm:items-center sm:px-6"
                    >
                        <button
                            type="button"
                            @click="modalDetail = false"
                            class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                        >
                            Fermer
                        </button>
                        <button
                            v-if="bcSelectionne"
                            type="button"
                            @click="exporterPDF(bcSelectionne)"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"
                                />
                            </svg>
                            Imprimer le PDF
                        </button>
                    </footer>
                </div>
            </div>
        </Teleport>

        <div v-if="false" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/60 p-4" @click.self="fermerModification">
            <div
                class="flex max-h-[92vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
                role="dialog"
                aria-modal="true"
                aria-labelledby="titre-modification-bc"
            >
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 id="titre-modification-bc" class="text-xl font-bold text-gray-900">Modifier le bon de commande</h2>
                        <p class="mt-1 text-sm text-gray-500">{{ bcEnModification?.code_bon_commande }}</p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-800"
                        @click="fermerModification"
                        aria-label="Fermer"
                    >
                        ✕
                    </button>
                </div>

                <form class="overflow-y-auto p-6" @submit.prevent="enregistrerModification">
                    <div v-if="erreurModification" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        {{ erreurModification }}
                    </div>

                    <section class="grid gap-4 rounded-xl border border-gray-200 bg-gray-50 p-5 md:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Date du bon *</label>
                            <input
                                v-model="formModification.date_bon_commande"
                                type="date"
                                required
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Client</label>
                            <select
                                v-model="formModification.client_id"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                            >
                                <option value="">Client comptoir</option>
                                <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.nom }}</option>
                            </select>
                        </div>
                        <div v-if="!formModification.client_id">
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Nom du client comptoir</label>
                            <input
                                v-model="formModification.client_detail"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Agence *</label>
                            <select
                                v-model="formModification.agence_id"
                                required
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                            >
                                <option v-for="agence in agences" :key="agence.id" :value="agence.id">{{ agence.libelle }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Mode de paiement *</label>
                            <select
                                v-model="formModification.mode_paiement_id"
                                required
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                                @change="synchroniserModePaiement"
                            >
                                <option v-for="mode in modesPaiement" :key="mode.id" :value="mode.id">{{ mode.libelle }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Livraison souhaitée</label>
                            <input
                                v-model="formModification.date_livraison_souhaitee"
                                type="date"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">TVA (%)</label>
                            <input
                                v-model.number="formModification.tva"
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Remise (%)</label>
                            <input
                                v-model.number="formModification.remise"
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Acheteur</label>
                            <input
                                v-model="formModification.acheteur"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Commercial</label>
                            <select
                                v-model="formModification.commercial_id"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                            >
                                <option value="">Non renseigné</option>
                                <option v-for="commercial in commerciaux" :key="commercial.id" :value="commercial.id">
                                    {{ commercial.prenom }} {{ commercial.nom }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Vendeur</label>
                            <select
                                v-model="formModification.vendeur_id"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                            >
                                <option value="">Non renseigné</option>
                                <option v-for="vendeur in vendeurs" :key="vendeur.id" :value="vendeur.id">
                                    {{ vendeur.prenom }} {{ vendeur.nom }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Référence externe</label>
                            <input
                                v-model="formModification.reference_externe"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Escompte (%)</label>
                            <input
                                v-model.number="formModification.escompte"
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Précompte (%)</label>
                            <input
                                v-model.number="formModification.precompte"
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Acompte</label>
                            <input
                                v-model.number="formModification.acompte"
                                type="number"
                                min="0"
                                step="0.01"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700">Conditions de paiement</label>
                            <input
                                v-model="formModification.conditions_paiement"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                            />
                        </div>
                    </section>

                    <section class="mt-6 overflow-hidden rounded-xl border border-gray-200">
                        <div class="flex items-center justify-between border-b border-gray-200 bg-white px-5 py-4">
                            <div>
                                <h3 class="font-bold text-gray-900">Articles</h3>
                                <p class="text-sm text-gray-500">Modifiez les quantités et les prix de la copie.</p>
                            </div>
                            <button
                                type="button"
                                class="rounded-lg bg-green-50 px-3 py-2 text-sm font-semibold text-green-700 hover:bg-green-100"
                                @click="ajouterLigneModification"
                            >
                                + Ajouter une ligne
                            </button>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Article</th>
                                        <th class="px-4 py-3 text-left">Désignation / description</th>
                                        <th class="px-4 py-3 text-left">Unité</th>
                                        <th class="px-4 py-3 text-right">Quantité</th>
                                        <th class="px-4 py-3 text-right">Prix HT</th>
                                        <th class="px-4 py-3 text-right">Total</th>
                                        <th class="w-12"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr v-for="(ligne, index) in formModification.articles" :key="index">
                                        <td class="px-4 py-3">
                                            <select
                                                v-model="ligne.article_id"
                                                class="w-48 rounded-lg border border-gray-300 px-2 py-2 text-sm"
                                                @change="appliquerArticle(ligne)"
                                            >
                                                <option value="">Article libre</option>
                                                <option v-for="article in articlesDisponibles" :key="article.id" :value="article.id">
                                                    {{ article.code }} — {{ article.nom }}
                                                </option>
                                            </select>
                                        </td>
                                        <td class="space-y-2 px-4 py-3">
                                            <input
                                                v-model="ligne.nom"
                                                required
                                                class="w-56 rounded-lg border border-gray-300 px-3 py-2 text-sm"
                                            /><input
                                                v-model="ligne.description"
                                                placeholder="Description"
                                                class="w-56 rounded-lg border border-gray-300 px-3 py-2 text-sm"
                                            />
                                        </td>
                                        <td class="space-y-2 px-4 py-3">
                                            <input
                                                v-model="ligne.unite"
                                                readonly
                                                placeholder="Unité"
                                                class="w-28 rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm"
                                            /><select
                                                v-model="ligne.prix_pour"
                                                class="w-28 rounded-lg border border-gray-300 px-2 py-2 text-sm"
                                                @change="appliquerTypeConditionnement(ligne)"
                                            >
                                                <option value="piece">{{ conditionnementArticle(ligne.article || ligne).libelle }}</option>
                                                <option value="pack">{{ conditionnementArticle(ligne.article || ligne).conditionnement }}</option>
                                            </select>
                                        </td>
                                        <td class="px-4 py-3">
                                            <input
                                                v-model.number="ligne.quantite"
                                                required
                                                type="number"
                                                min="0.01"
                                                step="0.01"
                                                class="w-28 rounded-lg border border-gray-300 px-3 py-2 text-right text-sm"
                                            />
                                        </td>
                                        <td class="px-4 py-3">
                                            <input
                                                v-model.number="ligne.prix_vente_ht"
                                                required
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                class="w-36 rounded-lg border border-gray-300 px-3 py-2 text-right text-sm"
                                            />
                                        </td>
                                        <td class="px-4 py-3 text-right text-sm font-semibold text-gray-900">
                                            {{ formatMontant((ligne.quantite || 0) * (ligne.prix_vente_ht || 0)) }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <button
                                                type="button"
                                                :disabled="formModification.articles.length === 1"
                                                class="rounded-lg p-2 text-red-600 hover:bg-red-50 disabled:opacity-30"
                                                @click="supprimerLigneModification(index)"
                                                title="Supprimer la ligne"
                                            >
                                                ✕
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <div class="mt-6 grid gap-5 md:grid-cols-[1fr_320px]">
                        <div class="space-y-4">
                            <div>
                                <label class="mb-1.5 block text-sm font-semibold text-gray-700">Commentaire interne</label
                                ><textarea
                                    v-model="formModification.commentaire"
                                    rows="3"
                                    class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                                ></textarea>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-semibold text-gray-700">Commentaire d’impression</label
                                ><textarea
                                    v-model="formModification.commentaire_impression"
                                    rows="3"
                                    class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-green-500 focus:ring-2 focus:ring-green-200"
                                ></textarea>
                            </div>
                        </div>
                        <div class="rounded-xl bg-slate-900 p-5 text-white">
                            <p class="text-sm text-slate-300">Nouveau total estimé</p>
                            <p class="mt-2 text-2xl font-bold">{{ formatMontant(totalModification) }} FCFA</p>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3 border-t border-gray-200 pt-5">
                        <button
                            type="button"
                            class="rounded-lg border border-gray-300 px-4 py-2 font-semibold text-gray-700 hover:bg-gray-50"
                            @click="fermerModification"
                        >
                            Annuler
                        </button>
                        <button
                            type="submit"
                            :disabled="enregistrementModification"
                            class="rounded-lg bg-green-600 px-5 py-2 font-semibold text-white shadow-sm hover:bg-green-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {{ enregistrementModification ? 'Enregistrement…' : 'Enregistrer les modifications' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <PrintCommentEditor
        :open="showCommentaireModal"
        v-model="commentaireImpression"
        document-label="du bon de commande"
        @close="fermerModalCommentaire"
        @print-without-comment="imprimerSansCommentaire"
        @save-and-print="confirmerEtImprimerBC"
    />

    <!-- Ancien modal conservé temporairement hors rendu -->
    <div v-if="false" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
        <div class="w-full max-w-3xl rounded-2xl bg-white shadow-2xl">
            <!-- En-tête du modal -->
            <div class="rounded-t-2xl border-b border-gray-200 bg-gradient-to-r from-blue-500 to-indigo-500 p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="flex items-center gap-2 text-xl font-bold">📝 Commentaire d'impression</h3>
                        <p class="mt-1 text-sm text-blue-100">Ajoutez un commentaire formaté qui sera affiché sur le PDF du bon de commande</p>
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
                    <button @click="appliquerFormatage('underline')" class="rounded px-3 py-1 text-sm underline hover:bg-gray-200" title="Souligné">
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
                    <strong>💡 Conseil :</strong> Sélectionnez du texte et cliquez sur les boutons de formatage (G, I, S) pour le formater rapidement.
                    Ce commentaire sera enregistré et affiché sur le PDF.
                </div>
            </div>

            <!-- Pied du modal -->
            <div class="flex gap-3 rounded-b-2xl border-t border-gray-200 bg-gray-50 p-4">
                <button @click="fermerModalCommentaire" class="rounded-lg bg-gray-200 px-4 py-2 text-gray-800 transition-colors hover:bg-gray-300">
                    Annuler
                </button>
                <button @click="imprimerSansCommentaire" class="rounded-lg bg-yellow-500 px-4 py-2 text-white transition-colors hover:bg-yellow-600">
                    Imprimer sans commentaire
                </button>
                <button @click="confirmerEtImprimerBC" class="flex-1 rounded-lg bg-blue-600 px-4 py-2 text-white transition-colors hover:bg-blue-700">
                    💾 Enregistrer et imprimer
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de note pour impression de la liste -->
    <Teleport to="body">
        <div
            v-if="showNoteListeModal"
            class="fixed inset-0 z-[1200] flex items-center justify-center bg-black/50 px-4"
            @click.self="fermerModalNoteListe"
        >
            <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl">
                <!-- En-tête du modal -->
                <div class="rounded-t-2xl border-b border-gray-200 bg-gradient-to-r from-purple-500 to-pink-500 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="flex items-center gap-2 text-xl font-bold">📋 Note pour la liste des bons de commande</h3>
                            <p class="mt-1 text-sm text-purple-100">
                                Ajoutez une note qui sera affichée sur le document imprimé ({{ bonsCommande.length }} BC)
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
                            placeholder="Ex: Liste des bons de commande du mois d'octobre 2025..."
                        ></textarea>
                    </div>

                    <!-- Résumé du filtre appliqué -->
                    <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-4">
                        <h4 class="mb-2 text-sm font-semibold text-gray-700">📊 Filtres appliqués :</h4>
                        <div class="space-y-1 text-xs text-gray-600">
                            <div v-if="filtres.code_bon_commande"><strong>Code BC :</strong> {{ filtres.code_bon_commande }}</div>
                            <div v-if="filtres.client"><strong>Client :</strong> {{ filtres.client }}</div>
                            <div v-if="filtres.statut"><strong>Statut :</strong> {{ filtres.statut }}</div>
                            <div v-if="filtres.date_debut || filtres.date_fin">
                                <strong>Période :</strong>
                                {{ filtres.date_debut || '...' }} → {{ filtres.date_fin || '...' }}
                            </div>
                            <div v-if="!filtres.code_bon_commande && !filtres.client && !filtres.statut && !filtres.date_debut && !filtres.date_fin">
                                <em>Aucun filtre appliqué - Tous les bons de commande</em>
                            </div>
                        </div>
                    </div>

                    <!-- Statistiques à imprimer -->
                    <div class="rounded-lg border border-purple-200 bg-purple-50 p-4">
                        <h4 class="mb-2 text-sm font-semibold text-purple-700">📈 Statistiques :</h4>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div><strong>Total BC :</strong> {{ stats.total_bons_commande }}</div>
                            <div><strong>Confirmés :</strong> {{ stats.total_confirme }}</div>
                            <div><strong>Validés :</strong> {{ stats.total_valide }}</div>
                            <div><strong>Montant Total :</strong> {{ formatMontant(stats.montant_total_ttc) }} FCFA</div>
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
    </Teleport>

    <Teleport to="body">
        <div
            v-if="showConfirmationModal && bcConfirmation"
            class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 p-4"
            @click.self="showConfirmationModal = false"
        >
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl">
                <div class="rounded-t-2xl border-b border-slate-200 bg-gradient-to-r from-emerald-600 to-teal-600 px-6 py-4 text-white">
                    <h3 class="text-lg font-semibold">Confirmer le bon de commande</h3>
                    <p class="mt-1 text-xs text-emerald-50">Vérifiez le récapitulatif avant de confirmer.</p>
                </div>
                <div class="space-y-3 px-6 py-5 text-sm">
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Numéro</span
                        ><span class="font-semibold text-slate-900">{{ bcConfirmation.code_bon_commande }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Client</span
                        ><span class="text-right font-semibold text-slate-900">{{
                            bcConfirmation.client?.nom || bcConfirmation.client_detail || bcConfirmation.client_nom || '-'
                        }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Agence</span
                        ><span class="font-semibold text-slate-900">{{ bcConfirmation.agence?.nom || bcConfirmation.agence_nom || '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-slate-200 pt-3">
                        <span class="text-slate-500">Montant TTC</span
                        ><span class="font-bold text-emerald-700"
                            >{{ formatMontant(bcConfirmation.montant_ttc || bcConfirmation.total_ttc) }} FCFA</span
                        >
                    </div>
                </div>
                <div class="flex justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">
                    <button
                        type="button"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        @click="showConfirmationModal = false"
                    >
                        Annuler
                    </button>
                    <button
                        type="button"
                        :disabled="traitementAction"
                        class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                        @click="confirmerBC"
                    >
                        Confirmer
                    </button>
                </div>
            </div>
        </div>

        <div
            v-if="showAnnulationModal && bcAnnulation"
            class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 p-4"
            @click.self="showAnnulationModal = false"
        >
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl">
                <div class="rounded-t-2xl border-b border-slate-200 bg-gradient-to-r from-rose-600 to-red-600 px-6 py-4 text-white">
                    <h3 class="text-lg font-semibold">Annuler le bon de commande</h3>
                    <p class="mt-1 text-xs text-rose-50">Cette action est définitive pour {{ bcAnnulation.code_bon_commande }}.</p>
                </div>
                <div class="space-y-4 px-6 py-5 text-sm">
                    <div class="space-y-2 rounded-xl bg-slate-50 p-4">
                        <div class="flex justify-between gap-4">
                            <span class="text-slate-500">Numéro</span
                            ><span class="font-semibold text-slate-900">{{ bcAnnulation.code_bon_commande }}</span>
                        </div>
                        <div class="flex justify-between gap-4">
                            <span class="text-slate-500">Client</span
                            ><span class="text-right font-semibold text-slate-900">{{
                                bcAnnulation.client?.nom || bcAnnulation.client_detail || bcAnnulation.client_nom || '-'
                            }}</span>
                        </div>
                        <div class="flex justify-between gap-4">
                            <span class="text-slate-500">Montant TTC</span
                            ><span class="font-bold text-slate-900"
                                >{{ formatMontant(bcAnnulation.montant_ttc || bcAnnulation.total_ttc) }} FCFA</span
                            >
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Motif d’annulation <span class="text-rose-600">*</span></label>
                        <textarea
                            v-model="motifAnnulation"
                            rows="3"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-rose-500 focus:ring-2 focus:ring-rose-100 focus:outline-none"
                            placeholder="Indiquez le motif de l’annulation…"
                        ></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">
                    <button
                        type="button"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        @click="showAnnulationModal = false"
                    >
                        Retour
                    </button>
                    <button
                        type="button"
                        :disabled="traitementAction || !motifAnnulation.trim()"
                        class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                        @click="annulerBC"
                    >
                        Annuler le bon
                    </button>
                </div>
            </div>
        </div>
    </Teleport>

    <Teleport to="body">
        <div
            v-if="showSuppressionModal && bcSuppression"
            class="fixed inset-0 z-[1200] flex items-center justify-center bg-slate-950/60 p-4"
            @click.self="showSuppressionModal = false"
        >
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl">
                <div class="rounded-t-2xl border-b border-slate-200 bg-gradient-to-r from-slate-700 to-slate-900 px-6 py-4 text-white">
                    <h3 class="text-lg font-semibold">Retirer ce bon de commande de la liste ?</h3>
                    <p class="mt-1 text-xs text-slate-200">Le document restera enregistré, il sera seulement masqué de l’affichage.</p>
                </div>
                <div class="space-y-3 px-6 py-5 text-sm">
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Numéro</span>
                        <span class="font-semibold text-slate-900">{{ bcSuppression.code_bon_commande }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Client</span>
                        <span class="text-right font-semibold text-slate-900">
                            {{ bcSuppression.client?.nom || bcSuppression.client_detail || '-' }}
                        </span>
                    </div>
                    <p class="rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-600">
                        Aucune suppression ne sera effectuée dans la base de données. Le bon de commande n’apparaîtra plus dans cette liste pendant la
                        session en cours.
                    </p>
                </div>
                <div class="flex justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">
                    <button
                        type="button"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        @click="showSuppressionModal = false"
                    >
                        Retour
                    </button>
                    <button
                        type="button"
                        class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900"
                        @click="supprimerBCDeLaListe"
                    >
                        Retirer de la liste
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import DocumentActionsMenu from '@/components/ui/DocumentActionsMenu.vue';
import PrintCommentEditor from '@/components/ui/PrintCommentEditor.vue';
import SalesDocumentFilledFields from '@/components/ui/SalesDocumentFilledFields.vue';
import { useDataRefresh } from '@/composables/useDataRefresh';
import { useModeDetection } from '@/composables/useModeDetection';
import { useOpenWindow } from '@/composables/useOpenWindow';
import axiosInstance from '@/lib/axios';
import { conditionnementArticle, conversionConditionnement } from '@/lib/conditionnement';
import { getDownloadUrl } from '@/utils/url';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { usePermissions } from '../../composables/usePermissions';

// Props
const props = defineProps({
    title: {
        type: String,
        default: '',
    },
});

// Déclarer les événements émis
const emit = defineEmits(['fermer', 'updated', 'open-window']);
const openWindowFromParent = useOpenWindow();

function requestOpenWindow(payload) {
    emit('open-window', payload);
    openWindowFromParent?.(payload);
}

// Détection du mode avec vérification directe en fallback
const titleRef = computed(() => props.title || '');
const {
    isCreateMode: isCreateModeDetected,
    isActionMode: isActionModeDetected,
    isConsultationMode: isConsultationModeDetected,
} = useModeDetection(titleRef);

// Computed supplémentaires pour une détection plus robuste
const isActionMode = computed(() => {
    const title = titleRef.value;
    const detected = isActionModeDetected.value || (typeof title === 'string' && title.includes('Action'));
    // Debug log
    if (title) {
    }
    return detected;
});

const isCreateMode = computed(() => {
    const title = titleRef.value;
    return isCreateModeDetected.value || (typeof title === 'string' && title.includes('Créer'));
});

const isConsultationMode = computed(() => {
    const title = titleRef.value;
    return isConsultationModeDetected.value || (typeof title === 'string' && title.includes('Afficher'));
});

// Watch pour déboguer
watch(
    () => props.title,
    (newTitle) => {},
    { immediate: true },
);

// Permissions
const { hasPermission, hasRole, loadUserPermissions, isSuperAdmin } = usePermissions();

// États
const bonsCommande = ref([]);
const agences = ref([]);
const clients = ref([]);
const commerciaux = ref([]);
const vendeurs = ref([]);
const modesPaiement = ref([]);
const articlesDisponibles = ref([]);
const bcSelectionne = ref(null);
const modalDetail = ref(false);
const showConfirmationModal = ref(false);
const bcConfirmation = ref(null);
const showAnnulationModal = ref(false);
const bcAnnulation = ref(null);
const motifAnnulation = ref('');
const showSuppressionModal = ref(false);
const bcSuppression = ref(null);
const traitementAction = ref(false);

const CLE_BC_MASQUES = 'bons-commandes:masques-liste';

const lireBonsCommandesMasques = () => {
    try {
        const donnees = JSON.parse(window.sessionStorage.getItem(CLE_BC_MASQUES) || '[]');
        return new Set(Array.isArray(donnees) ? donnees.map(Number).filter(Number.isFinite) : []);
    } catch {
        return new Set();
    }
};

const bonsCommandesMasques = ref(lireBonsCommandesMasques());

const estAnnule = (bc) => ['annule', 'annulee', 'annulé', 'annulée'].includes(bc?.statut);

const estMasque = (bc) => bonsCommandesMasques.value.has(Number(bc?.id));

const filtrerBonsCommandesMasques = (liste, afficherMasques = false) =>
    (liste || []).filter((bc) => afficherMasques || !bonsCommandesMasques.value.has(Number(bc.id)));

const persisterBonsCommandesMasques = () => {
    try {
        window.sessionStorage.setItem(CLE_BC_MASQUES, JSON.stringify([...bonsCommandesMasques.value]));
    } catch {
        // Le masquage reste valable pour la session même si le stockage est indisponible.
    }
};

const peutMasquerBC = (bc) =>
    (estAnnule(bc) || ['brouillon', 'en_attente'].includes(bc?.statut)) && bc?.statut !== 'en_cours' && bc?.statut_livraison !== 'en_cours';
const modalModification = ref(false);
const bcEnModification = ref(null);
const enregistrementModification = ref(false);
const erreurModification = ref('');

const formModification = reactive({
    client_id: '',
    client_uuid: null,
    client_detail: '',
    agence_id: '',
    agence_uuid: null,
    commercial_id: '',
    commercial_uuid: null,
    vendeur_id: '',
    vendeur_uuid: null,
    acheteur: '',
    reference_externe: '',
    mode_paiement: '',
    mode_paiement_id: '',
    mode_paiement_uuid: null,
    date_bon_commande: '',
    date_livraison_souhaitee: '',
    remise: 0,
    escompte: 0,
    tva: 0,
    precompte: 0,
    acompte: 0,
    commentaire: '',
    commentaire_impression: '',
    conditions_paiement: '',
    articles: [],
});

const totalModification = computed(() => {
    const brut = formModification.articles.reduce((total, ligne) => total + (Number(ligne.quantite) || 0) * (Number(ligne.prix_vente_ht) || 0), 0);
    const ht = brut * (1 - (Number(formModification.remise) || 0) / 100) * (1 - (Number(formModification.escompte) || 0) / 100);
    return ht * (1 + ((Number(formModification.tva) || 0) + (Number(formModification.precompte) || 0)) / 100);
});

// Variables pour l'impression de la liste
const showNoteListeModal = ref(false);
const noteListeImpression = ref('');

// Variables pour le modal de commentaire d'impression
const showCommentaireModal = ref(false);
const commentaireImpression = ref('');
const bcAImprimer = ref(null);

const stats = reactive({
    total_bons_commande: 0,
    total_brouillon: 0,
    total_confirme: 0,
    total_valide: 0,
    total_annule: 0,
    total_convertis: 0,
    montant_total_ht: 0,
    montant_total_ttc: 0,
});

const pagination = reactive({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0,
    from: 0,
    to: 0,
});

const filtres = reactive({
    code_bon_commande: '',
    client: '',
    agence_id: '',
    agence_uuid: null,
    statut: '',
    reference_externe: '',
    date_debut: '',
    date_fin: '',
});

// Une recherche explicite doit pouvoir retrouver les documents retirés de l'affichage.
const filtreRechercheActif = () =>
    Object.entries(filtres).some(([cle, valeur]) => cle !== 'agence_uuid' && valeur !== '' && valeur !== null && valeur !== undefined);

// Fonctions
const formatMontant = (montant) => {
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(montant || 0);
};

// Formater la quantité avec 2 décimales
const formatQuantite = (quantite) => {
    const qty = parseFloat(quantite) || 0;
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(qty);
};

const calculerTTCLigne = (ligne, bc) => {
    // Calculer le HT de la ligne
    const quantite = parseFloat(ligne.quantite) || 0;
    const prixHT = parseFloat(ligne.prix_vente_ht) || 0;
    const totalHT = parseFloat(ligne.total_ligne_ht) || quantite * prixHT || 0;

    // Appliquer la TVA et le précompte globaux du BC
    const tauxTVA = parseFloat(bc?.tva || 0);
    const tauxPrecompte = parseFloat(bc?.precompte || 0);

    const montantTVA = totalHT * (tauxTVA / 100);
    const montantPrecompte = totalHT * (tauxPrecompte / 100);

    const result = totalHT + montantTVA + montantPrecompte;

    return isNaN(result) ? 0 : result;
};

const totalTtcLigne = (ligne, bc) => {
    const stored = Number(ligne?.total_ligne_ttc);
    return Number.isFinite(stored) && stored > 0 ? stored : calculerTTCLigne(ligne, bc);
};

const prixUnitaireTtcLigne = (ligne, bc) => {
    const quantite = Number(ligne?.quantite) || 0;
    const total = totalTtcLigne(ligne, bc);
    return quantite > 0 ? total / quantite : 0;
};

const formatDate = (date) => {
    if (!date) return 'N/A';
    // Ajouter le fuseau horaire pour éviter le décalage
    const d = new Date(date);
    // Si la date ne contient pas d'heure, elle est interprétée comme UTC minuit
    // ce qui peut causer un décalage. On utilise les méthodes UTC pour l'affichage.
    const jour = String(d.getUTCDate()).padStart(2, '0');
    const mois = String(d.getUTCMonth() + 1).padStart(2, '0');
    const annee = d.getUTCFullYear();
    return `${jour}/${mois}/${annee}`;
};

// Déterminer le type d'unité: utiliser type_unite si disponible, sinon prix_pour, sinon 'piece' par défaut
const getTypeUnite = (ligne) => {
    return ligne.type_unite || ligne.prix_pour || 'piece';
};

// Obtenir le multiplicateur enregistré sur la ligne.
const getMultiplicateur = (ligne) => {
    return parseFloat(ligne.multiplicateur) || 1;
};

// Obtenir l'unité d'affichage
const getUniteAffichage = (ligne) => {
    const unite = String(ligne?.unite || '').trim();
    if (unite) return unite;

    const typeUnite = getTypeUnite(ligne);
    const conditionnement = conditionnementArticle(ligne.article || ligne);

    return typeUnite === 'pack'
        ? conditionnement.conditionnement
        : conditionnement.sousConditionnement?.libelle || conditionnement.libelle || 'pièce';
};

const getStatutClass = (statut) => {
    const classes = {
        brouillon: 'bg-blue-100 text-blue-800',
        confirme: 'bg-yellow-100 text-yellow-800',
        confirmé: 'bg-yellow-100 text-yellow-800',
        valide: 'bg-green-100 text-green-800',
        validee: 'bg-green-100 text-green-800',
        validé: 'bg-green-100 text-green-800',
        validée: 'bg-green-100 text-green-800',
        annule: 'bg-red-100 text-red-800',
        annulee: 'bg-red-100 text-red-800',
        annulé: 'bg-red-100 text-red-800',
        annulée: 'bg-red-100 text-red-800',
        en_attente: 'bg-yellow-100 text-yellow-800',
    };
    return classes[statut] || 'bg-gray-100 text-gray-800';
};

const getStatutLabel = (statut) => {
    const labels = {
        brouillon: 'Brouillon',
        confirme: 'Confirmé',
        confirmé: 'Confirmé',
        valide: 'Validé',
        validee: 'Validé',
        validé: 'Validé',
        validée: 'Validé',
        annule: 'Annulé',
        annulee: 'Annulé',
        annulé: 'Annulé',
        annulée: 'Annulé',
        en_attente: 'En attente',
    };
    return labels[statut] || statut;
};

// Evite qu'une réponse ancienne écrase la pagination d'une recherche plus récente.
let derniereRequeteDonnees = 0;

const chargerDonnees = async () => {
    // En mode Créer, ne pas charger les données (pas de liste à afficher)
    if (isCreateMode.value) {
        return;
    }

    const identifiantRequete = ++derniereRequeteDonnees;

    try {
        const afficherMasques = filtreRechercheActif();
        const requeteDonneesStatiques = agences.value.length === 0 ? axiosInstance.get('/api/bons-commande/data') : Promise.resolve(null);

        const [bcsResponse, statsResponse, agencesResponse] = await Promise.all([
            axiosInstance.get('/api/bons-commande', { params: { ...filtres, page: pagination.current_page } }),
            axiosInstance.get('/api/bons-commande/statistiques', { params: filtres }),
            requeteDonneesStatiques,
        ]);

        if (identifiantRequete !== derniereRequeteDonnees) {
            return;
        }

        // Gérer à la fois les réponses paginées et les tableaux simples
        if (bcsResponse.data && Array.isArray(bcsResponse.data)) {
            bonsCommande.value = filtrerBonsCommandesMasques(bcsResponse.data, afficherMasques);
        } else if (bcsResponse.data && bcsResponse.data.data && Array.isArray(bcsResponse.data.data)) {
            // Si c'est une réponse paginée
            bonsCommande.value = filtrerBonsCommandesMasques(bcsResponse.data.data, afficherMasques);
            Object.assign(pagination, {
                current_page: bcsResponse.data.current_page ?? 1,
                last_page: bcsResponse.data.last_page ?? 1,
                per_page: bcsResponse.data.per_page ?? 15,
                total: bcsResponse.data.total ?? bonsCommande.value.length,
                from: bcsResponse.data.from ?? 0,
                to: bcsResponse.data.to ?? 0,
            });
        } else {
            bonsCommande.value = [];
        }
        Object.assign(stats, statsResponse.data);

        if (agencesResponse) {
            agences.value = agencesResponse.data.agences || [];
            clients.value = agencesResponse.data.clients || [];
            commerciaux.value = agencesResponse.data.commerciaux || [];
            vendeurs.value = agencesResponse.data.vendeurs || [];
            modesPaiement.value = agencesResponse.data.modes_paiement || [];
            articlesDisponibles.value = agencesResponse.data.articles || [];
        }
    } catch (error) {
        if (identifiantRequete === derniereRequeteDonnees) {
            console.error('Erreur lors du chargement des données:', error);
        }
    }
};

const rechercher = () => {
    pagination.current_page = 1;
    chargerDonnees();
};

const pagePrecedente = () => {
    if (pagination.current_page > 1) {
        pagination.current_page--;
        chargerDonnees();
    }
};

const pageSuivante = () => {
    if (pagination.current_page < pagination.last_page) {
        pagination.current_page++;
        chargerDonnees();
    }
};

const resetFiltres = () => {
    Object.keys(filtres).forEach((key) => (filtres[key] = ''));
    pagination.current_page = 1;
    chargerDonnees();
};

const voirDetail = async (bc) => {
    try {
        const response = await axiosInstance.get(`/api/bons-commande/${bc.id}`);
        bcSelectionne.value = response.data;
        modalDetail.value = true;
    } catch (error) {
        console.error('Erreur lors du chargement du détail:', error);
        window.$toast?.error('Erreur lors du chargement du détail.');
    }
};

const exporterPDF = async (bc) => {
    if (!bc || !bc.id) {
        console.error('Bon de commande invalide');
        window.$toast?.error('Bon de commande invalide.');
        return;
    }

    // Charger le commentaire d'impression existant
    try {
        const response = await axiosInstance.get(`/api/bons-commande/${bc.id}/commentaire-impression`);
        commentaireImpression.value = response.data.commentaire_impression || '';
    } catch (error) {
        console.error('Erreur lors du chargement du commentaire:', error);
        commentaireImpression.value = '';
    }

    // Stocker le BC et ouvrir le modal
    bcAImprimer.value = bc;
    showCommentaireModal.value = true;
};

// Fonctions pour le modal de commentaire d'impression
const appliquerFormatage = (type) => {
    const textarea = document.getElementById('commentaireTextarea');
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
    const textarea = document.getElementById('commentaireTextarea');
    if (!textarea) return;

    const start = textarea.selectionStart;
    commentaireImpression.value = commentaireImpression.value.substring(0, start) + '<br>' + commentaireImpression.value.substring(start);
};

const confirmerEtImprimerBC = async () => {
    if (!bcAImprimer.value) return;

    try {
        // Sauvegarder le commentaire
        await axiosInstance.put(`/api/bons-commande/${bcAImprimer.value.id}/commentaire-impression`, {
            commentaire_impression: commentaireImpression.value,
        });

        // Ouvrir le PDF
        showCommentaireModal.value = false;
        await ouvrirPDF(bcAImprimer.value.id);
    } catch (error) {
        console.error('Erreur lors de la sauvegarde du commentaire:', error);
        window.$toast?.error('Erreur lors de la sauvegarde du commentaire.');
    }
};

const imprimerSansCommentaire = async () => {
    if (!bcAImprimer.value) return;

    showCommentaireModal.value = false;
    await ouvrirPDF(bcAImprimer.value.id);
};

// Fonction pour ouvrir le PDF avec gestion d'erreur
const ouvrirPDF = async (id) => {
    try {
        const url = getDownloadUrl(`/api/bons-commande/${id}/pdf`);

        // Faire une requête pour vérifier le type de contenu
        const response = await fetch(url, {
            method: 'GET',
            headers: {
                Accept: 'application/pdf, application/json',
            },
        });

        // Vérifier le type de contenu
        const contentType = response.headers.get('content-type') || '';

        if (!response.ok || contentType.includes('application/json')) {
            // C'est une erreur JSON
            const errorData = await response.json().catch(() => ({}));
            throw new Error(errorData.error || errorData.message || `Erreur serveur (${response.status})`);
        }

        if (contentType.includes('application/pdf')) {
            // C'est un PDF valide, l'ouvrir
            window.open(url, '_blank');
        } else {
            // Type de contenu inattendu
            throw new Error('Réponse serveur inattendue');
        }
    } catch (error) {
        console.error("Erreur lors de l'ouverture du PDF:", error);
        window.$toast?.error(
            `Erreur lors de l’export PDF : ${error.message || 'Erreur serveur'}. Vérifiez les logs du serveur pour plus de détails.`,
        );
    }
};

const fermerModalCommentaire = () => {
    showCommentaireModal.value = false;
    commentaireImpression.value = '';
    bcAImprimer.value = null;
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

const genererPDFListe = (note = null) => {
    // Construire l'URL avec les filtres et la note
    const params = new URLSearchParams();

    // Ajouter tous les filtres actifs
    Object.keys(filtres).forEach((key) => {
        const value = filtres[key];
        if (value) {
            params.append(key, String(value));
        }
    });

    // Ajouter la note si présente
    if (note) {
        params.append('note', note);
    }

    // Ouvrir le PDF dans un nouvel onglet
    const url = getDownloadUrl(`/bons-commande/liste/pdf?${params.toString()}`);
    window.open(url, '_blank');
};

const ouvrirConfirmationBC = (bc) => {
    bcConfirmation.value = bc;
    showConfirmationModal.value = true;
};

const confirmerBC = async () => {
    const bc = bcConfirmation.value;
    if (!bc || traitementAction.value) return;

    traitementAction.value = true;
    try {
        const response = await axiosInstance.put(`/api/bons-commande/${bc.id}/confirmer`);

        const index = bonsCommande.value.findIndex((b) => b.id === bc.id);
        if (index !== -1 && response.data?.bon_commande) {
            Object.assign(bonsCommande.value[index], response.data.bon_commande);
        } else if (index !== -1) {
            bonsCommande.value[index].statut = 'confirme';
            chargerDonnees();
        } else {
            chargerDonnees();
        }

        showConfirmationModal.value = false;
        bcConfirmation.value = null;
        window.$toast?.success('Bon de commande confirmé avec succès.');
    } catch (error) {
        console.error('Erreur lors de la confirmation:', error);
        window.$toast?.error(error.response?.data?.error || 'Erreur lors de la confirmation');
    } finally {
        traitementAction.value = false;
    }
};

const ouvrirAnnulationBC = (bc) => {
    bcAnnulation.value = bc;
    motifAnnulation.value = '';
    showAnnulationModal.value = true;
};

const annulerBC = async () => {
    const bc = bcAnnulation.value;
    const motif = motifAnnulation.value.trim();
    if (!bc || !motif || traitementAction.value) {
        if (!motif) window.$toast?.warning('Veuillez saisir un motif d’annulation.');
        return;
    }

    traitementAction.value = true;
    try {
        const response = await axiosInstance.post(`/api/bons-commande/${bc.id}/annuler`, { motif });

        const index = bonsCommande.value.findIndex((b) => b.id === bc.id);
        if (index !== -1 && response.data?.bon_commande) {
            Object.assign(bonsCommande.value[index], response.data.bon_commande);
        } else if (index !== -1) {
            bonsCommande.value[index].statut = 'annulee';
            chargerDonnees();
        } else {
            chargerDonnees();
        }

        showAnnulationModal.value = false;
        bcAnnulation.value = null;
        motifAnnulation.value = '';
        window.$toast?.success('Bon de commande annulé avec succès.');
    } catch (error) {
        console.error("Erreur lors de l'annulation:", error);
        window.$toast?.error(error.response?.data?.error || "Erreur lors de l'annulation");
    } finally {
        traitementAction.value = false;
    }
};

const ouvrirSuppressionBC = (bc) => {
    if (!peutMasquerBC(bc)) {
        window.$toast?.warning('Ce bon de commande ne peut pas être retiré de la liste.');
        return;
    }

    bcSuppression.value = bc;
    showSuppressionModal.value = true;
};

const supprimerBCDeLaListe = () => {
    const bc = bcSuppression.value;
    if (!bc?.id || !peutMasquerBC(bc)) {
        window.$toast?.warning('Ce bon de commande ne peut pas être retiré de la liste.');
        return;
    }

    const id = Number(bc.id);
    bonsCommandesMasques.value = new Set([...bonsCommandesMasques.value, id]);
    persisterBonsCommandesMasques();
    bonsCommande.value = bonsCommande.value.filter((item) => Number(item.id) !== id);

    showSuppressionModal.value = false;
    bcSuppression.value = null;
    window.$toast?.success('Bon de commande retiré de la liste. Aucune donnée n’a été supprimée.');
};

const reafficherBC = (bc) => {
    if (!bc?.id) {
        return;
    }

    const id = Number(bc.id);
    bonsCommandesMasques.value = new Set([...bonsCommandesMasques.value].filter((masque) => masque !== id));
    persisterBonsCommandesMasques();
    window.$toast?.success('Bon de commande réaffiché dans la liste.');
};

// Fonction validerBC supprimée - La validation des bons de commande se fait maintenant uniquement via les bordereaux de livraison
// pour éviter la double déduction de stock (le stock est déjà déduit lors de la création du bordereau de livraison)

const normaliserDateFormulaire = (date) => (date ? String(date).slice(0, 10) : '');

const modifierBC = async (bc) => {
    try {
        const { data } = await axiosInstance.get(`/api/bons-commande/${bc.id}`);
        const code = data.code_bon_commande || bc.code_bon_commande || '';
        requestOpenWindow({
            title: code ? `Modifier le Bon de Commande · ${code}` : 'Modifier le Bon de Commande',
            viewName: 'BonCommande',
            props: { initialDocument: data, editMode: true },
        });
    } catch (error) {
        window.$toast?.error(error.response?.data?.error || 'Impossible de charger le bon de commande.');
    }
};

const fermerModification = () => {
    if (enregistrementModification.value) return;
    modalModification.value = false;
    bcEnModification.value = null;
    erreurModification.value = '';
};

const terminerModificationComplete = async () => {
    fermerModification();
    await chargerDonnees();
};

const ajouterLigneModification = () =>
    formModification.articles.push({
        article_id: '',
        article_uuid: null,
        nom: '',
        description: '',
        quantite: 1,
        unite: '',
        prix_pour: 'piece',
        multiplicateur: 1,
        prix_vente_ht: 0,
    });
const supprimerLigneModification = (index) => {
    if (formModification.articles.length > 1) formModification.articles.splice(index, 1);
};

const appliquerArticle = (ligne) => {
    const article = articlesDisponibles.value.find((item) => Number(item.id) === Number(ligne.article_id));
    if (!article) return;
    ligne.nom = article.nom;
    const conditionnement = conditionnementArticle(article);
    ligne.conditionnement = conditionnement.conditionnement;
    ligne.conditionnement_libelle = conditionnement.libelle;
    ligne.unite = conditionnement.conditionnement;
    ligne.conditionnement_multiplicateur = conditionnement.multiplicateur;
    ligne.prix_vente_ht = Number(article.prix_vente_ht) || 0;
    appliquerTypeConditionnement(ligne);
};

const appliquerTypeConditionnement = (ligne) => {
    if (ligne.prix_pour === 'pack') {
        ligne.unite = ligne.conditionnement || 'Pack';
        ligne.multiplicateur = Number(ligne.conditionnement_multiplicateur) || 1;
        return;
    }

    ligne.unite = 'Pièce';
    ligne.multiplicateur = 1;
};

const synchroniserModePaiement = () => {
    const mode = modesPaiement.value.find((item) => Number(item.id) === Number(formModification.mode_paiement_id));
    formModification.mode_paiement = mode?.libelle || formModification.mode_paiement;
};

const enregistrerModification = async () => {
    if (!bcEnModification.value) return;
    erreurModification.value = '';
    enregistrementModification.value = true;
    try {
        synchroniserModePaiement();
        const payload =
            window.$uuid?.withUuids(
                {
                    ...formModification,
                    articles: (formModification.articles || []).map(
                        (article) =>
                            window.$uuid?.withUuids(
                                { ...article, article_id: article.article_id ?? article.id ?? null },
                                { article: articlesDisponibles.value },
                            ) ?? article,
                    ),
                },
                {
                    client: clients.value,
                    agence: agences.value,
                    commercial: commerciaux.value,
                    vendeur: vendeurs.value,
                    mode_paiement: modesPaiement.value,
                },
            ) ?? formModification;
        const { data } = await axiosInstance.put(`/api/bons-commande/${bcEnModification.value.id}`, payload);
        modalModification.value = false;
        bcEnModification.value = null;
        await chargerDonnees();
        window.$toast?.success(data.message || 'Bon de commande modifié avec succès.');
    } catch (error) {
        const errors = error.response?.data?.errors;
        erreurModification.value = errors ? Object.values(errors).flat().join(' ') : error.response?.data?.error || 'La modification a échoué.';
    } finally {
        enregistrementModification.value = false;
    }
};

useDataRefresh(['bons-commandes', 'clients', 'commerciaux', 'vendeurs', 'agences', 'articles', 'modes-paiement', 'conditionnements'], async () => {
    await chargerDonnees();
});

onMounted(async () => {
    // Charger les permissions de l'utilisateur
    await loadUserPermissions();
    // Puis charger les données
    chargerDonnees();
});

// Watcher pour rendre les filtres automatiques - Ignorer en mode Créer
watch(
    filtres,
    () => {
        if (!isCreateMode.value) {
            pagination.current_page = 1;
            chargerDonnees();
        }
    },
    { deep: true },
);
</script>
